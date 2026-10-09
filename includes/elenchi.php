<?php
/**
 * mee-lang - gli elenchi di pagine del tema restano nella LORO lingua.
 *
 * Il difetto vero (9/10/2026, visto nel WordPress vero): su un sito con due
 * lingue il menu del tema mostrava le pagine di TUTTE le lingue insieme.
 * "Chi siamo", "Chi siamo", "Chi siamo": l'originale piu' le due copie. Non e'
 * un dettaglio estetico: il visitatore tedesco apriva il menu e ci trovava
 * dentro le pagine italiane, e viceversa. Le lingue mescolate.
 *
 * Perche' succede: i temi a blocchi (e wp_page_menu()/wp_list_pages() come
 * ripiego) costruiscono il menu con get_pages(). Noi non eravamo li' dentro,
 * quindi uscivano tutte le pagine pubblicate, copie comprese.
 *
 * Cosa si fa: si passa dal filtro `get_pages` e si tolgono solo le pagine che
 * sono una COPIA in un'altra lingua (meta mee_lang diverso dalla lingua della
 * pagina che si sta guardando). Le pagine senza meta (mai tradotte) restano:
 * se una pagina non e' ancora passata da mee-lang, non e' compito nostro
 * nasconderla.
 *
 * In amministrazione NON si tocca niente: il pannello e gli elenchi di
 * WordPress devono continuare a vedere tutte le pagine, in tutte le lingue.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tiene solo le pagine della lingua che si sta guardando.
 *
 * @param array $pagine Le pagine chieste da get_pages() (oggetti WP_Post o ID).
 * @param array $argomenti Gli argomenti della chiamata (non li usiamo, ma il
 *                         filtro li passa e la firma va tenuta).
 * @return array Le stesse pagine, senza le copie delle altre lingue.
 */
function mee_lang_elenco_solo_lingua( $pagine, $argomenti = array() ) {
	if ( ! is_array( $pagine ) || empty( $pagine ) ) {
		return $pagine;
	}
	if ( function_exists( 'is_admin' ) && is_admin() ) {
		return $pagine;
	}
	if ( ! function_exists( 'mee_lang_lingua_corrente' ) || ! function_exists( 'mee_lang_lingua_del_post' ) ) {
		return $pagine;
	}

	$lingua = (string) mee_lang_lingua_corrente();
	if ( '' === $lingua ) {
		return $pagine;
	}

	$tenute = array();
	foreach ( $pagine as $pagina ) {
		$id = 0;
		if ( is_object( $pagina ) && isset( $pagina->ID ) ) {
			$id = (int) $pagina->ID;
		} elseif ( is_numeric( $pagina ) ) {
			$id = (int) $pagina;
		}
		if ( $id <= 0 ) {
			$tenute[] = $pagina;
			continue;
		}

		$sua = (string) mee_lang_lingua_del_post( $id );
		/* Senza meta non e' una nostra copia: si tiene. */
		if ( '' === $sua || $sua === $lingua ) {
			$tenute[] = $pagina;
		}
	}

	return array_values( $tenute );
}

if ( ! defined( 'MEE_LANG_ELENCHI' ) ) {
	define( 'MEE_LANG_ELENCHI', true );
	/* Due argomenti: get_pages() passa anche gli argomenti della chiamata. */
	add_filter( 'get_pages', 'mee_lang_elenco_solo_lingua', 10, 2 );
}
