<?php
/**
 * Arbitro della scheda Translate > «Strings» (16/11/2026).
 *
 * La tendina «What» deve avere la voce «Strings»; l'elenco unisce le frasi
 * raccolte di tutte le lingue, mostra la traduzione gia' in memoria, pagina
 * 150 alla volta, e il salvataggio ignora i testi vuoti o uguali.
 *
 * PHP puro: le poche funzioni di WordPress sono scritte qui sotto.
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['__opzioni'] = array( 'WPLANG' => 'it_IT', 'mee_lang_lingue' => array( 'it', 'ko' ) );
$GLOBALS['__memoria'] = array();
$GLOBALS['__scritture'] = array();
$GLOBALS['__filtri'] = array();

if ( ! function_exists( 'get_option' ) ) {
	function get_option( $nome, $ripiego = false ) {
		return array_key_exists( $nome, $GLOBALS['__opzioni'] ) ? $GLOBALS['__opzioni'][ $nome ] : $ripiego;
	}
}
if ( ! function_exists( 'update_option' ) ) {
	function update_option( $nome, $valore ) {
		$GLOBALS['__opzioni'][ $nome ] = $valore;
		return true;
	}
}
if ( ! function_exists( 'get_transient' ) ) {
	/* Finto: dice che l'indice dei plugin e' gia' stato fatto, cosi' la prova non legge cataloghi. */
	function get_transient( $nome ) {
		return true;
	}
}
if ( ! function_exists( 'set_transient' ) ) {
	function set_transient( $nome, $valore, $durata = 0 ) {
		return true;
	}
}
if ( ! function_exists( 'get_locale' ) ) {
	function get_locale() {
		return 'it_IT';
	}
}
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $gancio, $valore ) {
		if ( ! empty( $GLOBALS['__filtri'][ $gancio ] ) ) {
			foreach ( $GLOBALS['__filtri'][ $gancio ] as $richiamo ) {
				$valore = call_user_func( $richiamo, $valore );
			}
		}
		return $valore;
	}
}
if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $gancio, $richiamo, $priorita = 10, $argomenti = 1 ) {
		unset( $priorita, $argomenti );
		$GLOBALS['__filtri'][ $gancio ][] = $richiamo;
		return true;
	}
}
if ( ! function_exists( 'add_action' ) ) {
	function add_action( $gancio, $richiamo, $priorita = 10, $argomenti = 1 ) {
		unset( $gancio, $richiamo, $priorita, $argomenti );
		return true;
	}
}
if ( ! function_exists( '__' ) ) {
	function __( $testo, $dominio = null ) {
		unset( $dominio );
		return $testo;
	}
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $testo ) {
		return trim( (string) $testo );
	}
}
/* La memoria finta, come la legge la scheda Negozio: frase|da|a => tradotto. */
if ( ! function_exists( 'mee_lang_memoria_cerca' ) ) {
	function mee_lang_memoria_cerca( $originale, $da, $a ) {
		$chiave = $originale . '|' . $da . '|' . $a;
		return isset( $GLOBALS['__memoria'][ $chiave ] ) ? array( 'tradotto' => $GLOBALS['__memoria'][ $chiave ] ) : false;
	}
}
if ( ! function_exists( 'mee_lang_memoria_salva_a_mano' ) ) {
	function mee_lang_memoria_salva_a_mano( $originale, $da, $a, $tradotto ) {
		$GLOBALS['__memoria'][ $originale . '|' . $da . '|' . $a ] = $tradotto;
		$GLOBALS['__scritture'][] = array( $originale, $da, $a, $tradotto );
		return true;
	}
}

require __DIR__ . '/../includes/lingue.php';
require __DIR__ . '/../includes/relazioni.php';
require __DIR__ . '/../includes/stringhe.php';
foreach ( array( 'parole', 'dominio', 'cartella', 'catalogo', 'punti', 'info', 'esito', 'attivi', 'indice', 'gruppi' ) as $mee_lang_pezzo ) {
	require __DIR__ . '/../includes/stringhe-lingua-' . $mee_lang_pezzo . '.php';
}
require __DIR__ . '/../includes/pannello.php';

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

echo "la tendina «What» della scheda Translate\n";
$tipi = mee_lang_tipi_tendina_traduci();
ok( isset( $tipi['strings'] ), 'la tendina ha la voce strings' );
ok( isset( $tipi['strings']['nome'] ) && 'Strings' === $tipi['strings']['nome'], 'e si chiama «Strings»' );
ok( isset( $tipi['page'] ) && isset( $tipi['post'] ), 'le voci Pages e Posts restano' );

echo "\nl'elenco delle frasi raccolte\n";
$GLOBALS['__opzioni']['mee_lang_stringhe_da_tradurre'] = array( 'ko' => array( 'Add to cart' => true ) );
$righe = mee_lang_translate_righe_stringhe( array( 'ko', 'it' ) );
ok( 1 === count( $righe ), 'una frase raccolta per il coreano torna come una riga' );
ok( isset( $righe[0]['frase'] ) && 'Add to cart' === $righe[0]['frase'], 'la riga porta la frase originale' );
ok( isset( $righe[0]['traduzioni'] ) && 1 === count( $righe[0]['traduzioni'] ), 'e nessun campo nella lingua della frase: ne resta uno solo (la lingua della frase non si traduce in se stessa)' );

echo "\nla traduzione gia' in memoria si vede\n";
mee_lang_memoria_salva_a_mano( 'Add to cart', 'it', 'ko', 'Aggiungi al carrello' );
$righe = mee_lang_translate_righe_stringhe( array( 'ko', 'it' ) );
ok( 'Aggiungi al carrello' === $righe[0]['traduzioni']['ko'], 'dopo il salvataggio la riga mostra la traduzione coreana' );
ok( ! isset( $righe[0]['traduzioni']['it'] ), 'e la lingua della frase non ha il campo (non si traduce in se stessa)' );

echo "\n150 per pagina, con l'offset\n";
$finte = array();
for ( $i = 1; $i <= 200; $i++ ) {
	$finte[ 'Phrase ' . $i ] = true;
}
$GLOBALS['__opzioni']['mee_lang_stringhe_da_tradurre'] = array( 'ko' => $finte );
ok( 150 === count( mee_lang_translate_righe_stringhe( array( 'ko' ), 0 ) ), 'la prima pagina ha 150 frasi' );
$seconda = mee_lang_translate_righe_stringhe( array( 'ko' ), 150 );
ok( 50 === count( $seconda ), 'la seconda pagina ha le altre 50' );
ok( 'Phrase 151' === $seconda[0]['frase'], 'e comincia dalla frase 151, senza saltarne nessuna' );

echo "\nuna frase gia' tradotta in tutte le lingue resta nell'elenco\n";
$GLOBALS['__opzioni']['mee_lang_stringhe_da_tradurre'] = array(
	'ko' => array( 'Search' => true ),
	'it' => array( 'Search' => true ),
);
$GLOBALS['__memoria']['Search|it|ko'] = 'Cerca';
$GLOBALS['__memoria']['Search|it|it'] = 'Cerca';
$righe = mee_lang_translate_righe_stringhe( array( 'ko', 'it' ) );
ok( 1 === count( $righe ), 'una frase gia' . "'" . ' tradotta non sparisce dall' . "'" . 'elenco' );

echo "\nil salvataggio ignora i testi vuoti e quelli uguali\n";
$GLOBALS['__opzioni']['mee_lang_stringhe_da_tradurre'] = array( 'ko' => array( 'Add to cart' => true ) );
$GLOBALS['__memoria'] = array( 'Add to cart|it|ko' => 'Aggiungi al carrello' );
$GLOBALS['__scritture'] = array();
$salvate = mee_lang_salva_stringhe(
	array(
		md5( 'Add to cart' ) => array(
			'ko' => '',
			'it' => 'Aggiungi al carrello',
		),
	),
	array( 'it', 'ko' ),
	'it'
);
ok( 0 === $salvate, 'un testo vuoto o uguale a quello in memoria non si salva' );
$salvate = mee_lang_salva_stringhe(
	array(
		md5( 'Add to cart' ) => array( 'ko' => 'Aggiungi al carrello!' ),
	),
	array( 'it', 'ko' ),
	'it'
);
ok( 1 === $salvate, 'un testo diverso si salva' );
ok( 1 === count( $GLOBALS['__scritture'] ) && 'Aggiungi al carrello!' === $GLOBALS['__scritture'][0][3], 'ed e' . "'" . ' quello scritto, sulla frase giusta' );

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
