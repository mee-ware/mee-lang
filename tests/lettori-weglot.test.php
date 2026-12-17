<?php
/**
 * Lettore di Weglot: fake in, normalizzato out, e import dei file esportati.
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
function delete_option( $nome ) { unset( $GLOBALS['__opzioni'][ $nome ] ); return true; }
function apply_filters( $gancio, $valore ) { return $valore; }
function get_locale() { return 'en_US'; }
function get_post_types( $argomenti = array(), $uscita = 'names' ) { return array( 'post' => 'post', 'page' => 'page', 'attachment' => 'attachment' ); }
function wp_slash( $v ) { return $v; }
function wp_json_encode( $v ) { return json_encode( $v ); }
function wp_mkdir_p( $d ) { return is_dir( $d ) || mkdir( $d, 0777, true ); }
function wp_delete_file( $f ) { unlink( $f ); }
function get_post_meta( $id, $chiave, $singolo = true ) { return isset( $GLOBALS['__meta'][ $id ][ $chiave ] ) ? $GLOBALS['__meta'][ $id ][ $chiave ] : ''; }
function update_post_meta( $id, $chiave, $valore ) { $GLOBALS['__meta'][ $id ][ $chiave ] = $valore; return true; }
function delete_post_meta( $id, $chiave ) { unset( $GLOBALS['__meta'][ $id ][ $chiave ] ); return true; }
function clean_post_cache( $id ) {}
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function __( $t, $d = '' ) { return $t; }
function _n( $a, $b, $n, $d = '' ) { return 1 === (int) $n ? $a : $b; }
function sanitize_key( $k ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $k ) ); }

// Upload dir di prova.
$base_upload = __DIR__ . '/_tmp-wg-upload';
if ( ! is_dir( $base_upload ) ) { mkdir( $base_upload, 0777, true ); }
if ( ! is_dir( $base_upload . '/mee-lang' ) ) { mkdir( $base_upload . '/mee-lang', 0777, true ); }
$GLOBALS['mee_lang_test_upload_base'] = $base_upload;
function wp_upload_dir() {
	global $mee_lang_test_upload_base;
	return array( 'basedir' => $mee_lang_test_upload_base );
}

/* Il lettore chiama mee_lang_import_coppia(), che in produzione arriva da
   import.php: qui la si carica davvero. Il suo guard in testa chiede
   mee_lang_normalizza_codice (pannello.php): la si finge prima, con la stessa
   identica regola, cosi' pannello.php resta fuori (WordPress NON si carica). */
if ( ! function_exists( 'mee_lang_normalizza_codice' ) ) {
	function mee_lang_normalizza_codice( $codice ) {
		return sanitize_key( (string) $codice );
	}
}
if ( ! function_exists( 'mee_lang_import_coppia' ) ) {
	require __DIR__ . '/../includes/import.php';
}
require __DIR__ . '/../includes/lingue.php';
require __DIR__ . '/../includes/lettori.php';
require __DIR__ . '/../includes/lettori-weglot.php';

/* Il Free e' bilingue: lingua del sito (en) piu' UNA sola lingua di
   traduzione (fr). L'it di Weglot resta fuori. */
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'fr';

echo "== 1. riconoscimento ==\n";
$GLOBALS['__wg2_presente'] = true;
ok( mee_lang_wg2_presente(), 'presente con segnale globale' );
unset( $GLOBALS['__wg2_presente'] );
$GLOBALS['__wg2_opzioni'] = array( 'language_from' => 'en', 'languages' => array( 'en', 'fr', 'it' ) );
ok( mee_lang_wg2_presente(), 'presente con impostazioni' );

echo "== 2. lingue e base ==\n";
$lingue = mee_lang_wg2_lingue();
ok( array( 'en', 'fr' ) === $lingue, 'coppia bilingue letta (en, fr), l\'it resta fuori: ' . json_encode( $lingue ) );
ok( 'en' === mee_lang_wg2_lingua_base(), 'lingua base en' );
$mappa = mee_lang_wg2_mappa_lingue();
ok( 'en' === ( $mappa['en'] ?? '' ) && 'fr' === ( $mappa['fr'] ?? '' ) && ! isset( $mappa['it'] ), 'mappa lingue sulla coppia bilingue' );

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
ok( array( 'fr' ) === $dry['lingue'], 'dry_run lingue fr (la base en non si conta): ' . json_encode( $dry['lingue'] ) );
ok( 2 === $dry['stringhe'], 'dry_run stringhe 2' );
ok( 0 === $dry['gruppi'], 'zero gruppi' );

echo "== 5. CSV esportato da Weglot ==\n";
unset( $GLOBALS['__wg2_stringhe'] );
unset( $GLOBALS['__wg2_opzioni'] );
unset( $GLOBALS['__wg2_presente'] );
delete_option( 'mee_lang_weglot_righe' );

$csv = "word_from;word_to;quality;type;url\n" .
	"Hello <wg-1>world</wg-1>;Ciao <wg-1>mondo</wg-1>;Automatic;Meta (SEO);https://example.com\n";
$righe_csv = mee_lang_wg2_parse_csv( $csv, 'en_es.csv' );
ok( 1 === count( $righe_csv ), 'CSV: una riga' );
ok( 'Hello world' === ( $righe_csv[0]['originale'] ?? '' ), 'CSV: wg tags tolti da originale' );
ok( 'Ciao mondo' === ( $righe_csv[0]['tradotto'] ?? '' ), 'CSV: wg tags tolti da tradotto' );
ok( 'en' === ( $righe_csv[0]['lingua_da'] ?? '' ) && 'es' === ( $righe_csv[0]['lingua_a'] ?? '' ), 'CSV: lingua da nome file' );

mee_lang_wg2_salva_righe( $righe_csv, false );
$s = mee_lang_wg2_stringhe( 0, 100 );
ok( 1 === count( $s ) && 'Hello world' === ( $s[0]['originale'] ?? '' ), 'JSON: stringhe lette dal file' );
ok( 1 === mee_lang_wg2_quante_stringhe(), 'JSON: quante_stringhe coerente' );

echo "== 6. XLIFF 1.2 ==\n";
$xliff12 = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
	. '<xliff version="1.2" xmlns="urn:oasis:names:tc:xliff:document:1.2">' . "\n"
	. '  <file original="x" source-language="en" target-language="fr" datatype="plaintext">' . "\n"
	. '    <body>' . "\n"
	. '      <trans-unit id="1">' . "\n"
	. '        <source>Hello <wg-2>world</wg-2></source>' . "\n"
	. '        <target>Bonjour <wg-2>monde</wg-2></target>' . "\n"
	. '      </trans-unit>' . "\n"
	. '    </body>' . "\n"
	. '  </file>' . "\n"
	. '</xliff>' . "\n";
$righe_x1 = mee_lang_wg2_parse_xliff( $xliff12, 'ignora.csv' );
ok( 1 === count( $righe_x1 ), 'XLIFF 1.2: una riga' );
ok( 'Hello world' === ( $righe_x1[0]['originale'] ?? '' ), 'XLIFF 1.2: wg tolto' );
ok( 'Bonjour monde' === ( $righe_x1[0]['tradotto'] ?? '' ), 'XLIFF 1.2: target' );
ok( 'en' === ( $righe_x1[0]['lingua_da'] ?? '' ) && 'fr' === ( $righe_x1[0]['lingua_a'] ?? '' ), 'XLIFF 1.2: lingue dagli attributi file' );

echo "== 7. XLIFF 2.0 ==\n";
$xliff20 = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
	. '<xliff version="2.0" srcLang="en" trgLang="it" xmlns="urn:oasis:names:tc:xliff:document:2.0">' . "\n"
	. '  <file id="f1">' . "\n"
	. '    <unit id="1">' . "\n"
	. '      <segment>' . "\n"
	. '        <source>Hi <wg-1>there</wg-1></source>' . "\n"
	. '        <target>Ciao <wg-1>la</wg-1></target>' . "\n"
	. '      </segment>' . "\n"
	. '    </unit>' . "\n"
	. '  </file>' . "\n"
	. '</xliff>' . "\n";
$righe_x2 = mee_lang_wg2_parse_xliff( $xliff20 );
ok( 1 === count( $righe_x2 ), 'XLIFF 2.0: una riga' );
ok( 'Hi there' === ( $righe_x2[0]['originale'] ?? '' ), 'XLIFF 2.0: wg tolto' );
ok( 'Ciao la' === ( $righe_x2[0]['tradotto'] ?? '' ), 'XLIFF 2.0: target' );
ok( 'en' === ( $righe_x2[0]['lingua_da'] ?? '' ) && 'it' === ( $righe_x2[0]['lingua_a'] ?? '' ), 'XLIFF 2.0: lingue da xliff' );

echo "== 8. riga vuota mantiene la posizione ==\n";
$csv2 = "word_from;word_to;quality;type;url\n" .
	"Hello;Ciao;Automatic;Meta;u\n" .
	";;Automatic;Meta;u\n";
$righe2 = mee_lang_wg2_parse_csv( $csv2, 'en_es.csv' );
ok( 2 === count( $righe2 ), 'CSV: due righe anche se la seconda e vuota' );
ok( '' === ( $righe2[1]['originale'] ?? 'X' ) && '' === ( $righe2[1]['tradotto'] ?? 'X' ), 'CSV: riga vuota restituita vuota' );

mee_lang_wg2_cancella_righe();
echo "\n" . ( 0 === $ko ? "TUTTO VERDE\n" : "$ko prove ROSSE\n" );
exit( 0 === $ko ? 0 : 1 );
