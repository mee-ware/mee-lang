<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'mee_lang_stringa_dominio_visto' ) ) {
	/**
	 * Memoria della richiesta: frase => dominio gettext. Con due argomenti aggiunge, senza argomenti restituisce.
	 *
	 * @param string|null $testo   La frase.
	 * @param string|null $dominio Il text domain.
	 * @return array
	 */
	function mee_lang_stringa_dominio_visto( $testo = null, $dominio = null ) {
		static $visti = array();
		if ( null !== $testo && null !== $dominio && '' !== (string) $dominio && ! isset( $visti[ (string) $testo ] ) ) {
			$visti[ (string) $testo ] = (string) $dominio;
		}
		return $visti;
	}
}

if ( ! function_exists( 'mee_lang_stringa_dominio' ) ) {
	/**
	 * Il dominio di una frase raccolta ('' se non si sa).
	 *
	 * @param string $frase La frase.
	 * @return string
	 */
	function mee_lang_stringa_dominio( $frase ) {
		$tutti = function_exists( 'get_option' ) ? get_option( 'mee_lang_stringhe_dominio', array() ) : array();
		return ( is_array( $tutti ) && isset( $tutti[ (string) $frase ] ) ) ? (string) $tutti[ (string) $frase ] : '';
	}
}
