<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'mee_lang_locale_di_lingua' ) ) {
	/**
	 * Il locale di WordPress di un nostro codice lingua (it => it_IT).
	 *
	 * @param string $lingua Codice lingua.
	 * @return string
	 */
	function mee_lang_locale_di_lingua( $lingua ) {
		$lingua = strtolower( (string) $lingua );
		$base   = function_exists( 'mee_lang_lingue_base' ) ? (array) mee_lang_lingue_base() : array();
		if ( isset( $base[ $lingua ] ) ) {
			return (string) $base[ $lingua ];
		}
		return $lingua . '_' . strtoupper( $lingua );
	}
}

if ( ! function_exists( 'mee_lang_stringa_lingua' ) ) {
	/**
	 * Solo il codice lingua di una frase.
	 *
	 * @param string $frase  La frase.
	 * @param array  $attive Le lingue attive del sito.
	 * @param string $sito   La lingua del sito.
	 * @return string
	 */
	function mee_lang_stringa_lingua( $frase, $attive, $sito ) {
		$info = mee_lang_stringa_lingua_info( $frase, $attive, $sito );
		return (string) $info['lingua'];
	}
}
