```php
<?php
if (!defined('ABSPATH')) {
    exit;
}

function mee_lang_cache_commento_leggi($id_commento, $lingua_destinazione, $originale) {
    $id_commento = (int) $id_commento;

    if ($id_commento <= 0 || !is_string($lingua_destinazione) || $lingua_destinazione === '') {
        return false;
    }

    $chiave_lingua = sanitize_key($lingua_destinazione);
    $cache = get_comment_meta($id_commento, '_mee_lang_traduzioni_commento', true);

    if (!is_array($cache) || !isset($cache[$chiave_lingua]) || !is_array($cache[$chiave_lingua])) {
        return false;
    }

    $voce = $cache[$chiave_lingua];

    if (!isset($voce['hash'], $voce['traduzione']) || $voce['hash'] !== md5($originale)) {
        return false;
    }

    return (string) $voce['traduzione'];
}

function mee_lang_cache_commento_salva($id_commento, $lingua_destinazione, $originale, $traduzione) {
    $id_commento = (int) $id_commento;

    if (
        $id_commento <= 0 ||
        !is_string($lingua_destinazione) ||
        $lingua_destinazione === '' ||
        !is_string($traduzione)
    ) {
        return;
    }

    $chiave_lingua = sanitize_key($lingua_destinazione);
    $cache = get_comment_meta($id_commento, '_mee_lang_traduzioni_commento', true);

    if (!is_array($cache)) {
        $cache = array();
    }

    $cache[$chiave_lingua] = array(
        'hash'       => md5($originale),
        'traduzione' => $traduzione,
    );

    update_comment_meta($id_commento, '_mee_lang_traduzioni_commento', $cache);
}

function mee_lang_invalida_cache_commento($commento_id) {
    delete_comment_meta((int) $commento_id, '_mee_lang_traduzioni_commento');
}

function mee_lang_filtra_testo_commento($testo, $commento = null, $argomenti = array()) {
    if (!is_string($testo) || trim($testo) === '') {
        return $testo;
    }

    // Evita una seconda elaborazione quando il testo e gia passato da un altro filtro.
    if (strpos($testo, 'mee-lang-originale-commento') !== false) {
        return $testo;
    }

    if (!$commento instanceof WP_Comment) {
        global $comment;

        if (isset($comment) && $comment instanceof WP_Comment) {
            $commento = $comment;
        } elseif (is_numeric($commento)) {
            $commento = get_comment((int) $commento);
        }
    }

    if (!$commento instanceof WP_Comment) {
        return $testo;
    }

    if (
        !function_exists('mee_lang_lingua_del_post') ||
        !function_exists('mee_lang_lingua_corrente') ||
        !function_exists('mee_lang_traduci_testo')
    ) {
        return $testo;
    }

    $id_post = (int) $commento->comment_post_ID;
    $lingua_origine = (string) mee_lang_lingua_del_post($id_post);
    $lingua_destinazione = (string) mee_lang_lingua_corrente();

    if (
        $lingua_origine === '' ||
        $lingua_destinazione === '' ||
        strcasecmp($lingua_origine, $lingua_destinazione) === 0
    ) {
        return $testo;
    }

    $id_commento = (int) $commento->comment_ID;
    $originale = $testo;

    $traduzione = mee_lang_cache_commento_leggi(
        $id_commento,
        $lingua_destinazione,
        $originale
    );

    if ($traduzione === false) {
        $traduzione = mee_lang_traduci_testo($originale, $lingua_origine, $lingua_destinazione);

        if (!is_string($traduzione) || trim($traduzione) === '') {
            return $testo;
        }

        if ($id_commento > 0) {
            mee_lang_cache_commento_salva(
                $id_commento,
                $lingua_destinazione,
                $originale,
                $traduzione
            );
        }

        if (function_exists('mee_lang_memoria_salva_a_mano')) {
            mee_lang_memoria_salva_a_mano(
                $originale,
                $lingua_origine,
                $lingua_destinazione,
                $traduzione
            );
        }
    }

    if (strcasecmp(trim($traduzione), trim($originale)) === 0) {
        return $testo;
    }

    $traduzione_sicura = esc_html($traduzione);
    $originale_sicuro  = esc_html($originale);

    return $traduzione_sicura . "\n\n" .
        '<small class="mee-lang-originale-commento">' .
        esc_html__('Originale:', 'mee-lang') . ' ' . $originale_sicuro .
        '</small>';
}

add_filter('get_comment_text', 'mee_lang_filtra_testo_commento', 10, 3);
add_filter('comment_text', 'mee_lang_filtra_testo_commento', 1, 3);
add_action('edit_comment', 'mee_lang_invalida_cache_commento');
```