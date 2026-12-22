# Installation guide

For administrators: how to install and set up **Supertext for WPML**. Editors: see the [user guide](USER_GUIDE.md).

> The screenshots come from a test site with WPML 5.4.0 and the demo's sample content, with real translations from the Supertext API.

## Requirements

- WordPress 6.4 or later, PHP 8.2 or later (PHP 8.1 is end of life).
- **WPML Multilingual CMS** (the `sitepress-multilingual-cms` plugin), set up with at least two languages. WPML's Translation Management isn't needed. **WPML String Translation** is only needed for *Supertext → String translations* (form fields, other string packages and theme and plugin texts); forms also need their WPML add-on, e.g. WPForms Multilingual.
- A Supertext account:
  - **AI translation**: an API key. No Supertext account yet? Create one at <https://www.supertext.com/person/en/account/signin>. Generate your API key at supertext.com → Integrations → API, <https://www.supertext.com/en/integrations/api> (requires the **Admin** role). With **Classic API** unticked (the platform API) you need a workspace key instead: no account yet? Create one at <https://platform.supertext.com/en/signup>. Generate the workspace key at platform.supertext.com → Settings → Integrations → API keys, <https://platform.supertext.com/en/settings/integrations>.
  - **Professional (human) translation** (optional): your account email and the *Order API Key* from your Supertext account settings.
- The server must reach `https://api.supertext.com` (AI translation) and `https://www.supertext.com` (orders). For orders, Supertext must reach your site's REST API (`/wp-json/supertext-wpml/v1/…`) to deliver the translation.

## Install, update, uninstall

1. Download `supertext-wpml-X.Y.Z.zip` from the [releases](https://github.com/supertext/Wordpress-WPML-Supertext-Translation/releases) (or build it: the `supertext-wpml` folder with `supertext-wpml.php`, `includes/`, `assets/`, `languages/`).
2. **Plugins → Add New → Upload Plugin**, choose the zip, **Install Now**, **Activate**.
3. Open **Supertext → Settings**.

**Update:** upload the new zip and confirm *Replace current with uploaded*. Settings, orders and translations stay.

**Uninstall:** deactivate and delete the plugin. Translations created with Supertext are ordinary WPML translations and stay. The plugin's options (`supertext_wpml_ai`, `supertext_wpml_settings`, `supertext_wpml_reporter`, `supertext_wpml_orders`, …) stay in the database until you delete them.

If WPML isn't active, the plugin shows *Supertext for WPML requires WPML Multilingual CMS to be active.* and translates nothing.

## WPML setup

In WPML:

- **WPML → Languages:** add your languages. Each WPML language has a *locale* (e.g. `de_CH`, under *Edit*); the plugin uses it to suggest the Supertext language.

  ![WPML → Languages with English (default), French, German and Italian](images/wpml-languages.png)
- **WPML → Settings → Post Types Translation:** set the post types you want to translate (posts, pages, custom types) to *Translatable*. Only these get the Supertext box and bulk actions.
- **WPML → Settings → Custom Fields Translation:** fields set to *Translate* are sent to Supertext (with a single text value), *Copy* fields are copied into the translation, *Copy once* fields only into a new translation. Many plugins set this up through their `wpml-config.xml` (e.g. Yoast SEO's title and description).
- **ACF blocks** (Advanced Custom Fields PRO): their text fields are translated with the rest of the page. With **ACF Multilingual** (WPML's free add-on for ACF, included in Multilingual CMS and Agency: wpml.org account → Downloads), each field's translation preference in the ACF field group decides (*Translate* is sent, *Copy* and *Copy once* are copied, *Don't translate* is left alone); without it, every text field of an ACF block is translated and switches, numbers, links and images are kept.
- **Theme and plugin texts** (WPML String Translation): scan the theme and plugins under **WPML → Theme and plugins localization** so WPML knows their texts. They then appear under *Supertext → String translations*, one group per text domain; the panel **Text domains** on that page (stored in the option `supertext_wpml_string_domains`) chooses which domains are listed, by default all except WordPress's own (`default`) and WPML's.
- **WPML → Settings → How to translate posts and pages:** if you edit Supertext translations by hand, choose *Use the WordPress Editor* for them. WPML's Advanced Translation Editor doesn't know about translations created outside it and may offer to translate them again.

## Status

**Supertext → Settings** starts with the status: WPML, its languages, the API key and its last check, the Supertext language of every WPML language, version information and the optional features. Each key check is one line: *Works* with the time of the check (hover it for the full message); a key with a problem gets a red line underneath that says what is wrong and how to fix it. Red rows still need setting up. **Test connection** checks the AI key, the order credentials (once they are set) and the VibeBoost key (while page screenshots are on) right away.

![Status panel on Supertext → Settings: WPML active, four languages, API key set and checked, the Supertext language of each WPML language](images/settings-status.png)

## AI translation settings

![AI translation settings: API key, environment and the language mapping table with Supertext language, formality, translation review and status per WPML language](images/settings-ai.png)

| Setting | What it does |
| --- | --- |
| **Classic API** | Above the API key; it decides which key the field expects and which links its help shows. Ticked (the default, also after an update): Supertext's Classic API with the API key from supertext.com → Integrations → API. Unticked: Supertext's new platform API (API v2), with a workspace key (it starts with `st_live_`; generate it at [platform.supertext.com → Settings → Integrations → API keys](https://platform.supertext.com/en/settings/integrations); a pasted `Bearer ` prefix is removed); the key field's help and the messages about the key then link to platform.supertext.com; the key check then asks the platform API. Unticked also offers editors **Supertext Expert Review** (a Supertext expert checks and corrects your translation, paid per order with the same key): delivered reviews are written automatically when Supertext can reach the site over https (it registers a webhook at `/wp-json/supertext-wpml/v1/review-webhook`); otherwise use **Update status** under Supertext → Orders. **Translation review** works only with the Classic API. `SUPERTEXT_API_V2_URL` (wp-config.php constant or environment variable) changes the platform API's address, for Supertext's own tests. |
| **API key** | Your Supertext API key. A pasted `Supertext-Auth-Key ` prefix is removed. Saving checks the key (free) and shows the result. While the field is empty, the key comes from the server (wp-config.php constant or environment variable), and the note under the field names the variable: with the Classic API `SUPERTEXT_API_KEY`; with the platform API `SUPERTEXT_API_KEY_V2_STAGING` (or `_TESTING`) when the Environment is Staging (Testing), else `SUPERTEXT_API_KEY_V2`, else `SUPERTEXT_API_KEY`. No Supertext account yet? Create one at supertext.com. Generate your API key at supertext.com → Integrations → API (requires the Admin role). |
| **Environment** | For both APIs; the address in use shows next to the drop-down and changes with it and with *Classic API*. Live (`api.supertext.com`, platform API `api-platform.supertext.com`); Staging and Testing (`api.staging.supertext.com` / `api-platform.staging.supertext.com`, …) are for Supertext's own tests. `SUPERTEXT_AI_ENVIRONMENT` (`live`, `staging` or `testing`; wp-config.php constant or environment variable) on the server wins over it, and the drop-down then says so. |
| **Language mapping** | One row per WPML language. **Supertext language**: preselected with the suggestion (the code that equals the locale, `de_CH` → `de-CH`, else the usual one, `de_DE` → `de-DE`, `es_ES` → `es`, `de_DE_formal` → `de-DE`). Languages without a suggestion (e.g. `en_IE`, `gsw`) show *— choose —*; until you choose one, translations into or from them stop with an error and nothing is sent. **Formality**: only where Supertext offers it; preselected *Formal* for `_formal` locales. **Translation review**: translations into this language go through Supertext's review service, so reviewers can correct them on the website with the Supertext Localization Review extension. Classic API only: the column is hidden while *Classic API* is unticked (the ticks are kept). **Status**: the code that is actually used. |

Click **Save AI settings**.

## Professional (human) translation settings

![Professional translation settings: environment, account email, Order API Key, ServiceId, write-back, translation status, links, preview links, page screenshots, version information](images/settings-human.png)

| Setting | What it does |
| --- | --- |
| **Environment** | Live (`www.supertext.com`). Independent of the AI environment. `SUPERTEXT_HUMAN_ENVIRONMENT` (else `SUPERTEXT_ENVIRONMENT`) on the server wins over it. |
| **Account email**, **Order API Key** | Your Supertext login email and the Order API Key from your [Supertext account settings](https://www.supertext.com/services/customer/accountsettings). No Supertext account yet? Create one at supertext.com. While a field is empty, `SUPERTEXT_ACCOUNT_EMAIL` / `SUPERTEXT_ORDER_API_KEY` (wp-config.php constant or environment variable) is used, like `SUPERTEXT_API_KEY` for the AI key. |
| **ServiceId** | The group of translation types offered when ordering (default 46: Basic, Premium, Creative). Cached for 12 hours. |
| **Write-back** | *Allow multiple write-backs*: apply a delivery again if Supertext sends it again. Off: the first delivery wins, so later edits are kept. |
| **Translation status** | *Draft* (default): new translations are drafts; existing ones keep their status. *Published*: delivered translations are published. |
| **Links** | *Point links to the translated pages* (on by default): links to the site's own posts and pages point to their translation in the same language, with query and anchor kept; links to pages without a translation yet stay on the original. Applies to AI translations, orders and imported files. Translations' own images need no setting: see *Supertext → Images* below. |
| **Secret preview links** | A private, expiring link to unpublished drafts (box in the editor), also used for page screenshots. |
| **Page screenshots** | Attaches a screenshot of the page to each order as a reference for the translator (needs a VibeBoost API key from your [VibeBoost account](https://vibeboost.me/account); while the field is empty, `VIBEBOOST_API_KEY` on the server is used). The key is checked like the Supertext keys and shown in the status (*API key check: Page screenshots*); without a valid key, orders are placed without screenshots. |
| **Version information** | Sends the site URL, the versions of this plugin, WordPress and PHP, and whether each key works (AI, orders, VibeBoost) to Supertext after saving and after updates, so support can see what you run. No content, no API key, no personal data. `SUPERTEXT_VERSION_REPORTS=off` on the server turns it off whatever the setting says. |

Click **Save settings**.

## Images

**Supertext → Images** lists the images of the translations Supertext wrote, the original's beside the translation's: translating again keeps a translation's own image (such as a localized screenshot) as long as the original's image in that place doesn't change, and marks it *To check* when it does. Editors open it to check those images and click *Mark as checked*. Details in the [user guide](USER_GUIDE.md#your-own-images-are-kept).

## Who can do what

- Settings, status, debug: `manage_options` (administrators).
- Ordering an expert review: anyone with `edit_posts`, for the posts they may edit.
- Translating, ordering, translation files, *Supertext → Images*: anyone who can edit the post (and its translation, or create posts of its type) — editors included.

## Troubleshooting

| Message | What to do |
| --- | --- |
| *Supertext for WPML requires WPML Multilingual CMS to be active.* | Install and activate WPML and finish its setup wizard. |
| *No Supertext API key is set.* | Enter the key under **Supertext → Settings → AI translation**. |
| *Authentication failure. Please check your Supertext API key.* | The key is wrong or was deleted. Copy it again from supertext.com → Integrations → API (Admin role). |
| *… has no Supertext language, so nothing was sent to Supertext.* | Choose a Supertext language for that WPML language in the language mapping. |
| *Supertext does not support this language pair* | Check the mapping: the target must be one of the offered Supertext languages. |
| *WPML does not translate this post type.* | WPML → Settings → Post Types Translation: set it to *Translatable*. |
| *Your Supertext translation limit is exceeded.* | Upgrade your Supertext subscription. |
| *Authentication failure* right after unticking **Classic API** | The platform API needs a workspace key (`st_live_…`) from [platform.supertext.com → Settings → Integrations → API keys](https://platform.supertext.com/en/settings/integrations), not the key from supertext.com → Integrations → API. Enter that key, or tick **Classic API** again. |
| *Your Supertext credit is used up.* (platform API only) | Top up your Supertext account, or tick **Classic API**. |
| *Supertext refused the request.* (platform API only) | Check the language's Supertext language and formality in the language mapping; the message ends with Supertext's explanation. |
| Links or lists come back wrong with **Classic API** unticked | The platform API doesn't keep them as reliably yet: tick **Classic API** and translate again. |
| *Timed out waiting for the Supertext translation to finish.* | Very long content: try again; raise PHP's `max_execution_time` if your host allows it. |
| Orders never come back | Supertext must reach `/wp-json/supertext-wpml/v1/…` on your site (no login wall, no firewall rule against it). **Supertext → Debug** shows the callbacks that arrived. |
| Supertext language strings in English | Install the WordPress language pack of your back-end language; the plugin's own texts are in German, French and Italian too. |
