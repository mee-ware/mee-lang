<?php
if ( ! function_exists( 'esc_url_raw' ) ) { function esc_url_raw( $u ) { return (string) $u; } }
/**
 * Arbitro per gli INDIRIZZI delle pagine tradotte (includes/url.php).
 *
 * PHP puro con il WordPress finto scritto a mano (modello:
 * tests/relazioni.test.php): la prova si lancia senza WordPress.
 *
 * Cosa deve restare vero:
 * - /de/chi-siamo/ apre la COPIA tedesca anche se le regole di riscrittura
 *   salvate nel database sono vecchie e non hanno mai prodotto
 *   mee_lang_lingua: l'indirizzo si legge a mano;
 * - la copia si trova anche se il suo slug e' stato rinominato, passando dal
 *   gruppo;
 * - una copia SENZA il meta mee_lang si trova lo stesso e si arriva al gruppo;
 * - la lingua base non finisce MAI col prefisso /it/;
 * - una lingua non attiva non risolve, un percorso vuoto e' la home, un
 *   percorso inesistente resta 404, un sito in sottocartella funziona.
 */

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

if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $valore ) { return is_string( $valore ) ? stripslashes( $valore ) : $valore; }
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $valore ) { return trim( (string) $valore ); }
}
if ( ! function_exists( 'get_post_type_archive_link' ) ) {
	function get_post_type_archive_link( $post_type ) {
		if ( 'product' === $post_type ) {
			return home_url( '/shop/' );
		}
		return false;
	}
}
require __DIR__ . '/../includes/lingue.php';
require __DIR__ . '/../includes/relazioni.php';
require __DIR__ . '/../includes/url.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

function post_finto( $id, $titolo, $slug, $stato = 'publish', $tipo = 'page' ) {
	$GLOBALS['__post'][ (int) $id ] = (object) array(
		'ID'           => (int) $id,
		'post_type'    => $tipo,
		'post_status'  => $stato,
		'post_title'   => $titolo,
		'post_content' => '',
		'post_excerpt' => '',
		'post_name'    => $slug,
		'post_author'  => 1,
	);
	return (int) $id;
}

function uri( $u ) { $GLOBALS['__uri'] = $u; $_SERVER['REQUEST_URI'] = $u; }

/* Vecchie regole di riscrittura: la variabile mee_lang_lingua NON c'e' mai. */
function risolvi_vecchie( $u, $vars ) {
	uri( $u );
	return apply_filters( 'request', $vars );
}

/* ------------------------------------------------------------------ */
/* Dati finti                                                          */
/* ------------------------------------------------------------------ */

/* Attive: it (lingua del sito), de, en, nl. FR NON e' attiva. */
update_option( 'mee_lang_lingue', array( 'de', 'en', 'nl' ) );

/* 1/2/3: chi-siamo, con lo slug normale suffissato. */
post_finto( 1, 'Chi siamo', 'chi-siamo' );
post_finto( 2, 'Uber uns', 'chi-siamo-de' );
post_finto( 3, 'About us', 'chi-siamo-en' );
update_post_meta( 1, 'mee_lang', 'it' );
update_post_meta( 2, 'mee_lang', 'de' );
update_post_meta( 3, 'mee_lang', 'en' );
update_post_meta( 2, 'mee_lang_base', 1 );
update_post_meta( 3, 'mee_lang_base', 1 );
$gruppo123 = array( 'it' => 1, 'de' => 2, 'en' => 3 );
update_post_meta( 1, 'mee_lang_gruppo', $gruppo123 );
update_post_meta( 2, 'mee_lang_gruppo', $gruppo123 );
update_post_meta( 3, 'mee_lang_gruppo', $gruppo123 );

/* 4/5: la home (page_on_front). */
post_finto( 4, 'Benvenuti', 'home' );
post_finto( 5, 'Willkommen', 'home-de' );
update_post_meta( 4, 'mee_lang', 'it' );
update_post_meta( 5, 'mee_lang', 'de' );
update_post_meta( 5, 'mee_lang_base', 4 );
update_post_meta( 4, 'mee_lang_gruppo', array( 'it' => 4, 'de' => 5 ) );
update_post_meta( 5, 'mee_lang_gruppo', array( 'it' => 4, 'de' => 5 ) );
update_option( 'page_on_front', 4 );

/* 6/7: copia RINOMINATA a mano (kontakt-de): si arriva dal gruppo. */
post_finto( 6, 'Contatti', 'contatti' );
post_finto( 7, 'Kontakt', 'kontakt-de' );
update_post_meta( 6, 'mee_lang', 'it' );
update_post_meta( 7, 'mee_lang', 'de' );
update_post_meta( 7, 'mee_lang_base', 6 );
update_post_meta( 6, 'mee_lang_gruppo', array( 'it' => 6, 'de' => 7 ) );
update_post_meta( 7, 'mee_lang_gruppo', array( 'it' => 6, 'de' => 7 ) );

/* 8/9: copia SENZA il meta mee_lang: si deve arrivare lo stesso al gruppo. */
post_finto( 8, 'Servizi', 'servizi' );
post_finto( 9, 'Leistungen', 'servizi-de' );
update_post_meta( 8, 'mee_lang', 'it' );
update_post_meta( 8, 'mee_lang_gruppo', array( 'it' => 8, 'de' => 9 ) );
update_post_meta( 9, 'mee_lang_gruppo', array( 'it' => 8, 'de' => 9 ) );
/* 9 NON ha mee_lang: e' il caso vero del meta mancante. */

/* 10/11: copia rinominata E senza meta. */
post_finto( 10, 'Prezzi', 'prezzi' );
post_finto( 11, 'Preise', 'preise-de' );
update_post_meta( 10, 'mee_lang', 'it' );
update_post_meta( 10, 'mee_lang_gruppo', array( 'it' => 10, 'de' => 11 ) );
update_post_meta( 11, 'mee_lang_gruppo', array( 'it' => 10, 'de' => 11 ) );

/* 12/13: la copia tedesca e' in BOZZA: non si apre. */
post_finto( 12, 'Prodotti', 'prodotti' );
post_finto( 13, 'Produkte', 'prodotti-de', 'draft' );
update_post_meta( 12, 'mee_lang', 'it' );
update_post_meta( 13, 'mee_lang', 'de' );
update_post_meta( 13, 'mee_lang_base', 12 );
update_post_meta( 12, 'mee_lang_gruppo', array( 'it' => 12, 'de' => 13 ) );
update_post_meta( 13, 'mee_lang_gruppo', array( 'it' => 12, 'de' => 13 ) );

/* ------------------------------------------------------------------ */
/* 1. Leggere la lingua dall'indirizzo (regole vecchie)                 */
/* ------------------------------------------------------------------ */
echo "indirizzo senza regole di riscrittura\n";

uri( '/de/chi-siamo/' );
$a = mee_lang_url_da_indirizzo();
ok( $a[0] === 'de', '/de/chi-siamo/ -> lingua de (avuto: ' . $a[0] . ')' );
ok( $a[1] === 'chi-siamo', '/de/chi-siamo/ -> percorso chi-siamo (avuto: ' . $a[1] . ')' );

uri( '/de/' );
$a = mee_lang_url_da_indirizzo();
ok( $a[0] === 'de' && $a[1] === '', '/de/ -> lingua de e percorso vuoto (home)' );

uri( '/it/chi-siamo/' );
ok( mee_lang_url_da_indirizzo() === array( '', '' ), '/it/chi-siamo/: LA LINGUA BASE NON SI PREFISSA, non si risolve' );

uri( '/fr/chi-siamo/' );
ok( mee_lang_url_da_indirizzo() === array( '', '' ), '/fr/chi-siamo/: una lingua non attiva non si risolve' );

uri( '/chi-siamo/' );
ok( mee_lang_url_da_indirizzo() === array( '', '' ), '/chi-siamo/: un indirizzo senza lingua resta com\'e\'' );

uri( '/de/chi-siamo/?utm=x' );
$a = mee_lang_url_da_indirizzo();
ok( $a[0] === 'de' && $a[1] === 'chi-siamo', 'la query string non entra nel percorso (avuto: ' . $a[1] . ')' );

$GLOBALS['__admin'] = true;
uri( '/de/chi-siamo/' );
ok( mee_lang_url_da_indirizzo() === array( '', '' ), 'in amministrazione l\'indirizzo non si tocca' );
$GLOBALS['__admin'] = false;

/* ------------------------------------------------------------------ */
/* 2. Il sito in sottocartella                                          */
/* ------------------------------------------------------------------ */
echo "sito in sottocartella\n";

$GLOBALS['__sottocartella'] = true;
uri( '/sottocartella/de/chi-siamo/' );
$a = mee_lang_url_da_indirizzo();
ok( $a[0] === 'de', 'sottocartella: la cartella del sito non e\' la lingua (avuto: ' . $a[0] . ')' );
ok( $a[1] === 'chi-siamo', 'sottocartella: il percorso e\' chi-siamo (avuto: ' . $a[1] . ')' );
$GLOBALS['__sottocartella'] = false;

/* ------------------------------------------------------------------ */
/* 3. Le due variabili di query e il filtro 'request'                   */
/* ------------------------------------------------------------------ */
echo "ganci\n";

$vars = mee_lang_url_query_vars( array( 'p' ) );
ok( in_array( 'mee_lang_lingua', $vars, true ) && in_array( 'mee_lang_percorso', $vars, true ), 'query_vars: le due variabili della lingua sono dichiarate' );

ok( in_array( 'mee_lang_url_risolvi', $GLOBALS['__filtri']['request'] ?? array(), true ), 'il filtro request e\' agganciato a mee_lang_url_risolvi' );

/* ------------------------------------------------------------------ */
/* 4. /de/chi-siamo/ con le REGOLE VECCHIE (niente mee_lang_lingua)     */
/* ------------------------------------------------------------------ */
echo "risolvi con regole vecchie\n";

$v = risolvi_vecchie( '/de/chi-siamo/', array( 'pagename' => 'de/chi-siamo', 'error' => '' ) );
ok( (int) ( $v['p'] ?? $v['page_id'] ?? 0 ) === 2, '/de/chi-siamo/ apre la COPIA tedesca anche senza regole nuove (avuto p=' . ( $v['p'] ?? $v['page_id'] ?? 0 ) . ')' );
ok( ! isset( $v['pagename'] ), 'la ricerca di WordPress viene sostituita: pagename sparisce' );
ok( ! isset( $v['error'] ), 'risolta la copia, il 404 non resta appeso' );

$v = risolvi_vecchie( '/de/contatti/', array( 'pagename' => 'de/contatti', 'error' => '' ) );
ok( (int) ( $v['p'] ?? $v['page_id'] ?? 0 ) === 7, 'copia rinominata: /de/contatti/ arriva a kontakt-de passando dal gruppo (avuto p=' . ( $v['p'] ?? $v['page_id'] ?? 0 ) . ')' );

$v = risolvi_vecchie( '/de/servizi/', array( 'pagename' => 'de/servizi', 'error' => '' ) );
ok( (int) ( $v['p'] ?? $v['page_id'] ?? 0 ) === 9, 'copia SENZA meta mee_lang: si arriva lo stesso al gruppo (avuto p=' . ( $v['p'] ?? $v['page_id'] ?? 0 ) . ')' );

$v = risolvi_vecchie( '/de/prezzi/', array( 'pagename' => 'de/prezzi', 'error' => '' ) );
ok( (int) ( $v['p'] ?? $v['page_id'] ?? 0 ) === 11, 'copia rinominata E senza meta: si arriva al gruppo (avuto p=' . ( $v['p'] ?? $v['page_id'] ?? 0 ) . ')' );

$v = risolvi_vecchie( '/de/prodotti/', array( 'pagename' => 'de/prodotti', 'error' => '' ) );
ok( (int) ( $v['p'] ?? $v['page_id'] ?? 0 ) === 0, 'copia in BOZZA: non si apre, resta 404' );

$v = risolvi_vecchie( '/de/non-esiste/', array( 'pagename' => 'de/non-esiste', 'error' => '' ) );
ok( (int) ( $v['p'] ?? $v['page_id'] ?? 0 ) === 0, 'percorso inesistente: resta 404, non si inventa una pagina' );

$v = risolvi_vecchie( '/it/chi-siamo/', array( 'pagename' => 'it/chi-siamo', 'error' => '' ) );
ok( (int) ( $v['p'] ?? $v['page_id'] ?? 0 ) === 0, '/it/chi-siamo/: la lingua base NON si risolve con il prefisso' );

$v = risolvi_vecchie( '/fr/chi-siamo/', array( 'pagename' => 'fr/chi-siamo', 'error' => '' ) );
ok( (int) ( $v['p'] ?? $v['page_id'] ?? 0 ) === 0, '/fr/chi-siamo/: una lingua non attiva resta 404' );

/* ------------------------------------------------------------------ */
/* 5. La home tradotta: percorso vuoto                                  */
/* ------------------------------------------------------------------ */
echo "home tradotta\n";

$v = risolvi_vecchie( '/de/', array( 'pagename' => 'de', 'error' => '' ) );
ok( (int) ( $v['page_id'] ?? 0 ) === 5, '/de/ apre la home tedesca (page_id 5; avuto ' . ( $v['page_id'] ?? 0 ) . ')' );
ok( ! isset( $v['p'] ), 'la home non passa per p' );

/* ------------------------------------------------------------------ */
/* 6. Le regole NUOVE (mee_lang_lingua presente)                        */
/* ------------------------------------------------------------------ */
echo "risolvi con regole nuove\n";

$v = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'de', 'mee_lang_percorso' => 'chi-siamo' ) );
ok( (int) ( $v['p'] ?? $v['page_id'] ?? 0 ) === 2, 'regole nuove: /de/chi-siamo/ -> copia tedesca' );

$v = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'de', 'mee_lang_percorso' => '' ) );
ok( (int) ( $v['page_id'] ?? 0 ) === 5, 'regole nuove: /de/ -> home tedesca' );

$v = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'it', 'mee_lang_percorso' => 'chi-siamo' ) );
ok( (int) ( $v['p'] ?? $v['page_id'] ?? 0 ) === 0, 'regole nuove: /it/chi-siamo/ NON si risolve (lingua base)' );

$v = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'de', 'mee_lang_percorso' => 'non-esiste-per-niente' ) );
ok( '404' === ( $v['error'] ?? '' ), 'regole nuove: /de/non-esiste/ e\' un 404 vero (prima 200 con la pagina iniziale, contenuto doppio per Google)' );

$v = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'fr', 'mee_lang_percorso' => 'chi-siamo' ) );
ok( (int) ( $v['p'] ?? $v['page_id'] ?? 0 ) === 0, 'regole nuove: /fr/chi-siamo/ NON si risolve (lingua non attiva)' );

$v = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'de', 'mee_lang_percorso' => 'non-esiste' ) );
ok( ( $v['error'] ?? '' ) === '404', 'regole nuove: /de/non-esiste/ (nessuna copia) chiede 404, non la pagina iniziale con 200' );

$v = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'de', 'mee_lang_percorso' => 'prodotti' ) );
ok( ( $v['error'] ?? '' ) === '404', 'regole nuove: /de/prodotti/ (copia in bozza) chiede 404' );

$v = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'nl', 'mee_lang_percorso' => 'shop' ) );
ok( 'product' === ( $v['post_type'] ?? '' ) && ! isset( $v['page_id'] ) && ! isset( $v['error'] ), '/nl/shop/ -> archivio prodotti' );

$v = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'de', 'mee_lang_percorso' => 'shop/page/2' ) );
ok( 'product' === ( $v['post_type'] ?? '' ) && (int) ( $v['paged'] ?? 0 ) === 2, '/de/shop/page/2/ -> archivio prodotti con paged' );

$v = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'nl', 'mee_lang_percorso' => 'shop/feed' ) );
ok( 'product' === ( $v['post_type'] ?? '' ) && 'feed' === ( $v['feed'] ?? '' ), '/nl/shop/feed/ -> archivio prodotti con feed' );

$v = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'de', 'mee_lang_percorso' => 'chi-siamo/feed' ) );
ok( (int) ( $v['p'] ?? $v['page_id'] ?? 0 ) === 2, '/de/chi-siamo/feed/ -> pagina tedesca con feed' );

$v = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'de', 'mee_lang_percorso' => 'altro' ) );
ok( '404' === ( $v['error'] ?? '' ), '/de/altro/ -> 404' );

/* ------------------------------------------------------------------ */
/* 7. La ricerca diretta                                                */
/* ------------------------------------------------------------------ */
echo "mee_lang_url_trova\n";

ok( mee_lang_url_trova( 'chi-siamo', 'de' ) === 2, 'trova: chi-siamo + de = copia con suffisso' );
ok( mee_lang_url_trova( 'chi-siamo', 'en' ) === 3, 'trova: chi-siamo + en = copia inglese' );
ok( mee_lang_url_trova( 'contatti', 'de' ) === 7, 'trova: copia rinominata via gruppo' );
ok( mee_lang_url_trova( 'servizi', 'de' ) === 9, 'trova: copia senza meta via gruppo' );
ok( mee_lang_url_trova( 'prezzi', 'de' ) === 11, 'trova: rinominata e senza meta via gruppo' );
ok( mee_lang_url_trova( 'prodotti', 'de' ) === 0, 'trova: la copia in bozza non si trova' );
ok( mee_lang_url_trova( '', 'de' ) === 0, 'trova: percorso vuoto = 0' );
ok( mee_lang_url_trova( 'non-esiste', 'de' ) === 0, 'trova: percorso inesistente = 0' );

/* ------------------------------------------------------------------ */
/* 8. Lo slug senza suffisso                                            */
/* ------------------------------------------------------------------ */
echo "slug base\n";

ok( mee_lang_url_slug_base( 2 ) === 'chi-siamo', 'slug_base: chi-siamo-de -> chi-siamo' );
ok( mee_lang_url_slug_base( 1 ) === 'chi-siamo', 'slug_base: la base resta chi-siamo' );
ok( mee_lang_url_slug_base( 9 ) === 'servizi-de', 'slug_base: senza meta lingua lo slug resta com\'e\'' );

/* ------------------------------------------------------------------ */
/* 9. Gli indirizzi che si vedono                                       */
/* ------------------------------------------------------------------ */
echo "permalink\n";

ok( get_permalink( 1 ) === 'https://sito.test/chi-siamo/', 'LA LINGUA BASE NON SI PREFISSA: la pagina italiana resta /chi-siamo/' );
ok( get_permalink( 2 ) === 'https://sito.test/de/chi-siamo/', 'la copia tedesca si vede come /de/chi-siamo/ (avuto ' . get_permalink( 2 ) . ')' );
ok( get_permalink( 3 ) === 'https://sito.test/en/chi-siamo/', 'la copia inglese si vede come /en/chi-siamo/' );
ok( get_permalink( 5 ) === 'https://sito.test/de/', 'la home tedesca si vede come /de/ (avuto ' . get_permalink( 5 ) . ')' );
ok( get_permalink( 9 ) === 'https://sito.test/servizi-de/', 'un post senza meta lingua non viene toccato' );

$GLOBALS['__sottocartella'] = true;
ok( get_permalink( 2 ) === 'https://sito.test/sottocartella/de/chi-siamo/', 'sottocartella: /sottocartella/de/chi-siamo/ (avuto ' . get_permalink( 2 ) . ')' );
ok( get_permalink( 1 ) === 'https://sito.test/sottocartella/chi-siamo/', 'sottocartella: la base resta senza prefisso (avuto ' . get_permalink( 1 ) . ')' );
$GLOBALS['__sottocartella'] = false;

echo "ogni copia tiene il suo slug\n";
/* [5/11/2026] breedartstudios.net: /it/servizi/ diventava /it/services/ e girava in tondo con WPML. */
ok( get_permalink( 7 ) === home_url( '/de/kontakt/' ), 'la copia rinominata tiene il suo slug (avuto ' . get_permalink( 7 ) . ')' );
ok( get_permalink( 2 ) === home_url( '/de/chi-siamo/' ), 'la copia con lo stesso slug resta uguale' );


echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";

/* ------------------------------------------------------------------ */
/* Scenario noweapon: pagina tradotta con slug "shop" in nl (ID 4179)    */
/* ------------------------------------------------------------------ */
$GLOBALS['__post'][4179] = (object) array(
    'ID' => 4179, 'post_type' => 'page', 'post_status' => 'publish',
    'post_title' => 'Shop NL', 'post_content' => '', 'post_excerpt' => '',
    'post_name' => 'shop', 'post_author' => 1,
);
$GLOBALS['__meta'][4179]['mee_lang'] = array( 'nl' );
if ( ! function_exists( 'mee_lang_lingua_del_post' ) ) {
    function mee_lang_lingua_del_post( $id ) { return (int) $id === 4179 ? 'nl' : ''; }
}
if ( ! function_exists( 'mee_lang_url_trova' ) ) {
    function mee_lang_url_trova( $percorso, $lingua ) { return 'shop' === $percorso && 'nl' === $lingua ? 4179 : 0; }
}
$v = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'nl', 'mee_lang_percorso' => 'shop' ) );
$ok = ( $v['post_type'] ?? '' ) === 'product' && ! isset( $v['page_id'] ) && ! isset( $v['error'] );
echo ( $ok ? '  ok   ' : '  NO   ' ) . "/nl/shop/ -> archivio prodotti anche con pagina nl slug shop\n";
$ko += $ok ? 0 : 1;

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );

