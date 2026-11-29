<?php
/**
 * mee-lang - la stanza per tradurre a mano.
 *
 * [9/10/2026] Questo file nasce da una rabbia giusta del titolare: nel pannello
 * c'era il pulsante "Traduci" che creava la copia vuota, e poi NON C'ERA NESSUN
 * POSTO dove scrivere la traduzione. Il pulsante prometteva una cosa che non
 * esisteva. Questa e' quella stanza.
 *
 * La forma non e' inventata: viene da uno studio controllato (Lilt + Universita'
 * di Zurigo/Edimburgo, arXiv 2011.05978) e dalle lamentele vere dei traduttori
 * (O'Brien 2017, Dublin City University). Cosa dice, in due righe:
 * - sorgente e traduzione IMPILATI (sopra/sotto) sono piu' veloci da seguire;
 * - ma con i blocchi lunghi l'affiancato perde l'allineamento, e allora si
 *   lascia scegliere: qui c'e' il bottone "Affianca / Impila";
 * - la segmentazione FRASE PER FRASE e' il secondo irritante piu' odiato dei
 *   CAT tool: qui i blocchi sono per CAMPO (titolo, estratto) e per PARAGRAFO,
 *   mai per frase. Un paragrafo e' un blocco solo.
 *
 * Regole dure di questo file:
 * - la traduzione scritta a mano si SALVA IN MEMORIA con a_mano = 1: da quel
 *   momento nessun fornitore la tocca piu'. E' una promessa, non un dettaglio:
 *   e' esattamente il difetto di WPML che il titolare vuole evitare ("premi un
 *   bottone e distruggi sei mesi di lavoro").
 * - niente si distrugge: un blocco lasciato vuoto NON cancella la traduzione
 *   che c'era. Si scrive solo quello che c'e' scritto.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * I blocchi da tradurre di un post: titolo, estratto, e ogni paragrafo.
 *
 * Ogni blocco e' `array( 'chiave', 'tipo', 'etichetta', 'sorgente', 'indice' )`.
 * La chiave e' quello che viaggia nel modulo (`titolo`, `estratto`,
 * `contenuto-3`); l'indice c'e' solo per i blocchi di contenuto ed e' la
 * posizione del segmento dentro `mee_lang_segmenta()`.
 *
 * L'estratto si mostra solo se c'e': un campo vuoto in piu' e' rumore.
 *
 * @param int $post_id Il post nella lingua di PARTENZA.
 * @return array Elenco di blocchi.
 */
function mee_lang_editor_blocchi( $post_id ) {
	$post_id = (int) $post_id;
	if ( $post_id <= 0 || ! function_exists( 'get_post' ) ) {
		return array();
	}
	$post = get_post( $post_id );
	if ( ! is_object( $post ) ) {
		return array();
	}

	$blocchi = array();

	$blocchi[] = array(
		'chiave'    => 'titolo',
		'tipo'      => 'titolo',
		'etichetta' => __( 'Title', 'mee-lang' ),
		'sorgente'  => (string) $post->post_title,
	);

	if ( '' !== trim( (string) $post->post_excerpt ) ) {
		$blocchi[] = array(
			'chiave'    => 'estratto',
			'tipo'      => 'estratto',
			'etichetta' => __( 'Summary', 'mee-lang' ),
			'sorgente'  => (string) $post->post_excerpt,
		);
	}

	if ( function_exists( 'mee_lang_segmenti_da_tradurre' ) ) {
		$pezzi = mee_lang_segmenti_da_tradurre( (string) $post->post_content );
		$n     = 0;
		foreach ( $pezzi as $pezzo ) {
			$n++;
			$indice = isset( $pezzo['indice'] ) ? (int) $pezzo['indice'] : 0;
			$blocchi[] = array(
				'chiave'    => 'contenuto-' . $indice,
				'tipo'      => 'contenuto',
				'indice'    => $indice,
				/* translators: %d: numero del paragrafo. */
				'etichetta' => sprintf( __( 'Text %d', 'mee-lang' ), $n ),
				'sorgente'  => isset( $pezzo['testo'] ) ? (string) $pezzo['testo'] : '',
			);
		}
	}

	return $blocchi;
}

/**
 * Il testo gia' tradotto di un blocco, letto dalla copia.
 *
 * L'indice del segmento e' lo STESSO nell'originale e nella copia: e' la
 * garanzia di `segmenti.php` (i pezzi di codice non si toccano mai, quindi la
 * numerazione non si sposta). Se l'indice non c'e' si torna stringa vuota: il
 * campo si vede vuoto e chi traduce lo riempie.
 *
 * @param int   $copia_id L'ID del post tradotto.
 * @param array $blocco   Un blocco di `mee_lang_editor_blocchi()`.
 * @return string Il testo tradotto, o stringa vuota.
 */
function mee_lang_editor_tradotto( $copia_id, $blocco ) {
	$copia_id = (int) $copia_id;
	if ( $copia_id <= 0 || ! is_array( $blocco ) || ! function_exists( 'get_post' ) ) {
		return '';
	}
	$copia = get_post( $copia_id );
	if ( ! is_object( $copia ) ) {
		return '';
	}

	$chiave = isset( $blocco['chiave'] ) ? (string) $blocco['chiave'] : '';
	if ( 'titolo' === $chiave ) {
		return (string) $copia->post_title;
	}
	if ( 'estratto' === $chiave ) {
		return (string) $copia->post_excerpt;
	}
	if ( 'contenuto' !== ( $blocco['tipo'] ?? '' ) || ! function_exists( 'mee_lang_segmenti_da_tradurre' ) ) {
		return '';
	}

	$indice = isset( $blocco['indice'] ) ? (int) $blocco['indice'] : -1;
	$pezzi  = mee_lang_segmenti_da_tradurre( (string) $copia->post_content );
	$base   = function_exists( 'mee_lang_metabox_originale' ) ? (int) mee_lang_metabox_originale( $copia_id ) : 0;
	$orig   = array();
	if ( $base > 0 && is_object( get_post( $base ) ) ) {
		$orig = mee_lang_segmenti_da_tradurre( (string) get_post( $base )->post_content );
	}
	/* [14/11/2026] Per indice solo se la copia ha gli STESSI indici dell'originale. */
	if ( array() === $orig || array_column( $orig, 'indice' ) === array_column( $pezzi, 'indice' ) ) {
		foreach ( $pezzi as $pezzo ) {
			if ( (int) ( $pezzo['indice'] ?? -1 ) === $indice ) {
				return isset( $pezzo['testo'] ) ? (string) $pezzo['testo'] : '';
			}
		}
		return '';
	}

	/* [14/11/2026] Copia importata da WPML: il codice sta in altri posti, quindi gli
	   indici non coincidono. Se i pezzi da tradurre sono tanti quanti nell'originale
	   si accoppiano per posizione; se sono di numero diverso il campo resta vuoto:
	   meglio vuoto che il testo sbagliato. */
	if ( count( $orig ) === count( $pezzi ) ) {
		foreach ( $orig as $posizione => $pezzo_orig ) {
			if ( (int) ( $pezzo_orig['indice'] ?? -1 ) === $indice ) {
				return (string) ( $pezzi[ $posizione ]['testo'] ?? '' );
			}
		}
	}

	return '';
}

/**
 * Le lingue di QUESTO gruppo che hanno davvero un post: codice => ID.
 *
 * Serve per il menu' "Da" / "A" della stanza: non si offre una lingua che non
 * ha una pagina, se no si finisce a tradurre dal nulla.
 *
 * @param int $post_id Un post qualsiasi del gruppo (di solito la base).
 * @return array codice lingua => ID del post.
 */
function mee_lang_editor_lingue_del_gruppo( $post_id ) {
	$post_id = (int) $post_id;
	if ( $post_id <= 0 || ! function_exists( 'mee_lang_gruppo' ) ) {
		return array();
	}

	$fuori = array();
	foreach ( mee_lang_gruppo( $post_id ) as $codice => $id ) {
		$codice = strtolower( trim( (string) $codice ) );
		$id     = (int) $id;
		if ( '' === $codice || $id <= 0 || ! function_exists( 'get_post' ) ) {
			continue;
		}
		$post = get_post( $id );
		if ( is_object( $post ) && 'trash' !== (string) $post->post_status ) {
			$fuori[ $codice ] = $id;
		}
	}

	return $fuori;
}


if ( ! function_exists( 'mee_lang_editor_url' ) ) {
/**
 * L'indirizzo della stanza per tradurre a mano un post.
 *
 * @param int    $base_id ID del post nella lingua base.
 * @param string $a       Lingua di arrivo.
 * @param string $da      Lingua di partenza.
 * @return string L'indirizzo del pannello.
 */
function mee_lang_editor_url( $base_id, $a = '', $da = '' ) {
	$argomenti = array(
		'page'     => function_exists( 'mee_lang_slug_pannello' ) ? mee_lang_slug_pannello() : 'mee-lang',
		'scheda'   => 'traduci',
		'modifica' => (int) $base_id,
	);
	if ( '' !== (string) $a ) {
		$argomenti['a'] = strtolower( trim( (string) $a ) );
	}
	if ( '' !== (string) $da ) {
		$argomenti['da'] = strtolower( trim( (string) $da ) );
	}

	return add_query_arg( $argomenti, admin_url( 'admin.php' ) );
}
}

if ( ! function_exists( 'mee_lang_vista_editor' ) ) {
function mee_lang_vista_editor() {
	$base = (int) mee_lang_parametro_get( 'modifica' );
	$post = function_exists( 'get_post' ) ? get_post( $base ) : null;
	if ( ! is_object( $post ) ) {
		echo '<p class="mee-lang-nota">' . esc_html__( 'This content no longer exists.', 'mee-lang' ) . '</p>';
		return;
	}

	$gruppo = function_exists( 'mee_lang_gruppo' ) ? mee_lang_gruppo( $base ) : array();
	$sito   = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
	$attive = function_exists( 'mee_lang_lingue_attive' ) ? mee_lang_lingue_attive() : array();

	/* Le lingue che si possono scegliere: quelle attive sul sito piu' quelle
	   che hanno gia' un post nel gruppo. */
	$offerte = array();
	foreach ( (array) $attive as $codice ) {
		$codice = strtolower( trim( (string) $codice ) );
		if ( '' !== $codice ) {
			$offerte[ $codice ] = true;
		}
	}
	foreach ( array_keys( $gruppo ) as $codice ) {
		$codice = strtolower( trim( (string) $codice ) );
		if ( '' !== $codice ) {
			$offerte[ $codice ] = true;
		}
	}
	$codici = array_keys( $offerte );

	if ( count( $codici ) < 2 ) {
		echo '<p class="mee-lang-nota">' . esc_html__( 'To translate by hand you need at least a second language: add one in the Languages tab.', 'mee-lang' ) . '</p>';
		return;
	}

	$da = strtolower( trim( (string) mee_lang_parametro_get( 'da' ) ) );
	if ( '' === $da || ! isset( $offerte[ $da ] ) ) {
		$da = '' !== $sito && isset( $offerte[ $sito ] ) ? $sito : (string) $codici[0];
	}

	$a = strtolower( trim( (string) mee_lang_parametro_get( 'a' ) ) );
	if ( '' === $a || ! isset( $offerte[ $a ] ) || $a === $da ) {
		$a = '';
		foreach ( $codici as $codice ) {
			if ( $codice !== $da ) {
				$a = (string) $codice;
				break;
			}
		}
	}

	$sorgente_id = isset( $gruppo[ $da ] ) ? (int) $gruppo[ $da ] : ( $da === $sito ? $base : 0 );
	$copia_id    = isset( $gruppo[ $a ] ) ? (int) $gruppo[ $a ] : 0;
	$titolo      = isset( $post->post_title ) ? (string) $post->post_title : '';

	$esito = (string) mee_lang_parametro_get( 'esito' );
	if ( 'scritto' === $esito ) {
		echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Translation saved. Those sentences will no longer be touched by any provider.', 'mee-lang' ) . '</p></div>';
	} elseif ( 'niente' === $esito ) {
		echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'There was nothing to save: the fields were empty. The translation that was there has not been touched.', 'mee-lang' ) . '</p></div>';
	}
	?>
	<p class="mee-lang-ritorno">
		<a href="<?php echo esc_url( mee_lang_editor_url_lista( $a, $da ) ); ?>">&larr; <?php esc_html_e( 'Back to the list', 'mee-lang' ); ?></a>
	</p>

	<h2 class="mee-lang-titolo">
		<?php
		printf(
			/* translators: %s: il titolo del contenuto che si sta traducendo. */
			esc_html__( 'Translate: %s', 'mee-lang' ),
			esc_html( '' === $titolo ? __( '(no title)', 'mee-lang' ) : $titolo )
		);
		?>
	</h2>

	<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="mee-lang-stanza-scelte">
		<input type="hidden" name="page" value="<?php echo esc_attr( function_exists( 'mee_lang_slug_pannello' ) ? mee_lang_slug_pannello() : 'mee-lang' ); ?>" />
		<input type="hidden" name="scheda" value="traduci" />
		<input type="hidden" name="modifica" value="<?php echo (int) $base; ?>" />
		<label for="mee-lang-stanza-da"><?php esc_html_e( 'From', 'mee-lang' ); ?></label>
		<select name="da" id="mee-lang-stanza-da" class="mee-lang-select">
			<?php foreach ( $codici as $codice ) : ?>
				<option value="<?php echo esc_attr( $codice ); ?>" <?php selected( $codice, $da ); ?>><?php echo esc_html( mee_lang_nome_tradotto( $codice ) ); ?></option>
			<?php endforeach; ?>
		</select>
		<label for="mee-lang-stanza-a"><?php esc_html_e( 'To', 'mee-lang' ); ?></label>
		<select name="a" id="mee-lang-stanza-a" class="mee-lang-select">
			<?php foreach ( $codici as $codice ) : ?>
				<option value="<?php echo esc_attr( $codice ); ?>" <?php selected( $codice, $a ); ?>><?php echo esc_html( mee_lang_nome_tradotto( $codice ) ); ?></option>
			<?php endforeach; ?>
		</select>
		<button type="submit" class="button mee-lang-bottone"><?php esc_html_e( 'Switch', 'mee-lang' ); ?></button>
	</form>

	<?php if ( $copia_id <= 0 ) : ?>
		<p class="mee-lang-nota">
			<?php
			printf(
				/* translators: %s: il nome della lingua di arrivo. */
				esc_html__( 'In %s this content does not exist yet. Create the copy: then write it here.', 'mee-lang' ),
				esc_html( mee_lang_nome_tradotto( $a ) )
			);
			?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="mee_lang_traduci_copia" />
			<input type="hidden" name="mee_lang_azione" value="uno" />
			<input type="hidden" name="mee_lang_post" value="<?php echo (int) $sorgente_id; ?>" />
			<input type="hidden" name="mee_lang_lingua" value="<?php echo esc_attr( $a ); ?>" />
			<input type="hidden" name="mee_lang_tipo" value="<?php echo esc_attr( mee_lang_tipo_contenuto_valido( $post->post_type ) ); ?>" />
			<input type="hidden" name="mee_lang_da" value="<?php echo esc_attr( $da ); ?>" />
			<?php wp_nonce_field( 'mee_lang_traduci_copia' ); ?>
			<button type="submit" class="button button-primary mee-lang-bottone mee-lang-bottone-grande">
				<?php esc_html_e( 'Create the copy and write it here', 'mee-lang' ); ?>
			</button>
		</form>
		<?php
		return;
	endif;

	$blocchi = mee_lang_editor_blocchi( $sorgente_id );
	if ( empty( $blocchi ) ) {
		echo '<p class="mee-lang-nota">' . esc_html__( 'This content has no text to translate.', 'mee-lang' ) . '</p>';
		return;
	}
	?>

	<p class="mee-lang-stanza-bottoni">
		<button type="button" class="button mee-lang-bottone" id="mee-lang-affianca" aria-pressed="false">
			<?php esc_html_e( 'Side by side columns', 'mee-lang' ); ?>
		</button>
		<span class="mee-lang-nota"><?php esc_html_e( 'Stacked is easier to follow; side by side shows everything at once. You choose: the choice stays.', 'mee-lang' ); ?></span>
	</p>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mee-lang-stanza" id="mee-lang-stanza">
		<input type="hidden" name="action" value="mee_lang_editor_salva" />
		<input type="hidden" name="mee_lang_base" value="<?php echo (int) $base; ?>" />
		<input type="hidden" name="mee_lang_da" value="<?php echo esc_attr( $da ); ?>" />
		<input type="hidden" name="mee_lang_a" value="<?php echo esc_attr( $a ); ?>" />
		<?php wp_nonce_field( 'mee_lang_editor' ); ?>

		<?php /* [9/10/2026] La griglia della stanza: i blocchi da una parte, il
		contesto visivo (le foto della pagina) dall'altra. Il contesto lo
		disegna contesto.php e ha il suo bottone per nasconderlo, cosi' chi
		scrive si allarga la finestra quando le foto danno fastidio. */ ?>
		<div class="mee-lang-stanza-corpo">
			<div class="mee-lang-stanza-blocchi">
			<?php foreach ( $blocchi as $blocco ) : ?>
				<?php
				$chiave   = (string) ( $blocco['chiave'] ?? '' );
				$sorgente = (string) ( $blocco['sorgente'] ?? '' );
				$tradotto = mee_lang_editor_tradotto( $copia_id, $blocco );

				/* Il motore della lingua sospetta: dice, senza mai bloccare
				   niente, se il campo e' ancora uguale all'originale o se
				   dentro c'e' ancora la lingua di partenza. Un avviso, non un
				   divieto: il traduttore puo' avere ragione lui. */
				$avviso = function_exists( 'mee_lang_sospetto_esito' )
					? mee_lang_sospetto_esito( $tradotto, $sorgente, $da, $a )
					: array( 'stato' => 'ok', 'messaggio' => '' );
				?>
				<div class="mee-lang-blocco" data-mee-lang-blocco="<?php echo esc_attr( $chiave ); ?>">
					<p class="mee-lang-blocco-etichetta"><?php echo esc_html( (string) ( $blocco['etichetta'] ?? '' ) ); ?></p>
					<div class="mee-lang-blocco-colonne">
						<div class="mee-lang-blocco-sorgente">
							<p class="mee-lang-blocco-lingua"><?php echo esc_html( mee_lang_nome_tradotto( $da ) ); ?></p>
							<div class="mee-lang-blocco-testo"><?php echo esc_html( $sorgente ); ?></div>
						</div>
						<div class="mee-lang-blocco-copia">
							<label class="mee-lang-blocco-lingua" for="mee-lang-blocco-<?php echo esc_attr( $chiave ); ?>"><?php echo esc_html( mee_lang_nome_tradotto( $a ) ); ?></label>
							<textarea id="mee-lang-blocco-<?php echo esc_attr( $chiave ); ?>" name="mee_lang_blocco[<?php echo esc_attr( $chiave ); ?>]" rows="4" class="mee-lang-blocco-campo"><?php echo esc_textarea( $tradotto ); ?></textarea>
							<?php if ( 'ok' !== $avviso['stato'] && '' !== (string) $avviso['messaggio'] ) : ?>
								<p class="mee-lang-avviso-blocco mee-lang-avviso-<?php echo esc_attr( (string) $avviso['stato'] ); ?>">
									<?php echo esc_html( (string) $avviso['messaggio'] ); ?>
								</p>
							<?php endif; ?>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
			</div>

			<?php
			/* Il contesto visivo. La funzione esiste solo se contesto.php e'
			   arrivato: senza, la griglia resta a una colonna e non si vede
			   nessun buco. */
			if ( function_exists( 'mee_lang_contesto_html' ) ) {
				echo mee_lang_contesto_html( $sorgente_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- l'escaping lo fa la funzione, campo per campo
			}
			?>
		</div>

		<p class="mee-lang-stanza-salva">
			<button type="submit" class="button button-primary mee-lang-bottone mee-lang-bottone-grande">
				<?php esc_html_e( 'Save the translation', 'mee-lang' ); ?>
			</button>
			<span class="mee-lang-nota"><?php esc_html_e( 'An empty field does not delete anything: the sentence that was there stays.', 'mee-lang' ); ?></span>
		</p>
	</form>
	<?php
}
}
