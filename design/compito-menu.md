Crea il file NUOVO includes/menu.php del plugin WordPress mee-lang. PHP, meno di 80 righe, nessuna classe.

Stile (copiato da includes/elenchi.php): in cima un commento /** ... */ in italiano che spiega
il perche', poi `if ( ! defined( 'ABSPATH' ) ) { exit; }`, funzioni col prefisso mee_lang_,
commenti in italiano, tabulazioni. In fondo, come in elenchi.php:

if ( ! defined( 'MEE_LANG_MENU' ) ) {
	define( 'MEE_LANG_MENU', true );
	add_filter( 'wp_nav_menu_objects', 'mee_lang_menu_nella_lingua', 10, 2 );
}

La funzione: `function mee_lang_menu_nella_lingua( $voci, $argomenti = null )`.
Regole, nell'ordine:
1. Se $voci non e' un array o e' vuoto: return $voci.
2. Se function_exists('is_admin') && is_admin(): return $voci senza toccarle.
3. Se manca mee_lang_lingua_corrente o mee_lang_gruppo: return $voci.
4. $lingua = (string) mee_lang_lingua_corrente(); se '' return $voci.
5. Per ogni voce tocca SOLO quelle con $voce->type === 'post_type' e (int) $voce->object_id > 0:
   - $gruppo = mee_lang_gruppo( (int) $voce->object_id );
   - se isset( $gruppo[ $lingua ] ) e (int) $gruppo[ $lingua ] !== (int) $voce->object_id:
     - $nuovo = (int) $gruppo[ $lingua ];
     - $originale = get_post( (int) $voce->object_id ); $copia = get_post( $nuovo );
     - se $originale e $copia non sono null e $voce->title === $originale->post_title:
       $voce->title = $copia->post_title  (titolo scritto a mano dal cliente: NON toccarlo)
     - $voce->url = get_permalink( $nuovo ); $voce->object_id = $nuovo;
   - tutte le altre voci restano identiche.
6. return $voci (stesso numero di voci, stesso ordine).

La prova che deve diventare verde: php tests/menu.test.php (deve stampare TUTTO VERDE).
NON modificare tests/menu.test.php, NON toccare altri file.
