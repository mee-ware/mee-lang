<?php
/**
 * mee-lang - quanto costa una lingua: le copie che crea e quante lingue il sito regge.
 *
 * [15/11/2026] Misure fatte da Fable sulla copia di Breed (MariaDB, 5,2 milioni
 * di righe postmeta). Il calcolo AVVISA, non blocca mai, ed e' uguale per Free e Pro.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Millisecondi per creare UNA copia di un contenuto: 35 ms di media, misurato
   su Breed il 15/11/2026 (media di 124 copie). */
if ( ! defined( 'MEE_LANG_CAPACITA_MS_COPIA' ) ) {
	define( 'MEE_LANG_CAPACITA_MS_COPIA', 35 );
}

/* Millisecondi di filtro degli elenchi per OGNI contenuto pubblicato e per lingua
   gia' accesa (query NOT EXISTS): 0,002 ms, misurato da Fable il 15/11/2026 a
   100.016 copie. */
if ( ! defined( 'MEE_LANG_CAPACITA_MS_ELENCO' ) ) {
	define( 'MEE_LANG_CAPACITA_MS_ELENCO', 0.002 );
}

/* Millisecondi che possiamo spendere negli elenchi: scelta di prodotto, un quarto
   degli 0,8 s di TTFB buono indicati da web.dev/articles/ttfb. */
if ( ! defined( 'MEE_LANG_CAPACITA_TEMPO_ELENCO_MS' ) ) {
	define( 'MEE_LANG_CAPACITA_TEMPO_ELENCO_MS', 200 );
}

if ( ! function_exists( 'mee_lang_capacita' ) ) {
/**
 * Quante copie costa una lingua in piu' e quante lingue il sito regge.
 *
 * Non blocca niente: restituisce i numeri e il pannello avvisa il cliente.
 * Robusta nei test con WordPress finto: se un elenco manca, vale vuoto.
 */
function mee_lang_capacita( $lingue_in_piu = 1 ) {
	$tipi = function_exists( 'mee_lang_tipi_contenuto' ) ? mee_lang_tipi_contenuto() : array();

	$contenuti    = 0;
	$piu_numeroso = 0;
	foreach ( $tipi as $tipo => $dati ) {
		$conteggio = function_exists( 'wp_count_posts' ) ? wp_count_posts( $tipo ) : null;
		if ( ! is_object( $conteggio ) ) {
			continue;
		}
		$pubblicati = isset( $conteggio->publish ) ? (int) $conteggio->publish : 0;
		$bozze      = isset( $conteggio->draft ) ? (int) $conteggio->draft : 0;
		$privati    = isset( $conteggio->private ) ? (int) $conteggio->private : 0;
		$contenuti += $pubblicati + $bozze + $privati;
		if ( $pubblicati > $piu_numeroso ) {
			$piu_numeroso = $pubblicati;
		}
	}

	$accese = function_exists( 'mee_lang_elenco_archiviato' ) ? count( mee_lang_elenco_archiviato() ) : 0;

	$copie  = $contenuti * max( 1, (int) $lingue_in_piu );
	$minuti = round( $copie * MEE_LANG_CAPACITA_MS_COPIA / 60000, 1 );
	if ( $copie > 0 && $minuti < 0.1 ) {
		$minuti = 0.1;
	}

	$disponibili = function_exists( 'mee_lang_lingue_disponibili' ) ? mee_lang_lingue_disponibili() : array();
	$lingue_max  = max( 0, count( $disponibili ) - 1 - $accese );
	if ( $piu_numeroso > 0 ) {
		$per_elenco = (int) floor( MEE_LANG_CAPACITA_TEMPO_ELENCO_MS / ( MEE_LANG_CAPACITA_MS_ELENCO * $piu_numeroso ) ) - 1 - $accese;
		$lingue_max = min( $lingue_max, max( 0, $per_elenco ) );
	}

	return array(
		'contenuti'    => $contenuti,
		'piu_numeroso' => $piu_numeroso,
		'accese'       => $accese,
		'copie'        => $copie,
		'minuti'       => $minuti,
		'lingue_max'   => $lingue_max,
	);
}
}
