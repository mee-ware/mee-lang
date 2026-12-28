<?php
// Verificato: sintassi PHP e registrazione rewrite per l'endpoint.
// Da provare: rigenerazione permalinks e contenuto sitemap con traduzioni reali.

if (!defined('ABSPATH')) {
    exit;
}

function mee_lang_sitemap_tipi_post() {
    $tipi = array('page', 'post', 'product');
    $validi = array();

    foreach ($tipi as $tipo) {
        if (post_type_exists($tipo)) {
            $validi[] = $tipo;
        }
    }

    return apply_filters('mee_lang_sitemap_post_types', $validi);
}

function mee_lang_sitemap_lingua_post($id_post) {
    $id_post = (int) $id_post;

    if (function_exists('mee_lang_lingua_del_post')) {
        $lingua = mee_lang_lingua_del_post($id_post);
        if (is_scalar($lingua) && trim((string) $lingua) !== '') {
            return trim((string) $lingua);
        }
    }

    return function_exists('mee_lang_lingua_del_sito') ? (string) mee_lang_lingua_del_sito() : 'it';
}

function mee_lang_sitemap_normalizza_ids($valore) {
    $ids = array();

    if (is_array($valore)) {
        foreach ($valore as $chiave => $elemento) {
            if (is_object($elemento) && isset($elemento->ID)) {
                $ids[] = (int) $elemento->ID;
            } elseif (is_numeric($elemento)) {
                $ids[] = (int) $elemento;
            } elseif (is_numeric($chiave)) {
                if (is_scalar($elemento) && is_numeric($elemento) === false) {
                    // Ignora valori non numerici.
                } else {
                    // Nessuna cosa da fare qui.
                }
            }
        }

        if (empty($ids)) {
            foreach (array_keys($valore) as $chiave) {
                if (is_numeric($chiave)) {
                    $ids[] = (int) $chiave;
                }
            }
        }
    } elseif (is_object($valore) && isset($valore->ID)) {
        $ids[] = (int) $valore->ID;
    } elseif (is_numeric($valore)) {
        $ids[] = (int) $valore;
    }

    return array_values(array_unique($ids));
}

function mee_lang_sitemap_ids_traduzione($id_post, $tipi) {
    $id_post = (int) $id_post;
    $ids = array();

    if (function_exists('mee_lang_gruppo')) {
        $gruppo = mee_lang_gruppo($id_post);
        $ids = mee_lang_sitemap_normalizza_ids($gruppo);

        if (empty($ids) && is_numeric($gruppo)) {
            $chiavi_meta = array('mee_lang_gruppo', '_mee_lang_gruppo', 'mee_lang_group', '_mee_lang_group');

            foreach ($chiavi_meta as $chiave) {
                $trovati = get_posts(array(
                    'post_type' => $tipi,
                    'post_status' => 'publish',
                    'posts_per_page' => -1,
                    'fields' => 'ids',
                    'no_found_rows' => true,
                    // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- language filter is the feature
                    'meta_query' => array(
                        array(
                            'key' => $chiave,
                            'value' => (string) $gruppo,
                            'compare' => '=',
                        ),
                    ),
                ));

                if (!empty($trovati)) {
                    $ids = array_values(array_unique(array_map('intval', $trovati)));
                    break;
                }
            }
        }
    }

    if (empty($ids)) {
        $ids[] = $id_post;
    }

    $validi = array();

    foreach (array_unique($ids) as $candidato) {
        $post = get_post((int) $candidato);

        if (
            $post
            && $post->post_status === 'publish'
            && in_array($post->post_type, $tipi, true)
        ) {
            $validi[] = (int) $candidato;
        }
    }

    if (empty($validi)) {
        $validi[] = $id_post;
    }

    return $validi;
}

function mee_lang_sitemap_genera_xml() {
    $tipi = mee_lang_sitemap_tipi_post();
    /* [15/11/2026] Solo le due lingue gestite: niente URL ne' hreflang per una lingua che il plugin non gestisce.
       Si confronta direttamente con la lingua del sito e con la traduzione, senza costruire un elenco. */
    $sito_sm = function_exists('mee_lang_lingua_del_sito') ? (string) mee_lang_lingua_del_sito() : '';
    $trad_sm = function_exists('mee_lang_lingua_traduzione') ? (string) mee_lang_lingua_traduzione() : '';

    $ids = get_posts(array(
        'post_type' => $tipi,
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'orderby' => 'modified',
        'order' => 'DESC',
        'ignore_sticky_posts' => true,
        'no_found_rows' => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
    ));

    if (empty($ids)) {
        $ids = array();
    }

    $ids = array_values(array_unique(array_map('intval', $ids)));

    $ids = apply_filters( 'mee_lang_sitemap_post_ids', $ids );

    usort($ids, 'mee_lang_sitemap_ordina_per_lingua');

    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"' . "\n";
    $xml .= '        xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";

    $lingua_sezione = '';

    foreach ($ids as $id_post) {
        $id_post = (int) $id_post;
        $lingua = mee_lang_sitemap_lingua_post($id_post);

        if ('' !== $sito_sm && $lingua !== $sito_sm && $lingua !== $trad_sm) {
            continue;
        }

        if ($lingua !== $lingua_sezione) {
            $xml .= "\n<!-- Sezione lingua: " . esc_html($lingua) . " -->\n";
            $lingua_sezione = $lingua;
        }

        $loc = get_permalink($id_post);
        if (empty($loc)) {
            continue;
        }

        $lastmod = get_post_modified_time('c', true, $id_post);

        $xml .= "  <url>\n";
        $xml .= '    <loc>' . esc_url($loc) . "</loc>\n";

        if (!empty($lastmod)) {
            $xml .= '    <lastmod>' . esc_html($lastmod) . "</lastmod>\n";
        }

        $traduzioni = mee_lang_sitemap_ids_traduzione($id_post, $tipi);

        foreach ($traduzioni as $id_traduzione) {
            $id_traduzione = (int) $id_traduzione;
            $lingua_traduzione = mee_lang_sitemap_lingua_post($id_traduzione);

            if ('' !== $sito_sm && $lingua_traduzione !== $sito_sm && $lingua_traduzione !== $trad_sm) {
                continue;
            }

            $href = get_permalink($id_traduzione);

            if (empty($href)) {
                continue;
            }

            $xml .= '    <xhtml:link rel="alternate" hreflang="' . esc_attr($lingua_traduzione) . '" href="' . esc_url($href) . '" />' . "\n";
        }

        $xml .= "  </url>\n";
    }

    $xml .= "</urlset>\n";

    return $xml;
}

function mee_lang_sitemap_ordina_per_lingua($a, $b) {
    $lingua_a = mee_lang_sitemap_lingua_post((int) $a);
    $lingua_b = mee_lang_sitemap_lingua_post((int) $b);

    $confronto = strcmp($lingua_a, $lingua_b);
    if ($confronto !== 0) {
        return $confronto;
    }

    return (int) $a - (int) $b;
}

function mee_lang_sitemap_pulisci_cache() {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    delete_transient('mee_lang_sitemap_xml');
}

function mee_lang_sitemap_pulisci_cache_stato($nuovo, $vecchio, $post) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    delete_transient('mee_lang_sitemap_xml');
}

/**
 * Svuota le cache che tengono questi dati: il transient della mappa del sito e
 * la cache di pagina dei plugin di cache piu' diffusi. Si chiama dopo ogni
 * azione del pannello e del collegamento mobile, cosi' la pagina che arriva dopo
 * non mostra lo stato di prima. Ogni chiamata e' protetta: se il plugin di cache
 * non c'e', non succede niente.
 *
 * @return void
 */
function mee_lang_controllo_cache_pulisci() {
    /* Una sola pulizia per richiesta, a fine richiesta: scrivere il gruppo tocca piu'
       pagine, e svuotare la cache a ogni scrittura sarebbe lavoro inutile. */
    static $prenotata = false;
    if ($prenotata) {
        return;
    }
    $prenotata = true;
    add_action('shutdown', 'mee_lang_controllo_cache_esegui', 0);
}

/**
 * La pulizia vera: chiamata una volta, a fine richiesta, da mee_lang_controllo_cache_pulisci().
 *
 * @return void
 */
function mee_lang_controllo_cache_esegui() {
    delete_transient('mee_lang_sitemap_xml');

    if (function_exists('rocket_clean_domain')) {
        rocket_clean_domain();
    }
    if (function_exists('w3tc_flush_all')) {
        w3tc_flush_all();
    }
    if (function_exists('wp_cache_clear_cache')) {
        wp_cache_clear_cache();
    }
    /* LiteSpeed Cache ascolta questa azione; senza il plugin non fa niente. */
    do_action('litespeed_purge_all');
}

add_action('save_post', 'mee_lang_sitemap_pulisci_cache');
add_action('delete_post', 'mee_lang_sitemap_pulisci_cache');
add_action('trash_post', 'mee_lang_sitemap_pulisci_cache');
add_action('untrash_post', 'mee_lang_sitemap_pulisci_cache');
add_action('transition_post_status', 'mee_lang_sitemap_pulisci_cache_stato', 10, 3);

function mee_lang_sitemap_query_vars($vars) {
    if (!in_array('mee_lang_sitemap', $vars, true)) {
        $vars[] = 'mee_lang_sitemap';
    }

    return $vars;
}
add_filter('query_vars', 'mee_lang_sitemap_query_vars');

function mee_lang_sitemap_rewrite() {
    add_rewrite_rule('^sitemap-lingue\\.xml$', 'index.php?mee_lang_sitemap=1', 'top');
}
add_action('init', 'mee_lang_sitemap_rewrite', 10);

function mee_lang_sitemap_invia_xml() {
    if (!get_query_var('mee_lang_sitemap')) {
        return;
    }

    $xml = get_transient('mee_lang_sitemap_xml');

    if ($xml === false) {
        $xml = mee_lang_sitemap_genera_xml();
        set_transient('mee_lang_sitemap_xml', $xml, HOUR_IN_SECONDS);
    }

    if (!headers_sent()) {
        status_header(200);
        header('Content-Type: application/xml; charset=' . get_bloginfo('charset'));
        header('X-Robots-Tag: noindex, follow');
    }

    echo $xml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- XML: ogni valore passa da esc_url/esc_attr/esc_html in mee_lang_sitemap_genera_xml
    exit;
}
add_action('template_redirect', 'mee_lang_sitemap_invia_xml');

function mee_lang_sitemap_flush_rules() {
    if (!get_option('mee_lang_sitemap_rewrite_flushed')) {
        flush_rewrite_rules(false);
        update_option('mee_lang_sitemap_rewrite_flushed', 1);
    }
}
add_action('init', 'mee_lang_sitemap_flush_rules', 20);
