<?php
/* [23/11/2026] Revisione wordpress.org: uninstall.php cerca le altre copie di mee-lang in WP_PLUGIN_DIR, non nella
   cartella sopra la sua. Con un plugin collegato da un symlink la cartella vera sta fuori da plugins/ e accanto
   puo' esserci altro (qui mee-lang-altrove): non deve fermare la pulizia. Stessa prova di disinstalla-categorie. */
$cartella = sys_get_temp_dir() . '/mee-lang-disinstalla-' . getmypid();
@mkdir( $cartella . '/mee-lang-altrove', 0777, true );
@mkdir( $cartella . '/plugins/mee-lang', 0777, true );
define( 'WP_PLUGIN_DIR', $cartella . '/plugins' );
register_shutdown_function( function () use ( $cartella ) {
	@rmdir( $cartella . '/mee-lang-altrove' ); @rmdir( $cartella . '/plugins/mee-lang' ); @rmdir( $cartella . '/plugins' ); @rmdir( $cartella );
} );
require __DIR__ . '/disinstalla-categorie.test.php';
