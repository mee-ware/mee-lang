<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Dati strutturati JSON-LD per le pagine e le relative traduzioni.
 */

/**
 * Restituisce i codici delle lingue disponibili per il sito.
 *
 * @return array Lista di codici lingua.
 */
function mee_lang_ld_hreflang_lingue() {
	if ( function_exists( 'mee_lang_lingue_disponibili' ) ) {
		$lingue = mee_lang_lingue_disponibili();
	} else {
		/*
		 * Questo ripiego va collegato alla funzione vera che gestisce
		 * le lingue abilitate per il sito.
		 */
		$lingue = get_option( 'mee_lang_lingue', array() );
	}

	$codici = array();

	foreach ( (array) $lingue as $chiave => $valore ) {
		$codice = is_int( $chiave ) ? $valore : $chiave;

		if ( ! is_string( $codice ) ) {
			continue;
		}

		$codice = sanitize_key( strtolower( trim( $codice ) ) );

		if ( '' === $codice ) {
			continue;
		}

		$codici[ $codice ] = true;
	}

	return array_keys( $codici );
}

/**
 * Prepara i dati JSON-LD della pagina corrente.
 *
 * @return array Dati strutturati della pagina.
 */
function mee_lang_ld_dati() {
	$lingua = '';

	if ( function_exists( 'mee_lang_lingua_corrente' ) ) {
		$lingua = (string) mee_lang_lingua_corrente();
	} elseif ( function_exists( 'mee_lang_lingua_del_sito' ) ) {
		$lingua = (string) mee_lang_lingua_del_sito();
	}

	$lingua = sanitize_key( strtolower( trim( $lingua ) ) );

	$post_id = 0;

	if ( function_exists( 'mee_lang_post_corrente_id' ) ) {
		$post_id = (int) mee_lang_post_corrente_id();
	} elseif ( function_exists( 'get_queried_object_id' ) ) {
		$post_id = (int) get_queried_object_id();
	}

	$url = '';

	if ( $post_id > 0 && function_exists( 'get_permalink' ) ) {
		$url = (string) get_permalink( $post_id );
	}

	if ( '' === $url && function_exists( 'home_url' ) ) {
		$url = (string) home_url( '/' );
	}

	$url = esc_url_raw( $url );

	$name = '';

	if ( $post_id > 0 && function_exists( 'get_the_title' ) ) {
		$name = (string) get_the_title( $post_id );
	}

	if ( '' === trim( $name ) && function_exists( 'wp_get_document_title' ) ) {
		$name = (string) wp_get_document_title();
	}

	/*
	 * Nel JSON-LD i valori devono mantenere il loro testo originale:
	 * l'escaping sicuro viene applicato dalla codifica JSON finale.
	 */
	$name = trim( wp_strip_all_tags( $name ) );

	$links = array();

	if ( $post_id > 0 && function_exists( 'mee_lang_links_traduzioni' ) ) {
		$links = (array) mee_lang_links_traduzioni( $post_id );
	}

	if ( empty( $links ) && $post_id > 0 && function_exists( 'mee_lang_gruppo' ) ) {
		$gruppo = (array) mee_lang_gruppo( $post_id );

		foreach ( $gruppo as $codice => $id_traduzione ) {
			if ( ! function_exists( 'get_permalink' ) ) {
				continue;
			}

			$links[ $codice ] = (string) get_permalink( (int) $id_traduzione );
		}
	}

	$lingue_sito = mee_lang_ld_hreflang_lingue();
	$traduzioni = array();

	foreach ( $links as $codice => $url_traduzione ) {
		if ( ! is_string( $codice ) ) {
			continue;
		}

		$codice = sanitize_key( strtolower( trim( $codice ) ) );

		if ( '' === $codice || $codice === $lingua ) {
			continue;
		}

		if ( ! empty( $lingue_sito ) && ! in_array( $codice, $lingue_sito, true ) ) {
			continue;
		}

		/*
		 * Alcune API del plugin restituiscono URL con entità HTML.
		 * Vengono riportate alla forma originale prima della validazione.
		 */
		$url_traduzione = html_entity_decode( (string) $url_traduzione, ENT_QUOTES, 'UTF-8' );
		$url_traduzione = esc_url_raw( $url_traduzione );

		if ( '' === $url_traduzione ) {
			continue;
		}

		$traduzioni[] = array(
			'@type'      => 'WebPage',
			'inLanguage' => $codice,
			'url'        => $url_traduzione,
		);
	}

	return array(
		'@context'       => 'https://schema.org',
		'@type'          => 'WebPage',
		'inLanguage'     => $lingua,
		'url'            => $url,
		'name'           => $name,
		'workTranslation' => $traduzioni,
	);
}

/**
 * Stampa i dati JSON-LD della pagina corrente.
 */
function mee_lang_ld_stampa() {
	$dati = mee_lang_ld_dati();

	/*
	 * I flag HEX impediscono che un valore contenuto nei dati chiuda
	 * prematuramente il tag script.
	 */
	$opzioni = JSON_UNESCAPED_SLASHES
		| JSON_UNESCAPED_UNICODE
		| JSON_HEX_TAG
		| JSON_HEX_AMP
		| JSON_HEX_APOS
		| JSON_HEX_QUOT;

	/* [7/11/2026] Solo wp_json_encode: il revisore di wordpress.org segnala il
	   ripiego json_encode() (escaping). wp_json_encode c'e' da WordPress 4.1. */
	$json = wp_json_encode( $dati, $opzioni );

	if ( ! is_string( $json ) || '' === $json ) {
		return;
	}

	/*
	 * Il JSON non viene passato a esc_html: dentro uno script le entità
	 * HTML non vengono decodificate e il contenuto JSON risulterebbe alterato.
	 * wp_print_inline_script_tag() (da WordPress 5.7) stampa il tag script e
	 * scappa l'attributo type da solo; il JSON e' gia' sicuro perche' nasce da
	 * wp_json_encode con i flag JSON_HEX_* (nessun </script> possibile dentro).
	 */
	wp_print_inline_script_tag( $json, array( 'type' => 'application/ld+json' ) );
}

if ( function_exists( 'add_action' ) ) {
	add_action( 'wp_head', 'mee_lang_ld_stampa', 20 );
}
