# Changelog

All notable changes to this bundle are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and this project adheres to [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added

- `TranslationInterface::getTranslatableEntityClass()` may return an interface (an overridable
  owner, resolved by `resolve_target_entities`): `TranslatableMetadataListener` joins it on the
  column without the `Interface` suffix (`ProductInterface` → `product_id`) and runs before the
  Doctrine resolver. The unique (owner, language) constraint is not added when one is declared on
  these columns, whatever its name.
- Site access per user, opt-in: `SiteRestrictedUserInterface` / `UserSitesTrait` on the project
  user (`all_sites`, `user_sites`). The current site, the site switcher, the site list and edit
  page are limited to the user's sites (an `X-Site-Id` naming another site is a 403); the **Sites**
  card of the user form for a super admin or the holders of the new `assign sites` permission;
  `sites` filter of the user list and API. See
  `docs/SiteAccess.md`.
- `TranslatableInterface::getDisplayTranslation()` (`TranslatableTrait`): the translation shown in
  the back office, in the current language, else the fallback (default) one, else the other
  languages of the site in order, else the lowest language id; null only without translation
  (`LanguageContext::displayIds()`, given by `ContextEntityListener`). `getCurrentTranslation()`
  and `getTranslation()` (API) are unchanged.
- `unknown_host` option: a request whose host matches no site (and without `X-Site-Id`) falls
  back to the first site (`first_site`, default) or is a 404 (`not_found`); the admin always
  falls back.

### Changed

- Requires Symfony 8.2 and `gingerminds/symfony-core` 1.11 (CSRF listener of Symfony 8.2).
- **The Google service account credentials are encrypted by Doctrine** with the `#[Encrypted]`
  attribute of Symfony KeyManagement (experimental in 8.2), key
  `gingerminds_multisite.google_credentials` (`SiteInterface::GOOGLE_CREDENTIALS_KEY`), instead of
  `CredentialsEncryptor`. BC breaks:
  - `KeyManagementBundle` must be registered, with a `key_management.clients` client holding that
    key (see `docs/Installation.md`); the bundle refuses to boot without it;
  - `sites.google_service_account_credentials` is a binary column (schema migration), the values
    encrypted with `APP_SECRET` cannot be read anymore: paste the JSON keys again;
  - `getEncryptedGoogleCredentials()` / `setEncryptedGoogleCredentials(?string)` are replaced by
    `getGoogleCredentials()` / `setGoogleCredentials(?array)` (decoded JSON);
  - removed: `CredentialsEncryptor`, `CredentialsEncryptionException`, the
    `translation.encryption_key` option and the `ext-sodium` requirement;
  - requires `doctrine/doctrine-bundle` 3.4 and `doctrine/orm` 3.8.
- **Every language of `TranslationsType` is optional** (`gingerminds/laravel-multisite` #50806):
  the default language is no longer required (no `*` on its tab), a language filled in is
  validated, one left empty is neither created nor validated and its existing translation is
  removed, the default language one too. At least one translation must remain
  (`gingerminds_multisite.translation.at_least_one_required`, `validators` domain); a persisted
  translation in a language absent from the form counts. `default_language` only flags the
  language in the view (`translation_languages[<id>].default`).
- **BC break** — `TranslatableInterface` gets `getDisplayTranslation()` and
  `setTranslationLanguages(\Closure $languageIds, ?\Closure $displayLanguageIds = null)`: an entity
  implementing it without `TranslatableTrait` must add them.
- **BC break** — requires `gingerminds/symfony-core` ^1.10.1:
  - the bundle extends the core `AbstractResourceBundle`: the site and language admin resources are
    registered on load (below the project `gingerminds_core.resources`), `resources.*.api: false`
    removes an entity from the API;
  - an entity overriding `Site` inherits its `#[ApiResource]` (no copy to keep in sync);
  - `#[Cacheable]`, `#[CacheCascade]`, `#[Sortable]`, `#[Searchable]` and `#[EagerLoad]` on the
    entities instead of the removed core interfaces; `TranslatableTrait` eager loads the
    translations and their language (`getTranslationEagerLoads()` removed, `make:gm:* --translated`
    no longer generates `getEagerLoads()`);
  - `GET /api/sites`: API Platform Doctrine provider and core list contract (`order[code]=asc`,
    `search=`);
  - `#[SiteScoped]` / `#[LanguageScoped]` attributes instead of `SiteScopedInterface` /
    `LanguageScopedInterface`; the context headers are documented by the bundle's own metadata
    factory (the core `HeaderParameterRegistry` is gone);
  - the cache context resolver decorates `gingerminds_core.cache.context_resolver` (no compiler pass);
  - site and language permissions checked by the core `ResourceVoter` (`SiteVoter` / `LanguageVoter`
    removed), `SiteController` / `LanguageController` follow the core `AbstractCrudController`
    (no `CrudContext`);
  - the Google credentials are encrypted by `SiteType` (`setter` of the field) instead of
    `SiteRepository::beforeSave()`.
- The current language is the Symfony locale out of the admin (request, translator, Intl, Twig).
- `Accept-Language` resolved by `Request::getPreferredLanguage()`: quality values honoured;
  `/api/translations` answers the next accepted locale, else the site default one (was nothing).
  `AcceptLanguage` removed.
- Twig functions attribute based (`#[AsTwigFunction]`): no translation service built with Twig.
- `SiteSwitchController` / `TranslationRefreshController`: `AbstractController`,
  `#[IsCsrfTokenValid]` (an invalid token is the core flash and redirection), `#[IsGranted]`;
  the translations refresh only targets the sites of the user.
- Default language check of `SiteType`: a `Callback` constraint (no `translator` argument).
- The translations refresh fetches them again while the cached ones keep being served
  (`TranslationService::refreshForSite()`, `resetCacheForSite()` removed): no gap where every
  request calls Google.
- `UniqueTranslationSlugValidator` takes the `property_accessor` service; the xlsx is read by the
  Xlsx reader (no temporary `.xlsx` rename).

### Removed

- Dead code: `TranslationService::isEnabled()` and `getTranslationsForSiteAndLocale()`,
  `LanguageContext::has()`, `SiteInterface::getFrontUrls()` (the trait keeps it), the
  `gingerminds_multisite.repository.*` aliases (the repositories keep their class id) and the
  `gm_multisite_admin_site()` Twig function (`gm_current_site()`).
- `SiteQuery` (`getFilters()->disable(SiteFilter::NAME)` and a plain condition instead).

### Fixed

- No `tabindex` on the tab panes of the translations form theme and of the `make:gm:* --translated`
  form template (SonarQube: `tabindex` on non interactive elements).

## [1.2.0] - 2026-10-21

### Added

- `translation_fallback` option (default `true`, as Laravel): `false` removes the fallback language
  from the translations of the API requests (under `gingerminds_core.api.prefix`): a missing
  translation gives `null` fields, the rows stay. The admin and the other requests always fall
  back. `LanguageContext::fallsBack()`.

## [1.1.0] - 2026-10-21

### Added

- Form include slots of the core 1.7 form layout on the site and language forms
  (`site_form_main|sidebar`, `language_form_main|sidebar`) and on the `make:gm:* --translated`
  form template, e.g. for the fields another bundle adds to `SiteType`.

### Changed

- Requires `gingerminds/symfony-core` ^1.7.

## [1.0.0] - 2026-10-05

### Added

- `GingermindsMultisiteBundle` skeleton (`gingerminds_multisite` configuration: overridable
  `site` / `language` resources, `translation` options) and its test application.
- `Site` and `Language` entities (overridable `BaseSite` / `BaseLanguage` mapped superclasses,
  `gingerminds_multisite.resources.*.entity`), `site_language` (`is_default`) and
  `site_front_urls` tables, same schema as `gingerminds/laravel-multisite`.
- Admin CRUD of sites and languages (core resources `site` / `language`, `view|edit|delete
  sites|languages` permissions), in the core "Administration" menu section.
- Google service account credentials encrypted at rest (libsodium, key
  `gingerminds_multisite.translation.encryption_key`, `%kernel.secret%` by default), never
  redisplayed: a blank field keeps them.
- Admin site switcher at the bottom of the sidebar, above the user menu
  (`gingerminds_core.admin_includes.sidebar_bottom`), shown only when there is more than one
  site (`admin_site_id` session key).
- Current site and language: `SiteContext` (admin switcher choice in session, then `X-Site-Id`
  header, request host, first site) and `LanguageContext` (Accept-Language among the site
  languages, site default language as fallback), resolved once per main request or set
  explicitly (`setSite()`, `setLanguages()`); `gm_current_site()` / `gm_current_language()`.
- The core API response cache varies with the current site and language
  (`SiteLanguageCacheContextResolver`).
- `SiteContextedInterface` / `SiteContextedTrait` (`site_id`, current site on creation) and the
  `gingerminds_site` Doctrine filter (current site and shared rows, enabled on HTTP requests);
  `SiteQuery::restrict()` for an explicit site scope.
- `LanguageContextedInterface` / `LanguageContextedTrait` (`<entity>_language` join table) and
  the `gingerminds_language` Doctrine filter.
- `TranslatableInterface` / `TranslatableTrait`, `TranslationInterface` / `TranslationTrait`
  (`<Entity>Translation`, `<owner>_id` + `language_id`, mapped automatically): current
  translation with fallback, `getTranslation()`; `HasTranslatedTitleAndSlugTrait`.

- `TranslationsType` (`translations` of a TranslatableInterface entity): one `entry_type` form
  per language of the current site (every language without site), keyed by language id,
  rendered as tabs (global form theme `@GingermindsMultisite/form/translations_theme.html.twig`).
  The default language is required; an optional language left empty is neither created nor
  validated, and removed when it existed.
- `#[UniqueTranslationSlug]` on a translation entity: slug unique per language and, for a site
  contexted owner, per site (shared rows conflict with every site).
- `GET /api/sites`, public: `id`, `code`, `url`, `languages`, `default_language` (null when
  none), `front_urls`; paginated, sortable, cached per site and language.
- `X-Site-Id` and `Accept-Language` headers documented on the operations of the API resources
  implementing `SiteScopedInterface` / `LanguageScopedInterface` (extended by the site contexted,
  language contexted and translatable interfaces; implemented by `/api/translations`).
- Front translations from a per-site Google Drive xlsx (`translation.enabled`):
  `GET /api/translations` (public; current site or `?site=` id/code; Accept-Language locale
  only when sent), `TranslationService` cached `translation.cache_ttl` seconds (0: until the
  next refresh; a Google error is cached one minute), errors logged to the
  `translation.log_channel` Monolog channel (`var/log/google.log` file handler prepended).
  `TranslationSourceInterface` (`gingerminds_multisite.translation.source`) to read the file
  from elsewhere.
- Admin "Refresh translations" button on the site form (`manage translations` permission,
  synced by `gingerminds:permissions:sync`): `RefreshSiteTranslations` Messenger message,
  handled right away without Messenger.
- `--translated` option of `make:gm:resource`, `make:gm:entity`, `make:gm:form` and
  `make:gm:crud-controller` (with symfony/maker-bundle): translatable entity and its
  `<Name>Translation` entity (`<name>_translations`, no field), `<Name>TranslationType` and a
  `translations` TranslationsType field, admin `_form` template with General / Translations
  tabs (the language tabs in the second, the first invalid tab open).

### Changed

- Documentation: installation, configuration, context, entities & traits, forms, API, front
  translations, commands and the "Coming from laravel-multisite" guide.
- Development: the Makefile runs PHP in the `composer` image (zip extension of PhpSpreadsheet),
  `config.platform.ext-gd` (as the Laravel package); `symfony/doctrine-bridge` and
  `symfony/property-access` required explicitly.

### Fixed

- `LanguageContextedTrait` with an overridden join table name (e.g. the Laravel `language_media`
  pivot): its language column is `language_id`, no longer `language_interface_id`.
