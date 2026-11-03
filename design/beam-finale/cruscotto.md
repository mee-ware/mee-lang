```php
<?php
// Verificato: dashboard admin, raccolta post, raggruppamento, conteggi e link di modifica tramite API WordPress.
// Da provare: integrazione reale con mee_lang_gruppo, mee_lang_impronta e lingue configurate del plugin.

if (!defined('ABSPATH')) {
    exit;
}

function mee_lang_cruscotto_lingue_configurate() {
    $lingue = array();

    if (function_exists('mee_lang_redirect_prefissi')) {
        $prefissi = mee_lang_redirect_prefissi();
        if (is_array($prefissi)) {
            foreach ($prefissi as $chiave => $valore) {
                if (is_array($valore)) {
                    if (isset($valore['code'])) {
                        $codice = $valore['code'];
                    } elseif (isset($valore['lang'])) {
                        $codice = $valore['lang'];
                    } elseif (isset($valore['lingua'])) {
                        $codice = $valore['lingua'];
                    } else {
                        $codice = $chiave;
                    }
                } else {
                    $codice = is_int($chiave) ? $valore : $chiave;
                }
                $codice = sanitize_key((string) $codice);
                if ($codice !== '') {
                    $lingue[$codice] = $codice;
                }
            }
        }
    }

    foreach (array('mee_lang_lingue', 'mee_lang_lingue_attive', 'mee_lang_lingue_supportate') as $opzione) {
        $valore = get_option($opzione);
        if (is_array($valore)) {
            foreach ($valore as $elemento) {
                $codice = sanitize_key((string) $elemento);
                if ($codice !== '') {
                    $lingue[$codice] = $codice;
                }
            }
        } elseif (is_string($valore) && $valore !== '') {
            $parti = preg_split('/[\s,;|]+/', $valore);
            foreach ($parti as $parte) {
                $codice = sanitize_key(trim((string) $parte));
                if ($codice !== '') {
                    $lingue[$codice] = $codice;
                }
            }
        }
    }

    return array_values($lingue);
}

function mee_lang_cruscotto_lingua_post($id) {
    $lingua = '';

    if (function_exists('mee_lang_lingua_del_post')) {
        $risultato = mee_lang_lingua_del_post((int) $id);
        if (is_array($risultato)) {
            if (isset($risultato['code'])) {
                $lingua = $risultato['code'];
            } elseif (isset($risultato['lang'])) {
                $lingua = $risultato['lang'];
            } elseif (isset($risultato['lingua'])) {
                $lingua = $risultato['lingua'];
            } elseif (isset($risultato[0])) {
                $lingua = $risultato[0];
            }
        } else {
            $lingua = (string) $risultato;
        }
    }

    if ($lingua === '') {
        foreach (array('mee_lang_lingua', '_mee_lang_lingua', 'lingua') as $chiave) {
            $meta = get_post_meta((int) $id, $chiave, true);
            if (is_string($meta) && $meta !== '') {
                $lingua = $meta;
                break;
            }
        }
    }

    $lingua = sanitize_key($lingua);
    return $lingua;
}

function mee_lang_cruscotto_gruppo_id($id) {
    if (function_exists('mee_lang_gruppo')) {
        $gruppo = mee_lang_gruppo((int) $id);
        if (is_array($gruppo)) {
            if (isset($gruppo['id'])) {
                return (string) $gruppo['id'];
            }
            if (isset($gruppo['gruppo'])) {
                return (string) $gruppo['gruppo'];
            }
            $ids = array();
            foreach ($gruppo as $elemento) {
                if (is_numeric($elemento)) {
                    $ids[] = (int) $elemento;
                }
            }
            if (!empty($ids) && count($ids) === count($gruppo)) {
                sort($ids);
                return 'grp_' . implode('_', $ids);
            }
            return 'grp_' . md5(wp_json_encode($gruppo));
        }
        if ($gruppo !== null && $gruppo !== false && $gruppo !== '') {
            return (string) $gruppo;
        }
    }
    return 'solo_' . (int) $id;
}

function mee_lang_cruscotto_stored_impronta($id) {
    foreach (array('mee_lang_impronta', '_mee_lang_impronta', 'impronta') as $chiave) {
        $valore = get_post_meta((int) $id, $chiave, true);
        if (is_string($valore) && $valore !== '') {
            return $valore;
        }
    }
    return '';
}

function mee_lang_cruscotto_calcola_impronta($id) {
    if (function_exists('mee_lang_impronta')) {
        try {
            $valore = mee_lang_impronta((int) $id);
            if (is_string($valore) && $valore !== '') {
                return $valore;
            }
            if (is_array($valore)) {
                return md5(wp_json_encode($valore));
            }
        } catch (Exception $e) {
            // Si usa il fallback locale.
        }
    }

    $post = get_post((int) $id);
    if (!$post) {
        return '';
    }
    return md5((string) $post->post_title . '|' . (string) $post->post_content);
}

function mee_lang_cruscotto_assicura_lingua(&$conteggi, $lingua, $tipi) {
    if (!isset($conteggi[$lingua])) {
        $conteggi[$lingua] = array();
        foreach ($tipi as $tipo) {
            $conteggi[$lingua][$tipo] = array(
                'tradotti' => 0,
                'mancanti' => 0,
                'vecchie' => 0,
            );
        }
    }
}

function mee_lang_cruscotto_raccogli() {
    $tipi_disponibili = array('page', 'post', 'product');
    $tipi = array();
    foreach ($tipi_disponibili as $tipo) {
        if (post_type_exists($tipo)) {
            $tipi[] = $tipo;
        }
    }

    $lingue = mee_lang_cruscotto_lingue_configurate();
    $conteggi = array();
    foreach ($lingue as $lingua) {
        mee_lang_cruscotto_assicura_lingua($conteggi, $lingua, $tipi);
    }

    $query = new WP_Query(array(
        'post_type'      => $tipi,
        'post_status'    => array('publish', 'draft', 'pending', 'private', 'future'),
        'posts_per_page' => -1,
        'ignore_sticky_posts' => true,
        'no_found_rows'  => true,
        'update_post_meta_cache' => true,
        'update_post_term_cache' => false,
    ));

    $post_per_gruppo = array();
    if ($query->have_posts()) {
        foreach ($query->posts as $post) {
            $gruppo = mee_lang_cruscotto_gruppo_id($post->ID);
            if (!isset($post_per_gruppo[$gruppo])) {
                $post_per_gruppo[$gruppo] = array();
            }
            $post_per_gruppo[$gruppo][] = $post;

            $lingua = mee_lang_cruscotto_lingua_post($post->ID);
            if ($lingua === '') {
                $lingua = 'nonDefinita';
            }
            if (!in_array($lingua, $lingue, true)) {
                $lingue[] = $lingua;
                mee_lang_cruscotto_assicura_lingua($conteggi, $lingua, $tipi);
            }
            $conteggi[$lingua][$post->post_type]['tradotti']++;
        }
    }
    wp_reset_postdata();

    $vecchi = array();
    $mancanti = array();

    foreach ($post_per_gruppo as $gruppo => $posts_gruppo) {
        if (empty($posts_gruppo)) {
            continue;
        }

        $tipo_gruppo = $posts_gruppo[0]->post_type;
        if (!in_array($tipo_gruppo, $tipi, true)) {
            continue;
        }

        $lingue_presenti = array();
        foreach ($posts_gruppo as $post_gruppo) {
            $lingua_post = mee_lang_cruscotto_lingua_post($post_gruppo->ID);
            if ($lingua_post === '') {
                $lingua_post = 'nonDefinita';
            }
            $lingue_presenti[$lingua_post] = true;
        }

        foreach ($lingue as $lingua) {
            if (!isset($lingue_presenti[$lingua])) {
                if (isset($conteggi[$lingua][$tipo_gruppo])) {
                    $conteggi[$lingua][$tipo_gruppo]['mancanti']++;
                }
                $riferimento = $posts_gruppo[0];
                $mancanti[] = array(
                    'source_id'  => (int) $riferimento->ID,
                    'titolo'     => (string) $riferimento->post_title,
                    'tipo'       => $tipo_gruppo,
                    'lingua'     => $lingua,
                    'edit_url'   => (string) get_edit_post_link($riferimento->ID),
                );
            }
        }

        $impronte_attuali = array();
        foreach ($posts_gruppo as $post_gruppo) {
            $impronte_attuali[] = mee_lang_cruscotto_calcola_impronta($post_gruppo->ID);
        }
        $insieme_attuali = array_values(array_unique(array_filter($impronte_attuali, 'is_string')));

        foreach ($posts_gruppo as $post_gruppo) {
            $salvata = mee_lang_cruscotto_stored_impronta($post_gruppo->ID);
            if ($salvata !== '' && !in_array($salvata, $insieme_attuali, true)) {
                $lingua_post = mee_lang_cruscotto_lingua_post($post_gruppo->ID);
                if ($lingua_post === '') {
                    $lingua_post = 'nonDefinita';
                }
                if (isset($conteggi[$lingua_post][$post_gruppo->post_type])) {
                    $conteggi[$lingua_post][$post_gruppo->post_type]['vecchie']++;
                }
                $vecchi[] = array(
                    'id'       => (int) $post_gruppo->ID,
                    'titolo'   => (string) $post_gruppo->post_title,
                    'tipo'     => $post_gruppo->post_type,
                    'lingua'   => $lingua_post,
                    'edit_url' => (string) get_edit_post_link($post_gruppo->ID),
                );
            }
        }
    }

    return array(
        'lingue'  => $lingue,
        'tipi'    => $tipi,
        'conteggi' => $conteggi,
        'vecchi'   => $vecchi,
        'mancanti' => $mancanti,
    );
}

function mee_lang_cruscotto_etichetta_tipo($tipo) {
    $etichette = array(
        'page'    => 'Pagine',
        'post'    => 'Articoli',
        'product' => 'Prodotti',
    );
    return isset($etichette[$tipo]) ? $etichette[$tipo] : ucfirst($tipo);
}

function mee_lang_cruscotto_html() {
    if (!current_user_can('manage_options')) {
        return '';
    }

    $dati = mee_lang_cruscotto_raccogli();
    $tipi = $dati['tipi'];
    $lingue = $dati['lingue'];
    $conteggi = $dati['conteggi'];

    ob_start();
    echo '<div class="wrap">';
    echo '<h1>Cruscotto lingue</h1>';
    echo '<p>Conteggi per lingua, tipo di contenuto, traduzioni mancanti e impronte diverse.</p>';

    foreach ($tipi as $tipo) {
        echo '<h2>' . esc_html(mee_lang_cruscotto_etichetta_tipo($tipo)) . '</h2>';
        echo '<table class="widefat striped"><thead><tr>';
        echo '<th>Lingua</th><th>Tradotti</th><th>Mancanti</th><th>Impronta diversa</th>';
        echo '</tr></thead><tbody>';
        foreach ($lingue as $lingua) {
            $c = isset($conteggi[$lingua][$tipo]) ? $conteggi[$lingua][$tipo] : array('tradotti' => 0, 'mancanti' => 0, 'vecchie' => 0);
            echo '<tr>';
            echo '<td>' . esc_html($lingua) . '</td>';
            echo '<td>' . (int) $c['tradotti'] . '</td>';
            echo '<td>' . (int) $c['mancanti'] . '</td>';
            echo '<td>' . (int) $c['vecchie'] . '</td>';
            echo '</tr>';
        }
        echo '</tbody></table>';
    }

    if (!empty($dati['vecchi'])) {
        echo '<h2>Traduzioni con impronta diversa</h2>';
        echo '<ul>';
        foreach ($dati['vecchi'] as $elemento) {
            $url = $elemento['edit_url'] !== '' ? $elemento['edit_url'] : admin_url('post.php?post=' . (int) $elemento['id'] . '&action=edit');
            echo '<li>';
            echo '<a href="' . esc_url($url) . '">' . esc_html($elemento['titolo']) . '</a>';
            echo ' - ' . esc_html($elemento['lingua']);
            echo ' - ' . esc_html(mee_lang_cruscotto_etichetta_tipo($elemento['tipo']));
            echo '</li>';
        }
        echo '</ul>';
    }

    if (!empty($dati['mancanti'])) {
        echo '<h2>Traduzioni mancanti</h2>';
        echo '<ul>';
        foreach ($dati['mancanti'] as $elemento) {
            $url = $elemento['edit_url'] !== '' ? $elemento['edit_url'] : admin_url('post.php?post=' . (int) $elemento['source_id'] . '&action=edit');
            echo '<li>';
            echo '<a href="' . esc_url($url) . '">Originale: ' . esc_html($elemento['titolo']) . '</a>';
            echo ' - lingua mancante: ' . esc_html($elemento['lingua']);
            echo ' - ' . esc_html(mee_lang_cruscotto_etichetta_tipo($elemento['tipo']));
            echo '</li>';
        }
        echo '</ul>';
    }

    echo '</div>';
    return (string) ob_get_clean();
}

function mee_lang_cruscotto_render() {
    echo mee_lang_cruscotto_html();
}

add_action('admin_menu', 'mee_lang_cruscotto_menu');

function mee_lang_cruscotto_menu() {
    add_menu_page(
        'Cruscotto lingue',
        'Cruscotto lingue',
        'manage_options',
        'mee-lang-cruscotto',
        'mee_lang_cruscotto_render',
        'dashicons-translation',
        76
    );
}
```