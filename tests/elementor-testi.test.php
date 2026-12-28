<?php
/**
 * Arbitro dei testi Elementor dentro la metabox: ha_dati, testi, scrivi_testi.
 *
 * PHP puro: WordPress non si carica, al suo posto stanno le poche funzioni che
 * servono. Si verificano le tre funzioni che la metabox usa per far comparire i
 * testi Elementor e per riscriverli: senza mee_lang_elementor_ha_dati() la
 * metabox non trovava i testi e mostrava solo il titolo (difetto del 9/11/2026).
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['__meta'] = array();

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
function wp_slash( $valore ) {
	return $valore;
}
function wp_json_encode( $valore ) {
	return json_encode( $valore );
}
function add_action() {
	return true;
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

$albero = array(
	array(
		'id'       => 's1',
		'elType'   => 'section',
		'settings' => array(),
		'elements' => array(
			array(
				'id'       => 'c1',
				'elType'   => 'column',
				'settings' => array(),
				'elements' => array(
					array(
						'id'         => 'w1',
						'elType'     => 'widget',
						'widgetType' => 'heading',
						'settings'   => array( 'title' => 'Audio services in Amsterdam Noord' ),
					),
					array(
						'id'         => 'w2',
						'elType'     => 'widget',
						'widgetType' => 'text-editor',
						'settings'   => array( 'editor' => 'We record, mix and master music.' ),
					),
				),
			),
		),
	),
);
$GLOBALS['__meta'][5]['_elementor_data'] = json_encode( $albero );

echo "mee_lang_elementor_ha_dati\n";
ok( true === mee_lang_elementor_ha_dati( 5 ), 'un JSON Elementor valido e riconosciuto' );
ok( false === mee_lang_elementor_ha_dati( 6 ), 'un post senza meta non ha dati Elementor' );
$GLOBALS['__meta'][7]['_elementor_data'] = '{non e json}';
ok( false === mee_lang_elementor_ha_dati( 7 ), 'un JSON rotto non e riconosciuto' );
$GLOBALS['__meta'][8]['_elementor_data'] = '[]';
ok( false === mee_lang_elementor_ha_dati( 8 ), 'un albero vuoto non ha testi' );

echo "mee_lang_elementor_testi\n";
$testi = mee_lang_elementor_testi( 5 );
ok( isset( $testi['0/elements/0/elements/0#title'] ) && 'Audio services in Amsterdam Noord' === $testi['0/elements/0/elements/0#title'], 'il titolo del widget e raccolto col suo percorso' );
ok( isset( $testi['0/elements/0/elements/1#editor'] ) && 'We record, mix and master music.' === $testi['0/elements/0/elements/1#editor'], 'l editor del widget e raccolto col suo percorso' );
ok( 2 === count( $testi ), 'sono raccolti esattamente due testi' );

echo "mee_lang_elementor_scrivi_testi\n";
$mappa = array(
	'0/elements/0/elements/0#title'  => 'Servizi audio ad Amsterdam Noord',
	'0/elements/0/elements/1#editor' => 'Registriamo, mixiamo e masterizziamo musica.',
);
$fatti = mee_lang_elementor_scrivi_testi( 5, $mappa );
ok( 2 === $fatti, 'i due testi sono riscritti' );
$dopo = json_decode( $GLOBALS['__meta'][5]['_elementor_data'], true );
ok( 'Servizi audio ad Amsterdam Noord' === $dopo[0]['elements'][0]['elements'][0]['settings']['title'], 'il titolo riscritto sta nel JSON' );
ok( 'Registriamo, mixiamo e masterizziamo musica.' === $dopo[0]['elements'][0]['elements'][1]['settings']['editor'], 'l editor riscritto sta nel JSON' );
ok( 's1' === $dopo[0]['id'], 'la struttura resta la stessa' );
ok( 0 === mee_lang_elementor_scrivi_testi( 5, array() ), 'una mappa vuota non scrive niente' );
ok( 0 === mee_lang_elementor_scrivi_testi( 5, array( 'el:' => 'x' ) ), 'una chiave senza percorso non scrive niente' );

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
