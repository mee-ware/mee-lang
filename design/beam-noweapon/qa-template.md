<?php
/**
 * Modulo mee-lang: traduzione dei testi dei template tagdiv (post_type tdb_templates).
 *
 * Legge le impostazioni del template e i blocchi interni, registra le stringhe
 * per WPML e applica la traduzione in lettura sul front-end.
 */

if (!defined('ABSPATH')) {
    exit;
}

define('MEE_LANG_NEWSPAPER_TEMPLATE_CONTEXT', 'mee-lang: template newspaper tagdiv');

/**
 * Cerca i blocchi e i testi dei template solo sul front-end.
 */
function mee_lang_newspaper_template_is_admin_context() {
    return is_admin();
}

/**
 * Post type tdb_templates attivo.
 */
function mee_lang_newspaper_template_is_template($post_id) {
    if (!is_numeric($post_id) || (int) $post_id <= 0) {
        return false;
    }
    return get_post_type((int) $post_id) === 'tdb_templates';
}

/**
 * Lingua corrente WPML.
 */
function mee_lang_newspaper_template_current_lang() {
    return apply_filters('wpml_current_language', null);
}

/**
 * Lingua sorgente di un template.
 */
function mee_lang_newspaper_template_source_lang($post_id) {
    $lang = apply_filters(
        'wpml_element_language_code',
        null,
        array(
            'element_id'   => (int) $post_id,
            'element_type' => 'post_tdb_templates',
        )
    );

    if (!empty($lang)) {
        return $lang;
    }

    return apply_filters('wpml_default_language', null);
}

/**
 * Verifica se la traduzione va applicata.
 */
function mee_lang_newspaper_template_should_translate($post_id) {
    if (mee_lang_newspaper_template_is_admin_context()) {
        return false;
    }
    if (!mee_lang_newspaper_template_is_template($post_id)) {
        return false;
    }

    $current = mee_lang_newspaper_template_current_lang();
    $source  = mee_lang_newspaper_template_source_lang($post_id);

    if (empty($current) || empty($source)) {
        return false;
    }

    return $current !== $source;
}

/**
 * Chiavi che contengono testo traducibile.
 */
function mee_lang_newspaper_template_is_text_key($key) {
    $key = strtolower((string) $key);

    if ($key === '' || is_numeric($key)) {
        return false;
    }

    if (strpos($key, 'color') !== false || strpos($key, 'colour') !== false) {
        return false;
    }

    if (strpos($key, 'icon') !== false || strpos($key, 'class') !== false) {
        return false;
    }

    $needles = array(
        'title', 'text', 'label', 'description', 'caption', 'heading',
        'header', 'footer', 'subtitle', 'placeholder', 'message', 'button',
        'read_more', 'excerpt', 'alt',
    );

    foreach ($needles as $needle) {
        if (strpos($key, $needle) !== false) {
            return true;
        }
    }

    return false;
}

/**
 * Decodifica JSON o valore serializzato.
 */
function mee_lang_newspaper_template_maybe_decode($value) {
    if (!is_string($value)) {
        return $value;
    }

    $trimmed = trim($value);
    if ($trimmed === '') {
        return $value;
    }

    $decoded = json_decode($value, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        return $decoded;
    }

    $unserialized = maybe_unserialize($value);
    if ($unserialized !== $value && is_array($unserialized)) {
        return $unserialized;
    }

    return $value;
}

/**
 * Ricodifica il valore tradotto nello stesso formato dell'originale.
 */
function mee_lang_newspaper_template_maybe_encode($original, $translated) {
    if (!is_string($original)) {
        return $translated;
    }

    $decoded = json_decode($original, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        return wp_json_encode($translated, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    $unserialized = maybe_unserialize($original);
    if ($unserialized !== $original) {
        return maybe_serialize($translated);
    }

    return $translated;
}

/**
 * Nome stabile della stringa per un percorso blocco impostazione.
 */
function mee_lang_newspaper_template_string_name($post_id, $path) {
    return 'tdb_template_' . (int) $post_id . '_' . md5((string) $path);
}

/**
 * Traduce ricorsivamente un array di impostazioni o blocchi.
 */
function mee_lang_newspaper_template_translate_array($data, $post_id, $path) {
    if (!is_array($data)) {
        return $data;
    }

    foreach ($data as $key => $value) {
        $child_path = $path . '/' . (string) $key;

        if (is_array($value)) {
            $data[$key] = mee_lang_newspaper_template_translate_array($value, $post_id, $child_path);
        } elseif (is_string($value) && mee_lang_newspaper_template_is_text_key((string) $key)) {
            $name = mee_lang_newspaper_template_string_name($post_id, $child_path);
            $data[$key] = apply_filters(
                'wpml_translate_string',
                $value,
                $name,
                MEE_LANG_NEWSPAPER_TEMPLATE_CONTEXT
            );
        }
    }

    return $data;
}

/**
 * Traduce un singolo valore meta di un template.
 */
function mee_lang_newspaper_template_translate_single_meta_entry($value, $post_id, $meta_key) {
    if (is_array($value)) {
        return mee_lang_newspaper_template_translate_array($value, $post_id, (string) $meta_key);
    }

    if (is_string($value)) {
        $decoded = mee_lang_newspaper_template_maybe_decode($value);

        if (is_array($decoded)) {
            $translated = mee_lang_newspaper_template_translate_array($decoded, $post_id, (string) $meta_key);
            return mee_lang_newspaper_template_maybe_encode($value, $translated);
        }

        if (mee_lang_newspaper_template_is_text_key((string) $meta_key)) {
            $name = mee_lang_newspaper_template_string_name($post_id, (string) $meta_key);
            return apply_filters(
                'wpml_translate_string',
                $value,
                $name,
                MEE_LANG_NEWSPAPER_TEMPLATE_CONTEXT
            );
        }
    }

    return $value;
}

/**
 * Filtro get_post_metadata per tdb_templates.
 */
function mee_lang_newspaper_template_filter_post_metadata($value, $object_id, $meta_key, $single) {
    static $guard = false;

    if ($guard) {
        return $value;
    }
    if (!function_exists('get_metadata_raw')) {
        return $value;
    }
    if (!mee_lang_newspaper_template_is_template($object_id)) {
        return $value;
    }
    if (mee_lang_newspaper_template_is_admin_context()) {
        return $value;
    }
    if (!mee_lang_newspaper_template_should_translate($object_id)) {
        return $value;
    }

    $guard = true;

    if ($single) {
        $raw = get_metadata_raw('post', (int) $object_id, $meta_key, true);

        if ($raw === null) {
            $guard = false;
            return $value;
        }

        $translated = mee_lang_newspaper_template_translate_single_meta_entry($raw, (int) $object_id, (string) $meta_key);
        $guard = false;
        return $translated;
    }

    $raw = get_metadata_raw('post', (int) $object_id, $meta_key, false);

    if (!is_array($raw)) {
        $guard = false;
        return $value;
    }

    $translated_values = array();
    foreach ($raw as $raw_value) {
        $translated_values[] = mee_lang_newspaper_template_translate_single_meta_entry($raw_value, (int) $object_id, (string) $meta_key);
    }

    $guard = false;
    return $translated_values;
}
add_filter('get_post_metadata', 'mee_lang_newspaper_template_filter_post_metadata', 10, 4);

/**
 * Raccolta stringhe da un valore, per la registrazione WPML.
 */
function mee_lang_newspaper_template_collect_from_value($value, $post_id, $path, array &$found, $allow_plain = false) {
    if (is_array($value)) {
        foreach ($value as $key => $item) {
            $child_path = $path . '/' . (string) $key;
            mee_lang_newspaper_template_collect_from_value($item, $post_id, $child_path, $found, false);
        }
        return;
    }

    if (!is_string($value)) {
        return;
    }

    $decoded = mee_lang_newspaper_template_maybe_decode($value);
    if (is_array($decoded)) {
        mee_lang_newspaper_template_collect_from_value($decoded, $post_id, $path, $found, false);
        return;
    }

    $last_key = '';
    $segments = explode('/', (string) $path);
    if (!empty($segments)) {
        $last_key = (string) end($segments);
    }

    $text_key = mee_lang_newspaper_template_is_text_key($last_key);
    if (!$text_key && $allow_plain) {
        $text_key = true;
    }

    if ($text_key && trim($value) !== '') {
        $found[(string) $path] = $value;
    }
}

/**
 * Raccolta di tutte le stringhe traducibili di un template.
 */
function mee_lang_newspaper_template_collect_strings($post_id) {
    $found = array();

    $content = get_post_field('post_content', (int) $post_id);
    if (is_string($content) && $content !== '') {
        mee_lang_newspaper_template_collect_from_value($content, (int) $post_id, 'post_content', $found, true);
    }

    $meta = get_post_meta((int) $post_id);
    if (is_array($meta)) {
        foreach ($meta as $key => $values) {
            if (!is_array($values)) {
                continue;
            }
            foreach ($values as $value) {
                mee_lang_newspaper_template_collect_from_value($value, (int) $post_id, (string) $key, $found, true);
            }
        }
    }

    return $found;
}

/**
 * Registra le stringhe WPML al salvataggio del template.
 */
function mee_lang_newspaper_template_register_strings_on_save($post_id, $post) {
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!mee_lang_newspaper_template_is_template($post_id)) {
        return;
    }

    $strings = mee_lang_newspaper_template_collect_strings((int) $post_id);

    foreach ($strings as $path => $text) {
        if (!is_string($text) || trim($text) === '') {
            continue;
        }

        $name = mee_lang_newspaper_template_string_name((int) $post_id, (string) $path);
        do_action(
            'wpml_register_string',
            $text,
            $name,
            MEE_LANG_NEWSPAPER_TEMPLATE_CONTEXT
        );
    }
}
add_action('save_post_tdb_templates', 'mee_lang_newspaper_template_register_strings_on_save', 10, 2);

/**
 * Traduzione di post_content per template visualizzati sul front-end.
 */
function mee_lang_newspaper_template_filter_the_content($content) {
    if (mee_lang_newspaper_template_is_admin_context() || !is_string($content)) {
        return $content;
    }

    global $post;
    if (!is_object($post) || !isset($post->ID) || !mee_lang_newspaper_template_is_template($post->ID)) {
        return $content;
    }
    if (!mee_lang_newspaper_template_should_translate((int) $post->ID)) {
        return $content;
    }

    $name = mee_lang_newspaper_template_string_name((int) $post->ID, 'post_content');

    return apply_filters(
        'wpml_translate_string',
        $content,
        $name,
        MEE_LANG_NEWSPAPER_TEMPLATE_CONTEXT
    );
}
add_filter('the_content', 'mee_lang_newspaper_template_filter_the_content', 9);