<?php
/**
 * Arbitro per il motore SEO di mee-lang (includes/seo.php).
 *
 * PHP puro con il WordPress finto scritto a mano, come le prove di mee-table:
 * la prova si deve poter lanciare senza WordPress, senza database e senza
 * chiamate di rete.
 *
 * Regole che si verificano qui (le dodici chieste dal compito):
 * 1. un post senza niente torna due stringhe vuote, mai null;
 * 2. salvare in tedesco poi in francese NON cancella il tedesco;
 * 3. una descrizione con un a capo dentro viene salvata su una riga sola;
 * 4. una lingua inventata (xx) non si salva;
 * 5. una lingua senza titolo torna stringa VUOTA, non il titolo del post;
 * 6. l'alt della foto: il nostro, il ripiego sul campo nativo di WordPress per
 *    la lingua del sito, e vuoto per una lingua senza alt;
 * 7. salvare un alt non cancella quello delle altre lingue;
 * 8. il titolo del documento cambia con il nostro e resta IDENTICO senza;
 * 9. l'attributo alt si sostituisce col nostro e NON si cancella mai quello di
 *    WordPress quando il nostro e' vuoto;
 * 10. il conteggio delle pagine a cui mancano i testi, con UNA query sola;
 * 11. con Yoast attivo la nostra meta description NON si stampa (nessun
 *     doppione): il testo passa dal filtro di Yoast;
 * 12. i consigli sono 60/160/125.
 *
 * Le prove in piu' riguardano i bordi che si rompono in produzione: la pagina
 * dell'amministrazione (dove non si tocca il titolo), un 404 (is_singular
 * false), RankMath, e il conteggio che dopo un salvataggio non resta vecchio.
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['__locale']         = 'it_IT';
$GLOBALS['__opzioni']        = array();
$GLOBALS['__post']           = array();
$GLOBALS['__meta']           = array();
$GLOBALS['__permalink_base'] = 'https://sito.test';
$GLOBALS['__query_get_posts'] = 0;
$GLOBALS['__args_get_posts']  = array();

/* Lo stato della finta pagina che si sta guardando. */
$GLOBALS['__singolare']      = true;
$GLOBALS['__admin']          = false;
$GLOBALS['__corrente_id']    = 0;


if ( ! function_exists( 'get_option' ) ) { function get_option( $n, $d = false ) { return $GLOBALS['__opzioni'][ $n ] ?? $d; } }
if ( ! function_exists( 'get_locale' ) ) { function get_locale() { return $GLOBALS['__locale']; } }
if ( ! function_exists( 'apply_filters' ) ) { function apply_filters( $t, $v ) { return $v; } }
if ( ! function_exists( 'add_filter' ) ) { function add_filter( $t, $c, $p = 10, $a = 1 ) { $GLOBALS['__filtri'][ $t ][] = $c; return true; } }
if ( ! function_exists( 'add_action' ) ) { function add_action( $t, $c, $p = 10, $a = 1 ) { return true; } }
if ( ! function_exists( 'has_filter' ) ) { function has_filter( $t, $c = false ) { return false; } }
if ( ! function_exists( 'switch_to_locale' ) ) { function switch_to_locale( $l ) { return true; } }
if ( ! function_exists( 'is_wp_error' ) ) { function is_wp_error( $t ) { return false; } }
if ( ! function_exists( 'esc_url' ) ) { function esc_url( $u ) { return $u; } }
if ( ! function_exists( 'esc_attr' ) ) { function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); } }
if ( ! function_exists( 'esc_html' ) ) { function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); } }
if ( ! function_exists( 'sanitize_key' ) ) { function sanitize_key( $k ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $k ) ); } }
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $t ) {
		$t = strip_tags( (string) $t );
		return trim( preg_replace( '/\s+/', ' ', $t ) );
	}
}
if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	function sanitize_textarea_field( $t ) {
		return trim( strip_tags( (string) $t ) );
	}
}
if ( ! function_exists( 'current_time' ) ) {
	function current_time( $formato = 'mysql' ) {
		if ( 'timestamp' === $formato ) { return 1759900000; }
		return '2026-10-08 09:00:00';
	}
}
if ( ! function_exists( 'is_admin' ) ) { function is_admin() { return (bool) $GLOBALS['__admin']; } }
if ( ! function_exists( 'is_singular' ) ) { function is_singular() { return (bool) $GLOBALS['__singolare']; } }
if ( ! function_exists( 'get_queried_object_id' ) ) { function get_queried_object_id() { return (int) $GLOBALS['__corrente_id']; } }
if ( ! function_exists( 'get_post' ) ) {
	function get_post( $id = 0 ) {
		$id = (int) $id;
		if ( $id <= 0 ) { return null; }
		return $GLOBALS['__post'][ $id ] ?? null;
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
if ( ! function_exists( 'get_permalink' ) ) {
	function get_permalink( $id = 0 ) {
		$p = $GLOBALS['__post'][ (int) $id ] ?? null;
		if ( ! $p ) { return ''; }
		return rtrim( $GLOBALS['__permalink_base'], '/' ) . '/' . $p->post_name . '/';
	}
}
if ( ! function_exists( 'get_posts' ) ) {
	function get_posts( $args = array() ) {
		$GLOBALS['__query_get_posts']++;
		$GLOBALS['__args_get_posts'][] = (array) $args;

		$tipo    = (string) ( $args['post_type'] ?? 'post' );
		$stato   = (string) ( $args['post_status'] ?? 'publish' );
		$quanti  = isset( $args['posts_per_page'] ) ? (int) $args['posts_per_page'] : 5;
		$campi   = (string) ( $args['fields'] ?? '' );
		$solo_id = ( 'ids' === $campi );

		$trovati = array();
		foreach ( $GLOBALS['__post'] as $id => $p ) {
			if ( 'any' !== $tipo && (string) $p->post_type !== $tipo ) { continue; }
			if ( 'any' !== $stato && (string) $p->post_status !== $stato ) { continue; }
			$trovati[ (int) $id ] = $p;
		}
		krsort( $trovati );

		$uscita = array();
		foreach ( $trovati as $id => $p ) {
			if ( $quanti > 0 && count( $uscita ) >= $quanti ) { break; }
			$uscita[] = $solo_id ? (int) $id : $p;
		}
		return $uscita;
	}
}

require __DIR__ . '/../includes/lingue.php';
/* relazioni.php serve per mee_lang_lingua_del_post() e
   mee_lang_lingue_del_gruppo(): sono le due funzioni che dicono in che lingua
   e' un post e quali lingue ha il suo gruppo. */
require __DIR__ . '/../includes/relazioni.php';
/* lingua-corrente.php serve per mee_lang_post_corrente_id() e
   mee_lang_lingua_corrente(): senza questo file l'ID della pagina che si guarda
   sarebbe 0 e le prove del titolo, dell'alt e della meta description non
   proverebbero niente. */
require __DIR__ . '/../includes/lingua-corrente.php';
require __DIR__ . '/../includes/seo.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

/**
 * Un post finto (pagina o allegato).
 */
function post_finto( $id, $titolo, $slug, $tipo = 'page', $stato = 'publish' ) {
	$GLOBALS['__post'][ (int) $id ] = (object) array(
		'ID'           => (int) $id,
		'post_type'    => $tipo,
		'post_status'  => $stato,
		'post_title'   => $titolo,
		'post_name'    => $slug,
		'post_content' => '',
	);
	return (int) $id;
}

/**
 * Cattura quello che una funzione stampa (per la meta description).
 */
function presa( $funzione ) {
	ob_start();
	call_user_func( $funzione );
	return ob_get_clean();
}

/* =====================================================================
 * Il sito di prova: italiano (lingua del sito), tedesco, francese, inglese.
 * ================================================================== */
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'de', 'fr', 'en' );

post_finto( 201, 'Chi siamo', 'chi-siamo', 'page' );
post_finto( 202, 'Contatti', 'contatti', 'page' );
post_finto( 203, 'Bozza interna', 'bozza-interna', 'page', 'draft' );
post_finto( 204, 'Articolo vecchio', 'articolo-vecchio', 'post' );
post_finto( 301, 'Foto della sala', 'foto-sala', 'attachment' );

/* Le pagine 201 e 202 hanno il gruppo delle quattro lingue: sono le lingue per
   cui si puo' scrivere il loro SEO. */
$gruppo = array( 'it' => 201, 'de' => 501, 'fr' => 502, 'en' => 503 );
$GLOBALS['__meta'][201]['mee_lang_gruppo'] = array( $gruppo );
$GLOBALS['__meta'][202]['mee_lang_gruppo'] = array( $gruppo );
$GLOBALS['__meta'][201]['mee_lang']        = array( 'it' );
$GLOBALS['__meta'][202]['mee_lang']        = array( 'it' );
/* La 204 e' un articolo solo in italiano: non ha altri rami. */
$GLOBALS['__meta'][204]['mee_lang']        = array( 'it' );

/* Il campo alt NATIVO di WordPress, sull'allegato: e' quello che c'e' gia'. */
$GLOBALS['__meta'][301]['_wp_attachment_image_alt'] = array( 'La sala del ristorante' );

/* =====================================================================
 * 1. Un post senza niente: due stringhe vuote, mai null.
 * ================================================================== */
echo "\n-- 1. lettura di un post vuoto --\n";
$vuoto = mee_lang_seo_leggi( 201, 'it' );
ok( is_array( $vuoto ), 'mee_lang_seo_leggi() torna un array' );
ok( array( 'titolo', 'descrizione' ) === array_keys( $vuoto ), 'con le due chiavi titolo e descrizione' );
ok( '' === $vuoto['titolo'] && '' === $vuoto['descrizione'], 'e due stringhe vuote, mai null' );
ok( ! isset( $vuoto['titolo'] ) || null !== $vuoto['titolo'], 'il titolo non e\' null' );
ok( '' === mee_lang_seo_titolo( 201, 'it' ), 'il titolo di una lingua vuota e\' stringa vuota' );
ok( '' === mee_lang_seo_descrizione( 201, 'it' ), 'la descrizione di una lingua vuota e\' stringa vuota' );

/* =====================================================================
 * 2. Salvo in de, poi in fr: il de c'e' ancora.
 * ================================================================== */
echo "\n-- 2. non si cancellano le altre lingue --\n";
ok( true === mee_lang_seo_salva( 201, 'de', 'Ueber uns', 'Wer wir sind, in einem Satz.' ), 'salva in tedesco' );
ok( true === mee_lang_seo_salva( 201, 'fr', 'Qui sommes-nous', 'Qui nous sommes, en une phrase.' ), 'salva in francese' );

$de = mee_lang_seo_leggi( 201, 'de' );
ok( 'Ueber uns' === $de['titolo'], 'il titolo tedesco si rilegge' );
ok( 'Wer wir sind, in einem Satz.' === $de['descrizione'], 'la descrizione tedesca si rilegge' );

$fr = mee_lang_seo_leggi( 201, 'fr' );
ok( 'Qui sommes-nous' === $fr['titolo'], 'il titolo francese si rilegge' );

$mappa = get_post_meta( 201, 'mee_lang_seo', true );
ok( is_array( $mappa ) && isset( $mappa['de'], $mappa['fr'] ), 'nel meta ci sono tutte e due le lingue' );
ok( 'Ueber uns' === ( $mappa['de']['titolo'] ?? '' ), 'il tedesco non e\' stato sovrascritto dal francese' );

/* La lingua italiana resta vuota: non si inventa niente. */
ok( '' === mee_lang_seo_titolo( 201, 'it' ), 'la lingua italiana non ha un titolo nostro' );

/* =====================================================================
 * 3. Una descrizione con un a capo dentro sta su una riga sola.
 * ================================================================== */
echo "\n-- 3. gli a capo spariscono --\n";
mee_lang_seo_salva( 202, 'de', "Kontakt\nuns", "Zeile eins\nZeile zwei\n\nZeile drei" );
$k = mee_lang_seo_leggi( 202, 'de' );
ok( false === strpos( $k['titolo'], "\n" ), 'il titolo salvato non ha a capo' );
ok( false === strpos( $k['descrizione'], "\n" ), 'la descrizione salvata non ha a capo' );
ok( false === strpos( $k['descrizione'], "\r" ), 'ne\' ritorni a capo di Windows' );
ok( 'Zeile eins Zeile zwei Zeile drei' === $k['descrizione'], 'le tre righe sono diventate una, con lo spazio giusto' );

/* E anche l'alt di una foto sta su una riga sola. */
mee_lang_alt_salva( 301, 'de', "Die Halle\nvon innen" );
ok( 'Die Halle von innen' === mee_lang_alt_immagine( 301, 'de' ), 'anche l\'alt sta su una riga sola' );

/* =====================================================================
 * 4. Una lingua inventata (xx) non si salva.
 * ================================================================== */
echo "\n-- 4. le lingue inventate non entrano --\n";
ok( false === mee_lang_seo_salva( 202, 'xx', 'Titolo finto', 'Descrizione finta' ), 'xx non si salva (torna false)' );
$mappa202 = get_post_meta( 202, 'mee_lang_seo', true );
ok( ! isset( $mappa202['xx'] ), 'e nel meta non c\'e\' nessun xx' );
ok( false === mee_lang_alt_salva( 301, 'xx', 'Alt finto' ), 'nemmeno un alt in xx si salva' );
$mappa_alt = get_post_meta( 301, 'mee_lang_alt', true );
ok( ! isset( $mappa_alt['xx'] ), 'e nel meta degli alt non c\'e\' nessun xx' );

/* =====================================================================
 * 5. Una lingua senza testo torna stringa vuota, non il titolo del post.
 * ================================================================== */
echo "\n-- 5. nessun ripiego inventato --\n";
ok( '' === mee_lang_seo_titolo( 202, 'en' ), 'l\'inglese non ha titolo: torna stringa vuota' );
ok( 'Contatti' !== mee_lang_seo_titolo( 202, 'en' ), 'e NON torna il titolo del post (sarebbe una bugia)' );

/* =====================================================================
 * 6. L'alt della foto: il nostro, il ripiego nativo, il vuoto.
 * ================================================================== */
echo "\n-- 6. l'alt text di una foto --\n";
ok( 'Die Halle von innen' === mee_lang_alt_immagine( 301, 'de' ), 'il nostro alt tedesco vince' );
ok( 'La sala del ristorante' === mee_lang_alt_immagine( 301, 'it' ), 'per la lingua del sito si ripiega su quello di WordPress' );
ok( '' === mee_lang_alt_immagine( 301, 'en' ), 'per una lingua senza alt nostro torna vuoto' );

/* Il ripiego vale solo per la lingua del sito: in francese non si mostra
   l'italiano. */
ok( '' === mee_lang_alt_immagine( 301, 'fr' ), 'in francese NON si mostra l\'alt italiano' );

/* Se scriviamo un alt italiano nostro, vince il nostro anche sulla lingua del
   sito (il campo nativo resta li', non si cancella). */
mee_lang_alt_salva( 301, 'it', 'La nostra sala' );
ok( 'La nostra sala' === mee_lang_alt_immagine( 301, 'it' ), 'il nostro alt italiano vince sul campo nativo' );
ok( 'La sala del ristorante' === get_post_meta( 301, '_wp_attachment_image_alt', true ), 'il campo nativo di WordPress e\' ancora li\'' );

/* =====================================================================
 * 7. Salvare un alt non cancella le altre lingue.
 * ================================================================== */
echo "\n-- 7. gli alt delle altre lingue restano --\n";
mee_lang_alt_salva( 301, 'en', 'The dining room' );
ok( 'The dining room' === mee_lang_alt_immagine( 301, 'en' ), 'l\'inglese si e\' salvato' );
ok( 'Die Halle von innen' === mee_lang_alt_immagine( 301, 'de' ), 'il tedesco c\'e\' ancora' );
ok( 'La nostra sala' === mee_lang_alt_immagine( 301, 'it' ), 'e nemmeno l\'italiano e\' sparito' );

/* =====================================================================
 * 8. Il titolo del documento.
 * ================================================================== */
echo "\n-- 8. il titolo del documento --\n";
/* La lingua della pagina e' l'italiano (lingua del sito), quindi qui serve un
   titolo SEO italiano sulla 201: le prove 2 e 3 hanno scritto solo de e fr. */
mee_lang_seo_salva( 201, 'it', 'Chi siamo', 'Siamo un ristorante di pesce.' );
$GLOBALS['__singolare']   = true;
$GLOBALS['__admin']       = false;
$GLOBALS['__corrente_id'] = 201;

ok( 'Chi siamo' === mee_lang_seo_titolo_documento( 'Chi siamo - Sito' ), 'con il nostro titolo vince il nostro' );

/* Una pagina senza il nostro titolo: il titolo del tema resta IDENTICO. */
$GLOBALS['__corrente_id'] = 202;
ok( 'Contatti - Sito' === mee_lang_seo_titolo_documento( 'Contatti - Sito' ), 'senza il nostro il titolo resta identico' );

/* In amministrazione non si tocca niente, nemmeno se c'e' il nostro. */
$GLOBALS['__corrente_id'] = 201;
$GLOBALS['__admin']       = true;
ok( 'Chi siamo - Sito' === mee_lang_seo_titolo_documento( 'Chi siamo - Sito' ), 'in amministrazione il titolo non si tocca' );
$GLOBALS['__admin']       = false;

/* Fuori da una pagina singola (un archivio, un 404) non si tocca niente. */
$GLOBALS['__singolare'] = false;
ok( 'Archivio - Sito' === mee_lang_seo_titolo_documento( 'Archivio - Sito' ), 'in un archivio il titolo non si tocca' );
$GLOBALS['__singolare'] = true;

/* =====================================================================
 * 9. L'attributo alt delle immagini.
 * ================================================================== */
echo "\n-- 9. l'attributo alt --\n";
$GLOBALS['__corrente_id'] = 201;

/* La lingua della pagina e' l'italiano: ci serve un nostro alt italiano, che e'
   quello che deve vincere sul campo nativo di WordPress. */
mee_lang_alt_salva( 301, 'it', 'La nostra sala' );

$attr = mee_lang_seo_alt_attributi( array( 'alt' => 'La sala del ristorante' ), (object) array( 'ID' => 301 ), 'medium' );
ok( 'La nostra sala' === ( $attr['alt'] ?? '' ), 'con il nostro alt l\'attributo si sostituisce' );

/* Il caso che conta: il nostro alt per la lingua e' VUOTO. Allora l'alt di
   WordPress deve restare intatto, non sparire. */
mee_lang_alt_salva( 301, 'it', '' );
ok( '' === mee_lang_alt_immagine( 301, 'it' ), 'il nostro alt italiano ora e\' vuoto (ma il campo nativo c\'e\')' );
$attr = mee_lang_seo_alt_attributi( array( 'alt' => 'La sala del ristorante' ), (object) array( 'ID' => 301 ), 'medium' );
ok( 'La sala del ristorante' === ( $attr['alt'] ?? '' ), 'con il nostro alt vuoto quello di WordPress RESTA' );

/* Senza allegato non si fa niente. */
$attr = mee_lang_seo_alt_attributi( array( 'alt' => 'x' ), null, 'medium' );
ok( 'x' === ( $attr['alt'] ?? '' ), 'senza allegato l\'attributo resta come stava' );

/* =====================================================================
 * 10. Quante pagine hanno i testi SEO incompleti.
 * ================================================================== */
echo "\n-- 10. il conteggio delle pagine --\n";

/* La 201 ha de e fr completi. La 201 ha l'italiano incompleto (solo titolo),
   ma la lingua del sito (italiano) resta FUORI dal conto: per l'originale non
   salviamo mai un nostro meta SEO, quindi contarla vorrebbe dire segnalare
   ogni pagina pubblicata come incompleta. Il conto deve dire 2 in inglese e
   1 in francese, e non nominare l'italiano. */
mee_lang_seo_salva( 201, 'it', 'Chi siamo', '' );
mee_lang_seo_salva( 202, 'it', 'Contatti', 'Scrivici, ti rispondiamo noi.' );
mee_lang_seo_salva( 202, 'de', 'Kontakt', 'Schreib uns, wir antworten.' );
/* La 204 e' un articolo, non una pagina: nel conto delle pagine non entra. */
mee_lang_seo_salva( 204, 'it', 'Articolo', 'Un articolo.' );

$GLOBALS['__query_get_posts']  = 0;
$GLOBALS['__args_get_posts']   = array();
mee_lang_seo_dimentica_conteggi();

$mancano = mee_lang_seo_quante_mancano( 'page' );
ok( is_array( $mancano ), 'il conteggio torna un array' );
ok( ! isset( $mancano['it'] ), 'la lingua del sito non entra nel conto (per l\'originale non salviamo mai un nostro meta SEO)' );
ok( 2 === ( $mancano['en'] ?? -1 ), 'le due pagine senza niente in inglese si contano (en = 2)' );
ok( 1 === ( $mancano['fr'] ?? -1 ), 'in francese manca solo la 202 (fr = 1)' );
ok( ! isset( $mancano['de'] ), 'il tedesco ce l\'ha tutta: non compare nell\'elenco' );

/* Il conto non deve essere una query per pagina. */
ok( 1 === $GLOBALS['__query_get_posts'], 'il conteggio costa UNA query, non una per pagina' );
$query_prima = $GLOBALS['__query_get_posts'];
mee_lang_seo_quante_mancano( 'page' );
ok( $query_prima === $GLOBALS['__query_get_posts'], 'la seconda chiamata non rifa\' la query (esito ricordato)' );

/* Dopo un salvataggio il conto non deve restare vecchio. */
mee_lang_seo_salva( 201, 'it', 'Chi siamo', 'Siamo un ristorante di pesce.' );
$mancano = mee_lang_seo_quante_mancano( 'page' );
ok( ! isset( $mancano['it'] ), 'dopo il salvataggio l\'italiano non risulta piu\' incompleto' );

/* Un articolo ha il suo conto, separato da quello delle pagine. */
$mancano_post = mee_lang_seo_quante_mancano( 'post' );
ok( ! isset( $mancano_post['it'] ), 'l\'articolo 204 in italiano e\' completo' );

/* =====================================================================
 * 11. La meta description: mai due nella stessa pagina.
 * ================================================================== */
echo "\n-- 11. la meta description e il doppione --\n";
$GLOBALS['__corrente_id'] = 201;
ok( false === defined( 'WPSEO_VERSION' ), 'Yoast non e\' attivo in questa prova' );

$uscita = presa( 'mee_lang_seo_meta_description' );
ok( false !== strpos( $uscita, '<meta name="description"' ), 'senza plugin di SEO la stampiamo noi' );
ok( false !== strpos( $uscita, 'Siamo un ristorante di pesce.' ), 'con dentro la nostra descrizione' );
ok( false === strpos( $uscita, '&lt;' ), 'la descrizione esce gia\' passata da esc_attr' );

/* Una pagina senza NIENTE, in nessuna lingua: non si stampa un tag vuoto.
   (La 202 ha il tedesco: per la lingua italiana non ha testo, ma per una prova
   che non deve dipendere da cosa hanno scritto le prove di prima si usa la
   203, che non ha proprio niente.) */
$GLOBALS['__corrente_id'] = 203;
ok( '' === presa( 'mee_lang_seo_meta_description' ), 'senza la nostra descrizione non si stampa niente' );

/* =====================================================================
 * 12. I consigli.
 * ================================================================== */
echo "\n-- 12. i consigli --\n";
$consigli = mee_lang_seo_consigli();
ok( 60 === ( $consigli['titolo'] ?? 0 ), 'il titolo consigliato e\' 60 caratteri' );
ok( 160 === ( $consigli['descrizione'] ?? 0 ), 'la descrizione consigliata e\' 160 caratteri' );
ok( 125 === ( $consigli['alt'] ?? 0 ), 'l\'alt consigliato e\' 125 caratteri' );

/* =====================================================================
 * 13. Le lingue del post: quelle del gruppo.
 * ================================================================== */
echo "\n-- 13. le lingue del post --\n";
ok( array( 'it', 'de', 'fr', 'en' ) === mee_lang_seo_lingue_del_post( 201 ), 'col gruppo si prendono le lingue del gruppo' );
ok( array( 'it' ) === mee_lang_seo_lingue_del_post( 204 ), 'un articolo senza traduzioni ha solo la lingua del sito' );

/* =====================================================================
 * 14. L'elenco per la scheda SEO del pannello.
 * ================================================================== */
echo "\n-- 14. le righe per il pannello --\n";
$righe = mee_lang_seo_righe( 'page', 50 );
ok( 2 === count( $righe ), 'l\'elenco ha le due pagine pubblicate (la bozza non entra)' );

$per_id = array();
foreach ( $righe as $riga ) { $per_id[ (int) $riga['id'] ] = $riga; }
ok( isset( $per_id[201], $per_id[202] ), 'ci sono la 201 e la 202' );
ok( ! isset( $per_id[203] ), 'la bozza 203 non entra' );
ok( ! isset( $per_id[204] ), 'l\'articolo 204 non entra nell\'elenco delle pagine' );

$riga201 = $per_id[201];
ok( 'Chi siamo' === $riga201['titolo'], 'la riga porta il titolo VERO della pagina, non quello SEO' );
ok( is_array( $riga201['lingue'] ) && isset( $riga201['lingue']['de'] ), 'ogni riga porta le lingue del gruppo' );
ok( true === ( $riga201['lingue']['de']['completo'] ?? null ), 'il tedesco della 201 e\' completo (titolo e descrizione)' );
ok( 'Ueber uns' === ( $riga201['lingue']['de']['titolo'] ?? '' ), 'col titolo SEO dentro' );
ok( false === ( $riga201['lingue']['en']['completo'] ?? null ), 'l\'inglese della 201 non e\' completo' );
ok( '' === ( $riga201['lingue']['en']['titolo'] ?? 'x' ), 'e il titolo e\' vuoto, non inventato' );

/* Niente suppress_filters nelle query: e' un errore del Plugin Check. */
$con_suppress = false;
foreach ( $GLOBALS['__args_get_posts'] as $args ) {
	if ( array_key_exists( 'suppress_filters', $args ) ) { $con_suppress = true; }
}
ok( false === $con_suppress, 'nessuna query usa suppress_filters' );

/* Un tipo di contenuto svuotato non deve far ripiegare WordPress sui post: si
   chiede sempre una pagina vera. */
$GLOBALS['__args_get_posts'] = array();
mee_lang_seo_righe( '!!', 50 );
ok( 'page' === ( $GLOBALS['__args_get_posts'][0]['post_type'] ?? '' ), 'un tipo che si svuota diventa page, non post' );
ok( 50 === ( $GLOBALS['__args_get_posts'][0]['posts_per_page'] ?? 0 ), 'e il numero di righe prende il ripiego 50' );

/* =====================================================================
 * 15. Con Yoast attivo la meta description non si stampa: si passa dal filtro.
 * ================================================================== */
echo "\n-- 15. con Yoast attivo --\n";
define( 'WPSEO_VERSION', '21.0' );
$GLOBALS['__corrente_id'] = 201;

ok( '' === presa( 'mee_lang_seo_meta_description' ), 'con Yoast NON stampiamo nessuna meta description' );

/* Il nostro testo arriva a Yoast dal suo filtro. */
ok( 'Chi siamo' === mee_lang_seo_filtro_yoast_titolo( 'Titolo di Yoast' ), 'il titolo di Yoast diventa il nostro' );
ok( 'Siamo un ristorante di pesce.' === mee_lang_seo_filtro_yoast_descrizione( 'Descrizione di Yoast' ), 'e la sua description pure' );

/* Se noi non abbiamo niente, il testo di Yoast resta com'e'. (La 203 non ha
   nessun testo SEO: e' la pagina giusta per questa prova.) */
$GLOBALS['__corrente_id'] = 203;
ok( 'Titolo di Yoast' === mee_lang_seo_filtro_yoast_titolo( 'Titolo di Yoast' ), 'senza il nostro il titolo di Yoast resta' );
ok( 'Descrizione di Yoast' === mee_lang_seo_filtro_yoast_descrizione( 'Descrizione di Yoast' ), 'e la sua description resta' );

/* RankMath si comporta uguale. */
$GLOBALS['__corrente_id'] = 201;
ok( 'Chi siamo' === mee_lang_seo_filtro_rankmath_titolo( 'Titolo di RankMath' ), 'anche con RankMath vince il nostro titolo' );
ok( 'Siamo un ristorante di pesce.' === mee_lang_seo_filtro_rankmath_descrizione( 'Descrizione di RankMath' ), 'e la nostra description' );
$GLOBALS['__corrente_id'] = 203;
ok( 'Descrizione di RankMath' === mee_lang_seo_filtro_rankmath_descrizione( 'Descrizione di RankMath' ), 'senza la nostra, RankMath tiene la sua' );

/* Anteprime social di Yoast: og e twitter prendono gli stessi testi. */
foreach ( array(
	'wpseo_opengraph_title'     => 'mee_lang_seo_filtro_yoast_titolo',
	'wpseo_twitter_title'       => 'mee_lang_seo_filtro_yoast_titolo',
	'wpseo_opengraph_desc'      => 'mee_lang_seo_filtro_yoast_descrizione',
	'wpseo_twitter_description' => 'mee_lang_seo_filtro_yoast_descrizione',
) as $gancio => $funzione ) {
	ok( in_array( $funzione, $GLOBALS['__filtri'][ $gancio ] ?? array(), true ), "$gancio e' agganciato a $funzione" );
}

/* [30/10/2026] og:locale di Yoast: sulla pagina tedesca e' de_DE, non il locale del sito. */
post_finto( 205, 'Kontakt', 'kontakt-de', 'page' );
update_post_meta( 205, 'mee_lang', 'de' );
$GLOBALS['__singolare']   = true;
$GLOBALS['__admin']       = false;
$GLOBALS['__corrente_id'] = 205;
ok( 'de_DE' === mee_lang_seo_filtro_yoast_locale( 'it_IT' ), 'og:locale sulla pagina tedesca: de_DE' );
$GLOBALS['__corrente_id'] = 201;
ok( 'it_IT' === mee_lang_seo_filtro_yoast_locale( 'it_IT' ), 'og:locale sulla pagina nella lingua del sito: com\'era' );
ok( in_array( 'mee_lang_seo_filtro_yoast_locale', $GLOBALS['__filtri']['wpseo_locale'] ?? array(), true ), 'wpseo_locale e\' agganciato' );

/* =====================================================================
 * 16. La lingua corrente quando chi chiama non la dice.
 * ================================================================== */
echo "\n-- 16. la lingua della pagina --\n";
/* Sull'allegato 301 non c'e' il meta mee_lang (la lingua di un allegato non
   esiste: le foto sono di tutte le lingue), quindi la catena di
   mee_lang_lingua_corrente() arriva fino alla lingua del sito. */
$GLOBALS['__corrente_id'] = 301;
$GLOBALS['__locale']      = 'de_DE';
ok( 'de' === mee_lang_seo_lingua_corrente(), 'senza lingua sul post vale la lingua del sito (tedesco)' );
ok( 'Ueber uns' === mee_lang_seo_titolo( 201 ), 'il titolo senza lingua usa quella della pagina' );
ok( 'Die Halle von innen' === mee_lang_alt_immagine( 301 ), 'e anche l\'alt' );
$GLOBALS['__locale'] = 'it_IT';

/* E con la lingua del sito italiana l'alt ripiega sul campo nativo di
   WordPress: e' il caso di chi gli alt li ha gia' scritti in italiano.
   Prima si toglie la riga vuota salvata nella prova 9: il ripiego nativo vale
   quando per quella lingua non c'e' NESSUNA riga. */
unset( $GLOBALS['__meta'][301]['mee_lang_alt'][0]['it'], $GLOBALS['__meta'][301]['mee_lang_alt'][0]['en'] );
$GLOBALS['__corrente_id'] = 301;
ok( 'La sala del ristorante' === mee_lang_alt_immagine( 301 ), 'in italiano l\'alt ripiega su quello di WordPress' );
ok( '' === mee_lang_alt_immagine( 301, 'en' ), 'ma in inglese, se non c\'e\' il nostro, resta vuoto (niente italiano sotto un\'altra lingua)' );

/* La rotta REST degli alt scrive UNA lingua senza cancellare le altre. */
if ( ! function_exists( 'rest_ensure_response' ) ) { function rest_ensure_response( $r ) { return $r; } }
if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		public $stato = 0;
		public function __construct( $c = '', $m = '', $d = array() ) { $this->stato = isset( $d['status'] ) ? $d['status'] : 0; }
	}
}
$GLOBALS['__meta'][301]['mee_lang_alt'][0] = array( 'it' => 'Sala' );
$risposta = mee_lang_alt_rotta_scrivi( array( 'id' => 301, 'lingua' => 'en', 'alt' => 'Dining room' ) );
ok( is_array( $risposta ) && 'Dining room' === $risposta['alt'], 'la rotta REST scrive l\'alt in inglese e lo restituisce' );
ok( 'Sala' === mee_lang_alt_immagine( 301, 'it' ), 'e l\'alt italiano resta com\'era' );
$errore = mee_lang_alt_rotta_scrivi( array( 'id' => 301, 'lingua' => 'xx', 'alt' => 'No' ) );
ok( $errore instanceof WP_Error && 400 === $errore->stato, 'una lingua inventata e\' rifiutata con 400' );

/* La rotta REST del SEO scrive titolo e descrizione di UNA lingua e non cancella il resto. */
$GLOBALS['__meta'][302]['mee_lang_seo'][0] = array( 'it' => array( 'titolo' => 'Ciao', 'descrizione' => 'Descr it' ) );
$r1 = mee_lang_seo_rotta_scrivi( array( 'id' => 302, 'lingua' => 'en', 'titolo' => 'Hello', 'descrizione' => 'Descr en' ) );
ok( is_array( $r1 ) && 'Hello' === $r1['titolo'] && 'Descr en' === $r1['descrizione'], 'la rotta REST del SEO scrive titolo e descrizione in inglese' );
$r2 = mee_lang_seo_rotta_scrivi( array( 'id' => 302, 'lingua' => 'en', 'titolo' => 'Hello 2' ) );
ok( 'Hello 2' === $r2['titolo'] && 'Descr en' === $r2['descrizione'], 'scrivendo solo il titolo la descrizione resta com\'era' );
$tt = mee_lang_seo_leggi( 302, 'it' );
ok( 'Ciao' === $tt['titolo'] && 'Descr it' === $tt['descrizione'], 'e il SEO italiano resta intatto' );
$e2 = mee_lang_seo_rotta_scrivi( array( 'id' => 302, 'lingua' => 'xx', 'titolo' => 'No' ) );
ok( $e2 instanceof WP_Error && 400 === $e2->stato, 'una lingua inventata e\' rifiutata con 400 anche sul SEO' );

echo $ko === 0 ? "\nTUTTO VERDE\n" : "\n$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
