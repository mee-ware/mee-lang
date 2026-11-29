<?php
/**
 * mee-lang - il pannello di amministrazione.
 *
 * Chi lo usa: un ristoratore o il titolare di una PMI italiana, spesso non
 * giovane. Non sa cosa sia un hreflang e non deve impararlo qui: una sola
 * schermata, cinque schede (Lingue / Translate / SEO / Importa / Impostazioni),
 * bottoni grandi, italiano di tutti i giorni ("lingua", non "locale";
 * "traduci", non "sincronizza il segmento"). Si deve capire in dieci secondi
 * senza leggere.
 *
 * Niente librerie esterne e niente compilazione: si usa l'aspetto nativo di
 * WordPress (wrap, nav-tab-wrapper, form-table, button button-primary). Le
 * poche regole nostre stanno in assets/css/pannello.css e portano tutte il
 * prefisso .mee-lang-.
 *
 * Nessuna chiamata di rete. La traduzione automatica arrivera' dopo: quando
 * arrivera' chiamera' mee_lang_crea_traduzione() come fa il pulsante "Translate"
 * di oggi, non ci sara' da rifare il pannello.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Le funzioni delle lingue abitano in lingue.php. Se il bootstrap non l'ha
   ancora caricato lo facciamo qui: require_once non fa danno e il pannello
   non puo' morire per un require dimenticato. */
if ( ! function_exists( 'mee_lang_lingue_attive' ) ) {
	require_once __DIR__ . '/lingue.php';
}

/* Le funzioni dei rapporti fra una page e le sue traduzioni abitano in
   relazioni.php (mee_lang_gruppo, mee_lang_crea_traduzione...). Se il bootstrap
   non l'ha ancora caricato lo facciamo qui: e' la stessa difesa del require di
   lingue.php qui sopra, cosi' il pannello non muore per un require dimenticato.
   Le funzioni NUOVE di questo giro (mee_lang_stato_gruppo e compagne) possono
   non esserci ancora: ogni chiamata e' protetta col function_exists(). */
if ( ! function_exists( 'mee_lang_gruppo' ) ) {
	require_once __DIR__ . '/relazioni.php';
}

/* -------------------------------------------------------------------------
 * Agganci
 * ---------------------------------------------------------------------- */

add_action( 'admin_menu', 'mee_lang_menu' );
add_action( 'admin_enqueue_scripts', 'mee_lang_asset_pannello' );
add_action( 'admin_post_mee_lang_salva_lingue', 'mee_lang_salva_lingue' );
add_action( 'admin_post_mee_lang_salva_impostazioni', 'mee_lang_salva_impostazioni' );
add_action( 'admin_post_mee_lang_traduci', 'mee_lang_traduci_azione' );
/* Le tre azioni nuove di questo giro: crea la copia completa ("Translate"), la
   aggiorna nel modo sicuro ("Update photos and layout") o la rifa' da capo
   distruggendo la traduzione a mano ("Rifai da capo"). Ognuna ha il suo gettone
   e il suo controllo di permesso dentro la funzione che la serve. */
add_action( 'admin_post_mee_lang_traduci_copia', 'mee_lang_traduci_copia_azione' );
add_action( 'admin_post_mee_lang_aggiorna', 'mee_lang_aggiorna_azione' );
add_action( 'admin_post_mee_lang_rifai', 'mee_lang_rifai_azione' );

/* Le due azioni della scheda SEO ("Save the texts" e "Save the alt texts"). Anche
   loro passano da admin-post.php, ognuna col suo gettone e il suo controllo di
   permesso dentro la funzione che la serve. */
add_action( 'admin_post_mee_lang_salva_seo', 'mee_lang_salva_seo_azione' );
add_action( 'admin_post_mee_lang_salva_alt', 'mee_lang_salva_alt_azione' );

/* La scheda Importa: tre azioni che CAMBIANO qualcosa (avvia, ferma, annulla)
   e due rotte AJAX per la barra di avanzamento e per il preventivo. Il gettone
   e il permesso si controllano DENTRO le funzioni: qui si dice solo chi
   risponde a cosa. */
add_action( 'admin_post_mee_lang_import_avvia', 'mee_lang_import_avvia_azione' );
add_action( 'admin_post_mee_lang_weglot_carica', 'mee_lang_weglot_carica_azione' );
add_action( 'admin_post_mee_lang_import_ferma', 'mee_lang_import_ferma_azione' );
add_action( 'admin_post_mee_lang_coda_ferma', 'mee_lang_coda_ferma_azione' );
add_action( 'admin_post_mee_lang_import_annulla', 'mee_lang_import_annulla_azione' );
add_action( 'wp_ajax_mee_lang_import_pezzo', 'mee_lang_import_pezzo_ajax' );
add_action( 'wp_ajax_mee_lang_import_prova', 'mee_lang_import_prova_ajax' );

/* -------------------------------------------------------------------------
 * Indirizzi e valori nostri
 * ---------------------------------------------------------------------- */

/**
 * La page del pannello nel menu di WordPress. E' scritta in un posto solo:
 * se un giorno cambia, cambia per tutti.
 */
function mee_lang_slug_pannello() {
	return 'mee-lang';
}

/* SOLO-PRO */
/**
 * [12/11/2026] True se il plugin che sta girando e' il Pro: lo si capisce
 * dalla cartella (mee-lang-pro), non dalla licenza, cosi' anche nel Free la
 * stringa "mee-lang-pro" non scatena il controllo del build e non c'e' nessun
 * riferimento a funzioni del Pro.
 *
 * @return bool
 */
function mee_lang_e_il_pro() {
	$file = defined( 'MEE_LANG_PLUGIN_FILE' ) ? (string) MEE_LANG_PLUGIN_FILE : '';
	if ( '' === $file && defined( 'MEE_LANG_FILE' ) ) {
		$file = (string) MEE_LANG_FILE;
	}
	return false !== strpos( $file, '/mee-lang-pro/' );
}
/* FINE-SOLO-PRO */

/**
 * Il file principale del plugin: serve a WordPress per sapere dov'e' la
 * cartella dei nostri asset. Le costanti le definisce mee-lang.php; se non
 * ci sono (per esempio dentro una prova in PHP puro) si ricava la posizione
 * da questo file.
 */
function mee_lang_file_principale() {
	if ( defined( 'MEE_LANG_PLUGIN_FILE' ) ) {
		return (string) MEE_LANG_PLUGIN_FILE;
	}
	if ( defined( 'MEE_LANG_FILE' ) ) {
		return (string) MEE_LANG_FILE;
	}
	return dirname( __DIR__ ) . '/mee-lang.php';
}

/**
 * L'indirizzo di un file dentro il plugin (css, js).
 *
 * Se mee-lang.php ha gia' la sua funzione per l'indirizzo (mee_lang_url) la
 * usiamo: una sorgente sola per la cartella del plugin.
 */
function mee_lang_url_asset( $percorso ) {
	$percorso = ltrim( (string) $percorso, '/' );
	if ( function_exists( 'mee_lang_url' ) ) {
		return mee_lang_url() . $percorso;
	}
	return plugins_url( $percorso, mee_lang_file_principale() );
}

/**
 * La versione del plugin, anche quando MEE_LANG_VERSION non e' definita
 * (per esempio dentro una prova in PHP puro).
 */
function mee_lang_versione() {
	$base = defined( 'MEE_LANG_VERSION' ) ? (string) MEE_LANG_VERSION : '0.1.0';
	/* [8/11/2026] La versione del PLUGIN resta quella (il numero lo decide il
	   titolare), ma il foglio di stile e il JavaScript devono cambiare indirizzo
	   quando cambiano: senza questo la cache del browser teneva il CSS verde
	   vecchio anche col plugin nuovo installato. Si usa la data del file. */
	$file = defined( 'MEE_LANG_PLUGIN_DIR' ) ? MEE_LANG_PLUGIN_DIR . '/assets/css/pannello.css' : '';
	if ( '' !== $file && function_exists( 'filemtime' ) && @filemtime( $file ) ) {
		$base .= '.' . (string) filemtime( $file );
	}
	return $base;
}

/**
 * La lingua del sito, senza sorprese se lingue.php non e' caricato.
 */
function mee_lang_sito() {
	return function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
}

/**
 * Il codice lingua ripulito: minuscolo, senza spazi e senza caratteri strani.
 * Usa sanitize_key di WordPress, cioe' la stessa regola con cui si salvano le
 * chiavi: 'EN ', ' en' e 'en' diventano tutti 'en'; '<script>' diventa
 * 'script' e poi viene scartato perche' non e' una lingua vera.
 */
function mee_lang_normalizza_codice( $codice ) {
	return sanitize_key( (string) $codice );
}

/**
 * L'elenco delle lingue AGGIUNTE (le traduzioni), come sta nell'option.
 * La lingua del sito non e' in questo elenco: e' l'originale, c'e' sempre.
 */
function mee_lang_elenco_archiviato() {
	$scelte = get_option( 'mee_lang_lingue', array() );
	if ( ! is_array( $scelte ) ) {
		return array();
	}
	$pulite = array();
	foreach ( $scelte as $codice ) {
		$codice = mee_lang_normalizza_codice( $codice );
		if ( '' !== $codice ) {
			$pulite[] = $codice;
		}
	}
	return array_values( array_unique( $pulite ) );
}

/* SOLO-PRO */
/**
 * Quante lingue di traduzione gestisce il plugin: la lingua del sito piu' queste.
 */
function mee_lang_lingue_secondarie() {
	if ( function_exists( 'mee_lang_licenza_max_lingue' ) ) {
		return max( 1, (int) mee_lang_licenza_max_lingue() - 1 );
	}
	return 1;
}
/* FINE-SOLO-PRO */

/**
 * Perche' una lingua non si puo' scegliere. Torna '' quando si puo' fare.
 * I motivi sono gli stessi che poi diventano il messaggio a schermo:
 * 'non_valida', 'base', 'gia_presente'.
 */
function mee_lang_motivo_rifiuto( $codice, $lingue ) {
	$codice = mee_lang_normalizza_codice( $codice );
	if ( '' === $codice ) {
		return 'non_valida';
	}
	if ( $codice === mee_lang_sito() ) {
		return 'base';
	}
	$disponibili = function_exists( 'mee_lang_lingue_disponibili' ) ? mee_lang_lingue_disponibili() : array();
	if ( ! isset( $disponibili[ $codice ] ) ) {
		return 'non_valida';
	}
	foreach ( (array) $lingue as $gia ) {
		if ( mee_lang_normalizza_codice( $gia ) === $codice ) {
			return 'gia_presente';
		}
	}
	/* SOLO-PRO */
	if ( count( (array) $lingue ) >= mee_lang_lingue_secondarie() ) {
		return 'pieno';
	}
	/* FINE-SOLO-PRO */
	return '';
}

/**
 * Aggiunge una lingua all'elenco e torna il NUOVO elenco.
 *
 * Non scrive niente sul database: chi chiama decide se e quando salvare
 * (vedi mee_lang_salva_lingue). Cosi' la regola si prova senza WordPress.
 *
 * Rifiuta: la lingua vuota, una lingua inventata, la lingua del sito, un
 * doppione (anche scritto in maiuscolo) e l'elenco gia' pieno.
 *
 * @param string     $codice La lingua da aggiungere, come arriva dal modulo.
 * @param array|null $lingue L'elenco attuale; null = quello salvato.
 * @return array L'elenco nuovo (o quello di prima, se la lingua non entra).
 */
function mee_lang_aggiungi_lingua( $codice, $lingue = null ) {
	if ( null === $lingue ) {
		$lingue = mee_lang_elenco_archiviato();
	}
	$lingue = array_values( (array) $lingue );
	if ( '' !== mee_lang_motivo_rifiuto( $codice, $lingue ) ) {
		return $lingue;
	}
	/* [23/11/2026] Revisione wordpress.org, titolare: «Abbiamo fatto bilingue e basta.» La lingua di traduzione e'
	   UNA impostazione: sceglierne una sostituisce quella di prima (le sue pagine restano, nessuna si cancella). */
	$scelta = array( mee_lang_normalizza_codice( $codice ) );
	/* SOLO-PRO */ $scelta = array_merge( $lingue, $scelta ); /* FINE-SOLO-PRO */
	return $scelta;
}

/**
 * Removee una lingua dall'elenco e torna il NUOVO elenco.
 *
 * La lingua del sito non si toglie mai: e' l'originale, senza di lei il sito
 * non avrebbe piu' una lingua di partenza. Removeere una lingua che non c'e'
 * non cambia niente. Anche qui non si scrive sul database.
 *
 * @param string     $codice La lingua da togliere.
 * @param array|null $lingue L'elenco attuale; null = quello salvato.
 * @return array L'elenco senza quella lingua.
 */
function mee_lang_togli_lingua( $codice, $lingue = null ) {
	if ( null === $lingue ) {
		$lingue = mee_lang_elenco_archiviato();
	}
	$lingue = array_values( (array) $lingue );
	$codice = mee_lang_normalizza_codice( $codice );
	if ( '' === $codice || $codice === mee_lang_sito() ) {
		return $lingue;
	}
	$resta = array();
	foreach ( $lingue as $gia ) {
		if ( mee_lang_normalizza_codice( $gia ) === $codice ) {
			continue;
		}
		$resta[] = $gia;
	}
	return array_values( $resta );
}

/**
 * La lingua del sito piu' quelle attive, in righe pronte per il modello:
 * array( 'codice', 'nome', 'e_base' ). La prima riga e' sempre la lingua del
 * sito con e_base a true (glielo mette mee_lang_lingue_attive).
 */
function mee_lang_lingue_per_il_pannello() {
	$righe = array();
	foreach ( mee_lang_lingue_attive() as $codice ) {
		$righe[] = array(
			'codice' => $codice,
			'nome'   => mee_lang_nome_tradotto( $codice ),
			'e_base' => ( $codice === mee_lang_sito() ),
		);
	}
	return $righe;
}

/**
 * Le lingue che si possono ancora aggiungere: codice => nome nativo.
 * Il select del pannello mostra solo queste (chi e' gia' attivo non compare).
 */
function mee_lang_lingue_da_aggiungere() {
	$attive = function_exists( 'mee_lang_lingue_attive' ) ? mee_lang_lingue_attive() : array();
	$resta  = array();
	foreach ( array_keys( mee_lang_lingue_disponibili() ) as $codice ) {
		if ( in_array( $codice, $attive, true ) ) {
			continue;
		}
		$resta[ $codice ] = mee_lang_nome_tradotto( $codice );
	}
	return $resta;
}

/**
 * Le cinque schede del pannello, nell'ordine in cui si vedono: Lingue,
 * Translate, SEO, Importa, Impostazioni. La prima e' quella che si apre.
 *
 * "Importa" sta QUARTA e prima di "Impostazioni" perche' si usa una volta
 * sola, quando si arriva da un altro plugin: le tre schede del lavoro di tutti
 * i giorni restano davanti, e le impostazioni restano in fondo.
 */
function mee_lang_schede() {
	return array(
		/* [8/11/2026] Ordine del titolare: Importa per primo, perche' e' la prima
		   cosa che si fa appena si installa. Correggi viene dopo: se non hai
		   ancora importato niente, non c'e' niente da correggere. */
		'importa'      => __( 'Import', 'mee-lang' ),
		'lingue'       => __( 'Languages', 'mee-lang' ),
		'traduci'      => __( 'Translate', 'mee-lang' ),
		'negozio'      => __( 'Shop', 'mee-lang' ),
		'seo'          => __( 'SEO', 'mee-lang' ),
		'impostazioni' => __( 'Settings', 'mee-lang' ),
	);
}

/**
 * Un parametro di sola lettura dall'indirizzo. Non fa niente al sito: dice
 * soltanto cosa disegnare, per questo non porta il gettone di sicurezza.
 * (Il gettone sta su ogni richiesta che CAMBIA qualcosa, e li' e' obbligatorio.)
 */
function mee_lang_parametro_get( $nome ) {
	$nome = (string) $nome;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- parametro di sola lettura
	if ( ! isset( $_GET[ $nome ] ) || ! is_scalar( $_GET[ $nome ] ) ) {
		return '';
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- parametro di sola lettura
	return sanitize_text_field( wp_unslash( $_GET[ $nome ] ) );
}

/**
 * La scheda aperta. Solo le tre che conosciamo: qualunque altra cosa scritta
 * nell'indirizzo riporta alla prima ("Lingue").
 */
function mee_lang_scheda_corrente() {
	$scheda = mee_lang_normalizza_codice( mee_lang_parametro_get( 'scheda' ) );
	$schede = mee_lang_schede();
	/* [11/11/2026] Ordine del titolare: il plugin si apre su IMPORT. Prima si
	   importa quello che c'e' (e cosi' si vedono le lingue che c'erano), poi si
	   scelgono le lingue da aggiungere. Era il contrario. */
	return isset( $schede[ $scheda ] ) ? $scheda : 'importa';
}

/**
 * Siamo sulla nostra page di amministrazione? Serve a caricare css e js SOLO
 * qui, mai su tutte le pages di WordPress.
 */
function mee_lang_e_page_pannello() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- parametro di sola lettura
	if ( ! isset( $_GET['page'] ) || ! is_scalar( $_GET['page'] ) ) {
		return false;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- parametro di sola lettura
	return mee_lang_slug_pannello() === sanitize_key( wp_unslash( $_GET['page'] ) );
}

/**
 * I messaggi dopo un'azione. Sono codici, non frasi: la frase si compone al
 * momento di stamparla, cosi' resta traducibile e non finisce nell'indirizzo
 * in chiaro.
 */
function mee_lang_messaggi_esito() {
	return array(
		'aggiunta'     => __( 'Language added.', 'mee-lang' ),
		'gia_presente' => __( 'That language was already there.', 'mee-lang' ),
		'non_valida'   => __( 'This language is not available: pick one from the list.', 'mee-lang' ),
		/* SOLO-PRO */
		'pieno'        => __( 'This plugin handles the site language and one translation language.', 'mee-lang' ),
		/* FINE-SOLO-PRO */
		/* SOLO-PRO */
		'pieno'        => __( 'Free works with two languages. For more languages, install Pro: it is a separate product.', 'mee-lang' ),
		/* FINE-SOLO-PRO */
		'tolta'        => __( 'Language removed. Translated pages stay where they are.', 'mee-lang' ),
		'base'         => __( 'The site language is the original: it cannot be added or removed.', 'mee-lang' ),
		'tradotta'     => __( 'Copy created. Now you can write the translation by hand, or connect an automatic translation service.', 'mee-lang' ),
		'non_tradotta' => __( 'Could not create the copy.', 'mee-lang' ),
		'aggiornata'   => __( 'Photos and layout updated. The translation you had written was not touched.', 'mee-lang' ),
		'rifatta'      => __( 'Page rebuilt from the base language.', 'mee-lang' ),
		'niente'       => __( 'There was nothing to update.', 'mee-lang' ),
		'salvate'      => __( 'Settings saved.', 'mee-lang' ),
		'prova'        => __( 'Not connected yet.', 'mee-lang' ),
		/* I messaggi della traduzione automatica: si dice sempre cosa e'
		   successo e cosa fare adesso, senza parole tecniche. */
		'coda'         => __( 'Translation started. You can close this page: the job resumes when you come back.', 'mee-lang' ),
		'copie'        => __( 'Copies created. Automatic translation is not connected: write the pages yourself, or connect a provider in Settings.', 'mee-lang' ),
		'coda_ferma'   => __( 'Job stopped. Pages already translated stay where they are.', 'mee-lang' ),
		'coda_pulita'  => __( 'Finished jobs have been removed from the list.', 'mee-lang' ),
		'salvato'      => __( 'Saved.', 'mee-lang' ),
		'accodato'     => __( 'Store translation queued: it runs on its own.', 'mee-lang' ),
		'non_valido'   => __( 'Invalid request: nothing was changed.', 'mee-lang' ),
		'bozze_rivedute' => __( 'Pages set back to draft.', 'mee-lang' ),
		'niente_da_tradurre' => __( 'Everything is already translated: nothing to do.', 'mee-lang' ),
		'import_in_corso' => __( 'An import is already running.', 'mee-lang' ),
		'weglot_caricato' => __( 'Files uploaded.', 'mee-lang' ),
		/* I messaggi della scheda SEO: parlano di testi e di foto, non di
		   "meta" e non di "SEO tecnica", che il cliente non capisce. */
		'seo_salvato'  => __( 'SEO texts saved.', 'mee-lang' ),
		'alt_salvato'  => __( 'Photo descriptions saved.', 'mee-lang' ),
		'seo_niente'   => __( 'There was nothing to save.', 'mee-lang' ),
		/* I messaggi dell'import. Si dice SEMPRE che le pages dell'altro
		   plugin restano dove sono: e' la paura numero uno di chi cambia
		   plugin multilingue, e va spenta subito. */
		'import_avviato'    => __( 'Import started. You can close this page: the job resumes when you come back.', 'mee-lang' ),
		'import_fermato'    => __( 'Import stopped. Pages already imported stay where they are.', 'mee-lang' ),
		'import_annullato'  => __( 'Import cancelled: I only removed mee-lang data. The other plugin\'s pages and translations stay where they are.', 'mee-lang' ),
		/* [28/10/2026] Le bozze tradotte: pubblicare in blocco, sempre per scelta dell'utente. */
		'bozze_pubblicate'  => __( 'Drafts published.', 'mee-lang' ),
		'bozze_cestinate'   => __( 'Drafts moved to the Trash.', 'mee-lang' ),
		'bozze_niente'      => __( 'I published nothing.', 'mee-lang' ),
		'bozze_cambiate'    => __( 'The drafts changed while you were deciding: I published nothing. Check the numbers and try again.', 'mee-lang' ),
		'bozze_finite'      => __( 'Page published. There are no more drafts to review in this language.', 'mee-lang' ),
		'import_niente'     => __( 'There was nothing to import: add a language in "Languages".', 'mee-lang' ),
	);
}

/**
 * Il codice del messaggio da mostrare, se e' uno dei nostri. Qualunque altra
 * cosa scritta nell'indirizzo non stampa niente.
 */
function mee_lang_esito_corrente() {
	$codice   = mee_lang_normalizza_codice( mee_lang_parametro_get( 'mee_lang_esito' ) );
	$messaggi = mee_lang_messaggi_esito();
	return isset( $messaggi[ $codice ] ) ? $codice : '';
}

/**
 * Quante copie sono state create nell'ultima azione (0 se non c'e' il numero).
 */
function mee_lang_quante_creazioni() {
	return abs( (int) mee_lang_parametro_get( 'mee_lang_quante' ) );
}

/* -------------------------------------------------------------------------
 * Menu e page
 * ---------------------------------------------------------------------- */

/**
 * La voce di menu.
 *
 * Sta SOTTO "Impostazioni": la posizione 81 viene subito dopo la voce
 * Impostazioni di WordPress (che e' 80). E' una voce principale con la sua
 * icona, come chiede il progetto, e non si infila in mezzo alle voci dei
 * contenuti (Post, Media, Pages): il pannello di WordPress e' un posto di
 * lavoro e un plugin non ci si mette davanti.
 */
function mee_lang_menu() {
	$mee_lang_nome_menu = __( 'mee-lang', 'mee-lang' );
	/* SOLO-PRO */ $mee_lang_nome_menu = mee_lang_e_il_pro() ? __( 'mee-lang Pro', 'mee-lang' ) : $mee_lang_nome_menu; /* FINE-SOLO-PRO */
	add_menu_page(
		$mee_lang_nome_menu,
		$mee_lang_nome_menu,
		'manage_options',
		mee_lang_slug_pannello(),
		'mee_lang_page_pannello',
		'dashicons-translation',
		81
	);

	/* [8/11/2026] La voce Guida, come in mee-table e mee-class: un punto
	   interrogativo nel menu che porta alla guida del plugin. L'indirizzo e'
	   quello vero, verificato: mee-table.com/mee-lang/guida risponde 200. */
	add_submenu_page(
		mee_lang_slug_pannello(),
		__( 'mee-lang guide', 'mee-lang' ),
		__( 'Guide', 'mee-lang' ),
		'manage_options',
		'mee-lang-guida',
		'mee_lang_page_guida'
	);

	/* SOLO-PRO */
	/* [9/11/2026] Ordine del titolare: la voce «Install Pro» deve stare NEL
	   menu, come fa Elementor Pro. [11/11/2026] Con il Pro attivo non compare.
	   [23/11/2026] Solo nel Pro: dal Free tolta per la revisione di wordpress.org. */
	if ( ! ( function_exists( 'mee_lang_licenza_attiva' ) && mee_lang_licenza_attiva() ) ) {
	add_submenu_page(
		mee_lang_slug_pannello(),
		__( 'mee-lang Pro', 'mee-lang' ),
		'<span class="mee-lang-voce-pro">' . esc_html__( 'Install Pro', 'mee-lang' ) . '</span>',
		'manage_options',
		'mee-lang-pro',
		'mee_lang_page_pro'
	);
	}
	/* FINE-SOLO-PRO */

	/* [10/11/2026] LA VOCE PRINCIPALE DEVE PORTARE AL PANNELLO.
	   Prima qui si toglieva la prima voce del sotto-menu (quella che WordPress
	   aggiunge da solo, con lo stesso nome del plugin). Tolta quella, WordPress
	   faceva puntare la VOCE PRINCIPALE alla prima voce rimasta, cioe' la Guida:
	   cliccando «mee-lang» si apriva la guida e non il pannello. La voce tenuta
	   si nasconde con il CSS, cosi' il menu resta corto e il link e' giusto. */
	global $submenu;
	$slug = mee_lang_slug_pannello();
	if ( isset( $submenu[ $slug ][0] ) && isset( $submenu[ $slug ][0][2] ) && $slug === $submenu[ $slug ][0][2] ) {
		$mee_lang_voce_nome = __( 'mee-lang', 'mee-lang' );
		/* SOLO-PRO */ $mee_lang_voce_nome = mee_lang_e_il_pro() ? __( 'mee-lang Pro', 'mee-lang' ) : $mee_lang_voce_nome; /* FINE-SOLO-PRO */
		$submenu[ $slug ][0][0] = '<span class="mee-lang-voce-principale">' . esc_html( $mee_lang_voce_nome ) . '</span>';
	}
}

/* SOLO-PRO */
if ( ! function_exists( 'mee_lang_page_pro' ) ) {
	/**
	 * La pagina che si apre dalla voce Install Pro.
	 *
	 * @return void
	 */
	function mee_lang_page_pro() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You don\'t have permission to open this page.', 'mee-lang' ), 403 );
		}
		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'mee-lang Pro', 'mee-lang' ) . '</h1>';
		echo '<p>' . esc_html__( 'mee-lang Pro is a separate plugin for sites with more than one translation language. It is installed instead of this one.', 'mee-lang' ) . '</p>';
		echo '<p><a class="button button-primary" href="' . esc_url( 'https://mee-table.com/mee-lang' ) . '" target="_blank" rel="noopener">' . esc_html__( 'Go to mee-lang Pro', 'mee-lang' ) . '</a></p>';
		echo '</div>';
	}
}
/* FINE-SOLO-PRO */

/**
 * La page della voce Guida: un riquadro che manda alla guida completa.
 *
 * Non si aggiunge una voce due volte: mee_lang_menu gira una volta sola, e
 * l'elenco lo tiene WordPress.
 *
 * @return void
 */
if ( ! function_exists( 'mee_lang_page_guida' ) ) {
	function mee_lang_page_guida() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You don\'t have permission to open this page.', 'mee-lang' ), 403 );
		}
		$indirizzo = 'https://mee-table.com/mee-lang/guida';
		echo '<div class="wrap"><h1>' . esc_html__( 'mee-lang guide', 'mee-lang' ) . '</h1>';
		echo '<p>' . esc_html__( 'The guide explains each tab of the plugin: languages, translation, shop, SEO, import, and settings.', 'mee-lang' ) . '</p>';
		echo '<p><a class="button button-primary" href="' . esc_url( $indirizzo ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open the guide', 'mee-lang' ) . '</a></p>';
		echo '</div>';
	}
}

/**
 * Carica il foglio di stile e il JavaScript del pannello, e SOLO qui: su tutte
 * le altre pages di amministrazione non si carica niente.
 */
function mee_lang_asset_pannello( $gancio ) {
	unset( $gancio ); /* non serve: si guarda la page, non il gancio. */
	if ( ! mee_lang_e_page_pannello() ) {
		return;
	}
	wp_enqueue_style( 'mee-lang-pannello', mee_lang_url_asset( 'assets/css/pannello.css' ), array(), mee_lang_versione() );
	wp_enqueue_script( 'mee-lang-pannello', mee_lang_url_asset( 'assets/js/pannello.js' ), array(), mee_lang_versione(), true );

	/* [9/10/2026] Il contesto visivo della stanza (le foto della page accanto
	   al testo, col bottone per nasconderle) ha il suo foglio e il suo
	   JavaScript: sta in file suoi e si carica SOLO qui, come tutto il resto
	   del pannello. Se i file non ci sono ancora, WordPress non se ne accorge
	   e la stanza funziona lo stesso senza le foto. */
	$mee_lang_radice = defined( 'MEE_LANG_PLUGIN_DIR' ) ? MEE_LANG_PLUGIN_DIR : dirname( __DIR__ );
	if ( is_readable( $mee_lang_radice . '/assets/css/contesto.css' ) ) {
		wp_enqueue_style( 'mee-lang-contesto', mee_lang_url_asset( 'assets/css/contesto.css' ), array( 'mee-lang-pannello' ), mee_lang_versione() );
	}
	if ( is_readable( $mee_lang_radice . '/assets/js/contesto.js' ) ) {
		wp_enqueue_script( 'mee-lang-contesto', mee_lang_url_asset( 'assets/js/contesto.js' ), array(), mee_lang_versione(), true );
	}


	/* Il JavaScript della scheda Importa: sta qui e non in pannello.js perche'
	   e' l'unico pezzo che parla con le rotte nuove, e cosi' non si tocca il
	   file che serve tutte le altre schede. Dentro non c'e' nessuna frase
	   italiana: i messaggi arrivano da wp_localize_script qui sotto. */
	if ( function_exists( 'wp_add_inline_script' ) ) {
		wp_add_inline_script( 'mee-lang-pannello', mee_lang_js_importa() );
		wp_add_inline_script( 'mee-lang-pannello', mee_lang_js_noindex() );
	}

	/* Il «Correggi tutti» arriva in AJAX dentro la scheda Importa: il suo script
	   (messo in coda da mee_lang_controllo_gruppi_html) qui non si caricherebbe
	   mai. Stesso handle e stessi dati di controllo-gruppi.php. */
	if ( 'importa' === mee_lang_normalizza_codice( mee_lang_parametro_get( 'scheda' ) ) ) {
		wp_enqueue_script( 'mee-lang-controllo-gruppi', mee_lang_url_asset( 'assets/js/controllo-gruppi.js' ), array(), mee_lang_versione(), true );
		wp_localize_script( 'mee-lang-controllo-gruppi', 'meeLangControlloGruppi', array( 'nonce' => wp_create_nonce( 'mee_lang_controllo_gruppi' ), 'ajaxurl' => admin_url( 'admin-ajax.php' ) ) );
	}

	wp_localize_script(
		'mee-lang-pannello',
		'meeLangPannello',
		array(
			'confermaRemove'   => __( 'Remove this language? The translated pages stay; nothing is deleted.', 'mee-lang' ),
			'confermaRifai'   => __( 'Redo this page from scratch? The translation you wrote by hand will be lost: the title and text revert to those of the base language.', 'mee-lang' ),
			'nessunRisultato' => __( 'Nothing found.', 'mee-lang' ),
			/* SOLO-PRO */
			/* [9/10/2026] Le due etichette del bottone affianca/impila della
			   stanza (editor.php). Stanno qui e non nel .js perche' cosi' si
			   traducono come tutto il resto: nel JavaScript non c'e' italiano
			   scritto a mano (regola di casa). */
			'affiancaColonne' => __( 'Side by side', 'mee-lang' ),
			'impilaColonne'   => __( 'Stacked', 'mee-lang' ),
			/* FINE-SOLO-PRO */
			/* I tre messaggi del contatore dei caratteri: li mette il
			   JavaScript accanto al numerino, cosi' non c'e' nessuna frase
			   italiana scritta dentro il file .js. */
			'contatoreOk'     => __( 'Good length.', 'mee-lang' ),
			'contatoreLungo'  => __( 'A bit long: shorten it if you can.', 'mee-lang' ),
			'contatoreTroppo' => __( 'Too long: Google will cut part of it.', 'mee-lang' ),
			/* La coda a blocchi: la barra di avanzamento chiama due rotte
			   AJAX. L'indirizzo, il gettone e i messaggi arrivano da qui,
			   cosi' nel file .js non c'e' nessuna frase italiana scritta a
			   mano e nessun indirizzo scritto due volte. */
			'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
			'nonce'           => wp_create_nonce( 'mee_lang_coda' ),
			'nonceNoindex'    => wp_create_nonce( 'mee_lang_noindex' ),
			'nonceControllo'  => wp_create_nonce( 'mee_lang_controllo_gruppi' ),
			'ogniQuanto'      => 2000,
			'quantiPerVolta'  => 3,
			/* translators: 1: pages tradotte, 2: pages totali, 3: nome della lingua. */
			'avanzamento'     => __( 'Translated %1$d of %2$d pages into %3$s', 'mee-lang' ),
			/* translators: 1: pages tradotte, 2: nome della lingua. */
			'fatto'           => __( 'Done: %1$d pages translated into %2$s.', 'mee-lang' ),
			/* translators: 1: pages tradotte, 2: nome della lingua, 3: pages non riuscite. */
			'fattoMale'       => __( 'Done: %1$d pages translated into %2$s, %3$d failed.', 'mee-lang' ),
			'fermato'         => __( 'Job stopped.', 'mee-lang' ),
			'erroreCoda'      => __( 'Translation has stopped: reload the page and try again.', 'mee-lang' ),
			'provaInCorso'    => __( 'Testing the connection...', 'mee-lang' ),
			'provaOk'         => __( 'The connection works.', 'mee-lang' ),
			'provaNo'         => __( 'It does not work.', 'mee-lang' ),
			/* Il gettone, i numeri e le frasi della scheda Importa: le due
			   rotte AJAX (il preventivo e il pezzo di lavoro) controllano
			   'mee_lang_import' come gettone. */
			'nonceImport'     => wp_create_nonce( 'mee_lang_import' ),
			'importQuanti'    => 25,
			'importOgni'      => 2000,
			'importProvaInCorso' => __( 'I\'m checking what can be imported...', 'mee-lang' ),
			'importErrore'    => __( 'I couldn\'t read the other plugin. Try again in a minute.', 'mee-lang' ),
			/* translators: 1: pages importate, 2: pages totali. */
			'importAvanzamento' => __( 'Imported %1$d of %2$d pages', 'mee-lang' ),
			/* translators: 1: stringhe importate, 2: stringhe totali. */
			'importStringhe'  => __( 'Pages imported. Now the strings: %1$d of %2$d', 'mee-lang' ),
			/* translators: 1: gruppi importati, 2: stringhe importate. */
			'importFatto'     => __( 'Done: the import worked. Your translations are now mee-lang.', 'mee-lang' ),
			/* translators: 1: gruppi importati, 2: gruppi saltati. */
			'importFattoMale' => __( 'Done, with some pages skipped. Check the list below.', 'mee-lang' ),
			'importFermato'   => __( 'Import stopped.', 'mee-lang' ),
			'controlloInCorso' => __( 'Checking all pages: on a large site this can take a few minutes. You can keep working in another tab.', 'mee-lang' ),
			'controlloNiente'  => __( 'No problems found.', 'mee-lang' ),
			'controlloErrore'  => __( 'The check could not run. Reload the page to try again.', 'mee-lang' ),
		)
	);
}

/**
 * La schermata. Sceglie la scheda e chiama la sua vista.
 */
function mee_lang_page_pannello() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You don\'t have permission to open this page.', 'mee-lang' ), 403 );
	}

	/* [8/11/2026] Sulla NOSTRA page gli avvisi degli altri plugin non entrano:
	   erano pubblicita' (per esempio "Google Automated Discounts") disegnate
	   dentro il nostro riquadro verde, in mezzo ai nostri contenuti. Gli avvisi
	   di mee-lang restano: li stampa il plugin stesso piu' sotto. */
	if ( function_exists( 'remove_all_actions' ) ) {
		remove_all_actions( 'admin_notices' );
		remove_all_actions( 'all_admin_notices' );
	}

	$scheda = mee_lang_scheda_corrente();

	echo '<div class="wrap mee-lang-pannello">';

	/* La testata porta il nome, le lingue attive e le quattro linguette
	   (mee_lang_testata le stampa): si capisce in un secondo in quante lingue
	   si sta lavorando e dove si puo' andare. Le linguette si stampano UNA
	   volta sola: prima ne uscivano due, una dalla testata e una da qui. */
	mee_lang_testata( $scheda );

	/* [8/11/2026] Ordine del titolare: si deve capire SUBITO che il primo passo
	   e' importare. Se il plugin non ha ancora nessuna lingua di traduzione,
	   ogni scheda lo dice in faccia, con il bottone che porta a Importa. */
	if ( 'importa' !== $scheda && function_exists( 'mee_lang_lingue_attive' ) && function_exists( 'mee_lang_lingua_del_sito' ) ) {
		$attive_ora = (array) mee_lang_lingue_attive();
		$sito_ora   = (string) mee_lang_lingua_del_sito();
		$altre_ora  = array_filter(
			$attive_ora,
			function ( $codice ) use ( $sito_ora ) {
				return (string) $codice !== $sito_ora;
			}
		);
		if ( array() === $altre_ora ) {
			$mee_lang_primo_passo = __( 'First step: import the language.', 'mee-lang' );
			/* SOLO-PRO */ $mee_lang_primo_passo = __( 'First step: import the languages.', 'mee-lang' ); /* FINE-SOLO-PRO */
			echo '<div class="notice notice-info inline" style="margin:12px 0;"><p><strong>'
				. esc_html( $mee_lang_primo_passo )
				. '</strong> '
				. esc_html__( 'Until you import, there is nothing to translate or fix.', 'mee-lang' )
				. ' <a class="button button-primary" href="' . esc_url( add_query_arg( array( 'page' => mee_lang_slug_pannello(), 'scheda' => 'importa' ), admin_url( 'admin.php' ) ) ) . '">'
				. esc_html__( 'Go to Import', 'mee-lang' ) . '</a></p></div>';
		}
	}
	mee_lang_avviso_da_aggiornare();

	mee_lang_stampa_esito();

	if ( 'traduci' === $scheda ) {
		/* [9/10/2026] Con `modifica` nell'indirizzo si apre la STANZA: il
		   sorgente da una parte e la traduzione dall'altra. Senza, resta
		   l'elenco. La stanza la scrive editor.php: se non c'e' ancora, si
		   torna all'elenco senza un errore in faccia al cliente. */
		if ( (int) mee_lang_parametro_get( 'modifica' ) > 0 && function_exists( 'mee_lang_vista_editor' ) ) {
			mee_lang_vista_editor();
		} else {
			mee_lang_vista_traduci();
		}
	} elseif ( 'seo' === $scheda ) {
		mee_lang_vista_seo();
	} elseif ( 'negozio' === $scheda && function_exists( 'mee_lang_woo_vista_negozio' ) ) {
		mee_lang_woo_vista_negozio();
	} elseif ( 'importa' === $scheda ) {
		mee_lang_vista_importa();
	} elseif ( 'impostazioni' === $scheda ) {
		mee_lang_vista_impostazioni();
	} else {
		mee_lang_vista_lingue();
	}

	echo '</div>';
}

/**
 * La sigla di una lingua per la pastiglia: due lettere maiuscole.
 *
 * 'de' diventa 'DE'. Un codice piu' lungo (le varianti regionali tipo 'pt-br')
 * perde il pezzo dopo il trattino, cosi' la pastiglia resta corta e leggibile.
 */
function mee_lang_sigla( $codice ) {
	$codice = mee_lang_normalizza_codice( $codice );
	if ( '' === $codice ) {
		return '';
	}
	$pezzi = explode( '-', $codice );
	return strtolower( (string) $pezzi[0] );
}

/**
 * La testata della proposta B: il nome del plugin e una pastiglia per ogni
 * lingua attiva. La prima e' la lingua del sito (marcata), poi le lingue in cui
 * si traduce.
 *
 * Non si toccano le classi di WordPress: la fascia e le pastiglie sono tutte
 * __nostre__ (mee-lang-testata, mee-lang-linguetta-lingua), cosi' il resto di
 * wp-admin resta identico.
 */
function mee_lang_testata( $scheda = '' ) {
	$sito  = mee_lang_sito();
	$attive = mee_lang_lingue_attive();

	/* La lingua del sito per prima: e' l'originale, senza di lei non si parte. */
	$ordine = array();
	if ( '' !== $sito && in_array( $sito, $attive, true ) ) {
		$ordine[] = $sito;
	}
	foreach ( $attive as $codice ) {
		if ( $codice !== $sito ) {
			$ordine[] = $codice;
		}
	}

	echo '<header class="mee-lang-testata">';
	$mee_lang_marchio = __( 'mee-lang', 'mee-lang' );
	/* SOLO-PRO */ $mee_lang_marchio = mee_lang_e_il_pro() ? __( 'mee-lang Pro', 'mee-lang' ) : $mee_lang_marchio; /* FINE-SOLO-PRO */
	echo '<p class="mee-lang-marchio">' . esc_html( $mee_lang_marchio ) . '</p>';

	echo '<ul class="mee-lang-linguette-lingue">';
	foreach ( $ordine as $codice ) {
		$e_base = ( $codice === $sito );
		$classe = 'mee-lang-linguetta-lingua' . ( $e_base ? ' mee-lang-linguetta-base' : '' );
		echo '<li class="' . esc_attr( $classe ) . '" title="' . esc_attr( mee_lang_nome_tradotto( $codice ) ) . '">';
		echo esc_html( mee_lang_sigla( $codice ) );
		if ( $e_base ) {
			echo '<span class="mee-lang-per-lettori"> ' . esc_html__( 'site language', 'mee-lang' ) . '</span>';
		}
		echo '</li>';
	}
	echo '</ul>';

	$mee_lang_titolo = __( 'mee-lang: site language', 'mee-lang' );
	/* SOLO-PRO */ $mee_lang_titolo = mee_lang_e_il_pro() ? __( 'mee-lang Pro: site languages', 'mee-lang' ) : $mee_lang_titolo; /* FINE-SOLO-PRO */
	echo '<h1 class="mee-lang-titolo-page">' . esc_html( $mee_lang_titolo ) . '</h1>';
	/* Il punto interrogativo porta al passo della guida della scheda aperta. */
	if ( function_exists( 'mee_lang_aiuto' ) ) {
		mee_lang_aiuto( (string) mee_lang_parametro_get( 'scheda' ) );
	}

	/* SOLO-PRO */
	if ( ! ( function_exists( 'mee_lang_licenza_attiva' ) && mee_lang_licenza_attiva() ) ) {
		echo '<p class="mee-lang-nota mee-lang-nota-piu-lingue">'
			. esc_html__( 'mee-lang Pro is a separate plugin for sites with more than one translation language.', 'mee-lang' )
			. ' <a class="mee-lang-upgrade" href="' . esc_url( 'https://mee-table.com/mee-lang' ) . '" target="_blank" rel="noopener">'
			. esc_html__( 'Install Pro', 'mee-lang' )
			. '</a>'
			. '</p>';
	}
	/* FINE-SOLO-PRO */

	echo '</header>';

	/* La testata porta anche le tre linguette: e' la stessa fascia, come nel
	   mockup della proposta B. */
	mee_lang_stampa_linguette( $scheda );
}

/**
 * La fascia gialla in cima. Dice due cose, se ci sono tutte e due, su due
 * righe: le pages tradotte rimaste vecchie e i testi SEO che mancano.
 *
 * Non e' un errore: e' un promemoria. Il problema di WPML che il titolare non
 * ha mai capito e' proprio questo (la page tradotta resta vecchia quando
 * cambia l'originale), quindi si dice in faccia, con parole povere, su tutte le
 * schede. Se non manca niente la fascia non si vede: niente spam. Mai due
 * fasce separate: una fascia sola, una riga per ogni cosa da fare.
 *
 * mee_lang_quante_da_aggiornare() arriva da relazioni.php e
 * mee_lang_seo_quante_mancano() da seo.php: le due chiamate sono protette col
 * function_exists(), e se una delle due funzioni non c'e' ancora la sua riga
 * semplicemente non compare (l'altra resta).
 */
function mee_lang_avviso_da_aggiornare() {
	$righe = array();

	if ( function_exists( 'mee_lang_quante_da_aggiornare' ) ) {
		$quante = mee_lang_quante_da_aggiornare();
		if ( is_array( $quante ) && ! empty( $quante ) ) {
			$pezzi = array();
			foreach ( $quante as $lingua => $numero ) {
				$numero = (int) $numero;
				if ( $numero < 1 ) {
					continue;
				}
				$pezzi[] = sprintf(
					/* translators: 1: quante pages, 2: il nome della lingua (Deutsch). */
					_n( '%1$d in %2$s', '%1$d in %2$s', $numero, 'mee-lang' ),
					$numero,
					mee_lang_nome_tradotto( $lingua )
				);
			}

			if ( ! empty( $pezzi ) ) {
				/* "Hai 3 pages da aggiornare in Deutsch, 1 in Francais." - al
				   singolare diventa "Hai 1 page da aggiornare in Deutsch." */
				$righe[] = array(
					'testo'  => sprintf(
						/* translators: %d: quante pages in tutto. */
						_n( 'You have %d page to update', 'You have %d pages to update', array_sum( array_map( 'intval', $quante ) ), 'mee-lang' ),
						array_sum( array_map( 'intval', $quante ) )
					) . ' ' . implode( ', ', $pezzi ) . '.',
					'scheda' => 'traduci',
				);
			}
		}
	}

	if ( function_exists( 'mee_lang_seo_quante_mancano' ) ) {
		$mancano = mee_lang_seo_quante_mancano( 'page' );
		if ( is_array( $mancano ) && ! empty( $mancano ) ) {
			$pezzi = array();
			foreach ( $mancano as $lingua => $numero ) {
				$numero = (int) $numero;
				if ( $numero < 1 ) {
					continue;
				}
				$pezzi[] = sprintf(
					/* translators: 1: quante pages, 2: il nome della lingua (Deutsch). */
					_n( 'in %2$s for %1$d page', 'in %2$s for %1$d pages', $numero, 'mee-lang' ),
					$numero,
					mee_lang_nome_tradotto( $lingua )
				);
			}

			if ( ! empty( $pezzi ) ) {
				/* "SEO texts missing in Deutsch per 4 pages." */
				$righe[] = array(
					'testo'  => __( 'SEO texts missing', 'mee-lang' ) . ' ' . implode( ', ', $pezzi ) . '.',
					'scheda' => 'seo',
				);
			}
		}
	}

	if ( empty( $righe ) ) {
		return;
	}

	$indirizzo = admin_url( 'admin.php' );

	echo '<div class="notice notice-warning mee-lang-avviso">';
	foreach ( $righe as $riga ) {
		echo '<p class="mee-lang-avviso-riga">';
		echo '<span class="mee-lang-avviso-testo">' . esc_html( $riga['testo'] ) . '</span>';
		echo '<a class="mee-lang-bottone mee-lang-bottone-avviso" href="' . esc_url( add_query_arg( array( 'page' => mee_lang_slug_pannello(), 'scheda' => $riga['scheda'] ), $indirizzo ) ) . '">';
		echo esc_html__( 'See which', 'mee-lang' );
		echo '</a>';
		echo '</p>';
	}
	echo '</div>';
}

/**
 * Le quattro linguette in cima.
 *
 * Restano le nav-tab-wrapper di WordPress (il pannello deve convivere col
 * resto): il nostro foglio di stile le rende grandi e sottolinea in verde
 * acqua quella aperta, senza mai toccare le classi di WordPress.
 */
function mee_lang_stampa_linguette( $scheda ) {
	$indirizzo = admin_url( 'admin.php?page=' . mee_lang_slug_pannello() );
	echo '<nav class="nav-tab-wrapper mee-lang-linguette">';
	foreach ( mee_lang_schede() as $chiave => $nome ) {
		$classe = ( $chiave === $scheda ) ? ' nav-tab-active' : '';
		echo '<a class="nav-tab mee-lang-linguetta' . esc_attr( $classe ) . '" href="' . esc_url( add_query_arg( 'scheda', $chiave, $indirizzo ) ) . '"' . ( ( $chiave === $scheda ) ? ' aria-current="page"' : '' ) . '>';
		echo esc_html( $nome );
		echo '</a>';
	}
	echo '</nav>';
}

/**
 * Il messaggio dell'ultima azione, se c'e'. Verde quando e' andata bene,
 * giallo quando c'e' qualcosa da spiegare.
 */
function mee_lang_stampa_esito() {
	$esito = mee_lang_esito_corrente();
	if ( '' === $esito ) {
		return;
	}
	$messaggi = mee_lang_messaggi_esito();
	$frase    = $messaggi[ $esito ];

	if ( 'tradotta' === $esito ) {
		$quante = mee_lang_quante_creazioni();
		if ( $quante > 1 ) {
			/* translators: %d: quante copie sono state create. */
			$frase = sprintf( _n( '%d copy created.', '%d copies created.', $quante, 'mee-lang' ), $quante ) . ' ' . $frase;
		}
	}

	/* L'annulla dell'import dice da quante pages ha tolto i nostri dati: e' il
	   numero che il cliente vuole vedere, perche' e' la prova che le pages
	   ci sono ancora tutte. */
	if ( 'import_annullato' === $esito ) {
		$quante = mee_lang_quante_creazioni();
		if ( $quante > 0 ) {
			$frase = sprintf(
				/* translators: %d: da quante pages sono stati tolti i dati di mee-lang. */
				_n( 'mee-lang data removed from %d page.', 'mee-lang data removed from %d pages.', $quante, 'mee-lang' ),
				$quante
			) . ' ' . $frase;
		}
	}

	if ( 'bozze_pubblicate' === $esito ) {
		$quante = mee_lang_quante_creazioni();
		if ( $quante > 0 ) {
			$frase = sprintf(
				/* translators: %d: quante bozze sono state pubblicate. */
				_n( '%d draft published.', '%d drafts published.', $quante, 'mee-lang' ),
				$quante
			);
		}
	}

	if ( 'bozze_rivedute' === $esito && mee_lang_quante_creazioni() > 0 ) {
		$quante = mee_lang_quante_creazioni();
		/* translators: %d: quante pagine sono tornate in bozza. */
		$frase = sprintf( _n( '%d page set back to draft.', '%d pages set back to draft.', $quante, 'mee-lang' ), $quante );
	}

	if ( 'weglot_caricato' === $esito ) {
		$quante = mee_lang_quante_creazioni();
		/* translators: %d: quante stringhe sono state salvate dai file caricati. */
		$frase = sprintf( _n( 'Files uploaded: %d string saved.', 'Files uploaded: %d strings saved.', $quante, 'mee-lang' ), $quante );
	}

	$bene   = in_array( $esito, array( 'aggiunta', 'tolta', 'salvate', 'tradotta', 'aggiornata', 'rifatta', 'seo_salvato', 'alt_salvato', 'import_avviato', 'import_annullato', 'bozze_pubblicate', 'bozze_cestinate', 'bozze_finite', 'salvato', 'accodato', 'bozze_rivedute', 'weglot_caricato', 'coda', 'copie', 'import_fermato', 'coda_ferma' ), true );
	$classe = $bene ? 'notice-success' : 'notice-warning';
	echo '<div class="notice ' . esc_attr( $classe ) . ' is-dismissible"><p>' . esc_html( $frase ) . '</p></div>';
}

/* -------------------------------------------------------------------------
 * Scheda "Lingue"
 * ---------------------------------------------------------------------- */

/**
 * L'elenco delle lingue attive, con la lingua del sito in cima, e sotto il
 * modo per aggiungerne una.
 */
function mee_lang_vista_lingue() {
	$righe         = mee_lang_lingue_per_il_pannello();
	$da_aggiungere = mee_lang_lingue_da_aggiungere();
	$indirizzo     = admin_url( 'admin-post.php' );
	?>
	<p class="mee-lang-spiega">
		<?php
		/* translators: %s: the name of the site language, for example English. */
		$mee_lang_frase_aggiungi = __( 'The site language is %s. Add the language you want to translate your site into.', 'mee-lang' );
		/* SOLO-PRO */ /* translators: %s: the name of the site language, for example English. */ $mee_lang_frase_aggiungi = __( 'The site language is %s. Add the languages you want to translate your site into.', 'mee-lang' ); /* FINE-SOLO-PRO */
		echo esc_html( sprintf( $mee_lang_frase_aggiungi, mee_lang_nome_tradotto( mee_lang_sito() ) ) );
		?>
	</p>

	<ul class="mee-lang-schede-lingue">
		<?php foreach ( $righe as $riga ) : ?>
			<li class="mee-lang-scheda-lingua<?php echo $riga['e_base'] ? ' mee-lang-scheda-base' : ''; ?>">
				<p class="mee-lang-riga-alta">
					<span class="mee-lang-nome">
						<strong><?php echo esc_html( $riga['nome'] ); ?></strong>
						<span class="mee-lang-codice"><?php echo esc_html( $riga['codice'] ); ?></span>
					</span>
					<?php if ( $riga['e_base'] ) : ?>
						<span class="mee-lang-pill mee-lang-pill-base"><?php esc_html_e( 'site language', 'mee-lang' ); ?></span>
					<?php else : ?>
						<span class="mee-lang-pill mee-lang-pill-manca"><?php esc_html_e( 'active', 'mee-lang' ); ?></span>
					<?php endif; ?>
				</p>
				<?php if ( $riga['e_base'] ) : ?>
					<p class="mee-lang-nota"><?php esc_html_e( 'It\'s the original: it cannot be removed.', 'mee-lang' ); ?></p>
				<?php else : ?>
					<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-inline">
						<input type="hidden" name="action" value="mee_lang_salva_lingue" />
						<input type="hidden" name="mee_lang_azione" value="togli" />
						<input type="hidden" name="mee_lang_codice" value="<?php echo esc_attr( $riga['codice'] ); ?>" />
						<?php wp_nonce_field( 'mee_lang_salva_lingue' ); ?>
						<button type="submit"
							class="button mee-lang-bottone"
							data-mee-lang-conferma="<?php echo esc_attr__( 'Remove this language? The translated pages stay; nothing is deleted.', 'mee-lang' ); ?>">
							<?php esc_html_e( 'Remove', 'mee-lang' ); ?>
						</button>
					</form>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>

	<?php
	/* SOLO-PRO */
	?>
	<h2 class="mee-lang-titolo"><?php esc_html_e( 'Add a language', 'mee-lang' ); ?><?php if ( function_exists( 'mee_lang_aiuto' ) ) { mee_lang_aiuto( 'lingue' ); } ?></h2>

	<?php if ( empty( $da_aggiungere ) ) : ?>
		<p class="mee-lang-nota"><?php esc_html_e( 'You have already added them all.', 'mee-lang' ); ?></p>
	<?php else : ?>
		<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-aggiungi">
			<input type="hidden" name="action" value="mee_lang_salva_lingue" />
			<input type="hidden" name="mee_lang_azione" value="aggiungi" />
			<?php wp_nonce_field( 'mee_lang_salva_lingue' ); ?>
			<label class="mee-lang-per-lettori" for="mee-lang-codice"><?php esc_html_e( 'Language to add', 'mee-lang' ); ?></label>
			<select name="mee_lang_codice" id="mee-lang-codice" class="mee-lang-select">
				<?php foreach ( $da_aggiungere as $codice => $nome ) : ?>
					<option value="<?php echo esc_attr( $codice ); ?>"><?php echo esc_html( $nome ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="button button-primary mee-lang-bottone mee-lang-bottone-grande">
				<?php esc_html_e( 'Add language', 'mee-lang' ); ?>
			</button>
		</form>
		<?php /* capacita' del Pro */ ?>
		<?php $mee_lang_cap = function_exists( 'mee_lang_capacita' ) ? mee_lang_capacita( 1 ) : array(); ?>
		<?php if ( ! empty( $mee_lang_cap['copie'] ) ) : ?>
			<p class="mee-lang-nota"><?php echo esc_html( sprintf( /* translators: 1: number of copies, 2: minutes of work. */ __( 'Each language you add makes a copy of each of your pages, posts and products: %1$s copies, about %2$s minutes of work.', 'mee-lang' ), number_format_i18n( $mee_lang_cap['copie'] ), number_format_i18n( $mee_lang_cap['minuti'], 1 ) ) ); ?></p>
			<?php if ( (int) $mee_lang_cap['lingue_max'] > 0 ) : /* [15/11/2026] con zero lingue la frase non si dice: non si capisce e non serve al cliente */ ?>
			<p class="mee-lang-nota"><?php echo esc_html( sprintf( /* translators: %s: number of languages. */ _n( 'With your current content, %s more language runs comfortably.', 'With your current content, up to %s more languages run comfortably.', (int) $mee_lang_cap['lingue_max'], 'mee-lang' ), number_format_i18n( $mee_lang_cap['lingue_max'] ) ) ); ?></p>
			<?php endif; ?>
		<?php endif; ?>
		<?php /* fine capacita' */ ?>
	<?php endif; ?>
	<?php
	return;
	/* FINE-SOLO-PRO */
	/* [23/11/2026] Revisione wordpress.org: la lingua di traduzione e' UNA impostazione, un solo menu. */
	mee_lang_vista_lingua_di_traduzione( $righe, $da_aggiungere, $indirizzo );
}

/**
 * [23/11/2026] La lingua di traduzione: un menu e un bottone. Se ce n'e' gia' una, sceglierne un'altra la
 * sostituisce, dopo una conferma; le pagine della lingua di prima restano sul sito come sono.
 *
 * @param array  $righe         Le lingue attive (sito e traduzione).
 * @param array  $da_aggiungere Le lingue che si possono scegliere.
 * @param string $indirizzo     admin-post.php.
 * @return void
 */
function mee_lang_vista_lingua_di_traduzione( $righe, $da_aggiungere, $indirizzo ) {
	$attuale = '';
	foreach ( (array) $righe as $riga ) {
		if ( empty( $riga['e_base'] ) ) {
			$attuale = (string) $riga['nome'];
		}
	}
	?>
	<h2 class="mee-lang-titolo"><?php esc_html_e( 'Translation language', 'mee-lang' ); ?><?php if ( function_exists( 'mee_lang_aiuto' ) ) { mee_lang_aiuto( 'lingue' ); } ?></h2>
	<?php if ( '' !== $attuale ) : ?>
		<p class="mee-lang-nota"><?php esc_html_e( 'Choosing another language replaces the current one. The pages in the current language stay on the site as they are; nothing is deleted, but mee-lang no longer links them as translations.', 'mee-lang' ); ?></p>
	<?php endif; ?>
	<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-aggiungi">
		<input type="hidden" name="action" value="mee_lang_salva_lingue" />
		<input type="hidden" name="mee_lang_azione" value="aggiungi" />
		<?php wp_nonce_field( 'mee_lang_salva_lingue' ); ?>
		<label class="mee-lang-per-lettori" for="mee-lang-codice"><?php esc_html_e( 'Translation language', 'mee-lang' ); ?></label>
		<select name="mee_lang_codice" id="mee-lang-codice" class="mee-lang-select">
			<?php foreach ( (array) $da_aggiungere as $codice => $nome ) : ?>
				<option value="<?php echo esc_attr( $codice ); ?>"><?php echo esc_html( $nome ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php if ( '' === $attuale ) : ?>
			<button type="submit" class="button button-primary mee-lang-bottone mee-lang-bottone-grande"><?php esc_html_e( 'Add language', 'mee-lang' ); ?></button>
		<?php else : ?>
			<button type="submit" class="button button-primary mee-lang-bottone mee-lang-bottone-grande"
				data-mee-lang-conferma="<?php echo esc_attr__( 'Change the translation language? The pages in the current language stay on the site; nothing is deleted.', 'mee-lang' ); ?>">
				<?php esc_html_e( 'Change language', 'mee-lang' ); ?>
			</button>
		<?php endif; ?>
	</form>
	<p class="mee-lang-nota">
		<?php
		printf(
			/* translators: %s: link to mee-lang Pro. */
			esc_html__( 'This edition handles the site language and one translation language. Sites that need more than one translation language use %s, a separate plugin.', 'mee-lang' ),
			'<a href="' . esc_url( 'https://mee-table.com/mee-lang' ) . '" target="_blank" rel="noopener">' . esc_html__( 'mee-lang Pro', 'mee-lang' ) . '</a>'
		);
		?>
	</p>
	<?php
}

/* -------------------------------------------------------------------------
 * Scheda "Translate"
 * ---------------------------------------------------------------------- */

/**
 * I tipi di contenuto che si possono tradurre. I Prodotti compaiono solo se
 * WooCommerce c'e' davvero: un select con dentro una cosa che non esiste e'
 * solo confusione.
 */
function mee_lang_tipi_contenuto() {
	$tipi = array(
		'page' => array(
			'nome'  => __( 'Pages', 'mee-lang' ),
			'uno'   => __( 'page', 'mee-lang' ),
			'molti' => __( 'pages', 'mee-lang' ),
		),
		'post' => array(
			'nome'  => __( 'Posts', 'mee-lang' ),
			'uno'   => __( 'post', 'mee-lang' ),
			'molti' => __( 'posts', 'mee-lang' ),
		),
	);
	if ( mee_lang_woocommerce_attivo() ) {
		$tipi['product'] = array(
			'nome'  => __( 'Products', 'mee-lang' ),
			'uno'   => __( 'product', 'mee-lang' ),
			'molti' => __( 'products', 'mee-lang' ),
		);
	}
	return $tipi;
}

/**
 * WooCommerce e' attivo su questo sito?
 *
 * Il filtro c'e' perche' cosi' si puo' provare (e un giorno forzare) la
 * presenza del negozio senza avere WooCommerce installato.
 */
function mee_lang_woocommerce_attivo() {
	return (bool) apply_filters( 'mee_lang_woocommerce_attivo', class_exists( 'WooCommerce' ) );
}

/**
 * [16/11/2026] Le voci della tendina «What» della scheda Translate: i tipi di
 * contenuto piu' la voce «Strings» (le frasi di plugin e temi raccolte da
 * stringhe.php). Non si aggiunge a mee_lang_tipi_contenuto(): «strings» non e'
 * un post_type e non deve finire negli elenchi, nelle bozze o nella scheda SEO.
 */
function mee_lang_tipi_tendina_traduci() {
	$tipi = mee_lang_tipi_contenuto();

	$tipi['strings'] = array(
		'nome'  => __( 'Strings', 'mee-lang' ),
		'uno'   => __( 'string', 'mee-lang' ),
		'molti' => __( 'strings', 'mee-lang' ),
	);

	return $tipi;
}

/**
 * Il tipo di contenuto scelto, se e' uno dei nostri; se no, le Pages.
 */
function mee_lang_tipo_contenuto_valido( $tipo ) {
	$tipo = mee_lang_normalizza_codice( $tipo );
	$tipi = mee_lang_tipi_contenuto();
	return isset( $tipi[ $tipo ] ) ? $tipo : 'page';
}

/**
 * Una lingua, se e' una di quelle attive; altrimenti il ripiego indicato.
 */
function mee_lang_lingua_valida( $codice, $ripiego = '' ) {
	$codice = mee_lang_normalizza_codice( $codice );
	if ( '' === $codice ) {
		return (string) $ripiego;
	}
	if ( in_array( $codice, mee_lang_lingue_attive(), true ) ) {
		return $codice;
	}
	return (string) $ripiego;
}

/**
 * Quanti contenuti si elencano in una volta. E' un tetto di sicurezza: senza,
 * un sito con mille pages disegnerebbe mille righe e la page non finirebbe
 * piu' di caricare.
 */
function mee_lang_limite_elenco() {
	return max( 1, (int) apply_filters( 'mee_lang_limite_elenco', 200 ) );
}

/**
 * I contenuti di un tipo, pubblicati, nella lingua di partenza.
 *
 * Si legge SOLO dentro la scheda "Translate": e' la richiesta del progetto (il
 * pannello non deve fare query pesanti a ogni apertura) ed e' anche il motivo
 * per cui questa funzione non viene chiamata da nessun'altra parte.
 *
 * Niente suppress_filters: il Plugin Check di WordPress lo segnala come errore
 * e in casa lo abbiamo gia' tolto una volta.
 */
function mee_lang_contenuti_da_tradurre( $tipo, $lingua = '' ) {
	$tipo   = mee_lang_tipo_contenuto_valido( $tipo );
	$lingua = '' === $lingua ? mee_lang_sito() : mee_lang_normalizza_codice( $lingua );

	$argomenti = array(
		'post_type'   => $tipo,
		'post_status' => 'publish',
		'numberposts' => mee_lang_limite_elenco(),
		'orderby'     => 'title',
		'order'       => 'ASC',
	);

	/* La lingua di partenza: per la lingua del sito valgono sia i post con il
	   meta uguale sia quelli che non hanno ancora il meta (sono nati prima di
	   mee-lang). Per le altre lingue conta solo il meta. */
	if ( $lingua === mee_lang_sito() ) {
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- meta_query is the feature itself
		$argomenti['meta_query'] = array(
			'relation' => 'OR',
			array(
				'key'   => 'mee_lang',
				'value' => $lingua,
			),
			array(
				'key'     => 'mee_lang',
				'compare' => 'NOT EXISTS',
			),
		);
	} else {
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- meta_query is the feature itself
		$argomenti['meta_query'] = array(
			array(
				'key'   => 'mee_lang',
				'value' => $lingua,
			),
		);
	}

	$contenuti = get_posts( $argomenti );
	return is_array( $contenuti ) ? $contenuti : array();
}

/**
 * Questo contenuto ha gia' la sua copia nella lingua chiesta?
 */
function mee_lang_gia_tradotto( $post_id, $lingua ) {
	if ( ! function_exists( 'mee_lang_gruppo' ) ) {
		return false;
	}
	$gruppo = mee_lang_gruppo( (int) $post_id );
	$lingua = mee_lang_normalizza_codice( $lingua );
	return isset( $gruppo[ $lingua ] ) && (int) $gruppo[ $lingua ] > 0;
}

/**
 * L'ID della copia di questo contenuto nella lingua chiesta (0 se non c'e').
 *
 * Gli aggiornamenti ("Update photos and layout", "Rifai da capo") lavorano
 * sulla COPIA, non sull'originale: il modulo deve portarsi l'ID giusto, o si
 * rischia di toccare la page italiana. Se la funzione del gruppo non c'e'
 * ancora si torna 0 e i bottoni dell'avviso non compaiono.
 */
function mee_lang_id_copia( $post_id, $lingua ) {
	if ( ! function_exists( 'mee_lang_gruppo' ) ) {
		return 0;
	}
	$gruppo = mee_lang_gruppo( (int) $post_id );
	$lingua = mee_lang_normalizza_codice( $lingua );
	if ( ! is_array( $gruppo ) || ! isset( $gruppo[ $lingua ] ) ) {
		return 0;
	}
	$id = (int) $gruppo[ $lingua ];
	/* [17/11/2026] Una copia nel cestino non e' una copia: il trattino portava a "You cannot edit this item because it is in the Trash". */
	if ( $id > 0 && function_exists( 'get_post_status' ) && 'trash' === get_post_status( $id ) ) {
		return 0;
	}
	return $id;
}

/**
 * Com'e' messa la copia di questo contenuto nella lingua chiesta.
 *
 * Torna uno dei tre stati, con le stesse parole di mee_lang_stato_gruppo():
 * - 'assente'       - la copia non c'e' ancora (si mostra il bottone "Translate");
 * - 'ok'            - c'e' ed e' aggiornata (pastiglia verde "aggiornata");
 * - 'da_aggiornare' - c'e' ma l'originale e' cambiato dopo (pastiglia gialla
 *                     "da aggiornare" e i due bottoni).
 *
 * mee_lang_stato_gruppo() arriva da relazioni.php, che lo scrittore A sta
 * allargando in questo momento: la chiamata e' protetta col function_exists(),
 * e se non c'e' ancora si ricade sul comportamento di prima ("gia' tradotta").
 * Cosi' il pannello non muore mai per una funzione che non c'e'.
 */
function mee_lang_stato_della_copia( $post_id, $lingua ) {
	$post_id = (int) $post_id;
	$lingua  = mee_lang_normalizza_codice( $lingua );
	if ( $post_id <= 0 || '' === $lingua ) {
		return 'assente';
	}

	if ( function_exists( 'mee_lang_stato_gruppo' ) ) {
		$stati = mee_lang_stato_gruppo( $post_id );
		if ( is_array( $stati ) && isset( $stati[ $lingua ] ) && is_array( $stati[ $lingua ] ) ) {
			$stato = isset( $stati[ $lingua ]['stato'] ) ? (string) $stati[ $lingua ]['stato'] : '';
			if ( 'ok' === $stato || 'da_aggiornare' === $stato ) {
				return $stato;
			}
		}
	}

	/* Ripiego: il vecchio "c'e' la copia, quindi e' a posto". */
	return mee_lang_gia_tradotto( $post_id, $lingua ) ? 'ok' : 'assente';
}

/**
 * Quanti contenuti di questo tipo sono gia' tradotti in questa lingua.
 * Torna array( 'tradotte', 'totali' ).
 */
function mee_lang_conteggio_traduzioni( $tipo, $lingua, $da = '' ) {
	$contenuti = mee_lang_contenuti_da_tradurre( $tipo, $da );
	$tradotte  = 0;
	foreach ( $contenuti as $contenuto ) {
		$id = isset( $contenuto->ID ) ? (int) $contenuto->ID : 0;
		if ( $id <= 0 || ! mee_lang_gia_tradotto( $id, $lingua ) ) {
			continue;
		}
		/* [9/11/2026] Ordine del titolare: creare la copia non e' tradurre.
		   Prima, premendo "Translate now", il contatore saltava a "13 di 13"
		   pur con le copie vuote e sembrava un guasto. */
		$copia = (int) mee_lang_id_copia( $id, $lingua );
		if ( $copia > 0 && function_exists( 'mee_lang_admin_mai_tradotta' ) && mee_lang_admin_mai_tradotta( $copia, $id ) ) {
			continue;
		}
		$tradotte++;
	}
	return array(
		'tradotte' => $tradotte,
		'totali'   => count( $contenuti ),
	);
}

/**
 * La percentuale per la barra. Senza contenuti e' 0: non si divide per zero.
 */
function mee_lang_percentuale( $parte, $totale ) {
	$parte  = (int) $parte;
	$totale = (int) $totale;
	if ( $totale <= 0 ) {
		return 0;
	}
	$percentuale = (int) round( $parte * 100 / $totale );
	return max( 0, min( 100, $percentuale ) );
}

/**
 * La scheda "Translate": scelta delle lingue, conteggio con la barra, elenco dei
 * contenuti con la spunta verde o il pulsante "Translate".
 */
function mee_lang_vista_traduci() {
	$attive = mee_lang_lingue_attive();
	$sito   = mee_lang_sito();
	$tipi   = mee_lang_tipi_tendina_traduci();

	$da   = mee_lang_lingua_valida( mee_lang_parametro_get( 'da' ), $sito );
	$tipo = mee_lang_normalizza_codice( mee_lang_parametro_get( 'cosa' ) );
	if ( ! isset( $tipi[ $tipo ] ) ) {
		$tipo = 'page';
	}
	/* [16/11/2026] «Strings»: le frasi di plugin e temi hanno una tabella loro,
	   senza conteggio per tipo di contenuto e senza l'elenco «Your content». */
	$e_stringhe = ( 'strings' === $tipo );

	/* Le lingue in cui si puo' tradurre: tutte le attive tranne la lingua del
	   sito (l'originale non si traduce in se stesso). */
	$destinazioni = array();
	foreach ( $attive as $codice ) {
		if ( $codice !== $sito ) {
			$destinazioni[] = $codice;
		}
	}

	$a = mee_lang_lingua_valida( mee_lang_parametro_get( 'a' ), '' );
	if ( '' === $a || ! in_array( $a, $destinazioni, true ) ) {
		$a = isset( $destinazioni[0] ) ? $destinazioni[0] : '';
	}

	$indirizzo = admin_url( 'admin-post.php' );

	if ( '' === $a ) {
		?>
		<p class="mee-lang-spiega">
			<?php esc_html_e( 'Here you\'ll translate the site content. But first you need a language: go to the Languages tab and add one.', 'mee-lang' ); ?>
		</p>
		<p>
			<a class="button button-primary mee-lang-bottone mee-lang-bottone-grande"
				href="<?php echo esc_url( add_query_arg( 'scheda', 'lingue', admin_url( 'admin.php?page=' . mee_lang_slug_pannello() ) ) ); ?>">
				<?php esc_html_e( 'Add a language', 'mee-lang' ); ?>
			</a>
		</p>
		<?php
		return;
	}

	$conteggio = $e_stringhe ? array( 'tradotte' => 0, 'totali' => 0 ) : mee_lang_conteggio_traduzioni( $tipo, $a, $da );
	$perc      = mee_lang_percentuale( $conteggio['tradotte'], $conteggio['totali'] );
	$parola    = ( 1 === $conteggio['tradotte'] ) ? $tipi[ $tipo ]['uno'] : $tipi[ $tipo ]['molti'];
	$frase     = sprintf(
		/* translators: 1: quante gia' tradotte, 2: la parola (pages/articoli/prodotti), 3: quante in tutto, 4: il nome della lingua. */
		__( '%1$d %2$s of %3$d translated into %4$s', 'mee-lang' ),
		$conteggio['tradotte'],
		$parola,
		$conteggio['totali'],
		mee_lang_nome_tradotto( $a )
	);
	$contenuti = $e_stringhe ? array() : mee_lang_contenuti_da_tradurre( $tipo, $da );
	$lavoro    = function_exists( 'mee_lang_coda_in_corso' ) ? mee_lang_coda_in_corso() : false;
	?>
	<?php if ( ! $e_stringhe ) : ?>
	<p class="mee-lang-conteggio"><?php echo esc_html( $frase ); ?></p>
	<div class="mee-lang-barra" role="presentation">
		<span class="mee-lang-barra-pieno" style="width:<?php echo (int) $perc; ?>%"></span>
	</div>
	<?php endif; ?>

	<?php if ( is_array( $lavoro ) && ! empty( $lavoro['id'] ) ) : ?>
		<?php
		/* LA BARRA DELLA CODA: c'e' solo quando c'e' un lavoro in corso, e si
		   aggiorna da sola ogni pochi secondi chiamando la rotta AJAX. Non
		   blocca la page: la persona puo' chiudere il pannello e il lavoro
		   resta in coda. */
		$lavoro_lingua = function_exists( 'mee_lang_nome_tradotto' ) ? mee_lang_nome_tradotto( $lavoro['lingua'] ) : strtoupper( (string) $lavoro['lingua'] );
		$lavoro_perc   = mee_lang_percentuale( (int) $lavoro['fatti'], (int) $lavoro['totale'] );
		$lavoro_frase  = function_exists( 'mee_lang_coda_frase_stato' ) ? mee_lang_coda_frase_stato( $lavoro ) : '';
		$lavoro_male   = function_exists( 'mee_lang_coda_dice_male' ) ? (int) mee_lang_coda_dice_male( $lavoro ) : 0;
		?>
		<div class="mee-lang-coda" id="mee-lang-coda"
			data-mee-lang-lavoro="<?php echo esc_attr( $lavoro['id'] ); ?>"
			data-mee-lang-lingua="<?php echo esc_attr( $lavoro_lingua ); ?>"
			data-mee-lang-fatti="<?php echo (int) $lavoro['fatti']; ?>"
			data-mee-lang-totale="<?php echo (int) $lavoro['totale']; ?>"
			data-mee-lang-male="<?php echo (int) $lavoro_male; ?>">
			<p class="mee-lang-coda-stato" id="mee-lang-coda-stato"><?php echo esc_html( $lavoro_frase ); ?></p>
			<div class="mee-lang-barra mee-lang-barra-coda" role="progressbar"
				aria-valuemin="0" aria-valuemax="<?php echo (int) $lavoro['totale']; ?>"
				aria-valuenow="<?php echo (int) $lavoro['fatti']; ?>">
				<span class="mee-lang-barra-pieno" id="mee-lang-coda-pieno" style="width:<?php echo (int) $lavoro_perc; ?>%"></span>
			</div>
			<p class="mee-lang-nota"><?php esc_html_e( 'The work continues on its own. You can even close this page: it resumes when you come back.', 'mee-lang' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mee-lang-inline">
				<input type="hidden" name="action" value="mee_lang_coda_ferma" />
				<input type="hidden" name="mee_lang_lavoro" value="<?php echo esc_attr( $lavoro['id'] ); ?>" />
				<?php wp_nonce_field( 'mee_lang_coda_ferma' ); ?>
				<button type="submit" class="button mee-lang-bottone"><?php esc_html_e( 'Stop the job', 'mee-lang' ); ?></button>
			</form>
			<p class="mee-lang-nota" id="mee-lang-coda-male"<?php echo ( $lavoro_male > 0 ) ? '' : ' style="display:none;"'; ?>>
				<a href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>" id="mee-lang-coda-quali">
					<?php
					printf(
						/* translators: %d: quante pages non sono riuscite. */
						esc_html__( 'See which of the %d pages failed', 'mee-lang' ),
						(int) $lavoro_male
					);
					?>
				</a>
			</p>
		</div>
		<?php
		if ( 'finito' === ( isset( $lavoro['stato'] ) ? $lavoro['stato'] : '' ) && function_exists( 'mee_lang_bozze_avviso_fine' ) ) {
			mee_lang_bozze_avviso_fine( $lavoro['lingua'] );
		}
		?>
	<?php endif; ?>

	<?php
	/* [11/11/2026] Se un altro plugin multilingua e' ancora acceso e l'import non
	   e' stato fatto, tradurre da zero butterebbe via il lavoro pubblicato. */
	$altri_plugin = function_exists( 'mee_lang_lettori_presenti' ) ? mee_lang_lettori_presenti() : array();
	$import_finito = array() !== (array) get_option( 'mee_lang_import_fatto', array() ); // lo stesso segno della scheda Import: i lavori in elenco durano un giorno, questo resta
	if ( function_exists( 'mee_lang_import_leggi' ) ) {
		foreach ( (array) mee_lang_import_leggi() as $lavoro ) {
			if ( isset( $lavoro['stato'] ) && 'finito' === $lavoro['stato'] ) {
				$import_finito = true;
				break;
			}
		}
	}
	?>
	<?php
	/* [11/11/2026] Se un altro plugin multilingua e' ancora acceso e l'import non
	   e' stato fatto, tradurre da zero butterebbe via il lavoro pubblicato. */
	$altri_plugin = function_exists( 'mee_lang_lettori_presenti' ) ? mee_lang_lettori_presenti() : array();
	$import_finito = array() !== (array) get_option( 'mee_lang_import_fatto', array() ); // lo stesso segno della scheda Import: i lavori in elenco durano un giorno, questo resta
	if ( function_exists( 'mee_lang_import_leggi' ) ) {
		foreach ( (array) mee_lang_import_leggi() as $lavoro ) {
			if ( isset( $lavoro['stato'] ) && 'finito' === $lavoro['stato'] ) {
				$import_finito = true;
				break;
			}
		}
	}
	/* [11/11/2026] Un import lasciato a meta' non e' un import fatto. Serve lo
	   stato vero: «in corso» se c'e' un lavoro non finito, «finito» solo se il
	   lavoro c'e' ed e' finito, «mai» se non e' mai stato avviato. */
	$stato_import = 'mai';
	if ( function_exists( 'mee_lang_import_leggi' ) ) {
		foreach ( (array) mee_lang_import_leggi() as $lavoro_prova ) {
			$stato_lavoro = isset( $lavoro_prova['stato'] ) ? (string) $lavoro_prova['stato'] : 'in_corso';
			if ( 'finito' === $stato_lavoro ) {
				$stato_import = 'finito';
			} elseif ( 'in_corso' === $stato_lavoro ) {
				$stato_import = 'in_corso';
				break;
			}
		}
	}
	$import_finito   = ( 'finito' === $stato_import );
	$si_puo_tradurre = empty( $altri_plugin ) || $import_finito;
	?>
	<?php if ( ! empty( $si_puo_tradurre ) && ! $e_stringhe ) : ?>
	<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-scelte">
		<input type="hidden" name="action" value="mee_lang_traduci" />
		<input type="hidden" name="mee_lang_azione" value="tutti" />
		<?php wp_nonce_field( 'mee_lang_traduci' ); ?>

		<p class="mee-lang-scelta">
			<label class="mee-lang-etichetta" for="mee-lang-da"><?php esc_html_e( 'From', 'mee-lang' ); ?></label>
			<select name="mee_lang_da" id="mee-lang-da" class="mee-lang-select">
				<?php foreach ( $attive as $codice ) : ?>
					<option value="<?php echo esc_attr( $codice ); ?>" <?php selected( $codice, $da ); ?>><?php echo esc_html( mee_lang_nome_tradotto( $codice ) ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>

		<p class="mee-lang-scelta">
			<label class="mee-lang-etichetta" for="mee-lang-a"><?php esc_html_e( 'To', 'mee-lang' ); ?></label>
			<select name="mee_lang_lingua" id="mee-lang-a" class="mee-lang-select">
				<?php
				/* [11/11/2026] Ordine del titolare: «from English to English» deve
				   essere impossibile. La lingua di arrivo non puo' essere quella di
				   partenza, quindi qui l'opzione non c'e' proprio. */
				foreach ( $destinazioni as $codice ) :
					if ( $codice === $da ) {
						continue;
					}
					?>
					<option value="<?php echo esc_attr( $codice ); ?>" <?php selected( $codice, $a ); ?>><?php echo esc_html( mee_lang_nome_tradotto( $codice ) ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>

		<?php /* [15/11/2026] Una tendina sola: il tipo (Pages, Posts, Products) si sceglie sopra la tabella e questo modulo traduce quello. */ ?>
		<input type="hidden" name="mee_lang_tipo" value="<?php echo esc_attr( $tipo ); ?>" />

		<p class="mee-lang-azione">
			<label class="mee-lang-azione-automatica" for="mee-lang-automatica">
				<input type="hidden" name="mee_lang_automatica" value="0" />
				<input type="checkbox" name="mee_lang_automatica" id="mee-lang-automatica" value="1" checked="checked" />
				<?php esc_html_e( 'Translate text automatically (provider in Settings)', 'mee-lang' ); ?>
			</label>
			<?php /* [11/11/2026] Il bottone NON c'e' finche' un altro plugin
			   multilingua e' acceso e l'import non e' stato fatto: creerebbe copie
			   da zero sopra un sito gia' tradotto. Ordine del titolare. */
			if ( empty( $altri_plugin ) || $import_finito ) : ?>
				<button type="submit" class="button button-primary mee-lang-bottone mee-lang-bottone-grande mee-lang-cta">
					<?php esc_html_e( 'Translate now', 'mee-lang' ); ?>
				</button>
			<?php endif; ?>
		</p>
	</form>
	<?php endif; ?>
	<?php
	/* [11/11/2026] IL RISCHIO VERO: un sito gia' tradotto e pubblicato, con WPML
	   o Polylang ancora acceso. Premere "Translate now" creerebbe copie nuove da
	   zero e riscriverebbe quello che c'e' gia'. Finche' l'import non e' fatto,
	   il bottone non c'e': prima si importa, poi si traduce. */
	$altri_plugin = function_exists( 'mee_lang_lettori_presenti' ) ? mee_lang_lettori_presenti() : array();
	$import_finito = array() !== (array) get_option( 'mee_lang_import_fatto', array() ); // lo stesso segno della scheda Import: i lavori in elenco durano un giorno, questo resta
	if ( function_exists( 'mee_lang_import_leggi' ) ) {
		foreach ( (array) mee_lang_import_leggi() as $lavoro ) {
			if ( isset( $lavoro['stato'] ) && 'finito' === $lavoro['stato'] ) {
				$import_finito = true;
				break;
			}
		}
	}
	?>
	<?php if ( ! empty( $altri_plugin ) && ! $import_finito ) : ?>
		<div class="mee-lang-avviso-import">
			<?php if ( 'in_corso' === $stato_import ) : ?>
				<p><strong><?php esc_html_e( 'The import did not finish.', 'mee-lang' ); ?></strong></p>
				<p><?php esc_html_e( 'Finish it before translating: until it is done some pages are in and others are not, and the screens cannot be trusted.', 'mee-lang' ); ?></p>
				<p><a class="button button-primary" href="<?php echo esc_url( add_query_arg( array( 'page' => mee_lang_slug_pannello(), 'scheda' => 'importa' ), admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'Finish the import', 'mee-lang' ); ?></a></p>
			<?php else : ?>
				<p><strong><?php echo esc_html( sprintf( /* translators: %s: nome del plugin (es. WPML). */ __( '%s data is still on this site.', 'mee-lang' ), implode( ', ', $altri_plugin ) ) ); ?></strong></p>
				<p><?php esc_html_e( 'Import first: mee-lang brings in the translations you already have. Then translate what is missing.', 'mee-lang' ); ?></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>
	<p class="mee-lang-nota"><?php esc_html_e( 'Creates a copy of everything that is not translated yet. With the box ticked the text is translated for you; without it the copies are empty and you write them yourself.', 'mee-lang' ); ?></p>
	<?php /* [11/11/2026] «Controlla le pagine, una per una»: si apre dal pulsante
	   qui sopra, sceglie la lingua e mette in bozza le pagine spuntate. */ ?>
	<?php if ( isset( $_GET['controlla'] ) && function_exists( 'mee_lang_pagine_da_rivedere_vista' ) ) : ?>
		<div class="mee-lang-cornice-controlla">
			<?php mee_lang_pagine_da_rivedere_vista(); ?>
		</div>
	<?php endif; ?>
	<?php /* [11/11/2026] La scelta «quando la traduzione e' pronta» sta nelle
	   Impostazioni: qui non si ripete. Resta il pulsante per controllare le
	   pagine una per una. */ ?>
		<p>
			<?php if ( function_exists( 'mee_lang_aiuto' ) ) { mee_lang_aiuto( 'pagine' ); } ?>
			<a class="button" href="<?php echo esc_url( add_query_arg( array( 'page' => mee_lang_slug_pannello(), 'scheda' => 'traduci', 'controlla' => 1 ), admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'Check pages, one by one', 'mee-lang' ); ?></a>
		</p>



	<?php
	/* [11/11/2026] Ordine del titolare: la tabella come WPML. Le lingue in
	   colonna, l'asterisco sulla lingua ORIGINARIA, e per ogni pagina la spunta
	   se e' tradotta o il collegamento per tradurla. */
	/* [11/11/2026] Non basta il timbro dell'import: un vecchio lavoro "finito"
	   faceva comparire la tabella su un sito senza nessuna traduzione. La verita'
	   e' se ci sono davvero delle copie: se non ce ne sono, la tabella non serve. */
	$ci_sono_copie = false;
	if ( function_exists( 'get_posts' ) && function_exists( 'mee_lang_lingua_del_sito' ) && ! empty( $attive ) ) {
		foreach ( $attive as $lingua_prova ) {
			if ( $lingua_prova === mee_lang_lingua_del_sito() ) {
				continue;
			}
			$trova = get_posts(
				array(
					'post_type'             => function_exists( 'mee_lang_bozze_tipi' ) ? mee_lang_bozze_tipi() : array( 'page', 'post' ),
					'post_status'           => array( 'publish', 'draft', 'private' ),
					'posts_per_page'        => 1,
					'fields'                => 'ids',
					'no_found_rows'         => true,
					'mee_lang_senza_filtro' => true,
					'meta_query'            => array(
						array(
							'key'   => 'mee_lang',
							'value' => $lingua_prova,
						),
					),
				)
			);
			if ( ! empty( $trova ) ) {
				$ci_sono_copie = true;
				break;
			}
		}
	}
	/* [11/11/2026] Con un altro plugin multilingua ancora acceso, la tabella
	   compare solo DOPO l'import: prima non si sa cosa c'e' dentro mee-lang.
	   Su un sito senza altri plugin si vede subito, che non c'e' niente da
	   importare. */
	/* [15/11/2026] «Presente» vuol dire tabelle del vecchio plugin ancora nel database, non plugin acceso: se le copie esistono la tabella si vede sempre. */
	if ( $ci_sono_copie && ! empty( $attive ) && function_exists( 'mee_lang_id_copia' ) ) :
		$sito_tabella = function_exists( 'mee_lang_lingua_del_sito' ) ? mee_lang_lingua_del_sito() : '';
		/* [15/11/2026] Una riga per pagina anche se una copia non ha il meta mee_lang (import non fatto, lingua non tenuta): le copie dichiarate dal vecchio plugin non sono originali. */
		$non_originali = function_exists( 'get_transient' ) ? get_transient( 'mee_lang_tabella_non_originali' ) : false;
		if ( ! is_array( $non_originali ) ) {
			$non_originali = array();
			foreach ( ( function_exists( 'mee_lang_lettore_quanti_gruppi' ) && function_exists( 'mee_lang_lettore_gruppi' ) ) ? (array) $altri_plugin : array() as $fonte_tabella ) {
				$quanti_tabella = (int) mee_lang_lettore_quanti_gruppi( $fonte_tabella );
				for ( $da_tabella = 0; $da_tabella < $quanti_tabella; $da_tabella += 50 ) {
					foreach ( mee_lang_lettore_gruppi( $fonte_tabella, $da_tabella, 50 ) as $gruppo_tabella ) {
						$base_tabella = isset( $gruppo_tabella['base']['id'] ) ? (int) $gruppo_tabella['base']['id'] : 0;
						foreach ( (array) ( $gruppo_tabella['membri'] ?? array() ) as $membro_tabella ) {
							$id_tabella = (int) ( is_array( $membro_tabella ) ? ( $membro_tabella['id'] ?? 0 ) : $membro_tabella );
							if ( $id_tabella > 0 && $id_tabella !== $base_tabella ) {
								$non_originali[] = $id_tabella;
							}
						}
					}
				}
			}
			foreach ( (array) $altri_plugin as $fonte_orfani ) {
				$da_fonte = function_exists( 'mee_lang_lettore_chiama' ) ? mee_lang_lettore_chiama( (string) $fonte_orfani, 'non_originali' ) : null;
				foreach ( (array) $da_fonte as $id_orfano ) {
					if ( (int) $id_orfano > 0 ) {
						$non_originali[] = (int) $id_orfano;
					}
				}
			}
			if ( function_exists( 'set_transient' ) ) {
				set_transient( 'mee_lang_tabella_non_originali', $non_originali, 10 * MINUTE_IN_SECONDS );
			}
		}
		/* [15/11/2026] Di serie solo i contenuti pubblicati: una bozza non e' ancora sul sito. «Show drafts» le fa vedere (ordine del titolare). */
		$mostra_bozze = '1' === (string) mee_lang_parametro_get( 'bozze' );
		$pagine_base  = $e_stringhe ? array() : get_posts(
			array(
				'post_type'      => $tipo, // [15/11/2026] un tipo alla volta (Pages, Posts, Products), scelto dalla tendina «What» sopra la tabella
				'post_status'    => array( 'publish', 'private' ),
				'posts_per_page' => 100,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
				'post__not_in'   => $non_originali,
				/* [11/11/2026] Solo le pagine ORIGINALI, non le copie. */
				'meta_query'     => array(
					'relation' => 'OR',
					array(
						'key'     => 'mee_lang',
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => 'mee_lang',
						'value'   => $sito_tabella,
						'compare' => '=',
					),
				),
			)
		);
		?>
		<h2 class="mee-lang-titolo"><?php echo esc_html( $e_stringhe ? __( 'Strings', 'mee-lang' ) : __( 'Your pages in every language', 'mee-lang' ) ); ?><?php if ( function_exists( 'mee_lang_aiuto' ) ) { mee_lang_aiuto( 'tabella-lingue' ); } ?></h2>
		<?php if ( ! $e_stringhe && count( $pagine_base ) >= 100 ) : /* [14/11/2026] il tetto di 100 righe si dice, non si nasconde */ ?>
			<p class="mee-lang-nota"><?php esc_html_e( 'Showing the first 100, in alphabetical order.', 'mee-lang' ); ?></p>
		<?php endif; ?>
		<?php
		/* [16/11/2026] La tabella «Strings» ha un suo modulo: si scrive e si salva
		   in un colpo solo. Il campo di scelta «What» resta fuori (e' un GET). */
		$stringhe_da  = $e_stringhe ? max( 0, (int) mee_lang_parametro_get( 'stringhe_da' ) ) : 0;
		$righe_stringhe = array();
		$dominio_prec   = null;
		$dominio_scelto = $e_stringhe ? sanitize_text_field( (string) mee_lang_parametro_get( 'dominio' ) ) : '';
		$domini_scelta  = array();
		if ( $e_stringhe && function_exists( 'mee_lang_frasi_per_dominio' ) ) {
			foreach ( mee_lang_frasi_per_dominio( $attive ) as $frase_d ) {
				$d_codice                   = mee_lang_stringa_dominio( $frase_d );
				$domini_scelta[ $d_codice ] = isset( $domini_scelta[ $d_codice ] ) ? $domini_scelta[ $d_codice ] + 1 : 1;
			}
		}
		if ( $e_stringhe ) {
			$righe_stringhe = function_exists( 'mee_lang_translate_righe_stringhe' ) ? mee_lang_translate_righe_stringhe( $attive, $stringhe_da, $dominio_scelto ) : array();
			?>
			<form id="mee-lang-frasi-stringhe" method="post" action="<?php echo esc_url( $indirizzo ); ?>">
				<input type="hidden" name="action" value="mee_lang_salva_stringhe" />
				<?php wp_nonce_field( 'mee_lang_salva_stringhe' ); ?>
			</form>
			<?php
		}
		?>
		<table class="widefat striped mee-lang-tabella-lingue">
			<thead>
				<tr>
					<th>
						<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="mee-lang-scelte mee-lang-seo-scelte">
							<input type="hidden" name="page" value="<?php echo esc_attr( mee_lang_slug_pannello() ); ?>" />
							<input type="hidden" name="scheda" value="traduci" />
							<?php if ( $mostra_bozze ) : ?><input type="hidden" name="bozze" value="1" /><?php endif; ?>
							<label class="mee-lang-per-lettori" for="mee-lang-tabella-cosa"><?php esc_html_e( 'What', 'mee-lang' ); ?></label>
							<select name="cosa" id="mee-lang-tabella-cosa" class="mee-lang-select" onchange="this.form.submit()">
								<?php foreach ( $tipi as $chiave => $dati ) : ?>
									<option value="<?php echo esc_attr( $chiave ); ?>" <?php selected( $chiave, $tipo ); ?>><?php echo esc_html( $dati['nome'] ); ?></option>
								<?php endforeach; ?>
							</select>
							<?php if ( $e_stringhe ) : ?>
								<label class="mee-lang-per-lettori" for="mee-lang-tabella-dominio"><?php esc_html_e( 'Plugin', 'mee-lang' ); ?></label>
								<select name="dominio" id="mee-lang-tabella-dominio" class="mee-lang-select" onchange="this.form.submit()">
									<option value=""><?php esc_html_e( 'All plugins and themes', 'mee-lang' ); ?></option>
									<?php foreach ( $domini_scelta as $d_codice => $d_quante ) : ?>
										<?php if ( '' !== (string) $d_codice ) : ?>
											<option value="<?php echo esc_attr( (string) $d_codice ); ?>" <?php selected( (string) $d_codice, $dominio_scelto ); ?>><?php echo esc_html( mee_lang_dominio_nome( (string) $d_codice ) . ' (' . (int) $d_quante . ')' ); ?></option>
										<?php endif; ?>
									<?php endforeach; ?>
								</select>
							<?php endif; ?>
						</form>
					</th>
					<?php foreach ( $attive as $colonna ) : ?>
						<th>
							<?php echo esc_html( function_exists( 'mee_lang_nome_tradotto' ) ? mee_lang_nome_tradotto( $colonna ) : strtoupper( $colonna ) ); ?>
							<?php echo ( ! $e_stringhe && $colonna === $sito_tabella ) ? '<span class="mee-lang-originale">*</span>' : ''; ?>
						</th>
					<?php endforeach; ?>
					<?php if ( ! $e_stringhe ) : ?>
						<th class="mee-lang-noindex-col"><input type="checkbox" id="mee-lang-noindex-tutte" /> <label for="mee-lang-noindex-tutte"><?php esc_html_e( 'Noindex', 'mee-lang' ); ?></label></th>
					<?php endif; ?>
				</tr>
			</thead>
			<tbody>
				<?php if ( $e_stringhe ) : ?>
					<?php if ( empty( $righe_stringhe ) ) : ?>
						<tr>
							<td colspan="<?php echo (int) ( count( $attive ) + 1 ); ?>">
								<p class="mee-lang-nota"><?php esc_html_e( 'No plugin or theme strings collected yet. Visit your translated pages: the missing ones are collected automatically.', 'mee-lang' ); ?></p>
							</td>
						</tr>
					<?php else : ?>
						<?php foreach ( $righe_stringhe as $riga_stringa ) : ?>
							<?php if ( $dominio_prec !== (string) $riga_stringa['dominio'] ) : ?>
								<?php $dominio_prec = (string) $riga_stringa['dominio']; ?>
								<tr class="mee-lang-sezione"><th colspan="<?php echo (int) ( count( $attive ) + 1 ); ?>"><?php echo esc_html( '' === $dominio_prec ? __( 'Other', 'mee-lang' ) : mee_lang_dominio_nome( $dominio_prec ) ); ?></th></tr>
							<?php endif; ?>
							<?php $hash_stringa = md5( (string) $riga_stringa['frase'] ); ?>
							<tr>
								<td>
									<strong><?php echo esc_html( (string) $riga_stringa['frase'] ); ?></strong>
									<?php if ( '' !== (string) $riga_stringa['dominio'] ) : ?>
										<br /><span class="mee-lang-nota"><?php echo esc_html( (string) $riga_stringa['dominio'] ); ?></span>
									<?php endif; ?>
									<br /><select form="mee-lang-frasi-stringhe" name="mee_lang_str_lingua[<?php echo esc_attr( $hash_stringa ); ?>]" class="mee-lang-select mee-lang-lingua-frase" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit();" title="<?php echo esc_attr( (string) $riga_stringa['fonte'] ); ?>">
										<?php foreach ( $attive as $opzione ) : ?>
											<option value="<?php echo esc_attr( $opzione ); ?>" <?php selected( $opzione, (string) $riga_stringa['lingua'] ); ?>><?php echo esc_html( function_exists( 'mee_lang_nome_tradotto' ) ? mee_lang_nome_tradotto( $opzione ) : strtoupper( $opzione ) ); ?></option>
										<?php endforeach; ?>
									</select>
								</td>
								<?php foreach ( $attive as $colonna ) : ?>
									<td>
										<?php if ( $colonna === (string) $riga_stringa['lingua'] ) : ?>
											<span class="mee-lang-punto mee-lang-punto-ok" title="<?php echo esc_attr__( 'original', 'mee-lang' ); ?>">&#9679;</span>
										<?php else : ?>
											<input type="text" class="regular-text" form="mee-lang-frasi-stringhe" name="mee_lang_str[<?php echo esc_attr( $hash_stringa ); ?>][<?php echo esc_attr( $colonna ); ?>]" value="<?php echo esc_attr( isset( $riga_stringa['traduzioni'][ $colonna ] ) ? (string) $riga_stringa['traduzioni'][ $colonna ] : '' ); ?>" <?php echo ! empty( $riga_stringa['dal_plugin'][ $colonna ] ) ? 'data-fonte="plugin" title="' . esc_attr__( 'from the plugin', 'mee-lang' ) . '"' : ''; ?> />
										<?php endif; ?>
									</td>
								<?php endforeach; ?>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				<?php else : ?>
				<?php foreach ( $pagine_base as $pagina ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $pagina->post_title ); ?></strong><?php if ( 'draft' === $pagina->post_status ) : ?> <span class="mee-lang-nota"><?php esc_html_e( 'draft', 'mee-lang' ); ?></span><?php endif; ?></td>
						<?php foreach ( $attive as $colonna ) : ?>
							<td>
								<?php
								if ( $colonna === $sito_tabella ) {
									echo '<span class="mee-lang-punto mee-lang-punto-ok" title="' . esc_attr__( 'original', 'mee-lang' ) . '">&#9679;</span>';
									continue;
								}
								$id_copia = (int) mee_lang_id_copia( (int) $pagina->ID, $colonna );
								if ( $id_copia > 0 ) {
									$link_copia = function_exists( 'get_edit_post_link' ) ? get_edit_post_link( $id_copia ) : '';
									/* [13/11/2026] Verde solo se il testo della copia e' davvero tradotto: se e' ancora quello della lingua base, il punto resta rosso e apre l'editor. */
									if ( function_exists( 'mee_lang_admin_mai_tradotta' ) && mee_lang_admin_mai_tradotta( $id_copia, (int) $pagina->ID ) ) {
										echo '<a class="mee-lang-punto mee-lang-punto-manca" href="' . esc_url( (string) $link_copia ) . '" title="' . esc_attr__( 'not translated: translate it now', 'mee-lang' ) . '">&mdash;</a>';
									} else {
										echo '<a class="mee-lang-punto mee-lang-punto-ok" href="' . esc_url( (string) $link_copia ) . '" title="' . esc_attr__( 'translated: open it', 'mee-lang' ) . '">&#10003;</a>';
									}
								} else {
									/* [12/11/2026] Ordine del titolare: il trattino rosso si clicca e
									   apre SUBITO l'editor per tradurre quella pagina in quella
									   lingua. Stessa strada del bottone Translate di una riga. Se la
									   funzione di scrittura manca si resta al trattino fermo. */
									if ( function_exists( 'mee_lang_crea_traduzione' ) ) {
										$mee_lang_nonce_copia = function_exists( 'wp_create_nonce' ) ? wp_create_nonce( 'mee_lang_traduci_copia' ) : '';
										echo '<form method="post" action="' . esc_url( $indirizzo ) . '" class="mee-lang-inline">';
										echo '<input type="hidden" name="action" value="mee_lang_traduci_copia" />';
										echo '<input type="hidden" name="mee_lang_post" value="' . (int) $pagina->ID . '" />';
										echo '<input type="hidden" name="mee_lang_tipo" value="' . esc_attr( $tipo ) . '" />';
										echo '<input type="hidden" name="mee_lang_da" value="' . esc_attr( $sito_tabella ) . '" />';
										echo '<input type="hidden" name="mee_lang_lingua" value="' . esc_attr( $colonna ) . '" />';
										if ( '' !== $mee_lang_nonce_copia ) {
											echo '<input type="hidden" name="_wpnonce" value="' . esc_attr( $mee_lang_nonce_copia ) . '" />';
										}
										/* [18/11/2026] un clic non crea copie senza conferma: con Annulla non si crea niente. */
										echo '<button type="submit" class="mee-lang-punto mee-lang-punto-manca" title="' . esc_attr__( 'not translated: translate it now', 'mee-lang' ) . '" onclick="return confirm(\'' . esc_js( __( 'Create the draft copy in this language? If you press Cancel nothing is created.', 'mee-lang' ) ) . '\');">&mdash;</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- onclick escapato con esc_js
										echo '</form>';
									} else {
										echo '<span class="mee-lang-punto mee-lang-punto-manca" title="' . esc_attr__( 'not translated', 'mee-lang' ) . '">&mdash;</span>';
									}
								}
								?>
							</td>
						<?php endforeach; ?>
						<?php if ( ! $e_stringhe ) : ?>
						<td class="mee-lang-noindex-col">
							<?php $mee_lang_noindex_on = function_exists( 'get_post_meta' ) && '1' === (string) get_post_meta( (int) $pagina->ID, 'mee_lang_noindex', true ); ?>
							<input type="checkbox" class="mee-lang-noindex" data-mee-lang-post="<?php echo (int) $pagina->ID; ?>" <?php echo $mee_lang_noindex_on ? 'checked="checked"' : ''; ?> />
						</td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
		<?php if ( ! $e_stringhe ) : ?>
			<?php $lingua_bozze = mee_lang_normalizza_codice( mee_lang_parametro_get( 'lingua_bozze' ) ); ?>
			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="mee-lang-scelte">
				<input type="hidden" name="page" value="<?php echo esc_attr( mee_lang_slug_pannello() ); ?>" />
				<input type="hidden" name="scheda" value="traduci" />
				<input type="hidden" name="cosa" value="<?php echo esc_attr( $tipo ); ?>" />
				<label>
					<input type="checkbox" name="bozze" value="1" <?php checked( $mostra_bozze ); ?> onchange="this.form.submit()" />
					<?php esc_html_e( 'Show drafts', 'mee-lang' ); ?>
				</label>
				<?php if ( $mostra_bozze ) : ?>
					<label class="mee-lang-per-lettori" for="mee-lang-bozze-lingua"><?php esc_html_e( 'Language', 'mee-lang' ); ?></label>
					<select name="lingua_bozze" id="mee-lang-bozze-lingua" class="mee-lang-select" onchange="this.form.submit()">
						<option value=""><?php esc_html_e( 'All languages', 'mee-lang' ); ?></option>
						<?php foreach ( mee_lang_lingue_attive() as $cod_bozze ) : ?>
							<?php if ( $cod_bozze !== mee_lang_sito() ) : ?>
								<option value="<?php echo esc_attr( $cod_bozze ); ?>" <?php selected( $cod_bozze, $lingua_bozze ); ?>><?php echo esc_html( mee_lang_nome_tradotto( $cod_bozze ) ); ?></option>
							<?php endif; ?>
						<?php endforeach; ?>
					</select>
				<?php endif; ?>
			</form>
			<?php
			if ( $mostra_bozze && function_exists( 'mee_lang_bozze_tabelle' ) ) {
				mee_lang_bozze_tabelle( $tipo, $lingua_bozze );
			}
			?>
		<?php endif; ?>
		<p class="mee-lang-nota"><?php esc_html_e( '* original', 'mee-lang' ); ?></p>
		<?php if ( $e_stringhe ) : ?>
			<?php if ( function_exists( 'mee_lang_traduci_testo' ) ) : ?>
				<form id="mee-lang-frasi-ai" method="post" action="<?php echo esc_url( $indirizzo ); ?>">
					<input type="hidden" name="action" value="mee_lang_stringhe_ai" />
					<input type="hidden" name="mee_lang_lingua" value="<?php echo esc_attr( $a ); ?>" />
					<input type="hidden" name="stringhe_da" value="<?php echo (int) $stringhe_da; ?>" />
					<?php wp_nonce_field( 'mee_lang_stringhe_ai' ); ?>
				</form>
			<?php endif; ?>
			<p>
				<button type="submit" form="mee-lang-frasi-stringhe" class="button button-primary mee-lang-bottone"><?php esc_html_e( 'Save', 'mee-lang' ); ?></button>
				<?php if ( function_exists( 'mee_lang_traduci_testo' ) ) : ?>
					<button type="submit" form="mee-lang-frasi-ai" class="button mee-lang-bottone"><?php esc_html_e( 'Translate with AI', 'mee-lang' ); ?></button>
				<?php endif; ?>
			</p>
			<?php
			$totale_stringhe = function_exists( 'mee_lang_frasi_per_dominio' ) ? count( mee_lang_frasi_per_dominio( $attive, $dominio_scelto ) ) : 0;
			$base_stringhe   = add_query_arg(
				array(
					'page'   => mee_lang_slug_pannello(),
					'scheda' => 'traduci',
					'cosa'   => 'strings',
					'a'      => $a,
					'dominio' => $dominio_scelto,
				),
				admin_url( 'admin.php' )
			);
			if ( $stringhe_da > 0 || ( $stringhe_da + 150 ) < $totale_stringhe ) :
				?>
				<p class="mee-lang-nota">
					<?php if ( $stringhe_da > 0 ) : ?>
						<a class="button" href="<?php echo esc_url( add_query_arg( 'stringhe_da', max( 0, $stringhe_da - 150 ), $base_stringhe ) ); ?>"><?php esc_html_e( 'Previous', 'mee-lang' ); ?></a>
					<?php endif; ?>
					<?php if ( ( $stringhe_da + 150 ) < $totale_stringhe ) : ?>
						<a class="button" href="<?php echo esc_url( add_query_arg( 'stringhe_da', $stringhe_da + 150, $base_stringhe ) ); ?>"><?php esc_html_e( 'Next', 'mee-lang' ); ?></a>
					<?php endif; ?>
				</p>
			<?php endif; ?>
		<?php endif; ?>
	<?php endif; ?>

	<?php if ( ! $e_stringhe ) : ?>
	<h2 class="mee-lang-titolo"><?php esc_html_e( 'Your content', 'mee-lang' ); ?><?php if ( function_exists( 'mee_lang_aiuto' ) ) { mee_lang_aiuto( 'traduci' ); } ?></h2>

	<?php if ( empty( $contenuti ) ) : ?>
		<p class="mee-lang-nota"><?php esc_html_e( 'There\'s nothing to translate here.', 'mee-lang' ); ?></p>
	<?php else : ?>
		<p>
			<label class="mee-lang-per-lettori" for="mee-lang-cerca"><?php esc_html_e( 'Search your content', 'mee-lang' ); ?></label>
			<input type="search" id="mee-lang-cerca" class="mee-lang-cerca"
				placeholder="<?php echo esc_attr__( 'Search by title...', 'mee-lang' ); ?>" />
		</p>
		<ul class="mee-lang-contenuti" id="mee-lang-contenuti">
			<?php foreach ( $contenuti as $contenuto ) : ?>
				<?php
				$id     = isset( $contenuto->ID ) ? (int) $contenuto->ID : 0;
				$titolo = isset( $contenuto->post_title ) ? (string) $contenuto->post_title : '';
				$stato  = mee_lang_stato_della_copia( $id, $a );
				$copia  = mee_lang_id_copia( $id, $a );
				?>
				<li class="mee-lang-riga mee-lang-riga-<?php echo esc_attr( $stato ); ?>" data-mee-lang-titolo="<?php echo esc_attr( $titolo ); ?>">
					<span class="mee-lang-nome"><?php echo esc_html( '' === $titolo ? __( '(no title)', 'mee-lang' ) : $titolo ); ?></span>
					<span class="mee-lang-stato">
					<?php if ( 'da_aggiornare' === $stato ) : ?>
						<span class="mee-lang-pill mee-lang-pill-aggiornare">&#8226; <?php esc_html_e( 'to update', 'mee-lang' ); ?></span>
						<?php if ( $copia > 0 && function_exists( 'mee_lang_aggiorna_struttura' ) ) : ?>
							<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-inline">
								<input type="hidden" name="action" value="mee_lang_aggiorna" />
								<input type="hidden" name="mee_lang_post" value="<?php echo (int) $copia; ?>" />
								<input type="hidden" name="mee_lang_lingua" value="<?php echo esc_attr( $a ); ?>" />
								<input type="hidden" name="mee_lang_tipo" value="<?php echo esc_attr( $tipo ); ?>" />
								<input type="hidden" name="mee_lang_da" value="<?php echo esc_attr( $da ); ?>" />
								<?php wp_nonce_field( 'mee_lang_aggiorna' ); ?>
								<button type="submit" class="button mee-lang-bottone"><?php esc_html_e( 'Update photos and layout', 'mee-lang' ); ?></button>
							</form>
						<?php endif; ?>
						<?php if ( $copia > 0 && function_exists( 'mee_lang_rifai_copia' ) ) : ?>
							<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-inline">
								<input type="hidden" name="action" value="mee_lang_rifai" />
								<input type="hidden" name="mee_lang_post" value="<?php echo (int) $copia; ?>" />
								<input type="hidden" name="mee_lang_lingua" value="<?php echo esc_attr( $a ); ?>" />
								<input type="hidden" name="mee_lang_tipo" value="<?php echo esc_attr( $tipo ); ?>" />
								<input type="hidden" name="mee_lang_da" value="<?php echo esc_attr( $da ); ?>" />
								<?php wp_nonce_field( 'mee_lang_rifai' ); ?>
								<button type="submit"
									class="button mee-lang-bottone mee-lang-bottone-rifai"
									data-mee-lang-conferma="<?php echo esc_attr__( 'Redo this page from scratch? The translation you wrote by hand will be lost: the title and text revert to those of the base language.', 'mee-lang' ); ?>">
									<?php esc_html_e( 'Redo from scratch', 'mee-lang' ); ?>
								</button>
							</form>
						<?php endif; ?>
					<?php elseif ( 'ok' === $stato ) : ?>
						<span class="mee-lang-pill mee-lang-pill-ok">&#10003; <?php esc_html_e( 'updated', 'mee-lang' ); ?></span>
						<?php if ( $copia > 0 && function_exists( 'mee_lang_editor_url' ) ) : ?>
							<a class="button mee-lang-bottone" href="<?php echo esc_url( mee_lang_editor_url( $id, $a, $da ) ); ?>"><?php esc_html_e( 'Write it yourself', 'mee-lang' ); ?></a>
						<?php endif; ?>
					<?php elseif ( function_exists( 'mee_lang_crea_traduzione' ) ) : ?>
						<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-inline">
							<input type="hidden" name="action" value="mee_lang_traduci_copia" />
							<input type="hidden" name="mee_lang_azione" value="uno" />
							<input type="hidden" name="mee_lang_post" value="<?php echo (int) $id; ?>" />
							<input type="hidden" name="mee_lang_lingua" value="<?php echo esc_attr( $a ); ?>" />
							<input type="hidden" name="mee_lang_tipo" value="<?php echo esc_attr( $tipo ); ?>" />
							<input type="hidden" name="mee_lang_da" value="<?php echo esc_attr( $da ); ?>" />
							<?php wp_nonce_field( 'mee_lang_traduci_copia' ); ?>
							<button type="submit" class="button mee-lang-bottone"><?php esc_html_e( 'Translate', 'mee-lang' ); ?></button>
						</form>
					<?php else : ?>
						<span class="mee-lang-pill mee-lang-pill-manca"><?php esc_html_e( 'to translate', 'mee-lang' ); ?></span>
					<?php endif; ?>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="mee-lang-nota" id="mee-lang-nessuno" style="display:none;"><?php esc_html_e( 'Nothing found.', 'mee-lang' ); ?></p>
		<?php if ( count( $contenuti ) >= mee_lang_limite_elenco() ) : ?>
			<p class="mee-lang-nota">
				<?php
				printf(
					/* translators: %d: quanti contenuti si mostrano in una volta. */
					esc_html__( 'We show %d at a time: translate these to see the rest.', 'mee-lang' ),
					(int) mee_lang_limite_elenco()
				);
				?>
			</p>
		<?php endif; ?>
	<?php endif; ?>
	<?php endif; ?>
	<?php
}

/* -------------------------------------------------------------------------
 * Scheda "SEO"
 *
 * La faccia del motore (seo.php). Qui il cliente scrive a mano, o rilegge e
 * corregge, il titolo SEO, la descrizione e l'alt delle foto per ogni lingua.
 * Il titolare l'ha chiesto cosi': "deve essere facile da controllare, anche
 * l'anziano lo deve poter leggere e migliorare in modo semplice". Per questo
 * ogni riga e' una scheda con le pastiglie delle lingue e i campi si aprono
 * sotto la riga, non in una tabella fitta.
 *
 * Il motore lo sta scrivendo lo scrittore A: OGNI chiamata alle sue funzioni
 * passa dal function_exists(), e se non ci sono ancora la scheda si vede lo
 * stesso con i campi vuoti e disabilitati. Mai un errore fatale in faccia al
 * cliente.
 * ---------------------------------------------------------------------- */

/**
 * I limiti consigliati per i testi, presi dal motore (seo.php).
 *
 * I numeri (60/160/125) NON si scrivono qui: vivono in
 * mee_lang_seo_consigli() e cambiano da li'. Se il motore non c'e' ancora
 * torniamo un elenco vuoto: senza limite non si disegna nessun contatore e i
 * campi restano spenti (e' il ripiego).
 */
function mee_lang_seo_limiti() {
	if ( ! function_exists( 'mee_lang_seo_consigli' ) ) {
		return array();
	}
	$consigli = mee_lang_seo_consigli();
	if ( ! is_array( $consigli ) ) {
		return array();
	}

	$limiti = array();
	foreach ( array( 'titolo', 'descrizione', 'alt' ) as $chiave ) {
		$limiti[ $chiave ] = isset( $consigli[ $chiave ] ) ? max( 0, (int) $consigli[ $chiave ] ) : 0;
	}
	return $limiti;
}

/**
 * Il motore SEO c'e'? Basta la funzione che elenca le pages: se non c'e',
 * la scheda mostra i campi vuoti e disabilitati invece di morire.
 */
function mee_lang_seo_motore_c_e() {
	return function_exists( 'mee_lang_seo_righe' ) && function_exists( 'mee_lang_seo_leggi' ) && function_exists( 'mee_lang_seo_salva' );
}

/**
 * Quanti contenuti si elencano nella scheda SEO in una volta. E' lo stesso
 * tetto di sicurezza della scheda Translate: senza, un sito con mille pages
 * disegnerebbe mille righe.
 */
function mee_lang_limite_seo() {
	return max( 1, (int) apply_filters( 'mee_lang_limite_seo', 50 ) );
}

/**
 * Quanti caratteri ha un testo. Le lettere accentate contano una volta sola.
 */
function mee_lang_seo_lunghezza( $testo ) {
	$testo = (string) $testo;
	return function_exists( 'mb_strlen' ) ? (int) mb_strlen( $testo ) : (int) strlen( $testo );
}

/**
 * Il colore del contatore: verde fino al consiglio, giallo quando si passa,
 * rosso quando si passa di molto (una volta e mezza il consiglio).
 *
 * La stessa regola sta nel JavaScript (assets/js/pannello.js): se cambia qui
 * cambia li', altrimenti il colore al primo caricamento e quello mentre si
 * scrive sarebbero diversi.
 */
function mee_lang_seo_classe_contatore( $lunghezza, $limite ) {
	$lunghezza = (int) $lunghezza;
	$limite    = (int) $limite;
	if ( $limite <= 0 || $lunghezza <= $limite ) {
		return 'mee-lang-contatore-ok';
	}
	if ( $lunghezza > (int) floor( $limite * 1.5 ) ) {
		return 'mee-lang-contatore-troppo';
	}
	return 'mee-lang-contatore-lungo';
}

/**
 * Il numerino dei caratteri accanto a un campo: "42/60".
 *
 * Il limite arriva SEMPRE da mee_lang_seo_consigli() (vedi
 * mee_lang_seo_limiti): qui non si scrive nessun numero a mano.
 */
function mee_lang_seo_contatore( $nome, $valore, $limite ) {
	$limite = (int) $limite;
	if ( $limite <= 0 ) {
		return '';
	}
	$lunghezza = mee_lang_seo_lunghezza( $valore );
	return '<span class="mee-lang-contatore ' . esc_attr( mee_lang_seo_classe_contatore( $lunghezza, $limite ) ) . '"'
		. ' data-mee-lang-contatore-numero="' . esc_attr( $nome ) . '">'
		. esc_html( $lunghezza . '/' . $limite )
		. '</span>';
}

/**
 * Gli attributi che dicono al JavaScript quale campo contare e con quale
 * limite. Senza limite (motore assente) non si mette niente: il campo e'
 * spento, il contatore non serve.
 */
function mee_lang_seo_attributi_contatore( $nome, $limite ) {
	$limite = (int) $limite;
	if ( $limite <= 0 ) {
		return '';
	}
	return ' data-mee-lang-contatore="' . esc_attr( $nome ) . '" data-mee-lang-limite="' . esc_attr( (string) $limite ) . '"';
}

/**
 * Le pastiglie di stato di una riga: una per lingua attiva, verde "fatto"
 * quando titolo e descrizione ci sono tutti e due, gialla "da fare" quando
 * manca qualcosa. Piccole, con la sigla della lingua (IT, DE).
 */
function mee_lang_seo_pastiglie( $lingue ) {
	if ( ! is_array( $lingue ) ) {
		return;
	}
	foreach ( $lingue as $codice => $dati ) {
		$completo = is_array( $dati ) && ! empty( $dati['completo'] );
		$classe   = $completo ? 'mee-lang-pill-ok' : 'mee-lang-pill-aggiornare';
		/* [8/11/2026] "EN da fare" non diceva niente. Adesso dice cosa manca:
		   "EN da scrivere" oppure "EN pronto". */
		$parola   = $completo ? __('ready', 'mee-lang') : __('to write', 'mee-lang');
		echo '<span class="mee-lang-pill ' . esc_attr( $classe ) . '">';
		echo esc_html( mee_lang_sigla( $codice ) . ': ' . $parola );
		echo '</span>';
	}
}

/**
 * Le immagini attaccate a una page: le foto che il cliente vede dentro.
 *
 * Si usa get_attached_media di WordPress: niente query scritte a mano e niente
 * suppress_filters (e' un errore che il Plugin Check segnala).
 */
function mee_lang_seo_immagini( $post_id ) {
	$post_id = (int) $post_id;
	if ( $post_id <= 0 || ! function_exists( 'get_attached_media' ) ) {
		return array();
	}
	$immagini = get_attached_media( 'image', $post_id );
	return is_array( $immagini ) ? $immagini : array();
}

/**
 * L'alt di una foto in una lingua, se il motore c'e'; stringa vuota se no.
 */
function mee_lang_seo_alt_di( $attachment_id, $lingua ) {
	if ( ! function_exists( 'mee_lang_alt_immagine' ) ) {
		return '';
	}
	return (string) mee_lang_alt_immagine( (int) $attachment_id, $lingua );
}

/**
 * Quando sono stati salvati i testi SEO di una page, gia' scritto in modo
 * leggibile ("08/10/2026 14:30"). Stringa vuota se non c'e' o se il motore non
 * c'e'.
 */
function mee_lang_seo_quando( $post_id ) {
	if ( ! function_exists( 'mee_lang_seo_ultimo_salvataggio' ) ) {
		return '';
	}
	$quando = mee_lang_seo_ultimo_salvataggio( (int) $post_id );
	if ( ! is_string( $quando ) || '' === $quando ) {
		return '';
	}
	if ( function_exists( 'mysql2date' ) ) {
		return (string) mysql2date( 'd/m/Y H:i', $quando );
	}
	return $quando;
}

/**
 * Il ripiego: il motore SEO non c'e' (seo.php non e' ancora arrivato).
 *
 * La scheda si vede lo stesso, con i campi vuoti e spenti e una riga in
 * grigio che lo dice. Nessuno muore, e quando il motore arriva i campi si
 * accendono da soli.
 */
function mee_lang_seo_ripiego() {
	echo '<div class="mee-lang-seo-pannello">';
	echo '<p class="mee-lang-nota mee-lang-seo-manca">' . esc_html__( 'The SEO engine is not installed yet.', 'mee-lang' ) . '</p>';
	echo '<p class="mee-lang-seo-campo">';
	echo '<label class="mee-lang-etichetta" for="mee-lang-seo-titolo-finto">' . esc_html__( 'SEO title', 'mee-lang' ) . '</label>';
	echo '<input type="text" class="mee-lang-seo-testo" id="mee-lang-seo-titolo-finto" value="" disabled="disabled" />';
	echo '</p>';
	echo '<p class="mee-lang-seo-campo">';
	echo '<label class="mee-lang-etichetta" for="mee-lang-seo-descrizione-finta">' . esc_html__( 'Description', 'mee-lang' ) . '</label>';
	echo '<textarea class="mee-lang-seo-testo" id="mee-lang-seo-descrizione-finta" rows="4" disabled="disabled"></textarea>';
	echo '</p>';
	echo '<p class="mee-lang-seo-azione">';
	echo '<button type="button" class="button button-primary mee-lang-bottone mee-lang-bottone-grande mee-lang-cta" disabled="disabled">' . esc_html__( 'Save the texts', 'mee-lang' ) . '</button>';
	echo '</p>';
	echo '</div>';
}

/**
 * Il pannello che si apre sotto la riga: titolo SEO, descrizione e alt delle
 * foto della page aperta, nella lingua scelta in cima.
 */
function mee_lang_seo_pannello( $post_id, $lingua, $tipo, $limiti ) {
	$post_id = (int) $post_id;
	$limiti  = is_array( $limiti ) ? $limiti : array();

	$limite_titolo = isset( $limiti['titolo'] ) ? (int) $limiti['titolo'] : 0;
	$limite_descr  = isset( $limiti['descrizione'] ) ? (int) $limiti['descrizione'] : 0;
	$limite_alt    = isset( $limiti['alt'] ) ? (int) $limiti['alt'] : 0;

	$testi = array(
		'titolo'      => '',
		'descrizione' => '',
	);
	if ( function_exists( 'mee_lang_seo_leggi' ) ) {
		$letti = mee_lang_seo_leggi( $post_id, $lingua );
		if ( is_array( $letti ) ) {
			$testi['titolo']      = isset( $letti['titolo'] ) ? (string) $letti['titolo'] : '';
			$testi['descrizione'] = isset( $letti['descrizione'] ) ? (string) $letti['descrizione'] : '';
		}
	}

	$indirizzo = admin_url( 'admin-post.php' );
	$quando    = mee_lang_seo_quando( $post_id );
	$id_titolo = 'mee-lang-seo-titolo-' . $post_id;
	$id_descr  = 'mee-lang-seo-descrizione-' . $post_id;
	?>
	<div class="mee-lang-seo-pannello">
		<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-seo-modulo">
			<input type="hidden" name="action" value="mee_lang_salva_seo" />
			<?php wp_nonce_field( 'mee_lang_salva_seo' ); ?>
			<input type="hidden" name="mee_lang_post" value="<?php echo (int) $post_id; ?>" />
			<input type="hidden" name="mee_lang_lingua" value="<?php echo esc_attr( $lingua ); ?>" />
			<input type="hidden" name="mee_lang_cosa" value="<?php echo esc_attr( $tipo ); ?>" />
			<input type="hidden" name="mee_lang_a" value="<?php echo esc_attr( $lingua ); ?>" />

			<p class="mee-lang-seo-campo">
				<label class="mee-lang-etichetta" for="<?php echo esc_attr( $id_titolo ); ?>"><?php esc_html_e( 'SEO title', 'mee-lang' ); ?></label>
				<input type="text" class="mee-lang-seo-testo" id="<?php echo esc_attr( $id_titolo ); ?>" name="mee_lang_seo_titolo"
					value="<?php echo esc_attr( $testi['titolo'] ); ?>"<?php echo wp_kses_post( mee_lang_seo_attributi_contatore( 'titolo', $limite_titolo ) ); ?>
				<?php echo wp_kses_post( mee_lang_seo_contatore( 'titolo', $testi['titolo'], $limite_titolo ) ); ?>
			</p>

			<p class="mee-lang-seo-campo">
				<label class="mee-lang-etichetta" for="<?php echo esc_attr( $id_descr ); ?>"><?php esc_html_e( 'Description', 'mee-lang' ); ?></label>
				<textarea class="mee-lang-seo-testo" id="<?php echo esc_attr( $id_descr ); ?>" name="mee_lang_seo_descrizione" rows="4"<?php echo wp_kses_post( mee_lang_seo_attributi_contatore( 'descrizione', $limite_descr ) ); ?>><?php echo esc_textarea( $testi['descrizione'] ); ?></textarea>
				<?php echo wp_kses_post( mee_lang_seo_contatore( 'descrizione', $testi['descrizione'], $limite_descr ) ); ?>
			</p>

			<p class="mee-lang-seo-azione">
				<button type="submit" class="button button-primary mee-lang-bottone mee-lang-bottone-grande mee-lang-cta">
					<?php esc_html_e( 'Save the texts', 'mee-lang' ); ?>
				</button>
				<?php if ( '' !== $quando ) : ?>
					<span class="mee-lang-nota">
						<?php
						printf(
							/* translators: %s: data e ora dell'ultimo salvataggio. */
							esc_html__( 'Last saved: %s', 'mee-lang' ),
							esc_html( $quando )
						);
						?>
					</span>
				<?php endif; ?>
			</p>
		</form>

		<?php
		$immagini = mee_lang_seo_immagini( $post_id );
		?>
		<h3 class="mee-lang-titolo mee-lang-seo-sottotitolo"><?php esc_html_e( 'Photos on this page', 'mee-lang' ); ?></h3>
		<?php if ( empty( $immagini ) ) : ?>
			<p class="mee-lang-nota"><?php esc_html_e( 'This page has no photos.', 'mee-lang' ); ?></p>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-seo-modulo">
				<input type="hidden" name="action" value="mee_lang_salva_alt" />
				<?php wp_nonce_field( 'mee_lang_salva_alt' ); ?>
				<input type="hidden" name="mee_lang_post" value="<?php echo (int) $post_id; ?>" />
				<input type="hidden" name="mee_lang_lingua" value="<?php echo esc_attr( $lingua ); ?>" />
				<input type="hidden" name="mee_lang_cosa" value="<?php echo esc_attr( $tipo ); ?>" />
				<input type="hidden" name="mee_lang_a" value="<?php echo esc_attr( $lingua ); ?>" />

				<?php foreach ( $immagini as $immagine ) : ?>
					<?php
					$attachment_id = isset( $immagine->ID ) ? (int) $immagine->ID : 0;
					if ( $attachment_id <= 0 ) {
						continue;
					}
					?>
					<div class="mee-lang-seo-immagine">
						<p class="mee-lang-seo-anteprima">
							<?php
							if ( function_exists( 'wp_get_attachment_image' ) ) {
								echo wp_get_attachment_image( $attachment_id, array( 64, 64 ), true, array( 'class' => 'mee-lang-seo-mini', 'alt' => '' ) );
							}
							?>
						</p>
						<?php foreach ( mee_lang_lingue_attive() as $codice ) : ?>
							<?php
							$nome_campo = 'alt-' . $attachment_id . '-' . $codice;
							$id_campo   = 'mee-lang-' . $nome_campo;
							$alt        = mee_lang_seo_alt_di( $attachment_id, $codice );
							?>
							<p class="mee-lang-seo-campo">
								<label class="mee-lang-etichetta" for="<?php echo esc_attr( $id_campo ); ?>"><?php echo esc_html( mee_lang_nome_tradotto( $codice ) ); ?></label>
								<textarea class="mee-lang-seo-testo" id="<?php echo esc_attr( $id_campo ); ?>" rows="1"
									name="mee_lang_alt[<?php echo (int) $attachment_id; ?>][<?php echo esc_attr( $codice ); ?>]"<?php echo wp_kses_post( mee_lang_seo_attributi_contatore( $nome_campo, $limite_alt ) ); ?>><?php echo esc_textarea( $alt ); ?></textarea>
								<?php echo wp_kses_post( mee_lang_seo_contatore( $nome_campo, $alt, $limite_alt ) ); ?>
							</p>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>

				<p class="mee-lang-seo-azione">
					<button type="submit" class="button button-primary mee-lang-bottone mee-lang-bottone-grande mee-lang-cta">
						<?php esc_html_e( 'Save the alt texts', 'mee-lang' ); ?>
					</button>
				</p>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * La scheda "SEO": cosa e lingua, elenco dei contenuti con le pastiglie, e il
 * pannello che si apre sotto la riga con titolo, descrizione e alt delle foto.
 *
 * Si legge SOLO qui: fuori da questa scheda non si fa nessuna query in piu'.
 */
function mee_lang_vista_seo() {
	$motore = mee_lang_seo_motore_c_e();
	$limiti = mee_lang_seo_limiti();
	$attive = mee_lang_lingue_attive();
	$sito   = mee_lang_sito();
	$tipi   = mee_lang_tipi_contenuto();

	$tipo = mee_lang_tipo_contenuto_valido( mee_lang_parametro_get( 'cosa' ) );
	$a    = mee_lang_lingua_valida( mee_lang_parametro_get( 'a' ), $sito );

	/* Quale riga e' aperta: l'ID arriva dall'indirizzo e non e' un permesso,
	   dice solo cosa disegnare. */
	$apri = abs( (int) mee_lang_parametro_get( 'apri' ) );

	$righe = array();
	if ( $motore ) {
		$elenco = mee_lang_seo_righe( $tipo, mee_lang_limite_seo() );
		$righe  = is_array( $elenco ) ? $elenco : array();
	}

	$base = add_query_arg(
		array(
			'page'   => mee_lang_slug_pannello(),
			'scheda' => 'seo',
			'cosa'   => $tipo,
			'a'      => $a,
		),
		admin_url( 'admin.php' )
	);
	?>
	<p class="mee-lang-spiega">
		<?php esc_html_e( 'Here you write the title and description that Google shows, and the alt text of the photos, language by language. The alt text is the description of an image for people who cannot see it: screen readers read it aloud, and it shows up if the image fails to load. They\'re written by hand: what you write stays yours.', 'mee-lang' ); ?>
		<?php if ( function_exists( 'mee_lang_aiuto' ) ) { mee_lang_aiuto( 'seo' ); } ?>
	</p>

	<?php
	/* [12/11/2026] Le pagine con H1 sbagliato (zero o piu' di uno): si vede
	   subito e si apre l'editor col clic. Solo in WordPress vero. */
	if ( function_exists( 'mee_lang_seo_h1_problemi' ) && function_exists( 'get_posts' ) && function_exists( 'get_post_field' ) && function_exists( 'get_edit_post_link' ) ) {
		$mee_lang_h1_problemi = mee_lang_seo_h1_problemi( '', mee_lang_limite_seo() );
		if ( ! empty( $mee_lang_h1_problemi ) ) {
			echo '<div class="notice notice-warning inline">';
			echo '<p><strong>' . esc_html__( 'Possible double H1', 'mee-lang' ) . '</strong> <small>' . esc_html__( 'the title is already the H1: another H1 in the text makes two', 'mee-lang' ) . '</small></p><ul>';
			foreach ( $mee_lang_h1_problemi as $mee_lang_p_h1 ) {
				$mee_lang_link_h1 = get_edit_post_link( (int) $mee_lang_p_h1['id'] );
				$mee_lang_tipo_h1 = isset( $mee_lang_p_h1['tipo'], $tipi[ $mee_lang_p_h1['tipo'] ]['nome'] ) ? (string) $tipi[ $mee_lang_p_h1['tipo'] ]['nome'] : ( isset( $mee_lang_p_h1['tipo'] ) ? (string) $mee_lang_p_h1['tipo'] : '' );
				$mee_lang_lingua_h1 = isset( $mee_lang_p_h1['lingua'] ) ? strtoupper( (string) $mee_lang_p_h1['lingua'] ) : '';
				$mee_lang_quante_h1 = sprintf( /* translators: %d: quanti H1. */ __( '%d H1', 'mee-lang' ), (int) $mee_lang_p_h1['quanti'] );
				$mee_lang_parti_h1 = array( $mee_lang_tipo_h1, $mee_lang_quante_h1 );
				if ( '' !== $mee_lang_lingua_h1 ) {
					$mee_lang_parti_h1[] = $mee_lang_lingua_h1;
				}
				// Aggiungi i testi degli H1 trovati, accorciati a 80 caratteri
				$testi_h1 = isset( $mee_lang_p_h1['h1_testi'] ) ? (array) $mee_lang_p_h1['h1_testi'] : array();
				if ( ! empty( $testi_h1 ) ) {
					$testi_accorciati = array();
					foreach ( $testi_h1 as $t ) {
						$t = trim( strip_tags( $t ) );
						if ( '' !== $t ) {
							$testi_accorciati[] = wp_trim_words( $t, 10, '...' );
						}
					}
					if ( ! empty( $testi_accorciati ) ) {
						$mee_lang_parti_h1[] = esc_html__( 'Texts', 'mee-lang' ) . ': "' . esc_html( implode( '", "', $testi_accorciati ) ) . '"';
					}
				}
				echo '<li><a href="' . esc_url( (string) $mee_lang_link_h1 ) . '">' . esc_html( (string) $mee_lang_p_h1['titolo'] ) . '</a>: ' . esc_html( implode( ', ', $mee_lang_parti_h1 ) ) . '</li>';
			}
			echo '</ul></div>';
		}
	}
	?>

	<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="mee-lang-scelte mee-lang-seo-scelte">
		<input type="hidden" name="page" value="<?php echo esc_attr( mee_lang_slug_pannello() ); ?>" />
		<input type="hidden" name="scheda" value="seo" />
		<p class="mee-lang-scelta">
			<label class="mee-lang-etichetta" for="mee-lang-seo-cosa"><?php esc_html_e( 'What', 'mee-lang' ); ?></label>
			<select name="cosa" id="mee-lang-seo-cosa" class="mee-lang-select" onchange="this.form.submit()">
				<?php foreach ( $tipi as $chiave => $dati ) : ?>
					<option value="<?php echo esc_attr( $chiave ); ?>" <?php selected( $chiave, $tipo ); ?>><?php echo esc_html( $dati['nome'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p class="mee-lang-scelta">
			<label class="mee-lang-etichetta" for="mee-lang-seo-lingua"><?php esc_html_e( 'Language', 'mee-lang' ); ?></label>
			<select name="a" id="mee-lang-seo-lingua" class="mee-lang-select" onchange="this.form.submit()">
				<?php foreach ( $attive as $codice ) : ?>
					<option value="<?php echo esc_attr( $codice ); ?>" <?php selected( $codice, $a ); ?>><?php echo esc_html( mee_lang_nome_tradotto( $codice ) ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
	</form>

	<?php if ( ! $motore ) : ?>
		<?php mee_lang_seo_ripiego(); ?>
		<?php return; ?>
	<?php endif; ?>

	<?php if ( empty( $righe ) ) : ?>
		<p class="mee-lang-nota"><?php esc_html_e( 'There\'s nothing to check here.', 'mee-lang' ); ?></p>
		<?php return; ?>
	<?php endif; ?>

	<p>
		<label class="mee-lang-per-lettori" for="mee-lang-cerca-seo"><?php esc_html_e( 'Search your content', 'mee-lang' ); ?></label>
		<input type="search" id="mee-lang-cerca-seo" class="mee-lang-cerca"
			data-mee-lang-filtro="mee-lang-seo-elenco" data-mee-lang-vuoto="mee-lang-seo-nessuno"
			placeholder="<?php echo esc_attr__( 'Search by title...', 'mee-lang' ); ?>" />
	</p>

	<ul class="mee-lang-contenuti mee-lang-seo-elenco" id="mee-lang-seo-elenco">
		<?php foreach ( $righe as $riga ) : ?>
			<?php
			$id      = isset( $riga['id'] ) ? (int) $riga['id'] : 0;
			if ( $id <= 0 ) {
				continue;
			}
			$titolo  = isset( $riga['titolo'] ) ? (string) $riga['titolo'] : '';
			$lingue  = isset( $riga['lingue'] ) && is_array( $riga['lingue'] ) ? $riga['lingue'] : array();
			$aperta  = ( $apri === $id );
			$link    = $aperta ? $base : add_query_arg( 'apri', $id, $base );
			$classe  = 'mee-lang-riga mee-lang-seo-riga' . ( $aperta ? ' mee-lang-seo-riga-aperta' : '' );
			?>
			<li class="<?php echo esc_attr( $classe ); ?>" data-mee-lang-post="<?php echo (int) $id; ?>" data-mee-lang-titolo="<?php echo esc_attr( $titolo ); ?>">
				<a class="mee-lang-seo-apri" href="<?php echo esc_url( $link ); ?>">
					<span class="mee-lang-nome"><?php echo esc_html( '' === $titolo ? __( '(no title)', 'mee-lang' ) : $titolo ); ?></span>
					<span class="mee-lang-stato">
						<?php
						/* [8/11/2026] Ordine del titolare: si sceglie la lingua sopra e
						   sotto si vede quello che manca IN QUELLA lingua. Prima
						   comparivano tutte le lingue insieme e non si capiva
						   cosa fare. */
						$lingue_della_scelta = array();
						if ( isset( $lingue[ $a ] ) ) {
							$lingue_della_scelta[ $a ] = $lingue[ $a ];
						}
						mee_lang_seo_pastiglie( $lingue_della_scelta );
						?>
						<span class="mee-lang-pill mee-lang-pill-base"><?php echo esc_html( $aperta ? __( 'Close', 'mee-lang' ) : __( 'Open', 'mee-lang' ) ); ?></span>
					</span>
				</a>
				<?php if ( $aperta ) : ?>
					<?php mee_lang_seo_pannello( $id, $a, $tipo, $limiti ); ?>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
	<p class="mee-lang-nota" id="mee-lang-seo-nessuno" style="display:none;"><?php esc_html_e( 'Nothing found.', 'mee-lang' ); ?></p>
	<?php
}

/* -------------------------------------------------------------------------
 * Scheda "Impostazioni"
 * ---------------------------------------------------------------------- */

/**
 * I servizi di traduzione che si possono scegliere, in italiano semplice.
 *
 * ATTENZIONE: l'elenco VERO dei fornitori e' `mee_lang_fornitori()`, che sta in
 * traduttore.php e dice anche chi vuole la chiave, chi vuole il modello e a che
 * indirizzo si chiama. Questa funzione resta per le prove e per chi chiama
 * `mee_lang_servizio_scelto()` da fuori: e' la stessa cosa vista dal lato del
 * pannello, senza i dettagli tecnici.
 */
function mee_lang_servizi_traduzione() {
	return array(
		'manuale'    => __( 'By hand (free, you decide)', 'mee-lang' ),
		'groq'       => 'Groq',
		'openrouter' => 'OpenRouter',
		'openai'     => 'OpenAI',
		'deepl'      => 'DeepL',
	);
}

/**
 * L'elenco dei fornitori per il menu' del pannello.
 *
 * Si prende da `mee_lang_fornitori()` se c'e' (e' la fonte di verita': se
 * domani si aggiunge un fornitore, compare da solo nel menu'). Se il motore non
 * e' ancora caricato si ripiega sull'elenco corto qui sopra: il pannello non
 * deve morire per un require dimenticato.
 *
 * @return array codice => array( 'nome', 'chiave', 'modello', 'nota' ).
 */
function mee_lang_fornitori_pannello() {
	if ( function_exists( 'mee_lang_fornitori' ) ) {
		$elenco = (array) mee_lang_fornitori();
		if ( ! empty( $elenco ) ) {
			return $elenco;
		}
	}

	$corto = array();
	foreach ( mee_lang_servizi_traduzione() as $codice => $nome ) {
		$corto[ $codice ] = array(
			'nome'    => $nome,
			'chiave'  => ( 'manuale' !== $codice ),
			'modello' => in_array( $codice, array( 'groq', 'openrouter', 'openai', 'ollama' ), true ),
			'nota'    => '',
		);
	}

	/* Anche l'elenco corto passa dal filtro: chi aggiunge un fornitore da un
	   modulo suo lo vede comparire anche quando il motore non e' caricato. */
	return (array) apply_filters( 'mee_lang_fornitori', $corto );
}

/**
 * Il modello consigliato per il fornitore scelto, se il motore lo sa.
 * Stringa vuota se non c'e' niente da consigliare.
 */
function mee_lang_modello_consigliato_pannello( $codice ) {
	if ( function_exists( 'mee_lang_modello_consigliato' ) ) {
		return (string) mee_lang_modello_consigliato( $codice );
	}

	return '';
}

/**
 * Il servizio scelto. Se nell'option c'e' qualcosa che non conosciamo torniamo
 * al lavoro a mano: e' la scelta che non costa niente e non manda niente fuori
 * dal sito.
 */
function mee_lang_servizio_scelto() {
	if ( function_exists( 'mee_lang_fornitore_scelto' ) ) {
		return (string) mee_lang_fornitore_scelto();
	}

	$scelto  = mee_lang_normalizza_codice( get_option( 'mee_lang_fornitore', 'manuale' ) );
	$servizi = mee_lang_servizi_traduzione();
	return isset( $servizi[ $scelto ] ) ? $scelto : 'manuale';
}

/**
 * C'e' una chiave salvata? E da quando? (la data serve a mostrare "salvata il
 * ..." accanto ai puntini, senza mai ristampare la chiave).
 *
 * @return array array( 'c_e' => bool, 'quando' => string ).
 */
function mee_lang_chiave_salvata() {
	$chiave = (string) get_option( 'mee_lang_chiave_api', '' );
	$quando = (string) get_option( 'mee_lang_chiave_quando', '' );

	return array(
		'c_e'    => ( '' !== trim( $chiave ) ),
		'quando' => trim( $quando ),
	);
}

/**
 * La scheda "Impostazioni": fornitore, modello, chiave, prova di connessione,
 * glossario, lingua della chiave, WooCommerce e in fondo due righe di stato.
 *
 * REGOLA DURA: **la chiave API non si ristampaa mai in HTML**. Se una chiave
 * c'e', al suo posto si vedono i puntini e la data; il campo vero si apre solo
 * quando si preme "Replace the key". Un campo vuoto al salvataggio NON
 * cancella la chiave che c'e'.
 */
function mee_lang_vista_impostazioni() {
	$servizio   = mee_lang_servizio_scelto();
	$fornitori  = mee_lang_fornitori_pannello();
	$dati       = isset( $fornitori[ $servizio ] ) ? (array) $fornitori[ $servizio ] : array();
	$vuole_modello = ! empty( $dati['modello'] );
	$vuole_chiave  = ! empty( $dati['chiave'] );
	$nota       = isset( $dati['nota'] ) ? (string) $dati['nota'] : '';
	$modello         = (string) get_option( 'mee_lang_modello', '' );
	$modello_salvato = $modello;
	$consigliato = mee_lang_modello_consigliato_pannello( $servizio );
	$salvata    = mee_lang_chiave_salvata();
	$glossario  = (string) get_option( 'mee_lang_glossario', '' );
	$lingua_tast = mee_lang_lingua_valida( get_option( 'mee_lang_lingua_chiave', '' ), mee_lang_sito() );
	$attive      = mee_lang_lingue_attive();
	$woo         = mee_lang_woocommerce_attivo();
	$woo_acceso  = (bool) get_option( 'mee_lang_woocommerce', 1 );
	$indirizzo   = admin_url( 'admin-post.php' );
	$nome_lingua = function_exists( 'mee_lang_nome_tradotto' ) ? mee_lang_nome_tradotto( $lingua_tast ) : strtoupper( $lingua_tast );
	?>
	<?php if ( function_exists( 'mee_lang_aiuto' ) ) { mee_lang_aiuto( 'impostazioni' ); } ?>
	<?php /* SOLO-PRO */ if ( function_exists( 'mee_lang_licenza_campo_html' ) ) { mee_lang_licenza_campo_html(); } /* FINE-SOLO-PRO */ ?>
	<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-impostazioni">
		<input type="hidden" name="action" value="mee_lang_salva_impostazioni" />
		<?php wp_nonce_field( 'mee_lang_salva_impostazioni' ); ?>

		<table class="form-table" role="presentation">
			<tbody>
			<tr>
				<th scope="row">
					<label for="mee-lang-servizio"><?php esc_html_e( 'How to translate', 'mee-lang' ); ?></label><?php if ( function_exists( 'mee_lang_aiuto' ) ) { mee_lang_aiuto( 'impostazioni-traduttore' ); } ?>
				</th>
				<td>
					<select name="mee_lang_fornitore" id="mee-lang-servizio" class="mee-lang-select" data-mee-lang-modello-c-e="1">
						<?php foreach ( $fornitori as $codice => $dati_fornitore ) : ?>
							<option value="<?php echo esc_attr( $codice ); ?>"
								data-mee-lang-modello="<?php echo empty( $dati_fornitore['modello'] ) ? '0' : '1'; ?>"
								data-mee-lang-chiave="<?php echo empty( $dati_fornitore['chiave'] ) ? '0' : '1'; ?>"
								<?php selected( $codice, $servizio ); ?>><?php echo esc_html( isset( $dati_fornitore['nome'] ) ? $dati_fornitore['nome'] : $codice ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="mee-lang-nota" id="mee-lang-nota-fornitore" data-mee-lang-nota="<?php echo esc_attr( $nota ); ?>"><?php echo esc_html( $nota ); ?></p>
					<?php /* [11/11/2026] Ordine del titolare: la prova della connessione sta
					   ACCANTO alla scelta della traduzione, e si vede solo quando la
					   traduzione e' automatica: chi traduce a mano non sa che farsene. */ ?>
					<span id="mee-lang-cornice-prova"<?php echo 'manuale' === $servizio ? ' style="display:none"' : ''; ?>>
						<button type="button" class="button" id="mee-lang-prova-connessione">
							<?php esc_html_e( 'Test the connection', 'mee-lang' ); ?>
						</button>
					</span>
					<?php if ( 'manuale' === $servizio ) : ?>
						<p class="mee-lang-nota mee-lang-nota-manuale"><?php esc_html_e( 'No automatic translation: the pages are created empty and you write them yourself.', 'mee-lang' ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
			<tr id="mee-lang-riga-modello"<?php echo $vuole_modello ? '' : ' style="display:none;"'; ?>>
				<th scope="row">
					<label for="mee-lang-modello"><?php esc_html_e( 'Model', 'mee-lang' ); ?></label><?php if ( function_exists( 'mee_lang_aiuto' ) ) { mee_lang_aiuto( 'impostazioni-modello' ); } ?>
				</th>
				<td>
					<select name="mee_lang_modello" id="mee-lang-modello" class="mee-lang-select">
						<option value=""><?php echo esc_html( '' === $consigliato ? __( 'Let the plugin choose', 'mee-lang' ) : sprintf( /* translators: %s: nome del modello. */ __( 'Let the plugin choose (%s)', 'mee-lang' ), $consigliato ) ); ?></option>
						<?php if ( '' !== $modello_salvato ) : ?>
							<option value="<?php echo esc_attr( $modello_salvato ); ?>" selected><?php echo esc_html( $modello_salvato ); ?></option>
						<?php endif; ?>
					</select>
					<button type="button" class="button" id="mee-lang-carica-modelli"><?php esc_html_e( 'Load the models from the provider', 'mee-lang' ); ?></button>
					<p class="mee-lang-nota" id="mee-lang-modelli-esito"></p>
					<?php if ( '' !== $consigliato ) : ?>
						<p class="mee-lang-nota"><?php printf( /* translators: %s: nome del modello consigliato. */ esc_html__( 'Recommended: %s. It is used if you leave this empty.', 'mee-lang' ), esc_html( $consigliato ) ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
			<tr id="mee-lang-riga-chiave"<?php echo $vuole_chiave ? '' : ' style="display:none;"'; ?>>
				<th scope="row">
					<label for="mee-lang-chiave"><?php esc_html_e( 'Your API key', 'mee-lang' ); ?></label><?php if ( function_exists( 'mee_lang_aiuto' ) ) { mee_lang_aiuto( 'impostazioni-chiave' ); } ?>
				</th>
				<td>
					<?php if ( $salvata['c_e'] ) : ?>
						<p class="mee-lang-chiave-salvata" id="mee-lang-chiave-puntini">
							<span class="mee-lang-puntini" aria-hidden="true">&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;</span>
							<span class="mee-lang-nota">
								<?php
								if ( '' !== $salvata['quando'] ) {
									printf(
										/* translators: %s: la data in cui la chiave e' stata salvata. */
										esc_html__( 'Key saved on %s.', 'mee-lang' ),
										esc_html( $salvata['quando'] )
									);
								} else {
									esc_html_e( 'Key saved.', 'mee-lang' );
								}
								?>
							</span>
						</p>
						<p id="mee-lang-riga-sostituisci">
							<button type="button" class="button mee-lang-bottone" id="mee-lang-sostituisci-chiave">
								<?php esc_html_e( 'Replace the key', 'mee-lang' ); ?>
							</button>
						</p>
						<p id="mee-lang-campo-chiave" style="display:none;">
							<input type="text" name="mee_lang_chiave_api" id="mee-lang-chiave" class="regular-text mee-lang-chiave-api" autocomplete="off" autocapitalize="none" spellcheck="false" data-lpignore="true" data-1p-ignore="true"
								value="" autocomplete="off" />
							<span class="mee-lang-nota"><?php esc_html_e( 'Paste the new key here and save.', 'mee-lang' ); ?></span>
						</p>
					<?php else : ?>
						<input type="text" name="mee_lang_chiave_api" id="mee-lang-chiave" class="regular-text mee-lang-chiave-api" autocomplete="off" autocapitalize="none" spellcheck="false" data-lpignore="true" data-1p-ignore="true"
							value="" autocomplete="off" />
					<?php endif; ?>
					<p class="mee-lang-nota"><?php esc_html_e( 'The key is yours and stays on your site. We do not see it and we do not use it.', 'mee-lang' ); ?></p>
					<p class="mee-lang-nota"><?php esc_html_e( 'If you leave the field empty, the existing key remains: it won\'t be deleted by mistake.', 'mee-lang' ); ?></p>
					<p id="mee-lang-prova-esito" class="mee-lang-nota" role="status" aria-live="polite"></p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="mee-lang-glossario"><?php esc_html_e( 'Glossary', 'mee-lang' ); ?></label><?php if ( function_exists( 'mee_lang_aiuto' ) ) { mee_lang_aiuto( 'impostazioni-glossario' ); } ?>
				</th>
				<td>
					<textarea name="mee_lang_glossario" id="mee-lang-glossario" class="large-text" rows="6"><?php echo esc_textarea( $glossario ); ?></textarea>
					<p class="mee-lang-nota"><?php esc_html_e( 'One entry per line. For dish names, brands and words that must not be translated.', 'mee-lang' ); ?></p>
				</td>
			</tr>
			<?php if ( $woo ) : ?>
			<tr>
				<th scope="row"><?php esc_html_e( 'Shop', 'mee-lang' ); ?></th>
				<td>
					<label for="mee-lang-woo">
						<input type="checkbox" name="mee_lang_woocommerce" id="mee-lang-woo" value="1" <?php checked( $woo_acceso ); ?> />
						<?php esc_html_e( 'Also translate the WooCommerce shop', 'mee-lang' ); ?>
					</label>
				</td>
			</tr>
			<?php endif; ?>
			<tr>
				<th scope="row"><?php esc_html_e( 'When the AI translation is ready', 'mee-lang' ); ?></th>
				<td>
					<?php
					/* [28/10/2026] Di serie la copia resta in bozza. «Subito» e' una scelta SUA: salvata
					   qui, e' lei che autorizza mee-lang a pubblicare le copie appena tradotte. */
					$quando_pronta = function_exists( 'mee_lang_quando_pronta' ) ? mee_lang_quando_pronta() : 'bozza';
					?>
					<p>
						<label for="mee-lang-quando-bozza">
							<input type="radio" name="mee_lang_quando_pronta" id="mee-lang-quando-bozza" value="bozza" <?php checked( 'bozza', $quando_pronta ); ?> />
							<?php esc_html_e( 'Keep the page as a draft: I will review it', 'mee-lang' ); ?>
						</label>
					</p>
					<p>
						<label for="mee-lang-quando-subito">
							<input type="radio" name="mee_lang_quando_pronta" id="mee-lang-quando-subito" value="subito" <?php checked( 'subito', $quando_pronta ); ?> />
							<?php esc_html_e( 'Publish the page right away', 'mee-lang' ); ?>
						</label>
					</p>
					<p class="mee-lang-nota"><?php esc_html_e( 'Applies only to the text the AI writes. What you write yourself is yours to publish.', 'mee-lang' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Listen to this page', 'mee-lang' ); ?></th>
				<td>
					<label for="mee-lang-ascolto-attivo">
						<input type="checkbox" name="mee_lang_ascolto_attivo" id="mee-lang-ascolto-attivo" value="1" <?php checked( (bool) get_option( 'mee_lang_ascolto_attivo', 1 ) ); ?> />
						<?php esc_html_e( 'Show the «Listen» button next to page titles', 'mee-lang' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Language selector', 'mee-lang' ); ?></th>
				<td>
					<label for="mee-lang-selettore-menu">
						<input type="checkbox" name="mee_lang_selettore_nel_menu" id="mee-lang-selettore-menu" value="1" <?php checked( (bool) get_option( 'mee_lang_selettore_nel_menu', 0 ) ); ?> />
						<?php esc_html_e( 'Put the language selector at the bottom of the menu', 'mee-lang' ); ?>
					</label>
					<p style="margin-top:10px;">
						<label for="mee-lang-selettore-bandiere">
							<input type="checkbox" name="mee_lang_selettore_bandiere" id="mee-lang-selettore-bandiere" value="1" <?php checked( (bool) get_option( 'mee_lang_selettore_bandiere', 1 ) ); ?> />
							<?php esc_html_e( 'Show the flags', 'mee-lang' ); ?>
						</label>
					</p>
					<p>
						<label for="mee-lang-selettore-nomi">
							<input type="checkbox" name="mee_lang_selettore_nomi" id="mee-lang-selettore-nomi" value="1" <?php checked( (bool) get_option( 'mee_lang_selettore_nomi', 1 ) ); ?> />
							<?php esc_html_e( 'Show the language name', 'mee-lang' ); ?>
						</label>
					</p>
					<p>
						<label for="mee-lang-selettore-nome-in"><?php esc_html_e( 'Language name', 'mee-lang' ); ?></label>
						<select name="mee_lang_selettore_nome_in" id="mee-lang-selettore-nome-in">
							<option value="sua" <?php selected( get_option( 'mee_lang_selettore_nome_in', 'sua' ), 'sua' ); ?>><?php esc_html_e( 'In its own language (Deutsch, Nederlands)', 'mee-lang' ); ?></option>
							<option value="visitatore" <?php selected( get_option( 'mee_lang_selettore_nome_in', 'sua' ), 'visitatore' ); ?>><?php esc_html_e( 'In the language of the page being viewed', 'mee-lang' ); ?></option>
						</select>
					</p>
					<p>
						<label for="mee-lang-selettore-evidenzia">
							<input type="checkbox" name="mee_lang_selettore_evidenzia" id="mee-lang-selettore-evidenzia" value="1" <?php checked( (int) get_option( 'mee_lang_selettore_evidenzia', 1 ), 1 ); ?> />
							<?php esc_html_e( 'Highlight current language', 'mee-lang' ); ?>
						</label>
						<span class="mee-lang-nota"><?php esc_html_e( 'Underline the current language (recommended). Untick to keep your theme style.', 'mee-lang' ); ?></span>
					</p>
					<p>
						<label for="mee-lang-selettore-scritta"><?php esc_html_e( 'Language label', 'mee-lang' ); ?></label>
						<select name="mee_lang_selettore_scritta" id="mee-lang-selettore-scritta">
							<option value="nome" <?php selected( get_option( 'mee_lang_selettore_scritta', 'nome' ), 'nome' ); ?>><?php esc_html_e( 'Full name (Nederlands)', 'mee-lang' ); ?></option>
							<option value="sigla" <?php selected( get_option( 'mee_lang_selettore_scritta', 'nome' ), 'sigla' ); ?>><?php esc_html_e( 'Code (nl)', 'mee-lang' ); ?></option>
						</select>
					</p>
					<p>
						<label for="mee-lang-selettore-forma"><?php esc_html_e( 'How it looks', 'mee-lang' ); ?></label>
						<select name="mee_lang_selettore_forma" id="mee-lang-selettore-forma">
							<option value="affiancate" <?php selected( get_option( 'mee_lang_selettore_forma', 'affiancate' ), 'affiancate' ); ?>><?php esc_html_e( 'Side by side', 'mee-lang' ); ?></option>
							<option value="tendina" <?php selected( get_option( 'mee_lang_selettore_forma', 'affiancate' ), 'tendina' ); ?>><?php esc_html_e( 'Dropdown menu', 'mee-lang' ); ?></option>
						</select>
					</p>
					<p>
						<label for="mee-lang-selettore-grandezza"><?php esc_html_e( 'Selector size', 'mee-lang' ); ?></label>
						<select name="mee_lang_selettore_grandezza" id="mee-lang-selettore-grandezza">
							<option value="normale" <?php selected( get_option( 'mee_lang_selettore_grandezza', 'normale' ), 'normale' ); ?>><?php esc_html_e( 'Normal', 'mee-lang' ); ?></option>
							<option value="grande" <?php selected( get_option( 'mee_lang_selettore_grandezza', 'normale' ), 'grande' ); ?>><?php esc_html_e( 'Large', 'mee-lang' ); ?></option>
						</select>
					</p>
					<p>
						<label for="mee-lang-selettore-footer">
							<input type="checkbox" name="mee_lang_selettore_footer" id="mee-lang-selettore-footer" value="1" <?php checked( (bool) get_option( 'mee_lang_selettore_footer', 0 ) ); ?> />
							<?php esc_html_e( 'Also place the selector at the bottom of the page, above the footer', 'mee-lang' ); ?>
						</label>
					</p>
					<p class="mee-lang-nota"><?php esc_html_e( 'Choose how to display it: flags only, names only, or both. If you disable both, the names remain, otherwise nothing would make sense anymore.', 'mee-lang' ); ?></p>
					<p class="mee-lang-nota"><?php esc_html_e( 'If you prefer to place it wherever you want, leave it off and use the [mee_lang_lingue] block. With only one language it doesn\'t appear anyway.', 'mee-lang' ); ?></p>
				</td>
			</tr>
			</tbody>
		</table>

		<p>
			<label for="mee-lang-google-verifica"><?php esc_html_e( 'Google Search Console verification', 'mee-lang' ); ?></label>
			<input type="text" class="widefat" name="mee_lang_google_verifica" id="mee-lang-google-verifica"
				value="<?php echo esc_attr( (string) get_option( 'mee_lang_google_verifica', '' ) ); ?>"
				placeholder="<?php esc_attr_e( 'Paste only the verification code, not the whole tag', 'mee-lang' ); ?>" />
			<p class="mee-lang-nota"><?php esc_html_e( 'In Search Console, copy only the code between the quotes (for example ABC123xyz). It adds the verification tag to every page, so Google confirms the site is yours.', 'mee-lang' ); ?></p>
		</p>

		<p>
			<button type="submit" class="button button-primary mee-lang-bottone mee-lang-bottone-grande">
				<?php esc_html_e( 'Save settings', 'mee-lang' ); ?>
			</button>
		</p>
	</form>

	<p class="mee-lang-pie">
		<?php
		printf(
			/* translators: 1: versione del plugin, 2: numero di lingue attive. */
			esc_html__( 'mee-lang version %1$s. Active languages: %2$d.', 'mee-lang' ),
			esc_html( mee_lang_versione() ),
			count( $attive )
		);
		?>
	</p>
	<?php
	unset( $nome_lingua );
}

/* -------------------------------------------------------------------------
 * Scheda "Importa"
 *
 * Chi arriva da WPML o da Polylang non deve rifare niente a mano: mee-lang
 * ADOTTA le pages che ci sono gia' (vedi includes/import.php) e scrive solo i
 * suoi tre meta. La fonte non si cancella mai.
 *
 * Questa scheda deve capirsi in dieci secondi anche da un anziano: prima cosa
 * ho trovato, poi cosa importerebbe (prova a vuoto), poi il bottone, poi -
 * onestamente - cosa NON importo, e in fondo come tornare indietro.
 *
 * Ogni chiamata alle funzioni dell'import e' protetta col `function_exists()`:
 * se import.php o i lettori non sono ancora arrivati, la scheda si vede lo
 * stesso, dice che i lettori non ci sono, e nessuno muore.
 * ---------------------------------------------------------------------- */

/**
 * La riga che si legge per prima: «Ho trovato WPML su questo sito: 4 lingue,
 * 84 gruppi di pages, 312 stringhe tradotte.»
 *
 * @param string $nome  Il nome del plugin (WPML, Polylang).
 * @param array  $dati  I numeri di mee_lang_import_fonti().
 * @return string
 */
function mee_lang_import_frase_fonte( $nome, $dati ) {
	$dati     = (array) $dati;
	$nome     = (string) $nome;
	$lingue   = isset( $dati['lingue'] ) ? (int) $dati['lingue'] : 0;
	$gruppi   = isset( $dati['gruppi'] ) ? (int) $dati['gruppi'] : 0;
	$stringhe = isset( $dati['stringhe'] ) ? (int) $dati['stringhe'] : 0;

	$pezzi = array();
	if ( $lingue > 0 ) {
		$pezzi[] = sprintf(
			/* translators: %d: quante lingue. */
			_n( '%d language', '%d languages', $lingue, 'mee-lang' ),
			$lingue
		);
	}
	if ( $gruppi > 0 ) {
		$pezzi[] = sprintf(
			/* translators: %d: quanti gruppi di pages tradotte. */
			_n( '%d page', '%d pages', $gruppi, 'mee-lang' ),
			$gruppi
		);
	}
	if ( $stringhe > 0 ) {
		$pezzi[] = sprintf(
			/* translators: %d: quante stringhe tradotte. */
			_n( '%d translated string', '%d translated strings', $stringhe, 'mee-lang' ),
			$stringhe
		);
	}

	if ( array() === $pezzi ) {
		return sprintf(
			/* translators: %s: nome dell'altro plugin multilingue. */
			__( 'I found %s on this site.', 'mee-lang' ),
			$nome
		);
	}

	return sprintf(
		/* translators: 1: nome dell'altro plugin, 2: elenco dei numeri trovati. */
		__( 'I found %1$s on this site: %2$s.', 'mee-lang' ),
		$nome,
		implode( ', ', $pezzi )
	);
}

/**
 * Il riassunto del preventivo (dry-run), in italiano semplice, dentro un pezzo
 * di HTML. Lo usa la page e lo usa la rotta AJAX del bottone "Vediamo cosa
 * importerebbe": una frase sola, scritta in un posto solo.
 *
 * @param array $prova Il preventivo di mee_lang_import_prova().
 * @return string HTML gia' ripulito.
 */
function mee_lang_import_riassunto_prova( $prova ) {
	$prova    = (array) $prova;
	$post     = isset( $prova['post'] ) ? (int) $prova['post'] : 0;
	$gruppi   = isset( $prova['gruppi'] ) ? (int) $prova['gruppi'] : 0;
	$orfani   = isset( $prova['orfani'] ) ? (int) $prova['orfani'] : 0;
	$lingue   = isset( $prova['lingue'] ) && is_array( $prova['lingue'] ) ? count( $prova['lingue'] ) : 0;
	$da_fare  = isset( $prova['da_fare'] ) ? (int) $prova['da_fare'] : 0;
	$problemi = isset( $prova['problemi'] ) && is_array( $prova['problemi'] ) ? $prova['problemi'] : array();

	ob_start();

	if ( $post > 0 ) {
		echo '<p class="mee-lang-importa-riassunto">';
		printf(
			/* translators: 1: quante pages, 2: quante lingue, 3: quanti gruppi. */
			esc_html( _n( 'Importing %1$d pages into %2$d languages.', 'Importing %1$d pages into %2$d languages.', $post, 'mee-lang' ) ),
			(int) $post,
			(int) $lingue,
			(int) $gruppi
		);
		echo '</p>';
	}

	if ( $da_fare > 0 ) {
		echo '<p class="mee-lang-importa-riassunto">';
		printf(
			/* translators: %d: quanti gruppi restano da importare. */
			esc_html( _n( 'Now there are %d pages with translations to import.', 'Now there are %d pages with translations to import.', $da_fare, 'mee-lang' ) ),
			(int) $da_fare
		);
		echo '</p>';
	}

	if ( ! empty( $problemi ) ) {
		echo '<ul class="mee-lang-importa-problemi">';
		foreach ( $problemi as $problema ) {
			echo '<li>' . esc_html( (string) $problema ) . '</li>';
		}
		echo '</ul>';
	}

	return (string) ob_get_clean();
}

/**
 * Il riquadro dei contenuti non importati: onesto e chiaro. Niente promesse false:
 * quello che non sappiamo leggere lo diciamo, invece di far finta.
 *
 * @param array $prova Il preventivo, per i numeri di termini e commenti.
 */
function mee_lang_import_cosa_non_importo( $prova = array() ) {
	$prova    = (array) $prova;
	$termini  = isset( $prova['termini'] ) ? (int) $prova['termini'] : 0;
	$commenti = isset( $prova['commenti'] ) ? (int) $prova['commenti'] : 0;
	$fonte    = isset( $prova['fonte'] ) ? (string) $prova['fonte'] : '';

	/* Gli altri plugin multilingue che NON sappiamo leggere. Si dice il nome,
	   uno per uno: chi ha Weglot deve ritrovare la parola "Weglot". */
	/* [31/10/2026] TranslatePress, qTranslate e WPGlobus si importano dal 17/10: tolti.
	   Ordine del titolare: tutti si importano; quando l'elenco e' vuoto la riga sparisce. */
	$altri = array();
	?>
	<div class="mee-lang-importa-non">
		<h3 class="mee-lang-titolo-piccolo"><?php esc_html_e( 'Terms and content that stay', 'mee-lang' ); ?></h3>
		<ul class="mee-lang-importa-elenco">
			<li>
				<?php
				printf(
					/* translators: %d: quanti termini tradotti (categorie, tag). */
					esc_html( in_array( $fonte, array( 'wpml', 'polylang' ), true )
						/* translators: %d: quanti termini tradotti (categorie, tag). */
						? _n( 'Translated categories and tags (%d) will be imported.', 'Translated categories and tags (%d) will be imported.', $termini, 'mee-lang' )
						/* translators: %d: quanti termini tradotti (categorie, tag). */
						: _n( 'Translated categories and tags (%d) stay in the source: this reader does not import them yet.', 'Translated categories and tags (%d) stay in the source: this reader does not import them yet.', $termini, 'mee-lang' ) ),
					(int) $termini
				);
				?>
			</li>
			<li>
				<?php
				printf(
					/* translators: %d: quanti commenti tradotti. */
					esc_html( _n( 'Translated comments (%d): stay where they are.', 'Translated comments (%d): stay where they are.', $commenti, 'mee-lang' ) ),
					(int) $commenti
				);
				?>
			</li>
			<?php if ( array() !== $altri ) : ?>
			<li>
				<?php
				printf(
					/* translators: %s: elenco degli altri plugin multilingue. */
					esc_html__( 'I cannot read these plugins yet: %s.', 'mee-lang' ),
					esc_html( implode( ', ', $altri ) )
				);
				?>
			</li>
			<?php endif; ?>
		</ul>
	</div>

	<?php /* SOLO-PRO */ ?>
	<?php
	/* [8/11/2026] Ordine del titolare: il link per avere altre lingue ci deve
	   stare, se no nessuno sa come comprarle. Discreto, in fondo alle
	   impostazioni, con una frase sola e senza pubblicita' dentro i messaggi
	   del plugin: cosi' resta anche la regola 5 di wordpress.org. */
	?>
	<?php
	$mee_lang_mostra_nota = (int) get_option( 'mee_lang_license_max_languages', 0 ) <= 2;
	if ( $mee_lang_mostra_nota ) :
		?>
	<p class="mee-lang-nota" style="margin:18px 0 0;">
		<?php
		printf(
			/* translators: %s: link to the Pro page. */
			esc_html__( 'mee-lang Pro is a separate plugin for sites with more than one translation language: %s.', 'mee-lang' ),
			'<a href="' . esc_url( 'https://mee-table.com/mee-lang' ) . '" target="_blank" rel="noopener">' . esc_html__( 'mee-lang Pro', 'mee-lang' ) . '</a>'
		);
		?>
	</p>
	<?php endif; ?>
	<?php /* FINE-SOLO-PRO */ ?>
	<?php
}

/**
 * La scheda "Importa": cosa ha trovato, cosa importerebbe, le lingue da
 * confermare, il bottone e la barra, cosa NON importo, l'annulla e la riga del
 * dopo.
 */
function mee_lang_vista_importa() {
	/* I lavori finiti e vecchi si tolgono quando si apre questa scheda: cosi'
	   l'option non cresce per sempre e non si scrive niente sulle altre. */
	if ( function_exists( 'mee_lang_import_pulisci' ) ) {
		mee_lang_import_pulisci();
	}

	$fonti = function_exists( 'mee_lang_import_fonti' ) ? mee_lang_import_fonti() : array();
	$fonti = is_array( $fonti ) ? $fonti : array();

	$presenti = array();
	foreach ( $fonti as $codice => $dati ) {
		if ( ! empty( $dati['presente'] ) ) {
			$presenti[ (string) $codice ] = $dati;
		}
	}

	/* [13/11/2026] Ordine del titolare: «se e' importato e' importato». Una fonte gia' importata
	   non ripropone «Let's see what would be imported»; se il suo plugin e' stato riacceso a mano
	   a import finito, si rispegne qui (prima nessuno lo rispegneva: il passo che spegne gira una
	   volta sola, alla fine dell'import). */
	if ( function_exists( 'mee_lang_import_spegni_fonte' ) ) {
		/* [13/11/2026] «mi avevi detto che andava via e invece ancora c'e'»: un import finito con lo zip vecchio
		   non aveva scritto mee_lang_import_fatto, e l'elenco dei lavori tiene i finiti un giorno solo.
		   Il segno che resta fino all'annulla e' mee_lang_import_lingue (l'annulla toglie la sua riga): se c'e'
		   un import non annullato, ogni fonte presente vale come importata. */
		$mee_lang_fatti_ora   = (array) get_option( 'mee_lang_import_fatto', array() );
		$mee_lang_import_vivi = array_keys( (array) get_option( 'mee_lang_import_lingue', array() ) );
		if ( array() === $mee_lang_fatti_ora && array() !== $mee_lang_import_vivi ) {
			foreach ( array_keys( $presenti ) as $mee_lang_fonte_presente ) {
				$mee_lang_fatti_ora[ strtolower( (string) $mee_lang_fonte_presente ) ] = (string) end( $mee_lang_import_vivi );
			}
			if ( array() !== $mee_lang_fatti_ora ) {
				update_option( 'mee_lang_import_fatto', $mee_lang_fatti_ora, false );
			}
		}
		foreach ( (array) get_option( 'mee_lang_import_fatto', array() ) as $mee_lang_fonte_fatta => $mee_lang_id_fatto ) {
			if ( array() !== mee_lang_import_plugin_della_fonte( (string) $mee_lang_fonte_fatta ) && current_user_can( 'activate_plugins' ) ) {
				mee_lang_import_spegni_fonte( (string) $mee_lang_fonte_fatta, (string) $mee_lang_id_fatto );
			}
			/* SOLO-PRO */
			/* [15/11/2026] Lingue attive nel vecchio plugin ma non in mee-lang: i dati sono ancora nelle sue tabelle, la fonte resta importabile. */
			$mee_lang_fuori = array_diff( array_keys( function_exists( 'mee_lang_lettore_chiama' ) ? (array) mee_lang_lettore_chiama( (string) $mee_lang_fonte_fatta, 'lingue' ) : array() ), (array) mee_lang_elenco_archiviato(), array( mee_lang_sito() ) );
			if ( array() !== $mee_lang_fuori && mee_lang_lingue_secondarie() >= 2 ) {
				$mee_lang_da_ricollegare = true;
				continue;
			}
			/* FINE-SOLO-PRO */
			unset( $presenti[ (string) $mee_lang_fonte_fatta ] );
		}
	}

	/* Il preventivo si calcola UNA volta per ogni fonte presente: serve alla
	   page e serve alle lingue da confermare. E' una lettura, non scrive. */
	/* [9/11/2026] ORDINE DEL TITOLARE: la scheda si apre SUBITO. Il preventivo
	   legge tutte le traduzioni del vecchio plugin e sul sito vero ci metteva
	   quasi un minuto: nessuno aspetta un minuto per cambiare scheda. Quindi
	   qui non si calcola niente; il preventivo lo chiede il bottone, che ha
	   gia' la sua chiamata (mee_lang_import_prova_ajax). */
	$prove = array();
	/* Le prove possono passare il preventivo gia' calcolato (in produzione e'
	   sempre vuoto): cosi' loro controllano il disegno senza aspettare i dati. */
	if ( isset( $GLOBALS['mee_lang_prova_precalcolata'] ) && is_array( $GLOBALS['mee_lang_prova_precalcolata'] ) ) {
		$prove = $GLOBALS['mee_lang_prova_precalcolata'];
	}

	$lavoro    = function_exists( 'mee_lang_import_in_corso' ) ? mee_lang_import_in_corso() : false;
	$elenco    = function_exists( 'mee_lang_import_elenco' ) ? mee_lang_import_elenco() : array();
	$indirizzo = admin_url( 'admin-post.php' );
	$primo     = array() !== $prove ? reset( $prove ) : array();

	?>
	<?php /* [8/11/2026] Il controllo dei collegamenti e la tabella degli indirizzi
	   NON stanno piu' qui in cima: un traduttore apre Importa, vede l'import,
	   e basta. Il controllo vive in fondo, dopo l'importazione. */ ?>
	<h2 class="mee-lang-titolo"><?php esc_html_e( 'What I found', 'mee-lang' ); ?><?php if ( function_exists( 'mee_lang_aiuto' ) ) { mee_lang_aiuto( 'importa' ); } ?></h2>
	<?php if ( array() === (array) $fonti ) : ?>
		<p class="mee-lang-spiega"><?php esc_html_e( 'The readers are not installed yet.', 'mee-lang' ); ?></p>
	<?php elseif ( array() === $presenti && array() !== (array) get_option( 'mee_lang_import_fatto', array() ) ) : ?>
		<?php /* [13/11/2026] Breed: a import fatto la scheda diceva «nessun plugin trovato». */ ?>
		<p class="mee-lang-spiega"><?php echo esc_html( sprintf( /* translators: %s: old plugin name(s). */ __( 'Imported from %s: your translations now belong to mee-lang. The old plugin is turned off; «Undo the import» turns it back on.', 'mee-lang' ), strtoupper( implode( ', ', array_keys( (array) get_option( 'mee_lang_import_fatto', array() ) ) ) ) ) ); ?></p>
		<p class="mee-lang-spiega"><?php esc_html_e( 'Nothing was deleted: the pages in the other languages stay on your site, and the old plugin\'s data stays in the database as it was.', 'mee-lang' ); ?></p>
	<?php elseif ( array() === $presenti ) : ?>
		<p class="mee-lang-spiega">
			<?php esc_html_e( 'I didn\'t find any other multilingual plugin on this site. There\'s nothing to import: you add a language in «Languages».', 'mee-lang' ); ?>
		</p>
	<?php else : ?>
		<p class="mee-lang-importa-riassunto">
			<?php
			$mee_lang_nome_fonte_attiva = '';
			foreach ( $presenti as $mee_lang_dati_presente ) {
				$mee_lang_nome_fonte_attiva = isset( $mee_lang_dati_presente['nome'] ) ? (string) $mee_lang_dati_presente['nome'] : '';
				break;
			}
			/* translators: %s: name of the other multilingual plugin (e.g. Polylang). */
			$mee_lang_frase_attiva = __( 'While %s is active, mee-lang changes nothing on the site. Run the import: when it finishes, the old plugin is turned off only if you leave the box below ticked.', 'mee-lang' );
			/* SOLO-PRO */
			/* translators: %s: name of the other multilingual plugin (e.g. Polylang). */
			$mee_lang_frase_attiva = __( 'While %s is active, mee-lang changes nothing on the site: run the import and it switches itself off.', 'mee-lang' );
			/* FINE-SOLO-PRO */
			/* translators: %s: name of the other multilingual plugin (e.g. Polylang). */
			printf( esc_html( $mee_lang_frase_attiva ), esc_html( $mee_lang_nome_fonte_attiva ) );
			?>
		</p>
		<ul class="mee-lang-importa-trovati">
			<?php foreach ( $presenti as $codice => $dati ) : ?>
				<li class="mee-lang-importa-trovato">
					<?php echo esc_html( mee_lang_import_frase_fonte( isset( $dati['nome'] ) ? $dati['nome'] : $codice, $dati ) ); ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<?php
	/* [12/11/2026] Ordine del titolare: dopo l'import deve restare scritto
	   «Import complete», non sparire appena finisce. Un lavoro finito resta
	   nell'elenco per un giorno (mee_lang_import_pulisci), quindi qui si mostra
	   l'ultimo: la persona che riapre la scheda sa che e' finito davvero. */
	$mee_lang_ultimo_finito = false;
	if ( false === $lavoro ) {
		foreach ( (array) $elenco as $mee_lang_lavoro_elenco ) {
			if ( isset( $mee_lang_lavoro_elenco['stato'] ) && 'finito' === $mee_lang_lavoro_elenco['stato'] ) {
				$mee_lang_ultimo_finito = $mee_lang_lavoro_elenco;
				break;
			}
		}
	}
	?>
	<?php if ( $mee_lang_ultimo_finito ) : ?>
		<div class="notice notice-success inline mee-lang-import-finito">
			<p><strong><?php esc_html_e( 'Import complete', 'mee-lang' ); ?></strong></p>
			<p><?php echo esc_html( mee_lang_import_frase_stato( $mee_lang_ultimo_finito ) ); ?></p>
		</div>
	<?php endif; ?>

	<?php /* SOLO-PRO */ ?>
	<?php if ( function_exists( 'mee_lang_import_lingue_escluse' ) && array() !== mee_lang_import_lingue_escluse() ) : ?>
		<div class="notice notice-warning inline"><p>
			<?php
			/* translators: %s: language codes */
			printf( esc_html__( 'These languages were not imported: %s. mee-lang works with the site language and one translation language. The pages in these languages are not deleted: they stay in WordPress, but mee-lang does not connect or show them as translations. The old plugin is turned off at the end of the import; its data stays.', 'mee-lang' ), esc_html( implode( ', ', mee_lang_import_lingue_escluse() ) ) );
			?>
		</p></div>
	<?php endif; ?>
	<?php /* FINE-SOLO-PRO */ ?>

	<?php if ( isset( $presenti['weglot'] ) && current_user_can( 'manage_options' ) ) : ?>
		<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-importa-avvia" enctype="multipart/form-data">
			<input type="hidden" name="action" value="mee_lang_weglot_carica" />
			<?php wp_nonce_field( 'mee_lang_weglot_carica' ); ?>
			<p class="mee-lang-scelta">
				<label class="mee-lang-etichetta"><?php esc_html_e( 'Upload the files exported by Weglot', 'mee-lang' ); ?></label>
				<input type="file" name="mee_lang_weglot_file[]" multiple accept=".csv,.xliff,.xlf" />
			</p>
			<p class="mee-lang-azione">
				<button type="submit" class="button button-primary mee-lang-bottone mee-lang-bottone-grande mee-lang-cta">
					<?php esc_html_e( 'Upload', 'mee-lang' ); ?>
				</button>
			</p>
		</form>
	<?php endif; ?>

	<?php if ( array() !== $presenti ) : ?>

		<?php foreach ( $presenti as $codice => $dati ) : ?>
			<?php
			$prova       = isset( $prove[ $codice ] ) ? (array) $prove[ $codice ] : array();
			$ignote      = isset( $prova['ignote'] ) && is_array( $prova['ignote'] ) ? $prova['ignote'] : array();
			$ignote_post = isset( $prova['ignote_post'] ) ? (int) $prova['ignote_post'] : 0;
			$scatola     = 'mee-lang-importa-prova-' . $codice;
			$nome_fonte  = isset( $dati['nome'] ) ? (string) $dati['nome'] : strtoupper( $codice );
			?>
			<h2 class="mee-lang-titolo"><?php echo esc_html( sprintf( /* translators: %s: nome dell'altro plugin. */ __( 'What it would import from %s', 'mee-lang' ), $nome_fonte ) ); ?></h2>

			<p>
				<button type="button" class="button mee-lang-bottone mee-lang-bottone-prova"
					data-mee-lang-importa-prova="<?php echo esc_attr( $codice ); ?>"
					data-mee-lang-scatola="<?php echo esc_attr( $scatola ); ?>">
					<?php esc_html_e( 'Let\'s see what would be imported', 'mee-lang' ); ?>
				</button>
			</p>

			<div class="mee-lang-importa-prova" id="<?php echo esc_attr( $scatola ); ?>">
				<?php echo wp_kses_post( mee_lang_import_riassunto_prova( $prova ) ); ?>
			</div>

			<?php /* [11/11/2026] Ordine del titolare: dire che ci vuole qualche
			   minuto e che si puo' chiudere la pagina. */ ?>
			<?php
			$mee_lang_frase_lento = __( 'The import takes a few minutes. It keeps going on its own, so you can close this page and come back later.', 'mee-lang' );
			/* SOLO-PRO */ $mee_lang_frase_lento = __( 'The import takes a few minutes. It keeps going on its own, so you can close this page and come back later: when it is done the old plugin turns itself off.', 'mee-lang' ); /* FINE-SOLO-PRO */
			?>
			<p class="mee-lang-nota mee-lang-nota-import-lento"><?php echo esc_html( $mee_lang_frase_lento ); ?></p>
			<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-importa-avvia">
				<input type="hidden" name="action" value="mee_lang_import_avvia" />
				<input type="hidden" name="mee_lang_fonte" value="<?php echo esc_attr( $codice ); ?>" />
				<?php wp_nonce_field( 'mee_lang_import_avvia' ); ?>

				<?php if ( ! empty( $ignote ) ) : ?>
					<fieldset class="mee-lang-importa-lingue">
						<legend class="mee-lang-etichetta"><?php esc_html_e( 'Languages to confirm', 'mee-lang' ); ?></legend>
						<p class="mee-lang-nota"><?php esc_html_e( 'I don\'t recognize these languages: tell me what languages they are, or leave «Don\'t import this language»: those pages stay out of the import.', 'mee-lang' ); ?></p>
						<?php foreach ( $ignote as $codice_ignoto ) : ?>
							<?php $codice_ignoto = (string) $codice_ignoto; ?>
							<?php if ( '' === $codice_ignoto ) : ?>
								<?php continue; ?>
							<?php endif; ?>
							<p class="mee-lang-scelta">
								<label class="mee-lang-etichetta" for="mee-lang-importa-lingua-<?php echo esc_attr( $codice . '-' . $codice_ignoto ); ?>"><?php echo esc_html( $codice_ignoto ); ?></label>
								<select name="mee_lang_lingua[<?php echo esc_attr( $codice_ignoto ); ?>]" id="mee-lang-importa-lingua-<?php echo esc_attr( $codice . '-' . $codice_ignoto ); ?>" class="mee-lang-select">
									<option value=""><?php esc_html_e( 'Don\'t import this language', 'mee-lang' ); ?></option>
									<?php foreach ( mee_lang_lingue_disponibili() as $codice_lingua => $nome_lingua ) : ?>
										<option value="<?php echo esc_attr( $codice_lingua ); ?>"><?php echo esc_html( mee_lang_nome_tradotto( $codice_lingua ) ); ?></option>
									<?php endforeach; ?>
								</select>
							</p>
						<?php endforeach; ?>
						<?php if ( $ignote_post > 0 ) : ?>
							<?php /* Onesta': se non si conferma niente quelle pages restano fuori. NON si promette che arrivino lo stesso. */ ?>
							<p class="mee-lang-nota mee-lang-importa-ignote-fuori">
								<?php
								printf(
									/* translators: %d: quante pages restano fuori se non si conferma la lingua. */
									esc_html( _n( 'If you don\'t confirm anything, %d page stays out: I won\'t bring that page in.', 'If you don\'t confirm anything, %d pages stay out: I won\'t bring those pages in.', $ignote_post, 'mee-lang' ) ),
									(int) $ignote_post
								);
								?>
							</p>
						<?php endif; ?>
					</fieldset>
				<?php endif; ?>

<?php /* SOLO-PRO */ if ( mee_lang_lingue_secondarie() < 2 ) { /* FINE-SOLO-PRO */ ?>
<?php
$mee_lang_candidate = array();
$mee_lang_trovate   = mee_lang_lettore_chiama( $codice, 'lingue' );
foreach ( is_array( $mee_lang_trovate ) ? $mee_lang_trovate : array() as $mee_lang_cod => $mee_lang_dato ) {
	if ( (string) $mee_lang_cod !== mee_lang_sito() ) {
		$mee_lang_candidate[ (string) $mee_lang_cod ] = ( is_array( $mee_lang_dato ) && isset( $mee_lang_dato['nome'] ) ) ? (string) $mee_lang_dato['nome'] : (string) $mee_lang_cod;
	}
}
?>
<?php if ( count( $mee_lang_candidate ) > 1 ) : ?>
	<fieldset class="mee-lang-importa-lingue">
		<legend class="mee-lang-etichetta"><?php esc_html_e( 'Language to import', 'mee-lang' ); ?></legend>
		<p class="mee-lang-nota"><?php esc_html_e( 'mee-lang works with your site language and one translation language. Choose the language to import. Your other languages are not imported: their pages stay in WordPress as they are and their data stays in the old plugin. «Undo the import» turns the old plugin back on with everything as it was.', 'mee-lang' ); ?></p>
		<p class="mee-lang-scelta">
			<select name="mee_lang_tieni" id="mee-lang-tieni-<?php echo esc_attr( $codice ); ?>" class="mee-lang-select">
				<?php foreach ( $mee_lang_candidate as $mee_lang_cod => $mee_lang_nome ) : ?>
					<option value="<?php echo esc_attr( $mee_lang_cod ); ?>"><?php echo esc_html( $mee_lang_nome ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p class="mee-lang-nota"><?php echo esc_html( sprintf( /* translators: %d: how many languages of the old plugin are not imported. */ _n( 'The other %d language is not imported; it stays in the old plugin.', 'The other %d languages are not imported; they stay in the old plugin.', count( $mee_lang_candidate ) - 1, 'mee-lang' ), count( $mee_lang_candidate ) - 1 ) ); ?></p>
	</fieldset>
<?php endif; ?>
<?php
/* [23/11/2026] Revisione wordpress.org: se l'import cambia la lingua del sito si dice PRIMA. */
$mee_lang_base_fonte = function_exists( 'mee_lang_lettore_lingua_base' ) ? (string) mee_lang_lettore_lingua_base( $codice ) : '';
$mee_lang_base_wp    = function_exists( 'mee_lang_wplang_impostato' ) && function_exists( 'mee_lang_lingua_da_locale' ) ? (string) mee_lang_lingua_da_locale( '' !== mee_lang_wplang_impostato() ? mee_lang_wplang_impostato() : 'en_US' ) : '';
?>
<?php if ( '' !== $mee_lang_base_fonte && '' !== $mee_lang_base_wp && $mee_lang_base_fonte !== $mee_lang_base_wp ) : ?>
	<p class="mee-lang-nota"><?php echo esc_html( sprintf( /* translators: %s: language name. */ __( 'The default language of the old plugin is %s: the import sets the WordPress site language to it, so addresses stay as they are. «Undo the import» puts the setting back.', 'mee-lang' ), mee_lang_nome_tradotto( $mee_lang_base_fonte ) ) ); ?></p>
<?php endif; ?>
<p class="mee-lang-scelta">
	<input type="hidden" name="mee_lang_spegni_fonte" value="0" />
	<label><input type="checkbox" name="mee_lang_spegni_fonte" value="1" checked="checked" /> <?php esc_html_e( 'Turn off the old plugin and its add-ons when the import finishes (recommended)', 'mee-lang' ); ?></label>
</p>
<?php /* SOLO-PRO */ } /* FINE-SOLO-PRO */ ?>

				<?php /* [12/11/2026] Ordine del titolare: a import finito il bottone
				   «Import now» non deve piu' comparire, senno' sembra che l'import
				   non sia mai stato fatto. Il riquadro Import complete in cima
				   dice gia' che e' tutto a posto. */
				if ( ! $mee_lang_ultimo_finito /* SOLO-PRO */ || ! empty( $mee_lang_da_ricollegare ) /* FINE-SOLO-PRO */ ) : ?>
				<p class="mee-lang-azione">
					<button type="submit" class="button button-primary mee-lang-bottone mee-lang-bottone-grande mee-lang-cta">
						<?php esc_html_e( 'Import now', 'mee-lang' ); ?>
					</button>
				</p>
				<?php endif; ?>
			</form>
		<?php endforeach; ?>

	<?php endif; ?>

	<?php if ( is_array( $lavoro ) && ! empty( $lavoro['id'] ) ) : ?>
		<?php
		/* LA BARRA DELL'IMPORT: c'e' solo quando c'e' un lavoro in corso, e si
		   aggiorna da sola chiamando la rotta AJAX. Non blocca la page: la
		   persona puo' chiudere il pannello, il lavoro riprende quando torna. */
		$perc  = mee_lang_percentuale( (int) $lavoro['fatti'], (int) $lavoro['totale'] );
		$frase = function_exists( 'mee_lang_import_frase_stato' ) ? mee_lang_import_frase_stato( $lavoro ) : '';
		?>
		<div class="mee-lang-coda" id="mee-lang-importa"
			data-mee-lang-lavoro="<?php echo esc_attr( $lavoro['id'] ); ?>"
			data-mee-lang-fatti="<?php echo (int) $lavoro['fatti']; ?>"
			data-mee-lang-totale="<?php echo (int) $lavoro['totale']; ?>">
			<p class="mee-lang-coda-stato" id="mee-lang-importa-stato"><?php echo esc_html( $frase ); ?></p>
			<div class="mee-lang-barra mee-lang-barra-coda" role="progressbar"
				aria-valuemin="0" aria-valuemax="<?php echo (int) $lavoro['totale']; ?>"
				aria-valuenow="<?php echo (int) $lavoro['fatti']; ?>">
				<span class="mee-lang-barra-pieno" id="mee-lang-importa-pieno" style="width:<?php echo (int) $perc; ?>%"></span>
			</div>
			<p class="mee-lang-nota"><?php esc_html_e( 'The import continues on its own. You can even close this page: it resumes when you come back.', 'mee-lang' ); ?></p>
		</div>

		<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-inline">
			<input type="hidden" name="action" value="mee_lang_import_ferma" />
			<input type="hidden" name="mee_lang_lavoro" value="<?php echo esc_attr( $lavoro['id'] ); ?>" />
			<?php wp_nonce_field( 'mee_lang_import_ferma' ); ?>
			<button type="submit" class="button mee-lang-bottone"><?php esc_html_e( 'Stop the import', 'mee-lang' ); ?></button>
		</form>
	<?php endif; ?>

	<?php
	/* [31/10/2026] Senza un plugin da cui importare il riquadro non dice niente di vero
	   («le categorie (0) restano nella fonte»): non si mostra. */
	if ( array() !== $presenti ) {
		mee_lang_import_cosa_non_importo( $primo );
	}
	?>

	<?php
	/* [13/11/2026] L'elenco tiene i lavori finiti un giorno: dopo, il bottone spariva e l'import non si poteva
	   piu' annullare. Si mostra finche' c'e' un import non annullato (mee_lang_import_fatto / _lingue). */
	$mee_lang_import_da_annullare = array() !== (array) get_option( 'mee_lang_import_fatto', array() ) || array() !== (array) get_option( 'mee_lang_import_lingue', array() );
	?>
	<?php if ( array() !== (array) $elenco || $mee_lang_import_da_annullare ) : ?>
		<h2 class="mee-lang-titolo"><?php esc_html_e( 'Undo the import', 'mee-lang' ); ?><?php if ( function_exists( 'mee_lang_aiuto' ) ) { mee_lang_aiuto( 'importa' ); } ?></h2>
		<p class="mee-lang-spiega"><?php esc_html_e( 'It only removes mee-lang data. The other plugin\'s pages and translations stay where they are.', 'mee-lang' ); ?></p>
		<?php
		/* [12/11/2026] Un solo «Undo the import» per fonte, non uno per ogni
		   tentativo: dieci import lasciano dieci righe e la pagina diventa
		   illeggibile (visto sul sito del titolare). Si tiene il piu' recente. */
		$mee_lang_righe_annulla = array();
		foreach ( $elenco as $riga ) {
			if ( ! is_array( $riga ) ) {
				continue;
			}
			$mee_lang_chiave_fonte = isset( $riga['fonte'] ) ? (string) $riga['fonte'] : '';
			if ( isset( $mee_lang_righe_annulla[ $mee_lang_chiave_fonte ] ) ) {
				continue;
			}
			$mee_lang_righe_annulla[ $mee_lang_chiave_fonte ] = $riga;
		}
		if ( array() === $mee_lang_righe_annulla ) {
			/* Nessun lavoro nell'elenco: un bottone solo, l'azione annulla tutti gli import registrati. */
			$mee_lang_righe_annulla['tutti'] = array( 'id' => '' );
		}
		?>
		<?php foreach ( $mee_lang_righe_annulla as $riga ) : ?>
			<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-inline">
				<input type="hidden" name="action" value="mee_lang_import_annulla" />
				<input type="hidden" name="mee_lang_lavoro" value="<?php echo esc_attr( $riga['id'] ); ?>" />
				<?php wp_nonce_field( 'mee_lang_import_annulla' ); ?>
				<button type="submit" class="button mee-lang-bottone mee-lang-bottone-rifai"
					data-mee-lang-conferma="<?php echo esc_attr__( 'Cancel the import? It only removes mee-lang data. The other plugin\'s pages and translations stay where they are.', 'mee-lang' ); ?>">
					<?php esc_html_e( 'Undo the import', 'mee-lang' ); ?>
				</button>
			</form>
		<?php endforeach; ?>
	<?php endif; ?>

	<?php if ( array() !== $presenti ) : ?>
		<p class="mee-lang-nota mee-lang-importa-dopo">
			<?php
			$mee_lang_frase_dopo = __( 'At the end of the import the old plugin is turned off only if the box «Turn off the old plugin» is ticked. «Undo the import» turns it back on and puts everything back as it was.', 'mee-lang' );
			/* SOLO-PRO */ $mee_lang_frase_dopo = __( 'At the end of the import the old plugin turns itself off. «Undo the import» turns it back on and puts everything back as it was.', 'mee-lang' ); /* FINE-SOLO-PRO */
			echo esc_html( $mee_lang_frase_dopo );
			?>
		</p>
	<?php endif; ?>

	<?php
	/* [9/11/2026] Il controllo dei collegamenti sta QUI, in fondo, DOPO tutto
	   l'import: prima si importa, poi si controlla. E si vede SOLO se c'e'
	   almeno una lingua di traduzione: senza lingue non c'e' nessun
	   collegamento da controllare, e il bottone era solo una domanda senza
	   risposta ("a cosa serve?"). */
	$mee_lang_ha_lingue = false;
	if ( function_exists( 'mee_lang_lingue_attive' ) && function_exists( 'mee_lang_lingua_del_sito' ) ) {
		$mee_lang_sito_qui = (string) mee_lang_lingua_del_sito();
		foreach ( (array) mee_lang_lingue_attive() as $mee_lang_codice_qui ) {
			if ( (string) $mee_lang_codice_qui !== $mee_lang_sito_qui ) {
				$mee_lang_ha_lingue = true;
				break;
			}
		}
	}
	/* [24/11/2026] Ordine del titolare: la sezione resta, ma i bottoni "Fix"
	   inutili sono sostituiti da azioni vere: Apply, Create draft, Open page. */
	if ( $mee_lang_ha_lingue && function_exists( 'mee_lang_controllo_gruppi_html' ) ) {
		$mee_lang_controllo_html = mee_lang_controllo_gruppi_html();
		if ( '' !== (string) $mee_lang_controllo_html ) {
			echo '<h2 class="mee-lang-titolo">' . esc_html__( 'Translations to check', 'mee-lang' ) . '</h2>';
			echo $mee_lang_controllo_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML gia' ripulito riga per riga in controllo-gruppi.php.
		} else {
			echo '<h2 class="mee-lang-titolo">' . esc_html__( 'Translations to check', 'mee-lang' ) . '</h2>';
			echo '<div id="mee-lang-controllo-scatola"></div>';
			echo '<p><button type="button" id="mee-lang-controllo-carica" class="button button-primary">' . esc_html__( 'Check now', 'mee-lang' ) . '</button></p>';
			echo '<p class="mee-lang-nota" id="mee-lang-controllo-stato">' . esc_html__( 'It takes a minute on a large site. The page stays open.', 'mee-lang' ) . '</p>';
		}
	}
	?>
	<?php
}

/**
 * Il JavaScript della scheda Importa, come stringa: lo aggancia
 * `mee_lang_asset_pannello()` con wp_add_inline_script.
 *
 * Dentro NON c'e' nessuna frase in italiano e nessun indirizzo scritto a mano:
 * tutto arriva da `window.meeLangPannello`. Fa due cose sole:
 *  1. il bottone "Let\'s see what would be imported" chiede il preventivo alla rotta
 *     AJAX e mette la risposta nella sua scatola;
 *  2. la barra di avanzamento chiede un pezzo di lavoro finche' non e' finito.
 */
function mee_lang_js_importa() {
	return <<<'JS'
( function () {
	'use strict';

	var messaggi = window.meeLangPannello || {};
	if ( ! messaggi.ajaxUrl ) {
		return;
	}

	/* [23/11/2026] Revisione wordpress.org: l'import parte solo col clic su «Import now», mai da solo. */

	/* Le frasi arrivano da wp_localize_script con %1$d, %2$d: qui si
	   sostituiscono, cosi' nel JavaScript non c'e' italiano scritto a mano. */
	function frase( modello, valori ) {
		return String( modello || '' ).replace( /%(\d+)\$[ds]/g, function ( tutto, numero ) {
			var indice = parseInt( numero, 10 ) - 1;
			return ( valori[ indice ] === undefined ) ? tutto : valori[ indice ];
		} );
	}

	function chiama( azione, dati ) {
		var corpo = new window.FormData();
		corpo.append( 'action', azione );
		corpo.append( 'nonce', messaggi.nonceImport || '' );
		Object.keys( dati || {} ).forEach( function ( chiave ) {
			corpo.append( chiave, dati[ chiave ] );
		} );

		return window.fetch( messaggi.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: corpo
		} ).then( function ( risposta ) {
			return risposta.json();
		} );
	}

	/* 1. "Let\'s see what would be imported" (la prova a vuoto). */
	Array.prototype.forEach.call( document.querySelectorAll( '[data-mee-lang-importa-prova]' ), function ( bottone ) {
		var scatola = document.getElementById( bottone.getAttribute( 'data-mee-lang-scatola' ) || '' );
		if ( ! scatola ) {
			return;
		}

		bottone.addEventListener( 'click', function () {
			var fonte = bottone.getAttribute( 'data-mee-lang-importa-prova' ) || '';
			scatola.textContent = messaggi.importProvaInCorso || '';
			bottone.disabled = true;

			chiama( 'mee_lang_import_prova', { fonte: fonte } )
				.then( function ( risposta ) {
					bottone.disabled = false;
					if ( risposta && risposta.success && risposta.data && risposta.data.html ) {
						scatola.innerHTML = risposta.data.html;
						return;
					}
					scatola.textContent = messaggi.importErrore || '';
				} )
				.catch( function () {
					bottone.disabled = false;
					scatola.textContent = messaggi.importErrore || '';
				} );
		} );
	} );

	/* 2. La barra dell'import. */
	var barra = document.getElementById( 'mee-lang-importa' );
	if ( ! barra ) {
		return;
	}

	var stato  = document.getElementById( 'mee-lang-importa-stato' );
	var pieno  = document.getElementById( 'mee-lang-importa-pieno' );
	var lavoro = barra.getAttribute( 'data-mee-lang-lavoro' ) || '';
	var quanti = parseInt( messaggi.importQuanti || '25', 10 );
	var ogni   = parseInt( messaggi.importOgni || '2000', 10 );

	var fermato = false;
	window.addEventListener( 'beforeunload', function () {
		fermato = true;
	} );

	function disegna( dati ) {
		var fatti  = parseInt( dati.fatti || 0, 10 );
		var totale = parseInt( dati.totale || 0, 10 );
		var perc   = totale > 0 ? Math.round( fatti * 100 / totale ) : 0;

		if ( pieno ) {
			pieno.style.width = perc + '%';
		}
		if ( ! stato ) {
			return;
		}

		if ( 'finito' === dati.stato ) {
			stato.textContent = parseInt( dati.falliti || 0, 10 ) > 0
				? frase( messaggi.importFattoMale, [ fatti, parseInt( dati.falliti || 0, 10 ) ] )
				: frase( messaggi.importFatto, [ fatti, parseInt( dati.adottati || 0, 10 ) ] );
		} else if ( 'fermato' === dati.stato ) {
			stato.textContent = messaggi.importFermato || '';
		} else if ( dati.messaggio ) {
			stato.textContent = dati.messaggio;
		} else {
			stato.textContent = frase( messaggi.importAvanzamento, [ fatti, totale ] );
		}
	}

	function unPezzo() {
		if ( fermato ) {
			return;
		}

		chiama( 'mee_lang_import_pezzo', { lavoro: lavoro, quanti: quanti } )
			.then( function ( risposta ) {
				if ( ! risposta || ! risposta.success ) {
					if ( stato ) {
						stato.textContent = ( risposta && risposta.data && risposta.data.messaggio )
							? risposta.data.messaggio
							: ( messaggi.importErrore || '' );
					}
					return;
				}

				disegna( risposta.data || {} );

				if ( 'in_corso' === ( risposta.data || {} ).stato ) {
					window.setTimeout( unPezzo, ogni );
				} else if ( 'finito' === ( risposta.data || {} ).stato ) {
					/* [31/10/2026] Finito: si ricarica la scheda, cosi' si vede subito il risultato vero
					   (lingue accese, vecchio plugin spento). Prima restavano «Ferma l'import» e il menu
					   di Polylang finche' non si ricaricava a mano (srwebdemo). */
					window.setTimeout( function () {
						window.location.href = window.location.pathname + '?page=mee-lang&scheda=importa';
					}, 1500 );
				}
			} )
			.catch( function () {
				if ( stato ) {
					stato.textContent = messaggi.importErrore || '';
				}
			} );
	}

	window.setTimeout( unPezzo, ogni );
} )();
JS;
}

/**
 * [12/11/2026] Il JavaScript della colonna Noindex nella tabella: al cambio
 * della spunta manda subito la scelta via AJAX, e la spunta in testa le
 * segna o toglie tutte insieme. Non ci sono frasi scritte a mano: i valori
 * arrivano da meeLangPannello.
 */
function mee_lang_js_noindex() {
	return <<<'JS'
( function () {
	'use strict';
	var messaggi = window.meeLangPannello || {};
	if ( ! messaggi.ajaxUrl || ! messaggi.nonceNoindex ) {
		return;
	}
	function manda( input ) {
		var dati = new FormData();
		dati.append( 'action', 'mee_lang_noindex' );
		dati.append( 'nonce', messaggi.nonceNoindex );
		dati.append( 'post', input.getAttribute( 'data-mee-lang-post' ) );
		dati.append( 'val', input.checked ? '1' : '' );
		if ( typeof fetch === 'function' ) {
			fetch( messaggi.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: dati } );
		}
	}
	document.addEventListener( 'change', function ( e ) {
		if ( e.target && e.target.classList && e.target.classList.contains( 'mee-lang-noindex' ) ) {
			manda( e.target );
		}
	} );
	var tutte = document.getElementById( 'mee-lang-noindex-tutte' );
	if ( tutte ) {
		tutte.addEventListener( 'change', function () {
			var boxes = document.querySelectorAll( '.mee-lang-noindex' );
			boxes.forEach( function ( b ) {
				b.checked = tutte.checked;
				manda( b );
			} );
		} );
	}

	/* Il controllo "Translations to check": si carica in AJAX, senza
	   bloccare la pagina, e parte DA SOLO all'apertura (niente clic manuale). */
	var caricaControllo = document.getElementById( 'mee-lang-controllo-carica' );
	if ( caricaControllo ) {
		var avviaControllo = function () {
			var scatola = document.getElementById( 'mee-lang-controllo-scatola' );
			var stato = document.getElementById( 'mee-lang-controllo-stato' );
			caricaControllo.disabled = true;
			if ( stato ) { stato.textContent = messaggi.controlloInCorso; }
			var dati = new FormData();
			dati.append( 'action', 'mee_lang_controllo_gruppi_carica' );
			dati.append( 'nonce', messaggi.nonceControllo );
			if ( typeof fetch === 'function' ) {
				fetch( messaggi.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: dati } )
					.then( function ( r ) { return r.json(); } )
					.then( function ( d ) {
						if ( scatola && d && d.data && d.data.html ) {
							scatola.innerHTML = d.data.html;
							caricaControllo.style.display = 'none';
							if ( stato ) { stato.textContent = ''; }
						} else if ( d && d.success === false ) {
							caricaControllo.disabled = false;
							if ( stato ) { stato.textContent = ( d.data && d.data.messaggio ) ? d.data.messaggio : messaggi.controlloErrore; }
						} else if ( stato ) {
							stato.textContent = messaggi.controlloNiente;
						}
					} )
					.catch( function () {
						caricaControllo.disabled = false;
						if ( stato ) { stato.textContent = messaggi.controlloErrore; }
					} );
			}
		};
		caricaControllo.addEventListener( 'click', avviaControllo );
		avviaControllo();
	}
} )();
JS;
}

/**
 * La rotta AJAX che fa un pezzo di import e risponde con i numeri.
 *
 * Senza permesso si risponde `wp_send_json_error` con codice 403: **mai un
 * errore fatale**, mai una page bianca a meta' barra. Il gettone si controlla
 * per primo: un gettone scaduto e' un `wp_die` di WordPress.
 */
function mee_lang_import_pezzo_ajax() {
	check_ajax_referer( 'mee_lang_import', 'nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error(
			array( 'messaggio' => __( 'You don\'t have permission to make this change.', 'mee-lang' ) ),
			403
		);
	}

	if ( ! function_exists( 'mee_lang_import_un_pezzo' ) ) {
		wp_send_json_error(
			array( 'messaggio' => __( 'The import engine is not loaded yet.', 'mee-lang' ) ),
			500
		);
	}

	$id     = isset( $_POST['lavoro'] ) && is_scalar( $_POST['lavoro'] ) ? sanitize_text_field( wp_unslash( $_POST['lavoro'] ) ) : '';
	$quanti = isset( $_POST['quanti'] ) && is_scalar( $_POST['quanti'] ) ? abs( (int) $_POST['quanti'] ) : 25;
	if ( $quanti < 1 ) {
		$quanti = 1;
	}
	if ( $quanti > 50 ) {
		$quanti = 50;
	}

	wp_send_json_success( mee_lang_import_un_pezzo( $id, $quanti ) );
}

/**
 * La rotta AJAX del bottone "Let\'s see what would be imported": rifa' il preventivo e
 * risponde con il pezzo di HTML da mettere nella scatola.
 */
function mee_lang_import_prova_ajax() {
	check_ajax_referer( 'mee_lang_import', 'nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error(
			array( 'messaggio' => __( 'You don\'t have permission to make this change.', 'mee-lang' ) ),
			403
		);
	}

	if ( ! function_exists( 'mee_lang_import_prova' ) ) {
		wp_send_json_error(
			array( 'messaggio' => __( 'The import engine is not loaded yet.', 'mee-lang' ) ),
			500
		);
	}

	$fonte = isset( $_POST['fonte'] ) && is_scalar( $_POST['fonte'] ) ? sanitize_key( wp_unslash( $_POST['fonte'] ) ) : '';
	$prova = mee_lang_import_prova( $fonte );

	wp_send_json_success(
		array(
			'html'      => mee_lang_import_riassunto_prova( $prova ),
			'ignote'    => isset( $prova['ignote'] ) && is_array( $prova['ignote'] ) ? array_values( $prova['ignote'] ) : array(),
			'messaggio' => __( 'Here\'s what can be imported.', 'mee-lang' ),
		)
	);
}

/**
 * "Import now": avvia il lavoro a blocchi.
 *
 * La mappa delle lingue arriva dal modulo (`mee_lang_lingua[codice]`): l'utente
 * puo' confermare le lingue che non riconosciamo, o dire di non importarle. Una
 * lingua vuota vuol dire "non importare questa lingua", ed e' una scelta
 * legittima: i suoi membri si saltano e gli altri si adottano lo stesso.
 */
function mee_lang_import_avvia_azione() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You don\'t have permission to make this change.', 'mee-lang' ), 403 );
	}
	check_admin_referer( 'mee_lang_import_avvia' );

	/* Doppio clic su «Import now»: se un import gira gia', non se ne avvia un secondo. */
	if ( function_exists( 'mee_lang_import_in_corso' ) && mee_lang_import_in_corso() ) {
		mee_lang_torna_al_pannello( 'importa', 'import_in_corso' );
	}

	$fonte  = mee_lang_normalizza_codice( isset( $_POST['mee_lang_fonte'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_fonte'] ) ) : '' );
	$lingue = array();

	if ( isset( $_POST['mee_lang_lingua'] ) && is_array( $_POST['mee_lang_lingua'] ) ) {
		$confermate = array_map( 'sanitize_text_field', wp_unslash( $_POST['mee_lang_lingua'] ) );
		foreach ( (array) $confermate as $codice_fonte => $codice_nostro ) {
			if ( ! is_scalar( $codice_fonte ) || ! is_scalar( $codice_nostro ) ) {
				continue;
			}
			$chiave = sanitize_key( $codice_fonte );
			if ( '' === $chiave ) {
				continue;
			}
			$lingue[ $chiave ] = mee_lang_normalizza_codice( $codice_nostro );
		}
	}

	/* [15/11/2026] Una sola lingua di traduzione: quella scelta resta, le altre lingue attive del vecchio plugin non si importano. Nel Pro il campo non c'e. */
	if ( isset( $_POST['mee_lang_tieni'] ) ) {
		$tieni   = mee_lang_normalizza_codice( sanitize_key( wp_unslash( $_POST['mee_lang_tieni'] ) ) );
		$trovate = mee_lang_lettore_chiama( $fonte, 'lingue' );
		$mappa   = function_exists( 'mee_lang_import_mappa_lingue' ) ? mee_lang_import_mappa_lingue( $fonte ) : array();
		foreach ( (array) $mappa as $codice_fonte => $nostro ) {
			if ( '' !== $nostro && $nostro !== $tieni && $nostro !== mee_lang_sito() && is_array( $trovate ) && isset( $trovate[ $nostro ] ) ) {
				$lingue[ sanitize_key( (string) $codice_fonte ) ] = '';
			}
		}
	}

	if ( function_exists( 'mee_lang_import_ricorda_spegni' ) ) {
		mee_lang_import_ricorda_spegni( $fonte );
	}
	$lavoro = function_exists( 'mee_lang_import_avvia' ) ? mee_lang_import_avvia( $fonte, 25, array( 'lingue' => $lingue ) ) : array();

	if ( is_array( $lavoro ) && ! empty( $lavoro['id'] ) ) {
		mee_lang_torna_al_pannello( 'importa', 'import_avviato', array( 'mee_lang_lavoro' => (string) $lavoro['id'] ) );
	}

	mee_lang_torna_al_pannello( 'importa', 'import_niente' );
}

/**
 * "Carica i file esportati da Weglot": riceve uno o piu file CSV/XLIFF, li analizza
 * e salva le righe nel JSON degli upload (wp_upload_dir()/mee-lang/weglot-righe.json).
 */
function mee_lang_weglot_carica_azione() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You don\'t have permission to make this change.', 'mee-lang' ), 403 );
	}
	check_admin_referer( 'mee_lang_weglot_carica' );

	$raccolte = array();
	if ( isset( $_FILES['mee_lang_weglot_file'] ) && is_array( $_FILES['mee_lang_weglot_file'] ) ) {
		$nomi = isset( $_FILES['mee_lang_weglot_file']['name'] ) ? array_map( 'sanitize_file_name', wp_unslash( (array) $_FILES['mee_lang_weglot_file']['name'] ) ) : array();
		$tmp  = isset( $_FILES['mee_lang_weglot_file']['tmp_name'] ) ? (array) $_FILES['mee_lang_weglot_file']['tmp_name'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- server path: unslash would break it on Windows
		$err  = isset( $_FILES['mee_lang_weglot_file']['error'] ) ? array_map( 'absint', wp_unslash( (array) $_FILES['mee_lang_weglot_file']['error'] ) ) : array();
		$n    = count( $nomi );
		for ( $i = 0; $i < $n; $i++ ) {
			$errore = isset( $err[ $i ] ) ? (int) $err[ $i ] : UPLOAD_ERR_NO_FILE;
			if ( UPLOAD_ERR_OK !== $errore ) {
				continue;
			}
			$percorso_tmp = isset( $tmp[ $i ] ) ? (string) $tmp[ $i ] : '';
			$nome         = isset( $nomi[ $i ] ) ? (string) $nomi[ $i ] : '';
			if ( '' === $percorso_tmp || ! is_uploaded_file( $percorso_tmp ) ) {
				continue; /* solo file arrivati davvero col modulo */
			}
			$contenuto = @file_get_contents( $percorso_tmp );
			if ( ! is_string( $contenuto ) ) {
				continue;
			}
			$righe = function_exists( 'mee_lang_wg2_parse_file' ) ? mee_lang_wg2_parse_file( $contenuto, $nome ) : array();
			if ( is_array( $righe ) ) {
				$raccolte = array_merge( $raccolte, $righe );
			}
		}
	}
	$salvate = function_exists( 'mee_lang_wg2_salva_righe' ) ? (int) mee_lang_wg2_salva_righe( $raccolte, false ) : 0;

	if ( function_exists( 'mee_lang_torna_al_pannello' ) ) {
		if ( $salvate > 0 ) {
			mee_lang_torna_al_pannello( 'importa', 'weglot_caricato', array( 'mee_lang_quante' => $salvate ) );
		}
		mee_lang_torna_al_pannello( 'importa', 'import_niente' );
	}
}
/**
 * "Stop the job": ferma il lavoro di traduzione in corso (la coda). Le pagine
 * gia' tradotte restano dove sono.
 */
function mee_lang_coda_ferma_azione() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You don\'t have permission to make this change.', 'mee-lang' ), 403 );
	}
	check_admin_referer( 'mee_lang_coda_ferma' );

	$id    = isset( $_POST['mee_lang_lavoro'] ) && is_scalar( $_POST['mee_lang_lavoro'] ) ? sanitize_text_field( wp_unslash( $_POST['mee_lang_lavoro'] ) ) : '';
	$fatto = '' !== $id && function_exists( 'mee_lang_coda_ferma' ) && mee_lang_coda_ferma( $id );

	mee_lang_torna_al_pannello( 'traduci', $fatto ? 'coda_ferma' : 'non_valido' );
}

/**
 * "Ferma l'import": da quel momento il pezzo successivo non fa niente. Le
 * pages gia' importate restano dove sono.
 */
function mee_lang_import_ferma_azione() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You don\'t have permission to make this change.', 'mee-lang' ), 403 );
	}
	check_admin_referer( 'mee_lang_import_ferma' );

	$id    = isset( $_POST['mee_lang_lavoro'] ) && is_scalar( $_POST['mee_lang_lavoro'] ) ? sanitize_text_field( wp_unslash( $_POST['mee_lang_lavoro'] ) ) : '';
	$fatto = function_exists( 'mee_lang_import_ferma' ) && mee_lang_import_ferma( $id );

	mee_lang_torna_al_pannello( 'importa', $fatto ? 'import_fermato' : 'import_niente' );
}

/**
 * "Annulla l'import": toglie SOLO i nostri tre meta dalle pages registrate in
 * tutti i lavori registrati. Non tocca i post, i loro contenuti, ne' i dati dell'altro
 * plugin: la fonte e' la rete di sicurezza, e resta.
 */
function mee_lang_import_annulla_azione() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You don\'t have permission to make this change.', 'mee-lang' ), 403 );
	}
	check_admin_referer( 'mee_lang_import_annulla' );

	$id    = isset( $_POST['mee_lang_lavoro'] ) && is_scalar( $_POST['mee_lang_lavoro'] ) ? sanitize_text_field( wp_unslash( $_POST['mee_lang_lavoro'] ) ) : '';
	/* [13/11/2026] Ordine del titolare: dopo «Undo the import» non deve restare nessun gruppo «already imported».
	   Il bottone e' uno solo (12/11) ma gli import registrati possono essere piu' d'uno: si annullano TUTTI,
	   se no le pagine dell'altro import tengono i meta di mee-lang e il nuovo import le salta. */
	$esito = array( 'toccati' => 0, 'puliti' => 0 );
	if ( function_exists( 'mee_lang_import_annulla' ) ) {
		$mee_lang_da_annullare = array_merge(
			array( $id ),
			array_keys( (array) get_option( 'mee_lang_import_toccati', array() ) ),
			array_keys( (array) get_option( 'mee_lang_import_lingue', array() ) )
		);
		foreach ( array_unique( array_filter( array_map( 'strval', $mee_lang_da_annullare ) ) ) as $mee_lang_id_annulla ) {
			$mee_lang_uno = mee_lang_import_annulla( $mee_lang_id_annulla );
			if ( is_array( $mee_lang_uno ) ) {
				$esito['toccati'] += isset( $mee_lang_uno['toccati'] ) ? (int) $mee_lang_uno['toccati'] : 0;
				$esito['puliti']  += isset( $mee_lang_uno['puliti'] ) ? (int) $mee_lang_uno['puliti'] : 0;
			}
		}
	}
	/* [13/11/2026] Sulla copia di Breed il registro delle pagine toccate era vuoto: l'undo puliva 0 pagine e
	   restavano 56 gruppi «already imported». Rete di sicurezza: si tolgono i meta di mee-lang da ogni pagina
	   che sta in un gruppo della fonte (WPML, Polylang...). La fonte non si tocca; le pagine nate in mee-lang
	   fuori dalla fonte non sono nei suoi gruppi e restano come sono. */
	if ( function_exists( 'mee_lang_import_fonti' ) && function_exists( 'mee_lang_lettore_gruppi' ) && function_exists( 'mee_lang_import_id_del_gruppo' ) && function_exists( 'mee_lang_import_meta_nostri' ) ) {
		foreach ( (array) mee_lang_import_fonti() as $mee_lang_fonte => $mee_lang_dati_fonte ) {
			if ( empty( $mee_lang_dati_fonte['presente'] ) ) {
				continue;
			}
			$mee_lang_da = 0;
			for ( $mee_lang_giro = 0; $mee_lang_giro < 200; $mee_lang_giro++ ) {
				$mee_lang_gruppi = mee_lang_lettore_gruppi( (string) $mee_lang_fonte, $mee_lang_da, 200 );
				if ( ! is_array( $mee_lang_gruppi ) || array() === $mee_lang_gruppi ) {
					break;
				}
				foreach ( $mee_lang_gruppi as $mee_lang_gruppo ) {
					foreach ( (array) mee_lang_import_id_del_gruppo( $mee_lang_gruppo ) as $mee_lang_pid ) {
						$mee_lang_tolto = false;
						foreach ( mee_lang_import_meta_nostri() as $mee_lang_chiave ) {
							if ( delete_post_meta( (int) $mee_lang_pid, (string) $mee_lang_chiave ) ) {
								$mee_lang_tolto = true;
							}
						}
						if ( $mee_lang_tolto ) {
							$esito['toccati']++;
							$esito['puliti']++;
						}
					}
				}
				$mee_lang_da += 200;
			}
		}
	}

	mee_lang_torna_al_pannello( 'importa', 'import_annullato', array( 'mee_lang_quante' => (int) $esito['puliti'] ) );
}

/* -------------------------------------------------------------------------
 * Azioni (nonce + permessi su ognuna)
 * ---------------------------------------------------------------------- */

/**
 * Torna al pannello con un messaggio. Si usa sempre questa: l'indirizzo e'
 * fisso e i valori che ci mettiamo sono codici nostri, mai testo libero.
 */
function mee_lang_torna_al_pannello( $scheda, $esito, $extra = array() ) {
	/* [8/11/2026] Ogni azione che cambia qualcosa (import, correzione, collegamento)
	   passa di qui: si butta via il risultato del controllo gruppi, cosi' la
	   page dopo mostra lo stato nuovo e non quello in cache. */
	if ( function_exists( 'mee_lang_controllo_cache_pulisci' ) ) {
		mee_lang_controllo_cache_pulisci();
	}
	$argomenti = array_merge(
		array(
			'page'            => mee_lang_slug_pannello(),
			'scheda'          => $scheda,
			'mee_lang_esito'  => $esito,
		),
		(array) $extra
	);
	$indirizzo = add_query_arg( $argomenti, admin_url( 'admin.php' ) );
	wp_safe_redirect( $indirizzo );
	exit;
}

/**
 * Aggiunge o toglie una lingua dalle attive.
 *
 * Arriva da admin-post.php (non da ajax): non c'e' nessuna chiamata di rete,
 * la page si ricarica e basta. Il gettone e il permesso si controllano qui,
 * prima di toccare qualunque cosa.
 */
function mee_lang_salva_lingue() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You don\'t have permission to make this change.', 'mee-lang' ), 403 );
	}
	check_admin_referer( 'mee_lang_salva_lingue' );

	$azione = mee_lang_normalizza_codice( isset( $_POST['mee_lang_azione'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_azione'] ) ) : '' );

	/* [11/11/2026] Quali lingue rivedere prima di pubblicare. */
	if ( 'rivedere' === $azione ) {
		/* [11/11/2026] Per ogni lingua: niente da rivedere, solo le traduzioni
		   automatiche, oppure tutto quello scritto in quella lingua. */
		$scelte = isset( $_POST['mee_lang_rivedi'] ) ? (array) wp_unslash( $_POST['mee_lang_rivedi'] ) : array();
		$solo_auto = array();
		$tutto     = array();
		foreach ( $scelte as $codice_lingua => $scelta ) {
			$codice_lingua = mee_lang_normalizza_codice( sanitize_key( (string) $codice_lingua ) );
			$scelta        = sanitize_key( (string) $scelta );
			if ( '' === $codice_lingua ) {
				continue;
			}
			if ( 'automatiche' === $scelta ) {
				$solo_auto[] = $codice_lingua;
			} elseif ( 'tutto' === $scelta ) {
				$tutto[] = $codice_lingua;
			}
		}
		update_option( 'mee_lang_lingue_da_rivedere', array_values( array_unique( $solo_auto ) ) );
		update_option( 'mee_lang_lingue_rivedi_tutto', array_values( array_unique( $tutto ) ) );
		wp_safe_redirect( add_query_arg( array( 'page' => mee_lang_slug_pannello(), 'scheda' => 'traduci', 'fatto' => 'rivedere' ), admin_url( 'admin.php' ) ) );
		exit;
	}
	$codice = mee_lang_normalizza_codice( isset( $_POST['mee_lang_codice'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_codice'] ) ) : '' );
	$prima  = mee_lang_elenco_archiviato();
	$esito  = 'non_valida';

	if ( 'aggiungi' === $azione ) {
		$esito = mee_lang_motivo_rifiuto( $codice, $prima );
		if ( '' === $esito ) {
			$esito = 'aggiunta';
		}
		$dopo = mee_lang_aggiungi_lingua( $codice, $prima );
		if ( $dopo !== $prima ) {
			update_option( 'mee_lang_lingue', $dopo );
		}
	} elseif ( 'togli' === $azione ) {
		$dopo = mee_lang_togli_lingua( $codice, $prima );
		if ( $dopo !== $prima ) {
			update_option( 'mee_lang_lingue', $dopo );
			$esito = 'tolta';
		} else {
			$esito = ( $codice === mee_lang_sito() ) ? 'base' : 'non_valida';
		}
	}

	mee_lang_torna_al_pannello( 'lingue', $esito );
}

/**
 * Salva le impostazioni.
 *
 * La chiave API ha una regola sua, ed e' la regola piu' importante di questa
 * funzione: **se il campo arriva vuoto, la chiave salvata RESTA**. Il pannello
 * non ristampa mai la chiave (si vedono solo i puntini), quindi un campo vuoto
 * vuol dire "non l'ho toccata", non "cancellala". Senza questa riga, salvare il
 * modello o il glossario butterebbe via la chiave del cliente.
 *
 * La "Prova la chiave" non passa piu' da qui: ha il suo bottone e la sua rotta
 * AJAX (`mee_lang_prova_fornitore`), cosi' il cliente vede subito l'esito senza
 * ricaricare e senza salvare.
 */
function mee_lang_salva_impostazioni() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You don\'t have permission to make this change.', 'mee-lang' ), 403 );
	}
	check_admin_referer( 'mee_lang_salva_impostazioni' );

	$fornitori = mee_lang_fornitori_pannello();
	$servizio  = mee_lang_normalizza_codice( isset( $_POST['mee_lang_fornitore'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_fornitore'] ) ) : '' );
	if ( ! isset( $fornitori[ $servizio ] ) ) {
		$servizio = 'manuale';
	}

	$chiave = isset( $_POST['mee_lang_chiave_api'] ) ? sanitize_text_field( wp_unslash( $_POST['mee_lang_chiave_api'] ) ) : '';
	$modello = isset( $_POST['mee_lang_modello'] ) ? sanitize_text_field( wp_unslash( $_POST['mee_lang_modello'] ) ) : '';
	$glossario = isset( $_POST['mee_lang_glossario'] ) ? sanitize_textarea_field( wp_unslash( $_POST['mee_lang_glossario'] ) ) : '';

	/* SOLO-PRO */
	/* [10/11/2026] La chiave di licenza si salva dallo stesso form delle
	   impostazioni: se c'e', si valida subito col server (come mee-class). */
	if ( isset( $_POST['mee_lang_licence_key'] ) && function_exists( 'mee_lang_licenza_valida_chiave' ) ) {
		$chiave_licenza = sanitize_text_field( wp_unslash( $_POST['mee_lang_licence_key'] ) );
		if ( '' !== $chiave_licenza ) {
			mee_lang_licenza_valida_chiave( $chiave_licenza );
		}
	}
	/* FINE-SOLO-PRO */

	/* [11/11/2026] «Language for this key» tolto: la chiave traduce tutte le
	   lingue, e quel campo faceva credere il contrario. */
	$lingua_chiave = mee_lang_lingua_valida( '', mee_lang_sito() );

	update_option( 'mee_lang_fornitore', $servizio );
	update_option( 'mee_lang_modello', $modello );
	update_option( 'mee_lang_glossario', $glossario );
	update_option( 'mee_lang_lingua_chiave', $lingua_chiave );
	update_option( 'mee_lang_woocommerce', empty( $_POST['mee_lang_woocommerce'] ) ? 0 : 1 );
	/* [28/10/2026] «Subito» solo se l'utente l'ha scelto lui; ogni altro valore e' «bozza». */
	update_option( 'mee_lang_quando_pronta', ( isset( $_POST['mee_lang_quando_pronta'] ) && 'subito' === sanitize_key( wp_unslash( $_POST['mee_lang_quando_pronta'] ) ) ) ? 'subito' : 'bozza' );
	update_option( 'mee_lang_selettore_nel_menu', empty( $_POST['mee_lang_selettore_nel_menu'] ) ? 0 : 1 );
	/* [12/11/2026] Il codice di verifica di Google Search Console: solo il codice, non il tag intero. */
	update_option( 'mee_lang_google_verifica', isset( $_POST['mee_lang_google_verifica'] ) ? sanitize_text_field( wp_unslash( $_POST['mee_lang_google_verifica'] ) ) : '' );
	update_option( 'mee_lang_ascolto_attivo', empty( $_POST['mee_lang_ascolto_attivo'] ) ? 0 : 1 );
	/* [26/10/2026] Ordine del titolare: il selettore deve essere opzionale e personalizzabile. */
	update_option( 'mee_lang_selettore_bandiere', empty( $_POST['mee_lang_selettore_bandiere'] ) ? 0 : 1 );
	update_option( 'mee_lang_selettore_nomi', empty( $_POST['mee_lang_selettore_nomi'] ) ? 0 : 1 );
	$mee_grandezza = isset( $_POST['mee_lang_selettore_grandezza'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_selettore_grandezza'] ) ) : 'normale';
	update_option( 'mee_lang_selettore_grandezza', 'grande' === $mee_grandezza ? 'grande' : 'normale' );
	update_option( 'mee_lang_selettore_footer', empty( $_POST['mee_lang_selettore_footer'] ) ? 0 : 1 );
	/* [31/10/2026] Tendina o affiancate, nome nella sua lingua o in quella della page. */
	update_option( 'mee_lang_selettore_forma', ( isset( $_POST['mee_lang_selettore_forma'] ) && 'tendina' === sanitize_key( wp_unslash( $_POST['mee_lang_selettore_forma'] ) ) ) ? 'tendina' : 'affiancate' );
	update_option( 'mee_lang_selettore_nome_in', ( isset( $_POST['mee_lang_selettore_nome_in'] ) && 'visitatore' === sanitize_key( wp_unslash( $_POST['mee_lang_selettore_nome_in'] ) ) ) ? 'visitatore' : 'sua' );
	update_option( 'mee_lang_selettore_scritta', ( isset( $_POST['mee_lang_selettore_scritta'] ) && 'sigla' === sanitize_key( wp_unslash( $_POST['mee_lang_selettore_scritta'] ) ) ) ? 'sigla' : 'nome' );
	update_option( 'mee_lang_selettore_evidenzia', isset( $_POST['mee_lang_selettore_evidenzia'] ) ? 1 : 0 );

	/* La chiave si scrive SOLO se ne e' arrivata una nuova. Un campo vuoto
	   lascia quella che c'e'. */
	if ( '' !== trim( $chiave ) ) {
		update_option( 'mee_lang_chiave_api', $chiave );
		if ( function_exists( 'current_time' ) ) {
			update_option( 'mee_lang_chiave_quando', (string) current_time( 'd/m/Y' ) );
		} else {
			update_option( 'mee_lang_chiave_quando', gmdate( 'd/m/Y' ) );
		}
	}

	$esito = 'salvate';
	if ( isset( $_POST['mee_lang_prova'] ) ) {
		$esito = 'prova';
	}

	mee_lang_torna_al_pannello( 'impostazioni', $esito );
}

/**
 * Il pulsante "Translate ora" (tutte le copie mancanti) e il pulsante "Translate"
 * di una riga sola.
 *
 * Non chiama nessuna API: crea la copia con mee_lang_crea_traduzione(), che e'
 * la stessa funzione che usera' la traduzione automatica quando arrivera'.
 */
function mee_lang_traduci_azione() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You don\'t have permission to make this change.', 'mee-lang' ), 403 );
	}
	check_admin_referer( 'mee_lang_traduci' );

	$azione = mee_lang_normalizza_codice( isset( $_POST['mee_lang_azione'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_azione'] ) ) : '' );

	/* [11/11/2026] Quali lingue rivedere prima di pubblicare. */
	if ( 'rivedere' === $azione ) {
		$scelte = isset( $_POST['mee_lang_da_rivedere'] ) ? (array) wp_unslash( $_POST['mee_lang_da_rivedere'] ) : array();
		$buone  = array();
		foreach ( $scelte as $scelta ) {
			$codice_scelto = mee_lang_normalizza_codice( sanitize_key( (string) $scelta ) );
			if ( '' !== $codice_scelto ) {
				$buone[] = $codice_scelto;
			}
		}
		update_option( 'mee_lang_lingue_da_rivedere', array_values( array_unique( $buone ) ) );
		wp_safe_redirect( add_query_arg( array( 'page' => mee_lang_slug_pannello(), 'scheda' => 'lingue', 'fatto' => 'rivedere' ), admin_url( 'admin.php' ) ) );
		exit;
	}
	$tipo   = mee_lang_tipo_contenuto_valido( isset( $_POST['mee_lang_tipo'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_tipo'] ) ) : '' );
	$da     = mee_lang_lingua_valida( isset( $_POST['mee_lang_da'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_da'] ) ) : '', mee_lang_sito() );
	$lingua = mee_lang_lingua_valida( isset( $_POST['mee_lang_lingua'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_lingua'] ) ) : '' );

	$ritorno = array(
		'cosa' => $tipo,
		'da'   => $da,
		'a'    => $lingua,
	);

	/* [11/11/2026] Ordine del titolare: «from English to English» deve essere
	   impossibile. Non si traduce una lingua in se stessa, nemmeno partendo da
	   una traduzione: si torna indietro senza fare danni. */
	if ( '' === $lingua || $lingua === mee_lang_sito() || $lingua === $da ) {
		mee_lang_torna_al_pannello( 'traduci', 'non_tradotta', $ritorno );
	}

	/* LA STRADA NUOVA, e viene PRIMA: se c'e' un fornitore pronto e il cliente
	   non ha tolto la spunta, il lavoro a blocchi si avvia SUBITO. Non si
	   aspettano le copie: le fa il lavoro, una page per volta, come chiede il
	   compito ("per ogni page: crea la copia, traduce i segmenti, salva"). */
	$vuole_automatica = isset( $_POST['mee_lang_automatica'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['mee_lang_automatica'] ) );
	$pronto           = function_exists( 'mee_lang_fornitore_pronto' ) && mee_lang_fornitore_pronto();

	if ( $pronto && $vuole_automatica && function_exists( 'mee_lang_coda_crea' ) ) {
		$lavoro = mee_lang_coda_crea( $tipo, $lingua, 200 );
		if ( is_array( $lavoro ) && ! empty( $lavoro['id'] ) ) {
			$ritorno['mee_lang_lavoro'] = (string) $lavoro['id'];
			mee_lang_torna_al_pannello( 'traduci', 'coda', $ritorno );
		}
		/* Niente da mettere in coda (era tutto gia' tradotto): si dice che non
		   c'era niente da fare, senza fingere di aver avviato un lavoro. */
		mee_lang_torna_al_pannello( 'traduci', 'niente', $ritorno );
	}

	/* Il fornitore NON c'e' (o il cliente ha tolto la spunta): si creano solo
	   le copie. E' il ripiego del compito: le pages si creano vuote e le
	   scrive il cliente. */
	if ( ! function_exists( 'mee_lang_crea_traduzione' ) ) {
		mee_lang_torna_al_pannello( 'traduci', 'non_tradotta', $ritorno );
	}

	$fatte    = 0;
	$tentate  = 0;

	if ( 'uno' === $azione ) {
		$id = isset( $_POST['mee_lang_post'] ) ? (int) $_POST['mee_lang_post'] : 0;
		if ( $id > 0 && ! mee_lang_gia_tradotto( $id, $lingua ) ) {
			$tentate = 1;
			if ( mee_lang_crea_traduzione( $id, $lingua ) ) {
				$fatte = 1;
			}
		}
	} else {
		foreach ( mee_lang_contenuti_da_tradurre( $tipo, $da ) as $contenuto ) {
			$id = isset( $contenuto->ID ) ? (int) $contenuto->ID : 0;
			if ( $id <= 0 || mee_lang_gia_tradotto( $id, $lingua ) ) {
				continue;
			}
			$tentate++;
			if ( mee_lang_crea_traduzione( $id, $lingua ) ) {
				$fatte++;
			}
		}
	}

	$ritorno['mee_lang_quante'] = $fatte;

	/* Copie fatte e nessun fornitore collegato: si dice CHIARAMENTE che la
	   traduzione automatica non c'e' e che le pages si scrivono a mano. E'
	   una scelta legittima, non un guasto. */
	if ( $fatte > 0 ) {
		mee_lang_torna_al_pannello( 'traduci', 'copie', $ritorno );
	}

	/* Nessuna copia tentata = era tutto gia' tradotto: non e' un errore. */
	mee_lang_torna_al_pannello( 'traduci', 0 === $tentate ? 'niente_da_tradurre' : 'non_tradotta', $ritorno );
}

/**
 * Il parametro di ritorno della scheda Translate: cosa si sta traducendo, da dove
 * e verso dove. Serve a tornare sulla stessa schermata dopo un'azione.
 */
function mee_lang_ritorno_traduci() {
	return array(
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce already verified by the calling function
		'cosa' => mee_lang_tipo_contenuto_valido( isset( $_POST['mee_lang_tipo'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_tipo'] ) ) : '' ),
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce already verified by the calling function
		'da'   => mee_lang_lingua_valida( isset( $_POST['mee_lang_da'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_da'] ) ) : '', mee_lang_sito() ),
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce already verified by the calling function
		'a'    => mee_lang_lingua_valida( isset( $_POST['mee_lang_lingua'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_lingua'] ) ) : '' ),
	);
}

/**
 * L'ID della copia da aggiornare, se arriva dal modulo. 0 se manca o se non e'
 * un numero: un ID storto non deve far toccare la page sbagliata.
 */
function mee_lang_id_dal_modulo() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce already verified by the calling function
	return isset( $_POST['mee_lang_post'] ) ? (int) $_POST['mee_lang_post'] : 0;
}

/**
 * Il pulsante "Translate" di una riga: crea la copia completa (foto e
 * impagezione comprese) con mee_lang_crea_traduzione().
 *
 * E' la stessa strada del "Translate ora", ma su UNA riga sola: dopo il lavoro si
 * torna sulla scheda Translate con il messaggio, cosi' la persona vede subito la
 * pastiglia nuova senza ricaricare a mano.
 */
function mee_lang_traduci_copia_azione() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You don\'t have permission to make this change.', 'mee-lang' ), 403 );
	}
	check_admin_referer( 'mee_lang_traduci_copia' );

	$ritorno = mee_lang_ritorno_traduci();
	$lingua  = $ritorno['a'];
	$id      = mee_lang_id_dal_modulo();

	/* Senza la lingua giusta, senza l'ID o senza la funzione di scrittura non si
	   crea niente: si torna indietro col messaggio, senza fare danni. */
	if ( '' === $lingua || $lingua === mee_lang_sito() || $id <= 0 || ! function_exists( 'mee_lang_crea_traduzione' ) ) {
		mee_lang_torna_al_pannello( 'traduci', 'non_tradotta', $ritorno );
	}

	/* [9/11/2026] Ordine del titolare: premendo Translate si apre SUBITO l'editor
	   di WordPress della pagina da tradurre, con l'inglese sopra e l'italiano
	   sotto. Niente stanza, niente elenco: solo l'editor. */
	$copia_id = 0;
	if ( mee_lang_gia_tradotto( $id, $lingua ) ) {
		if ( function_exists( 'mee_lang_id_copia' ) ) {
			$copia_id = (int) mee_lang_id_copia( $id, $lingua );
		}
	} elseif ( function_exists( 'mee_lang_crea_traduzione' ) ) {
		$copia_id = (int) mee_lang_crea_traduzione( $id, $lingua );
	}

	if ( $copia_id > 0 ) {
		/* L'editor di WordPress normale: il riquadro di traduzione sta dentro,
		   sotto il testo, registrato da editor-metabox.php. */
		/* [13/11/2026] Dopo la creazione (o la coda) si arriva sempre all'editor normale della copia. */
		$link_editor = get_edit_post_link( $copia_id, 'raw' );
		wp_safe_redirect( $link_editor ? $link_editor : admin_url( 'post.php?post=' . $copia_id . '&action=edit' ) );
		exit;
	}

	$ritorno['mee_lang_quante'] = 0;
	mee_lang_torna_al_pannello( 'traduci', 'non_tradotta', $ritorno );
}

/**
 * Il bottone "Update photos and layout": il modo SICURO.
 *
 * Chiama mee_lang_aggiorna_struttura() (relazioni.php), che ricopia foto,
 * template e tassonomie e NON tocca il titolo ne' il testo scritti a mano.
 *
 * mee_lang_aggiorna_struttura() la sta scrivendo lo scrittore A in questo
 * momento: la chiamata e' protetta col function_exists(). Se non c'e' ancora,
 * l'azione non tocca niente e lo dice col messaggio "Non c'era niente da
 * aggiornare": meglio di un errore fatale in faccia al ristoratore.
 */
function mee_lang_aggiorna_azione() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You don\'t have permission to make this change.', 'mee-lang' ), 403 );
	}
	check_admin_referer( 'mee_lang_aggiorna' );

	$ritorno = mee_lang_ritorno_traduci();
	$id      = mee_lang_id_dal_modulo();

	if ( $id <= 0 || ! function_exists( 'mee_lang_aggiorna_struttura' ) ) {
		mee_lang_torna_al_pannello( 'traduci', 'niente', $ritorno );
	}

	if ( mee_lang_aggiorna_struttura( $id ) ) {
		mee_lang_torna_al_pannello( 'traduci', 'aggiornata', $ritorno );
	}
	mee_lang_torna_al_pannello( 'traduci', 'niente', $ritorno );
}

/**
 * Il bottone "Rifai da capo": il modo che DISTRUGGE la traduzione scritta a mano.
 *
 * Chiama mee_lang_rifai_copia() (relazioni.php), che riscrive titolo e contenuto
 * dalla lingua base. La conferma la chiede il JavaScript prima di mandare il
 * modulo (vedi data-mee-lang-conferma e assets/js/pannello.js): qui non si
 * chiede niente, si esegue quello che l'utente ha gia' confermato. Anche qui la
 * chiamata e' protetta: se la funzione non c'e' ancora non si distrugge niente.
 */
function mee_lang_rifai_azione() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You don\'t have permission to make this change.', 'mee-lang' ), 403 );
	}
	check_admin_referer( 'mee_lang_rifai' );

	$ritorno = mee_lang_ritorno_traduci();
	$id      = mee_lang_id_dal_modulo();

	if ( $id <= 0 || ! function_exists( 'mee_lang_rifai_copia' ) ) {
		mee_lang_torna_al_pannello( 'traduci', 'niente', $ritorno );
	}

	if ( mee_lang_rifai_copia( $id ) ) {
		mee_lang_torna_al_pannello( 'traduci', 'rifatta', $ritorno );
	}
	mee_lang_torna_al_pannello( 'traduci', 'niente', $ritorno );
}

/**
 * Il bottone "Save the texts" della scheda SEO: titolo e descrizione di UNA
 * page in UNA lingua.
 *
 * Arriva da admin-post.php (niente ajax): il gettone e il permesso si
 * controllano qui, prima di toccare qualunque cosa. La chiamata al motore
 * (mee_lang_seo_salva) e' protetta col function_exists(): se seo.php non c'e'
 * ancora si torna indietro col messaggio, senza errori fatali.
 */
function mee_lang_salva_seo_azione() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You don\'t have permission to make this change.', 'mee-lang' ), 403 );
	}
	check_admin_referer( 'mee_lang_salva_seo' );

	$post_id = isset( $_POST['mee_lang_post'] ) ? (int) $_POST['mee_lang_post'] : 0;
	$lingua  = mee_lang_lingua_valida( isset( $_POST['mee_lang_lingua'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_lingua'] ) ) : '' );
	$titolo  = isset( $_POST['mee_lang_seo_titolo'] ) ? sanitize_text_field( wp_unslash( $_POST['mee_lang_seo_titolo'] ) ) : '';
	$descr   = isset( $_POST['mee_lang_seo_descrizione'] ) ? sanitize_textarea_field( wp_unslash( $_POST['mee_lang_seo_descrizione'] ) ) : '';

	$ritorno = array(
		'cosa' => mee_lang_tipo_contenuto_valido( isset( $_POST['mee_lang_cosa'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_cosa'] ) ) : '' ),
		'a'    => $lingua,
		'apri' => $post_id,
	);

	/* Senza ID, senza lingua o senza motore non si scrive niente: si torna
	   indietro col messaggio, che e' meglio di un errore fatale. */
	if ( $post_id <= 0 || '' === $lingua || ! function_exists( 'mee_lang_seo_salva' ) ) {
		mee_lang_torna_al_pannello( 'seo', 'seo_niente', $ritorno );
	}

	/* Due campi vuoti non sono un salvataggio: e' la persona che ha aperto la
	   riga e non ha scritto niente. */
	if ( '' === $titolo && '' === $descr ) {
		mee_lang_torna_al_pannello( 'seo', 'seo_niente', $ritorno );
	}

	if ( mee_lang_seo_salva( $post_id, $lingua, $titolo, $descr ) ) {
		mee_lang_torna_al_pannello( 'seo', 'seo_salvato', $ritorno );
	}
	mee_lang_torna_al_pannello( 'seo', 'seo_niente', $ritorno );
}

/**
 * Il bottone "Save the alt texts" della scheda SEO: l'alt delle foto, una riga per
 * lingua.
 *
 * I campi arrivano come mee_lang_alt[ID_foto][lingua]. Ogni valore passa da
 * sanitize_text_field e ogni lingua da mee_lang_lingua_valida(): una lingua
 * inventata mandata a mano non entra. Anche qui la chiamata al motore e'
 * protetta col function_exists().
 */
function mee_lang_salva_alt_azione() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You don\'t have permission to make this change.', 'mee-lang' ), 403 );
	}
	check_admin_referer( 'mee_lang_salva_alt' );

	$post_id = isset( $_POST['mee_lang_post'] ) ? (int) $_POST['mee_lang_post'] : 0;
	$lingua  = mee_lang_lingua_valida( isset( $_POST['mee_lang_lingua'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_lingua'] ) ) : '' );

	$ritorno = array(
		'cosa' => mee_lang_tipo_contenuto_valido( isset( $_POST['mee_lang_cosa'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_cosa'] ) ) : '' ),
		'a'    => $lingua,
		'apri' => $post_id,
	);

	$salvati = 0;
	if ( $post_id > 0 && function_exists( 'mee_lang_alt_salva' ) && isset( $_POST['mee_lang_alt'] ) && is_array( $_POST['mee_lang_alt'] ) ) {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- ogni valore passa da sanitize_text_field qui sotto
		$per_foto = wp_unslash( $_POST['mee_lang_alt'] );
		foreach ( (array) $per_foto as $attachment_id => $per_lingua ) {
			$attachment_id = (int) $attachment_id;
			if ( $attachment_id <= 0 || ! is_array( $per_lingua ) ) {
				continue;
			}
			foreach ( $per_lingua as $codice => $testo ) {
				$codice = mee_lang_lingua_valida( $codice );
				if ( '' === $codice || ! is_scalar( $testo ) ) {
					continue;
				}
				if ( mee_lang_alt_salva( $attachment_id, $codice, sanitize_text_field( (string) $testo ) ) ) {
					$salvati++;
				}
			}
		}
	}

	if ( $salvati > 0 ) {
		mee_lang_torna_al_pannello( 'seo', 'alt_salvato', $ritorno );
	}
	mee_lang_torna_al_pannello( 'seo', 'seo_niente', $ritorno );
}


/**
 * Il punto interrogativo accanto a una funzione: porta al passo della guida
 * che spiega quella funzione.
 *
 * [9/11/2026] Ordine del titolare: «in ogni funzione ci deve essere il punto
 * interrogativo, che poi rimanda alla pagina della guida, come dentro mee-table
 * e mee-class». Copiato da mee-class (funzione mecl_aiuto), stesso aspetto:
 * cerchio con il punto interrogativo, accanto al titolo.
 *
 * @param string $ancora Il passo della guida (es. "lingue", "importa").
 * @return void
 */
function mee_lang_aiuto( $ancora ) {
	$url = 'https://mee-table.com/mee-lang/guida';
	$ancora = preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $ancora ) );
	if ( '' !== $ancora ) {
		$url .= '#' . $ancora;
	}
	printf(
		'<a class="mee-lang-aiuto" href="%s" target="_blank" rel="noopener" data-aiuto="%s" aria-label="%s">?</a>',
		esc_url( $url ),
		esc_attr__( 'How this works', 'mee-lang' ),
		esc_attr__( 'How this works', 'mee-lang' )
	);
}
