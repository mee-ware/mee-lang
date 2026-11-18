<?php
define( 'ABSPATH', __DIR__ . '/' );

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

$GLOBALS['__option']   = array();
$GLOBALS['__links']    = array();
$GLOBALS['__corrente'] = 'it';
$GLOBALS['__admin']    = false;

function get_option( $k, $d = false ) { return $GLOBALS['__option'][ $k ] ?? $d; }
function delete_option( $k ) { unset( $GLOBALS['__option'][ $k ] ); return true; }
function update_option( $k, $v ) { $GLOBALS['__option'][ $k ] = $v; return true; }
function is_admin() { return (bool) $GLOBALS['__admin']; }
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $t ) { return str_replace( '&', '&#038;', (string) $t ); }
function __( $t, $d = null ) { return $t; }
function esc_attr__( $t, $d = null ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function apply_filters( $tag, $valore ) { return $valore; }
function add_filter() { return true; }
function add_action() { return true; }
function add_shortcode() { return true; }

function mee_lang_links_traduzioni( $post_id ) { unset( $post_id ); return $GLOBALS['__links']; }
function mee_lang_lingua_corrente() { return (string) $GLOBALS['__corrente']; }
function mee_lang_post_corrente_id() { return 20; }
function mee_lang_nome_nativo( $codice ) {
    $nomi = array( 'it' => 'Italiano', 'en' => 'English', 'nl' => 'Nederlands' );
    return $nomi[ $codice ] ?? '';
}
function mee_lang_selettore_bandiere() { return array(); }

require_once __DIR__ . '/../includes/lettori-wpml.php';
require_once __DIR__ . '/../includes/selettore.php';

echo "\n--- mee_lang_wpml_selettore ---\n";
$props = array( 'display_flags' => 1, 'display_names_in_native_lang' => 1 );
$slot  = array( "\0WPML_LS_Slot\0properties" => $props );
$GLOBALS['__option']['wpml_language_switcher'] = array(
    'languages_order' => array( 'en', 'nl', 'it' ),
    'menus'           => array( 5 => $slot ),
);
$res = mee_lang_wpml_selettore();
ok( is_array( $res ) && isset( $res['ordine'] ) && array( 'en', 'nl', 'it' ) === $res['ordine'], 'ordine en,nl,it' );
ok( ! empty( $res['bandiere'] ) && ! empty( $res['nomi'] ), 'bandiere e nomi true' );

$GLOBALS['__option']['wpml_language_switcher'] = array();
ok( array() === mee_lang_wpml_selettore(), 'senza opzione array vuoto' );

echo "\n--- voci ordinate ---\n";
$props = array( 'display_flags' => 1, 'display_names_in_native_lang' => 1 );
$slot  = array( "\0WPML_LS_Slot\0properties" => $props );
$GLOBALS['__option']['wpml_language_switcher'] = array(
    'languages_order' => array( 'en', 'nl', 'it' ),
    'menus'           => array( 5 => $slot ),
);
$GLOBALS['__option']['mee_lang_selettore_come_prima'] = mee_lang_wpml_selettore();
$GLOBALS['__links'] = array(
    'it' => 'https://sito.test/chi-siamo/',
    'en' => 'https://sito.test/chi-siamo-en/',
    'nl' => 'https://sito.test/chi-siamo-nl/',
);
$GLOBALS['__corrente'] = 'it';
$voci = mee_lang_selettore_voci( 20 );
$codici = array();
foreach ( $voci as $v ) { $codici[] = $v['codice']; }
ok( array( 'en', 'nl', 'it' ) === $codici, 'le voci seguono ordine en,nl,it' );

echo "\n--- nel menu con opzione ---\n";
$GLOBALS['__option']['mee_lang_selettore_nel_menu'] = 1;
$args = (object) array( 'theme_location' => 'primary', 'menu_id' => 'm1' );
$uscita = mee_lang_selettore_nel_menu( '<ul><li>Home</li></ul>', $args );
ok( false !== strpos( $uscita, 'mee-lang-ls-item-en' ), 'classe mee-lang-ls-item-en presente' );
ok( false !== strpos( $uscita, 'mee-lang-ls-native' ), 'classe mee-lang-ls-native presente' );
ok( false !== strpos( $uscita, 'aria-current="page"' ), 'lingua attiva e un a con aria-current' );
ok( false !== strpos( $uscita, '<a ' ), 'lingua attiva e un a' );

echo "\n--- senza opzione nessun mee-lang-ls ---\n";
unset( $GLOBALS['__option']['mee_lang_selettore_come_prima'] );
$GLOBALS['__links'] = array(
    'it' => 'https://sito.test/chi-siamo/',
    'en' => 'https://sito.test/chi-siamo-en/',
);
$args2 = (object) array( 'theme_location' => 'primary', 'menu_id' => 'm2' );
$uscita2 = mee_lang_selettore_nel_menu( '<ul><li>Home</li></ul>', $args2 );
ok( false === strpos( $uscita2, 'mee-lang-ls' ), 'senza opzione nessun testo mee-lang-ls' );

echo "\n";
if ( 0 === $ko ) { echo "TUTTO VERDE\n"; exit( 0 ); }
echo $ko . " prove ROSSE\n";
exit( 1 );