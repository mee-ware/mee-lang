<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Verifica se un valore testuale puo essere tradotto.
 */
function mee_lang_newspaper_e_testo_traducibile( $valore ) {
    if ( ! is_string( $valore ) ) {
        return false;
    }

    $valore = trim( $valore );

    if ( $valore === '' ) {
        return false;
    }

    if ( ! preg_match( '/\p{L}/u', $valore ) ) {
        return false;
    }

    if ( filter_var( $valore, FILTER_VALIDATE_URL ) ) {
        return false;
    }

    if ( preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $valore ) ) {
        return false;
    }

    if ( strpos( $valore, 'td_' ) === 0 ) {
        return false;
    }

    return true;
}

/**
 * Traduce ricorsivamente stringhe e array.
 */
function mee_lang_newspaper_traduci_valore( $valore, $da, $a ) {
    if ( is_string( $valore ) ) {
        if ( ! mee_lang_newspaper_e_testo_traducibile( $valore ) ) {
            return $valore;
        }

        $tradotto = mee_lang_traduci_testo( $valore, $da, $a );

        if ( ! is_string( $tradotto ) || trim( $tradotto ) === '' ) {
            return $valore;
        }

        return $tradotto;
    }

    if ( is_array( $valore ) ) {
        if ( empty( $valore ) ) {
            return $valore;
        }

        $risultato = array();

        foreach ( $valore as $chiave => $elemento ) {
            $risultato[ $chiave ] = mee_lang_newspaper_traduci_valore( $elemento, $da, $a );
        }

        return $risultato;
    }

    return $valore;
}

/**
 * Traduce i post meta del tema con chiave che inizia per td_.
 */
function mee_lang_newspaper_traduci_meta_post( $post_origine_id, $post_traduzione_id, $da, $a ) {
    $post_origine_id    = (int) $post_origine_id;
    $post_traduzione_id = (int) $post_traduzione_id;

    if ( $post_origine_id <= 0 || $post_traduzione_id <= 0 || $da === $a ) {
        return;
    }

    $tutte_meta = get_post_meta( $post_origine_id );

    if ( ! is_array( $tutte_meta ) || empty( $tutte_meta ) ) {
        return;
    }

    foreach ( $tutte_meta as $chiave => $valori ) {
        if ( strpos( $chiave, 'td_' ) !== 0 ) {
            continue;
        }

        if ( ! is_array( $valori ) ) {
            $valori = array( $valori );
        }

        if ( empty( $valori ) ) {
            continue;
        }

        $nuovi_valori = array();

        foreach ( $valori as $valore ) {
            $nuovi_valori[] = mee_lang_newspaper_traduci_valore( maybe_unserialize( $valore ), $da, $a );
        }

        delete_post_meta( $post_traduzione_id, $chiave );

        foreach ( $nuovi_valori as $nuovo_valore ) {
            add_post_meta( $post_traduzione_id, $chiave, $nuovo_valore );
        }
    }
}

/**
 * Traduce le opzioni globali del tema td_options.
 */
function mee_lang_newspaper_traduci_opzioni_globali( $da, $a ) {
    if ( $da === $a ) {
        return;
    }

    $opzioni = get_option( 'td_options' );

    if ( ! is_array( $opzioni ) || empty( $opzioni ) ) {
        return;
    }

    $tradotte = mee_lang_newspaper_traduci_valore( $opzioni, $da, $a );

    if ( ! is_array( $tradotte ) || empty( $tradotte ) ) {
        return;
    }

    $chiave_opzione = 'td_options_' . sanitize_key( $a );

    update_option( $chiave_opzione, $tradotte, false );
}

/**
 * Restituisce le opzioni td_options tradotte per la lingua corrente, se disponibili.
 */
function mee_lang_newspaper_opzioni_per_lingua( $valore ) {
    if ( ! function_exists( 'mee_lang_lingua_corrente' ) ) {
        return $valore;
    }

    $lingua = mee_lang_lingua_corrente();

    if ( ! is_string( $lingua ) || $lingua === '' ) {
        return $valore;
    }

    $tradotte = get_option( 'td_options_' . sanitize_key( $lingua ) );

    if ( is_array( $tradotte ) && ! empty( $tradotte ) ) {
        return $tradotte;
    }

    return $valore;
}

add_filter( 'option_td_options', 'mee_lang_newspaper_opzioni_per_lingua' );

/**
 * Callback agganciata alla creazione di una traduzione.
 */
function mee_lang_newspaper_su_traduzione_creata() {
    $argomenti = func_get_args();

    $id_post = array();
    $lingue  = array();

    foreach ( $argomenti as $argomento ) {
        if ( is_numeric( $argomento ) ) {
            $id = (int) $argomento;

            if ( $id > 0 ) {
                $id_post[] = $id;
            }
        } elseif ( is_string( $argomento ) && preg_match( '/^[a-zA-Z]{2,}(?:[-_][a-zA-Z]{2,})?$/', $argomento ) ) {
            $lingue[] = $argomento;
        }
    }

    $origine_id    = 0;
    $traduzione_id = 0;

    if ( count( $lingue ) >= 2 ) {
        foreach ( $id_post as $id ) {
            if ( ! function_exists( 'mee_lang_lingua_del_post' ) ) {
                break;
            }

            $lingua_post = mee_lang_lingua_del_post( $id );

            if ( $origine_id === 0 && $lingua_post === $lingue[0] ) {
                $origine_id = $id;
            } elseif ( $traduzione_id === 0 && $lingua_post === $lingue[1] ) {
                $traduzione_id = $id;
            }
        }
    }

    if ( $origine_id === 0 && isset( $id_post[0] ) ) {
        $origine_id = $id_post[0];
    }

    if ( $traduzione_id === 0 && isset( $id_post[1] ) ) {
        $traduzione_id = $id_post[1];
    }

    $da = isset( $lingue[0] ) ? $lingue[0] : '';
    $a  = isset( $lingue[1] ) ? $lingue[1] : '';

    if ( $da === '' && $origine_id > 0 && function_exists( 'mee_lang_lingua_del_post' ) ) {
        $da = mee_lang_lingua_del_post( $origine_id );
    }

    if ( $a === '' && $traduzione_id > 0 && function_exists( 'mee_lang_lingua_del_post' ) ) {
        $a = mee_lang_lingua_del_post( $traduzione_id );
    }

    if ( $origine_id <= 0 || $traduzione_id <= 0 || ! is_string( $da ) || $da === '' || ! is_string( $a ) || $a === '' || $da === $a ) {
        return;
    }

    if ( ! function_exists( 'mee_lang_traduci_testo' ) ) {
        return;
    }

    mee_lang_newspaper_traduci_meta_post( $origine_id, $traduzione_id, $da, $a );
    mee_lang_newspaper_traduci_opzioni_globali( $da, $a );
}

add_action( 'mee_lang_traduzione_creata', 'mee_lang_newspaper_su_traduzione_creata', 10, 4 );