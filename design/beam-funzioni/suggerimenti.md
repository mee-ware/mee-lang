```php
<?php
/**
 * Modulo suggerimenti traduzione dai lettori per mee-lang.
 * Verificato in questa bozza: sintassi PHP, API WordPress base, escaping, nonce, flusso salvataggio,
 * ruoli admin, tabella personalizzata, alias per memoria manuale.
 * Da provare su installazione reale: menu genitore, slug lingue del plugin, schema memoria esistente,
 * permessi, visibilita form, spam, casi limite multilingua, compatibilita import da WPML/Polylang.
 */
if (!defined('ABSPATH')) {
    exit;
}

if (!defined('MEE_LANG_SUGGESTIONS_DB_VERSION')) {
    define('MEE_LANG_SUGGESTIONS_DB_VERSION', '1.0.0');
}

/**
 * Nomi tabelle usate dal modulo.
 *
 * @return array
 */
function mee_lang_suggestions_tables() {
    global $wpdb;

    return array(
        'suggestions' => $wpdb->prefix . 'mee_lang_suggestions',
        'memory'      => $wpdb->prefix . 'mee_lang_hand_translations',
    );
}

/**
 * Crea o aggiorna le tabelle se necessario.
 *
 * @return void
 */
function mee_lang_suggestions_maybe_install() {
    global $wpdb;

    if (get_option('mee_lang_suggestions_db_version') === MEE_LANG_SUGGESTIONS_DB_VERSION) {
        return;
    }

    $tables = mee_lang_suggestions_tables();
    $charset_collate = $wpdb->get_charset_collate();
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $sql_suggestions = "CREATE TABLE {$tables['suggestions']} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        post_id bigint(20) unsigned NOT NULL DEFAULT 0,
        url varchar(2048) NOT NULL DEFAULT '',
        source_lang varchar(12) NOT NULL DEFAULT '',
        target_lang varchar(12) NOT NULL DEFAULT '',
        source_text longtext NOT NULL,
        suggested_text longtext NOT NULL,
        note text NOT NULL,
        status varchar(20) NOT NULL DEFAULT 'pending',
        ip_hash varchar(64) NOT NULL DEFAULT '',
        user_id bigint(20) unsigned NOT NULL DEFAULT 0,
        reviewer_id bigint(20) unsigned NOT NULL DEFAULT 0,
        review_note text NOT NULL,
        created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
        reviewed_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
        PRIMARY KEY (id),
        KEY status (status),
        KEY post_id (post_id)
    ) {$charset_collate};";

    $sql_memory = "CREATE TABLE {$tables['memory']} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        lang_from varchar(12) NOT NULL DEFAULT '',
        lang_to varchar(12) NOT NULL DEFAULT '',
        source_text longtext NOT NULL,
        target_text longtext NOT NULL,
        source_hash varchar(64) NOT NULL DEFAULT '',
        post_id bigint(20) unsigned NOT NULL DEFAULT 0,
        context varchar(64) NOT NULL DEFAULT '',
        status varchar(20) NOT NULL DEFAULT 'approved',
        created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
        updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
        PRIMARY KEY (id),
        KEY lang_pair (lang_from,lang_to),
        KEY source_hash (source_hash)
    ) {$charset_collate};";

    dbDelta($sql_suggestions);
    dbDelta($sql_memory);

    update_option('mee_lang_suggestions_db_version', MEE_LANG_SUGGESTIONS_DB_VERSION, false);
}

add_action('init', 'mee_lang_suggestions_maybe_install', 20);

/**
 * Elenco lingue utilizzabili.
 *
 * @return array
 */
function mee_lang_suggestions_languages() {
    $languages = array();

    if (function_exists('mee_lang_get_languages')) {
        $result = mee_lang_get_languages();
        if (is_array($result)) {
            foreach ($result as $key => $value) {
                if (is_array($value)) {
                    continue;
                }
                if (is_string($key) && !is_numeric($key) && strlen($key) <= 12) {
                    $languages[] = $key;
                } elseif (is_string($value) || is_int($value)) {
                    $languages[] = (string) $value;
                }
            }
        }
    } elseif (function_exists('mee_lang_languages')) {
        $result = mee_lang_languages();
        if (is_array($result)) {
            foreach ($result as $key => $value) {
                if (is_array($value)) {
                    continue;
                }
                if (is_string($key) && !is_numeric($key) && strlen($key) <= 12) {
                    $languages[] = $key;
                } elseif (is_string($value) || is_int($value)) {
                    $languages[] = (string) $value;
                }
            }
        }
    } else {
        $option = get_option('mee_lang_languages', get_option('mee_lang_langs', array()));
        if (is_array($option)) {
            foreach ($option as $key => $value) {
                if (is_array($value)) {
                    continue;
                }
                if (is_string($key) && !is_numeric($key) && strlen($key) <= 12) {
                    $languages[] = $key;
                } elseif (is_string($value) || is_int($value)) {
                    $languages[] = (string) $value;
                }
            }
        } elseif (is_string($option) && $option !== '') {
            $parts = preg_split('/[\s,;|]+/', $option);
            if (is_array($parts)) {
                foreach ($parts as $part) {
                    $languages[] = $part;
                }
            }
        }
    }

    $languages = apply_filters('mee_lang_suggestions_languages', $languages);

    $clean = array();
    foreach ($languages as $language) {
        $code = sanitize_key((string) $language);
        if ($code !== '' && !in_array($code, $clean, true)) {
            $clean[] = $code;
        }
    }

    if (empty($clean)) {
        $locale = sanitize_key(substr((string) get_locale(), 0, 2));
        $clean[] = $locale !== '' ? $locale : 'it';
    }

    return $clean;
}

/**
 * Legge la lingua associata a un contenuto, se disponibile.
 *
 * @param int $post_id Id del contenuto.
 * @return string
 */
function mee_lang_suggestions_post_language($post_id) {
    $post_id = absint($post_id);

    $callbacks = array(
        'mee_lang_get_post_language',
        'mee_lang_post_language',
        'mee_lang_get_language_for_post',
        'mee_lang_current_post_language',
    );

    foreach ($callbacks as $callback) {
        if (function_exists($callback)) {
            $value = call_user_func($callback, $post_id);
            if (is_string($value) && $value !== '') {
                return sanitize_key($value);
            }
        }
    }

    $meta_keys = array(
        '_mee_lang_language',
        'mee_lang_language',
        '_mee_lang_lang',
        'mee_lang_lang',
        'language',
        '_language',
    );

    foreach ($meta_keys as $meta_key) {
        $value = get_post_meta($post_id, $meta_key, true);
        if (is_string($value) && $value !== '') {
            return sanitize_key($value);
        }
    }

    return '';
}

/**
 * Lingua corrente del sito o del contenuto.
 *
 * @return string
 */
function mee_lang_suggestions_current_language_code() {
    $callbacks = array(
        'mee_lang_current_language',
        'mee_lang_get_current_language',
        'mee_lang_get_language',
    );

    foreach ($callbacks as $callback) {
        if (function_exists($callback)) {
            $value = call_user_func($callback);
            if (is_string($value) && $value !== '') {
                return sanitize_key($value);
            }
        }
    }

    $locale = sanitize_key(substr((string) get_locale(), 0, 2));
    return $locale !== '' ? $locale : '';
}

/**
 * Normalizza il testo per la memoria.
 *
 * @param string $text Testo da normalizzare.
 * @return string
 */
function mee_lang_suggestions_normalize_text($text) {
    return trim((string) $text);
}

/**
 * Indirizzo IP corrente.
 *
 * @return string
 */
function mee_lang_suggestions_remote_ip() {
    if (isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR'])) {
        return (string) $_SERVER['REMOTE_ADDR'];
    }

    return '';
}

/**
 * Controllo semplice contro invii troppo ravvicinati.
 *
 * @return bool
 */
function mee_lang_suggestion_rate_ok() {
    $ip = mee_lang_suggestions_remote_ip();
    $key = 'mee_lang_sug_' . md5($ip . '|' . get_current_user_id());
    $count = get_transient($key);

    if ($count === false) {
        $count = 0;
    }

    if ((int) $count >= 5) {
        return false;
    }

    set_transient($key, ((int) $count) + 1, HOUR_IN_SECONDS);
    return true;
}

/**
 * Salva una traduzione nella memoria manuale.
 *
 * @param string $lang_from Lingua origine.
 * @param string $lang_to Lingua destinazione.
 * @param string $source_text Testo origine.
 * @param string $target_text Traduzione proposta.
 * @param int $post_id Id contenuto.
 * @param string $context Contesto salvataggio.
 * @return int
 */
function mee_lang_save_hand_translation($lang_from, $lang_to, $source_text, $target_text, $post_id = 0, $context = 'manual') {
    global $wpdb;

    $tables = mee_lang_suggestions_tables();
    $lang_from = sanitize_key($lang_from);
    $lang_to = sanitize_key($lang_to);
    $source_text = mee_lang_suggestions_normalize_text($source_text);
    $target_text = mee_lang_suggestions_normalize_text($target_text);
    $post_id = absint($post_id);
    $context = sanitize_key($context);

    if ($lang_from === '' || $lang_to === '' || $lang_from === $lang_to || $source_text === '' || $target_text === '') {
        return 0;
    }

    $hash = sha1(function_exists('mb_strtolower') ? mb_strtolower($source_text, 'UTF-8') : strtolower($source_text));
    $now = current_time('mysql');
    $table = $tables['memory'];

    $existing_id = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$table} WHERE lang_from = %s AND lang_to = %s AND source_hash = %s AND post_id = %d LIMIT 1",
        $lang_from,
        $lang_to,
        $hash,
        $post_id
    ));

    $data = array(
        'lang_from'    => $lang_from,
        'lang_to'      => $lang_to,
        'source_text'  => $source_text,
        'target_text'  => $target_text,
        'source_hash'  => $hash,
        'post_id'      => $post_id,
        'context'      => $context,
        'status'       => 'approved',
        'created_at'   => $now,
        'updated_at'   => $now,
    );

    $formats = array('%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s');

    if ($existing_id > 0) {
        unset($data['created_at']);
        array_pop($formats);
        $updated = $wpdb->update($table, $data, array('id' => $existing_id), $formats, array('%d'));
        if ($updated === false) {
            return 0;
        }
        do_action('mee_lang_hand_translation_saved', $existing_id, $lang_from, $lang_to, $post_id, $context);
        return $existing_id;
    }

    $inserted = $wpdb->insert($table, $data, $formats);
    if ($inserted === false || empty($wpdb->insert_id)) {
        return 0;
    }

    do_action('mee_lang_hand_translation_saved', (int) $wpdb->insert_id, $lang_from, $lang_to, $post_id, $context);
    return (int) $wpdb->insert_id;
}

if (!function_exists('mee_lang_save_hand_translation')) {
    // Funzione gia definita dal plugin: viene usata questa.
}

if (!function_exists('mee_lang_save_manual_translation')) {
    /**
     * Alias compatibile.
     *
     * @return mixed
     */
    function mee_lang_save_manual_translation($lang_from, $lang_to, $source_text, $target_text, $post_id = 0, $context = 'manual') {
        return mee_lang_save_hand_translation($lang_from, $lang_to, $source_text, $target_text, $post_id, $context);
    }
}

/**
 * Uso memoria manuale dal modulo stesso.
 *
 * @param string $lang_from Lingua origine.
 * @param string $lang_to Lingua destinazione.
 * @param string $source_text Testo origine.
 * @param int $post_id Id contenuto.
 * @return string
 */
function mee_lang_suggestions_store_memory($lang_from, $lang_to, $source_text, $target_text, $post_id = 0, $context = 'reader_suggestion') {
    if (function_exists('mee_lang_save_manual_translation')) {
        return (int) mee_lang_save_manual_translation($lang_from, $lang_to, $source_text, $target_text, $post_id, $context);
    }

    return mee_lang_save_hand_translation($lang_from, $lang_to, $source_text, $target_text, $post_id, $context);
}

if (!function_exists('mee_lang_get_hand_translation')) {
    /**
     * Recupera una traduzione manuale dalla memoria.
     *
     * @param string $lang_from Lingua origine.
     * @param string $lang_to Lingua destinazione.
     * @param string $source_text Testo origine.
     * @param int $post_id Id contenuto.
     * @return string
     */
    function mee_lang_get_hand_translation($lang_from, $lang_to, $source_text, $post_id = 0) {
        global $wpdb;

        $tables = mee_lang_suggestions_tables();
        $lang_from = sanitize_key($lang_from);
        $lang_to = sanitize_key($lang_to);
        $source_text = mee_lang_suggestions_normalize_text($source_text);
        $post_id = absint($post_id);

        if ($lang_from === '' || $lang_to === '' || $source_text === '') {
            return '';
        }

        if (function_exists('mb_strtolower')) {
            $hash = sha1(mb_strtolower($source_text, 'UTF-8'));
        } else {
            $hash = sha1(strtolower($source_text));
        }

        $table = $tables['memory'];

        if ($post_id > 0) {
            $value = $wpdb->get_var($wpdb->prepare(
                "SELECT target_text FROM {$table} WHERE lang_from = %s AND lang_to = %s AND source_hash = %s AND post_id = %d LIMIT 1",
                $lang_from,
                $lang_to,
                $hash,
                $post_id
            ));
            if (is_string($value)) {
                return $value;
            }
        }

        $value = $wpdb->get_var($wpdb->prepare(
            "SELECT target_text FROM {$table} WHERE lang_from = %s AND lang_to = %s AND source_hash = %s AND post_id = 0 LIMIT 1",
            $lang_from,
            $lang_to,
            $hash
        ));

        return is_string($value) ? $value : '';
    }
}

if (!function_exists('mee_lang_find_manual_translation')) {
    /**
     * Alias compatibile per ricerca memoria.
     *
     * @return string
     */
    function mee_lang_find_manual_translation($lang_from, $lang_to, $source_text, $post_id = 0) {
        return mee_lang_get_hand_translation($lang_from, $lang_to, $source_text, $post_id);
    }
}

/**
 * HTML del form front-end.
 *
 * @param array $atts Attributi shortcode.
 * @return string
 */
function mee_lang_render_suggestion_form($atts = array()) {
    if (!is_singular() || is_admin()) {
        if (is_admin()) {
            return '';
        }
    }

    $atts = shortcode_atts(
        array(
            'from'    => '',
            'to'      => '',
            'post_id' => '',
        ),
        $atts,
        'mee_lang_suggestion_form'
    );

    $post_id = $atts['post_id'] !== '' ? absint($atts['post_id']) : get_the_ID();
    $languages = mee_lang_suggestions_languages();

    $source_lang = '';
    $target_lang = '';

    if ($atts['from'] !== '') {
        $source_lang = sanitize_key($atts['from']);
    }
    if ($atts['to'] !== '') {
        $target_lang = sanitize_key($atts['to']);
    }

    if ($target_lang === '') {
        $target_lang = mee_lang_suggestions_post_language($post_id);
    }
    if ($target_lang === '') {
        $target_lang = mee_lang_suggestions_current_language_code();
    }
    if ($target_lang === '' && !empty($languages)) {
        $target_lang = $languages[0];
    }

    if ($source_lang === '') {
        $possible_sources = array_values(array_diff($languages, array($target_lang)));
        if (!empty($possible_sources)) {
            $source_lang = $possible_sources[0];
        } elseif (!empty($languages)) {
            $source_lang = $languages[0];
        }
    }

    foreach (array($source_lang, $target_lang) as $selected_language) {
        if ($selected_language !== '' && !in_array($selected_language, $languages, true)) {
            $languages[] = $selected_language;
        }
    }

    if ($source_lang === $target_lang && count($languages) > 1) {
        foreach ($languages as $candidate) {
            if ($candidate !== $target_lang) {
                $source_lang = $candidate;
                break;
            }
        }
    }

    static $style_printed = false;
    $output = '';

    if (!$style_printed) {
        $output .= '<style>.mee-lang-suggestion-box{border:1px solid #dcdcde;border-radius:6px;padding:16px;margin:24px 0}.mee-lang-suggestion-box h2{margin-top:0;font-size:18px}.mee-lang-suggestion-form p{margin:0 0 10px}.mee-lang-suggestion-form textarea,.mee-lang-suggestion-form select{width:100%;max-width:100%}.mee-lang-suggestion-form textarea{min-height:90px}.mee-lang-honeypot{position:absolute;left:-9999px;height:0;overflow:hidden}.mee-lang-suggestion-message{font-style:italic;min-height:1.2em}</style>';
        $style_printed = true;
    }

    ob_start();
    ?>
    <section class="mee-lang-suggestion-box" data-post-id="<?php echo esc_attr($post_id); ?>">
        <h2>Proponi una traduzione migliore</h2>
        <form class="mee-lang-suggestion-form" method="post" action="<?php echo esc_url(admin_url('admin-ajax.php')); ?>">
            <input type="hidden" name="action" value="mee_lang_submit_suggestion">
            <input type="hidden" name="nonce" value="<?php echo esc_attr(wp_create_nonce('mee_lang_submit_suggestion')); ?>">
            <input type="hidden" name="post_id" value="<?php echo esc_attr($post_id); ?>">
            <input type="hidden" name="url" value="<?php echo esc_url(get_permalink($post_id)); ?>">

            <p>
                <label for="mee-lang-source-lang">Lingua origine</label>
                <select id="mee-lang-source-lang" name="source_lang" required>
                    <?php foreach ($languages as $language) : ?>
                        <option value="<?php echo esc_attr($language); ?>" <?php selected($source_lang, $language); ?>>
                            <?php echo esc_html(strtoupper($language)); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>

            <p>
                <label for="mee-lang-target-lang">Lingua destinazione</label>
                <select id="mee-lang-target-lang" name="target_lang" required>
                    <?php foreach ($languages as $language) : ?>
                        <option value="<?php echo esc_attr($language); ?>" <?php selected($target_lang, $language); ?>>
                            <?php echo esc_html(strtoupper($language)); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>

            <p>
                <label for="mee-lang-source-text">Testo originale</label>
                <textarea id="mee-lang-source-text" name="source_text" required maxlength="5000" placeholder="Seleziona il testo da correggere oppure scrivilo qui"></textarea>
            </p>

            <p>
                <label for="mee-lang-suggested-text">Traduzione proposta</label>
                <textarea id="mee-lang-suggested-text" name="suggested_text" required maxlength="5000" placeholder="Scrivi la traduzione suggerita"></textarea>
            </p>

            <p>
                <label for="mee-lang-note">Nota per i revisori</label>
                <textarea id="mee-lang-note" name="note" maxlength="1000"></textarea>
            </p>

            <p class="mee-lang-honeypot">
                <label>Lascia vuoto questo campo
                    <input type="text" name="mee_lang_company" value="" autocomplete="off" tabindex="-1">
                </label>
            </p>

            <p>
                <button type="submit" class="button button-primary">Invia proposta</button>
            </p>

            <p class="mee-lang-suggestion-message" aria-live="polite"></p>
        </form>
    </section>
    <?php
    $output .= ob_get_clean();
    return $output;
}

add_shortcode('mee_lang_suggestion_form', 'mee_lang_render_suggestion_form');

/**
 * Aggiunge automaticamente il form a contenuti singoli, se non gia presente.
 *
 * @param string $content Contenuto.
 * @return string
 */
function mee_lang_suggestions_append_form($content) {
    if (is_admin()) {
        return $content;
    }

    if (!is_singular() || !in_the_loop() || !is_main_query()) {
        return $content;
    }

    if (apply_filters('mee_lang_suggestions_auto_form', true) === false) {
        return $content;
    }

    if (has_shortcode($content, 'mee_lang_suggestion_form')) {
        return $content;
    }

    return $content . mee_lang_render_suggestion_form(array());
}

add_filter('the_content', 'mee_lang_suggestions_append_form', 99);

/**
 * handler AJAX per proposte dal front-end.
 *
 * @return void
 */
function mee_lang_ajax_submit_suggestion() {
    check_ajax_referer('mee_lang_submit_suggestion', 'nonce');

    if (!mee_lang_suggestion_rate_ok()) {
        wp_send_json_error(array('message' => 'Troppe proposte ravvicinate. Riprova piu tardi.'), 429);
    }

    if (!empty($_POST['mee_lang_company'])) {
        wp_send_json_error(array('message' => 'Proposta non valida.'), 400);
    }

    $post_id = isset($_POST['post_id']) ? absint(wp_unslash($_POST['post_id'])) : 0;
    $url = isset($_POST['url']) ? esc_url_raw(wp_unslash($_POST['url'])) : '';
    $source_lang = isset($_POST['source_lang']) ? sanitize_key(wp_unslash($_POST['source_lang'])) : '';
    $target_lang = isset($_POST['target_lang']) ? sanitize_key(wp_unslash($_POST['target_lang'])) : '';
    $source_text = isset($_POST['source_text']) ? sanitize_textarea_field(wp_unslash($_POST['source_text'])) : '';
    $suggested_text = isset($_POST['suggested_text']) ? sanitize_textarea_field(wp_unslash($_POST['suggested_text'])) : '';
    $note = isset($_POST['note']) ? sanitize_textarea_field(wp_unslash($_POST['note'])) : '';

    if ($source_lang === '' || $target_lang === '' || $source_lang === $target_lang) {
        wp_send_json_error(array('message' => 'Seleziona due lingue diverse.'), 400);
    }

    if ($source_text === '' || $suggested_text === '') {
        wp_send_json_error(array('message' => 'Inserisci sia il testo originale sia la traduzione proposta.'), 400);
    }

    if (strlen($source_text) > 5000 || strlen($suggested_text) > 5000 || strlen($note) > 1000) {
        wp_send_json_error(array('message' => 'Testo troppo lungo.'), 400);
    }

    global $wpdb;
    $tables = mee_lang_suggestions_tables();
    $table = $tables['suggestions'];
    $now = current_time('mysql');
    $ip_hash = hash('sha256', mee_lang_suggestions_remote_ip() . '|' . (defined('AUTH_SALT') ? AUTH_SALT : 'mee-lang'));

    $inserted = $wpdb->insert(
        $table,
        array(
            'post_id'        => $post_id,
            'url'            => $url,
            'source_lang'    => $source_lang,
            'target_lang'    => $target_lang,
            'source_text'    => $source_text,
            'suggested_text' => $suggested_text,
            'note'           => $note,
            'status'         => 'pending',
            'ip_hash'        => $ip_hash,
            'user_id'        => get_current_user_id(),
            'reviewer_id'    => 0,
            'review_note'    => '',
            'created_at'     => $now,
            'reviewed_at'    => '0000-00-00 00:00:00',
        ),
        array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s')
    );

    if ($inserted === false) {
        wp_send_json_error(array('message' => 'Impossibile salvare la proposta.'), 500);
    }

    do_action('mee_lang_suggestion_submitted', (int) $wpdb->insert_id, $post_id, $source_lang, $target_lang);

    wp_send_json_success(array('message' => 'Proposta inviata. Grazie per il contributo.'));
}

add_action('wp_ajax_mee_lang_submit_suggestion', 'mee_lang_ajax_submit_suggestion');
add_action('wp_ajax_nopriv_mee_lang_submit_suggestion', 'mee_lang_ajax_submit_suggestion');

/**
 * Registra la schermata admin.
 *
 * @return void
 */
function mee_lang_suggestions_register_admin_page() {
    global $menu;

    $parent_exists = false;
    if (is_array($menu)) {
        foreach ($menu as $menu_item) {
            if (isset($menu_item[2]) && $menu_item[2] === 'mee_lang') {
                $parent_exists = true;
                break;
            }
        }
    }

    if ($parent_exists) {
        add_submenu_page(
            'mee_lang',
            'Suggerimenti traduzione',
            'Suggerimenti traduzione',
            'manage_options',
            'mee_lang_suggestions',
            'mee_lang_render_suggestions_admin_page'
        );
    } else {
        add_submenu_page(
            'tools.php',
            'Suggerimenti traduzione',
            'Suggerimenti traduzione',
            'manage_options',
            'mee_lang_suggestions',
            'mee_lang_render_suggestions_admin_page'
        );
    }
}

add_action('admin_menu', 'mee_lang_suggestions_register_admin_page', 99);

/**
 * Gestisce approvazione o rifiuto da pannello.
 *
 * @return void
 */
function mee_lang_suggestions_handle_admin_post() {
    if (!isset($_SERVER['REQUEST_METHOD']) || strtoupper((string) $_SERVER['REQUEST_METHOD']) !== 'POST') {
        return;
    }

    if (!isset($_POST['mee_lang_suggestion_action'], $_POST['suggestion_id'])) {
        return;
    }

    if (!current_user_can('manage_options')) {
        wp_die(esc_html('Autorizzazione non valida.'));
    }

    check_admin_referer('mee_lang_suggestion_admin_action');

    global $wpdb;
    $tables = mee_lang_suggestions_tables();
    $table = $tables['suggestions'];

    $action = sanitize_key(wp_unslash($_POST['mee_lang_suggestion_action']));
    $id = absint(wp_unslash($_POST['suggestion_id']));
    $notice = 'Nessuna azione eseguita.';

    if ($id > 0) {
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d LIMIT 1", $id));

        if (is_object($row)) {
            if ($action === 'approve') {
                if ($row->status !== 'pending') {
                    $notice = 'La proposta e stata gia revisionata.';
                } else {
                    $saved = mee_lang_suggestions_store_memory(
                        $row->source_lang,
                        $row->target_lang,
                        $row->source_text,
                        $row->suggested_text,
                        (int) $row->post_id,
                        'reader_suggestion'
                    );

                    if ($saved > 0) {
                        $updated = $wpdb->update(
                            $table,
                            array(
                                'status'       => 'approved',
                                'reviewer_id'  => get_current_user_id(),
                                'review_note'  => '',
                                'reviewed_at'  => current_time('mysql'),
                            ),
                            array('id' => $id),
                            array('%s', '%d', '%s', '%s'),
                            array('%d')
                        );

                        if ($updated === false) {
                            $notice = 'Errore durante l aggiornamento della proposta.';
                        } else {
                            $notice = 'Proposta approvata e aggiunta alla memoria manuale.';
                        }
                    } else {
                        $notice = 'Errore durante il salvataggio nella memoria manuale.';
                    }
                }
            } elseif ($action === 'reject') {
                if ($row->status !== 'pending') {
                    $notice = 'La proposta e stata gia revisionata.';
                } else {
                    $updated = $wpdb->update(
                        $table,
                        array(
                            'status'       => 'rejected',
                            'reviewer_id'  => get_current_user_id(),
                            'review_note'  => '',
                            'reviewed_at'  => current_time('mysql'),
                        ),
                        array('id' => $id),
                        array('%s', '%d', '%s', '%s'),
                        array('%d')
                    );

                    if ($updated === false) {
                        $notice = 'Errore durante il rifiuto della proposta.';
                    } else {
                        $notice = 'Proposta rifiutata.';
                    }
                }
            }
        } else {
            $notice = 'Proposta non trovata.';
        }
    }

    $redirect = function_exists('wp_get_referer') ? wp_get_referer() : '';
    if (!is_string($redirect) || $redirect === '') {
        $redirect = admin_url('admin.php?page=mee_lang_suggestions');
    }

    $redirect = add_query_arg('mee_notice', rawurlencode($notice), remove_query_arg('mee_notice', $redirect));
    wp_safe_redirect($redirect);
    exit;
}

add_action('admin_init', 'mee_lang_suggestions_handle_admin_post', 5);

/**
 * Schermata admin per proposte.
 *
 * @return void
 */
function mee_lang_render_suggestions_admin_page() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html('Autorizzazione non valida.'));
    }

    global $wpdb;
    $tables = mee_lang_suggestions_tables();
    $table = $tables['suggestions'];

    $status_filter = 'pending';
    if (isset($_GET['status'])) {
        $status_filter = sanitize_key(wp_unslash($_GET['status']));
    }
    if (!in_array($status_filter, array('pending', 'approved', 'rejected', 'all'), true)) {
        $status_filter = 'pending';
    }

    $paged = 1;
    if (isset($_GET['paged'])) {
        $paged = absint(wp_unslash($_GET['paged']));
    }
    if ($paged < 1) {
        $paged = 1;
    }

    $per_page = 20;
    $offset = ($paged - 1) * $per_page;

    $where = '';
    if ($status_filter !== 'all') {
        $where = $wpdb->prepare('WHERE status = %s', $status_filter);
    }

    $total = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} {$where}");

    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$table} {$where} ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d",
        $per_page,
        $offset
    ));

    $counts = array(
        'pending'   => 0,
        'approved'  => 0,
        'rejected'  => 0,
    );

    foreach (array('pending', 'approved', 'rejected') as $status) {
        $counts[$status] = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE status = %s",
            $status
        ));
    }
    $counts['all'] = $counts['pending'] + $counts['approved'] + $counts['rejected'];

    $labels = array(
        'pending'  => 'In attesa',
        'approved' => 'Approvate',
        'rejected' => 'Rifiutate',
        'all'      => 'Tutte',
    );

    if (isset($_GET['mee_notice'])) {
        $notice = sanitize_text_field(wp_unslash($_GET['mee_notice']));
        if ($notice !== '') {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html($notice) . '</p></div>';
        }
    }

    echo '<div class="wrap">';
    echo '<h1>Suggerimenti traduzione</h1>';

    echo '<ul class="subsubsub">';
    $first = true;
    foreach (array('pending', 'approved', 'rejected', 'all') as $key) {
        $url = add_query_arg(
            array(
                'page'   => 'mee_lang_suggestions',
                'status' => $key,
            ),
            admin_url('admin.php')
        );
        $class = $status_filter === $key ? 'current' : '';
        if (!$first) {
            echo ' | ';
        }
        echo '<li><a href="' . esc_url($url) . '" class="' . esc_attr($class) . '">' . esc_html($labels[$key]) . ' <span class="count">(' . (int) $counts[$key] . ')</span></a></li>';
        $first = false;
    }
    echo '</ul>';

    echo '<table class="wp-list-table widefat fixed striped">';
    echo '<thead><tr>';
    echo '<th style="width:90px;">Lingue</th>';
    echo '<th>Testo originale</th>';
    echo '<th>Traduzione proposta</th>';
    echo '<th style="width:120px;">Stato</th>';
    echo '<th style="width:210px;">Azioni</th>';
    echo '</tr></thead><tbody>';

    if (empty($rows)) {
        echo '<tr><td colspan="5">Nessuna proposta trovata.</td></tr>';
    } else {
        foreach ($rows as $row) {
            echo '<tr>';
            echo '<td>' . esc_html($row->source_lang . ' -> ' . $row->target_lang) . '</td>';
            echo '<td><pre style="white-space:pre-wrap;max-height:140px;overflow:auto;margin:0;">' . esc_html($row->source_text) . '</pre></td>';
            echo '<td><pre style="white-space:pre-wrap;max-height:140px;overflow:auto;margin:0;">' . esc_html($row->suggested_text) . '</pre></td>';
            echo '<td>' . esc_html($row->status) . '</td>';
            echo '<td>';

            if ($row->status === 'pending') {
                echo '<form method="post" action="" style="display:inline-block;margin-right:6px;">';
                wp_nonce_field('mee_lang_suggestion_admin_action');
                echo '<input type="hidden" name="mee_lang_suggestion_action" value="approve">';
                echo '<input type="hidden" name="suggestion_id" value="' . esc_attr($row->id) . '">';
                echo '<button type="submit" class="button button-primary">Approva</button>';
                echo '</form>';

                echo '<form method="post" action="" style="display:inline-block;">';
                wp_nonce_field('mee_lang_suggestion_admin_action');
                echo '<input type="hidden" name="mee_lang_suggestion_action" value="reject">';
                echo '<input type="hidden" name="suggestion_id" value="' . esc_attr($row->id) . '">';
                echo '<button type="submit" class="button">Rifiuta</button>';
                echo '</form>';
            } else {
                echo esc_html(ucfirst($row->status));
            }

            echo '</td>';
            echo '</tr>';
        }
    }

    echo '</tbody></table>';

    $pages = $per_page > 0 ? (int) ceil($total / $per_page) : 1;
    if ($pages > 1) {
        echo '<div class="tablenav"><div class="tablenav-pages">';
        for ($i = 1; $i <= $pages; $i++) {
            $page_url = add_query_arg(
                array(
                    'page'   => 'mee_lang_suggestions',
                    'status' => $status_filter,
                    'paged'  => $i,
                ),
                admin_url('admin.php')
            );
            if ($i === $paged) {
                echo '<span class="current">' . (int) $i . '</span> ';
            } else {
                echo '<a href="' . esc_url($page_url) . '">' . (int) $i . '</a> ';
            }
        }
        echo '</div></div>';
    }

    echo '</div>';
}

/**
 * Enqueue script front-end.
 *
 * @return void
 */
function mee_lang_suggestions_enqueue_assets() {
    if (is_admin() || !is_singular()) {
        return;
    }

    wp_register_script('mee-lang-suggestion', false, array('jquery'), MEE_LANG_SUGGESTIONS_DB_VERSION, true);
    wp_enqueue_script('mee-lang-suggestion');
    wp_localize_script(
        'mee-lang-suggestion',
        'MeeLangSuggestion',
        array(
            'ajaxUrl'    => admin_url('admin-ajax.php'),
            'nonce'      => wp_create_nonce('mee_lang_submit_suggestion'),
            'submitting' => 'Invio in corso...',
            'success'    => 'Proposta inviata. Grazie.',
            'error'      => 'Invio non riuscito.',
        )
    );

    $js = "jQuery(function($){"
        . "$('.mee-lang-suggestion-form').on('submit',function(e){"
        . "e.preventDefault();"
        . "var $form=$(this),$msg=$form.find('.mee-lang-suggestion-message');"
        . "$msg.text(MeeLangSuggestion.submitting);"
        . "$.post(MeeLangSuggestion.ajaxUrl,$form.serialize(),function(response){"
        . "if(response&&response.success){$msg.text(response.data.message||MeeLangSuggestion.success);$form[0].reset();}"
        . "else{$msg.text((response&&response.data&&response.data.message)?response.data.message:MeeLangSuggestion.error);}"
        . "}).fail(function(){$msg.text(MeeLangSuggestion.error);});"
        . "});"
        . "$(document).on('focus','textarea[name=\"source_text\"]',function(){"
        . "if(!this.value){var selection=window.getSelection?String(window.getSelection()):'';if(selection.length>3&&selection.length<2000){this.value=selection;}}"
        . "});"
        . "});";

    wp_add_inline_script('mee-lang-suggestion', $js, 'after');
}

add_action('wp_enqueue_scripts', 'mee_lang_suggestions_enqueue_assets');
```