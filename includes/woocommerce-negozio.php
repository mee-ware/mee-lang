<?php
/**
 * mee-lang - WooCommerce: la vetrina (pagine, stringhe, email, pannello).
 *
 * E' il secondo pezzo del negozio. `woocommerce.php` (modulo A) sa creare il
 * prodotto tradotto; QUESTO file si occupa di quello che si vede e si legge:
 * 1. le PAGINE di WooCommerce (Negozio, Carrello, Cassa, Il mio account,
 *    Termini) devono essere quelle della lingua che si sta guardando, e questo
 *    si ottiene filtrando le option `option_woocommerce_*_page_id`. Il filtro
 *    agisce SOLO sul front-end: nel pannello di WordPress `wc_get_page_id()`
 *    deve continuare a restituire la pagina vera, se no il titolare che apre la
 *    Cassa per sistemarla si trova la Cassa tedesca.
 * 2. le STRINGHE di WooCommerce ("Add to cart", "Total", "Proceed to
 *    checkout"...) si traducono con la memoria di mee-lang, agganciando i
 *    filtri `gettext` e `gettext_with_context` sul solo dominio `woocommerce`.
 *    Dentro quel filtro NON si fa NESSUNA chiamata di rete: o la traduzione e'
 *    gia' in memoria, o si restituisce quello che c'era. Il front-end non deve
 *    mai aspettare una API per disegnare un bottone.
 * 3. le EMAIL d'ordine partono nella lingua dell'ordine: si aggancia il locale
 *    all'ordine in lavorazione, non si riscrive il testo delle email.
 * 4. la VISTA del pannello (scheda "Negozio"): interruttore, elenco dei
 *    prodotti con lo stato delle traduzioni, pulsante "Traduci il negozio" che
 *    accoda il lavoro con la coda che c'e' gia' (`mee_lang_coda_*`).
 *
 * Le funzioni del modulo A (`mee_lang_woo_*`) si chiamano SEMPRE dentro una
 * guardia `function_exists()`: questo file deve poter vivere anche se quel
 * modulo non c'e' ancora stato caricato, e senza WooCommerce non deve mai
 * nascere un errore fatale.
 *
 * Regole dure rispettate: funzioni procedurali con prefisso `mee_lang_`,
 * commenti in italiano, niente classi, niente `eval`, niente `curl` a mano,
 * niente `suppress_filters`, escaping con `esc_html`/`esc_attr`/`esc_url`,
 * stringhe dell'interfaccia con `__( ..., 'mee-lang' )`, e ogni azione che
 * scrive passa da `admin-post.php` con gettone e permesso.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * Lettura grezza delle option di WooCommerce
 * ---------------------------------------------------------------------- */

/**
 * Legge il valore vero di un'option `woocommerce_*_page_id` SENZA il filtro
 * della lingua di mee-lang. Toglie il filtro solo per questa chiamata.
 */
if ( ! function_exists( 'mee_lang_woo_opzione_grezza' ) ) {
	function mee_lang_woo_opzione_grezza( $nome ) {
		$nome = (string) $nome;
		if ( '' === $nome ) {
			return null;
		}

		$gancio   = 'option_' . $nome;
		$callback = 'mee_lang_woo_pagina_option_lingua';
		$rimosso  = false;
		if ( function_exists( 'remove_filter' ) ) {
			$rimosso = (bool) remove_filter( $gancio, $callback, 10 );
		}

		$valore = null;
		if ( function_exists( 'get_option' ) ) {
			$valore = get_option( $nome );
		}

		if ( $rimosso && function_exists( 'add_filter' ) ) {
			add_filter( $gancio, $callback, 10, 1 );
		}

		return $valore;
	}
}

/* -------------------------------------------------------------------------
 * Chi c'e' e in che lingua
 * ---------------------------------------------------------------------- */

/**
 * La lingua con cui si sta guardando il negozio (stringa vuota se non si sa).
 *
 * E' la lingua corrente di mee-lang: se risponde WPML o Polylang comanda lui,
 * poi il nostro meta, poi `?lang=`, poi la lingua del sito. Qui non si decide
 * niente, si chiede. Volutamente SENZA memoria interna: il filtro sulle option
 * gira anche prima che la pagina sia stata risolta, e una lingua messa in
 * cache troppo presto (la lingua del sito) resterebbe sbagliata per tutto il
 * resto della richiesta.
 */
if ( ! function_exists( 'mee_lang_woo_lingua_negozio' ) ) {
	function mee_lang_woo_lingua_negozio() {
		if ( ! function_exists( 'mee_lang_lingua_corrente' ) ) {
			return '';
		}
		return strtolower( trim( (string) mee_lang_lingua_corrente() ) );
	}
}

/**
 * La lingua base del negozio: la lingua del sito (l'originale dei prodotti).
 */
if ( ! function_exists( 'mee_lang_woo_lingua_base' ) ) {
	function mee_lang_woo_lingua_base() {
		if ( ! function_exists( 'mee_lang_lingua_del_sito' ) ) {
			return '';
		}
		return strtolower( trim( (string) mee_lang_lingua_del_sito() ) );
	}
}

/**
 * WooCommerce c'e' su questo sito?
 *
 * Serve alla vista: senza negozio non si disegna un pannello del negozio. Il
 * filtro esiste per le prove (e per un domani) e non cambia niente nel
 * comportamento normale.
 */
if ( ! function_exists( 'mee_lang_woo_negozio_c_e' ) ) {
	function mee_lang_woo_negozio_c_e() {
		$c_e = class_exists( 'WooCommerce' ) || function_exists( 'wc_get_page_id' ) || function_exists( 'wc_get_product' );
		return (bool) apply_filters( 'mee_lang_woo_negozio_c_e', $c_e );
	}
}

/* -------------------------------------------------------------------------
 * Le pagine del negozio nella lingua giusta
 * ---------------------------------------------------------------------- */

/**
 * La pagina di WooCommerce della lingua corrente (0 se non c'e' traduzione).
 *
 * Lo zero NON e' un errore: vuol dire "lascia la pagina originale". Una
 * traduzione in bozza, cestinata o che punta a un ID morto vale zero, perche'
 * un carrello in bozza e' una pagina bianca per il cliente, e una pagina bianca
 * e' peggio di una pagina in italiano.
 */
if ( ! function_exists( 'mee_lang_woo_pagina_in_lingua' ) ) {
	function mee_lang_woo_pagina_in_lingua( $page_id ) {
		$page_id = (int) $page_id;
		if ( $page_id <= 0 ) {
			return 0;
		}

		/* Se il cliente non ha acceso il negozio, le pagine restano quelle
		   di WooCommerce: mee-lang non si intromette. */
		if ( function_exists( 'mee_lang_woo_attivo' ) && ! mee_lang_woo_attivo() ) {
			return 0;
		}

		$lingua = mee_lang_woo_lingua_negozio();
		$sito   = mee_lang_woo_lingua_base();
		if ( '' === $lingua || $lingua === $sito ) {
			return 0;
		}

		return mee_lang_woo_pagina_del_gruppo( $page_id, $lingua );
	}
}

/**
 * La pagina del gruppo che parla quella lingua, se e' una pagina vera e
 * pubblicata. 0 in tutti gli altri casi.
 */
if ( ! function_exists( 'mee_lang_woo_pagina_del_gruppo' ) ) {
	function mee_lang_woo_pagina_del_gruppo( $page_id, $lingua ) {
		$page_id = (int) $page_id;
		$lingua  = strtolower( trim( (string) $lingua ) );
		if ( $page_id <= 0 || '' === $lingua ) {
			return 0;
		}

		$gruppo = array();
		if ( function_exists( 'mee_lang_gruppo' ) ) {
			$gruppo = (array) mee_lang_gruppo( $page_id );
		}
		if ( empty( $gruppo ) && function_exists( 'get_post_meta' ) ) {
			$gruppo = get_post_meta( $page_id, 'mee_lang_gruppo', true );
		}
		if ( ! is_array( $gruppo ) ) {
			return 0;
		}

		$copia = isset( $gruppo[ $lingua ] ) ? (int) $gruppo[ $lingua ] : 0;
		if ( $copia <= 0 || $copia === $page_id ) {
			return 0;
		}

		/* La pagina deve esistere ed essere pubblicata: una bozza non si
		   manda al cliente. */
		if ( function_exists( 'get_post' ) && ! get_post( $copia ) ) {
			return 0;
		}
		if ( function_exists( 'get_post_status' ) ) {
			$stato = (string) get_post_status( $copia );
			if ( 'publish' !== $stato && 'private' !== $stato ) {
				return 0;
			}
		}

		return $copia;
	}
}

/**
 * Il filtro delle option `option_woocommerce_*_page_id`.
 *
 * Si aggancia SOLO sul front-end (`! is_admin()`): nel pannello le option
 * devono restare quelle scritte, altrimenti il titolare modifica la pagina
 * sbagliata. Se non c'e' una traduzione si restituisce il valore di partenza,
 * mai zero: un carrello cancellato sarebbe un negozio rotto.
 */
if ( ! function_exists( 'mee_lang_woo_pagina_option_lingua' ) ) {
	function mee_lang_woo_pagina_option_lingua( $page_id ) {
		/* Nel pannello di WordPress non si tocca niente. La stessa regola sta
		   in `mee_lang_switch_locale()`: la lingua dell'interfaccia e' quella
		   del titolare, non quella della pagina che sta scrivendo. */
		if ( function_exists( 'is_admin' ) && is_admin() ) {
			return $page_id;
		}

		$tradotta = mee_lang_woo_pagina_in_lingua( $page_id );
		return ( $tradotta > 0 ) ? $tradotta : $page_id;
	}
}

/**
 * Gli ID delle pagine di WooCommerce come sono scritti nelle option (le pagine
 * originali, senza il filtro della lingua: serve la base, non la copia).
 */
if ( ! function_exists( 'mee_lang_woo_pagine_cassa_ids' ) ) {
	function mee_lang_woo_pagine_cassa_ids() {
		$ids = array();
		foreach ( array( 'shop', 'cart', 'checkout', 'myaccount', 'terms' ) as $nome ) {
			$id = (int) get_option( 'woocommerce_' . $nome . '_page_id' );
			if ( $id > 0 ) {
				$ids[] = $id;
			}
		}
		return $ids;
	}
}

/**
 * Carrello, Cassa, Il mio account senza copia tradotta: /it/cart/ resta su
 * /it/cart/ e mostra la pagina originale, invece di finire sull'inglese.
 *
 * Causa trovata (url.php): per /it/cart/ non c'e' nessuna copia, quindi
 * `mee_lang_url_risolvi()` risponde 404; WordPress su un 404 indovina l'indirizzo
 * (redirect_guess_404_permalink) e manda con un 301 a /cart/. Anche se la pagina
 * si aprisse, `mee_lang_url_redirect_canonico()` e redirect_canonical la
 * riporterebbero a /cart/, perche' il permalink della base non ha la lingua.
 * Qui, SOLO per le pagine di WooCommerce, la richiesta si risolve sulla pagina
 * originale (filtro `request` dopo il nostro) e si spegne il rimando canonico.
 * La lingua del contesto resta quella dell'indirizzo (vedi lingua-corrente.php).
 *
 * shortcut: gli endpoint (/it/checkout/order-received/12/) non sono gestiti,
 * solo l'indirizzo esatto della pagina; da estendere se serve.
 */
if ( ! function_exists( 'mee_lang_woo_cassa_risolvi' ) ) {
	function mee_lang_woo_cassa_risolvi( $vars ) {
		if ( ! is_array( $vars ) || ( function_exists( 'is_admin' ) && is_admin() ) ) {
			return $vars;
		}
		if ( ! empty( $vars['page_id'] ) || ! empty( $vars['p'] ) ) {
			return $vars; /* gia' risolta (esiste la copia tradotta). */
		}
		if ( ! empty( $vars['post_type'] ) ) {
			return $vars; /* gia' risolta come archivio (es. prodotti). */
		}
		if ( function_exists( 'mee_lang_woo_attivo' ) && ! mee_lang_woo_attivo() ) {
			return $vars;
		}

		$lingua   = isset( $vars['mee_lang_lingua'] ) ? strtolower( trim( (string) $vars['mee_lang_lingua'] ) ) : '';
		$percorso = isset( $vars['mee_lang_percorso'] ) ? urldecode( trim( (string) $vars['mee_lang_percorso'], '/' ) ) : '';
		if ( '' === $lingua && function_exists( 'mee_lang_url_da_indirizzo' ) ) {
			list( $lingua, $percorso ) = mee_lang_url_da_indirizzo();
		}
		if ( '' === $lingua || '' === $percorso || $lingua === mee_lang_woo_lingua_base() ) {
			return $vars;
		}
		if ( ! function_exists( 'mee_lang_lingue_attive' ) || ! in_array( $lingua, (array) mee_lang_lingue_attive(), true ) ) {
			return $vars;
		}

		foreach ( mee_lang_woo_pagine_cassa_ids() as $id ) {
			$uri = function_exists( 'get_page_uri' ) ? (string) get_page_uri( $id ) : '';
			if ( '' === $uri && function_exists( 'get_post' ) && get_post( $id ) ) {
				$uri = (string) get_post( $id )->post_name;
			}
			if ( '' === $uri || 'publish' !== (string) get_post_status( $id ) ) {
				continue;
			}
			if ( $uri === $percorso ) {
				$vars['page_id'] = $id;
				unset( $vars['error'], $vars['pagename'], $vars['name'], $vars['p'] );
				return $vars;
			}
			/* [30/10/2026] Gli endpoint: /de/my-account/orders/, /de/checkout/order-received/7/.
			   Il primo pezzo dopo la pagina deve essere un endpoint vero di WooCommerce (elenco
			   preso da WC()->query), il resto e' il suo valore (il numero d'ordine). */
			if ( 0 === strpos( $percorso, $uri . '/' ) ) {
				$pezzi = explode( '/', substr( $percorso, strlen( $uri ) + 1 ), 2 );
				$var   = mee_lang_woo_variabile_endpoint( $pezzi[0] );
				if ( '' !== $var ) {
					$vars['page_id'] = $id;
					$vars[ $var ]    = isset( $pezzi[1] ) ? trim( $pezzi[1], '/' ) : '';
					unset( $vars['error'], $vars['pagename'], $vars['name'], $vars['p'] );
					return $vars;
				}
			}
		}
		return $vars;
	}
}

/**
 * La variabile di WooCommerce di un endpoint ("orders" => "orders", "order-received" => ...).
 * Stringa vuota se quel pezzo di indirizzo non e' un endpoint.
 */
if ( ! function_exists( 'mee_lang_woo_variabile_endpoint' ) ) {
	function mee_lang_woo_variabile_endpoint( $pezzo ) {
		if ( ! function_exists( 'WC' ) || ! is_object( WC() ) || ! is_object( WC()->query ) ) {
			return '';
		}
		foreach ( (array) WC()->query->get_query_vars() as $variabile => $slug ) {
			if ( (string) $slug === (string) $pezzo ) {
				return (string) $variabile;
			}
		}
		return '';
	}
}

/**
 * Un indirizzo del sito con la lingua davanti (o senza, per la lingua del sito).
 * Toglie prima un eventuale prefisso di lingua attiva: mai /de/de/cart/.
 */
if ( ! function_exists( 'mee_lang_woo_url_con_lingua' ) ) {
	function mee_lang_woo_url_con_lingua( $url, $lingua ) {
		$url    = (string) $url;
		$lingua = strtolower( trim( (string) $lingua ) );
		$casa   = trailingslashit( home_url() );
		if ( '' === $url || '' === $lingua || 0 !== strpos( $url, $casa ) ) {
			return $url;
		}
		$resto  = substr( $url, strlen( $casa ) );
		$attive = function_exists( 'mee_lang_lingue_attive' ) ? (array) mee_lang_lingue_attive() : array();
		if ( preg_match( '#^([a-z]{2}(?:-[a-z0-9]+)?)(?:/|$|\?)#i', $resto, $m ) && in_array( strtolower( $m[1] ), $attive, true ) ) {
			$resto = ltrim( substr( $resto, strlen( $m[1] ) ), '/' );
		}
		return ( $lingua === mee_lang_woo_lingua_base() ) ? $casa . $resto : $casa . $lingua . '/' . $resto;
	}
}

/**
 * [30/10/2026] Il link a Carrello, Cassa, Il mio account (e Negozio) senza copia tradotta
 * porta la lingua: il menu, wc_get_cart_url() e gli endpoint dell'account partono tutti da
 * get_permalink() di quella pagina. Senza questo, da /de/ si finiva su /cart/ in italiano
 * (e /de/checkout/ con il carrello vuoto rimandava a /cart/).
 */
if ( ! function_exists( 'mee_lang_woo_cassa_page_link' ) ) {
	function mee_lang_woo_cassa_page_link( $url, $post_id = 0 ) {
		if ( ( function_exists( 'is_admin' ) && is_admin() ) || ! empty( $GLOBALS['mee_lang_permalink_grezzo'] ) ) {
			return $url;
		}
		if ( function_exists( 'mee_lang_woo_attivo' ) && ! mee_lang_woo_attivo() ) {
			return $url;
		}
		$id = is_object( $post_id ) ? (int) $post_id->ID : (int) $post_id;
		if ( ! in_array( $id, mee_lang_woo_pagine_cassa_ids(), true ) || ! function_exists( 'mee_lang_lingua_corrente' ) ) {
			return $url;
		}
		$lingua = (string) mee_lang_lingua_corrente();
		if ( '' === $lingua || $lingua === mee_lang_woo_lingua_base() ) {
			return $url;
		}
		return mee_lang_woo_url_con_lingua( $url, $lingua );
	}
}

/**
 * [30/10/2026] Il selettore (e hreflang) su Negozio, Carrello, Cassa, Account: tutte le
 * lingue attive, perche' quelle pagine ora si servono in ogni lingua anche senza copia
 * (mee_lang_woo_cassa_risolvi). Le copie vere restano quelle che sono.
 */
if ( ! function_exists( 'mee_lang_woo_links_cassa' ) ) {
	function mee_lang_woo_links_cassa( $links, $post_id = 0 ) {
		if ( ( function_exists( 'is_admin' ) && is_admin() ) || ! is_array( $links ) ) {
			return $links;
		}
		if ( function_exists( 'mee_lang_woo_attivo' ) && ! mee_lang_woo_attivo() ) {
			return $links;
		}
		$base = (int) $post_id;
		if ( ! in_array( $base, mee_lang_woo_pagine_cassa_ids(), true ) || ! function_exists( 'mee_lang_lingue_attive' ) ) {
			return $links;
		}
		$sito = mee_lang_woo_lingua_base();
		/* [7/11/2026] Si parte dalla pagina della lingua del sito, non da quella che si guarda: da /it/carrello/ l'inglese dava /carrello/ (noweapon). */
		$gruppo                               = function_exists( 'mee_lang_gruppo' ) ? (array) mee_lang_gruppo( $base ) : array();
		$base                                 = isset( $gruppo[ $sito ] ) ? (int) $gruppo[ $sito ] : $base;
		$GLOBALS['mee_lang_permalink_grezzo'] = true;
		$grezzo                               = (string) get_permalink( $base );
		unset( $GLOBALS['mee_lang_permalink_grezzo'] );
		if ( '' === $grezzo ) {
			return $links;
		}
		$fuori = array();
		foreach ( (array) mee_lang_lingue_attive() as $lingua ) {
			$lingua = (string) $lingua;
			if ( $lingua !== $sito && isset( $links[ $lingua ] ) ) {
				$fuori[ $lingua ] = $links[ $lingua ];
				continue;
			}
			$fuori[ $lingua ] = esc_url( mee_lang_woo_url_con_lingua( $grezzo, $lingua ) );
		}
		return $fuori;
	}
}

/**
 * Su quelle pagine niente rimando verso l'indirizzo senza lingua.
 */
if ( ! function_exists( 'mee_lang_woo_cassa_senza_rimando' ) ) {
	function mee_lang_woo_cassa_senza_rimando() {
		if ( ( function_exists( 'is_admin' ) && is_admin() ) || ! function_exists( 'mee_lang_url_da_indirizzo' ) ) {
			return;
		}
		$da = mee_lang_url_da_indirizzo();
		if ( empty( $da[0] ) || ! in_array( (int) get_queried_object_id(), mee_lang_woo_pagine_cassa_ids(), true ) ) {
			return;
		}
		remove_action( 'template_redirect', 'mee_lang_url_redirect_canonico', 1 );
		add_filter( 'redirect_canonical', '__return_false' );
	}
}

/* -------------------------------------------------------------------------
 * Le stringhe di WooCommerce
 * ---------------------------------------------------------------------- */

/**
 * Le frasi di WooCommerce che vogliamo tradurre, accoppiate al msgid inglese.
 *
 * La chiave e' la frase come la legge il cliente (la stessa che sta nel
 * pannello), il valore e' il msgid vero di WooCommerce. Servono tutte e due
 * perche' il filtro `gettext` riceve SEMPRE il msgid inglese ("Add to cart"),
 * mentre nell'elenco del pannello si legge volentieri l'italiano.
 *
 * Elenco filtrabile: un'agenzia puo' aggiungere le frasi del suo negozio senza
 * aspettare una nuova versione del plugin.
 */
if ( ! function_exists( 'mee_lang_woo_frasi_negozio' ) ) {
	function mee_lang_woo_frasi_negozio() {
		$frasi = array(
			'Aggiungi al carrello'   => array( 'en' => 'Add to cart' ),
			'Carrello'               => array( 'en' => 'Cart' ),
			'Cassa'                  => array( 'en' => 'Checkout' ),
			'Totale'                 => array( 'en' => 'Total' ),
			'Subtotale'              => array( 'en' => 'Subtotal' ),
			'Procedi all\'ordine'    => array( 'en' => 'Proceed to checkout' ),
			'Il mio account'         => array( 'en' => 'My account' ),
			'Negozio'                => array( 'en' => 'Shop' ),
			'Prodotto'               => array( 'en' => 'Product' ),
			'Quantita\''             => array( 'en' => 'Quantity' ),
			'Esaurito'               => array( 'en' => 'Out of stock' ),
			'Disponibile'            => array( 'en' => 'In stock' ),
			'Aggiungi alla lista dei desideri' => array( 'en' => 'Add to wishlist' ),
			'Visualizza il carrello' => array( 'en' => 'View cart' ),
			'Pagamento'              => array( 'en' => 'Payment' ),
			'Ordine'                 => array( 'en' => 'Order' ),
		);

		/**
		 * Filtro: le frasi del negozio, con il loro msgid.
		 */
		return (array) apply_filters( 'mee_lang_woo_frasi_negozio', $frasi );
	}
}

/**
 * L'elenco piatto delle frasi da tradurre (nome italiano + msgid inglese).
 *
 * E' l'elenco che si legge nel pannello: "queste sono le frasi che mee-lang sa
 * tradurre nel negozio". Filtrabile per conto suo, cosi' chi vuole solo
 * allungare l'elenco non deve conoscere la struttura a coppie.
 */
if ( ! function_exists( 'mee_lang_woo_stringhe_da_tradurre' ) ) {
	function mee_lang_woo_stringhe_da_tradurre() {
		$elenco = array();
		foreach ( mee_lang_woo_frasi_negozio() as $nome => $varianti ) {
			$elenco[] = (string) $nome;
			foreach ( (array) $varianti as $testo ) {
				$testo = trim( (string) $testo );
				if ( '' !== $testo ) {
					$elenco[] = $testo;
				}
			}
		}

		$elenco = array_values( array_unique( array_filter( $elenco, 'strlen' ) ) );

		/**
		 * Filtro: l'elenco piatto delle frasi del negozio (nome italiano piu'
		 * msgid inglese), per chi vuole solo allungare l'elenco.
		 */
		return (array) apply_filters( 'mee_lang_woo_stringhe_da_tradurre', $elenco );
	}
}

/**
 * I modi in cui la stessa frase puo' essere scritta in memoria.
 *
 * Una frase si cerca in memoria con la lingua di partenza (`da`): il msgid
 * inglese si cerca come "en" e anche con la lingua del sito, perche' chi
 * traduce puo' averlo segnato con l'una o con l'altra; la frase italiana si
 * cerca con la lingua del sito. Cosi' la traduzione si ritrova comunque sia
 * stata salvata.
 *
 * Filtrabile per chi vuole aggiungere una variante sua.
 */
if ( ! function_exists( 'mee_lang_woo_varianti_frase' ) ) {
	function mee_lang_woo_varianti_frase( $frase ) {
		$frase = (string) $frase;
		$frasi = mee_lang_woo_frasi_negozio();
		if ( '' === $frase || ! isset( $frasi[ $frase ] ) ) {
			return array();
		}

		$sito = mee_lang_woo_lingua_base();
		$fuori = array();
		foreach ( (array) $frasi[ $frase ] as $codice => $testo ) {
			$codice = strtolower( trim( (string) $codice ) );
			$testo  = trim( (string) $testo );
			if ( '' === $testo ) {
				continue;
			}
			$fuori[] = array(
				'testo' => $testo,
				'da'    => ( '' !== $codice ) ? $codice : 'en',
			);
			if ( '' !== $sito && $sito !== $codice ) {
				$fuori[] = array(
					'testo' => $testo,
					'da'    => $sito,
				);
			}
		}

		if ( '' !== $sito ) {
			$fuori[] = array(
				'testo' => $frase,
				'da'    => $sito,
			);
		}

		$pulito = array();
		$visti  = array();
		foreach ( $fuori as $variante ) {
			$chiave = $variante['da'] . '|' . $variante['testo'];
			if ( '' === $variante['testo'] || isset( $visti[ $chiave ] ) ) {
				continue;
			}
			$visti[ $chiave ] = true;
			$pulito[]         = $variante;
		}

		return (array) apply_filters( 'mee_lang_woo_varianti_frase', $pulito, $frase );
	}
}

/**
 * La frase del nostro elenco a cui appartiene un testo (stringa vuota se il
 * testo non e' una delle frasi del negozio).
 *
 * La mappa si costruisce una volta sola per richiesta: il filtro `gettext`
 * viene chiamato migliaia di volte su una pagina di negozio, e ricostruire
 * l'elenco ogni volta si pagherebbe sul tempo di caricamento.
 */
if ( ! function_exists( 'mee_lang_woo_frase_di' ) ) {
	function mee_lang_woo_frase_di( $testo ) {
		static $mappa = null;

		if ( null === $mappa ) {
			$mappa = array();
			foreach ( mee_lang_woo_frasi_negozio() as $frase => $varianti ) {
				$frase = (string) $frase;
				if ( '' === $frase ) {
					continue;
				}
				$mappa[ $frase ] = $frase;
				/* Il nome della variabile NON deve chiamarsi come il parametro
				   della funzione: dentro il ciclo lo coprirebbe, e la ricerca
				   dopo il ciclo guarderebbe l'ultima frase dell'elenco invece
				   di quella chiesta. (Difetto trovato dalla prova: la prima
				   chiamata in assoluto rispondeva con l'ultima frase.) */
				foreach ( (array) $varianti as $variante ) {
					$variante = trim( (string) $variante );
					if ( '' !== $variante ) {
						$mappa[ $variante ] = $frase;
					}
				}
			}
		}

		$chiave = (string) $testo;
		return isset( $mappa[ $chiave ] ) ? (string) $mappa[ $chiave ] : '';
	}
}

/**
 * La traduzione di una frase nella memoria locale (stringa vuota se non c'e').
 *
 * SOLO memoria: questa funzione non chiama nessuna API e non lo fara' mai,
 * perche' sta dentro il filtro `gettext`. Il risultato (compreso "non c'e'")
 * resta in memoria per la richiesta: la stessa frase compare decine di volte
 * in una pagina di negozio e non deve costare una query ogni volta.
 */
if ( ! function_exists( 'mee_lang_woo_frase_in_memoria' ) ) {
	function mee_lang_woo_frase_in_memoria( $frase, $lingua ) {
		$frase  = (string) $frase;
		$lingua = strtolower( trim( (string) $lingua ) );
		if ( '' === $frase || '' === $lingua ) {
			return '';
		}
		if ( ! function_exists( 'mee_lang_memoria_cerca' ) ) {
			return '';
		}

		static $cache = array();
		$chiave = $lingua . '|' . $frase;
		if ( array_key_exists( $chiave, $cache ) ) {
			return (string) $cache[ $chiave ];
		}

		$trovata = '';
		foreach ( mee_lang_woo_varianti_frase( $frase ) as $variante ) {
			$riga = mee_lang_memoria_cerca( $variante['testo'], $variante['da'], $lingua );
			if ( is_array( $riga ) && isset( $riga['tradotto'] ) && '' !== trim( (string) $riga['tradotto'] ) ) {
				$trovata = (string) $riga['tradotto'];
				break;
			}
		}

		$cache[ $chiave ] = $trovata;
		return $trovata;
	}
}

/**
 * Il filtro `gettext`: la frase di WooCommerce nella lingua che si sta
 * guardando.
 *
 * Ordine dei controlli, dal piu' economico al piu' caro (questo filtro gira
 * migliaia di volte per pagina):
 * 1. il dominio deve essere `woocommerce`: tutto il resto passa intatto;
 * 2. il testo deve essere una delle nostre frasi (mappa in memoria);
 * 3. la lingua corrente non deve essere quella base;
 * 4. la memoria: se c'e' una traduzione NOSTRA vince lei (anche su quella dei
 *    file .po di WordPress: e' la scelta del cliente), se non c'e' si
 *    restituisce quello che era arrivato.
 *
 * Mai una chiamata di rete qui dentro: il front-end non deve aspettare.
 */
if ( ! function_exists( 'mee_lang_woo_traduci_stringa' ) ) {
	function mee_lang_woo_traduci_stringa( $tradotto, $originale, $dominio ) {
		if ( 'woocommerce' !== (string) $dominio ) {
			return $tradotto;
		}
		if ( ! is_string( $tradotto ) ) {
			return $tradotto;
		}
		$originale = is_string( $originale ) ? $originale : '';
		if ( '' === trim( $originale ) ) {
			return $tradotto;
		}

		$frase = mee_lang_woo_frase_di( $originale );
		if ( '' === $frase && '' !== $tradotto ) {
			/* Il testo puo' arrivare gia' tradotto dai file .po del sito:
			   si riconosce anche quella forma. */
			$frase = mee_lang_woo_frase_di( $tradotto );
		}
		if ( '' === $frase ) {
			return $tradotto;
		}

		$lingua = mee_lang_woo_lingua_negozio();
		if ( '' === $lingua || $lingua === mee_lang_woo_lingua_base() ) {
			return $tradotto;
		}

		$nostra = mee_lang_woo_frase_in_memoria( $frase, $lingua );
		if ( '' !== $nostra ) {
			return $nostra;
		}

		return $tradotto;
	}
}

/**
 * Il filtro `gettext_with_context`: la stessa cosa, con il contesto in mezzo.
 *
 * WordPress passa quattro argomenti (`$tradotto, $testo, $contesto, $dominio`):
 * il contesto non cambia la nostra risposta, ma la firma va rispettata o il
 * filtro riceverebbe il dominio al posto del contesto.
 */
if ( ! function_exists( 'mee_lang_woo_traduci_stringa_con_contesto' ) ) {
	function mee_lang_woo_traduci_stringa_con_contesto( $tradotto, $originale, $contesto, $dominio ) {
		return mee_lang_woo_traduci_stringa( $tradotto, $originale, $dominio );
	}
}

/**
 * Quante frasi del negozio mancano in una lingua.
 *
 * Torna `array( 'lingua', 'totali', 'tradotte', 'mancanti', 'elenco' )`. Una
 * frase e' tradotta se la memoria ha una riga per ALMENO una delle sue forme
 * (msgid inglese o nome italiano): e' la stessa strada che batte il filtro,
 * quindi il numero non mente.
 */
if ( ! function_exists( 'mee_lang_woo_stringhe_mancanti' ) ) {
	function mee_lang_woo_stringhe_mancanti( $lingua ) {
		$lingua = strtolower( trim( (string) $lingua ) );
		$totali    = 0;
		$tradotte  = 0;
		$mancanti  = array();

		foreach ( array_keys( mee_lang_woo_frasi_negozio() ) as $frase ) {
			$totali++;
			if ( '' !== mee_lang_woo_frase_in_memoria( (string) $frase, $lingua ) ) {
				$tradotte++;
				continue;
			}
			$mancanti[] = (string) $frase;
		}

		return array(
			'lingua'   => $lingua,
			'totali'   => $totali,
			'tradotte' => $tradotte,
			'mancanti' => count( $mancanti ),
			'elenco'   => $mancanti,
		);
	}
}

/**
 * [30/10/2026] Le frasi che la scheda Negozio fa tradurre: quelle dell'elenco del negozio e quelle
 * che il sito ha raccolto da solo sulle pagine tradotte (opzione mee_lang_stringhe_da_tradurre,
 * scritta da stringhe.php) per le lingue chieste. Torna array md5 => testo, al massimo 150.
 */
if ( ! function_exists( 'mee_lang_woo_frasi_da_mostrare' ) ) {
	function mee_lang_woo_frasi_da_mostrare( $lingue ) {
		$fuori = array();
		foreach ( array_keys( mee_lang_woo_frasi_negozio() ) as $frase ) {
			$fuori[ md5( (string) $frase ) ] = (string) $frase;
		}
		$viste = get_option( 'mee_lang_stringhe_da_tradurre', array() );
		foreach ( (array) $lingue as $lingua ) {
			foreach ( ( is_array( $viste ) && isset( $viste[ $lingua ] ) && is_array( $viste[ $lingua ] ) ) ? array_keys( $viste[ $lingua ] ) : array() as $testo ) {
				$testo = trim( (string) $testo );
				if ( '' !== $testo && count( $fuori ) < 150 ) {
					$fuori[ md5( $testo ) ] = $testo;
				}
			}
		}
		return $fuori;
	}
}

/* -------------------------------------------------------------------------
 * Le email d'ordine
 * ---------------------------------------------------------------------- */

/**
 * La lingua di un ordine, di un prodotto o di un post: stringa vuota se non
 * si sa (e allora non si tocca niente).
 *
 * Accetta un ID, un oggetto (ordine WooCommerce, prodotto) o un array. Con
 * HPOS i meta dell'ordine non stanno piu' nei post meta: per un ID si prova
 * prima `wc_get_order()` e poi i post meta, cosi' funziona sia col negozio
 * nuovo sia con quello vecchio.
 */
if ( ! function_exists( 'mee_lang_woo_lingua_di' ) ) {
	function mee_lang_woo_lingua_di( $oggetto ) {
		if ( is_array( $oggetto ) ) {
			foreach ( array( 'lingua', 'language', 'mee_lang', '_mee_lang_lingua' ) as $chiave ) {
				$lingua = mee_lang_woo_lingua_pulita( isset( $oggetto[ $chiave ] ) ? $oggetto[ $chiave ] : '' );
				if ( '' !== $lingua ) {
					return $lingua;
				}
			}
			return '';
		}

		if ( is_object( $oggetto ) ) {
			return mee_lang_woo_lingua_dell_oggetto( $oggetto );
		}

		$id = (int) $oggetto;
		if ( $id <= 0 ) {
			return '';
		}

		if ( function_exists( 'wc_get_order' ) ) {
			$ordine = wc_get_order( $id );
			if ( is_object( $ordine ) ) {
				$lingua = mee_lang_woo_lingua_dell_oggetto( $ordine );
				if ( '' !== $lingua ) {
					return $lingua;
				}
			}
		}

		return mee_lang_woo_lingua_dei_meta( $id );
	}
}

/**
 * La lingua scritta nei meta di un post o di un ordine (stringa vuota se no).
 */
if ( ! function_exists( 'mee_lang_woo_lingua_dei_meta' ) ) {
	function mee_lang_woo_lingua_dei_meta( $id ) {
		$id = (int) $id;
		if ( $id <= 0 || ! function_exists( 'get_post_meta' ) ) {
			return '';
		}
		foreach ( array( '_mee_lang_lingua', 'mee_lang' ) as $chiave ) {
			$lingua = mee_lang_woo_lingua_pulita( get_post_meta( $id, $chiave, true ) );
			if ( '' !== $lingua ) {
				return $lingua;
			}
		}
		return '';
	}
}

/**
 * La lingua di un oggetto (ordine o prodotto WooCommerce, o qualunque oggetto
 * che abbia `get_meta`).
 */
if ( ! function_exists( 'mee_lang_woo_lingua_dell_oggetto' ) ) {
	function mee_lang_woo_lingua_dell_oggetto( $oggetto ) {
		if ( ! is_object( $oggetto ) ) {
			return '';
		}

		if ( method_exists( $oggetto, 'get_meta' ) ) {
			foreach ( array( '_mee_lang_lingua', 'mee_lang' ) as $chiave ) {
				$lingua = mee_lang_woo_lingua_pulita( $oggetto->get_meta( $chiave ) );
				if ( '' !== $lingua ) {
					return $lingua;
				}
			}
		}

		if ( isset( $oggetto->lingua ) ) {
			$lingua = mee_lang_woo_lingua_pulita( $oggetto->lingua );
			if ( '' !== $lingua ) {
				return $lingua;
			}
		}

		if ( method_exists( $oggetto, 'get_id' ) ) {
			return mee_lang_woo_lingua_dei_meta( (int) $oggetto->get_id() );
		}

		return '';
	}
}

/**
 * Una lingua solo se e' una lingua vera: minuscola, senza spazi, e presente
 * nell'elenco di mee-lang (quando l'elenco c'e'). Un valore sporco non deve
 * diventare un locale.
 */
if ( ! function_exists( 'mee_lang_woo_lingua_pulita' ) ) {
	function mee_lang_woo_lingua_pulita( $lingua ) {
		if ( ! is_scalar( $lingua ) ) {
			return '';
		}
		$lingua = strtolower( trim( (string) $lingua ) );
		if ( '' === $lingua ) {
			return '';
		}
		if ( ! preg_match( '/^[a-z]{2,3}(-[a-z0-9]{2,8})?$/', $lingua ) ) {
			return '';
		}
		if ( function_exists( 'mee_lang_lingue_disponibili' ) ) {
			$disponibili = (array) mee_lang_lingue_disponibili();
			if ( ! empty( $disponibili ) && ! isset( $disponibili[ $lingua ] ) ) {
				return '';
			}
		}
		return $lingua;
	}
}

/**
 * La lingua dell'ordine che si sta lavorando adesso (stringa vuota se non c'e').
 *
 * Versione minima voluta: si guarda l'ordine scritto nell'indirizzo
 * (`order_id` o `order-received`, che WooCommerce mette sulla pagina di
 * ringraziamento). Niente sessioni e niente query in piu': se non c'e' un
 * ordine in lavorazione, il locale resta quello che era.
 */
if ( ! function_exists( 'mee_lang_woo_ordine_in_lavorazione' ) ) {
	function mee_lang_woo_ordine_in_lavorazione() {
		foreach ( array( 'order_id', 'order-received' ) as $nome ) {
			foreach ( array( $_GET, $_REQUEST ) as $fonte ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- sola lettura di un ID
				if ( ! isset( $fonte[ $nome ] ) || ! is_scalar( $fonte[ $nome ] ) ) {
					continue;
				}
				$id = (int) $fonte[ $nome ];
				if ( $id <= 0 ) {
					continue;
				}
				$lingua = mee_lang_woo_lingua_di( $id );
				if ( '' !== $lingua ) {
					return $lingua;
				}
			}
		}
		return '';
	}
}

/**
 * Il filtro `determine_locale`: se c'e' un ordine in lavorazione con una
 * lingua, l'email parte in quella lingua.
 *
 * Quando non si sa niente si restituisce il locale di partenza: questo filtro
 * NON deve mai indovinare, perche' sbagliare qui vuol dire mandare al cliente
 * un'email in una lingua che non parla.
 */
if ( ! function_exists( 'mee_lang_woo_locale_ordine' ) ) {
	function mee_lang_woo_locale_ordine( $locale, $oggetto = null ) {
		$lingua = mee_lang_woo_lingua_di( $oggetto );
		if ( '' === $lingua ) {
			$lingua = mee_lang_woo_ordine_in_lavorazione();
		}
		if ( '' === $lingua ) {
			return $locale;
		}
		if ( $lingua === mee_lang_woo_lingua_base() ) {
			return $locale;
		}

		$nostro = function_exists( 'mee_lang_locale_di' ) ? (string) mee_lang_locale_di( $lingua ) : '';
		if ( '' === $nostro ) {
			return $locale;
		}
		return $nostro;
	}
}

/* -------------------------------------------------------------------------
 * La vista del pannello (scheda "Negozio")
 * ---------------------------------------------------------------------- */

/**
 * Il nome di una lingua da mostrare nel pannello ("Deutsch", non "German").
 */
if ( ! function_exists( 'mee_lang_woo_nome_lingua' ) ) {
	function mee_lang_woo_nome_lingua( $codice ) {
		$codice = (string) $codice;
		if ( function_exists( 'mee_lang_nome_tradotto' ) ) {
			return (string) mee_lang_nome_tradotto( $codice );
		}
		return strtoupper( $codice );
	}
}

/**
 * Lo stato di un prodotto in una lingua: base, ok, da_aggiornare, bozza, manca.
 */
if ( ! function_exists( 'mee_lang_woo_stato_lingua' ) ) {
	function mee_lang_woo_stato_lingua( $prodotto_id, $lingua, $sito = '' ) {
		$prodotto_id = (int) $prodotto_id;
		$lingua      = strtolower( trim( (string) $lingua ) );
		if ( '' === $sito ) {
			$sito = mee_lang_woo_lingua_base();
		}
		if ( $prodotto_id <= 0 || '' === $lingua ) {
			return 'manca';
		}

		if ( $lingua === $sito ) {
			$sua = function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( $prodotto_id ) : '';
			if ( '' === $sua || $sua === $sito ) {
				return 'base';
			}
		}

		$gruppo = array();
		if ( function_exists( 'mee_lang_gruppo' ) ) {
			$gruppo = (array) mee_lang_gruppo( $prodotto_id );
		}
		if ( empty( $gruppo ) && function_exists( 'get_post_meta' ) ) {
			$gruppo = get_post_meta( $prodotto_id, 'mee_lang_gruppo', true );
		}
		if ( ! is_array( $gruppo ) ) {
			return 'manca';
		}

		$copia = isset( $gruppo[ $lingua ] ) ? (int) $gruppo[ $lingua ] : 0;
		if ( $copia <= 0 || $copia === $prodotto_id ) {
			return 'manca';
		}
		if ( function_exists( 'get_post' ) && ! get_post( $copia ) ) {
			return 'manca';
		}
		if ( function_exists( 'get_post_status' ) && 'publish' !== (string) get_post_status( $copia ) ) {
			return 'bozza';
		}
		if ( function_exists( 'mee_lang_da_aggiornare' ) && mee_lang_da_aggiornare( $copia ) ) {
			return 'da_aggiornare';
		}

		return 'ok';
	}
}

/**
 * L'etichetta leggibile di uno stato.
 */
if ( ! function_exists( 'mee_lang_woo_etichetta_stato' ) ) {
	function mee_lang_woo_etichetta_stato( $stato ) {
		switch ( (string) $stato ) {
			case 'base':
				return __( 'Original', 'mee-lang' );
			case 'ok':
				return __( 'Translated', 'mee-lang' );
			case 'da_aggiornare':
				return __( 'Needs update', 'mee-lang' );
			case 'bozza':
				return __( 'Draft', 'mee-lang' );
			default:
				return __( 'Missing', 'mee-lang' );
		}
	}
}

/**
 * L'elenco dei prodotti del negozio con lo stato di ogni lingua.
 *
 * Si leggono solo i prodotti della lingua base che hanno ancora qualcosa da
 * fare (la funzione del modulo A), al massimo duecento: e' una schermata di
 * pannello, non un'esportazione. Torna un array di righe:
 * `id`, `titolo`, `lingua`, `stati` (lingua => stato), `modifica` (indirizzo).
 */
if ( ! function_exists( 'mee_lang_woo_stato_prodotti' ) ) {
	function mee_lang_woo_stato_prodotti( $lingue = array() ) {
		$sito = mee_lang_woo_lingua_base();
		if ( empty( $lingue ) ) {
			$lingue = function_exists( 'mee_lang_lingue_attive' ) ? (array) mee_lang_lingue_attive() : array( $sito );
		}

		$prodotti = array();
		if ( function_exists( 'mee_lang_woo_prodotti_da_tradurre' ) ) {
			$prodotti = (array) mee_lang_woo_prodotti_da_tradurre( $sito );
		} elseif ( function_exists( 'get_posts' ) ) {
			$prodotti = (array) get_posts(
				array(
					'post_type'      => 'product',
					'post_status'    => 'publish',
					'posts_per_page' => 200,
					'no_found_rows'  => true,
				)
			);
		}

		$fuori = array();
		foreach ( $prodotti as $prodotto ) {
			$id = is_object( $prodotto ) && isset( $prodotto->ID ) ? (int) $prodotto->ID : (int) $prodotto;
			if ( $id <= 0 ) {
				continue;
			}

			$stati = array();
			foreach ( (array) $lingue as $codice ) {
				$codice = strtolower( trim( (string) $codice ) );
				if ( '' === $codice || isset( $stati[ $codice ] ) ) {
					continue;
				}
				$stati[ $codice ] = mee_lang_woo_stato_lingua( $id, $codice, $sito );
			}

			$titolo = is_object( $prodotto ) && isset( $prodotto->post_title ) ? (string) $prodotto->post_title : '';
			if ( '' === $titolo && function_exists( 'get_the_title' ) ) {
				$titolo = (string) get_the_title( $id );
			}

			$fuori[] = array(
				'id'       => $id,
				'titolo'   => $titolo,
				'lingua'   => function_exists( 'get_post_meta' ) ? (string) get_post_meta( $id, 'mee_lang', true ) : '',
				'stati'    => $stati,
				'modifica' => function_exists( 'get_edit_post_link' ) ? (string) get_edit_post_link( $id ) : '',
			);
		}

		return $fuori;
	}
}

/**
 * Accoda il lavoro del negozio con la coda che c'e' gia'.
 *
 * Si accoda per ogni lingua attiva diversa da quella base. Torna quante lingue
 * sono state messe in coda (0 se non c'era niente da fare o se la coda non
 * c'e'): chi chiama lo dice al titolare invece di far finta di niente.
 */
if ( ! function_exists( 'mee_lang_woo_negozio_coda' ) ) {
	function mee_lang_woo_negozio_coda() {
		if ( ! function_exists( 'mee_lang_coda_crea' ) || ! function_exists( 'mee_lang_lingue_attive' ) ) {
			return 0;
		}

		$sito   = mee_lang_woo_lingua_base();
		$messe  = 0;
		foreach ( (array) mee_lang_lingue_attive() as $codice ) {
			$codice = strtolower( trim( (string) $codice ) );
			if ( '' === $codice || $codice === $sito ) {
				continue;
			}
			$lavoro = mee_lang_coda_crea( 'product', $codice, 50 );
			if ( is_array( $lavoro ) && ! empty( $lavoro['id'] ) ) {
				$messe++;
			}
		}

		return $messe;
	}
}

/**
 * Torna alla scheda "Negozio" del pannello.
 *
 * Si usa la funzione del pannello quando c'e' (cosi' l'indirizzo e il
 * messaggio restano quelli di tutte le altre schede); se no si ripiega su
 * `wp_safe_redirect()`.
 */
if ( ! function_exists( 'mee_lang_woo_torna_al_negozio' ) ) {
	function mee_lang_woo_torna_al_negozio( $esito ) {
		$esito = (string) $esito;

		if ( function_exists( 'mee_lang_torna_al_pannello' ) ) {
			mee_lang_torna_al_pannello( 'negozio', $esito );
			return;
		}

		if ( function_exists( 'wp_safe_redirect' ) && function_exists( 'admin_url' ) ) {
			$argomenti = array(
				'page'           => 'mee-lang',
				'scheda'         => 'negozio',
				'mee_lang_esito' => $esito,
			);
			$indirizzo = function_exists( 'add_query_arg' ) ? add_query_arg( $argomenti, admin_url( 'admin.php' ) ) : admin_url( 'admin.php' );
			wp_safe_redirect( $indirizzo );
			return;
		}

		exit;
	}
}

/**
 * L'azione del pannello: interruttore del negozio e "Traduci il negozio".
 *
 * Arriva da `admin-post.php`, con il gettone e il permesso controllati QUI
 * dentro prima di toccare qualunque cosa. Il gettone e' lo stesso per tutte e
 * due le mosse (l'interruttore e l'accodamento), la mossa la dice il campo
 * `mee_lang_woo_fai`: cosi' il form dell'accodamento non spegne il negozio
 * perche' non porta la casella dell'interruttore.
 */
if ( ! function_exists( 'mee_lang_woo_salva_negozio' ) ) {
	function mee_lang_woo_salva_negozio() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to make this change.', 'mee-lang' ), 403 );
		}
		check_admin_referer( 'mee_lang_woo_negozio' );

		$fai = '';
		if ( isset( $_POST['mee_lang_woo_fai'] ) && is_scalar( $_POST['mee_lang_woo_fai'] ) ) {
			$fai = sanitize_key( wp_unslash( $_POST['mee_lang_woo_fai'] ) );
		}

		if ( 'interruttore' === $fai ) {
			update_option( 'mee_lang_woocommerce', empty( $_POST['mee_lang_woocommerce'] ) ? 0 : 1 );
			mee_lang_woo_torna_al_negozio( 'salvato' );
			return;
		}

		if ( 'frasi' === $fai ) {
			$sito   = mee_lang_woo_lingua_base();
			$attive = array_diff( array_map( 'strtolower', (array) mee_lang_lingue_attive() ), array( $sito ) );
			$lista  = mee_lang_woo_frasi_da_mostrare( $attive );
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- il gettone e' controllato sopra (check_admin_referer)
			$inviate = ( isset( $_POST['mee_lang_woo_frase'] ) && is_array( $_POST['mee_lang_woo_frase'] ) ) ? wp_unslash( $_POST['mee_lang_woo_frase'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- ogni valore passa da sanitize_text_field qui sotto
			foreach ( $inviate as $chiave => $per_lingua ) {
				/* Solo frasi che la scheda ha mostrato e solo lingue attive: il resto si ignora. */
				if ( ! is_array( $per_lingua ) || ! isset( $lista[ (string) $chiave ] ) ) {
					continue;
				}
				foreach ( $per_lingua as $lingua => $testo ) {
					$lingua = strtolower( (string) $lingua );
					$testo  = is_scalar( $testo ) ? trim( sanitize_text_field( (string) $testo ) ) : '';
					if ( '' !== $testo && in_array( $lingua, $attive, true ) ) {
						mee_lang_memoria_salva_a_mano( $lista[ (string) $chiave ], $sito, $lingua, $testo );
					}
				}
			}
			mee_lang_woo_torna_al_negozio( 'salvato' );
			return;
		}

		if ( 'traduci' === $fai ) {
			$messe = mee_lang_woo_negozio_coda();
			mee_lang_woo_torna_al_negozio( ( $messe > 0 ) ? 'accodato' : 'niente' );
			return;
		}

		mee_lang_woo_torna_al_negozio( 'non_valido' );
	}
}

/**
 * La vista della scheda "Negozio".
 *
 * La registra il lead in `pannello.php` (due righe): qui c'e' solo quello che
 * si disegna. Tutto passa da `esc_html`/`esc_attr`/`esc_url`, tutte le scritte
 * sono traducibili, e senza WooCommerce la scheda lo dice invece di morire.
 */
if ( ! function_exists( 'mee_lang_woo_vista_negozio' ) ) {
	function mee_lang_woo_vista_negozio() {
		$c_e_woo   = mee_lang_woo_negozio_c_e();
		$acceso    = (bool) get_option( 'mee_lang_woocommerce', 1 );
		$sito      = mee_lang_woo_lingua_base();
		$attive    = function_exists( 'mee_lang_lingue_attive' ) ? (array) mee_lang_lingue_attive() : array( $sito );
		$indirizzo = function_exists( 'admin_url' ) ? admin_url( 'admin-post.php' ) : '';

		$lingue = array();
		foreach ( $attive as $codice ) {
			$codice = strtolower( trim( (string) $codice ) );
			if ( '' !== $codice && $codice !== $sito && ! in_array( $codice, $lingue, true ) ) {
				$lingue[] = $codice;
			}
		}

		$righe    = ( $c_e_woo && $acceso ) ? mee_lang_woo_stato_prodotti( $attive ) : array();
		$totali   = 0;
		$mancanti = 0;
		if ( $c_e_woo && ! empty( $lingue ) ) {
			foreach ( $lingue as $codice ) {
				$conteggio = mee_lang_woo_stringhe_mancanti( $codice );
				$totali   += (int) $conteggio['totali'];
				$mancanti += (int) $conteggio['mancanti'];
			}
		}
		?>
		<h2 class="mee-lang-titolo"><?php esc_html_e( 'WooCommerce Store', 'mee-lang' ); ?><?php if ( function_exists( 'mee_lang_aiuto' ) ) { mee_lang_aiuto( 'negozio' ); } ?></h2>

		<?php if ( ! $c_e_woo ) : ?>
			<p class="mee-lang-nota">
				<?php esc_html_e( 'WooCommerce is not installed on this site: there is no store to translate.', 'mee-lang' ); ?>
			</p>
			<?php return; ?>
		<?php endif; ?>

		<p class="mee-lang-nota">
			<?php esc_html_e( 'The translated products are real store pages: price, availability, categories and tags follow the page language.', 'mee-lang' ); ?>
		</p>

		<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-form-negozio">
			<input type="hidden" name="action" value="mee_lang_woo_negozio" />
			<input type="hidden" name="mee_lang_woo_fai" value="interruttore" />
			<?php wp_nonce_field( 'mee_lang_woo_negozio' ); ?>
			<p>
				<label for="mee-lang-woo-negozio">
					<input type="checkbox" name="mee_lang_woocommerce" id="mee-lang-woo-negozio" value="1" <?php checked( $acceso ); ?> />
					<?php esc_html_e( 'Translate the WooCommerce store', 'mee-lang' ); ?>
				</label>
			</p>
			<p>
				<button type="submit" class="button button-primary mee-lang-bottone"><?php esc_html_e( 'Save', 'mee-lang' ); ?></button>
			</p>
		</form>

		<?php if ( ! $acceso ) : ?>
			<p class="mee-lang-nota">
				<?php esc_html_e( 'The store is off: the WooCommerce pages and strings stay as they are.', 'mee-lang' ); ?>
			</p>
			<?php return; ?>
		<?php endif; ?>

		<h3 class="mee-lang-sottotitolo"><?php esc_html_e( 'The store products', 'mee-lang' ); ?></h3>

		<?php if ( empty( $righe ) ) : ?>
			<p class="mee-lang-nota"><?php esc_html_e( 'There are no published products to translate yet.', 'mee-lang' ); ?></p>
		<?php else : ?>
			<table class="widefat striped mee-lang-tabella-negozio">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Product', 'mee-lang' ); ?></th>
						<?php foreach ( $attive as $codice ) : ?>
							<th scope="col">
								<?php echo esc_html( mee_lang_woo_nome_lingua( $codice ) ); ?>
								<?php echo ( $codice === $sito ) ? '(' . esc_html__( 'original', 'mee-lang' ) . ')' : ''; ?>
							</th>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $righe as $riga ) : ?>
						<tr>
							<td>
								<?php if ( '' !== (string) $riga['modifica'] ) : ?>
									<a href="<?php echo esc_url( $riga['modifica'] ); ?>"><?php echo esc_html( $riga['titolo'] ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $riga['titolo'] ); ?>
								<?php endif; ?>
							</td>
							<?php foreach ( $attive as $codice ) : ?>
								<td>
									<?php
									$stato = isset( $riga['stati'][ $codice ] ) ? (string) $riga['stati'][ $codice ] : 'manca';
									echo esc_html( mee_lang_woo_etichetta_stato( $stato ) );
									?>
								</td>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<?php if ( empty( $lingue ) ) : ?>
			<p class="mee-lang-nota">
				<?php esc_html_e( 'There is only one language: add one in Languages and the store can be translated.', 'mee-lang' ); ?>
			</p>
		<?php else : ?>
			<p class="mee-lang-nota mee-lang-negozio-stringhe">
				<?php
				printf(
					/* translators: 1: traduzioni di frasi che mancano, 2: frasi in tutto, 3: elenco delle lingue. */
					esc_html__( 'Missing %1$d WooCommerce phrase translations out of %2$d (%3$s).', 'mee-lang' ),
					(int) $mancanti,
					(int) $totali,
					esc_html( implode( ', ', $lingue ) )
				);
				?>
			</p>

			<h3 class="mee-lang-sottotitolo"><?php esc_html_e( 'Store phrases', 'mee-lang' ); ?></h3>
			<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-form-negozio-frasi">
				<input type="hidden" name="action" value="mee_lang_woo_negozio" />
				<input type="hidden" name="mee_lang_woo_fai" value="frasi" />
				<?php wp_nonce_field( 'mee_lang_woo_negozio' ); ?>
				<table class="widefat striped mee-lang-tabella-negozio">
					<thead>
						<tr>
							<th scope="col"><?php echo esc_html( mee_lang_woo_nome_lingua( $sito ) ); ?></th>
							<?php foreach ( $lingue as $codice ) : ?>
								<th scope="col"><?php echo esc_html( mee_lang_woo_nome_lingua( $codice ) ); ?></th>
							<?php endforeach; ?>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( mee_lang_woo_frasi_da_mostrare( $lingue ) as $chiave => $frase ) : ?>
							<tr>
								<td><?php echo esc_html( function_exists( 'mee_lang_woo_frase_nel_sito' ) ? mee_lang_woo_frase_nel_sito( $frase, $sito ) : $frase ); ?></td>
								<?php foreach ( $lingue as $codice ) : ?>
									<td>
										<input type="text" class="regular-text" name="mee_lang_woo_frase[<?php echo esc_attr( $chiave ); ?>][<?php echo esc_attr( $codice ); ?>]" value="<?php echo esc_attr( mee_lang_woo_frase_in_memoria( $frase, $codice ) ); ?>" />
									</td>
								<?php endforeach; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p>
					<button type="submit" class="button button-primary mee-lang-bottone"><?php esc_html_e( 'Save', 'mee-lang' ); ?></button>
				</p>
			</form>

			<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-form-negozio-traduci">
				<input type="hidden" name="action" value="mee_lang_woo_negozio" />
				<input type="hidden" name="mee_lang_woo_fai" value="traduci" />
				<?php wp_nonce_field( 'mee_lang_woo_negozio' ); ?>
				<p>
					<button type="submit" class="button mee-lang-bottone mee-lang-bottone-grande">
						<?php esc_html_e( 'Translate the store', 'mee-lang' ); ?>
					</button>
				</p>
				<p class="mee-lang-nota">
					<?php esc_html_e( 'Queues the products that do not have a copy in their language yet. You can stop it from the Translate tab.', 'mee-lang' ); ?>
				</p>
			</form>
		<?php endif; ?>
		<?php
	}
}

/* -------------------------------------------------------------------------
 * I pacchetti lingua (WordPress e WooCommerce)
 * ---------------------------------------------------------------------- */

/**
 * [30/10/2026] Quando una lingua e' attiva e WooCommerce c'e', scarica da
 * translate.wordpress.org il pacchetto lingua di WordPress e quello di WooCommerce.
 *
 * Perche': senza i file .mo il negozio parla inglese anche sulla pagina italiana
 * («Add to cart», «Showing the single result»). Il modo documentato e' quello di
 * WordPress stesso, che Polylang usa allo stesso modo:
 *  - wp-admin/includes/translation-install.php: wp_download_language_pack( $locale )
 *    scarica e installa il pacchetto del core con Language_Pack_Upgrader;
 *  - wp-includes/update.php: wp_get_translation_updates() elenca i pacchetti di
 *    plugin e temi disponibili per le lingue installate (dopo wp_update_plugins());
 *  - wp-admin/includes/class-language-pack-upgrader.php: Language_Pack_Upgrader::
 *    bulk_upgrade() li installa (la stessa strada di async_upgrade()).
 *
 * Gira solo nel pannello, per chi puo' gestire il sito, dopo la risposta (shutdown), e solo
 * quando le lingue sono cambiate. Senza rete non si rompe niente: scrive l'esito
 * nell'opzione `mee_lang_pacchetti` e riprova dopo 12 ore.
 */
if ( ! function_exists( 'mee_lang_woo_pacchetti_lingua' ) ) {
	function mee_lang_woo_pacchetti_lingua() {
		if ( ! function_exists( 'is_admin' ) || ! is_admin() || ! function_exists( 'current_user_can' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( function_exists( 'mee_lang_woo_attivo' ) && ! mee_lang_woo_attivo() ) {
			return;
		}
		if ( ! function_exists( 'mee_lang_lingue_attive' ) || ! function_exists( 'mee_lang_locale_di' ) ) {
			return;
		}

		$locali = array();
		foreach ( (array) mee_lang_lingue_attive() as $codice ) {
			$locale = (string) mee_lang_locale_di( $codice );
			if ( '' !== $locale && 'en_US' !== $locale ) {
				$locali[ $locale ] = $locale;
			}
		}
		$locali = array_values( $locali );
		if ( empty( $locali ) ) {
			return;
		}

		$firma = md5( implode( ',', $locali ) );
		$stato = get_option( 'mee_lang_pacchetti', array() );
		$stato = is_array( $stato ) ? $stato : array();
		if ( isset( $stato['firma'] ) && $firma === $stato['firma'] ) {
			if ( ! empty( $stato['ok'] ) || ( time() - (int) ( $stato['quando'] ?? 0 ) ) < 12 * 3600 ) {
				return;
			}
		}
		/* Si segna subito: due richieste del pannello insieme non scaricano due volte. */
		update_option( 'mee_lang_pacchetti', array( 'firma' => $firma, 'ok' => 0, 'quando' => time(), 'nota' => 'in corso' ), false );

		$nota = '';
		try {
			if ( defined( 'ABSPATH' ) && ( ! function_exists( 'wp_download_language_pack' ) || ! function_exists( 'wp_get_translation_updates' ) || ! class_exists( 'Language_Pack_Upgrader', false ) ) ) {
				foreach ( array( 'wp-admin/includes/file.php', 'wp-admin/includes/misc.php', 'wp-admin/includes/translation-install.php', 'wp-admin/includes/update.php', 'wp-admin/includes/class-wp-upgrader.php' ) as $file ) {
					if ( file_exists( ABSPATH . $file ) ) {
						require_once ABSPATH . $file;
					}
				}
			}
			if ( ! function_exists( 'wp_download_language_pack' ) || ! function_exists( 'wp_get_translation_updates' ) || ! class_exists( 'Language_Pack_Upgrader' ) ) {
				throw new RuntimeException( 'funzioni di WordPress non disponibili' );
			}

			$scaricati = 0;
			foreach ( $locali as $locale ) {
				if ( false !== wp_download_language_pack( $locale ) ) {
					$scaricati++;
				}
			}

			/* Ricontrollo fresco: i pacchetti dei plugin si offrono solo per le lingue gia' installate. */
			if ( function_exists( 'delete_site_transient' ) ) {
				delete_site_transient( 'update_plugins' );
			}
			if ( function_exists( 'wp_update_plugins' ) ) {
				wp_update_plugins();
			}
			$offerte = array();
			foreach ( (array) wp_get_translation_updates() as $offerta ) {
				if ( is_object( $offerta ) && 'plugin' === ( $offerta->type ?? '' ) && 'woocommerce' === ( $offerta->slug ?? '' ) && in_array( (string) ( $offerta->language ?? '' ), $locali, true ) ) {
					$offerte[] = $offerta;
				}
			}
			if ( ! empty( $offerte ) ) {
				$aggiornatore = new Language_Pack_Upgrader( new Automatic_Upgrader_Skin() );
				$aggiornatore->bulk_upgrade( $offerte );
			}
			if ( 0 === $scaricati && empty( $offerte ) ) {
				$nota = 'nessun pacchetto scaricato (rete o permessi sui file)';
			}
		} catch ( Throwable $e ) {
			$nota = $e->getMessage();
		}

		update_option( 'mee_lang_pacchetti', array( 'firma' => $firma, 'ok' => '' === $nota ? 1 : 0, 'quando' => time(), 'locali' => $locali, 'nota' => $nota ), false );
	}
}

/* -------------------------------------------------------------------------
 * Ganci
 * ---------------------------------------------------------------------- */

if ( ! defined( 'MEE_LANG_WOO_NEGOZIO' ) ) {
	define( 'MEE_LANG_WOO_NEGOZIO', true );

	/* Le stringhe del negozio: solo il dominio woocommerce, e dentro il filtro
	   non si chiama mai la rete (vedi mee_lang_woo_traduci_stringa). */
	add_filter( 'gettext', 'mee_lang_woo_traduci_stringa', 30, 3 );
	add_filter( 'gettext_with_context', 'mee_lang_woo_traduci_stringa_con_contesto', 30, 4 );

	/* Le cinque pagine di WooCommerce: solo sul front-end. */
	add_filter( 'option_woocommerce_shop_page_id', 'mee_lang_woo_pagina_option_lingua', 10, 1 );
	add_filter( 'option_woocommerce_cart_page_id', 'mee_lang_woo_pagina_option_lingua', 10, 1 );
	add_filter( 'option_woocommerce_checkout_page_id', 'mee_lang_woo_pagina_option_lingua', 10, 1 );
	add_filter( 'option_woocommerce_myaccount_page_id', 'mee_lang_woo_pagina_option_lingua', 10, 1 );
	add_filter( 'option_woocommerce_terms_page_id', 'mee_lang_woo_pagina_option_lingua', 10, 1 );

	/* Cassa e carrello senza copia: restano sull'indirizzo della lingua. Fonte
	   dell'idea: WPML/Polylang non rimandano all'originale, vedi il commit. */
	add_filter( 'request', 'mee_lang_woo_cassa_risolvi', 6 );
	add_action( 'template_redirect', 'mee_lang_woo_cassa_senza_rimando', 0 );
	add_action( 'shutdown', 'mee_lang_woo_pacchetti_lingua' );
	add_filter( 'page_link', 'mee_lang_woo_cassa_page_link', 20, 2 );
	add_filter( 'mee_lang_links_traduzioni', 'mee_lang_woo_links_cassa', 10, 2 );

	/* L'email dell'ordine nella lingua dell'ordine. */
	add_filter( 'determine_locale', 'mee_lang_woo_locale_ordine', 10, 1 );

	/* L'unica azione che scrive: interruttore e accodamento. */
	add_action( 'admin_post_mee_lang_woo_negozio', 'mee_lang_woo_salva_negozio' );
}

if ( ! function_exists( 'mee_lang_woo_frase_nel_sito' ) ) {
	/**
	 * La frase del negozio nella lingua del sito.
	 *
	 * [9/11/2026] Le frasi sono scritte in italiano nel codice, ma su un sito
	 * con la lingua base inglese la colonna "English" mostrava l'italiano:
	 * sembrava un guasto. Qui si sceglie la variante giusta.
	 *
	 * @param string $frase La frase come sta nel codice.
	 * @param string $lingua La lingua del sito.
	 * @return string
	 */
	function mee_lang_woo_frase_nel_sito( $frase, $lingua ) {
		$frase  = (string) $frase;
		$lingua = strtolower( (string) $lingua );
		if ( '' === $lingua || 'it' === $lingua ) {
			return $frase;
		}
		foreach ( mee_lang_woo_frasi_negozio() as $nome => $varianti ) {
			if ( (string) $nome !== $frase && ! in_array( $frase, array_map( 'strval', (array) $varianti ), true ) ) {
				continue;
			}
			if ( isset( $varianti[ $lingua ] ) && '' !== trim( (string) $varianti[ $lingua ] ) ) {
				return (string) $varianti[ $lingua ];
			}
			if ( isset( $varianti['en'] ) && '' !== trim( (string) $varianti['en'] ) ) {
				return (string) $varianti['en'];
			}
		}
		return $frase;
	}
}
