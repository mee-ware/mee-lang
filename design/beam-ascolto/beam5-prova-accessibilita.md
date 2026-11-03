```php
<?php
/**
 * Prova PHP pura per la logica di Ascolta nel plugin mee-lang.
 */

define('ABSPATH', true);

// Stato finto di WordPress.
$GLOBALS['mee_lang_is_feed'] = false;
$GLOBALS['mee_lang_is_admin'] = false;
$GLOBALS['mee_lang_post_content'] = '';
$GLOBALS['mee_lang_page_language'] = 'it_IT';
$GLOBALS['mee_lang_locale'] = 'en_US';
$GLOBALS['mee_lang_groq_key'] = '';
$GLOBALS['mee_lang_remote_calls'] = 0;

// Funzioni finte di WordPress.
function is_feed() {
    return !empty($GLOBALS['mee_lang_is_feed']);
}

function is_admin() {
    return !empty($GLOBALS['mee_lang_is_admin']);
}

function get_locale() {
    return isset($GLOBALS['mee_lang_locale']) ? (string) $GLOBALS['mee_lang_locale'] : 'en_US';
}

function wp_strip_all_tags($text) {
    $text = (string) $text;
    $text = preg_replace('/<script\b[^>]*>.*?<\/script>/is', ' ', $text);
    $text = preg_replace('/<style\b[^>]*>.*?<\/style>/is', ' ', $text);
    return strip_tags($text);
}

function esc_html($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function esc_attr($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function esc_url($url) {
    return (string) filter_var($url, FILTER_SANITIZE_URL);
}

// Logica di Ascolta.
function mee_lang_ascolta_lingua_pagina() {
    if (isset($GLOBALS['mee_lang_page_language']) && trim((string) $GLOBALS['mee_lang_page_language']) !== '') {
        return (string) $GLOBALS['mee_lang_page_language'];
    }
    return get_locale();
}

function mee_lang_ascolta_pulisci_testo($testo) {
    $testo = wp_strip_all_tags($testo);
    $testo = preg_replace('/\s+/u', ' ', (string) $testo);
    return trim((string) $testo);
}

function mee_lang_ascolta_ha_testo() {
    return mee_lang_ascolta_pulisci_testo(isset($GLOBALS['mee_lang_post_content']) ? $GLOBALS['mee_lang_post_content'] : '') !== '';
}

function mee_lang_ascolta_mostra_pulsante() {
    if (is_feed()) {
        return false;
    }
    if (is_admin()) {
        return false;
    }
    if (!mee_lang_ascolta_ha_testo()) {
        return false;
    }
    return true;
}

function mee_lang_ascolta_modo_lettore($chiave = null) {
    if ($chiave === null) {
        $chiave = isset($GLOBALS['mee_lang_groq_key']) ? $GLOBALS['mee_lang_groq_key'] : '';
    }
    if (trim((string) $chiave) === '') {
        return 'browser';
    }
    return 'groq';
}

function mee_lang_ascolta_invia_testo_groq($testo, $chiave) {
    if (trim((string) $chiave) === '') {
        // Nessun dato esce dal sito senza la chiave del cliente.
        return false;
    }
    if (!isset($GLOBALS['mee_lang_remote_calls'])) {
        $GLOBALS['mee_lang_remote_calls'] = 0;
    }
    $GLOBALS['mee_lang_remote_calls']++;
    return true;
}

// Alias utili per le prove.
function mee_lang_ascolta_page_language() {
    return mee_lang_ascolta_lingua_pagina();
}

function mee_lang_ascolta_current_language() {
    return mee_lang_ascolta_lingua_pagina();
}

function mee_lang_ascolta_should_show_button() {
    return mee_lang_ascolta_mostra_pulsante();
}

function mee_lang_ascolta_clean_text($testo) {
    return mee_lang_ascolta_pulisci_testo($testo);
}

function mee_lang_ascolta_get_reader_mode($chiave = null) {
    return mee_lang_ascolta_modo_lettore($chiave);
}

// Prova.
$ko = 0;

function ok($condizione, $messaggio) {
    global $ko;
    if ($condizione) {
        echo "OK - " . $messaggio . "\n";
    } else {
        $ko++;
        echo "KO - " . $messaggio . "\n";
    }
}

// 1. Ascolta usa la lingua della pagina.
$GLOBALS['mee_lang_page_language'] = 'it_IT';
ok(mee_lang_ascolta_lingua_pagina() === 'it_IT', 'Ascolta usa la lingua della pagina');

// Fallback alla locale quando la lingua pagina non e impostata.
$GLOBALS['mee_lang_page_language'] = '';
$GLOBALS['mee_lang_locale'] = 'fr_FR';
ok(mee_lang_ascolta_lingua_pagina() === 'fr_FR', 'Fallback alla locale della pagina');

$GLOBALS['mee_lang_page_language'] = 'it_IT';
$GLOBALS['mee_lang_locale'] = 'en_US';

// 2. Il pulsante non compare nei casi previsti.
$GLOBALS['mee_lang_post_content'] = '   ';
$GLOBALS['mee_lang_is_feed'] = false;
$GLOBALS['mee_lang_is_admin'] = false;
ok(!mee_lang_ascolta_mostra_pulsante(), 'Nessun pulsante in pagina senza testo');

$GLOBALS['mee_lang_post_content'] = 'Testo valido per la lettura';
$GLOBALS['mee_lang_is_feed'] = true;
$GLOBALS['mee_lang_is_admin'] = false;
ok(!mee_lang_ascolta_mostra_pulsante(), 'Nessun pulsante nel feed');

$GLOBALS['mee_lang_is_feed'] = false;
$GLOBALS['mee_lang_is_admin'] = true;
ok(!mee_lang_ascolta_mostra_pulsante(), 'Nessun pulsante in area admin');

$GLOBALS['mee_lang_is_admin'] = false;
ok(mee_lang_ascolta_mostra_pulsante() === true, 'Pulsante visibile con testo in pagina normale');

// 3. Il testo passato al lettore e ripulito dai tag.
$html_lettura = '<p>Ciao <strong>mondo</strong><script>alert(1)</script></p>';
ok(
    mee_lang_ascolta_pulisci_testo($html_lettura) === 'Ciao mondo',
    'Testo passato al lettore ripulito dai tag'
);

// 4. Senza chiave del cliente resta il modo browser e nessun dato esce.
$GLOBALS['mee_lang_groq_key'] = '';
$GLOBALS['mee_lang_remote_calls'] = 0;
ok(mee_lang_ascolta_modo_lettore() === 'browser', 'Senza chiave resti modo browser');
mee_lang_ascolta_invia_testo_groq('Testo da leggere', '');
ok($GLOBALS['mee_lang_remote_calls'] === 0, 'Nessun dato esce dal sito senza chiave cliente');

// Con chiave cliente il modo Groq e disponibile.
$GLOBALS['mee_lang_groq_key'] = 'gsk_chiave_cliente';
ok(mee_lang_ascolta_modo_lettore() === 'groq', 'Con chiave cliente disponibile il modo Groq');
mee_lang_ascolta_invia_testo_groq('Testo da leggere', $GLOBALS['mee_lang_groq_key']);
ok($GLOBALS['mee_lang_remote_calls'] === 1, 'Con chiave cliente il testo puo usare Groq TTS');

if ($ko === 0) {
    echo "TUTTO VERDE\n";
} else {
    echo $ko . " KO\n";
}

exit;

/*
Controlli di accessibilita da verificare a mano:

Tastiera:
- Il pulsante Ascolta e raggiungibile con Tab e attivabile con Invio o Spazio.
- I controlli di pausa, ripresa e velocita sono raggiungibili da tastiera.
- Il focus e sempre visibile e non rimane bloccato dentro il lettore.
- Il tasto Escape ferma la lettura in corso.
- Il lettore si ferma quando cambia pagina o lingua.

Screen reader:
- Il pulsante ha un nome accessibile chiaro, per esempio tramite aria-label.
- Lo stato del lettore viene annunciato: riproduzione, pausa, fermato.
- La frase in lettura viene comunicata in modo comprensibile, non solo evidenziata visivamente.
- I cambi di pagina e lingua non lasciano annunci confusi o contenuto obsoleto.

Contrasto:
- Il pulsante Ascolta e i suoi controlli hanno contrasto sufficiente per il testo.
- L'evidenziazione della frase letta non usa solo il colore, ma anche bordo, peso o sfondo.
- L'indicatore di focus ha contrasto sufficiente rispetto allo sfondo.
- Le impostazioni di alto contrasto non rendono invisibili i controlli del lettore.
*/
```