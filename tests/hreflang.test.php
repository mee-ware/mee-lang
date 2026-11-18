<?php
/**
 * Arbitro per il generatore hreflang di mee-lang. E' PHP puro con qualche
 * funzione di WordPress finta (esc_url, esc_attr), come le prove di mee-table.
 * La funzione vera sta in includes/hreflang.php e la scrive il modello.
 *
 * Regola: hreflang solo se ci sono ALMENO DUE lingue con un indirizzo. Con una
 * lingua sola non si stampa niente (un sito monolingua non ha hreflang).
 */

define( 'ABSPATH', __DIR__ . '/' );
if ( ! function_exists( 'esc_url' ) )  { function esc_url( $u )  { return $u; } }
if ( ! function_exists( 'esc_attr' ) ) { function esc_attr( $s ) { return $s; } }

require __DIR__ . '/../includes/hreflang.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

// Due lingue con indirizzo: escono i due tag piu' x-default sul default.
$out = mee_lang_hreflang_tags(
	array( 'en', 'it' ),
	array( 'en' => 'https://site.test/', 'it' => 'https://site.test/it/' ),
	'en'
);
ok( strpos( $out, 'hreflang="en"' ) !== false && strpos( $out, 'https://site.test/' )  !== false, 'stampa il tag della lingua di default' );
ok( strpos( $out, 'hreflang="it"' ) !== false && strpos( $out, 'https://site.test/it/' ) !== false, 'stampa il tag della seconda lingua' );
ok( strpos( $out, 'hreflang="x-default"' ) !== false, 'stampa x-default' );
ok( substr_count( $out, 'rel="alternate"' ) === 3, 'tre tag in tutto: en, it, x-default' );

// x-default punta all'indirizzo della lingua di default.
ok( strpos( $out, 'hreflang="x-default" href="https://site.test/"' ) !== false, 'x-default punta alla lingua di default' );

// Una lingua sola: niente hreflang.
$una = mee_lang_hreflang_tags( array( 'en' ), array( 'en' => 'https://site.test/' ), 'en' );
ok( false !== strpos( $una, 'hreflang="en"' ), 'una lingua sola: la pagina indica se stessa (ordine 5/11)' );

// Una lingua dichiarata ma senza indirizzo per la seconda: conta chi ha l'indirizzo.
$mezza = mee_lang_hreflang_tags( array( 'en', 'it' ), array( 'en' => 'https://site.test/' ), 'en' );
ok( 1 === substr_count( $mezza, 'hreflang="en"' ) && false === strpos( $mezza, 'hreflang="it"' ), 'si scrive solo la lingua che ha un indirizzo' );

// Tre lingue: tre tag lingua piu' x-default.
$tre = mee_lang_hreflang_tags(
	array( 'en', 'it', 'fr' ),
	array( 'en' => 'https://s/', 'it' => 'https://s/it/', 'fr' => 'https://s/fr/' ),
	'en'
);
ok( substr_count( $tre, 'rel="alternate"' ) === 4, 'tre lingue: quattro tag (en, it, fr, x-default)' );

// [18/11/2026] Ordine del titolare: «se serve e ci conviene, facciamolo». x-default esce SEMPRE (Google lo raccomanda), anche con la vecchia opzione dell'import da WPML accesa.
if ( ! function_exists( 'get_option' ) ) { function get_option( $nome, $predefinito = false ) { return 'mee_lang_senza_x_default' === $nome ? 1 : $predefinito; } }
$sempre = mee_lang_hreflang_tags( array( 'en', 'it' ), array( 'en' => 'https://s/', 'it' => 'https://s/it/' ), 'en' );
ok( false !== strpos( $sempre, 'hreflang="x-default"' ), 'x-default esce anche con la vecchia opzione senza_x_default accesa' );

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
