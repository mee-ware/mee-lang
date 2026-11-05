<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function mee_lang_hreflang_tags( $languages, $translations, $default_lang ) {
    $count = 0;
    foreach ( $languages as $lang ) {
        if ( isset( $translations[ $lang ] ) ) {
            $count++;
        }
    }

    /* [5/11/2026] Ordine del titolare: «o ce l'hanno tutte o non ce l'ha nessuna». Basta una lingua con indirizzo. */
    if ( $count < 1 ) {
        return '';
    }

    $result = '';
    foreach ( $languages as $lang ) {
        if ( isset( $translations[ $lang ] ) ) {
            $result .= '<link rel="alternate" hreflang="' . esc_attr( $lang ) . '" href="' . esc_url( $translations[ $lang ] ) . '" />' . "\n";
        }
    }

    if ( isset( $translations[ $default_lang ] ) && ! ( function_exists( 'get_option' ) && get_option( 'mee_lang_senza_x_default' ) ) ) {
        $result .= '<link rel="alternate" hreflang="x-default" href="' . esc_url( $translations[ $default_lang ] ) . '" />' . "\n";
    }

    return $result;
}
