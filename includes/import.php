<?php
/**
 * mee-lang - il motore dell'import: si ADOTTA, non si ricrea.
 *
 * PERCHE' "ADOTTARE" E NON "RICREARE". Chi arriva da WPML o da Polylang ha gia'
 * le pagine tradotte, con i suoi link, le sue foto, i suoi incassi: sono pagine
 * vere, indicizzate da Google. Il motore NON crea copie nuove e NON sposta
 * niente: prende i post che ci sono gia' e scrive su ognuno i NOSTRI tre meta
 * (`mee_lang`, `mee_lang_base`, `mee_lang_gruppo`). Da quel momento quelle
 * pagine sono di mee-lang, e restano esattamente dove sono.
 *
 * LA FONTE NON SI CANCELLA MAI. Qui dentro non c'e' un `delete_post_meta` dei
 * meta dell'altro plugin, non c'e' una `icl_*`, non c'e' una `pll_*`. La fonte e'
 * la rete di sicurezza del cliente: se l'import va storto si annulla (vedi
 * `mee_lang_import_annulla()`) e il sito e' come prima. [31/10/2026] A fine import
 * il vecchio plugin si SPEGNE (non si cancella: i suoi dati restano), perche'
 * acceso insieme a mee-lang rompeva /en/; l'annulla lo riaccende. La pulizia dei
 * dati dell'altro plugin resta un passo separato, esplicito.
 *
 * A BLOCCHI, GUIDATO DAL BROWSER. Un hosting di ristorante ha
 * `max_execution_time` a 30 secondi: adottare 200 gruppi in una richiesta sola
 * va in timeout a meta' e il cliente non sa dove e' arrivato. Quindi il lavoro
 * vive nell'option `mee_lang_import` e il browser chiama
 * `mee_lang_import_un_pezzo()` finche' lo stato non e' `finito`. Se il browser
 * si chiude, il lavoro riprende da dove era: **importare due volte non duplica
 * niente** (vedi `mee_lang_import_gia_fatto()`).
 *
 * NELL'OPTION NON ENTRA IL CONTENUTO DEI POST: solo conteggi e puntatori. Un
 * lavoro con dentro 200 pagine gonfierebbe il database di alcuni megabyte, e le
 * pagine stanno gia' nei post.
 *
 * Regole dure rispettate: funzioni procedurali con prefisso `mee_lang_`,
 * commenti in italiano, niente classi, niente `suppress_filters`, nessuna
 * chiamata di rete, niente SQL scritto a mano (le letture le fanno i lettori,
 * le scritture passano da `update_post_meta`/`update_option`).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Le tre option del motore. Sono scritte QUI e in nessun altro posto.
   `mee_lang_import` tiene i lavori, `mee_lang_import_toccati` gli ID toccati
   (serve all'annulla) e `mee_lang_import_lingue` la mappa delle lingue
   confermata dall'utente. Vanno aggiunte all'elenco di
   `mee_lang_cosa_si_cancella()` in attivazione.php: e' una cosa del lead,
   questo file non lo tocca. */

/**
 * Tutti i lavori salvati, come array (vuoto se non c'e' niente o se l'option e'
 * storta).
 *
 * Si legge SEMPRE da qui: un `get_option` solo per funzione, come nella coda.
 */
if ( ! function_exists( 'mee_lang_import_leggi' ) ) {
	function mee_lang_import_leggi() {
		$lavori = get_option( 'mee_lang_import', array() );

		return is_array( $lavori ) ? $lavori : array();
	}
}

/**
 * Scrive i lavori nell'option. Torna true se ha scritto.
 */
if ( ! function_exists( 'mee_lang_import_scrivi' ) ) {
	function mee_lang_import_scrivi( $lavori ) {
		return (bool) update_option( 'mee_lang_import', is_array( $lavori ) ? $lavori : array() );
	}
}

/**
 * Gli ID toccati, per lavoro: array( id_lavoro => array( 'quando' => int, 'post' => array( int ) ) ).
 */
if ( ! function_exists( 'mee_lang_import_toccati_leggi' ) ) {
	function mee_lang_import_toccati_leggi() {
		$toccati = get_option( 'mee_lang_import_toccati', array() );

		return is_array( $toccati ) ? $toccati : array();
	}
}

/**
 * Registra gli ID che un lavoro ha toccato DAVVERO (le pagine su cui abbiamo
 * scritto i nostri meta). Serve all'annulla: si toglie SOLO quello che abbiamo
 * scritto noi, mai quello che c'era prima.
 *
 * @param string $id    L'id del lavoro.
 * @param array  $post  Gli ID dei post su cui si e' scritto adesso.
 * @return bool
 */
if ( ! function_exists( 'mee_lang_import_registra_toccati' ) ) {
	function mee_lang_import_registra_toccati( $id, $post, $termini = array() ) {
		$id   = (string) $id;
		$post = array_values( array_unique( array_map( 'intval', (array) $post ) ) );
		$post = array_values( array_filter( $post ) );
		$termini = (array) $termini;
		if ( '' === $id || ( array() === $post && array() === $termini ) ) {
			return false;
		}

		$toccati = mee_lang_import_toccati_leggi();
		$prima   = ( isset( $toccati[ $id ]['post'] ) && is_array( $toccati[ $id ]['post'] ) ) ? array_map( 'intval', $toccati[ $id ]['post'] ) : array();
		$prima_termini = ( isset( $toccati[ $id ]['termini'] ) && is_array( $toccati[ $id ]['termini'] ) ) ? $toccati[ $id ]['termini'] : array();
		foreach ( $termini as $term_id => $tassonomia ) {
			$term_id = (int) $term_id;
			$tassonomia = (string) $tassonomia;
			if ( $term_id > 0 && in_array( $tassonomia, array( 'category', 'post_tag', 'product_cat', 'product_tag' ), true ) ) {
				$prima_termini[ $term_id ] = $tassonomia;
			}
		}

		$toccati[ $id ] = array(
			'quando'  => time(),
			'post'    => array_values( array_unique( array_merge( $prima, $post ) ) ),
			'termini' => $prima_termini,
		);

		return (bool) update_option( 'mee_lang_import_toccati', $toccati );
	}
}

/**
 * La mappa delle lingue confermata dall'utente, per lavoro:
 * array( id_lavoro => array( codice_fonte => codice_mee_lang ) ).
 */
if ( ! function_exists( 'mee_lang_import_lingue_leggi' ) ) {
	function mee_lang_import_lingue_leggi() {
		$lingue = get_option( 'mee_lang_import_lingue', array() );

		return is_array( $lingue ) ? $lingue : array();
	}
}

/**
 * Un lavoro trovato per id, con i valori sempre della forma giusta: un lavoro
 * scritto da una versione vecchia non deve far esplodere niente.
 */
if ( ! function_exists( 'mee_lang_import_normalizza' ) ) {
	function mee_lang_import_normalizza( $lavoro ) {
		$lavoro = (array) $lavoro;

		return array(
			'id'               => isset( $lavoro['id'] ) ? (string) $lavoro['id'] : '',
			'fonte'            => isset( $lavoro['fonte'] ) ? strtolower( (string) $lavoro['fonte'] ) : '',
			'totale'           => isset( $lavoro['totale'] ) ? (int) $lavoro['totale'] : 0,
			'fatti'            => isset( $lavoro['fatti'] ) ? (int) $lavoro['fatti'] : 0,
			'adottati'         => isset( $lavoro['adottati'] ) ? (int) $lavoro['adottati'] : 0,
			'falliti'          => isset( $lavoro['falliti'] ) ? (int) $lavoro['falliti'] : 0,
			'stato'            => isset( $lavoro['stato'] ) ? (string) $lavoro['stato'] : 'in_corso',
			'creato'           => isset( $lavoro['creato'] ) ? (int) $lavoro['creato'] : 0,
			'da'               => isset( $lavoro['da'] ) ? (int) $lavoro['da'] : 0,
			'fase'             => isset( $lavoro['fase'] ) ? (string) $lavoro['fase'] : 'gruppi',
			'termini'          => isset( $lavoro['termini'] ) ? (int) $lavoro['termini'] : 0,
			'termini_da'       => isset( $lavoro['termini_da'] ) ? (int) $lavoro['termini_da'] : 0,
			'termini_fatti'    => isset( $lavoro['termini_fatti'] ) ? (int) $lavoro['termini_fatti'] : 0,
			'orfani'           => isset( $lavoro['orfani'] ) ? (int) $lavoro['orfani'] : 0,
			'stringhe'         => isset( $lavoro['stringhe'] ) ? (int) $lavoro['stringhe'] : 0,
			'stringhe_da'      => isset( $lavoro['stringhe_da'] ) ? (int) $lavoro['stringhe_da'] : 0,
			'stringhe_salvate' => isset( $lavoro['stringhe_salvate'] ) ? (int) $lavoro['stringhe_salvate'] : 0,
			'stringhe_saltate' => isset( $lavoro['stringhe_saltate'] ) ? (int) $lavoro['stringhe_saltate'] : 0,
			'copie_da'         => isset( $lavoro['copie_da'] ) ? (int) $lavoro['copie_da'] : 0,
			'copie_fatte'      => isset( $lavoro['copie_fatte'] ) ? (int) $lavoro['copie_fatte'] : 0,
		);
	}
}

/**
 * Un lavoro, per id. `false` se non c'e' (mai `null`: chi chiama deve poter
 * scrivere `if ( ! $lavoro )`).
 */
if ( ! function_exists( 'mee_lang_import_lavoro' ) ) {
	function mee_lang_import_lavoro( $id ) {
		$id     = (string) $id;
		$lavori = mee_lang_import_leggi();

		if ( '' === $id || ! isset( $lavori[ $id ] ) ) {
			return false;
		}

		return mee_lang_import_normalizza( $lavori[ $id ] );
	}
}

/**
 * Tutti i lavori, **dal piu' recente**: e' l'ordine in cui il pannello li
 * guarda, e il primo e' quello che la barra di avanzamento mostra.
 */
if ( ! function_exists( 'mee_lang_import_elenco' ) ) {
	function mee_lang_import_elenco() {
		$lavori = array();
		foreach ( mee_lang_import_leggi() as $lavoro ) {
			$lavori[] = mee_lang_import_normalizza( $lavoro );
		}

		usort(
			$lavori,
			function ( $uno, $due ) {
				if ( $uno['creato'] === $due['creato'] ) {
					return strcmp( (string) $due['id'], (string) $uno['id'] );
				}
				return ( $due['creato'] > $uno['creato'] ) ? 1 : -1;
			}
		);

		return $lavori;
	}
}

/**
 * Il lavoro piu' recente ancora da fare, o `false`.
 *
 * Serve alla barra: se c'e', il pannello la mostra e il JavaScript ricomincia a
 * chiamare. Se non c'e', non c'e' niente da guardare.
 */
if ( ! function_exists( 'mee_lang_import_in_corso' ) ) {
	function mee_lang_import_in_corso() {
		foreach ( mee_lang_import_elenco() as $lavoro ) {
			if ( 'in_corso' === $lavoro['stato'] && 'fine' !== $lavoro['fase'] ) {
				return $lavoro;
			}
		}

		return false;
	}
}

/**
 * Aggiorna un lavoro nell'option. Torna false se l'id non c'e'.
 */
if ( ! function_exists( 'mee_lang_import_aggiorna' ) ) {
	function mee_lang_import_aggiorna( $lavoro ) {
		$lavoro = mee_lang_import_normalizza( $lavoro );
		if ( '' === $lavoro['id'] ) {
			return false;
		}

		$lavori                  = mee_lang_import_leggi();
		$lavori[ $lavoro['id'] ] = $lavoro;

		return mee_lang_import_scrivi( $lavori );
	}
}

/* -------------------------------------------------------------------------
 * Il riassunto per il pannello e il preventivo (dry-run)
 * ---------------------------------------------------------------------- */

/**
 * Che plugin multilingue ho trovato su questo sito: il riassunto per il
 * pannello.
 *
 * Torna `array()` se i lettori non ci sono ancora (lettori.php non e' arrivato):
 * chi chiama deve poter dire "I lettori non sono ancora installati" invece di
 * morire.
 *
 * @return array codice => array( 'nome', 'presente', 'gruppi', 'stringhe', 'lingue' ).
 */
if ( ! function_exists( 'mee_lang_import_fonti' ) ) {
	function mee_lang_import_fonti() {
		if ( ! function_exists( 'mee_lang_lettori' ) ) {
			return array();
		}
		$lettori = mee_lang_lettori();
		if ( ! is_array( $lettori ) || array() === $lettori ) {
			return array();
		}

		$fuori = array();
		foreach ( $lettori as $codice => $dati ) {
			$codice   = (string) $codice;
			$dati     = (array) $dati;
			$presente = ! empty( $dati['presente'] );

			$lingue   = 0;
			$gruppi   = 0;
			$stringhe = 0;
			if ( $presente ) {
				if ( function_exists( 'mee_lang_lettore_lingue' ) ) {
					$lingue = count( (array) mee_lang_lettore_lingue( $codice ) );
				}
				if ( function_exists( 'mee_lang_lettore_quanti_gruppi' ) ) {
					$gruppi = (int) mee_lang_lettore_quanti_gruppi( $codice );
				}
				if ( function_exists( 'mee_lang_lettore_quante_stringhe' ) ) {
					$stringhe = (int) mee_lang_lettore_quante_stringhe( $codice );
				}
			}

			$fuori[ $codice ] = array(
				'nome'     => isset( $dati['nome'] ) ? (string) $dati['nome'] : strtoupper( $codice ),
				'presente' => $presente,
				'gruppi'   => $gruppi,
				'stringhe' => $stringhe,
				'lingue'   => $lingue,
			);
		}

		return $fuori;
	}
}

/**
 * Quel post ha GIA' i nostri meta, e sono coerenti?
 *
 * E' la prova dell'idempotenza: `mee_lang` scritto **e** `mee_lang_gruppo` che
 * lo contiene. Se manca uno dei due il post non e' nostro e si adotta.
 */
if ( ! function_exists( 'mee_lang_import_gia_fatto' ) ) {
	function mee_lang_import_gia_fatto( $post_id ) {
		$post_id = (int) $post_id;
		if ( $post_id <= 0 ) {
			return false;
		}
		if ( ! function_exists( 'mee_lang_lingua_del_post' ) || ! function_exists( 'mee_lang_gruppo' ) ) {
			return false;
		}

		$lingua = (string) mee_lang_lingua_del_post( $post_id );
		if ( '' === $lingua ) {
			return false;
		}

		$gruppo = mee_lang_gruppo( $post_id );
		if ( ! is_array( $gruppo ) || ! isset( $gruppo[ $lingua ] ) ) {
			return false;
		}

		return (int) $gruppo[ $lingua ] === $post_id;
	}
}

/**
 * Gli ID dichiarati da un gruppo (senza controllare che esistano).
 *
 * Dentro ci sono i membri **mappati** e anche quelli in una lingua che non
 * riconosciamo: se l'utente conferma quella lingua il membro diventa nostro
 * come gli altri, e il preventivo non deve riproporre un gruppo che abbiamo
 * gia' adottato.
 *
 * @param array $gruppo Un gruppo normalizzato dal lettore.
 * @return array Elenco di ID interi.
 */
if ( ! function_exists( 'mee_lang_import_id_del_gruppo' ) ) {
	function mee_lang_import_id_del_gruppo( $gruppo ) {
		$gruppo = (array) $gruppo;

		/* `non_mappati` puo' non esserci (i lettori non sono aggiornati):
		   in quel caso vale array() e non si muore. */
		$elenchi = array(
			(array) ( isset( $gruppo['membri'] ) ? $gruppo['membri'] : array() ),
			(array) ( isset( $gruppo['non_mappati'] ) ? $gruppo['non_mappati'] : array() ),
		);

		$fuori = array();
		foreach ( $elenchi as $elenco ) {
			foreach ( $elenco as $dati ) {
				$id = is_array( $dati ) && isset( $dati['id'] ) ? (int) $dati['id'] : 0;
				if ( $id > 0 ) {
					$fuori[] = $id;
				}
			}
		}

		return $fuori;
	}
}

/**
 * Il gruppo e' gia' tutto nostro? (tutti i membri, non uno solo)
 */
if ( ! function_exists( 'mee_lang_import_gruppo_gia_fatto' ) ) {
	function mee_lang_import_gruppo_gia_fatto( $gruppo ) {
		$ids = mee_lang_import_id_del_gruppo( $gruppo );
		if ( count( $ids ) < 2 ) {
			return false;
		}
		foreach ( $ids as $id ) {
			if ( ! mee_lang_import_gia_fatto( $id ) ) {
				return false;
			}
		}

		return true;
	}
}

/**
 * Quanti gruppi della fonte sono gia' nostri.
 *
 * Si legge la fonte a blocchi e si guarda gruppo per gruppo: e' l'unico modo
 * onesto di dire "12 li hai gia' importati". Il preventivo si paga una volta
 * sola, quando l'utente chiede "cosa mi porti dentro?".
 */
if ( ! function_exists( 'mee_lang_import_gruppi_gia_fatti' ) ) {
	function mee_lang_import_gruppi_gia_fatti( $fonte ) {
		if ( ! function_exists( 'mee_lang_lettore_gruppi' ) ) {
			return 0;
		}

		$blocco = 200;
		$da     = 0;
		$giri   = 0;
		$fatti  = 0;
		$totale = function_exists( 'mee_lang_lettore_quanti_gruppi' ) ? (int) mee_lang_lettore_quanti_gruppi( $fonte ) : 0;

		/* Tetto di sicurezza: 200 blocchi da 200 gruppi. Oltre non e' un sito
		   di ristorante, e' un archivio: meglio fermarsi che far morire la
		   richiesta. */
		while ( $giri < 200 ) {
			$giri++;
			$gruppi = mee_lang_lettore_gruppi( $fonte, $da, $blocco );
			if ( ! is_array( $gruppi ) || array() === $gruppi ) {
				break;
			}
			foreach ( $gruppi as $gruppo ) {
				if ( mee_lang_import_gruppo_gia_fatto( $gruppo ) ) {
					$fatti++;
				}
			}
			$da += $blocco;
			if ( $totale > 0 && $da >= $totale ) {
				break;
			}
		}

		return $fatti;
	}
}

/**
 * IL PREVENTIVO: cosa si porterebbe dentro da questa fonte, PRIMA di scrivere
 * qualsiasi cosa.
 *
 * **NON SCRIVE NIENTE.** Non una option, non un meta, non un post: e' una
 * lettura. La prova lo conta con i contatori di scrittura del WordPress finto.
 *
 * Torna sempre la stessa forma, anche quando non c'e' niente da importare o i
 * lettori non ci sono: cosi' il pannello non deve indovinare i campi.
 *
 * @param string $fonte 'wpml' | 'polylang'.
 * @return array
 */
if ( ! function_exists( 'mee_lang_import_prova' ) ) {
	function mee_lang_import_prova( $fonte ) {
		$fonte = strtolower( trim( (string) $fonte ) );

		/* [11/11/2026] IL CONTO SI FA UNA VOLTA SOLA. Contare 275 pagine dentro
		   WPML porta via piu' del tempo massimo del server: premendo «Import now»
		   il modulo ricalcolava tutto e andava in timeout, e non importava niente
		   (successo davvero su Breed, 155 pagine). Il risultato resta in memoria
		   dieci minuti: chi preme «vediamo cosa importerebbe» lo scalda, e
		   l'avvio lo ritrova gia' pronto. */
		$chiave_cache = 'mee_lang_prova_' . md5( $fonte );
		$in_cache     = function_exists( 'get_transient' ) ? get_transient( $chiave_cache ) : false;
		if ( is_array( $in_cache ) ) {
			return $in_cache;
		}
		$fuori = array(
			'fonte'       => $fonte,
			'lingue'      => array(),
			'base'        => '',
			'gruppi'      => 0,
			'post'        => 0,
			'orfani'      => 0,
			'stringhe'    => 0,
			'termini'     => 0,
			'commenti'    => 0,
			'ignote'      => array(),
			'ignote_post' => 0,
			'gia_fatti'   => 0,
			'da_fare'     => 0,
			'problemi'    => array(),
		);

		if ( '' === $fonte ) {
			$fuori['problemi'][] = __( 'I do not know which plugin to import from: pick one.', 'mee-lang' );
			return $fuori;
		}

		/* I lettori non ci sono ancora: si dice e basta, non si muore. */
		if ( ! function_exists( 'mee_lang_lettore_dry_run' ) ) {
			$fuori['problemi'][] = __( 'The readers are not installed yet.', 'mee-lang' );
			return $fuori;
		}

		$dry = mee_lang_lettore_dry_run( $fonte );
		if ( ! is_array( $dry ) || array() === $dry ) {
			$fuori['problemi'][] = __( 'I found nothing to import from this plugin.', 'mee-lang' );
			return $fuori;
		}

		$fuori['lingue']   = isset( $dry['lingue'] ) && is_array( $dry['lingue'] ) ? $dry['lingue'] : array();
		$fuori['base']     = isset( $dry['base'] ) ? (string) $dry['base'] : '';
		$fuori['gruppi']   = isset( $dry['gruppi'] ) ? (int) $dry['gruppi'] : 0;
		$fuori['post']     = isset( $dry['post'] ) ? (int) $dry['post'] : 0;
		$fuori['orfani']   = isset( $dry['orfani'] ) ? (int) $dry['orfani'] : 0;
		$fuori['stringhe'] = isset( $dry['stringhe'] ) ? (int) $dry['stringhe'] : 0;
		$fuori['termini']  = isset( $dry['termini'] ) ? (int) $dry['termini'] : 0;
		$fuori['commenti'] = isset( $dry['commenti'] ) ? (int) $dry['commenti'] : 0;
		$fuori['ignote']   = isset( $dry['ignote'] ) && is_array( $dry['ignote'] ) ? array_values( array_map( 'strval', $dry['ignote'] ) ) : array();

		/* Quante PAGINE stanno dietro le lingue ignote: e' quello che il
		   pannello dice al cliente ("12 pagine sono in lingue che non
		   riconosco"). Se il lettore non manda ancora la voce si parte da 0,
		   non si inventa e non si muore. */
		$fuori['ignote_post'] = isset( $dry['ignote_post'] ) ? (int) $dry['ignote_post'] : 0;

		$fuori['gia_fatti'] = mee_lang_import_gruppi_gia_fatti( $fonte );

		/* "Da fare" sono i gruppi VERI che restano: dai gruppi in tutto si
		   tolgono gli avanzi (che non si possono importare) e quelli gia'
		   nostri. Senza togliere gli avanzi il numero sarebbe piu' alto del
		   vero e la barra non arriverebbe mai in fondo. */
		$fuori['da_fare'] = max( 0, $fuori['gruppi'] - $fuori['orfani'] - $fuori['gia_fatti'] );

		$fuori['problemi'] = mee_lang_import_problemi( $fuori );

		/* [11/11/2026] Il conto resta in memoria dieci minuti: cosi'
		   l'avvio dell'import non lo ricalcola e non va in timeout. */
		if ( function_exists( 'set_transient' ) ) {
			set_transient( $chiave_cache, $fuori, 10 * MINUTE_IN_SECONDS );
		}
		return $fuori;
	}
}

/**
 * I problemi del preventivo, in italiano semplice: frasi che il cliente legge
 * cosi' come sono. Non sono errori: sono cose da sapere prima di partire.
 *
 * @param array $prova Il preventivo.
 * @return array Elenco di frasi.
 */
if ( ! function_exists( 'mee_lang_import_problemi' ) ) {
	function mee_lang_import_problemi( $prova ) {
		$prova    = (array) $prova;
		$problemi = array();

		$ignote = isset( $prova['ignote'] ) ? (array) $prova['ignote'] : array();
		if ( ! empty( $ignote ) ) {
			$problemi[] = sprintf(
				/* translators: %d: quante lingue non riconosciute. */
				_n( '%d language I do not recognize: pick it.', '%d languages I do not recognize: pick them.', count( $ignote ), 'mee-lang' ),
				count( $ignote )
			);
		}

		/* Le PAGINE dietro le lingue ignote: si dice solo se ce ne sono. Se
		   l'utente non conferma quella lingua, quelle pagine restano fuori:
		   meglio dirlo prima, non dopo. */
		$ignote_post = isset( $prova['ignote_post'] ) ? (int) $prova['ignote_post'] : 0;
		if ( $ignote_post > 0 ) {
			$problemi[] = sprintf(
				/* translators: %d: quante pagine sono in una lingua che non riconosciamo. */
				_n( '%d page is in a language I do not recognize: tell me what it is, or I will not bring it in.', '%d pages are in languages I do not recognize: tell me what they are, or I will not bring them in.', $ignote_post, 'mee-lang' ),
				$ignote_post
			);
		}

		$gia = isset( $prova['gia_fatti'] ) ? (int) $prova['gia_fatti'] : 0;
		if ( $gia > 0 ) {
			$problemi[] = sprintf(
				/* translators: %d: quanti gruppi sono gia' stati importati. */
				_n( '%d group was already imported: I will not touch it.', '%d groups were already imported: I will not touch them.', $gia, 'mee-lang' ),
				$gia
			);
		}

		$gruppi = isset( $prova['gruppi'] ) ? (int) $prova['gruppi'] : 0;
		/* TranslatePress, WPGlobus e qTranslate non hanno pagine collegate: portano solo
		   stringhe. Con stringhe da importare "niente da importare" sarebbe falso. */
		if ( $gruppi <= 0 && ( isset( $prova['stringhe'] ) ? (int) $prova['stringhe'] : 0 ) <= 0 ) {
			$problemi[] = __( 'There are no translated pages to bring in: there is nothing to import.', 'mee-lang' );
		}

		$stringhe = isset( $prova['stringhe'] ) ? (int) $prova['stringhe'] : 0;
		if ( $stringhe > 0 && ! function_exists( 'mee_lang_memoria_salva_a_mano' ) ) {
			$problemi[] = __( 'The translated strings cannot be brought in right now: the translation storage is missing.', 'mee-lang' );
		}

		$termini = isset( $prova['termini'] ) ? (int) $prova['termini'] : 0;
		if ( $termini > 0 ) {
			$fonte_termini = isset( $prova['fonte'] ) ? (string) $prova['fonte'] : '';
			$frase_termini = in_array( $fonte_termini, array( 'wpml', 'polylang' ), true )
				/* translators: %d: quanti termini tradotti (categorie, tag). */
				? _n( '%d translated term will be imported.', '%d translated terms will be imported.', $termini, 'mee-lang' )
				/* translators: %d: quanti termini tradotti (categorie, tag). */
				: _n( '%d translated term stays in the other plugin: this reader does not import terms yet.', '%d translated terms stay in the other plugin: this reader does not import terms yet.', $termini, 'mee-lang' );
			$problemi[] = sprintf(
				/* translators: %d: quanti termini (categorie, tag) tradotti. */
				$frase_termini,
				$termini
			);
		}

		$commenti = isset( $prova['commenti'] ) ? (int) $prova['commenti'] : 0;
		if ( $commenti > 0 ) {
			$problemi[] = sprintf(
				/* translators: %d: quanti commenti tradotti. */
				_n( '%d translated comment stays where it is.', '%d translated comments stay where they are.', $commenti, 'mee-lang' ),
				$commenti
			);
		}

		return $problemi;
	}
}

/* -------------------------------------------------------------------------
 * Adottare un gruppo
 * ---------------------------------------------------------------------- */

/**
 * L'ultimo esito di `mee_lang_import_adotta_gruppo()`: gli ID su cui ha scritto
 * ADESSO (array vuoto se non ha scritto niente).
 *
 * Serve a `mee_lang_import_un_pezzo()` per registrare gli ID da poter
 * annullare: si registra SOLO quello che abbiamo scritto noi, mai un gruppo
 * gia' fatto da un lavoro precedente.
 */
if ( ! function_exists( 'mee_lang_import_ultimi_toccati' ) ) {
	function mee_lang_import_ultimi_toccati( $ids = null ) {
		static $ultimi = array();
		if ( null !== $ids ) {
			$ultimi = array_values( array_map( 'intval', (array) $ids ) );
		}

		return $ultimi;
	}
}

/**
 * I membri di un gruppo che si possono adottare: la lingua e' mappata (non e'
 * `''`) e il post c'e' ancora.
 *
 * Si guardano DUE elenchi, con lo stesso giro e le stesse regole:
 *  - `membri`, i cui codici sono lingue che il lettore riconosce;
 *  - `non_mappati`, i cui codici sono quelli della FONTE (es. `zz`) e che
 *    l'utente puo' aver confermato nel pannello. E' la mappa confermata a
 *    comandare: se manda a stringa vuota ("non importare questa lingua") quel
 *    membro si salta, se manda a un codice nostro si adotta con quel codice.
 *
 * `non_mappati` puo' non esserci (i lettori non sono ancora aggiornati): vale
 * `array()` e non si muore. L'assenza non e' un errore.
 *
 * @param array $gruppo Un gruppo normalizzato dal lettore.
 * @param array $lingue Mappa codice_fonte => codice_mee_lang.
 * @return array array( lingua_mee_lang => id ).
 */
if ( ! function_exists( 'mee_lang_import_membri_validi' ) ) {
	function mee_lang_import_membri_validi( $gruppo, $lingue ) {
		$gruppo = (array) $gruppo;
		$lingue = is_array( $lingue ) ? $lingue : array();
		$fuori  = array();

		$elenchi = array(
			(array) ( isset( $gruppo['membri'] ) ? $gruppo['membri'] : array() ),
			(array) ( isset( $gruppo['non_mappati'] ) ? $gruppo['non_mappati'] : array() ),
		);

		foreach ( $elenchi as $elenco ) {
			foreach ( $elenco as $chiave => $dati ) {
				$chiave = (string) $chiave;
				$id     = is_array( $dati ) && isset( $dati['id'] ) ? (int) $dati['id'] : 0;
				if ( '' === $chiave || $id <= 0 ) {
					continue;
				}

				/* La mappa confermata dall'utente comanda. Se il membro ha una
				   lingua che la mappa manda a stringa vuota ("non importare questa
				   lingua") QUEL membro si salta e gli altri si adottano lo stesso.
				   Se invece la chiave non e' nella mappa, il codice del membro
				   vale cosi' com'e': i lettori ce lo danno gia' normalizzato
				   (it, de, pt-br) e non si inventa niente. Per `non_mappati` la
				   chiave e' il codice della FONTE, ed e' la stessa che il modulo
				   del pannello manda (`mee_lang_lingua[zz]`). */
				$codice = $chiave;
				if ( array_key_exists( $chiave, $lingue ) ) {
					$codice = (string) $lingue[ $chiave ];
				}
				if ( '' === $codice ) {
					continue;
				}
				if ( isset( $fuori[ $codice ] ) ) {
					continue; /* una lingua una volta sola */
				}

				/* Anche i termini vengono riverificati al momento dell'import. */
				if ( 'termine' === ( isset( $gruppo['tipo'] ) ? $gruppo['tipo'] : '' ) ) {
					$tassonomia = isset( $dati['tassonomia'] ) ? (string) $dati['tassonomia'] : '';
					if ( ! function_exists( 'get_term' ) || ! get_term( $id, $tassonomia ) ) {
						continue;
					}
					$fuori[ $codice ] = array( 'id' => $id, 'tassonomia' => $tassonomia );
				} else {
					if ( function_exists( 'get_post' ) && ! get_post( $id ) ) {
						continue;
					}
					$fuori[ $codice ] = $id;
				}
			}
		}

		return $fuori;
	}
}

if ( ! function_exists( 'mee_lang_import_nomi_nel_glossario' ) ) {
	/* [13/11/2026] Ordine del titolare: nomi prima dei due punti e titoli d'opera in maiuscolo: glossario "da non tradurre". */
	function mee_lang_import_nomi_nel_glossario( $titolo ) {
		$titolo = trim( wp_strip_all_tags( (string) $titolo ) );
		if ( false === strpos( $titolo, ':' ) ) {
			return 0;
		}
		list( $prima, $dopo ) = array_map( 'trim', explode( ':', $titolo, 2 ) );
		$voci = preg_split( '/\s*(?:,|&|\band\b|\be\b|\ben\b)\s*/iu', $prima );
		if ( '' !== $dopo && mb_strtoupper( $dopo, 'UTF-8' ) === $dopo && preg_match( '/\p{L}/u', $dopo ) ) {
			$voci[] = $dopo;
		}
		$grezzo = (string) get_option( 'mee_lang_glossario', '' );
		$esiste = function_exists( 'mee_lang_glossario_voci' ) ? mee_lang_glossario_voci() : array();
		$nuove  = 0;
		foreach ( $voci as $voce ) {
			$voce = trim( (string) $voce );
			if ( mb_strlen( $voce, 'UTF-8' ) < 3 || isset( $esiste[ $voce ] ) || false !== strpos( $voce, '=' ) ) {
				continue;
			}
			$grezzo .= ( '' === trim( $grezzo ) ? '' : "\n" ) . $voce . ' = ' . $voce;
			$esiste[ $voce ] = $voce;
			$nuove++;
		}
		if ( $nuove > 0 ) {
			update_option( 'mee_lang_glossario', $grezzo );
		}
		return $nuove;
	}
}

/**
 * ADOTTA UN GRUPPO: scrive i nostri tre meta sui post che esistono gia'.
 *
 * Non crea nessun post, non cancella nessun meta dell'altro plugin. Se il
 * gruppo e' gia' tutto nostro non scrive NIENTE e torna `true` (idempotenza:
 * importare due volte non duplica e non riscrive).
 *
 * Torna `false` quando il gruppo non si puo' adottare: meno di due membri
 * validi (un avanzo, non un gruppo). Chi chiama lo conta fra i falliti e passa
 * al prossimo.
 *
 * @param array $gruppo Un gruppo normalizzato dal lettore.
 * @param array $lingue Mappa codice_fonte => codice_mee_lang.
 * @param string $lavoro_id ID del lavoro di import.
 * @return bool
 */
if ( ! function_exists( 'mee_lang_import_adotta_gruppo' ) ) {
	function mee_lang_import_adotta_gruppo( $gruppo, $lingue, $lavoro_id = '' ) {
		mee_lang_import_ultimi_toccati( array() );

		$membri = mee_lang_import_membri_validi( $gruppo, $lingue );

		/* Meno di due post veri non e' un gruppo: e' un avanzo. Non si tocca
		   niente e si dice di no. */
		if ( count( $membri ) < 2 ) {
			return false;
		}

		$termini = 'termine' === ( isset( $gruppo['tipo'] ) ? $gruppo['tipo'] : '' );
		/* [19/11/2026] Ordine del titolare: «La categoria e' unica e va applicata a tutte le
		   lingue.» Categorie e tag non si tengono in copia per lingua: si fondono nel termine
		   base e gli articoli passano a quello. */
		$primo = reset( $membri );
		if ( $termini && is_array( $primo ) && isset( $primo['tassonomia'] ) && function_exists( 'mee_lang_fondi_termini' ) && ! mee_lang_tassonomia_traducibile( (string) $primo['tassonomia'] ) ) {
			$ids = array();
			foreach ( $membri as $lingua_membro => $dato ) {
				$ids[ (string) $lingua_membro ] = is_array( $dato ) ? (int) $dato['id'] : (int) $dato;
			}
			mee_lang_fondi_termini( $ids, (string) $primo['tassonomia'], isset( $gruppo['base']['id'] ) ? (int) $gruppo['base']['id'] : 0 );
			return true;
		}

		/* Gia' tutto nostro: non si scrive una virgola. */
		$tutti_nostri = true;
		if ( $termini ) {
			$atteso = array();
			foreach ( $membri as $lingua_membro => $dato ) {
				$atteso[ $lingua_membro ] = is_array( $dato ) ? (int) $dato['id'] : (int) $dato;
			}
			foreach ( $membri as $lingua_membro => $dato ) {
				$id = (int) $atteso[ $lingua_membro ];
				if ( strtolower( (string) get_term_meta( $id, 'mee_lang', true ) ) !== (string) $lingua_membro || get_term_meta( $id, 'mee_lang_gruppo', true ) !== $atteso ) {
					$tutti_nostri = false;
					break;
				}
			}
		} else {
			foreach ( $membri as $id ) {
				if ( ! mee_lang_import_gia_fatto( $id ) ) {
					$tutti_nostri = false;
					break;
				}
			}
		}
		if ( $tutti_nostri ) {
			return true;
		}

		/* La lingua base: quella dichiarata dal gruppo, se e' sopravvissuta
		   alla mappa. Se il suo membro e' stato saltato si prende il primo
		   membro valido: e' un ripiego dichiarato, e il gruppo resta coerente
		   (la base e' UNA e le copie la puntano). */
		$base_lingua = '';
		$base_id     = 0;
		$dichiarata  = isset( $gruppo['base']['lingua'] ) ? (string) $gruppo['base']['lingua'] : '';
		$dichiarato  = isset( $gruppo['base']['id'] ) ? (int) $gruppo['base']['id'] : 0;
		foreach ( $membri as $lingua => $dato ) {
			$id = is_array( $dato ) ? (int) $dato['id'] : (int) $dato;
			if ( ( '' !== $dichiarata && $lingua === $dichiarata ) || ( 0 !== $dichiarato && $id === $dichiarato ) ) {
				$base_lingua = (string) $lingua;
				$base_id     = (int) $id;
				break;
			}
		}
		if ( 0 === $base_id ) {
			$chiavi      = array_keys( $membri );
			$base_lingua = (string) $chiavi[0];
			$base_id     = is_array( $membri[ $chiavi[0] ] ) ? (int) $membri[ $chiavi[0] ]['id'] : (int) $membri[ $chiavi[0] ];
		}

		$gruppo_finale = array();
		foreach ( $membri as $lingua => $dato ) {
			$gruppo_finale[ (string) $lingua ] = $dato;
		}

		$scritti = array();
		foreach ( $gruppo_finale as $lingua => $dato ) {
			$id = is_array( $dato ) ? (int) $dato['id'] : (int) $dato;
			$aggiorna_meta = $termini ? 'update_term_meta' : 'update_post_meta';
			$leggi_meta = $termini ? 'get_term_meta' : 'get_post_meta';
			/* La lingua su OGNI membro. */
			$aggiorna_meta( $id, 'mee_lang', $lingua );

			/* `mee_lang_base` SOLO sulle copie: l'originale non ha quel meta,
			   come fa mee_lang_crea_traduzione(). Non si cancella mai un
			   `mee_lang_base` che c'e' gia': in caso di dubbio non si scrive
			   e non si distrugge. */
			if ( $id !== $base_id && '' === (string) $leggi_meta( $id, 'mee_lang_base', true ) ) {
				$aggiorna_meta( $id, 'mee_lang_base', $base_id );
			}
			/* [31/10/2026] Una traduzione importata e' aggiornata: si scrive l'impronta
			   dell'originale. Senza, srwebdemo dopo l'import diceva «25 pagine da
			   aggiornare» su pagine gia' tradotte. L'annulla la toglie (e' fra i meta nostri). */
			if ( ! $termini && $id !== $base_id && function_exists( 'mee_lang_impronta' ) && '' === (string) get_post_meta( $id, 'mee_lang_impronta', true ) ) {
				update_post_meta( $id, 'mee_lang_impronta', mee_lang_impronta( $base_id ) );
			}

			$scritti[] = (int) $id;
		}

		/* Il gruppo su OGNI membro, con la funzione che c'e' gia' in
		   relazioni.php. Se quel modulo non e' ancora arrivato si scrive lo
		   stesso, con lo stesso formato: `array( lingua => ID )`. */
		if ( $termini ) {
			$gruppo_ids = array();
			foreach ( $gruppo_finale as $lingua => $dato ) {
				$gruppo_ids[ $lingua ] = is_array( $dato ) ? (int) $dato['id'] : (int) $dato;
			}
			foreach ( $gruppo_ids as $id ) {
				update_term_meta( $id, 'mee_lang_gruppo', $gruppo_ids );
			}
		} elseif ( function_exists( 'mee_lang_scrivi_gruppo' ) ) {
			mee_lang_scrivi_gruppo( $gruppo_finale );
		} else {
			foreach ( $gruppo_finale as $dato ) {
				$id = is_array( $dato ) ? (int) $dato['id'] : (int) $dato;
				update_post_meta( (int) $id, 'mee_lang_gruppo', $gruppo_finale );
			}
		}

		/* [25/10/2026] Le lingue usate da questo gruppo si accendono anche in
		   mee-lang. Sulla copia di Breed, spento WPML, /it/ e /nl/ davano 404:
		   pagine collegate ma solo l'inglese attivo. La lingua di traduzione
		   si imposta solo se ha davvero una pagina. */
		/* Le lingue si accendono tramite mee_lang_import_accendi_lingua( $id, $seconda ). */

		/* [13/11/2026] I nomi propri del titolo dell'originale entrano nel glossario. */
		foreach ( $membri as $dato_glossario ) {
			$id_glossario = is_array( $dato_glossario ) ? (int) $dato_glossario['id'] : (int) $dato_glossario;
			if ( $id_glossario > 0 && ! $termini && function_exists( 'get_the_title' ) && '' === (string) get_post_meta( $id_glossario, 'mee_lang_base', true ) ) {
				mee_lang_import_nomi_nel_glossario( get_the_title( $id_glossario ) );
			}
		}

		mee_lang_import_ultimi_toccati( $scritti );

		/* Le lingue usate da questo gruppo si accendono in mee-lang.
		   Accendiamo solo le lingue che hanno davvero una pagina in questo gruppo. */
		if ( is_array( $lingue ) && ! empty( $lingue ) ) {
			foreach ( $membri as $lingua_fonte => $dato ) {
				if ( isset( $lingue[ $lingua_fonte ] ) && '' !== $lingue[ $lingua_fonte ] ) {
					$lingua_mee = mee_lang_normalizza_codice( $lingue[ $lingua_fonte ] );
					if ( '' !== (string) $lavoro_id && $lingua_mee !== mee_lang_sito() ) {
						mee_lang_import_accendi_lingua( $lavoro_id, $lingua_mee );
					}
				}
			}
		}

		/* [5/11/2026] L'import non cambia nessun indirizzo, quindi non nasce nessun redirect: scriverne
		   mandava /it/servizi/ su /services/ e, con WPML acceso, in un giro senza fine (breedartstudios.net). */

		return true;
	}
}

/* -------------------------------------------------------------------------
 * Avviare, fare un pezzo, fermare, annullare, pulire
 * ---------------------------------------------------------------------- */

/**
 * La mappa delle lingue che il lavoro deve usare: quella confermata
 * dall'utente, con dentro anche quello che i lettori sanno gia'.
 *
 * La conferma dell'utente VINCE su quella dedotta, ma le lingue che l'utente
 * non ha toccato restano mappate: cosi' una conferma parziale non spegne le
 * lingue che conosciamo.
 *
 * @param string $fonte   'wpml' | 'polylang'.
 * @param array  $opzioni Le opzioni passate a mee_lang_import_avvia().
 * @return array
 */
if ( ! function_exists( 'mee_lang_import_coppia' ) ) {
	function mee_lang_import_coppia( $fonte, $opzioni ) {
		$opzioni = (array) $opzioni;
		$seconda = isset( $opzioni['seconda'] ) ? mee_lang_normalizza_codice( $opzioni['seconda'] ) : '';
		$base    = function_exists( 'mee_lang_lingua_del_sito' ) ? mee_lang_lingua_del_sito() : '';

		/* Questo plugin gestisce la lingua del sito e una lingua di traduzione. */
		return array( 'base' => $base, 'seconda' => $seconda );
	}
}

if ( ! function_exists( 'mee_lang_import_mappa_confermata' ) ) {
	function mee_lang_import_mappa_confermata( $fonte, $opzioni ) {
		$opzioni = (array) $opzioni;
		$mappa   = array();

		/* Questo plugin importa solo la lingua del sito e la lingua di traduzione
		   scelta: la mappa tiene soltanto quella coppia, nient'altro. */
		$base_mappa    = function_exists( 'mee_lang_lingua_del_sito' ) ? mee_lang_lingua_del_sito() : '';
		$seconda_grezza = isset( $opzioni['seconda'] ) && '' !== (string) $opzioni['seconda']
			? (string) $opzioni['seconda']
			: ( function_exists( 'mee_lang_lingua_traduzione' ) ? (string) mee_lang_lingua_traduzione() : '' );
		$seconda_mappa = function_exists( 'mee_lang_normalizza_codice' )
			? mee_lang_normalizza_codice( $seconda_grezza )
			: strtolower( trim( $seconda_grezza ) );
		$ammesse_mappa = array( $base_mappa, $seconda_mappa );

		if ( function_exists( 'mee_lang_import_mappa_lingue' ) ) {
			$dedotta = mee_lang_import_mappa_lingue( $fonte );
			if ( is_array( $dedotta ) ) {
				foreach ( $dedotta as $codice_fonte_dedotta => $codice_nostro_dedotto ) {
					$codice_nostro_dedotto = (string) $codice_nostro_dedotto;
					$corto_dedotto         = strtolower( substr( (string) $codice_fonte_dedotta, 0, 2 ) );
					if ( '' !== $codice_nostro_dedotto && ! in_array( $codice_nostro_dedotto, $ammesse_mappa, true ) ) {
						continue;
					}
					if ( '' === $codice_nostro_dedotto && ! in_array( $corto_dedotto, $ammesse_mappa, true ) && ! in_array( (string) $codice_fonte_dedotta, $ammesse_mappa, true ) ) {
						continue;
					}
					$mappa[ $codice_fonte_dedotta ] = $codice_nostro_dedotto;
				}
			}
		}

		if ( isset( $opzioni['lingue'] ) && is_array( $opzioni['lingue'] ) ) {
			$disponibili = function_exists( 'mee_lang_lingue_disponibili' ) ? mee_lang_lingue_disponibili() : array();
			foreach ( $opzioni['lingue'] as $codice_fonte => $nostro ) {
				$codice_fonte = function_exists( 'sanitize_key' ) ? sanitize_key( $codice_fonte ) : strtolower( preg_replace( '/[^a-z0-9_\-]/', '', (string) $codice_fonte ) );
				$nostro       = strtolower( trim( (string) $nostro ) );
				if ( '' === $codice_fonte ) {
					continue;
				}
				/* Una lingua che non conosciamo non entra: "non importare
				   questa lingua" (stringa vuota) invece si', ed e' una scelta
				   legittima dell'utente. */
				if ( '' !== $nostro && array() !== $disponibili && ! isset( $disponibili[ $nostro ] ) ) {
					continue;
				}
				/* Solo la coppia del sito bilingue entra nella mappa. */
				$corto_confermato = strtolower( substr( $codice_fonte, 0, 2 ) );
				if ( '' !== $nostro && ! in_array( $nostro, $ammesse_mappa, true ) ) {
					continue;
				}
				if ( '' === $nostro && ! in_array( $corto_confermato, $ammesse_mappa, true ) && ! in_array( $codice_fonte, $ammesse_mappa, true ) ) {
					continue;
				}
				$mappa[ $codice_fonte ] = $nostro;
			}
		}

		return $mappa;
	}
}

/**
 * La mappa delle lingue di UN lavoro: prima quella confermata e salvata con
 * l'avvio, poi quella dedotta dai lettori.
 */
if ( ! function_exists( 'mee_lang_import_lingue_del_lavoro' ) ) {
	function mee_lang_import_lingue_del_lavoro( $lavoro ) {
		$lavoro = mee_lang_import_normalizza( $lavoro );
		$lingue = mee_lang_import_lingue_leggi();

		if ( isset( $lingue[ $lavoro['id'] ] ) && is_array( $lingue[ $lavoro['id'] ] ) ) {
			return $lingue[ $lavoro['id'] ];
		}

		return mee_lang_import_mappa_confermata( $lavoro['fonte'], array() );
	}
}

/**
 * CREA IL LAVORO: i conteggi e il puntatore, non i dati.
 *
 * **Se non c'e' niente da fare torna `array()`**, non un lavoro vuoto: chi
 * chiama deve poter distinguere "fatto" da "niente da fare" e dire al cliente
 * "non c'era niente da importare" invece di far girare una barra che non fa
 * niente.
 *
 * @param string $fonte   'wpml' | 'polylang'.
 * @param int    $quanti  Quanti gruppi per pezzo.
 * @param array  $opzioni Puo' contenere 'lingue' => mappa confermata.
 * @return array Il lavoro appena creato, o array vuoto.
 */
if ( ! function_exists( 'mee_lang_import_avvia' ) ) {
	function mee_lang_import_avvia( $fonte, $quanti = 25, $opzioni = array() ) {
		/* [9/11/2026] Appena parte un import il controllo dei gruppi deve
		   ricalcolare: prima teneva i risultati vecchi e mostrava pagine come
		   "choose language" che avevano gia' la loro lingua. */
		if ( function_exists( 'mee_lang_controllo_cache_pulisci' ) ) {
			mee_lang_controllo_cache_pulisci();
		}
		/* e il preventivo del vecchio plugin, che ora sta in cache. */
		if ( function_exists( 'delete_transient' ) ) {
			foreach ( (array) mee_lang_import_fonti() as $codice_fonte => $dati_fonte ) {
				delete_transient( 'mee_lang_prova_' . md5( (string) $codice_fonte ) );
			}
		}
		$fonte  = strtolower( trim( (string) $fonte ) );
		$quanti = (int) $quanti;
		if ( $quanti < 1 ) {
			$quanti = 25;
		}
		if ( $quanti > 100 ) {
			$quanti = 100;
		}
		if ( '' === $fonte ) {
			return array();
		}
		if ( ! function_exists( 'mee_lang_lettore_gruppi' ) && ! function_exists( 'mee_lang_lettore_stringhe' ) ) {
			return array();
		}

		/* La fonte deve essere davvero presente: non si avvia un lavoro su un
		   plugin che non c'e'. */
		if ( function_exists( 'mee_lang_lettori_presenti' ) ) {
			$presenti = (array) mee_lang_lettori_presenti();
			if ( array() !== $presenti && ! in_array( $fonte, $presenti, true ) ) {
				return array();
			}
		}

		$prova     = mee_lang_import_prova( $fonte );
		$da_fare   = isset( $prova['da_fare'] ) ? (int) $prova['da_fare'] : 0;
		$stringhe  = isset( $prova['stringhe'] ) ? (int) $prova['stringhe'] : 0;
		$memoria   = function_exists( 'mee_lang_memoria_salva_a_mano' );
		$termini   = isset( $prova['termini'] ) ? (int) $prova['termini'] : 0;
		$fase      = ( $da_fare > 0 ) ? 'gruppi' : ( $termini > 0 ? 'termini' : 'stringhe' );

		if ( 'gruppi' === $fase && $stringhe > 0 && $memoria === false ) {
			$stringhe = 0; /* non si inventa una tabella: si dice e si salta */
		}
		if ( 'gruppi' === $fase && $da_fare <= 0 ) {
			return array();
		}
		if ( 'termini' === $fase && $termini <= 0 && $stringhe <= 0 ) {
			return array();
		}
		if ( 'stringhe' === $fase && ( $stringhe <= 0 || ! $memoria ) ) {
			return array();
		}

		$lavoro = array(
			'id'               => uniqid( 'imp_', true ),
			'fonte'            => $fonte,
			'totale'           => isset( $prova['gruppi'] ) ? (int) $prova['gruppi'] : 0,
			'fatti'            => 0,
			'adottati'         => 0,
			'falliti'          => 0,
			'stato'            => 'in_corso',
			'creato'           => time(),
			'da'               => 0,
			'fase'             => $fase,
			'termini'          => $termini,
			'termini_da'       => 0,
			'termini_fatti'    => 0,
			'orfani'           => isset( $prova['orfani'] ) ? (int) $prova['orfani'] : 0,
			'stringhe'         => $stringhe,
			'stringhe_da'      => 0,
			'stringhe_salvate' => 0,
			'stringhe_saltate' => 0,
		);
		$lavoro = mee_lang_import_normalizza( $lavoro );

		/* [16/11/2026] La lingua predefinita del vecchio plugin diventa la lingua
		   del sito PRIMA di calcolare e salvare le lingue: a import finito il
		   vecchio plugin si spegne, get_locale() torna all'inglese e mee-lang
		   scambierebbe l'originale per inglese. */
		mee_lang_import_allinea_lingua_sito( $lavoro['id'], $fonte );

		$mappa = mee_lang_import_mappa_confermata( $fonte, $opzioni );

		$lavoro['lingua_prima'] = mee_lang_lingua_traduzione();

		$lavori                  = mee_lang_import_leggi();
		$lavori[ $lavoro['id'] ] = $lavoro;
		mee_lang_import_scrivi( $lavori );

		/* [31/10/2026] Le lingue accese PRIMA dell'import: l'annulla spegne solo quelle che ha
		   acceso l'import (provato con Polylang su WordPress vero: restava acceso l'inglese). */
		if ( true ) {
			$lingue_prima                  = (array) get_option( 'mee_lang_import_lingue_prima', array() );
			$lingue_prima[ $lavoro['id'] ] = mee_lang_lingua_traduzione();
			update_option( 'mee_lang_import_lingue_prima', $lingue_prima, false );
		}

		/* La lingua di traduzione scelta nel pannello si accende PRIMA che i
		   lettori leggano: leggono solo la coppia del sito bilingue. Se il sito
		   ne ha gia' una, resta quella. L'annulla la spegne. */
		if ( isset( $opzioni['seconda'] ) && '' !== (string) $opzioni['seconda'] ) {
			mee_lang_import_accendi_lingua( $lavoro['id'], (string) $opzioni['seconda'] );
		}

		/* La mappa confermata vive in un'option sua: e' piccola (una riga per
		   lingua) e serve a riprendere il lavoro dopo. */
		$lingue                  = mee_lang_import_lingue_leggi();
		$lingue[ $lavoro['id'] ] = $mappa;
		update_option( 'mee_lang_import_lingue', $lingue );

		/* [3/11/2026] Le voci di redirect che nascono adesso si segnano con questo
		   id: annullando l'import si tolgono insieme al resto. */
		update_option( 'mee_lang_redirect_import_corrente', (string) $lavoro['id'], false );

		/* [3/11/2026] I redirect che il sito aveva gia' (Redirection) entrano nella mappa
		   nello stesso momento: cosi' non si perdono quando si spegne il vecchio plugin. */
		if ( function_exists( 'mee_lang_redirect_importa_esistenti' ) ) {
			mee_lang_redirect_importa_esistenti();
		}

		return $lavoro;
	}
}

/**
 * LA FORMA DELLA RISPOSTA: sempre gli stessi campi, cosi' il JavaScript non
 * deve indovinare.
 */
if ( ! function_exists( 'mee_lang_import_risposta' ) ) {
	function mee_lang_import_risposta( $lavoro, $messaggio ) {
		$lavoro = mee_lang_import_normalizza( $lavoro );

		return array(
			'fatti'     => (int) $lavoro['fatti'],
			'totale'    => (int) $lavoro['totale'],
			'stato'     => (string) $lavoro['stato'],
			'adottati'  => (int) $lavoro['adottati'],
			'falliti'   => (int) $lavoro['falliti'],
			'messaggio' => (string) $messaggio,
		);
	}
}

/**
 * La frase che si legge sotto la barra, in italiano semplice.
 *
 * Tre casi, tutti diversi:
 *  - **in corso**: *«Importate 25 pagine su 84»*;
 *  - **fase stringhe**: *«Pagine importate. Adesso le stringhe: 30 su 312»*;
 *  - **finito**: *«Fatto: 84 gruppi importati, 312 stringhe. Le tue traduzioni
 *    sono di mee-lang.»* - e se qualcuno e' saltato, si dice anche quello.
 */
if ( ! function_exists( 'mee_lang_import_frase_stato' ) ) {
	function mee_lang_import_frase_stato( $lavoro ) {
		$lavoro = mee_lang_import_normalizza( $lavoro );

		if ( 'errore' === $lavoro['stato'] ) {
			return __( 'The import stopped. Try again in a minute: the pages already imported stay where they are.', 'mee-lang' );
		}

		if ( 'fermato' === $lavoro['stato'] ) {
			return sprintf(
				/* translators: 1: gruppi importati, 2: gruppi in tutto. */
				__( 'Import stopped at %1$d of %2$d groups.', 'mee-lang' ),
				(int) $lavoro['fatti'],
				(int) $lavoro['totale']
			);
		}

		if ( 'finito' === $lavoro['stato'] ) {
			if ( $lavoro['falliti'] > 0 ) {
				$frase = sprintf(
					/* translators: 1: gruppi importati, 2: gruppi saltati. */
					__( 'Done: %1$d groups imported, %2$d skipped. The skipped groups had no valid pages.', 'mee-lang' ),
					(int) $lavoro['fatti'],
					(int) $lavoro['falliti']
				);
			} elseif ( $lavoro['copie_fatte'] > 0 ) {
				$frase = sprintf(
					/* translators: %d: pagine tradotte create dalle traduzioni importate. */
					__( 'Done: %d translated pages created from your translations, with the same status as the originals. They are already on your site.', 'mee-lang' ),
					(int) $lavoro['copie_fatte']
				);
			} else {
				$frase = sprintf(
					/* translators: 1: gruppi importati, 2: stringhe importate. */
					__( 'Done: %1$d groups imported, %2$d strings. Your translations now belong to mee-lang.', 'mee-lang' ),
					(int) $lavoro['fatti'],
					(int) $lavoro['stringhe_salvate']
				);
			}

			/* [16/11/2026] Senza String Translation non ci sono stringhe da
			   portare: lo si dice invece di tacere, cosi' nessuno cerca un
			   lavoro che il vecchio plugin non poteva fare. */
			if ( 'wpml' === (string) $lavoro['fonte'] && function_exists( 'mee_lang_wpml_tabelle_stringhe_presenti' ) && ! mee_lang_wpml_tabelle_stringhe_presenti() ) {
				$frase .= ' ' . __( '0 strings: String Translation was not active in the old plugin', 'mee-lang' );
			}

			$avviso = get_option( 'mee_lang_import_avviso_lingua', false );
			if ( is_array( $avviso ) && ! empty( $avviso['id'] ) ) {
				$base_lingua = isset( $avviso['lingua'] ) ? (string) $avviso['lingua'] : '';
				if ( '' !== $base_lingua && function_exists( 'mee_lang_nome_nativo' ) ) {
					$nome_lingua = mee_lang_nome_nativo( $base_lingua );
				} else {
					$nome_lingua = $base_lingua;
				}
				if ( '' === $nome_lingua ) {
					$nome_lingua = $base_lingua;
				}
				$frase .= ' ' . sprintf(
					/* translators: %s: language name. */
					__( 'Your site stays exactly as it was: its language setting now matches the one in your old plugin (%s), so nothing changes for your visitors. "Undo the import" puts it back.', 'mee-lang' ),
					$nome_lingua
				);
			}

			return $frase;
		}

		if ( 'copie' === $lavoro['fase'] ) {
			return sprintf(
				/* translators: %d: pagine tradotte create finora. */
				__( 'Strings imported. Now I create the translated pages: %d done', 'mee-lang' ),
				(int) $lavoro['copie_fatte']
			);
		}

		if ( 'stringhe' === $lavoro['fase'] ) {
			return sprintf(
				/* translators: 1: stringhe importate, 2: stringhe in tutto. */
				__( 'Pages imported. Now the strings: %1$d of %2$d', 'mee-lang' ),
				(int) $lavoro['stringhe_da'],
				(int) $lavoro['stringhe']
			);
		}

		if ( 'termini' === $lavoro['fase'] ) {
			return sprintf(
				/* translators: 1: termini elaborati, 2: termini in tutto. */
				__( 'Terms imported: %1$d of %2$d', 'mee-lang' ),
				(int) $lavoro['termini_fatti'],
				(int) $lavoro['termini']
			);
		}

		return sprintf(
			/* translators: 1: pagine importate, 2: pagine in tutto. */
			__( 'Imported %1$d of %2$d pages', 'mee-lang' ),
			(int) $lavoro['fatti'],
			(int) $lavoro['totale']
		);
	}
}

/**
 * FA AL MASSIMO `$quanti` GRUPPI E TORNA SUBITO.
 *
 * E' il cuore del motore: il browser richiama questa funzione finche' lo stato
 * non e' `finito`. Nessuna richiesta dura troppo, e su un hosting da 30 secondi
 * non si va mai in timeout.
 *
 * **Un gruppo che fallisce non ferma tutto**: si annota e si passa al prossimo.
 * Un cliente con un gruppo rotto non deve restare con tutti gli altri fermi.
 *
 * Alla fine, se ci sono stringhe, le importa a blocchi con
 * `mee_lang_import_un_pezzo_stringhe()`.
 *
 * @param string $id     L'id del lavoro.
 * @param int    $quanti Quanti gruppi fare in questo pezzo (25 di serie).
 * @return array fatti, totale, stato, adottati, falliti, messaggio.
 */
if ( ! function_exists( 'mee_lang_import_un_pezzo' ) ) {
	function mee_lang_import_un_pezzo( $id, $quanti = 25 ) {
		$quanti = (int) $quanti;
		if ( $quanti < 1 ) {
			$quanti = 1;
		}
		if ( $quanti > 100 ) {
			$quanti = 100;
		}

		$lavoro = mee_lang_import_lavoro( $id );
		if ( ! $lavoro ) {
			return array(
				'fatti'     => 0,
				'totale'    => 0,
				'stato'     => 'errore',
				'adottati'  => 0,
				'falliti'   => 0,
				'messaggio' => __( 'This job no longer exists.', 'mee-lang' ),
			);
		}

		/* Un lavoro fermato a mano, o gia' finito, non fa niente: si risponde
		   con lo stato vero e non si tocca niente. */
		if ( 'in_corso' !== $lavoro['stato'] || 'fine' === $lavoro['fase'] ) {
			return mee_lang_import_risposta( $lavoro, mee_lang_import_frase_stato( $lavoro ) );
		}

		$mappa = mee_lang_import_lingue_del_lavoro( $lavoro );

		/* ---------------------------------------------------------------
		 * Prima fase: i gruppi
		 * ------------------------------------------------------------ */
		if ( 'gruppi' === $lavoro['fase'] ) {
			if ( ! function_exists( 'mee_lang_lettore_gruppi' ) ) {
				$lavoro['stato'] = 'errore';
				mee_lang_import_aggiorna( $lavoro );
				return mee_lang_import_risposta( $lavoro, __( 'The readers are not installed yet.', 'mee-lang' ) );
			}

			$totale_fonte = function_exists( 'mee_lang_lettore_quanti_gruppi' ) ? (int) mee_lang_lettore_quanti_gruppi( $lavoro['fonte'] ) : 0;

			/* UN BLOCCO SOLO PER PEZZO, e si adottano TUTTI i gruppi che il
			   lettore ha dato per quel blocco.
			   
			   Due regole che non si possono sbagliare, perche' qui si scrive
			   sul sito vero del cliente:
			   1. non ci si ferma mai a meta' blocco. Se ci si fermasse e si
			      avanzasse lo stesso il puntatore, i gruppi rimasti di quel
			      blocco non si vedrebbero piu': sarebbero pagine tradotte
			      dimenticate, senza un errore e senza che nessuno se ne
			      accorga.
			   2. il puntatore avanza di esattamente `$quanti`. Cosi' funziona
			      con qualunque lettore: sia che conti le righe della sua
			      tabella (WPML), sia che conti i gruppi.
			   Il numero di gruppi per pezzo lo decide il lettore col suo
			   limite: al massimo `$quanti`. */
			$letto = mee_lang_lettore_gruppi( $lavoro['fonte'], (int) $lavoro['da'], $quanti );
			$lavoro['da'] = (int) $lavoro['da'] + $quanti;

			if ( is_array( $letto ) ) {
				foreach ( $letto as $gruppo ) {
					$lavoro['fatti']++;

					$esito = mee_lang_import_adotta_gruppo( $gruppo, $mappa, $lavoro['id'] );
					if ( $esito ) {
						$ids = mee_lang_import_ultimi_toccati();
						if ( array() !== $ids ) {
							mee_lang_import_registra_toccati( $lavoro['id'], $ids );
						}
						$lavoro['adottati'] += count( $ids );
					} else {
						$lavoro['falliti']++;
					}
				}
			}

			$fine_vista    = ( ! is_array( $letto ) || array() === $letto );
			$finito_gruppi = ( $totale_fonte > 0 ) ? ( (int) $lavoro['da'] >= $totale_fonte ) : $fine_vista;

			if ( $finito_gruppi ) {
				/* Il totale vero e' quello che c'era da fare: gli avanzi non
				   si contano, se no la barra non arriva mai in fondo. */
				if ( (int) $lavoro['fatti'] < (int) $lavoro['totale'] ) {
					$lavoro['totale'] = (int) $lavoro['fatti'];
				}
				$lavoro['fase'] = ( $lavoro['termini'] > 0 ) ? 'termini' : ( ( $lavoro['stringhe'] > 0 && function_exists( 'mee_lang_memoria_salva_a_mano' ) ) ? 'stringhe' : 'fine' );
				if ( 'fine' === $lavoro['fase'] ) {
					$lavoro['stato'] = 'finito';
				}
			}
		}

		/* ---------------------------------------------------------------
		 * Seconda fase: i gruppi di termini WPML
		 * ------------------------------------------------------------ */
		if ( 'termini' === $lavoro['fase'] && 'in_corso' === $lavoro['stato'] ) {
			/* [31/10/2026] Termini da WPML e da Polylang: stessa forma dei gruppi, stesso codice. */
			$gruppi_termine = null;
			$totale_termini = 0;
			if ( 'wpml' === $lavoro['fonte'] && function_exists( 'mee_lang_wpml_gruppi_termini' ) && function_exists( 'mee_lang_wpml_trids_termini' ) ) {
				$totale_termini = count( mee_lang_wpml_trids_termini() );
				$gruppi_termine = mee_lang_wpml_gruppi_termini( (int) $lavoro['termini_da'], $quanti );
			} elseif ( function_exists( 'mee_lang_lettore_chiama' ) ) {
				$dal_lettore = mee_lang_lettore_chiama( $lavoro['fonte'], 'gruppi_termini', array( (int) $lavoro['termini_da'], $quanti ) );
				if ( is_array( $dal_lettore ) ) {
					$totale_termini = (int) mee_lang_lettore_chiama( $lavoro['fonte'], 'quanti_gruppi_termini' );
					$gruppi_termine = $dal_lettore;
				}
			}
			if ( null === $gruppi_termine ) {
				$lavoro['fase'] = ( $lavoro['stringhe'] > 0 && function_exists( 'mee_lang_memoria_salva_a_mano' ) ) ? 'stringhe' : 'fine';
			} else {
				foreach ( $gruppi_termine as $gruppo_termine ) {
					$lavoro['fatti']++;
					if ( mee_lang_import_adotta_gruppo( $gruppo_termine, $mappa, $lavoro['id'] ) ) {
						$ids = mee_lang_import_ultimi_toccati();
						if ( $ids ) {
							$termini_toccati = array();
							foreach ( array_merge( (array) $gruppo_termine['membri'], (array) $gruppo_termine['non_mappati'] ) as $dato_termine ) {
								if ( isset( $dato_termine['id'], $dato_termine['tassonomia'] ) && in_array( (int) $dato_termine['id'], $ids, true ) ) {
									$termini_toccati[ (int) $dato_termine['id'] ] = (string) $dato_termine['tassonomia'];
								}
							}
							mee_lang_import_registra_toccati( $lavoro['id'], array(), $termini_toccati );
						}
						$lavoro['adottati'] += count( $ids );
					} else {
						$lavoro['falliti']++;
					}
				}
				$lavoro['termini_da'] += $quanti;
				$lavoro['termini_fatti'] = min( (int) $lavoro['termini'], (int) $lavoro['termini_fatti'] + array_sum( array_map( function ( $gruppo_termine ) { return count( (array) $gruppo_termine['membri'] ) + count( (array) $gruppo_termine['non_mappati'] ); }, $gruppi_termine ) ) );
				if ( (int) $lavoro['termini_da'] >= $totale_termini ) {
					$lavoro['fase'] = ( $lavoro['stringhe'] > 0 && function_exists( 'mee_lang_memoria_salva_a_mano' ) ) ? 'stringhe' : 'fine';
				}
			}
			if ( 'fine' === $lavoro['fase'] ) {
				$lavoro['stato'] = 'finito';
			}
		}

		/* ---------------------------------------------------------------
		 * Terza fase: le stringhe tradotte (a blocchi anche loro)
		 * ------------------------------------------------------------ */
		if ( 'stringhe' === $lavoro['fase'] && 'in_corso' === $lavoro['stato'] ) {
			/* Si salva PRIMA di passare alle stringhe: la fase delle stringhe
			   rilegge il lavoro dall'option, e senza questo salvataggio il
			   puntatore dei gruppi appena fatto andrebbe perso. */
			mee_lang_import_aggiorna( $lavoro );

			$pezzo = mee_lang_import_un_pezzo_stringhe( $lavoro['id'], 100 );

			/* Il puntatore l'ha scritto `un_pezzo_stringhe()`: si rilegge il
			   lavoro invece di tenerne due copie in giro (due copie si
			   allontanano, e il puntatore e' quello che fa riprendere). */
			$rileggi = mee_lang_import_lavoro( $lavoro['id'] );
			if ( $rileggi ) {
				$lavoro = $rileggi;
			}

			/* Quando la fonte non ha piu' stringhe, o le abbiamo lette tutte,
			   il lavoro e' finito. */
			if ( 0 === (int) $pezzo['lette'] || (int) $lavoro['stringhe_da'] >= (int) $lavoro['stringhe'] ) {
				/* WPGlobus e qTranslate: le traduzioni sono state lette dai testi
				   con i marcatori. Adesso i testi si ripuliscono (lingua base,
				   copia di sicurezza nel meta), se no spento il plugin fonte le
				   pagine mostrano tutte le lingue insieme. Si registrano per l'annulla. */
				if ( function_exists( 'mee_lang_lettore_usa_marcatori' ) && mee_lang_lettore_usa_marcatori( $lavoro['fonte'] ) ) {
					$ripuliti = mee_lang_import_ripulisci_marcatori( $lavoro['fonte'] );
					if ( array() !== $ripuliti ) {
						mee_lang_import_registra_toccati( $lavoro['id'], $ripuliti );
					}
				}
				/* [31/10/2026] Le stringhe ci sono: adesso le pagine tradotte (fase «copie»). */
				$lavoro['fase']     = (int) $lavoro['stringhe_salvate'] > 0 ? 'copie' : 'fine';
				$lavoro['copie_da'] = 0;
				if ( 'fine' === $lavoro['fase'] ) {
					$lavoro['stato'] = 'finito';
				}
			}
		}

		/* ---------------------------------------------------------------
		 * Quarta fase: le pagine tradotte dalle frasi importate.
		 * [31/10/2026] Ordine del titolare: «tutte le traduzioni le voglio vedere immediatamente
		 * appena ho fatto l'import ... se le pagine non sono pubblicate nel sito, rimangono in
		 * draft». Con TranslatePress, WPGlobus e qTranslate la traduzione non e' una pagina:
		 * qui si crea la pagina tradotta col testo della memoria (mai un fornitore a pagamento)
		 * e con lo STESSO stato della pagina di partenza. 10 pagine per pezzo.
		 * ------------------------------------------------------------ */
		if ( 'copie' === $lavoro['fase'] && 'in_corso' === $lavoro['stato'] ) {
			$pezzo_copie = mee_lang_import_copie_da_memoria( (int) $lavoro['copie_da'], 10 );
			$lavoro['copie_da']    = (int) $lavoro['copie_da'] + (int) $pezzo_copie['lette'];
			$lavoro['copie_fatte'] = (int) $lavoro['copie_fatte'] + count( $pezzo_copie['create'] );
			if ( array() !== $pezzo_copie['create'] ) {
				mee_lang_import_registra_toccati( $lavoro['id'], array_merge( $pezzo_copie['create'], isset( $pezzo_copie['originali'] ) ? (array) $pezzo_copie['originali'] : array() ) );
				$creati                      = (array) get_option( 'mee_lang_import_copie_create', array() );
				$creati[ $lavoro['id'] ]     = array_values( array_unique( array_merge( isset( $creati[ $lavoro['id'] ] ) ? (array) $creati[ $lavoro['id'] ] : array(), $pezzo_copie['create'] ) ) );
				update_option( 'mee_lang_import_copie_create', $creati, false );
			}
			if ( 0 === (int) $pezzo_copie['lette'] ) {
				$lavoro['fase']  = 'fine';
				$lavoro['stato'] = 'finito';
			}
		}

		/* [31/10/2026] Finito l'import si spegne il vecchio plugin: acceso insieme a mee-lang rompeva
		   /en/ (provato con TranslatePress e WPGlobus). Spento, non cancellato: i suoi dati restano e
		   l'annulla lo riaccende. Ordine del titolare: «le traduzioni le voglio vedere immediatamente». */
		if ( 'finito' === $lavoro['stato'] && 'wpml' === $lavoro['fonte'] && function_exists( 'mee_lang_wpml_sole' ) ) {
			mee_lang_import_adotta_sole( mee_lang_wpml_sole(), $lavoro['id'] );
			mee_lang_import_ricorda_prima( $lavoro['id'], array( 'mee_lang_menu_tradotti', 'mee_lang_senza_x_default' ) );
			update_option( 'mee_lang_menu_tradotti', mee_lang_wpml_menu_tradotti() );
			update_option( 'mee_lang_selettore_come_prima', mee_lang_wpml_selettore() );
			$termini_soli = array();
			foreach ( mee_lang_wpml_termini_soli() as $term_id => $dato ) {
				/* [19/11/2026] Una categoria unica non prende una lingua: vale per tutte. */
				if ( function_exists( 'mee_lang_tassonomia_traducibile' ) && ! mee_lang_tassonomia_traducibile( (string) $dato['tassonomia'] ) ) {
					continue;
				}
				update_term_meta( (int) $term_id, 'mee_lang', $dato['lingua'] );
				$termini_soli[ (int) $term_id ] = $dato['tassonomia'];
			}
			if ( array() !== $termini_soli ) {
				mee_lang_import_registra_toccati( $lavoro['id'], array(), $termini_soli );
			}
		}
		/* Le lingue che ci sono a import finito: l'annulla toglie solo quelle che l'import ha aggiunto,
		   non quelle che l'utente accende dopo. */
		if ( 'finito' === $lavoro['stato'] ) {
			$dopo = (array) get_option( 'mee_lang_import_lingue_dopo', array() );
			if ( ! isset( $dopo[ $lavoro['id'] ] ) ) {
				$dopo[ $lavoro['id'] ] = mee_lang_lingua_traduzione();
				update_option( 'mee_lang_import_lingue_dopo', $dopo, false );
			}
		}
		/* [12/11/2026] Ordine del titolare: a import finito il vecchio plugin si
		   spegne SEMPRE, anche se si e' scelto di non importare una lingua.
		   Due plugin multilingua accesi insieme non funzionano, e il titolare
		   pensava che l'import non fosse finito proprio perche' WPML restava
		   acceso. Le pagine escluse restano intatte nei dati della fonte e
		   l'annulla la riaccende. */
		if ( 'finito' === $lavoro['stato'] ) {
			/* [19/11/2026] Fine import: categorie e tag in copia per lingua si fondono da soli
			   (anche le copie fuori gruppo con lo stesso slug). «Undo the import» li rimette. */
			if ( function_exists( 'mee_lang_fondi_tutti_i_termini' ) ) {
				mee_lang_fondi_tutti_i_termini();
			}
			mee_lang_import_spegni_fonte( $lavoro['fonte'], $lavoro['id'] );
		}

		/* Si salva DOPO aver lavorato: se la richiesta muore a meta' (timeout,
		   browser chiuso) il lavoro resta com'era e il pezzo si rifa'. Meglio
		   una pagina scritta due volte che una persa. */
		mee_lang_import_aggiorna( $lavoro );

		return mee_lang_import_risposta( $lavoro, mee_lang_import_frase_stato( $lavoro ) );
	}
}

/**
 * UN BLOCCO DI STRINGHE: legge `$quanti` stringhe dalla fonte e le mette nel
 * magazzino delle traduzioni con `mee_lang_memoria_salva_a_mano()`.
 *
 * Si usa `salva_a_mano` e non `salva` perche' quella traduzione l'ha vista e
 * approvata una persona sull'altro plugin: da adesso la macchina non la
 * sovrascrive piu'. Una traduzione che nel magazzino c'era GIA' non si tocca:
 * non si ritraduce mai quello che c'e'.
 *
 * Se `memoria.php` non c'e' si salta tutto e lo si dice: **non si inventa una
 * tabella**.
 *
 * @param string $id     L'id del lavoro.
 * @param int    $quanti Quante stringhe leggere in questo blocco.
 * @return array array( 'lette' => int, 'salvate' => int, 'saltate' => int ).
 */
if ( ! function_exists( 'mee_lang_import_un_pezzo_stringhe' ) ) {
	function mee_lang_import_un_pezzo_stringhe( $id, $quanti = 100 ) {
		$quanti = (int) $quanti;
		if ( $quanti < 1 ) {
			$quanti = 1;
		}
		$lavoro = mee_lang_import_lavoro( $id );
		if ( ! $lavoro ) {
			return array( 'lette' => 0, 'salvate' => 0, 'saltate' => 0 );
		}

		$esito = mee_lang_import_stringhe(
			$lavoro['fonte'],
			(int) $lavoro['stringhe_da'],
			$quanti,
			mee_lang_import_lingue_del_lavoro( $lavoro )
		);

		/* Il puntatore avanza di quello che la fonte ha dato: se la fonte
		   salta le righe vuote il blocco e' piu' corto, e si riprende da li'. */
		$lavoro['stringhe_da']      = (int) $lavoro['stringhe_da'] + (int) $esito['lette'];
		$lavoro['stringhe_salvate'] = (int) $lavoro['stringhe_salvate'] + (int) $esito['salvate'];
		$lavoro['stringhe_saltate'] = (int) $lavoro['stringhe_saltate'] + (int) $esito['saltate'];
		mee_lang_import_aggiorna( $lavoro );

		return $esito;
	}
}

/**
 * LE STRINGHE TRADOTTE di una fonte, in un colpo solo.
 *
 * Ogni stringa si salva con `mee_lang_memoria_salva_a_mano()`. Si SALTANO le
 * righe vuote da una parte o dall'altra (una traduzione vuota non e' una
 * traduzione) e le lingue che non conosciamo: non si indovina mai.
 *
 * @param string $fonte   'wpml' | 'polylang'.
 * @param int    $da      Quante stringhe saltare.
 * @param int    $quanti  Quante stringhe leggere.
 * @param array  $mappa   Mappa codice_fonte => codice_mee_lang.
 * @return array array( 'lette' => int, 'salvate' => int, 'saltate' => int ).
 */
if ( ! function_exists( 'mee_lang_import_stringhe' ) ) {
	function mee_lang_import_stringhe( $fonte, $da, $quanti, $mappa ) {
		$fuori = array( 'lette' => 0, 'salvate' => 0, 'saltate' => 0 );

		if ( ! function_exists( 'mee_lang_lettore_stringhe' ) ) {
			return $fuori;
		}
		$stringhe = mee_lang_lettore_stringhe( $fonte, (int) $da, (int) $quanti );
		if ( ! is_array( $stringhe ) || array() === $stringhe ) {
			return $fuori;
		}

		/* Senza il magazzino delle traduzioni non si salva niente e non si
		   inventa una tabella: si dice quante ne sono rimaste fuori. */
		if ( ! function_exists( 'mee_lang_memoria_salva_a_mano' ) ) {
			$fuori['lette']   = count( $stringhe );
			$fuori['saltate'] = count( $stringhe );
			return $fuori;
		}

		$mappa     = is_array( $mappa ) ? $mappa : array();
		$accendere = array();

		foreach ( $stringhe as $riga ) {
			$riga      = (array) $riga;
			$originale = isset( $riga['originale'] ) ? (string) $riga['originale'] : '';
			$tradotto  = isset( $riga['tradotto'] ) ? (string) $riga['tradotto'] : '';
			$da_fonte  = isset( $riga['lingua_da'] ) ? (string) $riga['lingua_da'] : '';
			$a_fonte   = isset( $riga['lingua_a'] ) ? (string) $riga['lingua_a'] : '';
			$fuori['lette']++;

			/* Una traduzione vuota non e' una traduzione. */
			if ( '' === trim( $originale ) || '' === trim( $tradotto ) ) {
				$fuori['saltate']++;
				continue;
			}

			$da_lingua = ( '' !== $da_fonte && array_key_exists( $da_fonte, $mappa ) ) ? (string) $mappa[ $da_fonte ] : $da_fonte;
			$a_lingua  = ( '' !== $a_fonte && array_key_exists( $a_fonte, $mappa ) ) ? (string) $mappa[ $a_fonte ] : $a_fonte;
			if ( '' === $da_lingua || '' === $a_lingua || $da_lingua === $a_lingua ) {
				$fuori['saltate']++;
				continue;
			}

			/* Quello che c'e' gia' NON si ritraduce: se nel magazzino c'e'
			   una traduzione, quella resta (l'ha scritta una persona). */
			if ( function_exists( 'mee_lang_memoria_cerca' ) ) {
				$gia = mee_lang_memoria_cerca( $originale, $da_lingua, $a_lingua );
				if ( is_array( $gia ) && isset( $gia['tradotto'] ) && '' !== trim( (string) $gia['tradotto'] ) ) {
					$fuori['saltate']++;
					continue;
				}
			}

			$salvata = mee_lang_memoria_salva_a_mano( $originale, $da_lingua, $a_lingua, $tradotto );
			if ( $salvata ) {
				$fuori['salvate']++;
				$accendere[ $a_lingua ] = true;
				/* [16/11/2026] La frase originale entra subito nell'elenco della
				   scheda Translate > Strings, come se fosse stata raccolta sulle
				   pagine. Stesso tetto di stringhe.php: 500 per lingua. */
				$viste = get_option( 'mee_lang_stringhe_da_tradurre', array() );
				if ( ! is_array( $viste ) ) {
					$viste = array();
				}
				if ( ! isset( $viste[ $a_lingua ] ) || ! is_array( $viste[ $a_lingua ] ) ) {
					$viste[ $a_lingua ] = array();
				}
				if ( ! isset( $viste[ $a_lingua ][ $originale ] ) && count( $viste[ $a_lingua ] ) < 500 ) {
					$viste[ $a_lingua ][ $originale ] = true;
					update_option( 'mee_lang_stringhe_da_tradurre', $viste, false );
				}
			} else {
				$fuori['saltate']++;
			}
		}

		/* Le lingue che hanno almeno una stringa tradotta si accendono in
		   mee-lang, come per le pagine collegate: TranslatePress, WPGlobus e
		   qTranslate non hanno pagine, solo stringhe, e senza questo passo
		   spento il vecchio plugin /it/ e /nl/ davano 301/404. Solo le lingue
		   che hanno davvero stringhe, nella coppia del sito bilingue. */
		if ( ! empty( $accendere ) ) {
			$dopo_lingue = mee_lang_lingua_traduzione();
			foreach ( array_keys( $accendere ) as $lingua_usata ) {
				$dopo_lingue = mee_lang_import_accendi_lingua( (string) $lingua_usata, $dopo_lingue );
			}
		}

		/* [5/11/2026] Le opzioni che WPML tiene come admin texts (stringhe di
		   plugin salvate in wp_options): si salva l'elenco dei nomi, cosi'
		   testi-plugin.php puo' tradurle agganciando option_<nome>. */
		if ( 'wpml' === (string) $fonte && function_exists( 'mee_lang_wpml_opzioni_admin' ) ) {
			$nuove = mee_lang_wpml_opzioni_admin();
			if ( is_array( $nuove ) && array() !== $nuove ) {
				$esistenti = function_exists( 'get_option' ) ? get_option( 'mee_lang_opzioni_tradotte', array() ) : array();
				if ( ! is_array( $esistenti ) ) {
					$esistenti = array();
				}
				$fusione = array_values( array_unique( array_merge( $esistenti, $nuove ) ) );
				if ( function_exists( 'update_option' ) ) {
					update_option( 'mee_lang_opzioni_tradotte', $fusione );
				}
			}
		}

		return $fuori;
	}
}

/**
 * I file del vecchio plugin attivi, per fonte (la cartella con cui si installa).
 *
 * @param string $fonte La fonte dell'import.
 * @return string[] I plugin attivi di quella fonte (es. 'polylang/polylang.php').
 */
if ( ! function_exists( 'mee_lang_import_plugin_attivi_veri' ) ) {
	/* [13/11/2026] Su Breed WPML restava acceso: plugin come Freesoul Deactivate Plugins filtrano
	   option_active_plugins pagina per pagina. Qui si legge l'elenco vero dal database, senza filtri. */
	function mee_lang_import_plugin_attivi_veri() {
		global $wpdb;
		if ( is_object( $wpdb ) && isset( $wpdb->options ) && method_exists( $wpdb, 'get_var' ) ) {
			$vero = maybe_unserialize( $wpdb->get_var( "SELECT option_value FROM {$wpdb->options} WHERE option_name = 'active_plugins'" ) ); // phpcs:ignore WordPress.DB
			if ( is_array( $vero ) ) {
				return $vero;
			}
		}
		return (array) get_option( 'active_plugins', array() );
	}
}

if ( ! function_exists( 'mee_lang_import_plugin_della_fonte' ) ) {
	function mee_lang_import_plugin_della_fonte( $fonte ) {
		$cartelle = array(
			/* [13/11/2026] Con WPML si spengono anche i suoi add-on (WPML SEO, WPML MailChimp,
			   String Translation, WooCommerce Multilingual): senza WPML non servono. L'annulla li riaccende. */
			'wpml'           => array( 'sitepress-multilingual-cms/', 'wp-seo-multilingual/', 'wpml-', 'woocommerce-multilingual/' ),
			'polylang'       => array( 'polylang/', 'polylang-pro/' ),
			'translatepress' => array( 'translatepress-multilingual/' ),
			'wpglobus'       => array( 'wpglobus/' ),
			'weglot'         => array( 'weglot/' ),
			'qtranslatex'    => array( 'qtranslate-xt', 'qtranslate-x/' ),
			'sublanguage'    => array( 'sublanguage/' ),
			'multilingualpress' => array( 'multilingual-press/' ),
			'bogo'           => array( 'bogo/' ),
			'falang'         => array( 'falang/' ),
		);
		$fonte = strtolower( (string) $fonte );
		if ( ! isset( $cartelle[ $fonte ] ) ) {
			return array();
		}
		$trovati = array();
		$elenchi_plugin = array( mee_lang_import_plugin_attivi_veri() );
		if ( function_exists( 'get_site_option' ) ) {
			$elenchi_plugin[] = (array) get_site_option( 'active_sitewide_plugins', array() );
		}
		foreach ( $elenchi_plugin as $lista ) {
			foreach ( $lista as $chiave => $valore ) {
				$plugin = is_int( $chiave ) ? (string) $valore : (string) $chiave;
				if ( '' === $plugin ) {
					continue;
				}
				foreach ( $cartelle[ $fonte ] as $inizio ) {
					if ( 0 === strpos( $plugin, $inizio ) ) {
						$trovati[] = $plugin;
					}
				}
			}
		}
		return array_values( array_unique( $trovati ) );
	}
}

/**
 * C'e' un altro plugin multilingue attivo su questo sito?
 *
 * Riutilizza la mappa delle cartelle di mee_lang_import_plugin_della_fonte()
 * e la verifica con is_plugin_active(): non si scrive una lista nuova.
 *
 * @return bool
 */
if ( ! function_exists( 'mee_lang_altro_plugin_attivo' ) ) {
	function mee_lang_altro_plugin_attivo() {
		if ( ! function_exists( 'mee_lang_import_plugin_della_fonte' ) ) {
			return false;
		}
		if ( ! function_exists( 'is_plugin_active' ) ) {
			if ( defined( 'ABSPATH' ) && file_exists( ABSPATH . 'wp-admin/includes/plugin.php' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
		}

		$fonti = array( 'wpml', 'polylang', 'translatepress', 'wpglobus', 'weglot', 'qtranslatex', 'sublanguage', 'multilingualpress', 'bogo', 'falang' );
		foreach ( $fonti as $fonte ) {
			$plugin = mee_lang_import_plugin_della_fonte( $fonte );
			if ( ! is_array( $plugin ) ) {
				continue;
			}
			foreach ( $plugin as $percorso ) {
				$percorso = (string) $percorso;
				if ( '' === $percorso ) {
					continue;
				}
				if ( function_exists( 'is_plugin_active' ) && is_plugin_active( $percorso ) ) {
					return true;
				}
			}
		}

		return false;
	}
}

/**
 * Spegne il vecchio plugin a fine import e si segna quale, per l'annulla.
 *
 * @param string $fonte La fonte dell'import.
 * @param string $id    L'id del lavoro.
 */
/**
/**
 * [5/11/2026] Le pagine senza traduzioni: prendono la loro lingua e restano al loro indirizzo.
 * L'annulla le ripulisce come le altre.
 *
 * @param array  $sole post_id => lingua.
 * @param string $id   L'id del lavoro.
 * @return void
 */
if ( ! function_exists( 'mee_lang_import_adotta_sole' ) ) {
	function mee_lang_import_adotta_sole( $sole, $id ) {
		if ( array() === (array) $sole ) {
			return;
		}
		$lingue = mee_lang_lingua_traduzione();
		foreach ( (array) $sole as $post_id => $lingua ) {
			$lingue = mee_lang_import_accendi_lingua( (string) $lingua, $lingue );
			update_post_meta( (int) $post_id, 'mee_lang', (string) $lingua );
		}
		mee_lang_import_registra_toccati( $id, array_keys( (array) $sole ) );
	}
}

if ( ! function_exists( 'mee_lang_import_accendi_lingua' ) ) {
	function mee_lang_import_accendi_lingua( $id, $seconda ) {
		$seconda = mee_lang_normalizza_codice( $seconda );
		if ( '' === $seconda || $seconda === mee_lang_sito() ) {
			return (string) get_option( 'mee_lang_lingua_traduzione', '' );
		}
		$attuale = (string) get_option( 'mee_lang_lingua_traduzione', '' );
		if ( '' !== $attuale ) {
			return $attuale;
		}
		update_option( 'mee_lang_lingua_traduzione', $seconda );
		$accese        = (array) get_option( 'mee_lang_import_lingua_accesa', array() );
		$accese[ $id ] = 1;
		update_option( 'mee_lang_import_lingua_accesa', $accese, false );
		return $seconda;
	}
}

if ( ! function_exists( 'mee_lang_import_ricorda_spegni' ) ) {
	/**
	 * [23/11/2026] La casella «Turn off the old plugin...» della schermata dell'import: tolta, il vecchio plugin
	 * resta acceso a import finito. Senza casella nel modulo si spegne come prima.
	 * La chiama mee_lang_import_avvia_azione() dopo check_admin_referer() e current_user_can().
	 *
	 * @param string $fonte La fonte dell'import.
	 * @return void
	 */
	function mee_lang_import_ricorda_spegni( $fonte ) {
		$lascia = (array) get_option( 'mee_lang_import_lascia_acceso', array() );
		$fonte  = strtolower( (string) $fonte );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce and capability already checked by mee_lang_import_avvia_azione().
		$spunta = isset( $_POST['mee_lang_spegni_fonte'] ) ? sanitize_text_field( wp_unslash( $_POST['mee_lang_spegni_fonte'] ) ) : '1';
		if ( '0' === $spunta ) {
			$lascia[ $fonte ] = 1;
		} else {
			unset( $lascia[ $fonte ] );
		}
		update_option( 'mee_lang_import_lascia_acceso', $lascia, false );
	}
}

if ( ! function_exists( 'mee_lang_import_spegni_fonte' ) ) {
	function mee_lang_import_spegni_fonte( $fonte, $id ) {
		/* [13/11/2026] Ordine del titolare: «se e' importato e' importato». Si ricorda quale fonte
		   e' stata importata (fino all'annulla): la scheda Import non ripropone l'anteprima e, se
		   qualcuno riaccende il vecchio plugin, lo rispegne (mee_lang_vista_importa). */
		$fatti = (array) get_option( 'mee_lang_import_fatto', array() );
		$fatti[ strtolower( (string) $fonte ) ] = (string) $id;
		update_option( 'mee_lang_import_fatto', $fatti, false );
		$plugin = mee_lang_import_plugin_della_fonte( $fonte );
		if ( array() === $plugin ) {
			return;
		}
		/* [23/11/2026] Revisione wordpress.org: il vecchio plugin si spegne solo se la casella era spuntata. */
		$lascia = (array) get_option( 'mee_lang_import_lascia_acceso', array() );
		if ( ! empty( $lascia[ strtolower( (string) $fonte ) ] ) ) {
			return;
		}
		if ( ! function_exists( 'deactivate_plugins' ) && defined( 'ABSPATH' ) && file_exists( ABSPATH . 'wp-admin/includes/plugin.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( ! function_exists( 'deactivate_plugins' ) ) {
			return;
		}
		deactivate_plugins( $plugin, true );
		/* [13/11/2026] Si controlla sull'elenco vero: se un filtro ha ingannato deactivate_plugins, si scrive
		   l'elenco vero senza il vecchio plugin (stessa cosa che fa WordPress, ma senza filtri). */
		$veri = mee_lang_import_plugin_attivi_veri();
		global $wpdb;
		if ( array() !== array_intersect( $veri, $plugin ) && is_object( $wpdb ) && method_exists( $wpdb, 'update' ) ) {
			$wpdb->update( $wpdb->options, array( 'option_value' => maybe_serialize( array_values( array_diff( $veri, $plugin ) ) ) ), array( 'option_name' => 'active_plugins' ) ); // phpcs:ignore WordPress.DB
			wp_cache_delete( 'alloptions', 'options' );
			wp_cache_delete( 'active_plugins', 'options' );
		}
		$spenti        = (array) get_option( 'mee_lang_import_fonte_spenta', array() );
		$spenti[ $id ] = $plugin;
		update_option( 'mee_lang_import_fonte_spenta', $spenti, false );

		/* [31/10/2026] Spento il vecchio plugin sparisce il suo selettore di lingua: si accende
		   il nostro nel menu, se nessuno l'ha mai spento a mano (srwebdemo, ordine del titolare:
		   «Perche' non hai messo il selettore lingua?»). L'annulla lo rimette com'era. */
		if ( false === get_option( 'mee_lang_selettore_nel_menu', false ) ) {
			update_option( 'mee_lang_selettore_nel_menu', 1 );
			update_option( 'mee_lang_import_selettore_acceso', $id, false );
		}

		/* [29/11/2026] Revisione wordpress.org (Review ID AUTO mee-lang/breedartstudios/6Nov26/T6
		   29Nov26/4.4, punto 3): PRIMA qui si riscrivevano da sole page_on_front/page_for_posts
		   (Polylang teneva la home della SUA lingua, su srwebdemo la copia inglese). Il revisore
		   contesta la scrittura automatica: puo' sovrascrivere la pagina scelta dall'utente senza
		   conferma. Adesso NON si scrive piu' nulla qui: il disallineamento si RILEVA e si PROPONE
		   con un avviso e il pulsante «Correggi» (vedi mee_lang_import_home_da_correggere() e
		   mee_lang_import_home_correggi_azione()), che applica solo dopo il clic dell'utente. */
	}
}

if ( ! function_exists( 'mee_lang_import_home_da_correggere' ) ) {
	/**
	 * [29/11/2026] Rileva (senza scrivere) la pagina iniziale e la pagina degli articoli
	 * disallineate: l'opzione punta a una copia di lingua diversa da quella del sito, mentre
	 * nel gruppo esiste la sorella giusta e pubblicata. Non cambia niente: propone soltanto.
	 *
	 * @return array lista di array( 'opzione' => string, 'attuale' => int, 'giusta' => int ).
	 */
	function mee_lang_import_home_da_correggere() {
		$fuori = array();
		$sito  = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
		if ( '' === $sito ) {
			return $fuori;
		}
		if ( ! function_exists( 'get_option' ) || ! function_exists( 'mee_lang_gruppo' ) ) {
			return $fuori;
		}
		foreach ( array( 'page_on_front', 'page_for_posts' ) as $opzione ) {
			$attuale = (int) get_option( $opzione );
			if ( $attuale <= 0 ) {
				continue;
			}
			$gruppo = (array) mee_lang_gruppo( $attuale );
			/* La pagina e' gia' nella lingua del sito: nessun disallineamento. */
			if ( ! isset( $gruppo[ $sito ] ) || (int) $gruppo[ $sito ] === $attuale ) {
				continue;
			}
			$giusta = (int) $gruppo[ $sito ];
			if ( $giusta > 0 && 'publish' === get_post_status( $giusta ) ) {
				$fuori[] = array(
					'opzione' => $opzione,
					'attuale' => $attuale,
					'giusta'  => $giusta,
				);
			}
		}
		return $fuori;
	}
}

if ( ! function_exists( 'mee_lang_import_home_avviso' ) ) {
	/**
	 * [29/11/2026] L'avviso con il pulsante «Correggi»: mostra il disallineamento (prima/dopo)
	 * e non scrive nulla finche' l'utente non preme il pulsante. Stesso schema degli avvisi del
	 * controllo gruppi (nonce + manage_options + admin-post).
	 *
	 * @return string HTML dell'avviso, vuoto se non c'e' niente da correggere.
	 */
	function mee_lang_import_home_avviso() {
		if ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'manage_options' ) ) {
			return '';
		}
		$problemi = mee_lang_import_home_da_correggere();
		if ( array() === $problemi ) {
			return '';
		}

		$indirizzo  = function_exists( 'admin_url' ) ? admin_url( 'admin-post.php' ) : '';
		$nonce_html = function_exists( 'wp_nonce_field' ) ? wp_nonce_field( 'mee_lang_import_home_correggi', '_wpnonce', true, false ) : '';

		$out  = '<div class="notice notice-warning" style="padding:12px;margin:10px 0;">';
		$out .= '<p><strong>' . esc_html__( 'The front page is in the wrong language', 'mee-lang' ) . '</strong></p>';
		$out .= '<p>' . esc_html__( 'The imported old plugin left the front page (or the posts page) pointing to a page in another language. Nothing is changed on its own: press Fix to point it to the copy in the site language.', 'mee-lang' ) . '</p>';

		foreach ( $problemi as $problema ) {
			$opzione = (string) $problema['opzione'];
			$attuale = (int) $problema['attuale'];
			$giusta  = (int) $problema['giusta'];
			$nome_op = ( 'page_on_front' === $opzione )
				? __( 'Front page', 'mee-lang' )
				: __( 'Posts page', 'mee-lang' );

			$prima = function_exists( 'get_the_title' ) ? (string) get_the_title( $attuale ) : '';
			$dopo  = function_exists( 'get_the_title' ) ? (string) get_the_title( $giusta ) : '';
			$prima = html_entity_decode( $prima, ENT_QUOTES, 'UTF-8' );
			$dopo  = html_entity_decode( $dopo, ENT_QUOTES, 'UTF-8' );

			$out .= '<p>' . esc_html( $nome_op ) . ': <strong>' . esc_html( $prima ) . '</strong> &rarr; <strong>' . esc_html( $dopo ) . '</strong></p>';

			if ( '' !== $indirizzo ) {
				$out .= '<form method="post" action="' . esc_url( $indirizzo ) . '" style="display:inline-block;">';
				$out .= '<input type="hidden" name="action" value="mee_lang_import_home_correggi" />';
				$out .= '<input type="hidden" name="mee_lang_opzione" value="' . esc_attr( $opzione ) . '" />';
				$out .= '<input type="hidden" name="mee_lang_giusta" value="' . esc_attr( $giusta ) . '" />';
				$out .= $nonce_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				$out .= '<button type="submit" class="button button-primary">' . esc_html__( 'Fix', 'mee-lang' ) . '</button>';
				$out .= '</form> ';
			}
		}

		$out .= '<p style="margin-top:6px;">' . esc_html__( 'Fix: points the option to the copy in the site language. Undo: open Settings, Reading and pick the page you want.', 'mee-lang' ) . '</p>';
		$out .= '</div>';

		return $out;
	}
}

if ( ! function_exists( 'mee_lang_import_home_correggi_azione' ) ) {
	/**
	 * [29/11/2026] Applica la correzione SOLO dopo il clic dell'utente: nonce, permesso
	 * amministratore e rilettura del disallineamento prima di scrivere. Non tocca altro.
	 *
	 * @return void
	 */
	function mee_lang_import_home_correggi_azione() {
		if ( function_exists( 'check_admin_referer' ) ) {
			check_admin_referer( 'mee_lang_import_home_correggi' );
		}
		if ( function_exists( 'current_user_can' ) && ! current_user_can( 'manage_options' ) ) {
			if ( function_exists( 'wp_die' ) ) {
				wp_die( esc_html__( 'You do not have permission to make this change.', 'mee-lang' ), '', array( 'response' => 403 ) );
			}
			return;
		}

		$opzione = isset( $_POST['mee_lang_opzione'] ) ? sanitize_text_field( wp_unslash( $_POST['mee_lang_opzione'] ) ) : '';
		$giusta  = isset( $_POST['mee_lang_giusta'] ) ? absint( wp_unslash( $_POST['mee_lang_giusta'] ) ) : 0;
		if ( ! in_array( $opzione, array( 'page_on_front', 'page_for_posts' ), true ) ) {
			$opzione = '';
		}

		/* Si rilegge il disallineamento vero: si scrive solo se la pagina giusta esiste ancora,
		   e' pubblicata e appartiene ancora al gruppo. Cosi' un modulo vecchio non rovina nulla. */
		$da_correggere = mee_lang_import_home_da_correggere();
		foreach ( $da_correggere as $problema ) {
			if ( (string) $problema['opzione'] !== $opzione || (int) $problema['giusta'] !== $giusta ) {
				continue;
			}
			$prima = (int) get_option( $opzione );
			if ( function_exists( 'update_option' ) ) {
				update_option( $opzione, $giusta );
			}
			if ( function_exists( 'error_log' ) ) {
				error_log( sprintf( 'mee-lang: %s corretto da %d a %d su richiesta dell\'utente', $opzione, $prima, $giusta ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
			break;
		}

		if ( function_exists( 'mee_lang_controllo_cache_pulisci' ) ) {
			mee_lang_controllo_cache_pulisci();
		}
		$redirect = function_exists( 'admin_url' ) ? admin_url( 'admin.php?page=mee-lang&scheda=importa' ) : '';
		if ( function_exists( 'wp_safe_redirect' ) ) {
			wp_safe_redirect( $redirect );
		}
		exit;
	}
}

if ( function_exists( 'add_action' ) ) {
	add_action( 'admin_post_mee_lang_import_home_correggi', 'mee_lang_import_home_correggi_azione' );
}

/**
 * Crea le pagine tradotte dalle frasi importate, `$quanti` contenuti alla volta.
 *
 * Per ogni contenuto e ogni lingua accesa diversa dalla sua: se nella memoria c'e' almeno una
 * frase di quel contenuto tradotta in quella lingua (cioe' il vecchio plugin l'aveva tradotto),
 * si crea la copia con mee_lang_coda_traduci_pagina(), costretta a usare SOLO la memoria
 * (fornitore 'manuale': le frasi che mancano restano come sono, nessuna chiamata a pagamento),
 * e le si da' lo stato della pagina di partenza. Un contenuto mai tradotto non si tocca.
 *
 * @param int $da     Da quale contenuto ripartire.
 * @param int $quanti Quanti contenuti per pezzo.
 * @return array array( 'lette' => int, 'create' => int[] ).
 */
if ( ! function_exists( 'mee_lang_import_copie_da_memoria' ) ) {
	function mee_lang_import_copie_da_memoria( $da, $quanti = 10 ) {
		$fuori = array( 'lette' => 0, 'create' => array() );
		foreach ( array( 'mee_lang_lettori_contenuti_pubblicati', 'mee_lang_coda_traduci_pagina', 'mee_lang_coda_copia_esistente', 'mee_lang_segmenti_da_tradurre', 'mee_lang_memoria_cerca' ) as $serve ) {
			if ( ! function_exists( $serve ) ) {
				return $fuori;
			}
		}
		$contenuti = array_slice( mee_lang_lettori_contenuti_pubblicati(), max( 0, (int) $da ), max( 1, (int) $quanti ) );
		$fuori['lette'] = count( $contenuti );
		$lingue = mee_lang_lingua_traduzione();
		$sito   = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
		$solo_memoria = function () {
			return 'manuale';
		};
		add_filter( 'pre_option_mee_lang_fornitore', $solo_memoria );
		foreach ( $contenuti as $post ) {
			$post_id = is_object( $post ) && ! empty( $post->ID ) ? (int) $post->ID : 0;
			if ( $post_id <= 0 ) {
				continue;
			}
			$sua = function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( $post_id ) : '';
			$sua = '' !== $sua ? $sua : $sito;
			/* [31/10/2026] Titolo e corpo si cercano UNO PER UNO, come li traduce la coda
			   (campo per campo). Uniti in un testo solo diventavano una frase che la memoria
			   non ha: zero copie da qTranslate (prova di beam su Playground, 31/10). */
			$campi = array( (string) get_post_field( 'post_title', $post_id ), (string) get_post_field( 'post_content', $post_id ) );
			foreach ( $lingue as $lingua ) {
				if ( $lingua === $sua || mee_lang_coda_copia_esistente( $post_id, $lingua ) > 0 ) {
					continue;
				}
				$tradotta = false;
				foreach ( $campi as $testo ) {
					foreach ( mee_lang_segmenti_da_tradurre( $testo ) as $segmento ) {
						$trovata = mee_lang_memoria_cerca( (string) $segmento['testo'], $sua, $lingua );
						if ( is_array( $trovata ) && '' !== (string) ( $trovata['tradotto'] ?? '' ) ) {
							$tradotta = true;
							break 2;
						}
					}
				}
				if ( ! $tradotta || true !== mee_lang_coda_traduci_pagina( $post_id, $lingua ) ) {
					continue;
				}
				$copia_id = (int) mee_lang_coda_copia_esistente( $post_id, $lingua );
				if ( $copia_id > 0 ) {
					/* Lo stato della pagina di partenza: pubblicata resta pubblicata, bozza resta bozza. */
					wp_update_post( array( 'ID' => $copia_id, 'post_status' => get_post_status( $post_id ) ) );
					$fuori['create'][]    = $copia_id;
					/* L'originale ha avuto i nostri meta: l'annulla li deve togliere (prova TranslatePress 31/10). */
					$fuori['originali'][] = $post_id;
				}
			}
		}
		remove_filter( 'pre_option_mee_lang_fornitore', $solo_memoria );

		return $fuori;
	}
}

/**
 * Toglie i marcatori di lingua dai contenuti PUBBLICATI, lasciando il testo
 * nella lingua base (WPGlobus e qTranslate).
 *
 * Perche': con questi due plugin il testo di ogni pagina e' UN campo con dentro
 * tutte le lingue ([:en]..[:it]..[:] oppure {:en}..{:it}..{:}). Spento quel
 * plugin nessuno toglie i marcatori e la pagina mostra tutte le lingue insieme,
 * marcatori compresi (provato con il plugin fonte disattivato). Le copie
 * tradotte, create dal testo dell'originale, nascevano rotte allo stesso modo.
 *
 * Il testo di prima NON si perde: va nel meta `mee_lang_testo_prima` del post
 * (una volta sola) e l'annulla dell'import lo rimette. Se nel testo la lingua
 * base non c'e' non si svuota niente.
 *
 * @param string $fonte 'wpglobus' | 'qtranslatex'.
 * @return array ID dei post modificati.
 */
if ( ! function_exists( 'mee_lang_import_ripulisci_marcatori' ) ) {
	function mee_lang_import_ripulisci_marcatori( $fonte ) {
		global $wpdb;
		if ( ! function_exists( 'mee_lang_lettori_contenuti_pubblicati' ) || ! function_exists( 'mee_lang_lettore_testo_base' ) || ! isset( $wpdb ) || ! is_object( $wpdb ) || ! function_exists( 'update_post_meta' ) ) {
			return array();
		}
		$fatti = array();
		foreach ( mee_lang_lettori_contenuti_pubblicati() as $post ) {
			if ( ! is_object( $post ) || empty( $post->ID ) ) {
				continue;
			}
			$prima = array();
			$dopo  = array();
			foreach ( array( 'post_title', 'post_content', 'post_excerpt' ) as $campo ) {
				$testo = isset( $post->$campo ) ? (string) $post->$campo : '';
				if ( '' === $testo || ! mee_lang_lettori_ha_marcatori( $testo ) ) {
					continue;
				}
				$base = mee_lang_lettore_testo_base( $fonte, $testo );
				if ( ! is_string( $base ) || '' === trim( $base ) || $base === $testo ) {
					continue;
				}
				$prima[ $campo ] = $testo;
				$dopo[ $campo ]  = $base;
			}
			if ( array() === $dopo ) {
				continue;
			}
			if ( '' === (string) get_post_meta( (int) $post->ID, 'mee_lang_testo_prima', true ) ) {
				update_post_meta( (int) $post->ID, 'mee_lang_testo_prima', wp_slash( wp_json_encode( $prima ) ) );
			}
			$wpdb->update( $wpdb->posts, $dopo, array( 'ID' => (int) $post->ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- il testo si riscrive senza i filtri del plugin fonte
			if ( function_exists( 'clean_post_cache' ) ) {
				clean_post_cache( (int) $post->ID );
			}
			$fatti[] = (int) $post->ID;
		}

		return $fatti;
	}
}

/**
 * Rimette il testo di prima (annulla di `mee_lang_import_ripulisci_marcatori`).
 *
 * @param int $post_id ID del post.
 * @return bool true se ha rimesso qualcosa.
 */
if ( ! function_exists( 'mee_lang_import_ripristina_testo' ) ) {
	function mee_lang_import_ripristina_testo( $post_id ) {
		global $wpdb;
		$post_id = (int) $post_id;
		if ( $post_id <= 0 || ! isset( $wpdb ) || ! is_object( $wpdb ) || ! function_exists( 'get_post_meta' ) ) {
			return false;
		}
		$salvato = json_decode( (string) get_post_meta( $post_id, 'mee_lang_testo_prima', true ), true );
		if ( ! is_array( $salvato ) || array() === $salvato ) {
			return false;
		}
		$campi = array_intersect_key( $salvato, array_flip( array( 'post_title', 'post_content', 'post_excerpt' ) ) );
		$wpdb->update( $wpdb->posts, $campi, array( 'ID' => $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- ripristino del testo originale
		if ( function_exists( 'clean_post_cache' ) ) {
			clean_post_cache( $post_id );
		}

		return true;
	}
}

/**
 * Ferma un lavoro: da quel momento il pezzo successivo non fa niente.
 *
 * Il lavoro NON si cancella: resta li' con i suoi numeri, cosi' il cliente vede
 * a che punto era quando l'ha fermato.
 */
if ( ! function_exists( 'mee_lang_import_ferma' ) ) {
	function mee_lang_import_ferma( $id ) {
		$lavoro = mee_lang_import_lavoro( $id );
		if ( ! $lavoro ) {
			return false;
		}

		$lavoro['stato'] = 'fermato';

		return mee_lang_import_aggiorna( $lavoro );
	}
}

/**
 * I NOSTRI tre meta, e solo quelli. Si chiede a relazioni.php se la funzione
 * c'e' (e' la fonte di verita' dell'elenco), se no si ripiega: la lista corta
 * scritta qui e' la stessa cosa.
 */
if ( ! function_exists( 'mee_lang_import_meta_nostri' ) ) {
	function mee_lang_import_meta_nostri() {
		if ( function_exists( 'mee_lang_meta_nostri' ) ) {
			$nostri = mee_lang_meta_nostri();
			if ( is_array( $nostri ) && array() !== $nostri ) {
				return array_values( array_map( 'strval', $nostri ) );
			}
		}

		return array( 'mee_lang', 'mee_lang_base', 'mee_lang_gruppo' );
	}
}

/**
 * Ricorda il valore che le opzioni avevano PRIMA dell'import (una volta sola per lavoro),
 * cosi' l'annulla le rimette com'erano (o le toglie, se non c'erano).
 */
if ( ! function_exists( 'mee_lang_import_ricorda_prima' ) ) {
	function mee_lang_import_ricorda_prima( $id, $opzioni ) {
		$tutte = (array) get_option( 'mee_lang_import_opzioni_prima', array() );
		if ( isset( $tutte[ $id ] ) ) {
			return;
		}
		$assente = '__mee_lang_assente__';
		foreach ( (array) $opzioni as $opzione ) {
			$tutte[ $id ][ $opzione ] = get_option( $opzione, $assente );
		}
		update_option( 'mee_lang_import_opzioni_prima', $tutte, false );
	}
}

/**
 * Allinea la lingua del sito alla lingua predefinita del vecchio plugin.
 *
 * Il vecchio plugin puo' avere una lingua predefinita diversa da quella di
 * WordPress: per esempio WPML in italiano con "Lingua del sito" vuota (che vuol
 * dire inglese). Mentre il plugin e' acceso get_locale() risponde it_IT e
 * l'import funziona; quando si spegne torna en_US e mee-lang scambierebbe
 * l'originale per inglese. Qui la lingua predefinita del vecchio plugin si
 * scrive in WPLANG, e il valore di prima si ricorda: l'annulla lo rimette
 * com'era.
 *
 * @param string $id    L'id del lavoro.
 * @param string $fonte 'wpml' | 'polylang'.
 * @return void
 */
if ( ! function_exists( 'mee_lang_import_allinea_lingua_sito' ) ) {
	function mee_lang_import_allinea_lingua_sito( $id, $fonte ) {
		$id = (string) $id;
		if ( '' === $id ) {
			return;
		}
		if ( ! function_exists( 'mee_lang_lettore_lingua_base' ) || ! function_exists( 'mee_lang_lingua_da_locale' ) || ! function_exists( 'mee_lang_lingue_base' ) ) {
			return;
		}
		if ( ! function_exists( 'get_option' ) || ! function_exists( 'update_option' ) || ! function_exists( 'add_filter' ) || ! function_exists( 'remove_filter' ) ) {
			return;
		}

		$base = (string) mee_lang_lettore_lingua_base( $fonte );
		if ( '' === $base ) {
			return;
		}

		$locali = (array) mee_lang_lingue_base();
		if ( ! isset( $locali[ $base ] ) ) {
			return;
		}

		/* [16/11/2026] Il confronto si fa con l'IMPOSTAZIONE di WordPress, non
		   con get_locale(): mentre WPML e' acceso get_locale() risponde it_IT
		   anche se "Lingua del sito" e' vuota (cioe' inglese). */
		$impostato = function_exists( 'mee_lang_wplang_impostato' ) ? mee_lang_wplang_impostato() : (string) get_option( 'WPLANG', '' );
		if ( '' === $impostato ) {
			$impostato = 'en_US';
		}
		if ( $base === (string) mee_lang_lingua_da_locale( $impostato ) ) {
			return;
		}
		/* Se la costante WPLANG e' scritta in wp-config non si puo' cambiare:
		   non si tocca. */
		if ( defined( 'WPLANG' ) ) {
			return;
		}

		$locale = (string) $locali[ $base ];
		/* L'inglese di serie di WordPress e' WPLANG vuoto: se la tabella dice
		   en_GB si scrive vuoto, se no si cambierebbe la variante del sito. */
		if ( 'en' === $base && 'en_GB' === $locale ) {
			$locale = '';
		}

		mee_lang_import_ricorda_prima( $id, array( 'WPLANG' ) );
		$prima = (string) get_option( 'WPLANG', '' );

		/* [16/11/2026] update_option('WPLANG') da solo NON scrive se il
		   pacchetto lingua non e' installato: sanitize_option() rimette il
		   valore vecchio. Prima si prova a scaricarlo, senza mai far fallire
		   l'import (niente rete o niente permessi: si va avanti lo stesso). */
		if ( '' !== $locale ) {
			if ( ! function_exists( 'wp_download_language_pack' ) && defined( 'ABSPATH' ) ) {
				foreach ( array( 'wp-admin/includes/translation-install.php', 'wp-admin/includes/file.php', 'wp-admin/includes/misc.php' ) as $file ) {
					if ( file_exists( ABSPATH . $file ) ) {
						require_once ABSPATH . $file;
					}
				}
			}
			if ( function_exists( 'wp_download_language_pack' ) ) {
				try {
					@wp_download_language_pack( $locale ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- il download non deve fermare l'import
				} catch ( \Throwable $e ) {
					unset( $e );
				}
			}
		}

		/* La scrittura aggira il controllo del pacchetto lingua SOLO per
		   questa option: e' l'unico modo di far restare la lingua del sito
		   anche quando il pacchetto non si e' potuto scaricare. */
		$tieni = static function ( $valore, $opzione, $originale ) {
			unset( $valore, $opzione );
			return $originale;
		};
		add_filter( 'sanitize_option_WPLANG', $tieni, 10, 3 );
		update_option( 'WPLANG', $locale );
		remove_filter( 'sanitize_option_WPLANG', $tieni, 10 );

		/* Se anche cosi' non e' stato scritto non si lascia lo stato a meta':
		   si rimette il valore di prima con la stessa tecnica. */
		if ( (string) get_option( 'WPLANG', '' ) === $locale ) {
			update_option(
				'mee_lang_import_avviso_lingua',
				array(
					'id'     => $id,
					'lingua' => $base,
					'locale' => $locale,
					'prima'  => $prima,
				),
				false
			);
		} else {
			add_filter( 'sanitize_option_WPLANG', $tieni, 10, 3 );
			update_option( 'WPLANG', $prima );
			remove_filter( 'sanitize_option_WPLANG', $tieni, 10 );
		}
	}
}

/**
 * ANNULLA L'IMPORT: toglie **solo i nostri tre meta** dai post registrati in
 * quel lavoro.
 *
 * Non tocca niente altro: non i post, non i loro contenuti, non i meta
 * dell'altro plugin, non le sue tabelle. E' sicuro proprio perche' la fonte non
 * e' mai stata cancellata: il sito torna com'era prima dell'import.
 *
 * @param string $id L'id del lavoro.
 * @return array array( 'toccati' => int, 'puliti' => int ).
 */
if ( ! function_exists( 'mee_lang_import_annulla' ) ) {
	function mee_lang_import_annulla( $id ) {
		$id    = (string) $id;
		$fuori = array( 'toccati' => 0, 'puliti' => 0 );
		if ( '' === $id ) {
			return $fuori;
		}

		/* [19/11/2026] Le categorie fuse tornano com'erano (ogni articolo nelle sue copie per lingua),
		   PRIMA di togliere i nostri meta: WPML riacceso ritrova i suoi termini. */
		if ( function_exists( 'mee_lang_fusione_annulla' ) ) {
			mee_lang_fusione_annulla();
		}

		/* Le opzioni scritte dall'import tornano com'erano (o spariscono se non c'erano). */
		$prima_tutte = (array) get_option( 'mee_lang_import_opzioni_prima', array() );
		if ( isset( $prima_tutte[ $id ] ) ) {
			foreach ( (array) $prima_tutte[ $id ] as $opzione => $valore ) {
				if ( '__mee_lang_assente__' === $valore ) {
					delete_option( $opzione );
				} else {
					update_option( $opzione, $valore );
				}
			}
			unset( $prima_tutte[ $id ] );
			update_option( 'mee_lang_import_opzioni_prima', $prima_tutte, false );
		} else {
			update_option( 'mee_lang_senza_x_default', 0 );
		}
		delete_option( 'mee_lang_selettore_come_prima' );
		$registrazioni = mee_lang_import_toccati_leggi();
		$ids           = ( isset( $registrazioni[ $id ]['post'] ) && is_array( $registrazioni[ $id ]['post'] ) )
			? array_values( array_unique( array_map( 'intval', $registrazioni[ $id ]['post'] ) ) )
			: array();
		$fuori['toccati'] = count( $ids );
		$termini = ( isset( $registrazioni[ $id ]['termini'] ) && is_array( $registrazioni[ $id ]['termini'] ) ) ? $registrazioni[ $id ]['termini'] : array();
		$fuori['toccati'] += count( $termini );

		if ( function_exists( 'delete_post_meta' ) ) {
			foreach ( $ids as $post_id ) {
				if ( (int) $post_id <= 0 ) {
					continue;
				}
				$tolto = false;
				/* Il testo ripulito dai marcatori (WPGlobus/qTranslate) torna com'era. */
				if ( mee_lang_import_ripristina_testo( (int) $post_id ) ) {
					delete_post_meta( (int) $post_id, 'mee_lang_testo_prima' );
					$tolto = true;
				}
				foreach ( mee_lang_import_meta_nostri() as $chiave ) {
					/* SOLO i nostri: mai icl_*, mai pll_*, mai i meta del
					   cliente. */
					$fatto = delete_post_meta( (int) $post_id, (string) $chiave );
					if ( $fatto ) {
						$tolto = true;
					}
				}
				if ( $tolto ) {
					$fuori['puliti']++;
				}
			}
		}
		if ( function_exists( 'delete_term_meta' ) ) {
			foreach ( $termini as $term_id => $tassonomia ) {
				$term_id = (int) $term_id;
				if ( $term_id <= 0 || ! in_array( (string) $tassonomia, array( 'category', 'post_tag', 'product_cat', 'product_tag' ), true ) ) {
					continue;
				}
				$tolto = false;
				foreach ( mee_lang_import_meta_nostri() as $chiave ) {
					if ( delete_term_meta( $term_id, (string) $chiave ) ) {
						$tolto = true;
					}
				}
				if ( $tolto ) {
					$fuori['puliti']++;
				}
			}
		}

		/* Il lavoro e' annullato: si toglie l'avanzo (la registrazione e la
		   mappa delle lingue), se no resta li' per sempre. */
		unset( $registrazioni[ $id ] );
		update_option( 'mee_lang_import_toccati', $registrazioni );

		$lavori = mee_lang_import_leggi();
		unset( $lavori[ $id ] );
		mee_lang_import_scrivi( $lavori );

		/* [3/11/2026] Vanno via anche i vecchi indirizzi nati da QUESTO import: se si
		   annulla, il sito torna com'era, senza 301 lasciati in giro. */
		if ( function_exists( 'mee_lang_redirect_dimentica_import' ) ) {
			mee_lang_redirect_dimentica_import( $id );
		}

		$lingue = mee_lang_import_lingue_leggi();
		unset( $lingue[ $id ] );
		update_option( 'mee_lang_import_lingue', $lingue );

		delete_option( 'mee_lang_import_avviso_lingua' );

		/* Il vecchio plugin spento a fine import si riaccende, SEMPRE: l'annulla
		   riporta il sito com'era. Se il bottone punta a un lavoro diverso da
		   quello che ha spento il plugin, si riaccende comunque tutto e si pulisce. */
		$spenti = (array) get_option( 'mee_lang_import_fonte_spenta', array() );
		$da_riaccendere = array();
		if ( isset( $spenti[ $id ] ) ) {
			$da_riaccendere = (array) $spenti[ $id ];
			unset( $spenti[ $id ] );
		} elseif ( array() !== $spenti ) {
			foreach ( $spenti as $chiave => $plugin ) {
				$da_riaccendere = array_merge( $da_riaccendere, (array) $plugin );
			}
			$spenti = array();
		}
		if ( array() !== $da_riaccendere ) {
			if ( ! function_exists( 'activate_plugin' ) && defined( 'ABSPATH' ) && file_exists( ABSPATH . 'wp-admin/includes/plugin.php' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			if ( function_exists( 'activate_plugin' ) ) {
				foreach ( array_unique( $da_riaccendere ) as $plugin_spento ) {
					activate_plugin( (string) $plugin_spento, '', false, true );
				}
			}
		}
		update_option( 'mee_lang_import_fonte_spenta', $spenti, false );
		/* Annullato: la fonte non e' piu' importata (si ripropone l'anteprima). Come sopra, si
		   pulisce tutto anche se il bottone punta a un altro lavoro. */
		delete_option( 'mee_lang_import_fatto' );
		delete_option( 'mee_lang_import_lascia_acceso' );
		/* Il selettore acceso dall'import si toglie: com'era prima. */
		if ( (string) get_option( 'mee_lang_import_selettore_acceso', '' ) === (string) $id ) {
			delete_option( 'mee_lang_selettore_nel_menu' );
			delete_option( 'mee_lang_import_selettore_acceso' );
		}
		/* La pagina iniziale cambiata dall'import torna quella di prima. */
		$cambiate = (array) get_option( 'mee_lang_import_home_cambiata', array() );
		if ( isset( $cambiate[ $id ] ) ) {
			foreach ( (array) $cambiate[ $id ] as $opzione => $valore ) {
				update_option( $opzione, (int) $valore );
			}
			unset( $cambiate[ $id ] );
			update_option( 'mee_lang_import_home_cambiata', $cambiate, false );
		}

		/* Le pagine tradotte create dall'import (fase «copie») vanno nel cestino: si recuperano. */
		$creati = (array) get_option( 'mee_lang_import_copie_create', array() );
		if ( isset( $creati[ $id ] ) && function_exists( 'wp_trash_post' ) ) {
			foreach ( (array) $creati[ $id ] as $copia_creata ) {
				/* Anche l'impronta (relazioni.php) va via: recuperata dal cestino, la copia non porta avanzi. */
				delete_post_meta( (int) $copia_creata, 'mee_lang_impronta' );
				wp_trash_post( (int) $copia_creata );
			}
		}
		unset( $creati[ $id ] );
		update_option( 'mee_lang_import_copie_create', $creati, false );

		/* Se la lingua di traduzione l'ha impostata questo import, l'annulla la toglie; se c'era prima, resta. */
		$lingue_prima = (array) get_option( 'mee_lang_import_lingue_prima', array() );
		if ( array_key_exists( $id, $lingue_prima ) && '' === (string) $lingue_prima[ $id ] ) {
			$dopo_tutte = (array) get_option( 'mee_lang_import_lingue_dopo', array() );
			$dopo       = isset( $dopo_tutte[ $id ] ) ? (string) $dopo_tutte[ $id ] : '';
			if ( '' !== $dopo && mee_lang_lingua_traduzione() === $dopo ) {
				delete_option( 'mee_lang_lingua_traduzione' );
			}
		}
		unset( $lingue_prima[ $id ] );
		update_option( 'mee_lang_import_lingue_prima', $lingue_prima, false );
		$dopo_tutte = (array) get_option( 'mee_lang_import_lingue_dopo', array() );
		unset( $dopo_tutte[ $id ] );
		update_option( 'mee_lang_import_lingue_dopo', $dopo_tutte, false );

		return $fuori;
	}
}

/**
 * Toglie i lavori FINITI piu' vecchi di un giorno **e** la registrazione degli
 * ID dell'annulla vecchia di un giorno.
 *
 * Un lavoro in corso, o fermato a mano, resta: e' una cosa che il cliente sta
 * facendo o ha deciso lui, non un avanzo. Si chiama quando si apre il pannello,
 * cosi' l'option non cresce per sempre.
 *
 * @return int Quanti lavori ha tolto.
 */
if ( ! function_exists( 'mee_lang_import_pulisci' ) ) {
	function mee_lang_import_pulisci() {
		$lavori = mee_lang_import_leggi();
		$limite = time() - DAY_IN_SECONDS;
		$tolti  = 0;

		foreach ( $lavori as $chiave => $lavoro ) {
			$lavoro = mee_lang_import_normalizza( $lavoro );
			if ( 'finito' !== $lavoro['stato'] ) {
				continue;
			}
			if ( $lavoro['creato'] > 0 && $lavoro['creato'] >= $limite ) {
				continue;
			}
			unset( $lavori[ $chiave ] );
			$tolti++;
		}

		if ( $tolti > 0 ) {
			mee_lang_import_scrivi( $lavori );
		}

		$toccati = mee_lang_import_toccati_leggi();
		$puliti  = 0;
		foreach ( $toccati as $chiave => $registrazione ) {
			$quando = isset( $registrazione['quando'] ) ? (int) $registrazione['quando'] : 0;
			if ( $quando > 0 && $quando < $limite ) {
				unset( $toccati[ $chiave ] );
				$puliti++;
				continue;
			}
			/* Registrazione senza data e senza lavoro: e' un avanzo. */
			if ( $quando <= 0 && ! isset( $lavori[ $chiave ] ) ) {
				unset( $toccati[ $chiave ] );
				$puliti++;
			}
		}

		if ( $puliti > 0 ) {
			update_option( 'mee_lang_import_toccati', $toccati );
		}

		return $tolti;
	}
}
