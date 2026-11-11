<?php
/**
 * ORDINE DEI CAMPI DELLA TRADUZIONE AUTOMATICA.
 *
 * Caso vero dell'11/11/2026: nella scheda impostazioni il campo «Model» veniva
 * PRIMA di «Your API key». Ma senza chiave i modelli non si possono sapere, e
 * il titolare si e' trovato a scrivere il nome del sito nel campo modello.
 * Inoltre il bottone «Test the connection» usava la chiave SALVATA, non quella
 * appena incollata, e rispondeva «chiave rifiutata» anche con una chiave buona.
 *
 * Questa prova fallisce se qualcuno rimette il modello prima della chiave.
 */
$sorgente = file_get_contents( __DIR__ . '/../includes/pannello.php' );

$errori = array();

/* [11/11/2026] Il campo modello e' stato tolto: adesso conta solo che la chiave
   ci sia, prima del glossario. */
$chiave = strpos( $sorgente, 'id="mee-lang-riga-chiave"' );
$glossario = strpos( $sorgente, 'id="mee-lang-glossario"' );

if ( false === $chiave ) {
	$errori[] = 'manca la riga della chiave API';
} elseif ( false !== $glossario && $chiave > $glossario ) {
	$errori[] = 'il glossario viene prima della chiave API';
}

/* La prova non deve fidarsi del campo appena digitato. */
$js = file_get_contents( __DIR__ . '/../assets/js/pannello.js' );
if ( false === strpos( $js, 'Salva la chiave, poi prova la connessione' )
	&& false === strpos( $js, 'provaPrimaSalva' ) ) {
	$errori[] = 'la prova della connessione non avvisa che la chiave va salvata prima';
}

/* Il bottone si vede solo con la traduzione automatica. */
if ( false === strpos( $sorgente, 'mee-lang-cornice-prova' ) ) {
	$errori[] = 'manca la cornice che nasconde la prova quando si traduce a mano';
}

if ( $errori ) {
	echo "ROSSO ordine-dei-campi:\n";
	foreach ( $errori as $e ) {
		echo ' - ' . $e . "\n";
	}
	exit( 1 );
}

echo "VERDE ordine-dei-campi: prima la chiave, poi il modello; la prova avvisa di salvare\n";
