<?php
/**
 * LA CHIAVE API NON E' UNA PASSWORD.
 *
 * Caso vero dell'11/11/2026: il campo della chiave era type="password", Chrome
 * capiva di essere in un login e riempiva anche il campo «Model» col nome utente
 * salvato (il nome del sito, "breedartstudios"). Il titolare si e' trovato il
 * modello sbagliato senza averlo scritto lui.
 *
 * Questa prova diventa rossa se qualcuno rimette type="password".
 */
$sorgente = file_get_contents( __DIR__ . '/../includes/pannello.php' );

$errori = array();

/* La chiave resta mascherata (non si mostra in chiaro), ma dichiarata come
   password NUOVA: cosi' Chrome non la tratta come un accesso e non riempie il
   campo modello con il nome utente salvato. */
if ( false !== strpos( $sorgente, 'type="password" name="mee_lang_chiave_api"' ) ) {
	$errori[] = 'il campo della chiave e\' dichiarato password: Chrome propone di salvarla e riempie il campo accanto';
}

if ( false === strpos( $sorgente, 'mee-lang-chiave-api' ) ) {
	$errori[] = 'manca la classe che segnala il campo come chiave API, non come accesso';
}

/* Il campo modello deve dichiarare di non essere un campo da riempire.
   Si guarda la finestra subito dopo il nome: il codice PHP in mezzo contiene
   un `>`, quindi una regex che si ferma al primo `>` non funziona. */
$pos = strpos( $sorgente, 'name="mee_lang_modello"' );
if ( false === $pos || false === strpos( substr( $sorgente, $pos, 400 ), 'autocomplete="off"' ) ) {
	$errori[] = 'il campo modello non ha autocomplete="off"';
}

if ( $errori ) {
	echo "ROSSO chiave-non-e-password:\n";
	foreach ( $errori as $e ) {
		echo ' - ' . $e . "\n";
	}
	exit( 1 );
}

echo "VERDE chiave-non-e-password: il campo della chiave non sembra un login\n";
