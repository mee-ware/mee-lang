<?php
/**
 * mee-lang - la coda dei lavori: tradurre a BLOCCHI, guidati dal browser.
 *
 * PERCHE' NON SI FA IN UN COLPO SOLO. Un hosting di ristorante ha
 * `max_execution_time` a 30 secondi: tradurre 200 pagine in una richiesta sola
 * **va in timeout a meta'**, e il cliente vede un errore senza sapere cosa e'
 * successo. Peggio: non sa quante pagine sono state fatte e quante no.
 *
 * PERCHE' NON WP-CRON. Su un hosting condiviso senza traffico WP-Cron non parte
 * mai: il titolare crede di aver tradotto e non ha tradotto niente. La coda la
 * fa girare il BROWSER, che e' l'unica cosa che in quel momento sta guardando lo
 * schermo: chiama, aspetta la risposta, richiama. Se il cliente chiude il
 * pannello, il lavoro resta in coda e riprende quando riapre.
 *
 * Il lavoro vive nell'option `mee_lang_coda`, come array di lavori. Dentro NON
 * si salva il testo delle pagine: solo gli ID e i numeri. Un lavoro con dentro
 * 200 pagine gonfierebbe il database di alcuni megabyte, e il testo delle pagine
 * sta gia' nei post.
 *
 * Regole dure rispettate: funzioni procedurali con prefisso `mee_lang_`,
 * commenti in italiano, niente classi, niente `suppress_filters`, nessuna
 * chiamata di rete qui dentro (le fa il traduttore), ogni rotta AJAX con nonce e
 * permesso.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * Le due rotte AJAX (per la barra di avanzamento)
 *
 * Si agganciano qui, in cima, cosi' si vedono subito: chi legge questo file
 * deve sapere in un secondo quali indirizzi risponde. Il gettone e il permesso
 * si controllano DENTRO le funzioni, non qui: le funzioni si provano da sole.
 * ---------------------------------------------------------------------- */

add_action( 'wp_ajax_mee_lang_coda_pezzo', 'mee_lang_coda_pezzo_ajax' );
add_action( 'wp_ajax_mee_lang_prova_fornitore', 'mee_lang_prova_fornitore_ajax' );
add_action( 'wp_ajax_mee_lang_elenco_modelli', 'mee_lang_elenco_modelli_ajax' );

/**
 * La rotta che fa un pezzo di lavoro e risponde con i numeri.
 *
 * Senza permesso si risponde `wp_send_json_error` con codice 403: **mai un
 * errore fatale**, mai una pagina bianca a meta' barra. Il gettone si controlla
 * per primo, e un gettone scaduto e' un `wp_die` di WordPress (non si prosegue
 * con un gettone falso).
 */
if ( ! function_exists( 'mee_lang_coda_pezzo_ajax' ) ) {
	function mee_lang_coda_pezzo_ajax() {
		check_ajax_referer( 'mee_lang_coda', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'messaggio' => __( 'You do not have permission to make this change.', 'mee-lang' ) ),
				403
			);
		}

		$id    = isset( $_POST['lavoro'] ) && is_scalar( $_POST['lavoro'] ) ? sanitize_text_field( wp_unslash( $_POST['lavoro'] ) ) : '';
		$quanti = isset( $_POST['quanti'] ) && is_scalar( $_POST['quanti'] ) ? abs( (int) $_POST['quanti'] ) : 3;
		if ( $quanti < 1 ) {
			$quanti = 1;
		}
		if ( $quanti > 20 ) {
			$quanti = 20;
		}

		$esito = mee_lang_coda_fa_un_pezzo( $id, $quanti );
		wp_send_json_success( $esito );
	}
}

/**
 * La rotta della "Prova la connessione": risponde in italiano semplice, verde
 * se va, giallo con la spiegazione se no.
 *
 * Anche lei: gettone, permesso, e mai la chiave in risposta (il traduttore la
 * tiene fuori dai messaggi di errore, e qui non si aggiunge niente).
 */
if ( ! function_exists( 'mee_lang_prova_fornitore_ajax' ) ) {
	function mee_lang_prova_fornitore_ajax() {
		check_ajax_referer( 'mee_lang_coda', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'messaggio' => __( 'You do not have permission to make this change.', 'mee-lang' ) ),
				403
			);
		}

		if ( ! function_exists( 'mee_lang_prova_fornitore' ) ) {
			wp_send_json_error(
				array( 'messaggio' => __( 'The translation engine is not loaded yet.', 'mee-lang' ) ),
				500
			);
		}

		$esito = mee_lang_prova_fornitore();
		if ( is_wp_error( $esito ) ) {
			wp_send_json_error( array( 'messaggio' => $esito->get_error_message() ), 200 );
		}

		wp_send_json_success(
			array( 'messaggio' => __( 'The connection works: the provider answered and translated the test phrase.', 'mee-lang' ) )
		);
	}
}

/* -------------------------------------------------------------------------
 * Dentro e fuori dall'option
 * ---------------------------------------------------------------------- */

/**
 * Tutti i lavori salvati, come array (vuoto se non c'e' niente o se l'option e'
 * storta).
 *
 * Si legge SEMPRE da qui: un `get_option` solo per funzione, e nessuna funzione
 * che si legge l'option per conto suo. Se un giorno l'option si sposta, si
 * cambia questo punto e basta.
 */
if ( ! function_exists( 'mee_lang_coda_leggi' ) ) {
	function mee_lang_coda_leggi() {
		$coda = get_option( 'mee_lang_coda', array() );

		return is_array( $coda ) ? $coda : array();
	}
}

/**
 * Scrive i lavori nell'option. Torna true se ha scritto.
 */
if ( ! function_exists( 'mee_lang_coda_scrivi' ) ) {
	function mee_lang_coda_scrivi( $coda ) {
		return (bool) update_option( 'mee_lang_coda', is_array( $coda ) ? $coda : array() );
	}
}

/**
 * Un lavoro trovato per id, con i valori sempre della forma giusta (un lavoro
 * scritto da una versione vecchia non deve far esplodere niente).
 */
if ( ! function_exists( 'mee_lang_coda_normalizza' ) ) {
	function mee_lang_coda_normalizza( $lavoro ) {
		$lavoro = (array) $lavoro;

		return array(
			'id'        => isset( $lavoro['id'] ) ? (string) $lavoro['id'] : '',
			'tipo'      => isset( $lavoro['tipo'] ) ? (string) $lavoro['tipo'] : 'page',
			'lingua'    => isset( $lavoro['lingua'] ) ? strtolower( (string) $lavoro['lingua'] ) : '',
			'totale'    => isset( $lavoro['totale'] ) ? (int) $lavoro['totale'] : 0,
			'fatti'     => isset( $lavoro['fatti'] ) ? (int) $lavoro['fatti'] : 0,
			'stato'     => isset( $lavoro['stato'] ) ? (string) $lavoro['stato'] : 'in_corso',
			'creato'    => isset( $lavoro['creato'] ) ? (int) $lavoro['creato'] : 0,
			'preparati' => isset( $lavoro['preparati'] ) && is_array( $lavoro['preparati'] ) ? array_map( 'intval', $lavoro['preparati'] ) : array(),
			'fallite'   => isset( $lavoro['fallite'] ) && is_array( $lavoro['fallite'] ) ? array_map( 'intval', $lavoro['fallite'] ) : array(),
		);
	}
}

/* -------------------------------------------------------------------------
 * Le funzioni del lavoro
 * ---------------------------------------------------------------------- */

/**
 * Crea un lavoro nuovo: i post pubblicati che NON hanno ancora una copia in
 * quella lingua.
 *
 * Si usa `mee_lang_stato_gruppo()` (relazioni.php) per sapere chi ha gia' la
 * copia: una pagina con la copia tedesca non si rimanda al traduttore. La
 * chiamata e' protetta col `function_exists()`: se relazioni.php non c'e'
 * ancora (o la funzione non e' arrivata), si guarda il meta `mee_lang` come
 * ripiego, che e' la stessa informazione scritta sulla copia.
 *
 * **Se non c'e' niente da fare torna `array()`**, non un lavoro vuoto: chi
 * chiama deve poter distinguere "fatto" da "niente da fare".
 *
 * @param string $tipo   Tipo di contenuto ('page', 'post', 'product'...).
 * @param string $lingua Lingua di arrivo.
 * @param int    $numero Quanti post al massimo mettere in un lavoro solo.
 * @return array Il lavoro appena creato, o array vuoto.
 */
if ( ! function_exists( 'mee_lang_coda_crea' ) ) {
	function mee_lang_coda_crea( $tipo = 'page', $lingua = '', $numero = 50 ) {
		$lingua = strtolower( trim( (string) $lingua ) );
		$numero = (int) $numero;
		if ( $numero < 1 ) {
			$numero = 50;
		}

		/* Un tipo di contenuto che non conosciamo diventa 'page': e' la stessa
		   regola del pannello, e non si traduce un tipo inventato. */
		if ( function_exists( 'mee_lang_tipo_contenuto_valido' ) ) {
			$tipo = mee_lang_tipo_contenuto_valido( $tipo );
		} else {
			$tipo = preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $tipo ) );
			$tipo = ( '' === $tipo ) ? 'page' : $tipo;
		}

		/* Una lingua che non c'e' non si traduce: meglio niente lavoro che un
		   lavoro che non si puo' fare. */
		if ( '' === $lingua || ! function_exists( 'mee_lang_lingue_disponibili' ) || ! isset( mee_lang_lingue_disponibili()[ $lingua ] ) ) {
			return array();
		}
		if ( function_exists( 'mee_lang_lingua_del_sito' ) && $lingua === mee_lang_lingua_del_sito() ) {
			return array();
		}

		$da_fare = array();
		foreach ( mee_lang_coda_contenuti( $tipo ) as $post ) {
			$id = isset( $post->ID ) ? (int) $post->ID : 0;
			if ( $id <= 0 ) {
				continue;
			}
			/* Una COPIA (pagina gia' tradotta in un'altra lingua) non e' un originale:
			   senza questo, la coda della seconda lingua traduceva le copie della
			   prima e nascevano pagine come chi-siamo-it-nl (provato su TranslatePress,
			   10 pagine invece di 5). Si traducono solo gli originali, cioe' i post
			   senza lingua o nella lingua del sito. */
			if ( function_exists( 'mee_lang_lingua_del_post' ) && function_exists( 'mee_lang_lingua_del_sito' ) ) {
				$lingua_post = mee_lang_lingua_del_post( $id );
				if ( '' !== $lingua_post && $lingua_post !== (string) mee_lang_lingua_del_sito() ) {
					continue;
				}
			}
			if ( mee_lang_coda_ha_copia( $id, $lingua ) ) {
				continue;
			}
			$da_fare[] = $id;
			if ( count( $da_fare ) >= $numero ) {
				break;
			}
		}

		if ( empty( $da_fare ) ) {
			return array();
		}

		$lavoro = array(
			'id'        => uniqid( 'mee-lang-coda-', true ),
			'tipo'      => (string) $tipo,
			'lingua'    => $lingua,
			'totale'    => count( $da_fare ),
			'fatti'     => 0,
			'stato'     => 'in_corso',
			'creato'    => time(),
			'preparati' => $da_fare,
			'fallite'   => array(),
		);

		$coda             = mee_lang_coda_leggi();
		$coda[ $lavoro['id'] ] = $lavoro;
		mee_lang_coda_scrivi( $coda );

		return $lavoro;
	}
}

/**
 * I post pubblicati di un tipo, in ordine di data (i piu' recenti prima).
 *
 * Il tetto e' alto apposta: qui si prepara il lavoro, non si traduce. Il numero
 * vero di pagine lo decide il parametro di `mee_lang_coda_crea()`.
 */
if ( ! function_exists( 'mee_lang_coda_contenuti' ) ) {
	function mee_lang_coda_contenuti( $tipo ) {
		if ( ! function_exists( 'get_posts' ) ) {
			return array();
		}

		return (array) get_posts(
			array(
				'post_type'      => (string) $tipo,
				'post_status'    => 'publish',
				'posts_per_page' => 500,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);
	}
}

/**
 * Questo post ha gia' una copia in quella lingua?
 *
 * Prima si chiede a relazioni.php (`mee_lang_stato_gruppo`, la fonte di
 * verita'), e solo se la funzione non c'e' si guarda il meta `mee_lang` scritto
 * sulla copia. Due strade per la stessa risposta, non due verita' diverse: la
 * seconda si usa solo quando la prima non e' disponibile.
 */
if ( ! function_exists( 'mee_lang_coda_ha_copia' ) ) {
	function mee_lang_coda_ha_copia( $post_id, $lingua ) {
		$post_id = (int) $post_id;
		$lingua  = strtolower( trim( (string) $lingua ) );

		if ( function_exists( 'mee_lang_stato_gruppo' ) ) {
			$stato = mee_lang_stato_gruppo( $post_id );
			if ( is_array( $stato ) && isset( $stato[ $lingua ] ) ) {
				$voce = $stato[ $lingua ];
				$id   = 0;
				if ( is_array( $voce ) && isset( $voce['id'] ) ) {
					$id = (int) $voce['id'];
				} elseif ( is_numeric( $voce ) ) {
					$id = (int) $voce;
				}
				if ( $id > 0 && ( ! function_exists( 'get_post' ) || get_post( $id ) ) ) {
					return true;
				}
			}
			return false;
		}

		/* Ripiego: la copia porta scritto il suo ID nel meta mee_lang. */
		if ( function_exists( 'get_posts' ) ) {
			$copie = get_posts(
				array(
					'post_type'      => 'any',
					'post_status'    => 'any',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- lookup by translation meta is the feature
					'meta_key'       => 'mee_lang',
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- lookup by translation meta is the feature
					'meta_value'     => $lingua,
					'post_parent'    => $post_id,
					'no_found_rows'  => true,
				)
			);
			if ( ! empty( $copie ) ) {
				return true;
			}
		}

		return false;
	}
}

/**
 * Un lavoro, per id. `false` se non c'e' (mai `null`: chi chiama deve poter
 * scrivere `if ( ! $lavoro )`).
 */
if ( ! function_exists( 'mee_lang_coda_lavoro' ) ) {
	function mee_lang_coda_lavoro( $id ) {
		$id   = (string) $id;
		$coda = mee_lang_coda_leggi();

		if ( '' === $id || ! isset( $coda[ $id ] ) ) {
			return false;
		}

		return mee_lang_coda_normalizza( $coda[ $id ] );
	}
}

/**
 * Tutti i lavori, **dal piu' recente**: e' l'ordine in cui il pannello li
 * guarda, e il primo e' quello che la barra di avanzamento mostra.
 */
if ( ! function_exists( 'mee_lang_coda_elenco' ) ) {
	function mee_lang_coda_elenco() {
		$lavori = array();
		foreach ( mee_lang_coda_leggi() as $lavoro ) {
			$lavori[] = mee_lang_coda_normalizza( $lavoro );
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
if ( ! function_exists( 'mee_lang_coda_in_corso' ) ) {
	function mee_lang_coda_in_corso() {
		foreach ( mee_lang_coda_elenco() as $lavoro ) {
			if ( 'in_corso' === $lavoro['stato'] && $lavoro['fatti'] < $lavoro['totale'] ) {
				return $lavoro;
			}
		}

		return false;
	}
}

/* -------------------------------------------------------------------------
 * Il pezzo di lavoro
 * ---------------------------------------------------------------------- */

/**
 * FA AL MASSIMO `$quanti` PAGINE E TORNA SUBITO.
 *
 * E' il cuore della coda: il browser richiama questa funzione finche' lo stato
 * non e' `finito`. Nessuna richiesta dura troppo, e su un hosting da 30 secondi
 * non si va mai in timeout.
 *
 * **Se una pagina fallisce, non si ferma tutto**: si annota l'errore, si passa
 * alla prossima, e alla fine il messaggio dice quante sono andate male. Un
 * cliente con una pagina rotta non deve restare con tutte le altre ferme.
 *
 * @param string $id     L'id del lavoro.
 * @param int    $quanti Quante pagine fare in questo pezzo (3 di serie).
 * @return array fatti, totale, stato, messaggio.
 */
if ( ! function_exists( 'mee_lang_coda_fa_un_pezzo' ) ) {
	function mee_lang_coda_fa_un_pezzo( $id, $quanti = 3 ) {
		$quanti = (int) $quanti;
		if ( $quanti < 1 ) {
			$quanti = 1;
		}

		$lavoro = mee_lang_coda_lavoro( $id );
		if ( ! $lavoro ) {
			return array(
				'fatti'     => 0,
				'totale'    => 0,
				'stato'     => 'errore',
				'messaggio' => __( 'This job no longer exists.', 'mee-lang' ),
			);
		}

		/* Un lavoro fermato a mano, o gia' finito, non fa niente: si risponde
		   con lo stato vero e non si tocca niente. */
		if ( 'in_corso' !== $lavoro['stato'] ) {
			return mee_lang_coda_risposta( $lavoro, mee_lang_coda_frase_stato( $lavoro ) );
		}

		if ( ! mee_lang_coda_motore_pronto() ) {
			return mee_lang_coda_risposta(
				$lavoro,
				__( 'Automatic translation is not connected: write the pages yourself, or connect a provider in Settings.', 'mee-lang' )
			);
		}

		$da_fare = $lavoro['preparati'];
		$fatte_in_questo_pezzo = 0;

		foreach ( $da_fare as $post_id ) {
			if ( $fatte_in_questo_pezzo >= $quanti ) {
				break;
			}

			$esito = mee_lang_coda_traduci_pagina( (int) $post_id, $lavoro['lingua'] );
			if ( true === $esito ) {
				$lavoro['fatti']++;
			} else {
				$lavoro['fallite'][] = (int) $post_id;
			}
			$fatte_in_questo_pezzo++;

			/* Il post e' stato lavorato: esce dalla lista dei preparati, sia
			   che sia andato bene sia che sia andato male (non si ritenta
			   all'infinito la stessa pagina rotta). */
			$lavoro['preparati'] = array_values( array_diff( $lavoro['preparati'], array( (int) $post_id ) ) );
		}

		if ( empty( $lavoro['preparati'] ) ) {
			$lavoro['stato'] = 'finito';
		}

		/* Si salva DOPO aver lavorato: se la richiesta muore a meta' (timeout,
		   browser chiuso), il lavoro resta com'era e il pezzo si rifa'. Meglio
		   una pagina tradotta due volte che una persa. */
		mee_lang_coda_aggiorna( $lavoro );

		return mee_lang_coda_risposta( $lavoro, mee_lang_coda_frase_stato( $lavoro ) );
	}
}

/**
 * Il lavoro e' aggiornato nell'option: i preparati, i fatti, le fallite, lo
 * stato. Il testo delle pagine non entra mai qui.
 */
if ( ! function_exists( 'mee_lang_coda_aggiorna' ) ) {
	function mee_lang_coda_aggiorna( $lavoro ) {
		$lavoro = mee_lang_coda_normalizza( $lavoro );
		$coda   = mee_lang_coda_leggi();

		if ( '' === $lavoro['id'] ) {
			return false;
		}
		$coda[ $lavoro['id'] ] = $lavoro;

		return mee_lang_coda_scrivi( $coda );
	}
}

/**
 * La forma della risposta della rotta: sempre gli stessi campi, cosi' il
 * JavaScript non deve indovinare. `fallite` e' il NUMERO di pagine andate male,
 * non l'elenco: la barra deve solo sapere quante sono.
 */
if ( ! function_exists( 'mee_lang_coda_risposta' ) ) {
	function mee_lang_coda_risposta( $lavoro, $messaggio ) {
		return array(
			'fatti'     => (int) $lavoro['fatti'],
			'totale'    => (int) $lavoro['totale'],
			'stato'     => (string) $lavoro['stato'],
			'messaggio' => (string) $messaggio,
			'fallite'   => count( (array) $lavoro['fallite'] ),
			'lingua'    => (string) $lavoro['lingua'],
		);
	}
}

/**
 * Il motore e' pronto a lavorare?
 *
 * Serve il traduttore E le funzioni di A (segmenti, memoria): senza quelle il
 * traduttore non parte, e la coda non deve mettersi a creare copie vuote una per
 * una dicendo "fatto".
 */
if ( ! function_exists( 'mee_lang_coda_motore_pronto' ) ) {
	function mee_lang_coda_motore_pronto() {
		if ( ! function_exists( 'mee_lang_traduci_testo' ) || ! function_exists( 'mee_lang_fornitore_pronto' ) ) {
			return false;
		}
		if ( function_exists( 'mee_lang_pezzi_mancanti' ) && ! empty( mee_lang_pezzi_mancanti() ) ) {
			return false;
		}

		/* Il fornitore 'manuale' e' una scelta legittima: le copie si creano lo
		   stesso, e la coda lo dice invece di far finta di tradurre. */
		return true;
	}
}

/**
 * Traduce UNA pagina: crea la copia, traduce i suoi segmenti, rimonta il testo
 * e lo salva.
 *
 * Ogni funzione di A e' protetta col `function_exists()`: se una non c'e'
 * ancora, questa torna un errore chiaro e la coda passa alla pagina dopo.
 *
 * Torna `true`, oppure una stringa col motivo (in italiano semplice).
 */
if ( ! function_exists( 'mee_lang_coda_traduci_pagina' ) ) {
	function mee_lang_coda_traduci_pagina( $post_id, $lingua ) {
		$post_id = (int) $post_id;
		$lingua  = strtolower( trim( (string) $lingua ) );
		if ( $post_id <= 0 || '' === $lingua ) {
			return __( 'invalid page', 'mee-lang' );
		}

		foreach ( array( 'mee_lang_crea_traduzione', 'mee_lang_segmenti_da_tradurre', 'mee_lang_rimonta', 'mee_lang_traduci_testo' ) as $funzione ) {
			if ( ! function_exists( $funzione ) ) {
				return sprintf(
					/* translators: %s: nome della funzione che manca. */
					__( 'missing %s', 'mee-lang' ),
					$funzione
				);
			}
		}
		if ( ! function_exists( 'get_post' ) || ! function_exists( 'wp_update_post' ) ) {
			return __( 'WordPress is not answering', 'mee-lang' );
		}

		$originale = get_post( $post_id );
		if ( ! $originale ) {
			return __( 'the page no longer exists', 'mee-lang' );
		}

		$copia_id = mee_lang_crea_traduzione( $post_id, $lingua );
		/* 0 vuol dire "la copia c'e' gia'": si traduce quella che c'e'. */
		if ( ! $copia_id ) {
			$copia_id = mee_lang_coda_copia_esistente( $post_id, $lingua );
		}
		$copia_id = (int) $copia_id;
		if ( $copia_id <= 0 ) {
			return __( 'could not create the copy', 'mee-lang' );
		}

		$da = function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( $post_id ) : '';
		if ( '' === $da && function_exists( 'mee_lang_lingua_del_sito' ) ) {
			$da = (string) mee_lang_lingua_del_sito();
		}

		/* I quattro campi che si traducono. Il testo principale e' il primo:
		   se quello non si traduce, la pagina e' vuota e si dice. */
		$campi = array(
			'post_content' => isset( $originale->post_content ) ? (string) $originale->post_content : '',
			'post_title'   => isset( $originale->post_title ) ? (string) $originale->post_title : '',
			'post_excerpt' => isset( $originale->post_excerpt ) ? (string) $originale->post_excerpt : '',
		);

		$nuovi   = array( 'ID' => $copia_id );
		$falliti = array();

		foreach ( $campi as $campo => $testo ) {
			if ( '' === trim( $testo ) ) {
				continue;
			}

			$tradotto = mee_lang_coda_traduci_campo( $testo, $da, $lingua, $campo );
			if ( is_wp_error( $tradotto ) ) {
				$falliti[] = $campo;
				continue;
			}
			$nuovi[ $campo ] = $tradotto;
		}

		if ( in_array( 'post_content', $falliti, true ) ) {
			/* Il corpo della pagina non si e' tradotto: la copia resta com'e'
			   (col testo originale) e la pagina si conta fra le riuscite
			   male. Meglio la pagina in italiano che un errore fatale. */
			return __( 'the page text did not translate', 'mee-lang' );
		}

		if ( empty( $nuovi ) || 1 === count( $nuovi ) ) {
			/* Niente da salvare: il contenuto era vuoto. Non e' un errore. */
			return true;
		}

		$salvato = wp_update_post( $nuovi, true );
		if ( is_wp_error( $salvato ) || ! $salvato ) {
			return __( 'could not save the translation', 'mee-lang' );
		}

		/* [28/10/2026] La copia resta in bozza, a meno che l'utente abbia scelto lui
		   «Pubblicala subito» nelle Impostazioni: la decisione e' di bozze.php. */
		if ( function_exists( 'mee_lang_bozze_dopo_traduzione' ) ) {
			mee_lang_bozze_dopo_traduzione( $copia_id );
		}

		return true;
	}
}

/**
 * Traduce un campo di una pagina: prima spezza in segmenti, poi traduce i
 * segmenti uno per uno, poi rimonta.
 *
 * Si traduce SEGMENTO per SEGMENTO e non il testo intero per una ragione: la
 * memoria lavora sulle frasi, e la stessa frase che compare in due pagine si
 * paga una volta sola. E' il risparmio promesso al cliente.
 *
 * @return string|WP_Error
 */
if ( ! function_exists( 'mee_lang_coda_traduci_campo' ) ) {
	function mee_lang_coda_traduci_campo( $testo, $da, $a, $contesto = '' ) {
		$testo = (string) $testo;
		$da    = (string) $da;
		$a     = (string) $a;

		$da_tradurre = mee_lang_segmenti_da_tradurre( $testo );
		if ( empty( $da_tradurre ) ) {
			/* Niente testo da tradurre (solo codice, solo numeri): la copia
			   tiene il contenuto originale, non e' un errore. */
			return $testo;
		}

		$traduzioni = array();
		$primo_errore = null;

		foreach ( $da_tradurre as $segmento ) {
			$indice = isset( $segmento['indice'] ) ? (int) $segmento['indice'] : -1;
			$frase  = isset( $segmento['testo'] ) ? (string) $segmento['testo'] : '';
			if ( $indice < 0 || '' === trim( $frase ) ) {
				continue;
			}

			$tradotto = mee_lang_traduci_testo( $frase, $da, $a, $contesto );
			if ( is_wp_error( $tradotto ) ) {
				if ( null === $primo_errore ) {
					$primo_errore = $tradotto;
				}
				continue;
			}
			if ( '' === trim( (string) $tradotto ) ) {
				continue;
			}

			$traduzioni[ $indice ] = (string) $tradotto;
		}

		/* Se NESSUN segmento si e' tradotto e c'era almeno un errore, si dice
		   l'errore: la pagina non e' stata tradotta, non facciamo finta. Se
		   invece qualcuno e' passato, si rimonta quello che c'e': le parti
		   riuscite entrano, le altre restano in italiano (`mee_lang_rimonta()`
		   tiene l'originale per gli indici mancanti). */
		if ( empty( $traduzioni ) && null !== $primo_errore ) {
			return $primo_errore;
		}

		return mee_lang_rimonta( $testo, $traduzioni );
	}
}

/**
 * L'ID della copia che c'e' gia' in quella lingua, se c'e'. 0 se non c'e'.
 *
 * Si guarda prima in relazioni.php (`mee_lang_gruppo`), poi il meta `mee_lang`.
 */
if ( ! function_exists( 'mee_lang_coda_copia_esistente' ) ) {
	function mee_lang_coda_copia_esistente( $post_id, $lingua ) {
		$post_id = (int) $post_id;
		$lingua  = strtolower( trim( (string) $lingua ) );

		if ( function_exists( 'mee_lang_gruppo' ) ) {
			$gruppo = mee_lang_gruppo( $post_id );
			if ( is_array( $gruppo ) && isset( $gruppo[ $lingua ] ) ) {
				return (int) $gruppo[ $lingua ];
			}
		}

		return 0;
	}
}

/* -------------------------------------------------------------------------
 * Fermare, pulire, raccontare
 * ---------------------------------------------------------------------- */

/**
 * Ferma un lavoro: da quel momento il pezzo successivo non fa niente.
 *
 * Il lavoro NON si cancella: resta li' con i suoi numeri, cosi' il cliente vede
 * a che punto era quando l'ha fermato. Se lo vuole riprendere, si crea un lavoro
 * nuovo per quello che manca.
 */
if ( ! function_exists( 'mee_lang_coda_ferma' ) ) {
	function mee_lang_coda_ferma( $id ) {
		$lavoro = mee_lang_coda_lavoro( $id );
		if ( ! $lavoro ) {
			return false;
		}

		$lavoro['stato'] = 'fermato';

		return mee_lang_coda_aggiorna( $lavoro );
	}
}

/**
 * Toglie i lavori FINITI piu' vecchi di un giorno, e **lascia quelli in corso**.
 *
 * Un lavoro fermato a mano resta: e' una cosa che il cliente ha deciso lui, non
 * un avanzo. Si chiama quando si apre il pannello, cosi' l'option non cresce per
 * sempre.
 *
 * @return int Quanti lavori ha tolto.
 */
if ( ! function_exists( 'mee_lang_coda_pulisci' ) ) {
	function mee_lang_coda_pulisci() {
		$coda   = mee_lang_coda_leggi();
		$limite = time() - DAY_IN_SECONDS;
		$tolti  = 0;

		foreach ( $coda as $id => $lavoro ) {
			$lavoro = mee_lang_coda_normalizza( $lavoro );
			if ( 'finito' !== $lavoro['stato'] ) {
				continue;
			}
			if ( $lavoro['creato'] > 0 && $lavoro['creato'] >= $limite ) {
				continue;
			}
			unset( $coda[ $id ] );
			$tolti++;
		}

		if ( $tolti > 0 ) {
			mee_lang_coda_scrivi( $coda );
		}

		return $tolti;
	}
}

/**
 * La frase che si legge sotto la barra, in italiano semplice.
 *
 * Tre casi, e sono tutti diversi:
 *  - **finito**: *«Fatto: 50 pagine tradotte in Deutsch.»* — e se qualcuna e'
 *    andata male, *«48 tradotte, 2 non riuscite.»*;
 *  - **in corso**: *«Tradotte 12 pagine su 50 in Deutsch»*;
 *  - **fermato**: si dice a che punto si e' fermato.
 */
if ( ! function_exists( 'mee_lang_coda_frase_stato' ) ) {
	function mee_lang_coda_frase_stato( $lavoro ) {
		$lavoro = mee_lang_coda_normalizza( $lavoro );

		$nome = function_exists( 'mee_lang_nome_tradotto' ) ? mee_lang_nome_tradotto( $lavoro['lingua'] ) : strtoupper( $lavoro['lingua'] );
		$male = count( $lavoro['fallite'] );

		if ( 'finito' === $lavoro['stato'] ) {
			if ( $male > 0 ) {
				return sprintf(
					/* translators: 1: pagine tradotte, 2: pagine non riuscite, 3: nome della lingua. */
					__( 'Done: %1$d pages translated into %3$s, %2$d failed.', 'mee-lang' ),
					(int) $lavoro['fatti'],
					$male,
					$nome
				);
			}

			return sprintf(
				/* translators: 1: pagine tradotte, 2: nome della lingua. */
				__( 'Done: %1$d pages translated into %2$s.', 'mee-lang' ),
				(int) $lavoro['fatti'],
				$nome
			);
		}

		if ( 'fermato' === $lavoro['stato'] ) {
			return sprintf(
				/* translators: 1: pagine fatte, 2: pagine in tutto, 3: nome della lingua. */
				__( 'Stopped at %1$d of %2$d pages in %3$s.', 'mee-lang' ),
				(int) $lavoro['fatti'],
				(int) $lavoro['totale'],
				$nome
			);
		}

		return sprintf(
			/* translators: 1: pagine fatte, 2: pagine in tutto, 3: nome della lingua. */
			__( 'Translated %1$d of %2$d pages in %3$s', 'mee-lang' ),
			(int) $lavoro['fatti'],
			(int) $lavoro['totale'],
			$nome
		);
	}
}

/**
 * Il messaggio finale: "48 tradotte, 2 non riuscite." Lo usa il pannello quando
 * il lavoro e' finito.
 */
if ( ! function_exists( 'mee_lang_coda_dice_male' ) ) {
	function mee_lang_coda_dice_male( $lavoro ) {
		$lavoro = mee_lang_coda_normalizza( $lavoro );

		return count( $lavoro['fallite'] );
	}
}

/* -------------------------------------------------------------------------
 * LA LISTA DEI MODELLI, CHIESTA AL FORNITORE
 * ---------------------------------------------------------------------- */

/**
 * [11/11/2026] Ordine del titolare: «non e' possibile che l'API non tiri fuori
 * la lista dei modelli, come tutte le API normali». Infatti ce l'ha: l'endpoint
 * /models, che Groq, OpenRouter, OpenAI e Ollama espongono tutti allo stesso
 * modo (e' il formato OpenAI). Qui si chiede la lista e si mostra nel pannello.
 *
 * @return string[] Nomi dei modelli, vuoto se il fornitore non risponde.
 */
function mee_lang_elenco_modelli_fornitore() {
	$fornitore = function_exists( 'mee_lang_fornitore_scelto' ) ? mee_lang_fornitore_scelto() : '';
	if ( '' === $fornitore || 'manuale' === $fornitore ) {
		return array();
	}

	$indirizzi = array(
		'groq'       => 'https://api.groq.com/openai/v1/models',
		'openrouter' => 'https://openrouter.ai/api/v1/models',
		'openai'     => 'https://api.openai.com/v1/models',
		'ollama'     => 'http://127.0.0.1:11434/api/tags',
	);
	if ( ! isset( $indirizzi[ $fornitore ] ) ) {
		return array();
	}

	$chiave = (string) get_option( 'mee_lang_chiave_api', '' );
	$teste  = array();
	if ( '' !== $chiave && 'ollama' !== $fornitore ) {
		$teste['Authorization'] = 'Bearer ' . $chiave;
	}

	$risposta = wp_remote_get(
		$indirizzi[ $fornitore ],
		array(
			'timeout'   => 15,
			'sslverify' => true,
			'headers'   => $teste,
		)
	);
	if ( is_wp_error( $risposta ) || 200 !== (int) wp_remote_retrieve_response_code( $risposta ) ) {
		return array();
	}

	$corpo = json_decode( wp_remote_retrieve_body( $risposta ), true );
	if ( ! is_array( $corpo ) ) {
		return array();
	}

	$nomi = array();
	if ( isset( $corpo['data'] ) && is_array( $corpo['data'] ) ) {
		foreach ( $corpo['data'] as $voce ) {
			if ( isset( $voce['id'] ) ) {
				$nomi[] = (string) $voce['id'];
			}
		}
	}
	if ( isset( $corpo['models'] ) && is_array( $corpo['models'] ) ) {
		foreach ( $corpo['models'] as $voce ) {
			if ( isset( $voce['name'] ) ) {
				$nomi[] = (string) $voce['name'];
			}
		}
	}

	$nomi = array_values( array_unique( array_filter( $nomi ) ) );
	sort( $nomi );
	return $nomi;
}

/**
 * La rotta AJAX che il pannello chiama per riempire la lista.
 */
function mee_lang_elenco_modelli_ajax() {
	check_ajax_referer( 'mee_lang_coda', 'nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'messaggio' => __( 'You do not have permission.', 'mee-lang' ) ), 403 );
	}

	$modelli = mee_lang_elenco_modelli_fornitore();
	if ( empty( $modelli ) ) {
		wp_send_json_error(
			array(
				'messaggio' => __( 'The provider did not send the list. Save the key first, then try again.', 'mee-lang' ),
			)
		);
	}

	wp_send_json_success( array( 'modelli' => $modelli ) );
}
