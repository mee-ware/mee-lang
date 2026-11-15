<?php
/**
 * Arbitro degli ELENCHI di pagine (includes/elenchi.php).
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
	21 => (object) array( 'ID' => 21, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Chi siamo', 'post_name' => 'chi-siamo-en' ),
	30 => (object) array( 'ID' => 30, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Contatti', 'post_name' => 'contatti' ),
	40 => (object) array( 'ID' => 40, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Mai tradotta', 'post_name' => 'mai-tradotta' ),
);
$GLOBALS['__meta'] = array(
	20 => array( 'mee_lang' => array( 'it' ) ),
	21 => array( 'mee_lang' => array( 'en' ), 'mee_lang_base' => array( 20 ) ),
	30 => array( 'mee_lang' => array( 'it' ) ),
	/* 40 non ha il meta: non e' mai passata da mee-lang. */
);
$GLOBALS['__filtri'] = array();

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $tag, $cb, $p = 10, $a = 1 ) { $GLOBALS['__filtri'][ $tag ][] = $cb; return true; }
}
if ( ! function_exists( 'add_action' ) ) { function add_action( $t, $c, $p = 10, $a = 1 ) { $GLOBALS['__azioni'][ $t ][ $c ] = $p; return true; } }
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
if ( ! isset( $wpdb ) ) {
	class Wpdb_Finta {
		public $postmeta = 'wp_postmeta';
		public $posts    = 'wp_posts';
		public function prepare( $sql, $v ) {
			return str_replace( '%s', "'" . $v . "'", $sql );
		}
	}
	$wpdb = new Wpdb_Finta();
}

require __DIR__ . '/../includes/lingue.php';
require __DIR__ . '/../includes/relazioni.php';
require __DIR__ . '/../includes/lingua-corrente.php';
require __DIR__ . '/../includes/elenchi.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

/* Il menu come lo chiede il tema: get_pages() con dentro tutte le pagine. */
function menu_finto() {
	return apply_filters( 'get_pages', array(
		$GLOBALS['__post'][20],
		$GLOBALS['__post'][21],
		$GLOBALS['__post'][30],
		$GLOBALS['__post'][40],
	), array( 'sort_column' => 'menu_order' ) );
}
function ids_di( $pagine ) {
	$ids = array();
	foreach ( $pagine as $p ) { $ids[] = (int) $p->ID; }
	return $ids;
}

echo "elenchi di pagine per lingua\n";

/* [30/10/2026] Il negozio WooCommerce: /shop/ nasce come pagina (page_id pieno) e WooCommerce la
   trasforma in archivio prodotti a priorita' 10. Se il nostro filtro gira prima, vede page_id e
   non filtra: l'elenco usciva con originale e copie insieme (visto su Playground). */
ok( ( $GLOBALS['__azioni']['pre_get_posts']['mee_lang_elenco_query_lingua'] ?? 0 ) > 10, 'il filtro delle liste gira DOPO WooCommerce (priorita\' oltre 10), cosi\' vede /shop/ gia\' trasformato in archivio' );
ok( has_filter( 'get_pages', 'mee_lang_elenco_solo_lingua' ) === true, 'il filtro get_pages e\' agganciato (il menu dei temi passa da li\')' );

$GLOBALS['__queried'] = 20;   /* pagina italiana */
$menu = ids_di( menu_finto() );
ok( in_array( 20, $menu, true ) && in_array( 30, $menu, true ), 'sulla pagina italiana restano le pagine italiane' );
ok( ! in_array( 21, $menu, true ), 'la copia INGLESE non compare nel menu italiano' );
ok( in_array( 40, $menu, true ), 'una pagina mai tradotta (senza meta) resta: non e\' compito nostro nasconderla' );
ok( count( $menu ) === 3, 'il menu italiano ha tre voci, non quattro (' . implode( ',', $menu ) . ')' );

$GLOBALS['__queried'] = 21;   /* copia inglese */
$menu = ids_di( menu_finto() );
ok( in_array( 21, $menu, true ), 'sulla copia inglese resta la pagina inglese' );
ok( ! in_array( 20, $menu, true ) && ! in_array( 30, $menu, true ), 'e le pagine italiane NON compaiono nel menu inglese' );
ok( in_array( 40, $menu, true ), 'la pagina mai tradotta resta anche li\'' );

/* [31/10/2026] Una lista del tema con meta_query in OR: la lingua resta in AND. */
class Query_Finta {
	public $v = array();
	public function get( $k ) { return $this->v[ $k ] ?? ''; }
	public function set( $k, $x ) { $this->v[ $k ] = $x; }
	public function is_singular() { return false; }
	public function is_feed() { return false; }
	public function is_embed() { return false; }
}
$q = new Query_Finta();
$q->v['meta_query'] = array( 'relation' => 'OR', array( 'key' => '_featured', 'value' => 'yes' ), array( 'key' => '_sale', 'value' => 'yes' ) );
mee_lang_elenco_query_lingua( $q );
$mq = $q->get( 'meta_query' );
ok( is_array( $mq ) && 'OR' === ( $mq['relation'] ?? '' ) && '_featured' === ( $mq[0]['key'] ?? '' ) && '_sale' === ( $mq[1]['key'] ?? '' ), 'una lista «in evidenza O in offerta» non tocca la meta_query originale' );
ok( (string) $q->get( 'mee_lang_filtro' ) === (string) mee_lang_lingua_corrente(), 'la lista «in evidenza O in offerta» passa la lingua corrente al filtro posts_where' );
$where = mee_lang_elenco_where_lingua( '', $q );
ok( 0 === strpos( $where, ' AND (' ) && false !== strpos( $where, 'EXISTS' ) && false !== strpos( $where, 'NOT EXISTS' ) && false !== strpos( $where, "'mee_lang'" ), 'il filtro posts_where tiene la lingua e le righe senza lingua con EXISTS / NOT EXISTS' );

$q2 = new Query_Finta();
$q2->v['meta_query'] = array( 'relation' => 'OR', array( 'key' => '_featured', 'value' => 'yes' ), array( 'key' => '_sale', 'value' => 'yes' ) );
$q2->v['suppress_filters'] = true;
mee_lang_elenco_query_lingua( $q2 );
$mq2 = $q2->get( 'meta_query' );
ok( is_array( $mq2 ) && 'AND' === ( $mq2['relation'] ?? '' ) && 'OR' === ( $mq2[0]['relation'] ?? '' ) && '' === (string) $q2->get( 'mee_lang_filtro' ), 'con suppress_filters (get_posts) resta la meta_query in AND e nessun filtro posts_where' );

/* In amministrazione il pannello deve vedere tutto. */
$GLOBALS['__admin'] = true;
$menu = ids_di( menu_finto() );
ok( count( $menu ) === 4, 'IN AMMINISTRAZIONE il filtro non tocca niente: si vedono tutte e quattro' );
$GLOBALS['__admin'] = false;

/* Un elenco vuoto o storto non deve far danni. */
ok( apply_filters( 'get_pages', array() ) === array(), 'un elenco vuoto resta vuoto' );
ok( apply_filters( 'get_pages', 'non-un-elenco' ) === 'non-un-elenco', 'un valore che non e\' un elenco passa intatto' );

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
