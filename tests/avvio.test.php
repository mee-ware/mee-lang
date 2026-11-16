<?php
/**
 * Arbitro dell'AVVIO del plugin: mee-lang.php carica davvero tutto?
 *
 * Perche' esiste (9/10/2026). Il giro su WordPress Playground ha trovato un
 * difetto che NESSUNA prova in PHP puro poteva vedere: includes/hreflang.php
 * non era caricato da mee-lang.php, quindi mee_lang_hreflang_tags() non
 * esisteva. Sul sito vero, appena il cliente aggiungeva la seconda lingua,
 * OGNI pagina andava in fatal error dentro wp_head (sito bianco). Le prove
 * erano tutte verdi perche' ognuna carica a mano i file che le servono: il
 * buco stava proprio nel file che nessuna prova apriva, mee-lang.php.
 *
 * Questo arbitro legge mee-lang.php con i token del PHP (non a occhio) e
 * pretende due cose:
 *   1. OGNI file di includes/ e' caricato (nessuno resta fuori);
 *   2. chi usa una funzione caricata DOPO di lui... non esiste: l'ordine dei
 *      caricamenti e' quello scritto, e hreflang.php viene prima del suo gancio.
 *
 * PHP puro, senza WordPress.
 */

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

/* Ogni file di includes/ comincia con "if ( ! defined( 'ABSPATH' ) ) exit;":
   senza questa riga la prova morirebbe in silenzio (exit 0) e sembrerebbe
   verde. E' successo davvero mentre si scriveva questo arbitro. */
define( 'ABSPATH', __DIR__ . '/' );

$avvio = (string) file_get_contents( __DIR__ . '/../mee-lang.php' );
$files = glob( __DIR__ . '/../includes/*.php' );
sort( $files );

/* I caricamenti veri: mee_lang_carica( 'x.php' ). Si leggono col motore del
   PHP, non con un'espressione regolare sopra il testo: un file citato in un
   commento non deve contare come caricato. */
$caricati = array();
$token    = token_get_all( $avvio );
$quanti   = count( $token );
for ( $i = 0; $i < $quanti; $i++ ) {
	if ( ! is_array( $token[ $i ] ) || T_STRING !== $token[ $i ][0] || 'mee_lang_carica' !== $token[ $i ][1] ) {
		continue;
	}
	/* Dopo il nome della funzione: '(' e spazi, poi la stringa fra apici. Se
	   prima arriva qualcos'altro non e' una chiamata semplice e si salta. */
	for ( $j = $i + 1; $j < $quanti; $j++ ) {
		$t = $token[ $j ];
		if ( is_array( $t ) && T_WHITESPACE === $t[0] ) { continue; }
		if ( is_array( $t ) && T_CONSTANT_ENCAPSED_STRING === $t[0] ) {
			$caricati[] = trim( $t[1], "'\"" );
			break;
		}
		if ( ! is_array( $t ) && '(' === $t ) { continue; }
		break;
	}
}

ok( count( $caricati ) > 5, 'mee-lang.php carica i suoi pezzi (' . count( $caricati ) . ' caricamenti letti)' );

/* 1. Nessun file di includes/ resta fuori. */
foreach ( $files as $percorso ) {
	$nome = basename( $percorso );
	ok( in_array( $nome, $caricati, true ), 'includes/' . $nome . ' e\' caricato da mee-lang.php' );
}

/* 2. Nessun caricamento inventato: se mee-lang.php chiede un file che non c'e',
   mee_lang_carica() lo salta in silenzio e il pezzo manca senza che nessuno
   se ne accorga. */
foreach ( $caricati as $nome ) {
	ok( is_readable( __DIR__ . '/../includes/' . $nome ), 'il file caricato includes/' . $nome . ' esiste davvero' );
}

/* 3. L'ordine che conta: il generatore dei tag PRIMA del suo gancio. */
$pos_hreflang = array_search( 'hreflang.php', $caricati, true );
$pos_gancio   = array_search( 'hreflang-gancio.php', $caricati, true );
ok( false !== $pos_hreflang && false !== $pos_gancio && $pos_hreflang < $pos_gancio, 'hreflang.php e\' caricato PRIMA di hreflang-gancio.php (il gancio chiama mee_lang_hreflang_tags)' );

/* E le lingue prima di tutti quelli che le chiamano. */
$pos_lingue = array_search( 'lingue.php', $caricati, true );
ok( 0 === $pos_lingue, 'lingue.php e\' il primo: tutti la chiamano' );

/* 4. La funzione che ha fatto il danno, se il file c'e': esiste davvero. */
require_once __DIR__ . '/../includes/hreflang.php';
ok( function_exists( 'mee_lang_hreflang_tags' ), 'mee_lang_hreflang_tags() esiste: e\' quella che sul sito vero mancava' );

/* 5. Due file non possono definire la stessa funzione. Il 16/11/2026
   includes/segmenti.php definiva mee_lang_url_trova(), lo stesso nome di
   includes/url.php ma con un'altra firma: il primo caricamento vinceva e la
   chiamata dell'editor andava in fatal error. Le prove erano verdi perche'
   ognuna caricava un file solo. */
$definizioni = array();
foreach ( $files as $percorso ) {
	$token  = token_get_all( (string) file_get_contents( $percorso ) );
	$quanti = count( $token );
	for ( $i = 0; $i < $quanti; $i++ ) {
		if ( ! is_array( $token[ $i ] ) || T_FUNCTION !== $token[ $i ][0] ) {
			continue;
		}
		for ( $j = $i + 1; $j < $quanti; $j++ ) {
			$t = $token[ $j ];
			if ( is_array( $t ) && T_WHITESPACE === $t[0] ) { continue; }
			if ( is_array( $t ) && T_STRING === $t[0] ) {
				$definizioni[ $t[1] ][] = basename( $percorso );
			}
			break;
		}
	}
}
$doppioni = 0;
foreach ( $definizioni as $nome => $dove ) {
	$dove = array_values( array_unique( $dove ) );
	if ( count( $dove ) > 1 ) {
		ok( false, 'la funzione ' . $nome . '() e\' definita in due file: ' . implode( ', ', $dove ) );
		$doppioni++;
	}
}
ok( 0 === $doppioni, 'nessuna funzione definita in due file di includes/' );

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
