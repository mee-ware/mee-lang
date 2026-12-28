<?php
/**
 * QUELLO CHE FUNZIONAVA NON SI ROMPE.
 *
 * [22/8/2026] «No regression is possible here unless I tell you to regress
 * expressly.» Il titolare l'ha detto dopo aver ritrovato, dentro il lavoro
 * nuovo, un comportamento che gia' andava bene e che era sparito da solo:
 * nella pagina dei locali le schede restavano aperte tutte insieme, e prima
 * se ne apriva una per volta.
 *
 * Una promessa non basta, perche' a rompere e' sempre una modifica fatta
 * pensando ad altro. Qui dentro c'e' una riga per ogni comportamento che il
 * titolare ha chiesto esplicitamente: se una modifica futura lo porta via,
 * questa prova diventa rossa e dice cosa e quando era stato chiesto.
 *
 * Come si aggiunge una voce: si chiede a se stessi «se domani qualcuno
 * riscrive questo pezzo, il titolare se ne accorgerebbe solo usandolo?». Se
 * la risposta e' si', la riga va qui.
 */

$errori = 0;

function meelang_leggi( $percorso ) {
	$f = dirname( __DIR__ ) . '/' . $percorso;
	return is_readable( $f ) ? (string) file_get_contents( $f ) : '';
}

/**
 * @param bool   $condizione  vero = il comportamento c'e' ancora
 * @param string $cosa        cosa deve continuare a succedere
 * @param string $quando      quando e perche' e' stato chiesto
 */
function meelang_regola( $condizione, $cosa, $quando ) {
	global $errori;
	printf( "  %-4s %s\n", $condizione ? 'ok' : 'NO', $cosa );
	if ( ! $condizione ) {
		printf( "       chiesto %s\n", $quando );
		$errori++;
	}
}

$linguajs = meelang_leggi( 'assets/js/editor-lingua.js' );
$php = meelang_leggi( 'includes/admin-colonne.php' );
$ux  = meelang_leggi( 'includes/admin-usabilita.php' );

/* [27/10/2026] «voglio la bandiera anche sopra»: bandierina nella barra nera in alto. */
meelang_regola( false !== strpos( $php, "add_action( 'admin_bar_menu', 'mee_lang_admin_barra_bandiera'" ), 'bandierina e altre lingue nella barra nera in alto', 'il 27/10/2026' );

/* [27/10/2026] Le misure vedono davvero i tre difetti: lista, accesso mancante, lingua in creazione. */
meelang_regola( false !== strpos( $php, "'mee_lang_traduzioni'" ) && false !== strpos( $php, 'Needs update' ) && false !== strpos( $php, 'To translate' ), 'la lista misura la colonna Traduzioni e distingue copie obsolete da quelle mancanti', 'il 27/10/2026' );
meelang_regola( false !== strpos( $php, 'mee_lang_stato_gruppo' ) && false !== strpos( $php, 'To translate' ) && false !== strpos( $php, 'font-size:12px' ) && false !== strpos( $php, 'flex-wrap:wrap' ), 'la lista legge gli stati e misura carattere minimo e ritorno a capo', 'il 27/10/2026' );
meelang_regola( false !== strpos( $ux, 'mee_lang_nuova_lingua' ) && false !== strpos( $ux, 'mee_lang_nuova_base' ), 'la nuova pagina permette di scegliere lingua e pagina originale', 'il 27/10/2026' );
meelang_regola( false !== strpos( $linguajs, 'PluginDocumentSettingPanel' ) && false !== strpos( $linguajs, 'openGeneralSidebar' ) && false !== strpos( $ux, 'rest_after_insert_' ), 'la lingua è visibile nel pannello dell’editor e si salva tramite REST', 'il 27/10/2026' );
meelang_regola( false !== strpos( $ux, "'post-new.php' === \$pagenow" ) && false !== strpos( $ux, 'mee_lang_nuova_lingua' ), 'nell’editor Nuova pagina i controlli compaiono anche col post provvisorio di WordPress', 'il 27/10/2026' );
meelang_regola( false !== strpos( $ux, 'This page is not linked to an original page.' ) && false !== strpos( $ux, 'mee-lang-collega-base' ), 'una pagina tradotta senza originale mostra l’avviso e il controllo per collegarla', 'il 27/10/2026' );
meelang_regola( false !== strpos( $ux, 'mee_lang_crea_e_apri_url' ) && false !== strpos( $ux, 'To translate' ) && false !== strpos( $php, 'font-size:12px' ), 'dall’editor una lingua mancante crea la copia e apre l’editor normale (13/11, ordine del titolare), con etichette da 12px', 'il 27/10/2026' );

/* [27/10/2026] «perché è sparito l'inglese»: nel menu in alto ci sono tutte le lingue. */
meelang_regola( false === strpos( $php, "if ( \$id <= 0 || \$id === \$post_id ) {\n\t\t\tcontinue;\n\t\t}\n\t\t\$link = get_edit_post_link( \$id, 'raw' );\n\t\tif ( ! \$link )" ), 'nel menu in alto c\'e\' anche la lingua della pagina aperta', 'il 27/10/2026' );

/* [28/10/2026] Dopo una traduzione di massa non si pubblica una per una, ma mee-lang non pubblica MAI da solo. */
$bozze = meelang_leggi( 'includes/bozze.php' );
meelang_regola( false !== strpos( $bozze, 'Publish all the drafts (%d)' ) && false !== strpos( $bozze, 'OK, publish and go to the next one' ) && false !== strpos( $bozze, 'function mee_lang_bozze_avviso_fine' ), 'a fine traduzione di massa c\'e\' l\'avviso con Publish all e c\'e\' il tasto pubblica e passa alla prossima (il 10 a caso e il riquadro fisso sono stati tolti il 18/11)', 'il 28/10/2026, aggiornato il 18/11/2026' );
meelang_regola( false !== strpos( $bozze, "'subito' === get_option( 'mee_lang_quando_pronta', 'bozza' )" ), 'di serie una traduzione pronta resta in bozza; «subito» solo se lo sceglie l\'utente', 'il 28/10/2026' );

/* [31/10/2026] Prezzo e scorta uguali in tutte le lingue: lo stesso pezzo non si vende due volte. */
$woo = meelang_leggi( 'includes/woocommerce.php' );
meelang_regola( false !== strpos( $woo, "'woocommerce_variation_set_stock', 'mee_lang_woo_scorta_condivisa'" ) && false !== strpos( $woo, "'woocommerce_update_product_variation', 'mee_lang_woo_allinea_copie'" ) && false !== strpos( $woo, "'mee_lang_senza_filtro' => true," ), 'prezzo e scorta delle varianti restano uguali in tutte le lingue, anche per una vendita dal sito', 'il 31/10/2026' );

/* [31/10/2026] Selettore come WPML: «menu a tendina oppure le icone una accanto all'altra» e il nome «nella lingua di quello che la vede». */
$sel = meelang_leggi( 'includes/selettore.php' );
meelang_regola( false !== strpos( $sel, "get_option( 'mee_lang_selettore_forma', 'affiancate' )" ) && false !== strpos( $sel, '<details class="' ) && false !== strpos( $sel, "Locale::getDisplayLanguage" ), 'il selettore si sceglie a tendina o affiancato, col nome nella sua lingua o in quella della pagina', 'il 31/10/2026' );

/* [31/10/2026] Articolo precedente/successivo nella lingua dell'articolo (prova Polylang su WordPress vero). */
$el = meelang_leggi( 'includes/elenchi.php' );
meelang_regola( false !== strpos( $el, "add_filter( \"get_{\$mee_lang_verso}_post_where\", 'mee_lang_adiacente_where' );" ), 'i link articolo precedente/successivo restano nella lingua dell\'articolo', 'il 31/10/2026' );

/* [31/10/2026] Trovati da beam: righe WPML scartate restituite vuote (non perse), varianti spente restano spente. */
$woo = meelang_leggi( 'includes/woocommerce.php' );
meelang_regola( false !== strpos( $woo, '\'private\' === $variante->post_status ) ? \'private\' : \'publish\'' ) && false !== strpos( $woo, '\'meta_key\' => \'_mee_lang_variante_di\', \'meta_value\' => $id' ), 'una variante spenta nel negozio resta spenta anche nelle altre lingue', 'il 31/10/2026' );

/* [31/10/2026] srwebdemo: "/" -> /en/home-2/ -> "/" senza fine dopo l'import da Polylang. */
$url_casa = meelang_leggi( 'includes/url.php' );
meelang_regola( false !== strpos( $url_casa, '(int) $post->ID === (int) get_option( \'page_on_front\' )' ), 'la pagina iniziale non va mai in giro senza fine fra "/" e la sua lingua', 'il 31/10/2026' );

/* [1/11/2026] «quando attivi mee-lang, Polylang: non possono essere tutte e due attive nello stesso momento». */
meelang_regola( false !== strpos( meelang_leggi( 'includes/menu.php' ), 'function mee_lang_altro_plugin_attivo()' ), 'la rilevazione di un altro plugin multilingue e\' definita (menu.php), non piu\' chiamata a vuoto', 'l\'1/11/2026' );

meelang_regola( false !== strpos( $ux, 'Unlink' ) && false !== strpos( $ux, 'Link an existing page' ) && false !== strpos( $ux, "admin_post_mee_lang_collega" ), 'si puo\' collegare una pagina esistente a una traduzione mancante e scollegarla', 'il 1/11/2026' );

/* [7/11/2026] Le nostre traduzioni in languages/ si caricano da sole (provato su Playground WP 7.1.4): il file .mo deve esserci, la chiamata no. */
meelang_regola( is_readable( dirname( __DIR__ ) . '/languages/mee-lang-nl_NL.mo' ) && is_readable( dirname( __DIR__ ) . '/languages/mee-lang-en_US.mo' ), 'le traduzioni nl_NL e en_US sono in languages/ (.mo)', 'il 7/11/2026' );
/* [16/11/2026] "i link che cazzo traduciamo? ... un bug pesante": un pezzo che e' solo un URL non si traduce e non cambia. */
meelang_regola( false !== strpos( meelang_leggi( 'includes/segmenti.php' ), 'https?:\\/\\/' ), 'un pezzo che e\' solo un URL non e\' da tradurre', 'il 16/11/2026' );
/* [17/11/2026] Breed: «ho solo cliccato nel link e basta, non ho tradotto una parola»: il clic su To translate creava una copia italiana. Ora i due link che creano chiedono conferma. */
meelang_regola( false !== strpos( meelang_leggi( 'includes/admin-colonne.php' ), 'return confirm(' ) && false !== strpos( meelang_leggi( 'includes/admin-usabilita.php' ), 'return confirm(' ), 'il clic su To translate chiede conferma prima di creare una copia', 'il 17/11/2026' );
/* [17/11/2026] Breed: le copie finite nel cestino restavano nel gruppo e il trattino portava a un errore. Una copia nel cestino conta come assente. */
meelang_regola( false !== strpos( meelang_leggi( 'includes/pannello.php' ), '\'trash\' === get_post_status( $id )' ) && false !== strpos( meelang_leggi( 'includes/relazioni.php' ), '\'trash\' !== get_post_status( (int) $gruppo[ $lingua ] )' ), 'una copia nel cestino conta come assente', 'il 17/11/2026' );
/* [17/11/2026] Breed: tutte le letture del gruppo passano da mee_lang_gruppo(), che scarta le copie nel cestino. */
meelang_regola( false !== strpos( meelang_leggi( 'includes/relazioni.php' ), '\'trash\' === get_post_status( $id )' ), 'mee_lang_gruppo scarta le copie nel cestino', 'il 17/11/2026' );
/* [18/11/2026] il titolare: togli tutte le stringhe WPML dal codice. Il selettore usa solo classi nostre (mee-lang-ls-*), cosi' il CSS vecchio del sito scritto per WPML non lo tocca. */
meelang_regola( false === stripos( meelang_leggi( 'includes/selettore.php' ), 'wpml-ls' ) && false !== strpos( meelang_leggi( 'includes/selettore.php' ), 'mee-lang-ls-native' ), 'il selettore non usa nessuna classe WPML', 'il 18/11/2026' );
/* [18/11/2026] Breed: il trattino rosso della tabella Languages creava una copia italiana con un solo clic. Ora chiede conferma come il link To translate. */
meelang_regola( false !== strpos( meelang_leggi( 'includes/pannello.php' ), 'mee-lang-punto-manca" title="\' . esc_attr__( \'not translated: translate it now\', \'mee-lang\' ) . \'" onclick="return confirm(' ), 'il trattino della tabella Languages chiede conferma prima di creare una copia', 'il 18/11/2026' );
/* [18/11/2026] Breed: "quando dice publish all the drafts non so quali sono queste bozze, prima fammele vedere": l'elenco di tutte le bozze si vede sempre, prima dei pulsanti. */
meelang_regola( false !== strpos( meelang_leggi( 'includes/bozze.php' ), 'mee-lang-bozze-elenco' ) && false === strpos( meelang_leggi( 'includes/bozze.php' ), 'Show me 10 at random' ), 'le bozze si vedono in elenco e il 10 a caso non c\'e\' piu', 'il 18/11/2026' );
/* [18/11/2026] Il titolare: elenco drafts con il selettore come nell'editor di WordPress, Review, Publish e Delete sulle pagine scelte. */
meelang_regola( false !== strpos( meelang_leggi( 'includes/bozze.php' ), 'name="mee_lang_ids[]"' ) && false !== strpos( meelang_leggi( 'includes/bozze.php' ), 'function mee_lang_bozze_scelte_azione' ) && false !== strpos( meelang_leggi( 'includes/bozze.php' ), 'function mee_lang_bozze_tabelle' ) && false !== strpos( meelang_leggi( 'includes/pannello.php' ), 'mee_lang_bozze_tabelle(' ) && false !== strpos( meelang_leggi( 'includes/bozze.php' ), 'mee-lang-bozze-elenco' ) && false !== strpos( meelang_leggi( 'assets/js/pannello.js' ), 'data-mee-lang-seleziona-tutte' ), 'le bozze si scelgono con le caselle e si pubblicano o si cestinano', 'il 18/11/2026' );

/* [18/11/2026] Il titolare: il Free e' bilingue, dice una lingua e non lingue. */
$pannello_free = preg_replace( '/\/\* SOLO-PRO \*\/.*?\/\* FINE-SOLO-PRO \*\//s', '', meelang_leggi( 'includes/pannello.php' ) );
meelang_regola( false === strpos( $pannello_free, 'Add the languages you want' ) && false !== strpos( $pannello_free, 'Add the language you want' ), 'nel Free si parla di una lingua sola', 'il 18/11/2026' );
/* [18/11/2026] Il titolare: gli slug restano come erano, anche se la stessa parola c'e' in un'altra lingua (Breed, -2 sulla pagina inglese). */
meelang_regola( false !== strpos( meelang_leggi( 'includes/relazioni.php' ), "add_filter( 'pre_wp_unique_post_slug'" ), 'lo stesso slug resta in lingue diverse, niente -2 al salvataggio', 'il 18/11/2026' );
/* [18/11/2026] Il titolare: WP Agent deve poter scrivere gli alt di ogni lingua; rotta REST POST /mee-lang/v1/alt/{id}. */
meelang_regola( false !== strpos( meelang_leggi( 'includes/seo.php' ), "register_rest_route(\n\t\t'mee-lang/v1',\n\t\t'/alt/(?P<id>\\d+)'" ) && false !== strpos( meelang_leggi( 'includes/seo.php' ), 'function mee_lang_alt_rotta_scrivi' ), 'gli alt di ogni lingua si scrivono dalla rotta REST /mee-lang/v1/alt/{id}', 'il 18/11/2026' );
/* [18/11/2026] Il titolare: anche titolo SEO e meta description di ogni lingua devono essere scrivibili da WP Agent come l'alt. */
meelang_regola( false !== strpos( meelang_leggi( 'includes/seo.php' ), "'/seo/(?P<id>\\d+)'" ) && false !== strpos( meelang_leggi( 'includes/seo.php' ), 'function mee_lang_seo_rotta_scrivi' ), 'titolo SEO e descrizione di ogni lingua si scrivono dalla rotta REST /mee-lang/v1/seo/{id}', 'il 18/11/2026' );
/* [18/11/2026] Il titolare: «se serve e ci conviene, facciamolo»: x-default sempre negli hreflang, anche dopo l'import da WPML. */
meelang_regola( false !== strpos( meelang_leggi( 'includes/hreflang.php' ), 'hreflang="x-default"' ) && false === strpos( meelang_leggi( 'includes/hreflang.php' ), 'mee_lang_senza_x_default' ) && false === strpos( meelang_leggi( 'includes/import.php' ), "update_option( 'mee_lang_senza_x_default', 1 )" ), 'x-default esce sempre negli hreflang, anche dopo l\'import da WPML', 'il 18/11/2026' );
/* [19/11/2026] Il titolare: «le categorie non devono uscire in tre copie. Non deve uscire una categoria per lingua. La categoria e' unica e va applicata a tutte le lingue.» */
meelang_regola( false !== strpos( meelang_leggi( 'includes/woocommerce.php' ), "get_option( 'mee_lang_tassonomie_non_traducibili', array( 'category', 'post_tag' ) )" ) && false !== strpos( meelang_leggi( 'includes/woocommerce.php' ), '! mee_lang_tassonomia_traducibile( $tassonomia )' ) && false !== strpos( meelang_leggi( 'includes/elenchi.php' ), '! array_filter( (array) $tassonomie, ' ) && false !== strpos( meelang_leggi( 'includes/url.php' ), '! mee_lang_tassonomia_traducibile( $tassonomia )' ), 'categorie e tag: un solo termine in tutte le lingue, mai sostituito col fratello di lingua', 'il 19/11/2026' );
/* [19/11/2026] Il titolare: «Se noi disinstalliamo mee-lang non tornano come prima le categorie... deve essere il plugin stesso a farlo.» La fusione delle categorie e' automatica (una volta all'aggiornamento), non cancella termini, e «Undo the import» e la disinstallazione rimettono tutto com'era. */
meelang_regola( false !== strpos( meelang_leggi( 'includes/termini-fusi.php' ), 'update_term_meta( $id, \'mee_lang_fuso\', $base );' ) && false === strpos( meelang_leggi( 'includes/termini-fusi.php' ), 'wp_delete_term' ) && false !== strpos( meelang_leggi( 'includes/termini-fusi.php' ), 'function mee_lang_fusione_annulla' ) && false !== strpos( meelang_leggi( 'uninstall.php' ), 'mee_lang_fusione_annulla();' ), 'categorie fuse in modo reversibile: Undo e disinstallazione le rimettono come prima', 'il 19/11/2026' );
/* [19/11/2026] Il titolare: la tendina lingue nella barra nera cambia la lingua del pannello e resta nella stessa pagina; gli elenchi mostrano di serie quella lingua; la scritta in alto la segue. */
meelang_regola( false !== strpos( meelang_leggi( 'includes/admin-colonne.php' ), "add_action( 'admin_init', 'mee_lang_admin_salva_lingua_pannello' );" ) && false !== strpos( meelang_leggi( 'includes/admin-colonne.php' ), "wp_nonce_url( add_query_arg( 'mee_lang_pannello'" ) && false !== strpos( meelang_leggi( 'includes/admin-colonne.php' ), ': mee_lang_admin_lingua_pannello(); // phpcs:ignore' ), 'la barra nera cambia la lingua del pannello e gli elenchi la seguono', 'il 19/11/2026' );
/* [19/11/2026] Il titolare: «deve essere il plugin stesso a farlo»; pagine, slug e redirect restano come sono. Dopo la fusione i vecchi indirizzi delle copie (Breed: /nl/tentoonstellingen-old/, /it/mostre-old/) aprono la categoria unica, mai 404. */
meelang_regola( false !== strpos( meelang_leggi( 'includes/url.php' ), 'mee_lang_termine_fuso_dallo_slug( $slug_termine, $tassonomia )' ) && false !== strpos( meelang_leggi( 'includes/termini-fusi.php' ), 'function mee_lang_termine_fuso_dallo_slug' ), 'i vecchi indirizzi delle categorie fuse non danno 404', 'il 19/11/2026' );
/* [23/11/2026] Revisione wordpress.org (P0TDX400269HGN): i file pomo del core si caricano solo se MO / PO non esistono gia'. */
meelang_regola( false !== strpos( meelang_leggi( 'includes/stringhe-lingua-catalogo.php' ), '! class_exists( $classe, false )' ) && false !== strpos( meelang_leggi( 'includes/stringhe-lingua-indice.php' ), "! class_exists( 'mo' === \$estensione ? 'MO' : 'PO', false )" ), 'i file pomo del core si caricano solo se la classe manca', 'il 23/11/2026, revisione wordpress.org' );
/* [23/11/2026] Revisione wordpress.org: uninstall.php cerca le altre copie in WP_PLUGIN_DIR, non con dirname( __DIR__ ) (symlink). */
meelang_regola( false !== strpos( meelang_leggi( 'uninstall.php' ), "glob( WP_PLUGIN_DIR . '/mee-lang*', GLOB_ONLYDIR )" ) && false === strpos( meelang_leggi( 'uninstall.php' ), 'glob( dirname( __DIR__ )' ), 'la disinstallazione cerca le altre copie in WP_PLUGIN_DIR', 'il 23/11/2026, revisione wordpress.org' );
/* [29/11/2026] Revisione wordpress.org (punto 2): l'hreflang non bufferizza piu' la pagina; si stampa diretto in wp_head, senza ob_start e senza chiusura a shutdown. */
meelang_regola( false === strpos( meelang_leggi( 'includes/hreflang-gancio.php' ), 'ob_start' ) && false === strpos( meelang_leggi( 'includes/hreflang-gancio.php' ), "add_action( 'shutdown'" ) && false !== strpos( meelang_leggi( 'includes/hreflang-gancio.php' ), "add_action( 'wp_head', 'mee_lang_stampa_hreflang', 1 );" ), 'l\'hreflang si stampa diretto in wp_head, senza buffer e senza chiusura a shutdown', 'il 29/11/2026, revisione wordpress.org' );
/* [23/11/2026] Revisione wordpress.org: Collegamento e fusione delle categorie controllano il permesso su ogni articolo toccato; mee_lang_collega verifica il nonce per primo e il permesso su ogni membro del gruppo. */
meelang_regola( false !== strpos( meelang_leggi( 'includes/termini-fusi.php' ), 'function mee_lang_puo_fondere_tutti' ) && false !== strpos( meelang_leggi( 'includes/termini-fusi.php' ), "current_user_can( 'edit_post', (int) \$oggetto )" ) && false !== strpos( meelang_leggi( 'includes/relazioni.php' ), "foreach ( (array) mee_lang_gruppo( \$base_id ) as \$membro ) {" ) && false !== strpos( meelang_leggi( 'includes/relazioni.php' ), "current_user_can( 'edit_post', (int) \$membro )" ), 'collegamento e fusione: permessi pieni su ogni pagina toccata', 'il 23/11/2026, revisione wordpress.org' );
/* [23/11/2026] Revisione wordpress.org: il foglio del selettore nel backend solo dove c'e' la barra della lingua; il selettore della barra nera resta ovunque (ordine del 13/11). */
meelang_regola( false !== strpos( meelang_leggi( 'includes/admin-colonne.php' ), 'function mee_lang_admin_barra_dentro' ) && false !== strpos( meelang_leggi( 'includes/admin-colonne.php' ), "add_action( 'admin_bar_menu', 'mee_lang_admin_barra_lingue', 80 );" ) && false === strpos( meelang_leggi( 'includes/termini-descrizione.php' ), "wp_add_inline_style( 'common'" ), 'stili del backend solo sulle schermate con la barra della lingua, selettore nella barra nera ovunque', 'il 23/11/2026, revisione wordpress.org' );
/* [23/11/2026] Titolare: «Abbiamo fatto bilingue e basta. Devi togliere tutto quello che non va bene.» e «Dobbiamo risolvere questo problema al 100%». Nel Free la lingua di traduzione e' UNA impostazione (niente tetto, niente lingue escluse, niente Install Pro); l'import parte solo col clic e il vecchio plugin si spegne solo con la casella spuntata. */
$free_pannello = preg_replace( '/\/\* SOLO-PRO \*\/.*?\/\* FINE-SOLO-PRO \*\//s', '', meelang_leggi( 'includes/pannello.php' ) );
meelang_regola( false === strpos( $free_pannello, "'pieno'" ) && false === strpos( $free_pannello, 'Install Pro' ) && false !== strpos( $free_pannello, 'function mee_lang_vista_lingua_di_traduzione' ), 'Free: una lingua di traduzione come impostazione, nessun tetto e nessuna voce Install Pro', 'il 23/11/2026, revisione wordpress.org' );
/* [23/11/2026] Revisione wordpress.org (P0TDX400269HGN): il readme non promette un secondo modello che rivede la traduzione (nel codice la pipeline chiama un solo servizio scelto, controlla i segnaposto e salva). */
$readme = meelang_leggi( 'readme.txt' );
meelang_regola( false === stripos( $readme, 'two models' ) && false === stripos( $readme, 'one writes' ) && false === stripos( $readme, 'one checks' ) && false === stripos( $readme, 'second model' ) && false === stripos( $readme, 'another family' ) && false === stripos( $readme, 'draft comes from' ) && false === stripos( $readme, 'check comes from' ), 'il readme non promette un secondo modello che rivede la traduzione', 'il 23/11/2026, revisione wordpress.org' );
/* [27/11/2026] Il titolare: nel menu' del tema la lingua selezionata e' sottolineata (text-underline-offset), senza grassetto e senza maiuscole forzate (chiesto il 27/11/2026, sostituisce il grassetto del 24/11). */
meelang_regola( false !== strpos( meelang_leggi( 'assets/css/selettore.css' ), '.mee-lang-ls-current-language' ) && false !== strpos( meelang_leggi( 'assets/css/selettore.css' ), 'text-underline-offset' ) && false !== strpos( meelang_leggi( 'assets/css/selettore.css' ), 'text-transform: none' ), 'la lingua selezionata nel menu del tema e\' sottolineata, senza grassetto e senza maiuscole forzate', 'chiesto il 27/11/2026, sostituisce il grassetto del 24/11' );
exit( $errori > 0 ? 1 : 0 );
