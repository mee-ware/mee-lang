<?php
/**
 * Arbitro dell'import da TranslatePress, qTranslate-X e WPGlobus.
 *
 * Nato il 26/10/2026 dalla prova VERA su tre WordPress (TranslatePress 3.3.8,
 * qTranslate-XT 3.16.2, WPGlobus): l'import portava 0 stringhe da tutti e tre.
 * Ogni prova qui sotto corrisponde a un difetto trovato in quella prova e
 * FALLISCE senza la correzione:
 *  1. il motore non sapeva che questi tre hanno stringhe (flag 'stringhe');
 *  2. TranslatePress: nomi delle tabelle in maiuscolo e con la lingua nell'ordine
 *     sbagliato (la tabella vera e' wp_trp_dictionary_en_us_it_it);
 *  3. le tre funzioni `stringhe` avevano la firma (lingua, limite, scarto) e il
 *     motore le chiama con (da, quanti); le righe avevano chiavi diverse da
 *     quelle che il motore legge (originale, tradotto, lingua_da, lingua_a);
 *  4. qTranslate e WPGlobus leggevano solo gli articoli (non le pagine) e
 *     importavano come "traduzione" i testi senza marcatori (uguali all'originale);
 *  5. WPGlobus salvava il testo con le entita' HTML;
 *  6. il preventivo diceva "niente da importare" anche con le stringhe;
 *  7. spenti WPGlobus/qTranslate, i testi con i marcatori vanno ripuliti.
 *
 * PHP puro: WordPress NON si carica. Il $wpdb finto distingue maiuscole e
 * minuscole nei nomi delle tabelle, come MySQL su Linux.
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

/** $wpdb finto: nomi delle tabelle CON le maiuscole (come MySQL su Linux). */
class wpdb_fonti {
	public $prefix = 'wp_';
	public $posts  = 'wp_posts';
	public $tabelle = array();
	public $righe   = array(); // nome tabella => righe
	public $post    = array(); // contenuti pubblicati
	public $aggiornati = array();
	public function esc_like( $t ) { return addcslashes( $t, '_%\\' ); }
	public function prepare( $query, ...$a ) {
		if ( 1 === count( $a ) && is_array( $a[0] ) ) { $a = $a[0]; }
		$i = 0;
		return preg_replace_callback( '/%[sd]/', function ( $m ) use ( &$i, $a ) {
			$v = $a[ $i++ ] ?? '';
			return '%s' === $m[0] ? "'" . $v . "'" : (string) (int) $v;
		}, (string) $query );
	}
	public function get_var( $query ) {
		if ( preg_match( "/SHOW TABLES LIKE '([^']+)'/", $query, $m ) ) {
			$nome = stripslashes( $m[1] );
			return in_array( $nome, $this->tabelle, true ) ? $nome : null;
		}
		if ( preg_match( '/SELECT COUNT\(\*\) FROM `([^`]+)`/', $query, $m ) ) {
			return isset( $this->righe[ $m[1] ] ) ? count( $this->righe[ $m[1] ] ) : null;
		}
		return null;
	}
	public function get_results( $query ) {
		if ( false !== strpos( $query, 'FROM wp_posts' ) ) {
			/* [31/10/2026] Ordine del titolare: anche le bozze, ognuna col suo stato. */
			if ( false === strpos( $query, "post_status IN ('publish', 'draft'" ) ) { return array(); }
			return $this->post;
		}
		if ( preg_match( '/FROM `([^`]+)`/', $query, $m ) && isset( $this->righe[ $m[1] ] ) ) {
			$da = 0; $quanti = 1000;
			if ( preg_match( '/LIMIT (\d+) OFFSET (\d+)/', $query, $l ) ) { $quanti = (int) $l[1]; $da = (int) $l[2]; }
			return array_slice( $this->righe[ $m[1] ], $da, $quanti );
		}
		return array();
	}
	public function update( $tabella, $dati, $dove ) { $this->aggiornati[] = array( $dati, $dove ); return 1; }
}
$GLOBALS['wpdb'] = new wpdb_fonti();
$wpdb            = $GLOBALS['wpdb'];

require __DIR__ . '/../includes/lingue.php';
require __DIR__ . '/../includes/segmenti.php';
require __DIR__ . '/../includes/lettori.php';
require __DIR__ . '/../includes/lettori-translatepress.php';
require __DIR__ . '/../includes/lettori-qtranslatex.php';
require __DIR__ . '/../includes/lettori-wpglobus.php';
require __DIR__ . '/../includes/import.php';

echo "== 1. il motore sa che TranslatePress, WPGlobus e qTranslate hanno stringhe ==\n";
$lettori = mee_lang_lettori();
foreach ( array( 'translatepress', 'wpglobus', 'qtranslatex' ) as $fonte ) {
	ok( ! empty( $lettori[ $fonte ]['stringhe'] ), "$fonte: ha_stringhe e' vero (prima era vero solo per WPML)" );
}
ok( empty( $lettori['polylang']['stringhe'] ), 'polylang: resta senza stringhe (usa i .po)' );

echo "== 2. TranslatePress: le tabelle vere ==\n";
update_option( 'trp_settings', array(
	'default-language'      => 'en_US',
	'translation-languages' => array( 'en_US', 'it_IT', 'nl_NL' ),
	'url-slugs'             => array( 'en_US' => 'en', 'it_IT' => 'it', 'nl_NL' => 'nl' ),
) );
$t = mee_lang_tp_tabelle_lingua( 'it_IT' );
ok( 'wp_trp_dictionary_en_us_it_it' === $t['dizionario'], 'dizionario: wp_trp_dictionary_en_us_it_it (minuscolo, partenza davanti): ' . $t['dizionario'] );
ok( 'wp_trp_gettext_it_it' === $t['gettext'], 'gettext: wp_trp_gettext_it_it: ' . $t['gettext'] );
$wpdb->tabelle = array( 'wp_trp_dictionary_en_us_it_it', 'wp_trp_dictionary_en_us_nl_nl' );
$wpdb->righe   = array(
	'wp_trp_dictionary_en_us_it_it' => array(
		(object) array( 'originale' => 'About us', 'traduzione' => 'Chi siamo', 'origine' => 'dizionario', 'riga' => 1 ),
		(object) array( 'originale' => 'Contact', 'traduzione' => 'Contatti', 'origine' => 'dizionario', 'riga' => 2 ),
	),
	'wp_trp_dictionary_en_us_nl_nl' => array(
		(object) array( 'originale' => 'About us', 'traduzione' => 'Over ons', 'origine' => 'dizionario', 'riga' => 1 ),
	),
);
ok( 3 === mee_lang_tp_quante_stringhe(), 'quante_stringhe: 3 (2 italiane + 1 olandese), non 0' );
$s = mee_lang_lettore_stringhe( 'translatepress', 0, 100 );
ok( 3 === count( $s ), 'il motore chiama stringhe(da, quanti) e ne riceve 3: ' . count( $s ) );
ok( isset( $s[0]['tradotto'] ) && 'Chi siamo' === $s[0]['tradotto'] && 'About us' === $s[0]['originale'], 'riga con le chiavi del motore: originale e tradotto' );
ok( 'en_US' === ( $s[0]['lingua_da'] ?? '' ) && 'it_IT' === ( $s[0]['lingua_a'] ?? '' ), 'lingua_da e lingua_a coi codici della fonte' );
ok( 'nl_NL' === ( $s[2]['lingua_a'] ?? '' ), 'la terza stringa e\' olandese (le lingue si leggono una dopo l\'altra)' );
$s2 = mee_lang_lettore_stringhe( 'translatepress', 2, 5 );
ok( 1 === count( $s2 ) && 'nl_NL' === $s2[0]['lingua_a'], 'con da=2 si riprende dalla terza stringa' );
$dry = mee_lang_lettore_dry_run( 'translatepress' );
ok( array( 'it_IT', 'nl_NL' ) === $dry['lingue'], 'dry_run: lingue e\' un elenco (it_IT, nl_NL), non un numero' );
$mappa = mee_lang_import_mappa_lingue( 'translatepress' );
ok( 'it' === ( $mappa['it_IT'] ?? '' ) && 'nl' === ( $mappa['nl_NL'] ?? '' ), 'la mappa porta it_IT in it e nl_NL in nl' );

echo "== 3. qTranslate: pagine, marcatori veri, niente testi uguali ==\n";
function qtranxf_split( $testo ) {
	/* Come il vero: un testo senza marcatori torna UGUALE in ogni lingua. */
	if ( ! preg_match( '/\[:[a-z]{2}\]/', $testo ) ) {
		return array( 'en' => $testo, 'it' => $testo, 'nl' => $testo );
	}
	preg_match_all( '/\[:([a-z]{2})\](.*?)(?=\[:|$)/s', $testo, $m, PREG_SET_ORDER );
	$fuori = array();
	foreach ( $m as $x ) { $fuori[ $x[1] ] = $x[2]; }
	return $fuori;
}
global $q_config;
$q_config = array( 'enabled_languages' => array( 'en', 'it', 'nl' ), 'default_language' => 'en', 'language_name' => array() );
$wpdb->post = array(
	(object) array( 'ID' => 1, 'post_title' => 'Hello world!', 'post_content' => '<p>Welcome.</p>', 'post_excerpt' => '' ),
	(object) array( 'ID' => 4, 'post_title' => '[:en]About us[:it]Chi siamo[:nl]Over ons[:]', 'post_content' => '[:en]<p>We cook pasta.</p>[:it]<p>Cuciniamo pasta.</p>[:nl]<p>Wij koken pasta.</p>[:]', 'post_excerpt' => '' ),
);
$s = mee_lang_lettore_stringhe( 'qtranslatex', 0, 100 );
ok( 4 === count( $s ), 'qTranslate: 4 coppie (titolo e testo, italiano e olandese) dalla PAGINA; l\'articolo senza marcatori non conta: ' . count( $s ) );
$frasi = array();
foreach ( $s as $r ) { if ( 'it' === $r['lingua_a'] ) { $frasi[ $r['originale'] ] = $r['tradotto']; } }
ok( 'Cuciniamo pasta.' === ( $frasi['<p>We cook pasta.</p>'] ?? ( $frasi['We cook pasta.'] ?? '' ) ), 'il contenuto e\' tradotto a frasi: ' . json_encode( array_keys( $frasi ) ) );
$uguali = 0;
foreach ( $s as $r ) { if ( $r['originale'] === $r['tradotto'] ) { $uguali++; } }
ok( 0 === $uguali, 'nessuna "traduzione" uguale all\'originale' );
ok( 4 === mee_lang_lettore_quante_stringhe( 'qtranslatex' ), 'quante_stringhe e stringhe danno lo stesso numero' );
ok( 'it' === $s[0]['lingua_a'] && 'en' === $s[0]['lingua_da'], 'lingue della fonte' );
$dry = mee_lang_lettore_dry_run( 'qtranslatex' );
ok( array( 'it', 'nl' ) === $dry['lingue'] && 4 === $dry['stringhe'], 'dry_run: lingue it e nl, 4 stringhe' );
$wpdb->post[1]->post_title = '[:en]About us[:it][:nl]Over ons[:]';
ok( 3 === count( mee_lang_lettore_stringhe( 'qtranslatex', 0, 100 ) ), 'una lingua mancante nel testo non diventa una traduzione vuota' );

echo "== 4. WPGlobus: pagine, marcatori {:xx}, testo non escapato ==\n";
class WPGlobus {
	public static function Config() { return (object) array( 'enabled_languages' => array( 'en', 'it', 'nl' ), 'default_language' => 'en' ); }
}
class WPGlobus_Core {
	public static function extract_text( $text = '', $language = '' ) {
		return preg_replace( array( '/{:' . $language . '}([\S\s]+?){:}/m', '/{:.+?}[\S\s]+?{:}/m' ), array( '\\1', '' ), $text );
	}
}
$wpdb->post = array(
	(object) array( 'ID' => 1, 'post_title' => 'Hello world!', 'post_content' => '<p>Welcome.</p>', 'post_excerpt' => '' ),
	(object) array( 'ID' => 4, 'post_title' => '{:en}About us{:}{:it}Chi siamo{:}{:nl}Over ons{:}', 'post_content' => '{:en}<p>We cook pasta.</p>{:}{:it}<p>Cuciniamo pasta.</p>{:}{:nl}<p>Wij koken pasta.</p>{:}', 'post_excerpt' => '' ),
);
$s = mee_lang_lettore_stringhe( 'wpglobus', 0, 100 );
ok( 4 === count( $s ), 'WPGlobus: 4 coppie dalla pagina, nessuna dall\'articolo senza marcatori: ' . count( $s ) );
$frasi = array();
foreach ( $s as $r ) { if ( 'it' === $r['lingua_a'] ) { $frasi[ $r['originale'] ] = $r['tradotto']; } }
ok( 'Cuciniamo pasta.' === ( $frasi['We cook pasta.'] ?? '' ), 'il testo e\' scritto com\'e\', senza &lt; e &gt;: ' . json_encode( array_keys( $frasi ) ) );
ok( 'en' === ( $s[0]['lingua_da'] ?? '' ) && 'it' === ( $s[0]['lingua_a'] ?? '' ) && isset( $s[0]['tradotto'] ), 'chiavi del motore e codici della fonte' );
ok( 4 === mee_lang_lettore_quante_stringhe( 'wpglobus' ), 'quante_stringhe uguale a stringhe' );
ok( 2 === count( mee_lang_lettore_stringhe( 'wpglobus', 2, 100 ) ), 'da=2: ne restano 2' );
$dry = mee_lang_lettore_dry_run( 'wpglobus' );
ok( array( 'it', 'nl' ) === $dry['lingue'], 'dry_run: lingue e\' un elenco' );

echo "== 5. il preventivo non dice \"niente da importare\" quando ci sono stringhe ==\n";
$p = mee_lang_import_problemi( array( 'gruppi' => 0, 'stringhe' => 16 ) );
$niente = false;
foreach ( $p as $frase ) { if ( false !== strpos( $frase, 'niente da importare' ) ) { $niente = true; } }
ok( ! $niente, 'gruppi 0 e 16 stringhe: nessun avviso "niente da importare"' );
$p = mee_lang_import_problemi( array( 'gruppi' => 0, 'stringhe' => 0 ) );
ok( 1 === count( $p ) && false !== strpos( $p[0], 'niente da importare' ), 'gruppi 0 e stringhe 0: l\'avviso resta' );

echo "== 6. i testi con i marcatori si ripuliscono (e si rimettono) ==\n";
$wpdb->post = array(
	(object) array( 'ID' => 4, 'post_title' => '{:en}About us{:}{:it}Chi siamo{:}', 'post_content' => '{:en}<p>We cook pasta.</p>{:}{:it}<p>Cuciniamo pasta.</p>{:}', 'post_excerpt' => '' ),
	(object) array( 'ID' => 5, 'post_title' => 'Gia pulito', 'post_content' => '<p>Niente marcatori.</p>', 'post_excerpt' => '' ),
	(object) array( 'ID' => 6, 'post_title' => '{:it}Solo italiano{:}', 'post_content' => '', 'post_excerpt' => '' ),
);
$wpdb->aggiornati = array();
$fatti = mee_lang_import_ripulisci_marcatori( 'wpglobus' );
ok( array( 4 ) === $fatti, 'si ripulisce solo il post 4 (il 5 non ha marcatori, il 6 non ha la lingua base): ' . json_encode( $fatti ) );
ok( 1 === count( $wpdb->aggiornati ) && 'About us' === $wpdb->aggiornati[0][0]['post_title'] && '<p>We cook pasta.</p>' === $wpdb->aggiornati[0][0]['post_content'], 'titolo e testo in lingua base' );
ok( '' !== get_post_meta( 4, 'mee_lang_testo_prima' ), 'il testo di prima e\' salvato nel meta' );
$wpdb->aggiornati = array();
ok( true === mee_lang_import_ripristina_testo( 4 ), 'ripristina: rimette il testo di prima' );
ok( '{:en}About us{:}{:it}Chi siamo{:}' === $wpdb->aggiornati[0][0]['post_title'], 'con i marcatori com\'erano' );

echo "\n" . ( 0 === $ko ? "TUTTO VERDE\n" : "$ko prove ROSSE\n" );
exit( 0 === $ko ? 0 : 1 );
