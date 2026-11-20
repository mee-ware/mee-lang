<?php
/**
 * mee-lang - la descrizione di una categoria unica, una per lingua.
 *
 * [20/11/2026] Categorie e tag sono gli stessi in ogni lingua, ma su Breed la descrizione porta lo
 * shortcode di Content Views della lingua. La descrizione si legge dal meta mee_lang_descrizione_<lingua>,
 * e se manca dalla vecchia copia fusa di quella lingua.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'mee_lang_descrizione_in_lingua' ) ) {
	function mee_lang_descrizione_in_lingua( $term_id, $lingua ) {
		$propria = (string) get_term_meta( (int) $term_id, 'mee_lang_descrizione_' . $lingua, true );
		if ( '' !== $propria ) {
			return $propria;
		}
		global $wpdb;
		if ( ! is_object( $wpdb ) || ! isset( $wpdb->termmeta, $wpdb->term_taxonomy ) ) {
			return '';
		}
		return (string) $wpdb->get_var( $wpdb->prepare( "SELECT x.description FROM {$wpdb->termmeta} f INNER JOIN {$wpdb->termmeta} l ON l.term_id = f.term_id AND l.meta_key = 'mee_lang' AND l.meta_value = %s INNER JOIN {$wpdb->term_taxonomy} x ON x.term_id = f.term_id WHERE f.meta_key = 'mee_lang_fuso' AND f.meta_value = %s LIMIT 1", (string) $lingua, (string) (int) $term_id ) );
	}
}

if ( ! function_exists( 'mee_lang_descrizione_nel_termine' ) ) {
	function mee_lang_descrizione_nel_termine( $termine, $tassonomia ) {
		if ( ! is_object( $termine ) || empty( $termine->term_id ) || ( function_exists( 'is_admin' ) && is_admin() ) ) {
			return $termine;
		}
		if ( ! function_exists( 'mee_lang_tassonomia_traducibile' ) || mee_lang_tassonomia_traducibile( (string) $tassonomia ) || ! function_exists( 'mee_lang_lingua_corrente' ) ) {
			return $termine;
		}
		static $dentro = false; // capire la lingua corrente rilegge il termine: senza fermo il filtro gira all'infinito
		if ( $dentro ) {
			return $termine;
		}
		$dentro = true;
		$lingua = (string) mee_lang_lingua_corrente();
		$dentro = false;
		if ( '' === $lingua || $lingua === mee_lang_lingua_del_sito() ) {
			return $termine;
		}
		$descrizione = mee_lang_descrizione_in_lingua( (int) $termine->term_id, $lingua );
		if ( '' !== $descrizione ) {
			$termine->description = $descrizione;
		}
		return $termine;
	}
	add_filter( 'get_term', 'mee_lang_descrizione_nel_termine', 10, 2 );
}

if ( ! function_exists( 'mee_lang_descrizione_campi' ) ) {
	function mee_lang_descrizione_campi( $termine ) {
		if ( ! is_object( $termine ) || mee_lang_tassonomia_traducibile( (string) $termine->taxonomy ) ) {
			return;
		}
		wp_nonce_field( 'mee_lang_descrizione', 'mee_lang_descrizione_nonce' );
		foreach ( (array) mee_lang_lingue_attive() as $lingua ) {
			if ( $lingua === mee_lang_lingua_del_sito() ) {
				continue;
			}
			$id = 'mee-lang-descrizione-' . $lingua;
			/* translators: %s: language name */
			$etichetta = sprintf( __( 'Description (%s)', 'mee-lang' ), mee_lang_nome_nativo( $lingua ) );
			echo '<tr class=\"form-field\"><th scope=\"row\"><label for=\"' . esc_attr( $id ) . '\">' . esc_html( $etichetta ) . '</label></th><td><textarea name=\"mee_lang_descrizione[' . esc_attr( $lingua ) . ']\" id=\"' . esc_attr( $id ) . '\" rows=\"5\" class=\"large-text\">' . esc_textarea( mee_lang_descrizione_in_lingua( (int) $termine->term_id, $lingua ) ) . '</textarea></td></tr>';
		}
	}
	add_action( 'category_edit_form_fields', 'mee_lang_descrizione_campi' );
	add_action( 'post_tag_edit_form_fields', 'mee_lang_descrizione_campi' );
}

if ( ! function_exists( 'mee_lang_descrizione_salva' ) ) {
	function mee_lang_descrizione_salva( $term_id ) {
		if ( ! isset( $_POST['mee_lang_descrizione_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mee_lang_descrizione_nonce'] ) ), 'mee_lang_descrizione' ) || ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		$valori = isset( $_POST['mee_lang_descrizione'] ) ? array_map( 'wp_kses_post', (array) wp_unslash( $_POST['mee_lang_descrizione'] ) ) : array();
		$attive = (array) mee_lang_lingue_attive();
		foreach ( $valori as $lingua => $testo ) {
			$lingua = sanitize_key( $lingua );
			if ( in_array( $lingua, $attive, true ) ) {
				update_term_meta( (int) $term_id, 'mee_lang_descrizione_' . $lingua, (string) $testo );
			}
		}
	}
	add_action( 'edited_category', 'mee_lang_descrizione_salva' );
	add_action( 'edited_post_tag', 'mee_lang_descrizione_salva' );
}
