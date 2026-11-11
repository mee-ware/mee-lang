```php
<?php
// Verificato: filtri standard WordPress (post_metadata, option_td_options, the_content, shortcode_parms), guardie tema/plugin.
// Da provare: hook interni tagdiv effettivi (tdc_data, td_block_output), formato reale di _tdc_data (JSON/serialized) e cache blocchi.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------ */
/* Guardie e helper base                                              */
/* ------------------------------------------------------------------ */

function mee_lang_newspaper_plugin_ok() {
	return function_exists( 'mee_lang_get_current_lang' );
}

function mee_lang_newspaper_is_newspaper_active() {
	if ( class_exists( 'td_util' ) ) {
		return true;
	}
	$template = get_template();
	if ( 'Newspaper' === $template ) {
		return true;
	}
	$theme = wp_get_theme();
	if ( $theme && ( 'Newspaper' === $theme->get( 'Name' ) || 'Newspaper' === $theme->get_template() ) ) {
		return true;
	}
	return false;
}

function mee_lang_newspaper_current_lang() {
	if ( function_exists( 'mee_lang_get_current_lang' ) ) {
		return (string) mee_lang_get_current_lang();
	}
	$locale = get_locale();
	return substr( $locale, 0, 2 );
}

function mee_lang_newspaper_default_lang() {
	if ( function_exists( 'mee_lang_get_default_lang' ) ) {
		return (string) mee_lang_get_default_lang();
	}
	if ( defined( 'WPLANG' ) && WPLANG ) {
		return substr( (string) WPLANG, 0, 2 );
	}
	$locale = get_locale();
	return substr( $locale, 0, 2 );
}

function mee_lang_newspaper_do_translate() {
	if ( ! mee_lang_newspaper_plugin_ok() || ! mee_lang_newspaper_is_newspaper_active() ) {
		return false;
	}
	$current = mee_lang_newspaper_current_lang();
	$default = mee_lang_newspaper_default_lang();
	if ( '' === $current || $current === $default ) {
		return false;
	}
	if ( is_admin() ) {
		if ( ! ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
			return false;
		}
		$action = isset( $_REQUEST['action'] ) ? (string) $_REQUEST['action'] : '';
		if ( 0 !== strpos( $action, 'td' ) ) {
			return false;
		}
	}
	return true;
}

function mee_lang_newspaper_translate_text( $text ) {
	if ( ! is_string( $text ) || '' === $text ) {
		return $text;
	}
	if ( ! mee_lang_newspaper_do_translate() ) {
		return $text;
	}
	if ( ! preg_match( '/\p{L}/u', $text ) ) {
		return $text;
	}
	if ( function_exists( 'mee_lang_register_string' ) ) {
		mee_lang_register_string( 'newspaper', 'text', $text );
	}
	$out = $text;
	$current = mee_lang_newspaper_current_lang();
	$default = mee_lang_newspaper_default_lang();
	if ( function_exists( 'mee_lang_translate_string' ) ) {
		$out = mee_lang_translate_string( $text, $current, $default );
	} elseif ( function_exists( 'mee_lang_translate' ) ) {
		$out = mee_lang_translate( $text, $current );
	}
	return apply_filters( 'mee_lang_newspaper_translated_text', $out, $text );
}

/* ------------------------------------------------------------------ */
/* Chiavi testo note                                                  */
/* ------------------------------------------------------------------ */

function mee_lang_newspaper_block_text_keys() {
	return array(
		'custom_title', 'header_text', 'title', 'subtitle', 'description',
		'text', 'content', 'html', 'content_text', 'footer_text',
		'label', 'button_text', 'read_more', 'excerpt', 'caption',
	);
}

function mee_lang_newspaper_option_key_is_text( $key ) {
	$key = strtolower( (string) $key );
	$needles = array(
		'title', 'text', 'label', 'message', 'description', 'copyright',
		'subtitle', 'caption', 'placeholder', 'button', 'header',
		'footer', 'custom', 'greeting', 'error', 'notice', 'excerpt',
	);
	foreach ( $needles as $needle ) {
		if ( false !== strpos( $key, $needle ) ) {
			return true;
		}
	}
	return false;
}

/* ------------------------------------------------------------------ */
/* Ricorsione blocchi / opzioni                                       */
/* ------------------------------------------------------------------ */

function mee_lang_newspaper_translate_blocks_deep( $data ) {
	if ( is_array( $data ) ) {
		if ( isset( $data['atts'] ) && is_array( $data['atts'] ) ) {
			foreach ( $data['atts'] as $key => $value ) {
				if ( is_string( $value ) && in_array( $key, mee_lang_newspaper_block_text_keys(), true ) ) {
					$data['atts'][ $key ] = mee_lang_newspaper_translate_text( $value );
				} elseif ( is_array( $value ) ) {
					$data['atts'][ $key ] = mee_lang_newspaper_translate_blocks_deep( $value );
				}
			}
		}
		foreach ( $data as $key => $value ) {
			if ( 'atts' === $key ) {
				continue;
			}
			if ( is_string( $value ) && in_array( $key, mee_lang_newspaper_block_text_keys(), true ) ) {
				$data[ $key ] = mee_lang_newspaper_translate_text( $value );
			} elseif ( is_array( $value ) ) {
				$data[ $key ] = mee_lang_newspaper_translate_blocks_deep( $value );
			}
		}
		return $data;
	}
	if ( is_string( $data ) ) {
		$trimmed = trim( $data );
		if ( '' !== $trimmed && '{' === substr( $trimmed, 0, 1 ) ) {
			$decoded = json_decode( $trimmed, true );
			if ( JSON_ERROR_NONE === json_last_error() && is_array( $decoded ) ) {
				$translated = mee_lang_newspaper_translate_blocks_deep( $decoded );
				return wp_json_encode( $translated );
			}
		}
	}
	return $data;
}

function mee_lang_newspaper_translate_options_deep( $data ) {
	if ( is_array( $data ) ) {
		$out = array();
		foreach ( $data as $key => $value ) {
			if ( is_string( $value ) && mee_lang_newspaper_option_key_is_text( $key ) ) {
				$out[ $key ] = mee_lang_newspaper_translate_text( $value );
			} elseif ( is_array( $value ) ) {
				$out[ $key ] = mee_lang_newspaper_translate_options_deep( $value );
			} else {
				$out[ $key ] = $value;
			}
		}
		return $out;
	}
	return $data;
}

/* ------------------------------------------------------------------ */
/* Post meta                                                          */
/* ------------------------------------------------------------------ */

function mee_lang_newspaper_meta_keys() {
	return array(
		'_tdc_data', 'tdc_data', '_td_block_settings', 'td_block_settings',
		'_tdc_settings', 'tdc_settings',
	);
}

function mee_lang_newspaper_translate_meta_scalar( $value ) {
	if ( is_string( $value ) ) {
		$decoded = json_decode( $value, true );
		if ( JSON_ERROR_NONE === json_last_error() && is_array( $decoded ) ) {
			return wp_json_encode( mee_lang_newspaper_translate_blocks_deep( $decoded ) );
		}
		$unserialized = maybe_unserialize( $value );
		if ( $unserialized !== $value && is_array( $unserialized ) ) {
			return maybe_serialize( mee_lang_newspaper_translate_blocks_deep( $unserialized ) );
		}
		return $value;
	}
	if ( is_array( $value ) ) {
		return mee_lang_newspaper_translate_blocks_deep( $value );
	}
	return $value;
}

function mee_lang_newspaper_filter_post_metadata( $metadata, $object_id, $meta_key, $single ) {
	if ( ! in_array( $meta_key, mee_lang_newspaper_meta_keys(), true ) ) {
		return $metadata;
	}
	if ( ! mee_lang_newspaper_do_translate() ) {
		return $metadata;
	}
	if ( null === $metadata ) {
		return $metadata;
	}
	if ( $single ) {
		return mee_lang_newspaper_translate_meta_scalar( $metadata );
	}
	if ( is_array( $metadata ) ) {
		$out = array();
		foreach ( $metadata as $index => $item ) {
			$out[ $index ] = mee_lang_newspaper_translate_meta_scalar( $item );
		}
		return $out;
	}
	return $metadata;
}

/* ------------------------------------------------------------------ */
/* Opzioni td_options                                                 */
/* ------------------------------------------------------------------ */

function mee_lang_newspaper_filter_td_options( $value ) {
	if ( ! is_array( $value ) ) {
		return $value;
	}
	if ( ! mee_lang_newspaper_do_translate() ) {
		return $value;
	}
	return mee_lang_newspaper_translate_options_deep( $value );
}

/* ------------------------------------------------------------------ */
/* Contenuto e shortcode                                              */
/* ------------------------------------------------------------------ */

function mee_lang_newspaper_filter_content( $content ) {
	if ( ! mee_lang_newspaper_do_translate() ) {
		return $content;
	}
	if ( ! is_string( $content ) || '' === $content ) {
		return $content;
	}
	$keys = mee_lang_newspaper_block_text_keys();
	$pattern = '/\b(' . implode( '|', array_map( 'preg_quote', $keys ) ) . ')\s*=\s*(["\'])(.*?)\2/si';
	return preg_replace_callback(
		$pattern,
		function ( $matches ) {
			$new = mee_lang_newspaper_translate_text( $matches[3] );
			return $matches[1] . '=' . $matches[2] . $new . $matches[2];
		},
		$content
	);
}

/* ------------------------------------------------------------------ */
/* AJAX frontend blocchi                                               */
/* ------------------------------------------------------------------ */

function mee_lang_newspaper_translate_ajax_request() {
	if ( ! mee_lang_newspaper_do_translate() ) {
		return;
	}
	$keys = array( 'custom_title', 'header_text', 'title', 'label', 'text' );
	foreach ( $keys as $key ) {
		if ( isset( $_REQUEST[ $key ] ) && is_string( $_REQUEST[ $key ] ) ) {
			$_REQUEST[ $key ] = mee_lang_newspaper_translate_text( wp_unslash( $_REQUEST[ $key ] ) );
		}
	}
	if ( isset( $_REQUEST['block_data'] ) && is_string( $_REQUEST['block_data'] ) ) {
		$raw     = wp_unslash( $_REQUEST['block_data'] );
		$decoded = json_decode( $raw, true );
		if ( is_array( $decoded ) ) {
			$translated = mee_lang_newspaper_translate_blocks_deep( $decoded );
			$encoded    = wp_json_encode( $translated );
			$_REQUEST['block_data'] = ( $raw !== wp_unslash( $_REQUEST['block_data'] ) ) ? wp_slash( $encoded ) : $encoded;
		}
	}
}

/* ------------------------------------------------------------------ */
/* Bootstrap                                                           */
/* ------------------------------------------------------------------ */

function mee_lang_newspaper_bootstrap() {
	if ( ! mee_lang_newspaper_plugin_ok() || ! mee_lang_newspaper_is_newspaper_active() ) {
		return;
	}
	add_filter( 'post_metadata', 'mee_lang_newspaper_filter_post_metadata', 10, 4 );
	add_filter( 'option_td_options', 'mee_lang_newspaper_filter_td_options', 10 );
	add_filter( 'the_content', 'mee_lang_newspaper_filter_content', 11 );
	add_filter( 'widget_title', 'mee_lang_newspaper_translate_text', 10, 1 );

	add_action( 'wp_ajax_td_block', 'mee_lang_newspaper_translate_ajax_request', 1 );
	add_action( 'wp_ajax_nopriv_td_block', 'mee_lang_newspaper_translate_ajax_request', 1 );

	add_action( 'wp_enqueue_scripts', 'mee_lang_newspaper_enqueue_js', 20 );
}

function mee_lang_newspaper_enqueue_js() {
	if ( ! mee_lang_newspaper_is_newspaper_active() ) {
		return;
	}
	wp_register_script( 'mee-lang-newspaper', false, array(), '1.0', true );
	wp_enqueue_script( 'mee-lang-newspaper' );
	wp_add_inline_script(
		'mee-lang-newspaper',
		'window.meeLangNewspaper=' . wp_json_encode(
			array(
				'lang'    => mee_lang_newspaper_current_lang(),
				'default' => mee_lang_newspaper_default_lang(),
			)
		) . ';',
		'before'
	);
}

add_action( 'after_setup_theme', 'mee_lang_newspaper_bootstrap', 20 );
```