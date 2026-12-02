<?php

declare(strict_types=1);

namespace Gingerminds\MultisiteBundle\Model;

use Doctrine\Common\Collections\Collection;
use Gingerminds\MultisiteBundle\Entity\Language\LanguageInterface;

/**
 * An entity whose language dependent fields live in a translation entity, one
 * row per language. TranslatableMetadataListener maps the `translations`
 * relation, ContextEntityListener gives each entity the current languages.
 */
interface TranslatableInterface
{
    /**
     * @return class-string<TranslationInterface>
     */
    public static function getTranslationEntityClass(): string;

    /**
     * @return Collection<int, TranslationInterface>
     */
    public function getTranslations(): Collection;

    public function addTranslation(TranslationInterface $translation): void;

    public function removeTranslation(TranslationInterface $translation): void;

    /**
     * The translation in the current language, else in the fallback one (null when
     * neither exists); without language context, the first translation.
     */
    public function getCurrentTranslation(): ?TranslationInterface;

    /**
     * The translation in `$language` (null: the current one), falling back to the
     * fallback language one when it does not exist and `$fallback` is true.
     */
    public function getTranslation(LanguageInterface|int|null $language = null, bool $fallback = true): ?TranslationInterface;

    /**
     * The translation to display in the back office: in the current language, else the
     * fallback (default) one, else the other site languages in order; without them, the
     * translation of the lowest language id. Null only without translation.
     */
    public function getDisplayTranslation(): ?TranslationInterface;

    /**
     * Ids of the languages to try, best first, for the current translation and for the back
     * office display (set by ContextEntityListener).
     *
     * @param \Closure(): list<int>        $languageIds
     * @param (\Closure(): list<int>)|null $displayLanguageIds
     */
    public function setTranslationLanguages(\Closure $languageIds, ?\Closure $displayLanguageIds = null): void;
}
