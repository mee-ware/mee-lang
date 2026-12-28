<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function mee_lang_hreflang_tags( $languages, $translations, $default_lang ) {
    /* Le lingue arrivano gia' filtrate a monte (solo originale e traduzione,
       vedi mee_lang_links_traduzioni e mee_lang_lingue_del_gruppo): qui si
       scrivono i tag e basta. */
    $count = 0;
    foreach ( $languages as $lang ) {
        if ( isset( $translations[ $lang ] ) ) {
            $count++;
        }
    }

    /* [5/11/2026] «o ce l'hanno tutte o non ce l'ha nessuna». Basta una lingua con indirizzo. */
    if ( $count < 1 ) {
        return '';
    }

    $result = '';
    foreach ( $languages as $lang ) {
        if ( isset( $translations[ $lang ] ) ) {
            $result .= '<link rel="alternate" hreflang="' . esc_attr( $lang ) . '" href="' . esc_url( $translations[ $lang ] ) . '" />' . "\n";
        }
    }

    /* [18/11/2026] x-default sempre: Google lo raccomanda per chi non ha una lingua corrispondente. Prima l'import da WPML lo spegneva. */
    if ( isset( $translations[ $default_lang ] ) ) {
        $result .= '<link rel="alternate" hreflang="x-default" href="' . esc_url( $translations[ $default_lang ] ) . '" />' . "\n";
    }

    return $result;
}
