<?php
/**
 * Arbitro del MENU A BLOCCHI (includes/menu.php).
 *
 * Il difetto misurato il 16/11/2026 su Twenty Twenty-Five: il menu della
 * testata e' un blocco core/navigation con le voci lette dal post wp_navigation.
 * Su /chi-siamo-en/ e /chi-siamo-de/ uscivano gli stessi link italiani
 * ("/" e "/chi-siamo/").
 *
 * Qui si passa dal filtro vero render_block_data con i finti di WordPress:
 * sulla pagina en/de la voce deve portare alla copia di quella lingua, e in
 * tutti i casi dubbi (copia assente, bozza, admin, altro plugin) il blocco
 * deve tornare esattamente com'era.
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['__lingua'] = 'it';
$GLOBALS['__admin']  = false;
$GLOBALS['__altro']  = false;

$GLOBALS['__post'] = array(
	10 => (object) array( 'ID' => 10, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Benvenuti', 'post_name' => 'benvenuti' ),
	11 => (object) array( 'ID' => 11, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Welcome', 'post_name' => 'benvenuti-en' ),
	12 => (object) array( 'ID' => 12, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Willkommen', 'post_name' => 'benvenuti-de' ),
	20 => (object) array( 'ID' => 20, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Chi siamo', 'post_name' => 'chi-siamo' ),
	21 => (object) array( 'ID' => 21, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'About us', 'post_name' => 'chi-siamo-en' ),
	22 => (object) array( 'ID' => 22, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Ueber uns', 'post_name' => 'chi-siamo-de' ),
	30 => (object) array( 'ID' => 30, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Contatti', 'post_name' => 'contatti' ),
	31 => (object) array( 'ID' => 31, 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Contacts', 'post_name' => 'contatti-en' ),
	40 => (object) array( 'ID' => 40, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Mai tradotta', 'post_name' => 'mai-tradotta' ),
);

$GLOBALS['__gruppi'] = array(
	10 => array( 'it' => 10, 'en' => 11, 'de' => 12 ),
	11 => array( 'it' => 10, 'en' => 11, 'de' => 12 ),
	12 => array( 'it' => 10, 'en' => 11, 'de' => 12 ),
	20 => array( 'it' => 20, 'en' => 21, 'de' => 22 ),
	21 => array( 'it' => 20, 'en' => 21, 'de' => 22 ),
	22 => array( 'it' => 20, 'en' => 21, 'de' => 22 ),
	30 => array( 'it' => 30, 'en' => 31 ),
	31 => array( 'it' => 30, 'en' => 31 ),
	40 => array( 'it' => 40 ),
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
if ( ! function_exists( 'get_option' ) ) {
	function get_option( $chiave, $predefinito = false ) {
		if ( 'page_on_front' === $chiave ) {
			return 10;
		}
		return $predefinito;
	}
}
if ( ! function_exists( 'home_url' ) ) { function home_url( $percorso = '' ) { return 'https://sito.test' . $percorso; } }
if ( ! function_exists( 'url_to_postid' ) ) {
	function url_to_postid( $url ) {
		$mappa = array(
			'/'                     => 10,
			'https://sito.test/'    => 10,
			'/chi-siamo/'           => 20,
			'https://sito.test/chi-siamo/' => 20,
			'/contatti/'            => 30,
			'/mai-tradotta/'        => 40,
		);
		return $mappa[ $url ] ?? 0;
	}
}
if ( ! function_exists( 'get_post' ) ) { function get_post( $id = 0 ) { return $GLOBALS['__post'][ (int) $id ] ?? null; } }
if ( ! function_exists( 'get_post_meta' ) ) {
	function get_post_meta( $id, $chiave = '', $singolo = false ) {
		$id = (int) $id;
		if ( 'mee_lang_gruppo' === $chiave ) {
			$valore = $GLOBALS['__gruppi'][ $id ] ?? array();
			return $singolo ? $valore : array( $valore );
		}
		if ( 'mee_lang' === $chiave ) {
			$valore = '';
			if ( isset( $GLOBALS['__gruppi'][ $id ] ) ) {
				foreach ( $GLOBALS['__gruppi'][ $id ] as $lingua => $copia ) {
					if ( (int) $copia === $id ) {
						$valore = $lingua;
						break;
					}
				}
			}
			return $singolo ? $valore : array( $valore );
		}
		return $singolo ? '' : array();
	}
}
if ( ! function_exists( 'get_permalink' ) ) { function get_permalink( $id = 0 ) { return 'https://sito.test/copia-' . (int) $id . '/'; } }
if ( ! function_exists( 'mee_lang_lingua_corrente' ) ) { function mee_lang_lingua_corrente() { return (string) $GLOBALS['__lingua']; } }
if ( ! function_exists( 'mee_lang_altro_plugin_attivo' ) ) { function mee_lang_altro_plugin_attivo() { return (bool) $GLOBALS['__altro']; } }

require __DIR__ . '/../includes/relazioni.php';
require __DIR__ . '/../includes/menu.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  SBAGLIATO $desc\n"; $ko++; } }
function blocco( $nome, $attrs ) {
	return array( 'blockName' => $nome, 'attrs' => $attrs, 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() );
}
function passa( $b ) { return apply_filters( 'render_block_data', $b ); }

/* Finto WP_Block: dentro un core/navigation WordPress passa oggetti, non array. */
if ( ! class_exists( 'WP_Block_Falso' ) ) {
	class WP_Block_Falso {
		public $parsed_block;
		public $inner_blocks;
		public $aggiornamenti = 0;
		public function __construct( $parsed_block, $inner_blocks = array() ) {
			$this->parsed_block  = $parsed_block;
			$this->inner_blocks = $inner_blocks;
		}
		public function refresh_parsed_block_dependents() {
			$this->aggiornamenti++;
		}
	}
}

echo "menu a blocchi nella lingua della pagina\n";
ok( has_filter( 'render_block_data' ) === true, 'il filtro render_block_data e\' agganciato' );

/* (a) link personalizzato: la voce "/chi-siamo/" sulla pagina en porta alla copia en. */
$GLOBALS['__lingua'] = 'en';
$b = blocco( 'core/navigation-link', array( 'kind' => 'custom', 'url' => '/chi-siamo/', 'label' => '' ) );
$r = passa( $b );
ok( $r['attrs']['url'] === 'https://sito.test/copia-21/', '(a) il link personalizzato porta alla copia en (' . $r['attrs']['url'] . ')' );
ok( $r['attrs']['label'] === 'About us', '(a) l\'etichetta vuota diventa il titolo della copia en (' . $r['attrs']['label'] . ')' );

/* La home: "/" sulla pagina de porta alla home tedesca. */
$GLOBALS['__lingua'] = 'de';
$b = blocco( 'core/navigation-link', array( 'kind' => 'custom', 'url' => '/', 'label' => 'Home' ) );
$r = passa( $b );
ok( $r['attrs']['url'] === 'https://sito.test/copia-12/', 'la home sulla pagina de porta alla home tedesca (' . $r['attrs']['url'] . ')' );
ok( $r['attrs']['label'] === 'Home', 'un\'etichetta scritta a mano non si sostituisce' );
$GLOBALS['__lingua'] = 'en';

/* (b) link a una pagina (post-type): id e url diventano quelli della copia. */
$b = blocco( 'core/navigation-link', array( 'kind' => 'post-type', 'type' => 'page', 'id' => 20, 'url' => 'https://sito.test/chi-siamo/', 'label' => 'Chi siamo' ) );
$r = passa( $b );
ok( (int) $r['attrs']['id'] === 21, '(b) l\'id della voce diventa quello della copia en (' . $r['attrs']['id'] . ')' );
ok( $r['attrs']['url'] === 'https://sito.test/copia-21/', '(b) l\'url della voce diventa quello della copia en (' . $r['attrs']['url'] . ')' );
ok( $r['attrs']['label'] === 'About us', '(b) l\'etichetta uguale al titolo originale diventa il titolo della copia' );

/* (c) copia mai creata: il blocco resta com'era. */
$b = blocco( 'core/navigation-link', array( 'kind' => 'custom', 'url' => '/mai-tradotta/', 'label' => '' ) );
$r = passa( $b );
ok( $r === $b, '(c) una pagina mai tradotta resta com\'era' );

/* (d) copia in bozza: il blocco resta com'era (non si manda il visitatore su una bozza). */
$b = blocco( 'core/navigation-link', array( 'kind' => 'custom', 'url' => '/contatti/', 'label' => 'Contatti' ) );
$r = passa( $b );
ok( $r === $b, '(d) una copia in bozza non si usa, il blocco resta com\'era' );

/* (e) lingua corrente uguale a quella dell'originale: il blocco resta com'era. */
$GLOBALS['__lingua'] = 'it';
$b = blocco( 'core/navigation-link', array( 'kind' => 'post-type', 'type' => 'page', 'id' => 20, 'url' => 'https://sito.test/chi-siamo/', 'label' => 'Chi siamo' ) );
$r = passa( $b );
ok( $r === $b, '(e) sulla lingua dell\'originale non si tocca niente' );

/* (f) amministrazione: il blocco resta com'era. */
$GLOBALS['__lingua'] = 'en';
$GLOBALS['__admin']  = true;
$b = blocco( 'core/navigation-link', array( 'kind' => 'post-type', 'type' => 'page', 'id' => 20, 'url' => 'https://sito.test/chi-siamo/', 'label' => 'Chi siamo' ) );
$r = passa( $b );
ok( $r === $b, '(f) in amministrazione il blocco non si tocca' );
$GLOBALS['__admin'] = false;

/* (g) un altro plugin per le lingue e' attivo: comanda lui, il blocco resta com'era. */
$GLOBALS['__altro'] = true;
$b = blocco( 'core/navigation-link', array( 'kind' => 'post-type', 'type' => 'page', 'id' => 20, 'url' => 'https://sito.test/chi-siamo/', 'label' => 'Chi siamo' ) );
$r = passa( $b );
ok( $r === $b, '(g) con un altro plugin per le lingue attivo il blocco non si tocca' );
$GLOBALS['__altro'] = false;

/* (h) un blocco che non e' una voce di menu: il blocco resta com'era. */
$b = blocco( 'core/paragraph', array( 'content' => 'Ciao', 'url' => '/chi-siamo/' ) );
$r = passa( $b );
ok( $r === $b, '(h) un blocco che non e\' una voce di menu non si tocca' );

/* (i) dentro il blocco Navigazione le voci sono WP_Block, non array: il filtro
   deve tradurre parsed_block e ricalcolare gli attributi derivati una volta. */
$GLOBALS['__lingua'] = 'en';
$voce                = new WP_Block_Falso( blocco( 'core/navigation-link', array( 'kind' => 'custom', 'url' => '/chi-siamo/', 'label' => '' ) ) );
$figli               = array( $voce );
$r                   = apply_filters( 'block_core_navigation_render_inner_blocks', $figli );
ok( $r === $figli, '(i) l\'elenco dei figli resta lo stesso' );
ok( $voce->parsed_block['attrs']['url'] === 'https://sito.test/copia-21/', '(i) la voce dentro il WP_Block porta alla copia en (' . $voce->parsed_block['attrs']['url'] . ')' );
ok( $voce->aggiornamenti === 1, '(i) refresh_parsed_block_dependents chiamato una volta (' . $voce->aggiornamenti . ')' );

/* (j) un sotto-menu: la voce figlia dentro inner_blocks viene tradotta. */
$GLOBALS['__lingua'] = 'de';
$figlio               = new WP_Block_Falso( blocco( 'core/navigation-link', array( 'kind' => 'custom', 'url' => '/chi-siamo/', 'label' => '' ) ) );
$sottomenu            = new WP_Block_Falso( blocco( 'core/navigation-submenu', array( 'kind' => 'custom', 'url' => '/chi-siamo/', 'label' => '' ) ), array( $figlio ) );
$figli                = array( $sottomenu );
apply_filters( 'block_core_navigation_render_inner_blocks', $figli );
ok( $figlio->parsed_block['attrs']['url'] === 'https://sito.test/copia-22/', '(j) la voce dentro il sotto-menu porta alla copia de (' . $figlio->parsed_block['attrs']['url'] . ')' );
ok( $figlio->aggiornamenti === 1, '(j) anche la voce annidata aggiorna gli attributi derivati' );

/* (k) il filtro dei figli deve essere agganciato: senza, il menu a blocchi resta italiano. */
ok( has_filter( 'block_core_navigation_render_inner_blocks' ) === true, '(k) il filtro block_core_navigation_render_inner_blocks e\' agganciato' );

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove SBAGLIATE\n";
exit( $ko === 0 ? 0 : 1 );
