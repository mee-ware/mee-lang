<?php
if ( ! function_exists( 'mee_lang_lingua_traduzione' ) ) {
	require_once __DIR__ . '/lingue.php';
}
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

/** Helper: trova il codice lingua WPGlobus che corrisponde al codice mee-lang fornito. */
function mee_lang_wg_trova_codice_da_nostro( $codice_nostro ) {
    $dati = mee_lang_wg_dati_lingue_raw();
    foreach ( $dati as $codice_wg => $meta ) {
        if ( mee_lang_wg_codice_nostro( $codice_wg ) === $codice_nostro ) {
            return $codice_wg;
        }
    }
    return '';
}

/** Normalizza le lingue abilitate di WPGlobus (raw). */
function mee_lang_wg_dati_lingue_raw() {
    $dati = array();
    if ( ! mee_lang_wg_presente() || ! class_exists( 'WPGlobus' ) || ! method_exists( 'WPGlobus', 'Config' ) ) {
        return $dati;
    }
    $config = WPGlobus::Config();
    $lingue = ( is_object( $config ) && isset( $config->enabled_languages ) ) ? (array) $config->enabled_languages : ( ( is_array( $config ) && isset( $config['enabled_languages'] ) ) ? (array) $config['enabled_languages'] : array() );
    
    foreach ( $lingue as $chiave => $valore ) {
        $meta   = is_object( $valore ) ? get_object_vars( $valore ) : (array) $valore;
        $codice = is_string( $chiave ) ? trim( $chiave ) : '';
        if ( '' === $codice && is_scalar( $valore ) ) { $codice = trim( (string) $valore ); }
        foreach ( array( 'code', 'language_code', 'locale', 'language' ) as $campo ) {
            if ( '' === $codice && isset( $meta[ $campo ] ) && is_scalar( $meta[ $campo ] ) ) { $codice = trim( (string) $meta[ $campo ] ); }
        }
        if ( '' === $codice ) continue;
        $dati[ $codice ] = $meta;
    }
    return $dati;
}

/** Normalizza le lingue abilitate di WPGlobus. */
function mee_lang_wg_dati_lingue() {
    $dati = array();
    $raw  = mee_lang_wg_dati_lingue_raw();
    $coppia = mee_lang_import_coppia( 'wpglobus', array( 'seconda' => mee_lang_lingua_traduzione() ) );
    $ammesse = array( $coppia['base'], $coppia['seconda'] );

    foreach ( $raw as $codice => $meta ) {
        $codice_nostro = mee_lang_wg_codice_nostro( $codice );
        $fonte_corta = strtolower( substr( $codice, 0, 2 ) );
        if ( ! in_array( $codice_nostro, $ammesse, true ) && ! ( '' === $codice_nostro && in_array( $fonte_corta, $ammesse, true ) ) ) {
            continue;
        }
        $nome = '';
        foreach ( array( 'name', 'language_name', 'native_name', 'english_name', 'label' ) as $campo ) {
            if ( isset( $meta[ $campo ] ) && is_scalar( $meta[ $campo ] ) ) { $nome = trim( (string) $meta[ $campo ] ); break; }
        }
        $dati[ $codice ] = array(
            'nome'        => '' !== $nome ? $nome : $codice,
            'predefinita' => ! empty( $meta['is_default'] ) || ! empty( $meta['default'] ),
        );
    }
    return $dati;
}

/** Restituisce i codici delle lingue configurate (massimo due). */
function mee_lang_wg_lingue() {
    if ( mee_lang_wg_presente() ) {
        $base = mee_lang_wg_lingua_base();
        $sorgente_scelta = trim( (string) get_option( 'mee_lang_wg_lingua_sorgente', '' ) );
        
        // Se l'utente ha scelto una sorgente, cerchiamo quella
        $codice_sorgente = ! empty( $sorgente_scelta ) ? mee_lang_wg_trova_codice_da_nostro( $sorgente_scelta ) : '';
        
        // Se vuota, cerchiamo quella che corrisponde alla lingua di traduzione
        if ( empty( $codice_sorgente ) ) {
            $codice_sorgente = mee_lang_wg_trova_codice_da_nostro( mee_lang_lingua_traduzione() );
        }

        $risultato = array();
        if ( ! empty( $base ) ) $risultato[] = $base;
        if ( ! empty( $codice_sorgente ) && $codice_sorgente !== $base ) $risultato[] = $codice_sorgente;
        
        return array_unique( $risultato );
    }
    $lingua = get_option( 'WPLANG' );
    return is_scalar( $lingua ) && '' !== trim( (string) $lingua ) ? array( trim( (string) $lingua ) ) : array();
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

/** Restituisce la mappa codice WPGlobus => codice mee-lang (vuoto se la lingua non la conosciamo). */
function mee_lang_wg_mappa_lingue() {
    return mee_lang_wg_mappa_codici();
}

/** WPGlobus non collega post alternativi. */
function mee_lang_wg_gruppi() { return array(); }
/** Numero di gruppi sempre zero. */
function mee_lang_wg_quanti_gruppi() { return 0; }
/** WPGlobus non produce gruppi orfani. */
function mee_lang_wg_orfani() { return array(); }
/** Numero di orfani sempre zero. */
function mee_lang_wg_quanti_orfani() { return 0; }

/**
 * Il testo di un campo in UNA lingua, con l'API di WPGlobus
 */
function mee_lang_wg_testo( $testo, $lingua ) {
    if ( ! class_exists( 'WPGlobus_Core' ) || ! method_exists( 'WPGlobus_Core', 'extract_text' ) ) {
        return null;
    }
    $risultato = WPGlobus_Core::extract_text( (string) $testo, (string) $lingua );

    return is_scalar( $risultato ) ? trim( (string) $risultato ) : null;
}

/** Il codice mee-lang di una lingua di WPGlobus (it, es...); vuoto se non la conosciamo. */
function mee_lang_wg_codice_nostro( $codice ) {
    return function_exists( 'mee_lang_lettori_codice_nostro' ) ? mee_lang_lettori_codice_nostro( $codice ) : '';
}

/** Restituisce la mappa codice WPGlobus => codice mee-lang (vuoto se la lingua non la conosciamo). */
function mee_lang_wg_mappa_codici() {
    $mappa = array();
    foreach ( mee_lang_wg_lingue() as $lingua ) {
        $mappa[ $lingua ] = mee_lang_wg_codice_nostro( $lingua );
    }

    return $mappa;
}

/**
 * Tutte le coppie originale/traduzione dei contenuti PUBBLICATI.
 */
function mee_lang_wg_raccogli() {
    if ( ! mee_lang_wg_presente() || ! function_exists( 'mee_lang_lettori_contenuti_pubblicati' ) ) {
        return array();
    }
    $base   = mee_lang_wg_lingua_base();
    $record = array();
    foreach ( mee_lang_wg_lingue() as $lingua ) {
        if ( $lingua === $base ) {
            continue;
        }
        foreach ( mee_lang_lettori_contenuti_pubblicati() as $post ) {
            if ( ! is_object( $post ) ) {
                continue;
            }
            foreach ( array( 'post_title', 'post_content', 'post_excerpt' ) as $campo ) {
                $testo = isset( $post->$campo ) ? (string) $post->$campo : '';
                if ( '' === trim( $testo ) || ! mee_lang_lettori_ha_marcatori( $testo ) ) {
                    continue;
                }
                $originale  = mee_lang_wg_testo( $testo, $base );
                $traduzione = mee_lang_wg_testo( $testo, $lingua );
                if ( null === $originale || null === $traduzione ) {
                    continue;
                }
                foreach ( mee_lang_lettori_coppie( $originale, $traduzione ) as $coppia ) {
                    $record[] = array(
                        'originale' => $coppia['originale'],
                        'tradotto'  => $coppia['tradotto'],
                        'lingua_da' => $base,
                        'lingua_a'  => $lingua,
                    );
                }
            }
        }
    }

    return $record;
}

/**
 * Le stringhe tradotte nella forma del motore dell'import.
 */
function mee_lang_wg_stringhe( $da = 0, $quanti = 100 ) {
    $da     = max( 0, (int) $da );
    $quanti = (int) $quanti;
    if ( $quanti <= 0 ) {
        return array();
    }

    return array_slice( mee_lang_wg_raccogli(), $da, $quanti );
}

/** Calcola un preventivo con i conteggi per lingua. */
function mee_lang_wg_dry_run() {
    $base       = mee_lang_wg_lingua_base();
    $per_lingua = array();
    foreach ( mee_lang_wg_lingue() as $lingua ) {
        if ( $lingua !== $base ) {
            $per_lingua[ $lingua ] = array( 'totale' => 0 );
        }
    }
    $record = mee_lang_wg_raccogli();
    foreach ( $record as $riga ) {
        if ( isset( $per_lingua[ $riga['lingua_a'] ] ) ) {
            $per_lingua[ $riga['lingua_a'] ]['totale']++;
        }
    }
    $ignote = array();
    foreach ( mee_lang_wg_mappa_codici() as $codice => $nostro ) {
        if ( '' === $nostro ) {
            $ignote[] = $codice;
        }
    }

    return array(
        'lingue'      => array_keys( $per_lingua ),
        'base'        => $base,
        'gruppi'      => 0,
        'orfani'      => 0,
        'stringhe'    => count( $record ),
        'termini'     => 0,
        'commenti'    => 0,
        'post'        => 0,
        'ignote'      => $ignote,
        'ignote_post' => 0,
        'per_lingua'  => $per_lingua,
    );
}

/** Conta tutte le stringhe presenti nelle lingue. */
function mee_lang_wg_quante_stringhe() {
    return count( mee_lang_wg_raccogli() );
}

/** Il testo in lingua base (senza i marcatori {:xx}). */
function mee_lang_wg_testo_base( $testo ) {
    if ( ! mee_lang_wg_presente() ) {
        return '';
    }
    $fuori = mee_lang_wg_testo( $testo, mee_lang_wg_lingua_base() );

    return null === $fuori ? '' : $fuori;
}
