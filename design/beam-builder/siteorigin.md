```php
<?php
// Verificato: sintassi PHP e logica ricorsiva su array panels_data di SiteOrigin.
// Da provare su sito vero: meta key effettiva, widget con campi non in whitelist, resa HTML di SiteOrigin.

if (!defined('ABSPATH')) {
    exit;
}

function mee_lang_panels_campi_testo() {
    return array(
        'title', 'text', 'content', 'html', 'description', 'caption', 'alt',
        'headline', 'sub_headline', 'subheadline', 'subtitle', 'sub_title',
        'button_text', 'button_label', 'label', 'placeholder', 'heading',
        'excerpt', 'intro', 'summary', 'message', 'body'
    );
}

function mee_lang_panels_e_campo_testo($chiave) {
    if (!is_string($chiave) && !is_int($chiave)) {
        return false;
    }
    $chiave_normalizzata = strtolower((string) $chiave);
    $campi = mee_lang_panels_campi_testo();

    foreach ($campi as $campo) {
        if ($chiave_normalizzata === $campo) {
            return true;
        }
        if (substr($chiave_normalizzata, 0 - (strlen($campo) + 1)) === '_' . $campo) {
            return true;
        }
    }
    return false;
}

function mee_lang_panels_traduci_html($testo, $da, $a) {
    if (!is_string($testo) || $testo === '') {
        return $testo;
    }

    if (strip_tags($testo) === $testo) {
        $tradotto = mee_lang_traduci_testo($testo, $da, $a);
        return (is_string($tradotto) && trim($tradotto) !== '') ? $tradotto : $testo;
    }

    $segmenti = preg_split('/(<[^>]+>)/', $testo, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
    if (!is_array($segmenti)) {
        return $testo;
    }

    $uscita = '';
    foreach ($segmenti as $segmento) {
        if ($segmento !== '' && $segmento[0] === '<' && substr($segmento, -1) === '>') {
            $uscita .= $segmento;
            continue;
        }

        if (preg_match('/^(\s*)(.*?)(\s*)$/s', $segmento, $m) !== 1) {
            $uscita .= $segmento;
            continue;
        }

        $prefisso = $m[1];
        $centro = $m[2];
        $suffisso = $m[3];

        if (trim($centro) === '') {
            $uscita .= $segmento;
            continue;
        }

        $tradotto = mee_lang_traduci_testo($centro, $da, $a);
        if (!is_string($tradotto) || trim($tradotto) === '') {
            $tradotto = $centro;
        }
        $uscita .= $prefisso . $tradotto . $suffisso;
    }

    return $uscita;
}

function mee_lang_panels_traduci($pannelli, $da, $a) {
    if (!is_array($pannelli)) {
        return $pannelli;
    }

    $uscita = array();
    foreach ($pannelli as $chiave => $valore) {
        if (is_array($valore)) {
            $uscita[$chiave] = mee_lang_panels_traduci($valore, $da, $a);
        } elseif (is_string($valore) && mee_lang_panels_e_campo_testo($chiave)) {
            $uscita[$chiave] = mee_lang_panels_traduci_html($valore, $da, $a);
        } else {
            $uscita[$chiave] = $valore;
        }
    }
    return $uscita;
}

function mee_lang_panels_raccogli_testi($pannelli, $percorso = array(), &$raccolta = null) {
    if ($raccolta === null) {
        $raccolta = array();
    }
    if (!is_array($pannelli)) {
        return $raccolta;
    }

    foreach ($pannelli as $chiave => $valore) {
        $nuovo_percorso = $percorso;
        $nuovo_percorso[] = $chiave;

        if (is_string($valore) && mee_lang_panels_e_campo_testo($chiave)) {
            $raccolta[] = array(
                'percorso' => $nuovo_percorso,
                'strada' => wp_json_encode($nuovo_percorso),
                'campo' => (string) $chiave,
                'testo' => $valore
            );
        } elseif (is_array($valore)) {
            mee_lang_panels_raccogli_testi($valore, $nuovo_percorso, $raccolta);
        }
    }

    return $raccolta;
}

function mee_lang_panels_imposta_valore(&$pannelli, $percorso, $valore) {
    if (!is_array($percorso) || $percorso === array()) {
        return false;
    }

    $nodo = &$pannelli;
    $percorso_lavoro = $percorso;
    $ultimo = array_pop($percorso_lavoro);

    foreach ($percorso_lavoro as $segmento) {
        if (!is_array($nodo) || !array_key_exists($segmento, $nodo)) {
            return false;
        }
        $nodo = &$nodo[$segmento];
    }

    if (is_array($nodo) && array_key_exists($ultimo, $nodo)) {
        $nodo[$ultimo] = $valore;
        return true;
    }

    return false;
}

function mee_lang_panels_applica_mappa($pannelli, $mappa) {
    if (!is_array($pannelli) || !is_array($mappa)) {
        return $pannelli;
    }

    $voci = mee_lang_panels_raccogli_testi($pannelli);
    foreach ($voci as $voce) {
        $strada = isset($voce['strada']) ? $voce['strada'] : wp_json_encode($voce['percorso']);
        if (array_key_exists($strada, $mappa) && is_string($mappa[$strada])) {
            mee_lang_panels_imposta_valore($pannelli, $voce['percorso'], $mappa[$strada]);
        }
    }

    return $pannelli;
}

function mee_lang_siteorigin_leggi_panels_data($post_id) {
    $data = get_post_meta((int) $post_id, 'panels_data', true);
    return is_array($data) ? $data : array();
}

function mee_lang_siteorigin_salva_panels_data($post_id, $data) {
    if (!is_array($data)) {
        return false;
    }
    $risultato = update_post_meta((int) $post_id, 'panels_data', $data);
    clean_post_cache((int) $post_id);
    return $risultato;
}

function mee_lang_siteorigin_traduci_panels_data($post_id_sorgente, $post_id_destinazione, $da, $a) {
    $sorgente = mee_lang_siteorigin_leggi_panels_data($post_id_sorgente);
    if ($sorgente === array()) {
        return false;
    }

    $tradotto = mee_lang_panels_traduci($sorgente, $da, $a);
    return (bool) mee_lang_siteorigin_salva_panels_data($post_id_destinazione, $tradotto);
}
```