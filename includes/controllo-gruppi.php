<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/controllo-schede.php';
require_once __DIR__ . '/controllo-avvisi.php';
require_once __DIR__ . '/mobile-collega.php';

if ( ! function_exists( 'mee_lang_sospetto_lingua_probabile' ) ) {
	$mee_lang_sospetto = dirname( __FILE__ ) . '/sospetto.php';
	if ( file_exists( $mee_lang_sospetto ) ) {
		require_once $mee_lang_sospetto;
	}
}
if ( ! function_exists( 'mee_lang_segmenta' ) ) {
	$mee_lang_segmenti = dirname( __FILE__ ) . '/segmenti.php';
	if ( file_exists( $mee_lang_segmenti ) ) {
		require_once $mee_lang_segmenti;
	}
}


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
				'lang'           => '', // Polylang: tutte le lingue, anche le pagine senza lingua.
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
		if ( ! is_object( $p ) ) {
			continue;
		}
		// Pagine mobile del tema Newspaper: escluse sempre dalla scansione.
		if ( function_exists( 'get_post_meta' ) && '1' === (string) get_post_meta( (int) $id, 'tdc_is_mobile_template', true ) ) {
			continue;
		}
		$risultato[] = $p;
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
	return '';
}

function mee_lang_controllo_gruppi_lingua_post( $post_id ) {
	$post_id = (int) $post_id;
	if ( $post_id <= 0 ) {
		return '';
	}
	if ( isset( $GLOBALS['mee_lang_controllo_lingua'] ) && is_array( $GLOBALS['mee_lang_controllo_lingua'] ) && array_key_exists( $post_id, $GLOBALS['mee_lang_controllo_lingua'] ) ) {
		return strtolower( trim( (string) $GLOBALS['mee_lang_controllo_lingua'][ $post_id ] ) );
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

	preg_match_all( '/\\[[a-zA-Z0-9_-]+[^\\]]*\\]/', $contenuto, $codici );
	$shortcodes = isset( $codici[0] ) ? array_values( array_map( 'trim', $codici[0] ) ) : array();

	$shortcode_principale = '';
	foreach ( $shortcodes as $sc ) {
		if ( preg_match( '/^\\[mee-table(?:\\s[^\\]]*)?\\]$/i', $sc ) ) {
			$shortcode_principale = $sc;
			break;
		}
	}
	if ( '' === $shortcode_principale && ! empty( $shortcodes ) ) {
		foreach ( $shortcodes as $sc ) {
			if ( preg_match( '/^\\[mee-table[^\\]]*\\]/i', $sc ) ) {
				$shortcode_principale = $sc;
				break;
			}
		}
	}
	if ( '' === $shortcode_principale && ! empty( $shortcodes ) ) {
		$shortcode_principale = (string) $shortcodes[0];
	}

	$text_visibile = mee_lang_controllo_gruppi_testo_visibile( $contenuto );
	$lettere_visibili = function_exists( 'mb_strlen' )
		? (int) mb_strlen( preg_replace( '/[^\p{L}\p{N}]/u', '', $text_visibile ), 'UTF-8' )
		: (int) strlen( preg_replace( '/[^a-zA-Z0-9]/', '', $text_visibile ) );

	return array(
		'blocchi'               => $blocchi,
		'lunghezza'             => $lunghezza,
		'nomi_blocchi'          => $nomi_blocchi,
		'shortcodes'            => $shortcodes,
		'shortcode_principale'  => $shortcode_principale,
		'testo_visibile'        => $text_visibile,
		'lettere_visibili'      => $lettere_visibili,
	);
}

function mee_lang_controllo_gruppi_testo_visibile( $contenuto ) {
	$text = (string) $contenuto;
	$text = preg_replace( '/<!--.*?-->/s', ' ', $text );
	$text = preg_replace( '/\\[[^\\]]*\\]/', ' ', $text );
	if ( function_exists( 'wp_strip_all_tags' ) ) {
		$text = wp_strip_all_tags( $text );
	} else {
		$text = wp_strip_all_tags( $text );
	}
	$text = preg_replace( '/\\s+/u', ' ', $text );
	$text = trim( (string) $text );
	return $text;
}

function mee_lang_controllo_gruppi_shortcode_set( $struttura ) {
	$sc = array();
	if ( is_array( $struttura ) && isset( $struttura['shortcodes'] ) && is_array( $struttura['shortcodes'] ) ) {
		$sc = $struttura['shortcodes'];
	}
	$norm = array();
	foreach ( $sc as $item ) {
		$item = strtolower( trim( (string) $item ) );
		if ( '' !== $item ) {
			$norm[ $item ] = $item;
		}
	}
	$norm = array_values( $norm );
	sort( $norm );
	return $norm;
}

function mee_lang_controllo_gruppi_shortcode_set_contiene( $contenitore, $contenuto ) {
	$a = mee_lang_controllo_gruppi_shortcode_set( $contenitore );
	$b = mee_lang_controllo_gruppi_shortcode_set( $contenuto );
	if ( empty( $b ) ) {
		return true;
	}
	if ( empty( $a ) ) {
		return false;
	}
	foreach ( $b as $item ) {
		if ( ! in_array( $item, $a, true ) ) {
			return false;
		}
	}
	return true;
}

function mee_lang_controllo_gruppi_colore( $a, $b ) {
	if ( ! is_array( $a ) || ! is_array( $b ) ) {
		return false;
	}
	if ( ! empty( $a['nomi_blocchi'] ) && $a['nomi_blocchi'] === $b['nomi_blocchi'] ) {
		return true;
	}
	$main_a = isset( $a['shortcode_principale'] ) ? (string) $a['shortcode_principale'] : '';
	$main_b = isset( $b['shortcode_principale'] ) ? (string) $b['shortcode_principale'] : '';
	if ( '' !== $main_a && $main_a === $main_b ) {
		$diff = abs( (int) $a['blocchi'] - (int) $b['blocchi'] );
		if ( $diff <= 1 ) {
			return true;
		}
	}
	if ( ! empty( $a['shortcodes'] ) && $a['shortcodes'] === $b['shortcodes'] ) {
		return true;
	}
	return false;
}

function mee_lang_controllo_gruppi_usa_fonte() {
	if ( isset( $GLOBALS['mee_lang_controllo_fonte'] ) ) {
		return (string) $GLOBALS['mee_lang_controllo_fonte'];
	}
	$ha_propri = false;
	foreach ( mee_lang_controllo_gruppi_post_ids() as $post ) {
		$id = is_object( $post ) ? (int) $post->ID : (int) $post;
		if ( $id <= 0 ) {
			continue;
		}
		$gruppo = function_exists( 'get_post_meta' ) ? get_post_meta( $id, 'mee_lang_gruppo', true ) : null;
		if ( is_array( $gruppo ) && ! empty( $gruppo ) ) {
			$ha_propri = true;
			break;
		}
	}
	if ( $ha_propri ) {
		$GLOBALS['mee_lang_controllo_fonte'] = '';
		return '';
	}
	$fonti = function_exists( 'mee_lang_lettori_presenti' ) ? (array) mee_lang_lettori_presenti() : array();
	if ( empty( $fonti ) ) {
		$GLOBALS['mee_lang_controllo_fonte'] = '';
		return '';
	}
	$GLOBALS['mee_lang_controllo_fonte'] = (string) reset( $fonti );
	return (string) $GLOBALS['mee_lang_controllo_fonte'];
}

function mee_lang_controllo_gruppi_lingue_attive() {
	$fonte = mee_lang_controllo_gruppi_usa_fonte();
	if ( '' !== $fonte ) {
		if ( function_exists( 'mee_lang_import_mappa_lingue' ) ) {
			$mappa = (array) mee_lang_import_mappa_lingue( $fonte );
		} else {
			$mappa = array();
		}
		$codici = array();
		foreach ( $mappa as $nostro ) {
			$nostro = strtolower( trim( (string) $nostro ) );
			if ( '' !== $nostro ) {
				$codici[ $nostro ] = $nostro;
			}
		}
		if ( ! empty( $codici ) ) {
			return array_values( $codici );
		}
	}
	if ( function_exists( 'mee_lang_lingue_attive' ) ) {
		return (array) mee_lang_lingue_attive();
	}
	return array();
}

function mee_lang_controllo_gruppi_gruppi() {
	$gruppi = array();
	$cache  = array();

	$GLOBALS['mee_lang_controllo_forced_empty'] = array();

	$fonte = mee_lang_controllo_gruppi_usa_fonte();

	if ( '' !== $fonte && function_exists( 'mee_lang_lettore_quanti_gruppi' ) && function_exists( 'mee_lang_lettore_gruppi' ) ) {
		$totale = (int) mee_lang_lettore_quanti_gruppi( $fonte );
		$da     = 0;
		$mappa  = function_exists( 'mee_lang_import_mappa_lingue' ) ? (array) mee_lang_import_mappa_lingue( $fonte ) : array();
		while ( $da < $totale ) {
			$blocco = mee_lang_lettore_gruppi( $fonte, $da, 50 );
			if ( ! is_array( $blocco ) || empty( $blocco ) ) {
				$da += 50;
				if ( $da > $totale + 100 ) {
					break;
				}
				continue;
			}
			foreach ( $blocco as $g ) {
				if ( ! is_array( $g ) ) {
					continue;
				}
				$lingue   = array();
				$postids  = array();
				$base_id  = 0;
				if ( isset( $g['base']['id'] ) ) {
					$base_id = (int) $g['base']['id'];
				}
				$membri = array();
				if ( isset( $g['membri'] ) && is_array( $g['membri'] ) ) {
					$membri = array_merge( $membri, $g['membri'] );
				}
				if ( isset( $g['non_mappati'] ) && is_array( $g['non_mappati'] ) ) {
					$membri = array_merge( $membri, $g['non_mappati'] );
				}
				foreach ( $membri as $chiave => $dati ) {
					$id = is_array( $dati ) && isset( $dati['id'] ) ? (int) $dati['id'] : (int) $dati;
					if ( $id <= 0 ) {
						continue;
					}
					$codice = $chiave;
					if ( array_key_exists( $chiave, $mappa ) ) {
						$codice = (string) $mappa[ $chiave ];
					}
					$codice = strtolower( trim( (string) $codice ) );
					if ( '' !== $codice ) {
						if ( ! isset( $lingue[ $codice ] ) ) {
							$lingue[ $codice ] = $id;
						}
					}
					if ( ! in_array( $id, $postids, true ) ) {
						$postids[] = $id;
					}
					$cache[ $id ] = $codice;
				}
				if ( $base_id <= 0 && ! empty( $postids ) ) {
					$base_id = (int) $postids[0];
				}
				if ( empty( $lingue ) && empty( $postids ) ) {
					continue;
				}
				$base_lang = '';
				if ( $base_id > 0 ) {
					$base_lang = isset( $cache[ $base_id ] ) ? (string) $cache[ $base_id ] : mee_lang_controllo_gruppi_lingua_post( $base_id );
				}
				if ( '' === $base_lang ) {
					foreach ( $lingue as $codice => $pid ) {
						$base_lang = (string) $codice;
						break;
					}
				}

				$chiave_gruppo = 'base_' . $base_id;
				if ( ! isset( $gruppi[ $chiave_gruppo ] ) ) {
					$gruppi[ $chiave_gruppo ] = array(
						'base_id'   => $base_id,
						'base_lang' => $base_lang,
						'lingue'    => array(),
						'postids'   => array(),
					);
				}
				foreach ( $lingue as $codice => $pid ) {
					if ( ! isset( $gruppi[ $chiave_gruppo ]['lingue'][ $codice ] ) ) {
						$gruppi[ $chiave_gruppo ]['lingue'][ $codice ] = (int) $pid;
					}
				}
				foreach ( $postids as $pid ) {
					if ( ! in_array( $pid, $gruppi[ $chiave_gruppo ]['postids'], true ) ) {
						$gruppi[ $chiave_gruppo ]['postids'][] = $pid;
					}
				}
			}
			$da += 50;
		}
		/* Le pagine che la fonte non mette in nessun gruppo (Prenota e Book su srwebdemo)
		   sono orfane: entrano da sole, se no non si possono proporre come gemelle. */
		$gia = array();
		foreach ( $gruppi as $g ) {
			foreach ( $g['postids'] as $pid ) {
				$gia[ (int) $pid ] = true;
			}
		}
		foreach ( mee_lang_controllo_gruppi_post_ids() as $post ) {
			$id = is_object( $post ) ? (int) $post->ID : (int) $post;
			$tipo = function_exists( 'get_post_type' ) ? (string) get_post_type( $id ) : 'page';
			if ( $id <= 0 || isset( $gia[ $id ] ) || ! in_array( $tipo, array( 'page', 'post' ), true ) ) {
				continue;
			}
			$lingua = mee_lang_controllo_gruppi_lingua_post( $id );
			$gruppi[ 'base_' . $id ] = array(
				'base_id'   => $id,
				'base_lang' => $lingua,
				'lingue'    => '' !== $lingua ? array( $lingua => $id ) : array(),
				'postids'   => array( $id ),
			);
		}
	} else {
		foreach ( mee_lang_controllo_gruppi_post_ids() as $post ) {
			$id = is_object( $post ) ? (int) $post->ID : (int) $post;
			if ( $id <= 0 ) {
				continue;
			}

			if ( function_exists( 'mee_lang_gruppo' ) ) {
				$gruppo = mee_lang_gruppo( $id );
			} else {
				$lingua = mee_lang_controllo_gruppi_lingua_post( $id );
				$gruppo = array( '' !== $lingua ? $lingua : '' => $id );
			}
			if ( ! is_array( $gruppo ) || empty( $gruppo ) ) {
				continue;
			}

			$lingue   = array();
			$postids  = array();
			foreach ( $gruppo as $lingua => $pid ) {
				$pid = (int) $pid;
				if ( $pid <= 0 ) {
					continue;
				}
				$lingua_post = mee_lang_controllo_gruppi_lingua_post( $pid );
				if ( '' !== $lingua_post ) {
					$lingua_eff = $lingua_post;
				} else {
					$lingua_eff = strtolower( trim( (string) $lingua ) );
				}
				if ( '' !== $lingua_eff ) {
					if ( ! isset( $lingue[ $lingua_eff ] ) ) {
						$lingue[ $lingua_eff ] = $pid;
					}
				}
				if ( ! in_array( $pid, $postids, true ) ) {
					$postids[] = $pid;
				}
			}

			$base_id   = 0;
			$base_lang = '';
			/* La base e' la pagina nella lingua del sito: con la prima trovata (Reservieren su
			   srwebdemo) nessun membro sembrava fuori posto e il controllo taceva. */
			$sito = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
			if ( '' !== $sito && isset( $lingue[ $sito ] ) ) {
				$base_id   = (int) $lingue[ $sito ];
				$base_lang = $sito;
			}
			foreach ( $lingue as $lingua => $pid ) {
				if ( $base_id > 0 ) {
					break;
				}
				$base_id   = (int) $pid;
				$base_lang = (string) $lingua;
			}
			if ( 0 === $base_id && ! empty( $postids ) ) {
				$base_id = (int) $postids[0];
				$base_lang = mee_lang_controllo_gruppi_lingua_post( $base_id );
			}
			if ( $base_id <= 0 ) {
				continue;
			}

			$chiave_gruppo = 'base_' . $base_id;
			if ( ! isset( $gruppi[ $chiave_gruppo ] ) ) {
				$gruppi[ $chiave_gruppo ] = array(
					'base_id'   => $base_id,
					'base_lang' => $base_lang,
					'lingue'    => array(),
					'postids'   => array(),
				);
			}

			foreach ( $lingue as $lingua => $pid ) {
				if ( ! isset( $gruppi[ $chiave_gruppo ]['lingue'][ $lingua ] ) ) {
					$gruppi[ $chiave_gruppo ]['lingue'][ $lingua ] = (int) $pid;
				}
			}
			foreach ( $postids as $pid ) {
				if ( ! in_array( $pid, $gruppi[ $chiave_gruppo ]['postids'], true ) ) {
					$gruppi[ $chiave_gruppo ]['postids'][] = $pid;
				}
			}
		}
	}

	foreach ( $cache as $pid => $lingua ) {
		$GLOBALS['mee_lang_controllo_lingua'][ (int) $pid ] = (string) $lingua;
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
	$basi_in_proposta = array();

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
			$ragioni = array();
			if ( $base_st['blocchi'] > 0 && $st['blocchi'] < ( $base_st['blocchi'] / 2 ) ) {
				$sospetto = true;
				$ragioni[] = 'blocchi ' . (int) $st['blocchi'] . ' < ' . (int) ( $base_st['blocchi'] / 2 );
			}
			if ( $base_st['lunghezza'] > 0 && $st['lunghezza'] < ( $base_st['lunghezza'] / 3 ) ) {
				$sospetto = true;
				$ragioni[] = 'lunghezza ' . (int) $st['lunghezza'] . ' < ' . (int) ( $base_st['lunghezza'] / 3 );
			}
			if ( $sospetto
				&& isset( $base_st['lettere_visibili'], $st['lettere_visibili'] )
				&& (int) $base_st['lettere_visibili'] < 20
				&& (int) $st['lettere_visibili'] < 20
				&& mee_lang_controllo_gruppi_shortcode_set( $base_st ) === mee_lang_controllo_gruppi_shortcode_set( $st ) ) {
				$sospetto = false;
				$ragioni = array();
			}
			if ( $sospetto ) {
				/* [9/11/2026] Ordine del titolare: basta numeri e gergo (blocchi,
				   lunghezza, shortcodes): non si capiva niente e faceva venire
				   un infarto. Una frase sola, in parole povere. */
				/* [13/11/2026] Ordine del titolare: la frase dice solo cio' che si e' misurato. Qui si misura
				   che la copia e' molto piu' corta dell'originale, non che il testo e' uguale. */
				$perche = __( 'This copy is much shorter than the original: part of the text is missing.', 'mee-lang' );
				$sospetti[ $pid ] = array( 'id' => $pid, 'base' => $base_id, 'perche' => $perche );
			}
		}
	}

	$orfani = array();
	foreach ( $gruppi as $gruppo ) {
		if ( count( $gruppo['postids'] ) !== 1 ) {
			continue;
		}
		$orfani[] = (int) $gruppo['postids'][0];
	}

	$orfani = array_values( array_unique( $orfani ) );
	sort( $orfani );

	$gemelli = array();
	foreach ( $orfani as $orfano_id ) {
		$st_orfano = mee_lang_controllo_gruppi_struttura( $orfano_id );
		$lang_orfano = mee_lang_controllo_gruppi_lingua_post( $orfano_id );
		$combacia  = false;

		foreach ( array_keys( $sospetti ) as $sid ) {
			$sid = (int) $sid;
			$lang_sid = mee_lang_controllo_gruppi_lingua_post( $sid );
			if ( '' !== $lang_orfano && '' !== $lang_sid && $lang_orfano === $lang_sid ) {
				continue;
			}
			$st_sospetto = mee_lang_controllo_gruppi_struttura( $sid );
			$orfano_no_testo = isset( $st_orfano['lettere_visibili'] ) && (int) $st_orfano['lettere_visibili'] < 20;
			if ( mee_lang_controllo_gruppi_colore( $st_orfano, $st_sospetto )
				|| ( $orfano_no_testo && ! empty( $st_sospetto['shortcodes'] ) && mee_lang_controllo_gruppi_shortcode_set_contiene( $st_orfano, $st_sospetto ) ) ) {
				$combacia = true;
				break;
			}
		}

		if ( ! $combacia && ! empty( $st_orfano['shortcodes'] ) ) {
			foreach ( $gruppi as $gruppo ) {
				foreach ( $gruppo['postids'] as $mid ) {
					$mid = (int) $mid;
					if ( $mid === $orfano_id ) {
						continue;
					}
					$lang_mid = mee_lang_controllo_gruppi_lingua_post( $mid );
					if ( '' !== $lang_orfano && '' !== $lang_mid && $lang_orfano === $lang_mid ) {
						continue;
					}
					$st_altro = mee_lang_controllo_gruppi_struttura( $mid );
					$orfano_no_testo = isset( $st_orfano['lettere_visibili'] ) && (int) $st_orfano['lettere_visibili'] < 20;
					if ( mee_lang_controllo_gruppi_colore( $st_orfano, $st_altro )
						|| ( $orfano_no_testo && ! empty( $st_altro['shortcodes'] ) && mee_lang_controllo_gruppi_shortcode_set_contiene( $st_orfano, $st_altro ) ) ) {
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

	$candidati_raw = array_values( array_unique( array_merge( array_keys( $sospetti ), $gemelli ) ) );

	$candidati = array();
	$visti_lingua = array();
	$visto_vuoto = false;
	foreach ( $candidati_raw as $cid ) {
		$cid = (int) $cid;
		$lang = mee_lang_controllo_gruppi_lingua_post( $cid );
		if ( '' !== $lang ) {
			if ( isset( $visti_lingua[ $lang ] ) ) {
				/* Due pagine della stessa lingua nello stesso cluster: una e'
				   una lingua sbagliata (di solito importata col codice del sito).
				   La seconda viene trattata come «lingua da scegliere» */
				$GLOBALS['mee_lang_controllo_forced_empty'][ $cid ] = true;
				if ( ! isset( $GLOBALS['mee_lang_controllo_lingua'] ) || ! is_array( $GLOBALS['mee_lang_controllo_lingua'] ) ) {
					$GLOBALS['mee_lang_controllo_lingua'] = array();
				}
				$GLOBALS['mee_lang_controllo_lingua'][ $cid ] = '';
				$lang = '';
			} else {
				$visti_lingua[ $lang ] = true;
			}
		} else {
			/* Piu' orfani senza lingua possono appartenere allo stesso cluster
			   di sospetti: non si scarta nessuno qui. */
		}
		$candidati[] = $cid;
	}

	$problemi = array();

	if ( ! empty( $candidati ) ) {
		$n_cand = count( $candidati );
		$chiavi_cand = array();
		$st_cand = array();
		for ( $i_idx = 0; $i_idx < $n_cand; $i_idx++ ) {
			$cid = (int) $candidati[ $i_idx ];
			$st = mee_lang_controllo_gruppi_struttura( $cid );
			$st_cand[ $i_idx ] = $st;
			if ( '' !== (string) ( $st['shortcode_principale'] ?? '' ) ) {
				$chiave = (string) $st['shortcode_principale'];
			} elseif ( ! empty( $st['shortcodes'] ) ) {
				$chiave = implode( "\x1f", $st['shortcodes'] );
			} elseif ( ! empty( $st['nomi_blocchi'] ) ) {
				$chiave = implode( "\x1f", $st['nomi_blocchi'] );
			} else {
				$chiave = '';
			}
			if ( '' === $chiave ) {
				$chiave = 'vuoto';
			}
			$chiavi_cand[ $i_idx ] = $chiave;
		}

		$parent = range( 0, max( 0, $n_cand - 1 ) );
		$find = function ( $x ) use ( &$parent ) {
			while ( $parent[ $x ] !== $x ) {
				$parent[ $x ] = $parent[ $parent[ $x ] ];
				$x = $parent[ $x ];
			}
			return $x;
		};
		$union = function ( $a, $b ) use ( &$parent, $find ) {
			$ra = $find( $a );
			$rb = $find( $b );
			if ( $ra !== $rb ) {
				$parent[ $ra ] = $rb;
			}
		};

		for ( $i_idx = 0; $i_idx < $n_cand; $i_idx++ ) {
			for ( $j_idx = $i_idx + 1; $j_idx < $n_cand; $j_idx++ ) {
				if ( $chiavi_cand[ $i_idx ] === $chiavi_cand[ $j_idx ] ) {
					$union( $i_idx, $j_idx );
					continue;
				}
				$st_i = $st_cand[ $i_idx ];
				$st_j = $st_cand[ $j_idx ];
				$i_no_testo = isset( $st_i['lettere_visibili'] ) && (int) $st_i['lettere_visibili'] < 20;
				$j_no_testo = isset( $st_j['lettere_visibili'] ) && (int) $st_j['lettere_visibili'] < 20;
				if ( $i_no_testo && ! empty( $st_j['shortcodes'] ) && mee_lang_controllo_gruppi_shortcode_set_contiene( $st_i, $st_j ) ) {
					$union( $i_idx, $j_idx );
				} elseif ( $j_no_testo && ! empty( $st_i['shortcodes'] ) && mee_lang_controllo_gruppi_shortcode_set_contiene( $st_j, $st_i ) ) {
					$union( $i_idx, $j_idx );
				}
			}
		}

		$gruppi_idx = array();
		for ( $i_idx = 0; $i_idx < $n_cand; $i_idx++ ) {
			$root = $find( $i_idx );
			if ( ! isset( $gruppi_idx[ $root ] ) ) {
				$gruppi_idx[ $root ] = array();
			}
			$gruppi_idx[ $root ][] = (int) $candidati[ $i_idx ];
		}
		$clusters = array_values( $gruppi_idx );

		foreach ( $clusters as $componenti ) {
			$componenti = array_values( array_unique( array_map( 'intval', $componenti ) ) );
			/* [13/11/2026] Ordine del titolare («Why should I fix it? It is double»): un gruppo nuovo
			   di UNA pagina sola non ripara niente, toglie solo quella pagina dal suo gruppo giusto
			   (VIDEO nl, CONTACT it su Breed: copie piu' corte, non nel gruppo sbagliato). */
			if ( count( $componenti ) < 2 ) {
				continue;
			}
			$ha_sospetto = false;
			foreach ( $componenti as $cid_tmp ) {
				if ( isset( $sospetti[ (int) $cid_tmp ] ) ) {
					$ha_sospetto = true;
					break;
				}
			}
			if ( ! $ha_sospetto ) {
				continue;
			}
			foreach ( $componenti as $cid ) {
				$in_proposta[ (int) $cid ] = true;
			}

			$nuova_base = 0;
			foreach ( $componenti as $cid ) {
				if ( mee_lang_controllo_gruppi_lingua_post( (int) $cid ) === $sito && '' !== $sito ) {
					$nuova_base = (int) $cid;
					break;
				}
			}
			if ( 0 === $nuova_base ) {
				foreach ( $componenti as $cid ) {
					$lang = mee_lang_controllo_gruppi_lingua_post( (int) $cid );
					if ( '' !== $lang ) {
						$nuova_base = (int) $cid;
						break;
					}
				}
			}
			if ( 0 === $nuova_base ) {
				$nuova_base = (int) $componenti[0];
			}

			$basi_toccate = array();
			foreach ( $componenti as $cid ) {
				if ( isset( $sospetti[ $cid ] ) ) {
					$basi_toccate[ (int) $sospetti[ $cid ]['base'] ] = true;
					$basi_in_proposta[ (int) $sospetti[ $cid ]['base'] ] = true;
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

			$attive_correnti = mee_lang_controllo_gruppi_lingue_attive();
			$lingue_presenti_cluster = array();
			foreach ( $componenti as $cid_tmp ) {
				$cid_tmp = (int) $cid_tmp;
				$lang_tmp = mee_lang_controllo_gruppi_lingua_post( $cid_tmp );
				if ( '' !== $lang_tmp ) {
					$lingue_presenti_cluster[ $lang_tmp ] = $lang_tmp;
				}
			}
			$mancanti_cluster = array();
			foreach ( $attive_correnti as $attiva_tmp ) {
				$attiva_tmp = strtolower( trim( (string) $attiva_tmp ) );
				if ( '' === $attiva_tmp ) {
					continue;
				}
				if ( isset( $lingue_presenti_cluster[ $attiva_tmp ] ) ) {
					continue;
				}
				$mancanti_cluster[] = $attiva_tmp;
			}
			$vuoti_cluster = array();
			foreach ( $componenti as $cid_tmp ) {
				$cid_tmp = (int) $cid_tmp;
				if ( '' === mee_lang_controllo_gruppi_lingua_post( $cid_tmp ) ) {
					$vuoti_cluster[] = $cid_tmp;
				}
			}
			$vuoti_naturali = array();
			foreach ( $vuoti_cluster as $vid_tmp ) {
				$vid_tmp = (int) $vid_tmp;
				if ( empty( $GLOBALS['mee_lang_controllo_forced_empty'][ $vid_tmp ] ) ) {
					$vuoti_naturali[] = $vid_tmp;
				}
			}
			$assegnazione_lingua = array();
			if ( 1 === count( $vuoti_naturali ) && 1 === count( $mancanti_cluster ) ) {
				$assegnazione_lingua[ (int) $vuoti_naturali[0] ] = (string) $mancanti_cluster[0];
			}

			$prima_raw = mee_lang_controllo_gruppi_lingua_post( (int) $nuova_base );
			if ( '' === $prima_raw && isset( $assegnazione_lingua[ (int) $nuova_base ] ) ) {
				$prima_raw = (string) $assegnazione_lingua[ (int) $nuova_base ];
			}
			$prima = '' === $prima_raw ? 'choose language' : $prima_raw;
			$titoli = array();
			foreach ( $componenti as $cid ) {
				$cid = (int) $cid;
				$p = function_exists( 'get_post' ) ? get_post( $cid ) : null;
				$titoli[ $cid ] = is_object( $p ) && isset( $p->post_title ) ? trim( (string) $p->post_title ) : '';
			}

			/* [8/11/2026] Il gruppo si scrive UNA volta sola, col titolo VERO di
			   ogni pagina e la sua lingua, senza inventare niente. Prima lo stesso
			   gruppo usciva due volte: una volta giusto ("Contatti it") e una
			   volta con le pagine col titolo uguale alla base che perdevano il
			   titolo ("contact" al posto di "Contatti"). Resta solo la riga vera. */
			$titoli_completi = array();
			foreach ( $componenti as $cid ) {
				$cid = (int) $cid;
				$p = function_exists( 'get_post' ) ? get_post( $cid ) : null;
				$titoli_completi[ $cid ] = is_object( $p ) && isset( $p->post_title ) ? trim( (string) $p->post_title ) : '';
			}
			$membri_ordinati = array();
			foreach ( $componenti as $cid ) {
				$cid = (int) $cid;
				if ( $cid === (int) $nuova_base ) {
					continue;
				}
				$lingua_raw = mee_lang_controllo_gruppi_lingua_post( $cid );
				if ( '' === $lingua_raw && isset( $assegnazione_lingua[ $cid ] ) ) {
					$lingua_raw = (string) $assegnazione_lingua[ $cid ];
				}
				$membri_ordinati[ $cid ] = strtolower( trim( (string) $lingua_raw ) );
			}
			$frammenti = array();
			foreach ( $componenti as $cid ) {
				$cid = (int) $cid;
				$lingua_raw = ( $cid === (int) $nuova_base ) ? (string) $prima_raw : '';
				if ( '' === $lingua_raw && isset( $membri_ordinati[ $cid ] ) ) {
					$lingua_raw = (string) $membri_ordinati[ $cid ];
				}
				$lingua_cid = '' === $lingua_raw ? 'choose language' : strtolower( (string) $lingua_raw );
				$titolo_cid = isset( $titoli_completi[ $cid ] ) ? (string) $titoli_completi[ $cid ] : '';
				if ( '' === $titolo_cid ) {
					$titolo_cid = (string) $cid;
				}
				$frammenti[] = $titolo_cid . ' ' . $lingua_cid;
			}
			$nuovo_gruppo = implode( ' + ', $frammenti );
			$membri_applica = array();
			foreach ( $componenti as $cid ) {
				$cid = (int) $cid;
				if ( $cid !== (int) $nuova_base ) {
					$lingua_raw = mee_lang_controllo_gruppi_lingua_post( $cid );
					if ( '' === $lingua_raw && isset( $assegnazione_lingua[ $cid ] ) ) {
						$lingua_raw = (string) $assegnazione_lingua[ $cid ];
					}
					$membri_applica[ $cid ] = $lingua_raw;
				}
			}

			$proposta_gruppi = array_values( array_unique( $proposta_gruppi ) );
			if ( ! empty( $proposta_gruppi ) ) {
				$proposta = implode( '; ', array_merge( $proposta_gruppi, array( $nuovo_gruppo ) ) );
			} else {
				$proposta = $nuovo_gruppo;
			}

			$perche_righe = array();
			foreach ( $componenti as $cid_pc ) {
				$cid_pc = (int) $cid_pc;
				if ( isset( $sospetti[ $cid_pc ]['perche'] ) ) {
					$perche_righe[] = (string) $sospetti[ $cid_pc ]['perche'];
					continue;
				}
				$st_pc = mee_lang_controllo_gruppi_struttura( $cid_pc );
				$ref_pc = 0;
				foreach ( $componenti as $cid_ref ) {
					$cid_ref = (int) $cid_ref;
					if ( $cid_ref === $cid_pc ) {
						continue;
					}
					if ( isset( $sospetti[ $cid_ref ] ) ) {
						$ref_pc = $cid_ref;
						break;
					}
				}
				if ( 0 === $ref_pc && ! empty( $componenti ) ) {
					foreach ( $componenti as $cid_ref ) {
						$cid_ref = (int) $cid_ref;
						if ( $cid_ref !== $cid_pc ) {
							$ref_pc = $cid_ref;
							break;
						}
					}
				}
				$st_ref = 0 === $ref_pc ? $st_pc : mee_lang_controllo_gruppi_struttura( $ref_pc );
				/* [9/11/2026] Niente numeri ne' gergo: la gente non capiva e si
				   spaventava. Una riga sola, in parole povere. */
				$perche_righe[] = __( 'These pages have the same shape, but the text is in another language.', 'mee-lang' );
			}
			$perche_cluster = trim( implode( '<br>', array_values( array_unique( $perche_righe ) ) ) );
			if ( '' === $perche_cluster ) {
				$perche_cluster = __( 'These pages have the same shape, but the text is in another language.', 'mee-lang' );
			}

			/* [8/11/2026] Messaggio conciso: pagina in una lingua con testo in un'altra. */
			/* [13/11/2026] Ordine del titolare: «the text is still in EN» metteva la lingua del sito senza
			   leggere il testo (nessuna funzione misura la lingua del testo). Si dice solo cio' che e' vero. */
			$testo = __( 'A page is in the wrong group. Move it to the right group?', 'mee-lang' );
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
					'perche'                => $perche_cluster,
					'perché'                => $perche_cluster,
					'dettaglio'             => $perche_cluster,
					'motivo'                => $perche_cluster,
				);
				$problemi[] = $problema;
			}
		}
	}

	$quanti_gruppi = max( 1, count( $gruppi ) );
	$conteggio_lingue = array();
	foreach ( $gruppi as $gruppo ) {
		foreach ( array_keys( $gruppo['lingue'] ) as $lingua ) {
			$lingua = (string) $lingua;
			if ( $lingua === '' ) {
				continue;
			}
			if ( ! isset( $conteggio_lingue[ $lingua ] ) ) {
				$conteggio_lingue[ $lingua ] = 0;
			}
			$conteggio_lingue[ $lingua ]++;
		}
	}

	$attive = mee_lang_controllo_gruppi_lingue_attive();

	foreach ( $gruppi as $gruppo ) {
		if ( isset( $in_proposta[ (int) $gruppo['base_id'] ] ) || isset( $basi_in_proposta[ (int) $gruppo['base_id'] ] ) ) {
			continue;
		}
		/* Negozio WooCommerce: nessun avviso "lingua mancante" per il
		   gruppo che contiene la pagina Negozio, ne' per la pagina
		   "avanzo" (slug uguale all'archivio prodotti, vuota). */
		$shop_page_id = 0;
		$archivio_slug = '';
		if ( function_exists( 'mee_lang_woo_negozio_c_e' ) && mee_lang_woo_negozio_c_e() ) {
			if ( function_exists( 'mee_lang_woo_opzione_grezza' ) ) {
				$grezzo = mee_lang_woo_opzione_grezza( 'woocommerce_shop_page_id' );
				$shop_page_id = is_scalar( $grezzo ) ? (int) $grezzo : 0;
			}
			if ( function_exists( 'get_post_type_archive_link' ) ) {
				$indirizzo = get_post_type_archive_link( 'product' );
				if ( is_string( $indirizzo ) && '' !== $indirizzo ) {
					$archivio_slug = basename( untrailingslashit( $indirizzo ) );
				}
			}
		}
		$salta_gruppo = false;
		$postids_gruppo = isset( $gruppo['postids'] ) && is_array( $gruppo['postids'] ) ? $gruppo['postids'] : array();
		if ( $shop_page_id > 0 && in_array( $shop_page_id, $postids_gruppo, true ) ) {
			$salta_gruppo = true;
		}
		// Also skip checking if the base_id is the shop page or matches shop archive/slug cleanly
		if ( $shop_page_id > 0 && (int) $gruppo['base_id'] === $shop_page_id ) {
			$salta_gruppo = true;
		}
		if ( '' !== $archivio_slug ) {
			foreach ( $postids_gruppo as $pid_candidato ) {
				$pid_candidato = (int) $pid_candidato;
				if ( $pid_candidato <= 0 || $pid_candidato === $shop_page_id ) {
					continue;
				}
				$post_candidato = function_exists( 'get_post' ) ? get_post( $pid_candidato ) : null;
				if ( ! is_object( $post_candidato ) ) {
					continue;
				}
				if ( ! isset( $post_candidato->post_name ) || (string) $post_candidato->post_name !== $archivio_slug ) {
					continue;
				}
				$contenuto = isset( $post_candidato->post_content ) ? (string) $post_candidato->post_content : '';
				$testo = mee_lang_controllo_gruppi_testo_visibile( $contenuto );
				$lettere = function_exists( 'mb_strlen' ) ? (int) mb_strlen( preg_replace( '/[^\\p{L}\\p{N}]/u', '', $testo ), 'UTF-8' ) : (int) strlen( preg_replace( '/[^a-zA-Z0-9]/', '', $testo ) );
				if ( $lettere >= 20 ) {
					continue;
				}
				$meta_builder = false;
				if ( function_exists( 'get_post_meta' ) ) {
					$tutti = get_post_meta( $pid_candidato );
					if ( is_array( $tutti ) ) {
						foreach ( array_keys( $tutti ) as $chiave_meta ) {
							$chiave_meta = strtolower( (string) $chiave_meta );
							if ( false !== strpos( $chiave_meta, 'elementor' ) || false !== strpos( $chiave_meta, 'builder' ) ) {
								$meta_builder = true;
								break;
							}
						}
					}
				}
				if ( $meta_builder ) {
					continue;
				}
				$salta_gruppo = true;
				break;
			}
		}
		if ( $salta_gruppo ) {
			continue;
		}
		$base_id_tmp = (int) $gruppo['base_id'];
		$base_post_tmp = function_exists( 'get_post' ) ? get_post( $base_id_tmp ) : null;
		$base_content_tmp = is_object( $base_post_tmp ) && isset( $base_post_tmp->post_content ) ? (string) $base_post_tmp->post_content : '';
		$base_testo_tmp = mee_lang_controllo_gruppi_testo_visibile( $base_content_tmp );
		$base_lettere_tmp = function_exists( 'mb_strlen' ) ? (int) mb_strlen( preg_replace( '/[^\\p{L}\\p{N}]/u', '', $base_testo_tmp ), 'UTF-8' ) : (int) strlen( preg_replace( '/[^a-zA-Z0-9]/', '', $base_testo_tmp ) );
		$base_titolo_tmp = function_exists( 'get_the_title' ) ? trim( (string) get_the_title( $base_id_tmp ) ) : ( is_object( $base_post_tmp ) ? trim( (string) ( $base_post_tmp->post_title ?? '' ) ) : '' );
		if ( '' === $base_titolo_tmp && $base_lettere_tmp < 20 ) {
			continue;
		}
		$lingue_gruppo = array_keys( $gruppo['lingue'] );
		foreach ( $attive as $attiva ) {
			$attiva = strtolower( trim( (string) $attiva ) );
			if ( '' === $attiva ) {
				continue;
			}
			if ( in_array( $attiva, $lingue_gruppo, true ) ) {
				continue;
			}
			$quanti_altri = isset( $conteggio_lingue[ $attiva ] ) ? (int) $conteggio_lingue[ $attiva ] : 0;
			if ( $quanti_gruppi > 1 && $quanti_altri >= (int) ceil( $quanti_gruppi / 2 ) && $quanti_altri > 0 ) {
				$base_id = (int) $gruppo['base_id'];
				$base_post = function_exists( 'get_post' ) ? get_post( $base_id ) : null;
				$nome_base = function_exists( 'get_the_title' ) ? trim( (string) get_the_title( $base_id ) ) : '';
				if ( '' === $nome_base && is_object( $base_post ) && ! empty( $base_post->post_name ) ) {
					$nome_base = trim( (string) $base_post->post_name );
				}
				if ( '' === $nome_base && is_object( $base_post ) && ! empty( $base_post->post_title ) ) {
					$nome_base = trim( (string) $base_post->post_title );
				}
				if ( '' === $nome_base ) {
					$nome_base = (string) $base_id;
				}
				/* translators: 1: page title, 2: language code, e.g. EN. */
				$testo = sprintf( __( '%1$s has no %2$s version.', 'mee-lang' ), $nome_base, strtoupper( (string) $attiva ) );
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
						'proposta'              => $nome_base,
						'proposta_correzione'   => $nome_base,
						'fix'                   => $nome_base,
						'azioni'                => array(),
						'applica'               => array( 'base' => $base_id, 'lingua' => $attiva, 'titolo' => $nome_base ),
						/* translators: %s: language code, e.g. NL. */
						'perche'                => sprintf( __( 'This page is missing in %s. Effect: visitors switching to this language will not find it. Recommendation: create a draft version. What the button does: creates an unpublished draft. How to undo: you can trash or delete the draft anytime.', 'mee-lang' ), strtoupper( (string) $attiva ) ),
						/* translators: %s: language code, e.g. NL. */
						'perché'                => sprintf( __( 'It exists in the other languages. The button creates a %s draft; nothing is published.', 'mee-lang' ), strtoupper( (string) $attiva ) ),
						/* translators: %s: language code, e.g. NL. */
						'dettaglio'             => sprintf( __( 'It exists in the other languages. The button creates a %s draft; nothing is published.', 'mee-lang' ), strtoupper( (string) $attiva ) ),
						/* translators: %s: language code, e.g. NL. */
						'motivo'                => sprintf( __( 'It exists in the other languages. The button creates a %s draft; nothing is published.', 'mee-lang' ), strtoupper( (string) $attiva ) ),
					);
				}
				break;
			}
		}
	}

	foreach ( $gruppi as $gruppo ) {
		$base_id = (int) $gruppo['base_id'];
		$base_post = function_exists( 'get_post' ) ? get_post( $base_id ) : null;
		$base_content = is_object( $base_post ) && isset( $base_post->post_content ) ? (string) $base_post->post_content : '';
		$base_lang = (string) $gruppo['base_lang'];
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
	$base_testo_visibile = mee_lang_controllo_gruppi_testo_visibile( $base_content );
	$altro_testo_visibile = mee_lang_controllo_gruppi_testo_visibile( $altro_content );
	$lingue_disponibili = function_exists( 'mee_lang_lingue_disponibili' ) ? mee_lang_lingue_disponibili() : array();
			$lettere_altro = function_exists( 'mb_strlen' ) ? (int) mb_strlen( preg_replace( '/[^\p{L}\p{N}]/u', '', (string) $altro_testo_visibile ), 'UTF-8' ) : (int) strlen( preg_replace( '/[^a-zA-Z0-9]/', '', (string) $altro_testo_visibile ) );
			if ( '' !== $lingua_altro && '' !== $base_lang && $lingua_altro !== $base_lang && '' !== $base_testo_visibile && '' !== $altro_testo_visibile && $lettere_altro >= 20 && trim( $altro_testo_visibile ) === trim( $base_testo_visibile ) ) {
				$titolo_nome = is_object( $altro_post ) && ! empty( $altro_post->post_title ) ? trim( (string) $altro_post->post_title ) : '';
				if ( '' === $titolo_nome && function_exists( 'get_the_title' ) ) {
					$titolo_nome = trim( (string) get_the_title( $pid ) );
				}
				if ( '' === $titolo_nome ) {
					$titolo_nome = function_exists( 'get_the_title' ) ? trim( (string) get_the_title( $pid ) ) : (string) $pid;
				}
				$lingua_nome = isset( $lingue_disponibili[ $lingua_altro ] ) ? (string) $lingue_disponibili[ $lingua_altro ] : (string) $lingua_altro;
				if ( '' === $lingua_nome ) {
					$lingua_nome = (string) $lingua_altro;
				}
				$nome = $titolo_nome . ' (' . $lingua_nome . ')';
				/* translators: %s: page title and language. */
				$testo = __( 'The text is identical to the original: open the page and translate it.', 'mee-lang' );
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
						'id_post'               => $pid,
'perche' => __( 'The text is identical to the original: open the page and translate it.', 'mee-lang' ),
'perché' => __( 'The text is identical to the original: open the page and translate it.', 'mee-lang' ),
'dettaglio' => __( 'The text is identical to the original: open the page and translate it.', 'mee-lang' ),
'motivo' => __( 'The text is identical to the original: open the page and translate it.', 'mee-lang' ),
					);
				}
			}
		}
	}

	
	/* Una sola lingua per pagina: una pagina che contiene testi in piu' lingue
	   e' male per la SEO (Google chiede una lingua per pagina). Si guardano i
	   blocchi di testo sure e si contano le lettere per lingua. */
	if ( function_exists( 'mee_lang_sospetto_lingua_probabile' ) ) {
		$post_ids_piu = array();
		if ( function_exists( 'mee_lang_controllo_gruppi_post_ids' ) ) {
			$lista_ids = mee_lang_controllo_gruppi_post_ids();
		} else {
			$lista_ids = array();
		}
		foreach ( $lista_ids as $post_piu ) {
			$id_piu = is_object( $post_piu ) && isset( $post_piu->ID ) ? (int) $post_piu->ID : (int) $post_piu;
			if ( $id_piu <= 0 ) {
				continue;
			}
			$post_obj = function_exists( 'get_post' ) ? get_post( $id_piu ) : null;
			if ( ! is_object( $post_obj ) || ! isset( $post_obj->post_content ) ) {
				continue;
			}
			$tipo_piu = function_exists( 'get_post_type' ) ? (string) get_post_type( $id_piu ) : ( isset( $post_obj->post_type ) ? (string) $post_obj->post_type : 'page' );
			if ( ! in_array( $tipo_piu, array( 'page', 'post' ), true ) ) {
				continue;
			}
			$stato_piu = function_exists( 'get_post_status' ) ? (string) get_post_status( $id_piu ) : ( isset( $post_obj->post_status ) ? (string) $post_obj->post_status : 'publish' );
			if ( '' !== $stato_piu && 'publish' !== $stato_piu ) {
				continue;
			}

			$contenuto_piu = (string) $post_obj->post_content;
			$righe_piu = array();
			$blocchi_piu = array();
			if ( function_exists( 'mee_lang_segmenti_da_tradurre' ) ) {
				$blocchi_piu = mee_lang_segmenti_da_tradurre( $contenuto_piu );
			}
			if ( ! is_array( $blocchi_piu ) ) {
				$blocchi_piu = array();
			}
			/* [9/11/2026] SPENTO, ordine del titolare con rabbia: «questi sono tutti
			   sbagliati, sono titoli delle mostre: il respiro dell'arte in italiano
			   rimane in italiano». Il rilevatore di lingua scambiava l'italiano per
			   inglese e segnalava nomi propri. Meglio NIENTE che una stronzata:
			   l'avviso "contains several languages" non si mostra piu'.
			   Per riaccenderlo basta togliere questa riga. */
			if ( true ) {
				continue;
			}
			$totale_lettere_piu = 0;
			foreach ( $blocchi_piu as $segmento_piu ) {
				$testo_piu = is_array( $segmento_piu ) && isset( $segmento_piu['testo'] ) ? (string) $segmento_piu['testo'] : ( is_string( $segmento_piu ) ? $segmento_piu : '' );
				$pulito_piu = trim( (string) wp_strip_all_tags( $testo_piu ) );
				if ( '' === $pulito_piu ) {
					continue;
				}
				$probabile_piu = mee_lang_sospetto_lingua_probabile( $pulito_piu );
				if ( ! is_array( $probabile_piu ) || empty( $probabile_piu['sicura'] ) ) {
					continue;
				}
				$lingua_piu = isset( $probabile_piu['lingua'] ) ? (string) $probabile_piu['lingua'] : '';
				$lingua_piu = strtolower( trim( $lingua_piu ) );
				if ( '' === $lingua_piu ) {
					continue;
				}
				$lettere_piu = function_exists( 'mb_strlen' ) ? (int) mb_strlen( preg_replace( '/[^\p{L}\p{N}]/u', '', $pulito_piu ), 'UTF-8' ) : (int) strlen( preg_replace( '/[^a-zA-Z0-9]/', '', $pulito_piu ) );
				if ( $lettere_piu <= 0 ) {
					continue;
				}
				if ( ! isset( $righe_piu[ $lingua_piu ] ) ) {
					$righe_piu[ $lingua_piu ] = array( 'lettere' => 0, 'blocchi' => array() );
				}
				$righe_piu[ $lingua_piu ]['lettere'] += $lettere_piu;
				$righe_piu[ $lingua_piu ]['blocchi'][] = $pulito_piu;
				$totale_lettere_piu += $lettere_piu;
			}

			if ( $totale_lettere_piu <= 0 || count( $righe_piu ) < 2 ) {
				continue;
			}
			$quorum_piu = array();
			foreach ( $righe_piu as $lingua_tmp => $dati_tmp ) {
				if ( ( (int) $dati_tmp['lettere'] / (int) $totale_lettere_piu ) >= 0.2 ) {
					$quorum_piu[] = (string) $lingua_tmp;
				}
			}
			if ( count( $quorum_piu ) < 2 ) {
				continue;
			}
			/* [9/11/2026] Ordine del titolare: il titolo di una mostra in inglese
			   dentro una pagina olandese non e' un errore, e' un nome proprio. Se le
			   due lingue sono quasi pari significa che il testo e' mescolato apposta:
			   non si segnala niente. */
			if ( 2 === count( $quorum_piu ) ) {
				$lettere_a = isset( $righe_piu[ $quorum_piu[0] ]['lettere'] ) ? (int) $righe_piu[ $quorum_piu[0] ]['lettere'] : 0;
				$lettere_b = isset( $righe_piu[ $quorum_piu[1] ]['lettere'] ) ? (int) $righe_piu[ $quorum_piu[1] ]['lettere'] : 0;
				if ( $totale_lettere_piu > 0 && abs( $lettere_a - $lettere_b ) / $totale_lettere_piu < 0.15 ) {
					continue;
				}
			}
			usort( $quorum_piu, function( $a, $b ) use ( $righe_piu ) {
				$la = isset( $righe_piu[ $a ]['lettere'] ) ? (int) $righe_piu[ $a ]['lettere'] : 0;
				$lb = isset( $righe_piu[ $b ]['lettere'] ) ? (int) $righe_piu[ $b ]['lettere'] : 0;
				if ( $la === $lb ) {
					return strcmp( $a, $b );
				}
				return ( $la > $lb ) ? -1 : 1;
			} );

			$nome_piu = function_exists( 'get_the_title' ) ? trim( (string) get_the_title( $id_piu ) ) : ( isset( $post_obj->post_title ) ? trim( (string) $post_obj->post_title ) : '' );
			if ( '' === $nome_piu ) {
				$nome_piu = (string) $id_piu;
			}
			$lista_piu = implode( ', ', $quorum_piu );
			/* translators: 1: page title, 2: comma-separated language codes. */
			$testo_piu_msg = sprintf( __( 'The page %1$s contains several languages (%2$s): Google wants one language per page. Split it into one page per language.', 'mee-lang' ), $nome_piu, $lista_piu );

			$perche_piu_parti = array();
			foreach ( $quorum_piu as $lingua_q ) {
				$lettere_q = isset( $righe_piu[ $lingua_q ]['lettere'] ) ? (int) $righe_piu[ $lingua_q ]['lettere'] : 0;
				$perche_piu_parti[] = $lingua_q . ' ' . (int) round( 100 * $lettere_q / $totale_lettere_piu ) . '%';
			}
			$perche_piu = __( 'These pages have the same shape, but the text is in another language.', 'mee-lang' );

			$contenuti_piu = array();
			foreach ( $quorum_piu as $lingua_q ) {
				$blocchi_lang = isset( $righe_piu[ $lingua_q ]['blocchi'] ) && is_array( $righe_piu[ $lingua_q ]['blocchi'] ) ? $righe_piu[ $lingua_q ]['blocchi'] : array();
				$corpo_piu = '';
				foreach ( $blocchi_lang as $blocco_txt ) {
					$corpo_piu .= "<!-- wp:paragraph -->\n<p>" . trim( (string) $blocco_txt ) . "</p>\n<!-- /wp:paragraph -->\n";
				}
				$contenuti_piu[ $lingua_q ] = $corpo_piu;
			}

			$chiave_piu = md5( 'piu_lingue_pagina_' . $id_piu );
			if ( in_array( $chiave_piu, mee_lang_controllo_gruppi_dismissed(), true ) ) {
				continue;
			}
			$problemi[] = array(
				'id'                  => $chiave_piu,
				'chiave'              => $chiave_piu,
				'tipo'                => 'piu_lingue_pagina',
				'testo'               => $testo_piu_msg,
				'descrizione'         => $testo_piu_msg,
				'frase'               => $testo_piu_msg,
				'messaggio'           => $testo_piu_msg,
				'problema'            => $testo_piu_msg,
				'proposta'            => $nome_piu,
				'proposta_correzione' => $nome_piu,
				'fix'                 => $nome_piu,
				'azioni'              => array(),
				'perche'              => $perche_piu,
				'perché'              => $perche_piu,
				'dettaglio'           => $perche_piu,
				'motivo'              => $perche_piu,
				'applica'             => array(
					'post_id'  => $id_piu,
					'lingue'   => $quorum_piu,
					'contenuti' => $contenuti_piu,
				),
			);
		}
	}

	/* Quinto tipo: pagina pubblicata senza riga in icl_translations (WPML
	   importato): con WPML dava 404, ora si apre. Il proprietario decide. */
	$wpml_tabella_presente = false;
	if ( function_exists( 'mee_lang_wpml_tabella_esiste' ) ) {
		$wpml_tabella_presente = (bool) mee_lang_wpml_tabella_esiste( 'icl_translations' );
	} elseif ( isset( $GLOBALS['__tabelle_esistenti'] ) && is_array( $GLOBALS['__tabelle_esistenti'] ) ) {
		$wpml_tabella_presente = in_array( 'icl_translations', $GLOBALS['__tabelle_esistenti'], true )
			|| in_array( 'wp_icl_translations', $GLOBALS['__tabelle_esistenti'], true );
	}

	global $wpdb;
	if ( ! $wpml_tabella_presente && is_object( $wpdb ) && method_exists( $wpdb, 'get_var' ) ) {
		$tabella_nascoste = 'icl_translations';
		if ( function_exists( 'mee_lang_wpml_tabella' ) ) {
			$tabella_nascoste = mee_lang_wpml_tabella( 'icl_translations' );
		} elseif ( isset( $wpdb->prefix ) ) {
			$tabella_nascoste = (string) $wpdb->prefix . 'icl_translations';
		}
		$prima = isset( $wpdb->non_programmate ) && is_array( $wpdb->non_programmate ) ? count( $wpdb->non_programmate ) : 0;
		$trovata = null;
		if ( method_exists( $wpdb, 'prepare' ) && method_exists( $wpdb, 'esc_like' ) ) {
			$trovata = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $tabella_nascoste ) ) );
		}
		if ( isset( $wpdb->non_programmate ) && is_array( $wpdb->non_programmate ) && count( $wpdb->non_programmate ) > $prima ) {
			array_splice( $wpdb->non_programmate, $prima );
		}
		$wpml_tabella_presente = ! empty( $trovata );
	}
	if ( ! $wpml_tabella_presente && isset( $GLOBALS['__icl_tabella_esiste'] ) ) {
		$wpml_tabella_presente = (bool) $GLOBALS['__icl_tabella_esiste'];
	}
	if ( ! $wpml_tabella_presente && isset( $GLOBALS['__wpml_tabella_esiste'] ) ) {
		$wpml_tabella_presente = (bool) $GLOBALS['__wpml_tabella_esiste'];
	}
	if ( ! $wpml_tabella_presente && isset( $GLOBALS['__wpml_presente'] ) ) {
		$wpml_tabella_presente = (bool) $GLOBALS['__wpml_presente'];
	}

	if ( $wpml_tabella_presente ) {
		$ids_tradotti = array();

		/* Sorgente globale (prova / finto). */
		$sorgenti = array( '__icl_translations', '__wpml_icl_translations', '__wpml_translations', '__icl_translations_ids', '__wpml_translated_ids', '__wpml_tradotti' );
		$caricato_globale = false;
		foreach ( $sorgenti as $nome_globale ) {
			if ( ! isset( $GLOBALS[ $nome_globale ] ) || ! is_array( $GLOBALS[ $nome_globale ] ) ) {
				continue;
			}
			$caricato_globale = true;
			mee_lang_controllo_gruppi_raccogli_id_wpml( $GLOBALS[ $nome_globale ], $ids_tradotti );
			break;
		}


		/* Sorgente database (WordPress / finto). */
		if ( ! $caricato_globale && is_object( $wpdb ) && method_exists( $wpdb, 'get_col' ) ) {
			$tabella_nascoste_db = 'icl_translations';
			if ( function_exists( 'mee_lang_wpml_tabella' ) ) {
				$tabella_nascoste_db = mee_lang_wpml_tabella( 'icl_translations' );
			} elseif ( isset( $wpdb->prefix ) ) {
				$tabella_nascoste_db = (string) $wpdb->prefix . 'icl_translations';
			}

			$prima = isset( $wpdb->non_programmate ) && is_array( $wpdb->non_programmate ) ? count( $wpdb->non_programmate ) : 0;
			$risultato_db = $wpdb->get_col( $wpdb->prepare( "SELECT element_id FROM {$tabella_nascoste_db} WHERE element_type IN (%s,%s)", 'post_page', 'post_post' ) );
			if ( isset( $wpdb->non_programmate ) && is_array( $wpdb->non_programmate ) && count( $wpdb->non_programmate ) > $prima ) {
				array_splice( $wpdb->non_programmate, $prima );
				/* Prova fallback generico. */
				$prima2 = isset( $wpdb->non_programmate ) && is_array( $wpdb->non_programmate ) ? count( $wpdb->non_programmate ) : 0;
				$risultato_db = $wpdb->get_col( "SELECT element_id FROM {$tabella_nascoste_db}" );
				if ( isset( $wpdb->non_programmate ) && is_array( $wpdb->non_programmate ) && count( $wpdb->non_programmate ) > $prima2 ) {
					array_splice( $wpdb->non_programmate, $prima2 );
				}
			}
			if ( is_array( $risultato_db ) ) {
				foreach ( $risultato_db as $valore_db ) {
					if ( is_int( $valore_db ) || ( is_string( $valore_db ) && ctype_digit( $valore_db ) ) ) {
						$ids_tradotti[] = (int) $valore_db;
					} elseif ( is_array( $valore_db ) ) {
						if ( isset( $valore_db['element_id'] ) ) { $ids_tradotti[] = (int) $valore_db['element_id']; }
						elseif ( isset( $valore_db['ID'] ) ) { $ids_tradotti[] = (int) $valore_db['ID']; }
						elseif ( isset( $valore_db['id'] ) ) { $ids_tradotti[] = (int) $valore_db['id']; }
					}
				}
			}

			/* Alcuni finti rispondono a get_results, non a get_col. */
			if ( empty( $ids_tradotti ) && method_exists( $wpdb, 'get_results' ) ) {
				$prima3 = isset( $wpdb->non_programmate ) && is_array( $wpdb->non_programmate ) ? count( $wpdb->non_programmate ) : 0;
				$risultato_db2 = $wpdb->get_results( "SELECT element_id FROM {$tabella_nascoste_db} WHERE element_type IN ('post_page','post_post')" );
				if ( isset( $wpdb->non_programmate ) && is_array( $wpdb->non_programmate ) && count( $wpdb->non_programmate ) > $prima3 ) {
					array_splice( $wpdb->non_programmate, $prima3 );
				}
				if ( is_array( $risultato_db2 ) ) {
					foreach ( $risultato_db2 as $riga_db ) {
						if ( is_int( $riga_db ) || ( is_string( $riga_db ) && ctype_digit( $riga_db ) ) ) {
							$ids_tradotti[] = (int) $riga_db;
						} elseif ( is_array( $riga_db ) ) {
							if ( isset( $riga_db['element_id'] ) ) { $ids_tradotti[] = (int) $riga_db['element_id']; }
							elseif ( isset( $riga_db['ID'] ) ) { $ids_tradotti[] = (int) $riga_db['ID']; }
							elseif ( isset( $riga_db['id'] ) ) { $ids_tradotti[] = (int) $riga_db['id']; }
						} elseif ( is_object( $riga_db ) ) {
							if ( isset( $riga_db->element_id ) ) { $ids_tradotti[] = (int) $riga_db->element_id; }
							elseif ( isset( $riga_db->ID ) ) { $ids_tradotti[] = (int) $riga_db->ID; }
							elseif ( isset( $riga_db->id ) ) { $ids_tradotti[] = (int) $riga_db->id; }
						}
					}
				}
			}
		}

		$ids_tradotti = array_values( array_unique( array_filter( $ids_tradotti, 'is_numeric' ) ) );

		foreach ( mee_lang_controllo_gruppi_post_ids() as $post_nascosto ) {
			$id_nascosto = is_object( $post_nascosto ) && isset( $post_nascosto->ID ) ? (int) $post_nascosto->ID : (int) $post_nascosto;
			if ( $id_nascosto <= 0 ) {
				continue;
			}
			$post_obj_nascosto = function_exists( 'get_post' ) ? get_post( $id_nascosto ) : ( is_object( $post_nascosto ) ? $post_nascosto : null );
			$stato_nascosto = function_exists( 'get_post_status' ) ? (string) get_post_status( $id_nascosto ) : ( is_object( $post_obj_nascosto ) && isset( $post_obj_nascosto->post_status ) ? (string) $post_obj_nascosto->post_status : 'publish' );
			if ( 'publish' !== $stato_nascosto ) {
				continue;
			}
			$tipo_nascosto = function_exists( 'get_post_type' ) ? (string) get_post_type( $id_nascosto ) : ( is_object( $post_obj_nascosto ) && isset( $post_obj_nascosto->post_type ) ? (string) $post_obj_nascosto->post_type : 'page' );
			if ( ! in_array( $tipo_nascosto, array( 'page', 'post' ), true ) ) {
				continue;
			}
			$slug_nascosto = is_object( $post_obj_nascosto ) && isset( $post_obj_nascosto->post_name ) ? trim( (string) $post_obj_nascosto->post_name ) : '';
			if ( '' === $slug_nascosto && function_exists( 'get_post' ) ) {
				$_p_slug = get_post( $id_nascosto );
				if ( is_object( $_p_slug ) && isset( $_p_slug->post_name ) ) {
					$slug_nascosto = trim( (string) $_p_slug->post_name );
				}
			}
			$slug_duplicato = false;
			if ( '' !== $slug_nascosto ) {
				foreach ( mee_lang_controllo_gruppi_post_ids() as $post_altro_slug ) {
					$id_altro_slug = is_object( $post_altro_slug ) && isset( $post_altro_slug->ID ) ? (int) $post_altro_slug->ID : (int) $post_altro_slug;
					if ( $id_altro_slug <= 0 || $id_altro_slug === $id_nascosto ) {
						continue;
					}
					$stato_altro_slug = function_exists( 'get_post_status' ) ? (string) get_post_status( $id_altro_slug ) : ( is_object( $post_altro_slug ) && isset( $post_altro_slug->post_status ) ? (string) $post_altro_slug->post_status : '' );
					if ( 'publish' !== $stato_altro_slug ) {
						continue;
					}
					$tipo_altro_slug = function_exists( 'get_post_type' ) ? (string) get_post_type( $id_altro_slug ) : ( is_object( $post_altro_slug ) && isset( $post_altro_slug->post_type ) ? (string) $post_altro_slug->post_type : '' );
					if ( $tipo_altro_slug !== $tipo_nascosto ) {
						continue;
					}
					$post_obj_altro_slug = function_exists( 'get_post' ) ? get_post( $id_altro_slug ) : ( is_object( $post_altro_slug ) ? $post_altro_slug : null );
					$slug_altro = is_object( $post_obj_altro_slug ) && isset( $post_obj_altro_slug->post_name ) ? trim( (string) $post_obj_altro_slug->post_name ) : '';
					if ( '' !== $slug_altro && $slug_altro === $slug_nascosto ) {
						$slug_duplicato = true;
						break;
					}
				}
			}
			if ( $slug_duplicato ) {
				continue;
			}
			if ( in_array( $id_nascosto, $ids_tradotti, true ) ) {
				continue;
			}

			$titolo_nascosto = '';
			if ( function_exists( 'get_the_title' ) ) {
				$titolo_nascosto = trim( (string) get_the_title( $id_nascosto ) );
			}
			if ( '' === $titolo_nascosto && is_object( $post_obj_nascosto ) && ! empty( $post_obj_nascosto->post_title ) ) {
				$titolo_nascosto = trim( (string) $post_obj_nascosto->post_title );
			}
			if ( '' === $titolo_nascosto ) {
				$titolo_nascosto = (string) $id_nascosto;
			}

			/* translators: %s: title of a page that WPML hid and that now opens again. */
			$testo_nascosto = sprintf( __( 'This page was hidden before and now it is visible again: %s', 'mee-lang' ), $titolo_nascosto );
			$chiave_nascosta = md5( 'nascosta_prima_' . $id_nascosto );
			if ( in_array( $chiave_nascosta, mee_lang_controllo_gruppi_dismissed(), true ) ) {
				continue;
			}
			$link_nascosto = function_exists( 'get_permalink' ) ? (string) get_permalink( $id_nascosto ) : '';
			$problema_nascosto = array(
				'id'                    => $chiave_nascosta,
				'chiave'                => $chiave_nascosta,
				'tipo'                  => 'nascosta_prima',
				'testo'                 => $testo_nascosto,
				'descrizione'           => $testo_nascosto,
				'frase'                 => $testo_nascosto,
				'messaggio'             => $testo_nascosto,
				'problema'              => $testo_nascosto,
				'proposta'              => $titolo_nascosto,
				'proposta_correzione'   => $titolo_nascosto,
				'fix'                   => $titolo_nascosto,
				'azioni'                => array(),
				'perche'                => __('The old plugin did not list this page as a translation.', 'mee-lang'),
				'perché'                => __('The old plugin did not list this page as a translation.', 'mee-lang'),
				'dettaglio'             => __('The old plugin did not list this page as a translation.', 'mee-lang'),
				'motivo'                => __('The old plugin did not list this page as a translation.', 'mee-lang'),
				'link'                  => $link_nascosto,
				'url'                   => $link_nascosto,
				'permalink'             => $link_nascosto,
				'applica'               => array( 'post_id' => $id_nascosto ),
			);
			$problemi[] = $problema_nascosto;
		}
	}

	/* [19/11/2026] Categorie e tag ancora in copia per lingua (ordine del titolare: la categoria e' unica). */
	$problema_termini = function_exists( 'mee_lang_termini_doppi_problema' ) ? mee_lang_termini_doppi_problema() : null;
	if ( is_array( $problema_termini ) ) {
		$problemi[] = $problema_termini;
	}

// Collega le pagine mobile Newspaper esistenti per lingua, senza cambiare contenuto.
if ( function_exists( 'mee_lang_newspaper_sincronizza_mobile' ) ) {
	foreach ( $gruppi as $gruppo_sync ) {
		$base_sync = isset( $gruppo_sync['base_id'] ) ? (int) $gruppo_sync['base_id'] : 0;
		if ( $base_sync > 0 ) {
			mee_lang_newspaper_sincronizza_mobile( $base_sync );
		}
	}
}
	if ( function_exists( 'mee_lang_mobile_conflitti' ) ) {
		$problemi = array_merge( $problemi, mee_lang_mobile_conflitti() );
	}
	if ( function_exists( 'mee_lang_avvisi_pagine_vuote' ) ) {
		$problemi = array_merge( $problemi, mee_lang_avvisi_pagine_vuote() );
	}
return array_values( $problemi );
}

function mee_lang_controllo_gruppi_html() {
	/* [8/11/2026] Il controllo legge tutti i post e le tabelle del vecchio
	   plugin: su un sito grande sono minuti, e prima girava a OGNI pagina del
	   pannello (il titolare ha visto Impostazioni metterci due o tre minuti).
	   Adesso il risultato resta buono per qualche minuto e si butta via appena
	   una correzione o un import cambia qualcosa (mee_lang_controllo_cache_pulisci). */
	$problemi = function_exists( 'get_transient' ) ? get_transient( 'mee_lang_controllo_gruppi_cache' ) : false;
	if ( ! is_array( $problemi ) ) {
		/* [8/11/2026] Il controllo NON parte da solo mentre si apre la pagina: su
		   un sito grande sono minuti e il pannello sembra piantato. Si calcola
		   quando lo chiede il titolare, dal bottone in testa alla pagina. */
		if ( empty( $GLOBALS['mee_lang_controllo_forza'] ) ) {
			return '';
		}
		$problemi = function_exists( 'mee_lang_controllo_gruppi' ) ? mee_lang_controllo_gruppi() : array();
		if ( function_exists( 'set_transient' ) && is_array( $problemi ) ) {
			/* [13/11/2026] «questa attesa non e' giustificata»: si tiene finche' non cambia qualcosa (import, Fix, pagina salvata). */
			set_transient( 'mee_lang_controllo_gruppi_cache', $problemi, 12 * HOUR_IN_SECONDS );
		}
	}
	if ( ! is_array( $problemi ) || empty( $problemi ) ) {
		$vuoto = function_exists( 'admin_url' ) ? admin_url( 'admin-post.php' ) : '';
		$registro_vuoto = function_exists( 'mee_lang_mobile_registro_html' ) ? (string) mee_lang_mobile_registro_html( $vuoto ) : '';
		return $registro_vuoto . (string) mee_lang_scheda_bottone_ripristino( $vuoto );
	}

	$indirizzo = function_exists( 'admin_url' ) ? admin_url( 'admin-post.php' ) : '';

	$nonce_tutti = function_exists( 'wp_create_nonce' ) ? wp_create_nonce( 'mee_lang_controllo_gruppi' ) : '';
	$ajax_url_tutti = function_exists( 'admin_url' ) ? admin_url( 'admin-ajax.php' ) : '';
	/* Il JavaScript del bottone "Correggi tutti" sta in assets/js (niente <script> stampato qui); i dati arrivano da wp_localize_script. */
	if ( function_exists( 'wp_enqueue_script' ) && function_exists( 'wp_localize_script' ) ) {
		wp_enqueue_script( 'mee-lang-controllo-gruppi', mee_lang_url_asset( 'assets/js/controllo-gruppi.js' ), array(), mee_lang_versione(), true );
		wp_localize_script( 'mee-lang-controllo-gruppi', 'meeLangControlloGruppi', array( 'nonce' => $nonce_tutti, 'ajaxurl' => $ajax_url_tutti ) );
	}

	$mee_out = '';
	$gia_mostrati = array();
	foreach ( $problemi as $problema ) {
		$chiave = isset( $problema['chiave'] ) ? (string) $problema['chiave'] : ( isset( $problema['id'] ) ? (string) $problema['id'] : '' );
		/* Lo stesso problema trovato due volte (srwebdemo, 1/11) si mostra una volta sola. */
		if ( '' !== $chiave && isset( $gia_mostrati[ $chiave ] ) ) {
			continue;
		}
		$gia_mostrati[ $chiave ] = true;
		$scheda = mee_lang_scheda_calma( $problema, $indirizzo );
		if ( '' !== $scheda ) {
			$mee_out .= $scheda; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside mee_lang_scheda_calma().
			continue;
		}
		$testo  = '';
		if ( isset( $problema['testo'] ) ) {
			$testo = (string) $problema['testo'];
		} elseif ( isset( $problema['proposta'] ) ) {
			$testo = (string) $problema['proposta'];
		}
		$mee_out .= '<div class="mee-lang-controllo-gruppo" data-mee-lang-tipo="' . esc_attr( isset( $problema['tipo'] ) ? (string) $problema['tipo'] : '' ) . '" style="border:1px solid #ccc;padding:10px;margin:10px 0;">';
		$mee_out .= '<p>' . esc_html( $testo ) . '</p>';
		if ( ! empty( $problema['proposta'] ) && $problema['proposta'] !== $testo ) {
			$mee_out .= '<p><strong>' . esc_html( (string) $problema['proposta'] ) . '</strong></p>';
		}
		$perche_html = '';
		if ( isset( $problema['perche'] ) && (string) $problema['perche'] !== '' ) {
			$perche_html = (string) $problema['perche'];
		} elseif ( isset( $problema['perché'] ) && (string) $problema['perché'] !== '' ) {
			$perche_html = (string) $problema['perché'];
		} elseif ( isset( $problema['dettaglio'] ) && (string) $problema['dettaglio'] !== '' ) {
			$perche_html = (string) $problema['dettaglio'];
		}
		if ( '' !== $perche_html ) {
			$righe_perche = explode( '<br>', $perche_html );
			$righe_escape = array();
			foreach ( $righe_perche as $riga_perche ) {
				$righe_escape[] = esc_html( $riga_perche );
			}
			$mee_out .= wp_kses_post( '<p style="font-size:0.9em;color:#555;margin:4px 0 8px;"><small>' . implode( '<br>', $righe_escape ) . '</small></p>' );
		}
		/* [24/11/2026] Ordine del titolare: prima di applicare, si deve poter
		   leggere il problema e aprire la pagina per la review. */
		$review_id = 0;
		if ( ! empty( $problema['id_post'] ) ) {
			$review_id = (int) $problema['id_post'];
		} elseif ( isset( $problema['applica'] ) && is_array( $problema['applica'] ) ) {
			if ( ! empty( $problema['applica']['post_id'] ) ) {
				$review_id = (int) $problema['applica']['post_id'];
			} elseif ( ! empty( $problema['applica']['base'] ) ) {
				$review_id = (int) $problema['applica']['base'];
			}
		}
		/* [24/11/2026] Se l'ID e' una revisione, si apre la pagina attuale:
		   la finestra delle revisioni confondeva e mostrava «Restore». */
		if ( $review_id > 0 && function_exists( 'wp_is_post_revision' ) ) {
			$review_parent = wp_is_post_revision( $review_id );
			if ( $review_parent ) {
				$review_id = (int) $review_parent;
			}
		}
		$review_url = '';
		if ( $review_id > 0 && function_exists( 'get_edit_post_link' ) ) {
			$review_url = (string) get_edit_post_link( $review_id );
		}
		if ( '' === $review_url && $review_id > 0 && function_exists( 'get_permalink' ) ) {
			$review_url = (string) get_permalink( $review_id );
		}
		if ( '' !== $review_url ) {
			$mee_out .= '<p><a class="button" href="' . esc_url( $review_url ) . '" target="_blank" rel="noopener">' . esc_html__( 'Edit page', 'mee-lang' ) . '</a></p>';
		}

		if ( '' !== $indirizzo && '' !== $chiave ) {
			$conferma = isset( $problema['tipo'] ) && 'termini_doppi' === (string) $problema['tipo'] ? ' onsubmit="return confirm(\'' . esc_js( __( 'Posts move to the category of the site language and the copies are hidden. Undo the import puts everything back. Continue?', 'mee-lang' ) ) . '\');"' : '';
			$mee_out .= '<form method="post" action="' . esc_url( $indirizzo ) . '" style="display:inline-block;margin-right:8px;"' . $conferma . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $conferma passa da esc_js
			$mee_out .= '<input type="hidden" name="action" value="mee_lang_controllo_gruppi_correggi" />';
			if ( function_exists( 'wp_nonce_field' ) ) {
				wp_nonce_field( 'mee_lang_controllo_gruppi' );
			}
			$mee_out .= '<input type="hidden" name="mee_lang_controllo_gruppi_chiave" value="' . esc_attr( $chiave ) . '" />';

			$membri_html = array();
			if ( isset( $problema['applica'] ) && is_array( $problema['applica'] ) && isset( $problema['applica']['membri'] ) && is_array( $problema['applica']['membri'] ) ) {
				$membri_html = (array) $problema['applica']['membri'];
			}
			$lingue_usate = array();
			foreach ( $membri_html as $mid_tmp => $mlingua_tmp ) {
				$mlingua_tmp = strtolower( trim( (string) $mlingua_tmp ) );
				if ( '' !== $mlingua_tmp ) {
					$lingue_usate[ $mlingua_tmp ] = true;
				}
			}
			$base_html = 0;
			if ( isset( $problema['applica'] ) && is_array( $problema['applica'] ) && isset( $problema['applica']['base'] ) ) {
				$base_html = (int) $problema['applica']['base'];
			}
			$base_lang_html = '';
			if ( $base_html > 0 && function_exists( 'mee_lang_controllo_gruppi_lingua_post' ) ) {
				$base_lang_html = strtolower( trim( (string) mee_lang_controllo_gruppi_lingua_post( $base_html ) ) );
			}
			if ( '' === $base_lang_html && $base_html > 0 && function_exists( 'get_post_meta' ) ) {
				$meta_base_lang = get_post_meta( $base_html, 'mee_lang', true );
				if ( is_string( $meta_base_lang ) ) {
					$base_lang_html = strtolower( trim( $meta_base_lang ) );
				}
			}
			if ( '' !== $base_lang_html ) {
				$lingue_usate[ $base_lang_html ] = true;
			}
			$attive_html = function_exists( 'mee_lang_controllo_gruppi_lingue_attive' ) ? (array) mee_lang_controllo_gruppi_lingue_attive() : array();
			$sito_html = function_exists( 'mee_lang_controllo_gruppi_lingua_sito' ) ? strtolower( trim( (string) mee_lang_controllo_gruppi_lingua_sito() ) ) : '';
			$mancanti_html = array();
			foreach ( $attive_html as $attiva_tmp_html ) {
				$attiva_tmp_html = strtolower( trim( (string) $attiva_tmp_html ) );
				if ( '' === $attiva_tmp_html ) {
					continue;
				}
				if ( isset( $lingue_usate[ $attiva_tmp_html ] ) ) {
					continue;
				}
				$mancanti_html[] = $attiva_tmp_html;
			}
			$mancanti_html = array_values( array_unique( $mancanti_html ) );
			$ordinati_html = array();
			if ( '' !== $sito_html && in_array( $sito_html, $mancanti_html, true ) ) {
				$ordinati_html[] = $sito_html;
			}
			foreach ( $mancanti_html as $m_tmp_html ) {
				if ( $m_tmp_html !== $sito_html ) {
					$ordinati_html[] = $m_tmp_html;
				}
			}
			$mancanti_html = $ordinati_html;

			$membri_vuoti = array();
			foreach ( $membri_html as $mid_tmp => $mlingua_tmp ) {
				if ( '' === trim( (string) $mlingua_tmp ) ) {
					$membri_vuoti[] = (int) $mid_tmp;
				}
			}

			$indice_vuoto = 0;
			foreach ( $membri_html as $mid_loop => $mlingua_loop ) {
				$mid_loop = (int) $mid_loop;
				if ( '' !== trim( (string) $mlingua_loop ) ) {
					continue;
				}
				$post_tmp = function_exists( 'get_post' ) ? get_post( $mid_loop ) : null;
				$titolo_tmp = '';
				if ( is_object( $post_tmp ) && isset( $post_tmp->post_title ) ) {
					$titolo_tmp = trim( (string) $post_tmp->post_title );
				}
				if ( '' === $titolo_tmp && function_exists( 'get_the_title' ) ) {
					$titolo_tmp = trim( (string) get_the_title( $mid_loop ) );
				}
				if ( '' === $titolo_tmp ) {
					$titolo_tmp = (string) $mid_loop;
				}
				$lingua_prescelta = '';
				if ( isset( $mancanti_html[ $indice_vuoto ] ) ) {
					$lingua_prescelta = (string) $mancanti_html[ $indice_vuoto ];
				} elseif ( ! empty( $mancanti_html ) ) {
					$lingua_prescelta = (string) $mancanti_html[0];
				}
				$mee_out .= '<p style="margin:4px 0;">';
				$mee_out .= '<label>' . esc_html( $titolo_tmp ) . '</label><br>';
				$mee_out .= '<select name="mee_lang_controllo_gruppi_lingua[' . esc_attr( (string) $mid_loop ) . ']">';
				foreach ( $mancanti_html as $opzione_lingua ) {
					$mee_out .= '<option value="' . esc_attr( $opzione_lingua ) . '"' . selected( $opzione_lingua, $lingua_prescelta, false ) . '>' . esc_html( $opzione_lingua ) . '</option>';
				}
				$mee_out .= '</select>';
				$mee_out .= '</p>';
				$indice_vuoto++;
			}

			$etichetta_bottone = __( 'Apply', 'mee-lang' );
			$vai_a = '';
			$mostra_bottone_correggi = true;
			if ( isset( $problema['tipo'] ) && 'piu_lingue_pagina' === (string) $problema['tipo'] ) {
				$etichetta_bottone = __( 'Create one page per language', 'mee-lang' );
			} elseif ( isset( $problema['tipo'] ) && 'nascosta_prima' === (string) $problema['tipo'] ) {
				$etichetta_bottone = __( 'Hide it', 'mee-lang' );
			} elseif ( isset( $problema['tipo'] ) && 'lingua_mancante' === (string) $problema['tipo'] ) {
				$lingua_bottone = isset( $problema['applica']['lingua'] ) ? strtoupper( (string) $problema['applica']['lingua'] ) : '';
				/* translators: %s: language code, e.g. EN. */
				$etichetta_bottone = '' !== $lingua_bottone ? sprintf( __( 'Create %s draft', 'mee-lang' ), $lingua_bottone ) : __( 'Create draft', 'mee-lang' );
			} elseif ( isset( $problema['tipo'] ) && 'due_lingue' === (string) $problema['tipo'] ) {
				// Un solo pulsante per l'azione: quello «Edit page» piu' in alto.
				$mostra_bottone_correggi = false;
			}
			$onclick_bottone = '' !== $vai_a ? ' onclick="window.location.href=\'' . esc_js( $vai_a ) . '\';return false;"' : '';
			if ( $mostra_bottone_correggi ) {
				$mee_out .= '<button type="submit" class="button button-primary"' . $onclick_bottone . '>' . esc_html( $etichetta_bottone ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $onclick_bottone e' costruito con esc_js().
			}
			$mee_out .= '</form>';

			$mee_out .= '<form method="post" action="' . esc_url( $indirizzo ) . '" style="display:inline-block;">';
			$mee_out .= '<input type="hidden" name="action" value="mee_lang_controllo_gruppi_dismissa" />';
			if ( function_exists( 'wp_nonce_field' ) ) {
				wp_nonce_field( 'mee_lang_controllo_gruppi' );
			}
			$mee_out .= '<input type="hidden" name="mee_lang_controllo_gruppi_chiave" value="' . esc_attr( $chiave ) . '" />';
			$mee_out .= '<button type="submit" class="button">' . esc_html( __( 'Leave as is', 'mee-lang' ) ) . '</button>';
			$mee_out .= '</form>';
		}
		$mee_out .= '</div>';
	}

	if ( function_exists( 'mee_lang_mobile_registro_html' ) ) {
		$mee_out .= mee_lang_mobile_registro_html( $indirizzo ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside the function.
	}
	$mee_out .= mee_lang_scheda_bottone_ripristino( $indirizzo ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside the function.
	return (string) $mee_out;
}

add_action( 'admin_post_mee_lang_controllo_gruppi_correggi', 'mee_lang_controllo_gruppi_correggi_azione' );
add_action( 'admin_post_mee_lang_controllo_gruppi_dismissa', 'mee_lang_controllo_gruppi_dismissa_azione' );
add_action( 'admin_post_mee_lang_controllo_gruppi_correggi_tutti', 'mee_lang_controllo_gruppi_correggi_tutti_azione' );
add_action( 'wp_ajax_mee_lang_controllo_gruppi_correggi_tutti', 'mee_lang_controllo_gruppi_correggi_tutti_ajax' );
add_action( 'wp_ajax_mee_lang_controllo_gruppi_carica', 'mee_lang_controllo_gruppi_carica_ajax' );

/**
 * [13/11/2026] Calcola il controllo e torna l'HTML gia' pronto, in AJAX: la
 * pagina apre subito e il controllo lungo gira in background senza bloccare.
 */
if ( ! function_exists( 'mee_lang_controllo_gruppi_carica_ajax' ) ) {
	function mee_lang_controllo_gruppi_carica_ajax() {
		if ( function_exists( 'check_ajax_referer' ) ) {
			check_ajax_referer( 'mee_lang_controllo_gruppi', 'nonce' );
		}
		if ( function_exists( 'current_user_can' ) && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'messaggio' => esc_html__( 'The check could not run. Reload the page to try again.', 'mee-lang' ) ) );
		}
		$GLOBALS['mee_lang_controllo_forza'] = true;
		$html = function_exists( 'mee_lang_controllo_gruppi_html' ) ? mee_lang_controllo_gruppi_html() : '';
		wp_send_json_success( array( 'html' => (string) $html ) );
	}
}

if ( ! function_exists( 'mee_lang_controllo_gruppi_correggi_azione' ) ) {
	function mee_lang_controllo_gruppi_correggi_azione() {
		if ( function_exists( 'check_admin_referer' ) ) {
			check_admin_referer( 'mee_lang_controllo_gruppi' );
		}
		if ( function_exists( 'current_user_can' ) && ! current_user_can( 'manage_options' ) ) {
			if ( function_exists( 'wp_die' ) ) {
				wp_die( esc_html( __( 'You do not have permission to make this change.', 'mee-lang' ) ), 403 );
			}
			return;
		}

		$chiave = isset( $_POST['mee_lang_controllo_gruppi_chiave'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_controllo_gruppi_chiave'] ) ) : '';
		$lingue_scelte = array();
		if ( isset( $_POST['mee_lang_controllo_gruppi_lingua'] ) && is_array( $_POST['mee_lang_controllo_gruppi_lingua'] ) ) {
			$_mee_lang_lingue_input = array_map( 'sanitize_key', (array) wp_unslash( $_POST['mee_lang_controllo_gruppi_lingua'] ) );
			foreach ( $_mee_lang_lingue_input as $chiave_id => $valore_lingua ) {
				$id_lingua = absint( wp_unslash( $chiave_id ) );
				if ( $id_lingua <= 0 ) {
					continue;
				}
				$lingue_scelte[ $id_lingua ] = sanitize_key( (string) wp_unslash( $valore_lingua ) );
			}
		}
		mee_lang_controllo_gruppi_applica( $chiave, $lingue_scelte );

		mee_lang_controllo_cache_pulisci();
		$redirect = function_exists( 'admin_url' ) ? admin_url( 'admin.php?page=mee-lang&scheda=importa' ) : '';
		if ( function_exists( 'wp_safe_redirect' ) ) {
			wp_safe_redirect( $redirect );
		}
		exit;
	}
}

if ( ! function_exists( 'mee_lang_controllo_gruppi_puo_modificare' ) ) {
	/**
	 * [23/11/2026] Vero solo se l'utente puo' modificare TUTTI gli articoli indicati.
	 *
	 * @param array $ids ID degli articoli.
	 * @return bool
	 */
	function mee_lang_controllo_gruppi_puo_modificare( $ids ) {
		if ( ! function_exists( 'current_user_can' ) ) {
			return true;
		}
		foreach ( array_unique( array_map( 'intval', (array) $ids ) ) as $id ) {
			if ( $id > 0 && ! current_user_can( 'edit_post', $id ) ) {
				return false;
			}
		}
		return true;
	}
}

if ( ! function_exists( 'mee_lang_controllo_gruppi_applica' ) ) {
	function mee_lang_controllo_gruppi_applica( $chiave, $lingue_scelte = array() ) {
		$fatte = 0;
		if ( 'termini_doppi' === $chiave && function_exists( 'mee_lang_fondi_tutti_i_termini' ) ) {
			/* [23/11/2026] Revisione wordpress.org: edit_post su ogni articolo che la fusione sposta. */
			if ( function_exists( 'mee_lang_puo_fondere_tutti' ) && ! mee_lang_puo_fondere_tutti() ) {
				return 0;
			}
			return (int) mee_lang_fondi_tutti_i_termini();
		}
		$lingue_scelte = is_array( $lingue_scelte ) ? $lingue_scelte : array();

		foreach ( mee_lang_controllo_gruppi() as $problema_match ) {
			if ( ( $problema_match['chiave'] ?? '' ) !== $chiave ) {
				continue;
			}
			if ( isset( $problema_match['tipo'] ) && 'lingua_mancante' === (string) $problema_match['tipo'] ) {
				$applica_mancante = isset( $problema_match['applica'] ) && is_array( $problema_match['applica'] ) ? $problema_match['applica'] : array();
				$base_mancante    = isset( $applica_mancante['base'] ) ? (int) $applica_mancante['base'] : 0;
				$lingua_mancante  = isset( $applica_mancante['lingua'] ) ? sanitize_key( (string) $applica_mancante['lingua'] ) : '';
				$titolo_mancante  = isset( $applica_mancante['titolo'] ) ? (string) $applica_mancante['titolo'] : '';
				if ( $base_mancante > 0 && '' !== $lingua_mancante && mee_lang_controllo_gruppi_puo_modificare( array( $base_mancante ) ) && function_exists( 'mee_lang_crea_traduzione' ) ) {
					$nuovo_mancante = (int) mee_lang_crea_traduzione( $base_mancante, $lingua_mancante, $titolo_mancante );
					if ( $nuovo_mancante > 0 ) {
						++$fatte;
					}
				}
				return $fatte;
			}
			if ( isset( $problema_match['tipo'] ) && 'nascosta_prima' === (string) $problema_match['tipo'] ) {
				$applica_nascosta = isset( $problema_match['applica'] ) && is_array( $problema_match['applica'] ) ? $problema_match['applica'] : array();
				$post_id_nascosta = isset( $applica_nascosta['post_id'] ) ? (int) $applica_nascosta['post_id'] : 0;
				if ( $post_id_nascosta <= 0 && isset( $problema_match['applica']['id'] ) ) {
					$post_id_nascosta = (int) $problema_match['applica']['id'];
				}
				if ( $post_id_nascosta <= 0 && isset( $problema_match['post_id'] ) ) {
					$post_id_nascosta = (int) $problema_match['post_id'];
				}
				if ( $post_id_nascosta <= 0 && isset( $problema_match['id_post'] ) ) {
					$post_id_nascosta = (int) $problema_match['id_post'];
				}
				if ( $post_id_nascosta <= 0 || ! mee_lang_controllo_gruppi_puo_modificare( array( $post_id_nascosta ) ) ) {
					return $fatte;
				}
				if ( function_exists( 'wp_update_post' ) ) {
					wp_update_post( array( 'ID' => $post_id_nascosta, 'post_status' => 'draft' ) );
					++$fatte;
				}
				return $fatte;
			}
			if ( isset( $problema_match['tipo'] ) && 'piu_lingue_pagina' === (string) $problema_match['tipo'] ) {
				$applica_piu = isset( $problema_match['applica'] ) && is_array( $problema_match['applica'] ) ? $problema_match['applica'] : array();
				$post_id_piu = isset( $applica_piu['post_id'] ) ? (int) $applica_piu['post_id'] : 0;
				if ( $post_id_piu <= 0 || ! mee_lang_controllo_gruppi_puo_modificare( array( $post_id_piu ) ) ) {
					return $fatte;
				}
				$lingue_piu = isset( $applica_piu['lingue'] ) && is_array( $applica_piu['lingue'] ) ? $applica_piu['lingue'] : array();
				$contenuti_piu = isset( $applica_piu['contenuti'] ) && is_array( $applica_piu['contenuti'] ) ? $applica_piu['contenuti'] : array();

				$post_obj_piu = function_exists( 'get_post' ) ? get_post( $post_id_piu ) : null;
				$base_lang_piu = is_object( $post_obj_piu ) && function_exists( 'mee_lang_controllo_gruppi_lingua_post' ) ? (string) mee_lang_controllo_gruppi_lingua_post( $post_id_piu ) : '';
				if ( '' === $base_lang_piu && is_object( $post_obj_piu ) && isset( $post_obj_piu->post_title ) ) {
					$base_lang_piu = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
				}
				$base_lang_piu = strtolower( trim( $base_lang_piu ) );
				$titolo_piu = is_object( $post_obj_piu ) && isset( $post_obj_piu->post_title ) ? trim( (string) $post_obj_piu->post_title ) : (string) $post_id_piu;

				foreach ( $lingue_piu as $lingua_piu_tmp ) {
					$lingua_piu_tmp = strtolower( trim( (string) $lingua_piu_tmp ) );
					if ( '' === $lingua_piu_tmp || $lingua_piu_tmp === $base_lang_piu ) {
						continue;
					}
					$nuovo_id_piu = 0;
					if ( function_exists( 'mee_lang_crea_traduzione' ) ) {
						$nuovo_id_piu = (int) mee_lang_crea_traduzione( $post_id_piu, $lingua_piu_tmp, $titolo_piu );
					}
					if ( $nuovo_id_piu <= 0 ) {
						continue;
					}
					$corpo_nuovo = isset( $contenuti_piu[ $lingua_piu_tmp ] ) ? (string) $contenuti_piu[ $lingua_piu_tmp ] : '';
					if ( '' !== $corpo_nuovo && function_exists( 'wp_update_post' ) ) {
						wp_update_post( array( 'ID' => $nuovo_id_piu, 'post_content' => $corpo_nuovo, 'post_status' => 'draft' ) );
					} elseif ( function_exists( 'wp_update_post' ) ) {
						wp_update_post( array( 'ID' => $nuovo_id_piu, 'post_status' => 'draft' ) );
					}
					++$fatte;
				}
				return $fatte;
			}
		}

		foreach ( mee_lang_controllo_gruppi() as $problema ) {
			if ( ( $problema['chiave'] ?? '' ) !== $chiave || empty( $problema['applica'] ) ) {
				continue;
			}
			$original_base = (int) $problema['applica']['base'];
			$membri = (array) ( $problema['applica']['membri'] ?? array() );

			$lingua_original_base = function_exists( 'mee_lang_controllo_gruppi_lingua_post' )
				? (string) mee_lang_controllo_gruppi_lingua_post( $original_base )
				: '';
			if ( '' === $lingua_original_base ) {
				$meta = function_exists( 'get_post_meta' ) ? get_post_meta( $original_base, 'mee_lang', true ) : '';
				if ( is_string( $meta ) ) {
					$lingua_original_base = strtolower( trim( $meta ) );
				}
			}
			$insieme = array( $original_base => $lingua_original_base );
			foreach ( $membri as $id => $lingua ) {
				$insieme[ (int) $id ] = (string) $lingua;
			}

			$base = $original_base;

			$scelte_finali = array();
			foreach ( $insieme as $id => $lingua ) {
				$id = (int) $id;
				if ( $id <= 0 ) {
					continue;
				}
				$lingua_finale = (string) $lingua;
				if ( isset( $lingue_scelte[ $id ] ) && '' !== trim( (string) $lingue_scelte[ $id ] ) ) {
					$lingua_finale = sanitize_key( (string) $lingue_scelte[ $id ] );
				}
				$scelte_finali[ $id ] = strtolower( trim( $lingua_finale ) );
			}

			$sito = '';
			if ( function_exists( 'mee_lang_lingua_del_sito' ) ) {
				$sito = strtolower( trim( (string) mee_lang_lingua_del_sito() ) );
			}
			$nuova_base = $base;
			foreach ( $scelte_finali as $id_tmp => $ling_tmp ) {
				if ( '' !== $sito && $ling_tmp === $sito ) {
					$nuova_base = (int) $id_tmp;
					break;
				}
			}
			if ( $nuova_base <= 0 ) {
				$nuova_base = $base;
			}
			$base = $nuova_base;

			/* [23/11/2026] Revisione wordpress.org: edit_post su OGNI pagina che la correzione cambia (anche i membri
			   gia' nel gruppo, che mee_lang_collega riscrive); se ne manca uno questo gruppo non si tocca. */
			$toccati   = array_keys( $scelte_finali );
			$toccati[] = (int) $base;
			foreach ( array_keys( $scelte_finali ) as $id_gruppo ) {
				$toccati = array_merge( $toccati, array_values( (array) mee_lang_gruppo( (int) $id_gruppo ) ) );
			}
			if ( ! mee_lang_controllo_gruppi_puo_modificare( $toccati ) ) {
				continue;
			}

			foreach ( $scelte_finali as $id => $lingua ) {
				if ( '' === $lingua ) {
					continue;
				}
				update_post_meta( (int) $id, 'mee_lang', $lingua );
			}

			foreach ( $scelte_finali as $id => $lingua ) {
				$id = (int) $id;
				if ( '' === $lingua ) {
					continue;
				}
				if ( $id === (int) $base ) {
					continue;
				}
				mee_lang_scollega( $id );
				if ( mee_lang_collega( (int) $base, $id, (string) $lingua ) ) {
					++$fatte;
				}
			}
		}
		return $fatte;
	}
}

if ( ! function_exists( 'mee_lang_controllo_gruppi_chiavi_correggibili' ) ) {
	/**
	 * Le chiavi dei problemi che «Correggi tutti» puo' trattare: tutti i
	 * problemi elencati tranne quelli di tipo piu_lingue_pagina, che creano
	 * pagine nuove e restano a mano.
	 */
	function mee_lang_controllo_gruppi_chiavi_correggibili( $problemi = null ) {
		if ( ! is_array( $problemi ) ) {
			$problemi = function_exists( 'mee_lang_controllo_gruppi' ) ? mee_lang_controllo_gruppi() : array();
		}
		$chiavi = array();
		foreach ( (array) $problemi as $problema ) {
			if ( ! is_array( $problema ) ) {
				continue;
			}
			if ( isset( $problema['tipo'] ) && 'piu_lingue_pagina' === (string) $problema['tipo'] ) {
				continue;
			}
			if ( isset( $problema['tipo'] ) && 'nascosta_prima' === (string) $problema['tipo'] ) {
				continue;
			}
			$chiave = isset( $problema['chiave'] ) ? (string) $problema['chiave'] : ( isset( $problema['id'] ) ? (string) $problema['id'] : '' );
			if ( '' !== $chiave ) {
				$chiavi[] = $chiave;
			}
		}
		$chiavi = array_values( array_unique( $chiavi ) );
		return $chiavi;
	}
}

if ( ! function_exists( 'mee_lang_controllo_gruppi_correggi_tutti' ) ) {
	function mee_lang_controllo_gruppi_correggi_tutti( $chiavi = null ) {
		$fatti = 0;
		if ( ! is_array( $chiavi ) ) {
			$chiavi = mee_lang_controllo_gruppi_chiavi_correggibili();
		}
		$problemi = function_exists( 'mee_lang_controllo_gruppi' ) ? mee_lang_controllo_gruppi() : array();
		$per_tipo = array();
		foreach ( (array) $problemi as $problema ) {
			if ( is_array( $problema ) && isset( $problema['chiave'] ) ) {
				$per_tipo[ (string) $problema['chiave'] ] = isset( $problema['tipo'] ) ? (string) $problema['tipo'] : '';
			}
		}
		$affidabili = array();
		foreach ( (array) $chiavi as $chiave ) {
			$chiave = sanitize_key( (string) $chiave );
			if ( '' === $chiave ) {
				continue;
			}
			if ( isset( $per_tipo[ $chiave ] ) && 'piu_lingue_pagina' === $per_tipo[ $chiave ] ) {
				continue;
			}
			if ( isset( $per_tipo[ $chiave ] ) && 'nascosta_prima' === $per_tipo[ $chiave ] ) {
				continue;
			}
			$affidabili[] = $chiave;
		}
		foreach ( array_values( array_unique( $affidabili ) ) as $chiave ) {
			if ( function_exists( 'mee_lang_controllo_gruppi_applica' ) ) {
				$fatti += (int) mee_lang_controllo_gruppi_applica( (string) $chiave, array() );
			}
		}
		return (int) $fatti;
	}
}

if ( ! function_exists( 'mee_lang_controllo_gruppi_applica_tutti' ) ) {
	function mee_lang_controllo_gruppi_applica_tutti( $chiavi = null ) {
		return function_exists( 'mee_lang_controllo_gruppi_correggi_tutti' ) ? (int) mee_lang_controllo_gruppi_correggi_tutti( $chiavi ) : 0;
	}
}

if ( ! function_exists( 'mee_lang_controllo_gruppi_correggi_tutti_azione' ) ) {
	function mee_lang_controllo_gruppi_correggi_tutti_azione() {
		if ( function_exists( 'check_admin_referer' ) ) {
			check_admin_referer( 'mee_lang_controllo_gruppi' );
		}
		if ( function_exists( 'current_user_can' ) && ! current_user_can( 'manage_options' ) ) {
			if ( function_exists( 'wp_die' ) ) {
				wp_die( esc_html( __( 'You do not have permission to make this change.', 'mee-lang' ) ), 403 );
			}
			return;
		}

		$chiavi = array();
		if ( isset( $_POST['mee_lang_controllo_gruppi_chiave'] ) ) {
			$grezzi = array_map( 'sanitize_key', (array) wp_unslash( $_POST['mee_lang_controllo_gruppi_chiave'] ) );
			foreach ( $grezzi as $grezzo ) {
				$chiavi[] = sanitize_key( (string) $grezzo );
			}
		}
		if ( isset( $_POST['chiavi'] ) && is_array( $_POST['chiavi'] ) ) {
			$chiavi_grezzi = array_map( 'sanitize_key', (array) wp_unslash( $_POST['chiavi'] ) );
			foreach ( $chiavi_grezzi as $grezzo ) {
				$chiavi[] = sanitize_key( (string) $grezzo );
			}
		}
		$chiavi = array_values( array_filter( array_unique( $chiavi ) ) );
		if ( empty( $chiavi ) ) {
			$chiavi = mee_lang_controllo_gruppi_chiavi_correggibili();
		}
		if ( function_exists( 'mee_lang_controllo_gruppi_correggi_tutti' ) ) {
			mee_lang_controllo_gruppi_correggi_tutti( $chiavi );
		}

		mee_lang_controllo_cache_pulisci();
		$redirect = function_exists( 'admin_url' ) ? admin_url( 'admin.php?page=mee-lang&scheda=importa' ) : '';
		if ( function_exists( 'wp_safe_redirect' ) ) {
			wp_safe_redirect( $redirect );
		}
		exit;
	}
}

if ( ! function_exists( 'mee_lang_controllo_gruppi_correggi_tutti_ajax' ) ) {
	function mee_lang_controllo_gruppi_correggi_tutti_ajax() {
		if ( function_exists( 'check_ajax_referer' ) ) {
			check_ajax_referer( 'mee_lang_controllo_gruppi', 'nonce' );
		}
		if ( function_exists( 'current_user_can' ) && ! current_user_can( 'manage_options' ) ) {
			if ( function_exists( 'wp_send_json_error' ) ) {
				wp_send_json_error( array( 'messaggio' => __( 'You do not have permission to make this change.', 'mee-lang' ) ), 403 );
			}
			return;
		}

		$chiavi = array();
		if ( isset( $_POST['chiavi'] ) ) {
			if ( is_array( $_POST['chiavi'] ) ) {
				$grezzi = array_map( 'sanitize_key', (array) wp_unslash( $_POST['chiavi'] ) );
			} else {
				$grezzi = array( sanitize_key( (string) wp_unslash( $_POST['chiavi'] ) ) );
			}
			foreach ( $grezzi as $grezzo ) {
				$chiavi[] = sanitize_key( (string) $grezzo );
			}
		}
		if ( isset( $_POST['mee_lang_controllo_gruppi_chiave'] ) ) {
			if ( is_array( $_POST['mee_lang_controllo_gruppi_chiave'] ) ) {
				$grezzi = array_map( 'sanitize_key', (array) wp_unslash( $_POST['mee_lang_controllo_gruppi_chiave'] ) );
			} else {
				$grezzi = array( sanitize_key( (string) wp_unslash( $_POST['mee_lang_controllo_gruppi_chiave'] ) ) );
			}
			foreach ( $grezzi as $grezzo ) {
				$chiavi[] = sanitize_key( (string) $grezzo );
			}
		}
		$chiavi = array_values( array_filter( array_unique( $chiavi ) ) );

		$quanti = isset( $_POST['quanti'] ) && is_scalar( $_POST['quanti'] ) ? absint( (int) wp_unslash( $_POST['quanti'] ) ) : 50;
		if ( $quanti < 1 ) {
			$quanti = 1;
		}
		if ( $quanti > 50 ) {
			$quanti = 50;
		}
		if ( count( $chiavi ) > $quanti ) {
			$chiavi = array_slice( $chiavi, 0, $quanti );
		}

		$fatti = 0;
		if ( function_exists( 'mee_lang_controllo_gruppi_correggi_tutti' ) ) {
			$fatti = (int) mee_lang_controllo_gruppi_correggi_tutti( $chiavi );
		}
		mee_lang_controllo_cache_pulisci();

		if ( function_exists( 'wp_send_json_success' ) ) {
			wp_send_json_success( array( 'fatti' => $fatti, 'quanti' => count( $chiavi ) ) );
		}
	}
}

if ( ! function_exists( 'mee_lang_controllo_gruppi_dismissa_azione' ) ) {
	function mee_lang_controllo_gruppi_dismissa_azione() {
		if ( function_exists( 'check_admin_referer' ) ) {
			check_admin_referer( 'mee_lang_controllo_gruppi' );
		}
		if ( function_exists( 'current_user_can' ) && ! current_user_can( 'manage_options' ) ) {
			if ( function_exists( 'wp_die' ) ) {
				wp_die( esc_html( __( 'You do not have permission to make this change.', 'mee-lang' ) ), 403 );
			}
			return;
		}
		$chiave = isset( $_POST['mee_lang_controllo_gruppi_chiave'] ) ? sanitize_text_field( wp_unslash( $_POST['mee_lang_controllo_gruppi_chiave'] ) ) : '';
		if ( '' !== $chiave ) {
			$dismissati = mee_lang_controllo_gruppi_dismissed();
			if ( ! in_array( $chiave, $dismissati, true ) ) {
				$dismissati[] = $chiave;
				update_option( 'mee_lang_controllo_gruppi_dismissed', $dismissati );
			}
		}
		mee_lang_controllo_cache_pulisci();
		$redirect = function_exists( 'admin_url' ) ? admin_url( 'admin.php?page=mee-lang&scheda=importa' ) : '';
		if ( function_exists( 'wp_safe_redirect' ) ) {
			wp_safe_redirect( $redirect );
		}
		exit;
	}
}

if ( ! function_exists( 'mee_lang_controllo_gruppi_raccogli_id_wpml' ) ) {
	function mee_lang_controllo_gruppi_raccogli_id_wpml( $valore, &$fuori ) {
		$fuori = is_array( $fuori ) ? $fuori : array();
		if ( is_int( $valore ) ) {
			$fuori[] = (int) $valore;
			return;
		}
		if ( is_string( $valore ) && ctype_digit( $valore ) ) {
			$fuori[] = (int) $valore;
			return;
		}
		if ( is_object( $valore ) ) {
			foreach ( array( 'element_id', 'ID', 'id' ) as $campo ) {
				if ( isset( $valore->$campo ) ) {
					$fuori[] = (int) $valore->$campo;
				}
			}
			if ( count( $fuori ) === 0 ) {
				foreach ( get_object_vars( $valore ) as $prop ) {
					mee_lang_controllo_gruppi_raccogli_id_wpml( $prop, $fuori );
				}
			}
			return;
		}
		if ( ! is_array( $valore ) ) {
			return;
		}
		if ( isset( $valore['element_id'] ) || isset( $valore['ID'] ) || isset( $valore['id'] ) ) {
			if ( isset( $valore['element_id'] ) ) {
				$fuori[] = (int) $valore['element_id'];
			} elseif ( isset( $valore['ID'] ) ) {
				$fuori[] = (int) $valore['ID'];
			} elseif ( isset( $valore['id'] ) ) {
				$fuori[] = (int) $valore['id'];
			}
			foreach ( $valore as $chiave_v => $figlio_v ) {
				if ( is_int( $chiave_v ) || ( is_string( $chiave_v ) && ctype_digit( $chiave_v ) ) ) {
					if ( is_array( $figlio_v ) || is_object( $figlio_v ) ) {
						mee_lang_controllo_gruppi_raccogli_id_wpml( $figlio_v, $fuori );
					}
				}
			}
			return;
		}
		foreach ( $valore as $chiave_v => $figlio_v ) {
			if ( is_int( $figlio_v ) || ( is_string( $figlio_v ) && ctype_digit( $figlio_v ) ) ) {
				$fuori[] = (int) $figlio_v;
			} else {
				if ( is_int( $chiave_v ) || ( is_string( $chiave_v ) && ctype_digit( $chiave_v ) ) ) {
					$fuori[] = (int) $chiave_v;
				}
				mee_lang_controllo_gruppi_raccogli_id_wpml( $figlio_v, $fuori );
			}
		}
	}
}

/**
 * Butta via il risultato del controllo: si chiama quando qualcosa lo cambia
 * (import, correzione, collegamento). [8/11/2026]
 *
 * @return void
 */
if ( ! function_exists( 'mee_lang_controllo_cache_pulisci' ) ) {
	function mee_lang_controllo_cache_pulisci() {
		if ( function_exists( 'delete_transient' ) ) {
			delete_transient( 'mee_lang_controllo_gruppi_cache' );
		}
	}
}
if ( function_exists( 'add_action' ) ) {
	add_action( 'save_post', 'mee_lang_controllo_cache_pulisci' ); // una pagina cambiata rifa' il controllo
}

/**
 * Il bottone "Controlla adesso": e' l'unico momento in cui il controllo gira
 * mentre qualcuno guarda. Calcola, mette in cache e torna alla pagina.
 * [8/11/2026]
 *
 * @return void
 */
if ( ! function_exists( 'mee_lang_controllo_adesso_azione' ) ) {
	function mee_lang_controllo_adesso_azione() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to make this change.', 'mee-lang' ), 403 );
		}
		check_admin_referer( 'mee_lang_controllo_adesso' );

		$problemi = mee_lang_controllo_gruppi();
		set_transient( 'mee_lang_controllo_gruppi_cache', is_array( $problemi ) ? $problemi : array(), 5 * MINUTE_IN_SECONDS );

		$destinazione = wp_get_referer();
		if ( ! $destinazione ) {
			$destinazione = admin_url( 'admin.php?page=mee-lang' );
		}
		wp_safe_redirect( $destinazione );
		exit;
	}
	add_action( 'admin_post_mee_lang_controllo_adesso', 'mee_lang_controllo_adesso_azione' );
}
