<?php
/* [19/11/2026] Il titolare: «Se noi disinstalliamo mee-lang non tornano come prima le categorie... deve essere il plugin
   stesso a farlo.» uninstall.php rimette ogni articolo nelle categorie di prima della fusione e toglie le marche.
   uninstall.php esce se accanto c'e' un'altra cartella mee-lang*: qui lo si lancia da una copia in una cartella sola. */
$cartella = sys_get_temp_dir() . '/mee-lang-disinstalla-' . getmypid();
@mkdir( $cartella . '/mee-lang/includes', 0777, true );
foreach ( array( 'uninstall.php', 'includes/attivazione.php', 'includes/termini-fusi.php' ) as $f ) {
	copy( dirname( __DIR__ ) . '/' . $f, $cartella . '/mee-lang/' . $f );
}
define( 'ABSPATH', __DIR__ . '/' );
define( 'WP_UNINSTALL_PLUGIN', 'mee-lang/mee-lang.php' );
function register_activation_hook() {} function register_deactivation_hook() {} function add_action() {} function add_filter() {}
function plugin_basename( $f ) { return 'mee-lang/mee-lang.php'; }
$GLOBALS['__opzioni'] = array(
	/* La fusione aveva spostato l'articolo 6 (era nella copia it 201) e l'8 (it 201 e tag) nella categoria base 101. */
	'mee_lang_termini_prima_fusione' => array( 'category' => array( 'oggetti' => array( 6 => array( 201 ), 8 => array( 201, 1 ) ), 'fusi' => array( 201 ) ) ),
	'mee_lang_fusione_fatta'         => '1.2',
);
$GLOBALS['__rel']  = array( 101 => array( 5, 6, 8 ), 201 => array(), 1 => array( 8 ) );
$GLOBALS['__meta'] = array( 201 => array( 'mee_lang' => 'it', 'mee_lang_fuso' => 101 ) );
function get_option( $n, $d = false ) { return array_key_exists( $n, $GLOBALS['__opzioni'] ) ? $GLOBALS['__opzioni'][ $n ] : $d; }
function delete_option( $n ) { unset( $GLOBALS['__opzioni'][ $n ] ); return true; }
function delete_term_meta( $id, $k ) { unset( $GLOBALS['__meta'][ (int) $id ][ $k ] ); return true; }
function wp_set_object_terms( $o, $termini, $tax, $aggiungi = false ) {
	foreach ( $GLOBALS['__rel'] as $t => $oggetti ) { $GLOBALS['__rel'][ $t ] = array_values( array_diff( $oggetti, array( (int) $o ) ) ); }
	foreach ( (array) $termini as $t ) { $GLOBALS['__rel'][ (int) $t ][] = (int) $o; }
	return true;
}
class wpdb_finto_disinstalla { public $options = 'wp_options'; public $postmeta = 'wp_postmeta'; public $termmeta = 'wp_termmeta';
	function prepare( $q ) { return $q; } function esc_like( $t ) { return $t; } function get_col( $q ) { return array(); } }
$wpdb = new wpdb_finto_disinstalla();

$ko = 0;
function verifica( $c, $t ) { global $ko; echo ( $c ? '  ok   ' : '  NO   ' ) . $t . "\n"; if ( ! $c ) { $ko++; } }
register_shutdown_function( function () use ( $cartella ) {
	global $ko;
	verifica( array( 5 ) === $GLOBALS['__rel'][101] && array( 6, 8 ) === $GLOBALS['__rel'][201] && array( 8 ) === $GLOBALS['__rel'][1], 'disinstallando, ogni articolo torna nelle categorie di prima' );
	verifica( ! isset( $GLOBALS['__meta'][201]['mee_lang_fuso'] ) && 'it' === $GLOBALS['__meta'][201]['mee_lang'], 'la marca mee_lang_fuso va via, i dati della copia restano' );
	verifica( ! isset( $GLOBALS['__opzioni']['mee_lang_termini_prima_fusione'] ), 'la mappa della fusione e\' cancellata' );
	foreach ( array( 'uninstall.php', 'includes/attivazione.php', 'includes/termini-fusi.php' ) as $f ) { @unlink( $cartella . '/mee-lang/' . $f ); }
	@rmdir( $cartella . '/mee-lang/includes' ); @rmdir( $cartella . '/mee-lang' ); @rmdir( $cartella );
	echo $ko ? "\n$ko prove ROSSE\n" : "\nTUTTO VERDE\n";
	exit( $ko ? 1 : 0 );
} );
require $cartella . '/mee-lang/uninstall.php';
