# Verdetto di beam (beam)

gettoni in entrata: 3787 | in uscita: 1220 | secondi: 8 | tentativo: 1

---

includes/elenchi.php:181 | media | chiamata a mee_lang_lingua_corrente() senza guardia function_exists, possibile fatal se non definita | if ( is_admin() || '' === (string) mee_lang_lingua_corrente() ) { | rompe se la funzione non esiste
includes/elenchi.php:190 | media | chiamata a mee_lang_lingua_corrente() senza guardia function_exists, possibile fatal se non definita | $lingua = (string) mee_lang_lingua_corrente(); | rompe se la funzione non esiste