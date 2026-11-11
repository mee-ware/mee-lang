<?php
/**
 * L'IMPORT VA AVANTI DA SOLO, ANCHE A BROWSER CHIUSO.
 *
 * [11/11/2026] Ordine del titolare: «l'import deve essere completato: e'
 * automatico, deve continuare. Io non e' che posso stare sulla pagina con un
 * pezzettino». Prima l'import avanzava solo perche' il browser chiamava i
 * blocchi: chiudendo la pagina si fermava a meta', e restava un sito mezzo
 * importato, che e' peggio di un sito non importato.
 *
 * Adesso i blocchi li consuma il cron di WordPress: un evento singolo ogni
 * cinque secondi, uno solo in coda alla volta. Il cron importa soltanto (crea
 * le copie e porta dentro i testi gia' tradotti): non chiama i fornitori di
 * traduzione, cosi' non consuma token mentre nessuno guarda.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Un blocco di import, eseguito dal cron.
 */
function mee_lang_import_background_pezzo() {
	if ( ! function_exists( 'mee_lang_import_in_corso' ) || ! function_exists( 'mee_lang_import_un_pezzo' ) ) {
		return;
	}

	$lavoro = mee_lang_import_in_corso();
	if ( ! $lavoro ) {
		return;
	}

	$id = isset( $lavoro['id'] ) ? (string) $lavoro['id'] : '';
	if ( '' === $id ) {
		return;
	}

	mee_lang_import_un_pezzo( $id, 20 );

	/* Se non ha finito, si riprogramma: uno alla volta, mai due in coda. */
	if ( mee_lang_import_in_corso() && ! wp_next_scheduled( 'mee_lang_import_background_pezzo' ) ) {
		wp_schedule_single_event( time() + 5, 'mee_lang_import_background_pezzo' );
	}
}

/**
 * Se c'e' un import a meta', assicura che il prossimo blocco sia in programma.
 *
 * Sta su 'init' e non fa niente quando la richiesta arriva dal browser o da
 * AJAX: il lavoro sporco e' del cron.
 */
function mee_lang_import_background_avvia() {
	if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
		return;
	}
	if ( ! function_exists( 'mee_lang_import_in_corso' ) || ! mee_lang_import_in_corso() ) {
		return;
	}
	if ( wp_next_scheduled( 'mee_lang_import_background_pezzo' ) ) {
		return;
	}
	wp_schedule_single_event( time() + 5, 'mee_lang_import_background_pezzo' );
}

add_action( 'mee_lang_import_background_pezzo', 'mee_lang_import_background_pezzo' );
add_action( 'init', 'mee_lang_import_background_avvia' );
