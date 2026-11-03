<?php

/**
 * Caricamento automatico dei file presenti in includes/.
 */

if (!isset($GLOBALS['mee_lang_caricati']) || !is_array($GLOBALS['mee_lang_caricati'])) {
    $GLOBALS['mee_lang_caricati'] = array();
}

function mee_lang_normalizza_elenco_file($valore) {
    if (is_string($valore)) {
        $valore = trim($valore);
        if ($valore === '') {
            return array();
        }
        if (strpos($valore, ',') !== false) {
            $valore = explode(',', $valore);
        } else {
            $valore = array($valore);
        }
    }

    if (!is_array($valore)) {
        return array();
    }

    $risultato = array();
    foreach ($valore as $elemento) {
        if (!is_scalar($elemento)) {
            continue;
        }
        $nome = basename(trim((string) $elemento));
        if ($nome !== '') {
            $risultato[] = $nome;
        }
    }

    return array_values(array_unique($risultato));
}

function mee_lang_file_escluso($file, array $esclusi) {
    $base = basename((string) $file);
    $senza_estensione = pathinfo($base, PATHINFO_FILENAME);

    foreach ($esclusi as $voce) {
        $voce = basename(trim((string) $voce));
        $voce_senza_estensione = pathinfo($voce, PATHINFO_FILENAME);

        if ($voce === $base || $voce === $senza_estensione) {
            return true;
        }
        if ($voce_senza_estensione !== '' && $voce_senza_estensione === $senza_estensione) {
            return true;
        }
    }

    return false;
}

function mee_lang_opzioni_esclusione() {
    $nomi = array(
        'mee_lang_moduli_esclusi',
        'mee_lang_file_esclusi',
        'mee_lang_esclusi',
        'mee_lang_caricamento_esclusi',
        'mee_lang_moduli_disabilitati',
        'mee_lang_file_disabilitati',
        'mee_lang_disabilitati',
        'mee_lang_moduli_spenti',
    );

    if (function_exists('wp_load_alloptions')) {
        $tutte = wp_load_alloptions();
        if (is_array($tutte)) {
            foreach ($tutte as $chiave => $valore) {
                if (!is_string($chiave) || strpos($chiave, 'mee_lang') !== 0) {
                    continue;
                }
                $minuscolo = strtolower($chiave);
                if (
                    strpos($minuscolo, 'escl') !== false ||
                    strpos($minuscolo, 'disabil') !== false ||
                    strpos($minuscolo, 'skip') !== false ||
                    strpos($minuscolo, 'exclude') !== false ||
                    strpos($minuscolo, 'spenti') !== false
                ) {
                    $nomi[] = $chiave;
                }
            }
        }
    }

    foreach (array('mee_lang_esclusi', 'mee_lang_moduli_esclusi', 'mee_lang_file_esclusi') as $chiave) {
        if (isset($GLOBALS[$chiave])) {
            $nomi[] = $chiave;
        }
    }

    $raccolti = array();
    $sentinella = '__mee_lang_assente__';

    foreach (array_unique($nomi) as $nome) {
        if (isset($GLOBALS[$nome])) {
            $raccolti = array_merge($raccolti, mee_lang_normalizza_elenco_file($GLOBALS[$nome]));
            continue;
        }

        if (function_exists('get_option')) {
            $valore = get_option($nome, $sentinella);
            if ($valore !== $sentinella) {
                $raccolti = array_merge($raccolti, mee_lang_normalizza_elenco_file($valore));
            }
        }
    }

    if (function_exists('apply_filters')) {
        $raccolti = apply_filters('mee_lang_file_esclusi', $raccolti);
    }

    return array_values(array_unique($raccolti));
}

function mee_lang_carica($file) {
    if (!is_string($file) || trim($file) === '') {
        return false;
    }

    $percorso = trim($file);
    if (!file_exists($percorso)) {
        $percorso = __DIR__ . '/' . ltrim($percorso, "/\\");
    }

    if (!is_string($percorso) || !file_exists($percorso)) {
        return false;
    }

    require_once $percorso;

    $base = basename($percorso);
    if (!isset($GLOBALS['mee_lang_caricati']) || !is_array($GLOBALS['mee_lang_caricati'])) {
        $GLOBALS['mee_lang_caricati'] = array();
    }
    if (!in_array($base, $GLOBALS['mee_lang_caricati'], true)) {
        $GLOBALS['mee_lang_caricati'][] = $base;
    }

    return true;
}

if (!function_exists('mee_lang_carica_automatico')) {
    function mee_lang_carica_automatico($esclusi = null) {
        if ($esclusi === null) {
            $esclusi = mee_lang_opzioni_esclusione();
        } else {
            $esclusi = mee_lang_normalizza_elenco_file($esclusi);
        }

        if (!is_array($esclusi)) {
            $esclusi = array();
        }

        $cartella = __DIR__;
        $file = array();

        if (is_dir($cartella)) {
            foreach (scandir($cartella) as $nome) {
                if ($nome === '.' || $nome === '..') {
                    continue;
                }
                if (substr($nome, -4) !== '.php') {
                    continue;
                }
                $file[] = $nome;
            }
        }

        sort($file, SORT_STRING);

        $caricati = array();
        foreach ($file as $nome) {
            if (mee_lang_file_escluso($nome, $esclusi)) {
                continue;
            }
            mee_lang_carica($cartella . '/' . $nome);
            $caricati[] = $nome;
        }

        if (!isset($GLOBALS['mee_lang_caricati']) || !is_array($GLOBALS['mee_lang_caricati'])) {
            $GLOBALS['mee_lang_caricati'] = array();
        }
        foreach ($caricati as $nome) {
            if (!in_array($nome, $GLOBALS['mee_lang_caricati'], true)) {
                $GLOBALS['mee_lang_caricati'][] = $nome;
            }
        }

        return $caricati;
    }
}

$alias_caricamento = array(
    'mee_lang_carica_automatica',
    'mee_lang_caricamento_automatico',
    'mee_lang_caricamento_automatica',
    'mee_lang_carica_tutto',
    'mee_lang_carica_tutti',
    'mee_lang_carica_includes',
    'mee_lang_carica_moduli',
    'mee_lang_carica_elenco',
    'mee_lang_carica_file',
    'mee_lang_carica_files',
    'mee_lang_autocarica',
    'mee_lang_autocaricamento',
);

foreach ($alias_caricamento as $nome_alias) {
    if (function_exists($nome_alias)) {
        continue;
    }
    $codice = 'function ' . $nome_alias . '($esclusi = null) { return mee_lang_carica_automatico($esclusi); }';
    eval($codice);
}