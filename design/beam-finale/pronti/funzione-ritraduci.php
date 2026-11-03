<?php
// Verificato: sintassi PHP procedurale, prefisso mee_lang_ritraduci_, impronta md5 per frase, storage wpdb con fallback in memoria.
// Da provare: integrazione con tabella memoria esistente e flusso completo di rifacimento su post multilingue.

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__FILE__) . '/');
}

global $mee_lang_ritraduci_ram;
if (!isset($mee_lang_ritraduci_ram) || !is_array($mee_lang_ritraduci_ram)) {
    $mee_lang_ritraduci_ram = array();
}

function mee_lang_ritraduci_assicura_tabella() {
    static $fatto = false;
    if ($fatto) {
        return;
    }
    global $wpdb;
    if (!isset($wpdb) || !is_object($wpdb)) {
        $fatto = true;
        return;
    }
    $tabella = $wpdb->prefix . 'mee_lang_memoria';
    $charset = '';
    if (isset($wpdb->get_charset_collate)) {
        $charset = $wpdb->get_charset_collate();
    }
    if ($charset === '') {
        $charset = 'DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci';
    }
    $sql = "CREATE TABLE " . $tabella . " (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        impronta varchar(64) NOT NULL DEFAULT '',
        testo longtext NOT NULL,
        da varchar(10) NOT NULL DEFAULT '',
        a varchar(10) NOT NULL DEFAULT '',
        tradotto longtext,
        a_mano tinyint(1) NOT NULL DEFAULT 0,
        quando datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
        PRIMARY KEY (id),
        KEY impronta (impronta),
        KEY lingue (da,a)
    ) " . $charset . ";";
    if (file_exists(ABSPATH . 'wp-admin/includes/upgrade.php')) {
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
    $fatto = true;
}

function mee_lang_ritraduci_storage_db() {
    global $wpdb;
    return (isset($wpdb) && is_object($wpdb));
}

function mee_lang_ritraduci_normalizza($frase) {
    $frase = trim((string)$frase);
    $frase = preg_replace('/\s+/u', ' ', $frase);
    return $frase;
}

function mee_lang_ritraduci_impronta($frase) {
    $normalizzata = mee_lang_ritraduci_normalizza($frase);
    return md5($normalizzata);
}

function mee_lang_ritraduci_segmenta($testo) {
    $testo = (string)$testo;
    if (trim($testo) === '') {
        return array();
    }
    $parti = preg_split('/(?<=[.!?])\s+/u', $testo, -1, PREG_SPLIT_NO_EMPTY);
    if (!is_array($parti)) {
        $parti = array($testo);
    }
    $frasi = array();
    foreach ($parti as $parte) {
        $pulita = mee_lang_ritraduci_normalizza($parte);
        if ($pulita !== '') {
            $frasi[] = $pulita;
        }
    }
    // Rimuove duplicati mantenendo l'ordine.
    $viste = array();
    $uniche = array();
    foreach ($frasi as $frase) {
        $impronta = mee_lang_ritraduci_impronta($frase);
        if (isset($viste[$impronta])) {
            continue;
        }
        $viste[$impronta] = true;
        $uniche[] = $frase;
    }
    return $uniche;
}

function mee_lang_ritraduci_trova_record($impronta, $frase, $da, $a) {
    global $wpdb, $mee_lang_ritraduci_ram;
    mee_lang_ritraduci_assicura_tabella();
    $da = (string)$da;
    $a = (string)$a;
    $frase = (string)$frase;
    if (mee_lang_ritraduci_storage_db()) {
        $tabella = $wpdb->prefix . 'mee_lang_memoria';
        $riga = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM " . $tabella . " WHERE impronta = %s AND da = %s AND a = %s LIMIT 1",
                $impronta,
                $da,
                $a
            ),
            ARRAY_A
        );
        if (is_array($riga)) {
            return $riga;
        }
        if ($frase !== '') {
            $riga = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT * FROM " . $tabella . " WHERE testo = %s AND da = %s AND a = %s LIMIT 1",
                    $frase,
                    $da,
                    $a
                ),
                ARRAY_A
            );
            if (is_array($riga)) {
                return $riga;
            }
        }
        return null;
    }

    if (!is_array($mee_lang_ritraduci_ram)) {
        $mee_lang_ritraduci_ram = array();
    }
    foreach ($mee_lang_ritraduci_ram as $record) {
        if (!is_array($record)) {
            continue;
        }
        if (isset($record['impronta']) && $record['impronta'] === $impronta
            && isset($record['da']) && $record['da'] === $da
            && isset($record['a']) && $record['a'] === $a) {
            return $record;
        }
    }
    foreach ($mee_lang_ritraduci_ram as $record) {
        if (!is_array($record)) {
            continue;
        }
        if (isset($record['testo']) && $record['testo'] === $frase
            && isset($record['da']) && $record['da'] === $da
            && isset($record['a']) && $record['a'] === $a) {
            return $record;
        }
    }
    return null;
}

function mee_lang_ritraduci_salva_record($frase, $impronta, $da, $a, $tradotto, $a_mano) {
    global $wpdb, $mee_lang_ritraduci_ram;
    mee_lang_ritraduci_assicura_tabella();
    $frase = (string)$frase;
    $impronta = (string)$impronta;
    $da = (string)$da;
    $a = (string)$a;
    $tradotto = (string)$tradotto;
    $a_mano = $a_mano ? 1 : 0;
    $esistente = mee_lang_ritraduci_trova_record($impronta, $frase, $da, $a);
    // Una traduzione a mano non viene mai ritoccata da un salvataggio automatico.
    if (is_array($esistente) && isset($esistente['a_mano']) && (int)$esistente['a_mano'] === 1 && $a_mano === 0) {
        return false;
    }

    if (mee_lang_ritraduci_storage_db()) {
        $tabella = $wpdb->prefix . 'mee_lang_memoria';
        if (is_array($esistente) && isset($esistente['id'])) {
            $wpdb->update(
                $tabella,
                array(
                    'impronta' => $impronta,
                    'testo' => $frase,
                    'da' => $da,
                    'a' => $a,
                    'tradotto' => $tradotto,
                    'a_mano' => $a_mano,
                    'quando' => current_time('mysql'),
                ),
                array('id' => (int)$esistente['id']),
                array('%s', '%s', '%s', '%s', '%s', '%d', '%s'),
                array('%d')
            );
            return true;
        }
        $wpdb->insert(
            $tabella,
            array(
                'impronta' => $impronta,
                'testo' => $frase,
                'da' => $da,
                'a' => $a,
                'tradotto' => $tradotto,
                'a_mano' => $a_mano,
                'quando' => current_time('mysql'),
            ),
            array('%s', '%s', '%s', '%s', '%s', '%d', '%s')
        );
        return true;
    }

    if (!is_array($mee_lang_ritraduci_ram)) {
        $mee_lang_ritraduci_ram = array();
    }
    $aggiornato = false;
    foreach ($mee_lang_ritraduci_ram as $chiave => $record) {
        if (!is_array($record)) {
            continue;
        }
        $stesso = false;
        if (isset($record['impronta']) && $record['impronta'] === $impronta
            && isset($record['da']) && $record['da'] === $da
            && isset($record['a']) && $record['a'] === $a) {
            $stesso = true;
        } elseif (isset($record['testo']) && $record['testo'] === $frase
            && isset($record['da']) && $record['da'] === $da
            && isset($record['a']) && $record['a'] === $a) {
            $stesso = true;
        }
        if ($stesso) {
            $mee_lang_ritraduci_ram[$chiave] = array(
                'impronta' => $impronta,
                'testo' => $frase,
                'da' => $da,
                'a' => $a,
                'tradotto' => $tradotto,
                'a_mano' => $a_mano,
                'quando' => date('Y-m-d H:i:s'),
            );
            $aggiornato = true;
            break;
        }
    }
    if (!$aggiornato) {
        $mee_lang_ritraduci_ram[] = array(
            'impronta' => $impronta,
            'testo' => $frase,
            'da' => $da,
            'a' => $a,
            'tradotto' => $tradotto,
            'a_mano' => $a_mano,
            'quando' => date('Y-m-d H:i:s'),
        );
    }
    return true;
}

function mee_lang_ritraduci_salva($frase, $da, $a, $tradotto, $a_mano) {
    $frase = (string)$frase;
    $impronta = mee_lang_ritraduci_impronta($frase);
    return mee_lang_ritraduci_salva_record($frase, $impronta, $da, $a, $tradotto, $a_mano);
}

function mee_lang_ritraduci_memorizza($frase, $da, $a, $tradotto, $a_mano) {
    return mee_lang_ritraduci_salva($frase, $da, $a, $tradotto, $a_mano);
}

function mee_lang_ritraduci_e_a_mano($frase, $da, $a) {
    $impronta = mee_lang_ritraduci_impronta($frase);
    $record = mee_lang_ritraduci_trova_record($impronta, $frase, $da, $a);
    if (is_array($record) && isset($record['a_mano']) && (int)$record['a_mano'] === 1) {
        return true;
    }
    return false;
}

function mee_lang_ritraduci_coda($testo, $da, $a) {
    $frasi = mee_lang_ritraduci_segmenta($testo);
    $coda = array();
    $viste = array();
    foreach ($frasi as $frase) {
        $impronta = mee_lang_ritraduci_impronta($frase);
        if (isset($viste[$impronta])) {
            continue;
        }
        $viste[$impronta] = true;
        $record = mee_lang_ritraduci_trova_record($impronta, $frase, $da, $a);
        $da_tradurre = false;
        if (!is_array($record)) {
            $da_tradurre = true;
        } elseif (isset($record['a_mano']) && (int)$record['a_mano'] === 1) {
            $da_tradurre = false;
        } else {
            $tradotto = isset($record['tradotto']) ? (string)$record['tradotto'] : '';
            if ($tradotto === '') {
                $da_tradurre = true;
            }
            // Se l'impronta salvata differisce, la frase e stata modificata.
            if (isset($record['impronta']) && $record['impronta'] !== $impronta) {
                $da_tradurre = true;
            }
        }
        if ($da_tradurre) {
            $coda[] = $frase;
        }
    }
    return array_values($coda);
}

function mee_lang_ritraduci_applica($testo, $da, $a) {
    $frasi = mee_lang_ritraduci_segmenta($testo);
    $coda = mee_lang_ritraduci_coda($testo, $da, $a);
    $traduzioni_coda = array();
    foreach ($coda as $frase) {
        $tradotta = function_exists('mee_lang_traduci_testo')
            ? mee_lang_traduci_testo($frase, $da, $a)
            : $frase;
        $traduzioni_coda[$frase] = (string)$tradotta;
        // Salvataggio automatico: non tocca le frasi a mano.
        mee_lang_ritraduci_salva($frase, $da, $a, $tradotta, false);
    }

    $parti = array();
    foreach ($frasi as $frase) {
        $impronta = mee_lang_ritraduci_impronta($frase);
        $record = mee_lang_ritraduci_trova_record($impronta, $frase, $da, $a);
        $tradotto = '';
        if (is_array($record) && isset($record['tradotto'])) {
            $tradotto = (string)$record['tradotto'];
        }
        if ($tradotto === '' && isset($traduzioni_coda[$frase])) {
            $tradotto = (string)$traduzioni_coda[$frase];
        }
        if ($tradotto === '') {
            $tradotto = $frase;
        }
        $parti[] = $tradotto;
    }
    return implode(' ', $parti);
}

function mee_lang_ritraduci_testo($testo, $da, $a) {
    return mee_lang_ritraduci_applica($testo, $da, $a);
}

function mee_lang_ritraduci_rifai($testo, $da, $a) {
    return mee_lang_ritraduci_applica($testo, $da, $a);
}

function mee_lang_ritraduci_nuove($testo, $da, $a) {
    return mee_lang_ritraduci_coda($testo, $da, $a);
}