<?php
/* Barra nera dell'editor: ogni voce di lingua (en, nl, it) deve essere un LINK (href testo non vuoto), anche quella della pagina aperta.
   Il 17/11/2026 un href false la fece diventare un testo: English non si poteva scegliere. */
define( 'ABSPATH', __DIR__ . '/' );
define( 'MEE_LANG_ADMIN_COLONNE', true );
define( 'MEE_LANG_EDITOR_METABOX', true );
define( 'MEE_LANG_ADMIN_AVVISO', true );
function add_action() {} function add_filter() {}
function is_admin() { return true; }
function get_current_screen() { return (object) array( 'base' => 'post' ); }
function get_option( $k, $d = '' ) { return $d; }
function esc_html( $s ) { return htmlspecialchars( (string) $s ); }
function esc_html__( $s ) { return $s; }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); }
function mee_lang_lingua_del_post( $id ) { return 1182 === (int) $id ? 'en' : 'it'; }
function mee_lang_gruppo( $id ) { return array( 'en' => 1182, 'nl' => 1183, 'it' => 1184 ); }
function get_edit_post_link( $id ) { return 'post.php?post=' . (int) $id . '&action=edit'; }
class Barra { public $nodi = array(); function add_node( $n ) { $this->nodi[ $n['id'] ] = $n; } }
require __DIR__ . '/../includes/admin-colonne.php';
$ko = 0;
foreach ( array( 1182, 1184 ) as $aperto ) {
	$_GET['post'] = $aperto; $b = new Barra(); mee_lang_admin_barra_bandiera( $b );
	foreach ( array( 'en', 'nl', 'it' ) as $c ) {
		$n  = $b->nodi[ 'mee-lang-bandiera-' . $c ] ?? null;
		$ok = $n && is_string( $n['href'] ) && '' !== $n['href'];
		echo ( $ok ? '  ok   ' : '  NO   ' ) . "pagina $aperto: la voce $c e' un link\n";
		if ( ! $ok ) { $ko++; }
	}
}
echo $ko ? "\n$ko prove ROSSE\n" : "\nTUTTO VERDE\n";
exit( $ko ? 1 : 0 );
