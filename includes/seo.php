<?php
/**
 * mee-lang - il motore SEO: titolo, descrizione e alt delle foto nelle due lingue.
 *
 * Il titolare l'ha chiesto cosi': «meta title, meta description e alt text
 * delle foto nelle due lingue, dentro il plugin nostro, non dentro Yoast».
 * Questo file e' il MOTORE (i dati e quello che esce nella pagina); la faccia
 * (la scheda del pannello) sta in pannello.php e chiama queste funzioni.
 *
 * Dove stanno i dati (niente tabelle nuove, niente blob unico):
 * - titolo e descrizione SEO di una pagina: post meta `mee_lang_seo` sul post
 *   della lingua a cui appartiene il testo, array
 *   lingua => array( 'titolo' => '...', 'descrizione' => '...' ). La copia
 *   tradotta ha il suo testo, l'originale ha il suo.
 * - alt text di una foto: post meta `mee_lang_alt` SULL'ALLEGATO (l'immagine),
 *   array lingua => testo. La stessa foto compare in dieci pagine: l'alt si
 *   scrive una volta sola, sulla foto. Per la lingua del sito si ripiega su
 *   `_wp_attachment_image_alt` (il campo nativo di WordPress): chi ha gia'
 *   scritto gli alt in italiano non li riscrive.
 *
 * Regole dure rispettate qui dentro:
 * - funzioni procedurali, prefisso mee_lang_, niente classi, commenti in
 *   italiano; niente SQL a mano, niente suppress_filters, niente chiamate di
 *   rete, niente the_content: solo get_post_meta/update_post_meta/get_posts.
 * - NON si cancella mai un dato che c'era: se il nostro alt e' vuoto resta
 *   quello di WordPress, se la nostra descrizione e' vuota resta quella di
 *   Yoast o di RankMath.
 * - MAI due meta description nella stessa pagina: se c'e' un plugin di SEO
 *   attivo non stampiamo niente noi, gli passiamo il nostro testo col suo
 *   filtro (stessa logica del canonico in hreflang-gancio.php: il nostro c'e'
 *   solo se serve, mai un doppione).
 * - Ogni valore che esce passa da esc_attr/esc_html/esc_url.
 *
 * I nomi dei meta sono presi da mee_lang_meta_seo() e
 * mee_lang_meta_alt_immagine(): cosi' esiste un posto solo da cambiare.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * La chiave del post meta con titolo e descrizione SEO.
 */
function mee_lang_meta_seo() {
	return 'mee_lang_seo';
}

/**
 * La chiave del post meta con gli alt delle foto, sull'allegato.
 */
function mee_lang_meta_alt_immagine() {
	return 'mee_lang_alt';
}

/**
 * La chiave del campo alt NATIVO di WordPress, quello che si scrive nella
 * scheda dell'immagine. E' il ripiego della lingua del sito.
 */
function mee_lang_meta_alt_nativo() {
	return '_wp_attachment_image_alt';
}

/* -------------------------------------------------------------------------
 * Una mano per il resto del file
 * ---------------------------------------------------------------------- */

/**
 * Ripulisce una lingua: minuscolo e senza spazi ai bordi.
 *
 * Le lingue mee-lang sono codici minuscoli ("de", "pt-br"): un " DE " scritto
 * a mano nel pannello deve valere come "de", ma "xx" resta "xx" e non passa i
 * controlli che vengono dopo.
 */
function mee_lang_seo_lingua_pulita( $lingua ) {
	return strtolower( trim( (string) $lingua ) );
}

/**
 * La lingua da usare quando chi chiama non la dice: quella della pagina che si
 * sta guardando.
 *
 * mee_lang_lingua_corrente() vive in lingua-corrente.php: la chiamata e'
 * protetta con function_exists() perche' il file si deve poter caricare (e
 * provare) anche da solo. Se non c'e' nessuno che risponde si usa la lingua
 * del sito, che non sbaglia mai.
 */
function mee_lang_seo_lingua_corrente() {
	if ( function_exists( 'mee_lang_lingua_corrente' ) ) {
		return mee_lang_seo_lingua_pulita( mee_lang_lingua_corrente() );
	}
	return mee_lang_seo_lingua_pulita( mee_lang_lingua_del_sito() );
}

/**
 * Una lingua e' vera (la coppia: lingua del sito + UNA di traduzione)?
 *
 * E' l'unica porta d'ingresso delle scritture: una lingua inventata ("xx")
 * non entra nel database nemmeno se qualcuno la manda a mano dal pannello.
 */
function mee_lang_seo_lingua_vera( $lingua ) {
	$lingua = mee_lang_seo_lingua_pulita( $lingua );
	if ( '' === $lingua ) {
		return false;
	}
	if ( function_exists( 'mee_lang_lingua_del_sito' ) ) {
		return $lingua === (string) mee_lang_lingua_del_sito()
			|| ( function_exists( 'mee_lang_lingua_traduzione' ) && $lingua === (string) mee_lang_lingua_traduzione() );
	}
	return false;
}

/**
 * Legge un meta che contiene un array lingua => valore.
 *
 * Nel database WordPress un array diventa una stringa serializzata: qui si
 * controlla che quello che torna sia davvero un array (un dato scritto male da
 * un altro plugin non deve far esplodere niente) e si ripuliscono le chiavi.
 */
function mee_lang_seo_mappa_lingue( $valore ) {
	if ( ! is_array( $valore ) ) {
		return array();
	}
	$mappa = array();
	foreach ( $valore as $lingua => $testo ) {
		$lingua = strtolower( trim( (string) $lingua ) );
		if ( '' === $lingua ) {
			continue;
		}
		$mappa[ $lingua ] = $testo;
	}
	return $mappa;
}

/**
 * Toglie gli a capo da un testo: titolo, descrizione e alt stanno su una riga
 * sola.
 *
 * Un a capo dentro un attributo HTML o dentro il content di un meta tag non
 * serve a niente e puo' rompere l'HTML. Si normalizza ogni sequenza di ritorni
 * a capo in un solo spazio, poi sanitize_text_field fa il resto.
 */
function mee_lang_seo_una_riga( $testo ) {
	$testo = (string) $testo;
	$testo = preg_replace( '/\R+/u', ' ', $testo );
	if ( ! is_string( $testo ) ) {
		// Il preg_replace e' fallito (testo non UTF-8): si ripiega sulla
		// versione senza l'opzione unicode, che non puo' fallire.
		$testo = preg_replace( '/\R+/', ' ', (string) $testo );
	}
	return trim( (string) $testo );
}

/**
 * C'e' un plugin di SEO attivo che stampa lui la meta description?
 *
 * Yoast si riconosce dalla costante WPSEO_VERSION, RankMath dalla classe
 * RankMath. Quando c'e', noi NON stampiamo il tag: gli passiamo il nostro
 * testo col suo filtro. Due `<meta name="description">` nella stessa pagina
 * sono un guasto, non un di piu'.
 */
function mee_lang_seo_plugin_attivo() {
	if ( defined( 'WPSEO_VERSION' ) ) {
		return 'yoast';
	}
	if ( class_exists( 'RankMath' ) ) {
		return 'rankmath';
	}
	return '';
}

/* -------------------------------------------------------------------------
 * Campi e lettura
 * ---------------------------------------------------------------------- */

/**
 * Le lingue per cui si puo' scrivere il SEO di questo post.
 *
 * Le lingue escono da mee_lang_lingue_del_gruppo() (relazioni.php), che legge
 * dal gruppo SOLO l'originale e la sua traduzione: qui non si filtra niente.
 *
 * Se nessuna lingua del gruppo e' gestita (una copia rimasta in una lingua di
 * traduzione poi sostituita) l'elenco e' VUOTO: per quelle copie non ci sono
 * campi modificabili, cosi' i testi di una pagina francese non finiscono mai
 * salvati come italiani. I dati restano sul sito, nessuno li cancella.
 */
function mee_lang_seo_lingue_del_post( $post_id ) {
	$post_id = (int) $post_id;
	$lingue  = array();

	/* La lingua PROPRIA del post decide per prima: una copia rimasta in una lingua non piu' attiva
	   non deve prendere la lingua dell'originale del suo gruppo (la copia francese in un gruppo
	   con l'italiano non diventa italiana). Un post senza lingua propria (meta vuoto) non e' toccato. */
	if ( $post_id > 0 && function_exists( 'mee_lang_lingua_del_post' ) ) {
		$propria = mee_lang_seo_lingua_pulita( mee_lang_lingua_del_post( $post_id ) );
		if ( '' !== $propria && ! mee_lang_seo_lingua_vera( $propria ) ) {
			return array();
		}
	}

	if ( $post_id > 0 && function_exists( 'mee_lang_lingue_del_gruppo' ) ) {
		$del_gruppo = mee_lang_lingue_del_gruppo( $post_id );
		if ( is_array( $del_gruppo ) ) {
			$lingue = $del_gruppo;
		}
	}

	$pulite = array();
	foreach ( $lingue as $lingua ) {
		$lingua = mee_lang_seo_lingua_pulita( $lingua );
		if ( '' === $lingua || in_array( $lingua, $pulite, true ) ) {
			continue;
		}
		if ( ! mee_lang_seo_lingua_vera( $lingua ) ) {
			continue;
		}
		$pulite[] = $lingua;
	}

	return $pulite;
}

/**
 * Titolo e descrizione SEO di un post in una lingua.
 *
 * Torna SEMPRE due stringhe, mai null: chi chiama (il pannello) scrive il
 * valore dentro un campo di modulo, e un null li' diventa "Array" o un avviso
 * di PHP. Se non c'e' niente salvato sono due stringhe vuote.
 */
function mee_lang_seo_leggi( $post_id, $lingua ) {
	$vuoto  = array(
		'titolo'      => '',
		'descrizione' => '',
	);
	$post_id = (int) $post_id;
	$lingua  = mee_lang_seo_lingua_pulita( $lingua );
	if ( $post_id <= 0 || '' === $lingua ) {
		return $vuoto;
	}

	$salvato = mee_lang_seo_mappa_lingue( get_post_meta( $post_id, mee_lang_meta_seo(), true ) );
	if ( ! isset( $salvato[ $lingua ] ) || ! is_array( $salvato[ $lingua ] ) ) {
		/* [8/11/2026] Il difetto vero, trovato sul sito del titolare: la pagina
		   "AUDIO" aveva gia' titolo e descrizione scritti in Yoast, e mee-lang
		   li mostrava vuoti perche' guardava solo i suoi campi. Su mille pagine
		   voleva dire riscrivere tutto. Qui si legge il testo che il sito ha
		   GIA' in quella lingua: per l'originale i campi Yoast del post, per le
		   copie i campi Yoast della copia (che sono post veri). */
		$trovato = mee_lang_seo_da_yoast( $post_id, $lingua );
		if ( '' !== $trovato['titolo'] || '' !== $trovato['descrizione'] ) {
			return $trovato;
		}
		return $vuoto;
	}

	$riga   = $salvato[ $lingua ];
	$titolo = isset( $riga['titolo'] ) ? (string) $riga['titolo'] : '';
	$descr  = isset( $riga['descrizione'] ) ? (string) $riga['descrizione'] : '';

	return array(
		'titolo'      => $titolo,
		'descrizione' => $descr,
	);
}

/**
 * Tutto il SEO salvato su un post: array lingua => array( titolo, descrizione ).
 *
 * Serve al pannello per mostrare e riscrivere i testi di un post senza fare una
 * lettura per lingua, e serve a mee_lang_seo_ultimo_salvataggio().
 */
function mee_lang_seo_mappa_del_post( $post_id ) {
	$post_id = (int) $post_id;
	if ( $post_id <= 0 ) {
		return array();
	}
	return mee_lang_seo_mappa_lingue( get_post_meta( $post_id, mee_lang_meta_seo(), true ) );
}

/**
 * Quando sono stati salvati i testi SEO di un post, o stringa vuota.
 *
 * E' la data che il pannello mostra in grigio accanto a "Salva i testi":
 * l'anziano deve poter vedere a colpo d'occhio quando ha scritto quella roba.
 */
function mee_lang_seo_ultimo_salvataggio( $post_id ) {
	$post_id = (int) $post_id;
	if ( $post_id <= 0 ) {
		return '';
	}
	$quando = get_post_meta( $post_id, 'mee_lang_seo_quando', true );
	return is_string( $quando ) ? $quando : '';
}

/**
 * Il titolo SEO di un post nella lingua chiesta (o in quella della pagina).
 *
 * NESSUN ripiego inventato: se quella lingua non ha un titolo nostro torna
 * stringa vuota e decide chi chiama (di solito WordPress, col suo titolo).
 * Non si torna mai il titolo del post: sarebbe una bugia, perche' il titolo
 * del post e' un'altra cosa e puo' essere in un'altra lingua.
 */
function mee_lang_seo_titolo( $post_id, $lingua = '' ) {
	$lingua = mee_lang_seo_lingua_pulita( $lingua );
	if ( '' === $lingua ) {
		$lingua = mee_lang_seo_lingua_corrente();
	}
	$riga = mee_lang_seo_leggi( $post_id, $lingua );
	return (string) $riga['titolo'];
}

/**
 * La descrizione SEO di un post nella lingua chiesta (o in quella della
 * pagina). Stesse regole del titolo: vuota e' vuota, mai inventata.
 */
function mee_lang_seo_descrizione( $post_id, $lingua = '' ) {
	$lingua = mee_lang_seo_lingua_pulita( $lingua );
	if ( '' === $lingua ) {
		$lingua = mee_lang_seo_lingua_corrente();
	}
	$riga = mee_lang_seo_leggi( $post_id, $lingua );
	return (string) $riga['descrizione'];
}

/* -------------------------------------------------------------------------
 * Scrittura
 * ---------------------------------------------------------------------- */

/**
 * Salva titolo e descrizione SEO di un post in UNA lingua.
 *
 * Torna true se ha scritto, false se non c'era niente da scrivere o la lingua
 * non e' una lingua vera. Le altre lingue NON si toccano: si rilegge l'array
 * salvato e si riscrive solo la propria chiave dentro. E' la prova 2 del
 * compito, ed e' la ragione per cui questa funzione non fa un semplice
 * update_post_meta con un array nuovo di zecca.
 *
 * Il titolo passa da sanitize_text_field, la descrizione da
 * sanitize_textarea_field; gli a capo spariscono da tutti e due (una
 * descrizione sta su una riga sola dentro il content di un meta tag).
 */
function mee_lang_seo_salva( $post_id, $lingua, $titolo, $descrizione ) {
	$post_id = (int) $post_id;
	$lingua  = mee_lang_seo_lingua_pulita( $lingua );
	if ( $post_id <= 0 || '' === $lingua ) {
		return false;
	}
	if ( ! mee_lang_seo_lingua_vera( $lingua ) ) {
		return false;
	}

	$titolo = sanitize_text_field( mee_lang_seo_una_riga( $titolo ) );
	$descr  = sanitize_textarea_field( mee_lang_seo_una_riga( $descrizione ) );
	$descr  = mee_lang_seo_una_riga( $descr );

	/* L'array che c'e' gia': le altre lingue restano come sono. */
	$salvato            = mee_lang_seo_mappa_lingue( get_post_meta( $post_id, mee_lang_meta_seo(), true ) );
	$salvato[ $lingua ] = array(
		'titolo'      => $titolo,
		'descrizione' => $descr,
	);

	$scritto = (bool) update_post_meta( $post_id, mee_lang_meta_seo(), $salvato );

	if ( $scritto ) {
		/* La data del salvataggio: la mostra il pannello, e un conto gia'
		   fatto nella stessa richiesta non vale piu'. */
		update_post_meta( $post_id, 'mee_lang_seo_quando', current_time( 'mysql' ) );
		mee_lang_seo_dimentica_conteggi();
	}

	return $scritto;
}

/**
 * L'alt text di una foto in una lingua (o in quella della pagina).
 *
 * Ordine: il nostro `mee_lang_alt` per quella lingua; se non c'e' e la lingua
 * e' quella del sito, il campo nativo di WordPress
 * `_wp_attachment_image_alt`. Per le altre lingue, se non c'e' il nostro, torna
 * stringa vuota: NON si mostra l'italiano sotto un'altra lingua (sarebbe un
 * alt sbagliato, e Google lo legge).
 */
function mee_lang_alt_immagine( $attachment_id, $lingua = '' ) {
	$attachment_id = (int) $attachment_id;
	$lingua        = mee_lang_seo_lingua_pulita( $lingua );
	if ( '' === $lingua ) {
		$lingua = mee_lang_seo_lingua_corrente();
	}
	if ( $attachment_id <= 0 || '' === $lingua ) {
		return '';
	}

	$salvati = mee_lang_seo_mappa_lingue( get_post_meta( $attachment_id, mee_lang_meta_alt_immagine(), true ) );

	/* Se per questa lingua una riga c'e', quella e' la risposta, anche quando e'
	   vuota: il cliente ha svuotato il campo apposta, e rimpiazzare la sua
	   scelta con l'italiano non e' un ripiego, e' un errore (sotto un'altra
	   lingua comparirebbe un alt che non c'entra). Il ripiego sul campo nativo
	   si usa SOLO quando per quella lingua non c'e' nessuna riga. */
	if ( isset( $salvati[ $lingua ] ) && ! is_array( $salvati[ $lingua ] ) ) {
		return trim( (string) $salvati[ $lingua ] );
	}

	/* Ripiego: il campo alt nativo di WordPress, solo per la lingua del sito. */
	if ( $lingua === mee_lang_seo_lingua_pulita( mee_lang_lingua_del_sito() ) ) {
		$nativo = get_post_meta( $attachment_id, mee_lang_meta_alt_nativo(), true );
		if ( is_string( $nativo ) ) {
			return trim( $nativo );
		}
	}

	return '';
}

/**
 * Salva l'alt text di una foto per UNA lingua.
 *
 * Stesse regole del titolo SEO: sanitize_text_field, una riga sola, lingua
 * vera obbligatoria, e le altre lingue restano intatte (anche qui si rilegge
 * l'array e si riscrive solo la propria chiave).
 */
function mee_lang_alt_salva( $attachment_id, $lingua, $testo ) {
	$attachment_id = (int) $attachment_id;
	$lingua        = mee_lang_seo_lingua_pulita( $lingua );
	if ( $attachment_id <= 0 || '' === $lingua ) {
		return false;
	}
	if ( ! mee_lang_seo_lingua_vera( $lingua ) ) {
		return false;
	}

	$testo = sanitize_text_field( mee_lang_seo_una_riga( $testo ) );

	$salvati            = mee_lang_seo_mappa_lingue( get_post_meta( $attachment_id, mee_lang_meta_alt_immagine(), true ) );
	$salvati[ $lingua ] = $testo;

	return (bool) update_post_meta( $attachment_id, mee_lang_meta_alt_immagine(), $salvati );
}

add_action( 'rest_api_init', 'mee_lang_alt_rotta_registra' );

function mee_lang_alt_rotta_registra() {
	register_rest_route(
		'mee-lang/v1',
		'/alt/(?P<id>\d+)',
		array(
			'methods'             => 'POST',
			'callback'            => 'mee_lang_alt_rotta_scrivi',
			'permission_callback' => 'mee_lang_alt_rotta_permesso',
			'args'                => array(
				'lingua' => array( 'type' => 'string', 'required' => true ),
				'alt'    => array( 'type' => 'string', 'required' => true ),
			),
		)
	);
}

function mee_lang_alt_rotta_permesso( $richiesta ) {
	$id = (int) $richiesta['id'];
	return 'attachment' === get_post_type( $id ) && current_user_can( 'edit_post', $id );
}

function mee_lang_alt_rotta_scrivi( $richiesta ) {
	$id     = (int) $richiesta['id'];
	$lingua = mee_lang_seo_lingua_pulita( $richiesta['lingua'] );
	if ( ! mee_lang_seo_lingua_vera( $lingua ) ) {
		return new WP_Error( 'mee_lang_alt_lingua', 'Unknown language.', array( 'status' => 400 ) );
	}
	mee_lang_alt_salva( $id, $lingua, $richiesta['alt'] );
	return rest_ensure_response( array( 'id' => $id, 'lingua' => $lingua, 'alt' => mee_lang_alt_immagine( $id, $lingua ) ) );
}

add_action( 'rest_api_init', 'mee_lang_seo_rotta_registra' );

function mee_lang_seo_rotta_registra() {
	register_rest_route(
		'mee-lang/v1',
		'/seo/(?P<id>\d+)',
		array(
			'methods'             => 'POST',
			'callback'            => 'mee_lang_seo_rotta_scrivi',
			'permission_callback' => 'mee_lang_seo_rotta_permesso',
			'args'                => array(
				'lingua'      => array( 'type' => 'string', 'required' => true ),
				'titolo'      => array( 'type' => 'string' ),
				'descrizione' => array( 'type' => 'string' ),
			),
		)
	);
}

function mee_lang_seo_rotta_permesso( $richiesta ) {
	$id = (int) $richiesta['id'];
	return false !== get_post_type( $id ) && 'attachment' !== get_post_type( $id ) && current_user_can( 'edit_post', $id );
}

function mee_lang_seo_rotta_scrivi( $richiesta ) {
	$id     = (int) $richiesta['id'];
	$lingua = mee_lang_seo_lingua_pulita( $richiesta['lingua'] );
	if ( ! mee_lang_seo_lingua_vera( $lingua ) ) {
		return new WP_Error( 'mee_lang_seo_lingua', 'Unknown language.', array( 'status' => 400 ) );
	}
	$attuale     = mee_lang_seo_leggi( $id, $lingua );
	$titolo      = isset( $richiesta['titolo'] ) ? $richiesta['titolo'] : $attuale['titolo'];
	$descrizione = isset( $richiesta['descrizione'] ) ? $richiesta['descrizione'] : $attuale['descrizione'];
	mee_lang_seo_salva( $id, $lingua, $titolo, $descrizione );
	return rest_ensure_response( array_merge( array( 'id' => $id, 'lingua' => $lingua ), mee_lang_seo_leggi( $id, $lingua ) ) );
}

/* -------------------------------------------------------------------------
 * Quello che esce nella pagina (il motore vero)
 * ---------------------------------------------------------------------- */

/**
 * L'ID del post della pagina che si sta guardando, o 0.
 *
 * mee_lang_post_corrente_id() vive in lingua-corrente.php: la chiamata e'
 * protetta perche' questo file si deve poter caricare (e provare) anche da
 * solo, e un file che chiama una funzione che non c'e' fa morire il sito con
 * una schermata bianca, non con un errore leggibile.
 */
function mee_lang_seo_post_corrente_id() {
	if ( function_exists( 'mee_lang_post_corrente_id' ) ) {
		return (int) mee_lang_post_corrente_id();
	}
	return 0;
}

/**
 * Il titolo del documento (<title>) nella lingua della pagina.
 *
 * Agganciata a pre_get_document_title (WordPress 4.4+) e a wp_title (i temi
 * vecchi): se stiamo guardando una pagina singola e per la lingua corrente c'e'
 * il nostro titolo SEO, vince il nostro; se no si torna $titolo come sta.
 *
 * In amministrazione non si tocca niente: la lingua dell'interfaccia del
 * pannello non e' la lingua della pagina che si sta modificando, e cambiare il
 * <title> mentre si scrive non serve a nessuno.
 */
function mee_lang_seo_titolo_documento( $titolo ) {
	if ( function_exists( 'is_admin' ) && is_admin() ) {
		return $titolo;
	}
	if ( ! function_exists( 'is_singular' ) || ! is_singular() ) {
		return $titolo;
	}

	$post_id = mee_lang_seo_post_corrente_id();
	if ( $post_id <= 0 ) {
		return $titolo;
	}

	$nostro = mee_lang_seo_titolo( $post_id );
	if ( '' === $nostro ) {
		return $titolo;
	}

	return $nostro;
}

/**
 * La descrizione da usare quando il plugin di SEO chiede la sua.
 *
 * Torna la nostra per la lingua corrente, o stringa vuota: cosi' chi chiama
 * (Yoast, RankMath) tiene la sua quando noi non abbiamo niente. Vuoto non vuol
 * dire "cancella": vuol dire "non ho niente da dire io".
 */
function mee_lang_seo_descrizione_per_plugin() {
	if ( ! function_exists( 'is_singular' ) || ! is_singular() ) {
		return '';
	}
	$post_id = mee_lang_seo_post_corrente_id();
	if ( $post_id <= 0 ) {
		return '';
	}
	return mee_lang_seo_descrizione( $post_id );
}

/**
 * Filtro del titolo di Yoast: il nostro vince solo se c'e'.
 */
function mee_lang_seo_filtro_yoast_titolo( $titolo ) {
	if ( function_exists( 'is_singular' ) && is_singular() ) {
		$post_id = mee_lang_seo_post_corrente_id();
		if ( $post_id > 0 ) {
			$nostro = mee_lang_seo_titolo( $post_id );
			if ( '' !== $nostro ) {
				return $nostro;
			}
		}
	}
	return $titolo;
}

/**
 * [30/10/2026] og:locale di Yoast nella lingua della pagina (de_DE sulla copia tedesca).
 * Yoast legge get_locale() una volta e sulle pagine tradotte restava il locale del sito.
 */
function mee_lang_seo_filtro_yoast_locale( $locale ) {
	if ( function_exists( 'is_admin' ) && is_admin() ) {
		return $locale;
	}
	$lingua = function_exists( 'mee_lang_lingua_corrente' ) ? (string) mee_lang_lingua_corrente() : '';
	if ( '' === $lingua || ! function_exists( 'mee_lang_lingua_del_sito' ) || $lingua === (string) mee_lang_lingua_del_sito() || ! function_exists( 'mee_lang_locale_di' ) ) {
		return $locale;
	}
	return mee_lang_locale_di( $lingua );
}

/**
 * Filtro della descrizione di Yoast: il nostro vince solo se c'e'.
 */
function mee_lang_seo_filtro_yoast_descrizione( $descrizione ) {
	$nostra = mee_lang_seo_descrizione_per_plugin();
	if ( '' !== $nostra ) {
		return $nostra;
	}
	return $descrizione;
}

/**
 * Filtro del titolo di RankMath: stessa regola di Yoast.
 */
function mee_lang_seo_filtro_rankmath_titolo( $titolo ) {
	return mee_lang_seo_filtro_yoast_titolo( $titolo );
}

/**
 * Filtro della descrizione di RankMath: stessa regola di Yoast.
 */
function mee_lang_seo_filtro_rankmath_descrizione( $descrizione ) {
	return mee_lang_seo_filtro_yoast_descrizione( $descrizione );
}

/**
 * Stampa la meta description, se tocca a noi.
 *
 * Priorita' 1 su wp_head: prima dei plugin di SEO, come l'hreflang.
 *
 * Quando c'e' Yoast o RankMath NON si stampa niente: la loro description esce
 * dal loro filtro, che prende il nostro testo da mee_lang_seo_descrizione().
 * Due `<meta name="description">` nella stessa pagina sono un guasto.
 */
function mee_lang_seo_meta_description() {
	if ( '' !== mee_lang_seo_plugin_attivo() ) {
		return;
	}
	$nostra = mee_lang_seo_descrizione_per_plugin();
	if ( '' === $nostra ) {
		return;
	}
	echo '<meta name="description" content="' . esc_attr( $nostra ) . '" />' . "\n";
}

/**
 * Stampa i tag Open Graph per le anteprime social (WhatsApp, Facebook, X).
 * 
 * Priorità 2 su wp_head, subito dopo mee_lang_seo_meta_description().
 * Non stampa se c'è un plugin SEO attivo o se non siamo su un post singolo/pagina.
 */
function mee_lang_seo_og() {
	if ( '' !== mee_lang_seo_plugin_attivo() ) {
		return;
	}
	if ( function_exists( 'is_admin' ) && is_admin() ) {
		return;
	}
	$post_id = mee_lang_seo_post_corrente_id();
	if ( $post_id <= 0 ) {
		return;
	}

	$lingua = mee_lang_seo_lingua_corrente();
	$locale = 'it_IT';
	if ( function_exists( 'mee_lang_locale_di' ) ) {
		$l = mee_lang_locale_di( $lingua );
		if ( ! empty( $l ) ) {
			$locale = $l;
		}
	}

	$titolo = mee_lang_seo_titolo( $post_id, $lingua );
	$descrizione = mee_lang_seo_descrizione( $post_id, $lingua );

	echo '<meta property="og:type" content="website" />' . "\n";

	if ( function_exists( 'get_permalink' ) ) {
		$url = get_permalink( $post_id );
		if ( ! empty( $url ) ) {
			echo '<meta property="og:url" content="' . esc_url( $url ) . '" />' . "\n";
		}
	}

	echo '<meta property="og:locale" content="' . esc_attr( $locale ) . '" />' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $titolo ) . '" />' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $descrizione ) . '" />' . "\n";

	if ( function_exists( 'get_the_post_thumbnail_url' ) ) {
		$img_url = get_the_post_thumbnail_url( $post_id, 'full' );
		if ( ! empty( $img_url ) ) {
			echo '<meta property="og:image" content="' . esc_url( $img_url ) . '" />' . "\n";
		}
	}
}

/**
 * Estrae il testo di ogni <h1> trovato in una stringa HTML, anche dentro
 * shortcode codificati (base64/urlencode, tipici di tagDiv). Accorcia a ~80
 * caratteri e rimuove i tag.
 */
function mee_lang_seo_h1_testi( $testo ) {
	$testo = (string) $testo;
	if ( '' === $testo ) {
		return array();
	}

	$candidati = array( $testo );

	/* Primo giro: estrae chunk base64 dal testo originale. */
	$da_scansionare = array( $testo );
	$scansionati    = array();
	while ( ! empty( $da_scansionare ) ) {
		$blocco = array_pop( $da_scansionare );
		if ( ! is_string( $blocco ) || isset( $scansionati[ $blocco ] ) ) {
			continue;
		}
		$scansionati[ $blocco ] = true;
		if ( preg_match_all( '/[A-Za-z0-9+\/]{20,}={0,2}/', $blocco, $m ) ) {
			foreach ( $m[0] as $chunk ) {
				$dec = base64_decode( $chunk, true );
				if ( false !== $dec && '' !== $dec && ! isset( $scansionati[ $dec ] ) ) {
					$candidati[]      = $dec;
					$da_scansionare[] = $dec;
				}
			}
		}
		$dec_url = urldecode( $blocco );
		if ( $dec_url !== $blocco && ! isset( $scansionati[ $dec_url ] ) ) {
			$candidati[]      = $dec_url;
			$da_scansionare[] = $dec_url;
		}
	}

	/* Shortcode tagDiv: attributi codificati base64. */
	if ( preg_match_all( '/[A-Za-z0-9+\/]{20,}={0,2}/', $testo, $m ) ) {
		foreach ( $m[0] as $chunk ) {
			$dec = base64_decode( $chunk, true );
			if ( false !== $dec && '' !== $dec ) {
				$candidati[] = $dec;
			}
		}
	}

	/* Attributi codificati urlencode. */
	$dec_url = urldecode( $testo );
	if ( $dec_url !== $testo ) {
		$candidati[] = $dec_url;
		$dec_b64_url = base64_decode( $dec_url, true );
		if ( false !== $dec_b64_url && '' !== $dec_b64_url ) {
			$candidati[] = $dec_b64_url;
		}
	}

	/* Combinazione inversa: base64 poi urlencode. */
	foreach ( $candidati as $c ) {
		if ( is_string( $c ) ) {
			$dec = urldecode( $c );
			if ( $dec !== $c ) {
				$candidati[] = $dec;
			}
		}
	}

	$trovati = array();
	foreach ( $candidati as $t ) {
		if ( ! is_string( $t ) || '' === $t ) {
			continue;
		}
		if ( ! preg_match_all( '/<h1\\b[^>]*>(.*?)<\\/h1>/uis', $t, $mm ) ) {
			continue;
		}
		foreach ( $mm[1] as $inner ) {
			$txt = trim( wp_strip_all_tags( (string) $inner ) );
			$txt = html_entity_decode( $txt, ENT_QUOTES, 'UTF-8' );
			$txt = trim( preg_replace( '/\\s+/u', ' ', $txt ) );
			if ( '' === $txt ) {
				continue;
			}
			if ( function_exists( 'mb_strlen' ) && mb_strlen( $txt, 'UTF-8' ) > 80 ) {
				$txt = mb_substr( $txt, 0, 80, 'UTF-8' ) . '…';
			} elseif ( strlen( $txt ) > 80 ) {
				$txt = substr( $txt, 0, 80 ) . '…';
			}
			$trovati[] = $txt;
		}
	}

	return array_values( array_unique( $trovati ) );
}

/**
 * Conta quanti tag <h1> ci sono in una stringa HTML.
 */
function mee_lang_seo_conta_h1( $testo ) {
	return count( mee_lang_seo_h1_testi( $testo ) );
}

/**
 * Ritorna i contenuti con un probabile doppio H1: il titolo fa gia' da H1
 * (default di WordPress e di quasi tutti i temi), quindi un <h1> in piu' nel
 * contenuto vuol dire due H1 sulla stessa pagina. Controlla tutti i tipi
 * pubblici (pages, posts, prodotti e gli altri), non uno solo.
 */
function mee_lang_seo_h1_problemi( $tipo = '', $numero = 100 ) {
	$numero = (int) $numero;
	if ( $numero <= 0 ) {
		$numero = 100;
	}

	$tipi = array();
	$tipo_scelto = sanitize_key( (string) $tipo );
	if ( '' !== $tipo_scelto && 'tutti' !== $tipo_scelto ) {
		$tipi[] = $tipo_scelto;
	} else {
		if ( function_exists( 'get_post_types' ) ) {
			foreach ( (array) get_post_types( array( 'public' => true ), 'names' ) as $pt ) {
				$pt = sanitize_key( (string) $pt );
				if ( '' === $pt || 'attachment' === $pt ) {
					continue;
				}
				$tipi[] = $pt;
			}
		} else {
			$tipi[] = 'page';
		}
	}

	$problemi = array();
	foreach ( $tipi as $un_tipo ) {
		$post = get_posts(
			array(
				'post_type'      => $un_tipo,
				'post_status'    => 'publish',
				'posts_per_page' => $numero,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);

		foreach ( (array) $post as $p ) {
			if ( ! is_object( $p ) || ! isset( $p->ID ) ) {
				continue;
			}
			$post_id = (int) $p->ID;
			if ( $post_id <= 0 ) {
				continue;
			}

			$contenuto = get_post_field( 'post_content', $post_id );
			$testi_h1  = mee_lang_seo_h1_testi( $contenuto );
			$quanti    = count( $testi_h1 );

			/* [13/11/2026] Il titolo e' gia' l'H1 (lo stampa il tema). Un solo
			   <h1> dentro il contenuto fa quindi il DOPPIO H1. */
			if ( $quanti >= 1 ) {
				$problemi[] = array(
					'id'      => $post_id,
					'titolo'  => isset( $p->post_title ) ? (string) $p->post_title : '',
					'quanti'  => $quanti,
					'h1_testi' => $testi_h1,
					'lingua'  => function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( $post_id ) : '',
					'tipo'    => $un_tipo,
				);
			}
		}
	}

	return $problemi;
}

/**
 * Salva o cancella il meta noindex di un post.
 */
function mee_lang_seo_noindex_meta( $post_id, $valore ) {
	$post_id = (int) $post_id;
	if ( $post_id <= 0 ) {
		return true;
	}
	if ( $valore ) {
		update_post_meta( $post_id, 'mee_lang_noindex', '1' );
	} else {
		delete_post_meta( $post_id, 'mee_lang_noindex' );
	}
	return true;
}

/**
 * Stampa il meta robots noindex se il post corrente ce l'ha attivo.
 */
function mee_lang_seo_noindex() {
	if ( function_exists( 'is_admin' ) && is_admin() ) {
		return;
	}
	$post_id = mee_lang_seo_post_corrente_id();
	if ( $post_id <= 0 ) {
		return;
	}
	$noindex = get_post_meta( $post_id, 'mee_lang_noindex', true );
	if ( '1' === (string) $noindex ) {
		echo '<meta name="robots" content="noindex" />' . "\n";
	}
}

/**
 * [12/11/2026] Il tag di verifica di Google Search Console: il cliente incolla
 * solo il codice nelle Impostazioni e questo lo stampa su ogni pagina.
 */
function mee_lang_seo_google_verifica() {
	$codice = (string) get_option( 'mee_lang_google_verifica', '' );
	if ( '' === $codice ) {
		return;
	}
	echo '<meta name="google-site-verification" content="' . esc_attr( $codice ) . '" />' . "\n";
}

/**
 * [12/11/2026] La spunta Noindex della tabella: cambia il meta al volo via
 * AJAX, senza ricaricare la pagina. Solo amministratori, con il gettone.
 */
if ( ! function_exists( 'mee_lang_noindex_ajax' ) ) {
	function mee_lang_noindex_ajax() {
		if ( function_exists( 'check_ajax_referer' ) ) {
			check_ajax_referer( 'mee_lang_noindex', 'nonce' );
		}
		if ( function_exists( 'current_user_can' ) && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error();
		}
		$id  = isset( $_POST['post'] ) ? (int) $_POST['post'] : 0;
		$val = isset( $_POST['val'] ) && ! empty( $_POST['val'] );
		if ( $id > 0 && function_exists( 'mee_lang_seo_noindex_meta' ) ) {
			mee_lang_seo_noindex_meta( $id, $val );
		}
		wp_send_json_success();
	}
}
add_action( 'wp_ajax_mee_lang_noindex', 'mee_lang_noindex_ajax' );



/**
 * L'attributo alt delle immagini, nella lingua della pagina.
 *
 * Agganciata a wp_get_attachment_image_attributes: WordPress ha appena
 * costruito gli attributi dell'immagine (alt compreso, preso dal campo nativo).
 * Se per la lingua corrente abbiamo un nostro alt, quello vince; se il nostro
 * e' VUOTO non si tocca niente e resta l'alt di WordPress: un alt esistente
 * non si cancella mai.
 */
function mee_lang_seo_alt_attributi( $attr, $attachment = null, $size = null ) {
	unset( $size ); // Non serve: l'alt non dipende dalla misura dell'immagine.

	$attachment_id = 0;
	if ( is_object( $attachment ) && isset( $attachment->ID ) ) {
		$attachment_id = (int) $attachment->ID;
	} elseif ( is_numeric( $attachment ) ) {
		$attachment_id = (int) $attachment;
	}
	if ( $attachment_id <= 0 ) {
		return $attr;
	}
	if ( ! is_array( $attr ) ) {
		$attr = array();
	}

	$nostro = mee_lang_alt_immagine( $attachment_id );
	if ( '' === $nostro ) {
		return $attr;
	}

	$attr['alt'] = esc_attr( $nostro );
	return $attr;
}

/* -------------------------------------------------------------------------
 * Una funzione per il pannello
 * ---------------------------------------------------------------------- */

/**
 * Le pagine pubblicate che si possono tradurre, con i testi SEO che hanno.
 *
 * Torna una riga per post:
 * array( 'id' => int, 'titolo' => string, 'lingue' => array(
 *     lingua => array( 'titolo' => string, 'descrizione' => string,
 *                      'completo' => bool ) ) )
 *
 * 'completo' e' true quando titolo E descrizione sono tutti e due scritti: e'
 * la pastiglia verde del pannello.
 *
 * Si usa get_posts con fields normali (servono l'ID e il titolo del post vero,
 * quello che il cliente legge nella riga) e SENZA suppress_filters: e' un
 * errore che il Plugin Check ufficiale segnala.
 *
 * Nota: una query per l'elenco, piu' una lettura di meta per post e per lingua
 * (get_post_meta, che WordPress tiene in cache). Va chiamata solo dentro la
 * scheda SEO, non a ogni pagina del sito.
 */
function mee_lang_seo_righe( $tipo = 'page', $numero = 50 ) {
	$tipo   = sanitize_key( (string) $tipo );
	$numero = (int) $numero;
	if ( '' === $tipo ) {
		/* Un tipo svuotato dalla sanificazione non deve diventare "post" per
		   sbaglio (WordPress, con post_type vuoto, ripiega sui post). */
		$tipo = 'page';
	}
	if ( $numero <= 0 ) {
		$numero = 50;
	}

	/* [9/11/2026] Finche' non c'e' una lingua di traduzione (cioe' finche' non
	   hai importato, o aggiunto una lingua a mano) questa lista deve essere
	   VUOTA. Mostrare tutte le pagine del sito prima dell'import e' solo
	   confusione. */
	if ( function_exists( 'mee_lang_lingua_traduzione' ) && '' === (string) mee_lang_lingua_traduzione() ) {
		return array();
	}

	/* Il limite conta le PAGINE DELL'ORIGINALE, non le righe della query: le copie tradotte si saltano,
	   quindi si legge a blocchi finche' non ci sono abbastanza pagine dell'originale o finiscono quelle
	   del sito. Prima il limite contava anche le copie: con 100 originali e 100 copie il "Vedi il resto"
	   chiedeva 100 righe, ne riceveva di nuovo circa 50, e il link non portava avanti. Il totale
	   (mee_lang_seo_totale) conta gli stessi originali: i due numeri sono ora coerenti. */
	$righe  = array();
	$offset = 0;
	$blocco = max( 50, $numero );
	while ( count( $righe ) < $numero ) {
		$post = get_posts(
			array(
				'post_type'        => $tipo,
				'post_status'      => 'publish',
				'posts_per_page'   => $blocco,
				'offset'           => $offset,
				'orderby'          => 'title',
				'order'            => 'ASC',
				'no_found_rows'    => true,
			)
		);
		if ( empty( $post ) ) {
			break;
		}
		foreach ( (array) $post as $p ) {
			if ( ! is_object( $p ) || ! isset( $p->ID ) ) {
				continue;
			}
			$post_id = (int) $p->ID;
			if ( $post_id <= 0 ) {
				continue;
			}

			/* [8/11/2026] Una riga per PAGINA BASE, non una per ogni copia tradotta:
			   prima la stessa pagina usciva tre volte ("AUDIO", "AUDIO", "AUDIO").
			   Prima si guarda il meta mee_lang (quando c'e', e' la lingua vera);
			   quando e' vuoto si legge la lingua dal gruppo, perche' sul sito vero il
			   meta spesso non c'e'. Le copie (inglese, olandese, ...) si saltano. */
			if ( function_exists( 'mee_lang_lingua_del_sito' ) ) {
				$sito_seo = (string) mee_lang_lingua_del_sito();
				$lingua_post_seo = '';
				if ( function_exists( 'mee_lang_lingua_del_post' ) ) {
					$lingua_post_seo = (string) mee_lang_lingua_del_post( $post_id );
				}
				if ( '' === $lingua_post_seo && function_exists( 'mee_lang_gruppo' ) ) {
					$gruppo_post = mee_lang_gruppo( $post_id );
					foreach ( $gruppo_post as $codice_gr => $id_gr ) {
						if ( (int) $id_gr === $post_id ) {
							$lingua_post_seo = strtolower( trim( (string) $codice_gr ) );
							break;
						}
					}
				}
				if ( '' !== $sito_seo && '' !== $lingua_post_seo && $lingua_post_seo !== $sito_seo ) {
					continue; /* e' una copia tradotta: non va in elenco */
				}
				/* Se la lingua resta vuota e nel gruppo esiste una base del sito
				   diversa da questa pagina, la pagina e' una copia: si salta. */
				if ( '' === $lingua_post_seo && function_exists( 'mee_lang_gruppo' ) ) {
					$gruppo_controllo = mee_lang_gruppo( $post_id );
					$id_base_ctrl = isset( $gruppo_controllo[ $sito_seo ] ) ? (int) $gruppo_controllo[ $sito_seo ] : 0;
					if ( $id_base_ctrl > 0 && $id_base_ctrl !== $post_id ) {
						continue;
					}
				}
			}

			$lingue = array();
			foreach ( mee_lang_seo_lingue_del_post( $post_id ) as $lingua ) {
				$testi = mee_lang_seo_leggi( $post_id, $lingua );
				$lingue[ $lingua ] = array(
					'titolo'      => $testi['titolo'],
					'descrizione' => $testi['descrizione'],
					'completo'    => ( '' !== $testi['titolo'] && '' !== $testi['descrizione'] ),
				);
			}

			$righe[] = array(
				'id'     => $post_id,
				'titolo' => isset( $p->post_title ) ? (string) $p->post_title : '',
				'lingue' => $lingue,
			);
			if ( count( $righe ) >= $numero ) {
				break 2;
			}
		}
		if ( count( $post ) < $blocco ) {
			break;
		}
		$offset += $blocco;
	}

	return $righe;
}

/**
 * Quante righe comparerebbero nell'elenco, dopo lo stesso taglio di
 * mee_lang_seo_righe(): si contano solo le pagine dell'originale, le copie
 * tradotte si saltano. Serve a dire al pannello se l'elenco si interrompe
 * al limite e a offrire un modo per vedere il resto.
 *
 * Si ricorda il conteggio (come mee_lang_seo_quante_mancano): se la scheda
 * lo chiede due volte nella stessa richiesta non si fa il giro due volte.
 */
function mee_lang_seo_totale( $tipo = 'page' ) {
	$tipo    = sanitize_key( (string) $tipo );
	if ( '' === $tipo ) {
		$tipo = 'page';
	}
	$memoria =& mee_lang_seo_memoria_conteggi();
	if ( isset( $memoria['totale_' . $tipo] ) ) {
		return (int) $memoria['totale_' . $tipo];
	}

	/* Prima della traduzione impostata l'elenco e' vuoto (vedi
	   mee_lang_seo_righe): lo stesso taglio qui sopra. */
	if ( function_exists( 'mee_lang_lingua_traduzione' ) && '' === (string) mee_lang_lingua_traduzione() ) {
		$memoria['totale_' . $tipo] = 0;
		return 0;
	}

	$ids = get_posts(
		array(
			'post_type'      => $tipo,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);

	$sito_seo = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
	$totale   = 0;
	foreach ( (array) $ids as $id ) {
		$id = (int) $id;
		if ( $id <= 0 ) {
			continue;
		}
		$lingua_post = '';
		if ( function_exists( 'mee_lang_lingua_del_post' ) ) {
			$lingua_post = (string) mee_lang_lingua_del_post( $id );
		}
		if ( '' === $lingua_post && function_exists( 'mee_lang_gruppo' ) ) {
			$gruppo_post = mee_lang_gruppo( $id );
			foreach ( $gruppo_post as $codice_gr => $id_gr ) {
				if ( (int) $id_gr === $id ) {
					$lingua_post = strtolower( trim( (string) $codice_gr ) );
					break;
				}
			}
		}
		if ( '' !== $sito_seo && '' !== $lingua_post && $lingua_post !== $sito_seo ) {
			continue;
		}
		if ( '' === $lingua_post && function_exists( 'mee_lang_gruppo' ) ) {
			$gruppo_controllo = mee_lang_gruppo( $id );
			$id_base_ctrl = isset( $gruppo_controllo[ $sito_seo ] ) ? (int) $gruppo_controllo[ $sito_seo ] : 0;
			if ( $id_base_ctrl > 0 && $id_base_ctrl !== $id ) {
				continue;
			}
		}
		$totale++;
	}

	$memoria['totale_' . $tipo] = $totale;
	return $totale;
}

/**
 * La memoria dei conteggi, per non rifare lo stesso giro due volte nella stessa
 * pagina (la fascia in alto e la scheda SEO chiedono la stessa cosa).
 *
 * Si puo' chiamare con true per rimetterla a zero: lo fa mee_lang_seo_salva()
 * dopo una scrittura, cosi' un conto fatto prima non resta vecchio.
 */
function &mee_lang_seo_memoria_conteggi( $azzera = false ) {
	static $memoria = array();
	if ( $azzera ) {
		$memoria = array();
	}
	return $memoria;
}

/**
 * Butta via i conteggi gia' fatti (dopo un salvataggio).
 */
function mee_lang_seo_dimentica_conteggi() {
	mee_lang_seo_memoria_conteggi( true );
}

/**
 * Quante pagine pubblicate hanno i testi SEO incompleti, lingua per lingua.
 *
 * Torna array( lingua => numero ), per la fascia in alto del pannello
 * ("Mancano i testi SEO in Deutsch per 4 pagine"). Non compare la lingua in cui
 * non manca niente: chi chiama guarda se l'array e' vuoto.
 *
 * Deve costare poche query: si legge l'elenco UNA volta sola (ids, non i post
 * interi) e poi solo i post meta, che WordPress tiene in cache. Mai una query
 * per pagina.
 */
function mee_lang_seo_quante_mancano( $tipo = 'page' ) {
	$tipo    = sanitize_key( (string) $tipo );
	$memoria =& mee_lang_seo_memoria_conteggi();
	if ( isset( $memoria[ $tipo ] ) ) {
		return $memoria[ $tipo ];
	}

	$ids = get_posts(
		array(
			'post_type'      => $tipo,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);

	/* La lingua del sito resta fuori dal conto: per l'originale non salviamo
	   MAI un nostro meta SEO (i testi dell'originale sono quelli che il
	   cliente scrive in Yoast o nel campo nativo), quindi contarla voleva dire
	   segnalare OGNI pagina pubblicata come incompleta. Un avviso che grida
	   sempre e' un avviso che non si guarda piu': il difetto vero e' la pagina
	   TRADOTTA senza titolo o descrizione. */
	$lingua_base = function_exists( 'mee_lang_lingua_del_sito' ) ? mee_lang_lingua_del_sito() : '';

	$mancano = array();
	foreach ( (array) $ids as $id ) {
		$id = (int) $id;
		if ( $id <= 0 ) {
			continue;
		}
		foreach ( mee_lang_seo_lingue_del_post( $id ) as $lingua ) {
			if ( '' !== $lingua_base && $lingua === $lingua_base ) {
				continue;
			}
			$testi = mee_lang_seo_leggi( $id, $lingua );
			if ( '' === $testi['titolo'] || '' === $testi['descrizione'] ) {
				$mancano[ $lingua ] = ( $mancano[ $lingua ] ?? 0 ) + 1;
			}
		}
	}

	$memoria[ $tipo ] = $mancano;
	return $mancano;
}

/**
 * I limiti consigliati per i testi, cosi' il pannello non li scrive a mano.
 *
 * Sono CONSIGLI, non regole: si salva anche un testo piu' lungo, il pannello
 * avvisa e basta. Chi vuole alzarli (un sito in tedesco ha bisogno di piu'
 * spazio) passa dal filtro.
 */
function mee_lang_seo_consigli() {
	$consigli = array(
		'titolo'      => 60,
		'descrizione' => 160,
		'alt'         => 125,
	);
	return apply_filters( 'mee_lang_seo_consigli', $consigli );
}

/* -------------------------------------------------------------------------
 * Gli agganci veri
 * ---------------------------------------------------------------------- */

if ( ! defined( 'MEE_LANG_SEO' ) ) {
	define( 'MEE_LANG_SEO', true );

	add_filter( 'pre_get_document_title', 'mee_lang_seo_titolo_documento' );
	add_filter( 'wp_title', 'mee_lang_seo_titolo_documento' );

	add_action( 'wp_head', 'mee_lang_seo_meta_description', 1 );
	add_action( 'wp_head', 'mee_lang_seo_google_verifica', 1 );
	add_action( 'wp_head', 'mee_lang_seo_og', 2 );
	add_action( 'wp_head', 'mee_lang_seo_noindex', 3 );

	/* Con Yoast o RankMath attivi non stampiamo niente: gli diamo il testo. */
	add_filter( 'wpseo_title', 'mee_lang_seo_filtro_yoast_titolo' );
	add_filter( 'wpseo_metadesc', 'mee_lang_seo_filtro_yoast_descrizione' );
	/* Anche le anteprime social di Yoast (og e twitter) con gli stessi testi.
	   Filtri: https://github.com/Yoast/wordpress-seo/blob/trunk/src/presenters/open-graph/title-presenter.php
	   (wpseo_opengraph_title), .../open-graph/description-presenter.php (wpseo_opengraph_desc),
	   .../twitter/title-presenter.php (wpseo_twitter_title), .../twitter/description-presenter.php
	   (wpseo_twitter_description). */
	add_filter( 'wpseo_opengraph_title', 'mee_lang_seo_filtro_yoast_titolo' );
	add_filter( 'wpseo_opengraph_desc', 'mee_lang_seo_filtro_yoast_descrizione' );
	add_filter( 'wpseo_twitter_title', 'mee_lang_seo_filtro_yoast_titolo' );
	add_filter( 'wpseo_twitter_description', 'mee_lang_seo_filtro_yoast_descrizione' );
	add_filter( 'wpseo_locale', 'mee_lang_seo_filtro_yoast_locale' );
	add_filter( 'rank_math/frontend/title', 'mee_lang_seo_filtro_rankmath_titolo' );
	add_filter( 'rank_math/frontend/description', 'mee_lang_seo_filtro_rankmath_descrizione' );

	add_filter( 'wp_get_attachment_image_attributes', 'mee_lang_seo_alt_attributi', 10, 3 );
}

/**
 * I testi SEO che il sito ha GIA' scritti in Yoast, per una lingua.
 *
 * Non si inventa niente: si guarda la pagina di quella lingua (l'originale o la
 * sua copia) e si leggono i due campi di Yoast. Se Yoast non c'e', torna vuoto.
 * [8/11/2026]
 *
 * @param int    $post_id Pagina (in qualunque lingua).
 * @param string $lingua  Codice lingua.
 * @return array titolo, descrizione
 */
if ( ! function_exists( 'mee_lang_seo_da_yoast' ) ) {
	function mee_lang_seo_da_yoast( $post_id, $lingua ) {
		$vuoto = array( 'titolo' => '', 'descrizione' => '' );
		$post_id = (int) $post_id;
		$lingua  = mee_lang_seo_lingua_pulita( $lingua );
		if ( $post_id <= 0 || '' === $lingua || ! function_exists( 'get_post_meta' ) ) {
			return $vuoto;
		}

		/* La pagina di quella lingua: se e' una copia, la copia; se e' l'originale,
		   l'originale. */
		$id_lingua = $post_id;
		if ( function_exists( 'mee_lang_gruppo' ) ) {
			$gruppo = mee_lang_gruppo( $post_id );
			if ( is_array( $gruppo ) && isset( $gruppo[ $lingua ] ) && (int) $gruppo[ $lingua ] > 0 ) {
				$id_lingua = (int) $gruppo[ $lingua ];
			}
		}

		$titolo = (string) get_post_meta( $id_lingua, '_yoast_wpseo_title', true );
		$descr  = (string) get_post_meta( $id_lingua, '_yoast_wpseo_metadesc', true );

		return array(
			'titolo'      => trim( $titolo ),
			'descrizione' => trim( $descr ),
		);
	}
}
