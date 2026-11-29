<?php
/* [23/11/2026] Revisione wordpress.org: il buffer dell'hreflang (aperto a wp_head 0, chiuso a wp_head 999) si chiude
   solo se il livello di ob_get_level() e' quello che aveva subito dopo ob_start(). Se un altro componente ha aperto o
   chiuso un buffer in mezzo, i buffer degli altri non si toccano; il nostro, se resta aperto, si chiude a shutdown. */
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
function mee_lang_lingue_attive() { return array( 'en', 'it' ); }
function mee_lang_links_traduzioni( $id ) { return array( 'en' => 'https://x/a/', 'it' => 'https://x/it/a/' ); }
function mee_lang_lingue_del_gruppo( $id ) { return array( 'en', 'it' ); }
function mee_lang_lingua_del_sito() { return 'en'; }
function mee_lang_hreflang_tags( $l, $t, $s ) { return '<link hreflang="it">'; }
require dirname( __DIR__ ) . '/includes/hreflang-gancio.php';
$ko = 0;
function ok( $c, $d ) { global $ko; fwrite( STDOUT, ( $c ? '  ok   ' : '  NO   ' ) . $d . "\n" ); $ko += $c ? 0 : 1; }

// 1. Tutto normale: come prima, testa degli altri + nostri tag.
mee_lang_hreflang_memoria( true );
ob_start();
mee_lang_hreflang_apri(); echo '<meta a>'; mee_lang_stampa_hreflang(); mee_lang_hreflang_chiudi();
$pagina = ob_get_clean();
ok( '<meta a><link hreflang="it">' === $pagina, 'caso normale: stessa testa di prima (' . $pagina . ')' );
mee_lang_hreflang_memoria( true );
ob_start();
mee_lang_hreflang_apri(); mee_lang_stampa_hreflang(); echo '<link hreflang="de" rel="alternate">'; mee_lang_hreflang_chiudi();
$pagina = ob_get_clean();
ok( '<link hreflang="de" rel="alternate">' === $pagina, 'caso normale: con un altro hreflang i nostri si tolgono come prima' );

// 2. Un altro componente apre un buffer dopo il nostro e non lo chiude.
mee_lang_hreflang_memoria( true );
ob_start();
$base = ob_get_level();
mee_lang_hreflang_apri(); mee_lang_stampa_hreflang(); ob_start(); echo 'ALTRO'; mee_lang_hreflang_chiudi();
$livello = ob_get_level();
$altro   = ob_get_clean();
ok( $base + 2 === $livello && 'ALTRO' === $altro, 'buffer aperto da un altro in mezzo: non lo chiudiamo e non lo svuotiamo' );
echo $altro;
mee_lang_hreflang_chiudi_tardi();
ok( ob_get_level() === $base, 'il nostro buffer rimasto aperto si chiude a shutdown' );
$pagina = ob_get_clean();
ok( false !== strpos( $pagina, '<link hreflang="it">' ) && false !== strpos( $pagina, 'ALTRO' ), 'i nostri tag e la testa dell\'altro escono comunque' );
ok( in_array( 'mee_lang_hreflang_chiudi_tardi', isset( $GLOBALS['__azioni']['shutdown'] ) ? $GLOBALS['__azioni']['shutdown'] : array(), true ), 'la chiusura tardiva e\' agganciata a shutdown' );

// 3. Un altro componente chiude il nostro buffer prima di wp_head 999.
mee_lang_hreflang_memoria( true );
ob_start();
echo 'PAGINA';
$base = ob_get_level();
mee_lang_hreflang_apri(); mee_lang_stampa_hreflang(); $preso = ob_get_clean(); echo $preso; mee_lang_hreflang_chiudi();
$livello = ob_get_level();
$pagina  = ob_get_clean();
ok( $base === $livello && 'PAGINA<link hreflang="it">' === $pagina, 'nostro buffer chiuso da un altro: il buffer della pagina resta intero (' . $pagina . ')' );
echo $ko ? "\n$ko prove ROSSE\n" : "\nTUTTO VERDE\n";
exit( $ko ? 1 : 0 );
