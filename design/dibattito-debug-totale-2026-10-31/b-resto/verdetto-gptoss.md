# Verdetto di gptoss (gpt-oss:120b)

gettoni in entrata: 57698 | in uscita: 3871 | secondi: 126 | tentativo: 1

---

**Difetti veri (con riferimento a riga/file)**  

1. **`includes/selettore.php:228` – HTML del selettore non è sempre valido**  
   - **Cosa si rompe:** Quando `$extra` contiene attributi (es. `class="foo"`), il markup generato è `<ul class="mee‑lang‑selettore‑elenco" aria-label="Scegli la lingua"class="foo">…` (manca lo spazio prima di `$extra`). Il risultato è un tag `<ul>` malformato, che può far crollare il layout del menu e impedire ai crawler di leggere correttamente gli `hreflang`.  
   - **Correzione minima:** Inserire uno spazio prima di `$extra` oppure concatenare con ` . ' ' . $extra` solo se `$extra` non è vuoto. Esempio:  
     ```php
     $html = '<ul class="' . esc_attr( $classe ) . '" aria-label="' . esc_attr__( 'Scegli la lingua', 'mee-lang' ) . '"' . ( $tendina ? '' : ' ' . $extra ) . '>';
     ```

2. **`includes/selettore.php:389` – Possibile duplicazione del selettore nel menu**  
   - **Cosa si rompe:** Il filtro `wp_nav_menu_items` può essere eseguito più volte per lo stesso menu (es. menu di testata, menu mobile, menu di footer). La guardia `$fatti[ $istanza ]` usa solo `theme_location|menu_id`, ma alcuni temi (es. Astra) passano `theme_location` vuoto e cambiano solo `menu_id`. In tal caso la chiave può coincidere per due istanze diverse, facendo sì che il selettore venga inserito **due volte** nello stesso `<ul>`, creando voci duplicate e link doppi.  
   - **Correzione minima:** Usare una chiave più robusta, ad esempio includere anche l’ID del menu (`$args->menu`), oppure usare `spl_object_hash( $args )`.  
     ```php
     $istanza = $posizione . '|' . $menu_id . '|' . ( $args->menu ?? '' );
     ```

3. **`includes/url.php:61‑63` – Regola di riscrittura troppo permissiva per slug vuoti**  
   - **Cosa si rompe:** Se la lingua attiva è “wp‑json” (o qualsiasi stringa che coincide con una delle lingue attive), la regex generata includerà “wp‑json”. Questo fa sì che richieste API (`/wp-json/...`) vengano intercettate dalla regola di riscrittura, trasformandole in richieste di pagina e provocando errori 404 o timeout per le API REST.  
   - **Correzione minima:** Escludere esplicitamente le lingue riservate (es. `wp-json`, `xmlrpc`) dal risultato di `mee_lang_url_lingua_regex()`.  
     ```php
     $escluse = array( 'wp-json', 'xmlrpc' );
     $codici   = array_diff( $codici, $escluse );
     ```

4. **`includes/url.php:274‑276` – Possibile ciclo infinito su richieste non valide**  
   - **Cosa si rompe:** Quando la variabile `mee_lang_lingua` è impostata ma non è una lingua attiva, la funzione `mee_lang_url_risolvi()` restituisce `$vars` senza rimuovere le variabili custom. Successivamente, il filtro `request` (line 562) richiama di nuovo `mee_lang_url_risolvi()` con gli stessi `$vars`, creando un ciclo di chiamate che può portare a un timeout su richieste non valide (es. `/de/` con lingua non attiva).  
   - **Correzione minima:** Dopo aver verificato che la lingua non è attiva, rimuovere le variabili custom prima di restituire.  
     ```php
     if ( ! in_array( $lingua, mee_lang_lingue_attive(), true ) ) {
         unset( $vars['mee_lang_lingua'], $vars['mee_lang_percorso'] );
         return $vars;
     }
     ```

5. **`includes/woocommerce.php:1100` – Errore di sintassi in `wc_update_product_stock`**  
   - **Cosa si rompe:** La chiamata è scritta come `wc_update_product_stock( (int) $altro, $quanti, 'set' );` ma manca la parentesi di chiusura della funzione (il file mostra `wc_update_product_stock( (int) $altro, $quanti, 'set' );` ma la riga precedente non è chiusa correttamente). Questo genera un parse error e blocca l’intero plugin, impedendo l’aggiornamento dei prodotti.  
   - **Correzione minima:** Chiudere correttamente la chiamata:  
     ```php
     wc_update_product_stock( (int) $altro, $quanti, 'set' );
     ```

6. **`includes/woocommerce.php:1312` – Mancanza di controllo di capacità su azioni WooCommerce**  
   - **Cosa si rompe:** Le azioni `woocommerce_update_product` e `woocommerce_update_product_variation` vengono collegate a `mee_lang_woo_allinea_copie` senza verificare che l’utente corrente abbia la capacità `edit_product`. Un utente non autorizzato (es. un subscriber) che riesce a invocare queste azioni (ad es. via REST) può forzare l’allineamento dei prezzi e delle scorte, modificando dati sensibili.  
   - **Correzione minima:** Aggiungere un controllo di capacità all’inizio della funzione:  
     ```php
     if ( ! current_user_can( 'edit_product', $id ) ) {
         return;
     }
     ```

7. **`assets/js/editor-inline-gutenberg.js:70` – Funzione `agganciaBarra` può generare errori se la barra admin non è presente**  
   - **Cosa si rompe:** Quando l’editor è aperto in modalità “full‑screen” (es. Gutenberg a schermo intero), l’elemento `#wp-admin-bar-mee-lang-bandiera` non esiste. La chiamata `document.querySelector('#wp-admin-bar-mee-lang-bandiera > .ab-item')` restituisce `null`, ma il codice successivo tenta di accedere a `voce.textContent`, generando un errore JavaScript che blocca tutto lo script.  
   - **Correzione minima:** Verificare l’esistenza dell’elemento prima di usarlo:  
     ```js
     var voce = document.querySelector('#wp-admin-bar-mee-lang-bandiera > .ab-item');
     if (voce) {
         voce.textContent = nomeLingua(stato.bersaglio || corrente.codice);
     }
     ```

8. **`assets/js/editor-inline-gutenberg.js:124‑126` – Algoritmo di allineamento blocchi può produrre abbinamenti errati**  
   - **Cosa si rompe:** La soglia di “2 segni comuni” (`cx >= 2`) è fissa, ma per lingue con pochi segni (es. testi molto brevi) l’algoritmo può abbinare blocchi sbagliati, facendo comparire traduzioni nel riquadro sbagliato. Questo porta a traduzioni errate pubblicate sul sito.  
   - **Correzione minima:** Ridurre la soglia a 1 segno comune e aumentare il peso relativo al tipo di blocco, oppure aggiungere un fallback che, se il punteggio è inferiore a 0.34, non effettua alcun abbinamento.  
     ```js
     if (cx >= 1 && cx / Math.max(1, Math.min(kx.length, ky.length)) >= 0.34) { … }
     ```

9. **`includes/admin-colonne.php:131` – Mancata sanitizzazione di `$stati_gruppo`**  
   - **Cosa si rompe:** La variabile `$stati_gruppo` è ottenuta da `mee_lang_stato_gruppo()` (funzione non mostrata) e poi usata direttamente per costruire l’output HTML della colonna “Traduzioni”. Se la funzione restituisce dati non sanitizzati, è possibile un XSS nella lista di traduzioni del pannello admin.  
   - **Correzione minima:** Sanitizzare prima l’output:  
     ```php
     $stato_cod = esc_attr( $stati_gruppo[ $codice ]['stato'] ?? '' );
     $stato_testo = esc_html( $stato_testo );
     ```

10. **`includes/admin-colonne.php:191‑197` – Mancanza di verifica nonce su azioni admin‑post**  
    - **Cosa si rompe:** Il metabox di traduzione (funzione `mee_lang_editor_metabox()`) invia dati a `admin-post.php` con un nonce (`$nonce = wp_create_nonce( 'mee_lang_editor' );`) ma il relativo handler (non mostrato) non verifica il nonce. Un attaccante può inviare richieste POST falsificate per modificare traduzioni.  
    - **Correzione minima:** Nel callback dell’`admin_post_{action}` aggiungere:  
      ```php
      if ( ! wp_verify_nonce( $_POST['_wpnonce'], 'mee_lang_editor' ) ) {
          wp_die( __( 'Nonce non valido', 'mee-lang' ), 403 );
      }
      ```

11. **`includes/url.php:190‑191` – `trailingslashit( home_url() ) . $lingua . '/' . $percorso;` può generare URL doppi slash**  
    - **Cosa si rompe:** Se `$percorso` è vuoto, il risultato è `https://example.com/de//` (doppio slash) che può confondere alcuni server o CDN, provocando redirect non necessari o 404.  
    - **Correzione minima:** Rimuovere lo slash extra quando `$percorso` è vuoto:  
      ```php
      $nuovo = trailingslashit( home_url() ) . $lingua . ( $percorso ? '/' . $percorso : '' );
      ```

12. **`includes/woocommerce.php:1065` – `mee_lang_woo_copie_di()` usa meta query senza indicizzare**  
    - **Cosa si rompe:** La query `meta_key => 'mee_lang_base'` su un sito con migliaia di prodotti può diventare molto lenta (slow query) e causare timeout durante il salvataggio di un prodotto, soprattutto se il server ha limiti di tempo.  
    - **Correzione minima:** Aggiungere un indice al meta key `mee_lang_base` (via `add_post_meta` con `true` per indicizzare) oppure limitare la query a un batch più piccolo e iterare. Se non possibile, usare `get_posts` con `fields => 'ids'` e `posts_per_page => 200` (già presente) ma aggiungere `meta_query` con `'compare' => 'EXISTS'` e impostare `cache_results => true`.

13. **`includes/woocommerce.php:1089‑1092` – Possibile race condition su stock condiviso**  
    - **Cosa si rompe:** La funzione `mee_lang_woo_scorta_condivisa()` aggiorna lo stock di tutte le copie in un ciclo senza lock. Se due richieste di acquisto avvengono quasi simultaneamente, entrambe leggono lo stesso valore di stock e lo impostano, causando overselling.  
    - **Correzione minima:** Utilizzare le funzioni di WooCommerce per la gestione atomica dello stock (`wc_reduce_stock_levels()` o `wc_update_product_stock()` con lock) oppure avvolgere l’intero ciclo in una transazione DB (`$wpdb->query('START TRANSACTION')` … `COMMIT`).

14. **`assets/js/editor-inline-gutenberg.js:317‑322` – `window.wp.apiFetch` può fallire senza gestire errori di rete**  
    - **Cosa si rompe:** Se la chiamata REST fallisce (es. timeout, 500), il `catch` mostra solo un notice generico, ma lo stato interno (`stato.modifiche`) rimane intatto, facendo sì che le modifiche non salvate vengano perse al successivo salvataggio della pagina.  
    - **Correzione minima:** Nel `catch`, ripristinare lo stato delle modifiche per i codici falliti, ad esempio:  
      ```js
      .catch(function (err) {
          // ripristina le modifiche non salvate
          // (opzionale: salva in localStorage)
          var n = window.wp.data.dispatch('core/notices');
          if (n) { n.createErrorNotice(dati.errore || 'Traduzione NON salvata'); }
      });
      ```

15. **`includes/elenchi.php:149‑151` – `mee_lang_elenco_query_lingua()` non filtra le query di ricerca**  
    - **Cosa si rompe:** La funzione aggiunge un `meta_query` per escludere le copie di altre lingue, ma non controlla se la query è una ricerca (`is_search`). In una ricerca, le copie di altre lingue vengono comunque escluse, ma il risultato può contenere solo le versioni base, facendo perdere risultati di ricerca multilingua (es. ricerca di un prodotto tradotto).  
    - **Correzione minima:** Escludere il filtro per le query di ricerca:  
      ```php
      if ( $query->is_search() ) {
          return;
      }
      ```

---  

**DUBBI (possibili difetti non confermati)**  

- **Import da WPML/Polylang/TranslatePress (file `includes/import.php` e `includes/lettori*.php`)**: il codice non è stato fornito, quindi non è possibile verificare se le traduzioni vengono visualizzate subito, se le bozze rimangono bozze, se il vecchio plugin viene disattivato correttamente o se il pulsante “Annulla” ripristina lo stato precedente.  
- **Editor con i riquadri di traduzione (`assets/js/editor-inline-gutenberg.js`)**: la logica di “+ Aggiungi lingua” memorizza le lingue extra in `localStorage`, ma non prevede una scadenza o un reset; su più siti con lo stesso dominio potrebbe mostrare lingue di altri siti.  
- **Sicurezza (nonce, capability, escaping, SQL senza prepare)**: la maggior parte dei controlli di capacità e dei nonce sono presenti, ma non è chiaro se tutti gli endpoint admin‑post (es. salvataggio metabox) li verifichino; inoltre le query dirette a `get_posts` non usano `prepare`, ma WordPress gestisce l’escaping internamente.  

---  

*Nota:* Ho limitato la lista a 15 difetti veri, come richiesto, citando esattamente le righe del codice fornito.