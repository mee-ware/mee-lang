<?php
/**
 * Arbitro per la memoria delle traduzioni di mee-lang (includes/memoria.php).
 *
 * PHP puro, come le altre prove del plugin: WordPress NON si carica. Al suo
 * posto c'e' un `$wpdb` finto scritto a mano (classe wpdb_finto, in fondo al
 * file) e quattro funzioni finte (`get_post_meta`, `update_post_meta`,
 * `current_time`, `dbDelta`). Il finto risponde a `prepare`, `get_row`,
 * `get_var`, `insert`, `update`, `delete` e tiene i dati in memoria.
 *
 * La prova che comanda su tutte e' la n.3: `mee_lang_memoria_salva()` non deve
 * MAI sovrascrivere una riga `a_mano = 1`. E' la promessa fatta all'utente
 * ("quello che ho scritto io non me lo tocca nessuno"), e se cade quella cade
 * la fiducia: nessuno usa piu' il pulsante "traduci".
 *
 * Le altre prove coprono i modi in cui una cache si rompe: l'impronta che
 * cambia per uno spazio in piu' (si ripaga la stessa frase), le lingue che si
 * mescolano, il database che non risponde (non si deve morire), una correzione
 * a mano che non viene riconosciuta (e allora la macchina la cancella).
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['__prefix']        = 'wp_';
$GLOBALS['__tabella_sql']   = '';
$GLOBALS['__meta']          = array();
$GLOBALS['__ora']           = '2026-10-08 12:00:00';
$GLOBALS['__fallisci']      = '';   /* 'insert', 'update', 'delete', 'get_var', 'get_row' */
$GLOBALS['__tabelle']       = array();

/**
 * Il WordPress finto: le poche funzioni che servono a memoria.php.
 */
function get_post_meta( $id, $chiave, $singolo = false ) {
	$id = (int) $id;
	if ( ! isset( $GLOBALS['__meta'][ $id ][ $chiave ] ) ) {
		return $singolo ? '' : array();
	}
	$valore = $GLOBALS['__meta'][ $id ][ $chiave ];
	return $singolo ? $valore : array( $valore );
}
function update_post_meta( $id, $chiave, $valore ) {
	$GLOBALS['__meta'][ (int) $id ][ (string) $chiave ] = $valore;
	return true;
}
function delete_post_meta( $id, $chiave ) {
	unset( $GLOBALS['__meta'][ (int) $id ][ (string) $chiave ] );
	return true;
}
function current_time( $tipo = 'mysql' ) {
	return (string) $GLOBALS['__ora'];
}
function dbDelta( $sql ) {
	$GLOBALS['__tabella_sql'] = (string) $sql;
	if ( false !== strpos( (string) $sql, 'CREATE TABLE' ) ) {
		return array( 'wp_mee_lang_stringhe' => 'Created table' );
	}
	return array();
}

if ( ! defined( 'ARRAY_A' ) ) { define( 'ARRAY_A', 'ARRAY_A' ); }

/* La memoria si serve dei segmenti per riconoscere una frase sola da un
   contenuto intero: nell'ordine vero del plugin (mee-lang.php) segmenti.php
   viene caricato prima. */
require __DIR__ . '/../includes/segmenti.php';
require __DIR__ . '/../includes/memoria.php';

$ko = 0;
function ok( $cond, $desc ) { global $ko; if ( $cond ) { echo "  ok   $desc\n"; } else { echo "  NO   $desc\n"; $ko++; } }

/**
 * Il `$wpdb` finto. Tiene una tabella per nome: `array( id => riga )`.
 * `prepare()` fa il lavoro vero (sostituisce i segnaposto) cosi' le query si
 * possono guardare come le manderebbe WordPress.
 */
class wpdb_finto {

	public $prefix = 'wp_';
	public $insert_id = 0;
	public $ultima_query = '';
	public $query_fatte = array();

	public function get_charset_collate() {
		return 'DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci';
	}

	public function prepare( $query, ...$args ) {
		if ( 1 === count( $args ) && is_array( $args[0] ) ) {
			$args = $args[0];
		}
		$pezzi = preg_split( '/(%[sdfi])/', (string) $query, -1, PREG_SPLIT_DELIM_CAPTURE );
		$fuori = '';
		$quale = 0;
		foreach ( $pezzi as $pezzo ) {
			if ( '%s' === $pezzo ) {
				$valore = isset( $args[ $quale ] ) ? (string) $args[ $quale ] : '';
				$quale++;
				$fuori .= "'" . str_replace( "'", "''", $valore ) . "'";
				continue;
			}
			if ( '%d' === $pezzo || '%i' === $pezzo ) {
				$valore = isset( $args[ $quale ] ) ? $args[ $quale ] : 0;
				$quale++;
				$fuori .= (string) (int) $valore;
				continue;
			}
			if ( '%f' === $pezzo ) {
				$valore = isset( $args[ $quale ] ) ? $args[ $quale ] : 0;
				$quale++;
				$fuori .= (string) (float) $valore;
				continue;
			}
			$fuori .= $pezzo;
		}
		$this->ultima_query = $fuori;
		return $fuori;
	}

	/** Da dove viene la query: il nome della tabella dentro FROM/INTO/UPDATE. */
	private function tabella( $query ) {
		if ( preg_match( '/\b(?:FROM|INTO|UPDATE)\s+([a-zA-Z0-9_]+)/i', (string) $query, $trovato ) ) {
			return $trovato[1];
		}
		return '';
	}

	/** Le condizioni di una UPDATE/DELETE: `array( colonna => valore )`. */
	private function condizioni( $query ) {
		$fuori = array();
		if ( preg_match( '/\bWHERE\s+(.+?)(?:\s+LIMIT\b|\s*$)/is', (string) $query, $trovato ) ) {
			foreach ( explode( ' AND ', $trovato[1] ) as $pezzo ) {
				if ( preg_match( '/^\s*([a-zA-Z0-9_]+)\s*=\s*(?:\'(.*)\'|([0-9]+))\s*$/s', $pezzo, $coppia ) ) {
					$fuori[ $coppia[1] ] = ( '' !== ( $coppia[2] ?? '' ) ) ? $coppia[2] : ( $coppia[3] ?? '' );
				}
			}
		}
		return $fuori;
	}

	public function get_row( $query, $modo = null ) {
		$this->query_fatte[] = $query;
		/* WordPress: false se la query non e' andata a buon fine, null se non
		   c'e' nessuna riga. Sono due cose diverse e il codice le distingue. */
		if ( 'get_row' === $GLOBALS['__fallisci'] ) { return false; }

		$tabella = $this->tabella( $query );
		$dove    = $this->condizioni( $query );
		foreach ( ( $GLOBALS['__tabelle'][ $tabella ] ?? array() ) as $riga ) {
			$va_bene = true;
			foreach ( $dove as $colonna => $valore ) {
				if ( (string) ( $riga[ $colonna ] ?? '' ) !== (string) $valore ) { $va_bene = false; }
			}
			if ( $va_bene ) { return $riga; }
		}
		return null;
	}

	public function get_var( $query ) {
		$this->query_fatte[] = $query;
		if ( 'get_var' === $GLOBALS['__fallisci'] ) { return null; }

		/* [7/11/2026] La creazione della tabella adesso chiede a WordPress se la
		   tabella c'e' (SHOW TABLES LIKE): il finto risponde come il database. */
		if ( false !== stripos( (string) $query, 'SHOW TABLES LIKE' ) ) {
			$nome = trim( str_replace( "'", '', substr( (string) $query, stripos( (string) $query, 'SHOW TABLES LIKE' ) + 17 ) ) );
			return isset( $GLOBALS['__tabelle'][ $nome ] ) ? $nome : null;
		}

		$tabella = $this->tabella( $query );
		$righe   = $GLOBALS['__tabelle'][ $tabella ] ?? array();

		if ( false !== stripos( (string) $query, 'COUNT(*)' ) ) {
			return count( $righe );
		}

		$dove = $this->condizioni( $query );
		$colonna = 'id';
		if ( preg_match( '/SELECT\s+([a-zA-Z0-9_]+)/i', (string) $query, $trovato ) ) {
			$colonna = $trovato[1];
		}
		foreach ( $righe as $riga ) {
			$va_bene = true;
			foreach ( $dove as $c => $v ) {
				if ( (string) ( $riga[ $c ] ?? '' ) !== (string) $v ) { $va_bene = false; }
			}
			if ( $va_bene ) { return $riga[ $colonna ] ?? null; }
		}
		return null;
	}

	public function insert( $tabella, $dati, $formati = null ) {
		$this->query_fatte[] = 'INSERT ' . $tabella;
		if ( 'insert' === $GLOBALS['__fallisci'] ) { return false; }

		/* L'INDICE UNICO su impronta: se c'e' gia' una riga con la stessa
		   impronta, il database VERO rifiuta l'inserimento e torna false. Il
		   finto fa lo stesso, se no la prova del blocco a mano passerebbe per
		   il motivo sbagliato (due righe invece di zero scritture). */
		if ( isset( $dati['impronta'] ) ) {
			foreach ( ( $GLOBALS['__tabelle'][ $tabella ] ?? array() ) as $riga ) {
				if ( (string) ( $riga['impronta'] ?? '' ) === (string) $dati['impronta'] ) {
					return false;
				}
			}
		}

		if ( ! isset( $GLOBALS['__tabelle'][ $tabella ] ) ) { $GLOBALS['__tabelle'][ $tabella ] = array(); }
		$id = 1;
		if ( ! empty( $GLOBALS['__tabelle'][ $tabella ] ) ) {
			$id = max( array_map( 'intval', array_keys( $GLOBALS['__tabelle'][ $tabella ] ) ) ) + 1;
		}
		$riga         = $dati;
		$riga['id']   = $id;
		$GLOBALS['__tabelle'][ $tabella ][ $id ] = $riga;
		$this->insert_id = $id;
		return 1;
	}

	public function update( $tabella, $dati, $dove, $formati = null, $formati_dove = null ) {
		$this->query_fatte[] = 'UPDATE ' . $tabella;
		if ( 'update' === $GLOBALS['__fallisci'] ) { return false; }

		if ( ! isset( $GLOBALS['__tabelle'][ $tabella ] ) ) { return 0; }
		$quante = 0;
		foreach ( $GLOBALS['__tabelle'][ $tabella ] as $id => $riga ) {
			$va_bene = true;
			foreach ( (array) $dove as $colonna => $valore ) {
				if ( (string) ( $riga[ $colonna ] ?? '' ) !== (string) $valore ) { $va_bene = false; }
			}
			if ( ! $va_bene ) { continue; }
			foreach ( (array) $dati as $colonna => $valore ) {
				$GLOBALS['__tabelle'][ $tabella ][ $id ][ $colonna ] = $valore;
			}
			$quante++;
		}
		return $quante;
	}

	public function delete( $tabella, $dove, $formati = null ) {
		$this->query_fatte[] = 'DELETE ' . $tabella;
		if ( 'delete' === $GLOBALS['__fallisci'] ) { return false; }

		if ( ! isset( $GLOBALS['__tabelle'][ $tabella ] ) ) { return 0; }
		$quante = 0;
		foreach ( $GLOBALS['__tabelle'][ $tabella ] as $id => $riga ) {
			$va_bene = true;
			foreach ( (array) $dove as $colonna => $valore ) {
				if ( (string) ( $riga[ $colonna ] ?? '' ) !== (string) $valore ) { $va_bene = false; }
			}
			if ( ! $va_bene ) { continue; }
			unset( $GLOBALS['__tabelle'][ $tabella ][ $id ] );
			$quante++;
		}
		return $quante;
	}
}

$wpdb = new wpdb_finto();
$GLOBALS['__tabelle']['wp_mee_lang_stringhe'] = array();

/**
 * Un mondo finto nuovo di zecca: tabella vuota, meta vuoti, nessun guasto.
 */
function azzera() {
	$GLOBALS['__tabelle']['wp_mee_lang_stringhe'] = array();
	$GLOBALS['__meta']      = array();
	$GLOBALS['__fallisci']  = '';
	$GLOBALS['__tabella_sql'] = '';
}
function righe() {
	return $GLOBALS['__tabelle']['wp_mee_lang_stringhe'];
}

/* ---------------------------------------------------------------- *
 * 1. La tabella: si crea con dbDelta, con le colonne giuste        *
 * ---------------------------------------------------------------- */
echo "la tabella\n";

$esito_tabella = mee_lang_memoria_crea_tabella();
ok( true === $esito_tabella, 'la tabella si crea e la funzione dice true' );
$sql = $GLOBALS['__tabella_sql'];
ok( false !== strpos( $sql, 'CREATE TABLE wp_mee_lang_stringhe' ), 'il nome della tabella viene dal prefisso di $wpdb (wp_)' );
ok( false !== strpos( $sql, 'impronta char(32)' ), 'la colonna impronta e\' char(32)' );
ok( false !== strpos( $sql, 'UNIQUE KEY impronta (impronta)' ), 'c\'e\' l\'indice UNICO su impronta' );
ok( false !== strpos( $sql, 'a_mano tinyint(1)' ), 'la colonna a_mano e\' tinyint(1)' );
ok( false !== strpos( $sql, 'DEFAULT CHARACTER SET utf8mb4' ), 'charset e collation vengono da get_charset_collate()' );
ok( false !== strpos( $sql, 'PRIMARY KEY  (id)' ), 'la chiave primaria e\' scritta come la vuole dbDelta (due spazi)' );

mee_lang_memoria_crea_tabella();
ok( true === mee_lang_memoria_crea_tabella(), 'si puo\' chiamare cento volte: e\' idempotente' );

/* ---------------------------------------------------------------- *
 * 2. L'impronta: stabile, e cambia solo quando deve cambiare       *
 * ---------------------------------------------------------------- */
echo "l'impronta\n";

$impronta = mee_lang_impronta_testo( 'Ciao mondo', 'it', 'en' );
ok( is_string( $impronta ) && 32 === strlen( $impronta ), 'l\'impronta e\' un md5 (32 caratteri)' );
ok( $impronta === mee_lang_impronta_testo( 'Ciao mondo', 'it', 'en' ), 'la stessa frase da\' la stessa impronta (stabile)' );
ok( $impronta !== mee_lang_impronta_testo( 'Ciao Mondi', 'it', 'en' ), 'cambiando UNA lettera l\'impronta cambia' );
ok( $impronta === mee_lang_impronta_testo( 'Ciao   mondo', 'it', 'en' ), 'con gli spazi in piu\' l\'impronta NON cambia (non si ripaga la stessa frase)' );
ok( $impronta === mee_lang_impronta_testo( "  Ciao mondo\n", 'it', 'en' ), 'nemmeno con spazi in testa e in coda' );
ok( $impronta !== mee_lang_impronta_testo( 'Ciao mondo', 'it', 'de' ), 'LA CHIAVE CAMBIA FRA en E de: le lingue non si mescolano' );
ok( $impronta !== mee_lang_impronta_testo( 'Ciao mondo', 'en', 'it' ), 'e cambia anche al contrario (da/a contano tutti e due)' );
ok( mee_lang_impronta_testo( 'ab', 'c', 'x' ) !== mee_lang_impronta_testo( 'a', 'bc', 'x' ), 'il separatore conta: senza, due testi diversi darebbero la stessa impronta' );

/* ---------------------------------------------------------------- *
 * 3. Salvo e ricerco                                               *
 * ---------------------------------------------------------------- */
echo "salvo e ricerco\n";

azzera();
ok( true === mee_lang_memoria_salva( 'Ciao mondo', 'it', 'en', 'Hello world' ), 'la macchina salva una traduzione' );
$trovata = mee_lang_memoria_cerca( 'Ciao mondo', 'it', 'en' );
ok( is_array( $trovata ) && $trovata['tradotto'] === 'Hello world', 'e si ritrova identica' );
ok( is_array( $trovata ) && false === $trovata['a_mano'], 'una traduzione della macchina NON e\' a_mano' );
ok( count( righe() ) === 1, 'in tabella c\'e\' una riga sola' );
$tutte = righe();
$riga  = reset( $tutte );
ok( (string) $riga['lingua_da'] === 'it' && (string) $riga['lingua_a'] === 'en', 'la riga tiene le due lingue' );
ok( (string) $riga['originale'] === 'Ciao mondo', 'la riga tiene il testo di partenza' );
ok( (string) $riga['aggiornata'] === '2026-10-08 12:00:00', 'la riga tiene la data' );

/* La seconda volta si aggiorna, non si duplica. */
ok( true === mee_lang_memoria_salva( 'Ciao mondo', 'it', 'en', 'Hello world again' ), 'la seconda volta si aggiorna' );
ok( count( righe() ) === 1, 'e NON nasce una seconda riga (l\'indice unico su impronta)' );
ok( mee_lang_memoria_cerca( 'Ciao mondo', 'it', 'en' )['tradotto'] === 'Hello world again', 'e in tabella c\'e\' l\'ultima traduzione' );

/* ---------------------------------------------------------------- *
 * 4. LA PROVA PIU' IMPORTANTE: il blocco a mano non si tocca       *
 * ---------------------------------------------------------------- */
echo "il blocco a mano\n";

azzera();
mee_lang_memoria_salva_a_mano( 'Ciao mondo', 'it', 'en', 'Hello world (scritto da me)' );
$dopo_a_mano = mee_lang_memoria_cerca( 'Ciao mondo', 'it', 'en' );
ok( is_array( $dopo_a_mano ) && true === $dopo_a_mano['a_mano'], 'una traduzione a mano e\' segnata a_mano = 1' );

$salvato = mee_lang_memoria_salva( 'Ciao mondo', 'it', 'en', 'LA MACCHINA VUOLE SOVRASCRIVERE' );
ok( false === $salvato, 'LA MACCHINA NON SOVRASCRIVE: mee_lang_memoria_salva() torna false' );
$ancora = mee_lang_memoria_cerca( 'Ciao mondo', 'it', 'en' );
ok( is_array( $ancora ) && $ancora['tradotto'] === 'Hello world (scritto da me)', 'il testo scritto a mano e\' rimasto INTATTO' );
ok( is_array( $ancora ) && true === $ancora['a_mano'], 'e la riga e\' ancora bloccata' );
ok( count( righe() ) === 1, 'non e\' nata una seconda riga' );

/* Se invece la riga a mano non esiste, la macchina scrive: il blocco non
   deve bloccare tutto. */
azzera();
ok( true === mee_lang_memoria_salva( 'Ciao mondo', 'it', 'en', 'Hello' ), 'senza nessuna riga a mano, la macchina salva normalmente' );

/* E `salva_a_mano()` FORZA anche su una riga a mano che c'era gia'. */
azzera();
mee_lang_memoria_salva_a_mano( 'Ciao mondo', 'it', 'en', 'Prima versione mia' );
ok( true === mee_lang_memoria_salva_a_mano( 'Ciao mondo', 'it', 'en', 'Seconda versione mia' ), 'salva_a_mano() FORZA il salvataggio su una riga gia\' bloccata' );
ok( mee_lang_memoria_cerca( 'Ciao mondo', 'it', 'en' )['tradotto'] === 'Seconda versione mia', 'e la riga prende la versione nuova' );
ok( count( righe() ) === 1, 'sempre una riga sola' );

/* E `salva_a_mano()` scrive anche su una riga della macchina. */
azzera();
mee_lang_memoria_salva( 'Ciao mondo', 'it', 'en', 'Hello (macchina)' );
ok( true === mee_lang_memoria_salva_a_mano( 'Ciao mondo', 'it', 'en', 'Hello (mio)' ), 'salva_a_mano() scrive anche sopra una riga della macchina' );
$misto = mee_lang_memoria_cerca( 'Ciao mondo', 'it', 'en' );
ok( is_array( $misto ) && true === $misto['a_mano'] && $misto['tradotto'] === 'Hello (mio)', 'e la riga diventa bloccata' );

/* ---------------------------------------------------------------- *
 * 5. Quello che non c'e' torna false, non null                     *
 * ---------------------------------------------------------------- */
echo "quello che non c'e'\n";

azzera();
ok( false === mee_lang_memoria_cerca( 'Mai vista', 'it', 'en' ), 'una frase mai vista torna false (non null, non array vuoto)' );
mee_lang_memoria_salva( 'Ciao mondo', 'it', 'en', 'Hello world' );
ok( false === mee_lang_memoria_cerca( 'Ciao mondo', 'it', 'de' ), 'la stessa frase in un\'altra lingua NON si trova: le lingue non si mescolano' );
ok( false === mee_lang_memoria_cerca( '', 'it', 'en' ), 'un testo vuoto non si trova' );

/* Una riga salvata con la traduzione vuota si ritrova come ARRAY con dentro
   la stringa vuota, non come false: "non c'e'" e "c'e' ma e' vuota" sono due
   cose diverse, e chi chiama le deve poter distinguere. */
mee_lang_memoria_salva( 'Frase senza traduzione', 'it', 'en', '' );
$vuota = mee_lang_memoria_cerca( 'Frase senza traduzione', 'it', 'en' );
ok( is_array( $vuota ) && '' === $vuota['tradotto'], 'una traduzione vuota si ritrova come array con la stringa vuota, non come false' );

/* ---------------------------------------------------------------- *
 * 6. Dimenticare                                                   *
 * ---------------------------------------------------------------- */
echo "dimenticare\n";

azzera();
mee_lang_memoria_salva( 'Ciao mondo', 'it', 'en', 'Hello world' );
ok( true === mee_lang_memoria_dimentica( 'Ciao mondo', 'it', 'en' ), 'dimentica cancella' );
ok( false === mee_lang_memoria_cerca( 'Ciao mondo', 'it', 'en' ), 'dopo, la ricerca torna false' );
ok( count( righe() ) === 0, 'la tabella e\' vuota' );
ok( true === mee_lang_memoria_dimentica( 'Ciao mondo', 'it', 'en' ), 'dimenticare qualcosa che non c\'e\' non e\' un errore (zero righe)' );
ok( true === mee_lang_memoria_dimentica( 'Ciao mondo', 'it', 'en' ), 'dimenticare qualcosa che non c\'e\' non e\' un errore (zero righe)' );
ok( count( righe() ) === 0, 'e non cancella altro (la tabella resta vuota)' );

/* ---------------------------------------------------------------- *
 * 7. Quante frasi ci sono                                          *
 * ---------------------------------------------------------------- */
echo "quante\n";

azzera();
ok( 0 === mee_lang_memoria_quante(), 'senza righe e\' zero' );
mee_lang_memoria_salva( 'Uno', 'it', 'en', 'One' );
mee_lang_memoria_salva( 'Due', 'it', 'en', 'Two' );
mee_lang_memoria_salva( 'Tre', 'it', 'de', 'Drei' );
ok( 3 === mee_lang_memoria_quante(), 'con tre righe dice tre' );

$GLOBALS['__fallisci'] = 'get_var';
ok( 0 === mee_lang_memoria_quante(), 'se la query fallisce dice 0, non muore' );
$GLOBALS['__fallisci'] = '';

/* ---------------------------------------------------------------- *
 * 8. I blocchi sulla copia (post meta)                             *
 * ---------------------------------------------------------------- */
echo "i blocchi sulla copia\n";

azzera();
ok( array() === mee_lang_blocchi_leggi( 55 ), 'senza meta, l\'elenco dei blocchi e\' vuoto (non null)' );
$impronta_uno = mee_lang_impronta_testo( 'Ciao mondo', 'it', 'en' );
ok( true === mee_lang_blocco_segna( 55, $impronta_uno, 'Hello world' ), 'segno un blocco' );
ok( mee_lang_blocco_c_e( 55, $impronta_uno ), 'e c\'e\'' );
ok( mee_lang_blocchi_leggi( 55 )[ $impronta_uno ] === 'Hello world', 'e si legge con il suo testo' );

$impronta_due = mee_lang_impronta_testo( 'Buonasera', 'it', 'en' );
mee_lang_blocco_segna( 55, $impronta_due, 'Good evening' );
ok( count( mee_lang_blocchi_leggi( 55 ) ) === 2, 'un secondo blocco si AGGIUNGE, non cancella il primo' );
ok( mee_lang_blocco_c_e( 55, $impronta_uno ), 'il primo blocco c\'e\' ancora' );

mee_lang_blocco_segna( 55, $impronta_uno, 'Hello world (corretto)' );
ok( mee_lang_blocchi_leggi( 55 )[ $impronta_uno ] === 'Hello world (corretto)', 'segno di nuovo lo stesso: si aggiorna' );
ok( count( mee_lang_blocchi_leggi( 55 ) ) === 2, 'e la conta non cresce' );

ok( true === mee_lang_blocco_togli( 55, $impronta_uno ), 'tolgo un blocco' );
ok( false === mee_lang_blocco_c_e( 55, $impronta_uno ), 'e non c\'e\' piu\'' );
ok( mee_lang_blocco_c_e( 55, $impronta_due ), 'l\'altro blocco e\' rimasto' );
ok( false === mee_lang_blocco_togli( 55, $impronta_uno ), 'togliere un blocco che non c\'e\' torna false' );
ok( true === mee_lang_blocco_togli( 55, $impronta_due ), 'tolgo anche l\'ultimo' );
ok( array() === mee_lang_blocchi_leggi( 55 ), 'senza blocchi l\'elenco e\' vuoto' );

/* I blocchi stanno sulla copia: un'altra copia non li vede. */
mee_lang_blocco_segna( 55, $impronta_uno, 'Hello' );
ok( false === mee_lang_blocco_c_e( 56, $impronta_uno ), 'i blocchi di una copia non si vedono da un\'altra copia' );

/* Un ID senza senso non scrive niente. */
ok( false === mee_lang_blocco_segna( 0, $impronta_uno, 'x' ), 'un ID senza senso non segna niente' );
ok( false === mee_lang_blocco_segna( 55, '', 'x' ), 'un\'impronta vuota non si segna' );
ok( false === mee_lang_blocco_togli( 0, $impronta_uno ), 'un ID senza senso non toglie niente' );

/* ---------------------------------------------------------------- *
 * 9. Riconoscere le correzioni a mano                              *
 * ---------------------------------------------------------------- */
echo "le correzioni a mano\n";

azzera();
$frase = 'Ciao mondo';
mee_lang_memoria_salva( $frase, 'it', 'en', 'Hello world' );
$impronta_frase = mee_lang_impronta_testo( $frase, 'it', 'en' );

/* Il testo nella copia e' DIVERSO da quello della macchina: l'utente ha
   corretto. */
ok( true === mee_lang_segnare_correzioni( 70, $frase, 'it', 'en', 'Hello world (mio)' ), 'un testo diverso da quello della macchina si segna' );
$corretta = mee_lang_memoria_cerca( $frase, 'it', 'en' );
ok( is_array( $corretta ) && true === $corretta['a_mano'], 'la riga in memoria e\' diventata a_mano' );
ok( is_array( $corretta ) && $corretta['tradotto'] === 'Hello world (mio)', 'e in memoria c\'e\' il testo dell\'utente' );
ok( mee_lang_blocco_c_e( 70, $impronta_frase ), 'e il blocco e\' segnato anche sulla copia (post meta)' );
ok( mee_lang_blocchi_leggi( 70 )[ $impronta_frase ] === 'Hello world (mio)', 'con dentro il testo giusto' );
ok( false === mee_lang_memoria_salva( $frase, 'it', 'en', 'La macchina ci riprova' ), 'e da adesso la macchina non la tocca piu\'' );

/* La seconda volta, con il testo IDENTICO a quello della macchina, non si
   segna niente. */
azzera();
mee_lang_memoria_salva( $frase, 'it', 'en', 'Hello world' );
ok( false === mee_lang_segnare_correzioni( 70, $frase, 'it', 'en', 'Hello world' ), 'un testo IDENTICO a quello della macchina non si segna' );
$non_toccata = mee_lang_memoria_cerca( $frase, 'it', 'en' );
ok( is_array( $non_toccata ) && false === $non_toccata['a_mano'], 'la riga resta della macchina' );
ok( false === mee_lang_blocco_c_e( 70, $impronta_frase ), 'e sulla copia non si e\' segnato nessun blocco' );

/* Il testo ancora in italiano (identico all'originale) NON e' una correzione:
   senza questa guardia la prima apertura del pannello bloccherebbe tutto. */
azzera();
mee_lang_memoria_salva( $frase, 'it', 'en', 'Hello world' );
ok( false === mee_lang_segnare_correzioni( 70, $frase, 'it', 'en', $frase ), 'il testo ancora in italiano NON si segna (non e\' una correzione)' );
ok( false === mee_lang_blocco_c_e( 70, $impronta_frase ), 'e non si blocca niente' );

/* Se la macchina non ha mai tradotto quella frase, non si puo' dire che
   l'utente ha corretto. */
azzera();
ok( false === mee_lang_segnare_correzioni( 70, 'Frase mai tradotta', 'it', 'en', 'Qualcosa di diverso' ), 'senza traduzione macchina non si segna niente' );
ok( false === mee_lang_blocco_c_e( 70, mee_lang_impronta_testo( 'Frase mai tradotta', 'it', 'en' ) ), 'e nessun blocco nasce dal niente' );

/* Un testo vuoto non si segna. */
azzera();
mee_lang_memoria_salva( $frase, 'it', 'en', 'Hello world' );
ok( false === mee_lang_segnare_correzioni( 70, $frase, 'it', 'en', '' ), 'un testo vuoto non si segna' );
ok( false === mee_lang_segnare_correzioni( 70, '', 'it', 'en', 'x' ), 'una frase di partenza vuota non si segna' );
ok( false === mee_lang_segnare_correzioni( 0, $frase, 'it', 'en', 'x' ), 'un ID senza senso non segna niente' );

/* Se arriva un CONTENUTO INTERO invece di una frase sola, non si segna
   niente: una impronta calcolata sul contenuto intero non si ritroverebbe mai
   al momento del "rifai", e il blocco sarebbe inutile. Meglio zero blocchi
   che un blocco che non protegge niente. */
azzera();
$contenuto_intero = '<p>Ciao mondo</p><p>Buonasera a tutti</p>';
mee_lang_memoria_salva( $contenuto_intero, 'it', 'en', 'Hello world and good evening' );
ok( false === mee_lang_segnare_correzioni( 70, $contenuto_intero, 'it', 'en', 'Hello world and good evening (mio)' ), 'un contenuto intero non si segna come una frase sola' );
ok( false === mee_lang_blocco_c_e( 70, mee_lang_impronta_testo( $contenuto_intero, 'it', 'en' ) ), 'e non nasce un blocco inutile' );

/* Piu' frasi in un colpo solo: si chiama con un array. */
azzera();
mee_lang_memoria_salva( 'Prima', 'it', 'en', 'First' );
mee_lang_memoria_salva( 'Seconda', 'it', 'en', 'Second' );
$tante = mee_lang_segnare_correzioni( 70, array( 'Prima', 'Seconda' ), 'it', 'en', array( 'First (mio)', 'Second' ) );
ok( true === $tante, 'con due frasi, quella diversa si segna' );
ok( true === mee_lang_memoria_cerca( 'Prima', 'it', 'en' )['a_mano'], 'la prima e\' bloccata' );
ok( false === mee_lang_memoria_cerca( 'Seconda', 'it', 'en' )['a_mano'], 'la seconda no: era identica' );

/* ---------------------------------------------------------------- *
 * 10. Il database che non risponde: false, mai morire              *
 * ---------------------------------------------------------------- */
echo "il database che non risponde\n";

azzera();
$GLOBALS['__fallisci'] = 'insert';
ok( false === mee_lang_memoria_salva( 'Ciao mondo', 'it', 'en', 'Hello' ), 'se insert fallisce, salva torna false e non muore' );
ok( 0 === count( righe() ), 'e non e\' rimasta nessuna riga mezza scritta' );
ok( false === mee_lang_memoria_salva_a_mano( 'Ciao mondo', 'it', 'en', 'Hello' ), 'anche salva_a_mano torna false' );

$GLOBALS['__fallisci'] = 'update';
mee_lang_memoria_salva( 'Ciao mondo', 'it', 'en', 'Hello' );
$GLOBALS['__tabelle']['wp_mee_lang_stringhe'] = array();
$GLOBALS['__tabelle']['wp_mee_lang_stringhe'][1] = array(
	'id' => 1, 'impronta' => mee_lang_impronta_testo( 'Ciao mondo', 'it', 'en' ),
	'lingua_da' => 'it', 'lingua_a' => 'en', 'originale' => 'Ciao mondo',
	'tradotto' => 'Hello', 'a_mano' => 0, 'aggiornata' => '2026-10-08 12:00:00',
);
ok( false === mee_lang_memoria_salva( 'Ciao mondo', 'it', 'en', 'Hello again' ), 'se update fallisce, salva torna false e non muore' );

$GLOBALS['__fallisci'] = 'delete';
ok( false === mee_lang_memoria_dimentica( 'Ciao mondo', 'it', 'en' ), 'se delete fallisce, dimentica torna false e non muore' );

$GLOBALS['__fallisci'] = 'get_row';
ok( false === mee_lang_memoria_cerca( 'Ciao mondo', 'it', 'en' ), 'se la ricerca fallisce, cerca torna false e non muore' );

/* Se non si riesce a leggere com'e' la riga, NON si scrive: senza sapere se
   e' bloccata a mano, un inserimento calpesterebbe la promessa fatta
   all'utente. Le righe in tabella devono restare quelle di prima. */
$prima_dei_guasti = count( righe() );
ok( false === mee_lang_memoria_salva( 'Ciao mondo', 'it', 'en', 'Hello' ), 'se non si puo\' leggere la riga, salva non scrive a caso' );
ok( false === mee_lang_memoria_salva_a_mano( 'Ciao mondo', 'it', 'en', 'Hello' ), 'e nemmeno salva_a_mano scrive a caso' );
ok( count( righe() ) === $prima_dei_guasti, 'e in tabella non e\' cambiato niente' );
$GLOBALS['__fallisci'] = '';

/* ---------------------------------------------------------------- *
 * 11. Ogni query e' preparata                                      *
 * ---------------------------------------------------------------- */
echo "le query\n";

azzera();
$wpdb->query_fatte = array();
mee_lang_memoria_salva( 'Ciao mondo', 'it', 'en', 'Hello' );
mee_lang_memoria_cerca( 'Ciao mondo', 'it', 'en' );
mee_lang_memoria_quante();
$query = implode( "\n", $wpdb->query_fatte );
ok( false !== strpos( $query, "impronta = '".md5( 'Ciao mondo|it|en' )."'" ), 'l\'impronta entra nella query come valore preparato, fra apici' );
ok( false === strpos( $query, '%s' ), 'nella query finale non e\' rimasto nessun segnaposto di prepare' );

$GLOBALS['__tabelle']['wp_mee_lang_stringhe'] = array();
$wpdb->query_fatte = array();
mee_lang_memoria_quante();
ok( $wpdb->query_fatte === array( 'SELECT COUNT(*) FROM wp_mee_lang_stringhe' ), 'il conteggio e\' una query sola, senza valori da preparare' );

/* ---------------------------------------------------------------- *
 * 12. Testo multibyte: arabo, cinese, emoji                        *
 * ---------------------------------------------------------------- */
echo "multibyte\n";

azzera();
$arabo   = 'مرحبا بكم في المطعم';
$cinese  = '欢迎光临我们的餐厅 🍜';
ok( true === mee_lang_memoria_salva( $arabo, 'it', 'en', 'Welcome to our restaurant' ), 'si salva una frase in arabo' );
ok( true === mee_lang_memoria_salva( $cinese, 'it', 'en', 'Welcome 🍜' ), 'si salva una frase in cinese con emoji' );
$letto_arabo = mee_lang_memoria_cerca( $arabo, 'it', 'en' );
ok( is_array( $letto_arabo ) && $letto_arabo['tradotto'] === 'Welcome to our restaurant', 'l\'arabo si ritrova identico' );
$letto_cinese = mee_lang_memoria_cerca( $cinese, 'it', 'en' );
ok( is_array( $letto_cinese ) && $letto_cinese['tradotto'] === 'Welcome 🍜', 'il cinese con l\'emoji si ritrova identico' );
ok( 2 === mee_lang_memoria_quante(), 'e le righe sono due' );
$riga_araba = null;
foreach ( righe() as $r ) { if ( $r['tradotto'] === 'Welcome to our restaurant' ) { $riga_araba = $r; } }
ok( null !== $riga_araba && $riga_araba['originale'] === $arabo, 'il testo arabo in tabella e\' quello vero, non mozzato' );

echo $ko === 0 ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( $ko === 0 ? 0 : 1 );
