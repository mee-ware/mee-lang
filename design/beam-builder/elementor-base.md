```php
<?php
// Verificato: lettura e riscrittura ricorsiva del JSON in _elementor_data sui campi title, editor, text, caption, description.
// Da provare su sito vero: traduzione dei campi editor HTML e affidabilita della guardia per il testo italiano.

function mee_lang_elementor_campi_testo() {
    return array( 'title', 'editor', 'text', 'caption', 'description' );
}

function mee_lang_elementor_normalizza_lingua( $lingua ) {
    $lingua = strtolower( trim( (string) $lingua ) );
    if ( strpos( $lingua, 'it' ) === 0 ) {
        return 'it';
    }
    if ( strpos( $lingua, 'en' ) === 0 ) {
        return 'en';
    }
    if ( strpos( $lingua, 'fr' ) === 0 ) {
        return 'fr';
    }
    if ( strpos( $lingua, 'es' ) === 0 ) {
        return 'es';
    }
    if ( strpos( $lingua, 'de' ) === 0 ) {
        return 'de';
    }
    return sanitize_key( $lingua );
}

function mee_lang_elementor_e_url( $testo ) {
    $testo = trim( (string) $testo );
    if ( '' === $testo ) {
        return false;
    }
    if ( filter_var( $testo, FILTER_VALIDATE_URL ) ) {
        return true;
    }
    return (bool) preg_match( '#^(https?:)?//|^/|^mailto:|^tel:|^data:#i', $testo );
}

function mee_lang_elementor_e_colore( $testo ) {
    $testo = trim( (string) $testo );
    if ( preg_match( '/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', $testo ) ) {
        return true;
    }
    if ( preg_match( '/^rgba?\(\s*\d+\s*,\s*\d+\s*,\s*\d+(?:\s*,\s*(?:0|1|0?\.\d+))?\s*\)$/i', $testo ) ) {
        return true;
    }
    return false;
}

function mee_lang_elementor_testo_gia_italiano( $testo ) {
    $testo = strtolower( wp_strip_all_tags( (string) $testo ) );
    if ( trim( $testo ) === '' ) {
        return false;
    }

    preg_match_all( '/[a-zàèéìòù]+/u', $testo, $parole );
    $numero_parole = isset( $parole[0] ) ? count( $parole[0] ) : 0;
    if ( $numero_parole < 4 ) {
        return false;
    }

    $pattern = '/\b(il|lo|la|i|gli|le|un|uno|una|di|a|da|in|con|su|per|tra|fra|e|o|ma|che|non|ho|ha|hanno|sono|questo|questa|questi|queste|quello|quella|anche|molto|piu|più|come|dove|quando|perche|perché)\b/u';
    preg_match_all( $pattern, $testo, $trovate );
    $numero_trovate = isset( $trovate[0] ) ? count( $trovate[0] ) : 0;

    return $numero_trovate >= max( 2, (int) ceil( $numero_parole * 0.12 ) );
}

function mee_lang_elementor_leggi_testi( $dato ) {
    $raccolti = array();
    if ( ! is_array( $dato ) ) {
        return $raccolti;
    }

    $campi = mee_lang_elementor_campi_testo();
    foreach ( $dato as $chiave => $valore ) {
        if ( is_string( $chiave ) && in_array( $chiave, $campi, true ) && is_string( $valore ) ) {
            $raccolti[] = array(
                'chiave' => sanitize_key( $chiave ),
                'testo'  => $valore,
            );
        }
        if ( is_array( $valore ) ) {
            $raccolti = array_merge( $raccolti, mee_lang_elementor_leggi_testi( $valore ) );
        }
    }

    return $raccolti;
}

function mee_lang_elementor_leggi_testi_post( $post_id ) {
    $post_id = absint( $post_id );
    if ( ! $post_id ) {
        return array();
    }

    $raw = get_post_meta( $post_id, '_elementor_data', true );
    if ( ! is_string( $raw ) || trim( $raw ) === '' ) {
        return array();
    }

    $dati = json_decode( $raw, true );
    if ( json_last_error() !== JSON_ERROR_NONE || ! is_array( $dati ) ) {
        return array();
    }

    return mee_lang_elementor_leggi_testi( $dati );
}

function mee_lang_elementor_traduci_html( $html, $da, $a ) {
    $da = mee_lang_elementor_normalizza_lingua( $da );
    $a  = mee_lang_elementor_normalizza_lingua( $a );

    $risultato = preg_replace_callback( '/[^<]+/', function ( $corrispondenza ) use ( $da, $a ) {
        $testo = (string) $corrispondenza[0];
        if ( trim( $testo ) === '' ) {
            return $testo;
        }
        if ( mee_lang_elementor_e_url( trim( $testo ) ) || mee_lang_elementor_e_colore( trim( $testo ) ) ) {
            return $testo;
        }
        if ( $a === 'it' && mee_lang_elementor_testo_gia_italiano( $testo ) ) {
            return $testo;
        }

        $tradotto = mee_lang_traduci_testo( $testo, $da, $a );
        return is_string( $tradotto ) ? $tradotto : $testo;
    }, (string) $html );

    return is_string( $risultato ) ? $risultato : (string) $html;
}

function mee_lang_elementor_traduci_campo( $testo, $chiave, $da, $a ) {
    if ( ! is_string( $testo ) ) {
        return $testo;
    }

    $da = mee_lang_elementor_normalizza_lingua( $da );
    $a  = mee_lang_elementor_normalizza_lingua( $a );

    if ( trim( wp_strip_all_tags( $testo ) ) === '' ) {
        return $testo;
    }
    if ( mee_lang_elementor_e_url( $testo ) || mee_lang_elementor_e_colore( $testo ) ) {
        return $testo;
    }
    if ( $a === 'it' && mee_lang_elementor_testo_gia_italiano( $testo ) ) {
        return $testo;
    }

    if ( $chiave === 'editor' ) {
        return mee_lang_elementor_traduci_html( $testo, $da, $a );
    }

    $tradotto = mee_lang_traduci_testo( $testo, $da, $a );
    return is_string( $tradotto ) ? $tradotto : $testo;
}

function mee_lang_elementor_traduci_struttura( $dato, $da, $a ) {
    if ( ! is_array( $dato ) ) {
        return $dato;
    }

    $campi = mee_lang_elementor_campi_testo();
    foreach ( $dato as $chiave => $valore ) {
        if ( is_string( $chiave ) && in_array( $chiave, $campi, true ) && is_string( $valore ) ) {
            $dato[ $chiave ] = mee_lang_elementor_traduci_campo( $valore, $chiave, $da, $a );
        } elseif ( is_array( $valore ) ) {
            $dato[ $chiave ] = mee_lang_elementor_traduci_struttura( $valore, $da, $a );
        }
    }

    return $dato;
}

function mee_lang_elementor_salva_dati( $post_id, $dati ) {
    $post_id = absint( $post_id );
    if ( ! $post_id || ! is_array( $dati ) ) {
        return false;
    }

    $json = wp_json_encode( $dati, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
    if ( ! is_string( $json ) ) {
        return false;
    }

    $esito = update_post_meta( $post_id, '_elementor_data', wp_slash( $json ) );
    return $esito !== false;
}

function mee_lang_elementor_invalida_cache( $post_id ) {
    $post_id = absint( $post_id );
    if ( ! $post_id ) {
        return;
    }

    delete_post_meta( $post_id, '_elementor_css' );

    if ( class_exists( '\Elementor\Plugin' ) ) {
        try {
            $istanza = \Elementor\Plugin::instance();
            if ( isset( $istanza->files_manager ) && is_object( $istanza->files_manager ) && method_exists( $istanza->files_manager, 'clear_cache' ) ) {
                $istanza->files_manager->clear_cache();
            }
        } catch ( \Exception $e ) {
            unset( $e );
        }
    }
}

function mee_lang_elementor_processa_post( $post_id, $da, $a ) {
    $post_id = absint( $post_id );
    if ( ! $post_id ) {
        return false;
    }

    $raw = get_post_meta( $post_id, '_elementor_data', true );
    if ( ! is_string( $raw ) || trim( $raw ) === '' ) {
        return false;
    }

    $dati = json_decode( $raw, true );
    if ( json_last_error() !== JSON_ERROR_NONE || ! is_array( $dati ) ) {
        return false;
    }

    $dati = mee_lang_elementor_traduci_struttura( $dati, $da, $a );
    $salvato = mee_lang_elementor_salva_dati( $post_id, $dati );
    mee_lang_elementor_invalida_cache( $post_id );

    return (bool) $salvato;
}
```