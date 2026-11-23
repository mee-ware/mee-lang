<?php
/**
 * Prova per il quinto tipo del controllo gruppi: pagina nascosta con WPML.
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['__locale']         = 'it_IT';
$GLOBALS['__opzioni']        = array();
$GLOBALS['__post']           = array();
$GLOBALS['__meta']           = array();
$GLOBALS['__prossimo_id']    = 100;
$GLOBALS['__permalink_base'] = 'https://sito.test';
$GLOBALS['__cestinati']      = array();
$GLOBALS['__termini']        = array();
$GLOBALS['__tassonomie']     = array();
$GLOBALS['__data_base']      = '2026-11-01 09:00:00';
$GLOBALS['__query_get_posts'] = 0;
$GLOBALS['__args_get_posts']  = array();
$GLOBALS['__tabelle_esistenti'] = array( 'icl_translations' );
$GLOBALS['__icl_translations']   = array();

/* Finti di WordPress copiati da controllo-gruppi.test.php. */
if ( ! function_exists( 'get_option' ) ) { function get_option( $n, $d = false ) { return $GLOBALS['__opzioni'][ $n ] ?? $d; } }
if ( ! function_exists( 'update_option' ) ) { function update_option( $n, $v ) { $GLOBALS['__opzioni'][ $n ] = $v; return true; } }
if ( ! function_exists( 'get_locale' ) ) { function get_locale() { return $GLOBALS['__locale']; } }
if ( ! function_exists( 'apply_filters' ) ) { function apply_filters( $t, $v ) { return $v; } }
if ( ! function_exists( 'add_filter' ) ) { function add_filter( $t, $c, $p = 10, $a = 1 ) { return true; } }
if ( ! function_exists( 'add_action' ) ) { function add_action( $t, $c, $p = 10, $a = 1 ) { return true; } }
if ( ! function_exists( 'do_action' ) ) { function do_action( $t ) { return null; } }
if ( ! function_exists( 'has_filter' ) ) { function has_filter( $t, $c = false ) { return false; } }
if ( ! function_exists( 'is_wp_error' ) ) { function is_wp_error( $t ) { return false; } }
if ( ! function_exists( 'esc_url' ) ) { function esc_url( $u ) { return $u; } }
if ( ! function_exists( '__' ) ) { function __( $text, $domain = null ) { return $text; } }
if ( ! function_exists( 'esc_attr' ) ) { function esc_attr( $s ) { return $s; } }
if ( ! function_exists( 'esc_html' ) ) { function esc_html( $s ) { return $s; } }
if ( ! function_exists( 'sanitize_key' ) ) { function sanitize_key( $k ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $k ) ); } }
if ( ! function_exists( 'sanitize_text_field' ) ) { function sanitize_text_field( $t ) { return trim( (string) $t ); } }
if ( ! function_exists( 'wp_unslash' ) ) { function wp_unslash( $v ) { return is_string( $v ) ? stripslashes( $v ) : $v; } }
if ( ! function_exists( 'sanitize_title' ) ) { function sanitize_title( $t ) { return strtolower( preg_replace( '/[^a-z0-9\-]+/i', '-', (string) $t ) ); } }
if ( ! function_exists( 'maybe_unserialize' ) ) { function maybe_unserialize( $v ) { return $v; } }
if ( ! function_exists( 'wp_strip_all_tags' ) ) { function wp_strip_all_tags( $t ) { return strip_tags( (string) $t ); } }
if ( ! function_exists( 'selected' ) ) { function selected( $a, $b, $e = true ) { return (string) $a === (string) $b ? ' selected="selected"' : ''; } }
if ( ! function_exists( 'current_user_can' ) ) { function current_user_can( $cap, $id = 0 ) { return ! in_array( (int) $id, $GLOBALS['__vietati'] ?? array(), true ); } }
if ( ! function_exists( 'get_the_title' ) ) { function get_the_title( $id = 0 ) { $p = $GLOBALS['__post'][ (int) $id ] ?? null; return $p ? (string) $p->post_title : ''; } }
if ( ! function_exists( 'admin_url' ) ) { function admin_url( $path = '' ) { return 'https://sito.test/wp-admin/' . ltrim( (string) $path, '/' ); } }
if ( ! function_exists( 'get_post' ) ) {
	function get_post( $id = 0 ) {
		$id = (int) $id;
		if ( $id <= 0 ) { return null; }
		return $GLOBALS['__post'][ $id ] ?? null;
	}
}
if ( ! function_exists( 'get_post_status' ) ) {
	function get_post_status( $id ) {
		$p = $GLOBALS['__post'][ (int) $id ] ?? null;
		return $p ? (string) $p->post_status : false;
	}
}
if ( ! function_exists( 'get_post_type' ) ) {
	function get_post_type( $id ) {
		$p = $GLOBALS['__post'][ (int) $id ] ?? null;
		return $p ? (string) $p->post_type : false;
	}
}
if ( ! function_exists( 'get_permalink' ) ) {
	function get_permalink( $id = 0 ) {
		return $GLOBALS['__permalink_base'] . '/?p=' . (int) $id;
	}
}
if ( ! function_exists( 'get_post_meta' ) ) {
	function get_post_meta( $id, $chiave = '', $singolo = false ) {
		$id    = (int) $id;
		$tutti = $GLOBALS['__meta'][ $id ] ?? array();
		if ( '' === $chiave ) { return $tutti; }
		$valori = $tutti[ $chiave ] ?? array();
		if ( ! $singolo ) { return $valori; }
		return empty( $valori ) ? '' : $valori[0];
	}
}
if ( ! function_exists( 'update_post_meta' ) ) {
	function update_post_meta( $id, $chiave, $valore ) {
		$GLOBALS['__meta'][ (int) $id ][ (string) $chiave ] = array( $valore );
		return true;
	}
}
if ( ! function_exists( 'delete_post_meta' ) ) {
	function delete_post_meta( $id, $chiave ) {
		unset( $GLOBALS['__meta'][ (int) $id ][ (string) $chiave ] );
		return true;
	}
}
if ( ! function_exists( 'get_posts' ) ) {
	function get_posts( $args = array() ) {
		$ids = array();
		foreach ( array_keys( $GLOBALS['__post'] ) as $id ) {
			$ids[] = (int) $id;
		}
		return $ids;
	}
}
if ( ! function_exists( 'wp_update_post' ) ) {
	function wp_update_post( $data = array(), $wp_error = false ) {
		$id = isset( $data['ID'] ) ? (int) $data['ID'] : 0;
		if ( $id > 0 && isset( $GLOBALS['__post'][ $id ] ) && is_object( $GLOBALS['__post'][ $id ] ) ) {
			foreach ( (array) $data as $k => $v ) {
				if ( 'ID' === $k ) { continue; }
				$GLOBALS['__post'][ $id ]->$k = $v;
			}
		}
		return $id;
	}
}
/* Finti di WordPress per la prova. */
if ( ! function_exists( 'absint' ) ) { function absint( $v ) { return abs( (int) $v ); } }
if ( ! function_exists( 'esc_js' ) ) { function esc_js( $text ) { return str_replace( array( "\\", "'" ), array( "\\\\", "\\'" ), (string) $text ); } }
if ( ! function_exists( 'wp_json_encode' ) ) { function wp_json_encode( $data, $flags = 0, $depth = 512 ) { return json_encode( $data ); } }
if ( ! function_exists( 'wp_send_json_success' ) ) { function wp_send_json_success( $data = null, $status_code = null ) { $GLOBALS['__json_success'] = $data; return $data; } }
if ( ! function_exists( 'wp_send_json_error' ) ) { function wp_send_json_error( $data = null, $status_code = null ) { $GLOBALS['__json_error'] = array( 'data' => $data, 'status' => $status_code ); return $data; } }
if ( ! function_exists( 'check_ajax_referer' ) ) { function check_ajax_referer( $action = '-1', $query_arg = false, $die = true ) { return true; } }
if ( ! function_exists( 'wp_die' ) ) { function wp_die( $message = '', $title = '', $args = array() ) { throw new RuntimeException( (string) $message ); } }
if ( ! function_exists( 'wp_safe_redirect' ) ) { function wp_safe_redirect( $location, $status = 302 ) { $GLOBALS['__redirect'] = $location; return true; } }
if ( ! function_exists( 'mee_lang_wpml_tabella_esiste' ) ) { function mee_lang_wpml_tabella_esiste( $nome ) { return in_array( (string) $nome, (array) ( $GLOBALS['__tabelle_esistenti'] ?? array() ), true ); } }
if ( ! function_exists( 'mee_lang_wpml_tabella' ) ) { function mee_lang_wpml_tabella( $nome ) { return ( $GLOBALS['__wpdb_prefix'] ?? 'wp_' ) . (string) $nome; } }

require __DIR__ . '/../includes/lingue.php';
require __DIR__ . '/../includes/relazioni.php';
require __DIR__ . '/../includes/controllo-gruppi.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

function crea_post( $id, $titolo, $contenuto, $lingua ) {
	$GLOBALS['__post'][ $id ] = (object) array(
		'ID' => $id, 'post_type' => 'page', 'post_status' => 'publish',
		'post_title' => $titolo, 'post_content' => $contenuto, 'post_excerpt' => '', 'post_name' => sanitize_title( $titolo ),
		'post_author' => 1, 'post_modified_gmt' => $GLOBALS['__data_base'],
	);
	update_post_meta( $id, 'mee_lang', $lingua );
}

function ml_reset_scenario() {
	$GLOBALS['__post']          = array();
	$GLOBALS['__meta']          = array();
	$GLOBALS['__opzioni']       = array();
	$GLOBALS['__prossimo_id']   = 100;
	$GLOBALS['__cestinati']     = array();
	$GLOBALS['__termini']       = array();
	$GLOBALS['__tassonomie']    = array();
	$GLOBALS['__icl_translations'] = array();
	unset( $GLOBALS['mee_lang_controllo_fonte'] );
	unset( $GLOBALS['mee_lang_controllo_lingua'] );
	unset( $GLOBALS['mee_lang_controllo_forced_empty'] );
}

/* Scenario (a): pagina pubblicata senza riga WPML. */
ml_reset_scenario();
crea_post( 2032, 'NoWeapon.world - mobile', '<!-- wp:paragraph --><p>x</p><!-- /wp:paragraph -->', 'it' );
$GLOBALS['__icl_translations'] = array();
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'it' );

$problemi_a = mee_lang_controllo_gruppi();
$trovato_a = false;
$chiave_a = '';
$testo_a = '';
foreach ( $problemi_a as $p ) {
	if ( isset( $p['tipo'] ) && 'nascosta_prima' === (string) $p['tipo'] ) {
		$trovato_a = true;
		$chiave_a  = isset( $p['chiave'] ) ? (string) $p['chiave'] : '';
		$testo_a   = isset( $p['testo'] ) ? (string) $p['testo'] : '';
	}
}
ok( $trovato_a, 'pagina pubblicata senza riga WPML: problema nascosta_prima' );
ok( false !== strpos( $testo_a, 'NoWeapon.world - mobile' ), 'il testo contiene il titolo' );
ok( false !== strpos( $testo_a, 'hidden before' ), 'il testo dice che prima era nascosta' );

/* Scenario (b): pagina con la sua riga WPML. */
ml_reset_scenario();
crea_post( 2032, 'NoWeapon.world - mobile', '<!-- wp:paragraph --><p>x</p><!-- /wp:paragraph -->', 'it' );
$GLOBALS['__icl_translations'] = array( 2032 );
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'it' );

$problemi_b = mee_lang_controllo_gruppi();
$trovato_b = false;
foreach ( $problemi_b as $p ) {
	if ( isset( $p['tipo'] ) && 'nascosta_prima' === (string) $p['tipo'] ) {
		$trovato_b = true;
	}
}
ok( ! $trovato_b, 'pagina con la sua riga WPML: nessun nascosta_prima' );

/* Scenario (c): «Nascondila» mette in bozza e non cancella. */
ml_reset_scenario();
crea_post( 2032, 'NoWeapon.world - mobile', '<!-- wp:paragraph --><p>x</p><!-- /wp:paragraph -->', 'it' );
$GLOBALS['__icl_translations'] = array();
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'it' );

$problemi_c = mee_lang_controllo_gruppi();
$chiave_c = '';
foreach ( $problemi_c as $p ) {
	if ( isset( $p['tipo'] ) && 'nascosta_prima' === (string) $p['tipo'] ) {
		$chiave_c = isset( $p['chiave'] ) ? (string) $p['chiave'] : '';
	}
}
ok( '' !== $chiave_c, 'chiave del problema presente' );

mee_lang_controllo_gruppi_applica( $chiave_c );

ok( isset( $GLOBALS['__post'][2032] ), 'la pagina non e\' stata cancellata' );
ok( 'draft' === (string) get_post_status( 2032 ), '«Nascondila» mette la pagina in bozza' );

/* [23/11/2026] Revisione wordpress.org: senza edit_post sulla pagina «Nascondila» non la tocca. */
ml_reset_scenario();
crea_post( 2032, 'NoWeapon.world - mobile', '<!-- wp:paragraph --><p>x</p><!-- /wp:paragraph -->', 'it' );
$GLOBALS['__icl_translations'] = array();
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'it' );
$GLOBALS['__vietati'] = array( 2032 );
ok( 0 === mee_lang_controllo_gruppi_applica( $chiave_c ) && 'draft' !== (string) get_post_status( 2032 ), 'senza permesso sulla pagina «Nascondila» non la mette in bozza' );
$GLOBALS['__vietati'] = array();

/* Scenario (d): due post pubblicati con lo stesso slug, uno senza riga WPML:
   NON esce 'nascosta_prima'. */
ml_reset_scenario();
crea_post( 520, 'filippo moroni', '<!-- wp:paragraph --><p>x</p><!-- /wp:paragraph -->', 'it' );
crea_post( 1476, 'filippo moroni', '<!-- wp:paragraph --><p>y</p><!-- /wp:paragraph -->', 'it' );
$GLOBALS['__icl_translations'] = array( 520 );
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'it' );

$problemi_d = mee_lang_controllo_gruppi();
$trovato_d = false;
foreach ( $problemi_d as $p ) {
	if ( isset( $p['tipo'] ) && 'nascosta_prima' === (string) $p['tipo'] ) {
		$trovato_d = true;
	}
}
ok( ! $trovato_d, 'due post pubblicati con lo stesso slug, uno senza riga WPML: nessun nascosta_prima' );

/* Scenario (e): le chiavi nascosta_prima non sono in chiavi correggibili. */
ml_reset_scenario();
crea_post( 2032, 'NoWeapon.world - mobile', '<!-- wp:paragraph --><p>x</p><!-- /wp:paragraph -->', 'it' );
$GLOBALS['__icl_translations'] = array();
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'it' );
$problemi_e = mee_lang_controllo_gruppi();
$chiavi_e = mee_lang_controllo_gruppi_chiavi_correggibili( $problemi_e );
$nascoste_e = array();
foreach ( $problemi_e as $p ) {
	if ( isset( $p['tipo'] ) && 'nascosta_prima' === (string) $p['tipo'] && isset( $p['chiave'] ) ) {
		$nascoste_e[] = (string) $p['chiave'];
	}
}
$intersezione_e = array_intersect( $chiavi_e, $nascoste_e );
ok( empty( $intersezione_e ), 'le chiavi nascosta_prima non sono in chiavi correggibili' );

echo "\\n";
exit( $ko > 0 ? 1 : 0 );
