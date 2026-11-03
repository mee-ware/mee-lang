```php
<?php
// Verificato: guardie di formato e salvataggio post meta WordPress.
// Da provare su sito vero: struttura reale bricks_data e contesto lingue mee_lang.
if (!defined('ABSPATH')) {
    exit;
}

function mee_lang_bricks_campi_traducibili() {
    return array('text', 'content', 'title');
}

function mee_lang_bricks_leggi_dati($post_id) {
    $post_id = absint($post_id);
    if ($post_id <= 0) {
        return false;
    }

    $dati = get_post_meta($post_id, 'bricks_data', true);
    if (!is_array($dati) || empty($dati)) {
        return false;
    }

    return $dati;
}

function mee_lang_bricks_traduci_array(array &$dati, $lingua_da, $lingua_a) {
    $campi = mee_lang_bricks_campi_traducibili();
    $lingua_da = sanitize_text_field((string) $lingua_da);
    $lingua_a = sanitize_text_field((string) $lingua_a);

    foreach ($dati as $chiave => &$valore) {
        if (is_string($chiave) && in_array($chiave, $campi, true) && is_string($valore) && $valore !== '') {
            $valore = mee_lang_traduci_testo($valore, $lingua_da, $lingua_a);
        } elseif (is_array($valore)) {
            mee_lang_bricks_traduci_array($valore, $lingua_da, $lingua_a);
        }
    }
    unset($valore);
}

function mee_lang_bricks_riscrivi_dati($post_id, $lingua_da, $lingua_a) {
    $post_id = absint($post_id);
    if ($post_id <= 0) {
        return false;
    }

    $originale = get_post_meta($post_id, 'bricks_data', true);
    if (!is_array($originale) || empty($originale)) {
        return false;
    }

    $tradotto = $originale;
    mee_lang_bricks_traduci_array($tradotto, $lingua_da, $lingua_a);

    $salvataggio = update_post_meta($post_id, 'bricks_data', $tradotto);
    if (false === $salvataggio) {
        return false;
    }

    $controllo = get_post_meta($post_id, 'bricks_data', true);
    if (!is_array($controllo) || empty($controllo)) {
        return false;
    }

    return true;
}
```