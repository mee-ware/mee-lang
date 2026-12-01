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

$js  = meelang_leggi( 'assets/js/editor-inline-gutenberg.js' );
$metajs = meelang_leggi( 'assets/js/editor-metabox.js' );
$linguajs = meelang_leggi( 'assets/js/editor-lingua.js' );
$php = meelang_leggi( 'includes/admin-colonne.php' );
$ux  = meelang_leggi( 'includes/admin-usabilita.php' );
if ( '' === $js || '' === $metajs || '' === $linguajs || '' === $php || '' === $ux ) {
	echo "NON PROVATO: mancano i file dell'editor\n";
	exit( 1 );
}

/* [27/10/2026] «Quando io clicco su "Edit page", mi deve far vedere l'editor dentro l'editor
   normale del WordPress ... Deve avere il testo originale più sotto un riquadro con la traduzione». */
meelang_regola( false !== strpos( $js, "addFilter('editor.BlockEdit'" ), 'riquadro di traduzione sotto ogni blocco, nell\'editor normale', 'il 27/10/2026' );
meelang_regola( false !== strpos( $js, 'inFila(b.innerBlocks' ), 'anche i blocchi dentro le colonne hanno il riquadro', 'il 27/10/2026' );
meelang_regola( false !== strpos( $js, 'wp.apiFetch({ path: copie[cod].rotta' ), 'il tasto Salva di WordPress salva anche la traduzione', 'il 27/10/2026' );
meelang_regola( false !== strpos( $php, "'copie'         => \$copie" ), 'il riquadro riceve la pagina tradotta vera', 'il 27/10/2026' );
/* [27/10/2026] «La lingua deve apparire, il selettore anche dentro il backend». */
meelang_regola( false !== strpos( $js, "'mee-lang-pannello-traduzione/mee-lang-traduzione'" ), 'pannello lingua con la tendina aperto da solo', 'il 27/10/2026' );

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

/* [27/10/2026] «Io ero nel bandierino italiano, quindi lassopra deve andare la bandierina italiana». */
meelang_regola( false !== strpos( $js, "voce.innerHTML = figlia.innerHTML" ), 'sull\'originale la bandiera in alto e\' la lingua dei riquadri', 'il 27/10/2026' );

/* [27/10/2026] «perché è sparito l'inglese»: nel menu in alto ci sono tutte le lingue. */
meelang_regola( false === strpos( $php, "if ( \$id <= 0 || \$id === \$post_id ) {\n\t\t\tcontinue;\n\t\t}\n\t\t\$link = get_edit_post_link( \$id, 'raw' );\n\t\tif ( ! \$link )" ), 'nel menu in alto c\'e\' anche la lingua della pagina aperta', 'il 27/10/2026' );

/* [27/10/2026] «risolvi subito il tuo difetto»: se la copia ha una forma diversa, i riquadri non scalano. */
meelang_regola( false !== strpos( $js, 'var stessaForma' ) && false !== strpos( $js, 't[i - 1][j - 1] + pt[i][j]' ), 'abbinamento per allineamento, non per posizione, quando le pagine hanno forma diversa', 'il 27/10/2026' );

/* [28/10/2026] Dopo una traduzione di massa non si pubblica una per una, ma mee-lang non pubblica MAI da solo. */
$bozze = meelang_leggi( 'includes/bozze.php' );
meelang_regola( false !== strpos( $bozze, 'Publish all the drafts (%d)' ) && false !== strpos( $bozze, 'OK, publish and go to the next one' ) && false !== strpos( $bozze, 'function mee_lang_bozze_avviso_fine' ), 'a fine traduzione di massa c\'e\' l\'avviso con Publish all e c\'e\' il tasto pubblica e passa alla prossima (il 10 a caso e il riquadro fisso sono stati tolti il 18/11)', 'il 28/10/2026, aggiornato il 18/11/2026' );
meelang_regola( false !== strpos( $bozze, "'subito' === get_option( 'mee_lang_quando_pronta', 'bozza' )" ), 'di serie una traduzione pronta resta in bozza; «subito» solo se lo sceglie l\'utente', 'il 28/10/2026' );

/* [30/10/2026] «Why is this control room (8 m²) not translated»: la didascalia della foto ha il suo riquadro. */
meelang_regola( false !== strpos( $js, "'core/image': 'caption'" ) && false !== strpos( $js, 'daTradurre(props.name, props.attributes)' ), 'sotto la didascalia di una foto c\'e\' il riquadro della traduzione, la foto non si tocca', 'il 30/10/2026' );

/* [31/10/2026] Una didascalia non si abbina mai a un titolo della copia (lo sovrascriveva). */
meelang_regola( false !== strpos( $js, "if ((a.blocco.name === 'core/image') !== (b.blocco.name === 'core/image')) { return 0; }" ), 'la didascalia di una foto si abbina solo a una foto della copia, mai a un titolo', 'il 31/10/2026' );

/* [31/10/2026] «ne mette due o tre, una finestra sotto l'altra, possibilmente da scegliere» e «una sotto l'altra non affiancate». */
meelang_regola( false !== strpos( $js, 'var MASSIMO_LINGUE = 3;' ) && false !== strpos( $js, "'+ Add language'" ) && false !== strpos( $js, "flexBasis: '100%'" ), 'fino a 3 lingue sotto ogni blocco, una sotto l\'altra, con «+ Aggiungi lingua»', 'il 31/10/2026' );

/* [31/10/2026] Prezzo e scorta uguali in tutte le lingue: lo stesso pezzo non si vende due volte. */
$woo = meelang_leggi( 'includes/woocommerce.php' );
meelang_regola( false !== strpos( $woo, "'woocommerce_variation_set_stock', 'mee_lang_woo_scorta_condivisa'" ) && false !== strpos( $woo, "'woocommerce_update_product_variation', 'mee_lang_woo_allinea_copie'" ) && false !== strpos( $woo, "'mee_lang_senza_filtro' => true," ), 'prezzo e scorta delle varianti restano uguali in tutte le lingue, anche per una vendita dal sito', 'il 31/10/2026' );

/* [31/10/2026] Selettore come WPML: «menu a tendina oppure le icone una accanto all'altra» e il nome «nella lingua di quello che la vede». */
$sel = meelang_leggi( 'includes/selettore.php' );
meelang_regola( false !== strpos( $sel, "get_option( 'mee_lang_selettore_forma', 'affiancate' )" ) && false !== strpos( $sel, '<details class="' ) && false !== strpos( $sel, "Locale::getDisplayLanguage" ), 'il selettore si sceglie a tendina o affiancato, col nome nella sua lingua o in quella della pagina', 'il 31/10/2026' );

/* [31/10/2026] Articolo precedente/successivo nella lingua dell'articolo (prova Polylang su WordPress vero). */
$el = meelang_leggi( 'includes/elenchi.php' );
meelang_regola( false !== strpos( $el, "add_filter( \"get_{\$mee_lang_verso}_post_where\", 'mee_lang_adiacente_where' );" ), 'i link articolo precedente/successivo restano nella lingua dell\'articolo', 'il 31/10/2026' );

/* [31/10/2026] TranslatePress: la colonna delle frasi tradotte si chiama `translated` (sorgente TP, class-query.php). */
$tp = meelang_leggi( 'includes/lettori-translatepress.php' );
meelang_regola( false !== strpos( $tp, 'g.`translated` AS `traduzione`' ) && false === strpos( $tp, 'translated_string' ), 'l\'import da TranslatePress legge la colonna giusta delle frasi (translated)', 'il 31/10/2026' );

/* [31/10/2026] Trovati da beam: righe WPML scartate restituite vuote (non perse), varianti spente restano spente. */
$wpml = meelang_leggi( 'includes/lettori-wpml.php' );
meelang_regola( false === strpos( $wpml, 'continue; /* lingua che non conosciamo' ) && false !== strpos( $wpml, '$tradotto  = \'\';' ), 'l\'import delle frasi WPML non si ferma a meta\' quando un blocco e\' tutto da scartare', 'il 31/10/2026' );
$woo = meelang_leggi( 'includes/woocommerce.php' );
meelang_regola( false !== strpos( $woo, '\'private\' === $variante->post_status ) ? \'private\' : \'publish\'' ) && false !== strpos( $woo, '\'meta_key\' => \'_mee_lang_variante_di\', \'meta_value\' => $id' ), 'una variante spenta nel negozio resta spenta anche nelle altre lingue', 'il 31/10/2026' );

/* [1/11/2026] Piano gratuito: la lingua del sito piu' una. Il tetto e' 1, e
   il filtro resta per il componente a pagamento che lo alza. */
$pannello_tetto = meelang_leggi( 'includes/pannello.php' );
meelang_regola( false === strpos( $pannello_tetto, 'mee_lang_secondary_languages' ) && false !== strpos( $pannello_tetto, '/* SOLO-PRO */' ), 'Free: one translation language, no filter; more languages live only in the Pro package', 'l\'11/11/2026' );

/* [31/10/2026] srwebdemo: "/" -> /en/home-2/ -> "/" senza fine dopo l'import da Polylang. */
$url_casa = meelang_leggi( 'includes/url.php' );
meelang_regola( false !== strpos( $url_casa, '(int) $post->ID === (int) get_option( \'page_on_front\' )' ), 'la pagina iniziale non va mai in giro senza fine fra "/" e la sua lingua', 'il 31/10/2026' );

/* [31/10/2026] srwebdemo: a import finito la scheda restava con «Ferma l'import» e il menu di Polylang. */
$pannello_fine = meelang_leggi( 'includes/pannello.php' );
meelang_regola( false !== strpos( $pannello_fine, "?page=mee-lang&scheda=importa';" ), 'a import finito la pagina si ricarica da sola e mostra il risultato vero', 'il 31/10/2026' );

/* [31/10/2026] srwebdemo: «25 pagine da aggiornare» subito dopo l'import, su pagine gia' tradotte. */
$import_impronta = meelang_leggi( 'includes/import.php' );
meelang_regola( false !== strpos( $import_impronta, 'update_post_meta( $id, \'mee_lang_impronta\', mee_lang_impronta( $base_id ) )' ), 'una traduzione importata non risulta da aggiornare', 'il 31/10/2026' );

/* [31/10/2026] srwebdemo: spento Polylang, sparito il selettore e il nostro non c'era. */
$import_sel = meelang_leggi( 'includes/import.php' );
meelang_regola( false !== strpos( $import_sel, "update_option( 'mee_lang_selettore_nel_menu', 1 );" ), 'a fine import si accende il selettore di lingua di mee-lang', 'il 31/10/2026' );

/* [31/10/2026] qTranslate su Playground (beam): titolo e corpo uniti = zero copie create. */
$import_campi = meelang_leggi( 'includes/import.php' );
meelang_regola( false !== strpos( $import_campi, "foreach ( \$campi as \$testo )" ), 'l\'import da qTranslate/WPGlobus/TranslatePress crea le pagine tradotte cercando titolo e corpo separati', 'il 31/10/2026' );

/* [31/10/2026] «I don't want to see this list anymore»: tutti i plugin si importano. */
$pannello_altri = meelang_leggi( 'includes/pannello.php' );
meelang_regola( false !== strpos( $pannello_altri, '$altri = array();' ) && false !== strpos( $pannello_altri, 'if ( array() !== $altri )' ), 'nessun plugin multilingue resta nella lista «non li so leggere»', 'il 31/10/2026' );

/* [1/11/2026] srwebdemo: «Hai messo due lingue nella stessa pagina». La home era la copia inglese. */
$import_home = meelang_leggi( 'includes/import.php' );
meelang_regola( false !== strpos( $import_home, "foreach ( array( 'page_on_front', 'page_for_posts' ) as \$opzione )" ) && false !== strpos( $import_home, "mee_lang_import_home_cambiata" ), 'a fine import la home e\' la pagina nella lingua del sito, e l\'annulla la rimette', 'il 1/11/2026' );

/* [1/11/2026] «non devi mettere mai due lingue nella stessa pagina»: niente riquadro bilingue sul sito pubblico. */
$inline = meelang_leggi( 'includes/traduzione-inline.php' );
/* [9/11/2026] La regola resta, ma il filtro ora c'e' CON la guardia: si vede
   solo in anteprima o con ?mee_lang=1. La pagina pubblica resta a una lingua. */
meelang_regola(
	false === strpos( $inline, "add_filter( 'the_content', 'mee_lang_inline_contenuto', 20 )" )
	|| ( false !== strpos( $inline, '$in_anteprima' ) && false !== strpos( $inline, "\$_GET['mee_lang']" ) ),
	'niente riquadro con la lingua originale sotto i paragrafi sul sito pubblico (solo in anteprima o con ?mee_lang=1)',
	'il 1/11/2026, aggiornato il 9/11'
);

/* [1/11/2026] «quando attivi mee-lang, Polylang: non possono essere tutte e due attive nello stesso momento». */
$url_guardia = meelang_leggi( 'includes/url.php' );
meelang_regola( false !== strpos( $url_guardia, 'mee_lang_altro_plugin_attivo()' ), 'con un altro plugin multilingue attivo mee-lang non agisce sul sito pubblico', 'l\'1/11/2026' );

meelang_regola( false !== strpos( $ux, 'Unlink' ) && false !== strpos( $ux, 'Link an existing page' ) && false !== strpos( $ux, "admin_post_mee_lang_collega" ), 'si puo\' collegare una pagina esistente a una traduzione mancante e scollegarla', 'il 1/11/2026' );

/* [1/11/2026] Proattivita': il plugin segnala i gruppi di traduzione sbagliati. */
$controllo_gruppi = meelang_leggi( 'includes/controllo-gruppi.php' );
meelang_regola( $controllo_gruppi !== '' && false !== strpos( $controllo_gruppi, 'function mee_lang_controllo_gruppi()' ), 'il controllo gruppi esiste e ha la sua funzione', 'il 1/11/2026' );
$ml_cg = meelang_leggi( 'mee-lang.php' );
meelang_regola( false !== strpos( $ml_cg, "mee_lang_carica( 'controllo-gruppi.php' )" ), 'il controllo gruppi si carica al bootstrap', 'il 1/11/2026' );


/* [1/11/2026] Più lingue sulla stessa pagina: il controllo lo segnala. */
$controllo_gruppi = meelang_leggi( 'includes/controllo-gruppi.php' );
meelang_regola( false !== strpos( $controllo_gruppi, "'piu_lingue_pagina'" ) && false !== strpos( $controllo_gruppi, 'Create one page per language' ), 'una pagina con più lingue viene segnalata e si può creare una pagina per lingua', 'l\'1/11/2026' );
/* [7/11/2026] Le nostre traduzioni in languages/ si caricano da sole (provato su Playground WP 7.1.4): il file .mo deve esserci, la chiamata no. */
meelang_regola( is_readable( dirname( __DIR__ ) . '/languages/mee-lang-nl_NL.mo' ) && is_readable( dirname( __DIR__ ) . '/languages/mee-lang-en_US.mo' ), 'le traduzioni nl_NL e en_US sono in languages/ (.mo)', 'il 7/11/2026' );
/* [14/11/2026] «Quando importiamo il sito dei WPML dentro mee-lang, il sito deve essere uguale»: la finestra di traduzione nasce dal testo della copia e salva sul codice della copia, mai dal codice dell'originale. */
$metabox_copia = meelang_leggi( 'includes/editor-metabox.php' );
meelang_regola( false !== strpos( $metabox_copia, 'mee_lang_copia_blocchi(' ) && false !== strpos( $metabox_copia, 'mee_lang_copia_salva(' ) && false === strpos( $metabox_copia, 'mee_lang_editor_salva( $post_id' ), 'la finestra di traduzione nasce dal testo della copia e salva sul codice della copia: il sito importato resta uguale', 'il 14/11/2026' );
/* [15/11/2026] «È finito o non è finito l'import? Bisogna essere sicuri»: la scheda Translate e la scheda Import dicono la stessa cosa, perché leggono lo stesso segno permanente (mee_lang_import_fatto), non l'elenco dei lavori che dura un giorno. */
$pannello_fatto = meelang_leggi( 'includes/pannello.php' );
meelang_regola( 3 === substr_count( $pannello_fatto, "\$import_finito = array() !== (array) get_option( 'mee_lang_import_fatto'" ), 'la scheda Translate legge lo stesso segno di import fatto della scheda Import', 'il 15/11/2026' );
/* [15/11/2026] «Le tre righe con la stessa pagina le ho fatte togliere»: la tabella delle lingue ha UNA riga per pagina, anche quando una copia non e' marcata, perche' esclude le copie dichiarate dal vecchio plugin. */
meelang_regola( false !== strpos( $pannello_fatto, "'post__not_in'   => \$non_originali" ) && false !== strpos( $pannello_fatto, 'mee_lang_lettore_gruppi( $fonte_tabella' ), 'la tabella delle lingue ha una riga per pagina anche con copie non marcate', 'il 15/11/2026' );
/* [15/11/2026] «Le tabelle WPML devono rimanere tutte, l'olandese non viene cancellato»: mee-lang non cancella mai le tabelle del vecchio plugin (icl_*). */
meelang_regola( ! preg_match( '/DROP\s+TABLE|TRUNCATE|DELETE\s+FROM[^;]*icl_/i', meelang_leggi( 'includes/import.php' ) . meelang_leggi( 'includes/pannello.php' ) . meelang_leggi( 'includes/attivazione.php' ) . meelang_leggi( 'uninstall.php' ) ), 'mee-lang non cancella mai le tabelle del vecchio plugin (icl_*)', 'il 15/11/2026' );
/* [15/11/2026] «Page still has three, you see?»: su Breed vero WPML ha pagine olandesi sole nel loro gruppo (orfane); la tabella delle lingue le esclude con una sola query sulla lingua di WPML, cosi' resta UNA riga per pagina. */
$lettori_wpml_orfani = meelang_leggi( 'includes/lettori-wpml.php' ) . meelang_leggi( 'includes/lettori.php' ) . meelang_leggi( 'includes/pannello.php' );
meelang_regola( false !== strpos( $lettori_wpml_orfani, 'function mee_lang_wpml_non_originali' ) && false !== strpos( $lettori_wpml_orfani, "'non_originali'   => 'mee_lang_wpml_non_originali'" ) && false !== strpos( $lettori_wpml_orfani, "mee_lang_lettore_chiama( (string) \$fonte_orfani, 'non_originali' )" ), 'la tabella delle lingue esclude le pagine che WPML dichiara in un\'altra lingua anche se orfane', 'il 15/11/2026' );
/* [15/11/2026] «Mostrare finestre con qualsiasi editore»: il blocco Classic ha le finestre di traduzione dentro la tela, specchio dei campi del riquadro. */
meelang_regola( false !== strpos( $js, "props.name === 'core/freeform'" ) && false !== strpos( $js, 'mee-lang-inline-classic' ) && false !== strpos( $metabox_copia, 'data-mee-lang-originale' ), 'il blocco Classic ha le finestre di traduzione dentro la tela', 'il 15/11/2026' );
/* [15/11/2026] «almeno i testi: le finestre sopra il video, come nell'editor»: nel blocco Classic ogni finestra sta dentro il segno del suo testo, non in fondo. */
$js_vista = meelang_leggi( 'assets/js/editor-inline-gutenberg.js' );
meelang_regola( false !== strpos( $js_vista, 'mee-lang-vista-classic' ) && false !== strpos( $js_vista, 'data-mee-lang-pezzo' ) && false !== strpos( meelang_leggi( 'includes/editor-metabox.php' ), 'id="mee-lang-vista-classic"' ), 'nel blocco Classic le finestre stanno sotto il loro testo', 'il 15/11/2026' );
/* [16/11/2026] "non capisco cosa vuol dire questo preview edit... non serve a niente, confonde": il tasto Preview/Edit non c'e' piu', la vista di sola lettura resta sempre. */
meelang_regola( false === strpos( $js_vista, 'mee-lang-classic-apri' ), 'nel blocco Classic della copia non c\'e\' piu\' il tasto Preview/Edit: la vista resta sempre', 'il 16/11/2026' );
/* [16/11/2026] "quando io cambio l'italiano la scritta sopra si deve cambiare": il testo della vista e' in uno span col numero del pezzo e il JS lo aggiorna mentre si scrive. */
meelang_regola( false !== strpos( meelang_leggi( 'includes/editor-metabox.php' ), 'data-mee-lang-testo' ) && false !== strpos( $js_vista, 'data-mee-lang-testo' ), 'scrivendo nella finestra la vista in alto cambia subito', 'il 16/11/2026' );
/* [16/11/2026] "i link che cazzo traduciamo? ... un bug pesante": un pezzo che e' solo un URL non si traduce e non cambia. */
meelang_regola( false !== strpos( meelang_leggi( 'includes/segmenti.php' ), 'https?:\\/\\/' ), 'un pezzo che e\' solo un URL non e\' da tradurre', 'il 16/11/2026' );
/* [16/11/2026] "i link li devi mettere chiusi, si aprono col tasto Translate": la riga URL nasce chiusa, si apre col tasto e torna com'era con Same as original. */
meelang_regola( false !== strpos( $js_vista, 'mee-lang-url-chiusa' ) && false !== strpos( $js_vista, 'mee-lang-url-aperta' ) && false !== strpos( $js_vista, 'traduciLink' ) && false !== strpos( $js_vista, 'stessoOriginale' ), 'la riga di un indirizzo sta chiusa e si apre solo col tasto Translate', 'il 16/11/2026' );
/* [16/11/2026] "le finestre in un posto solo": il campo URL vive nascosto nel riquadro e si salva col solito mee_lang_copia_salva, senza un secondo salvataggio. */
$copia_php = meelang_leggi( 'includes/editor-copia.php' );
meelang_regola( false !== strpos( $metabox_copia, 'type="hidden" name="mee_lang_trad[url-' ) && false !== strpos( $copia_php, 'mee_lang_url_rimonta' ) && false !== strpos( $copia_php, 'mee_lang_url_cambiato' ), 'l\'indirizzo si cambia dalla finestra in tela, il campo nel riquadro e\' nascosto e si salva con mee_lang_copia_salva', 'il 16/11/2026' );
/* [17/11/2026] Breed: dopo l'import la home (la radice /) rispondeva in italiano: la lingua del sito, a fine import, e' la base del vecchio plugin e non get_locale() (che dice la lingua del pannello finche' il vecchio plugin e' agganciato). */
meelang_regola( false !== strpos( meelang_leggi( 'includes/import.php' ), '$sito = function_exists( \'mee_lang_lettore_lingua_base\' ) ? (string) mee_lang_lettore_lingua_base( $fonte )' ), 'a fine import la home segue la lingua base del vecchio plugin, non get_locale()', 'il 17/11/2026' );
/* [17/11/2026] Breed: la home spostata male da un import vecchio la ripara il plugin da solo, il cliente non cambia niente nelle impostazioni. */
meelang_regola( false !== strpos( meelang_leggi( 'includes/attivazione.php' ), "add_action( 'admin_init', 'mee_lang_import_ripara_home' );" ) && false !== strpos( meelang_leggi( 'includes/import.php' ), 'function mee_lang_import_ripara_home' ), 'dopo un import il plugin ripara da solo la home spostata sulla lingua sbagliata', 'il 17/11/2026' );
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

/* [18/11/2026] Il titolare: il Free e' bilingue, dice una lingua e non lingue; l'import chiede quale lingua importare. */
$pannello_free = preg_replace( '/\/\* SOLO-PRO \*\/.*?\/\* FINE-SOLO-PRO \*\//s', '', meelang_leggi( 'includes/pannello.php' ) );
meelang_regola( false === strpos( $pannello_free, 'Add the languages you want' ) && false !== strpos( $pannello_free, 'Add the language you want' ) && false !== strpos( $pannello_free, 'Language to import' ), 'nel Free si parla di una lingua sola e l\'import chiede quale lingua importare', 'il 18/11/2026' );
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
/* [19/11/2026] Il titolare: «Se noi disinstalliamo mee-lang non tornano come prima le categorie... deve essere il plugin stesso a farlo.» La fusione delle categorie e' automatica (fine import, una volta all'aggiornamento), non cancella termini, e «Undo the import» e la disinstallazione rimettono tutto com'era. */
meelang_regola( false !== strpos( meelang_leggi( 'includes/termini-fusi.php' ), 'update_term_meta( $id, \'mee_lang_fuso\', $base );' ) && false === strpos( meelang_leggi( 'includes/termini-fusi.php' ), 'wp_delete_term' ) && false !== strpos( meelang_leggi( 'includes/termini-fusi.php' ), "add_action( 'admin_init', 'mee_lang_fusione_automatica' );" ) && false !== strpos( meelang_leggi( 'includes/import.php' ), 'mee_lang_fusione_annulla();' ) && false !== strpos( meelang_leggi( 'uninstall.php' ), 'mee_lang_fusione_annulla();' ), 'categorie fuse da sole e in modo reversibile: Undo e disinstallazione le rimettono come prima', 'il 19/11/2026' );
/* [19/11/2026] Il titolare: la tendina lingue nella barra nera cambia la lingua del pannello e resta nella stessa pagina; gli elenchi mostrano di serie quella lingua (All languages resta); la scritta in alto la segue. */
meelang_regola( false !== strpos( meelang_leggi( 'includes/admin-colonne.php' ), "add_action( 'admin_init', 'mee_lang_admin_salva_lingua_pannello' );" ) && false !== strpos( meelang_leggi( 'includes/admin-colonne.php' ), "wp_nonce_url( add_query_arg( 'mee_lang_pannello'" ) && false !== strpos( meelang_leggi( 'includes/admin-colonne.php' ), ': mee_lang_admin_lingua_pannello(); // phpcs:ignore' ), 'la barra nera cambia la lingua del pannello e gli elenchi la seguono', 'il 19/11/2026' );
/* [19/11/2026] Il titolare: «deve essere il plugin stesso a farlo»; pagine, slug e redirect restano come sono. Dopo la fusione i vecchi indirizzi delle copie (Breed: /nl/tentoonstellingen-old/, /it/mostre-old/) aprono la categoria unica, mai 404. */
meelang_regola( false !== strpos( meelang_leggi( 'includes/url.php' ), 'mee_lang_termine_fuso_dallo_slug( $slug_termine, $tassonomia )' ) && false !== strpos( meelang_leggi( 'includes/termini-fusi.php' ), 'function mee_lang_termine_fuso_dallo_slug' ), 'i vecchi indirizzi delle categorie fuse non danno 404', 'il 19/11/2026' );
/* [23/11/2026] Revisione wordpress.org (P0TDX400269HGN): i file pomo del core si caricano solo se MO / PO non esistono gia'. */
meelang_regola( false !== strpos( meelang_leggi( 'includes/stringhe-lingua-catalogo.php' ), '! class_exists( $classe, false )' ) && false !== strpos( meelang_leggi( 'includes/stringhe-lingua-indice.php' ), "! class_exists( 'mo' === \$estensione ? 'MO' : 'PO', false )" ), 'i file pomo del core si caricano solo se la classe manca', 'il 23/11/2026, revisione wordpress.org' );
/* [23/11/2026] Revisione wordpress.org: uninstall.php cerca le altre copie in WP_PLUGIN_DIR, non con dirname( __DIR__ ) (symlink). */
meelang_regola( false !== strpos( meelang_leggi( 'uninstall.php' ), "glob( WP_PLUGIN_DIR . '/mee-lang*', GLOB_ONLYDIR )" ) && false === strpos( meelang_leggi( 'uninstall.php' ), 'glob( dirname( __DIR__ )' ), 'la disinstallazione cerca le altre copie in WP_PLUGIN_DIR', 'il 23/11/2026, revisione wordpress.org' );
/* [29/11/2026] Revisione wordpress.org (punto 2): l'hreflang non bufferizza piu' la pagina; si stampa diretto in wp_head, senza ob_start e senza chiusura a shutdown. */
meelang_regola( false === strpos( meelang_leggi( 'includes/hreflang-gancio.php' ), 'ob_start' ) && false === strpos( meelang_leggi( 'includes/hreflang-gancio.php' ), "add_action( 'shutdown'" ) && false !== strpos( meelang_leggi( 'includes/hreflang-gancio.php' ), "add_action( 'wp_head', 'mee_lang_stampa_hreflang', 1 );" ), 'l\'hreflang si stampa diretto in wp_head, senza buffer e senza chiusura a shutdown', 'il 29/11/2026, revisione wordpress.org' );
/* [23/11/2026] Revisione wordpress.org: Fix e Leave as is del controllo struttura vogliono manage_options e edit_post su ogni articolo toccato; mee_lang_collega verifica il nonce per primo e il permesso su ogni membro del gruppo. */
meelang_regola( false === strpos( meelang_leggi( 'includes/controllo-gruppi.php' ), "current_user_can( 'edit_pages' )" ) && false !== strpos( meelang_leggi( 'includes/controllo-gruppi.php' ), 'function mee_lang_controllo_gruppi_puo_modificare' ) && false !== strpos( meelang_leggi( 'includes/termini-fusi.php' ), 'function mee_lang_puo_fondere_tutti' ) && false !== strpos( meelang_leggi( 'includes/relazioni.php' ), "foreach ( (array) mee_lang_gruppo( \$base_id ) as \$membro ) {" ), 'controllo struttura e collegamento: permessi pieni su ogni pagina toccata', 'il 23/11/2026, revisione wordpress.org' );
/* [23/11/2026] Revisione wordpress.org: il foglio del selettore nel backend solo dove c'e' la barra della lingua; il selettore della barra nera resta ovunque (ordine del 13/11). */
meelang_regola( false !== strpos( meelang_leggi( 'includes/admin-colonne.php' ), 'function mee_lang_admin_barra_dentro' ) && false !== strpos( meelang_leggi( 'includes/admin-colonne.php' ), "add_action( 'admin_bar_menu', 'mee_lang_admin_barra_lingue', 80 );" ) && false === strpos( meelang_leggi( 'includes/termini-descrizione.php' ), "wp_add_inline_style( 'common'" ), 'stili del backend solo sulle schermate con la barra della lingua, selettore nella barra nera ovunque', 'il 23/11/2026, revisione wordpress.org' );
/* [23/11/2026] Titolare: «Abbiamo fatto bilingue e basta. Devi togliere tutto quello che non va bene.» e «Dobbiamo risolvere questo problema al 100%». Nel Free la lingua di traduzione e' UNA impostazione (niente tetto, niente lingue escluse, niente Install Pro); l'import parte solo col clic e il vecchio plugin si spegne solo con la casella spuntata. */
$free_pannello = preg_replace( '/\/\* SOLO-PRO \*\/.*?\/\* FINE-SOLO-PRO \*\//s', '', meelang_leggi( 'includes/pannello.php' ) );
$free_import   = preg_replace( '/\/\* SOLO-PRO \*\/.*?\/\* FINE-SOLO-PRO \*\//s', '', meelang_leggi( 'includes/import.php' ) );
meelang_regola( false === strpos( $free_pannello, "'pieno'" ) && false === strpos( $free_import, 'lingue_escluse' ) && false === strpos( $free_pannello, 'Install Pro' ) && false !== strpos( $free_pannello, 'function mee_lang_vista_lingua_di_traduzione' ), 'Free: una lingua di traduzione come impostazione, nessun tetto e nessuna voce Install Pro', 'il 23/11/2026, revisione wordpress.org' );
meelang_regola( false === strpos( meelang_leggi( 'includes/attivazione.php' ), 'mee_lang_auto' ) && false === strpos( meelang_leggi( 'includes/pannello.php' ), 'mee_lang_auto=1' ) && false !== strpos( $free_pannello, 'name="mee_lang_spegni_fonte" value="1" checked="checked"' ) && false !== strpos( meelang_leggi( 'includes/import.php' ), "get_option( 'mee_lang_import_lascia_acceso', array() )" ), 'l\'import parte solo col clic e il vecchio plugin si spegne solo con la casella spuntata', 'il 23/11/2026, revisione wordpress.org' );
/* [23/11/2026] Revisione wordpress.org (P0TDX400269HGN): il readme non promette un secondo modello che rivede la traduzione (nel codice la pipeline chiama un solo servizio scelto, controlla i segnaposto e salva). */
$readme = meelang_leggi( 'readme.txt' );
meelang_regola( false === stripos( $readme, 'two models' ) && false === stripos( $readme, 'one writes' ) && false === stripos( $readme, 'one checks' ) && false === stripos( $readme, 'second model' ) && false === stripos( $readme, 'another family' ) && false === stripos( $readme, 'draft comes from' ) && false === stripos( $readme, 'check comes from' ), 'il readme non promette un secondo modello che rivede la traduzione', 'il 23/11/2026, revisione wordpress.org' );
/* [27/11/2026] Il titolare: nel menu' del tema la lingua selezionata e' sottolineata (text-underline-offset), senza grassetto e senza maiuscole forzate (chiesto il 27/11/2026, sostituisce il grassetto del 24/11). */
meelang_regola( false !== strpos( meelang_leggi( 'assets/css/selettore.css' ), '.mee-lang-ls-current-language' ) && false !== strpos( meelang_leggi( 'assets/css/selettore.css' ), 'text-underline-offset' ) && false !== strpos( meelang_leggi( 'assets/css/selettore.css' ), 'text-transform: none' ), 'la lingua selezionata nel menu del tema e\' sottolineata, senza grassetto e senza maiuscole forzate', 'chiesto il 27/11/2026, sostituisce il grassetto del 24/11' );
exit( $errori > 0 ? 1 : 0 );
