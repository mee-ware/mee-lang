```php
<?php
/**
 * Gestione widget globali Elementor e template di elementor_library.
 * Traduzione una sola volta con propagazione e guardia anti-doppia traduzione.
 */

if (!defined('ABSPATH')) {
    exit;
}

$GLOBALS['mee_lang_elementor_globale_in_corso'] = false;

function mee_lang_elementor_globale_meta_traduzioni() {
    return '_mee_lang_elementor_globale_traduzioni';
}

function mee_lang_elementor_globale_meta_hash() {
    return '_mee_lang_elementor_globale_hash';
}

function mee_lang_elementor_globale_meta_lingua() {
    return '_mee_lang_elementor_globale_lingua';
}

function mee_lang_elementor_globale_guardia($id, $lingua_dest = '') {
    $id = absint($id);
    if (!$id) {
        return false;
    }
    if ($lingua_dest === '') {
        $lingua_dest = mee_lang_lingua_corrente();
    }
    $lingua_dest = sanitize_key($lingua_dest);
    $mappa = get_post_meta($id, mee_lang_elementor_globale_meta_traduzioni(), true);
    if (is_array($mappa) && isset($mappa[$lingua_dest]) && absint($mappa[$lingua_dest]) > 0) {
        return false;
    }
    return true;
}

function mee_lang_elementor_globale_da_tradurre($id, $lingua_dest = '') {
    return mee_lang_elementor_globale_guardia($id, $lingua_dest);
}

function mee_lang_elementor_globale_segna_tradotto($id, $lingua_dest, $id_tradotto) {
    $id = absint($id);
    $id_tradotto = absint($id_tradotto);
    if (!$id || !$id_tradotto) {
        return;
    }
    $lingua_dest = sanitize_key($lingua_dest);
    $mappa = get_post_meta($id, mee_lang_elementor_globale_meta_traduzioni(), true);
    if (!is_array($mappa)) {
        $mappa = array();
    }
    $mappa[$lingua_dest] = $id_tradotto;
    update_post_meta($id, mee_lang_elementor_globale_meta_traduzioni(), $mappa);
}

function mee_lang_elementor_globale_trova_per_lingua($gruppo, $lingua) {
    $lingua = sanitize_key($lingua);
    $ids = get_posts(array(
        'post_type' => 'elementor_library',
        'post_status' => 'any',
        'numberposts' => -1,
        'fields' => 'ids',
        'no_found_rows' => true,
    ));
    if (!is_array($ids)) {
        return 0;
    }
    foreach ($ids as $candidato) {
        $candidato = absint($candidato);
        if (!$candidato) {
            continue;
        }
        if ((string) mee_lang_gruppo($candidato) !== (string) $gruppo) {
            continue;
        }
        if (sanitize_key(mee_lang_lingua_del_post($candidato)) === $lingua) {
            return $candidato;
        }
    }
    return 0;
}

function mee_lang_elementor_globale_chiave_e_testo($chiave) {
    if (!is_string($chiave)) {
        return false;
    }
    $chiave = strtolower(trim($chiave));
    if ($chiave === '') {
        return false;
    }
    $esatte = array(
        'title', 'text', 'editor', 'description', 'button_text', 'caption',
        'alt', 'placeholder', 'label', 'content', 'heading', 'subtitle',
        'prefix', 'suffix', 'tooltip', 'badge', 'value', 'before_text',
        'after_text', 'html',
    );
    if (in_array($chiave, $esatte, true)) {
        return true;
    }
    foreach (array('text', 'title', 'content', 'desc', 'caption', 'label', 'heading') as $ago) {
        if (strpos($chiave, $ago) !== false) {
            return true;
        }
    }
    return false;
}

function mee_lang_elementor_globale_traduci_dati($dati, $da, $a) {
    if (!is_array($dati)) {
        return $dati;
    }
    $risultato = array();
    foreach ($dati as $chiave => $valore) {
        if (is_string($chiave) && mee_lang_elementor_globale_chiave_e_testo($chiave) && is_string($valore) && trim($valore) !== '') {
            if (filter_var($valore, FILTER_VALIDATE_URL)) {
                $risultato[$chiave] = $valore;
            } else {
                $risultato[$chiave] = mee_lang_traduci_testo($valore, $da, $a);
            }
        } else {
            $risultato[$chiave] = mee_lang_elementor_globale_traduci_dati($valore, $da, $a);
        }
    }
    return $risultato;
}

function mee_lang_elementor_globale_traduci_library($origine_id, $lingua_dest = '') {
    $origine_id = absint($origine_id);
    if (!$origine_id) {
        return 0;
    }
    if ($lingua_dest === '') {
        $lingua_dest = mee_lang_lingua_corrente();
    }
    $lingua_dest = sanitize_key($lingua_dest);
    $lingua_origine = sanitize_key(mee_lang_lingua_del_post($origine_id));
    if ($lingua_origine === '') {
        $lingua_origine = 'it';
    }
    if ($lingua_origine === $lingua_dest) {
        return $origine_id;
    }

    $mappa = get_post_meta($origine_id, mee_lang_elementor_globale_meta_traduzioni(), true);
    if (is_array($mappa) && isset($mappa[$lingua_dest])) {
        $esistente = absint($mappa[$lingua_dest]);
        if ($esistente && get_post_status($esistente)) {
            return $esistente;
        }
    }

    $gruppo = mee_lang_gruppo($origine_id);
    $trovato = mee_lang_elementor_globale_trova_per_lingua($gruppo, $lingua_dest);
    if ($trovato) {
        mee_lang_elementor_globale_segna_tradotto($origine_id, $lingua_dest, $trovato);
        return $trovato;
    }

    if (!mee_lang_elementor_globale_guardia($origine_id, $lingua_dest)) {
        return $origine_id;
    }

    $origine = get_post($origine_id);
    if (!$origine || $origine->post_type !== 'elementor_library') {
        return $origine_id;
    }

    $GLOBALS['mee_lang_elementor_globale_in_corso'] = true;

    $data_originale = get_post_meta($origine_id, '_elementor_data', true);
    $data_tradotta = $data_originale;
    if (is_string($data_originale) && trim($data_originale) !== '') {
        $decodificato = json_decode($data_originale, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decodificato)) {
            $tradotto = mee_lang_elementor_globale_traduci_dati($decodificato, $lingua_origine, $lingua_dest);
            $codificato = wp_json_encode($tradotto);
            if (is_string($codificato)) {
                $data_tradotta = $codificato;
            }
        }
    }

    $titolo = '';
    if (!empty($origine->post_title)) {
        $titolo = mee_lang_traduci_testo($origine->post_title, $lingua_origine, $lingua_dest);
    }
    $excerpt = '';
    if (!empty($origine->post_excerpt)) {
        $excerpt = mee_lang_traduci_testo($origine->post_excerpt, $lingua_origine, $lingua_dest);
    }

    $nuovo_id = wp_insert_post(array(
        'post_title' => $titolo,
        'post_name' => $origine->post_name,
        'post_type' => 'elementor_library',
        'post_status' => ($origine->post_status === 'publish' || $origine->post_status === 'private') ? $origine->post_status : 'draft',
        'post_author' => $origine->post_author,
        'post_excerpt' => $excerpt,
        'post_parent' => $origine->post_parent,
        'menu_order' => $origine->menu_order,
        'comment_status' => $origine->comment_status,
        'ping_status' => $origine->ping_status,
    ), true);

    $GLOBALS['mee_lang_elementor_globale_in_corso'] = false;

    if (is_wp_error($nuovo_id) || !$nuovo_id) {
        return $origine_id;
    }

    $nuovo_id = absint($nuovo_id);

    $meta_keys = get_post_custom_keys($origine_id);
    if (is_array($meta_keys)) {
        foreach ($meta_keys as $meta_key) {
            if (!is_string($meta_key)) {
                continue;
            }
            if (strpos($meta_key, '_mee_lang_elementor_globale') === 0) {
                continue;
            }
            if (in_array($meta_key, array('_edit_lock', '_edit_last', '_elementor_data', mee_lang_elementor_globale_meta_traduzioni()), true)) {
                continue;
            }
            if ($meta_key === '_mee_lang_gruppo') {
                continue;
            }
            $valori = get_post_meta($origine_id, $meta_key);
            foreach ($valori as $valore) {
                add_post_meta($nuovo_id, $meta_key, maybe_unserialize($valore));
            }
        }
    }

    if (is_string($data_tradotta) && trim($data_tradotta) !== '') {
        update_post_meta($nuovo_id, '_elementor_data', $data_tradotta);
    }

    update_post_meta($nuovo_id, '_mee_lang_gruppo', (string) $gruppo);

    $chiavi_lingua = array(
        'mee_lang_lingua', '_mee_lang_lingua', 'mee_lang_language',
        '_mee_lang_language', 'lingua', '_lingua', 'language', '_language',
    );
    foreach ($chiavi_lingua as $chiave_lingua) {
        update_post_meta($nuovo_id, $chiave_lingua, $lingua_dest);
    }

    mee_lang_elementor_globale_segna_tradotto($origine_id, $lingua_dest, $nuovo_id);

    return $nuovo_id;
}

function mee_lang_elementor_globale_id_per_lingua($id, $lingua_dest = '') {
    $id = absint($id);
    if (!$id) {
        return 0;
    }
    $post = get_post($id);
    if (!$post || $post->post_type !== 'elementor_library') {
        return $id;
    }
    if ($lingua_dest === '') {
        $lingua_dest = mee_lang_lingua_corrente();
    }
    $lingua_dest = sanitize_key($lingua_dest);
    $lingua_origine = sanitize_key(mee_lang_lingua_del_post($id));
    if ($lingua_origine === $lingua_dest) {
        return $id;
    }

    $gruppo = mee_lang_gruppo($id);
    $trovato = mee_lang_elementor_globale_trova_per_lingua($gruppo, $lingua_dest);
    if ($trovato) {
        return $trovato;
    }

    $nuovo = mee_lang_elementor_globale_traduci_library($id, $lingua_dest);
    if ($nuovo) {
        return absint($nuovo);
    }
    return $id;
}

function mee_lang_elementor_globale_id_lingua($id, $lingua_dest = '') {
    return mee_lang_elementor_globale_id_per_lingua($id, $lingua_dest);
}

function mee_lang_elementor_library_id_tradotto($id, $lingua_dest = '') {
    return mee_lang_elementor_globale_id_per_lingua($id, $lingua_dest);
}

function mee_lang_elementor_globale_riferimento_chiave($chiave) {
    if (!is_string($chiave)) {
        return false;
    }
    $chiave = strtolower(trim($chiave));
    $esatte = array(
        'template_id', 'global_widget_id', 'saved_widget_id',
        'library_id', 'popup_id', 'template', 'source',
    );
    if (in_array($chiave, $esatte, true)) {
        return true;
    }
    if (strpos($chiave, 'template') !== false && strpos($chiave, 'id') !== false) {
        return true;
    }
    if (strpos($chiave, 'global_widget') !== false) {
        return true;
    }
    return false;
}

function mee_lang_elementor_globale_propaga_valore($valore, $lingua_dest, &$modificato) {
    if (!is_array($valore)) {
        return $valore;
    }
    $nuovo = array();
    foreach ($valore as $chiave => $figlio) {
        if (is_string($chiave) && mee_lang_elementor_globale_riferimento_chiave($chiave) && !is_array($figlio)) {
            $id = absint($figlio);
            if ($id > 0) {
                $post = get_post($id);
                if ($post && $post->post_type === 'elementor_library') {
                    $nuovo_id = mee_lang_elementor_globale_id_per_lingua($id, $lingua_dest);
                    if ($nuovo_id !== $id) {
                        $modificato = true;
                    }
                    $nuovo[$chiave] = $nuovo_id;
                    continue;
                }
            }
        }
        $figlio_nuovo = mee_lang_elementor_globale_propaga_valore($figlio, $lingua_dest, $modificato);
        $nuovo[$chiave] = $figlio_nuovo;
    }
    return $nuovo;
}

function mee_lang_elementor_globale_propaga($post_id) {
    $post_id = absint($post_id);
    if (!$post_id) {
        return false;
    }
    if (!empty($GLOBALS['mee_lang_elementor_globale_in_corso'])) {
        return false;
    }
    $post = get_post($post_id);
    if (!$post) {
        return false;
    }
    $dati = get_post_meta($post_id, '_elementor_data', true);
    if (!is_string($dati) || trim($dati) === '') {
        return false;
    }
    $decodificato = json_decode($dati, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decodificato)) {
        return false;
    }

    $lingua = sanitize_key(mee_lang_lingua_del_post($post_id));
    if ($lingua === '') {
        $lingua = sanitize_key(mee_lang_lingua_corrente());
    }
    if ($lingua === '') {
        $lingua = 'it';
    }

    $hash = md5($dati);
    $ultimo_hash = get_post_meta($post_id, mee_lang_elementor_globale_meta_hash(), true);
    $ultima_lingua = get_post_meta($post_id, mee_lang_elementor_globale_meta_lingua(), true);
    if ($ultimo_hash === $hash && $ultima_lingua === $lingua) {
        return false;
    }

    $modificato = false;
    $nuovo = mee_lang_elementor_globale_propaga_valore($decodificato, $lingua, $modificato);

    if ($modificato) {
        $codificato = wp_json_encode($nuovo);
        if (is_string($codificato)) {
            update_post_meta($post_id, '_elementor_data', $codificato);
        }
    }

    $dati_attuali = get_post_meta($post_id, '_elementor_data', true);
    update_post_meta($post_id, mee_lang_elementor_globale_meta_hash(), md5((string) $dati_attuali));
    update_post_meta($post_id, mee_lang_elementor_globale_meta_lingua(), $lingua);

    return (bool) $modificato;
}

function mee_lang_elementor_globale_su_salvataggio_post($post_id) {
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) {
        return;
    }
    if (!empty($GLOBALS['mee_lang_elementor_globale_in_corso'])) {
        return;
    }
    mee_lang_elementor_globale_propaga($post_id);
}

function mee_lang_elementor_globale_su_salvataggio_library($post_id) {
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) {
        return;
    }
    if (!empty($GLOBALS['mee_lang_elementor_globale_in_corso'])) {
        return;
    }
    $post_id = absint($post_id);
    if (!$post_id) {
        return;
    }
    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'elementor_library') {
        return;
    }

    $meta_gruppo = get_post_meta($post_id, '_mee_lang_gruppo', true);
    if ($meta_gruppo === '') {
        $gruppo = mee_lang_gruppo($post_id);
        update_post_meta($post_id, '_mee_lang_gruppo', (string) $gruppo);
    }

    $lingua = sanitize_key(mee_lang_lingua_del_post($post_id));
    if ($lingua === '') {
        $lingua = sanitize_key(mee_lang_lingua_corrente());
        if ($lingua === '') {
            $lingua = 'it';
        }
    }
    $chiavi = array(
        'mee_lang_lingua', '_mee_lang_lingua', 'mee_lang_language',
        '_mee_lang_language', 'lingua', '_lingua', 'language', '_language',
    );
    $presente = false;
    foreach ($chiavi as $chiave) {
        if (get_post_meta($post_id, $chiave, true) !== '') {
            $presente = true;
            break;
        }
    }
    if (!$presente) {
        foreach ($chiavi as $chiave) {
            update_post_meta($post_id, $chiave, $lingua);
        }
    }
}

function mee_lang_elementor_globale_una_volta($id, $lingua_dest = '') {
    return mee_lang_elementor_globale_traduci_library($id, $lingua_dest);
}

add_action('save_post', 'mee_lang_elementor_globale_su_salvataggio_post', 25, 1);
add_action('save_post_elementor_library', 'mee_lang_elementor_globale_su_salvataggio_library', 20, 1);
```