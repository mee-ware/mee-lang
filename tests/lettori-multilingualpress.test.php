<?php
/**
 * Arbitro del lettore di MultilingualPress (includes/lettori-multilingualpress.php).
 *
 * PHP puro: WordPress NON si carica. Al suo posto il WordPress finto di sempre,
 * piu' un $wpdb programmabile che restituisce le righe della tabella
 * wp_multilingual_linked. I post vivono su blog diversi ma qui, nel finto,
 * get_post() li vede tutti quanti: il lettore li filtra con la regola comune.
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['__opzioni']          = array();
$GLOBALS['__opzioni_site']     = array();
$GLOBALS['__post']             = array();
$GLOBALS['__tabelle_esistenti']= array( 'multilingual_linked' );

function get_option( $nome, $difetto = false ) {
	if ( array_key_exists( $nome, $GLOBALS['__opzioni'] ) ) {
		return $GLOBALS['__opzioni'][ $nome ];
	}

	return $difetto;
}
function get_site_option( $nome, $difetto = false ) {
	if ( array_key_exists( $nome, $GLOBALS['__opzioni_site'] ) ) {
		return $GLOBALS['__opzioni_site'][ $nome ];
	}
	if ( array_key_exists( $nome, $GLOBALS['__opzioni'] ) ) {
		return $GLOBALS['__opzioni'][ $nome ];
	}

	return $difetto;
}
function update_option( $nome, $valore ) { $GLOBALS['__opzioni'][ $nome ] = $valore; return true; }

if ( ! function_exists( 'post_type_exists' ) ) { function post_type_exists( $tipo ) { return ! in_array( (string) $tipo, array( 'elementor_library', 'revision', 'nav_menu_item' ), true ); } }
function get_post( $id ) {
	$id = (int) $id;
	return isset( $GLOBALS['__post'][ $id ] ) ? (object) $GLOBALS['__post'][ $id ] : null;
}
function get_post_status( $id ) {
	$p = get_post( $id );

	return is_object( $p ) && isset( $p->post_status ) ? (string) $p->post_status : '';
}
function get_current_blog_id() { return 1; }
function switch_to_blog( $blog_id ) { unset( $blog_id ); return true; }
function restore_current_blog() { return true; }
function taxonomy_exists( $t ) { return true; }
function get_terms( $a = array() ) { return array(); }
function get_term_meta( $id, $chiave, $singolo = true ) { return ''; }
function get_locale() { return 'it_IT'; }
function apply_filters( $gancio, $valore ) { return $valore; }
function is_serialized( $v ) { return is_string( $v ) && preg_match( '/^[aOs]:/', $v ); }
function maybe_unserialize( $v ) { return is_serialized( $v ) ? unserialize( $v ) : $v; }
function __ ( $t, $d = '' ) { return $t; }
function _n( $a, $b, $n, $d = '' ) { return 1 === (int) $n ? $a : $b; }
function sanitize_key( $k ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $k ) ); }

class WP_Error { }

if ( ! defined( 'ARRAY_A' ) ) { define( 'ARRAY_A', 'ARRAY_A' ); }

class wpdb_mlp_test {
	public $base_prefix = 'wp_';
	public $prefix      = 'wp_';
	public $righe       = array();
	public function get_var( $query ) {
		if ( false !== stripos( (string) $query, 'SHOW TABLES LIKE' ) ) {
			if ( preg_match( "/'([^']+)'/", (string) $query, $m ) ) {
				return in_array( str_replace( $this->prefix, '', $m[1] ), $GLOBALS['__tabelle_esistenti'], true ) ? $m[1] : null;
			}
		}
		return null;
	}
	public function get_results( $query, $modo = null ) {
		unset( $modo );
		if ( false !== stripos( (string) $query, 'multilingual_linked' ) ) {
			return $this->righe;
		}
		return array();
	}
}
$GLOBALS['wpdb'] = new wpdb_mlp_test();
$wpdb            = $GLOBALS['wpdb'];

/* Il lettore chiama mee_lang_import_coppia(), che in produzione arriva da
   import.php: qui la si carica davvero. Il suo guard in testa chiede
   mee_lang_normalizza_codice (pannello.php): la si finge prima, con la stessa
   identica regola, cosi' pannello.php resta fuori (WordPress NON si carica). */
if ( ! function_exists( 'mee_lang_normalizza_codice' ) ) {
	function mee_lang_normalizza_codice( $codice ) {
		return sanitize_key( (string) $codice );
	}
}
if ( ! function_exists( 'mee_lang_import_coppia' ) ) {
	require __DIR__ . '/../includes/import.php';
}
require __DIR__ . '/../includes/lingue.php';
require __DIR__ . '/../includes/lettori.php';
require __DIR__ . '/../includes/lettori-multilingualpress.php';

$ko = 0;
function ok( $cond, $desc ) {
	global $ko;
	if ( $cond ) { echo "  ok   $desc\n"; }
	else { echo "  NO   $desc\n"; $ko++; }
}

/* --- dati di prova ----------------------------------------------------- */
function prova_post_mlp( $id, $stato = 'publish' ) {
	$p = new stdClass();
	$p->ID          = (int) $id;
	$p->post_status = (string) $stato;
	$GLOBALS['__post'][ (int) $id ] = $p;
}
prova_post_mlp( 100, 'publish' );   // it, base
prova_post_mlp( 101, 'publish' );   // en
prova_post_mlp( 102, 'publish' );   // de, pubblicato
prova_post_mlp( 103, 'publish' );   // lingua ignota

$GLOBALS['__opzioni']['inpsyde_multilingual'] = array(
	1 => array( 'lang' => 'it_IT' ),
	2 => array( 'lang' => 'en_US' ),
	3 => array( 'lang' => 'de_DE' ),
	4 => array( 'lang' => 'zz_ZZ' ),
);
/* Il Free e' bilingue: lingua del sito (it) piu' UNA sola lingua di
   traduzione (en). Il de del blog 3 resta fuori. */
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'en';
$GLOBALS['__opzioni_site']['inpsyde_multilingual'] = $GLOBALS['__opzioni']['inpsyde_multilingual'];

$GLOBALS['wpdb']->righe = array(
	(object) array( 'ml_source_blogid' => 1, 'ml_source_elementid' => 100, 'ml_blogid' => 1, 'ml_elementid' => 100 ),
	(object) array( 'ml_source_blogid' => 1, 'ml_source_elementid' => 100, 'ml_blogid' => 2, 'ml_elementid' => 101 ),
	(object) array( 'ml_source_blogid' => 1, 'ml_source_elementid' => 100, 'ml_blogid' => 3, 'ml_elementid' => 102 ),
	(object) array( 'ml_source_blogid' => 1, 'ml_source_elementid' => 100, 'ml_blogid' => 4, 'ml_elementid' => 103 ),
	// gruppo orfano: un solo post valido
	(object) array( 'ml_source_blogid' => 1, 'ml_source_elementid' => 200, 'ml_blogid' => 1, 'ml_elementid' => 200 ),
	(object) array( 'ml_source_blogid' => 1, 'ml_source_elementid' => 200, 'ml_blogid' => 2, 'ml_elementid' => 999 ),
);

echo "== 1. rilevamento ==\n";
ok( true === mee_lang_mlp_presente(), 'MultilingualPress presente' );
$lingue = mee_lang_mlp_lingue();
ok( isset( $lingue['it'] ) && isset( $lingue['en'] ), 'lingue normalizzate: la coppia bilingue (it, en)' );
ok( ! isset( $lingue['de'] ), 'il de non passa: una sola lingua di traduzione' );
$mappa = mee_lang_mlp_mappa_lingue();
ok( 2 === count( $mappa ), 'mappa: solo i blog della coppia bilingue (it, en)' );
ok( 'it' === mee_lang_mlp_lingua_base(), 'lingua base it' );
ok( array() === mee_lang_mlp_codici_ignoti(), 'nessun blog ignoto: de e zz restano fuori dalla coppia' );

echo "== 2. gruppi ==\n";
ok( 2 === mee_lang_mlp_quanti_gruppi(), 'due coppie origine (100 e 200)' );
ok( 1 === mee_lang_mlp_quanti_orfani(), 'un orfano (solo un post valido)' );
$gruppi = mee_lang_mlp_gruppi( 0, 50 );
ok( 1 === count( $gruppi ), 'un solo gruppo valido: ' . count( $gruppi ) );
$g = isset( $gruppi[0] ) ? $gruppi[0] : array();
ok( is_array( $g ) && isset( $g['membri']['it'] ), 'membro it presente' );
ok( isset( $g['membri']['en'] ), 'membro en presente' );
ok( ! isset( $g['membri']['de'] ), 'il de resta fuori: una sola lingua di traduzione' );
ok( ! isset( $g['non_mappati'][4] ), 'blog fuori dalla coppia non entra nel gruppo' );
ok( 'it' === ( isset( $g['base']['lingua'] ) ? $g['base']['lingua'] : '' ), 'base it' );
ok( 100 === (int) ( isset( $g['base']['id'] ) ? $g['base']['id'] : 0 ), 'base id 100' );
$dry = mee_lang_mlp_dry_run();
ok( 2 === (int) $dry['post'], 'post importabili 2 (la coppia it, en del gruppo valido)' );
ok( 0 === count( mee_lang_mlp_stringhe() ), 'nessuna stringa' );
ok( 0 === mee_lang_mlp_quante_stringhe(), 'quante_stringhe zero' );
$offset = mee_lang_mlp_gruppi( 1, 1 );
ok( 0 === count( $offset ), 'con da=1 nessun gruppo valido (l\'orfano si salta)' );

echo "\nKO: $ko\n";
exit( $ko > 0 ? 1 : 0 );
