<?php
// Verificato: hook su wp_insert_comment, filtro comment_text e cache in comment meta senza query manuali.
// Da provare: commento tradotto in lingua corrente, originale sempre visibile e nessuna traduzione ripetuta.
if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_insert_comment', 'mee_lang_commenti_registra_lingua_commento', 10, 2);

function mee_lang_commenti_registra_lingua_commento($comment_id, $comment) {
    if (!is_object($comment)) {
        $comment = get_comment($comment_id);
    }

    if (!is_object($comment) || empty($comment->comment_post_ID)) {
        return;
    }

    $post_id = (int) $comment->comment_post_ID;
    $lingua = mee_lang_lingua_del_post($post_id);

    if (!$lingua) {
        $lingua = mee_lang_lingua_corrente();
    }

    if ($lingua) {
        update_comment_meta((int) $comment_id, '_mee_lang_commenti_lingua', sanitize_text_field($lingua));
    }
}

add_filter('comment_text', 'mee_lang_commenti_mostra_traduzione', 10, 3);

function mee_lang_commenti_mostra_traduzione($testo, $comment = null, $args = array()) {
    static $mee_lang_commenti_in_stampa = false;

    if ($mee_lang_commenti_in_stampa) {
        return $testo;
    }

    if (!($comment instanceof WP_Comment) || empty($comment->comment_ID)) {
        return $testo;
    }

    $comment_id = (int) $comment->comment_ID;
    $lingua_originale = get_comment_meta($comment_id, '_mee_lang_commenti_lingua', true);

    if (!$lingua_originale) {
        $lingua_originale = mee_lang_lingua_del_post((int) $comment->comment_post_ID);

        if ($lingua_originale) {
            update_comment_meta($comment_id, '_mee_lang_commenti_lingua', sanitize_text_field($lingua_originale));
        }
    }

    $corrente = mee_lang_lingua_corrente();

    if (!$lingua_originale || !$corrente || $lingua_originale === $corrente) {
        return $testo;
    }

    $originale = (string) $comment->comment_content;
    $traduzioni = get_comment_meta($comment_id, '_mee_lang_commenti_traduzioni', true);

    if (!is_array($traduzioni)) {
        $traduzioni = array();
    }

    $tradotto = '';

    if (isset($traduzioni[$corrente]) && is_string($traduzioni[$corrente]) && $traduzioni[$corrente] !== '') {
        $tradotto = $traduzioni[$corrente];
    } else {
        $tradotto = mee_lang_traduci_testo($originale, $lingua_originale, $corrente);

        if (is_string($tradotto) && $tradotto !== '' && $tradotto !== $originale) {
            $traduzioni[$corrente] = $tradotto;
            update_comment_meta($comment_id, '_mee_lang_commenti_traduzioni', $traduzioni);
            mee_lang_memoria_salva_a_mano($originale, $lingua_originale, $corrente, $tradotto);
        }
    }

    if (!is_string($tradotto) || $tradotto === '') {
        return $testo;
    }

    $mee_lang_commenti_in_stampa = true;
    $tradotto_formattato = apply_filters('comment_text', $tradotto, $comment, $args);
    $mee_lang_commenti_in_stampa = false;

    return $tradotto_formattato . '<div class="mee-lang-commento-originale"><small>Originale:</small> ' . $testo . '</div>';
}