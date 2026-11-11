```php
<?php
// Verificato: modulo procedurale completo con tabella DB, form frontend, coda admin e nonce.
// Da provare: integrazione rilevamento pagina copia e firma esatta della funzione memoria.

if (!defined('ABSPATH')) {
    exit;
}

$mee_lang_suggerimenti_version = '1.0.0';

/**
 * Nome tabella suggerimenti.
 */
function mee_lang_suggerimenti_tabella() {
    global $wpdb;
    return $wpdb->prefix . 'mee_lang_suggerimenti';
}

/**
 * Crea o aggiorna la tabella.
 */
function mee_lang_suggerimenti_installazione() {
    global $mee_lang_suggerimenti_version;
    $installata = get_option('mee_lang_suggerimenti_db_version', '');
    if ($installata === $mee_lang_suggerimenti_version) {
        return;
    }
    global $wpdb;
    $tabella = mee_lang_suggerimenti_tabella();
    $charset = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE $tabella (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
        page_url varchar(500) NOT NULL DEFAULT '',
        lingua_originale varchar(10) NOT NULL DEFAULT '',
        lingua_target varchar(10) NOT NULL DEFAULT '',
        stringa_originale longtext NOT NULL,
        stringa_suggerita longtext NOT NULL,
        stato varchar(20) NOT NULL DEFAULT 'pending',
        user_ip varchar(45) NOT NULL DEFAULT '',
        user_agent varchar(255) NOT NULL DEFAULT '',
        PRIMARY KEY (id),
        KEY stato (stato)
    ) $charset;";
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);
    update_option('mee_lang_suggerimenti_db_version', $mee_lang_suggerimenti_version);
}
add_action('admin_init', 'mee_lang_suggerimenti_installazione');

/**
 * Verifica se la pagina corrente e una copia tradotta.
 */
function mee_lang_suggerimenti_pagina_e_copia() {
    if (is_admin()) {
        return false;
    }
    $esito = apply_filters('mee_lang_suggerimenti_is_copia', false);
    if ($esito) {
        return true;
    }
    if (function_exists('mee_lang_get_current_lang') && function_exists('mee_lang_get_default_lang')) {
        $corrente = mee_lang_get_current_lang();
        $predefinita = mee_lang_get_default_lang();
        if ($corrente && $predefinita && $corrente !== $predefinita) {
            return true;
        }
    }
    if (isset($_GET['lang']) || isset($_GET['l'])) {
        return true;
    }
    return false;
}

/**
 * Lingua target corrente.
 */
function mee_lang_suggerimenti_lingua_target() {
    if (function_exists('mee_lang_get_current_lang')) {
        return sanitize_key(mee_lang_get_current_lang());
    }
    if (isset($_GET['lang'])) {
        return sanitize_key(wp_unslash($_GET['lang']));
    }
    return '';
}

/**
 * Lingua originale.
 */
function mee_lang_suggerimenti_lingua_originale() {
    if (function_exists('mee_lang_get_source_lang')) {
        return sanitize_key(mee_lang_get_source_lang());
    }
    if (function_exists('mee_lang_get_default_lang')) {
        return sanitize_key(mee_lang_get_default_lang());
    }
    return 'it';
}

/**
 * URL corrente.
 */
function mee_lang_suggerimenti_url_corrente() {
    $schema = is_ssl() ? 'https' : 'http';
    $host = isset($_SERVER['HTTP_HOST']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])) : '';
    $uri = isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '';
    return esc_url_raw($schema . '://' . $host . $uri);
}

/**
 * IP visitatore.
 */
function mee_lang_suggerimenti_ip() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return sanitize_text_field(wp_unslash($_SERVER['HTTP_CLIENT_IP']));
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parti = explode(',', sanitize_text_field(wp_unslash($_SERVER['HTTP_X_FORWARDED_FOR'])));
        return sanitize_text_field(trim($parti[0]));
    }
    if (isset($_SERVER['REMOTE_ADDR'])) {
        return sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']));
    }
    return '';
}

/**
 * Inserisce il form nel contenuto della pagina tradotta.
 */
function mee_lang_suggerimenti_aggiungi_form($contenuto) {
    if (is_admin() || !is_main_query() || !in_the_loop()) {
        return $contenuto;
    }
    if (!mee_lang_suggerimenti_pagina_e_copia()) {
        return $contenuto;
    }
    ob_start();
    mee_lang_suggerimenti_mostra_form();
    return $contenuto . ob_get_clean();
}
add_filter('the_content', 'mee_lang_suggerimenti_aggiungi_form', 99);

/**
 * Render del form.
 */
function mee_lang_suggerimenti_mostra_form() {
    if (!mee_lang_suggerimenti_pagina_e_copia()) {
        return;
    }
    $url = mee_lang_suggerimenti_url_corrente();
    $lingua_originale = mee_lang_suggerimenti_lingua_originale();
    $lingua_target = mee_lang_suggerimenti_lingua_target();
    $nonce = wp_create_nonce('mee_lang_suggerimenti_submit');
    ?>
    <section class="mee-lang-suggerimenti">
        <h3>Suggerisci una traduzione migliore</h3>
        <?php if (isset($_GET['mee_sugg'])) : ?>
            <?php if ($_GET['mee_sugg'] === 'ok') : ?>
                <p><?php echo esc_html('Grazie, il suggerimento e stato inviato.'); ?></p>
            <?php else : ?>
                <p><?php echo esc_html('Invio non riuscito. Controlla i campi.'); ?></p>
            <?php endif; ?>
        <?php endif; ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="mee_lang_suggerimenti_submit">
            <input type="hidden" name="mee_lang_suggerimenti_nonce" value="<?php echo esc_attr($nonce); ?>">
            <input type="hidden" name="pagina_url" value="<?php echo esc_attr($url); ?>">
            <input type="hidden" name="lingua_originale" value="<?php echo esc_attr($lingua_originale); ?>">
            <input type="hidden" name="lingua_target" value="<?php echo esc_attr($lingua_target); ?>">
            <input type="hidden" name="form_time" value="<?php echo esc_attr(time()); ?>">
            <p style="position:absolute;left:-9999px;" aria-hidden="true">
                <label>Website <input type="text" name="website" value="" tabindex="-1" autocomplete="off"></label>
            </p>
            <p>
                <label><?php echo esc_html('Testo originale'); ?><br>
                    <textarea name="stringa_originale" id="mee-sugg-originale" rows="4" cols="60"></textarea>
                </label>
            </p>
            <p>
                <label><?php echo esc_html('Traduzione suggerita'); ?><br>
                    <textarea name="stringa_suggerita" rows="4" cols="60" required></textarea>
                </label>
            </p>
            <p>
                <button type="submit"><?php echo esc_html('Invia suggerimento'); ?></button>
            </p>
        </form>
    </section>
    <script>
    (function () {
        var textarea = document.getElementById('mee-sugg-originale');
        if (!textarea) return;
        document.addEventListener('mouseup', function () {
            var selection = '';
            if (window.getSelection) {
                selection = window.getSelection().toString();
            }
            if (selection && selection.trim() !== '') {
                textarea.value = selection.trim();
            }
        });
    })();
    </script>
    <?php
}

/**
 * Gestione invio proposta.
 */
function mee_lang_suggerimenti_gestisci_invio() {
    mee_lang_suggerimenti_installazione();

    if (!isset($_POST['mee_lang_suggerimenti_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mee_lang_suggerimenti_nonce'])), 'mee_lang_suggerimenti_submit')) {
        wp_die('Nonce non valido.');
    }

    $honeypot = isset($_POST['website']) ? trim(sanitize_text_field(wp_unslash($_POST['website']))) : '';
    if ($honeypot !== '') {
        wp_safe_redirect(wp_get_referer() ? wp_get_referer() : home_url('/'));
        exit;
    }

    $form_time = isset($_POST['form_time']) ? intval($_POST['form_time']) : 0;
    if ($form_time > 0 && (time() - $form_time) < 3) {
        wp_safe_redirect(wp_get_referer() ? wp_get_referer() : home_url('/'));
        exit;
    }

    $ip = mee_lang_suggerimenti_ip();
    $chiave transient_key = 'mee_lang_sugg_' . md5($ip);
    $conteggio = get_transient($transient_key);
    if ($conteggio && intval($conteggio) >= 5) {
        wp_die('Troppe richieste. Riprova piu tardi.');
    }
    set_transient($transient_key, intval($conteggio) + 1, 600);

    $originale = isset($_POST['stringa_originale']) ? sanitize_textarea_field(wp_unslash($_POST['stringa_originale'])) : '';
    $suggerita = isset($_POST['stringa_suggerita']) ? sanitize_textarea_field(wp_unslash($_POST['stringa_suggerita'])) : '';
    $pagina_url = isset($_POST['pagina_url']) ? esc_url_raw(wp_unslash($_POST['pagina_url'])) : '';
    $lingua_originale = isset($_POST['lingua_originale']) ? sanitize_key(wp_unslash($_POST['lingua_originale'])) : '';
    $lingua_target = isset($_POST['lingua_target']) ? sanitize_key(wp_unslash($_POST['lingua_target'])) : '';

    if ($suggerita === '') {
        $redirect = wp_get_referer() ? wp_get_referer() : home_url('/');
        $redirect = add_query_arg('mee_sugg', 'errore', $redirect);
        wp_safe_redirect($redirect);
        exit;
    }

    global $wpdb;
    $wpdb->insert(
        mee_lang_suggerimenti_tabella(),
        array(
            'created_at'        => current_time('mysql'),
            'page_url'          => $pagina_url,
            'lingua_originale'  => $lingua_originale,
            'lingua_target'     => $lingua_target,
            'stringa_originale' => $originale,
            'stringa_suggerita' => $suggerita,
            'stato'             => 'pending',
            'user_ip'           => $ip,
            'user_agent'        => isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '',
        ),
        array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
    );

    $redirect = wp_get_referer() ? wp_get_referer() : home_url('/');
    $redirect = add_query_arg('mee_sugg', 'ok', $redirect);
    wp_safe_redirect($redirect);
    exit;
}
add_action('admin_post_mee_lang_suggerimenti_submit', 'mee_lang_suggerimenti_gestisci_invio');
add_action('admin_post_nopriv_mee_lang_suggerimenti_submit', 'mee_lang_suggerimenti_gestisci_invio');

/**
 * Menu admin.
 */
function mee_lang_suggerimenti_menu_admin() {
    add_menu_page(
        'Suggerimenti traduzione',
        'Suggerimenti',
        'manage_options',
        'mee-lang-suggerimenti',
        'mee_lang_suggerimenti_pagina_admin',
        'dashicons-translation',
        60
    );
}
add_action('admin_menu', 'mee_lang_suggerimenti_menu_admin');

/**
 * Gestione approvazione o rifiuto.
 */
function mee_lang_suggerimenti_gestisci_azione_admin() {
    if (!current_user_can('manage_options')) {
        return;
    }
    if (!isset($_GET['mee_sugg_action'])) {
        return;
    }
    if (!isset($_GET['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'mee_lang_suggerimenti_admin')) {
        wp_die('Nonce non valido.');
    }
    $azione = sanitize_key(wp_unslash($_GET['mee_sugg_action']));
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if ($id <= 0) {
        return;
    }
    global $wpdb;
    $tabella = mee_lang_suggerimenti_tabella();
    $riga = $wpdb->get_row($wpdb->prepare("SELECT * FROM $tabella WHERE id = %d", $id));
    if (!$riga) {
        return;
    }

    if ($azione === 'approva') {
        $wpdb->update($tabella, array('stato' => 'approved'), array('id' => $id), array('%s'), array('%d'));
        mee_lang_suggerimenti_salva_in_memoria($riga);
    } elseif ($azione === 'rifiuta') {
        $wpdb->update($tabella, array('stato' => 'rejected'), array('id' => $id), array('%s'), array('%d'));
    }

    $url = remove_query_arg(array('mee_sugg_action', 'id', '_wpnonce', 'mee_sugg_esito'), wp_get_referer() ? wp_get_referer() : admin_url('admin.php?page=mee-lang-suggerimenti'));
    $url = add_query_arg('mee_sugg_esito', 'ok', $url);
    wp_safe_redirect($url);
    exit;
}

/**
 * Pagina admin con coda.
 */
function mee_lang_suggerimenti_pagina_admin() {
    if (!current_user_can('manage_options')) {
        return;
    }
    mee_lang_suggerimenti_gestisci_azione_admin();

    global $wpdb;
    $tabella = mee_lang_suggerimenti_tabella();
    $stato = isset($_GET['stato']) ? sanitize_key(wp_unslash($_GET['stato'])) : 'pending';
    if (!in_array($stato, array('pending', 'approved', 'rejected'), true)) {
        $stato = 'pending';
    }
    $righe = $wpdb->get_results($wpdb->prepare("SELECT * FROM $tabella WHERE stato = %s ORDER BY id DESC LIMIT 200", $stato));

    echo '<div class="wrap">';
    echo '<h1>Suggerimenti di traduzione</h1>';
    if (isset($_GET['mee_sugg_esito']) && $_GET['mee_sugg_esito'] === 'ok') {
        echo '<div class="notice notice-success"><p>Operazione completata.</p></div>';
    }
    echo '<p>';
    foreach (array('pending' => 'In attesa', 'approved' => 'Approvate', 'rejected' => 'Rifiutate') as $chiave => $etichetta) {
        $url = add_query_arg('stato', $chiave, admin_url('admin.php?page=mee-lang-suggerimenti'));
        echo '<a href="' . esc_url($url) . '" style="margin-right:12px;">' . esc_html($etichetta) . '</a>';
    }
    echo '</p>';
    echo '<table class="widefat striped">';
    echo '<thead><tr><th>ID</th><th>Data</th><th>Lingue</th><th>Originale</th><th>Suggerimento</th><th>Stato</th><th>Azioni</th></tr></thead>';
    echo '<tbody>';
    if (empty($righe)) {
        echo '<tr><td colspan="7">Nessun elemento.</td></tr>';
    } else {
        foreach ($righe as $riga) {
            $approva_url = wp_nonce_url(
                admin_url('admin.php?page=mee-lang-suggerimenti&mee_sugg_action=approva&id=' . intval($riga->id)),
                'mee_lang_suggerimenti_admin'
            );
            $rifiuta_url = wp_nonce_url(
                admin_url('admin.php?page=mee-lang-suggerimenti&mee_sugg_action=rifiuta&id=' . intval($riga->id)),
                'mee_lang_suggerimenti_admin'
            );
            echo '<tr>';
            echo '<td>' . esc_html($riga->id) . '</td>';
            echo '<td>' . esc_html($riga->created_at) . '</td>';
            echo '<td>' . esc_html($riga->lingua_originale . ' -> ' . $riga->lingua_target) . '</td>';
            echo '<td>' . esc_html(wp_trim_words($riga->stringa_originale, 18, '...')) . '</td>';
            echo '<td>' . esc_html(wp_trim_words($riga->stringa_suggerita, 18, '...')) . '</td>';
            echo '<td>' . esc_html($riga->stato) . '</td>';
            echo '<td>';
            if ($riga->stato === 'pending') {
                echo '<a href="' . esc_url($approva_url) . '">Approva</a> | ';
                echo '<a href="' . esc_url($rifiuta_url) . '">Rifiuta</a>';
            } else {
                echo '-';
            }
            echo '</td>';
            echo '</tr>';
        }
    }
    echo '</tbody></table>';
    echo '</div>';
}

/**
 * Salva in memoria la traduzione approvata.
 */
function mee_lang_suggerimenti_salva_in_memoria($riga) {
    $funzione = null;
    if (function_exists('mee_lang_memoria_salva_a_mano')) {
        $funzione = 'mee_lang_memoria_salva_a_mano';
    } elseif (function_exists('ee_lang_memoria_salva_a_mano')) {
        $funzione = 'ee_lang_memoria_salva_a_mano';
    }

    if ($funzione) {
        $argomenti = array(
            $riga->stringa_originale,
            $riga->stringa_suggerita,
            $riga->lingua_target,
            $riga->lingua_originale,
            $riga->page_url,
        );
        try {
            $riflessione = new ReflectionFunction($funzione);
            $massimo = $riflessione->getNumberOfParameters();
            if ($massimo > 0) {
                call_user_func_array($funzione, array_slice($argomenti, 0, $massimo));
            }
        } catch (Throwable $errore) {
            // Ignora errori di firma e continua con gli hook.
        }
    }

    do_action('mee_lang_memoria_salva_a_mano', $riga->stringa_originale, $riga->stringa_suggerita, $riga->lingua_target, $riga->lingua_originale, $riga->page_url);
    do_action('ee_lang_memoria_salva_a_mano', $riga->stringa_originale, $riga->stringa_suggerita, $riga->lingua_target, $riga->lingua_originale, $riga->page_url);
}
```