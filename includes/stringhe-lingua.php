<?php
/**
 * mee-lang - la lingua e l'origine di ogni frase raccolta (scheda Translate, voce Strings).
 *
 * Le funzioni stanno nei file stringhe-lingua-*.php (parole, dominio, cartella, catalogo, punti, info, esito).
 * Ordine di decisione della lingua di una frase: la scelta salvata dall'utente (opzione mee_lang_stringhe_lingua),
 * l'intestazione Language del file .pot del plugin, le parole fra le lingue attive, la lingua del sito.
 * Il dominio di ogni frase sta nell'opzione mee_lang_stringhe_dominio. Le traduzioni che il plugin ha gia'
 * nei suoi cataloghi .mo/.po si propongono nei campi.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
