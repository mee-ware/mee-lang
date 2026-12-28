<?php
/**
 * Arbitro per i testi salvati nelle impostazioni dei plugin (includes/testi-plugin.php).
 */
define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['__admin']   = false;
$GLOBALS['__current'] = 'en';
$GLOBALS['__site']    = 'it';
$GLOBALS['__opzioni'] = array(
	'mee_lang_opzioni_tradotte' => array( 'mc4wp_top_bar' ),
	'mc4wp_top_bar'             => array( 'text_bar' => 'Iscriviti alla newsletter', 'count' => 7 ),
);
$GLOBALS['__memoria'] = array(
	'Iscriviti alla newsletter|it|en' => 'Subscribe to our newsletter',
);

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $tag, $cb, $p = 10, $a = 1 ) { $GLOBALS['__filtri'][ $tag ][] = $cb; return true; }
}
if ( ! function_exists( 'add_action' ) ) { function add_action( $t, $c, $p = 10, $a = 1 ) { return true; } }
if ( ! function_exists( 'do_action' ) ) { function do_action( $t ) { return null; } }
if ( ! function_exists( 'has_filter' ) ) { function has_filter( $tag, $cb = false ) { return ! empty( $GLOBALS['__filtri'][ $tag ] ); } }
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $tag, $valore ) {
		$args = func_get_args();
		if ( empty( $GLOBALS['__filtri'][ $tag ] ) ) {
			return $valore;
		}
		foreach ( $GLOBALS['__filtri'][ $tag ] as $cb ) {
			$valore = call_user_func_array( $cb, array_slice( $args, 1 ) );
		}
		return $valore;
	}
}
if ( ! function_exists( 'is_admin' ) ) { function is_admin() { return (bool) $GLOBALS['__admin']; } }
if ( ! function_exists( 'get_option' ) ) { function get_option( $k, $d = false ) { return $GLOBALS['__opzioni'][ $k ] ?? $d; } }
if ( ! function_exists( 'update_option' ) ) { function update_option( $k, $v, $a = null ) { $GLOBALS['__opzioni'][ $k ] = $v; return true; } }
if ( ! function_exists( 'mee_lang_lingua_corrente' ) ) { function mee_lang_lingua_corrente() { return $GLOBALS['__current']; } }
if ( ! function_exists( 'mee_lang_lingua_del_sito' ) ) { function mee_lang_lingua_del_sito() { return $GLOBALS['__site']; } }
if ( ! function_exists( 'mee_lang_memoria_cerca' ) ) {
	function mee_lang_memoria_cerca( $originale, $da, $a ) {
		$k = $originale . '|' . $da . '|' . $a;
		return isset( $GLOBALS['__memoria'][ $k ] ) ? array( 'tradotto' => $GLOBALS['__memoria'][ $k ] ) : null;
	}
}

require __DIR__ . '/../includes/testi-plugin.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

echo "testi salvati nelle impostazioni dei plugin\n";
ok( has_filter( 'option_mc4wp_top_bar' ) === true, 'il filtro option_mc4wp_top_bar e\' agganciato' );

$GLOBALS['__current'] = 'en';
$GLOBALS['__admin']   = false;
$tradotto = apply_filters( 'option_mc4wp_top_bar', $GLOBALS['__opzioni']['mc4wp_top_bar'] );
ok( is_array( $tradotto ) && ( $tradotto['text_bar'] ?? '' ) === 'Subscribe to our newsletter', 'con lingua corrente en get_option restituisce il testo inglese' );
ok( is_array( $tradotto ) && ( $tradotto['count'] ?? 0 ) === 7, 'un valore numerico resta uguale' );

$GLOBALS['__current'] = 'it';
$italiano = apply_filters( 'option_mc4wp_top_bar', $GLOBALS['__opzioni']['mc4wp_top_bar'] );
ok( is_array( $italiano ) && ( $italiano['text_bar'] ?? '' ) === 'Iscriviti alla newsletter', 'con la lingua del sito resta italiano' );

$GLOBALS['__current'] = 'en';
$GLOBALS['__admin']   = true;
$admin = apply_filters( 'option_mc4wp_top_bar', $GLOBALS['__opzioni']['mc4wp_top_bar'] );
ok( is_array( $admin ) && ( $admin['text_bar'] ?? '' ) === 'Iscriviti alla newsletter', 'in admin resta italiano' );

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
