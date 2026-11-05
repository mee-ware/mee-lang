<?php
/**
 * Arbitro (5/11/2026): una lingua oltre il piano non deve far spegnere il vecchio plugin.
 * Sulla copia di Breed, senza licenza, WPML si spegneva e tutto /nl/ dava 404.
 */
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['__o'] = array();
function get_option( $k, $d = false ) { return isset( $GLOBALS['__o'][ $k ] ) ? $GLOBALS['__o'][ $k ] : $d; }
function update_option( $k, $v ) { $GLOBALS['__o'][ $k ] = $v; return true; }
function add_action() { return true; }
function add_filter() { return true; }
function mee_lang_aggiungi_lingua( $c, $l ) { return count( $l ) >= $GLOBALS['__max'] ? $l : array_merge( $l, array( $c ) ); }
function mee_lang_motivo_rifiuto( $c, $l ) { return in_array( $c, $l, true ) ? 'gia_presente' : ( count( $l ) >= $GLOBALS['__max'] ? 'pieno' : '' ); }
require __DIR__ . '/../includes/import.php';
$ko = 0;
function ok( $c, $d ) { global $ko; echo ( $c ? '  ok   ' : '  NO   ' ) . $d . "\n"; if ( ! $c ) { $ko++; } }
$GLOBALS['__max'] = 1;
$l = mee_lang_import_accendi_lingua( 'it', array() );
ok( array() === mee_lang_import_lingue_fuori_piano(), 'la lingua che entra non si segna' );
$l = mee_lang_import_accendi_lingua( 'it', $l );
ok( array() === mee_lang_import_lingue_fuori_piano(), 'la stessa lingua rivista in un altro gruppo non si segna' );
$l = mee_lang_import_accendi_lingua( 'nl', $l );
ok( array( 'nl' => 'nl' ) === mee_lang_import_lingue_fuori_piano(), 'la lingua oltre il piano si segna' );
$sorgente = file_get_contents( __DIR__ . '/../includes/import.php' );
ok( false !== strpos( $sorgente, "'finito' === \$lavoro['stato'] && array() === mee_lang_import_lingue_fuori_piano()" ), 'con una lingua fuori il vecchio plugin non si spegne' );
echo $ko ? "ROSSO: $ko\n" : "TUTTO VERDE\n";
exit( $ko ? 1 : 0 );
