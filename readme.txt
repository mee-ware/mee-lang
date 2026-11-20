=== mee-lang – Bilingual Translation & hreflang for WooCommerce ===
Contributors: breedartstudios
Tags: multilingual, translation, hreflang, woocommerce
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Complete bilingual translation plugin for WordPress and WooCommerce: your site language and one translation language.

== Description ==

mee-lang Bilingual translates a WordPress and WooCommerce site into one additional language with real, indexed pages. It includes hreflang, title and meta description per language, JSON-LD structured data, Open Graph tags, a sitemap, per-page noindex, and a check for missing or double H1s.

**GEO-ready, out of the box.** Every translation is a real page with one language per page, hreflang and structured data, so Google, ChatGPT and Perplexity understand it. No external service, no word limits, no hidden fees.

**Coming from WPML, Polylang or another multilingual plugin? Do NOT deactivate it first.** Keep it active, install and activate mee-lang, open mee-lang > Import and press "Import now". mee-lang adopts your existing translations, switches the old plugin off by itself (and its add-ons, such as WPML SEO), turns on its own language switcher, and then checks the result: wrong groups, missing languages, pages still showing the wrong language, each with a one-click fix.

**WooCommerce is included:** products, variations, categories, tags, cart and checkout.

= Two models: one writes, one checks =

The translation runs in two steps, with two different models. It costs less and it is safer than one model doing everything.

* **The draft comes from the cheap model.** A small model translates most texts well, for a fraction of the price.
* **The check comes from a better model, or one from another family.** The reviewer writes only the corrections: if it rewrites the whole text it costs as much as translating.
* **Why another family.** Two models from the same maker learned from the same texts, so they get the same things wrong: on a dish name or a false friend the check confirms the mistake instead of fixing it. A model from another family, or a local one, sees the error with different eyes.
* **The glossary makes it work.** Dish names, brands, words that must not be translated: if they are in the glossary, neither model touches them.
* **What no model can promise.** Numbers, prices, times, links and people's names are compared automatically between original and translation, and that check works for the languages you do not speak too.

= The problems it solves =

These are the complaints we read every week. mee-lang is built around them.

* **"An update deleted my translations."** With mee-lang every translation is a normal WordPress page. Updates never touch your originals or your translated pages.
* **"I have to buy more AI words."** You use your own translator key, or translate by hand for free.
* **"My /en/ pages redirect in a loop" or "the wrong language shows up."** Each language has its own clean address and hreflang tags only for languages that really exist.
* Import your existing translations from WPML, Polylang, TranslatePress, qTranslate-XT, WPGlobus, Bogo, Falang, Sublanguage or Weglot, with a preview before anything is written.
* **"After the import, Google sees a mess."** mee-lang audits what it imported and tells you, in one plain sentence each, which pages are linked to the wrong translation, which language is missing and which pages look untranslated. Each finding offers "Fix" or "Leave as is" and nothing changes until you choose.

= Why mee-lang =

* **Nothing to look at before the import.** Until a translation language exists, the content lists stay empty and one line tells you the first step. A list full of pages you cannot use yet is confusion, not feature.
* **Built for SEO in every language.** Each language gets its own address (`/de/page`), its own title, meta description and image alt text, with character counters. If a page already has a title and a description written with an SEO plugin (Yoast), mee-lang shows them for the matching language instead of asking you to write them again; it never overwrites them. hreflang tags and `x-default` are added for you, only for languages that really exist: no phantom tags, no SEO plugin to configure.
* **It audits the translations after an import.** A built-in check reads the translation groups of your site and finds the language errors that cost you rankings: a "Reservieren" page hanging off the Home instead of the "Book now" page, a group where one language is missing, an English copy that still carries Italian text. Every finding comes with one sentence explaining why, and two choices, **"Fix"** and **"Leave as is"**. Nothing changes until you choose, and a page it creates is always a draft, never published.
* **Ready for AI search (GEO).** mee-lang adds structured data (JSON-LD) that tells search engines and AI answer engines which page is the translation of which, and in what language. Your pages are understood, not just indexed.
* **Use the WordPress editor you already know.** A translated page is a normal WordPress page, ready for normal editing.
* **WooCommerce included, free.** Products, variations, categories, cart, checkout and account follow the visitor's language.
* **Real WordPress pages.** A translation is a normal page, edited with the editor you already use. If you ever uninstall, your translated pages are still there.
* **Your translator, your key.** Translate by hand, or connect DeepL, Google, OpenAI, Groq, OpenRouter or a local Ollama model with your own API key. Nothing passes through our servers.
* **Never pay twice for the same sentence.** A glossary and a translation memory are checked first: text already translated is reused, not sent again.
* **Fast pages.** Your visitors never wait for a translation service: shop texts are read from local memory.
* **Import from WPML or Polylang.** mee-lang imports translations, categories and tags from WPML, Polylang, TranslatePress, qTranslate-XT, WPGlobus, Bogo, Falang and Sublanguage, and from the files you export from Weglot. It shows a preview first, keeps a copy of the original data and can be undone.

= Bilingual product and separate Pro plugin =

This plugin is a complete bilingual plugin: your site language and one translation language, with every feature described above, WooCommerce included. It has no trial, no time limit, no licence key and no limit on words, pages or automatic translations.

Sites that need more than one translation language use mee-lang Pro, a different plugin from mee-table.com that is installed instead of this one. This plugin contains none of its code.

= How it works inside (for developers) =

mee-lang uses native WordPress posts and their meta. None of your content lives in a custom table.

* A relationship is a group of posts, stored in three meta fields: `mee_lang` (the post language), `mee_lang_base` (the original of the group), `mee_lang_gruppo` (language => ID of the copies).
* Translation memory is a **cache**: a single table created with `dbDelta`. If it disappears no translation is lost; it can be rebuilt.
* The front‑end never waits for a network call: WooCommerce strings are read from local memory.
* All functions are prefixed with `mee_lang_`, no classes, no `eval`, no hand‑written `curl` (only `wp_remote_post`).

= Main functions and filters =

For those who want to use mee-lang from their code:

* `mee_lang_lingue_attive()`: the active languages on the site, ordered with the site language first.
* `mee_lang_lingua_corrente()`: the language of the page being viewed.
* `mee_lang_url_lingua( $url, $lingua )`: the URL of the same page in another language, or an empty string if none.
* `mee_lang_links_traduzioni( $post_id )`: all translation URLs for a post, language by language.
* `mee_lang_traduci_testo( $testo, $da, $a )`: translates a sentence using glossary, cache and provider, in that order.
* `mee_lang_nome_nativo( $codice )`: the language name in its own language (Deutsch), to show to visitors.
* `mee_lang_nome_tradotto( $codice )`: the language name in Italian (Tedesco), to use in the admin panel.

Filters: `mee_lang_lingue_attive`, `mee_lang_lingue_disponibili`, `mee_lang_fornitori`, `mee_lang_nomi_tradotti`, `mee_lang_lingue_base`, `mee_lang_locale_varianti`.

== Installation ==

= Moving from WPML, Polylang or another multilingual plugin =

0. The plugin says so itself: until a translation language exists, every tab shows "First step: import the language", with the button that opens the Import tab.
1. Leave WPML (or Polylang, TranslatePress...) ACTIVE. Do not deactivate it.
2. Install and activate mee-lang. Your site keeps working with the old plugin.
3. Go to mee-lang > Import and press "Import now". Wait for the progress bar to finish.
4. At the end mee-lang deactivates the old plugin by itself, switches on its language switcher and keeps your home page in the site language.
5. "Undo the import" in the same tab turns the old plugin back on and puts everything back as it was.

When the old plugin's default language differs from the WordPress site language, the import sets the site language to match it, so addresses, the original language and hreflang tags stay exactly as they were; a notice says so at the end, and "Undo the import" puts the setting back.

= New site, no other multilingual plugin =

1. Upload the `mee-lang` folder into `wp-content/plugins`.
2. Activate the plugin from the Plugins menu.
3. Go to mee-lang, Languages tab, and add the translation language.
4. If you want automatic translation, go to Settings, choose a provider and paste your API key. If you prefer manual entry, choose “By hand (no automatic translation)”.
5. Go to Translate and press the button: the copies are created and the work proceeds automatically.

On activation the plugin does not create pages, does not touch your content and does not call any external server. It writes three options and creates its cache table.

== External services ==

mee-lang translates text only when the site administrator chooses a translation provider and starts a translation. With "By hand (no automatic translation)" no external service is ever contacted. When a provider is chosen, the text of the posts, pages, products or strings being translated, the source and target language, and the administrator's own API key are sent directly from the WordPress site to that provider. Nothing passes through our servers.

* **Groq** (`api.groq.com`): [Terms](https://groq.com/terms-of-use/) | [Privacy](https://groq.com/privacy-policy/)
* **OpenRouter** (`openrouter.ai`): [Terms](https://openrouter.ai/terms) | [Privacy](https://openrouter.ai/privacy)
* **OpenAI** (`api.openai.com`): [Terms](https://openai.com/policies/terms-of-use/) | [Privacy](https://openai.com/policies/privacy-policy/)
* **DeepL** (`api-free.deepl.com`): [Terms](https://www.deepl.com/pro-license) | [Privacy](https://www.deepl.com/privacy)
* **Google Cloud Translation** (`translation.googleapis.com`): [Terms](https://cloud.google.com/terms) | [Privacy](https://policies.google.com/privacy)
* **Ollama** (`127.0.0.1:11434`): runs on the administrator's own machine; no data leaves the server.

== Frequently Asked Questions ==

= Do I need a subscription? =

No. mee-lang Bilingual is complete for a bilingual site: your site language and one translation language, WooCommerce included. Sites that need more than one translation language use mee-lang Pro, a separate plugin from mee-table.com. The translation provider's API key is yours: with “By hand (no automatic translation)” you pay no provider.

= Do the translations stay with me if I uninstall? =

Yes. Translated pages are real WordPress pages and stay where they are. Uninstalling removes the plugin’s settings, including the API key; the translation cache table is kept.

= Can I translate a sentence manually and let the rest be automatic? =

Yes. Translate automatically, then open any translated page and correct it by hand in the editor you already use. Use “redo” only to start a copy over: it rebuilds the title, content and excerpt from the original.

= Is WooCommerce billed separately? =

No, the shop is built in.

= Can I import translations I already made with WPML, Polylang, TranslatePress, qTranslate-XT, WPGlobus, Bogo, Falang, Sublanguage or Weglot? =

Yes. mee-lang reads the existing translations from WPML, Polylang, TranslatePress, qTranslate-XT, WPGlobus, Bogo, Falang and Sublanguage, and writes only its own meta. Weglot keeps translations in its own cloud: export them from Weglot as CSV or XLIFF and upload the files in the Import tab. Every translation is visible right after the import, and drafts stay drafts. At the end the old plugin is turned off, not deleted: "Undo the import" turns it back on and puts everything back as it was.

= What does the audit do after an import? =

It compares the translation links it found (WPML groups, Polylang translations and mee-lang's own groups) with what the pages actually contain and reports three kinds of problems: pages attached to the wrong translation group, groups where a language is missing, and pages that look untranslated (they show the wrong language). Each finding comes with the reason in one sentence and two choices, "Fix" and "Leave as is"; "Fix all" applies every proposed fix at once. "Fix" rewrites the translation links. It never publishes anything, never deletes the original, and does not send the pages anywhere: the check runs inside your own site.

= Does the import change my site? =

No, pages, addresses and redirects stay as they are. Translations can keep the same slug as the original (for example /about/ and /nl/about/), so saving a page later never adds "-2" to its address. If the old plugin's default language differs from the WordPress site language, the import sets the site language to match it, so the site stays exactly as it was, and a notice says so at the end. "Undo the import" puts the setting back.

= Which language is each plugin or theme sentence in? =

In Translate, choose "Strings": each sentence shows the plugin or theme it comes from and a menu with its language. The language is the one you picked, else the one named by the plugin's own translation files, else a guess among your active languages (common words and letters), else your site language. The sentence's own language has no field to fill. When the plugin already ships a translation for a language, the field is pre-filled (tooltip "from the plugin") and it is saved only when you press Save.

== Changelog ==

= 1.0.0 =

First release. hreflang engine, linked copies, six‑tab panel (Import, Languages, Translate, Shop, SEO, Settings), SEO tab (title, meta description and image alt text per language), JSON-LD for AI search, Open Graph tags for social previews, per‑page noindex, a wrong‑H1 check, a Google Search Console verification field, a sitemap with all languages, translation providers with client API key, WooCommerce inside, import from WPML, Polylang and eight other plugins, and an audit after the import that finds wrong translation links, missing languages and untranslated pages, with "Fix" and "Leave as is". Menus follow the page language in block themes too: a link in the Navigation block that points to a page or an internal link points to the copy in the language being viewed, and stays as it was when that copy is missing or a draft. When the old plugin's default language differs from the WordPress site language, the import sets the site language to match it, so the site stays exactly as it was, and a notice says so at the end; "Undo the import" puts the setting back. Translations keep the same slug as the original in every language, as with WPML: saving a page never adds "-2" to its address. Post categories and tags are the same in every language, like a "Not translatable" taxonomy in WPML: the import merges the per-language copies into one term, old category addresses keep working, and "Undo the import" or uninstalling puts every post back in its old terms. Each category and tag keeps one description per language: the edit screen has a "Description" field for every translation language, and the old per-language descriptions come back on their own after the import. The hreflang x-default tag is always printed, as Google recommends. Category and tag archives now print their hreflang tags and the language switcher points to the same archive in each language.
