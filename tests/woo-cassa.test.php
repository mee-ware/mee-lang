<?php
if ( ! function_exists( 'esc_url_raw' ) ) { function esc_url_raw( $u ) { return (string) $u; } }
if ( ! function_exists( 'get_option' ) ) { function get_option( $n, $d = false ) { return array_key_exists( $n, $GLOBALS['__opzioni'] ) ? $GLOBALS['__opzioni'][ $n ] : $d; } }
if ( ! function_exists( 'update_option' ) ) { function update_option( $n, $v ) { $GLOBALS['__opzioni'][ $n ] = $v; return true; } }
/**
 * Arbitro: Carrello, Cassa, Il mio account senza copia tradotta.
 * /it/cart/ non deve finire sull'inglese con un 301: resta sull'indirizzo
 * della lingua e mostra la pagina originale (includes/woocommerce-negozio.php).
 * PHP puro, WordPress finto, come le altre prove.
 */
define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['__locale']  = 'it_IT';
$GLOBALS['__opzioni'] = array(
	'woocommerce_cart_page_id'      => 10,
	'woocommerce_checkout_page_id'  => 11,
	'woocommerce_myaccount_page_id' => 12,
);
update_option( 'mee_lang_lingua_traduzione', 'de' );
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

if ( ! function_exists( 'get_locale' ) ) { function get_locale() { return $GLOBALS['__locale']; } }
if ( ! function_exists( 'is_admin' ) ) { function is_admin() { return $GLOBALS['__is_admin']; } }
if ( ! function_exists( 'get_queried_object_id' ) ) { function get_queried_object_id() { return (int) $GLOBALS['__queried']; } }
if ( ! function_exists( 'get_post' ) ) { function get_post( $p = 0 ) { $id = is_object( $p ) ? (int) $p->ID : (int) $p; return $GLOBALS['__post'][ $id ] ?? null; } }
if ( ! function_exists( 'get_post_status' ) ) { function get_post_status( $id ) { $p = $GLOBALS['__post'][ (int) $id ] ?? null; return $p ? $p->post_status : false; } }
if ( ! function_exists( 'get_post_type' ) ) { function get_post_type( $id ) { $p = $GLOBALS['__post'][ (int) $id ] ?? null; return $p ? $p->post_type : false; } }
if ( ! function_exists( 'get_post_meta' ) ) { function get_post_meta( $id, $k = '', $s = false ) { return $GLOBALS['__meta'][ (int) $id ][ $k ] ?? ''; } }
if ( ! function_exists( 'get_posts' ) ) { function get_posts( $a = array() ) { return array(); } }
if ( ! function_exists( 'get_post_types' ) ) { function get_post_types( $a = array(), $o = 'names' ) { return array( 'post' => 'post', 'page' => 'page' ); } }
if ( ! function_exists( 'trailingslashit' ) ) { function trailingslashit( $s ) { return rtrim( (string) $s, '/\\' ) . '/'; } }
if ( ! function_exists( 'wp_parse_url' ) ) { function wp_parse_url( $u, $c = -1 ) { return parse_url( (string) $u, $c ); } }
if ( ! function_exists( 'home_url' ) ) { function home_url( $p = '' ) { return 'https://sito.test' . ( '' === $p ? '' : '/' . ltrim( $p, '/' ) ); } }
if ( ! function_exists( 'add_filter' ) ) { function add_filter( $t, $c, $p = 10, $a = 1 ) { $GLOBALS['__ganci'][ $t ][] = array( $c, $p ); return true; } }
if ( ! function_exists( 'add_action' ) ) { function add_action( $t, $c, $p = 10, $a = 1 ) { return add_filter( $t, $c, $p, $a ); } }
if ( ! function_exists( 'remove_action' ) ) { function remove_action( $t, $c, $p = 10 ) { $GLOBALS['__rimossi'][] = $t . ':' . $c; return true; } }
if ( ! function_exists( 'apply_filters' ) ) { function apply_filters( $t, $v ) { return $v; } }
if ( ! function_exists( '__return_false' ) ) { function __return_false() { return false; } }
if ( ! function_exists( 'has_filter' ) ) { function has_filter( $t, $c = false ) { return false; } }

if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $valore ) { return is_string( $valore ) ? stripslashes( $valore ) : $valore; }
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $valore ) { return trim( (string) $valore ); }
}
require __DIR__ . '/../includes/lingue.php';
require __DIR__ . '/../includes/relazioni.php';
require __DIR__ . '/../includes/url.php';
require __DIR__ . '/../includes/woocommerce-negozio.php';

$ko = 0;
if ( ! function_exists( 'ok' ) ) {
	function ok( $c, $d ) { global $ko; if ( $c ) { echo "  ok   $d\n"; } else { echo "  NO   $d\n"; $ko++; } }
}

/* La catena vera: prima il nostro filtro (prio 5), poi quello di Woo (prio 6). */
if ( ! function_exists( 'catena' ) ) {
	function catena( $vars ) {
		$vars = mee_lang_url_risolvi( $vars );
		if ( function_exists( 'mee_lang_woo_cassa_risolvi' ) ) { $vars = mee_lang_woo_cassa_risolvi( $vars ); }
		return $vars;
	}
}

echo "== /de/cart/ senza copia ==\n";
$v = catena( array( 'mee_lang_lingua' => 'de', 'mee_lang_percorso' => 'cart' ) );
ok( 10 === ( $v['page_id'] ?? 0 ), 'la richiesta si risolve sulla pagina originale del carrello' );
ok( ! isset( $v['error'] ), 'e non resta il 404 (da cui WordPress indovina e manda all\'inglese)' );

echo "== anche con l'indirizzo letto a mano (regole non ancora salvate) ==\n";
$_SERVER['REQUEST_URI'] = '/de/checkout/';
$v = catena( array() );
ok( 11 === ( $v['page_id'] ?? 0 ), '/de/checkout/ senza variabili: pagina originale della cassa' );

echo "== casi che NON devono cambiare ==\n";
$v = catena( array( 'mee_lang_lingua' => 'de', 'mee_lang_percorso' => 'my-account' ) );
ok( ! isset( $v['page_id'] ) && '404' === ( $v['error'] ?? '' ), 'pagina in bozza: resta il 404 di prima' );
$v = catena( array( 'mee_lang_lingua' => 'de', 'mee_lang_percorso' => 'pagina-che-non-esiste' ) );
ok( ! isset( $v['page_id'] ) && '404' === ( $v['error'] ?? '' ), 'una pagina qualunque inesistente resta 404' );
$v = catena( array( 'page_id' => 99, 'mee_lang_lingua' => 'de', 'mee_lang_percorso' => 'cart' ) );
ok( 99 === $v['page_id'], 'se la copia tradotta esiste (gia\' risolta) non si tocca' );
$v = catena( array( 'mee_lang_lingua' => 'xx', 'mee_lang_percorso' => 'cart' ) );
ok( ! isset( $v['page_id'] ), 'lingua non attiva: nessuna risoluzione' );
$GLOBALS['__is_admin'] = true;
$v = catena( array( 'mee_lang_lingua' => 'de', 'mee_lang_percorso' => 'cart' ) );
ok( ! isset( $v['page_id'] ), 'nel pannello non si tocca niente' );
$GLOBALS['__is_admin'] = false;

echo "== il rimando verso l'indirizzo senza lingua ==\n";
$_SERVER['REQUEST_URI'] = '/de/cart/';
$GLOBALS['__queried'] = 10;
mee_lang_woo_cassa_senza_rimando();
ok( in_array( 'template_redirect:mee_lang_url_redirect_canonico', $GLOBALS['__rimossi'], true ), '/de/cart/: spento il rimando di mee-lang a /cart/' );
ok( ! empty( $GLOBALS['__ganci']['redirect_canonical'] ), '/de/cart/: spento anche redirect_canonical di WordPress' );
$GLOBALS['__rimossi'] = array();
$GLOBALS['__ganci']['redirect_canonical'] = array();
$_SERVER['REQUEST_URI'] = '/cart/';
mee_lang_woo_cassa_senza_rimando();
ok( empty( $GLOBALS['__rimossi'] ), '/cart/ (lingua del sito): il rimando resta com\'era' );
$_SERVER['REQUEST_URI'] = '/chi-siamo/';
$GLOBALS['__queried'] = 55;
mee_lang_woo_cassa_senza_rimando();
ok( empty( $GLOBALS['__rimossi'] ), 'una pagina che non e\' di WooCommerce: il rimando resta' );

echo "== [30/10/2026] gli endpoint: /de/my-account/orders/, /de/checkout/order-received/7/ ==\n";
/* WooCommerce registra gli endpoint come variabile => pezzo di indirizzo. */
if ( ! class_exists( 'Prova_Woo_Query' ) ) {
	class Prova_Woo_Query { public function get_query_vars() { return array( 'orders' => 'orders', 'order-received' => 'order-received' ); } }
}
if ( ! class_exists( 'Prova_Woo' ) ) {
	class Prova_Woo { public $query; public function __construct() { $this->query = new Prova_Woo_Query(); } }
}
if ( ! function_exists( 'WC' ) ) {
	function WC() { static $w = null; if ( null === $w ) { $w = new Prova_Woo(); } return $w; }
}
$GLOBALS['__post'][12]->post_status = 'publish';
$v = catena( array( 'mee_lang_lingua' => 'de', 'mee_lang_percorso' => 'my-account/orders' ) );
ok( 12 === ( $v['page_id'] ?? 0 ) && array_key_exists( 'orders', $v ) && '' === $v['orders'] && ! isset( $v['error'] ), '/de/my-account/orders/: pagina dell\'account con l\'endpoint orders' );
$v = catena( array( 'mee_lang_lingua' => 'de', 'mee_lang_percorso' => 'checkout/order-received/7' ) );
ok( 11 === ( $v['page_id'] ?? 0 ) && '7' === ( $v['order-received'] ?? '' ), '/de/checkout/order-received/7/: la cassa con il numero d\'ordine nell\'endpoint' );
$v = catena( array( 'mee_lang_lingua' => 'de', 'mee_lang_percorso' => 'checkout/pagina-inventata' ) );
ok( ! isset( $v['page_id'] ) && '404' === ( $v['error'] ?? '' ), 'un pezzo che non e\' un endpoint di WooCommerce resta 404' );

echo "== [30/10/2026] i link alle pagine di cassa portano la lingua (menu, wc_get_cart_url, endpoint) ==\n";
if ( ! function_exists( 'mee_lang_lingua_corrente' ) ) {
	function mee_lang_lingua_corrente() { return $GLOBALS['__lc']; }
}
$GLOBALS['__lc'] = 'de';
ok( 'https://sito.test/de/cart/' === mee_lang_woo_cassa_page_link( 'https://sito.test/cart/', 10 ), 'sotto /de/ il link al carrello senza copia e\' /de/cart/' );
ok( 'https://sito.test/de/cart/' === mee_lang_woo_cassa_page_link( 'https://sito.test/de/cart/', 10 ), 'senza prefisso doppio se c\'e\' gia\'' );
ok( 'https://sito.test/cart/' === mee_lang_woo_cassa_page_link( 'https://sito.test/cart/', 55 ), 'una pagina che non e\' di WooCommerce non si tocca' );
$GLOBALS['__lc'] = 'it';
ok( 'https://sito.test/cart/' === mee_lang_woo_cassa_page_link( 'https://sito.test/cart/', 10 ), 'nella lingua del sito nessun prefisso' );
$GLOBALS['__lc'] = 'de';
$GLOBALS['__is_admin'] = true;
ok( 'https://sito.test/cart/' === mee_lang_woo_cassa_page_link( 'https://sito.test/cart/', 10 ), 'nel pannello non si tocca' );
$GLOBALS['__is_admin'] = false;

echo "== [30/10/2026] il selettore sulle pagine di cassa mostra TUTTE le lingue attive ==\n";
/* Come WordPress con il nostro filtro page_link: se nessuno chiede l'indirizzo grezzo, quello
   della pagina di cassa esce gia' col prefisso della lingua che si sta guardando (it qui = base). */
if ( ! function_exists( 'get_permalink' ) ) {
	function get_permalink( $id = 0 ) { $u = 'https://sito.test/' . $GLOBALS['__post'][ (int) $id ]->post_name . '/'; return empty( $GLOBALS['mee_lang_permalink_grezzo'] ) ? mee_lang_woo_cassa_page_link( $u, (int) $id ) : $u; }
}
if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( $u ) { return $u; }
}
$lk = mee_lang_woo_links_cassa( array( 'it' => 'https://sito.test/de/cart/' ), 10 );
ok( 'https://sito.test/cart/' === ( $lk['it'] ?? '' ), 'la lingua del sito punta all\'indirizzo senza prefisso' );
ok( 'https://sito.test/de/cart/' === ( $lk['de'] ?? '' ), 'la lingua attiva ha l\'indirizzo con prefisso, anche senza copia' );
$lk = mee_lang_woo_links_cassa( array( 'it' => 'https://sito.test/chi-siamo/' ), 55 );
ok( array( 'it' => 'https://sito.test/chi-siamo/' ) === $lk, 'una pagina che non e\' di cassa resta com\'e\'' );

echo "== [7/11/2026] dalla copia tedesca del carrello (slug proprio) la lingua del sito resta /cart/ (noweapon) ==\n";
$GLOBALS['__post'][20] = (object) array( 'ID' => 20, 'post_name' => 'carrello-de', 'post_status' => 'publish', 'post_type' => 'page' );
$GLOBALS['__meta'][20] = array( 'mee_lang' => 'de', 'mee_lang_base' => 10, 'mee_lang_gruppo' => array( 'it' => 10, 'de' => 20 ) );
$GLOBALS['__meta'][10] = array( 'mee_lang' => 'it', 'mee_lang_gruppo' => array( 'it' => 10, 'de' => 20 ) );
$GLOBALS['__opzioni']['woocommerce_cart_page_id'] = 20; /* l'opzione puo' indicare la copia della lingua che si guarda */
$lk = mee_lang_woo_links_cassa( array( 'it' => 'https://sito.test/de/cart/', 'de' => 'https://sito.test/de/carrello-de/' ), 20 );
ok( 'https://sito.test/cart/' === ( $lk['it'] ?? '' ), 'la lingua del sito punta alla pagina della lingua del sito /cart/, non alla copia tedesca /carrello-de/' );
ok( 'https://sito.test/de/carrello-de/' === ( $lk['de'] ?? '' ), 'la copia tedesca tiene il suo indirizzo' );
$GLOBALS['__opzioni']['woocommerce_cart_page_id'] = 10;
unset( $GLOBALS['__post'][20], $GLOBALS['__meta'][20] );
$GLOBALS['__meta'][10] = array();

echo "== [30/10/2026] la copia tedesca del carrello non prende il prefisso due volte (/de/en/cart/) ==\n";
$GLOBALS['__post'][20] = (object) array( 'ID' => 20, 'post_name' => 'cart-de', 'post_status' => 'publish', 'post_type' => 'page' );
$GLOBALS['__meta'][20] = array( 'mee_lang' => 'de', 'mee_lang_base' => 10 );
$GLOBALS['__meta'][10] = array( 'mee_lang' => 'it' );
$GLOBALS['__lc'] = 'it'; /* si guarda la pagina in italiano: il filtro page_link prefisserebbe la base con /it/ */
ok( 'https://sito.test/de/cart/' === mee_lang_url_permalink( 'https://sito.test/cart-de/', 20 ), 'l\'indirizzo della copia tedesca nasce dall\'indirizzo GREZZO della base: /de/cart/, non /de/it/cart/' );
$GLOBALS['__lc'] = 'de';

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
