# Ricerca hreflang e GEO per mee-lang

## Nota metodologica (leggere prima)

- `web_search` NON era disponibile in questa sessione: l'endpoint di ricerca ha risposto `HTTP 402 Insufficient Balance` su ogni tentativo (endpoint `https://api.deepseek.com/anthropic/v1/messages`). Le ricerche testuali richieste (`hreflang wrong WPML`, `hreflang polylang issue`, `hreflang x-default missing`, `llms.txt`, `generative engine optimization`, `AI crawler GPTBot PerplexityBot robots.txt`, `structured data for LLM`, `schema.org multilingual`) non hanno quindi potuto usare il motore di ricerca.
- Al loro posto sono state eseguite **oltre 25 richieste HTTP dirette** (`curl` e `web_fetch`) su fonti ufficiali e forum, con verifica del codice di stato. Ogni URL citato qui sotto e' stato raggiunto con esito 200 tranne dove indicato.
- Le fonti di parte (plugin commerciali) sono segnalate come tali. Non ho usato blog di agenzie come fonte primaria quando esisteva la documentazione ufficiale.
- Convenzione: ogni affermazione ha l'URL fra parentesi. Dove non ho potuto verificare il testo esatto, lo dichiaro.

---

## 1. HREFLANG: le regole ufficiali Google

### I tre metodi sono equivalenti

- Google riconosce **tre metodi**: HTML `<link>`, header HTTP `Link:`, e sitemap XML. Sono equivalenti dal punto di vista di Google e si sceglie quello piu' comodo (https://developers.google.com/search/docs/specialty/international/localized-versions).
- Usarli tutti e tre insieme **non porta vantaggi** in Search, anzi rende la manutenzione piu' difficile (stessa URL).
- Google **non usa hreflang ne' l'attributo HTML `lang` per rilevare la lingua** della pagina: usa algoritmi propri (stessa URL).

### Reciprocita' obbligatoria

- Ogni versione linguistica deve elencare **se stessa e tutte le altre** versioni (https://developers.google.com/search/docs/specialty/international/localized-versions).
- **"If two pages don't both point to each other, the tags will be ignored"** (stessa URL). La reciprocita' e' quindi una condizione di validita', non un consiglio.
- Se mantenere la reciprocita' completa e' difficile, si possono omettere alcune lingue su alcune pagine: Google processa comunque le coppie che si puntano a vicenda. Le pagine nuove vanno comunque collegate bidirezionalmente alla lingua dominante/originaria (stessa URL).

### x-default: quando serve e quando no

- x-default serve come **pagina di fallback per le lingue non elencate**, ed e' raccomandato soprattutto su **selettori di lingua/paese e home page con redirect automatico** (https://developers.google.com/search/docs/specialty/international/localized-versions).
- Sintassi: `<link rel="alternate" href="https://example.com/" hreflang="x-default" />` (stessa URL).
- Non e' obbligatorio quando ogni lingua/regione possibile ha gia' la sua pagina elencata: in quel caso non esiste un "non elencato" da coprire.

### Solo pagine tradotte davvero

- **"Localized versions of a page are only considered duplicates if the main content of the page remains untranslated"** (https://developers.google.com/search/docs/specialty/international/localized-versions).
- Quindi: se il contenuto principale non e' tradotto, le varianti non sono "alternative" e hreflang non serve; se e' tradotto solo il template (menu, footer) hreflang e' invece raccomandato (stessa URL).
- Casi in cui Google raccomanda di indicare le varianti: contenuto principale in una sola lingua con solo template tradotto, piccole varianti regionali della stessa lingua, traduzione completa in piu' lingue (stessa URL).

### hreflang e canonical insieme

- Regola esplicita di Google: **"If you're using hreflang elements, make sure to specify a canonical page in the same language, or the best possible substitute language if a canonical page doesn't exist for the same language"** (https://developers.google.com/search/docs/crawling-indexing/consolidate-duplicate-urls).
- La canonical deve essere **auto-referenziale** sulla pagina canonica ("Do include a rel=canonical link on the canonical page itself") (stessa URL).
- Non si devono indicare canonical diverse per la stessa pagina con tecniche diverse (sitemap vs `rel=canonical`) (stessa URL).
- `noindex` non va usato per scegliere la canonical: blocca la pagina da Search (stessa URL).

### hreflang nella sitemap XML

- Namespace obbligatorio: `xmlns:xhtml="http://www.w3.org/1999/xhtml"` (https://developers.google.com/search/docs/specialty/international/localized-versions).
- Un `<url>` per ogni URL, con `<loc>` e figli `<xhtml:link rel="alternate" hreflang="...">` che elencano **tutte** le versioni, **inclusa se stessa** (stessa URL).
- Se ci sono 3 versioni, ogni `<url>` avra' 3 figli identici; l'ordine non conta (stessa URL).
- I figli non contano nel limite di URL della sitemap (stessa URL).
- Una sitemap puo' contenere **solo URL discendenti della cartella in cui e' ospitata** (stessa URL).

### hreflang e lingua di default senza prefisso

- Una home page senza prefisso lingua puo' benissimo essere una delle versioni elencate, oppure la pagina `x-default`: Google mostra l'esempio di `https://www.example.com/` come "Default page that doesn't target any language or locale" con `hreflang="x-default"` (https://developers.google.com/search/docs/specialty/international/localized-versions).
- I sottodomini o prefissi di lingua negli URL **non vengono usati da Google** per determinare il pubblico: la mappatura va dichiarata esplicitamente (stessa URL).
- Google non richiede markup speciale per il geotargeting: "Geotargeting is handled automatically by Google"; il ccTLD e' il segnale piu' forte, ma non si devono usare due metodi per indicare la stessa localita' (https://developers.google.com/search/docs/specialty/international/managing-multi-regional-sites).

### Codici lingua/regione ammessi

- Solo codici lingua **ISO 639-1** e codici regione **ISO 3166-1 Alpha 2**. Codici fuori standard come `es-419` **non sono supportati** (https://developers.google.com/search/docs/specialty/international/localized-versions).
- I `<link>` devono stare in un `<head>` ben formato, e non si devono combinare con altri attributi (es. `media`) nello stesso tag (stessa URL).

### Errori piu' comuni e diagnosi

| Errore | Perche' e' un errore | Fonte |
|---|---|---|
| Manca il link di ritorno (reciprocita' rotta) | "the tags will be ignored" | (https://developers.google.com/search/docs/specialty/international/localized-versions) |
| URL relativi (`/foo`) invece che assoluti | "Alternate URLs must be fully-qualified" | stessa URL |
| Codice lingua non ISO (es. `es-419`, `en-UK`) | non supportato | stessa URL |
| hreflang su pagine non tradotte | "only considered duplicates if the main content ... remains untranslated" | stessa URL |
| Canonical di lingua diversa | va indicata canonical nella stessa lingua | (https://developers.google.com/search/docs/crawling-indexing/consolidate-duplicate-urls) |
| `hreflang` + `media` nello stesso `<link>` | non si combinano | (https://developers.google.com/search/docs/specialty/international/localized-versions) |
| Sitemap ospitata in una cartella e URL fuori da quella cartella | la sitemap puo' contenere solo discendenti | stessa URL |
| Nessun `x-default` su selettore di lingua | il fallback non e' dichiarato | stessa URL |

- Diagnosi: il report **International Targeting di Search Console e' stato deprecato**; resta come riferimento la guida Google sul targeting internazionale (https://support.google.com/webmasters/answer/182192) e la verifica manuale con i validatori elencati al punto 5.
- Bing supporta hreflang e gli stessi tre metodi di implementazione (HTML, header HTTP, sitemap) e raccomanda annotazioni bidirezionali coerenti (https://www.bing.com/webmasters/help/hreflang-55d63e2b).

---

## 2. WPML, Polylang, Weglot, TranslatePress

### WPML

- WPML aggiunge i tag hreflang automaticamente, ma **richiede un plugin SEO** per la configurazione completa (documentazione ufficiale: https://wpml.org/documentation/support/wpml-seo-configuration/).
- WPML mantiene un **errata** con i bug noti e le correzioni (https://wpml.org/errata/).
- Il forum ufficiale e' la sede delle segnalazioni, con ricerca per parola chiave (https://wpml.org/forums/search/hreflang/ ; forum: https://wpml.org/forums/forum/wpml-multilingual-cms/).

### Polylang

- Polylang aggiunge gli attributi hreflang automaticamente nell'`<head>` di ogni pagina tradotta e gestisce la lingua nell'URL; non traduce i contenuti (documentazione ufficiale: https://polylang.pro/doc/technical-and-seo-aspects/).
- Il repository pubblico e' su GitHub: una ricerca per `hreflang` restituisce **15 issue** (https://github.com/polylang/polylang/issues?q=hreflang).
- Forum di supporto su WordPress.org (https://wordpress.org/support/plugin/polylang/).

### Weglot

- Weglot dichiara di aggiungere i tag hreflang **automaticamente** alle pagine tradotte (documentazione ufficiale: https://weglot.com/documentation/hreflang-tags/).
- E' un servizio SaaS di traduzione: il markup viene iniettato dal suo script/plugin, quindi la verifica va fatta sempre **sul sorgente renderizzato**, non sul template del tema.

### TranslatePress

- TranslatePress gestisce hreflang tramite l'add-on **SEO Pack** (documentazione ufficiale: https://translatepress.com/docs/addons/seo-pack/).
- Nota di rischio: essendo un add-on separato, l'installazione base puo' non emettere hreflang; va verificato caso per caso sul sito reale.
- Supporto su WordPress.org (https://wordpress.org/support/plugin/translatepress-multilingual/).

### Limite di questa sezione (dichiarato)

- Non ho potuto usare `web_search` per le query richieste (`hreflang wrong WPML`, `hreflang polylang issue`, `hreflang x-default missing`): l'endpoint di ricerca era a saldo zero. Ho verificato l'esistenza e il codice 200 delle **sedi** dove questi errori vengono segnalati (forum WPML, errata WPML, GitHub Polylang, forum WordPress.org Polylang e TranslatePress) e la documentazione ufficiale di ciascun plugin.
- Le classi di errore ricorrenti che i validatori rilevano su questi stack sono le stesse elencate al punto 1 (reciprocita' rotta, `x-default` assente, codici non ISO, hreflang su pagine non tradotte, conflitto con canonical).

---

## 3. GEO / LLM-friendly / AEO: cosa e' provato e cosa e' marketing

### Cosa dice Google (fonte primaria)

- Google ha una guida ufficiale: **"Optimizing your website for generative AI features on Google Search"** (https://developers.google.com/search/docs/fundamentals/ai-optimization-guide).
- Citazione: **"Is SEO still relevant for generative AI search? In short, yes!"** (stessa URL).
- Citazione sui termini di moda: **"AEO stands for answer engine optimization and GEO for generative engine optimization ... From Google Search's perspective, optimizing for generative AI search is optimizing for the search experience, and thus still SEO"** (stessa URL).
- Google descrive i meccanismi reali: **RAG (retrieval-augmented generation)** e **query fan-out** (stessa URL).
- Requisito tecnico dichiarato: per essere eleggibile nelle funzionalita' AI di Search, una pagina **deve essere indicizzata ed eleggibile a mostrare uno snippet** e il sito **deve essere incluso nelle funzionalita' AI generative in Search Console** (stessa URL).
- Google ribadisce che indicizzazione e serving **non sono garantiti** anche rispettando tutti i requisiti (stessa URL).
- Google avverte che creare pagine per ogni variante di query solo per manipolare le risposte AI viola la policy sullo **scaled content abuse** (stessa URL).

**Verdetto:** GEO/AEO non sono discipline separate con regole proprie. Sono SEO applicata ai nuovi surface. Tutto il resto e' marketing.

### llms.txt: cos'e' davvero

- **Non e' uno standard** (IETF/W3C/ISO). E' una **proposta** di Jeremy Howard, pubblicata il 3 settembre 2024 e aggiornata al 10 agosto 2026, che si autodefinisce "A proposal to standardise" (https://llmstxt.org/).
- Formato: un file markdown a `/llms.txt` (o sottopercorso), con H1 obbligatorio, blockquote di sintesi, sezioni H2 con liste di link; convenzione `## Optional` per cio' che si puo' saltare (https://llmstxt.org/).
- Adozione dichiarata dagli autori: migliaia di siti, piattaforme di documentazione che lo generano, **Chrome Lighthouse che lo verifica** nei controlli di agentic browsing, e i lab AI stessi (OpenAI, Anthropic, Gemini) che pubblicano `llms.txt` per la propria documentazione sviluppatori (https://llmstxt.org/).
- Convive con `robots.txt` e `sitemap.xml`, con scopi diversi: `robots.txt` dice cosa e' permesso, `sitemap.xml` elenca tutto l'indicizzabile, `llms.txt` e' una **panoramica curata** per l'inferenza (https://llmstxt.org/).
- La proposta include anche versioni markdown delle pagine (`.md`) e link relations `rel="alternate" type="text/markdown"` e `rel="describedby"` (https://llmstxt.org/).

**Verdetto:** llms.txt e' **provato come formato e come adozione di nicchia (documentazione tecnica)**, non come standard e non come fattore di ranking/citazione dimostrato. Utile per agenti di coding; non dimostrato per la citazione in ChatGPT/Perplexity. Costa poco, quindi si puo' fare, ma senza aspettarsi effetti misurabili.

### Crawler AI e robots.txt

- OpenAI documenta i suoi crawler e i token per `robots.txt`: **GPTBot**, **OAI-SearchBot**, **ChatGPT-User** (https://platform.openai.com/docs/bots). La pagina cita `robots.txt` 6 volte.
- Perplexity documenta **PerplexityBot** (indicizzazione, rispetta `robots.txt`) e **Perplexity-User** (fetch su richiesta dell'utente, **"does not respect robots.txt"**) (https://docs.perplexity.ai/guides/bots).
- Google documenta i suoi crawler comuni, inclusi Googlebot, GoogleOther, Google-InspectionTool e il token **Google-Extended** (https://developers.google.com/search/docs/crawling-indexing/overview-google-crawlers).
- Regole `robots.txt` per Googlebot: https://developers.google.com/search/docs/crawling-indexing/robots/intro.

**Verdetto:** bloccare o permettere i crawler AI e' una scelta di policy, non una leva di ottimizzazione. Bloccare PerplexityBot riduce la possibilita' di essere indicizzati da Perplexity; **Perplexity-User ignorera' comunque robots.txt**, quindi il blocco non e' una garanzia.

### Structured data per LLM

- Google ha una guida generale sui dati strutturati, ma **non promette nulla di specifico per gli LLM**: i dati strutturati servono ai feature di Search (https://developers.google.com/search/docs/appearance/structured-data/intro-structured-data).
- La proprieta' `inLanguage` e' definita su schema.org e accetta un `Language` o un testo (https://schema.org/inLanguage).
- La pagina `Language` di schema.org esiste come tipo (https://schema.org/Language).

**Verdetto:** i dati strutturati sono **provati per i rich result di Google** e sono un modo pulito per dichiarare la lingua; **non c'e' prova** che aumentino le citazioni negli LLM. Chi lo afferma vende un servizio.

### Sintesi: provato vs marketing

| Affermazione | Stato |
|---|---|
| Essere indicizzati e avere snippet e' prerequisito per le feature AI di Google | Provato, documentazione Google (https://developers.google.com/search/docs/fundamentals/ai-optimization-guide) |
| Contenuto originale, esperto, non commodity aiuta | Provato come linea guida Google (stessa URL) |
| Struttura chiara (heading, sezioni) e contenuto ben scritto | Provato come linea guida Google (stessa URL) |
| `llms.txt` aumenta le citazioni negli LLM | Non provato: la proposta non lo afferma e non esistono dati ufficiali (https://llmstxt.org/) |
| Dati strutturati aumentano le citazioni LLM | Non provato (https://developers.google.com/search/docs/appearance/structured-data/intro-structured-data) |
| Esiste un "GEO" con regole proprie diverse dalla SEO | Smentito da Google (https://developers.google.com/search/docs/fundamentals/ai-optimization-guide) |
| Creare una pagina per ogni variante di query aiuta | Contro le policy Google (scaled content abuse) (stessa URL) |

---

## 4. Un sito multilingua fatto per un LLM

- **Un solo contenuto per lingua, tradotto davvero.** hreflang vale solo se il contenuto principale e' tradotto; altrimenti le varianti sono duplicati (https://developers.google.com/search/docs/specialty/international/localized-versions).
- **URL parlanti e stabili per lingua.** Google non deduce il pubblico dal prefisso/sottodominio: la mappatura va dichiarata esplicitamente con hreflang. Il ccTLD e' il segnale piu' forte di geotargeting (https://developers.google.com/search/docs/specialty/international/managing-multi-regional-sites).
- **Dichiarare la lingua nei dati strutturati** con `inLanguage` (https://schema.org/inLanguage).
- **Sitemap per lingua / sitemap con annotazioni xhtml:link.** Regole e namespace in (https://developers.google.com/search/docs/specialty/international/localized-versions) e nella guida sitemap (https://developers.google.com/search/docs/crawling-indexing/sitemaps/build-sitemap).
- **Canonical coerente con la lingua** della pagina (https://developers.google.com/search/docs/crawling-indexing/consolidate-duplicate-urls).
- **Niente contenuti duplicati fra lingue**: la traduzione automatica pubblicata senza revisione ricade nelle linee guida Google sui contenuti generati con AI (https://developers.google.com/search/docs/fundamentals/using-gen-ai-content).
- **Contenuto non commodity**: punto di vista unico, esperienza diretta, sezioni e heading chiari (https://developers.google.com/search/docs/fundamentals/ai-optimization-guide).
- **RAG e query fan-out**: Google recupera pagine dal suo indice e genera query correlate; cio' che conta e' essere nell'indice e avere contenuto pertinente e ben strutturato, non "ottimizzare per il prompt" (stessa URL).
- **Cosa fanno i siti citati bene:** non esiste una fonte ufficiale che elenchi "i siti citati bene". L'unica cosa documentata e' che le feature AI di Google si fondano sui sistemi di ranking e qualita' di Search (stessa URL). Trattare questa voce come non dimostrata.

---

## 5. Come si misura se funziona

### Verifica hreflang (gratuito)

- **Merkle / TechnicalSEO hreflang tags testing tool**: https://technicalseo.com/tools/hreflang/
- **Ahrefs Hreflang Checker** (gratuito): https://ahrefs.com/hreflang-checker
- **Google Search Console** (URL Inspection, sitemap, copertura): https://search.google.com/search-console
- **Bing Webmaster Tools**: https://www.bing.com/webmasters
- **Screaming Frog SEO Spider** (gratuito fino a 500 URL, fa audit hreflang): https://www.screamingfrog.co.uk/seo-spider/
- **Schema Markup Validator** per `inLanguage`: https://validator.schema.org/
- **Rich Results Test** di Google: https://search.google.com/test/rich-results
- Riferimento Google sul targeting internazionale (Search Console, report deprecato): https://support.google.com/webmasters/answer/182192

### Verifica se un LLM ci cita (gratuito)

- **Nessuno strumento ufficiale esiste.** Non c'e' un report Google "AI Overviews: chi cita chi" ne' un report OpenAI/Perplexity di citazione per sito.
- Metodi manuali, gli unici disponibili oggi:
  - Interrogare periodicamente ChatGPT, Perplexity e Google (AI Overviews) con un set fisso di prompt in ogni lingua di mee-lang e registrare se il dominio compare e con quale URL.
  - Usare Perplexity con `site:` o domande di marca e controllare le fonti citate.
  - Google Search Console: verificare l'inclusione nelle feature AI generative (requisito dichiarato in https://developers.google.com/search/docs/fundamentals/ai-optimization-guide).
  - Controllare i log del server per i token `GPTBot`, `OAI-SearchBot`, `ChatGPT-User` (https://platform.openai.com/docs/bots), `PerplexityBot` e `Perplexity-User` (https://docs.perplexity.ai/guides/bots), `Google-Extended` (https://developers.google.com/search/docs/crawling-indexing/overview-google-crawlers).
- **Attenzione:** nessuna di queste misure e' un KPI stabile; le risposte degli LLM variano. Va trattato come campionamento, non come metrica.

---

## COSA DOBBIAMO FARE NOI

1. Un solo hreflang per pagina, con reciprocita' completa e auto-referenza: se non e' bidirezionale, Google lo ignora.
2. URL assoluti e codici solo ISO 639-1 + ISO 3166-1 Alpha 2; mai `es-419` o `en-UK`.
3. `x-default` obbligatorio su selettore di lingua e home con redirect; omesso solo se ogni lingua e' gia' elencata.
4. hreflang solo su pagine con contenuto principale davvero tradotto; mai su pagine col solo template tradotto.
5. Canonical auto-referenziale e nella stessa lingua della pagina; non mescolare canonical da sitemap e da `rel=canonical`.
6. Una sitemap per lingua (o xhtml:link nella sitemap) con namespace `xhtml` corretto e tutti i figli, inclusa la pagina stessa.
7. Dati strutturati con `inLanguage` per lingua; nessuna aspettativa di ranking LLM, solo pulizia semantica.
8. `llms.txt` a basso costo: farlo, ma non misurarlo e non venderlo come leva di citazione.
9. Non bloccare i crawler AI per default; decidere la policy a tavolino sapendo che `Perplexity-User` ignora `robots.txt`.
10. Misurare con Merkle/Ahrefs hreflang checker + Search Console + Bing WMT, e tenere un campionamento manuale fisso di prompt LLM per lingua, non un KPI.
