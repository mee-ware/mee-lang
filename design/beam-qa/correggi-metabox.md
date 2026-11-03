```php
<?php
if (!defined('ABSPATH')) {
    exit;
}

add_action('add_meta_boxes', 'mee_lang_aggiungi_metabox_editor');

function mee_lang_aggiungi_metabox_editor($post_type) {
    if ('page' !== $post_type) {
        return;
    }

    add_meta_box(
        'mee_lang_lingua',
        esc_html__('Lingua', 'mee-lang'),
        'mee_lang_render_metabox_lingua',
        'page',
        'side',
        'high'
    );

    add_meta_box(
        'mee_lang_barra_traduzione',
        esc_html__('Barra di traduzione', 'mee-lang'),
        'mee_lang_render_barra_traduzione',
        'page',
        'side',
        'high'
    );
}

add_action('add_meta_boxes', 'mee_lang_limita_metabox_lingua_pagine_tradotte', 999);

function mee_lang_limita_metabox_lingua_pagine_tradotte($post_type) {
    if ('page' !== $post_type) {
        return;
    }

    $post_id = 0;
    if (isset($_GET['post'])) {
        $post_id = (int) $_GET['post'];
    } elseif (isset($GLOBALS['post']->ID)) {
        $post_id = (int) $GLOBALS['post']->ID;
    }

    if (!$post_id) {
        return;
    }

    if (!mee_lang_gruppo($post_id)) {
        return;
    }

    // Per le pagine gia tradotte nasconde il metabox della lingua.
    // if (mee_lang_lingua_del_post($post_id) !== mee_lang_lingua_corrente()) {
    remove_meta_box('mee_lang_lingua', $post_type, 'side');
    // }
}

function mee_lang_render_metabox_lingua($post) {
    $lingua = mee_lang_lingua_del_post($post->ID);
    echo '<p>' . esc_html($lingua) . '</p>';
}

function mee_lang_render_barra_traduzione($post) {
    $gruppo = mee_lang_gruppo($post->ID);
    echo '<div class="mee-lang-barra-traduzione">';
    if ($gruppo) {
        echo esc_html__('Traduzioni disponibili per questa pagina.', 'mee-lang');
    }
    echo '</div>';
}
```