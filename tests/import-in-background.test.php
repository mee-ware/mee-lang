<?php
/**
 * L'IMPORT CONTINUA DA SOLO.
 *
 * Caso vero dell'11/11/2026: l'import avanzava solo perche' il browser chiamava
 * i blocchi. Chiudendo la pagina si fermava a meta', e restava un sito mezzo
 * importato. Il titolare: «deve essere completato: e' automatico, deve
 * continuare. Io non posso stare sulla pagina con un pezzettino».
 *
 * Questa prova diventa rossa se sparisce il cron, se si programmano due eventi
 * insieme, o se il cron chiama i fornitori di traduzione (token a tradimento).
 */
$file    = file_get_contents( __DIR__ . '/../includes/import-background.php' );
$errori  = array();

if ( false === strpos( $file, "wp_schedule_single_event( time() + 5, 'mee_lang_import_background_pezzo' )" ) ) {
	$errori[] = 'il cron non riprogramma il blocco successivo';
}
if ( false === strpos( $file, "wp_next_scheduled( 'mee_lang_import_background_pezzo' )" ) ) {
	$errori[] = 'manca il controllo che non ci siano due eventi in coda';
}
if ( false !== strpos( $file, 'mee_lang_traduci_testo' ) || false !== strpos( $file, 'wp_remote_post' ) ) {
	$errori[] = 'il cron chiama il fornitore di traduzione: brucerebbe token mentre nessuno guarda';
}
if ( false === strpos( $file, 'mee_lang_import_un_pezzo' ) ) {
	$errori[] = 'il cron non consuma nessun blocco di import';
}

$principale = file_get_contents( __DIR__ . '/../mee-lang.php' );
if ( false === strpos( $principale, 'import-background.php' ) ) {
	$errori[] = 'il file non viene mai caricato dal plugin';
}

if ( $errori ) {
	echo "ROSSO import-in-background:\n";
	foreach ( $errori as $e ) {
		echo ' - ' . $e . "\n";
	}
	exit( 1 );
}

echo "VERDE import-in-background: l'import va avanti da solo con il cron\n";
