<?php
/**
 * Disinstallazione di mee-lang.
 *
 * REGOLA: un plugin che si disinstalla NON deve distruggere il sito del
 * cliente. Quindi qui si cancellano SOLO le cose che sono di mee-lang e che
 * senza mee-lang non servono a niente (le impostazioni, la versione, le cache).
 *
 * I POST TRADOTTI E I LORO META NON SI CANCELLANO MAI.
 * Sono contenuto del cliente: se un giorno rimette mee-lang, o passa a un
 * altro plugin, le pagine tradotte devono essere ancora li'. Le relazioni fra
 * le traduzioni (meta mee_lang, mee_lang_base, mee_lang_gruppo) restano pure:
 * sono poche righe e permettono di ripartire senza rifare niente.
 *
 * Chi vuole buttare via tutto lo dice esplicitamente: nella pagina di
 * disinstallazione WordPress passa la costante MEE_LANG_RIMUOVI_TUTTO (o
 * l'opzione mee_lang_rimuovi_tutto), e solo in quel caso si cancellano anche
 * i post tradotti. Senza quel consenso esplicito non si tocca il contenuto.
 *
 * @package mee-lang
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/* Another copy of this plugin may sit in a sibling folder and shares these settings: while it is installed, removing this one must not delete them.
   [23/11/2026] Revisione wordpress.org: si guarda in WP_PLUGIN_DIR (con un symlink la cartella sopra __DIR__ puo' stare fuori da plugins/); la nostra cartella e' quella di WP_UNINSTALL_PLUGIN. */
if ( defined( 'WP_PLUGIN_DIR' ) && is_dir( WP_PLUGIN_DIR ) ) {
	$mee_lang_noi = dirname( (string) WP_UNINSTALL_PLUGIN );
	foreach ( (array) glob( WP_PLUGIN_DIR . '/mee-lang*', GLOB_ONLYDIR ) as $mee_lang_altra_copia ) {
		if ( basename( $mee_lang_altra_copia ) !== $mee_lang_noi ) {
			return;
		}
	}
}

/**
 * L'elenco delle opzioni nostre NON si ricopia qui.
 *
 * La fonte di verita' e' mee_lang_cosa_si_cancella() in includes/attivazione.php:
 * due elenchi separati si allontanano, e le impostazioni restano sul sito per
 * sempre (e' successo davvero: mee_lang_lingua_chiave stava solo di la').
 * Se per qualunque motivo quel file non si riesce a leggere, si ripiega su un
 * elenco minimo invece di non cancellare niente.
 */
$mee_lang_opzioni = array(
	'mee_lang_version',
	'mee_lang_lingue',
	'mee_lang_fornitore',
	'mee_lang_chiave_api',
	'mee_lang_lingua_chiave',
	'mee_lang_woocommerce',
);

$mee_lang_attivazione = __DIR__ . '/includes/attivazione.php';
if ( is_readable( $mee_lang_attivazione ) ) {
	require_once $mee_lang_attivazione;
	if ( function_exists( 'mee_lang_cosa_si_cancella' ) ) {
		$mee_lang_elenco = mee_lang_cosa_si_cancella();
		if ( ! empty( $mee_lang_elenco['opzioni'] ) && is_array( $mee_lang_elenco['opzioni'] ) ) {
			$mee_lang_opzioni = $mee_lang_elenco['opzioni'];
		}
	}
}

/* [19/11/2026] Il titolare: «Se noi disinstalliamo mee-lang non tornano come prima le categorie...
   deve essere il plugin stesso a farlo.» Prima di tutto le categorie fuse tornano com'erano. */
$mee_lang_fusi = __DIR__ . '/includes/termini-fusi.php';
if ( is_readable( $mee_lang_fusi ) ) {
	require_once $mee_lang_fusi;
	if ( function_exists( 'mee_lang_fusione_annulla' ) ) {
		mee_lang_fusione_annulla();
	}
}

foreach ( $mee_lang_opzioni as $mee_lang_opzione ) {
	delete_option( $mee_lang_opzione );
}

/**
 * Le cache: transient nostri, riconoscibili dal prefisso.
 *
 * Si legge la tabella delle opzioni perche' i transient non hanno un elenco
 * pubblico: si cancellano SOLO quelli che iniziano con mee_lang_ o _mee_lang_,
 * mai quelli di altri plugin.
 */
global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- disinstallazione: non c'e' niente da mettere in cache
$mee_lang_transient = $wpdb->get_col(
	$wpdb->prepare(
		"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_mee_lang_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_mee_lang_' ) . '%'
	)
);
foreach ( (array) $mee_lang_transient as $mee_lang_nome ) {
	delete_option( $mee_lang_nome );
}

/* [17/12/2026] Cosa nostra creata dal Free: traduzioni del tema Newspaper
   e le opzioni rimaste da versioni precedenti. */
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- disinstallazione
$mee_lang_resti = $wpdb->get_col(
	$wpdb->prepare(
		"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( 'mee_lang_newspaper_' ) . '%',
		$wpdb->esc_like( 'mee_lang_' ) . '%lingua_sorgente'
	)
);
foreach ( (array) $mee_lang_resti as $mee_lang_resto ) {
	delete_option( $mee_lang_resto );
}
delete_option( 'mee_lang_wg2_righe' );

/**
 * Il contenuto si cancella SOLO con il consenso esplicito.
 *
 * Il controllo e' volutamente severo: senza la costante o l'opzione, i post
 * tradotti restano dove sono. E' l'unica differenza fra "disinstallo il
 * plugin" e "butto via il sito".
 */
$mee_lang_butta_tutto = defined( 'MEE_LANG_RIMUOVI_TUTTO' ) && MEE_LANG_RIMUOVI_TUTTO;
if ( ! $mee_lang_butta_tutto ) {
	$mee_lang_butta_tutto = (bool) get_option( 'mee_lang_rimuovi_tutto', false );
}

if ( $mee_lang_butta_tutto ) {
	/* Un post e' "tradotto" se ha il meta mee_lang_base: e' la lingua base da
	   cui e' nato. L'originale non ha quel meta (o ce l'ha uguale a se stesso)
	   e non si tocca mai. */
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- disinstallazione volontaria
	$mee_lang_copie = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s",
			'mee_lang_base'
		)
	);
	foreach ( (array) $mee_lang_copie as $mee_lang_copia ) {
		$mee_lang_copia = (int) $mee_lang_copia;
		if ( $mee_lang_copia <= 0 ) {
			continue;
		}
		/* Si va nel cestino, non si cancella per sempre: se il cliente si e'
		   sbagliato, WordPress ha ancora 30 giorni per recuperare. */
		wp_trash_post( $mee_lang_copia );
	}
}
