<?php
/**
 * mee-lang - il pannello di amministrazione.
 *
 * Chi lo usa: un ristoratore o il titolare di una PMI italiana, spesso non
 * giovane. Non sa cosa sia un hreflang e non deve impararlo qui: una sola
 * schermata, cinque schede (Lingue / Traduci / SEO / Importa / Impostazioni),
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
 * arrivera' chiamera' mee_lang_crea_traduzione() come fa il pulsante "Traduci"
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

/* Le funzioni dei rapporti fra una pagina e le sue traduzioni abitano in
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
/* Le tre azioni nuove di questo giro: crea la copia completa ("Traduci"), la
   aggiorna nel modo sicuro ("Aggiorna foto e impaginazione") o la rifa' da capo
   distruggendo la traduzione a mano ("Rifai da capo"). Ognuna ha il suo gettone
   e il suo controllo di permesso dentro la funzione che la serve. */
add_action( 'admin_post_mee_lang_traduci_copia', 'mee_lang_traduci_copia_azione' );
add_action( 'admin_post_mee_lang_aggiorna', 'mee_lang_aggiorna_azione' );
add_action( 'admin_post_mee_lang_rifai', 'mee_lang_rifai_azione' );

/* Le due azioni della scheda SEO ("Salva i testi" e "Salva gli alt"). Anche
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
add_action( 'admin_post_mee_lang_import_annulla', 'mee_lang_import_annulla_azione' );
add_action( 'wp_ajax_mee_lang_import_pezzo', 'mee_lang_import_pezzo_ajax' );
add_action( 'wp_ajax_mee_lang_import_prova', 'mee_lang_import_prova_ajax' );

/* -------------------------------------------------------------------------
 * Indirizzi e valori nostri
 * ---------------------------------------------------------------------- */

/**
 * La pagina del pannello nel menu di WordPress. E' scritta in un posto solo:
 * se un giorno cambia, cambia per tutti.
 */
function mee_lang_slug_pannello() {
	return 'mee-lang';
}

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

/**
 * Quante lingue si possono aggiungere in tutto.
 *
 * Il numero non era nella richiesta del pannello: l'ho messo perche' la prova
 * chiede il caso "elenco pieno" (senza un tetto quel caso non esiste) e
 * perche' trenta hreflang su ogni pagina sono un danno per Google, non un
 * servizio. Un'agenzia lo alza con un filtro, senza toccare il codice.
 */
function mee_lang_lingue_secondarie() {
	/* [7/11/2026] Stessa forma del plugin approvato che prendiamo a modello:
	   il gratuito gestisce la lingua del sito e una lingua di traduzione, e il
	   valore si alza con un filtro. Nel pacchetto di wordpress.org non c'e'
	   nessun add_filter: il numero lo alza l'add-on separato, ospitato fuori. */
	return max( 1, (int) apply_filters( 'mee_lang_secondary_languages', 1 ) );
}

/**
 * Perche' una lingua non si puo' aggiungere. Torna '' quando si puo' fare.
 * I motivi sono quattro e sono gli stessi che poi diventano il messaggio a
 * schermo: 'non_valida', 'base', 'gia_presente', 'pieno'.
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
	if ( count( (array) $lingue ) >= mee_lang_lingue_secondarie() ) {
		return 'pieno';
	}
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
	$lingue[] = mee_lang_normalizza_codice( $codice );
	return $lingue;
}

/**
 * Toglie una lingua dall'elenco e torna il NUOVO elenco.
 *
 * La lingua del sito non si toglie mai: e' l'originale, senza di lei il sito
 * non avrebbe piu' una lingua di partenza. Togliere una lingua che non c'e'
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
 * Traduci, SEO, Importa, Impostazioni. La prima e' quella che si apre.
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
		'importa'      => __( 'Importa', 'mee-lang' ),
		'lingue'       => __( 'Lingue', 'mee-lang' ),
		'traduci'      => __( 'Traduci', 'mee-lang' ),
		'negozio'      => __( 'Negozio', 'mee-lang' ),
		'seo'          => __( 'SEO', 'mee-lang' ),
		'impostazioni' => __( 'Impostazioni', 'mee-lang' ),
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
	return isset( $schede[ $scheda ] ) ? $scheda : 'lingue';
}

/**
 * Siamo sulla nostra pagina di amministrazione? Serve a caricare css e js SOLO
 * qui, mai su tutte le pagine di WordPress.
 */
function mee_lang_e_pagina_pannello() {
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
		'aggiunta'     => __( 'Lingua aggiunta.', 'mee-lang' ),
		'gia_presente' => __( 'Quella lingua c\'era gia\'.', 'mee-lang' ),
		'non_valida'   => __( 'Questa lingua non e\' disponibile: scegline una dall\'elenco.', 'mee-lang' ),
		'pieno'        => __( 'Questa versione gestisce la lingua del sito e una lingua di traduzione.', 'mee-lang' ),
		'tolta'        => __( 'Lingua tolta. Le pagine tradotte restano dove sono.', 'mee-lang' ),
		'base'         => __( 'La lingua del sito e\' l\'originale: non si aggiunge e non si toglie.', 'mee-lang' ),
		'tradotta'     => __( 'Copia creata. Ora puoi scrivere la traduzione a mano, oppure collegare un servizio di traduzione automatica.', 'mee-lang' ),
		'non_tradotta' => __( 'Non e\' stato possibile creare la copia.', 'mee-lang' ),
		'aggiornata'   => __( 'Foto e impaginazione aggiornate. La traduzione che avevi scritto non e\' stata toccata.', 'mee-lang' ),
		'rifatta'      => __( 'Pagina rifatta da capo dalla lingua base.', 'mee-lang' ),
		'niente'       => __( 'Non c\'era niente da aggiornare.', 'mee-lang' ),
		'salvate'      => __( 'Impostazioni salvate.', 'mee-lang' ),
		'prova'        => __( 'Non ancora collegato.', 'mee-lang' ),
		/* I messaggi della traduzione automatica: si dice sempre cosa e'
		   successo e cosa fare adesso, senza parole tecniche. */
		'coda'         => __( 'Traduzione avviata. Puoi chiudere questa pagina: il lavoro riprende quando torni.', 'mee-lang' ),
		'copie'        => __( 'Copie create. La traduzione automatica non e\' collegata: le pagine le scrivi tu, oppure collega un fornitore in Impostazioni.', 'mee-lang' ),
		'coda_ferma'   => __( 'Lavoro fermato. Le pagine gia\' tradotte restano dove sono.', 'mee-lang' ),
		'coda_pulita'  => __( 'I lavori finiti sono stati tolti dall\'elenco.', 'mee-lang' ),
		/* I messaggi della scheda SEO: parlano di testi e di foto, non di
		   "meta" e non di "SEO tecnica", che il cliente non capisce. */
		'seo_salvato'  => __( 'Testi SEO salvati.', 'mee-lang' ),
		'alt_salvato'  => __( 'Descrizioni delle foto salvate.', 'mee-lang' ),
		'seo_niente'   => __( 'Non c\'era niente da salvare.', 'mee-lang' ),
		/* I messaggi dell'import. Si dice SEMPRE che le pagine dell'altro
		   plugin restano dove sono: e' la paura numero uno di chi cambia
		   plugin multilingue, e va spenta subito. */
		'import_avviato'    => __( 'Import avviato. Puoi chiudere questa pagina: il lavoro riprende quando torni.', 'mee-lang' ),
		'import_fermato'    => __( 'Import fermato. Le pagine gia\' importate restano dove sono.', 'mee-lang' ),
		'import_annullato'  => __( 'Import annullato: ho tolto solo i dati di mee-lang. Le pagine e le traduzioni dell\'altro plugin restano dove sono.', 'mee-lang' ),
		/* [28/10/2026] Le bozze tradotte: pubblicare in blocco, sempre per scelta dell'utente. */
		'bozze_pubblicate'  => __( 'Bozze pubblicate.', 'mee-lang' ),
		'bozze_niente'      => __( 'Non ho pubblicato niente.', 'mee-lang' ),
		'bozze_cambiate'    => __( 'Le bozze sono cambiate mentre decidevi: non ho pubblicato niente. Ricontrolla i numeri e riprova.', 'mee-lang' ),
		'bozze_finite'      => __( 'Pagina pubblicata. Non ci sono altre bozze da rivedere in questa lingua.', 'mee-lang' ),
		'import_niente'     => __( 'Non c\'era niente da importare: le lingue le scegli tu in "Lingue".', 'mee-lang' ),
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
 * Menu e pagina
 * ---------------------------------------------------------------------- */

/**
 * La voce di menu.
 *
 * Sta SOTTO "Impostazioni": la posizione 81 viene subito dopo la voce
 * Impostazioni di WordPress (che e' 80). E' una voce principale con la sua
 * icona, come chiede il progetto, e non si infila in mezzo alle voci dei
 * contenuti (Post, Media, Pagine): il pannello di WordPress e' un posto di
 * lavoro e un plugin non ci si mette davanti.
 */
function mee_lang_menu() {
	add_menu_page(
		__( 'mee-lang', 'mee-lang' ),
		__( 'mee-lang', 'mee-lang' ),
		'manage_options',
		mee_lang_slug_pannello(),
		'mee_lang_pagina_pannello',
		'dashicons-translation',
		81
	);

	/* [8/11/2026] La voce Guida, come in mee-table e mee-class: un punto
	   interrogativo nel menu che porta alla guida del plugin. L'indirizzo e'
	   quello vero, verificato: mee-table.com/mee-lang/guida risponde 200. */
	add_submenu_page(
		mee_lang_slug_pannello(),
		__( 'Guida di mee-lang', 'mee-lang' ),
		__( 'Guida', 'mee-lang' ),
		'manage_options',
		'mee-lang-guida',
		'mee_lang_pagina_guida'
	);
}

/**
 * La pagina della voce Guida: un riquadro che manda alla guida completa.
 *
 * Non si aggiunge una voce due volte: mee_lang_menu gira una volta sola, e
 * l'elenco lo tiene WordPress.
 *
 * @return void
 */
if ( ! function_exists( 'mee_lang_pagina_guida' ) ) {
	function mee_lang_pagina_guida() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Non hai i permessi per aprire questa pagina.', 'mee-lang' ), 403 );
		}
		$indirizzo = 'https://mee-table.com/mee-lang/guida';
		echo '<div class="wrap"><h1>' . esc_html__( 'Guida di mee-lang', 'mee-lang' ) . '</h1>';
		echo '<p>' . esc_html__( 'La guida spiega ogni scheda del plugin: le lingue, la traduzione, il negozio, la SEO, l\'import e le impostazioni.', 'mee-lang' ) . '</p>';
		echo '<p><a class="button button-primary" href="' . esc_url( $indirizzo ) . '" target="_blank" rel="noopener">' . esc_html__( 'Apri la guida', 'mee-lang' ) . '</a></p>';
		echo '</div>';
	}
}

/**
 * Carica il foglio di stile e il JavaScript del pannello, e SOLO qui: su tutte
 * le altre pagine di amministrazione non si carica niente.
 */
function mee_lang_asset_pannello( $gancio ) {
	unset( $gancio ); /* non serve: si guarda la pagina, non il gancio. */
	if ( ! mee_lang_e_pagina_pannello() ) {
		return;
	}
	wp_enqueue_style( 'mee-lang-pannello', mee_lang_url_asset( 'assets/css/pannello.css' ), array(), mee_lang_versione() );
	wp_enqueue_script( 'mee-lang-pannello', mee_lang_url_asset( 'assets/js/pannello.js' ), array(), mee_lang_versione(), true );

	/* [9/10/2026] Il contesto visivo della stanza (le foto della pagina accanto
	   al testo, col bottone per nasconderle) ha il suo foglio e il suo
	   JavaScript: sta in file suoi e si carica SOLO qui, come tutto il resto
	   del pannello. Se i file non ci sono ancora, WordPress non se ne accorge
	   e la stanza funziona lo stesso senza le foto. */
	$mee_lang_radice = dirname( __DIR__ );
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
	}

	wp_localize_script(
		'mee-lang-pannello',
		'meeLangPannello',
		array(
			'confermaTogli'   => __( 'Togliere questa lingua? Le pagine tradotte restano, non si cancella niente.', 'mee-lang' ),
			'confermaRifai'   => __( 'Rifare questa pagina da capo? La traduzione che hai scritto a mano va persa: il titolo e il testo tornano quelli della lingua base.', 'mee-lang' ),
			'nessunRisultato' => __( 'Nessun contenuto trovato.', 'mee-lang' ),
			/* [9/10/2026] Le due etichette del bottone affianca/impila della
			   stanza (editor.php). Stanno qui e non nel .js perche' cosi' si
			   traducono come tutto il resto: nel JavaScript non c'e' italiano
			   scritto a mano (regola di casa). */
			'affiancaColonne' => __( 'Affianca le colonne', 'mee-lang' ),
			'impilaColonne'   => __( 'Impila le colonne', 'mee-lang' ),
			/* I tre messaggi del contatore dei caratteri: li mette il
			   JavaScript accanto al numerino, cosi' non c'e' nessuna frase
			   italiana scritta dentro il file .js. */
			'contatoreOk'     => __( 'Lunghezza giusta.', 'mee-lang' ),
			'contatoreLungo'  => __( 'Un po\' lungo: se puoi, accorcia.', 'mee-lang' ),
			'contatoreTroppo' => __( 'Troppo lungo: Google ne taglia una parte.', 'mee-lang' ),
			/* La coda a blocchi: la barra di avanzamento chiama due rotte
			   AJAX. L'indirizzo, il gettone e i messaggi arrivano da qui,
			   cosi' nel file .js non c'e' nessuna frase italiana scritta a
			   mano e nessun indirizzo scritto due volte. */
			'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
			'nonce'           => wp_create_nonce( 'mee_lang_coda' ),
			'ogniQuanto'      => 2000,
			'quantiPerVolta'  => 3,
			/* translators: 1: pagine tradotte, 2: pagine totali, 3: nome della lingua. */
			'avanzamento'     => __( 'Tradotte %1$d pagine su %2$d in %3$s', 'mee-lang' ),
			/* translators: 1: pagine tradotte, 2: nome della lingua. */
			'fatto'           => __( 'Fatto: %1$d pagine tradotte in %2$s.', 'mee-lang' ),
			/* translators: 1: pagine tradotte, 2: nome della lingua, 3: pagine non riuscite. */
			'fattoMale'       => __( 'Fatto: %1$d pagine tradotte in %2$s, %3$d non riuscite.', 'mee-lang' ),
			'fermato'         => __( 'Lavoro fermato.', 'mee-lang' ),
			'erroreCoda'      => __( 'La traduzione si e\' fermata: ricarica la pagina e riprova.', 'mee-lang' ),
			'provaInCorso'    => __( 'Sto provando la connessione...', 'mee-lang' ),
			'provaOk'         => __( 'La connessione funziona.', 'mee-lang' ),
			'provaNo'         => __( 'Non funziona.', 'mee-lang' ),
			/* Il gettone, i numeri e le frasi della scheda Importa: le due
			   rotte AJAX (il preventivo e il pezzo di lavoro) controllano
			   'mee_lang_import' come gettone. */
			'nonceImport'     => wp_create_nonce( 'mee_lang_import' ),
			'importQuanti'    => 25,
			'importOgni'      => 2000,
			'importProvaInCorso' => __( 'Sto guardando cosa si puo\' importare...', 'mee-lang' ),
			'importErrore'    => __( 'Non sono riuscito a leggere l\'altro plugin. Riprova fra un minuto.', 'mee-lang' ),
			/* translators: 1: pagine importate, 2: pagine totali. */
			'importAvanzamento' => __( 'Importate %1$d pagine su %2$d', 'mee-lang' ),
			/* translators: 1: stringhe importate, 2: stringhe totali. */
			'importStringhe'  => __( 'Pagine importate. Adesso le stringhe: %1$d su %2$d', 'mee-lang' ),
			/* translators: 1: gruppi importati, 2: stringhe importate. */
			'importFatto'     => __( 'Fatto: %1$d gruppi importati, %2$d stringhe. Le tue traduzioni sono di mee-lang.', 'mee-lang' ),
			/* translators: 1: gruppi importati, 2: gruppi saltati. */
			'importFattoMale' => __( 'Fatto: %1$d gruppi importati, %2$d saltati.', 'mee-lang' ),
			'importFermato'   => __( 'Import fermato.', 'mee-lang' ),
		)
	);
}

/**
 * La schermata. Sceglie la scheda e chiama la sua vista.
 */
function mee_lang_pagina_pannello() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Non hai i permessi per aprire questa pagina.', 'mee-lang' ), 403 );
	}

	/* [8/11/2026] Sulla NOSTRA pagina gli avvisi degli altri plugin non entrano:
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
			echo '<div class="notice notice-info inline" style="margin:12px 0;"><p><strong>'
				. esc_html__( 'Primo passo: importa le lingue.', 'mee-lang' )
				. '</strong> '
				. esc_html__( 'Finche\' non importi, non c\'e\' niente da tradurre ne\' da correggere.', 'mee-lang' )
				. ' <a class="button button-primary" href="' . esc_url( add_query_arg( array( 'page' => mee_lang_slug_pannello(), 'scheda' => 'importa' ), admin_url( 'admin.php' ) ) ) . '">'
				. esc_html__( 'Vai a Importa', 'mee-lang' ) . '</a></p></div>';
		}
	}
	mee_lang_avviso_da_aggiornare();

	/* [8/11/2026] Il controllo dei gruppi vive SOLO sulla scheda Importa, e
	   SOTTO all'importazione: prima si importa, poi si controllano i
	   collegamenti. Non si calcola aprendo: se il risultato e' in cache si
	   mostra, se no c'e' il bottone "Controlla adesso". */
	$mee_lang_controllo = '';
	if ( 'importa' === $scheda && function_exists( 'mee_lang_controllo_gruppi_html' ) ) {
		$mee_lang_controllo = mee_lang_controllo_gruppi_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML gia' passato da esc_html/esc_attr/esc_url riga per riga in controllo-gruppi.php.
	}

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

		/* Il controllo sotto l'importazione: prima "Import Now", poi, in fondo,
		   "Controlla adesso i collegamenti". */
		if ( '' !== (string) $mee_lang_controllo ) {
			echo $mee_lang_controllo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- idem sopra.
		} elseif ( function_exists( 'wp_create_nonce' ) && 'importa' === $scheda ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:12px 0;">';
			echo '<input type="hidden" name="action" value="mee_lang_controllo_adesso" />';
			wp_nonce_field( 'mee_lang_controllo_adesso' );
			echo '<button type="submit" class="button">' . esc_html__( 'Check the language links now', 'mee-lang' ) . '</button>';
			echo ' <span class="description">' . esc_html__( 'Su un sito grande ci mette qualche minuto: la pagina non si blocca, si calcola quando premi.', 'mee-lang' ) . '</span>';
			echo '</form>';
		}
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
	return strtoupper( (string) $pezzi[0] );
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
	echo '<p class="mee-lang-marchio">mee-lang</p>';

	echo '<ul class="mee-lang-linguette-lingue">';
	foreach ( $ordine as $codice ) {
		$e_base = ( $codice === $sito );
		$classe = 'mee-lang-linguetta-lingua' . ( $e_base ? ' mee-lang-linguetta-base' : '' );
		echo '<li class="' . esc_attr( $classe ) . '" title="' . esc_attr( mee_lang_nome_tradotto( $codice ) ) . '">';
		echo esc_html( mee_lang_sigla( $codice ) );
		if ( $e_base ) {
			echo '<span class="mee-lang-per-lettori"> ' . esc_html__( 'lingua del sito', 'mee-lang' ) . '</span>';
		}
		echo '</li>';
	}
	echo '</ul>';

	echo '<h1 class="mee-lang-titolo-pagina">' . esc_html__( 'mee-lang: le lingue del sito', 'mee-lang' ) . '</h1>';

	/* [8/11/2026] Ordine del titolare: il link per avere altre lingue deve stare
	   anche qui, sulla testata, che e' la prima cosa che si vede. Discreto: una
	   riga piccola sotto il titolo, non un bottone e non un riquadro. */
	echo '<p class="mee-lang-nota mee-lang-nota-piu-lingue" style="margin:8px 0 12px;opacity:.9;">'
		. esc_html__( 'Questa versione gestisce la lingua del sito e una lingua di traduzione.', 'mee-lang' )
		. ' <a href="' . esc_url( 'https://mee-table.com/mee-lang' ) . '" target="_blank" rel="noopener" style="color:inherit;text-decoration:underline;">'
		. esc_html__( 'Altre lingue con l\'add-on mee-lang', 'mee-lang' )
		. '</a>.</p>';

	echo '</header>';

	/* La testata porta anche le tre linguette: e' la stessa fascia, come nel
	   mockup della proposta B. */
	mee_lang_stampa_linguette( $scheda );
}

/**
 * La fascia gialla in cima. Dice due cose, se ci sono tutte e due, su due
 * righe: le pagine tradotte rimaste vecchie e i testi SEO che mancano.
 *
 * Non e' un errore: e' un promemoria. Il problema di WPML che il titolare non
 * ha mai capito e' proprio questo (la pagina tradotta resta vecchia quando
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
					/* translators: 1: quante pagine, 2: il nome della lingua (Deutsch). */
					_n( '%1$d in %2$s', '%1$d in %2$s', $numero, 'mee-lang' ),
					$numero,
					mee_lang_nome_tradotto( $lingua )
				);
			}

			if ( ! empty( $pezzi ) ) {
				/* "Hai 3 pagine da aggiornare in Deutsch, 1 in Francais." - al
				   singolare diventa "Hai 1 pagina da aggiornare in Deutsch." */
				$righe[] = array(
					'testo'  => sprintf(
						/* translators: %d: quante pagine in tutto. */
						_n( 'Hai %d pagina da aggiornare', 'Hai %d pagine da aggiornare', array_sum( array_map( 'intval', $quante ) ), 'mee-lang' ),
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
					/* translators: 1: quante pagine, 2: il nome della lingua (Deutsch). */
					_n( 'in %2$s per %1$d pagina', 'in %2$s per %1$d pagine', $numero, 'mee-lang' ),
					$numero,
					mee_lang_nome_tradotto( $lingua )
				);
			}

			if ( ! empty( $pezzi ) ) {
				/* "Mancano i testi SEO in Deutsch per 4 pagine." */
				$righe[] = array(
					'testo'  => __( 'Mancano i testi SEO', 'mee-lang' ) . ' ' . implode( ', ', $pezzi ) . '.',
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
		echo esc_html__( 'Vedi quali', 'mee-lang' );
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
			$frase = sprintf( __( '%d copie create.', 'mee-lang' ), $quante ) . ' ' . $frase;
		}
	}

	/* L'annulla dell'import dice da quante pagine ha tolto i nostri dati: e' il
	   numero che il cliente vuole vedere, perche' e' la prova che le pagine
	   ci sono ancora tutte. */
	if ( 'import_annullato' === $esito ) {
		$quante = mee_lang_quante_creazioni();
		if ( $quante > 0 ) {
			$frase = sprintf(
				/* translators: %d: da quante pagine sono stati tolti i dati di mee-lang. */
				_n( 'Dati di mee-lang tolti da %d pagina.', 'Dati di mee-lang tolti da %d pagine.', $quante, 'mee-lang' ),
				$quante
			) . ' ' . $frase;
		}
	}

	if ( 'bozze_pubblicate' === $esito ) {
		$quante = mee_lang_quante_creazioni();
		if ( $quante > 0 ) {
			$frase = sprintf(
				/* translators: %d: quante bozze sono state pubblicate. */
				_n( '%d bozza pubblicata.', '%d bozze pubblicate.', $quante, 'mee-lang' ),
				$quante
			);
		}
	}

	$bene   = in_array( $esito, array( 'aggiunta', 'tolta', 'salvate', 'tradotta', 'aggiornata', 'rifatta', 'seo_salvato', 'alt_salvato', 'import_avviato', 'import_annullato', 'bozze_pubblicate', 'bozze_finite' ), true );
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
		printf(
			/* translators: %s: il nome della lingua del sito, per esempio Italiano. */
			esc_html__( 'La lingua del sito e\' %s. Aggiungi qui le lingue in cui vuoi tradurre il sito.', 'mee-lang' ),
			esc_html( mee_lang_nome_tradotto( mee_lang_sito() ) )
		);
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
						<span class="mee-lang-pill mee-lang-pill-base"><?php esc_html_e( 'lingua del sito', 'mee-lang' ); ?></span>
					<?php else : ?>
						<span class="mee-lang-pill mee-lang-pill-manca"><?php esc_html_e( 'attiva', 'mee-lang' ); ?></span>
					<?php endif; ?>
				</p>
				<?php if ( $riga['e_base'] ) : ?>
					<p class="mee-lang-nota"><?php esc_html_e( 'E\' l\'originale: non si toglie.', 'mee-lang' ); ?></p>
				<?php else : ?>
					<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-inline">
						<input type="hidden" name="action" value="mee_lang_salva_lingue" />
						<input type="hidden" name="mee_lang_azione" value="togli" />
						<input type="hidden" name="mee_lang_codice" value="<?php echo esc_attr( $riga['codice'] ); ?>" />
						<?php wp_nonce_field( 'mee_lang_salva_lingue' ); ?>
						<button type="submit"
							class="button mee-lang-bottone"
							data-mee-lang-conferma="<?php echo esc_attr__( 'Togliere questa lingua? Le pagine tradotte restano, non si cancella niente.', 'mee-lang' ); ?>">
							<?php esc_html_e( 'Togli', 'mee-lang' ); ?>
						</button>
					</form>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>

	<h2 class="mee-lang-titolo"><?php esc_html_e( 'Aggiungi una lingua', 'mee-lang' ); ?></h2>

	<?php if ( empty( $da_aggiungere ) ) : ?>
		<p class="mee-lang-nota"><?php esc_html_e( 'Le hai gia\' aggiunte tutte.', 'mee-lang' ); ?></p>
	<?php else : ?>
		<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-aggiungi">
			<input type="hidden" name="action" value="mee_lang_salva_lingue" />
			<input type="hidden" name="mee_lang_azione" value="aggiungi" />
			<?php wp_nonce_field( 'mee_lang_salva_lingue' ); ?>
			<label class="mee-lang-per-lettori" for="mee-lang-codice"><?php esc_html_e( 'Lingua da aggiungere', 'mee-lang' ); ?></label>
			<select name="mee_lang_codice" id="mee-lang-codice" class="mee-lang-select">
				<?php foreach ( $da_aggiungere as $codice => $nome ) : ?>
					<option value="<?php echo esc_attr( $codice ); ?>"><?php echo esc_html( $nome ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="button button-primary mee-lang-bottone mee-lang-bottone-grande">
				<?php esc_html_e( 'Aggiungi lingua', 'mee-lang' ); ?>
			</button>
		</form>
	<?php endif; ?>
	<?php
}

/* -------------------------------------------------------------------------
 * Scheda "Traduci"
 * ---------------------------------------------------------------------- */

/**
 * I tipi di contenuto che si possono tradurre. I Prodotti compaiono solo se
 * WooCommerce c'e' davvero: un select con dentro una cosa che non esiste e'
 * solo confusione.
 */
function mee_lang_tipi_contenuto() {
	$tipi = array(
		'page' => array(
			'nome'  => __( 'Pagine', 'mee-lang' ),
			'uno'   => __( 'pagina', 'mee-lang' ),
			'molti' => __( 'pagine', 'mee-lang' ),
		),
		'post' => array(
			'nome'  => __( 'Articoli', 'mee-lang' ),
			'uno'   => __( 'articolo', 'mee-lang' ),
			'molti' => __( 'articoli', 'mee-lang' ),
		),
	);
	if ( mee_lang_woocommerce_attivo() ) {
		$tipi['product'] = array(
			'nome'  => __( 'Prodotti', 'mee-lang' ),
			'uno'   => __( 'prodotto', 'mee-lang' ),
			'molti' => __( 'prodotti', 'mee-lang' ),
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
 * Il tipo di contenuto scelto, se e' uno dei nostri; se no, le Pagine.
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
 * un sito con mille pagine disegnerebbe mille righe e la pagina non finirebbe
 * piu' di caricare.
 */
function mee_lang_limite_elenco() {
	return max( 1, (int) apply_filters( 'mee_lang_limite_elenco', 200 ) );
}

/**
 * I contenuti di un tipo, pubblicati, nella lingua di partenza.
 *
 * Si legge SOLO dentro la scheda "Traduci": e' la richiesta del progetto (il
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
 * Gli aggiornamenti ("Aggiorna foto e impaginazione", "Rifai da capo") lavorano
 * sulla COPIA, non sull'originale: il modulo deve portarsi l'ID giusto, o si
 * rischia di toccare la pagina italiana. Se la funzione del gruppo non c'e'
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
	return (int) $gruppo[ $lingua ];
}

/**
 * Com'e' messa la copia di questo contenuto nella lingua chiesta.
 *
 * Torna uno dei tre stati, con le stesse parole di mee_lang_stato_gruppo():
 * - 'assente'       - la copia non c'e' ancora (si mostra il bottone "Traduci");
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
		if ( $id > 0 && mee_lang_gia_tradotto( $id, $lingua ) ) {
			$tradotte++;
		}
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
 * La scheda "Traduci": scelta delle lingue, conteggio con la barra, elenco dei
 * contenuti con la spunta verde o il pulsante "Traduci".
 */
function mee_lang_vista_traduci() {
	$attive = mee_lang_lingue_attive();
	$sito   = mee_lang_sito();
	$tipi   = mee_lang_tipi_contenuto();

	$da   = mee_lang_lingua_valida( mee_lang_parametro_get( 'da' ), $sito );
	$tipo = mee_lang_tipo_contenuto_valido( mee_lang_parametro_get( 'cosa' ) );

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
			<?php esc_html_e( 'Qui tradurrai i contenuti del sito. Prima pero\' serve una lingua: vai nella scheda Lingue e aggiungine una.', 'mee-lang' ); ?>
		</p>
		<p>
			<a class="button button-primary mee-lang-bottone mee-lang-bottone-grande"
				href="<?php echo esc_url( add_query_arg( 'scheda', 'lingue', admin_url( 'admin.php?page=' . mee_lang_slug_pannello() ) ) ); ?>">
				<?php esc_html_e( 'Aggiungi una lingua', 'mee-lang' ); ?>
			</a>
		</p>
		<?php
		return;
	}

	$conteggio = mee_lang_conteggio_traduzioni( $tipo, $a, $da );
	$perc      = mee_lang_percentuale( $conteggio['tradotte'], $conteggio['totali'] );
	$parola    = ( 1 === $conteggio['tradotte'] ) ? $tipi[ $tipo ]['uno'] : $tipi[ $tipo ]['molti'];
	$frase     = sprintf(
		/* translators: 1: quante gia' tradotte, 2: la parola (pagine/articoli/prodotti), 3: quante in tutto, 4: il nome della lingua. */
		__( '%1$d %2$s su %3$d tradotte in %4$s', 'mee-lang' ),
		$conteggio['tradotte'],
		$parola,
		$conteggio['totali'],
		mee_lang_nome_tradotto( $a )
	);
	$contenuti = mee_lang_contenuti_da_tradurre( $tipo, $da );
	$lavoro    = function_exists( 'mee_lang_coda_in_corso' ) ? mee_lang_coda_in_corso() : false;
	?>
	<p class="mee-lang-conteggio"><?php echo esc_html( $frase ); ?></p>
	<div class="mee-lang-barra" role="presentation">
		<span class="mee-lang-barra-pieno" style="width:<?php echo (int) $perc; ?>%"></span>
	</div>

	<?php if ( is_array( $lavoro ) && ! empty( $lavoro['id'] ) ) : ?>
		<?php
		/* LA BARRA DELLA CODA: c'e' solo quando c'e' un lavoro in corso, e si
		   aggiorna da sola ogni pochi secondi chiamando la rotta AJAX. Non
		   blocca la pagina: la persona puo' chiudere il pannello e il lavoro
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
			<p class="mee-lang-nota"><?php esc_html_e( 'Il lavoro va avanti da solo. Puoi anche chiudere questa pagina: riprende quando torni.', 'mee-lang' ); ?></p>
			<p class="mee-lang-nota" id="mee-lang-coda-male"<?php echo ( $lavoro_male > 0 ) ? '' : ' style="display:none;"'; ?>>
				<a href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>" id="mee-lang-coda-quali">
					<?php
					printf(
						/* translators: %d: quante pagine non sono riuscite. */
						esc_html__( 'Vedi quali %d pagine non sono riuscite', 'mee-lang' ),
						(int) $lavoro_male
					);
					?>
				</a>
			</p>
		</div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-scelte">
		<input type="hidden" name="action" value="mee_lang_traduci" />
		<input type="hidden" name="mee_lang_azione" value="tutti" />
		<?php wp_nonce_field( 'mee_lang_traduci' ); ?>

		<p class="mee-lang-scelta">
			<label class="mee-lang-etichetta" for="mee-lang-da"><?php esc_html_e( 'Da', 'mee-lang' ); ?></label>
			<select name="mee_lang_da" id="mee-lang-da" class="mee-lang-select">
				<?php foreach ( $attive as $codice ) : ?>
					<option value="<?php echo esc_attr( $codice ); ?>" <?php selected( $codice, $da ); ?>><?php echo esc_html( mee_lang_nome_tradotto( $codice ) ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>

		<p class="mee-lang-scelta">
			<label class="mee-lang-etichetta" for="mee-lang-a"><?php esc_html_e( 'A', 'mee-lang' ); ?></label>
			<select name="mee_lang_lingua" id="mee-lang-a" class="mee-lang-select">
				<?php foreach ( $destinazioni as $codice ) : ?>
					<option value="<?php echo esc_attr( $codice ); ?>" <?php selected( $codice, $a ); ?>><?php echo esc_html( mee_lang_nome_tradotto( $codice ) ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>

		<p class="mee-lang-scelta">
			<label class="mee-lang-etichetta" for="mee-lang-cosa"><?php esc_html_e( 'Cosa', 'mee-lang' ); ?></label>
			<select name="mee_lang_tipo" id="mee-lang-cosa" class="mee-lang-select">
				<?php foreach ( $tipi as $chiave => $dati ) : ?>
					<option value="<?php echo esc_attr( $chiave ); ?>" <?php selected( $chiave, $tipo ); ?>><?php echo esc_html( $dati['nome'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>

		<p class="mee-lang-azione">
			<label class="mee-lang-azione-automatica" for="mee-lang-automatica">
				<input type="checkbox" name="mee_lang_automatica" id="mee-lang-automatica" value="1" checked="checked" />
				<?php esc_html_e( 'Fai tradurre il testo dal fornitore scelto nelle Impostazioni', 'mee-lang' ); ?>
			</label>
			<button type="submit" class="button button-primary mee-lang-bottone mee-lang-bottone-grande mee-lang-cta">
				<?php esc_html_e( 'Traduci ora', 'mee-lang' ); ?>
			</button>
		</p>
	</form>
	<p class="mee-lang-nota"><?php esc_html_e( 'Crea le copie di tutto quello che non e\' ancora tradotto. Se hai collegato un fornitore, il testo si traduce da solo a blocchi e puoi seguire l\'avanzamento qui sopra; se no, le pagine si creano vuote e le scrivi tu.', 'mee-lang' ); ?></p>

	<?php
	/* [28/10/2026] Le bozze tradotte da rivedere e pubblicare (bozze.php). */
	if ( function_exists( 'mee_lang_bozze_vista' ) ) {
		mee_lang_bozze_vista();
	}
	?>

	<h2 class="mee-lang-titolo"><?php esc_html_e( 'I contenuti', 'mee-lang' ); ?></h2>

	<?php if ( empty( $contenuti ) ) : ?>
		<p class="mee-lang-nota"><?php esc_html_e( 'Non c\'e\' niente da tradurre qui.', 'mee-lang' ); ?></p>
	<?php else : ?>
		<p>
			<label class="mee-lang-per-lettori" for="mee-lang-cerca"><?php esc_html_e( 'Cerca fra i contenuti', 'mee-lang' ); ?></label>
			<input type="search" id="mee-lang-cerca" class="mee-lang-cerca"
				placeholder="<?php echo esc_attr__( 'Cerca per titolo...', 'mee-lang' ); ?>" />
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
					<span class="mee-lang-nome"><?php echo esc_html( '' === $titolo ? __( '(senza titolo)', 'mee-lang' ) : $titolo ); ?></span>
					<span class="mee-lang-stato">
					<?php if ( 'da_aggiornare' === $stato ) : ?>
						<span class="mee-lang-pill mee-lang-pill-aggiornare">&#8226; <?php esc_html_e( 'da aggiornare', 'mee-lang' ); ?></span>
						<?php if ( $copia > 0 && function_exists( 'mee_lang_aggiorna_struttura' ) ) : ?>
							<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-inline">
								<input type="hidden" name="action" value="mee_lang_aggiorna" />
								<input type="hidden" name="mee_lang_post" value="<?php echo (int) $copia; ?>" />
								<input type="hidden" name="mee_lang_lingua" value="<?php echo esc_attr( $a ); ?>" />
								<input type="hidden" name="mee_lang_tipo" value="<?php echo esc_attr( $tipo ); ?>" />
								<input type="hidden" name="mee_lang_da" value="<?php echo esc_attr( $da ); ?>" />
								<?php wp_nonce_field( 'mee_lang_aggiorna' ); ?>
								<button type="submit" class="button mee-lang-bottone"><?php esc_html_e( 'Aggiorna foto e impaginazione', 'mee-lang' ); ?></button>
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
									data-mee-lang-conferma="<?php echo esc_attr__( 'Rifare questa pagina da capo? La traduzione che hai scritto a mano va persa: il titolo e il testo tornano quelli della lingua base.', 'mee-lang' ); ?>">
									<?php esc_html_e( 'Rifai da capo', 'mee-lang' ); ?>
								</button>
							</form>
						<?php endif; ?>
					<?php elseif ( 'ok' === $stato ) : ?>
						<span class="mee-lang-pill mee-lang-pill-ok">&#10003; <?php esc_html_e( 'aggiornata', 'mee-lang' ); ?></span>
						<?php if ( $copia > 0 && function_exists( 'mee_lang_editor_url' ) ) : ?>
							<a class="button mee-lang-bottone" href="<?php echo esc_url( mee_lang_editor_url( $id, $a, $da ) ); ?>"><?php esc_html_e( 'Scrivi tu', 'mee-lang' ); ?></a>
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
							<button type="submit" class="button mee-lang-bottone"><?php esc_html_e( 'Traduci', 'mee-lang' ); ?></button>
						</form>
					<?php else : ?>
						<span class="mee-lang-pill mee-lang-pill-manca"><?php esc_html_e( 'da tradurre', 'mee-lang' ); ?></span>
					<?php endif; ?>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="mee-lang-nota" id="mee-lang-nessuno" style="display:none;"><?php esc_html_e( 'Nessun contenuto trovato.', 'mee-lang' ); ?></p>
		<?php if ( count( $contenuti ) >= mee_lang_limite_elenco() ) : ?>
			<p class="mee-lang-nota">
				<?php
				printf(
					/* translators: %d: quanti contenuti si mostrano in una volta. */
					esc_html__( 'Ne mostriamo %d per volta: gli altri li trovi traducendo questi.', 'mee-lang' ),
					(int) mee_lang_limite_elenco()
				);
				?>
			</p>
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
 * Il motore SEO c'e'? Basta la funzione che elenca le pagine: se non c'e',
 * la scheda mostra i campi vuoti e disabilitati invece di morire.
 */
function mee_lang_seo_motore_c_e() {
	return function_exists( 'mee_lang_seo_righe' ) && function_exists( 'mee_lang_seo_leggi' ) && function_exists( 'mee_lang_seo_salva' );
}

/**
 * Quanti contenuti si elencano nella scheda SEO in una volta. E' lo stesso
 * tetto di sicurezza della scheda Traduci: senza, un sito con mille pagine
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
		$parola   = $completo ? __( 'pronto', 'mee-lang' ) : __( 'da scrivere', 'mee-lang' );
		echo '<span class="mee-lang-pill ' . esc_attr( $classe ) . '">';
		echo esc_html( mee_lang_sigla( $codice ) . ': ' . $parola );
		echo '</span>';
	}
}

/**
 * Le immagini attaccate a una pagina: le foto che il cliente vede dentro.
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
 * Quando sono stati salvati i testi SEO di una pagina, gia' scritto in modo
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
	echo '<p class="mee-lang-nota mee-lang-seo-manca">' . esc_html__( 'Il motore SEO non e\' ancora installato.', 'mee-lang' ) . '</p>';
	echo '<p class="mee-lang-seo-campo">';
	echo '<label class="mee-lang-etichetta" for="mee-lang-seo-titolo-finto">' . esc_html__( 'Titolo SEO', 'mee-lang' ) . '</label>';
	echo '<input type="text" class="mee-lang-seo-testo" id="mee-lang-seo-titolo-finto" value="" disabled="disabled" />';
	echo '</p>';
	echo '<p class="mee-lang-seo-campo">';
	echo '<label class="mee-lang-etichetta" for="mee-lang-seo-descrizione-finta">' . esc_html__( 'Descrizione', 'mee-lang' ) . '</label>';
	echo '<textarea class="mee-lang-seo-testo" id="mee-lang-seo-descrizione-finta" rows="4" disabled="disabled"></textarea>';
	echo '</p>';
	echo '<p class="mee-lang-seo-azione">';
	echo '<button type="button" class="button button-primary mee-lang-bottone mee-lang-bottone-grande mee-lang-cta" disabled="disabled">' . esc_html__( 'Salva i testi', 'mee-lang' ) . '</button>';
	echo '</p>';
	echo '</div>';
}

/**
 * Il pannello che si apre sotto la riga: titolo SEO, descrizione e alt delle
 * foto della pagina aperta, nella lingua scelta in cima.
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
				<label class="mee-lang-etichetta" for="<?php echo esc_attr( $id_titolo ); ?>"><?php esc_html_e( 'Titolo SEO', 'mee-lang' ); ?></label>
				<input type="text" class="mee-lang-seo-testo" id="<?php echo esc_attr( $id_titolo ); ?>" name="mee_lang_seo_titolo"
					value="<?php echo esc_attr( $testi['titolo'] ); ?>"<?php echo mee_lang_seo_attributi_contatore( 'titolo', $limite_titolo ); // phpcs:ignore WordPress.Security.EscapeOutput -- attributi gia' ripuliti dentro ?>
				<?php echo mee_lang_seo_contatore( 'titolo', $testi['titolo'], $limite_titolo ); // phpcs:ignore WordPress.Security.EscapeOutput -- HTML gia' ripulito dentro ?>
			</p>

			<p class="mee-lang-seo-campo">
				<label class="mee-lang-etichetta" for="<?php echo esc_attr( $id_descr ); ?>"><?php esc_html_e( 'Descrizione', 'mee-lang' ); ?></label>
				<textarea class="mee-lang-seo-testo" id="<?php echo esc_attr( $id_descr ); ?>" name="mee_lang_seo_descrizione" rows="4"<?php echo mee_lang_seo_attributi_contatore( 'descrizione', $limite_descr ); // phpcs:ignore WordPress.Security.EscapeOutput -- attributi gia' ripuliti dentro ?>><?php echo esc_textarea( $testi['descrizione'] ); ?></textarea>
				<?php echo mee_lang_seo_contatore( 'descrizione', $testi['descrizione'], $limite_descr ); // phpcs:ignore WordPress.Security.EscapeOutput -- HTML gia' ripulito dentro ?>
			</p>

			<p class="mee-lang-seo-azione">
				<button type="submit" class="button button-primary mee-lang-bottone mee-lang-bottone-grande mee-lang-cta">
					<?php esc_html_e( 'Salva i testi', 'mee-lang' ); ?>
				</button>
				<?php if ( '' !== $quando ) : ?>
					<span class="mee-lang-nota">
						<?php
						printf(
							/* translators: %s: data e ora dell'ultimo salvataggio. */
							esc_html__( 'Ultimo salvataggio: %s', 'mee-lang' ),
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
		<h3 class="mee-lang-titolo mee-lang-seo-sottotitolo"><?php esc_html_e( 'Le foto di questa pagina', 'mee-lang' ); ?></h3>
		<?php if ( empty( $immagini ) ) : ?>
			<p class="mee-lang-nota"><?php esc_html_e( 'Questa pagina non ha foto.', 'mee-lang' ); ?></p>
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
									name="mee_lang_alt[<?php echo (int) $attachment_id; ?>][<?php echo esc_attr( $codice ); ?>]"<?php echo mee_lang_seo_attributi_contatore( $nome_campo, $limite_alt ); // phpcs:ignore WordPress.Security.EscapeOutput -- attributi gia' ripuliti dentro ?>><?php echo esc_textarea( $alt ); ?></textarea>
								<?php echo mee_lang_seo_contatore( $nome_campo, $alt, $limite_alt ); // phpcs:ignore WordPress.Security.EscapeOutput -- HTML gia' ripulito dentro ?>
							</p>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>

				<p class="mee-lang-seo-azione">
					<button type="submit" class="button button-primary mee-lang-bottone mee-lang-bottone-grande mee-lang-cta">
						<?php esc_html_e( 'Salva gli alt', 'mee-lang' ); ?>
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
		<?php esc_html_e( 'Qui scrivi il titolo e la descrizione che Google mostra, e la descrizione delle foto (si chiama "alt"), lingua per lingua. Si scrivono a mano: quello che scrivi tu resta tuo.', 'mee-lang' ); ?>
	</p>

	<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="mee-lang-scelte mee-lang-seo-scelte">
		<input type="hidden" name="page" value="<?php echo esc_attr( mee_lang_slug_pannello() ); ?>" />
		<input type="hidden" name="scheda" value="seo" />
		<p class="mee-lang-scelta">
			<label class="mee-lang-etichetta" for="mee-lang-seo-cosa"><?php esc_html_e( 'Cosa', 'mee-lang' ); ?></label>
			<select name="cosa" id="mee-lang-seo-cosa" class="mee-lang-select">
				<?php foreach ( $tipi as $chiave => $dati ) : ?>
					<option value="<?php echo esc_attr( $chiave ); ?>" <?php selected( $chiave, $tipo ); ?>><?php echo esc_html( $dati['nome'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p class="mee-lang-scelta">
			<label class="mee-lang-etichetta" for="mee-lang-seo-lingua"><?php esc_html_e( 'Lingua', 'mee-lang' ); ?></label>
			<select name="a" id="mee-lang-seo-lingua" class="mee-lang-select">
				<?php foreach ( $attive as $codice ) : ?>
					<option value="<?php echo esc_attr( $codice ); ?>" <?php selected( $codice, $a ); ?>><?php echo esc_html( mee_lang_nome_tradotto( $codice ) ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p class="mee-lang-scelta mee-lang-azione">
			<button type="submit" class="button mee-lang-bottone"><?php esc_html_e( 'Mostra', 'mee-lang' ); ?></button>
		</p>
	</form>

	<?php if ( ! $motore ) : ?>
		<?php mee_lang_seo_ripiego(); ?>
		<?php return; ?>
	<?php endif; ?>

	<?php if ( empty( $righe ) ) : ?>
		<p class="mee-lang-nota"><?php esc_html_e( 'Non c\'e\' niente da controllare qui.', 'mee-lang' ); ?></p>
		<?php return; ?>
	<?php endif; ?>

	<p>
		<label class="mee-lang-per-lettori" for="mee-lang-cerca-seo"><?php esc_html_e( 'Cerca fra i contenuti', 'mee-lang' ); ?></label>
		<input type="search" id="mee-lang-cerca-seo" class="mee-lang-cerca"
			data-mee-lang-filtro="mee-lang-seo-elenco" data-mee-lang-vuoto="mee-lang-seo-nessuno"
			placeholder="<?php echo esc_attr__( 'Cerca per titolo...', 'mee-lang' ); ?>" />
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
					<span class="mee-lang-nome"><?php echo esc_html( '' === $titolo ? __( '(senza titolo)', 'mee-lang' ) : $titolo ); ?></span>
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
						<span class="mee-lang-pill mee-lang-pill-base"><?php echo esc_html( $aperta ? __( 'Chiudi', 'mee-lang' ) : __( 'Apri', 'mee-lang' ) ); ?></span>
					</span>
				</a>
				<?php if ( $aperta ) : ?>
					<?php mee_lang_seo_pannello( $id, $a, $tipo, $limiti ); ?>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
	<p class="mee-lang-nota" id="mee-lang-seo-nessuno" style="display:none;"><?php esc_html_e( 'Nessun contenuto trovato.', 'mee-lang' ); ?></p>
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
		'manuale'    => __( 'A mano (gratis, decidi tu)', 'mee-lang' ),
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
 * quando si preme "Sostituisci la chiave". Un campo vuoto al salvataggio NON
 * cancella la chiave che c'e'.
 */
function mee_lang_vista_impostazioni() {
	$servizio   = mee_lang_servizio_scelto();
	$fornitori  = mee_lang_fornitori_pannello();
	$dati       = isset( $fornitori[ $servizio ] ) ? (array) $fornitori[ $servizio ] : array();
	$vuole_modello = ! empty( $dati['modello'] );
	$vuole_chiave  = ! empty( $dati['chiave'] );
	$nota       = isset( $dati['nota'] ) ? (string) $dati['nota'] : '';
	$modello    = (string) get_option( 'mee_lang_modello', '' );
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
	<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-impostazioni">
		<input type="hidden" name="action" value="mee_lang_salva_impostazioni" />
		<?php wp_nonce_field( 'mee_lang_salva_impostazioni' ); ?>

		<table class="form-table" role="presentation">
			<tbody>
			<tr>
				<th scope="row">
					<label for="mee-lang-servizio"><?php esc_html_e( 'Come si traduce', 'mee-lang' ); ?></label>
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
					<?php if ( 'manuale' === $servizio ) : ?>
						<p class="mee-lang-nota mee-lang-nota-manuale"><?php esc_html_e( 'Nessuna traduzione automatica: le pagine si creano vuote e le scrivi tu.', 'mee-lang' ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
			<tr id="mee-lang-riga-modello"<?php echo $vuole_modello ? '' : ' style="display:none;"'; ?>>
				<th scope="row">
					<label for="mee-lang-modello"><?php esc_html_e( 'Modello', 'mee-lang' ); ?></label>
				</th>
				<td>
					<input type="text" name="mee_lang_modello" id="mee-lang-modello" class="regular-text"
						value="<?php echo esc_attr( $modello ); ?>" autocomplete="off" />
					<?php if ( '' !== $consigliato ) : ?>
						<p class="mee-lang-nota" id="mee-lang-modello-consigliato">
							<?php
							printf(
								/* translators: %s: il nome del modello consigliato. */
								esc_html__( 'Consigliato: %s. Se lo lasci vuoto usiamo questo.', 'mee-lang' ),
								esc_html( $consigliato )
							);
							?>
						</p>
					<?php endif; ?>
				</td>
			</tr>
			<tr id="mee-lang-riga-chiave"<?php echo $vuole_chiave ? '' : ' style="display:none;"'; ?>>
				<th scope="row">
					<label for="mee-lang-chiave"><?php esc_html_e( 'La tua chiave API', 'mee-lang' ); ?></label>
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
										esc_html__( 'Chiave salvata il %s.', 'mee-lang' ),
										esc_html( $salvata['quando'] )
									);
								} else {
									esc_html_e( 'Chiave salvata.', 'mee-lang' );
								}
								?>
							</span>
						</p>
						<p id="mee-lang-riga-sostituisci">
							<button type="button" class="button mee-lang-bottone" id="mee-lang-sostituisci-chiave">
								<?php esc_html_e( 'Sostituisci la chiave', 'mee-lang' ); ?>
							</button>
						</p>
						<p id="mee-lang-campo-chiave" style="display:none;">
							<input type="password" name="mee_lang_chiave_api" id="mee-lang-chiave" class="regular-text"
								value="" autocomplete="off" />
							<span class="mee-lang-nota"><?php esc_html_e( 'Incolla qui la chiave nuova e salva.', 'mee-lang' ); ?></span>
						</p>
					<?php else : ?>
						<input type="password" name="mee_lang_chiave_api" id="mee-lang-chiave" class="regular-text"
							value="" autocomplete="off" />
					<?php endif; ?>
					<p class="mee-lang-nota"><?php esc_html_e( 'La chiave e\' tua e resta sul tuo sito. Non la vediamo e non la usiamo noi.', 'mee-lang' ); ?></p>
					<p class="mee-lang-nota"><?php esc_html_e( 'Se lasci il campo vuoto la chiave che c\'e\' resta: non si cancella per sbaglio.', 'mee-lang' ); ?></p>
					<p id="mee-lang-prova-esito" class="mee-lang-nota" role="status" aria-live="polite"></p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="mee-lang-lingua-chiave"><?php esc_html_e( 'Lingua di questa chiave', 'mee-lang' ); ?></label>
				</th>
				<td>
					<select name="mee_lang_lingua_chiave" id="mee-lang-lingua-chiave" class="mee-lang-select">
						<?php foreach ( $attive as $codice ) : ?>
							<option value="<?php echo esc_attr( $codice ); ?>" <?php selected( $codice, $lingua_tast ); ?>><?php echo esc_html( mee_lang_nome_tradotto( $codice ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="mee-lang-glossario"><?php esc_html_e( 'Glossario', 'mee-lang' ); ?></label>
				</th>
				<td>
					<textarea name="mee_lang_glossario" id="mee-lang-glossario" class="large-text" rows="6"><?php echo esc_textarea( $glossario ); ?></textarea>
					<p class="mee-lang-nota"><?php esc_html_e( 'Una voce per riga. Serve per i nomi dei piatti, i marchi e le parole che non vanno tradotte.', 'mee-lang' ); ?></p>
				</td>
			</tr>
			<?php if ( $woo ) : ?>
			<tr>
				<th scope="row"><?php esc_html_e( 'Negozio', 'mee-lang' ); ?></th>
				<td>
					<label for="mee-lang-woo">
						<input type="checkbox" name="mee_lang_woocommerce" id="mee-lang-woo" value="1" <?php checked( $woo_acceso ); ?> />
						<?php esc_html_e( 'Traduci anche il negozio WooCommerce', 'mee-lang' ); ?>
					</label>
				</td>
			</tr>
			<?php endif; ?>
			<tr>
				<th scope="row"><?php esc_html_e( 'Quando una traduzione e\' pronta', 'mee-lang' ); ?></th>
				<td>
					<?php
					/* [28/10/2026] Di serie la copia resta in bozza. «Subito» e' una scelta SUA: salvata
					   qui, e' lei che autorizza mee-lang a pubblicare le copie appena tradotte. */
					$quando_pronta = function_exists( 'mee_lang_quando_pronta' ) ? mee_lang_quando_pronta() : 'bozza';
					?>
					<p>
						<label for="mee-lang-quando-bozza">
							<input type="radio" name="mee_lang_quando_pronta" id="mee-lang-quando-bozza" value="bozza" <?php checked( 'bozza', $quando_pronta ); ?> />
							<?php esc_html_e( 'Lasciala in bozza, la rivedo io', 'mee-lang' ); ?>
						</label>
					</p>
					<p>
						<label for="mee-lang-quando-subito">
							<input type="radio" name="mee_lang_quando_pronta" id="mee-lang-quando-subito" value="subito" <?php checked( 'subito', $quando_pronta ); ?> />
							<?php esc_html_e( 'Pubblicala subito', 'mee-lang' ); ?>
						</label>
					</p>
					<p class="mee-lang-nota"><?php esc_html_e( 'Vale per le copie create dalla traduzione automatica. Con «Pubblicala subito» vanno online appena tradotte, senza che tu le legga.', 'mee-lang' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Ascolta questa pagina', 'mee-lang' ); ?></th>
				<td>
					<label for="mee-lang-ascolto-attivo">
						<input type="checkbox" name="mee_lang_ascolto_attivo" id="mee-lang-ascolto-attivo" value="1" <?php checked( (bool) get_option( 'mee_lang_ascolto_attivo', 1 ) ); ?> />
						<?php esc_html_e( 'Mostra il pulsante «Ascolta» accanto al titolo delle pagine', 'mee-lang' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Selettore di lingua', 'mee-lang' ); ?></th>
				<td>
					<label for="mee-lang-selettore-menu">
						<input type="checkbox" name="mee_lang_selettore_nel_menu" id="mee-lang-selettore-menu" value="1" <?php checked( (bool) get_option( 'mee_lang_selettore_nel_menu', 0 ) ); ?> />
						<?php esc_html_e( 'Metti il selettore delle lingue in fondo al menu', 'mee-lang' ); ?>
					</label>
					<p style="margin-top:10px;">
						<label for="mee-lang-selettore-bandiere">
							<input type="checkbox" name="mee_lang_selettore_bandiere" id="mee-lang-selettore-bandiere" value="1" <?php checked( (bool) get_option( 'mee_lang_selettore_bandiere', 1 ) ); ?> />
							<?php esc_html_e( 'Mostra le bandierine', 'mee-lang' ); ?>
						</label>
					</p>
					<p>
						<label for="mee-lang-selettore-nomi">
							<input type="checkbox" name="mee_lang_selettore_nomi" id="mee-lang-selettore-nomi" value="1" <?php checked( (bool) get_option( 'mee_lang_selettore_nomi', 1 ) ); ?> />
							<?php esc_html_e( 'Mostra il nome della lingua', 'mee-lang' ); ?>
						</label>
					</p>
					<p>
						<label for="mee-lang-selettore-nome-in"><?php esc_html_e( 'Nome della lingua', 'mee-lang' ); ?></label>
						<select name="mee_lang_selettore_nome_in" id="mee-lang-selettore-nome-in">
							<option value="sua" <?php selected( get_option( 'mee_lang_selettore_nome_in', 'sua' ), 'sua' ); ?>><?php esc_html_e( 'Nella sua lingua (Deutsch, Nederlands)', 'mee-lang' ); ?></option>
							<option value="visitatore" <?php selected( get_option( 'mee_lang_selettore_nome_in', 'sua' ), 'visitatore' ); ?>><?php esc_html_e( 'Nella lingua della pagina che si sta guardando', 'mee-lang' ); ?></option>
						</select>
					</p>
					<p>
						<label for="mee-lang-selettore-scritta"><?php esc_html_e( 'Scritta della lingua', 'mee-lang' ); ?></label>
						<select name="mee_lang_selettore_scritta" id="mee-lang-selettore-scritta">
							<option value="nome" <?php selected( get_option( 'mee_lang_selettore_scritta', 'nome' ), 'nome' ); ?>><?php esc_html_e( 'Nome intero (Nederlands)', 'mee-lang' ); ?></option>
							<option value="sigla" <?php selected( get_option( 'mee_lang_selettore_scritta', 'nome' ), 'sigla' ); ?>><?php esc_html_e( 'Sigla (nl)', 'mee-lang' ); ?></option>
						</select>
					</p>
					<p>
						<label for="mee-lang-selettore-forma"><?php esc_html_e( 'Come si vede', 'mee-lang' ); ?></label>
						<select name="mee_lang_selettore_forma" id="mee-lang-selettore-forma">
							<option value="affiancate" <?php selected( get_option( 'mee_lang_selettore_forma', 'affiancate' ), 'affiancate' ); ?>><?php esc_html_e( 'Una accanto all\'altra', 'mee-lang' ); ?></option>
							<option value="tendina" <?php selected( get_option( 'mee_lang_selettore_forma', 'affiancate' ), 'tendina' ); ?>><?php esc_html_e( 'Menu a tendina', 'mee-lang' ); ?></option>
						</select>
					</p>
					<p>
						<label for="mee-lang-selettore-grandezza"><?php esc_html_e( 'Grandezza del selettore', 'mee-lang' ); ?></label>
						<select name="mee_lang_selettore_grandezza" id="mee-lang-selettore-grandezza">
							<option value="normale" <?php selected( get_option( 'mee_lang_selettore_grandezza', 'normale' ), 'normale' ); ?>><?php esc_html_e( 'Normale', 'mee-lang' ); ?></option>
							<option value="grande" <?php selected( get_option( 'mee_lang_selettore_grandezza', 'normale' ), 'grande' ); ?>><?php esc_html_e( 'Grande', 'mee-lang' ); ?></option>
						</select>
					</p>
					<p>
						<label for="mee-lang-selettore-footer">
							<input type="checkbox" name="mee_lang_selettore_footer" id="mee-lang-selettore-footer" value="1" <?php checked( (bool) get_option( 'mee_lang_selettore_footer', 0 ) ); ?> />
							<?php esc_html_e( 'Metti il selettore anche in fondo alla pagina, sopra il footer', 'mee-lang' ); ?>
						</label>
					</p>
					<p class="mee-lang-nota"><?php esc_html_e( 'Scegli tu come mostrarlo: solo bandierine, solo nomi, oppure tutti e due. Se togli entrambi restano i nomi, altrimenti non si capirebbe piu\' niente.', 'mee-lang' ); ?></p>
					<p class="mee-lang-nota"><?php esc_html_e( 'Se preferisci metterlo dove vuoi tu, lascia spento e usa il blocco [mee_lang_lingue]. Con una lingua sola non compare comunque.', 'mee-lang' ); ?></p>
				</td>
			</tr>
			</tbody>
		</table>

		<p>
			<button type="submit" class="button button-primary mee-lang-bottone mee-lang-bottone-grande">
				<?php esc_html_e( 'Salva impostazioni', 'mee-lang' ); ?>
			</button>
			<button type="button" class="button mee-lang-bottone" id="mee-lang-prova-connessione">
				<?php esc_html_e( 'Prova la connessione', 'mee-lang' ); ?>
			</button>
		</p>
	</form>

	<p class="mee-lang-pie">
		<?php
		printf(
			/* translators: 1: versione del plugin, 2: numero di lingue attive. */
			esc_html__( 'mee-lang versione %1$s. Lingue attive: %2$d.', 'mee-lang' ),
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
 * ADOTTA le pagine che ci sono gia' (vedi includes/import.php) e scrive solo i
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
 * 84 gruppi di pagine, 312 stringhe tradotte.»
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
			_n( '%d lingua', '%d lingue', $lingue, 'mee-lang' ),
			$lingue
		);
	}
	if ( $gruppi > 0 ) {
		$pezzi[] = sprintf(
			/* translators: %d: quanti gruppi di pagine tradotte. */
			_n( '%d gruppo di pagine', '%d gruppi di pagine', $gruppi, 'mee-lang' ),
			$gruppi
		);
	}
	if ( $stringhe > 0 ) {
		$pezzi[] = sprintf(
			/* translators: %d: quante stringhe tradotte. */
			_n( '%d stringa tradotta', '%d stringhe tradotte', $stringhe, 'mee-lang' ),
			$stringhe
		);
	}

	if ( array() === $pezzi ) {
		return sprintf(
			/* translators: %s: nome dell'altro plugin multilingue. */
			__( 'Ho trovato %s su questo sito.', 'mee-lang' ),
			$nome
		);
	}

	return sprintf(
		/* translators: 1: nome dell'altro plugin, 2: elenco dei numeri trovati. */
		__( 'Ho trovato %1$s su questo sito: %2$s.', 'mee-lang' ),
		$nome,
		implode( ', ', $pezzi )
	);
}

/**
 * Il riassunto del preventivo (dry-run), in italiano semplice, dentro un pezzo
 * di HTML. Lo usa la pagina e lo usa la rotta AJAX del bottone "Vediamo cosa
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
			/* translators: 1: quante pagine, 2: quante lingue, 3: quanti gruppi. */
			esc_html( _n( 'Porto dentro %1$d pagina in %2$d lingue (%3$d gruppi).', 'Porto dentro %1$d pagine in %2$d lingue (%3$d gruppi).', $post, 'mee-lang' ) ),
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
			esc_html( _n( 'Adesso ci sono %d gruppo da importare.', 'Adesso ci sono %d gruppi da importare.', $da_fare, 'mee-lang' ) ),
			(int) $da_fare
		);
		echo '</p>';
	}

	if ( $orfani > 0 ) {
		echo '<p class="mee-lang-nota">';
		printf(
			/* translators: %d: quanti gruppi hanno una sola pagina valida. */
			esc_html( _n( '%d gruppo ha una sola pagina valida e lo salto.', '%d gruppi hanno una sola pagina valida e li salto.', $orfani, 'mee-lang' ) ),
			(int) $orfani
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
		<h3 class="mee-lang-titolo-piccolo"><?php esc_html_e( 'Termini e contenuti che restano', 'mee-lang' ); ?></h3>
		<ul class="mee-lang-importa-elenco">
			<li>
				<?php
				printf(
					/* translators: %d: quanti termini tradotti (categorie, tag). */
					esc_html( in_array( $fonte, array( 'wpml', 'polylang' ), true )
						/* translators: %d: quanti termini tradotti (categorie, tag). */
						? _n( 'Le categorie e i tag tradotti (%d) verranno importati.', 'Le categorie e i tag tradotti (%d) verranno importati.', $termini, 'mee-lang' )
						/* translators: %d: quanti termini tradotti (categorie, tag). */
						: _n( 'Le categorie e i tag tradotti (%d) restano nella fonte: questo lettore non li importa ancora.', 'Le categorie e i tag tradotti (%d) restano nella fonte: questo lettore non li importa ancora.', $termini, 'mee-lang' ) ),
					(int) $termini
				);
				?>
			</li>
			<li>
				<?php
				printf(
					/* translators: %d: quanti commenti tradotti. */
					esc_html( _n( 'I commenti tradotti (%d): restano dove sono.', 'I commenti tradotti (%d): restano dove sono.', $commenti, 'mee-lang' ) ),
					(int) $commenti
				);
				?>
			</li>
			<?php if ( array() !== $altri ) : ?>
			<li>
				<?php
				printf(
					/* translators: %s: elenco degli altri plugin multilingue. */
					esc_html__( 'Questi plugin non li so ancora leggere: %s.', 'mee-lang' ),
					esc_html( implode( ', ', $altri ) )
				);
				?>
			</li>
			<?php endif; ?>
		</ul>
	</div>

	<?php
	/* [8/11/2026] Ordine del titolare: il link per avere altre lingue ci deve
	   stare, se no nessuno sa come comprarle. Discreto, in fondo alle
	   impostazioni, con una frase sola e senza pubblicita' dentro i messaggi
	   del plugin: cosi' resta anche la regola 5 di wordpress.org. */
	?>
	<p class="mee-lang-nota" style="margin:18px 0 0;">
		<?php
		printf(
			/* translators: %s: link to the add-on page. */
			esc_html__( 'This version handles the site language and one translation language. More languages: %s.', 'mee-lang' ),
			'<a href="' . esc_url( 'https://mee-table.com/mee-lang' ) . '" target="_blank" rel="noopener">' . esc_html__( 'mee-lang add-on', 'mee-lang' ) . '</a>'
		);
		?>
	</p>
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

	/* Il preventivo si calcola UNA volta per ogni fonte presente: serve alla
	   pagina e serve alle lingue da confermare. E' una lettura, non scrive. */
	$prove = array();
	foreach ( $presenti as $codice => $dati ) {
		$prove[ $codice ] = function_exists( 'mee_lang_import_prova' ) ? mee_lang_import_prova( $codice ) : array();
	}

	$lavoro    = function_exists( 'mee_lang_import_in_corso' ) ? mee_lang_import_in_corso() : false;
	$elenco    = function_exists( 'mee_lang_import_elenco' ) ? mee_lang_import_elenco() : array();
	$indirizzo = admin_url( 'admin-post.php' );
	$primo     = array() !== $prove ? reset( $prove ) : array();

	?>
	<?php /* [8/11/2026] Il controllo dei collegamenti e la tabella degli indirizzi
	   NON stanno piu' qui in cima: un traduttore apre Importa, vede l'import,
	   e basta. Il controllo vive in fondo, dopo l'importazione. */ ?>
	<h2 class="mee-lang-titolo"><?php esc_html_e( 'Cosa ho trovato', 'mee-lang' ); ?></h2>
	<?php if ( array() === (array) $fonti ) : ?>
		<p class="mee-lang-spiega"><?php esc_html_e( 'I lettori non sono ancora installati.', 'mee-lang' ); ?></p>
	<?php elseif ( array() === $presenti ) : ?>
		<p class="mee-lang-spiega">
			<?php esc_html_e( 'Non ho trovato nessun altro plugin multilingue su questo sito. Non c\'e\' niente da importare: le lingue le scegli tu in "Lingue".', 'mee-lang' ); ?>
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
			printf( esc_html__( "Finché %s è attivo, mee-lang non cambia niente sul sito: fai l'import e lo spegnerà da solo.", 'mee-lang' ), esc_html( $mee_lang_nome_fonte_attiva ) );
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

	<?php if ( function_exists( 'mee_lang_import_lingue_escluse' ) && array() !== mee_lang_import_lingue_escluse() ) : ?>
		<div class="notice notice-warning inline"><p>
			<?php
			/* translators: %s: language codes */
			printf( esc_html__( 'Il vecchio plugin resta acceso e il sito non cambia: queste lingue non sono in questa versione (si aggiungono con l\'add-on separato di mee-table.com): %s.', 'mee-lang' ), esc_html( implode( ', ', mee_lang_import_lingue_escluse() ) ) );
			?>
		</p></div>
	<?php endif; ?>

	<?php if ( isset( $presenti['weglot'] ) && current_user_can( 'manage_options' ) ) : ?>
		<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-importa-avvia" enctype="multipart/form-data">
			<input type="hidden" name="action" value="mee_lang_weglot_carica" />
			<?php wp_nonce_field( 'mee_lang_weglot_carica' ); ?>
			<p class="mee-lang-scelta">
				<label class="mee-lang-etichetta"><?php esc_html_e( 'Carica i file esportati da Weglot', 'mee-lang' ); ?></label>
				<input type="file" name="mee_lang_weglot_file[]" multiple accept=".csv,.xliff,.xlf" />
			</p>
			<p class="mee-lang-azione">
				<button type="submit" class="button button-primary mee-lang-bottone mee-lang-bottone-grande mee-lang-cta">
					<?php esc_html_e( 'Carica', 'mee-lang' ); ?>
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
			<h2 class="mee-lang-titolo"><?php echo esc_html( sprintf( /* translators: %s: nome dell'altro plugin. */ __( 'Cosa importerebbe da %s', 'mee-lang' ), $nome_fonte ) ); ?></h2>

			<p>
				<button type="button" class="button mee-lang-bottone mee-lang-bottone-prova"
					data-mee-lang-importa-prova="<?php echo esc_attr( $codice ); ?>"
					data-mee-lang-scatola="<?php echo esc_attr( $scatola ); ?>">
					<?php esc_html_e( 'Vediamo cosa importerebbe', 'mee-lang' ); ?>
				</button>
			</p>

			<div class="mee-lang-importa-prova" id="<?php echo esc_attr( $scatola ); ?>">
				<?php
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- il riassunto e' gia' ripulito campo per campo dentro la funzione
				echo mee_lang_import_riassunto_prova( $prova );
				?>
			</div>

			<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-importa-avvia">
				<input type="hidden" name="action" value="mee_lang_import_avvia" />
				<input type="hidden" name="mee_lang_fonte" value="<?php echo esc_attr( $codice ); ?>" />
				<?php wp_nonce_field( 'mee_lang_import_avvia' ); ?>

				<?php if ( ! empty( $ignote ) ) : ?>
					<fieldset class="mee-lang-importa-lingue">
						<legend class="mee-lang-etichetta"><?php esc_html_e( 'Le lingue da confermare', 'mee-lang' ); ?></legend>
						<p class="mee-lang-nota"><?php esc_html_e( 'Queste lingue non le riconosco: dimmi tu che lingua sono, oppure scegli di non importarle. Finche\' non le confermi non parto.', 'mee-lang' ); ?></p>
						<?php foreach ( $ignote as $codice_ignoto ) : ?>
							<?php $codice_ignoto = (string) $codice_ignoto; ?>
							<?php if ( '' === $codice_ignoto ) : ?>
								<?php continue; ?>
							<?php endif; ?>
							<p class="mee-lang-scelta">
								<label class="mee-lang-etichetta" for="mee-lang-importa-lingua-<?php echo esc_attr( $codice . '-' . $codice_ignoto ); ?>"><?php echo esc_html( $codice_ignoto ); ?></label>
								<select name="mee_lang_lingua[<?php echo esc_attr( $codice_ignoto ); ?>]" id="mee-lang-importa-lingua-<?php echo esc_attr( $codice . '-' . $codice_ignoto ); ?>" class="mee-lang-select">
									<option value=""><?php esc_html_e( 'Non importare questa lingua', 'mee-lang' ); ?></option>
									<?php foreach ( mee_lang_lingue_disponibili() as $codice_lingua => $nome_lingua ) : ?>
										<option value="<?php echo esc_attr( $codice_lingua ); ?>"><?php echo esc_html( mee_lang_nome_tradotto( $codice_lingua ) ); ?></option>
									<?php endforeach; ?>
								</select>
							</p>
						<?php endforeach; ?>
						<?php if ( $ignote_post > 0 ) : ?>
							<?php /* Onesta': se non si conferma niente quelle pagine restano fuori. NON si promette che arrivino lo stesso. */ ?>
							<p class="mee-lang-nota mee-lang-importa-ignote-fuori">
								<?php
								printf(
									/* translators: %d: quante pagine restano fuori se non si conferma la lingua. */
									esc_html( _n( 'Se non confermi niente, %d pagina resta fuori: quella pagina non la porto dentro.', 'Se non confermi niente, %d pagine restano fuori: quelle pagine non le porto dentro.', $ignote_post, 'mee-lang' ) ),
									(int) $ignote_post
								);
								?>
							</p>
						<?php endif; ?>
					</fieldset>
				<?php endif; ?>

				<p class="mee-lang-azione">
					<button type="submit" class="button button-primary mee-lang-bottone mee-lang-bottone-grande mee-lang-cta">
						<?php esc_html_e( 'Importa adesso', 'mee-lang' ); ?>
					</button>
				</p>
			</form>
		<?php endforeach; ?>

	<?php endif; ?>

	<?php if ( is_array( $lavoro ) && ! empty( $lavoro['id'] ) ) : ?>
		<?php
		/* LA BARRA DELL'IMPORT: c'e' solo quando c'e' un lavoro in corso, e si
		   aggiorna da sola chiamando la rotta AJAX. Non blocca la pagina: la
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
			<p class="mee-lang-nota"><?php esc_html_e( 'L\'import va avanti da solo. Puoi anche chiudere questa pagina: riprende quando torni.', 'mee-lang' ); ?></p>
		</div>

		<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-inline">
			<input type="hidden" name="action" value="mee_lang_import_ferma" />
			<input type="hidden" name="mee_lang_lavoro" value="<?php echo esc_attr( $lavoro['id'] ); ?>" />
			<?php wp_nonce_field( 'mee_lang_import_ferma' ); ?>
			<button type="submit" class="button mee-lang-bottone"><?php esc_html_e( 'Ferma l\'import', 'mee-lang' ); ?></button>
		</form>
	<?php endif; ?>

	<?php
	/* [31/10/2026] Senza un plugin da cui importare il riquadro non dice niente di vero
	   («le categorie (0) restano nella fonte»): non si mostra. */
	if ( array() !== $presenti ) {
		mee_lang_import_cosa_non_importo( $primo );
	}
	?>

	<?php if ( array() !== (array) $elenco ) : ?>
		<h2 class="mee-lang-titolo"><?php esc_html_e( 'Annulla l\'import', 'mee-lang' ); ?></h2>
		<p class="mee-lang-spiega"><?php esc_html_e( 'Toglie solo i dati di mee-lang. Le pagine e le traduzioni dell\'altro plugin restano dove sono.', 'mee-lang' ); ?></p>
		<?php foreach ( $elenco as $riga ) : ?>
			<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-inline">
				<input type="hidden" name="action" value="mee_lang_import_annulla" />
				<input type="hidden" name="mee_lang_lavoro" value="<?php echo esc_attr( $riga['id'] ); ?>" />
				<?php wp_nonce_field( 'mee_lang_import_annulla' ); ?>
				<button type="submit" class="button mee-lang-bottone mee-lang-bottone-rifai"
					data-mee-lang-conferma="<?php echo esc_attr__( 'Annullare l\'import? Toglie solo i dati di mee-lang. Le pagine e le traduzioni dell\'altro plugin restano dove sono.', 'mee-lang' ); ?>">
					<?php esc_html_e( 'Annulla l\'import', 'mee-lang' ); ?>
				</button>
			</form>
		<?php endforeach; ?>
	<?php endif; ?>

	<?php if ( array() !== $presenti ) : ?>
		<p class="mee-lang-nota mee-lang-importa-dopo">
			<?php esc_html_e( 'A fine import il vecchio plugin si spegne da solo. «Annulla l\'import» lo riaccende e rimette tutto com\'era.', 'mee-lang' ); ?>
		</p>
	<?php endif; ?>

	<?php
	/* [8/11/2026] Il controllo dei collegamenti sta QUI, in fondo, DOPO tutto
	   l'import: prima si importa, poi si controlla. Non si calcola aprendo la
	   pagina: se il risultato non c'e' in cache, c'e' solo il bottone. */
	if ( function_exists( 'mee_lang_controllo_gruppi_html' ) ) {
		$mee_lang_controllo_html = mee_lang_controllo_gruppi_html();
		if ( '' !== (string) $mee_lang_controllo_html ) {
			echo '<h2 class="mee-lang-titolo">' . esc_html__( 'Collegamenti fra le lingue', 'mee-lang' ) . '</h2>';
			echo $mee_lang_controllo_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML gia' ripulito riga per riga in controllo-gruppi.php.
		} elseif ( function_exists( 'wp_create_nonce' ) ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:12px 0;">';
			echo '<input type="hidden" name="action" value="mee_lang_controllo_adesso" />';
			wp_nonce_field( 'mee_lang_controllo_adesso' );
			echo '<button type="submit" class="button">' . esc_html__( 'Check the language links now', 'mee-lang' ) . '</button>';
			echo '</form>';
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
 *  1. il bottone "Vediamo cosa importerebbe" chiede il preventivo alla rotta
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

	/* [5/11/2026] Import automatico all'attivazione: se l'URL porta
	   mee_lang_auto=1, parte da solo il primo bottone Importa che trova. */
	if ( /[?&]mee_lang_auto=1(?:&|$)/.test( window.location.search ) ) {
		window.addEventListener( 'load', function () {
			var campo = document.querySelector( 'form.mee-lang-importa-avvia input[name="mee_lang_fonte"]' );
			var form  = campo && campo.closest ? campo.closest( 'form' ) : null;
			var bottone = form ? form.querySelector( 'button[type="submit"]' ) : null;
			if ( bottone ) {
				bottone.click();
			}
		} );
	}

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

	/* 1. "Vediamo cosa importerebbe" (la prova a vuoto). */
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
 * La rotta AJAX che fa un pezzo di import e risponde con i numeri.
 *
 * Senza permesso si risponde `wp_send_json_error` con codice 403: **mai un
 * errore fatale**, mai una pagina bianca a meta' barra. Il gettone si controlla
 * per primo: un gettone scaduto e' un `wp_die` di WordPress.
 */
function mee_lang_import_pezzo_ajax() {
	check_ajax_referer( 'mee_lang_import', 'nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error(
			array( 'messaggio' => __( 'Non hai i permessi per fare questa modifica.', 'mee-lang' ) ),
			403
		);
	}

	if ( ! function_exists( 'mee_lang_import_un_pezzo' ) ) {
		wp_send_json_error(
			array( 'messaggio' => __( 'Il motore dell\'import non e\' ancora caricato.', 'mee-lang' ) ),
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
 * La rotta AJAX del bottone "Vediamo cosa importerebbe": rifa' il preventivo e
 * risponde con il pezzo di HTML da mettere nella scatola.
 */
function mee_lang_import_prova_ajax() {
	check_ajax_referer( 'mee_lang_import', 'nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error(
			array( 'messaggio' => __( 'Non hai i permessi per fare questa modifica.', 'mee-lang' ) ),
			403
		);
	}

	if ( ! function_exists( 'mee_lang_import_prova' ) ) {
		wp_send_json_error(
			array( 'messaggio' => __( 'Il motore dell\'import non e\' ancora caricato.', 'mee-lang' ) ),
			500
		);
	}

	$fonte = isset( $_POST['fonte'] ) && is_scalar( $_POST['fonte'] ) ? sanitize_key( wp_unslash( $_POST['fonte'] ) ) : '';
	$prova = mee_lang_import_prova( $fonte );

	wp_send_json_success(
		array(
			'html'      => mee_lang_import_riassunto_prova( $prova ),
			'ignote'    => isset( $prova['ignote'] ) && is_array( $prova['ignote'] ) ? array_values( $prova['ignote'] ) : array(),
			'messaggio' => __( 'Ecco cosa si puo\' importare.', 'mee-lang' ),
		)
	);
}

/**
 * "Importa adesso": avvia il lavoro a blocchi.
 *
 * La mappa delle lingue arriva dal modulo (`mee_lang_lingua[codice]`): l'utente
 * puo' confermare le lingue che non riconosciamo, o dire di non importarle. Una
 * lingua vuota vuol dire "non importare questa lingua", ed e' una scelta
 * legittima: i suoi membri si saltano e gli altri si adottano lo stesso.
 */
function mee_lang_import_avvia_azione() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Non hai i permessi per fare questa modifica.', 'mee-lang' ), 403 );
	}
	check_admin_referer( 'mee_lang_import_avvia' );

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
		wp_die( esc_html__( 'Non hai i permessi per fare questa modifica.', 'mee-lang' ), 403 );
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
	if ( function_exists( 'mee_lang_wg2_salva_righe' ) ) {
		mee_lang_wg2_salva_righe( $raccolte, false );
	}

	if ( function_exists( 'mee_lang_torna_al_pannello' ) ) {
		mee_lang_torna_al_pannello( 'importa', 'import_niente' );
	}
}
/**
 * "Ferma l'import": da quel momento il pezzo successivo non fa niente. Le
 * pagine gia' importate restano dove sono.
 */
function mee_lang_import_ferma_azione() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Non hai i permessi per fare questa modifica.', 'mee-lang' ), 403 );
	}
	check_admin_referer( 'mee_lang_import_ferma' );

	$id    = isset( $_POST['mee_lang_lavoro'] ) && is_scalar( $_POST['mee_lang_lavoro'] ) ? sanitize_text_field( wp_unslash( $_POST['mee_lang_lavoro'] ) ) : '';
	$fatto = function_exists( 'mee_lang_import_ferma' ) && mee_lang_import_ferma( $id );

	mee_lang_torna_al_pannello( 'importa', $fatto ? 'import_fermato' : 'import_niente' );
}

/**
 * "Annulla l'import": toglie SOLO i nostri tre meta dalle pagine registrate in
 * quel lavoro. Non tocca i post, i loro contenuti, ne' i dati dell'altro
 * plugin: la fonte e' la rete di sicurezza, e resta.
 */
function mee_lang_import_annulla_azione() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Non hai i permessi per fare questa modifica.', 'mee-lang' ), 403 );
	}
	check_admin_referer( 'mee_lang_import_annulla' );

	$id    = isset( $_POST['mee_lang_lavoro'] ) && is_scalar( $_POST['mee_lang_lavoro'] ) ? sanitize_text_field( wp_unslash( $_POST['mee_lang_lavoro'] ) ) : '';
	$esito = function_exists( 'mee_lang_import_annulla' ) ? mee_lang_import_annulla( $id ) : array( 'toccati' => 0, 'puliti' => 0 );

	if ( is_array( $esito ) && ! empty( $esito['toccati'] ) ) {
		mee_lang_torna_al_pannello( 'importa', 'import_annullato', array( 'mee_lang_quante' => (int) $esito['puliti'] ) );
	}

	mee_lang_torna_al_pannello( 'importa', 'import_niente' );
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
	   pagina dopo mostra lo stato nuovo e non quello in cache. */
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
 * la pagina si ricarica e basta. Il gettone e il permesso si controllano qui,
 * prima di toccare qualunque cosa.
 */
function mee_lang_salva_lingue() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Non hai i permessi per fare questa modifica.', 'mee-lang' ), 403 );
	}
	check_admin_referer( 'mee_lang_salva_lingue' );

	$azione = mee_lang_normalizza_codice( isset( $_POST['mee_lang_azione'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_azione'] ) ) : '' );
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
		wp_die( esc_html__( 'Non hai i permessi per fare questa modifica.', 'mee-lang' ), 403 );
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

	$lingua_chiave = mee_lang_lingua_valida(
		isset( $_POST['mee_lang_lingua_chiave'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_lingua_chiave'] ) ) : '',
		mee_lang_sito()
	);

	update_option( 'mee_lang_fornitore', $servizio );
	update_option( 'mee_lang_modello', $modello );
	update_option( 'mee_lang_glossario', $glossario );
	update_option( 'mee_lang_lingua_chiave', $lingua_chiave );
	update_option( 'mee_lang_woocommerce', empty( $_POST['mee_lang_woocommerce'] ) ? 0 : 1 );
	/* [28/10/2026] «Subito» solo se l'utente l'ha scelto lui; ogni altro valore e' «bozza». */
	update_option( 'mee_lang_quando_pronta', ( isset( $_POST['mee_lang_quando_pronta'] ) && 'subito' === sanitize_key( wp_unslash( $_POST['mee_lang_quando_pronta'] ) ) ) ? 'subito' : 'bozza' );
	update_option( 'mee_lang_selettore_nel_menu', empty( $_POST['mee_lang_selettore_nel_menu'] ) ? 0 : 1 );
	update_option( 'mee_lang_ascolto_attivo', empty( $_POST['mee_lang_ascolto_attivo'] ) ? 0 : 1 );
	/* [26/10/2026] Ordine del titolare: il selettore deve essere opzionale e personalizzabile. */
	update_option( 'mee_lang_selettore_bandiere', empty( $_POST['mee_lang_selettore_bandiere'] ) ? 0 : 1 );
	update_option( 'mee_lang_selettore_nomi', empty( $_POST['mee_lang_selettore_nomi'] ) ? 0 : 1 );
	$mee_grandezza = isset( $_POST['mee_lang_selettore_grandezza'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_selettore_grandezza'] ) ) : 'normale';
	update_option( 'mee_lang_selettore_grandezza', 'grande' === $mee_grandezza ? 'grande' : 'normale' );
	update_option( 'mee_lang_selettore_footer', empty( $_POST['mee_lang_selettore_footer'] ) ? 0 : 1 );
	/* [31/10/2026] Tendina o affiancate, nome nella sua lingua o in quella della pagina. */
	update_option( 'mee_lang_selettore_forma', ( isset( $_POST['mee_lang_selettore_forma'] ) && 'tendina' === sanitize_key( wp_unslash( $_POST['mee_lang_selettore_forma'] ) ) ) ? 'tendina' : 'affiancate' );
	update_option( 'mee_lang_selettore_nome_in', ( isset( $_POST['mee_lang_selettore_nome_in'] ) && 'visitatore' === sanitize_key( wp_unslash( $_POST['mee_lang_selettore_nome_in'] ) ) ) ? 'visitatore' : 'sua' );
	update_option( 'mee_lang_selettore_scritta', ( isset( $_POST['mee_lang_selettore_scritta'] ) && 'sigla' === sanitize_key( wp_unslash( $_POST['mee_lang_selettore_scritta'] ) ) ) ? 'sigla' : 'nome' );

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
 * Il pulsante "Traduci ora" (tutte le copie mancanti) e il pulsante "Traduci"
 * di una riga sola.
 *
 * Non chiama nessuna API: crea la copia con mee_lang_crea_traduzione(), che e'
 * la stessa funzione che usera' la traduzione automatica quando arrivera'.
 */
function mee_lang_traduci_azione() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Non hai i permessi per fare questa modifica.', 'mee-lang' ), 403 );
	}
	check_admin_referer( 'mee_lang_traduci' );

	$azione = mee_lang_normalizza_codice( isset( $_POST['mee_lang_azione'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_azione'] ) ) : '' );
	$tipo   = mee_lang_tipo_contenuto_valido( isset( $_POST['mee_lang_tipo'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_tipo'] ) ) : '' );
	$da     = mee_lang_lingua_valida( isset( $_POST['mee_lang_da'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_da'] ) ) : '', mee_lang_sito() );
	$lingua = mee_lang_lingua_valida( isset( $_POST['mee_lang_lingua'] ) ? sanitize_key( wp_unslash( $_POST['mee_lang_lingua'] ) ) : '' );

	$ritorno = array(
		'cosa' => $tipo,
		'da'   => $da,
		'a'    => $lingua,
	);

	/* La lingua del sito non si traduce in se stessa: si torna indietro col
	   messaggio, senza fare danni. */
	if ( '' === $lingua || $lingua === mee_lang_sito() ) {
		mee_lang_torna_al_pannello( 'traduci', 'non_tradotta', $ritorno );
	}

	/* LA STRADA NUOVA, e viene PRIMA: se c'e' un fornitore pronto e il cliente
	   non ha tolto la spunta, il lavoro a blocchi si avvia SUBITO. Non si
	   aspettano le copie: le fa il lavoro, una pagina per volta, come chiede il
	   compito ("per ogni pagina: crea la copia, traduce i segmenti, salva"). */
	$vuole_automatica = ! isset( $_POST['mee_lang_automatica'] ) || ! empty( $_POST['mee_lang_automatica'] );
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
	   le copie. E' il ripiego del compito: le pagine si creano vuote e le
	   scrive il cliente. */
	if ( ! function_exists( 'mee_lang_crea_traduzione' ) ) {
		mee_lang_torna_al_pannello( 'traduci', 'non_tradotta', $ritorno );
	}

	$fatte = 0;

	if ( 'uno' === $azione ) {
		$id = isset( $_POST['mee_lang_post'] ) ? (int) $_POST['mee_lang_post'] : 0;
		if ( $id > 0 && ! mee_lang_gia_tradotto( $id, $lingua ) && mee_lang_crea_traduzione( $id, $lingua ) ) {
			$fatte = 1;
		}
	} else {
		foreach ( mee_lang_contenuti_da_tradurre( $tipo, $da ) as $contenuto ) {
			$id = isset( $contenuto->ID ) ? (int) $contenuto->ID : 0;
			if ( $id <= 0 || mee_lang_gia_tradotto( $id, $lingua ) ) {
				continue;
			}
			if ( mee_lang_crea_traduzione( $id, $lingua ) ) {
				$fatte++;
			}
		}
	}

	$ritorno['mee_lang_quante'] = $fatte;

	/* Copie fatte e nessun fornitore collegato: si dice CHIARAMENTE che la
	   traduzione automatica non c'e' e che le pagine si scrivono a mano. E'
	   una scelta legittima, non un guasto. */
	if ( $fatte > 0 ) {
		mee_lang_torna_al_pannello( 'traduci', 'copie', $ritorno );
	}

	mee_lang_torna_al_pannello( 'traduci', 'non_tradotta', $ritorno );
}

/**
 * Il parametro di ritorno della scheda Traduci: cosa si sta traducendo, da dove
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
 * un numero: un ID storto non deve far toccare la pagina sbagliata.
 */
function mee_lang_id_dal_modulo() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce already verified by the calling function
	return isset( $_POST['mee_lang_post'] ) ? (int) $_POST['mee_lang_post'] : 0;
}

/**
 * Il pulsante "Traduci" di una riga: crea la copia completa (foto e
 * impaginazione comprese) con mee_lang_crea_traduzione().
 *
 * E' la stessa strada del "Traduci ora", ma su UNA riga sola: dopo il lavoro si
 * torna sulla scheda Traduci con il messaggio, cosi' la persona vede subito la
 * pastiglia nuova senza ricaricare a mano.
 */
function mee_lang_traduci_copia_azione() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Non hai i permessi per fare questa modifica.', 'mee-lang' ), 403 );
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

	$fatte = 0;
	if ( ! mee_lang_gia_tradotto( $id, $lingua ) && mee_lang_crea_traduzione( $id, $lingua ) ) {
		$fatte = 1;
	}

	$ritorno['mee_lang_quante'] = $fatte;
	/* Ricarica la scheda: la pastiglia nuova si vede subito, senza ricaricare a
	   mano. Il conteggio si ricalcola da solo perche' la pagina si ridisegna. */
	mee_lang_torna_al_pannello( 'traduci', $fatte > 0 ? 'tradotta' : 'non_tradotta', $ritorno );
}

/**
 * Il bottone "Aggiorna foto e impaginazione": il modo SICURO.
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
		wp_die( esc_html__( 'Non hai i permessi per fare questa modifica.', 'mee-lang' ), 403 );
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
		wp_die( esc_html__( 'Non hai i permessi per fare questa modifica.', 'mee-lang' ), 403 );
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
 * Il bottone "Salva i testi" della scheda SEO: titolo e descrizione di UNA
 * pagina in UNA lingua.
 *
 * Arriva da admin-post.php (niente ajax): il gettone e il permesso si
 * controllano qui, prima di toccare qualunque cosa. La chiamata al motore
 * (mee_lang_seo_salva) e' protetta col function_exists(): se seo.php non c'e'
 * ancora si torna indietro col messaggio, senza errori fatali.
 */
function mee_lang_salva_seo_azione() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Non hai i permessi per fare questa modifica.', 'mee-lang' ), 403 );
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
 * Il bottone "Salva gli alt" della scheda SEO: l'alt delle foto, una riga per
 * lingua.
 *
 * I campi arrivano come mee_lang_alt[ID_foto][lingua]. Ogni valore passa da
 * sanitize_text_field e ogni lingua da mee_lang_lingua_valida(): una lingua
 * inventata mandata a mano non entra. Anche qui la chiamata al motore e'
 * protetta col function_exists().
 */
function mee_lang_salva_alt_azione() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Non hai i permessi per fare questa modifica.', 'mee-lang' ), 403 );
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
