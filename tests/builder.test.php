<?php
/**
 * Arbitro del testo negli altri page builder (includes/builder.php).
 *
 * PHP puro, con WordPress finto e un traduttore finto che marca il testo.
 * Verifica: i meta dei builder si traducono nei campi di testo e non altrove;
 * gli URL restano; gli shortcode di Divi e WPBakery traducono il testo fra i
 * tag e NON gli attributi.
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['__meta'] = array();

function get_post_meta( $id, $chiave, $singolo = false ) {
	$id = (int) $id;
	if ( ! isset( $GLOBALS['__meta'][ $id ][ $chiave ] ) ) {
		return $singolo ? '' : array();
	}
	return $singolo ? $GLOBALS['__meta'][ $id ][ $chiave ] : array( $GLOBALS['__meta'][ $id ][ $chiave ] );
}
function update_post_meta( $id, $chiave, $valore ) {
	$GLOBALS['__meta'][ (int) $id ][ (string) $chiave ] = $valore;
	return true;
}
function wp_slash( $v ) {
	return $v;
}
function wp_json_encode( $v ) {
	return json_encode( $v );
}
function maybe_unserialize( $v ) {
	return is_string( $v ) && preg_match( '/^a:\d+:/', $v ) ? unserialize( $v ) : $v; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- prova, formato serializzato
}
function get_post( $id ) {
	return isset( $GLOBALS['__post'] ) ? $GLOBALS['__post'] : null;
}
function wp_update_post( $dati ) {
	$GLOBALS['__post']->post_content = $dati['post_content'];
	return 1;
}
function add_action() {
	return true;
}
function mee_lang_traduci_testo( $testo, $da, $a ) {
	return 'IT: ' . $testo;
}

require __DIR__ . '/../includes/builder.php';

$ko = 0;
function ok( $cond, $desc ) {
	global $ko;
	if ( $cond ) {
		echo "  ok   $desc\n";
	} else {
		echo "  NO   $desc\n";
		$ko++;
	}
}

echo "i meta dei builder\n";
$bricks = array(
	array( 'id' => 'a1', 'name' => 'heading', 'settings' => array( 'text' => 'Welcome to the studio', 'link' => 'https://example.test/a/' ) ),
	array( 'id' => 'a2', 'name' => 'text', 'settings' => array( 'text' => '<p>Third line of the text.</p>', 'customClass' => 'big-red' ) ),
);
$GLOBALS['__meta'][10]['bricks_data'] = serialize( $bricks );
$fatti = mee_lang_builder_traduci_post( 10, 'en', 'it' );
$dopo  = unserialize( $GLOBALS['__meta'][10]['bricks_data'] ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- prova
ok( 1 === $fatti, 'un builder serializzato viene riscritto' );
ok( 'IT: Welcome to the studio' === $dopo[0]['settings']['text'], 'il testo si traduce' );
ok( 'https://example.test/a/' === $dopo[0]['settings']['link'], 'il link resta' );
ok( 'big-red' === $dopo[1]['settings']['customClass'], 'la classe resta' );
ok( 'a1' === $dopo[0]['id'], 'la struttura resta' );

echo "un builder salvato come array (come lo restituisce WordPress vero)\n";
/* [5/11/2026] get_post_meta() di WordPress spacchetta da solo: SiteOrigin e Bricks arrivano array, non testo. */
$GLOBALS['__meta'][11]['panels_data'] = array( 'widgets' => array( array( 'title' => 'Our exhibitions', 'panels_info' => array( 'class' => 'SiteOrigin_Widget' ) ) ) );
$fatti = mee_lang_builder_traduci_post( 11, 'en', 'it' );
$dopo  = $GLOBALS['__meta'][11]['panels_data'];
ok( 1 === $fatti, 'un builder salvato come array viene riscritto' );
ok( is_array( $dopo ) && 'IT: Our exhibitions' === $dopo['widgets'][0]['title'], 'il testo dentro l\'array si traduce' );
ok( is_array( $dopo ) && 'SiteOrigin_Widget' === $dopo['widgets'][0]['panels_info']['class'], 'la classe del widget resta' );

echo "gli shortcode di Divi e WPBakery\n";
$contenuto = '[vc_row][vc_column][vc_column_text css=".vc_custom_1"]The text we want in Italian.[/vc_column_text][/vc_column][/vc_row]'
	. '[et_pb_text _builder_version="4.0"]Divi text here.[/et_pb_text]';
$nuovo = mee_lang_builder_shortcode( $contenuto, 'en', 'it' );
ok( false !== strpos( $nuovo, 'IT: The text we want in Italian.' ), 'il testo dentro vc_column_text si traduce' );
ok( false !== strpos( $nuovo, 'css=".vc_custom_1"' ), 'gli attributi restano intatti' );
ok( false !== strpos( $nuovo, 'IT: Divi text here.' ), 'il testo dentro et_pb_text si traduce' );
ok( false !== strpos( $nuovo, '[/vc_column_text]' ) && false !== strpos( $nuovo, '[vc_row]' ), 'i tag esterni restano' );

echo "i casi che non si toccano\n";
ok( 0 === mee_lang_builder_traduci_post( 77, 'it', 'it' ), 'stessa lingua: niente' );
ok( 0 === mee_lang_builder_traduci_post( 55, 'en', 'it' ), 'un post senza dati di builder non si tocca' );
ok( 'plain text without shortcodes' === mee_lang_builder_shortcode( 'plain text without shortcodes', 'en', 'it' ), 'senza shortcode il testo non cambia' );

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
