<?php
/* Difetto 5: etichette gettext dell'admin hanno cataloghi inglese e olandese compilati. */
$file = __DIR__ . '/../includes/admin-colonne.php';
$src = file_get_contents( $file );
$etichetta = strpos( $src, "__( 'Language', 'mee-lang' )" ) !== false
	&& strpos( $src, "__( 'site language', 'mee-lang' )" ) !== false
	&& strpos( $src, "__( 'to translate', 'mee-lang' )" ) !== false;
$cataloghi = file_exists( __DIR__ . '/../languages/mee-lang-en_US.mo' ) && file_exists( __DIR__ . '/../languages/mee-lang-nl_NL.mo' );
$ok = $etichetta && $cataloghi;
echo $ok ? "TUTTO VERDE: etichette tradotte in inglese e olandese\n" : "ROSSO: manca gettext o un catalogo compilato\n";
exit( $ok ? 0 : 1 );
