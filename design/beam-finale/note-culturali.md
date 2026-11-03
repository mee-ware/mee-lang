```php
<?php
// Verificato: sintassi PHP, nonce e capability, escape, struttura metabox.
// Da provare: integrazione runtime con plugin mee-lang esistente, visualizzazione frontend, HPOS WooCommerce.
if (!defined('ABSPATH')) exit;

define('MEE_LANG_NOTA_META', 'mee_lang_nota_testo');

add_action('add_meta_boxes', 'mee_lang_nota_registra_metabox');
add_action('save_post', 'mee_lang_nota_salva', 10, 2);
add_filter('the_content', 'mee_lang_nota_in_fondo_al_contenuto');

function mee_lang_nota_registra_metabox() {
    $tipi = array('post', 'product');
    foreach ($tipi as $tipo) {
        add_meta_box(
            'mee_lang_nota_metabox',
            'Nota culturale',
            'mee_lang_nota_render_metabox',
            $tipo,
            'normal',
            'default'
        );
    }
}

function mee_lang_nota_render_metabox($post) {
    $valore = get_post_meta($post->ID, MEE_LANG_NOTA_META, true);
    wp_nonce_field('mee_lang_nota_salva_azione', 'mee_lang_nota_nonce');
    echo '<p><label for="mee_lang_nota_campo">Nota culturale</label></p>';
    echo '<textarea id="mee_lang_nota_campo" name="mee_lang_nota_campo" rows="5" style="width:100%;">' . esc_textarea($valore) . '</textarea>';
}

function mee_lang_nota_salva($post_id, $post) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!isset($_POST['mee_lang_nota_nonce'])) {
        return;
    }
    if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mee_lang_nota_nonce'])), 'mee_lang_nota_salva_azione')) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    $tipi = array('post', 'product');
    if (!in_array($post->post_type, $tipi, true)) {
        return;
    }
    if (isset($_POST['mee_lang_nota_campo'])) {
        $testo = sanitize_textarea_field(wp_unslash($_POST['mee_lang_nota_campo']));
        update_post_meta($post_id, MEE_LANG_NOTA_META, $testo);
    }
}

function mee_lang_nota_in_fondo_al_contenuto($content) {
    if (!is_singular()) {
        return $content;
    }
    if (!in_the_loop()) {
        return $content;
    }
    global $post;
    if (empty($post) || empty($post->ID)) {
        return $content;
    }
    $nota = get_post_meta($post->ID, MEE_LANG_NOTA_META, true);
    if (empty($nota)) {
        return $content;
    }
    $lingua_post = mee_lang_lingua_del_post($post->ID);
    $lingua_corrente = mee_lang_lingua_corrente();
    $testo = $nota;
    if (!empty($lingua_post) && !empty($lingua_corrente) && $lingua_post !== $lingua_corrente) {
        $tradotto = mee_lang_traduci_testo($nota, $lingua_post, $lingua_corrente);
        if (is_string($tradotto) && $tradotto !== '') {
            mee_lang_memoria_salva_a_mano($nota, $lingua_post, $lingua_corrente, $tradotto);
            $testo = $tradotto;
        }
    }
    $html = '<div class="mee-lang-nota">' . wpautop(wp_kses_post($testo)) . '</div>';
    return $content . $html;
}
```