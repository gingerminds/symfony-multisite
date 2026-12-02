<?php

declare(strict_types=1);

namespace Gingerminds\MultisiteBundle\Tests\Functional\Context;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ManyToManyOwningSideMapping;
use Gingerminds\CoreBundle\Cache\CacheContextResolverInterface;
use Gingerminds\MultisiteBundle\Cache\SiteLanguageCacheContextResolver;
use Gingerminds\MultisiteBundle\Context\LanguageContext;
use Gingerminds\MultisiteBundle\Context\SiteContext;
use Gingerminds\MultisiteBundle\Entity\Language\Language;
use Gingerminds\MultisiteBundle\Entity\Site\Site;
use Gingerminds\MultisiteBundle\Tests\Application\Entity\Article;
use Gingerminds\MultisiteBundle\Tests\Application\Entity\ArticleTranslation;
use Gingerminds\MultisiteBundle\Tests\Application\Entity\Document;
use Gingerminds\MultisiteBundle\Tests\Application\Entity\Media;
use Gingerminds\MultisiteBundle\Tests\Functional\ApiTestCase;

/**
 * Context services outside of an HTTP request (command, message handler): no
 * Doctrine filter, explicit context.
 */
final class ContextServicesTest extends ApiTestCase
{
    public function testNoRequestNoContext(): void
    {
        $this->fixtures->site('alpha');

        self::assertNull($this->siteContext()->site());
        self::assertNull($this->languageContext()->current());
    }

    public function testNewSiteContextedEntityGetsTheCurrentSite(): void
    {
        $alpha = $this->fixtures->site('alpha');
        $beta = $this->fixtures->site('beta');
        $this->siteContext()->setSite($alpha);

        $article = new Article('new');
        $explicit = new Article('explicit');
        $explicit->setSite($beta);
        $this->entityManager()->persist($article);
        $this->entityManager()->persist($explicit);
        $this->entityManager()->flush();

        self::assertSame($alpha, $article->getSite());
        self::assertSame($beta, $explicit->getSite(), 'An explicit site is kept.');
    }

    public function testTheCoreCacheContextVariesWithTheSiteAndLanguage(): void
    {
        $fr = $this->fixtures->language('fr');
        $alpha = $this->fixtures->site('alpha', [$fr], $fr);
        $this->siteContext()->setSite($alpha);
        $this->languageContext()->setLanguages($fr);

        $resolver = self::getContainer()->get(CacheContextResolverInterface::class);

        self::assertInstanceOf(SiteLanguageCacheContextResolver::class, $resolver);
        self::assertSame(['site' => $alpha->getId(), 'lang' => $fr->getId()], $resolver->resolve());
    }

    public function testTheSiteOfAHostIsAnExactHostMatch(): void
    {
        $shop = $this->fixtures->site('shop', url: 'https://shop.example.com');
        $main = $this->fixtures->site('main', url: 'https://Example.com:8443/fr');

        $sites = $this->entityManager()->getRepository(Site::class);

        self::assertSame($main, $sites->findOneByHost('example.com'), 'A subdomain site never matches its parent host.');
        self::assertSame($shop, $sites->findOneByHost('shop.example.com'));
        self::assertNull($sites->findOneByHost('ample.com'), 'A host suffix is no match.');
        self::assertNull($sites->findOneByHost(''));
    }

    public function testTranslationsLookupAndFallback(): void
    {
        $fr = $this->fixtures->language('fr');
        $en = $this->fixtures->language('en');
        $de = $this->fixtures->language('de');
        $article = new Article('translated');

        foreach (['fr' => $fr, 'en' => $en] as $iso => $language) {
            $translation = new ArticleTranslation();
            $translation->setLanguage($language);
            $translation->setTitle('title ' . $iso);
            $article->addTranslation($translation);
        }

        // No language context: the first translation.
        self::assertSame('title fr', $article->getTitle());

        $this->languageContext()->setLanguages($de, $en);
        $this->entityManager()->persist($article);
        $this->entityManager()->flush();

        self::assertSame('title en', $article->getTitle(), 'Current language (de) missing: the fallback one.');
        self::assertSame('title fr', $this->title($article->getTranslation($fr)));
        self::assertSame('title fr', $this->title($article->getTranslation($fr->getId())));
        self::assertSame('title en', $this->title($article->getTranslation($de)), 'Missing language: the fallback one.');
        self::assertNull($article->getTranslation($de, fallback: false));
        self::assertSame($article, $article->getTranslation($fr)?->getTranslatable());
    }

    public function testTheDisplayTranslationFallsBackOnTheSiteLanguagesThenAnyOne(): void
    {
        $fr = $this->fixtures->language('fr');
        $en = $this->fixtures->language('en');
        $de = $this->fixtures->language('de');
        $it = $this->fixtures->language('it');
        $this->siteContext()->setSite($this->fixtures->site('alpha', [$fr, $en, $de], $fr));
        $this->languageContext()->setLanguages($en, $fr);

        $article = $this->article(['it' => $it, 'de' => $de]);
        $this->entityManager()->persist($article);
        $this->entityManager()->flush();

        self::assertNull($article->getTitle(), 'The current translation does not fall back on any language.');
        self::assertSame('title de', $this->title($article->getDisplayTranslation()), 'Neither current nor default: a site language.');

        $article->addTranslation($this->translation($fr, 'fr'));
        self::assertSame('title fr', $this->title($article->getDisplayTranslation()), 'The default language before the other site languages.');

        $article->addTranslation($this->translation($en, 'en'));
        self::assertSame('title en', $this->title($article->getDisplayTranslation()), 'The current language first.');

        // Not loaded nor persisted (no language context), `it` added first: the lowest language id (de).
        self::assertSame('title de', $this->title($this->article(['it' => $it, 'de' => $de])->getDisplayTranslation()));
        self::assertNull(new Article('empty')->getDisplayTranslation());
    }

    public function testMappingConventions(): void
    {
        $translation = $this->entityManager()->getClassMetadata(ArticleTranslation::class);
        $article = $this->entityManager()->getClassMetadata(Article::class);
        $media = $this->entityManager()->getClassMetadata(Media::class)->getAssociationMapping('languages');

        self::assertSame('article_id', $translation->getSingleAssociationJoinColumnName('translatable'));
        self::assertSame(['article_id', 'language_id'], $translation->table['uniqueConstraints']['article_translations_language_unique']['columns'] ?? null);
        self::assertSame(ArticleTranslation::class, $article->getAssociationTargetClass('translations'));
        self::assertSame('site_id', $article->getSingleAssociationJoinColumnName('site'));
        self::assertInstanceOf(ManyToManyOwningSideMapping::class, $media);
        self::assertSame('media_language', $media->joinTable->name);
        self::assertSame(['media_id', 'language_id'], $media->joinTableColumns);

        // Overridden join table name (Laravel pivot), its default columns renamed too.
        $document = $this->entityManager()->getClassMetadata(Document::class);
        $languages = $document->getAssociationMapping('languages');
        self::assertInstanceOf(ManyToManyOwningSideMapping::class, $languages);
        self::assertSame('language_document', $languages->joinTable->name);
        self::assertSame(['document_id', 'language_id'], $languages->joinTableColumns);
        self::assertSame('SET NULL', $document->getAssociationMapping('site')->joinColumns[0]->onDelete ?? null);
    }

    /**
     * A new, unpersisted article with one translation per language, in the given order.
     *
     * @param array<string, Language> $languages by ISO code
     */
    private function article(array $languages): Article
    {
        $article = new Article('translated');

        foreach ($languages as $iso => $language) {
            $article->addTranslation($this->translation($language, $iso));
        }

        return $article;
    }

    /**
     * A new article translation in `$language`, titled `title <iso>` with the slug `slug-<iso>`.
     */
    private function translation(Language $language, string $iso): ArticleTranslation
    {
        $translation = new ArticleTranslation();
        $translation->setLanguage($language);
        $translation->setTitle('title ' . $iso);
        $translation->setSlug('slug-' . $iso);

        return $translation;
    }

    private function title(?object $translation): ?string
    {
        return $translation instanceof ArticleTranslation ? $translation->getTitle() : null;
    }

    private function siteContext(): SiteContext
    {
        return self::getContainer()->get(SiteContext::class);
    }

    private function languageContext(): LanguageContext
    {
        return self::getContainer()->get(LanguageContext::class);
    }

    private function entityManager(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }
}
