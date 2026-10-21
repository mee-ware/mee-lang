<?php
/**
 * Lettore per qTranslate-X e successori.
 * Le traduzioni vengono lette dai post pubblicati senza modificarli.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Indica se qTranslate-X e' disponibile. */
function mee_lang_qtx_presente() {
    return function_exists( 'qtranxf_split' ) || function_exists( 'qtranxf_use' );
}

/** Restituisce le lingue abilitate nella configurazione qTranslate. */
function mee_lang_qtx_lingue() {
    global $q_config;

    // Senza il plugin la configurazione non esiste, quindi non c'e' nulla da leggere.
    if ( ! isset( $q_config['enabled_languages'] ) ) {
        return array();
    }
    $abilitate = (array) $q_config['enabled_languages'];
    $lingue    = array();
    foreach ( $abilitate as $lingua ) {
        if ( ! is_scalar( $lingua ) ) {
            continue;
        }
        $lingua = trim( (string) $lingua );
        if ( '' !== $lingua && ! in_array( $lingua, $lingue, true ) ) {
            $lingue[] = $lingua;
        }
    }
    return $lingue;
}

/** Restituisce la lingua predefinita. */
function mee_lang_qtx_lingua_base() {
    global $q_config;
    if ( isset( $q_config['default_language'] ) && is_scalar( $q_config['default_language'] ) ) {
        $base = trim( (string) $q_config['default_language'] );
        if ( '' !== $base ) {
            return $base;
        }
    }
    $lingue = mee_lang_qtx_lingue();
    return ! empty( $lingue ) ? (string) reset( $lingue ) : '';
}

/** Restituisce la mappa codice => nome della lingua. */
function mee_lang_qtx_mappa_lingue() {
    global $q_config;
    $nomi = isset( $q_config['language_name'] ) ? $q_config['language_name'] : array();
    $nomi = is_array( $nomi ) ? $nomi : array();
    $mappa = array();
    foreach ( mee_lang_qtx_lingue() as $lingua ) {
        $nome = isset( $nomi[ $lingua ] ) && is_scalar( $nomi[ $lingua ] )
            ? trim( (string) $nomi[ $lingua ] )
            : '';
        $mappa[ $lingua ] = '' !== $nome ? $nome : $lingua;
    }
    return $mappa;
}

/** qTranslate non collega post alternativi. */
function mee_lang_qtx_gruppi() {
    return array();
}

/** Il numero di gruppi e' sempre zero. */
function mee_lang_qtx_quanti_gruppi() {
    return 0;
}

/** qTranslate non produce gruppi orfani. */
function mee_lang_qtx_orfani() {
    return array();
}

/** Il numero di orfani e' sempre zero. */
function mee_lang_qtx_quanti_orfani() {
    return 0;
}

/** Estrae le versioni linguistiche presenti in un testo. */
function mee_lang_qtx_estrai_testo( $testo, $lingue, $base ) {
    $testo = (string) $testo;
    if ( '' === trim( $testo ) ) {
        return array();
    }
    $ha_split = function_exists( 'qtranxf_split' );
    $parti    = array();
    if ( $ha_split ) {
        $divise = qtranxf_split( $testo );
        if ( is_array( $divise ) ) {
            $parti = $divise;
        }
    }
    if ( '' === $base && ! empty( $lingue ) ) {
        $base = (string) $lingue[0];
    }
    $originale = '';
    if ( array_key_exists( $base, $parti ) && is_scalar( $parti[ $base ] ) ) {
        $originale = (string) $parti[ $base ];
    } elseif ( function_exists( 'qtranxf_use' ) ) {
        $candidato = qtranxf_use( $base, $testo );
        if ( is_scalar( $candidato ) ) {
            $originale = (string) $candidato;
        }
    } elseif ( ! empty( $parti ) ) {
        $primo = reset( $parti );
        if ( is_scalar( $primo ) ) {
            $originale = (string) $primo;
        }
    }
    $record = array();
    if ( $ha_split ) {
        foreach ( $parti as $lingua => $traduzione ) {
            $codice = (string) $lingua;
            if ( ! is_scalar( $traduzione ) || ! in_array( $codice, $lingue, true ) ) {
                continue;
            }
            $traduzione = (string) $traduzione;
            if ( '' === trim( $traduzione ) ) {
                continue;
            }
            $record[] = array( 'originale' => $originale, 'traduzione' => $traduzione, 'lingua' => $codice );
        }
    } elseif ( function_exists( 'qtranxf_use' ) ) {
        foreach ( $lingue as $lingua ) {
            $traduzione = qtranxf_use( $lingua, $testo );
            if ( ! is_scalar( $traduzione ) ) {
                continue;
            }
            $traduzione = (string) $traduzione;
            if ( '' === trim( $traduzione ) ) {
                continue;
            }
            $record[] = array( 'originale' => $originale, 'traduzione' => $traduzione, 'lingua' => (string) $lingua );
        }
    }
    return $record;
}

/** Legge titoli e contenuti dei post pubblicati. */
function mee_lang_qtx_raccogli( $lingue, $base, $limite = 0 ) {
    if ( ! mee_lang_qtx_presente() || empty( $lingue ) || ! class_exists( 'WP_Query' ) ) {
        return array();
    }
    $query = new WP_Query( array(
        'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => -1,
        'no_found_rows' => true, 'ignore_sticky_posts' => true,
        'update_post_meta_cache' => false, 'update_post_term_cache' => false,
    ) );
    $record = array();
    foreach ( (array) $query->posts as $post ) {
        if ( ! is_object( $post ) ) {
            continue;
        }
        $titolo = isset( $post->post_title ) ? (string) $post->post_title : '';
        $testi  = array(
            $titolo,
            isset( $post->post_content ) ? (string) $post->post_content : '',
        );
        foreach ( $testi as $testo ) {
            $record = array_merge( $record, mee_lang_qtx_estrai_testo( $testo, $lingue, $base ) );
            if ( $limite > 0 && count( $record ) >= $limite ) {
                break;
            }
        }
        if ( $limite > 0 && count( $record ) >= $limite ) {
            break;
        }
    }
    return $record;
}

/** Conta tutte le versioni linguistiche presenti nei post. */
function mee_lang_qtx_quante_stringhe() {
    if ( ! mee_lang_qtx_presente() ) {
        return 0;
    }
    $lingue = mee_lang_qtx_lingue();
    if ( empty( $lingue ) ) {
        return 0;
    }
    return count( mee_lang_qtx_raccogli( $lingue, mee_lang_qtx_lingua_base() ) );
}

/** Restituisce le stringhe tradotte di una lingua. */
function mee_lang_qtx_stringhe( $lingua, $limite = 100, $scarto = 0 ) {
    $limite = (int) $limite;
    $scarto = max( 0, (int) $scarto );
    if ( $limite <= 0 || ! mee_lang_qtx_presente() ) {
        return array();
    }
    $lingua = (string) $lingua;
    $lingue = mee_lang_qtx_lingue();
    if ( ! in_array( $lingua, $lingue, true ) ) {
        return array();
    }
    $record = mee_lang_qtx_raccogli(
        array( $lingua ),
        mee_lang_qtx_lingua_base(),
        $scarto + $limite
    );
    return array_slice( $record, $scarto, $limite );
}

/** Calcola un preventivo con i conteggi per lingua. */
function mee_lang_qtx_dry_run() {
    $lingue = mee_lang_qtx_lingue();
    $base   = mee_lang_qtx_lingua_base();
    $per    = array();
    foreach ( $lingue as $lingua ) {
        $per[ $lingua ] = array( 'totale' => 0 );
    }
    $record = mee_lang_qtx_raccogli( $lingue, $base );
    foreach ( $record as $riga ) {
        if ( isset( $per[ $riga['lingua'] ] ) ) {
            $per[ $riga['lingua'] ]['totale']++;
        }
    }
    return array(
        'lingue' => count( $lingue ), 'base' => $base, 'gruppi' => 0, 'orfani' => 0,
        'stringhe' => count( $record ), 'termini' => 0, 'commenti' => 0, 'post' => 0,
        'ignote' => 0, 'ignote_post' => 0, 'per_lingua' => $per,
    );
}
