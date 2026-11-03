```php
<?php
// Verificato: modulo procedurale, guard lingua/hash, traduzione JSON Elementor, global widget e meta WordPress.
// Da provare su sito vero: nomi meta reali del plugin, hook disponibili, prestazioni scansione post.

if (!defined('ABSPATH')) {
    exit;
}

function mee_lang_elementor_lingua_corrente_modulo() {
    if (function_exists('mee_lang_lingua_corrente')) {
        $lingua = (string) mee_lang_lingua_corrente();
        if ($lingua !== '') {
            return $lingua;
        }
    }
    if (function_exists('pll_current_language')) {
        $lingua = (string) pll_current_language();
        if ($lingua !== '') {
            return $lingua;
        }
    }
    if (defined('ICL_LANGUAGE_CODE')) {
        $lingua = (string) ICL_LANGUAGE_CODE;
        if ($lingua !== '') {
            return $lingua;
        }
    }
    return '';
}

function mee_lang_elementor_lingua_post($post_id) {
    $post_id = (int) $post_id;
    if ($post_id <= 0) {
        return '';
    }
    $lingua = (string) get_post_meta($post_id, '_mee_lang_lingua', true);
    if ($lingua !== '') {
        return $lingua;
    }
    if (function_exists('pll_get_post_language')) {
        $lingua = (string) pll_get_post_language($post_id);
        if ($lingua !== '') {
            return $lingua;
        }
    }
    return '';
}

function mee_lang_elementor_e_lista($valore) {
    if (!is_array($valore)) {
        return false;
    }
    $indice = 0;
    foreach ($valore as $chiave => $item) {
        if ($chiave !== $indice) {
            return false;
        }
        $indice++;
    }
    return true;
}

function mee_lang_elementor_chiavi_testo() {
    return array(
        'title', 'heading', 'sub_heading', 'editor', 'text', 'description',
        'caption', 'alt', 'button', 'button_text', 'link_text', 'read_more',
        'read_more_text', 'placeholder', 'label', 'tooltip', 'prefix', 'suffix',
        'message', 'success_message', 'error_message', 'html', 'content',
        'empty', 'no_results', 'search_placeholder', 'older', 'newer', 'cta'
    );
}

function mee_lang_elementor_chiave_testo($chiave) {
    if (!is_string($chiave)) {
        return false;
    }
    return in_array($chiave, mee_lang_elementor_chiavi_testo(), true);
}

function mee_lang_elementor_chiave_url($chiave) {
    if (!is_string($chiave)) {
        return false;
    }
    return in_array($chiave, array('url', 'href', 'website', 'website_url', 'link', 'address', 'page_link'), true);
}

function mee_lang_elementor_chiavi_riferimento_globale() {
    return array('template_id', 'global_widget_id', '_elementor_global_widget', 'widget_id', 'post_id');
}

function mee_lang_elementor_post_tradotto($post_id, $lingua_dest) {
    $post_id = (int) $post_id;
    if ($post_id <= 0 || $lingua_dest === '') {
        return 0;
    }
    if (mee_lang_elementor_lingua_post($post_id) === $lingua_dest) {
        return $post_id;
    }

    $meta_possibili = array('_mee_lang_traduzioni', '_mee_lang_translations');
    foreach ($meta_possibili as $meta) {
        $valore = get_post_meta($post_id, $meta, true);
        if (is_array($valore) && isset($valore[$lingua_dest]) && (int) $valore[$lingua_dest] > 0) {
            return (int) $valore[$lingua_dest];
        }
    }

    $tipo = get_post_type($post_id);
    if ($tipo === false || $tipo === '') {
        $tipo = 'any';
    }
    $query = new WP_Query(array(
        'post_type'      => $tipo,
        'post_status'    => 'any',
        'posts_per_page' => 1,
        'fields'         => 'ids',
        'meta_query'     => array(
            'relation' => 'AND',
            array('key' => '_mee_lang_lingua', 'value' => $lingua_dest),
            array('key' => '_mee_lang_translation_of', 'value' => (string) $post_id),
        ),
    ));
    if (!empty($query->posts)) {
        return (int) $query->posts[0];
    }

    $query2 = new WP_Query(array(
        'post_type'      => $tipo,
        'post_status'    => 'any',
        'posts_per_page' => 1,
        'fields'         => 'ids',
        'meta_query'     => array(
            'relation' => 'AND',
            array('key' => '_mee_lang_lingua', 'value' => $lingua_dest),
            array('key' => '_mee_lang_tradotto_da', 'value' => (string) $post_id),
        ),
    ));
    if (!empty($query2->posts)) {
        return (int) $query2->posts[0];
    }
    return 0;
}

function mee_lang_elementor_traduci_url($url, $da, $a) {
    if (!is_string($url) || $url === '') {
        return $url;
    }
    $parti = wp_parse_url($url);
    if (!is_array($parti)) {
        return $url;
    }
    $host = isset($parti['host']) ? (string) $parti['host'] : '';
    $host_sito = (string) wp_parse_url(home_url(), PHP_URL_HOST);
    if ($host !== '' && $host !== $host_sito) {
        return $url;
    }
    $post_id = (int) url_to_postid($url);
    if ($post_id <= 0) {
        return $url;
    }
    $tradotto = mee_lang_elementor_post_tradotto($post_id, $a);
    if ($tradotto <= 0 || $tradotto === $post_id) {
        return $url;
    }
    $nuovo = get_permalink($tradotto);
    if (!$nuovo) {
        return $url;
    }
    if (!empty($parti['query'])) {
        parse_str($parti['query'], $args);
        if (is_array($args) && !empty($args)) {
            $nuovo = add_query_arg($args, $nuovo);
        }
    }
    if (!empty($parti['fragment'])) {
        $nuovo .= '#' . $parti['fragment'];
    }
    return esc_url_raw($nuovo);
}

function mee_lang_elementor_traduci_ricorsivo($chiave, $valore, $da, $a) {
    if (is_array($valore)) {
        $resultato = array();
        foreach ($valore as $k => $v) {
            $resultato[$k] = mee_lang_elementor_traduci_ricorsivo($k, $v, $da, $a);
        }
        return $resultato;
    }
    if (!is_string($valore)) {
        return $valore;
    }
    if ($chiave === '__globals__') {
        return $valore;
    }
    if (mee_lang_elementor_chiave_url($chiave)) {
        return mee_lang_elementor_traduci_url($valore, $da, $a);
    }
    if (mee_lang_elementor_chiave_testo($chiave)) {
        if (trim($valore) === '') {
            return $valore;
        }
        return mee_lang_traduci_testo($valore, $da, $a);
    }
    return $valore;
}

function mee_lang_elementor_traduci_impostazioni($impostazioni, $da, $a, $tipo_widget) {
    if (!is_array($impostazioni)) {
        return $impostazioni;
    }
    $resultato = array();
    foreach ($impostazioni as $chiave => $valore) {
        if ($chiave === '__globals__') {
            $resultato[$chiave] = $valore;
            continue;
        }
        $resultato[$chiave] = mee_lang_elementor_traduci_ricorsivo($chiave, $valore, $da, $a);
    }

    if ($tipo_widget === 'global') {
        $chiave_riferimento = '';
        foreach (mee_lang_elementor_chiavi_riferimento_globale() as $chiave) {
            if (isset($impostazioni[$chiave]) && is_numeric($impostazioni[$chiave])) {
                $chiave_riferimento = $chiave;
                break;
            }
        }
        if ($chiave_riferimento !== '') {
            $vecchio = (int) $impostazioni[$chiave_riferimento];
            $nuovo = mee_lang_elementor_traduci_template_globale($vecchio, $a, $da);
            if ($nuovo > 0) {
                $resultato[$chiave_riferimento] = $nuovo;
            }
        }
    }
    return $resultato;
}

function mee_lang_elementor_traduci_lista_elementi($elementi, $da, $a) {
    if (!is_array($elementi)) {
        return $elementi;
    }
    $resultato = array();
    foreach ($elementi as $elemento) {
        $resultato[] = mee_lang_elementor_traduci_singolo_elemento($elemento, $da, $a);
    }
    return $resultato;
}

function mee_lang_elementor_traduci_singolo_elemento($elemento, $da, $a) {
    if (!is_array($elemento)) {
        return $elemento;
    }
    $tipo_widget = isset($elemento['widgetType']) ? (string) $elemento['widgetType'] : '';
    if (isset($elemento['settings']) && is_array($elemento['settings'])) {
        $elemento['settings'] = mee_lang_elementor_traduci_impostazioni($elemento['settings'], $da, $a, $tipo_widget);
    }
    if (isset($elemento['elements']) && is_array($elemento['elements'])) {
        $elemento['elements'] = mee_lang_elementor_traduci_lista_elementi($elemento['elements'], $da, $a);
    }
    return $elemento;
}

function mee_lang_elementor_traduci_dati($dati, $da, $a) {
    if (!is_array($dati)) {
        return $dati;
    }
    if (isset($dati['elType'])) {
        return mee_lang_elementor_traduci_singolo_elemento($dati, $da, $a);
    }
    if (mee_lang_elementor_e_lista($dati)) {
        return mee_lang_elementor_traduci_lista_elementi($dati, $da, $a);
    }
    return mee_lang_elementor_traduci_impostazioni($dati, $da, $a, '');
}

function mee_lang_elementor_sostituisci_riferimento_globale($dati, $id_vecchio, $id_nuovo) {
    if (!is_array($dati)) {
        return $dati;
    }
    $resultato = array();
    foreach ($dati as $chiave => $valore) {
        if (is_array($valore)) {
            if (isset($valore['elType'], $valore['widgetType']) && (string) $valore['widgetType'] === 'global') {
                if (isset($valore['settings']) && is_array($valore['settings'])) {
                    foreach (mee_lang_elementor_chiavi_riferimento_globale() as $riferimento) {
                        if (isset($valore['settings'][$riferimento]) && (string) $valore['settings'][$riferimento] === (string) $id_vecchio) {
                            $valore['settings'][$riferimento] = (int) $id_nuovo;
                        }
                    }
                }
            }
            $resultato[$chiave] = mee_lang_elementor_sostituisci_riferimento_globale($valore, $id_vecchio, $id_nuovo);
        } else {
            $resultato[$chiave] = $valore;
        }
    }
    return $resultato;
}

function mee_lang_elementor_propaga_riferimento_globale($id_vecchio, $id_nuovo, $lingua_dest) {
    $id_vecchio = (int) $id_vecchio;
    $id_nuovo = (int) $id_nuovo;
    if ($id_vecchio <= 0 || $id_nuovo <= 0 || $id_vecchio === $id_nuovo) {
        return;
    }
    $posts = get_posts(array(
        'post_type'      => 'any',
        'post_status'    => 'any',
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'meta_key'       => '_elementor_data',
    ));
    if (!is_array($posts)) {
        return;
    }
    foreach ($posts as $post_id) {
        $post_id = (int) $post_id;
        if ($lingua_dest !== '') {
            $lingua_post = mee_lang_elementor_lingua_post($post_id);
            if ($lingua_post !== '' && $lingua_post !== $lingua_dest) {
                continue;
            }
        }
        $raw = (string) get_post_meta($post_id, '_elementor_data', true);
        if ($raw === '') {
            continue;
        }
        $dati = json_decode($raw, true);
        if (!is_array($dati)) {
            continue;
        }
        $nuovi = mee_lang_elementor_sostituisci_riferimento_globale($dati, $id_vecchio, $id_nuovo);
        if (wp_json_encode($nuovi) === wp_json_encode($dati)) {
            continue;
        }
        update_post_meta($post_id, '_elementor_data', wp_slash(json_encode($nuovi, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
        delete_post_meta($post_id, '_elementor_css');
    }
}

function mee_lang_elementor_traduci_template_globale($template_id, $lingua_dest, $lingua_origine) {
    static $cache = array();
    $template_id = (int) $template_id;
    if ($template_id <= 0) {
        return 0;
    }
    $lingua_dest = sanitize_key((string) $lingua_dest);
    if ($lingua_dest === '') {
        return $template_id;
    }
    if ($lingua_origine === '') {
        $lingua_origine = mee_lang_elementor_lingua_post($template_id);
    }
    if ($lingua_origine === '') {
        $lingua_origine = mee_lang_elementor_lingua_corrente_modulo();
    }
    if ($lingua_dest === $lingua_origine) {
        return $template_id;
    }

    $chiave_cache = $template_id . ':' . $lingua_dest;
    if (isset($cache[$chiave_cache])) {
        return (int) $cache[$chiave_cache];
    }

    $esistente = (int) get_post_meta($template_id, '_mee_lang_traduzione_' . $lingua_dest, true);
    if ($esistente > 0 && get_post($esistente)) {
        $cache[$chiave_cache] = $esistente;
        return $esistente;
    }

    $origine = (int) get_post_meta($template_id, '_mee_lang_tradotto_da', true);
    if ($origine > 0 && $origine !== $template_id) {
        $via_origine = (int) get_post_meta($origine, '_mee_lang_traduzione_' . $lingua_dest, true);
        if ($via_origine > 0 && get_post($via_origine)) {
            update_post_meta($template_id, '_mee_lang_traduzione_' . $lingua_dest, $via_origine);
            $cache[$chiave_cache] = $via_origine;
            return $via_origine;
        }
    }

    $post = get_post($template_id);
    if (!$post || $post->post_type !== 'elementor_library') {
        return $template_id;
    }
    if (mee_lang_elementor_lingua_post($template_id) === $lingua_dest) {
        return $template_id;
    }

    $nuovo_id = wp_insert_post(array(
        'post_type'   => $post->post_type,
        'post_status' => $post->post_status,
        'post_title'  => mee_lang_traduci_testo($post->post_title, $lingua_origine, $lingua_dest),
        'post_content'=> mee_lang_traduci_testo($post->post_content, $lingua_origine, $lingua_dest),
        'post_excerpt'=> mee_lang_traduci_testo($post->post_excerpt, $lingua_origine, $lingua_dest),
        'post_author' => $post->post_author,
        'post_parent' => 0,
        'menu_order'  => $post->menu_order,
    ), true);

    if (is_wp_error($nuovo_id) || (int) $nuovo_id <= 0) {
        return $template_id;
    }
    $nuovo_id = (int) $nuovo_id;

    $da_ignorare = array('_edit_lock', '_edit_last', '_elementor_data', '_elementor_css', '_mee_lang_lingua', '_mee_lang_tradotto_da', '_mee_lang_source_hash');
    $tutti_meta = get_post_custom($template_id);
    if (is_array($tutti_meta)) {
        foreach ($tutti_meta as $chiave => $valori) {
            if (in_array($chiave, $da_ignorare, true)) {
                continue;
            }
            if (strpos($chiave, '_mee_lang_traduzione_') === 0) {
                continue;
            }
            foreach (array_unique($valori) as $valore) {
                add_post_meta($nuovo_id, $chiave, maybe_unserialize($valore));
            }
        }
    }

    $raw_dati = (string) get_post_meta($template_id, '_elementor_data', true);
    $dati = json_decode($raw_dati, true);
    if (is_array($dati)) {
        $dati = mee_lang_elementor_traduci_dati($dati, $lingua_origine, $lingua_dest);
        update_post_meta($nuovo_id, '_elementor_data', wp_slash(json_encode($dati, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
    } else {
        update_post_meta($nuovo_id, '_elementor_data', $raw_dati);
    }

    delete_post_meta($nuovo_id, '_elementor_css');
    update_post_meta($nuovo_id, '_mee_lang_lingua', $lingua_dest);
    update_post_meta($nuovo_id, '_mee_lang_tradotto_da', $template_id);
    update_post_meta($nuovo_id, '_mee_lang_source_hash', md5($raw_dati));
    update_post_meta($template_id, '_mee_lang_traduzione_' . $lingua_dest, $nuovo_id);

    mee_lang_elementor_propaga_riferimento_globale($template_id, $nuovo_id, $lingua_dest);

    $cache[$chiave_cache] = $nuovo_id;
    return $nuovo_id;
}

function mee_lang_elementor_traduci_dati_post($post_id, $da, $a) {
    $post_id = (int) $post_id;
    if ($post_id <= 0) {
        return null;
    }
    $raw = (string) get_post_meta($post_id, '_elementor_data', true);
    if ($raw === '') {
        return null;
    }
    $dati = json_decode($raw, true);
    if (!is_array($dati)) {
        return null;
    }
    return mee_lang_elementor_traduci_dati($dati, $da, $a);
}

function mee_lang_elementor_dopo_traduzione_post($post_origine, $post_dest, $lingua_dest) {
    $post_origine = (int) $post_origine;
    $post_dest = (int) $post_dest;
    if ($post_origine <= 0 || $post_dest <= 0 || $lingua_dest === '') {
        return;
    }
    $lingua_origine = mee_lang_elementor_lingua_post($post_origine);
    if ($lingua_origine === '' || $lingua_origine === $lingua_dest) {
        return;
    }
    $dati = mee_lang_elementor_traduci_dati_post($post_origine, $lingua_origine, $lingua_dest);
    if (!is_array($dati)) {
        return;
    }
    update_post_meta($post_dest, '_elementor_data', wp_slash(json_encode($dati, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
    delete_post_meta($post_dest, '_elementor_css');
}

add_action('mee_lang_dopo_traduzione_post', 'mee_lang_elementor_dopo_traduzione_post', 10, 3);

add_filter('mee_lang_traduci_elementor_data', 'mee_lang_elementor_traduci_dati_filter', 10, 3);
function mee_lang_elementor_traduci_dati_filter($dati, $da, $a) {
    if (!is_array($dati)) {
        return $dati;
    }
    return mee_lang_elementor_traduci_dati($dati, $da, $a);
}
```