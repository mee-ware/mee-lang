<?php
/* [01/12/2026] Revisione wordpress.org punto 2: l'hreflang NON bufferizza piu' la pagina.
   I tag si stampano direttamente durante wp_head; nessun ob_start, nessuna chiusura a shutdown. */
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['__azioni'] = array();
function add_action( $g, $f, $p = 10 ) { $GLOBALS['__azioni'][ $g ][] = $f; }
function add_filter() {}
function apply_filters() { return func_get_arg(1); }
function is_singular() { return true; }
function is_tax() { return false; }
function is_category() { return false; }
function is_tag() { return false; }
function mee_lang_post_corrente_id() { return 5; }
function mee_lang_links_traduzioni( $id ) { return array( 'en' => 'https://x/a/', 'it' => 'https://x/it/a/' ); }
function mee_lang_lingue_del_gruppo( $id ) { return array( 'en', 'it' ); }
function mee_lang_lingua_del_sito() { return 'en'; }
function mee_lang_hreflang_tags( $l, $t, $s ) { return '<link hreflang="it">'; }
if ( ! function_exists( 'mee_lang_lingue_attive' ) ) {
	function mee_lang_lingue_attive() {
		return array( 'en', 'it' );
	}
}
require dirname( __DIR__ ) . '/includes/hreflang-gancio.php';
$ko = 0;
function ok( $c, $d ) { global $ko; fwrite( STDOUT, ( $c ? '  ok   ' : '  NO   ' ) . $d . "\n" ); $ko += $c ? 0 : 1; }

// 1. Stampa diretta: nessun buffer aperto, i tag escono subito.
$livello_prima = ob_get_level();
ob_start();
mee_lang_stampa_hreflang();
$pagina = ob_get_clean();
ok( '<link hreflang="it">' === $pagina, 'i tag si stampano direttamente durante wp_head (' . $pagina . ')' );
ok( ob_get_level() === $livello_prima, 'non resta alcun buffer aperto dopo la stampa' );

// 2. Aggancio: solo wp_head, nessun shutdown.
ok( in_array( 'mee_lang_stampa_hreflang', isset( $GLOBALS['__azioni']['wp_head'] ) ? $GLOBALS['__azioni']['wp_head'] : array(), true ), 'la stampa e\' agganciata a wp_head' );
ok( ! isset( $GLOBALS['__azioni']['shutdown'] ) || ! in_array( 'mee_lang_hreflang_chiudi_tardi', $GLOBALS['__azioni']['shutdown'], true ), 'nessuna chiusura tardiva agganciata a shutdown' );
ok( ! function_exists( 'mee_lang_hreflang_apri' ) && ! function_exists( 'mee_lang_hreflang_chiudi' ), 'non esistono piu\' le funzioni di buffer apri/chiudi' );

// 3. La pagina che contiene gia\' un hreflang non viene toccata: nessun buffer da svuotare.
ob_start();
echo '<link hreflang="de" rel="alternate">';
mee_lang_stampa_hreflang();
$pagina = ob_get_clean();
ok( '<link hreflang="de" rel="alternate"><link hreflang="it">' === $pagina, 'la testa esistente resta intatta e i nostri tag si aggiungono' );

echo $ko ? "\n$ko prove ROSSE\n" : "\nTUTTO VERDE\n";
exit( $ko ? 1 : 0 );
