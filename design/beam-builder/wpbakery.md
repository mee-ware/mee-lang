```php
<?php
/**
 * Verificato: parser ricorsivo degli shortcode WPBakery, attributi inalterati, shortcode senza testo saltati.
 * Da provare su sito vero: elenco shortcode testo del tema e contenuti base64 o raw HTML.
 */

if (!defined('ABSPATH')) {
    exit;
}

function mee_lang_vc_tag_testo() {
    $tag = array(
        'vc_column_text',
        'vc_message',
        'vc_toggle',
        'vc_tab',
        'vc_accordion_tab',
        'vc_tta_section',
    );

    return apply_filters('mee_lang_vc_tag_testo', $tag);
}

function mee_lang_vc_contiene_testo($testo) {
    $senza_shortcode = preg_replace('/\[[^\]]*\]/', '', (string) $testo);
    $senza_html = wp_strip_all_tags($senza_shortcode, true);

    return trim($senza_html) !== '';
}

function mee_lang_vc_elabora_contenuto($contenuto, $lingua_da, $lingua_a) {
    $contenuto = (string) $contenuto;
    $lunghezza = strlen($contenuto);
    $risultato = '';
    $posizione = 0;

    while ($posizione < $lunghezza) {
        $shortcode = mee_lang_vc_prossimo_shortcode($contenuto, $posizione);

        if (!is_array($shortcode)) {
            $risultato .= substr($contenuto, $posizione);
            break;
        }

        if ($shortcode['inizio'] > $posizione) {
            $risultato .= substr($contenuto, $posizione, $shortcode['inizio'] - $posizione);
        }

        if (!empty($shortcode['autochiudente'])) {
            $risultato .= $shortcode['completo'];
            $posizione = $shortcode['fine'];
            continue;
        }

        $chiusura = mee_lang_vc_trova_chiusura($contenuto, $shortcode['tag'], $shortcode['fine']);

        if (!is_array($chiusura)) {
            $risultato .= $shortcode['completo'];
            $posizione = $shortcode['fine'];
            continue;
        }

        $interno = substr($contenuto, $shortcode['fine'], $chiusura['inizio'] - $shortcode['fine']);
        $interno_lavorato = mee_lang_vc_elabora_contenuto($interno, $lingua_da, $lingua_a);

        if (in_array($shortcode['tag'], mee_lang_vc_tag_testo(), true) && mee_lang_vc_contiene_testo($interno_lavorato)) {
            $interno_finale = mee_lang_traduci_testo($interno_lavorato, $lingua_da, $lingua_a);
        } else {
            $interno_finale = $interno_lavorato;
        }

        $risultato .= $shortcode['completo'] . $interno_finale . $chiusura['completo'];
        $posizione = $chiusura['fine'];
    }

    return $risultato;
}

function mee_lang_vc_prossimo_shortcode($contenuto, $da_posizione) {
    $offset = (int) $da_posizione;
    $lunghezza = strlen($contenuto);
    $regex = '/\[(?!\/)([A-Za-z0-9_-]+)((?:\s+[A-Za-z0-9_-]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s\]]+))*)\s*(\/)?\]/';

    while ($offset < $lunghezza) {
        $pezzo = substr($contenuto, $offset);

        if (!preg_match($regex, $pezzo, $trovato, PREG_OFFSET_CAPTURE)) {
            return false;
        }

        $inizio = $offset + $trovato[0][1];

        if ($inizio > 0 && substr($contenuto, $inizio - 1, 1) === '[') {
            $offset = $inizio + 1;
            continue;
        }

        $completo = $trovato[0][0];
        $tag = $trovato[1][0];
        $autochiudente = isset($trovato[3][0]) && $trovato[3][0] === '/';

        return array(
            'inizio' => $inizio,
            'fine' => $inizio + strlen($completo),
            'tag' => $tag,
            'completo' => $completo,
            'autochiudente' => $autochiudente,
        );
    }

    return false;
}

function mee_lang_vc_trova_chiusura($contenuto, $tag, $da_posizione) {
    $lunghezza = strlen($contenuto);
    $posizione = (int) $da_posizione;
    $profondita = 1;
    $pattern = '/\[(\/)?' . preg_quote($tag, '/') . '(?:\s+[^\]]*)?\]/';

    while ($posizione < $lunghezza) {
        $resto = substr($contenuto, $posizione);

        if (!preg_match($pattern, $resto, $trovato, PREG_OFFSET_CAPTURE)) {
            return false;
        }

        $inizio = $posizione + $trovato[0][1];
        $completo = $trovato[0][0];
        $chiusura = isset($trovato[1][0]) && $trovato[1][0] === '/';

        if ($chiusura) {
            $profondita--;

            if ($profondita === 0) {
                return array(
                    'inizio' => $inizio,
                    'fine' => $inizio + strlen($completo),
                    'completo' => $completo,
                );
            }
        } elseif (!preg_match('/\/\s*\]$/', $completo)) {
            $profondita++;
        }

        $posizione = $inizio + strlen($completo);
    }

    return false;
}

function mee_lang_vc_riscrivi_post($post_id, $lingua_da, $lingua_a) {
    $post_id = (int) $post_id;
    $post = get_post($post_id);

    if (!$post instanceof WP_Post) {
        return false;
    }

    $nuovo_contenuto = mee_lang_vc_elabora_contenuto($post->post_content, (string) $lingua_da, (string) $lingua_a);

    if ($nuovo_contenuto === $post->post_content) {
        return true;
    }

    $risultato = wp_update_post(array(
        'ID' => $post_id,
        'post_content' => $nuovo_contenuto,
    ), true);

    return !is_wp_error($risultato) && (int) $risultato > 0;
}
```