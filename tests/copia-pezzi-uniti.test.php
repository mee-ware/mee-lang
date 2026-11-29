<?php
define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['__meta'] = array();
$GLOBALS['__posts'] = array();

function get_post( $id ) {
	$id = (int) $id;
	return isset( $GLOBALS['__posts'][ $id ] ) ? $GLOBALS['__posts'][ $id ] : null;
}
function get_post_meta( $id, $chiave, $singolo = false ) {
	$id = (int) $id;
	if ( ! isset( $GLOBALS['__meta'][ $id ][ $chiave ] ) ) {
		return $singolo ? '' : array();
	}
	$valore = $GLOBALS['__meta'][ $id ][ $chiave ];
	return $singolo ? $valore : array( $valore );
}
function update_post_meta( $id, $chiave, $valore ) {
	$GLOBALS['__meta'][ (int) $id ][ (string) $chiave ] = $valore;
	return true;
}
function delete_post_meta( $id, $chiave ) {
	unset( $GLOBALS['__meta'][ (int) $id ][ (string) $chiave ] );
	return true;
}
function wp_slash( $v ) { return $v; }
function wp_json_encode( $v ) { return json_encode( $v ); }
function add_action() { return true; }
function sanitize_textarea_field( $v ) { return trim( (string) $v ); }
function sanitize_key( $v ) { return preg_replace( '/[^a-z0-9_\-]/i', '', (string) $v ); }
function mee_lang_lingua_del_post( $id ) { return 'en'; }
function wp_update_post( $data ) { $GLOBALS['__posts'][ (int) $data['ID'] ]->post_content = $data['post_content']; $GLOBALS['__posts'][ (int) $data['ID'] ]->post_title = isset($data['post_title']) ? $data['post_title'] : $GLOBALS['__posts'][ (int) $data['ID'] ]->post_title; $GLOBALS['__posts'][ (int) $data['ID'] ]->post_excerpt = isset($data['post_excerpt']) ? $data['post_excerpt'] : $GLOBALS['__posts'][ (int) $data['ID'] ]->post_excerpt; return (int)$data['ID']; }
function __($s){return $s;}

require __DIR__ . '/../includes/segmenti.php';
require __DIR__ . '/../includes/editor-copia.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

$base_text = 'aspires to build a future where global security is based on cooperation and trust.';
$copia_text1 = 'aspira a costruire un futuro';
$copia_text2 = 'in cui la sicurezza globale si basa sulla cooperazione e la fiducia.';
$shortcode = '[tdc_zone type="content"]';
$base_content = $shortcode . $base_text . $shortcode;
$copia_content = $shortcode . $copia_text1 . $copia_text2 . $shortcode;

$GLOBALS['__posts'][1] = (object) array( 'ID' => 1, 'post_title' => 't', 'post_excerpt' => '', 'post_content' => $base_content );
$GLOBALS['__posts'][2] = (object) array( 'ID' => 2, 'post_title' => 't2', 'post_excerpt' => '', 'post_content' => $copia_content );

$blocchi = mee_lang_copia_blocchi( 2, 1 );
$contenuti = array_filter( $blocchi, function( $b ){ return 'contenuto' === $b['tipo']; } );
ok( 1 === count( $contenuti ), 'un solo riquadro per i due pezzi' );
$b = array_values( $contenuti )[0];
ok( false !== strpos( $b['tradotto'], $copia_text1 ) && false !== strpos( $b['tradotto'], $copia_text2 ), 'traduzione intera nel riquadro' );

# salvataggio
$inseriti = array( $b['chiave'] => $copia_text1 . ' ' . $copia_text2 );
mee_lang_copia_salva( 2, 1, $inseriti, 'en', 'it' );
$nuovo = get_post( 2 )->post_content;
ok( 1 === substr_count( $nuovo, $copia_text1 . ' ' . $copia_text2 ), 'testo una volta sola' );
ok( false !== strpos( $nuovo, $shortcode ), 'shortcode intatto' );

echo $ko ? "ROSSO: $ko\n" : "TUTTO VERDE\n";
exit( $ko ? 1 : 0 );
