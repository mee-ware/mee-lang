<?php
/**
 * Arbitro del motore d'import di mee-lang (includes/import.php).
 *
 * PHP puro, con un WordPress finto scritto a mano: le pagine sono finte, i
 * lettori sono finti (dichiarati qui sotto) e **le scritture si contano**.
 *
 * I contatori sono la ragione per cui questa prova esiste. Il motore lavora su
 * un sito VERO, con le pagine tradotte del cliente: le due promesse che non si
 * possono sbagliare sono
 *  1. **il preventivo (dry-run) non scrive NIENTE** (prova n.1: zero
 *     `update_post_meta`, zero `update_option`, zero `wp_insert_post`);
 *  2. **importare due volte non duplica e non riscrive** (prove n.7 e n.12).
 *
 * La terza promessa e' l'annulla (prova n.14): si tolgono SOLO i nostri tre
 * meta, mai i meta dell'altro plugin. La prova mette un `icl_translations`
 * finto e pretende che ci sia ancora.
 */

define( 'ABSPATH', __DIR__ . '/' );

if ( ! defined( 'DAY_IN_SECONDS' ) ) {
	define( 'DAY_IN_SECONDS', 86400 );
}

/* -------------------------------------------------------------------------
 * WordPress finto (solo quello che serve) - con i CONTATORI di scrittura
 * ---------------------------------------------------------------------- */

$GLOBALS['__opzioni']   = array();
$GLOBALS['__meta']      = array();
$GLOBALS['__post']      = array();
$GLOBALS['__scritture'] = array(
	'post_meta'    => 0,
	'option'       => 0,
	'insert'       => 0,
	'memoria'      => array(), /* le chiamate a mee_lang_memoria_salva() (la macchina) */
	'memoria_mano' => array(), /* le chiamate a mee_lang_memoria_salva_a_mano() (l'utente) */
);
$GLOBALS['__memoria_gia'] = array(); /* chiavi "originale|da|a" gia' in magazzino */
$GLOBALS['__lettori']     = array();

if ( ! function_exists( 'get_option' ) ) {
	function get_option( $nome, $ripiego = false ) {
		return array_key_exists( $nome, $GLOBALS['__opzioni'] ) ? $GLOBALS['__opzioni'][ $nome ] : $ripiego;
	}
}
if ( ! function_exists( 'update_option' ) ) {
	function delete_option( $nome ) {
		unset( $GLOBALS['__opzioni'][ $nome ] );
		return true;
	}
	function update_option( $nome, $valore ) {
		$GLOBALS['__opzioni'][ $nome ] = $valore;
		$GLOBALS['__scritture']['option']++;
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
if ( ! function_exists( 'get_post' ) ) {
	function get_post( $id ) {
		$id = (int) $id;
		return isset( $GLOBALS['__post'][ $id ] ) ? $GLOBALS['__post'][ $id ] : null;
	}
}
if ( ! function_exists( 'wp_insert_post' ) ) {
	function wp_insert_post( $campi, $errore = false ) {
		unset( $campi, $errore );
		$GLOBALS['__scritture']['insert']++;
		return 0;
	}
}
if ( ! function_exists( 'update_post_meta' ) ) {
	function update_post_meta( $id, $chiave, $valore ) {
		$GLOBALS['__scritture']['post_meta']++;
		$GLOBALS['__meta'][ (int) $id ][ (string) $chiave ] = $valore;
		return true;
	}
}
if ( ! function_exists( 'get_post_meta' ) ) {
	function get_post_meta( $id, $chiave = '', $singolo = false ) {
		$id = (int) $id;
		if ( '' === (string) $chiave ) {
			return isset( $GLOBALS['__meta'][ $id ] ) ? $GLOBALS['__meta'][ $id ] : array();
		}
		if ( ! isset( $GLOBALS['__meta'][ $id ][ (string) $chiave ] ) ) {
			return $singolo ? '' : array();
		}
		$valore = $GLOBALS['__meta'][ $id ][ (string) $chiave ];
		return $singolo ? $valore : array( $valore );
	}
}
if ( ! function_exists( 'delete_post_meta' ) ) {
	function delete_post_meta( $id, $chiave, $valore = '' ) {
		unset( $valore );
		$id = (int) $id;
		if ( ! isset( $GLOBALS['__meta'][ $id ][ (string) $chiave ] ) ) {
			return false;
		}
		unset( $GLOBALS['__meta'][ $id ][ (string) $chiave ] );
		return true;
	}
}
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
if ( ! function_exists( '_n' ) ) {
	function _n( $uno, $molti, $numero, $dominio = null ) {
		return ( 1 === (int) $numero ) ? $uno : $molti;
	}
}
if ( ! function_exists( 'current_time' ) ) {
	function current_time( $formato ) {
		unset( $formato );
		return date( 'Y-m-d H:i:s' );
	}
}
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $gancio, $valore ) {
		unset( $gancio );
		return $valore;
	}
}
if ( ! function_exists( 'add_action' ) ) {
	function add_action( $gancio, $richiamo, $priorita = 10, $argomenti = 1 ) {
		unset( $gancio, $richiamo, $priorita, $argomenti );
		return true;
	}
}
if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $gancio, $richiamo, $priorita = 10, $argomenti = 1 ) {
		unset( $gancio, $richiamo, $priorita, $argomenti );
		return true;
	}
}

/* -------------------------------------------------------------------------
 * Le funzioni di lingue.php, relazioni.php e memoria.php: FINTE
 *
 * Il compito lo chiede cosi': qui non si carica il codice vero di A, si
 * registrano dei doppi controllabili. Il motore deve funzionare con queste
 * firme, e le scritture si contano.
 * ---------------------------------------------------------------------- */

if ( ! function_exists( 'mee_lang_lingue_disponibili' ) ) {
	function mee_lang_lingue_disponibili() {
		return array(
			'it' => 'Italian',
			'de' => 'German',
			'en' => 'English',
			'fr' => 'French',
			'pt-br' => 'Portuguese (Brazil)',
		);
	}
}
if ( ! function_exists( 'mee_lang_lingua_del_sito' ) ) {
	function mee_lang_lingua_del_sito() {
		return 'it';
	}
}
if ( ! function_exists( 'mee_lang_nome_nativo' ) ) {
	function mee_lang_nome_nativo( $codice ) {
		$nomi = array( 'it' => 'Italiano', 'de' => 'Deutsch', 'en' => 'English', 'fr' => 'Français', 'pt-br' => 'Português' );
		$codice = strtolower( (string) $codice );
		return isset( $nomi[ $codice ] ) ? $nomi[ $codice ] : $codice;
	}
}
if ( ! function_exists( 'mee_lang_lingua_del_post' ) ) {
	function mee_lang_lingua_del_post( $id ) {
		$id = (int) $id;
		return isset( $GLOBALS['__meta'][ $id ]['mee_lang'] ) ? strtolower( (string) $GLOBALS['__meta'][ $id ]['mee_lang'] ) : '';
	}
}
if ( ! function_exists( 'mee_lang_gruppo' ) ) {
	function mee_lang_gruppo( $id ) {
		$id = (int) $id;
		$gruppo = isset( $GLOBALS['__meta'][ $id ]['mee_lang_gruppo'] ) ? $GLOBALS['__meta'][ $id ]['mee_lang_gruppo'] : array();
		if ( is_array( $gruppo ) && array() !== $gruppo ) {
			return $gruppo;
		}
		$lingua = mee_lang_lingua_del_post( $id );
		if ( '' === $lingua ) {
			$lingua = 'it';
		}
		return array( $lingua => $id );
	}
}
if ( ! function_exists( 'mee_lang_scrivi_gruppo' ) ) {
	function mee_lang_scrivi_gruppo( $gruppo, $escludi = 0 ) {
		$escludi = (int) $escludi;
		foreach ( (array) $gruppo as $id ) {
			$id = (int) $id;
			if ( $id > 0 && $id !== $escludi ) {
				update_post_meta( $id, 'mee_lang_gruppo', $gruppo );
			}
		}
	}
}
if ( ! function_exists( 'mee_lang_meta_nostri' ) ) {
	function mee_lang_meta_nostri() {
		return array( 'mee_lang', 'mee_lang_base', 'mee_lang_gruppo' );
	}
}
if ( ! function_exists( 'mee_lang_memoria_salva' ) ) {
	function mee_lang_memoria_salva( $originale, $da, $a, $tradotto, $a_mano = false ) {
		$GLOBALS['__scritture']['memoria'][] = array( $originale, $da, $a, $tradotto, $a_mano );
		return true;
	}
}
if ( ! function_exists( 'mee_lang_memoria_salva_a_mano' ) ) {
	function mee_lang_memoria_salva_a_mano( $originale, $da, $a, $tradotto ) {
		$GLOBALS['__scritture']['memoria_mano'][] = array( $originale, $da, $a, $tradotto );
		return true;
	}
}
if ( ! function_exists( 'mee_lang_memoria_cerca' ) ) {
	function mee_lang_memoria_cerca( $originale, $da, $a ) {
		$chiave = $originale . '|' . $da . '|' . $a;
		if ( in_array( $chiave, $GLOBALS['__memoria_gia'], true ) ) {
			return array( 'tradotto' => 'gia\' in magazzino', 'a_mano' => true );
		}
		return false;
	}
}

/* -------------------------------------------------------------------------
 * Il motore
 * ---------------------------------------------------------------------- */

require __DIR__ . '/../includes/import.php';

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

/* --- gli attrezzi della prova ------------------------------------------- */

function prova_pulisci() {
	$GLOBALS['__opzioni']     = array();
	$GLOBALS['__meta']        = array();
	$GLOBALS['__post']        = array();
	$GLOBALS['__memoria_gia'] = array();
	$GLOBALS['__scritture']   = array(
		'post_meta'    => 0,
		'option'       => 0,
		'insert'       => 0,
		'memoria'      => array(),
		'memoria_mano' => array(),
	);
	mee_lang_import_ultimi_toccati( array() );
}

function prova_post( $id, $stato = 'publish' ) {
	$post               = new stdClass();
	$post->ID           = (int) $id;
	$post->post_status  = (string) $stato;
	$post->post_title   = 'Pagina ' . (int) $id;
	$GLOBALS['__post'][ (int) $id ] = $post;
}

function prova_meta( $id, $chiave, $valore ) {
	$GLOBALS['__meta'][ (int) $id ][ (string) $chiave ] = $valore;
}

function prova_ha_meta( $id, $chiave ) {
	return isset( $GLOBALS['__meta'][ (int) $id ][ (string) $chiave ] );
}

function prova_meta_di( $id, $chiave ) {
	return prova_ha_meta( $id, $chiave ) ? $GLOBALS['__meta'][ (int) $id ][ (string) $chiave ] : null;
}

/**
 * La scena di serie: tre gruppi da due pagine (italiano + tedesco), nessun
 * avanzo, due stringhe (una buona e una vuota), nessuna lingua ignota.
 */
function prova_scena() {
	prova_pulisci();

	$gruppi = array();
	foreach ( array( 10, 20, 30 ) as $base ) {
		prova_post( $base );
		prova_post( $base + 2 );
		$gruppi[] = array(
			'fonte'  => 'wpml',
			'tipo'   => 'post',
			'chiave' => 'wpml:trid:' . $base,
			'base'   => array( 'lingua' => 'it', 'id' => $base ),
			'membri' => array(
				'it' => array( 'id' => $base ),
				'de' => array( 'id' => $base + 2 ),
			),
		);
	}

	$GLOBALS['__lettori']['wpml'] = array(
		'presente' => true,
		'base'     => 'it',
		'lingue'   => array(
			'it' => array( 'locale' => 'it_IT', 'nome' => 'Italiano' ),
			'de' => array( 'locale' => 'de_DE', 'nome' => 'Deutsch' ),
		),
		'gruppi'   => $gruppi,
		'mappa'    => array( 'it' => 'it', 'de' => 'de' ),
		'orfani'   => 0,
		'stringhe' => array(
			array( 'originale' => 'Ciao', 'tradotto' => 'Hallo', 'lingua_da' => 'it', 'lingua_a' => 'de' ),
			array( 'originale' => 'Vuota', 'tradotto' => '', 'lingua_da' => 'it', 'lingua_a' => 'de' ),
		),
		'termini'  => 0,
		'commenti' => 0,
		'ignote'   => array(),
	);
}

/* =========================================================================
 * IL RIPIEGO: SENZA I LETTORI (prova n.17 - si fa per PRIMA, quando i finti
 * non esistono ancora)
 * ====================================================================== */

echo "\n--- senza i lettori: non si muore (prova 17) ---\n";

prova_scena();
ok( ! function_exists( 'mee_lang_lettore_dry_run' ), 'in questo punto i lettori NON esistono ancora (la prova e\' vera)' );

$prova_senza = mee_lang_import_prova( 'wpml' );
ok( is_array( $prova_senza ) && isset( $prova_senza['problemi'] ) && ! empty( $prova_senza['problemi'] ), 'senza lettori il preventivo torna un array con dentro i problemi, non muore' );
ok( 0 === $prova_senza['gruppi'] && 0 === $prova_senza['post'] && array() === $prova_senza['lingue'], 'senza lettori non si inventano ne\' lingue ne\' numeri' );
ok( false !== strpos( implode( ' ', $prova_senza['problemi'] ), 'readers are not installed yet' ), 'e lo dice in chiaro: "The readers are not installed yet"' );
ok( array() === mee_lang_import_fonti(), 'senza lettori il riassunto per il pannello e\' vuoto' );
ok( array() === mee_lang_import_avvia( 'wpml' ), 'senza lettori non si avvia nessun lavoro' );
ok( 0 === $GLOBALS['__scritture']['option'], 'e non si e\' scritta nessuna option' );

/* =========================================================================
 * ADESSO I LETTORI CI SONO (finti): da qui in giu' si prova il motore
 * ====================================================================== */

if ( ! function_exists( 'mee_lang_lettori' ) ) {
	function mee_lang_lettori() {
		$fuori = array();
		foreach ( array( 'wpml', 'polylang' ) as $codice ) {
			$dati = isset( $GLOBALS['__lettori'][ $codice ] ) ? (array) $GLOBALS['__lettori'][ $codice ] : array();
			$fuori[ $codice ] = array(
				'nome'     => ( 'wpml' === $codice ) ? 'WPML' : 'Polylang',
				'presente' => ! empty( $dati['presente'] ),
				'stringhe' => ( 'wpml' === $codice ),
				'nota'     => '',
			);
		}
		return $fuori;
	}
}
if ( ! function_exists( 'mee_lang_lettori_presenti' ) ) {
	function mee_lang_lettori_presenti() {
		$fuori = array();
		foreach ( mee_lang_lettori() as $codice => $dati ) {
			if ( ! empty( $dati['presente'] ) ) {
				$fuori[] = $codice;
			}
		}
		return $fuori;
	}
}
if ( ! function_exists( 'prova_lettore' ) ) {
	function prova_lettore( $fonte ) {
		$fonte = strtolower( (string) $fonte );
		return isset( $GLOBALS['__lettori'][ $fonte ] ) ? (array) $GLOBALS['__lettori'][ $fonte ] : array();
	}
}
if ( ! function_exists( 'mee_lang_lettore_lingue' ) ) {
	function mee_lang_lettore_lingue( $fonte ) {
		$dati = prova_lettore( $fonte );
		return isset( $dati['lingue'] ) ? (array) $dati['lingue'] : array();
	}
}
if ( ! function_exists( 'mee_lang_lettore_lingua_base' ) ) {
	function mee_lang_lettore_lingua_base( $fonte ) {
		$dati = prova_lettore( $fonte );
		return isset( $dati['base'] ) ? (string) $dati['base'] : '';
	}
}
if ( ! function_exists( 'mee_lang_lettore_gruppi' ) ) {
	function mee_lang_lettore_gruppi( $fonte, $da = 0, $quanti = 50 ) {
		$dati = prova_lettore( $fonte );

		/* La semantica di WPML vera: `$da` e' la posizione nella tabella dei
		   trid e in mezzo ci sono anche gli avanzi (trid senza due pagine).
		   Con 'trid' si prova proprio quel caso: un blocco puo' dare MENO
		   gruppi di quanti ne sono stati chiesti. */
		if ( isset( $dati['trid'] ) ) {
			$fuori = array();
			foreach ( array_slice( (array) $dati['trid'], max( 0, (int) $da ), max( 0, (int) $quanti ) ) as $trid ) {
				if ( isset( $dati['per_trid'][ $trid ] ) ) {
					$fuori[] = $dati['per_trid'][ $trid ];
				}
			}
			return $fuori;
		}

		$gruppi = isset( $dati['gruppi'] ) ? (array) $dati['gruppi'] : array();
		return array_slice( $gruppi, max( 0, (int) $da ), max( 0, (int) $quanti ) );
	}
}
if ( ! function_exists( 'prova_gruppi_totali' ) ) {
	/* Quanti gruppi ha la fonte IN TUTTO, avanzi compresi: e' quello che
	   risponde il lettore vero (COUNT(DISTINCT trid)). Nel mondo "a trid"
	   l'elenco li contiene gia' tutti; nell'altro si sommano gli avanzi. */
	function prova_gruppi_totali( $dati ) {
		$dati = (array) $dati;
		if ( isset( $dati['trid'] ) ) {
			return count( (array) $dati['trid'] );
		}
		return count( isset( $dati['gruppi'] ) ? (array) $dati['gruppi'] : array() ) + (int) ( $dati['orfani'] ?? 0 );
	}
}
if ( ! function_exists( 'mee_lang_lettore_quanti_gruppi' ) ) {
	function mee_lang_lettore_quanti_gruppi( $fonte ) {
		return prova_gruppi_totali( prova_lettore( $fonte ) );
	}
}
if ( ! function_exists( 'mee_lang_lettore_orfani' ) ) {
	function mee_lang_lettore_orfani( $fonte ) {
		$dati = prova_lettore( $fonte );
		return (int) ( $dati['orfani'] ?? 0 );
	}
}
if ( ! function_exists( 'mee_lang_lettore_stringhe' ) ) {
	function mee_lang_lettore_stringhe( $fonte, $da = 0, $quanti = 100 ) {
		$dati = prova_lettore( $fonte );
		$stringhe = isset( $dati['stringhe'] ) ? (array) $dati['stringhe'] : array();
		return array_slice( $stringhe, max( 0, (int) $da ), max( 0, (int) $quanti ) );
	}
}
if ( ! function_exists( 'mee_lang_lettore_quante_stringhe' ) ) {
	function mee_lang_lettore_quante_stringhe( $fonte ) {
		$dati = prova_lettore( $fonte );
		return count( isset( $dati['stringhe'] ) ? (array) $dati['stringhe'] : array() );
	}
}
if ( ! function_exists( 'mee_lang_lettore_dry_run' ) ) {
	function mee_lang_lettore_dry_run( $fonte ) {
		$dati = prova_lettore( $fonte );
		if ( array() === $dati || empty( $dati['presente'] ) ) {
			return array();
		}
		$post  = 0;
		$tutti = isset( $dati['trid'] ) ? (array) $dati['per_trid'] : (array) $dati['gruppi'];
		foreach ( $tutti as $gruppo ) {
			/* Il lettore aggiornato conta anche le pagine dietro le lingue che
			   non riconosciamo (`non_mappati`), proprio come il lettore vero. */
			$post += count( (array) $gruppo['membri'] ) + count( (array) ( $gruppo['non_mappati'] ?? array() ) );
		}
		$fuori = array(
			'lingue'      => (array) $dati['lingue'],
			'base'        => (string) $dati['base'],
			'gruppi'      => prova_gruppi_totali( $dati ),
			'orfani'      => (int) ( $dati['orfani'] ?? 0 ),
			'post'        => $post,
			'stringhe'    => count( (array) $dati['stringhe'] ),
			'termini'     => (int) ( $dati['termini'] ?? 0 ),
			'commenti'    => (int) ( $dati['commenti'] ?? 0 ),
			'ignote'      => (array) ( $dati['ignote'] ?? array() ),
			'ignote_post' => (int) ( $dati['ignote_post'] ?? 0 ),
		);

		/* Un lettore VECCHIO non manda `ignote_post`: si prova anche quel
		   lettore, perche' il motore non deve morire e non deve inventare. */
		if ( ! empty( $dati['senza_ignote_post'] ) ) {
			unset( $fuori['ignote_post'] );
		}

		return $fuori;
	}
}
if ( ! function_exists( 'mee_lang_import_mappa_lingue' ) ) {
	function mee_lang_import_mappa_lingue( $fonte ) {
		$dati = prova_lettore( $fonte );
		return isset( $dati['mappa'] ) ? (array) $dati['mappa'] : array();
	}
}

/* =========================================================================
 * IL PREVENTIVO (dry-run): prove 1, 2, 3, 4
 * ====================================================================== */

echo "\n--- il preventivo non scrive NIENTE (prova 1) ---\n";

prova_scena();
$prova = mee_lang_import_prova( 'wpml' );
ok( 0 === $GLOBALS['__scritture']['post_meta'], 'il preventivo non scrive nessun meta (0 update_post_meta)' );
ok( 0 === $GLOBALS['__scritture']['option'], 'il preventivo non scrive nessuna option (0 update_option)' );
ok( 0 === $GLOBALS['__scritture']['insert'], 'il preventivo non crea nessun post (0 wp_insert_post)' );
ok( 'wpml' === $prova['fonte'] && 'it' === $prova['base'], 'il preventivo dice da dove e da quale lingua parte' );
ok( isset( $prova['lingue']['de'] ) && 'Deutsch' === $prova['lingue']['de']['nome'], 'il preventivo porta le lingue della fonte' );

echo "\n--- il preventivo conta i post (prova 2) ---\n";

ok( 3 === $prova['gruppi'], 'tre gruppi di traduzioni' );
ok( 6 === $prova['post'], '3 gruppi da 2 membri: 6 pagine verrebbero adottate' );

echo "\n--- il preventivo conta gli orfani dal lettore (prova 3) ---\n";

prova_scena();
$GLOBALS['__lettori']['wpml']['orfani'] = 2;
$prova = mee_lang_import_prova( 'wpml' );
ok( 2 === $prova['orfani'], 'gli avanzi (gruppi con meno di due pagine) li conta il lettore e il preventivo li riporta (2)' );
ok( 5 === $prova['gruppi'], 'e i gruppi in tutto sono i validi piu\' gli avanzi (3 + 2)' );
ok( false === strpos( implode( ' ', $prova['problemi'] ), 'una sola pagina valida' ), 'i gruppi senza traduzione non si nominano: non serve a nessuno' );

echo "\n--- il preventivo dice gia' fatto e da fare (prova 4) ---\n";

prova_scena();
/* Il primo gruppo e' GIA' nostro: i due meta scritti come li scriverebbe il
   motore. Il preventivo deve accorgersene e non riproporlo. */
prova_meta( 10, 'mee_lang', 'it' );
prova_meta( 12, 'mee_lang', 'de' );
prova_meta( 10, 'mee_lang_gruppo', array( 'it' => 10, 'de' => 12 ) );
prova_meta( 12, 'mee_lang_gruppo', array( 'it' => 10, 'de' => 12 ) );

$prova = mee_lang_import_prova( 'wpml' );
ok( 1 === $prova['gia_fatti'], 'un gruppo gia\' importato si conta (1)' );
ok( 2 === $prova['da_fare'], 'e da fare ne restano due (3 - 1)' );
ok( false !== strpos( implode( ' ', $prova['problemi'] ), 'already imported' ), 'e lo dice: quelli non li tocca' );

echo "\n--- il preventivo dice quanti termini importera' e quanti commenti restano ---\n";

prova_scena();
$GLOBALS['__lettori']['wpml']['termini']  = 41;
$GLOBALS['__lettori']['wpml']['commenti'] = 3;
$GLOBALS['__lettori']['wpml']['ignote']   = array( 'xx', 'zz' );
$prova = mee_lang_import_prova( 'wpml' );
ok( 41 === $prova['termini'] && 3 === $prova['commenti'], 'i termini e i commenti si contano e si dicono (41 e 3)' );
ok( array( 'xx', 'zz' ) === $prova['ignote'], 'le lingue che non riconosciamo finiscono in "ignote" (2)' );
$testo_problemi = implode( ' ', $prova['problemi'] );
ok( false !== strpos( $testo_problemi, '2 languages I do not recognize' ), 'e si dice in chiaro che vanno scelte a mano' );
ok( false !== strpos( $testo_problemi, '41 translated terms will be imported' ), 'e che i termini tradotti verranno importati' );
ok( false !== strpos( $testo_problemi, '3 translated comments' ), 'e che i commenti restano dove stanno' );

echo "\n--- il riassunto per il pannello ---\n";

prova_scena();
$fonti = mee_lang_import_fonti();
ok( isset( $fonti['wpml'] ) && true === $fonti['wpml']['presente'], 'WPML risulta presente' );
ok( 2 === $fonti['wpml']['lingue'], 'con due lingue' );
ok( 3 === $fonti['wpml']['gruppi'], 'tre gruppi' );
ok( 2 === $fonti['wpml']['stringhe'], 'due stringhe' );
ok( isset( $fonti['polylang'] ) && false === $fonti['polylang']['presente'], 'Polylang non c\'e\' e si dice che non c\'e\'' );
ok( array( 'wpml' ) === mee_lang_lettori_presenti(), 'fra i presenti c\'e\' solo WPML' );

/* =========================================================================
 * ADOTTARE UN GRUPPO: prove 5, 6, 7, 8, 9
 * ====================================================================== */

echo "\n--- adottare scrive i tre meta su TUTTI i membri (prova 5) ---\n";

prova_scena();
$gruppo = $GLOBALS['__lettori']['wpml']['gruppi'][0];
ok( true === mee_lang_import_adotta_gruppo( $gruppo, array() ), 'il gruppo si adotta' );
ok( 'it' === prova_meta_di( 10, 'mee_lang' ) && 'de' === prova_meta_di( 12, 'mee_lang' ), 'ogni membro porta la SUA lingua' );
ok( array( 'it' => 10, 'de' => 12 ) === prova_meta_di( 10, 'mee_lang_gruppo' ), 'il gruppo e\' scritto sull\'originale' );
ok( array( 'it' => 10, 'de' => 12 ) === prova_meta_di( 12, 'mee_lang_gruppo' ), 'e anche sulla copia (ogni pagina sa da sola chi sono le sorelle)' );
ok( 0 === $GLOBALS['__scritture']['insert'], 'adottare NON crea nessun post: si adotta, non si ricrea' );

echo "\n--- mee_lang_base solo sulle copie (prova 6) ---\n";

ok( false === prova_ha_meta( 10, 'mee_lang_base' ), 'sul membro della lingua base NON si scrive mee_lang_base' );
ok( 10 === prova_meta_di( 12, 'mee_lang_base' ), 'sulla copia SI\', e vale l\'ID del membro base' );

echo "\n--- adottare due volte non scrive e non duplica (prova 7) ---\n";

$prima_delle_scritture = $GLOBALS['__scritture']['post_meta'];
$seconda = mee_lang_import_adotta_gruppo( $gruppo, array() );
ok( true === $seconda, 'la seconda volta torna lo stesso "si\', e\' a posto"' );
ok( $GLOBALS['__scritture']['post_meta'] === $prima_delle_scritture, 'LA SECONDA VOLTA NON SCRIVE NIENTE (idempotenza)' );
ok( count( (array) prova_meta_di( 10, 'mee_lang_gruppo' ) ) === 2, 'il gruppo non si duplica: resta di due membri' );
ok( true === mee_lang_import_gia_fatto( 10 ) && true === mee_lang_import_gia_fatto( 12 ), 'i due post risultano gia\' fatti' );

echo "\n--- un membro con la lingua non mappata si salta, gli altri si adottano (prova 8) ---\n";

prova_scena();
$gruppo_tre = array(
	'fonte'  => 'wpml',
	'tipo'   => 'post',
	'chiave' => 'wpml:trid:40',
	'base'   => array( 'lingua' => 'it', 'id' => 40 ),
	'membri' => array(
		'it' => array( 'id' => 40 ),
		'de' => array( 'id' => 42 ),
		'fr' => array( 'id' => 44 ),
	),
);
prova_post( 40 );
prova_post( 42 );
prova_post( 44 );
$mappa_meta = array( 'it' => 'it', 'de' => '', 'fr' => 'fr' );
ok( true === mee_lang_import_adotta_gruppo( $gruppo_tre, $mappa_meta ), 'con due membri buoni su tre il gruppo si adotta lo stesso' );
ok( false === prova_ha_meta( 42, 'mee_lang' ), 'il membro con la lingua non mappata NON viene toccato' );
ok( 'it' === prova_meta_di( 40, 'mee_lang' ) && 'fr' === prova_meta_di( 44, 'mee_lang' ), 'gli altri due si adottano' );
ok( array( 'it' => 40, 'fr' => 44 ) === prova_meta_di( 44, 'mee_lang_gruppo' ), 'e il gruppo scritto e\' solo quello dei membri validi' );
ok( 40 === prova_meta_di( 44, 'mee_lang_base' ), 'la base resta quella dichiarata (40)' );

echo "\n--- un gruppo con meno di due pagine valide si salta (prova 9) ---\n";

prova_scena();
/* La copia tedesca del primo gruppo non esiste piu': il gruppo e' un avanzo. */
unset( $GLOBALS['__post'][12] );
$lavoro_9 = mee_lang_import_avvia( 'wpml', 25 );
$pezzo_9  = mee_lang_import_un_pezzo( $lavoro_9['id'], 25 );
ok( 1 === $pezzo_9['falliti'], 'il gruppo senza la copia si conta fra i falliti (1)' );
ok( false === prova_ha_meta( 10, 'mee_lang' ), 'e il post rimasto solo NON viene adottato' );

/* =========================================================================
 * AVVIARE E FARE A PEZZI: prove 10, 11, 12, 13
 * ====================================================================== */

echo "\n--- avviare: conteggi e puntatore, non i dati (prova 10) ---\n";

prova_scena();
$lavoro = mee_lang_import_avvia( 'wpml', 25 );
ok( is_array( $lavoro ) && ! empty( $lavoro['id'] ), 'il lavoro si crea' );
ok( 3 === $lavoro['totale'], 'con il totale giusto (3 gruppi)' );
ok( 0 === $lavoro['fatti'], 'e zero fatti' );
ok( 'in_corso' === $lavoro['stato'], 'in corso' );
ok( is_int( $lavoro['creato'] ), 'con la data di creazione' );

$salvato = get_option( 'mee_lang_import' );
$dentro  = json_encode( $salvato );
ok( false === strpos( (string) $dentro, '"membri"' ), 'NELL\'OPTION NON CI SONO I MEMBRI DEI GRUPPI' );
ok( false === strpos( (string) $dentro, '"preparati"' ), 'ne\' un elenco di ID da lavorare' );
ok( false === strpos( (string) $dentro, 'Ciao' ), 'ne\' il testo delle pagine' );
ok( ! isset( $salvato[ $lavoro['id'] ]['stringhe_elenco'] ), 'solo conteggi e puntatore' );
ok( isset( $salvato[ $lavoro['id'] ] ) && 3 === $salvato[ $lavoro['id'] ]['totale'], 'il lavoro sta nell\'option mee_lang_import' );

/* Niente da fare: torna array(), non un lavoro vuoto. */
prova_scena();
$GLOBALS['__lettori']['wpml']['gruppi']   = array();
$GLOBALS['__lettori']['wpml']['stringhe'] = array();
ok( array() === mee_lang_import_avvia( 'wpml' ), 'se non c\'e\' niente da fare NON si crea un lavoro vuoto' );

echo "\n--- un pezzo fa DUE gruppi, non tutti (prova 11) ---\n";

prova_scena();
$lavoro = mee_lang_import_avvia( 'wpml', 25 );
$pezzo  = mee_lang_import_un_pezzo( $lavoro['id'], 2 );
ok( 2 === $pezzo['fatti'], 'il pezzo con $quanti=2 fa DUE gruppi' );
ok( 'in_corso' === $pezzo['stato'], 'e non ha finito: il resto lo fa il pezzo dopo' );
ok( true === mee_lang_import_gia_fatto( 10 ) && true === mee_lang_import_gia_fatto( 12 ), 'il primo gruppo e\' adottato' );
ok( false === prova_ha_meta( 30, 'mee_lang' ), 'il terzo gruppo NON e\' stato toccato' );

echo "\n--- pezzo dopo pezzo si arriva a finito (prova 12) ---\n";

$pezzo = mee_lang_import_un_pezzo( $lavoro['id'], 2 );
ok( 'finito' === $pezzo['stato'], 'il secondo pezzo chiude il lavoro' );
ok( $pezzo['fatti'] === $pezzo['totale'], 'e i fatti sono uguali al totale (' . $pezzo['fatti'] . ')' );
ok( 6 <= $pezzo['adottati'], 'e dice quante pagine ha adottato (' . $pezzo['adottati'] . ')' );
ok( true === mee_lang_import_gia_fatto( 30 ) && true === mee_lang_import_gia_fatto( 32 ), 'anche il terzo gruppo e\' nostro' );

/* Riaprire il lavoro finito non fa niente. */
$prima_delle_scritture = $GLOBALS['__scritture']['post_meta'];
$dopo = mee_lang_import_un_pezzo( $lavoro['id'], 25 );
ok( $GLOBALS['__scritture']['post_meta'] === $prima_delle_scritture, 'su un lavoro finito il pezzo dopo non scrive niente' );
ok( 'finito' === $dopo['stato'], 'e lo stato resta finito' );

/* Importare due volte NON duplica: i gruppi sono tutti gia' fatti, quindi un
   secondo lavoro non ha piu' niente da adottare. */
$prima_delle_scritture = $GLOBALS['__scritture']['post_meta'];
$secondo_lavoro = mee_lang_import_avvia( 'wpml', 25 );
ok( array() === $secondo_lavoro || 'stringhe' === $secondo_lavoro['fase'], 'un secondo import non ha gruppi da rifare: al massimo ripassa le stringhe' );
ok( $GLOBALS['__scritture']['post_meta'] === $prima_delle_scritture, 'e non riscrive nessun meta sui post' );
ok( 2 === count( (array) prova_meta_di( 10, 'mee_lang_gruppo' ) ), 'il gruppo resta di due membri: non si duplica' );

echo "\n--- un gruppo che fallisce non ferma gli altri (prova 13) ---\n";

prova_scena();
unset( $GLOBALS['__post'][22] ); /* la copia del secondo gruppo non c'e' piu' */
$lavoro = mee_lang_import_avvia( 'wpml', 25 );
$pezzo  = mee_lang_import_un_pezzo( $lavoro['id'], 25 );
ok( 1 === $pezzo['falliti'], 'il gruppo rotto si conta fra i falliti' );
ok( 3 === $pezzo['fatti'], 'e gli altri gruppi si fanno lo stesso (3 gruppi passati)' );
ok( 4 === $pezzo['adottati'], 'due gruppi buoni da due pagine: 4 pagine adottate' );
ok( true === mee_lang_import_gia_fatto( 30 ) && true === mee_lang_import_gia_fatto( 10 ), 'il gruppo dopo quello rotto e\' stato adottato' );
ok( 'finito' === $pezzo['stato'], 'e il lavoro arriva in fondo lo stesso' );

echo "\n--- un pezzo non salta nessun gruppo, nemmeno con gli avanzi in mezzo (prova 19) ---\n";

prova_scena();
/* Il mondo vero di WPML: nella tabella ci sono 60 trid, ma quelli dal 21 al 30
   sono avanzi (una sola pagina valida). Quindi un blocco di 25 trid puo' dare
   MENO di 25 gruppi. Se il motore si fermasse a meta' blocco e avanzasse lo
   stesso il puntatore, i gruppi rimasti di quel blocco sparirebbero: pagine
   tradotte dimenticate, senza un errore e senza che nessuno se ne accorga. */
$trid     = array();
$per_trid = array();
for ( $i = 1; $i <= 60; $i++ ) {
	$trid[] = $i;
	if ( $i >= 21 && $i <= 30 ) {
		continue; /* avanzo: nessun gruppo */
	}
	$base = 100 + ( $i * 2 );
	prova_post( $base );
	prova_post( $base + 1 );
	$per_trid[ $i ] = array(
		'fonte'  => 'wpml',
		'tipo'   => 'post',
		'chiave' => 'wpml:trid:' . $i,
		'base'   => array( 'lingua' => 'it', 'id' => $base ),
		'membri' => array(
			'it' => array( 'id' => $base ),
			'de' => array( 'id' => $base + 1 ),
		),
	);
}
$GLOBALS['__lettori']['wpml']['trid']     = $trid;
$GLOBALS['__lettori']['wpml']['per_trid'] = $per_trid;
$GLOBALS['__lettori']['wpml']['gruppi']   = array();
$GLOBALS['__lettori']['wpml']['orfani']   = 10; /* i trid dal 21 al 30 */

$lavoro = mee_lang_import_avvia( 'wpml', 25 );
$pezzo  = mee_lang_import_un_pezzo( $lavoro['id'], 25 );
ok( 'in_corso' === $pezzo['stato'], 'il primo pezzo non chiude il lavoro: con gli avanzi in mezzo fa meno gruppi del previsto' );
$pezzo = mee_lang_import_un_pezzo( $lavoro['id'], 25 );
$pezzo = mee_lang_import_un_pezzo( $lavoro['id'], 25 );
ok( 'finito' === $pezzo['stato'], 'pezzo dopo pezzo il lavoro arriva in fondo' );
ok( 50 === $pezzo['fatti'], 'e adotta TUTTI i 50 gruppi validi: nessuno resta indietro (' . $pezzo['fatti'] . ')' );

$fuori = 0;
foreach ( $per_trid as $gruppo ) {
	foreach ( $gruppo['membri'] as $dato ) {
		if ( ! mee_lang_import_gia_fatto( (int) $dato['id'] ) ) {
			$fuori++;
		}
	}
}
ok( 0 === $fuori, 'e nessuna pagina tradotta resta fuori (' . $fuori . ')' );
$secondo = mee_lang_import_avvia( 'wpml', 25 );
ok( array() === $secondo || 'stringhe' === $secondo['fase'], 'e un secondo import non ha piu\' gruppi da fare' );

echo "\n--- le stringhe tradotte (prova 16) ---\n";

prova_scena();
$esito = mee_lang_import_stringhe( 'wpml', 0, 100, array( 'it' => 'it', 'de' => 'de' ) );
ok( 2 === $esito['lette'], 'due stringhe lette' );
ok( 1 === $esito['salvate'], 'una salvata' );
ok( 1 === $esito['saltate'], 'una saltata (la traduzione vuota non e\' una traduzione)' );
ok( 1 === count( $GLOBALS['__scritture']['memoria_mano'] ), 'si salva con mee_lang_memoria_salva_a_mano()' );
ok( array() === $GLOBALS['__scritture']['memoria'], 'e NON con mee_lang_memoria_salva(): quella e\' la macchina' );
ok( 'Ciao' === $GLOBALS['__scritture']['memoria_mano'][0][0] && 'Hallo' === $GLOBALS['__scritture']['memoria_mano'][0][3], 'la stringa salvata e\' quella giusta' );

/* Una traduzione che c'era gia' non si ritraduce mai. */
prova_scena();
$GLOBALS['__memoria_gia'] = array( 'Ciao|it|de' );
$esito = mee_lang_import_stringhe( 'wpml', 0, 100, array( 'it' => 'it', 'de' => 'de' ) );
ok( 0 === $esito['salvate'], 'una traduzione gia\' in magazzino NON si riscrive' );
ok( 2 === $esito['saltate'], 'e si conta fra le saltate' );

/* Le stringhe si importano a blocchi anche dentro il lavoro. */
prova_scena();
$lavoro = mee_lang_import_avvia( 'wpml', 25 );
$pezzo  = mee_lang_import_un_pezzo( $lavoro['id'], 25 );
ok( 'finito' === $pezzo['stato'], 'il lavoro arriva fino alle stringhe e chiude' );
$salvato = mee_lang_import_lavoro( $lavoro['id'] );
ok( 1 === $salvato['stringhe_salvate'], 'e il lavoro dice quante stringhe ha salvato (1)' );
ok( 1 === count( $GLOBALS['__scritture']['memoria_mano'] ), 'la stringa buona e\' finita nel magazzino' );

/* =========================================================================
 * FERMARE, ANNULLARE, PULIRE: prove 15, 14, 18
 * ====================================================================== */

echo "\n--- fermare (prova 15) ---\n";

prova_scena();
$lavoro = mee_lang_import_avvia( 'wpml', 25 );
ok( true === mee_lang_import_ferma( $lavoro['id'] ), 'il lavoro si ferma' );
$fermo = mee_lang_import_lavoro( $lavoro['id'] );
ok( 'fermato' === $fermo['stato'], 'lo stato diventa "fermato"' );
$prima_delle_scritture = $GLOBALS['__scritture']['post_meta'];
$pezzo = mee_lang_import_un_pezzo( $lavoro['id'], 25 );
ok( $GLOBALS['__scritture']['post_meta'] === $prima_delle_scritture, 'il pezzo dopo un lavoro fermato non scrive niente' );
ok( 'fermato' === $pezzo['stato'] && 0 === $pezzo['fatti'], 'e risponde con lo stato vero, senza fare niente' );

echo "\n--- annullare toglie SOLO i nostri tre meta (prova 14) ---\n";

prova_scena();
/* Un meta dell'altro plugin e un meta del cliente: NON si devono toccare. */
prova_meta( 10, 'icl_translations', 'wpml-roba-loro' );
prova_meta( 10, '_elementor_data', 'impaginazione-del-cliente' );

$lavoro = mee_lang_import_avvia( 'wpml', 25 );
$pezzo  = mee_lang_import_un_pezzo( $lavoro['id'], 25 );
ok( 'finito' === $pezzo['stato'], 'il lavoro e\' finito prima di annullare' );
ok( 'it' === prova_meta_di( 10, 'mee_lang' ), 'prima dell\'annulla i nostri meta ci sono' );
ok( 10 === prova_meta_di( 12, 'mee_lang_base' ), 'e anche mee_lang_base sulla copia' );

$annulla = mee_lang_import_annulla( $lavoro['id'] );
ok( 6 === $annulla['toccati'], 'l\'annulla sa quali pagine aveva toccato (6)' );
ok( 6 === $annulla['puliti'], 'e ne ha pulite 6' );
ok( false === prova_ha_meta( 10, 'mee_lang' ), 'mee_lang e\' stato tolto' );
ok( false === prova_ha_meta( 10, 'mee_lang_gruppo' ), 'mee_lang_gruppo e\' stato tolto' );
ok( false === prova_ha_meta( 12, 'mee_lang_base' ), 'mee_lang_base e\' stato tolto' );
ok( 'wpml-roba-loro' === prova_meta_di( 10, 'icl_translations' ), 'IL META DELL\'ALTRO PLUGIN (icl_translations) C\'E\' ANCORA' );
ok( 'impaginazione-del-cliente' === prova_meta_di( 10, '_elementor_data' ), 'e il meta del cliente (Elementor) pure: non si distrugge niente' );
ok( false === mee_lang_import_lavoro( $lavoro['id'] ), 'il lavoro annullato non resta in elenco' );

echo "\n--- annullare spegne le lingue che ha acceso l'import (31/10) ---\n";

/* Le due funzioni del pannello, come sono in includes/pannello.php (qui il pannello non c'e'). */
if ( ! function_exists( 'mee_lang_elenco_archiviato' ) ) {
	function mee_lang_elenco_archiviato() {
		return array_values( array_unique( (array) get_option( 'mee_lang_lingue', array() ) ) );
	}
}
if ( ! function_exists( 'mee_lang_aggiungi_lingua' ) ) {
	function mee_lang_aggiungi_lingua( $codice, $lingue = null ) {
		$lingue = (array) $lingue;
		if ( ! in_array( $codice, $lingue, true ) ) {
			$lingue[] = $codice;
		}
		return $lingue;
	}
}
prova_scena();
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'fr' ); /* una lingua accesa a mano prima */
$lavoro = mee_lang_import_avvia( 'wpml', 25 );
$pezzo  = mee_lang_import_un_pezzo( $lavoro['id'], 25 );
$accese = (array) get_option( 'mee_lang_lingue', array() );
ok( count( $accese ) > 1 && in_array( 'fr', $accese, true ), 'l\'import accende le lingue dei gruppi e lascia quella di prima' );
mee_lang_import_annulla( $lavoro['id'] );
ok( array( 'fr' ) === array_values( (array) get_option( 'mee_lang_lingue', array() ) ), 'l\'annulla spegne SOLO le lingue accese dall\'import: resta quella di prima' );

echo "\n--- annullare: lingue accese dopo l'import restano; opzioni dell'import tornano com'erano (13/11) ---\n";

prova_scena();
$GLOBALS['__opzioni']['mee_lang_lingue']          = array( 'fr' );
$GLOBALS['__opzioni']['mee_lang_senza_x_default'] = 1; /* l'utente lo aveva acceso prima */
$lavoro = mee_lang_import_avvia( 'wpml', 25 );
mee_lang_import_ricorda_prima( $lavoro['id'], array( 'mee_lang_menu_tradotti', 'mee_lang_senza_x_default' ) );
$pezzo = mee_lang_import_un_pezzo( $lavoro['id'], 25 );
ok( 'finito' === $pezzo['stato'], 'import finito' );
/* L'import scrive le sue opzioni; poi l'utente accende una lingua a mano. */
update_option( 'mee_lang_menu_tradotti', array( 'x' => 1 ) );
update_option( 'mee_lang_senza_x_default', 0 );
update_option( 'mee_lang_import_lingue_escluse', array( 'ja' => 'ja' ) );
$GLOBALS['__opzioni']['mee_lang_lingue'][] = 'ja';
mee_lang_import_annulla( $lavoro['id'] );
$restano = (array) get_option( 'mee_lang_lingue', array() );
ok( in_array( 'ja', $restano, true ) && in_array( 'fr', $restano, true ), 'la lingua accesa dall\'utente dopo l\'import NON viene spenta' );
ok( ! in_array( 'en', $restano, true ), 'le lingue aggiunte dall\'import vanno via' );
ok( false === get_option( 'mee_lang_menu_tradotti', false ), 'mee_lang_menu_tradotti scritto dall\'import: tolto (non c\'era prima)' );
ok( 1 === (int) get_option( 'mee_lang_senza_x_default', 0 ), 'mee_lang_senza_x_default torna al valore di prima (1), non a 0' );
ok( false === get_option( 'mee_lang_import_lingue_escluse', false ), 'mee_lang_import_lingue_escluse tolto dall\'annulla' );

echo "\n--- pulire i lavori vecchi (prova 18) ---\n";

prova_scena();
$vecchio = time() - ( 2 * DAY_IN_SECONDS );
$GLOBALS['__opzioni']['mee_lang_import'] = array(
	'finito-vecchio' => array( 'id' => 'finito-vecchio', 'fonte' => 'wpml', 'totale' => 3, 'fatti' => 3, 'stato' => 'finito', 'creato' => $vecchio, 'fase' => 'fine' ),
	'finito-nuovo'   => array( 'id' => 'finito-nuovo', 'fonte' => 'wpml', 'totale' => 3, 'fatti' => 3, 'stato' => 'finito', 'creato' => time(), 'fase' => 'fine' ),
	'in-corso'       => array( 'id' => 'in-corso', 'fonte' => 'wpml', 'totale' => 3, 'fatti' => 1, 'stato' => 'in_corso', 'creato' => $vecchio, 'fase' => 'gruppi' ),
	'fermato'        => array( 'id' => 'fermato', 'fonte' => 'wpml', 'totale' => 3, 'fatti' => 1, 'stato' => 'fermato', 'creato' => $vecchio, 'fase' => 'gruppi' ),
);
$GLOBALS['__opzioni']['mee_lang_import_toccati'] = array(
	'finito-vecchio' => array( 'quando' => $vecchio, 'post' => array( 10, 12 ) ),
	'in-corso'       => array( 'quando' => time(), 'post' => array( 20, 22 ) ),
);

$tolti = mee_lang_import_pulisci();
$rimasti = get_option( 'mee_lang_import' );
ok( 1 === $tolti, 'si toglie UN lavoro finito vecchio' );
ok( ! isset( $rimasti['finito-vecchio'] ), 'il lavoro finito vecchio non c\'e\' piu\'' );
ok( isset( $rimasti['in-corso'] ), 'quello IN CORSO resta' );
ok( isset( $rimasti['fermato'] ), 'quello FERMATO A MANO resta (e\' una scelta del cliente)' );
ok( isset( $rimasti['finito-nuovo'] ), 'il lavoro finito di oggi resta' );

$toccati = get_option( 'mee_lang_import_toccati' );
ok( ! isset( $toccati['finito-vecchio'] ), 'e si toglie anche la registrazione degli ID vecchia' );
ok( isset( $toccati['in-corso'] ), 'quella del lavoro in corso resta: serve all\'annulla' );

/* =========================================================================
 * LE LINGUE CHE NON RICONOSCIAMO (`non_mappati`): prove 20, 21, 22, 23, 24
 *
 * Il lettore mette in `non_mappati` i membri il cui codice della fonte sta
 * nella mappa con stringa vuota. La chiave e' il CODICE DELLA FONTE (`zz`): lo
 * stesso che il pannello manda nel modulo (`mee_lang_lingua[zz]`).
 *
 * Il motore deve fare lo STESSO giro dei `membri`: se l'utente conferma la
 * lingua quel membro si adotta (con i tre meta), se dice "non importare" si
 * salta e gli altri si adottano lo stesso. E `non_mappati` puo' non esserci
 * (lettore non ancora aggiornato): vale array() e non si muore.
 * ====================================================================== */

/**
 * La scena con una lingua che non riconosciamo: un gruppo `it` + `zz` e le
 * voci del preventivo come le manda il lettore aggiornato.
 */
function prova_scena_ignote() {
	prova_scena();
	prova_post( 50 );
	prova_post( 70 );

	$GLOBALS['__lettori']['wpml']['gruppi'] = array(
		array(
			'fonte'       => 'wpml',
			'tipo'        => 'post',
			'chiave'      => 'wpml:trid:50',
			'base'        => array( 'lingua' => 'it', 'id' => 50 ),
			'membri'      => array( 'it' => array( 'id' => 50 ) ),
			'non_mappati' => array( 'zz' => array( 'id' => 70 ) ),
		),
	);
	$GLOBALS['__lettori']['wpml']['mappa']       = array( 'it' => 'it', 'de' => 'de', 'zz' => '' );
	$GLOBALS['__lettori']['wpml']['ignote']      = array( 'zz' );
	$GLOBALS['__lettori']['wpml']['ignote_post'] = 1;
}

echo "\n--- la lingua ignota confermata si adotta, coi tre meta (prova 20) ---\n";

prova_scena_ignote();
$gruppo_ignoto = $GLOBALS['__lettori']['wpml']['gruppi'][0];
ok( true === mee_lang_import_adotta_gruppo( $gruppo_ignoto, array( 'it' => 'it', 'zz' => 'de' ) ), 'con la lingua confermata (zz => de) il gruppo si adotta' );
ok( 'de' === prova_meta_di( 70, 'mee_lang' ), 'il membro in lingua ignota prende la lingua confermata: mee_lang = de' );
ok( 50 === prova_meta_di( 70, 'mee_lang_base' ), 'e prende mee_lang_base (l\'ID della base)' );
ok( array( 'it' => 50, 'de' => 70 ) === prova_meta_di( 70, 'mee_lang_gruppo' ), 'e mee_lang_gruppo con dentro tutti e due i membri' );
ok( 'it' === prova_meta_di( 50, 'mee_lang' ), 'l\'altro membro resta in italiano' );
ok( false === prova_ha_meta( 50, 'mee_lang_base' ), 'e sulla base non si scrive mee_lang_base, come per gli altri gruppi' );

echo "\n--- senza conferma il membro ignoto si salta, gli altri si adottano (prova 21) ---\n";

prova_scena();
prova_post( 60 );
prova_post( 62 );
prova_post( 80 );
$gruppo_misto = array(
	'fonte'       => 'wpml',
	'tipo'        => 'post',
	'chiave'      => 'wpml:trid:60',
	'base'        => array( 'lingua' => 'it', 'id' => 60 ),
	'membri'      => array( 'it' => array( 'id' => 60 ), 'de' => array( 'id' => 62 ) ),
	'non_mappati' => array( 'zz' => array( 'id' => 80 ) ),
);
ok( true === mee_lang_import_adotta_gruppo( $gruppo_misto, array( 'it' => 'it', 'de' => 'de', 'zz' => '' ) ), 'con due membri buoni il gruppo si adotta lo stesso' );
ok( false === prova_ha_meta( 80, 'mee_lang' ), 'il membro ignoto NON viene toccato (la mappa lo manda a stringa vuota)' );
ok( array( 'it' => 60, 'de' => 62 ) === prova_meta_di( 60, 'mee_lang_gruppo' ), 'e il gruppo scritto e\' solo quello dei membri mappati' );

echo "\n--- un membro mappato + uno ignoto, con la conferma, si adottano tutti e due (prova 22) ---\n";

prova_scena_ignote();
$prova_ignote = mee_lang_import_prova( 'wpml' );
ok( 1 === $prova_ignote['ignote_post'], 'il preventivo porta `ignote_post` dal lettore (1 pagina dietro la lingua ignota)' );
$lavoro_ignoto = mee_lang_import_avvia( 'wpml', 25, array( 'lingue' => array( 'zz' => 'de' ) ) );
ok( is_array( $lavoro_ignoto ) && ! empty( $lavoro_ignoto['id'] ), 'il lavoro si avvia anche con una lingua da confermare' );
$id_ignoto    = ( is_array( $lavoro_ignoto ) && ! empty( $lavoro_ignoto['id'] ) ) ? $lavoro_ignoto['id'] : '';
$pezzo_ignoto = mee_lang_import_un_pezzo( $id_ignoto, 25 );
ok( 'finito' === $pezzo_ignoto['stato'], 'e arriva in fondo' );
ok( true === mee_lang_import_gia_fatto( 70 ), 'il membro in lingua ignota, confermato nel modulo, VIENE ADOTTATO dal motore' );
ok( 'de' === prova_meta_di( 70, 'mee_lang' ) && 50 === prova_meta_di( 70, 'mee_lang_base' ), 'con la lingua confermata e la base giusta' );
ok( 0 === $pezzo_ignoto['falliti'], 'e nessun gruppo si perde per strada' );

/* E dopo l'import il preventivo NON deve riproporre quel gruppo: `gia_fatti`
   conta anche il membro che era in una lingua che non riconoscevamo. */
$dopo_ignote = mee_lang_import_prova( 'wpml' );
ok( 1 === $dopo_ignote['gia_fatti'], 'il gruppo con la lingua confermata risulta GIA\' FATTO (1)' );
ok( 0 === $dopo_ignote['da_fare'], 'e non resta niente da fare: il preventivo non ripropone un gruppo gia\' adottato' );
$secondo_ignote = mee_lang_import_avvia( 'wpml', 25, array( 'lingue' => array( 'zz' => 'de' ) ) );
ok( array() === $secondo_ignote || 'stringhe' === $secondo_ignote['fase'], 'e non si avvia un secondo lavoro sui gruppi: al massimo ripassa le stringhe' );

echo "\n--- senza conferma lo stesso gruppo resta di un membro e NON si adotta (prova 23) ---\n";

prova_scena_ignote();
$gruppo_solo_ignoto     = $GLOBALS['__lettori']['wpml']['gruppi'][0];
$prima_delle_scritture = $GLOBALS['__scritture']['post_meta'];
ok( false === mee_lang_import_adotta_gruppo( $gruppo_solo_ignoto, array( 'it' => 'it', 'zz' => '' ) ), 'un membro mappato solo non e\' un gruppo: si salta' );
ok( $GLOBALS['__scritture']['post_meta'] === $prima_delle_scritture, 'e non si scrive nessun meta' );
ok( false === prova_ha_meta( 70, 'mee_lang' ) && false === prova_ha_meta( 50, 'mee_lang' ), 'ne\' sul membro ignoto ne\' sull\'altro' );

echo "\n--- la frase delle PAGINE in lingue ignote (prova 24) ---\n";

$frase_pagine = 'pages are in languages I do not recognize: tell me what they are, or I will not bring them in.';
$con_sette    = implode( ' ', mee_lang_import_problemi( array( 'gruppi' => 1, 'ignote' => array( 'zz' ), 'ignote_post' => 7 ) ) );
ok( false !== strpos( $con_sette, '7 ' . $frase_pagine ), 'con 7 pagine dietro le lingue ignote la frase c\'e\', col numero giusto' );
$senza_zero = implode( ' ', mee_lang_import_problemi( array( 'gruppi' => 1, 'ignote' => array( 'zz' ), 'ignote_post' => 0 ) ) );
ok( false === strpos( $senza_zero, 'I will not bring' ), 'con ignote_post = 0 la frase NON compare' );
$senza_voce = implode( ' ', mee_lang_import_problemi( array( 'gruppi' => 1 ) ) );
ok( false === strpos( $senza_voce, 'I will not bring' ), 'e nemmeno quando la voce proprio non c\'e\'' );
$una_pagina = implode( ' ', mee_lang_import_problemi( array( 'gruppi' => 1, 'ignote_post' => 1 ) ) );
ok( false !== strpos( $una_pagina, '1 page is in a language I do not recognize' ), 'con UNA pagina la frase va al singolare' );

/* E dal preventivo vero, che la prende dal lettore (qui la pagina e' UNA,
   quindi la frase va al singolare). */
prova_scena_ignote();
$prova_frase = mee_lang_import_prova( 'wpml' );
ok( false !== strpos( implode( ' ', $prova_frase['problemi'] ), '1 page is in a language I do not recognize' ), 'e il preventivo la mostra quando il lettore dice ignote_post = 1' );

echo "\n--- un lettore senza `non_mappati` e senza `ignote_post` non fa morire niente ---\n";

/* Lettore VECCHIO: il gruppo non ha proprio la chiave `non_mappati`. */
prova_scena();
$gruppo_vecchio = $GLOBALS['__lettori']['wpml']['gruppi'][0];
ok( ! isset( $gruppo_vecchio['non_mappati'] ), 'questo gruppo non ha la chiave non_mappati (e\' un lettore vecchio)' );
ok( array( 'it' => 10, 'de' => 12 ) === mee_lang_import_membri_validi( $gruppo_vecchio, array( 'it' => 'it', 'de' => 'de' ) ), 'e i membri validi si trovano lo stesso' );
ok( true === mee_lang_import_adotta_gruppo( $gruppo_vecchio, array( 'it' => 'it', 'de' => 'de' ) ), 'e il gruppo si adotta come prima' );

/* Lettore VECCHIO anche nel dry-run: `ignote_post` non arriva affatto. */
prova_scena();
$GLOBALS['__lettori']['wpml']['senza_ignote_post'] = true;
$prova_vecchia = mee_lang_import_prova( 'wpml' );
ok( isset( $prova_vecchia['ignote_post'] ) && 0 === $prova_vecchia['ignote_post'], 'se il lettore non manda ignote_post il preventivo lo mette a 0, senza inventare' );
ok( false === strpos( implode( ' ', $prova_vecchia['problemi'] ), 'I will not bring' ), 'e la frase delle pagine ignote non compare' );
unset( $GLOBALS['__lettori']['wpml']['senza_ignote_post'] );

echo "\n--- un membro ignoto il cui post non esiste non si adotta ---\n";

prova_scena_ignote();
unset( $GLOBALS['__post'][70] ); /* la pagina della lingua ignota non c'e' piu' */
$membri_persi = mee_lang_import_membri_validi( $GLOBALS['__lettori']['wpml']['gruppi'][0], array( 'it' => 'it', 'zz' => 'de' ) );
ok( ! isset( $membri_persi['de'] ), 'il membro ignoto il cui post non esiste NON entra nei membri validi' );
ok( array( 'it' => 50 ) === $membri_persi, 'resta solo il membro vero' );

/* =========================================================================
 * LA REGOLA CHE COMANDA TUTTO: LA FONTE NON SI TOCCA
 * ====================================================================== */

echo "\n--- la fonte non si cancella mai ---\n";

$sorgente = (string) file_get_contents( __DIR__ . '/../includes/import.php' );

/* Il corpo di una funzione, preso dal sorgente: serve a dire DOVE sta una cosa,
   non solo che c'e'. */
function prova_corpo_funzione( $sorgente, $nome ) {
	/* Le funzioni del motore stanno dentro `if ( ! function_exists() )`, quindi
	   sono indentate: si accetta lo spazio bianco prima di `function`. */
	if ( ! preg_match( '/\n[ \t]*function\s+' . preg_quote( $nome, '/' ) . '\s*\(/', $sorgente, $trovato, PREG_OFFSET_CAPTURE ) ) {
		return '';
	}
	$da     = (int) $trovato[0][1] + 1;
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

/* Il codice senza i commenti: nei commenti le parole vietate ci devono stare
   (spiegano la regola), nel codice no. */
$codice = (string) preg_replace( '#/\*.*?\*/#s', '', $sorgente );
$codice = (string) preg_replace( '#^\s*//.*$#m', '', $codice );

$vietati = array();
foreach ( array( 'icl_', 'pll_', 'suppress_filters' ) as $parola ) {
	if ( false !== strpos( $codice, $parola ) ) {
		$vietati[] = $parola;
	}
}
ok( array() === $vietati, 'nel CODICE del motore non c\'e\' nessun ' . implode( ', ', $vietati ) );
/* [31/10/2026] Ordine del titolare: «le traduzioni le voglio vedere immediatamente». A fine import
   il vecchio plugin si spegne (non si cancella), in UN posto solo, e l'annulla lo riaccende. */
$codice_senza_spegni = str_replace( prova_corpo_funzione( $codice, 'mee_lang_import_spegni_fonte' ), '', $codice );
ok( false === strpos( $codice_senza_spegni, 'deactivate_plugins(' ), 'deactivate_plugins sta solo in mee_lang_import_spegni_fonte' );
ok( false !== strpos( prova_corpo_funzione( $codice, 'mee_lang_import_annulla' ), 'activate_plugin(' ), 'l\'annulla riaccende il vecchio plugin' );

$corpo_annulla = prova_corpo_funzione( $sorgente, 'mee_lang_import_annulla' );
ok( false !== strpos( $corpo_annulla, 'delete_post_meta' ), 'l\'unica cancellazione di meta sta nell\'annulla' );
$codice_senza_annulla = str_replace( prova_corpo_funzione( $codice, 'mee_lang_import_annulla' ), '', $codice );
ok( false === strpos( $codice_senza_annulla, 'delete_post_meta' ), 'e da nessun\'altra parte: il motore non cancella mai niente' );
$nostri = mee_lang_import_meta_nostri();
ok( array( 'mee_lang', 'mee_lang_base', 'mee_lang_gruppo' ) === $nostri, 'l\'annulla conosce solo i NOSTRI tre meta: ' . implode( ', ', $nostri ) );

echo "\n" . ( 0 === $ko ? "TUTTO VERDE\n" : "$ko prove ROSSE\n" );
exit( 0 === $ko ? 0 : 1 );
