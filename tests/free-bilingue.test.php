<?php
/* [21/12/2026] Revisione wordpress.org T9: nel Free l'importatore non c'e' piu'.
   Il Free e' bilingue per costruzione: la lingua del sito piu' UNA lingua di
   traduzione, salvata in una sola impostazione. Niente lettori, niente elenchi
   di lingue da scartare. La prova gira sul Free tagliato come in fai-gli-zip.sh. */
define( 'ABSPATH', __DIR__ . '/' );
$radice = dirname( __DIR__ );
$taglia = function ( $testo ) { return preg_replace( '#/\* SOLO-PRO \*/.*?/\* FINE-SOLO-PRO \*/#s', '', $testo ); };
$solo_pro = array( 'capacita.php', 'licenza.php', 'editor-copia.php', 'editor-campi.php', 'traduzione-inline.php' );
$free = array();
foreach ( array_merge( glob( $radice . '/includes/*.php' ), array( $radice . '/mee-lang.php', $radice . '/uninstall.php' ) ) as $f ) {
	if ( in_array( basename( $f ), $solo_pro, true ) ) {
		continue;
	}
	$free[ basename( $f ) ] = $taglia( file_get_contents( $f ) );
}
$ko = 0;
function ok( $c, $d ) { global $ko; echo ( $c ? '  ok   ' : '  NO   ' ) . $d . "\n"; $ko += $c ? 0 : 1; }
function mee_estrai( $testo, $nome ) {
	if ( ! preg_match( '/function\s+' . $nome . '\s*\(/', $testo, $m, PREG_OFFSET_CAPTURE ) ) {
		return '';
	}
	$i = strpos( $testo, '{', $m[0][1] );
	for ( $j = $i, $d = 0; $j < strlen( $testo ); $j++ ) {
		$d += ( '{' === $testo[ $j ] ) - ( '}' === $testo[ $j ] );
		if ( 0 === $d ) {
			return substr( $testo, $m[0][1], $j - $m[0][1] + 1 );
		}
	}
	return '';
}

echo "una lingua di traduzione, come impostazione\n";
$codice = "<?php\n" . mee_estrai( $free['pannello.php'], 'mee_lang_lingua_traduzione_non_valida' ) . "\n";
$tmp = sys_get_temp_dir() . '/mee-free-' . getmypid() . '.php';
file_put_contents( $tmp, $codice );
$GLOBALS['__opzioni'] = array();
function get_option( $n, $d = false ) { return $GLOBALS['__opzioni'][ $n ] ?? $d; }
function update_option( $n, $v ) { $GLOBALS['__opzioni'][ $n ] = $v; }
function mee_lang_normalizza_codice( $c ) { return strtolower( trim( (string) $c ) ); }
function mee_lang_sito() { return 'en'; }
function mee_lang_lingue_disponibili() { return array( 'en' => 'English', 'it' => 'Italiano', 'nl' => 'Nederlands', 'de' => 'Deutsch' ); }
function mee_lang_elenco_archiviato() { return (array) get_option( 'mee_lang_lingue', array() ); }
function mee_lang_lingua_traduzione() { return (string) get_option( 'mee_lang_lingua_traduzione', '' ); }
require $tmp;
unlink( $tmp );
ok( '' === mee_lang_lingua_traduzione_non_valida( 'it' ), 'scegliere la lingua di traduzione it va bene' );
ok( '' === mee_lang_lingua_traduzione_non_valida( 'nl' ), 'scegliere nl va bene' );
ok( 'base' === mee_lang_lingua_traduzione_non_valida( 'en' ), 'la lingua del sito (en) e\' rifiutata' );

echo "\nnel codice del Free non c'e' nessun importatore\n";
$tutto = implode( "\n", $free );
// Due glob invece di GLOB_BRACE: la costante manca nelle build PHP senza glibc (es. php-wasm). Stessi file.
foreach ( array_merge( glob( $radice . '/assets/css/*.css' ), glob( $radice . '/assets/js/*.js' ) ) as $f ) {
	if ( ! in_array( basename( $f ), array( 'editor-metabox.js', 'editor-inline-gutenberg.js' ), true ) ) {
		$tutto .= "\n" . $taglia( file_get_contents( $f ) );
	}
}
foreach ( array( 'lettori-', 'mee_lang_import', 'wp_download_language_pack', 'Language_Pack_Upgrader', 'file_put_contents', 'wp_update_plugins' ) as $traccia ) {
	ok( false === stripos( $tutto, $traccia ), 'nessuna traccia di ' . $traccia );
}
foreach ( array( 'import.php', 'import-background.php', 'lettori.php' ) as $f ) {
	ok( ! isset( $free[ $f ] ) && ! file_exists( $radice . '/includes/' . $f ), 'includes/' . $f . ' non esiste' );
}
ok( false === strpos( $free['pannello.php'], "'importa'" ), 'la scheda Import non esiste piu\'' );
ok( false === strpos( $free['mee-lang.php'], 'lettori' ), 'mee-lang.php non carica nessun lettore' );

echo "\nla scheda Lingue sceglie la lingua di traduzione\n";
$scheda = mee_estrai( $free['pannello.php'], 'mee_lang_vista_lingue' ) . mee_estrai( $free['pannello.php'], 'mee_lang_vista_lingua_di_traduzione' );
ok( false !== strpos( $scheda, 'mee_lang_imposta_lingua_traduzione' ) && false !== strpos( $scheda, "'Translation language'" ), 'c\'e\' il menu della lingua di traduzione nella scheda Lingue' );
ok( 0 === substr_count( $tutto, 'mee-table.com/mee-lang\'' ) && false === stripos( $tutto, 'mee-lang pro' ), 'nessun link e nessun nome di mee-lang Pro nel Free (le edizioni a pagamento non si nominano)' );

echo $ko ? "\n$ko prove ROSSE\n" : "\nTUTTO VERDE\n";
exit( $ko ? 1 : 0 );
