<?php
/**
 * Arbitro per la lingua corrente di mee-lang (includes/lingua-corrente.php).
 *
 * PHP puro con il WordPress finto scritto a mano. Regole che si verificano:
 * - la catena di priorita': WPML -> Polylang -> meta del post -> ?lang= ->
 *   lingua del sito, e ognuna vince solo se quella prima non risponde;
 * - ?lang= e' dato di fuori: un ?lang=<script> o un ?lang=xx inventato NON
 *   passano;
 * - mee_lang_url_lingua() torna stringa vuota se quella lingua non ha una
 *   pagina vera: mai un ?lang= di ripiego;
 * - mee_lang_locale_di() prende il locale dalla tabella dei locali;
 * - il locale si cambia, ma NON in amministrazione.
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['__locale']         = 'it_IT';
$GLOBALS['__opzioni']        = array();
$GLOBALS['__post']           = array();
$GLOBALS['__meta']           = array();
$GLOBALS['__queried']        = 0;
$GLOBALS['__permalink_base'] = 'https://sito.test';
$GLOBALS['__filtri']         = array();
$GLOBALS['__admin']          = false;
$GLOBALS['__ajax']           = false;
$GLOBALS['__switch_locale']  = array();
$GLOBALS['__pll_corrente']   = false;

if ( ! function_exists( 'get_option' ) ) { function get_option( $n, $d = false ) { return $GLOBALS['__opzioni'][ $n ] ?? $d; } }
if ( ! function_exists( 'get_locale' ) ) { function get_locale() { return $GLOBALS['__locale']; } }
if ( ! function_exists( 'add_filter' ) ) { function add_filter( $t, $c, $p = 10, $a = 1 ) { $GLOBALS['__filtri'][ $t ][ $p ][] = $c; return true; } }
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $t, $v ) {
		$extra = array_slice( func_get_args(), 2 );
		if ( ! empty( $GLOBALS['__filtri'][ $t ] ) ) {
			ksort( $GLOBALS['__filtri'][ $t ] );
			foreach ( $GLOBALS['__filtri'][ $t ] as $priorita => $richiami ) {
				foreach ( $richiami as $richiamo ) {
					$v = call_user_func_array( $richiamo, array_merge( array( $v ), $extra ) );
				}
			}
		}
		return $v;
	}
}
if ( ! function_exists( 'has_filter' ) ) {
	function has_filter( $t, $c = false ) {
		if ( empty( $GLOBALS['__filtri'][ $t ] ) ) { return false; }
		if ( false === $c ) { return true; }
		foreach ( $GLOBALS['__filtri'][ $t ] as $richiami ) {
			if ( in_array( $c, $richiami, true ) ) { return true; }
		}
		return false;
	}
}
if ( ! function_exists( 'esc_url' ) ) { function esc_url( $u ) { return $u; } }
if ( ! function_exists( 'esc_attr' ) ) { function esc_attr( $s ) { return $s; } }
if ( ! function_exists( 'esc_html' ) ) { function esc_html( $s ) { return $s; } }
if ( ! function_exists( 'sanitize_key' ) ) { function sanitize_key( $k ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $k ) ); } }
if ( ! function_exists( 'wp_unslash' ) ) { function wp_unslash( $v ) { return is_string( $v ) ? stripslashes( $v ) : $v; } }
if ( ! function_exists( 'is_admin' ) ) { function is_admin() { return (bool) $GLOBALS['__admin']; } }
if ( ! function_exists( 'wp_doing_ajax' ) ) { function wp_doing_ajax() { return (bool) $GLOBALS['__ajax']; } }
if ( ! function_exists( 'get_queried_object_id' ) ) { function get_queried_object_id() { return (int) $GLOBALS['__queried']; } }
if ( ! function_exists( 'get_post' ) ) {
	function get_post( $id = 0 ) {
		$id = (int) $id > 0 ? (int) $id : (int) $GLOBALS['__queried'];
		return $GLOBALS['__post'][ $id ] ?? null;
	}
}
if ( ! function_exists( 'get_post_status' ) ) {
	function get_post_status( $id ) {
		$p = $GLOBALS['__post'][ (int) $id ] ?? null;
		return $p ? (string) $p->post_status : false;
	}
}
if ( ! function_exists( 'get_post_type' ) ) {
	function get_post_type( $id ) {
		$p = $GLOBALS['__post'][ (int) $id ] ?? null;
		return $p ? (string) $p->post_type : false;
	}
}
if ( ! function_exists( 'get_post_meta' ) ) {
	function get_post_meta( $id, $chiave = '', $singolo = false ) {
		$tutti = $GLOBALS['__meta'][ (int) $id ] ?? array();
		if ( '' === $chiave ) { return $tutti; }
		$valori = $tutti[ $chiave ] ?? array();
		if ( ! $singolo ) { return $valori; }
		return empty( $valori ) ? '' : $valori[0];
	}
}
if ( ! function_exists( 'update_post_meta' ) ) {
	function update_post_meta( $id, $chiave, $valore ) {
		$GLOBALS['__meta'][ (int) $id ][ (string) $chiave ] = array( $valore );
		return true;
	}
}
if ( ! function_exists( 'wp_insert_post' ) ) {
	function wp_insert_post( $dati, $wp_error = false ) { return 0; }
}
if ( ! function_exists( 'get_permalink' ) ) {
	function get_permalink( $id = 0 ) {
		$id = (int) $id > 0 ? (int) $id : (int) $GLOBALS['__queried'];
		$p  = $GLOBALS['__post'][ $id ] ?? null;
		if ( ! $p ) { return ''; }
		$lingua = get_post_meta( $id, 'mee_lang', true );
		$slug   = (string) $p->post_name;
		if ( '' === $lingua || $lingua === mee_lang_lingua_del_sito() ) {
			return rtrim( $GLOBALS['__permalink_base'], '/' ) . '/' . $slug . '/';
		}
		return rtrim( $GLOBALS['__permalink_base'], '/' ) . '/' . $lingua . '/' . $slug . '/';
	}
}
if ( ! function_exists( 'switch_to_locale' ) ) {
	function switch_to_locale( $locale ) {
		$GLOBALS['__switch_locale'][] = $locale;
		return $locale;
	}
}

require __DIR__ . '/../includes/lingue.php';
require __DIR__ . '/../includes/relazioni.php';
require __DIR__ . '/../includes/lingua-corrente.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

function post_finto( $id, $titolo, $slug, $stato = 'publish' ) {
	$GLOBALS['__post'][ (int) $id ] = (object) array(
		'ID'           => (int) $id,
		'post_type'    => 'page',
		'post_status'  => $stato,
		'post_title'   => $titolo,
		'post_content' => '',
		'post_excerpt' => '',
		'post_name'    => $slug,
		'post_author'  => 1,
	);
	return (int) $id;
}
function vai_su( $id ) { $GLOBALS['__queried'] = (int) $id; }
function togli_filtri() { $GLOBALS['__filtri'] = array(); }
function pll_current_language() { return $GLOBALS['__pll_corrente']; }

/* I due post di prova: originale italiano, copia inglese. */
$id_it = post_finto( 20, 'Contatti', 'contatti' );
update_post_meta( $id_it, 'mee_lang', 'it' );
update_post_meta( $id_it, 'mee_lang_gruppo', array( 'it' => 20, 'en' => 21 ) );

$id_en = post_finto( 21, 'Contact', 'contact' );
update_post_meta( $id_en, 'mee_lang', 'en' );
update_post_meta( $id_en, 'mee_lang_base', 20 );
update_post_meta( $id_en, 'mee_lang_gruppo', array( 'it' => 20, 'en' => 21 ) );

vai_su( 20 );
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'en';

/* ---------------------------------------------------------------- *
 * 1. La catena di priorita'                                        *
 * ---------------------------------------------------------------- */
echo "catena di priorita'\n";

ok( mee_lang_lingua_corrente() === 'it', 'senza niente: la lingua del sito' );

vai_su( 21 );
ok( mee_lang_lingua_corrente() === 'en', 'sulla copia: la lingua della copia' );

/* Il meta del post viene PRIMA di ?lang=: una pagina che sa la sua lingua non
   si fa spostare dall'indirizzo. */
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'en';
$_GET['lang'] = 'de';
ok( mee_lang_lingua_corrente() === 'en', 'il meta del post vince su ?lang=' );
unset( $_GET['lang'] );

/* La copia senza meta (per esempio un post creato a mano): li' ?lang= serve. */
$id_orfo = post_finto( 23, 'Orfana', 'orfana' );
vai_su( $id_orfo );
ok( mee_lang_lingua_corrente() === 'it', 'una pagina senza meta ricade sulla lingua del sito' );
$_GET['lang'] = 'en';
ok( mee_lang_lingua_corrente() === 'en', 'senza meta, ?lang=en decide la lingua' );

unset( $_GET['lang'] );
// Precondizione a due lingue: la lingua di traduzione e' 'de' per queste due asserzioni.
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'de';
$_REQUEST['lang'] = 'de';
ok( mee_lang_lingua_corrente() === 'de', '?lang=de passa anche da $_REQUEST' );
$_REQUEST['lang'] = 'fr';
ok( mee_lang_lingua_corrente() === 'it', 'una terza lingua (fr) non passa: si ricade sulla lingua del sito' );
unset( $_REQUEST['lang'] );
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'en';
vai_su( 20 );

/* Polylang, se c'e'. */
$GLOBALS['__pll_corrente'] = 'de';
ok( mee_lang_lingua_corrente() === 'de', 'con Polylang attivo comanda Polylang' );
$_GET['lang'] = 'en';
ok( mee_lang_lingua_corrente() === 'de', 'Polylang vince su ?lang=' );
unset( $_GET['lang'] );
$GLOBALS['__pll_corrente'] = '';

/* WPML, se c'e' e risponde (vince su tutto). */
add_filter( 'wpml_current_language', function ( $lingua ) { return 'fr'; } );
ok( mee_lang_lingua_corrente() === 'fr', 'con WPML attivo comanda WPML, prima di Polylang e di ?lang=' );

/* La funzione del locale e' agganciata a determine_locale (qui i filtri sono
   ancora quelli veri: dopo questa prova la lista si azzera). */
ok( has_filter( 'determine_locale', 'mee_lang_switch_locale' ) === true, 'la funzione e\' agganciata a determine_locale' );

/* WPML agganciato ma muto: si scende nella catena. */
togli_filtri();
add_filter( 'wpml_current_language', function ( $lingua ) { return null; } );
$GLOBALS['__pll_corrente'] = 'de';
ok( mee_lang_lingua_corrente() === 'de', 'un WPML muto non blocca la catena: si scende a Polylang' );
$GLOBALS['__pll_corrente'] = false;
ok( mee_lang_lingua_corrente() === 'it', 'catena intera senza risposte: la lingua del sito' );
togli_filtri();

/* ---------------------------------------------------------------- *
 * 2. ?lang= sanificato                                             *
 * ---------------------------------------------------------------- */
echo "?lang= sanificato\n";

/* Si prova su una pagina SENZA meta: se no vince sempre la lingua del post. */
vai_su( $id_orfo );

$_GET['lang'] = '<script>alert(1)</script>';
ok( mee_lang_lingua_corrente() === 'it', 'un ?lang=<script> non passa: si torna alla lingua del sito' );

$_GET['lang'] = 'xx';
ok( mee_lang_lingua_corrente() === 'it', 'un ?lang=xx inventato non passa' );

$_GET['lang'] = 'EN';
ok( mee_lang_lingua_corrente() === 'en', 'un ?lang=EN in maiuscolo passa, minuscolo' );

$_GET['lang'] = '';
ok( mee_lang_lingua_corrente() === 'it', 'un ?lang= vuoto non passa' );

$_GET['lang'] = array( 'en' );
ok( mee_lang_lingua_corrente() === 'it', 'un ?lang[] ad array non passa' );

unset( $_GET['lang'] );
$_GET['lang'] = 'en';
ok( mee_lang_lingua_da_richiesta() === 'en', 'la funzione della richiesta legge il ?lang= buono' );
$_GET['lang'] = 'it-IT';
ok( mee_lang_lingua_da_richiesta() === '', 'un codice con trattino e maiuscole non entra (non e\' in elenco)' );
unset( $_GET['lang'] );

/* ---------------------------------------------------------------- *
 * 3. e' la lingua base?                                            *
 * ---------------------------------------------------------------- */
echo "lingua base\n";

vai_su( 20 );
ok( mee_lang_e_lingua_base() === true, 'sulla pagina originale: e\' la lingua base' );
vai_su( 21 );
ok( mee_lang_e_lingua_base() === false, 'sulla copia tradotta: NON e\' la lingua base' );

/* ---------------------------------------------------------------- *
 * 4. L'indirizzo dell'altra lingua                                 *
 * ---------------------------------------------------------------- */
echo "url lingua\n";

vai_su( 20 );
ok( mee_lang_url_lingua( 'https://sito.test/contatti/', 'en' ) === 'https://sito.test/en/contact/', 'l\'indirizzo inglese e\' quello della copia inglese' );
ok( mee_lang_url_lingua( 'https://sito.test/contatti/', 'it' ) === 'https://sito.test/contatti/', 'la lingua base porta alla pagina originale' );
ok( mee_lang_url_lingua( 'https://sito.test/contatti/', 'es' ) === '', 'una lingua senza traduzione torna stringa vuota (mai ?lang=)' );
ok( mee_lang_url_lingua( 'https://sito.test/contatti/', 'xx' ) === '', 'una lingua che non esiste torna stringa vuota' );
ok( mee_lang_url_lingua( 'https://sito.test/contatti/', '' ) === '', 'senza lingua non si inventa niente' );
ok( strpos( mee_lang_url_lingua( 'https://sito.test/contatti/', 'es' ), '?lang=' ) === false, 'e non contiene nessun ?lang=' );

/* Una traduzione che esiste nel gruppo ma e' una bozza: NON si linka. [30/10/2026] Prima il link
   restava; da quando le copie nascono in bozza (28/10) quell'indirizzo risponde 404 al visitatore. */
$id_de = post_finto( 22, 'Kontakt', 'kontakt', 'draft' );
update_post_meta( $id_de, 'mee_lang', 'de' );
update_post_meta( $id_it, 'mee_lang_gruppo', array( 'it' => 20, 'en' => 21, 'de' => 22 ) );
vai_su( 20 );
ok( mee_lang_url_lingua( 'https://sito.test/contatti/', 'de' ) === '', 'una copia in bozza non ha indirizzo da dare (404): torna stringa vuota' );

/* ---------------------------------------------------------------- *
 * 5. Locale                                                        *
 * ---------------------------------------------------------------- */
echo "locale\n";

ok( mee_lang_locale_di( 'de' ) === 'de_DE', 'de diventa de_DE' );
ok( mee_lang_locale_di( 'it' ) === 'it_IT', 'it diventa it_IT' );
ok( mee_lang_locale_di( 'en' ) === 'en_GB', 'en diventa en_GB' );
ok( mee_lang_locale_di( 'xx' ) === 'xx', 'una lingua senza locale torna se stessa, non un errore' );
ok( mee_lang_locale_di( '' ) === '', 'senza lingua non si inventa un locale' );
ok( mee_lang_locale_di( 'DE' ) === 'de_DE', 'il maiuscolo non conta' );

/* ---------------------------------------------------------------- *
 * 6. Cambio del locale, e il divieto in amministrazione            *
 * ---------------------------------------------------------------- */
echo "switch locale\n";

$GLOBALS['__switch_locale'] = array();
vai_su( 20 );
$out = mee_lang_switch_locale( 'it_IT' );
ok( $out === 'it_IT', 'sulla lingua del sito il locale non si tocca' );
ok( $GLOBALS['__switch_locale'] === array(), 'e switch_to_locale non viene chiamato' );

vai_su( 21 );
$out = mee_lang_switch_locale( 'it_IT' );
ok( $out === 'en_GB', 'sulla copia inglese si passa al locale en_GB' );
ok( $GLOBALS['__switch_locale'] === array( 'en_GB' ), 'switch_to_locale e\' stato chiamato con en_GB' );

$GLOBALS['__switch_locale'] = array();
$out = mee_lang_switch_locale( 'en_GB' );
ok( $out === 'en_GB' && $GLOBALS['__switch_locale'] === array(), 'se il locale e\' gia\' quello giusto non si chiama niente' );

$GLOBALS['__switch_locale'] = array();
$GLOBALS['__admin']         = true;
$out = mee_lang_switch_locale( 'it_IT' );
ok( $out === 'it_IT', 'IN AMMINISTRAZIONE il locale NON si cambia' );
ok( $GLOBALS['__switch_locale'] === array(), 'e switch_to_locale non viene chiamato nemmeno una volta' );

/* Ajax dal pannello: resta amministrazione, non si cambia. */
$GLOBALS['__ajax'] = true;
ok( mee_lang_switch_locale( 'it_IT' ) === 'it_IT' && $GLOBALS['__switch_locale'] === array(), 'Ajax dal pannello: il locale non si cambia' );

/* Ajax dalla parte pubblica: si cambia. */
$GLOBALS['__admin'] = false;
$out = mee_lang_switch_locale( 'it_IT' );
ok( $out === 'en_GB', 'Ajax dalla parte pubblica: il locale si cambia' );
$GLOBALS['__ajax'] = false;

/* ---------------------------------------------------------------- *
 * [30/10/2026] Cose viste sul WordPress vero (Playground)          *
 * ---------------------------------------------------------------- */
echo "archivi e pagine WooCommerce senza copia\n";
$GLOBALS['__admin'] = false;
$GLOBALS['__oggetto'] = null;
if ( ! function_exists( 'get_queried_object' ) ) {
	function get_queried_object() { return $GLOBALS['__oggetto']; }
}
if ( ! function_exists( 'mee_lang_url_da_indirizzo' ) ) {
	function mee_lang_url_da_indirizzo() { return $GLOBALS['__da_indirizzo'] ?? array( '', '' ); }
}

/* 1. Su un archivio (categoria) l'ID interrogato e' quello del TERMINE: il termine 21 non e'
   la pagina 21 (inglese). Prima la categoria tedesca usciva con lang en-GB. */
post_finto( 21, 'Contact', 'contact' );
update_post_meta( 21, 'mee_lang', 'en' );
vai_su( 21 );
$GLOBALS['__oggetto'] = (object) array( 'term_id' => 21, 'taxonomy' => 'product_cat', 'slug' => 'vini' );
$GLOBALS['__da_indirizzo'] = array( 'de', 'product-category/vini' );
ok( mee_lang_post_corrente_id() === 0, 'su un archivio di termini non c\'e\' nessun post corrente (l\'ID e\' del termine)' );
ok( mee_lang_lingua_corrente() === 'de', 'la categoria sotto /de/ e\' tedesca, non inglese perche\' un post con lo stesso numero lo e\'' );

/* 2. Pagina senza copia servita sotto un prefisso (/de/cart/): comanda l'indirizzo, non il meta
   della pagina originale (it). Prima /de/shop/ e /en/shop/ restavano in lingua base. */
post_finto( 5, 'Shop', 'shop' );
update_post_meta( 5, 'mee_lang', 'it' );
vai_su( 5 );
$GLOBALS['__oggetto'] = $GLOBALS['__post'][5];
$GLOBALS['__da_indirizzo'] = array( 'en', 'shop' );
ok( mee_lang_lingua_corrente() === 'en', 'sotto /en/ la pagina originale senza copia resta nella lingua dell\'indirizzo' );
$GLOBALS['__da_indirizzo'] = array( '', '' );
ok( mee_lang_lingua_corrente() === 'it', 'senza prefisso vale il meta della pagina (it)' );
$GLOBALS['__oggetto'] = null;

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
