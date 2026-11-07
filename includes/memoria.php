<?php
/**
 * mee-lang - la memoria delle traduzioni: la cache che non ripaga due volte.
 *
 * LA REGOLA CHE COMANDA, scritta per esteso perche' tutto il resto ne
 * dipende: **la verita' e' il `post_content` della copia tradotta, non questa
 * tabella**. Qui c'e' una CACHE. Se la tabella sparisce non si perde nessuna
 * traduzione: si perde solo il risparmio (e si ripaga una chiamata all'API).
 *
 * Ma la cache tiene due cose che il `post_content` non contiene:
 * 1. **l'ultima traduzione nota della MACCHINA** (colonna `tradotto`): serve a
 *    capire se l'utente ha corretto a mano. Se il testo che c'e' nella copia e'
 *    diverso da quello che la macchina aveva scritto, allora l'utente l'ha
 *    toccato;
 * 2. **il flag `a_mano`**: la promessa fatta all'utente che quella frase non
 *    verra' MAI piu' sovrascritta da nessuna API.
 *
 * Questi due dati si salvano DUE VOLTE: nella tabella e come post meta sulla
 * copia (`mee_lang_bloccate`). Cosi' se il cliente disinstalla e reinstalla il
 * plugin, il blocco non si perde: e' una promessa fatta a una persona, non una
 * riga di cache.
 *
 * Sulla tabella: si crea con `dbDelta` (mai SQL a mano nel codice), il nome
 * viene SEMPRE da `$wpdb->prefix` (su un sito che tiene piu' siti nel stesso
 * database il prefisso non e' `wp_`), e charset e collation si prendono da
 * `$wpdb->get_charset_collate()`.
 *
 * **COSA DEVE FARE IL LEAD**: questa tabella NON si crea da sola. Il file
 * `attivazione.php` non e' nel perimetro di chi ha scritto questo file (lo
 * scrive un altro), quindi la creazione e' esposta qui come
 * `mee_lang_memoria_crea_tabella()` e va chiamata da `mee_lang_attiva()` in
 * `attivazione.php`. La funzione e' idempotente: si puo' chiamare cento volte
 * e non fa danno.
 *
 * Questo file si serve di `segmenti.php` (per riconoscere una frase sola da un
 * contenuto intero): nell'ordine vero del plugin viene caricato prima.
 *
 * Regole dure rispettate: funzioni procedurali con prefisso `mee_lang_`,
 * commenti in italiano, niente classi, OGNI query con `$wpdb->prepare()`,
 * nessuna chiamata di rete (quelle sono dell'altro scrittore), nessun
 * `suppress_filters`, `mb_*` sul testo multibyte, e in caso di dubbio si tiene
 * quello che c'e' gia': mai distruggere un dato del cliente.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Il nome della tabella della memoria: SEMPRE da `$wpdb->prefix`.
 *
 * Su un sito con piu' installazioni nello stesso database il prefisso non e'
 * `wp_`: scriverlo a mano sarebbe un guasto che si vede solo dal cliente.
 * Torna stringa vuota se `$wpdb` non c'e' (chiamata fuori da WordPress).
 */
if ( ! function_exists( 'mee_lang_memoria_tabella' ) ) {
	function mee_lang_memoria_tabella() {
		global $wpdb;
		if ( ! isset( $wpdb ) || ! is_object( $wpdb ) ) {
			return '';
		}
		return (string) $wpdb->prefix . 'mee_lang_stringhe';
	}
}

/**
 * Crea (o aggiorna) la tabella della memoria. Idempotente: si puo' chiamare
 * cento volte e non fa danno.
 *
 * Va chiamata da `mee_lang_attiva()` in `attivazione.php` (vedi la nota in
 * cima a questo file). Non cancella e non converte niente: `dbDelta` aggiunge
 * solo quello che manca.
 *
 * Torna true se ha potuto lavorare, false se manca `dbDelta` o `$wpdb` (per
 * esempio dentro una prova in PHP puro).
 */
if ( ! function_exists( 'mee_lang_memoria_crea_tabella' ) ) {
	function mee_lang_memoria_crea_tabella() {
		global $wpdb;
		if ( ! isset( $wpdb ) || ! is_object( $wpdb ) || '' === mee_lang_memoria_tabella() ) {
			return false;
		}

		/* `dbDelta` vive nel back-end di WordPress: in una prova in PHP puro
		   (o da un contesto dove il file non e' caricato) si carica qui. Non
		   si carica mai `wp-load.php`: siamo dentro un plugin, non in un
		   programma a parte. */
		if ( ! function_exists( 'dbDelta' ) ) {
			$upgrade = ABSPATH . 'wp-admin/includes/upgrade.php';
			if ( ! file_exists( $upgrade ) ) {
				return false;
			}
			require_once $upgrade;
		}
		if ( ! function_exists( 'dbDelta' ) ) {
			return false;
		}

		$tabella  = mee_lang_memoria_tabella();
		$collation = $wpdb->get_charset_collate();

		/* Le righe sono quelle che `dbDelta` si aspetta: una per colonna,
		   `PRIMARY KEY  (id)` con DUE spazi (e' una sua fissazione: con uno
		   solo non riconosce la chiave), e le chiavi in fondo. */
		$sql = "CREATE TABLE {$tabella} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			impronta char(32) NOT NULL,
			lingua_da varchar(12) NOT NULL DEFAULT '',
			lingua_a varchar(12) NOT NULL DEFAULT '',
			originale longtext NOT NULL,
			tradotto longtext NOT NULL,
			a_mano tinyint(1) NOT NULL DEFAULT 0,
			aggiornata datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY impronta (impronta),
			KEY lingua_a (lingua_a)
		) {$collation};";

		/* [7/11/2026] Il revisore: con DEFAULT '0000-00-00 00:00:00' MySQL in
		   modalita' stretta rifiuta la colonna e dbDelta fallisce in silenzio.
		   Qui non si torna piu' true per finta: si guarda se la tabella c'e'. */
		dbDelta( $sql );

		global $wpdb;
		if ( ! is_object( $wpdb ) || ! method_exists( $wpdb, 'get_var' ) ) {
			return true;
		}
		$esiste = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tabella ) );
		return ( $esiste === $tabella );
	}
}

/**
 * L'impronta di un testo: `md5( originale | da | a )`.
 *
 * E' la chiave della cache. Prima di calcolarla si NORMALIZZANO GLI SPAZI
 * (`\s+` diventa uno spazio solo, e via gli spazi in testa e in coda): cosi'
 * un doppio spazio o un a capo in piu' non fa ripagare la stessa frase. E'
 * l'unica normalizzazione che si fa, ed e' voluta: il testo che si manda al
 * traduttore resta quello vero, byte per byte.
 *
 * Il separatore `|` e' dentro il calcolo apposta: senza, `("ab", "c")` e
 * `("a", "bc")` darebbero la stessa impronta.
 *
 * @param string $originale Il testo di partenza.
 * @param string $da        Codice lingua di partenza.
 * @param string $a         Codice lingua di arrivo.
 * @return string Impronta md5 (32 caratteri).
 */
if ( ! function_exists( 'mee_lang_impronta_testo' ) ) {
	function mee_lang_impronta_testo( $originale, $da, $a ) {
		$normalizzato = preg_replace( '/\s+/u', ' ', trim( (string) $originale ) );
		if ( null === $normalizzato ) {
			/* Testo non valido in UTF-8: si ripiega sul testo grezzo, senza
			   normalizzare. Meglio una impronta in piu' che un testo perso. */
			$normalizzato = trim( (string) $originale );
		}
		return md5( $normalizzato . '|' . (string) $da . '|' . (string) $a );
	}
}

/**
 * Cerca una traduzione nella memoria: `array( 'tradotto' => string, 'a_mano' => bool )`,
 * oppure `false` se non c'e' (non `null`, non un array vuoto: chi chiama deve
 * poter distinguere "non c'e'" da "c'e' ma e' vuoto").
 *
 * UNA query sola, preparata. Se la tabella non c'e' o la query fallisce si
 * torna `false`: non si muore e non si inventa una traduzione.
 *
 * @param string $originale Il testo di partenza.
 * @param string $da        Codice lingua di partenza.
 * @param string $a         Codice lingua di arrivo.
 * @return array|false
 */
if ( ! function_exists( 'mee_lang_memoria_cerca' ) ) {
	function mee_lang_memoria_cerca( $originale, $da, $a ) {
		global $wpdb;
		$tabella = mee_lang_memoria_tabella();
		if ( '' === $tabella || ! is_object( $wpdb ) || ! method_exists( $wpdb, 'get_row' ) ) {
			return false;
		}

		$impronta = mee_lang_impronta_testo( $originale, $da, $a );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name built from $wpdb->prefix
		$riga = $wpdb->get_row(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name built from $wpdb->prefix
				"SELECT tradotto, a_mano FROM {$tabella} WHERE impronta = %s LIMIT 1",
				$impronta
			),
			ARRAY_A
		);

		if ( ! is_array( $riga ) || ! array_key_exists( 'tradotto', $riga ) ) {
			return false;
		}

		return array(
			'tradotto' => (string) $riga['tradotto'],
			'a_mano'   => ! empty( $riga['a_mano'] ),
		);
	}
}

/**
 * Salva una traduzione della MACCHINA.
 *
 * REGOLA DURA, la promessa fatta all'utente: **se la riga esiste ed e'
 * `a_mano = 1`, NON SI SOVRASCRIVE MAI**. Si torna `false` e non si tocca
 * niente: quella frase l'ha scritta o corretta una persona, e nessuna API ha
 * il diritto di rimetterci sopra la sua versione. Vale sia per l'aggiornamento
 * sia per l'inserimento.
 *
 * Negli altri casi inserisce o aggiorna sulla chiave `impronta`, e la riga
 * salvata dalla macchina ha SEMPRE `a_mano = 0` (solo
 * `mee_lang_memoria_salva_a_mano()` alza quel flag).
 *
 * Torna true se ha scritto, false se non ha scritto niente (blocco a mano,
 * database che non risponde, `$wpdb` assente).
 *
 * @param string $originale Il testo di partenza.
 * @param string $da        Codice lingua di partenza.
 * @param string $a         Codice lingua di arrivo.
 * @param string $tradotto  La traduzione appena arrivata dall'API.
 * @param bool   $a_mano    true solo se chi chiama sa che e' scritta a mano.
 * @return bool
 */
if ( ! function_exists( 'mee_lang_memoria_salva' ) ) {
	function mee_lang_memoria_salva( $originale, $da, $a, $tradotto, $a_mano = false ) {
		global $wpdb;
		$tabella = mee_lang_memoria_tabella();
		if ( '' === $tabella || ! is_object( $wpdb ) ) {
			return false;
		}

		$impronta = mee_lang_impronta_testo( $originale, $da, $a );

		return mee_lang_memoria_scrive( $tabella, $impronta, $da, $a, $originale, $tradotto, $a_mano );
	}
}

/**
 * La scrittura vera in tabella, condivisa da `salva()` e `salva_a_mano()`.
 *
 * Sta in una funzione sua perche' la guardia sul blocco a mano deve essere UNA
 * SOLA: due copie della stessa regola si allontanano, e la promessa fatta
 * all'utente si rompe in silenzio.
 *
 * `$a_mano`:
 * - `0` (la MACCHINA) - se la riga e' bloccata non si scrive NIENTE: si torna
 *   `false` e non si tocca nemmeno una virgola.
 * - `1` (L'UTENTE) - si scrive sia in modifica sia in inserimento, e `a_mano`
 *   diventa 1: da quel momento la riga e' bloccata per la macchina.
 *
 * Ordine: prima si LEGGE la riga (una query), poi si decide: modifica se c'e',
 * inserimento se non c'e'. Se la lettura fallisce non si scrive niente, perche'
 * senza sapere se la riga e' bloccata un inserimento calpesterebbe la promessa
 * fatta all'utente.
 *
 * @param string $tabella      Nome completo della tabella.
 * @param string $impronta     L'impronta md5.
 * @param string $da           Codice lingua di partenza.
 * @param string $a            Codice lingua di arrivo.
 * @param string $originale    Il testo di partenza.
 * @param string $tradotto     La traduzione da salvare.
 * @param int    $a_mano       0 = macchina, 1 = scritta/corretta a mano.
 * @return bool true se ha scritto.
 */
if ( ! function_exists( 'mee_lang_memoria_scrive' ) ) {
	function mee_lang_memoria_scrive( $tabella, $impronta, $da, $a, $originale, $tradotto, $a_mano ) {
		global $wpdb;
		if ( ! is_object( $wpdb ) || ! method_exists( $wpdb, 'get_row' ) || ! method_exists( $wpdb, 'update' ) || ! method_exists( $wpdb, 'insert' ) ) {
			return false;
		}

		$a_mano = $a_mano ? 1 : 0;
		$quando = current_time( 'mysql' );

		/* Si guarda com'e' la riga, e si guarda UNA volta sola (una query,
		   non due): `a_mano` decide se la macchina puo' toccarla.
		   - query fallita (false): non si scrive niente. Senza sapere se la
		     riga e' bloccata, un INSERT a casaccio calpesterebbe la promessa
		     fatta all'utente. Meglio non salvare e riprovare dopo.
		   - riga bloccata e chi scrive e' la MACCHINA: si torna false e in
		     tabella non cambia una virgola.
		   - riga bloccata e chi scrive e' L'UTENTE: si scrive sopra (e'
		     lui che sta scrivendo: e' l'unico che puo'). */
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name built from $wpdb->prefix
		$riga = $wpdb->get_row(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name built from $wpdb->prefix
				"SELECT id, a_mano FROM {$tabella} WHERE impronta = %s LIMIT 1",
				$impronta
			),
			ARRAY_A
		);
		if ( false === $riga ) {
			return false; /* il database non risponde */
		}

		if ( is_array( $riga ) ) {
			if ( ! empty( $riga['a_mano'] ) && 1 !== $a_mano ) {
				return false; /* BLOCCO A MANO: la macchina non passa */
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- table name built from $wpdb->prefix
			$aggiornate = $wpdb->update(
				$tabella,
				array(
					'tradotto'   => (string) $tradotto,
					'a_mano'     => $a_mano,
					'aggiornata' => $quando,
				),
				array( 'id' => (int) $riga['id'] ),
				array( '%s', '%d', '%s' ),
				array( '%d' )
			);

			return false !== $aggiornate;
		}

		/* La riga non c'e': si inserisce. L'indice UNICO su `impronta` e' la
		   rete di sicurezza se qualcun altro l'ha scritta nel frattempo. */
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- table name built from $wpdb->prefix
		$inserito = $wpdb->insert(
			$tabella,
			array(
				'impronta'   => $impronta,
				'lingua_da'  => (string) $da,
				'lingua_a'   => (string) $a,
				'originale'  => (string) $originale,
				'tradotto'   => (string) $tradotto,
				'a_mano'     => $a_mano,
				'aggiornata' => $quando,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%d', '%s' )
		);

		return false !== $inserito;
	}
}

/**
 * Salva una traduzione SCRITTA O CORRETTA A MANO: come `mee_lang_memoria_salva()`
 * ma con `a_mano = 1`, e **FORZA** il salvataggio anche se c'era gia' un
 * `a_mano`. E' l'unica strada che puo' riscrivere una riga bloccata, ed e'
 * giusto: e' l'utente che sta scrivendo.
 *
 * Da quel momento la riga e' bloccata per la macchina: `mee_lang_memoria_salva()`
 * non la tocchera' mai piu'.
 *
 * @param string $originale Il testo di partenza.
 * @param string $da        Codice lingua di partenza.
 * @param string $a         Codice lingua di arrivo.
 * @param string $tradotto  Il testo scritto dall'utente.
 * @return bool true se ha scritto.
 */
if ( ! function_exists( 'mee_lang_memoria_salva_a_mano' ) ) {
	function mee_lang_memoria_salva_a_mano( $originale, $da, $a, $tradotto ) {
		global $wpdb;
		$tabella = mee_lang_memoria_tabella();
		if ( '' === $tabella || ! is_object( $wpdb ) ) {
			return false;
		}

		$impronta = mee_lang_impronta_testo( $originale, $da, $a );

		return mee_lang_memoria_scrive( $tabella, $impronta, $da, $a, $originale, $tradotto, 1 );
	}
}

/**
 * Dimentica una traduzione: cancella SOLO la riga di cache.
 *
 * Serve al pannello per il bottone "rifai con la macchina": si toglie dalla
 * cache, cosi' la prossima traduzione la rifa' il fornitore. Il
 * `post_content` della copia non si tocca qui: quello lo decide chi chiama.
 *
 * Torna true se ha cancellato (anche zero righe: non c'era e va bene lo
 * stesso), false se il database non risponde.
 *
 * @param string $originale Il testo di partenza.
 * @param string $da        Codice lingua di partenza.
 * @param string $a         Codice lingua di arrivo.
 * @return bool
 */
if ( ! function_exists( 'mee_lang_memoria_dimentica' ) ) {
	function mee_lang_memoria_dimentica( $originale, $da, $a ) {
		global $wpdb;
		$tabella = mee_lang_memoria_tabella();
		if ( '' === $tabella || ! is_object( $wpdb ) || ! method_exists( $wpdb, 'delete' ) ) {
			return false;
		}

		$impronta = mee_lang_impronta_testo( $originale, $da, $a );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- table name built from $wpdb->prefix
		$cancellato = $wpdb->delete( $tabella, array( 'impronta' => $impronta ), array( '%s' ) );

		/* `delete` torna il numero di righe cancellate, oppure false se la
		   query e' fallita: zero righe NON e' un errore. */
		return false !== $cancellato;
	}
}

/**
 * Quante frasi sono in memoria. Serve al pannello ("Hai 1.240 frasi in
 * memoria").
 *
 * Torna 0 se la query fallisce o la tabella non c'e': un numero per il
 * pannello, non un guasto che blocca la pagina.
 *
 * @return int
 */
if ( ! function_exists( 'mee_lang_memoria_quante' ) ) {
	function mee_lang_memoria_quante() {
		global $wpdb;
		$tabella = mee_lang_memoria_tabella();
		if ( '' === $tabella || ! is_object( $wpdb ) || ! method_exists( $wpdb, 'get_var' ) ) {
			return 0;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name built from $wpdb->prefix
		$quante = $wpdb->get_var( "SELECT COUNT(*) FROM {$tabella}" );

		if ( null === $quante || false === $quante ) {
			return 0;
		}

		return (int) $quante;
	}
}

/* ------------------------------------------------------------------ *
 * I blocchi a mano sulla COPIA (post meta `mee_lang_bloccate`)
 *
 * Si salvano due volte apposta: nella tabella E qui. Se il cliente
 * disinstalla e reinstalla il plugin, o se la tabella si svuota, il blocco
 * resta sul post: e' una promessa fatta a una persona, non una riga di cache.
 * ------------------------------------------------------------------ */

/**
 * I blocchi di una copia: `array( impronta => testo_bloccato )`.
 *
 * Sempre un array, anche quando il meta non c'e': chi chiama non deve
 * controllare. Le voci senza impronta o senza testo si buttano.
 *
 * @param int $copia_id ID della copia tradotta.
 * @return array
 */
if ( ! function_exists( 'mee_lang_blocchi_leggi' ) ) {
	function mee_lang_blocchi_leggi( $copia_id ) {
		$copia_id = (int) $copia_id;
		if ( $copia_id <= 0 ) {
			return array();
		}

		$blocchi = get_post_meta( $copia_id, 'mee_lang_bloccate', true );
		if ( ! is_array( $blocchi ) ) {
			return array();
		}

		$puliti = array();
		foreach ( $blocchi as $impronta => $testo ) {
			$impronta = trim( (string) $impronta );
			if ( '' === $impronta || ! is_string( $testo ) ) {
				continue;
			}
			$puliti[ $impronta ] = $testo;
		}

		return $puliti;
	}
}

/**
 * Segna un blocco a mano sulla copia: aggiunge o aggiorna.
 *
 * Non tocca gli altri blocchi (si legge, si aggiunge la voce, si riscrive):
 * mai perdere un blocco vecchio per salvarne uno nuovo.
 *
 * @param int    $copia_id ID della copia tradotta.
 * @param string $impronta L'impronta della frase bloccata.
 * @param string $testo    Il testo bloccato (quello che l'utente vuole tenere).
 * @return bool true se ha scritto.
 */
if ( ! function_exists( 'mee_lang_blocco_segna' ) ) {
	function mee_lang_blocco_segna( $copia_id, $impronta, $testo ) {
		$copia_id = (int) $copia_id;
		$impronta = trim( (string) $impronta );
		if ( $copia_id <= 0 || '' === $impronta || ! is_string( $testo ) ) {
			return false;
		}

		$blocchi              = mee_lang_blocchi_leggi( $copia_id );
		$blocchi[ $impronta ] = $testo;

		update_post_meta( $copia_id, 'mee_lang_bloccate', $blocchi );

		return true;
	}
}

/**
 * Toglie un blocco a mano dalla copia.
 *
 * Se dopo la cancellazione non resta nessun blocco si scrive comunque un
 * array vuoto (e non si cancella il meta): cosi' chi legge non trova un
 * valore strano, e la prossima `get_post_meta` torna un array.
 *
 * @param int    $copia_id ID della copia tradotta.
 * @param string $impronta L'impronta da togliere.
 * @return bool true se il blocco c'era ed e' stato tolto, false se non c'era.
 */
if ( ! function_exists( 'mee_lang_blocco_togli' ) ) {
	function mee_lang_blocco_togli( $copia_id, $impronta ) {
		$copia_id = (int) $copia_id;
		$impronta = trim( (string) $impronta );
		if ( $copia_id <= 0 || '' === $impronta ) {
			return false;
		}

		$blocchi = mee_lang_blocchi_leggi( $copia_id );
		if ( ! array_key_exists( $impronta, $blocchi ) ) {
			return false;
		}

		unset( $blocchi[ $impronta ] );
		update_post_meta( $copia_id, 'mee_lang_bloccate', $blocchi );

		return true;
	}
}

/**
 * Questa frase e' bloccata a mano su questa copia?
 *
 * @param int    $copia_id ID della copia tradotta.
 * @param string $impronta L'impronta da cercare.
 * @return bool
 */
if ( ! function_exists( 'mee_lang_blocco_c_e' ) ) {
	function mee_lang_blocco_c_e( $copia_id, $impronta ) {
		$blocchi = mee_lang_blocchi_leggi( $copia_id );
		return array_key_exists( trim( (string) $impronta ), $blocchi );
	}
}

/**
 * Riconosce le correzioni fatte a mano: si chiama DOPO che l'utente ha
 * salvato la copia dal pannello.
 *
 * Come funziona: per questa frase, la memoria sa cosa aveva scritto la
 * MACCHINA l'ultima volta. Se il testo che c'e' adesso nella copia e'
 * DIVERSO, l'ha cambiato una persona: si salva a mano (blocco nella tabella)
 * e si segna il blocco anche sulla copia. Se e' IDENTICO non si segna niente.
 *
 * Due guardie per non bloccare quello che non e' una correzione:
 * - il testo vuoto o di soli spazi non e' una correzione: non si segna;
 * - il testo IDENTICO all'originale non e' una correzione: e' la frase
 *   rimasta in italiano perche' non e' ancora stata tradotta (o perche' il
 *   traduttore per quella frase non ha cambiato niente). Senza questa
 *   guardia la PRIMA apertura del pannello bloccherebbe tutto il contenuto:
 *   un guasto grave, non un'ipotesi.
 *
 * Se non c'e' nessuna traduzione macchina in memoria non si segna niente: non
 * si puo' dire "l'utente ha corretto" senza sapere cosa c'era prima.
 *
 * Questa funzione e' chiamata con UNA frase per volta (il pannello gira sui
 * segmenti); accetta anche un array di frasi e in quel caso ne controlla una
 * per una, perche' una firma sola non deve costringere a scrivere due
 * funzioni. Se le si passa un CONTENUTO INTERO (piu' di un pezzo di testo) non
 * segna niente: l'impronta di un contenuto intero non si ritroverebbe mai al
 * momento del "rifai", e un blocco che non protegge niente e' peggio di nessun
 * blocco. Per questo `memoria.php` si serve di `segmenti.php`: nell'ordine
 * vero del plugin (mee-lang.php) i segmenti vengono caricati prima.
 *
 * @param int          $copia_id        ID della copia tradotta.
 * @param string|array $originale       La frase di partenza (o l'elenco).
 * @param string       $lingua_da       Codice lingua di partenza.
 * @param string       $lingua_a        Codice lingua di arrivo.
 * @param string|array $tradotto_adesso Il testo che c'e' adesso nella copia.
 * @param int          $post_id         ID del post su cui scrivere il meta (0 = la copia).
 * @return bool true se ha segnato ALMENO una correzione.
 */
if ( ! function_exists( 'mee_lang_segnare_correzioni' ) ) {
	function mee_lang_segnare_correzioni( $copia_id, $originale, $lingua_da, $lingua_a, $tradotto_adesso, $post_id = 0 ) {
		$copia_id  = (int) $copia_id;
		$lingua_da = (string) $lingua_da;
		$lingua_a  = (string) $lingua_a;
		$post_id   = (int) $post_id;
		if ( $post_id <= 0 ) {
			$post_id = $copia_id;
		}
		if ( $copia_id <= 0 || $post_id <= 0 || '' === $lingua_da || '' === $lingua_a ) {
			return false;
		}

		$originali = is_array( $originale ) ? array_values( $originale ) : array( $originale );
		$adesso    = is_array( $tradotto_adesso ) ? array_values( $tradotto_adesso ) : array( $tradotto_adesso );

		$segnate = 0;
		foreach ( $originali as $indice => $frase ) {
			if ( ! is_string( $frase ) || '' === trim( $frase ) ) {
				continue;
			}

			/* Il confronto si fa sempre con la frase allo stesso modo:
			   se manca la traduzione corrispondente si salta. */
			$testo_adesso = ( $adesso[ $indice ] ?? null );
			if ( ! is_string( $testo_adesso ) || '' === trim( $testo_adesso ) ) {
				continue;
			}

			/* Non e' una correzione: e' la frase ancora in italiano. */
			if ( trim( $testo_adesso ) === trim( $frase ) ) {
				continue;
			}

			/* Se quello che arriva NON e' una frase sola ma un contenuto
			   intero (con dentro tag, commenti, piu' paragrafi) si salta: una
			   impronta calcolata sul contenuto intero non si ritroverebbe MAI
			   al momento del "rifai", e il blocco sarebbe inutile oltre che
			   ingannevole. Meglio non segnare niente che segnare un blocco che
			   non protegge niente. */
			if ( count( mee_lang_segmenti_da_tradurre( $frase ) ) > 1 ) {
				continue;
			}

			$in_memoria = mee_lang_memoria_cerca( $frase, $lingua_da, $lingua_a );
			if ( ! is_array( $in_memoria ) ) {
				/* Nessuna traduzione macchina nota: non si puo' dire che
				   l'utente ha corretto. */
				continue;
			}

			if ( trim( (string) $in_memoria['tradotto'] ) === trim( $testo_adesso ) ) {
				continue; /* identico a quello della macchina: niente da segnare */
			}

			$impronta = mee_lang_impronta_testo( $frase, $lingua_da, $lingua_a );
			mee_lang_memoria_salva_a_mano( $frase, $lingua_da, $lingua_a, $testo_adesso );
			mee_lang_blocco_segna( $post_id, $impronta, $testo_adesso );
			$segnate++;
		}

		return $segnate > 0;
	}
}
