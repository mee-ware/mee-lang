<?php
/**
 * Arbitro dell'interruttore «Ascolta questa pagina» (includes/ascolto.php), 5/11/2026.
 * Acceso di serie (come prima), spento dall'opzione mee_lang_ascolto_attivo = 0.
 */
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['__opzioni'] = array();
function get_option( $k, $d = false ) { return array_key_exists( $k, $GLOBALS['__opzioni'] ) ? $GLOBALS['__opzioni'][ $k ] : $d; }
function is_admin() { return false; }
function is_feed() { return false; }
function is_singular() { return true; }
function add_filter() { return true; }
function add_action() { return true; }
function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }
function esc_html__( $t ) { return $t; }
function esc_attr__( $t ) { return $t; }
function mee_lang_lingua_corrente() { return 'it'; }

require __DIR__ . '/../includes/ascolto.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; echo ( $cond ? '  ok   ' : '  NO   ' ) . $desc . "\n"; if ( ! $cond ) { $ko++; } }

echo "l'interruttore di Ascolta\n";
ok( false !== strpos( mee_lang_ascolto_nel_contenuto( '<p>Testo</p>' ), 'mee-lang-ascolto-bottone' ), 'di serie il pulsante c\'e\' (come prima)' );
$GLOBALS['__opzioni']['mee_lang_ascolto_attivo'] = 0;
ok( '<p>Testo</p>' === mee_lang_ascolto_nel_contenuto( '<p>Testo</p>' ), 'spento: la pagina resta com\'era' );
$GLOBALS['__opzioni']['mee_lang_ascolto_attivo'] = 1;
ok( false !== strpos( mee_lang_ascolto_nel_contenuto( '<p>Testo</p>' ), 'mee-lang-ascolto-bottone' ), 'riacceso: il pulsante torna' );

echo $ko ? "ROSSO: $ko\n" : "TUTTO VERDE\n";
exit( $ko ? 1 : 0 );
