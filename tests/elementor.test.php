<?php
/**
 * Arbitro del testo dentro Elementor (includes/elementor.php).
 *
 * PHP puro: WordPress non si carica, al suo posto ci sono le poche funzioni che
 * servono e un traduttore finto che mette un segno davanti al testo.
 *
 * Le regole che si verificano:
 * - SOLO i campi di testo si traducono (title, editor, text, caption, description);
 * - URL, colori, id e classi NON si toccano;
 * - i campi di altri nomi non si toccano, anche se contengono frasi;
 * - la struttura annidata resta identica (stesse chiavi, stesso ordine);
 * - un JSON rotto non si riscrive.
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['__meta'] = array();

function get_post_meta( $id, $chiave, $singolo = false ) {
	$id = (int) $id;
	if ( ! isset( $GLOBALS['__meta'][ $id ][ $chiave ] ) ) {
		return $singolo ? '' : array();
	}
	$valore = $GLOBALS['__meta'][ $id ][ $chave = $chiave ];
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
function wp_slash( $valore ) {
	return $valore;
}
function wp_json_encode( $valore ) {
	return json_encode( $valore );
}
function add_action() {
	return true;
}
/* Il traduttore finto: mette "IT:" davanti, cosi' si vede cosa e' passato. */
function mee_lang_traduci_testo( $testo, $da, $a ) {
	return 'IT: ' . $testo;
}
function mee_lang_lingua_del_post( $id ) {
	return 'en';
}

require __DIR__ . '/../includes/elementor.php';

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

echo "un albero Elementor\n";
$albero = array(
	array(
		'id'       => 'abc123',
		'widgetType' => 'heading',
		'settings' => array(
			'title'     => 'Welcome to the gallery',
			'title_color' => '#ff0000',
			'link'      => 'https://breedartstudios.net/contact/',
			'align'     => 'center',
		),
	),
	array(
		'widgetType' => 'text-editor',
		'settings'   => array(
			'editor'      => '<p>This is the body of the text.</p>',
			'_id'         => 'x9',
			'text_shadow' => 'rgba(0,0,0,0.5)',
			'custom'      => 'a phrase that is not a known text field',
		),
	),
);
$GLOBALS['__meta'][77]['_elementor_data'] = json_encode( $albero );

$fatto = mee_lang_elementor_traduci_post( 77, 'en', 'it' );
ok( 1 === $fatto, 'la copia e stata lavorata' );
$dopo = json_decode( $GLOBALS['__meta'][77]['_elementor_data'], true );
ok( 'IT: Welcome to the gallery' === $dopo[0]['settings']['title'], 'il titolo e tradotto' );
ok( 'IT: <p>This is the body of the text.</p>' === $dopo[1]['settings']['editor'], 'il testo dell editor e tradotto' );
ok( '#ff0000' === $dopo[0]['settings']['title_color'], 'il colore non si tocca' );
ok( 'https://breedartstudios.net/contact/' === $dopo[0]['settings']['link'], 'il link non si tocca' );
ok( 'center' === $dopo[0]['settings']['align'], 'un valore di stile non si tocca' );
ok( 'x9' === $dopo[1]['settings']['_id'], 'l id non si tocca' );
ok( 'rgba(0,0,0,0.5)' === $dopo[1]['settings']['text_shadow'], 'l ombra non si tocca' );
ok( 'a phrase that is not a known text field' === $dopo[1]['settings']['custom'], 'un campo sconosciuto non si tocca anche se e una frase' );
ok( 'abc123' === $dopo[0]['id'], 'la struttura resta la stessa' );

echo "i casi che non devono fare niente\n";
$GLOBALS['__meta'][88]['_elementor_data'] = json_encode( $albero );
ok( 0 === mee_lang_elementor_traduci_post( 88, 'it', 'it' ), 'stessa lingua: non si fa niente' );
ok( 0 === mee_lang_elementor_traduci_post( 99, 'en', 'it' ), 'un post senza Elementor non si tocca' );
$GLOBALS['__meta'][100]['_elementor_data'] = '{non e json}';
ok( 0 === mee_lang_elementor_traduci_post( 100, 'en', 'it' ), 'un JSON rotto non si riscrive' );
ok( '{non e json}' === $GLOBALS['__meta'][100]['_elementor_data'], 'e resta com era' );

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
