<?php
if ( ! function_exists( 'mee_lang_lingua_traduzione' ) ) {
	require_once __DIR__ . '/lingue.php';
}
/**
 * mee-lang - il lettore di WPML.
 *
 * Legge il sito che ha gia' WPML e lo racconta nella forma normalizzata di
 * mee-lang (vedi il contratto in design/compito-scrittore-a-5.md). Il motore
 * dell'import non chiama mai queste funzioni direttamente: passa da
 * lettori.php, cosi' qui dentro si puo' cambiare tutto senza toccare B.
 *
 * REGOLA D'ORO: questo file NON SCRIVE NIENTE, MAI. Nessun update, insert o
 * delete: la tabella di WPML e' la rete di sicurezza del cliente, se l'import
 * va storto il suo sito deve essere ancora li' com'era.
 *
 * Nomi verificati sulla documentazione ufficiale WPML
 * (https://wpml.org/documentation/support/wpml-tables/ e
 * https://wpml.org/wpml-hook/wpml_element_type/):
 *   {prefix}icl_translations         translation_id, element_type, element_id,
 *                                    trid, language_code, source_language_code
 *   {prefix}icl_languages            id, code, english_name, active, default_locale
 *   {prefix}icl_locale_map           code, locale
 *   {prefix}icl_strings              id, language, context, name, value, gettext_context
 *   {prefix}icl_string_translations  id, string_id, language, status, value
 *   option icl_sitepress_settings    default_language, hidden_languages
 *
 * element_type per i post e' "post_" + post type (post_post, post_page,
 * post_product...), per i termini "tax_" + tassonomia, per i commenti e'
 * esattamente "comment" (i commenti non sono traducibili: si contano e basta).
 *
 * I TERMINI E I COMMENTI NON SI IMPORTANO: mee-lang non ha ancora un modello
 * per le traduzioni dei termini. Si contano, e il dry-run lo dice all'utente.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * Nomi veri delle tabelle: sempre con il prefisso di WordPress
 * ---------------------------------------------------------------------- */

/**
 * Il nome completo di una tabella WPML.
 *
 * Il prefisso si prende da $wpdb->prefix e MAI scritto a mano: su multisite
 * cambia, e una query su "wp_icl_translations" scritta a mano non trova niente
 * su nessun sito che non sia il primo.
 *
 * @param string $nome Nome senza prefisso, es. 'icl_translations'.
 * @return string
 */
function mee_lang_wpml_tabella( $nome ) {
	global $wpdb;
	$prefisso = ( is_object( $wpdb ) && isset( $wpdb->prefix ) ) ? (string) $wpdb->prefix : '';

	return $prefisso . (string) $nome;
}

/**
 * Il database risponde? (serve a non morire se $wpdb non c'e')
 *
 * @return bool
 */
function mee_lang_wpml_pronto() {
	global $wpdb;

	return is_object( $wpdb )
		&& method_exists( $wpdb, 'get_var' )
		&& method_exists( $wpdb, 'get_results' )
		&& method_exists( $wpdb, 'prepare' );
}

/**
 * La tabella esiste davvero?
 *
 * Se non c'e' si torna false e chi chiama usa un array vuoto: mai una query
 * che esplode su un sito con WPML vecchio o con la tabella cancellata.
 *
 * @param string $nome Nome senza prefisso.
 * @return bool
 */
function mee_lang_wpml_tabella_esiste( $nome ) {
	global $wpdb;
	if ( ! mee_lang_wpml_pronto() ) {
		return false;
	}
	$tabella = mee_lang_wpml_tabella( $nome );
	/* esc_like: in LIKE il _ e' un jolly, il nome icl_* potrebbe combaciare con un'altra tabella. TranslatePress lo fa gia' (revisione 24/10, F2). */
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- reading tables of another plugin during import
	$trovata = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $tabella ) ) );

	return ! empty( $trovata );
}

/**
 * WPML c'e' su questo sito?
 *
 * @return bool
 */
function mee_lang_wpml_presente() {
	return mee_lang_wpml_tabella_esiste( 'icl_translations' ) && mee_lang_wpml_tabella_esiste( 'icl_languages' );
}

/* -------------------------------------------------------------------------
 * Impostazioni e lingue
 * ---------------------------------------------------------------------- */

/**
 * L'option icl_sitepress_settings, se c'e' ed e' un array.
 *
 * @return array
 */
function mee_lang_wpml_impostazioni() {
	$impostazioni = get_option( 'icl_sitepress_settings', array() );

	return is_array( $impostazioni ) ? $impostazioni : array();
}

/**
 * Le lingue che il cliente ha NASCOSTO in WPML.
 *
 * Una lingua nascosta non e' una lingua del sito: non si importa.
 *
 * @return array Elenco di codici WPML.
 */
function mee_lang_wpml_lingue_nascoste() {
	$impostazioni = mee_lang_wpml_impostazioni();
	if ( ! isset( $impostazioni['hidden_languages'] ) || ! is_array( $impostazioni['hidden_languages'] ) ) {
		return array();
	}
	$nascoste = array();
	foreach ( $impostazioni['hidden_languages'] as $codice ) {
		$codice = (string) $codice;
		if ( '' !== $codice ) {
			$nascoste[] = $codice;
		}
	}

	return $nascoste;
}

/**
 * Il locale di ogni codice lingua, preso da icl_locale_map.
 *
 * icl_locale_map e' la tabella che dice "il codice 'pt' di WPML e' il locale
 * pt_BR": quando c'e' e' piu' precisa di icl_languages.default_locale.
 *
 * @return array array( codice WPML => locale WordPress ).
 */
function mee_lang_wpml_locale_per_codice() {
	global $wpdb;
	$fuori = array();
	if ( ! mee_lang_wpml_tabella_esiste( 'icl_locale_map' ) ) {
		return $fuori;
	}
	// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- nome di tabella da $wpdb->prefix, nessun valore esterno nella query
	$righe = $wpdb->get_results( 'SELECT code, locale FROM ' . mee_lang_wpml_tabella( 'icl_locale_map' ), ARRAY_A );
	if ( ! is_array( $righe ) ) {
		return $fuori;
	}
	foreach ( $righe as $riga ) {
		$codice = isset( $riga['code'] ) ? (string) $riga['code'] : '';
		$locale = isset( $riga['locale'] ) ? (string) $riga['locale'] : '';
		if ( '' !== $codice && '' !== $locale ) {
			$fuori[ $codice ] = $locale;
		}
	}

	return $fuori;
}

/**
 * Le righe di icl_languages (tutte, anche quelle spente).
 *
 * @return array
 */
function mee_lang_wpml_righe_lingue() {
	global $wpdb;
	if ( ! mee_lang_wpml_tabella_esiste( 'icl_languages' ) ) {
		return array();
	}
	// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- nome di tabella da $wpdb->prefix, nessun valore esterno nella query
	$righe = $wpdb->get_results(
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- nome di tabella da $wpdb->prefix, nessun valore esterno nella query
		'SELECT code, default_locale, english_name, active FROM ' . mee_lang_wpml_tabella( 'icl_languages' ),
		ARRAY_A
	);

	return is_array( $righe ) ? $righe : array();
}

/**
 * Il locale WordPress di una lingua, con lo smistatore o senza.
 *
 * @param string $locale Locale, es. pt_BR.
 * @return string Codice mee-lang, o '' se non lo conosciamo.
 */
function mee_lang_wpml_codice_da_locale( $locale ) {
	if ( function_exists( 'mee_lang_lettori_codice_da_locale' ) ) {
		return mee_lang_lettori_codice_da_locale( $locale );
	}

	return '';
}

/**
 * Il nome da mostrare per una lingua: il nome nella lingua stessa.
 *
 * @param string $codice       Codice mee-lang.
 * @param string $english_name Nome inglese di WPML (ripiego).
 * @return string
 */
function mee_lang_wpml_nome_lingua( $codice, $english_name ) {
	if ( function_exists( 'mee_lang_nome_tradotto' ) ) {
		$nativo = (string) mee_lang_nome_tradotto( $codice );
		if ( '' !== $nativo && $nativo !== $codice ) {
			return $nativo;
		}
	}

	return (string) $english_name;
}

/**
 * La mappa codice WPML => codice mee-lang, passando dal LOCALE.
 *
 * E' la mappa piu' importante del file: WPML tiene il codice a due lettere
 * ('pt') e il locale intero ('pt_BR'). Passando dal codice, il portoghese del
 * Brasile diventerebbe "pt" (un'altra lingua) e il cinese tradizionale
 * diventerebbe "zh". Quindi si passa SEMPRE dal locale.
 *
 * Le lingue che non conosciamo restano nella mappa con stringa vuota, cosi'
 * chi chiama sa che esistono ma non le sa mappare.
 *
 * @return array
 */
function mee_lang_wpml_mappa_lingue() {
	$locales = mee_lang_wpml_locale_per_codice();
	$mappa   = array();

	foreach ( mee_lang_wpml_righe_lingue() as $riga ) {
		$codice = isset( $riga['code'] ) ? (string) $riga['code'] : '';
		if ( '' === $codice ) {
			continue;
		}
		if ( isset( $locales[ $codice ] ) ) {
			$locale = (string) $locales[ $codice ];
		} else {
			$locale = isset( $riga['default_locale'] ) ? (string) $riga['default_locale'] : '';
		}
		$mappa[ $codice ] = mee_lang_wpml_codice_da_locale( $locale );
	}

	return $mappa;
}

/**
 * Le lingue di WPML nella forma normalizzata di mee-lang.
 *
 * Al massimo DUE lingue, non tutto l'elenco di WPML: la lingua base del
 * sito e UNA lingua di traduzione scelta dall'utente nell'opzione
 * 'mee_lang_wpml_lingua_sorgente' (codice mee-lang). Se l'opzione e' vuota,
 * si prende l'unica lingua WPML attiva il cui codice mee-lang e' uguale a
 * mee_lang_lingua_traduzione(); se nessuna corrisponde, torna solo la base.
 *
 * @return array array( codice => array( 'locale' => ..., 'nome' => ... ) ).
 */
function mee_lang_wpml_lingue() {
	/* Mappa di tutte le lingue attive e non nascoste: serve solo a
	   trovare locale e nome delle due lingue da restituire. */
	$mappe    = array();
	$nascoste = mee_lang_wpml_lingue_nascoste();
	$locales  = mee_lang_wpml_locale_per_codice();

	foreach ( mee_lang_wpml_righe_lingue() as $riga ) {
		$codice_fonte = isset( $riga['code'] ) ? (string) $riga['code'] : '';
		if ( '' === $codice_fonte ) {
			continue;
		}
		if ( isset( $riga['active'] ) && 1 !== (int) $riga['active'] ) {
			continue;
		}
		if ( in_array( $codice_fonte, $nascoste, true ) ) {
			continue;
		}
		if ( isset( $locales[ $codice_fonte ] ) ) {
			$locale = (string) $locales[ $codice_fonte ];
		} else {
			$locale = isset( $riga['default_locale'] ) ? (string) $riga['default_locale'] : '';
		}
		$codice = mee_lang_wpml_codice_da_locale( $locale );
		if ( '' === $codice ) {
			continue;
		}
		$mappe[ $codice ] = array(
			'locale' => $locale,
			'nome'   => mee_lang_wpml_nome_lingua( $codice, isset( $riga['english_name'] ) ? (string) $riga['english_name'] : '' ),
		);
	}

	$fuori = array();

	// Prima la lingua base del sito (default WPML), se e' tra le attive.
	$base = mee_lang_wpml_lingua_base();
	if ( '' !== $base && isset( $mappe[ $base ] ) ) {
		$fuori[ $base ] = $mappe[ $base ];
	}

	// Poi UNA lingua di traduzione: quella scelta dall'utente nell'opzione
	// 'mee_lang_wpml_lingua_sorgente'; se non l'ha scelta, l'unica lingua
	// attiva che corrisponde a mee_lang_lingua_traduzione(). Nessuna
	// corrispondenza: restano solo la base.
	$seconda = trim( (string) get_option( 'mee_lang_wpml_lingua_sorgente', '' ) );
	if ( '' === $seconda ) {
		$seconda = mee_lang_lingua_traduzione();
	}
	if ( '' !== $seconda && isset( $mappe[ $seconda ] ) && ! isset( $fuori[ $seconda ] ) ) {
		$fuori[ $seconda ] = $mappe[ $seconda ];
	}

	return $fuori;
}

/**
 * La lingua di default di WPML, come codice mee-lang ('' se non si sa).
 *
 * @return string
 */
function mee_lang_wpml_lingua_base() {
	$impostazioni = mee_lang_wpml_impostazioni();
	$codice_fonte = isset( $impostazioni['default_language'] ) ? (string) $impostazioni['default_language'] : '';
	if ( '' === $codice_fonte ) {
		return '';
	}
	$mappa = mee_lang_wpml_mappa_lingue();

	return isset( $mappa[ $codice_fonte ] ) ? (string) $mappa[ $codice_fonte ] : '';
}

/**
 * I codici WPML che non sappiamo mappare (il pannello li fa scegliere).
 *
 * @return array
 */
function mee_lang_wpml_codici_ignoti() {
	/* [25/10/2026] Contano solo le lingue che hanno davvero contenuti da
	   importare: WPML tiene in elenco anche le ~60 lingue mai attivate, e sulla
	   copia di Breed 31 venivano segnalate come «non le riconosco». */
	global $wpdb;
	$usate = array();
	if ( mee_lang_wpml_tabella_esiste( 'icl_translations' ) ) {
		$tabella = mee_lang_wpml_tabella( 'icl_translations' );
		$coppia = mee_lang_import_coppia( 'wpml', array( 'seconda' => mee_lang_lingua_traduzione() ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery,PluginCheck.Security.DirectDB.UnescapedDBParameter -- tabella da $wpdb->prefix, WHERE gia' preparato
		$usate = (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT language_code FROM {$tabella} WHERE " . mee_lang_wpml_where_tipi() . " AND language_code IN (%s,%s)", $coppia['base'], $coppia['seconda'] ) );
	}
	$fuori = array();
	foreach ( mee_lang_wpml_mappa_lingue() as $codice => $nostro ) {
		if ( '' === $nostro && in_array( (string) $codice, $usate, true ) ) {
			$fuori[] = (string) $codice;
		}
	}

	return array_values( array_unique( $fuori ) );
}

/* -------------------------------------------------------------------------
 * I gruppi di traduzione dei post
 * ---------------------------------------------------------------------- */

/**
 * [25/10/2026] I soli element_type che mee-lang importa: quelli dei tipi che
 * traduce (mee_lang_tipi_contenuto(): pagine, articoli, prodotti). Prima si
 * prendeva ogni "post_%": sulla copia di Breed 5497 gruppi, di cui 13757
 * allegati, revisioni, voci di menu, stili e cache, contati come contenuti
 * e come orfani.
 *
 * @return array
 */
function mee_lang_wpml_tipi_importati() {
	$tipi = function_exists( 'mee_lang_tipi_contenuto' ) ? array_keys( mee_lang_tipi_contenuto() ) : array( 'page', 'post' );
	$fuori = array();
	foreach ( $tipi as $tipo ) {
		$fuori[] = 'post_' . preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $tipo ) );
	}

	/* I moduli tradotti da WPML (Mailchimp, Contact Form 7, modelli
	   Elementor): post di servizio, con una copia per lingua in
	   icl_translations. Solo se il post type esiste davvero. */
	$servizio = array( 'mc4wp-form', 'wpcf7_contact_form', 'elementor_library' );
	$servizio = (array) apply_filters( 'mee_lang_tipi_servizio', $servizio );
	foreach ( $servizio as $tipo ) {
		$tipo = (string) $tipo;
		if ( '' === trim( $tipo ) ) {
			continue;
		}
		if ( function_exists( 'post_type_exists' ) && ! post_type_exists( $tipo ) ) {
			continue;
		}
		$fuori[] = 'post_' . preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $tipo ) );
	}

	$fuori = array_values( array_unique( $fuori ) );
	return $fuori;
}

/**
 * Il pezzo di WHERE "element_type IN (...)" gia' preparato.
 *
 * @return string
 */
function mee_lang_wpml_where_tipi() {
	global $wpdb;
	$tipi = mee_lang_wpml_tipi_importati();
	$segnaposti = implode( ', ', array_fill( 0, count( $tipi ), '%s' ) );
	// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- i segnaposti sono %s generati qui, uno per tipo
	return $wpdb->prepare( "element_type IN ({$segnaposti})", $tipi );
}

/**
 * I trid dei gruppi di POST, in ordine.
 *
 * $da e' la POSIZIONE di partenza nella tabella della fonte (offset,
 * `LIMIT $da, $quanti`), NON quanti gruppi validi sono gia' stati fatti: fra
 * un blocco e l'altro ci sono gli avanzi, quindi l'offset non e' il numero
 * dei gruppi gia' importati.
 *
 * @param int $da     Posizione di partenza nella fonte (offset).
 * @param int $quanti Quanti trid leggere (0 = tutti).
 * @return array
 */
function mee_lang_wpml_trids( $da = 0, $quanti = 0 ) {
	global $wpdb;
	if ( ! mee_lang_wpml_tabella_esiste( 'icl_translations' ) ) {
		return array();
	}
	$tabella = mee_lang_wpml_tabella( 'icl_translations' );
	$quanti  = (int) $quanti;

	if ( $quanti > 0 ) {
		$where = mee_lang_wpml_where_tipi();
		$query = $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $where gia' preparato
			"SELECT DISTINCT trid FROM {$tabella} WHERE {$where} ORDER BY trid ASC LIMIT %d, %d",
			max( 0, (int) $da ),
			$quanti
		);
	} else {
		$where = mee_lang_wpml_where_tipi();
		$query = "SELECT DISTINCT trid FROM {$tabella} WHERE {$where} ORDER BY trid ASC";
	}

	// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- nome di tabella da $wpdb->prefix, nessun valore esterno nella query
	$trids = $wpdb->get_col( $query );
	if ( ! is_array( $trids ) ) {
		return array();
	}
	$fuori = array();
	foreach ( $trids as $trid ) {
		$trid = (int) $trid;
		if ( $trid > 0 ) {
			$fuori[] = $trid;
		}
	}

	return $fuori;
}

/**
 * [15/11/2026] Contenuti che WPML dichiara in una lingua DIVERSA da quella di base, anche se sono soli nel loro gruppo (gli orfani, che i gruppi saltano). Non sono originali: nella tabella delle lingue non devono comparire come pagine a se'.
 *
 * @return int[] ID dei contenuti.
 */
function mee_lang_wpml_non_originali() {
	global $wpdb;
	if ( ! mee_lang_wpml_tabella_esiste( 'icl_translations' ) ) {
		return array();
	}
	$impostazioni = mee_lang_wpml_impostazioni();
	$base         = isset( $impostazioni['default_language'] ) ? (string) $impostazioni['default_language'] : '';
	if ( '' === $base ) {
		return array();
	}
	$tabella = mee_lang_wpml_tabella( 'icl_translations' );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- nome tabella costruito col prefisso di WordPress
	$coppia = mee_lang_import_coppia( 'wpml', array( 'seconda' => mee_lang_lingua_traduzione() ) );
	$ids    = $wpdb->get_col( $wpdb->prepare( "SELECT element_id FROM {$tabella} WHERE element_type LIKE %s AND language_code IN (%s,%s)", 'post\\_%', $coppia['base'], $coppia['seconda'] ) );

	return array_map( 'intval', (array) $ids );
}

/**
 * Quanti gruppi di post ha WPML (tutti, anche quelli che poi si buttano).
 *
 * @return int
 */
function mee_lang_wpml_quanti_gruppi() {
	global $wpdb;
	if ( ! mee_lang_wpml_tabella_esiste( 'icl_translations' ) ) {
		return 0;
	}
	$tabella = mee_lang_wpml_tabella( 'icl_translations' );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name built from $wpdb->prefix
	$quanti  = $wpdb->get_var(
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- nome tabella dal prefisso WordPress, condizione gia' preparata in mee_lang_wpml_where_tipi()
		"SELECT COUNT(DISTINCT trid) FROM {$tabella} WHERE " . mee_lang_wpml_where_tipi()
	);

	return (int) $quanti;
}

/**
 * I membri di un gruppo, divisi in mappati e non mappati.
 *
 * Torna DUE elenchi:
 *   - `membri`      codice mee-lang => array( 'id' => int ), come sempre;
 *   - `non_mappati` CODICE DELLA FONTE => array( 'id' => int ), i membri la
 *     cui lingua sta nella mappa con stringa vuota. La chiave e' il codice
 *     della fonte ('zz' di WPML), perche' e' quello che il modulo del pannello
 *     manda (`mee_lang_lingua[zz]`) e quello che la mappa confermata usa.
 *
 * Perche' non si salta piu' la lingua ignota: il `<select>` del pannello
 * promette di recuperare quelle pagine, e se il lettore le buttasse via la
 * promessa sarebbe falsa. Il codice ASSENTE dalla mappa (lingua sparita da
 * icl_languages) invece si salta come prima: li' non si sa nemmeno che lingua
 * sia, non si inventa niente.
 *
 * Il controllo che il post esista davvero e non sia nel cestino si fa per
 * TUTTI E DUE gli elenchi: e' l'unica cosa che separa un import sano da un
 * sito pieno di collegamenti a post che non ci sono. (In chiamata si passa la
 * mappa gia' pronta, se no si rifarebbero le stesse query per ogni gruppo.)
 *
 * @param int        $trid  ID del gruppo di traduzione.
 * @param array|null $mappa Mappa codice WPML => codice mee-lang (null = leggila).
 * @return array array( 'membri' => array, 'non_mappati' => array ).
 */
function mee_lang_wpml_membri( $trid, $mappa = null ) {
	global $wpdb;
	$fuori = array(
		'membri'      => array(),
		'non_mappati' => array(),
	);

	if ( null === $mappa ) {
		$mappa = mee_lang_wpml_mappa_lingue();
	}
	$tabella = mee_lang_wpml_tabella( 'icl_translations' );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name built from $wpdb->prefix
	$righe   = $wpdb->get_results(
		$wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name built from $wpdb->prefix
			"SELECT element_id, language_code FROM {$tabella} WHERE trid = %d AND element_type LIKE %s",
			(int) $trid,
			'post\_%'
		),
		ARRAY_A
	);
	if ( ! is_array( $righe ) ) {
		return $fuori;
	}

	foreach ( $righe as $riga ) {
		$codice_fonte = isset( $riga['language_code'] ) ? (string) $riga['language_code'] : '';
		$id           = isset( $riga['element_id'] ) ? (int) $riga['element_id'] : 0;
		if ( '' === $codice_fonte || $id <= 0 ) {
			continue;
		}
		/* Il post deve esistere per entrambi gli elenchi: un ID fantasma non
		   entra ne' fra i mappati ne' fra le lingue ignote. */
		if ( ! mee_lang_wpml_post_valido( $id ) ) {
			continue; /* il post non c'e' o e' nel cestino */
		}
		if ( ! array_key_exists( $codice_fonte, $mappa ) ) {
			continue; /* lingua sparita da icl_languages: non si inventa */
		}
		if ( '' !== (string) $mappa[ $codice_fonte ] ) {
			$codice = (string) $mappa[ $codice_fonte ];
			if ( isset( $fuori['membri'][ $codice ] ) ) {
				continue; /* una lingua una volta sola */
			}
			$fuori['membri'][ $codice ] = array( 'id' => $id );
			continue;
		}
		/* Lingua che non conosciamo: si tiene da parte, non si indovina. */
		if ( isset( $fuori['non_mappati'][ $codice_fonte ] ) ) {
			continue; /* una lingua una volta sola, anche qui */
		}
		$fuori['non_mappati'][ $codice_fonte ] = array( 'id' => $id );
	}

	return $fuori;
}

/**
 * Un post si puo' importare? (usare la regola comune dello smistatore)
 *
 * @param int $id ID del post.
 * @return bool
 */
function mee_lang_wpml_post_valido( $id ) {
	if ( function_exists( 'mee_lang_lettori_post_valido' ) ) {
		return (bool) mee_lang_lettori_post_valido( $id );
	}

	return false; /* senza il controllo non si importa niente: meglio niente che un post fantasma */
}

/**
 * I membri nell'ordine delle lingue di mee-lang.
 *
 * @param array $membri array( codice => array( 'id' => int ) ).
 * @return array
 */
function mee_lang_wpml_ordina_membri( $membri ) {
	if ( function_exists( 'mee_lang_lettori_ordina_membri' ) ) {
		return mee_lang_lettori_ordina_membri( $membri );
	}

	return $membri;
}

/**
 * Un gruppo normalizzato a partire da un trid, o array() se non e' un gruppo.
 *
 * La soglia conta ANCHE le lingue che non conosciamo: un gruppo con `it` + `zz`
 * e' un gruppo vero (due pagine legate fra loro), e va restituito con la chiave
 * `non_mappati` sempre presente. Ma senza nemmeno UNA lingua nostra non si
 * saprebbe quale e' la base: un gruppo fatto SOLO di lingue ignote resta un
 * orfano, ed e' la verita' (il preventivo lo conta fra gli avanzi).
 *
 * La `base` si sceglie solo fra i membri mappati, come prima.
 *
 * @param int    $trid       ID del gruppo di traduzione.
 * @param array  $mappa      Mappa codice WPML => codice mee-lang.
 * @param string $base_fonte Codice mee-lang della lingua di default.
 * @return array
 */
function mee_lang_wpml_gruppo( $trid, $mappa, $base_fonte ) {
	$letti  = mee_lang_wpml_membri( $trid, $mappa );
	$membri = isset( $letti['membri'] ) && is_array( $letti['membri'] ) ? $letti['membri'] : array();
	$ignoti = isset( $letti['non_mappati'] ) && is_array( $letti['non_mappati'] ) ? $letti['non_mappati'] : array();
	$membri = mee_lang_wpml_ordina_membri( $membri );

	/* Meno di due post veri (mappati piu' ignoti) non e' un gruppo: e' un
	   avanzo (orfano). E senza nemmeno un membro mappato non c'e' la base. */
	if ( array() === $membri || count( $membri ) + count( $ignoti ) < 2 ) {
		return array();
	}

	if ( function_exists( 'mee_lang_lettori_base_gruppo' ) ) {
		$base = mee_lang_lettori_base_gruppo( $membri, $base_fonte );
	} else {
		$chiavi = array_keys( $membri );
		$base   = array( 'lingua' => (string) $chiavi[0], 'id' => (int) $membri[ $chiavi[0] ]['id'] );
	}
	if ( array() === $base ) {
		return array();
	}

	return array(
		'fonte'       => 'wpml',
		'tipo'        => 'post',
		'chiave'      => 'wpml:trid:' . (int) $trid,
		'base'        => $base,
		'membri'      => $membri,
		'non_mappati' => $ignoti,
	);
}

/**
 * I gruppi normalizzati, a blocchi.
 *
 * I gruppi scartati (orfani) NON si restituiscono: si contano con
 * mee_lang_wpml_quanti_orfani() e il dry-run li mostra.
 *
 * $da e' la POSIZIONE di partenza nella tabella della fonte (offset), non
 * quanti gruppi validi sono gia' stati fatti: vedi mee_lang_wpml_trids().
 *
 * @param int $da     Posizione di partenza nella fonte (offset).
 * @param int $quanti Quanti gruppi leggere.
 * @return array
 */
function mee_lang_wpml_gruppi( $da = 0, $quanti = 50 ) {
	$quanti = (int) $quanti;
	if ( $quanti <= 0 ) {
		return array();
	}
	$mappa      = mee_lang_wpml_mappa_lingue();
	$base_fonte = mee_lang_wpml_lingua_base();
	$fuori      = array();

	foreach ( mee_lang_wpml_trids( max( 0, (int) $da ), $quanti ) as $trid ) {
		$gruppo = mee_lang_wpml_gruppo( $trid, $mappa, $base_fonte );
		if ( array() !== $gruppo ) {
			$fuori[] = $gruppo;
		}
	}

	return $fuori;
}

/**
 * Un giro solo su tutti i gruppi: quanti validi, quanti orfani, quanti post.
 *
 * Il dry-run deve dire la verita' e non mentire sui numeri, quindi si guarda
 * ogni gruppo per bene. E' il prezzo del preventivo: si paga una volta sola,
 * quando l'utente chiede "cosa mi porti dentro?".
 *
 * Le statistiche usano la STESSA soglia del gruppo (mappati piu' ignoti >= 2,
 * con almeno un mappato): se no il preventivo direbbe un numero e l'import ne
 * farebbe un altro. In `post` entrano anche le pagine dietro le lingue ignote,
 * perche' quelle pagine le portiamo dentro davvero; in `ignote_post` si conta
 * quante sono, cosi' il pannello puo' dirlo all'utente.
 *
 * @return array array( 'validi' => int, 'orfani' => int, 'post' => int, 'ignote_post' => int ).
 */
function mee_lang_wpml_statistiche_gruppi() {
	$mappa      = mee_lang_wpml_mappa_lingue();
	$base_fonte = mee_lang_wpml_lingua_base();
	$fuori      = array(
		'validi'      => 0,
		'orfani'      => 0,
		'post'        => 0,
		'ignote_post' => 0,
	);

	foreach ( mee_lang_wpml_trids( 0, 0 ) as $trid ) {
		$gruppo = mee_lang_wpml_gruppo( $trid, $mappa, $base_fonte );
		if ( array() === $gruppo ) {
			$fuori['orfani']++;
			continue;
		}
		$fuori['validi']++;
		$fuori['post'] += count( $gruppo['membri'] ) + count( $gruppo['non_mappati'] );
		$fuori['ignote_post'] += count( $gruppo['non_mappati'] );
	}

	return $fuori;
}

/**
 * Quanti gruppi si buttano perche' hanno meno di due post veri.
 *
 * @return int
 */
function mee_lang_wpml_quanti_orfani() {
	$statistiche = mee_lang_wpml_statistiche_gruppi();

	return (int) $statistiche['orfani'];
}

/**
 * Quanti post entrano davvero nell'import (membri dei gruppi validi).
 *
 * @return int
 */
function mee_lang_wpml_quanti_post() {
	$statistiche = mee_lang_wpml_statistiche_gruppi();

	return (int) $statistiche['post'];
}

/** I trid WPML delle quattro tassonomie supportate, in ordine stabile. */
function mee_lang_wpml_trids_termini( $da = 0, $quanti = 0 ) {
	global $wpdb;
	if ( ! mee_lang_wpml_tabella_esiste( 'icl_translations' ) ) {
		return array();
	}
	$tabella = mee_lang_wpml_tabella( 'icl_translations' );
	$tipi = array( 'tax_category', 'tax_post_tag', 'tax_product_cat', 'tax_product_tag' );
	$segnaposto = implode( ',', array_fill( 0, count( $tipi ), '%s' ) );
	$sql = "SELECT trid FROM {$tabella} WHERE element_type IN ({$segnaposto}) GROUP BY trid ORDER BY trid ASC";
	$valori = $tipi;
	if ( (int) $quanti > 0 ) {
		$sql .= ' LIMIT %d, %d';
		$valori[] = max( 0, (int) $da );
		$valori[] = max( 1, (int) $quanti );
	}
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql e' una stringa fissa con segnaposti, i valori passano da prepare()
	$query = $wpdb->prepare( $sql, $valori );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- nome tabella dal prefisso WordPress, valori preparati
	$righe = $wpdb->get_col( $query );
	return is_array( $righe ) ? array_map( 'intval', $righe ) : array();
}

/** Converte element_id, che per WPML e' term_taxonomy_id, in term_id. */
function mee_lang_wpml_termine_valido( $riga ) {
	$tipi = array( 'tax_category' => 'category', 'tax_post_tag' => 'post_tag', 'tax_product_cat' => 'product_cat', 'tax_product_tag' => 'product_tag' );
	$tipo = isset( $riga['element_type'] ) ? (string) $riga['element_type'] : '';
	if ( ! isset( $tipi[ $tipo ] ) || ! function_exists( 'get_term_by' ) ) {
		return false;
	}
	/* [26/10/2026] Prova vera sulla copia di Breed: con WPML acceso get_term_by()
	   passa dai filtri di WPML e restituisce il termine della lingua corrente
	   (291 -> 1, 292 -> 1), e tutti i membri del gruppo diventavano lo stesso
	   termine. La conversione si legge direttamente da term_taxonomy, che
	   nessun plugin filtra; get_term_by() resta solo come riserva. */
	global $wpdb;
	$id = 0;
	if ( isset( $wpdb ) && is_object( $wpdb ) && ! empty( $wpdb->term_taxonomy ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- table name built from $wpdb->prefix
		$id = (int) $wpdb->get_var(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nome tabella dal prefisso WordPress
				"SELECT term_id FROM {$wpdb->term_taxonomy} WHERE term_taxonomy_id = %d AND taxonomy = %s",
				(int) $riga['element_id'],
				$tipi[ $tipo ]
			)
		);
	}
	if ( $id <= 0 ) {
		$termine = get_term_by( 'term_taxonomy_id', (int) $riga['element_id'], $tipi[ $tipo ] );
		if ( ! $termine || is_wp_error( $termine ) || empty( $termine->term_id ) ) {
			return false;
		}
		$id = (int) $termine->term_id;
	}
	return array( 'id' => $id, 'tassonomia' => $tipi[ $tipo ] );
}

/** Legge e normalizza un trid di termini WPML. */
function mee_lang_wpml_gruppo_termini( $trid, $mappa, $base_fonte ) {
	global $wpdb;
	$tabella = mee_lang_wpml_tabella( 'icl_translations' );
	$sql = "SELECT element_type, element_id, language_code FROM {$tabella} WHERE trid = %d AND element_type IN (%s, %s, %s, %s) ORDER BY element_id ASC";
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql e' una stringa fissa con segnaposti, i valori passano da prepare()
	$query = $wpdb->prepare( $sql, (int) $trid, 'tax_category', 'tax_post_tag', 'tax_product_cat', 'tax_product_tag' );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- nome tabella dal prefisso WordPress, valori preparati
	$righe = $wpdb->get_results( $query, ARRAY_A );
	$membri = array();
	$ignoti = array();
	foreach ( (array) $righe as $riga ) {
		$termine = mee_lang_wpml_termine_valido( $riga );
		if ( ! $termine ) {
			continue;
		}
		$fonte = isset( $riga['language_code'] ) ? (string) $riga['language_code'] : '';
		$lingua = isset( $mappa[ $fonte ] ) ? (string) $mappa[ $fonte ] : '';
		$dati = array( 'id' => $termine['id'], 'tassonomia' => $termine['tassonomia'] );
		if ( '' === $lingua ) {
			$ignoti[ $fonte ] = $dati;
		} elseif ( ! isset( $membri[ $lingua ] ) ) {
			$membri[ $lingua ] = $dati;
		}
	}
	if ( count( $membri ) + count( $ignoti ) < 2 ) {
		return array();
	}
	$membri = mee_lang_lettori_ordina_membri( $membri );
	$base = mee_lang_lettori_base_gruppo( $membri, $base_fonte );
	if ( empty( $base ) && ! empty( $membri ) ) {
		$base = mee_lang_lettori_base_gruppo( $membri, '' );
	}
	return array( 'fonte' => 'wpml', 'tipo' => 'termine', 'chiave' => 'wpml:term:' . (int) $trid, 'base' => $base, 'membri' => $membri, 'non_mappati' => $ignoti );
}

/** Gruppi dei termini a blocchi. */
function mee_lang_wpml_gruppi_termini( $da = 0, $quanti = 50 ) {
	$mappa = mee_lang_wpml_mappa_lingue();
	$base = mee_lang_wpml_lingua_base();
	$fuori = array();
	foreach ( mee_lang_wpml_trids_termini( max( 0, (int) $da ), max( 1, (int) $quanti ) ) as $trid ) {
		$gruppo = mee_lang_wpml_gruppo_termini( $trid, $mappa, $base );
		if ( $gruppo ) {
			$fuori[] = $gruppo;
		}
	}
	return $fuori;
}

/** Conta solo i termini validi appartenenti a gruppi importabili. */
function mee_lang_wpml_quanti_termini() {
	$totale = 0;
	$mappa = mee_lang_wpml_mappa_lingue();
	$base = mee_lang_wpml_lingua_base();
	foreach ( mee_lang_wpml_trids_termini() as $trid ) {
		$gruppo = mee_lang_wpml_gruppo_termini( $trid, $mappa, $base );
		if ( $gruppo ) {
			$totale += count( $gruppo['membri'] ) + count( $gruppo['non_mappati'] );
		}
	}
	return $totale;
}

/**
 * Quanti commenti hanno una lingua in WPML (si contano, NON si importano).
 *
 * I commenti non sono traducibili ma hanno una riga in icl_translations: si
 * contano per far vedere all'utente che ci sono.
 *
 * @return int
 */
function mee_lang_wpml_quanti_commenti() {
	return mee_lang_wpml_conta_elementi( 'comment', false );
}

/**
 * Quanti elementi distinti hanno un certo element_type.
 *
 * @param string $valore  Pattern LIKE oppure valore esatto.
 * @param bool   $like    true = LIKE, false = uguale.
 * @return int
 */
function mee_lang_wpml_conta_elementi( $valore, $like = true ) {
	global $wpdb;
	if ( ! mee_lang_wpml_tabella_esiste( 'icl_translations' ) ) {
		return 0;
	}
	$tabella = mee_lang_wpml_tabella( 'icl_translations' );
	if ( $like ) {
		$query = $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name built from $wpdb->prefix
			"SELECT COUNT(DISTINCT element_id) FROM {$tabella} WHERE element_type LIKE %s",
			(string) $valore
		);
	} else {
		$query = $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name built from $wpdb->prefix
			"SELECT COUNT(DISTINCT element_id) FROM {$tabella} WHERE element_type = %s",
			(string) $valore
		);
	}

	// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- nome di tabella da $wpdb->prefix, nessun valore esterno nella query
	return (int) $wpdb->get_var( $query );
}

/* -------------------------------------------------------------------------
 * Le stringhe tradotte (String Translation di WPML)
 * ---------------------------------------------------------------------- */

/**
 * Le due tabelle delle stringhe ci sono?
 *
 * @return bool
 */
function mee_lang_wpml_tabelle_stringhe_presenti() {
	return mee_lang_wpml_tabella_esiste( 'icl_strings' ) && mee_lang_wpml_tabella_esiste( 'icl_string_translations' );
}

/**
 * La condizione SQL che separa una stringa tradotta da una vuota.
 *
 * In WPML status 0 vuol dire "non tradotta": quelle righe non sono contenuti
 * da portare da noi. Si scartano anche i valori vuoti da una parte o
 * dall'altra: una traduzione vuota non e' una traduzione.
 *
 * @return string
 */
function mee_lang_wpml_condizione_stringhe() {
	return "t.status <> 0 AND t.value <> '' AND s.value <> ''";
}

/**
 * Quante stringhe tradotte ha WPML.
 *
 * @return int
 */
function mee_lang_wpml_quante_stringhe() {
	global $wpdb;
	if ( ! mee_lang_wpml_tabelle_stringhe_presenti() ) {
		return 0;
	}
	$stringhe = mee_lang_wpml_tabella( 'icl_string_translations' );
	$origini  = mee_lang_wpml_tabella( 'icl_strings' );
	$query    = "SELECT COUNT(*) FROM {$stringhe} t INNER JOIN {$origini} s ON s.id = t.string_id WHERE "
		. mee_lang_wpml_condizione_stringhe();

	// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- nome di tabella da $wpdb->prefix, nessun valore esterno nella query
	return (int) $wpdb->get_var( $query );
}

/**
 * Le stringhe tradotte, a blocchi, nella forma normalizzata di mee-lang.
 *
 * $da e' la POSIZIONE di partenza nella tabella della fonte (offset,
 * `LIMIT $da, $quanti`), non quante stringhe valide sono gia' state
 * importate: anche le righe scartate (non tradotte, vuote) occupano una
 * posizione nella tabella della fonte.
 *
 * @param int $da     Posizione di partenza nella fonte (offset).
 * @param int $quanti Quante stringhe leggere.
 * @return array array( 'originale' => ..., 'tradotto' => ..., 'lingua_da' => ..., 'lingua_a' => ... ).
 */
function mee_lang_wpml_stringhe( $da = 0, $quanti = 100 ) {
	global $wpdb;
	$fuori  = array();
	$quanti = (int) $quanti;
	if ( $quanti <= 0 || ! mee_lang_wpml_tabelle_stringhe_presenti() ) {
		return $fuori;
	}

	$stringhe = mee_lang_wpml_tabella( 'icl_string_translations' );
	$origini  = mee_lang_wpml_tabella( 'icl_strings' );
	$sql      = "SELECT s.value AS originale, s.language AS lingua_da, t.value AS tradotto, t.language AS lingua_a"
		. " FROM {$stringhe} t INNER JOIN {$origini} s ON s.id = t.string_id"
		. ' WHERE ' . mee_lang_wpml_condizione_stringhe()
		. ' ORDER BY t.id ASC LIMIT %d, %d';
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- nome di tabella da $wpdb->prefix, nessun valore esterno nella query
	$query    = $wpdb->prepare( $sql, max( 0, (int) $da ), $quanti );

	// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- nome di tabella da $wpdb->prefix, nessun valore esterno nella query
	$righe = $wpdb->get_results( $query, ARRAY_A );
	if ( ! is_array( $righe ) ) {
		return $fuori;
	}
	$mappa = mee_lang_wpml_mappa_lingue();

	foreach ( $righe as $riga ) {
		$originale = isset( $riga['originale'] ) ? (string) $riga['originale'] : '';
		$tradotto  = isset( $riga['tradotto'] ) ? (string) $riga['tradotto'] : '';
		$da_fonte = isset( $riga['lingua_da'] ) ? (string) $riga['lingua_da'] : '';
		$a_fonte  = isset( $riga['lingua_a'] ) ? (string) $riga['lingua_a'] : '';
		$da       = ( isset( $mappa[ $da_fonte ] ) && '' !== (string) $mappa[ $da_fonte ] ) ? (string) $mappa[ $da_fonte ] : '';
		$a        = ( isset( $mappa[ $a_fonte ] ) && '' !== (string) $mappa[ $a_fonte ] ) ? (string) $mappa[ $a_fonte ] : '';
		/* Riga vuota o lingua che non conosciamo: non si importa, ma si
		   restituisce VUOTA invece di saltarla. L'import avanza la posizione
		   di quante righe riceve: una riga saltata qui faceva rileggere il
		   blocco, e un blocco tutto da scartare chiudeva l'import a meta'
		   (trovato da beam, 31/10/2026). La riga vuota la scarta il motore. */
		if ( '' === trim( $originale ) || '' === trim( $tradotto ) || '' === $da || '' === $a ) {
			$originale = '';
			$tradotto  = '';
		}
		$fuori[] = array(
			'originale' => $originale,
			'tradotto'  => $tradotto,
			'lingua_da' => $da,
			'lingua_a'  => $a,
		);
	}

	return $fuori;
}

/* -------------------------------------------------------------------------
 * Il preventivo
 * ---------------------------------------------------------------------- */

/**
 * Cosa si porterebbe dentro da questo sito, PRIMA di scrivere qualsiasi cosa.
 *
 * `ignote_post` sta in coda ed e' il numero di pagine che stanno DIETRO le
 * lingue che non riconosciamo, dentro i gruppi validi: serve al pannello per
 * dire "12 pagine sono in lingue che non riconosco" invece del generico "2
 * lingue non le riconosco". Tutte le altre chiavi restano come sono.
 *
 * @return array
 */
function mee_lang_wpml_dry_run() {
	$statistiche = mee_lang_wpml_statistiche_gruppi();

	return array(
		'lingue'      => mee_lang_wpml_lingue(),
		'base'        => mee_lang_wpml_lingua_base(),
		'gruppi'      => mee_lang_wpml_quanti_gruppi(),
		'orfani'      => (int) $statistiche['orfani'],
		'stringhe'    => mee_lang_wpml_quante_stringhe(),
		'termini'     => mee_lang_wpml_quanti_termini(),
		'commenti'    => mee_lang_wpml_quanti_commenti(),
		'post'        => (int) $statistiche['post'],
		'ignote'      => mee_lang_wpml_codici_ignoti(),
		'ignote_post' => (int) $statistiche['ignote_post'],
	);
}

/**
 * I nomi delle opzioni che WPML ha salvato come admin texts.
 *
 * Si leggono da icl_strings: context = 'admin_texts_<nome opzione>'.
 * Torna l'elenco dei nomi, col prefisso tolto.
 */
function mee_lang_wpml_opzioni_admin() {
	global $wpdb;
	$fuori = array();
	if ( ! function_exists( 'mee_lang_wpml_tabella_esiste' ) || ! mee_lang_wpml_tabella_esiste( 'icl_strings' ) ) {
		return $fuori;
	}
	if ( ! is_object( $wpdb ) || ! method_exists( $wpdb, 'get_col' ) || ! method_exists( $wpdb, 'prepare' ) ) {
		return $fuori;
	}
	$tabella = mee_lang_wpml_tabella( 'icl_strings' );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name built from $wpdb->prefix
	$righe   = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT context FROM {$tabella} WHERE context LIKE %s", 'admin_texts_%' ) );
	if ( ! is_array( $righe ) ) {
		return $fuori;
	}
	foreach ( $righe as $context ) {
		$context = (string) $context;
		if ( 0 === strpos( $context, 'admin_texts_' ) ) {
			$nome = substr( $context, strlen( 'admin_texts_' ) );
			if ( '' !== $nome ) {
				$fuori[] = $nome;
			}
		}
	}
	return array_values( array_unique( $fuori ) );
}

/**
 * [5/11/2026] Le pagine pubblicate in una lingua tradotta che non hanno traduzioni: da sole non
 * sono un gruppo, ma in WPML hanno il loro indirizzo (/nl/prenota/). Senza lingua davano 404.
 *
 * @return array post_id => lingua della fonte.
 */
function mee_lang_wpml_sole() {
	global $wpdb;
	if ( ! mee_lang_wpml_tabella_esiste( 'icl_translations' ) ) {
		return array();
	}
	$tabella = mee_lang_wpml_tabella( 'icl_translations' );
	$base    = (string) mee_lang_wpml_lingua_base();
	$where   = mee_lang_wpml_where_tipi();
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name built from $wpdb->prefix
	$coppia = mee_lang_import_coppia( 'wpml', array( 'seconda' => mee_lang_lingua_traduzione() ) );
	$righe  = $wpdb->get_results( $wpdb->prepare( "SELECT t.element_id, t.language_code FROM {$tabella} t INNER JOIN {$wpdb->posts} p ON p.ID = t.element_id WHERE {$where} AND p.post_status = 'publish' AND t.language_code IN (%s,%s) AND (SELECT COUNT(*) FROM {$tabella} a WHERE a.trid = t.trid) = 1", $coppia['base'], $coppia['seconda'] ) );
	$fuori = array();
	foreach ( (array) $righe as $riga ) {
		$fuori[ (int) $riga->element_id ] = (string) $riga->language_code;
	}

	return $fuori;
}

/**
 * [5/11/2026] I menu tradotti di WPML: ogni lingua ha il suo menu, con le sue voci.
 *
 * @return array term_id del menu base => array( lingua => term_id ).
 */
function mee_lang_wpml_menu_tradotti() {
	global $wpdb;
	if ( ! mee_lang_wpml_tabella_esiste( 'icl_translations' ) ) {
		return array();
	}
	$tabella = mee_lang_wpml_tabella( 'icl_translations' );
	$base    = (string) mee_lang_wpml_lingua_base();
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name built from $wpdb->prefix
	$righe = $wpdb->get_results( "SELECT t.trid, t.language_code, x.term_id FROM {$tabella} t INNER JOIN {$wpdb->term_taxonomy} x ON x.term_taxonomy_id = t.element_id WHERE t.element_type = 'tax_nav_menu'" );
	$gruppi = array();
	foreach ( (array) $righe as $riga ) {
		$gruppi[ (int) $riga->trid ][ (string) $riga->language_code ] = (int) $riga->term_id;
	}
	$fuori = array();
	foreach ( $gruppi as $gruppo ) {
		if ( isset( $gruppo[ $base ] ) && count( $gruppo ) > 1 ) {
			$fuori[ $gruppo[ $base ] ] = $gruppo;
		}
	}

	return $fuori;
}

/**
 * Il selettore come era in WPML: ordine e aspetto.
 *
 * Legge wpml_language_switcher (languages_order + primo slot di menus).
 * Torna array('ordine'=>array,'bandiere'=>bool,'nomi'=>bool).
 * Array vuoto se l'opzione manca o non ha languages_order.
 */
function mee_lang_wpml_selettore() {
	$opzione = get_option( 'wpml_language_switcher', array() );
	if ( ! is_array( $opzione ) ) {
		return array();
	}
	if ( ! isset( $opzione['languages_order'] ) || ! is_array( $opzione['languages_order'] ) || array() === $opzione['languages_order'] ) {
		return array();
	}
	$ordine = array_values( $opzione['languages_order'] );

	$menus = ( isset( $opzione['menus'] ) && is_array( $opzione['menus'] ) ) ? $opzione['menus'] : array();
	$slot  = array() === $menus ? null : reset( $menus );
	$slot  = ( is_object( $slot ) || is_array( $slot ) ) ? (array) $slot : array();

	$chiave_proprieta = "\0WPML_LS_Slot\0properties";
	if ( isset( $slot[ $chiave_proprieta ] ) ) {
		$props = $slot[ $chiave_proprieta ];
	} elseif ( isset( $slot['properties'] ) ) {
		$props = $slot['properties'];
	} else {
		$props = $slot;
	}
	if ( is_object( $props ) ) {
		$props = (array) $props;
	}
	if ( ! is_array( $props ) ) {
		$props = array();
	}
	if ( ! isset( $props['display_flags'] ) && isset( $slot['display_flags'] ) ) {
		$props['display_flags'] = $slot['display_flags'];
	}
	if ( ! isset( $props['display_names_in_native_lang'] ) && isset( $slot['display_names_in_native_lang'] ) ) {
		$props['display_names_in_native_lang'] = $slot['display_names_in_native_lang'];
	}

	return array(
		'ordine'   => $ordine,
		'bandiere' => (bool) ( ! empty( $props['display_flags'] ) ),
		'nomi'     => (bool) ( ! empty( $props['display_names_in_native_lang'] ) ),
	);
}

/**
 * [5/11/2026] Le categorie e i tag in una lingua tradotta senza traduzioni: da soli non sono un gruppo.
 *
 * @return array term_id => array( 'lingua' => ..., 'tassonomia' => ... ).
 */
function mee_lang_wpml_termini_soli() {
	global $wpdb;
	if ( ! mee_lang_wpml_tabella_esiste( 'icl_translations' ) ) {
		return array();
	}
	$tabella = mee_lang_wpml_tabella( 'icl_translations' );
	$base    = (string) mee_lang_wpml_lingua_base();
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name built from $wpdb->prefix
	$righe = $wpdb->get_results( $wpdb->prepare( "SELECT x.term_id, x.taxonomy, t.language_code FROM {$tabella} t INNER JOIN {$wpdb->term_taxonomy} x ON x.term_taxonomy_id = t.element_id WHERE t.element_type IN ('tax_category','tax_post_tag','tax_product_cat','tax_product_tag') AND t.language_code <> %s AND (SELECT COUNT(*) FROM {$tabella} a WHERE a.trid = t.trid) = 1", $base ) );
	$fuori = array();
	foreach ( (array) $righe as $riga ) {
		$fuori[ (int) $riga->term_id ] = array( 'lingua' => (string) $riga->language_code, 'tassonomia' => (string) $riga->taxonomy );
	}

	return $fuori;
}
