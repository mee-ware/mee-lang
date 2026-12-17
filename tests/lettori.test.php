<?php
/**
 * Arbitro per i lettori di mee-lang (includes/lettori.php,
 * includes/lettori-wpml.php, includes/lettori-polylang.php).
 *
 * PHP puro, come le altre prove del plugin: WordPress NON si carica. Al suo
 * posto c'e' un piccolo WordPress finto (get_option, get_post, get_terms,
 * get_term_meta, taxonomy_exists, maybe_unserialize) e un `$wpdb` finto
 * PROGRAMMABILE: gli si dice "per questa query rispondi cosi'".
 *
 * Perche' programmabile e non un database finto che risponde da solo: perche'
 * la prova che conta non e' "il risultato e' giusto" ma "la query chiede la
 * colonna giusta". Una colonna sbagliata e' il difetto peggiore possibile:
 * l'import sembra funzionare e non porta dentro niente. Quindi ogni prova
 * controlla ANCHE il testo della query che arriva al `$wpdb` (contiene
 * icl_translations? contiene il prefisso? contiene la colonna?), e le regole
 * del finto sono scritte in modo che una query senza il filtro giusto riceva
 * la risposta SBAGLIATA (le righe non tradotte, i post che non esistono).
 *
 * La prova numero 2 e' la piu' importante del giro: pt_BR deve diventare
 * pt-br e zh_Hant deve diventare zh-hant. Se si passa dal codice a due lettere
 * il portoghese del Brasile diventa "pt" (un'altra lingua).
 */

define( 'ABSPATH', __DIR__ . '/' );

/* -------------------------------------------------------------------------
 * Il WordPress finto
 * ---------------------------------------------------------------------- */

$GLOBALS['__opzioni']          = array();
$GLOBALS['__post']             = array();
$GLOBALS['__tassonomie']       = array();
$GLOBALS['__termini']          = array();
$GLOBALS['__meta_termini']     = array();
$GLOBALS['__tabelle_esistenti'] = array();
$GLOBALS['__locale']           = 'it_IT';

/** La classe di errore di WordPress, solo per le tassonomie che non esistono. */
class WP_Error {
	public $codice;
	public function __construct( $codice = '' ) { $this->codice = (string) $codice; }
	public function get_error_code() { return $this->codice; }
}
function is_wp_error( $valore ) { return $valore instanceof WP_Error; }

function get_option( $nome, $difetto = false ) {
	return array_key_exists( $nome, $GLOBALS['__opzioni'] ) ? $GLOBALS['__opzioni'][ $nome ] : $difetto;
}

if ( ! function_exists( 'post_type_exists' ) ) { function post_type_exists( $tipo ) { return ! in_array( (string) $tipo, array( 'elementor_library', 'revision', 'nav_menu_item' ), true ); } }
function get_post( $id ) {
	$id = (int) $id;
	return isset( $GLOBALS['__post'][ $id ] ) ? (object) $GLOBALS['__post'][ $id ] : null;
}
function taxonomy_exists( $tassonomia ) {
	return in_array( (string) $tassonomia, $GLOBALS['__tassonomie'], true );
}
function get_terms( $argomenti = array() ) {
	/* Polylang chiama get_terms( 'language', ... ) nella vecchia firma: qui si
	   accettano tutte e due, come fa WordPress. */
	if ( ! is_array( $argomenti ) ) {
		$argomenti = array( 'taxonomy' => (string) $argomenti );
	}
	$tassonomia = isset( $argomenti['taxonomy'] ) ? (string) $argomenti['taxonomy'] : '';
	if ( ! in_array( $tassonomia, $GLOBALS['__tassonomie'], true ) ) {
		return new WP_Error( 'invalid_taxonomy' );
	}
	$termini = isset( $GLOBALS['__termini'][ $tassonomia ] ) ? $GLOBALS['__termini'][ $tassonomia ] : array();
	if ( isset( $argomenti['fields'] ) && 'count' === $argomenti['fields'] ) {
		return count( $termini );
	}
	$da     = isset( $argomenti['offset'] ) ? (int) $argomenti['offset'] : 0;
	$quanti = isset( $argomenti['number'] ) ? (int) $argomenti['number'] : 0;

	return $quanti > 0 ? array_slice( $termini, $da, $quanti ) : array_slice( $termini, $da );
}
function get_term_meta( $id, $chiave, $singolo = true ) {
	$id     = (int) $id;
	$valore = isset( $GLOBALS['__meta_termini'][ $id ][ $chiave ] ) ? $GLOBALS['__meta_termini'][ $id ][ $chiave ] : '';

	return $singolo ? $valore : array( $valore );
}
function get_term_by( $campo, $valore, $tassonomia ) {
	$map = array( 501 => 201, 502 => 202 );
	if ( 'term_taxonomy_id' !== $campo || ! isset( $map[ (int) $valore ] ) ) {
		return false;
	}
	return (object) array( 'term_id' => $map[ (int) $valore ], 'taxonomy' => $tassonomia );
}
function get_term( $id, $tassonomia = '' ) { return in_array( (int) $id, array( 201, 202 ), true ) ? (object) array( 'term_id' => (int) $id, 'taxonomy' => 'category' ) : null; }
function get_locale() { return $GLOBALS['__locale']; }
function apply_filters( $gancio, $valore ) { return $valore; }
if ( ! function_exists( 'sanitize_key' ) ) { function sanitize_key( $k ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $k ) ); } }
function is_serialized( $valore ) {
	return is_string( $valore ) && preg_match( '/^[aOs]:/', $valore );
}
function maybe_unserialize( $valore ) {
	return is_serialized( $valore ) ? unserialize( $valore ) : $valore;
}
if ( ! defined( 'ARRAY_A' ) ) { define( 'ARRAY_A', 'ARRAY_A' ); }

/* -------------------------------------------------------------------------
 * Il $wpdb finto, programmabile
 * ---------------------------------------------------------------------- */

/**
 * Un `$wpdb` che risponde a quello che gli si dice.
 *
 * Si registra una regola con `regola( 'get_var', 'icl_languages', 3 )`:
 * "se arriva una get_var che contiene icl_languages, rispondi 3". La prima
 * regola che combacia vince, quindi le regole vanno scritte dalla piu'
 * specifica alla piu' generica: e' cosi' che si fa vedere che una query senza
 * il filtro giusto riceve la risposta sbagliata.
 *
 * `SHOW TABLES LIKE` si risponde da solo, guardando __tabelle_esistenti.
 * Una query che non combacia nessuna regola viene registrata in
 * `non_programmate`: la prova finale la vede e diventa rossa (vuol dire che
 * il lettore ha chiesto al database una cosa che non avevamo previsto).
 */
class wpdb_finto_lettori {

	public $prefix         = 'wp_';
	public $ultima_query   = '';
	public $query_fatte    = array();
	public $non_programmate = array();
	private $regole        = array();

	/* Stub: l'escape vero lo fa $wpdb di WordPress; qui basta non far morire la prova. */
	public function esc_like( $t ) { return (string) $t; }

	public function azzera() {
		$this->regole          = array();
		$this->query_fatte     = array();
		$this->non_programmate = array();
		$this->ultima_query    = '';
	}

	/* Come regola(), ma vince sulle regole gia' scritte dal mondo. */
	public function regola_prima( $metodo, $contiene, $risposta ) {
		$this->regola( $metodo, $contiene, $risposta );
		array_unshift( $this->regole, array_pop( $this->regole ) );
	}
	public function regola( $metodo, $contiene, $risposta ) {
		if ( is_string( $contiene ) ) {
			$contiene = array( $contiene );
		}
		$this->regole[] = array(
			'metodo'   => (string) $metodo,
			'contiene' => $contiene,
			'risposta' => $risposta,
		);
	}

	public function prepare( $query, ...$argomenti ) {
		if ( 1 === count( $argomenti ) && is_array( $argomenti[0] ) ) {
			$argomenti = $argomenti[0];
		}
		$pezzi = preg_split( '/(%[sdfi])/', (string) $query, -1, PREG_SPLIT_DELIM_CAPTURE );
		$fuori = '';
		$quale = 0;
		foreach ( $pezzi as $pezzo ) {
			if ( '%s' === $pezzo || '%d' === $pezzo || '%i' === $pezzo || '%f' === $pezzo ) {
				$valore = isset( $argomenti[ $quale ] ) ? $argomenti[ $quale ] : '';
				$quale++;
				if ( '%s' === $pezzo ) {
					$fuori .= "'" . str_replace( "'", "''", (string) $valore ) . "'";
				} elseif ( '%f' === $pezzo ) {
					$fuori .= (string) (float) $valore;
				} else {
					$fuori .= (string) (int) $valore;
				}
				continue;
			}
			$fuori .= $pezzo;
		}
		$this->ultima_query = $fuori;

		return $fuori;
	}

	public function get_var( $query ) {
		$risposta = $this->rispondi( 'get_var', $query );

		return is_array( $risposta ) ? null : $risposta;
	}
	public function get_col( $query ) {
		$risposta = $this->rispondi( 'get_col', $query );

		return is_array( $risposta ) ? $risposta : array();
	}
	public function get_results( $query, $modo = null ) {
		$risposta = $this->rispondi( 'get_results', $query );

		return is_array( $risposta ) ? $risposta : array();
	}
	public function get_row( $query, $modo = null ) {
		$risposta = $this->rispondi( 'get_row', $query );

		return is_array( $risposta ) ? $risposta : null;
	}

	private function rispondi( $metodo, $query ) {
		$query                  = (string) $query;
		$this->query_fatte[]    = $metodo . ' :: ' . $query;

		/* SHOW TABLES LIKE si risponde da solo: e' l'unica cosa che il finto sa
		   del mondo vero. */
		if ( false !== stripos( $query, 'SHOW TABLES LIKE' ) ) {
			$nome = '';
			if ( preg_match( "/'([^']+)'/", $query, $trovato ) ) {
				$nome = $trovato[1];
			} elseif ( preg_match( '/LIKE\s+([a-zA-Z0-9_]+)/i', $query, $trovato ) ) {
				$nome = $trovato[1];
			}
			$senza = $nome;
			if ( '' !== $this->prefix && 0 === strpos( $senza, $this->prefix ) ) {
				$senza = substr( $senza, strlen( $this->prefix ) );
			}

			return in_array( $senza, (array) $GLOBALS['__tabelle_esistenti'], true ) ? $this->prefix . $senza : null;
		}

		foreach ( $this->regole as $regola ) {
			if ( $regola['metodo'] !== $metodo ) {
				continue;
			}
			$combacia = true;
			foreach ( $regola['contiene'] as $pezzo ) {
				if ( false === stripos( $query, (string) $pezzo ) ) {
					$combacia = false;
					break;
				}
			}
			if ( ! $combacia ) {
				continue;
			}
			$risposta = $regola['risposta'];

			return ( $risposta instanceof Closure ) ? $risposta( $query ) : $risposta;
		}

		$this->non_programmate[] = $metodo . ' :: ' . $query;

		return null;
	}
}

$wpdb = new wpdb_finto_lettori();

/* -------------------------------------------------------------------------
 * Le prove: prima lo smistatore da solo, poi i lettori
 * ---------------------------------------------------------------------- */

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
function uguale( $atteso, $avuto, $descrizione ) {
	global $ko;
	if ( $atteso === $avuto ) {
		echo "  ok   $descrizione\n";
		return true;
	}
	echo "  NO   $descrizione\n";
	echo '        atteso: ' . json_encode( $atteso, JSON_UNESCAPED_UNICODE ) . "\n";
	echo '        avuto : ' . json_encode( $avuto, JSON_UNESCAPED_UNICODE ) . "\n";
	$ko++;
	return false;
}

/** Una query fatta al finto contiene quel pezzo? (prova sul TESTO, non sul risultato) */
function query_contiene( $metodo, $pezzo, $descrizione ) {
	global $wpdb, $ko;
	foreach ( $wpdb->query_fatte as $fatta ) {
		if ( 0 === strpos( $fatta, $metodo . ' :: ' ) && false !== strpos( $fatta, $pezzo ) ) {
			echo "  ok   $descrizione\n";
			return true;
		}
	}
	echo "  NO   $descrizione\n";
	echo '        nessuna ' . $metodo . ' contiene ' . $pezzo . "\n";
	foreach ( $wpdb->query_fatte as $fatta ) {
		echo '          - ' . $fatta . "\n";
	}
	$ko++;
	return false;
}

/** Nessuna query non prevista: se il lettore chiede qualcosa che non conosciamo, e' rosso. */
function query_tutte_programmate( $descrizione ) {
	global $wpdb, $ko;
	if ( array() === $wpdb->non_programmate ) {
		echo "  ok   $descrizione\n";
		return true;
	}
	echo "  NO   $descrizione\n";
	foreach ( $wpdb->non_programmate as $non ) {
		echo '          - ' . $non . "\n";
	}
	$ko++;
	return false;
}

/* mee-lang: le lingue (serve a mee_lang_lettori_codice_da_locale) */
require __DIR__ . '/../includes/lingue.php';

/* Lo smistatore da solo. PROVA 17: i lettori NON sono ancora caricati. */
require __DIR__ . '/../includes/lettori.php';

echo "== lo smistatore senza nessun lettore caricato (prova 17) ==\n";
$lettori = mee_lang_lettori();
/* [31/10/2026] Le fonti sono DIECI: WPML, Polylang, TranslatePress, WPGlobus, qTranslate, Sublanguage, Weglot, MultilingualPress, Bogo e Falang. */
ok( is_array( $lettori ) && 10 === count( $lettori ), 'mee_lang_lettori() torna dieci fonti senza morire' );
ok( isset( $lettori['wpml'] ) && isset( $lettori['polylang'] ) && isset( $lettori['translatepress'] ) && isset( $lettori['wpglobus'] ) && isset( $lettori['qtranslatex'] ) && isset( $lettori['sublanguage'] ) && isset( $lettori['weglot'] ) && isset( $lettori['multilingualpress'] ) && isset( $lettori['bogo'] ) && isset( $lettori['falang'] ), 'le fonti includono sublanguage, weglot, multilingualpress, bogo e falang' );
ok( false === $lettori['translatepress']['presente'], 'senza TranslatePress, translatepress non e\' presente (niente fatal)' );
ok( false === $lettori['wpml']['presente'], 'senza il file di WPML, wpml non e\' presente (niente fatal)' );
ok( false === $lettori['polylang']['presente'], 'senza il file di Polylang, polylang non e\' presente' );
uguale( array(), mee_lang_lettori_presenti(), 'nessuna fonte presente: elenco vuoto' );
uguale( array(), mee_lang_lettore_lingue( 'wpml' ), 'lingue di un lettore che non c\'e\': array vuoto' );
uguale( '', mee_lang_lettore_lingua_base( 'wpml' ), 'lingua base di un lettore che non c\'e\': stringa vuota' );
uguale( array(), mee_lang_lettore_gruppi( 'wpml' ), 'gruppi di un lettore che non c\'e\': array vuoto' );
uguale( 0, mee_lang_lettore_quanti_gruppi( 'wpml' ), 'conteggio di un lettore che non c\'e\': zero' );
uguale( array(), mee_lang_lettore_dry_run( 'wpml' ), 'dry-run di un lettore che non c\'e\': array vuoto' );
uguale( array(), mee_lang_import_mappa_lingue( 'wpml' ), 'mappa di un lettore che non c\'e\': array vuoto' );
uguale( array(), mee_lang_lettore_stringhe( 'wpml' ), 'stringhe di un lettore che non c\'e\': array vuoto' );
uguale( 0, mee_lang_lettore_quante_stringhe( 'wpml' ), 'numero di stringhe di un lettore che non c\'e\': zero' );

/* Ora i lettori ci sono. I lettori chiamano mee_lang_import_coppia(), che in
   produzione arriva da import.php: qui la si carica davvero. Il suo guard in
   testa chiede mee_lang_normalizza_codice (pannello.php): la si finge prima,
   con la stessa identica regola, cosi' pannello.php resta fuori (WordPress NON
   si carica in questa prova). */
if ( ! function_exists( 'mee_lang_normalizza_codice' ) ) {
	function mee_lang_normalizza_codice( $codice ) {
		return sanitize_key( (string) $codice );
	}
}
if ( ! function_exists( 'mee_lang_import_coppia' ) ) {
	require __DIR__ . '/../includes/import.php';
}
require __DIR__ . '/../includes/lettori-wpml.php';
require __DIR__ . '/../includes/lettori-polylang.php';

/* -------------------------------------------------------------------------
 * I mondi finti
 * ---------------------------------------------------------------------- */

/** Un mondo nuovo di zecca: niente option, niente post, niente regole. */
function azzera_mondo( $prefisso = 'wp_', $tabelle = array(), $tassonomie = array() ) {
	global $wpdb;
	$GLOBALS['__opzioni']           = array();
	$GLOBALS['__post']              = array();
	$GLOBALS['__tassonomie']        = $tassonomie;
	$GLOBALS['__termini']           = array();
	$GLOBALS['__meta_termini']      = array();
	$GLOBALS['__tabelle_esistenti'] = $tabelle;
	$GLOBALS['__locale']            = 'it_IT';
	$wpdb->prefix                   = $prefisso;
	$wpdb->azzera();
}

/** I membri di un trid, come li restituirebbe il database vero. */
function finto_membri( $query ) {
	if ( ! preg_match( '/WHERE\s+trid\s*=\s*(\d+)/i', (string) $query, $trovato ) ) {
		return array();
	}
	$trid  = (int) $trovato[1];
	$tutti = array(
		42 => array(
			array( 'element_id' => 10, 'language_code' => 'it' ),
			array( 'element_id' => 12, 'language_code' => 'en' ),
		),
		43 => array(
			array( 'element_id' => 20, 'language_code' => 'it' ),
			array( 'element_id' => 999, 'language_code' => 'en' ),
		),
		44 => array(
			array( 'element_id' => 30, 'language_code' => 'it' ),
			array( 'element_id' => 31, 'language_code' => 'en' ),
		),
		45 => array(
			array( 'element_id' => 40, 'language_code' => 'en' ),
			array( 'element_id' => 41, 'language_code' => 'de' ),
		),
		46 => array(
			array( 'element_id' => 50, 'language_code' => 'it' ),
			array( 'element_id' => 70, 'language_code' => 'zz' ),
		),
		47 => array(
			array( 'element_id' => 60, 'language_code' => 'it' ),
		),
	);

	return isset( $tutti[ $trid ] ) ? $tutti[ $trid ] : array();
}

/** I trid, rispettando il LIMIT che il lettore ha scritto nella query. */
function finto_trids( $query ) {
	$tutti = array( 42, 43, 44, 45, 46, 47 );
	if ( preg_match( '/LIMIT\s+(\d+)\s*,\s*(\d+)/i', (string) $query, $trovato ) ) {
		return array_slice( $tutti, (int) $trovato[1], (int) $trovato[2] );
	}

	return $tutti;
}

/** Il mondo WPML pieno: 6 trid, 4 avanzi, 2 gruppi buoni, 2 stringhe tradotte. */
function mondo_wpml() {
	global $wpdb;
	azzera_mondo(
		'wp_',
		array( 'icl_translations', 'icl_languages', 'icl_locale_map', 'icl_strings', 'icl_string_translations' )
	);

	$GLOBALS['__opzioni']['icl_sitepress_settings'] = array(
		'default_language' => 'it',
		'hidden_languages' => array( 'fr' ),
	);
	$GLOBALS['__post'] = array(
		10  => array( 'post_status' => 'publish', 'post_type' => 'post' ),
		12  => array( 'post_status' => 'publish', 'post_type' => 'page' ),
		20  => array( 'post_status' => 'publish', 'post_type' => 'post' ),
		30  => array( 'post_status' => 'publish', 'post_type' => 'post' ),
		31  => array( 'post_status' => 'trash', 'post_type' => 'post' ),
		40  => array( 'post_status' => 'publish', 'post_type' => 'post' ),
		41  => array( 'post_status' => 'publish', 'post_type' => 'post' ),
		50  => array( 'post_status' => 'publish', 'post_type' => 'post' ),
		60  => array( 'post_status' => 'draft', 'post_type' => 'post' ),
		70  => array( 'post_status' => 'publish', 'post_type' => 'post' ),
	);

	$wpdb->regola(
		'get_results',
		'icl_languages',
		array(
			array( 'code' => 'it', 'default_locale' => 'it_IT', 'english_name' => 'Italian', 'active' => 1 ),
			array( 'code' => 'en', 'default_locale' => 'en_US', 'english_name' => 'English', 'active' => 1 ),
			array( 'code' => 'pt-br', 'default_locale' => 'pt_BR', 'english_name' => 'Portuguese (Brazil)', 'active' => 1 ),
			array( 'code' => 'zh-hant', 'default_locale' => 'zh_Hant', 'english_name' => 'Chinese (Traditional)', 'active' => 1 ),
			array( 'code' => 'fr', 'default_locale' => 'fr_FR', 'english_name' => 'French', 'active' => 1 ),
			array( 'code' => 'de', 'default_locale' => 'de_DE', 'english_name' => 'German', 'active' => 0 ),
			array( 'code' => 'zz', 'default_locale' => 'zz_ZZ', 'english_name' => 'Ignota', 'active' => 1 ),
		)
	);
	$wpdb->regola( 'get_results', 'icl_locale_map', array() );
	$wpdb->regola( 'get_col', 'SELECT DISTINCT trid', function ( $query ) { return finto_trids( $query ); } );
	$wpdb->regola( 'get_col', 'SELECT trid FROM', array( 901 ) );
	/* [25/10/2026] Le lingue che hanno davvero pagine: solo queste possono essere "ignote". */
	$GLOBALS['__lingue_con_pagine'] = array( 'en', 'it', 'zz' );
	$wpdb->regola( 'get_col', 'SELECT DISTINCT language_code', function () { return $GLOBALS['__lingue_con_pagine']; } );
	$wpdb->regola( 'get_var', 'COUNT(DISTINCT trid)', 6 );
	$wpdb->regola( 'get_results', array( 'element_type, element_id, language_code', 'WHERE trid =' ), array(
		array( 'element_type' => 'tax_category', 'element_id' => 501, 'language_code' => 'it' ),
		array( 'element_type' => 'tax_category', 'element_id' => 502, 'language_code' => 'en' ),
	) );
	$wpdb->regola( 'get_results', 'WHERE trid =', function ( $query ) { return finto_membri( $query ); } );
	$wpdb->regola( 'get_var', array( 'COUNT(DISTINCT element_id)', "= 'comment'" ), 2 );
	/* Le stringhe: la regola che combacia per prima e' quella con il filtro.
	   Se il lettore dimentica il filtro sullo stato, prende la seconda lista,
	   che contiene anche la stringa non tradotta: la prova diventa rossa. */
	$wpdb->regola(
		'get_results',
		array( 'icl_string_translations', 'status' ),
		array(
			array( 'originale' => 'Aggiungi al carrello', 'lingua_da' => 'it', 'tradotto' => 'In den Warenkorb', 'lingua_a' => 'de' ),
			array( 'originale' => 'Carrello', 'lingua_da' => 'it', 'tradotto' => 'Warenkorb', 'lingua_a' => 'de' ),
		)
	);
	$wpdb->regola(
		'get_results',
		'icl_string_translations',
		array(
			array( 'originale' => 'Aggiungi al carrello', 'lingua_da' => 'it', 'tradotto' => 'In den Warenkorb', 'lingua_a' => 'de' ),
			array( 'originale' => 'Carrello', 'lingua_da' => 'it', 'tradotto' => 'Warenkorb', 'lingua_a' => 'de' ),
			array( 'originale' => 'Non tradotta', 'lingua_da' => 'it', 'tradotto' => 'Nicht uebersetzt', 'lingua_a' => 'de' ),
			array( 'originale' => 'Senza traduzione', 'lingua_da' => 'it', 'tradotto' => '', 'lingua_a' => 'de' ),
			array( 'originale' => 'Lingua ignota', 'lingua_da' => 'it', 'tradotto' => 'Qualcosa', 'lingua_a' => 'zz' ),
		)
	);
	$wpdb->regola(
		'get_var',
		array( 'COUNT(*)', 'icl_string_translations' ),
		2
	);
}

/**
 * I membri del mondo con una lingua ignota: it + zz sullo stesso gruppo.
 *
 * zz c'e' in icl_languages ma il suo locale non lo sappiamo (la mappa lo
 * tiene con stringa vuota), yy invece e' sparito da icl_languages: i due casi
 * sono diversi apposta.
 */
function finto_membri_ignote( $query ) {
	if ( ! preg_match( '/WHERE\s+trid\s*=\s*(\d+)/i', (string) $query, $trovato ) ) {
		return array();
	}
	$tutti = array(
		46 => array(
			array( 'element_id' => 50, 'language_code' => 'it' ),
			array( 'element_id' => 70, 'language_code' => 'zz' ),
		),
		47 => array(
			array( 'element_id' => 999, 'language_code' => 'it' ),
		),
		48 => array(
			array( 'element_id' => 80, 'language_code' => 'yy' ),
			array( 'element_id' => 81, 'language_code' => 'zz' ),
			array( 'element_id' => 82, 'language_code' => 'qq' ),
		),
	);

	return isset( $tutti[ (int) $trovato[1] ] ) ? $tutti[ (int) $trovato[1] ] : array();
}

/**
 * Un mondo WPML minuscolo per le lingue ignote: tre trid.
 *
 * 46 = it + zz (entra, zz e' nella mappa con stringa vuota), 47 = un post che
 * non esiste (avanzo), 48 = zz + yy (avanzo: senza nessuna lingua nostra non
 * c'e' la base). Sta in piedi da solo (non tocca mondo_wpml()) cosi' le prove
 * di prima non cambiano numero per colpa di queste.
 */
function mondo_wpml_ignote() {
	global $wpdb;
	azzera_mondo(
		'wp_',
		array( 'icl_translations', 'icl_languages', 'icl_locale_map' )
	);
	$GLOBALS['__opzioni']['icl_sitepress_settings'] = array( 'default_language' => 'it', 'hidden_languages' => array() );
	$GLOBALS['__post'] = array(
		50  => array( 'post_status' => 'publish', 'post_type' => 'post' ),
		70  => array( 'post_status' => 'publish', 'post_type' => 'post' ),
		80  => array( 'post_status' => 'publish', 'post_type' => 'post' ),
		81  => array( 'post_status' => 'publish', 'post_type' => 'post' ),
		82  => array( 'post_status' => 'publish', 'post_type' => 'post' ),
		999 => null, /* il trid 47 punta a un post che non esiste */
	);
	$wpdb->regola(
		'get_results',
		'icl_languages',
		array(
			array( 'code' => 'it', 'default_locale' => 'it_IT', 'english_name' => 'Italian', 'active' => 1 ),
			array( 'code' => 'zz', 'default_locale' => 'zz_ZZ', 'english_name' => 'Ignota', 'active' => 1 ),
			/* Anche questa e' nella mappa con stringa vuota: il gruppo 48 ha
			   due lingue ignote, quante ne servono per passare la soglia. */
			array( 'code' => 'qq', 'default_locale' => 'qq_QQ', 'english_name' => 'Ignota anche lei', 'active' => 1 ),
		)
	);
	$wpdb->regola( 'get_results', 'icl_locale_map', array() );
	$wpdb->regola( 'get_col', 'SELECT DISTINCT trid', array( 46, 47, 48 ) );
	$wpdb->regola( 'get_var', 'COUNT(DISTINCT trid)', 3 );
	$wpdb->regola( 'get_results', 'WHERE trid =', function ( $query ) { return finto_membri_ignote( $query ); } );
}

/** Il mondo WPML della paginazione: tre gruppi tutti buoni, nessun avanzo. */
function mondo_wpml_paginazione() {
	global $wpdb;
	azzera_mondo(
		'wp_',
		array( 'icl_translations', 'icl_languages', 'icl_locale_map' )
	);
	$GLOBALS['__opzioni']['icl_sitepress_settings'] = array( 'default_language' => 'it' );
	$GLOBALS['__post'] = array(
		10 => array( 'post_status' => 'publish' ),
		11 => array( 'post_status' => 'publish' ),
		20 => array( 'post_status' => 'publish' ),
		21 => array( 'post_status' => 'publish' ),
		30 => array( 'post_status' => 'publish' ),
		31 => array( 'post_status' => 'publish' ),
	);
	$wpdb->regola(
		'get_results',
		'icl_languages',
		array(
			array( 'code' => 'it', 'default_locale' => 'it_IT', 'english_name' => 'Italian', 'active' => 1 ),
			array( 'code' => 'en', 'default_locale' => 'en_US', 'english_name' => 'English', 'active' => 1 ),
		)
	);
	$wpdb->regola( 'get_results', 'icl_locale_map', array() );
	$trids = array( 101, 102, 103 );
	$wpdb->regola(
		'get_col',
		'SELECT DISTINCT trid',
		function ( $query ) use ( $trids ) {
			if ( preg_match( '/LIMIT\s+(\d+)\s*,\s*(\d+)/i', (string) $query, $trovato ) ) {
				return array_slice( $trids, (int) $trovato[1], (int) $trovato[2] );
			}
			return $trids;
		}
	);
	$coppie = array(
		101 => array( array( 'element_id' => 10, 'language_code' => 'it' ), array( 'element_id' => 11, 'language_code' => 'en' ) ),
		102 => array( array( 'element_id' => 20, 'language_code' => 'it' ), array( 'element_id' => 21, 'language_code' => 'en' ) ),
		103 => array( array( 'element_id' => 30, 'language_code' => 'it' ), array( 'element_id' => 31, 'language_code' => 'en' ) ),
	);
	$wpdb->regola(
		'get_results',
		'WHERE trid =',
		function ( $query ) use ( $coppie ) {
			if ( preg_match( '/WHERE\s+trid\s*=\s*(\d+)/i', (string) $query, $trovato ) ) {
				return isset( $coppie[ (int) $trovato[1] ] ) ? $coppie[ (int) $trovato[1] ] : array();
			}
			return array();
		}
	);
}

/** Il mondo Polylang pieno. */
function mondo_polylang() {
	global $wpdb;
	azzera_mondo(
		'wp_',
		array(),
		array( 'language', 'term_language', 'post_translations', 'term_translations' )
	);
	$GLOBALS['__opzioni']['polylang'] = array( 'default_lang' => 'it', 'hide_default' => true );
	$GLOBALS['__post'] = array(
		10  => array( 'post_status' => 'publish', 'post_type' => 'post' ),
		12  => array( 'post_status' => 'publish', 'post_type' => 'page' ),
		20  => array( 'post_status' => 'publish', 'post_type' => 'post' ),
		30  => array( 'post_status' => 'publish', 'post_type' => 'post' ),
		31  => array( 'post_status' => 'trash', 'post_type' => 'post' ),
		40  => array( 'post_status' => 'publish', 'post_type' => 'post' ),
		41  => array( 'post_status' => 'publish', 'post_type' => 'post' ),
	);

	$GLOBALS['__termini']['language'] = array(
		(object) array( 'term_id' => 1, 'term_taxonomy_id' => 11, 'slug' => 'it', 'name' => 'Italiano', 'description' => serialize( array( 'locale' => 'it_IT', 'rtl' => 0 ) ) ),
		(object) array( 'term_id' => 2, 'term_taxonomy_id' => 12, 'slug' => 'en', 'name' => 'English', 'description' => serialize( array( 'locale' => 'en_US' ) ) ),
		(object) array( 'term_id' => 3, 'term_taxonomy_id' => 13, 'slug' => 'br', 'name' => 'Português', 'description' => serialize( array( 'locale' => 'pt_BR' ) ) ),
		(object) array( 'term_id' => 4, 'term_taxonomy_id' => 14, 'slug' => 'zz', 'name' => 'Ignota', 'description' => serialize( array( 'locale' => 'zz_ZZ' ) ) ),
		/* Questa lingua non ha la description: il locale sta nel term meta. */
		(object) array( 'term_id' => 5, 'term_taxonomy_id' => 15, 'slug' => 'de', 'name' => 'Deutsch', 'description' => '' ),
	);
	$GLOBALS['__meta_termini'][5]['_locale'] = 'de_DE';

	$GLOBALS['__termini']['post_translations'] = array(
		(object) array( 'term_id' => 100, 'term_taxonomy_id' => 110, 'slug' => 'pll_100', 'name' => 'pll_100', 'description' => serialize( array( 'it' => 10, 'en' => 12 ) ) ),
		(object) array( 'term_id' => 101, 'term_taxonomy_id' => 111, 'slug' => 'pll_101', 'name' => 'pll_101', 'description' => serialize( array( 'it' => 20, 'en' => 999 ) ) ),
		(object) array( 'term_id' => 102, 'term_taxonomy_id' => 112, 'slug' => 'pll_102', 'name' => 'pll_102', 'description' => 'non-serializzato' ),
		(object) array( 'term_id' => 103, 'term_taxonomy_id' => 113, 'slug' => 'pll_103', 'name' => 'pll_103', 'description' => serialize( array( 'it' => 30, 'en' => 31 ) ) ),
		(object) array( 'term_id' => 104, 'term_taxonomy_id' => 114, 'slug' => 'pll_104', 'name' => 'pll_104', 'description' => serialize( array( 'en' => 40, 'de' => 41 ) ) ),
		(object) array( 'term_id' => 105, 'term_taxonomy_id' => 115, 'slug' => 'pll_105', 'name' => 'pll_105', 'description' => serialize( 'non un array' ) ),
	);
	$GLOBALS['__termini']['term_translations'] = array(
		(object) array( 'term_id' => 200, 'term_taxonomy_id' => 210, 'slug' => 'pll_200', 'name' => 'pll_200', 'description' => serialize( array( 'it' => 55, 'en' => 56 ) ) ),
	);
}

/**
 * Il mondo Polylang con una lingua che non conosciamo: due termini soli.
 *
 * Il termine 300 ha it + zz (zz c'e' fra le lingue di Polylang ma il suo
 * locale non lo sappiamo), il termine 301 ha un post nel cestino: resta un
 * avanzo. Le prove di mondo_polylang() non cambiano numero per colpa di
 * questo mondo: e' a parte apposta.
 */
function mondo_polylang_ignote() {
	global $wpdb;
	azzera_mondo(
		'wp_',
		array(),
		array( 'language', 'post_translations' )
	);
	$GLOBALS['__opzioni']['polylang'] = array( 'default_lang' => 'it' );
	$GLOBALS['__post'] = array(
		10 => array( 'post_status' => 'publish', 'post_type' => 'post' ),
		70 => array( 'post_status' => 'publish', 'post_type' => 'post' ),
		20 => array( 'post_status' => 'publish', 'post_type' => 'post' ),
		21 => array( 'post_status' => 'trash', 'post_type' => 'post' ),
		80 => array( 'post_status' => 'publish', 'post_type' => 'post' ),
		81 => array( 'post_status' => 'publish', 'post_type' => 'post' ),
	);
	$GLOBALS['__termini']['language'] = array(
		(object) array( 'term_id' => 1, 'term_taxonomy_id' => 11, 'slug' => 'it', 'name' => 'Italiano', 'description' => serialize( array( 'locale' => 'it_IT', 'rtl' => 0 ) ) ),
		(object) array( 'term_id' => 2, 'term_taxonomy_id' => 12, 'slug' => 'en', 'name' => 'English', 'description' => serialize( array( 'locale' => 'en_US' ) ) ),
		(object) array( 'term_id' => 9, 'term_taxonomy_id' => 19, 'slug' => 'zz', 'name' => 'Ignota', 'description' => serialize( array( 'locale' => 'zz_ZZ', 'rtl' => 0 ) ) ),
		(object) array( 'term_id' => 10, 'term_taxonomy_id' => 20, 'slug' => 'qq', 'name' => 'Ignota anche lei', 'description' => serialize( array( 'locale' => 'qq_QQ', 'rtl' => 0 ) ) ),
	);
	$GLOBALS['__termini']['post_translations'] = array(
		(object) array( 'term_id' => 300, 'term_taxonomy_id' => 310, 'slug' => 'pll_300', 'name' => 'pll_300', 'description' => serialize( array( 'it' => 10, 'zz' => 70 ) ) ),
		(object) array( 'term_id' => 301, 'term_taxonomy_id' => 311, 'slug' => 'pll_301', 'name' => 'pll_301', 'description' => serialize( array( 'it' => 20, 'en' => 21 ) ) ),
		/* Solo lingue che non conosciamo: senza una lingua nostra la base non
		   c'e' e il gruppo resta un avanzo. */
		(object) array( 'term_id' => 302, 'term_taxonomy_id' => 312, 'slug' => 'pll_302', 'name' => 'pll_302', 'description' => serialize( array( 'zz' => 80, 'qq' => 81 ) ) ),
	);
}

/* =========================================================================
 * WPML
 * ====================================================================== */

echo "== WPML: la presenza (prova 1) ==\n";
azzera_mondo( 'wp_', array() );
ok( false === mee_lang_wpml_presente(), 'senza le tabelle WPML non e\' presente' );
query_contiene( 'get_var', 'SHOW TABLES LIKE', 'si chiede al database se la tabella c\'e\'' );
query_contiene( 'get_var', 'wp_icl_translations', 'si chiede proprio icl_translations, col prefisso di WordPress' );
azzera_mondo( 'wp_', array( 'icl_translations' ) );
ok( false === mee_lang_wpml_presente(), 'con una tabella sola non basta' );
azzera_mondo( 'wp_', array( 'icl_translations', 'icl_languages' ) );
ok( true === mee_lang_wpml_presente(), 'con tutte e due le tabelle WPML c\'e\'' );

echo "== WPML: il prefisso non si scrive a mano ==\n";
azzera_mondo( 'xyz_', array( 'icl_translations', 'icl_languages' ) );
ok( true === mee_lang_wpml_presente(), 'su multisite (prefisso xyz_) WPML si trova lo stesso' );
query_contiene( 'get_var', 'xyz_icl_translations', 'la query usa il prefisso del sito, non wp_' );
query_contiene( 'get_var', 'xyz_icl_languages', 'vale per tutte le tabelle' );

echo "== WPML: le lingue passano dal locale (prove 2 e 3) ==\n";
mondo_wpml();
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'pt-br';
$lingue = mee_lang_wpml_lingue();
ok( isset( $lingue['pt-br'] ), 'pt_BR diventa pt-br' );
ok( ! isset( $lingue['pt'] ), 'pt_BR NON diventa pt (sarebbe un\'altra lingua)' );
uguale( 'pt_BR', isset( $lingue['pt-br']['locale'] ) ? $lingue['pt-br']['locale'] : '', 'il locale intero viene conservato' );
ok( isset( $lingue['it'] ), 'la lingua del sito c\'e\' sempre' );
ok( ! isset( $lingue['en'] ), 'una terza lingua non passa: il Free e\' bilingue' );
ok( ! isset( $lingue['fr'] ), 'la lingua nascosta (hidden_languages) non entra (prova 3)' );
ok( ! isset( $lingue['de'] ), 'la lingua spenta (active = 0) non entra' );
ok( ! isset( $lingue['zz'] ), 'la lingua che non conosciamo non entra' );
query_contiene( 'get_results', 'icl_languages', 'le lingue si leggono da icl_languages' );
query_contiene( 'get_results', 'default_locale', 'si legge default_locale: e\' li\' che vivono pt_BR e zh_Hant' );
query_contiene( 'get_results', 'english_name', 'si legge anche english_name, per il nome da mostrare' );
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'zh-hant';
$lingue = mee_lang_wpml_lingue();
ok( isset( $lingue['zh-hant'] ), 'zh_Hant diventa zh-hant' );
ok( ! isset( $lingue['zh'] ), 'zh_Hant NON diventa zh' );
uguale( 'zh_Hant', isset( $lingue['zh-hant']['locale'] ) ? $lingue['zh-hant']['locale'] : '', 'anche per il cinese tradizionale' );
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = '';
uguale( array( 'zz' ), mee_lang_wpml_codici_ignoti(), 'la lingua che non conosciamo si conta fra le ignorate' );
$GLOBALS['__lingue_con_pagine'] = array( 'en', 'it' );
uguale( array(), mee_lang_wpml_codici_ignoti(), 'una lingua senza pagine non si segnala (Breed: 31 lingue WPML mai usate)' );
$GLOBALS['__lingue_con_pagine'] = array( 'en', 'it', 'zz' );

echo "== WPML: icl_locale_map comanda su default_locale ==\n";
azzera_mondo( 'wp_', array( 'icl_translations', 'icl_languages', 'icl_locale_map' ) );
$GLOBALS['__opzioni']['icl_sitepress_settings'] = array( 'default_language' => 'pt' );
$wpdb->regola( 'get_results', 'icl_languages', array( array( 'code' => 'pt', 'default_locale' => 'pt_PT', 'english_name' => 'Portuguese', 'active' => 1 ) ) );
$wpdb->regola( 'get_results', 'icl_locale_map', array( array( 'code' => 'pt', 'locale' => 'pt_BR' ) ) );
$lingue = mee_lang_wpml_lingue();
ok( isset( $lingue['pt-br'] ), 'icl_locale_map dice che il codice pt e\' pt_BR: si mappa pt-br' );
query_contiene( 'get_results', 'icl_locale_map', 'la tabella dei locale viene letta' );
query_contiene( 'get_results', 'locale', 'si chiede la colonna locale' );
uguale( 'pt-br', mee_lang_wpml_lingua_base(), 'la lingua di default passa dalla stessa mappa' );

echo "== WPML: i gruppi di traduzione (prove 4, 5, 6, 7, 10) ==\n";
mondo_wpml();
$gruppi = mee_lang_wpml_gruppi( 0, 50 );
uguale( 3, count( $gruppi ), 'tre gruppi buoni: i tre avanzi non si restituiscono' );
uguale( 'wpml:trid:42', $gruppi[0]['chiave'], 'la chiave del primo gruppo contiene il trid (prova 7)' );
uguale( 'wpml', $gruppi[0]['fonte'], 'la fonte e\' wpml' );
uguale( 'post', $gruppi[0]['tipo'], 'per ora si importano solo i post' );
uguale( array( 'lingua' => 'it', 'id' => 10 ), $gruppi[0]['base'], 'base sulla lingua di default della fonte' );
uguale(
	array( 'en' => array( 'id' => 12 ), 'it' => array( 'id' => 10 ) ),
	$gruppi[0]['membri'],
	'i membri ci sono tutti e due, nell\'ordine delle lingue di mee-lang'
);
uguale( array(), $gruppi[0]['non_mappati'], 'senza lingue ignote non_mappati e\' un array vuoto, non una chiave assente' );
uguale( 'wpml:trid:45', $gruppi[1]['chiave'], 'il secondo gruppo e\' quello senza la lingua di default' );
uguale( array( 'lingua' => 'en', 'id' => 40 ), $gruppi[1]['base'], 'senza la lingua di default: base sul membro con l\'ID piu\' basso (prova 10)' );
ok( 3 === count( array_unique( array( $gruppi[0]['chiave'], $gruppi[1]['chiave'], $gruppi[2]['chiave'] ) ) ), 'tre gruppi diversi hanno chiavi diverse (prova 7)' );
uguale( 'wpml:trid:46', $gruppi[2]['chiave'], 'il gruppo con it + zz adesso entra: prima si buttava via' );
query_contiene( 'get_results', 'WHERE trid =', 'i membri si leggono per trid' );
query_contiene( 'get_results', 'element_id', 'si legge la colonna element_id: e\' l\'ID del post' );
query_contiene( 'get_results', 'language_code', 'si legge la colonna language_code' );
query_contiene( 'get_results', "LIKE 'post\\_%'", 'element_type: solo i post (post_ + tipo), non i termini' );
query_contiene( 'get_col', 'ORDER BY trid ASC', 'i gruppi si leggono in ordine di trid' );

echo "== WPML: il post deve esistere davvero (prove 5 e 6) ==\n";
$chiavi = array();
foreach ( $gruppi as $gruppo ) {
	$chiavi[] = $gruppo['chiave'];
}
ok( ! in_array( 'wpml:trid:43', $chiavi, true ), 'il gruppo con un post cancellato (999) NON entra (prova 5)' );
ok( ! in_array( 'wpml:trid:44', $chiavi, true ), 'il gruppo con un post nel cestino NON entra (prova 6)' );
ok( in_array( 'wpml:trid:46', $chiavi, true ), 'il gruppo con it + una lingua che non conosciamo adesso entra (era il difetto)' );
ok( ! in_array( 'wpml:trid:47', $chiavi, true ), 'il gruppo con un solo membro non e\' un gruppo' );
uguale( 3, mee_lang_wpml_quanti_orfani(), 'gli avanzi sono tre (erano quattro: il 46 e\' diventato un gruppo vero)' );
uguale( 6, mee_lang_wpml_quanti_post(), 'i post che entrano nell\'import sono sei (erano quattro: il 46 ne porta due, it + zz)' );
uguale( 6, mee_lang_wpml_quanti_gruppi(), 'i gruppi nella fonte sono sei (avanzi compresi)' );
query_contiene( 'get_var', 'COUNT(DISTINCT trid)', 'il numero di gruppi lo conta il database' );
query_tutte_programmate( 'nessuna query fuori previsione sui gruppi' );

echo "== WPML: trucco della paginazione (prove 8 e 9) ==\n";
mondo_wpml_paginazione();
$primi = mee_lang_wpml_gruppi( 0, 2 );
uguale( 2, count( $primi ), 'con quanti = 2 tornano due gruppi (prova 9)' );
uguale( 'wpml:trid:101', $primi[0]['chiave'], 'il primo e\' il primo' );
uguale( 'wpml:trid:102', $primi[1]['chiave'], 'il secondo e\' il secondo' );
query_contiene( 'get_col', 'LIMIT 0, 2', 'il limite lo mette il database, non il PHP' );
$dopo = mee_lang_wpml_gruppi( 1, 2 );
uguale( 2, count( $dopo ), 'saltando il primo ne tornano ancora due' );
uguale( 'wpml:trid:102', $dopo[0]['chiave'], 'il primo gruppo non c\'e\' piu\': si riprende da 102 (prova 8)' );
query_contiene( 'get_col', 'LIMIT 1, 2', 'il salto e\' nella query' );
$ultimo = mee_lang_wpml_gruppi( 2, 50 );
uguale( 1, count( $ultimo ), 'saltandone due resta un gruppo solo' );
uguale( 'wpml:trid:103', $ultimo[0]['chiave'], 'e\' l\'ultimo' );
uguale( array(), mee_lang_wpml_gruppi( 0, 0 ), 'con quanti = 0 non si legge niente (niente query a vuoto)' );

echo "== WPML: le stringhe tradotte (prove 11 e 12) ==\n";
mondo_wpml();
$stringhe = mee_lang_wpml_stringhe( 0, 100 );
uguale( 2, count( $stringhe ), 'solo le due stringhe tradotte entrano' );
uguale(
	array( 'originale' => 'Aggiungi al carrello', 'tradotto' => 'In den Warenkorb', 'lingua_da' => 'it', 'lingua_a' => 'de' ),
	$stringhe[0],
	'originale, tradotto e le due lingue mappate (prova 11)'
);
query_contiene( 'get_results', 'icl_string_translations', 'le traduzioni si leggono da icl_string_translations' );
query_contiene( 'get_results', 'icl_strings', 'gli originali si leggono da icl_strings' );
query_contiene( 'get_results', 's.value', 'la colonna value di icl_strings e\' l\'originale' );
query_contiene( 'get_results', 't.value', 'la colonna value di icl_string_translations e\' il tradotto' );
query_contiene( 'get_results', 'status <> 0', 'le stringhe non tradotte (status 0) si scartano gia\' nel database (prova 12)' );
query_contiene( 'get_results', "t.value <> ''", 'una traduzione vuota non e\' una traduzione (prova 11)' );
query_contiene( 'get_results', "s.value <> ''", 'e nemmeno un originale vuoto' );
query_contiene( 'get_results', 'LIMIT 0, 100', 'le stringhe si leggono a blocchi' );
foreach ( $stringhe as $stringa ) {
	ok( '' !== trim( $stringa['tradotto'] ), 'nessuna stringa vuota e\' passata' );
}
uguale( 2, mee_lang_wpml_quante_stringhe(), 'il numero di stringhe e\' quello che poi si legge' );
query_contiene( 'get_var', 'COUNT(*)', 'il numero lo conta il database' );
query_contiene( 'get_var', 'INNER JOIN', 'il conteggio unisce le due tabelle, come la lettura' );

echo "== WPML: una riga scartata non fa perdere la posizione (beam, 31/10/2026) ==\n";
mondo_wpml();
$GLOBALS['wpdb']->regola_prima(
	'get_results',
	'icl_string_translations',
	array(
		array( 'originale' => 'Prenota', 'lingua_da' => 'it', 'tradotto' => 'Reserve', 'lingua_a' => 'zz' ),
		array( 'originale' => 'Vuota', 'lingua_da' => 'it', 'tradotto' => '', 'lingua_a' => 'de' ),
		array( 'originale' => 'Carrello', 'lingua_da' => 'it', 'tradotto' => 'Warenkorb', 'lingua_a' => 'de' ),
	)
);
$righe = mee_lang_wpml_stringhe( 0, 100 );
uguale( 3, count( $righe ), 'tre righe lette dal database, tre righe restituite: l\'import avanza della posizione giusta' );
uguale( '', $righe[0]['tradotto'], 'la lingua sconosciuta torna vuota, e il motore la scarta' );
uguale( '', $righe[1]['tradotto'], 'la traduzione vuota torna vuota' );
uguale( 'Warenkorb', $righe[2]['tradotto'], 'la riga buona passa intera' );

echo "== WPML: il preventivo (dry-run) ==\n";
mondo_wpml();
$dry = mee_lang_wpml_dry_run();
uguale(
	array( 'lingue', 'base', 'gruppi', 'orfani', 'stringhe', 'termini', 'commenti', 'post', 'ignote', 'ignote_post' ),
	array_keys( $dry ),
	'il preventivo ha tutte le voci del contratto, ignote_post in coda'
);
uguale( 'it', $dry['base'], 'la lingua di default e\' it' );
uguale( 1, count( $dry['lingue'] ), 'senza lingua di traduzione c\'e\' solo la lingua base: il Free e\' a due lingue' );
uguale( 6, $dry['gruppi'], 'sei gruppi nella fonte' );
uguale( 3, $dry['orfani'], 'tre avanzi (erano quattro)' );
uguale( 6, $dry['post'], 'sei post da portare dentro (erano quattro: il 46 ne porta due)' );
uguale( 1, $dry['ignote_post'], 'una pagina sta dietro la lingua che non riconosciamo' );
uguale( 2, $dry['stringhe'], 'due stringhe tradotte' );
uguale( 2, $dry['termini'], 'si contano i termini validi dei gruppi supportati che verranno importati' );
uguale( 2, $dry['commenti'], 'i commenti si contano e basta' );
uguale( array( 'zz' ), $dry['ignote'], 'le lingue che non conosciamo sono dette' );
query_contiene( 'get_col', 'SELECT trid FROM wp_icl_translations', 'si leggono i gruppi solo dalle tassonomie previste' );
query_contiene( 'get_results', 'element_type, element_id, language_code', 'i termini WPML si leggono con element_id term_taxonomy_id' );
query_contiene( 'get_var', "= 'comment'", 'i commenti hanno element_type comment' );
query_tutte_programmate( 'nessuna query fuori previsione nel preventivo' );

echo "== WPML: una tabella che non c'e' non fa esplodere niente ==\n";
azzera_mondo( 'wp_', array( 'icl_translations', 'icl_languages' ) );
ok( true === mee_lang_wpml_presente(), 'le due tabelle base ci sono' );
uguale( array(), mee_lang_wpml_gruppi(), 'senza la tabella delle lingue i gruppi sono vuoti' );
uguale( 0, mee_lang_wpml_quante_stringhe(), 'senza le tabelle delle stringhe il numero e\' zero' );
uguale( array(), mee_lang_wpml_stringhe(), 'e non si legge nessuna stringa' );
$dry = mee_lang_wpml_dry_run();
ok( is_array( $dry ), 'il preventivo si fa lo stesso' );
uguale( 0, $dry['termini'], 'i termini sono zero' );
uguale( 0, $dry['commenti'], 'i commenti sono zero' );

echo "== WPML: quando il database non risponde ==\n";
azzera_mondo( 'wp_', array( 'icl_translations', 'icl_languages', 'icl_locale_map' ) );
$GLOBALS['__opzioni']['icl_sitepress_settings'] = 'non un array';
$wpdb->regola( 'get_results', 'icl_languages', null );
$wpdb->regola( 'get_col', 'SELECT DISTINCT trid', null );
$wpdb->regola( 'get_var', 'COUNT(DISTINCT trid)', null );
uguale( array(), mee_lang_wpml_lingue(), 'lingue illeggibili: array vuoto, non un fatal' );
uguale( '', mee_lang_wpml_lingua_base(), 'senza impostazioni la lingua di default e\' vuota' );
uguale( array(), mee_lang_wpml_gruppi(), 'senza trid non ci sono gruppi' );
uguale( 0, mee_lang_wpml_quanti_gruppi(), 'il conteggio e\' zero' );
uguale( 0, mee_lang_wpml_quanti_orfani(), 'gli avanzi sono zero' );

/* =========================================================================
 * Polylang
 * ====================================================================== */

echo "== Polylang: la presenza (prova 14) ==\n";
azzera_mondo( 'wp_', array(), array( 'language' ) );
ok( false === mee_lang_pll_presente(), 'senza l\'option polylang non e\' presente' );
azzera_mondo( 'wp_', array(), array() );
$GLOBALS['__opzioni']['polylang'] = array( 'default_lang' => 'it' );
ok( false === mee_lang_pll_presente(), 'con l\'option ma senza la tassonomia language non e\' presente' );
azzera_mondo( 'wp_', array(), array( 'language' ) );
$GLOBALS['__opzioni']['polylang'] = array( 'default_lang' => 'it' );
ok( true === mee_lang_pll_presente(), 'con option e tassonomia Polylang c\'e\'' );

echo "== Polylang: le lingue leggono il locale del termine (prova 16) ==\n";
/* Il Free e' bilingue: lingua del sito piu' UNA sola lingua di traduzione.
   Il mondo finto ha cinque lingue: ne passano solo due (prova: 3+ lingue -> 2). */
mondo_polylang();
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'pt-br';
$lingue = mee_lang_pll_lingue();
ok( isset( $lingue['pt-br'] ), 'lo slug br con locale pt_BR diventa pt-br (prova 16)' );
ok( ! isset( $lingue['br'] ), 'lo slug br NON passa cosi\' com\'e\'' );
ok( ! isset( $lingue['pt'] ), 'e nemmeno diventa pt' );
uguale( 'pt_BR', isset( $lingue['pt-br']['locale'] ) ? $lingue['pt-br']['locale'] : '', 'il locale viene conservato' );
ok( isset( $lingue['it'] ), 'la lingua del sito c\'e\' sempre' );
ok( ! isset( $lingue['en'] ), 'una terza lingua non passa: il Free e\' bilingue' );
ok( ! isset( $lingue['zz'] ), 'la lingua che non conosciamo non entra' );

/* Il locale letto dal term meta _locale vale come quello della description:
   stessa prova con il tedesco come lingua di traduzione. */
mondo_polylang();
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'de';
$lingue = mee_lang_pll_lingue();
ok( isset( $lingue['de'] ), 'il locale letto dal term meta _locale vale come quello della description' );
uguale( 'de_DE', isset( $lingue['de']['locale'] ) ? $lingue['de']['locale'] : '', 'il locale del term meta viene conservato' );
uguale( array(), mee_lang_pll_codici_ignoti(), 'le lingue fuori dalla coppia non si guardano piu\' (niente ignorate)' );
uguale( 'it', mee_lang_pll_lingua_base(), 'la lingua di default e\' default_lang mappato' );

echo "== Polylang: i gruppi leggono la description serializzata (prova 15) ==\n";
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'en';
$gruppi = mee_lang_pll_gruppi( 0, 50 );
uguale( 1, count( $gruppi ), 'un gruppo buono: la coppia it + en' );
uguale( 'polylang:term:100', $gruppi[0]['chiave'], 'la chiave dice il termine della fonte' );
uguale( 'polylang', $gruppi[0]['fonte'], 'la fonte e\' polylang' );
uguale( array( 'lingua' => 'it', 'id' => 10 ), $gruppi[0]['base'], 'base sulla lingua di default' );
uguale(
	array( 'en' => array( 'id' => 12 ), 'it' => array( 'id' => 10 ) ),
	$gruppi[0]['membri'],
	'codice => ID letto dalla description serializzata (prova 15)'
);

uguale( 5, mee_lang_pll_quanti_orfani(), 'gli avanzi sono cinque con la coppia it + en' );
uguale( 2, mee_lang_pll_quanti_post(), 'i post da portare dentro sono due (la coppia it + en del gruppo 100)' );
uguale( 6, mee_lang_pll_quanti_gruppi(), 'i gruppi nella fonte sono sei' );
$chiavi = array();
foreach ( $gruppi as $gruppo ) {
	$chiavi[] = $gruppo['chiave'];
}
ok( ! in_array( 'polylang:term:101', $chiavi, true ), 'il gruppo con un post che non esiste non entra' );
ok( ! in_array( 'polylang:term:102', $chiavi, true ), 'la description non serializzata si scarta senza morire (prova 15)' );
ok( ! in_array( 'polylang:term:103', $chiavi, true ), 'il gruppo con un post nel cestino non entra' );
ok( ! in_array( 'polylang:term:105', $chiavi, true ), 'una serializzazione che non e\' un array si scarta senza morire' );

echo "== Polylang: la paginazione ==\n";
mondo_polylang();
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'en';
$primi = mee_lang_pll_gruppi( 0, 1 );
uguale( 1, count( $primi ), 'con quanti = 1 torna un gruppo solo' );
uguale( 'polylang:term:100', $primi[0]['chiave'], 'il primo gruppo e\' il primo termine' );
$saltato = mee_lang_pll_gruppi( 1, 1 );
uguale( array(), $saltato, 'saltando il primo si legge il secondo termine, che e\' un avanzo' );
$dopo = mee_lang_pll_gruppi( 1, 3 );
uguale( array(), $dopo, 'oltre il gruppo buono non c\'e\' altro: la coppia it + en ne fa uno solo' );
uguale( array(), mee_lang_pll_gruppi( 0, 0 ), 'con quanti = 0 non si legge niente' );

echo "== Polylang: niente stringhe, termini e commenti solo contati ==\n";
mondo_polylang();
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'en';
uguale( array(), mee_lang_pll_stringhe(), 'Polylang non ha stringhe in tabella' );
uguale( 0, mee_lang_pll_quante_stringhe(), 'quindi il numero e\' zero' );
uguale( 0, mee_lang_pll_quanti_commenti(), 'Polylang non collega i commenti: zero, non un numero inventato' );
uguale( 2, mee_lang_pll_quanti_termini(), 'i termini di term_translations si contano' );
$dry = mee_lang_pll_dry_run();
uguale(
	array( 'lingue', 'base', 'gruppi', 'orfani', 'stringhe', 'termini', 'commenti', 'post', 'ignote', 'ignote_post' ),
	array_keys( $dry ),
	'il preventivo di Polylang ha la stessa forma di quello di WPML'
);
uguale( 0, $dry['stringhe'], 'senza stringhe' );
uguale( 6, $dry['gruppi'], 'i gruppi nella fonte sono sei' );
uguale( 5, $dry['orfani'], 'cinque avanzi con la coppia it + en' );
uguale( 2, $dry['post'], 'due post da portare dentro con la coppia it + en' );
uguale( 0, $dry['ignote_post'], 'in questo mondo finto non c\'e\' nessuna pagina dietro una lingua ignota' );
uguale( 2, $dry['termini'], 'due termini tradotti, solo contati' );

echo "== Polylang: una tassonomia che non c'e' non fa esplodere niente ==\n";
azzera_mondo( 'wp_', array(), array() );
$GLOBALS['__opzioni']['polylang'] = array( 'default_lang' => 'it' );
uguale( array(), mee_lang_pll_termini_lingua(), 'nessun termine lingua: array vuoto' );
uguale( array(), mee_lang_pll_lingue(), 'nessuna lingua: array vuoto' );
uguale( '', mee_lang_pll_lingua_base(), 'nessuna lingua di default' );
uguale( array(), mee_lang_pll_gruppi(), 'nessun gruppo' );
uguale( 0, mee_lang_pll_quanti_gruppi(), 'nessun gruppo da contare' );
uguale( 0, mee_lang_pll_quanti_orfani(), 'nessun avanzo' );
ok( is_array( mee_lang_pll_dry_run() ), 'il preventivo si fa lo stesso' );

/* =========================================================================
 * Lo smistatore, adesso con i lettori caricati
 * ====================================================================== */

echo "== lo smistatore con i lettori caricati ==\n";
mondo_wpml();
$lettori = mee_lang_lettori();
ok( true === $lettori['wpml']['presente'], 'WPML presente quando le tabelle ci sono' );
ok( false === $lettori['polylang']['presente'], 'Polylang non presente se l\'option non c\'e\'' );
ok( true === $lettori['wpml']['stringhe'], 'WPML ha le stringhe da importare' );
ok( false === $lettori['polylang']['stringhe'], 'Polylang no: usa i file .po' );
uguale( 'WPML', $lettori['wpml']['nome'], 'il nome per il pannello' );
uguale( 'Polylang', $lettori['polylang']['nome'], 'il nome per il pannello' );
uguale( '', $lettori['wpml']['nota'], 'la nota e\' vuota, come da contratto' );
uguale( array( 'wpml' ), mee_lang_lettori_presenti(), 'le fonti presenti' );
uguale( 1, count( mee_lang_lettore_lingue( 'wpml' ) ), 'senza lingua di traduzione passa solo la base, dallo smistatore' );
uguale( 6, mee_lang_lettore_quanti_gruppi( 'wpml' ), 'i gruppi passano dallo smistatore' );
uguale( 3, mee_lang_lettore_orfani( 'wpml' ), 'gli avanzi passano dallo smistatore' );
uguale( 3, count( mee_lang_lettore_gruppi( 'wpml', 0, 50 ) ), 'i gruppi passano dallo smistatore' );
$dry_wpml = mee_lang_lettore_dry_run( 'wpml' );
uguale( 1, isset( $dry_wpml['ignote_post'] ) ? $dry_wpml['ignote_post'] : 'MANCA', 'anche ignote_post passa dallo smistatore' );
uguale( 2, mee_lang_lettore_quante_stringhe( 'wpml' ), 'le stringhe di WPML passano dallo smistatore' );
uguale( 2, count( mee_lang_lettore_stringhe( 'wpml', 0, 100 ) ), 'e si leggono' );
uguale( 'it', mee_lang_lettore_lingua_base( 'wpml' ), 'la lingua base passa dallo smistatore' );
uguale( array(), mee_lang_lettore_stringhe( 'polylang' ), 'Polylang non ha stringhe: array vuoto, non un errore' );
uguale( 0, mee_lang_lettore_quante_stringhe( 'polylang' ), 'zero stringhe per Polylang' );
uguale( array(), mee_lang_lettore_lingue( 'non-esiste' ), 'fonte inventata: array vuoto' );
uguale( array(), mee_lang_lettore_dry_run( 'non-esiste' ), 'fonte inventata: preventivo vuoto' );

mondo_polylang();
$lettori = mee_lang_lettori();
ok( true === $lettori['polylang']['presente'], 'Polylang presente con option e tassonomia' );
ok( false === $lettori['wpml']['presente'], 'WPML non presente se le tabelle non ci sono' );
uguale( array( 'polylang' ), mee_lang_lettori_presenti(), 'solo Polylang e\' presente' );
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'en';
uguale( 1, count( mee_lang_lettore_gruppi( 'polylang', 0, 50 ) ), 'il gruppo di Polylang passa dallo smistatore (coppia it + en)' );
uguale( 5, mee_lang_lettore_orfani( 'polylang' ), 'gli avanzi di Polylang passano dallo smistatore' );

echo "== la mappa delle lingue per il pannello (prova 18) ==\n";
mondo_wpml();
$mappa = mee_lang_import_mappa_lingue( 'wpml' );
uguale( 'pt-br', isset( $mappa['pt-br'] ) ? $mappa['pt-br'] : 'MANCA', 'pt-br mappato bene' );
uguale( 'zh-hant', isset( $mappa['zh-hant'] ) ? $mappa['zh-hant'] : 'MANCA', 'zh-hant mappato bene' );
uguale( 'it', isset( $mappa['it'] ) ? $mappa['it'] : 'MANCA', 'it mappato bene' );
uguale( '', isset( $mappa['zz'] ) ? $mappa['zz'] : 'MANCA', 'la lingua che non conosciamo torna stringa vuota (prova 18)' );
ok( isset( $mappa['fr'] ), 'anche le lingue nascoste sono nella mappa: il pannello decide' );
ok( isset( $mappa['de'] ), 'e anche quelle spente' );
mondo_polylang();
$mappa = mee_lang_import_mappa_lingue( 'polylang' );
uguale( '', isset( $mappa['br'] ) ? $mappa['br'] : '', 'le lingue fuori dalla coppia non sono nella mappa di Polylang' );
ok( isset( $mappa['it'] ), 'nella mappa c\'e\' la lingua del sito' );
uguale( '', isset( $mappa['zz'] ) ? $mappa['zz'] : 'MANCA', 'e le lingue ignote tornano vuote anche qui' );
uguale( array(), mee_lang_import_mappa_lingue( 'non-esiste' ), 'fonte inventata: mappa vuota' );

echo "== la mappa passa dal locale e non dal codice ==\n";
uguale( 'pt-br', mee_lang_lettori_codice_da_locale( 'pt_BR' ), 'pt_BR => pt-br' );
uguale( 'pt-br', mee_lang_lettori_codice_da_locale( 'pt-BR' ), 'anche col trattino invece dell\'underscore' );
uguale( 'pt-pt', mee_lang_lettori_codice_da_locale( 'pt_PT' ), 'pt_PT => pt-pt' );
uguale( 'zh-hant', mee_lang_lettori_codice_da_locale( 'zh_Hant' ), 'zh_Hant => zh-hant' );
uguale( 'zh-hant', mee_lang_lettori_codice_da_locale( 'zh_TW' ), 'zh_TW => zh-hant' );
uguale( 'zh-hans', mee_lang_lettori_codice_da_locale( 'zh_CN' ), 'zh_CN => zh-hans' );
uguale( 'it', mee_lang_lettori_codice_da_locale( 'it_IT' ), 'it_IT => it: la regione non conta' );
uguale( 'de', mee_lang_lettori_codice_da_locale( 'de_DE' ), 'de_DE => de' );
uguale( 'en', mee_lang_lettori_codice_da_locale( 'en_US' ), 'en_US => en' );
uguale( '', mee_lang_lettori_codice_da_locale( 'zz_ZZ' ), 'locale che non conosciamo: stringa vuota, non un\'invenzione' );
uguale( '', mee_lang_lettori_codice_da_locale( '' ), 'locale vuoto: stringa vuota' );

/* =========================================================================
 * LE LINGUE CHE NON RICONOSCIAMO (il difetto del giro 5)
 * ====================================================================== */

echo "== WPML: le lingue che non conosciamo non si buttano piu' via ==\n";
mondo_wpml();
$gruppi = mee_lang_wpml_gruppi( 0, 50 );
$gruppo = array();
foreach ( $gruppi as $uno ) {
	if ( 'wpml:trid:46' === $uno['chiave'] ) {
		$gruppo = $uno;
	}
}
ok( array() !== $gruppo, 'il gruppo con it + zz entra (prima il lettore lo saltava)' );
uguale( array( 'it' => array( 'id' => 50 ) ), $gruppo['membri'], 'i membri mappati sono solo it: la lingua ignota non si inventa' );
uguale( array( 'zz' => array( 'id' => 70 ) ), $gruppo['non_mappati'], 'zz sta in non_mappati con l\'ID del suo post' );
ok( array_key_exists( 'non_mappati', $gruppo ), 'la chiave non_mappati c\'e\' sempre' );
uguale( array( 'lingua' => 'it', 'id' => 50 ), $gruppo['base'], 'la base si sceglie fra i membri mappati, non fra gli ignoti' );
uguale(
	array( 'fonte', 'tipo', 'chiave', 'base', 'membri', 'non_mappati' ),
	array_keys( $gruppo ),
	'il gruppo normalizzato porta la chiave nuova in coda, senza togliere le altre'
);
foreach ( $gruppi as $uno ) {
	ok( isset( $uno['non_mappati'] ) && is_array( $uno['non_mappati'] ), 'ogni gruppo ha non_mappati, anche quando e\' vuoto (' . $uno['chiave'] . ')' );
}
$mappa_wpml = mee_lang_import_mappa_lingue( 'wpml' );
uguale( '', isset( $mappa_wpml['zz'] ) ? $mappa_wpml['zz'] : 'MANCA', 'il codice di non_mappati e\' quello della FONTE: e\' la chiave che il pannello manda (mee_lang_lingua[zz])' );

echo "== WPML: un codice assente dalla mappa non entra mai in non_mappati ==\n";
mondo_wpml();
$letti = mee_lang_wpml_membri( 46, array( 'it' => 'it' ) );
uguale( array(), $letti['non_mappati'], 'zz non e\' nella mappa: si salta come oggi, non si inventa' );
uguale( array( 'it' => array( 'id' => 50 ) ), $letti['membri'], 'e il membro mappato resta al suo posto' );

echo "== WPML: un gruppo solo di lingue ignote resta un orfano ==\n";
mondo_wpml_ignote();
$gruppi = mee_lang_wpml_gruppi( 0, 50 );
$chiavi = array();
foreach ( $gruppi as $uno ) {
	$chiavi[] = $uno['chiave'];
}
ok( ! in_array( 'wpml:trid:48', $chiavi, true ), 'un gruppo SENZA nessuna lingua nostra non si restituisce' );
$membri_48 = mee_lang_wpml_membri( 48, mee_lang_wpml_mappa_lingue() );
uguale( array(), $membri_48['membri'], 'i membri mappati sono zero' );
uguale( array( 'zz' => array( 'id' => 81 ), 'qq' => array( 'id' => 82 ) ), $membri_48['non_mappati'], 'le lingue ignote che stanno nella mappa (zz, qq) ci sono tutte; yy, sparito dalla mappa, si salta' );
uguale( 2, mee_lang_wpml_quanti_orfani(), 'e i gruppi senza lingua nostra si contano fra gli avanzi' );
uguale( 2, mee_lang_wpml_quanti_post(), 'e le loro pagine NON si contano come importabili (solo quelle del 46)' );
$dry = mee_lang_wpml_dry_run();
uguale( 1, $dry['ignote_post'], 'ignote_post conta solo le pagine dei gruppi validi' );

echo "== WPML: ignote_post conta le pagine dietro le lingue ignote ==\n";
mondo_wpml();
$dry = mee_lang_wpml_dry_run();
uguale( 1, $dry['ignote_post'], 'una pagina sta dietro zz (nel mondo finto)' );
uguale( 6, $dry['post'], 'i post da portare sono sei: i quattro di prima piu\' it e zz del gruppo 46' );
uguale( 3, $dry['orfani'], 'gli avanzi sono tre: il 46 non e\' piu\' un avanzo' );
uguale( 'integer', gettype( $dry['ignote_post'] ), 'ignote_post e\' un intero, non una stringa' );

echo "== WPML: la base non cambia per colpa delle lingue ignote ==\n";
mondo_wpml();
$mappa        = mee_lang_wpml_mappa_lingue();
$senza_ignote = mee_lang_wpml_gruppo( 42, $mappa, 'it' );
$con_ignote   = mee_lang_wpml_gruppo( 46, $mappa, 'it' );
uguale( array( 'lingua' => 'it', 'id' => 10 ), $senza_ignote['base'], 'la base di un gruppo senza ignote' );
uguale( array( 'lingua' => 'it', 'id' => 50 ), $con_ignote['base'], 'la base del gruppo con it + zz e\' sempre it' );
uguale( 'it', mee_lang_wpml_lingua_base(), 'e la lingua di default della fonte non e\' cambiata' );

echo "== Polylang: le lingue che non conosciamo non si buttano piu' via ==\n";
mondo_polylang_ignote();
$gruppi = mee_lang_pll_gruppi( 0, 50 );
uguale( 1, count( $gruppi ), 'il gruppo con it + zz entra (prima il lettore lo saltava): l\'altro termine resta un avanzo' );
$gruppo = array();
foreach ( $gruppi as $uno ) {
	if ( 'polylang:term:300' === $uno['chiave'] ) {
		$gruppo = $uno;
	}
}
ok( array() !== $gruppo, 'il termine 300 e\' fra i gruppi restituiti' );
uguale( array( 'it' => array( 'id' => 10 ) ), $gruppo['membri'], 'i membri mappati sono solo it' );
uguale( array( 'zz' => array( 'id' => 70 ) ), $gruppo['non_mappati'], 'zz sta in non_mappati, con la chiave della fonte (lo slug di Polylang)' );
uguale( array( 'lingua' => 'it', 'id' => 10 ), $gruppo['base'], 'la base non cambia per colpa della lingua ignota' );
$dry = mee_lang_pll_dry_run();
uguale( 1, $dry['ignote_post'], 'ignote_post conta la pagina dietro zz' );
uguale( 2, $dry['post'], 'i post da portare sono due: 10 e la pagina zz (il 21 e\' nel cestino)' );
uguale( 2, $dry['orfani'], 'due avanzi: il termine con un post nel cestino e quello di sole lingue ignote' );

echo "== Polylang: un gruppo solo di lingue ignote resta un orfano ==\n";
mondo_polylang_ignote();
$gruppi = mee_lang_pll_gruppi( 0, 50 );
$chiavi = array();
foreach ( $gruppi as $uno ) {
	$chiavi[] = $uno['chiave'];
}
ok( ! in_array( 'polylang:term:302', $chiavi, true ), 'un gruppo SENZA nessuna lingua nostra non si restituisce (Polylang)' );
$termine_302 = $GLOBALS['__termini']['post_translations'][2];
$gruppo      = mee_lang_pll_gruppo( $termine_302, mee_lang_pll_mappa_lingue(), 'it' );
uguale( array(), $gruppo, 'il gruppo tutto ignoto si scarta: senza base non si sa da dove partire' );
uguale( 2, mee_lang_pll_quanti_orfani(), 'si conta fra gli avanzi (il 301 e il 302)' );
uguale( 2, mee_lang_pll_quanti_post(), 'e le sue pagine NON si contano come importabili' );

echo "== Polylang: un codice assente dalla mappa non entra in non_mappati ==\n";
mondo_polylang_ignote();
$coppie = mee_lang_pll_forse_serializzato( mee_lang_pll_campo( $GLOBALS['__termini']['post_translations'][0], 'description' ) );
$prova  = $coppie;
$prova['es'] = 42;
$finte_termini = $GLOBALS['__termini']['post_translations'];
$finte_termini[0] = (object) array(
	'term_id'     => 300,
	'term_taxonomy_id' => 310,
	'slug'        => 'pll_300',
	'name'        => 'pll_300',
	'description' => serialize( $prova ),
);
$GLOBALS['__post'][42] = array( 'post_status' => 'publish', 'post_type' => 'post' );
$gruppo = mee_lang_pll_gruppo( $finte_termini[0], mee_lang_pll_mappa_lingue(), 'it' );
uguale( array( 'zz' => array( 'id' => 70 ) ), $gruppo['non_mappati'], 'la lingua sparita (es) non entra: solo zz, che e\' nella mappa con stringa vuota' );
uguale( array( 'it' => array( 'id' => 10 ) ), $gruppo['membri'], 'e i membri mappati restano quelli veri' );

echo "== REGOLA D'ORO: i lettori non scrivono niente ==\n";
$vietate = array( 'update_option', 'update_post_meta', 'update_metadata', 'delete_post_meta', 'delete_option', 'wp_insert_post', 'wp_update_post', 'wp_delete_post' );
foreach ( array( 'lettori.php', 'lettori-wpml.php', 'lettori-polylang.php' ) as $file ) {
	$trovate = mee_lang_prova_chiamate_che_scrivono( __DIR__ . '/../includes/' . $file, $vietate );
	uguale( array(), $trovate, $file . ' non chiama nessuna funzione che scrive' );
}
ok( true, 'controllate le tre sorgenti con i token del PHP, non a occhio' );

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );

/**
 * Cerca nel sorgente le chiamate che scrivono, guardando i TOKEN del PHP.
 *
 * A occhio non si vede: "update_option" scritto dentro un commento non e' una
 * scrittura, e "$wpdb->update" non si trova con una ricerca di testo. Qui si
 * guardano i token veri, cosi' i commenti non contano e i metodi di $wpdb si'.
 *
 * @param string $percorso File da guardare.
 * @param array  $vietate Nomi delle funzioni vietate.
 * @return array Nomi trovati.
 */
function mee_lang_prova_chiamate_che_scrivono( $percorso, $vietate ) {
	$codice = file_get_contents( $percorso );
	if ( false === $codice ) {
		return array( 'file illeggibile: ' . $percorso );
	}
	$token  = token_get_all( $codice );
	$quanti = count( $token );
	$fuori  = array();
	$metodi = array( 'insert', 'update', 'delete', 'query', 'replace' );

	for ( $i = 0; $i < $quanti; $i++ ) {
		if ( ! is_array( $token[ $i ] ) || T_STRING !== $token[ $i ][0] ) {
			continue;
		}
		$nome = strtolower( $token[ $i ][1] );

		/* Chiamata diretta: nome( */
		$dopo = $i + 1;
		while ( $dopo < $quanti && is_array( $token[ $dopo ] ) && T_WHITESPACE === $token[ $dopo ][0] ) {
			$dopo++;
		}
		$e_chiamata = ( isset( $token[ $dopo ] ) && '(' === $token[ $dopo ] );

		/* Metodo di un oggetto: ->nome( */
		$prima = $i - 1;
		while ( $prima >= 0 && is_array( $token[ $prima ] ) && in_array( $token[ $prima ][0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
			$prima--;
		}
		$e_metodo = ( $prima >= 0 && is_array( $token[ $prima ] ) && T_OBJECT_OPERATOR === $token[ $prima ][0] );

		if ( ! $e_chiamata ) {
			continue;
		}
		if ( in_array( $nome, $vietate, true ) || ( $e_metodo && in_array( $nome, $metodi, true ) ) ) {
			$fuori[] = $nome;
		}
	}

	return array_values( array_unique( $fuori ) );
}
