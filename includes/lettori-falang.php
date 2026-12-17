<?php
if ( ! function_exists( 'mee_lang_lingua_traduzione' ) ) {
	require_once __DIR__ . '/lingue.php';
}
/**
 * Lettore di Falang (Free): le traduzioni vivono dentro i meta della STESSA pagina.
 *
 * Falang non crea post alternativi per lingua. Come WPGlobus e qTranslate, i
 * campi tradotti sono tenuti dentro i meta del post, ma invece del testo con
 * i marcatori ({:it}...{:}) Falang scrive i campi interi con un prefisso del
 * locale: `_en_US_post_title`, `_en_US_post_content`, `_en_US_post_excerpt`.
 * Il testo crudo della lingua di base resta nelle colonne normali dei post.
 *
 * I nomi dei campi e dei prefissi vengono dal sorgente di Falang
 * (src/Falang/Core/Post.php, get_post_meta_translation() e Falang_Core::create_prefix():
 * `return '_' . $locale . '_'`).
 *
 * Il lettore estrae coppie originale/tradotto, una lingua alla volta, nello
 * stesso formato degli altri lettori di stringhe.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Indica se Falang e' attivo su questo sito. */
function mee_lang_falang_presente() {
	if ( function_exists( 'FALANG' ) ) {
		return true;
	}
	if ( function_exists( 'falang_languages_list' ) ) {
		return true;
	}
	if ( defined( 'FALANG_VERSION' ) ) {
		return true;
	}
	if ( class_exists( 'Falang\Core\Falang_Core' ) ) {
		return true;
	}
	$opzione = get_option( 'falang', null );
	if ( is_array( $opzione ) ) {
		return true;
	}
	if ( function_exists( 'taxonomy_exists' ) && function_exists( 'get_terms' ) && taxonomy_exists( 'term_language' ) ) {
		$termini = get_terms( array( 'taxonomy' => 'term_language', 'hide_empty' => false ) );
		if ( is_array( $termini ) ) {
			foreach ( $termini as $termine ) {
				$slug = is_object( $termine ) && isset( $termine->slug ) ? (string) $termine->slug : ( is_array( $termine ) && isset( $termine['slug'] ) ? (string) $termine['slug'] : '' );
				if ( 0 === strpos( $slug, 'falang_' ) ) {
					return true;
				}
			}
		}
	}

	return false;
}

/** Legge un campo da un elemento che puo' essere oggetto o array. */
function mee_lang_falang_campo( $elemento, $nomi ) {
	$nomi = (array) $nomi;
	foreach ( $nomi as $nome ) {
		if ( is_object( $elemento ) && isset( $elemento->$nome ) ) {
			$valore = $elemento->$nome;
			if ( is_scalar( $valore ) ) {
				return trim( (string) $valore );
			}
		}
		if ( is_array( $elemento ) && isset( $elemento[ $nome ] ) ) {
			$valore = $elemento[ $nome ];
			if ( is_scalar( $valore ) ) {
				return trim( (string) $valore );
			}
		}
	}

	return '';
}

/** Trasforma in array un valore che potrebbe essere serializzato. */
function mee_lang_falang_forse_serializzato( $valore ) {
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

/** Il locale di una lingua di Falang: anche quello dentro la description serializzata. */
function mee_lang_falang_locale_lingua( $elemento ) {
	$locale = mee_lang_falang_campo( $elemento, array( 'locale', 'language_locale', 'default_locale', 'wp_locale' ) );
	if ( '' !== $locale ) {
		return $locale;
	}
	$descrizione = mee_lang_falang_campo( $elemento, array( 'description' ) );
	$dati        = mee_lang_falang_forse_serializzato( $descrizione );
	if ( is_array( $dati ) && isset( $dati['locale'] ) && is_scalar( $dati['locale'] ) ) {
		return trim( (string) $dati['locale'] );
	}

	return '';
}

/** Gli oggetti lingua di Falang, qualunque sia la forma della fonte. */
function mee_lang_falang_oggetti_lingua() {
	if ( function_exists( 'falang_languages_list' ) ) {
		$lista = falang_languages_list( array() );
		if ( is_array( $lista ) ) {
			return array_values( $lista );
		}
	}
	if ( function_exists( 'Falang' ) ) {
		$core = FALANG();
		if ( is_object( $core ) && isset( $core->model ) && is_object( $core->model ) && method_exists( $core->model, 'get_languages_list' ) ) {
			$lista = $core->model->get_languages_list( array() );
			if ( is_array( $lista ) ) {
				return array_values( $lista );
			}
		}
	}
	if ( isset( $GLOBALS['falang_core'] ) && is_object( $GLOBALS['falang_core'] ) ) {
		$core = $GLOBALS['falang_core'];
		if ( isset( $core->model ) && is_object( $core->model ) && method_exists( $core->model, 'get_languages_list' ) ) {
			$lista = $core->model->get_languages_list( array() );
			if ( is_array( $lista ) ) {
				return array_values( $lista );
			}
		}
	}

	if ( function_exists( 'taxonomy_exists' ) && function_exists( 'get_terms' ) && taxonomy_exists( 'language' ) ) {
		$termini = get_terms( array( 'taxonomy' => 'language', 'hide_empty' => false ) );
		if ( is_array( $termini ) ) {
			return array_values( $termini );
		}
	}

	return array();
}

/** Indica se una lingua e' la predefinita di Falang. */
function mee_lang_falang_e_predefinita( $elemento, $predefinito_locale, $predefinito_slug ) {
	if ( is_object( $elemento ) && isset( $elemento->is_default ) && $elemento->is_default ) {
		return true;
	}
	if ( is_array( $elemento ) && ! empty( $elemento['is_default'] ) ) {
		return true;
	}
	if ( is_object( $elemento ) && isset( $elemento->default ) && $elemento->default ) {
		return true;
	}
	if ( is_array( $elemento ) && ! empty( $elemento['default'] ) ) {
		return true;
	}

	$slug = mee_lang_falang_campo( $elemento, array( 'slug', 'code', 'language_code', 'language', 'lingua' ) );
	if ( '' !== $predefinito_slug && $slug === $predefinito_slug ) {
		return true;
	}

	$locale = mee_lang_falang_locale_lingua( $elemento );
	if ( '' !== $predefinito_locale && $locale === $predefinito_locale ) {
		return true;
	}

	return false;
}

/** I dati (slug, locale, nome, predefinita) delle lingue di Falang. */
function mee_lang_falang_dati_lingue() {
	$fuori   = array();
	$opzioni = get_option( 'falang', array() );
	$opzioni = is_array( $opzioni ) ? $opzioni : array();
	$predefinito_locale = isset( $opzioni['default_language'] ) && is_scalar( $opzioni['default_language'] )
		? trim( (string) $opzioni['default_language'] )
		: '';
	$predefinito_slug = isset( $opzioni['default_lang'] ) && is_scalar( $opzioni['default_lang'] )
		? trim( (string) $opzioni['default_lang'] )
		: '';

	$predefinita_trovata = false;
	$raw = array();
	foreach ( mee_lang_falang_oggetti_lingua() as $elemento ) {
		$slug = mee_lang_falang_campo( $elemento, array( 'slug', 'code', 'language_code', 'language', 'lingua', 'term_slug' ) );
		if ( '' === $slug && is_object( $elemento ) && isset( $elemento->name ) ) {
			if ( function_exists( 'sanitize_title' ) ) {
				$slug = sanitize_title( (string) $elemento->name, '', '' );
			} else {
				$slug = strtolower( trim( preg_replace( '/[^a-z0-9]+/i', '-', (string) $elemento->name ), '-' ) );
			}
		}
		if ( '' === $slug ) {
			continue;
		}
		$locale = mee_lang_falang_locale_lingua( $elemento );
		/* Se Falang non da' un locale, lo slug non basta a mappare la lingua. */
		if ( '' === $locale ) {
			$locale = $slug;
		}
		$nome = mee_lang_falang_campo( $elemento, array( 'name', 'title', 'english_name', 'language_name', 'native_name', 'label' ) );
		if ( '' === $nome ) {
			$nome = $slug;
		}

		$predefinita = mee_lang_falang_e_predefinita( $elemento, $predefinito_locale, $predefinito_slug );
		if ( $predefinita ) {
			$predefinita_trovata = true;
		}

		$fuori[ $slug ] = array(
			'locale'      => $locale,
			'nome'        => $nome,
			'predefinita' => $predefinita,
		);
	}

	/* Se nessuna e' stata segnata predefinita, si usa il locale (o lo slug) del
	   default dell'opzione; se non c'e', la prima della lista. E' un ripiego
	   dichiarato, non una scelta dell'utente. */
	if ( ! $predefinita_trovata && array() !== $fuori ) {
		$seguita = false;
		if ( '' !== $predefinito_locale || '' !== $predefinito_slug ) {
			foreach ( $fuori as $slug => $dato ) {
				if ( ( '' !== $predefinito_locale && $dato['locale'] === $predefinito_locale )
					|| ( '' !== $predefinito_slug && $slug === $predefinito_slug ) ) {
					$fuori[ $slug ]['predefinita'] = true;
					$seguita = true;
					break;
				}
			}
		}
		if ( ! $seguita ) {
			$prima = (string) array_key_first( $fuori );
			$fuori[ $prima ]['predefinita'] = true;
		}
	}

	/* Mostra il nome nativo se il traduttore delle lingue c'e'. */
	foreach ( $fuori as $slug => $dato ) {
		if ( function_exists( 'mee_lang_nome_tradotto' ) ) {
			$nativo = (string) mee_lang_nome_tradotto( mee_lang_lettori_codice_da_locale( $dato['locale'] ) );
			if ( '' !== $nativo && $nativo !== mee_lang_lettori_codice_da_locale( $dato['locale'] ) ) {
				$fuori[ $slug ]['nome'] = $nativo;
			}
		}
	}

	return $fuori;
}

/** Helper: trova lo slug di Falang dato un codice mee-lang. */
function mee_lang_falang_slug_da_codice( $codice_cercato ) {
	foreach ( mee_lang_falang_dati_lingue() as $slug => $dato ) {
		if ( mee_lang_falang_codice_nostro( $dato['locale'] ) === $codice_cercato ) {
			return $slug;
		}
	}
	return '';
}

/** Restituisce i codici delle lingue configurate (base + una traduzione). */
function mee_lang_falang_lingue() {
	$dati        = mee_lang_falang_dati_lingue();
	$base_slug   = mee_lang_falang_lingua_base();
	$trad_codice = mee_lang_lingua_traduzione();
	$scelta      = trim( (string) get_option( 'mee_lang_falang_lingua_sorgente', '' ) );

	$scelto = '';
	if ( '' !== $scelta && isset( $dati[ $scelta ] ) ) {
		$scelto = $scelta;
	} else {
		foreach ( $dati as $slug => $dato ) {
			if ( $slug !== $base_slug && mee_lang_falang_codice_nostro( $dato['locale'] ) === $trad_codice ) {
				$scelto = $slug;
				break;
			}
		}
	}

	$fuori = array();
	if ( isset( $dati[ $base_slug ] ) ) {
		$fuori[ $base_slug ] = array(
			'locale' => $dati[ $base_slug ]['locale'],
			'nome'   => $dati[ $base_slug ]['nome'],
		);
	}
	if ( '' !== $scelto && $scelto !== $base_slug && isset( $dati[ $scelto ] ) ) {
		$fuori[ $scelto ] = array(
			'locale' => $dati[ $scelto ]['locale'],
			'nome'   => $dati[ $scelto ]['nome'],
		);
	}

	return $fuori;
}

/** Restituisce la lingua predefinita di Falang come codice di fonte. */
function mee_lang_falang_lingua_base() {
	$dati = mee_lang_falang_dati_lingue();
	foreach ( $dati as $slug => $dato ) {
		if ( ! empty( $dato['predefinita'] ) ) {
			return (string) $slug;
		}
	}
	if ( array() !== $dati ) {
		$chiavi = array_keys( $dati );
		return (string) reset( $chiavi );
	}

	$opzioni = get_option( 'falang', array() );
	$opzioni = is_array( $opzioni ) ? $opzioni : array();
	if ( isset( $opzioni['default_lang'] ) && is_scalar( $opzioni['default_lang'] ) ) {
		return trim( (string) $opzioni['default_lang'] );
	}
	if ( isset( $opzioni['default_language'] ) && is_scalar( $opzioni['default_language'] ) ) {
		/* Il default e' espresso come locale: si cerca lo slug che lo porta. */
		foreach ( $dati as $slug => $dato ) {
			if ( isset( $dato['locale'] ) && (string) $dato['locale'] === trim( (string) $opzioni['default_language'] ) ) {
				return (string) $slug;
			}
		}
	}

	return '';
}

/** Restituisce la mappa slug di Falang => codice mee-lang (vuoto se non la conosciamo). */
function mee_lang_falang_mappa_lingue() {
	$mappa = array();
	foreach ( mee_lang_falang_lingue() as $slug => $dato ) {
		$locale = is_array( $dato ) && isset( $dato['locale'] ) ? (string) $dato['locale'] : '';
		$mappa[ (string) $slug ] = mee_lang_falang_codice_nostro( $locale );
		if ( '' === $mappa[ (string) $slug ] ) {
			$mappa[ (string) $slug ] = mee_lang_falang_codice_nostro( (string) $slug );
		}
	}

	return $mappa;
}

/** Vecchia mappa, tenuta per chi la usa. */
function mee_lang_falang_mappa_codici() {
	return mee_lang_falang_mappa_lingue();
}

/** Il codice mee-lang di una lingua di Falang (locale o slug). */
function mee_lang_falang_codice_nostro( $codice ) {
	if ( ! function_exists( 'mee_lang_lettori_codice_nostro' ) ) {
		return '';
	}
	$codice = trim( (string) $codice );
	if ( '' === $codice ) {
		return '';
	}
	$mappato = mee_lang_lettori_codice_nostro( $codice );
	if ( '' !== $mappato ) {
		return $mappato;
	}
	/* Ripiego: alcuni siti scrivono il locale minuscolo (en_us). */
	return mee_lang_lettori_codice_da_locale( str_replace( '-', '_', $codice ) );
}

/** Falang non collega post alternativi. */
function mee_lang_falang_gruppi() {
	return array();
}
/** Numero di gruppi sempre zero. */
function mee_lang_falang_quanti_gruppi() {
	return 0;
}
/** Falang non produce gruppi orfani. */
function mee_lang_falang_orfani() {
	return array();
}
/** Numero di orfani sempre zero. */
function mee_lang_falang_quanti_orfani() {
	return 0;
}

/**
 * Estrae coppie originale/tradotto da UN post di Falang.
 *
 * I campi traducibili di Falang sono quelli che il plugin tiene in meta con il
 * prefisso del locale. Qui si legge il titolo, il contenuto e il riassunto.
 */
function mee_lang_falang_estrai_post( $post, $lingue = null, $base = null ) {
	$post_id = 0;
	$riga    = array();
	if ( is_object( $post ) ) {
		$post_id = isset( $post->ID ) ? (int) $post->ID : ( isset( $post->id ) ? (int) $post->id : 0 );
		$riga    = $post;
	} elseif ( is_array( $post ) ) {
		$post_id = isset( $post['ID'] ) ? (int) $post['ID'] : ( isset( $post['id'] ) ? (int) $post['id'] : 0 );
		$riga    = (object) $post;
	}
	if ( $post_id <= 0 ) {
		return array();
	}
	if ( ! is_array( $lingue ) || array() === $lingue ) {
		$lingue = array_keys( mee_lang_falang_lingue() );
	}
	if ( null === $base ) {
		$base = mee_lang_falang_lingua_base();
	}
	$base = (string) $base;
	if ( '' === $base && ! empty( $lingue ) ) {
		$base = (string) $lingue[0];
	}

	$dati = mee_lang_falang_dati_lingue();
	$record = array();
	foreach ( array( 'post_title', 'post_content', 'post_excerpt' ) as $campo ) {
		$originale = isset( $riga->$campo ) ? (string) $riga->$campo : '';
		if ( '' === trim( $originale ) ) {
			continue;
		}
		foreach ( $lingue as $slug ) {
			$slug = (string) $slug;
			if ( $slug === $base || ! isset( $dati[ $slug ] ) ) {
				continue;
			}
			$locale = isset( $dati[ $slug ]['locale'] ) ? (string) $dati[ $slug ]['locale'] : '';
			if ( '' === $locale ) {
				continue;
			}
			$chiave    = '_' . $locale . '_' . $campo;
			$tradotto  = get_post_meta( $post_id, $chiave, true );
			if ( is_array( $tradotto ) || is_object( $tradotto ) ) {
				continue;
			}
			$tradotto = (string) $tradotto;
			if ( '' === trim( $tradotto ) ) {
				continue;
			}
			foreach ( mee_lang_lettori_coppie( $originale, $tradotto ) as $coppia ) {
				$record[] = array(
					'originale' => $coppia['originale'],
					'tradotto'  => $coppia['tradotto'],
					'lingua_da' => $base,
					'lingua_a'  => $slug,
				);
			}
		}
	}

	return $record;
}

/** Raccoglie TUTTE le coppie originale/tradotto dei contenuti pubblicati. */
function mee_lang_falang_raccogli() {
	if ( ! mee_lang_falang_presente() || ! function_exists( 'mee_lang_lettori_contenuti_pubblicati' ) ) {
		return array();
	}
	$lingue = array_keys( mee_lang_falang_lingue() );
	if ( empty( $lingue ) ) {
		return array();
	}
	$base = mee_lang_falang_lingua_base();
	if ( '' === $base && ! empty( $lingue ) ) {
		$base = (string) $lingue[0];
	}

	$record = array();
	foreach ( mee_lang_lettori_contenuti_pubblicati() as $post ) {
		if ( ! is_object( $post ) && ! is_array( $post ) ) {
			continue;
		}
		$record = array_merge( $record, mee_lang_falang_estrai_post( $post, $lingue, $base ) );
	}

	return $record;
}

/** Conta tutte le coppie presenti. */
function mee_lang_falang_quante_stringhe() {
	return count( mee_lang_falang_raccogli() );
}

/**
 * Le stringhe tradotte nella forma del motore dell'import: ($da, $quanti),
 * con $da = posizione di partenza.
 */
function mee_lang_falang_stringhe( $da = 0, $quanti = 100 ) {
	$da     = max( 0, (int) $da );
	$quanti = (int) $quanti;
	if ( $quanti <= 0 ) {
		return array();
	}

	return array_slice( mee_lang_falang_raccogli(), $da, $quanti );
}

/** Calcola un preventivo con i conteggi per lingua. */
function mee_lang_falang_dry_run() {
	$per_lingua = array();
	$base       = mee_lang_falang_lingua_base();
	foreach ( mee_lang_falang_lingue() as $slug => $dato ) {
		if ( (string) $slug === $base ) {
			continue;
		}
		$per_lingua[ (string) $slug ] = array( 'totale' => 0 );
	}
	$record = mee_lang_falang_raccogli();
	foreach ( $record as $riga ) {
		if ( isset( $riga['lingua_a'] ) && isset( $per_lingua[ $riga['lingua_a'] ] ) ) {
			$per_lingua[ $riga['lingua_a'] ]['totale']++;
		}
	}

	$mappa = mee_lang_falang_mappa_lingue();
	$ignote = array();
	foreach ( $mappa as $slug => $codice ) {
		if ( '' === $codice && isset( $per_lingua[ $slug ] ) ) {
			$ignote[] = (string) $slug;
		}
	}

	return array(
		'lingue'      => array_keys( $per_lingua ),
		'base'        => $base,
		'gruppi'      => 0,
		'orfani'      => 0,
		'stringhe'    => count( $record ),
		'termini'     => 0,
		'commenti'    => 0,
		'post'        => 0,
		'ignote'      => $ignote,
		'ignote_post' => 0,
		'per_lingua'  => $per_lingua,
	);
}
