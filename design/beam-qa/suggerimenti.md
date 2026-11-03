```php
<?php
if (!defined('ABSPATH')) {
    exit;
}

function mee_lang_suggerimento_e_copia($post_id) {
    $post_id = absint($post_id);

    if ($post_id <= 0) {
        return false;
    }

    if (function_exists('mee_lang_gruppo')) {
        $gruppo = mee_lang_gruppo($post_id);

        if (is_array($gruppo)) {
            $primo = reset($gruppo);

            if (is_numeric($primo) && (int) $primo !== $post_id) {
                return true;
            }

            if (isset($gruppo['originale']) && (int) $gruppo['originale'] !== $post_id) {
                return true;
            }
        } elseif (is_numeric($gruppo) && (int) $gruppo > 0 && (int) $gruppo !== $post_id) {
            return true;
        }
    }

    if (function_exists('mee_lang_lingua_del_post')) {
        $lingua = (string) mee_lang_lingua_del_post($post_id);
        $predefinita = substr(str_replace('_', '-', get_locale()), 0, 2);

        if ($lingua !== '' && $predefinita !== '' && strtolower($lingua) !== strtolower($predefinita)) {
            return true;
        }
    }

    return false;
}

function mee_lang_suggerimenti_opzione() {
    $elenco = get_option('mee_lang_suggerimenti', array());

    return is_array($elenco) ? $elenco : array();
}

function mee_lang_suggerimenti_salva_elenco($elenco) {
    update_option('mee_lang_suggerimenti', array_values($elenco), false);
}

function mee_lang_suggerimenti_form_html($post_id) {
    $post_id = absint($post_id);

    if (!mee_lang_suggerimento_e_copia($post_id)) {
        return '';
    }

    ob_start();
    ?>
    <section class="mee-lang-suggerimenti">
        <h2>Suggerisci una traduzione migliore</h2>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="mee_lang_suggerimento">
            <input type="hidden" name="post_id" value="<?php echo esc_attr($post_id); ?>">
            <?php wp_nonce_field('mee_lang_suggerimento_invio', 'mee_lang_suggerimento_nonce'); ?>

            <p>
                <label for="mee_lang_suggerimento_testo">Testo suggerito</label><br>
                <textarea id="mee_lang_suggerimento_testo" name="testo" rows="6" cols="60" required></textarea>
            </p>

            <p>
                <label for="mee_lang_suggerimento_nome">Nome</label><br>
                <input id="mee_lang_suggerimento_nome" type="text" name="nome" maxlength="100">
            </p>

            <p>
                <label for="mee_lang_suggerimento_email">Email</label><br>
                <input id="mee_lang_suggerimento_email" type="email" name="email" maxlength="150">
            </p>

            <p>
                <button type="submit">Invia suggerimento</button>
            </p>
        </form>
    </section>
    <?php

    return (string) ob_get_clean();
}

function mee_lang_suggerimenti_notifica_html() {
    if (!isset($_GET['mee_lang_suggerimento'])) {
        return '';
    }

    $esito = sanitize_key(wp_unslash($_GET['mee_lang_suggerimento']));

    if ($esito === 'inviato') {
        return '<div class="mee-lang-suggerimento-avviso">Suggerimento inviato. Resta in attesa di approvazione.</div>';
    }

    if ($esito === 'errore') {
        return '<div class="mee-lang-suggerimento-avviso">Impossibile inviare il suggerimento.</div>';
    }

    return '';
}

function mee_lang_suggerimenti_aggiungi_a_contenuto($content) {
    if (is_admin() || !is_main_query() || !in_the_loop() || !is_singular()) {
        return $content;
    }

    global $post;

    if (!$post instanceof WP_Post) {
        return $content;
    }

    $notifica = mee_lang_suggerimenti_notifica_html();

    if ($notifica !== '') {
        $content = $notifica . $content;
    }

    if (mee_lang_suggerimento_e_copia($post->ID)) {
        $content .= mee_lang_suggerimenti_form_html($post->ID);
    }

    return $content;
}
add_filter('the_content', 'mee_lang_suggerimenti_aggiungi_a_contenuto');

function mee_lang_suggerimento_gestisci_invio() {
    $referer = wp_get_referer();

    if (!$referer) {
        $referer = home_url('/');
    }

    $nonce = isset($_POST['mee_lang_suggerimento_nonce']) ? sanitize_text_field(wp_unslash($_POST['mee_lang_suggerimento_nonce'])) : '';

    if (!wp_verify_nonce($nonce, 'mee_lang_suggerimento_invio')) {
        wp_safe_redirect(add_query_arg('mee_lang_suggerimento', 'errore', $referer));
        exit;
    }

    $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;

    if ($post_id <= 0 || !get_post($post_id) || !mee_lang_suggerimento_e_copia($post_id)) {
        wp_safe_redirect(add_query_arg('mee_lang_suggerimento', 'errore', $referer));
        exit;
    }

    $testo = isset($_POST['testo']) ? sanitize_textarea_field(wp_unslash($_POST['testo'])) : '';

    if ($testo === '') {
        wp_safe_redirect(add_query_arg('mee_lang_suggerimento', 'errore', $referer));
        exit;
    }

    $nome = isset($_POST['nome']) ? sanitize_text_field(wp_unslash($_POST['nome'])) : '';
    $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';

    if ($email !== '' && !is_email($email)) {
        $email = '';
    }

    $lingua = '';

    if (function_exists('mee_lang_lingua_del_post')) {
        $lingua = (string) mee_lang_lingua_del_post($post_id);
    }

    $suggerimento = array(
        'id' => function_exists('wp_generate_uuid4') ? wp_generate_uuid4() : uniqid('sug_', true),
        'post_id' => $post_id,
        'post_title' => get_the_title($post_id),
        'lingua' => $lingua,
        'testo' => $testo,
        'nome' => $nome,
        'email' => $email,
        'stato' => 'in_attesa',
        'data' => current_time('mysql'),
    );

    $elenco = mee_lang_suggerimenti_opzione();
    $elenco[] = $suggerimento;
    mee_lang_suggerimenti_salva_elenco($elenco);

    wp_safe_redirect(add_query_arg('mee_lang_suggerimento', 'inviato', get_permalink($post_id)));
    exit;
}
add_action('admin_post_mee_lang_suggerimento', 'mee_lang_suggerimento_gestisci_invio');
add_action('admin_post_nopriv_mee_lang_suggerimento', 'mee_lang_suggerimento_gestisci_invio');

function mee_lang_suggerimenti_menu() {
    add_menu_page(
        'Suggerimenti traduzione',
        'Suggerimenti',
        'manage_options',
        'mee-lang-suggerimenti',
        'mee_lang_suggerimenti_pagina',
        'dashicons-editor-spellcheck',
        76
    );
}
add_action('admin_menu', 'mee_lang_suggerimenti_menu');

function mee_lang_suggerimento_gestisci_decisione() {
    if (!current_user_can('manage_options')) {
        wp_die('Accesso non consentito.');
    }

    check_admin_referer('mee_lang_suggerimento_decisione', 'mee_lang_suggerimento_decisione_nonce');

    $id_suggerimento = isset($_POST['suggerimento_id']) ? sanitize_text_field(wp_unslash($_POST['suggerimento_id'])) : '';
    $decisione = isset($_POST['decisione']) ? sanitize_key($_POST['decisione']) : '';

    if ($id_suggerimento === '' || !in_array($decisione, array('approva', 'rifiuta'), true)) {
        wp_safe_redirect(admin_url('admin.php?page=mee-lang-suggerimenti&esito=errore'));
        exit;
    }

    $elenco = mee_lang_suggerimenti_opzione();
    $aggiornato = false;

    foreach ($elenco as $chiave => $suggerimento) {
        if (!is_array($suggerimento) || !isset($suggerimento['id']) || (string) $suggerimento['id'] !== $id_suggerimento) {
            continue;
        }

        $elenco[$chiave]['stato'] = $decisione === 'approva' ? 'approvato' : 'rifiutato';
        $elenco[$chiave]['gestito_il'] = current_time('mysql');
        $elenco[$chiave]['gestito_da'] = get_current_user_id();
        $aggiornato = true;
        break;
    }

    if ($aggiornato) {
        mee_lang_suggerimenti_salva_elenco($elenco);
    }

    wp_safe_redirect(admin_url('admin.php?page=mee-lang-suggerimenti&esito=ok'));
    exit;
}
add_action('admin_post_mee_lang_suggerimento_decisione', 'mee_lang_suggerimento_gestisci_decisione');

function mee_lang_suggerimenti_pagina() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $elenco = mee_lang_suggerimenti_opzione();
    $in_attesa = array();
    $gestiti = array();

    foreach ($elenco as $suggerimento) {
        if (!is_array($suggerimento)) {
            continue;
        }

        if (isset($suggerimento['stato']) && $suggerimento['stato'] === 'in_attesa') {
            $in_attesa[] = $suggerimento;
        } else {
            $gestiti[] = $suggerimento;
        }
    }

    usort($in_attesa, function($a, $b) {
        return strcmp((string) ($b['data'] ?? ''), (string) ($a['data'] ?? ''));
    });

    usort($gestiti, function($a, $b) {
        return strcmp((string) ($b['gestito_il'] ?? ''), (string) ($a['gestito_il'] ?? ''));
    });
    ?>
    <div class="wrap">
        <h1>Suggerimenti di traduzione</h1>
        <p>L'approvazione registra il suggerimento come approvato. L'applicazione del testo al post resta manuale.</p>

        <h2>In attesa</h2>

        <?php if (empty($in_attesa)) : ?>
            <p>Nessun suggerimento in attesa.</p>
        <?php else : ?>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th>Post</th>
                        <th>Lingua</th>
                        <th>Suggerimento</th>
                        <th>Autore</th>
                        <th>Data</th>
                        <th>Azioni</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($in_attesa as $suggerimento) : ?>
                        <tr>
                            <td>
                                <?php if (!empty($suggerimento['post_id'])) : ?>
                                    <a href="<?php echo esc_url(get_edit_post_link((int) $suggerimento['post_id'])); ?>">
                                        <?php echo esc_html((string) ($suggerimento['post_title'] ?? '')); ?>
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td><?php echo esc_html((string) ($suggerimento['lingua'] ?? '')); ?></td>
                            <td><pre style="white-space: pre-wrap; margin: 0;"><?php echo esc_html((string) ($suggerimento['testo'] ?? '')); ?></pre></td>
                            <td>
                                <?php
                                $autore = trim((string) ($suggerimento['nome'] ?? ''));
                                $email = (string) ($suggerimento['email'] ?? '');

                                if ($autore === '') {
                                    $autore = 'Anonimo';
                                }

                                echo esc_html($autore);

                                if ($email !== '') {
                                    echo '<br>' . esc_html($email);
                                }
                                ?>
                            </td>
                            <td><?php echo esc_html((string) ($suggerimento['data'] ?? '')); ?></td>
                            <td>
                                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display: inline-block;">
                                    <?php wp_nonce_field('mee_lang_suggerimento_decisione', 'mee_lang_suggerimento_decisione_nonce'); ?>
                                    <input type="hidden" name="action" value="mee_lang_suggerimento_decisione">
                                    <input type="hidden" name="suggerimento_id" value="<?php echo esc_attr((string) ($suggerimento['id'] ?? '')); ?>">
                                    <button type="submit" name="decisione" value="approva" class="button button-primary">Approva</button>
                                    <button type="submit" name="decisione" value="rifiuta" class="button">Rifiuta</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <h2>Gestiti</h2>

        <?php if (empty($gestiti)) : ?>
            <p>Nessun suggerimento gestito.</p>
        <?php else : ?>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th>Post</th>
                        <th>Stato</th>
                        <th>Suggerimento</th>
                        <th>Data gestione</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($gestiti as $suggerimento) : ?>
                        <tr>
                            <td><?php echo esc_html((string) ($suggerimento['post_title'] ?? '')); ?></td>
                            <td><?php echo esc_html((string) ($suggerimento['stato'] ?? '')); ?></td>
                            <td><pre style="white-space: pre-wrap; margin: 0;"><?php echo esc_html((string) ($suggerimento['testo'] ?? '')); ?></pre></td>
                            <td><?php echo esc_html((string) ($suggerimento['gestito_il'] ?? '')); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    <?php
}
```