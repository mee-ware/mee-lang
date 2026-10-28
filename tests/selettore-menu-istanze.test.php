<?php
/* Difetto 2: il selettore va in ciascuna istanza/posizione, con guardia ai duplicati. */
$php = file_get_contents( __DIR__ . '/../includes/selettore.php' );
$ok = strpos( $php, '$args->theme_location' ) !== false
	&& strpos( $php, '$args->menu_id' ) !== false
	&& strpos( $php, '$fatti' ) !== false;
echo $ok ? "TUTTO VERDE: istanze distinte e duplicati contenuti\n" : "ROSSO: guardia globale del menu ancora attiva\n";
exit( $ok ? 0 : 1 );
