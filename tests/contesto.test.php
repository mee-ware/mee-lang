<?php
/**
 * Arbitro del CONTESTO VISIVO della stanza per tradurre a mano
 * (includes/contesto.php, assets/css/contesto.css, assets/js/contesto.js).
 *
 * Il pezzo che i traduttori veri chiedono da anni: le foto della pagina accanto
 * al testo, per capire DOVE si trova la frase che si sta traducendo. Con un
 * bottone per nasconderle e allargare la finestra di scrittura.
 *
 * PHP puro, senza WordPress: le funzioni di WordPress che servono sono scritte
 * a mano qui sotto e tornano dati decisi dalla prova. Cosi' la prova non dipende
 * dal resto del plugin e se il contesto si rompe si vede subito.
 */

define( 'ABSPATH', __DIR__ . '/' );

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

$GLOBALS['__post']       = null;
$GLOBALS['__thumb']      = 0;
$GLOBALS['__meta_thumb'] = '';
$GLOBALS['__perm']       = '';
$GLOBALS['__att']        = array();
$GLOBALS['__alt']        = array();
$GLOBALS['__filtri']     = array();

if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $tag, $valore ) {
		$args = func_get_args();
		if ( empty( $GLOBALS['__filtri'][ $tag ] ) ) { return $valore; }
		foreach ( $GLOBALS['__filtri'][ $tag ] as $cb ) {
			$valore = call_user_func_array( $cb, array_slice( $args, 1 ) );
		}
		return $valore;
	}
}
if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $tag, $cb, $p = 10, $a = 1 ) { $GLOBALS['__filtri'][ $tag ][] = $cb; return true; }
}

/* --- il WordPress finto: solo quello che il contesto usa ------------------ */

if ( ! function_exists( 'get_post' ) ) {
	function get_post( $id = 0 ) { return $GLOBALS['__post']; }
}
if ( ! function_exists( 'get_post_thumbnail_id' ) ) {
	function get_post_thumbnail_id( $id = 0 ) { return (int) $GLOBALS['__thumb']; }
}
if ( ! function_exists( 'get_post_meta' ) ) {
	function get_post_meta( $id, $chiave, $singolo = false ) {
		$id = (int) $id;
		if ( '_thumbnail_id' === $chiave ) { return $GLOBALS['__meta_thumb']; }
		if ( '_wp_attachment_image_alt' === $chiave ) { return $GLOBALS['__alt'][ $id ] ?? ''; }
		return '';
	}
}
if ( ! function_exists( 'wp_get_attachment_url' ) ) {
	function wp_get_attachment_url( $id ) { return $GLOBALS['__att'][ (int) $id ]['url'] ?? ''; }
}
if ( ! function_exists( 'wp_get_attachment_image_url' ) ) {
	function wp_get_attachment_image_url( $id, $misura = '' ) { unset( $misura ); return $GLOBALS['__att'][ (int) $id ]['medium'] ?? ''; }
}
if ( ! function_exists( 'get_permalink' ) ) {
	function get_permalink( $id = 0 ) { unset( $id ); return $GLOBALS['__perm']; }
}
if ( ! function_exists( 'esc_html' ) ) { function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); } }
if ( ! function_exists( 'esc_attr' ) ) { function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); } }
if ( ! function_exists( 'esc_url' ) ) { function esc_url( $t ) { return str_replace( '&', '&#038;', (string) $t ); } }
if ( ! function_exists( '__' ) ) { function __( $t, $d = null ) { return $t; } }

/** Un post finto con il contenuto che serve alla prova. */
function finto_post( $contenuto = '' ) {
	$GLOBALS['__post'] = (object) array(
		'ID'           => 7,
		'post_title'   => 'Titolo',
		'post_content' => $contenuto,
		'post_excerpt' => '',
	);
}

require_once __DIR__ . '/../includes/contesto.php';

/* ===================================================================== *
 * 1. UNA PAGINA SENZA NIENTE                                             *
 * ===================================================================== */
echo "\n--- una pagina senza niente ---\n";

$GLOBALS['__thumb']      = 0;
$GLOBALS['__meta_thumb'] = '';
$GLOBALS['__perm']       = '';
finto_post( '' );

ok( array() === mee_lang_contesto_foto( 7 ), 'una pagina senza foto non da\' foto' );
ok( '' === mee_lang_contesto_html( 7 ), 'senza foto e senza indirizzo l\'HTML e\' VUOTO: meglio niente che una colonna vuota' );
ok( array() === mee_lang_contesto_foto( 0 ), 'un ID senza senso non da\' foto' );
ok( '' === mee_lang_contesto_html( 0 ), 'un ID senza senso non disegna niente' );
ok( array() === mee_lang_contesto_foto( -3 ), 'un ID negativo non da\' foto' );
ok( '' === mee_lang_contesto_html( 'boh' ), 'un ID che non e\' un numero non disegna niente' );

$GLOBALS['__post'] = null;
ok( array() === mee_lang_contesto_foto( 7 ), 'un post che non esiste non da\' foto' );

/* ===================================================================== *
 * 2. L'IMMAGINE IN EVIDENZA                                              *
 * ===================================================================== */
echo "\n--- l'immagine in evidenza ---\n";

finto_post( '' );
$GLOBALS['__perm']    = '';
$GLOBALS['__thumb']   = 10;
$GLOBALS['__att'][10] = array(
	'url'    => 'https://sito.test/wp/foto-grande.jpg',
	'medium' => 'https://sito.test/wp/foto-grande-300x200.jpg',
);
$GLOBALS['__alt'][10] = 'Sala del locale';

$foto = mee_lang_contesto_foto( 7 );
ok( 1 === count( $foto ), 'l\'immagine in evidenza e\' una foto' );
ok( 10 === $foto[0]['id'], 'la foto porta l\'ID dell\'allegato' );
ok( 'https://sito.test/wp/foto-grande.jpg' === $foto[0]['url'], 'l\'url e\' quello grande' );
ok( 'https://sito.test/wp/foto-grande-300x200.jpg' === $foto[0]['anteprima'], 'l\'anteprima e\' la miniatura medium, non la foto intera' );
ok( 'Sala del locale' === $foto[0]['alt'], 'l\'alt dell\'allegato arriva fino a noi' );

/* Se get_post_thumbnail_id non risponde, si legge '_thumbnail_id' a mano. */
$GLOBALS['__thumb']      = 0;
$GLOBALS['__meta_thumb'] = '10';
ok( 1 === count( mee_lang_contesto_foto( 7 ) ), 'se get_post_thumbnail_id non risponde si legge il campo _thumbnail_id' );
$GLOBALS['__meta_thumb'] = '';

/* Senza miniatura medium si ripiega sulla foto intera. */
$GLOBALS['__thumb'] = 10;
$GLOBALS['__att'][10]['medium'] = '';
ok( 'https://sito.test/wp/foto-grande.jpg' === mee_lang_contesto_foto( 7 )[0]['anteprima'], 'senza miniatura medium l\'anteprima e\' la foto stessa' );
$GLOBALS['__att'][10]['medium'] = 'https://sito.test/wp/foto-grande-300x200.jpg';

/* ===================================================================== *
 * 3. LE FOTO DENTRO IL CONTENUTO                                         *
 * ===================================================================== */
echo "\n--- le foto dentro il contenuto ---\n";

$GLOBALS['__thumb'] = 0;
finto_post( '<p>Testo</p><img src="https://sito.test/wp/a.jpg" alt="Prima foto"><img src="https://sito.test/wp/b.jpg" alt="Seconda foto">' );
$foto = mee_lang_contesto_foto( 7 );
ok( 2 === count( $foto ), 'due <img> nel contenuto = due foto' );
ok( 'https://sito.test/wp/a.jpg' === $foto[0]['url'], 'la prima foto e\' quella che viene prima nel testo' );
ok( 'https://sito.test/wp/b.jpg' === $foto[1]['url'], 'e la seconda viene dopo' );
ok( 'Prima foto' === $foto[0]['alt'], 'l\'alt scritto nel contenuto si tiene' );
ok( 'https://sito.test/wp/a.jpg' === $foto[0]['anteprima'], 'senza allegato l\'anteprima e\' la foto stessa' );
ok( 0 === $foto[0]['id'], 'senza allegato l\'ID resta 0, non si inventa' );

/* Immagine in evidenza + due nel testo = tre foto, in ordine. */
$GLOBALS['__thumb'] = 10;
$foto = mee_lang_contesto_foto( 7 );
ok( 3 === count( $foto ), 'in evidenza + due nel testo = tre foto' );
ok( 10 === $foto[0]['id'], 'l\'immagine in evidenza viene per prima' );

/* Un <img> senza src non e' una foto. */
$GLOBALS['__thumb'] = 0;
finto_post( '<img alt="senza indirizzo"><img src="https://sito.test/wp/c.jpg" alt="Terza">' );
ok( 1 === count( mee_lang_contesto_foto( 7 ) ), 'un <img> senza src non diventa una foto' );

/* Il contenuto senza immagini non aggiunge niente. */
finto_post( '<p>Solo testo, nessuna foto.</p>' );
ok( 0 === count( mee_lang_contesto_foto( 7 ) ), 'un contenuto senza immagini non aggiunge foto' );

/* ===================================================================== *
 * 4. L'HTML                                                              *
 * ===================================================================== */
echo "\n--- l'HTML ---\n";

$GLOBALS['__thumb'] = 0;
finto_post( '<img src="https://sito.test/wp/a.jpg" alt="Prima foto"><img src="https://sito.test/wp/b.jpg" alt="Seconda foto">' );
$GLOBALS['__perm'] = 'https://sito.test/chi-siamo/';
$html = mee_lang_contesto_html( 7 );

ok( false !== strpos( $html, '<aside' ) && false !== strpos( $html, '</aside>' ), 'l\'HTML e\' un aside (e si chiude)' );
ok( false !== strpos( $html, 'id="mee-lang-contesto"' ), 'l\'aside porta l\'id del contratto' );
ok( false !== strpos( $html, 'class="mee-lang-contesto"' ), 'l\'aside porta la classe del contratto' );
ok( false !== strpos( $html, 'Contesto visivo' ), 'l\'aside ha il suo titolo' );
ok( false !== strpos( $html, 'alt="Prima foto"' ), 'l\'alt finisce nell\'attributo alt dell\'immagine' );
ok( false !== strpos( $html, 'alt="Seconda foto"' ), 'e anche il secondo alt c\'e\'' );
ok( 2 === substr_count( $html, '<img ' ), 'le due foto sono nell\'HTML' );
ok( false !== strpos( $html, 'Apri la pagina' ), 'c\'e\' il link per aprire la pagina' );
ok( false !== strpos( $html, 'target="_blank"' ), 'il link apre in una scheda nuova' );
ok( false !== strpos( $html, 'rel="noopener"' ), 'e non da\' il rimando alla pagina aperta (noopener)' );
ok( false !== strpos( $html, 'id="mee-lang-foto-nascondi"' ), 'c\'e\' il bottone per nascondere le foto' );
ok( false !== strpos( $html, 'aria-pressed="false"' ), 'il bottone dichiara il suo stato (aria-pressed)' );
ok( false !== strpos( $html, 'aria-controls="mee-lang-contesto"' ), 'il bottone dichiara cosa comanda (aria-controls)' );
ok( false !== strpos( $html, 'type="button"' ), 'il bottone non manda il modulo per sbaglio' );
ok( false !== strpos( $html, 'data-etichetta-mostra=' ), 'il bottone porta l\'etichetta dell\'altro stato, tradotta da WordPress' );
ok( false !== strpos( $html, 'loading="lazy"' ), 'le miniature si caricano senza bloccare la pagina (loading lazy)' );

/* L'escaping: un indirizzo con la `&` non deve rompere l'HTML. */
$GLOBALS['__perm'] = 'https://sito.test/chi-siamo/?a=1&b=2';
$html = mee_lang_contesto_html( 7 );
ok( false !== strpos( $html, '&#038;' ), 'la & dentro l\'indirizzo viene escapata (niente HTML rotto)' );
ok( false === strpos( $html, '?a=1&b=2"' ), 'la & grezza NON finisce nell\'HTML' );

/* Niente foto, ma la pagina esiste: l'aside si disegna lo stesso, col link. */
$GLOBALS['__thumb'] = 0;
finto_post( '' );
$GLOBALS['__perm'] = 'https://sito.test/chi-siamo/';
$html = mee_lang_contesto_html( 7 );
ok( '' !== $html && false !== strpos( $html, 'Apri la pagina' ), 'senza foto ma con la pagina l\'aside si disegna lo stesso, col solo link' );
ok( false === strpos( $html, '<img ' ), 'e non inventa foto che non ci sono' );

/* ===================================================================== *
 * 5. IL MASSIMO DI FOTO                                                  *
 * ===================================================================== */
echo "\n--- il massimo di foto ---\n";

$tante = '';
for ( $i = 1; $i <= 15; $i++ ) {
	$tante .= '<img src="https://sito.test/wp/f' . $i . '.jpg" alt="F' . $i . '">';
}
finto_post( $tante );
ok( 12 === count( mee_lang_contesto_foto( 7 ) ), 'il massimo di serie e\' 12 foto' );

/* Il filtro cambia il numero, senza aspettare una versione nuova. */
$GLOBALS['__filtri']['mee_lang_contesto_quante'] = array(
	function ( $quante ) { unset( $quante ); return 3; },
);
ok( 3 === count( mee_lang_contesto_foto( 7 ) ), 'il filtro mee_lang_contesto_quante cambia il numero di foto' );
$GLOBALS['__filtri']['mee_lang_contesto_quante'] = array();
ok( 12 === count( mee_lang_contesto_foto( 7 ) ), 'e senza filtro si torna a 12' );

/* ===================================================================== *
 * 6. I DOPPIONI                                                          *
 * ===================================================================== */
echo "\n--- i doppioni ---\n";

finto_post( '<img src="https://sito.test/wp/x.jpg" alt="Uno"><img src="https://sito.test/wp/x.jpg" alt="Due">' );
ok( 1 === count( mee_lang_contesto_foto( 7 ) ), 'lo stesso indirizzo due volte e\' una foto sola' );

/* La stessa foto in evidenza e nel testo: una volta sola. */
$GLOBALS['__thumb']   = 10;
$GLOBALS['__att'][10] = array(
	'url'    => 'https://sito.test/wp/x.jpg',
	'medium' => 'https://sito.test/wp/x-300.jpg',
);
finto_post( '<img src="https://sito.test/wp/x.jpg" alt="Uno">' );
ok( 1 === count( mee_lang_contesto_foto( 7 ) ), 'la stessa foto in evidenza e nel testo non si conta due volte' );
$GLOBALS['__thumb'] = 0;

/* ===================================================================== *
 * 7. IL CONTRATTO DEL FILE                                               *
 * ===================================================================== */
echo "\n--- il contratto ---\n";

$sorgente = (string) file_get_contents( __DIR__ . '/../includes/contesto.php' );
ok( false !== strpos( $sorgente, "if ( ! defined( 'ABSPATH' ) )" ), 'il file esce subito se non e\' WordPress' );
ok( false !== strpos( $sorgente, 'function_exists' ), 'ogni funzione ha la sua guardia (si carica anche con mezzo plugin)' );
ok( false === strpos( $sorgente, 'new DOMDocument' ), 'niente parser DOM: su alcuni hosting la classe non c\'e\'' );
ok( false === strpos( $sorgente, 'class ' ) && false === strpos( $sorgente, 'extends ' ), 'niente classi: funzioni procedurali' );
ok( false === strpos( $sorgente, 'eval(' ), 'niente eval' );
ok( false === strpos( $sorgente, 'suppress_filters' ), 'niente suppress_filters' );
ok( false !== strpos( $sorgente, 'esc_url(' ) && false !== strpos( $sorgente, 'esc_attr(' ) && false !== strpos( $sorgente, 'esc_html(' ), 'tutto esce escapato' );

$css = (string) file_get_contents( __DIR__ . '/../assets/css/contesto.css' );
ok( false !== strpos( $css, '.mee-lang-stanza-corpo' ), 'il CSS conosce la griglia del corpo della stanza' );
ok( false !== strpos( $css, 'grid-template-columns: minmax(0, 1fr) 260px' ), 'a schermo largo: due colonne, testo + 260px di foto' );
ok( false !== strpos( $css, 'min-width: 1100px' ), 'la griglia si accende solo a schermo largo (1100px)' );
ok( false !== strpos( $css, '.mee-lang-foto-nascoste' ), 'il CSS conosce lo stato nascosto' );
ok( false !== strpos( $css, 'max-width: 782px' ), 'il CSS ha la misura del telefono (782px)' );
ok( false !== strpos( $css, 'overflow-x: auto' ), 'sul telefono le foto sono una striscia che si scorre' );
ok( false !== strpos( $css, 'object-fit: cover' ), 'le miniature riempiono il riquadro senza deformarsi' );
ok( false !== strpos( $css, 'border-radius' ), 'le miniature hanno il bordo arrotondato' );
ok( false !== strpos( $css, 'box-sizing: border-box' ), 'box-sizing sull\'elemento stesso quando si da\' una larghezza' );
ok( false === strpos( $css, '!important' ), 'niente !important' );
ok( substr_count( $css, '{' ) === substr_count( $css, '}' ), 'le graffe del CSS sono aperte e chiuse in pari' );

$js = (string) file_get_contents( __DIR__ . '/../assets/js/contesto.js' );
ok( false !== strpos( $js, 'mee_lang_foto_nascoste' ), 'il JS ricorda la scelta in localStorage' );
ok( false !== strpos( $js, 'aria-pressed' ), 'il JS aggiorna aria-pressed' );
ok( false !== strpos( $js, 'try {' ) && false !== strpos( $js, 'catch' ), 'il JS sta dentro try/catch (Safari in incognito non deve dare errori)' );
ok( false === strpos( $js, 'jQuery' ) && false === strpos( $js, 'window.$' ), 'il JS non dipende da jQuery' );
ok( false !== strpos( $js, 'getElementById' ), 'il JS cerca gli elementi per id' );
ok( false !== strpos( $js, 'return;' ), 'il JS esce subito se il bottone o il modulo non ci sono' );

/* ===================================================================== *
 * ESITO                                                                  *
 * ===================================================================== */

echo "\n";
if ( 0 === $ko ) {
	echo "TUTTO VERDE\n";
	exit( 0 );
}
echo $ko . " prove ROSSE\n";
exit( 1 );
