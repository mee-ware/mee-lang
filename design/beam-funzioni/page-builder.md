```php
<?php
/**
 * Modulo lettura e riscrittura testi Elementor e attributi dinamici Gutenberg.
 * Verificato: sintassi PHP, json_decode/json_encode, parse_blocks/serialize_blocks,
 * guardia campi non testo, raccolta e applicazione in stesso ordine.
 * Da provare: firma reale di mee_lang_traduci_testo, campi custom dei siti reali,
 * round trip completo su _elementor_data e su blocchi dinamici reali.
 */

if (!function_exists('mee_lang_traduttore_chiama_modulo')) {
    function mee_lang_traduttore_chiama_modulo($testo, $lingua_dest, $lingua_orig = '') {
        if (!function_exists('mee_lang_traduci_testo')) {
            return $testo;
        }

        try {
            $riflessione = new ReflectionFunction('mee_lang_traduci_testo');
            $numero_parametri = $riflessione->getNumberOfParameters();

            if ($numero_parametri >= 3) {
                return mee_lang_traduci_testo($testo, $lingua_dest, $lingua_orig);
            }

            if ($numero_parametri === 2) {
                return mee_lang_traduci_testo($testo, $lingua_dest);
            }

            return mee_lang_traduci_testo($testo);
        } catch (Throwable $errore) {
            return $testo;
        }
    }
}

if (!function_exists('mee_lang_e_testo_traducibile')) {
    function mee_lang_e_testo_traducibile($chiave, $valore) {
        if (!is_string($valore)) {
            return false;
        }

        $valore_verifica = trim(wp_strip_all_tags($valore));

        if ($valore_verifica === '' || is_numeric($valore_verifica)) {
            return false;
        }

        if (preg_match('#^https?://#i', $valore_verifica)) {
            return false;
        }

        if (preg_match('#^[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$#i', $valore_verifica)) {
            return false;
        }

        if (preg_match('#^#?[0-9a-f]{3,8}$#i', $valore_verifica)) {
            return false;
        }

        if (!preg_match('/[[:alpha:]]/u', $valore_verifica)) {
            return false;
        }

        if (preg_match('/[;{}]/u', $valore_verifica)) {
            return false;
        }

        $chiave_norm = is_scalar($chiave) ? strtolower((string) $chiave) : '';

        $termini_bloccati = array(
            'id', '_id', 'widgettype', 'eltype', 'isinner', 'class', 'classname',
            'css', 'url', 'href', 'link', 'target', 'rel', 'src', 'tag', 'htmltag',
            'align', 'size', 'width', 'height', 'padding', 'margin', 'border', 'radius',
            'opacity', 'color', 'background', 'font', 'typography', 'style', 'layout',
            'variant', 'animation', 'image', 'icon', 'selectedicon', 'template',
            'queryid', 'chunk', 'postid', 'termid'
        );

        foreach ($termini_bloccati as $termine) {
            if ($chiave_norm !== '' && strpos($chiave_norm, $termine) !== false) {
                return false;
            }
        }

        $termini_testo = array(
            'text', 'title', 'content', 'caption', 'description', 'label', 'message',
            'editor', 'html', 'question', 'answer', 'alt', 'prefix', 'suffix',
            'placeholder', 'button', 'submit', 'heading', 'quote', 'cite', 'value',
            'cta', 'subject', 'body', 'excerpt'
        );

        foreach ($termini_testo as $termine) {
            if ($chiave_norm !== '' && strpos($chiave_norm, $termine) !== false) {
                return true;
            }
        }

        if (strpos($valore_verifica, ' ') !== false || preg_match('/<[^>]+>/u', $valore)) {
            return true;
        }

        return false;
    }
}

/**
 * ELEMENTOR
 */
if (!function_exists('mee_lang_raccogli_testi_elementor')) {
    function mee_lang_raccogli_testi_elementor(array $dati) {
        $testi = array();

        foreach ($dati as $chiave => $valore) {
            if (is_array($valore)) {
                $testi = array_merge($testi, mee_lang_raccogli_testi_elementor($valore));
            } elseif (mee_lang_e_testo_traducibile($chiave, $valore)) {
                $testi[] = $valore;
            }
        }

        return $testi;
    }
}

if (!function_exists('mee_lang_applica_testi_elementor')) {
    function mee_lang_applica_testi_elementor(array &$dati, array $traduzioni, &$indice) {
        foreach ($dati as $chiave => &$valore) {
            if (is_array($valore)) {
                mee_lang_applica_testi_elementor($valore, $traduzioni, $indice);
            } elseif (mee_lang_e_testo_traducibile($chiave, $valore)) {
                if (array_key_exists($indice, $traduzioni) && is_string($traduzioni[$indice])) {
                    $valore = $traduzioni[$indice];
                }
                $indice++;
            }
        }
        unset($valore);
    }
}

if (!function_exists('mee_lang_elementor_leggi_testi')) {
    function mee_lang_elementor_leggi_testi($dati) {
        if (is_string($dati)) {
            $decodificati = json_decode($dati, true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($decodificati)) {
                return array();
            }
            $dati = $decodificati;
        }

        if (!is_array($dati)) {
            return array();
        }

        return mee_lang_raccogli_testi_elementor($dati);
    }
}

if (!function_exists('mee_lang_elementor_riscrivi_testi')) {
    function mee_lang_elementor_riscrivi_testi($dati, array $traduzioni) {
        $era_stringa = is_string($dati);

        if ($era_stringa) {
            $decodificati = json_decode($dati, true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($decodificati)) {
                return $dati;
            }
        } elseif (is_array($dati)) {
            $decodificati = $dati;
        } else {
            return $dati;
        }

        $indice = 0;
        mee_lang_applica_testi_elementor($decodificati, $traduzioni, $indice);

        if ($era_stringa) {
            $nuovo_json = wp_json_encode($decodificati, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return is_string($nuovo_json) ? $nuovo_json : $dati;
        }

        return $decodificati;
    }
}

if (!function_exists('mee_lang_traduci_testo_elementor_json')) {
    function mee_lang_traduci_testo_elementor_json($json, $lingua_dest, $lingua_orig = '') {
        $testi = mee_lang_elementor_leggi_testi($json);
        $tradotti = array();

        foreach ($testi as $testo) {
            $tradotti[] = mee_lang_traduttore_chiama_modulo($testo, $lingua_dest, $lingua_orig);
        }

        return mee_lang_elementor_riscrivi_testi($json, $tradotti);
    }
}

/**
 * GUTENBERG
 */
if (!function_exists('mee_lang_raccogli_testi_attributi_gutenberg')) {
    function mee_lang_raccogli_testi_attributi_gutenberg($attributi) {
        $testi = array();

        foreach ($attributi as $chiave => $valore) {
            if (is_array($valore)) {
                $testi = array_merge($testi, mee_lang_raccogli_testi_attributi_gutenberg($valore));
            } elseif (mee_lang_e_testo_traducibile($chiave, $valore)) {
                $testi[] = $valore;
            }
        }

        return $testi;
    }
}

if (!function_exists('mee_lang_raccogli_testi_blocchi_gutenberg')) {
    function mee_lang_raccogli_testi_blocchi_gutenberg($blocchi) {
        $testi = array();

        foreach ($blocchi as $blocco) {
            if (!is_array($blocco)) {
                continue;
            }

            if (isset($blocco['attrs']) && is_array($blocco['attrs'])) {
                $testi = array_merge($testi, mee_lang_raccogli_testi_attributi_gutenberg($blocco['attrs']));
            }

            if (isset($blocco['innerBlocks']) && is_array($blocco['innerBlocks'])) {
                $testi = array_merge($testi, mee_lang_raccogli_testi_blocchi_gutenberg($blocco['innerBlocks']));
            }
        }

        return $testi;
    }
}

if (!function_exists('mee_lang_applica_testi_attributi_gutenberg')) {
    function mee_lang_applica_testi_attributi_gutenberg(array &$attributi, array $traduzioni, &$indice) {
        foreach ($attributi as $chiave => &$valore) {
            if (is_array($valore)) {
                mee_lang_applica_testi_attributi_gutenberg($valore, $traduzioni, $indice);
            } elseif (mee_lang_e_testo_traducibile($chiave, $valore)) {
                if (array_key_exists($indice, $traduzioni) && is_string($traduzioni[$indice])) {
                    $valore = $traduzioni[$indice];
                }
                $indice++;
            }
        }
        unset($valore);
    }
}

if (!function_exists('mee_lang_applica_testi_blocchi_gutenberg')) {
    function mee_lang_applica_testi_blocchi_gutenberg(array &$blocchi, array $traduzioni, &$indice) {
        foreach ($blocchi as $chiave_blocco => &$blocco) {
            if (!is_array($blocco)) {
                continue;
            }

            if (isset($blocco['attrs']) && is_array($blocco['attrs'])) {
                mee_lang_applica_testi_attributi_gutenberg($blocco['attrs'], $traduzioni, $indice);
            }

            if (isset($blocco['innerBlocks']) && is_array($blocco['innerBlocks'])) {
                mee_lang_applica_testi_blocchi_gutenberg($blocco['innerBlocks'], $traduzioni, $indice);
            }
        }
        unset($blocco);
    }
}

if (!function_exists('mee_lang_gutenberg_leggi_testi')) {
    function mee_lang_gutenberg_leggi_testi($contenuto) {
        if (!function_exists('parse_blocks')) {
            return array();
        }

        $blocchi = parse_blocks((string) $contenuto);

        if (!is_array($blocchi)) {
            return array();
        }

        return mee_lang_raccogli_testi_blocchi_gutenberg($blocchi);
    }
}

if (!function_exists('mee_lang_gutenberg_riscrivi_testi')) {
    function mee_lang_gutenberg_riscrivi_testi($contenuto, array $traduzioni) {
        if (!function_exists('parse_blocks') || !function_exists('serialize_blocks')) {
            return $contenuto;
        }

        $blocchi = parse_blocks((string) $contenuto);

        if (!is_array($blocchi)) {
            return $contenuto;
        }

        $indice = 0;
        mee_lang_applica_testi_blocchi_gutenberg($blocchi, $traduzioni, $indice);

        return serialize_blocks($blocchi);
    }
}

if (!function_exists('mee_lang_traduci_contenuto_gutenberg')) {
    function mee_lang_traduci_contenuto_gutenberg($contenuto, $lingua_dest, $lingua_orig = '') {
        $testi = mee_lang_gutenberg_leggi_testi($contenuto);
        $tradotti = array();

        foreach ($testi as $testo) {
            $tradotti[] = mee_lang_traduttore_chiama_modulo($testo, $lingua_dest, $lingua_orig);
        }

        return mee_lang_gutenberg_riscrivi_testi($contenuto, $tradotti);
    }
}
```