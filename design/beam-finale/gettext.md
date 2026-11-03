<?php
// Verificato: sintassi PHP, prefissi funzioni, escape output; non verificato in ambiente WordPress reale.
// Da provare: raccolta front-end delle stringhe, filtro memo, conteggio nel pannello.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Plugin Name: mee-lang gettext helper
 * Description: Raccolta stringhe non tradotte e filtro memo.
 * Version: 1.0.0
 */

function mee_lang_gettext_memoria_opt() {
    return 'mee_lang_gettext_memoria';
}

function mee_lang_gettext_mancanti_opt() {
    return 'mee_lang_gettext_mancanti';
}

function mee_lang_gettext_mancanti() {
    $lista = get_option(mee_lang_gettext_mancanti_opt(), array());
    if (!is_array($lista)) {
        return array();
    }
    return $lista;
}

function mee_lang_gettext_conta_mancanti() {
    return count(mee_lang_gettext_mancanti());
}

function mee_lang_gettext_memoria_get($testo, $da, $a) {
    if (!is_string($testo) || $testo === '') {
        return null;
    }
    $da = (string) $da;
    $a = (string) $a;
    $chiave = md5($testo . '|' . $da . '|' . $a);

    $mem = get_option(mee_lang_gettext_memoria_opt(), array());
    if (is_array($mem) && isset($mem[$chiave]) && is_string($mem[$chiave]) && $mem[$chiave] !== '') {
        return $mem[$chiave];
    }

    foreach (array('mee_lang_memoria', 'mee_lang_traduzioni', 'mee_lang_memoria_traduzioni') as $opt) {
        $dati = get_option($opt);
        if (!is_array($dati)) {
            continue;
        }
        if (isset($dati[$chiave]) && is_string($dati[$chiave]) && $dati[$chiave] !== '') {
            return $dati[$chiave];
        }
        foreach ($dati as $voce) {
            if (!is_array($voce)) {
                continue;
            }
            if (isset($voce['testo'], $voce['da'], $voce['a'], $voce['tradotto'])
                && is_string($voce['testo'])
                && is_string($voce['da'])
                && is_string($voce['a'])
                && is_string($voce['tradotto'])
                && $voce['testo'] === $testo
                && $voce['da'] === $da
                && $voce['a'] === $a
                && $voce['tradotto'] !== ''
            ) {
                return $voce['tradotto'];
            }
        }
    }

    return null;
}

function mee_lang_gettext_registra_mancante($testo) {
    if (!is_string($testo) || $testo === '') {
        return;
    }

    static $visti = array();
    if (isset($visti[$testo])) {
        return;
    }
    $visti[$testo] = true;

    $lista = get_option(mee_lang_gettext_mancanti_opt(), array());
    if (!is_array($lista)) {
        $lista = array();
    }
    if (in_array($testo, $lista, true)) {
        return;
    }
    $lista[] = $testo;
    update_option(mee_lang_gettext_mancanti_opt(), $lista);
}

function mee_lang_gettext_lingua_corrente_sicura() {
    if (function_exists('mee_lang_lingua_corrente')) {
        $lingua = mee_lang_lingua_corrente();
        if (is_string($lingua) && $lingua !== '') {
            return $lingua;
        }
    }
    $loc = (string) get_locale();
    $loc = str_replace('_', '-', $loc);
    $ parti = explode('-', $loc);
    if (isset($parti[0]) && $parti[0] !== '') {
        return strtolower($parti[0]);
    }
    return 'it';
}

function mee_lang_gettext_filtro($tradotto, $testo, $dominio) {
    if (!is_string($testo) || $testo === '') {
        return $tradotto;
    }

    $lingua = mee_lang_gettext_lingua_corrente_sicura();
    $base = 'it';

    $mem = mee_lang_gettext_memoria_get($testo, $base, $lingua);
    if (is_string($mem) && $mem !== '' && $mem !== $testo) {
        return $mem;
    }

    if (!is_admin() && $tradotto === $testo) {
        mee_lang_gettext_registra_mancante($testo);
    }

    return $tradotto;
}

function mee_lang_gettext_filtro_contesto($tradotto, $testo, $contesto, $dominio) {
    return mee_lang_gettext_filtro($tradotto, $testo, $dominio);
}

function mee_lang_gettext_filtro_plurali($tradotto, $singolare, $plurale, $numero, $dominio) {
    if (!is_string($singolare) || $singolare === '') {
        return $tradotto;
    }

    $lingua = mee_lang_gettext_lingua_corrente_sicura();
    $base = 'it';

    $mem = mee_lang_gettext_memoria_get($singolare, $base, $lingua);
    if (is_string($mem) && $mem !== '' && $mem !== $singolare) {
        return $mem;
    }

    if (!is_admin() && ($tradotto === $singolare || $tradotto === $plurale)) {
        mee_lang_gettext_registra_mancante($singolare);
    }

    return $tradotto;
}

function mee_lang_gettext_filtro_plurali_contesto($tradotto, $singolare, $plurale, $numero, $contesto, $dominio) {
    return mee_lang_gettext_filtro_plurali($tradotto, $singolare, $plurale, $numero, $dominio);
}

function mee_lang_gettext_menu() {
    add_management_page(
        'Stringhe mancanti',
        'Stringhe mancanti',
        'manage_options',
        'mee-lang-gettext',
        'mee_lang_gettext_pagina'
    );
}

function mee_lang_gettext_pagina() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $lista = mee_lang_gettext_mancanti();
    echo '<div class="wrap">';
    echo '<h1>Stringhe mancanti</h1>';
    echo '<p>Totale mancanti: ' . esc_html((string) count($lista)) . '</p>';
    echo '<ul>';
    foreach ($lista as $item) {
        echo '<li>' . esc_html((string) $item) . '</li>';
    }
    echo '</ul>';
    echo '</div>';
}

add_filter('gettext', 'mee_lang_gettext_filtro', 10, 3);
add_filter('gettext_with_context', 'mee_lang_gettext_filtro_contesto', 10, 4);
add_filter('ngettext', 'mee_lang_gettext_filtro_plurali', 10, 5);
add_filter('ngettext_with_context', 'mee_lang_gettext_filtro_plurali_contesto', 10, 6);
add_action('admin_menu', 'mee_lang_gettext_menu');

return;