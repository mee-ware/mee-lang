<?php
/**
 * mee-lang - gli elenchi di pagine del tema restano nella LORO lingua.
 *
 * Il difetto vero (9/10/2026, visto nel WordPress vero): su un sito con due
 * lingue il menu del tema mostrava le pagine di TUTTE le lingue insieme.
 * "Chi siamo", "Chi siamo", "Chi siamo": l'originale piu' le due copie. Non e'
 * un dettaglio estetico: il visitatore tedesco apriva il menu e ci trovava
 * dentro le pagine italiane, e viceversa. Le lingue mescolate.
 *
 * Perche' succede: i temi a blocchi (e wp_page_menu()/wp_list_pages() come
 * ripiego) costruiscono il menu con get_pages(). Noi non eravamo li' dentro,
 * quindi uscivano tutte le pagine pubblicate, copie comprese.
 *
 * Cosa si fa: si passa dal filtro `get_pages` e si tolgono solo le pagine che
 * sono una COPIA in un'altra lingua (meta mee_lang diverso dalla lingua della
 * pagina che si sta guardando). Le pagine senza meta (mai tradotte) restano:
 * se una pagina non e' ancora passata da mee-lang, non e' compito nostro
 * nasconderla.
 *
 * In amministrazione NON si tocca niente: il pannello e gli elenchi di
 * WordPress devono continuare a vedere tutte le pagine, in tutte le lingue.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tiene solo le pagine della lingua che si sta guardando.
 *
 * @param array $pagine Le pagine chieste da get_pages() (oggetti WP_Post o ID).
 * @param array $argomenti Gli argomenti della chiamata (non li usiamo, ma il
 *                         filtro li passa e la firma va tenuta).
 * @return array Le stesse pagine, senza le copie delle altre lingue.
 */
function mee_lang_elenco_solo_lingua( $pagine, $argomenti = array() ) {
	if ( ! is_array( $pagine ) || empty( $pagine ) ) {
		return $pagine;
	}
	if ( function_exists( 'mee_lang_import_in_corso' ) && mee_lang_import_in_corso() ) {
		return $pagine;
	}
	if ( function_exists( 'is_admin' ) && is_admin() ) {
		return $pagine;
	}
	if ( ! function_exists( 'mee_lang_lingua_corrente' ) || ! function_exists( 'mee_lang_lingua_del_post' ) ) {
		return $pagine;
	}

	$lingua = (string) mee_lang_lingua_corrente();
	if ( '' === $lingua ) {
		return $pagine;
	}

	$tenute = array();
	foreach ( $pagine as $pagina ) {
		$id = 0;
		if ( is_object( $pagina ) && isset( $pagina->ID ) ) {
			$id = (int) $pagina->ID;
		} elseif ( is_numeric( $pagina ) ) {
			$id = (int) $pagina;
		}
		if ( $id <= 0 ) {
			$tenute[] = $pagina;
			continue;
		}

		$sua = (string) mee_lang_lingua_del_post( $id );
		/* Senza meta non e' una nostra copia: si tiene. */
		if ( '' === $sua || $sua === $lingua ) {
			$tenute[] = $pagina;
		}
	}

	return array_values( $tenute );
}

/**
 * [26/10/2026] LE LISTE SI FERMANO ALLA LINGUA CHE SI STA GUARDANDO.
 *
 * Perche' esiste: la pagina delle mostre di Breed mostrava "il Segreto di eva"
 * TRE VOLTE, una per lingua, perche' il filtro di sopra vale solo per get_pages()
 * (i menu) e la lista principale dei post non passava da nessun filtro. Il
 * titolare: "le lingue devono essere divise, questo e' un super bug".
 *
 * Come: si toglie dalla lista ogni post che ha il NOSTRO meta di lingua e ce l'ha
 * diverso da quella corrente. Chi il meta non ce l'ha (pagine mai importate,
 * articoli del tema, prodotti) resta dentro: meglio una riga in piu' che una
 * pagina che sparisce.
 *
 * Dove non si tocca niente: nel pannello, nelle richieste singole (una pagina,
 * un articolo), nei feed, nelle API e nelle query che non sono quella principale.
 *
 * @param WP_Query $query La query di WordPress, per riferimento.
 */
function mee_lang_elenco_query_lingua( $query ) {
	if ( ! is_object( $query ) || ! method_exists( $query, 'set' ) ) {
		return;
	}
	if ( function_exists( 'mee_lang_import_in_corso' ) && mee_lang_import_in_corso() ) {
		return;
	}
	if ( function_exists( 'is_admin' ) && is_admin() ) {
		return;
	}
	if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
		return;
	}
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return;
	}
	if ( ! function_exists( 'mee_lang_lingua_corrente' ) || ! function_exists( 'mee_lang_lingua_del_post' ) ) {
		return;
	}
	/* [26/10/2026] NON SOLO LA QUERY PRINCIPALE. La pagina delle mostre di Breed
	   non passa dalla query principale: la lista la disegna un blocco (Content Views),
	   con una sua query. Filtrando solo la principale i doppioni restavano. Quindi si
	   filtrano TUTTE le liste del sito pubblico, tranne quelle che chiedono un post
	   preciso (una pagina, un articolo) e i feed. */
	if ( $query->is_singular() || $query->is_feed() || $query->is_embed() ) {
		return;
	}
	foreach ( array( 'p', 'page_id', 'name', 'pagename', 'attachment_id', 'post__in' ) as $preciso ) {
		if ( $query->get( $preciso ) ) {
			return;
		}
	}
	/* Un tipo di contenuto chiesto esplicitamente a mano (?post_type=...) non si
	   filtra: chi lo chiede sa cosa vuole. */
	if ( $query->get( 'mee_lang_senza_filtro' ) ) {
		return;
	}

	$lingua = (string) mee_lang_lingua_corrente();
	if ( '' === $lingua ) {
		return;
	}

	/* [15/11/2026] Si filtra con EXISTS / NOT EXISTS (posts_where) e non con meta_query: due LEFT JOIN su wp_postmeta a 100.016 copie impiegavano 77,7 s, questa forma 95 ms (misurato su una copia di Breed con 5,2 milioni di righe). La lingua resta in AND con la meta_query che c'era, che non si tocca. Se la richiesta ha suppress_filters (get_posts) posts_where non gira: li' resta la meta_query di prima. */
	if ( ! $query->get( 'suppress_filters' ) ) {
		$query->set( 'mee_lang_filtro', $lingua );
		return;
	}

	$esistente = $query->get( 'meta_query' );
	if ( ! is_array( $esistente ) ) {
		$esistente = array();
	}

	$nuovo = array(
		'relation' => 'OR',
		array(
			'key'     => 'mee_lang',
			'value'   => $lingua,
			'compare' => '=',
		),
		array(
			'key'     => 'mee_lang',
			'compare' => 'NOT EXISTS',
		),
	);

	if ( empty( $esistente ) ) {
		$query->set( 'meta_query', $nuovo );
		return;
	}

	/* Il filtro della lingua va in AND con quello che c'era: aggiunto dentro una
	   meta_query in OR (es. «in evidenza O in offerta») passavano le altre lingue
	   (beam, 31/10/2026). */
	$query->set( 'meta_query', array( 'relation' => 'AND', $esistente, $nuovo ) );
}

if ( ! function_exists( 'mee_lang_elenco_where_lingua' ) ) {
	/**
	 * Filtro posts_where: contenuti della lingua che si guarda, oppure senza lingua.
	 */
	function mee_lang_elenco_where_lingua( $where, $query = null ) {
		global $wpdb;
		$lingua = is_object( $query ) ? (string) $query->get( 'mee_lang_filtro' ) : '';
		if ( '' === $lingua ) {
			return $where;
		}
		$chiave = "SELECT 1 FROM {$wpdb->postmeta} AS mee_lang_pm WHERE mee_lang_pm.post_id = {$wpdb->posts}.ID AND mee_lang_pm.meta_key = 'mee_lang'";
		return $where . $wpdb->prepare( " AND ( EXISTS ( {$chiave} AND mee_lang_pm.meta_value = %s ) OR NOT EXISTS ( {$chiave} ) )", $lingua ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- la parte interpolata e' fissa (nomi di tabella di WordPress), la lingua passa da prepare().
	}
}

if ( ! defined( 'MEE_LANG_ELENCHI_QUERY' ) ) {
	define( 'MEE_LANG_ELENCHI_QUERY', true );
	/* Priorita' 20: WooCommerce trasforma /shop/ da pagina in archivio prodotti a
	   priorita' 10. Prima di allora page_id era pieno e la lista del negozio
	   usciva senza filtro (originale e copie insieme). */
	add_action( 'pre_get_posts', 'mee_lang_elenco_query_lingua', 20 );
	add_filter( 'posts_where', 'mee_lang_elenco_where_lingua', 10, 2 );
}


/**
 * «Articolo precedente / successivo» nella lingua che si guarda.
 *
 * [31/10/2026] Provato con l'import da Polylang su WordPress vero: sotto l'articolo inglese i
 * link precedente/successivo portavano all'articolo italiano. get_adjacent_post() non passa da
 * pre_get_posts, quindi qui si usano i suoi filtri join/where, con la stessa regola degli elenchi:
 * stessa lingua, oppure contenuto senza lingua.
 */
if ( ! function_exists( 'mee_lang_adiacente_join' ) ) {
	function mee_lang_adiacente_join( $join ) {
		global $wpdb;
		if ( is_admin() || '' === (string) mee_lang_lingua_corrente() ) {
			return $join;
		}
		return $join . " LEFT JOIN {$wpdb->postmeta} AS mee_lang_pm ON ( p.ID = mee_lang_pm.post_id AND mee_lang_pm.meta_key = 'mee_lang' )";
	}
}
if ( ! function_exists( 'mee_lang_adiacente_where' ) ) {
	function mee_lang_adiacente_where( $where ) {
		global $wpdb;
		$lingua = (string) mee_lang_lingua_corrente();
		if ( is_admin() || '' === $lingua ) {
			return $where;
		}
		return $where . $wpdb->prepare( ' AND ( mee_lang_pm.meta_value = %s OR mee_lang_pm.post_id IS NULL )', $lingua );
	}
}
if ( ! defined( 'MEE_LANG_ADIACENTI' ) ) {
	define( 'MEE_LANG_ADIACENTI', true );
	foreach ( array( 'previous', 'next' ) as $mee_lang_verso ) {
		add_filter( "get_{$mee_lang_verso}_post_join", 'mee_lang_adiacente_join' );
		add_filter( "get_{$mee_lang_verso}_post_where", 'mee_lang_adiacente_where' );
	}
}

/**
 * [5/11/2026] Tre categorie con lo stesso slug, una per lingua («2026» su Breed): in una griglia
 * per slug si cercavano articoli che stessero in tutte e tre, quindi nessuno, e la home restava
 * vuota. Solo per le query degli articoli (number 0, orderby none, come WP_Tax_Query): se lo stesso
 * slug esiste nella lingua della pagina, le altre lingue non contano. get_term_by resta com'e'.
 */
/**
 * [5/11/2026] Una griglia su /nl/ che cerca «exhibitions-old» deve trovare la categoria olandese:
 * lo slug si traduce col gruppo della categoria, come faceva WPML. Stesse query di sotto.
 */
if ( ! function_exists( 'mee_lang_termini_slug_nella_lingua' ) ) {
	function mee_lang_termini_slug_nella_lingua( $argomenti, $tassonomie ) {
		global $wpdb;
		if ( ( function_exists( 'is_admin' ) && is_admin() ) || empty( $argomenti['slug'] ) || ! empty( $argomenti['number'] ) || 'none' !== ( $argomenti['orderby'] ?? '' ) ) {
			return $argomenti;
		}
		/* [19/11/2026] Categorie e tag unici: lo slug resta quello, in ogni lingua. */
		if ( function_exists( 'mee_lang_tassonomia_traducibile' ) && array() !== (array) $tassonomie && ! array_filter( (array) $tassonomie, 'mee_lang_tassonomia_traducibile' ) ) {
			return $argomenti;
		}
		$lingua = (string) mee_lang_lingua_corrente();
		if ( '' === $lingua ) {
			return $argomenti;
		}
		$fuori = array();
		foreach ( (array) $argomenti['slug'] as $slug ) {
			$slug = (string) $slug;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$righe = $wpdb->get_results( $wpdb->prepare( "SELECT l.meta_value AS lingua, g.meta_value AS gruppo FROM {$wpdb->terms} t LEFT JOIN {$wpdb->termmeta} l ON l.term_id = t.term_id AND l.meta_key = 'mee_lang' LEFT JOIN {$wpdb->termmeta} g ON g.term_id = t.term_id AND g.meta_key = 'mee_lang_gruppo' WHERE t.slug = %s", $slug ) );
			$nuovo = $slug;
			$ha_la_lingua = false;
			foreach ( (array) $righe as $riga ) {
				$ha_la_lingua = $ha_la_lingua || $lingua === (string) $riga->lingua;
			}
			if ( ! $ha_la_lingua ) {
				foreach ( (array) $righe as $riga ) {
					$gruppo = maybe_unserialize( $riga->gruppo );
					if ( is_array( $gruppo ) && isset( $gruppo[ $lingua ] ) ) {
						$tradotto = $wpdb->get_var( $wpdb->prepare( "SELECT slug FROM {$wpdb->terms} WHERE term_id = %d", (int) $gruppo[ $lingua ] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						$nuovo    = $tradotto ? (string) $tradotto : $slug;
						break;
					}
				}
			}
			$fuori[] = $nuovo;
		}
		$argomenti['slug'] = $fuori;

		return $argomenti;
	}
	add_filter( 'get_terms_args', 'mee_lang_termini_slug_nella_lingua', 10, 2 );
}

if ( ! function_exists( 'mee_lang_termini_stesso_slug' ) ) {
	function mee_lang_termini_stesso_slug( $clausole, $tassonomie, $argomenti ) {
		global $wpdb;
		if ( ( function_exists( 'is_admin' ) && is_admin() ) || empty( $argomenti['slug'] ) || ! empty( $argomenti['number'] ) || 'none' !== ( $argomenti['orderby'] ?? '' ) ) {
			return $clausole;
		}
		/* [19/11/2026] Categorie e tag unici: lo slug resta quello, in ogni lingua. */
		if ( function_exists( 'mee_lang_tassonomia_traducibile' ) && array() !== (array) $tassonomie && ! array_filter( (array) $tassonomie, 'mee_lang_tassonomia_traducibile' ) ) {
			return $clausole;
		}
		$lingua = (string) mee_lang_lingua_corrente();
		if ( '' === $lingua ) {
			return $clausole;
		}
		$clausole['where'] .= $wpdb->prepare(
			" AND NOT ( EXISTS ( SELECT 1 FROM {$wpdb->termmeta} a WHERE a.term_id = t.term_id AND a.meta_key = 'mee_lang' AND a.meta_value <> %s )
				AND EXISTS ( SELECT 1 FROM {$wpdb->terms} o INNER JOIN {$wpdb->term_taxonomy} ox ON ox.term_id = o.term_id INNER JOIN {$wpdb->termmeta} b ON b.term_id = o.term_id WHERE o.slug = t.slug AND ox.taxonomy = tt.taxonomy AND b.meta_key = 'mee_lang' AND b.meta_value = %s ) )",
			$lingua,
			$lingua
		);

		return $clausole;
	}
	add_filter( 'terms_clauses', 'mee_lang_termini_stesso_slug', 10, 3 );
}

if ( ! defined( 'MEE_LANG_ELENCHI' ) ) {
	define( 'MEE_LANG_ELENCHI', true );
	/* Due argomenti: get_pages() passa anche gli argomenti della chiamata. */
	add_filter( 'get_pages', 'mee_lang_elenco_solo_lingua', 10, 2 );
}
