# Verdetto di beam (beam)

gettoni in entrata: 66687 | in uscita: 2408 | secondi: 146 | tentativo: 1

---

DIFETTI

1. `includes/woocommerce.php:353-365` — Le varianti tradotte vengono sempre create con `post_status => 'publish'`, anche se la variante originale è in bozza. Risultato: una variante non pubblicata dell'originale diventa pubblica nella lingua tradotta. Correzione minima: usare `$variante->post_status` (con fallback `draft`) invece di `'publish'`.

2. `includes/woocommerce.php:1098-1101` — `wc_update_product_stock(..., 'set')` viene chiamato su tutte le copie, ma se la quantità letta è `null` si esce prima; se invece è `0`, il controllo `null === $quanti` non blocca e la scorta viene impostata a 0 su tutte le lingue. Per un prodotto esaurito questo può essere voluto, ma per un prodotto con gestione scorte disattivata (`_manage_stock` false) la quantità può essere `null`/vuota e la sincronizzazione forzata a 0 svuota il magazzino. Correzione minima: sincronizzare la scorta solo se `_manage_stock` è attivo sull'originale.

3. `includes/elenchi.php:139-158` — Quando esiste già una `meta_query`, il nuovo filtro viene aggiunto come elemento dell'array senza impostare esplicitamente `relation` a `AND`. Se la query esistente ha già una `relation` diversa, le condizioni possono combinarsi in modo non previsto e far sparire contenuti. Correzione minima: costruire `$nuovo` con `'relation' => 'AND'` prima di unirlo a `$esistente`, oppure wrappare in un gruppo.

4. `assets/js/editor-inline-gutenberg.js:299` — Se `copie[cod].rotta` è vuota, `apiFetch({ path: undefined })` viene chiamato e il salvataggio delle traduzioni fallisce silenziosamente. Correzione minima: saltare il codice se `!copie[cod] || !copie[cod].rotta`.

5. `includes/selettore.php:252-258` — `Locale::getDisplayLanguage($codice, $attiva)` usa come locale di visualizzazione il codice lingua corrente (`it`, `pt-br`), non un locale completo. Con varianti regionali o locale non supportato può restituire il codice stesso o una stringa non localizzata. Correzione minima: usare `mee_lang_locale_del_visitatore()` se esiste, altrimenti mantenere il fallback nativo.

DUBBI

- `includes/url.php:221` — `urldecode($_SERVER['REQUEST_URI'])` potrebbe decodificare sequenze in modo inatteso, ma non ho visto un caso concreto di bypass nel codice fornito; non segnalo come difetto certo.  
- `includes/admin-colonne.php:294` — lettura di `$_GET['post']` senza nonce, ma è sola lettura in area admin; non è chiaro se sia esposto a utenti non autorizzati.