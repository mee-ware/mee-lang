<?php
/* [23/11/2026] Come prima della revisione: se in WP_PLUGIN_DIR c'e' anche mee-lang-pro, disinstallare mee-lang
   non tocca le impostazioni condivise (uninstall.php esce prima di leggere qualunque opzione). */
$cartella = sys_get_temp_dir() . '/mee-lang-altra-' . getmypid();
@mkdir( $cartella . '/mee-lang', 0777, true );
@mkdir( $cartella . '/mee-lang-pro', 0777, true );
define( 'ABSPATH', __DIR__ . '/' );
define( 'WP_PLUGIN_DIR', $cartella );
define( 'WP_UNINSTALL_PLUGIN', 'mee-lang/mee-lang.php' );
$GLOBALS['__letta'] = 0;
function get_option( $n, $d = false ) { $GLOBALS['__letta']++; return $d; }
function delete_option( $n ) { $GLOBALS['__letta']++; return true; }
require dirname( __DIR__ ) . '/uninstall.php';
@rmdir( $cartella . '/mee-lang' ); @rmdir( $cartella . '/mee-lang-pro' ); @rmdir( $cartella );
$ok = 0 === $GLOBALS['__letta'];
echo ( $ok ? '  ok   ' : '  NO   ' ) . "con mee-lang-pro installato le impostazioni restano\n";
echo $ok ? "\nTUTTO VERDE\n" : "\n1 prove ROSSE\n";
exit( $ok ? 0 : 1 );
