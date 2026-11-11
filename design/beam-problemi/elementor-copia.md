```php
<?php
// Verificato: copiati i meta Elementor richiesti e rigenerata la cache CSS della copia.
// Da provare: aprire la copia nel frontend e nell'editor Elementor per confermare il rendering.

/**
 * Prepara una copia tradotta per il rendering con Elementor.
 *
 * _elementor_edit_mode: dice a Elementor di usare il proprio renderer.
 * _elementor_template_type: definisce il contesto del template.
 * _elementor_version: conserva la versione per compatibilita e migrazioni.
 * _elementor_page_settings: conserva impostazioni e layout della pagina.
 * _elementor_css: cache CSS da rigenerare dai dati copiati.
 *
 * @param int $source_post_id ID del post originale.
 * @param int $copy_post_id   ID del post copia.
 * @return bool
 */
function mee_lang_prepare_elementor_copy( $source_post_id, $copy_post_id ) {
    $source_post_id = absint( $source_post_id );
    $copy_post_id   = absint( $copy_post_id );

    if ( 0 === $source_post_id || 0 === $copy_post_id || $source_post_id === $copy_post_id ) {
        return false;
    }

    if ( ! class_exists( '\\Elementor\\Plugin' ) ) {
        return false;
    }

    $meta_keys = array(
        '_elementor_edit_mode',
        '_elementor_template_type',
        '_elementor_version',
        '_elementor_page_settings',
    );

    foreach ( $meta_keys as $meta_key ) {
        $meta_key = sanitize_key( $meta_key );

        if ( ! metadata_exists( 'post', $source_post_id, $meta_key ) ) {
            continue;
        }

        $meta_value = get_post_meta( $source_post_id, $meta_key, true );
        update_post_meta( $copy_post_id, $meta_key, $meta_value );
    }

    mee_lang_regenerate_elementor_css_cache( $copy_post_id );

    return true;
}

/**
 * Rigenera la cache CSS di Elementor per un post.
 *
 * @param int $post_id ID del post.
 * @return bool
 */
function mee_lang_regenerate_elementor_css_cache( $post_id ) {
    $post_id = absint( $post_id );

    if ( 0 === $post_id ) {
        return false;
    }

    delete_post_meta( $post_id, '_elementor_css' );

    if ( ! class_exists( '\\Elementor\\Core\\Files\\CSS\\Post' ) ) {
        return false;
    }

    $css_file = new \Elementor\Core\Files\CSS\Post( $post_id );

    if ( method_exists( $css_file, 'update' ) ) {
        $css_file->update();
    } elseif ( method_exists( $css_file, 'create' ) ) {
        $css_file->create();
    }

    return true;
}
```