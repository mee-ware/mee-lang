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
		$testo .= ' · ' . __( 'site language', 'mee-lang' );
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
			$nuove['mee_lang_lingua'] = __( 'Language', 'mee-lang' );
			$nuove['mee_lang_traduzioni'] = __( 'Translations', 'mee-lang' );
		}
	}
	if ( ! isset( $nuove['mee_lang_lingua'] ) ) {
		$nuove['mee_lang_lingua'] = __( 'Language', 'mee-lang' );
	}
	if ( ! isset( $nuove['mee_lang_traduzioni'] ) ) {
		$nuove['mee_lang_traduzioni'] = __( 'Translations', 'mee-lang' );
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
	if ( 'mee_lang_lingua' === $colonna ) {
		$lingua = mee_lang_admin_lingua_leggibile( (int) $post_id );
		echo esc_html( $lingua['testo'] );
		return;
	}
	if ( 'mee_lang_traduzioni' === $colonna ) {
		if ( ! function_exists( 'mee_lang_lingue_attive' ) ) {
			return;
		}
		$attive = mee_lang_lingue_attive();
		if ( ! is_array( $attive ) || empty( $attive ) ) {
			return;
		}
		$sito   = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
		$gruppo = function_exists( 'mee_lang_gruppo' ) ? (array) mee_lang_gruppo( (int) $post_id ) : array();
		$base_id = function_exists( 'mee_lang_base_id' ) ? (int) mee_lang_base_id( (int) $post_id ) : (int) $post_id;
		if ( '' !== $sito && ! empty( $gruppo[ $sito ] ) && get_post( (int) $gruppo[ $sito ] ) ) {
			$base_id = (int) $gruppo[ $sito ];
		}
		if ( $base_id <= 0 ) { $base_id = (int) $post_id; }
		$gruppo = function_exists( 'mee_lang_gruppo' ) ? (array) mee_lang_gruppo( $base_id ) : $gruppo;
		$stati_gruppo = function_exists( 'mee_lang_stato_gruppo' ) ? (array) mee_lang_stato_gruppo( $base_id ) : array();

		echo '<div class="mee-lang-admin-traduzioni-lista">';
		foreach ( $attive as $codice ) {
			$codice = preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $codice ) );
			if ( '' === $codice ) {
				continue;
			}
			$nome = function_exists( 'mee_lang_nome_nativo' ) ? (string) mee_lang_nome_nativo( $codice ) : '';
			if ( '' === $nome || $nome === $codice ) {
				$nome = strtoupper( $codice );
			}

			$id_voce = isset( $gruppo[ $codice ] ) ? (int) $gruppo[ $codice ] : 0;
			$post_voce = $id_voce > 0 ? get_post( $id_voce ) : null;
			$esiste  = ( $post_voce instanceof WP_Post && 'trash' !== $post_voce->post_status );

			if ( ! $esiste && ( '' !== $sito && $codice === $sito ) && $id_voce <= 0 ) {
				$id_voce = $base_id;
				$esiste = true;
			}

			$stato_cod = isset( $stati_gruppo[ $codice ]['stato'] ) ? (string) $stati_gruppo[ $codice ]['stato'] : '';
			$stato_testo = '';
			$link        = '';

			if ( '' !== $sito && $codice === $sito ) {
				$stato_testo = __( 'Site language', 'mee-lang' );
			} elseif ( 'base' === $stato_cod ) {
				$stato_testo = __( 'Original', 'mee-lang' );
			} elseif ( $esiste && ( 'ok' === $stato_cod || '' === $stato_cod ) ) {
				/* [9/11/2026] Ordine del titolare: una copia appena creata NON e'
				   "aggiornata", e' ancora da tradurre. Se il testo della copia e'
				   identico a quello della lingua base, nessuno ha ancora tradotto
				   niente: dirlo "updated" era falso. */
				$stato_testo = mee_lang_admin_mai_tradotta( $id_voce, $base_id )
					? __( 'To translate', 'mee-lang' )
					: __( 'Up to date', 'mee-lang' );
			} elseif ( $esiste && 'da_aggiornare' === $stato_cod ) {
				$stato_testo = __( 'Needs update', 'mee-lang' );
			} else {
				$stato_testo = __( 'To translate', 'mee-lang' );
			}

			if ( $esiste && $id_voce > 0 ) {
				$link = get_edit_post_link( $id_voce, 'raw' );
			} elseif ( function_exists( 'mee_lang_crea_e_apri_url' ) ) {
				/* [13/11/2026] Crea la copia e apre l'editor normale (non la stanza a parte). */
				$link = mee_lang_crea_e_apri_url( $base_id, $codice );
			}

			echo '<span class="mee-lang-traduzione-voce">';
			echo '<strong class="mee-lang-traduzione-nome">' . esc_html( $nome ) . '</strong>: ';
			if ( '' !== $link ) {
				$conferma = ( $esiste && $id_voce > 0 ) ? '' : ' onclick="return confirm(\'' . esc_js( __( 'Create the draft copy in this language? If you press Cancel nothing is created.', 'mee-lang' ) ) . '\');"'; // [17/11/2026] un clic non crea copie senza conferma
				echo '<a href="' . esc_url( $link ) . '" class="mee-lang-traduzione-link"' . $conferma . '>' . esc_html( $stato_testo ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $conferma e' gia' escapato con esc_js
			} else {
				echo '<span class="mee-lang-traduzione-stato">' . esc_html( $stato_testo ) . '</span>';
			}
			echo '</span>';
		}
		echo '</div>';
	}
}

/**
 * [19/11/2026] La lingua del pannello, scelta dalla tendina della barra nera e tenuta per
 * utente. '' = tutte le lingue. Di serie la lingua del sito.
 *
 * @return string
 */
function mee_lang_admin_lingua_pannello() {
	$sito   = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
	$scelta = function_exists( 'get_user_meta' ) && function_exists( 'get_current_user_id' ) ? (string) get_user_meta( get_current_user_id(), 'mee_lang_pannello_lingua', true ) : '';
	if ( 'all' === $scelta ) {
		return '';
	}
	$attive = function_exists( 'mee_lang_lingue_attive' ) ? (array) mee_lang_lingue_attive() : array();
	return ( '' !== $scelta && in_array( $scelta, $attive, true ) ) ? $scelta : $sito;
}

/**
 * [19/11/2026] Salva la lingua scelta nella barra nera e torna sulla stessa pagina.
 *
 * @return void
 */
function mee_lang_admin_salva_lingua_pannello() {
	if ( ! isset( $_GET['mee_lang_pannello'] ) ) {
		return;
	}
	check_admin_referer( 'mee_lang_pannello' );
	update_user_meta( get_current_user_id(), 'mee_lang_pannello_lingua', sanitize_key( wp_unslash( $_GET['mee_lang_pannello'] ) ) );
	wp_safe_redirect( remove_query_arg( array( 'mee_lang_pannello', '_wpnonce', 'mee_lang_filtro' ) ) );
	exit;
}
add_action( 'admin_init', 'mee_lang_admin_salva_lingua_pannello' );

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

	$scelta = isset( $_GET['mee_lang_filtro'] ) ? sanitize_key( wp_unslash( $_GET['mee_lang_filtro'] ) ) : mee_lang_admin_lingua_pannello(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin list filter, no state change
	?>
	<label for="mee-lang-filtro" class="screen-reader-text"><?php esc_html_e( 'Filter by language', 'mee-lang' ); ?></label>
	<select name="mee_lang_filtro" id="mee-lang-filtro">
		<option value=""><?php esc_html_e( 'All languages', 'mee-lang' ); ?></option>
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
	if ( isset( $_GET['mee_lang_filtro'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin list filter, no state change
		$lingua = sanitize_key( wp_unslash( $_GET['mee_lang_filtro'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin list filter, no state change
	} else {
		/* [19/11/2026] Senza scelta nella tendina, l'elenco principale segue la lingua del pannello. */
		$lingua = ( isset( $GLOBALS['pagenow'] ) && 'edit.php' === $GLOBALS['pagenow'] && $query->is_main_query() && in_array( (string) $query->query_vars['post_type'], mee_lang_admin_tipi_colonna(), true ) ) ? mee_lang_admin_lingua_pannello() : '';
	}
	if ( '' === $lingua ) {
		return;
	}
	$esistente = $query->get( 'meta_query' );
	if ( ! is_array( $esistente ) ) {
		$esistente = array();
	}
	$condizione = array(
		'key'   => 'mee_lang',
		'value' => $lingua,
	);
	/* Nella lingua del sito contano anche i contenuti mai passati da mee-lang (senza meta). */
	if ( function_exists( 'mee_lang_lingua_del_sito' ) && $lingua === (string) mee_lang_lingua_del_sito() ) {
		$condizione = array( 'relation' => 'OR', $condizione, array( 'key' => 'mee_lang', 'compare' => 'NOT EXISTS' ) );
	}
	$esistente[] = $condizione;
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
/**
 * [23/11/2026] Le schermate dove sta la barra della lingua: le nostre e quelle di modifica. Fuori: niente barra
 * (es. l'accesso) e niente foglio di stile (revisione wordpress.org).
 *
 * @param object|null $schermo La schermata di WordPress.
 * @return bool
 */
function mee_lang_admin_barra_dentro( $schermo ) {
	if ( ! is_object( $schermo ) ) {
		return false;
	}
	$dentro = ( 'post' === $schermo->base )
		|| ( false !== strpos( (string) $schermo->id, 'mee-lang' ) )
		|| ( false !== strpos( (string) $schermo->id, 'meetab' ) )
		|| in_array( $schermo->base, array( 'edit', 'edit-tags', 'upload' ), true );
	/* Nell'editor di un contenuto la lingua e' quella di quel contenuto: solo i tipi che mee-lang gestisce. */
	if ( $dentro && 'post' === $schermo->base && ! in_array( isset( $schermo->post_type ) ? $schermo->post_type : '', mee_lang_admin_tipi_colonna(), true ) ) {
		return false;
	}
	return $dentro;
}

function mee_lang_admin_avviso_editor() {
	/* [26/10/2026] SU TUTTE LE SCHERMATE DEL PANNELLO, non solo nell'editor.
	   Il titolare: «io voglio che, quando entro in una pagina, sopra ci deve essere il
	   selettore della pagina in cui siamo, prima di tutto come WPML». Prima la barra
	   compariva solo dentro l'editor di un contenuto, e nel resto del pannello non c'era. */
	$schermo = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! function_exists( 'mee_lang_selettore_elenco' ) || ! mee_lang_admin_barra_dentro( $schermo ) ) {
		return;
	}

	$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- sola lettura, nessuna modifica
	if ( $post_id <= 0 ) {
		$post_id = 0;
	}

	$lingua = mee_lang_admin_lingua_leggibile( $post_id );
	/* [19/11/2026] Fuori dall'editor la scritta segue la lingua del pannello (barra nera). */
	if ( $post_id <= 0 ) {
		$pannello = mee_lang_admin_lingua_pannello();
		$lingua   = array( 'codice' => $pannello, 'testo' => '' );
	}
	$sito   = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
	$base   = ( '' !== $sito && $lingua['codice'] === $sito );

	$gruppo = function_exists( 'mee_lang_gruppo' ) ? mee_lang_gruppo( $post_id ) : array();
	if ( ! is_array( $gruppo ) ) {
		$gruppo = array();
	}

	$colore = $base ? '#1d4ed8' : '#7c3aed';
	$testo  = $base
		? __( 'Original page', 'mee-lang' )
		: __( 'Translated copy', 'mee-lang' );
	$nome   = function_exists( 'mee_lang_nome_nativo' ) ? (string) mee_lang_nome_nativo( $lingua['codice'] ) : '';
	if ( '' === $nome || $nome === $lingua['codice'] ) {
		$nome = strtoupper( $lingua['codice'] );
	}
	if ( '' === $lingua['codice'] ) {
		$nome = __( 'All languages', 'mee-lang' );
	}

	/* Dove si traduce DAVVERO, con l'originale e la copia uno sopra l'altro: la stanza
	   di mee-lang (editor affiancato), non l'editor a blocchi. */
	$stanza = '';
	if ( function_exists( 'mee_lang_editor_url' ) ) {
		$base_id = function_exists( 'mee_lang_base_id' ) ? (int) mee_lang_base_id( $post_id ) : $post_id;
		$stanza  = mee_lang_editor_url( $base_id, $lingua['codice'] );
	}
	?>
	<div id="mee-lang-barra-lingua">
		<?php
		/* IL SELETTORE E' GIA' IN CASA: mee_lang_selettore_elenco() disegna lo stesso
		   elenco del sito, con le stesse bandierine e lo stesso foglio di stile. Qui
		   si chiama quella, invece di riscriverla. */
		/* [26/10/2026] UNA LINGUA SOLA, QUELLA IN CUI SIAMO.
		   Ordine del titolare: «qui in alto ci sono tre lingue e non si capisce; preferirei che
		   fosse una lingua sola: solo la bandierina in cui ci siamo». Le altre lingue restano
		   raggiungibili dal selettore dentro la pagina (blocco [mee_lang_lingue]) e dai link. */
		$bandiera_sola = function_exists( 'mee_lang_selettore_bandiera' ) ? (string) mee_lang_selettore_bandiera( $lingua['codice'] ) : '';
		$elenco = '<span class="mee-lang-voce mee-lang-voce-attiva">'
			. '<span class="mee-lang-bandiera wp-exclude-emoji" aria-hidden="true">' . esc_html( $bandiera_sola ) . '</span> '
			. '<span class="mee-lang-nome-lingua">' . esc_html( $nome ) . '</span></span>';
		echo wp_kses_post( $elenco );

		/* [26/10/2026] LA TENDINA PER CAMBIARE LINGUA, SEMPRE.
		   Ordine del titolare: «anche il selettore deve avere un drop-down menu: adesso appare solo
		   l'italiano, se voglio andare sull'altra lingua come ci vado?». Sulla destra c'e' un menu a
		   tendina con le lingue della pagina; scegliendone una si apre la copia di quella lingua. */
		$voci_tendina = array();
		if ( $post_id > 0 && function_exists( 'mee_lang_gruppo' ) ) {
			foreach ( (array) $gruppo as $cod_voce => $id_voce ) {
				$id_voce = (int) $id_voce;
				if ( $id_voce <= 0 ) {
					continue;
				}
				$link_voce = ( $id_voce === $post_id ) ? '' : get_edit_post_link( $id_voce, 'raw' );
				$voci_tendina[ strtolower( (string) $cod_voce ) ] = array(
					'link'  => $link_voce ? $link_voce : '',
					'nome'  => function_exists( 'mee_lang_nome_nativo' ) ? (string) mee_lang_nome_nativo( strtolower( (string) $cod_voce ) ) : strtoupper( (string) $cod_voce ),
					'nostra' => ( $id_voce === $post_id ),
				);
			}
		}
		if ( count( $voci_tendina ) > 1 ) :
			?>
			<select data-mee-lang-cambia-lingua style="margin-left:8px;font-size:12px;padding:2px 4px;max-width:180px;">
				<?php foreach ( $voci_tendina as $cod_t => $voce_t ) : ?>
					<option value="<?php echo esc_attr( '' !== $voce_t['link'] ? $voce_t['link'] : '' ); ?>" <?php selected( ! empty( $voce_t['nostra'] ) ); ?>>
						<?php echo esc_html( strtoupper( $cod_t ) . ' · ' . $voce_t['nome'] ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<?php
		endif;
		?>
		<span class="mee-lang-barra-punta"></span>
		<?php
		/* [28/10/2026] Rilettura veloce: su una copia tradotta ancora in bozza, il tasto che la
		   pubblica (clic con gettone) e apre la prossima. */
		if ( function_exists( 'mee_lang_bozze_bottone_avanti' ) ) {
			echo wp_kses_post( mee_lang_bozze_bottone_avanti( $post_id ) );
		}
		?>
		<?php
		/* [26/10/2026] VIA IL COLLEGAMENTO «traduci affiancato».
		   Ordine del titolare, due volte: «ho detto che voglio rimanere dentro l'editor normale,
		   perche' mi porti sempre fuori dal cazzo di editor?». Quel collegamento portava alla
		   vecchia schermata a pagina intera: si traduce dentro l'editor, e basta. */
		?>
	</div>
	<?php
}

if ( ! defined( 'MEE_LANG_ADMIN_AVVISO' ) ) {
	define( 'MEE_LANG_ADMIN_AVVISO', true );
	/* [26/10/2026] L'editor a blocchi non stampa edit_form_top, e con admin_notices la barra
	   si vedeva comparire e poi sparire (lo script dell'editor ripulisce gli avvisi).
	   in_admin_header sta sopra il contenuto e nessuno lo tocca. */
	/* [26/10/2026] LA BARRA IN CIMA ROMPEVA LA TELA DELL'EDITORE.
	   Misurato: con la barra la tela scendeva a 0 pixel e le foto sparivano; senza barra 742.
	   Quindi non si usa piu' in_admin_header: il selettore sta dentro il riquadro di
	   traduzione, dove non sposta niente. */
	/* [27/10/2026] LA BARRA TORNA, MA SOLO SE NON ROMPE NULLA. Il colpevole del layout rotto
	   era il riquadro in fondo che si apriva da solo (ora eliminato), non la barra. */
	/* [28/11/2026] Ordine del titolare: «voglio un unico selettore [...] l'unico selettore e' quello
	   sopra, basta». La barra bianca non si stampa piu': resta quello nella barra nera. */
}

/**
 * [27/10/2026] La bandierina nella barra nera in alto, nell'editor.
 * Ordine del titolare: «voglio la bandiera anche sopra». La barra in_admin_header resta
 * coperta dall'editor a blocchi; la barra di amministrazione di WordPress invece si vede.
 * Voce: bandierina e nome della lingua del contenuto; sotto, le altre lingue (si apre la copia).
 * Stessi dati della tendina qui sopra (mee_lang_gruppo), niente di nuovo.
 *
 * @param WP_Admin_Bar $barra La barra di amministrazione.
 */
function mee_lang_admin_barra_bandiera( $barra ) {
	if ( ! is_admin() || ! is_object( $barra ) || ! function_exists( 'get_current_screen' ) ) {
		return;
	}
	$schermo = get_current_screen();
	if ( ! $schermo || 'post' !== $schermo->base ) {
		return;
	}
	$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- sola lettura
	if ( $post_id <= 0 || ! function_exists( 'mee_lang_lingua_del_post' ) ) {
		return;
	}
	$codice = strtolower( (string) mee_lang_lingua_del_post( $post_id ) );
	if ( '' === $codice ) {
		return;
	}
	$bandiera = function_exists( 'mee_lang_selettore_bandiera' ) ? (string) mee_lang_selettore_bandiera( $codice ) : '';
	/* [16/11/2026] Stessa impostazione del selettore nel resto del backend: con «sigla» si scrive il codice minuscolo (it), non il nome per esteso. */
	$sigla    = 'sigla' === (string) get_option( 'mee_lang_selettore_scritta', 'nome' ); /* [17/11/2026] la barra nera segue le Impostazioni del selettore: Code (nl) o Full name. */
	/* [28/11/2026] Ordine del titolare: «lle scritte devono essere caps come l'inglese»: sigla in maiuscolo (IT, NL, EN). */
	$nome     = $sigla ? strtoupper( $codice ) : ( function_exists( 'mee_lang_nome_nativo' ) ? (string) mee_lang_nome_nativo( $codice ) : strtoupper( $codice ) );
	$barra->add_node( array(
		'id'    => 'mee-lang-bandiera',
		'title' => ( '' !== $bandiera ? '<span class="wp-exclude-emoji">' . esc_html( $bandiera ) . '</span> ' : '' ) . esc_html( $nome ),
		'href'  => false,
	) );
	/* [28/10/2026] Lo stesso tasto della barra dell'editor, anche nella barra nera di WordPress
	   (l'editor a blocchi a schermo intero nasconde la barra sotto). */
	if ( function_exists( 'mee_lang_bozze_da_rivedere' ) && mee_lang_bozze_da_rivedere( $post_id ) ) {
		$barra->add_node( array(
			'id'    => 'mee-lang-avanti',
			'title' => esc_html__( 'OK, publish and go to the next one', 'mee-lang' ),
			'href'  => mee_lang_bozze_indirizzo_avanti( $post_id ),
		) );
	}
	$gruppo = function_exists( 'mee_lang_gruppo' ) ? (array) mee_lang_gruppo( $post_id ) : array();
	foreach ( $gruppo as $cod => $id ) {
		$id  = (int) $id;
		$cod = strtolower( (string) $cod );
		/* [27/10/2026] «perché è sparito l'inglese»: nell'elenco ci sono TUTTE le lingue, anche
		   quella della pagina aperta. */
		if ( $id <= 0 ) {
			continue;
		}
		$link = get_edit_post_link( $id, 'raw' );
		if ( ! $link ) {
			continue;
		}
		$b = function_exists( 'mee_lang_selettore_bandiera' ) ? (string) mee_lang_selettore_bandiera( $cod ) : '';
		$n = $sigla ? strtoupper( $cod ) : ( function_exists( 'mee_lang_nome_nativo' ) ? (string) mee_lang_nome_nativo( $cod ) : strtoupper( $cod ) );
		$barra->add_node( array(
			'parent' => 'mee-lang-bandiera',
			'id'     => 'mee-lang-bandiera-' . sanitize_key( $cod ),
			'title'  => ( '' !== $b ? '<span class="wp-exclude-emoji">' . esc_html( $b ) . '</span> ' : '' ) . esc_html( $n ),
			'href'   => ( $id === $post_id ) ? '#' : $link,
		) );
	}
}
add_action( 'admin_bar_menu', 'mee_lang_admin_barra_bandiera', 80 );


/**
 * [12/11/2026] Ordine del titolare: il selettore lingue deve esserci ANCHE
 * nel backend, ovunque. [13/11/2026] Niente menu «Languages» e niente nome
 * lungo: si mette IL selettore vero, identico a quello del sito (bandierine,
 * codici o nomi secondo le Impostazioni), direttamente nella barra nera.
 */
if ( ! function_exists( 'mee_lang_admin_barra_lingue' ) ) {
	function mee_lang_admin_barra_lingue( $barra ) {
		if ( ! is_object( $barra ) || ! is_admin() ) {
			return;
		}
		if ( function_exists( 'mee_lang_altro_plugin_attivo' ) && mee_lang_altro_plugin_attivo() ) {
			return;
		}
		/* [14/11/2026] Nell'editor c'e' gia' la tendina con la lingua DELLA PAGINA: due selettori dicevano «Italiano» e «English» insieme. */
		$schermo = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $schermo && 'post' === $schermo->base ) {
			return;
		}
		$voci = function_exists( 'mee_lang_selettore_voci' ) ? (array) mee_lang_selettore_voci( 0 ) : array();
		if ( count( $voci ) < 2 ) {
			return;
		}
		/* [13/11/2026] Ordine del titolare: nel backend un menu a tendina come WPML: in vista la lingua
		   attuale, dentro le altre. Bandierina, sigla o nome secondo le Impostazioni del selettore. */
		$sigla    = 'sigla' === (string) get_option( 'mee_lang_selettore_scritta', 'nome' );
		$bandiere = (bool) get_option( 'mee_lang_selettore_bandiere', 1 );
		/* [19/11/2026] La tendina cambia la lingua del PANNELLO e resta sulla stessa pagina (prima portava alle home del sito). */
		$pannello = mee_lang_admin_lingua_pannello();
		$voci[]   = array( 'codice' => 'all', 'nome' => __( 'All languages', 'mee-lang' ), 'bandiera' => '' );
		$attuale  = $voci[0];
		foreach ( $voci as $indice => $voce ) {
			$voci[ $indice ]['url'] = wp_nonce_url( add_query_arg( 'mee_lang_pannello', (string) $voce['codice'] ), 'mee_lang_pannello' );
			if ( (string) $voce['codice'] === ( '' === $pannello ? 'all' : $pannello ) ) {
				$attuale = $voci[ $indice ];
			}
		}
		usort( $voci, function ( $a, $b ) use ( $attuale ) { return ( $b === $attuale ) <=> ( $a === $attuale ); } );
		foreach ( $voci as $voce ) {
			$scritta = $sigla && 'all' !== $voce['codice'] ? strtoupper( (string) $voce['codice'] ) : (string) $voce['nome']; // sigla maiuscola (IT, NL, EN), ordine del titolare del 28/11/2026
			/* [15/11/2026] La bandierina e' un'emoji: senza wp-exclude-emoji WordPress la cambia in un'immagine che non carica (icona rotta nella barra nera). */
			$bandierina = ( $bandiere && '' !== (string) $voce['bandiera'] ) ? '<span class="wp-exclude-emoji">' . esc_html( (string) $voce['bandiera'] ) . '</span> ' : '';
			$barra->add_node( array(
				'id'     => $voce === $attuale ? 'mee-lang-lingue' : 'mee-lang-lingue-' . sanitize_key( (string) $voce['codice'] ),
				'parent' => $voce === $attuale ? false : 'mee-lang-lingue',
				'title'  => $bandierina . esc_html( $scritta ),
				'href'   => $voce === $attuale ? false : esc_url( (string) $voce['url'] ),
			) );
		}
	}
}
add_action( 'admin_bar_menu', 'mee_lang_admin_barra_lingue', 80 );


/**
 * Il foglio di stile del selettore serve anche nel pannello: la barra della lingua
 * usa le stesse classi del sito, cosi' le bandierine sono identiche.
 *
 * @param string $gancio La pagina che WordPress sta caricando.
 * @return void
 */
function mee_lang_admin_stile_selettore( $gancio ) {
	if ( ! function_exists( 'mee_lang_url_asset' ) || ! function_exists( 'wp_enqueue_style' ) ) {
		return;
	}
	/* [23/11/2026] Revisione wordpress.org: il foglio si carica solo dove c'e' la barra della lingua (che usa le
	   classi del selettore). Il selettore nella barra nera (ordine del 13/11) resta su ogni pagina: i suoi nodi
	   sono quelli di WordPress e non usano questo foglio. */
	if ( ! mee_lang_admin_barra_dentro( function_exists( 'get_current_screen' ) ? get_current_screen() : null ) ) {
		return;
	}
	$versione = function_exists( 'mee_lang_versione' ) ? mee_lang_versione() : '1';
	wp_enqueue_style( 'mee-lang-selettore', mee_lang_url_asset( 'assets/css/selettore.css' ), array(), $versione );

	/* [7/11/2026] Il revisore di wordpress.org: niente <style> stampato a mano.
	   Lo stile della barra sopra l'editor viaggia come stile in linea sullo
	   stesso foglio, e solo su post.php e post-new.php dove quella barra esiste. */
	if ( in_array( $gancio, array( 'post.php', 'post-new.php' ), true ) && function_exists( 'wp_add_inline_style' ) ) {
		wp_add_inline_style( 'mee-lang-selettore', mee_lang_admin_css_barra() );
	}
}

/**
 * Il CSS della barra della lingua sopra l'editore.
 *
 * @return string
 */
function mee_lang_admin_css_barra() {
	return <<<'CSS'
		/* [26/10/2026] LA BARRA NON DEVE TOCCARE IL LAYOUT DELL'EDITORE.
		   Avevo spostato con !important la testata dell'editor e il contenitore: risultato, la
		   tela dell'editor si era schiacciata a 40 pixel di altezza e le foto della pagina non si
		   vedevano piu'. Verificato contando le immagini dentro la tela: 2 dentro, ma tela alta 40px.
		   Ora la barra sta nel flusso normale, sopra il contenuto, e non sposta piu' niente. */
		#mee-lang-barra-lingua {
			display: flex; align-items: center; gap: 14px; flex-wrap: nowrap; overflow: hidden;
			padding: 8px 16px; font-size: 13px; line-height: 1;
			background: #fff; color: #1f2937; border-bottom: 1px solid #dcdfe4;
		}
		#mee-lang-barra-lingua .mee-lang-voce { display: inline-flex; align-items: center; gap: 5px; }
		#mee-lang-barra-lingua .mee-lang-voce-attiva .mee-lang-nome-lingua { font-weight: 700; color: #111827; }
		#mee-lang-barra-lingua .mee-lang-barra-punta { flex: 1 1 auto; }
		#mee-lang-barra-lingua .mee-lang-barra-azione { color: #1d4ed8; text-decoration: underline; font-size: 12px; }
CSS;
}
add_action( 'admin_enqueue_scripts', 'mee_lang_admin_stile_selettore' );

/** Stili della colonna Traduzioni, limitati agli elenchi gestiti da mee-lang. */
function mee_lang_admin_stile_traduzioni( $gancio ) {
	if ( ! in_array( $gancio, array( 'edit.php' ), true ) || ! function_exists( 'wp_register_style' ) ) {
		return;
	}
	wp_register_style( 'mee-lang-admin-traduzioni', false, array(), function_exists( 'mee_lang_versione' ) ? mee_lang_versione() : '1' );
	wp_enqueue_style( 'mee-lang-admin-traduzioni' );
	wp_add_inline_style( 'mee-lang-admin-traduzioni', '.mee-lang-admin-traduzioni-lista{display:flex;flex-wrap:wrap;gap:4px 8px;font-size:12px;line-height:1.4}.mee-lang-traduzione-voce{display:inline-flex;flex-wrap:wrap;gap:0 3px;padding:1px 4px;border:1px solid #8c8f94;border-radius:3px}.mee-lang-traduzione-nome{font-weight:600}.mee-lang-traduzione-link{text-decoration:underline}.mee-lang-traduzione-stato{font-weight:500}' );
}
add_action( 'admin_enqueue_scripts', 'mee_lang_admin_stile_traduzioni' );

if ( ! defined( 'MEE_LANG_ADMIN_COLONNE' ) ) {
	define( 'MEE_LANG_ADMIN_COLONNE', true );

	foreach ( mee_lang_admin_tipi_colonna() as $mee_lang_tipo ) {
		$mee_lang_tipo = preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $mee_lang_tipo ) );
		if ( '' === $mee_lang_tipo ) {
			continue;
		}
		add_filter( "manage_{$mee_lang_tipo}_posts_columns", 'mee_lang_admin_colonna' );
		add_action( "manage_{$mee_lang_tipo}_posts_custom_column", 'mee_lang_admin_colonna_valore', 10, 2 );
		add_action( "restrict_manage_posts", 'mee_lang_admin_filtro' );
	}
	add_action( 'pre_get_posts', 'mee_lang_admin_filtro_query' );
}

/* SOLO-PRO */
if ( ! defined( 'MEE_LANG_EDITOR_METABOX' ) ) {
	define( 'MEE_LANG_EDITOR_METABOX', true );
/* [27/10/2026] IL RIQUADRO IN FONDO E' STATO TOLTO: si traduce SOLO coi campi dentro la tela. */
	add_action( 'admin_enqueue_scripts', function ( $gancio ) {
		if ( ! in_array( $gancio, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		/* [27/10/2026] LE FINESTRE DENTRO L'EDITOR. Servono solo sulle COPIE: per l'originale non
		   c'e' niente da tradurre. I dati (testo di partenza di ogni blocco) vengono passati al
		   JavaScript, che disegna il campo sotto ogni blocco di testo. */
		$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $post_id <= 0 ) {
			return;
		}
		$sito = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
		$sua  = function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( $post_id ) : '';
		if ( '' === $sua || '' === $sito ) {
			return;
		}
		/* [26/10/2026] LA LINGUA DEVE VEDERSI ANCHE SULL'ORIGINALE.
		   Prima si usciva subito quando $sua === $sito (l'originale) e lo script non veniva
		   nemmeno caricato: niente pannello, niente bandierina, in nessun punto dell'editor.
		   Da qui in poi lo script carica sempre che la lingua sia nota; solo i campi di
		   traduzione sotto i blocchi restano riservati alle COPIE ($e_copia). */
		$e_copia = ( $sua !== $sito );
		$base_id = function_exists( 'mee_lang_base_id' ) ? (int) mee_lang_base_id( $post_id ) : $post_id;
		$mappa   = array();
		if ( $e_copia ) {
			$blocchi = function_exists( 'mee_lang_editor_blocchi' ) ? mee_lang_editor_blocchi( $base_id ) : array();
			foreach ( $blocchi as $b ) {
				if ( ! isset( $b['chiave'] ) ) { continue; }
				$mappa[ (string) $b['chiave'] ] = array(
					'originale' => (string) ( $b['sorgente'] ?? '' ),
					'tradotto'  => function_exists( 'mee_lang_editor_tradotto' ) ? (string) mee_lang_editor_tradotto( $post_id, $b ) : '',
				);
			}
		}
		wp_enqueue_script(
			'mee-lang-editor-inline',
			mee_lang_url_asset( 'assets/js/editor-inline-gutenberg.js' ),
			array( 'wp-element', 'wp-hooks', 'wp-blocks', 'wp-edit-post', 'wp-plugins', 'wp-data', 'wp-dom-ready', 'wp-api-fetch', 'wp-block-editor', 'wp-editor' ),
			/* La data del file: il browser riscarica lo script a ogni modifica (come editor-lingua.js). */
			is_readable( __DIR__ . '/../assets/js/editor-inline-gutenberg.js' ) ? (string) filemtime( __DIR__ . '/../assets/js/editor-inline-gutenberg.js' ) : mee_lang_versione(),
			true
		);
		$chiavi_contenuto = array();
		foreach ( $mappa as $chiave => $null ) {
			if ( 0 === strpos( (string) $chiave, 'contenuto-' ) ) {
				$chiavi_contenuto[] = (string) $chiave;
			}
		}
		/* [27/10/2026] LA LINGUA DENTRO LA BARRA LATERALE DELL'EDITOR.
		   L'editor a tutto schermo copre la barra in cima: quindi la lingua e le altre lingue
		   si mettono nel pannello laterale, che si vede anche a tutto schermo. Questo elenco si
		   calcola sempre (copia o originale): e' lui che fa vedere la bandierina. */
		$lingue_editor = array();
		if ( function_exists( 'mee_lang_gruppo' ) ) {
			foreach ( (array) mee_lang_gruppo( $base_id ) as $cod => $id ) {
				$id = (int) $id;
				if ( $id <= 0 ) { continue; }
				$nome_l = function_exists( 'mee_lang_nome_nativo' ) ? (string) mee_lang_nome_nativo( strtolower( (string) $cod ) ) : strtoupper( (string) $cod );
				$band_l = function_exists( 'mee_lang_selettore_bandiera' ) ? (string) mee_lang_selettore_bandiera( strtolower( (string) $cod ) ) : '';
				$lingue_editor[] = array(
					'codice' => strtolower( (string) $cod ),
					'nome'   => $nome_l,
					'bandiera' => $band_l,
					'link'   => ( $id === $post_id ) ? '' : get_edit_post_link( $id, 'raw' ),
					'attiva' => ( $id === $post_id ),
				);
			}
		}
		/* [26/10/2026] Ordine del titolare: «Deve avere il testo originale più sotto un riquadro
		   con la traduzione». Ogni pezzo di testo dell'originale, con la sua traduzione gia'
		   scritta in OGNI lingua del gruppo: il JavaScript li abbina ai blocchi per TESTO, non per
		   posizione (per posizione i blocchi dentro le colonne restavano vuoti). */
		$segmenti = array();
		$gruppo_ed = function_exists( 'mee_lang_gruppo' ) ? (array) mee_lang_gruppo( $base_id ) : array();
		$blocchi_base = function_exists( 'mee_lang_editor_blocchi' ) ? mee_lang_editor_blocchi( $base_id ) : array();
		foreach ( $blocchi_base as $b ) {
			if ( 'contenuto' !== ( $b['tipo'] ?? '' ) ) { continue; }
			$tradotti = array();
			foreach ( $gruppo_ed as $cod => $id ) {
				$id = (int) $id;
				if ( $id <= 0 || $id === $base_id ) { continue; }
				$tradotti[ strtolower( (string) $cod ) ] = function_exists( 'mee_lang_editor_tradotto' ) ? (string) mee_lang_editor_tradotto( $id, $b ) : '';
			}
			$segmenti[] = array(
				'chiave'    => (string) $b['chiave'],
				'originale' => (string) ( $b['sorgente'] ?? '' ),
				'tradotti'  => $tradotti,
			);
		}
		/* Le altre pagine del gruppo, intere: il JavaScript abbina BLOCCO a BLOCCO (un paragrafo
		   dell'originale = lo stesso paragrafo della copia, con grassetti e link) e le salva con
		   la REST di WordPress quando si preme Salva. Misurato su Breed: le copie fatte con WPML
		   non hanno gli stessi pezzi di frase dell'originale, ma hanno gli stessi blocchi. */
		$copie = array();
		foreach ( $gruppo_ed as $cod => $id ) {
			$id = (int) $id;
			if ( $id <= 0 || $id === $post_id ) { continue; }
			$p = get_post( $id );
			if ( ! is_object( $p ) || 'trash' === (string) $p->post_status ) { continue; }
			$copie[ strtolower( (string) $cod ) ] = array(
				'id'        => $id,
				'rotta'     => function_exists( 'rest_get_route_for_post' ) ? (string) rest_get_route_for_post( $p ) : '',
				'titolo'    => (string) $p->post_title,
				'contenuto' => (string) $p->post_content,
			);
		}
		wp_localize_script( 'mee-lang-editor-inline', 'meeLangInline', array(
			'copie'         => $copie,
			'segmenti'      => $segmenti,
			'etichetta'     => __( 'Translation', 'mee-lang' ),
			'etichettaTitolo' => __( 'Title', 'mee-lang' ),
			'placeholderTitolo' => __( 'Write the translated title here', 'mee-lang' ),
			'placeholder'   => __( 'Write the translation here', 'mee-lang' ),
			/* [28/10/2026] Le frasi dell'editor arrivano tradotte da qui: nel JavaScript l'italiano
			   resta solo come riserva (prova d'uso del 28/10: con l'amministrazione in inglese
			   uscivano in italiano). */
			'manca'         => __( "This part is missing in the translated page", 'mee-lang' ),
			'salvato'       => __( 'Translation saved', 'mee-lang' ),
			'errore'        => __( 'Translation NOT saved', 'mee-lang' ),
			'traduciIn'     => __( 'Translation', 'mee-lang' ),
			'aggiungiLingua' => __( '+ Add language', 'mee-lang' ),
			'togliLingua'   => __( 'Remove', 'mee-lang' ),
			'bottone'       => __( 'Save the translation', 'mee-lang' ),
			/* [16/11/2026] Le tre frasi della riga URL (video, PDF, link): la riga
			   sta chiusa, si apre col tasto Translate e torna com'era con Same as original. */
			'traduciLink'   => __( 'Translate', 'mee-lang' ),
			'stessoOriginale' => __( 'Same as original', 'mee-lang' ),
			'indirizzoWeb'  => __( 'Web address (video, file or link): same in every language', 'mee-lang' ),
			/* [26/10/2026] Dice al JavaScript se siamo su una copia: solo li' si disegnano i campi
			   sotto i blocchi. Senza questo valore il JavaScript non sa se e' una copia o
			   l'originale, e non mette mai il campo (controllato: 0 campi anche sulla copia). */
			'ecopia'        => $e_copia,
			'chiavi'        => $chiavi_contenuto,
			'originali'     => array_combine( array_keys( $mappa ), array_column( $mappa, 'originale' ) ),
			'base'          => (string) $base_id,
			'da'            => function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( $base_id ) : $sito,
			'a'             => $sua,
			'nonce'         => wp_create_nonce( 'mee_lang_editor' ),
			'urlSalvataggio' => admin_url( 'admin-post.php' ),
			'lingue'        => $lingue_editor,
		) );
	} );

	add_action( 'admin_enqueue_scripts', function ( $gancio ) {
		if ( ! in_array( $gancio, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		wp_enqueue_script( 'mee-lang-editor-metabox', mee_lang_url_asset( 'assets/js/editor-metabox.js' ), array(), mee_lang_versione(), true );
	} );
}
/* FINE-SOLO-PRO */


/**
 * La copia ha ancora il testo della lingua base, cioe' nessuno l'ha tradotta?
 *
 * [9/11/2026] Nasce dall'ordine del titolare: una copia appena creata con
 * "Translate" veniva mostrata come "aggiornata", ma la traduzione non c'e'
 * ancora. Si confrontano titolo e contenuto con l'originale.
 */
if ( ! function_exists( 'mee_lang_admin_testo_normalizzato' ) ) {
	/** Testo visibile di un post (titolo, contenuto, testi Elementor), minuscolo, spazi uniti. */
	function mee_lang_admin_testo_normalizzato( $post ) {
		$t = (string) $post->post_title . ' ' . (string) $post->post_content;
		if ( function_exists( 'mee_lang_elementor_ha_dati' ) && function_exists( 'mee_lang_elementor_testi' ) && mee_lang_elementor_ha_dati( (int) $post->ID ) ) {
			$t .= ' ' . implode( ' ', array_map( 'strval', (array) mee_lang_elementor_testi( (int) $post->ID ) ) );
		}
		$t = function_exists( 'strip_shortcodes' ) ? strip_shortcodes( $t ) : preg_replace( '/\[[^\]]*\]/', ' ', $t );
		$t = html_entity_decode( wp_strip_all_tags( $t ), ENT_QUOTES, 'UTF-8' );
		return trim( preg_replace( '/\s+/u', ' ', mb_strtolower( $t, 'UTF-8' ) ) );
	}
}

if ( ! function_exists( 'mee_lang_admin_mai_tradotta' ) ) {
	function mee_lang_admin_mai_tradotta( $copia_id, $base_id ) {
		static $cache = array();
		$copia_id = (int) $copia_id;
		$base_id  = (int) $base_id;
		if ( $copia_id <= 0 || $base_id <= 0 || $copia_id === $base_id || ! function_exists( 'get_post' ) ) {
			return false;
		}
		if ( isset( $cache[ $copia_id . '-' . $base_id ] ) ) {
			return $cache[ $copia_id . '-' . $base_id ];
		}
		$copia = get_post( $copia_id );
		$base  = get_post( $base_id );
		if ( ! is_object( $copia ) || ! is_object( $base ) ) {
			return false;
		}
		/* [13/11/2026] Una virgola cambiata non e' una traduzione: identico oppure
		   parole in comune >= 90% (Jaccard sui set di parole) = ancora da tradurre. */
		$a = mee_lang_admin_testo_normalizzato( $copia );
		$b = mee_lang_admin_testo_normalizzato( $base );
		if ( $a === $b ) {
			$r = true;
		} else {
			$pa = array_unique( preg_split( '/[^\p{L}\p{N}]+/u', $a, -1, PREG_SPLIT_NO_EMPTY ) );
			$pb = array_unique( preg_split( '/[^\p{L}\p{N}]+/u', $b, -1, PREG_SPLIT_NO_EMPTY ) );
			$u  = count( array_unique( array_merge( $pa, $pb ) ) );
			$r  = $u > 0 && count( array_intersect( $pa, $pb ) ) / $u >= 0.9;
		}
		$cache[ $copia_id . '-' . $base_id ] = $r;
		return $r;
	}
}
