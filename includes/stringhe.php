<?php
/**
 * Gestione delle stringhe non tradotte per il plugin mee-lang.
 * 
 * Questo file risolve il problema per cui i testi di temi e plugin 
 * (come "Leggi tutto", "Cerca", ecc.) restavano in italiano sulle pagine tradotte,
 * intercettando le chiamate gettext e memorizzando i testi mancanti.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Funzione di appoggio per memorizzare le viste in memoria statica.
 * Con due argomenti aggiunge il testo, senza argomenti restituisce l'array.
 */
function mee_lang_stringhe_viste( $lingua = null, $testo = null ) {
	static $viste = array();

	if ( $lingua !== null && $testo !== null ) {
		$viste[$lingua][$testo] = true;
	}

	return $viste;
}

/**
 * Tutte le traduzioni verso una lingua, caricate una volta sola per richiesta:
 * impronta => testo tradotto. Torna null se il database non c'e' (prove in PHP
 * puro): in quel caso si usa mee_lang_memoria_cerca() una frase alla volta.
 */
function mee_lang_stringhe_della_lingua( $lingua ) {
	static $cache = array();
	global $wpdb;
	if ( isset( $cache[ $lingua ] ) ) {
		return $cache[ $lingua ];
	}
	if ( ! is_object( $wpdb ) || ! method_exists( $wpdb, 'get_results' ) || ! function_exists( 'mee_lang_memoria_tabella' ) ) {
		return null;
	}
	$tabella = mee_lang_memoria_tabella();
	if ( '' === $tabella ) {
		return null;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name built from $wpdb->prefix; cached per request in $cache.
	$righe = $wpdb->get_results(
		$wpdb->prepare( "SELECT impronta, tradotto FROM {$tabella} WHERE lingua_a = %s LIMIT 5000", $lingua ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nome tabella nostro, valore preparato.
		ARRAY_A
	);
	$mappa = array();
	foreach ( (array) $righe as $riga ) {
		if ( isset( $riga['impronta'], $riga['tradotto'] ) ) {
			$mappa[ (string) $riga['impronta'] ] = (string) $riga['tradotto'];
		}
	}
	$cache[ $lingua ] = $mappa;
	return $mappa;
}

/**
 * Filtra le stringhe gettext per tradurle o raccoglierle se mancanti.
 */
function mee_lang_stringhe_traduci( $tradotto, $originale, $dominio ) {
	if ( ! is_string( $tradotto ) || trim( $tradotto ) === '' ) {
		return $tradotto;
	}

	/* [30/10/2026] Anche il dominio woocommerce passa di qui: prima era escluso e
	   le sue frasi (oltre le 16 di woocommerce-negozio.php) restavano nella lingua
	   del .po e senza posto dove tradurle. Il filtro del negozio gira DOPO (30). */
	if ( function_exists( 'is_admin' ) && is_admin() ) {
		return $tradotto;
	}

	// [24/10/2026] Solo quando WordPress sa gia' quale pagina mostra (azione 'wp'):
	// prima i testi chiesti all'avvio (sale, cookie) facevano cadere il sito con un 500.
	if ( function_exists( 'did_action' ) && ! did_action( 'wp' ) ) {
		return $tradotto;
	}

	if ( ! function_exists( 'mee_lang_lingua_corrente' ) || ! function_exists( 'mee_lang_lingua_del_sito' ) || ! function_exists( 'mee_lang_memoria_cerca' ) ) {
		return $tradotto;
	}

	$lingua = (string) mee_lang_lingua_corrente();
	$sito = (string) mee_lang_lingua_del_sito();

	if ( $lingua === '' || $lingua === $sito ) {
		return $tradotto;
	}

	// 6. Cerca nella memoria. [24/10/2026] gettext si chiama centinaia di volte per
	// pagina: una domanda al database per testo rallenterebbe il sito. Con il database
	// vero si caricano in un colpo solo tutte le traduzioni della lingua (una query).
	$tutte = mee_lang_stringhe_della_lingua( $lingua );
	if ( null !== $tutte && function_exists( 'mee_lang_impronta_testo' ) ) {
		foreach ( array( array( $tradotto, $sito ), array( (string) $originale, 'en' ) ) as $coppia ) {
			$chiave = mee_lang_impronta_testo( $coppia[0], $coppia[1], $lingua );
			if ( '' !== trim( $coppia[0] ) && isset( $tutte[ $chiave ] ) && '' !== trim( $tutte[ $chiave ] ) ) {
				return $tutte[ $chiave ];
			}
		}
		mee_lang_stringhe_viste( $lingua, $tradotto );
		mee_lang_stringa_dominio_visto( $tradotto, $dominio );
		return $tradotto;
	}

	$risultato = mee_lang_memoria_cerca( $tradotto, $sito, $lingua );
	if ( is_array( $risultato ) && isset( $risultato['tradotto'] ) && is_string( $risultato['tradotto'] ) && trim( $risultato['tradotto'] ) !== '' ) {
		return $risultato['tradotto'];
	}
	if ( is_string( $risultato ) && trim( $risultato ) !== '' ) {
		return $risultato;
	}

	/* Anche quando il .po non ha tradotto (originale uguale al testo): e' il caso di WooCommerce senza pacchetto lingua. */
	if ( is_string( $originale ) && trim( $originale ) !== '' ) {
		$risultato_orig = mee_lang_memoria_cerca( $originale, 'en', $lingua );
		if ( is_array( $risultato_orig ) && isset( $risultato_orig['tradotto'] ) && is_string( $risultato_orig['tradotto'] ) && trim( $risultato_orig['tradotto'] ) !== '' ) {
			return $risultato_orig['tradotto'];
		}
		if ( is_string( $risultato_orig ) && trim( $risultato_orig ) !== '' ) {
			return $risultato_orig;
		}
	}

	// 7. Se non trovato, aggiungi all'elenco statico
	mee_lang_stringhe_viste( $lingua, $tradotto );
	mee_lang_stringa_dominio_visto( $tradotto, $dominio );

	return $tradotto;
}

/**
 * Salva le viste raccolte nelle opzioni di WordPress in modo incrementale.
 */
function mee_lang_stringhe_salva_viste() {
	$viste = mee_lang_stringhe_viste();
	if ( empty( $viste ) ) {
		return;
	}

	$salvate = get_option( 'mee_lang_stringhe_da_tradurre', array() );
	if ( ! is_array( $salvate ) ) {
		$salvate = array();
	}

	$modificato = false;

	foreach ( $viste as $lingua => $testi ) {
		if ( ! isset( $salvate[$lingua] ) || ! is_array( $salvate[$lingua] ) ) {
			$salvate[$lingua] = array();
		}

		foreach ( $testi as $testo => $valore ) {
			if ( ! isset( $salvate[$lingua][$testo] ) ) {
				if ( count( $salvate[$lingua] ) >= 500 ) {
					continue;
				}
				$salvate[$lingua][$testo] = true;
				$modificato = true;
			}
		}
	}

	if ( $modificato ) {
		update_option( 'mee_lang_stringhe_da_tradurre', $salvate, false );
	}

	$domini = get_option( 'mee_lang_stringhe_dominio', array() );
	if ( ! is_array( $domini ) ) {
		$domini = array();
	}
	$nuovi = false;
	foreach ( mee_lang_stringa_dominio_visto() as $testo => $dom ) {
		if ( ! isset( $domini[ $testo ] ) && count( $domini ) < 2000 ) {
			$domini[ $testo ] = $dom;
			$nuovi            = true;
		}
	}
	if ( $nuovi ) {
		update_option( 'mee_lang_stringhe_dominio', $domini, false );
	}
}

/**
 * [16/11/2026] Le frasi raccolte per le lingue chieste, una volta sola e
 * nell'ordine in cui sono comparse. E' la stessa opzione che legge la scheda
 * Negozio (`mee_lang_woo_frasi_da_mostrare`), qui senza il tetto di 150: il
 * tetto e' della pagina, non dell'elenco (la paginazione lo applica dopo).
 *
 * @param array $lingue Codici lingua.
 * @return string[] Le frasi, senza doppioni.
 */
if ( ! function_exists( 'mee_lang_frasi_raccolte' ) ) {
	function mee_lang_frasi_raccolte( $lingue ) {
		$viste = get_option( 'mee_lang_stringhe_da_tradurre', array() );
		$frasi = array();

		foreach ( (array) $lingue as $lingua ) {
			$lingua = strtolower( trim( (string) $lingua ) );
			if ( '' === $lingua || ! is_array( $viste ) || ! isset( $viste[ $lingua ] ) || ! is_array( $viste[ $lingua ] ) ) {
				continue;
			}
			foreach ( array_keys( $viste[ $lingua ] ) as $frase ) {
				$frase = trim( (string) $frase );
				if ( '' !== $frase && ! isset( $frasi[ $frase ] ) ) {
					$frasi[ $frase ] = true;
				}
			}
		}

		return array_keys( $frasi );
	}
}

/**
 * [16/11/2026] La traduzione gia' in memoria di una frase raccolta.
 *
 * Riusa `mee_lang_memoria_cerca()`, la stessa lettura della scheda Negozio.
 * Si prova prima con la lingua del sito (come salva la scheda Negozio) e poi
 * con `en`, perche' una frase puo' essere arrivata dai .po in inglese.
 *
 * @param string $frase  La frase.
 * @param string $lingua La lingua di arrivo.
 * @param string $sito   La lingua del sito.
 * @return string Testo tradotto, stringa vuota se non c'e'.
 */
if ( ! function_exists( 'mee_lang_stringa_in_memoria' ) ) {
	function mee_lang_stringa_in_memoria( $frase, $lingua, $sito, $origine_frase = '' ) {
		if ( ! function_exists( 'mee_lang_memoria_cerca' ) ) {
			return '';
		}
		foreach ( array_unique( array( (string) $origine_frase, (string) $sito, 'en' ) ) as $origine ) {
			if ( '' === $origine ) {
				continue;
			}
			$riga = mee_lang_memoria_cerca( (string) $frase, $origine, (string) $lingua );
			if ( is_array( $riga ) && isset( $riga['tradotto'] ) && '' !== trim( (string) $riga['tradotto'] ) ) {
				return (string) $riga['tradotto'];
			}
		}
		return '';
	}
}

/**
 * [16/11/2026] Le righe della scheda Translate quando si sceglie «Strings»:
 * una riga per frase, con la traduzione gia' in memoria per ogni lingua.
 *
 * @param array $lingue Le lingue delle colonne.
 * @param int   $da     Posizione di partenza (offset), per la paginazione.
 * @return array array( array( 'frase' => ..., 'traduzioni' => array( lingua => testo ) ) ).
 */
if ( ! function_exists( 'mee_lang_translate_righe_stringhe' ) ) {
	function mee_lang_translate_righe_stringhe( $lingue, $da = 0, $dominio = '' ) {
		$lingue = array_values( array_unique( array_map( 'strtolower', array_map( 'trim', (array) $lingue ) ) ) );
		$sito   = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
		$tutte  = mee_lang_frasi_per_dominio( $lingue, $dominio );
		$pagina = array_slice( $tutte, max( 0, (int) $da ), 150 );
		$righe  = array();

		foreach ( $pagina as $frase ) {
			$info       = mee_lang_stringa_lingua_info( $frase, $lingue, $sito );
			$traduzioni = array();
			$dal_plugin = array();
			foreach ( $lingue as $lingua ) {
				if ( $lingua === $info['lingua'] ) {
					continue;
				}
				$testo = mee_lang_stringa_in_memoria( $frase, $lingua, $sito, $info['lingua'] );
				if ( '' === $testo ) {
					$testo = mee_lang_stringa_dal_plugin( $frase, $lingua );
					if ( '' !== $testo ) {
						$dal_plugin[ $lingua ] = true;
					}
				}
				$traduzioni[ $lingua ] = $testo;
			}
			$righe[] = array(
				'frase'      => (string) $frase,
				'dominio'    => mee_lang_stringa_dominio( $frase ),
				'lingua'     => $info['lingua'],
				'fonte'      => $info['fonte'],
				'traduzioni' => $traduzioni,
				'dal_plugin' => $dal_plugin,
			);
		}

		return $righe;
	}
}

/**
 * [16/11/2026] Il salvataggio delle frasi della scheda «Strings».
 * Torna quante traduzioni ha scritto davvero.
 *
 * Le frasi si ritrovano dal loro hash (md5) fra quelle raccolte: il testo
 * inviato non fa mai da chiave. Si ignorano i testi vuoti e quelli uguali a
 * quello gia' in memoria.
 *
 * @param array  $inviate array( hash => array( lingua => testo ) ).
 * @param array  $attive  Le lingue attive.
 * @param string $sito    La lingua del sito.
 * @return int
 */
if ( ! function_exists( 'mee_lang_salva_stringhe' ) ) {
	function mee_lang_salva_stringhe( $inviate, $attive, $sito, $scelte = array() ) {
		$attive = array_map( 'strtolower', (array) $attive );
		$mappa  = array();
		foreach ( mee_lang_frasi_raccolte( $attive ) as $frase ) {
			$mappa[ md5( (string) $frase ) ] = (string) $frase;
		}

		$salvate = 0;
		$tutti = (array) $inviate + array_fill_keys( array_keys( (array) $scelte ), array() );
		foreach ( $tutti as $hash => $per_lingua ) {
			if ( ! is_array( $per_lingua ) || ! isset( $mappa[ (string) $hash ] ) ) {
				continue;
			}
			$frase = $mappa[ (string) $hash ];
				$scelta = isset( $scelte[ (string) $hash ] ) ? strtolower( (string) $scelte[ (string) $hash ] ) : '';
				if ( in_array( $scelta, $attive, true ) ) {
					$gia = get_option( 'mee_lang_stringhe_lingua', array() );
					$gia = is_array( $gia ) ? $gia : array();
					if ( ! isset( $gia[ (string) $hash ] ) || $gia[ (string) $hash ] !== $scelta ) {
						$gia[ (string) $hash ] = $scelta;
						update_option( 'mee_lang_stringhe_lingua', $gia, false );
					}
				}
				$origine = mee_lang_stringa_lingua( $frase, $attive, $sito );
			foreach ( $per_lingua as $lingua => $testo ) {
				$lingua = strtolower( (string) $lingua );
				$testo  = is_scalar( $testo ) ? trim( function_exists( 'sanitize_text_field' ) ? sanitize_text_field( (string) $testo ) : (string) $testo ) : '';
				if ( '' === $testo || ! in_array( $lingua, $attive, true ) || $lingua === $origine ) {
					continue;
				}
				if ( mee_lang_stringa_in_memoria( $frase, $lingua, $sito, $origine ) === $testo ) {
					continue;
				}
				if ( function_exists( 'mee_lang_memoria_salva_a_mano' ) && mee_lang_memoria_salva_a_mano( $frase, $origine, $lingua, $testo ) ) {
					$salvate++;
				}
			}
		}

		return $salvate;
	}
}

/**
 * [16/11/2026] L'azione del tasto «Save» della tabella «Strings».
 */
if ( ! function_exists( 'mee_lang_salva_stringhe_azione' ) ) {
	function mee_lang_salva_stringhe_azione() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You don\'t have permission to make this change.', 'mee-lang' ), 403 );
		}
		check_admin_referer( 'mee_lang_salva_stringhe' );

		$sito    = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
		$attive  = function_exists( 'mee_lang_lingue_attive' ) ? (array) mee_lang_lingue_attive() : array();
		$inviate = ( isset( $_POST['mee_lang_str'] ) && is_array( $_POST['mee_lang_str'] ) ) ? wp_unslash( $_POST['mee_lang_str'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- ogni valore passa da sanitize_text_field in mee_lang_salva_stringhe()
		$scelte = ( isset( $_POST['mee_lang_str_lingua'] ) && is_array( $_POST['mee_lang_str_lingua'] ) ) ? array_map( 'sanitize_key', wp_unslash( $_POST['mee_lang_str_lingua'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		mee_lang_salva_stringhe( $inviate, $attive, $sito, $scelte );

		if ( function_exists( 'mee_lang_torna_al_pannello' ) ) {
			mee_lang_torna_al_pannello( 'traduci', 'stringhe_salvate', array( 'cosa' => 'strings' ) );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=mee-lang&scheda=traduci&cosa=strings' ) );
		exit;
	}
}

/**
 * [16/11/2026] Il tasto «Translate with AI» della tabella «Strings»: traduce
 * le frasi mancanti della pagina corrente con il fornitore scelto nelle
 * Impostazioni. Riusa `mee_lang_traduci_testo()` e salva con la macchina
 * (`mee_lang_memoria_salva`), cosi' non calpesta mai una traduzione a mano.
 */
if ( ! function_exists( 'mee_lang_stringhe_ai_azione' ) ) {
	function mee_lang_stringhe_ai_azione() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You don\'t have permission to make this change.', 'mee-lang' ), 403 );
		}
		check_admin_referer( 'mee_lang_stringhe_ai' );

		$sito   = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
		$lingua = strtolower( sanitize_key( isset( $_POST['mee_lang_lingua'] ) ? wp_unslash( $_POST['mee_lang_lingua'] ) : '' ) );
		$da     = max( 0, (int) ( isset( $_POST['stringhe_da'] ) ? wp_unslash( $_POST['stringhe_da'] ) : 0 ) );

		if ( '' !== $lingua && function_exists( 'mee_lang_traduci_testo' ) && function_exists( 'mee_lang_memoria_salva' ) ) {
			foreach ( mee_lang_translate_righe_stringhe( array( $lingua ), $da ) as $riga ) {
				if ( '' !== (string) $riga['traduzioni'][ $lingua ] ) {
					continue;
				}
				$tradotto = mee_lang_traduci_testo( (string) $riga['frase'], $sito, $lingua );
				if ( is_string( $tradotto ) && '' !== trim( $tradotto ) && $tradotto !== $riga['frase'] ) {
					mee_lang_memoria_salva( (string) $riga['frase'], $sito, $lingua, $tradotto );
				}
			}
		}

		if ( function_exists( 'mee_lang_torna_al_pannello' ) ) {
			mee_lang_torna_al_pannello( 'traduci', 'stringhe_salvate', array( 'cosa' => 'strings' ) );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=mee-lang&scheda=traduci&cosa=strings' ) );
		exit;
	}
}

if ( function_exists( 'add_action' ) ) {
	add_action( 'admin_post_mee_lang_salva_stringhe', 'mee_lang_salva_stringhe_azione' );
	add_action( 'admin_post_mee_lang_stringhe_ai', 'mee_lang_stringhe_ai_azione' );
}

if ( ! defined( 'MEE_LANG_STRINGHE' ) ) {
	define( 'MEE_LANG_STRINGHE', true );
	add_filter( 'gettext', 'mee_lang_stringhe_traduci', 20, 3 );
	add_action( 'shutdown', 'mee_lang_stringhe_salva_viste' );
}
