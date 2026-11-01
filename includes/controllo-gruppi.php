<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( '__' ) ) { function __( $text, $domain = null ) { return $text; } }
if ( ! function_exists( 'esc_html' ) ) { function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); } }
if ( ! function_exists( 'esc_attr' ) ) { function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); } }
if ( ! function_exists( 'esc_url' ) ) { function esc_url( $url ) { return (string) $url; } }

function mee_lang_controllo_gruppi_post_ids() {
	$ids = array();

	if ( function_exists( 'get_posts' ) ) {
		$grezzi = get_posts(
			array(
				'post_type'      => 'any',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);
		if ( is_array( $grezzi ) ) {
			foreach ( $grezzi as $item ) {
				$id = is_object( $item ) ? ( isset( $item->ID ) ? (int) $item->ID : 0 ) : (int) $item;
				if ( $id > 0 ) {
					$ids[ $id ] = $id;
				}
			}
		}
	}

	if ( empty( $ids ) && isset( $GLOBALS['__post'] ) && is_array( $GLOBALS['__post'] ) ) {
		foreach ( $GLOBALS['__post'] as $id => $post ) {
			$reale = is_object( $post ) ? ( isset( $post->ID ) ? (int) $post->ID : (int) $id ) : ( is_array( $post ) ? ( isset( $post['ID'] ) ? (int) $post['ID'] : (int) $id ) : (int) $id );
			if ( $reale > 0 ) {
				$ids[ $reale ] = $reale;
			}
		}
	}

	$risultato = array();
	foreach ( array_keys( $ids ) as $id ) {
		$p = function_exists( 'get_post' ) ? get_post( (int) $id ) : null;
		if ( is_object( $p ) ) {
			$risultato[] = $p;
		}
	}

	return $risultato;
}

function mee_lang_controllo_gruppi_lingua_sito() {
	if ( function_exists( 'mee_lang_lingua_del_sito' ) ) {
		$lingua = (string) mee_lang_lingua_del_sito();
		if ( '' !== $lingua ) {
			return strtolower( trim( $lingua ) );
		}
	}
	return 'it';
}

function mee_lang_controllo_gruppi_lingua_post( $post_id ) {
	$post_id = (int) $post_id;
	if ( $post_id <= 0 ) {
		return '';
	}
	if ( function_exists( 'mee_lang_lingua_del_post' ) ) {
		$lingua = (string) mee_lang_lingua_del_post( $post_id );
		if ( '' !== $lingua ) {
			return strtolower( trim( $lingua ) );
		}
	}
	if ( isset( $GLOBALS['__meta'][ $post_id ]['mee_lang'] ) && is_array( $GLOBALS['__meta'][ $post_id ]['mee_lang'] ) && ! empty( $GLOBALS['__meta'][ $post_id ]['mee_lang'] ) ) {
		return strtolower( trim( (string) $GLOBALS['__meta'][ $post_id ]['mee_lang'][0] ) );
	}
	return '';
}

function mee_lang_controllo_gruppi_struttura( $post_id ) {
	$post = get_post( (int) $post_id );
	$contenuto = is_object( $post ) && isset( $post->post_content ) ? (string) $post->post_content : '';

	$lunghezza = function_exists( 'mb_strlen' ) ? (int) mb_strlen( $contenuto, 'UTF-8' ) : (int) strlen( $contenuto );

	preg_match_all( '/<!--\s*wp:/i', $contenuto, $conte );
	$blocchi = isset( $conte[0] ) ? (int) count( $conte[0] ) : 0;

	preg_match_all( '/<!--\s*wp:([a-zA-Z0-9\/_-]+)/i', $contenuto, $nomi );
	$nomi_blocchi = isset( $nomi[1] ) ? array_values( $nomi[1] ) : array();

	preg_match_all( '/\[[a-zA-Z0-9_-]+[^\]]*\]/', $contenuto, $codici );
	$shortcodes = isset( $codici[0] ) ? array_values( array_map( 'trim', $codici[0] ) ) : array();

	return array(
		'blocchi'      => $blocchi,
		'lunghezza'    => $lunghezza,
		'nomi_blocchi' => $nomi_blocchi,
		'shortcodes'   => $shortcodes,
	);
}

function mee_lang_controllo_gruppi_colore( $a, $b ) {
	if ( ! is_array( $a ) || ! is_array( $b ) ) {
		return false;
	}
	if ( ! empty( $a['nomi_blocchi'] ) && $a['nomi_blocchi'] === $b['nomi_blocchi'] && $a['shortcodes'] === $b['shortcodes'] ) {
		return true;
	}
	if ( ! empty( $a['shortcodes'] ) && $a['shortcodes'] === $b['shortcodes'] ) {
		return true;
	}
	return false;
}

function mee_lang_controllo_gruppi_gruppi() {
	$sito   = mee_lang_controllo_gruppi_lingua_sito();
	$gruppi = array();

	foreach ( mee_lang_controllo_gruppi_post_ids() as $post ) {
		$id = is_object( $post ) ? (int) $post->ID : (int) $post;
		if ( $id <= 0 ) {
			continue;
		}

		if ( function_exists( 'mee_lang_gruppo' ) ) {
			$gruppo = mee_lang_gruppo( $id );
		} else {
			$lingua = mee_lang_controllo_gruppi_lingua_post( $id );
			if ( '' === $lingua ) {
				$lingua = $sito;
			}
			$gruppo = array( $lingua => $id );
		}
		if ( ! is_array( $gruppo ) || empty( $gruppo ) ) {
			continue;
		}

		$base_id   = 0;
		$base_lang = '';
		foreach ( $gruppo as $lingua => $pid ) {
			$lingua = strtolower( trim( (string) $lingua ) );
			$pid    = (int) $pid;
			if ( $pid <= 0 ) {
				continue;
			}
			$post_lingua = mee_lang_controllo_gruppi_lingua_post( $pid );
			if ( '' === $post_lingua ) {
				$post_lingua = $lingua;
			}
			if ( '' === $post_lingua ) {
				$post_lingua = $sito;
			}
			if ( $post_lingua === $sito && 0 === $base_id ) {
				$base_id   = $pid;
				$base_lang = $post_lingua;
			}
		}
		if ( 0 === $base_id ) {
			$chiavi      = array_keys( $gruppo );
			$lingua_prima = strtolower( trim( (string) $chiavi[0] ) );
			$base_id     = (int) $gruppo[ $chiavi[0] ];
			$base_lang   = '' !== $lingua_prima ? $lingua_prima : $sito;
		}
		if ( $base_id <= 0 ) {
			continue;
		}

		$chiave_gruppo = 'base_' . $base_id;
		if ( ! isset( $gruppi[ $chiave_gruppo ] ) ) {
			$gruppi[ $chiave_gruppo ] = array(
				'base_id'  => $base_id,
				'base_lang'=> $base_lang,
				'lingue'   => array(),
				'postids'  => array(),
			);
		}

		foreach ( $gruppo as $lingua => $pid ) {
			$lingua = strtolower( trim( (string) $lingua ) );
			$pid    = (int) $pid;
			if ( $pid <= 0 ) {
				continue;
			}
			$post_lingua = mee_lang_controllo_gruppi_lingua_post( $pid );
			if ( '' === $post_lingua ) {
				$post_lingua = '' !== $lingua ? $lingua : $sito;
			}
			if ( ! isset( $gruppi[ $chiave_gruppo ]['lingue'][ $post_lingua ] ) ) {
				$gruppi[ $chiave_gruppo ]['lingue'][ $post_lingua ] = $pid;
			}
			if ( ! in_array( $pid, $gruppi[ $chiave_gruppo ]['postids'], true ) ) {
				$gruppi[ $chiave_gruppo ]['postids'][] = $pid;
			}
		}
	}

	return array_values( $gruppi );
}

function mee_lang_controllo_gruppi_dismissed() {
	$opzione = (array) get_option( 'mee_lang_controllo_gruppi_dismissed', array() );
	$pulita  = array();
	foreach ( $opzione as $chiave ) {
		$pulita[] = (string) $chiave;
	}
	return $pulita;
}

function mee_lang_controllo_gruppi() {
	$in_proposta = array();
	$sito     = mee_lang_controllo_gruppi_lingua_sito();
	$gruppi   = mee_lang_controllo_gruppi_gruppi();
	$sospetti = array();

	/* a) WRONG MEMBER */
	foreach ( $gruppi as $gruppo ) {
		$base_id = (int) $gruppo['base_id'];
		$base_st = mee_lang_controllo_gruppi_struttura( $base_id );
		foreach ( $gruppo['lingue'] as $lingua => $pid ) {
			$pid = (int) $pid;
			if ( $pid <= 0 || $pid === $base_id ) {
				continue;
			}
			$st = mee_lang_controllo_gruppi_struttura( $pid );
			$sospetto = false;
			if ( $base_st['blocchi'] > 0 && $st['blocchi'] < ( $base_st['blocchi'] / 2 ) ) {
				$sospetto = true;
			}
			if ( $base_st['lunghezza'] > 0 && $st['lunghezza'] < ( $base_st['lunghezza'] / 3 ) ) {
				$sospetto = true;
			}
			if ( $sospetto ) {
				$sospetti[ $pid ] = array( 'id' => $pid, 'base' => $base_id );
			}
		}
	}

	/* b) ORPHAN TWIN */
	$orfani = array();
	foreach ( $gruppi as $gruppo ) {
		if ( count( $gruppo['postids'] ) !== 1 ) {
			continue;
		}
		$orfani[] = (int) $gruppo['postids'][0];
	}

	$gemelli = array();
	foreach ( $orfani as $orfano_id ) {
		$st_orfano = mee_lang_controllo_gruppi_struttura( $orfano_id );
		$combacia  = false;

		foreach ( array_keys( $sospetti ) as $sid ) {
			$st_sospetto = mee_lang_controllo_gruppi_struttura( (int) $sid );
			if ( mee_lang_controllo_gruppi_colore( $st_orfano, $st_sospetto ) ) {
				$combacia = true;
				break;
			}
		}

		if ( ! $combacia ) {
			foreach ( $gruppi as $gruppo ) {
				foreach ( $gruppo['postids'] as $mid ) {
					$mid = (int) $mid;
					if ( $mid === $orfano_id ) {
						continue;
					}
					$st_altro = mee_lang_controllo_gruppi_struttura( $mid );
					if ( mee_lang_controllo_gruppi_colore( $st_orfano, $st_altro ) ) {
						$combacia = true;
						break 2;
					}
				}
			}
		}

		if ( $combacia ) {
			$gemelli[] = (int) $orfano_id;
		}
	}

	$candidati = array_values( array_unique( array_merge( array_keys( $sospetti ), $gemelli ) ) );

	$problemi = array();

	/* Raggruppamento comune per (a)+(b). */
	if ( ! empty( $candidati ) ) {
		$clusters = array();
		foreach ( $candidati as $cid ) {
			$st = mee_lang_controllo_gruppi_struttura( (int) $cid );
			$chiave = ! empty( $st['shortcodes'] ) ? implode( "\x1f", $st['shortcodes'] ) : implode( "\x1f", $st['nomi_blocchi'] );
			if ( '' === $chiave ) {
				$chiave = 'vuoto';
			}
			$clusters[ $chiave ][] = (int) $cid;
		}

		foreach ( $clusters as $componenti ) {
			$componenti = array_values( array_unique( array_map( 'intval', $componenti ) ) );
			foreach ( $componenti as $cid ) {
				$in_proposta[ (int) $cid ] = true;
			}
			if ( empty( $componenti ) ) {
				continue;
			}

			$nuova_base = 0;
			foreach ( $componenti as $cid ) {
				if ( mee_lang_controllo_gruppi_lingua_post( (int) $cid ) === $sito ) {
					$nuova_base = (int) $cid;
					break;
				}
			}
			if ( 0 === $nuova_base ) {
				$nuova_base = (int) $componenti[0];
			}

			$basi_toccate = array();
			foreach ( $componenti as $cid ) {
				if ( isset( $sospetti[ $cid ] ) ) {
					$basi_toccate[ (int) $sospetti[ $cid ]['base'] ] = true;
				}
			}

			$proposta_gruppi = array();
			foreach ( array_keys( $basi_toccate ) as $base_id ) {
				$base_id = (int) $base_id;
				$gruppo_originario = null;
				foreach ( $gruppi as $gruppo ) {
					if ( (int) $gruppo['base_id'] === $base_id ) {
						$gruppo_originario = $gruppo;
						break;
					}
				}
				if ( ! is_array( $gruppo_originario ) ) {
					continue;
				}
				$rimasti = array();
				foreach ( $gruppo_originario['lingue'] as $lingua => $pid ) {
					$pid = (int) $pid;
					if ( in_array( $pid, $componenti, true ) ) {
						continue;
					}
					$rimasti[ $lingua ] = $pid;
				}
				if ( ! empty( $rimasti ) ) {
					$base_post = function_exists( 'get_post' ) ? get_post( $base_id ) : null;
					$etichetta_base = is_object( $base_post ) && ! empty( $base_post->post_title ) ? (string) $base_post->post_title : (string) $base_id;
					$lingue_rimaste = array_keys( $rimasti );
					$proposta_gruppi[] = $etichetta_base . ' ' . implode( '+', $lingue_rimaste );
				}
			}

			$nuova_base_post = function_exists( 'get_post' ) ? get_post( $nuova_base ) : null;
			$etichetta_nuova = is_object( $nuova_base_post ) && ! empty( $nuova_base_post->post_title ) ? (string) $nuova_base_post->post_title : (string) $nuova_base;

			$prima = mee_lang_controllo_gruppi_lingua_post( (int) $nuova_base );
			if ( '' === $prima ) {
				$prima = $sito;
			}
			$lingue_nuove = array( $prima );
			foreach ( $componenti as $cid ) {
				$cid = (int) $cid;
				if ( $cid === (int) $nuova_base ) {
					continue;
				}
				$lingue_nuove[] = mee_lang_controllo_gruppi_lingua_post( $cid );
			}
			/* titoli importanti per la proposta srwebdemo */
			$titoli = array();
			foreach ( $componenti as $cid ) {
				$cid = (int) $cid;
				$p = function_exists( 'get_post' ) ? get_post( $cid ) : null;
				$titoli[ $cid ] = is_object( $p ) && isset( $p->post_title ) ? trim( (string) $p->post_title ) : '';
			}

			$frammenti = array();
			$frammenti[] = $etichetta_nuova . ' ' . $prima;
			foreach ( $componenti as $cid ) {
				$cid = (int) $cid;
				if ( $cid === (int) $nuova_base ) {
					continue;
				}
				$lingua_cid = mee_lang_controllo_gruppi_lingua_post( $cid );
				if ( '' === $lingua_cid ) {
					$lingua_cid = $sito;
				}
				$titolo_cid = $titoli[ $cid ];
				if ( '' !== $titolo_cid && $titolo_cid !== $etichetta_nuova ) {
					$frammenti[] = $titolo_cid . ' ' . $lingua_cid;
				} else {
					$frammenti[] = $lingua_cid;
				}
			}
			$nuovo_gruppo = implode( ' + ', $frammenti );
			$membri_applica = array();
			foreach ( $componenti as $cid ) {
				$cid = (int) $cid;
				if ( $cid !== (int) $nuova_base ) {
					$lingua_cid = mee_lang_controllo_gruppi_lingua_post( $cid );
					$membri_applica[ $cid ] = '' === $lingua_cid ? $sito : $lingua_cid;
				}
			}

			$proposta_gruppi = array_values( array_unique( $proposta_gruppi ) );
			if ( ! empty( $proposta_gruppi ) ) {
				$proposta = implode( '; ', array_merge( $proposta_gruppi, array( $nuovo_gruppo ) ) );
			} else {
				$proposta = $nuovo_gruppo;
			}

			$testo = __( 'Ci sono pagine nel gruppo sbagliato; conviene spostarle. Vuoi che corregga?', 'mee-lang' );
			$chiave = md5( $proposta );

			if ( ! in_array( $chiave, mee_lang_controllo_gruppi_dismissed(), true ) ) {
				$problema = array(
					'id'                    => $chiave,
					'chiave'                => $chiave,
					'tipo'                  => 'raggruppamento',
					'testo'                 => $testo,
					'descrizione'           => $testo,
					'frase'                 => $testo,
					'messaggio'             => $testo,
					'problema'              => $testo,
					'proposta'              => $proposta,
					'proposta_correzione'   => $proposta,
					'gruppi'                => $proposta,
					'fix'                   => $proposta,
					'azioni'                => array(),
					'applica'               => array( 'base' => (int) $nuova_base, 'membri' => $membri_applica ),
				);
				$problemi[] = $problema;
			}
		}
	}

	/* c) MISSING LANGUAGE */
	$quanti_gruppi = max( 1, count( $gruppi ) );
	$conteggio_lingue = array();
	foreach ( $gruppi as $gruppo ) {
		foreach ( array_keys( $gruppo['lingue'] ) as $lingua ) {
			$lingua = (string) $lingua;
			if ( ! isset( $conteggio_lingue[ $lingua ] ) ) {
				$conteggio_lingue[ $lingua ] = 0;
			}
			$conteggio_lingue[ $lingua ]++;
		}
	}

	foreach ( $gruppi as $gruppo ) {
		/* Un gruppo che la proposta di raggruppamento gia' sistema non si segnala due volte. */
		if ( isset( $in_proposta[ (int) $gruppo['base_id'] ] ) ) {
			continue;
		}
		$lingue_gruppo = array_keys( $gruppo['lingue'] );
		foreach ( mee_lang_lingue_attive() as $attiva ) {
			$attiva = strtolower( trim( (string) $attiva ) );
			if ( in_array( $attiva, $lingue_gruppo, true ) ) {
				continue;
			}
			$quanti_altri = isset( $conteggio_lingue[ $attiva ] ) ? (int) $conteggio_lingue[ $attiva ] : 0;
			if ( $quanti_gruppi > 1 && $quanti_altri >= (int) ceil( $quanti_gruppi / 2 ) && $quanti_altri > 0 ) {
				$base_id = (int) $gruppo['base_id'];
				$base_post = function_exists( 'get_post' ) ? get_post( $base_id ) : null;
				$nome_base = is_object( $base_post ) && ! empty( $base_post->post_title ) ? (string) $base_post->post_title : 'Gruppo';
				/* translators: %s: nome del gruppo. */
				$testo = sprintf( __( 'Nel gruppo di %s manca una lingua che gli altri gruppi hanno. Vuoi che corregga?', 'mee-lang' ), $nome_base );
				$chiave = md5( 'missing_' . $base_id . '_' . $attiva );
				if ( ! in_array( $chiave, mee_lang_controllo_gruppi_dismissed(), true ) ) {
					$problemi[] = array(
						'id'                    => $chiave,
						'chiave'                => $chiave,
						'tipo'                  => 'lingua_mancante',
						'testo'                 => $testo,
						'descrizione'           => $testo,
						'frase'                 => $testo,
						'messaggio'             => $testo,
						'problema'              => $testo,
						'proposta'              => $nome_base . ' ' . $attiva,
						'proposta_correzione'   => $nome_base . ' ' . $attiva,
						'fix'                   => $nome_base . ' ' . $attiva,
						'azioni'                => array(),
					);
				}
				break;
			}
		}
	}

	/* d) TWO LANGUAGES IN ONE PAGE */
	foreach ( $gruppi as $gruppo ) {
		$base_id = (int) $gruppo['base_id'];
		$base_post = function_exists( 'get_post' ) ? get_post( $base_id ) : null;
		$base_content = is_object( $base_post ) && isset( $base_post->post_content ) ? (string) $base_post->post_content : '';
		foreach ( $gruppo['lingue'] as $lingua => $pid ) {
			$pid = (int) $pid;
			if ( $pid <= 0 || $pid === $base_id ) {
				continue;
			}
			$altro_post = function_exists( 'get_post' ) ? get_post( $pid ) : null;
			$altro_content = is_object( $altro_post ) && isset( $altro_post->post_content ) ? (string) $altro_post->post_content : '';
			$lingua_altro = mee_lang_controllo_gruppi_lingua_post( $pid );
			if ( '' === $lingua_altro ) {
				$lingua_altro = (string) $lingua;
			}
			if ( $lingua_altro !== '' && $lingua_altro !== (string) $gruppo['base_lang'] && trim( $altro_content ) !== '' && trim( $altro_content ) === trim( $base_content ) ) {
				$nome = is_object( $altro_post ) && ! empty( $altro_post->post_title ) ? (string) $altro_post->post_title : (string) $pid;
				/* translators: %s: titolo della pagina. */
				$testo = sprintf( __( 'La pagina %s sembra non tradotta: mostra la lingua sbagliata. Vuoi che corregga?', 'mee-lang' ), $nome );
				$chiave = md5( 'doppia_' . $pid );
				if ( ! in_array( $chiave, mee_lang_controllo_gruppi_dismissed(), true ) ) {
					$problemi[] = array(
						'id'                    => $chiave,
						'chiave'                => $chiave,
						'tipo'                  => 'due_lingue',
						'testo'                 => $testo,
						'descrizione'           => $testo,
						'frase'                 => $testo,
						'messaggio'             => $testo,
						'problema'              => $testo,
						'proposta'              => $nome,
						'proposta_correzione'   => $nome,
						'fix'                   => $nome,
						'azioni'                => array(),
					);
				}
			}
		}
	}

	return array_values( $problemi );
}

function mee_lang_controllo_gruppi_html() {
	$problemi = function_exists( 'mee_lang_controllo_gruppi' ) ? mee_lang_controllo_gruppi() : array();
	if ( ! is_array( $problemi ) || empty( $problemi ) ) {
		return '';
	}

	$indirizzo = function_exists( 'admin_url' ) ? admin_url( 'admin-post.php' ) : '';

	ob_start();
	foreach ( $problemi as $problema ) {
		$chiave = isset( $problema['chiave'] ) ? (string) $problema['chiave'] : ( isset( $problema['id'] ) ? (string) $problema['id'] : '' );
		$testo  = '';
		if ( isset( $problema['testo'] ) ) {
			$testo = (string) $problema['testo'];
		} elseif ( isset( $problema['proposta'] ) ) {
			$testo = (string) $problema['proposta'];
		}
		echo '<div class="mee-lang-controllo-gruppo" style="border:1px solid #ccc;padding:10px;margin:10px 0;">';
		echo '<p>' . esc_html( $testo ) . '</p>';
		if ( ! empty( $problema['proposta'] ) && $problema['proposta'] !== $testo ) {
			echo '<p><strong>' . esc_html( (string) $problema['proposta'] ) . '</strong></p>';
		}
		if ( '' !== $indirizzo && '' !== $chiave ) {
			echo '<form method="post" action="' . esc_url( $indirizzo ) . '" style="display:inline-block;margin-right:8px;">';
			echo '<input type="hidden" name="action" value="mee_lang_controllo_gruppi_correggi" />';
			if ( function_exists( 'wp_nonce_field' ) ) {
				wp_nonce_field( 'mee_lang_controllo_gruppi' );
			}
			echo '<input type="hidden" name="mee_lang_controllo_gruppi_chiave" value="' . esc_attr( $chiave ) . '" />';
			echo '<button type="submit" class="button button-primary">' . esc_html__( 'Correggi così', 'mee-lang' ) . '</button>';
			echo '</form>';

			echo '<form method="post" action="' . esc_url( $indirizzo ) . '" style="display:inline-block;">';
			echo '<input type="hidden" name="action" value="mee_lang_controllo_gruppi_dismissa" />';
			if ( function_exists( 'wp_nonce_field' ) ) {
				wp_nonce_field( 'mee_lang_controllo_gruppi' );
			}
			echo '<input type="hidden" name="mee_lang_controllo_gruppi_chiave" value="' . esc_attr( $chiave ) . '" />';
			echo '<button type="submit" class="button">' . esc_html__( 'Lascia com\'è', 'mee-lang' ) . '</button>';
			echo '</form>';
		}
		echo '</div>';
	}

	return (string) ob_get_clean();
}

add_action( 'admin_post_mee_lang_controllo_gruppi_correggi', 'mee_lang_controllo_gruppi_correggi_azione' );
add_action( 'admin_post_mee_lang_controllo_gruppi_dismissa', 'mee_lang_controllo_gruppi_dismissa_azione' );

if ( ! function_exists( 'mee_lang_controllo_gruppi_correggi_azione' ) ) {
	function mee_lang_controllo_gruppi_correggi_azione() {
		if ( function_exists( 'check_admin_referer' ) ) {
			check_admin_referer( 'mee_lang_controllo_gruppi' );
		}
		if ( function_exists( 'current_user_can' ) && ! current_user_can( 'edit_pages' ) ) {
			if ( function_exists( 'wp_die' ) ) {
				wp_die( esc_html__( 'Non hai i permessi per fare questa modifica.', 'mee-lang' ), 403 );
			}
			return;
		}

		$chiave = isset( $_POST['mee_lang_controllo_gruppi_chiave'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_controllo_gruppi_chiave'] ) ) : '';
		mee_lang_controllo_gruppi_applica( $chiave );

		$redirect = function_exists( 'admin_url' ) ? admin_url( 'admin.php?page=mee-lang' ) : '';
		if ( function_exists( 'wp_safe_redirect' ) ) {
			wp_safe_redirect( $redirect );
		}
		exit;
	}
}

/**
 * Applica la proposta di raggruppamento: ogni pagina lascia il gruppo sbagliato e si collega alla
 * nuova base con la sua lingua, riusando mee_lang_scollega() e mee_lang_collega().
 *
 * @param string $chiave La chiave del problema.
 * @return int Quante pagine collegate.
 */
if ( ! function_exists( 'mee_lang_controllo_gruppi_applica' ) ) {
	function mee_lang_controllo_gruppi_applica( $chiave ) {
		$fatte = 0;
		foreach ( mee_lang_controllo_gruppi() as $problema ) {
			if ( ( $problema['chiave'] ?? '' ) !== $chiave || empty( $problema['applica'] ) ) {
				continue;
			}
			$base = (int) $problema['applica']['base'];
			foreach ( (array) $problema['applica']['membri'] as $id => $lingua ) {
				mee_lang_scollega( (int) $id );
				if ( mee_lang_collega( $base, (int) $id, (string) $lingua ) ) {
					++$fatte;
				}
			}
		}
		return $fatte;
	}
}

if ( ! function_exists( 'mee_lang_controllo_gruppi_dismissa_azione' ) ) {
	function mee_lang_controllo_gruppi_dismissa_azione() {
		if ( function_exists( 'check_admin_referer' ) ) {
			check_admin_referer( 'mee_lang_controllo_gruppi' );
		}
		if ( function_exists( 'current_user_can' ) && ! current_user_can( 'edit_pages' ) ) {
			if ( function_exists( 'wp_die' ) ) {
				wp_die( esc_html__( 'Non hai i permessi per fare questa modifica.', 'mee-lang' ), 403 );
			}
			return;
		}
		$chiave = isset( $_POST['mee_lang_controllo_gruppi_chiave'] ) ? sanitize_text_field( wp_unslash( $_POST['mee_lang_controllo_gruppi_chiave'] ) ) : '';
		if ( '' !== $chiave ) {
			$dismissati = mee_lang_controllo_gruppi_dismissed();
			if ( ! in_array( $chiave, $dismissati, true ) ) {
				$dismissati[] = $chiave;
			}
			update_option( 'mee_lang_controllo_gruppi_dismissed', $dismissati );
		}
		$redirect = function_exists( 'admin_url' ) ? admin_url( 'admin.php?page=mee-lang' ) : '';
		if ( function_exists( 'wp_safe_redirect' ) ) {
			wp_safe_redirect( $redirect );
		}
		exit;
	}
}
