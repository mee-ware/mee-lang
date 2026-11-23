<?php
/* [23/11/2026] Revisione wordpress.org: i file del core wp-includes/pomo/mo.php e po.php
   si caricano solo se le classi MO / PO non esistono gia'. Qui le classi esistono (finte)
   e i file pomo finti registrano se vengono caricati: non devono esserlo mai. */
$base = sys_get_temp_dir() . '/mee-pomo-' . getmypid();
@mkdir( $base . '/wp-includes/pomo', 0777, true );
@mkdir( $base . '/plugins/finto/languages', 0777, true );
foreach ( array( 'mo', 'po' ) as $e ) {
	file_put_contents( $base . '/wp-includes/pomo/' . $e . '.php', "<?php \$GLOBALS['__pomo'][] = '$e';" );
}
file_put_contents( $base . '/plugins/finto/languages/finto-it_IT.mo', 'x' );
define( 'ABSPATH', $base . '/' );
define( 'WPINC', 'wp-includes' );
define( 'WP_PLUGIN_DIR', $base . '/plugins' );
define( 'HOUR_IN_SECONDS', 3600 );
$GLOBALS['__pomo']    = array();
$GLOBALS['__opzioni'] = array( 'active_plugins' => array( 'finto/finto.php' ) );
class MO {
	public $entries = array();
	public $headers = array( 'Language' => 'it_IT' );
	public function import_from_file( $f ) {
		$this->entries = array( (object) array( 'singular' => 'Close', 'translations' => array( 'Chiudi' ) ) );
		return true;
	}
}
class PO extends MO {}
function get_option( $n, $d = false ) {
	return isset( $GLOBALS['__opzioni'][ $n ] ) ? $GLOBALS['__opzioni'][ $n ] : $d;
}
function update_option( $n, $v ) {
	$GLOBALS['__opzioni'][ $n ] = $v;
}
function get_transient( $n ) {
	return false;
}
function set_transient( $n, $v ) {}
function get_plugins() {
	return array( 'finto/finto.php' => array( 'TextDomain' => 'finto', 'DomainPath' => '/languages', 'Name' => 'Finto' ) );
}
function wp_get_theme() {
	return new class() {
		public function get( $k ) {
			return '';
		}
	};
}
foreach ( array( 'parole', 'dominio', 'cartella', 'catalogo', 'punti', 'info', 'esito', 'attivi', 'indice', 'gruppi' ) as $p ) {
	require __DIR__ . '/../includes/stringhe-lingua-' . $p . '.php';
}
$ko = 0;
function ok( $cond, $desc ) {
	global $ko;
	echo ( $cond ? '  ok   ' : '  NO   ' ) . $desc . "\n";
	$ko += $cond ? 0 : 1;
}
$c = mee_lang_catalogo( 'finto', 'it' );
ok( isset( $c['voci']['Close'] ) && 'Chiudi' === $c['voci']['Close'], 'il catalogo si legge con la classe MO gia\' caricata' );
mee_lang_assegna_domini( array( 'Close' ) );
$d = get_option( 'mee_lang_stringhe_dominio', array() );
ok( isset( $d['Close'] ) && 'finto' === $d['Close'], 'l\'indice trova il dominio con le classi gia\' caricate' );
ok( array() === $GLOBALS['__pomo'], 'nessun file pomo del core caricato se MO e PO esistono gia\' (caricati: ' . implode( ',', $GLOBALS['__pomo'] ) . ')' );
array_map( 'unlink', glob( $base . '/wp-includes/pomo/*' ) );
echo $ko ? "\n$ko prove ROSSE\n" : "\nTUTTO VERDE\n";
exit( $ko ? 1 : 0 );
