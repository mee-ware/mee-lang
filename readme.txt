=== mee-lang – Bilingual Translation & hreflang for WooCommerce ===
Contributors: breedartstudios
Tags: bilingual, translation, hreflang, woocommerce
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Bilingual WordPress and WooCommerce: one real page per language, hreflang included.

== Description ==

mee-lang makes your site bilingual: the site language plus one translation language.

* **Real pages.** Each translation is a normal WordPress page with its own address (`/de/page`). Google can index it, you edit it in your usual editor, and it stays if you uninstall.
* **SEO built in.** hreflang and x-default, title, meta description and image alt text per language, JSON-LD, Open Graph, a sitemap, per-page noindex and an H1 check.
* **WooCommerce included.** Products, variations, categories, cart and checkout.
* **Your translator, your key.** Translate by hand, or with DeepL, Google, OpenAI, Groq, OpenRouter or a local Ollama model. A glossary and a translation memory avoid paying twice.

== Installation ==

= New site =

1. Install and activate mee-lang.
2. In mee-lang > Languages, add the translation language.
3. In Settings, pick a provider and paste your API key, or choose "By hand".
4. In Translate, press the button.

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

No. mee-lang is complete for a bilingual site. The translation provider's API key is yours, or you translate by hand for free.

= Do I keep my translations if I uninstall? =

Yes. They are normal WordPress pages.

= Can I translate into more than one language? =

No. mee-lang is bilingual by design: it translates your site from its main language into one translation language, and that is the whole scope of the plugin.

== Changelog ==

= 1.0.0 =

First release.

* Bilingual: the site language plus one translation language, with real pages (/de/page).
* hreflang and x-default, title, meta description and image alt text per language, JSON-LD, Open Graph, sitemap, per-page noindex and an H1 check.
* WooCommerce: products, variations, categories, cart and checkout.
* Translation by hand or with DeepL, Google, OpenAI, Groq, OpenRouter or a local Ollama model; glossary and translation memory.
* "Listen to this page" button, read aloud by the browser voice.

== Contributors ==

Built with Claude Code (Anthropic), DeepSeek, OpenMausBot, Codex, Freehand and Arena.ai (review and fixes, December 2026).
