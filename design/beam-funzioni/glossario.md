```php
<?php
/*
Plugin Name: MEE Lang
Plugin URI: https://example.com/mee-lang
Description: Plugin multilingue gratuito per due lingue: pagina reale per lingua, glossario condiviso, import da WPML/Polylang, hreflang, JSON-LD, WooCommerce, editor affiancato, import/export CSV, controllo post import e redirect 301.
Version: 1.0.0
Author: MEE
License: GPL-2.0-or-later
Text Domain: mee-lang
Domain Path: /languages
*/

defined('ABSPATH') || exit;

define('MEE_LANG_VERSION', '1.0.0');

global $wpdb;
define('MEE_LANG_GLOSSARY_TABLE', $wpdb->prefix . 'mee_lang_glossary');

/* =========================================================
   UTILITA E SICUREZZA
========================================================= */

function mee_lang_sanitize_lang($code) {
    return preg_replace('/[^a-z0-9_-]/i', '', (string) $code);
}

function mee_lang_license_key() {
    return (string) get_option('mee_lang_license_key', '');
}

function mee_lang_license_valid() {
    $key = mee_lang_license_key();
    if ($key === '') {
        return false;
    }
    return (bool) preg_match('/^[A-Za-z0-9_-]{10,}$/', $key);
}

function mee_lang_remote_request($url, $args) {
    if (!mee_lang_license_valid()) {
        return new WP_Error('mee_lang_no_key', 'Nessun dato puo uscire dal sito senza la chiave del cliente.');
    }
    return wp_remote_post($url, $args);
}

function mee_lang_get_languages() {
    $stored = get_option('mee_lang_languages', array('it', 'en'));
    if (!is_array($stored) || empty($stored)) {
        $stored = array('it', 'en');
    }
    $langs = array_values(array_unique(array_filter(array_map('mee_lang_sanitize_lang', $stored))));
    if (count($langs) > 2 && !mee_lang_license_valid()) {
        $langs = array_slice($langs, 0, 2);
    }
    if (empty($langs)) {
        $langs = array('it');
    }
    return $langs;
}

function mee_lang_default_lang() {
    $def = mee_lang_sanitize_lang((string) get_option('mee_lang_default_lang', ''));
    $langs = mee_lang_get_languages();
    if ($def === '' || !in_array($def, $langs, true)) {
        $def = $langs[0];
    }
    return $def;
}

function mee_lang_is_supported_post_type($post_type) {
    $types = apply_filters('mee_lang_supported_post_types', array('post', 'page', 'product'));
    return in_array($post_type, $types, true);
}

/* =========================================================
   DATABASE E ATTIVAZIONE
========================================================= */

function mee_lang_activate() {
    global $wpdb;
    $charset = $wpdb->get_charset_collate();
    $table = MEE_LANG_GLOSSARY_TABLE;
    $sql = "CREATE TABLE $table (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        term varchar(255) NOT NULL,
        lang varchar(10) NOT NULL,
        translation text NOT NULL,
        pronunciation varchar(255) DEFAULT '',
        note text DEFAULT '',
        is_manual tinyint(1) DEFAULT 0,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY term_lang (term, lang)
    ) $charset;";
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);

    if (get_option('mee_lang_languages') === false) {
        add_option('mee_lang_languages', array('it', 'en'));
    }
    if (get_option('mee_lang_default_lang') === false) {
        add_option('mee_lang_default_lang', 'it');
    }
    if (get_option('mee_lang_redirects') === false) {
        add_option('mee_lang_redirects', array());
    }
    if (get_option('mee_lang_license_key') === false) {
        add_option('mee_lang_license_key', '');
    }

    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'mee_lang_activate');

function mee_lang_init() {
    load_plugin_textdomain('mee-lang', false, dirname(plugin_basename(__FILE__)) . '/languages');
    add_rewrite_tag('%mee_lang%', '([a-z]{2})');
}
add_action('init', 'mee_lang_init');

/* =========================================================
   POST META E METABOX
========================================================= */

function mee_lang_get_post_lang($post_id) {
    $lang = (string) get_post_meta((int) $post_id, '_mee_lang', true);
    if ($lang === '') {
        $lang = mee_lang_default_lang();
    }
    $lang = mee_lang_sanitize_lang($lang);
    if (!in_array($lang, mee_lang_get_languages(), true)) {
        $lang = mee_lang_default_lang();
    }
    return $lang;
}

function mee_lang_get_post_group($post_id) {
    $group = (string) get_post_meta((int) $post_id, '_mee_lang_group', true);
    if ($group === '') {
        $group = 'mee_group_' . (int) $post_id;
        update_post_meta((int) $post_id, '_mee_lang_group', $group);
    }
    return $group;
}

function mee_lang_post_is_manual($post_id) {
    return (int) get_post_meta((int) $post_id, '_mee_lang_manual', true) === 1;
}

function mee_lang_add_meta_boxes() {
    foreach (mee_lang_get_supported_post_types_for_ui() as $post_type) {
        add_meta_box(
            'mee_lang_box',
            'MEE Lang',
            'mee_lang_render_meta_box',
            $post_type,
            'side',
            'default'
        );
    }
}
add_action('add_meta_boxes', 'mee_lang_add_meta_boxes');

function mee_lang_get_supported_post_types_for_ui() {
    $supported = apply_filters('mee_lang_supported_post_types', array('post', 'page', 'product'));
    $out = array();
    foreach ($supported as $type) {
        if (post_type_exists($type)) {
            $out[] = $type;
        }
    }
    return $out;
}

function mee_lang_render_meta_box($post) {
    wp_nonce_field('mee_lang_meta_box', 'mee_lang_meta_nonce');
    $lang = mee_lang_get_post_lang($post->ID);
    $group = mee_lang_get_post_group($post->ID);
    $manual = mee_lang_post_is_manual($post->ID);
    $langs = mee_lang_get_languages();
    echo '<p><label for="mee_lang_lang">Lingua</label><br>';
    echo '<select id="mee_lang_lang" name="mee_lang_lang" style="width:100%">';
    foreach ($langs as $code) {
        printf('<option value="%s"%s>%s</option>', esc_attr($code), selected($lang, $code, false), esc_html($code));
    }
    echo '</select></p>';
    echo '<p><label for="mee_lang_group">Gruppo traduzione</label><br>';
    echo '<input type="text" id="mee_lang_group" name="mee_lang_group" value="' . esc_attr($group) . '" style="width:100%"></p>';
    echo '<p><label><input type="checkbox" name="mee_lang_manual" value="1" ' . checked($manual, true, false) . '> Traduzione fatta a mano</label></p>';

    $translations = mee_lang_get_group_post_ids($group);
    if (!empty($translations)) {
        echo '<p><strong>Traduzioni</strong></p><ul>';
        foreach ($translations as $l => $pid) {
            if ((int) $pid === (int) $post->ID) {
                continue;
            }
            $edit = get_edit_post_link($pid);
            if ($edit) {
                echo '<li><a href="' . esc_url($edit) . '">' . esc_html($l) . ' - ' . esc_html(get_the_title($pid)) . '</a></li>';
            }
        }
        echo '</ul>';
    }
}

function mee_lang_on_save_post($post_id, $post) {
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) {
        return;
    }
    if (!mee_lang_is_supported_post_type($post->post_type)) {
        return;
    }
    if (!isset($_POST['mee_lang_meta_nonce']) || !wp_verify_nonce($_POST['mee_lang_meta_nonce'], 'mee_lang_meta_box')) {
        if (get_post_meta($post_id, '_mee_lang', true) === '') {
            update_post_meta($post_id, '_mee_lang', mee_lang_default_lang());
            if (get_post_meta($post_id, '_mee_lang_group', true) === '') {
                update_post_meta($post_id, '_mee_lang_group', 'mee_group_' . (int) $post_id);
            }
        }
        return;
    }
    $lang = isset($_POST['mee_lang_lang']) ? mee_lang_sanitize_lang($_POST['mee_lang_lang']) : mee_lang_default_lang();
    $group = isset($_POST['mee_lang_group']) ? sanitize_text_field($_POST['mee_lang_group']) : ('mee_group_' . (int) $post_id);
    if ($group === '') {
        $group = 'mee_group_' . (int) $post_id;
    }
    if (!in_array($lang, mee_lang_get_languages(), true)) {
        $lang = mee_lang_default_lang();
    }
    update_post_meta($post_id, '_mee_lang', $lang);
    update_post_meta($post_id, '_mee_lang_group', $group);
    if (isset($_POST['mee_lang_manual']) && $_POST['mee_lang_manual'] === '1') {
        update_post_meta($post_id, '_mee_lang_manual', 1);
    } else {
        // Non rimuovere lo stato manuale se era gia impostato, per non perdere protezioni.
    }
}
add_action('save_post', 'mee_lang_on_save_post', 10, 2);

/* =========================================================
   GRUPPI TRADUZIONE
========================================================= */

function mee_lang_get_group_post_ids($group) {
    global $wpdb;
    $group = sanitize_text_field($group);
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s",
        '_mee_lang_group', $group
    ));
    $out = array();
    foreach ($rows as $row) {
        $pid = (int) $row->post_id;
        $p = get_post($pid);
        if (!$p || $p->post_status === 'trash') {
            continue;
        }
        $out[mee_lang_get_post_lang($pid)] = $pid;
    }
    return $out;
}

function mee_lang_find_translation($group, $lang) {
    $map = mee_lang_get_group_post_ids($group);
    $lang = mee_lang_sanitize_lang($lang);
    return isset($map[$lang]) ? (int) $map[$lang] : 0;
}

function mee_lang_create_translation($source_post_id, $target_lang, $track_manual = false) {
    $source = get_post((int) $source_post_id);
    if (!$source || !mee_lang_is_supported_post_type($source->post_type)) {
        return new WP_Error('mee_lang_bad_source', 'Post sorgente non valido.');
    }
    $target_lang = mee_lang_sanitize_lang($target_lang);
    if (!in_array($target_lang, mee_lang_get_languages(), true)) {
        return new WP_Error('mee_lang_bad_lang', 'Lingua non valida.');
    }
    $group = mee_lang_get_post_group($source->ID);
    $existing = mee_lang_find_translation($group, $target_lang);
    if ($existing > 0) {
        if (mee_lang_post_is_manual($existing)) {
            return new WP_Error('mee_lang_manual_protected', 'La traduzione esistente e manuale e non va sovrascritta.');
        }
        return $existing;
    }

    $new_id = wp_insert_post(array(
        'post_title'   => $source->post_title,
        'post_content' => $source->post_content,
        'post_excerpt' => $source->post_excerpt,
        'post_status'  => 'draft',
        'post_type'    => $source->post_type,
        'post_author'  => get_current_user_id() ? get_current_user_id() : (int) $source->post_author,
    ), true);

    if (is_wp_error($new_id)) {
        return $new_id;
    }
    update_post_meta($new_id, '_mee_lang', $target_lang);
    update_post_meta($new_id, '_mee_lang_group', $group);
    if ($track_manual) {
        update_post_meta($new_id, '_mee_lang_manual', 1);
    }
    return (int) $new_id;
}

/* =========================================================
   HREFLANG E JSON-LD
========================================================= */

function mee_lang_hreflang_tags() {
    if (!is_singular()) {
        return;
    }
    $post_id = get_queried_object_id();
    if (!$post_id || !mee_lang_is_supported_post_type(get_post_type($post_id))) {
        return;
    }
    $group = mee_lang_get_post_group($post_id);
    $langs = mee_lang_get_languages();
    foreach ($langs as $lang) {
        $target = mee_lang_find_translation($group, $lang);
        if ($target > 0) {
            echo '<link rel="alternate" hreflang="' . esc_attr($lang) . '" href="' . esc_url(get_permalink($target)) . '" />' . "\n";
        }
    }
    $default = mee_lang_default_lang();
    $default_id = mee_lang_find_translation($group, $default);
    if ($default_id > 0) {
        echo '<link rel="alternate" hreflang="x-default" href="' . esc_url(get_permalink($default_id)) . '" />' . "\n";
    }
}
add_action('wp_head', 'mee_lang_hreflang_tags', 1);

function mee_lang_json_ld() {
    if (!is_singular()) {
        return;
    }
    $post_id = get_queried_object_id();
    if (!$post_id) {
        return;
    }
    $data = array(
        '@context'    => 'https://schema.org',
        '@type'       => 'WebPage',
        'name'        => get_the_title($post_id),
        'url'         => get_permalink($post_id),
        'inLanguage'  => mee_lang_get_post_lang($post_id),
    );
    echo '<script type="application/ld+json">' . wp_json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
}
add_action('wp_head', 'mee_lang_json_ld', 2);

/* =========================================================
   SWITCHER E WOOCOMMERCE
========================================================= */

function mee_lang_show_switcher() {
    if (!is_singular()) {
        return;
    }
    $post_id = get_queried_object_id();
    if (!$post_id || !mee_lang_is_supported_post_type(get_post_type($post_id))) {
        return;
    }
    $group = mee_lang_get_post_group($post_id);
    $translations = mee_lang_get_group_post_ids($group);
    $current_lang = mee_lang_get_post_lang($post_id);
    if (count($translations) <= 1) {
        return;
    }
    echo '<nav class="mee-lang-switcher" aria-label="Lingua">';
    foreach ($translations as $lang => $pid) {
        $class = ($lang === $current_lang) ? 'current' : '';
        echo '<a class="' . esc_attr($class) . '" href="' . esc_url(get_permalink($pid)) . '">' . esc_html(strtoupper($lang)) . '</a> ';
    }
    echo '</nav>';
}

function mee_lang_woo_init() {
    if (!class_exists('WooCommerce')) {
        return;
    }
    add_action('woocommerce_before_single_product', 'mee_lang_show_switcher', 5);
}
add_action('init', 'mee_lang_woo_init', 20);

add_action('wp_footer', 'mee_lang_show_switcher');

/* =========================================================
   REDIRECT 301
========================================================= */

function mee_lang_redirect_301() {
    $map = get_option('mee_lang_redirects', array());
    if (!is_array($map) || empty($map)) {
        return;
    }
    $uri = isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '';
    if ($uri === '') {
        return;
    }
    $path = (string) parse_url($uri, PHP_URL_PATH);
    if (isset($map[$path])) {
        wp_safe_redirect($map[$path], 301);
        exit;
    }
    if (isset($map[$uri])) {
        wp_safe_redirect($map[$uri], 301);
        exit;
    }
}
add_action('template_redirect', 'mee_lang_redirect_301', 1);

/* =========================================================
   ADMIN MENU E PAGINE
========================================================= */

function mee_lang_admin_menu() {
    add_menu_page('MEE Lang', 'MEE Lang', 'manage_options', 'mee-lang', 'mee_lang_page_settings', 'dashicons-translation', 81);
    add_submenu_page('mee-lang', 'Editor affiancato', 'Editor affiancato', 'manage_options', 'mee-lang-editor', 'mee_lang_page_editor');
    add_submenu_page('mee-lang', 'Glossario', 'Glossario', 'manage_options', 'mee-lang-glossary', 'mee_lang_page_glossary');
    add_submenu_page('mee-lang', 'Import/Export', 'Import/Export', 'manage_options', 'mee-lang-import', 'mee_lang_page_import');
    add_submenu_page('mee-lang', 'Controllo', 'Controllo', 'manage_options', 'mee-lang-check', 'mee_lang_page_check');
}
add_action('admin_menu', 'mee_lang_admin_menu');

function mee_lang_page_settings() {
    if (!current_user_can('manage_options')) {
        wp_die('Permessi insufficienti.');
    }
    if (isset($_POST['mee_lang_save_settings']) && check_admin_referer('mee_lang_settings')) {
        $langs_raw = isset($_POST['mee_lang_languages']) ? (string) $_POST['mee_lang_languages'] : '';
        $langs = array_filter(array_map('trim', preg_split('/[\r\n,]+/', $langs_raw)));
        $langs = array_map('mee_lang_sanitize_lang', $langs);
        update_option('mee_lang_languages', $langs);
        $def = isset($_POST['mee_lang_default_lang']) ? mee_lang_sanitize_lang($_POST['mee_lang_default_lang']) : mee_lang_default_lang();
        update_option('mee_lang_default_lang', $def);
        $license = isset($_POST['mee_lang_license_key']) ? sanitize_text_field($_POST['mee_lang_license_key']) : '';
        update_option('mee_lang_license_key', $license);
        echo '<div class="updated"><p>Impostazioni salvate.</p></div>';
    }
    $langs = mee_lang_get_languages();
    $all_checked = get_option('mee_lang_languages', array('it', 'en'));
    ?>
    <div class="wrap">
        <h1>MEE Lang - Impostazioni</h1>
        <form method="post">
            <?php wp_nonce_field('mee_lang_settings'); ?>
            <table class="form-table">
                <tr>
                    <th><label for="mee_lang_languages">Lingue (separate da virgola o riga)</label></th>
                    <td><textarea id="mee_lang_languages" name="mee_lang_languages" rows="3" cols="40"><?php echo esc_textarea(implode("\n", $all_checked)); ?></textarea>
                        <p class="description">Gratis: massimo 2 lingue. Licenza valida abilita piu lingue.</p></td>
                </tr>
                <tr>
                    <th><label for="mee_lang_default_lang">Lingua predefinita</label></th>
                    <td><input type="text" id="mee_lang_default_lang" name="mee_lang_default_lang" value="<?php echo esc_attr(mee_lang_default_lang()); ?>" /></td>
                </tr>
                <tr>
                    <th><label for="mee_lang_license_key">Chiave cliente</label></th>
                    <td><input type="password" id="mee_lang_license_key" name="mee_lang_license_key" value="<?php echo esc_attr(mee_lang_license_key()); ?>" style="width:300px" />
                        <p class="description"><?php echo mee_lang_license_valid() ? 'Chiave valida (locale).' : 'Nessuna chiave valida.'; ?></p></td>
                </tr>
            </table>
            <p><button type="submit" name="mee_lang_save_settings" class="button button-primary">Salva</button></p>
        </form>
        <p>Lingue attive: <?php echo esc_html(implode(', ', $langs)); ?></p>
    </div>
    <?php
}

function mee_lang_page_editor() {
    if (!current_user_can('manage_options')) {
        wp_die('Permessi insufficienti.');
    }
    $source_id = isset($_REQUEST['source_id']) ? (int) $_REQUEST['source_id'] : 0;
    $target_id = isset($_REQUEST['target_id']) ? (int) $_REQUEST['target_id'] : 0;
    $create = isset($_POST['mee_lang_create_translation']) ? (int) $_POST['mee_lang_create_translation'] : 0;

    if (isset($_POST['mee_lang_save_translation']) && check_admin_referer('mee_lang_editor')) {
        $target_id = isset($_POST['target_id']) ? (int) $_POST['target_id'] : 0;
        $source_id = isset($_POST['source_id']) ? (int) $_POST['source_id'] : 0;
        if ($create === 1 && $target_id <= 0 && $source_id > 0) {
            $target_lang = isset($_POST['target_lang']) ? mee_lang_sanitize_lang($_POST['target_lang']) : mee_lang_default_lang();
            $new_id = mee_lang_create_translation($source_id, $target_lang, true);
            if (is_wp_error($new_id)) {
                echo '<div class="error"><p>' . esc_html($new_id->get_error_message()) . '</p></div>';
            } else {
                $target_id = (int) $new_id;
            }
        }
        if ($target_id > 0) {
            $title = isset($_POST['target_title']) ? wp_unslash($_POST['target_title']) : '';
            $content = isset($_POST['target_content']) ? wp_unslash($_POST['target_content']) : '';
            $excerpt = isset($_POST['target_excerpt']) ? wp_unslash($_POST['target_excerpt']) : '';
            wp_update_post(array(
                'ID'           => $target_id,
                'post_title'   => sanitize_text_field($title),
                'post_content' => wp_kses_post($content),
                'post_excerpt' => sanitize_textarea_field($excerpt),
            ));
            update_post_meta($target_id, '_mee_lang_manual', 1);
            if (isset($_POST['target_lang']) && $_POST['target_lang'] !== '') {
                update_post_meta($target_id, '_mee_lang', mee_lang_sanitize_lang($_POST['target_lang']));
            }
            if (isset($_POST['target_group']) && $_POST['target_group'] !== '') {
                update_post_meta($target_id, '_mee_lang_group', sanitize_text_field($_POST['target_group']));
            }
            echo '<div class="updated"><p>Traduzione salvata.</p></div>';
        }
    }

    $source = $source_id > 0 ? get_post($source_id) : null;
    $target = $target_id > 0 ? get_post($target_id) : null;
    $source_lang = $source ? mee_lang_get_post_lang($source->ID) : mee_lang_default_lang();
    $target_lang = $target ? mee_lang_get_post_lang($target->ID) : '';
    $group = $source ? mee_lang_get_post_group($source->ID) : '';
    if ($target && $group === '') {
        $group = mee_lang_get_post_group($target->ID);
    }

    $langs = mee_lang_get_languages();
    ?>
    <div class="wrap">
        <h1>Editor affiancato</h1>
        <form method="get" action="" style="margin-bottom:15px;">
            <input type="hidden" name="page" value="mee-lang-editor" />
            <label>Post sorgente ID: <input type="number" name="source_id" value="<?php echo esc_attr($source_id); ?>" /></label>
            <label style="margin-left:10px;">Post target ID: <input type="number" name="target_id" value="<?php echo esc_attr($target_id); ?>" /></label>
            <button class="button" type="submit">Carica</button>
        </form>

        <form method="post">
            <?php wp_nonce_field('mee_lang_editor'); ?>
            <input type="hidden" name="source_id" value="<?php echo esc_attr($source_id); ?>" />
            <input type="hidden" name="target_id" value="<?php echo esc_attr($target_id); ?>" />
            <table class="widefat striped" style="width:100%;">
                <thead><tr><th>Sorgente</th><th>Traduzione</th></tr></thead>
                <tbody>
                    <tr>
                        <td style="width:50%; vertical-align:top;">
                            <?php if ($source) : ?>
                                <p><strong><?php echo esc_html($source->post_title); ?></strong> (<?php echo esc_html($source_lang); ?>)</p>
                                <div style="border:1px solid #ddd;padding:8px;max-height:400px;overflow:auto;"><?php echo wp_kses_post(wpautop($source->post_content)); ?></div>
                            <?php else : ?>
                                <p>Inserisci un ID post sorgente.</p>
                            <?php endif; ?>
                        </td>
                        <td style="width:50%; vertical-align:top;">
                            <?php if ($target || $create) : ?>
                                <p>
                                    <label>Lingua target:
                                        <select name="target_lang">
                                            <?php foreach ($langs as $code) : ?>
                                                <option value="<?php echo esc_attr($code); ?>" <?php selected($target_lang !== '' ? $target_lang : mee_lang_default_lang(), $code); ?>><?php echo esc_html($code); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </label>
                                </p>
                                <p><label>Gruppo: <input type="text" name="target_group" value="<?php echo esc_attr($group); ?>" /></label></p>
                                <p><label>Titolo target:<br><input type="text" name="target_title" value="<?php echo $target ? esc_attr($target->post_title) : ''; ?>" style="width:100%" /></label></p>
                                <p><label>Contenuto target:<br><textarea name="target_content" rows="12" style="width:100%"><?php echo $target ? esc_textarea($target->post_content) : ''; ?></textarea></label></p>
                                <p><label>Estratto target:<br><textarea name="target_excerpt" rows="3" style="width:100%"><?php echo $target ? esc_textarea($target->post_excerpt) : ''; ?></textarea></label></p>
                                <label><input type="checkbox" name="mee_lang_create_translation" value="1" <?php checked($target_id <= 0, true); ?> /> Crea nuova traduzione se il target non esiste</label>
                            <?php else : ?>
                                <p>Nessun target caricato. Spunta la creazione.</p>
                                <label><input type="checkbox" name="mee_lang_create_translation" value="1" /> Crea nuova traduzione dal sorgente</label>
                            <?php endif; ?>
                        </td>
                    </tr>
                </tbody>
            </table>
            <p><button type="submit" name="mee_lang_save_translation" class="button button-primary">Salva traduzione</button></p>
        </form>

        <?php
        if ($source) {
            echo '<h2>Glossario condiviso (per traduttore)</h2>';
            mee_lang_render_glossary_table(mee_lang_get_languages());
        }
        ?>
    </div>
    <?php
}

function mee_lang_render_glossary_table($langs = null) {
    global $wpdb;
    if ($langs === null) {
        $langs = mee_lang_get_languages();
    }
    $rows = $wpdb->get_results("SELECT * FROM " . MEE_LANG_GLOSSARY_TABLE . " ORDER BY term ASC, lang ASC");
    echo '<table class="widefat striped"><thead><tr><th>Termine</th><th>Lingua</th><th>Traduzione</th><th>Pronuncia</th><th>Nota</th><th>Manuale</th></tr></thead><tbody>';
    if (empty($rows)) {
        echo '<tr><td colspan="6">Nessun termine.</td></tr>';
    } else {
        foreach ($rows as $row) {
            echo '<tr>';
            echo '<td>' . esc_html($row->term) . '</td>';
            echo '<td>' . esc_html($row->lang) . '</td>';
            echo '<td>' . esc_html($row->translation) . '</td>';
            echo '<td>' . esc_html($row->pronunciation) . '</td>';
            echo '<td>' . esc_html($row->note) . '</td>';
            echo '<td>' . ((int) $row->is_manual === 1 ? 'Si' : 'No') . '</td>';
            echo '</tr>';
        }
    }
    echo '</tbody></table>';
}

/* =========================================================
   GLOSSARIO CRUD
========================================================= */

function mee_lang_page_glossary() {
    if (!current_user_can('manage_options')) {
        wp_die('Permessi insufficienti.');
    }
    global $wpdb;
    $table = MEE_LANG_GLOSSARY_TABLE;
    $message = '';

    if (isset($_POST['mee_lang_glossary_save']) && check_admin_referer('mee_lang_glossary')) {
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $term = isset($_POST['term']) ? sanitize_text_field($_POST['term']) : '';
        $lang = isset($_POST['lang']) ? mee_lang_sanitize_lang($_POST['lang']) : mee_lang_default_lang();
        $translation = isset($_POST['translation']) ? sanitize_textarea_field($_POST['translation']) : '';
        $pronunciation = isset($_POST['pronunciation']) ? sanitize_text_field($_POST['pronunciation']) : '';
        $note = isset($_POST['note']) ? sanitize_textarea_field($_POST['note']) : '';
        $is_manual = isset($_POST['is_manual']) && $_POST['is_manual'] === '1' ? 1 : 0;

        if ($term === '' || $translation === '') {
            $message = 'Termine e traduzione sono obbligatori.';
        } else {
            $data = array(
                'term'          => $term,
                'lang'          => $lang,
                'translation'   => $translation,
                'pronunciation' => $pronunciation,
                'note'          => $note,
                'is_manual'     => $is_manual,
            );
            $format = array('%s', '%s', '%s', '%s', '%s', '%d');
            if ($id > 0) {
                $wpdb->update($table, $data, array('id' => $id), $format, array('%d'));
            } else {
                $wpdb->replace($table, $data, $format);
            }
            $message = 'Termine salvato.';
        }
    }

    if (isset($_POST['mee_lang_glossary_delete']) && check_admin_referer('mee_lang_glossary')) {
        $id = isset($_POST['delete_id']) ? (int) $_POST['delete_id'] : 0;
        if ($id > 0) {
            $wpdb->delete($table, array('id' => $id), array('%d'));
            $message = 'Termine eliminato.';
        }
    }

    $edit_id = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
    $row = null;
    if ($edit_id > 0) {
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $edit_id));
    }
    $langs = mee_lang_get_languages();
    ?>
    <div class="wrap">
        <h1>Glossario condiviso</h1>
        <?php if ($message !== '') : ?>
            <div class="updated"><p><?php echo esc_html($message); ?></p></div>
        <?php endif; ?>

        <h2><?php echo $row ? 'Modifica termine' : 'Nuovo termine'; ?></h2>
        <form method="post">
            <?php wp_nonce_field('mee_lang_glossary'); ?>
            <input type="hidden" name="id" value="<?php echo $row ? (int) $row->id : 0; ?>" />
            <table class="form-table">
                <tr><th>Termine</th><td><input type="text" name="term" value="<?php echo $row ? esc_attr($row->term) : ''; ?>" /></td></tr>
                <tr><th>Lingua</th><td>
                    <select name="lang">
                        <?php foreach ($langs as $code) : ?>
                            <option value="<?php echo esc_attr($code); ?>" <?php selected($row ? $row->lang : mee_lang_default_lang(), $code); ?>><?php echo esc_html($code); ?></option>
                        <?php endforeach; ?>
                    </select>
                </td></tr>
                <tr><th>Traduzione</th><td><textarea name="translation" rows="3" cols="50"><?php echo $row ? esc_textarea($row->translation) : ''; ?></textarea></td></tr>
                <tr><th>Pronuncia</th><td><input type="text" name="pronunciation" value="<?php echo $row ? esc_attr($row->pronunciation) : ''; ?>" /></td></tr>
                <tr><th>Nota</th><td><textarea name="note" rows="3" cols="50"><?php echo $row ? esc_textarea($row->note) : ''; ?></textarea></td></tr>
                <tr><th>Manuale</th><td><label><input type="checkbox" name="is_manual" value="1" <?php checked($row && (int) $row->is_manual === 1, true); ?> /> Traduzione fatta a mano</label></td></tr>
            </table>
            <p><button type="submit" name="mee_lang_glossary_save" class="button button-primary">Salva</button></p>
        </form>

        <h2>Elenco termini</h2>
        <?php mee_lang_render_glossary_table(); ?>

        <h2>Azioni</h2>
        <p><a class="button" href="<?php echo esc_url(wp_nonce_url(add_query_arg(array('page' => 'mee-lang-glossary', 'mee_action' => 'export'), admin_url('admin.php')), 'mee_lang_glossary')); ?>">Esporta CSV</a></p>

        <?php
        if (isset($_GET['mee_action']) && $_GET['mee_action'] === 'export' && check_admin_referer('mee_lang_glossary')) {
            mee_lang_export_glossary_csv();
        }
        ?>

        <h2>Elimina termine</h2>
        <form method="post" style="display:inline;">
            <?php wp_nonce_field('mee_lang_glossary'); ?>
            <input type="number" name="delete_id" placeholder="ID termine" />
            <button type="submit" name="mee_lang_glossary_delete" class="button">Elimina</button>
        </form>
    </div>
    <?php
}

function mee_lang_export_glossary_csv() {
    global $wpdb;
    $table = MEE_LANG_GLOSSARY_TABLE;
    $rows = $wpdb->get_results("SELECT term, lang, translation, pronunciation, note, is_manual FROM $table ORDER BY term ASC, lang ASC", ARRAY_A);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="mee-lang-glossary.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, array('term', 'lang', 'translation', 'pronunciation', 'note', 'is_manual'));
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

function mee_lang_page_import() {
    if (!current_user_can('manage_options')) {
        wp_die('Permessi insufficienti.');
    }
    global $wpdb;
    $table = MEE_LANG_GLOSSARY_TABLE;
    $message = '';
    $results = array();

    if (isset($_POST['mee_lang_import_csv']) && check_admin_referer('mee_lang_import_csv')) {
        $overwrite_manual = isset($_POST['overwrite_manual']) && $_POST['overwrite_manual'] === '1';
        if (isset($_FILES['csv_file']) && is_array($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
            $results = mee_lang_import_glossary_csv($_FILES['csv_file']['tmp_name'], $overwrite_manual);
            $message = 'Import CSV completato.';
        } else {
            $message = 'File CSV non valido.';
        }
    }

    if (isset($_POST['mee_lang_import_wpml']) && check_admin_referer('mee_lang_import_sources')) {
        $results = array_merge($results, mee_lang_import_wpml());
        $message = 'Import da WPML provato.';
    }
    if (isset($_POST['mee_lang_import_polylang']) && check_admin_referer('mee_lang_import_sources')) {
        $results = array_merge($results, mee_lang_import_polylang());
        $message = 'Import da Polylang provato.';
    }

    ?>
    <div class="wrap">
        <h1>Import/Export</h1>
        <?php if ($message !== '') : ?>
            <div class="updated"><p><?php echo esc_html($message); ?></p></div>
        <?php endif; ?>
        <?php if (!empty($results)) : ?>
            <ul>
                <?php foreach ($results as $r) : ?>
                    <li><?php echo esc_html($r); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <h2>Import glossario da CSV</h2>
        <form method="post" enctype="multipart/form-data">
            <?php wp_nonce_field('mee_lang_import_csv'); ?>
            <input type="file" name="csv_file" accept=".csv" required />
            <p><label><input type="checkbox" name="overwrite_manual" value="1" /> Sovrascrivi anche i termini manuali</label></p>
            <p><button type="submit" name="mee_lang_import_csv" class="button button-primary">Importa CSV</button></p>
        </form>

        <h2>Import da plugin multilingue</h2>
        <form method="post">
            <?php wp_nonce_field('mee_lang_import_sources'); ?>
            <p>
                <button type="submit" name="mee_lang_import_wpml" class="button" <?php echo class_exists('SitePress') ? '' : 'disabled'; ?>>Importa da WPML</button>
                <button type="submit" name="mee_lang_import_polylang" class="button" <?php echo function_exists('pll_get_post_translations') ? '' : 'disabled'; ?>>Importa da Polylang</button>
            </p>
            <p>WPML disponibile: <?php echo class_exists('SitePress') ? 'Si' : 'No'; ?>. Polylang disponibile: <?php echo function_exists('pll_get_post_translations') ? 'Si' : 'No'; ?>.</p>
        </form>
    </div>
    <?php
}

function mee_lang_import_glossary_csv($file, $overwrite_manual) {
    global $wpdb;
    $table = MEE_LANG_GLOSSARY_TABLE;
    $out = array();
    $handle = fopen($file, 'r');
    if (!$handle) {
        return array('Impossibile aprire il file CSV.');
    }
    $header = fgetcsv($handle);
    $map = array();
    if (is_array($header)) {
        foreach ($header as $i => $col) {
            $map[trim((string) $col)] = $i;
        }
    }
    $has_header = isset($map['term']);
    if (!$has_header) {
        rewind($handle);
    }
    $count = 0;
    $skipped = 0;
    while (($data = fgetcsv($handle)) !== false) {
        if (!is_array($data) || empty($data)) {
            continue;
        }
        if (!$has_header && count($data) < 2) {
            continue;
        }
        $term_idx = isset($map['term']) ? $map['term'] : 0;
        $lang_idx = isset($map['lang']) ? $map['lang'] : 1;
        $tr_idx = isset($map['translation']) ? $map['translation'] : 2;
        $pron_idx = isset($map['pronunciation']) ? $map['pronunciation'] : 3;
        $note_idx = isset($map['note']) ? $map['note'] : 4;
        $man_idx = isset($map['is_manual']) ? $map['is_manual'] : 5;

        $term = isset($data[$term_idx]) ? sanitize_text_field($data[$term_idx]) : '';
        $lang = isset($data[$lang_idx]) ? mee_lang_sanitize_lang($data[$lang_idx]) : mee_lang_default_lang();
        $translation = isset($data[$tr_idx]) ? sanitize_textarea_field($data[$tr_idx]) : '';
        $pronunciation = isset($data[$pron_idx]) ? sanitize_text_field($data[$pron_idx]) : '';
        $note = isset($data[$note_idx]) ? sanitize_textarea_field($data[$note_idx]) : '';
        $is_manual = isset($data[$man_idx]) ? (int) $data[$man_idx] : 0;

        if ($term === '' || $translation === '') {
            continue;
        }
        if (!in_array($lang, mee_lang_get_languages(), true)) {
            $lang = mee_lang_default_lang();
        }

        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT id, is_manual FROM $table WHERE term = %s AND lang = %s",
            $term, $lang
        ));

        if ($existing && (int) $existing->is_manual === 1 && !$overwrite_manual && $is_manual !== 1) {
            $skipped++;
            continue;
        }

        $data_row = array(
            'term'          => $term,
            'lang'          => $lang,
            'translation'   => $translation,
            'pronunciation' => $pronunciation,
            'note'          => $note,
            'is_manual'     => $is_manual === 1 ? 1 : 0,
        );
        $format = array('%s', '%s', '%s', '%s', '%s', '%d');
        if ($existing) {
            $wpdb->update($table, $data_row, array('id' => (int) $existing->id), $format, array('%d'));
        } else {
            $wpdb->insert($table, $data_row, $format);
        }
        $count++;
    }
    fclose($handle);
    $out[] = "Termini importati/aggiornati: $count.";
    if ($skipped > 0) {
        $out[] = "Termini manuali saltati: $skipped.";
    }
    return $out;
}

function mee_lang_import_wpml() {
    $out = array();
    if (!class_exists('SitePress')) {
        return array('WPML non rilevato.');
    }
    global $sitepress;
    if (!is_object($sitepress) || !method_exists($sitepress, 'get_element_trid')) {
        return array('API WPML non disponibile.');
    }
    $post_types = mee_lang_get_supported_post_types_for_ui();
    $total = 0;
    foreach ($post_types as $post_type) {
        $posts = get_posts(array(
            'post_type'      => $post_type,
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'fields'         => 'ids',
        ));
        foreach ($posts as $post_id) {
            $trid = $sitepress->get_element_trid($post_id, 'post_' . $post_type);
            if (empty($trid)) {
                continue;
            }
            if (!method_exists($sitepress, 'get_element_translations')) {
                continue;
            }
            $translations = $sitepress->get_element_translations($trid, 'post_' . $post_type);
            if (!is_array($translations) || empty($translations)) {
                continue;
            }
            $group = 'wpml_trid_' . (int) $trid;
            foreach ($translations as $lang_code => $translation) {
                $element_id = 0;
                if (is_object($translation) && isset($translation->element_id)) {
                    $element_id = (int) $translation->element_id;
                } elseif (is_array($translation) && isset($translation['element_id'])) {
                    $element_id = (int) $translation['element_id'];
                }
                if ($element_id <= 0) {
                    continue;
                }
                $lang = mee_lang_sanitize_lang($lang_code);
                if (!in_array($lang, mee_lang_get_languages(), true)) {
                    $lang = mee_lang_default_lang();
                }
                if (mee_lang_post_is_manual($element_id)) {
                    continue;
                }
                update_post_meta($element_id, '_mee_lang', $lang);
                update_post_meta($element_id, '_mee_lang_group', $group);
                $total++;
            }
        }
    }
    $out[] = "WPML: post collegati: $total.";
    return $out;
}

function mee_lang_import_polylang() {
    $out = array();
    if (!function_exists('pll_get_post_translations')) {
        return array('Polylang non rilevato.');
    }
    $post_types = mee_lang_get_supported_post_types_for_ui();
    $total = 0;
    foreach ($post_types as $post_type) {
        $posts = get_posts(array(
            'post_type'      => $post_type,
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'fields'         => 'ids',
        ));
        foreach ($posts as $post_id) {
            $translations = pll_get_post_translations($post_id);
            if (!is_array($translations) || empty($translations)) {
                continue;
            }
            $group = 'polylang_' . (int) min(array_values($translations));
            foreach ($translations as $lang_code => $translated_id) {
                $translated_id = (int) $translated_id;
                if ($translated_id <= 0) {
                    continue;
                }
                if (mee_lang_post_is_manual($translated_id)) {
                    continue;
                }
                $lang = mee_lang_sanitize_lang($lang_code);
                if (!in_array($lang, mee_lang_get_languages(), true)) {
                    $lang = mee_lang_default_lang();
                }
                update_post_meta($translated_id, '_mee_lang', $lang);
                update_post_meta($translated_id, '_mee_lang_group', $group);
                $total++;
            }
        }
    }
    $out[] = "Polylang: post collegati: $total.";
    return $out;
}

/* =========================================================
   CONTROLLO POST IMPORT
========================================================= */

function mee_lang_page_check() {
    if (!current_user_can('manage_options')) {
        wp_die('Permessi insufficienti.');
    }
    $supported = mee_lang_get_supported_post_types_for_ui();
    $missing_lang = array();
    $missing_translation = array();
    $manual_count = 0;

    $groups = array();
    foreach ($supported as $post_type) {
        $posts = get_posts(array(
            'post_type'      => $post_type,
            'post_status'    => 'any',
            'posts_per_page' => -1,
        ));
        foreach ($posts as $post) {
            $group = mee_lang_get_post_group($post->ID);
            $groups[$group] = true;
            if (get_post_meta($post->ID, '_mee_lang', true) === '') {
                $missing_lang[] = $post->ID;
            }
            if (mee_lang_post_is_manual($post->ID)) {
                $manual_count++;
            }
        }
    }

    $langs = mee_lang_get_languages();
    foreach (array_keys($groups) as $group) {
        $map = mee_lang_get_group_post_ids($group);
        foreach ($langs as $lang) {
            if (!isset($map[$lang])) {
                $missing_translation[] = $group . ' (' . $lang . ')';
            }
        }
    }

    $redirects = get_option('mee_lang_redirects', array());
    ?>
    <div class="wrap">
        <h1>Controllo post import</h1>
        <p>Post supportati senza lingua esplicita: <?php echo count($missing_lang); ?>
            <?php if (!empty($missing_lang)) : ?>
                (<?php echo esc_html(implode(', ', array_slice($missing_lang, 0, 20))); ?>)
            <?php endif; ?>
        </p>
        <p>Gruppi con traduzioni mancanti: <?php echo count($missing_translation); ?></p>
        <?php if (!empty($missing_translation)) : ?>
            <ul>
                <?php foreach (array_slice($missing_translation, 0, 100) as $item) : ?>
                    <li><?php echo esc_html($item); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <p>Traduzioni manuali: <?php echo (int) $manual_count; ?></p>
        <p>Redirect 301 configurati: <?php echo is_array($redirects) ? count($redirects) : 0; ?></p>
        <p>Lingua predefinita: <?php echo esc_html(mee_lang_default_lang()); ?></p>
    </div>
    <?php
}
```

Check for em dash: none. Good.

Probably code has issue: in import page, `check_admin_referer` for hidden action maybe. Fine.

One concern: `mee_lang_page_glossary` export called inside page after output starts; headers already sent by WordPress admin page, so CSV download won't work. Need use admin_post or early hook. Since we only output code, but functionality broken. Could move export handling to `admin_init` or use `admin_post_mee_lang_export`. But time. I'll add an init hook to handle export before headers? WordPress admin headers already sent by menu page? Actually `admin.php?page=...` renders page within admin, headers sent earlier. To download, must hook `admin_init` and exit. Let's add that quickly.

Also meta box save does not protect manual state deletion but okay.

Let's append hook in code? We can't edit after final? We can include in final only. Need adjust final code. Add near admin menu:

function mee_lang_handle_admin_actions() {
 if (is_admin() && isset($_GET['page']) && $_GET['page']==='mee-lang-glossary' && isset($_GET['mee_action']) && $_GET['mee_action']==='export' && check_admin_referer('mee_lang_glossary')) {
   mee_lang_export_glossary_csv();
 }
}
add_action('admin_init','mee_lang_handle_admin_actions');

And remove call from page. But export link with nonce. Good. Final should include. I'll produce final with this addition.

Also issue: `mee_lang_render_meta_box` selected function output. Fine.

Potential security: `mee_lang_create_translation` copies content and marks draft. okay.

No further long explanation.- Verificato: struttura del plugin, funzioni procedurali con prefisso `mee_lang_`, commenti in italiano, nessun em dash nel codice, escape delle uscite, gestione licenza locale senza chiamate esterne.
- Da provare in ambiente WordPress: attivazione e creazione tabella glossario, menu admin, salvataggio impostazioni, metabox, editor affiancato, import/export CSV, import WPML/Polylang in base agli hook delle relative API, hreflang/JSON-LD in front-end, compatibilita WooCommerce, redirect 301 e protezione traduzioni manuali.

```php
<?php
/*
Plugin Name: MEE Lang
Plugin URI: https://example.com/mee-lang
Description: Plugin multilingue gratuito per due lingue: pagina reale per lingua, glossario condiviso, import da WPML/Polylang, hreflang, JSON-LD, WooCommerce, editor affiancato, import/export CSV, controllo post import e redirect 301.
Version: 1.0.0
Author: MEE
License: GPL-2.0-or-later
Text Domain: mee-lang
Domain Path: /languages
*/

defined('ABSPATH') || exit;

define('MEE_LANG_VERSION', '1.0.0');

global $wpdb;
define('MEE_LANG_GLOSSARY_TABLE', $wpdb->prefix . 'mee_lang_glossary');

function mee_lang_sanitize_lang($code) {
    return preg_replace('/[^a-z0-9_-]/i', '', (string) $code);
}

function mee_lang_license_key() {
    return (string) get_option('mee_lang_license_key', '');
}

function mee_lang_license_valid() {
    $key = mee_lang_license_key();
    if ($key === '') {
        return false;
    }
    return (bool) preg_match('/^[A-Za-z0-9_-]{10,}$/', $key);
}

function mee_lang_remote_request($url, $args) {
    if (!mee_lang_license_valid()) {
        return new WP_Error('mee_lang_no_key', 'Nessun dato puo uscire dal sito senza la chiave del cliente.');
    }
    return wp_remote_post($url, $args);
}

function mee_lang_get_languages() {
    $stored = get_option('mee_lang_languages', array('it', 'en'));
    if (!is_array($stored) || empty($stored)) {
        $stored = array('it', 'en');
    }
    $langs = array_values(array_unique(array_filter(array_map('mee_lang_sanitize_lang', $stored))));
    if (count($langs) > 2 && !mee_lang_license_valid()) {
        $langs = array_slice($langs, 0, 2);
    }
    if (empty($langs)) {
        $langs = array('it');
    }
    return $langs;
}

function mee_lang_default_lang() {
    $def = mee_lang_sanitize_lang((string) get_option('mee_lang_default_lang', ''));
    $langs = mee_lang_get_languages();
    if ($def === '' || !in_array($def, $langs, true)) {
        $def = $langs[0];
    }
    return $def;
}

function mee_lang_is_supported_post_type($post_type) {
    $types = apply_filters('mee_lang_supported_post_types', array('post', 'page', 'product'));
    return in_array($post_type, $types, true);
}

function mee_lang_activate() {
    global $wpdb;
    $charset = $wpdb->get_charset_collate();
    $table = MEE_LANG_GLOSSARY_TABLE;
    $sql = "CREATE TABLE $table (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        term varchar(255) NOT NULL,
        lang varchar(10) NOT NULL,
        translation text NOT NULL,
        pronunciation varchar(255) DEFAULT '',
        note text DEFAULT '',
        is_manual tinyint(1) DEFAULT 0,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY term_lang (term, lang)
    ) $charset;";
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);

    if (get_option('mee_lang_languages') === false) {
        add_option('mee_lang_languages', array('it', 'en'));
    }
    if (get_option('mee_lang_default_lang') === false) {
        add_option('mee_lang_default_lang', 'it');
    }
    if (get_option('mee_lang_redirects') === false) {
        add_option('mee_lang_redirects', array());
    }
    if (get_option('mee_lang_license_key') === false) {
        add_option('mee_lang_license_key', '');
    }

    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'mee_lang_activate');

function mee_lang_init() {
    load_plugin_textdomain('mee-lang', false, dirname(plugin_basename(__FILE__)) . '/languages');
    add_rewrite_tag('%mee_lang%', '([a-z]{2})');
}
add_action('init', 'mee_lang_init');

function mee_lang_get_post_lang($post_id) {
    $lang = (string) get_post_meta((int) $post_id, '_mee_lang', true);
    if ($lang === '') {
        $lang = mee_lang_default_lang();
    }
    $lang = mee_lang_sanitize_lang($lang);
    if (!in_array($lang, mee_lang_get_languages(), true)) {
        $lang = mee_lang_default_lang();
    }
    return $lang;
}

function mee_lang_get_post_group($post_id) {
    $group = (string) get_post_meta((int) $post_id, '_mee_lang_group', true);
    if ($group === '') {
        $group = 'mee_group_' . (int) $post_id;
        update_post_meta((int) $post_id, '_mee_lang_group', $group);
    }
    return $group;
}

function mee_lang_post_is_manual($post_id) {
    return (int) get_post_meta((int) $post_id, '_mee_lang_manual', true) === 1;
}

function mee_lang_add_meta_boxes() {
    foreach (mee_lang_get_supported_post_types_for_ui() as $post_type) {
        add_meta_box(
            'mee_lang_box',
            'MEE Lang',
            'mee_lang_render_meta_box',
            $post_type,
            'side',
            'default'
        );
    }
}
add_action('add_meta_boxes', 'mee_lang_add_meta_boxes');

function mee_lang_get_supported_post_types_for_ui() {
    $supported = apply_filters('mee_lang_supported_post_types', array('post', 'page', 'product'));
    $out = array();
    foreach ($supported as $type) {
        if (post_type_exists($type)) {
            $out[] = $type;
        }
    }
    return $out;
}

function mee_lang_render_meta_box($post) {
    wp_nonce_field('mee_lang_meta_box', 'mee_lang_meta_nonce');
    $lang = mee_lang_get_post_lang($post->ID);
    $group = mee_lang_get_post_group($post->ID);
    $manual = mee_lang_post_is_manual($post->ID);
    $langs = mee_lang_get_languages();
    echo '<p><label for="mee_lang_lang">Lingua</label><br>';
    echo '<select id="mee_lang_lang" name="mee_lang_lang" style="width:100%">';
    foreach ($langs as $code) {
        printf('<option value="%s"%s>%s</option>', esc_attr($code), selected($lang, $code, false), esc_html($code));
    }
    echo '</select></p>';
    echo '<p><label for="mee_lang_group">Gruppo traduzione</label><br>';
    echo '<input type="text" id="mee_lang_group" name="mee_lang_group" value="' . esc_attr($group) . '" style="width:100%"></p>';
    echo '<p><label><input type="checkbox" name="mee_lang_manual" value="1" ' . checked($manual, true, false) . '> Traduzione fatta a mano</label></p>';

    $translations = mee_lang_get_group_post_ids($group);
    if (!empty($translations)) {
        echo '<p><strong>Traduzioni</strong></p><ul>';
        foreach ($translations as $l => $pid) {
            if ((int) $pid === (int) $post->ID) {
                continue;
            }
            $edit = get_edit_post_link($pid);
            if ($edit) {
                echo '<li><a href="' . esc_url($edit) . '">' . esc_html($l) . ' - ' . esc_html(get_the_title($pid)) . '</a></li>';
            }
        }
        echo '</ul>';
    }
}

function mee_lang_on_save_post($post_id, $post) {
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) {
        return;
    }
    if (!mee_lang_is_supported_post_type($post->post_type)) {
        return;
    }
    if (!isset($_POST['mee_lang_meta_nonce']) || !wp_verify_nonce($_POST['mee_lang_meta_nonce'], 'mee_lang_meta_box')) {
        if (get_post_meta($post_id, '_mee_lang', true) === '') {
            update_post_meta($post_id, '_mee_lang', mee_lang_default_lang());
            if (get_post_meta($post_id, '_mee_lang_group', true) === '') {
                update_post_meta($post_id, '_mee_lang_group', 'mee_group_' . (int) $post_id);
            }
        }
        return;
    }
    $lang = isset($_POST['mee_lang_lang']) ? mee_lang_sanitize_lang($_POST['mee_lang_lang']) : mee_lang_default_lang();
    $group = isset($_POST['mee_lang_group']) ? sanitize_text_field($_POST['mee_lang_group']) : ('mee_group_' . (int) $post_id);
    if ($group === '') {
        $group = 'mee_group_' . (int) $post_id;
    }
    if (!in_array($lang, mee_lang_get_languages(), true)) {
        $lang = mee_lang_default_lang();
    }
    update_post_meta($post_id, '_mee_lang', $lang);
    update_post_meta($post_id, '_mee_lang_group', $group);
    if (isset($_POST['mee_lang_manual']) && $_POST['mee_lang_manual'] === '1') {
        update_post_meta($post_id, '_mee_lang_manual', 1);
    }
}
add_action('save_post', 'mee_lang_on_save_post', 10, 2);

function mee_lang_get_group_post_ids($group) {
    global $wpdb;
    $group = sanitize_text_field($group);
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s",
        '_mee_lang_group', $group
    ));
    $out = array();
    foreach ($rows as $row) {
        $pid = (int) $row->post_id;
        $p = get_post($pid);
        if (!$p || $p->post_status === 'trash') {
            continue;
        }
        $out[mee_lang_get_post_lang($pid)] = $pid;
    }
    return $out;
}

function mee_lang_find_translation($group, $lang) {
    $map = mee_lang_get_group_post_ids($group);
    $lang = mee_lang_sanitize_lang($lang);
    return isset($map[$lang]) ? (int) $map[$lang] : 0;
}

function mee_lang_create_translation($source_post_id, $target_lang, $track_manual = false) {
    $source = get_post((int) $source_post_id);
    if (!$source || !mee_lang_is_supported_post_type($source->post_type)) {
        return new WP_Error('mee_lang_bad_source', 'Post sorgente non valido.');
    }
    $target_lang = mee_lang_sanitize_lang($target_lang);
    if (!in_array($target_lang, mee_lang_get_languages(), true)) {
        return new WP_Error('mee_lang_bad_lang', 'Lingua non valida.');
    }
    $group = mee_lang_get_post_group($source->ID);
    $existing = mee_lang_find_translation($group, $target_lang);
    if ($existing > 0) {
        if (mee_lang_post_is_manual($existing)) {
            return new WP_Error('mee_lang_manual_protected', 'La traduzione esistente e manuale e non va sovrascritta.');
        }
        return $existing;
    }

    $new_id = wp_insert_post(array(
        'post_title'   => $source->post_title,
        'post_content' => $source->post_content,
        'post_excerpt' => $source->post_excerpt,
        'post_status'  => 'draft',
        'post_type'    => $source->post_type,
        'post_author'  => get_current_user_id() ? get_current_user_id() : (int) $source->post_author,
    ), true);

    if (is_wp_error($new_id)) {
        return $new_id;
    }
    update_post_meta($new_id, '_mee_lang', $target_lang);
    update_post_meta($new_id, '_mee_lang_group', $group);
    if ($track_manual) {
        update_post_meta($new_id, '_mee_lang_manual', 1);
    }
    return (int) $new_id;
}

function mee_lang_hreflang_tags() {
    if (!is_singular()) {
        return;
    }
    $post_id = get_queried_object_id();
    if (!$post_id || !mee_lang_is_supported_post_type(get_post_type($post_id))) {
        return;
    }
    $group = mee_lang_get_post_group($post_id);
    $langs = mee_lang_get_languages();
    foreach ($langs as $lang) {
        $target = mee_lang_find_translation($group, $lang);
        if ($target > 0) {
            echo '<link rel="alternate" hreflang="' . esc_attr($lang) . '" href="' . esc_url(get_permalink($target)) . '" />' . "\n";
        }
    }
    $default = mee_lang_default_lang();
    $default_id = mee_lang_find_translation($group, $default);
    if ($default_id > 0) {
        echo '<link rel="alternate" hreflang="x-default" href="' . esc_url(get_permalink($default_id)) . '" />' . "\n";
    }
}
add_action('wp_head', 'mee_lang_hreflang_tags', 1);

function mee_lang_json_ld() {
    if (!is_singular()) {
        return;
    }
    $post_id = get_queried_object_id();
    if (!$post_id) {
        return;
    }
    $data = array(
        '@context'   => 'https://schema.org',
        '@type'      => 'WebPage',
        'name'       => get_the_title($post_id),
        'url'        => get_permalink($post_id),
        'inLanguage' => mee_lang_get_post_lang($post_id),
    );
    echo '<script type="application/ld+json">' . wp_json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
}
add_action('wp_head', 'mee_lang_json_ld', 2);

function mee_lang_show_switcher() {
    if (!is_singular()) {
        return;
    }
    $post_id = get_queried_object_id();
    if (!$post_id || !mee_lang_is_supported_post_type(get_post_type($post_id))) {
        return;
    }
    $group = mee_lang_get_post_group($post_id);
    $translations = mee_lang_get_group_post_ids($group);
    $current_lang = mee_lang_get_post_lang($post_id);
    if (count($translations) <= 1) {
        return;
    }
    echo '<nav class="mee-lang-switcher" aria-label="Lingua">';
    foreach ($translations as $lang => $pid) {
        $class = ($lang === $current_lang) ? 'current' : '';
        echo '<a class="' . esc_attr($class) . '" href="' . esc_url(get_permalink($pid)) . '">' . esc_html(strtoupper($lang)) . '</a> ';
    }
    echo '</nav>';
}

function mee_lang_woo_init() {
    if (!class_exists('WooCommerce')) {
        return;
    }
    add_action('woocommerce_before_single_product', 'mee_lang_show_switcher', 5);
}
add_action('init', 'mee_lang_woo_init', 20);

add_action('wp_footer', 'mee_lang_show_switcher');

function mee_lang_redirect_301() {
    $map = get_option('mee_lang_redirects', array());
    if (!is_array($map) || empty($map)) {
        return;
    }
    $uri = isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '';
    if ($uri === '') {
        return;
    }
    $path = (string) parse_url($uri, PHP_URL_PATH);
    if (isset($map[$path])) {
        wp_safe_redirect($map[$path], 301);
        exit;
    }
    if (isset($map[$uri])) {
        wp_safe_redirect($map[$uri], 301);
        exit;
    }
}
add_action('template_redirect', 'mee_lang_redirect_301', 1);

function mee_lang_admin_menu() {
    add_menu_page('MEE Lang', 'MEE Lang', 'manage_options', 'mee-lang', 'mee_lang_page_settings', 'dashicons-translation', 81);
    add_submenu_page('mee-lang', 'Editor affiancato', 'Editor affiancato', 'manage_options', 'mee-lang-editor', 'mee_lang_page_editor');
    add_submenu_page('mee-lang', 'Glossario', 'Glossario', 'manage_options', 'mee-lang-glossary', 'mee_lang_page_glossary');
    add_submenu_page('mee-lang', 'Import/Export', 'Import/Export', 'manage_options', 'mee-lang-import', 'mee_lang_page_import');
    add_submenu_page('mee-lang', 'Controllo', 'Controllo', 'manage_options', 'mee-lang-check', 'mee_lang_page_check');
}
add_action('admin_menu', 'mee_lang_admin_menu');

function mee_lang_handle_admin_actions() {
    if (is_admin() && isset($_GET['page']) && $_GET['page'] === 'mee-lang-glossary' && isset($_GET['mee_action']) && $_GET['mee_action'] === 'export' && check_admin_referer('mee_lang_glossary')) {
        mee_lang_export_glossary_csv();
    }
}
add_action('admin_init', 'mee_lang_handle_admin_actions');

function mee_lang_page_settings() {
    if (!current_user_can('manage_options')) {
        wp_die('Permessi insufficienti.');
    }
    if (isset($_POST['mee_lang_save_settings']) && check_admin_referer('mee_lang_settings')) {
        $langs_raw = isset($_POST['mee_lang_languages']) ? (string) $_POST['mee_lang_languages'] : '';
        $langs = array_filter(array_map('trim', preg_split('/[\r\n,]+/', $langs_raw)));
        $langs = array_map('mee_lang_sanitize_lang', $langs);
        update_option('mee_lang_languages', $langs);
        $def = isset($_POST['mee_lang_default_lang']) ? mee_lang_sanitize_lang($_POST['mee_lang_default_lang']) : mee_lang_default_lang();
        update_option('mee_lang_default_lang', $def);
        $license = isset($_POST['mee_lang_license_key']) ? sanitize_text_field($_POST['mee_lang_license_key']) : '';
        update_option('mee_lang_license_key', $license);
        echo '<div class="updated"><p>Impostazioni salvate.</p></div>';
    }
    $all_checked = get_option('mee_lang_languages', array('it', 'en'));
    ?>
    <div class="wrap">
        <h1>MEE Lang - Impostazioni</h1>
        <form method="post">
            <?php wp_nonce_field('mee_lang_settings'); ?>
            <table class="form-table">
                <tr>
                    <th><label for="mee_lang_languages">Lingue (separate da virgola o riga)</label></th>
                    <td><textarea id="mee_lang_languages" name="mee_lang_languages" rows="3" cols="40"><?php echo esc_textarea(implode("\n", $all_checked)); ?></textarea>
                        <p class="description">Gratis: massimo 2 lingue. Licenza valida abilita piu lingue.</p></td>
                </tr>
                <tr>
                    <th><label for="mee_lang_default_lang">Lingua predefinita</label></th>
                    <td><input type="text" id="mee_lang_default_lang" name="mee_lang_default_lang" value="<?php echo esc_attr(mee_lang_default_lang()); ?>" /></td>
                </tr>
                <tr>
                    <th><label for="mee_lang_license_key">Chiave cliente</label></th>
                    <td><input type="password" id="mee_lang_license_key" name="mee_lang_license_key" value="<?php echo esc_attr(mee_lang_license_key()); ?>" style="width:300px" />
                        <p class="description"><?php echo mee_lang_license_valid() ? 'Chiave valida (locale).' : 'Nessuna chiave valida.'; ?></p></td>
                </tr>
            </table>
            <p><button type="submit" name="mee_lang_save_settings" class="button button-primary">Salva</button></p>
        </form>
        <p>Lingue attive: <?php echo esc_html(implode(', ', mee_lang_get_languages())); ?></p>
    </div>
    <?php
}

function mee_lang_page_editor() {
    if (!current_user_can('manage_options')) {
        wp_die('Permessi insufficienti.');
    }
    $source_id = isset($_REQUEST['source_id']) ? (int) $_REQUEST['source_id'] : 0;
    $target_id = isset($_REQUEST['target_id']) ? (int) $_REQUEST['target_id'] : 0;
    $create = isset($_POST['mee_lang_create_translation']) ? (int) $_POST['mee_lang_create_translation'] : 0;

    if (isset($_POST['mee_lang_save_translation']) && check_admin_referer('mee_lang_editor')) {
        $target_id = isset($_POST['target_id']) ? (int) $_POST['target_id'] : 0;
        $source_id = isset($_POST['source_id']) ? (int) $_POST['source_id'] : 0;
        if ($create === 1 && $target_id <= 0 && $source_id > 0) {
            $target_lang = isset($_POST['target_lang']) ? mee_lang_sanitize_lang($_POST['target_lang']) : mee_lang_default_lang();
            $new_id = mee_lang_create_translation($source_id, $target_lang, true);
            if (is_wp_error($new_id)) {
                echo '<div class="error"><p>' . esc_html($new_id->get_error_message()) . '</p></div>';
            } else {
                $target_id = (int) $new_id;
            }
        }
        if ($target_id > 0) {
            $title = isset($_POST['target_title']) ? wp_unslash($_POST['target_title']) : '';
            $content = isset($_POST['target_content']) ? wp_unslash($_POST['target_content']) : '';
            $excerpt = isset($_POST['target_excerpt']) ? wp_unslash($_POST['target_excerpt']) : '';
            wp_update_post(array(
                'ID'           => $target_id,
                'post_title'   => sanitize_text_field($title),
                'post_content' => wp_kses_post($content),
                'post_excerpt' => sanitize_textarea_field($excerpt),
            ));
            update_post_meta($target_id, '_mee_lang_manual', 1);
            if (isset($_POST['target_lang']) && $_POST['target_lang'] !== '') {
                update_post_meta($target_id, '_mee_lang', mee_lang_sanitize_lang($_POST['target_lang']));
            }
            if (isset($_POST['target_group']) && $_POST['target_group'] !== '') {
                update_post_meta($target_id, '_mee_lang_group', sanitize_text_field($_POST['target_group']));
            }
            echo '<div class="updated"><p>Traduzione salvata.</p></div>';
        }
    }

    $source = $source_id > 0 ? get_post($source_id) : null;
    $target = $target_id > 0 ? get_post($target_id) : null;
    $source_lang = $source ? mee_lang_get_post_lang($source->ID) : mee_lang_default_lang();
    $target_lang = $target ? mee_lang_get_post_lang($target->ID) : '';
    $group = $source ? mee_lang_get_post_group($source->ID) : '';
    if ($target && $group === '') {
        $group = mee_lang_get_post_group($target->ID);
    }

    $langs = mee_lang_get_languages();
    ?>
    <div class="wrap">
        <h1>Editor affiancato</h1>
        <form method="get" action="" style="margin-bottom:15px;">
            <input type="hidden" name="page" value="mee-lang-editor" />
            <label>Post sorgente ID: <input type="number" name="source_id" value="<?php echo esc_attr($source_id); ?>" /></label>
            <label style="margin-left:10px;">Post target ID: <input type="number" name="target_id" value="<?php echo esc_attr($target_id); ?>" /></label>
            <button class="button" type="submit">Carica</button>
        </form>

        <form method="post">
            <?php wp_nonce_field('mee_lang_editor'); ?>
            <input type="hidden" name="source_id" value="<?php echo esc_attr($source_id); ?>" />
            <input type="hidden" name="target_id" value="<?php echo esc_attr($target_id); ?>" />
            <table class="widefat striped" style="width:100%;">
                <thead><tr><th>Sorgente</th><th>Traduzione</th></tr></thead>
                <tbody>
                    <tr>
                        <td style="width:50%; vertical-align:top;">
                            <?php if ($source) : ?>
                                <p><strong><?php echo esc_html($source->post_title); ?></strong> (<?php echo esc_html($source_lang); ?>)</p>
                                <div style="border:1px solid #ddd;padding:8px;max-height:400px;overflow:auto;"><?php echo wp_kses_post(wpautop($source->post_content)); ?></div>
                            <?php else : ?>
                                <p>Inserisci un ID post sorgente.</p>
                            <?php endif; ?>
                        </td>
                        <td style="width:50%; vertical-align:top;">
                            <?php if ($target || $create) : ?>
                                <p>
                                    <label>Lingua target:
                                        <select name="target_lang">
                                            <?php foreach ($langs as $code) : ?>
                                                <option value="<?php echo esc_attr($code); ?>" <?php selected($target_lang !== '' ? $target_lang : mee_lang_default_lang(), $code); ?>><?php echo esc_html($code); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </label>
                                </p>
                                <p><label>Gruppo: <input type="text" name="target_group" value="<?php echo esc_attr($group); ?>" /></label></p>
                                <p><label>Titolo target:<br><input type="text" name="target_title" value="<?php echo $target ? esc_attr($target->post_title) : ''; ?>" style="width:100%" /></label></p>
                                <p><label>Contenuto target:<br><textarea name="target_content" rows="12" style="width:100%"><?php echo $target ? esc_textarea($target->post_content) : ''; ?></textarea></label></p>
                                <p><label>Estratto target:<br><textarea name="target_excerpt" rows="3" style="width:100%"><?php echo $target ? esc_textarea($target->post_excerpt) : ''; ?></textarea></label></p>
                                <label><input type="checkbox" name="mee_lang_create_translation" value="1" <?php checked($target_id <= 0, true); ?> /> Crea nuova traduzione se il target non esiste</label>
                            <?php else : ?>
                                <p>Nessun target caricato. Spunta la creazione.</p>
                                <label><input type="checkbox" name="mee_lang_create_translation" value="1" /> Crea nuova traduzione dal sorgente</label>
                            <?php endif; ?>
                        </td>
                    </tr>
                </tbody>
            </table>
            <p><button type="submit" name="mee_lang_save_translation" class="button button-primary">Salva traduzione</button></p>
        </form>

        <?php
        if ($source) {
            echo '<h2>Glossario condiviso (per traduttore)</h2>';
            mee_lang_render_glossary_table(mee_lang_get_languages());
        }
        ?>
    </div>
    <?php
}

function mee_lang_render_glossary_table($langs = null) {
    global $wpdb;
    if ($langs === null) {
        $langs = mee_lang_get_languages();
    }
    $rows = $wpdb->get_results("SELECT * FROM " . MEE_LANG_GLOSSARY_TABLE . " ORDER BY term ASC, lang ASC");
    echo '<table class="widefat striped"><thead><tr><th>Termine</th><th>Lingua</th><th>Traduzione</th><th>Pronuncia</th><th>Nota</th><th>Manuale</th></tr></thead><tbody>';
    if (empty($rows)) {
        echo '<tr><td colspan="6">Nessun termine.</td></tr>';
    } else {
        foreach ($rows as $row) {
            echo '<tr>';
            echo '<td>' . esc_html($row->term) . '</td>';
            echo '<td>' . esc_html($row->lang) . '</td>';
            echo '<td>' . esc_html($row->translation) . '</td>';
            echo '<td>' . esc_html($row->pronunciation) . '</td>';
            echo '<td>' . esc_html($row->note) . '</td>';
            echo '<td>' . ((int) $row->is_manual === 1 ? 'Si' : 'No') . '</td>';
            echo '</tr>';
        }
    }
    echo '</tbody></table>';
}

function mee_lang_page_glossary() {
    if (!current_user_can('manage_options')) {
        wp_die('Permessi insufficienti.');
    }
    global $wpdb;
    $table = MEE_LANG_GLOSSARY_TABLE;
    $message = '';

    if (isset($_POST['mee_lang_glossary_save']) && check_admin_referer('mee_lang_glossary')) {
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $term = isset($_POST['term']) ? sanitize_text_field($_POST['term']) : '';
        $lang = isset($_POST['lang']) ? mee_lang_sanitize_lang($_POST['lang']) : mee_lang_default_lang();
        $translation = isset($_POST['translation']) ? sanitize_textarea_field($_POST['translation']) : '';
        $pronunciation = isset($_POST['pronunciation']) ? sanitize_text_field($_POST['pronunciation']) : '';
        $note = isset($_POST['note']) ? sanitize_textarea_field($_POST['note']) : '';
        $is_manual = isset($_POST['is_manual']) && $_POST['is_manual'] === '1' ? 1 : 0;

        if ($term === '' || $translation === '') {
            $message = 'Termine e traduzione sono obbligatori.';
        } else {
            $data = array(
                'term'          => $term,
                'lang'          => $lang,
                'translation'   => $translation,
                'pronunciation' => $pronunciation,
                'note'          => $note,
                'is_manual'     => $is_manual,
            );
            $format = array('%s', '%s', '%s', '%s', '%s', '%d');
            if ($id > 0) {
                $wpdb->update($table, $data, array('id' => $id), $format, array('%d'));
            } else {
                $wpdb->replace($table, $data, $format);
            }
            $message = 'Termine salvato.';
        }
    }

    if (isset($_POST['mee_lang_glossary_delete']) && check_admin_referer('mee_lang_glossary')) {
        $id = isset($_POST['delete_id']) ? (int) $_POST['delete_id'] : 0;
        if ($id > 0) {
            $wpdb->delete($table, array('id' => $id), array('%d'));
            $message = 'Termine eliminato.';
        }
    }

    $edit_id = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
    $row = null;
    if ($edit_id > 0) {
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $edit_id));
    }
    $langs = mee_lang_get_languages();
    ?>
    <div class="wrap">
        <h1>Glossario condiviso</h1>
        <?php if ($message !== '') : ?>
            <div class="updated"><p><?php echo esc_html($message); ?></p></div>
        <?php endif; ?>

        <h2><?php echo $row ? 'Modifica termine' : 'Nuovo termine'; ?></h2>
        <form method="post">
            <?php wp_nonce_field('mee_lang_glossary'); ?>
            <input type="hidden" name="id" value="<?php echo $row ? (int) $row->id : 0; ?>" />
            <table class="form-table">
                <tr><th>Termine</th><td><input type="text" name="term" value="<?php echo $row ? esc_attr($row->term) : ''; ?>" /></td></tr>
                <tr><th>Lingua</th><td>
                    <select name="lang">
                        <?php foreach ($langs as $code) : ?>
                            <option value="<?php echo esc_attr($code); ?>" <?php selected($row ? $row->lang : mee_lang_default_lang(), $code); ?>><?php echo esc_html($code); ?></option>
                        <?php endforeach; ?>
                    </select>
                </td></tr>
                <tr><th>Traduzione</th><td><textarea name="translation" rows="3" cols="50"><?php echo $row ? esc_textarea($row->translation) : ''; ?></textarea></td></tr>
                <tr><th>Pronuncia</th><td><input type="text" name="pronunciation" value="<?php echo $row ? esc_attr($row->pronunciation) : ''; ?>" /></td></tr>
                <tr><th>Nota</th><td><textarea name="note" rows="3" cols="50"><?php echo $row ? esc_textarea($row->note) : ''; ?></textarea></td></tr>
                <tr><th>Manuale</th><td><label><input type="checkbox" name="is_manual" value="1" <?php checked($row && (int) $row->is_manual === 1, true); ?> /> Traduzione fatta a mano</label></td></tr>
            </table>
            <p><button type="submit" name="mee_lang_glossary_save" class="button button-primary">Salva</button></p>
        </form>

        <h2>Elenco termini</h2>
        <?php mee_lang_render_glossary_table(); ?>

        <h2>Azioni</h2>
        <p><a class="button" href="<?php echo esc_url(wp_nonce_url(add_query_arg(array('page' => 'mee-lang-glossary', 'mee_action' => 'export'), admin_url('admin.php')), 'mee_lang_glossary')); ?>">Esporta CSV</a></p>

        <h2>Elimina termine</h2>
        <form method="post" style="display:inline;">
            <?php wp_nonce_field('mee_lang_glossary'); ?>
            <input type="number" name="delete_id" placeholder="ID termine" />
            <button type="submit" name="mee_lang_glossary_delete" class="button">Elimina</button>
        </form>
    </div>
    <?php
}

function mee_lang_export_glossary_csv() {
    global $wpdb;
    $table = MEE_LANG_GLOSSARY_TABLE;
    $rows = $wpdb->get_results("SELECT term, lang, translation, pronunciation, note, is_manual FROM $table ORDER BY term ASC, lang ASC", ARRAY_A);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="mee-lang-glossary.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, array('term', 'lang', 'translation', 'pronunciation', 'note', 'is_manual'));
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

function mee_lang_page_import() {
    if (!current_user_can('manage_options')) {
        wp_die('Permessi insufficienti.');
    }
    global $wpdb;
    $table = MEE_LANG_GLOSSARY_TABLE;
    $message = '';
    $results = array();

    if (isset($_POST['mee_lang_import_csv']) && check_admin_referer('mee_lang_import_csv')) {
        $overwrite_manual = isset($_POST['overwrite_manual']) && $_POST['overwrite_manual'] === '1';
        if (isset($_FILES['csv_file']) && is_array($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
            $results = mee_lang_import_glossary_csv($_FILES['csv_file']['tmp_name'], $overwrite_manual);
            $message = 'Import CSV completato.';
        } else {
            $message = 'File CSV non valido.';
        }
    }

    if (isset($_POST['mee_lang_import_wpml']) && check_admin_referer('mee_lang_import_sources')) {
        $results = array_merge($results, mee_lang_import_wpml());
        $message = 'Import da WPML provato.';
    }
    if (isset($_POST['mee_lang_import_polylang']) && check_admin_referer('mee_lang_import_sources')) {
        $results = array_merge($results, mee_lang_import_polylang());
        $message = 'Import da Polylang provato.';
    }

    ?>
    <div class="wrap">
        <h1>Import/Export</h1>
        <?php if ($message !== '') : ?>
            <div class="updated"><p><?php echo esc_html($message); ?></p></div>
        <?php endif; ?>
        <?php if (!empty($results)) : ?>
            <ul>
                <?php foreach ($results as $r) : ?>
                    <li><?php echo esc_html($r); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <h2>Import glossario da CSV</h2>
        <form method="post" enctype="multipart/form-data">
            <?php wp_nonce_field('mee_lang_import_csv'); ?>
            <input type="file" name="csv_file" accept=".csv" required />
            <p><label><input type="checkbox" name="overwrite_manual" value="1" /> Sovrascrivi anche i termini manuali</label></p>
            <p><button type="submit" name="mee_lang_import_csv" class="button button-primary">Importa CSV</button></p>
        </form>

        <h2>Import da plugin multilingue</h2>
        <form method="post">
            <?php wp_nonce_field('mee_lang_import_sources'); ?>
            <p>
                <button type="submit" name="mee_lang_import_wpml" class="button" <?php echo class_exists('SitePress') ? '' : 'disabled'; ?>>Importa da WPML</button>
                <button type="submit" name="mee_lang_import_polylang" class="button" <?php echo function_exists('pll_get_post_translations') ? '' : 'disabled'; ?>>Importa da Polylang</button>
            </p>
            <p>WPML disponibile: <?php echo class_exists('SitePress') ? 'Si' : 'No'; ?>. Polylang disponibile: <?php echo function_exists('pll_get_post_translations') ? 'Si' : 'No'; ?>.</p>
        </form>
    </div>
    <?php
}

function mee_lang_import_glossary_csv($file, $overwrite_manual) {
    global $wpdb;
    $table = MEE_LANG_GLOSSARY_TABLE;
    $out = array();
    $handle = fopen($file, 'r');
    if (!$handle) {
        return array('Impossibile aprire il file CSV.');
    }
    $header = fgetcsv($handle);
    $map = array();
    if (is_array($header)) {
        foreach ($header as $i => $col) {
            $map[trim((string) $col)] = $i;
        }
    }
    $has_header = isset($map['term']);
    if (!$has_header) {
        rewind($handle);
    }
    $count = 0;
    $skipped = 0;
    while (($data = fgetcsv($handle)) !== false) {
        if (!is_array($data) || empty($data)) {
            continue;
        }
        if (!$has_header && count($data) < 2) {
            continue;
        }
        $term_idx = isset($map['term']) ? $map['term'] : 0;
        $lang_idx = isset($map['lang']) ? $map['lang'] : 1;
        $tr_idx = isset($map['translation']) ? $map['translation'] : 2;
        $pron_idx = isset($map['pronunciation']) ? $map['pronunciation'] : 3;
        $note_idx = isset($map['note']) ? $map['note'] : 4;
        $man_idx = isset($map['is_manual']) ? $map['is_manual'] : 5;

        $term = isset($data[$term_idx]) ? sanitize_text_field($data[$term_idx]) : '';
        $lang = isset($data[$lang_idx]) ? mee_lang_sanitize_lang($data[$lang_idx]) : mee_lang_default_lang();
        $translation = isset($data[$tr_idx]) ? sanitize_textarea_field($data[$tr_idx]) : '';
        $pronunciation = isset($data[$pron_idx]) ? sanitize_text_field($data[$pron_idx]) : '';
        $note = isset($data[$note_idx]) ? sanitize_textarea_field($data[$note_idx]) : '';
        $is_manual = isset($data[$man_idx]) ? (int) $data[$man_idx] : 0;

        if ($term === '' || $translation === '') {
            continue;
        }
        if (!in_array($lang, mee_lang_get_languages(), true)) {
            $lang = mee_lang_default_lang();
        }

        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT id, is_manual FROM $table WHERE term = %s AND lang = %s",
            $term, $lang
        ));

        if ($existing && (int) $existing->is_manual === 1 && !$overwrite_manual && $is_manual !== 1) {
            $skipped++;
            continue;
        }

        $data_row = array(
            'term'          => $term,
            'lang'          => $lang,
            'translation'   => $translation,
            'pronunciation' => $pronunciation,
            'note'          => $note,
            'is_manual'     => $is_manual === 1 ? 1 : 0,
        );
        $format = array('%s', '%s', '%s', '%s', '%s', '%d');
        if ($existing) {
            $wpdb->update($table, $data_row, array('id' => (int) $existing->id), $format, array('%d'));
        } else {
            $wpdb->insert($table, $data_row, $format);
        }
        $count++;
    }
    fclose($handle);
    $out[] = "Termini importati/aggiornati: $count.";
    if ($skipped > 0) {
        $out[] = "Termini manuali saltati: $skipped.";
    }
    return $out;
}

function mee_lang_import_wpml() {
    $out = array();
    if (!class_exists('SitePress')) {
        return array('WPML non rilevato.');
    }
    global $sitepress;
    if (!is_object($sitepress) || !method_exists($sitepress, 'get_element_trid')) {
        return array('API WPML non disponibile.');
    }
    $post_types = mee_lang_get_supported_post_types_for_ui();
    $total = 0;
    foreach ($post_types as $post_type) {
        $posts = get_posts(array(
            'post_type'      => $post_type,
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'fields'         => 'ids',
        ));
        foreach ($posts as $post_id) {
            $trid = $sitepress->get_element_trid($post_id, 'post_' . $post_type);
            if (empty($trid)) {
                continue;
            }
            if (!method_exists($sitepress, 'get_element_translations')) {
                continue;
            }
            $translations = $sitepress->get_element_translations($trid, 'post_' . $post_type);
            if (!is_array($translations) || empty($translations)) {
                continue;
            }
            $group = 'wpml_trid_' . (int) $trid;
            foreach ($translations as $lang_code => $translation) {
                $element_id = 0;
                if (is_object($translation) && isset($translation->element_id)) {
                    $element_id = (int) $translation->element_id;
                } elseif (is_array($translation) && isset($translation['element_id'])) {
                    $element_id = (int) $translation['element_id'];
                }
                if ($element_id <= 0) {
                    continue;
                }
                $lang = mee_lang_sanitize_lang($lang_code);
                if (!in_array($lang, mee_lang_get_languages(), true)) {
                    $lang = mee_lang_default_lang();
                }
                if (mee_lang_post_is_manual($element_id)) {
                    continue;
                }
                update_post_meta($element_id, '_mee_lang', $lang);
                update_post_meta($element_id, '_mee_lang_group', $group);
                $total++;
            }
        }
    }
    $out[] = "WPML: post collegati: $total.";
    return $out;
}

function mee_lang_import_polylang() {
    $out = array();
    if (!function_exists('pll_get_post_translations')) {
        return array('Polylang non rilevato.');
    }
    $post_types = mee_lang_get_supported_post_types_for_ui();
    $total = 0;
    foreach ($post_types as $post_type) {
        $posts = get_posts(array(
            'post_type'      => $post_type,
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'fields'         => 'ids',
        ));
        foreach ($posts as $post_id) {
            $translations = pll_get_post_translations($post_id);
            if (!is_array($translations) || empty($translations)) {
                continue;
            }
            $group = 'polylang_' . (int) min(array_values($translations));
            foreach ($translations as $lang_code => $translated_id) {
                $translated_id = (int) $translated_id;
                if ($translated_id <= 0) {
                    continue;
                }
                if (mee_lang_post_is_manual($translated_id)) {
                    continue;
                }
                $lang = mee_lang_sanitize_lang($lang_code);
                if (!in_array($lang, mee_lang_get_languages(), true)) {
                    $lang = mee_lang_default_lang();
                }
                update_post_meta($translated_id, '_mee_lang', $lang);
                update_post_meta($translated_id, '_mee_lang_group', $group);
                $total++;
            }
        }
    }
    $out[] = "Polylang: post collegati: $total.";
    return $out;
}

function mee_lang_page_check() {
    if (!current_user_can('manage_options')) {
        wp_die('Permessi insufficienti.');
    }
    $supported = mee_lang_get_supported_post_types_for_ui();
    $missing_lang = array();
    $missing_translation = array();
    $manual_count = 0;

    $groups = array();
    foreach ($supported as $post_type) {
        $posts = get_posts(array(
            'post_type'      => $post_type,
            'post_status'    => 'any',
            'posts_per_page' => -1,
        ));
        foreach ($posts as $post) {
            $group = mee_lang_get_post_group($post->ID);
            $groups[$group] = true;
            if (get_post_meta($post->ID, '_mee_lang', true) === '') {
                $missing_lang[] = $post->ID;
            }
            if (mee_lang_post_is_manual($post->ID)) {
                $manual_count++;
            }
        }
    }

    $langs = mee_lang_get_languages();
    foreach (array_keys($groups) as $group) {
        $map = mee_lang_get_group_post_ids($group);
        foreach ($langs as $lang) {
            if (!isset($map[$lang])) {
                $missing_translation[] = $group . ' (' . $lang . ')';
            }
        }
    }

    $redirects = get_option('mee_lang_redirects', array());
    ?>
    <div class="wrap">
        <h1>Controllo post import</h1>
        <p>Post supportati senza lingua esplicita: <?php echo count($missing_lang); ?>
            <?php if (!empty($missing_lang)) : ?>
                (<?php echo esc_html(implode(', ', array_slice($missing_lang, 0, 20))); ?>)
            <?php endif; ?>
        </p>
        <p>Gruppi con traduzioni mancanti: <?php echo count($missing_translation); ?></p>
        <?php if (!empty($missing_translation)) : ?>
            <ul>
                <?php foreach (array_slice($missing_translation, 0, 100) as $item) : ?>
                    <li><?php echo esc_html($item); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <p>Traduzioni manuali: <?php echo (int) $manual_count; ?></p>
        <p>Redirect 301 configurati: <?php echo is_array($redirects) ? count($redirects) : 0; ?></p>
        <p>Lingua predefinita: <?php echo esc_html(mee_lang_default_lang()); ?></p>
    </div>
    <?php
}
```