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
- [24/10/2026] Prezzi finali del titolare: gratis, **40 €/anno**, 60 €/anno («Facciamo: gratuito, 40, 60»; prima aveva detto 40 e poi 50 nella stessa notte).
- **Gratis fino a 2 lingue** (italiano + una), WooCommerce compreso, per sempre.
- **40 €/anno fino a 5 lingue**, WooCommerce compreso. E' il prezzo che ruba il
  mercato: WPML 99 € per avere il negozio (il piano da 39 € non ce l'ha), Polylang Pro 99 € + 99 € per WooCommerce,
  Weglot da 204 €/anno con bollette che salgono da sole.
- **60 €/anno lingue illimitate + 3 siti** (il piano per l'agenzia).
- Il **webshop (WooCommerce) e' dentro in tutti i piani**, non si compra a parte.
- La frase di vendita (corretta il 24/10/2026, ordine del titolare «Vai, cambia»): «Il negozio
  multilingue con WPML costa 99 € l'anno, con mee-lang 40 €, e le traduzioni restano tue per sempre.»
  (La vecchia «il negozio lo paghi a parte» non e' piu' vera: WPML CMS a 99 € include WooCommerce.)
- Avvertenza del titolare: a 40 € il conto regge **solo se il plugin e' cosi'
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
| Prezzo | **gratis fino a 2 lingue**, 40 €/anno fino a 5 lingue, 60 €/anno lingue illimitate + 3 siti (webshop dentro in ogni piano) | 39 €/anno senza negozio, 99 €/anno con negozio, 199 €/anno agenzie |

## Ordine dei lavori
1. **[fatto]** Nome e cartella: `mee-lang` (file, funzioni, costante, text domain).
2. **[fatto]** Motore hreflang con le sue prove.
3. Agganciare l'hreflang a `wp_head` su tutte le superfici + prova su WordPress vero.
4. Portare in mee-lang le pagine tradotte di mee-table (caso WPML/Polylang e caso senza).
5. Tradurre una pagina con un bottone: "crea la copia in questa lingua" (semplicita' davanti).
6. Pannello unico: lingue del sito, fornitore, chiave API, glossario, testi a mano.
7. Innesto fornitori: presa unica per qualunque API di traduzione (LLM e servizi).
8. Motore di traduzione: estrazione testi, chiamata al fornitore, memoria, salvataggio, servizio.
9. Importazione da WPML, Polylang e altri (lingue, collegamenti, stringhe, prodotti).
10. WooCommerce: prodotto, categorie, carrello, checkout, email.
11. Licenza e vendita: il plugin si vende con la sua licenza (una lingua gratis, fisso per
    lingua in piu'); prima i numeri col titolare.
12. Prova su WordPress Playground (temi veri) + Plugin Check in locale (`pressship verify`).
13. Pagina prezzi e testi di vendita, in piu' lingue (prima la ricerca di come lo dicono
    gli altri player, poi si copia, regola dura del 2/10/2026).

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
