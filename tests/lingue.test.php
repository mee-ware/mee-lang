<?php
/**
 * Arbitro per l'elenco lingue di mee-lang. PHP puro con le poche funzioni di
 * WordPress che servono, come le prove di mee-table: la prova si deve poter
 * lanciare senza WordPress.
 *
 * Regola: la lingua del sito c'e' SEMPRE ed e' la prima; una lingua scelta
 * dal cliente ma non in elenco non entra; un locale regionale diventa
 * "pt-br" e non "pt_BR".
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['__opzioni'] = array();
$GLOBALS['__locale']  = 'it_IT';

if ( ! function_exists( 'get_option' ) ) { function get_option( $n, $d = false ) { return $GLOBALS['__opzioni'][ $n ] ?? $d; } }
if ( ! function_exists( 'get_locale' ) ) { function get_locale() { return $GLOBALS['__locale']; } }
if ( ! function_exists( 'apply_filters' ) ) { function apply_filters( $t, $v ) { return $v; } }

require __DIR__ . '/../includes/lingue.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

/* --- lingua del sito --- */
ok( mee_lang_lingua_del_sito() === 'it', 'it_IT diventa it' );
$GLOBALS['__locale'] = 'pt_BR';
ok( mee_lang_lingua_del_sito() === 'pt-br', 'pt_BR diventa pt-br (minuscolo, trattino)' );
$GLOBALS['__locale'] = 'de_DE';
ok( mee_lang_lingua_del_sito() === 'de', 'de_DE diventa de' );
$GLOBALS['__locale'] = 'it_IT';

/* --- elenco --- */
$disp = mee_lang_lingue_disponibili();
ok( isset( $disp['it'], $disp['en'], $disp['de'] ), 'l\'elenco contiene it, en, de' );
ok( count( $disp ) >= 30, 'l\'elenco ha almeno 30 lingue' );

/* --- lingua del sito e lingua di traduzione (a due lingue, niente elenco) --- */
// Il modello e' di due lingue: la lingua del sito e UNA lingua di traduzione (opzione mee_lang_lingua_traduzione).
ok( mee_lang_lingua_traduzione() === '', 'senza scelte: nessuna lingua di traduzione' );

$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'en';
ok( mee_lang_lingua_del_sito() === 'it' && mee_lang_lingua_traduzione() === 'en', 'con en impostata: sito it, traduzione en' );

$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'it';
ok( mee_lang_lingua_traduzione() === '', 'se la traduzione e\' uguale al sito, non c\'e\' una seconda lingua' );

$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'xx';
ok( mee_lang_lingua_traduzione() === '', 'una lingua inventata (xx) non entra' );

$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'EN';
ok( mee_lang_lingua_traduzione() === 'en', 'il codice scritto in maiuscolo vale lo stesso' );

/* --- nomi nativi --- */
ok( mee_lang_nome_nativo( 'de' ) === 'Deutsch', 'il tedesco si chiama Deutsch, non German' );
ok( mee_lang_nome_nativo( 'it' ) === 'Italiano', 'l\'italiano si chiama Italiano' );
ok( mee_lang_nome_nativo( 'xx' ) === 'xx', 'una lingua senza nome torna il codice, non un errore' );
ok( mee_lang_nome_nativo( 'pt-br' ) === 'Português', 'una variante regionale usa il nome della lingua madre' );

/* --- lingue base (locale WordPress) --- */
$base = mee_lang_lingue_base();
ok( ( $base['de'] ?? '' ) === 'de_DE', 'de ha il locale de_DE' );
ok( ( $base['it'] ?? '' ) === 'it_IT', 'it ha il locale it_IT' );
ok( count( $base ) >= 30, 'la tabella dei locali copre l\'elenco' );

/* Ogni lingua dell'elenco deve avere un locale: se no un .po non si carica. */
$senza_locale = array_diff( array_keys( $disp ), array_keys( $base ) );
ok( array() === $senza_locale, 'ogni lingua dell\'elenco ha il suo locale (' . implode( ',', $senza_locale ) . ')' );

/* Ogni lingua dell'elenco deve avere un nome nativo: se no il selettore mostra il codice. */
$senza_nome = array();
foreach ( array_keys( $disp ) as $codice ) {
	if ( mee_lang_nome_nativo( $codice ) === $codice ) { $senza_nome[] = $codice; }
}
ok( array() === $senza_nome, 'ogni lingua dell\'elenco ha il nome nativo (' . implode( ',', $senza_nome ) . ')' );

/* [30/10/2026] La lingua del SITO non cambia quando WordPress cambia il locale per la pagina
   (switch_to_locale): prima, con il pacchetto tedesco installato, sotto /de/ il sito diventava
   "tedesco", la richiesta non trovava piu' la pagina e /de/shop/ usciva come blog (Playground). */
$GLOBALS['__locale'] = 'de_DE';
$GLOBALS['__opzioni']['WPLANG'] = 'it_IT';
$GLOBALS['__cambiato'] = true;
if ( ! function_exists( 'is_locale_switched' ) ) { function is_locale_switched() { return (bool) $GLOBALS['__cambiato']; } }
ok( mee_lang_lingua_del_sito() === 'it', 'a locale cambiato per la pagina la lingua del sito resta quella di WPLANG (it)' );
$GLOBALS['__cambiato'] = false;
ok( mee_lang_lingua_del_sito() === 'de', 'a locale non cambiato vale get_locale() com\'e\'' );
$GLOBALS['__cambiato'] = true;
$GLOBALS['__opzioni']['WPLANG'] = '';
ok( mee_lang_lingua_del_sito() === 'en', 'WPLANG vuoto = inglese, come fa WordPress' );

/* [17/11/2026] Costante vecchia nl_NL in wp-config + opzione vuota (inglese): vince l'opzione, come WordPress. */
define( 'WPLANG', 'nl_NL' );
$GLOBALS['__opzioni']['WPLANG'] = '';
ok( mee_lang_lingua_del_sito() === 'en', 'costante nl_NL con opzione vuota: la lingua del sito e inglese' );
unset( $GLOBALS['__opzioni']['WPLANG'] );
ok( mee_lang_lingua_del_sito() === 'nl', 'costante nl_NL senza opzione: la lingua del sito e olandese' );

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
