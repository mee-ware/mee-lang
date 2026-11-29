<?php
/* Difetto 1: il titolo della copia si traduce dal riquadro del pannello e si salva via REST. */
$js = file_get_contents( __DIR__ . '/../assets/js/editor-inline-gutenberg.js' );
$php = file_get_contents( __DIR__ . '/../includes/admin-colonne.php' );
$ok = strpos( $js, 'stato.titoli' ) !== false
	&& strpos( $js, 'payload.title' ) !== false
	&& strpos( $php, '\'titolo\'    => (string) $p->post_title' ) !== false;
echo $ok ? "TUTTO VERDE: titolo inline e salvataggio REST\n" : "ROSSO: manca il riquadro/salvataggio del titolo\n";
exit( $ok ? 0 : 1 );
