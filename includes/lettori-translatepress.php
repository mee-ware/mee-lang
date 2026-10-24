<?php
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
    $lingue      = isset( $impostazioni['translation-languages'] ) ? $impostazioni['translation-languages'] : array();
    $lingue      = is_array( $lingue ) ? $lingue : array();
    $fuori       = array();
    foreach ( $lingue as $chiave => $valore ) {
        $codice = is_int( $chiave ) ? $valore : $chiave;
        if ( is_string( $codice ) && '' !== trim( $codice ) ) {
            $fuori[ trim( $codice ) ] = true;
        }
    }

    return array_keys( $fuori );
}
/** Restituisce la lingua predefinita. */
function mee_lang_tp_lingua_base() {
    $impostazioni = mee_lang_tp_impostazioni();

    return isset( $impostazioni['default-language'] ) && is_scalar( $impostazioni['default-language'] )
        ? trim( (string) $impostazioni['default-language'] )
        : '';
}
/** Restituisce la mappa codice => nome, preferendo lo slug pubblico. */
function mee_lang_tp_mappa_lingue() {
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

    return array(
        'codice'     => $codice,
        'dizionario' => $prefisso . 'trp_dictionary_' . $codice . '_' . $base,
        'gettext'    => $prefisso . 'trp_gettext_' . $codice,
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
            "SELECT COUNT(*) FROM `{$tabelle['dizionario']}` WHERE `status` != %d",
            0
        );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- nome di tabella da $wpdb->prefix, nessun valore esterno nella query
        $dizionario = (int) $wpdb->get_var( $query );
    }
    if ( mee_lang_tp_tabella_esiste( $tabelle['gettext'] ) && mee_lang_tp_tabella_esiste( $tabelle['originali'] ) ) {
        $query = $wpdb->prepare(
            "SELECT COUNT(*) FROM `{$tabelle['gettext']}` AS g INNER JOIN `{$tabelle['originali']}` AS o ON o.id = g.original_id WHERE g.translated_string != %s",
            ''
        );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- nome di tabella da $wpdb->prefix, nessun valore esterno nella query
        $gettext = (int) $wpdb->get_var( $query );
    }

    return array( $dizionario, $gettext );
}
/** Conta tutte le stringhe tradotte presenti nelle lingue. */
function mee_lang_tp_quante_stringhe() {
    $totale = 0;
    foreach ( mee_lang_tp_lingue() as $lingua ) {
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
/** Restituisce stringhe tradotte del dizionario e di gettext. */
function mee_lang_tp_stringhe( $lingua, $limite = 100, $scarto = 0 ) {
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
        $fonti[] = "SELECT o.`original` AS `originale`, g.`translated_string` AS `traduzione`, 'gettext' AS `origine`, g.`id` AS `riga` FROM `{$tabelle['gettext']}` AS g INNER JOIN `{$tabelles['originali']}` AS o ON o.id = g.original_id WHERE g.translated_string != %s";
        $parametri[] = '';
    }
    if ( empty( $fonti ) ) {
        return array();
    }
    $sql = implode( ' UNION ALL ', $fonti ) . ' ORDER BY `origine`, `riga` LIMIT %d OFFSET %d';
    $parametri[] = $limite;
    $parametri[] = $scarto;
    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- nome di tabella da $wpdb->prefix, nessun valore esterno nella query
    $risultati = $wpdb->get_results( $wpdb->prepare( $sql, ...$parametri ) );
    $fuori     = array();
    foreach ( (array) $risultati as $riga ) {
        $riga = (array) $riga;
        $fuori[] = array(
            'originale'  => isset( $riga['originale'] ) ? (string) $riga['originale'] : '',
            'traduzione' => isset( $riga['traduzione'] ) ? (string) $riga['traduzione'] : '',
            'lingua'     => $tabelle['codice'],
        );
    }

    return $fuori;
}
/** Calcola un preventivo con i conteggi per lingua. */
function mee_lang_tp_dry_run() {
    $per_lingua = array();
    $totale     = 0;
    foreach ( mee_lang_tp_lingue() as $lingua ) {
        $conteggio = mee_lang_tp_conta_lingua( $lingua );
        $per_lingua[ $lingua ] = array(
            'dizionario' => (int) $conteggio[0],
            'gettext'    => (int) $conteggio[1],
            'totale'     => (int) $conteggio[0] + (int) $conteggio[1],
        );
        $totale += (int) $conteggio[0] + (int) $conteggio[1];
    }

    return array(
        'lingue'      => count( $per_lingua ),
        'base'        => mee_lang_tp_lingua_base(),
        'gruppi'      => 0,
        'orfani'      => 0,
        'stringhe'    => $totale,
        'termini'     => 0,
        'commenti'    => 0,
        'post'        => 0,
        'ignote'      => 0,
        'ignote_post' => 0,
        'per_lingua'  => $per_lingua,
    );
}
