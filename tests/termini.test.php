<?php
if ( ! function_exists( 'esc_url_raw' ) ) { function esc_url_raw( $u ) { return (string) $u; } }
/** Prove isolate per l'adozione e la conversione dei termini WPML. */

define( 'ABSPATH', __DIR__ . '/' );
define( 'ARRAY_A', 'ARRAY_A' );
$GLOBALS['__term_meta'] = array();
$GLOBALS['__opzioni'] = array( 'mee_lang_lingua_traduzione' => 'it', 'mee_lang_tassonomie_non_traducibili' => array() ); /* [19/11/2026] qui si prova la strada delle categorie TRADUCIBILI: quelle uniche stanno in categorie-uniche.test.php */
$GLOBALS['wp_query'] = array();
$GLOBALS['__terms'] = array(
	101 => (object) array( 'term_id' => 101, 'taxonomy' => 'category', 'slug' => 'news' ),
	201 => (object) array( 'term_id' => 201, 'taxonomy' => 'category', 'slug' => 'notizie' ),
	1   => (object) array( 'term_id' => 1, 'taxonomy' => 'category', 'slug' => 'uncategorized', 'name' => 'Uncategorized' ),
	291 => (object) array( 'term_id' => 291, 'taxonomy' => 'category', 'slug' => 'non-categorizzato', 'name' => 'Non categorizzato' ),
	292 => (object) array( 'term_id' => 292, 'taxonomy' => 'category', 'slug' => 'geen-onderdeel-van-een-categorie', 'name' => 'Geen onderdeel van een categorie' ),
	23  => (object) array( 'term_id' => 23, 'taxonomy' => 'category', 'slug' => 'upcoming', 'name' => 'Upcoming' ),
	309 => (object) array( 'term_id' => 309, 'taxonomy' => 'category', 'slug' => 'in-arrivo', 'name' => 'In arrivo' ),
	308 => (object) array( 'term_id' => 308, 'taxonomy' => 'category', 'slug' => 'aankomende', 'name' => 'Aankomende' ),
	27  => (object) array( 'term_id' => 27, 'taxonomy' => 'category', 'slug' => 'studios', 'name' => 'Studios' ),
	436 => (object) array( 'term_id' => 436, 'taxonomy' => 'category', 'slug' => 'studios-it-2', 'name' => 'Studios IT' ),
	435 => (object) array( 'term_id' => 435, 'taxonomy' => 'category', 'slug' => 'studios-nl-2', 'name' => 'Studios NL' ),
);
function is_wp_error( $valore ) { return false; }
function get_term( $id, $tassonomia = '' ) {
	$id = (int) $id;
	if ( ! isset( $GLOBALS['__terms'][ $id ] ) ) { return null; }
	$termine = $GLOBALS['__terms'][ $id ];
	return '' === $tassonomia || $termine->taxonomy === $tassonomia ? $termine : null;
}
function get_term_by( $campo, $valore, $tassonomia ) {
	/* Come WPML acceso: il termine torna sempre quello della lingua del sito (Breed, 26/10). */
	if ( ! empty( $GLOBALS['__come_wpml'] ) && 'term_taxonomy_id' === $campo ) { return get_term( 1, $tassonomia ); }
	$conversioni = array( 501 => 101, 502 => 201, 1 => 1, 291 => 291, 292 => 292, 23 => 23, 309 => 309, 308 => 308, 27 => 27, 436 => 436, 435 => 435 );
	if ( 'term_taxonomy_id' === $campo && isset( $conversioni[ (int) $valore ] ) ) {
		$id = $conversioni[ (int) $valore ];
	} elseif ( 'slug' === $campo ) {
		$id = 0;
		foreach ( $GLOBALS['__terms'] as $id_termine => $termine ) {
			if ( $termine->slug === (string) $valore && $termine->taxonomy === $tassonomia ) { $id = (int) $id_termine; break; }
		}
		if ( ! $id ) { return false; }
	} else { return false; }
	return get_term( $id, $tassonomia );
}
function get_term_field( $campo, $id, $tassonomia ) { $termine = get_term( $id, $tassonomia ); return $termine && isset( $termine->$campo ) ? $termine->$campo : ''; }
function get_term_meta( $id, $chiave, $singolo = true ) {
	return isset( $GLOBALS['__term_meta'][ (int) $id ][ $chiave ] ) ? $GLOBALS['__term_meta'][ (int) $id ][ $chiave ] : '';
}
function update_term_meta( $id, $chiave, $valore ) {
	$GLOBALS['__term_meta'][ (int) $id ][ $chiave ] = $valore;
	return true;
}
function get_post_meta( $id, $chiave, $singolo = true ) { return ''; }
function update_post_meta( $id, $chiave, $valore ) { return false; }
function get_option( $nome, $difetto = false ) { return array_key_exists( $nome, $GLOBALS['__opzioni'] ) ? $GLOBALS['__opzioni'][ $nome ] : $difetto; }
function update_option( $nome, $valore ) { $GLOBALS['__opzioni'][ $nome ] = $valore; return true; }
function __( $testo, $dominio = '' ) { return $testo; }
function _n( $singolare, $plurale, $numero, $dominio = '' ) { return 1 === (int) $numero ? $singolare : $plurale; }
function add_action( ...$argomenti ) {}
function add_filter( ...$argomenti ) {}
function apply_filters( $gancio, $valore ) { return $valore; }
function home_url( $percorso = '' ) { return 'https://example.test' . $percorso; }
function wp_parse_url( $url ) { return parse_url( $url ); }
function trailingslashit( $percorso ) { return rtrim( $percorso, '/' ) . '/'; }
function get_locale() { return 'en_US'; }
function has_filter( $gancio ) { return false; }
function did_action( $gancio ) { return 0; }
function is_admin() { return false; }
function get_queried_object_id() { return 0; }
function switch_to_locale( $locale ) { return true; }
function is_category() { return true; }
function is_tag() { return false; }
function is_tax() { return false; }
function get_queried_object() { return get_term( 101, 'category' ); }
function get_term_link( $id, $tassonomia = '' ) {
	$termine = get_term( $id, $tassonomia );
	$url = 'https://example.test/' . $termine->slug . '/';
	return function_exists( 'mee_lang_term_link' ) ? mee_lang_term_link( $url, $termine, $tassonomia ) : $url;
}
function esc_attr( $testo ) { return (string) $testo; }
function esc_url( $testo ) { return (string) $testo; }
function sanitize_key( $valore ) { return strtolower( preg_replace( '/[^a-z0-9_\\\\-]/', '', (string) $valore ) ); }
if ( ! function_exists( 'mee_lang_normalizza_codice' ) ) { function mee_lang_normalizza_codice( $codice ) { return strtolower( trim( (string) $codice ) ); } }
if ( ! function_exists( 'wp_unslash' ) ) { function wp_unslash( $valore ) { return is_string( $valore ) ? stripslashes( $valore ) : $valore; } }
if ( ! function_exists( 'sanitize_text_field' ) ) { function sanitize_text_field( $valore ) { return trim( (string) $valore ); } }

class wpdb_finto_termini {
	public $prefix = 'wp_';
	public function esc_like( $t ) { return (string) $t; }
	public function prepare( $sql, ...$valori ) {
		if ( 1 === count( $valori ) && is_array( $valori[0] ) ) { $valori = $valori[0]; }
		foreach ( $valori as $valore ) {
			$sql = preg_replace( '/%[ds]/', is_int( $valore ) ? (string) $valore : "'" . addslashes( (string) $valore ) . "'", $sql, 1 );
		}
		return $sql;
	}
	public $term_taxonomy = 'wp_term_taxonomy';
	public function get_var( $sql ) {
		/* term_taxonomy vero: tt_id 501 -> term 101, 502 -> 201, gli altri uguali. */
		if ( preg_match( '/FROM wp_term_taxonomy WHERE term_taxonomy_id = (\d+)/', $sql, $m ) ) {
			$mappa = array( 501 => 101, 502 => 201 );
			$tt = (int) $m[1];
			return isset( $mappa[ $tt ] ) ? $mappa[ $tt ] : ( isset( $GLOBALS['__terms'][ $tt ] ) ? $tt : null );
		}
		return false !== strpos( $sql, 'icl_translations' ) ? 'wp_icl_translations' : null;
	}
	public function get_col( $sql ) { return false !== strpos( $sql, 'SELECT trid' ) ? array( 7337, 7359, 7363 ) : array(); }
	public function get_results( $sql, $modo = null ) {
		if ( false !== strpos( $sql, 'WHERE trid = 7337' ) ) { return array(
			array( 'element_type' => 'tax_category', 'element_id' => 1, 'language_code' => 'en' ),
			array( 'element_type' => 'tax_category', 'element_id' => 291, 'language_code' => 'it' ),
			array( 'element_type' => 'tax_category', 'element_id' => 292, 'language_code' => 'nl' ),
		); }
		if ( false !== strpos( $sql, 'WHERE trid = 7359' ) ) { return array(
			array( 'element_type' => 'tax_category', 'element_id' => 23, 'language_code' => 'en' ),
			array( 'element_type' => 'tax_category', 'element_id' => 309, 'language_code' => 'it' ),
			array( 'element_type' => 'tax_category', 'element_id' => 308, 'language_code' => 'nl' ),
		); }
		if ( false !== strpos( $sql, 'WHERE trid = 7363' ) ) { return array(
			array( 'element_type' => 'tax_category', 'element_id' => 27, 'language_code' => 'en' ),
			array( 'element_type' => 'tax_category', 'element_id' => 436, 'language_code' => 'it' ),
			array( 'element_type' => 'tax_category', 'element_id' => 435, 'language_code' => 'nl' ),
		); }
		return array();
	}
}
$wpdb = new wpdb_finto_termini();

require dirname( __DIR__ ) . '/includes/lettori.php';
require dirname( __DIR__ ) . '/includes/lettori-wpml.php';
require dirname( __DIR__ ) . '/includes/import.php';
require dirname( __DIR__ ) . '/includes/woocommerce.php';
require_once dirname( __DIR__ ) . '/includes/lingue.php';
require dirname( __DIR__ ) . '/includes/url.php';
require dirname( __DIR__ ) . '/includes/lingua-corrente.php';
require dirname( __DIR__ ) . '/includes/hreflang.php';
require dirname( __DIR__ ) . '/includes/hreflang-gancio.php';

$ko = 0;
function verifica( $condizione, $testo ) {
	global $ko;
	if ( $condizione ) { return; }
	echo "NO: {$testo}\n";
	$ko++;
}

$convertito = function_exists( 'mee_lang_wpml_termine_valido' ) ? mee_lang_wpml_termine_valido( array( 'element_type' => 'tax_category', 'element_id' => 501 ) ) : false;
verifica( array( 'id' => 101, 'tassonomia' => 'category' ) === $convertito, 'term_taxonomy_id viene convertito nel term_id giusto' );
verifica( function_exists( 'mee_lang_wpml_termine_valido' ) && false === mee_lang_wpml_termine_valido( array( 'element_type' => 'tax_pa_materiale', 'element_id' => 501 ) ), 'le tassonomie fuori lista vengono scartate' );

$GLOBALS['__come_wpml'] = true;
$gruppo_come_wpml = mee_lang_wpml_gruppo_termini( 7337, array( 'en' => 'en', 'it' => 'it', 'nl' => 'nl' ), 'en' );
verifica( isset( $gruppo_come_wpml['membri']['it']['id'] ) && 291 === $gruppo_come_wpml['membri']['it']['id'] && 292 === $gruppo_come_wpml['membri']['nl']['id'], 'con WPML acceso (get_term_by filtrato) i term_id restano 1, 291, 292' );
$GLOBALS['__come_wpml'] = false;
$gruppo_wpml = mee_lang_wpml_gruppo_termini( 7337, array( 'en' => 'en', 'it' => 'it', 'nl' => 'nl' ), 'en' );
verifica( array( 'en' => array( 'id' => 1, 'tassonomia' => 'category' ), 'it' => array( 'id' => 291, 'tassonomia' => 'category' ), 'nl' => array( 'id' => 292, 'tassonomia' => 'category' ) ) === $gruppo_wpml['membri'], 'WPML conserva i tre term_id distinti del trid 7337' );
verifica( array( 'lingua' => 'en', 'id' => 1 ) === $gruppo_wpml['base'], 'WPML riconosce il termine en come base del trid 7337' );
verifica( 9 === mee_lang_wpml_quanti_termini(), 'il dry-run conta i nove termini dei tre gruppi validi, senza includere gruppi orfani' );

$gruppo = array(
	'tipo' => 'termine',
	'base' => array( 'lingua' => 'en', 'id' => 101 ),
	'membri' => array(
		'en' => array( 'id' => 101, 'tassonomia' => 'category' ),
		'it' => array( 'id' => 201, 'tassonomia' => 'category' ),
	),
);
verifica( true === mee_lang_import_adotta_gruppo( $gruppo, array() ), 'il gruppo valido di termini viene adottato' );
verifica( 'en' === get_term_meta( 101, 'mee_lang', true ) && 'it' === get_term_meta( 201, 'mee_lang', true ), 'la lingua usa i metadati condivisi dei post' );
verifica( 101 === get_term_meta( 201, 'mee_lang_base', true ), 'la traduzione indica il term_id base' );
verifica( array( 'en' => 101, 'it' => 201 ) === get_term_meta( 101, 'mee_lang_gruppo', true ), 'il gruppo completo e identico su ogni termine' );

verifica( true === mee_lang_import_adotta_gruppo( $gruppo_wpml, array() ), 'il gruppo WPML a tre lingue viene adottato' );
$gruppo_atteso = array( 'en' => 1, 'it' => 291, 'nl' => 292 );
verifica( 'en' === get_term_meta( 1, 'mee_lang', true ) && 'it' === get_term_meta( 291, 'mee_lang', true ) && 'nl' === get_term_meta( 292, 'mee_lang', true ), 'ogni termine conserva la propria lingua' );
verifica( $gruppo_atteso === get_term_meta( 1, 'mee_lang_gruppo', true ) && $gruppo_atteso === get_term_meta( 291, 'mee_lang_gruppo', true ) && $gruppo_atteso === get_term_meta( 292, 'mee_lang_gruppo', true ), 'tutti i termini salvano la mappa dei term_id corretti' );
verifica( '' === get_term_meta( 1, 'mee_lang_base', true ) && 1 === get_term_meta( 291, 'mee_lang_base', true ) && 1 === get_term_meta( 292, 'mee_lang_base', true ), 'mee_lang_base esiste solo sulle copie' );
foreach ( array( 7359, 7363 ) as $trid_prova ) {
	$gruppo_prova = mee_lang_wpml_gruppo_termini( $trid_prova, array( 'en' => 'en', 'it' => 'it', 'nl' => 'nl' ), 'en' );
	verifica( true === mee_lang_import_adotta_gruppo( $gruppo_prova, array() ), 'il gruppo WPML ' . $trid_prova . ' si adotta con i propri membri' );
}
verifica( array( 'en' => 23, 'it' => 309, 'nl' => 308 ) === get_term_meta( 23, 'mee_lang_gruppo', true ), 'il trid 7359 conserva tre term_id differenti' );
verifica( array( 'en' => 27, 'it' => 436, 'nl' => 435 ) === get_term_meta( 27, 'mee_lang_gruppo', true ), 'il trid 7363 conserva tre term_id differenti' );
verifica( function_exists( 'mee_lang_term_link' ) && 'https://example.test/it/notizie/' === mee_lang_term_link( 'https://example.test/notizie/', get_term( 201 ), 'category' ), 'il link dell’archivio tradotto riceve il prefisso lingua e conserva lo slug' );
verifica( 'https://example.test/uncategorized/' === mee_lang_term_link( 'https://example.test/uncategorized/', get_term( 1 ), 'category' ), 'il link della lingua del sito resta senza prefisso' );
verifica( 'https://example.test/nl/geen-onderdeel-van-een-categorie/' === mee_lang_term_link( 'https://example.test/geen-onderdeel-van-een-categorie/', get_term( 292 ), 'category' ), 'il link nl usa il prefisso e lo slug tradotto' );
$_SERVER['REQUEST_URI'] = '/it/';
$filtrati = function_exists( 'mee_lang_filtra_termini_per_lingua' ) ? mee_lang_filtra_termini_per_lingua( array( get_term( 101 ) ) ) : array();
verifica( isset( $filtrati[0]->term_id ) && 201 === (int) $filtrati[0]->term_id, 'l’elenco categorie del post mostra il termine nella lingua corrente' );

$lavoro = mee_lang_import_avvia( 'wpml' );
verifica( isset( $lavoro['fase'] ) && 'termini' === $lavoro['fase'], 'un import senza post avvia comunque la fase termini' );
$GLOBALS['__term_meta'][1] = array();
$GLOBALS['__term_meta'][291] = array();
$GLOBALS['__term_meta'][292] = array();
$GLOBALS['__term_meta'][23] = array();
$GLOBALS['__term_meta'][309] = array();
$GLOBALS['__term_meta'][308] = array();
$GLOBALS['__term_meta'][27] = array();
$GLOBALS['__term_meta'][436] = array();
$GLOBALS['__term_meta'][435] = array();
$esito = isset( $lavoro['id'] ) ? mee_lang_import_un_pezzo( $lavoro['id'], 10 ) : array();
verifica( isset( $esito['stato'] ) && 'finito' === $esito['stato'], 'il pezzo importa i termini e chiude il lavoro' );
verifica( 'it' === get_term_meta( 201, 'mee_lang', true ), 'la fase termini importa i metadati dal gruppo WPML letto a blocchi' );
verifica( 'en' === get_term_meta( 1, 'mee_lang', true ) && 'it' === get_term_meta( 291, 'mee_lang', true ) && 'nl' === get_term_meta( 292, 'mee_lang', true ), 'l’import completo mantiene le tre lingue del trid 7337' );
verifica( array( 'en' => 1, 'it' => 291, 'nl' => 292 ) === get_term_meta( 1, 'mee_lang_gruppo', true ), 'l’import completo mantiene i term_id del trid 7337' );
$archivio = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'it', 'mee_lang_percorso' => 'news' ) );
verifica( isset( $archivio['taxonomy'], $archivio['term'] ) && 'category' === $archivio['taxonomy'] && 'notizie' === $archivio['term'], 'l’archivio del termine base si apre sul termine tradotto' );
verifica( 'Geen onderdeel van een categorie' === get_term( 292, 'category' )->name, 'l’archivio tradotto recupera il nome nl del termine' );
/* Free e' bilingue: lingua del sito più mee_lang_lingua_traduzione. 'nl' non
   e' una lingua attiva, quindi gli indirizzi /nl/ non si aprono e la lingua
   corrente resta quella del sito: quelle affermazioni sono da prova
   trilingue e si saltano qui. */
if ( in_array( 'nl', mee_lang_lingue_attive(), true ) ) {
	$archivio_nl = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'nl', 'mee_lang_percorso' => 'geen-onderdeel-van-een-categorie' ) );
	verifica( isset( $archivio_nl['taxonomy'], $archivio_nl['term'] ) && 'category' === $archivio_nl['taxonomy'] && 'geen-onderdeel-van-een-categorie' === $archivio_nl['term'] && ! isset( $archivio_nl['error'] ), 'l’archivio nl del termine tradotto si apre senza 404' );
	/* [30/10/2026] Sulla copia di Breed /it/non-categorizzato/ arriva dalla regola degli ALLEGATI di
	   WordPress ([^/]+/([^/]+)/?$): con attachment rimasto dentro, WordPress cercava un allegato e dava 404. */
	$archivio_allegato = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'nl', 'mee_lang_percorso' => 'geen-onderdeel-van-een-categorie', 'attachment' => 'geen-onderdeel-van-een-categorie' ) );
	verifica( isset( $archivio_allegato['term'] ) && ! isset( $archivio_allegato['attachment'] ), 'l’archivio tradotto arrivato dalla regola degli allegati non resta un allegato (404)' );
	$GLOBALS['__request_uri'] = '/nl/geen-onderdeel-van-een-categorie/';
	$_SERVER['REQUEST_URI'] = $GLOBALS['__request_uri'];
	verifica( 'nl' === mee_lang_lingua_corrente(), 'la lingua corrente dell’archivio legge il prefisso nl' );
	verifica( 'nl_NL' === mee_lang_switch_locale( 'en_US' ), 'l’archivio nl usa il locale che produce html lang nl-NL' );
}
$GLOBALS['__request_uri'] = '/it/non-categorizzato/';
$_SERVER['REQUEST_URI'] = $GLOBALS['__request_uri'];
verifica( 'it' === mee_lang_lingua_corrente(), 'la lingua corrente dell’archivio legge il prefisso it' );
$hreflang = mee_lang_hreflang_del_post();
verifica( false !== strpos( $hreflang, 'hreflang="it" href="https://example.test/it/notizie/"' ), 'l’archivio stampa hreflang col link nella lingua giusta' );

/* [7/11/2026] noweapon e Breed: spento WPML, Yoast dava il canonico vecchio salvato nei suoi dati (/category/call3it/ senza /it/). */
$canonico = mee_lang_canonical( 'https://vecchio.test/category/sbagliato/' );
verifica( get_term_link( 101, 'category' ) === $canonico, 'il canonico di un archivio di mee-lang e\' l\'indirizzo vero del termine, non quello salvato da Yoast' );

echo $ko ? "{$ko} PROVE ROSSE\n" : "TUTTO VERDE\n";
exit( $ko ? 1 : 0 );
