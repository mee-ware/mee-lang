```php
<?php
if (! defined('ABSPATH')) {
    exit;
}

/**
 * Verifica se una stringa contiene caratteri letterali visibili.
 */
if (! function_exists('mee_lang_elementor_css_stringa_visibile')) {
    function mee_lang_elementor_css_stringa_visibile($testo) {
        return is_string($testo) && preg_match('/[\p{L}]/u', $testo);
    }
}

/**
 * Estrae solo le stringhe visibili dalla proprieta CSS content.
 */
if (! function_exists('mee_lang_elementor_css_estrai_stringhe_visibili')) {
    function mee_lang_elementor_css_estrai_stringhe_visibili($css) {
        $stringhe = array();

        if (! is_string($css) || trim($css) === '') {
            return $stringhe;
        }

        if (! preg_match_all('/\bcontent\s*:\s*([^;}]+)/iu', $css, $dichiarazioni)) {
            return $stringhe;
        }

        foreach ($dichiarazioni[1] as $valore) {
            if (! preg_match_all('/"((?:\\\\.|[^"\\\\])*)"|\'((?:\\\\.|[^\'\\\\])*)\'/s', $valore, $citazioni, PREG_SET_ORDER)) {
                continue;
            }

            foreach ($citazioni as $citazione) {
                if (isset($citazione[0]) && $citazione[0] !== '' && substr($citazione[0], 0, 1) === '"') {
                    $interno = isset($citazione[1]) ? $citazione[1] : '';
                } else {
                    $interno = isset($citazione[2]) ? $citazione[2] : '';
                }

                if (mee_lang_elementor_css_stringa_visibile($interno)) {
                    $stringhe[] = $interno;
                }
            }
        }

        return array_values(array_unique($stringhe));
    }
}

/**
 * Traduce le stringhe visibili nel CSS personalizzato, senza toccare le regole.
 */
if (! function_exists('mee_lang_elementor_css_traduci_css')) {
    function mee_lang_elementor_css_traduci_css($css, $da, $a) {
        if (! is_string($css) || trim($css) === '' || (string) $da === (string) $a) {
            return $css;
        }

        $risultato = preg_replace_callback(
            '/(\bcontent\s*:\s*)([^;}]*)(;?)/iu',
            function ($corrispondenza) use ($da, $a) {
                $prefisso = isset($corrispondenza[1]) ? $corrispondenza[1] : '';
                $valore   = isset($corrispondenza[2]) ? $corrispondenza[2] : '';
                $suffisso = isset($corrispondenza[3]) ? $corrispondenza[3] : '';

                $nuovo_valore = preg_replace_callback(
                    '/"((?:\\\\.|[^"\\\\])*)"|\'((?:\\\\.|[^\'\\\\])*)\'/s',
                    function ($citazione) use ($da, $a) {
                        $testo_completo = isset($citazione[0]) ? $citazione[0] : '';
                        $delimitatore   = $testo_completo !== '' ? substr($testo_completo, 0, 1) : '"';

                        if ($delimitatore === '"') {
                            $interno = isset($citazione[1]) ? $citazione[1] : '';
                        } else {
                            $interno = isset($citazione[2]) ? $citazione[2] : '';
                        }

                        if (! mee_lang_elementor_css_stringa_visibile($interno)) {
                            return $testo_completo;
                        }

                        $tradotto = mee_lang_traduci_testo($interno, $da, $a);

                        if (! is_string($tradotto) || trim($tradotto) === '') {
                            $tradotto = $interno;
                        }

                        mee_lang_memoria_salva_a_mano($interno, $da, $a, $tradotto);

                        return $delimitatore . $tradotto . $delimitatore;
                    },
                    $valore
                );

                return $prefisso . $nuovo_valore . $suffisso;
            },
            $css
        );

        return is_string($risultato) ? $risultato : $css;
    }
}

/**
 * Traduce i campi CSS nelle page settings di Elementor.
 */
if (! function_exists('mee_lang_elementor_page_settings_traduci')) {
    function mee_lang_elementor_page_settings_traduci($impostazioni, $da, $a) {
        if (! is_array($impostazioni) || (string) $da === (string) $a) {
            return $impostazioni;
        }

        $risultato = array();

        foreach ($impostazioni as $chiave => $valore) {
            if (is_array($valore)) {
                $risultato[$chiave] = mee_lang_elementor_page_settings_traduci($valore, $da, $a);
            } elseif (is_string($valore) && stripos((string) $chiave, 'css') !== false) {
                $risultato[$chiave] = mee_lang_elementor_css_traduci_css($valore, $da, $a);
            } else {
                $risultato[$chiave] = $valore;
            }
        }

        return $risultato;
    }
}

/**
 * Attraversa ricorsivamente i dati di Elementor e traduce i campi CSS.
 */
if (! function_exists('mee_lang_elementor_data_traduci_css')) {
    function mee_lang_elementor_data_traduci_css($dati, $da, $a) {
        if (is_string($dati)) {
            $decodificati = json_decode($dati, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decodificati)) {
                $tradotti = mee_lang_elementor_data_traduci_css($decodificati, $da, $a);
                $codificati = wp_json_encode($tradotti, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                if (is_string($codificati)) {
                    return $codificati;
                }
            }

            return $dati;
        }

        if (! is_array($dati) || (string) $da === (string) $a) {
            return $dati;
        }

        $risultato = array();

        foreach ($dati as $chiave => $valore) {
            if (is_array($valore)) {
                $risultato[$chiave] = mee_lang_elementor_data_traduci_css($valore, $da, $a);
            } elseif (is_string($valore) && stripos((string) $chiave, 'css') !== false) {
                $risultato[$chiave] = mee_lang_elementor_css_traduci_css($valore, $da, $a);
            } else {
                $risultato[$chiave] = $valore;
            }
        }

        return $risultato;
    }
}

/**
 * Estrae le stringhe visibili dai dati Elementor di un post.
 */
if (! function_exists('mee_lang_elementor_css_estrai_dai_dati')) {
    function mee_lang_elementor_css_estrai_dai_dati($dati) {
        $stringhe = array();

        if (is_string($dati)) {
            $decodificati = json_decode($dati, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decodificati)) {
                return mee_lang_elementor_css_estrai_dai_dati($decodificati);
            }

            return $stringhe;
        }

        if (! is_array($dati)) {
            return $stringhe;
        }

        foreach ($dati as $chiave => $valore) {
            if (is_array($valore)) {
                $stringhe = array_merge($stringhe, mee_lang_elementor_css_estrai_dai_dati($valore));
            } elseif (is_string($valore) && stripos((string) $chiave, 'css') !== false) {
                $stringhe = array_merge($stringhe, mee_lang_elementor_css_estrai_stringhe_visibili($valore));
            }
        }

        return array_values(array_unique($stringhe));
    }
}

/**
 * Estrae le stringhe visibili dal CSS e dalle impostazioni Elementor di un post.
 */
if (! function_exists('mee_lang_elementor_css_estrai_post')) {
    function mee_lang_elementor_css_estrai_post($post_id) {
        $post_id  = absint($post_id);
        $stringhe = array();

        if (! $post_id) {
            return $stringhe;
        }

        $dati = get_post_meta($post_id, '_elementor_data', true);
        $stringhe = array_merge($stringhe, mee_lang_elementor_css_estrai_dai_dati($dati));

        $impostazioni = get_post_meta($post_id, '_elementor_page_settings', true);
        if (is_array($impostazioni)) {
            foreach ($impostazioni as $chiave => $valore) {
                if (is_string($valore) && stripos((string) $chiave, 'css') !== false) {
                    $stringhe = array_merge($stringhe, mee_lang_elementor_css_estrai_stringhe_visibili($valore));
                }
            }
        } elseif (is_string($impostazioni) && trim($impostazioni) !== '') {
            $decodificati = json_decode($impostazioni, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decodificati)) {
                foreach ($decodificati as $chiave => $valore) {
                    if (is_string($valore) && stripos((string) $chiave, 'css') !== false) {
                        $stringhe = array_merge($stringhe, mee_lang_elementor_css_estrai_stringhe_visibili($valore));
                    }
                }
            } else {
                $stringhe = array_merge($stringhe, mee_lang_elementor_css_estrai_stringhe_visibili($impostazioni));
            }
        }

        return array_values(array_unique($stringhe));
    }
}

/**
 * Traduce il CSS personalizzato e le page settings di un post Elementor.
 */
if (! function_exists('mee_lang_elementor_css_traduci_post')) {
    function mee_lang_elementor_css_traduci_post($post_id, $da = '', $a = '') {
        $post_id = absint($post_id);

        if (! $post_id) {
            return false;
        }

        if ($da === '') {
            $da = mee_lang_lingua_del_post($post_id);
        }

        if ($a === '') {
            $a = mee_lang_lingua_corrente();
        }

        if ((string) $da === (string) $a) {
            return false;
        }

        $dati = get_post_meta($post_id, '_elementor_data', true);

        if (is_string($dati) && trim($dati) !== '') {
            $nuovo_dati = mee_lang_elementor_data_traduci_css($dati, $da, $a);
            if (is_string($nuovo_dati)) {
                update_post_meta($post_id, '_elementor_data', $nuovo_dati);
            }
        } elseif (is_array($dati)) {
            $nuovo_dati = mee_lang_elementor_data_traduci_css($dati, $da, $a);
            if (is_array($nuovo_dati)) {
                update_post_meta($post_id, '_elementor_data', $nuovo_dati);
            }
        }

        $impostazioni = get_post_meta($post_id, '_elementor_page_settings', true);

        if (is_array($impostazioni)) {
            $nuove_impostazioni = mee_lang_elementor_page_settings_traduci($impostazioni, $da, $a);
            update_post_meta($post_id, '_elementor_page_settings', $nuove_impostazioni);
        } elseif (is_string($impostazioni) && trim($impostazioni) !== '') {
            $decodificate = json_decode($impostazioni, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decodificate)) {
                $tradotte = mee_lang_elementor_page_settings_traduci($decodificate, $da, $a);
                $codificate = wp_json_encode($tradotte, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                if (is_string($codificate)) {
                    update_post_meta($post_id, '_elementor_page_settings', $codificate);
                }
            } else {
                $tradotto = mee_lang_elementor_css_traduci_css($impostazioni, $da, $a);
                update_post_meta($post_id, '_elementor_page_settings', $tradotto);
            }
        }

        delete_post_meta($post_id, '_elementor_css');

        if (class_exists('\Elementor\Plugin')) {
            try {
                if (isset(\Elementor\Plugin::$instance->files_manager)) {
                    \Elementor\Plugin::$instance->files_manager->clear_cache();
                }
            } catch (\Throwable $eccezione) {
                unset($eccezione);
            }
        }

        return true;
    }
}

/**
 * Pulisce la cache CSS di Elementor per un post.
 */
if (! function_exists('mee_lang_elementor_css_pulisci_cache')) {
    function mee_lang_elementor_css_pulisci_cache($post_id) {
        $post_id = absint($post_id);

        if (! $post_id) {
            return false;
        }

        delete_post_meta($post_id, '_elementor_css');

        if (class_exists('\Elementor\Plugin')) {
            try {
                if (isset(\Elementor\Plugin::$instance->files_manager)) {
                    \Elementor\Plugin::$instance->files_manager->clear_cache();
                }
            } catch (\Throwable $eccezione) {
                unset($eccezione);
            }
        }

        return true;
    }
}

/* Alias per compatibilita con diverse convenzioni di chiamata. */
if (! function_exists('mee_lang_elementor_css_estrai')) {
    function mee_lang_elementor_css_estrai($css) {
        return mee_lang_elementor_css_estrai_stringhe_visibili($css);
    }
}
if (! function_exists('mee_lang_elementor_css_estrai_stringhe')) {
    function mee_lang_elementor_css_estrai_stringhe($css) {
        return mee_lang_elementor_css_estrai_stringhe_visibili($css);
    }
}
if (! function_exists('mee_lang_elementor_estrai_stringhe_visibili')) {
    function mee_lang_elementor_estrai_stringhe_visibili($css) {
        return mee_lang_elementor_css_estrai_stringhe_visibili($css);
    }
}
if (! function_exists('mee_lang_estrai_stringhe_visibili_elementor_css')) {
    function mee_lang_estrai_stringhe_visibili_elementor_css($css) {
        return mee_lang_elementor_css_estrai_stringhe_visibili($css);
    }
}
if (! function_exists('mee_lang_elementor_css_traduci')) {
    function mee_lang_elementor_css_traduci($css, $da, $a) {
        return mee_lang_elementor_css_traduci_css($css, $da, $a);
    }
}
if (! function_exists('mee_lang_traduci_elementor_css')) {
    function mee_lang_traduci_elementor_css($css, $da, $a) {
        return mee_lang_elementor_css_traduci_css($css, $da, $a);
    }
}
if (! function_exists('mee_lang_elementor_css_traduci_stringhe')) {
    function mee_lang_elementor_css_traduci_stringhe($css, $da, $a) {
        return mee_lang_elementor_css_traduci_css($css, $da, $a);
    }
}
if (! function_exists('mee_lang_elementor_css_personalizzati')) {
    function mee_lang_elementor_css_personalizzati($css, $da = '', $a = '') {
        if ($da === '' || $a === '') {
            return mee_lang_elementor_css_estrai_stringhe_visibili($css);
        }
        return mee_lang_elementor_css_traduci_css($css, $da, $a);
    }
}
if (! function_exists('mee_lang_traduci_elementor_page_settings')) {
    function mee_lang_traduci_elementor_page_settings($impostazioni, $da, $a) {
        return mee_lang_elementor_page_settings_traduci($impostazioni, $da, $a);
    }
}
if (! function_exists('mee_lang_elementor_css_traduci_post_alias')) {
    function mee_lang_elementor_css_traduci_post_alias($post_id, $da = '', $a = '') {
        return mee_lang_elementor_css_traduci_post($post_id, $da, $a);
    }
}
if (! function_exists('mee_lang_traduci_post_elementor_css')) {
    function mee_lang_traduci_post_elementor_css($post_id, $da = '', $a = '') {
        return mee_lang_elementor_css_traduci_post($post_id, $da, $a);
    }
}
```