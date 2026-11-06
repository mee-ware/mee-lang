<?php
/**
 * Prova della nuova opzione del selettore: nome intero o sigla della lingua.
 */

define( 'ABSPATH', __DIR__ . '/' );

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

$GLOBALS['__option']   = array();
$GLOBALS['__links']    = array();
$GLOBALS['__corrente'] = 'it';
$GLOBALS['__admin']    = false;

if ( ! function_exists( 'get_option' ) ) {
	function get_option( $nome, $ripiego = false ) { return $GLOBALS['__option'][ $nome ] ?? $ripiego; }
}
if ( ! function_exists( 'update_option' ) ) { function update_option( $k, $v ) { $GLOBALS['__option'][ $k ] = $v; return true; } }
if ( ! function_exists( 'delete_option' ) ) { function delete_option( $k ) { unset( $GLOBALS['__option'][ $k ] ); return true; } }
if ( ! function_exists( 'is_admin' ) ) { function is_admin() { return (bool) $GLOBALS['__admin']; } }
if ( ! function_exists( 'esc_html' ) ) { function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); } }
if ( ! function_exists( 'esc_attr' ) ) { function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); } }
if ( ! function_exists( 'esc_url' ) ) { function esc_url( $t ) { return str_replace( '&', '&#038;', (string) $t ); } }
if ( ! function_exists( '__' ) ) { function __( $t, $d = null ) { return $t; } }
if ( ! function_exists( 'esc_attr__' ) ) { function esc_attr__( $t, $d = null ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); } }
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $tag, $valore ) { return $valore; }
}
if ( ! function_exists( 'add_filter' ) ) { function add_filter() { return true; } }
if ( ! function_exists( 'add_action' ) ) { function add_action() { return true; } }
if ( ! function_exists( 'add_shortcode' ) ) { function add_shortcode() { return true; } }

if ( ! function_exists( 'mee_lang_links_traduzioni' ) ) {
	function mee_lang_links_traduzioni( $post_id ) { unset( $post_id ); return $GLOBALS['__links']; }
}
if ( ! function_exists( 'mee_lang_lingua_corrente' ) ) {
	function mee_lang_lingua_corrente() { return (string) $GLOBALS['__corrente']; }
}
if ( ! function_exists( 'mee_lang_post_corrente_id' ) ) {
	function mee_lang_post_corrente_id() { return 20; }
}
if ( ! function_exists( 'mee_lang_nome_nativo' ) ) {
	function mee_lang_nome_nativo( $codice ) {
		$nomi = array( 'it' => 'Italiano', 'en' => 'English', 'nl' => 'Nederlands' );
		return $nomi[ $codice ] ?? '';
	}
}
if ( ! function_exists( 'mee_lang_selettore_bandiere' ) ) {
	function mee_lang_selettore_bandiere() { return array(); }
}

$GLOBALS['__links'] = array(
    'it' => 'https://sito.test/chi-siamo/',
    'en' => 'https://sito.test/chi-siamo-en/',
    'nl' => 'https://sito.test/chi-siamo-nl/',
);

require_once __DIR__ . '/../includes/selettore.php';

echo "\n--- selettore_elenco senza opzione ---\n";
unset( $GLOBALS['__option']['mee_lang_selettore_scritta'] );
$uscita = mee_lang_selettore_elenco();
ok( false !== strpos( $uscita, 'Nederlands' ), 'senza opzione esce Nederlands' );

echo "\n--- selettore_elenco con sigla ---\n";
$GLOBALS['__option']['mee_lang_selettore_scritta'] = 'sigla';
$uscita = mee_lang_selettore_elenco();
ok( false !== strpos( $uscita, 'NL' ), 'con sigla esce NL' );
ok( false === strpos( $uscita, 'Nederlands' ), 'con sigla non esce Nederlands' );

echo "\n--- nel menu con opzione ---\n";
$GLOBALS['__option']['mee_lang_selettore_nel_menu'] = 1;
$GLOBALS['__option']['mee_lang_selettore_come_prima'] = array(
    'ordine'    => array( 'en', 'nl', 'it' ),
    'bandiere'  => 1,
);
unset( $GLOBALS['__option']['mee_lang_selettore_scritta'] );
$args = (object) array( 'theme_location' => 'primary', 'menu_id' => 'mn1' );
$uscita = mee_lang_selettore_nel_menu( '<ul><li>Home</li></ul>', $args );
ok( false !== strpos( $uscita, 'Nederlands' ), 'nel menu senza opzione esce Nederlands' );

$GLOBALS['__option']['mee_lang_selettore_scritta'] = 'sigla';
$args2 = (object) array( 'theme_location' => 'primary', 'menu_id' => 'mn2' );
$uscita2 = mee_lang_selettore_nel_menu( '<ul><li>Home</li></ul>', $args2 );
ok( false !== strpos( $uscita2, 'NL' ), 'nel menu con sigla esce NL' );
ok( false === strpos( $uscita2, 'Nederlands' ), 'nel menu con sigla non esce Nederlands' );

echo "\n";
if ( 0 === $ko ) { echo "TUTTO VERDE\n"; exit( 0 ); }
echo $ko . " prove ROSSE\n";
exit( 1 );
