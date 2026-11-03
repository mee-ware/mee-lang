```php
<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Modulo di traduzione per i blocchi del tema Newspaper (tagdiv).
 * Legge e traduce i testi presenti nei post meta con prefisso td_ e nelle
 * opzioni td_options, applicando guardie per evitare traduzioni inutili
 * o duplicate.
 */

/**
 * Verifica se l'ambiente e adatto alla traduzione (front-end, no cron).
 *
 * @return bool
 */
function mee_lang_newspaper_ambiente_ok() {
    if (is_admin() && !(defined('DOING_AJAX') && DOING_AJAX)) {
        return false;
    }
    if (function_exists('wp_doing_cron') && wp_doing_cron()) {
        return false;
    }
    return true;
}

/**
 * Verifica se il tema Newspaper (tagdiv) e attivo.
 *
 * @return bool
 */
function mee_lang_newspaper_tema_attivo() {
    return defined('TD_THEME_NAME') || defined('TD_THEME_VERSION') || function_exists('td_global');
}

/**
 * Restituisce le lingue sorgente e di destinazione per un post.
 *
 * @param int $id ID del post.
 * @return array|false Array con [lingua_sorgente, lingua_destinazione] o false.
 */
function mee_lang_newspaper_lingue_per_post($id) {
    $id = (int) $id;
    if ($id <= 0) {
        return false;
    }
    if (!function_exists('mee_lang_lingua_corrente') || !function_exists('mee_lang_lingua_del_post')) {
        return false;
    }
    $destinazione = mee_lang_lingua_corrente();
    $sorgente     = mee_lang_lingua_del_post($id);
    if (!is_string($sorgente) || !is_string($destinazione) || $sorgente === '' || $destinazione === '' || $sorgente === $destinazione) {
        return false;
    }
    return array($sorgente, $destinazione);
}

/**
 * Chiavi che non devono essere tradotte (ID, slug, classi, URL, ecc.).
 *
 * @param string $chiave Chiave da verificare.
 * @return bool
 */
function mee_lang_newspaper_chiave_non_traducibile($chiave) {
    $non_traducibili = array(
        'css', 'el_class', 'class', 'classes', 'id', 'block_id', 'block_name',
        'category_id', 'category_ids', 'category_slug', 'tag_slug', 'post_ids',
        'limit', 'offset', 'sort', 'order', 'ajax_pagination', 'infinite_scroll',
        'layout', 'template', 'filter', 'source', 'url', 'link', 'href', 'src',
        'image', 'img', 'attachment', 'icon', 'color', 'font', 'font_size',
        'margin', 'padding', 'width', 'height', 'css_class', 'custom_url',
    );
    return in_array(strtolower((string) $chiave), $non_traducibili, true);
}

/**
 * Verifica se una stringa e un testo traducibile.
 *
 * @param mixed $testo Valore da verificare.
 * @return bool
 */
function mee_lang_newspaper_stringa_traducibile($testo) {
    if (!is_string($testo)) {
        return false;
    }
    $testo = trim($testo);
    if ($testo === '') {
        return false;
    }
    if (preg_match('/^\d+(\.\d+)?$/', $testo)) {
        return false;
    }
    if (filter_var($testo, FILTER_VALIDATE_URL)) {
        return false;
    }
    // Scarta slug/identificatori senza spazi.
    if (preg_match('/^[a-z0-9_\-\.\/]+$/i', $testo) && strpos($testo, ' ') === false) {
        return false;
    }
    return true;
}

/**
 * Traduce ricorsivamente un valore (stringa, array o JSON serializzato).
 *
 * @param mixed  $valore       Valore da tradurre.
 * @param string $sorgente     Lingua sorgente.
 * @param string $destinazione Lingua di destinazione.
 * @param int    $gruppo       ID gruppo per la memoria.
 * @return mixed
 */
function mee_lang_newspaper_traduci_valore($valore, $sorgente, $destinazione, $gruppo) {
    if (is_string($valore)) {
        // Gestione di stringhe JSON serializzate.
        $decodificato = json_decode($valore, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decodificato)) {
            $tradotto = mee_lang_newspaper_traduci_valore($decodificato, $sorgente, $destinazione, $gruppo);
            $codificato = wp_json_encode($tradotto);
            return is_string($codificato) ? $codificato : $valore;
        }

        if (!mee_lang_newspaper_stringa_traducibile($valore)) {
            return $valore;
        }

        static $cache = array();
        $chiave_cache = md5($sorgente . '|' . $destinazione . '|' . $valore);
        if (isset($cache[$chiave_cache])) {
            return $cache[$chiave_cache];
        }

        if (!function_exists('mee_lang_traduci_testo')) {
            return $valore;
        }
        $traduzione = mee_lang_traduci_testo($valore, $sorgente, $destinazione);
        if (!is_string($traduzione) || $traduzione === '' || $traduzione === $valore) {
            $cache[$chiave_cache] = $valore;
            return $valore;
        }

        if (function_exists('mee_lang_memoria_salva_a_mano')) {
            mee_lang_memoria_salva_a_mano($valore, $sorgente, $destinazione, $traduzione);
        }

        $cache[$chiave_cache] = $traduzione;
        return $traduzione;
    }

    if (!is_array($valore)) {
        return $valore;
    }

    $risultato = array();
    foreach ($valore as $chiave => $figlio) {
        $chiave_str = is_scalar($chiave) ? (string) $chiave : '';
        if ($chiave_str !== '' && mee_lang_newspaper_chiave_non_traducibile($chiave_str)) {
            $risultato[$chiave] = $figlio;
            continue;
        }
        $risultato[$chiave] = mee_lang_newspaper_traduci_valore($figlio, $sorgente, $destinazione, $gruppo);
    }
    return $risultato;
}

/**
 * Filtro per i post meta con prefisso td_.
 *
 * @param mixed  $valore    Valore attuale (null se non ancora recuperato).
 * @param int    $object_id ID del post.
 * @param string $meta_key  Chiave meta.
 * @param bool   $single    Singolo valore.
 * @return mixed
 */
function mee_lang_newspaper_filtra_meta_td($valore, $object_id, $meta_key, $single) {
    if (!mee_lang_newspaper_ambiente_ok()) {
        return $valore;
    }
    if (!is_string($meta_key) || strpos($meta_key, 'td_') !== 0) {
        return $valore;
    }
    if ($valore !== null) {
        return $valore;
    }
    if (!function_exists('get_metadata_raw')) {
        return $valore;
    }

    $lingue = mee_lang_newspaper_lingue_per_post($object_id);
    if ($lingue === false) {
        return $valore;
    }
    list($sorgente, $destinazione) = $lingue;

    $raw = get_metadata_raw('post', $object_id, $meta_key, $single);
    if ($raw === null || $raw === false) {
        return $valore;
    }

    $gruppo = 0;
    if (function_exists('mee_lang_gruppo')) {
        $gruppo = mee_lang_gruppo($object_id);
    }

    return mee_lang_newspaper_traduci_valore($raw, $sorgente, $destinazione, $gruppo);
}

/**
 * Filtro per le opzioni td_options.
 *
 * @param mixed  $valore  Valore dell'opzione.
 * @param string $opzione Nome dell'opzione.
 * @return mixed
 */
function mee_lang_newspaper_filtra_opzioni_td($valore, $opzione) {
    if (!mee_lang_newspaper_ambiente_ok()) {
        return $valore;
    }
    if ($opzione !== 'td_options' || !is_array($valore)) {
        return $valore;
    }

    $destinazione = '';
    if (function_exists('mee_lang_lingua_corrente')) {
        $destinazione = mee_lang_lingua_corrente();
    }
    if (!is_string($destinazione) || $destinazione === '') {
        return $valore;
    }

    $sorgente = 'it';
    if (function_exists('mee_lang_lingua_predefinita')) {
        $tentativo = mee_lang_lingua_predefinita();
        if (is_string($tentativo) && $tentativo !== '') {
            $sorgente = $tentativo;
        }
    } elseif (function_exists('mee_lang_lingua_del_post')) {
        $tentativo = mee_lang_lingua_del_post(0);
        if (is_string($tentativo) && $tentativo !== '') {
            $sorgente = $tentativo;
        }
    }

    if ($sorgente === $destinazione) {
        return $valore;
    }

    return mee_lang_newspaper_traduci_valore($valore, $sorgente, $destinazione, 0);
}

add_filter('get_post_metadata', 'mee_lang_newspaper_filtra_meta_td', 10, 4);
add_filter('option_td_options', 'mee_lang_newspaper_filtra_opzioni_td', 10, 2);
```