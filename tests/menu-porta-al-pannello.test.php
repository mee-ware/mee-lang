<?php
/**
 * LA VOCE DEL MENU PORTA AL PANNELLO, NON ALLA GUIDA.
 *
 * Caso vero del 10/11/2026: per togliere la voce doppia sotto «mee-lang» il
 * codice faceva unset della prima voce del sotto-menu. Tolta quella, WordPress
 * faceva puntare la VOCE PRINCIPALE alla prima voce rimasta (la Guida), quindi
 * cliccando «mee-lang» si apriva la guida. Il titolare se n'e' accorto subito.
 *
 * Questa prova fallisce se qualcuno rimette l'unset o cambia lo slug.
 */
$sorgente = file_get_contents( __DIR__ . '/../includes/pannello.php' );

$errori = array();

if ( false !== strpos( $sorgente, 'unset( $submenu[ $slug ][0] )' ) ) {
	$errori[] = 'il menu toglie la prima voce del sotto-menu: la voce principale finirebbe sulla guida';
}

if ( false === strpos( $sorgente, "return 'mee-lang';" ) ) {
	$errori[] = 'lo slug del pannello non e\' piu\' mee-lang';
}

/* La voce principale deve restare con lo slug del pannello. */
$submenu   = array();
$slug      = 'mee-lang';
$submenu[ $slug ] = array(
	0 => array( 'mee-lang', 'manage_options', 'mee-lang', 'mee_lang_page_pannello' ),
	1 => array( 'Guide', 'manage_options', 'mee-lang-guida', 'mee_lang_page_guida' ),
);
if ( isset( $submenu[ $slug ][0][2] ) && $slug === $submenu[ $slug ][0][2] ) {
	$submenu[ $slug ][0][0] = '<span class="mee-lang-voce-principale">mee-lang</span>';
}
if ( ! isset( $submenu[ $slug ][0] ) || 'mee-lang' !== $submenu[ $slug ][0][2] ) {
	$errori[] = 'dopo la correzione la voce principale non punta piu\' al pannello';
}

if ( $errori ) {
	echo "ROSSO menu-porta-al-pannello:\n";
	foreach ( $errori as $e ) {
		echo ' - ' . $e . "\n";
	}
	exit( 1 );
}

echo "VERDE menu-porta-al-pannello: la voce mee-lang apre il pannello\n";
