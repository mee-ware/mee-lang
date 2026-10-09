<?php
/**
 * Arbitro della RICORSIONE del locale (9/10/2026).
 *
 * Il difetto vero, trovato sul WordPress vero di Playground e non dalle prove:
 * mee_lang_switch_locale() e' agganciata al filtro 'determine_locale' e dentro
 * chiama switch_to_locale(). In WordPress, switch_to_locale() richiama
 * determine_locale(): il filtro rientrava in se stesso all'infinito e la pagina
 * moriva con "Allowed memory size of 268435456 bytes exhausted" (sito bianco).
 * Le prove non lo vedevano perche' il loro switch_to_locale era finto e non
 * rientrava mai.
 *
 * Qui il finto WordPress fa quello che fa quello vero: switch_to_locale()
 * rientra nel filtro. Se la guardia sparisce, questo arbitro diventa rosso.
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['__locale'] = 'it_IT';
$GLOBALS['__post']   = array(
	20 => (object) array( 'ID' => 20, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Chi siamo', 'post_name' => 'chi-siamo' ),
	21 => (object) array( 'ID' => 21, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Chi siamo', 'post_name' => 'chi-siamo-de' ),
);
$GLOBALS['__meta']   = array(
	20 => array( 'mee_lang' => array( 'it' ) ),
	21 => array( 'mee_lang' => array( 'de' ), 'mee_lang_base' => array( 20 ) ),
);
$GLOBALS['__queried'] = 21;   /* la pagina tedesca */
$GLOBALS['__giri']    = 0;    /* quante volte il filtro determine_locale e' passato */
$GLOBALS['__switch']  = 0;    /* quante volte switch_to_locale e' stato chiamato */
$GLOBALS['__filtri']  = array();

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $tag, $cb, $p = 10, $a = 1 ) { $GLOBALS['__filtri'][ $tag ][] = $cb; return true; }
}
if ( ! function_exists( 'add_action' ) ) { function add_action( $t, $c, $p = 10, $a = 1 ) { return true; } }
if ( ! function_exists( 'do_action' ) ) { function do_action( $t ) { return null; } }
if ( ! function_exists( 'has_filter' ) ) {
	function has_filter( $tag, $cb = false ) { return ! empty( $GLOBALS['__filtri'][ $tag ] ); }
}
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $tag, $valore ) {
		$altri = func_get_args();
		if ( 'determine_locale' === $tag ) {
			$GLOBALS['__giri']++;
			/* Rete di sicurezza dell'arbitro: se la guardia del plugin non c'e',
			   il giro si ferma qui invece di mangiare la memoria della macchina.
			   Il conteggio resta sopra la soglia e la prova dice rosso. */
			if ( $GLOBALS['__giri'] > 25 ) {
				return $valore;
			}
		}
		if ( empty( $GLOBALS['__filtri'][ $tag ] ) ) {
			return $valore;
		}
		foreach ( $GLOBALS['__filtri'][ $tag ] as $cb ) {
			$valore = call_user_func( $cb, $valore );
		}
		return $valore;
	}
}
if ( ! function_exists( 'get_locale' ) ) { function get_locale() { return $GLOBALS['__locale']; } }
if ( ! function_exists( 'determine_locale' ) ) {
	function determine_locale() { return apply_filters( 'determine_locale', get_locale() ); }
}
/* IL PUNTO DELLA PROVA: lo switch_to_locale vero rientra nel filtro. */
if ( ! function_exists( 'switch_to_locale' ) ) {
	function switch_to_locale( $locale ) {
		$GLOBALS['__switch']++;
		determine_locale();
		return true;   /* WordPress vero torna true, non il codice della lingua */
	}
}
if ( ! function_exists( 'is_admin' ) ) { function is_admin() { return false; } }
if ( ! function_exists( 'wp_doing_ajax' ) ) { function wp_doing_ajax() { return false; } }
if ( ! function_exists( 'get_queried_object_id' ) ) { function get_queried_object_id() { return (int) $GLOBALS['__queried']; } }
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
if ( ! function_exists( 'esc_html' ) ) { function esc_html( $s ) { return $s; } }
if ( ! function_exists( 'get_permalink' ) ) { function get_permalink( $id = 0 ) { return 'https://sito.test/' . (int) $id . '/'; } }

require __DIR__ . '/../includes/lingue.php';
require __DIR__ . '/../includes/relazioni.php';
require __DIR__ . '/../includes/lingua-corrente.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

echo "il locale su una pagina tradotta, con lo switch che rientra\n";

$locale = determine_locale();

ok( $locale === 'de_DE', 'determine_locale() torna il CODICE della lingua tedesca, non true (' . var_export( $locale, true ) . ')' );
ok( is_string( $locale ), 'il valore che esce dal filtro e\' una stringa: un locale vero' );
ok( $GLOBALS['__switch'] === 1, 'switch_to_locale() e\' stato chiamato UNA volta sola (' . $GLOBALS['__switch'] . ')' );
ok( $GLOBALS['__giri'] <= 3, 'il filtro determine_locale e\' passato ' . $GLOBALS['__giri'] . ' volte: la ricorsione si ferma' );

/* Sulla lingua del sito non si tocca niente e non si rientra. */
$GLOBALS['__giri']    = 0;
$GLOBALS['__switch']  = 0;
$GLOBALS['__queried'] = 20;
$locale               = determine_locale();
ok( $locale === 'it_IT', 'sulla pagina della lingua base il locale resta quello del sito' );
ok( $GLOBALS['__switch'] === 0 && $GLOBALS['__giri'] <= 1, 'e non si chiama nemmeno switch_to_locale()' );

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
