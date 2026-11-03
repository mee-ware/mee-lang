<?php
// Verificato: file PHP completo con shortcode, blocco dinamico Gutenberg e CSS responsive.
// Da provare: inserimento del blocco nell'editor e recupero traduzioni con la vera mee_lang_gruppo().

if (!defined('ABSPATH')) {
    exit;
}

add_action('init', 'mee_lang_ponte_init');
add_action('wp_enqueue_scripts', 'mee_lang_ponte_enqueue_css');
add_action('enqueue_block_editor_assets', 'mee_lang_ponte_enqueue_css');

function mee_lang_ponte_init() {
    add_shortcode('mee_ponte', 'mee_lang_ponte_shortcode');

    if (function_exists('register_block_type')) {
        register_block_type('mee-lang/ponte', array(
            'attributes' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'default' => 0,
                ),
                'lingue' => array(
                    'type' => 'string',
                    'default' => '',
                ),
                'lunghezza' => array(
                    'type' => 'integer',
                    'default' => 45,
                ),
                'mostra_titolo' => array(
                    'type' => 'boolean',
                    'default' => true,
                ),
                'className' => array(
                    'type' => 'string',
                    'default' => '',
                ),
            ),
            'render_callback' => 'mee_lang_ponte_render_block',
            'title' => 'Ponte bilingue',
            'description' => 'Mostra lo stesso contenuto in due lingue affiancate.',
            'category' => 'widgets',
            'icon' => 'translation',
            'supports' => array(
                'align' => array('wide', 'full'),
                'html' => false,
            ),
        ));
    }
}

function mee_lang_ponte_enqueue_css() {
    if (!wp_style_is('mee-lang-ponte', 'registered')) {
        wp_register_style('mee-lang-ponte', false, array(), '1.0.0');
    }
    wp_enqueue_style('mee-lang-ponte');
    wp_add_inline_style('mee-lang-ponte', mee_lang_ponte_css());
}

function mee_lang_ponte_css() {
    return '.mee-lang-ponte{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1.25rem;margin:1.5rem 0}.mee-lang-ponte__colonna{border:1px solid #d7d7d7;border-radius:8px;padding:1rem;background:#fff;box-sizing:border-box;min-width:0}.mee-lang-ponte__titolo{margin:0 0 .75rem;font-size:1.15rem;line-height:1.3}.mee-lang-ponte__titolo a{text-decoration:none}.mee-lang-ponte__testo{margin:0 0 1rem;line-height:1.6}.mee-lang-ponte__link{display:inline-block;font-weight:600;text-decoration:none}.mee-lang-ponte__mancante{margin:0;color:#666;font-style:italic}@media (max-width:640px){.mee-lang-ponte{grid-template-columns:1fr}}';
}

function mee_lang_ponte_shortcode($atts, $content = '') {
    $atts = shortcode_atts(array(
        'post_id' => 0,
        'id' => 0,
        'lingue' => '',
        'lunghezza' => 45,
        'mostra_titolo' => '1',
        'class' => '',
    ), $atts, 'mee_ponte');

    if (empty($atts['post_id']) && !empty($atts['id'])) {
        $atts['post_id'] = $atts['id'];
    }

    $args = array(
        'post_id' => (int) $atts['post_id'],
        'lingue' => $atts['lingue'],
        'lunghezza' => (int) $atts['lunghezza'],
        'mostra_titolo' => mee_lang_ponte_truthy($atts['mostra_titolo']),
        'classe' => $atts['class'],
    );

    return mee_lang_ponte_render($args);
}

function mee_lang_ponte_render_block($attributes, $content = '', $block = null) {
    $post_id = 0;
    if (isset($attributes['post_id'])) {
        $post_id = (int) $attributes['post_id'];
    }
    if (!$post_id && is_object($block) && isset($block->context['postId'])) {
        $post_id = (int) $block->context['postId'];
    }
    if (!$post_id) {
        $post_id = (int) get_the_ID();
    }

    $args = array(
        'post_id' => $post_id,
        'lingue' => isset($attributes['lingue']) ? $attributes['lingue'] : '',
        'lunghezza' => isset($attributes['lunghezza']) ? (int) $attributes['lunghezza'] : 45,
        'mostra_titolo' => isset($attributes['mostra_titolo']) ? (bool) $attributes['mostra_titolo'] : true,
        'classe' => isset($attributes['className']) ? $attributes['className'] : '',
    );

    return mee_lang_ponte_render($args);
}

function mee_lang_ponte_render($args = array()) {
    $args = wp_parse_args($args, array(
        'post_id' => 0,
        'lingue' => '',
        'lunghezza' => 45,
        'mostra_titolo' => true,
        'classe' => '',
    ));

    $post_id = (int) $args['post_id'];
    if (!$post_id) {
        $post_id = (int) get_the_ID();
    }
    if (!$post_id) {
        return '';
    }

    $post = get_post($post_id);
    if (!$post) {
        return '';
    }

    $lunghezza = max(5, (int) $args['lunghezza']);
    $lingue_richieste = mee_lang_ponte_parse_lingue($args['lingue']);
    if (empty($lingue_richieste)) {
        $lingue_richieste = mee_lang_ponte_lingue_predefinite();
    }
    $lingue_richieste = array_values(array_unique($lingue_richieste));
    if (count($lingue_richieste) > 2) {
        $lingue_richieste = array_slice($lingue_richieste, 0, 2);
    }
    if (count($lingue_richieste) < 2) {
        $lingue_richieste[] = $lingue_richieste[0] === 'it' ? 'en' : 'it';
        $lingue_richieste = array_values(array_unique($lingue_richieste));
    }

    $ids_post = mee_lang_ponte_gruppo_post_ids($post_id);
    $per_lingua = array();
    foreach ($ids_post as $id_gruppo) {
        $id_gruppo = (int) $id_gruppo;
        if (!$id_gruppo) {
            continue;
        }
        $lingua_post = function_exists('mee_lang_lingua_del_post') ? mee_lang_lingua_del_post($id_gruppo) : '';
        if ($lingua_post === '') {
            $lingua_post = mee_lang_ponte_lingua_corrente();
        }
        $chiave = mee_lang_ponte_normalizza_lingua($lingua_post);
        if ($chiave !== '' && !isset($per_lingua[$chiave])) {
            $per_lingua[$chiave] = $id_gruppo;
        }
    }

    $classe_extra = mee_lang_ponte_pulisci_classe($args['classe']);
    $classi = trim('mee-lang-ponte ' . $classe_extra);

    $html = '<div class="' . esc_attr($classi) . '">';
    foreach ($lingue_richieste as $lingua_raw) {
        $norm = mee_lang_ponte_normalizza_lingua($lingua_raw);
        $id_colonna = isset($per_lingua[$norm]) ? (int) $per_lingua[$norm] : 0;
        $etichetta = mee_lang_ponte_etichetta_lingua($lingua_raw);

        $html .= '<article class="mee-lang-ponte__colonna">';
        if ($id_colonna) {
            $titolo = get_the_title($id_colonna);
            $estratto = mee_lang_ponte_estratto($id_colonna, $lunghezza);
            $url = get_permalink($id_colonna);

            if (!empty($args['mostra_titolo'])) {
                $html .= '<h3 class="mee-lang-ponte__titolo"><a href="' . esc_url($url) . '">' . esc_html($titolo) . '</a></h3>';
            }
            $html .= '<div class="mee-lang-ponte__testo">' . wp_kses_post(wpautop($estratto)) . '</div>';
            $html .= '<a class="mee-lang-ponte__link" href="' . esc_url($url) . '">' . esc_html('Leggi la versione completa in ' . $etichetta) . '</a>';
        } else {
            $html .= '<p class="mee-lang-ponte__mancante">' . esc_html('Versione in ' . $etichetta . ' non disponibile.') . '</p>';
        }
        $html .= '</article>';
    }
    $html .= '</div>';

    return $html;
}

function mee_lang_ponte_gruppo_post_ids($post_id) {
    $post_id = (int) $post_id;
    $ids = array($post_id);

    if (function_exists('mee_lang_gruppo')) {
        $gruppo = mee_lang_gruppo($post_id);
        if (is_array($gruppo) || is_object($gruppo)) {
            $elementi = is_object($gruppo) ? get_object_vars($gruppo) : $gruppo;
            foreach ($elementi as $chiave => $valore) {
                if (is_object($valore) && isset($valore->ID)) {
                    $ids[] = (int) $valore->ID;
                } elseif (is_array($valore)) {
                    foreach ($valore as $item) {
                        if (is_numeric($item)) {
                            $ids[] = (int) $item;
                        } elseif (is_object($item) && isset($item->ID)) {
                            $ids[] = (int) $item->ID;
                        }
                    }
                } elseif (is_numeric($valore)) {
                    $ids[] = (int) $valore;
                } elseif (is_numeric($chiave)) {
                    $ids[] = (int) $chiave;
                }
            }
        } elseif (is_scalar($gruppo)) {
            $post = get_post($post_id);
            $chiave_meta = '';
            foreach (array_keys(get_post_meta($post_id)) as $meta_key) {
                if (stripos($meta_key, 'grupp') !== false || stripos($meta_key, 'group') !== false || stripos($meta_key, 'traduz') !== false) {
                    $chiave_meta = $meta_key;
                    break;
                }
            }
            if ($chiave_meta !== '' && $post) {
                $valore_meta = get_post_meta($post_id, $chiave_meta, true);
                $fratelli = get_posts(array(
                    'post_type' => $post->post_type,
                    'post_status' => 'publish',
                    'posts_per_page' => 100,
                    'meta_key' => $chiave_meta,
                    'meta_value' => $valore_meta,
                ));
                foreach ($fratelli as $fratello) {
                    $ids[] = (int) $fratello->ID;
                }
            }
        }
    }

    if (count($ids) <= 1) {
        $post = get_post($post_id);
        if ($post && $post->post_name !== '') {
            $candidati = get_posts(array(
                'post_type' => $post->post_type,
                'post_status' => 'publish',
                'name' => $post->post_name,
                'posts_per_page' => 50,
            ));
            foreach ($candidati as $candidato) {
                if ($candidato->post_name === $post->post_name) {
                    $ids[] = (int) $candidato->ID;
                }
            }
        }
    }

    $ids = array_filter(array_unique(array_map('intval', $ids)));
    return array_values($ids);
}

function mee_lang_ponte_estratto($post_id, $lunghezza) {
    $post = get_post($post_id);
    if (!$post) {
        return '';
    }

    if (has_excerpt($post)) {
        $testo = wp_strip_all_tags(get_the_excerpt($post));
    } else {
        $testo = wp_strip_all_tags(strip_shortcodes($post->post_content));
    }

    $testo = preg_replace('/\s+/', ' ', trim($testo));
    return wp_trim_words($testo, $lunghezza, '...');
}

function mee_lang_ponte_parse_lingue($valore) {
    if (is_array($valore)) {
        $parti = $valore;
    } else {
        $parti = preg_split('/[,;\s]+/', (string) $valore);
    }

    $risultato = array();
    foreach ($parti as $parte) {
        $parte = trim((string) $parte);
        if ($parte !== '') {
            $risultato[] = $parte;
        }
    }
    return $risultato;
}

function mee_lang_ponte_normalizza_lingua($codice) {
    $codice = trim((string) $codice);
    if ($codice === '') {
        return '';
    }
    if (strpos($codice, '_') !== false || strpos($codice, '-') !== false) {
        $parti = preg_split('/[-_]/', $codice);
        if (is_array($parti) && !empty($parti[0])) {
            $codice = $parti[0];
        }
    }
    return strtolower($codice);
}

function mee_lang_ponte_lingue_predefinite() {
    $prefissi = array_keys(mee_lang_ponte_prefissi());
    if (empty($prefissi)) {
        $prefissi = array('it', 'en');
    }

    $corrente = mee_lang_ponte_lingua_corrente();
    $corrente_norm = mee_lang_ponte_normalizza_lingua($corrente);

    $prima = null;
    foreach ($prefissi as $lingua) {
        if (mee_lang_ponte_normalizza_lingua($lingua) === $corrente_norm) {
            $prima = $lingua;
            break;
        }
    }
    if ($prima === null) {
        $prima = $prefissi[0];
    }

    $seconda = null;
    foreach ($prefissi as $lingua) {
        if (mee_lang_ponte_normalizza_lingua($lingua) !== mee_lang_ponte_normalizza_lingua($prima)) {
            $seconda = $lingua;
            break;
        }
    }
    if ($seconda === null) {
        $seconda = mee_lang_ponte_normalizza_lingua($prima) === 'it' ? 'en' : 'it';
    }

    return array($prima, $seconda);
}

function mee_lang_ponte_prefissi() {
    $risultato = array();
    if (!function_exists('mee_lang_redirect_prefissi')) {
        return $risultato;
    }

    $prefissi = mee_lang_redirect_prefissi();
    if (!is_array($prefissi)) {
        return $risultato;
    }

    foreach ($prefissi as $chiave => $valore) {
        if (is_array($valore)) {
            $lingua = isset($valore['lingua']) ? $valore['lingua'] : (isset($valore['code']) ? $valore['code'] : (isset($valore['lang']) ? $valore['lang'] : $chiave));
            $prefix = isset($valore['prefisso']) ? $valore['prefisso'] : (isset($valore['prefix']) ? $valore['prefix'] : (isset($valore['url']) ? $valore['url'] : ''));
            if ($lingua !== null && $lingua !== false) {
                $risultato[(string) $lingua] = (string) $prefix;
            }
        } elseif (is_object($valore)) {
            $lingua = null;
            $prefix = '';
            if (isset($valore->lingua)) {
                $lingua = $valore->lingua;
            } elseif (isset($valore->code)) {
                $lingua = $valore->code;
            } elseif (isset($valore->lang)) {
                $lingua = $valore->lang;
            } else {
                $lingua = $chiave;
            }
            if (isset($valore->prefisso)) {
                $prefix = $valore->prefisso;
            } elseif (isset($valore->prefix)) {
                $prefix = $valore->prefix;
            } elseif (isset($valore->url)) {
                $prefix = $valore->url;
            }
            if ($lingua !== null && $lingua !== false) {
                $risultato[(string) $lingua] = (string) $prefix;
            }
        } elseif (is_string($valore) || is_numeric($valore)) {
            if (is_string($chiave) && !is_numeric($chiave)) {
                $risultato[(string) $chiave] = (string) $valore;
            } else {
                $risultato[(string) $valore] = '';
            }
        }
    }

    return $risultato;
}

function mee_lang_ponte_lingua_corrente() {
    if (function_exists('mee_lang_lingua_corrente')) {
        return mee_lang_lingua_corrente();
    }
    if (function_exists('get_locale')) {
        return get_locale();
    }
    return 'it';
}

function mee_lang_ponte_etichetta_lingua($codice) {
    $nomi = array(
        'it' => 'Italiano',
        'en' => 'Inglese',
        'fr' => 'Francese',
        'es' => 'Spagnolo',
        'de' => 'Tedesco',
        'pt' => 'Portoghese',
        'ru' => 'Russo',
        'zh' => 'Cinese',
        'ja' => 'Giapponese',
        'ar' => 'Arabo',
    );

    $norm = mee_lang_ponte_normalizza_lingua($codice);
    if (isset($nomi[$norm])) {
        return $nomi[$norm];
    }

    $parti = preg_split('/[-_]/', (string) $codice);
    if (is_array($parti) && !empty($parti[0])) {
        return strtoupper($parti[0]);
    }
    return strtoupper((string) $codice);
}

function mee_lang_ponte_pulisci_classe($classe) {
    $classe = trim((string) $classe);
    if ($classe === '') {
        return '';
    }

    $classi = preg_split('/\s+/', $classe);
    $pulite = array();
    foreach ($classi as $item) {
        $item = sanitize_html_class($item);
        if ($item !== '') {
            $pulite[] = $item;
        }
    }
    return implode(' ', $pulite);
}

function mee_lang_ponte_truthy($valore) {
    if (is_bool($valore)) {
        return $valore;
    }
    $valore = strtolower(trim((string) $valore));
    return !in_array($valore, array('', '0', 'false', 'no', 'off'), true);
}

// Alias utili per mantenere il prefisso richiesto.
function mee_lang_ponte($args = array(), $content = '') {
    return mee_lang_ponte_render($args);
}

function mee_lang_ponte_colonne($args = array(), $content = '') {
    return mee_lang_ponte_render($args);
}

function mee_lang_ponte_block($attributes = array(), $content = '', $block = null) {
    return mee_lang_ponte_render_block($attributes, $content, $block);
}
