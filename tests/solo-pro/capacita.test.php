<?php
/**
 * [15/11/2026] Quante copie crea una lingua e quante lingue il sito regge
 * (includes/capacita.php). Il calcolo avvisa e non blocca mai.
 *
 * Misure di Fable su Breed: 35 ms per copia, 0,002 ms di filtro elenchi per
 * contenuto pubblicato e per lingua accesa, 200 ms di tempo scelto per gli elenchi.
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['__contenuti'] = 0;

if ( ! function_exists( 'wp_count_posts' ) ) {
	function wp_count_posts( $tipo = 'post' ) {
		return (object) array(
			'publish' => (int) $GLOBALS['__contenuti'],
			'draft'   => 0,
			'private' => 0,
		);
	}
}
if ( ! function_exists( 'mee_lang_tipi_contenuto' ) ) {
	function mee_lang_tipi_contenuto() { return array( 'page' => array() ); }
}
if ( ! function_exists( 'mee_lang_elenco_archiviato' ) ) {
	function mee_lang_elenco_archiviato() { return array(); }
}
if ( ! function_exists( 'mee_lang_lingue_disponibili' ) ) {
	function mee_lang_lingue_disponibili() { return array_fill( 0, 37, 'x' ); }
}

require __DIR__ . '/../includes/capacita.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  FAIL $desc\n"; $ko++; } }

echo "capacita delle lingue\n";

$casi = array(
	500     => 36,
	5000    => 19,
	10000   => 9,
	50000   => 1,
	100000  => 0,
	1000000 => 0,
);

foreach ( $casi as $contenuti => $atteso ) {
	$GLOBALS['__contenuti'] = $contenuti;
	$cap = mee_lang_capacita( 1 );
	ok( (int) $cap['lingue_max'] === $atteso, $contenuti . ' contenuti: lingue_max ' . $atteso . ' (letto ' . $cap['lingue_max'] . ')' );
	ok( (int) $cap['copie'] === $contenuti, $contenuti . ' contenuti: copie = contenuti (letto ' . $cap['copie'] . ')' );
}

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
