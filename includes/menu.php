<?php
/**
 * Gestisce la traduzione delle voci dei menu di navigazione in base alla lingua corrente.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * [5/11/2026] Nel posto del menu si mette il menu di quella lingua, se l'import ne ha portato uno:
 * in WPML ogni lingua ha il suo menu e le voci possono essere diverse («Contatti», non «Contact»).
 *
 * @param array $posizioni Posizione => term_id del menu.
 * @return array
 */
function mee_lang_menu_posizioni_nella_lingua( $posizioni ) {
	if ( ! is_array( $posizioni ) || ( function_exists( 'is_admin' ) && is_admin() ) || ! function_exists( 'mee_lang_lingua_corrente' ) ) {
		return $posizioni;
	}
	if ( function_exists( 'mee_lang_altro_plugin_attivo' ) && mee_lang_altro_plugin_attivo() ) {
		return $posizioni;
	}
	$menu   = (array) get_option( 'mee_lang_menu_tradotti', array() );
	$lingua = (string) mee_lang_lingua_corrente();
	foreach ( $posizioni as $posto => $id ) {
		if ( isset( $menu[ (int) $id ][ $lingua ] ) ) {
			$posizioni[ $posto ] = (int) $menu[ (int) $id ][ $lingua ];
		}
	}

	return $posizioni;
}

/**
 * Filtra gli oggetti del menu per adattarli alla lingua corrente.
 *
 * @param array      $voci      Array di oggetti WP_Post o WP_Setup_Nav_Menu_Item.
 * @param mixed|null $argomenti Argomenti del menu.
 * @return array
 */
function mee_lang_menu_nella_lingua( $voci, $argomenti = null ) {
	if ( function_exists( 'mee_lang_altro_plugin_attivo' ) && mee_lang_altro_plugin_attivo() ) {
		return $voci;
	}
	// 1. Se $voci non e' un array o e' vuoto: return $voci.
	if ( ! is_array( $voci ) || empty( $voci ) ) {
		return $voci;
	}

	// 2. Se function_exists('is_admin') && is_admin(): return $voci senza toccarle.
	if ( function_exists( 'is_admin' ) && is_admin() ) {
		return $voci;
	}

	// 3. Se manca mee_lang_lingua_corrente o mee_lang_gruppo: return $voci.
	if ( ! function_exists( 'mee_lang_lingua_corrente' ) || ! function_exists( 'mee_lang_gruppo' ) ) {
		return $voci;
	}

	// 4. $lingua = (string) mee_lang_lingua_corrente(); se '' return $voci.
	$lingua = (string) mee_lang_lingua_corrente();
	if ( '' === $lingua ) {
		return $voci;
	}

	// 5. Per ogni voce tocca SOLO quelle con $voce->type === 'post_type' e (int) $voce->object_id > 0:
	foreach ( $voci as $voce ) {
		if ( isset( $voce->type, $voce->object_id ) && 'post_type' === $voce->type && (int) $voce->object_id > 0 ) {
			$gruppo = mee_lang_gruppo( (int) $voce->object_id );
			if ( isset( $gruppo[ $lingua ] ) && (int) $gruppo[ $lingua ] !== (int) $voce->object_id ) {
				$nuovo = (int) $gruppo[ $lingua ];
				$originale = get_post( (int) $voce->object_id );
				$copia = get_post( $nuovo );

				if ( null !== $originale && null !== $copia && isset( $voce->title ) && $voce->title === $originale->post_title ) {
					$voce->title = $copia->post_title;
				}
				$voce->url = get_permalink( $nuovo );
				$voce->object_id = $nuovo;
			}
		}
	}

	// 6. return $voci (stesso numero di voci, stesso ordine).
	return $voci;
}

if ( ! defined( 'MEE_LANG_MENU' ) ) {
	define( 'MEE_LANG_MENU', true );
	add_filter( 'theme_mod_nav_menu_locations', 'mee_lang_menu_posizioni_nella_lingua' );
	add_filter( 'wp_nav_menu_objects', 'mee_lang_menu_nella_lingua', 10, 2 );
}
