<?php
/**
 * Arbitro della coda dei lavori di mee-lang (includes/coda.php).
 *
 * PHP puro, con un WordPress finto scritto a mano: le pagine sono finte, la
 * memoria e' un dizionario in RAM, il fornitore e' una funzione che risponde
 * sempre la stessa cosa. Quello che si prova qui non e' la traduzione: e' che i
 * lavori si facciano **a blocchi**, che un errore non fermi tutto, e che il
 * lavoro salvato non gonfi il database.
 *
 * Le tre prove che contano di piu':
 *  - n.3: `$quanti = 3` fa TRE pagine, non tutte (e' la ragione per cui la coda
 *    esiste: su un hosting da 30 secondi, 200 pagine in un colpo vanno in
 *    timeout a meta');
 *  - n.5: una pagina che fallisce NON ferma le altre, e il messaggio dice quante
 *    sono andate male;
 *  - n.10: nell'option non c'e' il testo delle pagine, solo gli ID.
 */

define( 'ABSPATH', __DIR__ . '/' );

if ( ! defined( 'DAY_IN_SECONDS' ) ) {
	define( 'DAY_IN_SECONDS', 86400 );
}

/* -------------------------------------------------------------------------
 * WordPress finto
 * ---------------------------------------------------------------------- */

$GLOBALS['__opzioni']       = array();
$GLOBALS['__filtri']        = array();
$GLOBALS['__azioni']        = array();
$GLOBALS['__pagine']        = array(); /* id => oggetto post */
$GLOBALS['__copie']         = array(); /* id => lingua (la copia finta) */
$GLOBALS['__meta']          = array(); /* id => array( chiave => valore ) */
$GLOBALS['__salvati']       = array(); /* id => array dei campi salvati */
$GLOBALS['__pagina_rotonda'] = 0;      /* l'id della pagina che deve fallire */
$GLOBALS['__prossimo_id']   = 1000;
$GLOBALS['__puo']           = true;
$GLOBALS['__json']          = array();
$GLOBALS['__memoria']       = array();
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
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $testo ) { return trim( preg_replace( '/[\r\n\t]+/', ' ', (string) $testo ) ); }
}
if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $chiave ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $chiave ) ); }
}
if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $valore ) { return is_string( $valore ) ? stripslashes( $valore ) : $valore; }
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

/* L'errore di WordPress e le risposte JSON: la prova le intercetta come
   eccezioni, perche' dopo `wp_send_json_*` WordPress fa `exit`. */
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
		public function get_error_code() { return isset( $this->codici[0] ) ? $this->codici[0] : ''; }
		public function get_error_message() { return isset( $this->messaggi[0] ) ? $this->messaggi[0] : ''; }
	}
}
if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $cosa ) { return $cosa instanceof WP_Error; }
}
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
if ( ! function_exists( 'wp_verify_nonce' ) ) {
	function wp_verify_nonce( $nonce, $azione = -1 ) {
		return ( is_string( $nonce ) && 'nonce-' . $azione === $nonce ) ? 1 : false;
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
if ( ! function_exists( 'current_user_can' ) ) {
	function current_user_can( $capacita ) {
		unset( $capacita );
		return ! empty( $GLOBALS['__puo'] );
	}
}

/* Le pagine e i post finti. */
if ( ! function_exists( 'get_posts' ) ) {
	function get_posts( $argomenti = array() ) {
		$argomenti = (array) $argomenti;

		/* La chiamata di ripiego di mee_lang_coda_ha_copia(): cerca una copia
		   con il meta mee_lang. Nel doppio la risposta sta in __meta. */
		if ( isset( $argomenti['meta_key'] ) && 'mee_lang' === $argomenti['meta_key'] ) {
			$trovate = array();
			$lingua  = isset( $argomenti['meta_value'] ) ? (string) $argomenti['meta_value'] : '';
			foreach ( (array) $GLOBALS['__meta'] as $id => $meta ) {
				if ( isset( $meta['mee_lang'] ) && (string) $meta['mee_lang'] === $lingua ) {
					$trovate[] = (int) $id;
				}
			}
			return $trovate;
		}

		$tipo = isset( $argomenti['post_type'] ) ? (string) $argomenti['post_type'] : 'post';
		$fuori = array();
		foreach ( (array) $GLOBALS['__pagine'] as $id => $post ) {
			if ( $post->post_type === $tipo && 'publish' === $post->post_status ) {
				$fuori[] = $post;
			}
		}
		return $fuori;
	}
}
if ( ! function_exists( 'get_post' ) ) {
	function get_post( $id ) {
		$id = (int) $id;
		return isset( $GLOBALS['__pagine'][ $id ] ) ? $GLOBALS['__pagine'][ $id ] : null;
	}
}
if ( ! function_exists( 'wp_insert_post' ) ) {
	function wp_insert_post( $campi, $errore = false ) {
		unset( $errore );
		$campi = (array) $campi;
		$id    = $GLOBALS['__prossimo_id']++;
		$post  = new stdClass();
		$post->ID           = $id;
		$post->post_type    = isset( $campi['post_type'] ) ? (string) $campi['post_type'] : 'page';
		$post->post_status  = 'publish';
		$post->post_title   = isset( $campi['post_title'] ) ? (string) $campi['post_title'] : '';
		$post->post_content = isset( $campi['post_content'] ) ? (string) $campi['post_content'] : '';
		$post->post_excerpt = isset( $campi['post_excerpt'] ) ? (string) $campi['post_excerpt'] : '';
		$GLOBALS['__pagine'][ $id ] = $post;

		return $id;
	}
}
if ( ! function_exists( 'wp_update_post' ) ) {
	function wp_update_post( $campi, $errore = false ) {
		unset( $errore );
		$campi = (array) $campi;
		$id    = isset( $campi['ID'] ) ? (int) $campi['ID'] : 0;
		if ( $id <= 0 ) {
			return new WP_Error( 'invalid_post', 'ID mancante' );
		}
		$GLOBALS['__salvati'][ $id ] = $campi;
		if ( isset( $GLOBALS['__pagine'][ $id ] ) ) {
			foreach ( array( 'post_content', 'post_title', 'post_excerpt' ) as $campo ) {
				if ( isset( $campi[ $campo ] ) ) {
					$GLOBALS['__pagine'][ $id ]->$campo = (string) $campi[ $campo ];
				}
			}
		}

		return $id;
	}
}
if ( ! function_exists( 'update_post_meta' ) ) {
	function update_post_meta( $id, $chiave, $valore ) {
		$GLOBALS['__meta'][ (int) $id ][ (string) $chiave ] = $valore;
		return true;
	}
}
if ( ! function_exists( 'get_post_meta' ) ) {
	function get_post_meta( $id, $chiave = '', $singolo = false ) {
		unset( $singolo );
		$id = (int) $id;
		if ( '' === (string) $chiave ) {
			return isset( $GLOBALS['__meta'][ $id ] ) ? $GLOBALS['__meta'][ $id ] : array();
		}
		if ( isset( $GLOBALS['__meta'][ $id ][ (string) $chiave ] ) ) {
			return array( $GLOBALS['__meta'][ $id ][ (string) $chiave ] );
		}
		return array();
	}
}
if ( ! function_exists( 'get_post_taxonomies' ) ) {
	function get_post_taxonomies( $id ) { unset( $id ); return array(); }
}

/* -------------------------------------------------------------------------
 * Un minimo di lingue.php e di relazioni.php
 * ---------------------------------------------------------------------- */

if ( ! function_exists( 'mee_lang_lingue_disponibili' ) ) {
	function mee_lang_lingue_disponibili() {
		return array( 'it' => 'Italian', 'de' => 'German', 'en' => 'English', 'fr' => 'French' );
	}
}
if ( ! function_exists( 'mee_lang_lingua_del_sito' ) ) {
	function mee_lang_lingua_del_sito() { return 'it'; }
}
if ( ! function_exists( 'mee_lang_nome_nativo' ) ) {
	function mee_lang_nome_nativo( $codice ) {
		$nomi = array( 'it' => 'Italiano', 'de' => 'Deutsch', 'en' => 'English', 'fr' => 'Français' );
		$codice = strtolower( (string) $codice );
		return isset( $nomi[ $codice ] ) ? $nomi[ $codice ] : strtoupper( $codice );
	}
}
if ( ! function_exists( 'mee_lang_tipo_contenuto_valido' ) ) {
	function mee_lang_tipo_contenuto_valido( $tipo ) {
		$tipo = sanitize_key( $tipo );
		$buoni = array( 'page', 'post', 'product' );
		return in_array( $tipo, $buoni, true ) ? $tipo : 'page';
	}
}
if ( ! function_exists( 'mee_lang_lingua_del_post' ) ) {
	function mee_lang_lingua_del_post( $id ) {
		$id = (int) $id;
		return isset( $GLOBALS['__meta'][ $id ]['mee_lang'] ) ? (string) $GLOBALS['__meta'][ $id ]['mee_lang'] : 'it';
	}
}
/* `mee_lang_gruppo()`: nel doppio dice chi e' la copia di chi. */
if ( ! function_exists( 'mee_lang_gruppo' ) ) {
	function mee_lang_gruppo( $id ) {
		$id = (int) $id;
		$gruppo = array( 'it' => $id );
		$base   = isset( $GLOBALS['__meta'][ $id ]['mee_lang_base'] ) ? (int) $GLOBALS['__meta'][ $id ]['mee_lang_base'] : $id;
		if ( $base !== $id ) {
			$gruppo = array( 'it' => $base );
		}
		foreach ( (array) $GLOBALS['__meta'] as $altro => $meta ) {
			if ( isset( $meta['mee_lang_base'] ) && (int) $meta['mee_lang_base'] === $base && isset( $meta['mee_lang'] ) ) {
				$gruppo[ (string) $meta['mee_lang'] ] = (int) $altro;
			}
		}
		return $gruppo;
	}
}
/* `mee_lang_stato_gruppo()`: la fonte di verita' su chi ha gia' la copia. */
if ( ! function_exists( 'mee_lang_stato_gruppo' ) ) {
	function mee_lang_stato_gruppo( $id ) {
		$id     = (int) $id;
		$stato  = array();
		$gruppo = mee_lang_gruppo( $id );
		$base   = isset( $gruppo['it'] ) ? (int) $gruppo['it'] : $id;
		foreach ( $gruppo as $lingua => $altro ) {
			$stato[ (string) $lingua ] = array(
				'id'    => (int) $altro,
				'stato' => ( (int) $altro === $base ) ? 'base' : 'ok',
			);
		}
		return $stato;
	}
}
/* `mee_lang_crea_traduzione()`: crea la copia e la collega. */
if ( ! function_exists( 'mee_lang_crea_traduzione' ) ) {
	function mee_lang_crea_traduzione( $id, $lingua, $titolo = '' ) {
		$id     = (int) $id;
		$lingua = strtolower( trim( (string) $lingua ) );
		unset( $titolo );
		if ( ! isset( $GLOBALS['__pagine'][ $id ] ) ) {
			return 0;
		}
		if ( ! isset( mee_lang_lingue_disponibili()[ $lingua ] ) || 'it' === $lingua ) {
			return 0;
		}
		foreach ( (array) $GLOBALS['__meta'] as $altro => $meta ) {
			unset( $altro );
			/* La copia di QUESTA pagina, non una copia qualunque: si guarda il
			   legame (`mee_lang_base`), come fa relazioni.php vero. */
			if ( isset( $meta['mee_lang'], $meta['mee_lang_base'] )
				&& (string) $meta['mee_lang'] === $lingua
				&& (int) $meta['mee_lang_base'] === $id ) {
				return 0; /* la copia c'e' gia' */
			}
		}

		$originale = $GLOBALS['__pagine'][ $id ];
		$nuovo_id  = wp_insert_post(
			array(
				'post_type'    => $originale->post_type,
				'post_status'  => 'publish',
				'post_title'   => $originale->post_title,
				'post_content' => $originale->post_content,
				'post_excerpt' => $originale->post_excerpt,
			)
		);
		update_post_meta( $nuovo_id, 'mee_lang', $lingua );
		update_post_meta( $nuovo_id, 'mee_lang_base', $id );

		return $nuovo_id;
	}
}

/* -------------------------------------------------------------------------
 * I doppi di segmenti.php e memoria.php, il traduttore finto
 *
 * `mee_lang_coda_traduci_pagina()` chiama anche il traduttore VERO (loadato in
 * fondo), quindi la memoria finta qui sotto comanda davvero: se la frase e'
 * gia' in memoria non si chiama nessuno.
 * ---------------------------------------------------------------------- */

if ( ! function_exists( 'mee_lang_segmenti_da_tradurre' ) ) {
	function mee_lang_segmenti_da_tradurre( $contenuto ) {
		$fuori = array();
		foreach ( preg_split( '/\n/', (string) $contenuto ) as $riga ) {
			$riga = trim( (string) $riga );
			if ( '' !== $riga ) {
				$fuori[] = array( 'indice' => count( $fuori ), 'testo' => $riga );
			}
		}
		return $fuori;
	}
}
if ( ! function_exists( 'mee_lang_rimonta' ) ) {
	function mee_lang_rimonta( $contenuto, $traduzioni ) {
		$traduzioni = (array) $traduzioni;
		$fuori = array();
		foreach ( preg_split( '/\n/', (string) $contenuto ) as $indice => $riga ) {
			if ( array_key_exists( $indice, $traduzioni ) && '' !== trim( (string) $traduzioni[ $indice ] ) ) {
				$fuori[] = (string) $traduzioni[ $indice ];
			} else {
				$fuori[] = $riga;
			}
		}
		return implode( "\n", $fuori );
	}
}
if ( ! function_exists( 'mee_lang_protegge' ) ) {
	function mee_lang_protegge( $testo ) {
		return array( 'testo' => (string) $testo, 'posti' => array() );
	}
}
if ( ! function_exists( 'mee_lang_segnaposto_ok' ) ) {
	function mee_lang_segnaposto_ok( $testo, $posti ) { unset( $testo, $posti ); return true; }
}
if ( ! function_exists( 'mee_lang_ripristina' ) ) {
	function mee_lang_ripristina( $testo, $posti ) { unset( $posti ); return (string) $testo; }
}
if ( ! function_exists( 'mee_lang_memoria_cerca' ) ) {
	function mee_lang_memoria_cerca( $originale, $da, $a ) {
		unset( $da );
		$chiave = strtolower( (string) $a ) . '|' . (string) $originale;
		if ( isset( $GLOBALS['__memoria'][ $chiave ] ) ) {
			return array( 'tradotto' => $GLOBALS['__memoria'][ $chiave ], 'a_mano' => false );
		}
		return false;
	}
}
if ( ! function_exists( 'mee_lang_memoria_salva' ) ) {
	function mee_lang_memoria_salva( $originale, $da, $a, $tradotto, $a_mano = false ) {
		unset( $da, $a_mano );
		$GLOBALS['__memoria'][ strtolower( (string) $a ) . '|' . (string) $originale ] = (string) $tradotto;
		return true;
	}
}

/* -------------------------------------------------------------------------
 * Si carica il file e si accende l'arbitro
 * ---------------------------------------------------------------------- */

require __DIR__ . '/../includes/traduttore.php';
require __DIR__ . '/../includes/coda.php';

/**
 * Il fornitore finto, per le prove che devono far fallire una pagina.
 *
 * E' un fornitore nostro, con il suo indirizzo, che parla il formato
 * `chat/completions`. La coda non sa chi sta parlando: chiama il motore, il
 * motore chiama `wp_remote_post`, e `wp_remote_post` qui sotto risponde con
 * quello che c'e' in `$GLOBALS['__risposte_rete']`.
 */
add_filter(
	'mee_lang_fornitori',
	function ( $elenco ) {
		$elenco['finto'] = array(
			'nome'      => 'Fornitore finto',
			'chiave'    => false,
			'modello'   => false,
			'indirizzo' => 'https://finto.test/traduci',
			'nota'      => 'Solo per la prova.',
		);
		return $elenco;
	}
);

/* wp_remote_post finto: nessuna rete, la risposta la decide la prova. */
$GLOBALS['__risposte_rete'] = array();
$GLOBALS['__chiamate_rete'] = 0;
if ( ! function_exists( 'wp_remote_post' ) ) {
	function wp_remote_post( $indirizzo, $argomenti = array() ) {
		unset( $indirizzo, $argomenti );
		$GLOBALS['__chiamate_rete']++;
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
if ( ! function_exists( 'home_url' ) ) {
	function home_url( $percorso = '' ) { return 'https://ristorante.test' . (string) $percorso; }
}
if ( ! function_exists( 'add_query_arg' ) ) {
	function add_query_arg( $argomenti, $url = '', $forse_url = null ) {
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

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

/**
 * Prepara un mondo pulito: le pagine, le copie e i lavori.
 */
function prepara_mondo( $quante = 5, $con_copie = array() ) {
	$GLOBALS['__opzioni']       = array();
	$GLOBALS['__pagine']        = array();
	$GLOBALS['__meta']          = array();
	$GLOBALS['__salvati']       = array();
	$GLOBALS['__memoria']       = array();
	$GLOBALS['__pagina_rotta']  = 0;
	$GLOBALS['__prossimo_id']   = 1000;
	$GLOBALS['__copie']         = array();
	$GLOBALS['__risposte_rete'] = array();
	$_POST                      = array();

	for ( $i = 1; $i <= $quante; $i++ ) {
		$id   = 100 + $i;
		$post = new stdClass();
		$post->ID           = $id;
		$post->post_type    = 'page';
		$post->post_status  = 'publish';
		$post->post_title   = 'Pagina ' . $i;
		$post->post_content = "Testo della pagina $i\nSeconda riga $i";
		$post->post_excerpt = '';
		$GLOBALS['__pagine'][ $id ] = $post;
	}

	/* Le pagine che hanno gia' la copia in tedesco: la coda non le deve
	   mettere in elenco. */
	foreach ( (array) $con_copie as $id ) {
		$copia_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'Copia',
				'post_content' => 'Copia',
			)
		);
		update_post_meta( $copia_id, 'mee_lang', 'de' );
		update_post_meta( $copia_id, 'mee_lang_base', (int) $id );
	}

	/* Il fornitore finto e' pronto e la memoria e' vuota. */
	$GLOBALS['__opzioni']['mee_lang_fornitore']  = 'finto';
	$GLOBALS['__opzioni']['mee_lang_chiave_api'] = '';
	$GLOBALS['__opzioni']['mee_lang_modello']    = '';
	$GLOBALS['__opzioni']['mee_lang_glossario']  = '';
}

/**
 * Mette in memoria la traduzione di ogni riga di queste pagine.
 *
 * PERCHE' SI PASSA DALLA MEMORIA: il motore di traduzione e' quello VERO, e le
 * sue funzioni non si possono sovrascrivere. La strada onesta per provare la
 * coda senza uscire in rete e' riempire la memoria: il motore trova la frase e
 * non chiama nessuno. E' anche la prova che il risparmio funziona.
 *
 * @param array $pagine Gli id delle pagine da riempire.
 */
function riempi_memoria( $pagine ) {
	foreach ( (array) $pagine as $i ) {
		$GLOBALS['__memoria'][ 'de|Testo della pagina ' . $i ] = 'DE:Testo della pagina ' . $i;
		$GLOBALS['__memoria'][ 'de|Seconda riga ' . $i ]       = 'DE:Seconda riga ' . $i;
		$GLOBALS['__memoria'][ 'de|Pagina ' . $i ]             = 'DE:Pagina ' . $i;
	}
}

/**
 * Quante pagine sono state salvate davvero (il diario di wp_update_post).
 */
function quante_salvate() {
	return count( $GLOBALS['__salvati'] );
}

/* ===================================================================== *
 * 1. Niente da fare                                                     *
 * ===================================================================== */
echo "1. niente da tradurre\n";

prepara_mondo( 0 );
ok( array() === mee_lang_coda_crea( 'page', 'de', 50 ), 'senza pagine non si crea nessun lavoro' );

prepara_mondo( 2 );
ok( array() === mee_lang_coda_crea( 'page', 'xx', 50 ), 'una lingua che non esiste non crea nessun lavoro' );
ok( array() === mee_lang_coda_crea( 'page', 'it', 50 ), 'la lingua del sito non si traduce in se stessa' );

prepara_mondo( 2, array( 101, 102 ) );
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'de' );
ok( array() === mee_lang_coda_crea( 'page', 'de', 50 ), 'le pagine che hanno gia\' la copia non si rimettono in coda' );

/* [26/10/2026] Una COPIA (pagina gia' tradotta) non e' un originale: la coda della
   seconda lingua traduceva le copie della prima e nascevano pagine come
   chi-siamo-it-nl (provato su TranslatePress: 10 pagine invece di 5). */
prepara_mondo( 3 );
$GLOBALS['__meta'][102]['mee_lang'] = 'de'; // la 102 e' una copia tedesca
$lavoro_fr = mee_lang_coda_crea( 'page', 'fr', 50 );
ok( is_array( $lavoro_fr ) && 2 === (int) $lavoro_fr['totale'], 'una copia in un\'altra lingua non va in coda: 2 originali su 3, non 3 (' . ( $lavoro_fr['totale'] ?? 'nessun lavoro' ) . ')' );
ok( ! in_array( 102, (array) ( $lavoro_fr['preparati'] ?? array() ), true ), 'la copia tedesca non e\' fra le pagine preparate' );

/* ===================================================================== *
 * 2. Il lavoro appena creato                                            *
 * ===================================================================== */
echo "\n2. il lavoro appena creato\n";

prepara_mondo( 5 );
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'de' );

$lavoro = mee_lang_coda_crea( 'page', 'de', 50 );
ok( is_array( $lavoro ) && ! empty( $lavoro['id'] ), 'il lavoro ha un id' );
ok( 5 === (int) $lavoro['totale'], 'con 5 pagine il totale e\' 5' );
ok( 0 === (int) $lavoro['fatti'], 'e non se ne e\' fatta ancora nessuna' );
ok( 'in_corso' === $lavoro['stato'], 'il lavoro parte in corso' );
ok( 'de' === $lavoro['lingua'] && 'page' === $lavoro['tipo'], 'il lavoro sa che lingua e che tipo di contenuto' );
ok( is_array( mee_lang_coda_lavoro( $lavoro['id'] ) ), 'il lavoro si ritrova per id' );
ok( false === mee_lang_coda_lavoro( 'non-esiste' ), 'un id inventato torna false, non null' );
ok( 1 === count( mee_lang_coda_elenco() ), 'l\'elenco ha il lavoro' );
ok( false !== mee_lang_coda_in_corso(), 'il lavoro in corso si vede: e\' quello che la barra mostra' );

/* Il tetto: con 3 pagine al massimo, il lavoro ne prende 3. */
prepara_mondo( 5 );
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'de' );
$piccolo = mee_lang_coda_crea( 'page', 'de', 3 );
ok( 3 === (int) $piccolo['totale'], 'il tetto del lavoro si rispetta: 3 pagine su 5' );
ok( 3 === count( $piccolo['preparati'] ), 'e in coda ci sono proprio quei tre id' );

/* ===================================================================== *
 * 3. UN PEZZO ALLA VOLTA: non tutte in un colpo                        *
 * ===================================================================== */
echo "\n3. un pezzo alla volta\n";

prepara_mondo( 5 );
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'de' );
riempi_memoria( array( 1, 2, 3, 4, 5 ) );

$lavoro = mee_lang_coda_crea( 'page', 'de', 50 );
$esito  = mee_lang_coda_fa_un_pezzo( $lavoro['id'], 3 );

ok( 3 === (int) $esito['fatti'], 'con $quanti = 3 si fanno TRE pagine, non tutte e cinque' );
ok( 5 === (int) $esito['totale'], 'il totale resta 5' );
ok( 'in_corso' === $esito['stato'], 'e il lavoro e\' ancora in corso' );
ok( 3 === quante_salvate(), 'sono state salvate davvero tre pagine' );
ok( 0 === (int) $GLOBALS['__chiamate_rete'], 'e non si e\' chiamato nessuno: la memoria bastava' );

$salvata = reset( $GLOBALS['__salvati'] );
ok( isset( $salvata['post_content'] ) && false !== strpos( (string) $salvata['post_content'], 'DE:' ), 'il testo salvato e\' quello tradotto' );

/* Il pezzo successivo continua da dove si era fermato, non ricomincia. */
$esito = mee_lang_coda_fa_un_pezzo( $lavoro['id'], 3 );
ok( 5 === (int) $esito['fatti'], 'il secondo pezzo porta i fatti a 5' );
ok( 'finito' === $esito['stato'], 'e il lavoro e\' finito' );
ok( false !== strpos( (string) $esito['messaggio'], '5' ), 'il messaggio dice quante pagine sono state tradotte (' . $esito['messaggio'] . ')' );

/* Un lavoro finito non fa piu' niente. */
$prima = quante_salvate();
$esito = mee_lang_coda_fa_un_pezzo( $lavoro['id'], 3 );
ok( $prima === quante_salvate(), 'un lavoro finito non salva piu\' niente' );
ok( 'finito' === $esito['stato'], 'e resta finito' );

/* Un id che non esiste non fa morire niente. */
$esito = mee_lang_coda_fa_un_pezzo( 'non-esiste', 3 );
ok( 'errore' === $esito['stato'], 'un lavoro che non esiste torna un errore chiaro, non un errore fatale' );

/* ===================================================================== *
 * 5. Una pagina che fallisce non ferma le altre                         *
 * ===================================================================== */
echo "\n5. una pagina che fallisce\n";

prepara_mondo( 3 );
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'de' );
/* Le pagine 1 e 3 hanno la traduzione in memoria. La 2 no, e il fornitore
   finto non ha nessuna risposta preparata: quella pagina fallisce. */
riempi_memoria( array( 1, 3 ) );

$lavoro = mee_lang_coda_crea( 'page', 'de', 50 );
ok( 3 === (int) $lavoro['totale'], 'tre pagine in coda' );

$esito = mee_lang_coda_fa_un_pezzo( $lavoro['id'], 3 );
ok( 2 === (int) $esito['fatti'], 'la pagina che fallisce non si conta fra le riuscite' );
ok( 'finito' === $esito['stato'], 'il lavoro arriva lo stesso alla fine' );
ok( false !== strpos( (string) $esito['messaggio'], '1 non riuscite' ), 'il messaggio dice quante sono andate male (' . $esito['messaggio'] . ')' );
ok( 2 === quante_salvate(), 'LE ALTRE DUE SI FANNO LO STESSO: un errore non ferma tutto' );

/* Il motivo del fallimento resta scritto sul lavoro, con l'id della pagina:
   e' quello che il pannello mostra nel link "vedi quali". */
$salvato = mee_lang_coda_lavoro( $lavoro['id'] );
ok( 1 === count( $salvato['fallite'] ), 'il lavoro si ricorda quale pagina e\' andata male' );
ok( in_array( 102, $salvato['fallite'], true ), 'e dice proprio qual e\' (102)' );
ok( 1 === mee_lang_coda_dice_male( $salvato ), 'il pannello puo\' chiedere quante sono andate male' );

/* Una pagina che fallisce non si ritenta all'infinito. */
$prima = quante_salvate();
$esito = mee_lang_coda_fa_un_pezzo( $lavoro['id'], 3 );
ok( $prima === quante_salvate(), 'la pagina rotta non si ritenta: il lavoro e\' finito' );

/* ===================================================================== *
 * 6. Fermare un lavoro                                                  *
 * ===================================================================== */
echo "\n6. fermare un lavoro\n";

prepara_mondo( 5 );
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'de' );
riempi_memoria( array( 1, 2, 3, 4, 5 ) );

$lavoro = mee_lang_coda_crea( 'page', 'de', 50 );
mee_lang_coda_fa_un_pezzo( $lavoro['id'], 2 );
ok( true === mee_lang_coda_ferma( $lavoro['id'] ), 'il lavoro si ferma' );

$dopo = mee_lang_coda_lavoro( $lavoro['id'] );
ok( 'fermato' === $dopo['stato'], 'lo stato e\' fermato' );

$prima = quante_salvate();
$esito = mee_lang_coda_fa_un_pezzo( $lavoro['id'], 3 );
ok( $prima === quante_salvate(), 'dopo averlo fermato, il pezzo successivo non fa niente' );
ok( 'fermato' === $esito['stato'], 'e lo stato resta fermato' );
ok( 2 === (int) $esito['fatti'], 'i fatti fatti restano scritti' );
ok( false === mee_lang_coda_ferma( 'non-esiste' ), 'fermare un lavoro che non c\'e\' non e\' un errore fatale' );

/* Un lavoro fermato non e' "in corso": la barra non lo riprende da sola. */
ok( false === mee_lang_coda_in_corso(), 'un lavoro fermato non risulta in corso' );

/* ===================================================================== *
 * 7. La pulizia                                                         *
 * ===================================================================== */
echo "\n7. la pulizia\n";

$GLOBALS['__opzioni']['mee_lang_coda'] = array(
	'vecchio_finito'  => array(
		'id' => 'vecchio_finito', 'tipo' => 'page', 'lingua' => 'de', 'totale' => 2,
		'fatti' => 2, 'stato' => 'finito', 'creato' => time() - ( 2 * DAY_IN_SECONDS ),
		'preparati' => array(), 'fallite' => array(),
	),
	'fresco_finito'   => array(
		'id' => 'fresco_finito', 'tipo' => 'page', 'lingua' => 'de', 'totale' => 2,
		'fatti' => 2, 'stato' => 'finito', 'creato' => time() - 60,
		'preparati' => array(), 'fallite' => array(),
	),
	'in_corso'        => array(
		'id' => 'in_corso', 'tipo' => 'page', 'lingua' => 'de', 'totale' => 5,
		'fatti' => 1, 'stato' => 'in_corso', 'creato' => time() - ( 3 * DAY_IN_SECONDS ),
		'preparati' => array( 101, 102 ), 'fallite' => array(),
	),
	'vecchio_fermato' => array(
		'id' => 'vecchio_fermato', 'tipo' => 'page', 'lingua' => 'de', 'totale' => 5,
		'fatti' => 1, 'stato' => 'fermato', 'creato' => time() - ( 5 * DAY_IN_SECONDS ),
		'preparati' => array( 101 ), 'fallite' => array(),
	),
);

$tolti = mee_lang_coda_pulisci();
ok( 1 === (int) $tolti, 'la pulizia toglie un lavoro solo (quello finito e vecchio)' );
ok( false === mee_lang_coda_lavoro( 'vecchio_finito' ), 'il lavoro finito da due giorni non c\'e\' piu\'' );
ok( false !== mee_lang_coda_lavoro( 'fresco_finito' ), 'un lavoro finito da un minuto resta' );
ok( false !== mee_lang_coda_lavoro( 'in_corso' ), 'IL LAVORO IN CORSO RESTA, anche se e\' vecchio di tre giorni' );
ok( false !== mee_lang_coda_lavoro( 'vecchio_fermato' ), 'e resta anche quello fermato a mano: e\' una scelta del cliente, non un avanzo' );

/* L'elenco dei lavori e' dal piu' recente. */
prepara_mondo( 2 );
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'de' );
$uno = mee_lang_coda_crea( 'page', 'de', 50 );
$due = mee_lang_coda_crea( 'page', 'de', 50 );
$elenco = mee_lang_coda_elenco();
ok( 2 === count( $elenco ), 'l\'elenco ha tutti i lavori' );
ok( 0 !== strcmp( (string) $elenco[0]['id'], (string) $uno['id'] ), 'i lavori si leggono dal piu\' recente' );

/* ===================================================================== *
 * 8 e 9. Le due rotte AJAX: gettone e permesso                          *
 * ===================================================================== */
echo "\n8. la rotta del pezzo: gettone e permesso\n";

ok( in_array( 'mee_lang_coda_pezzo_ajax', $GLOBALS['__azioni']['wp_ajax_mee_lang_coda_pezzo'] ?? array(), true ), 'la rotta del pezzo e\' agganciata a wp_ajax_mee_lang_coda_pezzo' );
ok( in_array( 'mee_lang_prova_fornitore_ajax', $GLOBALS['__azioni']['wp_ajax_mee_lang_prova_fornitore'] ?? array(), true ), 'la rotta della prova e\' agganciata a wp_ajax_mee_lang_prova_fornitore' );

/* Il gettone sbagliato: WordPress muore (nel doppio: eccezione). */
$_POST = array( 'nonce' => 'nonce-sbagliato', 'lavoro' => 'x' );
$GLOBALS['__puo']  = true;
$GLOBALS['__json'] = array();
$morto = false;
try {
	mee_lang_coda_pezzo_ajax();
} catch ( RuntimeException $e ) {
	$morto = ( 0 === strpos( $e->getMessage(), 'nonce_' ) );
}
ok( $morto, 'senza il gettone giusto la rotta del pezzo NON va avanti' );

/* Il gettone giusto ma senza permesso: risposta JSON di errore, codice 403. */
$_POST = array( 'nonce' => 'nonce-mee_lang_coda', 'lavoro' => 'x' );
$GLOBALS['__puo']  = false;
$GLOBALS['__json'] = array();
try {
	mee_lang_coda_pezzo_ajax();
} catch ( RuntimeException $e ) {
	unset( $e );
}
ok( 'errore' === ( $GLOBALS['__json']['esito'] ?? '' ), 'senza permesso la rotta risponde con un errore JSON' );
ok( 403 === (int) ( $GLOBALS['__json']['codice'] ?? 0 ), 'e il codice e\' 403: mai un errore fatale' );

/* Con gettone e permesso: risponde con i numeri del lavoro. */
prepara_mondo( 3 );
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'de' );
riempi_memoria( array( 1, 2, 3 ) );
$lavoro = mee_lang_coda_crea( 'page', 'de', 50 );

$_POST = array( 'nonce' => 'nonce-mee_lang_coda', 'lavoro' => $lavoro['id'], 'quanti' => '2' );
$GLOBALS['__puo']  = true;
$GLOBALS['__json'] = array();
try {
	mee_lang_coda_pezzo_ajax();
} catch ( RuntimeException $e ) {
	unset( $e );
}
ok( 'successo' === ( $GLOBALS['__json']['esito'] ?? '' ), 'con gettone e permesso la rotta risponde' );
ok( 2 === (int) ( $GLOBALS['__json']['dati']['fatti'] ?? 0 ), 'e dice quante pagine ha fatto (2)' );

/* La rotta che chiede piu' di 20 pagine in un colpo viene tappata. */
$_POST = array( 'nonce' => 'nonce-mee_lang_coda', 'lavoro' => $lavoro['id'], 'quanti' => '500' );
$GLOBALS['__json'] = array();
try {
	mee_lang_coda_pezzo_ajax();
} catch ( RuntimeException $e ) {
	unset( $e );
}
ok( 'successo' === ( $GLOBALS['__json']['esito'] ?? '' ), 'una richiesta enorme non rompe niente' );

echo "\n9. la rotta della prova: gettone e permesso\n";

$_POST = array( 'nonce' => 'nonce-sbagliato' );
$GLOBALS['__puo']  = true;
$GLOBALS['__json'] = array();
$morto = false;
try {
	mee_lang_prova_fornitore_ajax();
} catch ( RuntimeException $e ) {
	$morto = ( 0 === strpos( $e->getMessage(), 'nonce_' ) );
}
ok( $morto, 'senza il gettone giusto la rotta della prova NON va avanti' );

$_POST = array( 'nonce' => 'nonce-mee_lang_coda' );
$GLOBALS['__puo']  = false;
$GLOBALS['__json'] = array();
try {
	mee_lang_prova_fornitore_ajax();
} catch ( RuntimeException $e ) {
	unset( $e );
}
ok( 403 === (int) ( $GLOBALS['__json']['codice'] ?? 0 ), 'senza permesso la prova risponde 403, mai un errore fatale' );

/* Con gettone e permesso: il fornitore e' 'manuale', quindi la risposta e' un
   "no" gentile in italiano, non un errore fatale. */
prepara_mondo( 1 );
$GLOBALS['__opzioni']['mee_lang_fornitore'] = 'manuale';
$_POST = array( 'nonce' => 'nonce-mee_lang_coda' );
$GLOBALS['__puo']  = true;
$GLOBALS['__json'] = array();
try {
	mee_lang_prova_fornitore_ajax();
} catch ( RuntimeException $e ) {
	unset( $e );
}
ok( 'errore' === ( $GLOBALS['__json']['esito'] ?? '' ), 'con \'manuale\' la prova dice di no in modo gentile' );
ok( false !== strpos( (string) ( $GLOBALS['__json']['dati']['messaggio'] ?? '' ), 'mano' ), 'e spiega che hai scelto di scrivere le traduzioni a mano' );

/* ===================================================================== *
 * 10. Il lavoro salvato non contiene il testo delle pagine              *
 * ===================================================================== */
echo "\n10. l'option non contiene il testo delle pagine\n";

prepara_mondo( 4 );
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'de' );
$lavoro = mee_lang_coda_crea( 'page', 'de', 50 );

$salvato = get_option( 'mee_lang_coda' );
$scritto = wp_json_encode( $salvato );

ok( is_array( $salvato ) && isset( $salvato[ $lavoro['id'] ] ), 'il lavoro e\' salvato nell\'option mee_lang_coda' );
ok( false === strpos( (string) $scritto, 'Testo della pagina' ), 'NELL\'OPTION NON C\'E\' IL TESTO DELLE PAGINE: solo gli id' );
ok( false === strpos( (string) $scritto, 'Seconda riga' ), 'nemmeno una riga del contenuto' );
ok( false !== strpos( (string) $scritto, '101' ), 'ci sono invece gli ID delle pagine da fare' );

$letto = $salvato[ $lavoro['id'] ];
ok( isset( $letto['preparati'] ) && is_array( $letto['preparati'] ) && 4 === count( $letto['preparati'] ), 'i preparati sono i quattro ID' );

/* Il controllo a mano, campo per campo: nessuna stringa porta il testo. */
$senza_testo = true;
foreach ( (array) $letto as $valore ) {
	if ( is_string( $valore ) && false !== strpos( $valore, 'Testo della' ) ) {
		$senza_testo = false;
	}
}
ok( $senza_testo, 'controllo a mano: nessun campo stringa contiene il testo di una pagina' );

/* Lo stesso dopo un pezzo di lavoro: quello che si salva e' sempre e solo
   numeri e id. */
$GLOBALS['__chiamate_rete'] = 0;
riempi_memoria( array( 1, 2 ) );
mee_lang_coda_fa_un_pezzo( $lavoro['id'], 2 );
$dopo = wp_json_encode( get_option( 'mee_lang_coda' ) );
ok( false === strpos( (string) $dopo, 'Testo della pagina' ), 'anche dopo aver lavorato, nell\'option non entra il testo delle pagine' );

/* ---------------------------------------------------------------------- */
echo "\n";
if ( 0 === $ko ) {
	echo "TUTTO VERDE\n";
	exit( 0 );
}
echo "PROVE ROSSE: $ko\n";
exit( 1 );
