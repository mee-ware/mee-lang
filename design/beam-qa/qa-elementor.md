<?php
if (!defined('ABSPATH')) {
    return;
}

/**
 * Analizza il valore grezzo di _elementor_data e restituisce validita e conteggio.
 *
 * @param mixed $valore_raw Valore grezzo del meta.
 * @return array{valido:bool,conteggio:int}
 */
function mee_lang_verifica_elementor_analizza($valore_raw) {
    $risultato = array(
        'valido' => false,
        'conteggio' => 0,
    );

    if (is_array($valore_raw)) {
        $valore_raw = wp_json_encode($valore_raw);
    }

    if (!is_string($valore_raw)) {
        return $risultato;
    }

    $valore_raw = trim($valore_raw);

    if ($valore_raw === '') {
        return $risultato;
    }

    $decodificato = json_decode($valore_raw, true);

    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decodificato)) {
        return $risultato;
    }

    $risultato['valido'] = true;
    $risultato['conteggio'] = count($decodificato);

    return $risultato;
}

/**
 * Individua l'ID del post originale a partire dal gruppo della traduzione.
 *
 * @param int $post_id ID del post da verificare.
 * @return int ID dell'originale oppure 0.
 */
function mee_lang_verifica_elementor_trova_originale($post_id) {
    $post_id = (int) $post_id;
    $originale = 0;

    if (function_exists('mee_lang_gruppo')) {
        $gruppo = mee_lang_gruppo($post_id);
        $ids = array();

        if (is_numeric($gruppo)) {
            $ids[] = (int) $gruppo;
        } elseif (is_array($gruppo)) {
            foreach ($gruppo as $elemento) {
                if (is_numeric($elemento)) {
                    $ids[] = (int) $elemento;
                } elseif (is_array($elemento)) {
                    if (isset($elemento['id']) && is_numeric($elemento['id'])) {
                        $ids[] = (int) $elemento['id'];
                    } elseif (isset($elemento['ID']) && is_numeric($elemento['ID'])) {
                        $ids[] = (int) $elemento['ID'];
                    }
                }
            }
        }

        $ids = array_values(array_unique(array_filter($ids)));
        sort($ids);

        foreach ($ids as $id_candidato) {
            if ($id_candidato > 0 && $id_candidato !== $post_id) {
                $originale = $id_candidato;
                break;
            }
        }
    }

    return $originale;
}

/**
 * Verifica l'integrita del contenuto Elementor dei post tradotti.
 *
 * @return void
 */
function mee_lang_verifica_elementor() {
    if (!function_exists('mee_lang_lingua_del_post')) {
        error_log('mee-lang: funzioni del plugin non disponibili per la verifica Elementor.');
        return;
    }

    $tipi_esclusi = array(
        'revision',
        'attachment',
        'nav_menu_item',
        'customize_changeset',
        'custom_css',
        'oembed_cache',
        'user_request',
        'wp_block',
        'wp_template',
        'wp_template_part',
    );

    $post_ids = get_posts(array(
        'post_type' => 'any',
        'post_status' => array('publish', 'draft', 'pending', 'private', 'future'),
        'posts_per_page' => -1,
        'fields' => 'ids',
        'suppress_filters' => true,
    ));

    $report = array();
    $report[] = 'Report integrita Elementor';
    $report[] = 'Generato il: ' . current_time('mysql');
    $report[] = str_repeat('-', 40);

    $ids_con_differenza = array();
    $post_verificati = 0;
    $cache_originali = array();

    foreach ($post_ids as $post_id) {
        $post_id = (int) $post_id;

        if (in_array(get_post_type($post_id), $tipi_esclusi, true)) {
            continue;
        }

        if (!mee_lang_lingua_del_post($post_id)) {
            continue;
        }

        $originale_id = mee_lang_verifica_elementor_trova_originale($post_id);

        if (!$originale_id) {
            continue;
        }

        $post_verificati++;

        $analisi_post = mee_lang_verifica_elementor_analizza(
            get_post_meta($post_id, '_elementor_data', true)
        );

        if (!$analisi_post['valido']) {
            $ids_con_differenza[] = sprintf('Post %d: _elementor_data non e JSON valido.', $post_id);
            continue;
        }

        if (!isset($cache_originali[$originale_id])) {
            $cache_originali[$originale_id] = mee_lang_verifica_elementor_analizza(
                get_post_meta($originale_id, '_elementor_data', true)
            );
        }

        $analisi_originale = $cache_originali[$originale_id];

        if (!$analisi_originale['valido']) {
            $ids_con_differenza[] = sprintf(
                'Post %d: dati dell\'originale (ID %d) non validi come JSON.',
                $post_id,
                $originale_id
            );
            continue;
        }

        if ($analisi_post['conteggio'] !== $analisi_originale['conteggio']) {
            $ids_con_differenza[] = sprintf(
                'Post %d: %d elementi, originale ID %d: %d elementi.',
                $post_id,
                $analisi_post['conteggio'],
                $originale_id,
                $analisi_originale['conteggio']
            );
        }
    }

    if (empty($ids_con_differenza)) {
        $ids_con_differenza[] = 'Nessun ID con numero diverso.';
    }

    $report = array_merge($report, $ids_con_differenza);
    $report[] = str_repeat('-', 40);
    $report[] = sprintf('Post verificati: %d', $post_verificati);
    $report[] = sprintf('Righe report: %d', count($ids_con_differenza));

    $percorso_report = wp_normalize_path(__DIR__ . '/report-elementor.txt');
    $directory_report = dirname($percorso_report);

    if (!is_dir($directory_report)) {
        wp_mkdir_p($directory_report);
    }

    file_put_contents($percorso_report, implode("\n", $report) . "\n", LOCK_EX);

    if (defined('WP_CLI') && WP_CLI) {
        WP_CLI::log('Report Elementor scritto in: ' . $percorso_report);
    } elseif (php_sapi_name() === 'cli') {
        echo 'Report Elementor scritto in: ' . $percorso_report . "\n";
    }
}

if (defined('ABSPATH')) {
    if (did_action('plugins_loaded')) {
        mee_lang_verifica_elementor();
    } else {
        add_action('plugins_loaded', 'mee_lang_verifica_elementor', 20);
    }
}