<?php
if ( ! function_exists( 'esc_url_raw' ) ) { function esc_url_raw( $u ) { return (string) $u; } }
/** [19/11/2026] Categorie e tag unici in tutte le lingue (ordine del titolare). Stesso WordPress finto di termini.test.php. */

define( 'ABSPATH', __DIR__ . '/' );
define( 'ARRAY_A', 'ARRAY_A' );
$GLOBALS['__term_meta'] = array();
$GLOBALS['__opzioni'] = array( 'mee_lang_lingua_traduzione' => 'it' );
$GLOBALS['wp_query'] = array();
$GLOBALS['__terms'] = array(
	101 => (object) array( 'term_id' => 101, 'taxonomy' => 'category', 'slug' => 'news' ),
	201 => (object) array( 'term_id' => 201, 'taxonomy' => 'category', 'slug' => 'notizie' ),
	1   => (object) array( 'term_id' => 1, 'taxonomy' => 'category', 'slug' => 'uncategorized', 'name' => 'Uncategorized' ),
	291 => (object) array( 'term_id' => 291, 'taxonomy' => 'category', 'slug' => 'non-categorizzato', 'name' => 'Non categorizzato' ),
	292 => (object) array( 'term_id' => 292, 'taxonomy' => 'category', 'slug' => 'geen-onderdeel-van-een-categorie', 'name' => 'Geen onderdeel van een categorie' ),
	23  => (object) array( 'term_id' => 23, 'taxonomy' => 'category', 'slug' => 'upcoming', 'name' => 'Upcoming' ),
	309 => (object) array( 'term_id' => 309, 'taxonomy' => 'category', 'slug' => 'in-arrivo', 'name' => 'In arrivo' ),
	308 => (object) array( 'term_id' => 308, 'taxonomy' => 'category', 'slug' => 'aankomende', 'name' => 'Aankomende' ),
	27  => (object) array( 'term_id' => 27, 'taxonomy' => 'category', 'slug' => 'studios', 'name' => 'Studios' ),
	436 => (object) array( 'term_id' => 436, 'taxonomy' => 'category', 'slug' => 'studios-it-2', 'name' => 'Studios IT' ),
	435 => (object) array( 'term_id' => 435, 'taxonomy' => 'category', 'slug' => 'studios-nl-2', 'name' => 'Studios NL' ),
);
function is_wp_error( $valore ) { return false; }
function get_term( $id, $tassonomia = '' ) {
	$id = (int) $id;
	if ( ! isset( $GLOBALS['__terms'][ $id ] ) ) { return null; }
	$termine = $GLOBALS['__terms'][ $id ];
	return '' === $tassonomia || $termine->taxonomy === $tassonomia ? $termine : null;
}
function get_term_by( $campo, $valore, $tassonomia ) {
	/* Come WPML acceso: il termine torna sempre quello della lingua del sito (Breed, 26/10). */
	if ( ! empty( $GLOBALS['__come_wpml'] ) && 'term_taxonomy_id' === $campo ) { return get_term( 1, $tassonomia ); }
	$conversioni = array( 501 => 101, 502 => 201, 1 => 1, 291 => 291, 292 => 292, 23 => 23, 309 => 309, 308 => 308, 27 => 27, 436 => 436, 435 => 435 );
	if ( 'term_taxonomy_id' === $campo && isset( $conversioni[ (int) $valore ] ) ) {
		$id = $conversioni[ (int) $valore ];
	} elseif ( 'slug' === $campo ) {
		$id = 0;
		foreach ( $GLOBALS['__terms'] as $id_termine => $termine ) {
			if ( $termine->slug === (string) $valore && $termine->taxonomy === $tassonomia && empty( $GLOBALS['__term_meta'][ (int) $id_termine ]['mee_lang_fuso'] ) ) { $id = (int) $id_termine; break; }
		}
		if ( ! $id ) { return false; }
	} else { return false; }
	return get_term( $id, $tassonomia );
}
function get_term_field( $campo, $id, $tassonomia ) { $termine = get_term( $id, $tassonomia ); return $termine && isset( $termine->$campo ) ? $termine->$campo : ''; }
function get_term_meta( $id, $chiave, $singolo = true ) {
	return isset( $GLOBALS['__term_meta'][ (int) $id ][ $chiave ] ) ? $GLOBALS['__term_meta'][ (int) $id ][ $chiave ] : '';
}
function update_term_meta( $id, $chiave, $valore ) {
	$GLOBALS['__term_meta'][ (int) $id ][ $chiave ] = $valore;
	return true;
}
function get_post_meta( $id, $chiave, $singolo = true ) { return ''; }
function update_post_meta( $id, $chiave, $valore ) { return false; }
function get_option( $nome, $difetto = false ) { return array_key_exists( $nome, $GLOBALS['__opzioni'] ) ? $GLOBALS['__opzioni'][ $nome ] : $difetto; }
function update_option( $nome, $valore ) { $GLOBALS['__opzioni'][ $nome ] = $valore; return true; }
function __( $testo, $dominio = '' ) { return $testo; }
function _n( $singolare, $plurale, $numero, $dominio = '' ) { return 1 === (int) $numero ? $singolare : $plurale; }
function add_action( ...$argomenti ) {}
function add_filter( ...$argomenti ) {}
function apply_filters( $gancio, $valore ) { return $valore; }
function home_url( $percorso = '' ) { return 'https://example.test' . $percorso; }
function wp_parse_url( $url ) { return parse_url( $url ); }
function trailingslashit( $percorso ) { return rtrim( $percorso, '/' ) . '/'; }
function get_locale() { return 'en_US'; }
function has_filter( $gancio ) { return false; }
function did_action( $gancio ) { return 0; }
function is_admin() { return false; }
function get_queried_object_id() { return 0; }
function switch_to_locale( $locale ) { return true; }
function is_category() { return true; }
function is_tag() { return false; }
function is_tax() { return false; }
function get_queried_object() { return get_term( 101, 'category' ); }
function get_term_link( $id, $tassonomia = '' ) {
	$termine = get_term( $id, $tassonomia );
	$url = 'https://example.test/' . $termine->slug . '/';
	return function_exists( 'mee_lang_term_link' ) ? mee_lang_term_link( $url, $termine, $tassonomia ) : $url;
}
function esc_attr( $testo ) { return (string) $testo; }
function esc_url( $testo ) { return (string) $testo; }
function sanitize_key( $valore ) { return strtolower( preg_replace( '/[^a-z0-9_\\\\-]/', '', (string) $valore ) ); }
if ( ! function_exists( 'wp_unslash' ) ) { function wp_unslash( $valore ) { return is_string( $valore ) ? stripslashes( $valore ) : $valore; } }
if ( ! function_exists( 'sanitize_text_field' ) ) { function sanitize_text_field( $valore ) { return trim( (string) $valore ); } }

class wpdb_finto_termini {
	public $prefix = 'wp_';
	public function esc_like( $t ) { return (string) $t; }
	public function prepare( $sql, ...$valori ) {
		if ( 1 === count( $valori ) && is_array( $valori[0] ) ) { $valori = $valori[0]; }
		foreach ( $valori as $valore ) {
			$sql = preg_replace( '/%[ds]/', is_int( $valore ) ? (string) $valore : "'" . addslashes( (string) $valore ) . "'", $sql, 1 );
		}
		return $sql;
	}
	public $term_taxonomy = 'wp_term_taxonomy';
	public function get_var( $sql ) {
		if ( false !== strpos( $sql, "SELECT slug FROM wp_terms WHERE term_id = 201" ) ) { return "notizie"; }
		if ( false !== strpos( $sql, "'mee_lang_fuso'" ) && preg_match( "/t\.slug = '([^']+)'/", $sql, $m ) ) { foreach ( $GLOBALS['__terms'] as $i => $t ) { if ( $t->slug === $m[1] && ! empty( $GLOBALS['__term_meta'][ $i ]['mee_lang_fuso'] ) ) { return $GLOBALS['__term_meta'][ $i ]['mee_lang_fuso']; } } return null; }
		/* term_taxonomy vero: tt_id 501 -> term 101, 502 -> 201, gli altri uguali. */
		if ( preg_match( '/FROM wp_term_taxonomy WHERE term_taxonomy_id = (\d+)/', $sql, $m ) ) {
			$mappa = array( 501 => 101, 502 => 201 );
			$tt = (int) $m[1];
			return isset( $mappa[ $tt ] ) ? $mappa[ $tt ] : ( isset( $GLOBALS['__terms'][ $tt ] ) ? $tt : null );
		}
		return false !== strpos( $sql, 'icl_translations' ) ? 'wp_icl_translations' : null;
	}
	public function get_col( $sql ) { return false !== strpos( $sql, 'SELECT trid' ) ? array( 7337, 7359, 7363 ) : array(); }
	public $terms = "wp_terms";
	public $termmeta = "wp_termmeta";
	public function get_results( $sql, $modo = null ) {
		if ( false !== strpos( $sql, "WHERE t.slug = 'news'" ) ) { return array( (object) array( "lingua" => "en", "gruppo" => serialize( array( "en" => 101, "it" => 201 ) ) ) ); }
		if ( false !== strpos( $sql, 'WHERE trid = 7337' ) ) { return array(
			array( 'element_type' => 'tax_category', 'element_id' => 1, 'language_code' => 'en' ),
			array( 'element_type' => 'tax_category', 'element_id' => 291, 'language_code' => 'it' ),
			array( 'element_type' => 'tax_category', 'element_id' => 292, 'language_code' => 'nl' ),
		); }
		if ( false !== strpos( $sql, 'WHERE trid = 7359' ) ) { return array(
			array( 'element_type' => 'tax_category', 'element_id' => 23, 'language_code' => 'en' ),
			array( 'element_type' => 'tax_category', 'element_id' => 309, 'language_code' => 'it' ),
			array( 'element_type' => 'tax_category', 'element_id' => 308, 'language_code' => 'nl' ),
		); }
		if ( false !== strpos( $sql, 'WHERE trid = 7363' ) ) { return array(
			array( 'element_type' => 'tax_category', 'element_id' => 27, 'language_code' => 'en' ),
			array( 'element_type' => 'tax_category', 'element_id' => 436, 'language_code' => 'it' ),
			array( 'element_type' => 'tax_category', 'element_id' => 435, 'language_code' => 'nl' ),
		); }
		return array();
	}
}
$wpdb = new wpdb_finto_termini();

require dirname( __DIR__ ) . '/includes/lettori.php';
require dirname( __DIR__ ) . '/includes/lettori-wpml.php';
require dirname( __DIR__ ) . '/includes/import.php';
require dirname( __DIR__ ) . '/includes/woocommerce.php';
require_once dirname( __DIR__ ) . '/includes/lingue.php';
require dirname( __DIR__ ) . '/includes/url.php';
require dirname( __DIR__ ) . '/includes/lingua-corrente.php';
require dirname( __DIR__ ) . '/includes/hreflang.php';
require dirname( __DIR__ ) . '/includes/hreflang-gancio.php';

if ( ! function_exists( 'maybe_unserialize' ) ) { function maybe_unserialize( $v ) { return is_string( $v ) && false !== @unserialize( $v ) ? unserialize( $v ) : $v; } }
if ( ! function_exists( 'get_terms' ) ) {
	function get_terms( $a = array() ) {
		$fuori = array();
		foreach ( $GLOBALS['__terms'] as $t ) {
			if ( isset( $a['taxonomy'] ) && ! in_array( $t->taxonomy, (array) $a['taxonomy'], true ) ) { continue; }
			if ( isset( $a['slug'] ) && $t->slug !== $a['slug'] ) { continue; }
			$fuori[] = $t;
		}
		return $fuori;
	}
}
require dirname( __DIR__ ) . '/includes/elenchi.php';

$ko = 0;
function verifica( $condizione, $testo ) {
	global $ko;
	echo ( $condizione ? '  ok   ' : '  NO   ' ) . $testo . "\n";
	if ( ! $condizione ) { $ko++; }
}

/* Breed: la stessa categoria in due copie (en 101, it 201) e un prodotto WooCommerce (en 801, it 802). */
$GLOBALS['__terms'][801] = (object) array( 'term_id' => 801, 'taxonomy' => 'product_cat', 'slug' => 'quadri', 'name' => 'Quadri' );
$GLOBALS['__terms'][802] = (object) array( 'term_id' => 802, 'taxonomy' => 'product_cat', 'slug' => 'quadri-it', 'name' => 'Quadri IT' );
foreach ( array( 101 => 'en', 201 => 'it' ) as $id => $l ) { update_term_meta( $id, 'mee_lang', $l ); update_term_meta( $id, 'mee_lang_gruppo', array( 'en' => 101, 'it' => 201 ) ); }
foreach ( array( 801 => 'en', 802 => 'it' ) as $id => $l ) { update_term_meta( $id, 'mee_lang', $l ); update_term_meta( $id, 'mee_lang_gruppo', array( 'en' => 801, 'it' => 802 ) ); }
$_SERVER['REQUEST_URI'] = '/it/';

/* 1. Le letture non sostituiscono piu' la categoria col fratello di lingua. */
verifica( function_exists( 'mee_lang_tassonomia_traducibile' ) && ! mee_lang_tassonomia_traducibile( 'category' ) && ! mee_lang_tassonomia_traducibile( 'post_tag' ) && mee_lang_tassonomia_traducibile( 'product_cat' ), 'di serie category e post_tag non sono traducibili, product_cat si' );
$letti = mee_lang_filtra_termini_per_lingua( array( get_term( 101 ) ) );
verifica( isset( $letti[0]->term_id ) && 101 === (int) $letti[0]->term_id, 'su /it/ la categoria dell\'articolo resta la 101, non diventa la copia 201' );
$letti = mee_lang_filtra_wp_get_object_terms( array( 101 ), array( 5 ), array( 'category' ), array( 'fields' => 'ids' ) );
verifica( array( 101 ) === $letti, 'wp_get_object_terms di una categoria torna gli stessi id' );
$letti = mee_lang_filtra_termini_post( array( get_term( 101 ) ), 5, 'category' );
verifica( isset( $letti[0]->term_id ) && 101 === (int) $letti[0]->term_id, 'get_the_terms di una categoria torna la stessa categoria' );
/* 4. WooCommerce resta com'e'. */
$letti = mee_lang_filtra_termini_per_lingua( array( get_term( 801 ) ) );
verifica( isset( $letti[0]->term_id ) && 802 === (int) $letti[0]->term_id, 'product_cat resta tradotta: su /it/ la 801 diventa 802' );

/* 2. Le viste per slug (Content Views, WP_Tax_Query) non rimappano lo slug della categoria. */
$argomenti = mee_lang_termini_slug_nella_lingua( array( 'slug' => array( 'news' ), 'number' => 0, 'orderby' => 'none' ), array( 'category' ) );
verifica( array( 'news' ) === $argomenti['slug'], 'su /it/ la vista che cerca lo slug news cerca news, non notizie' );
$clausole = mee_lang_termini_stesso_slug( array( 'where' => '1=1' ), array( 'category' ), array( 'slug' => array( 'news' ), 'number' => 0, 'orderby' => 'none' ) );
verifica( '1=1' === $clausole['where'], 'nessuna lingua aggiunta alla ricerca delle categorie per slug' );

/* Link e archivio: /it/news/ apre la categoria unica. */
verifica( 'https://example.test/it/news/' === mee_lang_term_link( 'https://example.test/news/', get_term( 101 ), 'category' ), 'su /it/ il link della categoria unica porta il prefisso it' );
$archivio = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'it', 'mee_lang_percorso' => 'news' ) );
verifica( isset( $archivio['tax_query'][0]['terms'] ) && 101 === (int) $archivio['tax_query'][0]['terms'], '/it/news/ apre la categoria 101, la stessa di tutte le lingue' );
verifica( isset( $archivio['cat'] ) && 101 === (int) $archivio['cat'], '/it/news/ imposta anche cat=101 (Newspaper legge get_query_var(cat): noweapon apriva la categoria sbagliata)' );
$_SERVER['REQUEST_URI'] = '/news/';
verifica( 'https://example.test/news/' === mee_lang_term_link( 'https://example.test/news/', get_term( 101 ), 'category' ), 'nella lingua del sito il link resta senza prefisso' );

/* 3. La fusione delle copie gia' esistenti (sito importato) e l'import che fonde.
   [19/11/2026] Il titolare: «Se noi disinstalliamo mee-lang non tornano come prima le categorie... deve essere il plugin
   stesso a farlo.» Quindi: niente cancellazioni, copie nascoste con la marca mee_lang_fuso, mappa di prima, Undo e
   disinstallazione che rimettono tutto, fusione automatica una volta sola. */
$GLOBALS['__rel'] = array( 101 => array( 5 ), 201 => array( 6, 8 ), 202 => array( 7 ), 308 => array( 9 ), 309 => array(), 23 => array(), 801 => array( 50 ), 802 => array( 51 ) );
function get_objects_in_term( $id, $tax ) { return isset( $GLOBALS['__rel'][ (int) $id ] ) ? array_values( $GLOBALS['__rel'][ (int) $id ] ) : array(); }
function wp_get_object_terms( $oggetto, $tax, $a = array() ) { $f = array(); foreach ( $GLOBALS['__rel'] as $t => $o ) { if ( isset( $GLOBALS['__terms'][ $t ] ) && $GLOBALS['__terms'][ $t ]->taxonomy === $tax && in_array( (int) $oggetto, $o, true ) ) { $f[] = (int) $t; } } sort( $f ); return $f; }
function wp_set_object_terms( $oggetto, $termini, $tax, $aggiungi = false ) {
	if ( ! $aggiungi ) { foreach ( wp_get_object_terms( $oggetto, $tax ) as $t ) { $GLOBALS['__rel'][ $t ] = array_values( array_diff( $GLOBALS['__rel'][ $t ], array( (int) $oggetto ) ) ); } }
	foreach ( (array) $termini as $t ) { $GLOBALS['__rel'][ (int) $t ][] = (int) $oggetto; $GLOBALS['__rel'][ (int) $t ] = array_values( array_unique( $GLOBALS['__rel'][ (int) $t ] ) ); }
	return true;
}
function wp_remove_object_terms( $oggetto, $termini, $tax ) { foreach ( (array) $termini as $t ) { $GLOBALS['__rel'][ (int) $t ] = array_values( array_diff( (array) ( $GLOBALS['__rel'][ (int) $t ] ?? array() ), array( (int) $oggetto ) ) ); } return true; }
$GLOBALS['__cancellati'] = 0;
function wp_delete_term( $id, $tax ) { $GLOBALS['__cancellati']++; unset( $GLOBALS['__terms'][ (int) $id ], $GLOBALS['__term_meta'][ (int) $id ] ); return true; }
function delete_term_meta( $id, $chiave ) { unset( $GLOBALS['__term_meta'][ (int) $id ][ $chiave ] ); return true; }
if ( ! function_exists( 'delete_option' ) ) { function delete_option( $n ) { unset( $GLOBALS['__opzioni'][ $n ] ); return true; } }
require_once dirname( __DIR__ ) . '/includes/termini-fusi.php';
/* Una copia italiana fuori dal gruppo con lo stesso slug della categoria inglese (Breed, «2026» italiana). */
$GLOBALS['__terms'][202] = (object) array( 'term_id' => 202, 'taxonomy' => 'category', 'slug' => 'news', 'name' => 'News' );
update_term_meta( 202, 'mee_lang', 'it' );
$prima_rel  = $GLOBALS['__rel'];
$prima_meta = $GLOBALS['__term_meta'];
$problema = function_exists( 'mee_lang_termini_doppi_problema' ) ? mee_lang_termini_doppi_problema() : null;
verifica( is_array( $problema ) && 'termini_doppi' === $problema['chiave'] && false !== strpos( $problema['testo'], '2 ' ) && false === stripos( $problema['perche'], 'delete' ), 'il controllo struttura propone di fondere 2 categorie e non parla di cancellare' );
/* [23/11/2026] Revisione wordpress.org: il Fix a mano chiede edit_post su ogni articolo che la fusione sposta. */
if ( ! function_exists( 'current_user_can' ) ) { function current_user_can( $cap, $id = 0 ) { return ! in_array( (int) $id, $GLOBALS['__vietati'] ?? array(), true ); } }
$GLOBALS['__vietati'] = array( 6 );
verifica( function_exists( 'mee_lang_puo_fondere_tutti' ) && false === mee_lang_puo_fondere_tutti() && $prima_rel === $GLOBALS['__rel'], 'senza permesso sull\'articolo 6 il Fix delle categorie non si puo\' fare e non sposta niente' );
$GLOBALS['__vietati'] = array();
verifica( function_exists( 'mee_lang_puo_fondere_tutti' ) && true === mee_lang_puo_fondere_tutti(), 'con il permesso su tutti gli articoli il Fix si puo\' fare' );
$fuse = function_exists( 'mee_lang_fondi_tutti_i_termini' ) ? mee_lang_fondi_tutti_i_termini() : 0;
verifica( 2 === $fuse, 'la fusione unisce le 2 copie (201 e 202)' );
verifica( array( 5, 6, 8, 7 ) === get_objects_in_term( 101, 'category' ), 'gli articoli delle copie passano tutti alla categoria 101' );
verifica( 0 === $GLOBALS['__cancellati'] && null !== get_term( 201 ) && null !== get_term( 202 ), 'nessun termine cancellato: le copie restano al loro posto' );
verifica( 101 === (int) get_term_meta( 201, 'mee_lang_fuso', true ) && 101 === (int) get_term_meta( 202, 'mee_lang_fuso', true ), 'le copie hanno la marca mee_lang_fuso = 101' );
verifica( array( 'en' => 101, 'it' => 201 ) === get_term_meta( 201, 'mee_lang_gruppo', true ) && 'it' === get_term_meta( 201, 'mee_lang', true ), 'i dati delle copie (lingua, gruppo) non si toccano' );
$mappa = get_option( 'mee_lang_termini_prima_fusione', array() );
verifica( isset( $mappa['category']['oggetti'][6], $mappa['category']['oggetti'][7] ) && array( 201 ) === $mappa['category']['oggetti'][6], 'prima di spostare si salva la mappa articolo -> categorie di prima' );
verifica( null !== get_term( 802 ) && array( 'en' => 801, 'it' => 802 ) === get_term_meta( 802, 'mee_lang_gruppo', true ), 'le categorie prodotto non si toccano' );
verifica( 0 === mee_lang_fondi_tutti_i_termini() && null === mee_lang_termini_doppi_problema(), 'rifatta due volte non fa niente e il controllo non propone piu\' niente' );
/* Le copie fuse non escono in nessuna lista (checklist, Quick Edit, REST, selettori, front: tutti passano da get_terms). */
$clausole_fuse = function_exists( 'mee_lang_termini_nascondi_fusi' ) ? mee_lang_termini_nascondi_fusi( array( 'where' => '1=1' ), array( 'category' ), array() ) : array( 'where' => '' );
verifica( false !== strpos( $clausole_fuse['where'], "'mee_lang_fuso'" ) && false !== strpos( $clausole_fuse['where'], 'NOT EXISTS' ), 'get_terms (e quindi checklist, Quick Edit e REST) esclude i termini con la marca mee_lang_fuso' );
/* Undo: tutto come prima. */
function_exists( 'mee_lang_fusione_annulla' ) && mee_lang_fusione_annulla();
verifica( $prima_rel === $GLOBALS['__rel'], 'fusione poi Undo: ogni articolo torna esattamente nelle categorie di prima' );
verifica( $prima_meta === $GLOBALS['__term_meta'] && array() === get_option( 'mee_lang_termini_prima_fusione', array() ), 'dopo l\'Undo niente marche e niente mappa: i termini sono come prima' );
/* Fusione automatica: una volta sola, sul sito importato. */
$GLOBALS['__opzioni']['mee_lang_import_fatto'] = array( 'wpml' => 1 );
$auto1 = function_exists( 'mee_lang_fusione_automatica' ) ? mee_lang_fusione_automatica() : -1;
$rel_dopo_auto = $GLOBALS['__rel'];
$auto2 = function_exists( 'mee_lang_fusione_automatica' ) ? mee_lang_fusione_automatica() : -1;
verifica( 2 === $auto1 && 0 === $auto2 && $rel_dopo_auto === $GLOBALS['__rel'] && $rel_dopo_auto !== $prima_rel && '' !== (string) get_option( 'mee_lang_fusione_fatta', '' ), 'la fusione automatica parte da sola una volta, la seconda volta non fa niente' );
function_exists( 'mee_lang_fusione_annulla' ) && mee_lang_fusione_annulla();
unset( $GLOBALS['__opzioni']['mee_lang_import_fatto'], $GLOBALS['__opzioni']['mee_lang_fusione_fatta'] );

$gruppo_import = array( 'tipo' => 'termine', 'base' => array( 'lingua' => 'en', 'id' => 23 ), 'membri' => array(
	'en' => array( 'id' => 23, 'tassonomia' => 'category' ), 'it' => array( 'id' => 309, 'tassonomia' => 'category' ), 'nl' => array( 'id' => 308, 'tassonomia' => 'category' ) ) );
verifica( true === mee_lang_import_adotta_gruppo( $gruppo_import, array() ), 'l\'import accetta il gruppo di categorie' );
verifica( array( 9 ) === get_objects_in_term( 23, 'category' ) && null !== get_term( 308 ) && 23 === (int) get_term_meta( 308, 'mee_lang_fuso', true ), 'l\'import fonde le copie nella categoria inglese 23 e sposta l\'articolo olandese, senza cancellare la copia' );
mee_lang_import_annulla( 'prova' );
verifica( array( 9 ) === get_objects_in_term( 308, 'category' ) && array() === get_objects_in_term( 23, 'category' ), '«Undo the import»: l\'articolo olandese torna nella sua categoria olandese' );
/* [19/11/2026] Il titolare: pagine, slug e indirizzi restano come sono. Breed: il menu olandese punta a /nl/tentoonstellingen-old/
   e l'italiano a /it/mostre-old/: dopo la fusione quelle copie (nascoste) aprono la categoria base, mai 404. */
$GLOBALS['__terms'][401] = (object) array( 'term_id' => 401, 'taxonomy' => 'category', 'slug' => 'exhibitions-old', 'name' => 'Exhibitions' );
$GLOBALS['__terms'][402] = (object) array( 'term_id' => 402, 'taxonomy' => 'category', 'slug' => 'mostre-old', 'name' => 'Mostre' );
$GLOBALS['__terms'][403] = (object) array( 'term_id' => 403, 'taxonomy' => 'category', 'slug' => 'tentoonstellingen-old', 'name' => 'Tentoonstellingen' );
foreach ( array( 401 => 'en', 402 => 'it', 403 => 'nl' ) as $id => $l ) { update_term_meta( $id, 'mee_lang', $l ); update_term_meta( $id, 'mee_lang_gruppo', array( 'en' => 401, 'it' => 402, 'nl' => 403 ) ); }
$GLOBALS['__rel'][402] = array( 60 ); $GLOBALS['__rel'][403] = array( 61 );
mee_lang_fondi_termini( array( 'en' => 401, 'it' => 402, 'nl' => 403 ), 'category' );
$archivio_it = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'it', 'mee_lang_percorso' => 'mostre-old' ) );
// SOLO-PRO $archivio_nl = mee_lang_url_risolvi( array( 'mee_lang_lingua' => 'nl', 'mee_lang_percorso' => 'tentoonstellingen-old' ) );
verifica( isset( $archivio_it['tax_query'][0]['terms'] ) && 401 === (int) $archivio_it['tax_query'][0]['terms'] && ! isset( $archivio_it['error'] ), '/it/mostre-old/ (copia fusa) apre la categoria base 401, non 404' );
// SOLO-PRO /* Il Free e' bilingue (sito + una traduzione): con due traduzioni (it e nl) uno scenario
// SOLO-PRO    con nl attivo non esiste nel Free. */
// SOLO-PRO verifica( isset( $archivio_nl['tax_query'][0]['terms'] ) && 401 === (int) $archivio_nl['tax_query'][0]['terms'], '/nl/tentoonstellingen-old/ (copia fusa) apre la categoria base 401, non 404' );
mee_lang_fusione_annulla();
$GLOBALS['__term_meta'][801] = $GLOBALS['__term_meta'][802] = array();
$gruppo_prodotti = array( 'tipo' => 'termine', 'base' => array( 'lingua' => 'en', 'id' => 801 ), 'membri' => array( 'en' => array( 'id' => 801, 'tassonomia' => 'product_cat' ), 'it' => array( 'id' => 802, 'tassonomia' => 'product_cat' ) ) );
verifica( true === mee_lang_import_adotta_gruppo( $gruppo_prodotti, array() ) && 'it' === get_term_meta( 802, 'mee_lang', true ) && null !== get_term( 802 ), 'l\'import tiene le categorie prodotto in copia per lingua, come prima' );
/* [20/11/2026] Breed /nl/2026/: sull'archivio di una categoria unica il selettore dava a «en» il link olandese e a «it» la home. */
$_SERVER['REQUEST_URI'] = '/it/news/';
$GLOBALS['mee_lang_lingua_link'] = 'en';
verifica( 'https://example.test/news/' === get_term_link( 101, 'category' ), 'categoria unica: con la lingua chiesta en il link non ha prefisso, anche da /it/' );
unset( $GLOBALS['mee_lang_lingua_link'] );
$tag = (string) mee_lang_hreflang_del_post();
verifica( false !== strpos( $tag, 'https://example.test/news/' ) && false !== strpos( $tag, 'https://example.test/it/news/' ), 'archivio della categoria unica: hreflang con lo stesso termine in en e in it' );
/* [20/11/2026] la categoria unica tiene una descrizione per lingua (Breed: uno shortcode Content Views per lingua). */
if ( ! function_exists( 'metadata_exists' ) ) { function metadata_exists( $tipo, $id, $chiave ) { return isset( $GLOBALS['__term_meta'][ (int) $id ][ $chiave ] ); } }
@include_once dirname( __DIR__ ) . '/includes/termini-descrizione.php';
update_term_meta( 101, 'mee_lang_descrizione_it', '[pt_view id="it1"]' );
$_SERVER['REQUEST_URI'] = '/it/news/';
$t = function_exists( 'mee_lang_descrizione_nel_termine' ) ? mee_lang_descrizione_nel_termine( clone get_term( 101 ), 'category' ) : null;
verifica( is_object( $t ) && '[pt_view id="it1"]' === $t->description, 'su /it/ la categoria unica mostra la sua descrizione italiana' );
$_SERVER['REQUEST_URI'] = '/news/';
$t = function_exists( 'mee_lang_descrizione_nel_termine' ) ? mee_lang_descrizione_nel_termine( clone get_term( 101 ), 'category' ) : null;
verifica( is_object( $t ) && '[pt_view id="it1"]' !== (string) $t->description, 'nella lingua del sito resta la descrizione normale' );
/* [20/11/2026] Breed: il campo usciva con name=\"...\" e il salvataggio non lo vedeva. */
if ( ! function_exists( 'wp_nonce_field' ) ) { function wp_nonce_field( ...$a ) {} }
if ( ! function_exists( 'esc_textarea' ) ) { function esc_textarea( $t ) { return (string) $t; } }
if ( ! function_exists( 'esc_html' ) ) { function esc_html( $t ) { return (string) $t; } }
ob_start(); mee_lang_descrizione_campi( get_term( 101 ) ); $campo = ob_get_clean();
verifica( false !== strpos( $campo, '<textarea name="mee_lang_descrizione[it]"' ), 'il campo della descrizione italiana ha il nome giusto (senza barre)' );
/* [20/11/2026] Fusion: un campo svuotato restava pieno con la descrizione vecchia della copia fusa. */
update_term_meta( 101, 'mee_lang_descrizione_it', '' );
verifica( '' === mee_lang_descrizione_in_lingua( 101, 'it' ), 'una descrizione svuotata resta vuota' );
echo $ko ? "{$ko} PROVE ROSSE\n" : "TUTTO VERDE\n";
exit( $ko ? 1 : 0 );
