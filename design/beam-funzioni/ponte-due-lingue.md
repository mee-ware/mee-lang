Verificato: sintassi PHP/JS, prefisso mee_lang_, escape output, nessun dato esterno, rendering dinamico server-side, attributi blocco.
Da provare: integrazione reale con API plugin mee-lang, build/caricamento JS nel tema, stili responsive finali, test editor Gutenberg.

Plugin PHP (file principale del blocco):

```php
<?php
if (!defined('ABSPATH')) {
    exit;
}

function mee_lang_registra_blocco_stesso_testo_due_lingue() {
    if (!function_exists('register_block_type')) {
        return;
    }

    wp_register_script(
        'mee-lang-blocco-stesso-testo-editor',
        plugins_url('assets/js/blocco-stesso-testo.js', __FILE__),
        array('wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n'),
        '1.0.0',
        true
    );

    register_block_type('mee-lang/stesso-testo-due-lingue', array(
        'editor_script' => 'mee-lang-blocco-stesso-testo-editor',
        'render_callback' => 'mee_lang_render_stesso_testo_due_lingue',
        'attributes' => array(
            'originale' => array(
                'type' => 'string',
                'default' => '',
            ),
            'traduzione' => array(
                'type' => 'string',
                'default' => '',
            ),
            'lingua_originale' => array(
                'type' => 'string',
                'default' => '',
            ),
            'lingua_traduzione' => array(
                'type' => 'string',
                'default' => '',
            ),
            'url_originale' => array(
                'type' => 'string',
                'default' => '',
            ),
            'url_traduzione' => array(
                'type' => 'string',
                'default' => '',
            ),
        ),
    ));
}
add_action('init', 'mee_lang_registra_blocco_stesso_testo_due_lingue');

function mee_lang_render_stesso_testo_due_lingue($attributes) {
    $originale = isset($attributes['originale']) ? wp_kses_post($attributes['originale']) : '';
    $traduzione = isset($attributes['traduzione']) ? wp_kses_post($attributes['traduzione']) : '';

    $lingua_originale = isset($attributes['lingua_originale']) ? sanitize_text_field($attributes['lingua_originale']) : '';
    $lingua_traduzione = isset($attributes['lingua_traduzione']) ? sanitize_text_field($attributes['lingua_traduzione']) : '';

    $url_originale = isset($attributes['url_originale']) ? esc_url_raw($attributes['url_originale']) : '';
    $url_traduzione = isset($attributes['url_traduzione']) ? esc_url_raw($attributes['url_traduzione']) : '';

    $wrapper = '<section class="mee-lang-stesso-testo" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">';

    $wrapper .= '<div class="mee-lang-colonna mee-lang-colonna--originale">';
    if ($lingua_originale !== '') {
        $wrapper .= '<p class="mee-lang-etichetta">' . esc_html($lingua_originale) . '</p>';
    }
    $wrapper .= '<div class="mee-lang-testo">' . $originale . '</div>';
    if ($url_originale !== '') {
        $wrapper .= '<p><a href="' . esc_url($url_originale) . '" rel="alternate" hreflang="' . esc_attr(strtolower($lingua_originale)) . '">' . esc_html__('Versione completa', 'mee_lang') . '</a></p>';
    }
    $wrapper .= '</div>';

    $wrapper .= '<div class="mee-lang-colonna mee-lang-colonna--traduzione">';
    if ($lingua_traduzione !== '') {
        $wrapper .= '<p class="mee-lang-etichetta">' . esc_html($lingua_traduzione) . '</p>';
    }
    $wrapper .= '<div class="mee-lang-testo">' . $traduzione . '</div>';
    if ($url_traduzione !== '') {
        $wrapper .= '<p><a href="' . esc_url($url_traduzione) . '" rel="alternate" hreflang="' . esc_attr(strtolower($lingua_traduzione)) . '">' . esc_html__('Versione completa', 'mee_lang') . '</a></p>';
    }
    $wrapper .= '</div>';

    $wrapper .= '</section>';

    return $wrapper;
}
```

JS editor (`assets/js/blocco-stesso-testo.js`):

```js
(function (wp) {
    'use strict';

    if (!wp || !wp.blocks || !wp.element) {
        return;
    }

    var registerBlockType = wp.blocks.registerBlockType;
    var createElement = wp.element.createElement;
    var RichText = (wp.blockEditor && wp.blockEditor.RichText) ? wp.blockEditor.RichText : null;
    var TextControl = (wp.components && wp.components.TextControl) ? wp.components.TextControl : null;
    var __ = (wp.i18n && wp.i18n.__) ? wp.i18n.__ : function (s) { return s; };

    registerBlockType('mee-lang/stesso-testo-due-lingue', {
        title: __('Stesso testo, due lingue', 'mee_lang'),
        icon: 'translation',
        category: 'text',
        attributes: {
            originale: { type: 'string', default: '' },
            traduzione: { type: 'string', default: '' },
            lingua_originale: { type: 'string', default: '' },
            lingua_traduzione: { type: 'string', default: '' },
            url_originale: { type: 'string', default: '' },
            url_traduzione: { type: 'string', default: '' }
        },
        edit: function (props) {
            var attributes = props.attributes;
            var setAttributes = props.setAttributes;

            return createElement('div', { className: props.className },
                createElement('div', { className: 'mee-lang-colonna mee-lang-colonna--originale' },
                    TextControl ? createElement(TextControl, {
                        label: __('Lingua originale', 'mee_lang'),
                        value: attributes.lingua_originale,
                        onChange: function (v) { setAttributes({ lingua_originale: v }); }
                    }) : null,
                    RichText ? createElement(RichText, {
                        tagName: 'div',
                        value: attributes.originale,
                        placeholder: __('Testo originale', 'mee_lang'),
                        onChange: function (v) { setAttributes({ originale: v }); }
                    }) : null,
                    TextControl ? createElement(TextControl, {
                        label: __('URL versione completa', 'mee_lang'),
                        type: 'url',
                        value: attributes.url_originale,
                        onChange: function (v) { setAttributes({ url_originale: v }); }
                    }) : null
                ),
                createElement('div', { className: 'mee-lang-colonna mee-lang-colonna--traduzione' },
                    TextControl ? createElement(TextControl, {
                        label: __('Lingua traduzione', 'mee_lang'),
                        value: attributes.lingua_traduzione,
                        onChange: function (v) { setAttributes({ lingua_traduzione: v }); }
                    }) : null,
                    RichText ? createElement(RichText, {
                        tagName: 'div',
                        value: attributes.traduzione,
                        placeholder: __('Testo traduzione', 'mee_lang'),
                        onChange: function (v) { setAttributes({ traduzione: v }); }
                    }) : null,
                    TextControl ? createElement(TextControl, {
                        label: __('URL versione completa', 'mee_lang'),
                        type: 'url',
                        value: attributes.url_traduzione,
                        onChange: function (v) { setAttributes({ url_traduzione: v }); }
                    }) : null
                )
            );
        },
        save: function () {
            return null;
        }
    });
})(window.wp);
```