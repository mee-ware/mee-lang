<?php
/**
 * Arbitro per la segmentazione di mee-lang (includes/segmenti.php).
 *
 * PHP puro, senza WordPress: `segmenti.php` non ha bisogno di niente (nessuna
 * query, nessuna option, nessuna chiamata di rete). E' voluto: il pezzo che
 * spezza il testo dei clienti deve poter essere provato da solo.
 *
 * La prova che comanda su tutte e' la n.1, il ROUND-TRIP: l'unione dei valori
 * dei segmenti deve dare ESATTAMENTE la stringa di partenza. Se quella si
 * rompe, il plugin distrugge le pagine dei clienti: non e' una prova come le
 * altre, e' la ragione per cui questo file esiste.
 *
 * Le altre prove coprono le cose che si perdono per strada: un commento del
 * block editor spezzato a meta' (la pagina si apre come testo piatto), un
 * `href` tradotto (il link muore), un segnaposto mangiato dal modello, un
 * paragrafo svuotato da una traduzione vuota.
 */

define( 'ABSPATH', __DIR__ . '/' );

require __DIR__ . '/../includes/segmenti.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

/**
 * Rimonta il contenuto SENZA traduzioni e verifica che sia identico
 * all'originale: e' il round-trip, e si usa su ogni contenuto di prova.
 */
function round_trip( $contenuto, $desc ) {
	global $ko;
	$uguale = mee_lang_rimonta( $contenuto, array() ) === $contenuto;
	if ( $uguale ) {
		echo "  ok   round-trip: $desc\n";
		return true;
	}
	echo "  NO   round-trip: $desc\n";
	$ko++;
	return false;
}

/**
 * La prova piu' stretta di tutte: i segmenti di `mee_lang_segmenta()`
 * concatenati devono dare la stringa di partenza, BYTE PER BYTE, senza passare
 * da `rimonta()`. Se questo file perde un a capo o uno spazio, la pagina di un
 * cliente cambia da sola.
 */
function concatena_segmenti( $contenuto ) {
	$fuori = '';
	foreach ( mee_lang_segmenta( $contenuto ) as $segmento ) {
		$fuori .= $segmento['valore'];
	}
	return $fuori;
}

/**
 * Il giro completo che fara' il plugin: si estrae quello che vale la pena
 * tradurre, si "traduce" ogni pezzo (qui con una funzione finta che cambia una
 * parola), si rimonta. Il contenuto deve ancora avere tutto il suo codice.
 */
function round_trip_tradotto( $contenuto, $desc ) {
	global $ko;
	$traduzioni = array();
	foreach ( mee_lang_segmenti_da_tradurre( $contenuto ) as $voce ) {
		$traduzioni[ $voce['indice'] ] = 'TRADOTTO ' . $voce['testo'];
	}
	$rimontato = mee_lang_rimonta( $contenuto, $traduzioni );

	/* Il codice deve essere rimasto identico: si tolgono i testi tradotti e si
	   guarda che tag, commenti e shortcode siano ancora tutti li'. */
	$codice_prima = '';
	foreach ( mee_lang_segmenta( $contenuto ) as $segmento ) {
		if ( 'codice' === $segmento['tipo'] ) { $codice_prima .= $segmento['valore']; }
	}
	$codice_dopo = '';
	foreach ( mee_lang_segmenta( $rimontato ) as $segmento ) {
		if ( 'codice' === $segmento['tipo'] ) { $codice_dopo .= $segmento['valore']; }
	}

	if ( $codice_prima === $codice_dopo ) {
		echo "  ok   giro tradotto: $desc (il codice e' rimasto identico)\n";
		return true;
	}
	echo "  NO   giro tradotto: $desc\n";
	$ko++;
	return false;
}

/* I tre contenuti di prova: uno semplice, uno con il block editor e
   un'immagine, uno con shortcode e link. Sono scritti come li scrive
   WordPress, non come farebbe comodo a noi. */
$semplice = "<p>Benvenuti al ristorante. Oggi il men&ugrave; e' di pesce.</p>\n<p>Chiedete al cameriere.</p>";

$blocchi = <<<'HTML'
<!-- wp:paragraph -->
<p>Il nostro menu di Natale vi aspetta.</p>
<!-- /wp:paragraph -->

<!-- wp:image {"id":12,"sizeSlug":"large"} -->
<figure class="wp-block-image size-large"><img src="https://ristorante.test/wp-content/uploads/natale.jpg" alt="Tavolo apparecchiato" class="wp-image-12"/><figcaption>Cena di Natale 2026</figcaption></figure>
<!-- /wp:image -->
HTML;

$shortcode = <<<'HTML'
<p>Prenota con <a href="https://ristorante.test/prenota" title="Prenota un tavolo">il nostro modulo</a> oppure chiama.</p>
[mee-cooking data="2026-10-08" prezzo="12,50"]
<p>Le classi sono al <strong>15%</strong> di sconto fino al 2026-10-08.</p>
[[testo-letterale]] e un <em>corsivo</em>.
HTML;

/* ---------------------------------------------------------------- *
 * 1. Round-trip: la prova che comanda                              *
 * ---------------------------------------------------------------- */
echo "round-trip\n";

round_trip( $semplice, 'paragrafo semplice' );
round_trip( $blocchi, 'pagina con block editor e immagine' );
round_trip( $shortcode, 'pagina con shortcode e link' );

/* La stessa cosa senza passare da rimonta(): i pezzi, messi in fila, sono la
   stringa di partenza. E' la prova che non si puo' barare. */
ok( concatena_segmenti( $semplice ) === $semplice, 'i segmenti in fila danno il paragrafo semplice, byte per byte' );
ok( concatena_segmenti( $blocchi ) === $blocchi, 'i segmenti in fila danno la pagina con block editor, byte per byte' );
ok( concatena_segmenti( $shortcode ) === $shortcode, 'i segmenti in fila danno la pagina con shortcode, byte per byte' );

/* I tre contenuti devono avere almeno un segmento di codice e uno di testo:
   se no la prova sopra sarebbe passata per un motivo sbagliato. */
$tipi = array();
foreach ( mee_lang_segmenta( $blocchi ) as $segmento ) { $tipi[ $segmento['tipo'] ] = true; }
ok( isset( $tipi['codice'], $tipi['testo'] ), 'il contenuto con block editor ha sia codice sia testo (prova vera, non vuota)' );

/* ---------------------------------------------------------------- *
 * 2. Un contenuto vuoto non esplode                                *
 * ---------------------------------------------------------------- */
echo "contenuto vuoto\n";

ok( mee_lang_segmenta( '' ) === array(), 'segmenta(\'\') torna array vuoto' );
round_trip( '', 'la stringa vuota torna vuota' );
ok( mee_lang_rimonta( '', array() ) === '', 'rimonta della stringa vuota' );
ok( mee_lang_segmenti_da_tradurre( '' ) === array(), 'da un contenuto vuoto non c\'e\' niente da tradurre' );

/* ---------------------------------------------------------------- *
 * 3. Solo codice: niente da tradurre                               *
 * ---------------------------------------------------------------- */
echo "solo codice\n";

$solo_codice = '<!-- wp:paragraph --><!-- /wp:paragraph -->[gallery ids="1,2"]';
$segmenti    = mee_lang_segmenta( $solo_codice );
$tutti_codice = true;
foreach ( $segmenti as $segmento ) { if ( 'codice' !== $segmento['tipo'] ) { $tutti_codice = false; } }
ok( $tutti_codice, 'un contenuto di solo codice non ha nemmeno un segmento di testo' );
ok( mee_lang_segmenti_da_tradurre( $solo_codice ) === array(), 'un contenuto di solo codice non ha niente da tradurre' );
round_trip( $solo_codice, 'solo codice' );

/* ---------------------------------------------------------------- *
 * 4. Numeri, prezzi, date, percentuali: non si traducono            *
 * ---------------------------------------------------------------- */
echo "numeri e prezzi\n";

$solo_numeri = '<p>123</p><p>€ 12,50</p><p>15%</p><p>2026-10-08</p><p>3,14</p>';
ok( mee_lang_segmenti_da_tradurre( $solo_numeri ) === array(), 'un contenuto di soli numeri, prezzi, date e percentuali non ha niente da tradurre' );
round_trip( $solo_numeri, 'numeri e prezzi' );

/* ---------------------------------------------------------------- *
 * 5. Protezione degli indirizzi e delle entita'                    *
 * ---------------------------------------------------------------- */
echo "protegge e ripristina\n";

$testo_con_link = 'Scrivici a info@x.it oppure apri href="https://x.it/prenota" e&nbsp;vai';
$protetto       = mee_lang_protegge( $testo_con_link );
ok( false === mb_strpos( $protetto['testo'], 'https://x.it', 0, 'UTF-8' ), 'IL TRADUTTORE NON DEVE VEDERE L\'INDIRIZZO: nel testo protetto non c\'e\' piu\'' );
ok( false === mb_strpos( $protetto['testo'], 'href=', 0, 'UTF-8' ), 'non si vede nemmeno il nome dell\'attributo (se resta `href=` il modello lo traduce)' );
ok( false === mb_strpos( $protetto['testo'], '&nbsp;', 0, 'UTF-8' ), 'l\'entita\' HTML non si vede' );
ok( mb_strpos( $protetto['testo'], '{{MEE', 0, 'UTF-8' ) !== false, 'al loro posto ci sono i segnaposto' );
ok( count( $protetto['posti'] ) === 2, 'i posti sono due (l\'attributo e l\'entita\'; avuti: ' . count( $protetto['posti'] ) . ')' );
ok( mee_lang_segnaposto_ok( $protetto['testo'], $protetto['posti'] ), 'i segnaposto ci sono tutti esattamente una volta' );
ok( mee_lang_ripristina( $protetto['testo'], $protetto['posti'] ) === $testo_con_link, 'ripristina rimette l\'indirizzo IDENTICO (carattere per carattere)' );

$testo_entita = 'L&#8217;estate &egrave; finita &amp; l&#039;autunno arriva';
$protetto_e   = mee_lang_protegge( $testo_entita );
ok( mee_lang_ripristina( $protetto_e['testo'], $protetto_e['posti'] ) === $testo_entita, 'le entita\' HTML tornano identiche (apostrofo tipografico compreso)' );

/* Il finto traduttore: ricopia il testo protetto e traduce solo le parole. */
$finto_traduttore = function ( $testo ) {
	return str_replace( array( 'Scrivici', 'apri', 'vai' ), array( 'Write us', 'open', 'go' ), $testo );
};

/* ---------------------------------------------------------------- *
 * 6. Il traduttore mangia un segnaposto: si tiene l'originale      *
 * ---------------------------------------------------------------- */
echo "segnaposto mangiato\n";

$tradotto_mangiato = str_replace( '{{MEE1}}', '', $finto_traduttore( $protetto['testo'] ) );
ok( false === mee_lang_segnaposto_ok( $tradotto_mangiato, $protetto['posti'] ), 'se un segnaposto sparisce, segnaposto_ok e\' false' );
ok( false === mb_strpos( mee_lang_ripristina( $tradotto_mangiato, $protetto['posti'] ), 'https://x.it', 0, 'UTF-8' ), 'ripristina NON inventa l\'indirizzo dove non c\'e\' il segnaposto' );

/* La strada giusta, quella che deve scrivere chi chiama: si guarda PRIMA, e
   se la risposta non e' buona si tiene l'originale. Il link non si rompe. */
$tradotto_buono = $finto_traduttore( $protetto['testo'] );
if ( mee_lang_segnaposto_ok( $tradotto_buono, $protetto['posti'] ) ) {
	$finale = mee_lang_ripristina( $tradotto_buono, $protetto['posti'] );
} else {
	$finale = $testo_con_link;
}
ok( mb_strpos( $finale, 'href="https://x.it/prenota"', 0, 'UTF-8' ) !== false, 'con la guardia giusta il link resta intero nella traduzione buona' );
ok( mb_strpos( $finale, 'Write us', 0, 'UTF-8' ) !== false, 'e la traduzione e\' stata applicata davvero (la prova non e\' vuota)' );

$finale_mangiato = $testo_con_link;
if ( mee_lang_segnaposto_ok( $tradotto_mangiato, $protetto['posti'] ) ) {
	$finale_mangiato = mee_lang_ripristina( $tradotto_mangiato, $protetto['posti'] );
}
ok( $finale_mangiato === $testo_con_link, 'IL LINK NON SI ROMPE: quando il segnaposto sparisce si tiene l\'originale' );

/* ---------------------------------------------------------------- *
 * 7. Segnaposto duplicato                                          *
 * ---------------------------------------------------------------- */
echo "segnaposto duplicato\n";

ok( false === mee_lang_segnaposto_ok( 'Ciao {{MEE1}} e ancora {{MEE1}}', $protetto['posti'] ), 'un segnaposto due volte e\' false' );
ok( false === mee_lang_segnaposto_ok( 'Ciao', $protetto['posti'] ), 'nessun segnaposto e\' false' );

/* ---------------------------------------------------------------- *
 * 8. Un indice sbagliato non cambia niente                         *
 * ---------------------------------------------------------------- */
echo "indici sbagliati\n";

ok( mee_lang_rimonta( $semplice, array( 99 => 'Testo che non esiste' ) ) === $semplice, 'un indice che non esiste si ignora senza cambiare niente' );
ok( mee_lang_rimonta( $semplice, array( -1 => 'x' ) ) === $semplice, 'un indice negativo si ignora' );
ok( mee_lang_rimonta( $semplice, array( 0 => '' ) ) === $semplice, 'una traduzione VUOTA non svuota il paragrafo: si tiene l\'originale' );
ok( mee_lang_rimonta( $semplice, array( 0 => '   ' ) ) === $semplice, 'una traduzione di soli spazi non svuota il paragrafo' );

/* ---------------------------------------------------------------- *
 * 9. Un indice giusto cambia SOLO quel segmento                    *
 * ---------------------------------------------------------------- */
echo "un indice giusto\n";

$contenuto_due = '<p>Primo paragrafo</p><p>Secondo paragrafo</p>';
$segmenti_due  = mee_lang_segmenta( $contenuto_due );
$indice_testo  = -1;
foreach ( $segmenti_due as $i => $segmento ) {
	if ( 'testo' === $segmento['tipo'] && 'Primo paragrafo' === $segmento['valore'] ) { $indice_testo = $i; }
}
ok( $indice_testo >= 0, 'il segmento "Primo paragrafo" si trova (indice ' . $indice_testo . ')' );
$rimontato = mee_lang_rimonta( $contenuto_due, array( $indice_testo => 'First paragraph' ) );
ok( mb_strpos( $rimontato, 'First paragraph', 0, 'UTF-8' ) !== false, 'la traduzione entra al suo posto' );
ok( mb_strpos( $rimontato, '<p>Secondo paragrafo</p>', 0, 'UTF-8' ) !== false, 'IL SECONDO PARAGRAFO NON SI TOCCA' );
ok( mb_substr_count( $rimontato, '<p>' ) === 2 && mb_substr_count( $rimontato, '</p>' ) === 2, 'i tag sono rimasti tutti e due' );

/* ---------------------------------------------------------------- *
 * 10. Multibyte: arabo, cinese, emoji, apostrofi tipografici        *
 * ---------------------------------------------------------------- */
echo "multibyte\n";

$multibyte = "<p>مرحبا بكم في المطعم</p><p>欢迎光临我们的餐厅 🍜</p><p>L&#8217;estate e' finita</p>";
round_trip( $multibyte, 'arabo, cinese, emoji e apostrofo tipografico' );
$da_tradurre_mb = mee_lang_segmenti_da_tradurre( $multibyte );
ok( count( $da_tradurre_mb ) === 3, 'arabo e cinese SONO testo da tradurre (trovati ' . count( $da_tradurre_mb ) . ' segmenti)' );
$indice_arabo = $da_tradurre_mb[0]['indice'];
$cinese       = mee_lang_rimonta( $multibyte, array( $indice_arabo => '欢迎' ) );
ok( mb_strpos( $cinese, '欢迎', 0, 'UTF-8' ) !== false && mb_strpos( $cinese, '🍜', 0, 'UTF-8' ) !== false, 'la traduzione multibyte entra e l\'emoji resta' );

/* ---------------------------------------------------------------- *
 * 11. Un `{{MEE1}}` dell'utente non e' un nostro segnaposto         *
 * ---------------------------------------------------------------- */
echo "segnaposto dell'utente\n";

$con_segnaposto = 'Il codice {{MEE1}} si usa cosi\' e href="https://x.it" pure';
$protetto_u     = mee_lang_protegge( $con_segnaposto );
$chiavi         = array_keys( $protetto_u['posti'] );
ok( mb_substr_count( $protetto_u['testo'], '{{MEE1}}' ) === 1, 'il `{{MEE1}}` dell\'utente resta quello che era, non viene scambiato per un nostro posto' );
ok( ! in_array( '{{MEE1}}', $chiavi, true ), 'il nostro segnaposto NON e\' `{{MEE1}}`: non collide con quello che c\'era gia\'' );
ok( isset( $protetto_u['posti']['{{MEE2}}'] ) && $protetto_u['posti']['{{MEE2}}'] === 'href="https://x.it"', 'il primo segnaposto nostro e\' `{{MEE2}}` (avuti: ' . implode( ',', $chiavi ) . ')' );
ok( mee_lang_ripristina( $protetto_u['testo'], $protetto_u['posti'] ) === $con_segnaposto, 'e il ripristino torna identico' );

/* Se il testo dell'utente NON ha segnaposto, il primo nostro deve tornare a
   essere `{{MEE1}}`: la numerazione non si porta dietro il conteggio. */
$protetto_n = mee_lang_protegge( 'Guarda href="https://x.it" e vai' );
ok( isset( $protetto_n['posti']['{{MEE1}}'] ), 'senza segnaposto dell\'utente si riparte da `{{MEE1}}`' );

/* ---------------------------------------------------------------- *
 * 12-13. Cosa si scarta e cosa no                                  *
 * ---------------------------------------------------------------- */
echo "cosa si scarta\n";

$scarti = '<p>a</p><p>À</p><p>ab</p><p>——</p><p>&nbsp;</p><p>&amp;</p><p>&#8217;</p><p>c</p>';
$tenuti = array();
foreach ( mee_lang_segmenti_da_tradurre( $scarti ) as $voce ) { $tenuti[] = $voce['testo']; }
ok( ! in_array( 'a', $tenuti, true ), 'un testo di un carattere si scarta' );
ok( in_array( 'À', $tenuti, true ), 'una lettera accentata da sola NON si scarta (e\' testo)' );
ok( in_array( 'ab', $tenuti, true ), 'un testo di due caratteri con lettere si tiene' );
ok( ! in_array( 'c', $tenuti, true ), 'una lettera semplice da sola si scarta lo stesso (sotto i due caratteri)' );
ok( ! in_array( '——', $tenuti, true ), 'due trattini lunghi non sono testo' );
ok( ! in_array( '&nbsp;', $tenuti, true ), 'un\'entita\' da sola non e\' testo' );
ok( ! in_array( '&amp;', $tenuti, true ), 'nemmeno `&amp;` da solo e\' testo (dentro non c\'e\' una parola)' );
ok( ! in_array( '&#8217;', $tenuti, true ), 'nemmeno un apostrofo tipografico da solo e\' testo' );
ok( count( $tenuti ) === 2, 'restano solo le due frasi vere (avute: ' . implode( ' | ', $tenuti ) . ')' );

/* ---------------------------------------------------------------- *
 * 14. Cinquanta paragrafi: il round-trip regge lo stesso           *
 * ---------------------------------------------------------------- */
echo "cinquanta paragrafi\n";

$lungo = '';
for ( $i = 1; $i <= 50; $i++ ) {
	$lungo .= "<p>Paragrafo numero $i con &nbsp; un'entita' e un <strong>grassetto</strong>.</p>\n";
}
round_trip( $lungo, '50 paragrafi' );
ok( concatena_segmenti( $lungo ) === $lungo, 'i 50 paragrafi tornano identici byte per byte' );

/* Ogni paragrafo ha DUE pezzi di testo (quello prima del <strong> e il
   grassetto), quindi 100 segmenti da tradurre. Il numero conta perche' dice
   che NESSUN pezzo di testo si e' perso per strada. */
$da_tradurre_lungo = mee_lang_segmenti_da_tradurre( $lungo );
ok( count( $da_tradurre_lungo ) === 100, 'i 50 paragrafi sono 100 pezzi di testo da tradurre (trovati ' . count( $da_tradurre_lungo ) . ')' );
ok( count( mee_lang_segmenta( $lungo ) ) === 400, 'i 50 paragrafi sono 400 segmenti in tutto: 8 per paragrafo (trovati ' . count( mee_lang_segmenta( $lungo ) ) . ')' );

$primo_testo = $da_tradurre_lungo[0]['testo'];
$uno_solo    = mee_lang_rimonta(
	$lungo,
	array(
		(int) $da_tradurre_lungo[0]['indice'] => 'Paragraph one',
		(int) $da_tradurre_lungo[1]['indice'] => 'bold',
	)
);
ok( mb_substr_count( $uno_solo, 'Paragraph one' ) === 1 && mb_substr_count( $uno_solo, 'bold' ) === 1, 'i due pezzi tradotti del primo paragrafo entrano al loro posto' );
ok( false === mb_strpos( $uno_solo, $primo_testo, 0, 'UTF-8' ), 'il testo italiano del primo paragrafo NON c\'e\' piu\' (e\' stato tradotto)' );
ok( mb_substr_count( $uno_solo, 'Paragrafo numero' ) === 49, 'gli altri 49 paragrafi restano in italiano (49 pezzi di testo su 100; trovati ' . mb_substr_count( $uno_solo, 'Paragrafo numero' ) . ')' );
ok( mb_substr_count( $uno_solo, '<strong>' ) === 50, 'tutti i 50 <strong> sono rimasti al loro posto' );
ok( mb_substr_count( $uno_solo, '&nbsp;' ) === 49, 'le 49 entita\' &nbsp; degli altri paragrafi sono rimaste al loro posto (trovate ' . mb_substr_count( $uno_solo, '&nbsp;' ) . ')' );

/* ---------------------------------------------------------------- *
 * 15. Casi che rompono i segmentatori scritti male                 *
 * ---------------------------------------------------------------- */
echo "casi difficili\n";

round_trip( '<img alt="cane > gatto" src="a.jpg">', 'un `>` dentro un attributo non spezza il tag' );
round_trip( '<div class="a<b">testo</div>', 'un `<` dentro un attributo non spezza il tag' );
round_trip( "<!-- wp:html -->\n<div style=\"color:red\">ciao</div>\n<!-- /wp:html -->", 'blocco html con stile' );
round_trip( "Testo con un <br> tag vuoto\ne un testo che non ha tag.", 'tag vuoto in mezzo al testo' );
round_trip( 'Solo testo, nessun tag.', 'solo testo' );
round_trip( '[embed]https://youtu.be/abc[/embed]', 'shortcode di WordPress' );

$con_apostrofo = "<p>L'osteria dell'amico</p>";
ok( count( mee_lang_segmenti_da_tradurre( $con_apostrofo ) ) === 1, 'un apostrofo non fa scartare la frase' );

/* Le funzioni non devono accumulare stato fra una chiamata e l'altra. */
$prima = mee_lang_protegge( $testo_con_link );
$dopo  = mee_lang_protegge( $testo_con_link );
ok( $prima === $dopo, 'due chiamate di seguito danno lo stesso risultato (nessuno stato che si porta dietro i segnaposto)' );

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
