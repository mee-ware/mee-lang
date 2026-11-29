<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


/* [13/11/2026] Lingua mancante (trattino rosso, "To translate" senza copia): si crea la copia e si
   finisce nell'EDITOR NORMALE della copia, mai in una pagina a parte. Stessa funzione di creazione
   del pannello (mee_lang_crea_traduzione). */
if ( ! function_exists( 'mee_lang_crea_e_apri_url' ) ) {
	function mee_lang_crea_e_apri_url( $base_id, $lingua ) {
		return wp_nonce_url( add_query_arg( array( 'action' => 'mee_lang_crea_e_apri', 'base' => (int) $base_id, 'lingua' => sanitize_key( (string) $lingua ) ), admin_url( 'admin-post.php' ) ), 'mee_lang_crea_e_apri' );
	}
}
if ( ! function_exists( 'mee_lang_crea_e_apri' ) ) {
	function mee_lang_crea_e_apri() {
		check_admin_referer( 'mee_lang_crea_e_apri' );
		$base   = isset( $_GET['base'] ) ? absint( $_GET['base'] ) : 0;
		$lingua = isset( $_GET['lingua'] ) ? sanitize_key( wp_unslash( $_GET['lingua'] ) ) : '';
		if ( $base <= 0 || '' === $lingua || ! current_user_can( 'edit_post', $base ) ) {
			wp_die( esc_html__( 'You do not have permission to make this change.', 'mee-lang' ), 403 );
		}
		$copia = (int) mee_lang_id_copia( $base, $lingua );
		if ( $copia <= 0 ) {
			$copia = (int) mee_lang_crea_traduzione( $base, $lingua );
		}
		$url = $copia > 0 ? get_edit_post_link( $copia, 'raw' ) : get_edit_post_link( $base, 'raw' );
		wp_safe_redirect( (string) $url );
		exit;
	}
}
add_action( 'admin_post_mee_lang_crea_e_apri', 'mee_lang_crea_e_apri' );
