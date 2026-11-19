<?php
/**
 * mee-lang - WooCommerce: il prodotto tradotto, le varianti, i termini.
 *
 * QUESTO E' IL PEZZO CHE WPML FA PAGARE A PARTE, e per questo sta qui dentro
 * senza costare niente in piu'.
 *
 * Il modello (scritto per esteso perche' non si discute):
 * 1. un prodotto tradotto e' un post `product` VERO, collegato col gruppo di
 *    mee-lang (`mee_lang_gruppo`). Niente tabella nostra per i prodotti: la
 *    copia e' una pagina come tutte le altre, e le funzioni di relazioni.php
 *    valgono anche per lei;
 * 2. prezzo e disponibilita' si sincronizzano dall'originale alla copia. Se il
 *    cliente scrive un prezzo DIVERSO per una lingua, quello vince: sulla copia
 *    si segna `_mee_lang_prezzo_a_mano` = 1 e da quel momento la
 *    sincronizzazione non la tocca piu';
 * 3. lo SKU NON si copia mai: WooCommerce lo vuole unico su tutto il sito. La
 *    copia nasce senza `_sku` e mee_lang_woo_sku() restituisce quello
 *    dell'originale a chi lo chiede;
 * 4. le varianti sono figlie (`post_parent`) del prodotto. La variante tradotta
 *    e' figlia del prodotto tradotto e porta `_mee_lang_variante_di` = ID della
 *    variante originale;
 * 5. gli attributi che sono tassonomia (`pa_*`) si traducono come le categorie;
 *    quelli a testo libero si copiano come sono;
 * 6. categorie e tag di prodotto si traducono come TERMINI VERI della stessa
 *    tassonomia, legati da tre term meta (i termini non hanno i post meta):
 *    `mee_lang`, `mee_lang_base`, `mee_lang_gruppo`;
 * 7. la fonte non si tocca MAI. Disattivare mee-lang non deve rompere il
 *    negozio: se un prodotto tradotto resta orfano, il negozio va avanti.
 *
 * NESSUN gancio automatico su save_post_product: un salvataggio non deve mai
 * creare copie a sorpresa. La traduzione la fa il pannello o chi chiama
 * mee_lang_woo_crea_traduzione() a mano.
 *
 * Regole dure rispettate: funzioni procedurali con prefisso `mee_lang_`,
 * commenti in italiano, niente classi, nessuna chiamata di rete, nessun
 * `suppress_filters`, e ogni funzione ha la sua guardia perche' WooCommerce
 * puo' non esserci.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * Chi siamo e cosa tocchiamo
 * ---------------------------------------------------------------------- */

/**
 * WooCommerce c'e' E il cliente ha acceso l'interruttore del negozio?
 *
 * Servono tutte e due le cose: avere WooCommerce installato non vuol dire
 * volerlo tradurre. Il filtro c'e' perche' cosi' si puo' provare il modulo
 * senza avere WooCommerce davvero (le prove in PHP puro lo usano).
 */
if ( ! function_exists( 'mee_lang_woo_attivo' ) ) {
	function mee_lang_woo_attivo() {
		$c_e = class_exists( 'WooCommerce' ) || function_exists( 'wc_get_product' );
		/* [30/10/2026] Di serie ACCESO (il readme promette il negozio incluso): il valore 0 c'e'
		   solo se l'utente l'ha salvato spento. */
		$acceso = (bool) get_option( 'mee_lang_woocommerce', 1 );
		return (bool) apply_filters( 'mee_lang_woo_attivo', ( $c_e && $acceso ) );
	}
}

/**
 * I tipi di contenuto del negozio che si traducono. Filtrabile: domani un
 * modulo in piu' puo' aggiungerne uno senza toccare questo file.
 */
if ( ! function_exists( 'mee_lang_woo_tipi' ) ) {
	function mee_lang_woo_tipi() {
		return (array) apply_filters( 'mee_lang_woo_tipi', array( 'product' ) );
	}
}

/**
 * Le tassonomie del negozio che si traducono. `product_cat` e `product_tag`
 * sono le due di WooCommerce; gli attributi `pa_*` si aggiungono da soli in
 * mee_lang_woo_tassonomie_del_prodotto(), perche' dipendono dal prodotto.
 */
if ( ! function_exists( 'mee_lang_woo_tassonomie' ) ) {
	function mee_lang_woo_tassonomie() {
		return (array) apply_filters( 'mee_lang_woo_tassonomie', array( 'product_cat', 'product_tag' ) );
	}
}

/**
 * I meta che la copia NON eredita dal giro generico di relazioni.php.
 *
 * I prezzi NON stanno qui per sbaglio: la copia li riceve DOPO, con
 * mee_lang_woo_sincronizza_prezzi(), che sa anche rispettare un prezzo scritto
 * a mano dal cliente. Se li copiasse il giro generico, un prezzo a mano verrebbe
 * calpestato al primo aggiornamento.
 */
if ( ! function_exists( 'mee_lang_woo_meta_da_non_copiare' ) ) {
	function mee_lang_woo_meta_da_non_copiare() {
		return (array) apply_filters(
			'mee_lang_woo_meta_da_non_copiare',
			array(
				'_sku',
				'_price',
				'_regular_price',
				'_sale_price',
				'_sale_price_dates_from',
				'_sale_price_dates_to',
				'_stock',
				'_stock_status',
				'_manage_stock',
				'_backorders',
				'_downloadable_files',
				'_mee_lang_variante_di',
				'_mee_lang_prezzo_a_mano',
			)
		);
	}
}

/**
 * I meta di prezzo e disponibilita' che si sincronizzano dall'originale.
 */
if ( ! function_exists( 'mee_lang_woo_meta_prezzi' ) ) {
	function mee_lang_woo_meta_prezzi() {
		return (array) apply_filters(
			'mee_lang_woo_meta_prezzi',
			array( '_regular_price', '_sale_price', '_price', '_sale_price_dates_from', '_sale_price_dates_to', '_stock', '_stock_status', '_manage_stock', '_backorders' )
		);
	}
}

/**
 * Il prodotto e' un prodotto vero del negozio?
 */
if ( ! function_exists( 'mee_lang_woo_e_prodotto' ) ) {
	function mee_lang_woo_e_prodotto( $post_id ) {
		$post_id = (int) $post_id;
		if ( $post_id <= 0 || ! function_exists( 'get_post_type' ) ) {
			return false;
		}
		return in_array( (string) get_post_type( $post_id ), mee_lang_woo_tipi(), true );
	}
}

/* -------------------------------------------------------------------------
 * Lo SKU: mai copiato, sempre leggibile
 * ---------------------------------------------------------------------- */

/**
 * Lo SKU di una copia tradotta: quello dell'ORIGINALE.
 *
 * La copia non ha un suo `_sku` (sarebbe un doppione, e WooCommerce lo rifiuta).
 * Chi ha bisogno dello SKU partendo dalla copia usa questa funzione, non
 * get_post_meta( $copia, '_sku' ).
 *
 * Torna stringa vuota se non c'e' ne' la copia ne' l'originale.
 */
if ( ! function_exists( 'mee_lang_woo_sku' ) ) {
	function mee_lang_woo_sku( $copia_id ) {
		$copia_id = (int) $copia_id;
		if ( $copia_id <= 0 ) {
			return '';
		}

		$originale = 0;
		if ( function_exists( 'mee_lang_base_id' ) ) {
			$originale = (int) mee_lang_base_id( $copia_id );
		}
		if ( $originale <= 0 ) {
			$originale = (int) get_post_meta( $copia_id, 'mee_lang_base', true );
		}
		if ( $originale <= 0 ) {
			return '';
		}

		$sku = get_post_meta( $originale, '_sku', true );
		return is_scalar( $sku ) ? trim( (string) $sku ) : '';
	}
}

/* -------------------------------------------------------------------------
 * Prezzi e disponibilita': la sincronizzazione
 * ---------------------------------------------------------------------- */

/**
 * Il cliente ha scritto un prezzo DIVERSO per questa lingua?
 */
if ( ! function_exists( 'mee_lang_woo_prezzo_a_mano' ) ) {
	function mee_lang_woo_prezzo_a_mano( $copia_id ) {
		return (bool) get_post_meta( (int) $copia_id, '_mee_lang_prezzo_a_mano', true );
	}
}

/**
 * Segna che il prezzo di questa copia e' stato deciso a mano: da qui in poi la
 * sincronizzazione non lo tocca piu'. E' una promessa fatta al cliente.
 */
if ( ! function_exists( 'mee_lang_woo_segna_prezzo_a_mano' ) ) {
	function mee_lang_woo_segna_prezzo_a_mano( $copia_id, $a_mano = true ) {
		$copia_id = (int) $copia_id;
		if ( $copia_id <= 0 ) {
			return false;
		}
		if ( $a_mano ) {
			update_post_meta( $copia_id, '_mee_lang_prezzo_a_mano', 1 );
		} else {
			delete_post_meta( $copia_id, '_mee_lang_prezzo_a_mano' );
		}
		return true;
	}
}

/**
 * Copia prezzo e disponibilita' dall'originale alla copia.
 *
 * NON tocca la copia se il cliente ha scritto un prezzo a mano
 * (`_mee_lang_prezzo_a_mano` = 1): quella e' una decisione sua, non un dato da
 * allineare. Vale anche per lo stock: se il prezzo e' a mano, il resto della
 * scheda resta suo.
 *
 * Torna true se ha scritto, false se non ha toccato niente (prezzo a mano,
 * originale che non esiste, copia senza base).
 */
if ( ! function_exists( 'mee_lang_woo_sincronizza_prezzi' ) ) {
	function mee_lang_woo_sincronizza_prezzi( $copia_id ) {
		$copia_id = (int) $copia_id;
		if ( $copia_id <= 0 ) {
			return false;
		}
		if ( mee_lang_woo_prezzo_a_mano( $copia_id ) ) {
			return false;
		}

		$originale = (int) get_post_meta( $copia_id, 'mee_lang_base', true );
		if ( $originale <= 0 && function_exists( 'mee_lang_base_id' ) ) {
			$originale = (int) mee_lang_base_id( $copia_id );
		}
		/* Se la copia E' la base (o non ha base) non c'e' niente da sincronizzare. */
		if ( $originale <= 0 || $originale === $copia_id ) {
			return false;
		}
		if ( ! function_exists( 'get_post' ) || ! get_post( $originale ) ) {
			return false;
		}

		foreach ( mee_lang_woo_meta_prezzi() as $chiave ) {
			$valore = get_post_meta( $originale, $chiave, true );
			if ( '' === $valore || null === $valore ) {
				delete_post_meta( $copia_id, $chiave );
				continue;
			}
			update_post_meta( $copia_id, $chiave, $valore );
		}

		return true;
	}
}

/* -------------------------------------------------------------------------
 * Le varianti
 * ---------------------------------------------------------------------- */

/**
 * La variante tradotta di una variante (0 se non c'e').
 *
 * La corrispondenza sta in un meta sulla variante TRADOTTA
 * (`_mee_lang_variante_di` = ID della variante originale): niente tabella
 * nostra, e si trova con una query sola per prodotto.
 */
if ( ! function_exists( 'mee_lang_woo_variante_tradotta' ) ) {
	function mee_lang_woo_variante_tradotta( $variante_id, $copia_id = 0 ) {
		$variante_id = (int) $variante_id;
		if ( $variante_id <= 0 || ! function_exists( 'get_posts' ) ) {
			return 0;
		}

		$args = array(
			'post_type'      => 'product_variation',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key,WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- variant lookup by meta is the feature
			'meta_key'       => '_mee_lang_variante_di',
			'meta_value'     => $variante_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- meta value is the lookup key
			'no_found_rows'  => true,
		);
		if ( $copia_id > 0 ) {
			$args['post_parent'] = (int) $copia_id;
		}

		$trovate = get_posts( $args );
		if ( ! empty( $trovate ) ) {
			return (int) $trovate[0];
		}
		return 0;
	}
}

/**
 * Le varianti di un prodotto (figlie, come vuole WooCommerce).
 */
if ( ! function_exists( 'mee_lang_woo_varianti_di' ) ) {
	function mee_lang_woo_varianti_di( $prodotto_id ) {
		$prodotto_id = (int) $prodotto_id;
		if ( $prodotto_id <= 0 || ! function_exists( 'get_posts' ) ) {
			return array();
		}
		return (array) get_posts(
			array(
				'post_type'      => 'product_variation',
				'post_status'    => 'any',
				'post_parent'    => $prodotto_id,
				'posts_per_page' => 200,
				'orderby'        => 'menu_order ID',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
	}
}

/**
 * Crea (o ritrova) le varianti tradotte di un prodotto.
 *
 * Idempotente: se la variante tradotta c'e' gia' (per `_mee_lang_variante_di`)
 * non la ricrea e non la tocca. La copia nasce FIGLIA del prodotto tradotto.
 *
 * Torna array `variante_originale => variante_tradotta` (solo quelle fatte).
 */
if ( ! function_exists( 'mee_lang_woo_crea_varianti' ) ) {
	function mee_lang_woo_crea_varianti( $prodotto_id, $copia_id, $lingua ) {
		$prodotto_id = (int) $prodotto_id;
		$copia_id    = (int) $copia_id;
		$lingua      = strtolower( trim( (string) $lingua ) );
		if ( $prodotto_id <= 0 || $copia_id <= 0 || '' === $lingua ) {
			return array();
		}
		if ( ! function_exists( 'get_post' ) || ! get_post( $copia_id ) ) {
			return array();
		}

		$fatte = array();
		foreach ( mee_lang_woo_varianti_di( $prodotto_id ) as $variante ) {
			$variante_id = isset( $variante->ID ) ? (int) $variante->ID : 0;
			if ( $variante_id <= 0 ) {
				continue;
			}

			$gia = mee_lang_woo_variante_tradotta( $variante_id, $copia_id );
			if ( $gia > 0 && get_post( $gia ) ) {
				$fatte[ $variante_id ] = $gia;
				continue;
			}

			$titolo = isset( $variante->post_title ) ? (string) $variante->post_title : '';
			$nuova  = wp_insert_post(
				array(
					'post_type'    => 'product_variation',
					/* Lo stato dell'originale: una variante spenta (private) resta spenta anche tradotta (beam, 31/10). */
					'post_status'  => ( isset( $variante->post_status ) && 'private' === $variante->post_status ) ? 'private' : 'publish',
					'post_title'   => $titolo,
					'post_content' => isset( $variante->post_content ) ? (string) $variante->post_content : '',
					'post_excerpt' => isset( $variante->post_excerpt ) ? (string) $variante->post_excerpt : '',
					'post_name'    => (string) ( $variante->post_name ?? ( 'variante-' . $variante_id ) ) . '-' . $lingua,
					'post_parent'  => $copia_id,
					'menu_order'   => (int) ( $variante->menu_order ?? 0 ),
				),
				true
			);
			if ( ! $nuova || is_wp_error( $nuova ) ) {
				continue;
			}
			$nuova = (int) $nuova;

			$da_non_copiare = mee_lang_woo_meta_da_non_copiare();
			$meta           = get_post_meta( $variante_id );
			if ( is_array( $meta ) ) {
				foreach ( $meta as $chiave => $valori ) {
					if ( in_array( (string) $chiave, $da_non_copiare, true ) ) {
						continue;
					}
					foreach ( (array) $valori as $valore ) {
						update_post_meta( $nuova, (string) $chiave, maybe_unserialize( $valore ) );
					}
				}
			}

			update_post_meta( $nuova, '_mee_lang_variante_di', $variante_id );
			update_post_meta( $nuova, 'mee_lang', $lingua );
			update_post_meta( $nuova, 'mee_lang_base', $variante_id );
			mee_lang_woo_sincronizza_prezzi( $nuova );

			$fatte[ $variante_id ] = $nuova;
		}

		return $fatte;
	}
}

/* -------------------------------------------------------------------------
 * I termini: categorie, tag e attributi-tassonomia
 * ---------------------------------------------------------------------- */

/**
 * La lingua di un termine (stringa vuota se il termine non e' passato da noi).
 */
if ( ! function_exists( 'mee_lang_woo_lingua_del_termine' ) ) {
	function mee_lang_woo_lingua_del_termine( $term_id ) {
		$term_id = (int) $term_id;
		if ( $term_id <= 0 || ! function_exists( 'get_term_meta' ) ) {
			return '';
		}
		$lingua = get_term_meta( $term_id, 'mee_lang', true );
		if ( ! is_scalar( $lingua ) || '' === trim( (string) $lingua ) ) {
			$lingua = get_term_meta( $term_id, 'mee_lang_termine', true );
		}
		return is_scalar( $lingua ) ? strtolower( trim( (string) $lingua ) ) : '';
	}
}

/**
 * Le tassonomie pubbliche di mee-lang, indipendenti dall'interruttore WooCommerce.
 */
if ( ! function_exists( 'mee_lang_tassonomie_termini' ) ) {
	function mee_lang_tassonomie_termini() {
		return array( 'category', 'post_tag', 'product_cat', 'product_tag' );
	}
}

/**
 * [19/11/2026] Ordine del titolare: «La categoria e' unica e va applicata a tutte le lingue.»
 * Come «Not translatable» di WPML: una tassonomia non traducibile ha UN termine per tutte le
 * lingue, e il plugin non lo sostituisce, non lo rimappa e non lo copia. Di serie category e
 * post_tag; l'opzione mee_lang_tassonomie_non_traducibili cambia l'elenco. product_cat e
 * product_tag restano tradotte (decisione separata).
 */
if ( ! function_exists( 'mee_lang_tassonomie_non_traducibili' ) ) {
	function mee_lang_tassonomie_non_traducibili() {
		return (array) ( function_exists( 'get_option' ) ? get_option( 'mee_lang_tassonomie_non_traducibili', array( 'category', 'post_tag' ) ) : array( 'category', 'post_tag' ) );
	}
}
if ( ! function_exists( 'mee_lang_tassonomia_traducibile' ) ) {
	function mee_lang_tassonomia_traducibile( $tassonomia ) {
		return ! in_array( (string) $tassonomia, mee_lang_tassonomie_non_traducibili(), true );
	}
}

/**
 * [19/11/2026] Fonde le copie per lingua di un termine non traducibile in UNO: gli articoli
 * passano al termine base (quello della lingua del sito, o $base se chi chiama lo sa), le
 * copie rimaste vuote si cancellano, il termine base perde lingua e gruppo e vale per tutte
 * le lingue. Idempotente. Torna quante copie ha cancellato.
 *
 * @param array  $gruppo     lingua => term_id.
 * @param string $tassonomia La tassonomia, deve essere non traducibile.
 * @param int    $base       Il termine che resta (0 = quello della lingua del sito).
 */
if ( ! function_exists( 'mee_lang_fondi_termini' ) ) {
	function mee_lang_fondi_termini( $gruppo, $tassonomia, $base = 0 ) {
		$gruppo = array_filter( array_map( 'intval', (array) $gruppo ) );
		if ( array() === $gruppo || mee_lang_tassonomia_traducibile( $tassonomia ) ) {
			return 0;
		}
		$sito = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
		$base = in_array( (int) $base, $gruppo, true ) ? (int) $base : ( isset( $gruppo[ $sito ] ) ? (int) $gruppo[ $sito ] : (int) reset( $gruppo ) );
		if ( ! get_term( $base, $tassonomia ) ) {
			return 0;
		}
		$cancellate = 0;
		foreach ( array_unique( $gruppo ) as $id ) {
			if ( $id === $base || ! get_term( $id, $tassonomia ) ) {
				continue;
			}
			$oggetti = get_objects_in_term( $id, $tassonomia );
			foreach ( is_wp_error( $oggetti ) ? array() : (array) $oggetti as $oggetto ) {
				wp_set_object_terms( (int) $oggetto, array( $base ), $tassonomia, true );
				wp_remove_object_terms( (int) $oggetto, array( $id ), $tassonomia );
			}
			/* Si cancella solo una copia rimasta davvero vuota. */
			$rimasti = get_objects_in_term( $id, $tassonomia );
			if ( ! is_wp_error( $rimasti ) && array() === (array) $rimasti && wp_delete_term( $id, $tassonomia ) ) {
				++$cancellate;
			}
		}
		foreach ( array( 'mee_lang', 'mee_lang_gruppo', 'mee_lang_base', 'mee_lang_termine', 'mee_lang_termine_gruppo', 'mee_lang_termine_base' ) as $chiave ) {
			delete_term_meta( $base, $chiave );
		}
		return $cancellate;
	}
}

/**
 * [19/11/2026] I termini non traducibili ancora in copia per lingua (sito importato prima
 * del 19/11): i gruppi di due o piu' termini e le copie in un'altra lingua senza gruppo, che
 * si fondono nel termine con lo stesso slug se c'e'. Torna chiave => array( tassonomia, gruppo ).
 */
if ( ! function_exists( 'mee_lang_termini_da_fondere' ) ) {
	function mee_lang_termini_da_fondere() {
		$fuori = array();
		$sito  = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
		foreach ( mee_lang_tassonomie_non_traducibili() as $tassonomia ) {
			$termini = get_terms( array( 'taxonomy' => (string) $tassonomia, 'hide_empty' => false ) );
			foreach ( is_array( $termini ) ? $termini : array() as $termine ) {
				$id     = (int) $termine->term_id;
				$gruppo = mee_lang_woo_termini_del_gruppo( $id );
				$lingua = mee_lang_woo_lingua_del_termine( $id );
				if ( count( $gruppo ) < 2 ) {
					if ( '' === $lingua || $lingua === $sito ) {
						continue;
					}
					$gruppo = array( $lingua => $id );
					foreach ( (array) get_terms( array( 'taxonomy' => (string) $tassonomia, 'slug' => (string) $termine->slug, 'hide_empty' => false ) ) as $uguale ) {
						$lingua_uguale = mee_lang_woo_lingua_del_termine( (int) $uguale->term_id );
						if ( (int) $uguale->term_id !== $id && ( '' === $lingua_uguale || $lingua_uguale === $sito ) ) {
							$gruppo[ $sito ] = (int) $uguale->term_id;
							break;
						}
					}
				}
				ksort( $gruppo );
				$fuori[ $tassonomia . ':' . implode( ',', $gruppo ) ] = array( 'tassonomia' => (string) $tassonomia, 'gruppo' => $gruppo );
			}
		}
		return $fuori;
	}
}

/** [19/11/2026] Il bottone «Fix» del controllo struttura: fonde tutto. Torna le copie cancellate. */
if ( ! function_exists( 'mee_lang_fondi_tutti_i_termini' ) ) {
	function mee_lang_fondi_tutti_i_termini() {
		$cancellate = 0;
		foreach ( mee_lang_termini_da_fondere() as $da_fondere ) {
			$cancellate += mee_lang_fondi_termini( $da_fondere['gruppo'], $da_fondere['tassonomia'] );
		}
		return $cancellate;
	}
}

/** [19/11/2026] La carta del controllo struttura (null se non c'e' niente da fondere). */
if ( ! function_exists( 'mee_lang_termini_doppi_problema' ) ) {
	function mee_lang_termini_doppi_problema() {
		$quanti = count( mee_lang_termini_da_fondere() );
		if ( $quanti <= 0 ) {
			return null;
		}
		/* translators: %d: how many categories or tags exist in one copy per language. */
		$testo  = sprintf( _n( '%d category or tag exists in one copy per language. Merge the copies into one?', '%d categories and tags exist in one copy per language. Merge the copies into one?', $quanti, 'mee-lang' ), $quanti );
		$perche = __( 'A category is the same in every language. Posts of every copy move to the category of the site language, then the copies left empty are deleted. Product categories are not touched.', 'mee-lang' );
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

/**
 * L'ID del termine di un gruppo nella lingua chiesta, solo se esiste davvero.
 */
if ( ! function_exists( 'mee_lang_termine_in_lingua' ) ) {
	function mee_lang_termine_in_lingua( $term_id, $lingua ) {
		$id = mee_lang_woo_termine_in_lingua( $term_id, $lingua );
		if ( $id <= 0 || ! function_exists( 'get_term' ) ) {
			return 0;
		}
		$termine = get_term( $id );
		return $termine && ! is_wp_error( $termine ) ? $id : 0;
	}
}

/**
 * Sostituisce un termine con il fratello della lingua visitata.
 */
if ( ! function_exists( 'mee_lang_filtra_termini_per_lingua' ) ) {
	function mee_lang_filtra_termini_per_lingua( $termini ) {
		$lingua = function_exists( 'mee_lang_lingua_corrente' ) ? (string) mee_lang_lingua_corrente() : '';
		if ( '' === $lingua || ! is_array( $termini ) ) {
			return $termini;
		}
		$fuori = array();
		foreach ( $termini as $termine ) {
			$id = is_object( $termine ) && isset( $termine->term_id ) ? (int) $termine->term_id : (int) $termine;
			if ( $id <= 0 ) {
				continue;
			}
			$tassonomia = is_object( $termine ) && isset( $termine->taxonomy ) ? (string) $termine->taxonomy : '';
			if ( '' === $tassonomia && function_exists( 'get_term' ) ) {
				$intero     = get_term( $id );
				$tassonomia = $intero && ! is_wp_error( $intero ) && isset( $intero->taxonomy ) ? (string) $intero->taxonomy : '';
			}
			if ( '' !== $tassonomia && ! mee_lang_tassonomia_traducibile( $tassonomia ) ) {
				$fuori[] = $termine;
				continue;
			}
			$meta_lingua = mee_lang_woo_lingua_del_termine( $id );
			if ( '' !== $meta_lingua && $meta_lingua !== $lingua ) {
				$id = mee_lang_termine_in_lingua( $id, $lingua );
				if ( $id <= 0 ) {
					continue;
				}
			}
			if ( is_object( $termine ) && function_exists( 'get_term' ) ) {
				$termine = get_term( $id );
			}
			$fuori[] = $termine;
		}
		return $fuori;
	}
}

/**
 * Porta i link degli archivi alla lingua del visitatore.
 */
if ( ! function_exists( 'mee_lang_term_link' ) ) {
	function mee_lang_term_link( $url, $term, $tassonomia = '' ) {
		$id = is_object( $term ) && isset( $term->term_id ) ? (int) $term->term_id : (int) $term;
		$lingua = $id > 0 ? mee_lang_woo_lingua_del_termine( $id ) : '';
		/* [19/11/2026] Categoria unica: il link segue la lingua che si sta guardando (/nl/2026/). */
		if ( '' !== (string) $tassonomia && ! mee_lang_tassonomia_traducibile( $tassonomia ) ) {
			$lingua = ( function_exists( 'is_admin' ) && is_admin() ) || ! function_exists( 'mee_lang_lingua_corrente' ) ? '' : (string) mee_lang_lingua_corrente();
		}
		if ( '' === $lingua || ! function_exists( 'mee_lang_lingua_del_sito' ) || $lingua === mee_lang_lingua_del_sito() ) {
			return $url;
		}
		$parti = wp_parse_url( (string) $url );
		if ( ! is_array( $parti ) || empty( $parti['path'] ) ) {
			return $url;
		}
		$casa = wp_parse_url( home_url( '/' ) );
		$base = is_array( $casa ) && isset( $casa['path'] ) ? trim( (string) $casa['path'], '/' ) : '';
		$percorso = ltrim( (string) $parti['path'], '/' );
		if ( '' !== $base && 0 === strpos( $percorso, $base . '/' ) ) {
			$percorso = substr( $percorso, strlen( $base ) + 1 );
		}
		if ( 0 === strpos( $percorso, $lingua . '/' ) ) {
			return $url;
		}
		$nuovo = trailingslashit( home_url() ) . $lingua . '/' . $percorso;
		return trailingslashit( $nuovo );
	}
}

/**
 * Sostituisce le relazioni dei post con i termini disponibili nella lingua corrente.
 */
if ( ! function_exists( 'mee_lang_filtra_termini_post' ) ) {
	function mee_lang_filtra_termini_post( $termini, $post_id = 0, $tassonomia = '' ) {
		if ( '' !== (string) $tassonomia && ! in_array( (string) $tassonomia, mee_lang_tassonomie_termini(), true ) ) {
			return $termini;
		}
		return mee_lang_filtra_termini_per_lingua( $termini );
	}
}

/** Filtra i termini di un post, mantenendo invariati attributi e tassonomie estranee. */
if ( ! function_exists( 'mee_lang_filtra_wp_get_object_terms' ) ) {
	function mee_lang_filtra_wp_get_object_terms( $termini, $object_ids, $tassonomie, $args ) {
		$tassonomie = (array) $tassonomie;
		if ( ! array_intersect( $tassonomie, mee_lang_tassonomie_termini() ) ) {
			return $termini;
		}
		return mee_lang_filtra_termini_per_lingua( $termini );
	}
}

if ( ! defined( 'MEE_LANG_TERMINI_GANCI' ) ) {
	define( 'MEE_LANG_TERMINI_GANCI', true );
	add_filter( 'term_link', 'mee_lang_term_link', 10, 3 );
	add_filter( 'get_the_terms', 'mee_lang_filtra_termini_post', 10, 3 );
	add_filter( 'wp_get_object_terms', 'mee_lang_filtra_wp_get_object_terms', 10, 4 );
}

/**
 * Il gruppo di un termine: array `lingua => term_id` (vuoto se non c'e').
 */
if ( ! function_exists( 'mee_lang_woo_termini_del_gruppo' ) ) {
	function mee_lang_woo_termini_del_gruppo( $term_id ) {
		$term_id = (int) $term_id;
		if ( $term_id <= 0 || ! function_exists( 'get_term_meta' ) ) {
			return array();
		}
		$gruppo = get_term_meta( $term_id, 'mee_lang_gruppo', true );
		if ( ! is_array( $gruppo ) ) {
			$gruppo = get_term_meta( $term_id, 'mee_lang_termine_gruppo', true );
		}
		if ( ! is_array( $gruppo ) ) {
			return array();
		}
		$pulito = array();
		foreach ( $gruppo as $lingua => $id ) {
			$lingua = strtolower( trim( (string) $lingua ) );
			$id     = (int) $id;
			if ( '' === $lingua || $id <= 0 ) {
				continue;
			}
			$pulito[ $lingua ] = $id;
		}
		return $pulito;
	}
}

/**
 * Il termine del gruppo nella lingua chiesta (0 se non c'e').
 *
 * Non crea niente: guarda e basta. Se il gruppo non c'e' ma il termine e' gia'
 * nella lingua chiesta, torna il termine stesso.
 */
if ( ! function_exists( 'mee_lang_woo_termine_in_lingua' ) ) {
	function mee_lang_woo_termine_in_lingua( $term_id, $lingua ) {
		$term_id = (int) $term_id;
		$lingua  = strtolower( trim( (string) $lingua ) );
		if ( $term_id <= 0 || '' === $lingua ) {
			return 0;
		}
		if ( mee_lang_woo_lingua_del_termine( $term_id ) === $lingua ) {
			return $term_id;
		}
		$gruppo = mee_lang_woo_termini_del_gruppo( $term_id );
		return isset( $gruppo[ $lingua ] ) ? (int) $gruppo[ $lingua ] : 0;
	}
}

/**
 * Scrive il gruppo su OGNI termine che ne fa parte (come per i post: ogni
 * termine deve sapere da solo quali fratelli ha).
 */
if ( ! function_exists( 'mee_lang_woo_scrivi_gruppo_termini' ) ) {
	function mee_lang_woo_scrivi_gruppo_termini( $gruppo ) {
		$gruppo = is_array( $gruppo ) ? $gruppo : array();
		foreach ( $gruppo as $lingua => $id ) {
			$id = (int) $id;
			if ( $id <= 0 ) {
				continue;
			}
			update_term_meta( $id, 'mee_lang_gruppo', $gruppo );
			update_term_meta( $id, 'mee_lang', strtolower( (string) $lingua ) );
		}
		return $gruppo;
	}
}

/**
 * Crea (o ritrova) il termine tradotto di un termine, nella lingua chiesta.
 *
 * Il nome si traduce con mee_lang_traduci_testo() se il motore c'e'; se no si
 * copia il nome originale (e il cliente lo scrive a mano nel pannello).
 *
 * Idempotente: se il termine del gruppo c'e' gia', torna quello. Il gruppo si
 * scrive su TUTTI i membri, non solo sull'ultimo nato.
 *
 * Torna l'ID del termine tradotto, 0 se non si e' potuto.
 */
if ( ! function_exists( 'mee_lang_woo_traduci_termine' ) ) {
	function mee_lang_woo_traduci_termine( $term_id, $tassonomia, $lingua ) {
		$term_id    = (int) $term_id;
		$tassonomia = (string) $tassonomia;
		$lingua     = strtolower( trim( (string) $lingua ) );
		if ( $term_id <= 0 || '' === $tassonomia || '' === $lingua ) {
			return 0;
		}
		if ( ! function_exists( 'get_term' ) ) {
			return 0;
		}

		$termine = get_term( $term_id, $tassonomia );
		if ( ! $termine || is_wp_error( $termine ) ) {
			return 0;
		}

		/* C'e' gia'? Allora si torna quello, senza creare doppioni. */
		$gia = mee_lang_woo_termine_in_lingua( $term_id, $lingua );
		if ( $gia > 0 && get_term( $gia, $tassonomia ) ) {
			return $gia;
		}

		$nome = (string) $termine->name;
		if ( function_exists( 'mee_lang_traduci_testo' ) ) {
			$tradotto = mee_lang_traduci_testo( $nome, mee_lang_woo_lingua_base_del_termine( $term_id ), $lingua, $tassonomia );
			if ( is_string( $tradotto ) && '' !== trim( $tradotto ) && ! is_wp_error( $tradotto ) ) {
				$nome = $tradotto;
			}
		}

		$slug = (string) ( $termine->slug ?? '' );
		if ( '' === $slug ) {
			$slug = sanitize_title( $nome );
		}

		$nuovo = wp_insert_term( $nome, $tassonomia, array( 'slug' => $slug . '-' . $lingua ) );
		if ( is_wp_error( $nuovo ) || ! is_array( $nuovo ) || empty( $nuovo['term_id'] ) ) {
			return 0;
		}
		$nuovo_id = (int) $nuovo['term_id'];

		/* La descrizione si copia: e' testo del cliente, non si inventa. */
		if ( ! empty( $termine->description ) && function_exists( 'wp_update_term' ) ) {
			wp_update_term( $nuovo_id, $tassonomia, array( 'description' => (string) $termine->description ) );
		}

		$base = (int) get_term_meta( $term_id, 'mee_lang_base', true );
		if ( $base <= 0 ) {
			$base = (int) get_term_meta( $term_id, 'mee_lang_termine_base', true );
		}
		if ( $base <= 0 ) {
			$base = $term_id;
		}
		update_term_meta( $nuovo_id, 'mee_lang', $lingua );
		update_term_meta( $nuovo_id, 'mee_lang_base', $base );

		$gruppo          = mee_lang_woo_termini_del_gruppo( $term_id );
		$gruppo[ mee_lang_woo_lingua_base_del_termine( $term_id ) ] = $base;
		$gruppo[ $lingua ] = $nuovo_id;
		mee_lang_woo_scrivi_gruppo_termini( $gruppo );

		return $nuovo_id;
	}
}

/**
 * La lingua base di un termine: il termine della lingua base del gruppo, se
 * c'e', altrimenti la lingua del sito. E' il `$da` da dare al motore.
 */
if ( ! function_exists( 'mee_lang_woo_lingua_base_del_termine' ) ) {
	function mee_lang_woo_lingua_base_del_termine( $term_id ) {
		$base = (int) get_term_meta( (int) $term_id, 'mee_lang_base', true );
		if ( $base <= 0 ) {
			$base = (int) get_term_meta( (int) $term_id, 'mee_lang_termine_base', true );
		}
		$sito = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
		foreach ( mee_lang_woo_termini_del_gruppo( $term_id ) as $lingua => $id ) {
			if ( (int) $id === $base && '' !== (string) $lingua ) {
				return (string) $lingua;
			}
		}
		$lingua_terna = mee_lang_woo_lingua_del_termine( $term_id );
		if ( '' !== $lingua_terna ) {
			return $lingua_terna;
		}
		return $sito;
	}
}

/**
 * Le tassonomie che riguardano QUEL prodotto: le due del negozio piu' gli
 * attributi `pa_*` che il prodotto usa davvero.
 */
if ( ! function_exists( 'mee_lang_woo_tassonomie_del_prodotto' ) ) {
	function mee_lang_woo_tassonomie_del_prodotto( $prodotto_id ) {
		$prodotto_id = (int) $prodotto_id;
		$tassonomie  = mee_lang_woo_tassonomie();

		if ( $prodotto_id > 0 && function_exists( 'get_post_taxonomies' ) ) {
			foreach ( (array) get_post_taxonomies( $prodotto_id ) as $tassonomia ) {
				$tassonomia = (string) $tassonomia;
				if ( '' !== $tassonomia && 0 === strpos( $tassonomia, 'pa_' ) && ! in_array( $tassonomia, $tassonomie, true ) ) {
					$tassonomie[] = $tassonomia;
				}
			}
		}

		return array_values( array_unique( $tassonomie ) );
	}
}

/**
 * Traduce i termini del prodotto e li assegna alla copia.
 *
 * Si parte dai termini dell'ORIGINALE (non da quelli della copia, che il giro
 * generico ha copiato uguali): per ognuno si crea/ritrova il termine tradotto
 * e si mette sulla copia. Un termine che non si riesce a tradurre non fa
 * fallire niente: si tiene quello che c'era.
 *
 * Torna array `tassonomia => array( term_id tradotti )`.
 */
if ( ! function_exists( 'mee_lang_woo_termini_del_prodotto' ) ) {
	function mee_lang_woo_termini_del_prodotto( $prodotto_id, $copia_id, $lingua ) {
		$prodotto_id = (int) $prodotto_id;
		$copia_id    = (int) $copia_id;
		$lingua      = strtolower( trim( (string) $lingua ) );
		if ( $prodotto_id <= 0 || $copia_id <= 0 || '' === $lingua ) {
			return array();
		}
		if ( ! function_exists( 'wp_get_object_terms' ) || ! function_exists( 'wp_set_object_terms' ) ) {
			return array();
		}

		$assegnati = array();
		foreach ( mee_lang_woo_tassonomie_del_prodotto( $prodotto_id ) as $tassonomia ) {
			$termini = wp_get_object_terms( $prodotto_id, $tassonomia, array( 'fields' => 'ids' ) );
			if ( is_wp_error( $termini ) || empty( $termini ) ) {
				continue;
			}

			$nuovi = array();
			foreach ( (array) $termini as $term_id ) {
				$term_id = (int) $term_id;
				if ( $term_id <= 0 ) {
					continue;
				}
				$tradotto = mee_lang_woo_traduci_termine( $term_id, $tassonomia, $lingua );
				$nuovi[]  = $tradotto > 0 ? $tradotto : $term_id;
			}

			$nuovi = array_values( array_unique( array_filter( array_map( 'intval', $nuovi ) ) ) );
			if ( empty( $nuovi ) ) {
				continue;
			}
			wp_set_object_terms( $copia_id, $nuovi, $tassonomia );
			$assegnati[ $tassonomia ] = $nuovi;
		}

		return $assegnati;
	}
}

/* -------------------------------------------------------------------------
 * Il prodotto tradotto: la funzione che fa tutto
 * ---------------------------------------------------------------------- */

/**
 * Crea il prodotto tradotto in una lingua: copia, prezzi, varianti, termini.
 *
 * E' la porta d'ingresso del modulo. Torna l'ID della copia, 0 se non si e'
 * potuto (prodotto inesistente, lingua sbagliata, copia gia' presente).
 *
 * I passi sono nell'ordine in cui devono stare:
 * 1. la copia del post (con relazioni.php, che copia i meta generici);
 * 2. lo SKU si TOGLIE (WooCommerce lo vuole unico);
 * 3. i prezzi si sincronizzano (e il prezzo a mano non si tocca);
 * 4. le varianti tradotte, figlie della copia;
 * 5. i termini tradotti (categorie, tag, attributi-tassonomia).
 */
/**
 * I passi che rendono un prodotto tradotto un prodotto VERO del negozio.
 *
 * Si chiama da due posti e deve poterlo fare senza danno:
 * 1. da mee_lang_woo_crea_traduzione(), che e' la porta diretta;
 * 2. dal gancio `mee_lang_traduzione_creata`, che scatta anche quando la copia
 *    la crea il giro generico (la CODA: coda.php:564 chiama
 *    mee_lang_crea_traduzione() e non conosce il negozio).
 *
 * Per questo e' IDEMPOTENTE e si ricorda cosa ha gia' fatto: chiamarla due
 * volte sullo stesso prodotto non duplica varianti, non ricrea termini e non
 * risincronizza niente. La memoria e' un array statico: vive per la richiesta,
 * che e' esattamente quanto serve.
 *
 * Non fa NIENTE se il modulo del negozio non e' attivo (WooCommerce assente o
 * interruttore spento) o se il post non e' un prodotto: cosi' il gancio
 * generico non paga niente su un sito che non vende.
 *
 * @param int    $copia_id    ID della copia appena creata.
 * @param int    $originale_id ID del prodotto di partenza (0 = si legge dal meta).
 * @param string $lingua      Codice della lingua di arrivo.
 * @return bool true se ha lavorato, false se non c'era niente da fare.
 */
if ( ! function_exists( 'mee_lang_woo_dopo_copia' ) ) {
	function mee_lang_woo_dopo_copia( $copia_id, $originale_id = 0, $lingua = '' ) {
		static $gia_fatti = array();

		$copia_id = (int) $copia_id;
		if ( $copia_id <= 0 ) {
			return false;
		}
		/* Gia' fatto in questa richiesta: si esce SUBITO, prima di qualunque
		   query. E' la ragione per cui la coda e la porta diretta possono
		   chiamarla tutte e due. */
		if ( isset( $gia_fatti[ $copia_id ] ) ) {
			return false;
		}

		if ( ! mee_lang_woo_attivo() ) {
			return false;
		}
		if ( ! mee_lang_woo_e_prodotto( $copia_id ) ) {
			return false;
		}

		$originale_id = (int) $originale_id;
		if ( $originale_id <= 0 ) {
			$originale_id = (int) get_post_meta( $copia_id, 'mee_lang_base', true );
		}
		if ( $originale_id <= 0 ) {
			return false;
		}

		$lingua = strtolower( trim( (string) $lingua ) );
		if ( '' === $lingua ) {
			$lingua = function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( $copia_id ) : '';
		}
		if ( '' === $lingua ) {
			return false;
		}

		$gia_fatti[ $copia_id ] = true;

		/* 1. I meta del negozio che NON si copiano.
		   Il giro generico di relazioni.php copia TUTTI i meta tranne i suoi
		   (relazioni.php:246-257): _sku e _downloadable_files non sono fra i
		   suoi, e senza queste righe finivano sulla copia tradotta. Lo SKU
		   perche' WooCommerce lo vuole unico su tutto il sito, i file
		   scaricabili perche' i link ai file non si duplicano. I prezzi NON si
		   perdono: si rimettono al passo 2 con la sincronizzazione. */
		foreach ( mee_lang_woo_meta_da_non_copiare() as $chiave_da_togliere ) {
			delete_post_meta( $copia_id, (string) $chiave_da_togliere );
		}

		/* 2. Prezzi e disponibilita'. */
		mee_lang_woo_sincronizza_prezzi( $copia_id );

		/* 3. Le varianti tradotte, figlie della copia. */
		mee_lang_woo_crea_varianti( $originale_id, $copia_id, $lingua );

		/* 4. I termini tradotti (categorie, tag, attributi-tassonomia). */
		mee_lang_woo_termini_del_prodotto( $originale_id, $copia_id, $lingua );

		return true;
	}
}

if ( ! function_exists( 'mee_lang_woo_crea_traduzione' ) ) {
	function mee_lang_woo_crea_traduzione( $prodotto_id, $lingua ) {
		$prodotto_id = (int) $prodotto_id;
		$lingua      = strtolower( trim( (string) $lingua ) );
		if ( $prodotto_id <= 0 || '' === $lingua ) {
			return 0;
		}
		if ( ! mee_lang_woo_e_prodotto( $prodotto_id ) ) {
			return 0;
		}

		/* 1. La copia del post: la logica e' di relazioni.php, non si riscrive. */
		if ( ! function_exists( 'mee_lang_crea_traduzione' ) ) {
			return 0;
		}
		$copia_id = (int) mee_lang_crea_traduzione( $prodotto_id, $lingua );
		if ( $copia_id <= 0 ) {
			return 0;
		}

		/* 2-5. I passi del negozio: SKU e file digitali via, prezzi al passo,
		   varianti e termini tradotti. Stanno in una funzione sola perche' li
		   deve poter chiamare ANCHE il gancio sulla creazione generica (vedi
		   mee_lang_woo_dopo_copia() e il gancio in fondo al file). */
		mee_lang_woo_dopo_copia( $copia_id, $prodotto_id, $lingua );

		/**
		 * Dopo che un prodotto tradotto e' nato: chi vuole (un modulo di
		 * sincronizzazione, un'agenzia) si aggancia qui.
		 */
		do_action( 'mee_lang_woo_traduzione_creata', $copia_id, $prodotto_id, $lingua );

		return $copia_id;
	}
}

/**
 * I prodotti che si possono tradurre: SEMPRE quelli della lingua base, mai le
 * copie. La lingua chiesta serve solo al chiamante per scegliere cosa mostrare.
 *
 * [8/10/2026] CORRETTO. Prima, per una lingua non base, questa funzione cercava
 * i post che avevano GIA' quella lingua: cioe' i prodotti gia' tradotti, il
 * contrario di quello che serve. Il difetto non si vedeva perche'
 * mee_lang_woo_conteggio() la chiamava solo con la lingua del sito. Adesso
 * c'e' una strada sola per tutti: si parte dalla lingua base e chi chiama filtra
 * con mee_lang_id_copia().
 *
 * Si legge solo quando il pannello lo chiede (mai a ogni pagina).
 * Torna array di oggetti post, al massimo 200.
 */
if ( ! function_exists( 'mee_lang_woo_prodotti_da_tradurre' ) ) {
	function mee_lang_woo_prodotti_da_tradurre( $lingua = '', $tipo = 'product' ) {
		if ( ! function_exists( 'get_posts' ) ) {
			return array();
		}

		$sito = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';

		/* La lingua chiesta si valida e basta: la query parte SEMPRE dalla
		   lingua base, perche' e' quella che contiene i prodotti da tradurre. */
		$lingua = strtolower( trim( (string) $lingua ) );
		if ( '' === $lingua ) {
			$lingua = $sito;
		}
		if ( function_exists( 'mee_lang_lingue_disponibili' ) && '' !== $lingua ) {
			$disponibili = mee_lang_lingue_disponibili();
			if ( ! isset( $disponibili[ $lingua ] ) ) {
				return array();
			}
		}

		$args = array(
			'post_type'      => (string) $tipo,
			'post_status'    => 'publish',
			'posts_per_page' => 200,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
			/* I prodotti della lingua base: quelli col meta uguale alla lingua
			   del sito, PIU' quelli che il meta non ce l'hanno ancora (sono
			   nati prima di mee-lang, e sono comunque prodotti da tradurre). */
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- meta_query is the feature itself
			'meta_query'     => array(
				'relation' => 'OR',
				array(
					'key'   => 'mee_lang',
					'value' => $sito,
				),
				array(
					'key'     => 'mee_lang',
					'compare' => 'NOT EXISTS',
				),
			),
		);

		return (array) get_posts( $args );
	}
}

/**
 * Quanti prodotti sono gia' tradotti in una lingua. Torna
 * `array( 'tradotte', 'totali' )`, come mee_lang_conteggio_traduzioni().
 */
if ( ! function_exists( 'mee_lang_woo_conteggio' ) ) {
	function mee_lang_woo_conteggio( $lingua ) {
		$sito      = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
		$lingua    = strtolower( trim( (string) $lingua ) );
		$prodotti  = mee_lang_woo_prodotti_da_tradurre( $sito );
		$tradotte  = 0;
		foreach ( $prodotti as $prodotto ) {
			$id = isset( $prodotto->ID ) ? (int) $prodotto->ID : 0;
			if ( $id <= 0 || '' === $lingua ) {
				continue;
			}
			/* Il gruppo si legge da relazioni.php, NON dal pannello: il modulo
			   del negozio deve funzionare anche dove pannello.php non c'e'
			   (prove in PHP puro, coda, un sito che carica solo il negozio).
			   Prima si usava mee_lang_id_copia() di pannello.php: fuori dal
			   pannello quella funzione non esiste, la guardia function_exists
			   falliva e il conteggio tornava sempre 0 — un numero che mente. */
			if ( function_exists( 'mee_lang_gruppo' ) ) {
				$gruppo = mee_lang_gruppo( $id );
				if ( isset( $gruppo[ $lingua ] ) && (int) $gruppo[ $lingua ] > 0 ) {
					$tradotte++;
				}
			}
		}
		return array(
			'tradotte' => $tradotte,
			'totali'   => count( $prodotti ),
		);
	}
}

/* -------------------------------------------------------------------------
 * I ganci: la coda passa di qui
 *
 * LA CODA NON CONOSCE IL NEGOZIO. coda.php:564 chiama mee_lang_crea_traduzione()
 * e basta: per un prodotto creerebbe una copia senza SKU tolto, senza prezzi,
 * senza varianti e senza termini tradotti. Invece di toccare coda.php (che non
 * e' nostro e serve tutte le pagine), ci agganciamo al gancio che relazioni.php
 * accende alla fine di ogni copia riuscita.
 *
 * Il gancio e' GENERICO di proposito: mee_lang_woo_dopo_copia() esce subito se
 * il post non e' un prodotto o se il modulo del negozio non e' attivo, quindi
 * su un sito di sole pagine non costa niente.
 * ---------------------------------------------------------------------- */

if ( ! function_exists( 'mee_lang_woo_gancio_traduzione_creata' ) ) {
	function mee_lang_woo_gancio_traduzione_creata( $copia_id, $originale_id = 0, $lingua = '' ) {
		mee_lang_woo_dopo_copia( $copia_id, $originale_id, $lingua );
	}
}

/* -------------------------------------------------------------------------
 * [31/10/2026] Prezzo e scorta restano allineati anche DOPO la copia.
 * Provato su WordPress vero: cambiando la taglia M dell'originale (15 -> 18 euro,
 * scorta 7 -> 3) la copia tedesca restava a 15 euro e 7 pezzi, e una vendita sulla
 * copia non toccava l'originale: lo stesso pezzo si vendeva due volte. Questo non
 * crea copie (vedi sopra: nessuna copia a sorpresa), allinea solo quelle che ci sono.
 * ---------------------------------------------------------------------- */

/** Le copie tradotte di un prodotto o di una variante (chi ha mee_lang_base = lui). */
if ( ! function_exists( 'mee_lang_woo_copie_di' ) ) {
	function mee_lang_woo_copie_di( $originale_id ) {
		$originale_id = (int) $originale_id;
		if ( $originale_id <= 0 || ! function_exists( 'get_posts' ) ) {
			return array();
		}
		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'        => array( 'product', 'product_variation' ),
					'post_status'      => 'any',
					'posts_per_page'   => -1,
					'fields'           => 'ids',
					'suppress_filters' => false,
					/* Sul sito pubblico elenchi.php nasconde le altre lingue: senza questo una
					   vendita dalla pagina non trovava le copie (provato su WordPress vero, 31/10). */
					'mee_lang_senza_filtro' => true,
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key,WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- poche copie per prodotto, solo al salvataggio
					'meta_key'         => 'mee_lang_base',
					'meta_value'       => $originale_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				)
			)
		);
	}
}

/** Salvato l'originale (prodotto o variante): prezzo e scorta passano alle copie. */
if ( ! function_exists( 'mee_lang_woo_allinea_copie' ) ) {
	function mee_lang_woo_allinea_copie( $id ) {
		$id   = (int) $id;
		$base = (int) get_post_meta( $id, 'mee_lang_base', true );
		if ( $base > 0 && $base !== $id ) {
			return; // e' una copia: si allinea dall'originale, non il contrario
		}
		/* Variante accesa o spenta nell'originale: le sue traduzioni la seguono. */
		if ( 'product_variation' === get_post_type( $id ) ) {
			$stato = 'private' === get_post_status( $id ) ? 'private' : 'publish';
			foreach ( get_posts( array( 'post_type' => 'product_variation', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_mee_lang_variante_di', 'meta_value' => $id ) ) as $tradotta ) { // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key,WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- poche varianti, solo al salvataggio
				if ( get_post_status( (int) $tradotta ) !== $stato ) {
					wp_update_post( array( 'ID' => (int) $tradotta, 'post_status' => $stato ) );
				}
			}
		}
		foreach ( mee_lang_woo_copie_di( $id ) as $copia ) {
			if ( mee_lang_woo_sincronizza_prezzi( $copia ) && function_exists( 'wc_delete_product_transients' ) ) {
				wc_delete_product_transients( $copia );
			}
		}
	}
}

/**
 * La scorta e' UNA sola per tutte le lingue: venduto un pezzo in tedesco, cala
 * anche in italiano. Vale anche per le copie col prezzo a mano (il prezzo e' suo,
 * il magazzino no).
 */
if ( ! function_exists( 'mee_lang_woo_scorta_condivisa' ) ) {
	function mee_lang_woo_scorta_condivisa( $prodotto ) {
		static $in_corso = false;
		if ( $in_corso || ! is_object( $prodotto ) || ! method_exists( $prodotto, 'get_id' ) || ! function_exists( 'wc_update_product_stock' ) ) {
			return;
		}
		$id    = (int) $prodotto->get_id();
		$base  = (int) get_post_meta( $id, 'mee_lang_base', true );
		$base  = $base > 0 ? $base : $id;
		$tutti = array_unique( array_merge( array( $base ), mee_lang_woo_copie_di( $base ) ) );
		$quanti = $prodotto->get_stock_quantity();
		if ( count( $tutti ) < 2 || null === $quanti ) {
			return;
		}
		$in_corso = true;
		foreach ( $tutti as $altro ) {
			if ( (int) $altro !== $id ) {
				wc_update_product_stock( (int) $altro, $quanti, 'set' );
			}
		}
		$in_corso = false;
	}
}

if ( ! defined( 'MEE_LANG_WOOCOMMERCE' ) ) {
	define( 'MEE_LANG_WOOCOMMERCE', true );
	add_action( 'mee_lang_traduzione_creata', 'mee_lang_woo_gancio_traduzione_creata', 10, 3 );
	add_action( 'woocommerce_update_product', 'mee_lang_woo_allinea_copie', 20, 1 );
	add_action( 'woocommerce_update_product_variation', 'mee_lang_woo_allinea_copie', 20, 1 );
	add_action( 'woocommerce_product_set_stock', 'mee_lang_woo_scorta_condivisa', 10, 1 );
	add_action( 'woocommerce_variation_set_stock', 'mee_lang_woo_scorta_condivisa', 10, 1 );
}
