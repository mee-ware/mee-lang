<?php
/**
 * mee-lang - I VECCHI INDIRIZZI portano ai nuovi, con un redirect 301.
 *
 * [5/11/2026] L'import non scrive piu' queste coppie: ogni copia tiene il suo slug. Restano i
 * redirect che il sito aveva gia' e quelli aggiunti a mano. Sotto, la storia.
 *
 * Il perche' (2/11/2026, caso vero di Breed Art Studios): con WPML era l'utente
 * ad avere gli indirizzi tradotti, per esempio /it/diegob-baglioni-jungle-in-the-city/.
 * mee-lang, per scelta, tiene lo slug dell'originale: /it/jungle-in-the-city/.
 * Chi arriva col vecchio link non deve trovare un 404 (un 404 e' una posizione
 * persa su Google), e Google chiede che un indirizzo cambiato resti raggiungibile
 * con un 301 permanente. Quindi durante l'import si salva la coppia
 * vecchio => nuovo e la si serve con un 301, finche' c'e'.
 *
 * Regole dure:
 * - niente tabelle nuove: la mappa vive in un'option (piccola, una riga per
 *   indirizzo), e la si puo' cancellare senza danni;
 * - si salvano PERCORSI ("/it/x/"), mai domini: il sito puo' cambiare indirizzo
 *   e i redirect devono continuare a funzionare;
 * - un vecchio indirizzo punta a UN nuovo indirizzo: se c'e' gia' una mappa
 *   diversa non si sovrascrive (la prima vince, e si dice di no);
 * - ogni voce ricorda da quale import viene, cosi' "Annulla l'import" la toglie
 *   insieme al resto;
 * - se il vecchio e il nuovo percorso sono uguali non si salva niente.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'MEE_LANG_REDIRECT_OPTION' ) ) {
	define( 'MEE_LANG_REDIRECT_OPTION', 'mee_lang_redirect' );
}
if ( ! defined( 'MEE_LANG_REDIRECT_IMPORT_OPTION' ) ) {
	define( 'MEE_LANG_REDIRECT_IMPORT_OPTION', 'mee_lang_redirect_import' );
}

/**
 * Un percorso pulito: "/it/pagina/" (barra davanti e in fondo, niente dominio,
 * niente stringa di ricerca, niente doppie barre). Se l'indirizzo e' vuoto
 * torna la stringa vuota.
 *
 * @param string $indirizzo Percorso o indirizzo intero.
 * @return string
 */
if ( ! function_exists( 'mee_lang_redirect_pulito' ) ) {
	function mee_lang_redirect_pulito( $indirizzo ) {
		$indirizzo = trim( (string) $indirizzo );
		if ( '' === $indirizzo ) {
			return '';
		}

		/* Se arriva un indirizzo intero si tiene solo il percorso. [3/11/2026] Solo
		   pero' se ha davvero uno schema: "//it//x" per parse_url e' un host che si
		   chiama "it", e il percorso diventava "//x" (difetto trovato dalla prova). */
		if ( preg_match( '#^[a-z][a-z0-9+.-]*://#i', $indirizzo ) ) {
			$pezzi = parse_url( $indirizzo ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- serve senza WordPress caricato (prove in PHP puro)
			if ( is_array( $pezzi ) && isset( $pezzi['path'] ) ) {
				$indirizzo = (string) $pezzi['path'];
			}
		}

		$indirizzo = preg_replace( '#/+#', '/', $indirizzo );
		$indirizzo = '/' . trim( (string) $indirizzo, '/' );

		return '' === $indirizzo || '/' === $indirizzo ? '/' : $indirizzo . '/';
	}
}

/**
 * La mappa: percorso vecchio => percorso nuovo.
 *
 * @return array
 */
if ( ! function_exists( 'mee_lang_redirect_mappa' ) ) {
	function mee_lang_redirect_mappa() {
		if ( ! function_exists( 'get_option' ) ) {
			return array();
		}
		$mappa = get_option( MEE_LANG_REDIRECT_OPTION, array() );
		if ( ! is_array( $mappa ) ) {
			return array();
		}
		$fuori = array();
		foreach ( $mappa as $vecchio => $nuovo ) {
			$fuori[ mee_lang_redirect_pulito( $vecchio ) ] = mee_lang_redirect_pulito( $nuovo );
		}

		return $fuori;
	}
}

/**
 * Quanti indirizzi vecchi ci sono in mappa.
 *
 * @return int
 */
if ( ! function_exists( 'mee_lang_redirect_conta' ) ) {
	function mee_lang_redirect_conta() {
		return count( mee_lang_redirect_mappa() );
	}
}

/**
 * I primi $quanti indirizzi della mappa, per il pannello.
 *
 * @param int $quanti Quanti mostrarne (0 = tutti).
 * @return array percorso vecchio => percorso nuovo.
 */
if ( ! function_exists( 'mee_lang_redirect_elenco' ) ) {
	function mee_lang_redirect_elenco( $quanti = 50 ) {
		$mappa = mee_lang_redirect_mappa();
		$quanti = (int) $quanti;
		if ( $quanti > 0 ) {
			$mappa = array_slice( $mappa, 0, $quanti, true );
		}

		return $mappa;
	}
}

/**
 * Aggiunge una coppia vecchio => nuovo.
 *
 * Torna true se l'ha aggiunta, false se non c'era niente da aggiungere (percorso
 * vuoto, uguale, oppure un vecchio indirizzo che punta gia' altrove).
 *
 * @param string $vecchio Percorso vecchio.
 * @param string $nuovo   Percorso nuovo.
 * @return bool
 */
if ( ! function_exists( 'mee_lang_redirect_aggiungi' ) ) {
	function mee_lang_redirect_aggiungi( $vecchio, $nuovo ) {
		$vecchio = mee_lang_redirect_pulito( $vecchio );
		$nuovo   = mee_lang_redirect_pulito( $nuovo );
		if ( '' === $vecchio || '' === $nuovo || '/' === $vecchio || '/' === $nuovo || $vecchio === $nuovo ) {
			return false;
		}

		$mappa = mee_lang_redirect_mappa();
		if ( isset( $mappa[ $vecchio ] ) ) {
			/* Il primo che e' arrivato vince: due import diversi non si
			   scavalcano a vicenda. Se punta gia' allo stesso nuovo, non e'
			   un errore. */
			return $mappa[ $vecchio ] === $nuovo;
		}

		$mappa[ $vecchio ] = $nuovo;
		if ( ! function_exists( 'update_option' ) ) {
			return false;
		}
		update_option( MEE_LANG_REDIRECT_OPTION, $mappa, false );

		/* Si ricorda anche da quale import viene, per l'annullamento. */
		$import = '';
		if ( function_exists( 'get_option' ) ) {
			$import = (string) get_option( 'mee_lang_redirect_import_corrente', '' );
		}
		if ( '' !== $import ) {
			$per_import = get_option( MEE_LANG_REDIRECT_IMPORT_OPTION, array() );
			$per_import = is_array( $per_import ) ? $per_import : array();
			if ( ! isset( $per_import[ $import ] ) || ! is_array( $per_import[ $import ] ) ) {
				$per_import[ $import ] = array();
			}
			$per_import[ $import ][] = $vecchio;
			update_option( MEE_LANG_REDIRECT_IMPORT_OPTION, $per_import, false );
		}

		return true;
	}
}

/**
 * Il nuovo indirizzo per un percorso vecchio, oppure la stringa vuota.
 *
 * @param string $percorso Percorso richiesto (con o senza barra finale).
 * @return string
 */
if ( ! function_exists( 'mee_lang_redirect_cerca' ) ) {
	function mee_lang_redirect_cerca( $percorso ) {
		$percorso = mee_lang_redirect_pulito( $percorso );
		if ( '' === $percorso || '/' === $percorso ) {
			return '';
		}
		$mappa = mee_lang_redirect_mappa();

		return isset( $mappa[ $percorso ] ) ? $mappa[ $percorso ] : '';
	}
}

/**
 * Il percorso che un post AVREBBE avuto nella fonte, cioe' lingua + slug suo,
 * con i genitori davanti (per le pagine figlie).
 *
 * @param int    $id     ID del post della fonte.
 * @param string $lingua Codice lingua.
 * @return string
 */
if ( ! function_exists( 'mee_lang_redirect_vecchio_percorso' ) ) {
	function mee_lang_redirect_vecchio_percorso( $id, $lingua ) {
		$id     = (int) $id;
		$lingua = (string) $lingua;
		if ( $id <= 0 || '' === $lingua || ! function_exists( 'get_post_field' ) ) {
			return '';
		}

		$slug = (string) get_post_field( 'post_name', $id );
		if ( '' === $slug ) {
			return '';
		}

		$pezzi = array( $slug );
		if ( function_exists( 'wp_get_post_parent_id' ) ) {
			$padre = (int) wp_get_post_parent_id( $id );
			$giri  = 0;
			while ( $padre > 0 && $giri < 10 ) {
				$slug_padre = (string) get_post_field( 'post_name', $padre );
				if ( '' === $slug_padre ) {
					break;
				}
				array_unshift( $pezzi, $slug_padre );
				$padre = (int) wp_get_post_parent_id( $padre );
				$giri++;
			}
		}

		return mee_lang_redirect_pulito( '/' . $lingua . '/' . implode( '/', $pezzi ) );
	}
}

/**
 * Registra in mappa i vecchi indirizzi dei membri di un gruppo appena adottato.
 *
 * Da chiamare DOPO che i meta sono stati scritti: il nuovo indirizzo si legge
 * da get_permalink(), che a quel punto e' gia' quello di mee-lang.
 *
 * @param array $membri Mappa lingua => ID (o array con 'id').
 * @return int Quante coppie sono state aggiunte.
 */
if ( ! function_exists( 'mee_lang_redirect_da_gruppo' ) ) {
	function mee_lang_redirect_da_gruppo( $membri ) {
		if ( ! is_array( $membri ) || ! function_exists( 'get_permalink' ) ) {
			return 0;
		}

		$aggiunte = 0;
		foreach ( $membri as $lingua => $dato ) {
			$id = is_array( $dato ) ? (int) ( isset( $dato['id'] ) ? $dato['id'] : 0 ) : (int) $dato;
			if ( $id <= 0 ) {
				continue;
			}

			$vecchio = mee_lang_redirect_vecchio_percorso( $id, $lingua );
			$nuovo   = mee_lang_redirect_pulito( (string) get_permalink( $id ) );
			if ( '' === $vecchio || '' === $nuovo || $vecchio === $nuovo ) {
				continue;
			}
			if ( mee_lang_redirect_aggiungi( $vecchio, $nuovo ) ) {
				$aggiunte++;
			}
		}

		return $aggiunte;
	}
}

/**
 * Toglie le voci di un import (quando l'import si annulla).
 *
 * @param string $id Identificativo del lavoro di import.
 * @return int Quante ne ha tolte.
 */
if ( ! function_exists( 'mee_lang_redirect_dimentica_import' ) ) {
	function mee_lang_redirect_dimentica_import( $id ) {
		$id = (string) $id;
		if ( '' === $id || ! function_exists( 'get_option' ) || ! function_exists( 'update_option' ) ) {
			return 0;
		}

		$per_import = get_option( MEE_LANG_REDIRECT_IMPORT_OPTION, array() );
		if ( ! is_array( $per_import ) || ! isset( $per_import[ $id ] ) || ! is_array( $per_import[ $id ] ) ) {
			return 0;
		}

		$mappa   = mee_lang_redirect_mappa();
		$tolte   = 0;
		foreach ( array_unique( $per_import[ $id ] ) as $vecchio ) {
			$vecchio = mee_lang_redirect_pulito( $vecchio );
			if ( isset( $mappa[ $vecchio ] ) ) {
				unset( $mappa[ $vecchio ] );
				$tolte++;
			}
		}
		update_option( MEE_LANG_REDIRECT_OPTION, $mappa, false );
		unset( $per_import[ $id ] );
		update_option( MEE_LANG_REDIRECT_IMPORT_OPTION, $per_import, false );

		return $tolte;
	}
}

/**
 * La decisione, senza uscire: il nuovo percorso per un indirizzo richiesto, o
 * la stringa vuota. Sta separata da mee_lang_redirect_oggi() per una ragione
 * vera: una funzione che fa exit non si puo' provare, e questo e' il pezzo che
 * sbaglia se sbaglia (guarda gli indirizzi esatti e poi i prefissi).
 *
 * @param string $richiesto Percorso richiesto.
 * @return string
 */
if ( ! function_exists( 'mee_lang_redirect_decisione' ) ) {
	function mee_lang_redirect_decisione( $richiesto ) {
		$richiesto = (string) $richiesto;
		if ( '' === $richiesto || '/' === $richiesto ) {
			return '';
		}
		if ( function_exists( 'mee_lang_redirect_cerca_tutto' ) ) {
			return mee_lang_redirect_cerca_tutto( $richiesto );
		}

		return mee_lang_redirect_cerca( $richiesto );
	}
}

/**
 * Il redirect vero e proprio: se l'indirizzo richiesto e' uno dei vecchi, si
 * risponde 301 verso il nuovo.
 *
 * Sta su template_redirect (priorita' bassa) e NON guarda is_404(): il vecchio
 * indirizzo spesso oggi e' un 404 proprio perche' il plugin che lo serviva non
 * c'e' piu', ed e' esattamente il caso da recuperare.
 *
 * @return void
 */
if ( ! function_exists( 'mee_lang_redirect_oggi' ) ) {
	function mee_lang_redirect_oggi() {
		if ( function_exists( 'is_admin' ) && is_admin() ) {
			return;
		}
		/* [5/11/2026] Finche' il vecchio plugin e' acceso gli indirizzi sono suoi: due che rimandano fanno un giro. */
		if ( function_exists( 'mee_lang_altro_plugin_attivo' ) && mee_lang_altro_plugin_attivo() ) {
			return;
		}
		if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}

		$richiesto = (string) strtok( sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_URI'] ) ), '?' );
		if ( '' === $richiesto || '/' === $richiesto ) {
			return;
		}

		$nuovo = mee_lang_redirect_decisione( $richiesto );
		if ( '' === $nuovo ) {
			return;
		}
		if ( ! function_exists( 'wp_safe_redirect' ) || ! function_exists( 'home_url' ) ) {
			return;
		}

		wp_safe_redirect( home_url( $nuovo ), 301 );
		exit;
	}
}

if ( ! defined( 'MEE_LANG_REDIRECT' ) ) {
	define( 'MEE_LANG_REDIRECT', true );

	add_action( 'template_redirect', 'mee_lang_redirect_oggi', 1 );
}

/**
 * La fascia del pannello: quanti vecchi indirizzi ci sono, con l'elenco.
 *
 * Non stampa niente se la mappa e' vuota: niente spam su un sito senza import.
 *
 * @return string HTML gia' ripulito.
 */
if ( ! function_exists( 'mee_lang_redirect_html' ) ) {
	function mee_lang_redirect_html() {
		$quanti = mee_lang_redirect_conta();
		if ( $quanti <= 0 ) {
			return '';
		}

		$elenco = mee_lang_redirect_elenco( 100 );
		$fuori  = '<div class="mee-lang-redirect">';
		$fuori .= '<h2 class="mee-lang-titolo">' . esc_html( ( 1 === (int) $quanti ? __( 'Un vecchio indirizzo porta al nuovo (301)', 'mee-lang' ) : sprintf( /* translators: %d: quanti indirizzi vecchi. */ _n( '%d vecchio indirizzo porta al nuovo (301)', '%d vecchi indirizzi portano al nuovo (301)', $quanti, 'mee-lang' ), $quanti ) ) ) . '</h2>';
		$fuori .= '<p class="mee-lang-nota">' . esc_html__( 'Chi arriva con un indirizzo di prima non trova un 404: viene portato al nuovo con un redirect permanente. Se un indirizzo non deve piu\' essere portato, si toglie annullando l\'import.', 'mee-lang' ) . '</p>';
		$fuori .= '<details><summary class="mee-lang-nota">' . esc_html__( 'Vedi gli indirizzi', 'mee-lang' ) . '</summary><ul class="mee-lang-redirect-elenco">';
		foreach ( $elenco as $vecchio => $nuovo ) {
			$fuori .= '<li><code>' . esc_html( $vecchio ) . '</code> &#8594; <code>' . esc_html( $nuovo ) . '</code></li>';
		}
		$fuori .= '</ul></details></div>';

		return $fuori;
	}
}

/**
 * [3/11/2026] I REDIRECT PER PREFISSO.
 *
 * Per chi migra da WPML o Polylang il caso che conta non e' il modello con le
 * espressioni regolari: e' spostare un gruppo di indirizzi che comincia allo
 * stesso modo (tutto quello che sta sotto la vecchia cartella italiana). Un
 * prefisso si legge e si capisce, e sbagliarlo e' difficile.
 *
 * @return array prefisso vecchio => prefisso nuovo.
 */
if ( ! function_exists( 'mee_lang_redirect_prefissi' ) ) {
	function mee_lang_redirect_prefissi() {
		if ( ! function_exists( 'get_option' ) ) {
			return array();
		}
		$mappa = get_option( 'mee_lang_redirect_prefissi', array() );
		if ( ! is_array( $mappa ) ) {
			return array();
		}
		$fuori = array();
		foreach ( $mappa as $vecchio => $nuovo ) {
			$fuori[ mee_lang_redirect_pulito( $vecchio ) ] = mee_lang_redirect_pulito( $nuovo );
		}

		return $fuori;
	}
}

/**
 * Aggiunge un prefisso vecchio => nuovo. Le stesse regole della mappa dei
 * percorsi: barre normalizzate, il primo vince, niente voci inutili.
 *
 * @param string $vecchio Prefisso vecchio.
 * @param string $nuovo   Prefisso nuovo.
 * @return bool
 */
if ( ! function_exists( 'mee_lang_redirect_aggiungi_prefisso' ) ) {
	function mee_lang_redirect_aggiungi_prefisso( $vecchio, $nuovo ) {
		$vecchio = mee_lang_redirect_pulito( $vecchio );
		$nuovo   = mee_lang_redirect_pulito( $nuovo );
		if ( '' === $vecchio || '' === $nuovo || '/' === $vecchio || '/' === $nuovo || $vecchio === $nuovo ) {
			return false;
		}

		$mappa = mee_lang_redirect_prefissi();
		if ( isset( $mappa[ $vecchio ] ) ) {
			return $mappa[ $vecchio ] === $nuovo;
		}
		$mappa[ $vecchio ] = $nuovo;
		if ( function_exists( 'update_option' ) ) {
			update_option( 'mee_lang_redirect_prefissi', $mappa, false );
		}

		return true;
	}
}

/**
 * Il nuovo percorso di un indirizzo che comincia con un vecchio prefisso,
 * oppure la stringa vuota. Vince il prefisso piu' lungo (il piu' preciso).
 *
 * @param string $percorso Percorso richiesto.
 * @return string
 */
if ( ! function_exists( 'mee_lang_redirect_cerca_prefisso' ) ) {
	function mee_lang_redirect_cerca_prefisso( $percorso ) {
		$percorso = mee_lang_redirect_pulito( $percorso );
		if ( '' === $percorso || '/' === $percorso ) {
			return '';
		}
		$mappa = mee_lang_redirect_prefissi();
		if ( array() === $mappa ) {
			return '';
		}
		uksort(
			$mappa,
			static function ( $a, $b ) {
				return strlen( (string) $b ) <=> strlen( (string) $a );
			}
		);
		foreach ( $mappa as $vecchio => $nuovo ) {
			if ( 0 === strpos( $percorso, $vecchio ) ) {
				$resto = ltrim( substr( $percorso, strlen( $vecchio ) ), '/' );

				return '' === $resto ? $nuovo : rtrim( $nuovo, '/' ) . '/' . $resto;
			}
		}

		return '';
	}
}

/**
 * In piu' del percorso esatto, guarda i prefissi. La usa il redirect vero.
 *
 * @param string $percorso Percorso richiesto.
 * @return string
 */
if ( ! function_exists( 'mee_lang_redirect_cerca_tutto' ) ) {
	function mee_lang_redirect_cerca_tutto( $percorso ) {
		$esatto = mee_lang_redirect_cerca( $percorso );
		if ( '' !== $esatto ) {
			return $esatto;
		}

		return mee_lang_redirect_cerca_prefisso( $percorso );
	}
}

/* -------------------------------------------------------------------------
 * I bottoni della tabella: aggiungi, aggiungi prefisso, togli.
 *
 * Ognuno controlla i permessi e il gettone, ripulisce i due valori, chiama la
 * funzione che gia' esiste e torna alla pagina con un messaggio. Niente di
 * furbo: se qualcosa non torna non si scrive niente.
 * ---------------------------------------------------------------------- */

/**
 * Riserva: si torna alla scheda Importa con un avviso in una riga.
 *
 * @param string $esito 'fatto' | 'niente' | 'permessi'.
 * @return void
 */
if ( ! function_exists( 'mee_lang_redirect_torna' ) ) {
	function mee_lang_redirect_torna( $esito ) {
		$destinazione = add_query_arg(
			array(
				'page'              => 'mee-lang',
				'scheda'            => 'importa',
				'mee_redirect'      => rawurlencode( (string) $esito ),
			),
			admin_url( 'admin.php' )
		);
		if ( function_exists( 'wp_safe_redirect' ) ) {
			wp_safe_redirect( $destinazione );
			exit;
		}
	}
}

/**
 * Il permesso e il gettone: senza, si esce subito.
 *
 * @param string $azione Nome dell'azione (per il gettone).
 * @return void
 */
if ( ! function_exists( 'mee_lang_redirect_permesso' ) ) {
	function mee_lang_redirect_permesso( $azione ) {
		if ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'manage_options' ) ) {
			mee_lang_redirect_torna( 'permessi' );
		}
		check_admin_referer( (string) $azione );
	}
}

if ( ! function_exists( 'mee_lang_redirect_azione_aggiungi' ) ) {
	function mee_lang_redirect_azione_aggiungi() {
		mee_lang_redirect_permesso( 'mee_lang_redirect_aggiungi' );
		$vecchio = isset( $_POST['vecchio'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['vecchio'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce already verified by mee_lang_redirect_permesso()
		$nuovo   = isset( $_POST['nuovo'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['nuovo'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce already verified by mee_lang_redirect_permesso()
		$fatto   = mee_lang_redirect_aggiungi( $vecchio, $nuovo );
		mee_lang_redirect_torna( $fatto ? 'fatto' : 'niente' );
	}
	add_action( 'admin_post_mee_lang_redirect_aggiungi', 'mee_lang_redirect_azione_aggiungi' );
}

if ( ! function_exists( 'mee_lang_redirect_azione_aggiungi_prefisso' ) ) {
	function mee_lang_redirect_azione_aggiungi_prefisso() {
		mee_lang_redirect_permesso( 'mee_lang_redirect_aggiungi_prefisso' );
		$vecchio = isset( $_POST['vecchio'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['vecchio'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce already verified by mee_lang_redirect_permesso()
		$nuovo   = isset( $_POST['nuovo'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['nuovo'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce already verified by mee_lang_redirect_permesso()
		$fatto   = mee_lang_redirect_aggiungi_prefisso( $vecchio, $nuovo );
		mee_lang_redirect_torna( $fatto ? 'fatto' : 'niente' );
	}
	add_action( 'admin_post_mee_lang_redirect_aggiungi_prefisso', 'mee_lang_redirect_azione_aggiungi_prefisso' );
}

if ( ! function_exists( 'mee_lang_redirect_azione_togli' ) ) {
	function mee_lang_redirect_azione_togli() {
		mee_lang_redirect_permesso( 'mee_lang_redirect_togli' );
		$vecchio = isset( $_POST['vecchio'] ) ? mee_lang_redirect_pulito( sanitize_text_field( wp_unslash( (string) $_POST['vecchio'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce already verified by mee_lang_redirect_permesso()
		$esito   = mee_lang_redirect_togli( $vecchio );
		mee_lang_redirect_torna( $esito ? 'fatto' : 'niente' );
	}
	add_action( 'admin_post_mee_lang_redirect_togli', 'mee_lang_redirect_azione_togli' );
}

if ( ! function_exists( 'mee_lang_redirect_azione_togli_prefisso' ) ) {
	function mee_lang_redirect_azione_togli_prefisso() {
		mee_lang_redirect_permesso( 'mee_lang_redirect_togli_prefisso' );
		$vecchio = isset( $_POST['vecchio'] ) ? mee_lang_redirect_pulito( sanitize_text_field( wp_unslash( (string) $_POST['vecchio'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce already verified by mee_lang_redirect_permesso()
		$esito   = mee_lang_redirect_togli_prefisso( $vecchio );
		mee_lang_redirect_torna( $esito ? 'fatto' : 'niente' );
	}
	add_action( 'admin_post_mee_lang_redirect_togli_prefisso', 'mee_lang_redirect_azione_togli_prefisso' );
}

/**
 * Toglie una voce dalla mappa dei percorsi.
 *
 * @param string $vecchio Percorso da togliere.
 * @return bool
 */
if ( ! function_exists( 'mee_lang_redirect_togli' ) ) {
	function mee_lang_redirect_togli( $vecchio ) {
		$vecchio = mee_lang_redirect_pulito( $vecchio );
		if ( '' === $vecchio ) {
			return false;
		}
		$mappa = mee_lang_redirect_mappa();
		if ( ! isset( $mappa[ $vecchio ] ) ) {
			return false;
		}
		unset( $mappa[ $vecchio ] );
		if ( function_exists( 'update_option' ) ) {
			update_option( MEE_LANG_REDIRECT_OPTION, $mappa, false );
		}

		return true;
	}
}

/**
 * Toglie un prefisso.
 *
 * @param string $vecchio Prefisso da togliere.
 * @return bool
 */
if ( ! function_exists( 'mee_lang_redirect_togli_prefisso' ) ) {
	function mee_lang_redirect_togli_prefisso( $vecchio ) {
		$vecchio = mee_lang_redirect_pulito( $vecchio );
		if ( '' === $vecchio ) {
			return false;
		}
		$mappa = mee_lang_redirect_prefissi();
		if ( ! isset( $mappa[ $vecchio ] ) ) {
			return false;
		}
		unset( $mappa[ $vecchio ] );
		if ( function_exists( 'update_option' ) ) {
			update_option( 'mee_lang_redirect_prefissi', $mappa, false );
		}

		return true;
	}
}

/* [3/11/2026] La tabella del pannello, scritta da Beam e adattata qui:
   elenco dei percorsi e dei prefissi, con i bottoni per aggiungere e togliere. */
if ( ! function_exists( 'mee_lang_redirect_tabella_html' ) ) {
    function mee_lang_redirect_tabella_html() {
        // Dati gia' disponibili: nessuna logica di salvataggio qui.
        $quanti   = (int) mee_lang_redirect_conta();
        $elenco   = mee_lang_redirect_elenco( $quanti );
        $prefissi = mee_lang_redirect_prefissi();
        $azione   = esc_url( admin_url( 'admin-post.php' ) );

        $fuori = '<div class="mee-lang-redirect">';

        // Numero in testa, con frase gentile se non c'e' nulla.
        if ( 0 === $quanti ) {
            $fuori .= '<p class="mee-lang-nota">' . esc_html__( 'Nessun vecchio indirizzo porta al nuovo: tutto a posto.', 'mee-lang' ) . '</p>';
        } else {
            $fuori .= '<h2 class="mee-lang-titolo">' . esc_html( ( 1 === (int) $quanti ? __( 'Un vecchio indirizzo porta al nuovo', 'mee-lang' ) : sprintf( /* translators: %d: quanti indirizzi vecchi. */ _n( '%d indirizzo vecchio porta al nuovo', '%d indirizzi vecchi portano al nuovo', $quanti, 'mee-lang' ), $quanti ) ) ) . '</h2>';
        }

        // Tabella dei percorsi esatti.
        $fuori .= '<table><thead><tr>';
        $fuori .= '<th>' . esc_html__( 'Vecchio', 'mee-lang' ) . '</th>';
        $fuori .= '<th>' . esc_html__( 'Nuovo', 'mee-lang' ) . '</th>';
        $fuori .= '<th></th></tr></thead><tbody>';
        foreach ( $elenco as $vecchio => $nuovo ) {
            $vecchio = (string) $vecchio;
            $nuovo   = (string) $nuovo;
            $fuori  .= '<tr>';
            $fuori  .= '<td><code>' . esc_html( $vecchio ) . '</code></td>';
            $fuori  .= '<td><code>' . esc_html( $nuovo ) . '</code></td>';
            $fuori  .= '<td><form method="post" action="' . $azione . '">';
            $fuori  .= '<input type="hidden" name="action" value="mee_lang_redirect_togli">';
            $fuori  .= '<input type="hidden" name="vecchio" value="' . esc_attr( $vecchio ) . '">';
            $fuori  .= wp_nonce_field( 'mee_lang_redirect_togli', '_wpnonce', true, false );
            $fuori  .= '<button type="submit">' . esc_html__( 'Togli', 'mee-lang' ) . '</button>';
            $fuori  .= '</form></td></tr>';
        }
        $fuori .= '</tbody></table>';

        // Tabella dei prefissi.
        $fuori .= '<table><thead><tr>';
        $fuori .= '<th>' . esc_html__( 'Vecchio', 'mee-lang' ) . '</th>';
        $fuori .= '<th>' . esc_html__( 'Nuovo', 'mee-lang' ) . '</th>';
        $fuori .= '<th></th></tr></thead><tbody>';
        foreach ( $prefissi as $vecchio => $nuovo ) {
            $vecchio = (string) $vecchio;
            $nuovo   = (string) $nuovo;
            $fuori  .= '<tr>';
            $fuori  .= '<td><code>' . esc_html( $vecchio ) . '</code></td>';
            $fuori  .= '<td><code>' . esc_html( $nuovo ) . '</code></td>';
            $fuori  .= '<td><form method="post" action="' . $azione . '">';
            $fuori  .= '<input type="hidden" name="action" value="mee_lang_redirect_togli_prefisso">';
            $fuori  .= '<input type="hidden" name="vecchio" value="' . esc_attr( $vecchio ) . '">';
            $fuori  .= wp_nonce_field( 'mee_lang_redirect_togli_prefisso', '_wpnonce', true, false );
            $fuori  .= '<button type="submit">' . esc_html__( 'Togli', 'mee-lang' ) . '</button>';
            $fuori  .= '</form></td></tr>';
        }
        $fuori .= '</tbody></table>';

        // Form per aggiungere un indirizzo esatto.
        $fuori .= '<form method="post" action="' . $azione . '">';
        $fuori .= '<input type="hidden" name="action" value="mee_lang_redirect_aggiungi">';
        $fuori .= wp_nonce_field( 'mee_lang_redirect_aggiungi', '_wpnonce', true, false );
        $fuori .= '<input type="text" name="vecchio" placeholder="' . esc_attr__( 'Vecchio indirizzo', 'mee-lang' ) . '">';
        $fuori .= '<input type="text" name="nuovo" placeholder="' . esc_attr__( 'Nuovo indirizzo', 'mee-lang' ) . '">';
        $fuori .= '<button type="submit">' . esc_html__( 'Aggiungi', 'mee-lang' ) . '</button>';
        $fuori .= '</form>';

        // Form per aggiungere un prefisso.
        $fuori .= '<form method="post" action="' . $azione . '">';
        $fuori .= '<input type="hidden" name="action" value="mee_lang_redirect_aggiungi_prefisso">';
        $fuori .= wp_nonce_field( 'mee_lang_redirect_aggiungi_prefisso', '_wpnonce', true, false );
        $fuori .= '<input type="text" name="vecchio" placeholder="' . esc_attr__( 'Vecchio prefisso', 'mee-lang' ) . '">';
        $fuori .= '<input type="text" name="nuovo" placeholder="' . esc_attr__( 'Nuovo prefisso', 'mee-lang' ) . '">';
        $fuori .= '<button type="submit">' . esc_html__( 'Aggiungi', 'mee-lang' ) . '</button>';
        $fuori .= '</form>';

        return $fuori . '</div>';
    }
}
