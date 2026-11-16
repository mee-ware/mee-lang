<?php
/**
 * Arbitro di mee_lang_import_allinea_lingua_sito() (includes/import.php).
 *
 * Il caso vero, misurato il 16/11/2026 su una copia di un sito con WPML:
 * WPML ha come lingua predefinita l'ITALIANO, ma "Lingua del sito" di
 * WordPress (opzione WPLANG) e' vuota, cioe' inglese. Mentre WPML e' acceso
 * get_locale() risponde it_IT; quando si spegne torna en_US e mee-lang crede
 * che l'originale sia inglese. La funzione scrive la lingua del vecchio plugin
 * in WPLANG (e ricorda il valore di prima, per l'annulla), ma il confronto lo
 * fa con l'IMPOSTAZIONE di WordPress, non con get_locale().
 *
 * PHP puro, con un WordPress finto scritto a mano: le scritture si contano.
 */

define( 'ABSPATH', __DIR__ . '/' );

if ( ! defined( 'DAY_IN_SECONDS' ) ) {
	define( 'DAY_IN_SECONDS', 86400 );
}
if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
	define( 'MINUTE_IN_SECONDS', 60 );
}

/* -------------------------------------------------------------------------
 * WordPress finto (solo quello che serve) - con il CONTATORE delle option
 * ---------------------------------------------------------------------- */

$GLOBALS['__opzioni']      = array();
$GLOBALS['__scritture']    = 0;
$GLOBALS['__base_lettore'] = '';
$GLOBALS['__locale']       = 'it_IT';
$GLOBALS['__filtri']       = array();
$GLOBALS['__lingue_installate'] = array();

if ( ! function_exists( 'get_option' ) ) {
	function get_option( $nome, $ripiego = false ) {
		return array_key_exists( $nome, $GLOBALS['__opzioni'] ) ? $GLOBALS['__opzioni'][ $nome ] : $ripiego;
	}
}
if ( ! function_exists( 'update_option' ) ) {
	/*
	 * Imita il nucleo: prima di scrivere, update_option() passa il valore da
	 * sanitize_option(). Per WPLANG il nucleo accetta il locale solo se il
	 * pacchetto lingua e' installato (get_available_languages()); se no
	 * rimette il valore vecchio e non scrive. Un filtro
	 * sanitize_option_WPLANG, se c'e', decide lui. Il finto segue la stessa
	 * strada: senza il filtro it_IT NON entra, come sul WordPress vero.
	 */
	function update_option( $nome, $valore, $autoload = null ) {
		unset( $autoload );
		$vecchio = array_key_exists( $nome, $GLOBALS['__opzioni'] ) ? $GLOBALS['__opzioni'][ $nome ] : false;

		if ( 'WPLANG' === $nome ) {
			if ( ! empty( $GLOBALS['__filtri']['sanitize_option_WPLANG'] ) ) {
				$valore = apply_filters( 'sanitize_option_WPLANG', $valore, $nome, $valore );
			} elseif ( '' !== (string) $valore && ! in_array( $valore, (array) $GLOBALS['__lingue_installate'], true ) ) {
				$valore = $vecchio;
			}
		}

		if ( array_key_exists( $nome, $GLOBALS['__opzioni'] ) && $GLOBALS['__opzioni'][ $nome ] === $valore ) {
			return false;
		}
		$GLOBALS['__opzioni'][ $nome ] = $valore;
		$GLOBALS['__scritture']++;
		return true;
	}
}
if ( ! function_exists( 'delete_option' ) ) {
	function delete_option( $nome ) {
		unset( $GLOBALS['__opzioni'][ $nome ] );
		return true;
	}
}
if ( ! function_exists( 'add_option' ) ) {
	function add_option( $nome, $valore ) {
		if ( array_key_exists( $nome, $GLOBALS['__opzioni'] ) ) {
			return false;
		}
		$GLOBALS['__opzioni'][ $nome ] = $valore;
		return true;
	}
}
if ( ! function_exists( 'get_locale' ) ) {
	function get_locale() {
		return (string) $GLOBALS['__locale'];
	}
}
if ( ! function_exists( 'get_transient' ) ) {
	function get_transient( $chiave ) {
		unset( $chiave );
		return false;
	}
}
if ( ! function_exists( 'set_transient' ) ) {
	function set_transient( $chiave, $valore, $secondi ) {
		unset( $chiave, $valore, $secondi );
		return true;
	}
}
if ( ! function_exists( 'delete_transient' ) ) {
	function delete_transient( $chiave ) {
		unset( $chiave );
		return true;
	}
}
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $gancio, $valore ) {
		$extra = func_get_args();
		$extra = array_slice( $extra, 1 );
		if ( empty( $GLOBALS['__filtri'][ $gancio ] ) ) {
			return $valore;
		}
		$filtri = $GLOBALS['__filtri'][ $gancio ];
		ksort( $filtri );
		foreach ( $filtri as $gruppo ) {
			foreach ( $gruppo as $filtro ) {
				$passa    = array_slice( $extra, 0, (int) $filtro['argomenti'] );
				$valore   = call_user_func_array( $filtro['richiamo'], $passa );
				$extra[0] = $valore;
			}
		}
		return $valore;
	}
}
if ( ! function_exists( 'add_action' ) ) {
	function add_action( $gancio, $richiamo, $priorita = 10, $argomenti = 1 ) {
		unset( $gancio, $richiamo, $priorita, $argomenti );
		return true;
	}
}
if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $gancio, $richiamo, $priorita = 10, $argomenti = 1 ) {
		$GLOBALS['__filtri'][ $gancio ][ (int) $priorita ][] = array(
			'richiamo'  => $richiamo,
			'argomenti' => (int) $argomenti,
		);
		return true;
	}
}
if ( ! function_exists( 'remove_filter' ) ) {
	function remove_filter( $gancio, $richiamo, $priorita = 10 ) {
		$priorita = (int) $priorita;
		if ( empty( $GLOBALS['__filtri'][ $gancio ][ $priorita ] ) ) {
			return false;
		}
		foreach ( $GLOBALS['__filtri'][ $gancio ][ $priorita ] as $chiave => $filtro ) {
			if ( $filtro['richiamo'] === $richiamo ) {
				unset( $GLOBALS['__filtri'][ $gancio ][ $priorita ][ $chiave ] );
				return true;
			}
		}
		return false;
	}
}
if ( ! function_exists( '__' ) ) {
	function __( $testo, $dominio = null ) {
		unset( $dominio );
		return $testo;
	}
}
if ( ! function_exists( '_n' ) ) {
	function _n( $uno, $molti, $numero, $dominio = null ) {
		unset( $dominio );
		return ( 1 === (int) $numero ) ? $uno : $molti;
	}
}
if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $chiave ) {
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $chiave ) );
	}
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $testo ) {
		return trim( preg_replace( '/[\r\n\t]+/', ' ', (string) $testo ) );
	}
}
if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $valore ) {
		return is_string( $valore ) ? stripslashes( $valore ) : $valore;
	}
}

/* -------------------------------------------------------------------------
 * I lettori: FINti e controllabili (le lingue sono quelle vere)
 * ---------------------------------------------------------------------- */

if ( ! function_exists( 'mee_lang_lettore_lingua_base' ) ) {
	function mee_lang_lettore_lingua_base( $fonte ) {
		unset( $fonte );
		return (string) $GLOBALS['__base_lettore'];
	}
}
if ( ! function_exists( 'mee_lang_lettore_gruppi' ) ) {
	function mee_lang_lettore_gruppi( $fonte, $da = 0, $quanti = 50 ) {
		unset( $fonte, $da, $quanti );
		return array();
	}
}
if ( ! function_exists( 'mee_lang_lettore_dry_run' ) ) {
	function mee_lang_lettore_dry_run( $fonte ) {
		return array(
			'fonte'       => $fonte,
			'lingue'      => array( 'it' => 'it' ),
			'base'        => 'it',
			'gruppi'      => 1,
			'post'        => 1,
			'orfani'      => 0,
			'stringhe'    => 0,
			'termini'     => 0,
			'commenti'    => 0,
			'ignote'      => array(),
			'ignote_post' => 0,
		);
	}
}

/* -------------------------------------------------------------------------
 * Il motore (con le lingue vere di lingue.php)
 * ---------------------------------------------------------------------- */

require __DIR__ . '/../includes/lingue.php';
require __DIR__ . '/../includes/import.php';

$ko = 0;
function ok( $cond, $desc ) {
	global $ko;
	if ( $cond ) {
		echo "  ok   $desc\n";
	} else {
		echo "  SBAGLIATO $desc\n";
		$ko++;
	}
}

function prova_pulisci() {
	$GLOBALS['__opzioni']      = array();
	$GLOBALS['__scritture']    = 0;
	$GLOBALS['__base_lettore'] = '';
	$GLOBALS['__locale']       = 'it_IT';
	$GLOBALS['__filtri']       = array();
}

/**
 * Prepara un caso e chiama la funzione, come fa l'avvio dell'import.
 *
 * @param string $base            Lingua predefinita del vecchio plugin.
 * @param string $wplang_iniziale Valore dell'opzione WPLANG prima della funzione.
 * @param string $locale          Cosa risponde get_locale() (con WPML acceso: it_IT).
 * @return array array( 'wplang' => ..., 'prima' => ..., 'scritture' => ... ).
 */
function prova_allinea( $base, $wplang_iniziale, $locale = 'it_IT' ) {
	prova_pulisci();
	$GLOBALS['__base_lettore']     = (string) $base;
	$GLOBALS['__locale']           = (string) $locale;
	$GLOBALS['__opzioni']['WPLANG'] = (string) $wplang_iniziale;

	$prima_scritture = $GLOBALS['__scritture'];
	mee_lang_import_allinea_lingua_sito( 'imp_test', 'wpml' );

	return array(
		'wplang'    => get_option( 'WPLANG', '' ),
		'prima'     => get_option( 'mee_lang_import_opzioni_prima', array() ),
		'scritture' => $GLOBALS['__scritture'] - $prima_scritture,
	);
}

/* --- (a) base it con WPML acceso (get_locale it_IT) e WPLANG vuoto:
       si scrive it_IT e si ricorda il vuoto --------------------------------- */
$r = prova_allinea( 'it', '', 'it_IT' );
ok( 'it_IT' === $r['wplang'], '(a) base it, WPML acceso (get_locale it_IT) e WPLANG vuoto: WPLANG diventa it_IT' );
ok( isset( $r['prima']['imp_test']['WPLANG'] ) && '' === $r['prima']['imp_test']['WPLANG'], '(a) il valore di prima (vuoto) e ricordato per l annulla' );
ok( 3 === $r['scritture'], '(a) tre scritture: il ricordo, WPLANG e l avviso' );

/* --- (b) base uguale alla lingua impostata (WPLANG vuoto = en): niente --- */
$r = prova_allinea( 'en', '', 'it_IT' );
ok( '' === $r['wplang'], '(b) base uguale alla lingua impostata (inglese di serie): WPLANG resta vuoto' );
ok( 0 === $r['scritture'], '(b) base uguale alla lingua impostata: nessuna scrittura' );
ok( array() === $r['prima'], '(b) base uguale alla lingua impostata: niente da ricordare' );

/* --- (c) base vuota: nessuna scrittura ----------------------------------- */
$r = prova_allinea( '', '', 'it_IT' );
ok( '' === $r['wplang'], '(c) base vuota: WPLANG resta vuoto' );
ok( 0 === $r['scritture'], '(c) base vuota: nessuna scrittura' );

/* --- (d) base sconosciuta: nessuna scrittura ---------------------------- */
$r = prova_allinea( 'xx', '', 'it_IT' );
ok( '' === $r['wplang'], '(d) base sconosciuta: WPLANG resta vuoto' );
ok( 0 === $r['scritture'], '(d) base sconosciuta: nessuna scrittura' );

/* --- (e) annulla: WPLANG torna al valore di prima (vuoto) ---------------- */
prova_pulisci();
$GLOBALS['__base_lettore']      = 'it';
$GLOBALS['__locale']            = 'it_IT';
$GLOBALS['__opzioni']['WPLANG'] = '';
mee_lang_import_allinea_lingua_sito( 'imp_test', 'wpml' );
mee_lang_import_annulla( 'imp_test' );
$prima_dopo = get_option( 'mee_lang_import_opzioni_prima', array() );
ok( '' === get_option( 'WPLANG', '' ), '(e) annulla: WPLANG torna al valore di prima (vuoto)' );
ok( ! isset( $prima_dopo['imp_test'] ), '(e) annulla: il ricordo del lavoro sparisce' );

/* --- (f) base en e sito it: WPLANG diventa vuoto (inglese di serie) ------ */
$r = prova_allinea( 'en', 'it_IT', 'it_IT' );
ok( '' === $r['wplang'], '(f) base en e sito it: WPLANG diventa vuoto (inglese di serie)' );
ok( isset( $r['prima']['imp_test']['WPLANG'] ) && 'it_IT' === $r['prima']['imp_test']['WPLANG'], '(f) il valore di prima (it_IT) e ricordato' );

/* --- (g) la chiamata e dentro l avvio: senza, WPLANG resterebbe vuoto ---- */
prova_pulisci();
$GLOBALS['__base_lettore']      = 'it';
$GLOBALS['__locale']            = 'it_IT';
$GLOBALS['__opzioni']['WPLANG'] = '';
$lavoro = mee_lang_import_avvia( 'wpml', 25, array() );
$id     = is_array( $lavoro ) && ! empty( $lavoro['id'] ) ? (string) $lavoro['id'] : '';
ok( '' !== $id, '(g) l avvio crea il lavoro' );
ok( 'it_IT' === get_option( 'WPLANG', '' ), '(g) l avvio allinea WPLANG alla lingua del vecchio plugin' );
$prima = get_option( 'mee_lang_import_opzioni_prima', array() );
ok( '' !== $id && isset( $prima[ $id ]['WPLANG'] ) && '' === $prima[ $id ]['WPLANG'], '(g) l avvio ricorda il WPLANG di prima per l annulla' );

/* --- (h) WPLANG gia' it_IT e base it: nessuna scrittura ------------------ */
$r = prova_allinea( 'it', 'it_IT', 'it_IT' );
ok( 'it_IT' === $r['wplang'], '(h) WPLANG gia it_IT e base it: WPLANG resta it_IT' );
ok( 0 === $r['scritture'], '(h) WPLANG gia it_IT e base it: nessuna scrittura' );
ok( array() === $r['prima'], '(h) WPLANG gia it_IT e base it: niente da ricordare' );

/* --- (i) WPLANG fissato in wp-config: non si puo' cambiare, non si scrive - */
define( 'WPLANG', 'en_US' );
$r = prova_allinea( 'it', '', 'it_IT' );
ok( '' === $r['wplang'], '(i) WPLANG fissato in wp-config: l opzione non si tocca' );
ok( 0 === $r['scritture'], '(i) WPLANG fissato in wp-config: nessuna scrittura' );

echo "\n" . ( 0 === $ko ? "TUTTO VERDE\n" : "$ko prove SBAGLIATE\n" );
exit( 0 === $ko ? 0 : 1 );

/* --- (j) dopo la scrittura l'opzione dell'avviso esiste con locale e prima --- */
$r = prova_allinea( 'it', '', 'it_IT' );
$avviso = get_option( 'mee_lang_import_avviso_lingua', false );
ok( is_array( $avviso ), '(j) dopo la scrittura l avviso esiste' );
ok( is_array( $avviso ) && 'imp_test' === $avviso['id'], '(j) avviso: id del lavoro' );
ok( is_array( $avviso ) && 'it' === $avviso['lingua'], '(j) avviso: lingua base' );
ok( is_array( $avviso ) && 'it_IT' === $avviso['locale'], '(j) avviso: locale' );
ok( is_array( $avviso ) && '' === $avviso['prima'], '(j) avviso: valore di prima (vuoto)' );

/* --- (k) senza scrittura l'opzione dell'avviso non esiste ------------------ */
$r = prova_allinea( 'en', '', 'it_IT' );
$avviso = get_option( 'mee_lang_import_avviso_lingua', false );
ok( false === $avviso, '(k) senza scrittura l avviso non esiste' );
prova_pulisci();
$GLOBALS['__opzioni']['mee_lang_import_avviso_lingua'] = array( 'id' => 'vecchio' );
$r = prova_allinea( 'it', 'it_IT', 'it_IT' );
$avviso = get_option( 'mee_lang_import_avviso_lingua', false );
ok( is_array( $avviso ) && 'vecchio' === $avviso['id'], '(k) senza scrittura l avviso non viene toccato' );

/* --- (l) dopo l'annulla l'opzione dell'avviso non esiste ------------------- */
prova_pulisci();
$GLOBALS['__base_lettore']      = 'it';
$GLOBALS['__locale']            = 'it_IT';
$GLOBALS['__opzioni']['WPLANG'] = '';
mee_lang_import_allinea_lingua_sito( 'imp_test', 'wpml' );
ok( is_array( get_option( 'mee_lang_import_avviso_lingua', false ) ), '(l) prima dell annulla l avviso esiste' );
mee_lang_import_annulla( 'imp_test' );
ok( false === get_option( 'mee_lang_import_avviso_lingua', false ), '(l) dopo l annulla l avviso non esiste' );

/* --- (m) la frase di fine contiene il nome quando l'avviso esiste ---------- */
prova_pulisci();
$GLOBALS['__opzioni']['mee_lang_import_avviso_lingua'] = array(
	'id'     => 'imp_test',
	'lingua' => 'it',
	'locale' => 'it_IT',
	'prima'  => '',
);
$frase_con = mee_lang_import_frase_stato(
	array(
		'id' => 'imp_test',
		'stato' => 'finito',
		'fase' => 'fine',
		'totale' => 1,
		'fatti' => 1,
		'adottati' => 1,
		'falliti' => 0,
		'stringhe_salvate' => 0,
		'copie_fatte' => 0,
	)
);
$nome_it = function_exists( 'mee_lang_nome_nativo' ) ? mee_lang_nome_nativo( 'it' ) : 'it';
ok( false !== strpos( $frase_con, $nome_it ), '(m) frase di fine contiene il nome della lingua quando l avviso esiste' );
ok( false !== strpos( $frase_con, 'stays exactly as it was' ), '(m) frase di fine contiene l avviso quando esiste' );

prova_pulisci();
$frase_senza = mee_lang_import_frase_stato(
	array(
		'id' => 'imp_test',
		'stato' => 'finito',
		'fase' => 'fine',
		'totale' => 1,
		'fatti' => 1,
		'adottati' => 1,
		'falliti' => 0,
		'stringhe_salvate' => 0,
		'copie_fatte' => 0,
	)
);
ok( false === strpos( $frase_senza, 'stays exactly as it was' ), '(m) frase di fine senza avviso non contiene l avviso' );
ok( false === strpos( $frase_senza, $nome_it ), '(m) frase di fine senza avviso non contiene il nome della lingua' );
