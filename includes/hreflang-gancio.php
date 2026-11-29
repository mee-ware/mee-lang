<?php
/**
 * mee-lang - l'hreflang agganciato a WordPress.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function mee_lang_hreflang_del_post() {
	if ( ( function_exists( 'is_tax' ) && is_tax() ) || ( function_exists( 'is_category' ) && is_category() ) || ( function_exists( 'is_tag' ) && is_tag() ) ) {
		$termine = function_exists( 'get_queried_object' ) ? get_queried_object() : null;
		if ( ! is_object( $termine ) || empty( $termine->term_id ) || ! function_exists( 'mee_lang_woo_termini_del_gruppo' ) ) {
			return '';
		}
		if ( function_exists( 'mee_lang_tassonomia_traducibile' ) && ! mee_lang_tassonomia_traducibile( (string) $termine->taxonomy ) ) {
			$traduzioni = array();
			foreach ( (array) mee_lang_lingue_attive() as $lingua ) {
				$GLOBALS['mee_lang_lingua_link'] = (string) $lingua;
				$link = get_term_link( (int) $termine->term_id, (string) $termine->taxonomy );
				if ( ! is_wp_error( $link ) && is_string( $link ) && '' !== $link ) {
					$traduzioni[ $lingua ] = $link;
				}
			}
			unset( $GLOBALS['mee_lang_lingua_link'] );
			return count( $traduzioni ) < 2 ? '' : mee_lang_hreflang_tags( array_keys( $traduzioni ), $traduzioni, mee_lang_lingua_del_sito() );
		}
		$gruppo = mee_lang_woo_termini_del_gruppo( (int) $termine->term_id );
		if ( count( $gruppo ) < 2 ) {
			return '';
		}
		$traduzioni = array();
		foreach ( $gruppo as $lingua => $term_id ) {
			$link = get_term_link( (int) $term_id, (string) $termine->taxonomy );
			if ( ! is_wp_error( $link ) && is_string( $link ) && '' !== $link ) {
				$traduzioni[ $lingua ] = $link;
			}
		}
		$lingue = function_exists( 'mee_lang_lingue_attive' ) ? mee_lang_lingue_attive() : array_keys( $traduzioni );
		return mee_lang_hreflang_tags( $lingue, $traduzioni, mee_lang_lingua_del_sito() );
	}

	$post_id = mee_lang_post_corrente_id();
	if ( $post_id <= 0 ) {
		return '';
	}

	if ( function_exists( 'mee_lang_newspaper_e_pagina_mobile' ) && mee_lang_newspaper_e_pagina_mobile( $post_id ) ) {
		return '';
	}

	if ( function_exists( 'mee_lang_lingue_attive' ) && count( (array) mee_lang_lingue_attive() ) < 2 ) {
		return '';
	}
	$traduzioni   = mee_lang_links_traduzioni( $post_id );
	$lingue       = array_values( array_unique( array_merge( mee_lang_lingue_del_gruppo( $post_id ), array_keys( (array) $traduzioni ) ) ) );
	$lingua_sito  = mee_lang_lingua_del_sito();

	$con_indirizzo = 0;
	foreach ( $lingue as $lingua ) {
		if ( isset( $traduzioni[ $lingua ] ) && '' !== $traduzioni[ $lingua ] ) {
			$con_indirizzo++;
		}
	}
	if ( $con_indirizzo < 1 ) {
		return '';
	}

	return mee_lang_hreflang_tags( $lingue, $traduzioni, $lingua_sito );
}

function mee_lang_stampa_hreflang() {
	if ( function_exists( 'mee_lang_altro_plugin_attivo' ) && mee_lang_altro_plugin_attivo() ) {
		return;
	}
	if ( ! is_singular() && ! is_tax() && ! is_category() && ! is_tag() ) {
		return;
	}
	if ( ! apply_filters( 'mee_lang_stampa_hreflang', true ) ) {
		return;
	}
	$memoria =& mee_lang_hreflang_memoria();
	if ( $memoria['aperto'] ) {
		return;
	}
	$nostri = mee_lang_hreflang_del_post();
	if ( '' !== $nostri ) {
		echo $nostri; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

/**
 * La memoria del buffer: chi l'ha aperto e cosa ci ha messo dentro.
 */
function &mee_lang_hreflang_memoria( $azzera = false ) {
	static $memoria = array( 'aperto' => false, 'nostri' => null, 'livello' => 0 );
	if ( $azzera ) {
		$memoria = array( 'aperto' => false, 'nostri' => null, 'livello' => 0 );
	}
	return $memoria;
}

/**
 * Apre il buffer e calcola i nostri tag.
 */
function mee_lang_hreflang_apri() {
	if ( function_exists( 'mee_lang_altro_plugin_attivo' ) && mee_lang_altro_plugin_attivo() ) {
		return;
	}
	if ( ! is_singular() && ! is_tax() && ! is_category() && ! is_tag() ) {
		return;
	}
	$memoria          =& mee_lang_hreflang_memoria();
	$memoria['nostri'] = mee_lang_hreflang_del_post();
	if ( '' !== (string) $memoria['nostri'] ) {
		$memoria['livello'] = ob_get_level();
		ob_start();
		$memoria['aperto'] = true;
	}
}

/**
 * Chiude il buffer e decide se i nostri tag si stampano o si buttano.
 */
function mee_lang_hreflang_chiudi() {
	if ( function_exists( 'mee_lang_altro_plugin_attivo' ) && mee_lang_altro_plugin_attivo() ) {
		return;
	}
	$memoria =& mee_lang_hreflang_memoria();
	if ( ! $memoria['aperto'] ) {
		$nostri = (string) $memoria['nostri'];
		$memoria['nostri'] = '';
		if ( '' !== $nostri && false === stripos( ob_get_contents(), 'hreflang' ) ) {
			echo $nostri; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		return;
	}
	$livello_corrente = ob_get_level();
	if ( $livello_corrente < $memoria['livello'] + 1 ) {
		$nostri = (string) $memoria['nostri'];
		$memoria['aperto'] = false;
		$memoria['nostri'] = '';
		if ( '' !== $nostri && false === stripos( ob_get_contents(), 'hreflang' ) ) {
			echo $nostri; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		return;
	}
	if ( $livello_corrente > $memoria['livello'] + 1 ) {
		$memoria['aperto'] = false;
		return;
	}
	$memoria['aperto'] = false;
	$nostri = (string) $memoria['nostri'];
	$memoria['nostri'] = '';
	$testa  = ob_get_clean();
	if ( '' === $nostri ) {
		if ( false !== $testa ) {
			echo $testa; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		return;
	}
	if ( false === $testa ) {
		return;
	}
	if ( false !== stripos( $testa, 'hreflang' ) ) {
		$nostri = '';
	}
	echo $testa . $nostri; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Chiude il buffer tardi a shutdown se resté aperto.
 */
function mee_lang_hreflang_chiudi_tardi() {
	if ( function_exists( 'mee_lang_altro_plugin_attivo' ) && mee_lang_altro_plugin_attivo() ) {
		return;
	}
	$memoria =& mee_lang_hreflang_memoria();
	if ( $memoria['aperto'] ) {
		$memoria['aperto'] = false;
		$testa = ob_get_clean();
		if ( false !== $testa ) {
			echo $testa; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		return;
	}
	$nostri = (string) $memoria['nostri'];
	if ( '' !== $nostri && false === stripos( ob_get_contents(), 'hreflang' ) ) {
		$testa = ob_get_clean();
		if ( false !== $testa ) {
			echo $testa . $nostri; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		} else {
			echo $nostri; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}
}

function mee_lang_canonical( $url ) {
	if ( function_exists( 'mee_lang_altro_plugin_attivo' ) && mee_lang_altro_plugin_attivo() ) {
		return $url;
	}
	if ( function_exists( 'is_shop' ) && is_shop() && function_exists( 'mee_lang_lingua_corrente' ) ) {
		$lingua_negozio = (string) mee_lang_lingua_corrente();
		return ( '' === $lingua_negozio || $lingua_negozio === mee_lang_lingua_del_sito() ) ? $url : preg_replace( '#^(https?://[^/]+)(/(?!' . preg_quote( $lingua_negozio, '#' ) . '/))#', '$1/' . $lingua_negozio . '$2', (string) $url );
	}
	if ( ( function_exists( 'is_category' ) && is_category() ) || ( function_exists( 'is_tag' ) && is_tag() ) || ( function_exists( 'is_tax' ) && is_tax() ) ) {
		$termine = function_exists( 'get_queried_object' ) ? get_queried_object() : null;
		if ( is_object( $termine ) && ! empty( $termine->term_id ) && '' !== (string) get_term_meta( (int) $termine->term_id, 'mee_lang', true ) ) {
			$suo = get_term_link( (int) $termine->term_id, (string) $termine->taxonomy );
			return ( is_string( $suo ) && '' !== $suo ) ? $suo : $url;
		}
		return $url;
	}

	$post_id = mee_lang_post_corrente_id();
	if ( $post_id <= 0 ) {
		return $url;
	}

	$lingua_del_post = mee_lang_lingua_del_post( $post_id );
	if ( '' === $lingua_del_post || $lingua_del_post === mee_lang_lingua_del_sito() ) {
		return $url;
	}

	$suo = get_permalink( $post_id );
	if ( ! is_string( $suo ) || '' === $suo ) {
		return $url;
	}

	return $suo;
}

if ( ! defined( 'MEE_LANG_HREFLANG_GANCIO' ) ) {
	define( 'MEE_LANG_HREFLANG_GANCIO', true );

	add_action( 'wp_head', 'mee_lang_hreflang_apri', 0 );
	add_action( 'wp_head', 'mee_lang_hreflang_chiudi', 999 );
	add_action( 'wp_head', 'mee_lang_stampa_hreflang', 1 );
	add_action( 'shutdown', 'mee_lang_hreflang_chiudi_tardi', 0 );
	add_filter( 'get_canonical_url', 'mee_lang_canonical' );
	add_filter( 'wpseo_canonical', 'mee_lang_canonical', 20 );
	add_filter( 'rank_math/frontend/canonical', 'mee_lang_canonical' );
}
