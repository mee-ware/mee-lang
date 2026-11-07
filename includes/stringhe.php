<?php
/**
 * Gestione delle stringhe non tradotte per il plugin mee-lang.
 * 
 * Questo file risolve il problema per cui i testi di temi e plugin 
 * (come "Leggi tutto", "Cerca", ecc.) restavano in italiano sulle pagine tradotte,
 * intercettando le chiamate gettext e memorizzando i testi mancanti.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Funzione di appoggio per memorizzare le viste in memoria statica.
 * Con due argomenti aggiunge il testo, senza argomenti restituisce l'array.
 */
function mee_lang_stringhe_viste( $lingua = null, $testo = null ) {
	static $viste = array();

	if ( $lingua !== null && $testo !== null ) {
		$viste[$lingua][$testo] = true;
	}

	return $viste;
}

/**
 * Tutte le traduzioni verso una lingua, caricate una volta sola per richiesta:
 * impronta => testo tradotto. Torna null se il database non c'e' (prove in PHP
 * puro): in quel caso si usa mee_lang_memoria_cerca() una frase alla volta.
 */
function mee_lang_stringhe_della_lingua( $lingua ) {
	static $cache = array();
	global $wpdb;
	if ( isset( $cache[ $lingua ] ) ) {
		return $cache[ $lingua ];
	}
	if ( ! is_object( $wpdb ) || ! method_exists( $wpdb, 'get_results' ) || ! function_exists( 'mee_lang_memoria_tabella' ) ) {
		return null;
	}
	$tabella = mee_lang_memoria_tabella();
	if ( '' === $tabella ) {
		return null;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name built from $wpdb->prefix; cached per request in $cache.
	$righe = $wpdb->get_results(
		$wpdb->prepare( "SELECT impronta, tradotto FROM {$tabella} WHERE lingua_a = %s LIMIT 5000", $lingua ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nome tabella nostro, valore preparato.
		ARRAY_A
	);
	$mappa = array();
	foreach ( (array) $righe as $riga ) {
		if ( isset( $riga['impronta'], $riga['tradotto'] ) ) {
			$mappa[ (string) $riga['impronta'] ] = (string) $riga['tradotto'];
		}
	}
	$cache[ $lingua ] = $mappa;
	return $mappa;
}

/**
 * Filtra le stringhe gettext per tradurle o raccoglierle se mancanti.
 */
function mee_lang_stringhe_traduci( $tradotto, $originale, $dominio ) {
	if ( ! is_string( $tradotto ) || trim( $tradotto ) === '' ) {
		return $tradotto;
	}

	/* [30/10/2026] Anche il dominio woocommerce passa di qui: prima era escluso e
	   le sue frasi (oltre le 16 di woocommerce-negozio.php) restavano nella lingua
	   del .po e senza posto dove tradurle. Il filtro del negozio gira DOPO (30). */
	if ( function_exists( 'is_admin' ) && is_admin() ) {
		return $tradotto;
	}

	// [24/10/2026] Solo quando WordPress sa gia' quale pagina mostra (azione 'wp'):
	// prima i testi chiesti all'avvio (sale, cookie) facevano cadere il sito con un 500.
	if ( function_exists( 'did_action' ) && ! did_action( 'wp' ) ) {
		return $tradotto;
	}

	if ( ! function_exists( 'mee_lang_lingua_corrente' ) || ! function_exists( 'mee_lang_lingua_del_sito' ) || ! function_exists( 'mee_lang_memoria_cerca' ) ) {
		return $tradotto;
	}

	$lingua = (string) mee_lang_lingua_corrente();
	$sito = (string) mee_lang_lingua_del_sito();

	if ( $lingua === '' || $lingua === $sito ) {
		return $tradotto;
	}

	// 6. Cerca nella memoria. [24/10/2026] gettext si chiama centinaia di volte per
	// pagina: una domanda al database per testo rallenterebbe il sito. Con il database
	// vero si caricano in un colpo solo tutte le traduzioni della lingua (una query).
	$tutte = mee_lang_stringhe_della_lingua( $lingua );
	if ( null !== $tutte && function_exists( 'mee_lang_impronta_testo' ) ) {
		foreach ( array( array( $tradotto, $sito ), array( (string) $originale, 'en' ) ) as $coppia ) {
			$chiave = mee_lang_impronta_testo( $coppia[0], $coppia[1], $lingua );
			if ( '' !== trim( $coppia[0] ) && isset( $tutte[ $chiave ] ) && '' !== trim( $tutte[ $chiave ] ) ) {
				return $tutte[ $chiave ];
			}
		}
		mee_lang_stringhe_viste( $lingua, $tradotto );
		return $tradotto;
	}

	$risultato = mee_lang_memoria_cerca( $tradotto, $sito, $lingua );
	if ( is_array( $risultato ) && isset( $risultato['tradotto'] ) && is_string( $risultato['tradotto'] ) && trim( $risultato['tradotto'] ) !== '' ) {
		return $risultato['tradotto'];
	}
	if ( is_string( $risultato ) && trim( $risultato ) !== '' ) {
		return $risultato;
	}

	/* Anche quando il .po non ha tradotto (originale uguale al testo): e' il caso di WooCommerce senza pacchetto lingua. */
	if ( is_string( $originale ) && trim( $originale ) !== '' ) {
		$risultato_orig = mee_lang_memoria_cerca( $originale, 'en', $lingua );
		if ( is_array( $risultato_orig ) && isset( $risultato_orig['tradotto'] ) && is_string( $risultato_orig['tradotto'] ) && trim( $risultato_orig['tradotto'] ) !== '' ) {
			return $risultato_orig['tradotto'];
		}
		if ( is_string( $risultato_orig ) && trim( $risultato_orig ) !== '' ) {
			return $risultato_orig;
		}
	}

	// 7. Se non trovato, aggiungi all'elenco statico
	mee_lang_stringhe_viste( $lingua, $tradotto );

	return $tradotto;
}

/**
 * Salva le viste raccolte nelle opzioni di WordPress in modo incrementale.
 */
function mee_lang_stringhe_salva_viste() {
	$viste = mee_lang_stringhe_viste();
	if ( empty( $viste ) ) {
		return;
	}

	$salvate = get_option( 'mee_lang_stringhe_da_tradurre', array() );
	if ( ! is_array( $salvate ) ) {
		$salvate = array();
	}

	$modificato = false;

	foreach ( $viste as $lingua => $testi ) {
		if ( ! isset( $salvate[$lingua] ) || ! is_array( $salvate[$lingua] ) ) {
			$salvate[$lingua] = array();
		}

		foreach ( $testi as $testo => $valore ) {
			if ( ! isset( $salvate[$lingua][$testo] ) ) {
				if ( count( $salvate[$lingua] ) >= 500 ) {
					continue;
				}
				$salvate[$lingua][$testo] = true;
				$modificato = true;
			}
		}
	}

	if ( $modificato ) {
		update_option( 'mee_lang_stringhe_da_tradurre', $salvate, false );
	}
}

if ( ! defined( 'MEE_LANG_STRINGHE' ) ) {
	define( 'MEE_LANG_STRINGHE', true );
	add_filter( 'gettext', 'mee_lang_stringhe_traduci', 20, 3 );
	add_action( 'shutdown', 'mee_lang_stringhe_salva_viste' );
}
