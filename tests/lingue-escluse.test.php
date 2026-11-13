<?php
/**
 * Arbitro (5/11/2026): una lingua oltre il tetto non deve far spegnere il vecchio plugin.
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
ok( array() === mee_lang_import_lingue_escluse(), 'la lingua che entra non si segna' );
$l = mee_lang_import_accendi_lingua( 'it', $l );
ok( array() === mee_lang_import_lingue_escluse(), 'la stessa lingua rivista in un altro gruppo non si segna' );
$l = mee_lang_import_accendi_lingua( 'nl', $l );
ok( array( 'nl' => 'nl' ) === mee_lang_import_lingue_escluse(), 'la lingua oltre il tetto si segna' );
$GLOBALS['__meta'] = array(); $GLOBALS['__reg'] = array(); $GLOBALS['__max'] = 9;
function update_post_meta( $i, $k, $v ) { $GLOBALS['__meta'][ $i ][ $k ] = $v; return true; }
function mee_lang_elenco_archiviato() { return array( 'it' ); }
mee_lang_import_adotta_sole( array( 276872 => 'nl' ), 'imp' );
ok( 'nl' === $GLOBALS['__meta'][276872]['mee_lang'], 'la pagina sola prende la sua lingua' );
ok( array( 'it', 'nl' ) === get_option( 'mee_lang_lingue' ), 'e la sua lingua si accende' );
ok( isset( get_option( 'mee_lang_import_toccati' )['imp'] ), 'l\'annulla la conosce' );
$sorgente = file_get_contents( __DIR__ . '/../includes/import.php' );
ok( false !== strpos( $sorgente, "'finito' === \$lavoro['stato'] )" ) && false === strpos( $sorgente, "&& array() === mee_lang_import_lingue_escluse()" ), 'a import finito il vecchio plugin si spegne anche con una lingua esclusa' );
echo $ko ? "ROSSO: $ko\n" : "TUTTO VERDE\n";
exit( $ko ? 1 : 0 );
