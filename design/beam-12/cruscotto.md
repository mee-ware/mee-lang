```php
<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('mee_lang_cruscotto_normalizza_lingue')) {
    function mee_lang_cruscotto_normalizza_lingue($input) {
        $lingue = array();

        if (!is_array($input)) {
            return $lingue;
        }

        foreach ($input as $chiave => $valore) {
            $slug = '';
            $nome = '';

            if (is_string($valore) && $valore !== '') {
                if (is_int($chiave)) {
                    $slug = $valore;
                    $nome = $valore;
                } else {
                    $slug = (string) $chiave;
                    $nome = $valore;
                }
            } elseif (is_array($valore)) {
                if (isset($valore['slug'])) {
                    $slug = $valore['slug'];
                } elseif (isset($valore['codice'])) {
                    $slug = $valore['codice'];
                } elseif (isset($valore['code'])) {
                    $slug = $valore['code'];
                } elseif (isset($valore['lingua'])) {
                    $slug = $valore['lingua'];
                } else {
                    $slug = (string) $chiave;
                }

                if (isset($valore['nome'])) {
                    $nome = $valore['nome'];
                } elseif (isset($valore['name'])) {
                    $nome = $valore['name'];
                } elseif (isset($valore['label'])) {
                    $nome = $valore['label'];
                } else {
                    $nome = $slug;
                }
            } else {
                continue;
            }

            $slug = sanitize_key($slug);

            if ($slug === '') {
                continue;
            }

            if (!is_string($nome) || $nome === '') {
                $nome = strtoupper($slug);
            }

            if (!isset($lingue[$slug])) {
                $lingue[$slug] = $nome;
            }
        }

        return $lingue;
    }
}

if (!function_exists('mee_lang_cruscotto_raccogli_lingue')) {
    function mee_lang_cruscotto_raccogli_lingue() {
        $lingue = array();

        $aggiungi = function ($input) use (&$lingue) {
            $normalizzate = mee_lang_cruscotto_normalizza_lingue($input);
            foreach ($normalizzate as $slug => $nome) {
                if (!isset($lingue[$slug])) {
                    $lingue[$slug] = $nome;
                }
            }
        };

        $funzioni = array(
            'mee_lang_lingue_disponibili',
            'mee_lang_lingue_attive',
            'mee_lang_get_lingue',
            'mee_lang_lingue',
        );

        foreach ($funzioni as $funzione) {
            if (function_exists($funzione)) {
                try {
                    $risultato = call_user_func($funzione);
                } catch (Exception $errore) {
                    $risultato = null;
                }
                $aggiungi($risultato);
            }
        }

        $globali = array('mee_lang_lingue', 'mee_lang_lingue_abilitate', 'mee_lang_languages', 'mee_langs');
        foreach ($globali as $nome_globale) {
            if (isset($GLOBALS[$nome_globale]) && is_array($GLOBALS[$nome_globale])) {
                $aggiungi($GLOBALS[$nome_globale]);
            }
        }

        $opzioni = array(
            'mee_lang_lingue',
            'mee_lang_lingue_abilitate',
            'mee_lang_impostazioni',
            'mee_lang_opzioni',
            'mee_lang_options',
            'mee_lang_settings',
        );

        foreach ($opzioni as $opzione) {
            $valore = get_option($opzione);
            if (!is_array($valore)) {
                continue;
            }
            if (isset($valore['lingue']) && is_array($valore['lingue'])) {
                $aggiungi($valore['lingue']);
            } elseif (isset($valore['languages']) && is_array($valore['languages'])) {
                $aggiungi($valore['languages']);
            } else {
                $aggiungi($valore);
            }
        }

        $tassonomie = array('mee_lang_lingua', 'lingua', 'language', 'languages');
        foreach ($tassonomie as $tassonomia) {
            if (!taxonomy_exists($tassonomia)) {
                continue;
            }
            $termini = get_terms(array('taxonomy' => $tassonomia, 'hide_empty' => false));
            if (is_wp_error($termini) || !is_array($termini)) {
                continue;
            }
            foreach ($termini as $termine) {
                $slug = sanitize_key($termine->slug);
                if ($slug !== '' && !isset($lingue[$slug])) {
                    $lingue[$slug] = $termine->name;
                }
            }
        }

        if (function_exists('mee_lang_lingua_corrente')) {
            try {
                $corrente = mee_lang_lingua_corrente();
            } catch (Exception $errore) {
                $corrente = '';
            }
            if (is_string($corrente) && $corrente !== '') {
                $slug = sanitize_key($corrente);
                if ($slug !== '' && !isset($lingue[$slug])) {
                    $lingue[$slug] = strtoupper($slug);
                }
            }
        }

        $tipi_post = get_post_types(array('public' => true), 'names');
        if (!is_array($tipi_post) || empty($tipi_post)) {
            $tipi_post = array('post', 'page');
        }

        $ids_post = get_posts(array(
            'post_type' => $tipi_post,
            'post_status' => 'any',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'no_found_rows' => true,
        ));

        if (is_array($ids_post)) {
            foreach ($ids_post as $id_post) {
                $lingua_post = mee_lang_lingua_del_post((int) $id_post);
                if (is_string($lingua_post) && $lingua_post !== '') {
                    $slug = sanitize_key($lingua_post);
                    if ($slug !== '' && !isset($lingue[$slug])) {
                        $lingue[$slug] = strtoupper($slug);
                    }
                }
            }
        }

        if (empty($lingue)) {
            $lingue['it'] = 'Italiano';
        }

        ksort($lingue, SORT_STRING);

        return $lingue;
    }
}

if (!function_exists('mee_lang_cruscotto_lingua_predefinita')) {
    function mee_lang_cruscotto_lingua_predefinita($lingue) {
        $chiavi = array(
            'mee_lang_lingua_predefinita',
            'mee_lang_lingua_default',
            'mee_lang_default_language',
            'default_language',
            'lingua_predefinita',
        );

        foreach ($chiavi as $chiave) {
            $valore = get_option($chiave);
            if (is_string($valore) && $valore !== '') {
                $slug = sanitize_key($valore);
                if ($slug !== '' && isset($lingue[$slug])) {
                    return $slug;
                }
            }
        }

        if (isset($lingue['it'])) {
            return 'it';
        }

        $codici = array_keys($lingue);
        return !empty($codici) ? (string) $codici[0] : 'it';
    }
}

if (!function_exists('mee_lang_cruscotto_timestamp_modifica')) {
    function mee_lang_cruscotto_timestamp_modifica($post) {
        $tempo = get_post_modified_time('U', true, $post);
        if (!$tempo) {
            $tempo = get_post_modified_time('U', false, $post);
        }
        return (int) $tempo;
    }
}

if (!function_exists('mee_lang_cruscotto_dati')) {
    function mee_lang_cruscotto_dati() {
        $lingue = mee_lang_cruscotto_raccogli_lingue();
        $lingua_predefinita = mee_lang_cruscotto_lingua_predefinita($lingue);

        $tradotte = array();
        $vecchie = array();
        $mancanti = array();

        foreach ($lingue as $slug => $nome) {
            $tradotte[$slug] = array();
            $vecchie[$slug] = array();
            $mancanti[$slug] = array();
        }

        $tipi_post = get_post_types(array('public' => true), 'names');
        if (!is_array($tipi_post) || empty($tipi_post)) {
            $tipi_post = array('post', 'page');
        }

        $posts = get_posts(array(
            'post_type' => $tipi_post,
            'post_status' => array('publish', 'draft', 'pending', 'private', 'future'),
            'posts_per_page' => -1,
            'no_found_rows' => true,
        ));

        if (!is_array($posts)) {
            $posts = array();
        }

        $gruppi = array();

        foreach ($posts as $post) {
            $lingua_post = mee_lang_lingua_del_post($post->ID);
            if (!is_string($lingua_post) || $lingua_post === '') {
                $lingua_post = $lingua_predefinita;
            }
            $lingua_post = sanitize_key($lingua_post);
            if ($lingua_post === '') {
                $lingua_post = $lingua_predefinita;
            }

            $gruppo = mee_lang_gruppo($post->ID);
            if (empty($gruppo)) {
                $gruppo = $post->ID;
            }
            $gruppo = (string) $gruppo;

            if (!isset($gruppi[$gruppo])) {
                $gruppi[$gruppo] = array();
            }

            $gruppi[$gruppo][] = array(
                'id' => (int) $post->ID,
                'lingua' => $lingua_post,
                'post' => $post,
            );
        }

        foreach ($gruppi as $id_gruppo => $elementi) {
            if (empty($elementi)) {
                continue;
            }

            $sorgente = null;

            foreach ($elementi as $elemento) {
                if ($elemento['lingua'] === $lingua_predefinita) {
                    $sorgente = $elemento;
                    break;
                }
            }

            if ($sorgente === null) {
                $ordinati = $elementi;
                usort($ordinati, function ($a, $b) {
                    return $a['id'] - $b['id'];
                });
                $sorgente = $ordinati[0];
            }

            $lingua_sorgente = $sorgente['lingua'];

            if (!isset($lingue[$lingua_sorgente])) {
                $lingue[$lingua_sorgente] = strtoupper($lingua_sorgente);
                if (!isset($tradotte[$lingua_sorgente])) {
                    $tradotte[$lingua_sorgente] = array();
                }
                if (!isset($vecchie[$lingua_sorgente])) {
                    $vecchie[$lingua_sorgente] = array();
                }
                if (!isset($mancanti[$lingua_sorgente])) {
                    $mancanti[$lingua_sorgente] = array();
                }
            }

            foreach ($lingue as $slug_lingua => $nome_lingua) {
                if ($slug_lingua === $lingua_sorgente) {
                    continue;
                }

                $traduzione = null;

                foreach ($elementi as $elemento) {
                    if ($elemento['lingua'] === $slug_lingua) {
                        $traduzione = $elemento;
                        break;
                    }
                }

                if ($traduzione !== null) {
                    $tempo_sorgente = mee_lang_cruscotto_timestamp_modifica($sorgente['post']);
                    $tempo_traduzione = mee_lang_cruscotto_timestamp_modifica($traduzione['post']);

                    if ($tempo_traduzione < $tempo_sorgente) {
                        $vecchie[$slug_lingua][] = (int) $traduzione['id'];
                    } else {
                        $tradotte[$slug_lingua][] = (int) $traduzione['id'];
                    }
                } else {
                    $tipo_post = get_post_type($sorgente['id']);
                    if (!is_string($tipo_post) || $tipo_post === '' || !post_type_exists($tipo_post)) {
                        $tipo_post = 'post';
                    }

                    $mancanti[$slug_lingua][] = array(
                        'id' => (int) $sorgente['id'],
                        'gruppo' => $id_gruppo,
                        'tipo' => $tipo_post,
                        'lingua' => $slug_lingua,
                    );
                }
            }
        }

        return array(
            'lingue' => $lingue,
            'lingua_predefinita' => $lingua_predefinita,
            'tradotte' => $tradotte,
            'vecchie' => $vecchie,
            'mancanti' => $mancanti,
        );
    }
}

if (!function_exists('mee_lang_cruscotto_link_modifica')) {
    function mee_lang_cruscotto_link_modifica($id) {
        $id = (int) $id;
        $url = get_edit_post_link($id);
        $titolo = get_the_title($id);

        if (!is_string($titolo) || $titolo === '') {
            $titolo = 'Senza titolo';
        }

        $etichetta = $titolo . ' (#' . $id . ')';

        if (is_string($url) && $url !== '') {
            return '<a href="' . esc_url($url) . '">' . esc_html($etichetta) . '</a>';
        }

        return esc_html($etichetta);
    }
}

if (!function_exists('mee_lang_cruscotto_lista_ids')) {
    function mee_lang_cruscotto_lista_ids($ids) {
        $ids = is_array($ids) ? $ids : array();
        $ids = array_values(array_unique(array_map('intval', $ids)));

        if (empty($ids)) {
            return '0';
        }

        $elementi = array();
        foreach ($ids as $id) {
            $elementi[] = '<li>' . mee_lang_cruscotto_link_modifica($id) . '</li>';
        }

        return '<span>' . (int) count($ids) . '</span><ul class="mee-lang-cruscotto-lista">' . implode('', $elementi) . '</ul>';
    }
}

if (!function_exists('mee_lang_cruscotto_lista_mancanti')) {
    function mee_lang_cruscotto_lista_mancanti($elementi) {
        $elementi = is_array($elementi) ? $elementi : array();

        if (empty($elementi)) {
            return '0';
        }

        $visti = array();
        $unici = array();

        foreach ($elementi as $elemento) {
            $id = isset($elemento['id']) ? (int) $elemento['id'] : 0;
            if ($id <= 0 || isset($visti[$id])) {
                continue;
            }
            $visti[$id] = true;
            $unici[] = $elemento;
        }

        if (empty($unici)) {
            return '0';
        }

        $righe = array();

        foreach ($unici as $elemento) {
            $id = (int) $elemento['id'];
            $parti = array();
            $parti[] = mee_lang_cruscotto_link_modifica($id);

            $tipo_post = isset($elemento['tipo']) && is_string($elemento['tipo']) ? $elemento['tipo'] : 'post';
            if (!post_type_exists($tipo_post)) {
                $tipo_post = 'post';
            }

            $gruppo = isset($elemento['gruppo']) ? (string) $elemento['gruppo'] : '';
            $lingua = isset($elemento['lingua']) && is_string($elemento['lingua']) ? sanitize_key($elemento['lingua']) : '';

            if ($gruppo !== '' && $lingua !== '') {
                $url_nuova = add_query_arg(array(
                    'post_type' => $tipo_post,
                    'mee_lang_lingua' => $lingua,
                    'mee_lang_gruppo' => $gruppo,
                ), admin_url('post-new.php'));

                $parti[] = '<a href="' . esc_url($url_nuova) . '">Crea traduzione</a>';
            }

            $righe[] = '<li>' . implode(' - ', $parti) . '</li>';
        }

        return '<span>' . (int) count($unici) . '</span><ul class="mee-lang-cruscotto-lista">' . implode('', $righe) . '</ul>';
    }
}

if (!function_exists('mee_lang_cruscotto')) {
    function mee_lang_cruscotto() {
        if (!current_user_can('edit_posts')) {
            wp_die('Non disponi dei permessi necessari.');
        }

        $dati = mee_lang_cruscotto_dati();
        $lingue = $dati['lingue'];
        ?>
        <div class="wrap">
            <h1>Cruscotto delle lingue</h1>
            <p>Lingua di riferimento: <?php echo esc_html($dati['lingua_predefinita']); ?></p>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th scope="col">Lingua</th>
                        <th scope="col">Tradotte</th>
                        <th scope="col">Mancanti</th>
                        <th scope="col">Vecchie</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lingue as $slug => $nome) : ?>
                        <tr>
                            <th scope="row"><?php echo esc_html($nome . ' (' . $slug . ')'); ?></th>
                            <td><?php echo mee_lang_cruscotto_lista_ids($dati['tradotte'][$slug]); ?></td>
                            <td><?php echo mee_lang_cruscotto_lista_mancanti($dati['mancanti'][$slug]); ?></td>
                            <td><?php echo mee_lang_cruscotto_lista_ids($dati['vecchie'][$slug]); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
}

if (!function_exists('mee_lang_cruscotto_registra_menu')) {
    function mee_lang_cruscotto_registra_menu() {
        add_menu_page(
            'Cruscotto delle lingue',
            'Cruscotto lingue',
            'edit_posts',
            'mee-lang-cruscotto',
            'mee_lang_cruscotto',
            'dashicons-translation',
            75
        );
    }
    add_action('admin_menu', 'mee_lang_cruscotto_registra_menu');
}

if (!function_exists('mee_lang_pagina_cruscotto')) {
    function mee_lang_pagina_cruscotto() {
        mee_lang_cruscotto();
    }
}

if (!function_exists('mee_lang_render_cruscotto')) {
    function mee_lang_render_cruscotto() {
        mee_lang_cruscotto();
    }
}
```