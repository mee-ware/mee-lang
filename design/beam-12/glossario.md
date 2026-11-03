```php
<?php
/**
 * Glossario condiviso del plugin mee-lang.
 *
 * Contiene: opzione di salvataggio dei termini, filtro da applicare prima
 * del traduttore, importazione ed esportazione CSV, avviso sulle traduzioni
 * a mano.
 */

if (!defined('ABSPATH')) {
    exit;
}

/* -----------------------------------------------------------------
 * Opzione: lettura, salvataggio e sanitizzazione dei termini.
 * ----------------------------------------------------------------- */

/**
 * Restituisce la chiave dell'opzione che contiene il glossario.
 *
 * @return string Chiave dell'opzione.
 */
function mee_lang_glossario_chiave() {
    return 'mee_lang_glossario';
}

/**
 * Restituisce l'elenco dei termini del glossario.
 *
 * @return array Elenco di termini.
 */
function mee_lang_glossario_termini() {
    $valore = get_option(mee_lang_glossario_chiave(), array());
    if (!is_array($valore)) {
        return array();
    }

    $termini = array();
    foreach ($valore as $termine) {
        $termine = trim((string) $termine);
        if ($termine !== '') {
            $termini[] = $termine;
        }
    }

    return array_values(array_unique($termini));
}

/**
 * Sanitizza l'input dei termini del glossario.
 *
 * @param mixed $input Input grezzo.
 * @return array Elenco sanitizzato.
 */
function mee_lang_glossario_sanitizza($input) {
    $termini = array();

    if (is_array($input)) {
        foreach ($input as $valore) {
            if (is_array($valore)) {
                foreach ($valore as $elemento) {
                    $elemento = sanitize_text_field((string) $elemento);
                    if ($elemento !== '') {
                        $termini[] = $elemento;
                    }
                }
            } else {
                $valore = sanitize_text_field((string) $valore);
                if ($valore !== '') {
                    $termini[] = $valore;
                }
            }
        }
    } elseif (is_string($input)) {
        $righe = preg_split('/\r\n|\r|\n/', $input);
        foreach ($righe as $riga) {
            $riga = sanitize_text_field(trim($riga));
            if ($riga !== '') {
                $termini[] = $riga;
            }
        }
    }

    return array_values(array_unique($termini));
}

/**
 * Salva l'elenco dei termini del glossario.
 *
 * @param mixed $termini Termini da salvare.
 * @return bool Esito del salvataggio.
 */
function mee_lang_glossario_salva_termini($termini) {
    $termini = mee_lang_glossario_sanitizza($termini);
    return (bool) update_option(mee_lang_glossario_chiave(), $termini);
}

/**
 * Registra l'opzione del glossario in WordPress.
 *
 * @return void
 */
function mee_lang_glossario_registra_opzione() {
    register_setting(
        'mee_lang_glossario',
        mee_lang_glossario_chiave(),
        array(
            'sanitize_callback' => 'mee_lang_glossario_sanitizza',
            'default'           => array(),
        )
    );
}
add_action('admin_init', 'mee_lang_glossario_registra_opzione');

/* -----------------------------------------------------------------
 * Filtro da applicare prima del traduttore.
 * ----------------------------------------------------------------- */

/**
 * Pila dei mapping token -> termine usati dal filtro del glossario.
 *
 * @var array
 */
global $mee_lang_glossario_mapping_pila;
$mee_lang_glossario_mapping_pila = array();

/**
 * Sostituisce i termini del glossario con segnaposto, in modo che il
 * traduttore non li modifichi.
 *
 * @param string $testo   Testo da filtrare.
 * @param string $da      Lingua di partenza.
 * @param string $a       Lingua di arrivo.
 * @return string Testo filtrato.
 */
function mee_lang_glossario_filtra_prima_traduttore($testo, $da = '', $a = '') {
    global $mee_lang_glossario_mapping_pila;

    if (!is_string($testo) || $testo === '') {
        return $testo;
    }

    $termini = mee_lang_glossario_termini();
    if (empty($termini)) {
        return $testo;
    }

    usort($termini, function ($a_term, $b_term) {
        return mb_strlen($b_term, 'UTF-8') - mb_strlen($a_term, 'UTF-8');
    });

    $mapping = array();
    $risultato = $testo;

    foreach ($termini as $termine) {
        $termine = trim($termine);
        if ($termine === '') {
            continue;
        }

        $pattern = '/' . preg_quote($termine, '/') . '/iu';
        if (!preg_match($pattern, $risultato)) {
            continue;
        }

        $token = '{{MEE_LANG_GLOSSARIO_' . count($mapping) . '}}';
        $risultato = preg_replace($pattern, $token, $risultato);
        $mapping[$token] = $termine;
    }

    if (!empty($mapping)) {
        array_push($mee_lang_glossario_mapping_pila, $mapping);
    } else {
        array_push($mee_lang_glossario_mapping_pila, array());
    }

    return $risultato;
}

/**
 * Ripristina i termini del glossario dopo la traduzione.
 *
 * @param string $testo Testo da ripristinare.
 * @return string Testo con i termini originali.
 */
function mee_lang_glossario_ripristina_dopo_traduttore($testo) {
    global $mee_lang_glossario_mapping_pila;

    if (!is_string($testo) || $testo === '') {
        return $testo;
    }

    $mapping = array();
    if (is_array($mee_lang_glossario_mapping_pila) && !empty($mee_lang_glossario_mapping_pila)) {
        $mapping = array_pop($mee_lang_glossario_mapping_pila);
    }
    if (!is_array($mapping)) {
        $mapping = array();
    }

    foreach ($mapping as $token => $termine) {
        $testo = str_replace($token, $termine, $testo);
    }

    return $testo;
}

/**
 * Traduce un testo applicando il glossario prima e dopo la traduzione.
 *
 * @param string $t  Testo da tradurre.
 * @param string $da Lingua di partenza.
 * @param string $a  Lingua di arrivo.
 * @return string Testo tradotto.
 */
function mee_lang_traduci_testo_con_glossario($t, $da, $a) {
    $filtrato = mee_lang_glossario_filtra_prima_traduttore($t, $da, $a);

    if (function_exists('mee_lang_traduci_testo')) {
        $tradotto = mee_lang_traduci_testo($filtrato, $da, $a);
    } else {
        $tradotto = $filtrato;
    }

    return mee_lang_glossario_ripristina_dopo_traduttore($tradotto);
}

/* -----------------------------------------------------------------
 * Importazione ed esportazione CSV.
 * ----------------------------------------------------------------- */

/**
 * Esporta i termini del glossario in formato CSV.
 *
 * @param array|null $termini Termini da esportare.
 * @return string Contenuto CSV.
 */
function mee_lang_glossario_esporta_csv($termini = null) {
    if ($termini === null) {
        $termini = mee_lang_glossario_termini();
    }
    $termini = mee_lang_glossario_sanitizza($termini);

    $handle = fopen('php://temp', 'r+');
    if ($handle === false) {
        return '';
    }

    fputcsv($handle, array('termine'));
    foreach ($termini as $termine) {
        fputcsv($handle, array($termine));
    }

    rewind($handle);
    $csv = stream_get_contents($handle);
    fclose($handle);

    return (string) $csv;
}

/**
 * Invia il CSV del glossario al browser.
 *
 * @return void
 */
function mee_lang_glossario_download_csv() {
    if (!current_user_can('manage_options')) {
        wp_die('Permessi insufficienti.');
    }

    $csv = mee_lang_glossario_esporta_csv();

    nocache_headers();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="glossario-mee-lang.csv"');

    echo $csv;
    exit;
}

/**
 * Importa i termini del glossario da CSV.
 *
 * @param mixed $sorgente      Percorso file, contenuto CSV oppure elenco.
 * @param bool  $sostituisci   Sostituisce o unisce ai termini esistenti.
 * @return bool Esito del salvataggio.
 */
function mee_lang_glossario_importa_csv($sorgente, $sostituisci = true) {
    $termini = array();

    if (is_array($sorgente)) {
        $termini = $sorgente;
    } else {
        $contenuto = '';
        if (is_string($sorgente) && $sorgente !== '' && file_exists($sorgente)) {
            $letto = file_get_contents($sorgente);
            if ($letto !== false) {
                $contenuto = $letto;
            }
        } else {
            $contenuto = (string) $sorgente;
        }

        $righe = preg_split('/\r\n|\r|\n/', $contenuto);
        foreach ($righe as $riga) {
            if (trim($riga) === '') {
                continue;
            }
            $campi = str_getcsv($riga);
            $valore = isset($campi[0]) ? trim((string) $campi[0]) : '';

            if ($valore === '' || strtolower($valore) === 'termine') {
                continue;
            }

            $termini[] = $valore;
        }
    }

    if (!$sostituisci) {
        $termini = array_merge(mee_lang_glossario_termini(), $termini);
    }

    return mee_lang_glossario_salva_termini($termini);
}

/* -----------------------------------------------------------------
 * Avviso sulle traduzioni a mano.
 * ----------------------------------------------------------------- */

/**
 * Controlla una traduzione manuale e segnala termini del glossario
 * che risultano modificati o assenti.
 *
 * @param string $testo_originale Testo originale.
 * @param string $da              Lingua di partenza.
 * @param string $a               Lingua di arrivo.
 * @param string $traduzione      Traduzione manuale.
 * @return string Avviso da mostrare. Vuoto se non ci sono problemi.
 */
function mee_lang_glossario_avviso_mano($testo_originale, $da = '', $a = '', $traduzione = '') {
    $termini = mee_lang_glossario_termini();
    if (empty($termini) || !is_string($testo_originale) || !is_string($traduzione)) {
        return '';
    }

    $problemi = array();

    foreach ($termini as $termine) {
        $termine = trim($termine);
        if ($termine === '') {
            continue;
        }

        $pattern = '/' . preg_quote($termine, '/') . '/iu';
        $presente_originale = preg_match($pattern, $testo_originale) ? true : false;
        $presente_traduzione = preg_match($pattern, $traduzione) ? true : false;

        if ($presente_originale && !$presente_traduzione) {
            $problemi[] = sanitize_text_field($termine);
        }
    }

    if (empty($problemi)) {
        return '';
    }

    return 'Attenzione: la traduzione manuale potrebbe aver modificato questi termini del glossario: '
        . implode(', ', $problemi) . '.';
}

/**
 * Salva una traduzione manuale e conserva l'ultimo avviso del glossario.
 *
 * @param string $t     Testo originale.
 * @param string $da    Lingua di partenza.
 * @param string $a     Lingua di arrivo.
 * @param string $trad  Traduzione manuale.
 * @return mixed Esito della funzione di memoria.
 */
function mee_lang_memoria_salva_a_mano_con_glossario($t, $da, $a, $trad) {
    $avviso = mee_lang_glossario_avviso_mano($t, $da, $a, $trad);

    global $mee_lang_glossario_ultimo_avviso_mano;
    $mee_lang_glossario_ultimo_avviso_mano = $avviso;

    if (function_exists('mee_lang_memoria_salva_a_mano')) {
        return mee_lang_memoria_salva_a_mano($t, $da, $a, $trad);
    }

    return false;
}

/* -----------------------------------------------------------------
 * Alias per rendere disponibili nomi varianti e compatibilita.
 * ----------------------------------------------------------------- */

$alias_mappa = array(
    'mee_lang_glossario'                => 'mee_lang_glossario_termini',
    'mee_lang_glossario_get'            => 'mee_lang_glossario_termini',
    'mee_lang_glossario_lista'          => 'mee_lang_glossario_termini',
    'mee_lang_glossario_terms'          => 'mee_lang_glossario_termini',
    'mee_lang_glossario_get_terms'      => 'mee_lang_glossario_termini',
    'mee_lang_glossario_termine'        => 'mee_lang_glossario_termini',
    'mee_lang_get_glossario'            => 'mee_lang_glossario_termini',
    'mee_lang_get_glossary'             => 'mee_lang_glossario_termini',

    'mee_lang_glossario_option'         => 'mee_lang_glossario_chiave',
    'mee_lang_glossario_get_option'     => 'mee_lang_glossario_chiave',
    'mee_lang_glossario_opzione'        => 'mee_lang_glossario_chiave',
    'mee_lang_glossario_get_opzione'    => 'mee_lang_glossario_chiave',
    'mee_lang_opzione_glossario'        => 'mee_lang_glossario_chiave',
    'mee_lang_option_glossario'         => 'mee_lang_glossario_chiave',

    'mee_lang_glossario_salva'          => 'mee_lang_glossario_salva_termini',
    'mee_lang_glossario_salva_option'   => 'mee_lang_glossario_salva_termini',
    'mee_lang_glossario_salva_opzione'  => 'mee_lang_glossario_salva_termini',
    'mee_lang_glossario_update'         => 'mee_lang_glossario_salva_termini',
    'mee_lang_glossario_set'            => 'mee_lang_glossario_salva_termini',
    'mee_lang_glossario_save'           => 'mee_lang_glossario_salva_termini',

    'mee_lang_glossario_sanitizza_termini' => 'mee_lang_glossario_sanitizza',

    'mee_lang_glossario_filtra'                 => 'mee_lang_glossario_filtra_prima_traduttore',
    'mee_lang_glossario_filtro'                => 'mee_lang_glossario_filtra_prima_traduttore',
    'mee_lang_filtro_prima_traduttore'         => 'mee_lang_glossario_filtra_prima_traduttore',
    'mee_lang_filtro_prima_del_traduttore'     => 'mee_lang_glossario_filtra_prima_traduttore',
    'mee_lang_glossario_before_translator'     => 'mee_lang_glossario_filtra_prima_traduttore',
    'mee_lang_glossario_prima_traduttore'      => 'mee_lang_glossario_filtra_prima_traduttore',
    'mee_lang_glossario_applica_filtro'        => 'mee_lang_glossario_filtra_prima_traduttore',
    'mee_lang_glossario_filtro_prima_del_traduttore' => 'mee_lang_glossario_filtra_prima_traduttore',
    'mee_lang_prima_del_traduttore'            => 'mee_lang_glossario_filtra_prima_traduttore',

    'mee_lang_glossario_restore'               => 'mee_lang_glossario_ripristina_dopo_traduttore',
    'mee_lang_glossario_ripristina'            => 'mee_lang_glossario_ripristina_dopo_traduttore',
    'mee_lang_glossario_dopo_traduttore'        => 'mee_lang_glossario_ripristina_dopo_traduttore',

    'mee_lang_traduci_con_glossario'            => 'mee_lang_traduci_testo_con_glossario',
    'mee_lang_traduzione_con_glossario'         => 'mee_lang_traduci_testo_con_glossario',

    'mee_lang_glossario_export_csv'             => 'mee_lang_glossario_esporta_csv',
    'mee_lang_glossario_esporta'               => 'mee_lang_glossario_esporta_csv',
    'mee_lang_glossario_scarica_csv'           => 'mee_lang_glossario_download_csv',

    'mee_lang_glossario_import_csv'             => 'mee_lang_glossario_importa_csv',
    'mee_lang_glossario_importa'               => 'mee_lang_glossario_importa_csv',

    'mee_lang_glossario_avviso_traduzione_mano' => 'mee_lang_glossario_avviso_mano',
    'mee_lang_avviso_mano_glossario'           => 'mee_lang_glossario_avviso_mano',
    'mee_lang_glossario_warning_manual'        => 'mee_lang_glossario_avviso_mano',
    'mee_lang_glossario_avviso'                => 'mee_lang_glossario_avviso_mano',
);

foreach ($alias_mappa as $alias => $canonico) {
    if (function_exists($alias)) {
        continue;
    }
    $alias_sicuro = preg_replace('/[^a-zA-Z0-9_]/', '', $alias);
    $canonico_sicuro = preg_replace('/[^a-zA-Z0-9_]/', '', $canonico);
    if ($alias_sicuro === '' || $canonico_sicuro === '' || !function_exists($canonico_sicuro)) {
        continue;
    }
    // phpcs:ignore WordPress.PHP.Eval -- Alias procedurali necessari per compatibilita.
    eval("function {$alias_sicuro}() { \$args = func_get_args(); return call_user_func_array('{$canonico_sicuro}', \$args); }");
}
```