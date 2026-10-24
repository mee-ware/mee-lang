Crea il file NUOVO includes/stringhe.php del plugin WordPress mee-lang. PHP, meno di 100 righe, nessuna classe.

Stile: in cima un commento /** ... */ in italiano che spiega il perche' (i testi di temi e plugin,
"Leggi tutto", "Cerca", restavano in italiano sulle pagine tradotte), poi
`if ( ! defined( 'ABSPATH' ) ) { exit; }`, funzioni col prefisso mee_lang_, commenti in italiano.

Funzione 1: `mee_lang_stringhe_traduci( $tradotto, $originale, $dominio )`, agganciata cosi' in fondo:
if ( ! defined( 'MEE_LANG_STRINGHE' ) ) {
	define( 'MEE_LANG_STRINGHE', true );
	add_filter( 'gettext', 'mee_lang_stringhe_traduci', 20, 3 );
	add_action( 'shutdown', 'mee_lang_stringhe_salva_viste' );
}
Regole, in ordine:
1. Se $tradotto non e' una stringa o trim($tradotto) === '': return $tradotto.
2. Se (string) $dominio === 'woocommerce': return $tradotto (lo fa gia' un altro file).
3. Se function_exists('is_admin') && is_admin(): return $tradotto.
4. Se manca una di: mee_lang_lingua_corrente, mee_lang_lingua_del_sito, mee_lang_memoria_cerca: return $tradotto.
5. $lingua = (string) mee_lang_lingua_corrente(); $sito = (string) mee_lang_lingua_del_sito();
   se $lingua === '' o $lingua === $sito: return $tradotto.
6. Cerca nella memoria, in quest'ordine, e alla prima riga trovata con 'tradotto' non vuoto restituiscilo:
   a) mee_lang_memoria_cerca( $tradotto, $sito, $lingua )
   b) se $originale e' una stringa non vuota e diversa da $tradotto: mee_lang_memoria_cerca( $originale, 'en', $lingua )
7. Se non trovato: aggiungi $tradotto all'elenco statico in memoria (una variabile static in una funzione
   di appoggio `mee_lang_stringhe_viste( $lingua = null, $testo = null )` che con due argomenti aggiunge
   $viste[$lingua][$testo] = true e senza argomenti restituisce l'array), poi return $tradotto.

Funzione 2: `mee_lang_stringhe_salva_viste()`:
- prende l'array da mee_lang_stringhe_viste(); se vuoto non fa niente;
- legge get_option( 'mee_lang_stringhe_da_tradurre', array() ) (se non e' array usa array());
- per ogni lingua e testo aggiunge $salvate[$lingua][$testo] = true, ma al massimo 500 testi per lingua;
- update_option( 'mee_lang_stringhe_da_tradurre', $salvate, false ) SOLO se qualcosa e' cambiato.
Nessuna chiamata di rete, mai.

La prova che deve diventare verde: php tests/stringhe.test.php (deve stampare TUTTO VERDE).
NON modificare tests/stringhe.test.php, NON toccare altri file.
