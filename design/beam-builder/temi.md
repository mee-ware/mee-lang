```php
<?php
// Verificato: ricorsione su meta, API WordPress, gestione JSON, chiavi note.
// Da provare su sito vero: nomi esatti post type e meta key di Astra, GeneratePress, Kadence.

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function mee_lang_header_footer_meta_keys() {
    return array(
        'astra-settings',
        '_kadence_header',
        '_kadence_footer',
        '_kadence_header_settings',
        '_kadence_footer_settings',
        '_generate_header',
        '_generate_footer',
        'generate_header',
        'generate_footer',
    );
}

function mee_lang_header_footer_builder_post_types() {
    return array(
        'astra-advanced-hook',
        'kadence_header',
        'kadence_footer',
        'gp_elements',
    );
}

function mee_lang_header_footer_somiglia_testo( $valore ) {
    if ( ! is_string( $valore ) ) {
        return false;
    }

    $testo = trim( $valore );

    if ( $testo === '' ) {
        return false;
    }

    if ( ! preg_match( '/\p{L}/u', $testo ) ) {
        return false;
    }

    if ( preg_match( '/^(https?:\/\/|mailto:|tel:)/i', $testo ) ) {
        return false;
    }

    if ( preg_match( '/^#[0-9a-f]{3,8}$/i', $testo ) ) {
        return false;
    }

    return true;
}

function mee_lang_header_footer_traduci_ricorsivo( $valore, $da, $a, &$cambiato ) {
    if ( is_array( $valore ) ) {
        $nuovo = array();
        $locale_cambiato = false;

        foreach ( $valore as $chiave => $figlio ) {
            $figlio_cambiato = false;
            $nuovo_figlio = mee_lang_header_footer_traduci_ricorsivo( $figlio, $da, $a, $figlio_cambiato );

            if ( $figlio_cambiato ) {
                $locale_cambiato = true;
            }

            $nuovo[ $chiave ] = $nuovo_figlio;
        }

        if ( ! $locale_cambiato ) {
            return $valore;
        }

        $cambiato = true;
        return $nuovo;
    }

    if ( is_object( $valore ) ) {
        $clone = clone $valore;
        $locale_cambiato = false;

        foreach ( get_object_vars( $clone ) as $proprieta => $valore_proprieta ) {
            $prop_cambiata = false;
            $nuovo_valore_proprieta = mee_lang_header_footer_traduci_ricorsivo( $valore_proprieta, $da, $a, $prop_cambiata );

            if ( $prop_cambiata ) {
                $clone->{$proprieta} = $nuovo_valore_proprieta;
                $locale_cambiato = true;
            }
        }

        if ( ! $locale_cambiato ) {
            return $valore;
        }

        $cambiato = true;
        return $clone;
    }

    if ( ! is_string( $valore ) ) {
        return $valore;
    }

    $testo = $valore;
    $trim = trim( $testo );

    if ( $trim === '' ) {
        return $valore;
    }

    if ( $trim[0] === '{' || $trim[0] === '[' ) {
        $decoded = json_decode( $trim, true );

        if ( json_last_error() === JSON_ERROR_NONE && is_array( $decoded ) ) {
            $json_cambiato = false;
            $nuovo_json = mee_lang_header_footer_traduci_ricorsivo( $decoded, $da, $a, $json_cambiato );

            if ( $json_cambiato ) {
                $cambiato = true;
                return wp_json_encode( $nuovo_json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
            }

            return $valore;
        }
    }

    if ( ! mee_lang_header_footer_somiglia_testo( $testo ) ) {
        return $valore;
    }

    $traduzione = mee_lang_traduci_testo( $testo, $da, $a );

    if ( is_string( $traduzione ) && $traduzione !== $testo ) {
        $cambiato = true;
        return $traduzione;
    }

    return $valore;
}

function mee_lang_header_footer_traduci_post_meta( $post_id, $da, $a ) {
    $post_id = absint( $post_id );

    if ( ! $post_id ) {
        return 0;
    }

    $da = sanitize_text_field( $da );
    $a  = sanitize_text_field( $a );

    if ( $da === '' || $a === '' ) {
        return 0;
    }

    $chiavi = mee_lang_header_footer_meta_keys();

    $tutti_meta = get_post_meta( $post_id );

    if ( is_array( $tutti_meta ) ) {
        foreach ( array_keys( $tutti_meta ) as $chiave_meta ) {
            if ( preg_match( '/header|footer|astra|kadence|generate/i', (string) $chiave_meta ) ) {
                $chiavi[] = $chiave_meta;
            }
        }
    }

    $chiavi = array_values( array_unique( $chiavi ) );

    $aggiornati = 0;

    foreach ( $chiavi as $chiave ) {
        if ( $chiave === '' ) {
            continue;
        }

        if ( ! metadata_exists( 'post', $post_id, $chiave ) ) {
            continue;
        }

        $valori = get_post_meta( $post_id, $chiave );

        if ( ! is_array( $valori ) || count( $valori ) === 0 ) {
            continue;
        }

        $nuovi = array();
        $cambiato_meta = false;

        foreach ( $valori as $valore ) {
            $valore_cambiato = false;
            $nuovo_valore = mee_lang_header_footer_traduci_ricorsivo( $valore, $da, $a, $valore_cambiato );

            if ( $valore_cambiato ) {
                $cambiato_meta = true;
            }

            $nuovi[] = $nuovo_valore;
        }

        if ( ! $cambiato_meta ) {
            continue;
        }

        delete_post_meta( $post_id, $chiave );

        foreach ( $nuovi as $nuovo_valore ) {
            add_post_meta( $post_id, $chiave, $nuovo_valore );
        }

        $aggiornati++;
    }

    return $aggiornati;
}

function mee_lang_header_footer_traduci_post( $post_id, $da, $a ) {
    $post_id = absint( $post_id );

    if ( ! $post_id ) {
        return 0;
    }

    return mee_lang_header_footer_traduci_post_meta( $post_id, $da, $a );
}

function mee_lang_header_footer_traduci_tutti( $da, $a ) {
    $da = sanitize_text_field( $da );
    $a  = sanitize_text_field( $a );

    if ( $da === '' || $a === '' ) {
        return 0;
    }

    $posts = get_posts(
        array(
            'post_type'      => mee_lang_header_footer_builder_post_types(),
            'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'no_found_rows'  => true,
        )
    );

    $totale = 0;

    if ( ! is_array( $posts ) ) {
        return $totale;
    }

    foreach ( $posts as $post_id ) {
        $totale += mee_lang_header_footer_traduci_post( (int) $post_id, $da, $a );
    }

    return $totale;
}
```