<?php
/**
 * [15/11/2026] Licenza scaduta o rifiutata = UNA lingua di traduzione, anche se il vecchio numero e' ancora salvato.
 * Misurato sulla copia di Breed prima della correzione: licenza rifiutata e senza chiave dava ancora 20 lingue.
 */
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['opz'] = array();
function get_option( $n, $d = false ) { return array_key_exists( $n, $GLOBALS['opz'] ) ? $GLOBALS['opz'][ $n ] : $d; }
function update_option( $n, $v ) { $GLOBALS['opz'][ $n ] = $v; return true; }
function delete_option( $n ) { unset( $GLOBALS['opz'][ $n ] ); return true; }
function add_action() {}
function is_admin() { return false; }
require dirname( __DIR__ ) . '/includes/licenza.php';

$errori = 0;
function prova( $ok, $nome ) { global $errori; echo ( $ok ? '  ok   ' : '  FAIL ' ) . $nome . "\n"; if ( ! $ok ) { ++$errori; } }

$GLOBALS['opz'] = array( 'mee_lang_licence_key' => 'MELG-TEST', 'mee_lang_license_max_languages' => 20 );
prova( 20 === mee_lang_licenza_max_lingue(), 'licenza attiva con 20 lingue: 20' );

$GLOBALS['opz']['mee_lang_license_denied_at'] = time();
prova( 1 === mee_lang_licenza_max_lingue(), 'licenza rifiutata dal server (numero vecchio ancora salvato): 1' );

$GLOBALS['opz'] = array( 'mee_lang_license_max_languages' => 20 );
prova( 1 === mee_lang_licenza_max_lingue(), 'nessuna chiave (numero vecchio ancora salvato): 1' );

$GLOBALS['opz'] = array();
prova( 1 === mee_lang_licenza_max_lingue(), 'nessuna licenza: 1' );

exit( $errori > 0 ? 1 : 0 );
