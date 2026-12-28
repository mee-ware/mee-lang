<?php
/**
 * mee-lang - la lingua della pagina che si sta guardando.
 *
 * Portato da mee-table-fixed/includes/lingue.php e dalla catena di priorita'
 * che mee-table usava nei suoi file di lingua (lingua del plugin a due
 * lingue, poi il nostro dato, poi l'indirizzo), con il prefisso mee_lang_ e
 * senza nessuna assunzione sui corsi o sui locali di mee-table.
 *
 * Catena di priorita', nell'ordine (la prima che risponde vince):
 * 1. WPML attivo  -> apply_filters( 'wpml_current_language', null )
 * 2. Polylang attivo -> pll_current_language()
 * 3. il meta mee_lang del post che si sta guardando
 * 4. ?lang= nell'indirizzo, SANIFICATO e solo se e' una lingua vera
 * 5. la lingua del sito (mee_lang_lingua_del_sito)
 *
 * Perche' prima i plugin e poi noi: se sul sito c'e' ancora WPML o Polylang,
 * finche' non si spegne comanda lui (mee-lang importa i suoi dati, non li
 * contraddice). Quando l'import e' finito e il plugin si spegne, la catena
 * scende da sola ai nostri dati.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Il codice lingua corrente, gia' ripulito.
 *
 * Il ?lang= dell'indirizzo e' dato di fuori (chiunque puo' scriverlo): si
 * accetta solo se dopo sanitize_key() e' una delle due lingue attive. Un
 * ?lang=<script> o un ?lang=xx inventato NON passano: si scende alla lingua del
 * sito. Su questo si appoggiano il locale e gli hreflang, quindi un valore
 * sporco qui non deve arrivare da nessuna parte.
 */
function mee_lang_lingua_corrente() {
	/* 1. WPML, se c'e' e risponde. */
	if ( mee_lang_ha_wpml() ) {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro di WPML, non nostro
		$lingua = apply_filters( 'wpml_current_language', null );
		if ( is_string( $lingua ) && '' !== trim( $lingua ) ) {
			return strtolower( trim( $lingua ) );
		}
	}

	/* 2. Polylang, se c'e'. */
	if ( function_exists( 'pll_current_language' ) ) {
		$lingua = pll_current_language();
		if ( is_string( $lingua ) && '' !== trim( $lingua ) ) {
			return strtolower( trim( $lingua ) );
		}
	}

	/* [30/10/2026] Il prefisso dell'indirizzo (/de/...) comanda sul meta del post: una pagina
	   senza copia (Shop, Carrello) si serve sotto il prefisso con il meta della sua lingua
	   base, e le stringhe restavano nella lingua base. Dove la copia esiste le due cose
	   coincidono. */
	if ( function_exists( 'mee_lang_url_da_indirizzo' ) ) {
		$col_prefisso = mee_lang_url_da_indirizzo();
		if ( is_array( $col_prefisso ) && ! empty( $col_prefisso[0] ) ) {
			return (string) $col_prefisso[0];
		}
	}

	/* 3. Il nostro meta sul post che si sta guardando. */
	$post_id = mee_lang_post_corrente_id();
	if ( $post_id > 0 ) {
		$lingua = mee_lang_lingua_del_post( $post_id );
		if ( '' !== $lingua ) {
			return $lingua;
		}
	}

	/* 4. ?lang= nell'indirizzo, sanificato. */
	$richiesta = mee_lang_lingua_da_richiesta();
	if ( '' !== $richiesta ) {
		return $richiesta;
	}

	/* 5. La lingua del sito: l'ultima parola, mai un errore. */
	return mee_lang_lingua_del_sito();
}

/**
 * La lingua chiesta con ?lang=, se e' una lingua vera.
 *
 * Si accetta il parametro solo quando e' un codice della coppia attiva
 * (lingua del sito o lingua di traduzione): terze lingue non passano.
 */
function mee_lang_lingua_da_richiesta() {
	$chiesa = null;
	if ( isset( $_GET['lang'] ) && is_string( $_GET['lang'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- sola lettura, nessuna scrittura
		$chiesa = sanitize_key( wp_unslash( $_GET['lang'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- sola lettura, nessuna scrittura
	} elseif ( isset( $_REQUEST['lang'] ) && is_string( $_REQUEST['lang'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- sola lettura, nessuna scrittura
		$chiesa = sanitize_key( wp_unslash( $_REQUEST['lang'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- sola lettura, nessuna scrittura
	}

	if ( ! is_string( $chiesa ) || '' === $chiesa ) {
		return '';
	}

	$codice = sanitize_key( $chiesa );
	if ( '' === $codice ) {
		return '';
	}
	/* Elenco chiuso: l'indirizzo puo' chiedere SOLO una delle due lingue attive
	   (quella del sito o quella di traduzione), mai altre voci del catalogo. */
	$attive = function_exists( 'mee_lang_lingue_attive' ) ? (array) mee_lang_lingue_attive() : array();
	if ( ! in_array( $codice, $attive, true ) ) {
		return '';
	}

	return $codice;
}

/**
 * L'ID del post che si sta guardando, o 0 se non c'e' un post (archivi, 404).
 */
function mee_lang_post_corrente_id() {
	/* [24/10/2026] Prima che WordPress sappia quale pagina sta aprendo la query non
	   esiste ancora: get_queried_object_id() cadeva con un errore fatale (500 su tutto
	   il sito, visto su Playground). Senza query non c'e' un post da guardare. */
	if ( empty( $GLOBALS['wp_query'] ) && function_exists( 'did_action' ) ) {
		return 0;
	}
	/* [30/10/2026] Su un archivio l'oggetto interrogato e' un termine (o un autore) e
	   get_queried_object_id() ne da' l'ID: il termine 17 non e' la pagina 17. Si accetta
	   solo un vero post (visto su Playground: categoria tedesca con lang en-GB). */
	if ( function_exists( 'get_queried_object' ) ) {
		$oggetto = get_queried_object();
		if ( is_object( $oggetto ) && ! isset( $oggetto->post_type ) ) {
			return 0;
		}
	}
	if ( function_exists( 'get_queried_object_id' ) ) {
		$id = (int) get_queried_object_id();
		if ( $id > 0 ) {
			return $id;
		}
	}

	/* [9/10/2026] Il ripiego su get_post() vale SOLO su una pagina singola.
	   Sull'elenco del blog o su un archivio get_post() e' l'articolo che il
	   giro sta mostrando: prenderne la lingua faceva credere alla HOME di
	   essere tedesca solo perche' l'ultimo articolo pubblicato era una copia
	   tradotta. E la home "tedesca" cambiava locale a ogni visita. Trovato su
	   WordPress Playground il 9/10/2026 (la home andava in memoria esaurita
	   per la ricorsione qui sopra). */
	if ( function_exists( 'is_singular' ) && ! is_singular() ) {
		return 0;
	}

	$post = get_post();
	if ( is_object( $post ) && isset( $post->ID ) ) {
		return (int) $post->ID;
	}

	return 0;
}

/**
 * C'e' WPML su questo sito?
 *
 * Non basta cercare il filtro con has_filter(): WPML aggancia
 * 'wpml_current_language' sempre, ma un sito puo' avere il filtro agganciato a
 * vuoto. Si guardano i segni che WPML lascia davvero (costanti e funzione).
 */
function mee_lang_ha_wpml() {
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro di WPML, non nostro
	if ( has_filter( 'wpml_current_language' ) ) {
		return true;
	}
	if ( defined( 'ICL_LANGUAGE_CODE' ) || defined( 'ICL_SITEPRESS_VERSION' ) ) {
		return true;
	}
	if ( function_exists( 'icl_object_id' ) ) {
		return true;
	}
	return isset( $GLOBALS['sitepress'] );
}

/**
 * La pagina corrente e' nella lingua del sito?
 *
 * E' la domanda che decide il canonico e il locale: se siamo sulla copia
 * tradotta la risposta e' false.
 */
function mee_lang_e_lingua_base() {
	return mee_lang_lingua_corrente() === mee_lang_lingua_del_sito();
}

/**
 * L'indirizzo della STESSA pagina nell'altra lingua.
 *
 * Usa mee_lang_links_traduzioni(): se quella lingua non ha una pagina vera
 * torna stringa vuota. Mai un ?lang= di ripiego: un indirizzo inventato e' un
 * hreflang fantasma, e fa piu' danno di nessun hreflang.
 *
 * Il primo argomento ($url) e' l'indirizzo di partenza e non si usa quando la
 * traduzione c'e': il permalink vero della copia e' piu' affidabile di
 * qualunque indirizzo costruito a mano. Serve a chi chiama (il canonico) per
 * avere la stessa firma di un filtro.
 */
function mee_lang_url_lingua( $url, $lingua ) {
	$lingua = strtolower( trim( (string) $lingua ) );
	if ( '' === $lingua ) {
		return '';
	}

	$post_id = mee_lang_post_corrente_id();
	if ( $post_id <= 0 ) {
		return '';
	}

	$links = mee_lang_links_traduzioni( $post_id );
	if ( isset( $links[ $lingua ] ) && is_string( $links[ $lingua ] ) && '' !== $links[ $lingua ] ) {
		return esc_url( $links[ $lingua ] );
	}

	return '';
}

/**
 * Il locale WordPress di una lingua ("de" => "de_DE").
 *
 * Si appoggia a mee_lang_lingue_base(), la tabella gia' esistente in
 * lingue.php. Una lingua che non e' in tabella non e' un errore: torna se
 * stessa, e WordPress usera' il locale che ha.
 */
function mee_lang_locale_di( $lingua ) {
	$lingua = strtolower( trim( (string) $lingua ) );
	if ( '' === $lingua ) {
		return '';
	}

	$base = mee_lang_lingue_base();
	if ( isset( $base[ $lingua ] ) && is_string( $base[ $lingua ] ) && '' !== $base[ $lingua ] ) {
		return $base[ $lingua ];
	}

	/* Variante regionale non in tabella (pt-br): si prova la lingua madre. */
	$madre = explode( '-', $lingua );
	if ( isset( $madre[0], $base[ $madre[0] ] ) && is_string( $base[ $madre[0] ] ) && '' !== $base[ $madre[0] ] ) {
		return $base[ $madre[0] ];
	}

	return $lingua;
}

/**
 * Il locale della pagina: agganciata al filtro determine_locale.
 *
 * Se la lingua corrente e' diversa da quella del sito si passa al locale di
 * quella lingua, cosi' i file .po/.mo giusti si caricano da soli.
 *
 * In amministrazione NON si tocca il locale. La ragione e' vera e costata
 * tempo: in amministrazione la lingua dell'INTERFACCIA e' quella del pannello
 * (l'italiano del titolare), non quella della pagina che si sta modificando.
 * Cambiandola, un pannello italiano diventa tedesco solo perche' si sta
 * scrivendo la pagina tedesca. Il caso di Ajax dalla parte pubblica (front-end)
 * resta invece nella catena normale.
 */
function mee_lang_switch_locale( $locale ) {
	/* [9/10/2026] LA GUARDIA CHE SALVA IL SITO.
	   switch_to_locale() di WordPress, dentro di se', richiama
	   determine_locale() -> apply_filters( 'determine_locale' ) -> questa
	   funzione. Senza questa guardia il giro non finiva piu': la pagina
	   andava in "Allowed memory size of 268435456 bytes exhausted" e il
	   cliente vedeva il sito bianco. Trovato sul WordPress vero (Playground)
	   il 9/10/2026, non dalle prove: li' switch_to_locale era finto e non
	   rientrava. */
	static $dentro = false;
	if ( $dentro ) {
		return $locale;
	}

	if ( function_exists( 'is_admin' ) && is_admin() && ! mee_lang_e_richiesta_frontend() ) {
		return $locale;
	}

	$lingua = mee_lang_lingua_corrente();
	if ( '' === $lingua || $lingua === mee_lang_lingua_del_sito() ) {
		return $locale;
	}

	$nostro = mee_lang_locale_di( $lingua );
	if ( '' === $nostro || $nostro === $locale ) {
		return $locale;
	}

	/* Si caricano i file .po/.mo di quella lingua... */
	$dentro = true;
	switch_to_locale( $nostro );
	$dentro = false;

	/* ...e al filtro si restituisce il CODICE della lingua, non il risultato di
	   switch_to_locale(). In WordPress vero quel risultato e' true/false: un
	   filtro che dice "true" come locale non e' un locale, e determine_locale()
	   si portava a casa un valore che non esiste. La prova finta non se ne
	   accorgeva perche' il suo switch_to_locale torna il codice. */
	return $nostro;
}

/**
 * La richiesta viene dalla parte pubblica, anche se e' Ajax?
 */
function mee_lang_e_richiesta_frontend() {
	if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
		return ! ( function_exists( 'is_admin' ) && is_admin() );
	}
	return false;
}

if ( ! defined( 'MEE_LANG_LINGUA_CORRENTE' ) ) {
	define( 'MEE_LANG_LINGUA_CORRENTE', true );
	add_filter( 'determine_locale', 'mee_lang_switch_locale' );
}
