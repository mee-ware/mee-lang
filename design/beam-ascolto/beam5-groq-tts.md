```php
<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Restituisce la chiave API Groq salvata nelle impostazioni del plugin.
 * Se non esiste, non viene inviato alcun dato verso servizi esterni.
 */
function mee_lang_ascolto_groq_chiave() {
    $chiave = get_option('mee_lang_groq_api_key', '');
    return is_string($chiave) ? trim($chiave) : '';
}

/**
 * Modello TTS Groq da usare (Orpheus o PlayAI).
 */
function mee_lang_ascolto_groq_modello() {
    $modello = sanitize_text_field((string) get_option('mee_lang_groq_modello', 'playai-tts'));
    return $modello !== '' ? $modello : 'playai-tts';
}

/**
 * Voce TTS Groq configurata dal cliente.
 */
function mee_lang_ascolto_groq_voce($lingua = '') {
    $voce = sanitize_text_field((string) get_option('mee_lang_groq_voce', 'Aaliyah-PlayAI'));
    if ($voce === '') {
        $voce = 'Aaliyah-PlayAI';
    }
    return apply_filters('mee_lang_groq_voce', $voce, $lingua);
}

/**
 * Formato audio leggero e compatibile con i browser.
 */
function mee_lang_ascolto_groq_formato() {
    $formato = strtolower(sanitize_text_field((string) get_option('mee_lang_groq_formato', 'mp3')));
    $consentiti = array('mp3', 'opus', 'aac', 'flac', 'wav', 'pcm');
    return in_array($formato, $consentiti, true) ? $formato : 'mp3';
}

/**
 * Velocita' di sintesi richiesta a Groq.
 */
function mee_lang_ascolto_groq_velocita() {
    $valore = floatval(get_option('mee_lang_groq_velocita', '1'));
    if ($valore < 0.25 || $valore > 4.0) {
        $valore = 1.0;
    }
    return $valore;
}

/**
 * Normalizza il testo prima di calcolarne l'hash e inviarlo a Groq.
 */
function mee_lang_ascolto_groq_normalizza_testo($testo) {
    $testo = wp_strip_all_tags((string) $testo);
    $testo = html_entity_decode($testo, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $testo = preg_replace('/\s+/u', ' ', $testo);
    $testo = is_string($testo) ? trim($testo) : '';
    return $testo;
}

/**
 * Restituisce la cartella di cache dentro l'area upload del sito.
 */
function mee_lang_ascolto_groq_cartella_cache() {
    $upload = wp_upload_dir();
    if (!is_array($upload) || !empty($upload['error']) || empty($upload['basedir'])) {
        return '';
    }
    $cartella = trailingslashit($upload['basedir']) . 'mee-lang/groq-cache';
    if (!file_exists($cartella)) {
        wp_mkdir_p($cartella);
    }
    if (!is_dir($cartella) || !is_writable($cartella)) {
        return '';
    }
    return $cartella;
}

/**
 * Calcola il percorso del file audio in cache in base all'hash del testo.
 */
function mee_lang_ascolto_groq_percorso_cache($testo, $lingua = '', $modello = '', $voce = '', $formato = '', $velocita = '') {
    $cartella = mee_lang_ascolto_groq_cartella_cache();
    if ($cartella === '') {
        return '';
    }
    $testo_norm = mee_lang_ascolto_groq_normalizza_testo($testo);
    if ($testo_norm === '') {
        return '';
    }
    if ($modello === '') {
        $modello = mee_lang_ascolto_groq_modello();
    }
    if ($voce === '') {
        $voce = mee_lang_ascolto_groq_voce($lingua);
    }
    if ($formato === '') {
        $formato = mee_lang_ascolto_groq_formato();
    }
    if ($velocita === '') {
        $velocita = mee_lang_ascolto_groq_velocita();
    }
    $hash = hash('sha256', $testo_norm . '|' . $lingua . '|' . $modello . '|' . $voce . '|' . $formato . '|' . $velocita);
    return $cartella . '/mee-lang-groq-' . $hash . '.' . $formato;
}

/**
 * Converte un percorso locale in un URL pubblico dell'upload.
 */
function mee_lang_ascolto_groq_url_da_percorso($percorso) {
    $upload = wp_upload_dir();
    if (!is_array($upload) || empty($upload['basedir']) || empty($upload['baseurl'])) {
        return '';
    }
    $base_dir = rtrim(str_replace('\\', '/', $upload['basedir']), '/');
    $base_url = rtrim(str_replace('\\', '/', $upload['baseurl']), '/');
    $percorso = str_replace('\\', '/', $percorso);
    if (strpos($percorso, $base_dir) !== 0) {
        return '';
    }
    $relativo = ltrim(substr($percorso, strlen($base_dir)), '/');
    if ($relativo === '') {
        return '';
    }
    $segmenti = array_map('rawurlencode', explode('/', $relativo));
    return esc_url_raw($base_url . '/' . implode('/', $segmenti));
}

/**
 * Richiede a Groq l'audio TTS, lo salva in cache e restituisce il suo URL.
 * Senza chiave cliente o in caso di errore restituisce una stringa vuota.
 */
function mee_lang_ascolto_groq_richiedi_audio($testo, $lingua = '') {
    $chiave = mee_lang_ascolto_groq_chiave();
    if ($chiave === '') {
        return '';
    }
    $testo_norm = mee_lang_ascolto_groq_normalizza_testo($testo);
    if ($testo_norm === '') {
        return '';
    }
    $lingua = sanitize_text_field((string) $lingua);
    $modello = mee_lang_ascolto_groq_modello();
    $voce = mee_lang_ascolto_groq_voce($lingua);
    $formato = mee_lang_ascolto_groq_formato();
    $velocita = mee_lang_ascolto_groq_velocita();
    $percorso = mee_lang_ascolto_groq_percorso_cache($testo, $lingua, $modello, $voce, $formato, $velocita);
    if ($percorso === '') {
        return '';
    }
    if (file_exists($percorso) && filesize($percorso) > 0) {
        return mee_lang_ascolto_groq_url_da_percorso($percorso);
    }
    $corpo = array(
        'model'           => $modello,
        'input'           => $testo_norm,
        'voice'           => $voce,
        'response_format' => $formato,
        'speed'           => $velocita,
    );
    $risposta = wp_remote_post(
        'https://api.groq.com/openai/v1/audio/speech',
        array(
            'timeout'  => 45,
            'headers'  => array(
                'Authorization' => 'Bearer ' . $chiave,
                'Content-Type'  => 'application/json',
            ),
            'body'     => wp_json_encode($corpo),
        )
    );
    if (is_wp_error($risposta)) {
        return '';
    }
    $codice = (int) wp_remote_retrieve_response_code($risposta);
    if ($codice < 200 || $codice >= 300) {
        return '';
    }
    $audio = wp_remote_retrieve_body($risposta);
    if (!is_string($audio) || $audio === '') {
        return '';
    }
    $scritto = file_put_contents($percorso, $audio, LOCK_EX);
    if ($scritto === false || $scritto === 0) {
        return '';
    }
    return mee_lang_ascolto_groq_url_da_percorso($percorso);
}

/**
 * Alias compatto usato dal JavaScript o da altri moduli del plugin.
 */
function mee_lang_ascolto_groq_audio_url($testo, $lingua = '') {
    return mee_lang_ascolto_groq_richiedi_audio($testo, $lingua);
}
```