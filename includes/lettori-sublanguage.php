<?php
if ( ! function_exists( 'mee_lang_lingua_traduzione' ) ) {
	require_once __DIR__ . '/lingue.php';
}
/**
 * mee-lang - il lettore di Sublanguage (wordpress.org/plugins/sublanguage).
 *
 * Sublanguage NON crea post alternativi per lingua: tiene le traduzioni come
 * meta del post (o del termine) con un prefisso fatto col codice della lingua,
 * per esempio `_it_post_title`, `_it_post_content`. Il post stesso e' nella
 * lingua "main". Qui si leggono quelle traduzioni e si restituiscono come
 * stringhe, nella stessa forma degli altri lettori (WPGlobus, TranslatePress).
 *
 * Le lingue sono post di tipo "language": post_name = codice della lingua,
 * post_content = locale (es. it_IT), post_title = nome.
 *
 * REGOLA D'ORO: questo file NON SCRIVE NIENTE. Le chiavi dei meta hanno la
 * forma `_slug_` piu' il campo: `create_prefix()` di Sublanguage restituisce
 * proprio `'_' . $slug . '_'`.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Helper per trovare lo slug di una lingua dato il codice mee-lang.
 *
 * @param string $codice Codice mee-lang.
 * @return string|null
 */
function mee_lang_subl_slug_da_codice( $codice ) {
	foreach ( mee_lang_subl_lingue_posts() as $lingua ) {
		$slug   = trim( (string) mee_lang_subl_campo( $lingua, 'post_name' ) );
		$locale = mee_lang_subl_locale_lingua( $lingua );
		if ( mee_lang_subl_codice_da_locale( $locale ) === $codice ) {
			return $slug;
		}
	}
	return null;
}

/**
 * L'oggetto Sublanguage attivo, se c'e'.
 *
 * @return object|null
 */
function mee_lang_subl_oggetto() {
	if ( isset( $GLOBALS['sublanguage'] ) && is_object( $GLOBALS['sublanguage'] ) && method_exists( $GLOBALS['sublanguage'], 'get_languages' ) ) {
		return $GLOBALS['sublanguage'];
	}

	return null;
}

/**
 * Sublanguage e' presente su questo sito?
 *
 * @return bool
 */
function mee_lang_subl_presente() {
	if ( class_exists( 'Sublanguage_core' ) ) {
		return true;
	}
	if ( null !== mee_lang_subl_oggetto() ) {
		return true;
	}
	$opzioni = get_option( 'sublanguage', null );
	if ( is_array( $opzioni ) ) {
		return true;
	}
	if ( function_exists( 'post_type_exists' ) && post_type_exists( 'language' ) ) {
		return true;
	}

	$lingue = mee_lang_subl_lingue_posts();

	return is_array( $lingue ) && array() !== $lingue;
}

/**
 * Le opzioni di Sublanguage (l'option 'sublanguage').
 *
 * @return array
 */
function mee_lang_subl_opzioni() {
	$opzioni = get_option( 'sublanguage', array() );

	return is_array( $opzioni ) ? $opzioni : array();
}

/**
 * I post di tipo "language" (le lingue definite dal plugin).
 *
 * @return array
 */
function mee_lang_subl_lingue_posts() {
	$oggetto = mee_lang_subl_oggetto();
	if ( null !== $oggetto ) {
		$ris = $oggetto->get_languages();
		if ( is_array( $ris ) ) {
			return array_values( $ris );
		}
	}

	global $wpdb;
	if ( ! isset( $wpdb ) || ! is_object( $wpdb ) || ! method_exists( $wpdb, 'get_results' ) ) {
		return array();
	}
	/* post_status IN (...) come il vero SQL di Sublanguage, che accetta
	   solo le lingue pubblicate o in bozza. */
	$segnaposto = '%s, %s';
	$sql        = "SELECT ID, post_name, post_title, post_content, post_excerpt, post_status, post_type, menu_order FROM {$wpdb->posts} WHERE post_type = %s AND post_status IN (%s, %s) ORDER BY menu_order ASC, ID ASC";
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery -- lettura, segnaposto %s per tutti i valori
	$righe = $wpdb->get_results( $wpdb->prepare( $sql, 'language', 'publish', 'draft' ) );

	if ( ! is_array( $righe ) ) {
		return array();
	}

	$fuori = array();
	foreach ( $righe as $riga ) {
		if ( ! is_object( $riga ) && ! is_array( $riga ) ) {
			continue;
		}
		$tipo = mee_lang_subl_campo( $riga, 'post_type' );
		if ( '' !== $tipo && 'language' !== (string) $tipo ) {
			continue;
		}
		$fuori[] = $riga;
	}

	return $fuori;
}

/**
 * Legge un campo da un termine o post, con la chiave giusta.
 *
 * @param mixed  $elemento Termine o post.
 * @param string $campo    Nome del campo.
 * @return mixed
 */
function mee_lang_subl_campo( $elemento, $campo ) {
	$campo = (string) $campo;
	if ( is_object( $elemento ) ) {
		if ( isset( $elemento->$campo ) ) {
			return $elemento->$campo;
		}
	} elseif ( is_array( $elemento ) ) {
		if ( isset( $elemento[ $campo ] ) ) {
			return $elemento[ $campo ];
		}
	}

	return '';
}

/**
 * Il codice mee-lang che corrisponde a un locale, con lo smistatore o senza.
 *
 * @param string $locale Locale WordPress, es. pt_BR.
 * @return string
 */
function mee_lang_subl_codice_da_locale( $locale ) {
	if ( function_exists( 'mee_lang_lettori_codice_da_locale' ) ) {
		return mee_lang_lettori_codice_da_locale( $locale );
	}

	return '';
}

/**
 * Il locale di una lingua, dal suo post.
 *
 * @param mixed $lingua Post language.
 * @return string
 */
function mee_lang_subl_locale_lingua( $lingua ) {
	$locale = (string) mee_lang_subl_campo( $lingua, 'post_content' );

	return trim( $locale );
}

/**
 * Il nome di una lingua, dal suo post.
 *
 * @param mixed  $lingua Post language.
 * @param string $codice Codice mee-lang (usato come ripiego).
 * @return string
 */
function mee_lang_subl_nome_lingua( $lingua, $codice ) {
	$nome = trim( (string) mee_lang_subl_campo( $lingua, 'post_title' ) );

	return '' !== $nome ? $nome : (string) $codice;
}

/**
 * ID della lingua "main" (quella di partenza), se dichiarata.
 *
 * @param string $chiave 'main' oppure 'default'.
 * @return int
 */
function mee_lang_subl_id_lingua( $chiave = 'main' ) {
	$opzioni = mee_lang_subl_opzioni();
	$chiave  = (string) $chiave;
	if ( isset( $opzioni[ $chiave ] ) && is_scalar( $opzioni[ $chiave ] ) ) {
		return (int) $opzioni[ $chiave ];
	}

	return 0;
}

/**
 * La lingua di partenza, come codice sorgente (slug).
 *
 * @return string
 */
function mee_lang_subl_lingua_base() {
	$lingue   = mee_lang_subl_lingue_posts();
	$main_id  = mee_lang_subl_id_lingua( 'main' );
	if ( 0 === $main_id ) {
		$main_id = mee_lang_subl_id_lingua( 'default' );
	}

	if ( $main_id > 0 ) {
		foreach ( $lingue as $lingua ) {
			$id = (int) mee_lang_subl_campo( $lingua, 'ID' );
			if ( $id === $main_id ) {
				$slug = trim( (string) mee_lang_subl_campo( $lingua, 'post_name' ) );
				if ( '' !== $slug ) {
					return $slug;
				}
			}
		}
	}

	if ( array() !== $lingue ) {
		$prima = reset( $lingue );
		$slug  = trim( (string) mee_lang_subl_campo( $prima, 'post_name' ) );
		if ( '' !== $slug ) {
			return $slug;
		}
	}

	return '';
}

/**
 * I codici sorgente delle lingue configurate (slug delle lingue).
 *
 * @return array
 */
function mee_lang_subl_lingue() {
	$base_slug = mee_lang_subl_lingua_base();
	if ( '' === $base_slug ) {
		return array();
	}

	$lingue_attive = array( $base_slug );
	$sorgente_scelta = trim( (string) get_option( 'mee_lang_subl_lingua_sorgente', '' ) );

	if ( ! empty( $sorgente_scelta ) ) {
		$lingue_attive[] = $sorgente_scelta;
	} else {
		$traduzione_codice = mee_lang_lingua_traduzione();
		$slug_traduzione = mee_lang_subl_slug_da_codice( $traduzione_codice );
		if ( null !== $slug_traduzione && $slug_traduzione !== $base_slug ) {
			$lingue_attive[] = $slug_traduzione;
		}
	}

	return array_unique( $lingue_attive );
}

/**
 * Dati delle lingue (nome, locale, quale e' la base).
 *
 * @return array
 */
function mee_lang_subl_dati_lingue() {
	$dati     = array();
	$base_id  = mee_lang_subl_id_lingua( 'main' );
	if ( 0 === $base_id ) {
		$base_id = mee_lang_subl_id_lingua( 'default' );
	}

	foreach ( mee_lang_subl_lingue_posts() as $lingua ) {
		$slug = trim( (string) mee_lang_subl_campo( $lingua, 'post_name' ) );
		if ( '' === $slug ) {
			continue;
		}
		$locale   = mee_lang_subl_locale_lingua( $lingua );
		$nome     = (string) mee_lang_subl_campo( $lingua, 'post_title' );
		$id       = (int) mee_lang_subl_campo( $lingua, 'ID' );
		$dati[ $slug ] = array(
			'nome'        => '' !== trim( $nome ) ? trim( $nome ) : $slug,
			'locale'      => $locale,
			'predefinita' => $base_id > 0 && $id === $base_id,
		);
	}

	return $dati;
}

/**
 * Locale di una lingua partendo dal suo slug.
 *
 * @param string $slug Slug della lingua sorgente.
 * @return string
 */
function mee_lang_subl_locale_per_slug( $slug ) {
	$slug = trim( (string) $slug );
	if ( '' === $slug ) {
		return '';
	}
	foreach ( mee_lang_subl_lingue_posts() as $lingua ) {
		if ( trim( (string) mee_lang_subl_campo( $lingua, 'post_name' ) ) === $slug ) {
			return mee_lang_subl_locale_lingua( $lingua );
		}
	}

	return '';
}

/**
 * Il codice mee-lang di una lingua di Sublanguage. Vuoto se non la conosciamo.
 *
 * @param string $codice Slug della lingua sorgente (o locale).
 * @return string
 */
function mee_lang_subl_codice_nostro( $codice ) {
	$codice = trim( (string) $codice );
	if ( '' === $codice ) {
		return '';
	}
	$locale = mee_lang_subl_locale_per_slug( $codice );
	if ( '' === $locale ) {
		$locale = $codice;
	}

	return mee_lang_subl_codice_da_locale( $locale );
}

/**
 * La mappa slug => codice mee-lang.
 *
 * @return array
 */
function mee_lang_subl_mappa_codici() {
	$mappa = array();
	foreach ( mee_lang_subl_lingue() as $lingua ) {
		$mappa[ $lingua ] = mee_lang_subl_codice_nostro( $lingua );
	}

	return $mappa;
}

/**
 * La mappa codice Sublanguage => codice mee-lang (come la usano i lettori).
 *
 * @return array
 */
function mee_lang_subl_mappa_lingue() {
	return mee_lang_subl_mappa_codici();
}

/**
 * Sublanguage non ha post alternativi per lingua.
 */
function mee_lang_subl_gruppi( $da = 0, $quanti = 50 ) {
	return array();
}

function mee_lang_subl_quanti_gruppi() {
	return 0;
}

function mee_lang_subl_orfani() {
	return array();
}

function mee_lang_subl_quanti_orfani() {
	return 0;
}

/**
 * Tutte le coppie originale/traduzione dei contenuti pubblicati.
 *
 * Per ogni post e ogni lingua non di base si leggono i meta `_slug_post_title`,
 * `_slug_post_content` e `_slug_post_excerpt` (questi i nomi che usa il plugin:
 * create_prefix() restituisce `'_' . $slug . '_'`).
 */
function mee_lang_subl_raccogli() {
	if ( ! mee_lang_subl_presente() ) {
		return array();
	}
	if ( ! function_exists( 'mee_lang_lettori_contenuti_pubblicati' ) ) {
		return array();
	}

	$base    = mee_lang_subl_lingua_base();
	$lingue  = mee_lang_subl_lingue();
	$campi   = array( 'post_title', 'post_content', 'post_excerpt' );
	$records = array();

	foreach ( $lingue as $lingua ) {
		if ( $lingua === $base ) {
			continue;
		}
		$prefisso = '_' . $lingua . '_';
		foreach ( mee_lang_lettori_contenuti_pubblicati() as $post ) {
			if ( ! is_object( $post ) && ! is_array( $post ) ) {
				continue;
			}
			$id = (int) mee_lang_subl_campo( $post, 'ID' );
			if ( $id <= 0 ) {
				continue;
			}
			foreach ( $campi as $campo ) {
				$originale = trim( (string) mee_lang_subl_campo( $post, $campo ) );
				if ( '' === $originale ) {
					continue;
				}
				$tradotto = '';
				if ( function_exists( 'get_post_meta' ) ) {
					$tradotto = (string) get_post_meta( $id, $prefisso . $campo, true );
				}
				$tradotto = trim( $tradotto );
				if ( '' === $tradotto || $tradotto === $originale ) {
					continue;
				}
				if ( function_exists( 'mee_lang_lettori_coppie' ) ) {
					foreach ( mee_lang_lettori_coppie( $originale, $tradotto ) as $coppia ) {
						$records[] = array(
							'originale' => (string) $coppia['originale'],
							'tradotto'  => (string) $coppia['tradotto'],
							'lingua_da' => $base,
							'lingua_a'  => $lingua,
						);
					}
				} else {
					$records[] = array(
						'originale' => $originale,
						'tradotto'  => $tradotto,
						'lingua_da' => $base,
						'lingua_a'  => $lingua,
					);
				}
			}
		}
	}

	return $records;
}

function mee_lang_subl_stringhe( $da = 0, $quanti = 100 ) {
	$da     = max( 0, (int) $da );
	$quanti = (int) $quanti;
	if ( $quanti <= 0 ) {
		return array();
	}

	return array_slice( mee_lang_subl_raccogli(), $da, $quanti );
}

function mee_lang_subl_quante_stringhe() {
	return count( mee_lang_subl_raccogli() );
}

function mee_lang_subl_dry_run() {
	$base       = mee_lang_subl_lingua_base();
	$per_lingua = array();
	foreach ( mee_lang_subl_lingue() as $lingua ) {
		if ( $lingua !== $base ) {
			$per_lingua[ $lingua ] = array( 'totale' => 0 );
		}
	}
	$record = mee_lang_subl_raccogli();
	foreach ( $record as $riga ) {
		if ( isset( $riga['lingua_a'] ) && isset( $per_lingua[ $riga['lingua_a'] ] ) ) {
			$per_lingua[ $riga['lingua_a'] ]['totale']++;
		}
	}
	$ignote = array();
	foreach ( mee_lang_subl_mappa_codici() as $codice => $nostro ) {
		if ( '' === (string) $nostro ) {
			$ignote[] = $codice;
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
