<?php
/**
 * Arbitro del lettore di Bogo (includes/lettori-bogo.php).
 *
 * PHP puro: WordPress NON si carica. Il finto e' minimale: post in un globale
 * e meta in un altro; il $wpdb finto restituisce la lista dei post solo se la
 * query contiene post_status IN ('publish', 'draft' ), come su MySQL.
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'DAY_IN_SECONDS', 86400 );

$ko = 0;
function ok( $condizione, $descrizione ) {
	global $ko;
	if ( $condizione ) {
		echo "  ok   $descrizione\n";
	} else {
		echo "  NO   $descrizione\n";
		$ko++;
	}
}
function uguale( $atteso, $ottenuto, $descrizione ) {
	global $ko;
	if ( $atteso === $ottenuto ) {
		echo "  ok   $descrizione\n";
	} else {
		echo "  NO   $descrizione\n";
		echo "      atteso:   " . var_export( $atteso, true ) . "\n";
		echo "      ottenuto: " . var_export( $ottenuto, true ) . "\n";
		$ko++;
	}
}

$GLOBALS['__opzioni'] = array();
$GLOBALS['__post']    = array();
$GLOBALS['__meta']    = array();
$GLOBALS['__locale']  = 'it_IT';
$GLOBALS['__bogo_locales'] = array( 'it_IT', 'en_US', 'de_DE' );

function get_option( $nome, $difetto = false ) {
	return array_key_exists( $nome, $GLOBALS['__opzioni'] ) ? $GLOBALS['__opzioni'][ $nome ] : $difetto;
}
function get_locale() { return $GLOBALS['__locale']; }

if ( ! function_exists( 'post_type_exists' ) ) { function post_type_exists( $tipo ) { return ! in_array( (string) $tipo, array( 'elementor_library', 'revision', 'nav_menu_item' ), true ); } }
function get_post( $id ) {
	$id = (int) $id;
	return isset( $GLOBALS['__post'][ $id ] ) ? (object) $GLOBALS['__post'][ $id ] : null;
}
function get_post_meta( $id, $chiave, $singolo = true ) {
	$id = (int) $id;
	$v  = isset( $GLOBALS['__meta'][ $id ][ $chiave ] ) ? $GLOBALS['__meta'][ $id ][ $chiave ] : '';
	return $singolo ? $v : array( $v );
}
function get_post_types( $argomenti = array(), $uscita = 'names' ) {
	return array( 'post' => 'post', 'page' => 'page', 'attachment' => 'attachment' );
}
function apply_filters( $gancio, $valore ) { return $valore; }
function __ ( $t, $d = '' ) { return $t; }
function _n( $a, $b, $n, $d = '' ) { return 1 === (int) $n ? $a : $b; }
function maybe_unserialize( $v ) { return is_string( $v ) && preg_match( '/^[aOs]:/', $v ) ? unserialize( $v ) : $v; }
function is_serialized( $v ) { return is_string( $v ) && preg_match( '/^[aOs]:/', $v ); }
function esc_html( $t ) { return (string) $t; }
function esc_html__( $t, $d = '' ) { return $t; }
function sanitize_key( $k ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $k ) ); }
class WP_Error { public $codice; public function __construct( $c = '' ) { $this->codice = $c; } public function get_error_code() { return $this->codice; } }
function is_wp_error( $v ) { return $v instanceof WP_Error; }

function mee_lang_lingue_disponibili() {
	return array( 'it' => 'Italiano', 'en' => 'English', 'de' => 'Deutsch' );
}
function mee_lang_locale_varianti() {
	return array( 'pt_BR' => 'pt-br', 'zh_Hant' => 'zh-hant' );
}
function mee_lang_nome_tradotto( $c ) { return $c; }

function bogo_available_locales( $args = '' ) { return $GLOBALS['__bogo_locales']; }
function bogo_get_language( $locale ) { return (string) $locale; }
function bogo_get_default_locale() { return 'it_IT'; }

class wpdb_finto_lettori_bogo {
	public $prefix = 'wp_';
	public $posts  = 'wp_posts';
	public $post;
	public function prepare( $query, ...$a ) {
		if ( 1 === count( $a ) && is_array( $a[0] ) ) { $a = $a[0]; }
		$i = 0;
		return preg_replace_callback( '/%[sdfi]/', function ( $m ) use ( &$i, $a ) {
			$v = $a[ $i++ ] ?? '';
			return '%s' === $m[0] ? "'" . $v . "'" : (string) (int) $v;
		}, (string) $query );
	}
	public function get_results( $query ) {
		if ( false !== strpos( $query, 'FROM wp_posts' ) && false !== strpos( $query, "post_status IN ('publish', 'draft'" ) ) {
			$fuori = array();
			foreach ( (array) $this->post as $riga ) {
				$fuori[] = (object) $riga;
			}
			return $fuori;
		}
		return array();
	}
}
$wpdb = new wpdb_finto_lettori_bogo();
$GLOBALS['wpdb'] = $wpdb;

require __DIR__ . '/../includes/lettori.php';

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
require __DIR__ . '/../includes/lettori-bogo.php';

/* Mondo di Bogo: 3 gruppi tradotti, uno orfano, un post solo. */
$righe = array();
$meta  = array();
$postato = function ( $id, $stato, $locale ) {
	global $righe, $meta;
	$righe[] = array( 'ID' => $id, 'post_status' => $stato, 'post_type' => 'page' );
	$meta[ $id ]['_locale'] = $locale;
};
/* gruppo 1: 3 lingue */
$postato( 10, 'publish', 'it_IT' );
$postato( 11, 'publish', 'en_US' );
$postato( 12, 'publish',  'de_DE' );
foreach ( array( 10, 11, 12 ) as $id ) { $meta[ $id ]['_original_post'] = 'guid-1'; }
/* gruppo 2: 2 lingue */
$postato( 20, 'publish', 'it_IT' );
$postato( 21, 'publish', 'en_US' );
foreach ( array( 20, 21 ) as $id ) { $meta[ $id ]['_original_post'] = 'guid-2'; }
/* gruppo 3: 1 lingua nota + 1 ignota */
$postato( 40, 'publish', 'it_IT' );
$postato( 41, 'publish', 'xx_XX' );
foreach ( array( 40, 41 ) as $id ) { $meta[ $id ]['_original_post'] = 'guid-3'; }
/* gruppo 4: orfano (un post vero) */
$postato( 50, 'publish', 'it_IT' );
$postato( 51, 'publish', 'en_US' ); // 51 non entra in __post (orfano)
$meta[ 50 ]['_original_post'] = 'guid-4';
$meta[ 51 ]['_original_post'] = 'guid-4';
unset( $meta[ 51 ] ); // 51 non ha meta e non e' un post valido
/* post 30 solo: non ha _original_post, non e' un gruppo */
$postato( 30, 'publish', 'it_IT' );

foreach ( $righe as $r ) {
	$GLOBALS['__post'][ $r['ID'] ] = array( 'post_status' => $r['post_status'], 'post_type' => $r['post_type'] );
}
$GLOBALS['__meta'] = $meta;
$wpdb->post = $righe;

/* Bogo e' presente. */
$GLOBALS['__bogo_presente'] = true;
/* Il Free e' bilingue: lingua del sito (it) piu' UNA sola lingua di
   traduzione. La si imposta qui: col de in piu' il gruppo 1 avrebbe tre
   membri, ma il Free ne porta dentro al massimo due. */
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'en';

echo "== bogo: presente ==\n";
ok( true === mee_lang_bogo_presente(), 'Bogo c\'e\'' );

echo "== bogo: lingue ==\n";
$lingue = mee_lang_bogo_lingue();
ok( isset( $lingue['en'] ), 'inglese tra le lingue' );
ok( isset( $lingue['de'] ), 'tedesco tra le lingue (l\'elenco resta quello della fonte)' );
uguale( 'it', mee_lang_bogo_lingua_base(), 'la base e\' it' );

echo "== bogo: gruppi ==\n";
$gruppi = mee_lang_bogo_gruppi( 0, 50 );
ughelper:
$chiavi = array_map( function ( $g ) { return $g['chiave']; }, $gruppi );
ok( in_array( 'bogo:post:' . md5( 'guid-1' ), $chiavi, true ), 'gruppo 1 c\'e\'' );
ok( in_array( 'bogo:post:' . md5( 'guid-3' ), $chiavi, true ), 'gruppo 3 (con ignota) c\'e\'' );
uguale( 3, count( $gruppi ), 'tre gruppi validi' );
uguale( 10, $gruppi[ array_search( 'bogo:post:' . md5( 'guid-1' ), $chiavi, true ) ]['base']['id'], 'la base del gruppo 1 e\' 10' );
uguale( 2, count( $gruppi[ array_search( 'bogo:post:' . md5( 'guid-1' ), $chiavi, true ) ]['membri'] ), '2 membri nel gruppo 1: it e la traduzione, il de resta fuori' );
$g1 = $gruppi[ array_search( 'bogo:post:' . md5( 'guid-1' ), $chiavi, true ) ];
uguale( array( 'it', 'en' ), array_keys( $g1['membri'] ), 'lingue ordinate' );

$g3 = $gruppi[ array_search( 'bogo:post:' . md5( 'guid-3' ), $chiavi, true ) ];
uguale( array( 'it' => array( 'id' => 40 ) ), $g3['membri'], 'membri del gruppo 3' );
uguale( array( 'xx_XX' => array( 'id' => 41 ) ), $g3['non_mappati'], 'lingua ignota nel gruppo 3' );

echo "== bogo: gruppi senza post validi ==\n";
mondo_bogo_orfano:
$abbiamo_guid4 = in_array( 'bogo:post:' . md5( 'guid-4' ), $chiavi, true );
ok( ! $abbiamo_guid4, 'il gruppo 4 (orfano) resta fuori dai validi' );
uguale( 1, mee_lang_bogo_quanti_orfani(), 'un orfano' );
uguale( 4, mee_lang_bogo_quanti_gruppi(), "quattro gruppi nella fonte (uno e' orfano)" );
uguale( 6, mee_lang_bogo_quanti_post(), 'sei post da importare: il de del gruppo 1 resta fuori' );
echo "== bogo: paging ==\n";
$primi = mee_lang_bogo_gruppi( 0, 1 );
uguale( 1, count( $primi ), 'con quanti=1 si legge un gruppo' );
uguale( array(), mee_lang_bogo_gruppi( 0, 0 ), 'con quanti=0 non si legge niente' );

echo "== bogo: stringhe ==\n";
uguale( array(), mee_lang_bogo_stringhe(), 'Bogo non ha stringhe' );
uguale( 0, mee_lang_bogo_quante_stringhe(), 'zero stringhe' );

echo "== bogo: preventivo ==\n";
$dry = mee_lang_bogo_dry_run();
ok( isset( $dry['lingue']['it'] ), 'dry run: lingue' );
uguale( 4, $dry['gruppi'], 'dry run gruppi' );
uguale( 0, $dry['stringhe'], 'dry run stringhe' );
uguale( 1, $dry['ignote_post'], 'dry run ignote_post' );

echo "== bogo: presenti nel registro ==\n";
$lettori = mee_lang_lettori();
ok( isset( $lettori['bogo'] ), 'bogo e\' nel registro' );

if ( $ko === 0 ) {
	echo "TUTTO VERDE\n";
	exit( 0 );
}
echo "$ko prove ROSSE\n";
exit( 1 );
