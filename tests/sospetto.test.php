<?php
/**
 * Arbitro del SOSPETTO (includes/sospetto.php).
 *
 * Il pezzo che il titolare ha chiesto guardando la stanza: la copia tradotta
 * nasce col testo della lingua di partenza dentro, e chi traduce non se ne
 * accorge. Qui si guarda che il motore lo dica, blocco per blocco, e che stia
 * ZITTO quando non e' sicuro.
 *
 * PHP puro col WordPress finto scritto a mano, come selettore.test.php.
 */

define( 'ABSPATH', __DIR__ . '/' );

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

$GLOBALS['__filtri'] = array();

if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $tag, $valore ) {
		$args = func_get_args();
		if ( empty( $GLOBALS['__filtri'][ $tag ] ) ) { return $valore; }
		foreach ( $GLOBALS['__filtri'][ $tag ] as $cb ) {
			$valore = call_user_func_array( $cb, array_slice( $args, 1 ) );
		}
		return $valore;
	}
}
if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $tag, $cb, $p = 10, $a = 1 ) { $GLOBALS['__filtri'][ $tag ][] = $cb; return true; }
}
if ( ! function_exists( '__' ) ) { function __( $t, $d = null ) { return $t; } }
/* Stub di test: in WordPress c'e' wp_strip_all_tags; qui basta strip_tags per le frasi di prova. */
if ( ! function_exists( 'wp_strip_all_tags' ) ) { function wp_strip_all_tags( $t ) { return strip_tags( $t ); } }

require_once __DIR__ . '/../includes/sospetto.php';

/* Le frasi di prova, scritte a mano. */
$frase_it = 'Il gatto non e molto simpatico, ma questo libro e per te';
$frase_en = 'The cat is on the table and this book is for you';
$frase_de = 'Der Hund ist nicht gross und die Katze ist auch da';
$frase_nl = 'Het huis is niet groot en de tuin is ook mooi';
$frase_fr = 'Le chat est sur la table et il ne mange pas';
$frase_es = 'El perro no es muy grande pero esta en la casa y hay dos';
$frase_pt = 'Nao tenho uma casa muito grande mas o meu amigo tem dois';
$frase_ar = 'مرحبا بك في مطعمنا الجميل جدا';

/* ===================================================================== *
 * 1. LA TABELLA DELLE PAROLE                                            *
 * ===================================================================== */
echo "\n--- la tabella delle parole ---\n";

$tabella = mee_lang_sospetto_parole();
ok( is_array( $tabella ), 'la tabella e\' un array' );
ok( 7 === count( $tabella ), 'le lingue sono sette' );
foreach ( array( 'it', 'en', 'de', 'nl', 'fr', 'es', 'pt' ) as $codice ) {
	ok( isset( $tabella[ $codice ] ) && is_array( $tabella[ $codice ] ) && count( $tabella[ $codice ] ) >= 10, "la lingua $codice ha il suo elenco di parole" );
}
ok( in_array( 'che', $tabella['it'], true ), "l'italiano ha 'che'" );
ok( in_array( 'the', $tabella['en'], true ), "l'inglese ha 'the'" );
ok( in_array( 'nicht', $tabella['de'], true ), "il tedesco ha 'nicht'" );
ok( in_array( 'het', $tabella['nl'], true ), "l'olandese ha 'het'" );
ok( in_array( 'les', $tabella['fr'], true ), "il francese ha 'les'" );
ok( in_array( 'para', $tabella['es'], true ), "lo spagnolo ha 'para'" );
ok( in_array( 'uma', $tabella['pt'], true ), "il portoghese ha 'uma'" );

/* Tutte le parole sono minuscole e senza accenti: se una sfugge, il conteggio
   non la trova mai e nessuno se ne accorge. */
$sporca = '';
foreach ( $tabella as $codice => $elenco ) {
	foreach ( $elenco as $parola ) {
		if ( $parola !== strtolower( $parola ) || $parola !== mee_lang_sospetto_pulisci( $parola ) ) {
			$sporca = $codice . ':' . $parola;
		}
	}
}
ok( '' === $sporca, 'tutte le parole sono minuscole e senza accenti' );

/* ===================================================================== *
 * 2. LA LINGUA PROBABILE                                                *
 * ===================================================================== */
echo "\n--- la lingua probabile ---\n";

$esiti = array(
	'it' => $frase_it,
	'en' => $frase_en,
	'de' => $frase_de,
	'nl' => $frase_nl,
	'fr' => $frase_fr,
	'es' => $frase_es,
	'pt' => $frase_pt,
);
foreach ( $esiti as $attesa => $frase ) {
	$r = mee_lang_sospetto_lingua_probabile( $frase );
	ok( $r['lingua'] === $attesa, "la frase in $attesa e' riconosciuta come $attesa" );
	ok( true === $r['sicura'], "la frase in $attesa da' un verdetto sicuro" );
}

$r = mee_lang_sospetto_lingua_probabile( $frase_it );
ok( 7 === count( $r['punti'] ), 'i punteggi ci sono per tutte e sette le lingue' );
ok( $r['punti']['it'] > $r['punti']['en'], "l'italiano stacca l'inglese" );

/* Testo corto: tre parole. Il motore tace. */
$r = mee_lang_sospetto_lingua_probabile( 'il gatto nero' );
ok( false === $r['sicura'], 'tre parole non bastano: sicura false' );
ok( '' === $r['lingua'], 'testo corto: lingua vuota, non un verdetto a caso' );

/* Tre parole di UNA lingua sola (l'inglese): anche senza pareggio il motore
   deve tacere. E' la prova che la soglia delle 6 parole conta davvero. */
$r = mee_lang_sospetto_lingua_probabile( 'the cat is' );
ok( false === $r['sicura'], 'tre parole di una lingua sola: la soglia tiene, sicura false' );
ok( '' === $r['lingua'], 'tre parole di una lingua sola: lingua vuota' );

/* Pareggio: quattro indizi inglesi e quattro tedeschi. */
$r = mee_lang_sospetto_lingua_probabile( 'the and of to der die das und' );
ok( false === $r['sicura'], 'un pareggio non e\' mai sicuro: sicura false' );
ok( '' === $r['lingua'], 'pareggio: lingua vuota' );

/* Una lingua che non conosciamo (arabo): nessun punteggio, nessuna accusa. */
$r = mee_lang_sospetto_lingua_probabile( $frase_ar );
ok( false === $r['sicura'], 'un testo arabo non e\' sicuro per le nostre sette lingue' );
ok( '' === $r['lingua'], 'testo arabo: lingua vuota' );
ok( 0 === array_sum( $r['punti'] ), 'testo arabo: nessuna parola contata' );

/* Gli accenti tolti bene: con l'accento e senza danno lo stesso risultato. */
$con_accenti   = 'perché non è più così, perché non è più così';
$senza_accenti = 'perche non e piu cosi, perche non e piu cosi';
$r1 = mee_lang_sospetto_lingua_probabile( $con_accenti );
$r2 = mee_lang_sospetto_lingua_probabile( $senza_accenti );
ok( $r1['lingua'] === 'it' && $r1['sicura'] === true, "un testo con gli accenti e' riconosciuto italiano" );
ok( $r1['punti'] === $r2['punti'], "'perché' conta come 'perche' e 'più' come 'piu'" );

/* Maiuscole e punteggiatura non danno fastidio. */
$r = mee_lang_sospetto_lingua_probabile( 'IL GATTO NON E MOLTO SIMPATICO, MA QUESTO LIBRO E PER TE!' );
ok( $r['lingua'] === 'it' && $r['sicura'] === true, 'le maiuscole non confondono il motore' );

/* Testo vuoto o di soli spazi: nessun errore, nessuna accusa. */
foreach ( array( '', '   ', "\n\t " ) as $vuoto ) {
	$r = mee_lang_sospetto_lingua_probabile( $vuoto );
	ok( is_array( $r ) && false === $r['sicura'] && '' === $r['lingua'], 'testo vuoto o di soli spazi: nessun errore e nessuna accusa' );
}

/* ===================================================================== *
 * 3. IL CONFRONTO: E' ANCORA L'ORIGINALE?                                *
 * ===================================================================== */
echo "\n--- e' ancora l'originale? ---\n";

ok( true === mee_lang_sospetto_uguale( 'Ciao   mondo', "Ciao\nmondo" ), 'spazi doppi e a capo diversi: e\' lo stesso testo' );
ok( true === mee_lang_sospetto_uguale( 'Ciao mondo', '<p>Ciao <strong>mondo</strong></p>' ), 'i tag HTML in mezzo non contano: e\' lo stesso testo' );
ok( true === mee_lang_sospetto_uguale( 'CIAO MONDO', 'ciao mondo' ), 'le maiuscole non contano: e\' lo stesso testo' );
ok( false === mee_lang_sospetto_uguale( 'Ciao mondo', '<p>Ciao&nbsp;mondo</p>' ), 'onesta\': lo spazio &nbsp; non e\' uno spazio normale, il motore non lo promette' );
ok( false === mee_lang_sospetto_uguale( 'Ciao mondo', 'Ciao mondo nuovo' ), 'testi diversi: false' );
ok( false === mee_lang_sospetto_uguale( '', 'Ciao mondo' ), 'campo vuoto: false, non e\' "ancora l\'originale"' );
ok( false === mee_lang_sospetto_uguale( '   ', 'Ciao mondo' ), 'campo di soli spazi: false' );

/* ===================================================================== *
 * 4. IL VERDETTO PER UN BLOCCO                                          *
 * ===================================================================== */
echo "\n--- il verdetto per un blocco ---\n";

$r = mee_lang_sospetto_esito( '', 'Ciao mondo', 'it', 'de' );
ok( 'vuoto' === $r['stato'], "campo vuoto: stato 'vuoto'" );
ok( '' === $r['messaggio'], 'campo vuoto: nessun messaggio (non e\' un difetto)' );

$r = mee_lang_sospetto_esito( '   ', 'Ciao mondo', 'it', 'de' );
ok( 'vuoto' === $r['stato'], "campo di soli spazi: stato 'vuoto'" );

$r = mee_lang_sospetto_esito( 'Ciao mondo', '<p>Ciao   mondo</p>', 'it', 'de' );
ok( 'uguale' === $r['stato'], "testo identico all'originale: stato 'uguale'" );
ok( '' !== $r['messaggio'] && false !== strpos( $r['messaggio'], 'uguale' ), "il messaggio dice che e' ancora uguale all'originale" );

$r = mee_lang_sospetto_esito( $frase_it, 'Testo originale diverso', 'it', 'de' );
ok( 'altra_lingua' === $r['stato'], "italiano in un campo tedesco: stato 'altra_lingua'" );
ok( 'it' === $r['lingua'], "il verdetto dice quale lingua sembra: it" );
ok( false !== strpos( $r['messaggio'], 'italiano' ), "il messaggio dice 'italiano'" );

$r = mee_lang_sospetto_esito( $frase_de, 'Testo originale diverso', 'it', 'de' );
ok( 'ok' === $r['stato'], "tedesco in un campo tedesco: 'ok', nessun avviso" );
ok( '' === $r['messaggio'], "'ok': nessun messaggio" );

$r = mee_lang_sospetto_esito( $frase_ar, 'Testo originale diverso', 'it', 'de' );
ok( 'ok' === $r['stato'], "un testo arabo (fuori dalle sette lingue): 'ok', non accusa nessuno" );

$r = mee_lang_sospetto_esito( $frase_en, 'Testo originale diverso', 'it', 'de' );
ok( 'ok' === $r['stato'], "inglese in un campo tedesco: 'ok' (non e' la lingua di partenza, il motore non accusa)" );

/* Il traduttore puo' avere ragione lui: un avviso non blocca mai. Lo stato
   'altra_lingua' e' un consiglio, e il testo tradotto resta quello scritto. */
$r = mee_lang_sospetto_esito( $frase_it, 'Testo originale diverso', 'it', 'de' );
ok( 'altra_lingua' === $r['stato'], 'il verdetto e\' solo un avviso: nessun blocco, il testo resta' );

/* ===================================================================== *
 * 5. IL FILTRO DELLE PAROLE CAMBIA L'ESITO                              *
 * ===================================================================== */
echo "\n--- il filtro delle parole ---\n";

$GLOBALS['__filtri']['mee_lang_sospetto_parole_filtro'] = array(
	function ( $parole ) { $parole['it'] = array(); return $parole; },
);
ok( array() === mee_lang_sospetto_parole()['it'], 'il filtro cambia davvero la tabella' );
$r = mee_lang_sospetto_esito( $frase_it, 'Testo originale diverso', 'it', 'de' );
ok( 'ok' === $r['stato'], 'senza le parole italiane il motore non accusa piu\'' );
$GLOBALS['__filtri']['mee_lang_sospetto_parole_filtro'] = array(
	function ( $parole ) { $parole['it'][] = 'gatto'; return $parole; },
);
$r = mee_lang_sospetto_lingua_probabile( 'gatto gatto gatto gatto gatto gatto' );
ok( 'it' === $r['lingua'] && true === $r['sicura'], 'una parola aggiunta dal filtro viene contata' );
$GLOBALS['__filtri']['mee_lang_sospetto_parole_filtro'] = array();

/* ===================================================================== *
 * 6. IL CONTRATTO (che non si accorci)                                  *
 * ===================================================================== */
echo "\n--- il contratto ---\n";

$sorgente = (string) file_get_contents( __DIR__ . '/../includes/sospetto.php' );
ok( false !== strpos( $sorgente, "if ( ! defined( 'ABSPATH' ) )" ), 'il file esce subito se non e\' WordPress' );
ok( false !== strpos( $sorgente, 'function_exists' ), 'ogni funzione ha la sua guardia' );
ok( false === strpos( $sorgente, 'eval(' ), 'niente eval' );
ok( false === strpos( $sorgente, 'suppress_filters' ), 'niente suppress_filters' );
ok( false === strpos( $sorgente, 'file_get_contents( \'http' ), 'nessuna chiamata di rete a mano' );
ok( false === strpos( $sorgente, 'curl_' ), 'niente curl' );
ok( false === strpos( $sorgente, 'DOMDocument' ), 'niente DOMDocument' );
ok( false === strpos( $sorgente, 'class ' ), 'niente classi' );

/* Il motore non legge opzioni e non scrive niente: e' puro calcolo. */
ok( false === strpos( $sorgente, 'get_option' ), 'il motore non legge opzioni' );
ok( false === strpos( $sorgente, 'update_option' ) && false === strpos( $sorgente, 'wp_insert' ), 'il motore non scrive niente' );

foreach ( array( 'mee_lang_sospetto_parole', 'mee_lang_sospetto_lingua_probabile', 'mee_lang_sospetto_uguale', 'mee_lang_sospetto_esito' ) as $nome ) {
	ok( function_exists( $nome ), "la funzione $nome esiste" );
}

echo "\n";
if ( 0 === $ko ) {
	echo "TUTTO VERDE\n";
	exit( 0 );
}
echo $ko . " prove ROSSE\n";
exit( 1 );
