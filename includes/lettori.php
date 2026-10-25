<?php
/**
 * mee-lang - lo smistatore dei lettori (import dei dati dagli altri plugin).
 *
 * Il motore dell'import (import.php) non deve sapere niente di WPML ne' di
 * Polylang: chiede a QUESTO file "che lingue ha questo sito, che gruppi di
 * traduzioni, che stringhe?" e riceve sempre la stessa forma. Se domani si
 * aggiunge TranslatePress si scrive un lettore nuovo e si aggiunge una riga a
 * mee_lang_lettori_funzioni().
 *
 * REGOLA D'ORO: qui dentro non si scrive MAI niente nella fonte. Si legge e
 * basta: il sito del cliente con WPML o Polylang e' la sua rete di sicurezza,
 * se l'import va storto deve ritrovarlo esattamente com'era.
 *
 * Le funzioni dei lettori si chiamano SEMPRE dentro function_exists(): i file
 * li scrivono piu' mani in parallelo e un modulo che non c'e' non deve far
 * morire il sito con una schermata bianca.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * Roba comune a tutti i lettori
 * ---------------------------------------------------------------------- */

/**
 * Il codice mee-lang che corrisponde a un locale WordPress.
 *
 * La mappa passa SEMPRE dal locale intero, mai dal codice a due lettere:
 * pt_BR diventa pt-br, zh_Hant diventa zh-hant. E' la differenza fra portare
 * da noi il portoghese del Brasile e portare "pt", che e' un'altra lingua, e
 * fra il cinese tradizionale e quello semplificato.
 *
 * Torna stringa vuota se quel locale non lo conosciamo: chi chiama decide
 * (il pannello fara' scegliere la lingua all'utente).
 *
 * @param string $locale Locale WordPress, es. it_IT, pt_BR, zh_Hant.
 * @return string Codice mee-lang, o stringa vuota.
 */
function mee_lang_lettori_codice_da_locale( $locale ) {
	$locale = trim( (string) $locale );
	if ( '' === $locale ) {
		return '';
	}
	$locale = str_replace( '-', '_', $locale );

	$disponibili = function_exists( 'mee_lang_lingue_disponibili' ) ? mee_lang_lingue_disponibili() : array();
	$varianti    = function_exists( 'mee_lang_locale_varianti' ) ? mee_lang_locale_varianti() : array();

	/* 1. Il locale esatto e' fra le varianti regionali: pt_BR, zh_TW, zh_CN. */
	if ( isset( $varianti[ $locale ] ) ) {
		return (string) $varianti[ $locale ];
	}

	$pezzi = explode( '_', $locale );

	/* 2. Lingua + alfabeto/regione scritti come li scrive mee-lang:
	      zh_Hant diventa "zh-hant", pt_BR diventa "pt-br". Se quel codice
	      esiste nel nostro elenco, vale lui. */
	if ( count( $pezzi ) > 1 ) {
		$unito = strtolower( $pezzi[0] . '-' . $pezzi[1] );
		if ( isset( $disponibili[ $unito ] ) ) {
			return $unito;
		}
	}

	/* 3. La sola lingua: de_DE diventa de, en_US diventa en. */
	$base = strtolower( $pezzi[0] );
	if ( isset( $disponibili[ $base ] ) ) {
		return $base;
	}

	/* 4. Ultima retina: la variante scritta con altre maiuscole (pt_br). */
	$minuscolo = strtolower( $locale );
	foreach ( $varianti as $codice_locale => $nostro ) {
		if ( strtolower( (string) $codice_locale ) === $minuscolo ) {
			return (string) $nostro;
		}
	}

	return '';
}

/**
 * Un post esiste davvero e si puo' importare?
 *
 * Si importa solo quello che c'e': un ID rimasto in una tabella di traduzioni
 * ma senza post (cancellato, mai creato, nel cestino) NON entra nel gruppo.
 * Un gruppo con meno di due post veri non e' un gruppo: e' un avanzo, e va
 * contato fra gli orfani invece che importato.
 *
 * @param int $id ID del post.
 * @return bool
 */
function mee_lang_lettori_post_valido( $id ) {
	$id = (int) $id;
	if ( $id <= 0 ) {
		return false;
	}
	/* Senza get_post() non si puo' verificare niente: meglio non importare
	   nulla che importare un post fantasma. */
	if ( ! function_exists( 'get_post' ) ) {
		return false;
	}
	$post = get_post( $id );
	if ( empty( $post ) ) {
		return false;
	}

	$stato = '';
	if ( is_object( $post ) && isset( $post->post_status ) ) {
		$stato = (string) $post->post_status;
	} elseif ( is_array( $post ) && isset( $post['post_status'] ) ) {
		$stato = (string) $post['post_status'];
	}

	/* [25/10/2026] Ordine del titolare: «devi prendere le pagine pubblicate
	   del sito e basta». Bozze, private, in attesa e cestino restano fuori:
	   cosi' si importano solo le lingue che il sito mostra davvero online. */
	if ( 'publish' !== $stato ) {
		return false;
	}

	return true;
}

/**
 * I membri di un gruppo nell'ordine delle lingue di mee-lang.
 *
 * L'ordine non e' quello della tabella della fonte (che cambia da sito a
 * sito): e' sempre il nostro, cosi' due import dello stesso sito danno lo
 * stesso risultato.
 *
 * @param array $membri array( codice => array( 'id' => int ) ).
 * @return array
 */
function mee_lang_lettori_ordina_membri( $membri ) {
	if ( ! is_array( $membri ) || array() === $membri ) {
		return array();
	}
	$ordine = function_exists( 'mee_lang_lingue_disponibili' ) ? array_keys( mee_lang_lingue_disponibili() ) : array();

	$fuori = array();
	foreach ( $ordine as $codice ) {
		if ( isset( $membri[ $codice ] ) ) {
			$fuori[ $codice ] = $membri[ $codice ];
		}
	}
	/* Un codice fuori elenco (arrivato da un filtro) non si perde: va in coda. */
	foreach ( $membri as $codice => $dati ) {
		if ( ! isset( $fuori[ $codice ] ) ) {
			$fuori[ $codice ] = $dati;
		}
	}

	return $fuori;
}

/**
 * La lingua "base" di un gruppo: quella dell'originale.
 *
 * E' il membro della lingua di default della fonte. Se quel membro non c'e'
 * (l'originale e' stato cancellato) si prende il membro con l'ID piu' basso:
 * e' un RIPIEGO dichiarato, non una scelta dell'utente, e il pannello puo'
 * dirlo.
 *
 * @param array  $membri     array( codice => array( 'id' => int ) ) gia' ordinato.
 * @param string $base_fonte Codice mee-lang della lingua di default della fonte.
 * @return array array( 'lingua' => string, 'id' => int ) o array() se non ci sono membri.
 */
function mee_lang_lettori_base_gruppo( $membri, $base_fonte ) {
	if ( ! is_array( $membri ) || array() === $membri ) {
		return array();
	}
	$base_fonte = (string) $base_fonte;
	if ( '' !== $base_fonte && isset( $membri[ $base_fonte ] ) ) {
		return array(
			'lingua' => $base_fonte,
			'id'     => (int) $membri[ $base_fonte ]['id'],
		);
	}

	/* Ripiego dichiarato: nessun membro nella lingua di default. */
	$id_min     = 0;
	$lingua_min = '';
	foreach ( $membri as $lingua => $dati ) {
		$id = (int) $dati['id'];
		if ( '' === $lingua_min || $id < $id_min ) {
			$id_min     = $id;
			$lingua_min = (string) $lingua;
		}
	}

	return array(
		'lingua' => $lingua_min,
		'id'     => $id_min,
	);
}

/* -------------------------------------------------------------------------
 * Il registro dei lettori
 * ---------------------------------------------------------------------- */

/**
 * Quale funzione fa cosa, per ogni fonte.
 *
 * I nomi delle funzioni sono scritti qui una volta sola: cosi' lo smistatore
 * non ha un if per ogni plugin e aggiungere una fonte e' una riga.
 *
 * @return array
 */
function mee_lang_lettori_funzioni() {
	$lettori = array(
		'wpml'     => array(
			'nome'            => 'WPML',
			'presente'        => 'mee_lang_wpml_presente',
			'mappa'           => 'mee_lang_wpml_mappa_lingue',
			'lingue'          => 'mee_lang_wpml_lingue',
			'base'            => 'mee_lang_wpml_lingua_base',
			'gruppi'          => 'mee_lang_wpml_gruppi',
			'quanti_gruppi'   => 'mee_lang_wpml_quanti_gruppi',
			'orfani'          => 'mee_lang_wpml_quanti_orfani',
			'stringhe'        => 'mee_lang_wpml_stringhe',
			'quante_stringhe' => 'mee_lang_wpml_quante_stringhe',
			'dry_run'         => 'mee_lang_wpml_dry_run',
		),
		'polylang' => array(
			'nome'            => 'Polylang',
			'presente'        => 'mee_lang_pll_presente',
			'mappa'           => 'mee_lang_pll_mappa_lingue',
			'lingue'          => 'mee_lang_pll_lingue',
			'base'            => 'mee_lang_pll_lingua_base',
			'gruppi'          => 'mee_lang_pll_gruppi',
			'quanti_gruppi'   => 'mee_lang_pll_quanti_gruppi',
			'orfani'          => 'mee_lang_pll_quanti_orfani',
			'stringhe'        => 'mee_lang_pll_stringhe',
			'quante_stringhe' => 'mee_lang_pll_quante_stringhe',
			'dry_run'         => 'mee_lang_pll_dry_run',
		),
		/* [17/10/2026] TranslatePress. Modello diverso dagli altri: non ha post alternativi per
		   lingua, traduce STRINGHE. Quindi i gruppi sono zero (non c'e' niente da raggruppare) e
		   il valore sta tutto nelle stringhe, lette dalle tabelle trp_dictionary_* e trp_gettext_*. */
		'translatepress' => array(
			'nome'            => 'TranslatePress',
			'presente'        => 'mee_lang_tp_presente',
			'mappa'           => 'mee_lang_tp_mappa_lingue',
			'lingue'          => 'mee_lang_tp_lingue',
			'base'            => 'mee_lang_tp_lingua_base',
			'gruppi'          => 'mee_lang_tp_gruppi',
			'quanti_gruppi'   => 'mee_lang_tp_quanti_gruppi',
			'orfani'          => 'mee_lang_tp_orfani',
			'stringhe'        => 'mee_lang_tp_stringhe',
			'quante_stringhe' => 'mee_lang_tp_quante_stringhe',
			'dry_run'         => 'mee_lang_tp_dry_run',
		),
		/* [17/10/2026] WPGlobus e qTranslate: traduzioni dentro il contenuto dei post, lette con
		   la loro API (WPGlobus_Core::text_filter e qtranxf_split). Nessun post alternativo per
		   lingua, quindi gruppi zero. */
		'wpglobus' => array(
			'nome'            => 'WPGlobus',
			'presente'        => 'mee_lang_wg_presente',
			'mappa'           => 'mee_lang_wg_mappa_lingue',
			'lingue'          => 'mee_lang_wg_lingue',
			'base'            => 'mee_lang_wg_lingua_base',
			'gruppi'          => 'mee_lang_wg_gruppi',
			'quanti_gruppi'   => 'mee_lang_wg_quanti_gruppi',
			'orfani'          => 'mee_lang_wg_orfani',
			'stringhe'        => 'mee_lang_wg_stringhe',
			'quante_stringhe' => 'mee_lang_wg_quante_stringhe',
			'dry_run'         => 'mee_lang_wg_dry_run',
		),
		'qtranslatex' => array(
			'nome'            => 'qTranslate',
			'presente'        => 'mee_lang_qtx_presente',
			'mappa'           => 'mee_lang_qtx_mappa_lingue',
			'lingue'          => 'mee_lang_qtx_lingue',
			'base'            => 'mee_lang_qtx_lingua_base',
			'gruppi'          => 'mee_lang_qtx_gruppi',
			'quanti_gruppi'   => 'mee_lang_qtx_quanti_gruppi',
			'orfani'          => 'mee_lang_qtx_orfani',
			'stringhe'        => 'mee_lang_qtx_stringhe',
			'quante_stringhe' => 'mee_lang_qtx_quante_stringhe',
			'dry_run'         => 'mee_lang_qtx_dry_run',
		),
	);

	return apply_filters( 'mee_lang_lettori_funzioni', $lettori );
}

/**
 * Chiama una funzione di un lettore, se quel lettore c'e'.
 *
 * E' l'unico punto dove il plugin tocca i lettori: se il file non c'e'
 * (plugin disinstallato, modulo non ancora arrivato) torna null e non muore
 * nessuno.
 *
 * @param string $fonte     'wpml' | 'polylang'.
 * @param string $azione    'presente', 'lingue', 'gruppi'...
 * @param array  $argomenti Argomenti da passare alla funzione.
 * @return mixed Il valore della funzione, o null se non c'e'.
 */
function mee_lang_lettore_chiama( $fonte, $azione, $argomenti = array() ) {
	$fonte   = strtolower( trim( (string) $fonte ) );
	$lettori = mee_lang_lettori_funzioni();
	if ( ! isset( $lettori[ $fonte ][ $azione ] ) ) {
		return null;
	}
	$funzione = (string) $lettori[ $fonte ][ $azione ];
	if ( ! function_exists( $funzione ) ) {
		return null;
	}

	return call_user_func_array( $funzione, (array) $argomenti );
}

/* -------------------------------------------------------------------------
 * Quello che il motore dell'import chiama
 * ---------------------------------------------------------------------- */

/**
 * Che plugin multilingue ho trovato su questo sito?
 *
 * @return array
 */
function mee_lang_lettori() {
	$fuori = array();
	foreach ( mee_lang_lettori_funzioni() as $codice => $lettore ) {
		$presente = mee_lang_lettore_chiama( $codice, 'presente' );
		$fuori[ $codice ] = array(
			'nome'     => (string) $lettore['nome'],
			'presente' => (bool) $presente,
			/* WPML tiene le stringhe in una tabella sua; Polylang usa i file
			   .po di WordPress, quindi non c'e' niente da importare. */
			'stringhe' => ( 'wpml' === $codice ),
			'nota'     => '',
		);
	}

	return apply_filters( 'mee_lang_lettori', $fuori );
}

/**
 * I codici delle fonti presenti (per il pannello: "ho trovato WPML").
 *
 * @return array
 */
function mee_lang_lettori_presenti() {
	$fuori = array();
	foreach ( mee_lang_lettori() as $codice => $lettore ) {
		if ( ! empty( $lettore['presente'] ) ) {
			$fuori[] = (string) $codice;
		}
	}

	return $fuori;
}

/**
 * Le lingue di una fonte, nella forma normalizzata di mee-lang.
 *
 * @param string $fonte 'wpml' | 'polylang'.
 * @return array array( codice => array( 'locale' => ..., 'nome' => ... ) ).
 */
function mee_lang_lettore_lingue( $fonte ) {
	$lingue = mee_lang_lettore_chiama( $fonte, 'lingue' );

	return is_array( $lingue ) ? $lingue : array();
}

/**
 * La lingua di default della fonte, come codice mee-lang ('' se non si sa).
 *
 * @param string $fonte 'wpml' | 'polylang'.
 * @return string
 */
function mee_lang_lettore_lingua_base( $fonte ) {
	$base = mee_lang_lettore_chiama( $fonte, 'base' );

	return is_string( $base ) ? $base : '';
}

/**
 * I gruppi di traduzione, a blocchi (per la ripresa a meta' import).
 *
 * ATTENZIONE, e' un punto che si sbaglia facilmente: `$da` NON e' quanti
 * gruppi validi sono gia' stati fatti, e' la POSIZIONE DI PARTENZA NELLA
 * FONTE (offset): i lettori lo passano dritto alla query della fonte
 * (`LIMIT $da, $quanti` in WPML, `offset` di get_terms in Polylang). Fra un
 * blocco e l'altro restano gli avanzi (gli orfani), che nella fonte occupano
 * una posizione come tutti gli altri: quindi i gruppi validi gia' importati
 * non sono il numero da passare qui.
 *
 * @param string $fonte  'wpml' | 'polylang'.
 * @param int    $da     Posizione di partenza nella fonte (offset).
 * @param int    $quanti Quanti gruppi leggere.
 * @return array
 */
function mee_lang_lettore_gruppi( $fonte, $da = 0, $quanti = 50 ) {
	$gruppi = mee_lang_lettore_chiama( $fonte, 'gruppi', array( (int) $da, (int) $quanti ) );

	return is_array( $gruppi ) ? $gruppi : array();
}

/**
 * Quanti gruppi ha la fonte (0 se la fonte non c'e').
 *
 * @param string $fonte 'wpml' | 'polylang'.
 * @return int
 */
function mee_lang_lettore_quanti_gruppi( $fonte ) {
	return (int) mee_lang_lettore_chiama( $fonte, 'quanti_gruppi' );
}

/**
 * Quanti gruppi si buttano (meno di due post veri).
 *
 * @param string $fonte 'wpml' | 'polylang'.
 * @return int
 */
function mee_lang_lettore_orfani( $fonte ) {
	return (int) mee_lang_lettore_chiama( $fonte, 'orfani' );
}

/**
 * La fonte ha delle stringhe da importare?
 *
 * @param string $fonte 'wpml' | 'polylang'.
 * @return bool
 */
function mee_lang_lettore_ha_stringhe( $fonte ) {
	$fonte   = strtolower( trim( (string) $fonte ) );
	$lettori = mee_lang_lettori();
	if ( ! isset( $lettori[ $fonte ] ) ) {
		return false;
	}

	return ! empty( $lettori[ $fonte ]['stringhe'] );
}

/**
 * Le stringhe tradotte di una fonte (array vuoto se non ne ha).
 *
 * Anche qui `$da` e' la POSIZIONE di partenza nella fonte (offset), non quante
 * stringhe valide sono gia' state importate: quelle scartate (non tradotte,
 * vuote) occupano una posizione nella tabella della fonte come le altre.
 *
 * @param string $fonte  'wpml' | 'polylang'.
 * @param int    $da     Posizione di partenza nella fonte (offset).
 * @param int    $quanti Quante stringhe leggere.
 * @return array
 */
function mee_lang_lettore_stringhe( $fonte, $da = 0, $quanti = 100 ) {
	if ( ! mee_lang_lettore_ha_stringhe( $fonte ) ) {
		return array();
	}
	$stringhe = mee_lang_lettore_chiama( $fonte, 'stringhe', array( (int) $da, (int) $quanti ) );

	return is_array( $stringhe ) ? $stringhe : array();
}

/**
 * Quante stringhe tradotte ha la fonte.
 *
 * @param string $fonte 'wpml' | 'polylang'.
 * @return int
 */
function mee_lang_lettore_quante_stringhe( $fonte ) {
	if ( ! mee_lang_lettore_ha_stringhe( $fonte ) ) {
		return 0;
	}

	return (int) mee_lang_lettore_chiama( $fonte, 'quante_stringhe' );
}

/**
 * Il preventivo della fonte, PRIMA di scrivere qualsiasi cosa.
 *
 * E' quello che il pannello mostra all'utente: "su questo sito ho trovato 3
 * lingue, 120 gruppi, 8 avanzi, 340 stringhe". Se la fonte non c'e': array().
 *
 * Le chiavi arrivano dai lettori, non si rimodellano qui: `lingue, base,
 * gruppi, orfani, stringhe, termini, commenti, post, ignote, ignote_post`.
 * `ignote_post` (in coda) e' quante pagine stanno dietro le lingue che non
 * riconosciamo, dentro i gruppi validi: i lettori piu' vecchi non ce l'hanno e
 * chi legge deve reggere la chiave assente.
 *
 * @param string $fonte 'wpml' | 'polylang'.
 * @return array
 */
function mee_lang_lettore_dry_run( $fonte ) {
	$dry = mee_lang_lettore_chiama( $fonte, 'dry_run' );

	return is_array( $dry ) ? $dry : array();
}

/**
 * La mappa codice della fonte => codice mee-lang.
 *
 * Le lingue che non conosciamo tornano STRINGA VUOTA: e' il pannello che le
 * fara' scegliere all'utente. Non si indovina mai una lingua.
 *
 * @param string $fonte 'wpml' | 'polylang'.
 * @return array
 */
function mee_lang_import_mappa_lingue( $fonte ) {
	$mappa = mee_lang_lettore_chiama( $fonte, 'mappa' );
	if ( ! is_array( $mappa ) ) {
		return array();
	}
	$disponibili = function_exists( 'mee_lang_lingue_disponibili' ) ? mee_lang_lingue_disponibili() : array();

	$fuori = array();
	foreach ( $mappa as $codice_fonte => $nostro ) {
		$nostro = (string) $nostro;
		$fuori[ (string) $codice_fonte ] = ( '' !== $nostro && isset( $disponibili[ $nostro ] ) ) ? $nostro : '';
	}

	return $fuori;
}
