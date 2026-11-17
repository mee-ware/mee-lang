<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'mee_lang_stringa_dal_plugin' ) ) {
	/**
	 * La traduzione che il plugin ha gia' nel suo catalogo per una frase e una lingua ('' se non c'e').
	 *
	 * @param string $frase  La frase.
	 * @param string $lingua Codice lingua.
	 * @return string
	 */
	function mee_lang_stringa_dal_plugin( $frase, $lingua ) {
		$dominio = mee_lang_stringa_dominio( $frase );
		if ( '' === $dominio ) {
			return '';
		}
		$catalogo = mee_lang_catalogo( $dominio, $lingua );
		return isset( $catalogo['voci'][ (string) $frase ] ) ? (string) $catalogo['voci'][ (string) $frase ] : '';
	}
}

if ( ! function_exists( 'mee_lang_stringa_punti' ) ) {
	/**
	 * Punti di ogni lingua attiva per una frase (parole comuni e lettere tipiche).
	 *
	 * @param string $frase  La frase.
	 * @param array  $attive Le lingue attive.
	 * @return array lingua => punti.
	 */
	function mee_lang_stringa_punti( $frase, $attive ) {
		$minuscolo = function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $frase, 'UTF-8' ) : strtolower( (string) $frase );
		$piano     = function_exists( 'remove_accents' ) ? remove_accents( $minuscolo ) : $minuscolo;
		$parole    = preg_split( '/[^a-z]+/', $piano, -1, PREG_SPLIT_NO_EMPTY );
		$elenchi   = mee_lang_stringa_parole();
		$punti  = array();
		$liste  = array();
		$quante = array();
		foreach ( (array) $attive as $lingua ) {
			$punti[ $lingua ] = 0;
			$liste[ $lingua ] = isset( $elenchi[ $lingua ] ) ? array_flip( explode( ' ', $elenchi[ $lingua ] ) ) : array();
			foreach ( array_keys( $liste[ $lingua ] ) as $parola ) {
				$quante[ $parola ] = isset( $quante[ $parola ] ) ? $quante[ $parola ] + 1 : 1;
			}
		}
		foreach ( $liste as $lingua => $lista ) {
			foreach ( (array) $parole as $parola ) {
				if ( isset( $lista[ $parola ] ) ) {
					$punti[ $lingua ] += ( 1 === $quante[ $parola ] ) ? 3 : 1;
				}
			}
		}
		$indizi = array(
			'it' => array( '/[\x{00E0}\x{00E8}\x{00EC}\x{00F2}\x{00F9}](?=[^\p{L}]|$)/u', 2 ),
			'de' => array( '/[\x{00E4}\x{00F6}\x{00FC}\x{00DF}]/u', 2 ),
			'es' => array( '/[\x{00F1}\x{00BF}\x{00A1}]/u', 2 ),
			'pt' => array( '/[\x{00E3}\x{00F5}]/u', 2 ),
			'fr' => array( '/[\x{00E7}\x{0153}\x{00EA}\x{00EE}\x{00F4}\x{00FB}]/u', 1 ),
		);
		foreach ( $indizi as $lingua => $regola ) {
			if ( isset( $punti[ $lingua ] ) && preg_match( $regola[0], $minuscolo ) ) {
				$punti[ $lingua ] += $regola[1];
			}
		}
		return $punti;
	}
}
