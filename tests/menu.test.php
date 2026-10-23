<?php
/**
 * Arbitro delle VOCI DI MENU (includes/menu.php).
 *
 * Il difetto vero, visto sul WordPress vero il 9/10/2026: su un sito con due
 * lingue il menu del tema mostrava l'originale E le copie tradotte insieme
 * ("Chi siamo", "Chi siamo", "Chi siamo"). Le lingue mescolate: il visitatore
 * tedesco trovava le pagine italiane nel menu.
 *
 * Qui si passa dal filtro vero `get_pages` con i finti di WordPress, e si
 * pretende: sulla pagina italiana restano le pagine italiane, sulla copia
 * inglese restano le inglesi, e in amministrazione non si tocca niente.
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['__locale']  = 'it_IT';
$GLOBALS['__admin']   = false;
$GLOBALS['__queried'] = 20;
$GLOBALS['__post']    = array(
	20 => (object) array( 'ID' => 20, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Chi siamo', 'post_name' => 'chi-siamo' ),
	21 => (object) array( 'ID' => 21, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'About us', 'post_name' => 'about-us' ),
	30 => (object) array( 'ID' => 30, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Contatti', 'post_name' => 'contatti' ),
	40 => (object) array( 'ID' => 40, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Mai tradotta', 'post_name' => 'mai-tradotta' ),
);
$GLOBALS['__meta'] = array(
	20 => array( 'mee_lang' => array( 'it' ), 'mee_lang_gruppo' => array( array( 'it' => 20, 'en' => 21 ) ) ),
	21 => array( 'mee_lang' => array( 'en' ), 'mee_lang_base' => array( 20 ), 'mee_lang_gruppo' => array( array( 'it' => 20, 'en' => 21 ) ) ),
	30 => array( 'mee_lang' => array( 'it' ) ),
	/* 40 non ha il meta: non e' mai passata da mee-lang. */
);
$GLOBALS['__filtri'] = array();

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $tag, $cb, $p = 10, $a = 1 ) { $GLOBALS['__filtri'][ $tag ][] = $cb; return true; }
}
if ( ! function_exists( 'add_action' ) ) { function add_action( $t, $c, $p = 10, $a = 1 ) { return true; } }
if ( ! function_exists( 'do_action' ) ) { function do_action( $t ) { return null; } }
if ( ! function_exists( 'has_filter' ) ) { function has_filter( $tag, $cb = false ) { return ! empty( $GLOBALS['__filtri'][ $tag ] ); } }
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $tag, $valore ) {
		$args = func_get_args();
		if ( empty( $GLOBALS['__filtri'][ $tag ] ) ) {
			return $valore;
		}
		foreach ( $GLOBALS['__filtri'][ $tag ] as $cb ) {
			$valore = call_user_func_array( $cb, array_slice( $args, 1 ) );
		}
		return $valore;
	}
}
if ( ! function_exists( 'is_admin' ) ) { function is_admin() { return (bool) $GLOBALS['__admin']; } }
if ( ! function_exists( 'get_locale' ) ) { function get_locale() { return $GLOBALS['__locale']; } }
if ( ! function_exists( 'get_queried_object_id' ) ) { function get_queried_object_id() { return (int) $GLOBALS['__queried']; } }
if ( ! function_exists( 'is_singular' ) ) { function is_singular() { return true; } }
if ( ! function_exists( 'get_post' ) ) {
	function get_post( $id = 0 ) {
		$id = (int) $id > 0 ? (int) $id : (int) $GLOBALS['__queried'];
		return $GLOBALS['__post'][ $id ] ?? null;
	}
}
if ( ! function_exists( 'get_post_meta' ) ) {
	function get_post_meta( $id, $chiave = '', $singolo = false ) {
		$meta = $GLOBALS['__meta'][ (int) $id ] ?? array();
		if ( '' === $chiave ) { return $meta; }
		$valore = $meta[ $chiave ] ?? array();
		return $singolo ? ( $valore[0] ?? '' ) : $valore;
	}
}
if ( ! function_exists( 'sanitize_key' ) ) { function sanitize_key( $k ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $k ) ); } }
if ( ! function_exists( 'esc_url' ) ) { function esc_url( $u ) { return $u; } }
if ( ! function_exists( 'esc_attr' ) ) { function esc_attr( $s ) { return $s; } }
if ( ! function_exists( 'wp_doing_ajax' ) ) { function wp_doing_ajax() { return false; } }
if ( ! function_exists( 'get_permalink' ) ) { function get_permalink( $id = 0 ) { return 'https://sito.test/' . (int) $id . '/'; } }
require __DIR__ . '/../includes/lingue.php';
require __DIR__ . '/../includes/relazioni.php';
require __DIR__ . '/../includes/lingua-corrente.php';
require __DIR__ . '/../includes/menu.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

/* [24/10/2026] Il menu vero: wp_nav_menu() passa le voci dal filtro wp_nav_menu_objects.
   Ogni voce porta object_id (la pagina), url e title. Ordine del titolare: «implementiamo
   tutto», primo pezzo: il menu nella lingua di chi guarda. */
function voce( $id, $object_id, $titolo, $tipo = 'post_type' ) {
	return (object) array( 'ID' => $id, 'db_id' => $id, 'object_id' => $object_id, 'object' => 'page', 'type' => $tipo, 'title' => $titolo, 'url' => 'https://sito.test/' . $object_id . '/' );
}
function menu_vero() {
	return apply_filters( 'wp_nav_menu_objects', array(
		voce( 1, 20, 'Chi siamo' ),
		voce( 2, 30, 'Contatti' ),
		voce( 3, 40, 'Mai tradotta' ),
		voce( 4, 0, 'Instagram', 'custom' ),
		voce( 5, 20, 'La nostra storia' ),
	), (object) array() );
}

echo "voci di menu nella lingua della pagina\n";
ok( has_filter( 'wp_nav_menu_objects' ) === true, 'il filtro wp_nav_menu_objects e\' agganciato' );

$GLOBALS['__queried'] = 20;
$m = menu_vero();
ok( $m[0]->url === 'https://sito.test/20/' && $m[0]->title === 'Chi siamo', 'sulla pagina italiana la voce resta italiana' );

$GLOBALS['__queried'] = 21;
$m = menu_vero();
ok( count( $m ) === 5, 'nessuna voce sparisce (' . count( $m ) . ')' );
ok( $m[0]->url === 'https://sito.test/21/', 'sulla copia inglese la voce porta alla pagina inglese (' . $m[0]->url . ')' );
ok( $m[0]->title === 'About us', 'e il titolo e\' quello della pagina inglese (' . $m[0]->title . ')' );
ok( $m[1]->url === 'https://sito.test/30/' && $m[1]->title === 'Contatti', 'una pagina senza traduzione inglese resta com\'e\'' );
ok( $m[2]->url === 'https://sito.test/40/', 'una pagina mai tradotta resta com\'e\'' );
ok( $m[3]->title === 'Instagram' && $m[3]->url === 'https://sito.test/0/', 'un link personalizzato non si tocca' );
ok( $m[4]->url === 'https://sito.test/21/', 'una voce col titolo scritto a mano porta comunque alla pagina inglese' );
ok( $m[4]->title === 'La nostra storia', 'ma il titolo scritto a mano dal cliente NON si sostituisce con quello della pagina' );

$GLOBALS['__admin'] = true;
$m = menu_vero();
ok( $m[0]->url === 'https://sito.test/20/', 'IN AMMINISTRAZIONE il menu non si tocca' );
$GLOBALS['__admin'] = false;

ok( apply_filters( 'wp_nav_menu_objects', array(), (object) array() ) === array(), 'un menu vuoto resta vuoto' );

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
