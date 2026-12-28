<?php
/**
 * mee-lang - le relazioni fra una pagina e le sue traduzioni.
 *
 * Portato da mee-table-fixed/includes/translated-pages.php (238 righe), che era
 * scritto per i CORSI di mee-table: qui cambia il prefisso (mee_lang_ al posto
 * di meetab_) e sparisce ogni assunzione sui corsi, sugli shortcode e sui
 * locali. La logica delle tre strade (Polylang attivo / WPML attivo / nessuno
 * dei due) e' quella di casa, non una riscrittura.
 *
 * Meta propri di mee-lang (NON piu' meetab_*):
 * - mee_lang          codice lingua del post (es. "en");
 * - mee_lang_base     ID del post della lingua base;
 * - mee_lang_gruppo   array lingua => ID, scritto su OGNI membro del gruppo;
 * - mee_lang_impronta data di ultima modifica dell'originale AL MOMENTO DELLA
 *                     COPIA: serve a dire "questa traduzione e' vecchia"
 *                     senza rileggere il contenuto a ogni pagina (vedi
 *                     mee_lang_da_aggiornare()).
 *
 * Regole dure: nessuna chiamata di rete, nessun suppress_filters, niente SQL a
 * mano (solo wp_insert_post/wp_update_post/update_post_meta), nessuno shortcode
 * di mee-table.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Le chiavi dei NOSTRI meta: quando si copia un post non vanno ricopiate.
 *
 * Senza questo elenco la copia si porterebbe dietro la lingua dell'originale e
 * il gruppo vecchio, e il post appena creato risulterebbe subito tradotto in
 * una lingua che non e' la sua.
 */
function mee_lang_meta_nostri() {
	return array( 'mee_lang', 'mee_lang_base', 'mee_lang_gruppo' );
}

/**
 * La lingua di un post: il meta mee_lang, se c'e'.
 *
 * Torna stringa vuota quando il post non e' ancora passato da mee-lang: in quel
 * caso chi chiama decide (di solito si prende la lingua del sito).
 */
if ( ! function_exists( 'mee_lang_lingua_del_post' ) ) {
	function mee_lang_lingua_del_post( $post_id ) {
		$lingua = get_post_meta( (int) $post_id, 'mee_lang', true );
		if ( ! is_string( $lingua ) ) {
			return '';
		}
		return strtolower( trim( $lingua ) );
	}
}

/**
 * Scrive la lingua base sul post: una sola volta, per non coprire un valore
 * piu' preciso che c'e' gia' (per esempio l'originale di un gruppo vecchio).
 */
function mee_lang_assicura_lingua_base( $post_id, $lingua_base ) {
	$post_id     = (int) $post_id;
	$lingua_base = strtolower( trim( (string) $lingua_base ) );
	if ( $post_id <= 0 || '' === $lingua_base ) {
		return;
	}
	if ( '' === mee_lang_lingua_del_post( $post_id ) ) {
		update_post_meta( $post_id, 'mee_lang', $lingua_base );
	}
}

/**
 * Toglie un ID da un gruppo e aggiorna il meta di TUTTI i membri rimasti.
 *
 * Si scrive il gruppo su ogni membro (non solo su uno) perche' ogni pagina del
 * gruppo deve sapere da sola quali sorelle ha: se un giorno una copia viene
 * scollegata a mano, le altre la vedono subito.
 */
function mee_lang_scrivi_gruppo( $gruppo, $escludi = 0 ) {
	$escludi = (int) $escludi;
	$scritti = 0;
	foreach ( (array) $gruppo as $id ) {
		$id = (int) $id;
		if ( $id <= 0 || $id === $escludi ) {
			continue;
		}
		update_post_meta( $id, 'mee_lang_gruppo', $gruppo );
		++$scritti;
	}
	/* Il gruppo cambia hreflang, canonical e link alle traduzioni: le cache di pagina
	   non devono servire la versione di prima. */
	if ( $scritti > 0 && function_exists( 'mee_lang_controllo_cache_pulisci' ) ) {
		mee_lang_controllo_cache_pulisci();
	}
}

/**
 * Il gruppo di traduzione di un post: array lingua => ID.
 *
 * Legge il meta mee_lang_gruppo; se manca (post mai tradotto) costruisce il
 * gruppo minimo con dentro solo il post stesso, nella sua lingua o in quella
 * del sito. Non interroga il database per cercare "sorelle": se il meta non
 * c'e', quel post non ha traduzioni e va bene cosi'.
 */
function mee_lang_gruppo( $post_id ) {
	$post_id = (int) $post_id;
	if ( $post_id <= 0 ) {
		return array();
	}

	$gruppo = get_post_meta( $post_id, 'mee_lang_gruppo', true );
	if ( ! is_array( $gruppo ) || empty( $gruppo ) ) {
		$lingua = mee_lang_lingua_del_post( $post_id );
		if ( '' === $lingua ) {
			$lingua = mee_lang_lingua_del_sito();
		}
		return array( $lingua => $post_id );
	}

	$pulito = array();
	foreach ( $gruppo as $lingua => $id ) {
		$lingua = strtolower( trim( (string) $lingua ) );
		$id     = (int) $id;
		if ( '' === $lingua || $id <= 0 ) {
			continue;
		}
		/* [17/11/2026] Una copia nel cestino non e' una copia (Breed: il trattino portava a "You cannot edit this item because it is in the Trash"). Il meta resta: se la copia torna dal cestino rientra da sola nel gruppo. */
		if ( function_exists( 'get_post_status' ) && 'trash' === get_post_status( $id ) ) {
			continue;
		}
		$pulito[ $lingua ] = $id;
	}

	if ( empty( $pulito ) ) {
		return array( mee_lang_lingua_del_sito() => $post_id );
	}

	return $pulito;
}

/* Moduli tradotti con WPML: import + rendering lingua corrente. */
if ( ! function_exists( 'mee_lang_moduli_servizio_tipi' ) ) {
	function mee_lang_moduli_servizio_tipi() {
		$servizio = array( 'mc4wp-form', 'wpcf7_contact_form', 'elementor_library' );
		if ( function_exists( 'apply_filters' ) ) {
			$servizio = (array) apply_filters( 'mee_lang_tipi_servizio', $servizio );
		}
		$fuori = array();
		foreach ( $servizio as $tipo ) {
			$tipo = trim( (string) $tipo );
			if ( '' !== $tipo ) {
				$fuori[] = $tipo;
			}
		}
		return array_values( array_unique( $fuori ) );
	}
}

if ( ! function_exists( 'mee_lang_modulo_id_nella_lingua' ) ) {
	function mee_lang_modulo_id_nella_lingua( $id ) {
		$id = (int) $id;
		if ( $id <= 0 || ! function_exists( 'get_post' ) ) {
			return $id;
		}
		$post = get_post( $id );
		if ( ! is_object( $post ) || ! isset( $post->post_type ) ) {
			return $id;
		}
		$tipi = function_exists( 'mee_lang_moduli_servizio_tipi' ) ? mee_lang_moduli_servizio_tipi() : array();
		if ( ! in_array( (string) $post->post_type, $tipi, true ) ) {
			return $id;
		}
		if ( ! function_exists( 'mee_lang_gruppo' ) ) {
			return $id;
		}
		$gruppo = mee_lang_gruppo( $id );
		if ( ! is_array( $gruppo ) || empty( $gruppo ) ) {
			return $id;
		}
		$lingua = function_exists( 'mee_lang_lingua_corrente' ) ? mee_lang_lingua_corrente() : '';
		$lingua = strtolower( trim( (string) $lingua ) );
		if ( '' === $lingua || ! isset( $gruppo[ $lingua ] ) ) {
			return $id;
		}
		$nuovo = (int) $gruppo[ $lingua ];
		return $nuovo > 0 ? $nuovo : $id;
	}
}

if ( ! function_exists( 'mee_lang_moduli_tradotti_shortcode' ) ) {
	function mee_lang_moduli_tradotti_shortcode( $output = false, $tag = '', $attr = array(), $matches = array() ) {
		if ( ! is_array( $attr ) || ! isset( $attr['id'] ) ) {
			return $output;
		}
		/* [5/11/2026] Contact Form 7 scrive l'id come hash: come fa lui, prima l'hash, poi il numero. Col cast a intero «1a2b3c4» diventava il post 1. */
		$scritto = trim( (string) $attr['id'] );
		$modulo  = function_exists( 'wpcf7_get_contact_form_by_hash' ) ? wpcf7_get_contact_form_by_hash( $scritto ) : null;
		if ( is_object( $modulo ) && method_exists( $modulo, 'id' ) ) {
			$id = (int) $modulo->id();
		} elseif ( ctype_digit( $scritto ) ) {
			$id = (int) $scritto;
		} else {
			return $output;
		}
		if ( $id <= 0 ) {
			return $output;
		}
		$nuovo_id = mee_lang_modulo_id_nella_lingua( $id );
		if ( $nuovo_id <= 0 || $nuovo_id === $id ) {
			return $output;
		}

		$args = (array) $attr;
		$args['id'] = (string) $nuovo_id;

		$callback = null;
		if ( is_string( $tag ) && $tag !== '' ) {
			if ( isset( $GLOBALS['shortcode_tags'][ $tag ] ) && is_callable( $GLOBALS['shortcode_tags'][ $tag ] ) ) {
				$callback = $GLOBALS['shortcode_tags'][ $tag ];
			} elseif ( isset( $GLOBALS['__shortcode'][ $tag ] ) && is_callable( $GLOBALS['__shortcode'][ $tag ] ) ) {
				$callback = $GLOBALS['__shortcode'][ $tag ];
			}
		}
		if ( null !== $callback ) {
			$contenuto = null;
			if ( is_array( $matches ) && isset( $matches[5] ) ) {
				$contenuto = $matches[5];
			}
			return call_user_func( $callback, $args, $contenuto, $tag );
		}

		if ( is_array( $matches ) && isset( $matches[0] ) && is_string( $matches[0] ) ) {
			return (string) preg_replace( '/\bid\s*=\s*["\']' . preg_quote( $scritto, '/' ) . '["\']/', 'id="' . $nuovo_id . '"', (string) $matches[0], 1 );
		}
		return $output;
	}
}

if ( function_exists( 'add_filter' ) ) {
	add_filter( 'pre_do_shortcode_tag', 'mee_lang_moduli_tradotti_shortcode', 10, 4 );
}

/**
 * L'ID della traduzione di un post nella lingua base.
 *
 * Stessa strada di meetab_base_language_page() (translated-pages.php:33):
 * prima Polylang, poi WPML, altrimenti il nostro meta mee_lang_base.
 *
 * [30/9/2026] IL CONTROLLO PUBLISH NON SI TOGLIE. Su un sito cliente (Breed con
 * WPML vero) la traduzione trovata era la BOZZA di una prova vecchia e la
 * pagina italiana usciva 404, con gli hreflang che puntavano alla pagina
 * olandese. Se il post trovato non e' pubblicato si scarta e si torna al post
 * di partenza: meglio la pagina che si sta guardando di una pagina che non
 * esiste.
 */
function mee_lang_base_id( $post_id ) {
	$post_id = (int) $post_id;
	if ( $post_id <= 0 ) {
		return 0;
	}

	$lingua_base = mee_lang_lingua_del_sito();
	$id          = 0;

	if ( function_exists( 'pll_get_post' ) ) {
		/* Polylang: chiede la traduzione in una lingua precisa. */
		$id = (int) pll_get_post( $post_id, $lingua_base );
	} elseif ( has_filter( 'wpml_object_id' ) ) {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro di WPML, non nostro
		$id = (int) apply_filters( 'wpml_object_id', $post_id, (string) get_post_type( $post_id ), false, $lingua_base );
	} else {
		/* Il post puo' essere gia' quello della lingua base. */
		if ( mee_lang_lingua_del_post( $post_id ) === $lingua_base ) {
			return $post_id;
		}
		$id = (int) get_post_meta( $post_id, 'mee_lang_base', true );
	}

	/* Solo le pagine pubblicate: una bozza e' un guasto, non una traduzione. */
	if ( $id > 0 && 'publish' === get_post_status( $id ) ) {
		return $id;
	}

	return $post_id;
}

/**
 * Crea la copia di un post nella lingua chiesta e la collega al gruppo.
 *
 * Torna l'ID nuovo, oppure 0 se non riesce o se la traduzione esiste gia'.
 *
 * Si copia TUTTO, perche' una pagina WordPress non e' solo il suo testo:
 * - il testo (post_content, post_excerpt, post_title);
 * - lo slug (originale + "-" + lingua);
 * - TUTTI i post meta in un colpo solo (get_post_meta senza chiave), compresi
 *   _elementor_data, _thumbnail_id e _wp_page_template. Senza i meta un sito
 *   fatto con Elementor perde tutto il contenuto della pagina: e' il rischio
 *   numero 2 del progetto. I soli meta che NON si copiano sono i nostri tre;
 * - le tassonomie del post (categorie, tag, tassonomie proprie).
 */
function mee_lang_crea_traduzione( $post_id, $lingua, $titolo = '' ) {
	$post_id = (int) $post_id;
	$lingua  = strtolower( trim( (string) $lingua ) );

	if ( $post_id <= 0 || '' === $lingua ) {
		return 0;
	}
	/* La copia si crea solo nella lingua del sito o nell'UNICA lingua di
	   traduzione: qualunque altro codice, anche da un invio a mano, non
	   produce niente. */
	if ( function_exists( 'mee_lang_lingua_del_sito' ) ) {
		$sito_ok = (string) mee_lang_lingua_del_sito();
		$trad_ok = function_exists( 'mee_lang_lingua_traduzione' ) ? (string) mee_lang_lingua_traduzione() : '';
		if ( $lingua !== $sito_ok && $lingua !== $trad_ok ) {
			return 0;
		}
	} elseif ( ! isset( mee_lang_lingue_disponibili()[ $lingua ] ) ) {
		return 0;
	}

	$originale = get_post( $post_id );
	if ( ! $originale ) {
		return 0;
	}

	$gruppo      = mee_lang_gruppo( $post_id );
	$lingua_base = mee_lang_lingua_del_post( $post_id );
	if ( '' === $lingua_base ) {
		$lingua_base = mee_lang_lingua_del_sito();
	}

	/* La lingua base non si traduce in se stessa. */
	if ( $lingua === $lingua_base ) {
		return 0;
	}

	/* Se la traduzione c'e' gia' nel gruppo non si crea un doppione.
	   Un ID morto (post cancellato) non conta come traduzione: se no la
	   lingua resterebbe senza pagina per sempre. */
	if ( isset( $gruppo[ $lingua ] ) && (int) $gruppo[ $lingua ] > 0 && get_post( (int) $gruppo[ $lingua ] ) && 'trash' !== get_post_status( (int) $gruppo[ $lingua ] ) ) {
		return 0;
	}

	$titolo = trim( (string) $titolo );
	if ( '' === $titolo ) {
		$titolo = (string) $originale->post_title;
	}
	$slug = (string) $originale->post_name;
	if ( '' === $slug ) {
		$slug = sanitize_title( (string) $originale->post_title );
	}

	$nuovo_id = wp_insert_post(
		array(
			'post_type'    => (string) $originale->post_type,
			/* [28/10/2026] «mee-lang non deve pubblicare mai niente
			   da solo». La copia nasce in bozza; la pubblica chi la scrive. */
			'post_status'  => 'draft',
			'post_title'   => wp_slash( $titolo ),
			'post_content' => wp_slash( (string) $originale->post_content ),
			'post_excerpt' => wp_slash( (string) $originale->post_excerpt ),
			'post_name'    => $slug . '-' . $lingua,
			'post_author'  => (int) $originale->post_author,
		),
		true
	);
	if ( ! $nuovo_id || is_wp_error( $nuovo_id ) ) {
		return 0;
	}
	$nuovo_id = (int) $nuovo_id;

	/* TUTTI i meta dell'originale tranne la lista nera (SEO, canonical, lock, etc.).
	   All'inizio _elementor_data si clona con wp_slash per preservare il layout. */
	$vietati_creazione = array_diff( mee_lang_meta_non_copiare(), array( '_elementor_data' ) );
	$vietati_creazione = array_merge( $vietati_creazione, array( 'mee_lang_testo_prima' ) );
	$meta              = get_post_meta( $post_id );
	if ( is_array( $meta ) ) {
		foreach ( $meta as $chiave => $valori ) {
			if ( in_array( (string) $chiave, $vietati_creazione, true ) ) {
				continue;
			}
			delete_post_meta( $nuovo_id, (string) $chiave );
			foreach ( (array) $valori as $valore ) {
				add_post_meta( $nuovo_id, (string) $chiave, wp_slash( maybe_unserialize( $valore ) ) );
			}
		}
	}

	/* Le tassonomie: categorie, tag e tassonomie proprie del tema. */
	foreach ( (array) get_post_taxonomies( $post_id ) as $tassonomia ) {
		$termini = wp_get_object_terms( $post_id, $tassonomia, array( 'fields' => 'ids' ) );
		if ( is_wp_error( $termini ) || empty( $termini ) ) {
			continue;
		}
		wp_set_object_terms( $nuovo_id, array_map( 'intval', (array) $termini ), $tassonomia );
	}

	/* Il collegamento: la copia e' la traduzione, l'originale e' la base. */
	update_post_meta( $nuovo_id, 'mee_lang', $lingua );
	update_post_meta( $nuovo_id, 'mee_lang_base', (int) mee_lang_base_id( $post_id ) );
	mee_lang_assicura_lingua_base( $post_id, $lingua_base );

	$gruppo[ $lingua_base ] = mee_lang_base_id( $post_id );
	$gruppo[ $lingua ]      = $nuovo_id;
	$gruppo                 = array_filter( array_map( 'intval', $gruppo ) );
	mee_lang_scrivi_gruppo( $gruppo );

	/* L'impronta dell'originale al momento della copia: e' l'unica cosa che
	   ci permette, mesi dopo, di dire "la copia tedesca e' vecchia" senza
	   confrontare il contenuto a ogni pagina. */
	update_post_meta( $nuovo_id, 'mee_lang_impronta', mee_lang_impronta( $post_id ) );
	$migliore_mobile = (int) get_post_meta( $post_id, 'tdc_mobile_template_id', true );
	if ( $migliore_mobile > 0 ) {
		$mobile_origine = get_post( $migliore_mobile );
		if ( $mobile_origine ) {
			$nuovo_mobile = wp_insert_post(
				array(
					'post_type'    => (string) $originale->post_type,
					'post_status'  => 'draft',
					'post_title'   => (string) $mobile_origine->post_title,
					'post_content' => (string) $mobile_origine->post_content,
					'post_excerpt' => (string) $mobile_origine->post_excerpt,
				),
				true
			);
			if ( $nuovo_mobile && ! is_wp_error( $nuovo_mobile ) ) {
				$nuovo_mobile = (int) $nuovo_mobile;
				update_post_meta( $nuovo_mobile, 'tdc_is_mobile_template', '1' );
				$meta_mobile = get_post_meta( $migliore_mobile );
				if ( is_array( $meta_mobile ) ) {
					foreach ( $meta_mobile as $chiave => $valori ) {
						$chiave = (string) $chiave;
						if ( 0 !== strpos( $chiave, 'td' ) ) { continue; }
						foreach ( (array) $valori as $valore ) {
							update_post_meta( $nuovo_mobile, $chiave, maybe_unserialize( $valore ) );
						}
					}
				}
				update_post_meta( $nuovo_id, 'tdc_mobile_template_id', $nuovo_mobile );
			}
		}
	}

	/**
	 * Una copia e' appena nata. Il gancio e' GENERICO: lo ascolta chi ha
	 * bisogno di finire il lavoro che relazioni.php non puo' conoscere.
	 *
	 * [8/10/2026] Il primo ad ascoltarlo e' il modulo WooCommerce
	 * (woocommerce.php): la coda chiama mee_lang_crea_traduzione() anche per
	 * i prodotti, e senza questo gancio un prodotto tradotto resterebbe
	 * senza prezzi, senza varianti e coi termini italiani. Chi ascolta ha
	 * l'obbligo di uscire SUBITO se il post non lo riguarda: su un sito di
	 * sole pagine non deve costare niente.
	 *
	 * @param int    $nuovo_id ID della copia appena creata.
	 * @param int    $post_id  ID dell'originale.
	 * @param string $lingua   Codice della lingua di arrivo.
	 */
	do_action( 'mee_lang_traduzione_creata', $nuovo_id, $post_id, $lingua );

	return $nuovo_id;
}

/**
 * Le chiavi dei meta che l'AGGIORNAMENTO non copia sulla copia.
 *
 * Sono i meta del legame (i nostri tre piu' l'impronta), i meta di servizio di
 * WordPress e i due di Elementor.
 *
 * Perche' _elementor_data sta qui dentro: dentro quel meta c'e' ANCHE il testo
 * tradotto, non solo l'impaginazione, e le due cose non si possono separare
 * senza riscriverlo tutto. Quindi su un sito Elementor l'aggiornamento sicuro
 * non tocca l'impaginazione: si portano foto, template e tassonomie, e
 * l'impaginazione si rifa' a mano (oppure si usa mee_lang_rifai_copia(), che
 * chiede conferma perche' distrugge la traduzione scritta a mano).
 * E' una decisione, non una dimenticanza.
 */
function mee_lang_meta_non_copiare() {
	return array(
		'mee_lang',
		'mee_lang_base',
		'mee_lang_gruppo',
		'mee_lang_impronta',
		'_edit_lock',
		'_edit_last',
		'_elementor_data',
		'_elementor_css',
		/* Newspaper: ogni copia ha la sua pagina mobile. */
		'tdc_mobile_template_id',
		'tdc_is_mobile_template',
		/* SEO per lingua: titolo, descrizione e canonical della copia sono suoi. */
		'mee_lang_seo',
		'mee_lang_seo_quando',
		'mee_lang_noindex',
		'_yoast_wpseo_title',
		'_yoast_wpseo_metadesc',
		'_yoast_wpseo_focuskw',
		'_yoast_wpseo_canonical',
		'_yoast_wpseo_meta-robots-noindex',
		'_yoast_wpseo_meta-robots-nofollow',
		'_yoast_wpseo_opengraph-title',
		'_yoast_wpseo_opengraph-description',
		'_yoast_wpseo_twitter-title',
		'_yoast_wpseo_twitter-description',
		'rank_math_title',
		'rank_math_description',
		'rank_math_focus_keyword',
		'rank_math_canonical_url',
		'rank_math_robots',
		'_sku',
		'total_sales',
		'_wp_old_slug',
	);
}

/**
 * L'impronta di un post: la data della sua ultima modifica in GMT.
 *
 * NON e' un hash del contenuto, ed e' voluto: e' la data che WordPress
 * aggiorna da solo a ogni salvataggio, quindi non costa niente e non mente.
 * Torna stringa vuota se il post non c'e'.
 */
function mee_lang_impronta( $post_id ) {
	$post = get_post( (int) $post_id );
	if ( ! $post ) {
		return '';
	}
	$data = isset( $post->post_modified_gmt ) ? $post->post_modified_gmt : '';
	return trim( (string) $data );
}

/**
 * La copia e' vecchia? true quando l'originale e' stato modificato DOPO la copia.
 *
 * Si confrontano due date: quella scritta sulla copia al momento della copia
 * (meta mee_lang_impronta) e quella attuale dell'originale. Nessuna query in
 * piu' sul front-end: si legge solo quando il pannello lo chiede.
 *
 * Torna false se manca mee_lang_base o se l'originale non esiste piu': non si
 * segnala un problema che non c'e'. Una copia SENZA impronta (creata da una
 * versione vecchia del plugin, o con il meta perso) invece si segnala come da
 * aggiornare: meglio un avviso in piu' che una traduzione dimenticata.
 */
function mee_lang_da_aggiornare( $copia_id ) {
	$copia_id = (int) $copia_id;
	if ( $copia_id <= 0 ) {
		return false;
	}

	$base_id = (int) get_post_meta( $copia_id, 'mee_lang_base', true );
	if ( $base_id <= 0 || ! get_post( $base_id ) ) {
		return false;
	}

	$segnata = (string) get_post_meta( $copia_id, 'mee_lang_impronta', true );
	$attuale = mee_lang_impronta( $base_id );

	if ( $segnata === $attuale ) { return false; }
	/* [19/11/2026] La data cambia anche per categorie o stato: conta solo il testo, che WordPress salva come revisione. */
	if ( '' !== $segnata && function_exists( 'wp_get_post_revisions' ) ) {
		foreach ( (array) wp_get_post_revisions( $base_id, array( 'posts_per_page' => 3 ) ) as $rev ) {
			if ( false === strpos( (string) $rev->post_name, 'autosave' ) ) { return (string) $rev->post_modified_gmt > $segnata; }
		}
	}
	return true;
}

/**
 * Segna la copia come aggiornata: riscrive mee_lang_impronta con la data
 * ATTUALE dell'originale. Si chiama dopo ogni aggiornamento riuscito.
 *
 * Torna true se ha scritto, false se non c'era niente da segnare (copia senza
 * mee_lang_base, oppure originale sparito).
 */
function mee_lang_segna_aggiornata( $copia_id ) {
	$copia_id = (int) $copia_id;
	if ( $copia_id <= 0 ) {
		return false;
	}

	$base_id = (int) get_post_meta( $copia_id, 'mee_lang_base', true );
	if ( $base_id <= 0 || ! get_post( $base_id ) ) {
		return false;
	}

	update_post_meta( $copia_id, 'mee_lang_impronta', mee_lang_impronta( $base_id ) );

	return true;
}

/**
 * Aggiorna la copia con quello che NON e' testo tradotto: foto in evidenza,
 * template di pagina, tassonomie e tutti i post meta tranne la lista nera.
 *
 * E' il modo SICURO (nel pannello: "Aggiorna le foto e l'impaginazione"):
 * post_title, post_content e post_excerpt NON si toccano, la traduzione
 * scritta a mano resta dov'e'. Per Elementor vedi mee_lang_meta_non_copiare():
 * _elementor_data non si copia, ed e' una decisione.
 *
 * Torna true se ha aggiornato, false (e non scrive NIENTE) se la copia non
 * esiste o non ha mee_lang_base.
 */
function mee_lang_aggiorna_struttura( $copia_id ) {
	$copia_id = (int) $copia_id;
	if ( $copia_id <= 0 || ! get_post( $copia_id ) ) {
		return false;
	}

	$base_id = (int) get_post_meta( $copia_id, 'mee_lang_base', true );
	if ( $base_id <= 0 ) {
		return false;
	}
	$originale = get_post( $base_id );
	if ( ! $originale ) {
		return false;
	}

	/* 1. La foto in evidenza e il template di pagina. Se l'originale non li
	   ha, la copia tiene i suoi: qui non si CANCELLA mai niente, si aggiorna
	   solo quello che sull'originale c'e' davvero. */
	$foto = get_post_meta( $base_id, '_thumbnail_id', true );
	if ( '' !== $foto && false !== $foto ) {
		update_post_meta( $copia_id, '_thumbnail_id', $foto );
	}
	$template = get_post_meta( $base_id, '_wp_page_template', true );
	if ( '' !== $template && false !== $template ) {
		update_post_meta( $copia_id, '_wp_page_template', $template );
	}

	/* 2. Le tassonomie: categorie, tag e categorie di prodotto se ci sono. */
	foreach ( (array) get_post_taxonomies( $base_id ) as $tassonomia ) {
		$termini = wp_get_object_terms( $base_id, $tassonomia, array( 'fields' => 'ids' ) );
		if ( is_wp_error( $termini ) ) {
			continue;
		}
		wp_set_object_terms( $copia_id, array_map( 'intval', (array) $termini ), $tassonomia );
	}

	/* 3. Tutti i meta, tranne la lista nera. I meta con piu' valori non si perdono
	   e i backslash dei JSON restano intatti con wp_slash. */
	$vietati = mee_lang_meta_non_copiare();
	$meta    = get_post_meta( $base_id );
	if ( is_array( $meta ) ) {
		foreach ( $meta as $chiave => $valori ) {
			if ( in_array( (string) $chiave, $vietati, true ) ) {
				continue;
			}
			delete_post_meta( $copia_id, (string) $chiave );
			foreach ( (array) $valori as $valore ) {
				add_post_meta( $copia_id, (string) $chiave, wp_slash( maybe_unserialize( $valore ) ) );
			}
		}
	}

	/* Adesso la copia e' allineata all'originale: si segna, se no l'avviso
	   "da aggiornare" resterebbe acceso per sempre. */
	mee_lang_segna_aggiornata( $copia_id );

	return true;
}

/**
 * Quello che l'utente ha scritto a mano in QUESTA frase non si butta via.
 *
 * Serve a `mee_lang_rifai_copia()`: quando si rifa' il testo dalla lingua base,
 * le frasi che hanno un blocco `a_mano` si rimettono dentro il testo nuovo al
 * posto della frase corrispondente della base. E' la stessa promessa che sta in
 * `memoria.php`: nessuna API e nessun "rifai" riscrive quello che ha scritto una
 * persona.
 *
 * Come si riconosce il posto di una frase: l'impronta si calcola
 * sull'IMPRONTA DELLA FRASE DELLA BASE (`mee_lang_impronta_testo()`), cioe' sul
 * testo che si sta per riscrivere. E' l'unica cosa che si puo' confrontare: la
 * copia sta per essere sovrascritta, quindi il suo testo attuale non e' piu' un
 * termine di paragone affidabile.
 *
 * **Se un blocco non trova piu' il suo posto si butta solo quello** (non si
 * scrive, non si applica): l'originale e' cambiato troppo e rimetterlo a forza
 * vorrebbe dire scrivere una frase nel posto sbagliato. E' voluto. Il blocco
 * resta nel post meta (non si cancella niente, mai), semplicemente non si
 * applica.
 *
 * Se `memoria.php` non e' caricato (o le funzioni dei segmenti mancano) si
 * torna il testo della base com'e': senza gli strumenti per riconoscere i
 * blocchi non si inventa niente. Si guarda `mee_lang_blocchi_leggi()` per
 * decidere, non `function_exists()`: cosi' il comportamento e' lo stesso anche
 * se un domani i blocchi si leggessero da un'altra parte.
 *
 * @param int    $copia_id ID della copia tradotta (dove stanno i blocchi).
 * @param string $testo    Il testo della LINGUA BASE che si sta per scrivere.
 * @param string $da       Codice lingua della base.
 * @param string $a        Codice lingua della copia.
 * @return string Il testo da scrivere nella copia, con dentro i blocchi.
 */
function mee_lang_testo_con_blocchi( $copia_id, $testo, $da, $a ) {
	$testo = (string) $testo;

	/* Nessuno strumento per leggere i blocchi, o niente da proteggere: si
	   torna il testo della base senza toccarlo. */
	if ( ! function_exists( 'mee_lang_blocchi_leggi' ) ) {
		return $testo;
	}
	if ( ! function_exists( 'mee_lang_segmenti_da_tradurre' ) || ! function_exists( 'mee_lang_rimonta' ) ) {
		return $testo;
	}

	$blocchi = mee_lang_blocchi_leggi( (int) $copia_id );
	if ( empty( $blocchi ) ) {
		return $testo;
	}

	$sostituzioni = array();
	foreach ( mee_lang_segmenti_da_tradurre( $testo ) as $voce ) {
		$impronta = mee_lang_impronta_testo( $voce['testo'], $da, $a );
		if ( ! isset( $blocchi[ $impronta ] ) || ! is_string( $blocchi[ $impronta ] ) ) {
			continue;
		}
		$sostituzioni[ (int) $voce['indice'] ] = $blocchi[ $impronta ];
	}

	if ( empty( $sostituzioni ) ) {
		return $testo;
	}

	return mee_lang_rimonta( $testo, $sostituzioni );
}

/**
 * Rifai da capo la copia: riscrive titolo, contenuto e riassunto dalla lingua
 * base e poi porta foto, template, tassonomie e gli altri meta.
 *
 * ATTENZIONE, E' IL MODO CHE DISTRUGGE: questa funzione BUTTA VIA la
 * traduzione scritta a mano (titolo e testo). Non chiede conferma da sola e
 * non puo' chiederla: la responsabilita' e' di chi la chiama, quindi il
 * pannello DEVE mostrare un avviso chiaro e farsi dire di si' PRIMA di
 * chiamarla. Per aggiornare senza distruggere niente c'e'
 * mee_lang_aggiorna_struttura().
 *
 * UNA SOLA ECCEZIONE, ed e' voluta: le frasi che l'utente ha BLOCCATO a mano
 * (`mee_lang_blocco_segna()`, post meta `mee_lang_bloccate`) NON si buttano
 * via: si rimettono dentro il testo nuovo al posto della frase corrispondente
 * della base (vedi `mee_lang_testo_con_blocchi()`). Sono la promessa fatta
 * all'utente, e valgono anche qui. Il resto della traduzione si rifa' dalla
 * base come prima.
 *
 * Torna true se ha rifatto la copia, false se la copia non esiste o non ha
 * mee_lang_base.
 */
function mee_lang_rifai_copia( $copia_id ) {
	$copia_id = (int) $copia_id;
	if ( $copia_id <= 0 || ! get_post( $copia_id ) ) {
		return false;
	}

	$base_id = (int) get_post_meta( $copia_id, 'mee_lang_base', true );
	if ( $base_id <= 0 ) {
		return false;
	}
	$originale = get_post( $base_id );
	if ( ! $originale ) {
		return false;
	}

	/* Le due lingue del confronto dei blocchi: quella della base e quella
	   della copia. Se la copia non dichiara la sua lingua si ripiega su quella
	   del sito: senza due lingue non si riconosce nemmeno un'impronta. */
	$lingua_da = mee_lang_lingua_del_post( $base_id );
	if ( '' === $lingua_da ) {
		$lingua_da = mee_lang_lingua_del_sito();
	}
	$lingua_a = mee_lang_lingua_del_post( $copia_id );
	if ( '' === $lingua_a ) {
		$lingua_a = mee_lang_lingua_del_sito();
	}

	$riscritto = wp_update_post(
		array(
			'ID'           => $copia_id,
			'post_title'   => wp_slash( mee_lang_testo_con_blocchi( $copia_id, (string) $originale->post_title, $lingua_da, $lingua_a ) ),
			'post_content' => wp_slash( mee_lang_testo_con_blocchi( $copia_id, (string) $originale->post_content, $lingua_da, $lingua_a ) ),
			'post_excerpt' => wp_slash( mee_lang_testo_con_blocchi( $copia_id, (string) $originale->post_excerpt, $lingua_da, $lingua_a ) ),
		),
		true
	);
	if ( ! $riscritto || is_wp_error( $riscritto ) ) {
		return false;
	}

	return mee_lang_aggiorna_struttura( $copia_id );
}

/**
 * Lo stato di tutto il gruppo, lingua per lingua: e' quello che il pannello
 * legge per disegnare le pillole.
 *
 * Torna array( lingua => array( 'id' => int, 'stato' => 'base'|'ok'|'da_aggiornare' ) ).
 * La lingua base ha sempre 'base'; le altre sono 'ok' se la copia e' fresca,
 * 'da_aggiornare' se l'originale e' cambiato dopo.
 */
function mee_lang_stato_gruppo( $post_id ) {
	$post_id = (int) $post_id;
	if ( $post_id <= 0 ) {
		return array();
	}

	$base_id = (int) mee_lang_base_id( $post_id );
	$stato   = array();

	foreach ( mee_lang_gruppo( $post_id ) as $lingua => $id ) {
		$lingua = strtolower( trim( (string) $lingua ) );
		$id     = (int) $id;
		if ( '' === $lingua || $id <= 0 ) {
			continue;
		}

		if ( $id === $base_id ) {
			$stato[ $lingua ] = array(
				'id'    => $id,
				'stato' => 'base',
			);
			continue;
		}

		$stato[ $lingua ] = array(
			'id'    => $id,
			'stato' => mee_lang_da_aggiornare( $id ) ? 'da_aggiornare' : 'ok',
		);
	}

	return $stato;
}

/**
 * Quante copie vecchie ci sono, lingua per lingua: e' l'avviso in cima al
 * pannello ("Hai 3 pagine da aggiornare in Deutsch").
 *
 * UNA query sola, non una per post: si prendono tutti gli ID dei post che
 * hanno il meta mee_lang_base e poi si guarda l'impronta di ognuno.
 *
 * Niente suppress_filters: e' un errore che il Plugin Check ufficiale segnala,
 * e qui non serve a niente.
 *
 * Torna array( lingua => numero ). Array vuoto se non c'e' nessuna copia.
 */
function mee_lang_quante_da_aggiornare() {
	$conteggio = array();

	$copie = get_posts(
		array(
			'post_type'      => 'any',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => 'mee_lang_base', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by the translated-post meta key is the feature
			'no_found_rows'  => true,
		)
	);
	if ( ! is_array( $copie ) ) {
		return $conteggio;
	}

	foreach ( $copie as $copia_id ) {
		$copia_id = (int) $copia_id;
		if ( $copia_id <= 0 || ! mee_lang_da_aggiornare( $copia_id ) ) {
			continue;
		}
		$lingua = mee_lang_lingua_del_post( $copia_id );
		if ( '' === $lingua ) {
			continue;
		}
		$conteggio[ $lingua ] = ( isset( $conteggio[ $lingua ] ) ? (int) $conteggio[ $lingua ] : 0 ) + 1;
	}

	return $conteggio;
}

/**
 * Gli indirizzi di tutto il gruppo: array lingua => permalink.
 *
 * NIENTE RIPIEGO ?lang=: una lingua senza post non compare nell'array. Un
 * indirizzo che non esiste e' un hreflang fantasma, e gli hreflang fantasma
 * fanno piu' danno di nessun hreflang (Google li segnala e non capisce quale
 * pagina mostrare).
 *
 * L'indirizzo esce gia' passato da esc_url(): e' un valore che finisce
 * nell'HTML della testa della pagina, e chi lo stampa non deve ricordarsene.
 */
function mee_lang_links_traduzioni( $post_id ) {
	$links = array();
	/* [15/11/2026] Solo le lingue gestite (del sito e di traduzione): una lingua
	   spenta non ha un indirizzo da dare a Google ne' al visitatore. */
	$sito       = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
	$traduzione = function_exists( 'mee_lang_lingua_traduzione' ) ? (string) mee_lang_lingua_traduzione() : '';
	$gruppo     = mee_lang_gruppo( $post_id );
	/* Si leggono direttamente le due chiavi della coppia: nessun ciclo su tutto il gruppo. */
	foreach ( array( $sito, $traduzione ) as $lingua ) {
		if ( '' === $lingua || ! isset( $gruppo[ $lingua ] ) ) {
			continue;
		}
		$id = (int) $gruppo[ $lingua ];
		/* Una copia in bozza risponde 404: non e' un indirizzo da dare a Google ne'
		   al visitatore (hreflang, selettore). Il post che si sta guardando resta. */
		if ( $id !== (int) $post_id && 'publish' !== get_post_status( $id ) ) {
			continue;
		}
		$url = get_permalink( $id );
		if ( ! is_string( $url ) || '' === $url ) {
			continue;
		}
		$links[ $lingua ] = esc_url( $url );
	}
	/* Le pagine senza copia servite in ogni lingua (carrello e cassa WooCommerce) passano
	   da questo filtro: chi risponde aggiunge solo le lingue gestite, che sono le uniche
	   con un indirizzo vero da mostrare. */
	$links = (array) apply_filters( 'mee_lang_links_traduzioni', $links, (int) $post_id );
	return $links;
}

/**
 * Le lingue del gruppo che il plugin gestisce: l'originale (lingua del sito) e,
 * se c'e' nel gruppo e resta attiva, la sua traduzione.
 *
 * E' il UNICO filtro a monte: chi riceve questo elenco (hreflang, SEO) non deve
 * rifiltrare niente. Una lingua spenta non torna qui, anche se la sua copia sta
 * ancora nel gruppo: resta sul sito, ma non si mostra come traduzione.
 *
 * @param int $post_id L'ID di un post del gruppo.
 * @return string[] I codici lingua, nell'ordine del gruppo.
 */
function mee_lang_lingue_del_gruppo( $post_id ) {
	$gruppo     = mee_lang_gruppo( $post_id );
	$sito       = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
	$traduzione = function_exists( 'mee_lang_lingua_traduzione' ) ? (string) mee_lang_lingua_traduzione() : '';
	$lingue     = array();
	if ( '' !== $sito && isset( $gruppo[ $sito ] ) ) {
		$lingue[] = $sito;
	}
	if ( '' !== $traduzione && isset( $gruppo[ $traduzione ] ) ) {
		$lingue[] = $traduzione;
	}
	return array_values( $lingue );
}

/**
 * Manda nel cestino UNA copia tradotta e la toglie dal gruppo.
 *
 * L'originale non si tocca MAI: se il post chiesto e' quello della lingua base
 * la funzione non fa niente e torna false. Si cestina (wp_trash_post) e non si
 * cancella: il cliente deve poter tornare indietro.
 */
function mee_lang_elimina_traduzione( $post_id ) {
	$post_id = (int) $post_id;
	if ( $post_id <= 0 ) {
		return false;
	}

	$gruppo      = mee_lang_gruppo( $post_id );
	$lingua_base = mee_lang_lingua_del_sito();

	/* La lingua del post: dal meta, o dalla sua posizione nel gruppo. */
	$lingua_del_post = mee_lang_lingua_del_post( $post_id );
	if ( '' === $lingua_del_post ) {
		foreach ( $gruppo as $lingua => $id ) {
			if ( (int) $id === $post_id ) {
				$lingua_del_post = (string) $lingua;
			}
		}
	}

	/* L'originale non si cestina, mai. */
	if ( $lingua_del_post === $lingua_base ) {
		return false;
	}
	if ( isset( $gruppo[ $lingua_base ] ) && (int) $gruppo[ $lingua_base ] === $post_id ) {
		return false;
	}

	/* Se il gruppo e' fatto solo di questo post, qui non c'e' niente da
	   togliere: una traduzione si cancella solo dentro il suo gruppo. */
	if ( count( $gruppo ) < 2 ) {
		return false;
	}

	foreach ( $gruppo as $lingua => $id ) {
		if ( (int) $id === $post_id ) {
			unset( $gruppo[ $lingua ] );
		}
	}
	$gruppo = array_filter( array_map( 'intval', $gruppo ) );
	mee_lang_scrivi_gruppo( $gruppo, $post_id );

	if ( $lingua_del_post !== '' ) {
		delete_post_meta( $post_id, 'mee_lang_gruppo' );
	}

	wp_trash_post( $post_id );

	return true;
}

if ( ! function_exists( 'mee_lang_collega' ) ) {
	function mee_lang_collega( $base_id, $scelta_id = 0, $lingua = '' ) {
		$base_id   = (int) $base_id;
		$scelta_id = (int) $scelta_id;

		if ( '' === (string) $lingua ) {
			/* [7/11/2026] Il revisore di wordpress.org non accetta un commento che
			   rimanda a un controllo fatto altrove: il nonce si verifica QUI, dove il
			   valore si legge. [23/11/2026] Per primo e senza condizioni: senza nonce
			   valido non si legge niente dalla richiesta. Quando la lingua arriva come
			   argomento (controllo-gruppi, admin-usabilita) il chiamante ha gia' nonce
			   e permessi suoi. */
			$nonce = isset( $_REQUEST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( (string) $_REQUEST['_wpnonce'] ) ) : '';
			if ( '' === $nonce || ! function_exists( 'wp_verify_nonce' ) || ! wp_verify_nonce( $nonce, 'mee_lang_collega' ) ) {
				return false;
			}
			if ( isset( $_REQUEST['mee_lang_collega_lingua'] ) ) {
				$lingua = sanitize_key( wp_unslash( $_REQUEST['mee_lang_collega_lingua'] ) );
			} elseif ( isset( $_REQUEST['lingua'] ) ) {
				$lingua = sanitize_key( wp_unslash( $_REQUEST['lingua'] ) );
			}
		}
		$lingua = strtolower( trim( (string) $lingua ) );

		if ( $base_id <= 0 || $scelta_id <= 0 || $lingua === '' ) {
			return false;
		}

		if ( function_exists( 'current_user_can' ) ) {
			if ( ! current_user_can( 'edit_post', $base_id ) || ! current_user_can( 'edit_post', $scelta_id ) ) {
				return false;
			}
		}

		$base   = function_exists( 'get_post' ) ? get_post( $base_id ) : null;
		$scelta = function_exists( 'get_post' ) ? get_post( $scelta_id ) : null;
		if ( ! $base || ! $scelta ) {
			return false;
		}
		if ( (string) $base->post_type !== (string) $scelta->post_type ) {
			return false;
		}

		/* Solo le pagine Sole nel loro gruppo: quelle gia' legate restano legate. */
		if ( count( (array) mee_lang_gruppo( $scelta_id ) ) > 1 ) {
			return false;
		}

		$sito = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
		if ( '' === $sito ) {
			$sito = 'it';
		}
		$lingua_base = mee_lang_lingua_del_post( $base_id );
		if ( '' === $lingua_base ) {
			$lingua_base = $sito;
		}

		if ( $lingua === $lingua_base ) {
			return false;
		}

		/* [23/11/2026] Revisione wordpress.org: il gruppo si riscrive su ogni membro gia' presente, quindi serve il
		   permesso su ognuno. Se ne manca uno non si scrive niente (tutto o niente). */
		if ( function_exists( 'current_user_can' ) ) {
			foreach ( (array) mee_lang_gruppo( $base_id ) as $membro ) {
				if ( (int) $membro > 0 && ! current_user_can( 'edit_post', (int) $membro ) ) {
					return false;
				}
			}
		}

		mee_lang_assicura_lingua_base( $base_id, $lingua_base );

		$gruppo = (array) mee_lang_gruppo( $base_id );
		if ( ! isset( $gruppo[ $lingua_base ] ) ) {
			$gruppo[ $lingua_base ] = (int) $base_id;
		}
		if ( isset( $gruppo[ $lingua ] ) && (int) $gruppo[ $lingua ] > 0 && (int) $gruppo[ $lingua ] !== (int) $scelta_id && function_exists( 'get_post' ) && get_post( (int) $gruppo[ $lingua ] ) ) {
			return false;
		}

		/* La pagina scelta diventa della lingua chiesta. */
		update_post_meta( $scelta_id, 'mee_lang', $lingua );
		if ( $scelta_id !== $base_id && '' === (string) get_post_meta( $scelta_id, 'mee_lang_base', true ) ) {
			update_post_meta( $scelta_id, 'mee_lang_base', (int) $base_id );
		}
		if ( $scelta_id !== $base_id && '' === (string) get_post_meta( $scelta_id, 'mee_lang_impronta', true ) && function_exists( 'mee_lang_impronta' ) ) {
			$impronta = mee_lang_impronta( $base_id );
			if ( '' !== $impronta ) {
				update_post_meta( $scelta_id, 'mee_lang_impronta', $impronta );
			}
		}

		$gruppo[ $lingua ] = (int) $scelta_id;
		$gruppo = array_filter( array_map( 'intval', $gruppo ) );
		mee_lang_scrivi_gruppo( $gruppo );

		return true;
	}
}

if ( ! function_exists( 'mee_lang_collega_pagina' ) ) {
	function mee_lang_collega_pagina( $base_id, $scelta_id = 0, $lingua = '' ) {
		return mee_lang_collega( $base_id, $scelta_id, $lingua );
	}
}

if ( ! function_exists( 'mee_lang_collega_pagine' ) ) {
	function mee_lang_collega_pagine( $base_id, $scelta_id = 0, $lingua = '' ) {
		return mee_lang_collega( $base_id, $scelta_id, $lingua );
	}
}

if ( ! function_exists( 'mee_lang_scollega' ) ) {
	function mee_lang_scollega( $id_pagina ) {
		$id_pagina = (int) $id_pagina;
		if ( $id_pagina <= 0 ) {
			return false;
		}
		if ( ! function_exists( 'get_post' ) || ! get_post( $id_pagina ) ) {
			return false;
		}
		if ( function_exists( 'current_user_can' ) && ! current_user_can( 'edit_post', $id_pagina ) ) {
			return false;
		}

		$sito = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
		if ( '' === $sito ) {
			$sito = 'it';
		}
		$lingua = mee_lang_lingua_del_post( $id_pagina );
		if ( '' === $lingua ) {
			$lingua = $sito;
		}
		/* L'originale nella lingua del sito non si scollega: si stacca solo un copia. */
		if ( $lingua === $sito ) {
			return false;
		}

		$gruppo = (array) mee_lang_gruppo( $id_pagina );
		foreach ( $gruppo as $l => $i ) {
			if ( (int) $i === (int) $id_pagina ) {
				unset( $gruppo[ $l ] );
			}
		}
		$rimasti = array_filter( array_map( 'intval', $gruppo ) );
		if ( ! empty( $rimasti ) ) {
			mee_lang_scrivi_gruppo( $rimasti, $id_pagina );
		}

		delete_post_meta( $id_pagina, 'mee_lang_gruppo' );
		delete_post_meta( $id_pagina, 'mee_lang_base' );
		delete_post_meta( $id_pagina, 'mee_lang_impronta' );

		return true;
	}
}

if ( ! function_exists( 'mee_lang_scollega_pagina' ) ) {
	function mee_lang_scollega_pagina( $id_pagina ) {
		return mee_lang_scollega( $id_pagina );
	}
}

// Stesso slug ammesso in lingue diverse, come faceva WPML: senza, WordPress mette "-2" al salvataggio (Breed, 18/11/2026).
function mee_lang_slug_per_lingua( $prima, $slug, $id, $stato, $tipo ) {
	global $wpdb;
	$lingua = mee_lang_lingua_del_post( $id );
	if ( null !== $prima || '' === $lingua || '' === (string) $slug ) { return $prima; }
	$altri = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'mee_lang' WHERE p.post_name = %s AND p.post_type = %s AND p.ID <> %d AND p.post_status NOT IN ('trash','auto-draft','inherit') AND ( m.meta_value IS NULL OR m.meta_value = %s )", $slug, $tipo, (int) $id, $lingua ) );
	return 0 === $altri ? $slug : null;
}
add_filter( 'pre_wp_unique_post_slug', 'mee_lang_slug_per_lingua', 10, 5 );
