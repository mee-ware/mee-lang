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
		if ( metadata_exists( 'term', (int) $term_id, 'mee_lang_descrizione_' . $lingua ) ) {
			return (string) get_term_meta( (int) $term_id, 'mee_lang_descrizione_' . $lingua, true );
		}
		global $wpdb;
		if ( ! is_object( $wpdb ) || ! isset( $wpdb->termmeta, $wpdb->term_taxonomy ) ) {
			return '';
		}
		static $gia = array(); // la stessa categoria si rilegge molte volte per pagina
		$chiave = (int) $term_id . ':' . $lingua;
		if ( isset( $gia[ $chiave ] ) ) {
			return $gia[ $chiave ];
		}
		return $gia[ $chiave ] = (string) $wpdb->get_var( $wpdb->prepare( "SELECT x.description FROM {$wpdb->termmeta} f INNER JOIN {$wpdb->termmeta} l ON l.term_id = f.term_id AND l.meta_key = 'mee_lang' AND l.meta_value = %s INNER JOIN {$wpdb->term_taxonomy} x ON x.term_id = f.term_id WHERE f.meta_key = 'mee_lang_fuso' AND f.meta_value = %s LIMIT 1", (string) $lingua, (string) (int) $term_id ) );
	}
}

if ( ! function_exists( 'mee_lang_descrizione_nel_termine' ) ) {
	function mee_lang_descrizione_nel_termine( $termine, $tassonomia ) {
		if ( ! is_object( $termine ) || empty( $termine->term_id ) || ( function_exists( 'is_admin' ) && is_admin() ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST && 'GET' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET' ) ) ) {
			return $termine; // [20/11/2026] un salvataggio via REST non deve riscrivere la descrizione del sito con quella tradotta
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
	/* [20/11/2026] Senza Yoast WordPress non esegue gli shortcode della descrizione (Breed: [pt_view] restava testo). Con Yoast attivo non cambia niente. */
	add_action( 'init', function () {
		if ( ! defined( 'WPSEO_VERSION' ) && ! defined( 'RANK_MATH_VERSION' ) && ! has_filter( 'term_description', 'do_shortcode' ) ) {
			add_filter( 'term_description', 'do_shortcode', 11 );
		}
	} );
	/* [20/11/2026] noweapon (Newspaper): il tema legge la descrizione dalla categoria della pagina, caricata prima che si sappia la lingua. */
	add_action( 'template_redirect', function () {
		$q = isset( $GLOBALS['wp_query'] ) ? $GLOBALS['wp_query'] : null;
		if ( is_object( $q ) && isset( $q->queried_object->term_id, $q->queried_object->taxonomy ) ) {
			$q->queried_object = mee_lang_descrizione_nel_termine( $q->queried_object, $q->queried_object->taxonomy );
		}
	}, 1 );
}

if ( ! function_exists( 'mee_lang_descrizione_campi' ) ) {
	/* La descrizione della lingua del sito letta dal database, senza i filtri di lingua. */
	function mee_lang_descrizione_base( $term_id, $tassonomia ) {
		global $wpdb;
		return (string) $wpdb->get_var( $wpdb->prepare( "SELECT description FROM {$wpdb->term_taxonomy} WHERE term_id = %d AND taxonomy = %s", (int) $term_id, (string) $tassonomia ) );
	}
	function mee_lang_descrizione_campi( $termine ) {
		if ( ! is_object( $termine ) || mee_lang_tassonomia_traducibile( (string) $termine->taxonomy ) ) {
			return;
		}
		wp_nonce_field( 'mee_lang_descrizione', 'mee_lang_descrizione_nonce' );
		/* Le due lingue della coppia, una per una: l'originale e l'unica traduzione. */
		$sito_descr        = mee_lang_lingua_del_sito();
		$traduzione_descr  = function_exists( 'mee_lang_lingua_traduzione' ) ? (string) mee_lang_lingua_traduzione() : '';
		$lingue_descr      = array( $sito_descr );
		if ( '' !== $traduzione_descr && $traduzione_descr !== $sito_descr ) {
			$lingue_descr[] = $traduzione_descr;
		}
		foreach ( $lingue_descr as $lingua ) {
			$pannello = function_exists( 'mee_lang_descrizione_lingua_pannello' ) ? mee_lang_descrizione_lingua_pannello() : '';
			if ( $lingua === $pannello || ( $lingua === mee_lang_lingua_del_sito() && '' === $pannello ) ) {
				continue;
			}
			$id = 'mee-lang-descrizione-' . $lingua;
			/* translators: %s: language name */
			$etichetta = sprintf( __( 'Description (%s)', 'mee-lang' ), mee_lang_nome_nativo( $lingua ) );
			echo '<tr class="form-field"><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $etichetta ) . '</label></th><td><textarea name="mee_lang_descrizione[' . esc_attr( $lingua ) . ']" id="' . esc_attr( $id ) . '" rows="5" class="large-text">' . esc_textarea( $lingua === mee_lang_lingua_del_sito() ? mee_lang_descrizione_base( (int) $termine->term_id, (string) $termine->taxonomy ) : mee_lang_descrizione_in_lingua( (int) $termine->term_id, $lingua ) ) . '</textarea></td></tr>';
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
		$traduzione = function_exists( 'mee_lang_lingua_traduzione' ) ? (string) mee_lang_lingua_traduzione() : '';
		foreach ( $valori as $lingua => $testo ) {
			$lingua = sanitize_key( $lingua );
			if ( '' !== $lingua && $lingua === $traduzione ) {
				update_term_meta( (int) $term_id, 'mee_lang_descrizione_' . $lingua, (string) $testo );
			}
		}
	}
	add_action( 'edited_category', 'mee_lang_descrizione_salva' );
	add_action( 'edited_post_tag', 'mee_lang_descrizione_salva' );
}

if ( ! function_exists( 'mee_lang_descrizione_lingua_pannello' ) ) {
	/* [20/11/2026] Breed: con la tendina della barra nera su Italiano, il campo Description e l'elenco mostrano e salvano la descrizione italiana. */
	function mee_lang_descrizione_lingua_pannello() {
		if ( ! function_exists( 'is_admin' ) || ! is_admin() || ! function_exists( 'mee_lang_admin_lingua_pannello' ) ) {
			return '';
		}
		$lingua = (string) mee_lang_admin_lingua_pannello();
		return ( '' === $lingua || $lingua === mee_lang_lingua_del_sito() ) ? '' : $lingua;
	}
	function mee_lang_descrizione_del_pannello( $termine, $tassonomia ) {
		$lingua = mee_lang_descrizione_lingua_pannello();
		/* [20/11/2026] solo per mostrare la pagina; in Modifica rapida, REST o salvataggi la descrizione in lingua finiva su quella del sito. */
		$solo_lettura = ! wp_doing_ajax() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) && 'GET' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET' );
		if ( '' === $lingua || ! $solo_lettura || ! is_object( $termine ) || empty( $termine->term_id ) || mee_lang_tassonomia_traducibile( (string) $tassonomia ) ) {
			return $termine;
		}
		$termine->description = mee_lang_descrizione_in_lingua( (int) $termine->term_id, $lingua );
		return $termine;
	}
	add_filter( 'get_term', 'mee_lang_descrizione_del_pannello', 11, 2 );
	add_filter( 'get_terms', function ( $termini ) {
		foreach ( (array) $termini as $i => $termine ) {
			if ( is_object( $termine ) && isset( $termine->taxonomy ) ) {
				$termini[ $i ] = mee_lang_descrizione_del_pannello( $termine, $termine->taxonomy );
			}
		}
		return $termini;
	}, 11 );
}

if ( ! function_exists( 'mee_lang_descrizione_salva_dal_pannello' ) ) {
	/* [20/11/2026] Con la barra nera su una lingua tradotta, il campo Description salva quella lingua e la descrizione del sito resta com'era.
	   Nonce e permesso li controlla gia' edit-tags.php (check_admin_referer update-tag_ID) prima di wp_update_term(). */
	function mee_lang_descrizione_salva_dal_pannello( $valore, $tassonomia = '' ) {
		$lingua = function_exists( 'mee_lang_descrizione_lingua_pannello' ) ? mee_lang_descrizione_lingua_pannello() : '';
		$id     = isset( $_POST['tag_ID'] ) ? absint( $_POST['tag_ID'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verificato da edit-tags.php
		$azione = isset( $_POST['action'] ) ? sanitize_key( wp_unslash( $_POST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verificato da edit-tags.php
		$del_modulo = isset( $_POST['taxonomy'] ) ? sanitize_key( wp_unslash( $_POST['taxonomy'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verificato da edit-tags.php
		static $fatto = false; // un altro wp_update_term nella stessa richiesta non deve scrivere sul termine del modulo
		$inviato = isset( $_POST['description'] ) ? (string) wp_unslash( $_POST['description'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- solo confronto, verificato da edit-tags.php
		$tax_obj = get_taxonomy( (string) $tassonomia ); // [20/11/2026] per i tag il permesso e' manage_post_tags, non manage_categories
		if ( '' === $lingua || $id <= 0 || 'editedtag' !== $azione || $fatto || $inviato !== wp_unslash( (string) $valore ) || (string) $tassonomia !== $del_modulo || mee_lang_tassonomia_traducibile( (string) $tassonomia ) || ! $tax_obj || ! current_user_can( $tax_obj->cap->manage_terms ) ) {
			return $valore;
		}
		update_term_meta( $id, 'mee_lang_descrizione_' . $lingua, wp_kses_post( (string) $valore ) );
		$fatto = true;
		$sito = mee_lang_lingua_del_sito();
		if ( isset( $_POST['mee_lang_descrizione'][ $sito ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verificato da edit-tags.php
			return wp_kses_post( wp_unslash( (string) $_POST['mee_lang_descrizione'][ $sito ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- verificato da edit-tags.php, kses qui
		}
		global $wpdb;
		return (string) $wpdb->get_var( $wpdb->prepare( "SELECT description FROM {$wpdb->term_taxonomy} WHERE term_id = %d AND taxonomy = %s", $id, (string) $tassonomia ) );
	}
	add_filter( 'pre_term_description', 'mee_lang_descrizione_salva_dal_pannello', 10, 2 );
}

if ( ! function_exists( 'mee_lang_descrizione_avviso' ) ) {
	/* [20/11/2026] Dire sempre in che lingua si scrive e far vedere subito le altre lingue. */
	function mee_lang_descrizione_avviso( $termine ) {
		if ( ! is_object( $termine ) || mee_lang_tassonomia_traducibile( (string) $termine->taxonomy ) ) {
			return;
		}
		$lingua = mee_lang_descrizione_lingua_pannello();
		$nome   = mee_lang_nome_nativo( '' !== $lingua ? $lingua : mee_lang_lingua_del_sito() );
		/* translators: %s: language name */
		echo '<div class="notice notice-info inline"><p><strong>' . esc_html( sprintf( __( 'Description field: %s.', 'mee-lang' ), $nome ) ) . '</strong> ' . esc_html__( 'The fields of the other languages are right below it. To edit only one language, pick it in the top bar.', 'mee-lang' ) . '</p></div>';
	}
	add_action( 'category_term_edit_form_top', 'mee_lang_descrizione_avviso' );
	add_action( 'post_tag_term_edit_form_top', 'mee_lang_descrizione_avviso' );
	/* [23/11/2026] Revisione wordpress.org: la regola vale solo sotto la nostra classe, messa sul body della schermata
	   di modifica di categorie e tag (dove ci sono i campi per lingua), e viaggia su un foglio nostro. */
	add_filter( 'admin_body_class', function ( $classi ) {
		$schermo = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( is_object( $schermo ) && 'term' === $schermo->base && ! mee_lang_tassonomia_traducibile( (string) $schermo->taxonomy ) ) {
			$classi .= ' mee-lang-descrizione-lingue';
		}
		return $classi;
	} );
	add_action( 'admin_enqueue_scripts', function ( $pagina ) {
		if ( 'term.php' === $pagina ) {
			wp_register_style( 'mee-lang-descrizione', false, array(), mee_lang_versione() );
			wp_enqueue_style( 'mee-lang-descrizione' );
			wp_add_inline_style( 'mee-lang-descrizione', '.mee-lang-descrizione-lingue #description_ifr, .mee-lang-descrizione-lingue textarea#description { height: 140px !important; min-height: 0 !important; }' );
		}
	} );
}
