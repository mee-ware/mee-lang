<?php
/**
 * Arbitro del motore di traduzione di mee-lang (includes/traduttore.php).
 *
 * PHP puro, con un WordPress finto scritto a mano: `wp_remote_post` non esce
 * mai dal computer, prende le risposte da un elenco che decide la prova. Il
 * contatore delle chiamate e' la prova piu' importante di tutto il file: la
 * promessa fatta al cliente e' che **una frase gia' tradotta non si paga due
 * volte**, e si vede solo contando quante volte si e' chiamato il fornitore.
 *
 * Le prime due prove (n.4 e n.5) sono per questo le piu' dure: un motore che
 * chiama l'API anche quando la traduzione c'e' gia' e' un motore che brucia i
 * soldi del cliente. La prova n.16 e' l'altra faccia: se i moduli di A non ci
 * sono ancora, il motore **non parte** e torna un errore chiaro, invece di
 * morire con una pagina bianca sul sito.
 *
 * Ordine delle prove (come chiede il compito):
 *  1. i sette fornitori            9. il segnaposto perso e il ritentativo
 *  2. il fornitore inventato      10. gli errori di rete, senza la chiave
 *  3. il fornitore pronto         11. DeepL (api-free, target maiuscolo)
 *  4. la memoria: zero chiamate   12. Google (chiave nell'URL)
 *  5. la traduzione a mano vince  13. Ollama (nessuna autorizzazione)
 *  6. la risposta di Groq         14. il glossario
 *  7. il prompt                   15. la prova di connessione
 *  8. la pulizia della risposta   16. il ripiego (i moduli di A mancano)
 */

define( 'ABSPATH', __DIR__ . '/' );

/**
 * IL MODO "RIPIEGO": il file si lancia due volte.
 *
 *  - `php tests/traduttore.test.php` — tutte le prove, con i doppi di
 *    `segmenti.php` e `memoria.php` dichiarati qui sotto;
 *  - `php tests/traduttore.test.php --ripiego` — i doppi NON si dichiarano, cosi'
 *    il traduttore si trova davvero senza i moduli di A e si vede se parte
 *    dritto verso un errore fatale o torna un errore chiaro.
 *
 * E' l'unico modo onesto di provare il ripiego: `function_exists()` dice la
 * verita' solo se la funzione non e' mai stata dichiarata.
 */
$GLOBALS['__ripiego'] = in_array( '--ripiego', (array) ( $argv ?? array() ), true )
	|| '1' === (string) getenv( 'MEE_LANG_TEST_RIPIEGO' );

/* -------------------------------------------------------------------------
 * WordPress finto (solo quello che serve al traduttore)
 * ---------------------------------------------------------------------- */

$GLOBALS['__opzioni']        = array();
$GLOBALS['__chiamate_rete']  = array(); /* una voce per ogni wp_remote_post */
$GLOBALS['__risposte_rete']  = array(); /* la coda delle risposte finte */
$GLOBALS['__filtri']         = array();
$GLOBALS['__azioni']         = array();
$GLOBALS['__memoria_di_prova'] = array(); /* 'impronta' => array( tradotto, a_mano ) */
$GLOBALS['__segmenti_guasti']  = false;   /* true = i moduli di A non ci sono */
$_POST = array();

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
if ( ! function_exists( 'add_option' ) ) {
	function add_option( $nome, $valore ) {
		if ( array_key_exists( $nome, $GLOBALS['__opzioni'] ) ) {
			return false;
		}
		$GLOBALS['__opzioni'][ $nome ] = $valore;
		return true;
	}
}
if ( ! function_exists( '__' ) ) {
	function __( $testo, $dominio = null ) { return $testo; }
}
if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $testo ) { return htmlspecialchars( (string) $testo, ENT_QUOTES, 'UTF-8' ); }
}
if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $testo ) { return htmlspecialchars( (string) $testo, ENT_QUOTES, 'UTF-8' ); }
}
if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( $indirizzo ) { return (string) $indirizzo; }
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $testo ) { return trim( preg_replace( '/[\r\n\t]+/', ' ', (string) $testo ) ); }
}
if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $chiave ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $chiave ) ); }
}
if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $valore ) { return is_string( $valore ) ? stripslashes( $valore ) : $valore; }
}
if ( ! function_exists( 'home_url' ) ) {
	function home_url( $percorso = '' ) { return 'https://ristorante.test' . (string) $percorso; }
}
if ( ! function_exists( 'add_query_arg' ) ) {
	function add_query_arg( $argomenti, $url = '', $forse_url = null ) {
		/* Le due forme di WordPress: una chiave e un valore, oppure un array. */
		if ( ! is_array( $argomenti ) ) {
			$coppia    = array( (string) $argomenti => $url );
			$url       = ( null !== $forse_url ) ? $forse_url : '';
			$argomenti = $coppia;
		}
		if ( ! is_string( $url ) ) {
			$url = '';
		}
		return (string) $url . ( false === strpos( (string) $url, '?' ) ? '?' : '&' ) . http_build_query( $argomenti );
	}
}
if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $dati ) { return json_encode( $dati ); }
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
if ( ! function_exists( 'add_action' ) ) {
	function add_action( $gancio, $richiamo, $priorita = 10, $argomenti = 1 ) {
		$GLOBALS['__azioni'][ $gancio ][] = $richiamo;
		return true;
	}
}
if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $gancio, $richiamo, $priorita = 10, $argomenti = 1 ) {
		$GLOBALS['__filtri'][ $gancio ][] = $richiamo;
		return true;
	}
}

/* L'errore di WordPress: la stessa faccia, con dentro codice e messaggio. */
if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		public $codici = array();
		public $messaggi = array();

		public function __construct( $codice = '', $messaggio = '' ) {
			if ( '' !== $codice ) {
				$this->codici[]   = (string) $codice;
				$this->messaggi[] = (string) $messaggio;
			}
		}
		public function get_error_code() {
			return isset( $this->codici[0] ) ? $this->codici[0] : '';
		}
		public function get_error_message() {
			return isset( $this->messaggi[0] ) ? $this->messaggi[0] : '';
		}
	}
}
if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $cosa ) { return $cosa instanceof WP_Error; }
}

/* wp_remote_post FINTO: prende la risposta da un elenco e conta le chiamate. */
if ( ! function_exists( 'wp_remote_post' ) ) {
	function wp_remote_post( $indirizzo, $argomenti = array() ) {
		$GLOBALS['__chiamate_rete'][] = array(
			'indirizzo'    => (string) $indirizzo,
			'argomenti'    => (array) $argomenti,
			'intestazioni' => isset( $argomenti['headers'] ) ? (array) $argomenti['headers'] : array(),
			'corpo'        => isset( $argomenti['body'] ) ? $argomenti['body'] : '',
		);

		if ( empty( $GLOBALS['__risposte_rete'] ) ) {
			return new WP_Error( 'http_request_failed', 'nessuna risposta finta preparata' );
		}

		$prossima = array_shift( $GLOBALS['__risposte_rete'] );
		if ( is_wp_error( $prossima ) ) {
			return $prossima;
		}

		return $prossima;
	}
}
if ( ! function_exists( 'wp_remote_retrieve_response_code' ) ) {
	function wp_remote_retrieve_response_code( $risposta ) {
		return isset( $risposta['response']['code'] ) ? (int) $risposta['response']['code'] : 0;
	}
}
if ( ! function_exists( 'wp_remote_retrieve_body' ) ) {
	function wp_remote_retrieve_body( $risposta ) {
		return isset( $risposta['body'] ) ? (string) $risposta['body'] : '';
	}
}

/* Il minimo di lingue.php: al traduttore serve il nome inglese per il prompt. */
if ( ! function_exists( 'mee_lang_lingue_disponibili' ) ) {
	function mee_lang_lingue_disponibili() {
		return array( 'it' => 'Italian', 'de' => 'German', 'en' => 'English', 'fr' => 'French' );
	}
}
if ( ! function_exists( 'mee_lang_lingua_del_sito' ) ) {
	function mee_lang_lingua_del_sito() { return 'it'; }
}

/* -------------------------------------------------------------------------
 * I DOPPI delle funzioni di A (segmenti.php e memoria.php).
 *
 * Non si caricano i file veri: la prova deve poter decidere cosa risponde la
 * memoria e cosa fa `mee_lang_protegge()`. Il doppio della memoria risponde in
 * base alla lingua di arrivo, cosi' la stessa frase in due lingue e' due
 * traduzioni diverse, come nella memoria vera.
 *
 * `$GLOBALS['__memoria_di_prova']` = array( 'de' => array( 'Ciao' => array( 'tradotto' => 'Hallo', 'a_mano' => false ) ) ).
 *
 * IN MODO RIPIEGO (`--ripiego`) questo blocco NON si dichiara: e' l'unico modo
 * onesto di far vedere che il traduttore, senza i moduli di A, torna un errore
 * chiaro invece di morire.
 * ---------------------------------------------------------------------- */

if ( ! $GLOBALS['__ripiego'] ) {

if ( ! function_exists( 'mee_lang_protegge' ) ) {
	function mee_lang_protegge( $testo ) {
		$posti = array();
		$fuori = preg_replace_callback(
			'/\{\{MEE\d+\}\}/',
			function ( $trovato ) use ( &$posti ) {
				$segnaposto = $trovato[0];
				if ( ! isset( $posti[ $segnaposto ] ) ) {
					$posti[ $segnaposto ] = 'VALORE' . ( count( $posti ) + 1 );
				}
				return $segnaposto;
			},
			(string) $testo
		);

		return array(
			'testo' => (string) $fuori,
			'posti' => $posti,
		);
	}
}
if ( ! function_exists( 'mee_lang_segnaposto_ok' ) ) {
	function mee_lang_segnaposto_ok( $testo, $posti ) {
		foreach ( (array) $posti as $segnaposto => $valore ) {
			unset( $valore );
			if ( 1 !== substr_count( (string) $testo, (string) $segnaposto ) ) {
				return false;
			}
		}
		return true;
	}
}
if ( ! function_exists( 'mee_lang_ripristina' ) ) {
	function mee_lang_ripristina( $testo, $posti ) {
		return strtr( (string) $testo, (array) $posti );
	}
}
if ( ! function_exists( 'mee_lang_memoria_cerca' ) ) {
	function mee_lang_memoria_cerca( $originale, $da, $a ) {
		unset( $da );
		$a         = strtolower( (string) $a );
		$originale = (string) $originale;
		if ( isset( $GLOBALS['__memoria_di_prova'][ $a ][ $originale ] ) ) {
			return $GLOBALS['__memoria_di_prova'][ $a ][ $originale ];
		}

		return false;
	}
}
if ( ! function_exists( 'mee_lang_memoria_salva' ) ) {
	function mee_lang_memoria_salva( $originale, $da, $a, $tradotto, $a_mano = false ) {
		unset( $da );
		$a         = strtolower( (string) $a );
		$originale = (string) $originale;
		if ( isset( $GLOBALS['__memoria_di_prova'][ $a ][ $originale ] ) && ! empty( $GLOBALS['__memoria_di_prova'][ $a ][ $originale ]['a_mano'] ) ) {
			/* La traduzione a mano non si sovrascrive: la stessa regola della
			   memoria vera. */
			return false;
		}
		$GLOBALS['__memoria_di_prova'][ $a ][ $originale ] = array(
			'tradotto' => (string) $tradotto,
			'a_mano'   => (bool) $a_mano,
		);

		return true;
	}
}

} /* fine del blocco dei doppi (che in modo ripiego non si dichiara) */

/* -------------------------------------------------------------------------
 * Si carica il motore e si accende l'arbitro
 * ---------------------------------------------------------------------- */

require __DIR__ . '/../includes/traduttore.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

/**
 * Prepara una risposta finta di un fornitore che parla il formato
 * `chat/completions` (Groq, OpenRouter, OpenAI).
 */
function risposta_llm( $testo, $codice = 200 ) {
	return array(
		'response' => array( 'code' => (int) $codice, 'message' => 'OK' ),
		'body'     => wp_json_encode( array( 'choices' => array( array( 'message' => array( 'content' => (string) $testo ) ) ) ) ),
	);
}

/** Il corpo JSON dell'ultima chiamata fatta al fornitore. */
function ultimo_corpo() {
	$chiamate = $GLOBALS['__chiamate_rete'];
	$ultima   = end( $chiamate );
	if ( ! $ultima ) {
		return array();
	}
	$letto = json_decode( (string) $ultima['corpo'], true );

	return is_array( $letto ) ? $letto : array();
}

/** Quante chiamate di rete sono state fatte in tutto. */
function quante_chiamate() {
	return count( $GLOBALS['__chiamate_rete'] );
}

/** Azzera tutto quello che riguarda una singola prova. */
function prepara_fornitore( $fornitore, $chiave = '', $modello = '', $glossario = '' ) {
	$GLOBALS['__opzioni']['mee_lang_fornitore'] = $fornitore;
	$GLOBALS['__opzioni']['mee_lang_chiave_api'] = $chiave;
	$GLOBALS['__opzioni']['mee_lang_modello']    = $modello;
	$GLOBALS['__opzioni']['mee_lang_glossario']  = $glossario;
	$GLOBALS['__chiamate_rete']  = array();
	$GLOBALS['__risposte_rete']  = array();
}

/* ===================================================================== *
 * 1. I sette fornitori                                                  *
 * ===================================================================== */
if ( ! $GLOBALS['__ripiego'] ) {
echo "1. i fornitori\n";

$fornitori = mee_lang_fornitori();
ok( is_array( $fornitori ) && count( $fornitori ) >= 7, 'l\'elenco ha almeno i sette fornitori (' . count( $fornitori ) . ')' );

$attesi = array( 'manuale', 'groq', 'openrouter', 'openai', 'ollama', 'deepl', 'google' );
$mancanti = array();
foreach ( $attesi as $codice ) {
	if ( ! isset( $fornitori[ $codice ] ) ) {
		$mancanti[] = $codice;
	}
}
ok( array() === $mancanti, 'ci sono tutti e sette i fornitori del compito' . ( $mancanti ? ' (manca ' . implode( ',', $mancanti ) . ')' : '' ) );

$senza_nome = array();
$senza_indirizzo = array();
foreach ( $fornitori as $codice => $dati ) {
	if ( '' === trim( (string) ( $dati['nome'] ?? '' ) ) ) {
		$senza_nome[] = $codice;
	}
	/* 'manuale' non ha indirizzo, ed e' giusto: non chiama nessuno. */
	if ( 'manuale' !== $codice && '' === trim( (string) ( $dati['indirizzo'] ?? '' ) ) ) {
		$senza_indirizzo[] = $codice;
	}
	if ( ! isset( $dati['chiave'], $dati['modello'] ) || ! is_bool( $dati['chiave'] ) || ! is_bool( $dati['modello'] ) ) {
		$senza_nome[] = $codice . '(chiave/modello non bool)';
	}
}
ok( array() === $senza_nome, 'ogni fornitore ha un nome e dice se vuole chiave e modello' . ( $senza_nome ? ' (' . implode( ',', $senza_nome ) . ')' : '' ) );
ok( array() === $senza_indirizzo, 'ogni fornitore che chiama qualcuno ha il suo indirizzo' . ( $senza_indirizzo ? ' (' . implode( ',', $senza_indirizzo ) . ')' : '' ) );
ok( 'https://api.groq.com/openai/v1/chat/completions' === (string) $fornitori['groq']['indirizzo'], 'l\'indirizzo di Groq e\' quello giusto' );
ok( 'https://api-free.deepl.com/v2/translate' === (string) $fornitori['deepl']['indirizzo'], 'l\'indirizzo di DeepL e\' quello del piano gratuito' );
ok( 'http://127.0.0.1:11434/api/chat' === (string) $fornitori['ollama']['indirizzo'], 'Ollama chiama il modello sul computer, non un server nostro' );
ok( false === (bool) $fornitori['manuale']['chiave'] && false === (bool) $fornitori['manuale']['modello'], '\'manuale\' non vuole ne\' chiave ne\' modello' );

/* Un fornitore che si aggiunge da un filtro compare da solo: e' la promessa
   "non si riscrive il plugin per aggiungere un fornitore". */
add_filter(
	'mee_lang_fornitori',
	function ( $elenco ) {
		$elenco['finto'] = array(
			'nome'      => 'Fornitore finto',
			'chiave'    => true,
			'modello'   => false,
			'indirizzo' => 'https://finto.test/traduci',
			'nota'      => 'Solo per la prova.',
		);
		return $elenco;
	}
);
$con_filtro = mee_lang_fornitori();
ok( isset( $con_filtro['finto'] ), 'un fornitore aggiunto dal filtro compare nell\'elenco' );
$GLOBALS['__filtri']['mee_lang_fornitori'] = array();

/* ===================================================================== *
 * 2. Il fornitore scelto e' validato                                    *
 * ===================================================================== */
echo "\n2. il fornitore inventato\n";

prepara_fornitore( 'pippo' );
ok( 'manuale' === mee_lang_fornitore_scelto(), 'un fornitore inventato torna \'manuale\', mai null' );
ok( null !== mee_lang_fornitore_scelto(), 'non torna mai null' );

prepara_fornitore( 'GROQ ' );
ok( 'groq' === mee_lang_fornitore_scelto(), 'spazi e maiuscole non impediscono di riconoscere il fornitore' );

$GLOBALS['__opzioni'] = array();
ok( 'manuale' === mee_lang_fornitore_scelto(), 'senza nessuna scelta si parte dal lavoro a mano' );

/* ===================================================================== *
 * 3. Il fornitore e' pronto?                                            *
 * ===================================================================== */
echo "\n3. il fornitore pronto\n";

prepara_fornitore( 'manuale' );
ok( false === mee_lang_fornitore_pronto(), 'con \'manuale\' non c\'e\' niente da chiamare' );

prepara_fornitore( 'groq', '' );
ok( false === mee_lang_fornitore_pronto(), 'Groq senza chiave non e\' pronto' );

prepara_fornitore( 'groq', 'gsk_finta_123' );
ok( true === mee_lang_fornitore_pronto(), 'Groq con la chiave e\' pronto' );

prepara_fornitore( 'ollama', '' );
ok( true === mee_lang_fornitore_pronto(), 'Ollama non vuole la chiave: e\' pronto lo stesso' );

prepara_fornitore( 'deepl', '' );
ok( false === mee_lang_fornitore_pronto(), 'DeepL senza chiave non e\' pronto' );

/* ===================================================================== *
 * 4. LA PROVA DEL RISPARMIO: la memoria non fa chiamare nessuno         *
 * ===================================================================== */
echo "\n4. la memoria: zero chiamate\n";

prepara_fornitore( 'groq', 'gsk_finta_123' );
$GLOBALS['__memoria_di_prova'] = array(
	'de' => array(
		'Benvenuti al ristorante.' => array( 'tradotto' => 'Willkommen im Restaurant.', 'a_mano' => false ),
	),
);
$GLOBALS['__risposte_rete'] = array( risposta_llm( 'NON SI DEVE VEDERE' ) );

$tradotto = mee_lang_traduci_testo( 'Benvenuti al ristorante.', 'it', 'de' );
ok( 'Willkommen im Restaurant.' === $tradotto, 'la frase gia\' in memoria torna dalla memoria' );
ok( 0 === quante_chiamate(), 'CON LA MEMORIA PIENA NON SI CHIAMA NESSUNO: il contatore resta a zero' );

/* E se la memoria non ha la frase, allora si chiama: la prova sopra non e'
   passata per il motivo sbagliato (un motore che non chiama mai). */
$GLOBALS['__memoria_di_prova'] = array();
$GLOBALS['__risposte_rete']    = array( risposta_llm( 'Speisekarte' ) );
$tradotto = mee_lang_traduci_testo( 'Menu', 'it', 'de' );
ok( 'Speisekarte' === $tradotto, 'senza memoria la frase si fa tradurre' );
ok( 1 === quante_chiamate(), 'senza memoria il fornitore si chiama una volta sola' );

/* ===================================================================== *
 * 5. La traduzione scritta a mano vince                                 *
 * ===================================================================== */
echo "\n5. la traduzione a mano\n";

prepara_fornitore( 'groq', 'gsk_finta_123' );
$GLOBALS['__memoria_di_prova'] = array(
	'de' => array(
		'Osteria Le Vigne' => array( 'tradotto' => 'Osteria Le Vigne', 'a_mano' => true ),
	),
);
$GLOBALS['__risposte_rete'] = array( risposta_llm( 'Weingut' ) );

$tradotto = mee_lang_traduci_testo( 'Osteria Le Vigne', 'it', 'de' );
ok( 'Osteria Le Vigne' === $tradotto, 'la traduzione scritta a mano torna quella scritta a mano' );
ok( 0 === quante_chiamate(), 'e NON si chiama l\'API: il lavoro di una persona non si tocca' );

/* Il salvataggio non sovrascrive la riga a mano: la regola sta nella memoria,
   ma si vede anche da qui. */
mee_lang_memoria_salva( 'Osteria Le Vigne', 'it', 'de', 'Weingut' );
ok(
	'Osteria Le Vigne' === $GLOBALS['__memoria_di_prova']['de']['Osteria Le Vigne']['tradotto'],
	'il tentativo della macchina di riscrivere la traduzione a mano non passa'
);

/* ===================================================================== *
 * 6. La risposta di Groq si legge e si ripulisce                        *
 * ===================================================================== */
echo "\n6. la risposta di Groq\n";

prepara_fornitore( 'groq', 'gsk_finta_123' );
$GLOBALS['__memoria_di_prova'] = array();
$GLOBALS['__risposte_rete']    = array( risposta_llm( "<think>Devo tradurre in tedesco, la parola menu\' e\' Speisekarte.</think>\nSpeisekarte" ) );

$tradotto = mee_lang_traduci_testo( 'Menu di pesce', 'it', 'de' );
ok( 'Speisekarte' === $tradotto, 'il ragionamento ad alta voce NON finisce nella pagina del cliente' );
ok( false === strpos( (string) $tradotto, 'think' ), 'della parola think non resta traccia' );

/* Il corpo della richiesta: modello, temperatura, i due messaggi. */
$corpo = ultimo_corpo();
ok( isset( $corpo['model'] ) && 'openai/gpt-oss-120b' === $corpo['model'], 'senza modello scelto si usa quello consigliato per Groq' );
ok( isset( $corpo['temperature'] ) && 0.2 === (float) $corpo['temperature'], 'la temperatura e\' 0.2: si traduce, non si inventa' );
ok( isset( $corpo['messages'][0]['role'] ) && 'system' === $corpo['messages'][0]['role'], 'il prompt viaggia come messaggio di sistema' );
ok( isset( $corpo['messages'][1]['content'] ) && 'Menu di pesce' === $corpo['messages'][1]['content'], 'il testo da tradurre viaggia come messaggio dell\'utente' );
ok( isset( $corpo['reasoning_effort'] ) && 'low' === $corpo['reasoning_effort'], 'a un modello gpt-oss si chiede di ragionare poco' );

/* L'intestazione che non si toglie mai: senza, Groq (Cloudflare) risponde 403. */
$chiamate = $GLOBALS['__chiamate_rete'];
$ultima   = end( $chiamate );
ok(
	isset( $ultima['intestazioni']['user-agent'] ) && '' !== trim( (string) $ultima['intestazioni']['user-agent'] ),
	'l\'intestazione user-agent c\'e\' sempre (senza, Groq risponde 403)'
);
ok( false !== strpos( (string) $ultima['intestazioni']['user-agent'], 'mee-lang/1.0' ), 'e dice chi siamo: mee-lang/1.0 piu\' l\'indirizzo del sito' );
ok( 30 === (int) $ultima['argomenti']['timeout'], 'il timeout e\' di 30 secondi, come dice il compito' );

/* Un modello che non conosce il campo `reasoning_effort` non deve riceverlo:
   un campo di troppo fa fallire la chiamata intera. */
prepara_fornitore( 'openai', 'sk-finta', 'gpt-4o-mini' );
$GLOBALS['__memoria_di_prova'] = array();
$GLOBALS['__risposte_rete']    = array( risposta_llm( 'Speisekarte' ) );
mee_lang_traduci_testo( 'Menu', 'it', 'de' );
$corpo = ultimo_corpo();
ok( ! isset( $corpo['reasoning_effort'] ), 'a un modello che non lo conosce il campo reasoning_effort NON si manda' );

/* Qwen invece deve stare zitto: 'none'. */
prepara_fornitore( 'groq', 'gsk_finta_123', 'qwen/qwen3.6-27b' );
$GLOBALS['__memoria_di_prova'] = array();
$GLOBALS['__risposte_rete']    = array( risposta_llm( 'Speisekarte' ) );
mee_lang_traduci_testo( 'Menu', 'it', 'de' );
$corpo = ultimo_corpo();
ok( isset( $corpo['reasoning_effort'] ) && 'none' === $corpo['reasoning_effort'], 'a un modello qwen si chiede di non ragionare per niente' );

/* OpenRouter vuole le sue due intestazioni (regola loro). */
prepara_fornitore( 'openrouter', 'sk-or-finta' );
$GLOBALS['__memoria_di_prova'] = array();
$GLOBALS['__risposte_rete']    = array( risposta_llm( 'Speisekarte' ) );
mee_lang_traduci_testo( 'Menu', 'it', 'de' );
$chiamate = $GLOBALS['__chiamate_rete'];
$ultima   = end( $chiamate );
ok( isset( $ultima['intestazioni']['HTTP-Referer'] ), 'a OpenRouter si manda HTTP-Referer' );
ok( isset( $ultima['intestazioni']['X-Title'] ), 'a OpenRouter si manda X-Title' );

/* ===================================================================== *
 * 7. Il prompt                                                          *
 * ===================================================================== */
echo "\n7. il prompt\n";

$prompt = mee_lang_prompt( 'it', 'de', '' );
ok( false !== strpos( $prompt, '{{MEE1}}' ) && false !== strpos( $prompt, '{{MEE2}}' ), 'il prompt dice quali segnaposto NON tradurre, con il loro nome' );
ok( false !== stripos( $prompt, 'exactly' ) && false !== stripos( $prompt, 'character for character' ), 'e dice di copiarli identici, carattere per carattere' );
ok( false !== stripos( $prompt, 'Do not comment' ) && false !== stripos( $prompt, 'do not explain' ), 'il prompt dice di non commentare e di non spiegare' );
ok( false !== stripos( $prompt, 'no quotes' ) && false !== stripos( $prompt, 'no prefix' ), 'il prompt chiede la traduzione e basta, senza virgolette e senza prefissi' );
ok( false !== stripos( $prompt, 'proper names' ) && false !== stripos( $prompt, 'dish names' ), 'il prompt dice di non tradurre nomi propri, marchi e nomi dei piatti' );
ok( false !== strpos( $prompt, 'German' ) && false !== strpos( $prompt, 'Italian' ), 'il prompt dice da quale lingua e verso quale, per nome' );
ok( false === strpos( $prompt, 'Italian to Italian' ), 'il prompt non si confonde sulle lingue' );

$con_contesto = mee_lang_prompt( 'it', 'de', 'page title' );
ok( false !== strpos( $con_contesto, 'page title' ), 'il contesto, quando c\'e\', entra nel prompt' );

/* ===================================================================== *
 * 8. La pulizia della risposta                                          *
 * ===================================================================== */
echo "\n8. la pulizia della risposta\n";

ok( 'Ciao' === mee_lang_pulisci_risposta( '<think>penso</think>Ciao' ), 'via il blocco <think>' );
ok( 'Ciao' === mee_lang_pulisci_risposta( '<think tempo="2">penso a lungo</think> Ciao' ), 'via anche il <think> con attributi' );
ok( 'Ciao' === mee_lang_pulisci_risposta( '"Ciao"' ), 'via le virgolette che avvolgono tutta la risposta' );
ok( 'Ciao' === mee_lang_pulisci_risposta( "\u{201C}Ciao\u{201D}" ), 'via anche le virgolette tipografiche' );
ok( 'Ciao' === mee_lang_pulisci_risposta( 'Traduzione: Ciao' ), 'via il prefisso Traduzione:' );
ok( 'Ciao' === mee_lang_pulisci_risposta( 'Translation: Ciao' ), 'via il prefisso Translation:' );
ok( 'Ciao' === mee_lang_pulisci_risposta( "  Ciao\n" ), 'e si tolgono gli spazi ai bordi' );
ok( 'Lui ha detto "ciao" e se n\'e\' andato' === mee_lang_pulisci_risposta( 'Lui ha detto "ciao" e se n\'e\' andato' ), 'le virgolette DENTRO la frase restano dove sono: non si rovina il testo' );

/* ===================================================================== *
 * 9. Il segnaposto perso e il ritentativo                               *
 * ===================================================================== */
echo "\n9. il segnaposto perso\n";

prepara_fornitore( 'groq', 'gsk_finta_123' );
$GLOBALS['__memoria_di_prova'] = array();
$GLOBALS['__risposte_rete']    = array(
	/* Prima risposta: il segnaposto e' sparito (il modello l'ha mangiato). */
	risposta_llm( 'Prenota qui: e poi vieni.' ),
	/* Seconda risposta: anche lei sbagliata. */
	risposta_llm( 'Prenota qui: e poi vieni.' ),
);

$esito = mee_lang_traduci_testo( 'Prenota su {{MEE1}} e poi vieni.', 'it', 'de' );
ok( is_wp_error( $esito ), 'due risposte senza il segnaposto: si torna un errore, non una pagina con un link rotto' );
ok( 2 === quante_chiamate(), 'SI RIPROVA UNA VOLTA SOLA: due chiamate in tutto, non tre' );

/* Il ritentativo che riesce: la seconda risposta e' buona. */
prepara_fornitore( 'groq', 'gsk_finta_123' );
$GLOBALS['__memoria_di_prova'] = array();
$GLOBALS['__risposte_rete']    = array(
	risposta_llm( 'Hier buchen: und dann komm.' ),
	risposta_llm( 'Hier buchen: {{MEE1}} und dann komm.' ),
);
$tradotto = mee_lang_traduci_testo( 'Prenota su {{MEE1}} e poi vieni.', 'it', 'de' );
ok( 'Hier buchen: VALORE1 und dann komm.' === $tradotto, 'quando il ritentativo riesce, il valore vero torna al suo posto' );
ok( 2 === quante_chiamate(), 'il ritentativo e\' uno solo' );

/* Con i segnaposto a posto si chiama una volta sola. */
prepara_fornitore( 'groq', 'gsk_finta_123' );
$GLOBALS['__memoria_di_prova'] = array();
$GLOBALS['__risposte_rete']    = array( risposta_llm( 'Hier buchen: {{MEE1}} und dann komm.' ) );
$tradotto = mee_lang_traduci_testo( 'Prenota su {{MEE1}} e poi vieni.', 'it', 'de' );
ok( 1 === quante_chiamate(), 'con i segnaposto a posto si chiama UNA volta sola' );

/* ===================================================================== *
 * 10. Gli errori di rete, senza la chiave                               *
 * ===================================================================== */
echo "\n10. gli errori di rete\n";

$chiave_segreta = 'gsk_CHIAVE_SEGRETA_DA_NON_STAMPARE';

foreach ( array( 401, 403, 429, 500, 503 ) as $codice ) {
	prepara_fornitore( 'groq', $chiave_segreta );
	$GLOBALS['__memoria_di_prova'] = array();
	$GLOBALS['__risposte_rete']    = array(
		array( 'response' => array( 'code' => $codice, 'message' => 'no' ), 'body' => '{"error":"x"}' ),
		array( 'response' => array( 'code' => $codice, 'message' => 'no' ), 'body' => '{"error":"x"}' ),
	);

	$esito = mee_lang_traduci_testo( 'Menu', 'it', 'de' );
	ok( is_wp_error( $esito ), "il codice $codice diventa un WP_Error" );

	$messaggio = is_wp_error( $esito ) ? $esito->get_error_message() : '';
	ok( false === strpos( $messaggio, $chiave_segreta ), "nel messaggio del $codice NON compare la chiave ($messaggio)" );

	if ( 401 === $codice || 403 === $codice ) {
		ok( false !== stripos( $messaggio, 'refused' ), 'il 401/403 dice che la chiave e\' stata rifiutata' );
	}
	if ( 429 === $codice ) {
		ok( false !== stripos( $messaggio, 'too many requests' ), 'il 429 dice che ci sono troppe richieste' );
	}
	if ( $codice >= 500 ) {
		ok( false !== stripos( $messaggio, 'not answering' ), 'il 5xx dice che il fornitore non risponde' );
	}
}

/* Il timeout: quando WordPress non riesce nemmeno a parlare col fornitore. */
prepara_fornitore( 'groq', $chiave_segreta );
$GLOBALS['__memoria_di_prova'] = array();
$GLOBALS['__risposte_rete']    = array(
	new WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out' ),
	new WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out' ),
);
$esito = mee_lang_traduci_testo( 'Menu', 'it', 'de' );
ok( is_wp_error( $esito ), 'un timeout diventa un WP_Error' );
$messaggio = is_wp_error( $esito ) ? $esito->get_error_message() : '';
ok( false !== stripos( $messaggio, 'too long' ), 'il timeout dice che il fornitore ci ha messo troppo' );
ok( false === strpos( $messaggio, $chiave_segreta ), 'e anche qui la chiave non compare' );

/* ===================================================================== *
 * 11. DeepL                                                             *
 * ===================================================================== */
echo "\n11. DeepL\n";

prepara_fornitore( 'deepl', 'abc123:fx' );
$GLOBALS['__memoria_di_prova'] = array();
$GLOBALS['__risposte_rete']    = array(
	array(
		'response' => array( 'code' => 200, 'message' => 'OK' ),
		'body'     => wp_json_encode( array( 'translations' => array( array( 'text' => 'Speisekarte' ) ) ) ),
	),
);
$tradotto = mee_lang_traduci_testo( 'Menu', 'it', 'de' );

$chiamate = $GLOBALS['__chiamate_rete'];
$ultima   = end( $chiamate );
ok( false !== strpos( (string) $ultima['indirizzo'], 'api-free' ), 'con una chiave che finisce in :fx si usa l\'indirizzo api-free' );
ok( false !== strpos( (string) $ultima['indirizzo'], 'deepl.com' ), 'l\'indirizzo e\' quello di DeepL' );
$corpo = ultimo_corpo();
ok( isset( $corpo['target_lang'] ) && 'DE' === $corpo['target_lang'], 'DeepL vuole target_lang MAIUSCOLO (DE, non de)' );
ok( isset( $corpo['text'] ) && is_array( $corpo['text'] ) && 'Menu' === $corpo['text'][0], 'DeepL vuole il testo come array' );
ok( 'Speisekarte' === $tradotto, 'la risposta di DeepL si legge dal posto giusto' );
ok( false !== strpos( (string) $ultima['intestazioni']['authorization'], 'DeepL-Auth-Key' ), 'la chiave di DeepL viaggia come DeepL-Auth-Key' );

/* Con una chiave a pagamento si usa l'indirizzo normale. */
prepara_fornitore( 'deepl', 'abc123' );
$GLOBALS['__memoria_di_prova'] = array();
$GLOBALS['__risposte_rete']    = array(
	array( 'response' => array( 'code' => 200, 'message' => 'OK' ), 'body' => wp_json_encode( array( 'translations' => array( array( 'text' => 'x' ) ) ) ) ),
);
mee_lang_traduci_testo( 'Menu', 'it', 'de' );
$chiamate = $GLOBALS['__chiamate_rete'];
$ultima   = end( $chiamate );
ok( false === strpos( (string) $ultima['indirizzo'], 'api-free' ), 'con una chiave a pagamento NON si usa api-free' );

/* ===================================================================== *
 * 12. Google                                                            *
 * ===================================================================== */
echo "\n12. Google\n";

prepara_fornitore( 'google', 'AIza-finta-123' );
$GLOBALS['__memoria_di_prova'] = array();
$GLOBALS['__risposte_rete']    = array(
	array(
		'response' => array( 'code' => 200, 'message' => 'OK' ),
		'body'     => wp_json_encode( array( 'data' => array( 'translations' => array( array( 'translatedText' => 'Speisekarte' ) ) ) ) ),
	),
);
$tradotto = mee_lang_traduci_testo( 'Menu', 'it', 'de' );

$chiamate = $GLOBALS['__chiamate_rete'];
$ultima   = end( $chiamate );
ok( false !== strpos( (string) $ultima['indirizzo'], 'key=AIza-finta-123' ), 'Google vuole la chiave NELL\'INDIRIZZO, come parametro key' );
ok( ! isset( $ultima['intestazioni']['authorization'] ), 'e NON in un\'intestazione di autorizzazione' );
$corpo = ultimo_corpo();
ok( isset( $corpo['q'] ) && 'Menu' === $corpo['q'], 'Google vuole il testo in q' );
ok( isset( $corpo['target'] ) && 'de' === $corpo['target'], 'Google vuole la lingua di arrivo in target' );
ok( isset( $corpo['format'] ) && 'text' === $corpo['format'], 'Google deve tornare testo, non HTML' );
ok( 'Speisekarte' === $tradotto, 'la risposta di Google si legge dal posto giusto' );

/* ===================================================================== *
 * 13. Ollama                                                            *
 * ===================================================================== */
echo "\n13. Ollama\n";

prepara_fornitore( 'ollama', '', 'llama3.1' );
$GLOBALS['__memoria_di_prova'] = array();
$GLOBALS['__risposte_rete']    = array(
	array(
		'response' => array( 'code' => 200, 'message' => 'OK' ),
		'body'     => wp_json_encode( array( 'message' => array( 'content' => 'Speisekarte' ) ) ),
	),
);
$tradotto = mee_lang_traduci_testo( 'Menu', 'it', 'de' );

$chiamate = $GLOBALS['__chiamate_rete'];
$ultima   = end( $chiamate );
ok( ! isset( $ultima['intestazioni']['authorization'] ), 'Ollama non ha nessuna intestazione di autorizzazione: e\' sul computer del cliente' );
ok( false !== strpos( (string) $ultima['indirizzo'], '11434' ), 'Ollama si chiama su 127.0.0.1:11434' );
$corpo = ultimo_corpo();
ok( isset( $corpo['stream'] ) && false === $corpo['stream'], 'Ollama si chiama senza streaming: la risposta arriva intera' );
ok( isset( $corpo['model'] ) && 'llama3.1' === $corpo['model'], 'a Ollama si dice quale modello usare' );
ok( 'Speisekarte' === $tradotto, 'la risposta di Ollama si legge dal posto giusto' );

/* ===================================================================== *
 * 14. Il glossario                                                      *
 * ===================================================================== */
echo "\n14. il glossario\n";

prepara_fornitore( 'groq', 'gsk_finta_123', '', "# questo e' un commento\nOsteria Le Vigne = Osteria Le Vigne\nMenu = Speisekarte\n\n" );
$voci = mee_lang_glossario_voci();
ok( isset( $voci['Osteria Le Vigne'], $voci['Menu'] ), 'il glossario legge le voci nella forma parola = traduzione' );
ok( ! isset( $voci['# questo e\' un commento'] ) && 2 === count( $voci ), 'le righe vuote e quelle che cominciano con # si ignorano' );

$testo = 'Da Osteria Le Vigne il Menu e\' pronto.';
ok( 'Da Osteria Le Vigne il Speisekarte e\' pronto.' === mee_lang_applica_glossario( $testo, 'de' ), 'il glossario sostituisce le sue voci' );
ok( 'Niente da cambiare qui.' === mee_lang_applica_glossario( 'Niente da cambiare qui.', 'de' ), 'e NON tocca il resto del testo' );

/* Il glossario vince sulla macchina: la parola del cliente non viene tradotta
   nemmeno se il modello la traduce. */
prepara_fornitore( 'groq', 'gsk_finta_123', '', 'Menu = Speisekarte' );
$GLOBALS['__memoria_di_prova'] = array();
$GLOBALS['__risposte_rete']    = array( risposta_llm( 'Die Menu ist fertig' ) );
$tradotto = mee_lang_traduci_testo( 'Il Menu e\' pronto', 'it', 'de' );
ok( false !== strpos( (string) $tradotto, 'Speisekarte' ), 'IL GLOSSARIO VINCE SULLA MACCHINA: la parola decisa dall\'utente c\'e\'' );

/* ===================================================================== *
 * 15. La prova di connessione                                           *
 * ===================================================================== */
echo "\n15. la prova di connessione\n";

prepara_fornitore( 'manuale' );
$esito = mee_lang_prova_fornitore();
ok( is_wp_error( $esito ), 'con \'manuale\' la prova di connessione dice di no' );
ok( 0 === quante_chiamate(), 'e non chiama nessuno (non c\'e\' nessuno da chiamare)' );

prepara_fornitore( 'groq', '' );
$esito = mee_lang_prova_fornitore();
ok( is_wp_error( $esito ), 'senza chiave la prova dice di no, prima di far partire 200 pagine' );

prepara_fornitore( 'groq', 'gsk_finta_123' );
$GLOBALS['__memoria_di_prova'] = array();
$GLOBALS['__risposte_rete']    = array( risposta_llm( 'Hallo, das ist ein Test.' ) );
$esito = mee_lang_prova_fornitore();
ok( true === $esito, 'con una risposta buona la prova dice di si\'' );
ok( 1 === quante_chiamate(), 'la prova chiama il fornitore una volta sola' );

prepara_fornitore( 'groq', 'gsk_finta_123' );
$GLOBALS['__memoria_di_prova'] = array();
$GLOBALS['__risposte_rete']    = array( risposta_llm( 'Hello, this is a test.' ) );
$esito = mee_lang_prova_fornitore();
ok( is_wp_error( $esito ), 'se il fornitore risponde con la frase di partenza, la prova dice di no: non e\' un verde' );

prepara_fornitore( 'groq', 'gsk_finta_123' );
$GLOBALS['__memoria_di_prova'] = array();
$GLOBALS['__risposte_rete']    = array( risposta_llm( '   ' ) );
$esito = mee_lang_prova_fornitore();
ok( is_wp_error( $esito ), 'una risposta vuota non e\' un verde' );

/* ===================================================================== *
 * 16. Il ripiego: i moduli di A non ci sono ancora                      *
 *                                                                       *
 * Qui si guarda il caso in cui la memoria risponde sempre "non c'e'".   *
 * NON e' il ripiego vero (le funzioni ci sono): il ripiego vero si      *
 * vede lanciando questo file con `--ripiego`, dove i doppi non si       *
 * dichiarano affatto. Guarda il blocco in fondo al file.                *
 * ===================================================================== */
echo "\n16. la memoria che non trova niente\n";

prepara_fornitore( 'groq', 'gsk_finta_123' );
$GLOBALS['__memoria_di_prova'] = array();
$GLOBALS['__risposte_rete']    = array( risposta_llm( 'Speisekarte' ) );

$esito = mee_lang_traduci_testo( 'Menu', 'it', 'de' );
ok( 'Speisekarte' === $esito, 'con la memoria vuota la frase si fa tradurre' );
ok( 1 === quante_chiamate(), 'e si chiama una volta sola' );

$GLOBALS['__risposte_rete'] = array( risposta_llm( 'Speisekarte' ) );
$altro = mee_lang_traduci_testo( 'Menu', 'it', 'de' );
ok( is_string( $altro ), 'il ripiego non muore mai: torna sempre qualcosa di usabile' );

/* ===================================================================== *
 * Le funzioni che esistono davvero                                      *
 * ===================================================================== */
echo "\nil motore\n";

ok( function_exists( 'mee_lang_traduci_testo' ), 'la funzione che tutti chiamano esiste' );
ok( function_exists( 'mee_lang_traduci_llm' ) && function_exists( 'mee_lang_traduci_ollama' ) && function_exists( 'mee_lang_traduci_deepl' ) && function_exists( 'mee_lang_traduci_google' ), 'ogni fornitore ha il suo innesto, provabile da solo' );
ok( function_exists( 'mee_lang_prova_fornitore' ), 'la prova di connessione del pannello esiste' );
ok( function_exists( 'mee_lang_prompt' ) && function_exists( 'mee_lang_pulisci_risposta' ), 'il prompt e la pulizia stanno in una funzione sola ciascuno' );

$sorgente = (string) file_get_contents( __DIR__ . '/../includes/traduttore.php' );
ok( false === strpos( $sorgente, 'curl_' ), 'nel motore non c\'e\' nessun curl scritto a mano' );
ok( false === strpos( $sorgente, "suppress_filters'" ) && false === strpos( $sorgente, 'suppress_filters(' ), 'e nessun suppress_filters usato davvero' );
ok( false !== strpos( $sorgente, 'wp_remote_post' ), 'la chiamata di rete passa da wp_remote_post' );

} /* fine delle prove del modo normale */

/* ===================================================================== *
 * IL MODO RIPIEGO: i moduli di A non ci sono ancora                     *
 *                                                                       *
 * Qui i doppi NON sono stati dichiarati (guarda in cima al file): il     *
 * traduttore si trova DAVVERO senza `segmenti.php` e `memoria.php`.      *
 * Deve tornare un errore chiaro e non deve chiamare nessuno.             *
 * ===================================================================== */
if ( $GLOBALS['__ripiego'] ) {
	echo "\n16b. modo ripiego: i moduli di A non esistono davvero\n";

	prepara_fornitore( 'groq', 'gsk_finta_123' );
	$GLOBALS['__risposte_rete'] = array( risposta_llm( 'Speisekarte' ) );

	ok( ! function_exists( 'mee_lang_protegge' ), 'in questo modo i moduli di A NON sono dichiarati (prova vera, non finta)' );

	$esito = mee_lang_traduci_testo( 'Menu', 'it', 'de' );
	ok( is_wp_error( $esito ), 'senza i moduli di A il traduttore NON parte e NON muore: torna un WP_Error' );
	$messaggio = is_wp_error( $esito ) ? $esito->get_error_message() : '';
	ok( false !== strpos( $messaggio, 'missing' ), 'il messaggio dice che manca qualcosa' );
	ok( false !== strpos( $messaggio, 'mee_lang_memoria_cerca' ), 'e dice QUALE pezzo manca (' . $messaggio . ')' );
	ok( 0 === quante_chiamate(), 'e non si spende niente: nessuna chiamata parte' );

	ok( false === mee_lang_fornitore_pronto(), 'senza il modulo dei segnaposto il fornitore non risulta pronto' );
}

/* ---------------------------------------------------------------------- */
echo "\n";
if ( 0 === $ko ) {
	echo "TUTTO VERDE\n";
	exit( 0 );
}
echo "PROVE ROSSE: $ko\n";
exit( 1 );
