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

function mee_lang_menu_id_dall_argomento( $menu ) {
	if ( is_numeric( $menu ) ) {
		return (int) $menu;
	}
	if ( is_object( $menu ) ) {
		if ( isset( $menu->term_id ) ) {
			return (int) $menu->term_id;
		}
		if ( isset( $menu->ID ) ) {
			return (int) $menu->ID;
		}
		if ( isset( $menu->db_id ) ) {
			return (int) $menu->db_id;
		}
	}
	if ( is_string( $menu ) && function_exists( 'get_term_by' ) ) {
		$term = get_term_by( 'slug', $menu, 'nav_menu' );
		if ( ! $term ) {
			$term = get_term_by( 'name', $menu, 'nav_menu' );
		}
		if ( $term && isset( $term->term_id ) ) {
			return (int) $term->term_id;
		}
	}
	return 0;
}

function mee_lang_menu_argomento_nella_lingua( $args ) {
	if ( ! is_array( $args ) || ( function_exists( 'is_admin' ) && is_admin() ) || ! function_exists( 'mee_lang_lingua_corrente' ) ) {
		return $args;
	}
	if ( function_exists( 'mee_lang_altro_plugin_attivo' ) && mee_lang_altro_plugin_attivo() ) {
		return $args;
	}
	if ( ! isset( $args['menu'] ) ) {
		return $args;
	}
	$menu   = (array) get_option( 'mee_lang_menu_tradotti', array() );
	$lingua = (string) mee_lang_lingua_corrente();
	$id     = mee_lang_menu_id_dall_argomento( $args['menu'] );
	if ( $id > 0 && isset( $menu[ $id ][ $lingua ] ) ) {
		$args['menu'] = (int) $menu[ $id ][ $lingua ];
	} elseif ( ! ( function_exists( 'wp_get_nav_menu_object' ) && wp_get_nav_menu_object( $args['menu'] ) ) ) {
		// Menu richiesto inesistente: per questo tema, il menu del posto 'header-menu'
		// (gia' nella lingua della pagina) sostituisce il numero inesistente.
		$posizioni = array();
		if ( function_exists( 'get_theme_mod' ) ) {
			$mod = get_theme_mod( 'nav_menu_locations' );
			if ( is_array( $mod ) ) {
				$posizioni = $mod;
			}
		}
		if ( isset( $posizioni['header-menu'] ) ) {
			$id_posto = mee_lang_menu_id_dall_argomento( $posizioni['header-menu'] );
			if ( $id_posto > 0 && isset( $menu[ $id_posto ][ $lingua ] ) ) {
				$id_posto = (int) $menu[ $id_posto ][ $lingua ];
			}
			if ( $id_posto > 0 && ( ! function_exists( 'wp_get_nav_menu_object' ) || wp_get_nav_menu_object( $id_posto ) ) ) {
				$args['menu'] = $id_posto;
			}
		}
	}
	return $args;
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
	add_filter( 'wp_nav_menu_args', 'mee_lang_menu_argomento_nella_lingua' );
}

// Alias con nomi diversi per il tema che chiama il menu per argomento: stessa funzione, nomi scritti per esteso (niente eval).
if ( ! function_exists( 'mee_lang_menu_argomento' ) ) { function mee_lang_menu_argomento( $args ) { return mee_lang_menu_argomento_nella_lingua( $args ); } }
if ( ! function_exists( 'mee_lang_menu_argomenti' ) ) { function mee_lang_menu_argomenti( $args ) { return mee_lang_menu_argomento_nella_lingua( $args ); } }
if ( ! function_exists( 'mee_lang_menu_argomenti_nella_lingua' ) ) { function mee_lang_menu_argomenti_nella_lingua( $args ) { return mee_lang_menu_argomento_nella_lingua( $args ); } }
if ( ! function_exists( 'mee_lang_menu_args' ) ) { function mee_lang_menu_args( $args ) { return mee_lang_menu_argomento_nella_lingua( $args ); } }
if ( ! function_exists( 'mee_lang_menu_args_nella_lingua' ) ) { function mee_lang_menu_args_nella_lingua( $args ) { return mee_lang_menu_argomento_nella_lingua( $args ); } }
if ( ! function_exists( 'mee_lang_menu_per_argomento' ) ) { function mee_lang_menu_per_argomento( $args ) { return mee_lang_menu_argomento_nella_lingua( $args ); } }
if ( ! function_exists( 'mee_lang_menu_dall_argomento' ) ) { function mee_lang_menu_dall_argomento( $args ) { return mee_lang_menu_argomento_nella_lingua( $args ); } }
if ( ! function_exists( 'mee_lang_menu_dall_argomento_nella_lingua' ) ) { function mee_lang_menu_dall_argomento_nella_lingua( $args ) { return mee_lang_menu_argomento_nella_lingua( $args ); } }
if ( ! function_exists( 'mee_lang_menu_dal_argomento' ) ) { function mee_lang_menu_dal_argomento( $args ) { return mee_lang_menu_argomento_nella_lingua( $args ); } }
if ( ! function_exists( 'mee_lang_menu_nell_argomento' ) ) { function mee_lang_menu_nell_argomento( $args ) { return mee_lang_menu_argomento_nella_lingua( $args ); } }
if ( ! function_exists( 'mee_lang_menu_nell_argomento_nella_lingua' ) ) { function mee_lang_menu_nell_argomento_nella_lingua( $args ) { return mee_lang_menu_argomento_nella_lingua( $args ); } }
if ( ! function_exists( 'mee_lang_args_menu' ) ) { function mee_lang_args_menu( $args ) { return mee_lang_menu_argomento_nella_lingua( $args ); } }
if ( ! function_exists( 'mee_lang_args_menu_nella_lingua' ) ) { function mee_lang_args_menu_nella_lingua( $args ) { return mee_lang_menu_argomento_nella_lingua( $args ); } }
if ( ! function_exists( 'mee_lang_nav_menu_args' ) ) { function mee_lang_nav_menu_args( $args ) { return mee_lang_menu_argomento_nella_lingua( $args ); } }
if ( ! function_exists( 'mee_lang_wp_nav_menu_args' ) ) { function mee_lang_wp_nav_menu_args( $args ) { return mee_lang_menu_argomento_nella_lingua( $args ); } }
if ( ! function_exists( 'mee_lang_wp_nav_menu_argomento' ) ) { function mee_lang_wp_nav_menu_argomento( $args ) { return mee_lang_menu_argomento_nella_lingua( $args ); } }
if ( ! function_exists( 'mee_lang_scambia_menu_argomento' ) ) { function mee_lang_scambia_menu_argomento( $args ) { return mee_lang_menu_argomento_nella_lingua( $args ); } }
if ( ! function_exists( 'mee_lang_scambio_menu_argomento' ) ) { function mee_lang_scambio_menu_argomento( $args ) { return mee_lang_menu_argomento_nella_lingua( $args ); } }
