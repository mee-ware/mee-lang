<?php
/**
 * mee-lang - la lingua si vede anche nel pannello di WordPress.
 *
 * Perche' esiste (26/10/2026): «come faccio a vedere quali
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
		if ( ! function_exists( 'mee_lang_lingua_del_sito' ) ) {
			return;
		}
		/* Le due lingue della coppia, una per una: l'originale e l'unica traduzione. */
		$attive = array( (string) mee_lang_lingua_del_sito() );
		if ( function_exists( 'mee_lang_lingua_traduzione' ) ) {
			$trad_colonna = (string) mee_lang_lingua_traduzione();
			if ( '' !== $trad_colonna && $trad_colonna !== $attive[0] ) {
				$attive[] = $trad_colonna;
			}
		}
		if ( empty( $attive ) ) {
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
				/* [9/11/2026] una copia appena creata NON e'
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
	/* La lingua scelta deve essere una della coppia: l'originale o l'unica traduzione. */
	if ( '' !== $scelta && $scelta !== $sito && ( ! function_exists( 'mee_lang_lingua_traduzione' ) || $scelta !== (string) mee_lang_lingua_traduzione() ) ) {
		return $sito;
	}
	return ( '' !== $scelta ) ? $scelta : $sito;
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
	if ( ! function_exists( 'mee_lang_lingua_del_sito' ) ) {
		return;
	}
	/* Le due lingue della coppia: senza la traduzione il filtro non serve. */
	$attive = array( (string) mee_lang_lingua_del_sito() );
	if ( function_exists( 'mee_lang_lingua_traduzione' ) ) {
		$trad_filtro = (string) mee_lang_lingua_traduzione();
		if ( '' !== $trad_filtro && $trad_filtro !== $attive[0] ) {
			$attive[] = $trad_filtro;
		}
	}
	if ( count( $attive ) < 2 ) {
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
 * «se voglio editare, come edito? non c'e' neanche l'editor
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

/**
 * [27/10/2026] La bandierina nella barra nera in alto, nell'editor.
 * «voglio la bandiera anche sopra». La barra in_admin_header resta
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
	if ( ! function_exists( 'mee_lang_lingua_del_post' ) ) {
		return;
	}
	$codice = $post_id > 0 ? strtolower( (string) mee_lang_lingua_del_post( $post_id ) ) : '';
	if ( '' === $codice && function_exists( 'mee_lang_lingua_del_sito' ) ) {
		$codice = strtolower( (string) mee_lang_lingua_del_sito() );
	}
	if ( '' === $codice ) {
		return;
	}
	$bandiera = function_exists( 'mee_lang_selettore_bandiera' ) ? (string) mee_lang_selettore_bandiera( $codice ) : '';
	/* [16/11/2026] Stessa impostazione del selettore nel resto del backend: con «sigla» si scrive il codice minuscolo (it), non il nome per esteso. */
	$sigla    = 'sigla' === (string) get_option( 'mee_lang_selettore_scritta', 'nome' ); /* [17/11/2026] la barra nera segue le Impostazioni del selettore: Code (nl) o Full name. */
	/* [28/11/2026] «lle scritte devono essere caps come l'inglese»: sigla in maiuscolo (IT, NL, EN). */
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
 * [12/11/2026] il selettore lingue deve esserci ANCHE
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
		/* Le due lingue della coppia, senza la traduzione la tendina non serve. */
		$attive_raw = array();
		if ( function_exists( 'mee_lang_lingua_del_sito' ) ) {
			$attive_raw[] = (string) mee_lang_lingua_del_sito();
			if ( function_exists( 'mee_lang_lingua_traduzione' ) ) {
				$trad_raw = (string) mee_lang_lingua_traduzione();
				if ( '' !== $trad_raw && $trad_raw !== $attive_raw[0] ) {
					$attive_raw[] = $trad_raw;
				}
			}
		}
		if ( count( $attive_raw ) < 2 ) {
			return;
		}
		$voci = array();
		foreach ( $attive_raw as $cod ) {
			$cod = strtolower( (string) $cod );
			$voci[] = array(
				'codice'   => $cod,
				'nome'     => function_exists( 'mee_lang_nome_nativo' ) ? (string) mee_lang_nome_nativo( $cod ) : strtoupper( $cod ),
				'bandiera' => function_exists( 'mee_lang_selettore_bandiera' ) ? (string) mee_lang_selettore_bandiera( $cod ) : '',
			);
		}
		/* [13/11/2026] nel backend un menu a tendina come WPML: in vista la lingua
		   attuale, dentro le altre. Bandierina, sigla o nome secondo le Impostazioni del selettore. */
		$sigla       = 'sigla' === (string) get_option( 'mee_lang_selettore_scritta', 'nome' );
		$bandiere    = (bool) get_option( 'mee_lang_selettore_bandiere', 1 );
		/* [19/11/2026] La tendina cambia la lingua del PANNELLO e resta sulla stessa pagina (prima portava alle home del sito). */
		$pannello    = mee_lang_admin_lingua_pannello();
		$voci[]      = array( 'codice' => 'all', 'nome' => __( 'All languages', 'mee-lang' ), 'bandiera' => '' );
		$attuale_cod = '' === $pannello ? 'all' : $pannello;
		$attuale     = $voci[0];
		foreach ( $voci as $indice => $voce ) {
			$voci[ $indice ]['url'] = wp_nonce_url( add_query_arg( 'mee_lang_pannello', (string) $voce['codice'] ), 'mee_lang_pannello' );
			if ( (string) $voce['codice'] === $attuale_cod ) {
				$attuale = $voci[ $indice ];
			}
		}
		usort( $voci, function ( $a, $b ) use ( $attuale ) {
			return ( (string) $b['codice'] === (string) $attuale['codice'] ) <=> ( (string) $a['codice'] === (string) $attuale['codice'] );
		} );
		foreach ( $voci as $voce ) {
			$scritta = $sigla && 'all' !== $voce['codice'] ? strtoupper( (string) $voce['codice'] ) : (string) $voce['nome']; // sigla maiuscola (IT, NL, EN)
			/* [15/11/2026] La bandierina e' un'emoji: senza wp-exclude-emoji WordPress la cambia in un'immagine che non carica (icona rotta nella barra nera). */
			$bandierina = ( $bandiere && '' !== (string) $voce['bandiera'] ) ? '<span class="wp-exclude-emoji">' . esc_html( (string) $voce['bandiera'] ) . '</span> ' : '';
			$e_attuale = (string) $voce['codice'] === (string) $attuale['codice'];
			$barra->add_node( array(
				'id'     => $e_attuale ? 'mee-lang-lingue' : 'mee-lang-lingue-' . sanitize_key( (string) $voce['codice'] ),
				'parent' => $e_attuale ? false : 'mee-lang-lingue',
				'title'  => $bandierina . esc_html( $scritta ),
				'href'   => $e_attuale ? false : esc_url( (string) $voce['url'] ),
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
 * La copia ha ancora il testo della lingua base, cioe' nessuno l'ha tradotta?
 *
 * [9/11/2026] Una copia appena creata con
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
		// Estrai contenuto da attributi shortcode codificati (base64/urlencode, tipici di tagDiv)
		if ( preg_match_all( '/[A-Za-z0-9+\/]{20,}={0,2}/', $t, $m ) ) {
			foreach ( $m[0] as $chunk ) {
				$dec = base64_decode( $chunk, true );
				if ( false !== $dec && '' !== $dec ) {
					$t .= ' ' . $dec;
				}
			}
		}
		$dec_url = urldecode( $t );
		if ( $dec_url !== $t ) {
			$t = $dec_url;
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
			$r  = $u > 0 && count( array_intersect( $pa, $pb ) ) / $u >= 0.7;
		}
		$cache[ $copia_id . '-' . $base_id ] = $r;
		return $r;
	}
}
