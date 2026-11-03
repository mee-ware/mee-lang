```php
<?php
// Verificato: parsing conservativo del CSS, traduzione solo delle virgolette nelle dichiarazioni content:, senza modificare selettori, regole o proprieta diverse.
// Da provare su sito vero: meta esatti o global CSS del kit attivo, cache CSS generata da Elementor, escape complessi e integrazione reale con il flusso di import del plugin.
if (!defined('ABSPATH')) exit;

function mee_lang_elementor_disponibile() {
    return class_exists('Elementor\\Plugin') || defined('ELEMENTOR_VERSION');
}

function mee_lang_elementor_css_quote_inner($testo, $quote) {
    $testo = str_replace('\\', '\\\\', (string) $testo);
    if ($quote === '"') {
        $testo = str_replace('"', '\\"', $testo);
    } else {
        $testo = str_replace("'", "\\'", $testo);
    }
    $testo = str_replace(array("\r\n", "\r", "\n"), ' ', $testo);
    return $testo;
}

function mee_lang_elementor_css_valore_trasforma($value, $callback) {
    $s = (string) $value;
    $n = strlen($s);
    $out = '';
    $i = 0;

    while ($i < $n) {
        $ch = $s[$i];

        if ($ch !== "'" && $ch !== '"') {
            $out .= $ch;
            $i++;
            continue;
        }

        $quote = $ch;
        $i++;
        $raw = '';
        $escape = false;

        while ($i < $n) {
            $c = $s[$i];
            if ($escape) {
                $raw .= $c;
                $escape = false;
                $i++;
                continue;
            }
            if ($c === '\\') {
                $raw .= $c;
                $escape = true;
                $i++;
                continue;
            }
            if ($c === $quote) {
                $i++;
                break;
            }
            $raw .= $c;
            $i++;
        }

        $nuovo = call_user_func($callback, $raw);

        if ($nuovo === $raw) {
            $out .= $quote . $raw . $quote;
        } else {
            $out .= $quote . mee_lang_elementor_css_quote_inner($nuovo, $quote) . $quote;
        }
    }

    return $out;
}

function mee_lang_elementor_css_trasforma($css, $callback) {
    if (!is_string($css) || !is_callable($callback)) {
        return $css;
    }

    $s = $css;
    $n = strlen($s);
    $out = '';
    $i = 0;
    $depth = 0;
    $in_single = false;
    $in_double = false;
    $in_comment = false;
    $escape = false;
    $at_decl = true;

    while ($i < $n) {
        $ch = $s[$i];

        if ($in_comment) {
            $out .= $ch;
            if ($ch === '*' && isset($s[$i + 1]) && $s[$i + 1] === '/') {
                $out .= '/';
                $i += 2;
                $in_comment = false;
            } else {
                $i++;
            }
            continue;
        }

        if (!$in_single && !$in_double && $ch === '/' && isset($s[$i + 1]) && $s[$i + 1] === '*') {
            $out .= '/*';
            $i += 2;
            $in_comment = true;
            continue;
        }

        if ($in_single) {
            $out .= $ch;
            if ($escape) {
                $escape = false;
            } elseif ($ch === '\\') {
                $escape = true;
            } elseif ($ch === "'") {
                $in_single = false;
            }
            $i++;
            continue;
        }

        if ($in_double) {
            $out .= $ch;
            if ($escape) {
                $escape = false;
            } elseif ($ch === '\\') {
                $escape = true;
            } elseif ($ch === '"') {
                $in_double = false;
            }
            $i++;
            continue;
        }

        if ($ch === "'") {
            $in_single = true;
            $out .= $ch;
            $i++;
            continue;
        }

        if ($ch === '"') {
            $in_double = true;
            $out .= $ch;
            $i++;
            continue;
        }

        if ($ch === '{') {
            $depth++;
            $out .= $ch;
            $i++;
            $at_decl = true;
            continue;
        }

        if ($ch === '}') {
            if ($depth > 0) {
                $depth--;
            }
            $out .= $ch;
            $i++;
            $at_decl = true;
            continue;
        }

        if ($depth <= 0) {
            $out .= $ch;
            $i++;
            $at_decl = false;
            continue;
        }

        if (ctype_space($ch)) {
            $out .= $ch;
            $i++;
            continue;
        }

        if ($ch === ';') {
            $out .= $ch;
            $i++;
            $at_decl = true;
            continue;
        }

        if ($at_decl) {
            $prop = '';
            while ($i < $n) {
                $c = $s[$i];
                if ($c === ':' || $c === ';' || $c === '}' || $c === '{') {
                    break;
                }
                $prop .= $c;
                $i++;
            }

            if ($i < $n && $s[$i] === ':') {
                $nome = strtolower(trim($prop));
                $out .= $prop . ':';
                $i++;
                $at_decl = false;

                if ($nome === 'content') {
                    $value = '';
                    $paren = 0;
                    $vs = false;
                    $vd = false;
                    $ve = false;
                    $j = $i;

                    while ($j < $n) {
                        $c = $s[$j];

                        if ($vs) {
                            $value .= $c;
                            if ($ve) {
                                $ve = false;
                            } elseif ($c === '\\') {
                                $ve = true;
                            } elseif ($c === "'") {
                                $vs = false;
                            }
                            $j++;
                            continue;
                        }

                        if ($vd) {
                            $value .= $c;
                            if ($ve) {
                                $ve = false;
                            } elseif ($c === '\\') {
                                $ve = true;
                            } elseif ($c === '"') {
                                $vd = false;
                            }
                            $j++;
                            continue;
                        }

                        if ($c === "'") {
                            $vs = true;
                            $value .= $c;
                            $j++;
                            continue;
                        }

                        if ($c === '"') {
                            $vd = true;
                            $value .= $c;
                            $j++;
                            continue;
                        }

                        if ($c === '(') {
                            $paren++;
                            $value .= $c;
                            $j++;
                            continue;
                        }

                        if ($c === ')') {
                            if ($paren > 0) {
                                $paren--;
                            }
                            $value .= $c;
                            $j++;
                            continue;
                        }

                        if (($c === ';' || $c === '}') && $paren === 0) {
                            break;
                        }

                        if ($c === '/' && isset($s[$j + 1]) && $s[$j + 1] === '*') {
                            $value .= '/*';
                            $j += 2;
                            while ($j < $n) {
                                $value .= $s[$j];
                                if ($s[$j] === '*' && isset($s[$j + 1]) && $s[$j + 1] === '/') {
                                    $value .= '/';
                                    $j += 2;
                                    break;
                                }
                                $j++;
                            }
                            continue;
                        }

                        $value .= $c;
                        $j++;
                    }

                    $processed = mee_lang_elementor_css_valore_trasforma($value, $callback);
                    $out .= $processed;
                    $i = $j;
                    continue;
                }
            } else {
                $out .= $prop;
                $at_decl = false;
                continue;
            }
        }

        $out .= $ch;
        $i++;
    }

    return $out;
}

function mee_lang_elementor_css_extrae_visibili($css) {
    $trovate = array();

    mee_lang_elementor_css_trasforma($css, function ($testo) use (&$trovate) {
        if (is_string($testo) && trim($testo) !== '') {
            $trovate[] = $testo;
        }
        return $testo;
    });

    return array_values(array_unique($trovate));
}

function mee_lang_elementor_css_traduci($css, $da, $a) {
    if (!is_string($css) || $css === '' || (string) $da === (string) $a) {
        return $css;
    }
    if (!function_exists('mee_lang_traduci_testo')) {
        return $css;
    }

    return mee_lang_elementor_css_trasforma($css, function ($testo) use ($da, $a) {
        if (!is_string($testo) || trim($testo) === '') {
            return $testo;
        }
        return mee_lang_traduci_testo($testo, $da, $a);
    });
}

function mee_lang_elementor_page_settings_traduci($settings, $da, $a) {
    if (!is_array($settings)) {
        return $settings;
    }

    foreach ($settings as $key => $value) {
        if ($key === 'custom_css' && is_string($value)) {
            $settings[$key] = mee_lang_elementor_css_traduci($value, $da, $a);
        } elseif (is_array($value)) {
            $settings[$key] = mee_lang_elementor_page_settings_traduci($value, $da, $a);
        }
    }

    return $settings;
}

function mee_lang_elementor_traduci_pagina_css($post_id, $da, $a) {
    $post_id = absint($post_id);
    if (!$post_id || !get_post($post_id)) {
        return false;
    }

    $cambiato = false;

    $settings = get_post_meta($post_id, '_elementor_page_settings', true);
    if (is_array($settings)) {
        $nuovo = mee_lang_elementor_page_settings_traduci($settings, $da, $a);
        if ($nuovo !== $settings) {
            update_post_meta($post_id, '_elementor_page_settings', $nuovo);
            $cambiato = true;
        }
    }

    $custom = get_post_meta($post_id, 'custom_css', true);
    if (is_string($custom) && $custom !== '') {
        $nuovo = mee_lang_elementor_css_traduci($custom, $da, $a);
        if ($nuovo !== $custom) {
            update_post_meta($post_id, 'custom_css', $nuovo);
            $cambiato = true;
        }
    }

    return $cambiato;
}

function mee_lang_elementor_kit_attivo_id() {
    $id = get_option('elementor_active_kit');

    if (is_numeric($id)) {
        return absint($id);
    }

    if (is_object($id) && isset($id->ID)) {
        return absint($id->ID);
    }

    return 0;
}

function mee_lang_elementor_traduci_kit_css($kit_id, $da, $a) {
    if (!$kit_id) {
        $kit_id = mee_lang_elementor_kit_attivo_id();
    }

    $kit_id = absint($kit_id);
    if (!$kit_id || !get_post($kit_id)) {
        return false;
    }

    return mee_lang_elementor_traduci_pagina_css($kit_id, $da, $a);
}
```