<?php
/**
 * mee-lang - GLI INDIRIZZI delle pagine tradotte: /de/benvenuti/
 *
 * [9/10/2026] l'indirizzo di una pagina tradotta NON e'
 * "benvenuti-de", e' "de/benvenuti". La lingua sta DAVANTI, come in WPML e
 * Polylang: e' quello che si vede nella barra del browser, negli hreflang e
 * nei link che si mandano a Google.
 *
 * Come funziona: dentro il database lo slug della copia resta UNICO
 * ("benvenuti-de") perche' WordPress non ammette due pagine con lo stesso
 * slug; l'indirizzo che si mostra e si clicca lo costruiamo noi, togliendo il
 * suffisso e mettendo la lingua davanti. Quando arriva la richiesta
 * /de/benvenuti/ la risolviamo sulla copia giusta.
 *
 * Perche' non cambiare lo slug e basta: la copia dovrebbe chiamarsi
 * "benvenuti" come l'originale e WordPress la rinominerebbe "benvenuti-2"
 * (lo slug e' unico su tutto il sito). Lo slug interno e' una cosa, l'indirizzo
 * che si vede e' un'altra, e questo file tiene separate le due.
 *
 * Cosa copre: pagine, articoli, prodotti e qualunque contenuto pubblico.
 * La home tradotta diventa /de/. Su un sito monolingua non cambia niente.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Il pezzo di espressione regolare che riconosce un codice lingua.
 *
 * Due lettere, con la variante regionale attaccata (pt-br, zh-hans): la stessa
 * forma che usano le lingue disponibili in lingue.php.
 */
if ( ! function_exists( 'mee_lang_url_lingua_regex' ) ) {
	function mee_lang_url_lingua_regex() {
		/* [24/10/2026] SOLO LE DUE LINGUE GESTITE (del sito e di traduzione). La
		   regola di prima ("due lettere e un trattino opzionale") prendeva anche
		   "wp-json": le API di WordPress finivano lette come una lingua e l'editor
		   non riusciva piu' a salvare ("la risposta non e' JSON valida"). Visto su
		   WordPress vero, le prove in PHP non potevano. */
		$codici = array();
		if ( function_exists( 'mee_lang_lingua_del_sito' ) ) {
			$codici[] = (string) mee_lang_lingua_del_sito();
			if ( function_exists( 'mee_lang_lingua_traduzione' ) ) {
				$codici[] = (string) mee_lang_lingua_traduzione();
			}
		}
		$codici = array_values( array_filter( array_map( 'strtolower', array_map( 'strval', $codici ) ) ) );
		if ( empty( $codici ) ) {
			return '(?!)'; // nessuna lingua attiva: la regola non deve prendere niente
		}
		return '(' . implode( '|', array_map( 'preg_quote', $codici ) ) . ')';
	}
}

/**
 * Le due regole di riscrittura: /de/ e /de/qualcosa/.
 *
 * Vanno in cima ('top') perche' altrimenti WordPress le pagine le prova prima
 * lui e una pagina che si chiama "de" si mangerebbe l'indirizzo della lingua.
 */
if ( ! function_exists( 'mee_lang_url_registra_regole' ) ) {
	function mee_lang_url_registra_regole() {
		if ( ! function_exists( 'add_rewrite_rule' ) ) {
			return;
		}
		$lingua = mee_lang_url_lingua_regex();
		add_rewrite_rule( '^' . $lingua . '/?$', 'index.php?mee_lang_lingua=$matches[1]', 'top' );
		add_rewrite_rule( '^' . $lingua . '/(.+?)/?$', 'index.php?mee_lang_lingua=$matches[1]&mee_lang_percorso=$matches[2]', 'top' );
	}
}

/**
 * Le due variabili che le regole si portano dietro.
 */
if ( ! function_exists( 'mee_lang_url_query_vars' ) ) {
	function mee_lang_url_query_vars( $vars ) {
		$vars[] = 'mee_lang_lingua';
		$vars[] = 'mee_lang_percorso';
		return $vars;
	}
}

/**
 * La lingua scritta nell'indirizzo, se e' una lingua nostra e accesa.
 */
if ( ! function_exists( 'mee_lang_url_lingua_dal_percorso' ) ) {
	function mee_lang_url_lingua_dal_percorso() {
		if ( ! function_exists( 'get_query_var' ) ) {
			return '';
		}
		$codice = get_query_var( 'mee_lang_lingua' );
		if ( ! is_string( $codice ) || '' === trim( $codice ) ) {
			return '';
		}
		$codice = strtolower( trim( $codice ) );
		if ( ! function_exists( 'mee_lang_lingua_del_sito' ) ) {
			return '';
		}
		if ( $codice !== (string) mee_lang_lingua_del_sito() && ( ! function_exists( 'mee_lang_lingua_traduzione' ) || $codice !== (string) mee_lang_lingua_traduzione() ) ) {
			return '';
		}
		return $codice;
	}
}

/**
 * Lo slug di una copia tradotta SENZA il suffisso della lingua.
 *
 * "benvenuti-de" -> "benvenuti"; "chi-siamo-en" -> "chi-siamo". Uno slug che
 * non finisce con la lingua (copia rinominata a mano dal cliente) si lascia
 * com'e': meglio un indirizzo strano che un indirizzo inventato.
 *
 * @param WP_Post|int $post La copia tradotta.
 * @return string Lo slug senza suffisso, o stringa vuota.
 */
if ( ! function_exists( 'mee_lang_url_slug_base' ) ) {
	function mee_lang_url_slug_base( $post ) {
		$post = function_exists( 'get_post' ) ? get_post( $post ) : $post;
		if ( ! is_object( $post ) || empty( $post->post_name ) ) {
			return '';
		}

		$slug   = (string) $post->post_name;
		$lingua = function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( $post->ID ) : '';

		if ( '' !== $lingua ) {
			$coda = '-' . strtolower( $lingua );
			if ( strlen( $slug ) > strlen( $coda ) && substr( $slug, -strlen( $coda ) ) === $coda ) {
				return substr( $slug, 0, -strlen( $coda ) );
			}
		}

		return $slug;
	}
}

/**
 * L'indirizzo di una copia tradotta: la lingua davanti, niente suffisso.
 *
 * Si costruisce dal permalink della BASE, non da quello della copia: cosi'
 * funziona anche per i prodotti WooCommerce (che hanno la loro struttura di
 * indirizzo, /prodotto/nome/) senza sapere niente di WooCommerce. Se la base e'
 * la pagina iniziale del sito, il permalink e' "/" e l'indirizzo diventa /de/.
 *
 * La base ha la lingua del sito, quindi questo filtro esce subito e non si
 * richiama all'infinito.
 */
if ( ! function_exists( 'mee_lang_url_permalink' ) ) {
	function mee_lang_url_permalink( $url, $post = 0 ) {
		$post = function_exists( 'get_post' ) ? get_post( $post ) : $post;
		if ( ! is_object( $post ) || empty( $post->ID ) ) {
			return $url;
		}
		if ( ! function_exists( 'mee_lang_lingua_del_post' ) ) {
			return $url;
		}

		$lingua = (string) mee_lang_lingua_del_post( $post->ID );
		if ( '' === $lingua ) {
			return $url;
		}
		if ( function_exists( 'mee_lang_lingua_del_sito' ) && $lingua === (string) mee_lang_lingua_del_sito() ) {
			return $url;
		}

		/* Il permalink della pagina nella lingua di partenza. */
		$url_base = $url;
		if ( function_exists( 'mee_lang_base_id' ) ) {
			$base_id = (int) mee_lang_base_id( $post->ID );
			if ( $base_id > 0 && $base_id !== (int) $post->ID ) {
				/* [30/10/2026] Indirizzo GREZZO della base: il filtro page_link delle pagine di
				   WooCommerce (Carrello, Shop...) le prefissa con la lingua che si guarda e qui
				   uscirebbe /de/en/shop/. */
				$GLOBALS['mee_lang_permalink_grezzo'] = true;
				$suo = get_permalink( $base_id );
				unset( $GLOBALS['mee_lang_permalink_grezzo'] );
				if ( is_string( $suo ) && '' !== $suo ) {
					$url_base = $suo;
				}
			}
		}

		/* [28/12/2026] Lingua SPENTA: la copia non ha un indirizzo suo. Si usa quello della
		   pagina base (che il sito serve), o, se la copia e' orfana, il suo indirizzo nativo
		   (che WordPress serve). Prima si costruiva /fr/... e quell'indirizzo dava 404. */
		if ( ! mee_lang_url_lingua_gestita( $lingua ) ) {
			return $url_base;
		}

		$pezzi     = wp_parse_url( (string) $url_base );
		$percorso  = is_array( $pezzi ) && isset( $pezzi['path'] ) ? (string) $pezzi['path'] : '';

		/* Se il sito sta in una sottocartella, quella non fa parte dello slug. */
		$casa      = wp_parse_url( home_url( '/' ) );
		$casa_path = is_array( $casa ) && isset( $casa['path'] ) ? (string) $casa['path'] : '';
		if ( '' !== $casa_path && '/' !== $casa_path && 0 === strpos( $percorso, $casa_path ) ) {
			$percorso = substr( $percorso, strlen( $casa_path ) );
		}
		$percorso = ltrim( $percorso, '/' );

		/* [5/11/2026] «le importi come sono». Ogni copia tiene il SUO slug
		   (/it/servizi/, non /it/services/). Dalla base resta solo il prefisso del tipo (Woo). */
		$suo_slug = mee_lang_url_slug_base( $post );
		if ( '' !== $percorso && '' !== $suo_slug ) {
			$pezzi_url = explode( '/', rtrim( $percorso, '/' ) );
			$pezzi_url[ count( $pezzi_url ) - 1 ] = $suo_slug;
			if ( ! empty( $post->post_parent ) ) {
				$pezzi_url = array( $suo_slug );
				$padre     = get_post( (int) $post->post_parent );
				for ( $giri = 0; is_object( $padre ) && $giri < 10; $giri++ ) {
					array_unshift( $pezzi_url, mee_lang_url_slug_base( $padre ) );
					$padre = empty( $padre->post_parent ) ? null : get_post( (int) $padre->post_parent );
				}
			}
			$percorso = implode( '/', $pezzi_url );
		}

		$nuovo = trailingslashit( home_url() ) . $lingua . '/';
		if ( '' !== $percorso ) {
			$nuovo .= $percorso;
		}

		return trailingslashit( $nuovo );
	}
}

/**
 * La lingua e il percorso scritti nell'indirizzo che sta arrivando.
 *
 * Torna array( lingua, percorso ) oppure array( '', '' ).
 *
 * [9/10/2026] Si legge l'indirizzo a mano e non solo la variabile della regola
 * di riscrittura. Perche': le regole di riscrittura vivono in una option che si
 * riempie quando qualcuno le salva (all'attivazione, o andando in Impostazioni
 * > Permalink). Su un sito che aggiorna il plugin quella option puo' restare
 * vecchia, e allora /de/chi-siamo/ darebbe 404 mentre il selettore lo linka
 * gia'. Un plugin che si vende "piu' facile di WPML" non puo' chiedere al
 * cliente di andare a salvare i Permalink.
 */
if ( ! function_exists( 'mee_lang_url_da_indirizzo' ) ) {
	function mee_lang_url_da_indirizzo() {
		if ( function_exists( 'is_admin' ) && is_admin() ) {
			return array( '', '' );
		}
		if ( ! isset( $_SERVER['REQUEST_URI'] ) || ! is_string( $_SERVER['REQUEST_URI'] ) ) {
			return array( '', '' );
		}
		if ( ! function_exists( 'mee_lang_lingua_del_sito' ) ) {
			return array( '', '' );
		}

		$richiesto = (string) strtok( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), '?' );
		$richiesto = urldecode( $richiesto );

		/* La cartella del sito, se il sito sta in una sottocartella. */
		$casa      = wp_parse_url( home_url( '/' ) );
		$casa_path = is_array( $casa ) && isset( $casa['path'] ) ? (string) $casa['path'] : '';
		if ( '' !== $casa_path && '/' !== $casa_path && 0 === strpos( $richiesto, $casa_path ) ) {
			$richiesto = substr( $richiesto, strlen( $casa_path ) );
		}

		$pezzi = explode( '/', trim( $richiesto, '/' ) );
		if ( empty( $pezzi ) || '' === $pezzi[0] ) {
			return array( '', '' );
		}

		$forse = strtolower( trim( (string) $pezzi[0] ) );

		/* La lingua del sito NON si mette davanti all'indirizzo: /it/chi-siamo/
		   non esiste, l'indirizzo italiano e' /chi-siamo/. Il prefisso puo' essere
		   solo l'unica lingua di traduzione; qualunque altro primo pezzo e' una
		   pagina che si chiama cosi'. */
		$traduzione = function_exists( 'mee_lang_lingua_traduzione' ) ? (string) mee_lang_lingua_traduzione() : '';
		if ( '' === $forse || $forse !== $traduzione ) {
			return array( '', '' );
		}

		array_shift( $pezzi );
		return array( $forse, implode( '/', $pezzi ) );
	}
}

/**
 * [6/11/2026] Indirizzo senza prefisso con lo stesso slug nelle due lingue: conta la lingua del sito.
 *
 * Su Breed /madonne-ed-altro/ esisteva in due lingue (la lingua del sito e la traduzione):
 * WordPress prendeva l'ultima, cioe' la copia sbagliata. Le pagine dentro altre pagine si
 * lasciano a WordPress.
 *
 * @param array $vars Le variabili della richiesta.
 * @return array Le variabili, con la copia giusta se c'e'.
 */
if ( ! function_exists( 'mee_lang_url_slug_doppio' ) ) {
	function mee_lang_url_slug_doppio( $vars ) {
		$pagina = ! empty( $vars['pagename'] );
		$slug   = $pagina ? (string) $vars['pagename'] : ( isset( $vars['name'] ) ? (string) $vars['name'] : '' );
		if ( '' === $slug || false !== strpos( $slug, '/' ) || ! function_exists( 'mee_lang_lingua_del_sito' ) ) {
			return $vars;
		}
		if ( $pagina ) {
			$tipo = 'page';
		} else {
			$tipo = empty( $vars['post_type'] ) ? 'post' : $vars['post_type'];
		}
		if ( ! is_string( $tipo ) ) {
			return $vars;
		}
		$id = (int) mee_lang_url_cerca( array( $slug ), array( $tipo ), (string) mee_lang_lingua_del_sito() );
		if ( $id <= 0 ) {
			return $vars;
		}
		unset( $vars['name'], $vars['pagename'] );
		if ( 'page' === $tipo ) {
			$vars['page_id'] = $id;
		} else {
			$vars['p'] = $id;
			if ( 'post' !== $tipo ) {
				$vars['post_type'] = $tipo;
			}
		}
		return $vars;
	}
}

/**
 * La richiesta che arriva da /de/qualcosa/ diventa la copia giusta.
 *
 * Si sostituisce la ricerca di WordPress con l'ID trovato: da quel momento in
 * poi WordPress crede di aver ricevuto una richiesta normale per quel post, e
 * tutto il resto (titolo, template, commenti, WooCommerce) funziona da solo.
 * Se la copia non c'e' la richiesta resta com'e' e WordPress risponde 404:
 * un indirizzo tradotto che non esiste NON deve mostrare la pagina italiana.
 */
if ( ! function_exists( 'mee_lang_url_risolvi' ) ) {
	function mee_lang_url_risolvi( $vars ) {
		if ( ! is_array( $vars ) ) {
			return $vars;
		}

		$lingua   = isset( $vars['mee_lang_lingua'] ) ? strtolower( trim( (string) $vars['mee_lang_lingua'] ) ) : '';
		$percorso = isset( $vars['mee_lang_percorso'] ) ? urldecode( trim( (string) $vars['mee_lang_percorso'], '/' ) ) : '';
		/* [3/11/2026] La lingua arrivava da un prefisso scritto nell'indirizzo
		   (/it/..., /de/...), non dedotta: allora non si cerca niente, si lascia
		   com'e'. Cosi' /it/chi-siamo/ resta un 404 vero (la lingua del sito non si
		   mette davanti all'indirizzo) e la ricerca dello slug vale solo per gli
		   indirizzi senza prefisso. */
		$prefisso_scritto = '' !== $lingua;

		if ( '' === $lingua ) {
			$da_indirizzo = mee_lang_url_da_indirizzo();
			$lingua       = $da_indirizzo[0];
			$percorso     = $da_indirizzo[1];
		}

		if ( '' === $lingua ) {
			return mee_lang_url_slug_doppio( $vars );
		}

		/* La lingua del sito non si mette MAI davanti all'indirizzo: /it/chi-siamo/
		   non esiste, l'indirizzo italiano e' /chi-siamo/. Le regole di riscrittura
		   riconoscono qualunque codice di due lettere, quindi "it" puo' arrivare
		   come variabile: in quel caso la richiesta si lascia com'e' e WordPress
		   risponde 404, invece di mostrare la pagina italiana sotto un prefisso
		   che il plugin non usa. */
		if ( function_exists( 'mee_lang_lingua_del_sito' ) && $lingua === (string) mee_lang_lingua_del_sito() ) {
			/* [3/11/2026] Pero' lo slug va cercato NELLA lingua giusta. Caso vero sulla
			   copia di Breed: "vivi-sexy" esiste in inglese (post 218) e in olandese
			   (post 20903). Senza aiuto WordPress apriva quella olandese sotto
			   /vivi-sexy/, e il redirect canonico rimandava all'infinito. */
			if ( ! $prefisso_scritto && '' !== $percorso && function_exists( 'mee_lang_url_trova' ) ) {
				$pezzi_percorso = explode( '/', $percorso );
				$ultimo         = (string) end( $pezzi_percorso );
				$trovato        = (int) mee_lang_url_trova( $ultimo, $lingua );
				if ( $trovato > 0 && 'publish' === get_post_status( $trovato ) ) {
					$vars['page_id'] = $trovato;
					unset( $vars['p'], $vars['name'], $vars['pagename'] );
				}
			}
			/* [20/11/2026] provato sulla copia di Breed: /en/qualsiasi-cosa/ dava la home con 200 (doppioni per Google). */
			if ( $prefisso_scritto ) {
				$vars['error'] = '404';
			}
			return $vars;
		}

		if ( ! function_exists( 'mee_lang_lingua_del_sito' ) || ( $lingua !== (string) mee_lang_lingua_del_sito() && ( ! function_exists( 'mee_lang_lingua_traduzione' ) || $lingua !== (string) mee_lang_lingua_traduzione() ) ) ) {
			return $vars;
		}

		/* /de/ - la pagina iniziale in quella lingua. */
		if ( '' === $percorso ) {
			$fronte = (int) get_option( 'page_on_front' );
			if ( $fronte > 0 && function_exists( 'mee_lang_gruppo' ) ) {
				$gruppo = mee_lang_gruppo( $fronte );
				if ( isset( $gruppo[ $lingua ] ) ) {
					$copia = (int) $gruppo[ $lingua ];
					if ( $copia > 0 && 'publish' === get_post_status( $copia ) ) {
						$vars['page_id'] = $copia;
						unset( $vars['p'], $vars['name'], $vars['pagename'] );
					}
				}
			}
			return $vars;
		}

		/* Un archivio tassonomico tradotto o l'archivio prodotti usa la stessa struttura, con la lingua davanti. */
		/* [20/11/2026] provato sulla copia di Breed: /it/x/feed/, /it/x/embed/ e /it/2026/page/2/ davano 404 o 301. I suffissi di WordPress si staccano prima di cercare. */
		$extra = array();
		if ( preg_match( '#^(.+?)/page/(\d+)$#', $percorso, $m ) ) { $percorso = $m[1]; $extra['paged'] = (int) $m[2]; }
		if ( preg_match( '#^(.+?)/(?:feed/)?(feed|rdf|rss|rss2|atom)$#', $percorso, $m ) ) { $percorso = $m[1]; $extra['feed'] = $m[2]; }
		if ( preg_match( '#^(.+?)/(embed|trackback)$#', $percorso, $m ) ) { $percorso = $m[1]; $extra[ 'embed' === $m[2] ? 'embed' : 'tb' ] = 'embed' === $m[2] ? 'true' : '1'; }
		if ( preg_match( '#^(.+?)/(\d{1,3})$#', $percorso, $m ) ) { $percorso = $m[1]; $extra['page'] = (int) $m[2]; }

		/* Archivio prodotti WooCommerce. Lo slug base si calcola sulla pagina
		   negozio ORIGINALE (non quella filtrata per lingua): altrimenti in
		   contesto nl lo slug diventa nl/shop e il ramo non scatta. */
		if ( '' !== $percorso ) {
			$shop_id_grezzo = function_exists( 'mee_lang_woo_opzione_grezza' ) ? (int) mee_lang_woo_opzione_grezza( 'woocommerce_shop_page_id' ) : 0;
			if ( $shop_id_grezzo <= 0 && function_exists( 'get_option' ) ) {
				$shop_id_grezzo = (int) get_option( 'woocommerce_shop_page_id' );
			}
			$shop_link = $shop_id_grezzo > 0 && function_exists( 'get_permalink' ) ? get_permalink( $shop_id_grezzo ) : ( function_exists( 'get_post_type_archive_link' ) ? get_post_type_archive_link( 'product' ) : false );
			if ( $shop_link ) {
				$shop_path = trim( (string) wp_parse_url( $shop_link, PHP_URL_PATH ), '/' );
				$casa      = wp_parse_url( home_url( '/' ) );
				$casa_path = is_array( $casa ) && isset( $casa['path'] ) ? trim( (string) $casa['path'], '/' ) : '';
				if ( '' !== $casa_path && 0 === strpos( $shop_path, $casa_path ) ) {
					$shop_path = trim( substr( $shop_path, strlen( $casa_path ) ), '/' );
				}
				if ( $percorso === $shop_path ) {
					$vars['post_type'] = 'product';
					unset( $vars['page_id'], $vars['p'], $vars['name'], $vars['pagename'], $vars['error'], $vars['category_name'], $vars['tag'], $vars['taxonomy'], $vars['term'], $vars['s'] );
					return array_merge( $vars, $extra );
				}
			}
		}

		$slug_termine = basename( $percorso );
		/* [20/11/2026] provato sulla copia di Breed: /it/shop/2026/ (prodotto) apriva la categoria 2026.
		   Con piu' parti, l'archivio si apre solo se la parte prima e' la base delle categorie o una categoria madre. */
		$parti = explode( '/', trim( (string) $percorso, '/' ) );
		if ( count( $parti ) > 1 ) {
			$woo      = (array) get_option( 'woocommerce_permalinks', array() );
			$basi     = array(
				trim( (string) get_option( 'category_base' ), '/' ) ? trim( (string) get_option( 'category_base' ), '/' ) : 'category',
				trim( (string) get_option( 'tag_base' ), '/' ) ? trim( (string) get_option( 'tag_base' ), '/' ) : 'tag',
				! empty( $woo['category_base'] ) ? trim( (string) $woo['category_base'], '/' ) : 'product-category',
				! empty( $woo['tag_base'] ) ? trim( (string) $woo['tag_base'], '/' ) : 'product-tag',
			);
			$prima    = implode( '/', array_slice( $parti, 0, -1 ) );
			$madre    = $parti[ count( $parti ) - 2 ];
			$da_madre = function_exists( 'get_term_by' ) && ( get_term_by( 'slug', $madre, 'category' ) || get_term_by( 'slug', $madre, 'product_cat' ) );
			if ( ! in_array( $prima, $basi, true ) && ! $da_madre ) {
				$slug_termine = '';
			}
		}
		foreach ( array( 'category', 'post_tag', 'product_cat', 'product_tag' ) as $tassonomia ) {
			if ( ! function_exists( 'get_term_by' ) ) {
				break;
			}
			$termine = get_term_by( 'slug', $slug_termine, $tassonomia );
			/* [19/11/2026] Il vecchio indirizzo di una copia fusa (nascosta a get_terms) apre la categoria unica, mai 404. */
			if ( ( ! $termine || is_wp_error( $termine ) ) && function_exists( 'mee_lang_termine_fuso_dallo_slug' ) ) {
				$termine = mee_lang_termine_fuso_dallo_slug( $slug_termine, $tassonomia );
			}
			if ( ! $termine || is_wp_error( $termine ) ) {
				continue;
			}
			/* [6/11/2026] Breed: tre categorie con lo stesso slug «2026», e l'italiana fuori dal gruppo
			   dava 404. A parita' di slug vince quella nella lingua dell'indirizzo. */
			if ( function_exists( 'get_terms' ) && function_exists( 'mee_lang_woo_lingua_del_termine' ) ) {
				$uguali = get_terms( array( 'taxonomy' => $tassonomia, 'slug' => $slug_termine, 'hide_empty' => false ) );
				foreach ( is_array( $uguali ) ? $uguali : array() as $uguale ) {
					if ( $lingua === mee_lang_woo_lingua_del_termine( (int) $uguale->term_id ) ) {
						$termine = $uguale;
						break;
					}
				}
			}
			$termine_id = function_exists( 'mee_lang_woo_termine_in_lingua' ) ? mee_lang_woo_termine_in_lingua( (int) $termine->term_id, $lingua ) : 0;
			/* [19/11/2026] Categoria unica: /nl/2026/ apre lo stesso termine di tutte le lingue. */
			if ( function_exists( 'mee_lang_tassonomia_traducibile' ) && ! mee_lang_tassonomia_traducibile( $tassonomia ) ) {
				$fuso       = (int) get_term_meta( (int) $termine->term_id, 'mee_lang_fuso', true );
				$termine_id = $fuso > 0 ? $fuso : (int) $termine->term_id;
			}
			/* [30/10/2026] Un termine senza lingua e senza gruppo (nato prima del plugin) e'
			   neutro: si serve com'e', invece del 404. Uno con la sua lingua e senza copia
			   in questa resta 404: non si mostra la lingua sbagliata. */
			if ( $termine_id <= 0 && function_exists( 'mee_lang_woo_lingua_del_termine' ) && function_exists( 'mee_lang_woo_termini_del_gruppo' )
				&& '' === mee_lang_woo_lingua_del_termine( (int) $termine->term_id ) && empty( mee_lang_woo_termini_del_gruppo( (int) $termine->term_id ) ) ) {
				$termine_id = (int) $termine->term_id;
			}
			if ( $termine_id > 0 ) {
				$vars['taxonomy'] = $tassonomia;
				$vars['term'] = (string) get_term_field( 'slug', $termine_id, $tassonomia );
				/* [6/11/2026] Con lo stesso slug WordPress prendeva il primo termine: /it/2016/ apriva la categoria inglese. */
				$vars['tax_query'] = array( array( 'taxonomy' => $tassonomia, 'field' => 'term_id', 'terms' => (int) $termine_id ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- tax_query is the feature itself
				/* [20/11/2026] noweapon (Newspaper): molti temi leggono get_query_var('cat') / ('tag_id'); senza, /it/category/news/ mostrava un'altra categoria. */
				if ( 'category' === $tassonomia ) { $vars['cat'] = (int) $termine_id; } elseif ( 'post_tag' === $tassonomia ) { $vars['tag_id'] = (int) $termine_id; }
				/* attachment: /it/<slug>/ puo' arrivare dalla regola degli allegati (copia di Breed, 30/10). */
				unset( $vars['p'], $vars['page_id'], $vars['name'], $vars['pagename'], $vars['attachment'], $vars['error'], $vars['category_name'], $vars['tag'], $vars['post_type'], $vars['s'] );
				return array_merge( $vars, $extra );
			}
		}

		$id = mee_lang_url_trova( $percorso, $lingua );
		if ( $id > 0 ) {
			/* [24/10/2026] 'p' da solo cerca fra gli ARTICOLI: una pagina tradotta dava
			   404 (/en/chi-siamo/, visto su Playground). Pagina = page_id; per gli altri
			   tipi si dice anche il tipo. */
			$tipo = function_exists( 'get_post_type' ) ? (string) get_post_type( $id ) : '';
			if ( 'page' === $tipo ) {
				$vars['page_id'] = $id;
				unset( $vars['p'] );
			} else {
				$vars['p'] = $id;
			}
			unset(
				$vars['name'],
				$vars['pagename'],
				$vars['page'],
				$vars['attachment'],
				$vars['error'],
				$vars['category_name'],
				$vars['tag'],
				$vars['taxonomy'],
				$vars['term'],
				$vars['post_type'],
				$vars['s']
			);
			if ( 'page' !== $tipo && '' !== $tipo ) {
				$vars['post_type'] = $tipo;
			}
			$vars = array_merge( $vars, $extra );
		} elseif ( isset( $vars['mee_lang_lingua'] ) ) {
			/* /it/qualcosa/ che non esiste (o e' in bozza): 404 vero. Senza questo
			   WordPress non capiva le due variabili nostre e rispondeva 200 con la
			   pagina iniziale (provato su tre siti: /it/zzz/ dava 200 e il blog),
			   cioe' un contenuto doppio per Google su ogni indirizzo sbagliato. */
			$vars['error'] = '404';
		}

		return $vars;
	}
}

/**
 * Cerca un contenuto per slug, con la lingua scritta nel meta (o senza lingua).
 *
 * @param array  $slugs  Gli slug da provare, nell'ordine.
 * @param array  $tipi   I tipi di contenuto pubblici.
 * @param string $lingua Il codice lingua da pretendere, o '' per non filtrare.
 * @return int L'ID trovato, o 0.
 */
if ( ! function_exists( 'mee_lang_url_cerca' ) ) {
	function mee_lang_url_cerca( $slugs, $tipi, $lingua = '' ) {
		if ( ! function_exists( 'get_posts' ) ) {
			return 0;
		}

		foreach ( (array) $slugs as $slug ) {
			$slug = trim( (string) $slug, '/' );
			if ( '' === $slug ) {
				continue;
			}

			$argomenti = array(
				'post_type'        => $tipi,
				'name'             => $slug,
				'post_status'      => 'publish',
				'posts_per_page'   => 1,
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => false,
			);

			if ( '' !== $lingua ) {
				$argomenti['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- meta_query is the feature itself
					array(
						'key'   => 'mee_lang',
						'value' => $lingua,
					),
				);
			}

			$trovati = get_posts( $argomenti );
			if ( is_array( $trovati ) && ! empty( $trovati ) ) {
				return (int) $trovati[0];
			}
		}

		return 0;
	}
}

/**
 * La copia tradotta che corrisponde a uno slug e a una lingua.
 *
 * Tre strade, in ordine:
 * 1. lo slug com'e' scritto nell'indirizzo, se ha gia' la lingua giusta
 *    (una copia nata con lo slug "chi-siamo" in un sito dove la base e' un'altra);
 * 2. lo slug con il suffisso della lingua ("chi-siamo-de"): e' la forma che
 *    usa mee-lang quando crea le copie;
 * 3. lo slug della pagina nella lingua di partenza e poi il GRUPPO, che sa
 *    per certo qual e' la copia in ogni lingua.
 *
 * La terza strada e' quella che rende il plugin "sempre funzionante": non
 * dipende da come si chiama la copia nel database. Se il cliente rinomina la
 * copia, se arriva da un import con uno slug diverso, se un altro plugin ha
 * toccato lo slug: l'indirizzo continua a funzionare lo stesso.
 *
 * @param string $percorso Lo slug chiesto nell'indirizzo.
 * @param string $lingua   Il codice lingua.
 * @return int L'ID della copia, o 0.
 */
if ( ! function_exists( 'mee_lang_url_trova' ) ) {
	function mee_lang_url_trova( $percorso, $lingua ) {
		$percorso = trim( (string) $percorso, '/' );
		if ( '' === $percorso ) {
			return 0;
		}

		$tipi = function_exists( 'get_post_types' )
			? array_values( get_post_types( array( 'public' => true ), 'names' ) )
			: array( 'post', 'page' );

		/* 1 e 2: lo slug dell'indirizzo, con e senza suffisso della lingua. */
		$id = mee_lang_url_cerca( array( $percorso, $percorso . '-' . $lingua ), $tipi, $lingua );
		if ( $id > 0 ) {
			return $id;
		}

		/* 3: la pagina nella lingua di partenza, e da li' il suo gruppo. */
		$base = mee_lang_url_cerca( array( $percorso ), $tipi, '' );
		if ( $base > 0 && function_exists( 'mee_lang_gruppo' ) ) {
			$gruppo = mee_lang_gruppo( $base );
			if ( isset( $gruppo[ $lingua ] ) ) {
				$copia = (int) $gruppo[ $lingua ];
				if ( $copia > 0 && 'publish' === get_post_status( $copia ) ) {
					return $copia;
				}
			}
		}

		/* Ripiego per prodotti e tipi con prefisso ("shop/slug"): l'ultima parte. */
		if ( false !== strpos( $percorso, '/' ) ) {
			$parti = explode( '/', $percorso );
			return mee_lang_url_trova( (string) end( $parti ), $lingua );
		}

		return 0;
	}
}

/**
 * I vecchi indirizzi ("benvenuti-de") portano al nuovo ("/de/benvenuti/").
 *
 * Un 301, non un doppio indirizzo: due indirizzi per la stessa pagina sono un
 * guaio per Google, e chi ha gia' mandato in giro il vecchio link non deve
 * trovare un 404. Il confronto e' fra percorsi, quindi funziona anche se il
 * sito sta in una sottocartella.
 */
if ( ! function_exists( 'mee_lang_url_redirect_canonico' ) ) {
	function mee_lang_url_redirect_canonico() {
		if ( function_exists( 'is_admin' ) && is_admin() ) {
			return;
		}
		if ( ! function_exists( 'is_singular' ) || ! is_singular() ) {
			return;
		}
		/* [20/11/2026] provato sulla copia di Breed: /articolo/feed/, /embed/ e /2/ finivano con un 301 sull'articolo. */
		if ( is_feed() || is_embed() || is_trackback() || (int) get_query_var( 'page' ) > 1 || (int) get_query_var( 'cpage' ) > 0 ) {
			return;
		}

		$post = get_queried_object();
		if ( ! is_object( $post ) || empty( $post->ID ) ) {
			return;
		}
		/* [31/10/2026] La pagina iniziale non si sposta mai: WordPress la manda gia' a "/",
		   e spostarla al suo indirizzo tradotto faceva un giro senza fine (srwebdemo dopo
		   l'import da Polylang: "/" -> /en/home-2/ -> "/"). */
		if ( (int) $post->ID === (int) get_option( 'page_on_front' ) ) {
			return;
		}

		/* [2/11/2026] Niente redirect quando la pagina servita non e' della lingua
		   dell'indirizzo. Caso vero sulla copia di Breed: due pagine con lo stesso slug
		   in due lingue ("vivi-sexy" in inglese e in olandese). /vivi-sexy/ apriva la
		   pagina olandese, il "canonico" la mandava a /nl/vivi-sexy/, che apriva quella
		   inglese e tornava a /vivi-sexy/: un giro senza fine, il browser dice "troppi
		   reindirizzamenti". Qui la lingua non combacia, quindi il problema sta in quale
		   pagina si e' aperta, non nell'indirizzo: si serve la pagina e si lascia stare. */
		if ( function_exists( 'mee_lang_url_da_indirizzo' ) ) {
			$da_indirizzo     = (array) mee_lang_url_da_indirizzo();
			$lingua_indirizzo = isset( $da_indirizzo[0] ) ? (string) $da_indirizzo[0] : '';
			/* [3/11/2026] Senza prefisso la lingua dell'indirizzo e' quella del sito:
			   mee_lang_url_da_indirizzo() torna vuoto, e senza questo la guardia qui
			   sotto non scattava mai (il giro di /vivi-sexy/ restava). */
			if ( '' === $lingua_indirizzo && function_exists( 'mee_lang_lingua_del_sito' ) ) {
				$lingua_indirizzo = (string) mee_lang_lingua_del_sito();
			}
			$lingua_post      = (string) get_post_meta( (int) $post->ID, 'mee_lang', true );
			if ( '' === $lingua_post && function_exists( 'mee_lang_lingua_del_sito' ) ) {
				$lingua_post = (string) mee_lang_lingua_del_sito();
			}
			if ( '' !== $lingua_indirizzo && '' !== $lingua_post && $lingua_indirizzo !== $lingua_post ) {
				return;
			}
		}

		$giusto = get_permalink( (int) $post->ID );
		if ( ! is_string( $giusto ) || '' === $giusto ) {
			return;
		}

		$richiesto = isset( $_SERVER['REQUEST_URI'] ) ? (string) esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		if ( '' === $richiesto ) {
			return;
		}

		$richiesto = (string) strtok( $richiesto, '?' );
		$giusto_p  = wp_parse_url( $giusto );
		$giusto_p  = is_array( $giusto_p ) && isset( $giusto_p['path'] ) ? (string) $giusto_p['path'] : '';

		if ( '' === $giusto_p ) {
			return;
		}
		if ( trailingslashit( $richiesto ) === trailingslashit( $giusto_p ) ) {
			return;
		}

		if ( function_exists( 'wp_safe_redirect' ) ) {
			wp_safe_redirect( $giusto, 301 );
			exit;
		}
	}
}

/**
 * Il redirect canonico di WordPress solo quando la pagina servita e' gia' della
 * lingua giusta.
 *
 * Con due pagine dallo stesso slug in due lingue ("vivi-sexy" in inglese e in
 * olandese, caso vero sulla copia di Breed) WordPress apre la pagina dell'altra
 * lingua e il suo canonico la rimanda a /nl/..., che a sua volta apre l'inglese
 * e torna indietro: il browser dice "troppi reindirizzamenti". Qui si spegne il
 * canonico quando le due lingue non combaciano: reindirizzare non risolve
 * niente, perche' la pagina aperta non e' quella che l'indirizzo chiede. Il
 * caso lo vede il controllo del gruppo, che propone la correzione.
 *
 * @param string|false $redirect_url L'indirizzo a cui WordPress vorrebbe mandare.
 * @return string|false
 */
if ( ! function_exists( 'mee_lang_url_canonico_solo_se_stessa_lingua' ) ) {
	function mee_lang_url_canonico_solo_se_stessa_lingua( $redirect_url ) {
		if ( ! function_exists( 'is_singular' ) || ! is_singular() ) {
			return $redirect_url;
		}
		if ( ! function_exists( 'get_queried_object_id' ) ) {
			return $redirect_url;
		}
		$id = (int) get_queried_object_id();
		if ( $id <= 0 ) {
			return $redirect_url;
		}
		if ( function_exists( 'mee_lang_url_da_indirizzo' ) ) {
			$da_indirizzo     = (array) mee_lang_url_da_indirizzo();
			$lingua_indirizzo = isset( $da_indirizzo[0] ) ? (string) $da_indirizzo[0] : '';
			/* [3/11/2026] Senza prefisso la lingua dell'indirizzo e' quella del sito:
			   mee_lang_url_da_indirizzo() torna vuoto, e senza questo la guardia qui
			   sotto non scattava mai (il giro di /vivi-sexy/ restava). */
			if ( '' === $lingua_indirizzo && function_exists( 'mee_lang_lingua_del_sito' ) ) {
				$lingua_indirizzo = (string) mee_lang_lingua_del_sito();
			}
			$lingua_post      = (string) get_post_meta( $id, 'mee_lang', true );
			if ( '' === $lingua_post && function_exists( 'mee_lang_lingua_del_sito' ) ) {
				$lingua_post = (string) mee_lang_lingua_del_sito();
			}
			if ( '' !== $lingua_indirizzo && '' !== $lingua_post && $lingua_indirizzo !== $lingua_post ) {
				return false;
			}
		}

		return $redirect_url;
	}
}

/**
 * Le regole si fanno conoscere a WordPress quando cambia la versione.
 *
 * Senza questo, su un sito che aggiorna il plugin le regole vecchie restano
 * scritte nel database e i nuovi indirizzi non si aprono finche' qualcuno non
 * va in Impostazioni > Permalink e salva. Nessun cliente lo fa mai.
 */
if ( ! function_exists( 'mee_lang_url_forse_flush' ) ) {
	function mee_lang_url_forse_flush() {
		$versione = '2'; // [24/10/2026] regole nuove: solo le lingue attive
		if ( get_option( 'mee_lang_regole_versione' ) === $versione ) {
			return;
		}
		if ( function_exists( 'flush_rewrite_rules' ) ) {
			flush_rewrite_rules( false );
		}
		update_option( 'mee_lang_regole_versione', $versione );
	}
}

/**
 * Il percorso della richiesta, senza la cartella del sito, senza query e decodificato.
 *
 * @return string Il percorso (es. "fr/benvenuti/"), o '' se non si puo' leggere.
 */
if ( ! function_exists( 'mee_lang_url_percorso_richiesto' ) ) {
	function mee_lang_url_percorso_richiesto() {
		if ( ! isset( $_SERVER['REQUEST_URI'] ) || ! is_string( $_SERVER['REQUEST_URI'] ) ) {
			return '';
		}
		$richiesto = (string) strtok( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), '?' );
		$richiesto = urldecode( $richiesto );

		/* La cartella del sito, se il sito sta in una sottocartella. */
		$casa      = wp_parse_url( home_url( '/' ) );
		$casa_path = is_array( $casa ) && isset( $casa['path'] ) ? (string) $casa['path'] : '';
		if ( '' !== $casa_path && '/' !== $casa_path && 0 === strpos( $richiesto, $casa_path ) ) {
			$richiesto = substr( $richiesto, strlen( $casa_path ) );
		}
		return (string) $richiesto;
	}
}

/**
 * [28/12/2026] WordPress, quando una pagina non c'e', «indovina» la pagina giusta
 * con lo stesso slug: cosi' /xx/benvenuti/ (lingua che il sito non ha) finiva
 * riportato a /benvenuti/ con 301. Per un prefisso di lingua che il sito non gestisce
 * l'indovina si spegne: la pagina e' un 404 vero. Le lingue spente note (/fr/) hanno
 * gia' il loro redirect in mee_lang_url_lingua_spenta_redirect().
 *
 * @param mixed $pre Valore del filtro (null se nessuno l'ha cambiato).
 * @return mixed
 */
if ( ! function_exists( 'mee_lang_url_blocca_indovina_404' ) ) {
	function mee_lang_url_blocca_indovina_404( $pre ) {
		if ( null !== $pre ) {
			return $pre;
		}
		$pezzi  = explode( '/', trim( mee_lang_url_percorso_richiesto(), '/' ) );
		$primo  = strtolower( (string) $pezzi[0] );
		if ( ! preg_match( '/^[a-z]{2}(-[a-z]{2})?$/', $primo ) ) {
			return $pre;
		}
		if ( function_exists( 'mee_lang_url_lingua_gestita' ) && mee_lang_url_lingua_gestita( $primo ) ) {
			return $pre;
		}
		return false;
	}
}

/**
 * La lingua e' una di quelle GESTITE adesso (del sito o la traduzione)?
 *
 * @param string $codice Il codice lingua.
 * @return bool
 */
if ( ! function_exists( 'mee_lang_url_lingua_gestita' ) ) {
	function mee_lang_url_lingua_gestita( $codice ) {
		$codice = strtolower( trim( (string) $codice ) );
		if ( '' === $codice ) {
			return false;
		}
		if ( function_exists( 'mee_lang_lingua_del_sito' ) && $codice === strtolower( (string) mee_lang_lingua_del_sito() ) ) {
			return true;
		}
		return function_exists( 'mee_lang_lingua_traduzione' ) && $codice === strtolower( (string) mee_lang_lingua_traduzione() );
	}
}

/**
 * [28/12/2026] Dove va un indirizzo di una lingua SPENTA (/fr/benvenuti/, dopo il cambio di lingua).
 *
 * Le regole di riscrittura riconoscono solo le due lingue gestite, quindi /fr/...
 * era un 404. Qui si cerca la copia con la strada di sempre (mee_lang_url_trova) e:
 * - se ha una pagina base, si va alla base (301);
 * - se e' orfana, si va al suo indirizzo nativo, ma solo se WordPress lo serve davvero
 *   (altrimenti si rischia un altro 404 o la pagina sbagliata): e' la lingua di ripiego;
 * - la home in lingua spenta (/fr/) va alla home del sito.
 * Un indirizzo che non corrisponde a niente torna '' e resta un 404 vero.
 *
 * @param string $richiesto Il percorso richiesto, senza la cartella del sito e senza query.
 * @return string L'indirizzo completo di destinazione, o ''.
 */
if ( ! function_exists( 'mee_lang_url_lingua_spenta_destinazione' ) ) {
	function mee_lang_url_lingua_spenta_destinazione( $richiesto ) {
		if ( ! function_exists( 'mee_lang_lingue_disponibili' ) ) {
			return '';
		}
		$pezzi  = explode( '/', trim( (string) $richiesto, '/' ) );
		$codice = strtolower( trim( (string) $pezzi[0] ) );
		if ( '' === $codice || ! array_key_exists( $codice, (array) mee_lang_lingue_disponibili() ) ) {
			return '';
		}
		if ( mee_lang_url_lingua_gestita( $codice ) ) {
			return '';
		}

		array_shift( $pezzi );
		$percorso = trim( implode( '/', $pezzi ), '/' );
		if ( '' === $percorso ) {
			return home_url( '/' );
		}

		$id = (int) mee_lang_url_trova( $percorso, $codice );
		if ( $id <= 0 || 'publish' !== get_post_status( $id ) ) {
			return '';
		}

		$base = function_exists( 'mee_lang_base_id' ) ? (int) mee_lang_base_id( $id ) : 0;
		if ( $base > 0 && $base !== $id && 'publish' === get_post_status( $base ) ) {
			$nuovo = get_permalink( $base );
			return is_string( $nuovo ) ? $nuovo : '';
		}

		$nativo = get_permalink( $id );
		if ( ! is_string( $nativo ) || '' === $nativo || (int) url_to_postid( $nativo ) !== $id ) {
			return home_url( '/' );
		}
		return $nativo;
	}
}

/**
 * Il redirect 301 per gli indirizzi di una lingua spenta. Solo se la richiesta e'
 * un 404: un indirizzo che WordPress serve da solo non si tocca mai.
 */
if ( ! function_exists( 'mee_lang_url_lingua_spenta_redirect' ) ) {
	function mee_lang_url_lingua_spenta_redirect() {
		if ( function_exists( 'is_admin' ) && is_admin() ) {
			return;
		}
		if ( ! function_exists( 'is_404' ) || ! is_404() ) {
			return;
		}
		$richiesto = mee_lang_url_percorso_richiesto();
		if ( '' === $richiesto ) {
			return;
		}

		$nuovo = mee_lang_url_lingua_spenta_destinazione( $richiesto );
		if ( '' === $nuovo || ! function_exists( 'wp_safe_redirect' ) ) {
			return;
		}
		wp_safe_redirect( $nuovo, 301 );
		exit;
	}
}

if ( ! defined( 'MEE_LANG_URL' ) ) {
	define( 'MEE_LANG_URL', true );

	add_action( 'init', 'mee_lang_url_registra_regole', 5 );
	/* Priorita' 2: dopo il redirect dei vecchi indirizzi (1), prima di quello canonico (10). */
	add_action( 'template_redirect', 'mee_lang_url_lingua_spenta_redirect', 2 );
	add_filter( 'pre_redirect_guess_404_permalink', 'mee_lang_url_blocca_indovina_404', 10, 1 );
	add_action( 'init', 'mee_lang_url_forse_flush', 99 );
	add_filter( 'query_vars', 'mee_lang_url_query_vars' );
	add_filter( 'request', 'mee_lang_url_risolvi', 5 );
	/* [2/11/2026] Il redirect canonico di WordPress non deve rimandare una pagina alla
	   lingua sbagliata: con due pagine dallo stesso slug in due lingue il giro diventa
	   infinito (/vivi-sexy/ -> /nl/vivi-sexy/ -> /vivi-sexy/). Visto sulla copia di Breed. */
	add_filter( 'redirect_canonical', 'mee_lang_url_canonico_solo_se_stessa_lingua', 10, 1 );

	/* Gli indirizzi che si vedono. I tre filtri coprono pagine, articoli e
	   qualunque tipo di contenuto (prodotti compresi). */
	add_filter( 'page_link', 'mee_lang_url_permalink', 10, 2 );
	add_filter( 'post_link', 'mee_lang_url_permalink', 10, 2 );
	add_filter( 'post_type_link', 'mee_lang_url_permalink', 10, 2 );

	add_action( 'template_redirect', 'mee_lang_url_redirect_canonico', 1 );
}
