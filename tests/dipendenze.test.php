<?php
/**
 * La mappa delle dipendenze (tests/dipendenze.json) deve restare vera.
 *
 * (a) ogni file di includes/ e assets/ e' catturato da almeno una chiave
 *     robot:* o da php:tutte: un file nuovo senza padrone non puo' passare;
 * (b) ogni glob della mappa cattura almeno un file (niente pattern morti);
 * (c) il JSON e' valido e ogni contratto 1-20 ha la sua chiave.
 *
 * Se un file nuovo non e' coperto, la prova fallisce ELENCANDOLO.
 */

$radice = dirname( __DIR__ );
$mappa_file = __DIR__ . '/dipendenze.json';
$ko = 0;

function ok( $cond, $desc ) {
	global $ko;
	if ( $cond ) {
		echo "  ok   $desc\n";
	} else {
		echo "  SBAGLIATO $desc\n";
		$ko++;
	}
}

function glob_regex( $g ) {
	$r = preg_quote( $g, '#' );
	$r = str_replace( '\*\*', '.*', $r );
	$r = str_replace( '\*', '[^/]*', $r );
	$r = str_replace( '\?', '[^/]', $r );
	return '#^' . $r . '$#';
}

function file_progetto( $radice ) {
	$escludi = array( '.git', 'node_modules', 'vendor', '.sweet-search', '.aider.tags.cache.v4' );
	$dir     = new RecursiveDirectoryIterator( $radice, FilesystemIterator::SKIP_DOTS );
	$filtro  = new RecursiveCallbackFilterIterator(
		$dir,
		function ( $f ) use ( $escludi ) {
			$n = $f->getFilename();
			if ( $f->isDir() ) {
				if ( in_array( $n, $escludi, true ) ) {
					return false;
				}
				if ( 0 === strpos( $n, '_tmp' ) ) {
					return false;
				}
			}
			return true;
		}
	);
	$out = array();
	foreach ( new RecursiveIteratorIterator( $filtro ) as $f ) {
		if ( $f->isFile() ) {
			$out[] = str_replace( '\\', '/', substr( $f->getPathname(), strlen( $radice ) + 1 ) );
		}
	}
	sort( $out );
	return $out;
}

/* Una fetta "file#comune" o "file#N" (N da 1 a 19): il file deve esistere. */
function fetta_valida( $g, $radice ) {
	$parti = explode( '#', $g, 2 );
	if ( ! is_file( $radice . '/' . $parti[0] ) ) {
		return false;
	}
	if ( 'comune' === $parti[1] ) {
		return true;
	}
	/* [17/11/2026] fetta per funzione di un file PHP: file#senza:funzione1,funzione2 oppure file#solo:funzione */
	/* [20/11/2026] file#senza-carica: il file senza le righe mee_lang_carica() (vedi tests/prova.sh) */
	return 'senza-carica' === $parti[1] || 0 === strpos( $parti[1], 'senza:' ) || 0 === strpos( $parti[1], 'solo:' ) || ( ctype_digit( $parti[1] ) && (int) $parti[1] >= 1 && (int) $parti[1] <= 20 );
}

function glob_espandi( $g, $files ) {
	$re  = glob_regex( $g );
	$out = array();
	foreach ( $files as $f ) {
		if ( preg_match( $re, $f ) ) {
			$out[] = $f;
		}
	}
	return $out;
}

echo "== la mappa delle dipendenze ==\n";
$grezzo = is_readable( $mappa_file ) ? (string) file_get_contents( $mappa_file ) : '';
$mappa  = json_decode( $grezzo, true );
ok( '' !== $grezzo, 'tests/dipendenze.json esiste e non e\' vuoto' );
ok( is_array( $mappa ), 'tests/dipendenze.json e\' un JSON valido' );
if ( ! is_array( $mappa ) ) {
	echo "\n1 prove SBAGLIATE\n";
	exit( 1 );
}

/* (c) ogni contratto 1-20 ha la sua chiave, salvo quelli RITIRATI (tolti dal bilingue gratuito con il riquadro dell'editor: 14, 16, 18, 19, 20). */
$ritirati = array( 14, 16, 18, 19, 20 );
$mancanti = array();
for ( $n = 1; $n <= 20; $n++ ) {
	if ( in_array( $n, $ritirati, true ) ) {
		continue;
	}
	if ( ! array_key_exists( 'robot:' . $n, $mappa ) ) {
		$mancanti[] = 'robot:' . $n;
	}
}
ok( ! $mancanti, 'ogni contratto 1-20 non ritirato ha la sua chiave' . ( $mancanti ? ' (mancano: ' . implode( ', ', $mancanti ) . ')' : '' ) );
ok( ! array_key_exists( 'robot:14', $mappa ) && ! array_key_exists( 'robot:16', $mappa ) && ! array_key_exists( 'robot:18', $mappa ), 'i contratti ritirati non hanno piu' . "'" . ' una chiave' );

$files = file_progetto( $radice );

/* (b) ogni glob cattura almeno un file. */
echo "== nessun glob morto ==\n";
$morti = array();
foreach ( $mappa as $chiave => $globs ) {
	if ( ! is_array( $globs ) ) {
		$morti[] = $chiave . ' (non e\' una lista)';
		continue;
	}
	foreach ( $globs as $g ) {
		if ( ! is_string( $g ) || '' === $g ) {
			$morti[] = $chiave . ' (glob vuoto)';
			continue;
		}
		if ( false !== strpos( $g, '#' ) ) {
			if ( ! fetta_valida( $g, $radice ) ) {
				$morti[] = $chiave . ': ' . $g . ' (fetta non valida)';
			}
			continue;
		}
		if ( ! glob_espandi( $g, $files ) ) {
			$morti[] = $chiave . ': ' . $g;
		}
	}
}
ok( ! $morti, 'ogni glob della mappa cattura almeno un file' );
foreach ( $morti as $m ) {
	echo "       morto: $m\n";
}

/* (a) ogni file di includes/ e assets/ ha un padrone. */
echo "== ogni file di includes/ e assets/ e' coperto ==\n";
$coperti = array();
foreach ( $mappa as $chiave => $globs ) {
	if ( ! is_array( $globs ) ) {
		continue;
	}
	$prova_robot = ( 0 === strpos( $chiave, 'robot:' ) );
	if ( ! $prova_robot && 'php:tutte' !== $chiave ) {
		continue;
	}
	$da_guardare = $globs;
	if ( $prova_robot && isset( $mappa['_comuni'] ) && is_array( $mappa['_comuni'] ) ) {
		$da_guardare = array_merge( $da_guardare, $mappa['_comuni'] );
	}
	foreach ( $da_guardare as $g ) {
		if ( false !== strpos( $g, '#' ) ) {
			$coperti[ substr( $g, 0, strpos( $g, '#' ) ) ] = true;
			continue;
		}
		foreach ( glob_espandi( $g, $files ) as $f ) {
			$coperti[ $f ] = true;
		}
	}
}

$tracciati = array();
$uscita    = array();
exec( 'git -C ' . escapeshellarg( $radice ) . ' ls-files -- includes assets 2>/dev/null', $uscita );
foreach ( $uscita as $f ) {
	$f = trim( $f );
	if ( '' !== $f ) {
		$tracciati[] = $f;
	}
}
$scoperti = array();
foreach ( $tracciati as $f ) {
	if ( ! isset( $coperti[ $f ] ) ) {
		$scoperti[] = $f;
	}
}
sort( $scoperti );
ok( ! $scoperti, 'ogni file di includes/ e assets/ e\' catturato da robot:* o php:tutte (' . count( $tracciati ) . ' file tracciati)' );
foreach ( $scoperti as $f ) {
	echo "       scoperto: $f\n";
}

/* (d) ogni contratto 1-20 ha il suo marcatore nel JS, o e' conservativo (informazione, non errore). */
echo "== le fette di tests/robot-bottoni.js ==\n";
$righe_js = is_readable( $radice . '/tests/robot-bottoni.js' ) ? explode( "\n", (string) file_get_contents( $radice . '/tests/robot-bottoni.js' ) ) : array();
ok( ! empty( $righe_js ), 'tests/robot-bottoni.js e\' leggibile' );
$con_marcatore = array();
foreach ( $righe_js as $riga ) {
	if ( preg_match( '#^\s*(/\*\s*|//\s*contratto\s+)([0-9]+)[.\s\[]#', $riga, $m ) ) {
		$con_marcatore[ (int) $m[2] ] = true;
	}
}
for ( $n = 1; $n <= 20; $n++ ) {
	if ( isset( $con_marcatore[ $n ] ) ) {
		ok( true, "marcatore del contratto $n trovato" );
	} else {
		ok( true, "contratto $n senza marcatore: fetta conservativa (tutto il file)" );
	}
}

echo "\n" . ( 0 === $ko ? "TUTTO VERDE\n" : "$ko prove SBAGLIATE\n" );
exit( 0 === $ko ? 0 : 1 );
