<?php
/**
 * Lettore di WPGlobus: estrae le varianti linguistiche dai contenuti dei post.
 *
 * Il lettore e' di sola lettura e non modifica il database.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Indica se WPGlobus e' disponibile. */
function mee_lang_wg_presente() {
    return class_exists( 'WPGlobus' ) || defined( 'WPGlobus::VERSION' );
}

/** Normalizza le lingue abilitate di WPGlobus. */
function mee_lang_wg_dati_lingue() {
    $dati = array();
    if ( ! mee_lang_wg_presente() || ! class_exists( 'WPGlobus' ) || ! method_exists( 'WPGlobus', 'Config' ) ) {
        return $dati;
    }
    $config = WPGlobus::Config();
    if ( is_object( $config ) && isset( $config->enabled_languages ) ) {
        $lingue = (array) $config->enabled_languages;
    } elseif ( is_array( $config ) && isset( $config['enabled_languages'] ) ) {
        $lingue = (array) $config['enabled_languages'];
    } else {
        $lingue = array();
    }
    foreach ( $lingue as $chiave => $valore ) {
        $meta   = is_object( $valore ) ? get_object_vars( $valore ) : (array) $valore;
        $codice = is_string( $chiave ) ? trim( $chiave ) : '';
        if ( '' === $codice && is_scalar( $valore ) ) {
            $codice = trim( (string) $valore );
        }
        foreach ( array( 'code', 'language_code', 'locale', 'language' ) as $campo ) {
            if ( '' === $codice && isset( $meta[ $campo ] ) && is_scalar( $meta[ $campo ] ) ) {
                $codice = trim( (string) $meta[ $campo ] );
            }
        }
        if ( '' === $codice ) {
            continue;
        }
        $nome = '';
        foreach ( array( 'name', 'language_name', 'native_name', 'english_name', 'label' ) as $campo ) {
            if ( isset( $meta[ $campo ] ) && is_scalar( $meta[ $campo ] ) ) {
                $nome = trim( (string) $meta[ $campo ] );
                break;
            }
        }
        if ( '' === $nome && is_scalar( $valore ) && ! is_int( $chiave ) ) {
            $nome = trim( (string) $valore );
        }
        $dati[ $codice ] = array(
            'nome'        => '' !== $nome ? $nome : $codice,
            'predefinita' => ! empty( $meta['is_default'] ) || ! empty( $meta['default'] ),
        );
    }
    return $dati;
}

/** Restituisce i codici delle lingue configurate. */
function mee_lang_wg_lingue() {
    if ( mee_lang_wg_presente() ) {
        return array_keys( mee_lang_wg_dati_lingue() );
    }
    $lingua = get_option( 'WPLANG' );
    // Senza il plugin non c'e' niente da leggere.
    return is_scalar( $lingua ) && '' !== trim( (string) $lingua )
        ? array( trim( (string) $lingua ) )
        : array();
}

/** Restituisce la lingua predefinita. */
function mee_lang_wg_lingua_base() {
    $dati = mee_lang_wg_dati_lingue();
    foreach ( $dati as $codice => $dato ) {
        if ( ! empty( $dato['predefinita'] ) ) {
            return $codice;
        }
    }
    $locale = get_locale();
    if ( is_string( $locale ) && isset( $dati[ $locale ] ) ) {
        return $locale;
    }
    if ( ! empty( $dati ) ) {
        $codici = array_keys( $dati );
        return (string) reset( $codici );
    }
    $lingua = get_option( 'WPLANG' );
    return is_scalar( $lingua ) ? trim( (string) $lingua ) : '';
}

/** Restituisce la mappa codice => nome. */
function mee_lang_wg_mappa_lingue() {
    $mappa = array();
    foreach ( mee_lang_wg_dati_lingue() as $codice => $dato ) {
        $mappa[ $codice ] = $dato['nome'];
    }
    if ( empty( $mappa ) && ! mee_lang_wg_presente() ) {
        $lingua = get_option( 'WPLANG' );
        if ( is_scalar( $lingua ) && '' !== trim( (string) $lingua ) ) {
            $mappa[ trim( (string) $lingua ) ] = trim( (string) $lingua );
        }
    }
    return $mappa;
}

/** WPGlobus non collega post alternativi. */
function mee_lang_wg_gruppi() { return array(); }
/** Numero di gruppi sempre zero. */
function mee_lang_wg_quanti_gruppi() { return 0; }
/** WPGlobus non produce gruppi orfani. */
function mee_lang_wg_orfani() { return array(); }
/** Numero di orfani sempre zero. */
function mee_lang_wg_quanti_orfani() { return 0; }

/** Applica il filtro verificato di WPGlobus. */
function mee_lang_wg_testo( $testo, $lingua ) {
    if ( ! class_exists( 'WPGlobus_Core' ) || ! method_exists( 'WPGlobus_Core', 'text_filter' ) ) {
        return null;
    }
    if ( ! defined( 'WPGlobus::RETURN_IN_DEFAULT_LANGUAGE' ) ) {
        return null;
    }
    $risultato = WPGlobus_Core::text_filter(
        (string) $testo,
        (string) $lingua,
        WPGlobus::RETURN_IN_DEFAULT_LANGUAGE
    );
    return is_scalar( $risultato ) ? (string) $risultato : null;
}

/** Recupera i post pubblicati da leggere. */
function mee_lang_wg_post_pubblicati( $limite = 0 ) {
    if ( ! class_exists( 'WP_Query' ) ) {
        return array();
    }
    $query = new WP_Query(
        array(
            'post_type'           => 'post',
            'post_status'         => 'publish',
            'posts_per_page'      => $limite > 0 ? (int) $limite : -1,
            'no_found_rows'       => true,
            'ignore_sticky_posts' => true,
        )
    );
    return isset( $query->posts ) && is_array( $query->posts ) ? $query->posts : array();
}

/** Estrae titolo e contenuto di un post per una lingua. */
function mee_lang_wg_record_post( $post, $lingua ) {
    if ( ! is_object( $post ) || ! method_exists( 'WPGlobus_Core', 'text_filter' ) ) {
        return array();
    }
    $base   = mee_lang_wg_lingua_base();
    $record = array();
    foreach ( array( 'post_title', 'post_content' ) as $campo ) {
        if ( ! isset( $post->$campo ) || '' === (string) $post->$campo ) {
            continue;
        }
        $traduzione = mee_lang_wg_testo( (string) $post->$campo, $lingua );
        if ( null === $traduzione || '' === $traduzione ) {
            continue;
        }
        $originale = $traduzione;
        if ( '' !== $base && $base !== $lingua ) {
            $originale = mee_lang_wg_testo( (string) $post->$campo, $base );
            $originale = null === $originale ? '' : $originale;
        }
        $record[] = array(
            'originale'  => $originale,
            'traduzione' => $traduzione,
            'lingua'     => $lingua,
        );
    }
    return $record;
}

/** Escusa un valore destinato all'output. */
function mee_lang_wg_esc( $testo ) {
    $testo = (string) $testo;
    return function_exists( 'esc_html' )
        ? esc_html( $testo )
        : htmlspecialchars( $testo, ENT_QUOTES, 'UTF-8' );
}

/** Restituisce le stringhe tradotte di una lingua. */
function mee_lang_wg_stringhe( $lingua, $limite = 100, $scarto = 0 ) {
    $limite = (int) $limite;
    $scarto = max( 0, (int) $scarto );
    if ( $limite <= 0 || ! is_scalar( $lingua ) ) {
        return array();
    }
    $lingua = trim( (string) $lingua );
    $record = array();
    $post   = mee_lang_wg_post_pubblicati( $limite + $scarto );
    foreach ( $post as $voce ) {
        $record = array_merge( $record, mee_lang_wg_record_post( $voce, $lingua ) );
        if ( count( $record ) >= $limite + $scarto ) {
            break;
        }
    }
    $record = array_slice( $record, $scarto, $limite );
    foreach ( $record as &$riga ) {
        $riga['originale']  = mee_lang_wg_esc( $riga['originale'] );
        $riga['traduzione'] = mee_lang_wg_esc( $riga['traduzione'] );
        $riga['lingua']     = mee_lang_wg_esc( $riga['lingua'] );
    }
    unset( $riga );
    return $record;
}

/** Conta le stringhe di una lingua. */
function mee_lang_wg_conta_lingua( $lingua ) {
    $conteggio = 0;
    foreach ( mee_lang_wg_post_pubblicati() as $post ) {
        $conteggio += count( mee_lang_wg_record_post( $post, $lingua ) );
    }
    return $conteggio;
}

/** Calcola un preventivo con i conteggi per lingua. */
function mee_lang_wg_dry_run() {
    $per_lingua = array();
    $totale     = 0;
    foreach ( mee_lang_wg_lingue() as $lingua ) {
        $conteggio = mee_lang_wg_conta_lingua( $lingua );
        $per_lingua[ $lingua ] = array( 'totale' => $conteggio );
        $totale += $conteggio;
    }
    return array(
        'lingue'      => count( $per_lingua ),
        'base'        => mee_lang_wg_lingua_base(),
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

/** Conta tutte le stringhe presenti nelle lingue. */
function mee_lang_wg_quante_stringhe() {
    $stato = mee_lang_wg_dry_run();
    return (int) $stato['stringhe'];
}
