<?php
/**
 * Arbitro del lettore di Falang.
 *
 * PHP puro, come fonti-stringhe.test.php: WordPress NON si carica. Fake post
 * meta dentro i quali Falang scrive i campi tradotti con il prefisso del
 * locale (_it_IT_post_title, ...).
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

$GLOBALS['__opzioni'] = array(
	'falang' => array( 'default_language' => 'en_US' ),
	/* Il Free e' bilingue: lingua del sito (en) piu' UNA sola lingua di
	   traduzione (it). Senza questa la lettore scarterebbe l'italiano. */
	'mee_lang_lingua_traduzione' => 'it',
);
$GLOBALS['__post']     = array();
$GLOBALS['__postmeta'] = array();

function get_option( $nome, $difetto = false ) {
	return array_key_exists( $nome, $GLOBALS['__opzioni'] ) ? $GLOBALS['__opzioni'][ $nome ] : $difetto;
}
function update_option( $nome, $valore ) {
	$GLOBALS['__opzioni'][ $nome ] = $valore;
	return true;
}
function get_post( $id ) {
	$id = (int) $id;
	return isset( $GLOBALS['__post'][ $id ] ) ? (object) $GLOBALS['__post'][ $id ] : null;
}
function get_post_meta( $id, $chiave, $singolo = true ) {
	$id = (int) $id;
	if ( isset( $GLOBALS['__postmeta'][ $id ][ $chiave ] ) ) {
		return $GLOBALS['__postmeta'][ $id ][ $chiave ];
	}
	return '';
}
function update_post_meta( $id, $chiave, $valore ) {
	$GLOBALS['__postmeta'][ (int) $id ][ $chiave ] = $valore;
	return true;
}
function delete_post_meta( $id, $chiave ) {
	unset( $GLOBALS['__postmeta'][ (int) $id ][ $chiave ] );
	return true;
}
function get_post_types( $argomenti = array(), $uscita = 'names' ) {
	return array( 'post' => 'post', 'page' => 'page' );
}
function apply_filters( $gancio, $valore ) {
	return $valore;
}
function __return_false() {
	return false;
}
function get_locale() {
	return 'en_US';
}
function sanitize_key( $k ) {
	return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $k ) );
}
function wp_slash( $v ) {
	return $v;
}
function wp_json_encode( $v ) {
	return json_encode( $v );
}
function esc_html( $t ) {
	return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' );
}
function __( $t, $d = '' ) {
	return $t;
}
function _n( $a, $b, $n, $d = '' ) {
	return 1 === (int) $n ? $a : $b;
}

function falang_languages_list( $args = array() ) {
	return array(
		(object) array( 'slug' => 'en', 'locale' => 'en_US', 'name' => 'English' ),
		(object) array( 'slug' => 'it', 'locale' => 'it_IT', 'name' => 'Italiano' ),
	);
}

class wpdb_falang {
	public $prefix = 'wp_';
	public $posts  = 'wp_posts';
	public $post   = array();
	public function prepare( $query, ...$a ) {
		if ( 1 === count( $a ) && is_array( $a[0] ) ) {
			$a = $a[0];
		}
		$i = 0;
		return preg_replace_callback( '/%[sd]/', function ( $m ) use ( &$i, $a ) {
			$v = $a[ $i++ ] ?? '';
			return '%s' === $m[0] ? "'" . $v . "'" : (string) (int) $v;
		}, (string) $query );
	}
	public function get_results( $query ) {
		if ( false !== strpos( $query, 'FROM wp_posts' ) ) {
			if ( false === strpos( $query, "post_status IN ('publish', 'draft'" ) ) {
				return array();
			}
			return $this->post;
		}
		return array();
	}
}
$GLOBALS['wpdb'] = new wpdb_falang();
$wpdb            = $GLOBALS['wpdb'];

// Dati di prova
$wpdb->post = array(
	(object) array( 'ID' => 10, 'post_title' => 'Hello world', 'post_content' => '<p>Welcome.</p>', 'post_excerpt' => 'Short' ),
	(object) array( 'ID' => 11, 'post_title' => 'Draft page', 'post_content' => '<p>Draft text.</p>', 'post_excerpt' => '' ),
);
$GLOBALS['__post'][10] = array( 'ID' => 10, 'post_status' => 'publish' );
$GLOBALS['__post'][11] = array( 'ID' => 11, 'post_status' => 'draft' );
$GLOBALS['__postmeta'][10]['_it_IT_post_title']   = 'Ciao mondo';
$GLOBALS['__postmeta'][10]['_it_IT_post_content'] = '<p>Benvenuto.</p>';
$GLOBALS['__postmeta'][10]['_it_IT_post_excerpt'] = 'Breve';

/* import.php in testa chiede mee_lang_normalizza_codice (pannello.php): la si
   finge prima, con la stessa identica regola, cosi' pannello.php resta fuori
   (WordPress NON si carica in questa prova). */
if ( ! function_exists( 'mee_lang_normalizza_codice' ) ) {
	function mee_lang_normalizza_codice( $codice ) {
		return sanitize_key( (string) $codice );
	}
}
require __DIR__ . '/../includes/lingue.php';
require __DIR__ . '/../includes/segmenti.php';
require __DIR__ . '/../includes/lettori.php';
require __DIR__ . '/../includes/lettori-falang.php';
require __DIR__ . '/../includes/import.php';

echo "== 1. presenza e lingue ==\n";
ok( mee_lang_falang_presente(), 'Falang presente' );
$lingue = mee_lang_falang_lingue();
ok( isset( $lingue['en'] ) && isset( $lingue['it'] ), 'due lingue: en e it' );
ok( 'en_US' === $lingue['en']['locale'] && 'it_IT' === $lingue['it']['locale'], 'locale corretti' );
ok( 'en' === mee_lang_falang_lingua_base(), 'lingua base: en' );
$mappa = mee_lang_falang_mappa_lingue();
ok( '' !== ( $mappa['it'] ?? '' ), 'mappa it non vuota: ' . ( $mappa['it'] ?? '' ) );

echo "== 2. gruppi sempre zero ==\n";
ok( array() === mee_lang_falang_gruppi(), 'gruppi vuoti' );
ok( 0 === mee_lang_falang_quanti_gruppi(), 'zero gruppi' );
ok( 0 === mee_lang_falang_quanti_orfani(), 'zero orfani' );

echo "== 3. stringhe normalizzate ==\n";
$s = mee_lang_lettore_stringhe( 'falang', 0, 100 );
ok( count( $s ) > 0, 'ci sono coppie: ' . count( $s ) );
$frasi = array();
foreach ( $s as $r ) {
	if ( 'it' === $r['lingua_a'] ) {
		$frasi[ $r['originale'] ] = $r['tradotto'];
	}
}
ok( isset( $frasi['Hello world'] ) && 'Ciao mondo' === $frasi['Hello world'], 'titolo tradotto: ' . json_encode( $frasi ) );
ok( 'en' === ( $s[0]['lingua_da'] ?? '' ) && 'it' === ( $s[0]['lingua_a'] ?? '' ), 'lingua_da e lingua_a coi codici della fonte' );
$uguali = 0;
foreach ( $s as $r ) {
	if ( $r['originale'] === $r['tradotto'] ) {
		$uguali++;
	}
}
ok( 0 === $uguali, 'nessuna traduzione uguale all\'originale' );

echo "== 4. conteggi e dry run ==\n";
ok( mee_lang_falang_quante_stringhe() === count( $s ), 'quante_stringhe coerente' );
$dry = mee_lang_falang_dry_run();
ok( 'it' === ( $dry['lingue'][0] ?? '' ) && (int) $dry['stringhe'] > 0, 'dry_run ha stringhe' );
ok( 0 === $dry['gruppi'] && 0 === $dry['orfani'], 'dry run: gruppi e orfani zero' );

echo "== 5. lettore registrato ==\n";
$lettori = mee_lang_lettori();
ok( ! empty( $lettori['falang']['stringhe'] ), 'falang ha_stringhe e\' vero' );

exit( $ko > 0 ? 1 : 0 );
