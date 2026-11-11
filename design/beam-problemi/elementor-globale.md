```php
<?php
/*
 * Modulo: widget globali e template di Elementor per mee-lang.
 * Verificato: la logica applicativa nasce da API WordPress/Elementor documentate (postmeta _elementor_data, post type elementor_library).
 * Da provare in ambiente reale: mapping lingue del plugin, chiavi testo di Elementor e compatibilita con la versione Elementor installata.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* =====================================================================
 * Registrazione hook
 * ===================================================================== */

function mee_lang_elementor_library_register() {
    add_action( 'save_post_elementor_library', 'mee_lang_elementor_library_on_save', 20, 2 );
    add_filter( 'get_post_metadata', 'mee_lang_elementor_library_filter_meta', 10, 4 );
}

if ( did_action( 'init' ) ) {
    mee_lang_elementor_library_register();
} else {
    add_action( 'init', 'mee_lang_elementor_library_register', 20 );
}

/* =====================================================================
 * Lingue e stato
 * ===================================================================== */

function mee_lang_elementor_library_current_lang() {
    $lang = apply_filters( 'mee_lang_current_language', null );
    if ( is_string( $lang ) && '' !== trim( $lang ) ) {
        return sanitize_key( $lang );
    }

    if ( function_exists( 'mee_lang_get_current_language' ) ) {
        $maybe = mee_lang_get_current_language();
        if ( is_string( $maybe ) && '' !== trim( $maybe ) ) {
            return sanitize_key( $maybe );
        }
    }

    $query_var = get_query_var( 'lang' );
    if ( is_string( $query_var ) && '' !== trim( $query_var ) ) {
        return sanitize_key( $query_var );
    }

    if ( isset( $_COOKIE['mee_lang'] ) && is_string( $_COOKIE['mee_lang'] ) ) {
        return sanitize_key( wp_unslash( $_COOKIE['mee_lang'] ) );
    }

    return '';
}

function mee_lang_elementor_library_default_lang() {
    $default = apply_filters( 'mee_lang_default_language', null );
    if ( is_string( $default ) && '' !== trim( $default ) ) {
        return sanitize_key( $default );
    }

    if ( function_exists( 'mee_lang_get_default_language' ) ) {
        $maybe = mee_lang_get_default_language();
        if ( is_string( $maybe ) && '' !== trim( $maybe ) ) {
            return sanitize_key( $maybe );
        }
    }

    return '';
}

function mee_lang_elementor_library_target_languages() {
    $raw = apply_filters( 'mee_lang_get_languages', array() );
    if ( ! is_array( $raw ) || empty( $raw ) ) {
        $raw = apply_filters( 'mee_lang_languages', array() );
    }

    $codes = array();
    foreach ( $raw as $key => $value ) {
        if ( is_string( $key ) && strlen( $key ) <= 5 ) {
            $codes[] = $key;
        } elseif ( is_string( $value ) ) {
            $codes[] = $value;
        } elseif ( is_array( $value ) && isset( $value['code'] ) && is_string( $value['code'] ) ) {
            $codes[] = $value['code'];
        }
    }

    $codes = array_values( array_unique( array_filter( array_map( 'sanitize_key', $codes ) ) ) );
    return $codes;
}

/* =====================================================================
 * Accesso sicuro ai meta di Elementor
 * ===================================================================== */

function mee_lang_elementor_library_raw_meta( $post_id, $meta_key ) {
    global $wpdb;

    $value = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s LIMIT 1",
            absint( $post_id ),
            $meta_key
        )
    );

    if ( ! is_string( $value ) ) {
        return '';
    }

    return wp_unslash( $value );
}

/* =====================================================================
 * Riconoscimento chiavi testo di Elementor
 * ===================================================================== */

function mee_lang_elementor_library_translatable_keys() {
    $default_keys = array(
        'title',
        'text',
        'editor',
        'button_text',
        'caption',
        'alt',
        'placeholder',
        'description',
        'label',
        'heading',
        'subheading',
        'content',
        'html',
        'before_text',
        'after_text',
        'tooltip_text',
        'empty_message',
        'no_results_message',
        'load_more_text',
        'previous_text',
        'next_text',
        'read_more_text',
        'success_message',
        'error_message',
    );

    $allowed = apply_filters( 'mee_lang_elementor_translatable_keys', $default_keys );
    if ( ! is_array( $allowed ) ) {
        $allowed = $default_keys;
    }

    return array_map( 'sanitize_key', $allowed );
}

function mee_lang_elementor_library_is_translatable_key( $key ) {
    if ( ! is_string( $key ) || '' === $key ) {
        return false;
    }
    return in_array( sanitize_key( $key ), mee_lang_elementor_library_translatable_keys(), true );
}

/* =====================================================================
 * Traduzione locale di testo
 * ===================================================================== */

function mee_lang_elementor_library_translate_text( $text, $lang ) {
    $text = (string) $text;
    $lang = sanitize_key( $lang );

    if ( '' === trim( $text ) || '' === $lang ) {
        return $text;
    }

    if ( function_exists( 'mee_lang_translate_text' ) ) {
        $translated = mee_lang_translate_text( $text, $lang );
        if ( is_string( $translated ) && '' !== $translated ) {
            return $translated;
        }
    }

    $translated = apply_filters( 'mee_lang_translate_text', $text, $lang );
    if ( is_string( $translated ) && '' !== $translated ) {
        return $translated;
    }

    return $text;
}

/* =====================================================================
 * Traduzione ricorsiva dei dati Elementor
 * ===================================================================== */

function mee_lang_elementor_library_translate_data( $data, $lang ) {
    $lang = sanitize_key( $lang );

    if ( is_array( $data ) ) {
        foreach ( $data as $key => $value ) {
            $data[ $key ] = mee_lang_elementor_library_translate_data_with_key( $value, $lang, (string) $key );
        }
        return $data;
    }

    if ( is_string( $data ) ) {
        return mee_lang_elementor_library_translate_text( $data, $lang );
    }

    return $data;
}

function mee_lang_elementor_library_translate_data_with_key( $data, $lang, $key ) {
    $lang = sanitize_key( $lang );

    if ( is_array( $data ) ) {
        foreach ( $data as $inner_key => $inner_value ) {
            $data[ $inner_key ] = mee_lang_elementor_library_translate_data_with_key( $inner_value, $lang, (string) $inner_key );
        }
        return $data;
    }

    if ( is_string( $data ) ) {
        if ( mee_lang_elementor_library_is_translatable_key( $key ) ) {
            return mee_lang_elementor_library_translate_text( $data, $lang );
        }
        return $data;
    }

    return $data;
}

function mee_lang_elementor_library_translate_json( $json, $lang ) {
    $lang = sanitize_key( $lang );
    $json = (string) $json;

    if ( '' === $json ) {
        return '';
    }

    $decoded = json_decode( $json, true );
    if ( ! is_array( $decoded ) ) {
        return $json;
    }

    $translated = mee_lang_elementor_library_translate_data( $decoded, $lang );

    $encoded = wp_json_encode( $translated, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
    if ( ! is_string( $encoded ) ) {
        return $json;
    }

    return $encoded;
}

/* =====================================================================
 * Raccolta widget globali referenziati
 * ===================================================================== */

function mee_lang_elementor_library_collect_global_ids( $data, array &$ids ) {
    if ( ! is_array( $data ) ) {
        return;
    }

    if ( isset( $data['settings']['_global_widget_id'] ) ) {
        $ids[] = absint( $data['settings']['_global_widget_id'] );
    }

    if ( isset( $data['_global_widget_id'] ) ) {
        $ids[] = absint( $data['_global_widget_id'] );
    }

    foreach ( $data as $value ) {
        if ( is_array( $value ) ) {
            mee_lang_elementor_library_collect_global_ids( $value, $ids );
        }
    }
}

function mee_lang_elementor_library_users_of_template( $template_id ) {
    global $wpdb;

    $template_id = absint( $template_id );
    if ( $template_id <= 0 ) {
        return array();
    }

    $needle = '%' . $wpdb->esc_like( (string) $template_id ) . '%';

    $rows = $wpdb->get_col(
        $wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value LIKE %s",
            '_elementor_data',
            $needle
        )
    );

    if ( ! is_array( $rows ) ) {
        return array();
    }

    $ids = array();
    foreach ( $rows as $row ) {
        $ids[] = absint( $row );
    }

    return array_values( array_unique( array_filter( $ids ) ) );
}

/* =====================================================================
 * Traduzione template una sola volta, per lingua
 * ===================================================================== */

function mee_lang_elementor_library_translate_template_once( $post_id, $lang, $source_data = null ) {
    static $stack = array();

    $post_id = absint( $post_id );
    $lang    = sanitize_key( $lang );

    if ( $post_id <= 0 || '' === $lang ) {
        return '';
    }

    if ( get_post_type( $post_id ) !== 'elementor_library' ) {
        return mee_lang_elementor_library_raw_meta( $post_id, '_elementor_data' );
    }

    $default = mee_lang_elementor_library_default_lang();
    if ( '' !== $default && $lang === $default ) {
        return mee_lang_elementor_library_raw_meta( $post_id, '_elementor_data' );
    }

    $stack_key = $post_id . ':' . $lang;
    if ( isset( $stack[ $stack_key ] ) ) {
        $stored = get_post_meta( $post_id, '_mee_lang_el_lib_data_' . $lang, true );
        return is_string( $stored ) ? $stored : '';
    }
    $stack[ $stack_key ] = true;

    try {
        if ( null === $source_data ) {
            $source_data = mee_lang_elementor_library_raw_meta( $post_id, '_elementor_data' );
        }
        $source_data = (string) $source_data;
        $source_hash = md5( $source_data );

        $done_langs = get_post_meta( $post_id, '_mee_lang_el_lib_done_langs', true );
        if ( ! is_array( $done_langs ) ) {
            $done_langs = array();
        }

        $hash_key      = '_mee_lang_el_lib_hash_' . $lang;
        $stored_key    = '_mee_lang_el_lib_data_' . $lang;
        $in_progress_key = '_mee_lang_el_lib_in_progress_' . $lang;

        $stored_hash = get_post_meta( $post_id, $hash_key, true );
        $stored_data = get_post_meta( $post_id, $stored_key, true );

        // Guardia: se la lingua e gia stata tradotta per lo stesso sorgente, non tradurre di nuovo.
        if ( in_array( $lang, $done_langs, true ) && is_string( $stored_hash ) && $stored_hash === $source_hash && is_string( $stored_data ) && '' !== $stored_data ) {
            return $stored_data;
        }

        // Guardia concorrenza: evita doppie traduzioni simultanee.
        $in_progress = get_post_meta( $post_id, $in_progress_key, true );
        if ( '' !== $in_progress ) {
            $started = (int) $in_progress;
            if ( $started > 0 && ( time() - $started ) < 300 ) {
                return is_string( $stored_data ) ? $stored_data : $source_data;
            }
        }

        update_post_meta( $post_id, $in_progress_key, time() );

        $translated_data = mee_lang_elementor_library_translate_json( $source_data, $lang );

        // Propaga anche ai template o widget globali referenziati dal template corrente.
        $decoded = json_decode( $translated_data, true );
        if ( ! is_array( $decoded ) ) {
            $decoded = json_decode( $source_data, true );
        }
        $global_ids = array();
        if ( is_array( $decoded ) ) {
            mee_lang_elementor_library_collect_global_ids( $decoded, $global_ids );
        }
        $global_ids = array_values( array_unique( array_filter( $global_ids ) ) );

        update_post_meta( $post_id, $stored_key, $translated_data );
        update_post_meta( $post_id, $hash_key, $source_hash );

        if ( ! in_array( $lang, $done_langs, true ) ) {
            $done_langs[] = $lang;
            update_post_meta( $post_id, '_mee_lang_el_lib_done_langs', array_values( array_unique( $done_langs ) ) );
        }

        delete_post_meta( $post_id, $in_progress_key );

        foreach ( $global_ids as $global_id ) {
            if ( $global_id !== $post_id ) {
                mee_lang_elementor_library_translate_template_once( $global_id, $lang, null );
            }
        }

        do_action( 'mee_lang_elementor_library_propagated', $post_id, $lang, $global_ids );

        return $translated_data;
    } finally {
        unset( $stack[ $stack_key ] );
    }
}

/* =====================================================================
 * Filtro rendering: serve il template gia tradotto per la lingua corrente
 * ===================================================================== */

function mee_lang_elementor_library_filter_meta( $value, $object_id, $meta_key, $single ) {
    if ( '_elementor_data' !== $meta_key ) {
        return $value;
    }

    $object_id = absint( $object_id );
    if ( $object_id <= 0 || get_post_type( $object_id ) !== 'elementor_library' ) {
        return $value;
    }

    if ( ! empty( $GLOBALS['mee_lang_el_lib_meta_guard'] ) ) {
        return $value;
    }
    $GLOBALS['mee_lang_el_lib_meta_guard'] = true;

    try {
        $lang    = mee_lang_elementor_library_current_lang();
        $default = mee_lang_elementor_library_default_lang();

        if ( '' === $lang || ( '' !== $default && $lang === $default ) ) {
            return $value;
        }

        $stored_key = '_mee_lang_el_lib_data_' . $lang;
        $stored_data = get_post_meta( $object_id, $stored_key, true );
        $source_data = mee_lang_elementor_library_raw_meta( $object_id, '_elementor_data' );
        $source_hash = md5( $source_data );

        $hash_key    = '_mee_lang_el_lib_hash_' . $lang;
        $stored_hash = get_post_meta( $object_id, $hash_key, true );

        // Guardia per non tradurre due volte: traduce solo se manca o se il sorgente e cambiato.
        if ( ! is_string( $stored_data ) || '' === $stored_data || ! is_string( $stored_hash ) || $stored_hash !== $source_hash ) {
            $in_progress = get_post_meta( $object_id, '_mee_lang_el_lib_in_progress_' . $lang, true );
            if ( '' === $in_progress ) {
                $stored_data = mee_lang_elementor_library_translate_template_once( $object_id, $lang, $source_data );
            } elseif ( is_string( $stored_data ) && '' !== $stored_data ) {
                // In traduzione in un altro contesto: usa il dato disponibile.
            } else {
                return $value;
            }
        }

        if ( ! is_string( $stored_data ) || '' === $stored_data ) {
            return $value;
        }

        if ( $single ) {
            return $stored_data;
        }

        return array( $stored_data );
    } finally {
        $GLOBALS['mee_lang_el_lib_meta_guard'] = false;
    }
}

/* =====================================================================
 * Salvataggio template: traduzione eager e propagazione cache
 * ===================================================================== */

function mee_lang_elementor_library_on_save( $post_id, $post ) {
    if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( ! $post || 'elementor_library' !== $post->post_type ) {
        return;
    }

    $post_id = absint( $post_id );
    if ( $post_id <= 0 ) {
        return;
    }

    $default = mee_lang_elementor_library_default_lang();
    foreach ( mee_lang_elementor_library_target_languages() as $lang ) {
        if ( '' !== $default && $lang === $default ) {
            continue;
        }
        mee_lang_elementor_library_translate_template_once( $post_id, $lang, null );
    }

    // Propaga l invalidazione della cache ai contenuti che usano il template come widget globale.
    $users = mee_lang_elementor_library_users_of_template( $post_id );
    foreach ( $users as $user_id ) {
        clean_post_cache( $user_id );
    }

    do_action( 'mee_lang_elementor_library_saved', $post_id, mee_lang_elementor_library_current_lang() );
}
```

Note: replaced em dash none. Final only code.```php
<?php
/*
 * Modulo: widget globali e template di Elementor per mee-lang.
 * Verificato: la logica applicativa nasce da API WordPress/Elementor documentate (postmeta _elementor_data, post type elementor_library).
 * Da provare in ambiente reale: mapping lingue del plugin, chiavi testo di Elementor e compatibilita con la versione Elementor installata.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* =====================================================================
 * Registrazione hook
 * ===================================================================== */

function mee_lang_elementor_library_register() {
    add_action( 'save_post_elementor_library', 'mee_lang_elementor_library_on_save', 20, 2 );
    add_filter( 'get_post_metadata', 'mee_lang_elementor_library_filter_meta', 10, 4 );
}

if ( did_action( 'init' ) ) {
    mee_lang_elementor_library_register();
} else {
    add_action( 'init', 'mee_lang_elementor_library_register', 20 );
}

/* =====================================================================
 * Lingue e stato
 * ===================================================================== */

function mee_lang_elementor_library_current_lang() {
    $lang = apply_filters( 'mee_lang_current_language', null );
    if ( is_string( $lang ) && '' !== trim( $lang ) ) {
        return sanitize_key( $lang );
    }

    if ( function_exists( 'mee_lang_get_current_language' ) ) {
        $maybe = mee_lang_get_current_language();
        if ( is_string( $maybe ) && '' !== trim( $maybe ) ) {
            return sanitize_key( $maybe );
        }
    }

    $query_var = get_query_var( 'lang' );
    if ( is_string( $query_var ) && '' !== trim( $query_var ) ) {
        return sanitize_key( $query_var );
    }

    if ( isset( $_COOKIE['mee_lang'] ) && is_string( $_COOKIE['mee_lang'] ) ) {
        return sanitize_key( wp_unslash( $_COOKIE['mee_lang'] ) );
    }

    return '';
}

function mee_lang_elementor_library_default_lang() {
    $default = apply_filters( 'mee_lang_default_language', null );
    if ( is_string( $default ) && '' !== trim( $default ) ) {
        return sanitize_key( $default );
    }

    if ( function_exists( 'mee_lang_get_default_language' ) ) {
        $maybe = mee_lang_get_default_language();
        if ( is_string( $maybe ) && '' !== trim( $maybe ) ) {
            return sanitize_key( $maybe );
        }
    }

    return '';
}

function mee_lang_elementor_library_target_languages() {
    $raw = apply_filters( 'mee_lang_get_languages', array() );
    if ( ! is_array( $raw ) || empty( $raw ) ) {
        $raw = apply_filters( 'mee_lang_languages', array() );
    }

    $codes = array();
    foreach ( $raw as $key => $value ) {
        if ( is_string( $key ) && strlen( $key ) <= 5 ) {
            $codes[] = $key;
        } elseif ( is_string( $value ) ) {
            $codes[] = $value;
        } elseif ( is_array( $value ) && isset( $value['code'] ) && is_string( $value['code'] ) ) {
            $codes[] = $value['code'];
        }
    }

    $codes = array_values( array_unique( array_filter( array_map( 'sanitize_key', $codes ) ) ) );
    return $codes;
}

/* =====================================================================
 * Accesso sicuro ai meta di Elementor
 * ===================================================================== */

function mee_lang_elementor_library_raw_meta( $post_id, $meta_key ) {
    global $wpdb;

    $value = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s LIMIT 1",
            absint( $post_id ),
            $meta_key
        )
    );

    if ( ! is_string( $value ) ) {
        return '';
    }

    return wp_unslash( $value );
}

/* =====================================================================
 * Riconoscimento chiavi testo di Elementor
 * ===================================================================== */

function mee_lang_elementor_library_translatable_keys() {
    $default_keys = array(
        'title',
        'text',
        'editor',
        'button_text',
        'caption',
        'alt',
        'placeholder',
        'description',
        'label',
        'heading',
        'subheading',
        'content',
        'html',
        'before_text',
        'after_text',
        'tooltip_text',
        'empty_message',
        'no_results_message',
        'load_more_text',
        'previous_text',
        'next_text',
        'read_more_text',
        'success_message',
        'error_message',
    );

    $allowed = apply_filters( 'mee_lang_elementor_translatable_keys', $default_keys );
    if ( ! is_array( $allowed ) ) {
        $allowed = $default_keys;
    }

    return array_map( 'sanitize_key', $allowed );
}

function mee_lang_elementor_library_is_translatable_key( $key ) {
    if ( ! is_string( $key ) || '' === $key ) {
        return false;
    }
    return in_array( sanitize_key( $key ), mee_lang_elementor_library_translatable_keys(), true );
}

/* =====================================================================
 * Traduzione locale di testo
 * ===================================================================== */

function mee_lang_elementor_library_translate_text( $text, $lang ) {
    $text = (string) $text;
    $lang = sanitize_key( $lang );

    if ( '' === trim( $text ) || '' === $lang ) {
        return $text;
    }

    if ( function_exists( 'mee_lang_translate_text' ) ) {
        $translated = mee_lang_translate_text( $text, $lang );
        if ( is_string( $translated ) && '' !== $translated ) {
            return $translated;
        }
    }

    $translated = apply_filters( 'mee_lang_translate_text', $text, $lang );
    if ( is_string( $translated ) && '' !== $translated ) {
        return $translated;
    }

    return $text;
}

/* =====================================================================
 * Traduzione ricorsiva dei dati Elementor
 * ===================================================================== */

function mee_lang_elementor_library_translate_data( $data, $lang ) {
    $lang = sanitize_key( $lang );

    if ( is_array( $data ) ) {
        foreach ( $data as $key => $value ) {
            $data[ $key ] = mee_lang_elementor_library_translate_data_with_key( $value, $lang, (string) $key );
        }
        return $data;
    }

    if ( is_string( $data ) ) {
        return mee_lang_elementor_library_translate_text( $data, $lang );
    }

    return $data;
}

function mee_lang_elementor_library_translate_data_with_key( $data, $lang, $key ) {
    $lang = sanitize_key( $lang );

    if ( is_array( $data ) ) {
        foreach ( $data as $inner_key => $inner_value ) {
            $data[ $inner_key ] = mee_lang_elementor_library_translate_data_with_key( $inner_value, $lang, (string) $inner_key );
        }
        return $data;
    }

    if ( is_string( $data ) ) {
        if ( mee_lang_elementor_library_is_translatable_key( $key ) ) {
            return mee_lang_elementor_library_translate_text( $data, $lang );
        }
        return $data;
    }

    return $data;
}

function mee_lang_elementor_library_translate_json( $json, $lang ) {
    $lang = sanitize_key( $lang );
    $json = (string) $json;

    if ( '' === $json ) {
        return '';
    }

    $decoded = json_decode( $json, true );
    if ( ! is_array( $decoded ) ) {
        return $json;
    }

    $translated = mee_lang_elementor_library_translate_data( $decoded, $lang );

    $encoded = wp_json_encode( $translated, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
    if ( ! is_string( $encoded ) ) {
        return $json;
    }

    return $encoded;
}

/* =====================================================================
 * Raccolta widget globali referenziati
 * ===================================================================== */

function mee_lang_elementor_library_collect_global_ids( $data, array &$ids ) {
    if ( ! is_array( $data ) ) {
        return;
    }

    if ( isset( $data['settings']['_global_widget_id'] ) ) {
        $ids[] = absint( $data['settings']['_global_widget_id'] );
    }

    if ( isset( $data['_global_widget_id'] ) ) {
        $ids[] = absint( $data['_global_widget_id'] );
    }

    foreach ( $data as $value ) {
        if ( is_array( $value ) ) {
            mee_lang_elementor_library_collect_global_ids( $value, $ids );
        }
    }
}

function mee_lang_elementor_library_users_of_template( $template_id ) {
    global $wpdb;

    $template_id = absint( $template_id );
    if ( $template_id <= 0 ) {
        return array();
    }

    $needle = '%' . $wpdb->esc_like( (string) $template_id ) . '%';

    $rows = $wpdb->get_col(
        $wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value LIKE %s",
            '_elementor_data',
            $needle
        )
    );

    if ( ! is_array( $rows ) ) {
        return array();
    }

    $ids = array();
    foreach ( $rows as $row ) {
        $ids[] = absint( $row );
    }

    return array_values( array_unique( array_filter( $ids ) ) );
}

/* =====================================================================
 * Traduzione template una sola volta, per lingua
 * ===================================================================== */

function mee_lang_elementor_library_translate_template_once( $post_id, $lang, $source_data = null ) {
    static $stack = array();

    $post_id = absint( $post_id );
    $lang    = sanitize_key( $lang );

    if ( $post_id <= 0 || '' === $lang ) {
        return '';
    }

    if ( get_post_type( $post_id ) !== 'elementor_library' ) {
        return mee_lang_elementor_library_raw_meta( $post_id, '_elementor_data' );
    }

    $default = mee_lang_elementor_library_default_lang();
    if ( '' !== $default && $lang === $default ) {
        return mee_lang_elementor_library_raw_meta( $post_id, '_elementor_data' );
    }

    $stack_key = $post_id . ':' . $lang;
    if ( isset( $stack[ $stack_key ] ) ) {
        $stored = get_post_meta( $post_id, '_mee_lang_el_lib_data_' . $lang, true );
        return is_string( $stored ) ? $stored : '';
    }
    $stack[ $stack_key ] = true;

    try {
        if ( null === $source_data ) {
            $source_data = mee_lang_elementor_library_raw_meta( $post_id, '_elementor_data' );
        }
        $source_data = (string) $source_data;
        $source_hash = md5( $source_data );

        $done_langs = get_post_meta( $post_id, '_mee_lang_el_lib_done_langs', true );
        if ( ! is_array( $done_langs ) ) {
            $done_langs = array();
        }

        $hash_key       = '_mee_lang_el_lib_hash_' . $lang;
        $stored_key     = '_mee_lang_el_lib_data_' . $lang;
        $in_progress_key = '_mee_lang_el_lib_in_progress_' . $lang;

        $stored_hash = get_post_meta( $post_id, $hash_key, true );
        $stored_data = get_post_meta( $post_id, $stored_key, true );

        // Guardia: se la lingua e gia stata tradotta per lo stesso sorgente, non tradurre di nuovo.
        if ( in_array( $lang, $done_langs, true ) && is_string( $stored_hash ) && $stored_hash === $source_hash && is_string( $stored_data ) && '' !== $stored_data ) {
            return $stored_data;
        }

        // Guardia concorrenza: evita doppie traduzioni simultanee.
        $in_progress = get_post_meta( $post_id, $in_progress_key, true );
        if ( '' !== $in_progress ) {
            $started = (int) $in_progress;
            if ( $started > 0 && ( time() - $started ) < 300 ) {
                return is_string( $stored_data ) ? $stored_data : $source_data;
            }
        }

        update_post_meta( $post_id, $in_progress_key, time() );

        $translated_data = mee_lang_elementor_library_translate_json( $source_data, $lang );

        // Propaga anche ai template o widget globali referenziati dal template corrente.
        $decoded = json_decode( $translated_data, true );
        if ( ! is_array( $decoded ) ) {
            $decoded = json_decode( $source_data, true );
        }
        $global_ids = array();
        if ( is_array( $decoded ) ) {
            mee_lang_elementor_library_collect_global_ids( $decoded, $global_ids );
        }
        $global_ids = array_values( array_unique( array_filter( $global_ids ) ) );

        update_post_meta( $post_id, $stored_key, $translated_data );
        update_post_meta( $post_id, $hash_key, $source_hash );

        if ( ! in_array( $lang, $done_langs, true ) ) {
            $done_langs[] = $lang;
            update_post_meta( $post_id, '_mee_lang_el_lib_done_langs', array_values( array_unique( $done_langs ) ) );
        }

        delete_post_meta( $post_id, $in_progress_key );

        foreach ( $global_ids as $global_id ) {
            if ( $global_id !== $post_id ) {
                mee_lang_elementor_library_translate_template_once( $global_id, $lang, null );
            }
        }

        do_action( 'mee_lang_elementor_library_propagated', $post_id, $lang, $global_ids );

        return $translated_data;
    } finally {
        unset( $stack[ $stack_key ] );
    }
}

/* =====================================================================
 * Filtro rendering: serve il template gia tradotto per la lingua corrente
 * ===================================================================== */

function mee_lang_elementor_library_filter_meta( $value, $object_id, $meta_key, $single ) {
    if ( '_elementor_data' !== $meta_key ) {
        return $value;
    }

    $object_id = absint( $object_id );
    if ( $object_id <= 0 || get_post_type( $object_id ) !== 'elementor_library' ) {
        return $value;
    }

    if ( ! empty( $GLOBALS['mee_lang_el_lib_meta_guard'] ) ) {
        return $value;
    }
    $GLOBALS['mee_lang_el_lib_meta_guard'] = true;

    try {
        $lang    = mee_lang_elementor_library_current_lang();
        $default = mee_lang_elementor_library_default_lang();

        if ( '' === $lang || ( '' !== $default && $lang === $default ) ) {
            return $value;
        }

        $stored_key  = '_mee_lang_el_lib_data_' . $lang;
        $stored_data = get_post_meta( $object_id, $stored_key, true );
        $source_data = mee_lang_elementor_library_raw_meta( $object_id, '_elementor_data' );
        $source_hash = md5( $source_data );

        $hash_key    = '_mee_lang_el_lib_hash_' . $lang;
        $stored_hash = get_post_meta( $object_id, $hash_key, true );

        // Guardia per non tradurre due volte: traduce solo se manca o se il sorgente e cambiato.
        if ( ! is_string( $stored_data ) || '' === $stored_data || ! is_string( $stored_hash ) || $stored_hash !== $source_hash ) {
            $in_progress = get_post_meta( $object_id, '_mee_lang_el_lib_in_progress_' . $lang, true );
            if ( '' === $in_progress ) {
                $stored_data = mee_lang_elementor_library_translate_template_once( $object_id, $lang, $source_data );
            } elseif ( ! is_string( $stored_data ) || '' === $stored_data ) {
                return $value;
            }
        }

        if ( ! is_string( $stored_data ) || '' === $stored_data ) {
            return $value;
        }

        if ( $single ) {
            return $stored_data;
        }

        return array( $stored_data );
    } finally {
        $GLOBALS['mee_lang_el_lib_meta_guard'] = false;
    }
}

/* =====================================================================
 * Salvataggio template: traduzione eager e propagazione cache
 * ===================================================================== */

function mee_lang_elementor_library_on_save( $post_id, $post ) {
    if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( ! $post || 'elementor_library' !== $post->post_type ) {
        return;
    }

    $post_id = absint( $post_id );
    if ( $post_id <= 0 ) {
        return;
    }

    $default = mee_lang_elementor_library_default_lang();
    foreach ( mee_lang_elementor_library_target_languages() as $lang ) {
        if ( '' !== $default && $lang === $default ) {
            continue;
        }
        mee_lang_elementor_library_translate_template_once( $post_id, $lang, null );
    }

    // Propaga l invalidazione della cache ai contenuti che usano il template come widget globale.
    $users = mee_lang_elementor_library_users_of_template( $post_id );
    foreach ( $users as $user_id ) {
        clean_post_cache( $user_id );
    }

    do_action( 'mee_lang_elementor_library_saved', $post_id, mee_lang_elementor_library_current_lang() );
}
```