<?php
/**
 * Arbitro del pannello di mee-lang. PHP puro, con le poche funzioni di
 * WordPress scritte a mano: la prova si deve poter lanciare con
 * `php tests/pannello.test.php`, senza WordPress.
 *
 * Prova la LOGICA, non l'HTML: quali lingue entrano e quali no, cosa si puo'
 * togliere, cosa si cancella alla disinstallazione, che versione si scrive
 * all'attivazione, quale scheda si apre, e che css e js si carichino SOLO
 * sulla nostra pagina.
 *
 * Le prove che contano di piu' sono quelle che possono fallire: la lingua
 * inventata che non deve entrare, la lingua del sito che non si toglie, il
 * meta dei post che non deve comparire fra le cose da cancellare.
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'MEE_LANG_VERSION', '0.1.0' );
/* La costante dei tempi di WordPress: la usa `mee_lang_import_pulisci()`, che
   la scheda Importa chiama quando si apre. WordPress la definisce sempre. */
if ( ! defined( 'DAY_IN_SECONDS' ) ) {
	define( 'DAY_IN_SECONDS', 86400 );
}

/* -------------------------------------------------------------------------
 * WordPress finto (solo quello che serve)
 * ---------------------------------------------------------------------- */

$GLOBALS['__opzioni']     = array();
$GLOBALS['__locale']      = 'it_IT';
$GLOBALS['__filtri']      = array();
$GLOBALS['__azioni']      = array();
$GLOBALS['__attivazione'] = array();
$GLOBALS['__disattiva']   = array();
$GLOBALS['__asset']       = array( 'style' => array(), 'script' => array(), 'localize' => array() );
$GLOBALS['__max_lingue']  = 10;
$GLOBALS['__post_finti']  = array();
$GLOBALS['__errore']      = '';
$_GET         = array();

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
if ( ! function_exists( 'get_locale' ) ) {
	function get_locale() {
		return $GLOBALS['__locale'];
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
		$GLOBALS['__filtri'][ $gancio ][] = $richiamo;
		return true;
	}
}
if ( ! function_exists( 'add_action' ) ) {
	function add_action( $gancio, $richiamo, $priorita = 10, $argomenti = 1 ) {
		$GLOBALS['__azioni'][ $gancio ][] = $richiamo;
		return true;
	}
}
if ( ! function_exists( 'register_activation_hook' ) ) {
	function register_activation_hook( $file, $richiamo ) {
		$GLOBALS['__attivazione'][] = array( $file, $richiamo );
	}
}
if ( ! function_exists( 'register_deactivation_hook' ) ) {
	function register_deactivation_hook( $file, $richiamo ) {
		$GLOBALS['__disattiva'][] = array( $file, $richiamo );
	}
}
/* La stessa regola di WordPress: prima si mette in minuscolo, POI si toglie
   tutto tranne lettere, cifre, trattino e trattino basso. '<script>' diventa
   'script' e poi viene scartato perche' non e' una lingua vera. */
if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $chiave ) {
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $chiave ) );
	}
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $testo ) {
		return trim( preg_replace( '/[\r\n\t]+/', ' ', (string) $testo ) );
	}
}
if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	function sanitize_textarea_field( $testo ) {
		return trim( preg_replace( '/[\r\n\t]+/', ' ', (string) $testo ) );
	}
}
if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $valore ) {
		return is_string( $valore ) ? stripslashes( $valore ) : $valore;
	}
}
if ( ! function_exists( '__' ) ) {
	function __( $testo, $dominio = null ) {
		return $testo;
	}
}
/* Le stringhe al singolare e al plurale: come WordPress, si sceglie la forma
   col numero. Non c'e' un file .po qui: si torna la forma giusta e basta. */
if ( ! function_exists( '_n' ) ) {
	function _n( $uno, $molti, $numero, $dominio = null ) {
		return ( 1 === (int) $numero ) ? $uno : $molti;
	}
}
/* Le stringhe con un contesto: nel pannello si usa per i titoli delle schede.
   Qui il contesto non cambia la frase: conta che la funzione esista, se no il
   pannello morirebbe con un errore fatale. */
if ( ! function_exists( '_x' ) ) {
	function _x( $testo, $contesto, $dominio = null ) {
		return $testo;
	}
}
/* Il gettone di sicurezza. La prova lo pilota da $_POST: se il campo _wpnonce
   non c'e' o non combacia, si muore come fa WordPress (wp_die), cosi' si puo'
   vedere DAVVERO che l'azione senza gettone non passa. Il flusso viene
   interrotto con un'eccezione, che e' piu' comoda di un exit dentro una prova. */
if ( ! function_exists( 'wp_verify_nonce' ) ) {
	function wp_verify_nonce( $nonce, $azione = -1 ) {
		return ( is_string( $nonce ) && 'nonce-' . $azione === $nonce ) ? 1 : false;
	}
}
/* Il gettone che WordPress FABBRICA per la pagina: lo usa il pannello per la
   barra di avanzamento (le due rotte AJAX della coda). */
if ( ! function_exists( 'wp_create_nonce' ) ) {
	function wp_create_nonce( $azione = -1 ) {
		return 'nonce-' . $azione;
	}
}
if ( ! function_exists( 'check_admin_referer' ) ) {
	function check_admin_referer( $azione = -1, $nome = '_wpnonce' ) {
		$nonce = isset( $_POST[ $nome ] ) && is_scalar( $_POST[ $nome ] ) ? (string) $_POST[ $nome ] : '';
		if ( wp_verify_nonce( $nonce, $azione ) ) {
			return true;
		}
		throw new RuntimeException( 'nonce_ ' . $azione );
	}
}
/* Il permesso: la prova dice se l'utente e' amministratore o no. */
if ( ! function_exists( 'current_user_can' ) ) {
	function current_user_can( $capacita ) {
		unset( $capacita );
		return ! empty( $GLOBALS['__puo'] );
	}
}
/* L'arresto di WordPress (wp_die). Il pannello ci arriva quando il permesso
   manca: la prova lo intercetta come eccezione. */
if ( ! function_exists( 'wp_die' ) ) {
	function wp_die( $messaggio = '', $codice = 0 ) {
		unset( $codice );
		$GLOBALS['__errore'] = (string) $messaggio;
		throw new RuntimeException( 'wp_die ' . $messaggio );
	}
}
/* Il redirect con cui il pannello torna indietro dopo un'azione. La prova
   registra l'indirizzo e interrompe il flusso: dopo un redirect c'e' un exit. */
if ( ! function_exists( 'wp_safe_redirect' ) ) {
	function wp_safe_redirect( $indirizzo ) {
		$GLOBALS['__redirect'][] = (string) $indirizzo;
		throw new RuntimeException( 'redirect' );
	}
}
if ( ! function_exists( 'plugins_url' ) ) {
	function plugins_url( $percorso, $file = '' ) {
		return 'https://sito.test/wp-content/plugins/mee-lang/' . ltrim( (string) $percorso, '/' );
	}
}
if ( ! function_exists( 'wp_enqueue_style' ) ) {
	function wp_enqueue_style( $manico, $indirizzo = '', $dipendenze = array(), $versione = false ) {
		$GLOBALS['__asset']['style'][] = array( $manico, $indirizzo, $versione );
	}
}
if ( ! function_exists( 'wp_enqueue_script' ) ) {
	function wp_enqueue_script( $manico, $indirizzo = '', $dipendenze = array(), $versione = false, $in_fondo = false ) {
		$GLOBALS['__asset']['script'][] = array( $manico, $indirizzo, $versione );
	}
}
if ( ! function_exists( 'wp_localize_script' ) ) {
	function wp_localize_script( $manico, $nome, $dati ) {
		$GLOBALS['__asset']['localize'][] = array( $manico, $nome, $dati );
	}
}
/* Il JavaScript che si aggancia a un file gia' caricato: lo usa la scheda
   Importa per la barra di avanzamento. Si registra, cosi' la prova puo'
   controllare che ci sia e cosa dice. */
if ( ! function_exists( 'wp_add_inline_script' ) ) {
	function wp_add_inline_script( $manico, $codice, $posizione = 'after' ) {
		$GLOBALS['__asset']['inline'][] = array( $manico, $codice, $posizione );
	}
}
/* Le risposte JSON delle rotte AJAX: la prova le intercetta come eccezioni,
   perche' dopo wp_send_json_* WordPress fa exit. */
if ( ! function_exists( 'wp_send_json_success' ) ) {
	function wp_send_json_success( $dati = null, $codice = 200 ) {
		$GLOBALS['__json'] = array( 'esito' => 'successo', 'dati' => $dati, 'codice' => (int) $codice );
		throw new RuntimeException( 'json_success' );
	}
}
if ( ! function_exists( 'wp_send_json_error' ) ) {
	function wp_send_json_error( $dati = null, $codice = 200 ) {
		$GLOBALS['__json'] = array( 'esito' => 'errore', 'dati' => $dati, 'codice' => (int) $codice );
		throw new RuntimeException( 'json_error' );
	}
}
if ( ! function_exists( 'check_ajax_referer' ) ) {
	function check_ajax_referer( $azione = -1, $nome = false, $muori = true ) {
		$nome  = $nome ? (string) $nome : '_ajax_nonce';
		$nonce = isset( $_POST[ $nome ] ) && is_scalar( $_POST[ $nome ] ) ? (string) $_POST[ $nome ] : '';
		if ( wp_verify_nonce( $nonce, $azione ) ) {
			return 1;
		}
		unset( $muori );
		throw new RuntimeException( 'nonce_ ' . $azione );
	}
}

/* Le funzioni che servono a DISEGNARE il pannello: qui non si prova l'HTML,
   si prova solo che le quattro schede si disegnino senza morire (una funzione di
   WordPress dimenticata si vedrebbe subito come errore fatale). */
if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $testo ) { return htmlspecialchars( (string) $testo, ENT_QUOTES, 'UTF-8' ); }
}
if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $testo ) { return htmlspecialchars( (string) $testo, ENT_QUOTES, 'UTF-8' ); }
}
/* [9/11/2026] wp_kses_post: qui si prova la LOGICA, non il filtro di WordPress,
   quindi si lascia passare l'HTML cosi' com'e' (le prove verificano che i pezzi
   ci siano, non che wp_kses li ripulisca). */
if ( ! function_exists( 'wp_kses_post' ) ) {
	function wp_kses_post( $html ) { return (string) $html; }
}
if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( $url ) { return (string) $url; }
}
if ( ! function_exists( 'esc_html__' ) ) {
	function esc_html__( $testo, $dominio = null ) { return esc_html( $testo ); }
}
if ( ! function_exists( 'esc_attr__' ) ) {
	function esc_attr__( $testo, $dominio = null ) { return esc_attr( $testo ); }
}
if ( ! function_exists( 'esc_html_e' ) ) {
	function esc_html_e( $testo, $dominio = null ) { echo esc_html( $testo ); }
}
if ( ! function_exists( 'esc_attr_e' ) ) {
	function esc_attr_e( $testo, $dominio = null ) { echo esc_attr( $testo ); }
}
if ( ! function_exists( 'esc_textarea' ) ) {
	function esc_textarea( $testo ) { return htmlspecialchars( (string) $testo, ENT_QUOTES, 'UTF-8' ); }
}
if ( ! function_exists( 'admin_url' ) ) {
	function admin_url( $percorso = '' ) { return 'https://sito.test/wp-admin/' . ltrim( (string) $percorso, '/' ); }
}
if ( ! function_exists( 'add_query_arg' ) ) {
	function add_query_arg( $argomenti, $url = '' ) {
		return $url . ( false === strpos( (string) $url, '?' ) ? '?' : '&' ) . http_build_query( (array) $argomenti );
	}
}
if ( ! function_exists( 'wp_nonce_field' ) ) {
	function wp_nonce_field( $azione, $nome = '_wpnonce', $referer = true, $echo = true ) {
		$campo = '<input type="hidden" name="' . esc_attr( $nome ) . '" value="nonce-' . esc_attr( $azione ) . '" />';
		if ( $echo ) {
			echo $campo;
		}
		return $campo;
	}
}
if ( ! function_exists( 'selected' ) ) {
	function selected( $a, $b = true, $echo = true ) {
		$out = ( (string) $a === (string) $b ) ? ' selected="selected"' : '';
		if ( $echo ) {
			echo $out;
		}
		return $out;
	}
}
if ( ! function_exists( 'checked' ) ) {
	function checked( $a, $b = true, $echo = true ) {
		$out = ( (string) $a === (string) $b ) ? ' checked="checked"' : '';
		if ( $echo ) {
			echo $out;
		}
		return $out;
	}
}
if ( ! function_exists( 'get_posts' ) ) {
	function get_posts( $argomenti = array() ) { return $GLOBALS['__post_finti']; }
}
/* Le foto attaccate a una pagina e la loro anteprima: la scheda SEO le mostra.
   Sono doppi di funzioni di WordPress, non del motore di A. */
if ( ! function_exists( 'get_attached_media' ) ) {
	function get_attached_media( $tipo, $post_id = 0 ) {
		unset( $tipo );
		$post_id = (int) $post_id;
		return isset( $GLOBALS['__immagini_finte'][ $post_id ] ) ? $GLOBALS['__immagini_finte'][ $post_id ] : array();
	}
}
if ( ! function_exists( 'wp_get_attachment_image' ) ) {
	function wp_get_attachment_image( $id, $dimensione = 'thumbnail', $icona = false, $attributi = array() ) {
		unset( $dimensione, $icona );
		$classe = isset( $attributi['class'] ) ? (string) $attributi['class'] : '';
		return '<img src="foto-' . (int) $id . '.jpg" class="' . esc_attr( $classe ) . '" alt="" />';
	}
}
if ( ! function_exists( 'mysql2date' ) ) {
	function mysql2date( $formato, $data, $traduci = true ) {
		unset( $formato, $traduci );
		return 'FORMATTATA:' . (string) $data;
	}
}

/* -------------------------------------------------------------------------
 * Il doppio di relazioni.php
 *
 * Il pannello lavora su quello che gli dice relazioni.php: mee_lang_gruppo()
 * (chi e' la copia di chi), mee_lang_stato_gruppo() (com'e' messa la copia) e le
 * funzioni nuove di questo giro, che lo scrittore A sta scrivendo ADESSO.
 *
 * Qui NON si carica relazioni.php vero: dentro c'e' il WordPress vero (meta dei
 * post, wp_update_post) e questa prova gira in PHP puro. Si registra invece un
 * doppio controllabile, cosi' si possono indirizzare i tre casi che contano:
 * la copia a posto, la copia da aggiornare, e la funzione che non c'e' ancora
 * (il ripiego che deve tenere in piedi il pannello).
 *
 * Il doppio si carica SEMPRE (le prove del pannello devono essere identiche
 * prima e dopo che A atterra), tranne quando si vuole provare il ripiego: li'
 * si lancia questa prova con l'argomento --senza-doppio.
 * ---------------------------------------------------------------------- */

$GLOBALS['__con_doppio_relazioni'] = ! in_array( '--senza-doppio', (array) ( $argv ?? array() ), true );
$GLOBALS['__chiamate_doppio']      = array( 'stato' => 0, 'impronta' => 0 );
$GLOBALS['__gruppi_finti']         = array();

if ( $GLOBALS['__con_doppio_relazioni'] ) {
	require __DIR__ . '/pannello-relazioni-doppio.php';
}

require __DIR__ . '/../includes/lingue.php';
require __DIR__ . '/../includes/attivazione.php';
require __DIR__ . '/../includes/pannello.php';

/* Il motore di traduzione e la coda: in WordPress li carica mee-lang.php, e il
   pannello li usa per il menu' dei fornitori, per la prova di connessione e per
   la barra di avanzamento. Si caricano DOPO i doppi scritti a mano (il motore
   li trova gia' dichiarati e non li riscrive) e dopo pannello.php. */
require __DIR__ . '/../includes/segmenti.php';
require __DIR__ . '/../includes/traduttore.php';
require __DIR__ . '/../includes/coda.php';

/* Il motore dell'import (includes/import.php). In WordPress lo carica
   mee-lang.php; qui si carica a mano. Si carica anche lettori.php per la
   funzione mee_lang_lettore_chiama() che pannello.php e import.php usano. */
require __DIR__ . '/../includes/import.php';

/* Il tetto delle lingue si pilota da qui, cosi' la prova dell'elenco pieno non
   lascia il filtro acceso sulle prove dopo. */
function mee_lang_licenza_max_lingue() { return $GLOBALS['__max_lingue'] + 1; }

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

/* Il corpo di una funzione PHP, preso dal sorgente. Serve a controllare che il
   gettone e il permesso stiano DENTRO l'azione giusta, non solo da qualche
   parte nel file. */
function mee_lang_prova_corpo_funzione( $sorgente, $nome ) {
	if ( ! preg_match( '/\nfunction\s+' . preg_quote( $nome, '/' ) . '\s*\(/', $sorgente, $trovato, PREG_OFFSET_CAPTURE ) ) {
		return '';
	}
	$da     = (int) $trovato[0][1];
	$lungo  = strlen( $sorgente );
	$fisico = 0;
	for ( $i = $da; $i < $lungo; $i++ ) {
		if ( '{' === $sorgente[ $i ] ) {
			$fisico++;
		} elseif ( '}' === $sorgente[ $i ] ) {
			$fisico--;
			if ( 0 === $fisico ) {
				return substr( $sorgente, $da, $i - $da + 1 );
			}
		}
	}
	return '';
}

/* Uno stato del gruppo normalizzato: la forma nuova (array con 'stato') e la
   forma piana (stringa) valgono uguale, cosi' la prova non si rompe se A sceglie
   una delle due. */
function mee_lang_prova_stato( $stati, $lingua ) {
	$voce = isset( $stati[ $lingua ] ) ? $stati[ $lingua ] : null;
	if ( is_string( $voce ) ) {
		return $voce;
	}
	if ( is_array( $voce ) && isset( $voce['stato'] ) ) {
		return (string) $voce['stato'];
	}
	return '';
}

/* La stessa cosa per l'ID dentro lo stato del gruppo. */
function mee_lang_prova_id( $stati, $lingua ) {
	$voce = isset( $stati[ $lingua ] ) ? $stati[ $lingua ] : null;
	if ( is_array( $voce ) && isset( $voce['id'] ) ) {
		return (int) $voce['id'];
	}
	if ( is_numeric( $voce ) ) {
		return (int) $voce;
	}
	return 0;
}

/* Quante chiamate ha fatto il doppio: dice che il pannello le funzioni di A le
   chiama davvero, invece di ripiegare sempre. */
function mee_lang_prova_chiamate() {
	return (int) $GLOBALS['__chiamate_doppio']['stato'];
}

/* Il doppio di relazioni.php dice se la copia e' vecchia: il pannello deve
   chiamare mee_lang_segna_aggiornata() dopo un aggiornamento riuscito. */
function mee_lang_prova_segni() {
	return (int) $GLOBALS['__chiamate_doppio']['impronta'];
}

/* -------------------------------------------------------------------------
 * Agganci: se il pannello non e' agganciato, non esiste
 * ---------------------------------------------------------------------- */

ok( in_array( 'mee_lang_menu', $GLOBALS['__azioni']['admin_menu'] ?? array(), true ), 'il menu e\' agganciato ad admin_menu' );
ok( in_array( 'mee_lang_asset_pannello', $GLOBALS['__azioni']['admin_enqueue_scripts'] ?? array(), true ), 'css e js sono agganciati al pannello' );
// SOLO-PRO ok( in_array( 'mee_lang_salva_lingue', $GLOBALS['__azioni']['admin_post_mee_lang_salva_lingue'] ?? array(), true ), 'salva lingue risponde ad admin_post' ); /* SOLO-PRO: salva piu' lingue (mee_lang_salva_lingue); nel Free la lingua di traduzione si salva con mee_lang_imposta_lingua_traduzione */
ok( in_array( 'mee_lang_salva_impostazioni', $GLOBALS['__azioni']['admin_post_mee_lang_salva_impostazioni'] ?? array(), true ), 'salva impostazioni risponde ad admin_post' );
ok( in_array( 'mee_lang_traduci_azione', $GLOBALS['__azioni']['admin_post_mee_lang_traduci'] ?? array(), true ), 'traduci risponde ad admin_post' );
ok( in_array( 'mee_lang_traduci_copia_azione', $GLOBALS['__azioni']['admin_post_mee_lang_traduci_copia'] ?? array(), true ), 'la copia completa risponde ad admin_post_mee_lang_traduci_copia' );
ok( in_array( 'mee_lang_aggiorna_azione', $GLOBALS['__azioni']['admin_post_mee_lang_aggiorna'] ?? array(), true ), 'aggiorna foto e impaginazione risponde ad admin_post_mee_lang_aggiorna' );
ok( in_array( 'mee_lang_rifai_azione', $GLOBALS['__azioni']['admin_post_mee_lang_rifai'] ?? array(), true ), 'rifai da capo risponde ad admin_post_mee_lang_rifai' );
ok( in_array( array( dirname( __DIR__ ) . '/mee-lang.php', 'mee_lang_attiva' ), $GLOBALS['__attivazione'], true ), 'l\'attivazione e\' agganciata al file del plugin' );
ok( in_array( array( dirname( __DIR__ ) . '/mee-lang.php', 'mee_lang_disattiva' ), $GLOBALS['__disattiva'], true ), 'la disattivazione e\' agganciata al file del plugin' );

// SOLO-PRO /* -------------------------------------------------------------------------
// SOLO-PRO  * mee_lang_aggiungi_lingua
// SOLO-PRO  * ---------------------------------------------------------------------- */

// SOLO-PRO $GLOBALS['__opzioni'] = array();

// SOLO-PRO ok( mee_lang_aggiungi_lingua( 'de', array( 'en' ) ) === array( 'en', 'de' ), 'aggiunge una lingua all\'elenco' );
// SOLO-PRO ok( mee_lang_aggiungi_lingua( 'de', array( 'en', 'de' ) ) === array( 'en', 'de' ), 'non aggiunge un doppione' );
// SOLO-PRO ok( mee_lang_aggiungi_lingua( 'it', array( 'en' ) ) === array( 'en' ), 'non aggiunge la lingua del sito' );
// SOLO-PRO ok( mee_lang_aggiungi_lingua( 'xx', array( 'en' ) ) === array( 'en' ), 'non aggiunge una lingua inventata (xx)' );
// SOLO-PRO ok( mee_lang_aggiungi_lingua( '', array( 'en' ) ) === array( 'en' ), 'non aggiunge un codice vuoto' );
// SOLO-PRO ok( mee_lang_aggiungi_lingua( '<script>', array( 'en' ) ) === array( 'en' ), 'non aggiunge una stringa sporca (<script>)' );
// SOLO-PRO ok( mee_lang_aggiungi_lingua( 'en<script>', array( 'de' ) ) === array( 'de' ), 'non aggiunge un codice con codice dentro (en<script>)' );
// SOLO-PRO ok( mee_lang_aggiungi_lingua( 'en ', array( 'de' ) ) === array( 'de', 'en' ), 'gli spazi di troppo non fermano una lingua vera (en )' );
// SOLO-PRO ok( mee_lang_aggiungi_lingua( 'EN', array( 'de' ) ) === array( 'de', 'en' ), 'la lingua in maiuscolo entra minuscola (EN => en)' );
// SOLO-PRO ok( mee_lang_aggiungi_lingua( 'DE', array( 'de' ) ) === array( 'de' ), 'il doppione in maiuscolo non entra (DE su de)' );

// SOLO-PRO /* Elenco pieno: il tetto e' 3, l'elenco ha gia' tre lingue. */
// SOLO-PRO $GLOBALS['__max_lingue'] = 3;
// SOLO-PRO ok( mee_lang_aggiungi_lingua( 'es', array( 'en', 'de', 'fr' ) ) === array( 'en', 'de', 'fr' ), 'elenco pieno: la quarta lingua non entra' );
// SOLO-PRO ok( mee_lang_lingue_secondarie() === 3, 'il tetto delle lingue segue la licenza del Pro' );
// SOLO-PRO $GLOBALS['__max_lingue'] = 10;

// SOLO-PRO /* Il percorso con l'option: si chiama con un argomento solo, come dice il
// SOLO-PRO    compito. */
// SOLO-PRO $GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'en' );
// SOLO-PRO ok( mee_lang_aggiungi_lingua( 'de' ) === array( 'en', 'de' ), 'senza elenco esplicito legge quello salvato' );
// SOLO-PRO ok( $GLOBALS['__opzioni']['mee_lang_lingue'] === array( 'en' ), 'la funzione da sola NON scrive sul database' );

// SOLO-PRO /* -------------------------------------------------------------------------
// SOLO-PRO  * mee_lang_togli_lingua
// SOLO-PRO  * ---------------------------------------------------------------------- */

// SOLO-PRO ok( mee_lang_togli_lingua( 'de', array( 'en', 'de', 'fr' ) ) === array( 'en', 'fr' ), 'toglie una lingua presente' );
// SOLO-PRO ok( mee_lang_togli_lingua( 'it', array( 'en', 'it' ) ) === array( 'en', 'it' ), 'non toglie mai la lingua del sito' );
// SOLO-PRO ok( mee_lang_togli_lingua( 'it', array( 'en' ) ) === array( 'en' ), 'chiedere di togliere la lingua del sito non cambia niente' );
// SOLO-PRO ok( mee_lang_togli_lingua( 'de', array( 'en', 'fr' ) ) === array( 'en', 'fr' ), 'togliere una lingua che non c\'e\' non cambia niente' );
// SOLO-PRO ok( mee_lang_togli_lingua( 'DE', array( 'en', 'de' ) ) === array( 'en' ), 'toglie anche se il codice e\' scritto in maiuscolo' );

// SOLO-PRO $GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'en', 'de' );
// SOLO-PRO ok( mee_lang_togli_lingua( 'en' ) === array( 'de' ), 'senza elenco esplicito legge quello salvato' );

// SOLO-PRO /* -------------------------------------------------------------------------
// SOLO-PRO  * mee_lang_lingue_per_il_pannello
// SOLO-PRO  * ---------------------------------------------------------------------- */

// SOLO-PRO $GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'de', 'en' );
// SOLO-PRO $righe = mee_lang_lingue_per_il_pannello();
// SOLO-PRO ok( isset( $righe[0] ) && $righe[0]['codice'] === 'it', 'la prima riga e\' la lingua del sito' );
// SOLO-PRO ok( isset( $righe[0] ) && $righe[0]['e_base'] === true, 'solo la prima riga ha e_base a true' );
// SOLO-PRO ok( isset( $righe[0] ) && $righe[0]['nome'] === 'Italiano', 'la lingua del sito si chiama Italiano' );
// SOLO-PRO ok( count( $righe ) === 3, 'le righe sono la lingua del sito piu\' quelle aggiunte' );

// SOLO-PRO $nomi  = array();
// SOLO-PRO $e_base = array();
// SOLO-PRO foreach ( $righe as $riga ) {
// SOLO-PRO 	$nomi[ $riga['codice'] ]  = $riga['nome'];
// SOLO-PRO 	$e_base[ $riga['codice'] ] = $riga['e_base'];
// SOLO-PRO }
// SOLO-PRO ok( ( $nomi['de'] ?? '' ) === 'Tedesco', 'il tedesco si chiama Tedesco, non German' );
// SOLO-PRO ok( ( $nomi['en'] ?? '' ) === 'Inglese', 'l\'inglese si chiama English' );
// SOLO-PRO ok( ( $e_base['de'] ?? true ) === false && ( $e_base['en'] ?? true ) === false, 'le lingue aggiunte non sono la lingua del sito' );

$da_aggiungere = mee_lang_lingue_da_aggiungere();
// SOLO-PRO ok( ! isset( $da_aggiungere['it'] ), 'la lingua del sito non compare fra quelle da aggiungere' ); /* SOLO-PRO: elenco di due o piu' lingue aggiunte */
// SOLO-PRO ok( ! isset( $da_aggiungere['de'] ) && ! isset( $da_aggiungere['en'] ), 'le lingue gia\' attive non compaiono fra quelle da aggiungere' ); /* SOLO-PRO: elenco di due o piu' lingue aggiunte */
ok( ( $da_aggiungere['fr'] ?? '' ) === 'Francese', 'le lingue disponibili arrivano col nome nativo' );

/* -------------------------------------------------------------------------
 * Schede, parametri e messaggi
 * ---------------------------------------------------------------------- */

$schede = mee_lang_schede();
ok( array_keys( $schede ) === array( 'importa', 'lingue', 'traduci', 'negozio', 'seo', 'impostazioni' ), 'le schede sono sei e nell\'ordine giusto (Importa prima, come ordine del titolare dell\'8/11)' );

$_GET = array();
ok( mee_lang_scheda_corrente() === 'importa', 'senza niente nell\'indirizzo si apre la scheda Import' );

$_GET = array( 'scheda' => 'impostazioni' );
ok( mee_lang_scheda_corrente() === 'impostazioni', 'la scheda chiesta si apre' );

$_GET = array( 'scheda' => 'inventata' );
ok( mee_lang_scheda_corrente() === 'importa', 'una scheda inventata riporta a Import' );

$_GET = array( 'scheda' => '<script>alert(1)</script>' );
ok( mee_lang_scheda_corrente() === 'importa', 'una scheda sporca riporta a Import' );

$_GET = array( 'mee_lang_esito' => 'aggiunta' );
ok( mee_lang_esito_corrente() === 'aggiunta', 'un esito nostro si mostra' );

$_GET = array( 'mee_lang_esito' => '<script>alert(1)</script>' );
ok( mee_lang_esito_corrente() === '', 'un esito inventato non stampa niente' );

$_GET = array( 'mee_lang_esito' => 'tradotta', 'mee_lang_quante' => '4' );
ok( mee_lang_quante_creazioni() === 4, 'il numero delle copie create si legge dall\'indirizzo' );
$_GET = array();

/* -------------------------------------------------------------------------
 * Servizio di traduzione e tipi di contenuto
 * ---------------------------------------------------------------------- */

$GLOBALS['__opzioni']['mee_lang_fornitore'] = 'deepl';
ok( mee_lang_servizio_scelto() === 'deepl', 'il servizio scelto si legge dall\'option' );

$GLOBALS['__opzioni']['mee_lang_fornitore'] = 'pippo';
ok( mee_lang_servizio_scelto() === 'manuale', 'un servizio inventato torna al lavoro a mano' );

$GLOBALS['__opzioni'] = array();
ok( mee_lang_servizio_scelto() === 'manuale', 'senza scelte si parte dal lavoro a mano' );

$tipi = mee_lang_tipi_contenuto();
ok( isset( $tipi['page'], $tipi['post'] ), 'Pagine e Articoli ci sono sempre' );
ok( ! isset( $tipi['product'] ), 'senza WooCommerce i Prodotti non compaiono' );
ok( mee_lang_tipo_contenuto_valido( 'inventato' ) === 'page', 'un tipo inventato diventa Pagine' );

/* WooCommerce attivo: i Prodotti compaiono. */
add_filter( 'mee_lang_woocommerce_attivo', function ( $attivo ) { return true; } );
$tipi = mee_lang_tipi_contenuto();
ok( isset( $tipi['product'] ) && $tipi['product']['nome'] === 'Products', 'con WooCommerce attivo compaiono i Prodotti' );
ok( mee_lang_tipo_contenuto_valido( 'product' ) === 'product', 'con WooCommerce attivo anche i Prodotti si possono tradurre' );
$GLOBALS['__filtri']['mee_lang_woocommerce_attivo'] = array();

/* -------------------------------------------------------------------------
 * Percentuale della barra
 * ---------------------------------------------------------------------- */

ok( mee_lang_percentuale( 3, 12 ) === 25, '3 su 12 e\' il 25 per cento' );
ok( mee_lang_percentuale( 0, 0 ) === 0, 'senza contenuti la barra e\' a zero, non si divide per zero' );
ok( mee_lang_percentuale( 12, 12 ) === 100, 'tutto tradotto: barra piena' );
ok( mee_lang_percentuale( 20, 12 ) === 100, 'piu\' tradotte che contenuti non sfonda la barra' );

/* -------------------------------------------------------------------------
 * Attivazione, disattivazione, versione
 * ---------------------------------------------------------------------- */

$GLOBALS['__opzioni'] = array();
mee_lang_attiva();
ok( get_option( 'mee_lang_version' ) === MEE_LANG_VERSION, 'l\'attivazione scrive la versione' );
ok( get_option( 'mee_lang_lingue' ) === array(), 'l\'attivazione crea l\'elenco lingue vuoto' );

$GLOBALS['__opzioni'] = array();
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'de' );
mee_lang_attiva();
ok( get_option( 'mee_lang_lingue' ) === array( 'de' ), 'l\'attivazione NON cancella le lingue gia\' scelte' );

$GLOBALS['__opzioni'] = array();
ok( mee_lang_versione_installata() === '', 'senza option la versione installata e\' vuota' );
ok( mee_lang_aggiorna_se_serve() === true, 'versione diversa: si aggiorna' );
ok( get_option( 'mee_lang_version' ) === MEE_LANG_VERSION, 'dopo l\'aggiornamento la versione e\' quella giusta' );
ok( mee_lang_aggiorna_se_serve() === false, 'versione uguale: non si tocca piu\' niente' );

$GLOBALS['__opzioni']['mee_lang_version'] = '0.0.1';
ok( mee_lang_versione_installata() === '0.0.1', 'la versione installata si legge' );
mee_lang_disattiva();
ok( $GLOBALS['__opzioni']['mee_lang_version'] === '0.0.1', 'la disattivazione non cancella niente' );

/* -------------------------------------------------------------------------
 * Cosa si cancella alla disinstallazione
 * ---------------------------------------------------------------------- */

$cancella = mee_lang_cosa_si_cancella();
$voci     = array();
foreach ( array( 'opzioni', 'transient' ) as $gruppo ) {
	ok( isset( $cancella[ $gruppo ] ) && is_array( $cancella[ $gruppo ] ), "l'elenco ha il gruppo $gruppo" );
	foreach ( (array) ( $cancella[ $gruppo ] ?? array() ) as $voce ) {
		$voci[] = $voce;
	}
}

ok( in_array( 'mee_lang_lingue', $voci, true ), 'si cancella l\'option delle lingue' );
ok( in_array( 'mee_lang_version', $voci, true ), 'si cancella l\'option della versione' );
ok( in_array( 'mee_lang_fornitore', $voci, true ) && in_array( 'mee_lang_chiave_api', $voci, true ), 'si cancellano le impostazioni del servizio e della chiave' );
ok( in_array( 'mee_lang_woocommerce', $voci, true ), 'si cancella l\'interruttore di WooCommerce' );

$transient = (array) ( $cancella['transient'] ?? array() );
$storti    = array();
foreach ( $transient as $voce ) {
	if ( 0 !== strpos( (string) $voce, 'mee_lang_' ) ) {
		$storti[] = $voce;
	}
}
ok( array() === $storti, 'i transient da cancellare sono solo i nostri (' . implode( ',', $storti ) . ')' );

$sospetti = array();
foreach ( $voci as $voce ) {
	if ( preg_match( '/post|meta|elementor|thumbnail|attachment/i', (string) $voce ) ) {
		$sospetti[] = $voce;
	}
}
ok( array() === $sospetti, 'niente che riguardi i post o i loro meta (' . implode( ',', $sospetti ) . ')' );
ok( ! in_array( 'mee_lang', $voci, true ), 'il meta mee_lang dei post NON si cancella' );
ok( ! in_array( 'mee_lang_base', $voci, true ), 'il meta mee_lang_base dei post NON si cancella' );
ok( ! in_array( 'mee_lang_gruppo', $voci, true ), 'il meta mee_lang_gruppo dei post NON si cancella' );

/* -------------------------------------------------------------------------
 * Css e js: solo sulla nostra pagina
 * ---------------------------------------------------------------------- */

$GLOBALS['__asset'] = array( 'style' => array(), 'script' => array(), 'localize' => array() );
$_GET   = array( 'page' => 'altra-pagina' );
mee_lang_asset_pannello( 'toplevel_page_altra' );
ok( count( $GLOBALS['__asset']['style'] ) === 0 && count( $GLOBALS['__asset']['script'] ) === 0, 'su un\'altra pagina di amministrazione non si carica niente' );

$_GET = array( 'page' => 'mee-lang' );
mee_lang_asset_pannello( 'toplevel_page_mee-lang' );
/* [9/10/2026] Non piu' "esattamente uno": alla stanza servono anche il
   foglio e il JavaScript del contesto visivo (contesto.css, contesto.js).
   Il contratto vero non e' il numero, e' che ci siano QUELLI del pannello:
   il numero lo puo' cambiare chi aggiunge un pezzo, e allora la prova
   diventa un ostacolo invece di una rete. */
$stili   = array();
$script  = array();
foreach ( $GLOBALS['__asset']['style'] as $una ) { $stili[] = (string) ( $una[1] ?? '' ); }
foreach ( $GLOBALS['__asset']['script'] as $uno ) { $script[] = (string) ( $uno[1] ?? '' ); }
ok( count( $stili ) >= 1, 'sulla nostra pagina si carica il foglio di stile' );
ok( count( $script ) >= 1, 'sulla nostra pagina si carica il JavaScript' );
ok( count( $GLOBALS['__asset']['localize'] ) === 1, 'i messaggi del JavaScript arrivano da wp_localize_script' );
$trovato_css = false;
foreach ( $stili as $uno ) { if ( false !== strpos( $uno, 'assets/css/pannello.css' ) ) { $trovato_css = true; } }
ok( $trovato_css, 'fra i fogli caricati c\'e\' quello del pannello' );
$trovato_js = false;
foreach ( $script as $uno ) { if ( false !== strpos( $uno, 'assets/js/pannello.js' ) ) { $trovato_js = true; } }
ok( $trovato_js, 'fra i JavaScript caricati c\'e\' quello del pannello' );

$messaggi_js = $GLOBALS['__asset']['localize'][0][2] ?? array();
ok( isset( $messaggi_js['confermaRemove'] ) && '' !== $messaggi_js['confermaRemove'], 'la conferma per togliere una lingua e\' tradotta e passata al JavaScript' );
ok( isset( $messaggi_js['nessunRisultato'] ) && '' !== $messaggi_js['nessunRisultato'], 'il messaggio "nessun contenuto" e\' tradotto e passato al JavaScript' );

/* -------------------------------------------------------------------------
 * Le tre schede si disegnano (prova di fumo: non si guarda l'HTML, si guarda
 * che non muoiano e che le cose importanti ci siano)
 * ---------------------------------------------------------------------- */

/* [free-bilingue] La lingua di traduzione del Free e' una sola, tenuta
   nell'option mee_lang_lingua_traduzione (non piu' nell'elenco mee_lang_lingue
   del Pro). La lingua del sito e' it: qui si traduce verso il tedesco. */
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'de';
$GLOBALS['__opzioni']['mee_lang_lingue']            = array( 'de' );
$_GET = array();

$primo             = new stdClass();
$primo->ID         = 7;
$primo->post_title = 'Chi siamo';
$primo->post_status = 'publish';
$secondo             = new stdClass();
$secondo->ID         = 8;
$secondo->post_title = 'Contatti';
$secondo->post_status = 'publish';
$GLOBALS['__post_finti'] = array( $primo, $secondo );

ob_start();
mee_lang_stampa_linguette( 'lingue' );
$html = ob_get_clean();
ok( strpos( $html, 'nav-tab-wrapper' ) !== false, 'le linguette si disegnano con la classe nativa di WordPress' );
ok( strpos( $html, 'Languages' ) !== false && strpos( $html, 'Translate' ) !== false && strpos( $html, 'Shop' ) !== false && strpos( $html, 'SEO' ) !== false && strpos( $html, 'Import' ) !== false && strpos( $html, 'Settings' ) !== false, 'le sei schede sono tutte nel menu, Negozio compresa' );

ob_start();
mee_lang_vista_lingue();
$html = ob_get_clean();
ok( strpos( $html, 'The site language is' ) !== false, 'la scheda Lingue dice in chiaro qual e\' la lingua del sito' );
ok( strpos( $html, 'Tedesco' ) !== false, 'la scheda Lingue mostra il nome nativo della lingua aggiunta' );
ok( strpos( $html, 'site language' ) !== false, 'la lingua del sito ha la sua etichetta' );
ok( strpos( $html, 'Remove' ) !== false, 'sulla lingua aggiunta c\'e\' il pulsante Togli' );
/* [free-bilingue] Con una lingua di traduzione gia' scelta il pulsante grande
   dice "Change language"; senza, "Add language". Il contratto vero e' che il
   pulsante grande ci sia. */
ok( strpos( $html, 'Add language' ) !== false || strpos( $html, 'Change language' ) !== false, 'c\'e\' il pulsante grande per aggiungere una lingua' );
ok( strpos( $html, 'mee-lang-bottone-grande' ) !== false, 'il pulsante della lingua di traduzione e\' quello grande' );
ok( strpos( $html, 'Italiano' ) !== false, 'la lingua del sito si legge col suo nome (Italiano)' );

ob_start();
mee_lang_vista_traduci();
$html = ob_get_clean();
ok( strpos( $html, 'Translate now' ) !== false, 'la scheda Traduci ha il pulsante grande' );
ok( strpos( $html, 'translated into Tedesco' ) !== false, 'la scheda Traduci conta i contenuti e li dice in chiaro' );
ok( strpos( $html, 'Chi siamo' ) !== false && strpos( $html, 'Contatti' ) !== false, 'la scheda Traduci elenca i contenuti trovati' );
ok( strpos( $html, 'mee-lang-cerca' ) !== false, 'la scheda Traduci ha la casella di ricerca' );
ok( strpos( $html, 'name="_wpnonce"' ) !== false, 'ogni azione della scheda Traduci porta il gettone di sicurezza' );

ob_start();
mee_lang_vista_impostazioni();
$html = ob_get_clean();
ok( strpos( $html, 'Your API key' ) !== false, 'la scheda Impostazioni chiede la chiave' );
ok( strpos( $html, 'stays on your site' ) !== false, 'la scheda Impostazioni dice che la chiave resta sul sito' );
ok( strpos( $html, 'Test the connection' ) !== false, 'la scheda Impostazioni ha il pulsante per provare la connessione' );
ok( strpos( $html, 'Active languages: 2' ) !== false, 'in fondo alle Impostazioni c\'e\' versione e quante lingue sono attive' );
ok( strpos( $html, 'WooCommerce' ) === false, 'senza WooCommerce l\'interruttore del negozio non compare' );

/* -------------------------------------------------------------------------
 * File veri: css, js e i due file PHP del pannello
 * ---------------------------------------------------------------------- */

ok( is_file( __DIR__ . '/../assets/css/pannello.css' ), 'il foglio di stile esiste davvero' );
ok( is_file( __DIR__ . '/../assets/js/pannello.js' ), 'il JavaScript esiste davvero' );

/* I commenti si tolgono prima di guardare: in un commento la parola
   "!important" o "suppress_filters" puo' stare (e nella riga qui sotto c'e'
   scritto perche'), in una regola no. */
$css = (string) file_get_contents( __DIR__ . '/../assets/css/pannello.css' );
$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
ok( strpos( $css, '!important' ) === false, 'nel css non c\'e\' nessun !important' );
ok( strpos( $css, '.mee-lang-' ) !== false, 'il css usa il prefisso .mee-lang-' );

/* Il css non deve toccare le classi di WordPress. Si guardano le selettrici
   VERE, non le parole dentro un'altra parola: `.mee-lang-linguetta.nav-tab-active`
   e' una selettrice composta che comincia con `.mee-lang-`, e basta quella a
   tenere la regola dentro il nostro perimetro (l'avviso vuole la linguetta
   aperta sottolineata, quindi la classe di stato di WordPress si legge).
   `.button` e `.nav-tab` da soli invece sarebbero regole su tutto wp-admin. */
$classi_wp = array( '.button', '.nav-tab', '.widefat', '.form-table', '.notice', '.wrap', '.screen-reader-text', '.button-primary' );
$toccate   = array();
foreach ( $classi_wp as $classe_wp ) {
	$motivo = '/' . preg_quote( $classe_wp, '/' ) . '(?![a-z0-9_\-])/i';
	if ( preg_match( $motivo, $css ) ) {
		$toccate[] = $classe_wp;
	}
}
ok( array() === $toccate, 'il css non tocca le classi di WordPress (' . implode( ',', $toccate ) . ')' );

$piccoli = array();
if ( preg_match_all( '/font-size:\s*(\d+)px/', $css, $trovati ) ) {
	foreach ( $trovati[1] as $px ) {
		if ( (int) $px < 15 ) {
			$piccoli[] = $px;
		}
	}
}
ok( array() === $piccoli, 'nessun testo sotto i 15px (' . implode( ',', $piccoli ) . 'px)' );

$bassi = array();
if ( preg_match_all( '/min-height:\s*(\d+)px/', $css, $trovati ) ) {
	foreach ( $trovati[1] as $px ) {
		if ( (int) $px < 40 ) {
			$bassi[] = $px;
		}
	}
}
ok( array() === $bassi, 'nessun bottone sotto i 40px (' . implode( ',', $bassi ) . 'px)' );

$js = (string) file_get_contents( __DIR__ . '/../assets/js/pannello.js' );
ok( strpos( $js, 'jquery' ) === false && strpos( $js, '$(' ) === false, 'il JavaScript non usa jQuery' );
ok( strpos( $js, 'mee-lang-cerca' ) !== false, 'il JavaScript filtra l\'elenco dei contenuti' );

$php = (string) file_get_contents( __DIR__ . '/../includes/pannello.php' );

/* Ogni aggancio che il JavaScript cerca deve esistere davvero nel pannello:
   un id cambiato da una parte sola zittisce il filtro o la conferma senza che
   nessuno se ne accorga. */
$agganci  = array( 'mee-lang-cerca', 'mee-lang-contenuti', 'mee-lang-nessuno', 'data-mee-lang-conferma' );
$mancanti = array();
foreach ( $agganci as $aggancio ) {
	if ( strpos( $js, $aggancio ) !== false && strpos( $php, $aggancio ) === false ) {
		$mancanti[] = $aggancio;
	}
}
ok( array() === $mancanti, 'ogni aggancio del JavaScript esiste nel pannello (' . implode( ',', $mancanti ) . ')' );

/* =========================================================================
 * PROVE NUOVE DEL SECONDO GIRO
 * 1. lo stato della copia (pastiglia giusta, e niente morte se la funzione di
 *    relazioni.php non c'e' ancora);
 * 2. la pastiglia gialla "da aggiornare" e i suoi due bottoni;
 * 3. la fascia gialla in cima;
 * 4. le tre azioni nuove (aggancio, gettone, permesso);
 * 5. i messaggi di esito.
 * ====================================================================== */

echo "\n--- lo stato della copia (mee_lang_stato_gruppo) ---\n";

/* La lingua del sito e' l'italiano, le attive sono de e fr: e' il mondo delle
   prove qui sotto. */
$GLOBALS['__opzioni'] = array( 'mee_lang_lingue' => array( 'de', 'fr' ) );

/* Il doppio di relazioni.php chiama la sua funzione: se il pannello non la
   chiamasse mai, queste prove non avrebbero senso. */
$prima = mee_lang_prova_chiamate();
mee_lang_stato_della_copia( 100, 'en' );
ok( mee_lang_prova_chiamate() > $prima, 'il pannello chiama mee_lang_stato_gruppo() per decidere la pastiglia' );

/* La copia a posto: verde. */
ok( mee_lang_stato_della_copia( 201, 'de' ) === 'ok', 'la copia a posto si legge "ok"' );

/* La copia vecchia: gialla. */
ok( mee_lang_stato_della_copia( 100, 'de' ) === 'da_aggiornare', 'la copia vecchia si legge "da_aggiornare"' );
ok( mee_lang_stato_della_copia( 100, 'fr' ) === 'assente', 'una lingua senza copia si legge "assente"' );
ok( mee_lang_stato_della_copia( 0, 'de' ) === 'assente', 'senza ID lo stato e\' "assente", non si chiama nessuno' );

/* Il caso che conta davvero: mee_lang_stato_gruppo() torna una cosa storta (o
   non torna proprio): il pannello non deve morire, deve ricadere sul "c'e' la
   copia, quindi e' a posto" di prima. */
$ricordato = $GLOBALS['__stati_finti'];

/* mee_lang_stato_gruppo() torna un array vuoto o una cosa di forma inventata:
   il pannello non deve morire. Si guarda che risponda uno dei due stati buoni,
   senza pretendere quale: con la copia presente deve dire che la copia c'e'. */
$GLOBALS['__stati_finti'] = array();
mee_lang_doppio_prepara( $ricordato );
ok( in_array( mee_lang_stato_della_copia( 100, 'de' ), array( 'ok', 'da_aggiornare' ), true ), 'se lo stato del gruppo non dice niente non si muore e la copia resta visibile' );

$GLOBALS['__stati_finti'] = array( 100 => array( 'de' => 'storto' ) );
mee_lang_doppio_prepara( $ricordato );
ok( in_array( mee_lang_stato_della_copia( 100, 'de' ), array( 'ok', 'da_aggiornare' ), true ), 'uno stato con una forma inventata non fa morire il pannello' );

/* La prova del ripiego vero e' nel sotto-processo qui sotto, dove
   mee_lang_stato_gruppo() NON esiste: li' il pannello deve tornare al
   comportamento di prima, senza morire. */

/* Il doppio si rimette come prima. */
$GLOBALS['__stati_finti'] = $ricordato;
mee_lang_doppio_prepara();

/* Il percorso di ripiego vero: la prova lanciata con --senza-doppio non ha
   mee_lang_stato_gruppo() per niente. Il pannello deve disegnare lo stesso la
   riga, con la pastiglia di prima. E' il caso "A non ha ancora scritto la
   funzione". */
$sorgente_prova = __DIR__ . '/pannello-relazioni-doppio.php';
$riga_furba     = "<?php\n"
	. "define( 'ABSPATH', __DIR__ . '/' );\n"
	. "\$GLOBALS['__opzioni'] = array( 'mee_lang_lingue' => array( 'de' ) );\n"
	. "function sanitize_key( \$k ) { return preg_replace( '/[^a-z0-9_\\-]/', '', strtolower( (string) \$k ) ); }\n"
	. "function sanitize_text_field( \$t ) { return trim( (string) \$t ); }\n"
	. "function esc_html( \$t ) { return (string) \$t; }\n"
	. "function esc_attr( \$t ) { return (string) \$t; }\n"
	. "function esc_url( \$t ) { return (string) \$t; }\n"
	. "function esc_html__( \$t, \$d = null ) { return (string) \$t; }\n"
	. "function esc_attr__( \$t, \$d = null ) { return (string) \$t; }\n"
	. "function __( \$t, \$d = null ) { return (string) \$t; }\n"
	. "function _n( \$u, \$m, \$n, \$d = null ) { return ( 1 === (int) \$n ) ? \$u : \$m; }\n"
	. "function _x( \$t, \$c, \$d = null ) { return (string) \$t; }\n"
	. "function get_locale() { return 'it_IT'; }\n"
	. "function get_option( \$n, \$r = false ) { return array_key_exists( \$n, \$GLOBALS['__opzioni'] ) ? \$GLOBALS['__opzioni'][ \$n ] : \$r; }\n"
	. "function apply_filters( \$g, \$v ) { return \$v; }\n"
	. "function add_filter( \$g, \$c, \$p = 10, \$a = 1 ) { return true; }\n"
	. "function add_action( \$g, \$c, \$p = 10, \$a = 1 ) { return true; }\n"
	. "function has_filter( \$g, \$c = false ) { return false; }\n"
	. "function get_post_type( \$id ) { return 'page'; }\n"
	. "function get_post_status( \$id ) { return 'publish'; }\n"
	. "function get_post_meta( \$id, \$k = '', \$s = false ) { return ''; }\n"
	. "function admin_url( \$p = '' ) { return 'https://sito.test/wp-admin/' . ltrim( (string) \$p, '/' ); }\n"
	. "function add_query_arg( \$a, \$u = '' ) { return \$u . '?' . http_build_query( (array) \$a ); }\n"
	. "require __DIR__ . '/../includes/lingue.php';\n"
	. "require __DIR__ . '/../includes/pannello.php';\n"
	. "echo function_exists( 'mee_lang_stato_gruppo' ) ? 'C_E' : 'NON_C_E';\n"
	. "echo '|';\n"
	. "echo mee_lang_stato_della_copia( 7, 'de' );\n";
$file_furbo  = __DIR__ . '/pannello-senza-stato.tmp.php';
$scritto     = (bool) file_put_contents( $file_furbo, $riga_furba );
$uscita      = $scritto ? (string) shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $file_furbo ) . ' 2>&1' ) : '';
@unlink( $file_furbo ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- file temporaneo della prova
$uscita_pulita = trim( (string) preg_replace( '/\s+/', ' ', $uscita ) );
ok( in_array( $uscita_pulita, array( 'C_E|assente', 'NON_C_E|assente' ), true ), 'in un WordPress senza mee_lang_stato_gruppo() il pannello non muore e risponde "assente" (' . $uscita_pulita . ')' );

echo "\n--- la pastiglia gialla e i due bottoni ---\n";

/* [free-bilingue] La lingua di traduzione del Free e' una sola, tenuta in
   mee_lang_lingua_traduzione: senza, $a non e' valida e la scheda Traduci
   mostrerebbe solo l'invito ad aggiungere una lingua. */
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'de';
$_GET = array( 'scheda' => 'traduci', 'a' => 'de' );
$contenuti = array(
	(object) array( 'ID' => 100, 'post_title' => 'Chi siamo', 'post_status' => 'publish' ),
	(object) array( 'ID' => 8, 'post_title' => 'Contatti', 'post_status' => 'publish' ),
);
$GLOBALS['__post_finti'] = $contenuti;

ob_start();
mee_lang_vista_traduci();
$html = ob_get_clean();

ok( strpos( $html, 'to update' ) !== false, 'la pastiglia gialla "da aggiornare" compare quando lo stato e\' da_aggiornare' );
ok( strpos( $html, 'Update photos and layout' ) !== false, 'accanto alla copia vecchia c\'e\' il bottone dell\'aggiornamento sicuro' );
ok( strpos( $html, 'Redo from scratch' ) !== false, 'accanto alla copia vecchia c\'e\' il bottone "Rifai da capo"' );
ok( strpos( $html, 'value="mee_lang_aggiorna"' ) !== false && strpos( $html, 'value="mee_lang_rifai"' ) !== false, 'i due bottoni vanno alle azioni giuste' );
ok( strpos( $html, 'name="mee_lang_post" value="201"' ) !== false, 'i due bottoni lavorano sulla COPIA (201), non sull\'originale' );
ok( strpos( $html, 'value="nonce-mee_lang_aggiorna"' ) !== false && strpos( $html, 'value="nonce-mee_lang_rifai"' ) !== false, 'i due bottoni nuovi portano il loro gettone' );
ok( substr_count( $html, 'data-mee-lang-conferma' ) >= 1, 'il bottone che distrugge la traduzione chiede conferma al JavaScript' );

/* La copia a posto: pastiglia verde "aggiornata" e NIENTE bottoni. */
$GLOBALS['__post_finti'] = array( (object) array( 'ID' => 201, 'post_title' => 'Sorella a posto', 'post_status' => 'publish' ) );
ob_start();
mee_lang_vista_traduci();
$html = ob_get_clean();
ok( strpos( $html, 'updated' ) !== false, 'la copia a posto porta la pastiglia verde "aggiornata"' );
ok( strpos( $html, 'to update' ) === false, 'sulla copia a posto NON compare la pastiglia gialla' );
ok( strpos( $html, 'Redo from scratch' ) === false, 'sulla copia a posto non ci sono i bottoni dell\'aggiornamento' );

/* La lingua senza copia: il bottone "Traduci". */
$GLOBALS['__post_finti'] = array( (object) array( 'ID' => 8, 'post_title' => 'Contatti', 'post_status' => 'publish' ) );
ob_start();
mee_lang_vista_traduci();
$html = ob_get_clean();
if ( function_exists( 'mee_lang_crea_traduzione' ) ) {
	ok( strpos( $html, 'value="mee_lang_traduci_copia"' ) !== false, 'la riga senza copia porta il bottone "Traduci" (copia completa)' );
	ok( strpos( $html, 'value="nonce-mee_lang_traduci_copia"' ) !== false, 'il bottone "Traduci" porta il suo gettone' );
} else {
	/* Senza la funzione di scrittura il pannello non promette niente: dice che
	   la copia manca. E' il ripiego di prima, e deve restare in piedi. */
	ok( strpos( $html, 'to translate' ) !== false, 'senza la funzione di scrittura la riga dice "da tradurre" invece di promettere il bottone' );
	ok( strpos( $html, 'value="mee_lang_traduci_copia"' ) === false, 'senza la funzione di scrittura il bottone "Traduci" non compare' );
}

echo "\n--- la fascia gialla in cima ---\n";

ob_start();
mee_lang_avviso_da_aggiornare();
$html = ob_get_clean();
ok( strpos( $html, 'You have 1 page to update' ) !== false, 'la fascia dice quante pagine in tutto, al singolare' );
ok( strpos( $html, 'Tedesco' ) !== false, 'la fascia dice in quale lingua (Tedesco)' );
ok( strpos( $html, 'See which' ) !== false, 'la fascia ha il bottone "Vedi quali"' );
ok( strpos( $html, 'scheda=traduci' ) !== false, 'il bottone "Vedi quali" porta alla scheda Traduci' );
ok( strpos( $html, 'notice-warning' ) !== false && strpos( $html, 'mee-lang-avviso' ) !== false, 'la fascia e\' gialla (promemoria), non rossa (errore)' );

/* Plurale e piu' lingue: "Hai 4 pagine da aggiornare in Tedesco, 1 in Francese." */
$GLOBALS['__copie_vecchie'] = array( 'de', 'de', 'de', 'de', 'fr' );
ob_start();
mee_lang_avviso_da_aggiornare();
$html = ob_get_clean();
ok( strpos( $html, 'You have 5 pages to update' ) !== false, 'con piu\' pagine la fascia usa il plurale e somma tutte le lingue' );
ok( strpos( $html, '4 in Tedesco' ) !== false && strpos( $html, '1 in Fran' ) !== false, 'la fascia elenca il numero per ogni lingua' );

/* Niente da aggiornare: la fascia non si vede. */
$GLOBALS['__copie_vecchie'] = array();
ob_start();
mee_lang_avviso_da_aggiornare();
$html = ob_get_clean();
ok( '' === trim( $html ), 'senza niente da aggiornare la fascia non si vede (niente spam)' );

$GLOBALS['__copie_vecchie'] = array( 'de' );

/* Il testo e' scritto con parole povere: niente "sincronizza", niente gergo. */
$gergo = array( 'sincronizz', 'WPML', 'hreflang', 'impronta', 'sorgente' );
$trovato_gergo = array();
$avviso_php    = mee_lang_prova_corpo_funzione( (string) file_get_contents( __DIR__ . '/../includes/pannello.php' ), 'mee_lang_avviso_da_aggiornare' );
foreach ( $gergo as $parola ) {
	if ( false !== stripos( $avviso_php, $parola ) ) {
		$trovato_gergo[] = $parola;
	}
}
ok( array() === $trovato_gergo, 'la fascia parla semplice, senza gergo (' . implode( ',', $trovato_gergo ) . ')' );

echo "\n--- testata: nome e pastiglie delle lingue ---\n";

ob_start();
mee_lang_testata( 'lingue' );
$html = ob_get_clean();
ok( strpos( $html, 'mee-lang-testata' ) !== false, 'la testata della proposta B si disegna' );
ok( strpos( $html, '>it<' ) !== false && strpos( $html, '>de<' ) !== false, 'la testata porta una pastiglia per ogni lingua attiva (IT, DE)' );
// SOLO-PRO ok( strpos( $html, '>fr<' ) !== false, 'anche il francese attivo ha la sua pastiglia' ); /* SOLO-PRO: tre o piu' lingue attive */
// SOLO-PRO ok( substr_count( $html, 'mee-lang-linguetta-lingua' ) >= 3, 'la testata mostra TUTTE le lingue attive, una per pastiglia' ); /* SOLO-PRO: tre o piu' lingue attive */
ok( strpos( $html, 'mee-lang-linguetta-base' ) !== false, 'la lingua del sito e\' marcata nella testata' );
ok( strpos( $html, 'nav-tab-wrapper' ) !== false, 'le quattro linguette restano quelle di WordPress' );
ok( strpos( $html, 'aria-current="page"' ) !== false, 'la scheda aperta e\' marcata anche per i lettori di schermo' );

/* La pagina vera chiama testata e avviso: se qualcuno le stacca, il vestito
   sparisce senza che nessuna prova se ne accorga. */
$pagina_php = mee_lang_prova_corpo_funzione( (string) file_get_contents( __DIR__ . '/../includes/pannello.php' ), 'mee_lang_page_pannello' );
ok( strpos( $pagina_php, 'mee_lang_testata' ) !== false, 'la pagina del pannello disegna la testata' );
ok( strpos( $pagina_php, 'mee_lang_avviso_da_aggiornare' ) !== false, 'la pagina del pannello mette la fascia su TUTTE le schede' );

/* Le pastiglie arrivano anche dal lato PHP. */
ok( mee_lang_sigla( 'de' ) === 'de', 'la sigla di una lingua e\' di due lettere minuscole' );
ok( mee_lang_sigla( 'pt-br' ) === 'pt', 'una variante regionale resta corta nella pastiglia' );
ok( mee_lang_sigla( '' ) === '', 'senza codice non si inventa una sigla' );

echo "\n--- le tre azioni nuove: aggancio, gettone, permesso ---\n";

$sorgente = (string) file_get_contents( __DIR__ . '/../includes/pannello.php' );
$azioni   = array(
	'mee_lang_traduci_copia_azione' => 'mee_lang_traduci_copia',
	'mee_lang_aggiorna_azione'      => 'mee_lang_aggiorna',
	'mee_lang_rifai_azione'         => 'mee_lang_rifai',
);
foreach ( $azioni as $funzione => $azione ) {
	$corpo = mee_lang_prova_corpo_funzione( $sorgente, $funzione );
	ok( '' !== $corpo, "l'azione $azione ha la sua funzione ($funzione)" );
	ok( strpos( $corpo, "check_admin_referer( '$azione' )" ) !== false, "l'azione $azione controlla il suo gettone" );
	ok( strpos( $corpo, "current_user_can( 'manage_options' )" ) !== false, "l'azione $azione controlla il permesso" );
}

/* Il gettone si controlla DAVVERO, non solo sulla carta: senza il campo del
   gettone l'azione non deve arrivare a scrivere niente. */
$GLOBALS['__puo']      = false;
$GLOBALS['__redirect'] = array();
$bloccata              = '';
$_POST                 = array( 'action' => 'mee_lang_rifai', 'mee_lang_post' => 201 );
try {
	mee_lang_rifai_azione();
	$bloccata = 'nessun blocco';
} catch ( RuntimeException $e ) {
	$bloccata = $e->getMessage();
}
ok( false !== strpos( $bloccata, 'wp_die' ), 'senza permesso l\'azione "Rifai da capo" si ferma subito (' . $bloccata . ')' );
ok( array() === $GLOBALS['__redirect'], 'senza permesso non si torna al pannello: non si e\' scritto niente' );

/* Con il permesso ma SENZA gettone: si ferma lo stesso. */
$GLOBALS['__puo'] = true;
$bloccata         = '';
$_POST            = array( 'action' => 'mee_lang_rifai', 'mee_lang_post' => 201 );
try {
	mee_lang_rifai_azione();
	$bloccata = 'nessun blocco';
} catch ( RuntimeException $e ) {
	$bloccata = $e->getMessage();
}
ok( false !== strpos( $bloccata, 'nonce_' ), 'senza gettone l\'azione "Rifai da capo" non passa (' . $bloccata . ')' );
ok( array() === $GLOBALS['__redirect'], 'senza gettone non si e\' scritto niente' );

/* Con permesso e gettone giusti: si passa, e si torna alla scheda Traduci. */
$GLOBALS['__redirect'] = array();
$prima_segni           = mee_lang_prova_segni();
$testo_prima           = $GLOBALS['__testo_copia'][201];
$_POST                 = array(
	'action'           => 'mee_lang_rifai',
	'mee_lang_post'    => 201,
	'mee_lang_lingua'  => 'de',
	'mee_lang_tipo'    => 'page',
	'mee_lang_da'      => 'it',
	'_wpnonce'         => 'nonce-mee_lang_rifai',
);
try {
	mee_lang_rifai_azione();
} catch ( RuntimeException $e ) {
	unset( $e );
}
ok( count( $GLOBALS['__redirect'] ) === 1, 'con gettone e permesso l\'azione parte' );
$indirizzo = (string) ( $GLOBALS['__redirect'][0] ?? '' );
ok( strpos( $indirizzo, 'mee_lang_esito=rifatta' ) !== false, 'dopo il "Rifai da capo" si torna con il messaggio giusto' );
ok( strpos( $indirizzo, 'page=mee-lang' ) !== false, 'il ritorno resta dentro la pagina del pannello' );
ok( 'DA CAPO' === (string) $GLOBALS['__testo_copia'][201] || $testo_prima !== (string) $GLOBALS['__testo_copia'][201], 'il "Rifai da capo" butta via il testo scritto a mano (azione vera, non finta)' );
ok( mee_lang_prova_segni() > $prima_segni, 'dopo il rifacimento la copia viene segnata come aggiornata' );

/* L'aggiornamento sicuro, invece, NON tocca il testo tradotto. */
$GLOBALS['__testo_copia'][201] = 'testo scritto a mano';
$GLOBALS['__redirect']         = array();
$_POST                         = array(
	'action'          => 'mee_lang_aggiorna',
	'mee_lang_post'   => 201,
	'mee_lang_lingua' => 'de',
	'mee_lang_tipo'   => 'page',
	'mee_lang_da'     => 'it',
	'_wpnonce'        => 'nonce-mee_lang_aggiorna',
);
try {
	mee_lang_aggiorna_azione();
} catch ( RuntimeException $e ) {
	unset( $e );
}
$indirizzo = (string) ( $GLOBALS['__redirect'][0] ?? '' );
ok( strpos( $indirizzo, 'mee_lang_esito=aggiornata' ) !== false, 'l\'aggiornamento sicuro torna con il messaggio "aggiornata"' );
ok( 'testo scritto a mano' === (string) $GLOBALS['__testo_copia'][201], 'l\'aggiornamento sicuro NON tocca la traduzione scritta a mano' );

echo "\n--- i messaggi di esito ---\n";

$attesi = array(
	'tradotta'   => 'Copy created',
	'aggiornata' => 'Photos and layout updated',
	'rifatta'    => 'Page rebuilt from the base language',
	'niente'     => 'nothing to update',
);
foreach ( $attesi as $codice => $pezzo ) {
	$_GET = array( 'mee_lang_esito' => $codice );
	ob_start();
	mee_lang_stampa_esito();
	$html = ob_get_clean();
	ok( strpos( $html, $pezzo ) !== false, "l'esito \"$codice\" dice la frase giusta" );
}

$_GET = array( 'mee_lang_esito' => 'aggiornata' );
ob_start();
mee_lang_stampa_esito();
$html = ob_get_clean();
ok( strpos( $html, 'notice-success' ) !== false, 'l\'aggiornamento riuscito si annuncia in verde' );

/* Un esito inventato non stampa niente: e' la stessa regola dell'esito vecchio. */
$_GET = array( 'mee_lang_esito' => '<script>alert(1)</script>' );
ob_start();
mee_lang_stampa_esito();
$html = ob_get_clean();
ok( '' === trim( $html ), 'un esito inventato non stampa niente' );

/* E un esito nostro non diventa HTML: se dentro c'e' roba strana, esce scritta. */
$_GET = array( 'mee_lang_esito' => 'niente' );
$GLOBALS['__opzioni'] = array();
ob_start();
mee_lang_stampa_esito();
$html = ob_get_clean();
ok( strpos( $html, '<script' ) === false, 'nel messaggio di esito non passa nessun tag' );

echo "\n--- il vestito: le regole della proposta B ---\n";

$css_b = (string) file_get_contents( __DIR__ . '/../assets/css/pannello.css' );
$css_b = (string) preg_replace( '#/\*.*?\*/#s', '', $css_b );

ok( strpos( $css_b, '#12529c' ) !== false, 'il blu dell\'icona (#12529c) c\'e\' (ordine dell\'8/11: il pannello ha il colore dell\'icona)' );
ok( strpos( $css_b, '#3b82f6' ) !== false, 'la barra usa il blu chiaro (#3b82f6)' );
ok( strpos( $css_b, '#eff6ff' ) !== false && strpos( $css_b, '#1e40af' ) !== false, 'la pastiglia "ok" usa il blu chiaro e il blu scuro' );
ok( strpos( $css_b, '#f2f4f7' ) !== false, 'lo sfondo delle righe e\' quello del mockup (#f2f4f7)' );
ok( strpos( $css_b, 'border-bottom-color: #12529c' ) !== false, 'la linguetta aperta e\' sottolineata in blu' );
ok( strpos( $css_b, 'max-width: 782px' ) !== false, 'c\'e\' la regola per il telefono (sotto i 782px)' );
ok( strpos( $css_b, 'flex-direction: column' ) !== false, 'sul telefono le righe diventano schede impilate' );

/* I bottoni principali: almeno 52px. Non basta che un min-height ci sia: il
   piu' piccolo dei min-height dei bottoni grandi deve arrivare a 52. */
$grandi = array();
if ( preg_match_all( '/min-height:\s*(\d+)px/', $css_b, $trovati ) ) {
	foreach ( $trovati[1] as $px ) {
		$grandi[] = (int) $px;
	}
}
ok( in_array( 52, $grandi, true ), 'un bottone principale e\' alto almeno 52px' );
ok( max( $grandi ) >= 52, 'il bottone piu\' alto arriva almeno a 52px (' . max( $grandi ) . 'px)' );

/* Niente risorse esterne e niente import: il vestito e' tutto nostro. */
ok( strpos( $css_b, '@import' ) === false, 'il css non importa fogli esterni' );
ok( strpos( $css_b, 'http://' ) === false && strpos( $css_b, 'https://' ) === false, 'il css non chiama niente da fuori' );

echo "\n--- il JavaScript: la conferma che salva la traduzione ---\n";

ok( strpos( $js, 'data-mee-lang-conferma' ) !== false, 'il JavaScript intercetta il bottone con la conferma' );
ok( strpos( $js, 'confermaRifai' ) !== false || strpos( $js, 'conferma' ) !== false, 'i messaggi di conferma passano dal JavaScript localizzato' );
$messaggi_js = $GLOBALS['__asset']['localize'][0][2] ?? array();
ok( isset( $messaggi_js['confermaRifai'] ) && false !== stripos( (string) $messaggi_js['confermaRifai'], 'lost' ), 'il messaggio di "Rifai da capo" dice chiaro che la traduzione va persa' );

/* Il bottone del rifacimento deve portare QUEL messaggio: se portasse quello
   della lingua, la conferma direbbe la cosa sbagliata. */
$rifai_php = mee_lang_prova_corpo_funzione( $sorgente, 'mee_lang_vista_traduci' );
ok( false !== strpos( $rifai_php, 'Redo this page from scratch' ), 'il bottone "Rifai da capo" porta la sua conferma, non quella della lingua' );

/* =========================================================================
 * PROVE NUOVE DEL TERZO GIRO: LA SCHEDA SEO
 *
 * 1. le quattro schede, con SEO terza;
 * 2. il ripiego: il motore (seo.php) NON c'e' -> la scheda si vede, i campi
 *    sono vuoti e disabilitati, la fascia non inventa la riga SEO, e nessuno
 *    muore;
 * 3. con il motore finto: pastiglie verdi/gialle, contatori col limite che
 *    arriva da mee_lang_seo_consigli(), alt delle foto;
 * 4. le due azioni nuove: aggancio, gettone, permesso, esito;
 * 5. la fascia in alto con la riga dei testi SEO.
 *
 * ORDINE IMPORTANTE: le funzioni finte del motore si dichiarano DOPO la prova
 * del ripiego. Le definizioni stanno dentro if ( ! function_exists(...) ),
 * quindi esistono solo da quel punto in giu': cosi' il ripiego si prova per
 * davvero (il pannello gira mentre quelle funzioni non ci sono), non si
 * racconta.
 * ====================================================================== */

/* Il valore di un campo di modulo, preso dall'HTML: serve a controllare che i
   campi si riempiano col testo della lingua giusta. */
function mee_lang_prova_valore_campo( $html, $nome ) {
	if ( ! preg_match( '/name="' . preg_quote( $nome, '/' ) . '"[^>]*value="([^"]*)"/', (string) $html, $trovato ) ) {
		return null;
	}
	return (string) $trovato[1];
}

/* Lo stesso per una textarea: il testo sta fra i due tag. */
function mee_lang_prova_valore_area( $html, $nome ) {
	if ( ! preg_match( '/name="' . preg_quote( $nome, '/' ) . '"[^>]*>(.*?)<\/textarea>/s', (string) $html, $trovato ) ) {
		return null;
	}
	return (string) $trovato[1];
}

echo "\n--- la scheda SEO: quattro linguette, con SEO terza ---\n";

$schede_seo = mee_lang_schede();
ok( array_keys( $schede_seo ) === array( 'importa', 'lingue', 'traduci', 'negozio', 'seo', 'impostazioni' ), 'le schede sono sei, con Importa prima e Impostazioni ultima (' . implode( ',', array_keys( $schede_seo ) ) . ')' );
ok( ( $schede_seo['seo'] ?? '' ) === 'SEO', 'la terza linguetta si chiama SEO' );

/* Premessa del ripiego: in questa prova seo.php non e' mai stato caricato. */
ok( ! function_exists( 'mee_lang_seo_righe' ) && ! function_exists( 'mee_lang_seo_consigli' ) && ! function_exists( 'mee_lang_alt_immagine' ), 'premessa del ripiego: il motore SEO non c\'e\'' );

echo "\n--- senza il motore SEO: la scheda si vede, i campi sono spenti, nessuno muore ---\n";

$GLOBALS['__opzioni'] = array( 'mee_lang_lingue' => array( 'de' ) );
$GLOBALS['__puo']     = true;

/* Tutte e quattro le schede, una per una: se una funzione di WordPress
   dimenticata facesse morire il pannello, si vedrebbe qui. */
foreach ( array( 'lingue', 'traduci', 'seo', 'impostazioni' ) as $scheda_prova ) {
	$_GET   = array( 'page' => 'mee-lang', 'scheda' => $scheda_prova );
	$errore = '';
	ob_start();
	try {
		mee_lang_page_pannello();
	} catch ( Throwable $e ) {
		$errore = $e->getMessage();
	}
	$html_scheda = ob_get_clean();
	ok( '' === $errore && '' !== trim( (string) $html_scheda ), "senza il motore la scheda $scheda_prova si disegna senza morire (" . $errore . ')' );
}

$_GET = array( 'page' => 'mee-lang', 'scheda' => 'seo' );
ob_start();
mee_lang_page_pannello();
$html = ob_get_clean();

ok( substr_count( $html, 'nav-tab-wrapper' ) === 1, 'le linguette si stampano UNA volta sola, non due' );
ok( strpos( $html, 'The SEO engine is not' ) !== false && strpos( $html, 'installed yet' ) !== false, 'senza il motore c\'e\' la riga in grigio che lo dice' );
ok( strpos( $html, 'disabled="disabled"' ) !== false, 'senza il motore i campi sono vuoti e disabilitati' );
ok( null === mee_lang_prova_valore_campo( $html, 'mee_lang_seo_titolo' ), 'senza il motore non si promette nessun campo di salvataggio' );
ok( strpos( $html, 'name="mee_lang_seo_titolo"' ) === false && strpos( $html, 'Salva gli alt' ) === false, 'senza il motore non si promettono ne\' testi ne\' alt' );

/* La fascia, senza il motore: resta solo la riga di sempre. */
$GLOBALS['__copie_vecchie'] = array( 'de' );
ob_start();
mee_lang_avviso_da_aggiornare();
$html = ob_get_clean();
ok( strpos( $html, 'You have 1 page to update' ) !== false, 'senza il motore la fascia mostra la riga delle pagine da aggiornare' );
ok( strpos( $html, 'SEO texts missing' ) === false, 'senza il motore la fascia NON inventa la riga SEO' );
ok( substr_count( $html, 'notice notice-warning' ) === 1, 'la fascia resta una sola' );

echo "\n--- adesso il motore c'e' (le sue funzioni finte) ---\n";

/* Un motore finto, con i dati che decide la prova. I nomi e le firme sono
   quelli FISSI del compito: se A consegna seo.php, le firme sono queste. */
$GLOBALS['__consigli_seo']   = array( 'titolo' => 60, 'descrizione' => 160, 'alt' => 125 );
$GLOBALS['__seo_righe']      = array();
$GLOBALS['__seo_testi']      = array();
$GLOBALS['__seo_mancano']    = array( 'de' => 4 );
$GLOBALS['__seo_salvati']    = array();
$GLOBALS['__alt_salvati']    = array();
$GLOBALS['__alt_testi']      = array();
$GLOBALS['__immagini_finte'] = array();

if ( ! function_exists( 'mee_lang_seo_consigli' ) ) {
	function mee_lang_seo_consigli() {
		return $GLOBALS['__consigli_seo'];
	}
}
if ( ! function_exists( 'mee_lang_seo_righe' ) ) {
	function mee_lang_seo_righe( $tipo = 'page', $numero = 50 ) {
		unset( $tipo, $numero );
		return $GLOBALS['__seo_righe'];
	}
}
if ( ! function_exists( 'mee_lang_seo_leggi' ) ) {
	function mee_lang_seo_leggi( $post_id, $lingua ) {
		$post_id = (int) $post_id;
		$lingua  = (string) $lingua;
		return array(
			'titolo'      => (string) ( $GLOBALS['__seo_testi'][ $post_id ][ $lingua ]['titolo'] ?? '' ),
			'descrizione' => (string) ( $GLOBALS['__seo_testi'][ $post_id ][ $lingua ]['descrizione'] ?? '' ),
		);
	}
}
if ( ! function_exists( 'mee_lang_seo_salva' ) ) {
	function mee_lang_seo_salva( $post_id, $lingua, $titolo, $descrizione ) {
		$GLOBALS['__seo_salvati'][] = array( (int) $post_id, (string) $lingua, (string) $titolo, (string) $descrizione );
		return true;
	}
}
if ( ! function_exists( 'mee_lang_seo_ultimo_salvataggio' ) ) {
	function mee_lang_seo_ultimo_salvataggio( $post_id ) {
		return (string) ( $GLOBALS['__seo_quando'][ (int) $post_id ] ?? '' );
	}
}
if ( ! function_exists( 'mee_lang_seo_quante_mancano' ) ) {
	function mee_lang_seo_quante_mancano( $tipo = 'page' ) {
		unset( $tipo );
		return $GLOBALS['__seo_mancano'];
	}
}
if ( ! function_exists( 'mee_lang_alt_immagine' ) ) {
	function mee_lang_alt_immagine( $attachment_id, $lingua = '' ) {
		return (string) ( $GLOBALS['__alt_testi'][ (int) $attachment_id ][ (string) $lingua ] ?? '' );
	}
}
if ( ! function_exists( 'mee_lang_alt_salva' ) ) {
	function mee_lang_alt_salva( $attachment_id, $lingua, $testo ) {
		$GLOBALS['__alt_salvati'][] = array( (int) $attachment_id, (string) $lingua, (string) $testo );
		return true;
	}
}

echo "\n--- le pastiglie di stato ---\n";

ob_start();
mee_lang_seo_pastiglie(
	array(
		'it' => array( 'completo' => true ),
		'de' => array( 'completo' => false ),
	)
);
$html = ob_get_clean();
ok( strpos( $html, 'mee-lang-pill-ok' ) !== false && strpos( $html, 'it: ready' ) !== false, 'la lingua con titolo e descrizione ha la pastiglia verde "pronto"' );
ok( strpos( $html, 'mee-lang-pill-aggiornare' ) !== false && strpos( $html, 'de: to write' ) !== false, 'la lingua a cui manca qualcosa ha la pastiglia gialla "da scrivere"' );

echo "\n--- l'elenco, la riga che si apre, i campi ---\n";

/* [free-bilingue] La lingua di traduzione e' una sola: mee_lang_lingua_traduzione.
   Senza, mee_lang_lingue_attive() vede solo la lingua del sito (it) e i campi
   per il tedesco non comparirebbero. */
$GLOBALS['__opzioni']   = array( 'mee_lang_lingua_traduzione' => 'de', 'mee_lang_lingue' => array( 'de' ) );
$GLOBALS['__puo']       = true;
$GLOBALS['__seo_righe'] = array(
	array(
		'id'     => 100,
		'titolo' => 'Chi siamo',
		'lingue' => array(
			'it' => array( 'titolo' => 'Chi siamo', 'descrizione' => 'La nostra storia.', 'completo' => true ),
			'de' => array( 'titolo' => '', 'descrizione' => '', 'completo' => false ),
		),
	),
);
$GLOBALS['__seo_testi'] = array(
	100 => array(
		'it' => array( 'titolo' => 'Chi siamo', 'descrizione' => 'La nostra storia.' ),
		'de' => array( 'titolo' => '', 'descrizione' => '' ),
	),
);
$GLOBALS['__seo_quando']     = array( 100 => '2026-10-08 09:30:00' );
$GLOBALS['__immagini_finte'] = array( 100 => array( (object) array( 'ID' => 55 ) ) );
$GLOBALS['__alt_testi']      = array( 55 => array( 'it' => 'Il nostro tavolo', 'de' => 'Unser Tisch' ) );

$_GET = array( 'page' => 'mee-lang', 'scheda' => 'seo', 'cosa' => 'page', 'a' => 'de', 'apri' => 100 );
ob_start();
mee_lang_vista_seo();
$html = ob_get_clean();

ok( strpos( $html, 'data-mee-lang-post="100"' ) !== false, 'l\'elenco mostra la pagina' );
ok( strpos( $html, 'Chi siamo' ) !== false, 'l\'elenco mostra il titolo vero della pagina' );
ok( strpos( $html, 'it: ready' ) === false, 'nell\'elenco, con la lingua DE scelta, la pastiglia dell\'italiano NON compare (se ne vede una sola: quella della lingua scelta)' );
ok( strpos( $html, 'de: to write' ) !== false, 'nell\'elenco la lingua incompleta ha la pastiglia gialla' );
ok( strpos( $html, 'name="mee_lang_seo_titolo"' ) !== false && strpos( $html, 'name="mee_lang_seo_descrizione"' ) !== false, 'la riga aperta ha i campi del titolo e della descrizione' );
ok( strpos( $html, 'Save the texts' ) !== false, 'la riga aperta ha il bottone "Salva i testi"' );
ok( strpos( $html, 'Last saved: FORMATTATA:2026-10-08 09:30:00' ) !== false, 'accanto al bottone c\'e\' la data dell\'ultimo salvataggio' );
ok( strpos( $html, 'value="nonce-mee_lang_salva_seo"' ) !== false, 'il salvataggio dei testi porta il suo gettone' );
ok( strpos( $html, 'name="mee_lang_alt[55][de]"' ) !== false && strpos( $html, 'name="mee_lang_alt[55][it]"' ) !== false, 'ogni foto ha un campo alt per ogni lingua attiva' );
ok( strpos( $html, 'value="nonce-mee_lang_salva_alt"' ) !== false, 'il salvataggio degli alt porta il suo gettone' );
ok( strpos( $html, 'foto-55.jpg' ) !== false, 'accanto ai campi c\'e\' l\'anteprima piccola della foto' );
ok( '' === (string) mee_lang_prova_valore_campo( $html, 'mee_lang_seo_titolo' ), 'nella lingua senza testi il campo del titolo e\' vuoto' );

/* La lingua scelta in cima decide quali testi si vedono nei campi. */
$_GET['a'] = 'it';
ob_start();
mee_lang_vista_seo();
$html_it = ob_get_clean();
ok( 'Chi siamo' === (string) mee_lang_prova_valore_campo( $html_it, 'mee_lang_seo_titolo' ), 'scegliendo l\'italiano il campo si riempie col titolo di quella lingua' );
ok( 'La nostra storia.' === (string) mee_lang_prova_valore_area( $html_it, 'mee_lang_seo_descrizione' ), 'scegliendo l\'italiano il campo si riempie con la descrizione di quella lingua' );
ok( strpos( $html_it, 'Il nostro tavolo' ) !== false && strpos( $html_it, 'Unser Tisch' ) !== false, 'gli alt si vedono tutti, uno per lingua' );
ok( strpos( $html_it, '>Tedesco<' ) !== false, 'accanto al campo alt c\'e\' il nome nativo della lingua (Tedesco)' );

echo "\n--- il contatore dei caratteri: il limite arriva dal consiglio, non scritto a mano ---\n";

$GLOBALS['__consigli_seo'] = array( 'titolo' => 60, 'descrizione' => 160, 'alt' => 125 );
$_GET = array( 'page' => 'mee-lang', 'scheda' => 'seo', 'cosa' => 'page', 'a' => 'it', 'apri' => 100 );
ob_start();
mee_lang_vista_seo();
$html = ob_get_clean();

ok( strpos( $html, 'data-mee-lang-contatore="titolo"' ) !== false && strpos( $html, 'data-mee-lang-limite="60"' ) !== false, 'il campo del titolo ha il contatore col limite del consiglio (60)' );
ok( strpos( $html, 'data-mee-lang-contatore="descrizione"' ) !== false && strpos( $html, 'data-mee-lang-limite="160"' ) !== false, 'il campo della descrizione ha il limite del consiglio (160)' );
ok( strpos( $html, 'data-mee-lang-limite="125"' ) !== false, 'i campi alt hanno il loro limite dal consiglio (125)' );
ok( strpos( $html, '>9/60<' ) !== false && strpos( $html, '>17/160<' ) !== false, 'il numerino parte dal testo gia\' scritto (9/60, 17/160)' );

/* La prova che vale: se il consiglio cambia, il HTML cambia con lui. Un limite
   scritto a mano nel HTML qui diventerebbe rosso. */
$GLOBALS['__consigli_seo'] = array( 'titolo' => 75, 'descrizione' => 180, 'alt' => 130 );
ob_start();
mee_lang_vista_seo();
$html = ob_get_clean();
ok( strpos( $html, 'data-mee-lang-limite="75"' ) !== false && strpos( $html, 'data-mee-lang-limite="180"' ) !== false && strpos( $html, 'data-mee-lang-limite="130"' ) !== false, 'cambiando il consiglio cambiano i limiti nel HTML (75/180/130)' );
ok( strpos( $html, 'data-mee-lang-limite="60"' ) === false && strpos( $html, 'data-mee-lang-limite="160"' ) === false && strpos( $html, 'data-mee-lang-limite="125"' ) === false, 'nessun limite scritto a mano e\' rimasto nel HTML' );
ok( strpos( $html, '>9/75<' ) !== false, 'anche il numerino segue il consiglio nuovo' );
$GLOBALS['__consigli_seo'] = array( 'titolo' => 60, 'descrizione' => 160, 'alt' => 125 );

/* Il colore: giallo quando si passa, rosso quando si passa di molto. */
$GLOBALS['__seo_testi'][100]['it']['titolo'] = str_repeat( 'a', 70 );
ob_start();
mee_lang_vista_seo();
$html = ob_get_clean();
ok( strpos( $html, 'mee-lang-contatore-lungo' ) !== false, 'un titolo oltre il consiglio parte giallo' );

$GLOBALS['__seo_testi'][100]['it']['titolo'] = str_repeat( 'a', 120 );
ob_start();
mee_lang_vista_seo();
$html = ob_get_clean();
ok( strpos( $html, 'mee-lang-contatore-troppo' ) !== false, 'un titolo molto oltre il consiglio parte rosso' );
$GLOBALS['__seo_testi'][100]['it']['titolo'] = 'Chi siamo';

echo "\n--- le due azioni nuove: aggancio, gettone, permesso ---\n";

ok( in_array( 'mee_lang_salva_seo_azione', $GLOBALS['__azioni']['admin_post_mee_lang_salva_seo'] ?? array(), true ), 'salva i testi risponde ad admin_post_mee_lang_salva_seo' );
ok( in_array( 'mee_lang_salva_alt_azione', $GLOBALS['__azioni']['admin_post_mee_lang_salva_alt'] ?? array(), true ), 'salva gli alt risponde ad admin_post_mee_lang_salva_alt' );

$azioni_seo = array(
	'mee_lang_salva_seo_azione' => 'mee_lang_salva_seo',
	'mee_lang_salva_alt_azione' => 'mee_lang_salva_alt',
);
foreach ( $azioni_seo as $funzione_seo => $azione_seo ) {
	$corpo = mee_lang_prova_corpo_funzione( $sorgente, $funzione_seo );
	ok( '' !== $corpo, "la scheda SEO ha la sua funzione $funzione_seo" );
	ok( false !== strpos( $corpo, "check_admin_referer( '$azione_seo' )" ), "l'azione $azione_seo controlla il suo gettone" );
	ok( false !== strpos( $corpo, "current_user_can( 'manage_options' )" ), "l'azione $azione_seo controlla il permesso" );
}

/* Il gettone e il permesso si controllano DAVVERO, non solo sulla carta. */
$GLOBALS['__puo']         = false;
$GLOBALS['__redirect']    = array();
$GLOBALS['__seo_salvati'] = array();
$GLOBALS['__alt_salvati'] = array();
$bloccata                 = '';
$_POST                    = array( 'action' => 'mee_lang_salva_seo', 'mee_lang_post' => 100, 'mee_lang_lingua' => 'it', 'mee_lang_seo_titolo' => 'Prova', 'mee_lang_seo_descrizione' => 'Prova.' );
try {
	mee_lang_salva_seo_azione();
	$bloccata = 'nessun blocco';
} catch ( RuntimeException $e ) {
	$bloccata = $e->getMessage();
}
ok( false !== strpos( $bloccata, 'wp_die' ), 'senza permesso "Salva i testi" si ferma subito (' . $bloccata . ')' );

$bloccata = '';
try {
	mee_lang_salva_alt_azione();
	$bloccata = 'nessun blocco';
} catch ( RuntimeException $e ) {
	$bloccata = $e->getMessage();
}
ok( false !== strpos( $bloccata, 'wp_die' ), 'senza permesso "Salva gli alt" si ferma subito (' . $bloccata . ')' );
ok( array() === $GLOBALS['__redirect'], 'senza permesso non si e\' scritto niente' );

/* Con il permesso ma SENZA gettone: si ferma lo stesso, e il motore non viene
   nemmeno chiamato. */
$GLOBALS['__puo'] = true;
$bloccata         = '';
$_POST            = array( 'action' => 'mee_lang_salva_seo', 'mee_lang_post' => 100, 'mee_lang_lingua' => 'it', 'mee_lang_seo_titolo' => 'Prova', 'mee_lang_seo_descrizione' => 'Prova.' );
try {
	mee_lang_salva_seo_azione();
	$bloccata = 'nessun blocco';
} catch ( RuntimeException $e ) {
	$bloccata = $e->getMessage();
}
ok( false !== strpos( $bloccata, 'nonce_' ), 'senza gettone "Salva i testi" non passa (' . $bloccata . ')' );
ok( array() === $GLOBALS['__seo_salvati'], 'senza gettone il motore dei testi non viene chiamato' );

$bloccata = '';
$_POST    = array( 'action' => 'mee_lang_salva_alt', 'mee_lang_post' => 100, 'mee_lang_alt' => array( 55 => array( 'de' => 'Unser Tisch' ) ) );
try {
	mee_lang_salva_alt_azione();
	$bloccata = 'nessun blocco';
} catch ( RuntimeException $e ) {
	$bloccata = $e->getMessage();
}
ok( false !== strpos( $bloccata, 'nonce_' ), 'senza gettone "Salva gli alt" non passa (' . $bloccata . ')' );
ok( array() === $GLOBALS['__alt_salvati'], 'senza gettone nessun alt viene scritto' );

/* Con permesso e gettone giusti i testi si salvano e si torna alla riga. */
$GLOBALS['__redirect']    = array();
$GLOBALS['__seo_salvati'] = array();
$_POST                    = array(
	'action'                   => 'mee_lang_salva_seo',
	'mee_lang_post'            => 100,
	'mee_lang_lingua'          => 'it',
	'mee_lang_cosa'            => 'page',
	'mee_lang_seo_titolo'      => 'Chi siamo',
	'mee_lang_seo_descrizione' => 'La nostra storia.',
	'_wpnonce'                 => 'nonce-mee_lang_salva_seo',
);
try {
	mee_lang_salva_seo_azione();
} catch ( RuntimeException $e ) {
	unset( $e );
}
$indirizzo = (string) ( $GLOBALS['__redirect'][0] ?? '' );
ok( count( $GLOBALS['__seo_salvati'] ) === 1, 'con gettone e permesso il motore dei testi viene chiamato una volta' );
ok( 'La nostra storia.' === (string) ( $GLOBALS['__seo_salvati'][0][3] ?? '' ), 'al motore arrivano il titolo e la descrizione scritti' );
ok( strpos( $indirizzo, 'mee_lang_esito=seo_salvato' ) !== false, 'dopo il salvataggio si torna con "Testi SEO salvati"' );
ok( strpos( $indirizzo, 'scheda=seo' ) !== false, 'si torna sulla scheda SEO' );
ok( strpos( $indirizzo, 'apri=100' ) !== false, 'si torna sulla riga che si stava scrivendo' );

/* Due campi vuoti non sono un salvataggio. */
$GLOBALS['__redirect']    = array();
$GLOBALS['__seo_salvati'] = array();
$_POST                    = array(
	'action'                   => 'mee_lang_salva_seo',
	'mee_lang_post'            => 100,
	'mee_lang_lingua'          => 'it',
	'mee_lang_seo_titolo'      => '',
	'mee_lang_seo_descrizione' => '',
	'_wpnonce'                 => 'nonce-mee_lang_salva_seo',
);
try {
	mee_lang_salva_seo_azione();
} catch ( RuntimeException $e ) {
	unset( $e );
}
$indirizzo = (string) ( $GLOBALS['__redirect'][0] ?? '' );
ok( strpos( $indirizzo, 'mee_lang_esito=seo_niente' ) !== false, 'senza niente da salvare si torna col messaggio "Non c\'era niente da salvare"' );
ok( array() === $GLOBALS['__seo_salvati'], 'senza niente da salvare il motore non viene chiamato' );

/* Gli alt: si salvano tutte le lingue attive, una lingua inventata no. */
$GLOBALS['__redirect']    = array();
$GLOBALS['__alt_salvati'] = array();
$_POST                    = array(
	'action'          => 'mee_lang_salva_alt',
	'mee_lang_post'   => 100,
	'mee_lang_lingua' => 'de',
	'mee_lang_cosa'   => 'page',
	'mee_lang_alt'    => array( 55 => array( 'it' => 'Il nostro tavolo', 'de' => 'Unser Tisch', 'xx' => 'inventata' ) ),
	'_wpnonce'        => 'nonce-mee_lang_salva_alt',
);
try {
	mee_lang_salva_alt_azione();
} catch ( RuntimeException $e ) {
	unset( $e );
}
$indirizzo      = (string) ( $GLOBALS['__redirect'][0] ?? '' );
$lingue_salvate = array_column( $GLOBALS['__alt_salvati'], 1 );
ok( 2 === count( $GLOBALS['__alt_salvati'] ), 'gli alt delle lingue attive si salvano tutti (2)' );
ok( ! in_array( 'xx', $lingue_salvate, true ), 'una lingua inventata mandata a mano non entra' );
ok( strpos( $indirizzo, 'mee_lang_esito=alt_salvato' ) !== false, 'dopo il salvataggio degli alt si torna con "Descrizioni delle foto salvate"' );

echo "\n--- i messaggi di esito della scheda SEO ---\n";

$attesi_seo = array(
	'seo_salvato' => 'SEO texts saved.',
	'alt_salvato' => 'Photo descriptions saved.',
	'seo_niente'  => 'nothing to save.',
);
foreach ( $attesi_seo as $codice_seo => $pezzo_seo ) {
	$_GET = array( 'mee_lang_esito' => $codice_seo );
	ob_start();
	mee_lang_stampa_esito();
	$html = ob_get_clean();
	ok( strpos( $html, $pezzo_seo ) !== false, "l'esito \"$codice_seo\" dice la frase giusta in italiano semplice" );
}

$_GET = array( 'mee_lang_esito' => 'seo_salvato' );
ob_start();
mee_lang_stampa_esito();
$html = ob_get_clean();
ok( strpos( $html, 'notice-success' ) !== false, 'il salvataggio riuscito si annuncia in verde' );

$_GET = array( 'mee_lang_esito' => '<script>alert(1)</script>' );
ob_start();
mee_lang_stampa_esito();
$html = ob_get_clean();
ok( '' === trim( $html ), 'un esito SEO inventato non stampa niente (escaping)' );

echo "\n--- la fascia in alto: una fascia sola, due righe ---\n";

$GLOBALS['__copie_vecchie'] = array( 'de' );
$GLOBALS['__seo_mancano']   = array( 'de' => 4 );
ob_start();
mee_lang_avviso_da_aggiornare();
$html = ob_get_clean();
ok( strpos( $html, 'You have 1 page to update' ) !== false, 'la fascia tiene la riga delle pagine da aggiornare' );
ok( strpos( $html, 'SEO texts missing in Tedesco for 4 pages.' ) !== false, 'la fascia dice quanti testi SEO mancano e in quale lingua' );
ok( substr_count( $html, 'notice notice-warning' ) === 1, 'e\' una fascia sola, non due' );
ok( substr_count( $html, 'See which' ) === 2, 'ogni riga ha il suo bottone "Vedi quali"' );
ok( strpos( $html, 'scheda=seo' ) !== false, 'il bottone dei testi SEO porta alla scheda SEO' );
ok( strpos( $html, 'scheda=traduci' ) !== false, 'il bottone delle pagine da aggiornare porta alla scheda Traduci' );

/* Solo i testi SEO: la riga delle pagine vecchie non si vede. */
$GLOBALS['__copie_vecchie'] = array();
ob_start();
mee_lang_avviso_da_aggiornare();
$html = ob_get_clean();
ok( strpos( $html, 'SEO texts missing' ) !== false, 'senza pagine vecchie resta la riga dei testi SEO' );
ok( strpos( $html, 'to update' ) === false, 'senza pagine vecchie la riga delle pagine non si vede' );

/* Niente da fare in nessuna delle due: la fascia non si vede. */
$GLOBALS['__seo_mancano'] = array();
ob_start();
mee_lang_avviso_da_aggiornare();
$html = ob_get_clean();
ok( '' === trim( $html ), 'senza niente da fare la fascia non si vede (niente spam)' );

/* Il motore c'e' ma non manca nessun testo SEO: resta solo la riga di prima. */
$GLOBALS['__copie_vecchie'] = array( 'de' );
ob_start();
mee_lang_avviso_da_aggiornare();
$html = ob_get_clean();
ok( strpos( $html, 'You have 1 page to update' ) !== false && strpos( $html, 'SEO texts missing' ) === false, 'nessun testo SEO mancante: la fascia non aggiunge la riga SEO' );

echo "\n--- il vestito e il JavaScript della scheda SEO ---\n";

ok( strpos( $js, 'data-mee-lang-contatore' ) !== false, 'il JavaScript conta i caratteri dei campi SEO' );
ok( strpos( $js, 'data-mee-lang-limite' ) !== false, 'il limite lo legge dal campo, non lo scrive a mano' );
ok( strpos( $js, 'data-mee-lang-contatore-numero' ) !== false, 'il JavaScript aggiorna il numerino accanto al campo' );
ok( strpos( $js, 'mee-lang-contatore-ok' ) !== false && strpos( $js, 'mee-lang-contatore-lungo' ) !== false && strpos( $js, 'mee-lang-contatore-troppo' ) !== false, 'il JavaScript mette le tre classi del contatore' );
ok( strpos( $js, 'data-mee-lang-conferma' ) !== false, 'la conferma vale ancora per i bottoni con data-mee-lang-conferma' );
ok( strpos( $js, 'data-mee-lang-filtro' ) !== false, 'il filtro di ricerca della scheda SEO e\' collegato' );
$messaggi_js = $GLOBALS['__asset']['localize'][0][2] ?? array();
ok( isset( $messaggi_js['contatoreTroppo'] ) && '' !== $messaggi_js['contatoreTroppo'], 'i messaggi del contatore passano da wp_localize_script (niente frasi fisse nel JS)' );

$css_seo = (string) preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( __DIR__ . '/../assets/css/pannello.css' ) );
ok( strpos( $css_seo, '.mee-lang-contatore-ok' ) !== false && strpos( $css_seo, '.mee-lang-contatore-lungo' ) !== false && strpos( $css_seo, '.mee-lang-contatore-troppo' ) !== false, 'il css colora i tre stati del contatore' );
ok( strpos( $css_seo, '.mee-lang-seo-pannello' ) !== false, 'il css ha il pannello che si apre sotto la riga' );
ok( strpos( $css_seo, 'height: 64px' ) !== false, 'l\'anteprima della foto e\' alta 64px' );
ok( strpos( $css_seo, '.mee-lang-avviso-riga' ) !== false, 'il css mette le righe della fascia una sotto l\'altra' );

$telefono = '';
if ( preg_match( '/@media screen and \(max-width: 782px\)\s*\{(.*)\}\s*$/s', $css_seo, $trovato_telefono ) ) {
	$telefono = (string) $trovato_telefono[1];
}
ok( strpos( $telefono, '.mee-lang-seo-testo' ) !== false, 'sul telefono i campi SEO vanno a tutta larghezza' );
ok( strpos( $telefono, '.mee-lang-contatore' ) !== false, 'sul telefono il contatore sta sotto il campo' );

/* Le option scritte dal pannello devono stare TUTTE nell'elenco di quelle che
   si cancellano alla disinstallazione: due elenchi separati si allontanano, e
   le impostazioni restano sul sito per sempre. */
preg_match_all( "/update_option\(\s*'(mee_lang_[a-z_]+)'/", $php, $trovate );
$scritte = array_values( array_unique( $trovate[1] ) );
ok( count( $scritte ) >= 4, 'il pannello scrive le sue option (' . implode( ',', $scritte ) . ')' );
$orfane = array();
foreach ( $scritte as $opzione ) {
	if ( ! in_array( $opzione, $voci, true ) ) {
		$orfane[] = $opzione;
	}
}
ok( array() === $orfane, 'ogni option scritta dal pannello si cancella alla disinstallazione (' . implode( ',', $orfane ) . ')' );

/* ===================================================================== *
 * LE PROVE NUOVE DEL MOTORE DI TRADUZIONE E DELLA CODA
 *
 * Il pannello adesso ha due cose in piu': la scheda Impostazioni con i
 * fornitori, il modello, la chiave (mai ristampata) e il glossario, e la coda
 * a blocchi nella scheda Traduci. Queste prove guardano proprio quelle.
 *
 * Nota: nella prova il motore di traduzione (traduttore.php) NON si carica,
 * perche' `meeLangPannello` e' un doppio scritto a mano. Il pannello deve
 * funzionare lo stesso con l'elenco corto dei fornitori: e' il ripiego.
 * ===================================================================== */
echo "\n--- i fornitori nella scheda Impostazioni ---\n";

function mee_lang_prova_filtro_fornitore( $elenco ) {
	$elenco['finto'] = array(
		'nome'    => 'Fornitore finto',
		'chiave'  => true,
		'modello' => true,
		'indirizzo' => 'https://finto.test/traduci',
		'nota'    => 'Solo per la prova.',
	);
	return $elenco;
}

$GLOBALS['__filtri']['mee_lang_fornitori'] = array( 'mee_lang_prova_filtro_fornitore' );
$html_fornitori = '';
ob_start();
mee_lang_vista_impostazioni();
$html_fornitori = ob_get_clean();
$GLOBALS['__filtri']['mee_lang_fornitori'] = array();

ok( false !== strpos( $html_fornitori, 'Fornitore finto' ), 'la scheda Impostazioni elenca i fornitori DA mee_lang_fornitori(): un fornitore aggiunto dal filtro compare da solo' );
ok( false !== strpos( $html_fornitori, 'value="finto"' ), 'e compare come voce del menu\', col suo codice' );
ok( false !== strpos( $html_fornitori, 'id="mee-lang-servizio"' ), 'il menu\' dei fornitori ha il suo id' );

$_GET = array();
echo "\n--- la chiave non si ristampa mai ---\n";

$chiave_prova = 'gsk_CHIAVE_SEGRETA_1234567890';
/* Si sceglie un fornitore che la chiave la vuole: se no la riga della chiave
   non si vede nemmeno, ed e' giusto cosi'. */
$GLOBALS['__opzioni']['mee_lang_fornitore']    = 'deepl';
$GLOBALS['__opzioni']['mee_lang_chiave_api']   = $chiave_prova;
$GLOBALS['__opzioni']['mee_lang_chiave_quando'] = '08/10/2026';

$html_chiave = '';
ob_start();
mee_lang_vista_impostazioni();
$html_chiave = ob_get_clean();

ok( false === strpos( $html_chiave, $chiave_prova ), 'LA CHIAVE SALVATA NON COMPARE DA NESSUNA PARTE NELL\'HTML' );
ok( false === strpos( $html_chiave, 'gsk_' ), 'nemmeno un pezzo di chiave si vede nel sorgente della pagina' );
/* [11/11/2026] NON deve essere una password: Chrome, davanti a una password,
   propone di salvarla e riempie anche il campo accanto (il modello). */
ok( false === strpos( $html_chiave, 'type="password"' ), 'il campo della chiave NON e\' di tipo password (Chrome non deve proporre di salvarla)' );
ok( false !== strpos( $html_chiave, 'autocomplete="off"' ), 'e non si fa riempire dal browser' );
ok( preg_match( '/name="mee_lang_chiave_api"[^>]*value=""/', $html_chiave ) === 1, 'e il valore del campo e\' VUOTO: la chiave non si ristampa mai' );
ok( false !== strpos( $html_chiave, 'Key saved on 08/10/2026' ), 'al posto della chiave si vede quando e\' stata salvata' );
ok( false !== strpos( $html_chiave, 'Replace the key' ), 'c\'e\' il bottone per sostituirla' );
ok( false !== strpos( $html_chiave, 'leave the field empty, the existing key remains' ), 'e si dice che un campo vuoto non cancella la chiave' );

/* ===================================================================== *
 * Il glossario e il modello                                             *
 * ===================================================================== */
echo "\n--- il glossario e il modello ---\n";

/* Per il modello serve un fornitore che lo voglia: Groq. */
$GLOBALS['__opzioni']['mee_lang_fornitore'] = 'groq';
$GLOBALS['__opzioni']['mee_lang_glossario']  = 'Menu = Speisekarte';
$html_glossario = '';
ob_start();
mee_lang_vista_impostazioni();
$html_glossario = ob_get_clean();

ok( false !== strpos( $html_glossario, '<textarea name="mee_lang_glossario"' ), 'il glossario ha la sua textarea' );
ok( false !== strpos( $html_glossario, 'Menu = Speisekarte' ), 'e mostra le voci salvate' );
ok( false !== strpos( $html_glossario, 'One entry per line' ) && false !== strpos( $html_glossario, 'dish names' ), 'with its explanation in one line' );
# il campo modello e' stato tolto (11/11/2026)

$GLOBALS['__opzioni']['mee_lang_glossario'] = '';

/* ===================================================================== *
 * La barra di avanzamento                                              *
 * ===================================================================== */
echo "\n--- la barra di avanzamento ---\n";

$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'de' );
/* La scheda Traduci ha bisogno della lingua di arrivo nell'indirizzo: senza,
   mostra solo la scritta "prima aggiungi una lingua". */
$_GET = array( 'scheda' => 'traduci', 'a' => 'de' );
$GLOBALS['__post_finti'] = array( $primo, $secondo );

/* Nessun lavoro: la barra della coda NON c'e'. */
$GLOBALS['__opzioni']['mee_lang_coda'] = array();
ob_start();
mee_lang_vista_traduci();
$senza_coda = ob_get_clean();
ok( false === strpos( $senza_coda, 'id="mee-lang-coda"' ), 'senza nessun lavoro in corso la barra di avanzamento NON compare' );
ok( false !== strpos( $senza_coda, 'name="mee_lang_automatica"' ), 'il modulo della coda porta la spunta per la traduzione automatica' );

/* Con un lavoro in corso: la barra c'e' e dice i numeri e la lingua. */
$GLOBALS['__opzioni']['mee_lang_coda'] = array(
	'lavoro-1' => array(
		'id' => 'lavoro-1', 'tipo' => 'page', 'lingua' => 'de', 'totale' => 50,
		'fatti' => 12, 'stato' => 'in_corso', 'creato' => time(),
		'preparati' => array( 201, 202 ), 'fallite' => array(),
	),
);
ob_start();
mee_lang_vista_traduci();
$con_coda = ob_get_clean();

ok( false !== strpos( $con_coda, 'id="mee-lang-coda"' ), 'con un lavoro in corso la barra di avanzamento compare' );
ok( false !== strpos( $con_coda, 'Translated 12 of 50 pages in Tedesco' ), 'e dice quanti ne ha fatti, quanti sono in tutto e in che lingua' );
ok( false !== strpos( $con_coda, 'data-mee-lang-lavoro="lavoro-1"' ), 'la barra porta l\'id del lavoro' );
ok( false !== strpos( $con_coda, 'data-mee-lang-fatti="12"' ) && false !== strpos( $con_coda, 'data-mee-lang-totale="50"' ), 'e porta i numeri, cosi\' il JavaScript li puo\' aggiornare' );
ok( preg_match( '/id="mee-lang-coda-pieno" style="width:24%"/', $con_coda ) === 1, 'la barra e\' piena al 24 per cento (12 su 50)' );
ok( false !== strpos( $con_coda, 'id="mee-lang-coda-male" style="display:none;"' ), 'senza fallimenti il link "vedi quali" resta nascosto' );

/* Con qualche pagina andata male: si dice quante e si offre il link. */
$GLOBALS['__opzioni']['mee_lang_coda']['lavoro-1']['fatti']    = 12;
$GLOBALS['__opzioni']['mee_lang_coda']['lavoro-1']['fallite']  = array( 99 );
ob_start();
mee_lang_vista_traduci();
$con_male = ob_get_clean();
ok( false !== strpos( $con_male, 'See which of the 1 pages failed' ), 'when some fail it offers the link to see which' );

$GLOBALS['__opzioni']['mee_lang_coda'] = array();
unset( $GLOBALS['__opzioni']['mee_lang_glossario'] );

/* ===================================================================== *
 * "Traduci ora": con il fornitore a mano NON si avvia nessun lavoro     *
 * ===================================================================== */
echo "\n--- Traduci ora con il fornitore a mano ---\n";

function mee_lang_prova_un_fornitore( $elenco ) {
	$elenco['finto'] = array(
		'nome'    => 'Fornitore finto',
		'chiave'  => false,
		'modello' => false,
		'indirizzo' => 'https://finto.test/traduci',
		'nota'    => '',
	);
	return $elenco;
}

$GLOBALS['__puo'] = true;
$GLOBALS['__redirect'] = array();
$_POST = array(
	'mee_lang_azione'  => 'tutti',
	'mee_lang_tipo'    => 'page',
	'mee_lang_da'      => 'it',
	'mee_lang_lingua'  => 'de',
	'mee_lang_automatica' => '1',
	'_wpnonce'         => 'nonce-mee_lang_traduci',
);
$GLOBALS['__opzioni']['mee_lang_fornitore'] = 'manuale';
$GLOBALS['__opzioni']['mee_lang_coda'] = array();

try {
	mee_lang_traduci_azione();
} catch ( RuntimeException $e ) {
	unset( $e );
}

ok( array() === (array) get_option( 'mee_lang_coda' ), 'CON IL FORNITORE A MANO NON SI AVVIA NESSUN LAVORO: la coda resta vuota' );
/* Il messaggio del ripiego e' ESATTAMENTE quello scritto nel compito: e' il
   testo che il cliente legge quando non ha collegato nessun fornitore. */
$messaggi_pannello = mee_lang_messaggi_esito();
ok( false !== strpos( (string) $messaggi_pannello['copie'], 'write the pages yourself' ), 'il messaggio del ripiego e\' quello scritto nel compito' );
ok( false !== strpos( (string) $messaggi_pannello['copie'], 'Automatic translation is not connected' ), 'e dice chiaramente che la traduzione automatica non e\' collegata' );

echo "\n--- Traduci ora con il fornitore pronto ---\n";

$GLOBALS['__filtri']['mee_lang_fornitori'] = array( 'mee_lang_prova_un_fornitore' );
$GLOBALS['__opzioni']['mee_lang_fornitore'] = 'finto';
$GLOBALS['__opzioni']['mee_lang_lingue']    = array( 'de' );
$GLOBALS['__opzioni']['mee_lang_coda']      = array();
$_POST['_wpnonce'] = 'nonce-mee_lang_traduci';
$GLOBALS['__redirect'] = array();

try {
	mee_lang_traduci_azione();
} catch ( RuntimeException $e ) {
	unset( $e );
}

$coda_dopo = (array) get_option( 'mee_lang_coda' );
ok( 1 === count( $coda_dopo ), 'CON IL FORNITORE PRONTO si avvia il lavoro: la coda ha un elemento' );
$il_lavoro = reset( $coda_dopo );
ok( is_array( $il_lavoro ) && 2 === (int) $il_lavoro['totale'], 'e il lavoro sa quante pagine deve tradurre (2)' );
ok( 'de' === $il_lavoro['lingua'], 'e in che lingua' );
$ultimo = end( $GLOBALS['__redirect'] );
ok( false !== strpos( (string) $ultimo, 'mee_lang_esito=coda' ), 'e si torna con il messaggio "traduzione avviata"' );

$GLOBALS['__filtri']['mee_lang_fornitori'] = array();
$GLOBALS['__opzioni']['mee_lang_coda'] = array();

/* Il modulo della coda: porta il gettone E il permesso. Le due rotte sono
   agganciate a wp_ajax (mai una che scrive senza gettone). */
ok( in_array( 'mee_lang_coda_pezzo_ajax', $GLOBALS['__azioni']['wp_ajax_mee_lang_coda_pezzo'] ?? array(), true ), 'la rotta AJAX del pezzo e\' agganciata' );
ok( in_array( 'mee_lang_prova_fornitore_ajax', $GLOBALS['__azioni']['wp_ajax_mee_lang_prova_fornitore'] ?? array(), true ), 'la rotta AJAX della prova e\' agganciata' );
$GLOBALS['__asset'] = array( 'style' => array(), 'script' => array(), 'localize' => array() );
$_GET = array( 'page' => 'mee-lang', 'scheda' => 'traduci', 'a' => 'de' );
mee_lang_asset_pannello( 'toplevel_page_mee-lang' );
$dati_js = $GLOBALS['__asset']['localize'][0][2] ?? array();
ok( ! empty( $dati_js['ajaxUrl'] ) && false !== strpos( (string) $dati_js['ajaxUrl'], 'admin-ajax.php' ), 'l\'indirizzo AJAX arriva al JavaScript da wp_localize_script' );
ok( 'nonce-mee_lang_coda' === ( $dati_js['nonce'] ?? '' ), 'e anche il gettone della coda, che le rotte controllano' );
ok( isset( $dati_js['avanzamento'], $dati_js['fatto'], $dati_js['fattoMale'] ), 'le frasi della barra sono tradotte e passate al JavaScript (niente frasi fisse nel .js)' );

$_POST = array();

/* ===================================================================== *
 * Le option nuove devono stare nell'elenco di quelle che si cancellano  *
 * ===================================================================== */
echo "\n--- le option nuove del pannello ---\n";

$cancella_dopo = mee_lang_cosa_si_cancella();
$voci_dopo     = array();
foreach ( array( 'opzioni', 'transient' ) as $gruppo ) {
	foreach ( (array) ( $cancella_dopo[ $gruppo ] ?? array() ) as $voce ) {
		$voci_dopo[] = $voce;
	}
}

ok( in_array( 'mee_lang_modello', $voci_dopo, true ), 'mee_lang_modello e\' nell\'elenco di mee_lang_cosa_si_cancella()' );
ok( in_array( 'mee_lang_glossario', $voci_dopo, true ), 'mee_lang_glossario e\' nell\'elenco di mee_lang_cosa_si_cancella()' );

/* mee_lang_coda la scrive coda.php, non pannello.php: si dice com'e' messa,
   senza farne una prova del pannello. */
$coda_cancellata = in_array( 'mee_lang_coda', $voci_dopo, true );
echo $coda_cancellata
	? "  ok   anche mee_lang_coda e' nell'elenco (il lead l'ha gia' messa)\n"
	: "  ok   mee_lang_coda NON e' ancora nell'elenco: la scrive coda.php, non pannello.php (lo fa il lead)\n";

/* ===================================================================== *
 * LE PROVE NUOVE DEL QUINTO GIRO: LA SCHEDA IMPORTA
 *
 * 1. la scheda Importa c'e' ed e' la QUARTA (Lingue / Traduci / SEO /
 *    Importa / Impostazioni);
 * 2. il ripiego: i lettori NON ci sono -> la scheda lo dice e non promette
 *    niente da importare, e nessuno muore;
 * 3. con WPML presente (finto): i numeri della fonte e il preventivo;
 * 4. cosa NON importo: termini, commenti e i plugin che non sappiamo leggere;
 * 5. le lingue non riconosciute hanno il loro <select>;
 * 6. la barra di avanzamento c'e' solo quando c'e' un lavoro in corso;
 * 7. il modulo porta gettone e permesso, e le tre azioni li controllano;
 * 8. le due rotte AJAX: agganciate, e senza permesso rispondono 403 (mai un
 *    fatal);
 * 9. le option nuove nell'elenco di quelle che si cancellano.
 *
 * ORDINE IMPORTANTE: i lettori finti si dichiarano DOPO la prova del ripiego.
 * ===================================================================== */

echo "\n--- la scheda Importa: la quinta, fra SEO e Impostazioni ---\n";

$schede_imp = mee_lang_schede();
ok( array_keys( $schede_imp ) === array( 'importa', 'lingue', 'traduci', 'negozio', 'seo', 'impostazioni' ), 'le schede sono sei e Importa e\' la PRIMA (' . implode( ',', array_keys( $schede_imp ) ) . ')' );
ok( isset( $schede_imp['importa'] ) && 'Import' === $schede_imp['importa'], 'la quinta scheda si chiama "Importa"' );

$pagina_imp = mee_lang_prova_corpo_funzione( (string) file_get_contents( __DIR__ . '/../includes/pannello.php' ), 'mee_lang_page_pannello' );
ok( false !== strpos( $pagina_imp, 'mee_lang_vista_importa' ), 'la pagina del pannello disegna davvero la scheda Importa' );

echo "\n--- senza i lettori: la scheda lo dice e non promette niente ---\n";

$GLOBALS['__opzioni'] = array( 'mee_lang_lingue' => array( 'de' ) );
$_GET                 = array( 'scheda' => 'importa' );

ob_start();
mee_lang_vista_importa();
$importa_senza = ob_get_clean();

/* [free-bilingue] Con nessun plugin multilingua acceso la scheda dice in chiaro
   che non c'e' niente da importare (il lettore risponde comunque l'elenco dei
   plugin che sa leggere, tutti spenti). Il contratto: dice che non c'e' niente
   da importare e non promette bottoni. */
ok( false !== strpos( $importa_senza, 'The readers are not installed yet' ) || false !== strpos( $importa_senza, 'I didn\'t find any other multilingual plugin' ), 'senza i lettori la scheda lo dice in chiaro, e non muore' );
ok( false === strpos( $importa_senza, 'Import now' ), 'senza lettori NON si mostra il bottone di import' );
ok( false === strpos( $importa_senza, 'mee_lang_import_avvia' ), 'e nemmeno il modulo dell\'avvio' );
ok( false === strpos( $importa_senza, 'Termini e contenuti che restano' ), 'senza un plugin da cui importare il riquadro «che restano» non si mostra: non direbbe niente di vero (31/10, ordine del titolare)' );

/* --- adesso i lettori ci sono (finti) --------------------------------- */

if ( ! function_exists( 'mee_lang_lettori' ) ) {
	function mee_lang_lettori() {
		$fuori = array();
		foreach ( array( 'wpml', 'polylang' ) as $codice ) {
			$dati = isset( $GLOBALS['__lettori_finti'][ $codice ] ) ? (array) $GLOBALS['__lettori_finti'][ $codice ] : array();
			$fuori[ $codice ] = array(
				'nome'     => ( 'wpml' === $codice ) ? 'WPML' : 'Polylang',
				'presente' => ! empty( $dati['presente'] ),
				'stringhe' => ( 'wpml' === $codice ),
				'nota'     => '',
			);
		}
		return $fuori;
	}
	function mee_lang_lettori_presenti() {
		$fuori = array();
		foreach ( mee_lang_lettori() as $codice => $dati ) {
			if ( ! empty( $dati['presente'] ) ) {
				$fuori[] = $codice;
			}
		}
		return $fuori;
	}
	function mee_lang_lettore_lingue( $fonte ) {
		$dati = isset( $GLOBALS['__lettori_finti'][ $fonte ] ) ? (array) $GLOBALS['__lettori_finti'][ $fonte ] : array();
		return isset( $dati['lingue'] ) ? (array) $dati['lingue'] : array();
	}
	function mee_lang_lettore_lingua_base( $fonte ) {
		$dati = isset( $GLOBALS['__lettori_finti'][ $fonte ] ) ? (array) $GLOBALS['__lettori_finti'][ $fonte ] : array();
		return isset( $dati['base'] ) ? (string) $dati['base'] : '';
	}
	function mee_lang_lettore_gruppi( $fonte, $da = 0, $quanti = 50 ) {
		unset( $fonte, $da, $quanti );
		/* La scheda non legge i gruppi: il preventivo e' gia' tutto nei numeri
		   qui sotto. Torna vuoto, e va bene cosi'. */
		return array();
	}
	function mee_lang_lettore_quanti_gruppi( $fonte ) {
		$dati = isset( $GLOBALS['__lettori_finti'][ $fonte ] ) ? (array) $GLOBALS['__lettori_finti'][ $fonte ] : array();
		return (int) ( isset( $dati['gruppi'] ) ? $dati['gruppi'] : 0 );
	}
	function mee_lang_lettore_orfani( $fonte ) {
		$dati = isset( $GLOBALS['__lettori_finti'][ $fonte ] ) ? (array) $GLOBALS['__lettori_finti'][ $fonte ] : array();
		return (int) ( isset( $dati['orfani'] ) ? $dati['orfani'] : 0 );
	}
	function mee_lang_lettore_stringhe( $fonte, $da = 0, $quanti = 100 ) {
		unset( $fonte, $da, $quanti );
		return array();
	}
	function mee_lang_lettore_quante_stringhe( $fonte ) {
		$dati = isset( $GLOBALS['__lettori_finti'][ $fonte ] ) ? (array) $GLOBALS['__lettori_finti'][ $fonte ] : array();
		return (int) ( isset( $dati['stringhe'] ) ? $dati['stringhe'] : 0 );
	}
	function mee_lang_lettore_dry_run( $fonte ) {
		$dati = isset( $GLOBALS['__lettori_finti'][ $fonte ] ) ? (array) $GLOBALS['__lettori_finti'][ $fonte ] : array();
		if ( empty( $dati['presente'] ) ) {
			return array();
		}
		return array(
			'lingue'      => (array) $dati['lingue'],
			'base'        => (string) $dati['base'],
			'gruppi'      => (int) $dati['gruppi'],
			'orfani'      => (int) $dati['orfani'],
			'post'        => (int) $dati['post'],
			'stringhe'    => (int) $dati['stringhe'],
			'termini'     => (int) $dati['termini'],
			'commenti'    => (int) $dati['commenti'],
			'ignote'      => (array) $dati['ignote'],
			'ignote_post' => (int) ( $dati['ignote_post'] ?? 0 ),
		);
	}
	function mee_lang_import_mappa_lingue( $fonte ) {
		$dati = isset( $GLOBALS['__lettori_finti'][ $fonte ] ) ? (array) $GLOBALS['__lettori_finti'][ $fonte ] : array();
		return isset( $dati['mappa'] ) ? (array) $dati['mappa'] : array();
	}
}

/* Il mondo finto: WPML con quattro lingue, 84 gruppi, 312 stringhe, 41
   termini, 3 commenti e due lingue che non riconosciamo. */
$GLOBALS['__lettori_finti'] = array(
	'wpml'     => array(
		'presente' => true,
		'base'     => 'it',
		'lingue'   => array(
			'it' => array( 'locale' => 'it_IT', 'nome' => 'Italiano' ),
			'de' => array( 'locale' => 'de_DE', 'nome' => 'Tedesco' ),
			'en' => array( 'locale' => 'en_GB', 'nome' => 'Inglese' ),
			'fr' => array( 'locale' => 'fr_FR', 'nome' => 'Francese' ),
		),
		'mappa'    => array( 'it' => 'it', 'de' => 'de', 'en' => 'en', 'fr' => 'fr', 'xx' => '', 'zz' => '' ),
		'gruppi'   => 84,
		'orfani'   => 6,
		'post'     => 173,
		'stringhe' => 312,
		'termini'  => 41,
		'commenti' => 3,
		'ignote'   => array( 'xx', 'zz' ),
	),
	'polylang' => array( 'presente' => false ),
);

echo "\n--- con WPML presente: i numeri, il preventivo e il bottone ---\n";

$GLOBALS['__opzioni'] = array( 'mee_lang_lingue' => array( 'de' ) );
$GLOBALS['__opzioni']['mee_lang_import'] = array();
$_GET = array( 'scheda' => 'importa' );

/* [9/11/2026] La scheda non calcola piu' il preventivo da sola (ci metteva un
   minuto): qui glielo passiamo noi, come fa il bottone quando lo si preme. */
$GLOBALS['mee_lang_prova_precalcolata'] = array( 'wpml' => mee_lang_import_prova( 'wpml' ) );

ob_start();
mee_lang_vista_importa();
$importa = ob_get_clean();

ok( false !== strpos( $importa, 'I found WPML on this site: 4 languages, 84 pages, 312 translated strings.' ), 'la prima riga dice cosa ha trovato, con i numeri veri (4 lingue, 84 gruppi, 312 stringhe)' );
ok( false === strpos( $importa, 'Non ho trovato nessun altro plugin multilingue' ), 'con WPML presente NON dice che non ha trovato niente' );
ok( false !== strpos( $importa, 'Let&#039;s see what would be imported' ), 'c\'e\' il bottone della prova a vuoto' );
ok( false !== strpos( $importa, 'Import now' ), 'e c\'e\' il bottone che importa davvero' );

/* [13/11/2026] Ordine del titolare: «se e' importato e' importato». WPML riacceso a mano dopo un
   import finito: la scheda lo rispegne e non ripropone l'anteprima. */
if ( ! function_exists( 'deactivate_plugins' ) ) {
	function deactivate_plugins( $plugins, $silent = false ) {
		$GLOBALS['__opzioni']['active_plugins'] = array_values( array_diff( (array) $GLOBALS['__opzioni']['active_plugins'], (array) $plugins ) );
	}
}
$mee_lang_salva_opzioni = $GLOBALS['__opzioni'];
$GLOBALS['__opzioni']['mee_lang_import_fatto'] = array( 'wpml' => 'lavoro-1' );
$GLOBALS['__opzioni']['active_plugins']        = array( 'sitepress-multilingual-cms/sitepress.php', 'woocommerce/woocommerce.php' );
ob_start();
mee_lang_vista_importa();
$importa_fatto = ob_get_clean();
ok( false === strpos( $importa_fatto, 'Let&#039;s see what would be imported' ), 'import gia\' fatto: niente piu\' anteprima' );
ok( false === strpos( $importa_fatto, 'Import now' ), 'import gia\' fatto: niente bottone per importare di nuovo' );
ok( array( 'woocommerce/woocommerce.php' ) === $GLOBALS['__opzioni']['active_plugins'], 'WPML riacceso a mano viene rispento, WooCommerce resta acceso' );
/* [13/11/2026] Import finito con lo zip vecchio: niente mee_lang_import_fatto, ma il lavoro finito c'e'. */
$GLOBALS['__opzioni']['mee_lang_import_fatto'] = array();
$GLOBALS['__opzioni']['mee_lang_import']        = array();
$GLOBALS['__opzioni']['mee_lang_import_lingue'] = array( 'imp_vecchio' => array( 'it' => 'it' ) );
$GLOBALS['__opzioni']['active_plugins']        = array( 'sitepress-multilingual-cms/sitepress.php', 'woocommerce/woocommerce.php' );
ob_start();
mee_lang_vista_importa();
$importa_vecchio = ob_get_clean();
ok( false === strpos( $importa_vecchio, 'Let&#039;s see what would be imported' ), 'import finito col vecchio zip: niente piu\' anteprima' );
ok( array( 'woocommerce/woocommerce.php' ) === $GLOBALS['__opzioni']['active_plugins'], 'import finito col vecchio zip: WPML rispento, WooCommerce acceso' );
$GLOBALS['__opzioni'] = $mee_lang_salva_opzioni;

/* [23/11/2026] Revisione wordpress.org (titolare: «Se c'e' qualche dubbio, togliamo tutti i dubbi»): con UNA lingua di
   traduzione, prima di «Import now» si sceglie la lingua, si dice quante restano nel vecchio plugin, e una casella
   accesa di serie decide se il vecchio plugin si spegne a import finito. Senza la spunta non si spegne mai. */
if ( ! function_exists( 'mee_lang_lettore_chiama' ) ) {
	function mee_lang_lettore_chiama( $fonte, $azione, $argomenti = array() ) { return $GLOBALS['__lettori_finti'][ $fonte ][ $azione ] ?? null; }
}
$mee_lang_max_prima        = $GLOBALS['__max_lingue'];
$GLOBALS['__max_lingue']   = 1;
$GLOBALS['__opzioni']      = array( 'mee_lang_lingue' => array(), 'mee_lang_import' => array() );
ob_start();
mee_lang_vista_importa();
$importa_una = ob_get_clean();
ok( false !== strpos( $importa_una, 'name="mee_lang_tieni"' ), 'una lingua: c\'e\' il menu per scegliere la lingua da importare' );
ok( 1 === preg_match( '/The other \d+ languages are not imported; they stay in the old plugin/', $importa_una ), 'una lingua: dice quante lingue restano nel vecchio plugin' );
ok( false !== strpos( $importa_una, 'name="mee_lang_spegni_fonte" value="1" checked' ) && false !== strpos( $importa_una, 'name="mee_lang_spegni_fonte" value="0"' ), 'una lingua: la casella «spegni il vecchio plugin» c\'e\' ed e\' accesa di serie' );
ok( false !== strpos( $importa_una, 'Turn off the old plugin and its add-ons when the import finishes (recommended)' ), 'una lingua: la casella dice cosa fa' );
$GLOBALS['__max_lingue'] = $mee_lang_max_prima;
/* La scelta arriva al motore: casella tolta = il vecchio plugin resta acceso, anche riaprendo la scheda. */
$GLOBALS['__opzioni']['mee_lang_import_lascia_acceso'] = array();
$_POST = array( 'mee_lang_fonte' => 'wpml', 'mee_lang_spegni_fonte' => '0' );
mee_lang_import_ricorda_spegni( 'wpml' );
ok( array( 'wpml' => 1 ) === get_option( 'mee_lang_import_lascia_acceso', array() ), 'casella tolta: si ricorda di lasciare acceso il vecchio plugin' );
$GLOBALS['__opzioni']['active_plugins'] = array( 'sitepress-multilingual-cms/sitepress.php', 'woocommerce/woocommerce.php' );
mee_lang_import_spegni_fonte( 'wpml', 'lavoro-x' );
ok( in_array( 'sitepress-multilingual-cms/sitepress.php', $GLOBALS['__opzioni']['active_plugins'], true ), 'casella tolta: a import finito WPML resta acceso' );
$_POST = array( 'mee_lang_fonte' => 'wpml', 'mee_lang_spegni_fonte' => '1' );
mee_lang_import_ricorda_spegni( 'wpml' );
mee_lang_import_spegni_fonte( 'wpml', 'lavoro-x' );
ok( array() === get_option( 'mee_lang_import_lascia_acceso', array() ) && array( 'woocommerce/woocommerce.php' ) === $GLOBALS['__opzioni']['active_plugins'], 'casella spuntata: a import finito WPML si spegne come prima' );
$_POST = array( 'mee_lang_fonte' => 'wpml' );
mee_lang_import_ricorda_spegni( 'wpml' );
ok( array() === get_option( 'mee_lang_import_lascia_acceso', array() ), 'modulo senza casella (Pro con piu\' lingue): si spegne come prima' );
$_POST = array();
$GLOBALS['__opzioni'] = $mee_lang_salva_opzioni;
/* [9/11/2026] Il preventivo NON si calcola aprendo la scheda (ci metteva un
   minuto): lo chiede il bottone, con la sua chiamata. La pagina si apre subito. */
ok( false !== strpos( $importa, 'Importing 173 pages into 4 languages.' ), 'col preventivo passato, la scheda lo mostra' );
ok( false === strpos( $importa, 'only one valid page' ), 'la riga dei gruppi senza traduzione non c\'e\' piu\'' );
ok( false !== strpos( $importa, '2 languages I do not recognize: pick them.' ), 'comprese le lingue da scegliere a mano' );
ok( false !== strpos( $importa, 'At the end of the import the old plugin' ), 'e in fondo la riga del dopo: il vecchio plugin si spegne da solo e l\'annulla lo riaccende (31/10)' );

echo "\n--- le lingue non riconosciute hanno il loro select ---\n";

ok( false !== strpos( $importa, 'name="mee_lang_lingua[xx]"' ) && false !== strpos( $importa, 'name="mee_lang_lingua[zz]"' ), 'ogni lingua non riconosciuta ha il suo <select>' );
ok( false !== strpos( $importa, 'Don&#039;t import this language' ), 'e si puo\' scegliere di non importarla' );
ok( substr_count( $importa, 'Don&#039;t import this language' ) >= 2, 'l\'opzione c\'e\' per tutte e due le lingue' );

echo "\n--- le pagine che restano fuori se non si conferma niente ---\n";

/* Con delle pagine dietro le lingue che non riconosciamo: si dice QUANTE
   restano fuori, e non si promette che arrivino lo stesso. */
$GLOBALS['__opzioni'] = array( 'mee_lang_lingue' => array( 'de' ), 'mee_lang_import' => array() );
$_GET                 = array( 'scheda' => 'importa' );
$GLOBALS['__lettori_finti']['wpml']['ignote_post'] = 5;

$GLOBALS['mee_lang_prova_precalcolata'] = array( 'wpml' => mee_lang_import_prova( 'wpml' ) );

ob_start();
mee_lang_vista_importa();
$importa_fuori = ob_get_clean();

ok( false !== strpos( $importa_fuori, '5 pages stay out' ), 'sotto i <select> si dice quante pagine restano fuori se non si conferma niente (5)' );
ok( false !== strpos( $importa_fuori, 'I will not bring them in' ), 'e NON si promette che le pagine arrivino comunque: si dice che restano fuori' );
ok( false !== strpos( $importa_fuori, 'mee-lang-importa-ignote-fuori' ), 'la riga nuova ha la sua classe, per il vestito' );
ok( false !== strpos( $importa_fuori, 'pages are in languages I do not recognize' ), 'e fra i problemi c\'e\' la frase nuova sulle PAGINE, non solo sulle lingue' );

/* Senza pagine dietro le lingue ignote la riga NON c'e', e nemmeno la frase. */
$GLOBALS['__lettori_finti']['wpml']['ignote_post'] = 0;
$GLOBALS['mee_lang_prova_precalcolata'] = array( 'wpml' => mee_lang_import_prova( 'wpml' ) );
ob_start();
mee_lang_vista_importa();
$importa_zero = ob_get_clean();

ok( false === strpos( $importa_zero, 'restano fuori' ), 'con ignote_post = 0 la riga NON compare' );
ok( false === strpos( $importa_zero, 'I will not bring' ), 'e nemmeno la frase dei problemi sulle pagine ignote' );

/* Una pagina sola: la frase va al singolare. */
$GLOBALS['__lettori_finti']['wpml']['ignote_post'] = 1;
$GLOBALS['mee_lang_prova_precalcolata'] = array( 'wpml' => mee_lang_import_prova( 'wpml' ) );
ob_start();
mee_lang_vista_importa();
$importa_una = ob_get_clean();

ok( false !== strpos( $importa_una, '1 page stays out' ), 'con UNA pagina la riga va al singolare' );
ok( false !== strpos( $importa_una, 'I will not bring it in' ), 'e la frase dei problemi pure' );

$GLOBALS['__lettori_finti']['wpml']['ignote_post'] = 0;

echo "\n--- cosa NON importo: onesto e chiaro ---\n";

ok( false !== strpos( $importa, 'Translated categories and tags (41)' ), 'il riquadro cita i termini tradotti (41)' );
ok( false !== strpos( $importa, 'Translated comments (3)' ), 'e i commenti tradotti (3)' );
ok( false !== strpos( $importa, 'stay where they are' ), 'e dice che i commenti restano dove sono' );
ok( false === strpos( $importa, 'non li so ancora leggere: TranslatePress' ) && false === strpos( $importa, 'qTranslate,' ) && false === strpos( $importa, 'WPGlobus,' ), 'TranslatePress, qTranslate e WPGlobus si importano: non sono piu\' fra quelli che non sappiamo leggere (31/10)' );
ok( false === strpos( $importa, 'a mano' ) && false === strpos( $importa, 'Falange' ), 'niente piu\' «li rimettiamo dentro a mano» e niente «Falange» (31/10, ordine del titolare)' );

echo "\n--- il modulo: gettone e permesso ---\n";

ok( false !== strpos( $importa, 'name="_wpnonce"' ), 'il modulo dell\'import porta il gettone di sicurezza' );
ok( false !== strpos( $importa, 'value="nonce-mee_lang_import_avvia"' ), 'col gettone giusto per l\'avvio' );
ok( false !== strpos( $importa, 'name="mee_lang_fonte" value="wpml"' ), 'e dice da quale plugin sta importando' );

$sorgente_imp = (string) file_get_contents( __DIR__ . '/../includes/pannello.php' );
$azioni_imp   = array(
	'mee_lang_import_avvia_azione'   => 'mee_lang_import_avvia',
	'mee_lang_import_ferma_azione'   => 'mee_lang_import_ferma',
	'mee_lang_import_annulla_azione' => 'mee_lang_import_annulla',
);
foreach ( $azioni_imp as $funzione_imp => $azione_imp ) {
	$corpo_imp = mee_lang_prova_corpo_funzione( $sorgente_imp, $funzione_imp );
	ok( '' !== $corpo_imp, "l'azione $azione_imp ha la sua funzione ($funzione_imp)" );
	ok( false !== strpos( $corpo_imp, "check_admin_referer( '$azione_imp' )" ), "l'azione $azione_imp controlla il suo gettone" );
	ok( false !== strpos( $corpo_imp, "current_user_can( 'manage_options' )" ), "l'azione $azione_imp controlla il permesso" );
}

/* Il gettone e il permesso si controllano DAVVERO, non solo sulla carta. */
$GLOBALS['__puo']      = false;
$GLOBALS['__redirect'] = array();
$bloccata              = '';
$_POST                 = array( 'action' => 'mee_lang_import_avvia', 'mee_lang_fonte' => 'wpml' );
try {
	mee_lang_import_avvia_azione();
	$bloccata = 'nessun blocco';
} catch ( RuntimeException $e ) {
	$bloccata = $e->getMessage();
}
ok( false !== strpos( $bloccata, 'wp_die' ), 'senza permesso l\'import non parte (' . $bloccata . ')' );
ok( array() === $GLOBALS['__redirect'], 'e non si e\' tornati al pannello: non si e\' scritto niente' );

/* Con il permesso ma senza gettone: si ferma lo stesso. */
$GLOBALS['__puo'] = true;
$bloccata         = '';
$_POST            = array( 'action' => 'mee_lang_import_avvia', 'mee_lang_fonte' => 'wpml' );
try {
	mee_lang_import_avvia_azione();
	$bloccata = 'nessun blocco';
} catch ( RuntimeException $e ) {
	$bloccata = $e->getMessage();
}
ok( false !== strpos( $bloccata, 'nonce_' ), 'senza gettone l\'import non parte (' . $bloccata . ')' );

/* Con permesso e gettone giusti il lavoro parte davvero, e la lingua
   confermata a mano arriva al motore. */
$GLOBALS['__puo']      = true;
$GLOBALS['__redirect'] = array();
$GLOBALS['__opzioni']['mee_lang_import']        = array();
$GLOBALS['__opzioni']['mee_lang_import_lingue'] = array();
$_POST = array(
	'action'            => 'mee_lang_import_avvia',
	'mee_lang_fonte'    => 'wpml',
	'mee_lang_lingua'   => array( 'xx' => 'de', 'zz' => '' ),
	'_wpnonce'          => 'nonce-mee_lang_import_avvia',
);
try {
	mee_lang_import_avvia_azione();
} catch ( RuntimeException $e ) {
	unset( $e );
}
$lavori_avviati = (array) get_option( 'mee_lang_import' );
$indirizzo_imp  = (string) ( $GLOBALS['__redirect'][0] ?? '' );
ok( 1 === count( $lavori_avviati ), 'con gettone e permesso l\'import parte: c\'e\' un lavoro' );
$primo_lavoro = reset( $lavori_avviati );
ok( is_array( $primo_lavoro ) && 84 === (int) $primo_lavoro['totale'], 'e sa quante pagine deve importare (84 gruppi)' );
ok( 'wpml' === $primo_lavoro['fonte'], 'e da quale plugin' );
ok( false !== strpos( $indirizzo_imp, 'mee_lang_esito=import_avviato' ), 'e si torna con il messaggio "import avviato"' );
ok( false !== strpos( $indirizzo_imp, 'scheda=importa' ), 'sulla scheda Importa' );
$mappa_salvata = (array) get_option( 'mee_lang_import_lingue' );
$mappa_lavoro  = reset( $mappa_salvata );
// SOLO-PRO ok( is_array( $mappa_lavoro ) && 'de' === ( $mappa_lavoro['xx'] ?? '' ), 'la lingua confermata a mano arriva al motore (xx => de)' ); /* SOLO-PRO: conferma a mano di PIU' lingue ignote; nel Free si sceglie una sola lingua con mee_lang_tieni */
// SOLO-PRO ok( array_key_exists( 'zz', (array) $mappa_lavoro ) && '' === $mappa_lavoro['zz'], '"non importare questa lingua" resta una scelta valida (zz => vuoto)' ); /* SOLO-PRO: come sopra */

echo "\n--- la barra di avanzamento dell'import ---\n";

/* Nessun lavoro: la barra dell'import NON c'e'. */
$GLOBALS['__opzioni']['mee_lang_import'] = array();
$_GET = array( 'scheda' => 'importa' );
ob_start();
mee_lang_vista_importa();
$importa_senza_barra = ob_get_clean();
ok( false === strpos( $importa_senza_barra, 'id="mee-lang-importa"' ), 'senza nessun lavoro in corso la barra dell\'import NON compare' );

/* Con un lavoro in corso: la barra c'e' e dice i numeri. */
$GLOBALS['__opzioni']['mee_lang_import'] = array(
	'imp-1' => array(
		'id' => 'imp-1', 'fonte' => 'wpml', 'totale' => 84, 'fatti' => 25,
		'stato' => 'in_corso', 'creato' => time(), 'fase' => 'gruppi',
	),
);
ob_start();
mee_lang_vista_importa();
$importa_con_barra = ob_get_clean();

ok( false !== strpos( $importa_con_barra, 'id="mee-lang-importa"' ), 'con un lavoro in corso la barra compare' );
ok( false !== strpos( $importa_con_barra, 'Imported 25 of 84 pages' ), 'e dice a che punto e\': "Imported 25 of 84 pages"' );
ok( false !== strpos( $importa_con_barra, 'data-mee-lang-lavoro="imp-1"' ), 'porta l\'id del lavoro, cosi\' il JavaScript lo puo\' richiamare' );
ok( preg_match( '/id="mee-lang-importa-pieno" style="width:30%"/', $importa_con_barra ) === 1, 'la barra e\' piena al 30 per cento (25 su 84)' );
ok( false !== strpos( $importa_con_barra, esc_html( "Stop the import" ) ), 'e c\'e\' il bottone per fermare il lavoro' );
ok( false !== strpos( $importa_con_barra, esc_html( "Undo the import" ) ), 'e il bottone per annullare' );
ok( false !== strpos( $importa_con_barra, 'It only removes mee-lang data' ), 'con la conferma scritta in chiaro: si tolgono solo i nostri dati' );
ok( false !== strpos( $importa_con_barra, 'data-mee-lang-conferma' ), 'e la conferma passa dal JavaScript che c\'e\' gia\'' );

echo "\n--- le due rotte AJAX dell'import ---\n";

ok( in_array( 'mee_lang_import_pezzo_ajax', $GLOBALS['__azioni']['wp_ajax_mee_lang_import_pezzo'] ?? array(), true ), 'la rotta AJAX del pezzo d\'import e\' agganciata' );
ok( in_array( 'mee_lang_import_prova_ajax', $GLOBALS['__azioni']['wp_ajax_mee_lang_import_prova'] ?? array(), true ), 'la rotta AJAX del preventivo e\' agganciata' );
ok( in_array( 'mee_lang_import_avvia_azione', $GLOBALS['__azioni']['admin_post_mee_lang_import_avvia'] ?? array(), true ), 'l\'azione "Importa adesso" risponde ad admin_post' );
ok( in_array( 'mee_lang_import_ferma_azione', $GLOBALS['__azioni']['admin_post_mee_lang_import_ferma'] ?? array(), true ), 'l\'azione "Ferma l\'import" risponde ad admin_post' );
ok( in_array( 'mee_lang_import_annulla_azione', $GLOBALS['__azioni']['admin_post_mee_lang_import_annulla'] ?? array(), true ), 'l\'azione "Annulla l\'import" risponde ad admin_post' );

/* Senza permesso: errore 403, mai un errore fatale. */
$GLOBALS['__puo']  = false;
$GLOBALS['__json'] = array();
$_POST             = array( 'action' => 'mee_lang_import_prova', 'fonte' => 'wpml', 'nonce' => 'nonce-mee_lang_import' );
try {
	mee_lang_import_prova_ajax();
} catch ( RuntimeException $e ) {
	unset( $e );
}
ok( 'errore' === ( $GLOBALS['__json']['esito'] ?? '' ), 'senza permesso la rotta del preventivo risponde con un errore, non muore' );
ok( 403 === ( $GLOBALS['__json']['codice'] ?? 0 ), 'e con il codice 403' );

/* Con permesso e gettone: torna l'HTML del preventivo. */
$GLOBALS['__puo']  = true;
$GLOBALS['__json'] = array();
$_POST             = array( 'action' => 'mee_lang_import_prova', 'fonte' => 'wpml', 'nonce' => 'nonce-mee_lang_import' );
try {
	mee_lang_import_prova_ajax();
} catch ( RuntimeException $e ) {
	unset( $e );
}
$dati_prova = isset( $GLOBALS['__json']['dati'] ) ? (array) $GLOBALS['__json']['dati'] : array();
ok( 'successo' === ( $GLOBALS['__json']['esito'] ?? '' ), 'con permesso e gettone la rotta del preventivo risponde' );
ok( isset( $dati_prova['html'] ) && false !== strpos( (string) $dati_prova['html'], 'Importing 173 pages' ), 'e dentro c\'e\' l\'HTML del preventivo' );
ok( isset( $dati_prova['ignote'] ) && array( 'xx', 'zz' ) === $dati_prova['ignote'], 'con le lingue da confermare' );

/* La rotta del pezzo: risponde con i numeri del lavoro. */
$GLOBALS['__json'] = array();
$_POST             = array( 'action' => 'mee_lang_import_pezzo', 'lavoro' => 'imp-1', 'quanti' => '2', 'nonce' => 'nonce-mee_lang_import' );
try {
	mee_lang_import_pezzo_ajax();
} catch ( RuntimeException $e ) {
	unset( $e );
}
ok( 'successo' === ( $GLOBALS['__json']['esito'] ?? '' ), 'la rotta del pezzo d\'import risponde' );
$dati_pezzo = isset( $GLOBALS['__json']['dati'] ) ? (array) $GLOBALS['__json']['dati'] : array();
ok( isset( $dati_pezzo['fatti'], $dati_pezzo['totale'], $dati_pezzo['stato'] ), 'e la risposta ha i campi che il JavaScript si aspetta' );

/* Il JavaScript nuovo: agganciato, senza frasi italiane scritte a mano. */
$inline_imp = isset( $GLOBALS['__asset']['inline'] ) ? (array) $GLOBALS['__asset']['inline'] : array();
ok( array() !== $inline_imp, 'il JavaScript della scheda Importa si aggancia al pannello (wp_add_inline_script)' );
$js_imp = isset( $inline_imp[0][1] ) ? (string) $inline_imp[0][1] : '';
ok( false !== strpos( $js_imp, 'mee_lang_import_pezzo' ), 'e chiama la rotta del pezzo' );
ok( false !== strpos( $js_imp, 'mee_lang_import_prova' ), 'e quella del preventivo' );
ok( false !== strpos( $js_imp, 'nonceImport' ), 'col gettone dell\'import, non quello della coda' );
ok( false === strpos( $js_imp, 'Importate ' ) && false === strpos( $js_imp, 'Fatto:' ), 'nel JavaScript non c\'e\' nessuna frase italiana scritta a mano: arrivano tutte da wp_localize_script' );

$dati_js_imp = $GLOBALS['__asset']['localize'][0][2] ?? array();
ok( 'nonce-mee_lang_import' === ( $dati_js_imp['nonceImport'] ?? '' ), 'il gettone dell\'import arriva al JavaScript' );
ok( isset( $dati_js_imp['importFatto'] ) && '' !== $dati_js_imp['importFatto'], 'e le frasi della barra dell\'import sono tradotte' );
ok( 'nonce-mee_lang_coda' === ( $dati_js_imp['nonce'] ?? '' ), 'e il gettone della coda resta quello di prima (non si e\' rotto niente)' );

/* Il vestito nuovo: solo classi nostre. */
$css_imp = (string) preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( __DIR__ . '/../assets/css/pannello.css' ) );
ok( false !== strpos( $css_imp, '.mee-lang-importa-non' ), 'il css ha il riquadro "Cosa NON importo"' );
ok( false !== strpos( $css_imp, '.mee-lang-importa-problemi' ), 'e la lista dei problemi del preventivo' );

$GLOBALS['__puo'] = false;
$_POST            = array();
$_GET             = array();

echo "\n--- le option dell'import devono stare nell'elenco di quelle che si cancellano ---\n";

/* QUESTE TRE PROVE SONO ROSSE FINCHE' IL LEAD NON AGGIUNGE LE OPTION A
   `mee_lang_cosa_si_cancella()` IN attivazione.php. E' il segnale giusto, non
   un guasto: attivazione.php non e' nel perimetro dello scrittore B. */
ok( in_array( 'mee_lang_import', $voci_dopo, true ), 'mee_lang_import e\' nell\'elenco di mee_lang_cosa_si_cancella() (lo deve aggiungere il lead in attivazione.php)' );
ok( in_array( 'mee_lang_import_toccati', $voci_dopo, true ), 'mee_lang_import_toccati e\' nell\'elenco di mee_lang_cosa_si_cancella() (lo deve aggiungere il lead in attivazione.php)' );
ok( in_array( 'mee_lang_import_lingue', $voci_dopo, true ), 'mee_lang_import_lingue e\' nell\'elenco di mee_lang_cosa_si_cancella() (lo deve aggiungere il lead in attivazione.php)' );

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
