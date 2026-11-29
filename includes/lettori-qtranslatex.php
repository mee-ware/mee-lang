<?php
if ( ! function_exists( 'mee_lang_lingua_traduzione' ) ) {
	require_once __DIR__ . '/lingue.php';
}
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
    $coppia  = mee_lang_import_coppia( 'qtranslatex', array( 'seconda' => mee_lang_lingua_traduzione() ) );
    $ammesse = array( $coppia['base'], $coppia['seconda'] );
    $abilitate = (array) $q_config['enabled_languages'];
    $lingue    = array();
    foreach ( $abilitate as $lingua ) {
        if ( ! is_scalar( $lingua ) ) {
            continue;
        }
        $lingua = trim( (string) $lingua );
        $codice = mee_lang_qtx_codice_nostro( $lingua );
        if ( '' !== $codice && ! in_array( $codice, $ammesse, true ) ) {
            continue;
        }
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

/** Restituisce la mappa codice qTranslate => codice mee-lang (vuoto se la lingua non la conosciamo). */
function mee_lang_qtx_mappa_lingue() {
    $mappa = array();
    foreach ( mee_lang_qtx_lingue() as $lingua ) {
        $mappa[ $lingua ] = mee_lang_qtx_codice_nostro( $lingua );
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

/** Il codice mee-lang di una lingua di qTranslate (it, pt, zh...); vuoto se non la conosciamo. */
function mee_lang_qtx_codice_nostro( $codice ) {
    return function_exists( 'mee_lang_lettori_codice_nostro' ) ? mee_lang_lettori_codice_nostro( $codice ) : '';
}

/**
 * Estrae le coppie originale/traduzione presenti in un testo.
 *
 * Un testo senza i marcatori [:xx] NON e' tradotto: qtranxf_split() lo
 * restituirebbe uguale in ogni lingua e verrebbe importato come "traduzione"
 * identica all'originale. Il testo si divide in frasi con lo spezzatore comune
 * (la memoria delle traduzioni si cerca frase per frase).
 */
function mee_lang_qtx_estrai_testo( $testo, $lingue, $base ) {
    $testo = (string) $testo;
    if ( '' === trim( $testo ) || ! function_exists( 'qtranxf_split' ) || ! function_exists( 'mee_lang_lettori_ha_marcatori' ) || ! mee_lang_lettori_ha_marcatori( $testo ) ) {
        return array();
    }
    if ( '' === $base && ! empty( $lingue ) ) {
        $base = (string) $lingue[0];
    }
    $parti = qtranxf_split( $testo );
    if ( ! is_array( $parti ) || ! isset( $parti[ $base ] ) || ! is_scalar( $parti[ $base ] ) ) {
        return array();
    }
    $originale = (string) $parti[ $base ];
    $record    = array();
    foreach ( $parti as $lingua => $traduzione ) {
        $codice = (string) $lingua;
        if ( $codice === $base || ! is_scalar( $traduzione ) || ! in_array( $codice, $lingue, true ) ) {
            continue;
        }
        foreach ( mee_lang_lettori_coppie( $originale, (string) $traduzione ) as $coppia ) {
            $record[] = array(
                'originale' => $coppia['originale'],
                'tradotto'  => $coppia['tradotto'],
                /* Codici della FONTE: li mappa il motore dell'import con la mappa
                   confermata dall'utente (anche per le lingue che non conosciamo). */
                'lingua_da' => $base,
                'lingua_a'  => $codice,
            );
        }
    }
    return $record;
}

/** Legge titoli, contenuti e riassunti dei contenuti PUBBLICATI (pagine, articoli, prodotti). */
function mee_lang_qtx_raccogli( $lingue, $base ) {
    if ( ! mee_lang_qtx_presente() || empty( $lingue ) || ! function_exists( 'mee_lang_lettori_contenuti_pubblicati' ) ) {
        return array();
    }
    $record = array();
    foreach ( mee_lang_lettori_contenuti_pubblicati() as $post ) {
        if ( ! is_object( $post ) ) {
            continue;
        }
        foreach ( array( 'post_title', 'post_content', 'post_excerpt' ) as $campo ) {
            if ( isset( $post->$campo ) ) {
                $record = array_merge( $record, mee_lang_qtx_estrai_testo( (string) $post->$campo, $lingue, $base ) );
            }
        }
    }
    return $record;
}

/** Conta tutte le versioni linguistiche presenti nei contenuti. */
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

/**
 * Le stringhe tradotte nella forma del motore dell'import: ($da, $quanti),
 * con $da = posizione di partenza. Prima la funzione prendeva (lingua, limite,
 * scarto) e il motore la chiamava con (0, 100): non leggeva niente.
 */
function mee_lang_qtx_stringhe( $da = 0, $quanti = 100 ) {
    $da     = max( 0, (int) $da );
    $quanti = (int) $quanti;
    if ( $quanti <= 0 || ! mee_lang_qtx_presente() ) {
        return array();
    }
    $record = mee_lang_qtx_raccogli( mee_lang_qtx_lingue(), mee_lang_qtx_lingua_base() );
    return array_slice( $record, $da, $quanti );
}

/** Calcola un preventivo con i conteggi per lingua. */
function mee_lang_qtx_dry_run() {
    $lingue = mee_lang_qtx_lingue();
    $base   = mee_lang_qtx_lingua_base();
    $per    = array();
    foreach ( $lingue as $lingua ) {
        if ( $lingua !== $base ) {
            $per[ $lingua ] = array( 'totale' => 0 );
        }
    }
    $record = mee_lang_qtx_raccogli( $lingue, $base );
    foreach ( $record as $riga ) {
        if ( isset( $riga['lingua_a'], $per[ $riga['lingua_a'] ] ) ) {
            $per[ $riga['lingua_a'] ]['totale']++;
        }
    }
    $ignote = array();
    foreach ( $lingue as $lingua ) {
        if ( '' === mee_lang_qtx_codice_nostro( $lingua ) ) {
            $ignote[] = $lingua;
        }
    }
    return array(
        'lingue' => array_keys( $per ), 'base' => $base, 'gruppi' => 0, 'orfani' => 0,
        'stringhe' => count( $record ), 'termini' => 0, 'commenti' => 0, 'post' => 0,
        'ignote' => $ignote, 'ignote_post' => 0, 'per_lingua' => $per,
    );
}

/** Il testo in lingua base (senza i marcatori [:xx]); stringa vuota se la lingua base nel testo non c'e'. */
function mee_lang_qtx_testo_base( $testo ) {
    if ( ! mee_lang_qtx_presente() || ! function_exists( 'qtranxf_split' ) ) {
        return '';
    }
    $base  = mee_lang_qtx_lingua_base();
    $parti = qtranxf_split( (string) $testo );

    return ( is_array( $parti ) && isset( $parti[ $base ] ) && is_scalar( $parti[ $base ] ) ) ? (string) $parti[ $base ] : '';
}
