<?php
define( 'ABSPATH', '/tmp/' );
$GLOBALS['__opzioni'] = array();
function get_option( $n, $d = false ) {
	return isset( $GLOBALS['__opzioni'][ $n ] ) ? $GLOBALS['__opzioni'][ $n ] : $d;
}
foreach ( array( 'parole', 'dominio', 'cartella', 'catalogo', 'punti', 'info', 'esito', 'attivi', 'indice', 'gruppi' ) as $p ) {
	require __DIR__ . '/../includes/stringhe-lingua-' . $p . '.php';
}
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
$att = array( 'en', 'it', 'nl' );
echo "la lingua di una frase\n";
$r = mee_lang_stringa_lingua_info( 'domenica', $att, 'en' );
ok( 'it' === $r['lingua'] && 'stimata' === $r['fonte'], 'domenica e italiano, stimata' );
$r = mee_lang_stringa_lingua_info( 'Add to cart', $att, 'en' );
ok( 'en' === $r['lingua'], 'Add to cart e inglese' );
$r = mee_lang_stringa_lingua_info( 'Qwxz', $att, 'it' );
ok( 'it' === $r['lingua'] && 'predefinita' === $r['fonte'], 'frase sconosciuta: lingua del sito, predefinita' );
$GLOBALS['__opzioni']['mee_lang_stringhe_lingua'] = array( md5( 'domenica' ) => 'nl' );
$r = mee_lang_stringa_lingua_info( 'domenica', $att, 'en' );
ok( 'nl' === $r['lingua'] && 'utente' === $r['fonte'], 'la scelta dell utente vince su tutto' );
echo "\nil dominio\n";
ok( '' === mee_lang_stringa_dominio( 'domenica' ), 'senza dominio salvato torna vuoto' );
$GLOBALS['__opzioni']['mee_lang_stringhe_dominio'] = array( 'domenica' => 'mee-table' );
ok( 'mee-table' === mee_lang_stringa_dominio( 'domenica' ), 'con dominio salvato lo torna' );
mee_lang_stringa_dominio_visto( 'Close', 'tema-a' );
mee_lang_stringa_dominio_visto( 'Close', 'altro' );
$v = mee_lang_stringa_dominio_visto();
ok( isset( $v['Close'] ) && 'tema-a' === $v['Close'], 'il dominio visto si ricorda e tiene il primo' );
ok( '' === mee_lang_stringa_dal_plugin( 'domenica', 'it' ), 'nessun catalogo trovato: nessuna traduzione dal plugin' );
echo "\nabbreviazioni e frasi corte italiane (lingue attive en, it, nl, sito en)\n";
foreach ( array( 'Dom', 'Lun', 'Mar', 'Mer', 'Gio', 'Ven', 'Sab', 'Aggiungi pagina', 'Modifica pagina', 'Nuovo articolo', 'Nuova pagina' ) as $mee_frase ) {
	unset( $GLOBALS['__opzioni']['mee_lang_stringhe_lingua'] );
	$r = mee_lang_stringa_lingua_info( $mee_frase, $att, 'en' );
	ok( 'it' === $r['lingua'], $mee_frase . ' e italiano (dice ' . $r['lingua'] . ')' );
}
$r = mee_lang_stringa_lingua_info( 'Add page', $att, 'it' );
ok( 'en' === $r['lingua'], 'Add page e inglese anche se il sito e italiano (dice ' . $r['lingua'] . ')' );
unset( $GLOBALS['__opzioni']['mee_lang_stringhe_lingua'] );
$r = mee_lang_stringa_lingua_info( 'No categories', $att, 'en' );
ok( 'en' === $r['lingua'], 'No categories e inglese (dice ' . $r['lingua'] . ')' );
$r = mee_lang_stringa_lingua_info( 'Nessuna categoria', $att, 'en' );
ok( 'it' === $r['lingua'], 'Nessuna categoria e italiano (dice ' . $r['lingua'] . ')' );
echo $ko ? "\n$ko prove ROSSE\n" : "\nTUTTO VERDE\n";
exit( $ko ? 1 : 0 );
