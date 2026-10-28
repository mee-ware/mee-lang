<?php
/* Difetto 4: il pannello a blocchi usa il pannello React e non registra una meta box duplicata. */
$root = file_get_contents( __DIR__ . '/../mee-lang.php' );
$files = glob( __DIR__ . '/../includes/*.php' );
$metabox = false;
foreach ( $files as $file ) {
	/* Una meta box e' ammessa solo se e' per l'editor classico (__back_compat_meta_box). */
	foreach ( preg_split( '/\n/', file_get_contents( $file ) ) as $riga ) {
		if ( false !== strpos( $riga, 'add_meta_box(' ) && false === strpos( $riga, '__back_compat_meta_box' ) ) {
			$metabox = true;
		}
	}
}
$ok = false !== strpos( $root, "mee_lang_carica( 'traduzione-inline.php' )" ) && ! $metabox;
echo $ok ? "TUTTO VERDE: nessuna meta box duplicata\n" : "ROSSO: trovata una meta box classica da limitare\n";
exit( $ok ? 0 : 1 );
