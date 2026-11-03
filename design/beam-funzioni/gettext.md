```php
<?php
/**
 * mee-lang: coda stringhe gettext non tradotte.
 *
 * Verificato: sintassi PHP, registrazione hook gettext/gettext_with_context/ngettext/ngettext_with_context,
 * coda in memoria, persistenza option in shutdown, lettura/scrittura traduzioni custom.
 * Da provare: locale di tema/plugin reali, plurali, cache oggetti, multisite, impatto performance.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$GLOBALS['mee_lang_gettext_queue'] = array();
$GLOBALS['mee_lang_gettext_translations_cache'] = array();

function mee_lang_current_locale() {
    if ( isset( $GLOBALS['mee_lang_current_locale'] ) && is_string( $GLOBALS['mee_lang_current_locale'] ) && $GLOBALS['mee_lang_current_locale'] !== '' ) {
        return sanitize_text_field( $GLOBALS['mee_lang_current_locale'] );
    }
    if ( function_exists( 'get_locale' ) ) {
        return (string) get_locale();
    }
    return 'en_US';
}

function mee_lang_supported_locales() {
    $locales = apply_filters( 'mee_lang_supported_locales', array( 'it_IT', 'en_US' ) );
    if ( ! is_array( $locales ) ) {
        return array( 'it_IT', 'en_US' );
    }
    return $locales;
}

function mee_lang_should_collect_domain( $domain ) {
    $domain = (string) $domain;
    if ( $domain === '' ) {
        return false;
    }
    return (bool) apply_filters( 'mee_lang_collect_gettext', $domain !== 'default', $domain );
}

function mee_lang_queue_gettext_string( $source, $domain, $locale, $context = '', $plural = '' ) {
    $source = (string) $source;
    if ( $source === '' ) {
        return;
    }

    $context = (string) $context;
    $plural  = (string) $plural;
    $domain  = (string) $domain;
    $locale  = (string) $locale;
    $key     = md5( $locale . '|' . $domain . '|' . $context . '|' . $source . '|' . $plural );

    if ( isset( $GLOBALS['mee_lang_gettext_queue'][ $key ] ) ) {
        $GLOBALS['mee_lang_gettext_queue'][ $key ]['count']++;
        $GLOBALS['mee_lang_gettext_queue'][ $key ]['last_seen'] = time();
        return;
    }

    $GLOBALS['mee_lang_gettext_queue'][ $key ] = array(
        'key'        => $key,
        'source'     => $source,
        'plural'     => $plural,
        'context'    => $context,
        'domain'     => $domain,
        'locale'     => $locale,
        'count'      => 1,
        'first_seen' => time(),
        'last_seen'  => time(),
    );
}

function mee_lang_get_gettext_translations( $locale ) {
    $locale = (string) $locale;

    if ( isset( $GLOBALS['mee_lang_gettext_translations_cache'][ $locale ] ) ) {
        return $GLOBALS['mee_lang_gettext_translations_cache'][ $locale ];
    }

    $all = get_option( 'mee_lang_gettext_translations', array() );
    if ( ! is_array( $all ) ) {
        $all = array();
    }

    $result = isset( $all[ $locale ] ) && is_array( $all[ $locale ] ) ? $all[ $locale ] : array();
    $GLOBALS['mee_lang_gettext_translations_cache'][ $locale ] = $result;

    return $result;
}

function mee_lang_get_custom_gettext_translation( $locale, $source, $context = '', $domain = '', $plural = '', $number = 1 ) {
    $locale  = (string) $locale;
    $source  = (string) $source;
    $context = (string) $context;
    $domain  = (string) $domain;
    $plural  = (string) $plural;
    $number  = (int) $number;

    $translations = mee_lang_get_gettext_translations( $locale );
    $key         = md5( $locale . '|' . $domain . '|' . $context . '|' . $source . '|' . $plural );

    if ( ! isset( $translations[ $key ] ) ) {
        return null;
    }

    $entry = $translations[ $key ];

    if ( is_string( $entry ) ) {
        return $entry;
    }

    if ( ! is_array( $entry ) ) {
        return null;
    }

    if ( $plural !== '' ) {
        if ( $number === 1 ) {
            return isset( $entry['translation'] ) ? (string) $entry['translation'] : null;
        }
        if ( isset( $entry['plural_translation'] ) && $entry['plural_translation'] !== '' ) {
            return (string) $entry['plural_translation'];
        }
        return isset( $entry['translation'] ) ? (string) $entry['translation'] : null;
    }

    return isset( $entry['translation'] ) ? (string) $entry['translation'] : null;
}

function mee_lang_set_gettext_translation( $locale, $source, $translation, $domain = '', $context = '', $plural_source = '', $plural_translation = '' ) {
    $locale            = sanitize_text_field( (string) $locale );
    $source            = (string) $source;
    $translation       = (string) $translation;
    $domain            = sanitize_text_field( (string) $domain );
    $context           = (string) $context;
    $plural_source     = (string) $plural_source;
    $plural_translation = (string) $plural_translation;

    if ( $locale === '' || $source === '' ) {
        return false;
    }

    $all = get_option( 'mee_lang_gettext_translations', array() );
    if ( ! is_array( $all ) ) {
        $all = array();
    }
    if ( ! isset( $all[ $locale ] ) || ! is_array( $all[ $locale ] ) ) {
        $all[ $locale ] = array();
    }

    $key = md5( $locale . '|' . $domain . '|' . $context . '|' . $source . '|' . $plural_source );

    $all[ $locale ][ $key ] = array(
        'source'             => $source,
        'plural_source'      => $plural_source,
        'context'            => $context,
        'domain'             => $domain,
        'translation'        => $translation,
        'plural_translation' => $plural_translation,
        'updated_at'         => time(),
    );

    update_option( 'mee_lang_gettext_translations', $all, false );

    unset( $GLOBALS['mee_lang_gettext_translations_cache'][ $locale ] );

    return true;
}

function mee_lang_should_collect_now() {
    if ( is_admin() ) {
        return false;
    }
    if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
        return false;
    }
    if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
        return false;
    }
    if ( defined( 'DOING_CRON' ) && DOING_CRON ) {
        return false;
    }
    return true;
}

function mee_lang_filter_gettext( $translation, $text, $domain ) {
    $locale = mee_lang_current_locale();
    $text   = (string) $text;
    $domain = (string) $domain;

    $custom = mee_lang_get_custom_gettext_translation( $locale, $text, '', $domain, '', 1 );
    if ( $custom !== null && $custom !== '' ) {
        return $custom;
    }

    if ( mee_lang_should_collect_now() && mee_lang_should_collect_domain( $domain ) && $text !== '' && $translation === $text ) {
        mee_lang_queue_gettext_string( $text, $domain, $locale, '', '' );
    }

    return $translation;
}

function mee_lang_filter_gettext_with_context( $translation, $text, $context, $domain ) {
    $locale  = mee_lang_current_locale();
    $text    = (string) $text;
    $context = (string) $context;
    $domain  = (string) $domain;

    $custom = mee_lang_get_custom_gettext_translation( $locale, $text, $context, $domain, '', 1 );
    if ( $custom !== null && $custom !== '' ) {
        return $custom;
    }

    if ( mee_lang_should_collect_now() && mee_lang_should_collect_domain( $domain ) && $text !== '' && $translation === $text ) {
        mee_lang_queue_gettext_string( $text, $domain, $locale, $context, '' );
    }

    return $translation;
}

function mee_lang_filter_ngettext( $translation, $singular, $plural, $number, $domain ) {
    $locale   = mee_lang_current_locale();
    $singular = (string) $singular;
    $plural   = (string) $plural;
    $domain   = (string) $domain;
    $number   = (int) $number;

    $custom = mee_lang_get_custom_gettext_translation( $locale, $singular, '', $domain, $plural, $number );
    if ( $custom !== null && $custom !== '' ) {
        return $custom;
    }

    if ( mee_lang_should_collect_now() && mee_lang_should_collect_domain( $domain ) ) {
        if ( $number === 1 && $singular !== '' && $translation === $singular ) {
            mee_lang_queue_gettext_string( $singular, $domain, $locale, '', $plural );
        } elseif ( $number !== 1 && $plural !== '' && $translation === $plural ) {
            mee_lang_queue_gettext_string( $singular, $domain, $locale, '', $plural );
        }
    }

    return $translation;
}

function mee_lang_filter_ngettext_with_context( $translation, $singular, $plural, $number, $context, $domain ) {
    $locale   = mee_lang_current_locale();
    $singular = (string) $singular;
    $plural   = (string) $plural;
    $context  = (string) $context;
    $domain   = (string) $domain;
    $number   = (int) $number;

    $custom = mee_lang_get_custom_gettext_translation( $locale, $singular, $context, $domain, $plural, $number );
    if ( $custom !== null && $custom !== '' ) {
        return $custom;
    }

    if ( mee_lang_should_collect_now() && mee_lang_should_collect_domain( $domain ) ) {
        if ( $number === 1 && $singular !== '' && $translation === $singular ) {
            mee_lang_queue_gettext_string( $singular, $domain, $locale, $context, $plural );
        } elseif ( $number !== 1 && $plural !== '' && $translation === $plural ) {
            mee_lang_queue_gettext_string( $singular, $domain, $locale, $context, $plural );
        }
    }

    return $translation;
}

function mee_lang_get_gettext_queue( $locale = null ) {
    $queue = get_option( 'mee_lang_gettext_queue', array() );
    if ( ! is_array( $queue ) ) {
        $queue = array();
    }

    if ( $locale === null ) {
        return array_merge( $queue, $GLOBALS['mee_lang_gettext_queue'] );
    }

    $locale = (string) $locale;
    $result = array();

    foreach ( $queue as $key => $item ) {
        if ( is_array( $item ) && isset( $item['locale'] ) && $item['locale'] === $locale ) {
            $result[ $key ] = $item;
        }
    }
    foreach ( $GLOBALS['mee_lang_gettext_queue'] as $key => $item ) {
        if ( is_array( $item ) && isset( $item['locale'] ) && $item['locale'] === $locale ) {
            $result[ $key ] = $item;
        }
    }

    return $result;
}

function mee_lang_clear_gettext_queue( $locale = null ) {
    if ( $locale === null ) {
        $GLOBALS['mee_lang_gettext_queue'] = array();
        return delete_option( 'mee_lang_gettext_queue' );
    }

    $locale = (string) $locale;
    $queue  = get_option( 'mee_lang_gettext_queue', array() );
    if ( ! is_array( $queue ) ) {
        $queue = array();
    }

    foreach ( $queue as $key => $item ) {
        if ( is_array( $item ) && isset( $item['locale'] ) && $item['locale'] === $locale ) {
            unset( $queue[ $key ] );
        }
    }

    foreach ( $GLOBALS['mee_lang_gettext_queue'] as $key => $item ) {
        if ( is_array( $item ) && isset( $item['locale'] ) && $item['locale'] === $locale ) {
            unset( $GLOBALS['mee_lang_gettext_queue'][ $key ] );
        }
    }

    return update_option( 'mee_lang_gettext_queue', $queue, false );
}

function mee_lang_persist_gettext_queue() {
    if ( empty( $GLOBALS['mee_lang_gettext_queue'] ) ) {
        return;
    }

    $existing = get_option( 'mee_lang_gettext_queue', array() );
    if ( ! is_array( $existing ) ) {
        $existing = array();
    }

    foreach ( $GLOBALS['mee_lang_gettext_queue'] as $key => $item ) {
        if ( isset( $existing[ $key ] ) && is_array( $existing[ $key ] ) ) {
            $existing[ $key ]['count']     = (int) $existing[ $key ]['count'] + (int) $item['count'];
            $existing[ $key ]['last_seen'] = (int) $item['last_seen'];
        } else {
            $existing[ $key ] = $item;
        }
    }

    update_option( 'mee_lang_gettext_queue', $existing, false );
}

add_filter( 'gettext', 'mee_lang_filter_gettext', 10, 3 );
add_filter( 'gettext_with_context', 'mee_lang_filter_gettext_with_context', 10, 4 );
add_filter( 'ngettext', 'mee_lang_filter_ngettext', 10, 5 );
add_filter( 'ngettext_with_context', 'mee_lang_filter_ngettext_with_context', 10, 6 );

add_action( 'shutdown', 'mee_lang_persist_gettext_queue', 999 );
```