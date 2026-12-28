<?php
/** Flussi rapidi di lingua e traduzione nell'editor WordPress. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function mee_lang_admin_usabilita_tipi() {
	return function_exists( 'mee_lang_admin_tipi_colonna' ) ? (array) mee_lang_admin_tipi_colonna() : array( 'page', 'post' );
}

function mee_lang_admin_usabilita_registra_box() {
	foreach ( mee_lang_admin_usabilita_tipi() as $tipo ) {
		/* [28/10/2026] Solo nell'editor classico: in quello a blocchi c'e' gia' il pannello
		   React «Lingua e traduzioni», e la prova d'uso del 28/10 vedeva due pannelli uguali. */
		add_meta_box( 'mee-lang-traduzioni-rapide', __( 'Language and translations', 'mee-lang' ), 'mee_lang_admin_usabilita_box', $tipo, 'side', 'high', array( '__back_compat_meta_box' => true ) );
	}
}
add_action( 'add_meta_boxes', 'mee_lang_admin_usabilita_registra_box' );

function mee_lang_admin_usabilita_rest_meta() {
	foreach ( mee_lang_admin_usabilita_tipi() as $tipo ) {
		register_post_meta( $tipo, 'mee_lang_editor_lingua', array( 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'sanitize_callback' => 'sanitize_key', 'auth_callback' => function ( $allowed, $meta_key, $post_id ) { return current_user_can( 'edit_post', $post_id ); } ) );
		register_post_meta( $tipo, 'mee_lang_editor_base', array( 'type' => 'integer', 'single' => true, 'show_in_rest' => true, 'sanitize_callback' => 'absint', 'auth_callback' => function ( $allowed, $meta_key, $post_id ) { return current_user_can( 'edit_post', $post_id ); } ) );
		add_action( 'rest_after_insert_' . $tipo, 'mee_lang_admin_usabilita_salva_rest', 10, 3 );
	}
}
add_action( 'init', 'mee_lang_admin_usabilita_rest_meta' );

function mee_lang_admin_usabilita_enqueue( $hook ) {
	if ( ! in_array( $hook, array( 'post-new.php', 'post.php' ), true ) || ! function_exists( 'mee_lang_url_asset' ) ) { return; }
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! is_object( $screen ) || ! in_array( $screen->post_type, mee_lang_admin_usabilita_tipi(), true ) ) { return; }
	$lingue = array();
	/* Le due lingue della coppia, una per una: l'originale e l'unica traduzione. */
	if ( function_exists( 'mee_lang_lingua_del_sito' ) ) {
		$coppia_usabilita = array( (string) mee_lang_lingua_del_sito() );
		if ( function_exists( 'mee_lang_lingua_traduzione' ) ) {
			$trad_usabilita = (string) mee_lang_lingua_traduzione();
			if ( '' !== $trad_usabilita && $trad_usabilita !== $coppia_usabilita[0] ) {
				$coppia_usabilita[] = $trad_usabilita;
			}
		}
		foreach ( $coppia_usabilita as $codice ) {
			$lingue[] = array( 'value' => (string) $codice, 'label' => function_exists( 'mee_lang_nome_nativo' ) ? mee_lang_nome_nativo( $codice ) : strtoupper( (string) $codice ) );
		}
	}
	$fonti = array();
	foreach ( get_posts( array( 'post_type' => $screen->post_type, 'post_status' => array( 'publish', 'draft', 'private' ), 'numberposts' => 100, 'orderby' => 'title', 'order' => 'ASC' ) ) as $fonte ) {
		$codice = function_exists( 'mee_lang_lingua_del_post' ) ? mee_lang_lingua_del_post( $fonte->ID ) : '';
		$sito = function_exists( 'mee_lang_lingua_del_sito' ) ? mee_lang_lingua_del_sito() : '';
		if ( '' !== $codice && $codice !== $sito ) { continue; }
		$fonti[] = array( 'value' => (int) $fonte->ID, 'label' => get_the_title( $fonte->ID ) );
	}
	$js_path = defined( 'MEE_LANG_PLUGIN_DIR' ) ? MEE_LANG_PLUGIN_DIR . '/assets/js/editor-lingua.js' : '';
	$versione = '' !== $js_path && is_readable( $js_path ) ? (string) filemtime( $js_path ) : ( function_exists( 'mee_lang_versione' ) ? mee_lang_versione() : '1' );
	wp_enqueue_script( 'mee-lang-editor-lingua', mee_lang_url_asset( 'assets/js/editor-lingua.js' ), array( 'wp-plugins', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data', 'wp-dom-ready' ), $versione, true );
	$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo lettura dello stato corrente
	$lingua_sito = function_exists( 'mee_lang_lingua_del_sito' ) ? mee_lang_lingua_del_sito() : '';
	$lingua_corrente = $post_id && function_exists( 'mee_lang_lingua_del_post' ) ? mee_lang_lingua_del_post( $post_id ) : '';
	if ( '' === $lingua_corrente ) { $lingua_corrente = $lingua_sito; }
	$gruppo_corrente = $post_id && function_exists( 'mee_lang_gruppo' ) ? (array) mee_lang_gruppo( $post_id ) : array();
	$collegata = $post_id && ( (int) get_post_meta( $post_id, 'mee_lang_base', true ) > 0 || ( ! empty( $gruppo_corrente[ $lingua_sito ] ) && (int) $gruppo_corrente[ $lingua_sito ] !== $post_id ) );
	$nuovo = 'post-new.php' === $hook;
	$modificabile = $nuovo || ( $post_id && ! $collegata && $lingua_corrente !== $lingua_sito );
	wp_localize_script( 'mee-lang-editor-lingua', 'meeLangUsabilita', array( 'nuovo' => $nuovo, 'mostra' => $nuovo || ( $modificabile && $lingua_corrente !== $lingua_sito ), 'modificabile' => $modificabile, 'linguaCorrente' => $lingua_corrente, 'lingue' => $lingue, 'fonti' => $fonti, 'linguaSito' => $lingua_sito, 'avanti' => mee_lang_bozze_voce_editor(), 'testi' => array( 'nessuno' => __( 'No link', 'mee-lang' ), 'pannello' => __( 'Language and translations', 'mee-lang' ), 'lingua' => __( 'Language of this page', 'mee-lang' ), 'collega' => __( 'Link to the original page', 'mee-lang' ), 'spiega' => __( 'The language is saved with the page. Link it to an original and mee-lang keeps the translations in sync.', 'mee-lang' ) ) ) );
}
add_action( 'admin_enqueue_scripts', 'mee_lang_admin_usabilita_enqueue' );

function mee_lang_admin_usabilita_box( $post ) {
	/* Le due lingue della coppia, per l'elenco nella editor box. */
	$lingue = array();
	if ( function_exists( 'mee_lang_lingua_del_sito' ) ) {
		$lingue[] = (string) mee_lang_lingua_del_sito();
		if ( function_exists( 'mee_lang_lingua_traduzione' ) ) {
			$trad_box = (string) mee_lang_lingua_traduzione();
			if ( '' !== $trad_box && $trad_box !== $lingue[0] ) {
				$lingue[] = $trad_box;
			}
		}
	}
	$sito = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
	$schermata = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	global $pagenow;
	$bozza_vuota = isset( $post->post_title, $post->post_content ) && '' === trim( (string) $post->post_title ) && '' === trim( (string) $post->post_content ) && in_array( (string) $post->post_status, array( 'draft', 'auto-draft' ), true ) && ( ! function_exists( 'mee_lang_lingua_del_post' ) || '' === mee_lang_lingua_del_post( $post->ID ) );
	$nuovo = empty( $post->ID ) || 'auto-draft' === $post->post_status || 'auto-draft' === ( $post->post_name ?? '' ) || $bozza_vuota || ( is_object( $schermata ) && 'add' === $schermata->action ) || ( isset( $pagenow ) && 'post-new.php' === $pagenow );
	$lingua_post = $nuovo ? $sito : ( function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( $post->ID ) : '' );
	if ( '' === $lingua_post ) {
		$lingua_post = $sito;
	}
	wp_nonce_field( 'mee_lang_admin_usabilita', 'mee_lang_admin_usabilita_nonce' );

	if ( $nuovo ) {
		echo '<p><label for="mee-lang-nuova-lingua"><strong>' . esc_html__( 'Language of this page', 'mee-lang' ) . '</strong></label></p>';
		echo '<select id="mee-lang-nuova-lingua" name="mee_lang_nuova_lingua" class="widefat">';
		foreach ( $lingue as $codice ) {
			$codice = sanitize_key( (string) $codice );
			if ( '' === $codice ) { continue; }
			$nome = function_exists( 'mee_lang_nome_nativo' ) ? mee_lang_nome_nativo( $codice ) : strtoupper( $codice );
			echo '<option value="' . esc_attr( $codice ) . '" ' . selected( $lingua_post, $codice, false ) . '>' . esc_html( $nome ) . '</option>';
		}
		echo '</select>';
		echo '<p><label for="mee-lang-nuova-base"><strong>' . esc_html__( 'Link to the original page (optional)', 'mee-lang' ) . '</strong></label></p>';
		mee_lang_admin_usabilita_scelta_base( $post, 0 );
		return;
	}

	$gruppo = function_exists( 'mee_lang_gruppo' ) ? (array) mee_lang_gruppo( $post->ID ) : array();
	$base_id = function_exists( 'mee_lang_base_id' ) ? (int) mee_lang_base_id( $post->ID ) : (int) $post->ID;
	if ( '' !== $sito && ! empty( $gruppo[ $sito ] ) ) { $base_id = (int) $gruppo[ $sito ]; }
	if ( $base_id <= 0 ) { $base_id = (int) $post->ID; }
	$gruppo = function_exists( 'mee_lang_gruppo' ) ? (array) mee_lang_gruppo( $base_id ) : $gruppo;
	$stati = function_exists( 'mee_lang_stato_gruppo' ) ? (array) mee_lang_stato_gruppo( $base_id ) : array();
	$base_meta = (int) get_post_meta( $post->ID, 'mee_lang_base', true );
	$collegata = ( $base_meta > 0 && $base_meta !== (int) $post->ID ) || ( '' !== $sito && ! empty( $gruppo[ $sito ] ) && (int) $gruppo[ $sito ] !== (int) $post->ID );
	if ( $lingua_post !== $sito && ! $collegata ) {
		echo '<input type="hidden" name="mee_lang_nuova_lingua" value="' . esc_attr( $lingua_post ) . '">';
		echo '<p class="notice notice-warning inline"><strong>' . esc_html__( 'This page is not linked to an original page.', 'mee-lang' ) . '</strong></p>';
		echo '<p><label for="mee-lang-collega-base"><strong>' . esc_html__( 'Link to the original page', 'mee-lang' ) . '</strong></label></p>';
		mee_lang_admin_usabilita_scelta_base( $post, 0, 'mee-lang-collega-base' );
	}
	/* translators: %s: nome della lingua della pagina. */
	echo '<p>' . esc_html( sprintf( __( 'Language of this page: %s', 'mee-lang' ), function_exists( 'mee_lang_nome_nativo' ) ? mee_lang_nome_nativo( $lingua_post ) : strtoupper( $lingua_post ) ) ) . '</p><ul class="mee-lang-editor-traduzioni">';
	foreach ( $lingue as $codice ) {
		$codice = sanitize_key( (string) $codice );
		if ( '' === $codice ) { continue; }
		$nome = function_exists( 'mee_lang_nome_nativo' ) ? mee_lang_nome_nativo( $codice ) : strtoupper( $codice );
		$info = isset( $stati[ $codice ] ) && is_array( $stati[ $codice ] ) ? $stati[ $codice ] : array();
		$id = isset( $info['id'] ) ? (int) $info['id'] : ( isset( $gruppo[ $codice ] ) ? (int) $gruppo[ $codice ] : 0 );
		$stato = isset( $info['stato'] ) ? (string) $info['stato'] : '';
		$esiste = $id > 0 && get_post( $id ) && 'trash' !== get_post_status( $id );
		$label = ( $codice === $sito && $esiste ) || ( 'base' === $stato && $esiste ) ? __( 'Site language', 'mee-lang' ) : ( 'da_aggiornare' === $stato && $esiste ? __( 'Needs update', 'mee-lang' ) : ( $esiste ? __( 'Up to date', 'mee-lang' ) : __( 'To translate', 'mee-lang' ) ) );
			echo '<li><strong>' . esc_html( $nome ) . '</strong>: ';
			if ( $esiste ) {
				$link = get_edit_post_link( $id, 'raw' );
				if ( $link ) { echo '<a href="' . esc_url( $link ) . '">' . esc_html( $label ) . '</a>'; }
				else { echo esc_html( $label ); }
				if ( $id > 0 && $id !== (int) $post->ID && ( '' === $sito || $codice !== $sito ) ) {
					$u = admin_url( 'admin-post.php?action=mee_lang_collega&operazione=scollega&mee_lang_scollega=' . (int) $id );
					if ( function_exists( 'wp_nonce_url' ) ) {
						$u = wp_nonce_url( $u, 'mee_lang_collega' );
					}
					echo ' <a href="' . esc_url( $u ) . '">' . esc_html__( 'Unlink', 'mee-lang' ) . '</a>';
				}
			} else {
				if ( function_exists( 'mee_lang_crea_e_apri_url' ) ) {
					$link = mee_lang_crea_e_apri_url( $base_id, $codice );
					if ( $link ) { echo '<a href="' . esc_url( $link ) . '" onclick="return confirm(\'' . esc_js( __( 'Create the draft copy in this language? If you press Cancel nothing is created.', 'mee-lang' ) ) . '\');">' . esc_html( $label ) . '</a> '; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- onclick escapato con esc_js
				} else {
					echo esc_html( $label ) . ' ';
				}

				$candidati = array();
				if ( function_exists( 'get_posts' ) ) {
					$tutti = get_posts( array( 'post_type' => $post->post_type, 'post_status' => 'any', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
					if ( is_array( $tutti ) ) {
						foreach ( $tutti as $fonte ) {
							$fid = is_object( $fonte ) ? (int) $fonte->ID : (int) $fonte;
							if ( $fid <= 0 || $fid === (int) $post->ID ) { continue; }
							if ( function_exists( 'get_post_status' ) && 'trash' === (string) get_post_status( $fid ) ) { continue; }
							if ( function_exists( 'mee_lang_gruppo' ) && count( (array) mee_lang_gruppo( $fid ) ) > 1 ) { continue; }
							$candidati[] = $fid;
						}
					}
				}

				if ( ! empty( $candidati ) ) {
					echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin:4px 0 0 0;">';
					echo '<input type="hidden" name="action" value="mee_lang_collega" />';
					if ( function_exists( 'wp_nonce_field' ) ) {
						wp_nonce_field( 'mee_lang_collega' );
					}
					echo '<input type="hidden" name="mee_lang_collega_base" value="' . esc_attr( (string) $base_id ) . '" />';
					echo '<input type="hidden" name="mee_lang_collega_lingua" value="' . esc_attr( $codice ) . '" />';
					echo '<label style="font-size:12px;margin-right:4px;">' . esc_html__( 'Link an existing page', 'mee-lang' ) . '</label>';
					echo '<select name="mee_lang_collega_post" style="max-width:180px;">';
					echo '<option value="0">—</option>';
					foreach ( $candidati as $fid ) {
						$titolo = function_exists( 'get_the_title' ) ? get_the_title( $fid ) : '';
						if ( '' === (string) $titolo && function_exists( 'get_post' ) ) {
							$p = get_post( $fid );
							$titolo = is_object( $p ) ? (string) $p->post_title : (string) $fid;
						}
						echo '<option value="' . esc_attr( (string) $fid ) . '">' . esc_html( $titolo ) . '</option>';
					}
					echo '</select> ';
					echo '<button type="submit" class="button">' . esc_html__( 'Link', 'mee-lang' ) . '</button>';
					echo '</form>';
				}
			}
			echo '</li>';
	}
	echo '</ul>';
}

function mee_lang_admin_usabilita_scelta_base( $post, $selezionata = 0, $id = 'mee-lang-nuova-base' ) {
	$sito = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
	// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- short admin-only list
	$fonti = get_posts( array( 'post_type' => $post->post_type, 'post_status' => array( 'publish', 'draft', 'private' ), 'numberposts' => 100, 'orderby' => 'title', 'order' => 'ASC', 'exclude' => array( (int) $post->ID ) ) );
	echo '<select id="' . esc_attr( $id ) . '" name="mee_lang_nuova_base" class="widefat"><option value="0">' . esc_html__( 'No link', 'mee-lang' ) . '</option>';
	foreach ( $fonti as $fonte ) {
		$fonte_id = (int) $fonte->ID;
		$fonte_lingua = function_exists( 'mee_lang_lingua_del_post' ) ? mee_lang_lingua_del_post( $fonte_id ) : '';
		if ( '' !== $fonte_lingua && $fonte_lingua !== $sito ) { continue; }
		echo '<option value="' . esc_attr( (string) $fonte_id ) . '" ' . selected( (int) $selezionata, $fonte_id, false ) . '>' . esc_html( get_the_title( $fonte_id ) . ' (' . strtoupper( $sito ) . ')' ) . '</option>';
	}
	echo '</select>';
}

function mee_lang_admin_usabilita_salva( $post_id ) {
	if ( ! isset( $_POST['mee_lang_admin_usabilita_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mee_lang_admin_usabilita_nonce'] ) ), 'mee_lang_admin_usabilita' ) ) { return; }
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) { return; }
	if ( ! isset( $_POST['mee_lang_nuova_lingua'] ) ) { return; }
	$lingua = sanitize_key( wp_unslash( $_POST['mee_lang_nuova_lingua'] ) );
	/* Solo le due lingue gestite: l'originale o l'unica traduzione. */
	$sito = function_exists( 'mee_lang_lingua_del_sito' ) ? mee_lang_lingua_del_sito() : '';
	if ( $lingua !== $sito && ( ! function_exists( 'mee_lang_lingua_traduzione' ) || $lingua !== (string) mee_lang_lingua_traduzione() ) ) { return; }
	$base_id = isset( $_POST['mee_lang_nuova_base'] ) ? absint( $_POST['mee_lang_nuova_base'] ) : 0;
	update_post_meta( $post_id, 'mee_lang', $lingua );
	if ( $base_id > 0 && $lingua !== $sito ) { mee_lang_admin_usabilita_collega( (int) $post_id, $lingua, $base_id ); }
}
add_action( 'save_post', 'mee_lang_admin_usabilita_salva', 20 );

function mee_lang_admin_usabilita_salva_rest( $post, $request, $creating ) {
	$meta = $request->get_param( 'meta' );
	if ( ! is_array( $meta ) || ! array_key_exists( 'mee_lang_editor_lingua', $meta ) || ! current_user_can( 'edit_post', $post->ID ) ) { return; }
	$lingua = sanitize_key( (string) $meta['mee_lang_editor_lingua'] );
	/* Solo le due lingue gestite: l'originale o l'unica traduzione. */
	$sito_rest = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
	$lingua_ok = $lingua === $sito_rest || ( function_exists( 'mee_lang_lingua_traduzione' ) && $lingua === (string) mee_lang_lingua_traduzione() );
	if ( $lingua_ok ) {
		update_post_meta( $post->ID, 'mee_lang', $lingua );
		$base = isset( $meta['mee_lang_editor_base'] ) ? absint( $meta['mee_lang_editor_base'] ) : 0;
		if ( $base > 0 && $lingua !== ( function_exists( 'mee_lang_lingua_del_sito' ) ? mee_lang_lingua_del_sito() : '' ) ) {
			mee_lang_admin_usabilita_collega( (int) $post->ID, $lingua, $base );
		}
	}
	delete_post_meta( $post->ID, 'mee_lang_editor_lingua' );
	delete_post_meta( $post->ID, 'mee_lang_editor_base' );
}

function mee_lang_admin_usabilita_collega( $post_id, $lingua, $base_id ) {
	if ( ! function_exists( 'mee_lang_gruppo' ) || ! function_exists( 'mee_lang_scrivi_gruppo' ) ) { return; }
	$sito = function_exists( 'mee_lang_lingua_del_sito' ) ? mee_lang_lingua_del_sito() : '';
	$base = function_exists( 'mee_lang_base_id' ) ? (int) mee_lang_base_id( $base_id ) : (int) $base_id;
	$fonte = get_post( $base );
	if ( ! $fonte || (int) $fonte->ID === (int) $post_id || $fonte->post_type !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $base ) ) { return; }
	$gruppo = (array) mee_lang_gruppo( $base );
	if ( isset( $gruppo[ $lingua ] ) && (int) $gruppo[ $lingua ] !== (int) $post_id ) { return; }
	$gruppo[ $sito ] = $base;
	$gruppo[ $lingua ] = (int) $post_id;
	update_post_meta( $post_id, 'mee_lang_base', $base );
	mee_lang_scrivi_gruppo( $gruppo );
}

add_action( 'admin_post_mee_lang_collega', 'mee_lang_collega_azione' );

if ( ! function_exists( 'mee_lang_collega_azione' ) ) {
	function mee_lang_collega_azione() {
		if ( ! function_exists( 'check_admin_referer' ) ) {
			return;
		}
		check_admin_referer( 'mee_lang_collega' );

		$azione_scollega = 'scollega';
		$scollega = 0;
		if ( isset( $_POST['mee_lang_scollega'] ) ) {
			$scollega = absint( wp_unslash( $_POST['mee_lang_scollega'] ) );
		} elseif ( isset( $_GET['mee_lang_scollega'] ) ) {
			$scollega = absint( wp_unslash( $_GET['mee_lang_scollega'] ) );
		} elseif ( isset( $_POST['operazione'] ) && 'scollega' === sanitize_key( wp_unslash( $_POST['operazione'] ) ) ) {
			$scollega = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : ( isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0 );
		} elseif ( isset( $_GET['operazione'] ) && 'scollega' === sanitize_key( wp_unslash( $_GET['operazione'] ) ) ) {
			$scollega = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : ( isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0 );
		}

		if ( $scollega > 0 ) {
			if ( function_exists( 'current_user_can' ) && ! current_user_can( 'edit_post', $scollega ) ) {
				if ( function_exists( 'wp_die' ) ) {
					wp_die( esc_html__( 'You do not have permission to make this change.', 'mee-lang' ), 403 );
				}
				return;
			}
			mee_lang_scollega( $scollega );
			$destinazione = function_exists( 'get_edit_post_link' ) ? (string) get_edit_post_link( $scollega, 'raw' ) : '';
			if ( '' === $destinazione ) {
				$destinazione = admin_url( 'post.php?action=edit&post=' . $scollega );
			}
			if ( function_exists( 'wp_safe_redirect' ) ) {
				wp_safe_redirect( $destinazione );
			}
			exit;
		}

		if ( isset( $_POST['mee_lang_collega_base'] ) ) {
			$base = absint( wp_unslash( $_POST['mee_lang_collega_base'] ) );
		} elseif ( isset( $_GET['post'] ) ) {
			$base = absint( wp_unslash( $_GET['post'] ) );
		} else {
			$base = 0;
		}

		if ( isset( $_POST['mee_lang_collega_post'] ) ) {
			$scelta = absint( wp_unslash( $_POST['mee_lang_collega_post'] ) );
		} elseif ( isset( $_GET['mee_lang_collega_post'] ) ) {
			$scelta = absint( wp_unslash( $_GET['mee_lang_collega_post'] ) );
		} else {
			$scelta = 0;
		}

		$lingua = '';
		if ( isset( $_POST['mee_lang_collega_lingua'] ) ) {
			$lingua = sanitize_key( wp_unslash( $_POST['mee_lang_collega_lingua'] ) );
		} elseif ( isset( $_GET['mee_lang_collega_lingua'] ) ) {
			$lingua = sanitize_key( wp_unslash( $_GET['mee_lang_collega_lingua'] ) );
		}

		if ( $base <= 0 || $scelta <= 0 ) {
			if ( function_exists( 'wp_die' ) ) {
				wp_die( esc_html__( 'You do not have permission to make this change.', 'mee-lang' ), 400 );
			}
			return;
		}

		if ( function_exists( 'current_user_can' ) ) {
			if ( ! current_user_can( 'edit_post', $base ) || ! current_user_can( 'edit_post', $scelta ) ) {
				if ( function_exists( 'wp_die' ) ) {
					wp_die( esc_html__( 'You do not have permission to make this change.', 'mee-lang' ), 403 );
				}
				return;
			}
		}

		mee_lang_collega( $base, $scelta, $lingua );

		$destinazione = function_exists( 'get_edit_post_link' ) ? (string) get_edit_post_link( $base, 'raw' ) : '';
		if ( '' === $destinazione ) {
			$destinazione = admin_url( 'post.php?action=edit&post=' . $base );
		}
		if ( function_exists( 'wp_safe_redirect' ) ) {
			wp_safe_redirect( $destinazione );
		}
		exit;
	}
}

/* [9/11/2026] Il riquadro di traduzione nell'editor si carica anche da qui:
   admin-usabilita.php e' il file che WordPress carica di sicuro per l'editor. */
$mee_lang_metabox_file = __DIR__ . '/editor-metabox.php';
if ( is_readable( $mee_lang_metabox_file ) ) {
	require_once $mee_lang_metabox_file;
}


/* [9/11/2026] NIENTE metabox in fondo: era un doppione delle finestre dentro la tela. */


/* La funzione che disegna il riquadro vive in editor-metabox.php. */
$mee_lang_box_file = __DIR__ . '/editor-metabox.php';
if ( is_readable( $mee_lang_box_file ) ) {
	require_once $mee_lang_box_file;
}
