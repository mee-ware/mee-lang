<?php
/**
 * Arbitro dei TESTI DI TEMI E PLUGIN (includes/stringhe.php).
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
/* La memoria finta: originale|da|a => tradotto. Solo lettura, come nel front-end vero. */
$GLOBALS['__memoria'] = array(
	'Leggi tutto|it|en' => 'Read more',
	'Search|en|de'      => 'Suchen',
	'Order notes|en|en' => 'Notes about your order',
	'Prenota|en|en'    => 'Book now',
	'%d comment|en|en' => '%d comment (en)',
);
$GLOBALS['__opzioni'] = array();
if ( ! function_exists( 'mee_lang_memoria_cerca' ) ) {
	function mee_lang_memoria_cerca( $originale, $da, $a ) {
		$k = $originale . '|' . $da . '|' . $a;
		return isset( $GLOBALS['__memoria'][ $k ] ) ? array( 'tradotto' => $GLOBALS['__memoria'][ $k ] ) : null;
	}
}
if ( ! function_exists( 'get_option' ) ) { function get_option( $k, $d = false ) { return $GLOBALS['__opzioni'][ $k ] ?? $d; } }
if ( ! function_exists( 'update_option' ) ) { function update_option( $k, $v, $a = null ) { $GLOBALS['__opzioni'][ $k ] = $v; return true; } }
require __DIR__ . '/../includes/lingue.php';
require __DIR__ . '/../includes/relazioni.php';
require __DIR__ . '/../includes/lingua-corrente.php';
require __DIR__ . '/../includes/stringhe.php';
foreach ( array( 'parole', 'dominio', 'cartella', 'catalogo', 'punti', 'info', 'esito', 'attivi', 'indice', 'gruppi' ) as $mee_lang_pezzo ) {
	require __DIR__ . '/../includes/stringhe-lingua-' . $mee_lang_pezzo . '.php';
}

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }
/* gettext come lo chiama WordPress: ( testo gia' tradotto dai .po, testo originale del codice, dominio ). */
function gt( $tradotto, $originale, $dominio = 'twentytwentyfive' ) { return apply_filters( 'gettext', $tradotto, $originale, $dominio ); }

echo "testi di temi e plugin nella lingua della pagina\n";
ok( has_filter( 'gettext' ) === true, 'il filtro gettext e\' agganciato' );

$GLOBALS['__queried'] = 20;   /* pagina italiana = lingua del sito */
ok( gt( 'Leggi tutto', 'Read more' ) === 'Leggi tutto', 'nella lingua del sito il testo non si tocca' );

$GLOBALS['__queried'] = 21;   /* copia inglese */
ok( gt( 'Leggi tutto', 'Read more' ) === 'Read more', 'sulla copia inglese «Leggi tutto» diventa «Read more» dalla memoria' );
ok( gt( 'Cerca', 'Search' ) === 'Cerca', 'un testo che la memoria non ha resta com\'e\' (mai una chiamata di rete)' );
ok( gt( 'Add to cart', 'Add to cart', 'woocommerce' ) === 'Add to cart', 'WooCommerce senza traduzione in memoria resta com\'e\'' );
ok( gt( 'Order notes', 'Order notes', 'woocommerce' ) === 'Notes about your order', 'WooCommerce: una frase FUORI dalle 16 del negozio si traduce dalla memoria' );
ok( gt( 'Prenota', 'Book' ) === 'Book now', 'una traduzione salvata con lingua di partenza inglese si mostra in pubblico anche se il testo dei cataloghi è in italiano' );
ok( has_filter( 'gettext_with_context' ) === true, 'il filtro per i testi con contesto è agganciato' );
ok( apply_filters( 'gettext_with_context', 'Prenota', 'Book', 'pulsante', 'twentytwentyfive' ) === 'Book now', 'un testo con contesto si traduce dalla memoria in pubblico' );
ok( has_filter( 'ngettext' ) === true, 'il filtro per singolare e plurale è agganciato' );
ok( apply_filters( 'ngettext', '%d commento', '%d comment', '%d comments', 1, 'twentytwentyfive' ) === '%d comment (en)', 'un testo singolare/plurale si traduce dalla memoria in pubblico' );
ok( apply_filters( 'ngettext', '%d commento', '%d comment', '%d comments', 5, 'twentytwentyfive' ) === '%d comment (en)', 'la stessa traduzione si mostra anche al plurale' );
ok( has_filter( 'ngettext_with_context' ) === true, 'il filtro per singolare/plurale con contesto è agganciato' );
ok( apply_filters( 'ngettext_with_context', '%d commento', '%d comment', '%d comments', 2, 'titolo commenti', 'twentytwentyfive' ) === '%d comment (en)', 'un testo singolare/plurale con contesto si traduce dalla memoria in pubblico' );
ok( apply_filters( 'ngettext', 'Nessun commento', 'One comment', '%d comments', 0, 'twentytwentyfive' ) === 'Nessun commento', 'un plurale mancante resta come è in pubblico' );
ok( gt( '', '' ) === '', 'un testo vuoto resta vuoto' );

if ( function_exists( 'mee_lang_stringhe_salva_viste' ) ) { mee_lang_stringhe_salva_viste(); }
$viste = get_option( 'mee_lang_stringhe_da_tradurre', array() );
ok( is_array( $viste ) && isset( $viste['en']['Cerca'] ), 'il testo mancante «Cerca» finisce nell\'elenco da tradurre in inglese' );
ok( ! isset( $viste['en']['Leggi tutto'] ), 'un testo gia\' tradotto NON finisce nell\'elenco' );
ok( isset( $viste['en']['Add to cart'] ), 'WooCommerce: la frase mancante finisce nell\'elenco da tradurre' );
ok( ! isset( $viste['en']['Order notes'] ), 'WooCommerce: la frase gia\' tradotta NON finisce nell\'elenco' );
ok( isset( $viste['en']['Nessun commento'] ), 'il plurale mancante finisce nell\'elenco da tradurre' );
ok( ! isset( $viste['en']['Prenota'] ), 'il testo con contesto gia\' tradotto NON finisce nell\'elenco' );

$GLOBALS['__admin'] = true;
ok( gt( 'Leggi tutto', 'Read more' ) === 'Leggi tutto', 'IN AMMINISTRAZIONE i testi non si toccano' );
$GLOBALS['__admin'] = false;

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
