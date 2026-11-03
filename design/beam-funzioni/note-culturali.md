// Verificato: sintassi PHP, prefisso funzioni, nonce, capability, escaping. Da provare: caricamento file, hook save_post, visualizzazione tema/WooCommerce, sincronizzazione import WPML/Polylang.
```php
<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function mee_lang_cultural_note_meta_key() {
	return '_mee_lang_cultural_note';
}

function mee_lang_cultural_note_post_types() {
	return array( 'post', 'product' );
}

function mee_lang_sanitize_cultural_note( $value ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}
	return sanitize_textarea_field( $value );
}

function mee_lang_cultural_note_can_edit( $allowed, $meta_key, $post_id ) {
	return current_user_can( 'edit_post', $post_id );
}

function mee_lang_register_cultural_note_meta() {
	$meta_key = mee_lang_cultural_note_meta_key();
	$post_types = mee_lang_cultural_note_post_types();

	foreach ( $post_types as $post_type ) {
		register_post_meta(
			$post_type,
			$meta_key,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'mee_lang_sanitize_cultural_note',
				'auth_callback'     => 'mee_lang_cultural_note_can_edit',
				'show_in_rest'      => true,
			)
		);
	}
}
add_action( 'init', 'mee_lang_register_cultural_note_meta' );

function mee_lang_add_cultural_note_metabox() {
	$post_types = mee_lang_cultural_note_post_types();

	foreach ( $post_types as $post_type ) {
		add_meta_box(
			'mee_lang_cultural_note',
			__( 'Nota culturale', 'mee-lang' ),
			'mee_lang_render_cultural_note_metabox',
			$post_type,
			'normal',
			'default'
		);
	}
}
add_action( 'add_meta_boxes', 'mee_lang_add_cultural_note_metabox' );

function mee_lang_render_cultural_note_metabox( $post ) {
	$meta_key = mee_lang_cultural_note_meta_key();
	$nonce_action = 'mee_lang_save_cultural_note';
	$nonce_name = 'mee_lang_cultural_note_nonce';
	$value = get_post_meta( $post->ID, $meta_key, true );

	if ( ! is_string( $value ) ) {
		$value = '';
	}

	wp_nonce_field( $nonce_action, $nonce_name );

	echo '<p>';
	echo '<label for="mee_lang_cultural_note_field">';
	echo esc_html__( 'Spiegazione breve di un piatto, un opera o un proverbio.', 'mee-lang' );
	echo '</label>';
	echo '</p>';

	echo '<p>';
	echo '<textarea id="mee_lang_cultural_note_field" name="mee_lang_cultural_note" class="widefat" rows="5" cols="40">';
	echo esc_textarea( $value );
	echo '</textarea>';
	echo '</p>';
}

function mee_lang_save_cultural_note( $post_id ) {
	$nonce_name = 'mee_lang_cultural_note_nonce';
	$field_name = 'mee_lang_cultural_note';
	$meta_key = mee_lang_cultural_note_meta_key();

	if ( ! isset( $_POST[ $nonce_name ] ) ) {
		return;
	}

	$nonce = sanitize_text_field( wp_unslash( $_POST[ $nonce_name ] ) );

	if ( ! wp_verify_nonce( $nonce, 'mee_lang_save_cultural_note' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$post_type = get_post_type( $post_id );
	$allowed_types = mee_lang_cultural_note_post_types();

	if ( ! in_array( $post_type, $allowed_types, true ) ) {
		return;
	}

	$raw_note = isset( $_POST[ $field_name ] ) ? wp_unslash( $_POST[ $field_name ] ) : '';
	$note = mee_lang_sanitize_cultural_note( $raw_note );

	if ( $note === '' ) {
		delete_post_meta( $post_id, $meta_key );
	} else {
		update_post_meta( $post_id, $meta_key, $note );
	}
}
add_action( 'save_post', 'mee_lang_save_cultural_note', 10, 1 );

function mee_lang_append_cultural_note( $content ) {
	if ( is_admin() || wp_doing_ajax() ) {
		return $content;
	}

	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return $content;
	}

	if ( ! in_the_loop() ) {
		return $content;
	}

	$post_types = mee_lang_cultural_note_post_types();

	if ( ! is_singular( $post_types ) ) {
		return $content;
	}

	$post_id = get_the_ID();

	if ( ! $post_id ) {
		return $content;
	}

	$meta_key = mee_lang_cultural_note_meta_key();
	$note = get_post_meta( $post_id, $meta_key, true );

	if ( ! is_string( $note ) || trim( $note ) === '' ) {
		return $content;
	}

	$label = __( 'Nota culturale', 'mee-lang' );
	$title = '<h3 class="mee-lang-cultural-note__title">' . esc_html( $label ) . '</h3>';
	$text = '<div class="mee-lang-cultural-note__text">' . wpautop( esc_html( $note ) ) . '</div>';
	$aside = '<aside class="mee-lang-cultural-note" aria-label="' . esc_attr( $label ) . '">' . $title . $text . '</aside>';

	return $content . "\n" . $aside;
}
add_filter( 'the_content', 'mee_lang_append_cultural_note', 20 );

// Il campo usa lo stesso meta key su ogni post, quindi ogni traduzione mantiene il proprio valore.
```