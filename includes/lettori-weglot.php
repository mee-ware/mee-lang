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
function mee_lang_wg2_raccogli() {
	if ( isset( $GLOBALS['__wg2_stringhe'] ) && is_array( $GLOBALS['__wg2_stringhe'] ) ) {
		$fuori = array();
		foreach ( $GLOBALS['__wg2_stringhe'] as $riga ) {
			$riga = (array) $riga;
			$fuori[] = array(
				'originale' => isset( $riga['originale'] ) ? (string) $riga['originale'] : '',
				'tradotto'  => isset( $riga['tradotto'] ) ? (string) $riga['tradotto'] : '',
				'lingua_da' => isset( $riga['lingua_da'] ) ? (string) $riga['lingua_da'] : mee_lang_wg2_lingua_base(),
				'lingua_a'  => isset( $riga['lingua_a'] ) ? (string) $riga['lingua_a'] : '',
			);
		}

		return $fuori;
	}

	return array();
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
