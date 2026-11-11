```php
<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Compatibilita menu tema Newspaper (tagDiv) per mee-lang.
 *
 * Aggiorna gli ID dei menu e filtra le voci in base alla lingua della
 * pagina, senza creare voci duplicate.
 */

if (!function_exists('mee_lang_menu_current_language')) {
    function mee_lang_menu_current_language() {
        if (function_exists('mee_lang_current_language')) {
            $language = mee_lang_current_language();
            if (is_string($language) && $language !== '') {
                return $language;
            }
        }
        if (function_exists('apply_filters')) {
            $language = apply_filters('wpml_current_language', null);
            if (is_string($language) && $language !== '') {
                return $language;
            }
        }
        if (defined('ICL_LANGUAGE_CODE') && ICL_LANGUAGE_CODE) {
            return ICL_LANGUAGE_CODE;
        }
        $locale = function_exists('get_locale') ? get_locale() : 'it_IT';
        $language = strtok((string) $locale, '_');
        return $language ? $language : 'it';
    }
}

if (!function_exists('mee_lang_translate_menu_id')) {
    function mee_lang_translate_menu_id($menu_id) {
        if (is_object($menu_id) && isset($menu_id->term_id)) {
            $menu_id = $menu_id->term_id;
        }
        if (is_string($menu_id) && ctype_digit($menu_id)) {
            $menu_id = (int) $menu_id;
        }
        if (!is_int($menu_id) || $menu_id <= 0) {
            return $menu_id;
        }
        if (function_exists('apply_filters')) {
            $translated = apply_filters('wpml_object_id', $menu_id, 'nav_menu', true);
            if (is_numeric($translated) && (int) $translated > 0) {
                return (int) $translated;
            }
        }
        return $menu_id;
    }
}

if (!function_exists('mee_lang_translate_menu_term')) {
    function mee_lang_translate_menu_term($term) {
        if (!($term instanceof WP_Term) || $term->taxonomy !== 'nav_menu') {
            return $term;
        }
        $translated_id = mee_lang_translate_menu_id($term->term_id);
        if ($translated_id === (int) $term->term_id) {
            return $term;
        }
        static $is_translating = false;
        if ($is_translating) {
            return $term;
        }
        $is_translating = true;
        $translated = get_term($translated_id, 'nav_menu');
        $is_translating = false;
        if ($translated && !is_wp_error($translated)) {
            return $translated;
        }
        return $term;
    }
}

function mee_lang_filter_get_term_nav_menu($term, $taxonomy) {
    if (!($term instanceof WP_Term) || $taxonomy !== 'nav_menu') {
        return $term;
    }
    return mee_lang_translate_menu_term($term);
}

function mee_lang_filter_wp_get_nav_menu_object($menu_obj, $menu) {
    if ($menu_obj instanceof WP_Term) {
        return mee_lang_translate_menu_term($menu_obj);
    }
    return $menu_obj;
}

function mee_lang_filter_theme_mod_nav_menu_locations($locations) {
    if (!is_array($locations)) {
        return $locations;
    }
    foreach ($locations as $location => $menu_id) {
        $locations[$location] = mee_lang_translate_menu_id($menu_id);
    }
    return $locations;
}

function mee_lang_filter_wp_nav_menu_args($args) {
    if (!is_array($args)) {
        return $args;
    }
    if (isset($args['menu'])) {
        if (is_numeric($args['menu'])) {
            $args['menu'] = mee_lang_translate_menu_id($args['menu']);
        } elseif ($args['menu'] instanceof WP_Term) {
            $args['menu'] = mee_lang_translate_menu_term($args['menu']);
        } elseif (is_object($args['menu']) && isset($args['menu']->term_id)) {
            $args['menu']->term_id = mee_lang_translate_menu_id($args['menu']->term_id);
        }
    }
    return $args;
}

function mee_lang_filter_shortcode_atts_menu($out, $pairs, $atts, $shortcode) {
    if (!is_array($out)) {
        return $out;
    }
    foreach ($out as $key => $value) {
        if (!is_scalar($value) || !is_numeric($value)) {
            continue;
        }
        $lower_key = strtolower((string) $key);
        if (strpos($lower_key, 'menu') !== false && (strpos($lower_key, 'id') !== false || $lower_key === 'menu')) {
            $out[$key] = mee_lang_translate_menu_id($value);
        }
    }
    return $out;
}

function mee_lang_filter_td_options_menu_ids($value) {
    if (!is_array($value)) {
        return $value;
    }
    foreach ($value as $key => $item) {
        $lower_key = strtolower((string) $key);
        if (is_array($item)) {
            $value[$key] = mee_lang_filter_td_options_menu_ids($item);
        } elseif (is_scalar($item) && is_numeric($item) && strpos($lower_key, 'menu') !== false) {
            $value[$key] = mee_lang_translate_menu_id($item);
        }
    }
    return $value;
}

function mee_lang_normalize_menu_items($items) {
    if (!is_array($items)) {
        return $items;
    }
    if (is_admin() && !(function_exists('wp_doing_ajax') && wp_doing_ajax())) {
        return $items;
    }
    $language = mee_lang_menu_current_language();
    $result = array();
    $seen = array();
    foreach ($items as $item) {
        if (!is_object($item)) {
            $result[] = $item;
            continue;
        }
        $item_language = null;
        if (function_exists('apply_filters')) {
            $item_language = apply_filters('wpml_element_language_code', null, array(
                'element_id'   => (int) $item->ID,
                'element_type' => 'nav_menu_item',
            ));
        }
        if (is_string($item_language) && $item_language !== '' && $item_language !== $language) {
            continue;
        }
        $title = isset($item->title) ? wp_strip_all_tags((string) $item->title) : '';
        $url = isset($item->url) ? trim((string) $item->url) : '';
        $dedupe_key = md5($title . '|' . $url);
        if (isset($seen[$dedupe_key])) {
            continue;
        }
        $seen[$dedupe_key] = true;
        $result[] = $item;
    }
    return array_values($result);
}

function mee_lang_filter_wp_get_nav_menu_items($items, $menu = null, $args = null) {
    return mee_lang_normalize_menu_items($items);
}

function mee_lang_filter_wp_nav_menu_objects($items, $args = null) {
    return mee_lang_normalize_menu_items($items);
}

add_filter('get_term', 'mee_lang_filter_get_term_nav_menu', 10, 2);
add_filter('wp_get_nav_menu_object', 'mee_lang_filter_wp_get_nav_menu_object', 10, 2);
add_filter('theme_mod_nav_menu_locations', 'mee_lang_filter_theme_mod_nav_menu_locations', 20);
add_filter('wp_nav_menu_args', 'mee_lang_filter_wp_nav_menu_args', 20);
add_filter('shortcode_atts', 'mee_lang_filter_shortcode_atts_menu', 10, 4);
add_filter('option_td_options', 'mee_lang_filter_td_options_menu_ids', 20);
add_filter('wp_get_nav_menu_items', 'mee_lang_filter_wp_get_nav_menu_items', 20, 3);
add_filter('wp_nav_menu_objects', 'mee_lang_filter_wp_nav_menu_objects', 20, 2);
```