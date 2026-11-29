<?php
/* [23/11/2026] Revisione wordpress.org, titolare: «Dobbiamo risolvere questo problema al 100%. Non voglio che venga piu'
   rimandata questa cosa.» Nel Free la lingua di traduzione e' UNA impostazione, non una lista con un tetto: niente
   rifiuto 'pieno', niente lingue messe da parte all'import, niente scheletri di controllo Pro, niente voce Install Pro
   ne' avvisi (titolare 23/11: «Se c'e' qualche dubbio, togliamo tutti i dubbi»): una sola frase informativa nella
   scheda della lingua di traduzione. La prova gira sul Free tagliato come in fai-gli-zip.sh. */
define( 'ABSPATH', __DIR__ . '/' );
$radice = dirname( __DIR__ );
$taglia = function ( $testo ) { return preg_replace( '#/\* SOLO-PRO \*/.*?/\* FINE-SOLO-PRO \*/#s', '', $testo ); };
$free   = array();
foreach ( array_merge( glob( $radice . '/includes/*.php' ), array( $radice . '/mee-lang.php', $radice . '/uninstall.php' ) ) as $f ) {
	$free[ basename( $f ) ] = $taglia( file_get_contents( $f ) );
}
$solo_pro = array( 'capacita.php', 'licenza.php', 'editor-copia.php', 'editor-campi.php', 'traduzione-inline.php' );
foreach ( $solo_pro as $f ) {
	unset( $free[ $f ] );
}
$ko = 0;
function ok( $c, $d ) { global $ko; echo ( $c ? '  ok   ' : '  NO   ' ) . $d . "\n"; $ko += $c ? 0 : 1; }
/* Le funzioni del Free, prese dal taglio, in un file a parte. */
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
$codice = "<?php\n";
// Free bilingue: mee_lang_lingua_traduzione_rifiuto invece di mee_lang_motivo_rifiuto
// e non esiste mee_lang_aggiungi_lingua (si usa update_option('mee_lang_lingua_traduzione', ...))
$codice .= mee_estrai( $free['pannello.php'], 'mee_lang_lingua_traduzione_rifiuto' ) . "\n";
$codice .= mee_estrai( $free['import.php'], 'mee_lang_import_accendi_lingua' ) . "\n";
$tmp = sys_get_temp_dir() . '/mee-free-' . getmypid() . '.php';
file_put_contents( $tmp, $codice );
$GLOBALS['__opzioni'] = array();
function get_option( $n, $d = false ) { return $GLOBALS['__opzioni'][ $n ] ?? $d; }
function update_option( $n, $v ) { $GLOBALS['__opzioni'][ $n ] = $v; }
function mee_lang_normalizza_codice( $c ) { return strtolower( trim( (string) $c ) ); }
function mee_lang_sito() { return 'en'; }
function mee_lang_lingue_disponibili() { return array( 'en' => 'English', 'it' => 'Italiano', 'nl' => 'Nederlands', 'de' => 'Deutsch' ); }
function mee_lang_elenco_archiviato() { return (array) get_option( 'mee_lang_lingue', array() ); }
function mee_lang_import_lingue_escluse() { return (array) get_option( 'mee_lang_import_lingue_escluse', array() ); }
function mee_lang_lingua_traduzione() { return (string) get_option( 'mee_lang_lingua_traduzione', '' ); }
require $tmp;
unlink( $tmp );

echo "una lingua di traduzione, come impostazione\n";
ok( function_exists( 'mee_lang_import_accendi_lingua' ) && function_exists( 'mee_lang_lingua_traduzione_rifiuto' ), 'le funzioni del Free si caricano' );
// Free bilingue: una sola lingua di traduzione, salvata in mee_lang_lingua_traduzione
ok( '' === mee_lang_lingua_traduzione_rifiuto( 'it' ), 'scegliere la lingua di traduzione it va bene' );
ok( '' === mee_lang_lingua_traduzione_rifiuto( 'nl' ), 'con it scelta, nl non e\' rifiutata' );
ok( 'base' === mee_lang_lingua_traduzione_rifiuto( 'en' ), 'la lingua del sito (en) e\' rifiutata' );
echo "\nimport: la lingua scelta resta, niente lingue messe da parte\n";
// Free bilingue: mee_lang_import_accendi_lingua($id, $codice_lingua) non torna nulla, imposta solo mee_lang_lingua_traduzione
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = '';
mee_lang_import_accendi_lingua( 'polylang', 'it' );
ok( 'it' === $GLOBALS['__opzioni']['mee_lang_lingua_traduzione'], 'la prima lingua dell\'import diventa la lingua di traduzione' );
$GLOBALS['__opzioni']['mee_lang_lingua_traduzione'] = 'it';
mee_lang_import_accendi_lingua( 'polylang', 'nl' );
ok( 'it' === $GLOBALS['__opzioni']['mee_lang_lingua_traduzione'], 'una seconda lingua dell\'import non sostituisce quella scelta' );
ok( ! isset( $GLOBALS['__opzioni']['mee_lang_lingue'] ) || array() === $GLOBALS['__opzioni']['mee_lang_lingue'], 'l\'import non scrive nessuna lista di lingue escluse' );
echo "\nnel codice del Free\n";
$tutto = implode( "\n", $free );
foreach ( glob( $radice . '/assets/{css,js}/*.{css,js}', GLOB_BRACE ) as $f ) {
	if ( ! in_array( basename( $f ), array( 'editor-metabox.js', 'editor-inline-gutenberg.js' ), true ) ) {
		$tutto .= "\n" . $taglia( file_get_contents( $f ) );
	}
}
foreach ( array( "'pieno'", 'lingue_escluse', 'lingue_secondarie', 'abbiamo_il_pro', 'mee_lang_mostra_nota', 'max_languages', 'mee_lang_licen', 'license_', 'MELG', 'mee_lang_auto=', 'nota-piu-lingue', 'mee-lang-upgrade', 'Install Pro', 'mee-lang-voce-pro', 'mee_lang_page_pro' ) as $traccia ) {
	ok( false === stripos( $tutto, $traccia ), 'nessuna traccia di ' . $traccia );
}
ok( false === strpos( $free['pannello.php'], 'separate plugin for sites with more than one translation language' ), 'i due avvisi Pro (testata e Impostazioni) non ci sono nel Free' );
$frase = 'This edition handles the site language and one translation language. Sites that need more than one translation language use %s, a separate plugin.';
ok( 1 === substr_count( $tutto, $frase ) && false !== strpos( mee_estrai( $free['pannello.php'], 'mee_lang_vista_lingua_di_traduzione' ), $frase ), 'una sola frase sul Pro, nella scheda della lingua di traduzione' );
ok( 1 === substr_count( $tutto, 'mee-table.com/mee-lang\'' ), 'un solo link a mee-lang Pro in tutto il Free' );
$scheda = mee_estrai( $free['pannello.php'], 'mee_lang_vista_lingue' ) . mee_estrai( $free['pannello.php'], 'mee_lang_vista_lingua_di_traduzione' );
ok( false !== strpos( $scheda, "'Translation language'" ) && false === strpos( $scheda, "'Add a language'" ) && false === strpos( $scheda, 'mee_lang_capacita' ), 'la scheda lingue del Free ha un solo menu «Translation language», niente «Add a language»' );
echo "\nimport nel Free: niente parte da solo, il vecchio plugin si spegne solo con la spunta\n";
ok( false !== strpos( $free['pannello.php'], 'Turn off the old plugin and its add-ons when the import finishes (recommended)' ), 'la casella per spegnere il vecchio plugin c\'e\'' );
ok( false === strpos( $free['pannello.php'], 'run the import and it switches itself off' ) && false === strpos( $free['pannello.php'], 'when it is done the old plugin turns itself off' ) && false === strpos( $free['pannello.php'], "'At the end of the import the old plugin turns itself off." ), 'nessuna frase dice che il vecchio plugin si spegne da solo' );
ok( false === strpos( $tutto, 'bottone.click()' ), 'nessun clic automatico su «Import now»' );
echo $ko ? "\n$ko prove ROSSE\n" : "\nTUTTO VERDE\n";
exit( $ko ? 1 : 0 );
