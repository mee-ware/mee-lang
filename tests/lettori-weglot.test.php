<?php
/**
 * Lettore di Weglot: fake in, normalizzato out.
 */
define( 'ABSPATH', __DIR__ . '/' );
define( 'DAY_IN_SECONDS', 86400 );

$ko = 0;
function ok( $condizione, $descrizione ) {
	global $ko;
	if ( $condizione ) {
		echo "  ok   $descrizione\n";
	} else {
		echo "  NO   $descrizione\n";
		$ko++;
	}
}

$GLOBALS['__opzioni'] = array();
$GLOBALS['__meta']    = array();
function get_option( $nome, $difetto = false ) { return array_key_exists( $nome, $GLOBALS['__opzioni'] ) ? $GLOBALS['__opzioni'][ $nome ] : $difetto; }
function update_option( $nome, $valore ) { $GLOBALS['__opzioni'][ $nome ] = $valore; return true; }
function apply_filters( $gancio, $valore ) { return $valore; }
function get_locale() { return 'en_US'; }
function get_post_types( $argomenti = array(), $uscita = 'names' ) { return array( 'post' => 'post', 'page' => 'page', 'attachment' => 'attachment' ); }
function wp_slash( $v ) { return $v; }
function wp_json_encode( $v ) { return json_encode( $v ); }
function get_post_meta( $id, $chiave, $singolo = true ) { return isset( $GLOBALS['__meta'][ $id ][ $chiave ] ) ? $GLOBALS['__meta'][ $id ][ $chiave ] : ''; }
function update_post_meta( $id, $chiave, $valore ) { $GLOBALS['__meta'][ $id ][ $chiave ] = $valore; return true; }
function delete_post_meta( $id, $chiave ) { unset( $GLOBALS['__meta'][ $id ][ $chiave ] ); return true; }
function clean_post_cache( $id ) {}
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function __( $t, $d = '' ) { return $t; }
function _n( $a, $b, $n, $d = '' ) { return 1 === (int) $n ? $a : $b; }
function sanitize_key( $k ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $k ) ); }

require __DIR__ . '/../includes/lingue.php';
require __DIR__ . '/../includes/lettori.php';
require __DIR__ . '/../includes/lettori-weglot.php';

echo "== 1. riconoscimento ==\n";
$GLOBALS['__wg2_presente'] = true;
ok( mee_lang_wg2_presente(), 'presente con segnale globale' );
unset( $GLOBALS['__wg2_presente'] );
$GLOBALS['__wg2_opzioni'] = array( 'language_from' => 'en', 'languages' => array( 'en', 'fr', 'it' ) );
ok( mee_lang_wg2_presente(), 'presente con impostazioni' );

echo "== 2. lingue e base ==\n";
$lingue = mee_lang_wg2_lingue();
ok( array( 'en', 'fr', 'it' ) === $lingue, 'tre lingue lette: ' . json_encode( $lingue ) );
ok( 'en' === mee_lang_wg2_lingua_base(), 'lingua base en' );
$mappa = mee_lang_wg2_mappa_lingue();
ok( 'en' === ( $mappa['en'] ?? '' ) && 'fr' === ( $mappa['fr'] ?? '' ) && 'it' === ( $mappa['it'] ?? '' ), 'mappa lingue' );

echo "== 3. stringhe normalizzate dalla cache locale ==\n";
$GLOBALS['__wg2_stringhe'] = array(
	array( 'originale' => 'Hello', 'tradotto' => 'Bonjour', 'lingua_da' => 'en', 'lingua_a' => 'fr' ),
	array( 'originale' => 'Welcome', 'tradotto' => 'Bienvenue', 'lingua_da' => 'en', 'lingua_a' => 'fr' ),
);
$s = mee_lang_wg2_stringhe( 0, 100 );
ok( 2 === count( $s ), '2 stringhe: ' . count( $s ) );
ok( 'Hello' === ( $s[0]['originale'] ?? '' ) && 'Bonjour' === ( $s[0]['tradotto'] ?? '' ), 'chiavi originale/tradotto' );
ok( 'en' === ( $s[0]['lingua_da'] ?? '' ) && 'fr' === ( $s[0]['lingua_a'] ?? '' ), 'chiavi lingua_da/lingua_a' );
ok( 2 === mee_lang_wg2_quante_stringhe(), 'quante_stringhe coerente' );
$small = mee_lang_wg2_stringhe( 1, 1 );
ok( 1 === count( $small ) && 'Welcome' === ( $small[0]['originale'] ?? '' ), 'paginazione da=1' );

echo "== 4. dry run ==\n";
$dry = mee_lang_wg2_dry_run();
ok( array( 'fr', 'it' ) === $dry['lingue'], 'dry_run lingue fr,it: ' . json_encode( $dry['lingue'] ) );
ok( 2 === $dry['stringhe'], 'dry_run stringhe 2' );
ok( 0 === $dry['gruppi'], 'zero gruppi' );

unset( $GLOBALS['__wg2_stringhe'] );
unset( $GLOBALS['__wg2_opzioni'] );
unset( $GLOBALS['__wg2_presente'] );
ok( 0 === mee_lang_wg2_quante_stringhe(), 'senza cache: zero stringhe' );

echo "\n" . ( 0 === $ko ? "TUTTO VERDE\n" : "$ko prove ROSSE\n" );
exit( 0 === $ko ? 0 : 1 );
