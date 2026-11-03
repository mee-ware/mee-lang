```php
<?php
/**
 * Restituisce l'HTML della sezione impostazioni della funzione Ascolta.
 *
 * @return string
 */
function mee_lang_get_ascolta_settings_html() {
    $ascolta_attivo = (string) get_option( 'mee_lang_ascolta_enabled', '1' );
    $voce_scelta    = (string) get_option( 'mee_lang_ascolta_voice_source', 'browser' );
    $chiave_groq    = (string) get_option( 'mee_lang_groq_api_key', '' );
    $velocita       = (string) get_option( 'mee_lang_ascolta_speed', '1' );
    $posizione      = (string) get_option( 'mee_lang_ascolta_button_position', 'after' );

    $html = '';

    $html .= '<section class="mee-lang-ascolta-settings" aria-labelledby="mee-lang-ascolta-titolo">';
    $html .= '<h2 id="mee-lang-ascolta-titolo" class="mee-lang-titolo">' . esc_html( 'Ascolta' ) . '</h2>';

    $html .= wp_nonce_field( 'mee_lang_ascolta_settings', 'mee_lang_ascolta_nonce', true, false );

    // Interruttore acceso/spento.
    $html .= '<p>';
    $html .= '<label>';
    $html .= '<input type="checkbox" name="mee_lang_ascolta_enabled" value="1" ' . checked( $ascolta_attivo, '1', false ) . '>';
    $html .= ' ' . esc_html( 'Attiva la lettura ad alta voce' );
    $html .= '</label>';
    $html .= '</p>';

    // Scelta della voce: browser gratis oppure Groq con chiave del cliente.
    $html .= '<fieldset>';
    $html .= '<legend>' . esc_html( 'Voce' ) . '</legend>';
    $html .= '<label>';
    $html .= '<input type="radio" name="mee_lang_ascolta_voice_source" value="browser" ' . checked( $voce_scelta, 'browser', false ) . '>';
    $html .= ' ' . esc_html( 'Browser (gratis, nessun dato in rete)' );
    $html .= '</label><br>';
    $html .= '<label>';
    $html .= '<input type="radio" name="mee_lang_ascolta_voice_source" value="groq" ' . checked( $voce_scelta, 'groq', false ) . '>';
    $html .= ' ' . esc_html( 'Groq TTS (usa la chiave API del cliente)' );
    $html .= '</label>';
    $html .= '</fieldset>';

    // Campo chiave API Groq, mascherato come password.
    $html .= '<p>';
    $html .= '<label for="mee_lang_groq_api_key">' . esc_html( 'Chiave API Groq' ) . '</label><br>';
    $html .= '<input type="password" id="mee_lang_groq_api_key" name="mee_lang_groq_api_key" value="' . esc_attr( $chiave_groq ) . '" autocomplete="new-password">';
    $html .= '</p>';

    // Velocita predefinita.
    $html .= '<p>';
    $html .= '<label for="mee_lang_ascolta_speed">' . esc_html( 'Velocita predefinita' ) . '</label><br>';
    $html .= '<select id="mee_lang_ascolta_speed" name="mee_lang_ascolta_speed">';
    $velocita_disponibili = array( '0.5', '0.75', '1', '1.25', '1.5', '2' );
    foreach ( $velocita_disponibili as $valore_velocita ) {
        $html .= '<option value="' . esc_attr( $valore_velocita ) . '" ' . selected( $velocita, $valore_velocita, false ) . '>';
        $html .= esc_html( $valore_velocita );
        $html .= '</option>';
    }
    $html .= '</select>';
    $html .= '</p>';

    // Punto in cui mostrare il pulsante di ascolto.
    $html .= '<p>';
    $html .= '<label for="mee_lang_ascolta_button_position">' . esc_html( 'Dove mostrare il pulsante' ) . '</label><br>';
    $html .= '<select id="mee_lang_ascolta_button_position" name="mee_lang_ascolta_button_position">';
    $posizioni_disponibili = array(
        'before'    => 'Prima del contenuto',
        'after'     => 'Dopo il contenuto',
        'both'      => 'Prima e dopo il contenuto',
        'floating'  => 'Pulsante fisso in basso',
    );
    foreach ( $posizioni_disponibili as $valore_posizione => $etichetta_posizione ) {
        $html .= '<option value="' . esc_attr( $valore_posizione ) . '" ' . selected( $posizione, $valore_posizione, false ) . '>';
        $html .= esc_html( $etichetta_posizione );
        $html .= '</option>';
    }
    $html .= '</select>';
    $html .= '</p>';

    // Nota onesta su costi e privacy.
    $html .= '<p class="mee-lang-nota">';
    $html .= esc_html( 'Nota: il browser usa la sintesi vocale locale gratuita e nessun dato esce dal sito. Groq TTS invia il testo a Groq usando la chiave personale del cliente; costi e privacy dipendono dal suo account Groq. Senza chiave, resta la voce del browser.' );
    $html .= '</p>';

    $html .= '</section>';

    return $html;
}
```