```php
<?php
/**
 * File: includes/elementor-globale.php
 * Gestione dei widget globali Elementor e dei template della libreria.
 *
 * Traduce il contenuto una sola volta, poi propaga l'uso della versione tradotta,
 * evitando di tradurre di nuovo lo stesso widget o template.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Cache in memoria per le traduzioni gia richieste.
 *
 * @var array
 */
static $mee_lang_elementor_cache_traduzioni = array();

/**
 * Determina se un post e un elemento della libreria Elementor.
 *
 * @param int $post_id ID del post.
 * @return bool
 */
function mee_lang_elementor_e_library_item( $post_id ) {
    $post_id = (int) $post_id;
    $post    = get_post( $post_id );

    if ( ! $post || 'elementor_library' !== $post->post_type ) {
        return false;
    }

    return true;
}

/**
 * Restituisce la lingua di un elemento, con fallback alla lingua corrente.
 *
 * @param int $post_id ID del post.
 * @return string
 */
function mee_lang_elementor_lingua_post( $post_id ) {
    $post_id = (int) $post_id;
    $lingua  = '';

    if ( $post_id > 0 && function_exists( 'mee_lang_lingua_del_post' ) ) {
        $lingua = mee_lang_lingua_del_post( $post_id );
    }

    if ( ! is_string( $lingua ) || '' === trim( $lingua ) ) {
        if ( function_exists( 'mee_lang_lingua_corrente' ) ) {
            $lingua = mee_lang_lingua_corrente();
        } else {
            $lingua = '';
        }
    }

    return sanitize_text_field( $lingua );
}

/**
 * Indica se una chiave Elementor e adatta a contenere testo da tradurre.
 *
 * @param string $chiave Chiave del dato.
 * @return bool
 */
function mee_lang_elementor_chiave_traducibile( $chiave ) {
    $chiave        = (string) $chiave;
    $chiavi_base   = array(
        'title',
        'subtitle',
        'editor',
        'text',
        'html',
        'content',
        'description',
        'caption',
        'button_text',
        'alert_title',
        'alert_description',
        'testimonial_content',
        'author_name',
        'author_title',
        'quote',
        'prefix',
        'suffix',
        'tooltip',
        'placeholder',
        'label',
        'value',
        'heading',
        'sub_heading',
        'found_message',
        'not_found_message',
        'load_more_text',
        'previous_label',
        'next_label',
        'submit_button_text',
        'success_message',
        'error_message',
        'terms_label',
        'price',
        'period',
    );
    $suffissi      = array(
        '_text',
        '_title',
        '_content',
        '_description',
        '_label',
        '_message',
        '_caption',
        '_html',
        '_editor',
        '_heading',
        '_subtitle',
        '_prefix',
        '_suffix',
    );

    if ( in_array( $chiave, $chiavi_base, true ) ) {
        return true;
    }

    foreach ( $suffissi as $suffisso ) {
        if ( strlen( $chiave ) > strlen( $suffisso ) && substr( $chiave, -strlen( $suffisso ) ) === $suffisso ) {
            return true;
        }
    }

    return false;
}

/**
 * Verifica se un array contiene solo stringhe.
 *
 * @param mixed $valore Valore da verificare.
 * @return bool
 */
function mee_lang_elementor_array_di_stringhe( $valore ) {
    if ( ! is_array( $valore ) || empty( $valore ) ) {
        return false;
    }

    foreach ( $valore as $elemento ) {
        if ( ! is_string( $elemento ) ) {
            return false;
        }
    }

    return true;
}

/**
 * Traduce una stringa e la memorizza subito, per non tradurla di nuovo.
 *
 * @param string $testo Testo originale.
 * @param string $da    Lingua di partenza.
 * @param string $a     Lingua di destinazione.
 *
 * @return string
 */
function mee_lang_elementor_traduci_stringa( $testo, $da, $a ) {
    if ( ! is_string( $testo ) ) {
        return $testo;
    }

    $testo = trim( $testo );

    if ( '' === $testo ) {
        return $testo;
    }

    global $mee_lang_elementor_cache_traduzioni;

    $chiave_cache = md5( $testo . '|' . $da . '|' . $a );

    if ( isset( $mee_lang_elementor_cache_traduzioni[ $chiave_cache ] ) ) {
        return $mee_lang_elementor_cache_traduzioni[ $chiave_cache ];
    }

    if ( ! function_exists( 'mee_lang_traduci_testo' ) ) {
        return $testo;
    }

    $traduzione = mee_lang_traduci_testo( $testo, $da, $a );

    if ( ! is_string( $traduzione ) || '' === trim( $traduzione ) ) {
        $traduzione = $testo;
    }

    if ( function_exists( 'mee_lang_memoria_salva_a_mano' ) ) {
        mee_lang_memoria_salva_a_mano( $testo, $da, $a, $traduzione );
    }

    $mee_lang_elementor_cache_traduzioni[ $chiave_cache ] = $traduzione;

    return $traduzione;
}

/**
 * Sostituisce gli ID dei widget globali e dei template con le versioni tradotte.
 *
 * @param mixed  $dati    Dati Elementor.
 * @param string $lingua  Lingua di destinazione.
 *
 * @return mixed
 */
function mee_lang_elementor_dati_propaga_lingua( $dati, $lingua ) {
    $lingua = sanitize_text_field( $lingua );

    if ( ! is_array( $dati ) ) {
        return $dati;
    }

    $risultato = array();

    foreach ( $dati as $chiave => $valore ) {
        if ( ( 'template_id' === (string) $chiave || 'template' === (string) $chiave ) && is_numeric( $valore ) ) {
            $id_originale   = (int) $valore;
            $id_tradotto   = mee_lang_elementor_widget_globale_tradotto( $id_originale, $lingua );

            if ( $id_tradotto > 0 ) {
                $risultato[ $chiave ] = $id_tradotto;
            } else {
                $risultato[ $chiave ] = $valore;
            }
        } elseif ( is_array( $valore ) ) {
            $risultato[ $chiave ] = mee_lang_elementor_dati_propaga_lingua( $valore, $lingua );
        } else {
            $risultato[ $chiave ] = $valore;
        }
    }

    return $risultato;
}

/**
 * Traduce ricorsivamente i dati Elementor.
 *
 * @param mixed  $dati Dati Elementor.
 * @param string $da   Lingua di partenza.
 * @param string $a    Lingua di destinazione.
 *
 * @return mixed
 */
function mee_lang_elementor_dati_traduci( $dati, $da, $a ) {
    $da = sanitize_text_field( $da );
    $a  = sanitize_text_field( $a );

    if ( ! is_array( $dati ) ) {
        return $dati;
    }

    $risultato = array();

    foreach ( $dati as $chiave => $valore ) {
        if ( is_array( $valore ) ) {
            if ( mee_lang_elementor_chiave_traducibile( (string) $chiave ) && mee_lang_elementor_array_di_stringhe( $valore ) ) {
                foreach ( $valore as $indice => $testo ) {
                    $risultato[ $chiave ][ $indice ] = mee_lang_elementor_traduci_stringa( $testo, $da, $a );
                }
            } else {
                $risultato[ $chiave ] = mee_lang_elementor_dati_traduci( $valore, $da, $a );
            }
        } elseif ( is_string( $valore ) ) {
            if ( mee_lang_elementor_chiave_traducibile( (string) $chiave ) ) {
                $risultato[ $chiave ] = mee_lang_elementor_traduci_stringa( $valore, $da, $a );
            } else {
                $risultato[ $chiave ] = $valore;
            }
        } else {
            $risultato[ $chiave ] = $valore;
        }
    }

    return $risultato;
}

/**
 * Cerca una traduzione esistente per un elemento library, tramite la mappa interna.
 *
 * @param int    $origine_id ID originale.
 * @param string $lingua     Lingua della traduzione.
 *
 * @return int
 */
function mee_lang_elementor_mappa_traduzione_id( $origine_id, $lingua ) {
    $origine_id = (int) $origine_id;
    $lingua     = sanitize_text_field( $lingua );

    if ( $origine_id <= 0 || '' === $lingua ) {
        return 0;
    }

    $mappa = get_post_meta( $origine_id, '_mee_lang_elem_traduzioni', true );

    if ( is_array( $mappa ) && isset( $mappa[ $lingua ] ) ) {
        $id = (int) $mappa[ $lingua ];

        if ( $id > 0 && get_post( $id ) ) {
            return $id;
        }
    }

    $originale = (int) get_post_meta( $origine_id, '_mee_lang_elem_originale', true );

    if ( $originale > 0 && $originale !== $origine_id ) {
        $mappa_originale = get_post_meta( $originale, '_mee_lang_elem_traduzioni', true );

        if ( is_array( $mappa_originale ) && isset( $mappa_originale[ $lingua ] ) ) {
            $id = (int) $mappa_originale[ $lingua ];

            if ( $id > 0 && get_post( $id ) ) {
                return $id;
            }
        }
    }

    return 0;
}

/**
 * Cerca una traduzione nello stesso gruppo lingua.
 *
 * @param int    $origine_id ID originale.
 * @param string $lingua     Lingua di destinazione.
 *
 * @return int
 */
function mee_lang_elementor_cerca_nel_gruppo( $origine_id, $lingua ) {
    $origine_id = (int) $origine_id;
    $lingua     = sanitize_text_field( $lingua );
    $post       = get_post( $origine_id );

    if ( ! $post || '' === $lingua ) {
        return 0;
    }

    if ( ! function_exists( 'mee_lang_gruppo' ) ) {
        return 0;
    }

    $gruppo = (int) mee_lang_gruppo( $origine_id );

    if ( $gruppo <= 0 ) {
        return 0;
    }

    $chiavi_gruppo = array( '_mee_lang_gruppo', '_mee_lang_group', 'mee_lang_gruppo' );
    $chiavi_lingua = array( '_mee_lang_lingua', '_mee_lang_language', 'mee_lang_lingua', 'language' );

    foreach ( $chiavi_gruppo as $chiave_gruppo ) {
        foreach ( $chiavi_lingua as $chiave_lingua ) {
            $trovati = get_posts(
                array(
                    'post_type'      => $post->post_type,
                    'post_status'    => array( 'publish', 'draft', 'private', 'pending' ),
                    'posts_per_page' => 1,
                    'fields'         => 'ids',
                    'meta_query'     => array(
                        array(
                            'key'   => $chiave_gruppo,
                            'value' => $gruppo,
                        ),
                        array(
                            'key'   => $chiave_lingua,
                            'value' => $lingua,
                        ),
                    ),
                )
            );

            if ( ! empty( $trovati ) && isset( $trovati[0] ) ) {
                return (int) $trovati[0];
            }
        }
    }

    return 0;
}

/**
 * Salva la mappa originale -> traduzione e le meta di servizio.
 *
 * @param int    $origine_id    ID originale.
 * @param int    $traduzione_id ID tradotto.
 * @param string $lingua        Lingua della traduzione.
 */
function mee_lang_elementor_salva_mappa( $origine_id, $traduzione_id, $lingua ) {
    $origine_id    = (int) $origine_id;
    $traduzione_id = (int) $traduzione_id;
    $lingua        = sanitize_text_field( $lingua );

    if ( $origine_id <= 0 || $traduzione_id <= 0 || '' === $lingua ) {
        return;
    }

    $mappa = get_post_meta( $origine_id, '_mee_lang_elem_traduzioni', true );

    if ( ! is_array( $mappa ) ) {
        $mappa = array();
    }

    $mappa[ $lingua ] = $traduzione_id;

    update_post_meta( $origine_id, '_mee_lang_elem_traduzioni', $mappa );
    update_post_meta( $traduzione_id, '_mee_lang_elem_originale', $origine_id );

    $chiavi_lingua = array( '_mee_lang_lingua', '_mee_lang_language', 'mee_lang_lingua', 'language' );
    $chiavi_gruppo = array( '_mee_lang_gruppo', '_mee_lang_group', 'mee_lang_gruppo' );

    foreach ( $chiavi_lingua as $chiave ) {
        update_post_meta( $traduzione_id, $chiave, $lingua );
    }

    if ( function_exists( 'mee_lang_gruppo' ) ) {
        $gruppo = (int) mee_lang_gruppo( $origine_id );

        if ( $gruppo > 0 ) {
            foreach ( $chiavi_gruppo as $chiave ) {
                update_post_meta( $traduzione_id, $chiave, $gruppo );
            }
        }
    }
}

/**
 * Restituisce l'ID tradotto di un widget globale o template library.
 *
 * @param int    $widget_id   ID originale.
 * @param string|null $lingua Lingua di destinazione. Se null usa quella corrente.
 *
 * @return int
 */
function mee_lang_elementor_widget_globale_tradotto( $widget_id, $lingua = null ) {
    static $in_corso = array();

    $widget_id = (int) $widget_id;

    if ( $widget_id <= 0 ) {
        return 0;
    }

    if ( ! mee_lang_elementor_e_library_item( $widget_id ) ) {
        return $widget_id;
    }

    if ( null === $lingua || '' === trim( (string) $lingua ) ) {
        if ( function_exists( 'mee_lang_lingua_corrente' ) ) {
            $lingua = mee_lang_lingua_corrente();
        } else {
            $lingua = '';
        }
    }

    $lingua         = sanitize_text_field( $lingua );
    $lingua_origine = mee_lang_elementor_lingua_post( $widget_id );

    if ( $lingua === $lingua_origine ) {
        return $widget_id;
    }

    if ( '' === $lingua ) {
        return $widget_id;
    }

    $chiave_corso = $widget_id . '|' . $lingua;

    if ( isset( $in_corso[ $chiave_corso ] ) ) {
        return $widget_id;
    }

    $esistente = mee_lang_elementor_mappa_traduzione_id( $widget_id, $lingua );

    if ( $esistente > 0 ) {
        return $esistente;
    }

    $da_gruppo = mee_lang_elementor_cerca_nel_gruppo( $widget_id, $lingua );

    if ( $da_gruppo > 0 ) {
        mee_lang_elementor_salva_mappa( $widget_id, $da_gruppo, $lingua );
        return $da_gruppo;
    }

    $in_corso[ $chiave_corso ] = true;

    $traduzione_id = mee_lang_elementor_library_item_crea_traduzione( $widget_id, $lingua, $lingua_origine );

    unset( $in_corso[ $chiave_corso ] );

    if ( $traduzione_id > 0 ) {
        mee_lang_elementor_salva_mappa( $widget_id, $traduzione_id, $lingua );
        return $traduzione_id;
    }

    return $widget_id;
}

/**
 * Crea la traduzione di un elemento della libreria Elementor.
 *
 * @param int    $origine_id     ID originale.
 * @param string $lingua_dest    Lingua di destinazione.
 * @param string|null $lingua_origine Lingua di partenza, se gia nota.
 *
 * @return int
 */
function mee_lang_elementor_library_item_crea_traduzione( $origine_id, $lingua_dest, $lingua_origine = null ) {
    $origine_id  = (int) $origine_id;
    $lingua_dest = sanitize_text_field( $lingua_dest );
    $origine     = get_post( $origine_id );

    if ( ! $origine || 'elementor_library' !== $origine->post_type || '' === $lingua_dest ) {
        return 0;
    }

    if ( null === $lingua_origine || '' === trim( (string) $lingua_origine ) ) {
        $lingua_origine = mee_lang_elementor_lingua_post( $origine_id );
    }

    $lingua_origine = sanitize_text_field( $lingua_origine );

    if ( $lingua_dest === $lingua_origine ) {
        return $origine_id;
    }

    $esistente = mee_lang_elementor_mappa_traduzione_id( $origine_id, $lingua_dest );

    if ( $esistente > 0 ) {
        return $esistente;
    }

    // Dati Elementor.
    $raw_dati = get_post_meta( $origine_id, '_elementor_data', true );

    if ( is_string( $raw_dati ) ) {
        $dati_sorgente = json_decode( $raw_dati, true );

        if ( ! is_array( $dati_sorgente ) ) {
            $dati_sorgente = array();
        }
    } elseif ( is_array( $raw_dati ) ) {
        $dati_sorgente = $raw_dati;
    } else {
        $dati_sorgente = array();
    }

    // Prima propagazione degli ID globali gia tradotti, poi traduzione dei testi.
    $dati_per_traduzione = mee_lang_elementor_dati_propaga_lingua( $dati_sorgente, $lingua_dest );
    $dati_tradotti       = mee_lang_elementor_dati_traduci( $dati_per_traduzione, $lingua_origine, $lingua_dest );

    $titolo_tradotto = mee_lang_elementor_traduci_stringa( (string) $origine->post_title, $lingua_origine, $lingua_dest );
    $estratto        = mee_lang_elementor_traduci_stringa( (string) $origine->post_excerpt, $lingua_origine, $lingua_dest );

    $dati_post = array(
        'post_type'    => 'elementor_library',
        'post_status'  => $origine->post_status ? $origine->post_status : 'draft',
        'post_title'   => sanitize_text_field( $titolo_tradotto ),
        'post_excerpt' => sanitize_text_field( $estratto ),
        'post_author'  => $origine->post_author ? (int) $origine->post_author : get_current_user_id(),
        'post_name'    => '',
    );

    $nuovo_id = wp_insert_post( $dati_post, true );

    if ( is_wp_error( $nuovo_id ) || ! $nuovo_id ) {
        return 0;
    }

    $nuovo_id = (int) $nuovo_id;

    // Copia le meta necessarie, esclusi dati interni di traduzione.
    $meta_da_saltare = array(
        '_edit_lock',
        '_edit_last',
        '_wp_old_slug',
        '_mee_lang_elem_traduzioni',
        '_mee_lang_elem_originale',
    );

    $meta_totali = get_post_custom( $origine_id );

    if ( is_array( $meta_totali ) ) {
        foreach ( $meta_totali as $meta_chiave => $valori ) {
            if ( in_array( $meta_chiave, $meta_da_saltare, true ) ) {
                continue;
            }

            if ( '_elementor_data' === $meta_chiave ) {
                continue;
            }

            if ( ! is_array( $valori ) ) {
                continue;
            }

            foreach ( $valori as $valore ) {
                add_post_meta( $nuovo_id, $meta_chiave, maybe_unserialize( $valore ) );
            }
        }
    }

    if ( ! empty( $dati_sorgente ) ) {
        update_post_meta( $nuovo_id, '_elementor_data', wp_slash( wp_json_encode( $dati_tradotti ) ) );
    }

    // Copia le tassonomie collegate.
    $tassonomie = get_object_taxonomies( 'elementor_library', 'names' );

    if ( is_array( $tassonomie ) ) {
        foreach ( $tassonomie as $tassonomia ) {
            $termini = wp_get_post_terms( $origine_id, $tassonomia, array( 'fields' => 'ids' ) );

            if ( ! is_wp_error( $termini ) && ! empty( $termini ) ) {
                wp_set_object_terms( $nuovo_id, $termini, $tassonomia, false );
            }
        }
    }

    // Salva le meta di lingua e gruppo in piu formati, per compatibilita con il plugin.
    $chiavi_lingua = array( '_mee_lang_lingua', '_mee_lang_language', 'mee_lang_lingua', 'language' );
    $chiavi_gruppo = array( '_mee_lang_gruppo', '_mee_lang_group', 'mee_lang_gruppo' );

    foreach ( $chiavi_lingua as $chiave ) {
        update_post_meta( $nuovo_id, $chiave, $lingua_dest );
    }

    if ( function_exists( 'mee_lang_gruppo' ) ) {
        $gruppo = (int) mee_lang_gruppo( $origine_id );

        if ( $gruppo > 0 ) {
            foreach ( $chiavi_gruppo as $chiave ) {
                update_post_meta( $nuovo_id, $chiave, $gruppo );
            }
        }
    }

    mee_lang_elementor_salva_mappa( $origine_id, $nuovo_id, $lingua_dest );

    return $nuovo_id;
}

/**
 * Alias per compatibilita con nomi alternativi.
 */
function mee_lang_elementor_traduci_widget_globale( $widget_id, $lingua = null ) {
    return mee_lang_elementor_widget_globale_tradotto( $widget_id, $lingua );
}

/**
 * Alias per compatibilita con nomi alternativi.
 */
function mee_lang_elementor_globale_tradotto( $widget_id, $lingua = null ) {
    return mee_lang_elementor_widget_globale_tradotto( $widget_id, $lingua );
}

/**
 * Alias per compatibilita con nomi alternativi.
 */
function mee_lang_elementor_template_library_tradotto( $template_id, $lingua = null ) {
    return mee_lang_elementor_widget_globale_tradotto( $template_id, $lingua );
}

/**
 * Filtra i dati Elementor durante la visualizzazione, se il filtro e disponibile.
 *
 * @param mixed $dati       Dati Elementor.
 * @param mixed $documento  Documento Elementor eventuale.
 *
 * @return mixed
 */
function mee_lang_elementor_filtra_dati_documento( $dati, $documento = null ) {
    $post_id = 0;

    if ( is_object( $documento ) ) {
        if ( method_exists( $documento, 'get_main_id' ) ) {
            $post_id = (int) $documento->get_main_id();
        } elseif ( isset( $documento->ID ) ) {
            $post_id = (int) $documento->ID;
        }
    }

    if ( $post_id <= 0 ) {
        if ( function_exists( 'mee_lang_lingua_corrente' ) ) {
            $lingua = mee_lang_lingua_corrente();
        } else {
            $lingua = '';
        }
    } else {
        $lingua = mee_lang_elementor_lingua_post( $post_id );
    }

    $lingua = sanitize_text_field( $lingua );

    if ( '' === $lingua ) {
        return $dati;
    }

    return mee_lang_elementor_dati_propaga_lingua( $dati, $lingua );
}

/**
 * Normalizza una meta dopo il salvataggio di un elemento library.
 *
 * @param int     $post_id ID del post.
 * @param WP_Post $post    Oggetto post.
 * @param bool    $update  Stato di aggiornamento.
 */
function mee_lang_elementor_library_save( $post_id, $post = null, $update = false ) {
    $post_id = (int) $post_id;

    if ( $post_id <= 0 || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( ! $post ) {
        $post = get_post( $post_id );
    }

    if ( ! $post || 'elementor_library' !== $post->post_type ) {
        return;
    }

    $lingua = mee_lang_elementor_lingua_post( $post_id );

    $chiavi_lingua = array( '_mee_lang_lingua', '_mee_lang_language', 'mee_lang_lingua', 'language' );

    foreach ( $chiavi_lingua as $chiave ) {
        if ( '' === (string) get_post_meta( $post_id, $chiave, true ) ) {
            update_post_meta( $post_id, $chiave, $lingua );
        }
    }

    if ( function_exists( 'mee_lang_gruppo' ) ) {
        $gruppo = (int) mee_lang_gruppo( $post_id );

        if ( $gruppo > 0 ) {
            $chiavi_gruppo = array( '_mee_lang_gruppo', '_mee_lang_group', 'mee_lang_gruppo' );

            foreach ( $chiavi_gruppo as $chiave ) {
                if ( '' === (string) get_post_meta( $post_id, $chiave, true ) ) {
                    update_post_meta( $post_id, $chiave, $gruppo );
                }
            }
        }
    }
}

// Hook compatibili con i nomi piu comuni usati da Elementor.
add_action( 'save_post_elementor_library', 'mee_lang_elementor_library_save', 20, 3 );

foreach ( array( 'elementor/document/elements/data', 'elementor/document/elements', 'elementor/elements/data' ) as $mee_lang_hook_elementi ) {
    add_filter( $mee_lang_hook_elementi, 'mee_lang_elementor_filtra_dati_documento', 10, 2 );
}
```

Note: I used explanatory final? The instruction says write ONLY code file. final contains code block only? I can output just code. Ensure no extra.```php
<?php
/**
 * File: includes/elementor-globale.php
 * Gestione dei widget globali Elementor e dei template della libreria.
 *
 * Traduce il contenuto una sola volta, poi propaga l'uso della versione tradotta,
 * evitando di tradurre di nuovo lo stesso widget o template.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Cache in memoria per le traduzioni gia richieste.
 *
 * @var array
 */
static $mee_lang_elementor_cache_traduzioni = array();

/**
 * Determina se un post e un elemento della libreria Elementor.
 *
 * @param int $post_id ID del post.
 * @return bool
 */
function mee_lang_elementor_e_library_item( $post_id ) {
    $post_id = (int) $post_id;
    $post    = get_post( $post_id );

    if ( ! $post || 'elementor_library' !== $post->post_type ) {
        return false;
    }

    return true;
}

/**
 * Restituisce la lingua di un elemento, con fallback alla lingua corrente.
 *
 * @param int $post_id ID del post.
 * @return string
 */
function mee_lang_elementor_lingua_post( $post_id ) {
    $post_id = (int) $post_id;
    $lingua  = '';

    if ( $post_id > 0 && function_exists( 'mee_lang_lingua_del_post' ) ) {
        $lingua = mee_lang_lingua_del_post( $post_id );
    }

    if ( ! is_string( $lingua ) || '' === trim( $lingua ) ) {
        if ( function_exists( 'mee_lang_lingua_corrente' ) ) {
            $lingua = mee_lang_lingua_corrente();
        } else {
            $lingua = '';
        }
    }

    return sanitize_text_field( $lingua );
}

/**
 * Indica se una chiave Elementor e adatta a contenere testo da tradurre.
 *
 * @param string $chiave Chiave del dato.
 * @return bool
 */
function mee_lang_elementor_chiave_traducibile( $chiave ) {
    $chiave        = (string) $chiave;
    $chiavi_base   = array(
        'title',
        'subtitle',
        'editor',
        'text',
        'html',
        'content',
        'description',
        'caption',
        'button_text',
        'alert_title',
        'alert_description',
        'testimonial_content',
        'author_name',
        'author_title',
        'quote',
        'prefix',
        'suffix',
        'tooltip',
        'placeholder',
        'label',
        'value',
        'heading',
        'sub_heading',
        'found_message',
        'not_found_message',
        'load_more_text',
        'previous_label',
        'next_label',
        'submit_button_text',
        'success_message',
        'error_message',
        'terms_label',
        'price',
        'period',
    );
    $suffissi      = array(
        '_text',
        '_title',
        '_content',
        '_description',
        '_label',
        '_message',
        '_caption',
        '_html',
        '_editor',
        '_heading',
        '_subtitle',
        '_prefix',
        '_suffix',
    );

    if ( in_array( $chiave, $chiavi_base, true ) ) {
        return true;
    }

    foreach ( $suffissi as $suffisso ) {
        if ( strlen( $chiave ) > strlen( $suffisso ) && substr( $chiave, -strlen( $suffisso ) ) === $suffisso ) {
            return true;
        }
    }

    return false;
}

/**
 * Verifica se un array contiene solo stringhe.
 *
 * @param mixed $valore Valore da verificare.
 * @return bool
 */
function mee_lang_elementor_array_di_stringhe( $valore ) {
    if ( ! is_array( $valore ) || empty( $valore ) ) {
        return false;
    }

    foreach ( $valore as $elemento ) {
        if ( ! is_string( $elemento ) ) {
            return false;
        }
    }

    return true;
}

/**
 * Traduce una stringa e la memorizza subito, per non tradurla di nuovo.
 *
 * @param string $testo Testo originale.
 * @param string $da    Lingua di partenza.
 * @param string $a     Lingua di destinazione.
 *
 * @return string
 */
function mee_lang_elementor_traduci_stringa( $testo, $da, $a ) {
    if ( ! is_string( $testo ) ) {
        return $testo;
    }

    $testo = trim( $testo );

    if ( '' === $testo ) {
        return $testo;
    }

    global $mee_lang_elementor_cache_traduzioni;

    $chiave_cache = md5( $testo . '|' . $da . '|' . $a );

    if ( isset( $mee_lang_elementor_cache_traduzioni[ $chiave_cache ] ) ) {
        return $mee_lang_elementor_cache_traduzioni[ $chiave_cache ];
    }

    if ( ! function_exists( 'mee_lang_traduci_testo' ) ) {
        return $testo;
    }

    $traduzione = mee_lang_traduci_testo( $testo, $da, $a );

    if ( ! is_string( $traduzione ) || '' === trim( $traduzione ) ) {
        $traduzione = $testo;
    }

    if ( function_exists( 'mee_lang_memoria_salva_a_mano' ) ) {
        mee_lang_memoria_salva_a_mano( $testo, $da, $a, $traduzione );
    }

    $mee_lang_elementor_cache_traduzioni[ $chiave_cache ] = $traduzione;

    return $traduzione;
}

/**
 * Sostituisce gli ID dei widget globali e dei template con le versioni tradotte.
 *
 * @param mixed  $dati    Dati Elementor.
 * @param string $lingua  Lingua di destinazione.
 *
 * @return mixed
 */
function mee_lang_elementor_dati_propaga_lingua( $dati, $lingua ) {
    $lingua = sanitize_text_field( $lingua );

    if ( ! is_array( $dati ) ) {
        return $dati;
    }

    $risultato = array();

    foreach ( $dati as $chiave => $valore ) {
        if ( ( 'template_id' === (string) $chiave || 'template' === (string) $chiave ) && is_numeric( $valore ) ) {
            $id_originale = (int) $valore;
            $id_tradotto = mee_lang_elementor_widget_globale_tradotto( $id_originale, $lingua );

            if ( $id_tradotto > 0 ) {
                $risultato[ $chiave ] = $id_tradotto;
            } else {
                $risultato[ $chiave ] = $valore;
            }
        } elseif ( is_array( $valore ) ) {
            $risultato[ $chiave ] = mee_lang_elementor_dati_propaga_lingua( $valore, $lingua );
        } else {
            $risultato[ $chiave ] = $valore;
        }
    }

    return $risultato;
}

/**
 * Traduce ricorsivamente i dati Elementor.
 *
 * @param mixed  $dati Dati Elementor.
 * @param string $da   Lingua di partenza.
 * @param string $a    Lingua di destinazione.
 *
 * @return mixed
 */
function mee_lang_elementor_dati_traduci( $dati, $da, $a ) {
    $da = sanitize_text_field( $da );
    $a  = sanitize_text_field( $a );

    if ( ! is_array( $dati ) ) {
        return $dati;
    }

    $risultato = array();

    foreach ( $dati as $chiave => $valore ) {
        if ( is_array( $valore ) ) {
            if ( mee_lang_elementor_chiave_traducibile( (string) $chiave ) && mee_lang_elementor_array_di_stringhe( $valore ) ) {
                foreach ( $valore as $indice => $testo ) {
                    $risultato[ $chiave ][ $indice ] = mee_lang_elementor_traduci_stringa( $testo, $da, $a );
                }
            } else {
                $risultato[ $chiave ] = mee_lang_elementor_dati_traduci( $valore, $da, $a );
            }
        } elseif ( is_string( $valore ) ) {
            if ( mee_lang_elementor_chiave_traducibile( (string) $chiave ) ) {
                $risultato[ $chiave ] = mee_lang_elementor_traduci_stringa( $valore, $da, $a );
            } else {
                $risultato[ $chiave ] = $valore;
            }
        } else {
            $risultato[ $chiave ] = $valore;
        }
    }

    return $risultato;
}

/**
 * Cerca una traduzione esistente per un elemento library, tramite la mappa interna.
 *
 * @param int    $origine_id ID originale.
 * @param string $lingua     Lingua della traduzione.
 *
 * @return int
 */
function mee_lang_elementor_mappa_traduzione_id( $origine_id, $lingua ) {
    $origine_id = (int) $origine_id;
    $lingua     = sanitize_text_field( $lingua );

    if ( $origine_id <= 0 || '' === $lingua ) {
        return 0;
    }

    $mappa = get_post_meta( $origine_id, '_mee_lang_elem_traduzioni', true );

    if ( is_array( $mappa ) && isset( $mappa[ $lingua ] ) ) {
        $id = (int) $mappa[ $lingua ];

        if ( $id > 0 && get_post( $id ) ) {
            return $id;
        }
    }

    $originale = (int) get_post_meta( $origine_id, '_mee_lang_elem_originale', true );

    if ( $originale > 0 && $originale !== $origine_id ) {
        $mappa_originale = get_post_meta( $originale, '_mee_lang_elem_traduzioni', true );

        if ( is_array( $mappa_originale ) && isset( $mappa_originale[ $lingua ] ) ) {
            $id = (int) $mappa_originale[ $lingua ];

            if ( $id > 0 && get_post( $id ) ) {
                return $id;
            }
        }
    }

    return 0;
}

/**
 * Cerca una traduzione nello stesso gruppo lingua.
 *
 * @param int    $origine_id ID originale.
 * @param string $lingua     Lingua di destinazione.
 *
 * @return int
 */
function mee_lang_elementor_cerca_nel_gruppo( $origine_id, $lingua ) {
    $origine_id = (int) $origine_id;
    $lingua     = sanitize_text_field( $lingua );
    $post       = get_post( $origine_id );

    if ( ! $post || '' === $lingua ) {
        return 0;
    }

    if ( ! function_exists( 'mee_lang_gruppo' ) ) {
        return 0;
    }

    $gruppo = (int) mee_lang_gruppo( $origine_id );

    if ( $gruppo <= 0 ) {
        return 0;
    }

    $chiavi_gruppo = array( '_mee_lang_gruppo', '_mee_lang_group', 'mee_lang_gruppo' );
    $chiavi_lingua = array( '_mee_lang_lingua', '_mee_lang_language', 'mee_lang_lingua', 'language' );

    foreach ( $chiavi_gruppo as $chiave_gruppo ) {
        foreach ( $chiavi_lingua as $chiave_lingua ) {
            $trovati = get_posts(
                array(
                    'post_type'      => $post->post_type,
                    'post_status'    => array( 'publish', 'draft', 'private', 'pending' ),
                    'posts_per_page' => 1,
                    'fields'         => 'ids',
                    'meta_query'     => array(
                        array(
                            'key'   => $chiave_gruppo,
                            'value' => $gruppo,
                        ),
                        array(
                            'key'   => $chiave_lingua,
                            'value' => $lingua,
                        ),
                    ),
                )
            );

            if ( ! empty( $trovati ) && isset( $trovati[0] ) ) {
                return (int) $trovati[0];
            }
        }
    }

    return 0;
}

/**
 * Salva la mappa originale -> traduzione e le meta di servizio.
 *
 * @param int    $origine_id    ID originale.
 * @param int    $traduzione_id ID tradotto.
 * @param string $lingua        Lingua della traduzione.
 */
function mee_lang_elementor_salva_mappa( $origine_id, $traduzione_id, $lingua ) {
    $origine_id    = (int) $origine_id;
    $traduzione_id = (int) $traduzione_id;
    $lingua        = sanitize_text_field( $lingua );

    if ( $origine_id <= 0 || $traduzione_id <= 0 || '' === $lingua ) {
        return;
    }

    $mappa = get_post_meta( $origine_id, '_mee_lang_elem_traduzioni', true );

    if ( ! is_array( $mappa ) ) {
        $mappa = array();
    }

    $mappa[ $lingua ] = $traduzione_id;

    update_post_meta( $origine_id, '_mee_lang_elem_traduzioni', $mappa );
    update_post_meta( $traduzione_id, '_mee_lang_elem_originale', $origine_id );

    $chiavi_lingua = array( '_mee_lang_lingua', '_mee_lang_language', 'mee_lang_lingua', 'language' );
    $chiavi_gruppo = array( '_mee_lang_gruppo', '_mee_lang_group', 'mee_lang_gruppo' );

    foreach ( $chiavi_lingua as $chiave ) {
        update_post_meta( $traduzione_id, $chiave, $lingua );
    }

    if ( function_exists( 'mee_lang_gruppo' ) ) {
        $gruppo = (int) mee_lang_gruppo( $origine_id );

        if ( $gruppo > 0 ) {
            foreach ( $chiavi_gruppo as $chiave ) {
                update_post_meta( $traduzione_id, $chiave, $gruppo );
            }
        }
    }
}

/**
 * Restituisce l'ID tradotto di un widget globale o template library.
 *
 * @param int         $widget_id ID originale.
 * @param string|null $lingua    Lingua di destinazione. Se null usa quella corrente.
 *
 * @return int
 */
function mee_lang_elementor_widget_globale_tradotto( $widget_id, $lingua = null ) {
    static $in_corso = array();

    $widget_id = (int) $widget_id;

    if ( $widget_id <= 0 ) {
        return 0;
    }

    if ( ! mee_lang_elementor_e_library_item( $widget_id ) ) {
        return $widget_id;
    }

    if ( null === $lingua || '' === trim( (string) $lingua ) ) {
        if ( function_exists( 'mee_lang_lingua_corrente' ) ) {
            $lingua = mee_lang_lingua_corrente();
        } else {
            $lingua = '';
        }
    }

    $lingua         = sanitize_text_field( $lingua );
    $lingua_origine = mee_lang_elementor_lingua_post( $widget_id );

    if ( $lingua === $lingua_origine ) {
        return $widget_id;
    }

    if ( '' === $lingua ) {
        return $widget_id;
    }

    $chiave_corso = $widget_id . '|' . $lingua;

    if ( isset( $in_corso[ $chiave_corso ] ) ) {
        return $widget_id;
    }

    $esistente = mee_lang_elementor_mappa_traduzione_id( $widget_id, $lingua );

    if ( $esistente > 0 ) {
        return $esistente;
    }

    $da_gruppo = mee_lang_elementor_cerca_nel_gruppo( $widget_id, $lingua );

    if ( $da_gruppo > 0 ) {
        mee_lang_elementor_salva_mappa( $widget_id, $da_gruppo, $lingua );
        return $da_gruppo;
    }

    $in_corso[ $chiave_corso ] = true;

    $traduzione_id = mee_lang_elementor_library_item_crea_traduzione( $widget_id, $lingua, $lingua_origine );

    unset( $in_corso[ $chiave_corso ] );

    if ( $traduzione_id > 0 ) {
        mee_lang_elementor_salva_mappa( $widget_id, $traduzione_id, $lingua );
        return $traduzione_id;
    }

    return $widget_id;
}

/**
 * Crea la traduzione di un elemento della libreria Elementor.
 *
 * @param int         $origine_id      ID originale.
 * @param string      $lingua_dest     Lingua di destinazione.
 * @param string|null $lingua_origine  Lingua di partenza, se gia nota.
 *
 * @return int
 */
function mee_lang_elementor_library_item_crea_traduzione( $origine_id, $lingua_dest, $lingua_origine = null ) {
    $origine_id  = (int) $origine_id;
    $lingua_dest = sanitize_text_field( $lingua_dest );
    $origine     = get_post( $origine_id );

    if ( ! $origine || 'elementor_library' !== $origine->post_type || '' === $lingua_dest ) {
        return 0;
    }

    if ( null === $lingua_origine || '' === trim( (string) $lingua_origine ) ) {
        $lingua_origine = mee_lang_elementor_lingua_post( $origine_id );
    }

    $lingua_origine = sanitize_text_field( $lingua_origine );

    if ( $lingua_dest === $lingua_origine ) {
        return $origine_id;
    }

    $esistente = mee_lang_elementor_mappa_traduzione_id( $origine_id, $lingua_dest );

    if ( $esistente > 0 ) {
        return $esistente;
    }

    // Dati Elementor.
    $raw_dati = get_post_meta( $origine_id, '_elementor_data', true );

    if ( is_string( $raw_dati ) ) {
        $dati_sorgente = json_decode( $raw_dati, true );

        if ( ! is_array( $dati_sorgente ) ) {
            $dati_sorgente = array();
        }
    } elseif ( is_array( $raw_dati ) ) {
        $dati_sorgente = $raw_dati;
    } else {
        $dati_sorgente = array();
    }

    // Prima propagazione degli ID globali gia tradotti, poi traduzione dei testi.
    $dati_per_traduzione = mee_lang_elementor_dati_propaga_lingua( $dati_sorgente, $lingua_dest );
    $dati_tradotti       = mee_lang_elementor_dati_traduci( $dati_per_traduzione, $lingua_origine, $lingua_dest );

    $titolo_tradotto = mee_lang_elementor_traduci_stringa( (string) $origine->post_title, $lingua_origine, $lingua_dest );
    $estratto        = mee_lang_elementor_traduci_stringa( (string) $origine->post_excerpt, $lingua_origine, $lingua_dest );

    $dati_post = array(
        'post_type'    => 'elementor_library',
        'post_status'  => $origine->post_status ? $origine->post_status : 'draft',
        'post_title'   => sanitize_text_field( $titolo_tradotto ),
        'post_excerpt' => sanitize_text_field( $estratto ),
        'post_author'  => $origine->post_author ? (int) $origine->post_author : get_current_user_id(),
        'post_name'    => '',
    );

    $nuovo_id = wp_insert_post( $dati_post, true );

    if ( is_wp_error( $nuovo_id ) || ! $nuovo_id ) {
        return 0;
    }

    $nuovo_id = (int) $nuovo_id;

    // Copia le meta necessarie, esclusi dati interni di traduzione.
    $meta_da_saltare = array(
        '_edit_lock',
        '_edit_last',
        '_wp_old_slug',
        '_mee_lang_elem_traduzioni',
        '_mee_lang_elem_originale',
    );

    $meta_totali = get_post_custom( $origine_id );

    if ( is_array( $meta_totali ) ) {
        foreach ( $meta_totali as $meta_chiave => $valori ) {
            if ( in_array( $meta_chiave, $meta_da_saltare, true ) ) {
                continue;
            }

            if ( '_elementor_data' === $meta_chiave ) {
                continue;
            }

            if ( ! is_array( $valori ) ) {
                continue;
            }

            foreach ( $valori as $valore ) {
                add_post_meta( $nuovo_id, $meta_chiave, maybe_unserialize( $valore ) );
            }
        }
    }

    if ( ! empty( $dati_sorgente ) ) {
        update_post_meta( $nuovo_id, '_elementor_data', wp_slash( wp_json_encode( $dati_tradotti ) ) );
    }

    // Copia le tassonomie collegate.
    $tassonomie = get_object_taxonomies( 'elementor_library', 'names' );

    if ( is_array( $tassonomie ) ) {
        foreach ( $tassonomie as $tassonomia ) {
            $termini = wp_get_post_terms( $origine_id, $tassonomia, array( 'fields' => 'ids' ) );

            if ( ! is_wp_error( $termini ) && ! empty( $termini ) ) {
                wp_set_object_terms( $nuovo_id, $termini, $tassonomia, false );
            }
        }
    }

    // Salva le meta di lingua e gruppo in piu formati, per compatibilita con il plugin.
    $chiavi_lingua = array( '_mee_lang_lingua', '_mee_lang_language', 'mee_lang_lingua', 'language' );
    $chiavi_gruppo = array( '_mee_lang_gruppo', '_mee_lang_group', 'mee_lang_gruppo' );

    foreach ( $chiavi_lingua as $chiave ) {
        update_post_meta( $nuovo_id, $chiave, $lingua_dest );
    }

    if ( function_exists( 'mee_lang_gruppo' ) ) {
        $gruppo = (int) mee_lang_gruppo( $origine_id );

        if ( $gruppo > 0 ) {
            foreach ( $chiavi_gruppo as $chiave ) {
                update_post_meta( $nuovo_id, $chiave, $gruppo );
            }
        }
    }

    mee_lang_elementor_salva_mappa( $origine_id, $nuovo_id, $lingua_dest );

    return $nuovo_id;
}

/**
 * Alias per compatibilita con nomi alternativi.
 */
function mee_lang_elementor_traduci_widget_globale( $widget_id, $lingua = null ) {
    return mee_lang_elementor_widget_globale_tradotto( $widget_id, $lingua );
}

/**
 * Alias per compatibilita con nomi alternativi.
 */
function mee_lang_elementor_globale_tradotto( $widget_id, $lingua = null ) {
    return mee_lang_elementor_widget_globale_tradotto( $widget_id, $lingua );
}

/**
 * Alias per compatibilita con nomi alternativi.
 */
function mee_lang_elementor_template_library_tradotto( $template_id, $lingua = null ) {
    return mee_lang_elementor_widget_globale_tradotto( $template_id, $lingua );
}

/**
 * Filtra i dati Elementor durante la visualizzazione, se il filtro e disponibile.
 *
 * @param mixed $dati       Dati Elementor.
 * @param mixed $documento  Documento Elementor eventuale.
 *
 * @return mixed
 */
function mee_lang_elementor_filtra_dati_documento( $dati, $documento = null ) {
    $post_id = 0;

    if ( is_object( $documento ) ) {
        if ( method_exists( $documento, 'get_main_id' ) ) {
            $post_id = (int) $documento->get_main_id();
        } elseif ( isset( $documento->ID ) ) {
            $post_id = (int) $documento->ID;
        }
    }

    if ( $post_id <= 0 ) {
        if ( function_exists( 'mee_lang_lingua_corrente' ) ) {
            $lingua = mee_lang_lingua_corrente();
        } else {
            $lingua = '';
        }
    } else {
        $lingua = mee_lang_elementor_lingua_post( $post_id );
    }

    $lingua = sanitize_text_field( $lingua );

    if ( '' === $lingua ) {
        return $dati;
    }

    return mee_lang_elementor_dati_propaga_lingua( $dati, $lingua );
}

/**
 * Normalizza una meta dopo il salvataggio di un elemento library.
 *
 * @param int     $post_id ID del post.
 * @param WP_Post $post    Oggetto post.
 * @param bool    $update  Stato di aggiornamento.
 */
function mee_lang_elementor_library_save( $post_id, $post = null, $update = false ) {
    $post_id = (int) $post_id;

    if ( $post_id <= 0 || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( ! $post ) {
        $post = get_post( $post_id );
    }

    if ( ! $post || 'elementor_library' !== $post->post_type ) {
        return;
    }

    $lingua = mee_lang_elementor_lingua_post( $post_id );

    $chiavi_lingua = array( '_mee_lang_lingua', '_mee_lang_language', 'mee_lang_lingua', 'language' );

    foreach ( $chiavi_lingua as $chiave ) {
        if ( '' === (string) get_post_meta( $post_id, $chiave, true ) ) {
            update_post_meta( $post_id, $chiave, $lingua );
        }
    }

    if ( function_exists( 'mee_lang_gruppo' ) ) {
        $gruppo = (int) mee_lang_gruppo( $post_id );

        if ( $gruppo > 0 ) {
            $chiavi_gruppo = array( '_mee_lang_gruppo', '_mee_lang_group', 'mee_lang_gruppo' );

            foreach ( $chiavi_gruppo as $chiave ) {
                if ( '' === (string) get_post_meta( $post_id, $chiave, true ) ) {
                    update_post_meta( $post_id, $chiave, $gruppo );
                }
            }
        }
    }
}

// Hook compatibili con i nomi piu comuni usati da Elementor.
add_action( 'save_post_elementor_library', 'mee_lang_elementor_library_save', 20, 3 );

foreach ( array( 'elementor/document/elements/data', 'elementor/document/elements', 'elementor/elements/data' ) as $mee_lang_hook_elementi ) {
    add_filter( $mee_lang_hook_elementi, 'mee_lang_elementor_filtra_dati_documento', 10, 2 );
}
```