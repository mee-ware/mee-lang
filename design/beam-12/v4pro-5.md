```php
<?php
/**
 * Prova completa degli indirizzi del sito per il plugin mee-lang.
 * Controlla hreflang, slug tradotti, stati HTTP, redirect e contenuti non raggiungibili.
 * Produce un report finale con esito positivo o negativo.
 *
 * Uso da riga di comando:
 * php tests/url-check.php
 *
 * Uso in bacheca: Strumenti -> URL Check mee-lang (richiede manage_options).
 */

if (!defined('ABSPATH')) {
    $mee_lang_url_check_dir = __DIR__;
    while (true) {
        if (file_exists($mee_lang_url_check_dir . '/wp-load.php')) {
            require_once $mee_lang_url_check_dir . '/wp-load.php';
            break;
        }
        $mee_lang_url_check_parent = dirname($mee_lang_url_check_dir);
        if ($mee_lang_url_check_parent === $mee_lang_url_check_dir) {
            break;
        }
        $mee_lang_url_check_dir = $mee_lang_url_check_parent;
    }
}

if (!defined('ABSPATH')) {
    fwrite(STDERR, "Impossibile individuare wp-load.php.\n");
    exit(1);
}

if (!function_exists('mee_lang_lingua_del_post') || !function_exists('mee_lang_gruppo') || !function_exists('mee_lang_lingua_corrente')) {
    fwrite(STDERR, "Plugin mee-lang non attivo o funzioni mancanti.\n");
    exit(1);
}

/**
 * Esegue una richiesta HTTP seguendo i redirect e rilevando loop.
 *
 * @param string $url URL da controllare.
 * @return array Stato finale, trail redirect, eventuale loop.
 */
function mee_lang_url_check_richiesta($url) {
    static $mee_lang_url_check_cache = array();

    if (isset($mee_lang_url_check_cache[$url])) {
        return $mee_lang_url_check_cache[$url];
    }

    $mee_lang_url_check_corrente = $url;
    $mee_lang_url_check_trail    = array();
    $mee_lang_url_check_loop     = false;
    $mee_lang_url_check_code     = 0;
    $mee_lang_url_check_location = '';

    for ($mee_lang_url_check_i = 0; $mee_lang_url_check_i < 5; $mee_lang_url_check_i++) {
        $mee_lang_url_check_res = wp_remote_get($mee_lang_url_check_corrente, array(
            'timeout'     => 20,
            'redirection' => 0,
            'sslverify'   => true,
        ));

        if (is_wp_error($mee_lang_url_check_res)) {
            $mee_lang_url_check_cache[$url] = array(
                'code'     => 0,
                'location' => '',
                'error'    => $mee_lang_url_check_res->get_error_message(),
                'trail'    => $mee_lang_url_check_trail,
                'final'    => $mee_lang_url_check_corrente,
                'loop'     => false,
            );
            return $mee_lang_url_check_cache[$url];
        }

        $mee_lang_url_check_code     = (int) wp_remote_retrieve_response_code($mee_lang_url_check_res);
        $mee_lang_url_check_location = (string) wp_remote_retrieve_header($mee_lang_url_check_res, 'location');

        $mee_lang_url_check_trail[] = array(
            'url'  => $mee_lang_url_check_corrente,
            'code' => $mee_lang_url_check_code,
        );

        if ($mee_lang_url_check_code >= 300 && $mee_lang_url_check_code < 400 && $mee_lang_url_check_location !== '') {
            if (strpos($mee_lang_url_check_location, 'http') !== 0) {
                $mee_lang_url_check_parts = parse_url($mee_lang_url_check_corrente);
                $mee_lang_url_check_scheme = isset($mee_lang_url_check_parts['scheme']) ? $mee_lang_url_check_parts['scheme'] : 'https';
                $mee_lang_url_check_host   = isset($mee_lang_url_check_parts['host']) ? $mee_lang_url_check_parts['host'] : '';
                $mee_lang_url_check_location = $mee_lang_url_check_scheme . '://' . $mee_lang_url_check_host . $mee_lang_url_check_location;
            }

            foreach ($mee_lang_url_check_trail as $mee_lang_url_check_voפייסבוק) {
                if (isset($mee_lang_url_check_voפייסבוק['url']) && $mee_lang_url_check_voפייסבוק['url'] === $mee_lang_url_check_location) {
                    $mee_lang_url_check_loop = true;
                    break 2;
                }
            }

            $mee_lang_url_check_corrente = $mee_lang_url_check_location;
            continue;
        }

        break;
    }

    $mee_lang_url_check_cache[$url] = array(
        'code'     => $mee_lang_url_check_code,
        'location' => $mee_lang_url_check_location,
        'error'    => '',
        'trail'    => $mee_lang_url_check_trail,
        'final'    => $mee_lang_url_check_corrente,
        'loop'     => $mee_lang_url_check_loop,
    );

    return $mee_lang_url_check_cache[$url];
}

/**
 * Recupera il corpo HTML di un URL seguendo i redirect.
 *
 * @param string $url URL da recuperare.
 * @return string Corpo della risposta o stringa vuota in caso di errore.
 */
function mee_lang_url_check_corpo($url) {
    $mee_lang_url_check_res = wp_remote_get($url, array(
        'timeout'     => 20,
        'redirection' => 5,
        'sslverify'   => true,
    ));

    if (is_wp_error($mee_lang_url_check_res)) {
        return '';
    }

    return (string) wp_remote_retrieve_body($mee_lang_url_check_res);
}

/**
 * Estrae tutte le dichiarazioni hreflang da un documento HTML.
 *
 * @param string $html Contenuto HTML.
 * @return array Lista di associazioni lingua/URL.
 */
function mee_lang_url_check_estrai_hreflang($html) {
    $mee_lang_url_check_risultato = array();

    if (!is_string($html) || $html === '') {
        return $mee_lang_url_check_risultato;
    }

    $mee_lang_url_check_doc = new DOMDocument();
    libxml_use_internal_errors(true);
    @$mee_lang_url_check_doc->loadHTML('<?xml encoding="UTF-8">' . $html);
    libxml_clear_errors();

    foreach ($mee_lang_url_check_doc->getElementsByTagName('link') as $mee_lang_url_check_link) {
        if (strtolower((string) $mee_lang_url_check_link->getAttribute('rel')) === 'alternate') {
            $mee_lang_url_check_lang = trim((string) $mee_lang_url_check_link->getAttribute('hreflang'));
            $mee_lang_url_check_href = trim((string) $mee_lang_url_check_link->getAttribute('href'));

            if ($mee_lang_url_check_lang !== '' && $mee_lang_url_check_href !== '') {
                $mee_lang_url_check_risultato[] = array(
                    'lang' => $mee_lang_url_check_lang,
                    'href' => $mee_lang_url_check_href,
                );
            }
        }
    }

    return $mee_lang_url_check_risultato;
}

/**
 * Normalizza il risultato di mee_lang_gruppo in una mappa lingua => post ID.
 *
 * @param mixed $gruppo     Risultato di mee_lang_gruppo.
 * @param int   $post_id     ID del post corrente.
 * @return array Mappa lingua => ID post.
 */
function mee_lang_url_check_normalizza_gruppo($gruppo, $post_id) {
    $mee_lang_url_check_mappa = array();

    if (is_array($gruppo)) {
        foreach ($gruppo as $mee_lang_url_check_chiave => $mee_lang_url_check_valore) {
            if (is_numeric($mee_lang_url_check_valore)) {
                $mee_lang_url_check_pid = (int) $mee_lang_url_check_valore;
                if (is_string($mee_lang_url_check_chiave) && preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $mee_lang_url_check_chiave)) {
                    $mee_lang_url_check_mappa[$mee_lang_url_check_chiave] = $mee_lang_url_check_pid;
                } else {
                    $mee_lang_url_check_lingua = mee_lang_lingua_del_post($mee_lang_url_check_pid);
                    if ($mee_lang_url_check_lingua) {
                        $mee_lang_url_check_mappa[$mee_lang_url_check_lingua] = $mee_lang_url_check_pid;
                    }
                }
            } elseif (is_array($mee_lang_url_check_valore) && isset($mee_lang_url_check_valore['id']) && is_numeric($mee_lang_url_check_valore['id'])) {
                $mee_lang_url_check_pid = (int) $mee_lang_url_check_valore['id'];
                $mee_lang_url_check_lingua = isset($mee_lang_url_check_valore['lang']) ? (string) $mee_lang_url_check_valore['lang'] : mee_lang_lingua_del_post($mee_lang_url_check_pid);
                if ($mee_lang_url_check_lingua) {
                    $mee_lang_url_check_mappa[$mee_lang_url_check_lingua] = $mee_lang_url_check_pid;
                }
            }
        }
    }

    if (empty($mee_lang_url_check_mappa)) {
        $mee_lang_url_check_lingua_corrente_post = mee_lang_lingua_del_post($post_id);
        if ($mee_lang_url_check_lingua_corrente_post) {
            $mee_lang_url_check_mappa[$mee_lang_url_check_lingua_corrente_post] = (int) $post_id;
        }
    }

    return $mee_lang_url_check_mappa;
}

/**
 * Estrae gli URL interni presenti nel contenuto.
 *
 * @param string $contenuto Contenuto del post.
 * @return array Lista di URL unici.
 */
function mee_lang_url_check_estrai_link_interni($contenuto) {
    $mee_lang_url_check_link = array();

    if (!is_string($contenuto) || $contenuto === '') {
        return $mee_lang_url_check_link;
    }

    preg_match_all('/href\s*=\s*["\']([^"\']+)["\']/i', $contenuto, $mee_lang_url_check_matches);

    if (!isset($mee_lang_url_check_matches[1]) || !is_array($mee_lang_url_check_matches[1])) {
        return $mee_lang_url_check_link;
    }

    $mee_lang_url_check_home = untrailingslashit(home_url());
    $mee_lang_url_check_visti = array();

    foreach ($mee_lang_url_check_matches[1] as $mee_lang_url_check_href) {
        $mee_lang_url_check_href = trim(html_entity_decode((string) $mee_lang_url_check_href));

        if ($mee_lang_url_check_href === '' || strpos($mee_lang_url_check_href, '#') === 0) {
            continue;
        }

        if (strpos($mee_lang_url_check_href, 'mailto:') === 0 || strpos($mee_lang_url_check_href, 'tel:') === 0 || strpos($mee_lang_url_check_href, 'javascript:') === 0) {
            continue;
        }

        if (preg_match('#^https?://#i', $mee_lang_url_check_href)) {
            if (strpos($mee_lang_url_check_href, $mee_lang_url_check_home) !== 0) {
                continue;
            }
            $mee_lang_url_check_url = $mee_lang_url_check_href;
        } elseif (strpos($mee_lang_url_check_href, '/') === 0) {
            $mee_lang_url_check_url = $mee_lang_url_check_home . $mee_lang_url_check_href;
        } else {
            continue;
        }

        $mee_lang_url_check_url = strtok($mee_lang_url_check_url, '#');
        if ($mee_lang_url_check_url === false || $mee_lang_url_check_url === '') {
            continue;
        }

        if (!isset($mee_lang_url_check_visti[$mee_lang_url_check_url])) {
            $mee_lang_url_check_visti[$mee_lang_url_check_url] = true;
            $mee_lang_url_check_link[] = $mee_lang_url_check_url;
        }
    }

    return $mee_lang_url_check_link;
}

/**
 * Esegue la prova completa e restituisce il report.
 *
 * @return array Report con contatori, errori, avvisi e redirect.
 */
function mee_lang_url_check_run() {
    $mee_lang_url_check_report = array(
        'checked'          => 0,
        'internal_checked' => 0,
        'errors'           => array(),
        'warnings'         => array(),
        'redirects'        => array(),
        'hreflang'         => array(),
        'posts'            => 0,
    );

    $mee_lang_url_check_post_types = get_post_types(array('public' => true), 'names');
    $mee_lang_url_check_post_ids   = array();

    foreach ($mee_lang_url_check_post_types as $mee_lang_url_check_type) {
        $mee_lang_url_check_query = get_posts(array(
            'post_type'      => $mee_lang_url_check_type,
            'post_status'    => 'publish',
            'numberposts'    => -1,
            'fields'         => 'ids',
            'no_found_rows'  => true,
        ));

        if (is_array($mee_lang_url_check_query)) {
            foreach ($mee_lang_url_check_query as $mee_lang_url_check_id) {
                $mee_lang_url_check_post_ids[] = (int) $mee_lang_url_check_id;
            }
        }
    }

    $mee_lang_url_check_post_ids = array_values(array_unique($mee_lang_url_check_post_ids));
    $mee_lang_url_check_report['posts'] = count($mee_lang_url_check_post_ids);

    $mee_lang_url_check_lingue_rilevate = array();
    foreach ($mee_lang_url_check_post_ids as $mee_lang_url_check_id) {
        $mee_lang_url_check_lingua = mee_lang_lingua_del_post($mee_lang_url_check_id);
        if ($mee_lang_url_check_lingua) {
            $mee_lang_url_check_lingue_rilevate[$mee_lang_url_check_lingua] = true;
        }
    }
    $mee_lang_url_check_lingue_rilevate = array_keys($mee_lang_url_check_lingue_rilevate);

    $mee_lang_url_check_internal_urls = array();

    foreach ($mee_lang_url_check_post_ids as $mee_lang_url_check_id) {
        $mee_lang_url_check_url = get_permalink($mee_lang_url_check_id);

        if (!$mee_lang_url_check_url) {
            $mee_lang_url_check_report['errors'][] = sprintf(
                'Post %d privo di permalink.',
                $mee_lang_url_check_id
            );
            continue;
        }

        $mee_lang_url_check_risposta = mee_lang_url_check_richiesta($mee_lang_url_check_url);
        $mee_lang_url_check_report['checked']++;

        if (!empty($mee_lang_url_check_risposta['loop'])) {
            $mee_lang_url_check_report['errors'][] = sprintf(
                'Loop di redirect per %s',
                $mee_lang_url_check_url
            );
        }

        if (!empty($mee_lang_url_check_risposta['error'])) {
            $mee_lang_url_check_report['errors'][] = sprintf(
                'Errore di rete per %s: %s',
                $mee_lang_url_check_url,
                $mee_lang_url_check_risposta['error']
            );
            continue;
        }

        if ($mee_lang_url_check_risposta['code'] === 0 || $mee_lang_url_check_risposta['code'] >= 400) {
            $mee_lang_url_check_report['errors'][] = sprintf(
                'URL non raggiungibile (%d): %s',
                $mee_lang_url_check_risposta['code'],
                $mee_lang_url_check_url
            );
        }

        if (count($mee_lang_url_check_risposta['trail']) > 1) {
            $mee_lang_url_check_report['redirects'][] = array(
                'from' => $mee_lang_url_check_url,
                'to'   => $mee_lang_url_check_risposta['final'],
                'code' => $mee_lang_url_check_risposta['trail'][count($mee_lang_url_check_risposta['trail']) - 2]['code'],
            );
        }

        $mee_lang_url_check_html = mee_lang_url_check_corpo($mee_lang_url_check_risposta['final'] !== '' ? $mee_lang_url_check_risposta['final'] : $mee_lang_url_check_url);
        $mee_lang_url_check_hreflangs = mee_lang_url_check_estrai_hreflang($mee_lang_url_check_html);

        $mee_lang_url_check_seen_langs = array();
        foreach ($mee_lang_url_check_hreflangs as $mee_lang_url_check_item) {
            $mee_lang_url_check_lang = $mee_lang_url_check_item['lang'];
            $mee_lang_url_check_href = $mee_lang_url_check_item['href'];

            if (isset($mee_lang_url_check_seen_langs[$mee_lang_url_check_lang])) {
                $mee_lang_url_check_report['errors'][] = sprintf(
                    'hreflang duplicato (%s) su %s',
                    $mee_lang_url_check_lang,
                    $mee_lang_url_check_url
                );
                continue;
            }
            $mee_lang_url_check_seen_langs[$mee_lang_url_check_lang] = true;

            $mee_lang_url_check_href_risp = mee_lang_url_check_richiesta($mee_lang_url_check_href);
            $mee_lang_url_check_report['checked']++;

            if (!empty($mee_lang_url_check_href_risp['loop'])) {
                $mee_lang_url_check_report['errors'][] = sprintf(
                    'Loop di redirect per hreflang %s su %s',
                    $mee_lang_url_check_href,
                    $mee_lang_url_check_url
                );
            }

            if (!empty($mee_lang_url_check_href_risp['error'])) {
                $mee_lang_url_check_report['errors'][] = sprintf(
                    'Errore di rete per hreflang %s: %s',
                    $mee_lang_url_check_href,
                    $mee_lang_url_check_href_risp['error']
                );
                continue;
            }

            if ($mee_lang_url_check_href_risp['code'] === 0 || $mee_lang_url_check_href_risp['code'] >= 400) {
                $mee_lang_url_check_report['errors'][] = sprintf(
                    'hreflang non raggiungibile (%d): %s (dichiarato su %s)',
                    $mee_lang_url_check_href_risp['code'],
                    $mee_lang_url_check_href,
                    $mee_lang_url_check_url
                );
                continue;
            }

            $mee_lang_url_check_href_id = url_to_postid($mee_lang_url_check_href);
            if ($mee_lang_url_check_href_id) {
                $mee_lang_url_check_href_lang = mee_lang_lingua_del_post($mee_lang_url_check_href_id);
                if ($mee_lang_url_check_href_lang && $mee_lang_url_check_lang !== 'x-default' && $mee_lang_url_check_href_lang !== $mee_lang_url_check_lang) {
                    $mee_lang_url_check_report['errors'][] = sprintf(
                        'hreflang lingua non corrispondente: %s dichiara %s ma il contenuto e in %s',
                        $mee_lang_url_check_href,
                        $mee_lang_url_check_lang,
                        $mee_lang_url_check_href_lang
                    );
                }
            } else {
                if ($mee_lang_url_check_lang !== 'x-default') {
                    $mee_lang_url_check_report['warnings'][] = sprintf(
                        'hreflang non associato a un post pubblicato: %s su %s',
                        $mee_lang_url_check_href,
                        $mee_lang_url_check_url
                    );
                }
            }

            $mee_lang_url_check_report['hreflang'][] = array(
                'url'  => $mee_lang_url_check_url,
                'lang' => $mee_lang_url_check_lang,
                'href' => $mee_lang_url_check_href,
            );
        }

        $mee_lang_url_check_lingua_post = mee_lang_lingua_del_post($mee_lang_url_check_id);
        if ($mee_lang_url_check_lingua_post && !empty($mee_lang_url_check_hreflangs) && !isset($mee_lang_url_check_seen_langs[$mee_lang_url_check_lingua_post])) {
            $mee_lang_url_check_report['warnings'][] = sprintf(
                'Manca hreflang per la lingua corrente (%s) su %s',
                $mee_lang_url_check_lingua_post,
                $mee_lang_url_check_url
            );
        }

        $mee_lang_url_check_gruppo_raw = mee_lang_gruppo($mee_lang_url_check_id);
        $mee_lang_url_check_gruppo     = mee_lang_url_check_normalizza_gruppo($mee_lang_url_check_gruppo_raw, $mee_lang_url_check_id);

        if (!is_array($mee_lang_url_check_gruppo_raw) && !is_object($mee_lang_url_check_gruppo_raw)) {
            $mee_lang_url_check_report['warnings'][] = sprintf(
                'Gruppo non valido per il post %d',
                $mee_lang_url_check_id
            );
        }

        foreach ($mee_lang_url_check_gruppo as $mee_lang_url_check_lang_gr => $mee_lang_url_check_pid_gr) {
            if ((int) $mee_lang_url_check_pid_gr === $mee_lang_url_check_id) {
                continue;
            }

            $mee_lang_url_check_url_gr = get_permalink($mee_lang_url_check_pid_gr);
            if (!$mee_lang_url_check_url_gr) {
                $mee_lang_url_check_report['errors'][] = sprintf(
                    'Slug tradotto non disponibile per la lingua %s del post %d',
                    $mee_lang_url_check_lang_gr,
                    $mee_lang_url_check_id
                );
                continue;
            }

            $mee_lang_url_check_risp_gr = mee_lang_url_check_richiesta($mee_lang_url_check_url_gr);
            $mee_lang_url_check_report['checked']++;

            if (!empty($mee_lang_url_check_risp_gr['loop'])) {
                $mee_lang_url_check_report['errors'][] = sprintf(
                    'Loop di redirect per slug tradotto %s',
                    $mee_lang_url_check_url_gr
                );
            }

            if (!empty($mee_lang_url_check_risp_gr['error'])) {
                $mee_lang_url_check_report['errors'][] = sprintf(
                    'Errore di rete per slug tradotto %s: %s',
                    $mee_lang_url_check_url_gr,
                    $mee_lang_url_check_risp_gr['error']
                );
                continue;
            }

            if ($mee_lang_url_check_risp_gr['code'] === 0 || $mee_lang_url_check_risp_gr['code'] >= 400) {
                $mee_lang_url_check_report['errors'][] = sprintf(
                    'Slug tradotto non raggiungibile (%d): %s',
                    $mee_lang_url_check_risp_gr['code'],
                    $mee_lang_url_check_url_gr
                );
            }

            if (count($mee_lang_url_check_risp_gr['trail']) > 1) {
                $mee_lang_url_check_report['redirects'][] = array(
                    'from' => $mee_lang_url_check_url_gr,
                    'to'   => $mee_lang_url_check_risp_gr['final'],
                    'code' => isset($mee_lang_url_check_risp_gr['trail'][count($mee_lang_url_check_risp_gr['trail']) - 2]['code']) ? $mee_lang_url_check_risp_gr['trail'][count($mee_lang_url_check_risp_gr['trail']) - 2]['code'] : 0,
                );
            }

            $mee_lang_url_check_trovato = false;
            foreach ($mee_lang_url_check_hreflangs as $mee_lang_url_check_item2) {
                if ($mee_lang_url_check_item2['lang'] === $mee_lang_url_check_lang_gr && rtrim($mee_lang_url_check_item2['href'], '/') === rtrim($mee_lang_url_check_url_gr, '/')) {
                    $mee_lang_url_check_trovato = true;
                    break;
                }
            }

            if (!$mee_lang_url_check_trovato) {
                $mee_lang_url_check_report['warnings'][] = sprintf(
                    'Lo slug tradotto %s non e referenziato da hreflang',
                    $mee_lang_url_check_url_gr
                );
            }
        }

        foreach ($mee_lang_url_check_lingue_rilevate as $mee_lang_url_check_lang_glob) {
            if (!isset($mee_lang_url_check_gruppo[$mee_lang_url_check_lang_glob])) {
                $mee_lang_url_check_report['warnings'][] = sprintf(
                    'Post %d privo di traduzione in %s',
                    $mee_lang_url_check_id,
                    $mee_lang_url_check_lang_glob
                );
            }
        }

        $mee_lang_url_check_content = get_post_field('post_content', $mee_lang_url_check_id);
        foreach (mee_lang_url_check_estrai_link_interni($mee_lang_url_check_content) as $mee_lang_url_check_link_int) {
            if (!isset($mee_lang_url_check_internal_urls[$mee_lang_url_check_link_int])) {
                $mee_lang_url_check_internal_urls[$mee_lang_url_check_link_int] = true;
            }
        }
    }

    foreach (array_keys($mee_lang_url_check_internal_urls) as $mee_lang_url_check_internal_url) {
        $mee_lang_url_check_risp_int = mee_lang_url_check_richiesta($mee_lang_url_check_internal_url);
        $mee_lang_url_check_report['internal_checked']++;

        if (!empty($mee_lang_url_check_risp_int['loop'])) {
            $mee_lang_url_check_report['errors'][] = sprintf(
                'Loop di redirect per URL interno %s',
                $mee_lang_url_check_internal_url
            );
        }

        if (!empty($mee_lang_url_check_risp_int['error'])) {
            $mee_lang_url_check_report['errors'][] = sprintf(
                'Errore di rete per URL interno %s: %s',
                $mee_lang_url_check_internal_url,
                $mee_lang_url_check_risp_int['error']
            );
            continue;
        }

        if ($mee_lang_url_check_risp_int['code'] === 0 || $mee_lang_url_check_risp_int['code'] >= 400) {
            $mee_lang_url_check_report['errors'][] = sprintf(
                'URL interno non raggiungibile (%d): %s',
                $mee_lang_url_check_risp_int['code'],
                $mee_lang_url_check_internal_url
            );
        }

        if (count($mee_lang_url_check_risp_int['trail']) > 1) {
            $mee_lang_url_check_report['redirects'][] = array(
                'from' => $mee_lang_url_check_internal_url,
                'to'   => $mee_lang_url_check_risp_int['final'],
                'code' => isset($mee_lang_url_check_risp_int['trail'][count($mee_lang_url_check_risp_int['trail']) - 2]['code']) ? $mee_lang_url_check_risp_int['trail'][count($mee_lang_url_check_risp_int['trail']) - 2]['code'] : 0,
            );
        }
    }

    return $mee_lang_url_check_report;
}

/**
 * Stampa o rende il report in base al contesto.
 *
 * @param array $report Report prodotto da mee_lang_url_check_run.
 */
function mee_lang_url_check_stampa_report($report) {
    if (php_sapi_name() === 'cli') {
        $mee_lang_url_check_out = '';
        $mee_lang_url_check_out .= "=== REPORT URL mee-lang ===\n";
        $mee_lang_url_check_out .= "Post controllati: " . (int) $report['posts'] . "\n";
        $mee_lang_url_check_out .= "URL controllati: " . (int) $report['checked'] . "\n";
        $mee_lang_url_check_out .= "URL interni controllati: " . (int) $report['internal_checked'] . "\n";
        $mee_lang_url_check_out .= "Redirect rilevati: " . count($report['redirects']) . "\n";
        $mee_lang_url_check_out .= "Avvisi: " . count($report['warnings']) . "\n";
        $mee_lang_url_check_out .= "Errori: " . count($report['errors']) . "\n";

        if (!empty($report['redirects'])) {
            $mee_lang_url_check_out .= "\n-- Redirect --\n";
            foreach ($report['redirects'] as $mee_lang_url_check_redirect) {
                $mee_lang_url_check_out .= sprintf(
                    "%d %s -> %s\n",
                    (int) $mee_lang_url_check_redirect['code'],
                    $mee_lang_url_check_redirect['from'],
                    $mee_lang_url_check_redirect['to']
                );
            }
        }

        if (!empty($report['warnings'])) {
            $mee_lang_url_check_out .= "\n-- Avvisi --\n";
            foreach ($report['warnings'] as $mee_lang_url_check_warning) {
                $mee_lang_url_check_out .= "- " . $mee_lang_url_check_warning . "\n";
            }
        }

        if (!empty($report['errors'])) {
            $mee_lang_url_check_out .= "\n-- Errori --\n";
            foreach ($report['errors'] as $mee_lang_url_check_errore) {
                $mee_lang_url_check_out .= "- " . $mee_lang_url_check_errore . "\n";
            }
            $mee_lang_url_check_out .= "\nRISULTATO: FALLITO\n";
        } else {
            $mee_lang_url_check_out .= "\nRISULTATO: OK - zero URL rotti, hreflang validi, nessun contenuto non raggiungibile.\n";
        }

        fwrite(STDOUT, $mee_lang_url_check_out);
    } else {
        echo '<div class="wrap">';
        echo '<h1>URL Check mee-lang</h1>';
        echo '<p>Post controllati: ' . esc_html((string) $report['posts']) . '</p>';
        echo '<p>URL controllati: ' . esc_html((string) $report['checked']) . '</p>';
        echo '<p>URL interni controllati: ' . esc_html((string) $report['internal_checked']) . '</p>';
        echo '<p>Redirect rilevati: ' . esc_html((string) count($report['redirects'])) . '</p>';
        echo '<p>Avvisi: ' . esc_html((string) count($report['warnings'])) . '</p>';
        echo '<p>Errori: ' . esc_html((string) count($report['errors'])) . '</p>';

        if (!empty($report['redirects'])) {
            echo '<h2>Redirect</h2><ul>';
            foreach ($report['redirects'] as $mee_lang_url_check_redirect) {
                echo '<li>' . esc_html((string) $mee_lang_url_check_redirect['code']) . ' ' . esc_url($mee_lang_url_check_redirect['from']) . ' -&gt; ' . esc_url($mee_lang_url_check_redirect['to']) . '</li>';
            }
            echo '</ul>';
        }

        if (!empty($report['warnings'])) {
            echo '<h2>Avvisi</h2><ul>';
            foreach ($report['warnings'] as $mee_lang_url_check_warning) {
                echo '<li>' . esc_html($mee_lang_url_check_warning) . '</li>';
            }
            echo '</ul>';
        }

        if (!empty($report['errors'])) {
            echo '<h2>Errori</h2><ul>';
            foreach ($report['errors'] as $mee_lang_url_check_errore) {
                echo '<li>' . esc_html($mee_lang_url_check_errore) . '</li>';
            }
            echo '</ul>';
            echo '<p><strong>RISULTATO: FALLITO</strong></p>';
        } else {
            echo '<p><strong>RISULTATO: OK - zero URL rotti, hreflang validi, nessun contenuto non raggiungibile.</strong></p>';
        }

        echo '</div>';
    }
}

/**
 * Registra la pagina dello strumento in bacheca.
 */
function mee_lang_url_check_admin_menu() {
    add_submenu_page(
        'tools.php',
        'URL Check mee-lang',
        'URL Check mee-lang',
        'manage_options',
        'mee-lang-url-check',
        'mee_lang_url_check_admin_render'
    );
}

/**
 * Renderizza la pagina dello strumento.
 */
function mee_lang_url_check_admin_render() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html('Permesso negato.'));
    }

    $mee_lang_url_check_report = mee_lang_url_check_run();
    mee_lang_url_check_stampa_report($mee_lang_url_check_report);
}

add_action('admin_menu', 'mee_lang_url_check_admin_menu');

if (php_sapi_name() === 'cli' && basename(__FILE__) === basename((string) ($_SERVER['PHP_SELF'] ?? ''))) {
    $mee_lang_url_check_report = mee_lang_url_check_run();
    mee_lang_url_check_stampa_report($mee_lang_url_check_report);
    exit(empty($mee_lang_url_check_report['errors']) ? 0 : 1);
}
```