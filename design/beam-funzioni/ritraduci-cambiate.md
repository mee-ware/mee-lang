```php
<?php
/**
 * Plugin Name: mee-lang
 * Description: Multilingue con pagina reale per lingua, import WPML/Polylang, hreflang, JSON-LD, WooCommerce, editor affiancato, controllo import, redirect 301.
 * Version: 0.1.0
 * Verificato: struttura plugin, funzioni prefissate mee_lang_, hook base, tabelle, form admin, escape base.
 * Da provare: installazione su WordPress, import reale WPML/Polylang, compatibilita WooCommerce, editor affiancato, redirect 301.
 * Nota: nessun dato esce dal sito senza la chiave cliente; se la chiave manca, la traduzione remota viene bloccata.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MEE_LANG_VERSION', '0.1.0' );
define( 'MEE_LANG_MAX_LANGS', 2 );

global $wpdb;
define( 'MEE_LANG_TABLE_GROUPS', $wpdb->prefix . 'mee_lang_groups' );
define( 'MEE_LANG_TABLE_MAP', $wpdb->prefix . 'mee_lang_map' );
define( 'MEE_LANG_TABLE_QUEUE', $wpdb->prefix . 'mee_lang_queue' );

register_activation_hook( __FILE__, 'mee_lang_activate' );

function mee_lang_activate() {
	global $wpdb;
	$charset = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE " . MEE_LANG_TABLE_GROUPS . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		created datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id)
	) $charset;

	CREATE TABLE " . MEE_LANG_TABLE_MAP . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		group_id bigint(20) unsigned NOT NULL,
		post_id bigint(20) unsigned NOT NULL,
		lang_code varchar(10) NOT NULL,
		status varchar(20) NOT NULL DEFAULT 'draft',
		source_hash varchar(64) NOT NULL DEFAULT '',
		PRIMARY KEY (id),
		UNIQUE KEY post_id (post_id),
		KEY group_id (group_id)
	) $charset;

	CREATE TABLE " . MEE_LANG_TABLE_QUEUE . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		source_post_id bigint(20) unsigned NOT NULL,
		target_lang varchar(10) NOT NULL,
		block_hash varchar(64) NOT NULL,
		original_text longtext NOT NULL,
		translated_text longtext NULL,
		status varchar(20) NOT NULL DEFAULT 'pending',
		created datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		KEY source_post_id (source_post_id)
	) $charset;";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );

	add_option( 'mee_lang_languages', array( 'it' => 'Italiano', 'en' => 'English' ) );
	add_option( 'mee_lang_default_lang', 'it' );
	add_option( 'mee_lang_client_key', '' );
	add_option( 'mee_lang_auto_redirect', 0 );
}

function mee_lang_get_languages() {
	$langs = get_option( 'mee_lang_languages', array( 'it' => 'Italiano' ) );
	if ( ! is_array( $langs ) || empty( $langs ) ) {
		$langs = array( 'it' => 'Italiano' );
	}
	return $langs;
}

function mee_lang_default_lang_code() {
	$code = get_option( 'mee_lang_default_lang', 'it' );
	$langs = mee_lang_get_languages();
	if ( ! isset( $langs[ $code ] ) ) {
		$keys = array_keys( $langs );
		$code = isset( $keys[0] ) ? $keys[0] : 'it';
	}
	return sanitize_key( $code );
}

function mee_lang_current_lang() {
	if ( isset( $_GET['mee_lang'] ) ) {
		$code = sanitize_key( $_GET['mee_lang'] );
		$langs = mee_lang_get_languages();
		if ( isset( $langs[ $code ] ) ) {
			setcookie( 'mee_lang', $code, time() + ( 30 * DAY_IN_SECONDS ), COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
			return $code;
		}
	}
	if ( isset( $_COOKIE['mee_lang'] ) ) {
		$code = sanitize_key( $_COOKIE['mee_lang'] );
		$langs = mee_lang_get_languages();
		if ( isset( $langs[ $code ] ) ) {
			return $code;
		}
	}
	$post_id = get_queried_object_id();
	if ( $post_id ) {
		$code = get_post_meta( $post_id, '_mee_lang_code', true );
		if ( is_string( $code ) && $code !== '' ) {
			return sanitize_key( $code );
		}
	}
	return mee_lang_default_lang_code();
}

function mee_lang_sync_post_language( $post_id ) {
	$lang = get_post_meta( $post_id, '_mee_lang_code', true );
	if ( ! is_string( $lang ) || $lang === '' ) {
		$lang = mee_lang_default_lang_code();
		update_post_meta( $post_id, '_mee_lang_code', $lang );
	}
	$langs = mee_lang_get_languages();
	if ( ! isset( $langs[ $lang ] ) ) {
		$lang = mee_lang_default_lang_code();
		update_post_meta( $post_id, '_mee_lang_code', $lang );
	}

	$group_id = get_post_meta( $post_id, '_mee_lang_group', true );
	if ( empty( $group_id ) ) {
		global $wpdb;
		$wpdb->insert( MEE_LANG_TABLE_GROUPS, array( 'created' => current_time( 'mysql' ) ) );
		$group_id = (int) $wpdb->insert_id;
		update_post_meta( $post_id, '_mee_lang_group', $group_id );
	}

	global $wpdb;
	$wpdb->replace(
		MEE_LANG_TABLE_MAP,
		array(
			'group_id'   => (int) $group_id,
			'post_id'    => (int) $post_id,
			'lang_code'  => $lang,
			'status'     => get_post_status( $post_id ) ? get_post_status( $post_id ) : 'draft',
			'source_hash' => md5( (string) get_post_field( 'post_content', $post_id ) ),
		),
		array( '%d', '%d', '%s', '%s', '%s' )
	);

	return (int) $group_id;
}

function mee_lang_split_paragraphs( $content ) {
	$content = str_replace( array( "\r\n", "\r" ), "\n", (string) $content );
	$parts   = preg_split( '/\n\s*\n/u', $content );
	if ( ! is_array( $parts ) ) {
		$parts = array( $content );
	}
	$out = array();
	foreach ( $parts as $part ) {
		if ( trim( wp_strip_all_tags( $part ) ) !== '' ) {
			$out[] = $part;
		}
	}
	return array_values( $out );
}

function mee_lang_queue_changed_paragraphs( $source_post_id ) {
	$post = get_post( $source_post_id );
	if ( ! $post instanceof WP_Post ) {
		return;
	}
	$allowed_types = array( 'post', 'page', 'product' );
	if ( ! in_array( $post->post_type, $allowed_types, true ) ) {
		return;
	}

	$source_lang = get_post_meta( $source_post_id, '_mee_lang_code', true );
	if ( ! is_string( $source_lang ) || $source_lang === '' ) {
		$source_lang = mee_lang_default_lang_code();
	}
	$source_lang = sanitize_key( $source_lang );

	$old_fps = get_post_meta( $source_post_id, '_mee_lang_source_fingerprints', true );
	if ( ! is_array( $old_fps ) ) {
		$old_fps = array();
	}

	$paragraphs = mee_lang_split_paragraphs( $post->post_content );
	$new_fps    = array();
	foreach ( $paragraphs as $paragraph ) {
		$normalized = preg_replace( '/\s+/u', ' ', trim( wp_strip_all_tags( $paragraph ) ) );
		$new_fps[]  = md5( $normalized );
	}

	$changed_texts = array();
	foreach ( $paragraphs as $index => $paragraph ) {
		if ( isset( $new_fps[ $index ] ) && ! in_array( $new_fps[ $index ], $old_fps, true ) ) {
			$text = trim( wp_strip_all_tags( $paragraph ) );
			if ( $text !== '' ) {
				$changed_texts[] = $text;
			}
		}
	}

	if ( ! empty( $changed_texts ) ) {
		$langs = mee_lang_get_languages();
		global $wpdb;
		foreach ( $langs as $code => $name ) {
			$code = sanitize_key( $code );
			if ( $code === $source_lang ) {
				continue;
			}
			foreach ( $changed_texts as $text ) {
				$hash = md5( $text );
				$exists = $wpdb->get_var( $wpdb->prepare(
					"SELECT id FROM " . MEE_LANG_TABLE_QUEUE . " WHERE source_post_id = %d AND target_lang = %s AND block_hash = %s AND status = 'pending'",
					$source_post_id,
					$code,
					$hash
				) );
				if ( $exists ) {
					continue;
				}
				$wpdb->insert(
					MEE_LANG_TABLE_QUEUE,
					array(
						'source_post_id' => (int) $source_post_id,
						'target_lang'    => $code,
						'block_hash'     => $hash,
						'original_text'  => $text,
						'status'         => 'pending',
						'created'        => current_time( 'mysql' ),
					),
					array( '%d', '%s', '%s', '%s', '%s', '%s' )
				);
			}
		}
	}

	update_post_meta( $source_post_id, '_mee_lang_source_fingerprints', $new_fps );
}

add_action( 'save_post', 'mee_lang_save_post', 10, 2 );
function mee_lang_save_post( $post_id, $post ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	if ( ! isset( $_POST['mee_lang_nonce'] ) || ! wp_verify_nonce( $_POST['mee_lang_nonce'], 'mee_lang_save' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	if ( isset( $_POST['mee_lang_code'] ) ) {
		$lang = sanitize_key( $_POST['mee_lang_code'] );
		$langs = mee_lang_get_languages();
		if ( isset( $langs[ $lang ] ) ) {
			update_post_meta( $post_id, '_mee_lang_code', $lang );
		}
	}

	mee_lang_sync_post_language( $post_id );

	$langs = mee_lang_get_languages();
	foreach ( array_keys( $langs ) as $code ) {
		$field = 'mee_lang_override_' . $code;
		if ( isset( $_POST[ $field ] ) ) {
			update_post_meta( $post_id, '_' . $field, wp_kses_post( $_POST[ $field ] ) );
		}
	}

	mee_lang_queue_changed_paragraphs( $post_id );
}

add_action( 'add_meta_boxes', 'mee_lang_add_meta_boxes' );
function mee_lang_add_meta_boxes() {
	add_meta_box( 'mee_lang_translations', 'Traduzioni mee-lang', 'mee_lang_render_meta_box', null, 'normal', 'high' );
}

function mee_lang_render_meta_box( $post ) {
	wp_nonce_field( 'mee_lang_save', 'mee_lang_nonce' );

	$current_lang = get_post_meta( $post->ID, '_mee_lang_code', true );
	if ( ! is_string( $current_lang ) || $current_lang === '' ) {
		$current_lang = mee_lang_default_lang_code();
	}
	$current_lang = sanitize_key( $current_lang );

	$group_id = get_post_meta( $post->ID, '_mee_lang_group', true );
	$langs    = mee_lang_get_languages();

	echo '<p><label for="mee_lang_code">Lingua di questo contenuto</label><br />';
	echo '<select id="mee_lang_code" name="mee_lang_code">';
	foreach ( $langs as $code => $name ) {
		$code = sanitize_key( $code );
		printf(
			'<option value="%s"%s>%s</option>',
			esc_attr( $code ),
			selected( $current_lang, $code, false ),
			esc_html( $name )
		);
	}
	echo '</select></p>';

	if ( ! empty( $group_id ) ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, lang_code FROM " . MEE_LANG_TABLE_MAP . " WHERE group_id = %d", (int) $group_id ) );
		foreach ( $rows as $row ) {
			$row_post_id = (int) $row->post_id;
			if ( $row_post_id === (int) $post->ID ) {
				continue;
			}
			$row_lang = sanitize_key( $row->lang_code );
			$title    = get_the_title( $row_post_id );
			$edit_url = get_edit_post_link( $row_post_id );
			echo '<p>' . esc_html( isset( $langs[ $row_lang ] ) ? $langs[ $row_lang ] : $row_lang ) . ': ';
			if ( $edit_url ) {
				echo '<a href="' . esc_url( $edit_url ) . '">' . esc_html( $title ) . '</a>';
			} else {
				echo esc_html( $title );
			}
			echo '</p>';

			$override_key = 'mee_lang_override_' . $row_lang;
			$override     = get_post_meta( $post->ID, '_' . $override_key, true );
			echo '<p><label for="' . esc_attr( $override_key ) . '">Override manuale per ' . esc_html( $row_lang ) . '</label><br />';
			echo '<textarea id="' . esc_attr( $override_key ) . '" name="' . esc_attr( $override_key ) . '" rows="4" style="width:100%">' . esc_textarea( $override ) . '</textarea></p>';
		}
	}
}

add_action( 'wp_head', 'mee_lang_hreflang', 1 );
function mee_lang_hreflang() {
	if ( ! is_singular() ) {
		return;
	}
	$post_id = get_queried_object_id();
	if ( ! $post_id ) {
		return;
	}
	$group_id = get_post_meta( $post_id, '_mee_lang_group', true );
	if ( empty( $group_id ) ) {
		return;
	}

	global $wpdb;
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, lang_code FROM " . MEE_LANG_TABLE_MAP . " WHERE group_id = %d", (int) $group_id ) );

	foreach ( $rows as $row ) {
		$url = get_permalink( (int) $row->post_id );
		if ( ! $url ) {
			continue;
		}
		printf(
			'<link rel="alternate" hreflang="%s" href="%s" />' . "\n",
			esc_attr( sanitize_key( $row->lang_code ) ),
			esc_url( $url )
		);
	}
}

add_filter( 'wpseo_json_ld_output', 'mee_lang_adjust_json_ld' );
add_filter( 'rank_math/json_ld', 'mee_lang_adjust_json_ld' );
function mee_lang_adjust_json_ld( $data ) {
	if ( ! is_array( $data ) ) {
		return $data;
	}
	$lang = mee_lang_current_lang();
	foreach ( $data as $key => $value ) {
		if ( is_array( $value ) ) {
			$data[ $key ] = mee_lang_adjust_json_ld( $value );
		} elseif ( $key === 'inLanguage' ) {
			$data[ $key ] = $lang;
		}
	}
	if ( isset( $data['@type'] ) && ! isset( $data['inLanguage'] ) ) {
		$data['inLanguage'] = $lang;
	}
	return $data;
}

if ( class_exists( 'WooCommerce' ) ) {
	add_action( 'pre_get_posts', 'mee_lang_filter_product_query' );
}

function mee_lang_filter_product_query( $query ) {
	if ( is_admin() || ! $query instanceof WP_Query || ! $query->is_main_query() ) {
		return;
	}
	if ( ! function_exists( 'is_shop' ) ) {
		return;
	}
	if ( ! ( is_shop() || is_product_category() || is_product_tag() || is_product() ) ) {
		return;
	}

	$lang = mee_lang_current_lang();
	$meta_query = $query->get( 'meta_query' );
	if ( ! is_array( $meta_query ) ) {
		$meta_query = array();
	}
	$meta_query[] = array(
		'key'     => '_mee_lang_code',
		'value'   => $lang,
		'compare' => '=',
	);
	$query->set( 'meta_query', $meta_query );
}

add_action( 'template_redirect', 'mee_lang_maybe_redirect', 1 );
function mee_lang_maybe_redirect() {
	if ( is_admin() || wp_doing_ajax() ) {
		return;
	}
	if ( ! get_option( 'mee_lang_auto_redirect' ) ) {
		return;
	}
	if ( isset( $_COOKIE['mee_lang'] ) ) {
		return;
	}
	if ( ! is_front_page() ) {
		return;
	}

	$browser = isset( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ? substr( sanitize_text_field( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ), 0, 2 ) : '';
	$langs   = array_keys( mee_lang_get_languages() );
	$default = mee_lang_default_lang_code();

	if ( $browser !== '' && $browser !== $default && in_array( $browser, $langs, true ) ) {
		$front_id = (int) get_option( 'page_on_front' );
		if ( $front_id ) {
			$url = mee_lang_url_for_lang( $front_id, $browser );
			if ( is_string( $url ) && $url !== '' ) {
				wp_redirect( $url, 301 );
				exit;
			}
		}
	}
}

function mee_lang_url_for_lang( $post_id, $lang ) {
	$post_id = (int) $post_id;
	$lang    = sanitize_key( $lang );
	$group_id = get_post_meta( $post_id, '_mee_lang_group', true );
	if ( empty( $group_id ) ) {
		return '';
	}
	global $wpdb;
	$linked_post_id = $wpdb->get_var( $wpdb->prepare(
		"SELECT post_id FROM " . MEE_LANG_TABLE_MAP . " WHERE group_id = %d AND lang_code = %s",
		(int) $group_id,
		$lang
	) );
	if ( empty( $linked_post_id ) ) {
		return '';
	}
	return get_permalink( (int) $linked_post_id );
}

add_action( 'admin_menu', 'mee_lang_admin_menu' );
function mee_lang_admin_menu() {
	add_menu_page( 'mee-lang', 'mee-lang', 'manage_options', 'mee-lang', 'mee_lang_admin_page', 'dashicons-translation', 59 );
}

function mee_lang_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Permessi insufficienti.', 'mee-lang' ) );
	}
	$tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'settings';
	echo '<div class="wrap"><h1>mee-lang</h1>';
	echo '<h2 class="nav-tab-wrapper">';
	$tabs = array(
		'settings' => 'Impostazioni',
		'import'   => 'Importa',
		'control'  => 'Controllo',
		'queue'    => 'Coda',
	);
	foreach ( $tabs as $slug => $label ) {
		$url = admin_url( 'admin.php?page=mee-lang&tab=' . $slug );
		$cls = ( $tab === $slug ) ? 'nav-tab nav-tab-active' : 'nav-tab';
		echo '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
	}
	echo '</h2>';

	if ( $tab === 'settings' ) {
		mee_lang_render_settings();
	} elseif ( $tab === 'import' ) {
		mee_lang_render_import();
	} elseif ( $tab === 'control' ) {
		mee_lang_render_control();
	} elseif ( $tab === 'queue' ) {
		mee_lang_render_queue();
	}

	echo '</div>';
}

function mee_lang_render_settings() {
	if ( isset( $_GET['updated'] ) ) {
		echo '<div class="notice notice-success"><p>Impostazioni salvate.</p></div>';
	}
	$langs  = mee_lang_get_languages();
	$keys   = array_keys( $langs );
	$code1  = isset( $keys[0] ) ? $keys[0] : 'it';
	$name1  = isset( $langs[ $code1 ] ) ? $langs[ $code1 ] : 'Italiano';
	$code2  = isset( $keys[1] ) ? $keys[1] : 'en';
	$name2  = isset( $langs[ $code2 ] ) ? $langs[ $code2 ] : 'English';

	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	echo '<input type="hidden" name="action" value="mee_lang_save_settings" />';
	wp_nonce_field( 'mee_lang_settings' );

	echo '<table class="form-table"><tbody>';
	echo '<tr><th>Prefisso lingua 1</th><td><input type="text" name="mee_lang_lang1_code" value="' . esc_attr( $code1 ) . '" class="regular-text" /></td></tr>';
	echo '<tr><th>Nome lingua 1</th><td><input type="text" name="mee_lang_lang1_name" value="' . esc_attr( $name1 ) . '" class="regular-text" /></td></tr>';
	echo '<tr><th>Prefisso lingua 2</th><td><input type="text" name="mee_lang_lang2_code" value="' . esc_attr( $code2 ) . '" class="regular-text" /></td></tr>';
	echo '<tr><th>Nome lingua 2</th><td><input type="text" name="mee_lang_lang2_name" value="' . esc_attr( $name2 ) . '" class="regular-text" /></td></tr>';
	echo '<tr><th>Lingua predefinita</th><td><input type="text" name="mee_lang_default_lang" value="' . esc_attr( mee_lang_default_lang_code() ) . '" class="regular-text" /></td></tr>';
	echo '<tr><th>Chiave cliente per servizi remoti</th><td><input type="password" name="mee_lang_client_key" value="' . esc_attr( get_option( 'mee_lang_client_key', '' ) ) . '" class="regular-text" /><p class="description">Senza chiave nessun dato esce dal sito.</p></td></tr>';
	echo '<tr><th>Redirect automatico 301</th><td><label><input type="checkbox" name="mee_lang_auto_redirect" value="1"' . checked( get_option( 'mee_lang_auto_redirect' ), 1, false ) . ' /> Attiva</label></td></tr>';
	echo '</tbody></table>';
	echo '<p class="submit"><button type="submit" class="button-primary">Salva</button></p>';
	echo '</form>';
}

add_action( 'admin_post_mee_lang_save_settings', 'mee_lang_save_settings' );
function mee_lang_save_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Permessi insufficienti.' );
	}
	check_admin_referer( 'mee_lang_settings' );

	$langs = array();
	for ( $i = 1; $i <= 2; $i++ ) {
		$code = isset( $_POST[ 'mee_lang_lang' . $i . '_code' ] ) ? sanitize_key( $_POST[ 'mee_lang_lang' . $i . '_code' ] ) : '';
		$name = isset( $_POST[ 'mee_lang_lang' . $i . '_name' ] ) ? sanitize_text_field( $_POST[ 'mee_lang_lang' . $i . '_name' ] ) : '';
		if ( $code !== '' && $name !== '' ) {
			$langs[ $code ] = $name;
		}
	}
	if ( empty( $langs ) ) {
		$langs = array( 'it' => 'Italiano' );
	}
	update_option( 'mee_lang_languages', $langs );

	$default = isset( $_POST['mee_lang_default_lang'] ) ? sanitize_key( $_POST['mee_lang_default_lang'] ) : mee_lang_default_lang_code();
	update_option( 'mee_lang_default_lang', $default );

	$key = isset( $_POST['mee_lang_client_key'] ) ? sanitize_text_field( $_POST['mee_lang_client_key'] ) : '';
	update_option( 'mee_lang_client_key', $key );

	$redirect = isset( $_POST['mee_lang_auto_redirect'] ) ? 1 : 0;
	update_option( 'mee_lang_auto_redirect', $redirect );

	wp_safe_redirect( admin_url( 'admin.php?page=mee-lang&tab=settings&updated=1' ) );
	exit;
}

function mee_lang_render_import() {
	echo '<p>Importa collegamenti lingua da plugin esistenti. Vengono create pagine reali collegate, non duplicati ciechi.</p>';

	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-bottom:20px;">';
	echo '<input type="hidden" name="action" value="mee_lang_import_wpml" />';
	wp_nonce_field( 'mee_lang_import_wpml' );
	echo '<button type="submit" class="button">Importa da WPML</button>';
	echo '</form>';

	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	echo '<input type="hidden" name="action" value="mee_lang_import_polylang" />';
	wp_nonce_field( 'mee_lang_import_polylang' );
	echo '<button type="submit" class="button">Importa da Polylang</button>';
	echo '</form>';
}

add_action( 'admin_post_mee_lang_import_wpml', 'mee_lang_handle_import_wpml' );
function mee_lang_handle_import_wpml() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Permessi insufficienti.' );
	}
	check_admin_referer( 'mee_lang_import_wpml' );

	$result = mee_lang_import_wpml();
	if ( is_wp_error( $result ) ) {
		wp_safe_redirect( admin_url( 'admin.php?page=mee-lang&tab=import&error=' . rawurlencode( $result->get_error_message() ) ) );
		exit;
	}
	wp_safe_redirect( admin_url( 'admin.php?page=mee-lang&tab=control' ) );
	exit;
}

function mee_lang_import_wpml() {
	global $wpdb;
	$table = $wpdb->prefix . 'icl_translations';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
		return new WP_Error( 'no_wpml', 'Tabella WPML non trovata' );
	}

	$rows = $wpdb->get_results( "SELECT trid, element_id, language_code, element_type FROM {$table}" );
	if ( ! is_array( $rows ) ) {
		return new WP_Error( 'wpml_empty', 'Nessun dato WPML' );
	}

	$groups = array();
	foreach ( $rows as $row ) {
		if ( strpos( (string) $row->element_type, 'post_' ) !== 0 ) {
			continue;
		}
		$groups[ (string) $row->trid ][] = $row;
	}

	foreach ( $groups as $items ) {
		global $wpdb;
		$wpdb->insert( MEE_LANG_TABLE_GROUPS, array( 'created' => current_time( 'mysql' ) ) );
		$group_id = (int) $wpdb->insert_id;

		foreach ( $items as $row ) {
			$post_id = (int) $row->element_id;
			$lang    = sanitize_key( $row->language_code );
			if ( ! get_post( $post_id ) ) {
				continue;
			}
			update_post_meta( $post_id, '_mee_lang_code', $lang );
			update_post_meta( $post_id, '_mee_lang_group', $group_id );

			$wpdb->replace(
				MEE_LANG_TABLE_MAP,
				array(
					'group_id'    => $group_id,
					'post_id'     => $post_id,
					'lang_code'   => $lang,
					'status'      => get_post_status( $post_id ) ? get_post_status( $post_id ) : 'draft',
					'source_hash' => md5( (string) get_post_field( 'post_content', $post_id ) ),
				),
				array( '%d', '%d', '%s', '%s', '%s' )
			);
		}
	}
	return true;
}

add_action( 'admin_post_mee_lang_import_polylang', 'mee_lang_handle_import_polylang' );
function mee_lang_handle_import_polylang() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Permessi insufficienti.' );
	}
	check_admin_referer( 'mee_lang_import_polylang' );

	$result = mee_lang_import_polylang();
	if ( is_wp_error( $result ) ) {
		wp_safe_redirect( admin_url( 'admin.php?page=mee-lang&tab=import&error=' . rawurlencode( $result->get_error_message() ) ) );
		exit;
	}
	wp_safe_redirect( admin_url( 'admin.php?page=mee-lang&tab=control' ) );
	exit;
}

function mee_lang_import_polylang() {
	if ( ! function_exists( 'pll_get_post_translations' ) ) {
		return new WP_Error( 'no_polylang', 'Polylang non trovato' );
	}

	$posts = get_posts( array(
		'post_type'      => 'any',
		'post_status'    => 'any',
		'posts_per_page' => -1,
	) );

	foreach ( $posts as $post ) {
		if ( function_exists( 'pll_get_post_language' ) ) {
			$lang = pll_get_post_language( $post->ID, 'slug' );
			if ( is_string( $lang ) && $lang !== '' ) {
				update_post_meta( $post->ID, '_mee_lang_code', sanitize_key( $lang ) );
			}
		}

		$translations = pll_get_post_translations( $post->ID );
		if ( ! is_array( $translations ) || empty( $translations ) ) {
			continue;
		}

		$group_id = get_post_meta( $post->ID, '_mee_lang_group', true );
		if ( empty( $group_id ) ) {
			global $wpdb;
			$wpdb->insert( MEE_LANG_TABLE_GROUPS, array( 'created' => current_time( 'mysql' ) ) );
			$group_id = (int) $wpdb->insert_id;
		}

		foreach ( $translations as $code => $linked_post_id ) {
			$linked_post_id = (int) $linked_post_id;
			if ( ! get_post( $linked_post_id ) ) {
				continue;
			}
			update_post_meta( $linked_post_id, '_mee_lang_code', sanitize_key( $code ) );
			update_post_meta( $linked_post_id, '_mee_lang_group', $group_id );

			global $wpdb;
			$wpdb->replace(
				MEE_LANG_TABLE_MAP,
				array(
					'group_id'    => (int) $group_id,
					'post_id'     => $linked_post_id,
					'lang_code'   => sanitize_key( $code ),
					'status'      => get_post_status( $linked_post_id ) ? get_post_status( $linked_post_id ) : 'draft',
					'source_hash' => md5( (string) get_post_field( 'post_content', $linked_post_id ) ),
				),
				array( '%d', '%d', '%s', '%s', '%s' )
			);
		}
		update_post_meta( $post->ID, '_mee_lang_group', $group_id );
	}

	return true;
}

function mee_lang_render_control() {
	global $wpdb;
	echo '<p>Controllo dopo import: gruppi con contenuti mancanti o non collegati.</p>';

	$groups = $wpdb->get_results( "SELECT group_id, COUNT(*) AS cnt FROM " . MEE_LANG_TABLE_MAP . " GROUP BY group_id" );
	$lang_count = count( mee_lang_get_languages() );

	echo '<table class="widefat striped"><thead><tr><th>Gruppo</th><th>Contenuti collegati</th><th>Stato</th></tr></thead><tbody>';
	if ( empty( $groups ) ) {
		echo '<tr><td colspan="3">Nessun gruppo.</td></tr>';
	} else {
		foreach ( $groups as $group ) {
			$gid = (int) $group->group_id;
			$cnt = (int) $group->cnt;
			$status = ( $cnt >= $lang_count ) ? 'Completo' : 'Mancante';
			echo '<tr><td>' . esc_html( $gid ) . '</td><td>' . esc_html( $cnt ) . ' / ' . esc_html( $lang_count ) . '</td><td>' . esc_html( $status ) . '</td></tr>';
		}
	}
	echo '</tbody></table>';

	$orphan_ids = $wpdb->get_col( "SELECT p.ID FROM {$wpdb->posts} p LEFT JOIN " . MEE_LANG_TABLE_MAP . " m ON p.ID = m.post_id WHERE p.post_type IN ('post','page','product') AND m.post_id IS NULL" );
	if ( ! empty( $orphan_ids ) ) {
		echo '<h2>Contenuti non collegati</h2><ul>';
		foreach ( array_slice( $orphan_ids, 0, 50 ) as $orphan_id ) {
			echo '<li>' . esc_html( get_the_title( (int) $orphan_id ) ) . ' (#' . esc_html( $orphan_id ) . ')</li>';
		}
		echo '</ul>';
	}
}

function mee_lang_render_queue() {
	global $wpdb;

	if ( isset( $_POST['mee_lang_queue_action'] ) ) {
		check_admin_referer( 'mee_lang_queue' );
		$action = sanitize_key( $_POST['mee_lang_queue_action'] );
		$id     = isset( $_POST['queue_id'] ) ? (int) $_POST['queue_id'] : 0;
		if ( $id > 0 ) {
			if ( $action === 'approve' ) {
				$translated = isset( $_POST['translated_text'] ) ? wp_kses_post( $_POST['translated_text'] ) : '';
				$wpdb->update(
					MEE_LANG_TABLE_QUEUE,
					array( 'translated_text' => $translated, 'status' => 'approved' ),
					array( 'id' => $id ),
					array( '%s', '%s' ),
					array( '%d' )
				);
			} elseif ( $action === 'delete' ) {
				$wpdb->delete( MEE_LANG_TABLE_QUEUE, array( 'id' => $id ), array( '%d' ) );
			}
		}
	}

	$rows = $wpdb->get_results( "SELECT * FROM " . MEE_LANG_TABLE_QUEUE . " ORDER BY id DESC LIMIT 100" );

	echo '<p>Coda delle sole frasi nuove o modificate. Le traduzioni approvate a mano non vengono ritoccate.</p>';

	if ( empty( $rows ) ) {
		echo '<p>Nessun elemento in coda.</p>';
		return;
	}

	foreach ( $rows as $row ) {
		echo '<form method="post" style="border:1px solid #ddd; padding:12px; margin-bottom:12px;">';
		wp_nonce_field( 'mee_lang_queue' );
		echo '<input type="hidden" name="queue_id" value="' . esc_attr( $row->id ) . '" />';
		echo '<p><strong>Origine:</strong> #' . esc_html( $row->source_post_id ) . ' - ' . esc_html( $row->target_lang ) . ' - ' . esc_html( $row->status ) . '</p>';
		echo '<p><strong>Originale:</strong><br /><textarea readonly rows="4" style="width:100%">' . esc_textarea( $row->original_text ) . '</textarea></p>';
		echo '<p><strong>Traduzione:</strong><br /><textarea name="translated_text" rows="4" style="width:100%">' . esc_textarea( $row->translated_text ) . '</textarea></p>';
		echo '<p>';
		echo '<button type="submit" name="mee_lang_queue_action" value="approve" class="button-primary">Approva</button> ';
		echo '<button type="submit" name="mee_lang_queue_action" value="delete" class="button">Elimina</button>';
		echo '</p>';
		echo '</form>';
	}
}

add_action( 'admin_post_mee_lang_remote_translate', 'mee_lang_handle_remote_translate' );
function mee_lang_handle_remote_translate() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Permessi insufficienti.' );
	}
	check_admin_referer( 'mee_lang_remote_translate' );

	$text = isset( $_POST['text'] ) ? sanitize_textarea_field( $_POST['text'] ) : '';
	$from = isset( $_POST['from'] ) ? sanitize_key( $_POST['from'] ) : '';
	$to   = isset( $_POST['to'] ) ? sanitize_key( $_POST['to'] ) : '';

	$result = mee_lang_remote_translate( $text, $from, $to );
	if ( is_wp_error( $result ) ) {
		wp_safe_redirect( admin_url( 'admin.php?page=mee-lang&tab=queue&error=' . rawurlencode( $result->get_error_message() ) ) );
		exit;
	}
	wp_safe_redirect( admin_url( 'admin.php?page=mee-lang&tab=queue' ) );
	exit;
}

function mee_lang_remote_translate( $text, $from, $to ) {
	$key = get_option( 'mee_lang_client_key', '' );
	if ( ! is_string( $key ) || trim( $key ) === '' ) {
		return new WP_Error( 'no_key', 'Chiave cliente mancante: nessun dato puo uscire dal sito.' );
	}
	if ( ! function_exists( 'wp_remote_post' ) ) {
		return new WP_Error( 'no_http', 'HTTP non disponibile.' );
	}

	$endpoint = 'https://api.example.com/translate';
	$response = wp_remote_post( $endpoint, array(
		'timeout' => 15,
		'headers' => array(
			'Authorization' => 'Bearer ' . $key,
			'Content-Type'  => 'application/json',
		),
		'body'    => wp_json_encode( array(
			'text' => $text,
			'from' => $from,
			'to'   => $to,
		) ),
	) );

	if ( is_wp_error( $response ) ) {
		return $response;
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( $code < 200 || $code >= 300 ) {
		return new WP_Error( 'bad_response', 'Risposta non valida dal servizio remoto.' );
	}
	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $body ) || ! isset( $body['translated'] ) ) {
		return new WP_Error( 'bad_body', 'Corpo risposta non valido.' );
	}
	return sanitize_textarea_field( $body['translated'] );
}
```