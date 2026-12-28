<?php
/**
 * Arbitro per le relazioni di mee-lang (includes/relazioni.php).
 *
 * PHP puro con il WordPress finto scritto a mano, come le prove di mee-table:
 * la prova si deve poter lanciare senza WordPress. Regole che si verificano:
 * - il gruppo minimo nasce anche senza meta (una pagina sola, nella sua lingua);
 * - mee_lang_base_id() SCARTA un post non pubblicato e torna al post di
 *   partenza (il difetto vero del 30/9 su un sito cliente: la pagina italiana
 *   usciva 404 perche' la traduzione trovata era una bozza);
 * - mee_lang_crea_traduzione() copia TUTTI i post meta, _elementor_data
 *   compreso, e non crea il doppione se la traduzione esiste gia';
 * - mee_lang_links_traduzioni() non inventa un ?lang= per le lingue senza post;
 * - mee_lang_elimina_traduzione() non cestina mai l'originale.
 *
 * Secondo giro, la copia che si accorge di essere vecchia:
 * - l'impronta e' la data di ultima modifica dell'originale in GMT;
 * - una copia fresca non e' "da aggiornare", una copia fatta prima di una
 *   modifica dell'originale si';
 * - mee_lang_aggiorna_struttura() porta foto, template e tassonomie ma NON
 *   tocca titolo, testo e riassunto tradotti a mano, e non copia
 *   _elementor_data (dentro c'e' anche il testo tradotto);
 * - mee_lang_rifai_copia() invece riscrive tutto dalla base (distrugge);
 * - mee_lang_stato_gruppo() disegna base / ok / da_aggiornare;
 * - mee_lang_quante_da_aggiornare() conta con UNA query sola.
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
/* La data di ultima modifica di ogni post finto, e i due contatori che
   servono a dimostrare che mee_lang_quante_da_aggiornare() costa UNA query. */
$GLOBALS['__data_base']       = '2026-10-08 09:00:00';
$GLOBALS['__query_get_posts'] = 0;
$GLOBALS['__args_get_posts']  = array();

if ( ! function_exists( 'get_option' ) ) { function get_option( $n, $d = false ) { return $GLOBALS['__opzioni'][ $n ] ?? $d; } }
if ( ! function_exists( 'get_locale' ) ) { function get_locale() { return $GLOBALS['__locale']; } }
if ( ! function_exists( 'apply_filters' ) ) { function apply_filters( $t, $v ) { return $v; } }
if ( ! function_exists( 'add_filter' ) ) { function add_filter( $t, $c, $p = 10, $a = 1 ) { return true; } }
if ( ! function_exists( 'add_action' ) ) { function add_action( $t, $c, $p = 10, $a = 1 ) { return true; } }
/* relazioni.php accende 'mee_lang_traduzione_creata' alla fine di ogni copia
   riuscita: senza questo finto do_action() la prova moriva con un errore
   fatale (Call to undefined function) invece di dire rosso. Il gancio vero
   lo ascolta includes/woocommerce.php. */
if ( ! function_exists( 'do_action' ) ) { function do_action( $t ) { return null; } }
if ( ! function_exists( 'has_filter' ) ) { function has_filter( $t, $c = false ) { return false; } }
if ( ! function_exists( 'is_wp_error' ) ) { function is_wp_error( $t ) { return false; } }
if ( ! function_exists( 'esc_url' ) ) { function esc_url( $u ) { return $u; } }
if ( ! function_exists( 'esc_attr' ) ) { function esc_attr( $s ) { return $s; } }
if ( ! function_exists( 'esc_html' ) ) { function esc_html( $s ) { return $s; } }
if ( ! function_exists( 'sanitize_key' ) ) { function sanitize_key( $k ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $k ) ); } }
if ( ! function_exists( 'sanitize_title' ) ) { function sanitize_title( $t ) { return strtolower( preg_replace( '/[^a-z0-9\-]+/i', '-', (string) $t ) ); } }
if ( ! function_exists( 'maybe_unserialize' ) ) {
	function maybe_unserialize( $v ) {
		if ( ! is_string( $v ) ) { return $v; }
		$prova = @unserialize( $v );
		return false === $prova && 'b:0;' !== $v ? $v : $prova;
	}
}
if ( ! function_exists( 'wp_strip_all_tags' ) ) { function wp_strip_all_tags( $t ) { return strip_tags( (string) $t ); } }
if ( ! function_exists( 'wp_slash' ) ) { function wp_slash( $v ) { return $v; } }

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
if ( ! function_exists( 'add_post_meta' ) ) {
	function add_post_meta( $id, $chiave, $valore, $unique = false ) {
		$GLOBALS['__meta'][ (int) $id ][ (string) $chiave ][] = $valore;
		return true;
	}
}
if ( ! function_exists( 'delete_post_meta' ) ) {
	function delete_post_meta( $id, $chiave ) {
		unset( $GLOBALS['__meta'][ (int) $id ][ (string) $chiave ] );
		return true;
	}
}
if ( ! function_exists( 'wp_insert_post' ) ) {
	function wp_insert_post( $dati, $wp_error = false ) {
		$id = (int) $GLOBALS['__prossimo_id']++;
		$GLOBALS['__post'][ $id ] = (object) array(
			'ID'           => $id,
			'post_type'    => (string) ( $dati['post_type'] ?? 'post' ),
			'post_status'  => (string) ( $dati['post_status'] ?? 'draft' ),
			'post_title'   => (string) ( $dati['post_title'] ?? '' ),
			'post_content' => (string) ( $dati['post_content'] ?? '' ),
			'post_excerpt' => (string) ( $dati['post_excerpt'] ?? '' ),
			'post_name'    => (string) ( $dati['post_name'] ?? '' ),
			'post_author'  => (int) ( $dati['post_author'] ?? 1 ),
			'post_modified_gmt' => (string) $GLOBALS['__data_base'],
		);
		return $id;
	}
}
if ( ! function_exists( 'wp_update_post' ) ) {
	function wp_update_post( $dati, $wp_error = false ) {
		$id = (int) ( $dati['ID'] ?? 0 );
		if ( $id <= 0 || ! isset( $GLOBALS['__post'][ $id ] ) ) { return 0; }
		foreach ( array( 'post_title', 'post_content', 'post_excerpt', 'post_name', 'post_status', 'post_type', 'post_author' ) as $campo ) {
			if ( array_key_exists( $campo, $dati ) ) {
				$GLOBALS['__post'][ $id ]->$campo = $dati[ $campo ];
			}
		}
		return $id;
	}
}
if ( ! function_exists( 'get_posts' ) ) {
	function get_posts( $args = array() ) {
		$GLOBALS['__query_get_posts']++;
		$GLOBALS['__args_get_posts'] = (array) $args;
		$ids       = array();
		$meta_key  = (string) ( $args['meta_key'] ?? '' );
		$post_type = (string) ( $args['post_type'] ?? 'post' );
		foreach ( $GLOBALS['__post'] as $id => $p ) {
			if ( '' !== $meta_key && ! isset( $GLOBALS['__meta'][ (int) $id ][ $meta_key ] ) ) { continue; }
			if ( 'any' !== $post_type && (string) $p->post_type !== $post_type ) { continue; }
			$ids[] = (int) $id;
		}
		return $ids;
	}
}
if ( ! function_exists( 'get_permalink' ) ) {
	function get_permalink( $id = 0 ) {
		$p = $GLOBALS['__post'][ (int) $id ] ?? null;
		if ( ! $p ) { return ''; }
		$lingua = get_post_meta( (int) $id, 'mee_lang', true );
		$slug   = (string) $p->post_name;
		if ( '' === $lingua || $lingua === mee_lang_lingua_del_sito() ) {
			return rtrim( $GLOBALS['__permalink_base'], '/' ) . '/' . $slug . '/';
		}
		return rtrim( $GLOBALS['__permalink_base'], '/' ) . '/' . $lingua . '/' . $slug . '/';
	}
}
if ( ! function_exists( 'wp_trash_post' ) ) {
	function wp_trash_post( $id ) {
		$id = (int) $id;
		$GLOBALS['__cestinati'][] = $id;
		if ( isset( $GLOBALS['__post'][ $id ] ) ) {
			$GLOBALS['__post'][ $id ]->post_status = 'trash';
		}
		return $GLOBALS['__post'][ $id ] ?? false;
	}
}
if ( ! function_exists( 'get_post_taxonomies' ) ) {
	function get_post_taxonomies( $id ) { return $GLOBALS['__tassonomie'][ (int) $id ] ?? array(); }
}
if ( ! function_exists( 'wp_get_object_terms' ) ) {
	function wp_get_object_terms( $id, $tassonomia, $args = array() ) {
		return $GLOBALS['__termini'][ (int) $id ][ (string) $tassonomia ] ?? array();
	}
}
if ( ! function_exists( 'wp_set_object_terms' ) ) {
	function wp_set_object_terms( $id, $termini, $tassonomia, $append = false ) {
		$GLOBALS['__termini'][ (int) $id ][ (string) $tassonomia ] = array_map( 'intval', (array) $termini );
		return $GLOBALS['__termini'][ (int) $id ][ (string) $tassonomia ];
	}
}

require __DIR__ . '/../includes/lingue.php';
require __DIR__ . '/../includes/relazioni.php';
/* I segmenti e la memoria servono al blocco 10-bis: mee_lang_rifai_copia()
   NON deve buttare via le frasi che l'utente ha bloccato a mano. */
require __DIR__ . '/../includes/segmenti.php';
require __DIR__ . '/../includes/memoria.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

/**
 * Un post finto, con il suo stato.
 */
function post_finto( $id, $titolo, $slug, $stato = 'publish', $tipo = 'page', $contenuto = '', $modificato = '' ) {
	$GLOBALS['__post'][ (int) $id ] = (object) array(
		'ID'           => (int) $id,
		'post_type'    => $tipo,
		'post_status'  => $stato,
		'post_title'   => $titolo,
		'post_content' => $contenuto,
		'post_excerpt' => 'riassunto di ' . $slug,
		'post_name'    => $slug,
		'post_author'  => 1,
		'post_modified_gmt' => ( '' === $modificato ) ? (string) $GLOBALS['__data_base'] : (string) $modificato,
	);
	return (int) $id;
}
function azzera_meta( $id ) { $GLOBALS['__meta'][ (int) $id ] = array(); }

/**
 * Simula il titolare che modifica l'originale: nuova data GMT (e, se serve,
 * titolo e testo nuovi). E' l'unico modo per far invecchiare una copia.
 */
function modifica_post( $id, $data_gmt, $campi = array() ) {
	$id = (int) $id;
	if ( ! isset( $GLOBALS['__post'][ $id ] ) ) { return false; }
	$GLOBALS['__post'][ $id ]->post_modified_gmt = (string) $data_gmt;
	foreach ( (array) $campi as $campo => $valore ) {
		$GLOBALS['__post'][ $id ]->$campo = $valore;
	}
	return true;
}

/**
 * Un WordPress finto nuovo di zecca, per le prove che devono contare TUTTE le
 * copie del sito (mee_lang_quante_da_aggiornare).
 */
function azzera_mondo_finto() {
	$GLOBALS['__post']       = array();
	$GLOBALS['__meta']       = array();
	$GLOBALS['__termini']    = array();
	$GLOBALS['__tassonomie'] = array();
	$GLOBALS['__cestinati']  = array();
}

/* ---------------------------------------------------------------- *
 * 1. Gruppo minimo                                                 *
 * ---------------------------------------------------------------- */
echo "gruppo minimo\n";

$id_it = post_finto( 1, 'Chi siamo', 'chi-siamo' );
ok( mee_lang_gruppo( $id_it ) === array( 'it' => 1 ), 'senza meta: gruppo minimo nella lingua del sito' );

update_post_meta( $id_it, 'mee_lang', 'it' );
ok( mee_lang_gruppo( $id_it ) === array( 'it' => 1 ), 'con il meta lingua: gruppo minimo in quella lingua' );

update_post_meta( $id_it, 'mee_lang_gruppo', array( 'it' => 1, 'en' => 2, 'vuoto' => 0 ) );
ok( mee_lang_gruppo( $id_it ) === array( 'it' => 1, 'en' => 2 ), 'dal meta gruppo: le voci senza ID si buttano' );

$id_en = post_finto( 2, 'About us', 'about-us' );
update_post_meta( $id_en, 'mee_lang', 'en' );
update_post_meta( $id_it, 'mee_lang_gruppo', array( 'it' => 1, 'en' => 2 ) );
update_post_meta( $id_en, 'mee_lang_gruppo', array( 'it' => 1, 'en' => 2 ) );
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'en'; // a due lingue: 'en' e' la lingua di traduzione di questo test
ok( mee_lang_lingue_del_gruppo( $id_en ) === array( 'it', 'en' ), 'le lingue del gruppo sono tutte quelle del gruppo' );
ok( mee_lang_gruppo( 0 ) === array(), 'un ID senza senso non fa nascere un gruppo' );

/* ---------------------------------------------------------------- *
 * 2. Base ID: un post non pubblicato si scarta                     *
 * ---------------------------------------------------------------- */
echo "base id\n";

$id_base = post_finto( 10, 'Contatti', 'contatti' );
update_post_meta( $id_base, 'mee_lang', 'it' );
update_post_meta( $id_base, 'mee_lang_gruppo', array( 'it' => 10, 'en' => 11 ) );

$id_en_pub = post_finto( 11, 'Contact', 'contact', 'publish' );
update_post_meta( $id_en_pub, 'mee_lang', 'en' );
update_post_meta( $id_en_pub, 'mee_lang_base', 10 );
update_post_meta( $id_en_pub, 'mee_lang_gruppo', array( 'it' => 10, 'en' => 11 ) );

ok( mee_lang_base_id( 10 ) === 10, 'il post della lingua base e\' la base di se stesso' );
ok( mee_lang_base_id( 11 ) === 10, 'la copia pubblicata porta alla lingua base' );

/* La prova vera del 30/9: quello che si trova NON e' pubblicato. */
$GLOBALS['__post'][10]->post_status = 'draft';
ok( mee_lang_base_id( 11 ) === 11, 'LA BASE NON PUBBLICATA SI SCARTA: si torna al post di partenza, non a una pagina che non esiste (tornato ' . mee_lang_base_id( 11 ) . ')' );
$GLOBALS['__post'][10]->post_status = 'pending';
ok( mee_lang_base_id( 11 ) === 11, 'anche una pagina in attesa si scarta' );
$GLOBALS['__post'][10]->post_status = 'publish';
ok( mee_lang_base_id( 11 ) === 10, 'rimessa online, la base torna a essere quella' );

update_post_meta( $id_en_pub, 'mee_lang_base', 999 );
ok( mee_lang_base_id( $id_en_pub ) === $id_en_pub, 'un meta mee_lang_base che punta al nulla non manda in 404' );
update_post_meta( $id_en_pub, 'mee_lang_base', 10 );

/* ---------------------------------------------------------------- *
 * 3. Creazione della traduzione                                    *
 * ---------------------------------------------------------------- */
echo "crea traduzione\n";
// Precondizione del modello a due lingue: la lingua di traduzione e' l'unica, 'de' (il test sotto la cambia).
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'de';

$id_orig = post_finto( 20, 'Menu di Natale', 'menu-di-natale' );
azzera_meta( $id_orig );
update_post_meta( $id_orig, 'mee_lang', 'it' );
update_post_meta( $id_orig, '_elementor_data', '[{"widgetType":"shortcode","settings":{"shortcode":"[mee-cooking]"}}]' );
update_post_meta( $id_orig, '_thumbnail_id', 77 );
update_post_meta( $id_orig, '_wp_page_template', 'page-wide.php' );
$GLOBALS['__post'][20]->post_content  = '<p>Il nostro menu</p>';
$GLOBALS['__termini'][20]['category'] = array( 5, 6 );
$GLOBALS['__tassonomie'][20]          = array( 'category' );

$id_de = mee_lang_crea_traduzione( 20, 'de' );
ok( $id_de > 0, 'la traduzione nasce (ID ' . $id_de . ')' );

$p = get_post( $id_de );
ok( is_object( $p ) && $p->post_status === 'draft', 'la copia nasce in bozza (28/10: mee-lang non pubblica mai da solo)' );
ok( is_object( $p ) && $p->post_type === 'page', 'la copia ha lo stesso post_type dell\'originale' );
ok( is_object( $p ) && $p->post_content === '<p>Il nostro menu</p>', 'la copia porta il contenuto' );
ok( is_object( $p ) && $p->post_excerpt === 'riassunto di menu-di-natale', 'la copia porta il riassunto' );
ok( is_object( $p ) && $p->post_title === 'Menu di Natale', 'senza titolo nuovo si tiene quello dell\'originale' );
ok( is_object( $p ) && $p->post_name === 'menu-di-natale-de', 'lo slug e\' originale + lingua' );
ok( get_post_meta( $id_de, '_elementor_data', true ) === '[{"widgetType":"shortcode","settings":{"shortcode":"[mee-cooking]"}}]', 'ANCHE _elementor_data e\' nella copia (senza, un sito Elementor perde la pagina)' );
ok( (int) get_post_meta( $id_de, '_thumbnail_id', true ) === 77, 'anche _thumbnail_id e\' nella copia' );
ok( get_post_meta( $id_de, '_wp_page_template', true ) === 'page-wide.php', 'anche il template di pagina e\' nella copia' );
ok( get_post_meta( $id_de, 'mee_lang', true ) === 'de', 'la copia sa di essere in tedesco' );
ok( (int) get_post_meta( $id_de, 'mee_lang_base', true ) === 20, 'la copia sa qual e\' la sua lingua base' );
ok( $GLOBALS['__termini'][ $id_de ]['category'] === array( 5, 6 ), 'le categorie dell\'originale passano alla copia' );

$gruppo_orig = get_post_meta( 20, 'mee_lang_gruppo', true );
ok( is_array( $gruppo_orig ) && (int) ( $gruppo_orig['it'] ?? 0 ) === 20 && (int) ( $gruppo_orig['de'] ?? 0 ) === $id_de, 'il gruppo e\' scritto su OGNI membro (originale compreso)' );
$gruppo_de = get_post_meta( $id_de, 'mee_lang_gruppo', true );
ok( is_array( $gruppo_de ) && (int) ( $gruppo_de['de'] ?? 0 ) === $id_de, 'il gruppo e\' scritto anche sulla copia' );
ok( mee_lang_lingue_del_gruppo( $id_de ) === array( 'it', 'de' ), 'le lingue del gruppo sono it e de' );
ok( get_post_meta( $id_orig, 'mee_lang', true ) === 'it', 'l\'originale tiene la sua lingua' );

/* Il doppione non si crea. */
$prima = count( $GLOBALS['__post'] );
$bis   = mee_lang_crea_traduzione( 20, 'de' );
ok( $bis === 0, 'se la traduzione esiste gia\' non si crea un doppione' );
ok( count( $GLOBALS['__post'] ) === $prima, 'e infatti non nasce nessun post nuovo' );
ok( mee_lang_crea_traduzione( 20, 'it' ) === 0, 'la lingua base non si traduce in se stessa' );
ok( mee_lang_crea_traduzione( 20, 'xx' ) === 0, 'una lingua che non esiste non crea niente' );
ok( mee_lang_crea_traduzione( 0, 'de' ) === 0, 'un ID senza senso non crea niente' );

/* Un ID morto nel gruppo non conta come traduzione: la lingua si puo' rifare. */
update_post_meta( $id_orig, 'mee_lang_gruppo', array( 'it' => 20, 'de' => $id_de, 'en' => 7777 ) );
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'en';
ok( mee_lang_crea_traduzione( 20, 'en' ) > 0, 'un ID morto nel gruppo non blocca la lingua nuova' );

/* Con un titolo tradotto il titolo e' quello. */
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'es';
$id_es = mee_lang_crea_traduzione( 20, 'es', 'Menù de Navidad' );
ok( $id_es > 0 && get_post( $id_es )->post_title === 'Menù de Navidad', 'con un titolo tradotto si usa quello' );
ok( get_post( $id_es )->post_name === 'menu-di-natale-es', 'lo slug resta originale + lingua' );

$id_dsk_it = post_finto( 90, 'Menu', 'menu', 'publish', 'page', '<p>Menu</p>' );
azzera_meta( $id_dsk_it );
update_post_meta( $id_dsk_it, 'mee_lang', 'it' );
$id_mobile_it = post_finto( 110, 'Menu mobile', 'menu-mobile', 'draft', 'page', '<p>Menu mobile</p>' );
update_post_meta( $id_mobile_it, 'tdc_is_mobile_template', '1' );
update_post_meta( $id_dsk_it, 'tdc_mobile_template_id', $id_mobile_it );
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'en';
$id_dsk_en = mee_lang_crea_traduzione( $id_dsk_it, 'en', 'Menu EN' );
ok( $id_dsk_en > 0, 'la copia desktop inglese nasce (ID ' . $id_dsk_en . ')' );
ok( (int) get_post_meta( $id_dsk_en, 'tdc_mobile_template_id', true ) > 0, 'LA COPIA HA LA SUA MOBILE' );
ok( (int) get_post_meta( $id_dsk_en, 'tdc_mobile_template_id', true ) !== (int) get_post_meta( $id_dsk_it, 'tdc_mobile_template_id', true ), 'la copia NON eredita la mobile dell originale' );
ok( get_post_meta( (int) get_post_meta( $id_dsk_en, 'tdc_mobile_template_id', true ), 'tdc_is_mobile_template', true ) === '1', 'la mobile della copia e una pagina mobile' );
ok( get_post( (int) get_post_meta( $id_dsk_en, 'tdc_mobile_template_id', true ) )->post_status === 'draft', 'la mobile della copia e in bozza' );
$id_mobile_en = (int) get_post_meta( $id_dsk_en, 'tdc_mobile_template_id', true );
mee_lang_aggiorna_struttura( $id_dsk_en );
ok( (int) get_post_meta( $id_dsk_en, 'tdc_mobile_template_id', true ) === $id_mobile_en, 'DOPO AGGIORNA STRUTTURA la copia tiene la sua mobile' );

/* ---------------------------------------------------------------- *
 * 4. Link delle traduzioni                                         *
 * ---------------------------------------------------------------- */
echo "link traduzioni\n";
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'de';

/* [30/10/2026] Le copie nascono in BOZZA e una bozza risponde 404: il suo indirizzo NON
   deve finire in hreflang e nel selettore (visto su Playground: /de/chi-siamo/ in bozza
   era linkato da hreflang e da "Deutsch"). */
$GLOBALS['__post'][ $id_orig ]->post_status = 'publish';
$links_bozza = mee_lang_links_traduzioni( 20 );
ok( ! isset( $links_bozza['de'] ) && isset( $links_bozza['it'] ), 'le copie in bozza non compaiono fra i link (404 per il visitatore)' );
foreach ( (array) get_post_meta( $id_orig, 'mee_lang_gruppo', true ) as $copia_id ) {
	if ( isset( $GLOBALS['__post'][ (int) $copia_id ] ) ) {
		$GLOBALS['__post'][ (int) $copia_id ]->post_status = 'publish';
	}
}

$links = mee_lang_links_traduzioni( 20 );
ok( count( $links ) === 2, 'ci sono i link delle due lingue attive (it, de)' );
ok( isset( $links['it'], $links['de'] ), 'i link ci sono per it e de' );
ok( strpos( $links['de'], '/de/' ) !== false, 'l\'indirizzo tedesco e\' quello della copia tedesca' );

/* [15/11/2026] Una lingua spenta non compare fra i link: niente hreflang verso una lingua che il plugin non gestisce. */
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'es';
$links_spenta = mee_lang_links_traduzioni( 20 );
ok( isset( $links_spenta['it'], $links_spenta['es'] ) && ! isset( $links_spenta['de'] ), 'cambiando lingua attiva (de -> es) il link di de sparisce' );
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'de';

/* Una lingua senza post NON compare: niente ?lang= di ripiego. */
update_post_meta( $id_orig, 'mee_lang_gruppo', array( 'it' => 20, 'de' => $id_de, 'pt' => 0 ) );
$links2 = mee_lang_links_traduzioni( 20 );
ok( ! isset( $links2['pt'] ), 'una lingua senza post non compare fra i link' );
ok( count( $links2 ) === 2, 'restano solo le lingue con un post vero' );
foreach ( $links2 as $url ) {
	ok( false === strpos( $url, '?lang=' ), 'nessun link contiene ?lang= (' . $url . ')' );
}

/* Una lingua che punta a un post che non esiste piu': niente link. */
update_post_meta( $id_orig, 'mee_lang_gruppo', array( 'it' => 20, 'de' => $id_de, 'pt' => 8888 ) );
ok( ! isset( mee_lang_links_traduzioni( 20 )['pt'] ), 'un ID che non esiste non diventa un link' );

/* ---------------------------------------------------------------- *
 * 5. Cancellazione: l'originale non si tocca                       *
 * ---------------------------------------------------------------- */
echo "elimina traduzione\n";

$GLOBALS['__cestinati'] = array();
ok( mee_lang_elimina_traduzione( 20 ) === false, 'l\'originale NON si cestina' );
ok( $GLOBALS['__cestinati'] === array(), 'e infatti nessun post e\' finito nel cestino' );

/* Un post che non c'entra niente col gruppo non si tocca. */
$id_estraneo = post_finto( 40, 'Estranea', 'estranea', 'publish' );
update_post_meta( $id_estraneo, 'mee_lang', 'de' );
$GLOBALS['__cestinati'] = array();
ok( mee_lang_elimina_traduzione( $id_estraneo ) === false, 'un post fuori dal gruppo non si cestina' );
ok( $GLOBALS['__cestinati'] === array(), 'e non finisce nel cestino' );

$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'de';
ok( mee_lang_crea_traduzione( 20, 'pt', 'Menu de Natal' ) === 0, 'una terza lingua non nasce: con una sola lingua di traduzione (de) il portoghese si rifiuta' );
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'pt';
$id_pt = mee_lang_crea_traduzione( 20, 'pt', 'Menu de Natal' );
ok( $id_pt > 0, 'la copia portoghese nasce' );
ok( mee_lang_elimina_traduzione( $id_pt ) === true, 'la copia si puo\' cestinare' );
ok( $GLOBALS['__cestinati'] === array( $id_pt ), 'nel cestino e\' finita SOLO la copia' );
ok( ! in_array( 20, $GLOBALS['__cestinati'], true ), 'l\'originale non e\' nel cestino' );

$gruppo_dopo = get_post_meta( 20, 'mee_lang_gruppo', true );
ok( ! isset( $gruppo_dopo['pt'] ), 'la lingua cancellata esce dal gruppo' );
ok( ! in_array( $id_pt, array_map( 'intval', $gruppo_dopo ), true ), 'l\'ID cancellato non resta nel gruppo' );

/* Una copia in bozza si cestina lo stesso: non e' l'originale. */
$id_ru = post_finto( 30, 'Menu', 'menu-ru', 'draft' );
update_post_meta( $id_ru, 'mee_lang', 'ru' );
update_post_meta( $id_ru, 'mee_lang_gruppo', array( 'it' => 20, 'ru' => 30 ) );
ok( mee_lang_elimina_traduzione( $id_ru ) === true, 'anche una copia in bozza si cestina' );

/* ---------------------------------------------------------------- *
 * 6. L'impronta dell'originale                                     *
 * ---------------------------------------------------------------- */
echo "impronta\n";

/* Da qui in poi la prova lavora su un WordPress finto NUOVO, perche'
   mee_lang_quante_da_aggiornare() conta TUTTE le copie del sito e il
   conteggio deve partire da zero. */
azzera_mondo_finto();

ok( mee_lang_quante_da_aggiornare() === array(), 'senza nessuna copia non c\'e\' niente da aggiornare' );

$id_it2 = post_finto( 50, 'Prezzi', 'prezzi', 'publish', 'page', '<p>Prezzi 2026</p>' );
update_post_meta( $id_it2, 'mee_lang', 'it' );
ok( mee_lang_impronta( $id_it2 ) === '2026-10-08 09:00:00', 'l\'impronta e\' la data di ultima modifica in GMT (tornata: ' . mee_lang_impronta( $id_it2 ) . ')' );
ok( mee_lang_impronta( 99999 ) === '', 'un post che non esiste non ha impronta' );
ok( mee_lang_impronta( 0 ) === '', 'un ID senza senso non ha impronta' );

/* ---------------------------------------------------------------- *
 * 7. La copia fresca non e' da aggiornare                          *
 * ---------------------------------------------------------------- */
echo "copia fresca\n";

/* La foto in evidenza e le tassonomie: verificate, non date per scontato. */
update_post_meta( $id_it2, '_thumbnail_id', 42 );
$GLOBALS['__termini'][ $id_it2 ]['category'] = array( 7, 8 );
$GLOBALS['__tassonomie'][ $id_it2 ]          = array( 'category' );

$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'de';
$copia_de2 = mee_lang_crea_traduzione( $id_it2, 'de' );
ok( $copia_de2 > 0, 'la copia tedesca nasce (ID ' . $copia_de2 . ')' );
ok( (int) get_post_meta( $copia_de2, '_thumbnail_id', true ) === 42, 'LA FOTO IN EVIDENZA e\' nella copia' );
ok( $GLOBALS['__termini'][ $copia_de2 ]['category'] === array( 7, 8 ), 'LE TASSONOMIE sono nella copia' );
ok( (string) get_post_meta( $copia_de2, 'mee_lang_impronta', true ) === mee_lang_impronta( $id_it2 ), 'sulla copia c\'e\' l\'impronta dell\'originale' );
ok( mee_lang_da_aggiornare( $copia_de2 ) === false, 'APPENA CREATA la copia NON e\' da aggiornare' );

$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'fr';
$copia_fr2 = mee_lang_crea_traduzione( $id_it2, 'fr', 'Prix' );
ok( $copia_fr2 > 0, 'anche la copia francese nasce' );
ok( mee_lang_da_aggiornare( $copia_fr2 ) === false, 'anche la francese appena creata non e\' da aggiornare' );

/* ---------------------------------------------------------------- *
 * 8. L'originale cambia dopo la copia                              *
 * ---------------------------------------------------------------- */
echo "originale modificato dopo\n";

modifica_post( $id_it2, '2026-10-09 11:30:00', array( 'post_title' => 'Prezzi 2027', 'post_content' => '<p>Prezzi 2027</p>' ) );
ok( mee_lang_da_aggiornare( $copia_de2 ) === true, 'SE L\'ORIGINALE CAMBIA DOPO, la copia e\' da aggiornare' );
ok( mee_lang_da_aggiornare( $copia_fr2 ) === true, 'e vale per tutte le copie, non solo per una' );

/* [19/11/2026] Breed: tradotte ma Needs update perche' l'originale era risalvato senza toccare il testo. */
function wp_get_post_revisions( $id, $args = array() ) { return $GLOBALS['__revisioni'][ $id ] ?? array(); }
$GLOBALS['__revisioni'][ $id_it2 ] = array( (object) array( 'post_name' => 'r', 'post_modified_gmt' => '2026-10-09 11:30:00' ) );
mee_lang_segna_aggiornata( $copia_fr2 );
modifica_post( $id_it2, '2026-10-09 12:00:00', array() );
ok( mee_lang_da_aggiornare( $copia_fr2 ) === false, 'ORIGINALE RISALVATO SENZA CAMBIARE IL TESTO: la copia resta aggiornata' );
array_unshift( $GLOBALS['__revisioni'][ $id_it2 ], (object) array( 'post_name' => 'r', 'post_modified_gmt' => '2026-10-09 12:30:00' ) );
modifica_post( $id_it2, '2026-10-09 12:30:00', array() );
ok( mee_lang_da_aggiornare( $copia_fr2 ) === true, 'TESTO CAMBIATO, revisione nuova: la copia torna da aggiornare' );
$GLOBALS['__revisioni'] = array();
ok( mee_lang_segna_aggiornata( $copia_fr2 ) === true, 'segnare la copia aggiornata si puo\' fare' );
ok( mee_lang_da_aggiornare( $copia_fr2 ) === false, 'DOPO mee_lang_segna_aggiornata() la copia non e\' piu\' vecchia' );

/* Una copia senza impronta (creata da una versione vecchia del plugin, o con
   il meta perso) si segnala come vecchia: meglio un avviso in piu' che una
   traduzione dimenticata. */
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'es';
$copia_es2 = mee_lang_crea_traduzione( $id_it2, 'es' );
delete_post_meta( $copia_es2, 'mee_lang_impronta' );
ok( mee_lang_da_aggiornare( $copia_es2 ) === true, 'una copia senza impronta si segnala come da aggiornare' );
mee_lang_segna_aggiornata( $copia_es2 );
ok( mee_lang_da_aggiornare( $copia_es2 ) === false, 'segnata, torna a posto' );

/* Un post senza mee_lang_base non e' una copia: non si segnala niente. */
$id_orfano = post_finto( 60, 'Orfana', 'orfana' );
ok( mee_lang_da_aggiornare( $id_orfano ) === false, 'un post senza mee_lang_base non e\' "da aggiornare"' );
update_post_meta( $id_orfano, 'mee_lang_base', 7777 );
ok( mee_lang_da_aggiornare( $id_orfano ) === false, 'una copia che punta a un originale che non esiste non si segnala' );
ok( mee_lang_segna_aggiornata( $id_orfano ) === false, 'e non c\'e\' niente da segnare' );

/* ---------------------------------------------------------------- *
 * 9. Aggiorna la struttura: il modo sicuro                         *
 * ---------------------------------------------------------------- */
echo "aggiorna struttura (il modo sicuro)\n";

$id_base3 = post_finto( 70, 'Primavera', 'primavera', 'publish', 'page', '<p>Testo base 2026</p>' );
update_post_meta( $id_base3, 'mee_lang', 'it' );
update_post_meta( $id_base3, '_thumbnail_id', 111 );
update_post_meta( $id_base3, '_wp_page_template', 'page-wide.php' );
update_post_meta( $id_base3, '_elementor_data', 'IMPAGINAZIONE-BASE-VECCHIA' );
update_post_meta( $id_base3, 'prezzo_menu', 30 );
update_post_meta( $id_base3, '_yoast_wpseo_title', 'SEO base' );
$GLOBALS['__termini'][ $id_base3 ]['category'] = array( 1, 2 );
$GLOBALS['__tassonomie'][ $id_base3 ]          = array( 'category' );

$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'en';
$copia_en3 = mee_lang_crea_traduzione( $id_base3, 'en', 'Spring' );
ok( $copia_en3 > 0, 'la copia inglese nasce' );
ok( mee_lang_da_aggiornare( $copia_en3 ) === false, 'appena nata non e\' da aggiornare' );

/* La traduzione scritta a mano: e' quella che NON si deve perdere. */
wp_update_post( array( 'ID' => $copia_en3, 'post_title' => 'Spring (a mano)', 'post_content' => '<p>Testo tradotto a mano</p>', 'post_excerpt' => 'riassunto a mano' ) );
/* E la copia si porta ancora dietro la roba vecchia. */
update_post_meta( $copia_en3, '_thumbnail_id', 222 );
update_post_meta( $copia_en3, '_wp_page_template', 'page-narrow.php' );
update_post_meta( $copia_en3, '_elementor_data', 'IMPAGINAZIONE-TRADOTTA-A-MANO' );
update_post_meta( $copia_en3, 'prezzo_menu', 99 );
update_post_meta( $copia_en3, '_yoast_wpseo_title', 'SEO copia a mano' );
$GLOBALS['__termini'][ $copia_en3 ]['category'] = array( 9 );

/* L'originale cambia: foto nuova, template nuovo, categorie nuove, meta
   diverso, impaginazione nuova e data nuova. */
modifica_post( $id_base3, '2026-10-10 08:00:00', array( 'post_title' => 'Primavera 2027', 'post_content' => '<p>Testo base 2027</p>' ) );
update_post_meta( $id_base3, '_thumbnail_id', 333 );
update_post_meta( $id_base3, '_wp_page_template', 'page-full.php' );
update_post_meta( $id_base3, '_elementor_data', 'IMPAGINAZIONE-BASE-NUOVA' );
update_post_meta( $id_base3, 'prezzo_menu', 55 );
$GLOBALS['__termini'][ $id_base3 ]['category'] = array( 3, 4 );

ok( mee_lang_aggiorna_struttura( $copia_en3 ) === true, 'mee_lang_aggiorna_struttura() lavora e torna true' );
ok( (int) get_post_meta( $copia_en3, '_thumbnail_id', true ) === 333, 'LA FOTO NUOVA arriva sulla copia' );
ok( get_post_meta( $copia_en3, '_wp_page_template', true ) === 'page-full.php', 'il template nuovo arriva sulla copia' );
ok( $GLOBALS['__termini'][ $copia_en3 ]['category'] === array( 3, 4 ), 'LE TASSONOMIE nuove arrivano sulla copia' );
ok( (int) get_post_meta( $copia_en3, 'prezzo_menu', true ) === 55, 'un meta normale (prezzo_menu) si aggiorna' );
ok( get_post_meta( $copia_en3, '_yoast_wpseo_title', true ) === 'SEO copia a mano', 'il titolo SEO della copia (Yoast) resta suo' );
ok( get_post_meta( $copia_en3, '_elementor_data', true ) === 'IMPAGINAZIONE-TRADOTTA-A-MANO', '_elementor_data NON si copia: dentro c\'e\' anche il testo tradotto' );
ok( get_post( $copia_en3 )->post_title === 'Spring (a mano)', 'IL TITOLO TRADOTTO A MANO resta' );
ok( get_post( $copia_en3 )->post_content === '<p>Testo tradotto a mano</p>', 'IL TESTO TRADOTTO A MANO resta' );
ok( get_post( $copia_en3 )->post_excerpt === 'riassunto a mano', 'anche il riassunto tradotto a mano resta' );
ok( get_post_meta( $copia_en3, 'mee_lang', true ) === 'en', 'il legame (mee_lang) non si tocca' );
ok( (int) get_post_meta( $copia_en3, 'mee_lang_base', true ) === 70, 'il legame (mee_lang_base) non si tocca' );
$gruppo_en3 = get_post_meta( $copia_en3, 'mee_lang_gruppo', true );
ok( is_array( $gruppo_en3 ) && (int) ( $gruppo_en3['en'] ?? 0 ) === $copia_en3 && (int) ( $gruppo_en3['it'] ?? 0 ) === 70, 'il gruppo non si perde' );

/* Prova 5: dopo l'aggiornamento la copia non e' piu' da aggiornare. */
ok( mee_lang_da_aggiornare( $copia_en3 ) === false, 'DOPO L\'AGGIORNAMENTO la copia non e\' piu\' da aggiornare' );

ok( mee_lang_aggiorna_struttura( 0 ) === false, 'aggiorna_struttura(0) non fa niente' );
ok( mee_lang_aggiorna_struttura( $id_orfano ) === false, 'un post senza mee_lang_base non si aggiorna' );

/* ---------------------------------------------------------------- *
 * 10. Rifai la copia: il modo che distrugge                        *
 * ---------------------------------------------------------------- */
echo "rifai copia (il modo che distrugge)\n";

/* La copia ha una traduzione a mano che sta per essere buttata via. */
wp_update_post( array( 'ID' => $copia_en3, 'post_title' => 'Spring a mano 2', 'post_content' => '<p>Mano 2</p>' ) );
ok( mee_lang_rifai_copia( $copia_en3 ) === true, 'mee_lang_rifai_copia() lavora e torna true' );
ok( get_post( $copia_en3 )->post_title === 'Primavera 2027', 'il titolo e\' RISCRITTO dalla lingua base' );
ok( get_post( $copia_en3 )->post_content === '<p>Testo base 2027</p>', 'il contenuto e\' RISCRITTO dalla lingua base' );
ok( get_post( $copia_en3 )->post_excerpt === 'riassunto di primavera', 'anche il riassunto si rifa\' dalla base' );
ok( (int) get_post_meta( $copia_en3, '_thumbnail_id', true ) === 333, 'rifai_copia() porta anche la struttura (foto)' );
ok( mee_lang_da_aggiornare( $copia_en3 ) === false, 'e la copia non e\' piu\' da aggiornare' );
ok( mee_lang_rifai_copia( 0 ) === false, 'rifai_copia(0) non fa niente' );
ok( mee_lang_rifai_copia( $id_orfano ) === false, 'un post senza mee_lang_base non si rifa\' (e non si distrugge niente)' );

/* ---------------------------------------------------------------- *
 * 10-bis. Rifai la copia MA rispetta le frasi bloccate a mano      *
 * ---------------------------------------------------------------- */
echo "rifai copia con i blocchi a mano\n";

/* Una pagina base con due paragrafi e un titolo di una parola. */
$id_base_b = post_finto( 80, 'Chi siamo', 'chi-siamo-b', 'publish', 'page', "<p>Chi siamo nati nel 1990.</p>\n<p>Venite a trovarci in centro.</p>" );
azzera_meta( $id_base_b );
update_post_meta( $id_base_b, 'mee_lang', 'it' );
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'en';
$copia_b = mee_lang_crea_traduzione( $id_base_b, 'en' );
ok( $copia_b > 0, 'la copia nasce (ID ' . $copia_b . ')' );

/* L'utente blocca a mano la traduzione della PRIMA frase. Il blocco si segna
   con l'impronta della frase DELLA BASE, che e' quello che rifai_copia()
   ritrova. Le frasi sono quelle di mee_lang_segmenti_da_tradurre(). */
$frasi_base = mee_lang_segmenti_da_tradurre( (string) get_post( $id_base_b )->post_content );
ok( count( $frasi_base ) >= 2, 'la base ha almeno due frasi da tradurre (trovate ' . count( $frasi_base ) . ')' );
$frase_bloccata = $frasi_base[0]['testo'];
$impronta_blocco = mee_lang_impronta_testo( $frase_bloccata, 'it', 'en' );
mee_lang_blocco_segna( $copia_b, $impronta_blocco, 'WE WERE BORN IN 1990.' );

/* Anche il titolo ha il suo blocco: l'impronta si calcola sul titolo della base. */
$impronta_titolo = mee_lang_impronta_testo( (string) get_post( $id_base_b )->post_title, 'it', 'en' );
mee_lang_blocco_segna( $copia_b, $impronta_titolo, 'WHO WE ARE' );

ok( mee_lang_rifai_copia( $copia_b ) === true, 'rifai_copia() lavora lo stesso' );
$testo_dopo = (string) get_post( $copia_b )->post_content;
ok( false !== mb_strpos( $testo_dopo, 'WE WERE BORN IN 1990.', 0, 'UTF-8' ), 'LA FRASE BLOCCATA A MANO E\' RIMASTA nella copia rifatta' );
ok( false === mb_strpos( $testo_dopo, $frase_bloccata, 0, 'UTF-8' ), 'e la frase italiana non c\'e\' piu\' al suo posto' );
ok( false !== mb_strpos( $testo_dopo, 'Venite a trovarci in centro.', 0, 'UTF-8' ), 'le frasi NON bloccate si rifanno dalla base (il resto si riscrive)' );
ok( (string) get_post( $copia_b )->post_title === 'WHO WE ARE', 'anche il titolo bloccato a mano resta' );
ok( mee_lang_blocco_c_e( $copia_b, $impronta_blocco ), 'il blocco e\' ancora segnato sulla copia' );

/* Un blocco che non trova piu' il suo posto: si butta SOLO QUELLO, il resto
   si rifa' lo stesso. Non deve morire e non deve scrivere nel posto sbagliato. */
$impronta_fantasma = mee_lang_impronta_testo( 'Frase che non esiste piu\' nella base', 'it', 'en' );
mee_lang_blocco_segna( $copia_b, $impronta_fantasma, 'GHOST TEXT' );
modifica_post( $id_base_b, '2026-10-09 09:00:00', array( 'post_content' => "<p>Chi siamo nati nel 1990.</p>\n<p>Venite a trovarci in centro.</p>" ) );
ok( mee_lang_rifai_copia( $copia_b ) === true, 'rifai_copia() non muore per un blocco senza posto' );
ok( false === mb_strpos( (string) get_post( $copia_b )->post_content, 'GHOST TEXT', 0, 'UTF-8' ), 'IL BLOCCO SENZA POSTO SI BUTTA: non si scrive una frase nel posto sbagliato' );
ok( false !== mb_strpos( (string) get_post( $copia_b )->post_content, 'WE WERE BORN IN 1990.', 0, 'UTF-8' ), 'l\'altro blocco continua a valere' );

/* Se l'originale cambia troppo, il blocco vecchio non si applica piu' (e non
   si porta dietro niente di sbagliato). */
modifica_post( $id_base_b, '2026-10-10 09:00:00', array( 'post_content' => '<p>Il testo e\' tutto nuovo e diverso.</p>' ) );
mee_lang_rifai_copia( $copia_b );
ok( (string) get_post( $copia_b )->post_content === '<p>Il testo e\' tutto nuovo e diverso.</p>', 'con la base cambiata il blocco vecchio non si applica: si scrive la base' );

/* ---------------------------------------------------------------- *
 * 11. Lo stato del gruppo, lingua per lingua                       *
 * ---------------------------------------------------------------- */
echo "stato del gruppo\n";

$stato = mee_lang_stato_gruppo( $id_base3 );
ok( ( $stato['it']['stato'] ?? '' ) === 'base', 'la lingua base ha sempre lo stato base' );
ok( (int) ( $stato['it']['id'] ?? 0 ) === 70, 'la pillola della base punta all\'originale' );
ok( ( $stato['en']['stato'] ?? '' ) === 'ok', 'la copia appena rifatta e\' ok' );
ok( (int) ( $stato['en']['id'] ?? 0 ) === $copia_en3, 'la pillola inglese punta alla copia' );

modifica_post( $id_base3, '2026-10-11 12:00:00', array( 'post_title' => 'Primavera 2028' ) );
$stato2 = mee_lang_stato_gruppo( $id_base3 );
ok( ( $stato2['it']['stato'] ?? '' ) === 'base', 'la base resta base anche dopo una modifica' );
ok( ( $stato2['en']['stato'] ?? '' ) === 'da_aggiornare', 'DOPO LA MODIFICA la copia e\' da_aggiornare' );

$stato3 = mee_lang_stato_gruppo( $copia_en3 );
ok( ( $stato3['it']['stato'] ?? '' ) === 'base' && ( $stato3['en']['stato'] ?? '' ) === 'da_aggiornare', 'lo stato e\' lo stesso letto dalla copia' );
ok( mee_lang_stato_gruppo( 0 ) === array(), 'un ID senza senso non ha stato' );

/* ---------------------------------------------------------------- *
 * 12. Quante copie vecchie ci sono, con UNA query                  *
 * ---------------------------------------------------------------- */
echo "quante da aggiornare\n";

$GLOBALS['__query_get_posts'] = 0;
$avuto                        = mee_lang_quante_da_aggiornare();
$atteso                       = array( 'de' => 1, 'en' => 1 );
$ordinato                     = $avuto;
ksort( $ordinato );
ok( $ordinato === $atteso, 'conta una copia vecchia per lingua e NON conta quelle fresche (de 1, en 1; avuto: ' . json_encode( $avuto ) . ')' );
ok( $GLOBALS['__query_get_posts'] === 1, 'costa UNA query sola, non una per post (get_posts chiamata ' . $GLOBALS['__query_get_posts'] . ' volta/e)' );
ok( ! isset( $GLOBALS['__args_get_posts']['suppress_filters'] ), 'niente suppress_filters nella query (e\' un errore che il Plugin Check segnala)' );
ok( (int) ( $GLOBALS['__args_get_posts']['posts_per_page'] ?? 0 ) === -1 && ( $GLOBALS['__args_get_posts']['fields'] ?? '' ) === 'ids' && ( $GLOBALS['__args_get_posts']['meta_key'] ?? '' ) === 'mee_lang_base', 'la query e\' quella giusta: tutti gli ID con il meta mee_lang_base, in un colpo solo' );

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
