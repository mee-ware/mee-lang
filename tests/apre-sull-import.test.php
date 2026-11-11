<?php
/**
 * IL PLUGIN SI APRE SULL'IMPORT.
 *
 * Ordine del titolare (11/11/2026): «voglio assolutamente che il plugin apra su
 * import... le lingue le scegli dopo che ha importato, perche' prima vediamo le
 * lingue che ha portato».
 */
$sorgente = file_get_contents( __DIR__ . '/../includes/pannello.php' );
$errori   = array();
if ( ! preg_match( "/return isset\( \\\$schede\[ \\\$scheda \] \)\s*\?\s*\\\$scheda\s*:\s*'importa';/", $sorgente ) ) {
	$errori[] = 'la scheda predefinita non e\' piu\' «importa»';
}
if ( $errori ) {
	echo "ROSSO apre-sull-import:\n - " . implode( "\n - ", $errori ) . "\n";
	exit( 1 );
}
echo "VERDE apre-sull-import: il pannello si apre sull'import\n";
