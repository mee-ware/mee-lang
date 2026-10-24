# Thread reali su wordpress.org: bozze di risposta (mee-lang)

Data della ricerca: 24/10/2026. Nessun messaggio pubblicato, nessun login.
mee-lang NON e' ancora su wordpress.org (readme.txt: versione 0.1.0). Le risposte valgono solo dopo l'approvazione e il si' del titolare.

## Cosa e' stato verificato

- Ogni URL e' stato aperto con WebFetch e la data e' quella mostrata dalla pagina.
- Il sito wordpress.org mostra solo date relative ("1 year ago") nei thread. Quando manca la data del primo messaggio, si indica la data "last modified" della pagina e si dice cosa e' .
- reddit.com NON e' raggiungibile per il nostro user agent (errore 400 del motore di ricerca). Le ricerche su Reddit non hanno restituito thread Reddit. Quindi nessun thread Reddit e' incluso.

## Thread inclusi (4 su 10 richiesti)

### 1. Danish WooCommerce store: multilingua con prezzi per paese
- URL: https://wordpress.org/support/topic/plugin-to-make-our-webshop-multilingual/
- Data: ultima modifica 8/4/2025 (il primo messaggio non riporta la data esatta)
- Domanda: un negozio WooCommerce danese vuole un sito multilingua con prezzi, visibilita' e campagne per paese. Dice che Weglot, TranslatePress e Polylang non bastano.
- Pertinenza: alta (alternative a WPML e costo del negozio multilingua)

Bozza di risposta (inglese):
> Two things are mixed in your question: translating the text, and showing different prices, stock or visibility per country. The translation plugin only solves the first one. For the second, WooCommerce add-ons for country restrictions and country pricing do the work, as suggested above. Before you choose, test on a staging copy with three or four products, one variable product and a full checkout in each language, and check that the translation plugin and the pricing add-on do not fight over the product page. Polylang's WooCommerce part is a paid add-on in its own support answers, so count that in the total cost. (mee-lang: it is not on wordpress.org yet, so it is not an option you can install today. When it is, it covers pages, hreflang, and WooCommerce products, cart and checkout in the language of the page. It does not cover per-country prices or visibility, so do not count it for those.)

### 2. Performance issues with WPML, considering migration to Polylang
- URL: https://wordpress.org/support/topic/performance-issues-with-wpml-considering-migration-to-polylang/
- Data: ultima modifica 3/9/2025
- Domanda: un WooCommerce lento con WPML chiede se passare a Polylang aiuta, con tassonomie personalizzate e prodotti tradotti.
- Pertinenza: alta (WPML costoso e pesante, alternativa cercata)

Bozza di risposta (inglese):
> Before you switch, measure first. Install a query monitor on a staging copy and see which plugin makes most database queries; in many WPML sites the translation layer is most of them, but that is not guaranteed for your site. If you do migrate: back up the database, test on staging, check taxonomy translations, SEO tags and the WooCommerce setup for product variations, and fewer active languages will also help speed. Expect the migration to need checking by hand for custom taxonomies. (mee-lang: it is not on wordpress.org yet. It can import existing WPML and Polylang groups and adopt the translated pages where they are, without deleting the source. We have not measured its speed on a store, so do not expect a result from us until we have tested it.)

### 3. Migrating from WPML to TranslatePress
- URL: https://wordpress.org/support/topic/migrating-from-wpml-to-translatepress-2/
- Data: ultima modifica 2/4/2025
- Domanda: un utente vuole spostare tutti i post e le pagine da WPML a TranslatePress, e chiede se il contenuto si puo' esportare e importare fra i due plugin.
- Pertinenza: media (alternativa a WPML, nessuna menzione di costo)

Bozza di risposta (inglese):
> The two plugins keep translations in different places, so they do not move automatically. In practice you have two routes: translate the content again in TranslatePress (manually or with its automatic translation), or export the content and import it by hand. Make a full backup first, test one page on a copy, and check the menus and the URLs of each language after the move, because those break most often. (mee-lang: this does not help with a move to TranslatePress. mee-lang imports WPML and Polylang groups, it does not import TranslatePress. If you stay on WPML for now, mee-lang is an option to look at later, once it is on wordpress.org.)

### 4. Review: WPML "terrible solution", buggy and breaks the site
- URL: https://wordpress.org/support/topic/run-run-now/
- Data: ultima modifica 14/7/2026
- Domanda: un utente definisce WPML Multilingual & Multicurrency for WooCommerce "terrible", dice che e' buggy e che spesso rompe il sito. Non parla di prezzo. Il supporto gli ha chiesto dettagli.
- Pertinenza: parziale (lamentela su WPML, non su prezzo ne' su alternative)

Bozza di risposta (inglese):
> Sorry it broke your site. Before you blame the plugin, check the order of the steps: which plugin updated last, whether a cache plugin is serving old pages, and whether the error appears on a clean install with the default theme. Send the support team the exact step, the WordPress and WooCommerce versions and the error text, as the support volunteer asked. If you decide to change plugin, do it on a staging copy first. (mee-lang: not relevant to this thread, so no mention here.)

## Thread scartati

- https://wordpress.org/support/topic/absolute-worst-plugin-experience/ : 3/8/2023, troppo vecchio.
- https://wordpress.org/support/topic/terrible-plugin-horrible-support-scam/ : non aperto, esterno all'intervallo 2025-2026 (lo stesso filone di lamentele su WPML).
- https://wordpress.org/support/topic/too-expensive-for-non-automatic-translation/ : luglio 2023 (Weglot).
- https://wordpress.org/support/topic/really-expensive/ : 24/5/2024 (Weglot).
- https://wordpress.org/support/topic/works-very-well-but-far-too-expensive/ : 11/4/2024 (Weglot).
- https://wordpress.org/support/topic/not-free-at-all-bad-performance/ : 14/9/2023 (Weglot).
- https://wordpress.org/support/topic/broken-product-translation-with-woocommerce-multilingual/ : 19/10/2023.
- https://wordpress.org/support/topic/my-account-endpoints-not-translating/ : 19/7/2023.
- https://wordpress.org/support/topic/ripoff-price-increases-almost-yearly-no/ : e' una recensione di Rank Math Pro, non di un plugin multilingua.
- https://wordpress.org/support/topic/issue-with-polylang-secondary-languages/ : 1/10/2025, ma e' un bug dei prodotti compositi (WPC Composite Products) con Polylang, non una domanda su alternative o costi. Non incluso.

## Cosa manca per arrivare a 10

- Trovati e verificati: 4 thread 2025-2026 pertinenti (3 con domanda vera, 1 lamentela su WPML).
- Reddit: non raggiungibile, nessun thread trovato.
- Ricerche fatte su wordpress.org con il motore di ricerca: circa 12 query. Le ultime non hanno restituito thread nuovi.
- Per completare: una ricerca diretta nelle pagine di supporto di wordpress.org (forum di Polylang, TranslatePress, WooCommerce Multilingual) ordinate per data, da fare con un browser o con il lavoro di qualcuno che puo' navigarle. Il motore di ricerca non copre bene il forum recente.
