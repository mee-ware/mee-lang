```php
<?php
defined('ABSPATH') or exit;

// Verificato: lettura/scrittura di mfn-page-items serializzato o JSON, traduzione ricorsiva di title/content/wrap e shortcode [mfn_...].
// Da provare su sito vero: struttura reale del tema, nomi campo aggiuntivi e attributi testuali degli shortcode.

function mee_lang_mfn_leggi($post_id, &$formato = 'serialized') {
    $post_id = absint($post_id);
    $formato  = 'serialized';
    $struttura = array();

    $raw = get_post_meta($post_id, 'mfn-page-items', true);

    if (is_array($raw)) {
        $struttura = $raw;
    } elseif (is_string($raw) && $raw !== '') {
        $tagliato = ltrim($raw);
        if ($tagliato !== '' && ($tagliato[0] === '{' || $tagliato[0] === '[')) {
            $json = json_decode($raw, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($json)) {
                $struttura = $json;
                $formato   = 'json';
            }
        } else {
            $ser = @unserialize($raw);
            if (is_array($ser)) {
                $struttura = $ser;
                $formato   = 'serialized';
            }
        }
    }

    return is_array($struttura) ? $struttura : array();
}

function mee_lang_mfn_salva($post_id, array $struttura, $formato = 'serialized') {
    $post_id = absint($post_id);

    if ($formato === 'json') {
        $valore = wp_json_encode($struttura, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($valore === false) {
            return false;
        }
    } else {
        $valore = $struttura;
    }

    return (bool) update_post_meta($post_id, 'mfn-page-items', $valore);
}

function mee_lang_mfn_traduci_testo_sicuro($testo, $da, $a) {
    if (!is_string($testo) || trim($testo) === '') {
        return $testo;
    }
    if (!function_exists('mee_lang_traduci_testo')) {
        return $testo;
    }
    return mee_lang_traduci_testo($testo, $da, $a);
}

function mee_lang_mfn_traduci_html($testo, $da, $a) {
    if (!is_string($testo) || $testo === '') {
        return $testo;
    }
    if (strpos($testo, '<') === false) {
        return mee_lang_mfn_traduci_testo_sicuro($testo, $da, $a);
    }

    $pezzi = preg_split('/(<[^>]+>)/u', $testo, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (!is_array($pezzi)) {
        return $testo;
    }

    $uscita = '';
    foreach ($pezzi as $pezzo) {
        if ($pezzo === '') {
            continue;
        }
        if (preg_match('/^<[^>]+>$/u', $pezzo)) {
            $uscita .= $pezzo;
        } elseif (trim($pezzo) === '') {
            $uscita .= $pezzo;
        } else {
            $uscita .= mee_lang_mfn_traduci_testo_sicuro($pezzo, $da, $a);
        }
    }
    return $uscita;
}

function mee_lang_mfn_traduci_attr($attr, $da, $a) {
    if (!is_string($attr) || $attr === '') {
        return $attr;
    }

    $campi_testo = array(
        'title', 'subtitle', 'desc', 'description', 'label', 'button', 'text',
        'caption', 'tooltip', 'message', 'msg', 'heading', 'subheading',
        'content', 'wrap', 'alt', 'placeholder',
    );

    return preg_replace_callback(
        '/([a-zA-Z0-9_-]+)(\s*=\s*)("|\')([^"\']*)\3/u',
        function ($m) use ($da, $a, $campi_testo) {
            $chiave = strtolower($m[1]);
            if (in_array($chiave, $campi_testo, true) && trim($m[4]) !== '') {
                return $m[1] . $m[2] . $m[3] . mee_lang_mfn_traduci_testo_sicuro($m[4], $da, $a) . $m[3];
            }
            return $m[0];
        },
        $attr
    );
}

function mee_lang_mfn_traduci_stringa($testo, $da, $a) {
    if (!is_string($testo) || $testo === '') {
        return $testo;
    }

    $pattern_coppia = '/\[(mfn_[a-zA-Z0-9_-]+)((?:\s+[a-zA-Z0-9_-]+\s*=\s*(?:"[^"]*"|\'[^\']*\'))*)\](.*?)\[\/\1\]/su';
    $testo = preg_replace_callback(
        $pattern_coppia,
        function ($m) use ($da, $a) {
            $tag     = $m[1];
            $attr    = mee_lang_mfn_traduci_attr($m[2], $da, $a);
            $interno = mee_lang_mfn_traduci_stringa($m[3], $da, $a);
            return '[' . $tag . $attr . ']' . $interno . '[/' . $tag . ']';
        },
        $testo
    );

    $pattern_auto = '/\[(mfn_[a-zA-Z0-9_-]+)((?:\s+[a-zA-Z0-9_-]+\s*=\s*(?:"[^"]*"|\'[^\']*\'))*\s*\/?)\]/su';
    $testo = preg_replace_callback(
        $pattern_auto,
        function ($m) use ($da, $a) {
            $tag      = $m[1];
            $raw_attr = trim($m[2]);
            $slash     = '';

            if ($raw_attr !== '' && substr($raw_attr, -1) === '/') {
                $slash     = '/';
                $raw_attr  = trim(substr($raw_attr, 0, -1));
            }

            $attr = mee_lang_mfn_traduci_attr($raw_attr, $da, $a);
            $uscita = '[' . $tag;
            if (trim($attr) !== '') {
                $uscita .= ' ' . trim($attr);
            }
            if ($slash !== '') {
                $uscita .= ' /';
            }
            $uscita .= ']';
            return $uscita;
        },
        $testo
    );

    return mee_lang_mfn_traduci_html($testo, $da, $a);
}

function mee_lang_mfn_traduci_campi(&$nodo, $da, $a) {
    if (is_array($nodo)) {
        foreach ($nodo as $chiave => &$valore) {
            if (is_string($valore)) {
                $chiave_str = (string) $chiave;
                $campi_noti = array(
                    'title', 'content', 'wrap', 'text', 'desc', 'description',
                    'label', 'caption', 'tooltip', 'message', 'msg', 'heading',
                    'subheading', 'subtitle', 'placeholder',
                );
                $da_tradurre = in_array($chiave_str, $campi_noti, true)
                    || (stripos($valore, '[mfn_') !== false)
                    || (strpos($valore, '<') !== false && strpos($valore, '>') !== false);

                if ($da_tradurre) {
                    $valore = mee_lang_mfn_traduci_stringa($valore, $da, $a);
                }
            } else {
                mee_lang_mfn_traduci_campi($valore, $da, $a);
            }
        }
        unset($valore);
    } elseif (is_object($nodo)) {
        foreach (array_keys(get_object_vars($nodo)) as $chiave) {
            if (property_exists($nodo, $chiave)) {
                if (is_string($nodo->{$chiave})) {
                    $campi_noti = array(
                        'title', 'content', 'wrap', 'text', 'desc', 'description',
                        'label', 'caption', 'tooltip', 'message', 'msg', 'heading',
                        'subheading', 'subtitle', 'placeholder',
                    );
                    $da_tradurre = in_array((string) $chiave, $campi_noti, true)
                        || (stripos($nodo->{$chiave}, '[mfn_') !== false)
                        || (strpos($nodo->{$chiave}, '<') !== false && strpos($nodo->{$chiave}, '>') !== false);

                    if ($da_tradurre) {
                        $nodo->{$chiave} = mee_lang_mfn_traduci_stringa($nodo->{$chiave}, $da, $a);
                    }
                } else {
                    mee_lang_mfn_traduci_campi($nodo->{$chiave}, $da, $a);
                }
            }
        }
    }
}

function mee_lang_mfn_traduci_post($post_id, $da, $a) {
    $post_id = absint($post_id);
    $da       = sanitize_text_field($da);
    $a        = sanitize_text_field($a);

    if (!$post_id || $da === '' || $a === '' || $da === $a) {
        return false;
    }

    $formato    = 'serialized';
    $struttura  = mee_lang_mfn_leggi($post_id, $formato);

    if (!is_array($struttura) || $struttura === array()) {
        return false;
    }

    mee_lang_mfn_traduci_campi($struttura, $da, $a);

    return mee_lang_mfn_salva($post_id, $struttura, $formato);
}
```