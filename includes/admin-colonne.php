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
			} elseif ( function_exists( 'mee_lang_editor_url' ) ) {
				$lingua_base_post = function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( $base_id ) : '';
				if ( '' === $lingua_base_post ) { $lingua_base_post = $sito; }
				$link = mee_lang_editor_url( $base_id, $codice, $lingua_base_post );
			}

			echo '<span class="mee-lang-traduzione-voce">';
			echo '<strong class="mee-lang-traduzione-nome">' . esc_html( $nome ) . '</strong>: ';
			if ( '' !== $link ) {
				echo '<a href="' . esc_url( $link ) . '" class="mee-lang-traduzione-link">' . esc_html( $stato_testo ) . '</a>';
			} else {
				echo '<span class="mee-lang-traduzione-stato">' . esc_html( $stato_testo ) . '</span>';
			}
			echo '</span>';
		}
		echo '</div>';
	}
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

	$scelta = isset( $_GET['mee_lang_filtro'] ) ? sanitize_key( wp_unslash( $_GET['mee_lang_filtro'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin list filter, no state change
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
	if ( empty( $_GET['mee_lang_filtro'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin list filter, no state change
		return;
	}
	$lingua = sanitize_key( wp_unslash( $_GET['mee_lang_filtro'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin list filter, no state change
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
		? __( 'Original page', 'mee-lang' )
		: __( 'Translated copy', 'mee-lang' );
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
		if ( false ) {
			$bandiera = function_exists( 'mee_lang_selettore_bandiera' ) ? (string) mee_lang_selettore_bandiera( $lingua['codice'] ) : '';
			$elenco   = '<span class="mee-lang-bandiera wp-exclude-emoji" aria-hidden="true">' . esc_html( $bandiera ) . '</span>'
				. '<strong>' . esc_html( $nome ) . '</strong>'
				. ' <span style="opacity:0.85;">' . esc_html( $testo ) . '</span>';
		}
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
	add_action( 'in_admin_header', 'mee_lang_admin_avviso_editor' );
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
	$nome     = function_exists( 'mee_lang_nome_nativo' ) ? (string) mee_lang_nome_nativo( $codice ) : strtoupper( $codice );
	$barra->add_node( array(
		'id'    => 'mee-lang-bandiera',
		'title' => esc_html( trim( $bandiera . ' ' . $nome ) ),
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
		$n = function_exists( 'mee_lang_nome_nativo' ) ? (string) mee_lang_nome_nativo( $cod ) : strtoupper( $cod );
		$barra->add_node( array(
			'parent' => 'mee-lang-bandiera',
			'id'     => 'mee-lang-bandiera-' . sanitize_key( $cod ),
			'title'  => esc_html( trim( $b . ' ' . $n ) ),
			'href'   => $link,
		) );
	}
}
add_action( 'admin_bar_menu', 'mee_lang_admin_barra_bandiera', 80 );


/**
 * [12/11/2026] Ordine del titolare: il selettore lingue deve esserci ANCHE
 * nel backend, ovunque, non solo sull'editor dei post. Qui si mette un menu
 * "Lingue" nella barra nera di WordPress, con una voce per lingua che porta
 * alla home in quella lingua. Non compare se non ci sono almeno due lingue o
 * se un altro plugin multilingua e' attivo.
 */
if ( ! function_exists( 'mee_lang_admin_barra_lingue' ) ) {
	function mee_lang_admin_barra_lingue( $barra ) {
		if ( ! is_object( $barra ) || ! is_admin() ) {
			return;
		}
		if ( function_exists( 'mee_lang_altro_plugin_attivo' ) && mee_lang_altro_plugin_attivo() ) {
			return;
		}
		$voci = function_exists( 'mee_lang_selettore_voci' ) ? (array) mee_lang_selettore_voci( 0 ) : array();
		if ( count( $voci ) < 2 ) {
			return;
		}
		$barra->add_node( array(
			'id'    => 'mee-lang-lingue',
			'title' => esc_html__( 'Languages', 'mee-lang' ),
			'href'  => false,
		) );
		foreach ( $voci as $voce ) {
			$codice = strtolower( trim( (string) $voce['codice'] ) );
			if ( '' === $codice || empty( $voce['url'] ) ) {
				continue;
			}
			$bandiera = isset( $voce['bandiera'] ) ? (string) $voce['bandiera'] : '';
			$nome     = isset( $voce['nome'] ) ? (string) $voce['nome'] : strtoupper( $codice );
			$barra->add_node( array(
				'parent' => 'mee-lang-lingue',
				'id'     => 'mee-lang-lingue-' . sanitize_key( $codice ),
				'title'  => esc_html( trim( $bandiera . ' ' . $nome ) ),
				'href'   => esc_url( (string) $voce['url'] ),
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
	if ( ! in_array( $gancio, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	if ( ! function_exists( 'mee_lang_url_asset' ) || ! function_exists( 'wp_enqueue_style' ) ) {
		return;
	}
	$versione = function_exists( 'mee_lang_versione' ) ? mee_lang_versione() : '1';
	wp_enqueue_style( 'mee-lang-selettore', mee_lang_url_asset( 'assets/css/selettore.css' ), array(), $versione );

	/* [7/11/2026] Il revisore di wordpress.org: niente <style> stampato a mano.
	   Lo stile della barra viaggia come stile in linea sulla maniglia dello
	   stesso foglio, caricato solo su post.php e post-new.php. */
	if ( function_exists( 'wp_add_inline_style' ) ) {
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

/**
 * [26/10/2026] LE DUE FINESTRE DENTRO L'EDITOR, NON IN UN'ALTRA PAGINA.
 *
 * Ordine del titolare: «io voglio editare la pagina direttamente nell'editor, non voglio andare
 * in un'altra pagina. Deve essere dentro l'editor, con le finestre affiancate dentro il cazzo di
 * editor... e deve poter disabilitare le foto dentro l'editor se danno fastidio. Alla fine io
 * preferisco avere le foto, pero' con le due finestre dentro l'editor».
 *
 * Come: un riquadro (metabox) sotto il contenuto. Per ogni blocco della pagina originale si vede
 * il testo originale in sola lettura e sotto il campo dove scrivere la traduzione. A destra le
 * foto della pagina, con il bottone per nasconderle.
 *
 * Perche' un metabox e non un pannello laterale dell'editor a blocchi: il metabox riusa il codice
 * che c'e' gia' (mee_lang_editor_blocchi, mee_lang_editor_tradotto, mee_lang_contesto_foto), non
 * ha bisogno di compilare JavaScript, e non si rompe a ogni aggiornamento di WordPress.
 *
 * @return void
 */
function mee_lang_editor_metabox() {
	$post = get_post();
	if ( ! is_object( $post ) ) {
		return;
	}
	$post_id = (int) $post->ID;
	$sito    = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
	$sua     = function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( $post_id ) : '';

	/* La lingua del sito (l'originale) si scrive normalmente: qui non serve niente. */
	if ( '' === $sua || $sua === $sito ) {
		echo '<p>' . esc_html__( 'This is the original. Write the translations by opening the copy in the language you want.', 'mee-lang' ) . '</p>';
		if ( function_exists( 'mee_lang_editor_url' ) ) {
			$gruppo = function_exists( 'mee_lang_gruppo' ) ? mee_lang_gruppo( $post_id ) : array();
			foreach ( (array) $gruppo as $codice => $altro ) {
				if ( (int) $altro === $post_id || (int) $altro <= 0 ) {
					continue;
				}
				$link = get_edit_post_link( (int) $altro );
				if ( ! $link ) {
					continue;
				}
				echo '<p><a class="button" href="' . esc_url( $link ) . '">'
					. esc_html( sprintf( /* translators: %s: codice lingua */ __( 'Open the %s copy', 'mee-lang' ), strtoupper( (string) $codice ) ) )
					. '</a></p>';
			}
		}
		return;
	}

	/* Serve l'originale: i blocchi si leggono da li'. */
	$base_id = function_exists( 'mee_lang_base_id' ) ? (int) mee_lang_base_id( $post_id ) : $post_id;
	if ( $base_id <= 0 ) {
		$base_id = $post_id;
	}
	$blocchi = function_exists( 'mee_lang_editor_blocchi' ) ? mee_lang_editor_blocchi( $base_id ) : array();
	if ( empty( $blocchi ) ) {
		echo '<p>' . esc_html__( 'There is nothing to translate on this page.', 'mee-lang' ) . '</p>';
		return;
	}

	$altro     = function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( $base_id ) : $sito;
	$nonce     = wp_create_nonce( 'mee_lang_editor' );
	$azione    = admin_url( 'admin-post.php' );
	$salva_txt = __( 'Save the translation', 'mee-lang' );
	?>
	<?php
	/* [26/10/2026] IL SELETTORE DELLA LINGUA, QUI DENTRO. Prima stava in una barra sopra il
	   contenuto, che rompeva la tela dell'editor. Qui si vede subito e non sposta niente. */
	$voci_qui = array();
	if ( function_exists( 'mee_lang_gruppo' ) ) {
		foreach ( (array) mee_lang_gruppo( $base_id ) as $cod_q => $id_q ) {
			$id_q = (int) $id_q;
			if ( $id_q <= 0 ) {
				continue;
			}
			$voci_qui[ strtolower( (string) $cod_q ) ] = array(
				'link'   => ( $id_q === $post_id ) ? '' : get_edit_post_link( $id_q, 'raw' ),
				'nome'   => function_exists( 'mee_lang_nome_nativo' ) ? (string) mee_lang_nome_nativo( strtolower( (string) $cod_q ) ) : strtoupper( (string) $cod_q ),
				'nostra' => ( $id_q === $post_id ),
			);
		}
	}
	?>
	<div style="display:flex;align-items:center;gap:10px;margin:0 0 16px;padding:10px 12px;background:#f8fafc;border:1px solid #e5e7eb;border-radius:6px;">
		<span style="font-size:13px;color:#6b7280;"><?php esc_html_e( 'Translating into:', 'mee-lang' ); ?></span>
		<select data-mee-lang-cambia-lingua style="font-size:14px;padding:4px 8px;">
			<?php foreach ( $voci_qui as $cod_q => $voce_q ) : ?>
				<option value="<?php echo esc_attr( (string) $voce_q['link'] ); ?>" <?php selected( ! empty( $voce_q['nostra'] ) ); ?>>
					<?php echo esc_html( strtoupper( $cod_q ) . ' · ' . $voce_q['nome'] ); ?>
				</option>
			<?php endforeach; ?>
		</select>
	</div>
	<div data-mee-lang-metabox
		data-base="<?php echo esc_attr( (string) $base_id ); ?>"
		data-da="<?php echo esc_attr( '' !== $altro ? $altro : $sito ); ?>"
		data-a="<?php echo esc_attr( $sua ); ?>"
		data-nonce="<?php echo esc_attr( $nonce ); ?>"
		style="max-width:760px;">

		<div>
			<?php foreach ( $blocchi as $blocco ) : ?>
				<?php
				$chiave   = (string) ( $blocco['chiave'] ?? '' );
				if ( '' === $chiave ) {
					continue;
				}
				$sorgente = (string) ( $blocco['sorgente'] ?? '' );
				$tradotto = function_exists( 'mee_lang_editor_tradotto' ) ? (string) mee_lang_editor_tradotto( $post_id, $blocco ) : '';
				?>
				<?php
				/* [26/10/2026] LO STATO DI OGNI BLOCCO, A COLPO D'OCCHIO.
				   Dalla ricerca sull'usabilita': nessun plugin WordPress lo fa bene, ed e' il
				   pezzo che distingue mee-lang. Tre stati soli, parole di tutti i giorni:
				   vuoto (da scrivere), ancora in originale (da tradurre davvero), tradotto. */
				$stato      = 'vuoto';
				$stato_txt  = __( 'empty', 'mee-lang' );
				$stato_col  = '#b45309';
				$stato_fond = '#fef3c7';
				if ( '' !== trim( $tradotto ) ) {
					$stato      = 'tradotto';
					$stato_txt  = __( 'translated', 'mee-lang' );
					$stato_col  = '#047857';
					$stato_fond = '#d1fae5';
					if ( trim( $tradotto ) === trim( $sorgente ) ) {
						$stato      = 'originale';
						$stato_txt  = __( 'to translate', 'mee-lang' );
						$stato_col  = '#b91c1c';
						$stato_fond = '#fee2e2';
					}
				}
				?>
				<div style="margin:0 0 22px;">
					<div style="display:flex;align-items:center;gap:10px;margin:0 0 4px;">
						<span style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#6b7280;">
							<?php echo esc_html( (string) ( $blocco['etichetta'] ?? $chiave ) ); ?>
						</span>
						<span data-mee-lang-stato="<?php echo esc_attr( $stato ); ?>" style="font-size:11px;font-weight:600;padding:2px 8px;border-radius:999px;background:<?php echo esc_attr( $stato_fond ); ?>;color:<?php echo esc_attr( $stato_col ); ?>;"><?php echo esc_html( $stato_txt ); ?></span>
					</div>
					<div style="font-size:12px;color:#9ca3af;margin:0 0 4px;"><?php echo esc_html( strtoupper( (string) ( $blocco['tipo'] ?? '' ) ) ); ?></div>
					<div style="padding:8px 12px;background:#f3f4f6;border-left:3px solid #d1d5db;border-radius:4px;font-size:14px;color:#374151;margin:0 0 8px;white-space:pre-wrap;"><?php echo esc_html( $sorgente ); ?></div>
					<textarea
						data-mee-lang-blocco="<?php echo esc_attr( $chiave ); ?>"
						rows="<?php echo (int) max( 2, min( 10, substr_count( $sorgente, "\n" ) + 2 ) ); ?>"
						style="width:100%;font-size:14px;"
						placeholder="<?php echo esc_attr__( 'Write the translation here', 'mee-lang' ); ?>"><?php echo esc_textarea( $tradotto ); ?></textarea>
				</div>
			<?php endforeach; ?>
			<p>
				<button type="button" class="button button-primary button-large"
					data-mee-lang-salva
					data-azione="<?php echo esc_url( $azione ); ?>"
					data-in-corso="<?php echo esc_attr__( 'Saving...', 'mee-lang' ); ?>"><?php echo esc_html( $salva_txt ); ?></button>
			</p>
		</div>

	</div>
	<?php
}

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


/**
 * La copia ha ancora il testo della lingua base, cioe' nessuno l'ha tradotta?
 *
 * [9/11/2026] Nasce dall'ordine del titolare: una copia appena creata con
 * "Translate" veniva mostrata come "aggiornata", ma la traduzione non c'e'
 * ancora. Si confrontano titolo e contenuto con l'originale.
 */
if ( ! function_exists( 'mee_lang_admin_mai_tradotta' ) ) {
	function mee_lang_admin_mai_tradotta( $copia_id, $base_id ) {
		$copia_id = (int) $copia_id;
		$base_id  = (int) $base_id;
		if ( $copia_id <= 0 || $base_id <= 0 || $copia_id === $base_id ) {
			return false;
		}
		if ( ! function_exists( 'get_post' ) ) {
			return false;
		}
		$copia = get_post( $copia_id );
		$base  = get_post( $base_id );
		if ( ! is_object( $copia ) || ! is_object( $base ) ) {
			return false;
		}
		$stesso_titolo  = trim( (string) $copia->post_title ) === trim( (string) $base->post_title );
		$stesso_testo   = trim( (string) $copia->post_content ) === trim( (string) $base->post_content );

		return $stesso_titolo && $stesso_testo;
	}
}
