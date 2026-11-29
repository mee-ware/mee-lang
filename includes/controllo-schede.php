<?php
/**
 * Controllo schede per il plugin mee-lang.
 *
 * @package mee-lang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function mee_lang_scheda_nome_lingua( $codice ) {
	$codice = strtolower( trim( (string) $codice ) );
	if ( function_exists( 'mee_lang_lingue_disponibili' ) ) {
		$disponibili = mee_lang_lingue_disponibili();
		if ( is_array( $disponibili ) && isset( $disponibili[ $codice ] ) ) {
			return (string) $disponibili[ $codice ];
		}
	}
	return strtoupper( $codice );
}

function mee_lang_scheda_link_versioni( $post_id ) {
	$post_id = (int) $post_id;
	if ( $post_id <= 0 ) {
		return '';
	}
	$lang = '';
	if ( function_exists( 'mee_lang_controllo_gruppi_lingua_post' ) ) {
		$lang = mee_lang_controllo_gruppi_lingua_post( $post_id );
	}
	if ( '' === $lang && function_exists( 'get_post_meta' ) ) {
		$meta = get_post_meta( $post_id, 'mee_lang', true );
		if ( is_string( $meta ) ) {
			$lang = strtolower( trim( $meta ) );
		}
	}
	$nome_lang = mee_lang_scheda_nome_lingua( $lang );
	$links = array();
	if ( function_exists( 'get_permalink' ) ) {
		$url = (string) get_permalink( $post_id );
		if ( '' !== $url ) {
			$links[] = '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html__( 'View', 'mee-lang' ) . '</a>';
		}
	}
	if ( function_exists( 'get_edit_post_link' ) ) {
		$edit_url = (string) get_edit_post_link( $post_id );
		if ( '' !== $edit_url ) {
			$links[] = '<a href="' . esc_url( $edit_url ) . '" target="_blank" rel="noopener">' . esc_html__( 'Edit', 'mee-lang' ) . '</a>';
		}
	}
	$ritorno = esc_html( $nome_lang );
	if ( ! empty( $links ) ) {
		$ritorno .= ' (' . implode( ' | ', $links ) . ')';
	}
	return $ritorno;
}

function mee_lang_scheda_link_gruppo( $post_id ) {
	$post_id = (int) $post_id;
	if ( $post_id <= 0 ) {
		return '';
	}
	$ids = array();
	if ( function_exists( 'mee_lang_gruppo' ) ) {
		$gruppo = mee_lang_gruppo( $post_id );
		if ( is_array( $gruppo ) ) {
			foreach ( $gruppo as $pid ) {
				$pid = (int) $pid;
				if ( $pid > 0 ) {
					$ids[ $pid ] = $pid;
				}
			}
		}
	}
	if ( empty( $ids ) ) {
		$ids[ $post_id ] = $post_id;
	}
	$parti = array();
	foreach ( $ids as $pid ) {
		$testo_link = mee_lang_scheda_link_versioni( $pid );
		if ( '' !== $testo_link ) {
			$parti[] = $testo_link;
		}
	}
	return implode( ', ', $parti );
}

function mee_lang_scheda_calma( $problema, $indirizzo ) {
	if ( ! is_array( $problema ) ) {
		return '';
	}
	$tipo = isset( $problema['tipo'] ) ? (string) $problema['tipo'] : '';
	if ( 'lingua_mancante' !== $tipo && 'due_lingue' !== $tipo ) {
		return function_exists( 'mee_lang_avviso_scheda' ) ? (string) mee_lang_avviso_scheda( $problema, $indirizzo ) : '';
	}

	$chiave = isset( $problema['chiave'] ) ? (string) $problema['chiave'] : ( isset( $problema['id'] ) ? (string) $problema['id'] : '' );
	$nonce_html = '';
	if ( function_exists( 'wp_nonce_field' ) ) {
		$nonce_html = wp_nonce_field( 'mee_lang_controllo_gruppi', '_wpnonce', true, false );
	}

	$mee_out = '';
	if ( 'lingua_mancante' === $tipo ) {
		$applica = isset( $problema['applica'] ) && is_array( $problema['applica'] ) ? $problema['applica'] : array();
		$base = isset( $applica['base'] ) ? (int) $applica['base'] : 0;
		$lingua = isset( $applica['lingua'] ) ? (string) $applica['lingua'] : '';
		$titolo = isset( $applica['titolo'] ) ? (string) $applica['titolo'] : '';
		$L = mee_lang_scheda_nome_lingua( $lingua );

		$mee_out .= '<div class="mee-lang-controllo-gruppo mee-lang-scheda" data-mee-lang-tipo="lingua_mancante" style="background:#fff;color:#1d2327;border:1px solid #c3c4c7;padding:12px;margin:10px 0;">';
		/* translators: 1: title, 2: language name */
		$titolo_stru = sprintf( __( '"%1$s" has no %2$s version', 'mee-lang' ), $titolo, $L );
		/* translators: %s: card title */
		$mee_out .= '<p><strong>' . esc_html( sprintf( __( 'Worth checking (visitors not affected): %s', 'mee-lang' ), $titolo_stru ) ) . '</strong></p>';

		$mee_out .= '<p>' . esc_html__( 'It exists in:', 'mee-lang' ) . ' ';
		$gruppo_ids = array();
		if ( $base > 0 && function_exists( 'mee_lang_gruppo' ) ) {
			$gruppo_ids = mee_lang_gruppo( $base );
		}
		if ( empty( $gruppo_ids ) && $base > 0 ) {
			$gruppo_ids = array( $base );
		}
		$elementi_gruppo = array();
		foreach ( (array) $gruppo_ids as $pid ) {
			$pid = (int) $pid;
			if ( $pid > 0 ) {
				$link_v = mee_lang_scheda_link_versioni( $pid );
				if ( '' !== $link_v ) {
					$elementi_gruppo[] = $link_v;
				}
			}
		}
		$mee_out .= wp_kses_post( implode( ', ', $elementi_gruppo ) );
		$mee_out .= '</p>';

		/* translators: %s: language name */
		$mee_out .= '<p>' . esc_html( sprintf( __( 'Visitors today: this page cannot be read in %s yet. The existing versions keep working.', 'mee-lang' ), $L ) ) . '</p>';

		if ( '' !== $indirizzo ) {
			$mee_out .= '<form method="post" action="' . esc_url( $indirizzo ) . '" style="display:inline-block;margin-right:8px;">';
			$mee_out .= '<input type="hidden" name="action" value="mee_lang_controllo_gruppi_correggi" />';
			$mee_out .= '<input type="hidden" name="mee_lang_controllo_gruppi_chiave" value="' . esc_attr( $chiave ) . '" />';
			$mee_out .= $nonce_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			/* translators: %s: language name */
			$mee_out .= '<button type="submit" class="button button-primary">' . esc_html( sprintf( __( 'Create %s draft', 'mee-lang' ), $L ) ) . '</button>';
			$mee_out .= '</form>';

			$mee_out .= '<form method="post" action="' . esc_url( $indirizzo ) . '" style="display:inline-block;">';
			$mee_out .= '<input type="hidden" name="action" value="mee_lang_controllo_gruppi_dismissa" />';
			$mee_out .= '<input type="hidden" name="mee_lang_controllo_gruppi_chiave" value="' . esc_attr( $chiave ) . '" />';
			$mee_out .= $nonce_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$mee_out .= '<button type="submit" class="button">' . esc_html__( 'Not needed', 'mee-lang' ) . '</button>';
			$mee_out .= '</form>';
		}

		$mee_out .= '<ul style="margin:10px 0 0 20px;list-style:disc;">';
		/* translators: %s: language name */
		$mee_out .= '<li>' . esc_html( sprintf( __( 'Create %s draft: makes an unpublished copy for you to translate. Nothing changes on your site until you publish it. Undo: delete the draft.', 'mee-lang' ), $L ) ) . '</li>';
		$mee_out .= '<li>' . esc_html__( 'Not needed: hides this message. Undo: use "Show hidden messages again".', 'mee-lang' ) . '</li>';
		$mee_out .= '</ul>';
		$mee_out .= '</div>';
	} elseif ( 'due_lingue' === $tipo ) {
		$id = isset( $problema['id_post'] ) ? (int) $problema['id_post'] : ( isset( $problema['applica']['post_id'] ) ? (int) $problema['applica']['post_id'] : 0 );
		$lang = '';
		if ( $id > 0 && function_exists( 'get_post_meta' ) ) {
			$meta_lang = get_post_meta( $id, 'mee_lang', true );
			if ( is_string( $meta_lang ) ) {
				$lang = strtolower( trim( $meta_lang ) );
			}
		}
		if ( '' === $lang && $id > 0 && function_exists( 'mee_lang_controllo_gruppi_lingua_post' ) ) {
			$lang = mee_lang_controllo_gruppi_lingua_post( $id );
		}
		$L = mee_lang_scheda_nome_lingua( $lang );

		$mee_out .= '<div class="mee-lang-controllo-gruppo mee-lang-scheda" data-mee-lang-tipo="due_lingue" style="background:#fff;color:#1d2327;border:1px solid #c3c4c7;padding:12px;margin:10px 0;">';
		$nome_pagina = function_exists( 'get_the_title' ) ? (string) get_the_title( $id ) : '';
		if ( '' !== $nome_pagina ) {
			$nome_pagina = html_entity_decode( $nome_pagina, ENT_QUOTES, 'UTF-8' );
		}
		if ( '' === $nome_pagina ) {
			$titolo_due = __( 'Worth checking: two languages show the same text', 'mee-lang' );
		} else {
			/* translators: 1: page title, 2: language name */
			$titolo_due = sprintf( __( 'Worth checking: "%1$s" (%2$s) shows the same text as the original', 'mee-lang' ), $nome_pagina, $L );
		}
		$mee_out .= '<p><strong>' . esc_html( $titolo_due ) . '</strong></p>';

		/* translators: %s: language name */
		$mee_out .= '<p>' . esc_html( sprintf( __( 'The %s page contains the same text as the original: it is not translated yet.', 'mee-lang' ), $L ) ) . ' ';
		if ( $id > 0 ) {
			$mee_out .= wp_kses_post( mee_lang_scheda_link_gruppo( $id ) );
		}
		$mee_out .= '</p>';

		$is_published = true;
		if ( $id > 0 && function_exists( 'get_post_status' ) ) {
			if ( 'publish' !== get_post_status( $id ) ) {
				$is_published = false;
			}
		}
		if ( ! $is_published ) {
			$mee_out .= '<p>' . esc_html__( 'Visitors today: nothing changes, this page is not published yet.', 'mee-lang' ) . '</p>';
		} else {
			/* translators: %s: language name */
			$mee_out .= '<p>' . esc_html( sprintf( __( 'Visitors today: %s visitors read the untranslated text.', 'mee-lang' ), $L ) ) . '</p>';
		}

		$edit_url = '';
		if ( $id > 0 && function_exists( 'get_edit_post_link' ) ) {
			$edit_url = (string) get_edit_post_link( $id );
		}
		if ( '' !== $edit_url ) {
			/* translators: %s: language name */
			$mee_out .= '<p><a class="button button-primary" href="' . esc_url( $edit_url ) . '" target="_blank" rel="noopener">' . esc_html( sprintf( __( 'Edit %s page', 'mee-lang' ), $L ) ) . '</a></p>';
		}

		if ( '' !== $indirizzo ) {
			$mee_out .= '<form method="post" action="' . esc_url( $indirizzo ) . '" style="display:inline-block;">';
			$mee_out .= '<input type="hidden" name="action" value="mee_lang_controllo_gruppi_dismissa" />';
			$mee_out .= '<input type="hidden" name="mee_lang_controllo_gruppi_chiave" value="' . esc_attr( $chiave ) . '" />';
			$mee_out .= $nonce_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$mee_out .= '<button type="submit" class="button">' . esc_html__( 'This is intentional', 'mee-lang' ) . '</button>';
			$mee_out .= '</form>';
		}

		$mee_out .= '<ul style="margin:10px 0 0 20px;list-style:disc;">';
		/* translators: %s: language name */
		$mee_out .= '<li>' . esc_html( sprintf( __( 'Edit %s page: opens the editor so you can translate. Nothing changes until you save. Undo: use the page revisions.', 'mee-lang' ), $L ) ) . '</li>';
		$mee_out .= '<li>' . esc_html__( 'This is intentional: hides this message. Undo: use "Show hidden messages again".', 'mee-lang' ) . '</li>';
		$mee_out .= '</ul>';
		$mee_out .= '</div>';
	}
	return (string) $mee_out;
}

function mee_lang_scheda_bottone_ripristino( $indirizzo ) {
	if ( ! function_exists( 'mee_lang_controllo_gruppi_dismissed' ) ) {
		return '';
	}
	$dismissed = mee_lang_controllo_gruppi_dismissed();
	if ( empty( $dismissed ) || ! is_array( $dismissed ) ) {
		return '';
	}
	$nonce_html = '';
	if ( function_exists( 'wp_nonce_field' ) ) {
		$nonce_html = wp_nonce_field( 'mee_lang_controllo_gruppi', '_wpnonce', true, false );
	}
	$mee_out = '';
	$mee_out .= '<form method="post" action="' . esc_url( $indirizzo ) . '" style="margin:10px 0;">';
	$mee_out .= '<input type="hidden" name="action" value="mee_lang_controllo_gruppi_ripristina" />';
	$mee_out .= $nonce_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	$mee_out .= '<button type="submit" class="button">' . esc_html__( 'Show hidden messages again', 'mee-lang' ) . '</button>';
	$mee_out .= '</form>';
	return (string) $mee_out;
}

function mee_lang_scheda_ripristina_azione() {
	if ( function_exists( 'check_admin_referer' ) ) {
		check_admin_referer( 'mee_lang_controllo_gruppi' );
	}
	if ( function_exists( 'current_user_can' ) && ! current_user_can( 'manage_options' ) ) {
		if ( function_exists( 'wp_die' ) ) {
			wp_die( esc_html( __( 'You do not have permission to make this change.', 'mee-lang' ) ), '', array( 'response' => 403 ) );
		}
		return;
	}
	delete_option( 'mee_lang_controllo_gruppi_dismissed' );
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
	add_action( 'admin_post_mee_lang_controllo_gruppi_ripristina', 'mee_lang_scheda_ripristina_azione' );
}
