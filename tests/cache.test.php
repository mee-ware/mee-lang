<?php
/**
 * La cache di tests/prova.sh non deve mai mentire.
 *
 * Si usa una copia usa e getta del progetto (git init) con una mappa minima e
 * una prova finta, e la cache in una cartella temporanea (PROVA_MAPPA e
 * PROVA_CACHE). Casi:
 *   (a) prima esecuzione: RIFARE;
 *   (b) cache verde e nessuna modifica: PASSATA;
 *   (c) un byte cambiato nel file dichiarato: RIFARE;
 *   (d) esito rosso in cache: ancora RIFARE (la cache non e' verde);
 *   (e) modifica di un file NON dichiarato: resta PASSATA.
 * Poi si toglie il confronto dell'impronta su una copia di prova.sh e si
 * controlla che la prova sbagli (PASSATA invece di RIFARE): se non sbaglia,
 * questo test non sa difendere la cache e diventa rosso.
 */

$radice    = dirname( __DIR__ );
$prova_ori = __DIR__ . '/prova.sh';
$ko        = 0;

function ok( $cond, $desc ) {
	global $ko;
	if ( $cond ) {
		echo "  ok   $desc\n";
	} else {
		echo "  SBAGLIATO $desc\n";
		$ko++;
	}
}

function rimuovi( $dir ) {
	if ( ! is_dir( $dir ) ) {
		return;
	}
	$it = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::CHILD_FIRST
	);
	foreach ( $it as $f ) {
		if ( $f->isDir() ) {
			@rmdir( $f->getPathname() );
		} else {
			@unlink( $f->getPathname() );
		}
	}
	@rmdir( $dir );
}

function esegui_elenco( $script, $tmp, $cache ) {
	$cmd = 'PROVA_MAPPA=' . escapeshellarg( $tmp . '/tests/dipendenze.json' )
		. ' PROVA_CACHE=' . escapeshellarg( $cache )
		. ' bash ' . escapeshellarg( $script ) . ' --solo-elenco 2>&1';
	$out = array();
	$rc  = 0;
	exec( $cmd, $out, $rc );
	return array( implode( "\n", $out ), $rc );
}

function impronta_finta( $tmp, $prova ) {
	$out = array();
	$rc  = 0;
	exec( 'git -C ' . escapeshellarg( $tmp ) . ' hash-object -- ' . escapeshellarg( $tmp . '/dati/finto.txt' ), $out, $rc );
	if ( 0 !== $rc || ! isset( $out[0] ) ) {
		return '';
	}
	return sha1( trim( $out[0] ) . "\n" . $prova . "\n" );
}

function scrivi_cache( $cache, $hash, $esito ) {
	return false !== file_put_contents(
		$cache . '/finta_eco.txt',
		$hash . '|' . $esito . '|' . date( 'c' ) . "\n"
	);
}

if ( ! is_file( $prova_ori ) ) {
	echo "NON PROVATO: manca tests/prova.sh\n";
	exit( 2 );
}

$tmp = sys_get_temp_dir() . '/mee-lang-cache-' . getmypid() . '-' . bin2hex( random_bytes( 4 ) );
mkdir( $tmp . '/tests', 0777, true );
mkdir( $tmp . '/dati', 0777, true );
mkdir( $tmp . '/cache', 0777, true );
copy( $prova_ori, $tmp . '/tests/prova.sh' );
file_put_contents( $tmp . '/dati/finto.txt', "uno\n" );
file_put_contents( $tmp . '/dati/altro.txt', "non dichiarato\n" );
file_put_contents(
	$tmp . '/tests/dipendenze.json',
	json_encode( array( 'finta:eco' => array( 'dati/finto.txt' ) ), JSON_PRETTY_PRINT ) . "\n"
);
exec( 'git -C ' . escapeshellarg( $tmp ) . ' init -q 2>&1' );

$script = $tmp . '/tests/prova.sh';
$cache  = $tmp . '/cache';
$prova  = 'finta:eco';

echo "== la cache di tests/prova.sh ==\n";

/* (a) prima esecuzione: RIFARE. */
@unlink( $cache . '/finta_eco.txt' );
list( $out ) = esegui_elenco( $script, $tmp, $cache );
ok( false !== strpos( $out, $prova . ': RIFARE' ), '(a) senza cache: RIFARE' );

/* (b) cache verde, nessuna modifica: PASSATA. */
$hash = impronta_finta( $tmp, $prova );
scrivi_cache( $cache, $hash, 'verde' );
list( $out ) = esegui_elenco( $script, $tmp, $cache );
ok( false !== strpos( $out, $prova . ': PASSATA (da cache' ), '(b) cache verde e nessuna modifica: PASSATA' );

/* (c) un byte cambiato nel file dichiarato: RIFARE. */
file_put_contents( $tmp . '/dati/finto.txt', "uno!\n" );
list( $out ) = esegui_elenco( $script, $tmp, $cache );
ok( false !== strpos( $out, $prova . ': RIFARE' ), '(c) un byte cambiato nel file dichiarato: RIFARE' );

/* (d) esito rosso in cache: ancora RIFARE. */
$hash = impronta_finta( $tmp, $prova );
scrivi_cache( $cache, $hash, 'rosso' );
list( $out ) = esegui_elenco( $script, $tmp, $cache );
ok( false !== strpos( $out, $prova . ': RIFARE' ), '(d) esito rosso in cache: RIFARE' );

/* (e) modifica di un file NON dichiarato: resta PASSATA. */
$hash = impronta_finta( $tmp, $prova );
scrivi_cache( $cache, $hash, 'verde' );
file_put_contents( $tmp . '/dati/altro.txt', "non dichiarato, cambiato\n" );
list( $out ) = esegui_elenco( $script, $tmp, $cache );
ok( false !== strpos( $out, $prova . ': PASSATA (da cache' ), '(e) modifica di un file non dichiarato: resta PASSATA' );

/* Prova che il confronto dell'impronta serve: senza, (c) direbbe PASSATA. */
$codice = (string) file_get_contents( $prova_ori );
$n      = 0;
$senza  = str_replace( 'CONFRONTA_IMPRONTA=1', 'CONFRONTA_IMPRONTA=0', $codice, $n );
ok( 1 === $n, 'la copia di prova.sh ha una sola riga CONFRONTA_IMPRONTA=1 da togliere' );
file_put_contents( $tmp . '/tests/prova-senza.sh', $senza );
file_put_contents( $tmp . '/dati/finto.txt', "uno!!\n" );
list( $out_ori ) = esegui_elenco( $script, $tmp, $cache );
list( $out_senza ) = esegui_elenco( $tmp . '/tests/prova-senza.sh', $tmp, $cache );
ok( false !== strpos( $out_ori, $prova . ': RIFARE' ), 'con il confronto: dopo la modifica RIFARE' );
ok( false !== strpos( $out_senza, $prova . ': PASSATA' ), 'senza il confronto la prova sbaglia (PASSATA): tests/cache.test.php lo vede' );

rimuovi( $tmp );

echo "\n" . ( 0 === $ko ? "TUTTO VERDE\n" : "$ko prove SBAGLIATE\n" );
exit( 0 === $ko ? 0 : 1 );
