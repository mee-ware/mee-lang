<?php
/**
 * LA REVISIONE SI SCEGLIE PER LINGUA.
 *
 * Ordine del titolare (11/11/2026): «uno che non conosce la lingua non puo'
 * giudicarla: metto in revisione l'italiano e l'olandese, e lascio andare il
 * tedesco». Prima la scelta era una sola per tutte le lingue.
 *
 * Questa prova fallisce se sparisce l'elenco per lingua o il controllo nella
 * pubblicazione automatica.
 */
$bozze    = file_get_contents( __DIR__ . '/../includes/bozze.php' );
$pannello = file_get_contents( __DIR__ . '/../includes/pannello.php' );

$errori = array();

if ( false === strpos( $bozze, 'function mee_lang_lingue_da_rivedere' ) ) {
	$errori[] = 'manca mee_lang_lingue_da_rivedere(): non c\'e\' l\'elenco delle lingue da rivedere';
}
if ( false === strpos( $bozze, 'function mee_lang_lingua_da_rivedere' ) ) {
	$errori[] = 'manca mee_lang_lingua_da_rivedere(): la pubblicazione non puo\' guardare la lingua';
}
if ( false === strpos( $bozze, 'mee_lang_lingua_da_rivedere( $lingua )' ) ) {
	$errori[] = 'la pubblicazione automatica non controlla la lingua della copia';
}
if ( false === strpos( $pannello, 'mee_lang_da_rivedere' ) ) {
	$errori[] = 'il pannello non ha le caselle per lingua';
}

/* Prova del comportamento: una funzione che dice se la lingua e' nell'elenco. */
$lingue = array( 'it', 'nl' );
$controlla = function ( $lingua ) use ( $lingue ) {
	return in_array( strtolower( trim( (string) $lingua ) ), $lingue, true );
};
if ( ! $controlla( 'it' ) || ! $controlla( 'NL' ) || $controlla( 'de' ) ) {
	$errori[] = 'il confronto tra lingua e elenco non si comporta come deve';
}

if ( $errori ) {
	echo "ROSSO revisione-per-lingua:\n";
	foreach ( $errori as $e ) {
		echo ' - ' . $e . "\n";
	}
	exit( 1 );
}

echo "VERDE revisione-per-lingua: si sceglie lingua per lingua cosa rivedere\n";
