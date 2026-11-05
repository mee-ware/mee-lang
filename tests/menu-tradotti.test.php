<?php
/** Arbitro (5/11/2026): su /it/ il posto del menu prende il menu italiano portato da WPML. */
define( 'ABSPATH', __DIR__ . '/' );
function add_filter() { return true; }
function is_admin() { return false; }
function get_option( $k, $d = false ) { return 'mee_lang_menu_tradotti' === $k ? array( 5 => array( 'en' => 5, 'it' => 434 ) ) : $d; }
function mee_lang_lingua_corrente() { return $GLOBALS['__l']; }
require __DIR__ . '/../includes/menu.php';
$ko = 0;
function ok( $c, $d ) { global $ko; echo ( $c ? '  ok   ' : '  NO   ' ) . $d . "\n"; if ( ! $c ) { $ko++; } }
$GLOBALS['__l'] = 'it';
ok( array( 'primary' => 434, 'altro' => 9 ) === mee_lang_menu_posizioni_nella_lingua( array( 'primary' => 5, 'altro' => 9 ) ), 'in italiano il menu italiano, gli altri posti restano' );
$GLOBALS['__l'] = 'nl';
ok( array( 'primary' => 5 ) === mee_lang_menu_posizioni_nella_lingua( array( 'primary' => 5 ) ), 'senza menu in quella lingua resta quello che c\'e\'' );
echo $ko ? "ROSSO: $ko\n" : "TUTTO VERDE\n";
exit( $ko ? 1 : 0 );
