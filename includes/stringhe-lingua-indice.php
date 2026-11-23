<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'mee_lang_assegna_domini' ) ) {
	/**
	 * Trova il plugin o il tema delle frasi senza dominio, dai cataloghi dei plugin attivi.
	 * Una volta all'ora, 6 secondi al massimo. Salva in mee_lang_stringhe_dominio.
	 *
	 * @param array $frasi Le frasi raccolte.
	 */
	function mee_lang_assegna_domini( $frasi ) {
		$noti  = get_option( 'mee_lang_stringhe_dominio', array() );
		$noti  = is_array( $noti ) ? $noti : array();
		$cerca = array();
		foreach ( (array) $frasi as $frase ) {
			if ( ! isset( $noti[ (string) $frase ] ) ) {
				$cerca[ (string) $frase ] = true;
			}
		}
		if ( empty( $cerca ) || get_transient( 'mee_lang_domini_ora' ) ) {
			return;
		}
		set_transient( 'mee_lang_domini_ora', 1, HOUR_IN_SECONDS );
		$inizio = microtime( true );
		foreach ( mee_lang_domini_attivi() as $dominio ) {
			if ( empty( $cerca ) || ( microtime( true ) - $inizio ) > 6 ) {
				break;
			}
			$info = mee_lang_dominio_cartella( $dominio );
			$tipi = empty( $info['percorso_lingue'] ) ? array() : array( 'pot', 'po', 'mo' );
			foreach ( $tipi as $estensione ) {
				$trovati = glob( $info['percorso_lingue'] . '/*.' . $estensione );
				if ( empty( $trovati ) ) {
					continue;
				}
				if ( ! class_exists( 'mo' === $estensione ? 'MO' : 'PO', false ) ) {
					require_once ABSPATH . WPINC . '/pomo/' . ( 'mo' === $estensione ? 'mo' : 'po' ) . '.php';
				}
				$oggetto = ( 'mo' === $estensione ) ? new MO() : new PO();
				if ( $oggetto->import_from_file( $trovati[0] ) ) {
					foreach ( (array) $oggetto->entries as $voce ) {
						if ( isset( $cerca[ (string) $voce->singular ] ) ) {
							$noti[ (string) $voce->singular ] = $dominio;
							unset( $cerca[ (string) $voce->singular ] );
						}
					}
				}
				break;
			}
		}
		update_option( 'mee_lang_stringhe_dominio', $noti, false );
	}
}
