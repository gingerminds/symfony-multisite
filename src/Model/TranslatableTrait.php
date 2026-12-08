<?php

declare(strict_types=1);

namespace Gingerminds\MultisiteBundle\Model;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Gingerminds\CoreBundle\Model\EagerLoad;
use Gingerminds\MultisiteBundle\Entity\Language\LanguageInterface;
use Gingerminds\MultisiteBundle\Exception\MappingException;

/**
 * Implements TranslatableInterface. The translation class defaults to the
 * entity class followed by `Translation` (`Product` → `ProductTranslation`):
 * override getTranslationEntityClass() otherwise.
 *
 * The translations and their language are eager loaded on every repository read
 * (`#[EagerLoad]`): no query per row on lists.
 */
trait TranslatableTrait
{
    /**
     * Mapped by TranslatableMetadataListener (target: getTranslationEntityClass()).
     *
     * @var Collection<int, TranslationInterface>
     */
    #[EagerLoad(paths: ['language'])]
    protected Collection $translations;

    /**
     * @var (\Closure(): list<int>)|null
     */
    private ?\Closure $translationLanguages = null;

    /**
     * @var (\Closure(): list<int>)|null
     */
    private ?\Closure $displayLanguages = null;

    public static function getTranslationEntityClass(): string
    {
        $class = static::class . 'Translation';

        if (!is_a($class, TranslationInterface::class, true)) {
            throw MappingException::invalidRelatedClass($class, TranslationInterface::class, static::class, 'getTranslationEntityClass');
        }

        return $class;
    }

    public function getTranslations(): Collection
    {
        return $this->translations ??= new ArrayCollection();
    }

    public function addTranslation(TranslationInterface $translation): void
    {
        $translation->setTranslatable($this);

        if (!$this->getTranslations()->contains($translation)) {
            $this->getTranslations()->add($translation);
        }
    }

    public function removeTranslation(TranslationInterface $translation): void
    {
        $this->getTranslations()->removeElement($translation);
    }

    public function getCurrentTranslation(): ?TranslationInterface
    {
        $ids = null !== $this->translationLanguages ? ($this->translationLanguages)() : [];

        if ([] === $ids) {
            $first = $this->getTranslations()->first();

            return false === $first ? null : $first;
        }

        foreach ($ids as $id) {
            $translation = $this->findTranslation($id);

            if (null !== $translation) {
                return $translation;
            }
        }

        return null;
    }

    public function getTranslation(LanguageInterface|int|null $language = null, bool $fallback = true): ?TranslationInterface
    {
        if (null === $language) {
            return $this->getCurrentTranslation();
        }

        $translation = $this->findTranslation($language);

        if (null !== $translation || !$fallback || null === $this->translationLanguages) {
            return $translation;
        }

        $ids = ($this->translationLanguages)();
        $fallbackId = $ids[\count($ids) - 1] ?? null;

        return null !== $fallbackId ? $this->findTranslation($fallbackId) : null;
    }

    /**
     * The translation to display in the back office: in the current language, else the
     * fallback (default) one, else the other site languages in order; without them, the
     * translation of the lowest language id. Null only without translation.
     */
    public function getDisplayTranslation(): ?TranslationInterface
    {
        foreach (null !== $this->displayLanguages ? ($this->displayLanguages)() : [] as $id) {
            $translation = $this->findTranslation($id);

            if (null !== $translation) {
                return $translation;
            }
        }

        $translations = $this->getTranslations()->toArray();
        usort(
            $translations,
            static fn (TranslationInterface $a, TranslationInterface $b): int => ($a->getLanguage()?->getId() ?? \PHP_INT_MAX) <=> ($b->getLanguage()?->getId() ?? \PHP_INT_MAX),
        );

        return $translations[0] ?? null;
    }

    public function setTranslationLanguages(\Closure $languageIds, ?\Closure $displayLanguageIds = null): void
    {
        $this->translationLanguages = $languageIds;
        $this->displayLanguages = $displayLanguageIds;
    }

    private function findTranslation(LanguageInterface|int $language): ?TranslationInterface
    {
        foreach ($this->getTranslations() as $translation) {
            if ($translation->isFor($language)) {
                return $translation;
            }
        }

        return null;
    }
}
