<?php
/**
 * Arbitro per il collegamento di una pagina esistente (includes/relazioni.php).
 *
 * PHP puro con il WordPress finto scritto a mano, come le prove di mee-table:
 * la prova si deve poter lanciare senza WordPress. Regole che si verificano:
 * - una pagina esistente si puo' collegare a un gruppo come traduzione in una
 *   lingua, aggiornando il meta di entrambe le pagine;
 * - dopo il collegamento le due pagine vedono lo stesso gruppo;
 * - scollegando, la pagina lascia il gruppo, tiene la sua lingua e resta sola.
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
$GLOBALS['__data_base']       = '2026-11-01 09:00:00';
$GLOBALS['__query_get_posts'] = 0;
$GLOBALS['__args_get_posts']  = array();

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
if ( ! function_exists( 'esc_attr' ) ) { function esc_attr( $s ) { return $s; } }
if ( ! function_exists( 'esc_html' ) ) { function esc_html( $s ) { return $s; } }
if ( ! function_exists( 'sanitize_key' ) ) { function sanitize_key( $k ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $k ) ); } }
if ( ! function_exists( 'sanitize_text_field' ) ) { function sanitize_text_field( $t ) { return trim( (string) $t ); } }
if ( ! function_exists( 'wp_unslash' ) ) { function wp_unslash( $v ) { return is_string( $v ) ? stripslashes( $v ) : $v; } }
if ( ! function_exists( 'sanitize_title' ) ) { function sanitize_title( $t ) { return strtolower( preg_replace( '/[^a-z0-9\-]+/i', '-', (string) $t ) ); } }
if ( ! function_exists( 'maybe_unserialize' ) ) {
	function maybe_unserialize( $v ) {
		if ( ! is_string( $v ) ) { return $v; }
		$prova = @unserialize( $v );
		return false === $prova && 'b:0;' !== $v ? $v : $prova;
	}
}
if ( ! function_exists( 'wp_strip_all_tags' ) ) { function wp_strip_all_tags( $t ) { return strip_tags( (string) $t ); } }
if ( ! function_exists( 'current_user_can' ) ) { function current_user_can( $cap, $id = 0 ) { return ! in_array( (int) $id, $GLOBALS['__vietati'] ?? array(), true ); } }
if ( ! function_exists( 'wp_verify_nonce' ) ) { function wp_verify_nonce( $n, $a ) { return 'buono' === $n && 'mee_lang_collega' === $a; } }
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
if ( ! function_exists( 'wp_insert_post' ) ) {
	function wp_insert_post( $dati, $wp_error = false ) {
		$id = (int) $GLOBALS['__prossimo_id']++;
		$GLOBALS['__post'][ $id ] = (object) array(
			'ID'           => $id,
			'post_type'    => (string) ( $dati['post_type'] ?? 'post' ),
			'post_status'  => (string) ( $dati['post_status'] ?? 'draft' ),
			'post_title'   => (string) ( $dati['post_title'] ?? '' ),
			'post_content' => (string) ( $dati['post_content'] ?? '' ),
			'post_excerpt' => (string) ( $dati['post_excerpt'] ?? '' ),
			'post_name'    => (string) ( $dati['post_name'] ?? '' ),
			'post_author'  => (int) ( $dati['post_author'] ?? 1 ),
			'post_modified_gmt' => (string) $GLOBALS['__data_base'],
		);
		return $id;
	}
}
if ( ! function_exists( 'get_posts' ) ) {
	function get_posts( $args = array() ) {
		$ids       = array();
		$post_type = (string) ( $args['post_type'] ?? 'post' );
		foreach ( $GLOBALS['__post'] as $id => $p ) {
			if ( 'any' !== $post_type && (string) $p->post_type !== $post_type ) { continue; }
			$ids[] = (int) $id;
		}
		return $ids;
	}
}
require __DIR__ . '/../includes/lingue.php';
require __DIR__ . '/../includes/relazioni.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

$p0 = 10;
$GLOBALS['__post'][ $p0 ] = (object) array(
	'ID' => $p0, 'post_type' => 'page', 'post_status' => 'publish',
	'post_title' => 'Home italiana', 'post_content' => 'testo', 'post_excerpt' => 'r', 'post_name' => 'home',
	'post_author' => 1, 'post_modified_gmt' => $GLOBALS['__data_base'],
);

$p1 = 20;
$GLOBALS['__post'][ $p1 ] = (object) array(
	'ID' => $p1, 'post_type' => 'page', 'post_status' => 'publish',
	'post_title' => 'Existing English', 'post_content' => 'text', 'post_excerpt' => 'r', 'post_name' => 'existing-english',
	'post_author' => 1, 'post_modified_gmt' => $GLOBALS['__data_base'],
);

ok( true === mee_lang_collega( $p0, $p1, 'en' ), 'collegare una pagina esistente riesce' );
ok( 'en' === (string) get_post_meta( $p1, 'mee_lang', true ), 'la pagina collegata prende la lingua en' );
$g0 = mee_lang_gruppo( $p0 );
$g1 = mee_lang_gruppo( $p1 );
ok( isset( $g0['it'] ) && (int) $g0['it'] === $p0 && isset( $g0['en'] ) && (int) $g0['en'] === $p1, 'il gruppo della base contiene entrambe' );
ok( $g0 === $g1, 'le due pagine condividono lo stesso gruppo' );
ok( '' !== (string) get_post_meta( $p1, 'mee_lang_base', true ), 'la pagina collegata ha il meta base' );
ok( '' !== (string) get_post_meta( $p1, 'mee_lang_impronta', true ), 'la pagina collegata ha l impronta' );

ok( true === mee_lang_scollega( $p1 ), 'scollegare riesce' );
ok( 'en' === (string) get_post_meta( $p1, 'mee_lang', true ), 'dopo lo scollegamento la lingua resta en' );
ok( ! isset( $GLOBALS['__meta'][ $p1 ]['mee_lang_gruppo'] ), 'la pagina scollegata non ha piu il gruppo' );
ok( ! isset( $GLOBALS['__meta'][ $p1 ]['mee_lang_base'] ), 'la pagina scollegata non ha piu il base' );
$g0b = mee_lang_gruppo( $p0 );
ok( count( $g0b ) === 1 && isset( $g0b['it'] ) && (int) $g0b['it'] === $p0, 'la base resta sola nel suo gruppo' );
$g1b = mee_lang_gruppo( $p1 );
ok( count( $g1b ) === 1 && isset( $g1b['en'] ) && (int) $g1b['en'] === $p1, 'la pagina scollegata resta sola nella sua lingua' );


/* [23/11/2026] Revisione wordpress.org: mee_lang_collega riscrive il gruppo su OGNI membro, quindi serve edit_post su
   ognuno (tutto o niente); con la lingua presa da $_REQUEST il nonce si verifica sempre e per primo. */
$p2 = 30;
$GLOBALS['__post'][ $p2 ] = (object) array(
	'ID' => $p2, 'post_type' => 'page', 'post_status' => 'publish',
	'post_title' => 'Nederlands', 'post_content' => 'tekst', 'post_excerpt' => 'r', 'post_name' => 'nl',
	'post_author' => 1, 'post_modified_gmt' => $GLOBALS['__data_base'],
);
ok( true === mee_lang_collega( $p0, $p2, 'nl' ), 'collegare la pagina nl riesce' );
$prima_meta = $GLOBALS['__meta'];
$GLOBALS['__vietati'] = array( $p2 );
ok( false === mee_lang_collega( $p0, $p1, 'en' ), 'senza permesso su un membro gia\' nel gruppo il collegamento si ferma' );
ok( $prima_meta === $GLOBALS['__meta'], 'e non scrive niente su nessuna pagina (tutto o niente)' );
$GLOBALS['__vietati'] = array();
$_REQUEST['mee_lang_collega_lingua'] = 'en';
ok( false === mee_lang_collega( $p0, $p1 ), 'lingua dalla richiesta senza nonce: niente' );
$_REQUEST['_wpnonce'] = 'cattivo';
ok( false === mee_lang_collega( $p0, $p1 ), 'lingua dalla richiesta con nonce sbagliato: niente' );
unset( $_REQUEST['mee_lang_collega_lingua'] );
ok( false === mee_lang_collega( $p0, $p1 ), 'nessuna lingua e nonce sbagliato: niente' );
$_REQUEST['mee_lang_collega_lingua'] = 'en';
$_REQUEST['_wpnonce'] = 'buono';
ok( true === mee_lang_collega( $p0, $p1 ), 'lingua dalla richiesta con nonce giusto: collega come prima' );
$_REQUEST = array();
echo "\n";
exit( $ko > 0 ? 1 : 0 );
