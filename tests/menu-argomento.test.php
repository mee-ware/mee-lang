<?php
/** Arbitro: sulle pagine tradotte il tema Newspaper chiama wp_nav_menu col numero del menu. */
define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['__admin'] = false;
$GLOBALS['__altro'] = false;
$GLOBALS['__l']     = 'it';

function add_filter() { return true; }
function is_admin() { return ! empty( $GLOBALS['__admin'] ); }
function get_option( $k, $d = false ) {
	return 'mee_lang_menu_tradotti' === $k ? array( 13 => array( 'en' => 13, 'nl' => 23, 'it' => 24 ) ) : $d;
}
function mee_lang_lingua_corrente() { return $GLOBALS['__l']; }
function mee_lang_altro_plugin_attivo() { return ! empty( $GLOBALS['__altro'] ); }

require __DIR__ . '/../includes/menu.php';

$ko = 0;
function ok( $c, $d ) { global $ko; echo ( $c ? '  ok   ' : '  NO   ' ) . $d . "\n"; if ( ! $c ) { $ko++; } }

echo "menu per argomento nella lingua della pagina\n";

$GLOBALS['__l'] = 'it';
$GLOBALS['__admin'] = false;
$args = array( 'menu' => 13 );
$nuovi = mee_lang_menu_argomento_nella_lingua( $args );
ok( isset( $nuovi['menu'] ) && 24 === $nuovi['menu'], 'it: $args[menu]=13 diventa 24' );

$GLOBALS['__l'] = 'it';
$args = array( 'menu' => (object) array( 'term_id' => 13 ) );
$nuovi = mee_lang_menu_argomento_nella_lingua( $args );
ok( isset( $nuovi['menu'] ) && 24 === $nuovi['menu'], 'it: oggetto term_id 13 diventa 24' );

$GLOBALS['__l'] = 'en';
$args = array( 'menu' => 13 );
$nuovi = mee_lang_menu_argomento_nella_lingua( $args );
ok( isset( $nuovi['menu'] ) && 13 === $nuovi['menu'], 'en: resta 13' );

$GLOBALS['__l'] = 'it';
$args = array( 'menu' => 999 );
$nuovi = mee_lang_menu_argomento_nella_lingua( $args );
ok( isset( $nuovi['menu'] ) && 999 === $nuovi['menu'], 'menu non in mappa: invariato' );

$GLOBALS['__admin'] = true;
$GLOBALS['__l'] = 'it';
$args = array( 'menu' => 13 );
$nuovi = mee_lang_menu_argomento_nella_lingua( $args );
ok( isset( $nuovi['menu'] ) && 13 === $nuovi['menu'], 'in admin: invariato' );
$GLOBALS['__admin'] = false;

echo $ko ? "ROSSO: $ko\n" : "TUTTO VERDE\n";
exit( $ko ? 1 : 0 );
