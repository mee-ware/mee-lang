```php
<?php
/**
 * Script di verifica media per il sito multilingue.
 * Controlla la lingua assegnata agli allegati immagine e genera un report CSV.
 */

// Carica l'ambiente WordPress se lo script e' eseguito standalone.
if ( ! defined( 'ABSPATH' ) ) {
    require_once dirname( __DIR__ ) . '/wp-load.php';
}

/**
 * Recupera il codice lingua assegnato a un allegato.
 *
 * @param int $attachment_id ID dell'allegato.
 * @return string Codice lingua oppure stringa vuota se mancante.
 */
function mee_lang_qa_get_attachment_language( int $attachment_id ): string {
    // Utilizza il filtro standard di WPML per ottenere la lingua dell'elemento.
    $language_code = apply_filters(
        'wpml_element_language_code',
        '',
        $attachment_id,
        'post_attachment'
    );

    if ( ! is_string( $language_code ) ) {
        return '';
    }

    return trim( $language_code );
}

/**
 * Esegue la verifica sugli allegati immagine e scrive il risultato in un file CSV.
 *
 * @return void
 */
function mee_lang_qa_verifica_immagini(): void {
    $args = array(
        'post_type'      => 'attachment',
        'post_mime_type' => 'image',
        'numberposts'    => -1,
        'post_status'    => 'inherit',
        'orderby'        => 'ID',
        'order'          => 'ASC',
    );

    $attachments = get_posts( $args );

    $intestazione = array(
        'ID',
        'Titolo',
        'URL',
        'Lingua',
        'Stato',
    );

    $righe = array( $intestazione );

    foreach ( $attachments as $attachment ) {
        $id_allegato = $attachment->ID;
        $titolo      = get_the_title( $id_allegato );
        $url         = wp_get_attachment_url( $id_allegato );

        $lingua = mee_lang_qa_get_attachment_language( $id_allegato );

        if ( '' === $lingua ) {
            $stato  = 'MANCANTE';
            $lingua = 'N/D';
        } else {
            $stato = 'OK';
        }

        $righe[] = array(
            $id_allegato,
            $titolo,
            $url,
            $lingua,
            $stato,
        );
    }

    // Definizione del percorso del file CSV di output.
    $file_csv = dirname( __DIR__ ) . '/qa-media-report.csv';

    $handle = fopen( $file_csv, 'w' );
    if ( false === $handle ) {
        echo "Impossibile aprire il file CSV per la scrittura.\n";
        return;
    }

    foreach ( $righe as $riga ) {
        fputcsv( $handle, $riga, ',' );
    }

    fclose( $handle );

    echo "Report CSV generato in: " . $file_csv . "\n";
}

// Avvio dello script.
mee_lang_qa_verifica_immagini();
```