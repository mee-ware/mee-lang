<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'mee_lang_frasi_per_dominio' ) ) {
	/**
	 * Le frasi raccolte, divise per plugin o tema (in ordine di nome, quelle senza dominio in fondo).
	 * Con $dominio non vuoto torna solo quelle di quel plugin.
	 *
	 * @param array  $lingue  Le lingue.
	 * @param string $dominio Il text domain scelto, o vuoto per tutti.
	 * @return string[]
	 */
	function mee_lang_frasi_per_dominio( $lingue, $dominio = '' ) {
		$tutte = mee_lang_frasi_raccolte( $lingue );
		if ( function_exists( 'mee_lang_assegna_domini' ) ) {
			mee_lang_assegna_domini( $tutte );
		}
		$gruppi = array();
		foreach ( $tutte as $frase ) {
			$d = mee_lang_stringa_dominio( $frase );
			if ( '' === (string) $dominio || $d === (string) $dominio ) {
				$gruppi[ $d ][] = $frase;
			}
		}
		uksort(
			$gruppi,
			function ( $a, $b ) {
				if ( '' === (string) $a || '' === (string) $b ) {
					return ( '' === (string) $a ) ? 1 : -1;
				}
				return strcmp( (string) $a, (string) $b );
			}
		);
		return $gruppi ? array_merge( ...array_values( $gruppi ) ) : array();
	}
}

if ( ! function_exists( 'mee_lang_dominio_nome' ) ) {
	/**
	 * Il nome leggibile del plugin o tema di un text domain (il text domain stesso se non si trova).
	 *
	 * @param string $dominio Il text domain.
	 * @return string
	 */
	function mee_lang_dominio_nome( $dominio ) {
		$info = mee_lang_dominio_cartella( $dominio );
		return ! empty( $info['nome'] ) ? (string) $info['nome'] : (string) $dominio;
	}
}
