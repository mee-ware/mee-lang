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
 * - i blocchi lunghi si seguono meglio impilati (sopra sorgente, sotto copia),
 *   per questo la stanza lavora impilata;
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
	$base   = function_exists( 'mee_lang_base_id' ) ? (int) mee_lang_base_id( $copia_id ) : 0;
	/* mee_lang_base_id torna l'ID stesso quando una copia non ha una base (orfana): non e'
	   un originale, quindi niente confronto con se stessa. */
	if ( $base === $copia_id ) {
		$base = 0;
	}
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

