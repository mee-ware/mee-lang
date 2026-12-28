<?php
/* Difetto 3: il selettore lingua per le traduzioni deve vedersi anche con una sola copia. */
$js = file_get_contents( __DIR__ . '/../assets/js/editor-inline-gutenberg.js' );
$ok = strpos( $js, "(!dati.ecopia && altre.length) ? el('select'" ) !== false;
echo $ok ? "TUTTO VERDE: menu della lingua di traduzione visibile\n" : "ROSSO: menu nascosto quando c'e' una sola lingua tradotta\n";
exit( $ok ? 0 : 1 );
