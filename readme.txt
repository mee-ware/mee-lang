=== mee-lang ===
Contributors: breedartstudios
Tags: multilingual, translation, hreflang, woocommerce, seo
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Translate your site into multiple languages, with hreflang on translated pages and WooCommerce included.

== Description ==

mee-lang is the multilingual plugin that lives on your site. No third‑party server in the middle: the pages, the translations and the API key stay with you.

It does one thing and does it well: **copies the page into the language you choose, links it to the original, and tells Google which page is in which language**.

= What it does =

* **hreflang on single posts and pages that have translations**, with `x-default` on the original. Only the truly translated language is output: no phantom hreflang tags.
* **Linked copies**: the translated page is a real WordPress page, not a fake duplicate. You edit it with the editor you already use.
* **WooCommerce inside**: products, categories, cart, checkout and account follow the page language. You do not buy the shop separately.
* **You decide the languages**: the site language plus one more, free. More languages come with the mee-lang Pro add-on from mee-table.com. The site language is the original and is never changed.
* **Two translation methods that coexist**: manual entry in the panel, or a translation provider via API. The provider is one for the whole site, not one per language.
* **Import from WPML, Polylang, TranslatePress, qTranslate-X and WPGlobus**: if you already have a multilingual site you do not have to recreate anything manually. Translated pages are adopted where they are, the source is never deleted.
* **SEO texts per language**: title, description and image alt, one set for each language, with character counters.

= How it translates =

The panel shows a list of providers and you choose yours. The API key is yours and stays yours: it never passes through our servers.

Ready providers: Groq, OpenRouter, OpenAI, DeepL, Google Translate, a local model with Ollama, or “Solo a mano (nessuna traduzione automatica)”. The list is filterable, so if you want to add another provider later it can be added without touching the plugin.

Three promises the plugin really keeps:

1. A sentence that has already been translated is not paid for twice: the glossary and the cache are checked before the provider, and if the translation is present no network request is made.
2. Clicking “redo” rewrites the title, content and excerpt of a copy from its original.
3. The API key is never logged or printed, not even in error messages.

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

= mee-lang vs WPML, the real numbers =

| | mee-lang | WPML |
|---|---|---|
| Price for the webshop | included, 0 EUR | only with a plan starting at 99 EUR/year |
| Own tables in the database | 1, and it is a cache | at least five (icl_*) |
| Where translations are stored | in WordPress posts | in custom tables |
| Translation provider | you choose, the key is yours | theirs |
| Import from WPML | yes | not needed |
| hreflang | yes, with x-default | yes |
| If you uninstall | translated pages remain | translations follow the plugin |

The plugin is not yet published on wordpress.org: this is the description page it will use.

== Installation ==

1. Upload the `mee-lang` folder into `wp-content/plugins`.
2. Activate the plugin from the Plugins menu.
3. Go to mee-lang, Languages tab, and add the languages you want to translate into.
4. If you want automatic translation, go to Settings, choose a provider and paste your API key. If you prefer manual entry, choose “Solo a mano (nessuna traduzione automatica)”.
5. Go to Translate and press the button: the copies are created and the work proceeds automatically.

On activation the plugin does not create pages, does not touch your content and does not call any external server. It writes three options and creates its cache table.

== External services ==

mee-lang translates text only when the site administrator chooses a translation provider and starts a translation. With "Solo a mano (nessuna traduzione automatica)" no external service is ever contacted. When a provider is chosen, the text of the posts, pages, products or strings being translated, the source and target language, and the administrator's own API key are sent directly from the WordPress site to that provider. Nothing passes through our servers.

* **Groq** (`api.groq.com`): [Terms](https://groq.com/terms-of-use/) | [Privacy](https://groq.com/privacy-policy/)
* **OpenRouter** (`openrouter.ai`): [Terms](https://openrouter.ai/terms) | [Privacy](https://openrouter.ai/privacy)
* **OpenAI** (`api.openai.com`): [Terms](https://openai.com/policies/terms-of-use/) | [Privacy](https://openai.com/policies/privacy-policy/)
* **DeepL** (`api-free.deepl.com`): [Terms](https://www.deepl.com/pro-license) | [Privacy](https://www.deepl.com/privacy)
* **Google Cloud Translation** (`translation.googleapis.com`): [Terms](https://cloud.google.com/terms) | [Privacy](https://policies.google.com/privacy)
* **Ollama** (`127.0.0.1:11434`): runs on the administrator's own machine; no data leaves the server.

== Frequently Asked Questions ==

= Do I need a subscription? =

Not for two languages: mee-lang is free for the site language plus one more, WooCommerce included. More languages need the mee-lang Pro add-on, a separate plugin sold on mee-table.com. The translation provider's API key is yours: with “Solo a mano (nessuna traduzione automatica)” you pay no provider.

= Do the translations stay with me if I uninstall? =

Yes. Translated pages are real WordPress pages and stay where they are. Uninstalling removes the plugin’s settings, including the API key; the translation cache table is kept.

= Can I translate a sentence manually and let the rest be automatic? =

Yes, and that is how the plugin is intended to work. Running “redo” on a copy overwrites its title, content and excerpt from the original.

= Is WooCommerce billed separately? =

No, the shop is built in.

= Can I import translations I already made with WPML, Polylang, TranslatePress, qTranslate-X or WPGlobus? =

Yes. mee-lang reads the existing groups from WPML, Polylang, TranslatePress, qTranslate-X and WPGlobus, and writes only its own meta. The source is never deleted; you turn it off when you have verified everything is correct.

== Changelog ==

= 0.1.0 =

First release. hreflang engine, linked copies, six‑tab panel (Languages, Translate, Shop, SEO, Import, Settings), translation providers with client API key, WooCommerce inside, import from WPML and Polylang.