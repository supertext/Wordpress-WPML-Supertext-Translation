# Changelog

All notable changes to Supertext for WPML. A release is published when a new `## X.Y.Z — YYYY-MM-DD` section appears below *Unreleased* (see docs/DEVELOPER.md → Releasing).

## Unreleased

## 1.13.0 — 2026-12-23

- Added: **Supertext → String translations** also lists theme and plugin texts, widgets and other WPML strings outside packages, grouped by text domain (*Text domain: my-theme*). The panel *Text domains* above the table chooses which domains are listed; by default all except WordPress core (`default`) and WPML's own. They are translated with Supertext AI or ordered like form strings and saved as WPML string translations.
- Changed: version reports and the ping answer name the plugin by its slug, `wordpress-wpml-supertext-translation`: the GitHub repository name in lower case, the identifier Supertext uses for it everywhere (admin plane, platform-api, Plugin Health). It sent `supertext-wordpress-wpml` before; Plugin Health maps the old name, so the installation keeps its history. Requests to the Supertext API keep their User-Agent.
- Changed: the Expert Review briefing field sits under *Optimise your review* instead of next to it.

- Changed: the Expert Review price next to **Apply** reads without "Apply places the order." and is no longer in italics.

## 1.12.0 — 2026-12-14

- Changed: with *Classic API* unticked (the platform API), the bulk actions offer *Supertext Expert Review* but no longer *Supertext Human Translation*.

- Changed: *Supertext Expert Review* in the bulk actions explains itself as a tooltip ("A Supertext expert checks and corrects your translation") instead of a line next to the drop-down.

- Changed: the AI **Environment** also applies to the platform API (Staging: `api-platform.staging.supertext.com`), stays visible with *Classic API* unticked and shows the address in use next to the drop-down. With an empty key field and *Classic API* unticked, the key comes from `SUPERTEXT_API_KEY_V2_STAGING` / `_TESTING` (in those environments), else `SUPERTEXT_API_KEY_V2`, else `SUPERTEXT_API_KEY`, like the Craft CMS plugin; the note under the field names the variable used.

## 1.11.0 — 2026-12-14

- Changed: AI translation settings: *Classic API* comes before the API key, with a one-line description, and the key's help shows only the links for the chosen API (supertext.com or platform.supertext.com), switching as soon as the box changes.

- Changed: with **Classic API** unticked, the API key field's help, the key check and the "no API key" / "authentication failure" messages link to platform.supertext.com, where platform API accounts are made ([sign up](https://platform.supertext.com/en/signup)) and workspace keys generated ([Settings → Integrations → API keys](https://platform.supertext.com/en/settings/integrations)). With the Classic API they still link to supertext.com.
- Changed: **Supertext Expert Review**, as on Supertext's platform: the checkbox *Optimise your review* ("A more detailed review with stylistic fixes.") shows the briefing box "Brief your reviewer on your tone, audience or brand voice"; the price line names the service *Expert review* or *Expert review, optimised*.
- Changed: **Supertext Expert Review** is the new name of the bulk action *Supertext Reviewed Translation*, as on Supertext's platform, with the line "A Supertext expert checks and corrects your translation"; the Orders page (*Expert reviews*) and the messages use the same wording in English, German, French and Italian.

## 1.10.0 — 2026-12-11

- Fixed: professional translations into a language hidden in WPML (WPML → Languages → Hide languages) were not written back: Supertext's callback has no logged-in user, and WPML leaves hidden languages out for visitors, so the write-back stopped with *language not found*. Hidden languages are now included.

## 1.9.0 — 2026-12-11

- Changed: the order callback now says what the write-back did. Supertext gets a `result` in the response (e.g. *writeback done … filled=12*, or why it stopped: no final file, download failed, already written with multiple write-backs off), and Supertext → Debug shows it under the payload. Before, the callback answered `"ok": true` even when nothing was written.

## 1.8.0 — 2026-12-11

- Changed: the Supertext bulk actions appear only when they can work: *Supertext AI Translation* and *Supertext Reviewed Translation* with an AI API key, *Supertext Human Translation* with the account email and Order API Key.

## 1.7.0 — 2026-12-10

- Changed: WPML's duplicate bulk actions, *Translate independently* and *Overwrite with … content*, no longer appear in the posts and pages lists next to the Supertext actions (*Overwrite* replaces translations with a copy of the original). The filter `supertext_wpml_hide_wpml_duplicate_actions` (return `false`) brings them back.
- Fixed: a PHP warning ("Array to string conversion" in Wp_Http_Transport.php) after Supertext answered a request, which on sites showing PHP warnings broke the page, e.g. when saving the settings. Supertext's response headers, such as the wait time after too many requests, are now read correctly.
- Added: **Supertext Reviewed Translation** bulk action (platform API only): Supertext's AI translation checked by a linguist, without a briefing *Verification*, with one *Optimisation*. The price, words and expected delivery show next to *Apply*; all selected posts go into one order per source language. Delivered reviews are written into the WPML translations automatically through a signed webhook, or with *Update status* under **Supertext → Orders → Reviewed translations**. Supertext SDK 0.8.2.
- Changed: with *Classic API* unticked, the AI translation settings hide the Classic-only *Environment* and *Translation review* (their values are kept) instead of explaining they don't apply.
- Fixed: Supertext → Images lists only the translations the user may edit.
- Fixed: *Test connection* and the key check of professional orders use Supertext's account check, so a wrong account email or Order API Key now shows as invalid. Before, they read the translation types, which Supertext answers without checking the credentials.

## 1.6.0 — 2026-11-30

- Added: **Classic API** checkbox under Supertext → Settings → AI translation, ticked by default (also for existing sites). Unticked, AI translations use Supertext's new platform API with a workspace key (`st_live_…`); the key check, the *Your Supertext credit is used up* and *Supertext refused the request* messages and the version reports' key check follow. Translation review and the Environment setting stay Classic API only. The platform API doesn't keep links and lists as reliably yet, so the Classic API stays the default. Supertext SDK 0.8.0.

## 1.5.0 — 2026-11-28

- Added: **links point to the translated pages.** Links to the site's own posts and pages point to their translation in the same language, with anchors and queries kept, in AI translations, orders and imported files. Setting *Point links to the translated pages* (on by default) under Supertext → Settings.
- Added: **localized images are kept.** Translating again keeps a translation's own images (such as localized screenshots) as long as the original's image in that place doesn't change, with the new alternative text and caption. If the original's image is replaced, the translation gets the new one, marked *To check*. The new **Supertext → Images** lists every translated image, original and translation side by side, with *Mark as checked*; the editor box says how many images there are to check.

## 1.4.0 — 2026-11-26

- Added: Indonesian, Romanian, Thai and Vietnamese (`id`, `ro`, `th`, `vi`) can be chosen as Supertext languages, all with formal and informal address (Supertext SDK 0.7.0).
- Added: Indonesian, Romanian, Thai and Vietnamese (`id`, `ro`, `th`, `vi`) can be chosen as Supertext languages, all with formal and informal address (Supertext SDK 0.7.0).
- Docs: the screenshots show real Supertext translations: CI takes them with the live API (secret `SUPERTEXT_API_KEY`); the stand-in translates only without the key, and still answers orders and version reports.

## 1.3.0 — 2026-11-24

- Shortcodes (e.g. `[wpforms id="2784" title="false"]`) are kept exactly as they are in AI translations. Before, the translation could turn their quotes typographic, so WordPress no longer recognised them and the form or gallery was missing from the translated page.

## 1.2.0 — 2026-11-24

- **Supertext → String translations**: translate form fields (WPForms, Gravity Forms, Contact Form 7 with their WPML add-ons) and other WPML string packages with Supertext AI or order a professional translation, or edit them in a grid, as in the Polylang plugin. Needs WPML String Translation.
- Demo: WPML 5.4.0 with WPML String Translation, WPForms Lite and WPForms Multilingual (variables `WPML_ST_ZIP_URL` and `WPML_WPFORMS_ZIP_URL`), and a newsletter form on the new page *Subscribe*.
- Demo: two more ACF blocks, *Bild* (an image field) and *Bildergalerie* (a gallery and a radio field), next to *Text*; the two spacing switches are now one shared field group for all three, the way ACF sites usually build them. Nothing changes in the plugin.
- Demo: the media library is on a volume (`wordpress-wpml-uploads`, mounted at `wp-content/uploads`). Uploaded images used to disappear with the next deploy while their attachments stayed in the database, so pages showing them broke in every language.

## 1.1.0 — 2026-11-13

- ACF blocks are translated: the texts in an ACF block's fields (e.g. `acf/text`), repeaters and groups included, which used to stay in the source language. With ACF Multilingual, each field's translation preference decides; without it, the plugin translates every text field and keeps switches, numbers, links and images. Works for AI translation, human orders and translation files.

## 1.0.1 — 2026-11-12

- Status panel: each API key check that works is now one line (*Works · checked …*, full message as tooltip); only a key with a problem shows its explanation underneath.
- Docs: screenshots, the README's demo movie and the install and configuration movie are recorded by the workflow *Docs screenshots and movies* on a fixed address (`http://wpml-docs.test`) registered with its own WPML site key, so they show no WPML licence notices. New demo variable `DEMO_SKIP_PLUGIN`.

## 1.0.0 — 2026-11-11

First release, the WPML counterpart of Supertext for Polylang (independent plugin).

- AI translation of posts, pages and other WPML-translatable post types into WPML languages: the *Supertext* box in the editor (Translate / Translate again, with a warning before overwriting) and the *Supertext AI Translation* bulk action (never overwrites). Translations are created as drafts and linked to the original in WPML.
- What is translated: title, content (block by block, formatting kept), excerpt, custom fields WPML translates, untranslated categories and tags, YOOtheme Pro layouts; WPML's *Copy* / *Copy once* fields are copied. A translation's original is never overwritten.
- Settings page with status (WPML, languages, API key check), AI translation settings (API key, environment, language mapping with formality and Translation review per WPML language; `SUPERTEXT_API_KEY` as fallback) and professional translation settings.
- Professional (human) translation orders with live quote, orders page, REST callback and write-back into WPML. AI translation and professional orders each have their own environment, which `SUPERTEXT_AI_ENVIRONMENT` and `SUPERTEXT_HUMAN_ENVIRONMENT` (or `SUPERTEXT_ENVIRONMENT`) on the server can set. Account email, Order API Key and VibeBoost key can come from `SUPERTEXT_ACCOUNT_EMAIL`, `SUPERTEXT_ORDER_API_KEY` and `VIBEBOOST_API_KEY` on the server, like `SUPERTEXT_API_KEY`.
- Translation files: XLIFF 1.2 / HTML export and import.
- Version reports, API key checks (AI, professional orders — reported as missing until set — and the VibeBoost key of page screenshots, checked without capturing anything) and ping for Supertext Plugin Health (plugin id `supertext-wordpress-wpml`).
- Interface in English, German, French and Italian.
- Demo image (WordPress + WPML from `WPML_ZIP_URL`, set up with WPML's own setup steps, site key from `WPML_SITE_KEY`; on Railway as WordPress-WPML, WPML served by the private demo-assets service), unit tests, Playwright tests with stand-ins for WPML and the Supertext API, screenshots for the guides.
