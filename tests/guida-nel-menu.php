<?php
/**
 * LA VOCE «GUIDA» STA DAVVERO NEL MENU (8/11/2026).
 * Ordine del titolare: come mee-table e mee-class, il plugin deve avere la guida
 * collegata dentro, non solo come file sul disco.
 */
$radice = dirname( __DIR__ );
$pannello = file_get_contents( $radice . '/includes/pannello.php' );

$falliti = 0;
function ok( $condizione, $cosa ) {
	global $falliti;
	echo ( $condizione ? "  ok   " : "  NO   " ) . $cosa . "\n";
	if ( ! $condizione ) { $falliti++; }
}

echo "\nLa voce Guida nel menu\n\n";
ok( strpos( $pannello, "'mee-lang-guida'" ) !== false, 'c\'e\' la voce di menu mee-lang-guida' );
ok( strpos( $pannello, 'add_submenu_page(' ) !== false, 'la voce si aggiunge al menu del plugin' );
ok( strpos( $pannello, 'https://mee-table.com/mee-lang/guida' ) !== false, 'l\'indirizzo della guida e\' quello vero' );
ok( strpos( $pannello, "__( 'Guide', 'mee-lang' )" ) !== false, 'il titolo passa dalle traduzioni (msgid Guide, tradotta in Guida nel catalogo italiano)' );

echo $falliti ? "ROSSO: $falliti\n" : "TUTTO VERDE\n";
exit( $falliti ? 1 : 0 );
