<?php
/** Arbitro (6/11/2026): stesso slug in tre lingue, senza prefisso esce la lingua del sito. */
define( 'ABSPATH', __DIR__ . '/' );
function add_filter() { return true; }
function add_action() { return true; }
function mee_lang_lingua_del_sito() { return 'en'; }
function get_posts( $a ) {
	$GLOBALS['__a'] = $a;
	$dati = array( 'post' => array( 'madonne' => 2798 ), 'page' => array( 'chi' => 7 ), 'product' => array( 'tela' => 9 ) );
	$t    = $a['post_type'][0];
	return isset( $dati[ $t ][ $a['name'] ] ) && 'en' === $a['meta_query'][0]['value'] ? array( $dati[ $t ][ $a['name'] ] ) : array();
}
require __DIR__ . '/../includes/url.php';
$ko = 0;
function ok( $c, $d ) { global $ko; echo ( $c ? '  ok   ' : '  NO   ' ) . $d . "\n"; if ( ! $c ) { $ko++; } }
ok( array( 'p' => 2798 ) === mee_lang_url_slug_doppio( array( 'name' => 'madonne' ) ), 'articolo: la copia inglese' );
ok( array( 'page_id' => 7 ) === mee_lang_url_slug_doppio( array( 'pagename' => 'chi' ) ), 'pagina: la copia inglese' );
ok( array( 'post_type' => 'product', 'p' => 9 ) === mee_lang_url_slug_doppio( array( 'post_type' => 'product', 'name' => 'tela' ) ), 'prodotto: stesso tipo' );
ok( array( 'name' => 'nessuno' ) === mee_lang_url_slug_doppio( array( 'name' => 'nessuno' ) ), 'senza copia nella lingua del sito resta com\'e\'' );
ok( array( 'pagename' => 'a/chi' ) === mee_lang_url_slug_doppio( array( 'pagename' => 'a/chi' ) ), 'pagine dentro pagine: resta a WordPress' );
ok( array( 'p' => 3 ) === mee_lang_url_slug_doppio( array( 'p' => 3 ) ), 'senza slug non tocca' );
echo $ko ? "ROSSO: $ko\n" : "TUTTO VERDE\n";
exit( $ko ? 1 : 0 );
