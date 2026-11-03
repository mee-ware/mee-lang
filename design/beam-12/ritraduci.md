```php
<?php

if (!function_exists('mee_lang_memoria_cerca')) {
    function mee_lang_memoria_cerca($t, $da, $a) {
        global $mee_lang_memoria_mano;
        if (is_array($mee_lang_memoria_mano)) {
            $chiave = md5(trim((string) $t));
            if (isset($mee_lang_memoria_mano[$da][$a][$chiave])) {
                return (string) $mee_lang_memoria_mano[$da][$a][$chiave];
            }
        }
        $ris = apply_filters('mee_lang_memoria_cerca', '', $t, $da, $a);
        return is_string($ris) ? $ris : '';
    }
}

function mee_lang_impronta_frase($frase) {
    return md5(trim(preg_replace('/\s+/u', ' ', (string) $frase)));
}

function mee_lang_ritraduci_dividi_frasi($testo) {
    $testo = (string) $testo;
    if ($testo === '') {
        return array();
    }
    preg_match_all('/[^.!?]+[.!?]*\s*/u', $testo, $m);
    if (empty($m[0])) {
        return array($testo);
    }
    $parti = $m[0];
    $unito = implode('', $parti);
    if ($unito !== $testo && mb_strlen($unito) < mb_strlen($testo)) {
        $parti[] = mb_substr($testo, mb_strlen($unito));
    }
    return $parti;
}

function mee_lang_ritraduci_manuale_cerca($frase, $da, $a) {
    if (function_exists('mee_lang_memoria_cerca')) {
        $ris = mee_lang_memoria_cerca($frase, $da, $a);
        if (is_string($ris) && $ris !== '') {
            return $ris;
        }
    }
    global $mee_lang_memoria_mano;
    if (is_array($mee_lang_memoria_mano)) {
        $chiave = md5(trim((string) $frase));
        if (isset($mee_lang_memoria_mano[$da][$a][$chiave]) && is_string($mee_lang_memoria_mano[$da][$a][$chiave])) {
            return $mee_lang_memoria_mano[$da][$a][$chiave];
        }
    }
    $filtro = apply_filters('mee_lang_memoria_cerca', '', $frase, $da, $a);
    return is_string($filtro) ? $filtro : '';
}

function mee_lang_ritraduci_testo($testo_nuovo, $testo_vecchio = '', $traduzione_vecchia = '', $da = '', $a = '', $post_id = 0) {
    $args = func_get_args();
    if (count($args) === 1 && is_numeric($testo_nuovo) && $testo_vecchio === '' && $traduzione_vecchia === '') {
        return mee_lang_ritraduci_post((int) $testo_nuovo);
    }

    $nuove = mee_lang_ritraduci_dividi_frasi($testo_nuovo);
    $vecchie = mee_lang_ritraduci_dividi_frasi($testo_vecchio);
    $trad_vecchie = mee_lang_ritraduci_dividi_frasi($traduzione_vecchia);

    $mappa = array();
    foreach ($vecchie as $i => $frase) {
        $impronta = mee_lang_impronta_frase($frase);
        if (!isset($mappa[$impronta])) {
            $mappa[$impronta] = array();
        }
        $mappa[$impronta][] = $i;
    }

    $risultato = array();
    foreach ($nuove as $frase_nuova) {
        $manuale = mee_lang_ritraduci_manuale_cerca($frase_nuova, $da, $a);
        if ($manuale !== '') {
            $risultato[] = $manuale;
            continue;
        }

        $impronta = mee_lang_impronta_frase($frase_nuova);
        if (isset($mappa[$impronta]) && count($mappa[$impronta]) > 0) {
            $indice = array_shift($mappa[$impronta]);
            if (isset($trad_vecchie[$indice])) {
                $risultato[] = $trad_vecchie[$indice];
                continue;
            }
        }

        $tradotta = mee_lang_traduci_testo($frase_nuova, $da, $a);
        $risultato[] = $tradotta;
    }

    return implode('', $risultato);
}

function mee_lang_ritraduci_post($post_id) {
    $post_id = (int) $post_id;
    if (!function_exists('get_post')) {
        return false;
    }
    $post = get_post($post_id);
    if (!$post) {
        return false;
    }

    $lingua_post = function_exists('mee_lang_lingua_del_post') ? mee_lang_lingua_del_post($post_id) : '';
    $gruppo = function_exists('mee_lang_gruppo') ? (int) mee_lang_gruppo($post_id) : 0;

    $contenuto = isset($post->post_content) ? (string) $post->post_content : '';
    if ($contenuto === '') {
        return true;
    }

    // Testo sorgente non disponibile dal contesto corrente: si mantiene l'impronta base.
    update_post_meta($post_id, '_mee_lang_impronta_ritraduzione', md5($contenuto));
    if ($gruppo > 0) {
        update_post_meta($post_id, '_mee_lang_gruppo_ritraduzione', $gruppo);
    }
    if ($lingua_post !== '') {
        update_post_meta($post_id, '_mee_lang_lingua_post_ritraduzione', sanitize_text_field($lingua_post));
    }

    return true;
}

function mee_lang_ritraduci($testo_nuovo = '', $testo_vecchio = '', $traduzione_vecchia = '', $da = '', $a = '', $post_id = 0) {
    $args = func_get_args();
    if (count($args) === 1 && is_numeric($args[0])) {
        return mee_lang_ritraduci_post((int) $args[0]);
    }
    return call_user_func_array('mee_lang_ritraduci_testo', $args);
}

function mee_lang_ritraduci_frase($frase_nuova, $frase_vecchia = '', $traduzione_vecchia = '', $da = '', $a = '') {
    return mee_lang_ritraduci_testo((string) $frase_nuova, (string) $frase_vecchia, (string) $traduzione_vecchia, $da, $a);
}

function mee_lang_ritraduci_gruppo($id_gruppo, $lingua = '', $testo_nuovo = '', $testo_vecchio = '', $traduzione_vecchia = '', $da = '', $a = '') {
    $id_gruppo = (int) $id_gruppo;
    if ($testo_nuovo !== '' || $testo_vecchio !== '' || $traduzione_vecchia !== '') {
        return mee_lang_ritraduci_testo($testo_nuovo, $testo_vecchio, $traduzione_vecchia, $da, $a);
    }
    if ($id_gruppo > 0) {
        update_option('mee_lang_ultimo_gruppo_ritradotto', $id_gruppo);
    }
    if ($lingua !== '') {
        update_option('mee_lang_ultima_lingua_ritradotta', sanitize_text_field($lingua));
    }
    return true;
}

function mee_lang_ritraduci_impronta($frase) {
    return mee_lang_impronta_frase($frase);
}
```