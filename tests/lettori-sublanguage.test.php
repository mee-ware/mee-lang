<?php
/**
 * Arbitro del lettore di Sublanguage.
 *
 * PHP puro: WordPress non si carica. $wpdb finto come in fonti-stringhe.test.php.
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
/* Il Free e' bilingue: lingua del sito (en) piu' UNA sola lingua di
   traduzione (it). Senza questa la coppia it non passa. */
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'it';
$GLOBALS['__meta']    = array();
function get_option( $nome, $difetto = false ) { return array_key_exists( $nome, $GLOBALS['__opzioni'] ) ? $GLOBALS['__opzioni'][ $nome ] : $difetto; }
function update_option( $nome, $valore ) { $GLOBALS['__opzioni'][ $nome ] = $valore; return true; }
function apply_filters( $gancio, $valore ) { return $valore; }
function get_locale() { return ( isset( $GLOBALS['__locale'] ) ? $GLOBALS['__locale'] : 'en_US' ); }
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
function post_type_exists( $pt ) { return true; }
function get_post( $id ) {
	foreach ( $GLOBALS['wpdb']->post as $p ) {
		if ( isset( $p->ID ) && (int) $p->ID === (int) $id ) {
			return $p;
		}
	}
	return null;
}

class wpdb_fonti {
	public $prefix = 'wp_';
	public $posts  = 'wp_posts';
	public $post   = array();
	public function prepare( $query, ...$a ) {
		if ( 1 === count( $a ) && is_array( $a[0] ) ) { $a = $a[0]; }
		$pezzi = preg_split( '/(%[sdfi])/', (string) $query, -1, PREG_SPLIT_DELIM_CAPTURE );
		$fuori = '';
		$quale = 0;
		foreach ( $pezzi as $pezzo ) {
			if ( '%s' === $pezzo || '%d' === $pezzo || '%i' === $pezzo || '%f' === $pezzo ) {
				$valore = isset( $a[ $quale ] ) ? $a[ $quale ] : '';
				$quale++;
				if ( '%s' === $pezzo ) {
					$fuori .= "'" . $valore . "'";
				} elseif ( '%f' === $pezzo ) {
					$fuori .= (string) (float) $valore;
				} else {
					$fuori .= (string) (int) $valore;
				}
				continue;
			}
			$fuori .= $pezzo;
		}
		return $fuori;
	}
	public function get_results( $query, $modo = null ) {
		if ( false !== strpos( $query, 'FROM wp_posts' ) ) {
			if ( false === strpos( $query, "post_status IN ('publish', 'draft'" ) ) { return array(); }
			return $this->post;
		}
		return array();
	}
	public function get_var( $query ) { return null; }
}
$GLOBALS['wpdb'] = new wpdb_fonti();
$wpdb            = $GLOBALS['wpdb'];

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
require __DIR__ . '/../includes/segmenti.php';
require __DIR__ . '/../includes/lettori.php';
require __DIR__ . '/../includes/lettori-sublanguage.php';

echo "== 1. il motore sa che Sublanguage ha stringhe ==\n";
$GLOBALS['__opzioni']['sublanguage'] = array( 'main' => 10, 'default' => 10 );
$wpdb->post = array(
	(object) array( 'ID' => 10, 'post_type' => 'language', 'post_name' => 'en', 'post_title' => 'English', 'post_content' => 'en_US', 'post_status' => 'publish', 'menu_order' => 0 ),
	(object) array( 'ID' => 11, 'post_type' => 'language', 'post_name' => 'it', 'post_title' => 'Italiano', 'post_content' => 'it_IT', 'post_status' => 'publish', 'menu_order' => 1 ),
	(object) array( 'ID' => 1, 'post_type' => 'page', 'post_title' => 'Hello', 'post_content' => '<p>Welcome.</p>', 'post_excerpt' => '', 'post_status' => 'publish' ),
);
$GLOBALS['__meta'][1] = array(
	'_it_post_title'   => 'Ciao',
	'_it_post_content' => '<p>Benvenuto.</p>',
);
$lettori = mee_lang_lettori();
ok( ! empty( $lettori['sublanguage']['stringhe'] ), 'sublanguage: ha stringhe' );
ok( mee_lang_subl_presente(), 'Sublanguage presente' );

echo "== 2. lingue e base ==\n";
ok( array( 'en', 'it' ) === mee_lang_subl_lingue(), 'lingue: en, it' );
ok( 'en' === mee_lang_subl_lingua_base(), 'base: en' );
$mappa = mee_lang_subl_mappa_lingue();
ok( 'en' === $mappa['en'] && 'it' === $mappa['it'], 'mappa delle lingue' );

echo "== 3. stringhe normalizzate ==\n";
$s = mee_lang_lettore_stringhe( 'sublanguage', 0, 100 );
ok( 2 === count( $s ), '2 stringhe dalla pagina: ' . count( $s ) );
$qui = array();
foreach ( $s as $r ) { $qui[ (string) $r['originale'] ] = (string) $r['tradotto']; }
ok( 'Ciao' === ( $qui['Hello'] ?? '' ), 'titolo tradotto' );
ok( 'Benvenuto.' === ( $qui['Welcome.'] ?? '' ), 'contenuto tradotto' );
ok( 'en' === ( $s[0]['lingua_da'] ?? '' ) && 'it' === ( $s[0]['lingua_a'] ?? '' ), 'chiavi lingua_da e lingua_a' );
ok( 2 === mee_lang_lettore_quante_stringhe( 'sublanguage' ), 'quante_stringhe uguale' );
ok( 1 === count( mee_lang_lettore_stringhe( 'sublanguage', 1, 100 ) ), 'da=1: ne resta 1' );

echo "== 4. dry_run ==\n";
$dry = mee_lang_lettore_dry_run( 'sublanguage' );
ok( array( 'it' ) === $dry['lingue'] && 2 === $dry['stringhe'], 'dry_run: it, 2 stringhe' );

echo "== 5. una lingua sconosciuta resta ignorata ==\n";
$wpdb->post = array(
	(object) array( 'ID' => 10, 'post_type' => 'language', 'post_name' => 'en', 'post_title' => 'English', 'post_content' => 'en_US', 'post_status' => 'publish', 'menu_order' => 0 ),
	(object) array( 'ID' => 12, 'post_type' => 'language', 'post_name' => 'xx', 'post_title' => 'Xx', 'post_content' => 'xx_XX', 'post_status' => 'publish', 'menu_order' => 1 ),
	(object) array( 'ID' => 2, 'post_type' => 'page', 'post_title' => 'Hi', 'post_content' => '<p>Hi.</p>', 'post_excerpt' => '', 'post_status' => 'publish' ),
);
$GLOBALS['__meta'][2] = array( '_xx_post_title' => 'Xx' );
$mappa = mee_lang_subl_mappa_lingue();
ok( '' === (string) $mappa['xx'], 'codice sconosciuto resta vuoto' );
ok( 1 === count( mee_lang_subl_raccogli() ), 'solo la lingua nota entra nel raccogli (la sconosciuta e\' scartata dalla mappa, ma il raccogli la conta ancora come slug): ' . count( mee_lang_subl_raccogli() ) );

echo "\n" . ( 0 === $ko ? "TUTTO VERDE\n" : "$ko prove ROSSE\n" );
exit( 0 === $ko ? 0 : 1 );
