<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'mee_lang_catalogo' ) ) {
	/**
	 * Il catalogo .mo (o .po) di un dominio in una lingua: originale => tradotto, piu' l'intestazione.
	 * Ogni catalogo si carica una volta sola per richiesta.
	 *
	 * @param string $dominio Il text domain.
	 * @param string $lingua  Codice lingua.
	 * @return array array( 'voci' => array( originale => tradotto ), 'header' => string )
	 */
	function mee_lang_catalogo( $dominio, $lingua ) {
		static $cache = array();
		$chiave = (string) $dominio . '|' . (string) $lingua;
		if ( isset( $cache[ $chiave ] ) ) {
			return $cache[ $chiave ];
		}
		$fuori  = array(
			'voci'   => array(),
			'header' => '',
		);
		$info   = mee_lang_dominio_cartella( $dominio );
		$locale = mee_lang_locale_di_lingua( $lingua );
		$cerca  = array();
		if ( ! empty( $info['percorso_lingue'] ) ) {
			$cerca[] = $info['percorso_lingue'] . '/' . ( 'tema' === $info['tipo'] ? '' : $dominio . '-' ) . $locale;
		}
		if ( defined( 'WP_LANG_DIR' ) ) {
			$cerca[] = WP_LANG_DIR . ( ( ! empty( $info['tipo'] ) && 'tema' === $info['tipo'] ) ? '/themes/' : '/plugins/' ) . $dominio . '-' . $locale;
		}
		foreach ( $cerca as $base ) {
			foreach ( array( 'mo' => 'MO', 'po' => 'PO' ) as $estensione => $classe ) {
				$file = $base . '.' . $estensione;
				if ( ! is_readable( $file ) ) {
					continue;
				}
				if ( ! class_exists( $classe, false ) && defined( 'ABSPATH' ) && defined( 'WPINC' ) ) {
					require_once ABSPATH . WPINC . '/pomo/' . $estensione . '.php';
				}
				if ( ! class_exists( $classe ) ) {
					continue;
				}
				$oggetto = new $classe();
				if ( $oggetto->import_from_file( $file ) ) {
					foreach ( (array) $oggetto->entries as $voce ) {
						if ( ! empty( $voce->translations[0] ) ) {
							$fuori['voci'][ (string) $voce->singular ] = (string) $voce->translations[0];
						}
					}
					$fuori['header'] = isset( $oggetto->headers['Language'] ) ? (string) $oggetto->headers['Language'] : '';
					break 2;
				}
			}
		}
		$cache[ $chiave ] = $fuori;
		return $fuori;
	}
}
