<?php
if ( ! function_exists( 'mee_lang_lingua_traduzione' ) ) {
	require_once __DIR__ . '/lingue.php';
}
/**
 * mee-lang - il lettore di MultilingualPress.
 *
 * MultilingualPress e' un plugin di rete: ogni lingua vive in un sito diverso
 * del network WordPress. Le relazioni fra i post tradotti stanno nella tabella
 * di rete wp_multilingual_linked (source blog/element + target blog/element,
 * tipo 'post') e la lingua di ogni blog nella option di rete
 * inpsyde_multilingual (chiave = blog ID, valore array( 'lang' => locale )).
 * Nomi presi dal sorgente di MultilingualPress (Mlp_Content_Relations_Schema:
 * wp_multilingual_linked; Mlp_Helpers get_available_languages: inpsyde_multilingual).
 *
 * REGOLA D'ORO: questo file NON SCRIVE NIENTE, MAI.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Helper per ottenere le due lingue ammesse (base e traduzione).
 *
 * @return array
 */
function mee_lang_mlp_get_coppia_ammissibile() {
	$sorgente_scelta = trim( (string) get_option( 'mee_lang_mlp_lingua_sorgente', '' ) );
	$traduzione      = mee_lang_lingua_traduzione();
	$opzioni         = mee_lang_mlp_impostazioni();
	$codici_disponibili = array();

	foreach ( $opzioni as $dati ) {
		$locale = isset( $dati['lang'] ) ? $dati['lang'] : '';
		$codice = mee_lang_mlp_codice_da_locale( $locale );
		if ( ! empty( $codice ) ) {
			$codici_disponibili[ $codice ] = true;
		}
	}

	$base = '';
	if ( ! empty( $sorgente_scelta ) && isset( $codici_disponibili[ $sorgente_scelta ] ) ) {
		$base = $sorgente_scelta;
	} else {
		foreach ( array_keys( $codici_disponibili ) as $codice ) {
			if ( $codice === $traduzione ) {
				continue;
			}
			$base = $codice;
			break;
		}
	}

	return array( 'base' => $base, 'traduzione' => $traduzione );
}

/**
 * Il codice mee-lang che corrisponde a un locale, con lo smistatore o senza.
 *
 * @param string $locale Locale WordPress, es. en_US.
 * @return string
 */
function mee_lang_mlp_codice_da_locale( $locale ) {
	if ( function_exists( 'mee_lang_lettori_codice_da_locale' ) ) {
		return mee_lang_lettori_codice_da_locale( $locale );
	}

	return '';
}

/**
 * Le impostazioni di MultilingualPress (la option di rete inpsyde_multilingual).
 *
 * @return array
 */
function mee_lang_mlp_impostazioni() {
	if ( function_exists( 'get_site_option' ) ) {
		$opzioni = get_site_option( 'inpsyde_multilingual', false );
	} else {
		$opzioni = get_option( 'inpsyde_multilingual', false );
	}
	if ( ! is_array( $opzioni ) ) {
		return array();
	}

	return $opzioni;
}

/**
 * Il nome della tabella di relazione (prefisso di rete).
 *
 * @return string
 */
function mee_lang_mlp_tabella_relazioni() {
	global $wpdb;

	$prefisso = isset( $wpdb->base_prefix ) ? (string) $wpdb->base_prefix : 'wp_';

	return $prefisso . 'multilingual_linked';
}

/**
 * La tabella di relazione esiste su questo network?
 *
 * @return bool
 */
function mee_lang_mlp_tabella_relazione_presente() {
	global $wpdb;

	$tabella  = mee_lang_mlp_tabella_relazioni();
	$opzioni  = mee_lang_mlp_impostazioni();
	if ( is_array( $opzioni ) && array() !== $opzioni ) {
		return true;
	}

	if ( ! isset( $wpdb ) || ! is_object( $wpdb ) || ! method_exists( $wpdb, 'get_var' ) ) {
		return false;
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- reading tables of another plugin during import
	$esiste = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tabella ) );
	if ( null === $esiste || false === $esiste || '' === (string) $esiste ) {
		return false;
	}

	return true;
}

/**
 * MultilingualPress e' attivo su questo network?
 *
 * @return bool
 */
function mee_lang_mlp_presente() {
	$opzioni = mee_lang_mlp_impostazioni();
	if ( is_array( $opzioni ) && array() !== $opzioni ) {
		return true;
	}

	return mee_lang_mlp_tabella_relazione_presente();
}

/**
 * Un post esiste e si puo' importare? (regola comune dello smistatore)
 *
 * @param int $id ID del post.
 * @return bool
 */
function mee_lang_mlp_post_valido( $id ) {
	if ( function_exists( 'mee_lang_lettori_post_valido' ) ) {
		return (bool) mee_lang_lettori_post_valido( $id );
	}

	return false;
}

/**
 * I membri nell'ordine delle lingue di mee-lang.
 *
 * @param array $membri array( codice => array( 'id' => int ) ).
 * @return array
 */
function mee_lang_mlp_ordina_membri( $membri ) {
	if ( function_exists( 'mee_lang_lettori_ordina_membri' ) ) {
		return mee_lang_lettori_ordina_membri( $membri );
	}

	return is_array( $membri ) ? $membri : array();
}

/**
 * Le righe di relazione di un blog posto.
 *
 * @param int $blog_id ID del blog di origine.
 * @param int $post_id ID del post di origine.
 * @return array
 */
function mee_lang_mlp_relazioni_post( $blog_id, $post_id ) {
	global $wpdb;

	$fonte = null;
	if ( isset( $wpdb ) && is_object( $wpdb ) && method_exists( $wpdb, 'get_results' ) ) {
		$tabella = mee_lang_mlp_tabella_relazioni();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name built from $wpdb->prefix
		$fonte   = $wpdb->get_results(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- nome di tabella da $wpdb->base_prefix, nessun valore esterno nella query
			"SELECT ml_source_blogid, ml_source_elementid, ml_blogid, ml_elementid FROM " . $tabella . " WHERE ml_type = 'post'"
		);
	}

	if ( ! is_array( $fonte ) ) {
		return array();
	}

	$fanno_parte = array();
	foreach ( $fonte as $riga ) {
		$s = is_object( $riga ) ? $riga : (object) $riga;
		if ( (int) $s->ml_source_blogid !== (int) $blog_id ) {
			continue;
		}
		if ( (int) $s->ml_source_elementid !== (int) $post_id ) {
			continue;
		}
		$fanno_parte[] = $s;
	}

	return $fanno_parte;
}

/**
 * Tutte le coppie origine (blog, post) che MultilingualPress mette in relazione.
 *
 * @return array Elenco di array con site_id ed element_id.
 */
function mee_lang_mlp_sorgenti() {
	global $wpdb;

	$righe = array();
	if ( isset( $wpdb ) && is_object( $wpdb ) && method_exists( $wpdb, 'get_results' ) ) {
		$tabella = mee_lang_mlp_tabella_relazioni();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name built from $wpdb->prefix
		$risultato = $wpdb->get_results(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- nome di tabella da $wpdb->base_prefix, nessun valore esterno nella query
			"SELECT ml_source_blogid, ml_source_elementid, ml_type FROM " . $tabella
		);
		if ( is_array( $risultato ) ) {
			$righe = $risultato;
		}
	}

	$sorgenti = array();
	$visti    = array();
	foreach ( $righe as $riga ) {
		$s = is_object( $riga ) ? $riga : (object) $riga;
		if ( isset( $s->ml_type ) && 'post' !== (string) $s->ml_type ) {
			continue;
		}
		$chiave = (int) $s->ml_source_blogid . ':' . (int) $s->ml_source_elementid;
		if ( isset( $visti[ $chiave ] ) ) {
			continue;
		}
		$visti[ $chiave ] = true;
		$sorgenti[] = array(
			'site_id'    => (int) $s->ml_source_blogid,
			'element_id' => (int) $s->ml_source_elementid,
		);
	}

	/* Ordine stabile, come quello delle lingue/stati delle altre fonti. */
	usort( $sorgenti, function ( $a, $b ) {
		if ( (int) $a['site_id'] === (int) $b['site_id'] ) {
			return (int) $a['element_id'] - (int) $b['element_id'];
		}

		return (int) $a['site_id'] - (int) $b['site_id'];
	} );

	return $sorgenti;
}

/**
 * Le relazioni normalizzate di una copia origine, come mappa site_id => post_id.
 *
 * @param int $source_site_id    Site ID di origine.
 * @param int $source_content_id Post ID di origine.
 * @return array
 */
function mee_lang_mlp_relazioni_gruppo( $source_site_id, $source_content_id ) {
	global $wpdb;

	$mappa = array();
	if ( ! isset( $wpdb ) || ! is_object( $wpdb ) || ! method_exists( $wpdb, 'get_results' ) ) {
		return $mappa;
	}

	$tabella  = mee_lang_mlp_tabella_relazioni();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name built from $wpdb->prefix
	$righe    = $wpdb->get_results(
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- nome di tabella da $wpdb->base_prefix, nessun valore esterno nella query
		"SELECT ml_source_blogid, ml_source_elementid, ml_blogid, ml_elementid, ml_type FROM " . $tabella
	);
	if ( ! is_array( $righe ) ) {
		return $mappa;
	}

	foreach ( $righe as $riga ) {
		$r = is_object( $riga ) ? $riga : (object) $riga;
		if ( isset( $r->ml_type ) && 'post' !== (string) $r->ml_type ) {
			continue;
		}
		if ( (int) $r->ml_source_blogid !== (int) $source_site_id ) {
			continue;
		}
		if ( (int) $r->ml_source_elementid !== (int) $source_content_id ) {
			continue;
		}
		$sito = (int) $r->ml_blogid;
		$post = (int) $r->ml_elementid;
		if ( $sito > 0 && $post > 0 && ! isset( $mappa[ $sito ] ) ) {
			$mappa[ $sito ] = $post;
		}
	}

	return $mappa;
}

/**
 * Il locale di un blog, secondo la option di rete.
 *
 * @param int $blog_id ID del blog.
 * @return string
 */
function mee_lang_mlp_locale_blog( $blog_id ) {
	$opzioni = mee_lang_mlp_impostazioni();
	if ( ! is_array( $opzioni ) || ! isset( $opzioni[ $blog_id ] ) ) {
		return '';
	}
	$dati = $opzioni[ $blog_id ];
	if ( ! is_array( $dati ) ) {
		return '';
	}

	$locale = '';
	if ( isset( $dati['lang'] ) ) {
		$locale = (string) $dati['lang'];
	} elseif ( isset( $dati['language'] ) ) {
		$locale = (string) $dati['language'];
	} elseif ( isset( $dati['wp_locale'] ) ) {
		$locale = (string) $dati['wp_locale'];
	}

	return trim( $locale );
}

/**
 * La mappa blog ID => codice mee-lang.
 *
 * @return array
 */
function mee_lang_mlp_mappa_lingue() {
	$mappa   = array();
	$opzioni = mee_lang_mlp_impostazioni();
	if ( ! is_array( $opzioni ) ) {
		return $mappa;
	}

	$coppia = mee_lang_mlp_get_coppia_ammissibile();
	$ammesse = array_filter( array( $coppia['base'], $coppia['traduzione'] ) );

	foreach ( $opzioni as $blog_id => $dati ) {
		$blog_id = (int) $blog_id;
		if ( $blog_id <= 0 ) {
			continue;
		}
		$locale = mee_lang_mlp_locale_blog( $blog_id );
		$codice = mee_lang_mlp_codice_da_locale( $locale );
		
		if ( ! empty( $codice ) && in_array( $codice, $ammesse, true ) ) {
			$mappa[ $blog_id ] = $codice;
		}
	}

	return $mappa;
}

/**
 * Le lingue di MultilingualPress nella forma normalizzata di mee-lang.
 *
 * @return array
 */
function mee_lang_mlp_lingue() {
	$coppia = mee_lang_mlp_get_coppia_ammissibile();
	$ammesse = array_filter( array( $coppia['base'], $coppia['traduzione'] ) );
	$risultato = array();
	$opzioni = mee_lang_mlp_impostazioni();

	if ( ! is_array( $opzioni ) ) {
		return $risultato;
	}

	foreach ( $opzioni as $dati ) {
		$locale = isset( $dati['lang'] ) ? $dati['lang'] : '';
		$codice = mee_lang_mlp_codice_da_locale( $locale );
		
		if ( ! empty( $codice ) && in_array( $codice, $ammesse, true ) && ! isset( $risultato[ $codice ] ) ) {
			$risultato[ $codice ] = array(
				'locale' => $locale,
				'nome'   => function_exists( 'mee_lang_nome_tradotto' ) ? (string) mee_lang_nome_tradotto( $codice ) : $codice,
			);
		}
	}

	return $risultato;
}

/**
 * La lingua di default del network, come codice mee-lang.
 *
 * @return string
 */
function mee_lang_mlp_lingua_base() {
	$coppia = mee_lang_mlp_get_coppia_ammissibile();
	return (string) $coppia['base'];
}

/**
 * Gli ID di blog le cui lingue non sappiamo mappare.
 *
 * @return array
 */
function mee_lang_mlp_codici_ignoti() {
	$fuori = array();
	foreach ( mee_lang_mlp_mappa_lingue() as $blog_id => $codice ) {
		if ( '' === (string) $codice ) {
			$fuori[] = (int) $blog_id;
		}
	}

	return array_values( array_unique( $fuori ) );
}

/**
 * Un gruppo normalizzato a partire da una coppia origine.
 *
 * @param array $sorgente      array con site_id ed element_id.
 * @param array $mappa         Mappa blog ID => codice mee-lang.
 * @param string $base_fonte    Codice mee-lang della lingua di default.
 * @return array
 */
function mee_lang_mlp_gruppo( $sorgente, $mappa, $base_fonte ) {
	$sorgente = (array) $sorgente;
	$mappa    = is_array( $mappa ) ? $mappa : array();

	$source_site = isset( $sorgente['site_id'] ) ? (int) $sorgente['site_id'] : 0;
	$source_post = isset( $sorgente['element_id'] ) ? (int) $sorgente['element_id'] : 0;
	if ( $source_site <= 0 || $source_post <= 0 ) {
		return array();
	}

	$relazioni = mee_lang_mlp_relazioni_gruppo( $source_site, $source_post );
	if ( ! isset( $relazioni[ $source_site ] ) ) {
		$relazioni[ $source_site ] = $source_post;
	}

	$membri = array();
	$ignoti = array();
	$hemme_switchato = false;

	foreach ( $relazioni as $site_id => $post_id ) {
		$site_id = (int) $site_id;
		$post_id = (int) $post_id;
		if ( $site_id <= 0 || $post_id <= 0 ) {
			continue;
		}

		/* Verifica il post nel suo blog. */
		if ( function_exists( 'switch_to_blog' ) ) {
			switch_to_blog( $site_id );
			$hemme_switchato = function_exists( 'restore_current_blog' );
		}
		$post_valido = mee_lang_mlp_post_valido( $post_id );
		if ( $hemme_switchato ) {
			restore_current_blog();
			$hemme_switchato = false;
		}
		if ( ! $post_valido ) {
			continue;
		}

		if ( ! array_key_exists( $site_id, $mappa ) ) {
			continue;
		}

		if ( '' !== (string) $mappa[ $site_id ] ) {
			$codice = (string) $mappa[ $site_id ];
			if ( isset( $membri[ $codice ] ) ) {
				continue;
			}
			$membri[ $codice ] = array( 'id' => $post_id );
			continue;
		}

		/* Blog la cui lingua non riconosciamo: lo teniamo da parte. */
		if ( isset( $ignoti[ $site_id ] ) ) {
			continue;
		}
		$ignoti[ $site_id ] = array( 'id' => $post_id );
	}

	$membri = mee_lang_mlp_ordina_membri( $membri );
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
		'fonte'       => 'multilingualpress',
		'tipo'        => 'post',
		'chiave'      => 'multilingualpress:' . $source_site . ':' . $source_post,
		'base'        => $base,
		'membri'      => $membri,
		'non_mappati' => $ignoti,
	);
}

/**
 * I gruppi normalizzati, a blocchi.
 *
 * @param int $da     Posizione di partenza nella fonte (offset).
 * @param int $quanti Quanti gruppi leggere.
 * @return array
 */
function mee_lang_mlp_gruppi( $da = 0, $quanti = 50 ) {
	$da     = max( 0, (int) $da );
	$quanti = (int) $quanti;
	if ( $quanti <= 0 ) {
		return array();
	}

	$mappa      = mee_lang_mlp_mappa_lingue();
	$base_fonte = mee_lang_mlp_lingua_base();
	$founi      = array();
	$sorgenti   = mee_lang_mlp_sorgenti();

	$blocco = array_slice( $sorgenti, $da, $quanti );
	foreach ( $blocco as $sorgente ) {
		$gruppo = mee_lang_mlp_gruppo( $sorgente, $mappa, $base_fonte );
		if ( array() !== $gruppo ) {
			$founi[] = $gruppo;
		}
	}

	return $founi;
}

/**
 * Un giro su tutti i gruppi: quanti validi, quanti orfani, quanti post.
 *
 * @return array array( 'validi' => int, 'orfani' => int, 'post' => int, 'ignote_post' => int ).
 */
function mee_lang_mlp_statistiche_gruppi() {
	$mappa      = mee_lang_mlp_mappa_lingue();
	$base_fonte = mee_lang_mlp_lingua_base();
	$fuori      = array(
		'validi'      => 0,
		'orfani'      => 0,
		'post'        => 0,
		'ignote_post' => 0,
	);

	foreach ( mee_lang_mlp_sorgenti() as $sorgente ) {
		$gruppo = mee_lang_mlp_gruppo( $sorgente, $mappa, $base_fonte );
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
 * Quanti gruppi ha la fonte (tutte le coppie origine).
 *
 * @return int
 */
function mee_lang_mlp_quanti_gruppi() {
	return count( mee_lang_mlp_sorgenti() );
}

/**
 * Quanti gruppi si buttano perche' hanno meno di due post veri.
 *
 * @return int
 */
function mee_lang_mlp_quanti_orfani() {
	$statistiche = mee_lang_mlp_statistiche_gruppi();

	return (int) $statistiche['orfani'];
}

/**
 * Quanti post entrano davvero nell'import.
 *
 * @return int
 */
function mee_lang_mlp_quanti_post() {
	$statistiche = mee_lang_mlp_statistiche_gruppi();

	return (int) $statistiche['post'];
}

/**
 * Termin i e commenti: MultilingualPress non porta numeri qui.
 *
 * @return int
 */
function mee_lang_mlp_quanti_termini() {
	return 0;
}

/**
 * @return int
 */
function mee_lang_mlp_quanti_commenti() {
	return 0;
}

/**
 * Le stringhe tradotte: MultilingualPress non ne ha in questa forma.
 *
 * @param int $da     Posizione di partenza nella fonte (offset).
 * @param int $quanti Quante stringhe leggere.
 * @return array
 */
function mee_lang_mlp_stringhe( $da = 0, $quanti = 100 ) {
	unset( $da, $quanti );

	return array();
}

/**
 * Quante stringhe tradotte ha MultilingualPress: zero.
 *
 * @return int
 */
function mee_lang_mlp_quante_stringhe() {
	return 0;
}

/**
 * Il preventivo.
 *
 * @return array
 */
function mee_lang_mlp_dry_run() {
	$statistiche = mee_lang_mlp_statistiche_gruppi();

	return array(
		'lingue'      => mee_lang_mlp_lingue(),
		'base'        => mee_lang_mlp_lingua_base(),
		'gruppi'      => mee_lang_mlp_quanti_gruppi(),
		'orfani'      => (int) $statistiche['orfani'],
		'stringhe'    => 0,
		'termini'     => mee_lang_mlp_quanti_termini(),
		'commenti'    => mee_lang_mlp_quanti_commenti(),
		'post'        => (int) $statistiche['post'],
		'ignote'      => mee_lang_mlp_codici_ignoti(),
		'ignote_post' => (int) $statistiche['ignote_post'],
	);
}
