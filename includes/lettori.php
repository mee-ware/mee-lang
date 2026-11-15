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

	/* [9/11/2026] Ordine del titolare: si importa SOLO quello che e' pubblicato.
	   Bozze, in attesa, private e programmate restano fuori: non sono il sito,
	   e vedere come "da tradurre" roba che nessuno ha pubblicato e' confusione. */
	if ( 'publish' !== $stato ) {
		return false;
	}

	/* E il tipo di contenuto deve esistere davvero: un modello di Elementor
	   rimasto nel database dopo aver disinstallato Elementor non e' contenuto
	   del sito, e' un avanzo. Se il tipo non e' piu' registrato, non si importa. */
	$tipo = is_object( $post ) && isset( $post->post_type ) ? (string) $post->post_type : '';
	if ( '' !== $tipo && function_exists( 'post_type_exists' ) && ! post_type_exists( $tipo ) ) {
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
			'non_originali'   => 'mee_lang_wpml_non_originali',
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
			/* [31/10/2026] Categorie e tag tradotti, come per WPML. */
			'gruppi_termini'  => 'mee_lang_pll_gruppi_termini',
			'quanti_gruppi_termini' => 'mee_lang_pll_quanti_gruppi_termini',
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
			'testo_base'      => 'mee_lang_wg_testo_base',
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
			'testo_base'      => 'mee_lang_qtx_testo_base',
		),
		'sublanguage' => array(
			'nome'            => 'Sublanguage',
			'presente'        => 'mee_lang_subl_presente',
			'mappa'           => 'mee_lang_subl_mappa_lingue',
			'lingue'          => 'mee_lang_subl_lingue',
			'base'            => 'mee_lang_subl_lingua_base',
			'gruppi'          => 'mee_lang_subl_gruppi',
			'quanti_gruppi'   => 'mee_lang_subl_quanti_gruppi',
			'orfani'          => 'mee_lang_subl_orfani',
			'stringhe'        => 'mee_lang_subl_stringhe',
			'quante_stringhe' => 'mee_lang_subl_quante_stringhe',
			'dry_run'         => 'mee_lang_subl_dry_run',
		),
		/* [31/10/2026] Weglot: traduzioni sui server di Weglot, lettore wg2. */
		'weglot' => array(
			'nome'            => 'Weglot',
			'presente'        => 'mee_lang_wg2_presente',
			'mappa'           => 'mee_lang_wg2_mappa_lingue',
			'lingue'          => 'mee_lang_wg2_lingue',
			'base'            => 'mee_lang_wg2_lingua_base',
			'gruppi'          => 'mee_lang_wg2_gruppi',
			'quanti_gruppi'   => 'mee_lang_wg2_quanti_gruppi',
			'orfani'          => 'mee_lang_wg2_quanti_orfani',
			'stringhe'        => 'mee_lang_wg2_stringhe',
			'quante_stringhe' => 'mee_lang_wg2_quante_stringhe',
			'dry_run'         => 'mee_lang_wg2_dry_run',
		),
		/* [31/10/2026] MultilingualPress: un multisite per lingua. I post vivono sui blog
		   separati, messi in relazione dalla tabella wp_multilingual_linked e dalla
		   option inpsyde_multilingual (blog ID => lingua). */
		'multilingualpress' => array(
			'nome'            => 'MultilingualPress',
			'presente'        => 'mee_lang_mlp_presente',
			'mappa'           => 'mee_lang_mlp_mappa_lingue',
			'lingue'          => 'mee_lang_mlp_lingue',
			'base'            => 'mee_lang_mlp_lingua_base',
			'gruppi'          => 'mee_lang_mlp_gruppi',
			'quanti_gruppi'   => 'mee_lang_mlp_quanti_gruppi',
			'orfani'          => 'mee_lang_mlp_quanti_orfani',
			'stringhe'        => 'mee_lang_mlp_stringhe',
			'quante_stringhe' => 'mee_lang_mlp_quante_stringhe',
			'dry_run'         => 'mee_lang_mlp_dry_run',
		),
		/* [31/10/2026] Bogo (wordpress.org/plugins/bogo): traduzioni come post separati
		   collegati dal meta _original_post. Stessa famiglia di Polylang. */
		'bogo' => array(
			'nome'            => 'Bogo',
			'presente'        => 'mee_lang_bogo_presente',
			'mappa'           => 'mee_lang_bogo_mappa_lingue',
			'lingue'          => 'mee_lang_bogo_lingue',
			'base'            => 'mee_lang_bogo_lingua_base',
			'gruppi'          => 'mee_lang_bogo_gruppi',
			'quanti_gruppi'   => 'mee_lang_bogo_quanti_gruppi',
			'orfani'          => 'mee_lang_bogo_quanti_orfani',
			'stringhe'        => 'mee_lang_bogo_stringhe',
			'quante_stringhe' => 'mee_lang_bogo_quante_stringhe',
			'dry_run'         => 'mee_lang_bogo_dry_run',
		),
		/* [31/10/2026] Falang: traduzioni dentro i meta della stessa pagina, lette
		   con il prefisso del locale (_en_US_post_title, ...). Modello di stringhe,
		   nessun gruppo di post. */
		'falang' => array(
			'nome'            => 'Falang',
			'presente'        => 'mee_lang_falang_presente',
			'mappa'           => 'mee_lang_falang_mappa_lingue',
			'lingue'          => 'mee_lang_falang_lingue',
			'base'            => 'mee_lang_falang_lingua_base',
			'gruppi'          => 'mee_lang_falang_gruppi',
			'quanti_gruppi'   => 'mee_lang_falang_quanti_gruppi',
			'orfani'          => 'mee_lang_falang_orfani',
			'stringhe'        => 'mee_lang_falang_stringhe',
			'quante_stringhe' => 'mee_lang_falang_quante_stringhe',
			'dry_run'         => 'mee_lang_falang_dry_run',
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
			   .po di WordPress, quindi non c'e' niente da importare.
			   TranslatePress, WPGlobus e qTranslate hanno SOLO stringhe: prima qui
			   c'era solo WPML e l'import di quei tre portava 0 stringhe. */
			'stringhe' => in_array( $codice, array( 'wpml', 'translatepress', 'wpglobus', 'qtranslatex', 'sublanguage', 'weglot', 'falang' ), true ),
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

/* -------------------------------------------------------------------------
 * Roba comune ai lettori che leggono le traduzioni DENTRO il testo dei post
 * (qTranslate-X e WPGlobus): [:en]..[:it]..[:] oppure {:en}..{:it}..{:}
 * ---------------------------------------------------------------------- */

/**
 * Il testo contiene davvero i marcatori di lingua?
 *
 * Un testo senza marcatori NON e' tradotto: i plugin, se glielo chiedi, lo
 * restituiscono uguale in ogni lingua e un lettore ingenuo lo scambia per una
 * traduzione (provato su WPGlobus e qTranslate-XT: "Hello world!" tradotto in
 * italiano come "Hello world!").
 *
 * @param string $testo Titolo, contenuto o riassunto.
 * @return bool
 */
function mee_lang_lettori_ha_marcatori( $testo ) {
	return (bool) preg_match( '/(\{:|\[:|<!--:)[a-z]{2}/', (string) $testo );
}

/**
 * I tipi di contenuto da leggere: pagine, articoli, prodotti e ogni tipo
 * pubblico (mai gli allegati). Prima i lettori guardavano solo 'post': le
 * PAGINE, che sono quasi tutto il sito, restavano fuori.
 *
 * @return array
 */
function mee_lang_lettori_tipi_contenuto() {
	$tipi = array( 'page', 'post' );
	if ( function_exists( 'get_post_types' ) ) {
		$pubblici = get_post_types( array( 'public' => true ), 'names' );
		if ( is_array( $pubblici ) && array() !== $pubblici ) {
			$tipi = array_values( array_diff( array_values( $pubblici ), array( 'attachment' ) ) );
		}
	}

	return $tipi;
}

/**
 * I contenuti PUBBLICATI da cui leggere le traduzioni. Bozze, private, in
 * attesa e cestino restano fuori (ordine del titolare 25/10: solo le pagine
 * pubblicate).
 *
 * @return array Oggetti post.
 */
function mee_lang_lettori_contenuti_pubblicati() {
	global $wpdb;
	if ( ! isset( $wpdb ) || ! is_object( $wpdb ) || ! method_exists( $wpdb, 'get_results' ) ) {
		return array();
	}
	$tipi = mee_lang_lettori_tipi_contenuto();
	if ( array() === $tipi ) {
		return array();
	}
	/* Si legge dal database e non con get_posts()/WP_Query: qTranslate-XT filtra
	   il risultato e consegna titolo e testo GIA' nella lingua attiva, senza i
	   marcatori: l'import non vedeva nessuna traduzione (provato: 0 stringhe su
	   un sito con tre pagine tradotte). Qui serve il testo crudo, com'e' scritto. */
	$segnaposto = implode( ',', array_fill( 0, count( $tipi ), '%s' ) );
	/* [31/10/2026] Anche bozze, in attesa, private e programmate: restano col loro stato. */
	$parametri  = array_merge( array( 'publish', 'draft', 'pending', 'private', 'future' ), $tipi );
	$sql        = "SELECT ID, post_title, post_content, post_excerpt FROM {$wpdb->posts} WHERE post_status IN (%s, %s, %s, %s, %s) AND post_type IN ({$segnaposto}) ORDER BY ID ASC";
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery -- testo crudo dei contenuti pubblicati, segnaposto %s per tutti i valori
	$righe = $wpdb->get_results( $wpdb->prepare( $sql, $parametri ) );

	return is_array( $righe ) ? $righe : array();
}

/**
 * Abbina originale e traduzione A SEGMENTI, con lo stesso spezzatore che
 * usa la coda delle traduzioni: il contenuto di una pagina e' un blocco di
 * HTML, ma la memoria delle traduzioni si cerca frase per frase. Se si
 * salvasse il blocco intero, la coda non lo troverebbe mai.
 *
 * Se i segmenti dei due testi non sono lo stesso numero (struttura diversa)
 * si ripiega sul testo intero. Le coppie uguali (non tradotte) e quelle con
 * un lato vuoto non entrano.
 *
 * @param string $originale Testo nella lingua di partenza.
 * @param string $tradotto  Testo nella lingua di arrivo.
 * @return array Elenco di array( 'originale' => ..., 'tradotto' => ... ).
 */
function mee_lang_lettori_coppie( $originale, $tradotto ) {
	$originale = (string) $originale;
	$tradotto  = (string) $tradotto;
	if ( '' === trim( $originale ) || '' === trim( $tradotto ) || trim( $originale ) === trim( $tradotto ) ) {
		return array();
	}

	$coppie = array();
	if ( function_exists( 'mee_lang_segmenti_da_tradurre' ) ) {
		$so = mee_lang_segmenti_da_tradurre( $originale );
		$st = mee_lang_segmenti_da_tradurre( $tradotto );
		if ( is_array( $so ) && is_array( $st ) && count( $so ) === count( $st ) && count( $so ) > 0 ) {
			$so = array_values( $so );
			$st = array_values( $st );
			foreach ( $so as $i => $segmento ) {
				$o = isset( $segmento['testo'] ) ? (string) $segmento['testo'] : '';
				$t = isset( $st[ $i ]['testo'] ) ? (string) $st[ $i ]['testo'] : '';
				if ( '' !== trim( $o ) && '' !== trim( $t ) && trim( $o ) !== trim( $t ) ) {
					$coppie[] = array( 'originale' => $o, 'tradotto' => $t );
				}
			}
			return $coppie;
		}
	}

	return array( array( 'originale' => $originale, 'tradotto' => $tradotto ) );
}

/**
 * Il codice mee-lang di un codice lingua di una fonte (it, en, pt-br...).
 *
 * @param string $codice Codice della fonte.
 * @return string Vuoto se non lo conosciamo.
 */
function mee_lang_lettori_codice_nostro( $codice ) {
	return mee_lang_lettori_codice_da_locale( (string) $codice );
}

/**
 * Il testo in lingua base di un testo con i marcatori di lingua, per le fonti
 * che li usano (WPGlobus, qTranslate). Il lettore SOLO calcola: la scrittura
 * sta nel motore dell'import (regola d'oro: i lettori non scrivono).
 *
 * @param string $fonte 'wpglobus' | 'qtranslatex'.
 * @param string $testo Il testo con i marcatori.
 * @return string|null Il testo in lingua base, null se la fonte non usa i marcatori.
 */
function mee_lang_lettore_testo_base( $fonte, $testo ) {
	$base = mee_lang_lettore_chiama( $fonte, 'testo_base', array( (string) $testo ) );

	return is_string( $base ) ? $base : null;
}

/** La fonte tiene le traduzioni dentro i testi con i marcatori? */
function mee_lang_lettore_usa_marcatori( $fonte ) {
	$lettori = mee_lang_lettori_funzioni();

	return isset( $lettori[ strtolower( trim( (string) $fonte ) ) ]['testo_base'] );
}
