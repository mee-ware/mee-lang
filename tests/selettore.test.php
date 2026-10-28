<?php
/**
 * Arbitro del SELETTORE di lingua con le bandierine (includes/selettore.php).
 *
 * Il pezzo che il titolare ha chiesto per il menu': una bandierina col nome
 * della lingua, clicchi e si apre LA STESSA pagina in quella lingua. Sul sito
 * con una lingua sola il selettore NON si disegna.
 *
 * Le funzioni di contorno (i link del gruppo, la lingua corrente) qui sono
 * FINITE, non finte: tornano dati scritti a mano e la prova guarda il selettore,
 * non loro (i link veri li prova relazioni.test.php). Cosi' la prova non
 * dipende dal resto del plugin e se il selettore si rompe si vede subito.
 *
 * PHP puro, senza WordPress.
 */

define( 'ABSPATH', __DIR__ . '/' );

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

$GLOBALS['__option']  = array();
$GLOBALS['__filtri']  = array();
$GLOBALS['__admin']   = false;
$GLOBALS['__links']   = array();
$GLOBALS['__corrente'] = 'it';
$GLOBALS['__shortcode'] = array();

if ( ! function_exists( 'get_option' ) ) {
	function get_option( $nome, $ripiego = false ) { return $GLOBALS['__option'][ $nome ] ?? $ripiego; }
}
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $tag, $valore ) {
		$args = func_get_args();
		if ( empty( $GLOBALS['__filtri'][ $tag ] ) ) { return $valore; }
		foreach ( $GLOBALS['__filtri'][ $tag ] as $cb ) {
			$valore = call_user_func_array( $cb, array_slice( $args, 1 ) );
		}
		return $valore;
	}
}
if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $tag, $cb, $p = 10, $a = 1 ) { $GLOBALS['__filtri'][ $tag ][] = $cb; return true; }
}
if ( ! function_exists( 'add_action' ) ) { function add_action( $t, $c, $p = 10, $a = 1 ) { return true; } }
if ( ! function_exists( 'do_action' ) ) { function do_action( $t ) { return null; } }
if ( ! function_exists( 'add_shortcode' ) ) {
	function add_shortcode( $tag, $cb ) { $GLOBALS['__shortcode'][ $tag ] = $cb; return true; }
}
if ( ! function_exists( 'is_admin' ) ) { function is_admin() { return (bool) $GLOBALS['__admin']; } }

/* Le funzioni di WordPress che il selettore usa per non far uscire schifezze.
   esc_url fa come WordPress: la `&` diventa `&#038;`. */
if ( ! function_exists( 'esc_html' ) ) { function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); } }
if ( ! function_exists( 'esc_attr' ) ) { function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); } }
if ( ! function_exists( 'esc_url' ) ) { function esc_url( $t ) { return str_replace( '&', '&#038;', (string) $t ); } }
if ( ! function_exists( '__' ) ) { function __( $t, $d = null ) { return $t; } }
if ( ! function_exists( 'esc_attr__' ) ) { function esc_attr__( $t, $d = null ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); } }

/* I due appoggi del selettore: qui sono dati scritti a mano. */
if ( ! function_exists( 'mee_lang_links_traduzioni' ) ) {
	function mee_lang_links_traduzioni( $post_id ) {
		unset( $post_id );
		return $GLOBALS['__links'];
	}
}
if ( ! function_exists( 'mee_lang_lingua_corrente' ) ) {
	function mee_lang_lingua_corrente() { return (string) $GLOBALS['__corrente']; }
}
if ( ! function_exists( 'mee_lang_post_corrente_id' ) ) {
	function mee_lang_post_corrente_id() { return 20; }
}
if ( ! function_exists( 'mee_lang_nome_nativo' ) ) {
	function mee_lang_nome_nativo( $codice ) {
		$nomi = array( 'it' => 'Italiano', 'en' => 'English', 'de' => 'Deutsch', 'nl' => 'Nederlands', 'pt-br' => 'Português (Brasil)' );
		return $nomi[ $codice ] ?? '';
	}
}

require_once __DIR__ . '/../includes/selettore.php';

/* ===================================================================== *
 * 1. LE BANDIERINE                                                      *
 * ===================================================================== */
echo "\n--- le bandierine ---\n";

ok( '' !== mee_lang_selettore_bandiera( 'it' ), 'l\'italiano ha la sua bandiera' );
ok( '' !== mee_lang_selettore_bandiera( 'de' ), 'il tedesco ha la sua bandiera' );
ok( '' !== mee_lang_selettore_bandiera( 'nl' ), 'l\'olandese ha la sua bandiera' );
ok( '' !== mee_lang_selettore_bandiera( 'pt' ), 'il portoghese ha la sua bandiera' );
ok( '' !== mee_lang_selettore_bandiera( 'pt-br' ), 'il portoghese del Brasile ha la sua bandiera' );
ok( mee_lang_selettore_bandiera( 'pt-br' ) !== mee_lang_selettore_bandiera( 'pt' ), 'la bandiera del Brasile e\' DIVERSA da quella del Portogallo (non si confondono)' );
ok( '' === mee_lang_selettore_bandiera( 'xx' ), 'una lingua che non conosciamo NON ha bandiera: meglio niente che una bandiera sbagliata' );
ok( '' === mee_lang_selettore_bandiera( '' ), 'il codice vuoto non ha bandiera' );
ok( '' !== mee_lang_selettore_bandiera( 'PT-BR' ), 'il codice scritto in maiuscolo si riconosce lo stesso' );
ok( '' !== mee_lang_selettore_bandiera( ' de ' ), 'gli spazi intorno al codice non danno fastidio' );

/* Una variante regionale senza bandiera propria prende quella della lingua
   madre: e' il ripiego, e deve restare un ripiego. */
ok( mee_lang_selettore_bandiera( 'de-AT' ) === mee_lang_selettore_bandiera( 'de' ), 'una variante regionale senza voce propria prende la bandiera della lingua madre' );
ok( mee_lang_selettore_bandiera( 'ca' ) === '', 'il catalano non ha una bandiera nostra: stringa vuota, non quella sbagliata' );

/* La bandiera si puo' cambiare dal filtro: chi vuole l'italiano con un'altra
   bandiera non aspetta una versione nuova del plugin. */
$GLOBALS['__filtri']['mee_lang_selettore_bandiere'] = array(
	function ( $bandiere ) { $bandiere['it'] = 'X'; return $bandiere; },
);
ok( mee_lang_selettore_bandiera( 'it' ) === 'X', 'il filtro mee_lang_selettore_bandiere cambia la bandiera' );
$GLOBALS['__filtri']['mee_lang_selettore_bandiere'] = array();

/* ===================================================================== *
 * 2. LE VOCI                                                            *
 * ===================================================================== */
echo "\n--- le voci ---\n";

/* Una lingua sola: non c'e' niente da scegliere. */
$GLOBALS['__links'] = array( 'it' => 'https://sito.test/chi-siamo/' );
ok( array() === mee_lang_selettore_voci( 20 ), 'con UNA lingua sola non ci sono voci: non c\'e\' niente da scegliere' );

/* Due lingue: una voce per lingua. */
$GLOBALS['__links'] = array(
	'it' => 'https://sito.test/chi-siamo/',
	'en' => 'https://sito.test/chi-siamo-en/',
);
$voci = mee_lang_selettore_voci( 20 );
ok( 2 === count( $voci ), 'con due lingue ci sono due voci' );
ok( 'it' === $voci[0]['codice'] && 'en' === $voci[1]['codice'], 'le voci arrivano nell\'ordine del gruppo' );
ok( 'Italiano' === $voci[0]['nome'] && 'English' === $voci[1]['nome'], 'il nome e\' quello NATIVO (English, non Inglese)' );
ok( '' !== $voci[0]['bandiera'] && '' !== $voci[1]['bandiera'], 'ogni voce porta la sua bandiera' );
ok( 'https://sito.test/chi-siamo-en/' === $voci[1]['url'], 'l\'indirizzo e\' quello della copia in quella lingua' );
ok( true === $voci[0]['attiva'], 'la lingua che si sta guardando e\' segnata come attiva' );
ok( false === $voci[1]['attiva'], 'l\'altra NON e\' attiva' );

/* La lingua corrente decide chi e' attiva: se sono sulla copia inglese, e'
   l'inglese a essere segnato. */
$GLOBALS['__corrente'] = 'en';
$voci = mee_lang_selettore_voci( 20 );
ok( false === $voci[0]['attiva'] && true === $voci[1]['attiva'], 'sulla copia inglese e\' l\'inglese a essere attiva' );
$GLOBALS['__corrente'] = 'it';

/* Un indirizzo vuoto non e' una voce: un link che non porta da nessuna parte
   non si mostra. */
$GLOBALS['__links'] = array(
	'it' => 'https://sito.test/chi-siamo/',
	'en' => '',
	'de' => 'https://sito.test/chi-siamo-de/',
);
$voci = mee_lang_selettore_voci( 20 );
$codici = array();
foreach ( $voci as $voce ) { $codici[] = $voce['codice']; }
ok( array( 'it', 'de' ) === $codici, 'una lingua senza indirizzo non diventa una voce' );

/* Una lingua che non e' nel nostro elenco dei nomi: si mostra il codice,
   mai una riga vuota. */
$GLOBALS['__links'] = array(
	'it' => 'https://sito.test/chi-siamo/',
	'zz' => 'https://sito.test/chi-siamo-zz/',
);
$voci = mee_lang_selettore_voci( 20 );
ok( 'ZZ' === $voci[1]['nome'], 'una lingua senza nome in elenco mostra il codice in maiuscolo, non una riga vuota' );

/* ===================================================================== *
 * 3. L'HTML                                                             *
 * ===================================================================== */
echo "\n--- l'HTML ---\n";

$GLOBALS['__links'] = array( 'it' => 'https://sito.test/chi-siamo/' );
ok( '' === mee_lang_selettore( 20 ), 'con una lingua sola l\'HTML e\' VUOTO: nessun menu\' con una voce sola' );

$GLOBALS['__links'] = array(
	'it' => 'https://sito.test/chi-siamo/',
	'en' => 'https://sito.test/chi-siamo-en/',
	'de' => 'https://sito.test/chi-siamo-de/',
);
$html = mee_lang_selettore( 20 );

ok( false !== strpos( $html, 'mee-lang-selettore' ), 'l\'HTML porta la classe del selettore' );
ok( false !== strpos( $html, '<nav' ) && false !== strpos( $html, '</nav>' ), 'il selettore e\' un nav (e si chiude)' );
ok( false !== strpos( $html, 'aria-label="Scegli la lingua"' ), 'il nav ha l\'etichetta per i lettori di schermo, nella formula dei concorrenti' );
ok( 1 === substr_count( $html, 'aria-current="true"' ), 'la lingua attiva e\' segnata UNA volta sola' );
ok( false === strpos( $html, 'href="https://sito.test/chi-siamo/"' ), 'la lingua attiva NON e\' un link: non si clicca la pagina in cui si e\' gia\'' );
ok( 2 === substr_count( $html, 'hreflang=' ), 'le altre due lingue sono link, ognuna con il suo hreflang' );
ok( false !== strpos( $html, 'hreflang="en"' ) && false !== strpos( $html, 'lang="en"' ), 'il link inglese dichiara la lingua (hreflang e lang)' );
ok( false !== strpos( $html, 'https://sito.test/chi-siamo-de/' ), 'l\'indirizzo tedesco e\' nell\'HTML' );
ok( 3 === substr_count( $html, 'mee-lang-voce' ) || 3 === substr_count( $html, '<li' ), 'ci sono tre voci' );
ok( false !== strpos( $html, 'aria-hidden="true"' ), 'la bandiera e\' un ornamento per i lettori di schermo (aria-hidden)' );
ok( false !== strpos( $html, 'English' ) && false !== strpos( $html, 'Deutsch' ), 'i nomi si leggono nella loro lingua' );

/* L'escaping: un indirizzo con la `&` non deve rompere l'HTML. */
$GLOBALS['__links'] = array(
	'it' => 'https://sito.test/chi-siamo/',
	'en' => 'https://sito.test/chi-siamo-en/?a=1&b=2',
);
$html = mee_lang_selettore( 20 );
ok( false !== strpos( $html, '&#038;' ), 'la & dentro l\'indirizzo viene escapata (niente HTML rotto)' );
ok( false === strpos( $html, '?a=1&b=2"' ), 'la & grezza NON finisce nell\'HTML' );

/* ===================================================================== *
 * 4. LO SHORTCODE E IL MENU'                                            *
 * ===================================================================== */
echo "\n--- lo shortcode e il menu' ---\n";

ok( isset( $GLOBALS['__shortcode']['mee_lang_lingue'] ), 'lo shortcode [mee_lang_lingue] e\' registrato' );

$GLOBALS['__links'] = array(
	'it' => 'https://sito.test/chi-siamo/',
	'en' => 'https://sito.test/chi-siamo-en/',
);
$da_shortcode = call_user_func( $GLOBALS['__shortcode']['mee_lang_lingue'] );
ok( $da_shortcode === mee_lang_selettore(), 'lo shortcode restituisce lo stesso HTML del selettore' );

/* L'interruttore spento: il menu' del tema resta ESATTAMENTE com'era. */
$GLOBALS['__option']['mee_lang_selettore_nel_menu'] = 0;
ok( '<ul><li>Home</li></ul>' === mee_lang_selettore_nel_menu( '<ul><li>Home</li></ul>', null ), 'a interruttore spento il menu\' non si tocca' );

/* L'interruttore acceso: il selettore si appende in fondo. */
$GLOBALS['__option']['mee_lang_selettore_nel_menu'] = 1;
$con_selettore = mee_lang_selettore_nel_menu( '<ul><li>Home</li></ul>', null );
ok( 0 === strpos( $con_selettore, '<ul><li>Home</li></ul>' ), 'a interruttore acceso le voci del tema restano al loro posto' );
ok( false !== strpos( $con_selettore, 'mee-lang-selettore' ), 'e il selettore si appende in fondo' );
ok( false !== strpos( $con_selettore, '<li class="menu-item mee-lang-menu-item">' ), 'appeso come un <li>, non come un <nav> dentro il <ul> del tema (HTML non valido)' );
ok( false === strpos( $con_selettore, '<nav' ), 'niente <nav> annidato dentro le voci del menu' );

/* Con una lingua sola non si appende niente, nemmeno acceso.
   [26/10/2026] Attenzione: la guardia statica "una volta sola per pagina"
   NON deve mascherare questa prova. Qui sotto si controlla con un elenco di
   UNA lingua sola: se la guardia scattasse per prima (senza controllare i
   link) il test passerebbe anche con la logica rotta. Si lascia DOPO il
   test della guardia (piu' sotto) per non confondere le due cose. */
$GLOBALS['__links'] = array( 'it' => 'https://sito.test/chi-siamo/' );
ok( 'MENU' === mee_lang_selettore_nel_menu( 'MENU', null ), 'con una lingua sola non si appende niente, anche a interruttore acceso' );

/* Nel pannello di WordPress il menu' e' un'altra cosa: non si tocca. */
$GLOBALS['__links'] = array(
	'it' => 'https://sito.test/chi-siamo/',
	'en' => 'https://sito.test/chi-siamo-en/',
);
$GLOBALS['__admin'] = true;
ok( 'MENU' === mee_lang_selettore_nel_menu( 'MENU', null ), 'nel pannello di WordPress il menu\' non si tocca' );
$GLOBALS['__admin'] = false;

/* [26/10/2026] REGRESSIONE VERA (Breed, tema Astra): il tema disegna lo
   STESSO menu' due volte nella stessa pagina (desktop + mobile) e chiama
   wp_nav_menu_items due volte. Senza la guardia "una volta sola" il
   selettore usciva due volte, fuori posto. Questa e' l'ULTIMA prova del
   blocco apposta: le prove sopra (lingua sola, pannello) devono girare
   PRIMA che la guardia scatti per sempre in questo script. Qui si chiama la
   funzione una seconda volta con le stesse due lingue di prima, come farebbe
   il tema per il menu' mobile: non deve aggiungere un secondo selettore. */
$GLOBALS['__links'] = array(
	'it' => 'https://sito.test/chi-siamo/',
	'en' => 'https://sito.test/chi-siamo-en/',
);
$seconda_chiamata = mee_lang_selettore_nel_menu( '<ul><li>Home</li></ul>', null );
ok( '<ul><li>Home</li></ul>' === $seconda_chiamata, 'una seconda chiamata nella stessa pagina (tema che ridisegna il menu, es. mobile) non duplica il selettore' );
$menu_mobile = mee_lang_selettore_nel_menu( '<ul><li>Home mobile</li></ul>', (object) array( 'theme_location' => 'mobile', 'menu_id' => 'menu-mobile' ) );
ok( false !== strpos( $menu_mobile, 'mee-lang-selettore' ), 'una posizione mobile distinta riceve il suo selettore' );
$menu_mobile_duplicato = mee_lang_selettore_nel_menu( '<ul><li>Home mobile</li></ul>', (object) array( 'theme_location' => 'mobile', 'menu_id' => 'menu-mobile' ) );
ok( '<ul><li>Home mobile</li></ul>' === $menu_mobile_duplicato, 'una seconda chiamata della stessa posizione mobile non duplica il selettore' );

/* ===================================================================== *
 * 5. LE PROVE DEL CONTRATTO (che non si accorci)                        *
 * ===================================================================== */
echo "\n--- il contratto ---\n";

$sorgente = (string) file_get_contents( __DIR__ . '/../includes/selettore.php' );
ok( false !== strpos( $sorgente, "if ( ! defined( 'ABSPATH' ) )" ), 'il file esce subito se non e\' WordPress' );
ok( false !== strpos( $sorgente, 'function_exists' ), 'ogni funzione ha la sua guardia (si carica anche con mezzo plugin)' );
ok( false === strpos( $sorgente, 'eval(' ), 'niente eval' );
ok( false === strpos( $sorgente, 'suppress_filters' ), 'niente suppress_filters' );
ok( false === strpos( $sorgente, 'file_get_contents( \'http' ), 'nessuna chiamata di rete a mano' );

echo "\n";
if ( 0 === $ko ) {
	echo "TUTTO VERDE\n";
	exit( 0 );
}
echo $ko . " prove ROSSE\n";
exit( 1 );
