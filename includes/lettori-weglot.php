<?php
/**
 * Lettore di Weglot: riconosce il plugin e legge le sue lingue. Le traduzioni
 * vere vivono sui server di Weglot: il loro API pubblico (/translate) traduce
 * solo i testi che gli si mandano e non c'e' un endpoint di esportazione.
 * Si implementa la parte che e' possibile in casa: riconoscimento, lingue e,
 * se presenti, gli eventuali dati della cache locale. Fonte API:
 * https://developers.weglot.com/api-reference/1.0.md
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Indica se Weglot e' presente nel sito. */
function mee_lang_wg2_presente() {
	if ( ! empty( $GLOBALS['__wg2_presente'] ) || ! empty( $GLOBALS['__weglot_presente'] ) ) {
		return true;
	}
	if ( defined( 'WEGLOT_VERSION' ) || defined( 'WEGLOT_NAME' ) || defined( 'WEGLOT_SLUG' ) ) {
		return true;
	}
	if ( function_exists( 'weglot_get_service' ) ) {
		return true;
	}
	if ( defined( 'WEGLOT_SLUG' ) ) {
		return true;
	}
	$impostazioni = mee_lang_wg2_impostazioni();
	if ( is_array( $impostazioni ) && array() !== $impostazioni ) {
		return true;
	}

	return false;
}

/** Restituisce le impostazioni di Weglot. */
function mee_lang_wg2_impostazioni() {
	if ( function_exists( 'weglot_get_options' ) ) {
		$opzioni = weglot_get_options();
		if ( is_array( $opzioni ) && array() !== $opzioni ) {
			return $opzioni;
		}
	}
	foreach ( array( '__wg2_opzioni', '__weglot_opzioni' ) as $globale ) {
		if ( isset( $GLOBALS[ $globale ] ) && is_array( $GLOBALS[ $globale ] ) ) {
			return $GLOBALS[ $globale ];
		}
	}
	foreach ( array( 'weglot-translate', 'weglot-translate-v3', 'weglot' ) as $nome ) {
		$opzioni = get_option( $nome, null );
		if ( is_array( $opzioni ) ) {
			return $opzioni;
		}
	}

	return array();
}

/** Restituisce i codici delle lingue configurate. */
function mee_lang_wg2_lingue() {
	if ( function_exists( 'weglot_get_original_language' ) && function_exists( 'weglot_get_destination_languages' ) ) {
		$lingue = array();
		$base   = trim( (string) weglot_get_original_language() );
		if ( '' !== $base ) {
			$lingue[] = $base;
		}
		$destinazioni = weglot_get_destination_languages();
		if ( is_array( $destinazioni ) ) {
			foreach ( $destinazioni as $codice ) {
				if ( is_scalar( $codice ) ) {
					$codice = trim( (string) $codice );
					if ( '' !== $codice && ! in_array( $codice, $lingue, true ) ) {
						$lingue[] = $codice;
					}
				}
			}
		}
		if ( array() !== $lingue ) {
			return array_values( array_unique( $lingue ) );
		}
	}
	if ( ! mee_lang_wg2_presente() ) {
		if ( isset( $GLOBALS['__wg2_lingue'] ) && is_array( $GLOBALS['__wg2_lingue'] ) ) {
			return array_values( array_unique( $GLOBALS['__wg2_lingue'] ) );
		}

		return array();
	}
	if ( isset( $GLOBALS['__wg2_lingue'] ) && is_array( $GLOBALS['__wg2_lingue'] ) ) {
		return array_values( array_unique( $GLOBALS['__wg2_lingue'] ) );
	}

	$impostazioni = mee_lang_wg2_impostazioni();
	$lingue       = array();
	if ( isset( $impostazioni['language_from'] ) && is_scalar( $impostazioni['language_from'] ) ) {
		$base = trim( (string) $impostazioni['language_from'] );
		if ( '' !== $base && ! in_array( $base, $lingue, true ) ) {
			$lingue[] = $base;
		}
	} elseif ( isset( $impostazioni['original_language'] ) && is_scalar( $impostazioni['original_language'] ) ) {
		$base = trim( (string) $impostazioni['original_language'] );
		if ( '' !== $base && ! in_array( $base, $lingue, true ) ) {
			$lingue[] = $base;
		}
	}

	if ( isset( $impostazioni['languages'] ) && is_array( $impostazioni['languages'] ) ) {
		foreach ( $impostazioni['languages'] as $chiave => $valore ) {
			if ( is_int( $chiave ) && is_array( $valore ) && isset( $valore['language_to'] ) ) {
				$codice = $valore['language_to'];
			} elseif ( is_int( $chiave ) ) {
				$codice = is_scalar( $valore ) ? $valore : '';
			} else {
				$codice = is_array( $valore ) && isset( $valore['language_to'] ) ? $valore['language_to'] : $chiave;
			}
			if ( ! is_scalar( $codice ) ) {
				continue;
			}
			$codice = trim( (string) $codice );
			if ( '' === $codice || 'active' === strtolower( $codice ) ) {
				continue;
			}
			if ( ! in_array( $codice, $lingue, true ) ) {
				$lingue[] = $codice;
			}
		}
	}
	if ( isset( $impostazioni['destination_language'] ) && is_array( $impostazioni['destination_language'] ) ) {
		foreach ( $impostazioni['destination_language'] as $dato ) {
			if ( is_array( $dato ) && isset( $dato['language_to'] ) && is_scalar( $dato['language_to'] ) ) {
				$codice = trim( (string) $dato['language_to'] );
				if ( '' !== $codice && ! in_array( $codice, $lingue, true ) ) {
					$lingue[] = $codice;
				}
			} elseif ( is_scalar( $dato ) ) {
				$codice = trim( (string) $dato );
				if ( '' !== $codice && ! in_array( $codice, $lingue, true ) ) {
					$lingue[] = $codice;
				}
			}
		}
	}
	if ( empty( $lingue ) ) {
		$lingue = isset( $GLOBALS['__wg2_lingue'] ) && is_array( $GLOBALS['__wg2_lingue'] )
			? $GLOBALS['__wg2_lingue']
			: array();
	}

	return array_values( array_unique( array_filter( array_map( 'strval', $lingue ) ) ) );
}

/** Restituisce la lingua di default della fonte. */
function mee_lang_wg2_lingua_base() {
	if ( function_exists( 'weglot_get_original_language' ) ) {
		$base = trim( (string) weglot_get_original_language() );
		if ( '' !== $base ) {
			return $base;
		}
	}
	if ( ! empty( $GLOBALS['__wg2_base'] ) && is_scalar( $GLOBALS['__wg2_base'] ) ) {
		return trim( (string) $GLOBALS['__wg2_base'] );
	}
	$impostazioni = mee_lang_wg2_impostazioni();
	if ( isset( $impostazioni['language_from'] ) && is_scalar( $impostazioni['language_from'] ) ) {
		return trim( (string) $impostazioni['language_from'] );
	}
	if ( isset( $impostazioni['original_language'] ) && is_scalar( $impostazioni['original_language'] ) ) {
		return trim( (string) $impostazioni['original_language'] );
	}
	$lingue = mee_lang_wg2_lingue();
	if ( ! empty( $lingue ) ) {
		return (string) $lingue[0];
	}

	return '';
}

/** Il codice mee-lang di una lingua di Weglot; vuoto se non la conosciamo. */
function mee_lang_wg2_codice_nostro( $codice ) {
	$codice = trim( (string) $codice );
	if ( '' === $codice ) {
		return '';
	}
	$disponibili = function_exists( 'mee_lang_lingue_disponibili' ) ? mee_lang_lingue_disponibili() : array();

	if ( isset( $disponibili[ $codice ] ) ) {
		return $codice;
	}
	$minuscolo = strtolower( $codice );
	if ( isset( $disponibili[ $minuscolo ] ) ) {
		return $minuscolo;
	}
	$sostituito = strtolower( str_replace( '_', '-', $codice ) );
	if ( isset( $disponibili[ $sostituito ] ) ) {
		return $sostituito;
	}

	if ( function_exists( 'mee_lang_lettori_codice_da_locale' ) ) {
		$tentati = array(
			str_replace( '-', '_', $codice ),
			strtoupper( substr( $codice, 0, 2 ) ),
		);
		foreach ( $tentati as $variante ) {
			$risultato = mee_lang_lettori_codice_da_locale( (string) $variante );
			if ( '' !== $risultato ) {
				return $risultato;
			}
		}
	}

	return '';
}

/** Restituisce la mappa codice Weglot => codice mee-lang. */
function mee_lang_wg2_mappa_lingue() {
	$mappa = array();
	foreach ( mee_lang_wg2_lingue() as $lingua ) {
		$mappa[ (string) $lingua ] = mee_lang_wg2_codice_nostro( (string) $lingua );
	}

	return $mappa;
}

/** Weglot non collega post alternativi. */
function mee_lang_wg2_gruppi() {
	return array();
}
/** Numero di gruppi sempre zero. */
function mee_lang_wg2_quanti_gruppi() {
	return 0;
}
/** Weglot non produce gruppi orfani. */
function mee_lang_wg2_orfani() {
	return array();
}
/** Numero di orfani sempre zero. */
function mee_lang_wg2_quanti_orfani() {
	return 0;
}

/** Legge la cache locale di Weglot o i fake dei test. */
/** Percorso del file JSON con le righe esportate da Weglot. */
function mee_lang_wg2_percorso_righe() {
	$base = '';
	if ( function_exists( 'wp_upload_dir' ) ) {
		$caricamenti = wp_upload_dir();
		if ( is_array( $caricamenti ) ) {
			if ( isset( $caricamenti['basedir'] ) && is_scalar( $caricamenti['basedir'] ) ) {
				$base = (string) $caricamenti['basedir'];
			} elseif ( isset( $caricamenti['path'] ) && is_scalar( $caricamenti['path'] ) ) {
				$base = (string) $caricamenti['path'];
			} elseif ( isset( $caricamenti['dir'] ) && is_scalar( $caricamenti['dir'] ) ) {
				$base = (string) $caricamenti['dir'];
			}
		}
	}
	if ( '' === $base && isset( $GLOBALS['mee_lang_upload_dir'] ) && is_scalar( $GLOBALS['mee_lang_upload_dir'] ) ) {
		$base = (string) $GLOBALS['mee_lang_upload_dir'];
	}
	if ( '' === $base ) {
		$base = sys_get_temp_dir();
	}

	return rtrim( $base, '/\\' ) . '/mee-lang/weglot-righe.json';
}

/** Legge le righe dal JSON (o dal fake globale dei test vecchi). */
function mee_lang_wg2_leggi_righe() {
	$percorso = mee_lang_wg2_percorso_righe();
	$fuori    = array();
	if ( is_string( $percorso ) && file_exists( $percorso ) ) {
		$grezzo = file_get_contents( $percorso );
		$dati   = is_string( $grezzo ) ? json_decode( $grezzo, true ) : null;
		if ( is_array( $dati ) ) {
			foreach ( $dati as $riga ) {
				$riga = (array) $riga;
				$fuori[] = array(
					'originale' => isset( $riga['originale'] ) ? (string) $riga['originale'] : ( isset( $riga['word_from'] ) ? (string) $riga['word_from'] : '' ),
					'tradotto'  => isset( $riga['tradotto'] ) ? (string) $riga['tradotto'] : ( isset( $riga['word_to'] ) ? (string) $riga['word_to'] : '' ),
					'lingua_da' => isset( $riga['lingua_da'] ) ? (string) $riga['lingua_da'] : ( isset( $riga['lingua_from'] ) ? (string) $riga['lingua_from'] : ( isset( $riga['from'] ) ? (string) $riga['from'] : '' ) ),
					'lingua_a'  => isset( $riga['lingua_a'] ) ? (string) $riga['lingua_a'] : ( isset( $riga['lingua_to'] ) ? (string) $riga['lingua_to'] : ( isset( $riga['to'] ) ? (string) $riga['to'] : '' ) ),
				);
			}

			return $fuori;
		}
	}

	if ( isset( $GLOBALS['__wg2_stringhe'] ) && is_array( $GLOBALS['__wg2_stringhe'] ) ) {
		foreach ( $GLOBALS['__wg2_stringhe'] as $riga ) {
			$riga = (array) $riga;
			$fuori[] = array(
				'originale' => isset( $riga['originale'] ) ? (string) $riga['originale'] : '',
				'tradotto'  => isset( $riga['tradotto'] ) ? (string) $riga['tradotto'] : '',
				'lingua_da' => isset( $riga['lingua_da'] ) ? (string) $riga['lingua_da'] : mee_lang_wg2_lingua_base(),
				'lingua_a'  => isset( $riga['lingua_a'] ) ? (string) $riga['lingua_a'] : '',
			);
		}
	}

	return $fuori;
}

/** Legge la cache locale di Weglot o i fake dei test. */
function mee_lang_wg2_raccogli() {
	return mee_lang_wg2_leggi_righe();
}

/** Le stringhe tradotte per il motore dell'import. */
function mee_lang_wg2_stringhe( $da = 0, $quanti = 100 ) {
	$da     = max( 0, (int) $da );
	$quanti = (int) $quanti;
	if ( $quanti <= 0 ) {
		return array();
	}

	return array_slice( mee_lang_wg2_raccogli(), $da, $quanti );
}

/** Preventivo della fonte. */
function mee_lang_wg2_dry_run() {
	$base        = mee_lang_wg2_lingua_base();
	$per_lingua  = array();
	foreach ( mee_lang_wg2_lingue() as $lingua ) {
		if ( $lingua !== $base ) {
			$per_lingua[ $lingua ] = array( 'totale' => 0 );
		}
	}

	$record = mee_lang_wg2_raccogli();
	foreach ( $record as $riga ) {
		if ( isset( $per_lingua[ $riga['lingua_a'] ] ) ) {
			$per_lingua[ $riga['lingua_a'] ]['totale']++;
		} elseif ( isset( $riga['lingua_a'] ) && $riga['lingua_a'] !== $base && '' !== $riga['lingua_a'] ) {
			$per_lingua[ $riga['lingua_a'] ] = array( 'totale' => 1 );
		}
	}

	$ignote = array();
	foreach ( mee_lang_wg2_mappa_lingue() as $codice => $nostro ) {
		if ( '' === $nostro ) {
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

/** Conta le stringhe locali. */
function mee_lang_wg2_quante_stringhe() {
	return count( mee_lang_wg2_raccogli() );
}


/** Alias: percorso del file delle righe. */
function mee_lang_wg2_file_righe() { return mee_lang_wg2_percorso_righe(); }
function mee_lang_wg2_cammino_righe() { return mee_lang_wg2_percorso_righe(); }

/** Stacca solo i tag <wg-N> ... </wg-N>, lasciando il resto. */
function mee_lang_wg2_stacca_wg( $testo ) {
	$testo = (string) $testo;
	$testo = preg_replace( '/<\/?wg-\d+\b[^>]*>/i', '', $testo );

	return (string) $testo;
}
function mee_lang_wg2_strip_wg_tags( $testo ) { return mee_lang_wg2_stacca_wg( $testo ); }
function mee_lang_wg2_strip_tags_wg( $testo ) { return mee_lang_wg2_stacca_wg( $testo ); }
function mee_lang_wg2_rimuovi_wg( $testo ) { return mee_lang_wg2_stacca_wg( $testo ); }

/** Lingua da e lingua a dal nome del file CSV: <from>_<to>.csv */
function mee_lang_wg2_lingue_da_nome_file( $nome_file ) {
	$base  = basename( (string) $nome_file );
	$nome  = preg_replace( '/\.[^.]+$/', '', $base );
	$parti = explode( '_', (string) $nome, 2 );
	if ( 2 > count( $parti ) ) {
		return array( '', '' );
	}

	return array( trim( (string) $parti[0] ), trim( (string) $parti[1] ) );
}
function mee_lang_wg2_lingue_da_nome( $nome_file ) { return mee_lang_wg2_lingue_da_nome_file( $nome_file ); }
function mee_lang_wg2_lingue_da_filename( $nome_file ) { return mee_lang_wg2_lingue_da_nome_file( $nome_file ); }

/** Estrae le lingue dal contenuto XLIFF (1.2 o 2.0). */
function mee_lang_wg2_lingue_xliff( $contenuto ) {
	$src = '';
	$trg = '';
	if ( preg_match( '/<xliff\b[^>]*\bsrcLang\s*=\s*"(?:[^"]*)"(?![^>]*\bsrcLang)/si', $contenuto, $m ) ) {
		// placeholder: fallback regex below wins
	}
	if ( preg_match( '/<xliff\b[^>]*?\bsrcLang\s*=\s*"([^"]*)"/si', (string) $contenuto, $m ) ) {
		$src = (string) $m[1];
	}
	if ( preg_match( '/<xliff\b[^>]*?\btrgLang\s*=\s*"([^"]*)"/si', (string) $contenuto, $m ) ) {
		$trg = (string) $m[1];
	}
	if ( '' === $src ) {
		if ( preg_match( '/<file\b[^>]*?\bsource-language\s*=\s*"([^"]*)"/si', (string) $contenuto, $m ) ) {
			$src = (string) $m[1];
		}
	}
	if ( '' === $trg ) {
		if ( preg_match( '/<file\b[^>]*?\btarget-language\s*=\s*"([^"]*)"/si', (string) $contenuto, $m ) ) {
			$trg = (string) $m[1];
		}
	}

	return array( trim( $src ), trim( $trg ) );
}

/** Normalizza un record. */
function mee_lang_wg2_riga_normale( $originale, $tradotto, $da, $a ) {
	return array(
		'originale' => (string) $originale,
		'tradotto'  => (string) $tradotto,
		'lingua_da' => (string) $da,
		'lingua_a'  => (string) $a,
	);
}

/** Parser CSV di Weglot. */
function mee_lang_wg2_parse_csv( $contenuto, $nome_file = '' ) {
	$lingue    = mee_lang_wg2_lingue_da_nome_file( $nome_file );
	$da        = $lingue[0];
	$a         = $lingue[1];
	$linee     = preg_split( '/\r\n|\r|\n/', (string) $contenuto );
	if ( ! is_array( $linee ) ) {
		return array();
	}
	$linee     = array_values( $linee );
	if ( empty( $linee ) ) {
		return array();
	}
	$intestazione = str_getcsv( (string) array_shift( $linee ), ';', '"', '\\' );
	$intestazione = is_array( $intestazione ) ? $intestazione : array();
	$colonne      = array();
	foreach ( $intestazione as $indice => $nome ) {
		$chiave = strtolower( trim( (string) $nome ) );
		$chiave = trim( $chiave, "\"'" );
		if ( '' !== $chiave && ! isset( $colonne[ $chiave ] ) ) {
			$colonne[ $chiave ] = (int) $indice;
		}
	}
	$idx_from = isset( $colonne['word_from'] ) ? (int) $colonne['word_from'] : 0;
	$idx_to   = isset( $colonne['word_to'] ) ? (int) $colonne['word_to'] : 1;

	$fuori = array();
	foreach ( $linee as $linea ) {
		if ( ! is_string( $linea ) ) {
			continue;
		}
		if ( '' === trim( $linea ) ) {
			continue;
		}
		$campi = str_getcsv( $linea, ';', '"', '\\' );
		$campi = is_array( $campi ) ? $campi : array();
		$originale = isset( $campi[ $idx_from ] ) ? (string) $campi[ $idx_from ] : '';
		$tradotto  = isset( $campi[ $idx_to ] ) ? (string) $campi[ $idx_to ] : '';
		$fuori[] = mee_lang_wg2_riga_normale(
			mee_lang_wg2_stacca_wg( $originale ),
			mee_lang_wg2_stacca_wg( $tradotto ),
			$da,
			$a
		);
	}

	return $fuori;
}
function mee_lang_wg2_parse_csv_file( $contenuto, $nome_file = '' ) { return mee_lang_wg2_parse_csv( $contenuto, $nome_file ); }
function mee_lang_wg2_csv( $contenuto, $nome_file = '' ) { return mee_lang_wg2_parse_csv( $contenuto, $nome_file ); }
function mee_lang_wg2_csv_parse( $contenuto, $nome_file = '' ) { return mee_lang_wg2_parse_csv( $contenuto, $nome_file ); }
function mee_lang_wg2_leggi_csv( $contenuto, $nome_file = '' ) { return mee_lang_wg2_parse_csv( $contenuto, $nome_file ); }
function mee_lang_wg2_carica_csv( $contenuto, $nome_file = '' ) { return mee_lang_wg2_parse_csv( $contenuto, $nome_file ); }

/** Parser XLIFF (1.2 e 2.0). */
function mee_lang_wg2_parse_xliff( $contenuto, $nome_file = '' ) {
	$contenuto = (string) $contenuto;
	$lingue    = mee_lang_wg2_lingue_xliff( $contenuto );
	$da        = $lingue[0];
	$a         = $lingue[1];
	// If languages missing, fall back to the file name.
	if ( '' === $da || '' === $a ) {
		$da_nome = mee_lang_wg2_lingue_da_nome_file( $nome_file );
		if ( '' === $da && '' !== $da_nome[0] ) {
			$da = $da_nome[0];
		}
		if ( '' === $a && '' !== $da_nome[1] ) {
			$a = $da_nome[1];
		}
	}

	$fuori = array();
	if ( preg_match_all( '/<(?:trans-unit|unit)\b[^>]*>(.*?)<\/(?:trans-unit|unit)>/si', $contenuto, $blocchi ) ) {
		$blocchi = isset( $blocchi[1] ) ? $blocchi[1] : array();
		foreach ( $blocchi as $unita ) {
			if ( ! preg_match( '/<source\b[^>]*>(.*?)<\/source>/si', (string) $unita, $ms ) ) {
				continue;
			}
			if ( ! preg_match( '/<target\b[^>]*>(.*?)<\/target>/si', (string) $unita, $mt ) ) {
				continue;
			}
			$originale = html_entity_decode( mee_lang_wg2_stacca_wg( (string) $ms[1] ), ENT_QUOTES | ENT_XML1, 'UTF-8' );
			$tradotto  = html_entity_decode( mee_lang_wg2_stacca_wg( (string) $mt[1] ), ENT_QUOTES | ENT_XML1, 'UTF-8' );
			$fuori[]   = mee_lang_wg2_riga_normale( $originale, $tradotto, $da, $a );
		}
	}

	return $fuori;
}
function mee_lang_wg2_parse_xlf( $contenuto, $nome_file = '' ) { return mee_lang_wg2_parse_xliff( $contenuto, $nome_file ); }
function mee_lang_wg2_xliff( $contenuto, $nome_file = '' ) { return mee_lang_wg2_parse_xliff( $contenuto, $nome_file ); }
function mee_lang_wg2_xliff_parse( $contenuto, $nome_file = '' ) { return mee_lang_wg2_parse_xliff( $contenuto, $nome_file ); }
function mee_lang_wg2_leggi_xliff( $contenuto, $nome_file = '' ) { return mee_lang_wg2_parse_xliff( $contenuto, $nome_file ); }
function mee_lang_wg2_carica_xliff( $contenuto, $nome_file = '' ) { return mee_lang_wg2_parse_xliff( $contenuto, $nome_file ); }

/** Auto-detecta CSV/XLIFF da file o contenuto. */
function mee_lang_wg2_parse_file( $origine, $nome_file = '' ) {
	if ( is_string( $origine ) && is_file( $origine ) && is_readable( $origine ) ) {
		$contenuto = (string) file_get_contents( $origine );
		if ( '' === $nome_file ) {
			$nome_file = basename( $origine );
		}
	} else {
		$contenuto = (string) $origine;
	}
	$estensione = strtolower( (string) pathinfo( (string) $nome_file, PATHINFO_EXTENSION ) );
	if ( '' === $estensione ) {
		$tagliato = trim( ltrim( (string) $contenuto ) );
		if ( 0 === strpos( $tagliato, '<' ) ) {
			$estensione = 'xliff';
		} else {
			$estensione = 'csv';
		}
	}
	if ( in_array( $estensione, array( 'xlf', 'xliff', 'xml' ), true ) ) {
		return mee_lang_wg2_parse_xliff( $contenuto, $nome_file );
	}

	return mee_lang_wg2_parse_csv( $contenuto, $nome_file );
}
function mee_lang_wg2_parse( $origine, $nome_file = '' ) { return mee_lang_wg2_parse_file( $origine, $nome_file ); }
function mee_lang_wg2_leggi_file( $origine, $nome_file = '' ) { return mee_lang_wg2_parse_file( $origine, $nome_file ); }
function mee_lang_wg2_carica_file( $origine, $nome_file = '' ) { return mee_lang_wg2_parse_file( $origine, $nome_file ); }
function mee_lang_wg2_importa_file( $origine, $nome_file = '' ) { return mee_lang_wg2_parse_file( $origine, $nome_file ); }
function mee_lang_wg2_importa( $origine, $nome_file = '' ) { return mee_lang_wg2_parse_file( $origine, $nome_file ); }
function mee_lang_wg2_leggi( $origine, $nome_file = '' ) { return mee_lang_wg2_parse_file( $origine, $nome_file ); }
function mee_lang_wg2_carica( $origine, $nome_file = '' ) { return mee_lang_wg2_parse_file( $origine, $nome_file ); }
function mee_lang_wg2_estrarre( $origine, $nome_file = '' ) { return mee_lang_wg2_parse_file( $origine, $nome_file ); }

/** Salva sovrascrivendo il JSON. */
function mee_lang_wg2_salva_righe( $righe, $accoda = false ) {
	$percorso = mee_lang_wg2_percorso_righe();
	$dir      = dirname( $percorso );
	if ( is_string( $dir ) && '' !== $dir && ! is_dir( $dir ) ) {
		@mkdir( $dir, 0777, true );
	}
	$tutte = is_array( $righe ) ? $righe : array();
	if ( $accoda && file_exists( $percorso ) ) {
		$vecchie = json_decode( (string) file_get_contents( $percorso ), true );
		if ( is_array( $vecchie ) ) {
			$tutte = array_merge( $vecchie, $tutte );
		}
	}
	// Normalizza ogni riga nella forma canonica prima di salvare.
	$normalizzate = array();
	foreach ( $tutte as $riga ) {
		$riga = (array) $riga;
		$normalizzate[] = array(
			'originale' => isset( $riga['originale'] ) ? (string) $riga['originale'] : ( isset( $riga['word_from'] ) ? (string) $riga['word_from'] : '' ),
			'tradotto'  => isset( $riga['tradotto'] ) ? (string) $riga['tradotto'] : ( isset( $riga['word_to'] ) ? (string) $riga['word_to'] : '' ),
			'lingua_da' => isset( $riga['lingua_da'] ) ? (string) $riga['lingua_da'] : ( isset( $riga['lingua_from'] ) ? (string) $riga['lingua_from'] : ( isset( $riga['from'] ) ? (string) $riga['from'] : '' ) ),
			'lingua_a'  => isset( $riga['lingua_a'] ) ? (string) $riga['lingua_a'] : ( isset( $riga['lingua_to'] ) ? (string) $riga['lingua_to'] : ( isset( $riga['to'] ) ? (string) $riga['to'] : '' ) ),
		);
	}
	@file_put_contents( $percorso, wp_json_encode( $normalizzate ) );

	return count( $normalizzate );
}
function mee_lang_wg2_salva( $righe, $accoda = false ) { return mee_lang_wg2_salva_righe( $righe, $accoda ); }
function mee_lang_wg2_scrivi_righe( $righe, $accoda = false ) { return mee_lang_wg2_salva_righe( $righe, $accoda ); }
function mee_lang_wg2_memorizza_righe( $righe, $accoda = false ) { return mee_lang_wg2_salva_righe( $righe, $accoda ); }
function mee_lang_wg2_registra_righe( $righe, $accoda = false ) { return mee_lang_wg2_salva_righe( $righe, $accoda ); }
function mee_lang_wg2_set_righe( $righe, $accoda = false ) { return mee_lang_wg2_salva_righe( $righe, $accoda ); }
function mee_lang_wg2_write_righe( $righe, $accoda = false ) { return mee_lang_wg2_salva_righe( $righe, $accoda ); }

/** Accoda le righe al JSON. */
function mee_lang_wg2_accoda_righe( $righe ) { return mee_lang_wg2_salva_righe( $righe, true ); }
function mee_lang_wg2_aggiungi_righe( $righe ) { return mee_lang_wg2_salva_righe( $righe, true ); }
function mee_lang_wg2_aggiungi( $righe ) { return mee_lang_wg2_salva_righe( $righe, true ); }
function mee_lang_wg2_append_righe( $righe ) { return mee_lang_wg2_salva_righe( $righe, true ); }

/** Rimuove il file delle righe (annulla). */
function mee_lang_wg2_cancella_righe() {
	$percorso = mee_lang_wg2_percorso_righe();
	if ( is_string( $percorso ) && file_exists( $percorso ) ) {
		@unlink( $percorso );
	}
	return true;
}
function mee_lang_wg2_pulisci_righe() { return mee_lang_wg2_cancella_righe(); }
function mee_lang_wg2_reset_righe() { return mee_lang_wg2_cancella_righe(); }
