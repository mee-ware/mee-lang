<?php
/**
 * mee-lang - categorie e tag unici in tutte le lingue, in modo reversibile.
 *
 * [19/11/2026] Ordine del titolare: «La categoria e' unica e va applicata a tutte le lingue.»
 * E poi: «Se noi disinstalliamo mee-lang non tornano come prima le categorie... deve essere il
 * plugin stesso a farlo.»
 *
 * Quindi la fusione delle copie per lingua (import da WPML, sito gia' importato) NON cancella
 * niente: prima si salva la mappa articolo -> termini di prima, poi gli articoli passano al
 * termine base, le copie restano al loro posto (stessi id, stessi gruppi) con la marca
 * `mee_lang_fuso` e si nascondono da ogni elenco. «Undo the import» e la disinstallazione
 * rimettono ogni articolo nei termini di prima e tolgono le marche: WPML ritrova i suoi dati.
 *
 * Questo file si carica anche da uninstall.php: mee_lang_fusione_annulla() usa solo WordPress.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fonde le copie per lingua di un termine non traducibile nel termine base.
 *
 * @param array  $gruppo     lingua => term_id.
 * @param string $tassonomia La tassonomia, deve essere non traducibile.
 * @param int    $base       Il termine che resta (0 = quello della lingua del sito).
 * @return int Quante copie ha fuso.
 */
if ( ! function_exists( 'mee_lang_fondi_termini' ) ) {
	function mee_lang_fondi_termini( $gruppo, $tassonomia, $base = 0 ) {
		$gruppo     = array_filter( array_map( 'intval', (array) $gruppo ) );
		$tassonomia = (string) $tassonomia;
		if ( array() === $gruppo || ! function_exists( 'mee_lang_tassonomia_traducibile' ) || mee_lang_tassonomia_traducibile( $tassonomia ) ) {
			return 0;
		}
		$sito = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
		$base = in_array( (int) $base, $gruppo, true ) ? (int) $base : ( isset( $gruppo[ $sito ] ) ? (int) $gruppo[ $sito ] : (int) reset( $gruppo ) );
		if ( ! get_term( $base, $tassonomia ) ) {
			return 0;
		}
		$mappa = (array) get_option( 'mee_lang_termini_prima_fusione', array() );
		$fusi  = 0;
		foreach ( array_unique( $gruppo ) as $id ) {
			if ( $id === $base || ! get_term( $id, $tassonomia ) || '' !== (string) get_term_meta( $id, 'mee_lang_fuso', true ) ) {
				continue;
			}
			$oggetti = get_objects_in_term( $id, $tassonomia );
			$oggetti = is_wp_error( $oggetti ) ? array() : array_map( 'intval', (array) $oggetti );
			/* PRIMA di spostare: i termini di ogni articolo, id esatti, cosi' si torna indietro esattamente. */
			foreach ( $oggetti as $oggetto ) {
				if ( ! isset( $mappa[ $tassonomia ]['oggetti'][ $oggetto ] ) ) {
					$prima = wp_get_object_terms( $oggetto, $tassonomia, array( 'fields' => 'ids' ) );
					$mappa[ $tassonomia ]['oggetti'][ $oggetto ] = is_wp_error( $prima ) ? array() : array_map( 'intval', (array) $prima );
				}
			}
			$mappa[ $tassonomia ]['fusi'][] = $id;
			update_option( 'mee_lang_termini_prima_fusione', $mappa, false );
			foreach ( $oggetti as $oggetto ) {
				wp_set_object_terms( $oggetto, array( $base ), $tassonomia, true );
				wp_remove_object_terms( $oggetto, array( $id ), $tassonomia );
			}
			update_term_meta( $id, 'mee_lang_fuso', $base );
			++$fusi;
		}
		return $fusi;
	}
}

/**
 * I termini non traducibili ancora in copia per lingua: i gruppi con due o piu' termini non
 * fusi e le copie in un'altra lingua senza gruppo che hanno un termine con lo stesso slug.
 *
 * @return array chiave => array( 'tassonomia' => ..., 'gruppo' => lingua => term_id ).
 */
if ( ! function_exists( 'mee_lang_termini_da_fondere' ) ) {
	function mee_lang_termini_da_fondere() {
		$fuori = array();
		if ( ! function_exists( 'mee_lang_tassonomie_non_traducibili' ) || ! function_exists( 'mee_lang_woo_termini_del_gruppo' ) ) {
			return $fuori;
		}
		$sito   = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
		$valido = function ( $id ) {
			return get_term( (int) $id ) && '' === (string) get_term_meta( (int) $id, 'mee_lang_fuso', true );
		};
		foreach ( mee_lang_tassonomie_non_traducibili() as $tassonomia ) {
			$termini = get_terms( array( 'taxonomy' => (string) $tassonomia, 'hide_empty' => false ) );
			foreach ( is_array( $termini ) ? $termini : array() as $termine ) {
				$id = (int) $termine->term_id;
				if ( ! $valido( $id ) ) {
					continue;
				}
				$gruppo = array_filter( mee_lang_woo_termini_del_gruppo( $id ), $valido );
				if ( count( $gruppo ) < 2 ) {
					$lingua = mee_lang_woo_lingua_del_termine( $id );
					if ( '' === $lingua || $lingua === $sito ) {
						continue;
					}
					$gruppo = array();
					foreach ( (array) get_terms( array( 'taxonomy' => (string) $tassonomia, 'slug' => (string) $termine->slug, 'hide_empty' => false ) ) as $uguale ) {
						$lingua_uguale = mee_lang_woo_lingua_del_termine( (int) $uguale->term_id );
						if ( (int) $uguale->term_id !== $id && $valido( (int) $uguale->term_id ) && ( '' === $lingua_uguale || $lingua_uguale === $sito ) ) {
							$gruppo = array( $sito => (int) $uguale->term_id, $lingua => $id );
							break;
						}
					}
					if ( array() === $gruppo ) {
						continue;
					}
				}
				ksort( $gruppo );
				$fuori[ $tassonomia . ':' . implode( ',', $gruppo ) ] = array( 'tassonomia' => (string) $tassonomia, 'gruppo' => $gruppo );
			}
		}
		return $fuori;
	}
}

/** Fonde tutto quello che c'e' da fondere. Torna le copie fuse. */
if ( ! function_exists( 'mee_lang_fondi_tutti_i_termini' ) ) {
	function mee_lang_fondi_tutti_i_termini() {
		$fusi = 0;
		foreach ( mee_lang_termini_da_fondere() as $da_fondere ) {
			$fusi += mee_lang_fondi_termini( $da_fondere['gruppo'], $da_fondere['tassonomia'] );
		}
		return $fusi;
	}
}

/**
 * [23/11/2026] Revisione wordpress.org: il Fix a mano della carta delle categorie sposta articoli di tutto il sito,
 * quindi chi lo preme deve poter modificare ognuno di quegli articoli. Vero solo se li puo' modificare tutti.
 */
if ( ! function_exists( 'mee_lang_puo_fondere_tutti' ) ) {
	function mee_lang_puo_fondere_tutti() {
		if ( ! function_exists( 'current_user_can' ) || ! function_exists( 'mee_lang_termini_da_fondere' ) ) {
			return true;
		}
		foreach ( mee_lang_termini_da_fondere() as $da_fondere ) {
			foreach ( (array) $da_fondere['gruppo'] as $id ) {
				$oggetti = get_objects_in_term( (int) $id, (string) $da_fondere['tassonomia'] );
				foreach ( is_wp_error( $oggetti ) ? array() : (array) $oggetti as $oggetto ) {
					if ( ! current_user_can( 'edit_post', (int) $oggetto ) ) {
						return false;
					}
				}
			}
		}
		return true;
	}
}

/**
 * Riavvolge la fusione: ogni articolo torna nei termini di prima, le marche spariscono,
 * la mappa si cancella. Lo chiamano «Undo the import» e uninstall.php.
 *
 * @return int Quanti articoli sono tornati com'erano.
 */
if ( ! function_exists( 'mee_lang_fusione_annulla' ) ) {
	function mee_lang_fusione_annulla() {
		$mappa   = (array) get_option( 'mee_lang_termini_prima_fusione', array() );
		$rimessi = 0;
		foreach ( $mappa as $tassonomia => $dati ) {
			/* Prima via le marche: le copie tornano visibili anche a get_terms. */
			foreach ( (array) ( $dati['fusi'] ?? array() ) as $id ) {
				delete_term_meta( (int) $id, 'mee_lang_fuso' );
			}
			foreach ( (array) ( $dati['oggetti'] ?? array() ) as $oggetto => $ids ) {
				wp_set_object_terms( (int) $oggetto, array_map( 'intval', (array) $ids ), (string) $tassonomia );
				++$rimessi;
			}
		}
		delete_option( 'mee_lang_termini_prima_fusione' );
		delete_option( 'mee_lang_fusione_fatta' );
		return $rimessi;
	}
}

/**
 * Le copie fuse non escono in nessun elenco: checklist, Quick Edit, REST categories/tags,
 * selettori ed elenchi del front passano tutti da get_terms (WP_Term_Query).
 */
if ( ! function_exists( 'mee_lang_termini_nascondi_fusi' ) ) {
	function mee_lang_termini_nascondi_fusi( $clausole, $tassonomie, $argomenti ) {
		global $wpdb;
		if ( ! isset( $clausole['where'] ) || ! isset( $wpdb->termmeta ) ) {
			return $clausole;
		}
		$clausole['where'] .= " AND NOT EXISTS ( SELECT 1 FROM {$wpdb->termmeta} mee_lang_fm WHERE mee_lang_fm.term_id = t.term_id AND mee_lang_fm.meta_key = 'mee_lang_fuso' )";
		return $clausole;
	}
	add_filter( 'terms_clauses', 'mee_lang_termini_nascondi_fusi', 10, 3 );
}

/**
 * Il termine base di una copia fusa, cercata per slug con una query diretta (le copie sono
 * nascoste a get_terms): i vecchi indirizzi delle copie restano aperti invece di dare 404.
 *
 * @param string $slug       Lo slug della copia.
 * @param string $tassonomia La tassonomia.
 * @return WP_Term|null
 */
if ( ! function_exists( 'mee_lang_termine_fuso_dallo_slug' ) ) {
	function mee_lang_termine_fuso_dallo_slug( $slug, $tassonomia ) {
		global $wpdb;
		if ( ! isset( $wpdb->termmeta ) ) {
			return null;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$base    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT m.meta_value FROM {$wpdb->terms} t INNER JOIN {$wpdb->term_taxonomy} x ON x.term_id = t.term_id INNER JOIN {$wpdb->termmeta} m ON m.term_id = t.term_id AND m.meta_key = 'mee_lang_fuso' WHERE t.slug = %s AND x.taxonomy = %s LIMIT 1", (string) $slug, (string) $tassonomia ) );
		$termine = $base > 0 ? get_term( $base, (string) $tassonomia ) : null;
		return $termine && ! is_wp_error( $termine ) ? $termine : null;
	}
}

/**
 * La fusione parte da sola, UNA volta, alla prima apertura del pannello su un sito gia'
 * importato (con il vecchio plugin spento). L'opzione tiene la versione che l'ha fatta.
 *
 * @return int Le copie fuse.
 */
if ( ! function_exists( 'mee_lang_fusione_automatica' ) ) {
	function mee_lang_fusione_automatica() {
		if ( '' !== (string) get_option( 'mee_lang_fusione_fatta', '' ) || array() === (array) get_option( 'mee_lang_import_fatto', array() ) ) {
			return 0;
		}
		if ( function_exists( 'mee_lang_altro_plugin_attivo' ) && mee_lang_altro_plugin_attivo() ) {
			return 0;
		}
		$fusi = mee_lang_fondi_tutti_i_termini();
		update_option( 'mee_lang_fusione_fatta', function_exists( 'mee_lang_versione' ) ? (string) mee_lang_versione() : '1', false );
		return $fusi;
	}
	add_action( 'admin_init', 'mee_lang_fusione_automatica' );
}

/** La carta del controllo struttura, per rifarla a mano (null se non c'e' niente da fondere). */
if ( ! function_exists( 'mee_lang_termini_doppi_problema' ) ) {
	function mee_lang_termini_doppi_problema() {
		$quanti = count( mee_lang_termini_da_fondere() );
		if ( $quanti <= 0 ) {
			return null;
		}
		/* translators: %d: how many categories or tags exist in one copy per language. */
		$testo  = sprintf( _n( '%d category or tag exists in one copy per language. Merge the copies into one?', '%d categories and tags exist in one copy per language. Merge the copies into one?', $quanti, 'mee-lang' ), $quanti );
		$perche = __( 'A category is the same in every language. Posts of every copy move to the category of the site language and the copies are hidden. «Undo the import» puts everything back. Product categories are not touched.', 'mee-lang' );
		return array(
			'id'      => 'termini_doppi',
			'chiave'  => 'termini_doppi',
			'tipo'    => 'termini_doppi',
			'testo'   => $testo,
			'perche'  => $perche,
			'applica' => array(),
		);
	}
}
