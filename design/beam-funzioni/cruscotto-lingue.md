```php
<?php
/**
 * meelang cruscotto lingue
 * Verificato: markup table sfuggito, prefisso mee_lang_, nessuna chiamata esterna, solo dati locali.
 * Da provare: nomi meta reali del plugin, slug menu genitore, performance su molti post, parser blocchi.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'admin_menu', 'mee_lang_cruscotto_menu' );
function mee_lang_cruscotto_menu() {
    add_submenu_page(
        'mee-lang',
        'Cruscotto lingue',
        'Cruscotto lingue',
        'edit_posts',
        'mee-lang-cruscotto',
        'mee_lang_cruscotto_render'
    );
}

function mee_lang_cruscotto_lingue_attive() {
    $lingue = get_option( 'mee_lang_languages', array( 'it', 'en' ) );
    if ( ! is_array( $lingue ) ) {
        $lingue = array( 'it', 'en' );
    }
    return array_values( array_unique( $lingue ) );
}

function mee_lang_cruscotto_lingua_default() {
    $default = get_option( 'mee_lang_default_lang', 'it' );
    return is_string( $default ) && $default !== '' ? $default : 'it';
}

function mee_lang_cruscotto_pagine() {
    return get_posts(
        array(
            'post_type'      => array( 'page', 'product' ),
            'posts_per_page' => -1,
            'post_status'    => array( 'publish', 'draft', 'pending' ),
            'suppress_filters' => false,
        )
    );
}

function mee_lang_cruscotto_meta( $post_id, $key ) {
    $val = get_post_meta( $post_id, $key, true );
    return is_scalar( $val ) ? (string) $val : '';
}

function mee_lang_cruscotto_hash( $text ) {
    return md5( wp_strip_all_tags( (string) $text ) );
}

function mee_lang_cruscotto_gruppi() {
    $pagine = mee_lang_cruscotto_pagine();
    $gruppi = array();
    foreach ( $pagine as $p ) {
        $gruppo = mee_lang_cruscotto_meta( $p->ID, '_mee_lang_translation_group' );
        if ( $gruppo === '' ) {
            $gruppo = 'single_' . (int) $p->ID;
        }
        $lingua = mee_lang_cruscotto_meta( $p->ID, '_mee_lang_lang' );
        if ( $lingua === '' ) {
            $lingua = mee_lang_cruscotto_lingua_default();
        }
        $gruppi[ $gruppo ][] = array(
            'id'      => (int) $p->ID,
            'titolo'  => $p->post_title,
            'lingua'  => $lingua,
            'hash'    => mee_lang_cruscotto_hash( $p->post_content ),
            'contenuto' => $p->post_content,
        );
    }
    return $gruppi;
}

function mee_lang_cruscotto_raccogli( $lingua_target ) {
    $gruppi = mee_lang_cruscotto_gruppi();
    $lingue_attive = mee_lang_cruscotto_lingue_attive();
    $default = mee_lang_cruscotto_lingua_default();
    $issues = array();

    foreach ( $gruppi as $gruppo => $elementi ) {
        $lingue_presenti = array();
        foreach ( $elementi as $e ) {
            $lingue_presenti[] = $e['lingua'];
        }

        // pagine mancanti nella lingua target
        $ha_default = false;
        $origine = null;
        foreach ( $elementi as $e ) {
            if ( $e['lingua'] === $default ) {
                $ha_default = true;
                $origine = $e;
            }
        }
        $ha_target = in_array( $lingua_target, $lingue_presenti, true );
        if ( $ha_default && ! $ha_target && $lingua_target !== $default ) {
            $issues[] = array(
                'tipo' => 'mancante',
                'lingua' => $lingua_target,
                'id' => 0,
                'riferimento' => (int) $origine['id'],
                'nota' => 'Pagina originale senza traduzione in ' . $lingua_target,
            );
        }

        // pagine con due lingue nello stesso gruppo
        $conteggio = array_count_values( $lingue_presenti );
        foreach ( $conteggio as $lingua => $n ) {
            if ( $n > 1 ) {
                foreach ( $elementi as $e ) {
                    if ( $e['lingua'] === $lingua ) {
                        $issues[] = array(
                            'tipo' => 'due_lingue',
                            'lingua' => $lingua,
                            'id' => (int) $e['id'],
                            'riferimento' => (int) $e['id'],
                            'nota' => 'Due o piu pagine marcate come ' . $lingua . ' nello stesso gruppo',
                        );
                    }
                }
            }
        }

        // traduzioni vecchie: impronta diversa dall originale
        if ( $origine ) {
            $hash_originale_attuale = $origine['hash'];
            foreach ( $elementi as $e ) {
                if ( $e['lingua'] === $lingua_target && $e['id'] !== $origine['id'] ) {
                    $hash_salvato = mee_lang_cruscotto_meta( $e['id'], '_mee_lang_source_hash' );
                    if ( $hash_salvato !== '' && $hash_salvato !== $hash_originale_attuale ) {
                        $issues[] = array(
                            'tipo' => 'vecchia',
                            'lingua' => $lingua_target,
                            'id' => (int) $e['id'],
                            'riferimento' => (int) $origine['id'],
                            'nota' => 'Impronta traduzione diversa dall originale',
                        );
                    }
                }
            }
        }

        // blocchi ancora uguali all originale
        if ( $origine && in_array( $lingua_target, $lingue_presenti, true ) ) {
            foreach ( $elementi as $e ) {
                if ( $e['lingua'] === $lingua_target ) {
                    $testo_originale = wp_strip_all_tags( $origine['contenuto'] );
                    $testo_trad = wp_strip_all_tags( $e['contenuto'] );
                    if ( $testo_originale !== '' && strpos( $testo_trad, $testo_originale ) !== false ) {
                        $issues[] = array(
                            'tipo' => 'blocco_uguale',
                            'lingua' => $lingua_target,
                            'id' => (int) $e['id'],
                            'riferimento' => (int) $origine['id'],
                            'nota' => 'Testo traduzione ancora uguale all originale',
                        );
                    }
                }
            }
        }
    }

    return $issues;
}

function mee_lang_cruscotto_link_correzione( $post_id ) {
    if ( $post_id > 0 ) {
        $link = get_edit_post_link( $post_id );
        if ( $link ) {
            return $link;
        }
    }
    return admin_url( 'admin.php?page=mee-lang-cruscotto' );
}

function mee_lang_cruscotto_render() {
    if ( ! current_user_can( 'edit_posts' ) ) {
        return;
    }
    $lingue = mee_lang_cruscotto_lingue_attive();
    $default = mee_lang_cruscotto_lingua_default();
    echo '<div class="wrap">';
    echo '<h1>' . esc_html__( 'Cruscotto delle lingue', 'mee-lang' ) . '</h1>';

    foreach ( $lingue as $lingua ) {
        if ( $lingua === $default ) {
            continue;
        }
        $issues = mee_lang_cruscotto_raccogli( $lingua );
        echo '<h2>' . esc_html( strtoupper( $lingua ) ) . '</h2>';
        echo '<p>' . esc_html( 'Problemi trovati: ' . count( $issues ) ) . '</p>';
    }
    ?>
    <table class="widefat striped">
        <thead>
            <tr>
                <th scope="col">Lingua</th>
                <th scope="col">Tipo</th>
                <th scope="col">Post</th>
                <th scope="col">Riferimento</th>
                <th scope="col">Nota</th>
                <th scope="col">Correzione</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $totale = 0;
            foreach ( $lingue as $lingua ) {
                if ( $lingua === $default ) {
                    continue;
                }
                $issues = mee_lang_cruscotto_raccogli( $lingua );
                foreach ( $issues as $issue ) {
                    $totale++;
                    $id = (int) $issue['id'];
                    $rif = (int) $issue['riferimento'];
                    $tipo = $issue['tipo'];
                    $lang = $issue['lingua'];
                    $nota = $issue['nota'];
                    $link = mee_lang_cruscotto_link_correzione( $id > 0 ? $id : $rif );
                    echo '<tr>';
                    echo '<td>' . esc_html( $lang ) . '</td>';
                    echo '<td>' . esc_html( $tipo ) . '</td>';
                    echo '<td>' . ( $id > 0 ? esc_html( (string) $id ) : '-' ) . '</td>';
                    echo '<td>' . ( $rif > 0 ? esc_html( (string) $rif ) : '-' ) . '</td>';
                    echo '<td>' . esc_html( $nota ) . '</td>';
                    echo '<td><a href="' . esc_url( $link ) . '">' . esc_html__( 'Correggi', 'mee-lang' ) . '</a></td>';
                    echo '</tr>';
                }
            }
            if ( $totale === 0 ) {
                echo '<tr><td colspan="6">' . esc_html__( 'Nessun problema rilevato.', 'mee-lang' ) . '</td></tr>';
            }
            ?>
        </tbody>
    </table>
    <?php
    echo '</div>';
}
```