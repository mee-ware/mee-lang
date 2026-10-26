<?php
/** Prove isolate per l'adozione e la conversione dei termini WPML. */

define( 'ABSPATH', __DIR__ . '/' );
define( 'ARRAY_A', 'ARRAY_A' );
$GLOBALS['__term_meta'] = array();
$GLOBALS['__opzioni'] = array();
$GLOBALS['__terms'] = array(
	101 => (object) array( 'term_id' => 101, 'taxonomy' => 'category', 'slug' => 'news' ),
	201 => (object) array( 'term_id' => 201, 'taxonomy' => 'category', 'slug' => 'notizie' ),
);
function is_wp_error( $valore ) { return false; }
function get_term( $id, $tassonomia = '' ) {
	$id = (int) $id;
	if ( ! isset( $GLOBALS['__terms'][ $id ] ) ) { return null; }
	$termine = $GLOBALS['__terms'][ $id ];
	return '' === $tassonomia || $termine->taxonomy === $tassonomia ? $termine : null;
}
function get_term_by( $campo, $valore, $tassonomia ) {
	if ( 'term_taxonomy_id' === $campo && in_array( (int) $valore, array( 501, 502 ), true ) ) {
		$id = 501 === (int) $valore ? 101 : 201;
	} elseif ( 'slug' === $campo && in_array( (string) $valore, array( 'news', 'notizie' ), true ) ) {
		$id = 'news' === (string) $valore ? 101 : 201;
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
function mee_lang_lingua_del_sito() { return 'en'; }
function mee_lang_lingua_corrente() { return 'it'; }
function add_action( ...$argomenti ) {}
function add_filter( ...$argomenti ) {}
function home_url( $percorso = '' ) { return 'https://example.test' . $percorso; }
function wp_parse_url( $url ) { return parse_url( $url ); }
function trailingslashit( $percorso ) { return rtrim( $percorso, '/' ) . '/'; }
function mee_lang_lettori_presenti() { return array( 'wpml' ); }
function mee_lang_lettore_dry_run( $fonte ) { return array( 'fonte' => $fonte, 'lingue' => array( 'en' => array(), 'it' => array() ), 'base' => 'en', 'gruppi' => 0, 'da_fare' => 0, 'termini' => 2, 'stringhe' => 0, 'commenti' => 0, 'ignote' => array() ); }
function mee_lang_lettore_gruppi( $fonte, $da, $quanti ) { return array(); }
function mee_lang_lettore_quanti_gruppi( $fonte ) { return 0; }
function mee_lang_lingue_disponibili() { return array( 'en' => array(), 'it' => array() ); }
function mee_lang_lingue_attive() { return array( 'en', 'it' ); }
function is_category() { return true; }
function is_tag() { return false; }
function is_tax() { return false; }
function get_queried_object() { return get_term( 101, 'category' ); }
function mee_lang_post_corrente_id() { return 0; }
function get_term_link( $id, $tassonomia = '' ) {
	$termine = get_term( $id, $tassonomia );
	$url = 'https://example.test/category/' . $termine->slug . '/';
	return function_exists( 'mee_lang_term_link' ) ? mee_lang_term_link( $url, $termine, $tassonomia ) : $url;
}
function esc_attr( $testo ) { return (string) $testo; }
function esc_url( $testo ) { return (string) $testo; }

class wpdb_finto_termini {
	public $prefix = 'wp_';
	public function prepare( $sql, ...$valori ) { return $sql; }
	public function get_var( $sql ) { return false !== strpos( $sql, 'icl_translations' ) ? 'wp_icl_translations' : null; }
	public function get_col( $sql ) { return false !== strpos( $sql, 'SELECT trid' ) ? array( 71 ) : array(); }
	public function get_results( $sql, $modo = null ) {
		if ( false === strpos( $sql, 'WHERE trid' ) ) { return array(); }
		return array(
			array( 'element_type' => 'tax_category', 'element_id' => 501, 'language_code' => 'en' ),
			array( 'element_type' => 'tax_category', 'element_id' => 502, 'language_code' => 'it' ),
		);
	}
}
$wpdb = new wpdb_finto_termini();

require dirname( __DIR__ ) . '/includes/lettori-wpml.php';
require dirname( __DIR__ ) . '/includes/import.php';
require dirname( __DIR__ ) . '/includes/woocommerce.php';
require dirname( __DIR__ ) . '/includes/url.php';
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
verifica( function_exists( 'mee_lang_term_link' ) && 'https://example.test/it/category/notizie/' === mee_lang_term_link( 'https://example.test/category/notizie/', get_term( 201 ), 'category' ), 'il link dell’archivio tradotto riceve il prefisso lingua' );
$filtrati = function_exists( 'mee_lang_filtra_termini_per_lingua' ) ? mee_lang_filtra_termini_per_lingua( array( get_term( 101 ) ) ) : array();
verifica( isset( $filtrati[0]->term_id ) && 201 === (int) $filtrati[0]->term_id, 'l’elenco categorie del post mostra il termine nella lingua corrente' );

$lavoro = mee_lang_import_avvia( 'wpml' );
verifica( isset( $lavoro['fase'] ) && 'termini' === $lavoro['fase'], 'un import senza post avvia comunque la fase termini' );
$esito = isset( $lavoro['id'] ) ? mee_lang_import_un_pezzo( $lavoro['id'], 10 ) : array();
verifica( isset( $esito['stato'] ) && 'finito' === $esito['stato'], 'il pezzo importa i termini e chiude il lavoro' );
verifica( 'it' === get_term_meta( 201, 'mee_lang', true ), 'la fase termini importa i metadati dal gruppo WPML letto a blocchi' );
$archivio = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'it', 'mee_lang_percorso' => 'category/news' ) );
verifica( isset( $archivio['taxonomy'], $archivio['term'] ) && 'category' === $archivio['taxonomy'] && 'notizie' === $archivio['term'], 'l’archivio del termine base si apre sul termine tradotto' );
$hreflang = mee_lang_hreflang_del_post();
verifica( false !== strpos( $hreflang, 'hreflang="it" href="https://example.test/it/category/notizie/"' ), 'l’archivio stampa hreflang col link nella lingua giusta' );

echo $ko ? "{$ko} PROVE ROSSE\n" : "TUTTO VERDE\n";
exit( $ko ? 1 : 0 );
