<?php
/* Selettore lingua nell'editor anche senza meta mee_lang (punto 9 Fusion): su post-new e su
   contenuti mai passati da mee-lang il codice e' vuoto; deve ripiegare sulla lingua del sito. */
define( 'ABSPATH', __DIR__ . '/' );
define( 'MEE_LANG_ADMIN_COLONNE', true );
define( 'MEE_LANG_EDITOR_METABOX', true );
function add_action() {} function add_filter() {}
function is_admin() { return true; }
function get_current_screen() { return (object) array( 'base' => 'post' ); }
function get_option( $k, $d = '' ) { return $d; }
function esc_html( $s ) { return htmlspecialchars( (string) $s ); }
function esc_html__( $s ) { return $s; }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); }
function mee_lang_lingua_del_post( $id ) { return ''; } // nessun meta mee_lang
function mee_lang_lingua_del_sito() { return 'it'; }
function mee_lang_gruppo( $id ) { return array(); }
function mee_lang_selettore_bandiera( $c ) { return 'flag-' . $c; }
function mee_lang_nome_nativo( $c ) { return strtoupper( $c ); }
class Barra { public $nodi = array(); function add_node( $n ) { $this->nodi[ $n['id'] ] = $n; } }
require __DIR__ . '/../includes/admin-colonne.php';
$_GET = array(); // post-new: nessun post
$b = new Barra(); mee_lang_admin_barra_bandiera( $b );
$ok = isset( $b->nodi['mee-lang-bandiera'] );
echo ( $ok ? '  ok   ' : '  NO   ' ) . "il selettore compare anche senza meta mee_lang\n";
exit( $ok ? 0 : 1 );
