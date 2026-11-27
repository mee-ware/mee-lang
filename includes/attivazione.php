<?php
/**
 * mee-lang - vita del plugin: attivazione, disattivazione, aggiornamento di
 * versione e elenco di quello che si puo' cancellare.
 *
 * Regola di casa, scritta per esteso perche' qualcuno prima o poi la vorra'
 * cambiare: un plugin disattivato NON deve distruggere il sito. Alla
 * disattivazione non si cancella niente. Alla cancellazione (uninstall.php,
 * che non e' in questo file) si cancellano SOLO le impostazioni di mee-lang:
 * i post tradotti e i loro meta sono contenuto del cliente e restano dove
 * sono, anche se il plugin sparisce.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Il file principale del plugin: serve a WordPress per sapere a chi
   appartengono i due ganci. La costante la definisce mee-lang.php; se non c'e'
   (per esempio dentro una prova in PHP puro) si ricava da questo file. */
if ( defined( 'MEE_LANG_PLUGIN_FILE' ) ) {
	$mee_lang_file_plugin = MEE_LANG_PLUGIN_FILE;
} elseif ( defined( 'MEE_LANG_FILE' ) ) {
	$mee_lang_file_plugin = MEE_LANG_FILE;
} else {
	$mee_lang_file_plugin = dirname( __DIR__ ) . '/mee-lang.php';
}

register_activation_hook( $mee_lang_file_plugin, 'mee_lang_attiva' );
register_deactivation_hook( $mee_lang_file_plugin, 'mee_lang_disattiva' );

/* La versione si controlla quando si entra nel pannello: una lettura di
   option, niente di piu'. Nessuna migrazione distruttiva. */
add_action( 'admin_init', 'mee_lang_aggiorna_se_serve' );
add_action( 'admin_init', 'mee_lang_import_automatico_se_serve' );
add_action( 'admin_init', 'mee_lang_import_ripara_home' );
/* SOLO-PRO */
/* [12/11/2026] Se Free e Pro sono attivi insieme, il Free si spegne da solo e
   resta il Pro; l'avviso che lo dice compare una volta sola. */
add_action( 'admin_init', 'mee_lang_spegni_free_se_entrambi' );
add_action( 'admin_notices', 'mee_lang_avviso_free_spento' );
/* FINE-SOLO-PRO */

/**
 * La versione del plugin che sta girando adesso.
 */
function mee_lang_versione_corrente() {
	return defined( 'MEE_LANG_VERSION' ) ? (string) MEE_LANG_VERSION : '0.1.0';
}

/**
 * Cosa fa l'attivazione: due option e basta.
 *
 * - scrive mee_lang_version con la versione installata;
 * - se mee_lang_lingue non esiste la crea vuota (nessuna lingua aggiunta: la
 *   lingua del sito c'e' sempre e non serve scriverla da nessuna parte).
 *
 * NON crea pagine, NON chiama servizi esterni, NON tocca i contenuti: attivare
 * un plugin non deve cambiare il sito del cliente.
 */
function mee_lang_attiva() {
	update_option( 'mee_lang_version', mee_lang_versione_corrente() );

	if ( ! is_array( get_option( 'mee_lang_lingue', false ) ) ) {
		add_option( 'mee_lang_lingue', array() );
	}

	/* Alla prima attivazione si apre la scheda Importa (se c'e' WPML/Polylang con dati): l'import parte
	   solo col clic su «Import now» (revisione wordpress.org, 23/11/2026). */
	update_option( 'mee_lang_import_automatico', 1 );

	mee_lang_crea_le_tabelle();

	/* SOLO-PRO */
	/* [12/11/2026] Attivando uno dei due, l'altro si spegne da solo. Non si
	   fa fallire l'attivazione se la disattivazione non riesce. */
	mee_lang_disattiva_l_altro();
	/* FINE-SOLO-PRO */
}

/**
 * La versione della STRUTTURA del database (le tabelle nostre).
 *
 * Non e' la versione del plugin: la tabella della memoria delle traduzioni e'
 * una cache, e la sua struttura puo' cambiare in un aggiornamento senza che
 * cambi niente per chi usa il plugin. Tenendo qui un numero a parte si evita
 * di far girare dbDelta a ogni richiesta (che sarebbe un costo inutile su un
 * hosting di ristorante) e nello stesso tempo chi aggiorna il plugin se la
 * ritrova aggiornata da sola, senza disattivare e riattivare.
 */
define( 'MEE_LANG_DB_VERSION', '1' );

/**
 * Crea o aggiorna le tabelle di mee-lang.
 *
 * Si chiama all'attivazione e a ogni cambio di versione della struttura. La
 * funzione vera sta in memoria.php, che e' scritta in parallelo da un'altra
 * mano: la guardia function_exists() serve a non far morire l'attivazione se
 * quel modulo non e' ancora arrivato. Quando c'e', dbDelta e' idempotente e
 * si puo' chiamare quante volte si vuole.
 */
function mee_lang_crea_le_tabelle() {
	$fatta = get_option( 'mee_lang_db_version', '' );
	if ( $fatta === MEE_LANG_DB_VERSION ) {
		return false;
	}

	$creata = true;
	if ( function_exists( 'mee_lang_memoria_crea_tabella' ) ) {
		$creata = ( false !== mee_lang_memoria_crea_tabella() );
	}

	/* [7/11/2026] Il revisore: prima si registrava la versione anche quando
	   dbDelta non aveva creato la tabella, e il giro dopo non riprovava mai.
	   Adesso la versione si scrive solo se la tabella c'e' davvero. */
	if ( ! $creata ) {
		return false;
	}

	update_option( 'mee_lang_db_version', MEE_LANG_DB_VERSION );
	return true;
}

/**
 * Cosa fa la disattivazione: niente, ed e' voluto.
 *
 * Non si cancellano option, non si cancellano transient, non si toccano i
 * post tradotti. Chi disattiva un plugin per un'ora deve ritrovare il sito
 * esattamente come l'ha lasciato.
 */
function mee_lang_disattiva() {
	return;
}

/* SOLO-PRO */
/* -------------------------------------------------------------------------
 * [12/11/2026] Free e Pro sono lo stesso codice in due plugin separati. Se
 * restano attivi tutti e due, WordPress ne carica uno solo e l'utente non
 * capisce quale sta usando. Qui: attivando uno, l'altro si spegne da solo; e
 * se sono gia' attivi tutti e due, alla prima pagina di admin il Free si
 * spegne e resta il Pro.
 * ---------------------------------------------------------------------- */

/**
 * Il basename dell'ALTRO dei due plugin: se qui gira il Free torna il Pro, se
 * qui gira il Pro torna il Free. Vuoto se non si capisce chi siamo.
 *
 * @return string Basename (es. 'mee-lang/mee-lang.php') oppure stringa vuota.
 */
function mee_lang_basename_altro() {
	$file = defined( 'MEE_LANG_PLUGIN_FILE' ) ? MEE_LANG_PLUGIN_FILE : dirname( __DIR__ ) . '/mee-lang.php';
	$dir  = basename( dirname( $file ) );
	if ( 'mee-lang-pro' === $dir ) {
		return 'mee-lang/mee-lang.php';
	}
	if ( 'mee-lang' === $dir ) {
		return 'mee-lang-pro/mee-lang-pro.php';
	}
	return '';
}

/**
 * Disattiva l'altro dei due plugin, se e' attivo. Non fa fallire niente: se
 * le funzioni di WordPress mancano o la disattivazione non riesce, torna false.
 *
 * @return bool True se l'altro plugin e' stato disattivato, false altrimenti.
 */
function mee_lang_disattiva_l_altro() {
	$altro = mee_lang_basename_altro();
	if ( '' === $altro ) {
		return false;
	}

	/* is_plugin_active() e deactivate_plugins() stanno entrambe in
	   wp-admin/includes/plugin.php: la si carica una volta, come fa gia'
	   mee_lang_import_spegni_fonte() in import.php. */
	if ( ! function_exists( 'is_plugin_active' ) || ! function_exists( 'deactivate_plugins' ) ) {
		if ( defined( 'ABSPATH' ) && file_exists( ABSPATH . 'wp-admin/includes/plugin.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
	}
	if ( ! function_exists( 'is_plugin_active' ) || ! function_exists( 'deactivate_plugins' ) ) {
		return false;
	}
	if ( ! is_plugin_active( $altro ) ) {
		return false;
	}
	deactivate_plugins( $altro, true );
	return true;
}

/**
 * Se Free e Pro sono attivi tutti e due, spegne il Free e lascia il Pro; poi
 * mette un transient per l'avviso "una volta sola". Gira su admin_init.
 */
function mee_lang_spegni_free_se_entrambi() {
	if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
		return false;
	}
	if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
		return false;
	}
	if ( function_exists( 'current_user_can' ) && ! current_user_can( 'activate_plugins' ) ) {
		return false;
	}
	if ( ! function_exists( 'is_plugin_active' ) || ! function_exists( 'deactivate_plugins' ) ) {
		if ( defined( 'ABSPATH' ) && file_exists( ABSPATH . 'wp-admin/includes/plugin.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
	}
	if ( ! function_exists( 'is_plugin_active' ) || ! function_exists( 'deactivate_plugins' ) ) {
		return false;
	}

	/* Solo quando ci sono tutti e due: il Free si spegne, il Pro resta. */
	if ( ! is_plugin_active( 'mee-lang/mee-lang.php' ) || ! is_plugin_active( 'mee-lang-pro/mee-lang-pro.php' ) ) {
		return false;
	}

	deactivate_plugins( 'mee-lang/mee-lang.php', true );

	if ( function_exists( 'set_transient' ) ) {
		set_transient( 'mee_lang_free_spento', 1, 60 );
	}
	return true;
}

/**
 * L'avviso "Il mee-lang free e' stato disattivato da solo": si mostra solo se
 * il transient c'e', e appena mostrato il transient si cancella. Una volta.
 */
function mee_lang_avviso_free_spento() {
	if ( ! function_exists( 'get_transient' ) || ! get_transient( 'mee_lang_free_spento' ) ) {
		return;
	}
	if ( function_exists( 'current_user_can' ) && ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-info"><p>' . esc_html__( 'The free mee-lang was switched off by itself: the Pro version does everything.', 'mee-lang' ) . '</p></div>';
	if ( function_exists( 'delete_transient' ) ) {
		delete_transient( 'mee_lang_free_spento' );
	}
}
/* FINE-SOLO-PRO */

/**
 * L'elenco delle cose di mee-lang che uninstall.php PUO' cancellare. Solo le
 * nostre: option e transient con il nostro prefisso.
 *
 * QUESTA E' LA FONTE DI VERITA'. uninstall.php deve chiamare questa funzione,
 * non ricopiare i nomi a mano: due elenchi separati si allontanano, e le
 * impostazioni restano sul sito per sempre. (Oggi uninstall.php li ha
 * ricopiati: sono gli stessi nomi, tranne mee_lang_lingua_chiave, che sta solo
 * qui.) La prova tests/pannello.test.php controlla che ogni option scritta dal
 * pannello sia in questo elenco.
 *
 * NON si cancellano i post tradotti, le loro copie, i loro meta (mee_lang,
 * mee_lang_base, mee_lang_gruppo), le immagini o qualunque altra cosa sia
 * contenuto del cliente. Sono pagine del sito: se il plugin va via, le pagine
 * restano. Questa e' una regola, non una svista.
 *
 * @return array Elenco diviso per tipo: 'opzioni' e 'transient'.
 */
function mee_lang_cosa_si_cancella() {
	return array(
		'opzioni'   => array(
			'mee_lang_lingue',
			'mee_lang_version',
			'mee_lang_fornitore',
			'mee_lang_chiave_api',
			'mee_lang_chiave_quando',
			'mee_lang_lingua_chiave',
			'mee_lang_modello',
			'mee_lang_glossario',
			'mee_lang_woocommerce',
			/* [9/10/2026] L'interruttore del selettore nel menu: se resta
			   acceso dopo la disinstallazione e il plugin viene rimesso, il
			   selettore ricompare nel menu senza che nessuno l'abbia chiesto. */
			'mee_lang_selettore_nel_menu',
			'mee_lang_ascolto_attivo',
			/* [26/10/2026] Le scelte del selettore: bandierine, nomi, grandezza, footer. */
			'mee_lang_selettore_bandiere',
			'mee_lang_selettore_nomi',
			'mee_lang_selettore_grandezza',
			'mee_lang_selettore_footer',
			'mee_lang_selettore_forma',
			'mee_lang_selettore_nome_in',
			'mee_lang_selettore_scritta',
			'mee_lang_selettore_evidenzia',
			'mee_lang_quando_pronta',
			/* [12/11/2026] Il codice di verifica di Google Search Console. */
			'mee_lang_google_verifica',
			/* [11/11/2026] Le lingue da rivedere prima di pubblicare. */
			'mee_lang_lingue_da_rivedere',
			'mee_lang_lingue_rivedi_tutto',
			'mee_lang_coda',
			'mee_lang_db_version',
			'mee_lang_import',
			'mee_lang_import_toccati',
			'mee_lang_import_lingue',
			'mee_lang_import_lingue_prima',
			'mee_lang_import_copie_create',
			'mee_lang_import_fonte_spenta',
			'mee_lang_import_fatto',
			'mee_lang_import_lascia_acceso',
			'mee_lang_import_opzioni_prima',
			'mee_lang_import_lingue_dopo',
			'mee_lang_import_selettore_acceso',
			/* [5/11/2026] Il segnale che parte l'import automatico all'attivazione. */
			'mee_lang_import_automatico',
			'mee_lang_import_home_cambiata',
			/* [1/11/2026] Scritte dal plugin ma mai pulite alla disinstallazione (revisione 24/10, F3). */
			'mee_lang_stringhe_da_tradurre',
			'mee_lang_regole_versione',
		),
		'transient' => array(
			'mee_lang_*',
		),
	);
}

/**
 * La versione salvata sul sito (stringa vuota se non c'e': plugin appena
 * copiato e mai attivato).
 */
function mee_lang_versione_installata() {
	$versione = get_option( 'mee_lang_version', '' );
	return is_string( $versione ) ? trim( $versione ) : '';
}

/**
 * Se la versione salvata e' diversa da quella che sta girando, aggiorna
 * l'option. Torna true se ha aggiornato, false se non c'era niente da fare.
 *
 * Nessuna migrazione distruttiva: qui si scrive una riga di testo e basta.
 * Se un giorno servira' migrare qualcosa, si fara' con una funzione a parte,
 * che si spiega e si prova.
 */
function mee_lang_aggiorna_se_serve() {
	$installata = mee_lang_versione_installata();
	if ( $installata === mee_lang_versione_corrente() ) {
		return false;
	}
	update_option( 'mee_lang_version', mee_lang_versione_corrente() );
	/* Aggiornando il plugin puo' essere cambiata la struttura delle tabelle
	   nostre: si allinea qui, senza obbligare il cliente a disattivare e
	   riattivare (che su un sito vero vuol dire sito rotto per un minuto). */
	mee_lang_crea_le_tabelle();
	return true;
}

/**
 * L'import automatico all'attivazione: al primo giro di admin_init, se c'e' una
 * fonte con dati e non c'e' gia' un import fatto o in corso, si manda alla
 * scheda Importa. [23/11/2026] Revisione wordpress.org: l'import NON parte da solo, parte solo col clic su
 * «Import now» dopo l'anteprima. Poi il segnale si cancella: una sola volta.
 */
function mee_lang_import_automatico_esegui() {
	if ( ! function_exists( 'get_option' ) ) {
		return false;
	}
	if ( (int) get_option( 'mee_lang_import_automatico', 0 ) !== 1 ) {
		return false;
	}
	if ( function_exists( 'current_user_can' ) && ! current_user_can( 'manage_options' ) ) {
		return false;
	}
	if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
		return false;
	}
	if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
		return false;
	}

	if ( function_exists( 'mee_lang_import_in_corso' ) ) {
		$in_corso = mee_lang_import_in_corso();
		if ( ! empty( $in_corso ) ) {
			return false;
		}
	}
	if ( function_exists( 'mee_lang_import_elenco' ) ) {
		$elenco = mee_lang_import_elenco();
		if ( is_array( $elenco ) && ! empty( $elenco ) ) {
			return false;
		}
	}

	$fonti    = function_exists( 'mee_lang_import_fonti' ) ? mee_lang_import_fonti() : array();
	$ha_dati  = false;
	foreach ( (array) $fonti as $fonte ) {
		$fonte = (array) $fonte;
		if ( empty( $fonte['presente'] ) ) {
			continue;
		}
		if ( (int) ( $fonte['gruppi'] ?? 0 ) > 0 || (int) ( $fonte['stringhe'] ?? 0 ) > 0 || (int) ( $fonte['lingue'] ?? 0 ) > 0 ) {
			$ha_dati = true;
			break;
		}
	}
	if ( ! $ha_dati ) {
		/* Sito nuovo: niente da importare, nessun redirect. */
		return false;
	}

	if ( function_exists( 'delete_option' ) ) {
		delete_option( 'mee_lang_import_automatico' );
	} elseif ( isset( $GLOBALS['__opzioni']['mee_lang_import_automatico'] ) ) {
		unset( $GLOBALS['__opzioni']['mee_lang_import_automatico'] );
	}

	$slug      = function_exists( 'mee_lang_slug_pannello' ) ? mee_lang_slug_pannello() : 'mee-lang';
	$indirizzo = function_exists( 'admin_url' ) ? admin_url( 'admin.php' ) : '/wp-admin/admin.php';
	if ( function_exists( 'add_query_arg' ) ) {
		$indirizzo = add_query_arg(
			array(
				'page'   => $slug,
				'scheda' => 'importa',
			),
			$indirizzo
		);
	} else {
		$indirizzo .= '?page=' . $slug . '&scheda=importa';
	}

	if ( function_exists( 'wp_safe_redirect' ) ) {
		wp_safe_redirect( $indirizzo );
	}
	exit;
}

function mee_lang_import_automatico_se_serve() {
	return mee_lang_import_automatico_esegui();
}

function mee_lang_import_automatico() {
	return mee_lang_import_automatico_esegui();
}

function mee_lang_import_automatico_admin_init() {
	return mee_lang_import_automatico_esegui();
}

function mee_lang_avvia_import_automatico() {
	return mee_lang_import_automatico_esegui();
}

$mee_lang_import_automatico_callback = 'mee_lang_import_automatico_se_serve';
if ( function_exists( 'add_action' ) ) {
	foreach ( array(
		'mee_lang_import_automatico_se_serve',
		'mee_lang_import_automatico',
		'mee_lang_import_automatico_admin_init',
		'mee_lang_avvia_import_automatico',
	) as $mee_lang_cb ) {
		if ( function_exists( $mee_lang_cb ) ) {
			add_action( 'admin_init', $mee_lang_cb );
		}
	}
}
