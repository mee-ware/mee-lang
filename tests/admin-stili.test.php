<?php
/* [23/11/2026] Revisione wordpress.org: gli stili di mee-lang nel backend si caricano solo dove servono (le schermate
   con la barra della lingua e le nostre), ogni selettore CSS e' ristretto alle nostre classi o al nostro nodo della
   barra nera, niente <style> stampati a mano. Il selettore nella barra nera resta su ogni pagina (ordine del 13/11). */
define( 'ABSPATH', __DIR__ . '/' );
define( 'MEE_LANG_ADMIN_COLONNE', true );
define( 'MEE_LANG_EDITOR_METABOX', true );
define( 'MEE_LANG_ADMIN_AVVISO', true );
function add_action() {} function add_filter() {} function apply_filters( $t, $v ) { return $v; }
$GLOBALS['__schermo'] = null;
$GLOBALS['__stili']   = array();
function get_current_screen() { return $GLOBALS['__schermo']; }
function wp_enqueue_style( $h ) { $GLOBALS['__stili'][] = $h; }
function wp_add_inline_style( $h, $c ) { $GLOBALS['__stili'][] = $h . ':inline'; }
function mee_lang_url_asset( $p ) { return 'https://x/' . $p; }
function mee_lang_versione() { return '1'; }
require __DIR__ . '/../includes/admin-colonne.php';
$ko = 0;
function ok( $c, $d ) { global $ko; echo ( $c ? '  ok   ' : '  NO   ' ) . $d . "\n"; $ko += $c ? 0 : 1; }
$casi = array(
	array( 'plugins', 'plugins', 'plugins.php', false ),
	array( 'dashboard', 'dashboard', 'index.php', false ),
	array( 'options-general', 'options-general', 'options-general.php', false ),
	array( 'edit', 'edit-post', 'edit.php', true ),
	array( 'edit-tags', 'edit-category', 'edit-tags.php', true ),
	array( 'upload', 'upload', 'upload.php', true ),
	array( 'post', 'post', 'post.php', true ),
	array( 'toplevel_page_mee-lang', 'toplevel_page_mee-lang', 'toplevel_page_mee-lang', true ),
);
foreach ( $casi as $c ) {
	$GLOBALS['__schermo'] = (object) array( 'base' => $c[0], 'id' => $c[1], 'post_type' => 'post' );
	$GLOBALS['__stili']   = array();
	mee_lang_admin_stile_selettore( $c[2] );
	ok( $c[3] === in_array( 'mee-lang-selettore', $GLOBALS['__stili'], true ), $c[2] . ': foglio del selettore ' . ( $c[3] ? 'caricato (c\'e\' la barra della lingua)' : 'non caricato' ) );
}
/* Ogni selettore dei nostri fogli e degli stili in linea comincia da una classe/id nostro (o da un antenato seguito da una nostra classe). */
$nostro = '/^(?:(?:#adminmenu|\.wp-block-navigation|#wpadminbar|\.wp-submenu|a)\s+)*(?:\.mee-lang|#mee-lang|#wp-admin-bar-mee-lang|@|from|to|\d)/';
$fuori  = array();
$testi  = array();
foreach ( glob( dirname( __DIR__ ) . '/assets/css/*.css' ) as $f ) {
	$testi[ basename( $f ) ] = file_get_contents( $f );
}
foreach ( glob( dirname( __DIR__ ) . '/includes/*.php' ) as $f ) {
	$php = file_get_contents( $f );
	if ( preg_match( '/<style\b/i', preg_replace( '#/\*.*?\*/#s', '', $php ) ) ) {
		$fuori[] = basename( $f ) . ': <style> stampato a mano';
	}
	if ( preg_match_all( "/wp_add_inline_style\(\s*'[^']+',\s*'([^']+)'/", $php, $m ) ) {
		foreach ( $m[1] as $i => $css ) {
			$testi[ basename( $f ) . ' inline ' . $i ] = $css;
		}
	}
}
$testi['admin-colonne.php mee_lang_admin_css_barra'] = mee_lang_admin_css_barra();
foreach ( $testi as $nome => $css ) {
	$css = preg_replace( '#/\*.*?\*/#s', '', $css );
	preg_match_all( '/([^{}]+)\{/', $css, $m );
	foreach ( $m[1] as $sel ) {
		foreach ( explode( ',', $sel ) as $pezzo ) {
			$pezzo = trim( $pezzo );
			if ( '' !== $pezzo && ! preg_match( $nostro, $pezzo ) ) {
				$fuori[] = $nome . ': ' . $pezzo;
			}
		}
	}
}
ok( array() === $fuori, 'ogni selettore CSS e\' ristretto alle classi di mee-lang' . ( $fuori ? ":\n       " . implode( "\n       ", $fuori ) : '' ) );
echo $ko ? "\n$ko prove ROSSE\n" : "\nTUTTO VERDE\n";
exit( $ko ? 1 : 0 );
