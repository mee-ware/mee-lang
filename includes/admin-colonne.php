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
	$schermo = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $schermo || ! in_array( $schermo->base, array( 'post' ), true ) ) {
		return;
	}
	if ( ! in_array( $schermo->post_type, mee_lang_admin_tipi_colonna(), true ) ) {
		return;
	}

	$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- sola lettura, nessuna modifica
	if ( $post_id <= 0 ) {
		return;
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
	?>
	<div style="margin:16px 20px 0;padding:14px 20px;border-radius:8px;background:<?php echo esc_attr( $colore ); ?>;color:#fff;display:flex;align-items:center;gap:16px;flex-wrap:wrap;box-shadow:0 2px 8px rgba(0,0,0,0.15);">
		<div style="font-size:22px;font-weight:700;line-height:1.2;">
			<?php echo esc_html( strtoupper( $lingua['codice'] ) ); ?>
		</div>
		<div style="flex:1 1 220px;">
			<div style="font-size:15px;font-weight:600;"><?php echo esc_html( $nome ); ?></div>
			<div style="font-size:13px;opacity:0.9;"><?php echo esc_html( $testo ); ?></div>
		</div>
		<?php
		/* Il posto dove si traduce DAVVERO, con l'originale e la copia uno sopra l'altro:
		   e' la stanza di mee-lang (editor affiancato), non l'editor a blocchi. */
		$stanza = '';
		if ( function_exists( 'mee_lang_editor_url' ) ) {
			$base_id = function_exists( 'mee_lang_base_id' ) ? (int) mee_lang_base_id( $post_id ) : $post_id;
			$stanza  = mee_lang_editor_url( $base_id, $lingua['codice'] );
		}
		?>
		<?php if ( '' !== $stanza ) : ?>
			<a href="<?php echo esc_url( $stanza ); ?>" style="padding:8px 16px;border-radius:999px;background:#fff;color:<?php echo esc_attr( $colore ); ?>;text-decoration:none;font-size:14px;font-weight:700;"><?php esc_html_e( 'Traduci affiancato (originale e copia)', 'mee-lang' ); ?></a>
		<?php endif; ?>
		<?php if ( count( $gruppo ) > 1 ) : ?>
			<div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
				<span style="font-size:13px;opacity:0.9;"><?php esc_html_e( 'Altre lingue:', 'mee-lang' ); ?></span>
				<?php foreach ( $gruppo as $codice => $altro_id ) : ?>
					<?php
					if ( (int) $altro_id <= 0 || (int) $altro_id === $post_id ) {
						continue;
					}
					$url = get_edit_post_link( (int) $altro_id );
					if ( ! $url ) {
						continue;
					}
					?>
					<a href="<?php echo esc_url( $url ); ?>" style="padding:4px 12px;border-radius:999px;background:rgba(255,255,255,0.22);color:#fff;text-decoration:none;font-size:13px;font-weight:600;"><?php echo esc_html( strtoupper( (string) $codice ) ); ?></a>
				<?php endforeach; ?>
			</div>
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
