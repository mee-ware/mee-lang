<?php
/**
 * Arbitro per il modulo WooCommerce di mee-lang (includes/woocommerce.php).
 *
 * PHP puro con il WordPress finto scritto a mano, come le altre prove del
 * plugin: si lancia senza WordPress e senza WooCommerce.
 *
 * Le regole che si verificano (il modello deciso, non si discute):
 * - un prodotto tradotto e' un post `product` VERO, collegato col gruppo;
 * - lo SKU NON si copia mai (WooCommerce lo vuole unico) e si legge
 *   dall'originale con mee_lang_woo_sku();
 * - prezzi e disponibilita' si sincronizzano, MA un prezzo scritto a mano dal
 *   cliente non si tocca piu' (e' una promessa, non un dato da allineare);
 * - le varianti tradotte sono figlie del prodotto tradotto e portano
 *   `_mee_lang_variante_di`; rifare la traduzione non crea doppioni;
 * - categorie e tag si traducono come TERMINI VERI della stessa tassonomia,
 *   legati dai tre term meta (i termini non hanno i post meta);
 * - un prodotto non e' una pagina: la porta d'ingresso rifiuta quello che non
 *   e' un prodotto.
 */

define( 'ABSPATH', __DIR__ . '/' );

/* WooCommerce finto: a mee_lang_woo_attivo() basta che la classe esista. */
class WooCommerce {}

$GLOBALS['__locale']         = 'it_IT';
$GLOBALS['__opzioni']        = array( 'mee_lang_woocommerce' => 1 );
$GLOBALS['__post']           = array();
$GLOBALS['__meta']           = array();
$GLOBALS['__prossimo_id']    = 500;
$GLOBALS['__permalink_base'] = 'https://negozio.test';
$GLOBALS['__termini']        = array();
$GLOBALS['__tassonomie']     = array();
$GLOBALS['__term']           = array();
$GLOBALS['__term_meta']      = array();
$GLOBALS['__prossimo_term']  = 900;
$GLOBALS['__data_base']      = '2026-10-08 09:00:00';

if ( ! function_exists( 'get_option' ) ) { function get_option( $n, $d = false ) { return $GLOBALS['__opzioni'][ $n ] ?? $d; } }
if ( ! function_exists( 'update_option' ) ) { function update_option( $n, $v ) { $GLOBALS['__opzioni'][ $n ] = $v; return true; } }
if ( ! function_exists( 'get_locale' ) ) { function get_locale() { return $GLOBALS['__locale']; } }
if ( ! function_exists( 'apply_filters' ) ) { function apply_filters( $t, $v ) { return $v; } }
if ( ! function_exists( 'add_filter' ) ) { function add_filter( $t, $c, $p = 10, $a = 1 ) { return true; } }
if ( ! function_exists( 'add_action' ) ) { function add_action( $t, $c, $p = 10, $a = 1 ) { return true; } }
if ( ! function_exists( 'has_filter' ) ) { function has_filter( $t, $c = false ) { return false; } }
if ( ! function_exists( 'do_action' ) ) { function do_action( $t ) { return null; } }
if ( ! function_exists( 'is_wp_error' ) ) { function is_wp_error( $t ) { return false; } }
if ( ! function_exists( 'esc_url' ) ) { function esc_url( $u ) { return $u; } }
if ( ! function_exists( 'esc_attr' ) ) { function esc_attr( $s ) { return $s; } }
if ( ! function_exists( 'esc_html' ) ) { function esc_html( $s ) { return $s; } }
if ( ! function_exists( 'sanitize_key' ) ) { function sanitize_key( $k ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $k ) ); } }
if ( ! function_exists( 'sanitize_title' ) ) { function sanitize_title( $t ) { return strtolower( preg_replace( '/[^a-z0-9\-]+/i', '-', (string) $t ) ); } }
if ( ! function_exists( 'wp_slash' ) ) { function wp_slash( $v ) { return $v; } }
if ( ! function_exists( 'add_post_meta' ) ) { function add_post_meta( $id, $k, $v ) { return update_post_meta( $id, $k, $v ); } }
if ( ! function_exists( 'wp_strip_all_tags' ) ) { function wp_strip_all_tags( $t ) { return strip_tags( (string) $t ); } }
if ( ! function_exists( 'maybe_unserialize' ) ) {
	function maybe_unserialize( $v ) {
		if ( ! is_string( $v ) ) { return $v; }
		$prova = @unserialize( $v );
		return false === $prova && 'b:0;' !== $v ? $v : $prova;
	}
}

/* Il motore di traduzione, finto: dice da dove viene il testo tradotto, cosi'
   la prova vede SE e' stato chiamato e con che lingua. */
if ( ! function_exists( 'mee_lang_traduci_testo' ) ) {
	function mee_lang_traduci_testo( $testo, $da, $a, $contesto = '' ) {
		return 'TRADOTTO(' . $da . '>' . $a . '):' . $testo;
	}
}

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
if ( ! function_exists( 'wp_insert_post' ) ) {
	function wp_insert_post( $dati, $wp_error = false ) {
		$id = (int) $GLOBALS['__prossimo_id']++;
		$GLOBALS['__post'][ $id ] = (object) array(
			'ID'           => $id,
			'post_type'    => (string) ( $dati['post_type'] ?? 'post' ),
			'post_status'  => (string) ( $dati['post_status'] ?? 'draft' ),
			'post_title'   => (string) ( $dati['post_title'] ?? '' ),
			'post_content' => (string) ( $dati['post_content'] ?? '' ),
			'post_excerpt' => (string) ( $dati['post_excerpt'] ?? '' ),
			'post_name'    => (string) ( $dati['post_name'] ?? '' ),
			'post_author'  => (int) ( $dati['post_author'] ?? 1 ),
			'post_parent'  => (int) ( $dati['post_parent'] ?? 0 ),
			'menu_order'   => (int) ( $dati['menu_order'] ?? 0 ),
			'post_modified_gmt' => (string) $GLOBALS['__data_base'],
		);
		return $id;
	}
}
if ( ! function_exists( 'wp_update_post' ) ) {
	function wp_update_post( $dati, $wp_error = false ) {
		$id = (int) ( $dati['ID'] ?? 0 );
		if ( $id <= 0 || ! isset( $GLOBALS['__post'][ $id ] ) ) { return 0; }
		foreach ( array( 'post_title', 'post_content', 'post_excerpt', 'post_name', 'post_status', 'post_type', 'post_parent' ) as $campo ) {
			if ( array_key_exists( $campo, $dati ) ) { $GLOBALS['__post'][ $id ]->$campo = $dati[ $campo ]; }
		}
		return $id;
	}
}
/**
 * Il minimo di meta_query che serve a mee_lang_woo_prodotti_da_tradurre():
 * uguaglianza e NOT EXISTS, con relation OR.
 *
 * Senza queste righe il WordPress finto ignorava la clausola e la query
 * tornava TUTTI i prodotti pubblicati, copie comprese: la prova «una COPIA
 * non e' mai un candidato» cadeva per colpa del finto, non del modulo.
 * Stessa forma della prova sorella (woocommerce-negozio.test.php).
 */
if ( ! function_exists( 'woo_prova_meta_query' ) ) {
	function woo_prova_meta_query( $id, $mq ) {
		$relation = strtoupper( (string) ( $mq['relation'] ?? 'AND' ) );
		$esiti    = array();
		foreach ( (array) $mq as $chiave => $clausola ) {
			if ( 'relation' === $chiave || ! is_array( $clausola ) ) { continue; }
			$key = (string) ( $clausola['key'] ?? '' );
			if ( '' === $key ) { continue; }
			$valore = $GLOBALS['__meta'][ (int) $id ][ $key ][0] ?? null;
			if ( 'NOT EXISTS' === strtoupper( (string) ( $clausola['compare'] ?? '=' ) ) ) {
				$esiti[] = ( null === $valore );
				continue;
			}
			$esiti[] = ( null !== $valore && ( ! isset( $clausola['value'] ) || (string) $valore === (string) $clausola['value'] ) );
		}
		if ( empty( $esiti ) ) { return true; }
		return ( 'OR' === $relation ) ? in_array( true, $esiti, true ) : ! in_array( false, $esiti, true );
	}
}
if ( ! function_exists( 'get_posts' ) ) {
	function get_posts( $args = array() ) {
		$post_type   = $args['post_type'] ?? 'post';
		$tipi_ammessi = is_array( $post_type ) ? array_map( 'strval', $post_type ) : array( (string) $post_type );
		$post_status = (string) ( $args['post_status'] ?? 'publish' );
		$parent      = array_key_exists( 'post_parent', $args ) ? (int) $args['post_parent'] : null;
		$meta_key    = (string) ( $args['meta_key'] ?? '' );
		$meta_value  = $args['meta_value'] ?? null;
		$ids         = array();

		foreach ( $GLOBALS['__post'] as $id => $p ) {
			if ( ! in_array( 'any', $tipi_ammessi, true ) && ! in_array( (string) $p->post_type, $tipi_ammessi, true ) ) { continue; }
			if ( 'any' !== $post_status && (string) $p->post_status !== $post_status ) { continue; }
			if ( null !== $parent && (int) ( $p->post_parent ?? 0 ) !== $parent ) { continue; }
			if ( '' !== $meta_key ) {
				if ( ! isset( $GLOBALS['__meta'][ (int) $id ][ $meta_key ] ) ) { continue; }
				if ( null !== $meta_value && (string) $GLOBALS['__meta'][ (int) $id ][ $meta_key ][0] !== (string) $meta_value ) { continue; }
			}
			if ( ! empty( $args['meta_query'] ) && ! woo_prova_meta_query( (int) $id, $args['meta_query'] ) ) { continue; }
			$ids[] = (int) $id;
		}

		if ( 'ids' === ( $args['fields'] ?? '' ) ) { return $ids; }
		$out = array();
		foreach ( $ids as $i ) { $out[] = $GLOBALS['__post'][ $i ]; }
		return $out;
	}
}
if ( ! function_exists( 'get_permalink' ) ) {
	function get_permalink( $id = 0 ) {
		$p = $GLOBALS['__post'][ (int) $id ] ?? null;
		if ( ! $p ) { return ''; }
		$lingua = get_post_meta( (int) $id, 'mee_lang', true );
		$slug   = (string) $p->post_name;
		if ( '' === $lingua || $lingua === mee_lang_lingua_del_sito() ) {
			return rtrim( $GLOBALS['__permalink_base'], '/' ) . '/' . $slug . '/';
		}
		return rtrim( $GLOBALS['__permalink_base'], '/' ) . '/' . $lingua . '/' . $slug . '/';
	}
}
if ( ! function_exists( 'wp_trash_post' ) ) {
	function wp_trash_post( $id ) {
		if ( isset( $GLOBALS['__post'][ (int) $id ] ) ) { $GLOBALS['__post'][ (int) $id ]->post_status = 'trash'; }
		return true;
	}
}
if ( ! function_exists( 'get_post_taxonomies' ) ) {
	function get_post_taxonomies( $id ) { return $GLOBALS['__tassonomie'][ (int) $id ] ?? array(); }
}
if ( ! function_exists( 'wp_get_object_terms' ) ) {
	function wp_get_object_terms( $id, $tassonomia, $args = array() ) {
		return $GLOBALS['__termini'][ (int) $id ][ (string) $tassonomia ] ?? array();
	}
}
if ( ! function_exists( 'wp_set_object_terms' ) ) {
	function wp_set_object_terms( $id, $termini, $tassonomia, $append = false ) {
		$GLOBALS['__termini'][ (int) $id ][ (string) $tassonomia ] = array_map( 'intval', (array) $termini );
		return $GLOBALS['__termini'][ (int) $id ][ (string) $tassonomia ];
	}
}

/* --- I termini veri: get_term / wp_insert_term / i term meta -------------- */

if ( ! function_exists( 'get_term' ) ) {
	function get_term( $term_id, $tassonomia = '' ) {
		$term_id = (int) $term_id;
		if ( $term_id <= 0 || ! isset( $GLOBALS['__term'][ $term_id ] ) ) { return null; }
		return $GLOBALS['__term'][ $term_id ];
	}
}
if ( ! function_exists( 'wp_insert_term' ) ) {
	function wp_insert_term( $nome, $tassonomia, $args = array() ) {
		$term_id = (int) $GLOBALS['__prossimo_term']++;
		$GLOBALS['__term'][ $term_id ] = (object) array(
			'term_id'     => $term_id,
			'name'        => (string) $nome,
			'slug'        => (string) ( $args['slug'] ?? sanitize_title( $nome ) ),
			'description' => (string) ( $args['description'] ?? '' ),
			'taxonomy'    => (string) $tassonomia,
			'count'       => 0,
		);
		return array( 'term_id' => $term_id, 'term_taxonomy_id' => $term_id );
	}
}
if ( ! function_exists( 'wp_update_term' ) ) {
	function wp_update_term( $term_id, $tassonomia, $args = array() ) {
		$term_id = (int) $term_id;
		if ( ! isset( $GLOBALS['__term'][ $term_id ] ) ) { return array(); }
		foreach ( array( 'name', 'slug', 'description' ) as $campo ) {
			if ( array_key_exists( $campo, $args ) ) { $GLOBALS['__term'][ $term_id ]->$campo = (string) $args[ $campo ]; }
		}
		return array( 'term_id' => $term_id );
	}
}
if ( ! function_exists( 'get_term_meta' ) ) {
	function get_term_meta( $term_id, $chiave = '', $singolo = false ) {
		$term_id = (int) $term_id;
		$tutti   = $GLOBALS['__term_meta'][ $term_id ] ?? array();
		if ( '' === $chiave ) { return $tutti; }
		$valori = $tutti[ $chiave ] ?? array();
		if ( ! $singolo ) { return $valori; }
		return empty( $valori ) ? '' : $valori[0];
	}
}
if ( ! function_exists( 'update_term_meta' ) ) {
	function update_term_meta( $term_id, $chiave, $valore ) {
		$GLOBALS['__term_meta'][ (int) $term_id ][ (string) $chiave ] = array( $valore );
		return true;
	}
}

require __DIR__ . '/../includes/lingue.php';
require __DIR__ . '/../includes/relazioni.php';
require __DIR__ . '/../includes/segmenti.php';
require __DIR__ . '/../includes/memoria.php';
require __DIR__ . '/../includes/woocommerce.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

function post_finto( $id, $titolo, $slug, $stato = 'publish', $tipo = 'product', $parent = 0 ) {
	$GLOBALS['__post'][ (int) $id ] = (object) array(
		'ID'           => (int) $id,
		'post_type'    => $tipo,
		'post_status'  => $stato,
		'post_title'   => $titolo,
		'post_content' => 'contenuto di ' . $slug,
		'post_excerpt' => 'riassunto di ' . $slug,
		'post_name'    => $slug,
		'post_author'  => 1,
		'post_parent'  => (int) $parent,
		'menu_order'   => 0,
		'post_modified_gmt' => (string) $GLOBALS['__data_base'],
	);
	return (int) $id;
}
function termine_finto( $id, $nome, $tassonomia, $slug = '' ) {
	$GLOBALS['__term'][ (int) $id ] = (object) array(
		'term_id'     => (int) $id,
		'name'        => $nome,
		'slug'        => ( '' === $slug ) ? sanitize_title( $nome ) : $slug,
		'description' => 'descrizione di ' . $nome,
		'taxonomy'    => $tassonomia,
		'count'       => 0,
	);
	return (int) $id;
}

/* ---------------------------------------------------------------- *
 * 1. Chi siamo: WooCommerce c'e' E il cliente l'ha acceso          *
 * ---------------------------------------------------------------- */
echo "attivo\n";

ok( mee_lang_woo_attivo() === true, 'con WooCommerce e l\'interruttore acceso, il modulo e\' attivo' );
update_option( 'mee_lang_woocommerce', 0 );
ok( mee_lang_woo_attivo() === false, 'interruttore spento: il modulo non tocca niente' );
/* [30/10/2026] Il readme promette il negozio incluso: di serie e' ACCESO. Un sito che l'ha
   salvato spento (valore 0 gia' scritto) resta spento; uno che non ha mai deciso (opzione
   assente) lo trova acceso. */
unset( $GLOBALS['__opzioni']['mee_lang_woocommerce'] );
ok( mee_lang_woo_attivo() === true, 'opzione mai scritta: il negozio e\' acceso di serie (il readme lo promette)' );
update_option( 'mee_lang_woocommerce', 0 );
ok( mee_lang_woo_attivo() === false, 'chi l\'ha salvato spento lo ritrova spento' );
update_option( 'mee_lang_woocommerce', 1 );

ok( in_array( 'product', mee_lang_woo_tipi(), true ), 'i prodotti sono fra i tipi che si traducono' );
ok( in_array( 'product_cat', mee_lang_woo_tassonomie(), true ) && in_array( 'product_tag', mee_lang_woo_tassonomie(), true ), 'categorie e tag di prodotto sono le tassonomie del negozio' );

/* ---------------------------------------------------------------- *
 * 2. Il prodotto tradotto: copia, SKU, prezzi                       *
 * ---------------------------------------------------------------- */
echo "prodotto tradotto\n";

// Bilingue: la lingua di traduzione e' una sola (qui il tedesco).
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'de';
$prod = post_finto( 100, 'Barolo Riserva', 'barolo-riserva' );
update_post_meta( $prod, 'mee_lang', 'it' );
update_post_meta( $prod, '_sku', 'BAR-001' );
update_post_meta( $prod, '_regular_price', '29.90' );
update_post_meta( $prod, '_price', '29.90' );
update_post_meta( $prod, '_stock', '12' );
update_post_meta( $prod, '_stock_status', 'instock' );
update_post_meta( $prod, '_manage_stock', 'yes' );
$GLOBALS['__tassonomie'][ $prod ] = array( 'product_cat' );
$GLOBALS['__termini'][ $prod ]['product_cat'] = array( 5 );

ok( mee_lang_woo_e_prodotto( $prod ) === true, 'un product e\' un prodotto' );
ok( mee_lang_woo_e_prodotto( 0 ) === false, 'un ID senza senso non e\' un prodotto' );
ok( mee_lang_woo_crea_traduzione( 0, 'de' ) === 0, 'un ID senza senso non crea niente' );
ok( mee_lang_woo_crea_traduzione( $prod, 'it' ) === 0, 'la lingua base non si traduce in se stessa' );

$copia = mee_lang_woo_crea_traduzione( $prod, 'de' );
ok( $copia > 0, 'il prodotto tedesco nasce (ID ' . $copia . ')' );
ok( get_post( $copia )->post_type === 'product', 'la copia e\' un product vero, non una pagina' );
ok( get_post( $copia )->post_status === 'draft', 'la copia nasce in bozza (28/10: mee-lang non pubblica mai da solo)' );
ok( get_post_meta( $copia, 'mee_lang', true ) === 'de', 'la copia sa di essere in tedesco' );
ok( (int) get_post_meta( $copia, 'mee_lang_base', true ) === $prod, 'la copia sa qual e\' la sua base' );

ok( get_post_meta( $copia, '_sku', true ) === '', 'LO SKU NON SI COPIA (WooCommerce lo vuole unico su tutto il sito)' );

/* [8/10/2026] Il buco trovato dallo scrittore B: _downloadable_files non e'
   nella lista di relazioni.php:300-311, quindi il giro generico lo copiava sul
   prodotto tradotto. Si e' visto FALLIRE prima di correggerlo. */
/* Bilingue: $prod ha gia' la sua copia tedesca, quindi la prova usa un prodotto base nuovo. */
$prod_dig = post_finto( 310, 'Vino digitale', 'vino-digitale' );
update_post_meta( $prod_dig, 'mee_lang', 'it' );
update_post_meta( $prod_dig, '_sku', 'DIG-1' );
$GLOBALS['__tassonomie'][ $prod_dig ] = array( 'product_cat' );
$GLOBALS['__termini'][ $prod_dig ]['product_cat'] = array( 5 );
update_post_meta( $prod_dig, '_downloadable_files', array( 'file-1.zip' ) );
$copia_dig = mee_lang_woo_crea_traduzione( $prod_dig, 'de' );
ok( $copia_dig > 0, 'una copia nasce per la prova dei file digitali' );
ok( get_post_meta( $copia_dig, '_downloadable_files', true ) === '', 'I FILE DIGITALI NON SI COPIANO sulla copia tradotta' );
ok( get_post_meta( $prod_dig, '_downloadable_files', true ) !== '', 'e l\'originale tiene i suoi' );

/* La lista dei meta del negozio che non si copiano: se qualcuno la accorcia,
   questa prova cade. E' il contratto, non un dettaglio. */
$da_non_copiare = mee_lang_woo_meta_da_non_copiare();
foreach ( array( '_sku', '_downloadable_files', '_regular_price', '_sale_price', '_stock', '_stock_status' ) as $chiave_attesa ) {
	ok( in_array( $chiave_attesa, $da_non_copiare, true ), 'la lista dei meta da non copiare contiene ' . $chiave_attesa );
}
/* _price sta nella lista come _regular_price: la copia non si porta dietro
   NESSUN prezzo dal giro generico. L'unico scrittore dei prezzi sulla copia
   e' mee_lang_woo_sincronizza_prezzi(), che legge l'originale e rispetta
   _mee_lang_prezzo_a_mano. Se qualcuno togliesse _price da qui, i prezzi
   avrebbero due scrittori (il giro generico e la sincronizzazione) e la
   guardia del prezzo-a-mano non varrebbe piu' per _price. */
ok( in_array( '_price', $da_non_copiare, true ), '_price sta nella lista: i prezzi li rimette la sincronizzazione, non il giro generico' );
ok( mee_lang_woo_sku( $copia ) === 'BAR-001', 'lo SKU della copia si legge dall\'originale' );
ok( mee_lang_woo_sku( $prod ) === 'BAR-001', 'sull\'originale lo SKU e\' quello' );
ok( mee_lang_woo_sku( 0 ) === '', 'un ID senza senso non ha SKU' );

ok( get_post_meta( $copia, '_regular_price', true ) === '29.90', 'il prezzo si sincronizza' );
ok( get_post_meta( $copia, '_price', true ) === '29.90', 'anche _price si sincronizza' );
ok( get_post_meta( $copia, '_stock', true ) === '12', 'la giacenza si sincronizza' );
ok( get_post_meta( $copia, '_stock_status', true ) === 'instock', 'la disponibilita\' si sincronizza' );

$bis = mee_lang_woo_crea_traduzione( $prod, 'de' );
ok( $bis === 0, 'se la copia esiste gia\' non si crea un doppione' );

/* ---------------------------------------------------------------- *
 * 3. Il prezzo scritto a mano: la promessa al cliente              *
 * ---------------------------------------------------------------- */
echo "prezzo a mano\n";

ok( mee_lang_woo_prezzo_a_mano( $copia ) === false, 'appena nata, la copia non ha un prezzo a mano' );
update_post_meta( $copia, '_regular_price', '34.90' );
mee_lang_woo_segna_prezzo_a_mano( $copia, true );
ok( mee_lang_woo_prezzo_a_mano( $copia ) === true, 'il prezzo a mano si segna' );

update_post_meta( $prod, '_regular_price', '19.90' );
update_post_meta( $prod, '_stock', '3' );
ok( mee_lang_woo_sincronizza_prezzi( $copia ) === false, 'con un prezzo a mano la sincronizzazione NON tocca la copia' );
ok( get_post_meta( $copia, '_regular_price', true ) === '34.90', 'IL PREZZO SCRITTO A MANO RESTA' );
ok( get_post_meta( $copia, '_stock', true ) === '12', 'e anche il resto della scheda resta com\'era' );

/* Tolto il blocco, la sincronizzazione riparte. */
mee_lang_woo_segna_prezzo_a_mano( $copia, false );
ok( mee_lang_woo_sincronizza_prezzi( $copia ) === true, 'tolto il blocco, la sincronizzazione riparte' );
ok( get_post_meta( $copia, '_regular_price', true ) === '19.90', 'e il prezzo torna quello dell\'originale' );
ok( mee_lang_woo_sincronizza_prezzi( $prod ) === false, 'sull\'originale non c\'e\' niente da sincronizzare' );

/* ---------------------------------------------------------------- *
 * 4. Le varianti: figlie del prodotto tradotto                     *
 * ---------------------------------------------------------------- */
echo "varianti\n";

$prod2 = post_finto( 200, 'Maglietta', 'maglietta' );
update_post_meta( $prod2, 'mee_lang', 'it' );
update_post_meta( $prod2, '_sku', 'MAG-1' );
$v1 = post_finto( 201, 'Maglietta - S', 'maglietta-s', 'publish', 'product_variation', $prod2 );
$v2 = post_finto( 202, 'Maglietta - M', 'maglietta-m', 'publish', 'product_variation', $prod2 );
update_post_meta( $v1, '_sku', 'MAG-1-S' );
update_post_meta( $v1, '_price', '15.00' );
update_post_meta( $v2, '_sku', 'MAG-1-M' );
update_post_meta( $v2, '_price', '15.00' );

$copia2 = mee_lang_woo_crea_traduzione( $prod2, 'de' );
ok( $copia2 > 0, 'il prodotto tedesco nasce' );

$var_fatte = mee_lang_woo_crea_varianti( $prod2, $copia2, 'de' );
ok( count( mee_lang_woo_varianti_di( $copia2 ) ) === 2, 'le due varianti tradotte sono figlie del prodotto tradotto' );
$var_tradotta = mee_lang_woo_variante_tradotta( $v1, $copia2 );
ok( $var_tradotta > 0, 'la variante tradotta si ritrova dall\'originale' );
ok( get_post( $var_tradotta )->post_parent === $copia2, 'la variante tradotta e\' figlia della COPIA, non dell\'originale' );
ok( (int) get_post_meta( $var_tradotta, '_mee_lang_variante_di', true ) === $v1, 'la variante tradotta sa da quale variante viene' );
ok( get_post_meta( $var_tradotta, '_sku', true ) === '', 'anche la variante tradotta NON copia lo SKU' );
ok( get_post_meta( $var_tradotta, '_price', true ) === '15.00', 'il prezzo della variante si sincronizza' );

$prima_conteggio = count( mee_lang_woo_varianti_di( $copia2 ) );
$rifatte         = mee_lang_woo_crea_varianti( $prod2, $copia2, 'de' );
ok( count( $rifatte ) === 2, 'rifare le varianti ritrova le stesse due' );
ok( count( mee_lang_woo_varianti_di( $copia2 ) ) === $prima_conteggio, 'e NON ne crea altre (idempotente)' );

/* [31/10/2026] Una variante spenta resta spenta anche tradotta, e la segue quando cambia. */
$v3 = post_finto( 203, 'Maglietta - XL', 'maglietta-xl', 'private', 'product_variation', $prod2 );
mee_lang_woo_crea_varianti( $prod2, $copia2, 'de' );
$v3_fr = mee_lang_woo_variante_tradotta( $v3, $copia2 );
ok( $v3_fr > 0 && 'private' === get_post_status( $v3_fr ), 'la variante spenta nasce spenta anche in tedesco (non si vende per sbaglio)' );
ok( 'publish' === get_post_status( mee_lang_woo_variante_tradotta( $v1, $copia2 ) ), 'quella accesa resta accesa' );
wp_update_post( array( 'ID' => $v3, 'post_status' => 'publish' ) );
mee_lang_woo_allinea_copie( $v3 );
ok( 'publish' === get_post_status( $v3_fr ), 'accesa nell\'originale, si accende anche la traduzione' );
wp_update_post( array( 'ID' => $v3, 'post_status' => 'private' ) );
mee_lang_woo_allinea_copie( $v3 );
ok( 'private' === get_post_status( $v3_fr ), 'spenta nell\'originale, si spegne anche la traduzione' );

/* ---------------------------------------------------------------- *
 * 5. I termini: categorie e tag tradotti come termini veri         *
 * ---------------------------------------------------------------- */
echo "termini\n";

$cat = termine_finto( 5, 'Vini rossi', 'product_cat', 'vini-rossi' );
$GLOBALS['__termini'][ $prod ]['product_cat'] = array( $cat );

ok( mee_lang_woo_lingua_del_termine( $cat ) === '', 'un termine mai toccato non ha lingua' );
$cat_de = mee_lang_woo_traduci_termine( $cat, 'product_cat', 'de' );
ok( $cat_de > 0, 'il termine tedesco nasce (ID ' . $cat_de . ')' );
ok( get_term( $cat_de, 'product_cat' )->name === 'TRADOTTO(it>de):Vini rossi', 'il nome del termine passa dal motore di traduzione' );
ok( get_term( $cat_de, 'product_cat' )->description === 'descrizione di Vini rossi', 'la descrizione si copia: e\' testo del cliente' );
ok( mee_lang_woo_lingua_del_termine( $cat_de ) === 'de', 'il termine tradotto sa di essere in tedesco' );
ok( (int) get_term_meta( $cat_de, 'mee_lang_base', true ) === $cat, 'il termine tradotto sa qual e\' la sua base' );

$gruppo_cat = mee_lang_woo_termini_del_gruppo( $cat_de );
ok( (int) ( $gruppo_cat['it'] ?? 0 ) === $cat && (int) ( $gruppo_cat['de'] ?? 0 ) === $cat_de, 'il gruppo e\' scritto su TUTTI i termini, non solo sull\'ultimo' );
ok( (int) ( mee_lang_woo_termini_del_gruppo( $cat )['de'] ?? 0 ) === $cat_de, 'anche il termine italiano conosce il suo tedesco' );
ok( mee_lang_woo_termine_in_lingua( $cat, 'de' ) === $cat_de, 'dall\'italiano si trova il termine tedesco' );
ok( mee_lang_woo_termine_in_lingua( $cat, 'it' ) === $cat, 'nella sua lingua il termine e\' se stesso' );
ok( mee_lang_woo_termine_in_lingua( $cat, 'es' ) === 0, 'una lingua che non c\'e\' non inventa un termine' );

$cat_de_bis = mee_lang_woo_traduci_termine( $cat, 'product_cat', 'de' );
ok( $cat_de_bis === $cat_de, 'tradurre due volte lo stesso termine non crea doppioni' );

/* Il termine tradotto finisce SULLA COPIA, al posto di quello italiano. */
$assegnati = mee_lang_woo_termini_del_prodotto( $prod, $copia, 'de' );
ok( ( $assegnati['product_cat'] ?? array() ) === array( $cat_de ), 'sulla copia va il termine TRADOTTO, non quello italiano' );
ok( $GLOBALS['__termini'][ $copia ]['product_cat'] === array( $cat_de ), 'e infatti la copia ha il termine tedesco' );
ok( $GLOBALS['__termini'][ $prod ]['product_cat'] === array( $cat ), 'l\'originale tiene il suo termine italiano' );

/* Una tassonomia di attributo (pa_*) si aggiunge da sola. */
$pa = termine_finto( 7, 'Rosso', 'pa_colore', 'rosso' );
$GLOBALS['__tassonomie'][ $prod2 ] = array( 'product_cat', 'pa_colore' );
$GLOBALS['__termini'][ $prod2 ]['pa_colore'] = array( $pa );
$tassonomie = mee_lang_woo_tassonomie_del_prodotto( $prod2 );
ok( in_array( 'pa_colore', $tassonomie, true ), 'l\'attributo-tassonomia del prodotto entra fra le tassonomie da tradurre' );

/* ---------------------------------------------------------------- *
 * 6. Un prodotto non e' una pagina                                 *
 * ---------------------------------------------------------------- */
echo "porta d'ingresso\n";

$pagina = post_finto( 300, 'Chi siamo', 'chi-siamo', 'publish', 'page' );
update_post_meta( $pagina, 'mee_lang', 'it' );
ok( mee_lang_woo_crea_traduzione( $pagina, 'de' ) === 0, 'una pagina NON passa dalla porta del negozio (si traduce dalla scheda Traduci)' );
ok( mee_lang_woo_crea_traduzione( $prod, 'zz' ) === 0, 'una lingua che non esiste non crea niente' );

/* ---------------------------------------------------------------- *
 * 7. I prodotti da tradurre e il conteggio (il difetto 3)           *
 * ---------------------------------------------------------------- */
echo "prodotti da tradurre\n";

/* Un prodotto base SENZA copia, e uno che la copia ce l'ha gia'. */
$prod_terzo = post_finto( 400, 'Olio nuovo', 'olio-nuovo' );
update_post_meta( $prod_terzo, 'mee_lang', 'it' );
$prod_quarto = post_finto( 401, 'Aceto', 'aceto' );
update_post_meta( $prod_quarto, 'mee_lang', 'it' );
$copia_quarto = mee_lang_woo_crea_traduzione( $prod_quarto, 'de' );
ok( $copia_quarto > 0, 'il quarto prodotto ha la sua copia tedesca' );

/* La lingua NON base non deve far cercare i GIA' tradotti: si parte sempre
   dalla lingua base. Prima del fix questa lista tornava i prodotti tedeschi,
   cioe' il contrario di quello che serve. */
$candidati = mee_lang_woo_prodotti_da_tradurre( 'de' );
$ids_candidati = array();
foreach ( $candidati as $c ) { $ids_candidati[] = (int) $c->ID; }
ok( in_array( 400, $ids_candidati, true ), 'un prodotto base senza copia e\' fra i candidati' );
ok( in_array( 401, $ids_candidati, true ), 'anche uno che ha GIA' . "'" . ' la copia resta fra i candidati (il filtro lo fa il chiamante)' );
ok( in_array( $copia_quarto, $ids_candidati, true ) === false, 'una COPIA non e\' mai un candidato da tradurre' );
ok( mee_lang_woo_prodotti_da_tradurre( 'zz' ) === array(), 'una lingua che non esiste non ha candidati' );

$conteggio = mee_lang_woo_conteggio( 'de' );
ok( $conteggio['totali'] >= 4, 'il conteggio guarda tutti i prodotti base (' . $conteggio['totali'] . ')' );
ok( $conteggio['tradotte'] >= 1, 'e conta quelli che hanno la copia tedesca (' . $conteggio['tradotte'] . ')' );
ok( $conteggio['tradotte'] < $conteggio['totali'], 'non tutti sono tradotti: il numero lo dice' );

/* ---------------------------------------------------------------- *
 * 8. Il gancio: la coda non conosce il negozio                    *
 * ---------------------------------------------------------------- */
echo "gancio della coda\n";

/* La coda chiama mee_lang_crea_traduzione() (coda.php:564) e non sa niente di
   WooCommerce. Il modulo ascolta `mee_lang_traduzione_creata` e finisce il
   lavoro. Qui si prova la funzione che il gancio chiama, che e' quella che
   conta: idempotente e muta su quello che non la riguarda. */
$prod_quinto = post_finto( 900, 'Grappa', 'grappa' );
update_post_meta( $prod_quinto, 'mee_lang', 'it' );
update_post_meta( $prod_quinto, '_sku', 'GRA-1' );
update_post_meta( $prod_quinto, '_regular_price', '22.00' );
update_post_meta( $prod_quinto, '_downloadable_files', array( 'g.zip' ) );
$GLOBALS['__tassonomie'][ $prod_quinto ] = array( 'product_cat' );
$GLOBALS['__termini'][ $prod_quinto ]['product_cat'] = array( 5 );

/* Come fa la coda: la copia generica, poi il gancio. */
$copia_coda = mee_lang_crea_traduzione( $prod_quinto, 'de' );
ok( $copia_coda > 0, 'la copia generica nasce (come farebbe la coda)' );
ok( get_post_meta( $copia_coda, '_sku', true ) === '', 'lo SKU non arriva nemmeno sulla copia generica (lista nera di relazioni.php dal 28/11)' );

ok( mee_lang_woo_dopo_copia( $copia_coda, $prod_quinto, 'de' ) === true, 'il gancio finisce il lavoro sul prodotto' );
ok( get_post_meta( $copia_coda, '_sku', true ) === '', 'dopo il gancio lo SKU e\' sparito' );
ok( get_post_meta( $copia_coda, '_downloadable_files', true ) === '', 'dopo il gancio i file digitali sono spariti' );
ok( get_post_meta( $copia_coda, '_regular_price', true ) === '22.00', 'dopo il gancio il prezzo e\' quello giusto' );
ok( $GLOBALS['__termini'][ $copia_coda ]['product_cat'][0] > 0 && $GLOBALS['__termini'][ $copia_coda ]['product_cat'][0] !== 5, 'dopo il gancio la copia ha il termine TRADOTTO' );

ok( mee_lang_woo_dopo_copia( $copia_coda, $prod_quinto, 'de' ) === false, 'chiamato due volte non rifa\' niente (idempotente)' );

/* Su una pagina qualunque il gancio deve essere MUTO e non costare niente. */
ok( mee_lang_woo_dopo_copia( $pagina, 0, 'de' ) === false, 'su una pagina il gancio non fa niente' );
ok( mee_lang_woo_dopo_copia( 0, 0, 'de' ) === false, 'su un ID senza senso il gancio non fa niente' );
update_option( 'mee_lang_woocommerce', 0 );
ok( mee_lang_woo_dopo_copia( $prod_quinto, 0, 'de' ) === false, 'con l\'interruttore spento il gancio non fa niente' );
update_option( 'mee_lang_woocommerce', 1 );

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
