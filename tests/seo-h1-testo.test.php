<?php
define( 'ABSPATH', __DIR__ . '/' );

/* Minimal stubs like seo.test.php */
if ( ! function_exists( 'get_post_field' ) ) { function get_post_field( $f, $id ) { return $GLOBALS['__post_content'][ (int) $id ] ?? ''; } }
if ( ! function_exists( 'get_post' ) ) { function get_post( $id = 0 ) { return null; } }
if ( ! function_exists( 'get_posts' ) ) { function get_posts( $a = array() ) { return array(); } }
if ( ! function_exists( 'get_post_meta' ) ) { function get_post_meta( $id, $k = '', $s = false ) { return ''; } }
if ( ! function_exists( 'update_post_meta' ) ) { function update_post_meta( $id, $k, $v ) { return true; } }
if ( ! function_exists( 'sanitize_key' ) ) { function sanitize_key( $k ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $k ) ); } }
if ( ! function_exists( 'add_action' ) ) { function add_action( $t, $c, $p = 10, $a = 1 ) { return true; } }
if ( ! function_exists( 'add_filter' ) ) { function add_filter( $t, $c, $p = 10, $a = 1 ) { return true; } }
if ( ! function_exists( 'apply_filters' ) ) { function apply_filters( $t, $v ) { return $v; } }
if ( ! function_exists( 'mee_lang_lingua_del_post' ) ) { function mee_lang_lingua_del_post( $id ) { return 'it'; } }

if ( ! function_exists( 'wp_strip_all_tags' ) ) { function wp_strip_all_tags( $t ) { return strip_tags( (string) $t ); } }
require __DIR__ . '/../includes/seo.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

$normale = '<h1>Open Call for Artists now open until March 9 2026</h1>';
$lungo   = str_repeat( 'A', 120 );
$enc     = urlencode( base64_encode( '<h1>' . $lungo . '</h1>' ) );
$contenuto = $normale . ' [td_block_text_with_title title="' . $enc . '"] ';

$testi = mee_lang_seo_h1_testi( $contenuto );
ok( 2 === count( $testi ), 'conta 2 H1 (uno normale, uno codificato)' );
ok( 'Open Call for Artists now open until March 9 2026' === $testi[0], 'primo testo senza tag' );
ok( mb_strlen( $testi[1] ) <= 81, 'secondo testo accorciato a ~80' );

echo $ko === 0 ? "\nTUTTO VERDE\n" : "\n$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
