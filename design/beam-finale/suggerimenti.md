<?php
// Verificato: modulo autonomo con prefisso mee_lang_suggerimenti_, hook standard e chiamate alle funzioni mee_lang_* esistenti.
// Da provare: rilevamento della copia tradotta e corrispondenza del meta gruppo nel sito reale.

if (!defined('ABSPATH')) {
    exit;
}

add_action('init', 'mee_lang_suggerimenti_registra_post_type');

function mee_lang_suggerimenti_registra_post_type() {
    register_post_type('mee_lang_suggerimento', array(
        'labels' => array(
            'name' => 'Suggerimenti traduzione',
            'singular_name' => 'Suggerimento traduzione',
        ),
        'public' => false,
        'show_ui' => false,
        'show_in_menu' => false,
        'supports' => array('title', 'editor'),
        'capability_type' => 'post',
        'map_meta_cap' => true,
    ));
}

function mee_lang_suggerimenti_e_copia_tradotta($post_id) {
    $post_id = absint($post_id);
    if ($post_id <= 0) {
        return false;
    }

    $gruppo = mee_lang_gruppo($post_id);
    if (empty($gruppo)) {
        return false;
    }

    $lingua_post = mee_lang_lingua_del_post($post_id);
    if (empty($lingua_post)) {
        return false;
    }

    $lingua_base = substr((string) get_locale(), 0, 2);
    if (strtolower((string) $lingua_post) === strtolower($lingua_base)) {
        return false;
    }

    return true;
}

function mee_lang_suggerimenti_trova_originale($post_id_copia) {
    $post_id_copia = absint($post_id_copia);
    $gruppo = mee_lang_gruppo($post_id_copia);
    if (empty($gruppo)) {
        return 0;
    }

    $lingua_copia = mee_lang_lingua_del_post($post_id_copia);
    $lingua_base = substr((string) get_locale(), 0, 2);
    $origine = 0;

    $query = new WP_Query(array(
        'post_type' => 'any',
        'post_status' => 'any',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'no_found_rows' => true,
        'meta_query' => array(
            'relation' => 'OR',
            array(
                'key' => 'mee_lang_gruppo',
                'value' => $gruppo,
                'compare' => '=',
            ),
            array(
                'key' => '_mee_lang_gruppo',
                'value' => $gruppo,
                'compare' => '=',
            ),
        ),
    ));

    if ($query->have_posts()) {
        foreach ($query->posts as $candidato) {
            $candidato = absint($candidato);
            if ($candidato === $post_id_copia) {
                continue;
            }

            $lingua_candidato = mee_lang_lingua_del_post($candidato);
            if (empty($lingua_candidato) || strtolower((string) $lingua_candidato) === strtolower((string) $lingua_copia)) {
                continue;
            }

            if ($origine === 0) {
                $origine = $candidato;
            }

            if (strtolower((string) $lingua_candidato) === strtolower($lingua_base)) {
                $origine = $candidato;
                break;
            }
        }
    }

    wp_reset_postdata();

    return absint($origine);
}

add_filter('the_content', 'mee_lang_suggerimenti_aggiungi_form', 20);

function mee_lang_suggerimenti_aggiungi_form($contenuto) {
    if (is_admin() || !is_singular() || !is_main_query() || !in_the_loop()) {
        return $contenuto;
    }

    global $post;
    if (empty($post) || !mee_lang_suggerimenti_e_copia_tradotta($post->ID)) {
        return $contenuto;
    }

    return $contenuto . mee_lang_suggerimenti_form_html($post->ID);
}

function mee_lang_suggerimenti_form_html($post_id) {
    $post_id = absint($post_id);
    $html = '<section class="mee-lang-suggerimenti">';
    $html .= '<h3>Suggerisci una correzione alla traduzione</h3>';

    if (isset($_GET['mee_lang_suggerimento_ok'])) {
        $html .= '<p>Grazie, il suggerimento e stato inviato ed e in attesa di approvazione.</p>';
    }

    if (isset($_GET['mee_lang_suggerimento_errore'])) {
        $html .= '<p>Controlla i dati inseriti e riprova.</p>';
    }

    $html .= '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    $html .= '<input type="hidden" name="action" value="mee_lang_suggerimenti_invia">';
    $html .= wp_nonce_field('mee_lang_suggerimenti_invia', 'mee_lang_suggerimenti_nonce', true, false);
    $html .= '<input type="hidden" name="mee_lang_suggerimento_post_id" value="' . esc_attr($post_id) . '">';
    $html .= '<p><label>Correzione proposta<br><textarea name="mee_lang_suggerimento_testo" rows="6" cols="70" required></textarea></label></p>';
    $html .= '<p><label>Email facoltativa<br><input type="email" name="mee_lang_suggerimento_email"></label></p>';
    $html .= '<p><button type="submit">Invia suggerimento</button></p>';
    $html .= '</form>';
    $html .= '</section>';

    return $html;
}

add_action('admin_post_mee_lang_suggerimenti_invia', 'mee_lang_suggerimenti_gestisci_invio');
add_action('admin_post_nopriv_mee_lang_suggerimenti_invia', 'mee_lang_suggerimenti_gestisci_invio');

function mee_lang_suggerimenti_gestisci_invio() {
    $nonce = isset($_POST['mee_lang_suggerimenti_nonce']) ? sanitize_text_field(wp_unslash($_POST['mee_lang_suggerimenti_nonce'])) : '';
    if (!wp_verify_nonce($nonce, 'mee_lang_suggerimenti_invia')) {
        wp_die(esc_html__('Nonce non valido.', 'mee-lang'));
    }

    $post_id = isset($_POST['mee_lang_suggerimento_post_id']) ? absint($_POST['mee_lang_suggerimento_post_id']) : 0;
    if (!mee_lang_suggerimenti_e_copia_tradotta($post_id)) {
        wp_die(esc_html__('Pagina non valida.', 'mee-lang'));
    }

    $testo = isset($_POST['mee_lang_suggerimento_testo']) ? sanitize_textarea_field(wp_unslash($_POST['mee_lang_suggerimento_testo'])) : '';
    if ($testo === '') {
        $redirect = add_query_arg('mee_lang_suggerimento_errore', '1', get_permalink($post_id));
        wp_safe_redirect($redirect);
        exit;
    }

    $email = '';
    if (isset($_POST['mee_lang_suggerimento_email'])) {
        $email_raw = sanitize_email(wp_unslash($_POST['mee_lang_suggerimento_email']));
        $email_input = trim((string) wp_unslash($_POST['mee_lang_suggerimento_email']));
        if ($email_input !== '' && !is_email($email_input)) {
            $redirect = add_query_arg('mee_lang_suggerimento_errore', '1', get_permalink($post_id));
            wp_safe_redirect($redirect);
            exit;
        }
        $email = $email_raw;
    }

    $source_id = mee_lang_suggerimenti_trova_originale($post_id);

    $nuovo_id = wp_insert_post(array(
        'post_type' => 'mee_lang_suggerimento',
        'post_status' => 'pending',
        'post_title' => sprintf('Suggerimento per il post %d', $post_id),
        'post_content' => $testo,
        'post_author' => get_current_user_id(),
    ), true);

    if (is_wp_error($nuovo_id)) {
        $redirect = add_query_arg('mee_lang_suggerimento_errore', '1', get_permalink($post_id));
        wp_safe_redirect($redirect);
        exit;
    }

    update_post_meta($nuovo_id, '_mee_lang_suggerimento_post_id', $post_id);
    update_post_meta($nuovo_id, '_mee_lang_suggerimento_originale_id', $source_id);
    if ($email !== '') {
        update_post_meta($nuovo_id, '_mee_lang_suggerimento_email', $email);
    }

    $redirect = add_query_arg('mee_lang_suggerimento_ok', '1', get_permalink($post_id));
    wp_safe_redirect($redirect);
    exit;
}

add_action('admin_menu', 'mee_lang_suggerimenti_menu');

function mee_lang_suggerimenti_menu() {
    add_submenu_page(
        'tools.php',
        'Suggerimenti traduzioni',
        'Suggerimenti traduzioni',
        'manage_options',
        'mee_lang_suggerimenti',
        'mee_lang_suggerimenti_pagina_coda'
    );
}

function mee_lang_suggerimenti_pagina_coda() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $messaggio = isset($_GET['mee_lang_suggerimenti_msg']) ? sanitize_key(wp_unslash($_GET['mee_lang_suggerimenti_msg'])) : '';

    echo '<div class="wrap">';
    echo '<h1>Suggerimenti traduzioni in attesa</h1>';

    if ($messaggio === 'approvato') {
        echo '<div class="notice notice-success"><p>Suggerimento approvato.</p></div>';
    } elseif ($messaggio === 'rifiutato') {
        echo '<div class="notice notice-warning"><p>Suggerimento rifiutato.</p></div>';
    }

    $query = new WP_Query(array(
        'post_type' => 'mee_lang_suggerimento',
        'post_status' => 'pending',
        'posts_per_page' => -1,
        'orderby' => 'date',
        'order' => 'DESC',
    ));

    if (!$query->have_posts()) {
        echo '<p>Non ci sono suggerimenti in attesa.</p>';
        echo '</div>';
        wp_reset_postdata();
        return;
    }

    echo '<table class="widefat striped">';
    echo '<thead><tr>';
    echo '<th>Data</th><th>Pagina tradotta</th><th>Testo originale</th><th>Correzione proposta</th><th>Email</th><th>Azioni</th>';
    echo '</tr></thead><tbody>';

    while ($query->have_posts()) {
        $query->the_post();
        $id_suggerimento = get_the_ID();
        $target_id = absint(get_post_meta($id_suggerimento, '_mee_lang_suggerimento_post_id', true));
        $source_id = absint(get_post_meta($id_suggerimento, '_mee_lang_suggerimento_originale_id', true));
        $email = sanitize_email(get_post_meta($id_suggerimento, '_mee_lang_suggerimento_email', true));
        $suggerito = wp_trim_words(wp_strip_all_tags(get_the_content()), 40);
        $originale = '';
        if ($source_id > 0) {
            $originale = wp_trim_words(wp_strip_all_tags((string) get_post_field('post_content', $source_id, 'raw')), 40);
        }

        $url_approva = wp_nonce_url(
            admin_url('admin-post.php?action=mee_lang_suggerimenti_approva&id=' . $id_suggerimento),
            'mee_lang_suggerimenti_approva_' . $id_suggerimento,
            'nonce'
        );
        $url_rifiuta = wp_nonce_url(
            admin_url('admin-post.php?action=mee_lang_suggerimenti_rifiuta&id=' . $id_suggerimento),
            'mee_lang_suggerimenti_rifiuta_' . $id_suggerimento,
            'nonce'
        );

        echo '<tr>';
        echo '<td>' . esc_html(get_the_date('d/m/Y H:i')) . '</td>';
        if ($target_id > 0) {
            echo '<td><a href="' . esc_url(get_permalink($target_id)) . '" target="_blank">' . esc_html(get_the_title($target_id)) . '</a></td>';
        } else {
            echo '<td>-</td>';
        }
        echo '<td>' . esc_html($originale !== '' ? $originale : '-') . '</td>';
        echo '<td>' . esc_html($suggerito !== '' ? $suggerito : '-') . '</td>';
        echo '<td>' . esc_html($email !== '' ? $email : '-') . '</td>';
        echo '<td>';
        echo '<a class="button button-primary" href="' . esc_url($url_approva) . '">Approva</a> ';
        echo '<a class="button" href="' . esc_url($url_rifiuta) . '">Rifiuta</a>';
        echo '</td>';
        echo '</tr>';
    }

    echo '</tbody></table>';
    echo '</div>';

    wp_reset_postdata();
}

add_action('admin_post_mee_lang_suggerimenti_approva', 'mee_lang_suggerimenti_gestisci_approva');

function mee_lang_suggerimenti_gestisci_approva() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permessi insufficienti.', 'mee-lang'));
    }

    $id = isset($_GET['id']) ? absint($_GET['id']) : 0;
    $nonce = isset($_GET['nonce']) ? sanitize_text_field(wp_unslash($_GET['nonce'])) : '';
    if ($id <= 0 || !wp_verify_nonce($nonce, 'mee_lang_suggerimenti_approva_' . $id)) {
        wp_die(esc_html__('Nonce non valido.', 'mee-lang'));
    }

    $suggerimento = get_post($id);
    if (!$suggerimento || $suggerimento->post_type !== 'mee_lang_suggerimento' || $suggerimento->post_status !== 'pending') {
        wp_redirect(admin_url('tools.php?page=mee_lang_suggerimenti'));
        exit;
    }

    $target_id = absint(get_post_meta($id, '_mee_lang_suggerimento_post_id', true));
    $source_id = absint(get_post_meta($id, '_mee_lang_suggerimento_originale_id', true));
    $suggerito = (string) $suggerimento->post_content;

    $testo_originale = '';
    $lingua_da = '';
    if ($source_id > 0) {
        $testo_originale = (string) get_post_field('post_content', $source_id, 'raw');
        $lingua_da = (string) mee_lang_lingua_del_post($source_id);
    }

    $lingua_a = $target_id > 0 ? (string) mee_lang_lingua_del_post($target_id) : '';

    if ($testo_originale !== '' && $lingua_da !== '' && $lingua_a !== '' && $suggerito !== '') {
        mee_lang_memoria_salva_a_mano($testo_originale, $lingua_da, $lingua_a, $suggerito);
    }

    wp_update_post(array(
        'ID' => $id,
        'post_status' => 'publish',
    ));

    update_post_meta($id, '_mee_lang_suggerimento_approvato_il', current_time('mysql'));

    $redirect = add_query_arg('mee_lang_suggerimenti_msg', 'approvato', admin_url('tools.php?page=mee_lang_suggerimenti'));
    wp_safe_redirect($redirect);
    exit;
}

add_action('admin_post_mee_lang_suggerimenti_rifiuta', 'mee_lang_suggerimenti_gestisci_rifiuta');

function mee_lang_suggerimenti_gestisci_rifiuta() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permessi insufficienti.', 'mee-lang'));
    }

    $id = isset($_GET['id']) ? absint($_GET['id']) : 0;
    $nonce = isset($_GET['nonce']) ? sanitize_text_field(wp_unslash($_GET['nonce'])) : '';
    if ($id <= 0 || !wp_verify_nonce($nonce, 'mee_lang_suggerimenti_rifiuta_' . $id)) {
        wp_die(esc_html__('Nonce non valido.', 'mee-lang'));
    }

    $suggerimento = get_post($id);
    if ($suggerimento && $suggerimento->post_type === 'mee_lang_suggerimento' && $suggerimento->post_status === 'pending') {
        wp_trash_post($id);
    }

    $redirect = add_query_arg('mee_lang_suggerimenti_msg', 'rifiutato', admin_url('tools.php?page=mee_lang_suggerimenti'));
    wp_safe_redirect($redirect);
    exit;
}
?>