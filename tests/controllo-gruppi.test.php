<?php
/**
 * Arbitro del controllo gruppi (includes/controllo-gruppi.php).
 */
define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['__locale']         = 'it_IT';
$GLOBALS['__opzioni']        = array();
$GLOBALS['__post']           = array();
$GLOBALS['__meta']           = array();
$GLOBALS['__prossimo_id']    = 100;
$GLOBALS['__permalink_base'] = 'https://sito.test';
$GLOBALS['__cestinati']      = array();
$GLOBALS['__termini']        = array();
$GLOBALS['__tassonomie']     = array();
$GLOBALS['__data_base']      = '2026-11-01 09:00:00';
$GLOBALS['__query_get_posts'] = 0;
$GLOBALS['__args_get_posts']  = array();

if ( ! function_exists( 'get_option' ) ) { function get_option( $n, $d = false ) { return $GLOBALS['__opzioni'][ $n ] ?? $d; } }
if ( ! function_exists( 'update_option' ) ) { function update_option( $n, $v ) { $GLOBALS['__opzioni'][ $n ] = $v; return true; } }
if ( ! function_exists( 'get_locale' ) ) { function get_locale() { return $GLOBALS['__locale']; } }
if ( ! function_exists( 'apply_filters' ) ) { function apply_filters( $t, $v ) { return $v; } }
if ( ! function_exists( 'add_filter' ) ) { function add_filter( $t, $c, $p = 10, $a = 1 ) { return true; } }
if ( ! function_exists( 'add_action' ) ) { function add_action( $t, $c, $p = 10, $a = 1 ) { return true; } }
if ( ! function_exists( 'do_action' ) ) { function do_action( $t ) { return null; } }
if ( ! function_exists( 'has_filter' ) ) { function has_filter( $t, $c = false ) { return false; } }
if ( ! function_exists( 'is_wp_error' ) ) { function is_wp_error( $t ) { return false; } }
if ( ! function_exists( 'esc_url' ) ) { function esc_url( $u ) { return $u; } }
if ( ! function_exists( '__' ) ) { function __( $text, $domain = null ) { return $text; } }
if ( ! function_exists( 'esc_attr' ) ) { function esc_attr( $s ) { return $s; } }
if ( ! function_exists( 'esc_html' ) ) { function esc_html( $s ) { return $s; } }
if ( ! function_exists( 'sanitize_key' ) ) { function sanitize_key( $k ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $k ) ); } }
if ( ! function_exists( 'sanitize_text_field' ) ) { function sanitize_text_field( $t ) { return trim( (string) $t ); } }
if ( ! function_exists( 'wp_unslash' ) ) { function wp_unslash( $v ) { return is_string( $v ) ? stripslashes( $v ) : $v; } }
if ( ! function_exists( 'sanitize_title' ) ) { function sanitize_title( $t ) { return strtolower( preg_replace( '/[^a-z0-9\-]+/i', '-', (string) $t ) ); } }
if ( ! function_exists( 'maybe_unserialize' ) ) { function maybe_unserialize( $v ) { return $v; } }
if ( ! function_exists( 'wp_strip_all_tags' ) ) { function wp_strip_all_tags( $t ) { return strip_tags( (string) $t ); } }
if ( ! function_exists( 'selected' ) ) { function selected( $a, $b, $e = true ) { return (string) $a === (string) $b ? ' selected="selected"' : ''; } }
if ( ! function_exists( 'current_user_can' ) ) { function current_user_can( $cap, $id = 0 ) { return ! in_array( (int) $id, $GLOBALS['__vietati'] ?? array(), true ) && ! in_array( $cap, $GLOBALS['__caps_no'] ?? array(), true ); } }
if ( ! function_exists( 'get_the_title' ) ) { function get_the_title( $id = 0 ) { $p = $GLOBALS['__post'][ (int) $id ] ?? null; return $p ? (string) $p->post_title : ''; } }
if ( ! function_exists( 'admin_url' ) ) { function admin_url( $path = '' ) { return 'https://sito.test/wp-admin/' . ltrim( (string) $path, '/' ); } }
if ( ! function_exists( 'get_post' ) ) {
	function get_post( $id = 0 ) {
		$id = (int) $id;
		if ( $id <= 0 ) { return null; }
		return $GLOBALS['__post'][ $id ] ?? null;
	}
}
if ( ! function_exists( 'get_post_status' ) ) {
	function get_post_status( $id ) {
		$p = $GLOBALS['__post'][ (int) $id ] ?? null;
		return $p ? (string) $p->post_status : false;
	}
}
if ( ! function_exists( 'get_post_type' ) ) {
	function get_post_type( $id ) {
		$p = $GLOBALS['__post'][ (int) $id ] ?? null;
		return $p ? (string) $p->post_type : false;
	}
}
if ( ! function_exists( 'get_post_meta' ) ) {
	function get_post_meta( $id, $chiave = '', $singolo = false ) {
		$id    = (int) $id;
		$tutti = $GLOBALS['__meta'][ $id ] ?? array();
		if ( '' === $chiave ) { return $tutti; }
		$valori = $tutti[ $chiave ] ?? array();
		if ( ! $singolo ) { return $valori; }
		return empty( $valori ) ? '' : $valori[0];
	}
}
if ( ! function_exists( 'update_post_meta' ) ) {
	function update_post_meta( $id, $chiave, $valore ) {
		$GLOBALS['__meta'][ (int) $id ][ (string) $chiave ] = array( $valore );
		return true;
	}
}
if ( ! function_exists( 'delete_post_meta' ) ) {
	function delete_post_meta( $id, $chiave ) {
		unset( $GLOBALS['__meta'][ (int) $id ][ (string) $chiave ] );
		return true;
	}
}
if ( ! function_exists( 'get_posts' ) ) {
	function get_posts( $args = array() ) {
		$ids = array();
		foreach ( array_keys( $GLOBALS['__post'] ) as $id ) {
			$ids[] = (int) $id;
		}
		return $ids;
	}
}
/* Finti di WordPress per la prova del Correggi tutti: stanno qui, mai nel plugin (check_ajax_referer finto spegnerebbe il controllo vero). */
if ( ! function_exists( 'absint' ) ) { function absint( $v ) { return abs( (int) $v ); } }
if ( ! function_exists( 'esc_js' ) ) { function esc_js( $text ) { return str_replace( array( "\\\\", "'" ), array( "\\\\\\\\", "\\\\'" ), (string) $text ); } }
if ( ! function_exists( 'wp_json_encode' ) ) { function wp_json_encode( $data, $flags = 0, $depth = 512 ) { return json_encode( $data ); } }
if ( ! function_exists( 'wp_send_json_success' ) ) { function wp_send_json_success( $data = null, $status_code = null ) { $GLOBALS['__json_success'] = $data; return $data; } }
if ( ! function_exists( 'wp_send_json_error' ) ) { function wp_send_json_error( $data = null, $status_code = null ) { $GLOBALS['__json_error'] = array( 'data' => $data, 'status' => $status_code ); return $data; } }
if ( ! function_exists( 'check_ajax_referer' ) ) { function check_ajax_referer( $action = '-1', $query_arg = false, $die = true ) { return true; } }
if ( ! function_exists( 'wp_die' ) ) { function wp_die( $message = '', $title = '', $args = array() ) { throw new RuntimeException( (string) $message ); } }
if ( ! function_exists( 'wp_safe_redirect' ) ) { function wp_safe_redirect( $location, $status = 302 ) { $GLOBALS['__redirect'] = $location; return true; } }
if ( ! function_exists( 'sanitize_key' ) ) { function sanitize_key( $k ) { return strtolower( preg_replace( '/[^a-z0-9_\\-]/i', '', (string) $k ) ); } }
if ( ! function_exists( 'get_transient' ) ) { function get_transient( $n ) { return $GLOBALS['__transient'][ $n ] ?? false; } }
if ( ! function_exists( 'set_transient' ) ) { function set_transient( $n, $v, $t = 0 ) { $GLOBALS['__transient'][ $n ] = $v; return true; } }
if ( ! function_exists( 'delete_transient' ) ) { function delete_transient( $n ) { unset( $GLOBALS['__transient'][ $n ] ); return true; } }
if ( ! function_exists( 'esc_html__' ) ) { function esc_html__( $t, $d = null ) { return $t; } }
require __DIR__ . '/../includes/lingue.php';
require __DIR__ . '/../includes/relazioni.php';
require __DIR__ . '/../includes/controllo-gruppi.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

/* [free-bilingue] Il Free non ha una lista di lingue: ha la lingua del sito
   (it) e UNA lingua di traduzione, salvata in mee_lang_lingua_traduzione.
   mee_lang_controllo_gruppi_lingue_attive() legge da li', non piu' da
   mee_lang_lingue. */
function ml_lingue( $lingue ) {
	$sito = 'it';
	$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = '';
	foreach ( $lingue as $l ) {
		if ( (string) $l !== $sito ) {
			$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = (string) $l;
			return;
		}
	}
}

/* Helper per creare un post. */
function crea_post( $id, $titolo, $contenuto, $lingua ) {
	$GLOBALS['__post'][ $id ] = (object) array(
		'ID' => $id, 'post_type' => 'page', 'post_status' => 'publish',
		'post_title' => $titolo, 'post_content' => $contenuto, 'post_excerpt' => '', 'post_name' => sanitize_title( $titolo ),
		'post_author' => 1, 'post_modified_gmt' => $GLOBALS['__data_base'],
	);
	update_post_meta( $id, 'mee_lang', $lingua );
}

$blk = function ( $n, $extra = '' ) {
	$s = '';
	for ( $i = 0; $i < $n; $i++ ) {
		$s .= "<!-- wp:paragraph -->\n<p>" . $extra . str_repeat( 'x', 10 ) . "</p>\n<!-- /wp:paragraph -->\n";
	}
	return $s;
};

$home_it_content = $blk( 7, 'homeit' );
$home_en_content = $blk( 6, 'homeen' );
$suspect_content = "<!-- wp:shortcode -->\n[mee-table]\n<!-- /wp:shortcode -->\n";
$prenota_content = $blk( 2, 'prenota' ) . $suspect_content;
$book_content = $suspect_content;

$home_it = 10; $home_en = 20; $res_de = 30; $res_nl = 40; $res_es = 50;
$book = 70; $prenota = 60;

crea_post( $home_it, 'Home', $home_it_content, 'it' );
crea_post( $home_en, 'Home', $home_en_content, 'en' );
crea_post( $res_de, 'Reservieren', $suspect_content, 'de' );
crea_post( $res_nl, 'Reserveer', $suspect_content, 'nl' );
crea_post( $res_es, 'Reservar', $suspect_content, 'es' );
crea_post( $book, 'Book', $book_content, 'en' );
crea_post( $prenota, 'Prenota', $prenota_content, 'it' );

$gruppo_home = array( 'it' => $home_it, 'en' => $home_en, 'de' => $res_de, 'nl' => $res_nl, 'es' => $res_es );
mee_lang_scrivi_gruppo( $gruppo_home );

$gruppo_book = array( 'en' => $book );
mee_lang_scrivi_gruppo( $gruppo_book );
$gruppo_prenota = array( 'it' => $prenota );
mee_lang_scrivi_gruppo( $gruppo_prenota );

$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'it', 'en', 'de', 'nl', 'es' );

$problemi = mee_lang_controllo_gruppi();
ok( is_array( $problemi ), 'la funzione torna un array' );
ok( count( $problemi ) >= 1, 'racconta almeno un problema' );

$trovato = '';
foreach ( $problemi as $p ) {
	if ( isset( $p['proposta'] ) ) { $trovato .= ' ' . $p['proposta']; }
	if ( isset( $p['testo'] ) ) { $trovato .= ' ' . $p['testo']; }
	if ( isset( $p['gruppi'] ) ) { $trovato .= ' ' . $p['gruppi']; }
}
ok( strpos( $trovato, 'Home it+en' ) !== false, 'propone Home it+en' );
foreach ( array( 'Prenota it', 'Book en', 'Reservieren de', 'Reserveer nl', 'Reservar es' ) as $pezzo ) {
	ok( strpos( $trovato, $pezzo ) !== false, 'nella proposta di Prenota c\'e\' ' . $pezzo );
}
ok( strpos( $trovato, 'manca una lingua' ) === false, 'nessun avviso doppio sui gruppi che la proposta gia\' sistema' );

/* [23/11/2026] Revisione wordpress.org: senza edit_post su una delle pagine «Correggi così» non scrive niente. */
$prima_meta_cg = $GLOBALS['__meta'];
$GLOBALS['__vietati'] = array( (int) $book );
$fatte_cg = 0;
foreach ( $problemi as $p ) {
	if ( ! empty( $p['applica'] ) && false !== strpos( (string) ( $p['proposta'] ?? '' ) . (string) ( $p['testo'] ?? '' ) . (string) ( $p['gruppi'] ?? '' ), 'Book' ) ) {
		$fatte_cg += mee_lang_controllo_gruppi_applica( $p['chiave'] );
	}
}
$GLOBALS['__vietati'] = array();
$g_cg = mee_lang_gruppo( $prenota );
ok( 0 === $fatte_cg && ! isset( $g_cg['en'] ), 'senza permesso su Book la correzione del gruppo Prenota non tocca niente' );
foreach ( array( (int) $book, (int) $prenota ) as $id_cg ) {
	ok( ( $prima_meta_cg[ $id_cg ] ?? array() ) === ( $GLOBALS['__meta'][ $id_cg ] ?? array() ), 'meta della pagina ' . $id_cg . ' invariati' );
}

/* «Correggi così» deve cambiare davvero i gruppi. */
foreach ( $problemi as $p ) {
	if ( ! empty( $p['applica'] ) ) {
		mee_lang_controllo_gruppi_applica( $p['chiave'] );
	}
}
$g = mee_lang_gruppo( $prenota );
ok( isset( $g['de'], $g['nl'], $g['es'] ) && (int) $g['de'] === (int) $res_de, 'dopo «Correggi così» Prenota ha de, nl, es' );
ok( isset( $g['en'] ) && (int) $g['en'] === (int) $book, 'dopo «Correggi così» Book e\' l\'inglese di Prenota' );
$h = mee_lang_gruppo( $home_it );
ok( ! isset( $h['de'] ) && isset( $h['en'] ), 'dopo «Correggi così» la Home resta solo italiano e inglese' );

/* [ reset per copione isolata Gift Card (caso 1): nessun problema ] */
function ml_reset_scenario() {
	$GLOBALS['__post']          = array();
	$GLOBALS['__meta']          = array();
	$GLOBALS['__opzioni']       = array();
	$GLOBALS['__prossimo_id']   = 100;
	$GLOBALS['__cestinati']     = array();
	$GLOBALS['__termini']       = array();
	$GLOBALS['__tassonomie']    = array();
	unset( $GLOBALS['mee_lang_controllo_fonte'] );
	unset( $GLOBALS['mee_lang_controllo_lingua'] );
	unset( $GLOBALS['mee_lang_controllo_forced_empty'] );
}
unset( $GLOBALS['mee_lang_controllo_fonte'] );
unset( $GLOBALS['mee_lang_controllo_lingua'] );
unset( $GLOBALS['mee_lang_controllo_forced_empty'] );

/* Caso 1: Gift Card, sette lingue, solo shortcode: nessun problema. */
ml_reset_scenario();
$gc_content = '<!-- wp:shortcode -->\n[mee-table card="gift"]\n<!-- /wp:shortcode -->\n';
crea_post( 10, 'Gift Card', $gc_content, 'it' );
crea_post( 20, 'Gift Card', $gc_content, 'en' );
crea_post( 30, 'Gift Card', $gc_content, 'de' );
crea_post( 40, 'Gift Card', $gc_content, 'es' );
crea_post( 50, 'Gift Card', $gc_content, 'fr' );
crea_post( 60, 'Gift Card', $gc_content, 'nl' );
crea_post( 70, 'Gift Card', $gc_content, 'pt-pt' );
mee_lang_scrivi_gruppo( array( 'it' => 10, 'en' => 20, 'de' => 30, 'es' => 40, 'fr' => 50, 'nl' => 60, 'pt-pt' => 70 ) );
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'it', 'en', 'de', 'es', 'fr', 'nl', 'pt-pt' );
$problemi_gc = mee_lang_controllo_gruppi();
$testo_gc = '';
foreach ( $problemi_gc as $p ) {
	if ( isset( $p['proposta'] ) ) { $testo_gc .= ' ' . $p['proposta']; }
	if ( isset( $p['testo'] ) )   { $testo_gc .= ' ' . $p['testo']; }
	if ( isset( $p['gruppi'] ) )  { $testo_gc .= ' ' . $p['gruppi']; }
}
ok( empty( $problemi_gc ), 'Gift Card con sole lingue e solo shortcode: nessun problema' );
ok( strpos( $testo_gc, 'Gift Card' ) === false || empty( $problemi_gc ), 'Gift Card non viene segnalata' );

/* Caso 3: lingua mancante usa il titolo della pagina, mai "Gruppo". */
ml_reset_scenario();
$blk = function ( $n, $extra = '' ) {
	$s = '';
	for ( $i = 0; $i < $n; $i++ ) {
		$s .= "<!-- wp:paragraph -->\n<p>" . $extra . str_repeat( 'x', 10 ) . "</p>\n<!-- /wp:paragraph -->\n";
	}
	return $s;
};
crea_post( 10, 'Contatti', $blk( 2, 'a' ), 'it' );
crea_post( 20, 'Contatti', $blk( 2, 'a' ), 'en' );
crea_post( 30, 'About',    $blk( 3, 'b' ), 'it' );
mee_lang_scrivi_gruppo( array( 'it' => 10, 'en' => 20 ) );
mee_lang_scrivi_gruppo( array( 'it' => 30 ) );
ml_lingue( array( 'it', 'en' ) );
$problemi_miss = mee_lang_controllo_gruppi();
$testo_miss = '';
foreach ( $problemi_miss as $p ) {
	if ( isset( $p['proposta'] ) ) { $testo_miss .= ' ' . $p['proposta']; }
	if ( isset( $p['testo'] ) )   { $testo_miss .= ' ' . $p['testo']; }
}
ok( strpos( $testo_miss, 'Gruppo' ) === false, 'lingua mancante: mai la parola Gruppo' );
ok( strpos( $testo_miss, 'About' ) !== false, 'lingua mancante: usa il titolo della pagina' );

// SOLO-PRO /* Caso 2: Book senza lingua viene proposto come la lingua mancante.
// SOLO-PRO    Il Free e' bilingue (sito + una traduzione): uno scenario con de/nl/es
// SOLO-PRO    non esiste nel Free. */
// SOLO-PRO ml_reset_scenario();
// SOLO-PRO $blk = function ( $n, $extra = '' ) {
// SOLO-PRO 	$s = '';
// SOLO-PRO 	for ( $i = 0; $i < $n; $i++ ) {
// SOLO-PRO 		$s .= "<!-- wp:paragraph -->\n<p>" . $extra . str_repeat( 'x', 10 ) . "</p>\n<!-- /wp:paragraph -->\n";
// SOLO-PRO 	}
// SOLO-PRO 	return $s;
// SOLO-PRO };
// SOLO-PRO $suspect_content = "<!-- wp:shortcode -->\n[mee-table]\n<!-- /wp:shortcode -->\n";
// SOLO-PRO $home_it_content = $blk( 7, 'homeit' );
// SOLO-PRO $home_en_content = $blk( 6, 'homeen' );
// SOLO-PRO $prenota_content = $blk( 2, 'prenota' ) . $suspect_content;
// SOLO-PRO 
// SOLO-PRO crea_post( 10, 'Home', $home_it_content, 'it' );
// SOLO-PRO crea_post( 20, 'Home', $home_en_content, 'en' );
// SOLO-PRO crea_post( 30, 'Reservieren', $suspect_content, 'de' );
// SOLO-PRO crea_post( 40, 'Reserveer', $suspect_content, 'nl' );
// SOLO-PRO crea_post( 50, 'Reservar', $suspect_content, 'es' );
// SOLO-PRO crea_post( 60, 'Prenota', $prenota_content, 'it' );
// SOLO-PRO crea_post( 70, 'Book', $suspect_content, '' );
// SOLO-PRO mee_lang_scrivi_gruppo( array( 'it' => 10, 'en' => 20, 'de' => 30, 'nl' => 40, 'es' => 50 ) );
// SOLO-PRO mee_lang_scrivi_gruppo( array( 'it' => 60 ) );
// SOLO-PRO // Book resta senza gruppo scritto: orfano senza lingua.
// SOLO-PRO $GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'it', 'en', 'de', 'nl', 'es' );
// SOLO-PRO 
// SOLO-PRO $problemi_book = mee_lang_controllo_gruppi();
// SOLO-PRO $testo_book = '';
// SOLO-PRO foreach ( $problemi_book as $p ) {
// SOLO-PRO 	if ( isset( $p['proposta'] ) ) { $testo_book .= ' ' . $p['proposta']; }
// SOLO-PRO 	if ( isset( $p['testo'] ) )   { $testo_book .= ' ' . $p['testo']; }
// SOLO-PRO 	if ( isset( $p['gruppi'] ) )  { $testo_book .= ' ' . $p['gruppi']; }
// SOLO-PRO }
// SOLO-PRO echo "BOOKTROVATO: $testo_book\n";
// SOLO-PRO ok( strpos( $testo_book, 'Book en' ) !== false, 'Book senza lingua viene proposto come en' );

/* Caso A: Gift Card con blocchi diversi ma nessun testo visibile: nessun sospetto. */
ml_reset_scenario();
$gc_base = "<!-- wp:paragraph -->\n<p></p>\n<!-- /wp:paragraph -->\n<!-- wp:shortcode -->\n[mee-table-giftcard-page]\n<!-- /wp:shortcode -->\n";
$gc_mem  = "<!-- wp:shortcode -->\n[mee-table-giftcard-page]\n<!-- /wp:shortcode -->\n";
crea_post( 10, 'Gift Card', $gc_base, 'it' );
crea_post( 20, 'Gift Card', $gc_mem,  'en' );
crea_post( 30, 'Gift Card', $gc_mem,  'de' );
mee_lang_scrivi_gruppo( array( 'it' => 10, 'en' => 20, 'de' => 30 ) );
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'it', 'en', 'de' );
$problemi_gcb = mee_lang_controllo_gruppi();
ok( empty( $problemi_gcb ), 'Gift Card con blocchi diversi ma senza testo visibile: nessun problema' );

/* Caso B: bozza vuota (senza titolo e senza testo): nessun "manca una lingua". */
ml_reset_scenario();
$blk = function ( $n, $extra = '' ) {
	$s = '';
	for ( $i = 0; $i < $n; $i++ ) {
		$s .= "<!-- wp:paragraph -->\n<p>" . $extra . str_repeat( 'x', 10 ) . "</p>\n<!-- /wp:paragraph -->\n";
	}
	return $s;
};
crea_post( 10, 'Contatti', $blk( 2, 'a' ), 'it' );
crea_post( 20, 'Contatti', $blk( 2, 'a' ), 'en' );
crea_post( 4242, '', ' ', 'it' );
mee_lang_scrivi_gruppo( array( 'it' => 10, 'en' => 20 ) );
mee_lang_scrivi_gruppo( array( 'it' => 4242 ) );
ml_lingue( array( 'it', 'en' ) );
$problemi_bv = mee_lang_controllo_gruppi();
$testo_bv = '';
foreach ( $problemi_bv as $p ) {
	if ( isset( $p['proposta'] ) ) { $testo_bv .= ' ' . $p['proposta']; }
	if ( isset( $p['testo'] ) )   { $testo_bv .= ' ' . $p['testo']; }
	if ( isset( $p['gruppi'] ) )  { $testo_bv .= ' ' . $p['gruppi']; }
}
ok( strpos( $testo_bv, 'manca una lingua' ) === false || strpos( $testo_bv, '4242' ) === false, 'bozza vuota non genera avviso di lingua mancante' );

// SOLO-PRO /* Caso AFTER-import: gruppi gia' adottati da mee-lang (meta propri), nessuna fonte.
// SOLO-PRO    Book ha preso la lingua del sito (it) come Prenota: stessa lingua due volte,
// SOLO-PRO    quindi uno dei due e' «lingua da scegliere». Richiede de/nl/es: solo Pro. */
// SOLO-PRO ml_reset_scenario();
// SOLO-PRO $blk = function ( $n, $extra = '' ) {
// SOLO-PRO 	$s = '';
// SOLO-PRO 	for ( $i = 0; $i < $n; $i++ ) {
// SOLO-PRO 		$s .= "<!-- wp:paragraph -->\n<p>" . $extra . str_repeat( 'x', 10 ) . "</p>\n<!-- /wp:paragraph -->\n";
// SOLO-PRO 	}
// SOLO-PRO 	return $s;
// SOLO-PRO };
// SOLO-PRO $suspect_content = "<!-- wp:shortcode -->\n[mee-table]\n<!-- /wp:shortcode -->\n";
// SOLO-PRO $home_it_content = $blk( 7, 'homeit' );
// SOLO-PRO $home_en_content = $blk( 6, 'homeen' );
// SOLO-PRO $prenota_content = $blk( 2, 'prenota' ) . $suspect_content;
// SOLO-PRO 
// SOLO-PRO crea_post( 10, 'Home', $home_it_content, 'it' );
// SOLO-PRO crea_post( 20, 'Home', $home_en_content, 'en' );
// SOLO-PRO crea_post( 30, 'Reservieren', $suspect_content, 'de' );
// SOLO-PRO crea_post( 40, 'Reserveer', $suspect_content, 'nl' );
// SOLO-PRO crea_post( 50, 'Reservar', $suspect_content, 'es' );
// SOLO-PRO crea_post( 60, 'Prenota', $prenota_content, 'it' );
// SOLO-PRO crea_post( 70, 'Book', $suspect_content, 'it' );
// SOLO-PRO 
// SOLO-PRO mee_lang_scrivi_gruppo( array( 'it' => 10, 'en' => 20, 'de' => 30, 'nl' => 40, 'es' => 50 ) );
// SOLO-PRO mee_lang_scrivi_gruppo( array( 'it' => 60 ) );
// SOLO-PRO mee_lang_scrivi_gruppo( array( 'it' => 70 ) );
// SOLO-PRO 
// SOLO-PRO $GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'it', 'en', 'de', 'nl', 'es' );
// SOLO-PRO 
// SOLO-PRO $problemi_after = mee_lang_controllo_gruppi();
// SOLO-PRO $testo_after = '';
// SOLO-PRO foreach ( $problemi_after as $p ) {
// SOLO-PRO 	if ( isset( $p['proposta'] ) ) { $testo_after .= ' ' . $p['proposta']; }
// SOLO-PRO 	if ( isset( $p['testo'] ) )   { $testo_after .= ' ' . $p['testo']; }
// SOLO-PRO 	if ( isset( $p['gruppi'] ) )  { $testo_after .= ' ' . $p['gruppi']; }
// SOLO-PRO }
// SOLO-PRO ok( ! empty( $problemi_after ), 'after import: la check propone comunque' );
// SOLO-PRO ok( strpos( $testo_after, 'Home it+en' ) !== false, 'after import: Home it+en' );
// SOLO-PRO foreach ( array( 'Prenota it', 'Reservieren de', 'Reserveer nl', 'Reservar es', 'Book choose language' ) as $pezzo ) {
// SOLO-PRO 	ok( strpos( $testo_after, $pezzo ) !== false, "after import: nella proposta c'e " . $pezzo );
// SOLO-PRO }


/* [compito piu-lingue] Una pagina con blocchi in italiano, inglese e tedesco
   (ciascuno almeno il 20%) e' un problema: Google chiede una sola lingua. */
ml_reset_scenario();
$piu_content = "<!-- wp:paragraph -->\n<p>Il gatto non e molto simpatico, ma questo libro e per te e per tutti noi amici cari</p>\n<!-- /wp:paragraph -->\n"
	. "<!-- wp:paragraph -->\n<p>The cat is on the table and this book is for you and all of us friends here</p>\n<!-- /wp:paragraph -->\n"
	. "<!-- wp:paragraph -->\n<p>Der Hund ist nicht gross und die Katze ist auch da und dieses Buch ist fuer alle unsere Freunde hier</p>\n<!-- /wp:paragraph -->\n";
crea_post( 501, 'Pagina piu lingue', $piu_content, 'it' );
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'it', 'en', 'de' );
$problemi_piu = mee_lang_controllo_gruppi();
$trovato_piu_tipo = false;
$quante_piu = 0;
$trovato_piu_testo = '';
foreach ( $problemi_piu as $p ) {
	if ( isset( $p['tipo'] ) && 'piu_lingue_pagina' === (string) $p['tipo'] ) {
		$trovato_piu_tipo = true;
		$quante_piu++;
	}
	if ( isset( $p['testo'] ) ) { $trovato_piu_testo .= ' ' . $p['testo']; }
	if ( isset( $p['perche'] ) ) { $trovato_piu_testo .= ' ' . $p['perche']; }
}
/* [9/11/2026] Spento per ordine del titolare: segnalava titoli di mostre e nomi
   propri come lingue sbagliate. Ora la pagina in 3 lingue NON produce l'avviso. */
ok( ! $trovato_piu_tipo, 'pagina con blocchi in 3 lingue: avviso spento, nessun falso allarme' );
ok( 0 === $quante_piu, 'pagina in 3 lingue: nessun avviso (spento)' );
ok( false === strpos( $trovato_piu_testo, 'several languages' ), 'pagina con blocchi in 3 lingue: il testo non compare piu, avviso spento' );

/* Una sola lingua piu' una frase inglese corta: nessun problema. */
ml_reset_scenario();
$piu_content2 = "<!-- wp:paragraph -->\n<p>Il gatto non e molto simpatico, ma questo libro e per te e per tutti noi amici cari</p>\n<!-- /wp:paragraph -->\n"
	. "<!-- wp:paragraph -->\n<p>Hello world</p>\n<!-- /wp:paragraph -->\n";
crea_post( 502, 'Pagina una lingua', $piu_content2, 'it' );
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'it', 'en', 'de' );
$problemi_piu2 = mee_lang_controllo_gruppi();
$trovato_piu_tipo2 = false;
foreach ( $problemi_piu2 as $p ) {
	if ( isset( $p['tipo'] ) && 'piu_lingue_pagina' === (string) $p['tipo'] ) {
		$trovato_piu_tipo2 = true;
	}
}
ok( ! $trovato_piu_tipo2, 'una lingua piu frase inglese corta: nessun problema piu_lingue_pagina' );

/* «Correggi tutti»: tre problemi correggibili e uno piu_lingue_pagina. */
ml_reset_scenario();
$blk = function ( $n, $extra = '' ) {
	$s = '';
	for ( $i = 0; $i < $n; $i++ ) {
		$s .= "<!-- wp:paragraph -->\n<p>" . $extra . str_repeat( 'x', 10 ) . "</p>\n<!-- /wp:paragraph -->\n";
	}
	return $s;
};
$suspect_content = "<!-- wp:shortcode -->\n[mee-table]\n<!-- /wp:shortcode -->\n";
$home_it_content = $blk( 7, 'homeit' );
$home_en_content = $blk( 6, 'homeen' );
$prenota_content = $blk( 2, 'prenota' ) . $suspect_content;
crea_post( 10, 'Home', $home_it_content, 'it' );
crea_post( 20, 'Home', $home_en_content, 'en' );
crea_post( 30, 'Reservieren', $suspect_content, 'de' );
crea_post( 40, 'Reserveer', $suspect_content, 'nl' );
crea_post( 50, 'Reservar', $suspect_content, 'es' );
crea_post( 60, 'Prenota', $prenota_content, 'it' );
crea_post( 70, 'Book', $suspect_content, '' );
mee_lang_scrivi_gruppo( array( 'it' => 10, 'en' => 20, 'de' => 30, 'nl' => 40, 'es' => 50 ) );
mee_lang_scrivi_gruppo( array( 'it' => 60 ) );
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'it', 'en', 'de', 'nl', 'es' );

$piu_content_ct = "<!-- wp:paragraph -->\n<p>Il gatto non e molto simpatico, ma questo libro e per te e per tutti noi amici cari</p>\n<!-- /wp:paragraph -->\n"
	. "<!-- wp:paragraph -->\n<p>The cat is on the table and this book is for you and all of us friends here</p>\n<!-- /wp:paragraph -->\n"
	. "<!-- wp:paragraph -->\n<p>Der Hund ist nicht gross und die Katze ist auch da und dieses Buch ist fuer alle unsere Freunde hier</p>\n<!-- /wp:paragraph -->\n";
crea_post( 501, 'Pagina piu lingue', $piu_content_ct, 'it' );

$problemi_ct = mee_lang_controllo_gruppi();
$piu_chiave_ct = '';
$n_correggibili_ct = 0;
$n_piu_ct = 0;
foreach ( $problemi_ct as $pc ) {
	if ( isset( $pc['tipo'] ) && 'piu_lingue_pagina' === (string) $pc['tipo'] ) {
		$n_piu_ct++;
		$piu_chiave_ct = isset( $pc['chiave'] ) ? (string) $pc['chiave'] : '';
	} else {
		$n_correggibili_ct++;
	}
}
ok( 0 === $n_piu_ct, 'correggi tutti: nessun problema piu_lingue_pagina (spento)' );
ok( $n_correggibili_ct >= 1, 'correggi tutti: i problemi correggibili sono separati dal piu_lingue' );
$chiavi_correggibili_ct = mee_lang_controllo_gruppi_chiavi_correggibili( $problemi_ct );
ok( ! in_array( $piu_chiave_ct, $chiavi_correggibili_ct, true ), 'correggi tutti: la chiave piu_lingue_pagina e\' esclusa' );
ok( count( $chiavi_correggibili_ct ) === $n_correggibili_ct, 'correggi tutti: chiavi correggibili tante quanti i problemi correggibili' );

/* Prima dello stop salviamo la chiave piu. */
mee_lang_controllo_gruppi_correggi_tutti();
$rimanenti_ct = mee_lang_controllo_gruppi();
$piu_restato_ct = false;
foreach ( $rimanenti_ct as $pr ) {
	if ( isset( $pr['chiave'] ) && (string) $pr['chiave'] === $piu_chiave_ct ) {
		$piu_restato_ct = true;
	}
}
ok( ! $piu_restato_ct, 'correggi tutti: il problema piu_lingue_pagina non nasce nemmeno' );

/* [19/11/2026] La carta «categorie in copia per lingua» compare nel controllo e il suo Fix fonde. */
if ( true ) { /* dentro un if: definite solo da qui in poi, non dall'inizio del file */
	function mee_lang_termini_doppi_problema() { return array( 'chiave' => 'termini_doppi', 'tipo' => 'termini_doppi', 'testo' => 'x' ); }
	function mee_lang_fondi_tutti_i_termini() { return 3; }
}
$chiavi_td = array_column( mee_lang_controllo_gruppi(), 'chiave' );
ok( in_array( 'termini_doppi', $chiavi_td, true ), 'il controllo struttura mostra la carta delle categorie in copia per lingua' );
ok( 3 === mee_lang_controllo_gruppi_applica( 'termini_doppi' ), 'il Fix della carta fonde le categorie' );

/* Le azioni finiscono con exit: il controllo gira nello shutdown. "Leave as is" deve
   buttare la cache dei 5 minuti e tornare alla scheda Importa, se no sembra che non faccia niente. */
register_shutdown_function( function () {
	global $ko;
	ok( ! isset( $GLOBALS['__transient']['mee_lang_controllo_gruppi_cache'] ), 'lascia com\'e\': la cache del controllo e\' buttata' );
	ok( false !== strpos( (string) ( $GLOBALS['__redirect'] ?? '' ), 'scheda=importa' ), 'lascia com\'e\': si torna alla scheda Importa' );
	ok( in_array( 'chiave_x', (array) get_option( 'mee_lang_controllo_gruppi_dismissed', array() ), true ), 'lascia com\'e\': la chiave e\' salvata' );
	echo "\n";
	exit( $ko > 0 ? 1 : 0 );
} );
/* Stubs for WooCommerce / archive checks */
if ( ! function_exists( 'mee_lang_woo_negozio_c_e' ) ) { function mee_lang_woo_negozio_c_e() { return ! empty( $GLOBALS['__woo'] ); } }
if ( ! function_exists( 'mee_lang_woo_opzione_grezza' ) ) { function mee_lang_woo_opzione_grezza( $n ) { return get_option( $n, 0 ); } }
if ( ! function_exists( 'get_post_type_archive_link' ) ) { function get_post_type_archive_link( $t ) { return ( ! empty( $GLOBALS['__woo'] ) && 'product' === $t ) ? 'https://sito.test/shop/' : false; } }
if ( ! function_exists( 'untrailingslashit' ) ) { function untrailingslashit( $s ) { return rtrim( $s, '/' ); } }

/* WooCommerce Shop / leftover page tests */
$ml_ha_mancante_30 = function() {
	$problemi = mee_lang_controllo_gruppi();
	$bersaglio = md5( 'missing_30_en' );
	foreach ( $problemi as $p ) {
		if ( isset( $p['tipo'] ) && 'lingua_mancante' === (string) $p['tipo'] && isset( $p['chiave'] ) && (string) $p['chiave'] === $bersaglio ) {
			return true;
		}
	}
	return false;
};

$testo_lungo = str_repeat( 'x', 45 );

/* a) */
ml_reset_scenario();
$GLOBALS['__woo'] = true;
crea_post( 10, 'Contatti', $testo_lungo, 'it' );
crea_post( 20, 'Contatti', $testo_lungo, 'en' );
crea_post( 30, 'Negozio', '', 'it' );
mee_lang_scrivi_gruppo( array( 'it' => 10, 'en' => 20 ) );
mee_lang_scrivi_gruppo( array( 'it' => 30 ) );
ml_lingue( array( 'it', 'en' ) );
$GLOBALS['__opzioni']['woocommerce_shop_page_id'] = 30;
ok( ! $ml_ha_mancante_30(), 'WooCommerce shop page ID set: no lingua_mancante for empty page 30' );

/* b) */
ml_reset_scenario();
$GLOBALS['__woo'] = true;
crea_post( 10, 'Contatti', $testo_lungo, 'it' );
crea_post( 20, 'Contatti', $testo_lungo, 'en' );
crea_post( 30, 'Shop', '', 'it' );
update_post_meta( 30, '_wp_page_template', 'default' );
mee_lang_scrivi_gruppo( array( 'it' => 10, 'en' => 20 ) );
mee_lang_scrivi_gruppo( array( 'it' => 30 ) );
ml_lingue( array( 'it', 'en' ) );
$GLOBALS['__opzioni']['woocommerce_shop_page_id'] = 0;
ok( ! $ml_ha_mancante_30(), 'Shop slug leftover page: no lingua_mancante' );

/* c) */
ml_reset_scenario();
$GLOBALS['__woo'] = true;
crea_post( 10, 'Contatti', $testo_lungo, 'it' );
crea_post( 20, 'Contatti', $testo_lungo, 'en' );
crea_post( 30, 'About', $testo_lungo, 'it' );
mee_lang_scrivi_gruppo( array( 'it' => 10, 'en' => 20 ) );
mee_lang_scrivi_gruppo( array( 'it' => 30 ) );
ml_lingue( array( 'it', 'en' ) );
$GLOBALS['__opzioni']['woocommerce_shop_page_id'] = 0;
ok( $ml_ha_mancante_30(), 'Normal page with text: lingua_mancante reported' );

/* d) */
ml_reset_scenario();
$GLOBALS['__woo'] = true;
crea_post( 10, 'Contatti', $testo_lungo, 'it' );
crea_post( 20, 'Contatti', $testo_lungo, 'en' );
crea_post( 30, 'Shop', $testo_lungo, 'it' );
mee_lang_scrivi_gruppo( array( 'it' => 10, 'en' => 20 ) );
mee_lang_scrivi_gruppo( array( 'it' => 30 ) );
ml_lingue( array( 'it', 'en' ) );
$GLOBALS['__opzioni']['woocommerce_shop_page_id'] = 0;
ok( $ml_ha_mancante_30(), 'Shop slug page with real text: lingua_mancante reported' );

$GLOBALS['__woo'] = false;

/* [23/11/2026] Revisione wordpress.org: «Leave as is» e «Fix» vogliono manage_options come il pannello (prima edit_pages). */
/* Mobile template / tdc_is_mobile_template test */
ml_reset_scenario();
ml_lingue( array( 'it', 'en' ) );
$GLOBALS['__woo'] = false;
crea_post( 10, 'Contatti', $testo_lungo, 'it' );
crea_post( 20, 'Contatti', $testo_lungo, 'en' );
crea_post( 40, 'Telefono', $testo_lungo, 'it' );
mee_lang_scrivi_gruppo( array( 'it' => 10, 'en' => 20 ) );
mee_lang_scrivi_gruppo( array( 'it' => 40 ) );

$ml_ha_mancante_40 = function() {
	$problemi = mee_lang_controllo_gruppi();
	$bersaglio = md5( 'missing_40_en' );
	foreach ( $problemi as $p ) {
		if ( isset( $p['tipo'] ) && 'lingua_mancante' === (string) $p['tipo'] && isset( $p['chiave'] ) && (string) $p['chiave'] === $bersaglio ) {
			return true;
		}
	}
	return false;
};

ok( $ml_ha_mancante_40(), 'Lonely page 40 without en: lingua_mancante reported' );
update_post_meta( 40, 'tdc_is_mobile_template', '1' );
ok( ! $ml_ha_mancante_40(), 'Lonely page 40 with tdc_is_mobile_template: no lingua_mancante reported' );

$GLOBALS['__caps_no'] = array( 'manage_options' );
$_POST['mee_lang_controllo_gruppi_chiave'] = 'chiave_vietata';
foreach ( array( 'mee_lang_controllo_gruppi_dismissa_azione', 'mee_lang_controllo_gruppi_correggi_azione' ) as $azione_cg ) {
	try {
		$azione_cg();
		$fermato_cg = false;
	} catch ( RuntimeException $e ) {
		$fermato_cg = true;
	}
	ok( $fermato_cg, $azione_cg . ': con edit_pages ma senza manage_options si ferma' );
}
ok( ! in_array( 'chiave_vietata', (array) get_option( 'mee_lang_controllo_gruppi_dismissed', array() ), true ), 'senza manage_options la chiave non e\' salvata' );
$GLOBALS['__caps_no'] = array();
$GLOBALS['__transient']['mee_lang_controllo_gruppi_cache'] = array( 'vecchio' );
$_POST['mee_lang_controllo_gruppi_chiave'] = 'chiave_x';
mee_lang_controllo_gruppi_dismissa_azione();
