<?php
/**
 * Arbitro: Carrello, Cassa, Il mio account senza copia tradotta.
 * /it/cart/ non deve finire sull'inglese con un 301: resta sull'indirizzo
 * della lingua e mostra la pagina originale (includes/woocommerce-negozio.php).
 * PHP puro, WordPress finto, come le altre prove.
 */
define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['__locale']  = 'en_US';
$GLOBALS['__opzioni'] = array(
	'mee_lang_lingue'               => array( 'it', 'de' ),
	'woocommerce_cart_page_id'      => 10,
	'woocommerce_checkout_page_id'  => 11,
	'woocommerce_myaccount_page_id' => 12,
);
$GLOBALS['__post'] = array(
	10 => (object) array( 'ID' => 10, 'post_name' => 'cart', 'post_status' => 'publish', 'post_type' => 'page' ),
	11 => (object) array( 'ID' => 11, 'post_name' => 'checkout', 'post_status' => 'publish', 'post_type' => 'page' ),
	12 => (object) array( 'ID' => 12, 'post_name' => 'my-account', 'post_status' => 'draft', 'post_type' => 'page' ),
);
$GLOBALS['__meta']     = array();
$GLOBALS['__ganci']    = array();
$GLOBALS['__rimossi']  = array();
$GLOBALS['__queried']  = 0;
$GLOBALS['__is_admin'] = false;

function get_option( $n, $d = false ) { return array_key_exists( $n, $GLOBALS['__opzioni'] ) ? $GLOBALS['__opzioni'][ $n ] : $d; }
function update_option( $n, $v ) { $GLOBALS['__opzioni'][ $n ] = $v; return true; }
function get_locale() { return $GLOBALS['__locale']; }
function is_admin() { return $GLOBALS['__is_admin']; }
function get_queried_object_id() { return (int) $GLOBALS['__queried']; }
function get_post( $p = 0 ) { $id = is_object( $p ) ? (int) $p->ID : (int) $p; return $GLOBALS['__post'][ $id ] ?? null; }
function get_post_status( $id ) { $p = $GLOBALS['__post'][ (int) $id ] ?? null; return $p ? $p->post_status : false; }
function get_post_type( $id ) { $p = $GLOBALS['__post'][ (int) $id ] ?? null; return $p ? $p->post_type : false; }
function get_post_meta( $id, $k = '', $s = false ) { return ''; }
function get_posts( $a = array() ) { return array(); }
function get_post_types( $a = array(), $o = 'names' ) { return array( 'post' => 'post', 'page' => 'page' ); }
function trailingslashit( $s ) { return rtrim( (string) $s, '/\\' ) . '/'; }
function wp_parse_url( $u, $c = -1 ) { return parse_url( (string) $u, $c ); }
function home_url( $p = '' ) { return 'https://sito.test' . ( '' === $p ? '' : '/' . ltrim( $p, '/' ) ); }
function add_filter( $t, $c, $p = 10, $a = 1 ) { $GLOBALS['__ganci'][ $t ][] = array( $c, $p ); return true; }
function add_action( $t, $c, $p = 10, $a = 1 ) { return add_filter( $t, $c, $p, $a ); }
function remove_action( $t, $c, $p = 10 ) { $GLOBALS['__rimossi'][] = $t . ':' . $c; return true; }
function apply_filters( $t, $v ) { return $v; }
function __return_false() { return false; }

require __DIR__ . '/../includes/lingue.php';
require __DIR__ . '/../includes/relazioni.php';
require __DIR__ . '/../includes/url.php';
require __DIR__ . '/../includes/woocommerce-negozio.php';

$ko = 0;
function ok( $c, $d ) { global $ko; if ( $c ) { echo "  ok   $d\n"; } else { echo "  NO   $d\n"; $ko++; } }

/* La catena vera: prima il nostro filtro (prio 5), poi quello di Woo (prio 6). */
function catena( $vars ) {
	$vars = mee_lang_url_risolvi( $vars );
	if ( function_exists( 'mee_lang_woo_cassa_risolvi' ) ) { $vars = mee_lang_woo_cassa_risolvi( $vars ); }
	return $vars;
}

echo "== /it/cart/ senza copia ==\n";
$v = catena( array( 'mee_lang_lingua' => 'it', 'mee_lang_percorso' => 'cart' ) );
ok( 10 === ( $v['page_id'] ?? 0 ), 'la richiesta si risolve sulla pagina originale del carrello' );
ok( ! isset( $v['error'] ), 'e non resta il 404 (da cui WordPress indovina e manda all\'inglese)' );

echo "== anche con l'indirizzo letto a mano (regole non ancora salvate) ==\n";
$_SERVER['REQUEST_URI'] = '/it/checkout/';
$v = catena( array() );
ok( 11 === ( $v['page_id'] ?? 0 ), '/it/checkout/ senza variabili: pagina originale della cassa' );

echo "== casi che NON devono cambiare ==\n";
$v = catena( array( 'mee_lang_lingua' => 'it', 'mee_lang_percorso' => 'my-account' ) );
ok( ! isset( $v['page_id'] ) && '404' === ( $v['error'] ?? '' ), 'pagina in bozza: resta il 404 di prima' );
$v = catena( array( 'mee_lang_lingua' => 'it', 'mee_lang_percorso' => 'pagina-che-non-esiste' ) );
ok( ! isset( $v['page_id'] ) && '404' === ( $v['error'] ?? '' ), 'una pagina qualunque inesistente resta 404' );
$v = catena( array( 'page_id' => 99, 'mee_lang_lingua' => 'it', 'mee_lang_percorso' => 'cart' ) );
ok( 99 === $v['page_id'], 'se la copia tradotta esiste (gia\' risolta) non si tocca' );
$v = catena( array( 'mee_lang_lingua' => 'xx', 'mee_lang_percorso' => 'cart' ) );
ok( ! isset( $v['page_id'] ), 'lingua non attiva: nessuna risoluzione' );
$GLOBALS['__is_admin'] = true;
$v = catena( array( 'mee_lang_lingua' => 'it', 'mee_lang_percorso' => 'cart' ) );
ok( ! isset( $v['page_id'] ), 'nel pannello non si tocca niente' );
$GLOBALS['__is_admin'] = false;

echo "== il rimando verso l'indirizzo senza lingua ==\n";
$_SERVER['REQUEST_URI'] = '/it/cart/';
$GLOBALS['__queried'] = 10;
mee_lang_woo_cassa_senza_rimando();
ok( in_array( 'template_redirect:mee_lang_url_redirect_canonico', $GLOBALS['__rimossi'], true ), '/it/cart/: spento il rimando di mee-lang a /cart/' );
ok( ! empty( $GLOBALS['__ganci']['redirect_canonical'] ), '/it/cart/: spento anche redirect_canonical di WordPress' );
$GLOBALS['__rimossi'] = array();
$GLOBALS['__ganci']['redirect_canonical'] = array();
$_SERVER['REQUEST_URI'] = '/cart/';
mee_lang_woo_cassa_senza_rimando();
ok( empty( $GLOBALS['__rimossi'] ), '/cart/ (lingua del sito): il rimando resta com\'era' );
$_SERVER['REQUEST_URI'] = '/it/chi-siamo/';
$GLOBALS['__queried'] = 55;
mee_lang_woo_cassa_senza_rimando();
ok( empty( $GLOBALS['__rimossi'] ), 'una pagina che non e\' di WooCommerce: il rimando resta' );

echo "== i ganci ==\n";
$tag = array();
foreach ( $GLOBALS['__ganci'] as $t => $l ) {
	foreach ( $l as $g ) {
		$tag[] = $t . ':' . $g[0] . ':' . $g[1];
	}
}
ok( in_array( 'request:mee_lang_woo_cassa_risolvi:6', $tag, true ), 'filtro request dopo quello di url.php (prio 6 contro 5)' );
ok( in_array( 'template_redirect:mee_lang_woo_cassa_senza_rimando:0', $tag, true ), 'template_redirect prio 0, prima di url.php (prio 1)' );

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
