# User guide

For editors: how to translate posts and pages with **Supertext for WPML**. Setting it up: see the [installation guide](INSTALLATION.md).

> The screenshots come from a test site with WPML 5.4.0, with real translations from the Supertext API.

Supertext translates from the **original** of a post (the version in the language you wrote it in) into your other WPML languages. The translation is an ordinary WPML translation: it shows up in WPML's language columns and language switcher, and you can edit it like any other post.

## Translate one post with AI: the Supertext box

Open the original post or page in the editor. The **Supertext** box (in the sidebar of the block editor, among the boxes of the classic editor) lists your other languages:

![Supertext box in the editor: AI translation from English, with a Translate button for German, French and Italian](images/editor-box-before.png)

1. **Save your changes first:** Supertext translates the saved version.
2. Click **Translate** next to a language. Supertext translates title, content (ACF blocks included), excerpt, the custom fields WPML translates (e.g. the SEO title) and categories and tags that have no translation yet. This takes a few seconds; longer pages take longer.
3. The page reloads and the box says what happened. The new translation is a **draft**: click the language name to open it, check it and publish it.

![The box after translating: "Translated into German with Supertext AI", German now links to its draft and offers Translate again](images/editor-box-after.png)

![The German translation in the editor](images/translated-page.png)

**Translate again** replaces the title, content and translated fields of an existing translation with a new AI translation. Supertext asks first, because your edits in the translation are overwritten:

![Confirmation before translating again: this overwrites the title, content and translated fields of the existing translation](images/overwrite-warning.png)

An existing translation keeps its status (a published translation stays published).

### Your own images are kept

Translating again keeps the images a translation has of its own: if you replaced an image in the German version (say, a screenshot with German labels), it stays, with the newly translated alternative text and caption, as long as the original's image in that place hasn't changed. If the original's image was replaced, the translation gets the new one and the image is marked **To check**; the box then says *Images to check: 1 (Supertext → Images)*.

**Supertext → Images** lists every image of the translations Supertext wrote (those you may edit), the original's beside the translation's, with its status: *Same as the original*, *Own image* or *To check* (with the reason). Replace the image in the translation if it needs a localized version, then click **Mark as checked**: the image it has then counts as its own.

Images are lined up by their place: the first image block of the original with the first of the translation, and so on. If you add or remove images in a translation only, translating again gives it the original's images, and those that change are marked *To check*. Images in other blocks (cover, media & text) always follow the original.

### Links point to the translated pages

Links to your own posts and pages point to their translation in the same language: a link to *About us* in the English text becomes a link to *Über uns* in the German translation, with its anchor (`#team`) and query kept. A link to a page that has no translation into that language yet stays on the original; translate the page with the link again once the linked page is translated. A translation that is still a draft is linked by its ID (`?page_id=12`), which WordPress forwards to its address once it is published. Links to other websites stay as they are. An administrator can turn this off (*Point links to the translated pages*).

In a translation, the box doesn't translate: it links to the original (*This is a translation. Translate from the original …*), so the original can't be overwritten by mistake.

## Translate many posts: bulk actions

In **Posts**, **Pages** (or another translatable post type), tick the posts and choose a Supertext action from **Bulk actions**. An action appears only when your administrator has set it up: AI translation with an AI API key, professional translation with the account email and Order API Key while the Classic API is in use, expert review with an AI key for the platform API (it takes the place of professional translation there). If you see no Supertext entry, ask your administrator.

![Bulk actions with Supertext Human Translation selected, and the target language, translation type and delivery drop-downs](images/bulk-actions.png)

- **Supertext AI Translation:** choose the **target language** and click **Apply**. Every selected post without a translation in that language gets one (as a draft). Posts that already have one are skipped and listed in the message: translate them again from the Supertext box.
- **Supertext Human Translation** (professional translators): choose the **target language** and the **translation type** (e.g. Basic, Premium, Creative). Supertext calculates the price for the selected posts and fills the **delivery** drop-down with the delivery options and their prices. Choose one and click **Apply** to place the order. The message links the order numbers. When Supertext delivers, the translation is written into WPML automatically (as a draft, unless your administrator set *Published*). **Supertext → Orders** lists all orders with their status; a post with an open order can't be deleted.

WPML's own bulk actions for duplicated posts, *Translate independently* and *Overwrite with English content*, don't appear in these lists: *Overwrite* would replace a translation with a copy of the original. If your site uses WPML's duplicates, your administrator can show them again (filter `supertext_wpml_hide_wpml_duplicate_actions`, see the developer guide).

Your last choices are preselected next time.

### Expert review

**Supertext Expert Review**: a Supertext expert checks and corrects Supertext's AI translation before it comes back. It's in the list only when the AI translation uses Supertext's new platform API (*Classic API* unticked, see the [installation guide](INSTALLATION.md#ai-translation-settings)).

1. Tick the posts (at most 50) and choose **Supertext Expert Review** and the **target language**.
2. Optionally tick **Optimise your review** for a more detailed review with stylistic fixes (Supertext's *Optimisation*, a different price) and brief your reviewer on your tone, audience or brand voice in the box that appears. Unticked, the expert **checks and corrects** the AI translation (*Verification*).
3. Next to **Apply** you see the **price**, the words, the service and the expected delivery, e.g. *48.00 CHF for 820 words (Expert review), expected by 8 December 2026 14:00.* All selected posts go into one order per source language. Changing the posts, the language or the briefing gets a new price.
4. Click **Apply** to order at that price (valid for an hour).

Posts already in the target language, with nothing to translate, or with an expert review already on its way into that language are skipped, and the price line says which. When the linguist is done, the reviewed texts are written into the WPML translations automatically (created if missing, overwriting what's there; draft or published like professional orders). That needs a site Supertext can reach over https; otherwise an administrator clicks **Update status** under **Supertext → Orders → Expert reviews**, which also lists every expert review with its status (*With the linguist*, *Written*, *Failed* with the reason).

## Translation files (XLIFF or HTML)

To translate with another tool or translator: in the list of posts or pages, hover over a post and click **Export for translation**.

![Supertext → Translation files: export form for a post with format and target languages, and the import form](images/translation-files.png)

- **XLIFF 1.2** for translation tools (Trados, memoQ, Phrase, …), several languages in one file; **HTML** for one language, e.g. for Supertext's web app.
- Send the file to translation, then upload the translated file under **Supertext → Translation files → Import translation**. The import creates or updates the translation (as a draft) and shows what was imported and what was skipped: texts that changed in WordPress since the export (tick *Also import texts whose source changed* to take them anyway), texts without a translation, translations whose formatting doesn't match the source, and texts missing from the file.
- Files from other systems, files over 10 MB and translations that add markup the source doesn't have are refused. Uploaded files aren't stored.

## Form fields and other strings: String translations

The texts of forms (WPForms, Gravity Forms, Contact Form 7 with their WPML add-ons), other WPML string packages and your theme's and plugins' own texts are translated under **Supertext → String translations**. It needs WPML String Translation, and for forms the form plugin's WPML add-on (e.g. WPForms Multilingual).

Theme and plugin texts (buttons, labels, search messages, …) appear by text domain, e.g. *Text domain: my-theme*, once WPML has found them: scan the theme or plugin under WPML → Theme and plugins localization. The panel **Text domains** above the table chooses which domains are listed; by default all except WordPress's own texts and WPML's.

![Supertext → String translations: the strings of a WPForms form with a text box per language](images/string-translations.png)

- Choose a group (e.g. *WPForms: Newsletter* or *Text domain: my-theme*), search, or tick *Empty translation only* to see what is still missing.
- Tick the rows, then under **Bulk actions** choose **Supertext AI Translation** (every other language at once) or **Supertext Human Translation** (then the target language, translation type and delivery date, with the price), and click **Apply**. AI translations replace the existing ones of the ticked rows.
- Or edit a text box and click **Save translations**.
- Professional orders appear under **Supertext → Orders**; the translations are saved when Supertext delivers them.

These are WPML's own string translations, the same as in WPML → String Translation, so the form shows them right away. Strings of blocks inside posts aren't listed here: they are translated with the post.

## What is translated

| Translated | Not translated |
| --- | --- |
| Title, content (each block on its own, formatting and links kept; links to your own pages point to their translation), excerpt | Block settings (colours, sizes, IDs), HTML comments, images and other files (a translation's own images are kept when it is translated again); shortcodes such as `[wpforms id="12"]` stay exactly as they are, so forms and galleries keep working in the translation |
| Custom fields set to *Translate* in WPML, with a single text value | Fields with several values or structured values (e.g. repeaters) |
| ACF blocks: their text fields, repeaters and groups included (with ACF Multilingual, the fields set to *Translate*) | Their switches, numbers, links, images and the field settings; with ACF Multilingual, fields set to *Copy*, *Copy once* or *Don't translate* |
| Categories, tags and other WPML-translated taxonomies **without** a translation yet (name and description) | Terms that already have a translation: that one is used, unchanged |
| YOOtheme Pro layouts, text field by field | Menus (use WPML's menu sync); theme texts, widgets and other strings are translated under Supertext → String translations |

Fields WPML *copies* (e.g. the featured image) are copied into the translation; *Copy once* fields only into a new one. A page whose parent has a translation gets the parent's translation as its parent.

## Messages

| Message | Meaning |
| --- | --- |
| *… already has a translation into …* | The bulk action doesn't overwrite translations. Use **Translate again** in the Supertext box. |
| *… is a translation of the … original.* | Translate the original instead. |
| *… has no Supertext language, so nothing was sent to Supertext.* | An administrator has to choose the Supertext language for this WPML language (Supertext → Settings → AI translation). |
| *No Supertext API key is set.* / *Authentication failure* | Ask an administrator to check the API key. |
| *WPML does not translate this post type.* | An administrator can make it translatable in WPML → Settings → Post Types Translation. |
| *… no translatable content found.* | The post has no text to translate. |
| *… an expert review is already on its way.* | That post is with a Supertext expert for this language; it's skipped until the review is written. |
| *The price is no longer valid. Get a new price.* | An expert-review price is valid for an hour and orders once: change the selection or language to get a new one. |
| *Expert review needs the platform API …* | Ask an administrator to untick *Classic API* and enter a workspace key. |
| *An order already exists for …* | There is an open order for this post and language: see Supertext → Orders. |
| *Images to check: N (Supertext → Images)* | The original's image in a place was replaced while the translation had its own, or images no longer line up. Open Supertext → Images. |
| *Your Supertext translation limit is exceeded.* | The Supertext subscription has reached its limit. |
| *Your Supertext credit is used up.* | The Supertext account has no credit left (only when the site uses Supertext's new platform API). Ask an administrator. |
| *Supertext refused the request.* | Supertext's new platform API refused this language or formality. Ask an administrator to check the language mapping. |
| *This page needs WPML String Translation* | Supertext → String translations works only with WPML String Translation installed and active. |
| *No strings selected to translate into this language.* | The ticked strings are already in the chosen language. |
