<?php
/**
 * mee-lang - l'hreflang agganciato a WordPress.
 *
 * Il generatore dei tag esiste gia' (includes/hreflang.php,
 * mee_lang_hreflang_tags): qui si decide DA DOVE prendere le lingue e gli
 * indirizzi, e si stampa il risultato nella testa della pagina.
 *
 * Il buffer di deduplicazione e' copiato da
 * mee-table-fixed/includes/course-language-pages.php:174-217, con il prefisso
 * cambiato. La memoria con "aperto" e "nostri" non e' pignoleria: e' la
 * correzione di un bug vero (24/9/2026). Prima apri() e chiudi() ricalcolavano
 * i tag tutte e due le volte, dando per scontato che rispondessero uguale. Se
 * il primo calcolo non riusciva e il secondo si', chiudi() faceva
 * ob_get_clean() su un buffer aperto da qualcun ALTRO e si portava via la testa
 * di un altro plugin o del tema. Adesso si ricorda chi ha aperto il buffer, e
 * si chiude SOLO il proprio.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * I tag hreflang della pagina che si sta guardando.
 *
 * Torna stringa vuota se le lingue con un indirizzo vero sono meno di due:
 * un sito monolingua non ha hreflang da stampare, e un hreflang solo (o
 * puntato a una pagina che non esiste) e' un guaio per Google, non un aiuto.
 */
function mee_lang_hreflang_del_post() {
	if ( ( function_exists( 'is_tax' ) && is_tax() ) || ( function_exists( 'is_category' ) && is_category() ) || ( function_exists( 'is_tag' ) && is_tag() ) ) {
		$termine = function_exists( 'get_queried_object' ) ? get_queried_object() : null;
		if ( ! is_object( $termine ) || empty( $termine->term_id ) || ! function_exists( 'mee_lang_woo_termini_del_gruppo' ) ) {
			return '';
		}
		if ( function_exists( 'mee_lang_tassonomia_traducibile' ) && ! mee_lang_tassonomia_traducibile( (string) $termine->taxonomy ) ) {
			$traduzioni = array();
			foreach ( (array) mee_lang_lingue_attive() as $lingua ) {
				$GLOBALS['mee_lang_lingua_link'] = (string) $lingua;
				$link = get_term_link( (int) $termine->term_id, (string) $termine->taxonomy );
				if ( ! is_wp_error( $link ) && is_string( $link ) && '' !== $link ) {
					$traduzioni[ $lingua ] = $link;
				}
			}
			unset( $GLOBALS['mee_lang_lingua_link'] );
			return count( $traduzioni ) < 2 ? '' : mee_lang_hreflang_tags( array_keys( $traduzioni ), $traduzioni, mee_lang_lingua_del_sito() );
		}
		$gruppo = mee_lang_woo_termini_del_gruppo( (int) $termine->term_id );
		if ( count( $gruppo ) < 2 ) {
			return '';
		}
		$traduzioni = array();
		foreach ( $gruppo as $lingua => $term_id ) {
			$link = get_term_link( (int) $term_id, (string) $termine->taxonomy );
			if ( ! is_wp_error( $link ) && is_string( $link ) && '' !== $link ) {
				$traduzioni[ $lingua ] = $link;
			}
		}
		$lingue = function_exists( 'mee_lang_lingue_attive' ) ? mee_lang_lingue_attive() : array_keys( $traduzioni );
		return mee_lang_hreflang_tags( $lingue, $traduzioni, mee_lang_lingua_del_sito() );
	}

	$post_id = mee_lang_post_corrente_id();
	if ( $post_id <= 0 ) {
		return '';
	}

	/* Le pagine per telefono del tema non si dichiarano ai motori di ricerca. */
	if ( function_exists( 'mee_lang_newspaper_e_pagina_mobile' ) && mee_lang_newspaper_e_pagina_mobile( $post_id ) ) {
		return '';
	}

	/* Sito con una lingua sola: niente hreflang. Altrimenti tutte le pagine, con una regola sola. */
	if ( function_exists( 'mee_lang_lingue_attive' ) && count( (array) mee_lang_lingue_attive() ) < 2 ) {
		return '';
	}
	$traduzioni   = mee_lang_links_traduzioni( $post_id );
	$lingue       = array_values( array_unique( array_merge( mee_lang_lingue_del_gruppo( $post_id ), array_keys( (array) $traduzioni ) ) ) );
	$lingua_sito  = mee_lang_lingua_del_sito();

	$con_indirizzo = 0;
	foreach ( $lingue as $lingua ) {
		if ( isset( $traduzioni[ $lingua ] ) && '' !== $traduzioni[ $lingua ] ) {
			$con_indirizzo++;
		}
	}
	if ( $con_indirizzo < 1 ) {
		return '';
	}

	return mee_lang_hreflang_tags( $lingue, $traduzioni, $lingua_sito );
}

/**
 * Stampa i tag nel <head>.
 *
 * Priorita' 1: prima dei plugin di SEO, che spesso decidono di stampare i loro
 * guardando cosa c'e' gia' nella testa.
 */
function mee_lang_stampa_hreflang() {
	if ( function_exists( 'mee_lang_altro_plugin_attivo' ) && mee_lang_altro_plugin_attivo() ) {
		return;
	}
	if ( ! is_singular() && ! is_tax() && ! is_category() && ! is_tag() ) { // [20/11/2026] is_tax() e' falso per categorie e tag
		return;
	}
	$nostri = mee_lang_hreflang_del_post();
	if ( '' === $nostri ) {
		return;
	}
	echo $nostri; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ogni valore passa da esc_attr/esc_url dentro mee_lang_hreflang_tags
}

/**
 * La memoria del buffer: chi l'ha aperto e cosa ci ha messo dentro.
 *
 * Si tiene da parte il valore gia' calcolato, cosi' il lavoro si fa una volta
 * sola per ogni gancio invece di una per ogni passaggio.
 *
 * La si puo' chiamare con un argomento in piu' per rimetterla a zero: serve
 * alle prove, che devono poter ripetere la sequenza piu' volte.
 */
function &mee_lang_hreflang_memoria( $azzera = false ) {
	static $memoria = array( 'aperto' => false, 'nostri' => null, 'livello' => 0 );
	if ( $azzera ) {
		$memoria = array( 'aperto' => false, 'nostri' => null, 'livello' => 0 );
	}
	return $memoria;
}

/**
 * Apre il buffer e calcola i nostri tag, solo se ce ne sono.
 *
 * Senza tag nostri il buffer non si apre nemmeno: meno cose da rimettere a
 * posto se qualcosa va storto piu' avanti.
 */
function mee_lang_hreflang_apri() {
	if ( function_exists( 'mee_lang_altro_plugin_attivo' ) && mee_lang_altro_plugin_attivo() ) {
		return;
	}
	/* [6/11/2026] Stessa condizione di mee_lang_stampa_hreflang(): sugli archivi usciva la serie della home. */
	if ( ! is_singular() && ! is_tax() && ! is_category() && ! is_tag() ) { // [20/11/2026] is_tax() e' falso per categorie e tag
		return;
	}
	$memoria          =& mee_lang_hreflang_memoria();
	$memoria['nostri'] = mee_lang_hreflang_del_post();
	if ( '' !== (string) $memoria['nostri'] ) {
		ob_start();
		$memoria['aperto']  = true;
		$memoria['livello'] = ob_get_level();
	}
}

/**
 * Chiude il buffer e decide se i nostri tag si stampano o si buttano.
 *
 * Se nella testa della pagina c'e' gia' la parola "hreflang" (Yoast, RankMath,
 * WPML, Polylang li hanno stampati loro) i nostri si buttano: due serie di tag
 * sono peggio di zero, perche' Google non sa quale credere.
 */
function mee_lang_hreflang_chiudi() {
	if ( function_exists( 'mee_lang_altro_plugin_attivo' ) && mee_lang_altro_plugin_attivo() ) {
		return;
	}
	$memoria =& mee_lang_hreflang_memoria();

	// Si chiude SOLO il buffer che abbiamo aperto noi.
	if ( ! $memoria['aperto'] ) {
		return;
	}
	$memoria['aperto'] = false;

	/* [23/11/2026] Revisione wordpress.org: se in mezzo un altro ha aperto o chiuso un buffer, i buffer degli altri non
	   si toccano. I nostri tag sono gia' dentro il nostro buffer (stampati a priorita' 1): se e' ancora aperto lo chiude
	   mee_lang_hreflang_chiudi_tardi() a shutdown, se l'ha chiuso un altro li ha gia' presi con la sua testa. */
	if ( ob_get_level() !== (int) $memoria['livello'] ) {
		if ( ob_get_level() > (int) $memoria['livello'] ) {
			$memoria['tardi'] = true;
			add_action( 'shutdown', 'mee_lang_hreflang_chiudi_tardi', 0 );
		}
		return;
	}

	$nostri = (string) $memoria['nostri'];
	$testa  = ob_get_clean();

	if ( '' === $nostri ) {
		// Non dovrebbe capitare (senza nostri non si apriva), ma se capita la
		// testa raccolta va restituita, non buttata.
		if ( false !== $testa ) {
			echo $testa; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- testa gia' stampata dagli altri
		}
		return;
	}
	if ( false === $testa ) {
		return;
	}
	/* [20/11/2026] big-pickle: i nostri tag (priorita' 1) sono gia' nel buffer, quindi lo stripos li trovava sempre e non toglieva mai una seconda serie. */
	$altri = str_replace( $nostri, '', $testa );
	if ( false !== stripos( $altri, 'hreflang' ) ) {
		$testa = $altri;
	} elseif ( $altri === $testa ) {
		$testa .= $nostri;
	}
	echo $testa; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $testa e' la testa gia' stampata dagli altri, $nostri passa da esc_attr/esc_url
}

/**
 * Chiude il nostro buffer rimasto aperto, solo quando e' di nuovo in cima (shutdown, prima di wp_ob_end_flush_all).
 */
function mee_lang_hreflang_chiudi_tardi() {
	$memoria =& mee_lang_hreflang_memoria();
	if ( ! empty( $memoria['tardi'] ) && ob_get_level() === (int) $memoria['livello'] ) {
		$memoria['tardi'] = false;
		ob_end_flush();
	}
}

/**
 * L'indirizzo canonico della pagina.
 *
 * Regola: se la pagina corrente e' una COPIA tradotta (lingua diversa da quella
 * del sito), il canonico e' il suo permalink. Non si manda il canonico della
 * pagina tradotta all'originale: sono due pagine diverse, in due lingue
 * diverse, e ognuna deve dire la sua.
 *
 * Se il post non ha un meta lingua (non e' passato da mee-lang), si risponde
 * con $url come sta: sui siti che non usano ancora mee-lang questa funzione non
 * deve cambiare niente.
 */
function mee_lang_canonical( $url ) {
	if ( function_exists( 'mee_lang_altro_plugin_attivo' ) && mee_lang_altro_plugin_attivo() ) {
		return $url;
	}
	/* [6/11/2026] /it/shop/ su Breed: con WPML il canonico del negozio resta nella sua lingua. */
	if ( function_exists( 'is_shop' ) && is_shop() && function_exists( 'mee_lang_lingua_corrente' ) ) {
		$lingua_negozio = (string) mee_lang_lingua_corrente();
		return ( '' === $lingua_negozio || $lingua_negozio === mee_lang_lingua_del_sito() ) ? $url : preg_replace( '#^(https?://[^/]+)(/(?!' . preg_quote( $lingua_negozio, '#' ) . '/))#', '$1/' . $lingua_negozio . '$2', (string) $url );
	}
	/* [7/11/2026] Archivio di un termine di mee-lang: il suo indirizzo vero. Spento WPML, Yoast dava il canonico salvato nei suoi dati (noweapon /it/category/call3it/ -> /category/call3it/). */
	if ( ( function_exists( 'is_category' ) && is_category() ) || ( function_exists( 'is_tag' ) && is_tag() ) || ( function_exists( 'is_tax' ) && is_tax() ) ) {
		$termine = function_exists( 'get_queried_object' ) ? get_queried_object() : null;
		if ( is_object( $termine ) && ! empty( $termine->term_id ) && '' !== (string) get_term_meta( (int) $termine->term_id, 'mee_lang', true ) ) {
			$suo = get_term_link( (int) $termine->term_id, (string) $termine->taxonomy );
			return ( is_string( $suo ) && '' !== $suo ) ? $suo : $url;
		}
		return $url;
	}

	$post_id = mee_lang_post_corrente_id();
	if ( $post_id <= 0 ) {
		return $url;
	}

	$lingua_del_post = mee_lang_lingua_del_post( $post_id );
	if ( '' === $lingua_del_post || $lingua_del_post === mee_lang_lingua_del_sito() ) {
		return $url;
	}

	$suo = get_permalink( $post_id );
	if ( ! is_string( $suo ) || '' === $suo ) {
		return $url;
	}

	return $suo;
}

if ( ! defined( 'MEE_LANG_HREFLANG_GANCIO' ) ) {
	define( 'MEE_LANG_HREFLANG_GANCIO', true );

	add_action( 'wp_head', 'mee_lang_stampa_hreflang', 1 );
	add_action( 'wp_head', 'mee_lang_hreflang_apri', 0 );
	add_action( 'wp_head', 'mee_lang_hreflang_chiudi', 999 );
	add_filter( 'get_canonical_url', 'mee_lang_canonical' );
	add_filter( 'wpseo_canonical', 'mee_lang_canonical', 20 );
	add_filter( 'rank_math/frontend/canonical', 'mee_lang_canonical' );
}
