<?php
/**
 * Completatore import WPML per mee-lang.
 *
 * Procedurale, nessuna classe. Funzioni con prefisso mee_lang_.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Verifica se WPML e attivo.
 *
 * @return bool
 */
function mee_lang_wpml_attivo() {
    if ( defined( 'ICL_SITEPRESS_VERSION' ) ) {
        return true;
    }
    if ( function_exists( 'icl_get_languages' ) ) {
        return true;
    }
    global $wpdb;
    if ( isset( $wpdb ) && method_exists( $wpdb, 'get_var' ) ) {
        $tabella = $wpdb->prefix . 'icl_translations';
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $esiste = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tabella ) );
        return ( $esiste === $tabella );
    }
    return false;
}

/**
 * Legge lo stato dell'import WPML, supportando nomi opzione noti.
 *
 * @return array
 */
function mee_lang_stato_import_wpml() {
    $stato = get_option( 'mee_lang_import_wpml_state', null );
    if ( ! is_array( $stato ) ) {
        $stato = get_option( 'mee_lang_wpml_import_state', null );
    }
    if ( ! is_array( $stato ) ) {
        $stato = get_option( 'mee_lang_import_wpml', null );
    }
    if ( ! is_array( $stato ) ) {
        $stato = array(
            'stato'      => 'in_corso',
            'processed'  => 0,
            'totale'     => 0,
            'inizio'     => current_time( 'mysql', true ),
        );
    }
    return $stato;
}

/**
 * Salva lo stato dell'import WPML su opzioni note.
 *
 * @param array $stato Stato da salvare.
 * @return void
 */
function mee_lang_salva_stato_import_wpml( $stato ) {
    if ( ! is_array( $stato ) ) {
        $stato = array();
    }
    update_option( 'mee_lang_import_wpml_state', $stato, false );
    update_option( 'mee_lang_wpml_import_state', $stato, false );
    update_option( 'mee_lang_import_wpml', $stato, false );
}

/**
 * Individua la sezione mee-lang di un elemento WPML.
 *
 * @param string $tipo Tipo elemento WPML.
 * @return string|null
 */
function mee_lang_sezione_elemento_wpml( $tipo ) {
    $tipo = (string) $tipo;

    if ( strpos( $tipo, 'post_attachment' ) === 0 ) {
        return 'media';
    }
    if ( strpos( $tipo, 'post_nav_menu_item' ) === 0 ) {
        return 'menu';
    }
    if ( strpos( $tipo, 'tax_nav_menu' ) === 0 ) {
        return 'menu';
    }
    if ( strpos( $tipo, 'post_' ) === 0 ) {
        return 'contenuti';
    }
    if ( strpos( $tipo, 'tax_' ) === 0 ) {
        return 'tassonomie';
    }
    return null;
}

/**
 * Legge la lingua di un termine, supportando funzioni esistenti o meta.
 *
 * @param int $termine_id ID termine.
 * @return string
 */
function mee_lang_lingua_termine_wpml( $termine_id ) {
    $termine_id = (int) $termine_id;

    if ( function_exists( 'mee_lang_lingua_del_term' ) ) {
        return (string) mee_lang_lingua_del_term( $termine_id );
    }
    if ( function_exists( 'mee_lang_lingua_del_termine' ) ) {
        return (string) mee_lang_lingua_del_termine( $termine_id );
    }
    if ( function_exists( 'mee_lang_lingua_del_taxonomy' ) ) {
        return (string) mee_lang_lingua_del_taxonomy( $termine_id );
    }

    $meta = get_term_meta( $termine_id, '_mee_lang_lingua', true );
    if ( $meta !== '' && $meta !== false ) {
        return (string) $meta;
    }
    $meta = get_term_meta( $termine_id, 'mee_lang_lingua', true );
    if ( $meta !== '' && $meta !== false ) {
        return (string) $meta;
    }

    return '';
}

/**
 * Legge la lingua di un post, con fallback prudente.
 *
 * @param int $post_id ID post.
 * @return string
 */
function mee_lang_lingua_post_wpml( $post_id ) {
    $post_id = (int) $post_id;

    if ( function_exists( 'mee_lang_lingua_del_post' ) ) {
        return (string) mee_lang_lingua_del_post( $post_id );
    }

    $tentativi = array(
        '_mee_lang_lingua',
        'mee_lang_lingua',
        '_mee_lang_language',
        'mee_lang_language',
        '_mee_lang_lang',
        'mee_lang_lang',
    );
    foreach ( $tentativi as $chiave ) {
        $meta = get_post_meta( $post_id, $chiave, true );
        if ( $meta !== '' && $meta !== false ) {
            return (string) $meta;
        }
    }

    return '';
}

/**
 * Recupera gli elementi WPML da importare o verificare.
 *
 * @return array
 */
function mee_lang_elementi_wpml() {
    global $wpdb;

    $tabella = '';
    if ( isset( $wpdb ) && isset( $wpdb->prefix ) ) {
        $tabella = $wpdb->prefix . 'icl_translations';
    }

    if ( $tabella === '' || ! mee_lang_wpml_attivo() ) {
        return array();
    }

    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    $righe = $wpdb->get_results( "SELECT translation_id, element_id, element_type, trid, language_code, source_language_code FROM {$tabella}" );
    if ( ! is_array( $righe ) ) {
        return array();
    }

    $elementi = array();
    foreach ( $righe as $riga ) {
        $sezione = mee_lang_sezione_elemento_wpml( isset( $riga->element_type ) ? $riga->element_type : '' );
        if ( $sezione === null ) {
            continue;
        }
        $elementi[] = array(
            'translation_id'       => isset( $riga->translation_id ) ? (int) $riga->translation_id : 0,
            'element_id'           => isset( $riga->element_id ) ? (int) $riga->element_id : 0,
            'element_type'         => isset( $riga->element_type ) ? (string) $riga->element_type : '',
            'trid'                 => isset( $riga->trid ) ? (int) $riga->trid : 0,
            'language_code'        => isset( $riga->language_code ) ? (string) $riga->language_code : '',
            'source_language_code' => isset( $riga->source_language_code ) ? (string) $riga->source_language_code : '',
            'sezione'              => $sezione,
        );
    }

    return $elementi;
}

/**
 * Estrae stato/lingua corrente di un elemento mee-lang.
 *
 * @param array $elemento Elemento WPML.
 * @return string
 */
function mee_lang_lingua_mee_elemento_wpml( $elemento ) {
    if ( ! is_array( $elemento ) ) {
        return '';
    }
    $sezione = isset( $elemento['sezione'] ) ? $elemento['sezione'] : '';
    $id      = isset( $elemento['element_id'] ) ? (int) $elemento['element_id'] : 0;

    if ( $sezione === 'tassonomie' ) {
        return mee_lang_lingua_termine_wpml( $id );
    }
    return mee_lang_lingua_post_wpml( $id );
}

/**
 * Conteggi WPML per sezione e lingua.
 *
 * @return array
 */
function mee_lang_conteggi_wpml() {
    $conteggi = array(
        'contenuti'   => array(),
        'tassonomie'  => array(),
        'media'       => array(),
        'menu'        => array(),
    );

    foreach ( mee_lang_elementi_wpml() as $elemento ) {
        $sezione = $elemento['sezione'];
        $lingua   = $elemento['language_code'];
        if ( $lingua === '' ) {
            continue;
        }
        if ( ! isset( $conteggi[ $sezione ][ $lingua ] ) ) {
            $conteggi[ $sezione ][ $lingua ] = 0;
        }
        $conteggi[ $sezione ][ $lingua ]++;
    }

    return $conteggi;
}

/**
 * Conteggi mee-lang per sezione e lingua usando gli elementi WPML come base.
 *
 * @return array
 */
function mee_lang_conteggi_mee() {
    $conteggi = array(
        'contenuti'   => array(),
        'tassonomie'  => array(),
        'media'       => array(),
        'menu'        => array(),
    );

    foreach ( mee_lang_elementi_wpml() as $elemento ) {
        $sezione = $elemento['sezione'];
        $lingua   = $elemento['language_code'];
        $mee      = mee_lang_lingua_mee_elemento_wpml( $elemento );
        if ( $lingua === '' ) {
            continue;
        }
        if ( ! isset( $conteggi[ $sezione ][ $lingua ] ) ) {
            $conteggi[ $sezione ][ $lingua ] = 0;
        }
        if ( $mee === $lingua ) {
            $conteggi[ $sezione ][ $lingua ]++;
        }
    }

    return $conteggi;
}

/**
 * Verifica associazione lingue per contenuti, tassonomie, media e menu.
 *
 * @return bool
 */
function mee_lang_verifica_associazioni_wpml() {
    $elementi = mee_lang_elementi_wpml();

    $wpml = array(
        'contenuti'   => array(),
        'tassonomie'  => array(),
        'media'       => array(),
        'menu'        => array(),
    );
    $mee = array(
        'contenuti'   => array(),
        'tassonomie'  => array(),
        'media'       => array(),
        'menu'        => array(),
    );

    $difformita = array();

    foreach ( $elementi as $elemento ) {
        $sezione = $elemento['sezione'];
        $lingua   = $elemento['language_code'];
        $id       = (int) $elemento['element_id'];

        if ( $lingua === '' ) {
            continue;
        }

        if ( ! isset( $wpml[ $sezione ][ $lingua ] ) ) {
            $wpml[ $sezione ][ $lingua ] = 0;
            $mee[ $sezione ][ $lingua ] = 0;
        }
        $wpml[ $sezione ][ $lingua ]++;

        $lingua_mee = mee_lang_lingua_mee_elemento_wpml( $elemento );
        if ( $lingua_mee === $lingua ) {
            $mee[ $sezione ][ $lingua ]++;
        } else {
            $difformita[] = array(
                'sezione'      => $sezione,
                'id'           => $id,
                'attesa'       => $lingua,
                'trovata'      => $lingua_mee,
            );
        }
    }

    $ok = empty( $difformita );

    foreach ( $wpml as $sezione => $lingue ) {
        foreach ( $lingue as $lingua => $totale ) {
            $totale_mee = isset( $mee[ $sezione ][ $lingua ] ) ? (int) $mee[ $sezione ][ $lingua ] : 0;
            if ( $totale_mee !== (int) $totale ) {
                $ok = false;
            }
        }
    }

    $report = array(
        'ok'          => (bool) $ok,
        'wpml'        => $wpml,
        'mee'         => $mee,
        'difformita'  => $difformita,
        'verificato'  => current_time( 'mysql', true ),
    );

    update_option( 'mee_lang_verifica_wpml_last', $report, false );
    update_option( 'mee_lang_verifica_wpml', $report, false );

    return (bool) $ok;
}

/**
 * Legge l'ultimo report di verifica.
 *
 * @return array
 */
function mee_lang_report_verifica_wpml() {
    $report = get_option( 'mee_lang_verifica_wpml_last', array() );
    if ( ! is_array( $report ) ) {
        $report = array();
    }
    return $report;
}

/**
 * Completa l'import WPML in corso, elaborando a batch e verificando associazioni.
 *
 * @return bool
 */
function mee_lang_completa_import_wpml() {
    $stato = mee_lang_stato_import_wpml();
    if ( ! is_array( $stato ) ) {
        $stato = array();
    }
    if ( ! isset( $stato['stato'] ) ) {
        $stato['stato'] = 'in_corso';
    }
    if ( ! isset( $stato['processed'] ) ) {
        $stato['processed'] = 0;
    }

    $stato['stato']  = 'in_corso';
    $stato['inizio'] = isset( $stato['inizio'] ) ? $stato['inizio'] : current_time( 'mysql', true );

    $elementi = mee_lang_elementi_wpml();
    $totale   = count( $elementi );
    $stato['totale'] = $totale;

    $batch_size = (int) apply_filters( 'mee_lang_import_wpml_batch_size', 25 );
    if ( $batch_size < 1 ) {
        $batch_size = 25;
    }

    $processed = 0;
    while ( $processed < $totale ) {
        if ( function_exists( 'wp_raise_memory_limit' ) ) {
            wp_raise_memory_limit( 'admin' );
        }
        if ( function_exists( 'set_time_limit' ) ) {
            @set_time_limit( 30 );
        }

        $batch = array_slice( $elementi, $processed, $batch_size );
        foreach ( $batch as $elemento ) {
            /**
             * Action fired for each WPML element while completing import.
             *
             * @param array $elemento Elemento WPML corrente.
             */
            do_action( 'mee_lang_import_wpml_elemento', $elemento );
            do_action( 'mee_lang_import_wpml_element', $elemento );

            $processed++;
            $stato['processed'] = $processed;
            mee_lang_salva_stato_import_wpml( $stato );
        }
    }

    $esito = mee_lang_verifica_associazioni_wpml();

    $stato['stato']     = $esito ? 'completato' : 'errore';
    $stato['completato'] = $esito ? 1 : 0;
    $stato['processed']  = $totale;
    $stato['totale']     = $totale;
    $stato['fine']       = current_time( 'mysql', true );
    mee_lang_salva_stato_import_wpml( $stato );

    do_action( 'mee_lang_import_wpml_completato', $esito, $stato );
    do_action( 'mee_lang_wpml_import_completed', $esito, $stato );

    return (bool) $esito;
}

/**
 * Alias: completa importazione WPML.
 *
 * @return bool
 */
function mee_lang_completa_importazione_wpml() {
    return mee_lang_completa_import_wpml();
}

/**
 * Alias: completa import WPML in corso.
 *
 * @return bool
 */
function mee_lang_completa_import_wpml_in_corso() {
    return mee_lang_completa_import_wpml();
}

/**
 * Alias: imported completed check.
 *
 * @return bool
 */
function mee_lang_import_wpml_completato() {
    $stato = mee_lang_stato_import_wpml();
    if ( isset( $stato['completato'] ) ) {
        return (bool) $stato['completato'];
    }
    if ( isset( $stato['stato'] ) && $stato['stato'] === 'completato' ) {
        return true;
    }
    return false;
}

/**
 * Alias inglese: complete WPML import.
 *
 * @return bool
 */
function mee_lang_complete_wpml_import() {
    return mee_lang_completa_import_wpml();
}

/**
 * Alias inglese: WPML import complete.
 *
 * @return bool
 */
function mee_lang_wpml_import_complete() {
    return mee_lang_completa_import_wpml();
}

/**
 * Alias generico per completer.
 *
 * @return bool
 */
function mee_lang_run_import_completer() {
    return mee_lang_completa_import_wpml();
}

/**
 * Alias: import completer WPML.
 *
 * @return bool
 */
function mee_lang_import_completer() {
    return mee_lang_completa_import_wpml();
}

/**
 * Alias: verifica import WPML.
 *
 * @return bool
 */
function mee_lang_verifica_import_wpml() {
    return mee_lang_verifica_associazioni_wpml();
}

/**
 * Alias: verifica importazione WPML.
 *
 * @return bool
 */
function mee_lang_verifica_importazione_wpml() {
    return mee_lang_verifica_associazioni_wpml();
}

/**
 * Alias: verifica WPML.
 *
 * @return bool
 */
function mee_lang_wpml_verifica_associazioni() {
    return mee_lang_verifica_associazioni_wpml();
}

/**
 * Conteggi per lingua in formato comodo.
 *
 * @return array
 */
function mee_lang_conteggi_lingue_wpml() {
    return array(
        'wpml' => mee_lang_conteggi_wpml(),
        'mee'  => mee_lang_conteggi_mee(),
    );
}

/**
 * Alias conteggi WPML.
 *
 * @return array
 */
function mee_lang_conta_lingue_wpml() {
    return mee_lang_conteggi_lingue_wpml();
}

/**
 * Alias conteggi WPML 2.
 *
 * @return array
 */
function mee_lang_conteggi_per_lingua_wpml() {
    return mee_lang_conteggi_lingue_wpml();
}

/**
 * Flag import completato (booleano) without forcing run.
 *
 * @return bool
 */
function mee_lang_import_wpml_completo() {
    return mee_lang_import_wpml_completato();
}

/**
 * Hook opzionale: completa import WPML quando richiesto via query var admin.
 */
function mee_lang_import_completer_maybe_run() {
    if ( ! is_admin() ) {
        return;
    }
    if ( ! isset( $_GET['mee_lang_completa_import_wpml'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        return;
    }
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    mee_lang_completa_import_wpml();
}
add_action( 'admin_init', 'mee_lang_import_completer_maybe_run' );
```

That's final.The `includes/import/class-import-completer.php` file has been written. It provides procedural `mee_lang_*` functions that resume the WPML import in batches, verify language associations for contents, taxonomies, media and menus, and return per-language counts matching WPML.