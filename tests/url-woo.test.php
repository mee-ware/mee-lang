<?php
/**
 * Arbitro per gli indirizzi WooCommerce tradotti (includes/url.php): /de/shop/<slug>/,
 * pagine figlie e archivi product_cat / product_tag. WordPress finto come in url.test.php.
 * La lingua del sito e' it: i prefissi si provano con de (/it/ e' la base, non si risolve).
 */

function get_post_types( $args = array(), $output = 'names' ) { return array( 'post', 'page', 'product' ); }

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['__locale']        = 'it_IT';
$GLOBALS['__opzioni']       = array();
$GLOBALS['__post']          = array();
$GLOBALS['__meta']          = array();
$GLOBALS['__filtri']        = array();
$GLOBALS['__queryvar']      = array();
$GLOBALS['__admin']         = false;
$GLOBALS['__sottocartella'] = false;
$GLOBALS['__singolare']     = false;
$GLOBALS['__queried']       = null;
$GLOBALS['__redirect']      = array();
$GLOBALS['__uri']           = '/';

if ( ! function_exists( 'get_option' ) ) {
	function get_option( $n, $d = false ) { return $GLOBALS['__opzioni'][ $n ] ?? $d; }
}
if ( ! function_exists( 'update_option' ) ) {
	function update_option( $n, $v ) { $GLOBALS['__opzioni'][ $n ] = $v; return true; }
}
if ( ! function_exists( 'get_locale' ) ) { function get_locale() { return $GLOBALS['__locale']; } }
if ( ! function_exists( 'is_admin' ) ) { function is_admin() { return (bool) $GLOBALS['__admin']; } }
if ( ! function_exists( 'is_singular' ) ) { function is_singular() { return (bool) $GLOBALS['__singolare']; } }
if ( ! function_exists( 'get_queried_object' ) ) { function get_queried_object() { return $GLOBALS['__queried']; } }
if ( ! function_exists( 'has_filter' ) ) { function has_filter( $t, $c = false ) { return false; } }
if ( ! function_exists( 'do_action' ) ) { function do_action( $t ) { return null; } }
if ( ! function_exists( 'add_rewrite_rule' ) ) { function add_rewrite_rule( $r, $q, $d = 'bottom' ) { return true; } }
if ( ! function_exists( 'flush_rewrite_rules' ) ) { function flush_rewrite_rules( $hard = true ) { return true; } }
if ( ! function_exists( 'wp_safe_redirect' ) ) {
	function wp_safe_redirect( $u, $s = 302 ) {
		$GLOBALS['__redirect'][] = array( 'url' => $u, 'stato' => $s );
		throw new Exception( 'redirect:' . $u );
	}
}
if ( ! function_exists( 'get_query_var' ) ) {
	function get_query_var( $k, $d = '' ) { return $GLOBALS['__queryvar'][ $k ] ?? $d; }
}
if ( ! function_exists( 'get_post_types' ) ) {
	function get_post_types( $args = array(), $output = 'names' ) { return array( 'post', 'page' ); }
}
if ( ! function_exists( 'trailingslashit' ) ) {
	function trailingslashit( $s ) { return rtrim( (string) $s, '/\\' ) . '/'; }
}
if ( ! function_exists( 'wp_parse_url' ) ) {
	function wp_parse_url( $u, $c = -1 ) { return parse_url( (string) $u, $c ); }
}
if ( ! function_exists( 'home_url' ) ) {
	function home_url( $path = '' ) {
		$base = 'https://sito.test';
		if ( ! empty( $GLOBALS['__sottocartella'] ) ) { $base .= '/sottocartella'; }
		if ( '' === $path ) { return $base; }
		return $base . '/' . ltrim( (string) $path, '/' );
	}
}
if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $t, $c, $p = 10, $a = 1 ) { $GLOBALS['__filtri'][ $t ][] = $c; return true; }
}
if ( ! function_exists( 'add_action' ) ) {
	function add_action( $t, $c, $p = 10, $a = 1 ) { return true; }
}
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $t, $v ) {
		$extra = array_slice( func_get_args(), 2 );
		if ( empty( $GLOBALS['__filtri'][ $t ] ) ) { return $v; }
		foreach ( $GLOBALS['__filtri'][ $t ] as $cb ) {
			if ( is_callable( $cb ) ) {
				$v = call_user_func_array( $cb, array_merge( array( $v ), $extra ) );
			}
		}
		return $v;
	}
}
if ( ! function_exists( 'get_post' ) ) {
	/* Come WordPress: get_post() accetta sia un ID sia un OGGETTO post.
	   I filtri page_link/post_link passano l'oggetto (non l'ID): senza questo
	   ramo il (int) su uno stdClass vale 1 e ogni permalink torna quello
	   della pagina italiana. */
	function get_post( $post = null ) {
		if ( is_object( $post ) && isset( $post->ID ) ) {
			$id = (int) $post->ID;
		} else {
			$id = (int) $post;
		}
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
		$tipi = $args['post_type'] ?? 'post';
		if ( 'any' === $tipi ) {
			$tipi = array();
			foreach ( $GLOBALS['__post'] as $p ) { $tipi[] = (string) $p->post_type; }
			$tipi = array_values( array_unique( $tipi ) );
		}
		$tipi  = array_map( 'strval', (array) $tipi );
		$nome  = (string) ( $args['name'] ?? '' );
		$stato = (string) ( $args['post_status'] ?? 'publish' );

		$trovati = array();
		foreach ( $GLOBALS['__post'] as $id => $p ) {
			$id = (int) $id;
			if ( 'any' !== $stato && (string) $p->post_status !== $stato ) { continue; }
			if ( '' !== $nome && (string) $p->post_name !== $nome ) { continue; }
			if ( ! in_array( (string) $p->post_type, $tipi, true ) ) { continue; }

			if ( ! empty( $args['meta_query'] ) && is_array( $args['meta_query'] ) ) {
				$passa = true;
				foreach ( $args['meta_query'] as $clausola ) {
					if ( ! is_array( $clausola ) || ! isset( $clausola['key'] ) ) { continue; }
					$valore = get_post_meta( $id, (string) $clausola['key'], true );
					if ( (string) $valore !== (string) ( $clausola['value'] ?? '' ) ) { $passa = false; break; }
				}
				if ( ! $passa ) { continue; }
			}
			$trovati[] = $id;
		}
		$quanti = isset( $args['posts_per_page'] ) ? (int) $args['posts_per_page'] : 0;
		if ( $quanti > 0 ) { $trovati = array_slice( $trovati, 0, $quanti ); }
		return ( ( $args['fields'] ?? '' ) === 'ids' ) ? $trovati : array_map( 'get_post', $trovati );
	}
}
if ( ! function_exists( 'get_permalink' ) ) {
	function get_permalink( $id = 0 ) {
		$p = $GLOBALS['__post'][ (int) $id ] ?? null;
		if ( ! $p ) { return ''; }
		$base = rtrim( home_url( '/' ), '/' );
		if ( (int) $id === (int) get_option( 'page_on_front' ) ) {
			$link = trailingslashit( $base );
		} else {
			$link = $base . '/' . (string) $p->post_name . '/';
		}
		/* Come fa WordPress: il permalink passa dal filtro giusto per il tipo. */
		if ( 'page' === (string) $p->post_type ) {
			return apply_filters( 'page_link', $link, $p );
		}
		if ( 'post' === (string) $p->post_type ) {
			return apply_filters( 'post_link', $link, $p );
		}
		return apply_filters( 'post_type_link', $link, $p );
	}
}

$GLOBALS['__term'] = array();
$GLOBALS['__termmeta'] = array();
if ( ! function_exists( 'get_term_by' ) ) {
	function get_term_by( $campo, $valore, $tassonomia ) {
		foreach ( $GLOBALS['__term'] as $t ) {
			if ( $t->slug === $valore && $t->taxonomy === $tassonomia ) { return $t; }
		}
		return false;
	}
}
if ( ! function_exists( 'get_term_field' ) ) {
	function get_term_field( $campo, $id, $tassonomia = '' ) { return $GLOBALS['__term'][ (int) $id ]->$campo ?? ''; }
}
if ( ! function_exists( 'is_wp_error' ) ) { function is_wp_error( $x ) { return false; } }
if ( ! function_exists( 'get_term_meta' ) ) {
	function get_term_meta( $id, $k = '', $single = false ) { return $GLOBALS['__termmeta'][ (int) $id ][ $k ] ?? ''; }
}
if ( ! function_exists( 'update_term_meta' ) ) {
	function update_term_meta( $id, $k, $v ) { $GLOBALS['__termmeta'][ (int) $id ][ $k ] = $v; return true; }
}

require __DIR__ . '/../includes/lingue.php';
require __DIR__ . '/../includes/relazioni.php';
require __DIR__ . '/../includes/woocommerce.php';
require __DIR__ . '/../includes/url.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }
function post_finto( $id, $titolo, $slug, $stato, $tipo, $lingua, $gruppo ) {
	$GLOBALS['__post'][ (int) $id ] = (object) array( 'ID' => (int) $id, 'post_type' => $tipo, 'post_status' => $stato, 'post_title' => $titolo, 'post_content' => '', 'post_excerpt' => '', 'post_name' => $slug, 'post_author' => 1 );
	update_post_meta( $id, 'mee_lang', $lingua );
	update_post_meta( $id, 'mee_lang_gruppo', $gruppo );
}
function termine_finto( $id, $slug, $tassonomia, $lingua, $gruppo ) {
	$GLOBALS['__term'][ $id ] = (object) array( 'term_id' => $id, 'slug' => $slug, 'taxonomy' => $tassonomia );
	update_term_meta( $id, 'mee_lang', $lingua );
	update_term_meta( $id, 'mee_lang_gruppo', $gruppo );
}

update_option( 'mee_lang_lingua_traduzione', 'de' );

post_finto( 20, 'Borsa', 'borsa', 'publish', 'product', 'it', array( 'it' => 20, 'de' => 21 ) );
post_finto( 21, 'Tasche', 'borsa-de', 'publish', 'product', 'de', array( 'it' => 20, 'de' => 21 ) );

/* Pagina figlia: lo slug intero 'chi-siamo/team' c'e' (copia 32); 'team' semplice ha la copia 31. */
post_finto( 30, 'Team', 'team', 'publish', 'page', 'it', array( 'it' => 30, 'de' => 31 ) );
post_finto( 31, 'Team DE', 'team-de', 'publish', 'page', 'de', array( 'it' => 30, 'de' => 31 ) );
post_finto( 32, 'Team intero', 'chi-siamo/team', 'publish', 'page', 'de', array( 'de' => 32 ) );

termine_finto( 40, 'scarpe', 'product_cat', 'it', array( 'it' => 40, 'de' => 41 ) );
termine_finto( 41, 'schuhe', 'product_cat', 'de', array( 'it' => 40, 'de' => 41 ) );
termine_finto( 42, 'saldi', 'product_tag', 'it', array( 'it' => 42, 'de' => 43 ) );
termine_finto( 43, 'angebote', 'product_tag', 'de', array( 'it' => 42, 'de' => 43 ) );

echo "prodotto sotto /shop/\n";
$v = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'de', 'mee_lang_percorso' => 'shop/borsa' ) );
ok( (int) ( $v['p'] ?? 0 ) === 21, '/de/shop/borsa/ -> copia tedesca del prodotto (avuto p=' . ( $v['p'] ?? 0 ) . ')' );
ok( 21 === mee_lang_url_trova( 'shop/borsa', 'de' ), 'trova: shop/borsa -> 21' );
ok( 0 === mee_lang_url_trova( 'shop/non-esiste', 'de' ), 'trova: shop/non-esiste resta 0' );

echo "pagina figlia: il percorso intero ha la precedenza\n";
ok( 32 === mee_lang_url_trova( 'chi-siamo/team', 'de' ), 'chi-siamo/team -> 32 (percorso intero, non l\'ultimo pezzo 31)' );
ok( 31 === mee_lang_url_trova( 'altro/team', 'de' ), 'altro/team -> 31 (ripiego sull\'ultimo pezzo)' );

echo "archivi product-category e product-tag\n";
$v = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'de', 'mee_lang_percorso' => 'product-category/scarpe' ) );
ok( 'product_cat' === ( $v['taxonomy'] ?? '' ) && 'schuhe' === ( $v['term'] ?? '' ), '/de/product-category/scarpe/ -> product_cat schuhe' );
ok( ! isset( $v['error'] ) && ! isset( $v['p'] ), 'categoria: niente 404 ne\' p' );
$v = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'de', 'mee_lang_percorso' => 'product-tag/saldi', 'error' => '' ) );
ok( 'product_tag' === ( $v['taxonomy'] ?? '' ) && 'angebote' === ( $v['term'] ?? '' ), '/de/product-tag/saldi/ -> product_tag angebote' );
ok( ! isset( $v['error'] ), 'tag: l\'errore vecchio sparisce' );
$v = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'de', 'mee_lang_percorso' => 'product-category/inesistente' ) );
ok( '404' === ( $v['error'] ?? '' ), 'categoria inesistente: 404 vero' );

echo "categoria senza lingua e senza copia (nata prima di mee-lang)\n";
/* [30/10/2026] Sul sito vero una categoria che esisteva prima del plugin non ha il meta di lingua
   ne' il gruppo: sotto /de/ dava 404 anche se i suoi prodotti si vedevano. E' neutra: si serve. */
termine_finto( 44, 'accessori', 'product_cat', '', array() );
$v = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'de', 'mee_lang_percorso' => 'product-category/accessori' ) );
ok( 'product_cat' === ( $v['taxonomy'] ?? '' ) && 'accessori' === ( $v['term'] ?? '' ) && ! isset( $v['error'] ), '/de/product-category/accessori/ (senza lingua ne\' copia) si apre sulla categoria stessa' );
termine_finto( 45, 'borse', 'product_cat', 'it', array( 'it' => 45 ) );
$v = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'de', 'mee_lang_percorso' => 'product-category/borse' ) );
ok( '404' === ( $v['error'] ?? '' ), 'una categoria ITALIANA senza copia tedesca resta 404 (non si mostra la lingua sbagliata)' );

echo $ko ? "\nFALLITE: $ko\n" : "\nTutto ok\n";
exit( $ko ? 1 : 0 );
