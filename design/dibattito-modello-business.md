Sei un esperto di modelli di business per plugin WordPress. Realista, con numeri, niente frasi generiche. Rispondi in italiano.

FATTI (verificati il 24-25/10/2026, nei file allegati):
- mee-lang: plugin multilingue per WordPress. Ogni traduzione e' una pagina WordPress vera, collegata all'originale; hreflang; selettore lingua; indirizzi /en/... creati dal plugin; WooCommerce (prodotti, varianti, categorie, carrello e cassa tradotti mentre la pagina si apre); import da WPML, Polylang, TranslatePress, qTranslate-X, WPGlobus; traduzione a mano o con un fornitore scelto dal cliente (Groq, OpenRouter, OpenAI, DeepL, Google, Ollama) con la SUA chiave API, niente passa dai nostri server.
- Decisione del titolare: gratis 2 lingue (quella del sito + una), le altre a pagamento.
- Regola 5 di wordpress.org: nel plugin gratuito non ci puo' essere codice bloccato che si sblocca pagando (niente trialware). Ammesso: un componente a pagamento SEPARATO (come "Extra Languages" di TranslatePress) oppure un servizio sul nostro server (SaaS).
- Il dubbio del titolare: «quando uno ha tutte le pagine fatte, toglie il plugin: come facciamo a tenerci l'abbonamento? Oppure lo vendo una volta per tutte?»
- Cosa succede davvero se il cliente toglie mee-lang (letto nel codice): le pagine tradotte restano come pagine sciolte, ma gli indirizzi /en/... danno 404, spariscono hreflang e selettore, il negozio torna in una lingua sola.
- Il titolare NON vuole essere come WPML (abbonamento annuale caro, complicato, odiato dagli utenti).
- Prezzi gia' discussi (non definitivi): 50 EUR/anno fino a 5 lingue, 60 EUR/anno illimitate + 3 siti. Concorrenti: WPML 39/99/199 EUR/anno; Polylang Pro 99 EUR + 99 EUR WooCommerce; TranslatePress gratis 2 lingue, Pro a pagamento; Weglot abbonamento da circa 17 EUR/mese che cresce con le parole.
- Risorse: nessun budget pubblicitario, pochi backlink, il titolare vuole tanti clienti in fretta; chi usa il prodotto sono piccoli siti, ristoranti, negozi, agenzie.
- Il titolare ha gia' un server (Oracle) e un servizio (mee-table.com) che vende abbonamenti con Mollie.

DOMANDE:
1. Confronta questi modelli e di' quale fa piu' clienti E piu' incasso nei primi 12 mesi, con un numero stimato e il perche':
   (a) abbonamento annuale per il componente Pro;
   (b) licenza una tantum a vita;
   (c) una tantum + aggiornamenti/assistenza annuali facoltativi;
   (d) servizio sul nostro server: traduzione automatica "senza chiave" a consumo o a pacchetti (crediti), il plugin resta gratis;
   (e) un mix che proponi tu.
2. Il rischio "fatte le pagine lo tolgo": quanto e' reale per un plugin multilingue, e quale modello lo neutralizza meglio senza sembrare un ricatto.
3. Come NON essere WPML: le tre cose che gli utenti odiano di WPML e come il nostro modello le evita.
4. Prezzo esatto che proponi per ogni piano, e perche'.
5. Verdetto in 3 righe.
Se un fatto non lo sai, scrivi «non lo so». Non inventare numeri di mercato senza dire che sono stime.

---
# mee-lang - il plugin multilingue che sostituisce WPML

Cartella: `/Users/test/Sviluppo_Locale/mee-lang`
Nome: **mee-lang**, come mee-table. Sempre, in ogni file e in ogni frase (il nome
sbagliato del 7/10/2026 non si ripete: prima si chiede, poi si rinomina).
Stato: scheletro + motore hreflang funzionante (8 prove verdi su 8).

## Perche' esiste (ordine del titolare, 7-8/10/2026)
WPML (listino letto su wpml.org il 24/10/2026): Blog 39 €/anno senza negozio, menu, testi di
temi e plugin, page builder; il negozio WooCommerce c'e' solo dal piano CMS a **99 €/anno**. mee-lang deve fare quello che
fa WPML (hreflang su tutto il sito, stringhe, WooCommerce compreso) a una frazione
del prezzo: gli si prende il mercato.

## Importare da WPML, Polylang e dagli altri (obbligatorio, ordine dell'8/10/2026)
Chi ha gia' un sito multilingue non deve rifare niente a mano: mee-lang **importa**
quello che c'e' gia' e poi prende il comando lui.

**LA REGOLA CHE COMANDA TUTTO: SI ADOTTA, NON SI RICREA.** Chi ha gia' le pagine
tradotte le tiene dove sono: mee-lang scrive solo i suoi tre meta (`mee_lang`,
`mee_lang_base`, `mee_lang_gruppo`) sui post che esistono gia'. La fonte non si
cancella **mai** (e' la rete di sicurezza del cliente), la pulizia e' un passo
separato. Cosi' l'import e' idempotente (farlo due volte non duplica niente) e
**annullabile**.

### Gli schemi veri (verificati dal consulente V4-pro sulla documentazione ufficiale)
- **WPML** - tabelle `{prefix}icl_translations` (translation_id, element_type,
  element_id, trid, language_code, source_language_code), `{prefix}icl_languages`
  (id, code, english_name, active, default_locale), `{prefix}icl_locale_map`
  (code, locale), `{prefix}icl_strings`, `{prefix}icl_string_translations`. La
  lingua di default sta nell'option `icl_sitepress_settings['default_language']`.
  Un gruppo = righe con lo stesso `trid`; `element_type` e' `post_page`,
  `post_product`, `post_product_variation`... (`element_id` = post ID).
- **Polylang** - nessuna tabella propria: la lingua di un post e' un termine
  della tassonomia `language` (slug = codice, term meta `_locale`), il
  collegamento e' la tassonomia `post_translations` e la **`description`** del
  termine contiene un array **serializzato** `codice => post_id`. La lingua di
  default sta nell'option `polylang['default_lang']`.
- **La mappa delle lingue passa dal LOCALE INTERO, mai dal codice a due
  lettere**: `pt_BR` → `pt-br`, `zh_Hant` → `zh-hant`. Altrimenti il portoghese
  del Brasile diventa "pt" (un'altra lingua).

### Cosa si importa e cosa no (onesta' obbligatoria)
- **Si importa**: i gruppi di post tradotti (si adottano), le stringhe tradotte
  (in memoria con `a_mano = 1`: non si ritraducono mai piu').
- **NON si importa in questo giro**: i **termini** (categorie/tag tradotti) e i
  **commenti** - mee-lang non ha ancora un modello per le traduzioni dei
  termini; si **contano** e si dice al cliente, non si toccano. Anche il filtro
  gettext front-end non c'e' ancora: le stringhe importate sono memoria di
  riuso, non traduzione immediata dell'interfaccia.
- **Altri plugin**: **TranslatePress** ha tabelle `trp_dictionary_*` (dizionario
  per stringa: si puo' leggere ma e' costoso, priorita' bassa); **Weglot** e'
  cloud (solo export dal loro pannello); **qTranslate-X** e **WPGlobus** tengono
  tutte le lingue in un post solo (`<!--:en-->` o `{:en}`): import = split in N
  post; **GTranslate** non ha niente da importare (proxy); **MultilingualPress**
  e' multisite (merge fuori scala); **Bogo**, **Falang**, **Sublanguage**: da
  verificare i nomi esatti prima di scrivere un lettore. Per tutti questi, oggi,
  si dice onestamente *«questo plugin non lo so leggere: esporta i testi e li
  rimettiamo dentro a mano»*.

### Il momento delicato: non rompere il sito
1. Si importa con l'altro plugin **ancora attivo** (e' la fonte).
2. In quella fase mee-lang **scrive solo i suoi meta**, non stampa output.
3. **Prova a vuoto obbligatoria** prima di scrivere: *«ti importerei 84 gruppi,
   173 pagine, 4 lingue, 312 stringhe»* piu' i problemi in italiano.
4. Alla fine **mee-lang non spegne niente da solo**: si dice al cliente di
   controllare e poi spegnere l'altro plugin.
Frase di vendita decisa dal titolare: **«Importiamo le tue traduzioni WPML e ti facciamo
spendere un quarto del costo»**.

## Semplicita': deve essere piu' facile di WPML (obiettivo dichiarato)
- **Davanti**: tradurre una pagina = un bottone "crea la copia in questa lingua".
  Niente dieci schermate e niente configurazione pagina per pagina.
- **Dietro**: un pannello solo (lingue, fornitore, chiave API, glossario, testi a mano),
  in italiano prima di tutto, e poi tradotto.
- In fondo mee-lang fa una cosa sola e la fa bene: **copia della pagina + hreflang +
  traduzione**. Tutto il resto e' contorno.

## Cos'e' mee-lang (deciso dal titolare, 8/10/2026)
- **E' un plugin a parte, nostro.** Il cliente compra la licenza come per qualunque
  altro plugin e il plugin sta sul **sito del cliente**. Nessun server nostro in mezzo.
- **Motore hreflang su tutte le pagine del sito**, con le traduzioni collegate fra loro
  e `x-default`. Nessun hreflang fantasma: esce solo la lingua tradotta davvero.
- **Le lingue le decide il cliente**: quante ne vuole, quali vuole. Il plugin non
  impone niente e non decide niente sulle lingue. E' solo un plugin multilingue.
- **Come tradurre lo decide il cliente**, tre strade che convivono:
  1. si collega a un **fornitore con API**: LLM (Groq, OpenRouter, OpenAI-compatibili,
     modelli locali) oppure un servizio di traduzione con API ufficiale;
  2. **traduce a mano** lui stesso, se e' in grado, dentro il pannello;
  3. mescola le due cose (una lingua a mano, una con l'API, una frase corretta a mano
     che l'API non deve piu' toccare).
- **La chiave API e' del cliente e resta sua.** Il client sceglie il fornitore nel
  pannello e incolla la sua chiave: nessuna chiave nostra dentro il plugin.
- **Noi costruiamo la presa, non il fornitore**: un innesto (adattatore) per qualunque
  API di traduzione, cosi' se domani cambia il fornitore non si riscrive il plugin.

## Prezzo (deciso dal titolare l'8/10/2026)
- [24/10/2026] Prezzi finali del titolare: gratis, **50 €/anno**, 60 €/anno («50 eur tondo va»; nella stessa notte era passato per 40, 50, 40).
- **Gratis fino a 2 lingue** (italiano + una), WooCommerce compreso, per sempre.
- **50 €/anno fino a 5 lingue**, WooCommerce compreso. E' il prezzo che ruba il
  mercato: WPML 99 € per avere il negozio (il piano da 39 € non ce l'ha), Polylang Pro 99 € + 99 € per WooCommerce,
  Weglot da 204 €/anno con bollette che salgono da sole.
- **60 €/anno lingue illimitate + 3 siti** (il piano per l'agenzia).
- Il **webshop (WooCommerce) e' dentro in tutti i piani**, non si compra a parte.
- La frase di vendita (corretta il 24/10/2026, ordine del titolare «Vai, cambia»): «Il negozio
  multilingue con WPML costa 99 € l'anno, con mee-lang 50 €, e le traduzioni restano tue per sempre.»
  (La vecchia «il negozio lo paghi a parte» non e' piu' vera: WPML CMS a 99 € include WooCommerce.)
- Avvertenza del titolare: a 50 € il conto regge **solo se il plugin e' cosi'
  facile che nessuno scrive al supporto**. E' per questo che il pannello si deve
  capire in dieci secondi.

## I quattro pezzi

### 1. Motore hreflang (FATTO, da allargare)
`includes/hreflang.php` - `mee_lang_hreflang_tags()`.
Oggi: stampa `<link rel="alternate" hreflang>` + `x-default` solo con almeno due
lingue che hanno davvero un indirizzo. Provato da `tests/hreflang.test.php` (PHP puro,
senza WordPress), 8 prove verdi.
Da fare: agganciarlo a `wp_head` su **tutte** le pagine (articoli, pagine, prodotti
WooCommerce, categorie, tassonomie), non solo su una.

### 2. Pagine tradotte collegate (da riusare, non da riscrivere)
In casa nostra c'e' gia' tutto in `mee-table-fixed`:
- `includes/translated-pages.php` - con WPML/Polylang crea la pagina WP per ogni
  lingua tradotta e la collega come traduzione;
- `includes/course-language-pages.php` + `includes/lingue.php` - **senza** plugin
  multilingua: pagine figlie native (`/nl/corsi/`), redirect 301 dai vecchi
  indirizzi, hreflang e x-default scritti da noi.
Si porta in mee-lang la stessa logica, generalizzata a qualunque pagina, non solo ai corsi.

### 3. Motore di traduzione a innesti (il cuore nuovo)
- Pannello in WordPress: lingue del sito, fornitore di traduzione, **chiave API del
  cliente**, glossario (nomi propri, piatti, marchi), e i testi tradotti a mano.
- mee-lang estrae i testi della pagina, li manda al fornitore scelto, salva la
  traduzione come dato suo (tabella o post meta) e la serve al posto dell'originale.
- Traduzione **a blocchi con memoria**: una frase gia' tradotta non si ripaga due volte
  e una frase corretta a mano non viene piu' toccata.
- Nessuna chiave nostra nel plugin: la chiave e' del cliente, resta sua.
- Lo stesso innesto deve valere per il webshop (prodotti, categorie, carrello, email).

### 4. Webshop dentro (WooCommerce), senza comprare niente a parte
Questo e' il colpo a WPML. Da tradurre in automatico o a mano:
- prodotto: titolo, descrizione breve, descrizione, attributi, varianti;
- categorie e tag di prodotto;
- carrello, checkout, email d'ordine, stati dell'ordine;
- pagine WooCommerce (Negozio, Carrello, Cassa, Il mio account).
Le prove si fanno su un WooCommerce vero dentro WordPress Playground.

## Prezzo a confronto
| | mee-lang | WPML |
|---|---|---|
| Hreflang su tutto il sito | **si** | si |
| Importa le traduzioni che hai gia' (WPML, Polylang) | **si** | no |
| Quanto e' semplice | un bottone per la copia della pagina, un pannello solo | decine di schermate |
| Webshop (WooCommerce) | **incluso in tutti i piani** | solo dal piano da 99 €/anno |
| Lingue | decide il cliente | a scaglioni |
| Fornitore di traduzione | quello che sceglie il cliente (qualunque API) o a mano | a consumo loro |
| Server nostro | **no** (plugin puro, sta sul sito del cliente) | no |
| Prezzo | **gratis fino a 2 lingue**, 50 €/anno fino a 5 lingue, 60 €/anno lingue illimitate + 3 siti (webshop dentro in ogni piano) | 39 €/anno senza negozio, 99 €/anno con negozio, 199 €/anno agenzie |

## Ordine dei lavori (aggiornato il 24/10/2026, verificato nel codice e nelle 21 prove)
Fatto: nome; hreflang agganciato; copie collegate; bottone Traduci; pannello a sei schede;
fornitori (`includes/traduttore.php`); coda e memoria; import da 5 plugin (`includes/import.php`,
`lettori-*.php`); WooCommerce prodotti, varianti, termini, vetrina; selettore; lingua sospetta;
contesto visivo; readme in inglese.

Da fare, in quest'ordine (ordine del titolare 24/10: «implementiamo tutto», dibattito a 6 modelli):
1. Voci di menu tradotte (il menu del tema nella lingua della pagina).
2. Testi di temi e plugin (filtro gettext dalla memoria, oggi solo WooCommerce).
3. Testo dentro Elementor (`_elementor_data`).
4. Categorie e tag nell'import (oggi solo contati).
5. Preventivo prima di tradurre (quanto costa col fornitore scelto).
6. Cruscotto delle lingue (pagine mancanti, blocchi sospetti, traduzioni vecchie).
7. Ritradurre solo le frasi cambiate nell'originale.
8. Tornare indietro: versioni precedenti di una traduzione e annullamento dell'import.
9. Frasi del codice in inglese (per wordpress.org), licenza, Plugin Check, Playground su temi veri.
10. Invio a wordpress.org (solo col si' del titolare).

## Regole che valgono qui
- **Il plugin si chiama mee-lang.** Rinominare un plugin o una cartella non si fa mai
  senza chiedere prima (regola del 7/10/2026).
- Prima in casa: si cerca il codice gia' fatto (`mee-table-fixed/includes/`) prima di scrivere.
- Plugin Check in locale con `bash tests/plugin-check-locale.sh` - mai Docker.
- Ogni frase tradotta: prima si cerca come la dicono gli altri, poi si copia.
- Non si pubblica niente (wordpress.org, deploy) senza il si' del titolare.
- Modelli: si lanciano **solo** con `~/bin/coder` (`coder ornith`, `coder gemini` =
  Aider + Gemini, `coder kat`, `coder qwen`, `coder luna` = Codex). OpenCode/Groq non e'
  ancora dentro `coder`: se si vuole usarlo, prima si aggiunge li', non si lancia a mano.
- **Si usano prima le strade gratuite che abbiamo**: Ornith locale (optiq MLX), Gemini
  con la quota gratis via `coder gemini`, `coder luna`, e la chat web gratuita del
  plugin `dsh-deepseek-web-login` quando il suo trasporto e' vivo.


---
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