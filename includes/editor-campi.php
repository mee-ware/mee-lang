<?php
/**
 * I campi di traduzione DENTRO la tela dell'editor di WordPress.
 *
 * [9/11/2026] Ordine del titolare: «rimetti il plugin come era il 1 novembre:
 * solo due finestre una sotto l'altra nell'editor». Questo codice e' RIPRESO
 * PAROLA PER PAROLA da includes/admin-colonne.php del commit a006e02 (1/11):
 * non e' riscritto, e' riportato. Le due finestre sono: il testo originale
 * sopra, il campo per l'italiano sotto, dentro l'editor.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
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
