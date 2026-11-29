<?php
/**
 * Controllo avvisi per il plugin mee-lang.
 *
 * @package mee-lang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function mee_lang_avviso_testo_vuoto( $contenuto ) {
	$t = preg_replace( '/<!--\s*\/?wp:paragraph.*?-->|<\/?p[^>]*>|<br\s*\/?>|&nbsp;|\s+/i', '', (string) $contenuto );
	return '' === $t;
}

function mee_lang_avviso_pagine_speciali() {
	$speciali = array();
	$opzioni = array(
		'page_on_front',
		'page_for_posts',
		'wp_page_for_privacy_policy',
		'woocommerce_shop_page_id',
		'woocommerce_cart_page_id',
		'woocommerce_checkout_page_id',
		'woocommerce_myaccount_page_id',
		'woocommerce_terms_page_id',
	);
	foreach ( $opzioni as $opzione ) {
		$id = function_exists( 'get_option' ) ? (int) get_option( $opzione ) : 0;
		if ( $id > 0 ) {
			$speciali[ $id ] = $id;
		}
	}
	$base_ids = $speciali;
	foreach ( $base_ids as $id ) {
		if ( function_exists( 'mee_lang_gruppo' ) ) {
			$gruppo = mee_lang_gruppo( $id );
			if ( is_array( $gruppo ) ) {
				foreach ( $gruppo as $pid ) {
					$pid = (int) $pid;
					if ( $pid > 0 ) {
						$speciali[ $pid ] = $pid;
					}
				}
			}
		}
	}
	return array_values( $speciali );
}

function mee_lang_avviso_e_pagina_vuota( $id ) {
	$id = (int) $id;
	if ( $id <= 0 || ! function_exists( 'get_post' ) ) {
		return false;
	}
	$p = get_post( $id );
	if ( ! $p || 'page' !== $p->post_type || 'publish' !== $p->post_status ) {
		return false;
	}
	if ( ! mee_lang_avviso_testo_vuoto( $p->post_content ) ) {
		return false;
	}
	if ( in_array( $id, mee_lang_avviso_pagine_speciali(), true ) ) {
		return false;
	}
	if ( function_exists( 'mee_lang_newspaper_e_pagina_mobile' ) && mee_lang_newspaper_e_pagina_mobile( $id ) ) {
		return false;
	}
	if ( function_exists( 'get_post_meta' ) ) {
		$el = get_post_meta( $id, '_elementor_data', true );
		if ( ! empty( $el ) ) {
			return false;
		}
		$tdc = get_post_meta( $id, 'tdc_content', true );
		if ( ! empty( $tdc ) ) {
			return false;
		}
		$tpl = (string) get_post_meta( $id, '_wp_page_template', true );
		if ( '' !== $tpl && 'default' !== $tpl ) {
			return false;
		}
	}
	if ( function_exists( 'get_posts' ) ) {
		$figli = get_posts(
			array(
				'post_type'          => 'page',
				'post_parent'        => $id,
				'post_status'        => 'any',
				'posts_per_page'     => 1,
				'fields'             => 'ids',
				'mee_lang_senza_filtro' => true,
			)
		);
		if ( ! empty( $figli ) ) {
			return false;
		}
	}
	return true;
}

function mee_lang_avvisi_pagine_vuote() {
	$risultati = array();
	if ( ! function_exists( 'get_posts' ) ) {
		return $risultati;
	}
	$ids = get_posts(
		array(
			'post_type'             => 'page',
			'post_status'           => 'publish',
			'posts_per_page'        => -1,
			'fields'                => 'ids',
			'no_found_rows'         => true,
			'mee_lang_senza_filtro' => true,
		)
	);
	if ( empty( $ids ) || ! is_array( $ids ) ) {
		return $risultati;
	}
	$dismissed = array();
	if ( function_exists( 'mee_lang_controllo_gruppi_dismissed' ) ) {
		$dismissed = mee_lang_controllo_gruppi_dismissed();
	}
	foreach ( $ids as $id ) {
		$id = (int) $id;
		if ( $id <= 0 ) {
			continue;
		}
		if ( ! mee_lang_avviso_e_pagina_vuota( $id ) ) {
			continue;
		}
		$chiave = md5( 'pagina_vuota_' . $id );
		if ( is_array( $dismissed ) && in_array( $chiave, $dismissed, true ) ) {
			continue;
		}
		$risultati[] = array(
			'id'      => $chiave,
			'chiave'  => $chiave,
			'tipo'    => 'pagina_vuota',
			'testo'   => __( 'This page is empty.', 'mee-lang' ),
			'id_post' => $id,
		);
	}
	return $risultati;
}

function mee_lang_avviso_scheda( $problema, $indirizzo ) {
	if ( ! is_array( $problema ) ) {
		return '';
	}
	$tipo = isset( $problema['tipo'] ) ? (string) $problema['tipo'] : '';
	if ( 'pagina_vuota' !== $tipo && 'mobile_due_lingue' !== $tipo ) {
		return '';
	}

	$chiave = isset( $problema['chiave'] ) ? (string) $problema['chiave'] : ( isset( $problema['id'] ) ? (string) $problema['id'] : '' );
	$nonce_html = '';
	if ( function_exists( 'wp_nonce_field' ) ) {
		$nonce_html = wp_nonce_field( 'mee_lang_controllo_gruppi', '_wpnonce', true, false );
	}

	$mee_out = '';
	if ( 'pagina_vuota' === $tipo ) {
		$id = isset( $problema['id_post'] ) ? (int) $problema['id_post'] : 0;
		$mee_out .= '<div class="mee-lang-controllo-gruppo mee-lang-scheda" data-mee-lang-tipo="pagina_vuota" style="background:#fff;color:#1d2327;border:1px solid #c3c4c7;padding:12px;margin:10px 0;">';
		$nome_pagina = function_exists( 'get_the_title' ) ? (string) get_the_title( $id ) : '';
		if ( '' !== $nome_pagina ) {
			$nome_pagina = html_entity_decode( $nome_pagina, ENT_QUOTES, 'UTF-8' );
		}
		/* translators: %s: page title */
		$titolo = sprintf( __( 'Worth checking: "%s" is an empty page', 'mee-lang' ), $nome_pagina );
		$mee_out .= '<p><strong>' . esc_html( $titolo ) . '</strong></p>';

		$mee_out .= '<p>' . esc_html__( 'We found a published page with no text.', 'mee-lang' );
		if ( $id > 0 && function_exists( 'mee_lang_scheda_link_versioni' ) ) {
			$mee_out .= ' ' . wp_kses_post( mee_lang_scheda_link_versioni( $id ) );
		}
		$mee_out .= '</p>';

		$archivio = '';
		if ( function_exists( 'get_post_type_archive_link' ) && function_exists( 'get_post_field' ) ) {
			$link_prodotti = (string) get_post_type_archive_link( 'product' );
			if ( '' !== $link_prodotti ) {
				$archivio = basename( untrailingslashit( (string) wp_parse_url( $link_prodotti, PHP_URL_PATH ) ) );
			}
		}
		if ( '' !== $archivio && (string) get_post_field( 'post_name', $id ) === $archivio ) {
			$mee_out .= '<p>' . esc_html__( 'Visitors today: this address shows your product list, so they do not see an empty page. Your shop does not use the text of this page.', 'mee-lang' ) . '</p>';
		} else {
			$mee_out .= '<p>' . esc_html__( 'Visitors today: someone who opens it sees an empty page.', 'mee-lang' ) . '</p>';
		}

		if ( '' !== $indirizzo ) {
			$mee_out .= '<form method="post" action="' . esc_url( $indirizzo ) . '" style="display:inline-block;margin-right:8px;">';
			$mee_out .= '<input type="hidden" name="action" value="mee_lang_pagina_vuota_cestina" />';
			$mee_out .= '<input type="hidden" name="mee_lang_pagina_id" value="' . esc_attr( $id ) . '" />';
			$mee_out .= $nonce_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$mee_out .= '<button type="submit" class="button button-primary">' . esc_html__( 'Move to trash', 'mee-lang' ) . '</button>';
			$mee_out .= '</form>';

			$mee_out .= '<form method="post" action="' . esc_url( $indirizzo ) . '" style="display:inline-block;">';
			$mee_out .= '<input type="hidden" name="action" value="mee_lang_controllo_gruppi_dismissa" />';
			$mee_out .= '<input type="hidden" name="mee_lang_controllo_gruppi_chiave" value="' . esc_attr( $chiave ) . '" />';
			$mee_out .= $nonce_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$mee_out .= '<button type="submit" class="button">' . esc_html__( 'Keep it', 'mee-lang' ) . '</button>';
			$mee_out .= '</form>';
		}

		$mee_out .= '<ul style="margin:10px 0 0 20px;list-style:disc;">';
		$mee_out .= '<li>' . esc_html__( 'Move to trash: removes the page from your site. Undo: open Pages, then Trash, then Restore.', 'mee-lang' ) . '</li>';
		$mee_out .= '<li>' . esc_html__( 'Keep it: hides this message. Undo: use "Show hidden messages again".', 'mee-lang' ) . '</li>';
		$mee_out .= '</ul>';
		$mee_out .= '</div>';
	} elseif ( 'mobile_due_lingue' === $tipo ) {
		$id_mobile = isset( $problema['id_post'] ) ? (int) $problema['id_post'] : 0;
		$mee_out .= '<div class="mee-lang-controllo-gruppo mee-lang-scheda" data-mee-lang-tipo="mobile_due_lingue" style="background:#fff;color:#1d2327;border:1px solid #c3c4c7;padding:12px;margin:10px 0;">';
		$nome_pagina = function_exists( 'get_the_title' ) ? (string) get_the_title( $id_mobile ) : '';
		if ( '' !== $nome_pagina ) {
			$nome_pagina = html_entity_decode( $nome_pagina, ENT_QUOTES, 'UTF-8' );
		}
		/* translators: %s: page title */
		$titolo = sprintf( __( 'Worth checking: one phone page serves more than one language ("%s")', 'mee-lang' ), $nome_pagina );
		$mee_out .= '<p><strong>' . esc_html( $titolo ) . '</strong></p>';

		$mee_out .= '<p>' . esc_html__( 'The phone page:', 'mee-lang' );
		if ( $id_mobile > 0 && function_exists( 'mee_lang_scheda_link_versioni' ) ) {
			$mee_out .= ' ' . wp_kses_post( mee_lang_scheda_link_versioni( $id_mobile ) );
		}
		$mee_out .= '</p>';

		$mee_out .= '<p>' . esc_html__( 'It is used by these pages:', 'mee-lang' );
		$lingue = isset( $problema['lingue'] ) && is_array( $problema['lingue'] ) ? $problema['lingue'] : array();
		$parti_lingue = array();
		foreach ( $lingue as $l_codice => $desk_id ) {
			$desk_id = (int) $desk_id;
			if ( $desk_id > 0 && function_exists( 'mee_lang_scheda_link_versioni' ) ) {
				$parti_lingue[] = mee_lang_scheda_link_versioni( $desk_id );
			}
		}
		if ( ! empty( $parti_lingue ) ) {
			$mee_out .= ' ' . wp_kses_post( implode( ', ', $parti_lingue ) );
		}
		$mee_out .= '</p>';

		$mee_out .= '<p>' . esc_html__( 'Visitors today: phone visitors of these pages see the same phone page, in one language.', 'mee-lang' ) . '</p>';
		$mee_out .= '<p>' . esc_html__( 'What to do: create one phone page for each language, then open each page above and choose its own phone page in the theme page settings.', 'mee-lang' ) . '</p>';

		if ( '' !== $indirizzo ) {
			$mee_out .= '<form method="post" action="' . esc_url( $indirizzo ) . '" style="display:inline-block;">';
			$mee_out .= '<input type="hidden" name="action" value="mee_lang_controllo_gruppi_dismissa" />';
			$mee_out .= '<input type="hidden" name="mee_lang_controllo_gruppi_chiave" value="' . esc_attr( $chiave ) . '" />';
			$mee_out .= $nonce_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$mee_out .= '<button type="submit" class="button">' . esc_html__( 'This is intentional', 'mee-lang' ) . '</button>';
			$mee_out .= '</form>';
		}

		$mee_out .= '<ul style="margin:10px 0 0 20px;list-style:disc;">';
		$mee_out .= '<li>' . esc_html__( 'This is intentional: hides this message. Undo: use "Show hidden messages again".', 'mee-lang' ) . '</li>';
		$mee_out .= '</ul>';
		$mee_out .= '</div>';
	}
	return (string) $mee_out;
}

function mee_lang_pagina_vuota_cestina_azione() {
	if ( function_exists( 'check_admin_referer' ) ) {
		check_admin_referer( 'mee_lang_controllo_gruppi' );
	}
	$id = isset( $_POST['mee_lang_pagina_id'] ) ? absint( wp_unslash( $_POST['mee_lang_pagina_id'] ) ) : 0;
	if ( function_exists( 'current_user_can' ) && ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'delete_post', $id ) ) ) {
		if ( function_exists( 'wp_die' ) ) {
			wp_die( esc_html__( 'You do not have permission to make this change.', 'mee-lang' ), '', array( 'response' => 403 ) );
		}
		return;
	}
	if ( mee_lang_avviso_e_pagina_vuota( $id ) && function_exists( 'wp_trash_post' ) ) {
		wp_trash_post( $id );
	}
	if ( function_exists( 'mee_lang_controllo_cache_pulisci' ) ) {
		mee_lang_controllo_cache_pulisci();
	}
	$redirect = function_exists( 'admin_url' ) ? admin_url( 'admin.php?page=mee-lang&scheda=importa' ) : '';
	if ( function_exists( 'wp_safe_redirect' ) ) {
		wp_safe_redirect( $redirect );
	}
	exit;
}

if ( function_exists( 'add_action' ) ) {
	add_action( 'admin_post_mee_lang_pagina_vuota_cestina', 'mee_lang_pagina_vuota_cestina_azione' );
}
