<?php
if ( ! function_exists( 'mee_lang_lingua_traduzione' ) ) {
	require_once __DIR__ . '/lingue.php';
}
/**
 * mee-lang - il lettore di Polylang.
 *
 * Polylang NON ha tabelle proprie: usa le tassonomie e le option di
 * WordPress. Nomi presi dal sorgente di Polylang (non da un blog):
 *
 *   tassonomia 'language'           la lingua di un post (slug = codice),
 *                                   collegata con wp_term_relationships
 *                                   (object_id = ID del post)
 *   tassonomia 'term_language'      la lingua di un termine
 *   tassonomia 'post_translations'  il gruppo di traduzione dei post: la
 *                                   description del termine contiene un array
 *                                   SERIALIZZATO codice => ID del post
 *                                   (src/translated-post.php:55, nel modello
 *                                   src/Model/...: maybe_serialize())
 *   tassonomia 'term_translations'  il gruppo dei termini (stessa forma)
 *   option 'polylang'               le impostazioni, con 'default_lang'
 *
 * Il LOCALE di una lingua: Polylang lo tiene nel campo description del
 * termine della tassonomia 'language', dentro un array serializzato con la
 * chiave 'locale' (prova nel sorgente: src/Model/Languages.php:976
 * build_metas() scrive array( 'locale' => ..., 'rtl' => ..., 'flag_code' => ... )
 * e src/language-factory.php:98 lo rilegge con maybe_unserialize()).
 * Qui si prova PRIMA il term meta '_locale' (come chiede il compito) e, se non
 * c'e', la description: cosi' l'import legge le lingue sia su un Polylang che
 * usa il meta, sia su quello vero che usa la description. Se anche la
 * description non dice niente, quella lingua non si mappa e si conta fra le
 * ignorate: non si indovina mai.
 *
 * REGOLA D'ORO: questo file NON SCRIVE NIENTE, MAI. Nessun update, insert o
 * delete: la tassonomia di Polylang e' la rete di sicurezza del cliente.
 *
 * I TERMINI E I COMMENTI NON SI IMPORTANO: si contano e basta. Polylang non
 * collega i commenti a una lingua (si dichiara 0, non si inventa un numero) e
 * mee-lang non ha ancora un modello per i termini.
 *
 * LE STRINGHE NON SI IMPORTANO: Polylang traduce le stringhe dell'interfaccia
 * con i normali file .po di WordPress (gettext). Non c'e' nessuna tabella da
 * leggere, quindi qui non c'e' niente da portare da noi.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Helper: recupera la lingua sorgente configurata o la deduce.
 *
 * @return string Codice lingua mee-lang.
 */
function mee_lang_pll_get_lingua_sorgente() {
	$sorgente = trim( (string) get_option( 'mee_lang_pll_lingua_sorgente', '' ) );
	if ( ! empty( $sorgente ) ) {
		return $sorgente;
	}
	$traduzione = mee_lang_lingua_traduzione();
	$base       = mee_lang_pll_lingua_base();
	return ( $base !== $traduzione ) ? $base : '';
}

/**
 * Il codice mee-lang che corrisponde a un locale, con lo smistatore o senza.
 *
 * @param string $locale Locale WordPress, es. pt_BR.
 * @return string
 */
function mee_lang_pll_codice_da_locale( $locale ) {
	if ( function_exists( 'mee_lang_lettori_codice_da_locale' ) ) {
		return mee_lang_lettori_codice_da_locale( $locale );
	}

	return '';
}

/**
 * Le impostazioni di Polylang (l'option 'polylang').
 *
 * @return array
 */
function mee_lang_pll_impostazioni() {
	$opzioni = get_option( 'polylang', array() );

	return is_array( $opzioni ) ? $opzioni : array();
}

/**
 * Una tassonomia di Polylang esiste su questo sito?
 *
 * @param string $tassonomia Nome della tassonomia.
 * @return bool
 */
function mee_lang_pll_tassonomia_presente( $tassonomia ) {
	$tassonomia = (string) $tassonomia;
	if ( function_exists( 'taxonomy_exists' ) ) {
		return (bool) taxonomy_exists( $tassonomia );
	}
	/* Ripiego: senza taxonomy_exists() si chiede direttamente ai termini.
	   Una tassonomia che non esiste non ha termini. */
	$termini = mee_lang_pll_termini( $tassonomia, 0, 1 );

	return array() !== $termini;
}

/**
 * Polylang e' attivo su questo sito?
 *
 * Servono tutte e due le cose: l'option 'polylang' (Polylang c'e' stato) e la
 * tassonomia 'language' (le lingue ci sono davvero).
 *
 * @return bool
 */
function mee_lang_pll_presente() {
	$opzioni = get_option( 'polylang', false );
	if ( false === $opzioni ) {
		return false;
	}

	return mee_lang_pll_tassonomia_presente( 'language' );
}

/**
 * I termini di una tassonomia, con i limiti se servono.
 *
 * Se la tassonomia non esiste WordPress torna WP_Error: qui si torna un array
 * vuoto e non muore niente.
 *
 * @param string $tassonomia Nome della tassonomia.
 * @param int    $da         Posizione di partenza nella fonte (offset, 0 = tutti).
 * @param int    $quanti     Quanti termini leggere (0 = tutti).
 * @return array
 */
function mee_lang_pll_termini( $tassonomia, $da = 0, $quanti = 0 ) {
	if ( ! function_exists( 'get_terms' ) ) {
		return array();
	}
	$argomenti = array(
		'taxonomy'   => (string) $tassonomia,
		'hide_empty' => false,
		'orderby'    => 'term_id',
		'order'      => 'ASC',
	);
	if ( (int) $quanti > 0 ) {
		$argomenti['offset'] = max( 0, (int) $da );
		$argomenti['number'] = (int) $quanti;
	}

	$termini = get_terms( $argomenti );
	if ( function_exists( 'is_wp_error' ) && is_wp_error( $termini ) ) {
		return array();
	}

	return is_array( $termini ) ? array_values( $termini ) : array();
}

/**
 * Il valore di un campo di un termine (Polylang usa oggetti, ma non si sa mai).
 *
 * @param mixed  $termine Termine (oggetto o array).
 * @param string $campo   Nome del campo.
 * @return string
 */
function mee_lang_pll_campo( $termine, $campo ) {
	if ( is_object( $termine ) && isset( $termine->$campo ) ) {
		return (string) $termine->$campo;
	}
	if ( is_array( $termine ) && isset( $termine[ $campo ] ) ) {
		return (string) $termine[ $campo ];
	}

	return '';
}

/**
 * L'ID del termine.
 *
 * @param mixed $termine Termine (oggetto o array).
 * @return int
 */
function mee_lang_pll_termine_id( $termine ) {
	if ( is_object( $termine ) && isset( $termine->term_id ) ) {
		return (int) $termine->term_id;
	}
	if ( is_array( $termine ) && isset( $termine['term_id'] ) ) {
		return (int) $termine['term_id'];
	}

	return 0;
}

/**
 * Trasforma in array un valore che potrebbe essere serializzato.
 *
 * La description di Polylang contiene un array serializzato. Se non e' un
 * array (stringa semplice, testo rotto, serializzazione di un oggetto) si
 * torna un array vuoto e il gruppo si scarta: mai un fatal.
 *
 * @param mixed $valore Valore grezzo dal database.
 * @return array
 */
function mee_lang_pll_forse_serializzato( $valore ) {
	if ( is_array( $valore ) ) {
		return $valore;
	}
	if ( ! is_string( $valore ) || '' === trim( $valore ) ) {
		return array();
	}
	if ( ! function_exists( 'maybe_unserialize' ) ) {
		return array();
	}
	$dati = maybe_unserialize( $valore );

	return is_array( $dati ) ? $dati : array();
}

/**
 * Il locale di un termine della tassonomia 'language'.
 *
 * Prima il term meta '_locale', poi la description (dove Polylang lo scrive
 * davvero, vedi l'intestazione del file).
 *
 * @param mixed $termine Termine lingua.
 * @return string Locale WordPress, es. en_US ('' se non si sa).
 */
function mee_lang_pll_locale_termine( $termine ) {
	$id = mee_lang_pll_termine_id( $termine );
	if ( $id > 0 && function_exists( 'get_term_meta' ) ) {
		$locale = (string) get_term_meta( $id, '_locale', true );
		if ( '' !== trim( $locale ) ) {
			return trim( $locale );
		}
	}

	$descrizione = mee_lang_pll_campo( $termine, 'description' );
	$dati        = mee_lang_pll_forse_serializzato( $descrizione );
	if ( isset( $dati['locale'] ) && '' !== trim( (string) $dati['locale'] ) ) {
		return trim( (string) $dati['locale'] );
	}
	/* Polylang molto vecchio (< 1.2) teneva il locale nella description
	   cosi' com'e', senza serializzare. */
	if ( '' !== trim( $descrizione ) && preg_match( '/^[a-z]{2,3}(_[A-Za-z]{2,4})?$/', trim( $descrizione ) ) ) {
		return trim( $descrizione );
	}

	return '';
}

/**
 * Le lingue di Polylang: i termini della tassonomia 'language'.
 *
 * @return array
 */
function mee_lang_pll_termini_lingua() {
	return mee_lang_pll_termini( 'language', 0, 0 );
}

/**
 * Il nome da mostrare per una lingua: il nome nella lingua stessa.
 *
 * @param string $codice Codice mee-lang.
 * @param string $nome   Nome del termine in Polylang (ripiego).
 * @return string
 */
function mee_lang_pll_nome_lingua( $codice, $nome ) {
	if ( function_exists( 'mee_lang_nome_tradotto' ) ) {
		$nativo = (string) mee_lang_nome_tradotto( $codice );
		if ( '' !== $nativo && $nativo !== $codice ) {
			return $nativo;
		}
	}

	return (string) $nome;
}

/**
 * La mappa slug della lingua => codice mee-lang, passando dal LOCALE.
 *
 * Lo slug di Polylang e' il codice che finisce nell'indirizzo ('en', 'de',
 * 'br'...): puo' non avere niente a che vedere con la lingua vera. Il locale
 * invece la dice tutta, quindi si passa da li' (pt_BR diventa pt-br, non
 * "br" e non "pt").
 *
 * @return array
 */
function mee_lang_pll_mappa_lingue() {
	$mappa = array();
	foreach ( mee_lang_pll_termini_lingua() as $termine ) {
		$slug = mee_lang_pll_campo( $termine, 'slug' );
		if ( '' === $slug ) {
			continue;
		}
		$codice = mee_lang_pll_codice_da_locale( mee_lang_pll_locale_termine( $termine ) );
		if ( '' === $codice ) {
			/* Ripiego: nessun locale leggibile, si prova lo slug cosi' com'e'
			   (uno slug che e' gia' un nostro codice, es. 'de', vale). */
			$codice = mee_lang_pll_codice_da_locale( $slug );
		}
		$mappa[ $slug ] = $codice;
	}

	/* Free bilingue: solo la lingua del sito e quella di traduzione. */
	$coppia_mappa  = mee_lang_import_coppia( 'polylang', array( 'seconda' => mee_lang_lingua_traduzione() ) );
	$ammesse_mappa = array( $coppia_mappa['base'], $coppia_mappa['seconda'] );
	foreach ( $mappa as $slug_mappa => $codice_mappa ) {
		$corto_mappa = strtolower( substr( (string) $slug_mappa, 0, 2 ) );
		if ( ! in_array( $codice_mappa, $ammesse_mappa, true ) && ! ( '' === $codice_mappa && ( in_array( $corto_mappa, $ammesse_mappa, true ) || in_array( (string) $slug_mappa, $ammesse_mappa, true ) ) ) ) {
			unset( $mappa[ $slug_mappa ] );
		}
	}

	return $mappa;
}

/**
 * Le lingue di Polylang nella forma normalizzata di mee-lang.
 *
 * @return array array( codice => array( 'locale' => ..., 'nome' => ... ) ).
 */
function mee_lang_pll_lingue() {
	$sorgente = mee_lang_pll_get_lingua_sorgente();
	$traduzione = mee_lang_lingua_traduzione();
	$ammesse = array_filter( array( $sorgente, $traduzione ) );
	
	$fuori = array();
	foreach ( mee_lang_pll_termini_lingua() as $termine ) {
		$slug    = mee_lang_pll_campo( $termine, 'slug' );
		$locale  = mee_lang_pll_locale_termine( $termine );
		$codice  = mee_lang_pll_codice_da_locale( $locale );
		if ( '' === $codice ) {
			$codice = mee_lang_pll_codice_da_locale( $slug );
		}
		if ( '' === $codice || ! in_array( $codice, $ammesse, true ) ) {
			continue;
		}
		$fuori[ $codice ] = array(
			'locale' => $locale,
			'nome'   => mee_lang_pll_nome_lingua( $codice, mee_lang_pll_campo( $termine, 'name' ) ),
		);
	}

	return $fuori;
}

/**
 * La lingua di default di Polylang, come codice mee-lang ('' se non si sa).
 *
 * @return string
 */
function mee_lang_pll_lingua_base() {
	$opzioni = mee_lang_pll_impostazioni();
	$slug    = isset( $opzioni['default_lang'] ) ? (string) $opzioni['default_lang'] : '';
	if ( '' === $slug ) {
		return '';
	}
	$mappa = mee_lang_pll_mappa_lingue();

	return isset( $mappa[ $slug ] ) ? (string) $mappa[ $slug ] : '';
}

/**
 * Gli slug di lingua che non sappiamo mappare (il pannello li fa scegliere).
 *
 * @return array
 */
function mee_lang_pll_codici_ignoti() {
	$fuori = array();
	foreach ( mee_lang_pll_mappa_lingue() as $slug => $nostro ) {
		if ( '' === $nostro ) {
			$fuori[] = (string) $slug;
		}
	}

	return array_values( array_unique( $fuori ) );
}

/* -------------------------------------------------------------------------
 * I gruppi di traduzione dei post
 * ---------------------------------------------------------------------- */

/**
 * Quanti gruppi di traduzione ha Polylang.
 *
 * @return int
 */
function mee_lang_pll_quanti_gruppi() {
	if ( ! function_exists( 'get_terms' ) ) {
		return 0;
	}
	$quanti = get_terms(
		array(
			'taxonomy'   => 'post_translations',
			'hide_empty' => false,
			'fields'     => 'count',
		)
	);
	if ( function_exists( 'is_wp_error' ) && is_wp_error( $quanti ) ) {
		return 0;
	}
	if ( is_numeric( $quanti ) ) {
		return (int) $quanti;
	}

	return count( mee_lang_pll_termini( 'post_translations', 0, 0 ) );
}

/**
 * Un post si puo' importare? (usare la regola comune dello smistatore)
 *
 * @param int $id ID del post.
 * @return bool
 */
function mee_lang_pll_post_valido( $id ) {
	if ( function_exists( 'mee_lang_lettori_post_valido' ) ) {
		return (bool) mee_lang_lettori_post_valido( $id );
	}

	return false;
}

/**
 * I membri nell'ordine delle lingue di mee-lang.
 *
 * @param array $membri array( codice => array( 'id' => int ) ).
 * @return array
 */
function mee_lang_pll_ordina_membri( $membri ) {
	if ( function_exists( 'mee_lang_lettori_ordina_membri' ) ) {
		return mee_lang_lettori_ordina_membri( $membri );
	}

	return $membri;
}

/**
 * Un gruppo normalizzato a partire da un termine di 'post_translations'.
 *
 * La description del termine contiene l'array serializzato codice => ID. Se
 * non e' un array (testo rotto, serializzazione di un oggetto) il gruppo si
 * scarta e si conta fra gli orfani: mai un fatal.
 *
 * Come per WPML, i membri la cui lingua non conosciamo NON si buttano piu':
 * finiscono in `non_mappati`, con la chiave = slug della lingua di Polylang
 * (e' quello che il modulo del pannello manda e quello che la mappa
 * confermata usa). Un codice ASSENTE dalla mappa (lingua sparita) si salta
 * come prima: li' non si sa nemmeno che lingua sia.
 *
 * La soglia conta anche gli ignoti, ma senza nemmeno UNA lingua nostra il
 * gruppo resta un orfano: non si saprebbe quale e' la base.
 *
 * @param mixed  $termine    Termine della tassonomia 'post_translations'.
 * @param array  $mappa      Mappa slug => codice mee-lang.
 * @param string $base_fonte Codice mee-lang della lingua di default.
 * @return array
 */
function mee_lang_pll_gruppo( $termine, $mappa, $base_fonte ) {
	$coppie = mee_lang_pll_forse_serializzato( mee_lang_pll_campo( $termine, 'description' ) );
	if ( array() === $coppie ) {
		return array();
	}

	$membri  = array();
	$ignoti  = array();
	foreach ( $coppie as $slug => $id ) {
		$slug = (string) $slug;
		$id   = (int) $id;
		if ( '' === $slug || $id <= 0 ) {
			continue;
		}
		/* Il post deve esistere per entrambi gli elenchi: un ID fantasma non
		   entra ne' fra i mappati ne' fra le lingue ignote. */
		if ( ! mee_lang_pll_post_valido( $id ) ) {
			continue; /* il post non c'e' o e' nel cestino */
		}
		if ( ! array_key_exists( $slug, $mappa ) ) {
			continue; /* lingua sparita dall'elenco di Polylang: non si inventa */
		}
		if ( '' !== (string) $mappa[ $slug ] ) {
			$codice = (string) $mappa[ $slug ];
			if ( isset( $membri[ $codice ] ) ) {
				continue; /* una lingua una volta sola */
			}
			$membri[ $codice ] = array( 'id' => $id );
			continue;
		}
		/* Lingua che non conosciamo: si tiene da parte, non si indovina. */
		if ( isset( $ignoti[ $slug ] ) ) {
			continue; /* una lingua una volta sola, anche qui */
		}
		$ignoti[ $slug ] = array( 'id' => $id );
	}

	$membri = mee_lang_pll_ordina_membri( $membri );
	if ( array() === $membri || count( $membri ) + count( $ignoti ) < 2 ) {
		return array();
	}

	if ( function_exists( 'mee_lang_lettori_base_gruppo' ) ) {
		$base = mee_lang_lettori_base_gruppo( $membri, $base_fonte );
	} else {
		$chiavi = array_keys( $membri );
		$base   = array( 'lingua' => (string) $chiavi[0], 'id' => (int) $membri[ $chiavi[0] ]['id'] );
	}
	if ( array() === $base ) {
		return array();
	}

	return array(
		'fonte'       => 'polylang',
		'tipo'        => 'post',
		'chiave'      => 'polylang:term:' . mee_lang_pll_termine_id( $termine ),
		'base'        => $base,
		'membri'      => $membri,
		'non_mappati' => $ignoti,
	);
}

/**
 * I gruppi normalizzati, a blocchi.
 *
 * $da e' la POSIZIONE di partenza nella fonte (offset passato a get_terms),
 * non quanti gruppi validi sono gia' stati fatti: fra un blocco e l'altro ci
 * sono gli avanzi.
 *
 * @param int $da     Posizione di partenza nella fonte (offset).
 * @param int $quanti Quanti gruppi leggere.
 * @return array
 */
function mee_lang_pll_gruppi( $da = 0, $quanti = 50 ) {
	$quanti = (int) $quanti;
	if ( $quanti <= 0 ) {
		return array();
	}
	$mappa      = mee_lang_pll_mappa_lingue();
	$base_fonte = mee_lang_pll_lingua_base();
	$fuori      = array();

	foreach ( mee_lang_pll_termini( 'post_translations', max( 0, (int) $da ), $quanti ) as $termine ) {
		$gruppo = mee_lang_pll_gruppo( $termine, $mappa, $base_fonte );
		if ( array() !== $gruppo ) {
			$fuori[] = $gruppo;
		}
	}

	return $fuori;
}

/**
 * Un giro solo su tutti i gruppi: quanti validi, quanti orfani, quanti post.
 *
 * Stessa soglia del gruppo (mappati piu' ignoti >= 2, con almeno un mappato):
 * se no il preventivo direbbe un numero e l'import ne farebbe un altro. In
 * `post` entrano anche le pagine dietro le lingue ignote; `ignote_post` dice
 * quante sono.
 *
 * @return array array( 'validi' => int, 'orfani' => int, 'post' => int, 'ignote_post' => int ).
 */
function mee_lang_pll_statistiche_gruppi() {
	$mappa      = mee_lang_pll_mappa_lingue();
	$base_fonte = mee_lang_pll_lingua_base();
	$fuori      = array(
		'validi'      => 0,
		'orfani'      => 0,
		'post'        => 0,
		'ignote_post' => 0,
	);

	foreach ( mee_lang_pll_termini( 'post_translations', 0, 0 ) as $termine ) {
		$gruppo = mee_lang_pll_gruppo( $termine, $mappa, $base_fonte );
		if ( array() === $gruppo ) {
			$fuori['orfani']++;
			continue;
		}
		$fuori['validi']++;
		$fuori['post'] += count( $gruppo['membri'] ) + count( $gruppo['non_mappati'] );
		$fuori['ignote_post'] += count( $gruppo['non_mappati'] );
	}

	return $fuori;
}

/**
 * Quanti gruppi si buttano perche' hanno meno di due post veri.
 *
 * @return int
 */
function mee_lang_pll_quanti_orfani() {
	$statistiche = mee_lang_pll_statistiche_gruppi();

	return (int) $statistiche['orfani'];
}

/**
 * Quanti post entrano davvero nell'import (membri dei gruppi validi).
 *
 * @return int
 */
function mee_lang_pll_quanti_post() {
	$statistiche = mee_lang_pll_statistiche_gruppi();

	return (int) $statistiche['post'];
}

/**
 * Quanti termini tradotti ha Polylang (si contano, NON si importano).
 *
 * Si contano gli ID dentro le description dei gruppi di 'term_translations':
 * e' il numero di termini che Polylang tiene collegati fra loro.
 *
 * @return int
 */
function mee_lang_pll_quanti_termini() {
	$visti = array();
	foreach ( mee_lang_pll_termini( 'term_translations', 0, 0 ) as $termine ) {
		$coppie = mee_lang_pll_forse_serializzato( mee_lang_pll_campo( $termine, 'description' ) );
		foreach ( $coppie as $id ) {
			$id = (int) $id;
			if ( $id > 0 ) {
				$visti[ $id ] = true;
			}
		}
	}

	return count( $visti );
}

/* [31/10/2026] Ordine del titolare: «translated categories MUST BE IMPORTED».
   Polylang tiene i termini tradotti nei gruppi della tassonomia 'term_translations':
   la description e' l'array serializzato slug della lingua => term_id. Stessa forma
   dei gruppi di termini di WPML (mee_lang_wpml_gruppo_termini), cosi' l'import li
   adotta con lo stesso codice. */

/** Le tassonomie dei termini che si importano, come per WPML. */
function mee_lang_pll_tassonomie_termini() {
	return array( 'category', 'post_tag', 'product_cat', 'product_tag' );
}

/** Un gruppo normalizzato a partire da un termine di 'term_translations'. */
function mee_lang_pll_gruppo_termini( $termine, $mappa, $base_fonte ) {
	$coppie = mee_lang_pll_forse_serializzato( mee_lang_pll_campo( $termine, 'description' ) );
	if ( array() === $coppie || ! function_exists( 'get_term' ) ) {
		return array();
	}
	$membri = array();
	$ignoti = array();
	foreach ( $coppie as $slug => $id ) {
		$slug = (string) $slug;
		$id   = (int) $id;
		if ( '' === $slug || $id <= 0 || ! array_key_exists( $slug, $mappa ) ) {
			continue;
		}
		$vero = get_term( $id );
		if ( ! $vero || ( function_exists( 'is_wp_error' ) && is_wp_error( $vero ) ) || ! in_array( (string) $vero->taxonomy, mee_lang_pll_tassonomie_termini(), true ) ) {
			continue;
		}
		$dati = array( 'id' => $id, 'tassonomia' => (string) $vero->taxonomy );
		if ( '' !== (string) $mappa[ $slug ] ) {
			$codice = (string) $mappa[ $slug ];
			if ( ! isset( $membri[ $codice ] ) ) {
				$membri[ $codice ] = $dati;
			}
		} elseif ( ! isset( $ignoti[ $slug ] ) ) {
			$ignoti[ $slug ] = $dati;
		}
	}
	if ( array() === $membri || count( $membri ) + count( $ignoti ) < 2 ) {
		return array();
	}
	$membri = mee_lang_pll_ordina_membri( $membri );
	$base   = function_exists( 'mee_lang_lettori_base_gruppo' ) ? mee_lang_lettori_base_gruppo( $membri, $base_fonte ) : array();
	if ( array() === $base ) {
		$chiavi = array_keys( $membri );
		$base   = array( 'lingua' => (string) $chiavi[0], 'id' => (int) $membri[ $chiavi[0] ]['id'] );
	}
	return array(
		'fonte'       => 'polylang',
		'tipo'        => 'termine',
		'chiave'      => 'polylang:termgroup:' . mee_lang_pll_termine_id( $termine ),
		'base'        => $base,
		'membri'      => $membri,
		'non_mappati' => $ignoti,
	);
}

/** I gruppi di termini a blocchi; $da e' la posizione nella fonte. */
function mee_lang_pll_gruppi_termini( $da = 0, $quanti = 50 ) {
	$mappa = mee_lang_pll_mappa_lingue();
	$base  = mee_lang_pll_lingua_base();
	$fuori = array();
	foreach ( mee_lang_pll_termini( 'term_translations', max( 0, (int) $da ), max( 1, (int) $quanti ) ) as $termine ) {
		$gruppo = mee_lang_pll_gruppo_termini( $termine, $mappa, $base );
		if ( $gruppo ) {
			$fuori[] = $gruppo;
		}
	}
	return $fuori;
}

/** Quanti gruppi di termini ci sono nella fonte (per sapere quando si e' finito). */
function mee_lang_pll_quanti_gruppi_termini() {
	return count( mee_lang_pll_termini( 'term_translations', 0, 0 ) );
}

/**
 * Quanti commenti tradotti ha Polylang: zero.
 *
 * Polylang non collega i commenti a una lingua. Non si inventa un numero: si
 * dichiara zero.
 *
 * @return int
 */
function mee_lang_pll_quanti_commenti() {
	return 0;
}

/**
 * Le stringhe tradotte di Polylang: nessuna.
 *
 * Polylang traduce l'interfaccia con i file .po di WordPress (gettext): non
 * c'e' nessuna tabella di stringhe da leggere. Stessa firma di WPML, cosi' lo
 * smistatore non deve sapere che fonte sta guardando: `$da` e' la posizione di
 * partenza nella fonte (offset), non quante stringhe sono gia' state fatte.
 *
 * @param int $da     Posizione di partenza nella fonte (offset).
 * @param int $quanti Quante stringhe leggere.
 * @return array
 */
function mee_lang_pll_stringhe( $da = 0, $quanti = 100 ) {
	return array();
}

/**
 * Quante stringhe tradotte ha Polylang: zero (vedi mee_lang_pll_stringhe()).
 *
 * @return int
 */
function mee_lang_pll_quante_stringhe() {
	return 0;
}

/* -------------------------------------------------------------------------
 * Il preventivo
 * ---------------------------------------------------------------------- */

/**
 * Cosa si porterebbe dentro da questo sito, PRIMA di scrivere qualsiasi cosa.
 *
 * Stessa forma del dry-run di WPML, con 'stringhe' a 0: cosi' il pannello non
 * deve sapere che fonte sta guardando. termini e commenti si contano e basta.
 * `ignote_post` sta in coda, come nell'altro lettore.
 *
 * @return array
 */
function mee_lang_pll_dry_run() {
	$statistiche = mee_lang_pll_statistiche_gruppi();

	return array(
		'lingue'      => mee_lang_pll_lingue(),
		'base'        => mee_lang_pll_lingua_base(),
		'gruppi'      => mee_lang_pll_quanti_gruppi(),
		'orfani'      => (int) $statistiche['orfani'],
		'stringhe'    => 0,
		'termini'     => mee_lang_pll_quanti_termini(),
		'commenti'    => mee_lang_pll_quanti_commenti(),
		'post'        => (int) $statistiche['post'],
		'ignote'      => mee_lang_pll_codici_ignoti(),
		'ignote_post' => (int) $statistiche['ignote_post'],
	);
}
