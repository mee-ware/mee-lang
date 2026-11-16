<?php
/**
 * Arbitro: un indirizzo da solo NON e' un pezzo da tradurre (includes/segmenti.php).
 *
 * Ordine del titolare, 16/11/2026: «i link che cazzo traduciamo? ... un bug pesante».
 * Un pezzo che, tolti spazi e a capo, e' soltanto un URL `https?://...` non ha finestra,
 * non entra nei conteggi, e il contenuto salvato resta identico byte per byte. Vale anche
 * per le forme con `&amp;` e `&#038;` che WordPress scrive dentro il contenuto. Un URL
 * dentro una frase invece resta un pezzo da tradurre.
 *
 * PHP puro, senza WordPress: `segmenti.php` non ha bisogno di niente.
 */

define( 'ABSPATH', __DIR__ . '/' );

require __DIR__ . '/../includes/segmenti.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

$semplice = 'https://x.y/z?a=1&b=2';

/* ---------------------------------------------------------------- *
 * 1. Le forme di un indirizzo da solo: nessuna e' un pezzo         *
 * ---------------------------------------------------------------- */
echo "indirizzo da solo\n";

$forme = array(
	'semplice'               => $semplice,
	'con &amp;'              => 'https://x.y/z?a=1&amp;b=2',
	'con &#038;'             => 'https://x.y/z?a=1&#038;b=2',
	'con spazi e a capo'     => "  \n\t" . $semplice . "\n  ",
	'con HTTPS maiuscolo'    => 'HTTPS://X.Y/Z?A=1&B=2',
);

foreach ( $forme as $nome => $valore ) {
	ok( false === mee_lang_vale_la_pena( $valore ), 'vale_la_pena dice no: ' . $nome );
	ok( array() === mee_lang_segmenti_da_tradurre( '<p>' . $valore . '</p>' ), 'nessun pezzo da tradurre: ' . $nome );
}

/* ---------------------------------------------------------------- *
 * 2. Un URL dentro una frase resta un pezzo                       *
 * ---------------------------------------------------------------- */
echo "indirizzo dentro una frase\n";

$frase = 'Guarda ' . $semplice . ' adesso';
$pezzi = mee_lang_segmenti_da_tradurre( $frase );
ok( 1 === count( $pezzi ), 'la frase con un URL dentro resta UN pezzo (trovati ' . count( $pezzi ) . ')' );
ok( isset( $pezzi[0] ) && $frase === $pezzi[0]['testo'], 'il pezzo e\' la frase intera, URL compreso' );

$in_fondo = 'Apri qui: ' . $semplice;
ok( 1 === count( mee_lang_segmenti_da_tradurre( $in_fondo ) ), 'anche un URL in fondo alla frase non fa scartare il pezzo' );

/* ---------------------------------------------------------------- *
 * 3. Il contenuto ricomposto e' identico byte per byte            *
 * ---------------------------------------------------------------- */
echo "ricomposizione\n";

foreach ( $forme as $nome => $valore ) {
	$contenuto = '<p>Prima frase</p>' . "\n\n[embed]" . $valore . "[/embed]\n\n" . '<p>Dopo la riga</p>';
	ok( mee_lang_rimonta( $contenuto, array() ) === $contenuto, 'round-trip senza traduzioni: ' . $nome );

	$pezzi = mee_lang_segmenti_da_tradurre( $contenuto );
	ok( 2 === count( $pezzi ), 'restano solo le due frasi, non l\'indirizzo: ' . $nome . ' (trovati ' . count( $pezzi ) . ')' );

	$traduzioni = array();
	foreach ( $pezzi as $pezzo ) {
		$traduzioni[ (int) $pezzo['indice'] ] = 'TRADOTTO';
	}
	$rimontato = mee_lang_rimonta( $contenuto, $traduzioni );
	$atteso    = str_replace( array( 'Prima frase', 'Dopo la riga' ), array( 'TRADOTTO', 'TRADOTTO' ), $contenuto );
	ok( $rimontato === $atteso, 'traducendo le frasi l\'indirizzo resta identico byte per byte: ' . $nome );
	ok( false !== strpos( $rimontato, '[embed]' . $valore . '[/embed]' ), 'la riga [embed] e\' ancora quella di prima: ' . $nome );
}

/* ---------------------------------------------------------------- *
 * 4. Un indirizzo cambiato apre la riga, uno uguale la lascia chiusa *
 * ---------------------------------------------------------------- */
echo "indirizzo cambiato\n";

ok( false === mee_lang_url_cambiato( 'https://x.y/z?a=1&amp;b=2', 'https://x.y/z?a=1&b=2' ), '&amp; e & sono lo stesso indirizzo: la riga resta chiusa' );
ok( false === mee_lang_url_cambiato( 'https://x.y/z?a=1&#038;b=2', 'https://x.y/z?a=1&b=2' ), '&#038; e & sono lo stesso indirizzo: la riga resta chiusa' );
ok( false === mee_lang_url_cambiato( '  https://x.y/z  ', 'https://x.y/z' ), 'gli spazi ai lati non contano' );
ok( false === mee_lang_url_cambiato( '', '' ), 'due indirizzi vuoti sono uguali' );
ok( true === mee_lang_url_cambiato( 'https://x.y/vecchio', 'https://x.y/nuovo' ), 'due indirizzi diversi aprono la riga' );
ok( true === mee_lang_url_cambiato( '', 'https://x.y/nuovo' ), 'un originale vuoto e una copia piena aprono la riga' );

/* ---------------------------------------------------------------- *
 * 5. Gli indirizzi si ritrovano e si rimettono senza toccare il resto *
 * ---------------------------------------------------------------- */
echo "indirizzi nel contenuto\n";

$contenuto = "<p>Prima frase</p>\n\n[embed]https://www.youtube.com/watch?v=abc&amp;t=10[/embed]\n\n<a href=\"https://example.com/a?x=1&#038;y=2\">Link</a>\n\n<p>https://example.com/solo?x=1&amp;y=2</p>";
$trovati   = mee_lang_url_nel_contenuto_trova( $contenuto );
ok( 3 === count( $trovati ), 'tre indirizzi trovati (trovati ' . count( $trovati ) . ')' );
ok( isset( $trovati[0] ) && 'https://www.youtube.com/watch?v=abc&amp;t=10' === $trovati[0]['url'], 'il primo indirizzo e\' quello dentro [embed], con &amp; intatta' );
ok( isset( $trovati[1] ) && 'https://example.com/a?x=1&#038;y=2' === $trovati[1]['url'], 'il secondo indirizzo e\' quello dentro href' );
ok( isset( $trovati[2] ) && 'https://example.com/solo?x=1&amp;y=2' === $trovati[2]['url'], 'anche un indirizzo da solo in un paragrafo si trova' );

$nuovo    = 'https://example.com/video?x=1&y=2';
$cambiato = mee_lang_url_rimonta( $contenuto, array( 0 => $nuovo, 2 => $nuovo ) );
ok( false !== strpos( $cambiato, '[embed]' . $nuovo . '[/embed]' ), 'il nuovo indirizzo entra dentro [embed] con & intatta' );
ok( false !== strpos( $cambiato, '<p>' . $nuovo . '</p>' ), 'il nuovo indirizzo sostituisce quello da solo nel paragrafo' );
ok( false === strpos( $cambiato, '&amp;amp;' ), 'il salvataggio non crea &amp;amp;' );
ok( false !== strpos( $cambiato, 'https://example.com/a?x=1&#038;y=2' ), 'l\'indirizzo che non si tocca resta identico byte per byte' );
ok( false !== strpos( $cambiato, '<p>Prima frase</p>' ), 'il testo intorno resta identico' );

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
