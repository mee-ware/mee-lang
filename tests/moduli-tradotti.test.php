<?php
/**
 * Arbitro dei moduli tradotti nello shortcode (includes/relazioni.php), 5/11/2026.
 * Contact Form 7 scrive l'id come hash (es. 1a2b3c4): col cast a intero diventava il post 1.
 */
define( 'ABSPATH', __DIR__ . '/' );
function add_filter() { return true; }
function add_action() { return true; }
function get_post( $id ) {
	$tipi = array( 10 => 'wpcf7_contact_form', 20 => 'wpcf7_contact_form', 1 => 'post' );
	return isset( $tipi[ $id ] ) ? (object) array( 'post_type' => $tipi[ $id ] ) : null;
}
function get_post_meta( $id, $chiave, $singolo = false ) { return 'mee_lang_gruppo' === $chiave && in_array( (int) $id, array( 10, 20 ), true ) ? array( 'en' => 10, 'it' => 20 ) : ''; }
function mee_lang_lingua_del_sito() { return 'en'; }
function mee_lang_lingua_corrente() { return $GLOBALS['__lingua']; }
class Finto_Modulo { public function id() { return 10; } }
function wpcf7_get_contact_form_by_hash( $hash ) { return '1a2b3c4' === $hash ? new Finto_Modulo() : null; }
$GLOBALS['shortcode_tags']['contact-form-7'] = function ( $args ) { return 'MODULO ' . $args['id']; };
$GLOBALS['__lingua'] = 'it';

require __DIR__ . '/../includes/relazioni.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; echo ( $cond ? '  ok   ' : '  NO   ' ) . $desc . "\n"; if ( ! $cond ) { $ko++; } }
function prova( $id ) { return mee_lang_moduli_tradotti_shortcode( false, 'contact-form-7', array( 'id' => $id ), array() ); }

echo "lo shortcode dei moduli\n";
ok( 'MODULO 20' === prova( '10' ), 'id numerico: esce il modulo della lingua' );
ok( 'MODULO 20' === prova( '1a2b3c4' ), 'hash di CF7: esce il modulo della lingua' );
ok( false === prova( 'fffffff' ), 'hash sconosciuto: lo shortcode resta al suo plugin' );
ok( false === prova( '1abc' ), 'testo che comincia con una cifra: non diventa il post 1' );
$GLOBALS['__lingua'] = 'en';
ok( false === prova( '1a2b3c4' ), 'gia\' nella lingua giusta: lo shortcode resta al suo plugin' );

echo $ko ? "ROSSO: $ko\n" : "TUTTO VERDE\n";
exit( $ko ? 1 : 0 );
