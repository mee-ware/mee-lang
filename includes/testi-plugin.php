<?php
/**
 * mee-lang - i testi salvati nelle impostazioni dei plugin (gli admin texts di WPML).
 *
 * I plugin come Mailchimp salvano le loro stringhe in wp_options: WPML le
 * traduceva agganciando il filtro option_<nome>. Qui si fa la stessa cosa,
 * leggendo la lista dei nomi dal resultset dell'import (mee_lang_opzioni_tradotte).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normalizza il valore di mee_lang_opzioni_tradotte in un elenco di nomi.
 *
 * L'opzione puo' essere un array di stringhe oppure un array associativo
 * chiave => vero/falso: si accettano entrambi.
 */
function mee_lang_testi_plugin_nomi_opzioni() {
	$elenco = array();
	if ( function_exists( 'get_option' ) ) {
		$elenco = get_option( 'mee_lang_opzioni_tradotte', array() );
	}
	$nomi = array();
	if ( is_string( $elenco ) ) {
		foreach ( preg_split( '/[\r\n,]+/', $elenco ) as $pezzo ) {
			$pezzo = trim( $pezzo );
			if ( '' !== $pezzo ) {
				$nomi[] = $pezzo;
			}
		}
		return array_values( array_unique( $nomi ) );
	}
	if ( ! is_array( $elenco ) ) {
		return array();
	}
	foreach ( $elenco as $chiave => $valore ) {
		if ( is_string( $valore ) && '' !== trim( $valore ) ) {
			$nomi[] = trim( $valore );
		} elseif ( is_string( $chiave ) && ! is_numeric( $chiave ) ) {
			$nomi[] = $chiave;
		}
	}
	return array_values( array_unique( $nomi ) );
}

/**
 * Cerca la traduzione di una singola stringa, come in stringhe.php.
 */
function mee_lang_testi_plugin_traduzione_stringa( $testo, $sito, $lingua ) {
	if ( ! is_string( $testo ) || '' === trim( $testo ) ) {
		return $testo;
	}

	$tutte = null;
	if ( function_exists( 'mee_lang_stringhe_della_lingua' ) ) {
		$tutte = mee_lang_stringhe_della_lingua( $lingua );
	}
	if ( is_array( $tutte ) && function_exists( 'mee_lang_impronta_testo' ) ) {
		foreach ( array( array( $testo, $sito ), array( $testo, 'en' ) ) as $coppia ) {
			if ( '' === trim( (string) $coppia[0] ) ) {
				continue;
			}
			$chiave = mee_lang_impronta_testo( (string) $coppia[0], (string) $coppia[1], $lingua );
			if ( isset( $tutte[ $chiave ] ) && is_string( $tutte[ $chiave ] ) && '' !== trim( $tutte[ $chiave ] ) ) {
				return $tutte[ $chiave ];
			}
		}
		return $testo;
	}

	if ( function_exists( 'mee_lang_memoria_cerca' ) ) {
		foreach ( array( array( $testo, $sito ), array( $testo, 'en' ) ) as $coppia ) {
			$risultato = mee_lang_memoria_cerca( (string) $coppia[0], (string) $coppia[1], $lingua );
			if ( is_array( $risultato ) && isset( $risultato['tradotto'] ) && is_string( $risultato['tradotto'] ) && '' !== trim( $risultato['tradotto'] ) ) {
				return $risultato['tradotto'];
			}
			if ( is_string( $risultato ) && '' !== trim( $risultato ) ) {
				return $risultato;
			}
		}
	}

	return $testo;
}

/**
 * Percorre ricorsivamente il valore e traduce le stringhe.
 */
function mee_lang_testi_plugin_traduci_ricorsivo( $valore, $sito, $lingua ) {
	if ( is_string( $valore ) ) {
		return mee_lang_testi_plugin_traduzione_stringa( $valore, $sito, $lingua );
	}
	if ( is_array( $valore ) ) {
		$risultato = array();
		foreach ( $valore as $chiave => $elemento ) {
			$risultato[ $chiave ] = mee_lang_testi_plugin_traduci_ricorsivo( $elemento, $sito, $lingua );
		}
		return $risultato;
	}
	return $valore;
}

/**
 * Callback del filtro option_<nome>.
 */
function mee_lang_testi_plugin_traduci_opzione( $valore ) {
	$e_admin = false;
	if ( function_exists( 'is_admin' ) ) {
		$e_admin = is_admin();
	}
	if ( empty( $e_admin ) && ( ! empty( $GLOBALS['__admin'] ) || ! empty( $GLOBALS['__is_admin'] ) ) ) {
		$e_admin = true;
	}
	if ( $e_admin ) {
		return $valore;
	}
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return $valore;
	}
	if ( function_exists( 'wp_doing_rest' ) && wp_doing_rest() ) {
		return $valore;
	}

	$lingua = '';
	if ( function_exists( 'mee_lang_lingua_corrente' ) ) {
		$lingua = mee_lang_lingua_corrente();
	} else {
		foreach ( array( '__lingua_corrente', '__current_lingua', '__current_language' ) as $g ) {
			if ( isset( $GLOBALS[ $g ] ) && is_string( $GLOBALS[ $g ] ) ) {
				$lingua = $GLOBALS[ $g ];
				break;
			}
		}
	}
	$sito = '';
	if ( function_exists( 'mee_lang_lingua_del_sito' ) ) {
		$sito = mee_lang_lingua_del_sito();
	} else {
		foreach ( array( '__lingua_sito', '__site_lingua', '__site_language' ) as $g ) {
			if ( isset( $GLOBALS[ $g ] ) && is_string( $GLOBALS[ $g ] ) ) {
				$sito = $GLOBALS[ $g ];
				break;
			}
		}
		if ( '' === $sito && function_exists( 'get_locale' ) ) {
			$locale = str_replace( '-', '_', (string) get_locale() );
			$pezzi  = explode( '_', $locale );
			$sito   = strtolower( (string) $pezzi[0] );
		}
	}

	if ( ! is_string( $lingua ) || ! is_string( $sito ) || '' === $lingua || '' === $sito || $lingua === $sito ) {
		return $valore;
	}

	if ( ! function_exists( 'mee_lang_memoria_cerca' ) && ! function_exists( 'mee_lang_stringhe_della_lingua' ) ) {
		return $valore;
	}

	return mee_lang_testi_plugin_traduci_ricorsivo( $valore, $sito, $lingua );
}

/* Registra i filtri per i nomi noti, subito. */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- local variable of an included file
foreach ( mee_lang_testi_plugin_nomi_opzioni() as $nome ) {
	if ( ! is_string( $nome ) || '' === trim( $nome ) ) {
		continue;
	}
	if ( function_exists( 'add_filter' ) ) {
		add_filter( 'option_' . $nome, 'mee_lang_testi_plugin_traduci_opzione', 10, 1 );
	}
}
