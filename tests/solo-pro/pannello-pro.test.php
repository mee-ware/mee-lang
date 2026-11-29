
/* -------------------------------------------------------------------------
 * mee_lang_aggiungi_lingua
 * ---------------------------------------------------------------------- */

$GLOBALS['__opzioni'] = array();

ok( mee_lang_aggiungi_lingua( 'de', array( 'en' ) ) === array( 'en', 'de' ), 'aggiunge una lingua all\'elenco' );
ok( mee_lang_aggiungi_lingua( 'de', array( 'en', 'de' ) ) === array( 'en', 'de' ), 'non aggiunge un doppione' );
ok( mee_lang_aggiungi_lingua( 'it', array( 'en' ) ) === array( 'en' ), 'non aggiunge la lingua del sito' );
ok( mee_lang_aggiungi_lingua( 'xx', array( 'en' ) ) === array( 'en' ), 'non aggiunge una lingua inventata (xx)' );
ok( mee_lang_aggiungi_lingua( '', array( 'en' ) ) === array( 'en' ), 'non aggiunge un codice vuoto' );
ok( mee_lang_aggiungi_lingua( '<script>', array( 'en' ) ) === array( 'en' ), 'non aggiunge una stringa sporca (<script>)' );
ok( mee_lang_aggiungi_lingua( 'en<script>', array( 'de' ) ) === array( 'de' ), 'non aggiunge un codice con codice dentro (en<script>)' );
ok( mee_lang_aggiungi_lingua( 'en ', array( 'de' ) ) === array( 'de', 'en' ), 'gli spazi di troppo non fermano una lingua vera (en )' );
ok( mee_lang_aggiungi_lingua( 'EN', array( 'de' ) ) === array( 'de', 'en' ), 'la lingua in maiuscolo entra minuscola (EN => en)' );
ok( mee_lang_aggiungi_lingua( 'DE', array( 'de' ) ) === array( 'de' ), 'il doppione in maiuscolo non entra (DE su de)' );

/* Elenco pieno: il tetto e' 3, l'elenco ha gia' tre lingue. */
$GLOBALS['__max_lingue'] = 3;
ok( mee_lang_aggiungi_lingua( 'es', array( 'en', 'de', 'fr' ) ) === array( 'en', 'de', 'fr' ), 'elenco pieno: la quarta lingua non entra' );
ok( mee_lang_lingue_secondarie() === 3, 'il tetto delle lingue segue la licenza del Pro' );
$GLOBALS['__max_lingue'] = 10;

/* Il percorso con l'option: si chiama con un argomento solo, come dice il
   compito. */
$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'en' );
ok( mee_lang_aggiungi_lingua( 'de' ) === array( 'en', 'de' ), 'senza elenco esplicito legge quello salvato' );
ok( $GLOBALS['__opzioni']['mee_lang_lingue'] === array( 'en' ), 'la funzione da sola NON scrive sul database' );

/* -------------------------------------------------------------------------
 * mee_lang_togli_lingua
 * ---------------------------------------------------------------------- */

ok( mee_lang_togli_lingua( 'de', array( 'en', 'de', 'fr' ) ) === array( 'en', 'fr' ), 'toglie una lingua presente' );
ok( mee_lang_togli_lingua( 'it', array( 'en', 'it' ) ) === array( 'en', 'it' ), 'non toglie mai la lingua del sito' );
ok( mee_lang_togli_lingua( 'it', array( 'en' ) ) === array( 'en' ), 'chiedere di togliere la lingua del sito non cambia niente' );
ok( mee_lang_togli_lingua( 'de', array( 'en', 'fr' ) ) === array( 'en', 'fr' ), 'togliere una lingua che non c\'e\' non cambia niente' );
ok( mee_lang_togli_lingua( 'DE', array( 'en', 'de' ) ) === array( 'en' ), 'toglie anche se il codice e\' scritto in maiuscolo' );

$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'en', 'de' );
ok( mee_lang_togli_lingua( 'en' ) === array( 'de' ), 'senza elenco esplicito legge quello salvato' );

/* -------------------------------------------------------------------------
 * mee_lang_lingue_per_il_pannello
 * ---------------------------------------------------------------------- */

$GLOBALS['__opzioni']['mee_lang_lingue'] = array( 'de', 'en' );
$righe = mee_lang_lingue_per_il_pannello();
ok( isset( $righe[0] ) && $righe[0]['codice'] === 'it', 'la prima riga e\' la lingua del sito' );
ok( isset( $righe[0] ) && $righe[0]['e_base'] === true, 'solo la prima riga ha e_base a true' );
ok( isset( $righe[0] ) && $righe[0]['nome'] === 'Italiano', 'la lingua del sito si chiama Italiano' );
ok( count( $righe ) === 3, 'le righe sono la lingua del sito piu\' quelle aggiunte' );

$nomi  = array();
$e_base = array();
foreach ( $righe as $riga ) {
	$nomi[ $riga['codice'] ]  = $riga['nome'];
	$e_base[ $riga['codice'] ] = $riga['e_base'];
}
ok( ( $nomi['de'] ?? '' ) === 'Tedesco', 'il tedesco si chiama Tedesco, non German' );
ok( ( $nomi['en'] ?? '' ) === 'Inglese', 'l\'inglese si chiama English' );
ok( ( $e_base['de'] ?? true ) === false && ( $e_base['en'] ?? true ) === false, 'le lingue aggiunte non sono la lingua del sito' );

$da_aggiungere = mee_lang_lingue_da_aggiungere();
ok( ! isset( $da_aggiungere['it'] ), 'la lingua del sito non compare fra quelle da aggiungere' );
ok( ! isset( $da_aggiungere['de'] ) && ! isset( $da_aggiungere['en'] ), 'le lingue gia\' attive non compaiono fra quelle da aggiungere' );
