<?php
/**
 * Gestisce la traduzione delle voci dei menu di navigazione in base alla lingua corrente.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Un altro plugin per le lingue (WPML, Polylang, TranslatePress) e' attivo?
 *
 * Allora comanda lui sui menu: mee-lang non tocca le voci di navigazione, cosi'
 * due plugin non riscrivono lo stesso menu. Definita qui solo se nessuno l'ha
 * gia' definita (le prove la sostituiscono con una finta).
 *
 * @return bool
 */
if ( ! function_exists( 'mee_lang_altro_plugin_attivo' ) ) {
	function mee_lang_altro_plugin_attivo() {
		return defined( 'ICL_SITEPRESS_VERSION' ) || defined( 'POLYLANG_VERSION' ) || function_exists( 'pll_current_language' ) || class_exists( 'TRP_Translate_Press' );
	}
}

/**
 * [5/11/2026] Nel posto del menu si mette il menu di quella lingua, se l'import ne ha portato uno:
 * in WPML ogni lingua ha il suo menu e le voci possono essere diverse ("Contatti", non "Contact").
 *
 * @param array $posizioni Posizione => term_id del menu.
 * @return array
 */
function mee_lang_menu_posizioni_nella_lingua( $posizioni ) {
	if ( mee_lang_altro_plugin_attivo() ) {
		return $posizioni;
	}
	if ( ! is_array( $posizioni ) || ( function_exists( 'is_admin' ) && is_admin() ) || ! function_exists( 'mee_lang_lingua_corrente' ) ) {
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
	if ( mee_lang_altro_plugin_attivo() ) {
		return $args;
	}
	if ( ! is_array( $args ) || ( function_exists( 'is_admin' ) && is_admin() ) || ! function_exists( 'mee_lang_lingua_corrente' ) ) {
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
	if ( mee_lang_altro_plugin_attivo() ) {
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

/**
 * [16/11/2026] Il menu del blocco Navigazione (temi a blocchi) nella lingua della pagina.
 *
 * Su un tema a blocchi il menu della testata non passa da wp_nav_menu_objects:
 * WordPress legge le voci dal post wp_navigation e le rende come blocchi
 * core/navigation-link e core/navigation-submenu. Gli attributi portano ancora
 * l'id e l'indirizzo della pagina originale, quindi sulla copia en/de uscivano
 * i link italiani. Qui si cambia l'indirizzo (e l'id) nella copia della lingua
 * corrente, con le stesse guardie del menu classico.
 *
 * Non si toglie mai una voce: se la copia non c'e' o non e' pubblicata il
 * blocco torna esattamente com'era.
 *
 * @param array $dati_blocco Blocco analizzato da WordPress (render_block_data).
 * @return array
 */
function mee_lang_menu_blocco_nella_lingua( $dati_blocco ) {
	if ( mee_lang_altro_plugin_attivo() ) {
		return $dati_blocco;
	}
	if ( ! is_array( $dati_blocco ) || ! isset( $dati_blocco['blockName'] ) ) {
		return $dati_blocco;
	}
	$nome = (string) $dati_blocco['blockName'];
	if ( 'core/navigation-link' !== $nome && 'core/navigation-submenu' !== $nome ) {
		return $dati_blocco;
	}
	if ( function_exists( 'is_admin' ) && is_admin() ) {
		return $dati_blocco;
	}
	if ( ! function_exists( 'mee_lang_lingua_corrente' ) || ! function_exists( 'mee_lang_gruppo' ) ) {
		return $dati_blocco;
	}
	$lingua = (string) mee_lang_lingua_corrente();
	if ( '' === $lingua ) {
		return $dati_blocco;
	}
	if ( ! isset( $dati_blocco['attrs'] ) || ! is_array( $dati_blocco['attrs'] ) ) {
		return $dati_blocco;
	}

	$attrs = $dati_blocco['attrs'];
	$kind  = isset( $attrs['kind'] ) ? (string) $attrs['kind'] : '';
	$url   = isset( $attrs['url'] ) ? (string) $attrs['url'] : '';
	$id    = 0;

	if ( 'post-type' === $kind && isset( $attrs['id'] ) && (int) $attrs['id'] > 0 ) {
		$id = (int) $attrs['id'];
	} elseif ( 'custom' === $kind && '' !== $url ) {
		$home    = function_exists( 'home_url' ) ? (string) home_url( '/' ) : '';
		$interno = ( 0 === strpos( $url, '/' ) );
		if ( ! $interno && '' !== $home && 0 === strpos( $url, $home ) ) {
			$interno = true;
		}
		if ( $interno ) {
			if ( '/' === $url || ( '' !== $home && $url === $home ) ) {
				if ( function_exists( 'get_option' ) ) {
					$fronte = (int) get_option( 'page_on_front' );
					if ( $fronte > 0 ) {
						$id = $fronte;
					}
				}
			}
			if ( $id <= 0 && function_exists( 'url_to_postid' ) ) {
				$id = (int) url_to_postid( $url );
			}
		}
	}

	if ( $id <= 0 ) {
		return $dati_blocco;
	}

	$gruppo = mee_lang_gruppo( $id );
	if ( ! is_array( $gruppo ) ) {
		return $dati_blocco;
	}
	$copia = (int) ( $gruppo[ $lingua ] ?? 0 );
	if ( $copia <= 0 || $copia === $id ) {
		return $dati_blocco;
	}

	if ( ! function_exists( 'get_post' ) || ! function_exists( 'get_permalink' ) ) {
		return $dati_blocco;
	}
	$post_copia = get_post( $copia );
	if ( ! is_object( $post_copia ) || ! isset( $post_copia->post_status ) || 'publish' !== $post_copia->post_status ) {
		return $dati_blocco;
	}
	$permalink = get_permalink( $copia );
	if ( ! is_string( $permalink ) || '' === $permalink ) {
		return $dati_blocco;
	}

	$attrs['url'] = $permalink;
	if ( 'post-type' === $kind ) {
		$attrs['id'] = $copia;
	}

	$etichetta         = isset( $attrs['label'] ) ? (string) $attrs['label'] : '';
	$titolo_copia      = isset( $post_copia->post_title ) ? (string) $post_copia->post_title : '';
	$titolo_originale  = '';
	$post_originale    = get_post( $id );
	if ( is_object( $post_originale ) && isset( $post_originale->post_title ) ) {
		$titolo_originale = (string) $post_originale->post_title;
	}
	if ( '' !== $titolo_copia && ( '' === $etichetta || ( '' !== $titolo_originale && $etichetta === $titolo_originale ) ) ) {
		$attrs['label'] = $titolo_copia;
	}

	$dati_blocco['attrs'] = $attrs;
	return $dati_blocco;
}

/**
 * [16/11/2026] WordPress non passa le voci di un core/navigation da render_block_data:
 * il blocco disegna i figli da solo, con un elenco di WP_Block. Qui si traducono
 * quei figli (e, per ricorsione, quelli dei sotto-menu) usando la stessa funzione
 * di prima, poi si aggiornano gli attributi derivati del blocco.
 *
 * @param mixed $inner_blocks Elenco di WP_Block figli del blocco Navigazione.
 * @return mixed
 */
function mee_lang_menu_blocchi_figli_nella_lingua( $inner_blocks ) {
	if ( mee_lang_altro_plugin_attivo() ) {
		return $inner_blocks;
	}
	if ( ! is_iterable( $inner_blocks ) ) {
		return $inner_blocks;
	}
	if ( ( function_exists( 'is_admin' ) && is_admin() )
		|| ! function_exists( 'mee_lang_lingua_corrente' )
		|| '' === (string) mee_lang_lingua_corrente() ) {
		return $inner_blocks;
	}

	foreach ( $inner_blocks as $blocco ) {
		if ( ! is_object( $blocco ) ) {
			continue;
		}
		if ( isset( $blocco->parsed_block ) && is_array( $blocco->parsed_block )
			&& method_exists( $blocco, 'refresh_parsed_block_dependents' ) ) {
			$nuovo = mee_lang_menu_blocco_nella_lingua( $blocco->parsed_block );
			if ( $nuovo !== $blocco->parsed_block ) {
				$blocco->parsed_block = $nuovo;
				$blocco->refresh_parsed_block_dependents();
			}
		}
		if ( isset( $blocco->inner_blocks ) && is_iterable( $blocco->inner_blocks ) ) {
			mee_lang_menu_blocchi_figli_nella_lingua( $blocco->inner_blocks );
		}
	}

	return $inner_blocks;
}

if ( ! defined( 'MEE_LANG_MENU' ) ) {
	define( 'MEE_LANG_MENU', true );
	add_filter( 'theme_mod_nav_menu_locations', 'mee_lang_menu_posizioni_nella_lingua' );
	add_filter( 'wp_nav_menu_objects', 'mee_lang_menu_nella_lingua', 10, 2 );
	add_filter( 'wp_nav_menu_args', 'mee_lang_menu_argomento_nella_lingua' );
	add_filter( 'render_block_data', 'mee_lang_menu_blocco_nella_lingua', 10, 1 );
	add_filter( 'block_core_navigation_render_inner_blocks', 'mee_lang_menu_blocchi_figli_nella_lingua', 10, 1 );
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
