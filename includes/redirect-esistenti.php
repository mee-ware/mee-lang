<?php
/**
 * mee-lang - I REDIRECT CHE IL SITO HA GIA'.
 *
 * Chi arriva da WPML spesso ha gia' un plugin che sposta gli indirizzi (il piu'
 * diffuso e' Redirection). Quei redirect sono informazione del cliente: non si
 * buttano e non si duplicano. Qui si leggono e si portano nella nostra mappa,
 * con le stesse regole (un vecchio indirizzo punta a un solo nuovo, il primo
 * vince), cosi' dopo l'import continuano a funzionare anche se il plugin che
 * li gestiva viene spento.
 *
 * Si leggono solo i redirect semplici: 301 o 302, indirizzo verso indirizzo,
 * senza espressioni regolari (quelle restano al plugin del cliente: un modello
 * sbagliato puo' spostare mille pagine, e non e' compito nostro).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'MEE_LANG_REDIRECT_ESISTENTI' ) ) {
	define( 'MEE_LANG_REDIRECT_ESISTENTI', true );

	/**
	 * I redirect di Redirection, come elenco percorso vecchio => percorso nuovo.
	 * Torna un array vuoto se il plugin non c'e' o se la tabella non esiste.
	 *
	 * @return array
	 */
	if ( ! function_exists( 'mee_lang_redirect_esistenti_redirection' ) ) {
		function mee_lang_redirect_esistenti_redirection() {
			global $wpdb;
			if ( ! isset( $wpdb ) || ! is_object( $wpdb ) || ! method_exists( $wpdb, 'get_results' ) ) {
				return array();
			}

			$tabella = $wpdb->prefix . 'redirection_items';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- leggiamo il plugin Redirection che c'e' sul sito, una volta sola durante l'import
			$esiste = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tabella ) );
			if ( (string) $esiste !== (string) $tabella ) {
				return array();
			}

			// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- il nome della tabella viene da $wpdb->prefix
			$righe = $wpdb->get_results( "SELECT url, action_code, action_type, action_data, regex, status FROM {$tabella}" );
			if ( ! is_array( $righe ) ) {
				return array();
			}

			$fuori = array();
			foreach ( $righe as $riga ) {
				if ( isset( $riga->status ) && 'enabled' !== (string) $riga->status ) {
					continue;
				}
				if ( isset( $riga->regex ) && (int) $riga->regex > 0 ) {
					continue;
				}
				if ( isset( $riga->action_type ) && 'url' !== (string) $riga->action_type ) {
					continue;
				}
				$codice = isset( $riga->action_code ) ? (int) $riga->action_code : 0;
				if ( 301 !== $codice && 302 !== $codice ) {
					continue;
				}
				$vecchio = function_exists( 'mee_lang_redirect_pulito' ) ? mee_lang_redirect_pulito( (string) $riga->url ) : '';
				$nuovo   = function_exists( 'mee_lang_redirect_pulito' ) ? mee_lang_redirect_pulito( (string) $riga->action_data ) : '';
				if ( '' === $vecchio || '' === $nuovo || $vecchio === $nuovo ) {
					continue;
				}
				$fuori[ $vecchio ] = $nuovo;
			}

			return $fuori;
		}
	}

	/**
	 * Porta nella mappa i redirect che il sito ha gia'.
	 *
	 * @return array array( 'trovati' => int, 'aggiunti' => int ).
	 */
	if ( ! function_exists( 'mee_lang_redirect_importa_esistenti' ) ) {
		function mee_lang_redirect_importa_esistenti() {
			$trovati = mee_lang_redirect_esistenti_redirection();
			$aggiunti = 0;
			if ( array() === $trovati || ! function_exists( 'mee_lang_redirect_aggiungi' ) ) {
				return array( 'trovati' => count( $trovati ), 'aggiunti' => 0 );
			}
			foreach ( $trovati as $vecchio => $nuovo ) {
				if ( mee_lang_redirect_aggiungi( $vecchio, $nuovo ) ) {
					$aggiunti++;
				}
			}

			return array( 'trovati' => count( $trovati ), 'aggiunti' => $aggiunti );
		}
	}
}
