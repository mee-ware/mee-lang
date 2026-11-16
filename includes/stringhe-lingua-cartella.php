<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'mee_lang_dominio_cartella' ) ) {
	/**
	 * Dove sta il plugin o il tema di un text domain.
	 *
	 * @param string $dominio Il text domain.
	 * @return array array( 'cartella', 'tipo' => 'plugin'|'tema', 'nome', 'percorso_lingue' ) o array().
	 */
	function mee_lang_dominio_cartella( $dominio ) {
		static $cache = array();
		$dominio = (string) $dominio;
		if ( '' === $dominio ) {
			return array();
		}
		if ( isset( $cache[ $dominio ] ) ) {
			return $cache[ $dominio ];
		}
		$trovato = array();
		if ( ! function_exists( 'get_plugins' ) && defined( 'ABSPATH' ) && file_exists( ABSPATH . 'wp-admin/includes/plugin.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( function_exists( 'get_plugins' ) && defined( 'WP_PLUGIN_DIR' ) ) {
			foreach ( (array) get_plugins() as $file => $dati ) {
				$cartella  = dirname( (string) $file );
				$testo_dom = isset( $dati['TextDomain'] ) ? (string) $dati['TextDomain'] : '';
				if ( $testo_dom === $dominio || ( '' === $testo_dom && $cartella === $dominio ) ) {
					$via     = ( isset( $dati['DomainPath'] ) && '' !== (string) $dati['DomainPath'] ) ? (string) $dati['DomainPath'] : '/languages';
					$trovato = array(
						'cartella'        => WP_PLUGIN_DIR . '/' . $cartella,
						'tipo'            => 'plugin',
						'nome'            => isset( $dati['Name'] ) ? (string) $dati['Name'] : $dominio,
						'percorso_lingue' => WP_PLUGIN_DIR . '/' . $cartella . $via,
					);
					break;
				}
			}
		}
		if ( empty( $trovato ) && function_exists( 'wp_get_themes' ) ) {
			foreach ( (array) wp_get_themes() as $slug => $tema ) {
				if ( (string) $tema->get( 'TextDomain' ) === $dominio || (string) $slug === $dominio ) {
					$via     = (string) $tema->get( 'DomainPath' );
					$trovato = array(
						'cartella'        => $tema->get_stylesheet_directory(),
						'tipo'            => 'tema',
						'nome'            => (string) $tema->get( 'Name' ),
						'percorso_lingue' => $tema->get_stylesheet_directory() . ( '' !== $via ? $via : '/languages' ),
					);
					break;
				}
			}
		}
		$cache[ $dominio ] = $trovato;
		return $trovato;
	}
}
