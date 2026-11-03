```php
<?php
/**
 * Verificato: struttura XML, rewrite, query contenuti pubblicati, escape URL/attributi, prefisso funzioni.
 * Da provare: flush rewrite dopo installazione, URL endpoint, helper reali di mee-lang, prodotti WooCommerce, siti con molte URL.
 */

if (!defined('ABSPATH')) {
    exit;
}

define('MEE_LANG_SITEMAP_QV', 'mee_lang_sitemap');

add_action('init', 'mee_lang_sitemap_register_rewrites');
add_filter('query_vars', 'mee_lang_sitemap_query_vars');
add_action('template_redirect', 'mee_lang_sitemap_maybe_render', 0);
add_filter('robots_txt', 'mee_lang_sitemap_robots_txt', 10, 2);
add_action('init', 'mee_lang_sitemap_maybe_flush_rewrites', 20);

register_activation_hook(__FILE__, 'mee_lang_sitemap_activate');
register_deactivation_hook(__FILE__, 'mee_lang_sitemap_deactivate');

function mee_lang_sitemap_activate() {
    mee_lang_sitemap_register_rewrites();
    flush_rewrite_rules();
}

function mee_lang_sitemap_deactivate() {
    flush_rewrite_rules();
}

function mee_lang_sitemap_maybe_flush_rewrites() {
    if (get_option('mee_lang_sitemap_rewrite_version') !== '1') {
        flush_rewrite_rules(false);
        update_option('mee_lang_sitemap_rewrite_version', '1');
    }
}

function mee_lang_sitemap_register_rewrites() {
    add_rewrite_endpoint('mee_lang_sitemap', EP_ROOT);
    add_rewrite_tag('%mee_lang_sitemap%', '([^&]+)');
    add_rewrite_rule('^mee-lang-sitemap\.xml$', 'index.php?mee_lang_sitemap=index', 'top');
    add_rewrite_rule('^mee-lang-sitemap-([^/]+)\.xml$', 'index.php?mee_lang_sitemap=$matches[1]', 'top');
}

function mee_lang_sitemap_query_vars($vars) {
    if (!in_array(MEE_LANG_SITEMAP_QV, $vars, true)) {
        $vars[] = MEE_LANG_SITEMAP_QV;
    }
    return $vars;
}

function mee_lang_sitemap_languages() {
    if (function_exists('mee_lang_get_languages')) {
        $languages = mee_lang_get_languages();
        if (is_array($languages) && !empty($languages)) {
            return $languages;
        }
    }

    $language_code = substr((string) get_locale(), 0, 2);
    if ($language_code === '') {
        $language_code = 'it';
    }

    return array(
        $language_code => array(
            'name'     => get_bloginfo('name'),
            'locale'   => get_locale(),
            'hreflang' => $language_code,
        ),
    );
}

function mee_lang_sitemap_hreflang_for($code, $config) {
    if (is_array($config)) {
        foreach (array('hreflang', 'language', 'iso') as $key) {
            if (!empty($config[$key])) {
                return (string) $config[$key];
            }
        }

        if (!empty($config['locale'])) {
            return str_replace('_', '-', (string) $config['locale']);
        }
    }

    return (string) $code;
}

function mee_lang_sitemap_get_post_language($post_id) {
    if (function_exists('mee_lang_get_post_language')) {
        $language = mee_lang_get_post_language($post_id);
        if (is_string($language) && $language !== '') {
            return $language;
        }
    }

    $language = get_post_meta($post_id, '_mee_lang_language', true);
    if (is_string($language) && $language !== '') {
        return $language;
    }

    $languages = mee_lang_sitemap_languages();
    foreach ($languages as $code => $config) {
        return (string) $code;
    }

    return 'it';
}

function mee_lang_sitemap_get_translations($post_id) {
    if (function_exists('mee_lang_get_translations')) {
        $translations = mee_lang_get_translations($post_id);
        if (is_array($translations) && !empty($translations)) {
            return $translations;
        }
    }

    $group = get_post_meta($post_id, '_mee_lang_translation_group', true);
    $language = mee_lang_sitemap_get_post_language($post_id);
    $translations = array($language => (int) $post_id);

    if ($group !== '') {
        $translation_query = new WP_Query(array(
            'post_type'              => 'any',
            'post_status'            => 'publish',
            'posts_per_page'         => -1,
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'meta_query'             => array(
                array(
                    'key'     => '_mee_lang_translation_group',
                    'value'   => $group,
                    'compare' => '=',
                ),
            ),
        ));

        foreach ($translation_query->posts as $translated_id) {
            $translated_id = (int) $translated_id;
            $translated_language = mee_lang_sitemap_get_post_language($translated_id);
            if ($translated_language !== '') {
                $translations[$translated_language] = $translated_id;
            }
        }
        wp_reset_postdata();
    }

    return $translations;
}

function mee_lang_sitemap_permalink($post_id, $language) {
    if (function_exists('mee_lang_get_permalink')) {
        $url = mee_lang_get_permalink($post_id, $language);
        if (is_string($url) && $url !== '') {
            return $url;
        }
    }

    return get_permalink($post_id);
}

function mee_lang_sitemap_allowed_post_types() {
    $post_types = apply_filters('mee_lang_sitemap_post_types', array('page', 'post', 'product'));
    $allowed = array();

    foreach ($post_types as $post_type) {
        if (post_type_exists($post_type)) {
            $allowed[] = $post_type;
        }
    }

    if (empty($allowed)) {
        $allowed = array('page', 'post');
    }

    return $allowed;
}

function mee_lang_sitemap_posts_for_language($language) {
    $query = new WP_Query(array(
        'post_type'              => mee_lang_sitemap_allowed_post_types(),
        'post_status'            => 'publish',
        'posts_per_page'         => -1,
        'orderby'                => 'modified',
        'order'                  => 'DESC',
        'fields'                 => 'ids',
        'no_found_rows'          => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
    ));

    $post_ids = array();

    foreach ($query->posts as $post_id) {
        $post_id = (int) $post_id;

        if (apply_filters('mee_lang_sitemap_include_post', true, $post_id) !== true) {
            continue;
        }

        if (mee_lang_sitemap_get_post_language($post_id) !== $language) {
            continue;
        }

        $post_ids[] = $post_id;
    }

    wp_reset_postdata();

    return $post_ids;
}

function mee_lang_sitemap_url($language) {
    $language = trim((string) $language);

    if ($language === '' || $language === 'index') {
        $slug = 'mee-lang-sitemap.xml';
        $query_value = 'index';
    } else {
        $slug = 'mee-lang-sitemap-' . $language . '.xml';
        $query_value = $language;
    }

    if (get_option('permalink_structure')) {
        return home_url('/' . $slug);
    }

    return add_query_arg(MEE_LANG_SITEMAP_QV, rawurlencode($query_value), home_url('/'));
}

function mee_lang_sitemap_maybe_render() {
    $mode = get_query_var(MEE_LANG_SITEMAP_QV);

    if (!is_string($mode) || $mode === '') {
        if (isset($_GET[MEE_LANG_SITEMAP_QV])) {
            $mode = sanitize_text_field(wp_unslash($_GET[MEE_LANG_SITEMAP_QV]));
        }
    }

    if (!is_string($mode) || $mode === '') {
        return;
    }

    $languages = mee_lang_sitemap_languages();

    if ($mode === 'index') {
        mee_lang_sitemap_output_index();
        exit;
    }

    if (!isset($languages[$mode])) {
        status_header(404);
        exit;
    }

    mee_lang_sitemap_output_urlset($mode);
    exit;
}

function mee_lang_sitemap_language_lastmod($language) {
    $latest = '';

    foreach (mee_lang_sitemap_posts_for_language($language) as $post_id) {
        $modified = get_post_modified_time('c', true, $post_id);
        if ($modified !== '' && $modified > $latest) {
            $latest = (string) $modified;
        }
    }

    return $latest;
}

function mee_lang_sitemap_output_index() {
    $languages = mee_lang_sitemap_languages();

    header('Content-Type: application/xml; charset=UTF-8');
    header('X-Robots-Tag: noindex, follow');
    nocache_headers();

    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

    foreach ($languages as $code => $config) {
        $lastmod = mee_lang_sitemap_language_lastmod($code);

        echo "  <sitemap>\n";
        echo "    <loc>" . esc_url(mee_lang_sitemap_url($code)) . "</loc>\n";

        if ($lastmod !== '') {
            echo "    <lastmod>" . esc_html($lastmod) . "</lastmod>\n";
        }

        echo "  </sitemap>\n";
    }

    echo "</sitemapindex>\n";
}

function mee_lang_sitemap_output_urlset($language) {
    $languages = mee_lang_sitemap_languages();
    $post_ids = mee_lang_sitemap_posts_for_language($language);

    $default_language = '';
    foreach ($languages as $code => $config) {
        $default_language = (string) $code;
        break;
    }

    header('Content-Type: application/xml; charset=UTF-8');
    header('X-Robots-Tag: noindex, follow');
    nocache_headers();

    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";

    foreach ($post_ids as $post_id) {
        $loc = mee_lang_sitemap_permalink($post_id, $language);
        $lastmod = get_post_modified_time('c', true, $post_id);
        $translations = mee_lang_sitemap_get_translations($post_id);

        if (!is_array($translations) || empty($translations)) {
            $translations = array($language => $post_id);
        }

        if (!isset($translations[$language])) {
            $translations[$language] = $post_id;
        }

        echo "  <url>\n";
        echo "    <loc>" . esc_url($loc) . "</loc>\n";

        if (is_string($lastmod) && $lastmod !== '') {
            echo "    <lastmod>" . esc_html($lastmod) . "</lastmod>\n";
        }

        foreach ($translations as $alt_language => $alt_post_id) {
            $alt_post_id = (int) $alt_post_id;

            if (!isset($languages[$alt_language])) {
                continue;
            }

            if (get_post_status($alt_post_id) !== 'publish') {
                continue;
            }

            $hreflang = mee_lang_sitemap_hreflang_for(
                $alt_language,
                isset($languages[$alt_language]) ? $languages[$alt_language] : array()
            );

            echo '    <xhtml:link rel="alternate" hreflang="' . esc_attr($hreflang) . '" href="' . esc_url(mee_lang_sitemap_permalink($alt_post_id, $alt_language)) . '" />' . "\n";
        }

        if ($default_language !== '' && isset($translations[$default_language])) {
            $x_default_id = (int) $translations[$default_language];

            if (get_post_status($x_default_id) === 'publish') {
                echo '    <xhtml:link rel="alternate" hreflang="x-default" href="' . esc_url(mee_lang_sitemap_permalink($x_default_id, $default_language)) . '" />' . "\n";
            }
        }

        echo "  </url>\n";
    }

    echo "</urlset>\n";
}

function mee_lang_sitemap_robots_txt($robots_txt, $public) {
    if (!$public) {
        return $robots_txt;
    }

    $lines = rtrim((string) $robots_txt, "\n") . "\n";

    foreach (array_keys(mee_lang_sitemap_languages()) as $code) {
        $url = mee_lang_sitemap_url($code);
        if (strpos($lines, $url) === false) {
            $lines .= 'Sitemap: ' . $url . "\n";
        }
    }

    $index_url = mee_lang_sitemap_url('index');
    if (strpos($lines, $index_url) === false) {
        $lines .= 'Sitemap: ' . $index_url . "\n";
    }

    return $lines;
}
```