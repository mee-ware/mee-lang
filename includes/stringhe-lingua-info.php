<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'mee_lang_stringa_lingua_info' ) ) {
	/**
	 * La lingua di una frase e da dove viene l'informazione.
	 *
	 * @param string $frase  La frase.
	 * @param array  $attive Le lingue attive del sito.
	 * @param string $sito   La lingua del sito.
	 * @return array array( 'lingua' => codice, 'fonte' => 'utente'|'catalogo'|'stimata'|'predefinita' )
	 */
	function mee_lang_stringa_lingua_info( $frase, $attive, $sito ) {
		$frase  = (string) $frase;
		$attive = array_values( array_unique( array_map( 'strtolower', array_map( 'strval', (array) $attive ) ) ) );
		$sito   = strtolower( (string) $sito );
		$scelte = function_exists( 'get_option' ) ? get_option( 'mee_lang_stringhe_lingua', array() ) : array();
		$hash   = md5( $frase );
		if ( is_array( $scelte ) && isset( $scelte[ $hash ] ) && in_array( (string) $scelte[ $hash ], $attive, true ) ) {
			return array(
				'lingua' => (string) $scelte[ $hash ],
				'fonte'  => 'utente',
			);
		}

		// Intestazione Language del catalogo .pot del plugin (se c'e' e se e' una lingua attiva).
		$dominio = mee_lang_stringa_dominio( $frase );
		$info    = ( '' !== $dominio ) ? mee_lang_dominio_cartella( $dominio ) : array();
		if ( ! empty( $info['percorso_lingue'] ) && is_readable( $info['percorso_lingue'] . '/' . $dominio . '.pot' ) ) {
			$testa = (string) file_get_contents( $info['percorso_lingue'] . '/' . $dominio . '.pot', false, null, 0, 2000 );
			if ( preg_match( '/"Language:\s*([A-Za-z_-]+)\s*\\\\n"/', $testa, $m ) ) {
				$codice = strtolower( substr( (string) $m[1], 0, 2 ) );
				if ( '' !== $codice && in_array( $codice, $attive, true ) ) {
					return array(
						'lingua' => $codice,
						'fonte'  => 'catalogo',
					);
				}
			}
		}

		if ( '' !== $dominio && in_array( 'en', $attive, true ) ) {
			foreach ( $attive as $altra ) {
				if ( 'en' !== $altra && '' !== mee_lang_stringa_dal_plugin( $frase, $altra ) ) {
					return array(
						'lingua' => 'en',
						'fonte'  => 'catalogo',
					);
				}
			}
		}
		$punti = mee_lang_stringa_punti( $frase, $attive );
		arsort( $punti );
		$migliori = array_keys( $punti );
		if ( ! empty( $migliori ) && $punti[ $migliori[0] ] > 0 && ( count( $migliori ) < 2 || $punti[ $migliori[0] ] > $punti[ $migliori[1] ] ) ) {
			return array(
				'lingua' => (string) $migliori[0],
				'fonte'  => 'stimata',
			);
		}
		if ( in_array( $sito, $attive, true ) ) {
			return array(
				'lingua' => $sito,
				'fonte'  => 'predefinita',
			);
		}
		return array(
			'lingua' => isset( $attive[0] ) ? (string) $attive[0] : $sito,
			'fonte'  => 'predefinita',
		);
	}
}
