```php
<?php
/**
 * Pannello unico delle funzioni nuove del plugin MEE Lang.
 */

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Elenco delle funzioni gestite dal pannello.
 *
 * @return array<string, array{etichetta: string, aiuto: string}>
 */
function mee_lang_funzioni_elenco() {
    return array(
        'note_culturali' => array(
            'etichetta' => __('Note culturali', 'mee-lang'),
            'aiuto'     => __('Mostra note esplicative sugli usi culturali dei termini nella lingua di destinazione.', 'mee-lang'),
        ),
        'commenti' => array(
            'etichetta' => __('Commenti', 'mee-lang'),
            'aiuto'     => __('Permette la gestione dei commenti multilingue sui contenuti tradotti.', 'mee-lang'),
        ),
        'cruscotto' => array(
            'etichetta' => __('Cruscotto', 'mee-lang'),
            'aiuto'     => __('Attiva il cruscotto di controllo dello stato delle traduzioni.', 'mee-lang'),
        ),
        'glossario' => array(
            'etichetta' => __('Glossario', 'mee-lang'),
            'aiuto'     => __('Gestisce il glossario dei termini ricorrenti e le relative traduzioni.', 'mee-lang'),
        ),
        'ponte' => array(
            'etichetta' => __('Ponte', 'mee-lang'),
            'aiuto'     => __('Collega articoli equivalenti tra le diverse lingue tramite il ponte.', 'mee-lang'),
        ),
        'ritraduci' => array(
            'etichetta' => __('Ritraduci', 'mee-lang'),
            'aiuto'     => __('Permette di ritradurre un contenuto gia tradotto.', 'mee-lang'),
        ),
        'ascolto' => array(
            'etichetta' => __('Ascolto', 'mee-lang'),
            'aiuto'     => __('Aggiunge la lettura vocale dei testi tradotti.', 'mee-lang'),
        ),
        'suggerimenti' => array(
            'etichetta' => __('Suggerimenti', 'mee-lang'),
            'aiuto'     => __('Propone suggerimenti di traduzione assistita durante la modifica.', 'mee-lang'),
        ),
    );
}

/**
 * Valori predefiniti per tutte le funzioni.
 *
 * @return array<string, bool>
 */
function mee_lang_funzioni_predefinite() {
    $valori = array();

    foreach (array_keys(mee_lang_funzioni_elenco()) as $chiave) {
        $valori[$chiave] = false;
    }

    return $valori;
}

/**
 * Legge i valori salvati nell'opzione, completando quelli mancanti.
 *
 * @return array<string, bool>
 */
function mee_lang_funzioni_opzione() {
    $salvati = get_option('mee_lang_funzioni', array());

    if (! is_array($salvati)) {
        $salvati = array();
    }

    $valori = mee_lang_funzioni_predefinite();

    foreach ($valori as $chiave => $valore) {
        if (isset($salvati[$chiave])) {
            $valori[$chiave] = (bool) $salvati[$chiave];
        }
    }

    return $valori;
}

/**
 * Controlla se una funzione e attiva.
 *
 * @param string $chiave Chiave della funzione.
 * @return bool
 */
function mee_lang_funzione_attiva($chiave) {
    $valori = mee_lang_funzioni_opzione();

    return ! empty($valori[$chiave]);
}

/**
 * Sanitizza i dati inviati dal pannello prima del salvataggio.
 *
 * @param mixed $input Dati ricevuti.
 * @return array<string, bool>
 */
function mee_lang_funzioni_sanitizza($input) {
    if (! is_array($input)) {
        $input = array();
    }

    $nuovi = mee_lang_funzioni_opzione();

    foreach (array_keys(mee_lang_funzioni_elenco()) as $chiave) {
        $nuovi[$chiave] = ! empty($input[$chiave]);
    }

    return $nuovi;
}

/**
 * Registra impostazione, sezione e campo del pannello.
 */
function mee_lang_funzioni_registra() {
    register_setting(
        'mee_lang_funzioni_gruppo',
        'mee_lang_funzioni',
        array(
            'sanitize_callback' => 'mee_lang_funzioni_sanitizza',
            'default'          => mee_lang_funzioni_predefinite(),
        )
    );

    add_settings_section(
        'mee_lang_funzioni_sezione',
        __('Funzioni nuove', 'mee-lang'),
        'mee_lang_funzioni_testo_sezione',
        'mee-lang-funzioni'
    );

    add_settings_field(
        'mee_lang_funzioni_elenco_campo',
        __('Elenco funzioni', 'mee-lang'),
        'mee_lang_funzioni_campo',
        'mee-lang-funzioni',
        'mee_lang_funzioni_sezione'
    );
}
add_action('admin_init', 'mee_lang_funzioni_registra');

/**
 * Testo introduttivo della sezione.
 */
function mee_lang_funzioni_testo_sezione() {
    echo '<p>' . esc_html__('Usa gli interruttori per attivare o disattivare le funzioni nuove. I valori vengono salvati nell\'opzione del plugin.', 'mee-lang') . '</p>';
}

/**
 * Campo con gli interruttori e i testi di aiuto.
 */
function mee_lang_funzioni_campo() {
    $valori    = mee_lang_funzioni_opzione();
    $funzioni  = mee_lang_funzioni_elenco();

    foreach ($funzioni as $chiave => $info) {
        $id = 'mee_lang_funzione_' . $chiave;

        echo '<p>';
        echo '<label for="' . esc_attr($id) . '">';
        echo '<input type="checkbox" id="' . esc_attr($id) . '" name="mee_lang_funzioni[' . esc_attr($chiave) . ']" value="1" ' . checked(! empty($valori[$chiave]), true, false) . ' /> ';
        echo esc_html($info['etichetta']);
        echo '</label>';
        echo '<span class="description" style="display:block;margin-inline-start:1.75em;">' . esc_html($info['aiuto']) . '</span>';
        echo '</p>';
    }
}

/**
 * Aggiunge la pagina del pannello al menu delle impostazioni.
 */
function mee_lang_funzioni_menu() {
    add_options_page(
        __('Pannello funzioni MEE Lang', 'mee-lang'),
        __('MEE Lang Funzioni', 'mee-lang'),
        'manage_options',
        'mee-lang-funzioni',
        'mee_lang_funzioni_pagina'
    );
}
add_action('admin_menu', 'mee_lang_funzioni_menu');

/**
 * Restituisce l'HTML del pannello.
 *
 * @return string
 */
function mee_lang_funzioni_pannello_html() {
    if (! current_user_can('manage_options')) {
        return '';
    }

    ob_start();
    ?>
    <div class="wrap">
        <h1><?php echo esc_html__('Pannello funzioni MEE Lang', 'mee-lang'); ?></h1>
        <form method="post" action="options.php">
            <?php
            settings_fields('mee_lang_funzioni_gruppo');
            do_settings_sections('mee-lang-funzioni');
            submit_button(__('Salva modifiche', 'mee-lang'));
            ?>
        </form>
    </div>
    <?php

    return (string) ob_get_clean();
}

/**
 * Stampa il pannello.
 */
function mee_lang_funzioni_pannello() {
    echo mee_lang_funzioni_pannello_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Alias per il callback della pagina amministrativa.
 */
function mee_lang_funzioni_pagina() {
    echo mee_lang_funzioni_pannello_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Alias compatibili con nomi alternativi.
 */
if (! function_exists('mee_lang_pannello_funzioni')) {
    function mee_lang_pannello_funzioni() {
        mee_lang_funzioni_pannello();
    }
}

if (! function_exists('mee_lang_render_pannello_funzioni')) {
    function mee_lang_render_pannello_funzioni() {
        mee_lang_funzioni_pannello();
    }
}
```