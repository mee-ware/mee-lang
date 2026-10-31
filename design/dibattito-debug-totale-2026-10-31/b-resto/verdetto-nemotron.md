# Verdetto di nemotron (nemotron-3-ultra)

gettoni in entrata: 66556 | in uscita: 21449 | secondi: 914 | tentativo: 1

---

# Difetti reali in mee-lang (31/10/2026)

## 1. `includes/url.php:543-554` — Rewrite rules non aggiornate al cambio lingue
**Cosa si rompe:** L'utente aggiunge una lingua (es. `fr`) da Impostazioni → mee-lang. I nuovi indirizzi `/fr/chi-siamo/` danno 404 finché qualcuno non va in Impostazioni → Permalink e salva. Il plugin promette «più facile di WPML» ma costringe l'utente a un passaggio tecnico che non farà mai.

**Esempio:** Sito italiano, aggiungo francese. Il selettore mostra già la bandiera francese e linka `/fr/chi-siamo/`. Il visitatore clicca → 404. Il titolare pensa che il plugin sia rotto.

**Correzione minima:** Agganciare il flush al salvataggio delle lingue (es. in `mee_lang_salva_lingue()` o via `update_option_{option_name}`), non solo al cambio versione hardcoded.

```php
// In url.php, sostituire mee_lang_url_forse_flush() con:
function mee_lang_url_forse_flush() {
    $versione = '2';
    if ( get_option( 'mee_lang_regole_versione' ) === $versione ) {
        // Controlla anche se le lingue attive sono cambiate
        $vecchie = get_option( 'mee_lang_regole_lingue', array() );
        $nuove   = function_exists( 'mee_lang_lingue_attive' ) ? array_values( mee_lang_lingue_attive() ) : array();
        if ( $vecchie === $nuove ) {
            return;
        }
    }
    if ( function_exists( 'flush_rewrite_rules' ) ) {
        flush_rewrite_rules( false );
    }
    update_option( 'mee_lang_regole_versione', $versione );
    update_option( 'mee_lang_regole_lingue', $nuove );
}
```

---

## 2. `includes/selettore.php:252-258` — `Locale::getDisplayLanguage()` chiamato con codici lingua invece di locale
**Cosa si rompe:** L'opzione «Nome nella lingua del visitatore» mostra stringhe vuote o codici grezzi (es. `EN` invece di `Inglese`/`English`).

**Esempio:** Sito italiano, lingue `it`, `en`, `de`. Opzione «visitatore» attiva. Visitatore vede il selettore in italiano: dovrebbe leggere «Inglese», «Tedesco». `Locale::getDisplayLanguage('en', 'it')` ritorna `''` perché si aspetta `en_US`, non `en`. Il fallback `ucfirst($codice)` mostra `En`, `De`.

**Correzione minima:** Mappare i codici a locale validi (es. `en` → `en_US`, `pt-br` → `pt_BR`, `zh-hans` → `zh_CN`).

```php
// In selettore.php, dentro il if 'visitatore' (righe 252-258):
$locale_map = array(
    'en' => 'en_US', 'pt-br' => 'pt_BR', 'zh-hans' => 'zh_CN', 'zh-hant' => 'zh_TW',
    // aggiungere altri se servono
);
foreach ( $voci as $i => $voce ) {
    $cod = $voce['codice'];
    $locale = isset( $locale_map[ $cod ] ) ? $locale_map[ $cod ] : $cod . '_' . strtoupper( $cod );
    $tradotto = (string) Locale::getDisplayLanguage( $locale, $attiva . '_' . strtoupper( $attiva ) );
    if ( '' !== $tradotto && strtolower( $tradotto ) !== strtolower( $cod ) ) {
        $voci[ $i ]['nome'] = function_exists( 'mb_strtoupper' )
            ? mb_strtoupper( mb_substr( $tradotto, 0, 1 ) ) . mb_substr( $tradotto, 1 )
            : ucfirst( $tradotto );
    }
}
```

---

## 3. `includes/woocommerce.php:1046` — Sincronia scorte include cestino/bozze
**Cosa si rompe:** `mee_lang_woo_copie_di()` usa `'post_status' => 'any'`. Una variante in cestino o in bozza riceve `wc_update_product_stock()`, che può fallire o sporcare dati.

**Esempio:** Prodotto originale ha varianti M, L. Traduco in tedesco: varianti M-de, L-de. Il cliente mette L-de in cestino. Vende M in italiano → `mee_lang_woo_scorta_condivisa()` aggiorna anche L-de (cestinato). WooCommerce potrebbe ripristinare lo stock o loggare errori.

**Correzione minima:** Limitare a stati pubblici.

```php
// In woocommerce.php, riga 1046:
'post_status'      => array( 'publish', 'private' ), // era 'any'
```

---

## 4. `includes/url.php:366-372` — 404 non scattante se mancano le rewrite rules
**Cosa si rompe:** Quando le rewrite rules non sono state flushate (difetto #1), `mee_lang_url_da_indirizzo()` parse l'URL a mano ma non rimette le variabili in `$vars`. Il blocco `isset($vars['mee_lang_lingua'])` è false → niente 404 → WordPress mostra la home (200 OK con contenuto sbagliato).

**Esempio:** Aggiungo lingua `fr` senza flush. Visito `/fr/inesistente/`. `mee_lang_url_da_indirizzo()` torna `['fr', 'inesistente']`. `mee_lang_url_trova()` non trova nulla. `$vars['mee_lang_lingua']` non è settato (le rewrite rules non hanno matchato). Il `if ( isset( $vars['mee_lang_lingua'] ) )` salta → `$vars['error']` non diventa `'404'` → home page italiana con URL francese. Google indicizza contenuto duplicato.

**Correzione minima:** Impostare le variabili anche dal parsing manuale.

```php
// In url.php, dopo riga 273 (dentro mee_lang_url_risolvi):
if ( '' === $lingua ) {
    $da_indirizzo = mee_lang_url_da_indirizzo();
    $lingua       = $da_indirizzo[0];
    $percorso     = $da_indirizzo[1];
    // NUOVO: rimetti le var in modo che il 404 funzioni
    $vars['mee_lang_lingua']   = $lingua;
    $vars['mee_lang_percorso'] = $percorso;
}
```

---

## 5. `assets/js/editor-inline-gutenberg.js:292-317` — Salvataggio traduzioni sovrascrive tutto il contenuto (race condition)
**Cosa si rompe:** Due utenti modificano lingue diverse dello stesso prodotto contemporaneamente. L'ultimo che salva vince, le modifiche dell'altro vanno perse.

**Esempio:** Utente A traduce in inglese, utente B in tedesco. A salva per primo → REST API scrive tutto `post_content` inglese. B salva dopo → REST API scrive tutto `post_content` tedesco (che include i blocchi non toccati da B, ma *senza* le modifiche di A perché B li ha caricati prima del salvataggio di A). Risultato: traduzione inglese persa.

**Correzione minima:** Usare `wp.apiFetch` con `if-match` (ETag) o salvare solo i blocchi modificati via PATCH su singoli blocchi (non supportato da core). Al minimo, avvertire l'utente se il post è cambiato.

```javascript
// In editor-inline-gutenberg.js, dentro salvaTraduzioni(), prima di Promise.all:
var select = window.wp.data.select('core/editor');
var currentPost = select.getCurrentPost();
var lastSaved = currentPost.modified_gmt; // timestamp ultimo salvataggio noto
// Passare lastSaved nel payload e far controllare lato server (serve endpoint custom)
// Workaround minimo: mostrare notice se il post è stato modificato da altri
```

*Nota: fix completo richiede endpoint REST custom o locking; il workaround sopra è solo mitigazione.*

---

## 6. `includes/elenchi.php:134-158` — Filtro lingua applicato a TUTTE le query frontend (widget, related, search)
**Cosa si rompe:** Il filtro `pre_get_posts` priorità 20 gira su *ogni* query non singolare/feed. Widget «Prodotti correlati», «Articoli recenti», ricerca, blocchi Query Loop: tutti mostrano solo la lingua corrente. Va bene per il menu, ma rompe widget che dovrebbero mostrare contenuto misto (es. «Ultimi prodotti» in homepage multilingue).

**Esempio:** Homepage italiana con blocco «Ultimi prodotti». Il blocco usa `WP_Query` per `product`. Il filtro aggiunge `meta_query` → mostra solo prodotti `mee_lang=it` O senza meta. I prodotti tradotti (con meta `de`, `fr`) spariscono. Il titolare vede «mancano prodotti» in homepage.

**Correzione minima:** Escludere query note (widget, REST, blocchi Query Loop) via flag o context.

```php
// In elenchi.php, dentro mee_lang_elenco_query_lingua(), dopo riga 127:
/* Non filtrare query di widget, REST, o blocchi che chiedono contenuto misto */
if ( $query->get( 'mee_lang_no_filter' ) || $query->get( 'wc_shortcode' ) ) {
    return;
}
// Aggiungere anche: if ( doing_action( 'elementor/widgets/widgets_registered' ) ) return; ecc.
```

---

## 7. `includes/admin-colonne.php:771-787` — N×M query per caricare traduzioni nell'editor
**Cosa si rompe:** Per ogni blocco `contenuto` della base, il ciclo chiama `mee_lang_editor_tradotto( $id, $b )` per *ogni* lingua del gruppo. Se la pagina ha 30 blocchi e 5 lingue → 150 chiamate. Se `mee_lang_editor_tradotto()` fa query DB (probabile), l'editor impiega secondi ad aprirsi.

**Esempio:** Pagina «Chi siamo» con 25 paragrafi, 6 lingue. Apri la copia inglese → 150 query meta → timeout PHP o 10+ secondi di attesa.

**Correzione minima:** Pre-caricare tutte le traduzioni in un'unica query per lingua.

```php
// In admin-colonne.php, sostituire righe 771-787 con:
$traduzioni_per_lingua = array();
foreach ( $gruppo_ed as $cod => $id ) {
    $id = (int) $id;
    if ( $id <= 0 || $id === $base_id ) { continue; }
    // Carica TUTTI i meta mee_lang_traduzione_* per questo post in una query
    $meta = get_post_meta( $id );
    $traduzioni_per_lingua[ $cod ] = array();
    foreach ( $meta as $k => $v ) {
        if ( 0 === strpos( $k, 'mee_lang_traduzione_' ) ) {
            $chiave_blocco = substr( $k, strlen( 'mee_lang_traduzione_' ) );
            $traduzioni_per_lingua[ $cod ][ $chiave_blocco ] = $v[0] ?? '';
        }
    }
}
$segmenti = array();
foreach ( $blocchi_base as $b ) {
    if ( 'contenuto' !== ( $b['tipo'] ?? '' ) ) { continue; }
    $chiave = (string) $b['chiave'];
    $tradotti = array();
    foreach ( $traduzioni_per_lingua as $cod => $map ) {
        $tradotti[ $cod ] = $map[ $chiave ] ?? '';
    }
    $segmenti[] = array( 'chiave' => $chiave, 'originale' => (string)($b['sorgente']??''), 'tradotti' => $tradotti );
}
```

---

## 8. `includes/woocommerce.php:1083-1105` — Guard `static $in_corso` non exception-safe e condiviso tra prodotti
**Cosa si rompe:** Se `wc_update_product_stock()` lancia eccezione (es. prodotto in cestino), `$in_corso` resta `true`. Tutti i successivi `woocommerce_product_set_stock` nello stesso request (bulk edit, import) saltano la sincronia.

**Esempio:** Import CSV aggiorna stock di 50 prodotti. Il 3° è in cestino → `wc_update_product_stock()` fallisce → `$in_corso = true` non viene resettato. Prodotti 4-50 non sincronizzano le copie.

**Correzione minima:** Usare `try/finally` (PHP 5.6+) o registrare un `shutdown_function`.

```php
// In woocommerce.php, funzione mee_lang_woo_scorta_condivisa():
static $in_corso = false;
if ( $in_corso || ... ) { return; }
$in_corso = true;
try {
    // ... ciclo foreach ...
} finally {
    $in_corso = false;
}
```

---

## 9. `includes/selettore.php:429-449` — Iniezione selettore nel blocco Navigazione via `strrpos('</nav>')`
**Cosa si rompe:** Se il blocco `core/navigation` renderizza markup diverso (es. `<nav class="...">...</nav>` con attributi, o nav annidati), `strrpos` trova il `</nav>` sbagliato o nessuno. Il selettore non appare o appare nel posto sbagliato.

**Esempio:** Tema Twenty Twenty-Five con navigazione annidata (mega menu). Il blocco restituisce `<nav><div><nav>...</nav></div></nav>`. `strrpos` trova l'ultimo `</nav>` (quello esterno) → selettore inserito *dopo* la chiusura del nav esterno → HTML invalido, selettore fuori dal menu.

**Correzione minima:** Usare `DOMDocument` o filtrare a livello di blocco (render_block_data) invece che stringa. Al minimo, cercare `<nav` e bilanciare tag.

```php
// In selettore.php, sostituire righe 443-449 con:
$dom = new DOMDocument();
@$dom->loadHTML( '<div>' . $contenuto . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
$xpath = new DOMXPath( $dom );
$navs = $xpath->query( '//nav' );
if ( $navs->length > 0 ) {
    $nav = $navs->item( $navs->length - 1 ); // ultimo nav
    $frag = $dom->createDocumentFragment();
    $frag->appendXML( $html );
    $nav->appendChild( $frag );
    $contenuto = $dom->saveHTML( $dom->documentElement->firstChild );
}
return $contenuto;
```

---

## 10. `includes/url.php:159-173` — Global `$GLOBALS['mee_lang_permalink_grezzo']` non reentrant
**Cosa si rompe:** Se `get_permalink( $base_id )` innesca un altro `page_link` (es. plugin che mostra link correlati), il global viene unset prematuramente → il filtro esterno vede `mee_lang_permalink_grezzo = true` e salta la prefissazione lingua → URL sbagliato.

**Esempio:** Plugin «Related Posts» dentro il template chiama `get_permalink()` per un prodotto correlato mentre si sta costruendo il permalink della pagina corrente. Il global viene unset dal callback interno → il permalink del correlato esce senza prefisso lingua.

**Correzione minima:** Usare contatore invece di boolean.

```php
// In url.php, righe 166-168:
$GLOBALS['mee_lang_permalink_grezzo'] = ( $GLOBALS['mee_lang_permalink_grezzo'] ?? 0 ) + 1;
$suo = get_permalink( $base_id );
$GLOBALS['mee_lang_permalink_grezzo']--;
if ( $GLOBALS['mee_lang_permalink_grezzo'] <= 0 ) unset( $GLOBALS['mee_lang_permalink_grezzo'] );
// E all'inizio della funzione (riga 141): if ( ! empty( $GLOBALS['mee_lang_permalink_grezzo'] ) ) return $url;
```

---

## 11. `includes/woocommerce.php:631` — `wp_insert_term` fallisce se slug tradotto esiste già (creato a mano)
**Cosa si rompe:** `mee_lang_woo_traduci_termine()` prova a inserire termine con slug `nome-lingua`. Se il cliente ha già creato quel termine manualmente, `wp_insert_term` ritorna `WP_Error` → funzione torna `0` → la traduzione del prodotto perde quel termine (usa l'originale).

**Esempio:** Categoria «Magliette» (slug `magliette`). Cliente crea manualmente «T-shirts» (slug `magliette-en`) prima di usare il plugin. Importa/traduce → `wp_insert_term` fallisce → prodotto inglese non ha categoria.

**Correzione minima:** Cercare il termine per slug prima di inserire.

```php
// In woocommerce.php, prima di wp_insert_term (riga 642):
$esistente = get_term_by( 'slug', $slug . '-' . $lingua, $tassonomia );
if ( $esistente && ! is_wp_error( $esistente ) ) {
    $nuovo_id = (int) $esistente->term_id;
    // aggiorna meta e gruppo, poi return $nuovo_id
}
```

---

## 12. `includes/selettore.php:382-389` — Chiave statica `$istanza` usa `menu_id` (HTML id) non term_id del menu
**Cosa si rompe:** Due menu nella stessa posizione (es. header e mobile) con `menu_id` vuoto o uguale → chiave identica → il selettore appare solo nel primo.

**Esempio:** Tema Astra: `theme_location='primary'` per desktop e mobile, `menu_id=''` per entrambi. `$istanza = 'primary|'` uguale → static `$fatti` blocca il secondo.

**Correzione minima:** Usare `menu` (term_id) se disponibile, altrimenti fallback.

```php
// In selettore.php, righe 366-372:
$menu_term_id = 0;
if ( is_object( $args ) && isset( $args->menu ) ) {
    $menu_term_id = (int) $args->menu;
} elseif ( is_array( $args ) && isset( $args['menu'] ) ) {
    $menu_term_id = (int) $args['menu'];
}
$istanza = $posizione . '|' . $menu_term_id;
```

---

## 13. `assets/js/editor-inline-gutenberg.js:175-196` — Allineamento blocchi (DP) può matchare blocchi sbagliati
**Cosa si rompe:** L'algoritmo di Needleman-Wunsch con gap penalty 0 preferisce match deboli a gap. Blocchi diversi (es. paragrafo vs titolo) con 2+ «segni» in comune (numeri, link) vengono allineati → il riquadro mostra il testo sorgente sbagliato.

**Esempio:** Originale: `[H2: "Camera 15 m2"], [P: "Grande finestra"]`. Traduzione: `[P: "Room 15 m2"], [P: "Large window"]`. L'H2 originale matcha il P tradotto (condividono «15», «m2») → sotto l'H2 appare il campo per tradurre «Room 15 m2» (sbagliato).

**Correzione minima:** Aumentare soglia per tipi diversi o penalizzare gap.

```javascript
// In editor-inline-gutenberg.js, riga 165:
return (cx >= 3 && cx / Math.max(1, Math.min(kx.length, ky.length)) >= 0.5) ? 1 + cx / Math.min(kx.length, ky.length) : 0;
// E riga 173: p >= 0.5 invece di 0.34
```

---

## 14. `includes/admin-colonne.php:294,442,696` — Lettura `$_GET['post']` senza validazione tipo
**Cosa si rompe:** Se `$_GET['post']` è array (es. `?post[]=1`), `(int)` cast a `1` → accesso a post non intenzionato. Vettore d'attacco basso (solo admin), ma violazione principio «mai fidarsi di $_GET».

**Correzione minima:** `isset( $_GET['post'] ) ? (int) ( is_array( $_GET['post'] ) ? $_GET['post'][0] : $_GET['post'] ) : 0;`

---

## 15. `includes/url.php:41-46` — Regex lingue attive non escapata per caratteri regex nei codici
**Cosa si rompe:** Se un codice lingua contiene caratteri regex (improbabile per ISO 639, ma possibile con codici custom via filtro `mee_lang_lingue_attive`), `preg_quote` li escapa. **MA** il pattern viene usato in `add_rewrite_rule` che accetta regex PCRE. `preg_quote` usa delimitatore `/` di default → se il codice contiene `/` (es. `zh/hans` custom), `preg_quote` non lo escapa perché non è metacarattere PCRE fuori da classe. Il pattern diventa `(zh/hans|it)` → matcha `zh` come lingua e `hans` come percorso.

**Correzione minima:** Forzare delimitatore in `preg_quote`.

```php
// In url.php, riga 46:
return '(' . implode( '|', array_map( function($c){ return preg_quote( $c, '#' ); }, $codici ) ) . ')';
```

---

# DUBBI (non confermati nel codice fornito)

1. **Import WPML/Polylang/TranslatePress/WPGlobus/qTranslate** — I file `includes/import.php` e `includes/lettori*.php` non sono nel source fornito. Non posso verificare: perdita bozze, doppioni, timeout su 500 pagine, rollback «Annulla», spegnimento vecchio plugin.

2. **`mee_lang_editor_tradotto()` e `mee_lang_editor_blocchi()`** — Funzioni usate in `admin-colonne.php` e JS ma non definite nei file dati. Se fanno query per blocco, difetto #7 è confermato; se usano cache, no.

3. **`mee_lang_gruppo()`, `mee_lang_base_id()`, `mee_lang_lingua_del_post()`** — Funzioni core di relazioni non fornite. La correttezza di URL, selettore, WooCommerce, editor dipende da loro.

4. **Nonce in `mee_lang_admin_filtro_query()`** — Usa `$_GET['mee_lang_filtro']` senza nonce. È solo filtro lettura (non modifica DB), ma se un link crafted forza un filtro su utente admin, potrebbe esporre titoli post privati? Basso rischio.

5. **`mee_lang_url_redirect_canonico()`** — Confronta `REQUEST_URI` (path + query string? no, `strtok` rimuove query) con `get_permalink()` path. Se il sito usa `index.php` in URL o ha regole rewrite custom, il confronto può fallire → redirect loop 301.