# Verdetto di beam (beam)

gettoni in entrata: 10024 | in uscita: 1495 | secondi: 12 | tentativo: 1

---

includes/url.php:366 | media | Su richiesta diretta (rewrite vecchia) un indirizzo tradotto inesistente non diventa 404 e puo' mostrare la home | `} elseif ( isset( $vars['mee_lang_lingua'] ) ) {` | manca il ramo 404 per il caso in cui la lingua arriva da `mee_lang_url_da_indirizzo()` invece che dalla regola di rewrite, quindi Google vede contenuto duplicato su URL sbagliati.