<?php
/**
 * Import automatico all'attivazione di mee-lang (includes/attivazione.php e
 * includes/elenchi.php): l'import da WPML/Polylang parte da solo quando il
 * plugin viene acceso.
 *
 * PHP puro, con le funzioni di WordPress scritte a mano.
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'MEE_LANG_VERSION', '1.0.0' );
if ( ! defined( 'DAY_IN_SECONDS' ) ) {
	define( 'DAY_IN_SECONDS', 86400 );
}

$GLOBALS['__opzioni'] = array();
$GLOBALS['__post']    = array();
$GLOBALS['__meta']    = array();
$GLOBALS['__user_can'] = true;
$GLOBALS['__redirect'] = null;
$GLOBALS['__lettori']  = array();

function azzera() {
	$GLOBALS['__opzioni']  = array();
	$GLOBALS['__redirect'] = null;
	$GLOBALS['__lettori']  = array();
}

if ( ! function_exists( 'get_option' ) ) {
	function get_option( $nome, $ripiego = false ) {
		return array_key_exists( $nome, $GLOBALS['__opzioni'] ) ? $GLOBALS['__opzioni'][ $nome ] : $ripiego;
	}
}
if ( ! function_exists( 'update_option' ) ) {
	function update_option( $nome, $valore ) {
		$GLOBALS['__opzioni'][ $nome ] = $valore;
		return true;
	}
}
if ( ! function_exists( 'add_option' ) ) {
	function add_option( $nome, $valore ) {
		if ( array_key_exists( $nome, $GLOBALS['__opzioni'] ) ) {
			return false;
		}
		$GLOBALS['__opzioni'][ $nome ] = $valore;
		return true;
	}
}
if ( ! function_exists( 'delete_option' ) ) {
	function delete_option( $nome ) {
		unset( $GLOBALS['__opzioni'][ $nome ] );
		return true;
	}
}
if ( ! function_exists( 'current_user_can' ) ) {
	function current_user_can( $c ) {
		return ! empty( $GLOBALS['__user_can'] );
	}
}
if ( ! function_exists( 'wp_doing_ajax' ) ) {
	function wp_doing_ajax() {
		return false;
	}
}
if ( ! function_exists( 'is_admin' ) ) {
	function is_admin() {
		return true;
	}
}
if ( ! function_exists( 'admin_url' ) ) {
	function admin_url( $percorso = '' ) {
		return 'https://sito.test/wp-admin/' . ltrim( (string) $percorso, '/' );
	}
}
if ( ! function_exists( 'add_query_arg' ) ) {
	function add_query_arg( $argomenti, $url = '' ) {
		$query = http_build_query( (array) $argomenti );
		$sep   = strpos( (string) $url, '?' ) === false ? '?' : '&';
		return (string) $url . $sep . $query;
	}
}
if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $k ) {
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) );
	}
}
if ( ! function_exists( 'wp_safe_redirect' ) ) {
	function wp_safe_redirect( $u, $s = 302 ) {
		$GLOBALS['__redirect'] = (string) $u;
		throw new Exception( 'redirect:' . (string) $u );
	}
}
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $tag, $valore ) {
		return $valore;
	}
}
if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $t, $c, $p = 10, $a = 1 ) {
		return true;
	}
}
if ( ! function_exists( 'add_action' ) ) {
	function add_action( $t, $c, $p = 10, $a = 1 ) {
		$GLOBALS['__azioni'][ $t ][ $c ] = $p;
		return true;
	}
}
if ( ! function_exists( 'register_activation_hook' ) ) {
	function register_activation_hook( $f, $c ) {
		return true;
	}
}
if ( ! function_exists( 'register_deactivation_hook' ) ) {
	function register_deactivation_hook( $f, $c ) {
		return true;
	}
}
if ( ! function_exists( 'mee_lang_lettori' ) ) {
	function mee_lang_lettori() {
		return $GLOBALS['__lettori'];
	}
}
if ( ! function_exists( 'mee_lang_lettore_lingue' ) ) {
	function mee_lang_lettore_lingue( $c ) {
		return array( 'it', 'en' );
	}
}
if ( ! function_exists( 'mee_lang_lettore_quanti_gruppi' ) ) {
	function mee_lang_lettore_quanti_gruppi( $c ) {
		$d = $GLOBALS['__lettori'][ (string) $c ] ?? array();
		return (int) ( $d['gruppi'] ?? 0 );
	}
}
if ( ! function_exists( 'mee_lang_lettore_quante_stringhe' ) ) {
	function mee_lang_lettore_quante_stringhe( $c ) {
		$d = $GLOBALS['__lettori'][ (string) $c ] ?? array();
		return (int) ( $d['stringhe'] ?? 0 );
	}
}
if ( ! function_exists( 'mee_lang_slug_pannello' ) ) {
	function mee_lang_slug_pannello() {
		return 'mee-lang';
	}
}
if ( ! function_exists( 'mee_lang_lingua_corrente' ) ) {
	function mee_lang_lingua_corrente() {
		return 'it';
	}
}

require __DIR__ . '/../includes/import.php';
require __DIR__ . '/../includes/elenchi.php';
require __DIR__ . '/../includes/attivazione.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

echo "import automatico all'attivazione\n";

/* (a) fonte finta, nessun import fatto: redirect alla scheda Importa, l'import non parte da solo */
azzera();
$GLOBALS['__user_can'] = true;
$GLOBALS['__lettori']  = array(
	'polylang' => array( 'nome' => 'Polylang', 'presente' => true, 'gruppi' => 3, 'stringhe' => 0, 'lingue' => 2 ),
);
$GLOBALS['__opzioni']['mee_lang_import_automatico'] = 1;

$redirect = null;
$throw = null;
try {
	mee_lang_import_automatico_se_serve();
} catch ( Exception $e ) {
	$throw = $e->getMessage();
}
$redirect = $GLOBALS['__redirect'] ?? null;
/* [23/11/2026] Revisione wordpress.org: dopo l'attivazione si apre la scheda Importa, ma l'import parte solo col clic su «Import now». */
ok( is_string( $redirect ) && false === strpos( $redirect, 'mee_lang_auto' ), 'con fonte finta admin_init apre la scheda Importa senza far partire l\'import (niente mee_lang_auto)' );
ok( is_string( $redirect ) && false !== strpos( $redirect, 'scheda=importa' ), 'il redirect porta alla scheda Importa' );
ok( ! array_key_exists( 'mee_lang_import_automatico', $GLOBALS['__opzioni'] ), 'il segnale viene cancellato quando parte il redirect' );

/* (b) nessuna fonte: nessun redirect */
azzera();
$GLOBALS['__user_can'] = true;
$GLOBALS['__lettori']  = array();
$GLOBALS['__opzioni']['mee_lang_import_automatico'] = 1;
$GLOBALS['__redirect'] = null;
$throw = null;
try {
	mee_lang_import_automatico_se_serve();
} catch ( Exception $e ) {
	$throw = $e->getMessage();
}
ok( $GLOBALS['__redirect'] === null, 'senza fonti non c\'e\' redirect' );

/* (c) gia' un import fatto: nessun redirect */
azzera();
$GLOBALS['__user_can'] = true;
$GLOBALS['__lettori']  = array(
	'polylang' => array( 'nome' => 'Polylang', 'presente' => true, 'gruppi' => 3, 'stringhe' => 0, 'lingue' => 2 ),
);
$GLOBALS['__opzioni']['mee_lang_import_automatico'] = 1;
$GLOBALS['__opzioni']['mee_lang_import'] = array(
	'old' => array( 'id' => 'old', 'stato' => 'finito', 'fase' => 'fine', 'creato' => 1 ),
);
$GLOBALS['__redirect'] = null;
$throw = null;
try {
	mee_lang_import_automatico_se_serve();
} catch ( Exception $e ) {
	$throw = $e->getMessage();
}
ok( $GLOBALS['__redirect'] === null, 'con import gia\' fatto non c\'e\' redirect' );

/* (d) import in corso: il filtro elenchi non tocca la query */
azzera();
$GLOBALS['__opzioni']['mee_lang_import'] = array(
	'x' => array( 'id' => 'x', 'stato' => 'in_corso', 'fase' => 'gruppi', 'creato' => 1 ),
);
ok( (bool) mee_lang_import_in_corso(), 'una fonte finta in corso e\' riconosciuta' );

class Query_Finta {
	public $v = array();
	public function get( $k ) { return $this->v[ $k ] ?? ''; }
	public function set( $k, $x ) { $this->v[ $k ] = $x; }
	public function is_singular() { return false; }
	public function is_feed() { return false; }
	public function is_embed() { return false; }
}
$q = new Query_Finta();
$q->v['meta_query'] = array( 'relation' => 'OR', array( 'key' => '_featured', 'value' => 'yes' ) );
mee_lang_elenco_query_lingua( $q );
ok( ! isset( $q->v['meta_query'] ) || $q->v['meta_query'] === array( 'relation' => 'OR', array( 'key' => '_featured', 'value' => 'yes' ) ), 'con import in corso il filtro non tocca la meta_query' );

$pagine = array(
	(object) array( 'ID' => 20 ),
	(object) array( 'ID' => 21 ),
);
$fuori = mee_lang_elenco_solo_lingua( $pagine );
ok( count( $fuori ) === 2, 'con import in corso il filtro get_pages non rimuove nulla' );

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
