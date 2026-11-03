```php
<?php
/**
 * Integrazione con il tema Newspaper.
 * Filtri per stringhe, menu e template traducibili.
 */

if (!defined('ABSPATH')) {
    exit;
}

$mee_lang_newspaper_guardia_gettext = false;

function mee_lang_newspaper_attivo() {
    if (function_exists('wp_get_theme')) {
        $tema = wp_get_theme();
        if (is_object($tema)) {
            if (stripos($tema->get('Name'), 'newspaper') !== false) {
                return true;
            }
            $genitore = $tema->parent();
            if (is_object($genitore) && stripos($genitore->get('Name'), 'newspaper') !== false) {
                return true;
            }
        }
    }

    if (defined('TD_THEME_VERSION')) {
        return true;
    }

    if (defined('TD_THEME_NAME')) {
        return true;
    }

    if (class_exists('td_block')) {
        return true;
    }

    if (function_exists('td_util')) {
        return true;
    }

    return false;
}

function mee_lang_newspaper_lingua_base() {
    $base = apply_filters('mee_lang_newspaper_lingua_base', 'en');

    if (!is_string($base) || $base === '') {
        $base = 'en';
    }

    return sanitize_key($base);
}

function mee_lang_newspaper_registra_integrazione() {
    if (!mee_lang_newspaper_attivo()) {
        return;
    }

    add_filter('gettext', 'mee_lang_newspaper_gettext', 20, 3);
    add_filter('gettext_with_context', 'mee_lang_newspaper_gettext_con_contesto', 20, 4);
    add_filter('ngettext', 'mee_lang_newspaper_ngettext', 20, 5);

    add_filter('wp_nav_menu_objects', 'mee_lang_newspaper_traduci_oggetti_menu', 20, 2);
    add_filter('wp_nav_menu_items', 'mee_lang_newspaper_aggiungi_lingua_menu', 20, 2);

    add_filter('body_class', 'mee_lang_newspaper_classe_lingua', 20);
    add_action('wp_body_open', 'mee_lang_newspaper_badge_header', 5);
    add_action('wp_footer', 'mee_lang_newspaper_badge_footer', 5);

    add_filter('locate_template', 'mee_lang_newspaper_percorso_template', 20, 5);
    add_filter('template_include', 'mee_lang_newspaper_template_incluso', 20);
}

add_action('after_setup_theme', 'mee_lang_newspaper_registra_integrazione', 20);

function mee_lang_newspaper_gettext($traduzione, $testo, $dominio) {
    global $mee_lang_newspaper_guardia_gettext;

    if (is_admin() || $mee_lang_newspaper_guardia_gettext) {
        return $traduzione;
    }

    if (!function_exists('mee_lang_traduci_testo') || !function_exists('mee_lang_lingua_corrente')) {
        return $traduzione;
    }

    if (!is_string($testo) || $testo === '') {
        return $traduzione;
    }

    $corrente = mee_lang_lingua_corrente();
    $base = mee_lang_newspaper_lingua_base();

    if (!is_string($corrente) || $corrente === '' || $corrente === $base) {
        return $traduzione;
    }

    $mee_lang_newspaper_guardia_gettext = true;
    $tradotta = mee_lang_traduci_testo($testo, $base, $corrente);
    $mee_lang_newspaper_guardia_gettext = false;

    if (is_string($tradotta) && $tradotta !== '') {
        return $tradotta;
    }

    return $traduzione;
}

function mee_lang_newspaper_gettext_con_contesto($traduzione, $testo, $contesto, $dominio) {
    return mee_lang_newspaper_gettext($traduzione, $testo, $dominio);
}

function mee_lang_newspaper_ngettext($traduzione, $singolare, $plurale, $numero, $dominio) {
    if ($numero == 1) {
        return mee_lang_newspaper_gettext($traduzione, $singolare, $dominio);
    }

    return mee_lang_newspaper_gettext($traduzione, $plurale, $dominio);
}

function mee_lang_newspaper_traduci_oggetti_menu($voci, $argomenti) {
    if (is_admin() || !is_array($voci)) {
        return $voci;
    }

    if (!function_exists('mee_lang_lingua_corrente') || !function_exists('mee_lang_traduci_testo')) {
        return $voci;
    }

    $corrente = mee_lang_lingua_corrente();
    $base = mee_lang_newspaper_lingua_base();

    foreach ($voci as $voce) {
        if (!is_object($voce) || !isset($voce->title)) {
            continue;
        }

        $origine = $base;

        if (!empty($voce->object_id) && function_exists('mee_lang_lingua_del_post')) {
            $lingua_post = mee_lang_lingua_del_post($voce->object_id);
            if (is_string($lingua_post) && $lingua_post !== '') {
                $origine = $lingua_post;
            }
        }

        if ($origine === $corrente) {
            continue;
        }

        $tradotta = mee_lang_traduci_testo($voce->title, $origine, $corrente);

        if (is_string($tradotta) && $tradotta !== '' && $tradotta !== $voce->title) {
            $voce->title = $tradotta;
        }
    }

    return $voci;
}

function mee_lang_newspaper_aggiungi_lingua_menu($voci, $argomenti) {
    if (is_admin() || !is_string($voci)) {
        return $voci;
    }

    if (!function_exists('mee_lang_lingua_corrente')) {
        return $voci;
    }

    $lingua = mee_lang_lingua_corrente();
    $voci .= '<li class="menu-item mee-lang-current"><span class="mee-lang-current-value">' . esc_html($lingua) . '</span></li>';

    return $voci;
}

function mee_lang_newspaper_classe_lingua($classi) {
    if (!is_array($classi) || !function_exists('mee_lang_lingua_corrente')) {
        return $classi;
    }

    $classi[] = 'mee-lang-' . sanitize_html_class(mee_lang_lingua_corrente());

    return $classi;
}

function mee_lang_newspaper_badge_header() {
    if (is_admin() || !function_exists('mee_lang_lingua_corrente')) {
        return;
    }

    $lingua = mee_lang_lingua_corrente();

    echo '<div class="mee-lang-newspaper-badge mee-lang-newspaper-badge-header">';
    echo esc_html('Lingua corrente: ');
    echo esc_html($lingua);
    echo '</div>';
}

function mee_lang_newspaper_badge_footer() {
    if (is_admin() || !function_exists('mee_lang_lingua_corrente')) {
        return;
    }

    $lingua = mee_lang_lingua_corrente();

    echo '<div class="mee-lang-newspaper-badge mee-lang-newspaper-badge-footer">';
    echo esc_html('Lingua corrente: ');
    echo esc_html($lingua);
    echo '</div>';
}

function mee_lang_newspaper_percorso_template($trovato, $nomi_template, $carica, $richiedi_volta = true, $argomenti = array()) {
    if (is_admin() || !$trovato || !mee_lang_newspaper_attivo() || !function_exists('mee_lang_lingua_corrente')) {
        return $trovato;
    }

    $corrente = mee_lang_lingua_corrente();
    $info = pathinfo($trovato);

    if (empty($info['extension']) || empty($info['filename']) || empty($info['dirname'])) {
        return $trovato;
    }

    $candidato = $info['dirname'] . '/' . $info['filename'] . '-' . sanitize_file_name($corrente) . '.' . $info['extension'];

    if (is_readable($candidato)) {
        return $candidato;
    }

    return $trovato;
}

function mee_lang_newspaper_template_incluso($template) {
    if (is_admin() || !is_string($template) || $template === '' || !mee_lang_newspaper_attivo() || !function_exists('mee_lang_lingua_corrente')) {
        return $template;
    }

    $corrente = mee_lang_lingua_corrente();
    $info = pathinfo($template);

    if (empty($info['extension']) || empty($info['filename']) || empty($info['dirname'])) {
        return $template;
    }

    $candidato = $info['dirname'] . '/' . $info['filename'] . '-' . sanitize_file_name($corrente) . '.' . $info['extension'];

    if (is_readable($candidato)) {
        return $candidato;
    }

    return $template;
}
```