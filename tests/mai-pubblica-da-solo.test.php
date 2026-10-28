<?php
/**
 * mee-lang non pubblica mai niente da solo.
 *
 * [28/10/2026] Ordine del titolare: «mai pubblicare niente senza che sia verificata o da me o,
 * nel caso di mee-lang, da chi scrive la pagina. mee-lang non deve pubblicare mai niente da solo.»
 * La prova legge ogni file PHP del plugin: se una chiamata che crea o aggiorna un contenuto
 * (wp_insert_post, wp_update_post) chiede lo stato «publish», o se compare wp_publish_post,
 * e' ROSSA. Le letture di pagine pubblicate (get_posts) restano libere.
 */
$radice = dirname( __DIR__ );
$file   = array_merge( glob( $radice . '/includes/*.php' ), array( $radice . '/mee-lang.php' ) );
$rossi  = array();
foreach ( $file as $f ) {
	$testo = (string) file_get_contents( $f );
	if ( preg_match_all( '/wp_(insert|update)_post\s*\((.{0,800}?)\)\s*;/s', $testo, $trovati ) ) {
		foreach ( $trovati[2] as $pezzo ) {
			/* Eccezione unica: le varianti di WooCommerce (product_variation). Per loro
			   «publish» vuol dire solo «variante attiva»; online si vedono soltanto se e'
			   pubblicato il prodotto, che nasce in bozza. In bozza resterebbero spente. */
			if ( false !== strpos( $pezzo, 'product_variation' ) ) {
				continue;
			}
			if ( preg_match( "/[\'\"]post_status[\'\"]\s*=>\s*[\'\"]publish[\'\"]/", $pezzo ) ) {
				$rossi[] = basename( $f ) . ': crea o aggiorna un contenuto con post_status publish';
			}
		}
	}
	if ( preg_match( '/wp_publish_post\s*\(/', $testo ) ) {
		$rossi[] = basename( $f ) . ': chiama wp_publish_post';
	}
}
foreach ( $rossi as $r ) {
	echo "  NO   {$r}\n";
}
echo $rossi ? count( $rossi ) . " prove ROSSE: mee-lang pubblica da solo\n" : "TUTTO VERDE: mee-lang non pubblica niente da solo\n";
exit( $rossi ? 1 : 0 );
