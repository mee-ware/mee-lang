<?php
/**
 * Il doppio delle funzioni di relazioni.php, per la prova del pannello.
 *
 * Questa prova (tests/pannello.test.php) gira in PHP puro, senza WordPress: non
 * puo' caricare relazioni.php vero, che dentro ha i meta dei post e
 * wp_update_post. Qui c'e' la stessa faccia delle funzioni, con dentro i dati
 * finti che la prova decide.
 *
 * Le funzioni nuove di questo giro (mee_lang_stato_gruppo,
 * mee_lang_da_aggiornare, mee_lang_aggiorna_struttura, mee_lang_rifai_copia,
 * mee_lang_quante_da_aggiornare) le sta scrivendo lo scrittore A in
 * relazioni.php: qui si legge la STESSA firma fissata nel compito, cosi' il
 * pannello si prova per davvero mentre A lavora.
 *
 * Dati finti: Pagina Base (100) in italiano, Sorella vecchia (100 => de 201) e
 * Sorella a posto (200 => de 200): la prima pagina del gruppo e' quella che
 * l'originale ha cambiato dopo, la seconda e' a posto.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * I dati finti: Pagina Base (100) in italiano, Sorella a posto (200) e Sorella
 * vecchia (201) in tedesco. Si azzerano qui, cosi' la prova parte sempre dallo
 * stesso mondo.
 * ---------------------------------------------------------------------- */

$GLOBALS['__stati_finti']  = array(
	100 => array(
		'it' => array( 'id' => 100, 'stato' => 'base' ),
		'de' => array( 'id' => 201, 'stato' => 'da_aggiornare' ),
	),
	200 => array(
		'it' => array( 'id' => 100, 'stato' => 'base' ),
		'de' => array( 'id' => 200, 'stato' => 'ok' ),
	),
	201 => array(
		'it' => array( 'id' => 100, 'stato' => 'base' ),
		'de' => array( 'id' => 201, 'stato' => 'ok' ),
	),
);
$GLOBALS['__copie_vecchie'] = array( 'de' );
$GLOBALS['__testo_copia']   = array( 200 => 'testo scritto a mano', 201 => 'testo scritto a mano' );

/**
 * La faccia delle funzioni, con dentro i dati finti.
 *
 * Le definizioni sono protette col function_exists(): se un giorno
 * relazioni.php vero (o le funzioni nuove dello scrittore A) fosse gia'
 * caricato, questo file non lo sovrascrive e non si prende un errore fatale per
 * una funzione definita due volte. Finche' invece si carica lui, i dati finti
 * comandano e la prova resta la stessa prima e dopo che A atterra.
 */
if ( ! function_exists( 'mee_lang_gruppo' ) ) {

	/**
	 * Il gruppo di traduzione di un post: lingua => ID.
	 */
	function mee_lang_gruppo( $post_id ) {
		$post_id = (int) $post_id;
		foreach ( (array) $GLOBALS['__gruppi_finti'] as $gruppo ) {
			foreach ( $gruppo as $id ) {
				if ( (int) $id === $post_id ) {
					return $gruppo;
				}
			}
		}
		return array( 'it' => $post_id );
	}

	/**
	 * Com'e' messa ogni lingua del gruppo di questo post: la stessa forma
	 * fissata nel compito (lingua => array( 'id' => int, 'stato' => ... )).
	 */
	function mee_lang_stato_gruppo( $post_id ) {
		$GLOBALS['__chiamate_doppio']['stato']++;
		$post_id = (int) $post_id;
		return isset( $GLOBALS['__stati_finti'][ $post_id ] ) ? $GLOBALS['__stati_finti'][ $post_id ] : array();
	}

	/**
	 * Questa copia e' vecchia? Nel doppio lo dice la voce del gruppo.
	 */
	function mee_lang_da_aggiornare( $copia_id ) {
		$copia_id = (int) $copia_id;
		foreach ( (array) $GLOBALS['__gruppi_finti'] as $gruppo ) {
			foreach ( $gruppo as $lingua => $id ) {
				if ( (int) $id === $copia_id && 0 === strpos( (string) $lingua, 'vecchia-' ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * L'aggiornamento sicuro: foto e impaginazione, MAI il testo tradotto.
	 * Qui non c'e' niente da copiare: si segna e basta.
	 */
	function mee_lang_aggiorna_struttura( $copia_id ) {
		$copia_id = (int) $copia_id;
		if ( $copia_id <= 0 || ! isset( $GLOBALS['__testo_copia'][ $copia_id ] ) ) {
			return false;
		}
		mee_lang_segna_aggiornata( $copia_id );
		return true;
	}

	/**
	 * "Rifai da capo": riscrive dalla lingua base. Nel doppio segna soltanto che
	 * la traduzione scritta a mano e' stata buttata via.
	 */
	function mee_lang_rifai_copia( $copia_id ) {
		$copia_id = (int) $copia_id;
		if ( $copia_id <= 0 || ! isset( $GLOBALS['__testo_copia'][ $copia_id ] ) ) {
			return false;
		}
		$GLOBALS['__testo_copia'][ $copia_id ] = 'DA CAPO';
		return mee_lang_aggiorna_struttura( $copia_id );
	}

	/**
	 * La data dell'originale al momento della copia. Il doppio non conta i
	 * secondi: conta che qualcuno la chieda davvero (e' la prova che "non e'
	 * piu' da aggiornare" dopo l'aggiornamento).
	 */
	function mee_lang_segna_aggiornata( $copia_id ) {
		unset( $copia_id );
		$GLOBALS['__chiamate_doppio']['impronta']++;
		return true;
	}

	/**
	 * Quante copie vecchie ci sono, lingua => numero. Una query sola, come
	 * chiede il compito: qui si legge solo la tabella dei finti.
	 */
	function mee_lang_quante_da_aggiornare() {
		$conteggio = array();
		foreach ( (array) $GLOBALS['__copie_vecchie'] as $lingua ) {
			$lingua = (string) $lingua;
			$conteggio[ $lingua ] = isset( $conteggio[ $lingua ] ) ? $conteggio[ $lingua ] + 1 : 1;
		}
		return $conteggio;
	}
}

/**
 * I gruppi si ricavano dagli stati, che sono in un posto solo: cosi' il doppio
 * non puo' raccontare due storie diverse sulla stessa pagina. Si richiama dopo
 * che la prova ha cambiato gli stati finti; con un argomento si puo' passare un
 * mondo di stati diverso (serve al caso "stato senza forma").
 */
function mee_lang_doppio_prepara( $stati = null ) {
	if ( is_array( $stati ) ) {
		$GLOBALS['__stati_finti'] = $stati;
	}
	$gruppi = array();
	foreach ( (array) $GLOBALS['__stati_finti'] as $id => $lingue ) {
		$gruppo = array();
		foreach ( (array) $lingue as $lingua => $dato ) {
			if ( is_array( $dato ) && isset( $dato['id'] ) ) {
				$gruppo[ (string) $lingua ] = (int) $dato['id'];
			}
		}
		if ( ! empty( $gruppo ) ) {
			$gruppi[] = $gruppo;
		}
	}
	$GLOBALS['__gruppi_finti'] = $gruppi;
}

/* I gruppi si ricavano dagli stati: si chiama subito, e la prova la richiama
   dopo aver cambiato gli stati finti. */
mee_lang_doppio_prepara();
