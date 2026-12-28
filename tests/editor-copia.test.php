<?php
/**
 * Arbitro dell'accoppiamento fra testo della copia e testo dell'originale (14/11/2026).
 * Vale per OGNI sorgente di import (WPML, Polylang, TranslatePress...): lavora solo sui testi.
 */
define( 'ABSPATH', __DIR__ . '/' );
require __DIR__ . '/../includes/editor-copia.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

/* 1. Liste uguali: tutto certo, riferimento uguale al testo. */
$o = array( 'Welcome to the gallery', 'Opening hours', 'Contact us today' );
$c = array( 'Welcome to the gallery', 'Opening hours', 'Contact us today' );
$r = mee_lang_copia_allinea( $o, $c );
ok( 3 === count( $r ), 'tre testi, tre riferimenti' );
ok( 'certo' === $r[0]['stato'] && 'certo' === $r[1]['stato'] && 'certo' === $r[2]['stato'], 'uguali = certi' );
ok( 'Opening hours' === $r[1]['rif'], 'il riferimento e quello giusto' );

/* 2. Date spezzate dal codice nell'originale, intere nella copia (caso Breed): nessun campo vuoto e Stefano resta con Stefano. */
$o = array( 'Dec', '- Jan', 'Stefano Bonacci', 'PERFETTA ARMONIA' );
$c = array( '18 dec - 9 jan 2016', 'Stefano Bonacci', 'PERFETTA ARMONIA' );
$r = mee_lang_copia_allinea( $o, $c );
ok( 3 === count( $r ), 'tre campi nella copia' );
ok( false !== strpos( $r[0]['rif'], 'Dec' ) && false !== strpos( $r[0]['rif'], 'Jan' ), 'la data intera prende i due pezzi dell originale' );
ok( 'Stefano Bonacci' === $r[1]['rif'], 'il nome non scivola sul pezzo sbagliato' );
ok( 'PERFETTA ARMONIA' === $r[2]['rif'], 'il titolo resta al suo posto' );

/* 3. Un testo della copia senza compagno nell originale: manca, riferimento vuoto, ma il campo c e. */
$o = array( 'Opening hours' );
$c = array( 'Opening hours', 'Testo aggiunto solo nella copia qui' );
$r = mee_lang_copia_allinea( $o, $c );
ok( 2 === count( $r ), 'due campi' );
ok( 'manca' === $r[1]['stato'] && '' === $r[1]['rif'], 'il testo senza compagno e segnato manca' );

/* 4. Liste vuote: nessun errore. */
ok( array() === mee_lang_copia_allinea( array(), array() ), 'vuoto con vuoto' );
ok( 1 === count( mee_lang_copia_allinea( array(), array( 'Solo copia' ) ) ), 'originale vuoto: il campo della copia c e' );

/* 5. Fusione di due pezzi in uno con parole tutte diverse: il campo c e, ma il riferimento e dubbio, mai certo. */
$r = mee_lang_copia_allinea( array( 'Alpha beta gamma delta', 'Hello world again' ), array( 'Zzzz yyyy xxxx wwww' ) );
ok( 1 === count( $r ) && 'certo' !== $r[0]['stato'], 'fusione con parole diverse = mai certo' );

echo $ko ? "ROSSO: $ko\n" : "TUTTO VERDE: accoppiamento copia/originale\n";
exit( $ko ? 1 : 0 );
