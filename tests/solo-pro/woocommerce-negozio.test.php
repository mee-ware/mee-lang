<?php
/**
 * Arbitro per la vetrina WooCommerce di mee-lang
 * (includes/woocommerce-negozio.php).
 *
 * PHP puro con il WordPress finto scritto a mano, come le altre prove del
 * plugin: si lancia senza WordPress e senza WooCommerce.
 *
 * Le regole che si verificano (il modello deciso, non si discute):
 * - le pagine di WooCommerce (Negozio, Carrello, Cassa, Il mio account,
 *   Termini) sul front-end sono quelle della lingua corrente, MA una copia in
 *   bozza o che punta a un ID morto lascia la pagina originale: mai un carrello
 *   bianco;
 * - nel PANNELLO le option restano quelle scritte (la guardia `is_admin()`):
 *   il titolare che apre la Cassa per sistemarla non deve trovare quella
 *   tedesca;
 * - le stringhe di WooCommerce si traducono SOLO sul dominio `woocommerce`,
 *   SOLO fuori dalla lingua base, e SOLO con la memoria locale: dentro il
 *   filtro `gettext` non si chiama mai la traduzione automatica (il front-end
 *   non deve aspettare);
 * - una frase gia' tradotta non costa una seconda query (la memoria della
 *   richiesta), perche' una pagina di negozio la chiede decine di volte;
 * - l'email dell'ordine parte nella lingua dell'ordine, e quando la lingua non
 *   si sa il locale resta quello di partenza;
 * - la vista del pannello dice lo stato di ogni prodotto, accoda con la coda
 *   che c'e' gia', e senza WooCommerce lo dice invece di morire.
 *
 * In fondo c'e' la prova delle due rotture apposta (vedi il resoconto): qui
 * ogni asserzione puo' fallire davvero.
 */

define( 'ABSPATH', __DIR__ . '/' );
if ( ! defined( 'ARRAY_A' ) ) { define( 'ARRAY_A', 'ARRAY_A' ); }

/* WooCommerce finto: a mee_lang_woo_attivo() basta che la classe esista. */
class WooCommerce {}

/* Un ordine finto, con i suoi meta come li legge WooCommerce. */
class Ordine_finto {
	private $meta = array();
	public function __construct( $meta ) { $this->meta = (array) $meta; }
	public function get_meta( $chiave ) { return isset( $this->meta[ $chiave ] ) ? $this->meta[ $chiave ] : ''; }
	public function get_id() { return 0; }
}

$GLOBALS['__locale']      = 'it_IT';
$GLOBALS['__opzioni']     = array(
	'mee_lang_woocommerce' => 1,
	'mee_lang_lingue'      => array( 'de', 'fr' ),
);
$GLOBALS['__post']        = array();
$GLOBALS['__meta']        = array();
$GLOBALS['__prossimo_id'] = 100;
$GLOBALS['__queried']     = 0;
$GLOBALS['__is_admin']    = false;
$GLOBALS['__puo']         = true;   /* current_user_can( 'manage_options' ) */
$GLOBALS['__woo_c_e']     = true;   /* WooCommerce installato */
$GLOBALS['__ganci']       = array( 'filter' => array(), 'action' => array() );
$GLOBALS['__rete']        = 0;      /* quante volte il filtro ha chiamato la traduzione automatica */
$GLOBALS['__coda']        = array();
$GLOBALS['__ritorno']     = array();
$GLOBALS['__redirect']    = '';

/* --- Le poche funzioni di WordPress che servono ------------------------- */

if ( ! function_exists( 'get_option' ) ) { function get_option( $n, $d = false ) { return array_key_exists( $n, $GLOBALS['__opzioni'] ) ? $GLOBALS['__opzioni'][ $n ] : $d; } }
if ( ! function_exists( 'update_option' ) ) { function update_option( $n, $v ) { $GLOBALS['__opzioni'][ $n ] = $v; return true; } }
if ( ! function_exists( 'get_locale' ) ) { function get_locale() { return $GLOBALS['__locale']; } }
if ( ! function_exists( 'is_admin' ) ) { function is_admin() { return (bool) $GLOBALS['__is_admin']; } }
if ( ! function_exists( 'current_user_can' ) ) { function current_user_can( $c ) { return (bool) $GLOBALS['__puo']; } }
if ( ! function_exists( 'wp_unslash' ) ) { function wp_unslash( $v ) { return is_string( $v ) ? stripslashes( $v ) : $v; } }
if ( ! function_exists( 'sanitize_key' ) ) { function sanitize_key( $k ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $k ) ); } }
if ( ! function_exists( 'sanitize_title' ) ) { function sanitize_title( $t ) { return strtolower( preg_replace( '/[^a-z0-9\-]+/i', '-', (string) $t ) ); } }
if ( ! function_exists( 'sanitize_text_field' ) ) { function sanitize_text_field( $s ) { return trim( (string) $s ); } }
if ( ! function_exists( 'is_wp_error' ) ) { function is_wp_error( $t ) { return false; } }
if ( ! function_exists( 'wp_strip_all_tags' ) ) { function wp_strip_all_tags( $t ) { return strip_tags( (string) $t ); } }

/* L'escaping VERO (htmlspecialchars): cosi' la prova dell'escaping nella vista
   puo' fallire davvero. */
if ( ! function_exists( 'esc_html' ) ) { function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); } }
if ( ! function_exists( 'esc_attr' ) ) { function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); } }
if ( ! function_exists( 'esc_url' ) ) { function esc_url( $u ) { return htmlspecialchars( (string) $u, ENT_QUOTES, 'UTF-8' ); } }

if ( ! function_exists( '__' ) ) { function __( $t, $d = null ) { return $t; } }
if ( ! function_exists( 'esc_html__' ) ) { function esc_html__( $t, $d = null ) { return esc_html( $t ); } }
if ( ! function_exists( 'esc_html_e' ) ) { function esc_html_e( $t, $d = null ) { echo esc_html( $t ); } }

if ( ! function_exists( 'admin_url' ) ) { function admin_url( $p = '' ) { return 'https://negozio.test/wp-admin/' . ltrim( (string) $p, '/' ); } }
if ( ! function_exists( 'add_query_arg' ) ) {
	function add_query_arg( $argomenti, $url ) {
		$pezzi = array();
		foreach ( (array) $argomenti as $k => $v ) { $pezzi[] = rawurlencode( (string) $k ) . '=' . rawurlencode( (string) $v ); }
		return rtrim( (string) $url, '?' ) . '?' . implode( '&', $pezzi );
	}
}
if ( ! function_exists( 'wp_safe_redirect' ) ) { function wp_safe_redirect( $u ) { $GLOBALS['__redirect'] = (string) $u; return true; } }
if ( ! function_exists( 'wp_nonce_field' ) ) {
	function wp_nonce_field( $azione, $nome = '_wpnonce', $riferimento = true, $echo = true ) {
		$h = '<input type="hidden" name="' . esc_attr( $nome ) . '" value="' . esc_attr( 'NONCE-' . $azione ) . '" />';
		if ( $echo ) { echo $h; return; }
		return $h;
	}
}
if ( ! function_exists( 'check_admin_referer' ) ) {
	function check_admin_referer( $azione, $nome = '_wpnonce' ) {
		$dato = isset( $_REQUEST[ $nome ] ) ? (string) $_REQUEST[ $nome ] : '';
		if ( 'NONCE-' . $azione !== $dato ) { throw new RuntimeException( 'nonce' ); }
		return true;
	}
}
if ( ! function_exists( 'wp_die' ) ) { function wp_die( $m = '', $c = 0 ) { throw new RuntimeException( 'wp_die' ); } }
if ( ! function_exists( 'checked' ) ) {
	function checked( $a, $b = true, $echo = true ) {
		$h = ( (string) $a === (string) $b ) ? " checked='checked'" : '';
		if ( $echo ) { echo $h; return; }
		return $h;
	}
}
if ( ! function_exists( 'current_time' ) ) { function current_time( $t = 'mysql' ) { return '2026-10-08 09:00:00'; } }

/* I ganci: qui si registra DAVVERO, cosi' i filtri si possono provare. */
if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $tag, $cb, $prio = 10, $args = 1 ) {
		$GLOBALS['__ganci']['filter'][ $tag ][] = array( 'cb' => $cb, 'prio' => (int) $prio, 'args' => (int) $args );
		return true;
	}
}
if ( ! function_exists( 'remove_filter' ) ) {
	function remove_filter( $tag, $cb, $prio = 10 ) {
		if ( empty( $GLOBALS['__ganci']['filter'][ $tag ] ) ) { return false; }
		foreach ( $GLOBALS['__ganci']['filter'][ $tag ] as $i => $g ) {
			if ( $g['cb'] === $cb ) { unset( $GLOBALS['__ganci']['filter'][ $tag ][ $i ] ); $GLOBALS['__ganci']['filter'][ $tag ] = array_values( $GLOBALS['__ganci']['filter'][ $tag ] ); return true; }
		}
		return false;
	}
}
if ( ! function_exists( 'add_action' ) ) {
	function add_action( $tag, $cb, $prio = 10, $args = 1 ) {
		$GLOBALS['__ganci']['action'][ $tag ][] = array( 'cb' => $cb, 'prio' => (int) $prio, 'args' => (int) $args );
		return true;
	}
}
if ( ! function_exists( 'has_filter' ) ) {
	function has_filter( $tag, $cb = false ) {
		if ( empty( $GLOBALS['__ganci']['filter'][ $tag ] ) ) { return false; }
		if ( false === $cb ) { return true; }
		foreach ( $GLOBALS['__ganci']['filter'][ $tag ] as $g ) { if ( $g['cb'] === $cb ) { return true; } }
		return false;
	}
}
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $tag, $valore ) {
		$extra = array_slice( func_get_args(), 2 );
		if ( empty( $GLOBALS['__ganci']['filter'][ $tag ] ) ) { return $valore; }
		$ganci = $GLOBALS['__ganci']['filter'][ $tag ];
		usort( $ganci, function ( $a, $b ) { return $a['prio'] <=> $b['prio']; } );
		foreach ( $ganci as $g ) {
			$argomenti = array_merge( array( $valore ), $extra );
			if ( $g['args'] > 0 ) { $argomenti = array_slice( $argomenti, 0, $g['args'] ); }
			$valore = call_user_func_array( $g['cb'], $argomenti );
		}
		return $valore;
	}
}
if ( ! function_exists( 'do_action' ) ) { function do_action( $tag ) { return null; } }

/* --- I post finti -------------------------------------------------------- */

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
if ( ! function_exists( 'get_queried_object_id' ) ) { function get_queried_object_id() { return (int) $GLOBALS['__queried']; } }
if ( ! function_exists( 'get_edit_post_link' ) ) { function get_edit_post_link( $id = 0 ) { return 'https://negozio.test/wp-admin/post.php?post=' . (int) $id . '&action=edit'; } }
if ( ! function_exists( 'maybe_unserialize' ) ) {
	function maybe_unserialize( $v ) {
		if ( ! is_string( $v ) ) { return $v; }
		$prova = @unserialize( $v );
		return false === $prova && 'b:0;' !== $v ? $v : $prova;
	}
}
if ( ! function_exists( 'wp_trash_post' ) ) {
	function wp_trash_post( $id ) {
		if ( isset( $GLOBALS['__post'][ (int) $id ] ) ) { $GLOBALS['__post'][ (int) $id ]->post_status = 'trash'; }
		return true;
	}
}
if ( ! function_exists( 'get_post_taxonomies' ) ) { function get_post_taxonomies( $id ) { return array(); } }
if ( ! function_exists( 'wp_get_object_terms' ) ) { function wp_get_object_terms( $id, $tassonomia, $args = array() ) { return array(); } }
if ( ! function_exists( 'wp_set_object_terms' ) ) { function wp_set_object_terms( $id, $termini, $tassonomia, $append = false ) { return array(); } }
if ( ! function_exists( 'get_term_meta' ) ) { function get_term_meta( $term_id, $chiave = '', $singolo = false ) { return $singolo ? '' : array(); } }
if ( ! function_exists( 'update_term_meta' ) ) { function update_term_meta( $term_id, $chiave, $valore ) { return true; } }
if ( ! function_exists( 'get_term' ) ) { function get_term( $term_id, $tassonomia = '' ) { return null; } }
if ( ! function_exists( 'wp_insert_term' ) ) { function wp_insert_term( $nome, $tassonomia, $args = array() ) { return array( 'term_id' => 0 ); } }

/**
 * get_posts finto, con il minimo di meta_query che serve al modulo A per
 * l'elenco dei prodotti da tradurre (uguaglianza e NOT EXISTS).
 */
if ( ! function_exists( 'negozio_meta_query' ) ) {
	function negozio_meta_query( $id, $mq ) {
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
		$post_type   = (string) ( $args['post_type'] ?? 'post' );
		$post_status = (string) ( $args['post_status'] ?? 'publish' );
		$meta_key    = (string) ( $args['meta_key'] ?? '' );
		$parent      = array_key_exists( 'post_parent', $args ) ? (int) $args['post_parent'] : null;
		$ids         = array();

		foreach ( $GLOBALS['__post'] as $id => $p ) {
			if ( 'any' !== $post_type && (string) $p->post_type !== $post_type ) { continue; }
			if ( 'any' !== $post_status && (string) $p->post_status !== $post_status ) { continue; }
			if ( null !== $parent && (int) ( $p->post_parent ?? 0 ) !== $parent ) { continue; }
			if ( '' !== $meta_key ) {
				if ( ! isset( $GLOBALS['__meta'][ (int) $id ][ $meta_key ] ) ) { continue; }
				if ( isset( $args['meta_value'] ) && (string) $GLOBALS['__meta'][ (int) $id ][ $meta_key ][0] !== (string) $args['meta_value'] ) { continue; }
			}
			if ( ! empty( $args['meta_query'] ) && ! negozio_meta_query( (int) $id, $args['meta_query'] ) ) { continue; }
			$ids[] = (int) $id;
		}

		if ( 'ids' === ( $args['fields'] ?? '' ) ) { return $ids; }
		$out = array();
		foreach ( $ids as $i ) { $out[] = $GLOBALS['__post'][ $i ]; }
		return $out;
	}
}

/* --- Il motore di traduzione: NON si deve mai sentire dal filtro --------- */

if ( ! function_exists( 'mee_lang_traduci_testo' ) ) {
	function mee_lang_traduci_testo( $testo, $da, $a, $contesto = '' ) {
		$GLOBALS['__rete']++;
		return 'RETE(' . $a . '):' . $testo;
	}
}

/* La coda vera non c'e' in una prova in PHP puro: si registra chi la chiama. */
if ( ! function_exists( 'mee_lang_coda_crea' ) ) {
	function mee_lang_coda_crea( $tipo = 'page', $lingua = '', $numero = 50 ) {
		$GLOBALS['__coda'][] = array( 'tipo' => (string) $tipo, 'lingua' => (string) $lingua, 'numero' => (int) $numero );
		return array( 'id' => 'lavoro-' . (string) $lingua );
	}
}

/* Il ritorno al pannello: si ferma qui invece di fare la redirect vera. */
if ( ! function_exists( 'mee_lang_torna_al_pannello' ) ) {
	function mee_lang_torna_al_pannello( $scheda, $esito, $extra = array() ) {
		$GLOBALS['__ritorno'] = array( 'scheda' => (string) $scheda, 'esito' => (string) $esito, 'extra' => (array) $extra );
		throw new RuntimeException( 'ritorno' );
	}
}

/* --- Il $wpdb finto: solo la tabella della memoria ---------------------- */

class wpdb_negozio_finto {

	public $prefix  = 'wp_';
	public $righe   = array();   /* impronta => traduzione */
	public $letture = 0;

	public function prepare( $query, ...$args ) {
		if ( 1 === count( $args ) && is_array( $args[0] ) ) { $args = $args[0]; }
		$fuori = (string) $query;
		foreach ( $args as $valore ) {
			$pos = strpos( $fuori, '%s' );
			if ( false === $pos ) { break; }
			$fuori = substr_replace( $fuori, "'" . str_replace( "'", "''", (string) $valore ) . "'", $pos, 2 );
		}
		return $fuori;
	}

	public function get_row( $query, $modo = null ) {
		$this->letture++;
		if ( preg_match( "/impronta = '([^']*)'/", (string) $query, $trovato ) && isset( $this->righe[ $trovato[1] ] ) ) {
			return array( 'tradotto' => (string) $this->righe[ $trovato[1] ], 'a_mano' => 0 );
		}
		return null;
	}
}

$GLOBALS['wpdb'] = new wpdb_negozio_finto();

/* [30/10/2026] Il salvataggio a mano nella memoria: qui si registra chi lo chiama (la memoria vera
   scrive con update()/insert() che il $wpdb finto non ha) e si mette anche nella memoria finta. */
if ( ! function_exists( 'mee_lang_memoria_salva_a_mano' ) ) {
	function mee_lang_memoria_salva_a_mano( $originale, $da, $a, $tradotto ) {
		global $wpdb;
		$GLOBALS['__salvate'][] = array( (string) $originale, (string) $da, (string) $a, (string) $tradotto );
		$wpdb->righe[ mee_lang_impronta_testo( $originale, $da, $a ) ] = (string) $tradotto;
		return true;
	}
}
$GLOBALS['__salvate'] = array();

/* --- I file veri del plugin --------------------------------------------- */

require __DIR__ . '/../../includes/lingue.php';
require __DIR__ . '/../../includes/lingua-corrente.php';
require __DIR__ . '/../../includes/relazioni.php';
require __DIR__ . '/../../includes/segmenti.php';
require __DIR__ . '/../../includes/memoria.php';
require __DIR__ . '/../../includes/woocommerce.php';
require __DIR__ . '/../../includes/woocommerce-negozio.php';

/* --- Aiutanti della prova ------------------------------------------------ */

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

function post_finto( $id, $titolo, $slug, $stato = 'publish', $tipo = 'page', $genitore = 0 ) {
	$GLOBALS['__post'][ (int) $id ] = (object) array(
		'ID'           => (int) $id,
		'post_type'    => (string) $tipo,
		'post_status'  => (string) $stato,
		'post_title'   => (string) $titolo,
		'post_content' => '',
		'post_excerpt' => '',
		'post_name'    => (string) $slug,
		'post_author'  => 1,
		'post_parent'  => (int) $genitore,
		'menu_order'   => 0,
		'post_modified_gmt' => '2026-10-08 09:00:00',
	);
	return (int) $id;
}
function meta_finto( $id, $chiave, $valore ) { $GLOBALS['__meta'][ (int) $id ][ (string) $chiave ] = array( $valore ); }

/** Riempie la memoria finta con una traduzione. */
function memoria_finta( $testo, $da, $a, $tradotto ) {
	global $wpdb;
	$wpdb->righe[ mee_lang_impronta_testo( $testo, $da, $a ) ] = (string) $tradotto;
}

/** Guarda il negozio in una lingua (o nella lingua base, con stringa vuota). */
function lingua_finta( $codice ) {
	if ( '' === (string) $codice ) { unset( $_GET['lang'] ); } else { $_GET['lang'] = (string) $codice; }
}
function azzera_ordine_in_lavorazione() {
	unset( $_GET['order_id'], $_REQUEST['order_id'], $_GET['order-received'], $_REQUEST['order-received'] );
}
/** Quanti argomenti accetta un gancio registrato. */
function gancio_args( $tag, $cb ) {
	foreach ( $GLOBALS['__ganci']['filter'][ $tag ] ?? array() as $g ) { if ( $g['cb'] === $cb ) { return (int) $g['args']; } }
	return -1;
}

/* Un cliente che allunga l'elenco delle frasi: prova che i filtri funzionano.
   Si registra PRIMA di qualunque chiamata, perche' la mappa delle frasi si
   costruisce una volta sola per richiesta. */
function prova_aggiunge_frase( $frasi ) {
	$frasi['Paga ora'] = array( 'en' => 'Pay now' );
	return $frasi;
}
function prova_aggiunge_alla_lista( $elenco ) {
	$elenco[] = 'Spedizione gratis';
	return $elenco;
}
function prova_negozio_c_e( $c_e ) { return (bool) $GLOBALS['__woo_c_e']; }
add_filter( 'mee_lang_woo_frasi_negozio', 'prova_aggiunge_frase' );
add_filter( 'mee_lang_woo_stringhe_da_tradurre', 'prova_aggiunge_alla_lista' );
add_filter( 'mee_lang_woo_negozio_c_e', 'prova_negozio_c_e' );

/* ======================================================================== *
 * 1. Le pagine del negozio                                                 *
 * ======================================================================== */
echo "pagine del negozio\n";

post_finto( 10, 'Negozio', 'negozio' );
meta_finto( 10, 'mee_lang', 'it' );
meta_finto( 10, 'mee_lang_gruppo', array( 'it' => 10, 'de' => 11, 'fr' => 12 ) );
post_finto( 11, 'Shop', 'shop' );
meta_finto( 11, 'mee_lang', 'de' );
post_finto( 12, 'Boutique', 'boutique', 'draft' );
meta_finto( 12, 'mee_lang', 'fr' );

post_finto( 20, 'Carrello', 'carrello' );
meta_finto( 20, 'mee_lang_gruppo', array( 'it' => 20, 'de' => 21 ) );
post_finto( 21, 'Warenkorb', 'warenkorb', 'draft' );   /* bozza: NON si manda al cliente */
meta_finto( 21, 'mee_lang', 'de' );

post_finto( 30, 'Cassa', 'cassa' );
meta_finto( 30, 'mee_lang_gruppo', array( 'it' => 30, 'de' => 31, 'fr' => 9999 ) );
post_finto( 31, 'Kasse', 'kasse' );
meta_finto( 31, 'mee_lang', 'de' );

post_finto( 40, 'Il mio account', 'account' );
meta_finto( 40, 'mee_lang_gruppo', array( 'it' => 40, 'de' => 41 ) );
post_finto( 41, 'Mein Konto', 'mein-konto' );
meta_finto( 41, 'mee_lang', 'de' );

post_finto( 50, 'Termini', 'termini' );
meta_finto( 50, 'mee_lang_gruppo', array( 'it' => 50, 'de' => 51 ) );
post_finto( 51, 'AGB', 'agb' );
meta_finto( 51, 'mee_lang', 'de' );

post_finto( 60, 'Orfana', 'orfana' );
meta_finto( 60, 'mee_lang_gruppo', array( 'it' => 60, 'de' => 61 ) );   /* 61 non esiste */

lingua_finta( '' );
ok( mee_lang_woo_pagina_in_lingua( 0 ) === 0, 'un ID senza senso non trova nessuna pagina' );
ok( mee_lang_woo_pagina_in_lingua( 10 ) === 0, 'nella lingua base la pagina resta quella di WooCommerce' );
ok( (int) apply_filters( 'option_woocommerce_shop_page_id', 10 ) === 10, 'nella lingua base il filtro non tocca la option' );

lingua_finta( 'de' );
ok( mee_lang_woo_pagina_in_lingua( 10 ) === 11, 'in tedesco la pagina Negozio e\' la copia tedesca (tornato ' . mee_lang_woo_pagina_in_lingua( 10 ) . ')' );
ok( (int) apply_filters( 'option_woocommerce_shop_page_id', 10 ) === 11, 'IL FILTRO DELLA OPTION porta il Negozio tedesco' );
ok( mee_lang_woo_pagina_in_lingua( 20 ) === 0, 'una copia in BOZZA non si usa: meglio la pagina originale' );
ok( (int) apply_filters( 'option_woocommerce_cart_page_id', 20 ) === 20, 'il Carrello in bozza lascia il carrello italiano: mai un carrello bianco' );
ok( (int) apply_filters( 'option_woocommerce_checkout_page_id', 30 ) === 31, 'la Cassa tedesca e\' quella della lingua' );
ok( (int) apply_filters( 'option_woocommerce_myaccount_page_id', 40 ) === 41, 'Il mio account segue la lingua' );
ok( (int) apply_filters( 'option_woocommerce_terms_page_id', 50 ) === 51, 'i Termini seguono la lingua' );
ok( mee_lang_woo_pagina_in_lingua( 60 ) === 0, 'un ID morto nel gruppo non diventa una pagina' );

lingua_finta( 'fr' );
ok( mee_lang_woo_pagina_in_lingua( 30 ) === 0, 'una lingua che punta a un ID morto (9999) lascia l\'originale' );
ok( mee_lang_woo_pagina_in_lingua( 10 ) === 0, 'anche una copia francese in bozza lascia l\'originale' );

/* La guardia is_admin(): nel pannello le option NON si toccano. */
$GLOBALS['__is_admin'] = true;
lingua_finta( 'de' );
ok( (int) apply_filters( 'option_woocommerce_shop_page_id', 10 ) === 10, 'NEL PANNELLO la option resta quella scritta: il titolare apre la pagina vera' );
ok( (int) apply_filters( 'option_woocommerce_cart_page_id', 20 ) === 20, 'e vale per tutte e cinque le pagine, non solo per il Negozio' );
$GLOBALS['__is_admin'] = false;
ok( (int) apply_filters( 'option_woocommerce_shop_page_id', 10 ) === 11, 'tornati sul front-end la traduzione si rivede' );

/* L'interruttore del negozio: spento, mee-lang non si intromette. */
$GLOBALS['__opzioni']['mee_lang_woocommerce'] = 0;
ok( mee_lang_woo_pagina_in_lingua( 10 ) === 0, 'con il negozio spento non si sostituisce nessuna pagina' );
ok( (int) apply_filters( 'option_woocommerce_shop_page_id', 10 ) === 10, 'e la option resta di WooCommerce' );
$GLOBALS['__opzioni']['mee_lang_woocommerce'] = 1;

/* I cinque ganci registrati, con un argomento solo. */
ok( has_filter( 'option_woocommerce_shop_page_id', 'mee_lang_woo_pagina_option_lingua' ), 'il gancio della pagina Negozio e\' registrato' );
ok( has_filter( 'option_woocommerce_cart_page_id', 'mee_lang_woo_pagina_option_lingua' ), 'il gancio del Carrello e\' registrato' );
ok( has_filter( 'option_woocommerce_checkout_page_id', 'mee_lang_woo_pagina_option_lingua' ) && has_filter( 'option_woocommerce_myaccount_page_id', 'mee_lang_woo_pagina_option_lingua' ) && has_filter( 'option_woocommerce_terms_page_id', 'mee_lang_woo_pagina_option_lingua' ), 'Cassa, Il mio account e Termini sono registrati' );
ok( gancio_args( 'option_woocommerce_shop_page_id', 'mee_lang_woo_pagina_option_lingua' ) === 1, 'il gancio delle option riceve UN argomento (la pagina), non di piu\'' );

/* La pagina del negozio senza mee-lang attivo (modulo A assente) non muore. */
ok( mee_lang_woo_negozio_c_e() === true, 'WooCommerce c\'e\' (classe finta): la vista lo sa' );

/* ======================================================================== *
 * 2. Le stringhe di WooCommerce                                            *
 * ======================================================================== */
echo "stringhe del negozio\n";

$elenco = mee_lang_woo_stringhe_da_tradurre();
ok( in_array( 'Aggiungi al carrello', $elenco, true ), 'l\'elenco ha la frase «Aggiungi al carrello»' );
ok( in_array( 'Add to cart', $elenco, true ), 'e anche il msgid inglese «Add to cart»: e\' quello che arriva al filtro' );
ok( in_array( 'Totale', $elenco, true ) && in_array( 'Total', $elenco, true ), 'Totale e Total stanno nell\'elenco' );
ok( in_array( 'Procedi all\'ordine', $elenco, true ) && in_array( 'Proceed to checkout', $elenco, true ), 'Procedi all\'ordine e il suo msgid stanno nell\'elenco' );
ok( in_array( 'Esaurito', $elenco, true ) && in_array( 'Out of stock', $elenco, true ), 'Esaurito e Out of stock stanno nell\'elenco' );
ok( in_array( 'Paga ora', $elenco, true ) && in_array( 'Pay now', $elenco, true ), 'IL FILTRO mee_lang_woo_frasi_negozio allunga l\'elenco (frase di un\'agenzia)' );
ok( in_array( 'Spedizione gratis', $elenco, true ), 'anche mee_lang_woo_stringhe_da_tradurre e\' filtrabile' );

memoria_finta( 'Cart', 'en', 'de', 'Warenkorb' );
memoria_finta( 'Checkout', 'it', 'de', 'Zur Kasse' );
memoria_finta( 'Totale', 'it', 'de', 'Gesamt' );

lingua_finta( 'de' );
ok( apply_filters( 'gettext', 'Cart', 'Cart', 'woocommerce' ) === 'Warenkorb', 'IL FILTRO GETTEXT traduce il msgid inglese con la memoria' );
ok( apply_filters( 'gettext', 'Checkout', 'Checkout', 'woocommerce' ) === 'Zur Kasse', 'una traduzione segnata con la lingua del sito si ritrova lo stesso' );
ok( apply_filters( 'gettext', 'Total', 'Total', 'woocommerce' ) === 'Gesamt', 'e si ritrova anche quando in memoria c\'e\' il nome italiano (Totale)' );
ok( apply_filters( 'gettext', 'Totale', 'Totale', 'woocommerce' ) === 'Gesamt', 'se un tema passa la frase italiana come msgid, si traduce lo stesso' );
ok( apply_filters( 'gettext', 'Cart', 'Cart', 'mee-lang' ) === 'Cart', 'su un ALTRO dominio il filtro non tocca niente' );
ok( apply_filters( 'gettext', 'Pippo', 'Pippo', 'woocommerce' ) === 'Pippo', 'una stringa fuori dal nostro elenco resta com\'era' );
ok( apply_filters( 'gettext', 'Non disponibile', 'Out of stock', 'woocommerce' ) === 'Non disponibile', 'senza traduzione in memoria si restituisce quello che era arrivato' );
ok( apply_filters( 'gettext', 'x', '', 'woocommerce' ) === 'x', 'un testo vuoto non fa niente' );

/* La lingua base: il filtro esce SUBITO e non interroga nemmeno la memoria. */
lingua_finta( 'it' );
$prima = $GLOBALS['wpdb']->letture;
ok( apply_filters( 'gettext', 'Warenkorb', 'Cart', 'woocommerce' ) === 'Warenkorb', 'nella lingua base il filtro non traduce' );
ok( $GLOBALS['wpdb']->letture === $prima, 'e nella lingua base non costa nemmeno una query (letture ' . $GLOBALS['wpdb']->letture . ')' );

/* La memoria della richiesta: la stessa frase non si ripaga. */
lingua_finta( 'de' );
$prima = $GLOBALS['wpdb']->letture;
ok( apply_filters( 'gettext', 'Cart', 'Cart', 'woocommerce' ) === 'Warenkorb', 'la frase gia\' tradotta si ritrova' );
ok( $GLOBALS['wpdb']->letture === $prima, 'LA SECONDA VOLTA non costa una query: la memoria della richiesta (letture ' . $GLOBALS['wpdb']->letture . ')' );

/* gettext_with_context: quattro argomenti, il dominio e' il QUARTO. */
ok( apply_filters( 'gettext_with_context', 'X', 'Total', 'Button text', 'woocommerce' ) === 'Gesamt', 'IL FILTRO CON CONTESTO traduce (dominio nel quarto argomento)' );
ok( apply_filters( 'gettext_with_context', 'X', 'Total', 'Button text', 'altro' ) === 'X', 'con un altro dominio il filtro con contesto lascia stare' );
ok( gancio_args( 'gettext', 'mee_lang_woo_traduci_stringa' ) === 3, 'il gancio gettext riceve TRE argomenti (tradotto, originale, dominio)' );
ok( gancio_args( 'gettext_with_context', 'mee_lang_woo_traduci_stringa_con_contesto' ) === 4, 'il gancio gettext_with_context ne riceve QUATTRO' );

/* La regola dura: dentro il filtro NIENTE rete. */
ok( $GLOBALS['__rete'] === 0, 'DENTRO IL FILTRO non si e\' mai chiamata la traduzione automatica (chiamate: ' . $GLOBALS['__rete'] . ')' );

/* Quante frasi mancano: lo stesso cammino del filtro, quindi il numero non mente. */
$conteggio = mee_lang_woo_stringhe_mancanti( 'de' );
ok( (int) $conteggio['totali'] === 17, 'le frasi del negozio sono 17 (16 nostre piu\' quella aggiunta dal filtro)' );
ok( (int) $conteggio['tradotte'] === 3, 'in tedesco ne risultano tradotte 3 (trovate ' . $conteggio['tradotte'] . ')' );
ok( (int) $conteggio['mancanti'] === 14, 'e ne mancano 14 (trovate ' . $conteggio['mancanti'] . ')' );
ok( in_array( 'Aggiungi al carrello', (array) $conteggio['elenco'], true ) && ! in_array( 'Carrello', (array) $conteggio['elenco'], true ), 'l\'elenco dei mancanti e\' quello giusto' );

/* ======================================================================== *
 * 3. L'email dell'ordine nella lingua dell'ordine                          *
 * ======================================================================== */
echo "locale dell'ordine\n";

azzera_ordine_in_lavorazione();
ok( mee_lang_woo_locale_ordine( 'it_IT' ) === 'it_IT', 'senza un ordine in lavorazione il locale resta quello di partenza' );
ok( mee_lang_woo_locale_ordine( 'it_IT', null ) === 'it_IT', 'e un oggetto vuoto non cambia niente' );

post_finto( 700, 'Ordine 700', 'ordine-700', 'publish', 'shop_order' );
meta_finto( 700, '_mee_lang_lingua', 'de' );
$_GET['order_id']     = 700;
$_REQUEST['order_id'] = 700;
ok( mee_lang_woo_locale_ordine( 'it_IT' ) === 'de_DE', 'L\'ORDINE IN LAVORAZIONE porta il suo locale (tornato ' . mee_lang_woo_locale_ordine( 'it_IT' ) . ')' );
ok( mee_lang_woo_locale_ordine( 'it_IT', new Ordine_finto( array() ) ) === 'de_DE', 'un ordine senza lingua ripiega sull\'ordine in lavorazione' );

/* Da qui in poi si prova la lingua passata a mano: l'ordine in lavorazione
   non deve piu' rispondere al posto suo. */
azzera_ordine_in_lavorazione();
ok( mee_lang_woo_locale_ordine( 'it_IT', new Ordine_finto( array( 'mee_lang' => 'fr' ) ) ) === 'fr_FR', 'un ordine passato a mano usa la sua lingua' );
ok( mee_lang_woo_locale_ordine( 'de_DE', new Ordine_finto( array( 'mee_lang' => 'it' ) ) ) === 'de_DE', 'un ordine nella lingua base non sposta il locale' );
ok( mee_lang_woo_locale_ordine( 'it_IT', new Ordine_finto( array( 'mee_lang' => 'xx' ) ) ) === 'it_IT', 'una lingua che non esiste non diventa un locale' );
ok( mee_lang_woo_locale_ordine( 'it_IT', new Ordine_finto( array() ) ) === 'it_IT', 'un ordine senza lingua lascia il locale com\'era' );

ok( mee_lang_woo_lingua_di( 999999 ) === '', 'un ordine che non esiste non ha lingua' );
ok( mee_lang_woo_lingua_di( 0 ) === '' && mee_lang_woo_lingua_di( 'pippo' ) === '', 'un ID senza senso non fa nascere un locale' );
ok( mee_lang_woo_lingua_di( array( 'lingua' => 'es' ) ) === 'es', 'anche un array con la lingua va bene' );
ok( has_filter( 'determine_locale', 'mee_lang_woo_locale_ordine' ) && gancio_args( 'determine_locale', 'mee_lang_woo_locale_ordine' ) === 1, 'il gancio determine_locale e\' registrato con UN argomento' );
azzera_ordine_in_lavorazione();

/* ======================================================================== *
 * 4. La vista del pannello                                                 *
 * ======================================================================== */
echo "vista del pannello\n";

post_finto( 500, 'Maglietta <script>', 'maglietta', 'publish', 'product' );
meta_finto( 500, 'mee_lang', 'it' );
meta_finto( 500, 'mee_lang_gruppo', array( 'it' => 500, 'de' => 501, 'fr' => 502 ) );
post_finto( 501, 'T-Shirt', 't-shirt', 'publish', 'product' );
meta_finto( 501, 'mee_lang', 'de' );
post_finto( 502, 'Chemise', 'chemise', 'draft', 'product' );
meta_finto( 502, 'mee_lang', 'fr' );

post_finto( 510, 'Cappello', 'cappello', 'publish', 'product' );
meta_finto( 510, 'mee_lang', 'it' );
meta_finto( 510, 'mee_lang_gruppo', array( 'it' => 510, 'de' => 511 ) );
post_finto( 511, 'Hut', 'hut', 'publish', 'product' );
meta_finto( 511, 'mee_lang', 'de' );

$righe = mee_lang_woo_stato_prodotti( array( 'it', 'de', 'fr' ) );
$per_id = array();
foreach ( $righe as $riga ) { $per_id[ (int) $riga['id'] ] = $riga; }

ok( count( $righe ) === 2, 'la vista elenca i due prodotti della lingua base (trovati ' . count( $righe ) . ')' );
ok( ( $per_id[500]['titolo'] ?? '' ) === 'Maglietta <script>', 'il titolo del prodotto arriva intero' );
ok( ( $per_id[500]['stati']['it'] ?? '' ) === 'base', 'il prodotto italiano e\' l\'originale' );
ok( ( $per_id[500]['stati']['de'] ?? '' ) === 'ok', 'la copia tedesca pubblicata e\' a posto' );
ok( ( $per_id[500]['stati']['fr'] ?? '' ) === 'bozza', 'la copia francese in bozza si segnala come bozza' );
ok( ( $per_id[510]['stati']['fr'] ?? '' ) === 'manca', 'una lingua senza copia si segnala come mancante' );
ok( strpos( (string) ( $per_id[500]['modifica'] ?? '' ), 'post=500' ) !== false, 'ogni riga porta l\'indirizzo per modificare il prodotto' );
ok( mee_lang_woo_etichetta_stato( 'ok' ) === 'Translated' && mee_lang_woo_etichetta_stato( 'manca' ) === 'Missing', 'gli stati hanno etichette leggibili' );

$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'de', 'fr' );
$GLOBALS['__is_admin'] = true;
ob_start();
mee_lang_woo_vista_negozio();
$html = ob_get_clean();

ok( strpos( $html, 'WooCommerce Store' ) !== false, 'la vista si disegna' );
ok( strpos( $html, '&lt;script&gt;' ) !== false && strpos( $html, '<script>' ) === false, 'IL TITOLO COL TAG SI ESCAPA: nella pagina non entra uno script' );
ok( strpos( $html, 'Translate the WooCommerce store' ) !== false, 'c\'e\' il pulsante «Traduci il negozio»' );
ok( strpos( $html, 'NONCE-mee_lang_woo_negozio' ) !== false, 'ogni form porta il suo gettone' );
ok( strpos( $html, 'name="mee_lang_woo_fai"' ) !== false, 'e dice al gestore quale mossa sta facendo' );
ok( strpos( $html, 'Draft' ) !== false && strpos( $html, 'Missing' ) !== false, 'la tabella mostra gli stati' );
ok( strpos( $html, 'Missing ' ) !== false, 'c\'e\' la riga che dice quante stringhe mancano' );

/* Senza WooCommerce la scheda lo dice, non muore. */
$GLOBALS['__woo_c_e'] = false;
ob_start();
mee_lang_woo_vista_negozio();
$html2 = ob_get_clean();
ok( strpos( $html2, 'not installed' ) !== false && strpos( $html2, 'Translate the WooCommerce store' ) === false, 'senza WooCommerce la vista lo dice e non disegna i comandi' );
$GLOBALS['__woo_c_e'] = true;
$GLOBALS['__is_admin'] = false;

/* --- L'azione del pannello: gettone e permesso --------------------------- */
echo "azione del pannello\n";

ok( ! empty( $GLOBALS['__ganci']['action']['admin_post_mee_lang_woo_negozio'] ), 'l\'azione passa da admin-post.php' );

/* 1. senza permesso: si muore prima di toccare qualunque cosa. */
$GLOBALS['__puo'] = false;
$GLOBALS['__opzioni']['mee_lang_woocommerce'] = 0;
$_POST    = array( 'mee_lang_woo_fai' => 'interruttore', 'mee_lang_woocommerce' => '1' );
$_REQUEST = array( 'mee_lang_woo_fai' => 'interruttore', 'mee_lang_woocommerce' => '1', '_wpnonce' => 'NONCE-mee_lang_woo_negozio' );
$esito = '';
try { mee_lang_woo_salva_negozio(); } catch ( RuntimeException $e ) { $esito = $e->getMessage(); }
ok( 'wp_die' === $esito, 'senza il permesso manage_options si muore subito' );
ok( 0 === (int) $GLOBALS['__opzioni']['mee_lang_woocommerce'], 'e non si e\' scritto niente' );

/* 2. gettone sbagliato: si muore e non si scrive. */
$GLOBALS['__puo'] = true;
$_REQUEST['_wpnonce'] = 'NONCE-sbagliato';
$esito = '';
try { mee_lang_woo_salva_negozio(); } catch ( RuntimeException $e ) { $esito = $e->getMessage(); }
ok( 'nonce' === $esito, 'con il gettone sbagliato l\'azione si ferma' );
ok( 0 === (int) $GLOBALS['__opzioni']['mee_lang_woocommerce'], 'IL GETTONE SBAGLIATO non ha scritto niente' );

/* 3. gettone giusto: l'interruttore si accende. */
$GLOBALS['__ritorno'] = array();
$_REQUEST['_wpnonce'] = 'NONCE-mee_lang_woo_negozio';
$esito = '';
try { mee_lang_woo_salva_negozio(); } catch ( RuntimeException $e ) { $esito = $e->getMessage(); }
ok( 'ritorno' === $esito && 1 === (int) $GLOBALS['__opzioni']['mee_lang_woocommerce'], 'con il gettone giusto l\'interruttore si accende' );
ok( ( $GLOBALS['__ritorno']['scheda'] ?? '' ) === 'negozio' && ( $GLOBALS['__ritorno']['esito'] ?? '' ) === 'salvato', 'e si torna alla scheda Negozio col messaggio' );

/* 4. "Traduci il negozio": accoda e NON spegne l'interruttore. */
$GLOBALS['__coda']    = array();
$GLOBALS['__ritorno'] = array();
$_POST    = array( 'mee_lang_woo_fai' => 'traduci' );   /* il form non porta la casella */
$_REQUEST = array( 'mee_lang_woo_fai' => 'traduci', '_wpnonce' => 'NONCE-mee_lang_woo_negozio' );
$esito = '';
try { mee_lang_woo_salva_negozio(); } catch ( RuntimeException $e ) { $esito = $e->getMessage(); }
ok( count( $GLOBALS['__coda'] ) === 2, 'accoda una lingua per volta, de e fr (accodate ' . count( $GLOBALS['__coda'] ) . ')' );
ok( ( $GLOBALS['__coda'][0]['tipo'] ?? '' ) === 'product' && ( $GLOBALS['__coda'][0]['lingua'] ?? '' ) === 'de', 'il lavoro e\' sui prodotti, nella lingua giusta' );
ok( 1 === (int) $GLOBALS['__opzioni']['mee_lang_woocommerce'], 'L\'ACCODAMENTO non spegne il negozio (il form non porta la casella)' );
ok( ( $GLOBALS['__ritorno']['esito'] ?? '' ) === 'accodato', 'e lo dice al titolare' );

/* 5. Una mossa che non conosciamo non scrive niente. */
$GLOBALS['__coda']    = array();
$GLOBALS['__ritorno'] = array();
$_POST    = array( 'mee_lang_woo_fai' => 'inventata' );
$_REQUEST = array( 'mee_lang_woo_fai' => 'inventata', '_wpnonce' => 'NONCE-mee_lang_woo_negozio' );
try { mee_lang_woo_salva_negozio(); } catch ( RuntimeException $e ) { $esito = $e->getMessage(); }
ok( ( $GLOBALS['__ritorno']['esito'] ?? '' ) === 'non_valido' && empty( $GLOBALS['__coda'] ), 'una mossa inventata non accoda e non scrive niente' );

/* ---------------------------------------------------------------- *
 * [30/10/2026] Le frasi del negozio da tradurre, nella scheda       *
 * ---------------------------------------------------------------- */
echo "frasi del negozio nella scheda Negozio\n";
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'de', 'fr' );
$GLOBALS['__opzioni']['mee_lang_woocommerce'] = 1;
$GLOBALS['__opzioni']['mee_lang_stringhe_da_tradurre'] = array( 'de' => array( 'Leggi tutto' => true, '<b>Brutto</b>' => true ), 'fr' => array( 'Leggi tutto' => true ) );
$GLOBALS['__woo_c_e'] = true;
$GLOBALS['__is_admin'] = true;
ob_start();
mee_lang_woo_vista_negozio();
$html3 = ob_get_clean();
ok( strpos( $html3, 'Store phrases' ) !== false, 'la scheda ha la sezione delle frasi da tradurre' );
ok( substr_count( $html3, 'widefat striped mee-lang-tabella-negozio' ) >= 2, 'la tabella delle frasi usa le stesse classi di quella dei prodotti (nessuno stile nuovo)' );
ok( strpos( $html3, 'Aggiungi al carrello' ) !== false, 'ci sono le frasi di WooCommerce dell\'elenco' );
ok( strpos( $html3, 'Leggi tutto' ) !== false, 'ci sono anche le frasi raccolte dal sito (opzione mee_lang_stringhe_da_tradurre)' );
ok( strpos( $html3, '&lt;b&gt;Brutto&lt;/b&gt;' ) !== false && strpos( $html3, '<b>Brutto</b>' ) === false, 'una frase con un tag si escapa' );
ok( strpos( $html3, 'name="mee_lang_woo_frase[' ) !== false && strpos( $html3, 'value="frasi"' ) !== false, 'un campo per frase e lingua e la mossa «frasi»' );

$GLOBALS['__salvate'] = array();
$GLOBALS['__ritorno'] = array();
$GLOBALS['__puo']     = true;
$chiave = md5( 'Aggiungi al carrello' );
$_POST    = array( 'mee_lang_woo_fai' => 'frasi', 'mee_lang_woo_frase' => array(
	$chiave                  => array( 'de' => ' In den Warenkorb ', 'fr' => '', 'xx' => 'lingua inventata' ),
	md5( 'frase inventata' ) => array( 'de' => 'non deve entrare' ),
) );
$_REQUEST = array( 'mee_lang_woo_fai' => 'frasi', '_wpnonce' => 'NONCE-mee_lang_woo_negozio' );
$esito = '';
try { mee_lang_woo_salva_negozio(); } catch ( RuntimeException $e ) { $esito = $e->getMessage(); }
ok( array( array( 'Aggiungi al carrello', 'it', 'de', 'In den Warenkorb' ) ) === $GLOBALS['__salvate'], 'si salva SOLO la frase dell\'elenco, nella lingua attiva, ripulita, come scritta a mano (' . count( $GLOBALS['__salvate'] ) . ' salvataggi)' );
ok( ( $GLOBALS['__ritorno']['esito'] ?? '' ) === 'salvato', 'e si torna alla scheda con il messaggio' );
/* (mee_lang_woo_frase_in_memoria tiene la risposta per la richiesta: qui si guarda la memoria stessa) */
$trovata = mee_lang_memoria_cerca( 'Aggiungi al carrello', 'it', 'de' );
ok( is_array( $trovata ) && 'In den Warenkorb' === ( $trovata['tradotto'] ?? '' ), 'la traduzione scritta e\' nella memoria, dove la cerca il filtro del negozio' );
$_POST['mee_lang_woo_frase'] = 'non-un-array';
$GLOBALS['__salvate'] = array();
try { mee_lang_woo_salva_negozio(); } catch ( RuntimeException $e ) { $esito = $e->getMessage(); }
ok( empty( $GLOBALS['__salvate'] ), 'un valore che non e\' una tabella non salva niente' );
$GLOBALS['__is_admin'] = false;

/* ---------------------------------------------------------------- *
 * [30/10/2026] I pacchetti lingua di WooCommerce e di WordPress     *
 * ---------------------------------------------------------------- */
echo "pacchetti lingua\n";
/* Le funzioni di WordPress che servono (wp-admin/includes/translation-install.php e update.php,
   class-language-pack-upgrader.php): qui finte, registrano le chiamate. */
$GLOBALS['__pacchetti'] = array( 'scaricati' => array(), 'rete' => true, 'aggiornati' => array(), 'offerte' => array() );
function wp_download_language_pack( $locale ) { if ( ! $GLOBALS['__pacchetti']['rete'] ) { return false; } $GLOBALS['__pacchetti']['scaricati'][] = $locale; return $locale; }
function wp_update_plugins() { return null; }
function delete_site_transient( $n ) { return true; }
function wp_get_translation_updates() { return $GLOBALS['__pacchetti']['rete'] ? $GLOBALS['__pacchetti']['offerte'] : array(); }
class Automatic_Upgrader_Skin {}
class Language_Pack_Upgrader {
	public function __construct( $skin = null ) {}
	public function bulk_upgrade( $offerte ) { foreach ( $offerte as $o ) { $GLOBALS['__pacchetti']['aggiornati'][] = $o->language . ':' . $o->slug; } return true; }
}
$GLOBALS['__pacchetti']['offerte'] = array(
	(object) array( 'type' => 'plugin', 'slug' => 'woocommerce', 'language' => 'de_DE' ),
	(object) array( 'type' => 'plugin', 'slug' => 'woocommerce', 'language' => 'fr_FR' ),
	(object) array( 'type' => 'plugin', 'slug' => 'altro-plugin', 'language' => 'de_DE' ),
	(object) array( 'type' => 'plugin', 'slug' => 'woocommerce', 'language' => 'ja' ),
);
$GLOBALS['__is_admin'] = true;
$GLOBALS['__puo']      = true;
unset( $GLOBALS['__opzioni']['mee_lang_pacchetti'] );

mee_lang_woo_pacchetti_lingua();
$scaricati = $GLOBALS['__pacchetti']['scaricati'];
sort( $scaricati );
ok( array( 'de_DE', 'fr_FR', 'it_IT' ) === $scaricati, 'si scaricano i pacchetti di WordPress di tutte le lingue attive, la lingua del sito compresa (' . implode( ',', $scaricati ) . ')' );
ok( array( 'de_DE:woocommerce', 'fr_FR:woocommerce' ) === $GLOBALS['__pacchetti']['aggiornati'], 'e solo i pacchetti di WooCommerce di quelle lingue (non altri plugin, non lingue non attive)' );
ok( 1 === (int) ( get_option( 'mee_lang_pacchetti', array() )['ok'] ?? 0 ), 'l\'esito e\' scritto: fatto' );

$GLOBALS['__pacchetti']['scaricati'] = array();
$GLOBALS['__pacchetti']['aggiornati'] = array();
mee_lang_woo_pacchetti_lingua();
ok( empty( $GLOBALS['__pacchetti']['scaricati'] ) && empty( $GLOBALS['__pacchetti']['aggiornati'] ), 'con le stesse lingue non si riscarica niente' );

echo "pacchetti lingua: senza rete non si rompe niente\n";
$GLOBALS['__pacchetti']['rete'] = false;
unset( $GLOBALS['__opzioni']['mee_lang_pacchetti'] );
$errore = '';
try { mee_lang_woo_pacchetti_lingua(); } catch ( Throwable $e ) { $errore = $e->getMessage(); }
$stato = get_option( 'mee_lang_pacchetti', array() );
ok( '' === $errore && 0 === (int) ( $stato['ok'] ?? 1 ) && '' !== (string) ( $stato['nota'] ?? '' ), 'offline: nessun errore, esito scritto come non riuscito con la nota' );
$GLOBALS['__pacchetti']['rete'] = true;
mee_lang_woo_pacchetti_lingua();
ok( empty( $GLOBALS['__pacchetti']['scaricati'] ), 'dopo un tentativo fallito non si riprova subito (12 ore)' );
$stato['quando'] = time() - 13 * 3600;
update_option( 'mee_lang_pacchetti', $stato );
mee_lang_woo_pacchetti_lingua();
ok( count( $GLOBALS['__pacchetti']['scaricati'] ) === 3, 'passate le 12 ore si riprova' );

echo "pacchetti lingua: dove NON si fa niente\n";
$GLOBALS['__pacchetti']['scaricati'] = array();
unset( $GLOBALS['__opzioni']['mee_lang_pacchetti'] );
$GLOBALS['__is_admin'] = false;
mee_lang_woo_pacchetti_lingua();
ok( empty( $GLOBALS['__pacchetti']['scaricati'] ), 'sul sito pubblico: niente' );
$GLOBALS['__is_admin'] = true;
$GLOBALS['__puo']      = false;
mee_lang_woo_pacchetti_lingua();
ok( empty( $GLOBALS['__pacchetti']['scaricati'] ), 'senza il permesso di gestire il sito: niente' );
$GLOBALS['__puo'] = true;
$GLOBALS['__opzioni']['mee_lang_woocommerce'] = 0;
mee_lang_woo_pacchetti_lingua();
ok( empty( $GLOBALS['__pacchetti']['scaricati'] ), 'negozio spento: niente' );
$GLOBALS['__opzioni']['mee_lang_woocommerce'] = 1;
$su_shutdown = array_column( $GLOBALS['__ganci']['action']['shutdown'] ?? array(), 'cb' );
ok( in_array( 'mee_lang_woo_pacchetti_lingua', $su_shutdown, true ), 'agganciato a shutdown (dopo la risposta, il pannello non aspetta)' );

/* --- Lettura grezza delle option di WooCommerce ---------------------- */
$GLOBALS['__opzioni']['woocommerce_shop_page_id'] = 4179;
add_filter( 'option_woocommerce_shop_page_id', 'mee_lang_woo_pagina_option_lingua', 10, 1 );
$GLOBALS['__ganci']['filter']['option_woocommerce_shop_page_id'][0]['cb'] = function ( $v ) { return 9999; };
ok( mee_lang_woo_opzione_grezza( 'woocommerce_shop_page_id' ) === 4179, 'il helper legge il valore vero, non quello del filtro' );
ok( apply_filters( 'option_woocommerce_shop_page_id', 4179 ) === 9999, 'il filtro resta registrato dopo il helper' );

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
