<?php
/**
 * Mobile post linking utilities for mee-lang.
 *
 * @package mee-lang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( function_exists( 'add_action' ) ) {

	/**
	 * Check if mobile linking is turned off.
	 *
	 * @return bool
	 */
	function mee_lang_mobile_spento() {
		return '1' === (string) get_option( 'mee_lang_mobile_spento', '' );
	}

	/**
	 * Il tema Newspaper (tagDiv) e' quello attivo? Senza, il collegamento delle pagine phone non ha senso
	 * e il riquadro non si mostra.
	 *
	 * @return bool
	 */
	function mee_lang_mobile_newspaper_attivo() {
		if ( defined( 'TD_THEME_NAME' ) && 'newspaper' === strtolower( (string) TD_THEME_NAME ) ) {
			return true;
		}
		if ( function_exists( 'wp_get_theme' ) ) {
			$tema = wp_get_theme();
			if ( is_object( $tema ) ) {
				$modello = strtolower( (string) $tema->get_template() );
				$nome    = strtolower( (string) $tema->get( 'Name' ) );
				if ( 'newspaper' === $modello || 'newspaper' === $nome ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Remember original meta values for mobile posts before linking.
	 *
	 * @param array $ids Array of post IDs.
	 * @return void
	 */
	function mee_lang_mobile_ricorda( $ids ) {
		$prima = get_option( 'mee_lang_mobile_prima', array() );
		if ( ! is_array( $prima ) ) {
			$prima = array();
		}

		foreach ( (array) $ids as $id ) {
			$id = (int) $id;
			if ( $id > 0 && ! isset( $prima[ $id ] ) ) {
				$prima[ $id ] = array(
					'lingua' => get_post_meta( $id, 'mee_lang', true ),
					'gruppo' => get_post_meta( $id, 'mee_lang_gruppo', true ),
				);
			}
		}

		update_option( 'mee_lang_mobile_prima', $prima, false );
	}

	/**
	 * Map mobile templates to desktop posts by language.
	 *
	 * @return array
	 */
	function mee_lang_mobile_mappa() {
		$mappa = array();
		$desktop_ids = get_posts(
			array(
				'post_type'             => 'page',
				'post_status'           => 'publish',
				'posts_per_page'        => -1,
				'fields'                => 'ids',
				'meta_key'              => 'tdc_mobile_template_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'no_found_rows'         => true,
				'mee_lang_senza_filtro' => true,
			)
		);

		foreach ( $desktop_ids as $desktop ) {
			$desktop = (int) $desktop;
			if ( function_exists( 'mee_lang_newspaper_e_pagina_mobile' ) && mee_lang_newspaper_e_pagina_mobile( $desktop ) ) {
				continue;
			}

			$m = (int) get_post_meta( $desktop, 'tdc_mobile_template_id', true );
			if ( $m <= 0 ) {
				continue;
			}

			if ( function_exists( 'mee_lang_newspaper_e_pagina_mobile' ) && ! mee_lang_newspaper_e_pagina_mobile( $m ) ) {
				continue;
			}

			$l = function_exists( 'mee_lang_lingua_del_post' ) ? mee_lang_lingua_del_post( $desktop ) : '';
			if ( '' === $l ) {
				continue;
			}

			if ( ! isset( $mappa[ $m ][ $l ] ) ) {
				$mappa[ $m ][ $l ] = $desktop;
			}
		}

		return $mappa;
	}

	/**
	 * Find conflicts in mobile template assignments.
	 *
	 * @return array
	 */
	function mee_lang_mobile_conflitti() {
		$conflitti = array();
		$mappa = mee_lang_mobile_mappa();

		foreach ( $mappa as $m => $lingue ) {
			$propria = function_exists( 'mee_lang_lingua_del_post' ) ? mee_lang_lingua_del_post( $m ) : '';
			$has_conflict = count( $lingue ) > 1 || ( '' !== $propria && ! isset( $lingue[ $propria ] ) );

			if ( $has_conflict ) {
				$chiave = md5( 'mobile_due_lingue_' . $m . '_' . implode( ',', array_keys( $lingue ) ) . '_' . $propria );

				$conflitti[] = array(
					'id'     => $chiave,
					'chiave' => $chiave,
					'tipo'   => 'mobile_due_lingue',
					'testo'  => __( 'One phone page is used by more than one language.', 'mee-lang' ),
					'id_post' => $m,
					'lingue' => $lingue,
				);
			}
		}

		return $conflitti;
	}

	/**
	 * Link all mobile pages found in the map.
	 *
	 * Si esce subito se il collegamento e' stato spento: mai cambiare le
	 * impostazioni del sito senza un gesto dell'utente.
	 *
	 * @return void
	 */
	function mee_lang_mobile_collega_tutte() {
		if ( mee_lang_mobile_spento() ) {
			return;
		}

		$mappa = mee_lang_mobile_mappa();

		foreach ( $mappa as $lingue ) {
			foreach ( $lingue as $desktop ) {
				if ( function_exists( 'mee_lang_newspaper_sincronizza_mobile' ) ) {
					mee_lang_newspaper_sincronizza_mobile( (int) $desktop );
				}
			}
		}
	}

	/**
	 * Registrato l'esito del collegamento: lo si salva SOLO dopo un clic
	 * nell'admin. Mai in automatico all'apertura: senza un gesto dell'utente
	 * il plugin non tocca le impostazioni delle pagine phone.
	 */

	/**
	 * Sync mobile template when post meta changes.
	 *
	 * @param int    $meta_id    ID of updated metadata entry.
	 * @param int    $object_id  ID of the object metadata is for.
	 * @param string $meta_key   Metadata key.
	 * @return void
	 */
	function mee_lang_mobile_meta_cambiato( $meta_id, $object_id, $meta_key ) {
		if ( 'tdc_mobile_template_id' !== $meta_key || ! function_exists( 'mee_lang_newspaper_sincronizza_mobile' ) ) {
			return;
		}
		/* Prima del consenso (il bottone «Link phone pages» nelle Impostazioni) non si tocca nulla:
		   la flag mee_lang_mobile_collegate la scrive SOLO mee_lang_mobile_riattiva(), su un clic. */
		if ( '1' !== (string) get_option( 'mee_lang_mobile_collegate', '' ) || mee_lang_mobile_spento() ) {
			return;
		}
		mee_lang_newspaper_sincronizza_mobile( (int) $object_id );
	}
	add_action( 'added_post_meta', 'mee_lang_mobile_meta_cambiato', 10, 3 );
	add_action( 'updated_post_meta', 'mee_lang_mobile_meta_cambiato', 10, 3 );

	/**
	 * Undo mobile linking and restore previous settings.
	 *
	 * @return void
	 */
	function mee_lang_mobile_annulla() {
		$prima = get_option( 'mee_lang_mobile_prima', array() );
		if ( is_array( $prima ) ) {
			foreach ( $prima as $id => $v ) {
				$id = (int) $id;
				if ( $id <= 0 ) {
					continue;
				}

				if ( isset( $v['lingua'] ) ) {
					if ( '' === $v['lingua'] ) {
						delete_post_meta( $id, 'mee_lang' );
					} else {
						update_post_meta( $id, 'mee_lang', $v['lingua'] );
					}
				}

				if ( isset( $v['gruppo'] ) ) {
					if ( '' === $v['gruppo'] ) {
						delete_post_meta( $id, 'mee_lang_gruppo' );
					} else {
						update_post_meta( $id, 'mee_lang_gruppo', $v['gruppo'] );
					}
				}
			}
		}

		delete_option( 'mee_lang_mobile_prima' );
		update_option( 'mee_lang_mobile_spento', '1' );

		if ( function_exists( 'mee_lang_controllo_cache_pulisci' ) ) {
			mee_lang_controllo_cache_pulisci();
		}
	}

	/**
	 * Reactivate mobile linking.
	 *
	 * @return void
	 */
	function mee_lang_mobile_riattiva() {
		delete_option( 'mee_lang_mobile_spento' );
		delete_option( 'mee_lang_mobile_collegate' );
		mee_lang_mobile_collega_tutte();
		update_option( 'mee_lang_mobile_collegate', '1' );

		if ( function_exists( 'mee_lang_controllo_cache_pulisci' ) ) {
			mee_lang_controllo_cache_pulisci();
		}
	}

	/**
	 * Generate HTML registry box for mobile linking status.
	 *
	 * @param string $indirizzo Action address URL.
	 * @return string
	 */
	function mee_lang_mobile_registro_html( $indirizzo ) {
		if ( '' === $indirizzo ) {
			return '';
		}
		/* Il riquadro esiste solo con il tema Newspaper attivo e se ci sono pagine phone da collegare. */
		if ( ! mee_lang_mobile_newspaper_attivo() || empty( mee_lang_mobile_mappa() ) ) {
			return '';
		}

		$mee_out = '';
		$mee_out .= '<div class="mee-lang-registro" style="background:#fff;color:#1d2327;border:1px solid #c3c4c7;padding:12px;margin:10px 0;">';

		if ( mee_lang_mobile_spento() ) {
			$mee_out .= '<p>' . esc_html__( 'Phone page linking is turned off. Phone pages are left as they are.', 'mee-lang' ) . '</p>';
			$mee_out .= '<form method="post" action="' . esc_url( $indirizzo ) . '">';
			$mee_out .= '<input type="hidden" name="action" value="mee_lang_mobile_collega" />';
			$mee_out .= wp_nonce_field( 'mee_lang_mobile_collega', '_wpnonce', true, false );
			$mee_out .= '<button type="submit" class="button button-primary">' . esc_html__( 'Link phone pages', 'mee-lang' ) . '</button>';
			$mee_out .= '</form>';
		} else {
			$prima = get_option( 'mee_lang_mobile_prima', array() );
			$n = is_array( $prima ) ? count( $prima ) : 0;

			if ( 0 === $n ) {
				/* Mai collegato: si offre il bottone, mai l'esecuzione da sola. */
				$mee_out .= '<p>' . esc_html__( 'Phone pages are not linked yet. Link them when you are ready: nothing changes on your site until you press the button.', 'mee-lang' ) . '</p>';
				$mee_out .= '<form method="post" action="' . esc_url( $indirizzo ) . '">';
				$mee_out .= '<input type="hidden" name="action" value="mee_lang_mobile_collega" />';
				$mee_out .= wp_nonce_field( 'mee_lang_mobile_collega', '_wpnonce', true, false );
				$mee_out .= '<button type="submit" class="button button-primary">' . esc_html__( 'Link phone pages', 'mee-lang' ) . '</button>';
				$mee_out .= '</form>';
			} else {
				$mee_out .= '<h3>' . esc_html__( 'Phone pages linked', 'mee-lang' ) . '</h3>';
				$mee_out .= '<p>';
				/* translators: %d: number of phone pages */
				$mee_out .= esc_html( sprintf( _n( 'Linked %d phone page to its language.', 'Linked %d phone pages to their languages.', $n, 'mee-lang' ), $n ) );
				$mee_out .= '</p>';
				$mee_out .= '<p>' . esc_html__( 'Opening a phone page address on a computer now leads to the matching page of your site. The content of your pages was not changed.', 'mee-lang' ) . '</p>';
				$mee_out .= '<form method="post" action="' . esc_url( $indirizzo ) . '">';
				$mee_out .= '<input type="hidden" name="action" value="mee_lang_mobile_annulla" />';
				$mee_out .= wp_nonce_field( 'mee_lang_mobile_collega', '_wpnonce', true, false );
				$mee_out .= '<button type="submit" class="button">' . esc_html__( 'Undo', 'mee-lang' ) . '</button>';
				$mee_out .= '</form>';
				$mee_out .= '<p style="margin-top:8px;"><small>' . esc_html__( 'Undo: restores the previous language settings of the phone pages and turns this off.', 'mee-lang' ) . '</small></p>';
			}
		}

		$mee_out .= '</div>';
		return (string) $mee_out;
	}

	/**
	 * Handle admin post action to link (or relink) the mobile pages.
	 *
	 * Si esegue SOLO su un clic del bottone nella nostra schermata: mai in
	 * automatico all'apertura dell'admin.
	 *
	 * @return void
	 */
	function mee_lang_mobile_collega_azione() {
		check_admin_referer( 'mee_lang_mobile_collega' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to make this change.', 'mee-lang' ), '', array( 'response' => 403 ) );
		}
		mee_lang_mobile_riattiva();
		wp_safe_redirect( admin_url( 'admin.php?page=mee-lang&scheda=impostazioni' ) );
		exit;
	}
	add_action( 'admin_post_mee_lang_mobile_collega', 'mee_lang_mobile_collega_azione' );

	/**
	 * Handle admin post action to undo mobile linking.
	 *
	 * @return void
	 */
	function mee_lang_mobile_annulla_azione() {
		check_admin_referer( 'mee_lang_mobile_collega' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to make this change.', 'mee-lang' ), '', array( 'response' => 403 ) );
		}
		mee_lang_mobile_annulla();
		wp_safe_redirect( admin_url( 'admin.php?page=mee-lang&scheda=impostazioni' ) );
		exit;
	}
	add_action( 'admin_post_mee_lang_mobile_annulla', 'mee_lang_mobile_annulla_azione' );

	/**
	 * Handle admin post action to reactivate mobile linking.
	 *
	 * @return void
	 */
	function mee_lang_mobile_riattiva_azione() {
		check_admin_referer( 'mee_lang_mobile_collega' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to make this change.', 'mee-lang' ), '', array( 'response' => 403 ) );
		}
		mee_lang_mobile_riattiva();
		wp_safe_redirect( admin_url( 'admin.php?page=mee-lang&scheda=impostazioni' ) );
		exit;
	}
	add_action( 'admin_post_mee_lang_mobile_riattiva', 'mee_lang_mobile_riattiva_azione' );

}
