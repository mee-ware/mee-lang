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
 * Le lingue di partenza da provare per una frase, in ordine: la lingua del
 * sito, l'inglese, poi le altre lingue attive del sito. Una frase salvata
 * in scheda puo' avere come origine una lingua diversa da quella del sito:
 * senza provarla, in pubblico quella traduzione non si troverebbe mai.
 *
 * @param string $sito   La lingua del sito.
 * @param string $lingua La lingua di arrivo (quella della pagina).
 * @return string[]
 */
function mee_lang_stringhe_origini( $sito, $lingua ) {
	static $cache = array();
	$chiave = (string) $sito . '|' . (string) $lingua;
	if ( isset( $cache[ $chiave ] ) ) {
	    return $cache[ $chiave ];
	}
	$lista = array( (string) $sito, 'en' );
	if ( function_exists( 'mee_lang_lingua_traduzione' ) ) {
		$lista[] = strtolower( trim( (string) mee_lang_lingua_traduzione() ) );
	}
	$lista = array_values( array_unique( array_filter( $lista ) ) );
	$cache[ $chiave ] = $lista;
	return $lista;
}

/**
 * Cerca la traduzione gia' in memoria per un testo che WordPress sta per
 * stampare in pubblico e la restituisce; se non c'e', annota il testo fra
 * quelli da tradurre e restituisce il testo com'e'.
 *
 * I testi provati sono il testo gia' passato dai cataloghi (.po) e le forme
 * originali del codice (singolare e plurale, dove ci sono): una traduzione
 * salvata in scheda puo' stare sotto qualunque di queste forme e sotto
 * qualunque lingua di partenza attiva, non solo sotto la lingua del sito
 * o l'inglese.
 *
 * @param string   $tradotto Il testo scelto dai cataloghi di WordPress.
 * @param string[] $originali Le forme originali del codice.
 * @param string   $dominio   Il text domain.
 * @return string
 */
function mee_lang_stringhe_applica( $tradotto, $originali, $dominio ) {
	if ( ! is_string( $tradotto ) || trim( $tradotto ) === '' ) {
	    return $tradotto;
	}
	if ( function_exists( 'is_admin' ) && is_admin() ) {
	    return $tradotto;
	}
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
	$testi = array( $tradotto );
	foreach ( (array) $originali as $forma ) {
	    if ( is_string( $forma ) && trim( $forma ) !== '' && ! in_array( $forma, $testi, true ) ) {
	        $testi[] = $forma;
	    }
	}
	$origini = mee_lang_stringhe_origini( $sito, $lingua );
	$tutte = mee_lang_stringhe_della_lingua( $lingua );
	if ( null !== $tutte && function_exists( 'mee_lang_impronta_testo' ) ) {
	    foreach ( $testi as $testo ) {
	        foreach ( $origini as $da ) {
	            $chiave = mee_lang_impronta_testo( $testo, $da, $lingua );
	            if ( isset( $tutte[ $chiave ] ) && '' !== trim( (string) $tutte[ $chiave ] ) ) {
	                return (string) $tutte[ $chiave ];
	            }
	        }
	    }
	    mee_lang_stringhe_viste( $lingua, $tradotto );
	    mee_lang_stringa_dominio_visto( $tradotto, $dominio );
	    return $tradotto;
	}
	foreach ( $testi as $testo ) {
	    foreach ( $origini as $da ) {
	        $risultato = mee_lang_memoria_cerca( $testo, $da, $lingua );
	        if ( is_array( $risultato ) && isset( $risultato['tradotto'] ) && is_string( $risultato['tradotto'] ) && trim( $risultato['tradotto'] ) !== '' ) {
	            return $risultato['tradotto'];
	        }
	        if ( is_string( $risultato ) && trim( $risultato ) !== '' ) {
	            return $risultato;
	        }
	    }
	}
	mee_lang_stringhe_viste( $lingua, $tradotto );
	mee_lang_stringa_dominio_visto( $tradotto, $dominio );
	return $tradotto;
}

/**
 * Filtra le stringhe gettext per tradurle o raccoglierle se mancanti.
 */
function mee_lang_stringhe_traduci( $tradotto, $originale, $dominio ) {
	return mee_lang_stringhe_applica( $tradotto, array( $originale ), $dominio );
}

/**
 * Come sopra, per i testi con contesto (la funzione _x di WordPress):
 * la traduzione in memoria si cerca sul testo, il contesto serve solo a
 * scegliere la forma giusta nel codice del tema o del plugin.
 */
function mee_lang_stringhe_traduci_contesto( $tradotto, $testo, $contesto, $dominio ) {
	return mee_lang_stringhe_applica( $tradotto, array( $testo ), $dominio );
}

/**
 * Come sopra, per i testi singolare/plurale (la funzione _n di WordPress):
 * si provano entrambe le forme originali, cosi' una traduzione salvata
 * sulla forma singolare si mostra anche quando WordPress ha scelto il
 * plurale, e viceversa il testo mancante finisce fra quelli da tradurre.
 */
function mee_lang_stringhe_traduci_plurale( $tradotto, $singolare, $plurale, $numero, $dominio ) {
	$forme = ( 1 == $numero ) ? array( $singolare, $plurale ) : array( $plurale, $singolare );
	return mee_lang_stringhe_applica( $tradotto, $forme, $dominio );
}

/**
 * Singolare/plurale con contesto (la funzione _nx di WordPress).
 */
function mee_lang_stringhe_traduci_plurale_contesto( $tradotto, $singolare, $plurale, $numero, $contesto, $dominio ) {
	$forme = ( 1 == $numero ) ? array( $singolare, $plurale ) : array( $plurale, $singolare );
	return mee_lang_stringhe_applica( $tradotto, $forme, $dominio );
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
		$attive  = array( $sito );
		if ( function_exists( 'mee_lang_lingua_traduzione' ) ) {
			$traduzione = (string) mee_lang_lingua_traduzione();
			if ( '' !== $traduzione ) {
				$attive[] = $traduzione;
			}
		}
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
		/* [28/12/2026] Una lingua che non e' quella di traduzione non fa la prova
		   in silenzio: si torna al pannello con l'errore, cosi' si capisce perche'
		   nessuna frase e' tradotta. */
		if ( '' !== $lingua && ( ! function_exists( 'mee_lang_lingua_traduzione' ) || $lingua !== (string) mee_lang_lingua_traduzione() ) ) {
			if ( function_exists( 'mee_lang_torna_al_pannello' ) ) {
				mee_lang_torna_al_pannello( 'traduci', 'non_valida', array( 'cosa' => 'strings' ) );
			}
			wp_safe_redirect( admin_url( 'admin.php?page=mee-lang&scheda=traduci&cosa=strings&mee_lang_esito=non_valida' ) );
			exit;
		}
		$da     = max( 0, absint( isset( $_POST['stringhe_da'] ) ? wp_unslash( $_POST['stringhe_da'] ) : 0 ) );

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
	add_filter( 'gettext_with_context', 'mee_lang_stringhe_traduci_contesto', 20, 4 );
	add_filter( 'ngettext', 'mee_lang_stringhe_traduci_plurale', 20, 5 );
	add_filter( 'ngettext_with_context', 'mee_lang_stringhe_traduci_plurale_contesto', 20, 6 );
	add_action( 'shutdown', 'mee_lang_stringhe_salva_viste' );
}
