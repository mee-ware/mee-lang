<?php
/**
 * mee-lang - le bozze tradotte: rivederle e pubblicarle SENZA farlo a mano una per una.
 *
 * [28/10/2026] Ordine del titolare: dopo una traduzione di massa (500 pagine) non si
 * pubblica una pagina alla volta. REGOLA DURA che resta: mee-lang NON pubblica MAI niente
 * da solo. Qui dentro c'e' l'UNICO punto del plugin che porta una copia da bozza a
 * pubblicata (mee_lang_bozze_pubblica) e ci si arriva solo da un gesto esplicito
 * dell'utente:
 *  - un clic su un bottone con conferma (nonce + current_user_can),
 *  - oppure la scelta fatta dall'utente stesso nelle Impostazioni
 *    («Pubblicala subito»): in quel caso la decisione e' sua, salvata nell'opzione.
 * La prova tests/mai-pubblica-da-solo.test.php controlla che fuori da questo file non si
 * pubblichi niente, e che qui dentro ci siano il permesso e il gettone.
 *
 * Il giudizio «pulita» o «da guardare» riusa il motore di sospetto.php (e i blocchi
 * dell'editor): niente codice duplicato.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_post_mee_lang_bozze_pubblica', 'mee_lang_bozze_pubblica_azione' );
add_action( 'admin_post_mee_lang_bozze_scelte', 'mee_lang_bozze_scelte_azione' );
add_action( 'admin_post_mee_lang_bozze_avanti', 'mee_lang_bozze_avanti_azione' );
add_action( 'admin_post_mee_lang_rivedi_pagine', 'mee_lang_rivedi_pagine_azione' );

/**
 * Cosa succede quando una traduzione e' pronta: 'bozza' (di serie) o 'subito'.
 * Qualunque altro valore, anche vuoto o storto, vale 'bozza': nel dubbio non si pubblica.
 */
function mee_lang_quando_pronta() {
	return ( 'subito' === get_option( 'mee_lang_quando_pronta', 'bozza' ) ) ? 'subito' : 'bozza';
}

/**
 * [11/11/2026] LE LINGUE CHE SI VOGLIONO RIVEDERE PRIMA DI PUBBLICARE.
 *
 * Ordine del titolare: «uno che non conosce la lingua non puo' giudicarla: metto
 * in revisione l'italiano e l'olandese, che so leggere, e lascio andare il
 * tedesco». Le lingue in questo elenco restano in bozza anche quando la scelta
 * generale e' «pubblica subito».
 *
 * @return string[] Codici delle lingue da rivedere (vuoto = nessuna).
 */
function mee_lang_lingue_da_rivedere() {
	$salvate = get_option( 'mee_lang_lingue_da_rivedere', array() );
	if ( ! is_array( $salvate ) ) {
		return array();
	}
	$pulite = array();
	foreach ( $salvate as $codice ) {
		$codice = strtolower( trim( (string) $codice ) );
		if ( '' !== $codice ) {
			$pulite[] = $codice;
		}
	}
	return array_values( array_unique( $pulite ) );
}

/**
 * [11/11/2026] Le lingue in cui si vuole rivedere TUTTO, anche quello che e'
 * stato scritto a mano: le traduzioni automatiche di quelle lingue restano in
 * bozza come le altre.
 *
 * @return string[]
 */
function mee_lang_lingue_rivedi_tutto() {
	$salvate = get_option( 'mee_lang_lingue_rivedi_tutto', array() );
	if ( ! is_array( $salvate ) ) {
		return array();
	}
	$pulite = array();
	foreach ( $salvate as $codice ) {
		$codice = strtolower( trim( (string) $codice ) );
		if ( '' !== $codice ) {
			$pulite[] = $codice;
		}
	}
	return array_values( array_unique( $pulite ) );
}

/**
 * Questa lingua va rivista prima di andare online?
 *
 * @param string $lingua Codice della lingua della copia.
 * @return bool
 */
function mee_lang_lingua_da_rivedere( $lingua ) {
	return in_array( strtolower( trim( (string) $lingua ) ), mee_lang_lingue_da_rivedere(), true );
}

/**
 * I tipi di contenuto in cui cercare le bozze tradotte.
 */
function mee_lang_bozze_tipi() {
	return function_exists( 'mee_lang_tipi_contenuto' ) ? array_keys( mee_lang_tipi_contenuto() ) : array( 'page', 'post' );
}

/**
 * Questo post e' una COPIA tradotta (ha una lingua e non e' quella del sito)?
 */
function mee_lang_bozze_e_una_copia( $post_id ) {
	$lingua = function_exists( 'mee_lang_lingua_del_post' ) ? mee_lang_lingua_del_post( $post_id ) : '';
	$sito   = function_exists( 'mee_lang_lingua_del_sito' ) ? mee_lang_lingua_del_sito() : '';
	return '' !== $lingua && $lingua !== $sito;
}

/**
 * L'UNICO punto in cui mee-lang porta una copia da bozza a pubblicata.
 *
 * Chi la chiama l'ha fatto per un gesto dell'utente (clic con gettone, o la scelta
 * «Pubblicala subito» fatta da lui nelle Impostazioni). Per sicurezza controlla da
 * se': la pagina deve essere una copia tradotta ancora in bozza e l'utente deve poter
 * modificarla e pubblicarla. Fuori da un utente (cron, WP-CLI senza utente) non pubblica.
 *
 * @param int $post_id La copia da pubblicare.
 * @return bool true se adesso e' pubblicata.
 */
function mee_lang_bozze_pubblica( $post_id ) {
	$post_id = (int) $post_id;
	if ( $post_id <= 0 ) {
		return false;
	}
	$post = get_post( $post_id );
	if ( ! is_object( $post ) || 'draft' !== $post->post_status || ! mee_lang_bozze_e_una_copia( $post_id ) ) {
		return false;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) || ! current_user_can( 'publish_post', $post_id ) ) {
		return false;
	}
	$esito = wp_update_post( array( 'ID' => $post_id, 'post_status' => 'publish' ), true );
	return ! is_wp_error( $esito ) && (int) $esito > 0;
}

/**
 * Chiamata dalla coda subito dopo aver tradotto una copia. Pubblica SOLO se l'utente ha
 * scelto «Pubblicala subito» nelle Impostazioni: e' una sua decisione esplicita, salvata
 * nell'opzione. Di serie la copia resta in bozza.
 */
function mee_lang_bozze_dopo_traduzione( $copia_id ) {
	/* [11/11/2026] La lingua di questa copia puo' essere nell'elenco di quelle
	   da rivedere: in quel caso resta in bozza anche se la scelta generale e'
	   «pubblica subito». */
	$lingua = function_exists( 'get_post_meta' ) ? (string) get_post_meta( (int) $copia_id, 'mee_lang', true ) : '';
	if ( '' !== $lingua && function_exists( 'mee_lang_lingua_da_rivedere' ) && mee_lang_lingua_da_rivedere( $lingua ) ) {
		return false;
	}
	if ( 'subito' !== mee_lang_quando_pronta() ) {
		return false;
	}
	return mee_lang_bozze_pubblica( $copia_id );
}

/**
 * Il giudizio su una copia, dato l'elenco dei suoi blocchi.
 *
 * 'da_guardare' se ALMENO un blocco con parole e' vuoto (manca), oppure ancora uguale
 * all'originale, oppure sembra ancora scritto nella lingua di partenza (motore di
 * sospetto.php). Altrimenti 'pulita'. E' un giudizio per scegliere cosa rileggere, non
 * un blocco: l'utente decide sempre lui.
 *
 * @param array  $coppie Elenco di array( 'sorgente' => ..., 'tradotto' => ... ).
 * @param string $da     Lingua di partenza.
 * @param string $a      Lingua di arrivo.
 * @return string 'pulita' oppure 'da_guardare'.
 */
function mee_lang_bozze_giudica( $coppie, $da, $a ) {
	foreach ( (array) $coppie as $coppia ) {
		$sorgente = isset( $coppia['sorgente'] ) ? (string) $coppia['sorgente'] : '';
		$tradotto = isset( $coppia['tradotto'] ) ? (string) $coppia['tradotto'] : '';
		/* Un blocco senza lettere (un numero, un simbolo) e' uguale in ogni lingua. */
		if ( function_exists( 'mee_lang_ha_lettere' ) && ! mee_lang_ha_lettere( $sorgente ) ) {
			continue;
		}
		if ( '' === trim( wp_strip_all_tags( $tradotto ) ) ) {
			return 'da_guardare';
		}
		if ( function_exists( 'mee_lang_sospetto_esito' ) ) {
			$esito = mee_lang_sospetto_esito( $tradotto, $sorgente, $da, $a );
			if ( in_array( $esito['stato'], array( 'uguale', 'altra_lingua' ), true ) ) {
				return 'da_guardare';
			}
		}
	}
	return 'pulita';
}

/**
 * Il giudizio su una copia vera: legge i blocchi dell'originale e quelli della copia
 * con le stesse funzioni della stanza di traduzione (editor.php).
 */
function mee_lang_bozze_stato_copia( $copia_id, $a ) {
	if ( ! function_exists( 'mee_lang_editor_blocchi' ) || ! function_exists( 'mee_lang_editor_tradotto' ) ) {
		return 'da_guardare';
	}
	$base_id = function_exists( 'mee_lang_base_id' ) ? (int) mee_lang_base_id( $copia_id ) : 0;
	if ( $base_id <= 0 || $base_id === (int) $copia_id ) {
		return 'da_guardare';
	}
	$da = function_exists( 'mee_lang_lingua_del_post' ) ? mee_lang_lingua_del_post( $base_id ) : '';
	if ( '' === $da && function_exists( 'mee_lang_lingua_del_sito' ) ) {
		$da = mee_lang_lingua_del_sito();
	}
	$coppie = array();
	foreach ( mee_lang_editor_blocchi( $base_id ) as $blocco ) {
		$coppie[] = array(
			'sorgente' => (string) ( $blocco['sorgente'] ?? '' ),
			'tradotto' => mee_lang_editor_tradotto( $copia_id, $blocco ),
		);
	}
	return mee_lang_bozze_giudica( $coppie, $da, $a );
}

/**
 * Le bozze tradotte di una lingua, in ordine di ID: elenco di array( 'id', 'stato' ).
 * Con $con_stato falso lo stato non si calcola (serve solo l'elenco degli ID).
 * Si legge solo dove serve (scheda Traduci, azioni): mai a ogni caricamento.
 */
function mee_lang_bozze_elenco( $lingua, $con_stato = true ) {
	$lingua = strtolower( trim( (string) $lingua ) );
	if ( '' === $lingua ) {
		return array();
	}
	$ids = get_posts(
		array(
			'post_type'      => mee_lang_bozze_tipi(),
			'post_status'    => 'draft',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'no_found_rows'  => true,
			/* Il filtro di elenchi.php (una sola lingua nelle liste) qui non serve: si cercano
			   proprio le copie di una lingua precisa. */
			'mee_lang_senza_filtro' => true,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- meta_query is the feature itself
			'meta_query'     => array(
				array(
					'key'   => 'mee_lang',
					'value' => $lingua,
				),
			),
		)
	);
	$elenco = array();
	foreach ( (array) $ids as $id ) {
		$elenco[] = array(
			'id'    => (int) $id,
			'stato' => $con_stato ? mee_lang_bozze_stato_copia( (int) $id, $lingua ) : 'da_guardare',
		);
	}
	return $elenco;
}

/**
 * Quante bozze 'pulita' e quante 'da_guardare' in un elenco.
 */
function mee_lang_bozze_conta( $elenco ) {
	$conto = array( 'pulita' => 0, 'da_guardare' => 0 );
	foreach ( (array) $elenco as $voce ) {
		if ( isset( $conto[ $voce['stato'] ] ) ) {
			$conto[ $voce['stato'] ]++;
		}
	}
	return $conto;
}

/**
 * La sezione «Le bozze da rivedere» della scheda Traduci: una riga per lingua con i
 * numeri, i due bottoni di pubblicazione (ognuno con la sua conferma) e «10 a caso».
 */
function mee_lang_bozze_vista() {
	$sito = function_exists( 'mee_lang_sito' ) ? mee_lang_sito() : '';
	$righe = array();
	foreach ( mee_lang_lingue_attive() as $codice ) {
		if ( $codice === $sito ) {
			continue;
		}
		$elenco = mee_lang_bozze_elenco( $codice );
		if ( empty( $elenco ) ) {
			continue;
		}
		$righe[ $codice ] = $elenco;
	}
	if ( empty( $righe ) ) {
		return;
	}
	$indirizzo = admin_url( 'admin-post.php' );
	$caso      = mee_lang_normalizza_codice( mee_lang_parametro_get( 'mee_lang_caso' ) );
	?>
	<h2 class="mee-lang-titolo" id="mee-lang-bozze"><?php esc_html_e( 'Drafts to review', 'mee-lang' ); ?></h2>
	<p class="mee-lang-nota"><?php esc_html_e( 'Translations start as drafts: nothing goes live until you decide. Imported pages keep the status they had in the old plugin. Clean means I found nothing missing or still in the source language; the ones to review are for you to read again.', 'mee-lang' ); ?></p>
	<?php foreach ( $righe as $codice => $elenco ) : ?>
		<?php
		$conto  = mee_lang_bozze_conta( $elenco );
		$nome   = mee_lang_nome_tradotto( $codice );
		$tutte  = count( $elenco );
		$pulite = $conto['pulita'];
		?>
		<div class="mee-lang-bozze-lingua" data-mee-lang-bozze="<?php echo esc_attr( $codice ); ?>">
			<p>
				<strong><?php echo esc_html( $nome ); ?></strong>:
				<span data-mee-lang-bozze-totale="<?php echo (int) $tutte; ?>"><?php
				echo esc_html( sprintf(
					/* translators: %d: numero di bozze tradotte. */
					_n( '%d translated draft', '%d translated drafts', $tutte, 'mee-lang' ),
					$tutte
				) );
				?></span>,
				<span data-mee-lang-bozze-pulite="<?php echo (int) $pulite; ?>"><?php
				echo esc_html( sprintf(
					/* translators: %d: bozze senza problemi trovati. */
					_n( '%d clean', '%d clean', $pulite, 'mee-lang' ),
					$pulite
				) );
				?></span>,
				<span data-mee-lang-bozze-guardare="<?php echo (int) $conto['da_guardare']; ?>"><?php
				echo esc_html( sprintf(
					/* translators: %d: bozze da rileggere. */
					_n( '%d to review', '%d to review', $conto['da_guardare'], 'mee-lang' ),
					$conto['da_guardare']
				) );
				?></span>
			</p>
			<div class="mee-lang-bozze-bottoni">
				<?php foreach ( array( 'pulite' => $pulite, 'tutte' => $tutte ) as $quali => $quante ) : ?>
					<?php
					if ( $quante <= 0 ) {
						continue;
					}
					$conferma = sprintf(
						/* translators: 1: quante pagine, 2: nome della lingua. */
						_n( 'You are about to publish %1$d draft in %2$s. It goes live for everyone right away. Continue?', 'You are about to publish %1$d drafts in %2$s. They go live for everyone right away. Continue?', $quante, 'mee-lang' ),
						$quante,
						$nome
					);
					$testo = ( 'pulite' === $quali )
						/* translators: %d: quante bozze pulite. */
						? sprintf( __( 'Publish all the clean drafts (%d)', 'mee-lang' ), $quante )
						/* translators: %d: quante bozze in tutto. */
						: sprintf( __( 'Publish all the drafts (%d)', 'mee-lang' ), $quante );
					?>
					<form method="post" action="<?php echo esc_url( $indirizzo ); ?>" class="mee-lang-inline">
						<input type="hidden" name="action" value="mee_lang_bozze_pubblica" />
						<input type="hidden" name="mee_lang_lingua" value="<?php echo esc_attr( $codice ); ?>" />
						<input type="hidden" name="mee_lang_quali" value="<?php echo esc_attr( $quali ); ?>" />
						<input type="hidden" name="mee_lang_attese" value="<?php echo (int) $quante; ?>" />
						<?php wp_nonce_field( 'mee_lang_bozze_pubblica' ); ?>
						<button type="submit" class="button mee-lang-bottone<?php echo ( 'pulite' === $quali ) ? ' button-primary' : ''; ?>"
							data-mee-lang-bozze-pubblica="<?php echo esc_attr( $quali ); ?>"
							data-mee-lang-conferma="<?php echo esc_attr( $conferma ); ?>"><?php echo esc_html( $testo ); ?></button>
					</form>
				<?php endforeach; ?>
				<a class="button mee-lang-bottone" data-mee-lang-bozze-caso="<?php echo esc_attr( $codice ); ?>"
					href="<?php echo esc_url( add_query_arg( array( 'page' => mee_lang_slug_pannello(), 'scheda' => 'traduci', 'a' => $codice, 'mee_lang_caso' => $codice ), admin_url( 'admin.php' ) ) . '#mee-lang-bozze' ); ?>"><?php esc_html_e( 'Show me 10 at random', 'mee-lang' ); ?></a>
			</div>
			<?php if ( $caso === $codice ) : ?>
				<?php
				$a_caso = $elenco;
				shuffle( $a_caso );
				$a_caso = array_slice( $a_caso, 0, 10 );
				?>
				<ol class="mee-lang-bozze-caso" data-mee-lang-bozze-caso-elenco="<?php echo esc_attr( $codice ); ?>">
					<?php foreach ( $a_caso as $voce ) : ?>
						<?php $titolo = get_the_title( $voce['id'] ); ?>
						<li>
							<a href="<?php echo esc_url( get_edit_post_link( $voce['id'], 'raw' ) ); ?>"><?php echo esc_html( '' === $titolo ? __( '(no title)', 'mee-lang' ) : $titolo ); ?></a>
							<?php echo ( 'pulita' === $voce['stato'] ) ? '' : '<span class="mee-lang-pill mee-lang-pill-aggiornare">' . esc_html__( 'to review', 'mee-lang' ) . '</span>'; ?>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
	<?php
}

/**
 * «Pubblica tutte le bozze pulite» e «Pubblica tutte le bozze»: partono SOLO da un clic
 * con conferma. Il numero confermato dall'utente deve combaciare con quello di adesso:
 * se nel frattempo le bozze sono cambiate, non si pubblica niente e si chiede di ricontrollare.
 */
function mee_lang_bozze_pubblica_azione() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to make this change.', 'mee-lang' ), 403 );
	}
	check_admin_referer( 'mee_lang_bozze_pubblica' );

	$lingua = mee_lang_lingua_valida( isset( $_POST['mee_lang_lingua'] ) ? sanitize_text_field( wp_unslash( $_POST['mee_lang_lingua'] ) ) : '' );
	$quali  = ( isset( $_POST['mee_lang_quali'] ) && 'pulite' === sanitize_text_field( wp_unslash( $_POST['mee_lang_quali'] ) ) ) ? 'pulite' : 'tutte';
	$attese = isset( $_POST['mee_lang_attese'] ) ? (int) $_POST['mee_lang_attese'] : 0;

	if ( '' === $lingua || $lingua === mee_lang_sito() ) {
		mee_lang_torna_al_pannello( 'traduci', 'bozze_niente', array( 'a' => $lingua ) );
	}

	$da_fare = array();
	foreach ( mee_lang_bozze_elenco( $lingua ) as $voce ) {
		if ( 'tutte' === $quali || 'pulita' === $voce['stato'] ) {
			$da_fare[] = $voce['id'];
		}
	}
	if ( count( $da_fare ) !== $attese ) {
		mee_lang_torna_al_pannello( 'traduci', 'bozze_cambiate', array( 'a' => $lingua ) );
	}

	$fatte = 0;
	foreach ( $da_fare as $id ) {
		if ( mee_lang_bozze_pubblica( $id ) ) {
			$fatte++;
		}
	}
	mee_lang_torna_al_pannello( 'traduci', $fatte > 0 ? 'bozze_pubblicate' : 'bozze_niente', array( 'a' => $lingua, 'mee_lang_quante' => $fatte ) );
}

/**
 * Il tasto dell'editor sta su una copia tradotta ancora in bozza?
 */
function mee_lang_bozze_da_rivedere( $post_id ) {
	$post_id = (int) $post_id;
	if ( $post_id <= 0 ) {
		return false;
	}
	$post = get_post( $post_id );
	return is_object( $post ) && 'draft' === $post->post_status && mee_lang_bozze_e_una_copia( $post_id )
		&& current_user_can( 'edit_post', $post_id ) && current_user_can( 'publish_post', $post_id );
}

/**
 * L'indirizzo del tasto «Va bene, pubblica e passa alla prossima» (con il suo gettone).
 */
function mee_lang_bozze_indirizzo_avanti( $post_id ) {
	return wp_nonce_url(
		add_query_arg( array( 'action' => 'mee_lang_bozze_avanti', 'post' => (int) $post_id ), admin_url( 'admin-post.php' ) ),
		'mee_lang_bozze_avanti_' . (int) $post_id
	);
}

/**
 * Il tasto per la barra dell'editor: HTML pronto e gia' protetto, o stringa vuota.
 */
function mee_lang_bozze_bottone_avanti( $post_id ) {
	if ( ! mee_lang_bozze_da_rivedere( $post_id ) ) {
		return '';
	}
	return '<a class="button button-primary mee-lang-bozze-avanti" data-mee-lang-bozze-avanti="1" href="'
		. esc_url( mee_lang_bozze_indirizzo_avanti( $post_id ) ) . '">'
		. esc_html__( 'OK, publish and go to the next one', 'mee-lang' ) . '</a>';
}

/**
 * Lo stesso tasto per la voce del menu «Opzioni» dell'editor a blocchi (che copre la barra della lingua).
 * Testo e indirizzo identici al tasto della barra; array vuoto se non c'e' niente da rivedere.
 */
function mee_lang_bozze_voce_editor() {
	$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- sola lettura
	if ( $post_id <= 0 || ! mee_lang_bozze_da_rivedere( $post_id ) ) {
		return array();
	}
	return array(
		'testo' => __( 'OK, publish and go to the next one', 'mee-lang' ),
		/* wp_nonce_url() torna l'indirizzo con &amp;: va bene in un href, NON in window.location.href
		   del JavaScript (il clic apriva "...&amp;post=11" e non pubblicava niente). */
		'url'   => wp_specialchars_decode( mee_lang_bozze_indirizzo_avanti( $post_id ), ENT_QUOTES ),
	);
}

/**
 * Rilettura veloce: pubblica QUESTA pagina (gesto esplicito: clic con gettone) e apre
 * la bozza successiva della stessa lingua. Se non ce ne sono altre, torna alla scheda Traduci.
 */
function mee_lang_bozze_avanti_azione() {
	$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- il gettone si controlla subito sotto
	check_admin_referer( 'mee_lang_bozze_avanti_' . $post_id );
	if ( $post_id <= 0 || ! current_user_can( 'edit_post', $post_id ) ) {
		wp_die( esc_html__( 'You do not have permission to make this change.', 'mee-lang' ), 403 );
	}

	$lingua = mee_lang_lingua_del_post( $post_id );
	if ( ! mee_lang_bozze_pubblica( $post_id ) ) {
		mee_lang_torna_al_pannello( 'traduci', 'bozze_niente', array( 'a' => $lingua ) );
	}

	/* La successiva: la prima bozza della stessa lingua con ID piu' alto; se non c'e',
	   la prima rimasta. Si legge dopo aver pubblicato, quindi questa non c'e' piu'. */
	$ids = array_map( 'intval', wp_list_pluck( mee_lang_bozze_elenco( $lingua, false ), 'id' ) );
	$prossima = 0;
	foreach ( $ids as $id ) {
		if ( $id > $post_id ) {
			$prossima = $id;
			break;
		}
	}
	if ( $prossima <= 0 && ! empty( $ids ) ) {
		$prossima = $ids[0];
	}
	if ( $prossima > 0 ) {
		wp_safe_redirect( get_edit_post_link( $prossima, 'raw' ) );
		exit;
	}
	mee_lang_torna_al_pannello( 'traduci', 'bozze_finite', array( 'a' => $lingua ) );
}

/**
 * [11/11/2026] SCEGLIERE LE PAGINE UNA PER UNA.
 *
 * Ordine del titolare: «controlla le pagine, una per una». Si apre dalla scheda
 * Translate col pulsante «Check pages, one by one»: prima si sceglie la lingua,
 * poi si spuntano le pagine che si vogliono rivedere, e quelle tornano in bozza.
 */
function mee_lang_pagine_da_rivedere_vista() {
	$sito   = function_exists( 'mee_lang_lingua_del_sito' ) ? mee_lang_lingua_del_sito() : '';
	$attive = function_exists( 'mee_lang_lingue_attive' ) ? mee_lang_lingue_attive() : array();
	$lingua = isset( $_GET['lingua'] ) ? mee_lang_normalizza_codice( sanitize_key( wp_unslash( $_GET['lingua'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- sola lettura
	$indirizzo = admin_url( 'admin-post.php' );

	echo '<h2 class="mee-lang-titolo">' . esc_html__( 'Check pages, one by one', 'mee-lang' ) . '</h2>';

	/* Nessuna lingua scelta: si sceglie quale. */
	if ( '' === $lingua || ! in_array( $lingua, $attive, true ) ) {
		$altre = array_diff( $attive, array( $sito ) );
		if ( empty( $altre ) ) {
			echo '<p class="mee-lang-nota">' . esc_html__( 'There is only one language: there is nothing to review.', 'mee-lang' ) . '</p>';
			return;
		}
		echo '<p class="mee-lang-nota">' . esc_html__( 'Pick a language, then tick the pages you want to read again.', 'mee-lang' ) . '</p><ul>';
		foreach ( $altre as $codice ) {
			$nome = function_exists( 'mee_lang_nome_tradotto' ) ? mee_lang_nome_tradotto( $codice ) : strtoupper( $codice );
			$link = add_query_arg(
				array( 'page' => mee_lang_slug_pannello(), 'scheda' => 'traduci', 'controlla' => 1, 'lingua' => $codice ),
				admin_url( 'admin.php' )
			);
			echo '<li><a href="' . esc_url( $link ) . '">' . esc_html( $nome ) . '</a></li>';
		}
		echo '</ul>';
		return;
	}

	$nome_lingua = function_exists( 'mee_lang_nome_tradotto' ) ? mee_lang_nome_tradotto( $lingua ) : strtoupper( $lingua );
	$pagine = get_posts(
		array(
			'post_type'             => mee_lang_bozze_tipi(),
			'post_status'           => array( 'publish', 'draft', 'private', 'pending', 'future' ),
			'posts_per_page'        => 200,
			'orderby'               => 'title',
			'order'                 => 'ASC',
			'no_found_rows'         => true,
			'mee_lang_senza_filtro' => true,
			'fields'                => 'ids',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- meta_query is the feature itself
			'meta_query'            => array(
				array(
					'key'   => 'mee_lang',
					'value' => $lingua,
				),
			),
		)
	);

	printf(
		/* translators: %s: nome della lingua. */
		'<p class="mee-lang-nota">' . esc_html__( 'Pages in %s. Tick the ones you want to read again: they go back to draft until you publish them.', 'mee-lang' ) . '</p>',
		esc_html( $nome_lingua )
	);

	if ( empty( $pagine ) ) {
		echo '<p class="mee-lang-nota">' . esc_html__( 'There are no pages in this language.', 'mee-lang' ) . '</p>';
		return;
	}

	echo '<form method="post" action="' . esc_url( $indirizzo ) . '">';
	echo '<input type="hidden" name="action" value="mee_lang_rivedi_pagine" />';
	echo '<input type="hidden" name="mee_lang_lingua" value="' . esc_attr( $lingua ) . '" />';
	wp_nonce_field( 'mee_lang_rivedi_pagine' );

	echo '<ul class="mee-lang-elenco-pagine">';
	foreach ( $pagine as $id ) {
		$id_post = (int) $id;
		$stato   = get_post_status( $id_post );
		$titolo  = get_the_title( $id_post );
		if ( '' === trim( (string) $titolo ) ) {
			$titolo = '#' . $id_post;
		}
		$etichetta = ( 'publish' === $stato ) ? __( 'published', 'mee-lang' ) : __( 'draft', 'mee-lang' );
		echo '<li><label><input type="checkbox" name="mee_lang_pagine[]" value="' . esc_attr( (string) $id_post ) . '" /> '
			. esc_html( $titolo ) . ' <span class="mee-lang-nota">(' . esc_html( $etichetta ) . ')</span></label></li>';
	}
	echo '</ul>';
	if ( count( $pagine ) >= 200 ) {
		echo '<p class="mee-lang-nota">' . esc_html__( 'Showing the first 200 pages.', 'mee-lang' ) . '</p>';
	}

	submit_button( __( 'Mark the chosen pages as drafts to review', 'mee-lang' ), 'primary', 'submit', false );
	echo '</form>';
}

/**
 * Le pagine scelte tornano in bozza (e restano li' finche' non si pubblicano).
 */
function mee_lang_rivedi_pagine_azione() {
	check_admin_referer( 'mee_lang_rivedi_pagine' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You don\'t have permission to make this change.', 'mee-lang' ), 403 );
	}

	$scelte = isset( $_POST['mee_lang_pagine'] ) ? (array) wp_unslash( $_POST['mee_lang_pagine'] ) : array();
	$fatte  = 0;
	foreach ( $scelte as $id ) {
		$id_post = (int) $id;
		if ( $id_post <= 0 ) {
			continue;
		}
		$stato = get_post_status( $id_post );
		if ( 'draft' === $stato ) {
			continue;
		}
		/* Solo le pagine tradotte da mee-lang: le altre non si toccano. */
		if ( '' === (string) get_post_meta( $id_post, 'mee_lang', true ) ) {
			continue;
		}
		$esito = wp_update_post(
			array(
				'ID'          => $id_post,
				'post_status' => 'draft',
			),
			true
		);
		if ( ! is_wp_error( $esito ) ) {
			$fatte++;
		}
	}

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'   => mee_lang_slug_pannello(),
				'scheda' => 'traduci',
				'mee_lang_esito'  => 'bozze_rivedute',
				'mee_lang_quante' => $fatte,
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}

/**
 * Le tabelle delle bozze tradotte, una per lingua, con le caselle come nella tabella degli articoli di WordPress:
 * Review (apre la pagina), Publish e Delete (cestino) sulle pagine scelte. Si mostrano solo se l'utente spunta Show drafts.
 */
function mee_lang_bozze_tabelle() {
	$sito = function_exists( 'mee_lang_sito' ) ? mee_lang_sito() : '';
	foreach ( mee_lang_lingue_attive() as $codice ) {
		if ( $codice === $sito ) {
			continue;
		}
		$elenco = mee_lang_bozze_elenco( $codice );
		if ( empty( $elenco ) ) {
			continue;
		}
		?>
		<h3 class="mee-lang-titolo"><?php echo esc_html( mee_lang_nome_tradotto( $codice ) ); ?></h3>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mee-lang-bozze-modulo">
			<input type="hidden" name="action" value="mee_lang_bozze_scelte" />
			<input type="hidden" name="mee_lang_lingua" value="<?php echo esc_attr( $codice ); ?>" />
			<?php wp_nonce_field( 'mee_lang_bozze_scelte' ); ?>
			<table class="widefat striped mee-lang-bozze-elenco">
				<thead>
					<tr>
						<td class="check-column"><input type="checkbox" data-mee-lang-seleziona-tutte="1" aria-label="<?php esc_attr_e( 'Select all', 'mee-lang' ); ?>" /></td>
						<th><?php esc_html_e( 'Title', 'mee-lang' ); ?></th>
						<th><?php esc_html_e( 'Status', 'mee-lang' ); ?></th>
						<th><?php esc_html_e( 'Review', 'mee-lang' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $elenco as $voce ) : ?>
						<?php $titolo = get_the_title( $voce['id'] ); ?>
						<tr>
							<th scope="row" class="check-column"><input type="checkbox" name="mee_lang_ids[]" value="<?php echo (int) $voce['id']; ?>" /></th>
							<td><?php echo esc_html( '' === $titolo ? __( '(no title)', 'mee-lang' ) : $titolo ); ?></td>
							<td><strong><?php esc_html_e( 'Draft', 'mee-lang' ); ?></strong> <?php echo ( 'pulita' === $voce['stato'] ) ? '<span class="mee-lang-pill">' . esc_html__( 'clean', 'mee-lang' ) . '</span>' : '<span class="mee-lang-pill mee-lang-pill-aggiornare">' . esc_html__( 'to review', 'mee-lang' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- testi gia' escapati con esc_html__ ?></td>
							<td><a href="<?php echo esc_url( get_edit_post_link( $voce['id'], 'raw' ) ); ?>"><?php esc_html_e( 'Review', 'mee-lang' ); ?></a></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p>
				<button type="submit" name="mee_lang_operazione" value="pubblica" class="button button-primary mee-lang-bottone" data-mee-lang-conferma="<?php echo esc_attr__( 'Publish the selected drafts? They go live for everyone right away.', 'mee-lang' ); ?>"><?php esc_html_e( 'Publish selected', 'mee-lang' ); ?></button>
				<button type="submit" name="mee_lang_operazione" value="cestina" class="button mee-lang-bottone" data-mee-lang-conferma="<?php echo esc_attr__( 'Move the selected drafts to the Trash? You can restore them from the Trash.', 'mee-lang' ); ?>"><?php esc_html_e( 'Delete selected', 'mee-lang' ); ?></button>
			</p>
		</form>
		<?php
	}
}

/**
 * Publish / Delete sulle bozze scelte con le caselle. Delete = cestino (si ripristina), mai cancellazione definitiva.
 * Si agisce solo sulle copie che sono davvero bozze tradotte di quella lingua.
 */
function mee_lang_bozze_scelte_azione() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to make this change.', 'mee-lang' ), 403 );
	}
	check_admin_referer( 'mee_lang_bozze_scelte' );

	$lingua  = mee_lang_lingua_valida( isset( $_POST['mee_lang_lingua'] ) ? sanitize_text_field( wp_unslash( $_POST['mee_lang_lingua'] ) ) : '' );
	$cestina = isset( $_POST['mee_lang_operazione'] ) && 'cestina' === sanitize_text_field( wp_unslash( $_POST['mee_lang_operazione'] ) );
	$scelti  = isset( $_POST['mee_lang_ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['mee_lang_ids'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- ogni valore passa da absint
	if ( '' === $lingua || $lingua === mee_lang_sito() ) {
		mee_lang_torna_al_pannello( 'traduci', 'bozze_niente', array( 'a' => $lingua ) );
	}

	$ammessi = array();
	foreach ( mee_lang_bozze_elenco( $lingua ) as $voce ) {
		$ammessi[] = (int) $voce['id'];
	}
	$scelti = array_values( array_intersect( $scelti, $ammessi ) );
	if ( array() === $scelti ) {
		mee_lang_torna_al_pannello( 'traduci', 'bozze_niente', array( 'a' => $lingua ) );
	}

	$fatte = 0;
	foreach ( $scelti as $id ) {
		if ( $cestina ) {
			if ( current_user_can( 'delete_post', $id ) && mee_lang_elimina_traduzione( $id ) ) {
				$fatte++;
			}
		} elseif ( mee_lang_bozze_pubblica( $id ) ) {
			$fatte++;
		}
	}
	mee_lang_torna_al_pannello( 'traduci', $cestina ? 'bozze_cestinate' : ( $fatte > 0 ? 'bozze_pubblicate' : 'bozze_niente' ), array( 'a' => $lingua, 'mee_lang_quante' => $fatte ) );
}
