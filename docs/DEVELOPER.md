# Developer guide

Architecture, the Supertext API, WPML, tests, CI, the demo and releasing for **Supertext for WPML**. Users: [user guide](USER_GUIDE.md); administrators: [installation guide](INSTALLATION.md).

## Why a separate plugin

[Supertext for Polylang](https://github.com/Supertext/Wordpress-Polylang-Supertext-Translation) registers Supertext as a machine-translation *service* inside Polylang Pro and reuses Polylang's export/import pipeline. WPML has nothing comparable for third parties: its machine translation runs on WPML's servers (Advanced Translation Editor), and translation services go through WPML's Translation Proxy, which needs a partnership with OnTheGoSystems. The old combined plugin ([polylang-supertext](https://github.com/supertext/polylang-supertext)) had both behind one interface; this time the two are independent plugins.

So this plugin brings its own pipeline and talks to WPML only through WPML's **public hooks** (`apply_filters` / `do_action`, see the [WPML hooks reference](https://wpml.org/documentation/support/wpml-coding-api/wpml-hooks-reference/)). Everything that doesn't depend on the multilingual plugin (Supertext SDK, order API client, translation files, Plugin Health reporting, preview links) is the same code as the Polylang plugin, in the namespace `Supertext\Wpml`.

## Architecture

```
supertext-wpml.php                 bootstrap: autoloader (Supertext\Wpml\ → includes/), translations, hooks
includes/
  Wpml/Wpml.php, Language.php      everything asked of WPML (hooks only)
  Content/Collector.php            what of a post is translated (one list for AI, orders and files)
  Content/Content_Splitter.php     post content → parts to translate / to keep (no WordPress dependency)
  Content/Writer.php               writes translations into the WPML translation (create + link, or update)
  Content/Links.php                links in translated HTML → the target language (no WordPress dependency)
  Content/Images.php               a translation's own images kept on the next translation (no WordPress dependency)
  Content/Post_Links.php           the WordPress side of both: URL → post → translation, image record in post meta
  Machine_Translation/
    Ai_Settings.php                option supertext_wpml_ai, language mapping, its form
    Client.php                     AI translation through the SDK (review routing, error messages)
    Translator.php                 one post into one language: Collector → Client → Writer
    Language_Codes.php             WordPress locale → Supertext code (no WordPress dependency)
    Wp_Http_Transport.php          SDK HTTP over wp_remote_request()
  Admin/
    Page.php                       Supertext → Settings (status, AI, professional) and Debug
    Editor_Box.php                 the Supertext box in the editor
    Bulk_Actions.php               AI / human bulk actions, quote (AJAX)
    Settings.php                   option supertext_wpml_settings (orders, write-back, features, reports)
    Orders_Page.php, Files_Page.php
    Images_Page.php                Supertext → Images: image records, Mark as checked (admin-post)
  Human_Translation/               order API client, translation types, orders registry, REST callback, write-back, source lock
  Files/                           translation files glue (no WordPress dependency) + Wpml_File_Store
  Reporting/                       Commando Center / Plugin Health glue
  Preview/, Integrations/          secret preview links, VibeBoost screenshots, YOOtheme layout walker
  Sdk/, PluginHealth/              bundled copies — never edit (see below)
```

### WPML hooks used (`includes/Wpml/Wpml.php`)

| Need | Hook |
| --- | --- |
| WPML active | `ICL_SITEPRESS_VERSION` and `has_filter( 'wpml_active_languages' )` |
| Languages (code, name, `default_locale`) | `wpml_active_languages` (`skip_missing => 0`) |
| Default / current language, switching | `wpml_default_language`, `wpml_current_language`, `wpml_switch_language` |
| Is a post type / taxonomy translated | `wpml_is_translated_post_type`, `wpml_is_translated_taxonomy` |
| Language and group (`trid`) of a post or term | `wpml_element_language_details` (terms: by term_taxonomy_id) |
| All translations of a group | `wpml_get_element_translations` (`post_<type>`) |
| Term translation | `wpml_object_id` |
| Link a new translation | `wpml_set_element_language_details` (`post_<type>` / `tax_<taxonomy>`, `trid`, `source_language_code`) |
| Custom field settings | `wpml_setting` → `translation-management` → `custom_fields_translation` (0 ignore, 1 copy, 2 translate, 3 copy once) |
| Texts in block attributes (ACF blocks) | `wpml_found_strings_in_block` (block → `{ id, name, value, type }` list) and `wpml_update_strings_in_block` (block, `id => [ lang => { value, status: 10 } ]`, lang → block); answered by ACF Multilingual. These are filters the plugin applies, so the WPML stand-in needs nothing for them. |
| String packages (String translations page, needs WPML String Translation) | `wpml_pt_all_packages` (all packages; those with a `post_id` belong to a post and are left out), the package's `get_package_strings()` and `get_package_language()`, `wpml_get_translated_strings` (package → `name => [ lang => { value, status } ]`; WPML registers it only in admin, REST and cron) and `wpml_add_string_translation` (string id, lang, value, status 10). Filter `supertext_wpml_string_packages` changes the list. |
| Domain strings (String translations page: theme and plugin texts, widgets, …) | **No hook lists them**, so `Strings\String_Store` reads WPML String Translation's tables directly: `{prefix}icl_strings` (`string_package_id IS NULL`, grouped by `context` = text domain) and `{prefix}icl_string_translations` (`value`, else `mo_string`). Saved with `wpml_add_string_translation` like package strings. The listed domains are the option `supertext_wpml_string_domains` (unset: all but `default` and WPML's own, `String_Store::default_domains()`), filter `supertext_wpml_string_domains`. The WPML stand-in has no String Translation, so the e2e tests don't cover this page. |

A language's Supertext code comes from its WPML **default locale** (`de_CH`), the WPML code (`de`, `pt-br`) only when WPML has no locale. Reading and writing switch WPML's current language to the post's language (`Wpml::in_language()`), because WPML filters term queries by it.

### What is translated (`Content\Collector`)

Each text has a context that is stable for the same source, used as `data-st-id` key (AI), `data-st-ctx` (order files, base64) and XLIFF/HTML segment key (translation files):

| Context | Text | Sent as |
| --- | --- | --- |
| `title` | title | text |
| `excerpt` | excerpt | HTML |
| `content:<n>` | part n of the content (`Content_Splitter`) | HTML |
| `block:<id>` | a text in a block's attributes, e.g. an ACF block field (`Content\Block_Strings`); `<id>` is WPML's string id (md5 of block name and text) | HTML for rich text, else text |
| `yootheme:<path>` | YOOtheme Pro layout prop (`Integrations\YooTheme\Layout`) | HTML |
| `meta:<key>` | custom field WPML *translates*, single non-numeric string value | text, HTML if it has tags |
| `term:<taxonomy>:<id>` / `term_description:…` | name / description of a term without a translation in the target language | text / HTML |

`Content_Splitter` keeps HTML comments (block delimiters with their JSON attributes, YOOtheme's layout comment, `<!--more-->`), parts without visible text (`<hr/>`, images, shortcodes only, `&nbsp;`) and surrounding white space; every other part — one block's HTML — is one text, so a sentence is never split at its formatting (the rich-text rule of the Supertext API). Filters: `supertext_wpml_meta_keys` (fields to translate), `supertext_wpml_collected_entries` (the whole list).

**Block attributes (ACF blocks).** Some blocks keep their text in the block comment's JSON, not in its HTML: an ACF block is `<!-- wp:acf/text {"data":{"text":"…","_text":"field_…"}} /-->`. `Content\Block_Strings` parses the content (`parse_blocks()`, inner blocks included) and asks WPML's block hooks for each block's texts, the way WPML's own translation editor does; ACF Multilingual answers them and follows each field's translation preference (*Translate*, *Copy*, *Copy once*, *Don't translate*). Without ACFML, `Content\Acf_Block_Data` reads `acf/*` blocks itself: every text value in `data` (repeaters and groups included), never `_…` field references, `field_…` keys, numbers and switches (`"0"`, `"1"`), or single words that are links, e-mail addresses, paths, file names or colours. Its ids are ACFML's (md5 of block name and text), so adding ACFML later keeps the contexts. The Writer puts the translations back with `wpml_update_strings_in_block` (or `Acf_Block_Data::apply()`) and `serialize_blocks()`, only when a block changed; shortcodes inside the texts stay as they are.

### Writing (`Content\Writer`)

Creates the translation with `wp_insert_post()` (draft, or published for human orders set to *Published*), links it with `wpml_set_element_language_details` to the source's `trid`, or updates the existing one with `wp_update_post()` (status unchanged unless *Published*). Content is rebuilt from the **source** with the translated parts; title, excerpt and fields fall back to the existing translation's (or, for a new one, the source's) values. *Copy* fields are copied, *copy once* fields and `_thumbnail_id`, `_wp_page_template` only into a new translation. Terms: existing term translation, else a new term from the translated name (slug with `-<code>` if taken) linked with `tax_<taxonomy>`; terms without either are left out; terms of untranslated taxonomies are copied. Parent: the parent's translation. Action after saving: `supertext_wpml_translation_saved( $id, $source, $target, $map )`.

Before saving, `Content\Post_Links::apply()` treats the rebuilt content (all three paths: AI, orders, files):

- **Links** (setting `translate_links`, on by default): `Links::localize()` hands every `href` (without query and anchor) to `Post_Links::resolver()`: own-site addresses (absolute, root-relative, `www.` or not) go through `url_to_postid()` in the source language; a post in the source language with a translation into the target language (`Wpml::post_translation()`) gets that translation's `get_permalink()` in the target language (a draft: `?page_id=`), the home page the target language's `home_url()`. Everything else stays. No new WPML hooks.
- **Images**: `Images::merge()` lines up the image slots (the n-th `core/image` block, or the n-th `<img>` of classic content) of the new content with the translation's current content and the record of the last translation (post meta `_supertext_images`: `slot`, `originalSrc`, `src`, `status` `same`/`own`/`check`, `reason` `originalChanged`/`noRecord`/`layoutChanged`). Same source image as last time and the translation has another → the translation's whole block is kept with the new `alt` and `figcaption` (`own`); source image replaced → the new one, `check` if the translation had its own; no record (translated before 1.5) → its own kept, `check`; a different number of images → the source's, changes `check`. Images are compared by file (`identity()`: no size suffix, `-scaled`, query or scheme), so media translations of the same file are the same image. A new translation gets a record with every image `same`. *Mark as checked* (`Images_Page::handle_checked()`) sets a slot to the translation's image now (`own`, or `same` if it's the original's).

`Machine_Translation\Translator` refuses to translate a translation into its original's language (`supertext_would_overwrite_original`) and, without `$overwrite`, a language that already has a translation (`supertext_already_translated`; the bulk action never overwrites, the editor box asks first).

## Supertext AI translation API

AI file translation API v1 through the bundled **Supertext PHP SDK** ([Supertext-API-SDK-Guide](https://github.com/Supertext/Supertext-API-SDK-Guide)): one HTML file per post (`<div data-st-id="N">` per text), `POST /translate/ai/file` → poll `GET …/{id}/status` (every 2 s, up to 180 s) → `GET …/{id}/translation` → `DELETE`. `Authorization: Supertext-Auth-Key <key>` (a pasted prefix is stripped), HTTP 429 retried up to 4 times (`Retry-After`, else 1/2/4/8 s), `User-Agent: supertext-wordpress-wpml/<version>`. The call blocks the request while polling (`set_time_limit` is raised where allowed). Errors become `WP_Error` codes `supertext_<code>` with a translated message (`Client::to_wp_error()`).

**Classic API and the platform API (API v2).** The setting *Classic API* (`supertext_wpml_ai.classic_api`, a checkbox above the API key, whose help text switches with it, ticked by default for new and existing installations; `Client::is_classic()`) chooses the API. Ticked: API v1 as above (`includes/Sdk/V1`). Unticked: Supertext's platform API (`includes/Sdk/V2`, `https://api-platform.supertext.com/v1/`, `Authorization: Bearer st_live_…`, a pasted `Bearer ` is stripped): segments go through `translate/ai/text` (≤ 10,000 characters per request, `tag_handling: html` for HTML segments), longer ones through its file endpoint as HTML; the key check (`Client::is_api_key_valid()` and the version reports' checker in `Reporting`) is `GET account`, with the V2 `Protocol::apiKeyFingerprint()`. The *Environment* picks the platform API's address too (`Client::ENVIRONMENTS_V2`, `v2_url( environment_name() )`; `SUPERTEXT_API_V2_URL` wins). Translation review doesn't apply (the review service speaks v1 only, `route_for()` returns the platform API). Errors map to the same `supertext_<code>` codes (`Client::to_wp_error_v2()`), plus `supertext_insufficient_credit` (402) and `supertext_invalid_request` (422). The Classic API stays the default because the platform API doesn't keep links and lists reliably yet (a linked phrase loses its link, links are doubled, list items move into links; November 2026).

| Filter | Default | Purpose |
| --- | --- | --- |
| `supertext_wpml_endpoint` | the environment's URL, `https://api.supertext.com/v1/` | API base URL (Classic API) |
| `supertext_wpml_endpoint_v2` | `SUPERTEXT_API_V2_URL` (constant, else env), else `https://api-platform.supertext.com/v1/` | Platform API base URL (*Classic API* unticked) |
| `supertext_wpml_review_endpoint` | `SUPERTEXT_REVIEW_URL` (constant, else env), else `https://localizationreview-production.up.railway.app/v1/` | Review service for languages with *Translation review* (`''` = off) |
| `supertext_wpml_hide_wpml_duplicate_actions` | `true` | Removes WPML's duplicate bulk actions (*Translate independently*, *Overwrite with … content*) from the posts and pages lists (`Bulk_Actions::remove_wpml_duplicate_actions()`); `false` keeps them, for sites that use WPML's duplicates |
| `supertext_wpml_language_code` | mapping, else exact match, else SDK default | Supertext target code of a `Wpml\Language` (`''` = unsupported); wins over the drop-down |
| `supertext_wpml_poll_interval` / `_poll_timeout` | 2 / 180 s | Polling |
| `supertext_wpml_meta_keys`, `supertext_wpml_collected_entries` | WPML's *Translate* fields / the collected list | What is sent |
| `supertext_wpml_yootheme_fields`, `supertext_wpml_yootheme_skip_content_types` | `content, title, meta, alt, image_alt` / `code` | YOOtheme props |
| `supertext_wpml_human_services`, `supertext_wpml_quote_currency`, `supertext_wpml_accept_language`, `supertext_wpml_screenshot_endpoint`, `supertext_wpml_order_url_locale` | | Professional orders (as in the Polylang plugin) |


Shortcodes registered in WordPress travel as empty `<span data-st-sc="N"></span>` placeholders (`Machine_Translation\Shortcodes`, in `Client::translate_segments()`) and are put back unchanged; otherwise the translation turns their quotes typographic (`[wpforms id=”2784”]`) and WordPress no longer recognises them. A placeholder the translation lost gets its shortcode appended to the text. Professional orders don't protect them yet.

### Language codes

Supertext accepts only the codes of its `GET features` list (the SDK's `Languages`): sources bare (`en`), targets regional for de/en/fr/it/pt (`de-CH`, `en-US`, `pt-BR`), a script for zh/sr (`zh-Hans`, `sr-Latn`), bare for the others (`es`, `nl`). A WPML language resolves by its locale (`Ai_Settings::resolve_target()`, `Language_Codes`, unit-tested): (1) the administrator's drop-down (`supertext_wpml_ai.languages`, WPML code → Supertext code), then the `supertext_wpml_language_code` filter; (2) exact match of the locale (`de_CH` → `de-CH`); (3) the SDK default (`de_DE` → `de-DE`, `zh_CN` → `zh-Hans`, `es_ES` → `es`); (4) the same without `_formal`/`_informal`; (5) else `unsupported_language`: nothing is sent and the editor is told which language to map. One mapping serves both directions (the source is the target code's language, `de-CH` → `de`). Saving keeps only Supertext's targets (`Ai_Settings::sanitize()`), formality only `more`/`less` where Supertext offers it, review as booleans.

### Translation review

A checkbox per WPML language (`supertext_wpml_ai.review`). Translations into such a language go through the review service ([Supertext Localization Review](https://github.com/Supertext/Localization-Review-Supertext-Translation)), which speaks the same API v1 with the same key (so review needs the *Classic API*), stores every segment and serves reviewers' corrections on the next translation. The key check, reports, translation files and orders never use it.

## Professional (human) orders

Same order API client as the Polylang plugin (`Human_Translation\Client`, HTTP Basic with account email + Order API Key, not the SDK): translation types from `GET api/v1/util/ordertype/{ServiceId}` (cached 12 h per environment, ServiceId and back-end language), quote `POST translation/quote` per source language (AJAX `supertext_wpml_quote`), upload of the HTML document (`Human_Translation\Content::render()`, `data-st-ctx` = base64 context, plain-text fields HTML-escaped) and an optional page screenshot (VibeBoost, DocumentTypeId 3), order with `ReferenceData` (signed) and `CallbackUrl` = `/wp-json/supertext-wpml/v1/…`. On completion `Callback` fires `supertext_wpml_order_completed`, `Writeback` downloads the *Final* files and writes them through `Content\Writer`. Order language codes: the WPML locale as BCP 47 (`Language::w3c()`, `de_DE_formal` → `de-DE`). `Source_Lock` blocks deleting a post with an open order.

### Expert review (platform API)

Supertext's *fused* service on the platform API (API v2): the AI translation, checked and corrected by a Supertext expert (*Expert review* in the UI); a briefing orders *Optimisation*, none *Verification*. Offered when `Machine_Translation\Client::is_platform()` (*Classic API* unticked and a key) to users with `edit_posts` (`Reviews::CAPABILITY`), with the same workspace key (`Client::platform_sdk()`).

- `Human_Translation\Review_File` (no WordPress, `ReviewFileTest`): one HTML file per source language for all selected posts, one `<div data-st-ctx>` per text with the value `base64("<post id>\n<context>")`, plain-text fields escaped like an order; `Writeback::parse_html()` + `Review_File::split()` read it back.
- `Human_Translation\Reviews`: AJAX `supertext_wpml_review_quote` → `quote()` (`quoteFusedFile` per file; the files wait in the transient `supertext_wpml_review_quote_<token>`, 1 hour, for that user). The bulk action `supertext_reviewed_translation` sends the token; `place()` deletes it first (one order per quote) and calls `orderFusedFile` per file. Records: option `supertext_wpml_reviews` (not autoloaded); lock per post and language: post meta `_supertext_review_<code>`. At most 50 posts.
- Webhook: `ensure_webhook()` registers `translation.fused_file.completed` / `.failed` at `/wp-json/supertext-wpml/v1/review-webhook` once per address and key, only for public https addresses; the secret is in the option `supertext_wpml_review_webhook`, AES-256-GCM with a key derived from `wp_salt( 'auth' )`. The route verifies the Standard Webhooks signature (`Webhooks::verify()`; `Review_File::headers()` undoes WordPress's `webhook_id`) and only schedules `supertext_wpml_check_review` (WP-Cron).
- `check()`: `getFusedFileStatus`; on `completed` `downloadFusedFile` and one write through `Writeback::save_map()` (`Content\Writer`, *Translation status* applies). No polling; **Update status** on the Orders page (`admin_post_supertext_wpml_check_reviews`) checks every open review.
- Not in the live E2E run (paid).

### String translations

`Admin\String_Translations_Page` (*Supertext → String translations*) lists WPML String Translation's packages through `Strings\String_Store` (rows keyed by string id, group = *Kind: Title*) in the same grid as the Polylang plugin (`Admin\String_Table`, `assets/js/string-table.js`). AI: the ticked strings grouped by source language, `Machine_Translation\Client::translate_strings()` into every other language (plain-text strings HTML-escaped and decoded again). Human orders: `Human_Translation\Human_Strings`, one order per source language, contexts `string:<id>`, `ReferenceData` type `str`; the callback saves the *Final* file (`Writeback::download_map()`) with `String_Store::save()`. Domain strings registered without a package (theme texts found by WPML's scan, widgets, `icl_register_string`) come from WPML's tables (see the hook table above), grouped as *Text domain: …*; the *Text domains* panel (`String_Translations_Page::render_domains()`, admin-post `supertext_wpml_string_domains_save`) chooses which domains are listed.

## Translation files

*Export for translation* / *Import translation* with the SDK's `TranslationFiles` (XLIFF 1.2 or HTML), no API calls. `Files\Translation_File_Glue` (no WordPress dependency, `tests/unit/cases/FileExportImportTest.php`) with `Files\Wpml_File_Store` (segments from `Collector`, permissions, write-back through `Writeback::save_map()` without un-escaping). Job metadata: `plugin` = `supertext-wordpress-wpml`, `reference` = `post:<id>:<WPML code>`, target = the mapped code (else the locale with `-`).

## Commando Center / Plugin Health

Version reports, the automatic key check and the ping (`GET /wp-json/supertext/v1/ping`) through [Supertext Plugin Health](https://github.com/supertext/PluginHealth-Supertext-Translation/tree/main/plugin-health) (bundled in `includes/PluginHealth/`). Plugin id `supertext-wordpress-wpml`, system `WordPress`. Three keys by name: `AI translation` (`supertext_wpml_ai.api_key`, the SDK's `checkApiKey()`), `Professional orders` (account email + Order API Key, Supertext's account check `GET api/v1/translation/accountcheck`, which answers HTTP 200 with `true` or `false`; the order types and the quote answer without checking the credentials; always reported, `missing` until both are set) and `Page screenshots (VibeBoost)` (while page screenshots are on or a VibeBoost key is set): a Pro capture (`fullPage=true`) of `https://supertext-key-check.invalid/`, so VibeBoost checks the key first (401/403 invalid) and a valid key's capture fails at once (500 *Screenshot failed* = ok) — nothing is captured. A 401/403 from a real capture also reports the key as invalid. When: saving the AI settings (`update_option_supertext_wpml_ai`) or the professional settings, the Supertext pages and every AI translation (`onRequest`, on `shutdown`), an AI 401/403, **Test connection**, **Send configuration to Supertext** (plugins, themes and the language mapping: every WPML locale with its Supertext code). Setting `version_reports` (on by default), `SUPERTEXT_VERSION_REPORTS` wins, `SUPERTEXT_REPORT_URL` redirects reports (tests). State in `supertext_wpml_reporter`; keys are never stored or sent, only fingerprints.

The reports and the ping answer name the plugin by its slug, `wordpress-wpml-supertext-translation` (`Reporting::PLUGIN_SLUG`: the GitHub repository name in lower case, the identifier the admin plane, platform-api and Plugin Health share; list in `integrations-demo-assets` → `DEMOS.md`). Before December 2026 they sent `supertext-wordpress-wpml`, which Plugin Health maps to the slug. The User-Agent keeps `supertext-wordpress-wpml`.

## Bundled libraries — never edit

- `includes/Sdk/`: Supertext PHP SDK, namespace `Supertext\Wpml\Sdk`. Update: `scripts/vendor-sdk.sh [ref]` (`SDK_DIR=/path/to/clone` for a local clone); `COMMIT` names the revision.
- `includes/PluginHealth/`: Plugin Health, namespace `Supertext\Wpml\PluginHealth`. Update: `scripts/vendor-plugin-health.sh <tag>`.

Fix them in their own repositories, re-run the script, run the tests, commit with a CHANGELOG entry.

## Interface languages

Text domain `supertext-wpml`; German, French and Italian in `languages/supertext-wpml-{de_DE,fr_FR,it_IT}.po` (formal address), loaded for each user's back-end language (regional locales fall back: `de_CH` → `de_DE`). After changing a `.po`: `php scripts/compile-translations.php`. `tests/unit/cases/TranslationFilesTest.php` checks same keys, placeholders and URLs in all three, current `.mo` files, and that every string in the main file and `includes/` (without `Sdk/`, `PluginHealth/`) is translated.

## Local setup and tests

```sh
cd tests/unit
composer install            # PHPUnit 11, Brain Monkey, PHPStan, WordPress stubs
composer test               # unit tests
composer phpstan            # PHPStan level 5
```

Unit tests cover the content splitter and writer (blocks, YOOtheme), the AI client (mapping, review routing, errors, sanitizing the settings), language codes, translation files, order client, callback, write-back parsing, services, settings, preview links, VibeBoost, the Commando/Plugin Health glue (incl. the WPML language mapping), links to own pages and kept images (`ImagesLinksTest`: slots, records, own images with the new alt and caption, replaced originals, no record, changed layout) and the interface translations.

End-to-end tests (`tests/e2e/`, Playwright) run against a WordPress site with WPML and the plugin: see [tests/README.md](../tests/README.md). For a site without a WPML licence, `tests/e2e/stand-in/wpml-stand-in.php` emulates exactly the WPML hooks above (mu-plugin, never on a real site), and `supertext-stand-in.php` answers the Supertext API with real translations of the demo's sample page (and swallows Plugin Health reports), so no API key is needed. The screenshots in `docs/images/` are taken by `npm run docs:screenshots` (`tests/e2e/docs.spec.js`) on a site with WPML (5.4.0), WPML String Translation and WPForms Multilingual, the demo's sample content (the *String translations* screenshot needs the demo's WPForms form) and the Supertext stand-in. Regenerate them whenever the UI they show changes.

### Docs screenshots and movies (GitHub Actions)

`.github/workflows/docs-media.yml` (*Docs screenshots and movies*; on demand and on pushes to `main` that change the plugin, the demo or `tests/e2e/`) records everything on one fixed address, **`http://wpml-docs.test`** (a hosts entry on the runner), so WPML is registered with a site key of its own and shows no licence or site-key notices:

1. Builds the demo image, starts it with MySQL on the runner, the real WPML (`WPML_ZIP_URL`, the zip in the private `supertext/integrations-demo-assets`) and the Supertext stand-in (`tests/e2e/stand-in/supertext-stand-in.php`); demo accounts with random passwords for that run only.
2. `npx playwright test docs.spec.js` → `docs/images/`, with **real translations**: with the secret `SUPERTEXT_API_KEY` the demo gets the live AI key and the option `supertext_stand_in_live_ai`, so the stand-in lets AI translation requests through to the real API (orders and version reports stay with the stand-in; reports are off anyway). Without the secret (forks) the stand-in translates. Real translations can differ a little between runs, so new images are committed now and then.
3. On a fresh database, the **demo movie** `tests/e2e/movie.mjs` (`npm run movie`): the demo editor opens *Welcome to the Supertext demo*, clicks **Translate** next to German in the Supertext box (the waiting time is cut) and opens the German draft. About 40 seconds, 1280×720, English voice and captions; it writes `docs/images/demo.gif` (silent, shown in the README) and an MP4.
4. On a fresh database **without the plugin** (`DEMO_SKIP_PLUGIN=1`), the **install and configuration movie** `tests/e2e/movie-install.mjs` (`npm run movie:install`, `PLUGIN_ZIP` = the zip the release would build): the administrator uploads and activates the plugin, enters an API key (a made-up placeholder; the stand-in accepts it) and shows the status and the language mapping. MP4 only.
5. Changed images are committed straight to `main` (no pull request to review; the push, made with the workflow's own token, starts no other workflow); both MP4s are attached to the run as the artifact *movies* (for YouTube, not committed).

The run uses placeholder Supertext keys (order credentials, and the AI key in the movies or without the secret, all answered by the stand-in, which also answers the order-type check), turns page screenshots off and clicks **Test connection** before the status screenshot, so the guides show every key check as one *Works* line. Secrets (repository → Settings → Secrets and variables → Actions): `WPML_SITE_KEY_DOCS`, the WPML site key registered for `http://wpml-docs.test` (a development site of Supertext's WPML account, separate from the demo's key), and `WPML_ZIP_TOKEN`, a read-only *Contents* token for `supertext/integrations-demo-assets`. Without them the run fails early instead of recording a site without WPML.

The movies use Supertext's movie kit (`tests/e2e/movie/`: Playwright screencast → ffmpeg; intro and outro cards, captions, cursor; Inter font under the SIL Open Font License in `movie/assets/fonts/`), ffmpeg and Piper (`pip install piper-tts`; without it, or with `MOVIE_VOICE=0`, the movie is silent). Both run locally too, against a demo with WPML and the stand-in: `SITE_URL=… DEMO_EDITOR_EMAIL=… DEMO_EDITOR_PASSWORD=… npm run movie`. Re-record them when the Supertext box, the settings page or the installation steps change.

Voice: Piper voice “alba” (en_GB), trained on a dataset from the University of Edinburgh's Centre for Speech Technology Research, CC BY 4.0 (https://creativecommons.org/licenses/by/4.0/).

## Code quality and security checks

- **OpenSSF Best Practices badge** ([project 17919](https://www.bestpractices.dev/projects/17919), badge in the README): a self-assessment on bestpractices.dev, edited by Remy's GitHub account. It points to `CONTRIBUTING.md`, `SECURITY.md`, the tests, CI and these checks; when one of them changes, update the answers there too.
- **Security scan** workflow (`.github/workflows/security-scan.yml`; on code changes, pull requests, weekly on Monday and by hand): [Semgrep](https://semgrep.dev) (`p/default`, `p/php`, `p/javascript`, `p/secrets`, `p/owasp-top-ten`, `p/github-actions`, `p/dockerfile`) fails on any finding. Accepted findings carry a `nosemgrep: <rule> -- <reason>` comment on the line before; the bundled Supertext SDK and Plugin Health copies are excluded (they are scanned in their own repos). Locally: `pipx install semgrep==1.187.0`, then the `semgrep scan` command from the workflow in the repo root.
- **Base images** in the Dockerfiles are pinned by digest (`image:tag@sha256:…`, OpenSSF Scorecard: *Pinned-Dependencies*), so a build always gets the image that was tested; Dependabot's `docker` entry updates the digests and minor/patch tags weekly (majors are ignored: a new Node or PHP line is a decision). To change a base image by hand, take the new tag's digest from the registry.
- **Scorecard** workflow (`.github/workflows/scorecard.yml`; weekly, on every push to `main` and when branch protection changes): [OpenSSF Scorecard](https://scorecard.dev) scores the repo's security practices (pinned actions, token permissions, branch protection, dependency updates, static analysis); findings appear under *Security → Code scanning*, results are published to the public Scorecard API.
- **Unit tests and PHPStan** (`.github/workflows/unit-tests.yml`): PHPUnit on PHP 8.2 and 8.5; PHPStan level 5 on `supertext-wpml.php` and `includes/` with the WordPress stubs (WPML needs none: only hooks are used). Findings inherited from the Polylang plugin's code are in `phpstan-baseline.neon`; new code must not add any.
- **Checks** (`checks.yml`): actionlint and zizmor on every push and PR, dependency review on PRs. Actions pinned to commit SHAs, `persist-credentials: false`, `permissions: contents: read` by default.
- **Links** (`links.yml`): lychee weekly and on docs changes; broken links open the issue "Broken links in the docs" (exclusions in `.lycheeignore`).
- **Support triage** (`support-triage.yml`): issues labelled `support` from the integrations website's support form are answered, fixed on a `claude/support-<n>` branch or labelled `feature-request` by Claude (same file in every plugin repo).
- **Dependabot** (`.github/dependabot.yml`): weekly, Composer (test tools) and GitHub Actions, minor and patch grouped.
- **GitHub settings** (Remy's setup script): secret scanning with push protection, CodeQL default setup, private vulnerability reporting, "Protect main" ruleset.

Before working in this repo, look at its open code scanning and secret scanning alerts, Dependabot PRs and the "Broken links in the docs" issue.

### Dependency updates

Dependabot's minor and patch updates of the test tools and actions are grouped. `phpunit/phpunit` stays on 11 (12 needs PHP 8.3, the tests run on 8.2, the oldest supported PHP). The demo's base image (`demo/Dockerfile`, pinned by digest) gets digest and patch updates only: a new PHP line (e.g. 8.3 → 8.6) is a decision, because WordPress, WPML and its add-ons have to support it first; change the tag by hand.

## Demo site

`demo/Dockerfile` (build context: the repository root) builds WordPress with this plugin; `demo/docker/entrypoint.sh` creates the database, rebuilds `wp-config.php`, installs WordPress once, installs and activates **WPML from `WPML_ZIP_URL`** (WPML is commercial and not on wordpress.org; without it the plugin shows its *requires WPML* notice) and, when set, ACF PRO and ACF Multilingual from `ACF_ZIP_URL` and `ACFML_ZIP_URL`, WPML String Translation from `WPML_ST_ZIP_URL` and WPForms Multilingual from `WPML_WPFORMS_ZIP_URL` (with it WPForms Lite from wordpress.org), runs `demo/docker/setup.php` (WPML languages English, German, French, Italian through SitePress's methods, the demo accounts, the professional translation settings, five English sample pages and posts, with ACF PRO also the page *Newsletter* built from the ACF block *Text*; with WPML, posts and pages without a language become English), then `demo/docker/setup-forms.php` (with WPForms the form *Newsletter* on the page *Subscribe*, its welcome page and setup wizard turned off; a step of its own, run as a cron request, because WPML String Translation only runs in a request that starts with WPML already set up and registers string packages only in admin, REST and cron requests, so only then does WPForms Multilingual register the form's strings; it also registers them for a form whose package is missing) and starts Apache. Every step is idempotent. It runs as the **WordPress-WPML** service in the Railway project *supertext-cms-demos-php* (<https://wordpress-wpml-production.up.railway.app>, Dockerfile path `demo/Dockerfile`, health check `/healthz`, region `ams`, database `wordpress_wpml_demo` on the shared **MySQL-8** service, `DEMO_*` referencing the Contao service's values) and redeploys on every push to `main`. The container's file system is new after every deploy, so the media library sits on the volume **wordpress-wpml-uploads** (`europe-west4`), mounted at `/var/www/html/wp-content/uploads`; without it, uploaded images disappear on the next deploy while their attachments stay in the database, and every page that shows them breaks in all languages. `setup.php` runs WPML's own setup wizard steps (`WPML_Installation`: default language, active languages, site key, finish; tested with WPML 5.3.0 and 5.4.0) while WPML has no active languages yet, so later changes in WPML stay.

| Variable | Required | Purpose |
| --- | --- | --- |
| `DATABASE_URL` (or `MYSQLHOST`, `MYSQLPORT`, `MYSQLUSER`, `MYSQLPASSWORD`) | yes | MySQL server; `WORDPRESS_DB_NAME` (default: the URL's path) is created if missing |
| `DEMO_ADMIN_EMAIL`, `DEMO_ADMIN_PASSWORD` | yes | Administrator, created on the first start, never changed |
| `DEMO_EDITOR_EMAIL`, `DEMO_EDITOR_PASSWORD` | no | Editor (WordPress *Editor* role: can translate every post in every language) |
| `WPML_ZIP_URL` | no | Download URL of the WPML Multilingual CMS zip. On Railway: `http://demo-assets.railway.internal:8080/wpml/sitepress-multilingual-cms.5.4.0.zip`, served by the **demo-assets** service from the private repository `supertext/integrations-demo-assets` on Railway's private network only |
| `WPML_ZIP_TOKEN` | no | Bearer token sent with the downloads, for a URL that needs one (e.g. the GitHub API URL of a file in a private repository) |
| `ACF_ZIP_URL` | no | Download URL of the ACF PRO zip (`advanced-custom-fields-pro`). With it the demo has the ACF blocks *Text*, *Bild* and *Bildergalerie* (`demo/docker/acf-demo-block.php`, a must-use plugin: a WYSIWYG field set to *Translate*, an image, a gallery, a radio field and the two shared spacing switches set to *Copy*) and a page **Newsletter** built from the *Text* block. On Railway: `http://demo-assets.railway.internal:8080/wpml/advanced-custom-fields-pro.6.8.11.zip` (runs without a licence key; the key only enables updates) |
| `ACFML_ZIP_URL` | no | Download URL of the ACF Multilingual zip (`acfml`), WPML's add-on for ACF. On Railway: `http://demo-assets.railway.internal:8080/wpml/acfml.5.3.0.zip` |
| `WPML_ST_ZIP_URL` | no | Download URL of the WPML String Translation zip (`wpml-string-translation`, needs WPML 5.4.0), for *Supertext → String translations*. On Railway: `http://demo-assets.railway.internal:8080/wpml/wpml-string-translation.5.4.0.zip` |
| `WPML_WPFORMS_ZIP_URL` | no | Download URL of the WPForms Multilingual zip (`wpml-wpforms`). With it the demo installs WPForms Lite from wordpress.org and creates the form *Newsletter* on the page *Subscribe*, whose texts appear under *Supertext → String translations*. On Railway: `http://demo-assets.railway.internal:8080/wpml/wpml-wpforms.5.4.0.zip` |
| `WPML_SITE_KEY` | no | WPML's site key (the `OTGS_INSTALLER_SITE_KEY_WPML` constant), registers the demo with wpml.org |
| `SUPERTEXT_API_KEY` | no | AI translation key (used while the settings field is empty; with the platform API only when `SUPERTEXT_API_KEY_V2` isn't set) |
| `SUPERTEXT_API_KEY_V2` | no | Platform API workspace key (`st_live_…`), used while the field is empty and *Classic API* is unticked |
| `SUPERTEXT_API_KEY_V2_STAGING`, `SUPERTEXT_API_KEY_V2_TESTING` | no | Platform API key of Supertext's staging / testing environment, read first while the AI Environment is Staging / Testing (`Client::server_key()`, same order as the Craft CMS plugin) |
| `SUPERTEXT_ACCOUNT_EMAIL`, `SUPERTEXT_ORDER_API_KEY` | no | Professional translation credentials (used while the fields are empty) |
| `VIBEBOOST_API_KEY` | no | VibeBoost key for page screenshots (used while the field is empty) |
| `SUPERTEXT_AI_ENVIRONMENT` | no | Environment of AI translation (`live`, `staging`, `testing`) for both APIs (platform API: `Client::ENVIRONMENTS_V2`); wins over the setting. `SUPERTEXT_ENVIRONMENT` doesn't change it: that one is for professional orders |
| `SUPERTEXT_HUMAN_ENVIRONMENT` (or `SUPERTEXT_ENVIRONMENT`) | no | Environment of professional orders; wins over the setting |
| `DEMO_SKIP_PLUGIN` | no | `1`: start without this plugin (for the install movie) |
| `DEMO_SITE_URL`, `WORDPRESS_SALT` | no | Public URL (default `https://$RAILWAY_PUBLIC_DOMAIN`), seed of the auth keys |

Values live only in the hosting platform's variables, never in the repository; the log names variables, never passwords. Copy `demo/.env.example` for a local run. The container has no volume: uploads are lost on redeploy.

## Releasing

1. Move the *Unreleased* entries of `CHANGELOG.md` under a new `## X.Y.Z — YYYY-MM-DD` heading (leave an empty *Unreleased* above it).
2. Set the same version in `supertext-wpml.php`: the header's `Version:` and `SUPERTEXT_WPML_VERSION`.
3. Push to `main`. `.github/workflows/release.yml` tags `vX.Y.Z`, builds `supertext-wpml-X.Y.Z.zip` and creates the release with the CHANGELOG section as notes (0.x as pre-releases). Only a new minor or major version (the first of a new X.Y line, e.g. 1.0.x → 1.1.0) is released; a patch version (1.1.0 → 1.1.1) gets its CHANGELOG section but no release and ships with the next minor. Without a new version nothing is released; a version file that doesn't match fails the run. Never tag or release by hand.

## Known limitations and roadmap

- Links to pages without a translation yet stay on the original; they aren't updated when that page is translated later (translate the page with the link again). Links in block attributes (navigation links) and custom fields aren't changed.
- AI translation blocks the request while polling; very long content can reach PHP's time limit (a background queue would remove that).
- Custom fields with several values or structured (serialized) values aren't translated; ACF repeaters and flexible content **stored as custom fields** (not in ACF blocks) need a dedicated integration (as `pll_after_post_export` integrations did for Polylang).
- Block attributes (e.g. texts some blocks keep in their JSON) and shortcode attributes aren't translated.
- Not ported from the Polylang plugin yet: Gravity Forms without its WPML add-on, the ACF overview tool.
- Domain strings (theme texts) on the String translations page are read from WPML's tables, because WPML has no public hook to list them; a change to WPML String Translation's schema could break that list (saving goes through the hook).
- WPML's translation status (needs update, ATE jobs) isn't updated: Supertext translations count as translations made in the WordPress editor.
