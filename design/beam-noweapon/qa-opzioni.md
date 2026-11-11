```php
<?php
/**
 * Modulo traduzione opzioni tema Newspaper (option td_options).
 * Lista di chiavi di testo, guardie sui valori e funzioni di ripristino.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!defined('MEE_LANG_TD_OPTIONS_STORAGE')) {
    define('MEE_LANG_TD_OPTIONS_STORAGE', 'mee_lang_td_options_translations');
}
if (!defined('MEE_LANG_TD_OPTIONS_ORIGINAL')) {
    define('MEE_LANG_TD_OPTIONS_ORIGINAL', 'mee_lang_td_options_originale');
}
if (!defined('MEE_LANG_TD_OPTIONS_KEY')) {
    define('MEE_LANG_TD_OPTIONS_KEY', 'td_options');
}

/**
 * Lingua corrente, con fallback ai meccanismi disponibili.
 */
function mee_lang_td_opzioni_lingua_corrente() {
    if (function_exists('mee_lang_get_current_language')) {
        $lingua = mee_lang_get_current_language();
        if (is_string($lingua) && $lingua !== '') {
            return $lingua;
        }
    }
    if (defined('ICL_LANGUAGE_CODE') && ICL_LANGUAGE_CODE) {
        return (string) ICL_LANGUAGE_CODE;
    }
    if (function_exists('pll_current_language')) {
        $lingua = pll_current_language();
        if (is_string($lingua) && $lingua !== '') {
            return $lingua;
        }
    }
    return (string) get_locale();
}

/**
 * Lingua predefinita, con fallback.
 */
function mee_lang_td_opzioni_lingua_predefinita() {
    if (function_exists('mee_lang_get_default_language')) {
        $lingua = mee_lang_get_default_language();
        if (is_string($lingua) && $lingua !== '') {
            return $lingua;
        }
    }
    if (defined('ICL_DEFAULT_LANGUAGE') && ICL_DEFAULT_LANGUAGE) {
        return (string) ICL_DEFAULT_LANGUAGE;
    }
    return 'it';
}

/**
 * Lista nota di chiavi di testo dentro td_options.
 * Usare percorso con punto per valori annidati.
 */
function mee_lang_td_opzioni_chiavi_testo() {
    return array(
        'tds_footer_copyright',
        'tds_top_menu_text',
        'tds_header_text',
        'tds_tagline',
        'tds_404_title',
        'tds_404_subtitle',
        'tds_search_title',
        'tds_search_subtitle',
        'tds_paywall_text',
        'tds_mobile_menu_text',
        'tds_logo_alt',
        'tds_mobile_logo_alt',
        'tds_footer_logo_alt',
        'tds_top_bar_text',
        'tds_header_label',
        'tds_footer_label',
        'tds_button_text',
        'tds_submit_text',
        'tds_placeholder_text',
    );
}

/**
 * Guardia sul valore: deve essere una stringa testuale traducibile.
 */
function mee_lang_td_opzioni_guardia_valore($chiave, $valore) {
    if (!is_string($valore)) {
        return false;
    }
    $valore = trim($valore);
    if ($valore === '') {
        return false;
    }
    if (filter_var($valore, FILTER_VALIDATE_URL) || filter_var($valore, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    if (preg_match('/^#[0-9a-fA-F]{3,8}$/', $valore)) {
        return false;
    }
    if (is_numeric($valore)) {
        return false;
    }
    if (!preg_match('/\p{L}/u', $valore)) {
        return false;
    }

    $chiave_bassa = strtolower((string) $chiave);
    $bloccate = array('url', 'link', 'href', 'src', 'image', 'img', 'color', 'colour', 'hex', 'token', 'class', 'style', 'cookie');
    foreach ($bloccate as $parola) {
        if (strpos($chiave_bassa, $parola) !== false) {
            return false;
        }
    }

    return true;
}

/**
 * Indica se una chiave e' plausibilmente un testo visibile.
 */
function mee_lang_td_opzioni_chiave_consentita($chiave, $percorso) {
    $note = mee_lang_td_opzioni_chiavi_testo();
    if (in_array($percorso, $note, true) || in_array((string) $chiave, $note, true)) {
        return true;
    }

    $chiave_bassa = strtolower((string) $chiave);
    $indicatori = array('title', 'text', 'label', 'caption', 'copyright', 'placeholder', 'message', 'description', 'content', 'button', 'submit', 'alt', 'notice');
    foreach ($indicatori as $indicatore) {
        if (strpos($chiave_bassa, $indicatore) !== false) {
            return true;
        }
    }

    return false;
}

/**
 * Verifica se un array contiene solo stringhe.
 */
function mee_lang_td_opzioni_array_di_stringhe($valore) {
    if (!is_array($valore) || empty($valore)) {
        return false;
    }
    foreach ($valore as $elemento) {
        if (!is_string($elemento)) {
            return false;
        }
    }
    return true;
}

/**
 * Lettura di un valore tramite percorso con punto.
 */
function mee_lang_td_opzioni_leggi_percorso($array, $percorso) {
    if (!is_array($array)) {
        return null;
    }
    $segmenti = explode('.', (string) $percorso);
    $corrente = $array;
    foreach ($segmenti as $segmento) {
        if (!is_array($corrente) || !array_key_exists($segmento, $corrente)) {
            return null;
        }
        $corrente = $corrente[$segmento];
    }
    return $corrente;
}

/**
 * Verifica esistenza di un percorso.
 */
function mee_lang_td_opzioni_percorso_esiste($array, $percorso) {
    if (!is_array($array)) {
        return false;
    }
    $segmenti = explode('.', (string) $percorso);
    $corrente = $array;
    foreach ($segmenti as $segmento) {
        if (!is_array($corrente) || !array_key_exists($segmento, $corrente)) {
            return false;
        }
        $corrente = $corrente[$segmento];
    }
    return true;
}

/**
 * Scrittura di un valore tramite percorso con punto.
 */
function mee_lang_td_opzioni_scrivi_percorso(&$array, $percorso, $valore) {
    if (!is_array($array)) {
        return false;
    }
    $segmenti = explode('.', (string) $percorso);
    $ultimo = array_pop($segmenti);
    $corrente = &$array;
    foreach ($segmenti as $segmento) {
        if (!isset($corrente[$segmento]) || !is_array($corrente[$segmento])) {
            $corrente[$segmento] = array();
        }
        $corrente = &$corrente[$segmento];
    }
    $corrente[$ultimo] = $valore;
    return true;
}

/**
 * Scoperta dei testi traducibili dentro td_options.
 */
function mee_lang_td_opzioni_scopri_testi($opzioni, $prefisso = '') {
    $risultato = array();
    if (!is_array($opzioni)) {
        return $risultato;
    }

    foreach ($opzioni as $chiave => $valore) {
        $percorso = ($prefisso === '') ? (string) $chiave : $prefisso . '.' . $chiave;

        if (is_array($valore)) {
            if (mee_lang_td_opzioni_array_di_stringhe($valore)) {
                foreach ($valore as $indice => $stringa) {
                    if (mee_lang_td_opzioni_guardia_valore($chiave, $stringa)) {
                        $risultato[$percorso . '.' . $indice] = $stringa;
                    }
                }
            } else {
                $trovati = mee_lang_td_opzioni_scopri_testi($valore, $percorso);
                foreach ($trovati as $p => $v) {
                    $risultato[$p] = $v;
                }
            }
        } elseif (mee_lang_td_opzioni_guardia_valore($chiave, $valore)) {
            if (mee_lang_td_opzioni_chiave_consentita($chiave, $percorso)) {
                $risultato[$percorso] = $valore;
            }
        }
    }

    return $risultato;
}

/**
 * Carica la mappa delle traduzioni per una lingua.
 */
function mee_lang_td_opzioni_carica_traduzioni($lingua = null) {
    if ($lingua === null) {
        $lingua = mee_lang_td_opzioni_lingua_corrente();
    }
    $tutte = get_option(MEE_LANG_TD_OPTIONS_STORAGE, array());
    if (!is_array($tutte)) {
        return array();
    }
    if (!isset($tutte[$lingua]) || !is_array($tutte[$lingua])) {
        return array();
    }
    return $tutte[$lingua];
}

/**
 * Salva la mappa delle traduzioni per una lingua.
 */
function mee_lang_td_opzioni_salva_traduzioni($lingua, $mappa) {
    if (!is_string($lingua) || $lingua === '') {
        return false;
    }
    $tutte = get_option(MEE_LANG_TD_OPTIONS_STORAGE, array());
    if (!is_array($tutte)) {
        $tutte = array();
    }
    $tutte[$lingua] = is_array($mappa) ? $mappa : array();
    return (bool) update_option(MEE_LANG_TD_OPTIONS_STORAGE, $tutte, false);
}

/**
 * Registra i testi trovati nel sistema traduzioni, se disponibile.
 */
function mee_lang_td_opzioni_registra_testi() {
    $opzioni = get_option(MEE_LANG_TD_OPTIONS_KEY, array());
    if (!is_array($opzioni)) {
        return false;
    }

    $testi = mee_lang_td_opzioni_scopri_testi($opzioni);
    $lingua_predefinita = mee_lang_td_opzioni_lingua_predefinita();

    foreach ($testi as $percorso => $valore) {
        if (function_exists('mee_lang_registra_stringa')) {
            mee_lang_registra_stringa('tema-newspaper-opzioni', (string) $percorso, (string) $valore, $lingua_predefinita);
        }
    }

    return true;
}

/**
 * Applica le traduzioni a una copia delle opzioni.
 */
function mee_lang_td_opzioni_applica_traduzione($opzioni, $lingua = null) {
    if (!is_array($opzioni)) {
        return $opzioni;
    }
    if ($lingua === null) {
        $lingua = mee_lang_td_opzioni_lingua_corrente();
    }
    $predefinita = mee_lang_td_opzioni_lingua_predefinita();
    if ($lingua === $predefinita) {
        return $opzioni;
    }

    $traduzioni = mee_lang_td_opzioni_carica_traduzioni($lingua);
    if (empty($traduzioni) || !is_array($traduzioni)) {
        return $opzioni;
    }

    $copia = $opzioni;
    foreach ($traduzioni as $percorso => $valore) {
        if ($valore === null || $valore === '') {
            continue;
        }
        if (!mee_lang_td_opzioni_percorso_esiste($copia, $percorso)) {
            continue;
        }
        mee_lang_td_opzioni_scrivi_percorso($copia, $percorso, $valore);
    }

    return $copia;
}

/**
 * Backup dell'originale, se non gia' presente.
 */
function mee_lang_td_opzioni_backup_originale() {
    $esistente = get_option(MEE_LANG_TD_OPTIONS_ORIGINAL, null);
    if ($esistente === null || $esistente === false) {
        $originale = get_option(MEE_LANG_TD_OPTIONS_KEY, array());
        update_option(MEE_LANG_TD_OPTIONS_ORIGINAL, $originale, false);
        return true;
    }
    return false;
}

/**
 * Filtro su option_td_options.
 */
function mee_lang_td_opzioni_filtro_option($valore) {
    if (!is_array($valore)) {
        return $valore;
    }
    if (is_admin() && !wp_doing_ajax()) {
        return $valore;
    }

    static $in_corso = false;
    if ($in_corso) {
        return $valore;
    }
    $in_corso = true;

    $lingua = mee_lang_td_opzioni_lingua_corrente();
    $risultato = mee_lang_td_opzioni_applica_traduzione($valore, $lingua);

    $in_corso = false;
    return $risultato;
}
add_filter('option_' . MEE_LANG_TD_OPTIONS_KEY, 'mee_lang_td_opzioni_filtro_option', 10, 1);

/**
 * Gestione aggiornamento option td_options.
 */
function mee_lang_td_opzioni_gestisci_aggiornamento($opzione, $vecchio, $nuovo) {
    if ($opzione !== MEE_LANG_TD_OPTIONS_KEY) {
        return;
    }
    mee_lang_td_opzioni_backup_originale();
    mee_lang_td_opzioni_registra_testi();
}
add_action('updated_option', 'mee_lang_td_opzioni_gestisci_aggiornamento', 10, 3);
add_action('added_option', 'mee_lang_td_opzioni_gestisci_aggiornamento', 10, 3);

/**
 * Ripristino delle traduzioni di una lingua.
 * Se lingua e' null rimuove tutte le traduzioni del modulo.
 */
function mee_lang_td_opzioni_ripristina_traduzioni($lingua = null) {
    if ($lingua === null) {
        delete_option(MEE_LANG_TD_OPTIONS_STORAGE);
        return true;
    }
    $tutte = get_option(MEE_LANG_TD_OPTIONS_STORAGE, array());
    if (!is_array($tutte)) {
        $tutte = array();
    }
    if (isset($tutte[$lingua])) {
        unset($tutte[$lingua]);
        update_option(MEE_LANG_TD_OPTIONS_STORAGE, $tutte, false);
    }
    return true;
}

/**
 * Ripristino dell'originale td_options dal backup.
 */
function mee_lang_td_opzioni_ripristina_originale() {
    $backup = get_option(MEE_LANG_TD_OPTIONS_ORIGINAL, null);
    if (is_array($backup)) {
        return (bool) update_option(MEE_LANG_TD_OPTIONS_KEY, $backup);
    }
    return false;
}

/**
 * Ripristino completo: traduzioni + originale.
 */
function mee_lang_td_opzioni_ripristina($lingua = null) {
    mee_lang_td_opzioni_ripristina_traduzioni($lingua);
    if ($lingua === null) {
        mee_lang_td_opzioni_ripristina_originale();
    }
    return true;
}
```