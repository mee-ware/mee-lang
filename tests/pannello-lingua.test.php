<?php
/* [19/11/2026] Lingua del pannello: la tendina nella barra nera cambia la lingua del pannello e resta sulla stessa
   pagina (preferenza per utente, con gettone); gli elenchi mostrano di serie quella lingua, con All languages ancora
   disponibile; la scritta in alto segue la stessa lingua. */
define( 'ABSPATH', __DIR__ . '/' );
define( 'MEE_LANG_ADMIN_COLONNE', true );
define( 'MEE_LANG_EDITOR_METABOX', true );
define( 'MEE_LANG_ADMIN_AVVISO', true );
$GLOBALS['__user_meta'] = array();
function add_action() {} function add_filter() {} function apply_filters( $g, $v ) { return $v; }
function is_admin() { return true; }
$GLOBALS['__schermo'] = (object) array( 'base' => 'edit', 'id' => 'edit-post', 'post_type' => 'post' );
function get_current_screen() { return $GLOBALS['__schermo']; }
function get_option( $k, $d = '' ) { return $d; }
function esc_html( $s ) { return htmlspecialchars( (string) $s ); }
function esc_html__( $s ) { return $s; }
function esc_html_e( $s ) { echo $s; }
function esc_attr( $s ) { return htmlspecialchars( (string) $s ); }
function esc_url( $s ) { return (string) $s; }
function __( $s ) { return $s; }
function wp_kses_post( $s ) { return $s; }
function selected( $a, $b = true, $e = true ) { $r = (string) $a === (string) $b ? ' selected="selected"' : ''; if ( $e ) { echo $r; } return $r; }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); }
function wp_unslash( $s ) { return $s; }
function get_current_user_id() { return 7; }
function get_user_meta( $u, $k, $s = true ) { return $GLOBALS['__user_meta'][ $u ][ $k ] ?? ''; }
function update_user_meta( $u, $k, $v ) { $GLOBALS['__user_meta'][ $u ][ $k ] = $v; return true; }
function add_query_arg( $k, $v = null ) { return '/wp-admin/edit.php?post_type=page&' . $k . '=' . $v; }
function remove_query_arg( $k ) { return '/wp-admin/edit.php?post_type=page'; }
function wp_nonce_url( $u, $a ) { return $u . '&_wpnonce=gettone-' . $a; }
function check_admin_referer( $a ) { if ( 'gettone-' . $a !== ( $_GET['_wpnonce'] ?? '' ) ) { throw new Exception( 'gettone' ); } return true; }
function wp_safe_redirect( $u ) { $GLOBALS['__redirect'] = $u; return true; }
function mee_lang_lingua_del_sito() { return 'en'; }
function mee_lang_lingue_attive() { return array( 'en', 'nl', 'it' ); }
function mee_lang_lingua_del_post( $id ) { return ''; }
function mee_lang_nome_nativo( $c ) { return array( 'en' => 'English', 'nl' => 'Nederlands', 'it' => 'Italiano' )[ $c ] ?? $c; }
function mee_lang_selettore_elenco() { return ''; }
function mee_lang_selettore_voci( $id ) { $v = array(); foreach ( array( 'en', 'nl', 'it' ) as $c ) { $v[] = array( 'codice' => $c, 'nome' => mee_lang_nome_nativo( $c ), 'bandiera' => '', 'url' => 'https://sito.test/' . $c . '/', 'attiva' => 'en' === $c ); } return $v; }
class Barra { public $nodi = array(); function add_node( $n ) { $this->nodi[ $n['id'] ] = $n; } }
class Query { public $query_vars = array( 'post_type' => 'post' ); public $v = array(); function get( $k ) { return $this->v[ $k ] ?? ''; } function set( $k, $x ) { $this->v[ $k ] = $x; } function is_main_query() { return true; } }
require __DIR__ . '/../includes/admin-colonne.php';
$GLOBALS['pagenow'] = 'edit.php';
$ko = 0;
function verifica( $c, $t ) { global $ko; echo ( $c ? '  ok   ' : '  NO   ' ) . $t . "\n"; if ( ! $c ) { $ko++; } }

/* (a) La tendina nella barra nera porta alla stessa pagina con la lingua scelta, non alla home del sito. */
$b = new Barra(); mee_lang_admin_barra_lingue( $b );
$nl = $b->nodi['mee-lang-lingue-nl']['href'] ?? '';
verifica( false !== strpos( $nl, '/wp-admin/edit.php' ) && false !== strpos( $nl, 'mee_lang_pannello=nl' ) && false !== strpos( $nl, '_wpnonce=' ), 'la voce nl della barra nera resta nel pannello, con il gettone' );
verifica( isset( $b->nodi['mee-lang-lingue-all'] ), 'nella barra nera c\'e\' anche All languages' );
update_user_meta( 7, 'mee_lang_pannello_lingua', 'nl' );
$_GET = array();
$b = new Barra(); mee_lang_admin_barra_lingue( $b );
verifica( false !== strpos( $b->nodi['mee-lang-lingue']['title'] ?? '', 'Nederlands' ), 'in vista nella barra nera c\'e\' la lingua scelta (Nederlands)' );

/* (b) L'elenco mostra di serie la lingua scelta; All languages resta possibile. */
$q = new Query(); mee_lang_admin_filtro_query( $q );
verifica( false !== strpos( json_encode( $q->get( 'meta_query' ) ), '"nl"' ), 'l\'elenco degli articoli mostra di serie solo nl' );
$_GET = array( 'mee_lang_filtro' => '' );
$q = new Query(); mee_lang_admin_filtro_query( $q );
verifica( '' === $q->get( 'meta_query' ), 'con All languages l\'elenco mostra tutte le lingue' );
$_GET = array();
update_user_meta( 7, 'mee_lang_pannello_lingua', 'en' );
$q = new Query(); mee_lang_admin_filtro_query( $q );
verifica( false !== strpos( json_encode( $q->get( 'meta_query' ) ), 'NOT EXISTS' ), 'nella lingua del sito si vedono anche gli articoli mai passati da mee-lang' );

/* (c) La scritta in alto segue la lingua del pannello. */
update_user_meta( 7, 'mee_lang_pannello_lingua', 'it' );
ob_start(); mee_lang_admin_avviso_editor(); $html = ob_get_clean();
verifica( false !== strpos( $html, 'Italiano' ) && false === strpos( $html, 'English' ), 'la scritta in alto dice Italiano, non English' );

/* Il salvataggio finisce con exit: le ultime verifiche girano nello shutdown. */
$_GET = array( 'mee_lang_pannello' => 'nl', '_wpnonce' => 'falso' );
$respinto = false;
try { mee_lang_admin_salva_lingua_pannello(); } catch ( Exception $e ) { $respinto = true; }
verifica( $respinto && 'it' === get_user_meta( 7, 'mee_lang_pannello_lingua' ), 'senza gettone giusto la lingua non cambia' );
register_shutdown_function( function () {
	global $ko;
	verifica( 'nl' === get_user_meta( 7, 'mee_lang_pannello_lingua' ) && '/wp-admin/edit.php?post_type=page' === ( $GLOBALS['__redirect'] ?? '' ), 'la scelta si salva per l\'utente e si torna sulla stessa pagina' );
	echo $ko ? "\n$ko prove ROSSE\n" : "\nTUTTO VERDE\n";
	exit( $ko ? 1 : 0 );
} );
$_GET = array( 'mee_lang_pannello' => 'nl', '_wpnonce' => 'gettone-mee_lang_pannello' );
mee_lang_admin_salva_lingua_pannello();
