```php
<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Restituisce il nome della tabella dei suggerimenti.
 */
function mee_lang_suggerimenti_nome_tabella() {
    global $wpdb;
    return $wpdb->prefix . 'mee_lang_suggerimenti';
}

/**
 * Crea o aggiorna la tabella dei suggerimenti.
 */
function mee_lang_suggerimenti_installa() {
    global $wpdb;

    $tabella = mee_lang_suggerimenti_nome_tabella();
    $charset = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE {$tabella} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        post_id bigint(20) unsigned NOT NULL DEFAULT 0,
        lingua_da varchar(10) NOT NULL DEFAULT '',
        lingua_a varchar(10) NOT NULL DEFAULT '',
        testo_originale longtext NOT NULL,
        traduzione_proposta longtext NOT NULL,
        stato varchar(20) NOT NULL DEFAULT 'in_attesa',
        autore varchar(255) NOT NULL DEFAULT '',
        email varchar(254) NOT NULL DEFAULT '',
        data datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
        PRIMARY KEY (id),
        KEY stato (stato),
        KEY post_id (post_id)
    ) {$charset};";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);
}
add_action('init', 'mee_lang_suggerimenti_installa', 99);

/**
 * Verifica se nel post corrente va mostrato il form.
 * Il form viene mostrato solo sulle copie, cioe sui post
 * che appartengono a un gruppo di traduzione.
 *
 * @param int $post_id ID del post.
 * @return bool
 */
function mee_lang_suggerimenti_mostra_form($post_id) {
    $post_id = absint($post_id);
    if ($post_id <= 0) {
        return false;
    }
    if (!function_exists('mee_lang_gruppo')) {
        return false;
    }
    $gruppo = mee_lang_gruppo($post_id);
    return !empty($gruppo);
}

/**
 * Restituisce l'HTML del form di suggerimento.
 *
 * @param int $post_id ID del post.
 * @return string
 */
function mee_lang_suggerimenti_form_html($post_id) {
    $post_id = absint($post_id);
    $lingua_post = '';
    if (function_exists('mee_lang_lingua_del_post')) {
        $lingua_post = (string) mee_lang_lingua_del_post($post_id);
    }
    $lingua_default = (string) get_option('mee_lang_lingua_default', 'it');

    $output = '';
    if (isset($_GET['mee_lang_suggerimento']) && sanitize_text_field(wp_unslash($_GET['mee_lang_suggerimento'])) === 'inviato') {
        $output .= '<div style="margin:1em 0;padding:.75em;border:1px solid #c3c4c7;background:#f0f6fc;">Suggerimento inviato e in attesa di approvazione.</div>';
    }

    $output .= '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="margin-top:1.5em;padding:1em;border:1px solid #ddd;background:#fafafa;">';
    $output .= '<h3 style="margin-top:0;">Suggerisci una traduzione</h3>';

    $output .= '<p><label>Testo originale<br><textarea name="testo_originale" rows="4" cols="60" required></textarea></label></p>';
    $output .= '<p><label>Traduzione proposta<br><textarea name="traduzione_proposta" rows="4" cols="60" required></textarea></label></p>';
    $output .= '<p><label>Lingua di origine<br><input type="text" name="lingua_da" value="' . esc_attr($lingua_default) . '" required></label></p>';
    $output .= '<p><label>Lingua di destinazione<br><input type="text" name="lingua_a" value="' . esc_attr($lingua_post) . '" required></label></p>';
    $output .= '<p><label>Nome (facoltativo)<br><input type="text" name="autore"></label></p>';
    $output .= '<p><label>Email (facoltativa)<br><input type="email" name="email"></label></p>';

    $output .= '<input type="hidden" name="action" value="mee_lang_suggerimenti_invia">';
    $output .= '<input type="hidden" name="post_id" value="' . esc_attr($post_id) . '">';
    $output .= wp_nonce_field('mee_lang_suggerisci_nonce', 'mee_lang_suggerisci_nonce', true, false);

    $output .= '<p><button type="submit">Invia suggerimento</button></p>';
    $output .= '</form>';

    return $output;
}

/**
 * Inserisce il form nel contenuto quando appropriato.
 *
 * @param string $content Contenuto.
 * @return string
 */
function mee_lang_suggerimenti_filter_contenuto($content) {
    if (!is_singular() || !in_the_loop() || !is_main_query()) {
        return $content;
    }
    $post_id = get_the_ID();
    if (!mee_lang_suggerimenti_mostra_form($post_id)) {
        return $content;
    }
    return $content . mee_lang_suggerimenti_form_html($post_id);
}
add_filter('the_content', 'mee_lang_suggerimenti_filter_contenuto', 20);

/**
 * Gestisce l'invio del suggerimento dai lettori.
 */
function mee_lang_suggerimenti_invia() {
    if (!isset($_POST['mee_lang_suggerisci_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mee_lang_suggerisci_nonce'])), 'mee_lang_suggerisci_nonce')) {
        wp_die('Nonce non valido.');
    }

    global $wpdb;

    $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
    $lingua_da = isset($_POST['lingua_da']) ? sanitize_text_field(wp_unslash($_POST['lingua_da'])) : '';
    $lingua_a = isset($_POST['lingua_a']) ? sanitize_text_field(wp_unslash($_POST['lingua_a'])) : '';
    $testo_originale = isset($_POST['testo_originale']) ? sanitize_textarea_field(wp_unslash($_POST['testo_originale'])) : '';
    $traduzione_proposta = isset($_POST['traduzione_proposta']) ? sanitize_textarea_field(wp_unslash($_POST['traduzione_proposta'])) : '';
    $autore = isset($_POST['autore']) ? sanitize_text_field(wp_unslash($_POST['autore'])) : '';
    $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';

    if ($lingua_da === '' || $lingua_a === '' || $testo_originale === '' || $traduzione_proposta === '') {
        wp_die('Dati mancanti.');
    }

    $wpdb->insert(
        mee_lang_suggerimenti_nome_tabella(),
        array(
            'post_id'              => $post_id,
            'lingua_da'            => $lingua_da,
            'lingua_a'             => $lingua_a,
            'testo_originale'      => $testo_originale,
            'traduzione_proposta'  => $traduzione_proposta,
            'stato'                => 'in_attesa',
            'autore'               => $autore,
            'email'                => $email,
            'data'                 => current_time('mysql'),
        ),
        array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
    );

    $redirect = wp_get_referer();
    if (!$redirect) {
        $redirect = home_url('/');
    }
    $redirect = add_query_arg('mee_lang_suggerimento', 'inviato', $redirect);

    wp_safe_redirect($redirect);
    exit;
}
add_action('admin_post_mee_lang_suggerimenti_invia', 'mee_lang_suggerimenti_invia');
add_action('admin_post_nopriv_mee_lang_suggerimenti_invia', 'mee_lang_suggerimenti_invia');

/**
 * Aggiunge una pagina nel pannello di amministrazione.
 */
function mee_lang_suggerimenti_menu() {
    add_submenu_page(
        'tools.php',
        'Suggerimenti traduzione',
        'Suggerimenti trad.',
        'manage_options',
        'mee-lang-suggerimenti',
        'mee_lang_suggerimenti_pagina'
    );
}
add_action('admin_menu', 'mee_lang_suggerimenti_menu');

/**
 * Elenco dei suggerimenti per stato.
 *
 * @param string $stato Stato richiesto.
 * @return array
 */
function mee_lang_suggerimenti_elenco($stato = 'in_attesa') {
    global $wpdb;

    $stato = sanitize_key($stato);
    if ($stato === '') {
        $stato = 'in_attesa';
    }

    $righe = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM " . mee_lang_suggerimenti_nome_tabella() . " WHERE stato = %s ORDER BY id DESC",
        $stato
    ));

    if (!is_array($righe)) {
        return array();
    }
    return $righe;
}

/**
 * Pagina di coda per approvare i suggerimenti.
 */
function mee_lang_suggerimenti_pagina() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $messaggio = '';
    if (isset($_GET['aggiornato'])) {
        $aggiornato = sanitize_text_field(wp_unslash($_GET['aggiornato']));
        if ($aggiornato === 'approvato') {
            $messaggio = 'Suggerimento approvato e salvato in memoria.';
        } elseif ($aggiornato === 'rifiutato') {
            $messaggio = 'Suggerimento rifiutato.';
        }
    }

    $suggerimenti = mee_lang_suggerimenti_elenco('in_attesa');

    echo '<div class="wrap">';
    echo '<h1>Suggerimenti di traduzione</h1>';

    if ($messaggio !== '') {
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html($messaggio) . '</p></div>';
    }

    echo '<table class="wp-list-table widefat fixed striped">';
    echo '<thead><tr>';
    echo '<th>ID</th><th>Post</th><th>Lingue</th><th>Testo originale</th><th>Traduzione proposta</th><th>Autore</th><th>Data</th><th>Azioni</th>';
    echo '</tr></thead><tbody>';

    if (empty($suggerimenti)) {
        echo '<tr><td colspan="8">Nessun suggerimento in attesa.</td></tr>';
    } else {
        foreach ($suggerimenti as $riga) {
            $id = absint($riga->id);
            $url_approva = wp_nonce_url(
                admin_url('admin-post.php?action=mee_lang_suggerimenti_approva&id=' . $id),
                'mee_lang_suggerimenti_azione_' . $id
            );
            $url_rifiuta = wp_nonce_url(
                admin_url('admin-post.php?action=mee_lang_suggerimenti_rifiuta&id=' . $id),
                'mee_lang_suggerimenti_azione_' . $id
            );

            echo '<tr>';
            echo '<td>' . esc_html($id) . '</td>';
            echo '<td>' . esc_html(absint($riga->post_id)) . '</td>';
            echo '<td>' . esc_html($riga->lingua_da . ' &rarr; ' . $riga->lingua_a) . '</td>';
            echo '<td>' . esc_html($riga->testo_originale) . '</td>';
            echo '<td>' . esc_html($riga->traduzione_proposta) . '</td>';
            echo '<td>' . esc_html($riga->autore) . '</td>';
            echo '<td>' . esc_html($riga->data) . '</td>';
            echo '<td>';
            echo '<a class="button button-primary" href="' . esc_url($url_approva) . '">Approva</a> ';
            echo '<a class="button" href="' . esc_url($url_rifiuta) . '">Rifiuta</a>';
            echo '</td>';
            echo '</tr>';
        }
    }

    echo '</tbody></table>';
    echo '</div>';
}

/**
 * Gestisce l'approvazione di un suggerimento.
 */
function mee_lang_suggerimenti_approva() {
    if (!current_user_can('manage_options')) {
        wp_die('Permessi insufficienti.');
    }

    $id = isset($_GET['id']) ? absint($_GET['id']) : 0;
    if ($id <= 0) {
        wp_die('ID non valido.');
    }
    check_admin_referer('mee_lang_suggerimenti_azione_' . $id);

    global $wpdb;

    $riga = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM " . mee_lang_suggerimenti_nome_tabella() . " WHERE id = %d",
        $id
    ));

    if ($riga) {
        if (function_exists('mee_lang_memoria_salva_a_mano')) {
            mee_lang_memoria_salva_a_mano(
                (string) $riga->testo_originale,
                (string) $riga->lingua_da,
                (string) $riga->lingua_a,
                (string) $riga->traduzione_proposta
            );
        }

        $wpdb->update(
            mee_lang_suggerimenti_nome_tabella(),
            array('stato' => 'approvata'),
            array('id' => $id),
            array('%s'),
            array('%d')
        );
    }

    wp_safe_redirect(admin_url('tools.php?page=mee-lang-suggerimenti&aggiornato=approvato'));
    exit;
}
add_action('admin_post_mee_lang_suggerimenti_approva', 'mee_lang_suggerimenti_approva');

/**
 * Gestisce il rifiuto di un suggerimento.
 */
function mee_lang_suggerimenti_rifiuta() {
    if (!current_user_can('manage_options')) {
        wp_die('Permessi insufficienti.');
    }

    $id = isset($_GET['id']) ? absint($_GET['id']) : 0;
    if ($id <= 0) {
        wp_die('ID non valido.');
    }
    check_admin_referer('mee_lang_suggerimenti_azione_' . $id);

    global $wpdb;
    $wpdb->update(
        mee_lang_suggerimenti_nome_tabella(),
        array('stato' => 'rifiutata'),
        array('id' => $id),
        array('%s'),
        array('%d')
    );

    wp_safe_redirect(admin_url('tools.php?page=mee-lang-suggerimenti&aggiornato=rifiutato'));
    exit;
}
add_action('admin_post_mee_lang_suggerimenti_rifiuta', 'mee_lang_suggerimenti_rifiuta');
```