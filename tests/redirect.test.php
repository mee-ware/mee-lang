<?php
/**
 * Arbitro dei REDIRECT dei vecchi indirizzi (includes/redirect.php).
 *
 * PHP puro, come le altre prove del plugin: WordPress non si carica, al suo
 * posto ci sono le poche funzioni che servono (get_option/update_option in
 * memoria, esc_html, add_action finto).
 *
 * Le regole che si verificano, una per una:
 * - i percorsi si normalizzano ("http://sito.test/it/x?y=1" -> "/it/x/");
 * - un vecchio indirizzo punta a UN nuovo soltanto: il primo che arriva vince;
 * - se vecchio e nuovo coincidono non si salva niente (mappa sporca = redirect inutili);
 * - annullando un import si tolgono SOLO le voci di quell'import;
 * - i prefissi spostano un gruppo intero, e vince il prefisso piu' lungo;
 * - l'indirizzo esatto ha la precedenza sul prefisso;
 * - un indirizzo che non c'e' in mappa torna vuoto (nessun redirect a caso).
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['__opzioni'] = array();
$GLOBALS['__singolare'] = false;

function is_singular() {
	return (bool) $GLOBALS['__singolare'];
}

function get_option( $nome, $predefinito = false ) {
	return array_key_exists( $nome, $GLOBALS['__opzioni'] ) ? $GLOBALS['__opzioni'][ $nome ] : $predefinito;
}
function update_option( $nome, $valore, $autoload = null ) {
	$GLOBALS['__opzioni'][ $nome ] = $valore;
	return true;
}
function home_url( $percorso = '' ) {
	return 'https://sito.test' . $percorso;
}
function esc_html( $testo ) {
	return htmlspecialchars( (string) $testo, ENT_QUOTES, 'UTF-8' );
}
function esc_attr( $testo ) {
	return htmlspecialchars( (string) $testo, ENT_QUOTES, 'UTF-8' );
}
function esc_html__( $testo, $dominio = null ) {
	return esc_html( $testo );
}
function esc_html_e( $testo, $dominio = null ) {
	echo esc_html( $testo );
}
function __( $testo, $dominio = null ) {
	return $testo;
}
function _n( $uno, $molti, $quanti, $dominio = null ) {
	return 1 === (int) $quanti ? $uno : $molti;
}
function add_action() {
	return true;
}
function is_admin() {
	return false;
}
function wp_safe_redirect( $dove, $codice = 302 ) {
	$GLOBALS['__redirect'] = array( 'dove' => $dove, 'codice' => $codice );
	return true;
}

require __DIR__ . '/../includes/redirect.php';

$ko = 0;
function ok( $cond, $desc ) {
	global $ko;
	if ( $cond ) {
		echo "  ok   $desc\n";
	} else {
		echo "  NO   $desc\n";
		$ko++;
	}
}

function azzera() {
	$GLOBALS['__opzioni']        = array();
	$GLOBALS['__redirect']       = null;
	$_SERVER['REQUEST_URI']      = '/';
}

echo "i percorsi\n";
ok( '/it/x/' === mee_lang_redirect_pulito( 'http://sito.test/it/x/?y=1' ), 'un indirizzo intero diventa il suo percorso' );
ok( '/it/x/' === mee_lang_redirect_pulito( 'it/x' ), 'senza barre davanti e in fondo si aggiustano' );
ok( '/it/x/' === mee_lang_redirect_pulito( '//it//x' ), 'le barre doppie si comprimono' );
ok( '' === mee_lang_redirect_pulito( '   ' ), 'un valore vuoto resta vuoto' );

echo "la mappa\n";
azzera();
ok( true === mee_lang_redirect_aggiungi( '/it/vecchio/', '/it/nuovo/' ), 'si aggiunge una coppia' );
ok( '/it/nuovo/' === mee_lang_redirect_cerca( '/it/vecchio/' ), 'e si ritrova' );
ok( '/it/nuovo/' === mee_lang_redirect_cerca( '/it/vecchio' ), 'anche senza barra finale' );
ok( '' === mee_lang_redirect_cerca( '/it/altro/' ), 'un indirizzo che non c\'e\' torna vuoto' );
ok( false === mee_lang_redirect_aggiungi( '/it/nuovo/', '/it/nuovo/' ), 'vecchio e nuovo uguali: non si salva niente' );
ok( false === mee_lang_redirect_aggiungi( '/it/vecchio/', '/it/altrove/' ), 'un vecchio gia\' mappato non si sovrascrive' );
ok( '/it/nuovo/' === mee_lang_redirect_cerca( '/it/vecchio/' ), 'e resta il primo' );
ok( 1 === mee_lang_redirect_conta(), 'in mappa c\'e\' una voce sola' );

echo "l'annullamento\n";
azzera();
$GLOBALS['__opzioni']['mee_lang_redirect_import_corrente'] = 'imp_1';
mee_lang_redirect_aggiungi( '/it/uno/', '/it/uno-nuovo/' );
$GLOBALS['__opzioni']['mee_lang_redirect_import_corrente'] = 'imp_2';
mee_lang_redirect_aggiungi( '/it/due/', '/it/due-nuovo/' );
$GLOBALS['__opzioni']['mee_lang_redirect_import_corrente'] = '';
mee_lang_redirect_aggiungi( '/a-mano/', '/a-mano-nuovo/' );
ok( 3 === mee_lang_redirect_conta(), 'tre indirizzi in mappa' );
ok( 1 === mee_lang_redirect_dimentica_import( 'imp_1' ), 'l\'annullamento dell\'import toglie una voce' );
ok( '' === mee_lang_redirect_cerca( '/it/uno/' ), 'quella voce non c\'e\' piu\'' );
ok( '/it/due-nuovo/' === mee_lang_redirect_cerca( '/it/due/' ), 'quella di un altro import resta' );
ok( '/a-mano-nuovo/' === mee_lang_redirect_cerca( '/a-mano/' ), 'e quella messa a mano resta' );

echo "i prefissi\n";
azzera();
ok( true === mee_lang_redirect_aggiungi_prefisso( '/it/vecchio/', '/it/nuovo/' ), 'si aggiunge un prefisso' );
ok( '/it/nuovo/pagina/' === mee_lang_redirect_cerca_prefisso( '/it/vecchio/pagina/' ), 'il prefisso sposta il gruppo e tiene il resto' );
ok( '/it/nuovo/' === mee_lang_redirect_cerca_prefisso( '/it/vecchio/' ), 'e anche il prefisso da solo porta al nuovo' );
ok( '' === mee_lang_redirect_cerca_prefisso( '/it/nuovissimo/' ), 'un indirizzo fuori dal prefisso non si sposta' );
mee_lang_redirect_aggiungi_prefisso( '/it/vecchio/scuro/', '/it/scuro/' );
ok( '/it/scuro/pagina/' === mee_lang_redirect_cerca_prefisso( '/it/vecchio/scuro/pagina/' ), 'vince il prefisso piu\' lungo (il piu\' preciso)' );

echo "esatto e prefisso insieme\n";
azzera();
mee_lang_redirect_aggiungi_prefisso( '/it/vecchio/', '/it/nuovo/' );
mee_lang_redirect_aggiungi( '/it/vecchio/rotto/', '/it/riparato/' );
ok( '/it/riparato/' === mee_lang_redirect_cerca_tutto( '/it/vecchio/rotto/' ), 'l\'indirizzo esatto ha la precedenza' );
ok( '/it/nuovo/pagina/' === mee_lang_redirect_cerca_tutto( '/it/vecchio/pagina/' ), 'e il resto lo prende il prefisso' );
ok( '' === mee_lang_redirect_cerca_tutto( '/it/fuori/' ), 'fuori da tutto non si sposta niente' );

echo "la decisione\n";
azzera();
mee_lang_redirect_aggiungi( '/it/vecchio/', '/it/nuovo/' );
ok( '/it/nuovo/' === mee_lang_redirect_decisione( '/it/vecchio/' ), 'un vecchio indirizzo decide il nuovo' );
ok( '' === mee_lang_redirect_decisione( '/it/nuovo/' ), 'un indirizzo normale non decide niente' );
ok( '' === mee_lang_redirect_decisione( '/' ), 'la home non si sposta mai' );

echo "il redirect vero\n";
echo "i redirect importati rispettano le pagine vive\n";
$casi = array(
	array( true, '/it/servizi/', '/services/', true ),
	array( false, '/it/servizi/', '/services/', false ),
	array( true, '/it/manuale/', '/manual/', false ),
);
foreach ( $casi as $caso ) {
	$codice = 'define( "ABSPATH", __DIR__ . "/" ); $GLOBALS["__opzioni"] = array( "mee_lang_redirect" => array( "/it/servizi/" => "/services/", "/it/manuale/" => "/manual/" ), "mee_lang_redirect_import" => array( "imp_1" => array( "/it/servizi/" ) ) ); function get_option( $n, $d = false ) { return array_key_exists( $n, $GLOBALS["__opzioni"] ) ? $GLOBALS["__opzioni"][ $n ] : $d; } function add_action() {} function is_admin() { return false; } function is_singular() { return ' . ( $caso[0] ? 'true' : 'false' ) . '; } function home_url( $p = "" ) { return "https://sito.test" . $p; } function wp_safe_redirect( $u, $c = 302 ) { echo "REDIRECT:$u:$c"; } require ' . var_export( __DIR__ . '/../includes/redirect.php', true ) . '; $_SERVER["REQUEST_URI"] = ' . var_export( $caso[1], true ) . '; mee_lang_redirect_oggi(); echo "NO_REDIRECT";';
	$comando = escapeshellarg( PHP_BINARY ) . ' -r ' . escapeshellarg( $codice );
	$uscita = array();
	exec( $comando, $uscita, $stato );
	$risultato = implode( "\n", $uscita );
	$atteso = $caso[3] ? 'NO_REDIRECT' : 'REDIRECT:https://sito.test' . $caso[2] . ':301';
	ok( 0 === $stato && $atteso === $risultato, $caso[3] ? 'una coppia importata non sposta una pagina singolare viva' : ( $caso[0] ? 'una coppia manuale reindirizza anche su una pagina singolare' : 'una coppia importata continua a reindirizzare fuori da una pagina singolare' ) );
}

azzera();
$_SERVER['REQUEST_URI'] = '/it/nuovo/';
mee_lang_redirect_oggi();
ok( null === $GLOBALS['__redirect'], 'un indirizzo che non e\' un vecchio non viene toccato' );

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
