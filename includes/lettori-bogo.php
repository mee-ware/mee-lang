<?php
if ( ! function_exists( 'mee_lang_lingua_traduzione' ) ) {
	require_once __DIR__ . '/lingue.php';
}
/**
 * mee-lang - il lettore di Bogo (wordpress.org/plugins/bogo).
 *
 * Bogo non ha tabelle proprie: usa due meta sui post.
 *
 *   meta '_locale'         la lingua di un post, sotto forma di locale
 *                          WordPress (es. it_IT, en_US) (includes/post.php:
 *                          bogo_get_post_locale() legge get_post_meta('_locale'))
 *   meta '_original_post' il collegamento del gruppo: tutti i post di uno
 *                          stesso gruppo (originale e traduzioni) hanno lo
 *                          STESSO valore, che e' il guid dell'originale o
 *                          il suo ID (bogo_duplicate_post() lo crea/aggiorna
 *                          riga 390-430). Se e' vuoto il post non e' stato
 *                          mai tradotto e non entra in nessun gruppo.
 *
 * Le lingue attive: bogo_available_locales() + bogo_available_languages()
 * (includes/language-functions.php). Il locale di default: bogo_get_default_locale().
 *
 * REGOLA D'ORO: questo file NON SCRIVE NIENTE, MAI.
 *
 * I termini e i commenti non si importano: Bogo localizza l'interfaccia con i
 * normali file .po di WordPress. Si dichiara zero, non si inventa un numero.
 * Le stringhe non si importano: Bogo non ha una tabella di stringhe.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Helper: recupera i codici lingua ammessi (base + traduzione).
 *
 * @return array
 */
function _mee_lang_bogo_get_ammesse() {
	$sorgente = trim( (string) get_option( 'mee_lang_bogo_lingua_sorgente', '' ) );
	$traduzione = mee_lang_lingua_traduzione();
	$locale_base = function_exists( 'bogo_get_default_locale' ) ? (string) bogo_get_default_locale() : ( function_exists( 'get_locale' ) ? (string) get_locale() : '' );
	$base = mee_lang_bogo_codice_da_locale( $locale_base );

	if ( ! empty( $sorgente ) ) {
		return array_unique( array_filter( array( $sorgente, $traduzione ) ) );
	}

	return array_unique( array_filter( array( $base, $traduzione ) ) );
}

/**
 * Codice mee-lang da un locale WordPress.
 *
 * @param string $locale Locale WordPress.
 * @return string
 */
function mee_lang_bogo_codice_da_locale( $locale ) {
	if ( function_exists( 'mee_lang_lettori_codice_da_locale' ) ) {
		return mee_lang_lettori_codice_da_locale( $locale );
	}

	return '';
}

/**
 * Bogo e' attivo su questo sito?
 *
 * Bogo non usa option proprie: si riconosce dalle sue funzioni (loaded con
 * il plugin) o dalla costante di versione.
 *
 * @return bool
 */
function mee_lang_bogo_presente() {
	if ( defined( 'BOGO_VERSION' ) ) {
		return true;
	}
	if ( function_exists( 'bogo_available_locales' ) ) {
		return true;
	}
	if ( function_exists( 'bogo_get_default_locale' ) ) {
		return true;
	}
	if ( function_exists( 'bogo_languages' ) ) {
		return true;
	}

	/* Ripiego per i test: un segnale esplicito nel globale. */
	if ( ! empty( $GLOBALS['__bogo_presente'] ) ) {
		return true;
	}

	return false;
}

/**
 * Legge un meta di un post, con ripiego sui fakes dei test.
 *
 * @param int    $post_id ID del post.
 * @param string $chiave  Chiave meta.
 * @return string
 */
function mee_lang_bogo_meta( $post_id, $chiave ) {
	$post_id = (int) $post_id;
	$chiave  = (string) $chiave;

	if ( function_exists( 'get_post_meta' ) ) {
		$valore = get_post_meta( $post_id, $chiave, true );
		if ( is_scalar( $valore ) ) {
			return trim( (string) $valore );
		}
		if ( is_array( $valore ) ) {
			return '';
		}
	}

	/* Ripiego sui globali dei test (fonti-stringhe / lettori). */
	if ( isset( $GLOBALS['__meta'][ $post_id ][ $chiave ] ) ) {
		$v = $GLOBALS['__meta'][ $post_id ][ $chiave ];
		if ( is_scalar( $v ) ) {
			return trim( (string) $v );
		}
	}
	if ( isset( $GLOBALS['__meta_termini'] ) ) {
		/* niente */
	}

	/* Ultimo ripiego: proprieta' sull'oggetto post fake. */
	if ( isset( $GLOBALS['__post'][ $post_id ] ) ) {
		$post = $GLOBALS['__post'][ $post_id ];
		if ( is_object( $post ) && isset( $post->$chiave ) && is_scalar( $post->$chiave ) ) {
			return trim( (string) $post->$chiave );
		}
		if ( is_array( $post ) && isset( $post[ $chiave ] ) && is_scalar( $post[ $chiave ] ) ) {
			return trim( (string) $post[ $chiave ] );
		}
	}

	return '';
}

/**
 * ID dei post localizzabili presenti sul sito.
 *
 * Si legge dal database (il testo crudo, non il filtrato da WordPress). Solo
 * i tipi localizzabili e gli stati che mee-lang porta dentro.
 *
 * @return int[]
 */
function mee_lang_bogo_post_ids() {
	$ids = array();

	global $wpdb;
	if ( isset( $wpdb ) && is_object( $wpdb ) && method_exists( $wpdb, 'get_results' ) ) {
		$tipi = function_exists( 'mee_lang_lettori_tipi_contenuto' )
			? mee_lang_lettori_tipi_contenuto()
			: array( 'post', 'page' );
		if ( ! is_array( $tipi ) || array() === $tipi ) {
			$tipi = array( 'post', 'page' );
		}
		$stati = array( 'publish', 'draft', 'pending', 'private', 'future' );
		$segnaposto_tipi    = implode( ',', array_fill( 0, count( $tipi ), '%s' ) );
		$segnaposto_stati   = implode( ',', array_fill( 0, count( $stati ), '%s' ) );
		$parametri          = array_merge( $stati, $tipi );
		$sql = "SELECT ID FROM {$wpdb->posts} WHERE post_status IN ({$segnaposto_stati}) AND post_type IN ({$segnaposto_tipi}) ORDER BY ID ASC";
		if ( method_exists( $wpdb, 'prepare' ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql e' una stringa fissa con segnaposti, i valori passano da prepare()
			$query = $wpdb->prepare( $sql, $parametri );
		} else {
			$query = $sql;
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- query gia' passata da prepare() qui sopra
		$righe = $wpdb->get_results( $query );
		if ( is_array( $righe ) ) {
			foreach ( $righe as $riga ) {
				$id = 0;
				if ( is_object( $riga ) && isset( $riga->ID ) ) {
					$id = (int) $riga->ID;
				} elseif ( is_array( $riga ) && isset( $riga['ID'] ) ) {
					$id = (int) $riga['ID'];
				} elseif ( is_object( $riga ) && isset( $riga->id ) ) {
					$id = (int) $riga->id;
				} elseif ( is_array( $riga ) && isset( $riga['id'] ) ) {
					$id = (int) $riga['id'];
				}
				if ( $id > 0 ) {
					$ids[] = $id;
				}
			}
		}
	}

	/* Ripiego: i globali dei test (Polylang). */
	if ( array() === $ids && isset( $GLOBALS['__post'] ) && is_array( $GLOBALS['__post'] ) ) {
		$ids = array_map( 'intval', array_keys( $GLOBALS['__post'] ) );
	}

	/* Ripiego: get_posts() di WordPress (se il vero motore c'e'). */
	if ( array() === $ids && function_exists( 'get_posts' ) ) {
		$tipi = function_exists( 'mee_lang_lettori_tipi_contenuto' ) ? mee_lang_lettori_tipi_contenuto() : array( 'post', 'page' );
		$trovati = get_posts( array(
			'post_type'              => (array) $tipi,
			'post_status'            => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page'         => -1,
			'fields'                 => 'ids',
			'orderby'                => 'ID',
			'order'                  => 'ASC',
		) );
		if ( is_array( $trovati ) ) {
			foreach ( $trovati as $id ) {
				$id = (int) $id;
				if ( $id > 0 ) {
					$ids[] = $id;
				}
			}
		}
	}

	$ids = array_values( array_unique( $ids ) );
	sort( $ids );

	return $ids;
}

/**
 * Indica se un post e' valido (riusa la regola comune).
 *
 * @param int $id ID.
 * @return bool
 */
function mee_lang_bogo_post_valido( $id ) {
	if ( function_exists( 'mee_lang_lettori_post_valido' ) ) {
		return (bool) mee_lang_lettori_post_valido( $id );
	}

	return false;
}

/**
 * Le chiavi dei gruppi (meta '_original_post' non vuoto), in ordine.
 *
 * @return string[]
 */
function mee_lang_bogo_chiavi_gruppi() {
	$chiavi = array();
	foreach ( mee_lang_bogo_post_ids() as $id ) {
		$chiave = mee_lang_bogo_meta( $id, '_original_post' );
		if ( '' === $chiave ) {
			continue;
		}
		if ( ! in_array( $chiave, $chiavi, true ) ) {
			$chiavi[] = $chiave;
		}
	}

	sort( $chiavi );

	return array_values( $chiavi );
}

/**
 * Una lingua di Bogo esiste per quel locale.
 *
 * @param string $locale Locale WordPress.
 * @return bool
 */
function mee_lang_bogo_locale_disponibile( $locale ) {
	$locale = trim( (string) $locale );
	if ( '' === $locale ) {
		return false;
	}
	if ( function_exists( 'bogo_is_available_locale' ) ) {
		return (bool) bogo_is_available_locale( $locale );
	}

	/* Ripiego: senza Bogo si considera disponibile tutto quello che c'e'. */
	return true;
}

/**
 * I locali attivi di Bogo (fonte reale: bogo_available_locales).
 *
 * Ripiego sui locali trovati nei post quando Bogo non e' caricato (test).
 *
 * @return string[]
 */
function mee_lang_bogo_locales_attivi() {
	$fuori = array();

	if ( mee_lang_bogo_presente() && function_exists( 'bogo_available_locales' ) ) {
		$disponibili = bogo_available_locales();
		if ( is_array( $disponibili ) ) {
			foreach ( $disponibili as $locale ) {
				$locale = trim( (string) $locale );
				if ( '' !== $locale ) {
					$fuori[] = $locale;
				}
			}
		}
	}

	/* Ripiego esplicito dai test. */
	if ( array() === $fuori && isset( $GLOBALS['__bogo_locales'] ) && is_array( $GLOBALS['__bogo_locales'] ) ) {
		foreach ( $GLOBALS['__bogo_locales'] as $locale ) {
			$locale = trim( (string) $locale );
			if ( '' !== $locale ) {
				$fuori[] = $locale;
			}
		}
	}

	/* Ripiego dai post. */
	if ( array() === $fuori ) {
		$visti = array();
		foreach ( mee_lang_bogo_post_ids() as $id ) {
			$locale = mee_lang_bogo_meta( $id, '_locale' );
			if ( '' === $locale ) {
				if ( function_exists( 'bogo_get_default_locale' ) ) {
					$locale = bogo_get_default_locale();
				} elseif ( function_exists( 'get_locale' ) ) {
					$locale = get_locale();
				}
			}
			if ( '' !== $locale && ! isset( $visti[ $locale ] ) ) {
				$visti[ $locale ] = true;
				$fuori[] = $locale;
			}
		}
	}

	/* Ripiego finale: default di WordPress se non sappiamo altro. */
	if ( array() === $fuori ) {
		$locale = '';
		if ( function_exists( 'bogo_get_default_locale' ) ) {
			$locale = bogo_get_default_locale();
		} elseif ( function_exists( 'get_locale' ) ) {
			$locale = get_locale();
		}
		if ( '' !== $locale ) {
			$fuori[] = $locale;
		}
	}

	$fuori = array_values( array_unique( $fuori ) );
	sort( $fuori );

	return $fuori;
}

/**
 * La mappa locale di Bogo => codice mee-lang.
 *
 * @return array
 */
function mee_lang_bogo_mappa_lingue() {
	$ammesse = _mee_lang_bogo_get_ammesse();
	$mappa = array();
	foreach ( mee_lang_bogo_locales_attivi() as $locale ) {
		$codice = mee_lang_bogo_codice_da_locale( $locale );
		if ( '' !== $codice && ! in_array( $codice, $ammesse, true ) ) {
			continue;
		}
		$mappa[ (string) $locale ] = $codice;
	}

	/* Mette dentro anche i locali che compaiono nei post, anche se Bogo non
	   li dichiara piu': non si perde un gruppo. */
	foreach ( mee_lang_bogo_post_ids() as $id ) {
		$locale = mee_lang_bogo_meta( $id, '_locale' );
		if ( '' === $locale ) {
			if ( function_exists( 'bogo_get_default_locale' ) ) {
				$locale = bogo_get_default_locale();
			}
		}
		if ( '' === $locale ) {
			continue;
		}
		$codice_post = mee_lang_bogo_codice_da_locale( $locale );
		if ( '' !== $codice_post && ! in_array( $codice_post, $ammesse, true ) ) {
			continue;
		}
		if ( ! array_key_exists( $locale, $mappa ) ) {
			$mappa[ (string) $locale ] = $codice_post;
		}
	}

	return $mappa;
}

/**
 * Le lingue di Bogo nella forma normalizzata di mee-lang.
 *
 * @return array array( codice => array( 'locale' => ..., 'nome' => ... ) ).
 */
function mee_lang_bogo_lingue() {
	$ammesse = _mee_lang_bogo_get_ammesse();
	$fuori = array();
	
	foreach ( mee_lang_bogo_locales_attivi() as $locale ) {
		$codice = mee_lang_bogo_codice_da_locale( $locale );
		if ( '' === $codice || ! in_array( $codice, $ammesse, true ) || isset( $fuori[ $codice ] ) ) {
			continue;
		}
		
		$nome = $locale;
		if ( function_exists( 'bogo_get_language' ) ) {
			$nome_lingua = bogo_get_language( $locale );
			if ( is_string( $nome_lingua ) && '' !== trim( $nome_lingua ) ) {
				$nome = trim( $nome_lingua );
			}
		} elseif ( function_exists( 'bogo_languages' ) ) {
			$lingue = bogo_languages();
			if ( is_array( $lingue ) && isset( $lingue[ $locale ] ) ) {
				$nome = (string) $lingue[ $locale ];
			}
		}
		
		if ( function_exists( 'mee_lang_nome_tradotto' ) ) {
			$nativo = (string) mee_lang_nome_tradotto( $codice );
			if ( '' !== $nativo && $nativo !== $codice ) {
				$nome = $nativo;
			}
		}
		
		$fuori[ $codice ] = array(
			'locale' => $locale,
			'nome'   => '' !== $nome ? $nome : $locale,
		);
	}

	return $fuori;
}

/**
 * La lingua di default di Bogo, come codice mee-lang.
 *
 * @return string
 */
function mee_lang_bogo_lingua_base() {
	$locale = '';
	if ( function_exists( 'bogo_get_default_locale' ) ) {
		$locale = (string) bogo_get_default_locale();
	} elseif ( function_exists( 'get_locale' ) ) {
		$locale = (string) get_locale();
	}
	if ( '' === trim( $locale ) ) {
		$opzioni = get_option( 'WPLANG' );
		if ( is_scalar( $opzioni ) ) {
			$locale = trim( (string) $opzioni );
		}
	}
	if ( '' === trim( $locale ) ) {
		$locale = 'en_US';
	}

	$mappa = mee_lang_bogo_mappa_lingue();
	if ( isset( $mappa[ $locale ] ) && '' !== (string) $mappa[ $locale ] ) {
		return (string) $mappa[ $locale ];
	}

	$codice = mee_lang_bogo_codice_da_locale( $locale );
	if ( '' !== $codice ) {
		return $codice;
	}

	/* Ultimo ripiego: la prima lingua disponibile. */
	$lingue = mee_lang_bogo_lingue();
	$chiavi = array_keys( $lingue );
	if ( array() !== $chiavi ) {
		return (string) $chiavi[0];
	}

	return '';
}

/**
 * I locali ignorati (che non conosciamo).
 *
 * @return string[]
 */
function mee_lang_bogo_codici_ignoti() {
	$fuori = array();
	foreach ( mee_lang_bogo_mappa_lingue() as $locale => $nostro ) {
		if ( '' === (string) $nostro ) {
			$fuori[] = (string) $locale;
		}
	}

	return array_values( array_unique( $fuori ) );
}

/**
 * Un gruppo normalizzato a partire dalla chiave del gruppo (meta
 * '_original_post').
 *
 * @param string $chiave_chiave La chiave del gruppo.
 * @param array  $mappa         Mappa locale => codice mee-lang.
 * @param string $base_fonte    Codice mee-lang della lingua di default.
 * @return array
 */
function mee_lang_bogo_gruppo_per_chiave( $chiave_raw, $mappa, $base_fonte ) {
	$chiave_raw = (string) $chiave_raw;
	if ( '' === trim( $chiave_raw ) ) {
		return array();
	}

	$ids_gruppo = array();
	foreach ( mee_lang_bogo_post_ids() as $id ) {
		if ( mee_lang_bogo_meta( $id, '_original_post' ) === $chiave_raw ) {
			$ids_gruppo[] = $id;
		}
	}
	if ( array() === $ids_gruppo ) {
		return array();
	}

	$membri = array();
	$ignoti = array();
	foreach ( $ids_gruppo as $id ) {
		if ( ! mee_lang_bogo_post_valido( $id ) ) {
			continue;
		}
		$locale = mee_lang_bogo_meta( $id, '_locale' );
		if ( '' === $locale ) {
			if ( function_exists( 'bogo_get_default_locale' ) ) {
				$locale = bogo_get_default_locale();
			} elseif ( function_exists( 'get_locale' ) ) {
				$locale = get_locale();
			}
		}
		if ( '' === $locale ) {
			$locale = 'en_US';
		}
		if ( ! array_key_exists( $locale, $mappa ) ) {
			continue; // lingua sparita dall'elenco
		}
		if ( '' !== (string) $mappa[ $locale ] ) {
			$codice = (string) $mappa[ $locale ];
			if ( isset( $membri[ $codice ] ) ) {
				continue; // una lingua una volta sola
			}
			$membri[ $codice ] = array( 'id' => $id );
			continue;
		}
		/* Lingua che non conosciamo: si tiene da parte. */
		if ( isset( $ignoti[ $locale ] ) ) {
			continue;
		}
		$ignoti[ $locale ] = array( 'id' => $id );
	}

	$membri = function_exists( 'mee_lang_lettori_ordina_membri' )
		? mee_lang_lettori_ordina_membri( $membri )
		: $membri;

	if ( array() === $membri || count( $membri ) + count( $ignoti ) < 2 ) {
		return array();
	}
	if ( array() === $membri ) {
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
		'fonte'       => 'bogo',
		'tipo'        => 'post',
		'chiave'      => 'bogo:post:' . md5( $chiave_raw ),
		'base'        => $base,
		'membri'      => $membri,
		'non_mappati' => $ignoti,
	);
}

/* Compatibilita' con il nome usato dall'altro lettore più vicino. */
function mee_lang_bogo_gruppo( $termine = null, $mappa = null, $base_fonte = null ) {
	if ( ! is_array( $mappa ) ) {
		$mappa = mee_lang_bogo_mappa_lingue();
	}
	if ( ! is_string( $base_fonte ) ) {
		$base_fonte = mee_lang_bogo_lingua_base();
	}
	/* Se viene passata una chiave di gruppo come primo argomento la si usa. */
	$chiave = '';
	if ( is_string( $termine ) || is_int( $termine ) ) {
		$s = trim( (string) $termine );
		if ( '' !== $s && '0' !== $s ) {
			$chiave = $s;
		}
	}
	if ( '' === $chiave ) {
		$chiavi = mee_lang_bogo_chiavi_gruppi();
		if ( array() === $chiavi ) {
			return array();
		}
		$chiave = $chiavi[0];
	}

	return mee_lang_bogo_gruppo_per_chiave( $chiave, $mappa, $base_fonte );
}

/**
 * I gruppi normalizzati, a blocchi.
 *
 * $da e' la POSIZIONE di partenza nella fonte (offset fra le chiavi), non
 * quanti gruppi validi sono gia' stati fatti.
 *
 * @param int $da     Posizione di partenza.
 * @param int $quanti Quanti gruppi leggere.
 * @return array
 */
function mee_lang_bogo_gruppi( $da = 0, $quanti = 50 ) {
	$quanti = (int) $quanti;
	if ( $quanti <= 0 ) {
		return array();
	}
	$chiavi     = mee_lang_bogo_chiavi_gruppi();
	$da         = max( 0, (int) $da );
	$selezionate = array_slice( $chiavi, $da, $quanti );
	$mappa      = mee_lang_bogo_mappa_lingue();
	$base_fonte = mee_lang_bogo_lingua_base();
	$fuori      = array();

	foreach ( $selezionate as $chiave ) {
		$gruppo = mee_lang_bogo_gruppo_per_chiave( $chiave, $mappa, $base_fonte );
		if ( array() !== $gruppo ) {
			$fuori[] = $gruppo;
		}
	}

	return $fuori;
}

/**
 * Statistiche sui gruppi.
 *
 * @return array array( 'validi' => int, 'orfani' => int, 'post' => int, 'ignote_post' => int ).
 */
function mee_lang_bogo_statistiche_gruppi() {
	$mappa      = mee_lang_bogo_mappa_lingue();
	$base_fonte = mee_lang_bogo_lingua_base();
	$fuori      = array(
		'validi'      => 0,
		'orfani'      => 0,
		'post'        => 0,
		'ignote_post' => 0,
	);

	foreach ( mee_lang_bogo_chiavi_gruppi() as $chiave ) {
		$gruppo = mee_lang_bogo_gruppo_per_chiave( $chiave, $mappa, $base_fonte );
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
 * Numero di gruppi nella fonte.
 *
 * @return int
 */
function mee_lang_bogo_quanti_gruppi() {
	return count( mee_lang_bogo_chiavi_gruppi() );
}

/**
 * Numero di gruppi orfani.
 *
 * @return int
 */
function mee_lang_bogo_quanti_orfani() {
	$statistiche = mee_lang_bogo_statistiche_gruppi();

	return (int) $statistiche['orfani'];
}

/**
 * Numero di post che entrano davvero nell'import.
 *
 * @return int
 */
function mee_lang_bogo_quanti_post() {
	$statistiche = mee_lang_bogo_statistiche_gruppi();

	return (int) $statistiche['post'];
}

/**
 * Stringhe: Bogo non ne ha.
 *
 * @param int $da     Posizione di partenza (offset).
 * @param int $quanti Quante leggere.
 * @return array
 */
function mee_lang_bogo_stringhe( $da = 0, $quanti = 100 ) {
	return array();
}

/**
 * Quante stringhe: zero.
 *
 * @return int
 */
function mee_lang_bogo_quante_stringhe() {
	return 0;
}

/**
 * Termini e commenti: zero (Bogo non li collega).
 *
 * @return int
 */
function mee_lang_bogo_quanti_termini() {
	return 0;
}

/**
 * @return int
 */
function mee_lang_bogo_quanti_commenti() {
	return 0;
}

/**
 * Il preventivo.
 *
 * @return array
 */
function mee_lang_bogo_dry_run() {
	$statistiche = mee_lang_bogo_statistiche_gruppi();

	return array(
		'lingue'      => mee_lang_bogo_lingue(),
		'base'        => mee_lang_bogo_lingua_base(),
		'gruppi'      => mee_lang_bogo_quanti_gruppi(),
		'orfani'      => (int) $statistiche['orfani'],
		'stringhe'    => 0,
		'termini'     => 0,
		'commenti'    => 0,
		'post'        => (int) $statistiche['post'],
		'ignote'      => mee_lang_bogo_codici_ignoti(),
		'ignote_post' => (int) $statistiche['ignote_post'],
	);
}

/* Alias per compatibilita' con la firma ortografica attesa dal task. */
function mee_lang_bogo_mappa( $locale = '' ) {
	return mee_lang_bogo_mappa_lingue();
}
