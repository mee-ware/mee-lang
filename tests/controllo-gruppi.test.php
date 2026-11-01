<?php
/**
 * Arbitro del controllo gruppi (includes/controllo-gruppi.php).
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
if ( ! function_exists( 'maybe_unserialize' ) ) { function maybe_unserialize( $v ) { return $v; } }
if ( ! function_exists( 'wp_strip_all_tags' ) ) { function wp_strip_all_tags( $t ) { return strip_tags( (string) $t ); } }
if ( ! function_exists( 'current_user_can' ) ) { function current_user_can( $cap, $id = 0 ) { return true; } }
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
if ( ! function_exists( 'get_posts' ) ) {
	function get_posts( $args = array() ) {
		$ids = array();
		foreach ( array_keys( $GLOBALS['__post'] ) as $id ) {
			$ids[] = (int) $id;
		}
		return $ids;
	}
}
require __DIR__ . '/../includes/lingue.php';
require __DIR__ . '/../includes/relazioni.php';
require __DIR__ . '/../includes/controllo-gruppi.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

/* Helper per creare un post. */
function crea_post( $id, $titolo, $contenuto, $lingua ) {
	$GLOBALS['__post'][ $id ] = (object) array(
		'ID' => $id, 'post_type' => 'page', 'post_status' => 'publish',
		'post_title' => $titolo, 'post_content' => $contenuto, 'post_excerpt' => '', 'post_name' => sanitize_title( $titolo ),
		'post_author' => 1, 'post_modified_gmt' => $GLOBALS['__data_base'],
	);
	update_post_meta( $id, 'mee_lang', $lingua );
}

$blk = function ( $n, $extra = '' ) {
	$s = '';
	for ( $i = 0; $i < $n; $i++ ) {
		$s .= "<!-- wp:paragraph -->\n<p>" . $extra . str_repeat( 'x', 10 ) . "</p>\n<!-- /wp:paragraph -->\n";
	}
	return $s;
};

$home_it_content = $blk( 7, 'homeit' );
$home_en_content = $blk( 6, 'homeen' );
$suspect_content = "<!-- wp:shortcode -->\n[mee-table]\n<!-- /wp:shortcode -->\n";
$prenota_content = $blk( 2, 'prenota' ) . $suspect_content;
$book_content = $suspect_content;

$home_it = 10; $home_en = 20; $res_de = 30; $res_nl = 40; $res_es = 50;
$book = 70; $prenota = 60;

crea_post( $home_it, 'Home', $home_it_content, 'it' );
crea_post( $home_en, 'Home', $home_en_content, 'en' );
crea_post( $res_de, 'Reservieren', $suspect_content, 'de' );
crea_post( $res_nl, 'Reserveer', $suspect_content, 'nl' );
crea_post( $res_es, 'Reservar', $suspect_content, 'es' );
crea_post( $book, 'Book', $book_content, 'en' );
crea_post( $prenota, 'Prenota', $prenota_content, 'it' );

$gruppo_home = array( 'it' => $home_it, 'en' => $home_en, 'de' => $res_de, 'nl' => $res_nl, 'es' => $res_es );
mee_lang_scrivi_gruppo( $gruppo_home );

$gruppo_book = array( 'en' => $book );
mee_lang_scrivi_gruppo( $gruppo_book );
$gruppo_prenota = array( 'it' => $prenota );
mee_lang_scrivi_gruppo( $gruppo_prenota );

$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'it', 'en', 'de', 'nl', 'es' );

$problemi = mee_lang_controllo_gruppi();
ok( is_array( $problemi ), 'la funzione torna un array' );
ok( count( $problemi ) >= 1, 'racconta almeno un problema' );

$trovato = '';
foreach ( $problemi as $p ) {
	if ( isset( $p['proposta'] ) ) { $trovato .= ' ' . $p['proposta']; }
	if ( isset( $p['testo'] ) ) { $trovato .= ' ' . $p['testo']; }
	if ( isset( $p['gruppi'] ) ) { $trovato .= ' ' . $p['gruppi']; }
}
ok( strpos( $trovato, 'Home it+en' ) !== false, 'propone Home it+en' );
foreach ( array( 'Prenota it', 'Book en', 'Reservieren de', 'Reserveer nl', 'Reservar es' ) as $pezzo ) {
	ok( strpos( $trovato, $pezzo ) !== false, 'nella proposta di Prenota c\'e\' ' . $pezzo );
}
ok( strpos( $trovato, 'manca una lingua' ) === false, 'nessun avviso doppio sui gruppi che la proposta gia\' sistema' );

/* «Correggi così» deve cambiare davvero i gruppi. */
foreach ( $problemi as $p ) {
	if ( ! empty( $p['applica'] ) ) {
		mee_lang_controllo_gruppi_applica( $p['chiave'] );
	}
}
$g = mee_lang_gruppo( $prenota );
ok( isset( $g['de'], $g['nl'], $g['es'] ) && (int) $g['de'] === (int) $res_de, 'dopo «Correggi così» Prenota ha de, nl, es' );
ok( isset( $g['en'] ) && (int) $g['en'] === (int) $book, 'dopo «Correggi così» Book e\' l\'inglese di Prenota' );
$h = mee_lang_gruppo( $home_it );
ok( ! isset( $h['de'] ) && isset( $h['en'] ), 'dopo «Correggi così» la Home resta solo italiano e inglese' );

echo "\n";
exit( $ko > 0 ? 1 : 0 );
