<?php
/**
 * Arbitro delle BOZZE TRADOTTE (includes/bozze.php).
 *
 * [28/10/2026] Ordine del titolare: dopo una traduzione di massa non si pubblica a mano una
 * pagina alla volta, ma mee-lang non pubblica MAI niente da solo. Qui si prova:
 *  - il giudizio «pulita» / «da guardare» (col motore vero di sospetto.php);
 *  - che «Pubblicala subito» valga solo se l'utente l'ha scelto (di serie: bozza);
 *  - che la funzione che pubblica rifiuti chi non ha il permesso e quello che non e' una copia in bozza;
 *  - che i fili siano collegati (Impostazioni, coda, editor, caricamento).
 *
 * PHP puro col WordPress finto, come sospetto.test.php. Senza bozze.php la prova e' ROSSA.
 */

define( 'ABSPATH', __DIR__ . '/' );

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

$GLOBALS['__opzioni']  = array();
$GLOBALS['__post']     = array();   /* id => array( status, lingua ) */
$GLOBALS['__puo']      = true;
$GLOBALS['__aggiornati'] = array();

function add_action( $g, $c, $p = 10, $a = 1 ) { return true; }
function add_filter( $g, $c, $p = 10, $a = 1 ) { return true; }
function apply_filters( $g, $v ) { return $v; }
function __( $t, $d = null ) { return $t; }
function get_option( $n, $r = false ) { return array_key_exists( $n, $GLOBALS['__opzioni'] ) ? $GLOBALS['__opzioni'][ $n ] : $r; }
function wp_strip_all_tags( $t ) { return strip_tags( $t ); }
function is_wp_error( $x ) { return false; }
function current_user_can( $cap, $id = 0 ) { return $GLOBALS['__puo']; }
function get_post( $id ) {
	return isset( $GLOBALS['__post'][ $id ] ) ? (object) array( 'ID' => $id, 'post_status' => $GLOBALS['__post'][ $id ][0] ) : null;
}
function wp_update_post( $dati, $err = false ) {
	$GLOBALS['__aggiornati'][] = $dati;
	$GLOBALS['__post'][ $dati['ID'] ][0] = $dati['post_status'];
	return $dati['ID'];
}
function mee_lang_lingua_del_post( $id ) { return isset( $GLOBALS['__post'][ $id ] ) ? $GLOBALS['__post'][ $id ][1] : ''; }
function mee_lang_lingua_del_sito() { return 'it'; }
/* WordPress: wp_nonce_url() restituisce l'indirizzo GIA' con &amp; (passa da esc_html). */
function admin_url( $p = '' ) { return 'https://sito.test/wp-admin/' . $p; }
function add_query_arg( $args, $url ) { return $url . '?' . http_build_query( $args, '', '&' ); }
function wp_nonce_url( $url, $azione ) { return str_replace( '&', '&amp;', $url . '&_wpnonce=NONCE' ); }
function esc_url( $u ) { return str_replace( '&amp;', '&#038;', str_replace( '&', '&amp;', str_replace( '&amp;', '&', (string) $u ) ) ); }
function esc_html__( $t, $d = null ) { return $t; }
function wp_specialchars_decode( $s, $q = ENT_NOQUOTES ) { return htmlspecialchars_decode( (string) $s, $q ); }

require_once __DIR__ . '/../includes/segmenti.php';
require_once __DIR__ . '/../includes/sospetto.php';
$file_bozze = __DIR__ . '/../includes/bozze.php';
ok( is_readable( $file_bozze ), 'includes/bozze.php esiste' );
if ( ! is_readable( $file_bozze ) ) {
	echo "1 prove ROSSE: manca includes/bozze.php\n";
	exit( 1 );
}
require_once $file_bozze;

/* --- 1. Il giudizio ---------------------------------------------------- */
$it = 'Il gatto non e molto simpatico, ma questo libro e per te e per la tua famiglia';
$en = 'The cat is not very nice, but this book is for you and for your family';
ok( 'pulita' === mee_lang_bozze_giudica( array( array( 'sorgente' => $it, 'tradotto' => $en ) ), 'it', 'en' ), 'una traduzione fatta bene e\' pulita' );
ok( 'da_guardare' === mee_lang_bozze_giudica( array( array( 'sorgente' => $it, 'tradotto' => $it ) ), 'it', 'en' ), 'un blocco rimasto uguale all\'originale e\' da guardare' );
ok( 'da_guardare' === mee_lang_bozze_giudica( array( array( 'sorgente' => $it, 'tradotto' => '' ) ), 'it', 'en' ), 'un blocco mancante e\' da guardare' );
ok( 'da_guardare' === mee_lang_bozze_giudica( array( array( 'sorgente' => $it, 'tradotto' => $en ), array( 'sorgente' => $it . ' ancora', 'tradotto' => 'Il gatto non e molto simpatico, ma questo libro e per te e per la tua famiglia, davvero' ) ), 'it', 'en' ), 'basta UN blocco ancora in italiano per essere da guardare' );
ok( 'pulita' === mee_lang_bozze_giudica( array( array( 'sorgente' => '2026', 'tradotto' => '2026' ), array( 'sorgente' => $it, 'tradotto' => $en ) ), 'it', 'en' ), 'un numero uguale in ogni lingua non accusa nessuno' );
ok( 'pulita' === mee_lang_bozze_giudica( array(), 'it', 'en' ), 'una pagina senza blocchi non e\' da guardare' );

/* --- 2. «Subito» solo se l'ha scelto l'utente ---------------------------- */
ok( 'bozza' === mee_lang_quando_pronta(), 'di serie la copia resta in bozza' );
$GLOBALS['__opzioni']['mee_lang_quando_pronta'] = 'qualcosa';
ok( 'bozza' === mee_lang_quando_pronta(), 'un valore storto vale bozza' );
$GLOBALS['__opzioni']['mee_lang_quando_pronta'] = 'subito';
ok( 'subito' === mee_lang_quando_pronta(), 'se l\'utente sceglie «subito», vale subito' );

/* --- 3. La funzione che pubblica ---------------------------------------- */
$GLOBALS['__post'] = array(
	10 => array( 'draft', 'en' ),
	11 => array( 'draft', 'it' ),      /* l'originale (lingua del sito) */
	12 => array( 'publish', 'en' ),    /* gia' pubblicata */
	13 => array( 'draft', '' ),        /* non e' passata da mee-lang */
);
$GLOBALS['__puo'] = false;
ok( false === mee_lang_bozze_pubblica( 10 ) && 'draft' === $GLOBALS['__post'][10][0], 'senza permesso non pubblica' );
$GLOBALS['__puo'] = true;
ok( false === mee_lang_bozze_pubblica( 11 ) && 'draft' === $GLOBALS['__post'][11][0], 'l\'originale in bozza non si tocca' );
ok( false === mee_lang_bozze_pubblica( 13 ) && 'draft' === $GLOBALS['__post'][13][0], 'una pagina fuori da mee-lang non si tocca' );
ok( false === mee_lang_bozze_pubblica( 12 ), 'una copia gia\' pubblicata non si ripubblica' );
ok( 0 === count( $GLOBALS['__aggiornati'] ), 'nessuna scrittura nei casi rifiutati' );
ok( true === mee_lang_bozze_pubblica( 10 ) && 'publish' === $GLOBALS['__post'][10][0], 'una copia in bozza, con il permesso, si pubblica' );

/* dopo la traduzione: dipende dalla scelta */
$GLOBALS['__post'][10][0] = 'draft';
$GLOBALS['__opzioni']['mee_lang_quando_pronta'] = 'bozza';
ok( false === mee_lang_bozze_dopo_traduzione( 10 ) && 'draft' === $GLOBALS['__post'][10][0], 'con «bozza» la copia appena tradotta resta bozza' );
$GLOBALS['__opzioni']['mee_lang_quando_pronta'] = 'subito';
ok( true === mee_lang_bozze_dopo_traduzione( 10 ) && 'publish' === $GLOBALS['__post'][10][0], 'con «subito» la copia appena tradotta va online' );

/* --- 3b. La voce del menu Opzioni dell'editor ----------------------------- */
/* [30/10/2026] Il clic apriva admin-post.php?action=...&amp;post=11&amp;_wpnonce=... con le &amp;
   LETTERALI (il JavaScript fa window.location.href): il gancio non trovava il post e la bozza
   restava bozza. Visto nell'editor a blocchi su Playground. */
$GLOBALS['__post'][10][0] = 'draft';
$_GET['post'] = '10';
$voce = mee_lang_bozze_voce_editor();
ok( ! empty( $voce['url'] ) && false === strpos( $voce['url'], '&amp;' ), 'l\'indirizzo per il JavaScript non ha &amp; letterali' );
ok( false !== strpos( (string) ( $voce['url'] ?? '' ), '&post=10&_wpnonce=NONCE' ), 'porta il post e il gettone come parametri veri' );
ok( false !== strpos( mee_lang_bozze_bottone_avanti( 10 ), 'action=mee_lang_bozze_avanti&#038;post=10' ), 'il tasto nella barra (HTML) resta com\'era: nell\'attributo href le & sono entita\' (esc_url)' );

/* --- 4. I fili collegati ------------------------------------------------ */
$radice  = dirname( __DIR__ );
$leggi   = function ( $f ) use ( $radice ) { return (string) file_get_contents( $radice . '/' . $f ); };
$pannello = $leggi( 'includes/pannello.php' );
ok( false !== strpos( $pannello, 'name="mee_lang_quando_pronta"' ) && false !== strpos( $pannello, 'Keep the page as a draft' ) && false !== strpos( $pannello, 'Publish the page right away' ), 'le Impostazioni hanno la scelta «Quando la traduzione dell\'AI e\' pronta»' );
ok( false !== strpos( $pannello, "update_option( 'mee_lang_quando_pronta'" ) && false !== strpos( $pannello, "'subito' === sanitize_key( wp_unslash( \$_POST['mee_lang_quando_pronta'] )" ), 'il salvataggio scrive «subito» solo se arriva «subito»' );
ok( false !== strpos( $pannello, 'mee_lang_bozze_vista()' ), 'la scheda Traduci mostra le bozze' );
ok( false !== strpos( $leggi( 'includes/coda.php' ), 'mee_lang_bozze_dopo_traduzione( $copia_id )' ), 'la coda chiede a bozze.php cosa fare dopo aver tradotto' );
ok( false !== strpos( $leggi( 'includes/admin-colonne.php' ), 'mee_lang_bozze_bottone_avanti( $post_id )' ), 'l\'editor ha il tasto «pubblica e passa alla prossima»' );
ok( false !== strpos( $leggi( 'mee-lang.php' ), "mee_lang_carica( 'bozze.php' )" ), 'il plugin carica bozze.php' );
$bozze = $leggi( 'includes/bozze.php' );
foreach ( array( 'Publish all the clean drafts (%d)', 'Publish all the drafts (%d)', 'Show me 10 at random', 'OK, publish and go to the next one' ) as $frase ) {
	ok( false !== strpos( $bozze, $frase ), 'c\'e\' la frase «' . $frase . '»' );
}
ok( false !== strpos( $bozze, 'array_slice( $a_caso, 0, 10 )' ), '«a caso» ne mostra 10' );
ok( false !== strpos( $bozze, 'count( $da_fare ) !== $attese' ), 'il numero confermato deve combaciare con quello di adesso' );
ok( false !== strpos( $bozze, "'pulita' === \$voce['stato']" ), '«pubblica le pulite» lascia in bozza le da guardare' );
ok( false !== strpos( $bozze, "'mee_lang_esito'  => 'bozze_rivedute'" ) && false !== strpos( $bozze, '\'mee_lang_quante\' => $fatte' ), '«Controlla le pagine»: il redirect porta esito bozze_rivedute e quante' );
ok( false !== strpos( $bozze, 'get_post_meta( $id_post, \'mee_lang\', true )' ), '«Controlla le pagine» tocca solo i post con il meta mee_lang' );
ok( false !== strpos( $bozze, 'Showing the first 200 pages.' ) && false !== strpos( $bozze, 'count( $pagine ) >= 200' ), 'l\'elenco tagliato a 200 lo dice' );
ok( false !== strpos( $bozze, 'Imported pages keep the status they had in the old plugin.' ), 'la nota delle bozze dice che le pagine importate tengono il loro stato' );

echo $ko ? "{$ko} prove ROSSE\n" : "TUTTO VERDE: bozze tradotte\n";
exit( $ko ? 1 : 0 );
