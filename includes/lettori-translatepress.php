<?php
if ( ! function_exists( 'mee_lang_lingua_traduzione' ) ) {
	require_once __DIR__ . '/lingue.php';
}
/**
 * Lettore di TranslatePress: legge i dati senza modificare la fonte.
 *
 * Le query usano sempre $wpdb->prepare e controllano prima le tabelle.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Indica se TranslatePress e' presente nel sito. */
function mee_lang_tp_presente() {
    $opzione = get_option( 'trp_settings', null );

    return ( null !== $opzione ) || class_exists( 'TRP_Translate_Press' );
}
/** Restituisce le impostazioni di TranslatePress. */
function mee_lang_tp_impostazioni() {
    $impostazioni = get_option( 'trp_settings', array() );

    return is_array( $impostazioni ) ? $impostazioni : array();
}
/** Restituisce i codici delle lingue configurate. */
function mee_lang_tp_lingue() {
    $impostazioni = mee_lang_tp_impostazioni();
    $base         = mee_lang_tp_lingua_base();
    $disponibili  = isset( $impostazioni['translation-languages'] ) ? (array) $impostazioni['translation-languages'] : array();

    if ( empty( $base ) || empty( $disponibili ) ) {
        return array();
    }

    // Recupera la scelta dell'utente o la lingua di traduzione corrente
    $scelta = trim( (string) get_option( 'mee_lang_tp_lingua_sorgente', '' ) );
    if ( empty( $scelta ) ) {
        $target = mee_lang_lingua_traduzione();
        foreach ( $disponibili as $codice ) {
            if ( mee_lang_tp_codice_nostro( $codice ) === $target ) {
                $scelta = $codice;
                break;
            }
        }
    }

    // Se la scelta non e' tra le lingue disponibili, torna solo la base
    if ( ! in_array( $scelta, $disponibili, true ) ) {
        return array( $base );
    }

    // Ritorna base e scelta, senza duplicati
    return array_unique( array( $base, $scelta ) );
}

/** Restituisce la lingua predefinita. */
function mee_lang_tp_lingua_base() {
    $impostazioni = mee_lang_tp_impostazioni();

    return isset( $impostazioni['default-language'] ) && is_scalar( $impostazioni['default-language'] )
        ? trim( (string) $impostazioni['default-language'] )
        : '';
}
/** Il codice mee-lang di una lingua di TranslatePress (it_IT diventa it); vuoto se non la conosciamo. */
function mee_lang_tp_codice_nostro( $codice ) {
    if ( function_exists( 'mee_lang_lettori_codice_da_locale' ) ) {
        return mee_lang_lettori_codice_da_locale( $codice );
    }

    return '';
}
/** Restituisce la mappa codice TranslatePress => codice mee-lang (vuoto se la lingua non la conosciamo). */
function mee_lang_tp_mappa_lingue() {
    $mappa = array();
    foreach ( mee_lang_tp_lingue() as $codice ) {
        $mappa[ $codice ] = mee_lang_tp_codice_nostro( $codice );
    }

    return $mappa;
}
/** Vecchia mappa codice => nome, tenuta per chi la usa. */
function mee_lang_tp_mappa_nomi() {
    $impostazioni = mee_lang_tp_impostazioni();
    $nomi        = isset( $impostazioni['translation-languages'] ) ? $impostazioni['translation-languages'] : array();
    $slug        = isset( $impostazioni['url-slugs'] ) ? $impostazioni['url-slugs'] : array();
    $nomi        = is_array( $nomi ) ? $nomi : array();
    $slug        = is_array( $slug ) ? $slug : array();
    $mappa       = array();
    foreach ( $nomi as $codice => $nome ) {
        if ( is_int( $codice ) ) {
            $codice = is_string( $nome ) ? $nome : '';
            $nome   = '';
        }
        $codice = trim( (string) $codice );
        if ( '' === $codice ) {
            continue;
        }
        $valore_slug = isset( $slug[ $codice ] ) && is_scalar( $slug[ $codice ] )
            ? trim( (string) $slug[ $codice ] )
            : '';
        $etichetta = '' !== $valore_slug ? $valore_slug : trim( (string) $nome );
        $mappa[ $codice ] = '' !== $etichetta ? $etichetta : $codice;
    }
    if ( empty( $mappa ) ) {
        foreach ( $slug as $codice => $valore ) {
            $mappa[ (string) $codice ] = (string) $valore;
        }
    }

    return $mappa;
}

/** Rende un codice linguistico sicuro per un nome di tabella. */
function mee_lang_tp_sanifica_codice( $codice ) {
    $codice = trim( (string) $codice );

    return preg_match( '/\A[A-Za-z0-9_-]+\z/', $codice ) ? $codice : '';
}
/** Risolve un eventuale slug nel locale della lingua. */
function mee_lang_tp_codice_tabella( $lingua ) {
    $impostazioni = mee_lang_tp_impostazioni();
    $nomi        = isset( $impostazioni['translation-languages'] ) ? $impostazioni['translation-languages'] : array();
    $slug        = isset( $impostazioni['url-slugs'] ) ? $impostazioni['url-slugs'] : array();
    $nomi        = is_array( $nomi ) ? $nomi : array();
    $slug        = is_array( $slug ) ? $slug : array();
    $lingua      = trim( (string) $lingua );
    if ( array_key_exists( $lingua, $nomi ) ) {
        return (string) $lingua;
    }
    foreach ( $slug as $codice => $valore ) {
        if ( (string) $valore === $lingua ) {
            return (string) $codice;
        }
    }

    return $lingua;
}
/** Verifica se una tabella esiste senza eseguire query sui dati. */
function mee_lang_tp_tabella_esiste( $tabella ) {
    global $wpdb;
    if ( ! isset( $wpdb ) || ! is_object( $wpdb ) || ! method_exists( $wpdb, 'get_var' ) ) {
        return false;
    }
    $pattern = method_exists( $wpdb, 'esc_like' )
        ? $wpdb->esc_like( $tabella )
        : addcslashes( $tabella, '_%\\' );
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- reading tables of another plugin during import
    $trovata = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $pattern ) );
    if ( true === $trovata ) {
        return true;
    }

    return is_string( $trovata ) && 0 === strcasecmp( $trovata, $tabella );
}
/** Prepara i nomi delle tabelle di una lingua. */
function mee_lang_tp_tabelle_lingua( $lingua ) {
    global $wpdb;
    $codice = mee_lang_tp_sanifica_codice( mee_lang_tp_codice_tabella( $lingua ) );
    $base   = mee_lang_tp_sanifica_codice( mee_lang_tp_lingua_base() );
    if ( '' === $codice || '' === $base || ! isset( $wpdb ) || ! is_object( $wpdb ) ) {
        return array();
    }
    $prefisso = (string) $wpdb->prefix;

    /* TranslatePress scrive i nomi delle tabelle SEMPRE in minuscolo e con la lingua
       di partenza davanti: wp_trp_dictionary_en_us_it_it, wp_trp_gettext_it_it
       (verificato su TranslatePress 3.3.8). Con le maiuscole e l'ordine inverso su
       MySQL/Linux non si trovava nessuna tabella e l'import portava 0 stringhe. */
    return array(
        'codice'     => $codice,
        'dizionario' => $prefisso . 'trp_dictionary_' . strtolower( $base ) . '_' . strtolower( $codice ),
        'gettext'    => $prefisso . 'trp_gettext_' . strtolower( $codice ),
        'originali'  => $prefisso . 'trp_gettext_original_strings',
    );
}

/** Conta le stringhe tradotte di una lingua. */
function mee_lang_tp_conta_lingua( $lingua ) {
    global $wpdb;
    $tabelle = mee_lang_tp_tabelle_lingua( $lingua );
    if ( empty( $tabelle ) ) {
        return array( 0, 0 );
    }
    $dizionario = 0;
    $gettext    = 0;
    if ( mee_lang_tp_tabella_esiste( $tabelle['dizionario'] ) ) {
        $query = $wpdb->prepare(
            "SELECT COUNT(*) FROM `{$tabelle['dizionario']}` WHERE `status` != %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- table name built from $wpdb->prefix
            0
        );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- nome di tabella da $wpdb->prefix, nessun valore esterno nella query
        $dizionario = (int) $wpdb->get_var( $query );
    }
    if ( mee_lang_tp_tabella_esiste( $tabelle['gettext'] ) && mee_lang_tp_tabella_esiste( $tabelle['originali'] ) ) {
        $query = $wpdb->prepare(
            "SELECT COUNT(*) FROM `{$tabelle['gettext']}` AS g INNER JOIN `{$tabelle['originali']}` AS o ON o.id = g.original_id WHERE g.`translated` != %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- table name built from $wpdb->prefix
            ''
        );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- nome di tabella da $wpdb->prefix, nessun valore esterno nella query
        $gettext = (int) $wpdb->get_var( $query );
    }

    return array( $dizionario, $gettext );
}
/** Conta tutte le stringhe tradotte presenti nelle lingue. */
function mee_lang_tp_quante_stringhe() {
    $totale = 0;
    foreach ( mee_lang_tp_lingue() as $lingua ) {
        if ( $lingua === mee_lang_tp_lingua_base() ) {
            continue;
        }
        $conteggio = mee_lang_tp_conta_lingua( $lingua );
        $totale   += (int) $conteggio[0] + (int) $conteggio[1];
    }

    return $totale;
}
/** TranslatePress non collega post alternativi. */
function mee_lang_tp_gruppi() {
    return array();
}
/** Numero di gruppi sempre zero. */
function mee_lang_tp_quanti_gruppi() {
    return 0;
}
/** TranslatePress non produce gruppi orfani. */
function mee_lang_tp_orfani() {
    return array();
}
/** Numero di orfani sempre zero. */
function mee_lang_tp_quanti_orfani() {
    return 0;
}
/**
 * Le stringhe tradotte di TUTTE le lingue, come le vuole il motore dell'import:
 * ($da, $quanti) con $da = posizione di partenza, lingua dopo lingua (la lingua
 * di partenza non ha tabelle sue e si salta). Prima la funzione prendeva
 * (lingua, limite, scarto): il motore la chiamava con (0, 100) e non leggeva niente.
 */
function mee_lang_tp_stringhe( $da = 0, $quanti = 100 ) {
    $da     = max( 0, (int) $da );
    $quanti = (int) $quanti;
    $base   = mee_lang_tp_lingua_base();
    $fuori  = array();
    foreach ( mee_lang_tp_lingue() as $lingua ) {
        if ( $quanti <= 0 ) {
            break;
        }
        if ( $lingua === $base ) {
            continue;
        }
        $conteggio = mee_lang_tp_conta_lingua( $lingua );
        $totale    = (int) $conteggio[0] + (int) $conteggio[1];
        if ( $da >= $totale ) {
            $da -= $totale;
            continue;
        }
        $pezzo  = mee_lang_tp_stringhe_lingua( $lingua, $quanti, $da );
        $fuori  = array_merge( $fuori, $pezzo );
        $quanti -= count( $pezzo );
        $da      = 0;
    }

    return $fuori;
}
/** Restituisce stringhe tradotte del dizionario e di gettext di UNA lingua. */
function mee_lang_tp_stringhe_lingua( $lingua, $limite = 100, $scarto = 0 ) {
    global $wpdb;
    $limite  = (int) $limite;
    $scarto  = max( 0, (int) $scarto );
    $tabelle = mee_lang_tp_tabelle_lingua( $lingua );
    if ( $limite <= 0 || empty( $tabelle ) ) {
        return array();
    }
    $fonti     = array();
    $parametri = array();
    if ( mee_lang_tp_tabella_esiste( $tabelle['dizionario'] ) ) {
        $fonti[] = "SELECT `original` AS `originale`, `translated` AS `traduzione`, 'dizionario' AS `origine`, `id` AS `riga` FROM `{$tabelle['dizionario']}` WHERE `status` != %d";
        $parametri[] = 0;
    }
    if ( mee_lang_tp_tabella_esiste( $tabelle['gettext'] ) && mee_lang_tp_tabella_esiste( $tabelle['originali'] ) ) {
        $fonti[] = "SELECT o.`original` AS `originale`, g.`translated` AS `traduzione`, 'gettext' AS `origine`, g.`id` AS `riga` FROM `{$tabelle['gettext']}` AS g INNER JOIN `{$tabelle['originali']}` AS o ON o.id = g.original_id WHERE g.`translated` != %s";
        $parametri[] = '';
    }
    if ( empty( $fonti ) ) {
        return array();
    }
    $sql = implode( ' UNION ALL ', $fonti ) . ' ORDER BY `origine`, `riga` LIMIT %d OFFSET %d';
    $parametri[] = $limite;
    $parametri[] = $scarto;
    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- nome di tabella da $wpdb->prefix, nessun valore esterno nella query
    $risultati = $wpdb->get_results( $wpdb->prepare( $sql, ...$parametri ) );
    $fuori     = array();
    foreach ( (array) $risultati as $riga ) {
        $riga = (array) $riga;
        /* La forma che l'import si aspetta (la stessa di WPML): originale, tradotto
           e le due lingue coi codici di TranslatePress (le mappa il motore dell'import). */
        $fuori[] = array(
            'originale' => isset( $riga['originale'] ) ? (string) $riga['originale'] : '',
            'tradotto'  => isset( $riga['traduzione'] ) ? (string) $riga['traduzione'] : '',
            'lingua_da' => mee_lang_tp_lingua_base(),
            'lingua_a'  => $tabelle['codice'],
        );
    }

    return $fuori;
}
/** Calcola un preventivo con i conteggi per lingua. */
function mee_lang_tp_dry_run() {
    $per_lingua = array();
    $totale     = 0;
    foreach ( mee_lang_tp_lingue() as $lingua ) {
        if ( $lingua === mee_lang_tp_lingua_base() ) {
            continue;
        }
        $conteggio = mee_lang_tp_conta_lingua( $lingua );
        $per_lingua[ $lingua ] = array(
            'dizionario' => (int) $conteggio[0],
            'gettext'    => (int) $conteggio[1],
            'totale'     => (int) $conteggio[0] + (int) $conteggio[1],
        );
        $totale += (int) $conteggio[0] + (int) $conteggio[1];
    }

    return array(
        'lingue'      => array_keys( $per_lingua ),
        'base'        => mee_lang_tp_lingua_base(),
        'gruppi'      => 0,
        'orfani'      => 0,
        'stringhe'    => $totale,
        'termini'     => 0,
        'commenti'    => 0,
        'post'        => 0,
        'ignote'      => array_keys( array_filter( mee_lang_tp_mappa_lingue(), function ( $v ) { return '' === $v; } ) ),
        'ignote_post' => 0,
        'per_lingua'  => $per_lingua,
    );
}
