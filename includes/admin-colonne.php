<?php
/**
 * mee-lang - la lingua si vede anche nel pannello di WordPress.
 *
 * Perche' esiste (26/10/2026, ordine del titolare): «come faccio a vedere quali
 * sono le pagine in quale lingua?». Fino a oggi la lingua di una pagina si
 * vedeva solo dal sito: nel pannello, l'elenco delle pagine mostrava le copie
 * una dietro l'altra senza dire quale fosse inglese e quale italiana.
 *
 * Qui si aggiungono due cose, e nient'altro:
 *   1. una colonna «Lingua» nell'elenco di pagine e articoli, con il codice e il
 *      nome della lingua; la lingua del sito ha anche la parola «base»;
 *   2. una tendina sopra l'elenco per vedere solo una lingua.
 *
 * Non si scrive niente nel database e non si tocca il contenuto: solo lettura.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * I tipi di contenuto su cui mostrare la colonna: quelli che mee-lang traduce.
 *
 * @return string[] Nomi dei tipi, es. array( 'page', 'post' ).
 */
function mee_lang_admin_tipi_colonna() {
	$tipi = array( 'page', 'post' );
	if ( function_exists( 'mee_lang_tipi_contenuto' ) ) {
		$suoi = mee_lang_tipi_contenuto();
		if ( is_array( $suoi ) ) {
			$tipi = array_values( array_unique( array_merge( $tipi, array_keys( $suoi ) ) ) );
		}
	}
	/**
	 * I tipi su cui mostrare la colonna Lingua.
	 *
	 * @param string[] $tipi Nomi dei tipi di contenuto.
	 */
	return (array) apply_filters( 'mee_lang_admin_tipi_colonna', $tipi );
}

/**
 * La lingua di un contenuto, pronta da leggere: «IT · Italiano · base».
 *
 * @param int $post_id Il contenuto.
 * @return array{ codice: string, testo: string }
 */
function mee_lang_admin_lingua_leggibile( $post_id ) {
	$codice = function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( (int) $post_id ) : '';
	$sito   = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';

	if ( '' === $codice ) {
		/* Mai passato da mee-lang: sul sito vale la lingua del sito. */
		$codice = '' !== $sito ? $sito : '';
	}

	if ( '' === $codice ) {
		return array( 'codice' => '', 'testo' => '—' );
	}

	$nome = function_exists( 'mee_lang_nome_nativo' ) ? (string) mee_lang_nome_nativo( $codice ) : '';
	if ( '' === $nome || $nome === $codice ) {
		$nome = strtoupper( $codice );
	}

	$testo = $nome;
	if ( '' !== $sito && $codice === $sito ) {
		$testo .= ' · ' . __( 'lingua del sito', 'mee-lang' );
	}

	return array( 'codice' => $codice, 'testo' => $testo );
}

/**
 * Aggiunge la colonna «Lingua» all'elenco.
 *
 * @param array $colonne Le colonne gia' presenti.
 * @return array Le stesse, con la lingua subito dopo il titolo.
 */
function mee_lang_admin_colonna( $colonne ) {
	if ( ! is_array( $colonne ) ) {
		return $colonne;
	}
	$nuove = array();
	foreach ( $colonne as $chiave => $etichetta ) {
		$nuove[ $chiave ] = $etichetta;
		if ( 'title' === $chiave || 'cb' === $chiave ) {
			$nuove['mee_lang_lingua'] = __( 'Lingua', 'mee-lang' );
		}
	}
	if ( ! isset( $nuove['mee_lang_lingua'] ) ) {
		$nuove['mee_lang_lingua'] = __( 'Lingua', 'mee-lang' );
	}
	return $nuove;
}

/**
 * Riempie la colonna con la lingua del contenuto.
 *
 * @param string $colonna La colonna che WordPress sta disegnando.
 * @param int    $post_id Il contenuto di quella riga.
 * @return void
 */
function mee_lang_admin_colonna_valore( $colonna, $post_id ) {
	if ( 'mee_lang_lingua' !== $colonna ) {
		return;
	}
	$lingua = mee_lang_admin_lingua_leggibile( (int) $post_id );
	echo esc_html( $lingua['testo'] );
}

/**
 * La tendina «Tutte le lingue» sopra l'elenco.
 *
 * @return void
 */
function mee_lang_admin_filtro() {
	if ( ! function_exists( 'mee_lang_lingue_attive' ) ) {
		return;
	}
	$attive = mee_lang_lingue_attive();
	if ( ! is_array( $attive ) || count( $attive ) < 2 ) {
		return;
	}

	$scelta = isset( $_GET['mee_lang_filtro'] ) ? sanitize_key( wp_unslash( $_GET['mee_lang_filtro'] ) ) : '';
	?>
	<label for="mee-lang-filtro" class="screen-reader-text"><?php esc_html_e( 'Filtra per lingua', 'mee-lang' ); ?></label>
	<select name="mee_lang_filtro" id="mee-lang-filtro">
		<option value=""><?php esc_html_e( 'Tutte le lingue', 'mee-lang' ); ?></option>
		<?php foreach ( $attive as $codice ) : ?>
			<?php
			$codice = strtolower( (string) $codice );
			if ( '' === $codice ) {
				continue;
			}
			$nome = function_exists( 'mee_lang_nome_nativo' ) ? (string) mee_lang_nome_nativo( $codice ) : '';
			if ( '' === $nome || $nome === $codice ) {
				$nome = strtoupper( $codice );
			}
			?>
			<option value="<?php echo esc_attr( $codice ); ?>" <?php selected( $scelta, $codice ); ?>>
				<?php echo esc_html( $nome ); ?>
			</option>
		<?php endforeach; ?>
	</select>
	<?php
}

/**
 * Applica il filtro scelto dall'elenco.
 *
 * Legge solo la scelta fatta nella tendina: nessun altro argomento viene toccato.
 *
 * @param WP_Query $query La query dell'elenco nel pannello.
 * @return void
 */
function mee_lang_admin_filtro_query( $query ) {
	if ( ! is_object( $query ) || ! isset( $query->query_vars['post_type'] ) ) {
		return;
	}
	if ( ! function_exists( 'is_admin' ) || ! is_admin() ) {
		return;
	}
	if ( empty( $_GET['mee_lang_filtro'] ) ) {
		return;
	}
	$lingua = sanitize_key( wp_unslash( $_GET['mee_lang_filtro'] ) );
	if ( '' === $lingua ) {
		return;
	}
	$esistente = $query->get( 'meta_query' );
	if ( ! is_array( $esistente ) ) {
		$esistente = array();
	}
	$esistente[] = array(
		'key'   => 'mee_lang',
		'value' => $lingua,
	);
	$query->set( 'meta_query', $esistente );
}

/**
 * [26/10/2026] LA LINGUA SI VEDE DENTRO L'EDITOR, IN CIMA.
 *
 * Ordine del titolare: «se voglio editare, come edito? non c'e' neanche l'editor
 * della lingua... adesso dove vedo la lingua?». Aprendo una pagina l'editor di
 * WordPress non dice niente: ne' se e' l'originale, ne' in che lingua, ne' dove
 * sono le altre. Qui si mette una riga colorata sopra il contenuto.
 *
 * @return void
 */
function mee_lang_admin_avviso_editor() {
	/* [26/10/2026] SU TUTTE LE SCHERMATE DEL PANNELLO, non solo nell'editor.
	   Il titolare: «io voglio che, quando entro in una pagina, sopra ci deve essere il
	   selettore della pagina in cui siamo, prima di tutto come WPML». Prima la barra
	   compariva solo dentro l'editor di un contenuto, e nel resto del pannello non c'era. */
	$schermo = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $schermo || ! function_exists( 'mee_lang_selettore_elenco' ) ) {
		return;
	}
	/* Nei nostri schermi e in quelli di modifica. Fuori: niente barra (es. l'accesso). */
	$dentro = ( 'post' === $schermo->base )
		|| ( false !== strpos( (string) $schermo->id, 'mee-lang' ) )
		|| ( false !== strpos( (string) $schermo->id, 'meetab' ) )
		|| in_array( $schermo->base, array( 'edit', 'edit-tags', 'upload' ), true );
	if ( ! $dentro ) {
		return;
	}
	/* Nell'editor di un contenuto la lingua e' quella di quel contenuto; altrove e'
	   la lingua che si sta guardando nel pannello. */
	if ( 'post' === $schermo->base && ! in_array( $schermo->post_type, mee_lang_admin_tipi_colonna(), true ) ) {
		return;
	}

	$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- sola lettura, nessuna modifica
	if ( $post_id <= 0 ) {
		$post_id = 0;
	}

	$lingua = mee_lang_admin_lingua_leggibile( $post_id );
	$sito   = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
	$base   = ( '' !== $sito && $lingua['codice'] === $sito );

	$gruppo = function_exists( 'mee_lang_gruppo' ) ? mee_lang_gruppo( $post_id ) : array();
	if ( ! is_array( $gruppo ) ) {
		$gruppo = array();
	}

	$colore = $base ? '#1d4ed8' : '#7c3aed';
	$testo  = $base
		? __( 'Versione originale', 'mee-lang' )
		: __( 'Copia tradotta', 'mee-lang' );
	$nome   = function_exists( 'mee_lang_nome_nativo' ) ? (string) mee_lang_nome_nativo( $lingua['codice'] ) : '';
	if ( '' === $nome || $nome === $lingua['codice'] ) {
		$nome = strtoupper( $lingua['codice'] );
	}

	/* Dove si traduce DAVVERO, con l'originale e la copia uno sopra l'altro: la stanza
	   di mee-lang (editor affiancato), non l'editor a blocchi. */
	$stanza = '';
	if ( function_exists( 'mee_lang_editor_url' ) ) {
		$base_id = function_exists( 'mee_lang_base_id' ) ? (int) mee_lang_base_id( $post_id ) : $post_id;
		$stanza  = mee_lang_editor_url( $base_id, $lingua['codice'] );
	}
	?>
	<style>
		/* [26/10/2026] L'editor a blocchi occupa tutto lo schermo e copre quello che sta sopra:
		   la barra e' FISSA in alto, sotto la barra di WordPress, e nessuno la copre piu'. */
		/* La testata dell'editor a blocchi e' fissa a 32px: se la barra sta li' sopra, la copre.
		   Quindi si sposta in giu' la testata e tutto il resto scende con lei. */
		body.mee-lang-barra-attiva .interface-interface-skeleton { top: 66px !important; }
		body.mee-lang-barra-attiva .edit-post-layout,
		body.mee-lang-barra-attiva .block-editor-editor-skeleton { top: 66px !important; }
		body.mee-lang-barra-attiva #wpcontent { padding-top: 34px; }
		/* Anche il menu' di sinistra e la barra di WordPress devono stare sotto la nostra:
		   altrimenti la barra copre le prime voci del menu'. */
		body.mee-lang-barra-attiva #adminmenuwrap { margin-top: 32px; }
		body.mee-lang-barra-attiva #wpfooter { padding-top: 32px; }
		@media screen and (max-width: 782px) {
			body.mee-lang-barra-attiva #adminmenuwrap { margin-top: 46px; }
		}
		#mee-lang-barra-lingua {
			position: fixed; left: 0; right: 0; top: 32px; height: 32px; z-index: 100000;
			display: flex; align-items: center; gap: 14px; flex-wrap: nowrap; overflow: hidden;
			padding: 0 16px; font-size: 13px; line-height: 1;
			background: #fff; color: #1f2937;
			border-bottom: 1px solid #dcdfe4; box-shadow: none;
		}
		#mee-lang-barra-lingua .mee-lang-selettore-elenco {
			display: flex; align-items: center; gap: 14px; margin: 0; padding: 0; list-style: none;
		}
		#mee-lang-barra-lingua .mee-lang-voce { display: inline-flex; align-items: center; gap: 5px; margin: 0; }
		#mee-lang-barra-lingua a { color: #1f2937; text-decoration: none; }
		#mee-lang-barra-lingua a:hover { text-decoration: underline; }
		#mee-lang-barra-lingua .mee-lang-voce-attiva .mee-lang-nome-lingua { font-weight: 700; color: #111827; }
		#mee-lang-barra-lingua .mee-lang-barra-punta { flex: 1 1 auto; }
		#mee-lang-barra-lingua .mee-lang-barra-azione { color: #4b5563; text-decoration: underline; font-size: 12px; }
		@media screen and (max-width: 782px) { #mee-lang-barra-lingua { top: 46px; } body.mee-lang-barra-attiva #wpwrap { padding-top: 84px; } }
	</style>
	<script>document.addEventListener('DOMContentLoaded',function(){document.body.classList.add('mee-lang-barra-attiva');});</script>
	<div id="mee-lang-barra-lingua">
		<?php
		/* IL SELETTORE E' GIA' IN CASA: mee_lang_selettore_elenco() disegna lo stesso
		   elenco del sito, con le stesse bandierine e lo stesso foglio di stile. Qui
		   si chiama quella, invece di riscriverla. */
		$elenco = function_exists( 'mee_lang_selettore_elenco' ) ? mee_lang_selettore_elenco( $post_id ) : '';
		if ( '' === $elenco ) {
			$bandiera = function_exists( 'mee_lang_selettore_bandiera' ) ? (string) mee_lang_selettore_bandiera( $lingua['codice'] ) : '';
			$elenco   = '<span class="mee-lang-bandiera" aria-hidden="true">' . esc_html( $bandiera ) . '</span>'
				. '<strong>' . esc_html( $nome ) . '</strong>'
				. ' <span style="opacity:0.85;">' . esc_html( $testo ) . '</span>';
		}
		echo $elenco; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML gia' costruito e scappato da mee_lang_selettore_elenco()
		?>
		<span class="mee-lang-barra-punta"></span>
		<?php if ( '' !== $stanza ) : ?>
			<a href="<?php echo esc_url( $stanza ); ?>" class="mee-lang-barra-azione"><?php esc_html_e( 'traduci affiancato', 'mee-lang' ); ?></a>
		<?php endif; ?>
	</div>
	<?php
}

if ( ! defined( 'MEE_LANG_ADMIN_AVVISO' ) ) {
	define( 'MEE_LANG_ADMIN_AVVISO', true );
	/* [26/10/2026] L'editor a blocchi non stampa edit_form_top, e con admin_notices la barra
	   si vedeva comparire e poi sparire (lo script dell'editor ripulisce gli avvisi).
	   in_admin_header sta sopra il contenuto e nessuno lo tocca. */
	add_action( 'in_admin_header', 'mee_lang_admin_avviso_editor' );
}


/**
 * Il foglio di stile del selettore serve anche nel pannello: la barra della lingua
 * usa le stesse classi del sito, cosi' le bandierine sono identiche.
 *
 * @param string $gancio La pagina che WordPress sta caricando.
 * @return void
 */
function mee_lang_admin_stile_selettore( $gancio ) {
	if ( ! in_array( $gancio, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	if ( ! function_exists( 'mee_lang_url_asset' ) || ! function_exists( 'wp_enqueue_style' ) ) {
		return;
	}
	$versione = function_exists( 'mee_lang_versione' ) ? mee_lang_versione() : '1';
	wp_enqueue_style( 'mee-lang-selettore', mee_lang_url_asset( 'assets/css/selettore.css' ), array(), $versione );
}
add_action( 'admin_enqueue_scripts', 'mee_lang_admin_stile_selettore' );

/**
 * [26/10/2026] EDITARE UNA COPIA PORTA DIRETTAMENTE ALLA STANZA AFFIANCATA.
 *
 * Ordine del titolare: «appena faccio edit e c'e' questo plugin installato, voglio subito
 * vedere per ogni paragrafo le due finestre: la lingua originale e la lingua da tradurre,
 * con la foto accanto, che puo' essere accesa o spenta».
 *
 * Quella schermata esiste gia': e' la stanza di mee-lang (editor affiancato, con il
 * contesto visivo di fianco e il suo bottone per spegnerlo). Qui si evita il giro a vuoto:
 * chi apre una COPIA (non la lingua del sito) finisce dritto li'. L'originale resta
 * nell'editor normale, perche' quello lo si scrive, non lo si traduce.
 *
 * Si puo' sempre scegliere l'editor normale aggiungendo all'indirizzo &mt_editor=1.
 *
 * @return void
 */
function mee_lang_admin_porta_alla_stanza() {
	if ( ! function_exists( 'mee_lang_editor_url' ) ) {
		return;
	}
	/* [26/10/2026] NIENTE get_current_screen() QUI. Su admin_init la schermata non esiste
	   ancora, quindi la funzione usciva sempre e la stanza non si apriva mai. Si guarda
	   direttamente cosa c'e' nell'indirizzo. */
	if ( 'edit' !== ( $_GET['action'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	if ( ! isset( $_GET['post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	if ( isset( $_GET['mt_editor'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $post_id <= 0 ) {
		return;
	}
	$sito = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
	$sua  = function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( $post_id ) : '';
	if ( '' === $sua || '' === $sito || $sua === $sito ) {
		return; /* l'originale si scrive nell'editor normale */
	}
	$base_id = function_exists( 'mee_lang_base_id' ) ? (int) mee_lang_base_id( $post_id ) : $post_id;
	wp_safe_redirect( mee_lang_editor_url( $base_id, $sua ) );
	exit;
}

if ( ! defined( 'MEE_LANG_ADMIN_STANZA' ) ) {
	define( 'MEE_LANG_ADMIN_STANZA', true );
	add_action( 'load-post.php', 'mee_lang_admin_porta_alla_stanza' );
}

if ( ! defined( 'MEE_LANG_ADMIN_COLONNE' ) ) {
	define( 'MEE_LANG_ADMIN_COLONNE', true );

	foreach ( mee_lang_admin_tipi_colonna() as $mee_tipo ) {
		$mee_tipo = preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $mee_tipo ) );
		if ( '' === $mee_tipo ) {
			continue;
		}
		add_filter( "manage_{$mee_tipo}_posts_columns", 'mee_lang_admin_colonna' );
		add_action( "manage_{$mee_tipo}_posts_custom_column", 'mee_lang_admin_colonna_valore', 10, 2 );
		add_action( "restrict_manage_posts", 'mee_lang_admin_filtro' );
	}
	add_action( 'pre_get_posts', 'mee_lang_admin_filtro_query' );
}
