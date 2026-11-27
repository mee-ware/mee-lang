<?php
/**
 * Plugin Name: mee-lang – Bilingual Translation & hreflang for WooCommerce
 * Description: Finds errors in your multilingual site structure and explains clearly how to fix them, without alarm. One extra language, hreflang and WooCommerce included.
 * Version: 1.0.0
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: mee-table
 * Author URI: https://mee-table.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: mee-lang
 * Domain Path: /languages
 *
 * mee-lang: un plugin multilingue che sta sul sito del cliente e non chiama
 * nessun server nostro. La lingua la decide il cliente, il fornitore di
 * traduzione pure, e la chiave API resta sua.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* A second copy of this plugin may be active: only the first one loaded runs. */
if ( defined( 'MEE_LANG_VERSION' ) ) {
	return;
}

define( 'MEE_LANG_VERSION', '1.0.0' );
define( 'MEE_LANG_PLUGIN_FILE', __FILE__ );
define( 'MEE_LANG_PLUGIN_DIR', __DIR__ );

/**
 * Carica un pezzo del plugin, se c'e'.
 *
 * I file li scrivono piu' mani in parallelo: se un modulo non e' ancora
 * arrivato, il plugin deve continuare a funzionare con quello che c'e', non
 * morire con un errore bianco sul sito del cliente. Quando tutti i moduli
 * esistono, questa guardia non serve piu' a niente e resta come rete.
 */
if ( ! function_exists( 'mee_lang_carica' ) ) {
function mee_lang_carica( $file ) {
	$percorso = MEE_LANG_PLUGIN_DIR . '/includes/' . $file;
	if ( is_readable( $percorso ) ) {
		require_once $percorso;
		return true;
	}
	return false;
}
}

/* L'ordine conta: prima le lingue (tutti le chiamano), poi le relazioni fra i
   post tradotti, poi la lingua della richiesta, e per ultimo chi stampa nella
   pagina. L'hreflang viene per ultimo perche' usa tutti gli altri. */
mee_lang_carica( 'lingue.php' );
/* SOLO-PRO */ mee_lang_carica( 'capacita.php' ); /* FINE-SOLO-PRO */
mee_lang_carica( 'relazioni.php' );
/* Gli elenchi di pagine del tema (menu) non devono mostrare le copie delle
   altre lingue: elenchi.php si appoggia a relazioni.php per sapere la lingua
   di ogni pagina. [9/10/2026] Prima non c'era e il menu del tema mescolava le
   lingue: "Chi siamo" tre volte, l'originale piu' le copie. */
mee_lang_carica( 'elenchi.php' );
mee_lang_carica( 'lingua-corrente.php' );
/* [24/10/2026] Le voci dei menu del tema portano alla pagina nella lingua che si sta
   guardando, col titolo della copia (mai quello scritto a mano dal cliente). */
mee_lang_carica( 'menu.php' );
/* [24/10/2026] I testi di temi e plugin ("Leggi tutto", "Cerca") dalla memoria delle
   traduzioni, solo nel sito pubblico; quelli mancanti si annotano per la coda. */
mee_lang_carica( 'stringhe.php' );
mee_lang_carica( 'stringhe-lingua.php' );
mee_lang_carica( 'stringhe-lingua-parole.php' );
mee_lang_carica( 'stringhe-lingua-dominio.php' );
mee_lang_carica( 'stringhe-lingua-cartella.php' );
mee_lang_carica( 'stringhe-lingua-catalogo.php' );
mee_lang_carica( 'stringhe-lingua-punti.php' );
mee_lang_carica( 'stringhe-lingua-info.php' );
mee_lang_carica( 'stringhe-lingua-esito.php' );
mee_lang_carica( 'stringhe-lingua-attivi.php' );
mee_lang_carica( 'stringhe-lingua-indice.php' );
mee_lang_carica( 'stringhe-lingua-gruppi.php' );
/* [9/10/2026] GLI INDIRIZZI delle pagine tradotte: /de/benvenuti/ e non
   "benvenuti-de". Ordine del titolare, con ragione: la lingua sta davanti,
   come in WPML e Polylang, ed e' quello che si vede nella barra e negli
   hreflang. Sta dopo relazioni.php (gli serve mee_lang_base_id) e dopo
   lingua-corrente.php. */
mee_lang_carica( 'url.php' );
/* [3/11/2026] I VECCHI INDIRIZZI, col 301: durante l'import si salvano le coppie
   vecchio => nuovo (WPML teneva gli slug tradotti) e chi arriva col vecchio link
   non trova un 404. Sta dopo url.php perche' usa i suoi indirizzi. */
mee_lang_carica( 'redirect.php' );
/* [3/11/2026] I redirect che il sito ha gia' (Redirection): si leggono e si portano nella mappa. */
mee_lang_carica( 'redirect-esistenti.php' );
/* [3/11/2026] "Ascolta questa pagina": prima la voce del browser, che non costa niente. */
mee_lang_carica( 'ascolto.php' );
/* [3/11/2026] Il testo dentro Elementor, dove sta quasi tutto il contenuto di un sito vero. */
mee_lang_carica( 'elementor.php' );
/* [3/11/2026] Gli altri page builder (BeTheme, Bricks, Breakdance, Oxygen, SiteOrigin, Divi, WPBakery). */
mee_lang_carica( 'builder.php' );
/* [3/11/2026] Sitemap per lingua con hreflang, migliori di quella nuova di WPML. */
mee_lang_carica( 'sitemap.php' );
/* [3/11/2026] Il testo nei blocchi del tema Newspaper (tagdiv): noweapon.world lo usa. */
mee_lang_carica( 'tema-newspaper.php' );
/* [5/11/2026] I testi salvati nelle impostazioni dei plugin (gli admin texts di WPML): tradotti come le stringhe. */
mee_lang_carica( 'testi-plugin.php' );
/* [9/10/2026] hreflang.php PRIMA di hreflang-gancio.php: il generatore dei tag
   (mee_lang_hreflang_tags) sta li' e il gancio lo chiama. Senza questa riga il
   plugin si caricava lo stesso, le prove in PHP puro restavano verdi, e poi sul
   sito vero, appena c'erano due lingue, OGNI pagina andava in fatal error
   (Call to undefined function mee_lang_hreflang_tags) dentro wp_head. Trovato
   dal giro su WordPress Playground del 9/10/2026. La prova tests/avvio.test.php
   adesso conta i file di includes/ e non lascia piu' nessuno fuori. */
mee_lang_carica( 'hreflang.php' );
mee_lang_carica( 'hreflang-gancio.php' );
/* [17/10/2026] I DATI STRUTTURATI per i motori di risposta (GEO): ogni pagina tradotta
   dichiara in JSON-LD la sua lingua e le sue alternative. */
mee_lang_carica( 'json-ld.php' );
mee_lang_carica( 'seo.php' );

/* La lingua si vede anche nel pannello: colonna «Lingua» negli elenchi di
   pagine e articoli e tendina per vedere una lingua sola (26/10/2026). */
mee_lang_carica( 'admin-colonne.php' );
mee_lang_carica( 'admin-usabilita.php' );
mee_lang_carica( 'controllo-schede.php' );
mee_lang_carica( 'controllo-avvisi.php' );
mee_lang_carica( 'mobile-collega.php' );
mee_lang_carica( 'controllo-gruppi.php' );

/* Tradurre la pagina sulla pagina, sotto ogni paragrafo (26/10/2026). */
mee_lang_carica( 'traduzione-inline.php' );

/* Il motore di traduzione, in ordine di dipendenza: prima come si spezza il
   testo (segmenti) e dove si ricorda cosa e' gia' stato tradotto (memoria),
   poi chi parla col fornitore (traduttore) e infine la coda dei lavori a
   blocchi. Se un modulo non e' ancora arrivato, mee_lang_carica() non fa
   niente e chi lo usa ha la sua guardia function_exists(). */
mee_lang_carica( 'segmenti.php' );
mee_lang_carica( 'memoria.php' );
mee_lang_carica( 'traduttore.php' );
mee_lang_carica( 'coda.php' );

/* L'import da WPML, Polylang e gli altri: prima i lettori (che leggono e basta,
   la fonte non si tocca mai), poi lo smistatore, e per ultimo il motore che
   adotta i post esistenti. Stessa regola: se un modulo non c'e', chi lo usa
   ha la sua guardia function_exists() e il plugin va avanti. */
mee_lang_carica( 'lettori-wpml.php' );
mee_lang_carica( 'lettori-polylang.php' );
/* [17/10/2026] IL TERZO LETTORE: TranslatePress. Ordine del titolare: «dobbiamo importare
   la TranslatePress», e chi arriva da li' non deve rifare niente a mano. */
mee_lang_carica( 'lettori-translatepress.php' );
/* [17/10/2026] Gli altri due lettori: WPGlobus e qTranslate. Entrambi tengono le traduzioni
   dentro il contenuto dei post, quindi si legge con la LORO API quando sono attivi. */
mee_lang_carica( 'lettori-wpglobus.php' );
mee_lang_carica( 'lettori-qtranslatex.php' );
mee_lang_carica( 'lettori-sublanguage.php' );
mee_lang_carica( 'lettori-weglot.php' );
mee_lang_carica( 'lettori-multilingualpress.php' );
/* [31/10/2026] Il lettore di Bogo (post separati collegati da _original_post). */
mee_lang_carica( 'lettori-bogo.php' );
mee_lang_carica( 'lettori-falang.php' );
mee_lang_carica( 'lettori.php' );
mee_lang_carica( 'import.php' );
/* [11/11/2026] L'import continua da solo con il cron, anche a browser chiuso. */
mee_lang_carica( 'import-background.php' );

/* WooCommerce: prima i prodotti (che si appoggiano a relazioni, lingue,
   memoria e traduttore, gia' caricati), poi la vetrina, che usa anche i
   prodotti. Se WooCommerce non c'e' i due file si caricano lo stesso: ogni
   funzione ha la sua guardia e non succede niente. */
mee_lang_carica( 'woocommerce.php' );
mee_lang_carica( 'woocommerce-negozio.php' );
/* [19/11/2026] Categorie e tag unici: fusione reversibile delle copie per lingua. */
mee_lang_carica( 'termini-fusi.php' );
mee_lang_carica( 'termini-descrizione.php' ); // [20/11/2026] descrizione della categoria unica per lingua

mee_lang_carica( 'attivazione.php' );
mee_lang_carica( 'pannello.php' );
/* SOLO-PRO */ mee_lang_carica( 'licenza.php' ); /* FINE-SOLO-PRO */
/* [9/10/2026] La stanza per tradurre a mano: la scrive il lead dopo la
   rabbia giusta del titolare (il pulsante "Traduci" creava la copia vuota e
   non c'era NESSUN posto dove scrivere la traduzione). Sta dopo pannello.php
   perche' usa le sue funzioni (l'elenco dei tipi, lo slug del pannello):
   quelle chiamate stanno dentro le funzioni, quindi l'ordine non e'
   obbligatorio, ma cosi' si legge nell'ordine giusto. */
mee_lang_carica( 'editor.php' );
mee_lang_carica( 'editor-copia.php' );
mee_lang_carica( 'editor-metabox.php' );
mee_lang_carica( 'editor-campi.php' );
/* [9/10/2026] Il CONTESTO VISIVO della stanza (le foto della pagina accanto al
   testo, col bottone per nasconderle) e il MOTORE DELLA LINGUA SOSPETTA (dice
   se un blocco e' ancora nella lingua di partenza). Nascono dalla prova del
   titolare sulla stanza vera: mancavano le foto, e la copia appena creata
   sembrava tradotta mentre dentro aveva ancora l'italiano. */
mee_lang_carica( 'contesto.php' );
mee_lang_carica( 'sospetto.php' );
mee_lang_carica( 'selettore.php' );
/* [28/10/2026] Le bozze tradotte: rivederle e pubblicarle in blocco, solo con un gesto dell'utente. */
mee_lang_carica( 'bozze.php' );

/* 7/11/2026: WordPress carica da solo languages/ (provato su Playground WP 7.1.4). */

/**
 * L'indirizzo della cartella del plugin, per CSS e JavaScript.
 */
if ( ! function_exists( 'mee_lang_url' ) ) {
function mee_lang_url() {
	return plugin_dir_url( MEE_LANG_PLUGIN_FILE );
}
}
