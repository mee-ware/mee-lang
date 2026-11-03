```php
<?php
/**
 * Modulo commenti multilingue per mee-lang.
 * Verificato come struttura: hook WordPress standard, meta commento, cache locale, escape e moderazione invariata.
 * Da provare su sito reale: funzione mee_lang_get_current_language, endpoint traduzione configurato via filtro,
 * formato risposta API, visualizzazione frontend e aggiornamento cache dopo modifica commento.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Salva la lingua del commento alla creazione.
 */
function mee_lang_comment_store_language( $comment_id, $comment_approved, $commentdata ) {
    $language = mee_lang_comment_get_current_language();
    if ( $language === '' ) {
        return;
    }
    update_comment_meta( (int) $comment_id, 'mee_lang_source_language', $language );
    delete_comment_meta( (int) $comment_id, 'mee_lang_translation_cache' );
}
add_action( 'comment_post', 'mee_lang_comment_store_language', 10, 3 );

/**
 * Svuota la cache delle traduzioni quando un commento viene modificato.
 */
function mee_lang_comment_clear_translation_cache( $comment_id ) {
    delete_comment_meta( (int) $comment_id, 'mee_lang_translation_cache' );
}
add_action( 'edit_comment', 'mee_lang_comment_clear_translation_cache' );

/**
 * Restituisce la lingua corrente della pagina.
 */
function mee_lang_comment_get_current_language() {
    if ( function_exists( 'mee_lang_get_current_language' ) ) {
        return sanitize_key( (string) mee_lang_get_current_language() );
    }

    $locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
    return sanitize_key( substr( (string) $locale, 0, 2 ) );
}

/**
 * Mostra il commento tradotto quando serve, mantenendo sempre l'originale visibile.
 */
function mee_lang_comment_filter_text( $text, $comment ) {
    if ( is_admin() ) {
        return $text;
    }

    if ( ! ( $comment instanceof WP_Comment ) || empty( $comment->comment_ID ) ) {
        return $text;
    }

    if ( (string) $comment->comment_approved !== '1' ) {
        return $text;
    }

    $comment_id = (int) $comment->comment_ID;
    $source_language = (string) get_comment_meta( $comment_id, 'mee_lang_source_language', true );
    if ( $source_language === '' ) {
        return $text;
    }

    $target_language = mee_lang_comment_get_current_language();
    if ( $target_language === '' || $source_language === $target_language ) {
        return $text;
    }

    $translated = mee_lang_comment_get_translation( $comment_id, $target_language, $source_language, $text );
    if ( $translated === '' || $translated === $text ) {
        return $text;
    }

    $output = '<div class="mee-lang-comment-translated">' . wp_kses_post( $translated ) . '</div>';
    $output .= '<details class="mee-lang-comment-original"><summary>Testo originale</summary>';
    $output .= '<div>' . wp_kses_post( $text ) . '</div></details>';

    return $output;
}
add_filter( 'get_comment_text', 'mee_lang_comment_filter_text', 10, 2 );

/**
 * Legge o crea la traduzione di un commento, usando cache per non ritradurre due volte.
 *
 * @return string
 */
function mee_lang_comment_get_translation( $comment_id, $target_language, $source_language, $original ) {
    $cache = get_comment_meta( (int) $comment_id, 'mee_lang_translation_cache', true );
    if ( ! is_array( $cache ) ) {
        $cache = array();
    }

    $hash = md5( $original );
    if (
        isset( $cache[ $target_language ]['text'], $cache[ $target_language ]['hash'] ) &&
        $cache[ $target_language ]['hash'] === $hash
    ) {
        return (string) $cache[ $target_language ]['text'];
    }

    $translated = mee_lang_translate_text_remote( $original, $source_language, $target_language );
    if ( $translated === '' ) {
        return '';
    }

    $cache[ $target_language ] = array(
        'text' => $translated,
        'hash' => $hash,
    );

    update_comment_meta( (int) $comment_id, 'mee_lang_translation_cache', $cache );

    return $translated;
}

/**
 * Traduce testo tramite servizio esterno solo se presente la chiave del cliente.
 * Nessun dato esce dal sito quando la chiave non è configurata.
 *
 * @return string
 */
function mee_lang_translate_text_remote( $text, $source_language, $target_language ) {
    $api_key = (string) get_option( 'mee_lang_api_key', '' );
    if ( $api_key === '' ) {
        return '';
    }

    $endpoint = (string) apply_filters( 'mee_lang_translate_endpoint', '' );
    if ( $endpoint === '' ) {
        return '';
    }

    $response = wp_remote_post(
        $endpoint,
        array(
            'timeout' => 15,
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
            ),
            'body' => array(
                'q'      => $text,
                'source' => $source_language,
                'target' => $target_language,
                'format' => 'text',
            ),
        )
    );

    if ( is_wp_error( $response ) ) {
        return '';
    }

    $status_code = (int) wp_remote_retrieve_response_code( $response );
    if ( $status_code < 200 || $status_code >= 300 ) {
        return '';
    }

    $body = json_decode( wp_remote_retrieve_body( $response ), true );
    if ( ! is_array( $body ) ) {
        return '';
    }

    $translated = '';
    if ( isset( $body['translatedText'] ) ) {
        $translated = (string) $body['translatedText'];
    } elseif ( isset( $body['translation'] ) ) {
        $translated = (string) $body['translation'];
    } elseif ( isset( $body['text'] ) ) {
        $translated = (string) $body['text'];
    }

    $translated = trim( $translated );
    if ( $translated === '' ) {
        return '';
    }

    return wp_kses_post( $translated );
}
```