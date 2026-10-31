# Verdetto di beam (beam)

gettoni in entrata: 83595 | in uscita: 15925 | secondi: 117 | tentativo: 1

---

# Difetti reali trovati

## 1. `includes/lettori-wpml.php:908-956` — il lettore WPML filtra le lingue e mappa i codici, rompendo il puntatore delle stringhe

**Cosa si rompe.** `mee_lang_wpml_stringhe()` fa due cose che nessun altro lettore fa: (a) scarta le righe la cui lingua non è nella mappa (`if ( '' === $da || '' === $a ) continue;`), e (b) mappa i codici WPML in codici mee-lang prima di restituire. Il motore dell'import avanza `stringhe_da` di `esito['lette']`, cioè del numero di righe *restituite* (filtrate), non di quelle *lette* dal database. Risultato su un sito WPML con lingue non mappate o con codici WPML che non coincidono: il blocco successivo parte da un offset troppo basso, rilegge righe già processate, le ritrova già nel magazzino e le conta come «saltate». Su 500 pagine con 3 lingue il lavoro raddoppia/tripla il tempo e la barra non arriva mai in fondo in modo pulito. In più `quante_stringhe()` conta *tutte* le righe non vuote (incluse quelle filtrate), quindi il totale dichiarato non coincide mai con quelle importate.

**Correzione minima.** Far restituire al lettore i codici della *fonte* (WPML) senza filtrare per lingua, come fanno TranslatePress/WPGlobus/qTranslate, e lasciare il filtraggio e la mappa al motore (`mee_lang_import_stringhe` già fa entrambe le cose):

```php
// in mee_lang_wpml_stringhe(), sostituire il blocco finale:
$fuori[] = array(
    'originale' => $originale,
    'tradotto'  => $tradotto,
    'lingua_da' => $da_fonte,   // codice WPML, non mappato
    'lingua_a'  => $a_fonte,    // codice WPML, non mappato
);
```
e togliere la variabile `$mappa` e il `continue` sulle lingue sconosciute (l'import le salta da solo).

---

## 2. `includes/import.php:1201-1202` — il puntatore dei gruppi avanza anche se il lettore restituisce meno gruppi del blocco

**Cosa si rompe.** `$lavoro['da'] += $quanti` viene eseguito *prima* di sapere quanti gruppi ha restituito il lettore. Se l'ultimo blocco della fonte ha 3 gruppi validi su 25 richiesti, il puntatore salta di 25 e i gruppi rimasti in quella finestra (orfani inclusi, che occupano posizione nella fonte) non vengono mai letti. Con WPML, dove gli orfani sono frequenti, si perdono gruppi di traduzione reali: pagine che restano senza collegamento mee-lang.

**Correzione minima.** Avanzare il puntatore del numero di gruppi *letti dalla fonte*, non di `$quanti`. Poiché il lettore restituisce solo i validi, serve che il lettore restituisca anche il conteggio grezzo, oppure avanzare di `count($letto)` solo se `count($letto) === $quanti` (blocco pieno) e fermarsi altrimenti. La correzione più sicura e minima: se `count($letto) < $quanti`, impostare `da` al totale della fonte per chiudere la fase:

```php
if ( is_array( $letto ) && count( $letto ) < $quanti ) {
    $lavoro['da'] = $totale_fonte > 0 ? $totale_fonte : $lavoro['da'];
} else {
    $lavoro['da'] = (int) $lavoro['da'] + $quanti;
}
```

---

## 3. `includes/import.php:1324-1338` — la fase «copie» non verifica che la copia sia stata davvero creata prima di registrare l'originale

**Cosa si rompe.** In `mee_lang_import_copie_da_memoria`, dopo `mee_lang_coda_traduci_pagina()` si legge `mee_lang_coda_copia_esistente()`. Se quella funzione restituisce un ID > 0, si registra sia la copia che l'originale in `toccati`. Ma se `mee_lang_coda_traduci_pagina` ha creato la copia con stato `publish` (invece di ereditare la bozza) e il successivo `wp_update_post` fallisce silenziosamente (post lock, capability), la copia resta pubblicata: una bozza dell'originale diventa una pagina pubblicata. Il requisito «una bozza resta bozza» viene violato.

**Correzione minima.** Verificare il risultato di `wp_update_post` e, se fallisce, cestinare la copia appena creata invece di registrarla:

```php
$aggiornato = wp_update_post( array( 'ID' => $copia_id, 'post_status' => get_post_status( $post_id ) ), true );
if ( is_wp_error( $aggiornato ) ) {
    wp_trash_post( $copia_id );
    continue;
}
```

---

## 4. `includes/import.php:828-842` — le lingue si accendono anche per gruppi in cui TUTTI i membri sono bozze

**Cosa si rompe.** Il codice salta una lingua solo se *quel singolo membro* è bozza (`'publish' !== get_post_status( $id_usato )`). Ma se un gruppo ha `it` pubblicato e `de` bozza, la lingua `de` non si accende (corretto). Però se un gruppo ha *solo* bozze (tutti i membri bozza), nessuna lingua si accende da quel gruppo — ma un altro gruppo con la stessa lingua pubblicata la accenderebbe. Il problema vero: la condizione è per-membro, non per-gruppo, e una lingua con *almeno una* pagina pubblicata in *qualche* gruppo si accende. Questo è il comportamento voluto (25/10). Ma il difetto è che la lingua si accende anche quando il membro pubblicato è in una lingua che l'utente ha mappato a stringa vuota («non importare»): il check `continue` su bozza avviene *dopo* aver già filtrato i membri non validi, ma `gruppo_finale` contiene solo i membri validi (mappati). Quindi una lingua mappata a '' non è in `gruppo_finale`. OK, non è un bug.

Riconsiderando: il difetto reale è che `mee_lang_aggiungi_lingua` viene chiamato con la lingua del membro *anche se quel membro è una bozza*, perché il `continue` è dentro il loop ma la lingua potrebbe essere già stata accesa da un membro precedente dello stesso gruppo. No — il `continue` salta il membro bozza, quindi non si accende. OK.

Il difetto vero qui: **non c'è**. Rimuovo questo punto.

---

## 4 (corretto). `includes/import.php:1826-1839` — l'annulla riaccende il vecchio plugin con `activate_plugin(..., true)` (silent), saltando gli hook di attivazione

**Cosa si rompe.** `activate_plugin( $plugin, '', false, true )` — il quarto parametro `true` è `$silent`. Il vecchio plugin viene riattivato senza eseguire i suoi hook di attivazione. Se il plugin (es. WPML) registra tabelle, rewrite rules o option nel suo hook di attivazione, dopo l'annulla il sito resta in uno stato inconsistente: WPML acceso ma senza le sue rewrite rules, `/en/` dà 404. L'utente annulla l'import e il sito si rompe.

**Correzione minima.** Attivare senza silent e poi flushare le rewrite rules:

```php
activate_plugin( (string) $plugin_spento, '', false, false );
```
e dopo il loop, se `function_exists( 'flush_rewrite_rules' )`, chiamarla.

---

## 5. `includes/lettori-wpml.php:320-335` — `mee_lang_wpml_codici_ignoti()` interroga il DB senza `prepare` sul WHERE

**Cosa si rompe.** La query è:
```php
$usate = (array) $wpdb->get_col( "SELECT DISTINCT language_code FROM {$tabella} WHERE " . mee_lang_wpml_where_tipi() );
```
`mee_lang_wpml_where_tipi()` chiama internamente `$wpdb->prepare(...)`, quindi il risultato è già preparato. Ma la stringa finale concatena il WHERE preparato dentro una query non preparata. Se `mee_lang_wpml_where_tipi()` restituisse qualcosa di inatteso (es. un tipo con caratteri speciali), non c'è protezione. In pratica il rischio è basso perché i tipi sono hardcoded, ma è un pattern fragile. Non è un break per l'utente.

Rimuovo questo punto — non è un difetto reale.

---

## 5 (corretto). `includes/import.php:1666-1669` — `mee_lang_import_ripulisci_marcatori` scrive nel DB con `$wpdb->update` senza invalidare la cache degli oggetti

**Cosa si rompe.** Il codice chiama `clean_post_cache()` dopo l'update, quindi la cache del post viene invalidata. Ma `$wpdb->update` non passa per `wp_update_post`, quindi i hook `save_post` non scattano e plugin che si agganciano a `save_post` (es. cache di pagina, indicizzazione) non vengono notificati. Su un sito con un plugin di cache (WP Rocket, W3 Total Cache), dopo l'import le pagine mostrano ancora il testo con i marcatori `[:en]...[:it]...` perché la cache non è stata invalidata. L'utente vede tutte le lingue insieme.

**Correzione minima.** Dopo `clean_post_cache()`, chiamare anche `wp_cache_delete( $post_id, 'posts' )` e, se disponibile, `clean_post_cache` è già fatto. In alternativa usare `wp_update_post()` invece di `$wpdb->update()` — ma il commento dice che si usa `$wpdb->update` per evitare i filtri del plugin fonte. Soluzione: mantenere `$wpdb->update` ma aggiungere `clean_post_cache` (già presente) più `do_action( 'save_post', $post_id, get_post( $post_id ), false )` per notificare i plugin di cache.

---

## 6. `includes/lettori-translatepress.php:121-135` — `mee_lang_tp_tabella_esiste` confronta il nome della tabella con `strcasecmp`, ma `SHOW TABLES LIKE` è case-insensitive su Windows e case-sensitive su Linux

**Cosa si rompe.** Su un hosting Linux (la maggioranza), `SHOW TABLES LIKE 'wp_trp_dictionary_en_us_it_it'` restituisce il nome esatto se esiste. Ma se la tabella è stata creata con un prefisso diverso (es. `WP_` maiuscolo), il confronto `strcasecmp` passa anche se il case differisce, e poi le query successive falliscono perché il nome esatto non corrisponde. Risultato: l'import dice «0 stringhe» su un sito TranslatePress che ne ha migliaia, perché `tabella_esiste` restituisce true ma le query usano il nome con case sbagliato.

**Correzione minima.** Usare il nome restituito da `SHOW TABLES` invece di quello costruito:

```php
$trovata = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $pattern ) );
return is_string( $trovata ) && '' !== $trovata;
```
e usare `$trovata` (il nome reale) nelle query successive. Ma questo richiede di propagare il nome reale. Correzione minima più semplice: rimuovere il `strcasecmp` e fare confronto esatto case-sensitive:

```php
return is_string( $trovata ) && $trovata === $tabella;
```

---

## 7. `includes/import.php:1590-1613` — `mee_lang_import_copie_da_memoria` non rimuove il filtro `pre_option_mee_lang_fornitore` se `mee_lang_coda_traduci_pagina` muore con un fatal

**Cosa si rompe.** Il filtro viene aggiunto prima del loop e rimosso dopo. Se `mee_lang_coda_traduci_pagina` genera un fatal error (es. memoria esaurita su un sito con 500 pagine), il filtro resta attivo per tutta la richiesta successiva: il fornitore resta forzato a 'manuale' e le traduzioni normali del sito (non import) usano solo la memoria, senza chiamare il fornitore a pagamento. L'utente non capisce perché le traduzioni si fermano.

**Correzione minima.** Usare `try/finally` (PHP 7+) o registrare il filtro con una funzione che si rimuove da sola:

```php
$solo_memoria = function () { return 'manuale'; };
add_filter( 'pre_option_mee_lang_fornitore', $solo_memoria );
try {
    // ... loop ...
} finally {
    remove_filter( 'pre_option_mee_lang_fornitore', $solo_memoria );
}
```

---

## 8. `includes/lettori-polylang.php:426-466` — `mee_lang_pll_gruppo` scarta il gruppo se `membri` è vuoto, ma non se ha solo ignoti

**Cosa si rompe.** La condizione è `array() === $membri || count( $membri ) + count( $ignoti ) < 2`. Se un gruppo ha 2 membri ignoti e 0 mappati, `membri` è vuoto → scartato (orfano). Corretto. Ma se ha 1 mappato + 1 ignoto, passa. Poi in `mee_lang_import_adotta_gruppo`, `membri_validi` include gli ignoti solo se l'utente li ha mappati. Se l'utente non li mappa, il gruppo ha 1 membro valido → `adotta_gruppo` restituisce false (fallito). Ma il gruppo era stato contato come «valido» nel preventivo. Discrepanza: il preventivo dice N gruppi, l'import ne fa meno. Non è un break (i falliti vengono contati), ma il numero «da fare» nel preventivo è ottimistico.

**Correzione minima.** Nel preventivo (`mee_lang_pll_statistiche_gruppi`), contare come «validi» solo i gruppi che hanno almeno 2 membri *mappati* (non ignoti), oppure documentare che gli ignoti possono far fallire il gruppo. La correzione più onesta: nel dry-run, calcolare `validi` con la stessa logica di `adotta_gruppo` (membri mappati >= 2 dopo la mappa confermata). Ma la mappa confermata non è nota al dry-run. Quindi: lasciare così e accettare che alcuni gruppi «validi» possano fallire. Non è un break.

Rimuovo questo punto — è un limite noto, non un difetto.

---

## 8 (corretto). `includes/import.php:1240-1273` — la fase termini WPML usa `$quanti` (25) come offset, ma `mee_lang_wpml_gruppi_termini` legge `$quanti` gruppi per volta

**Cosa si rompe.** `termini_da` avanza di `$quanti` (25) ogni pezzo. Ma `mee_lang_wpml_trids_termini` fa `LIMIT $da, $quanti`. Se ci sono 30 trid, il primo pezzo legge 25, il secondo legge `LIMIT 25, 25` = 5. OK. Ma `termini_fatti` viene incrementato di `count(membri) + count(non_mappati)` del blocco. Se un trid ha 4 membri, `termini_fatti` += 4. Ma `termini` (totale) è il conteggio di tutti i termini validi. Se `termini_fatti` supera `termini` (perché il conteggio nel dry-run usa una logica diversa), il `min()` lo clampa. OK. Non è un break.

Rimuovo questo punto.

---

## 8 (corretto). `includes/import.php:1003-1009` — `mee_lang_import_lingue_prima` viene scritto con `update_option(..., false)` (no autoload), ma letto con `get_option` senza specificare

**Cosa si rompe.** `update_option( 'mee_lang_import_lingue_prima', $lingue_prima, false )` — il terzo parametro `false` significa «non autoload». `get_option( 'mee_lang_import_lingue_prima', array() )` (senza autoload param) legge comunque il valore. Non è un break. Ma se l'option è grande (molti lavori), non è in autoload, quindi ogni lettura fa una query. Minor.

Rimuovo questo punto.

---

## 8 (corretto). `includes/import.php:1778-1781` — l'annulla ripristina il testo dei marcatori solo se `mee_lang_import_ripristina_testo` restituisce true, ma non verifica che il post sia ancora nel DB

**Cosa si rompe.** Se un post è stato cancellato tra l'import e l'annulla, `mee_lang_import_ripristina_testo` chiama `$wpdb->update` su un ID inesistente (0 righe aggiornate) e restituisce true (perché `clean_post_cache` è stato chiamato). Poi `delete_post_meta` su un post inesistente restituisce false. Il contatore `puliti` non incrementa. Non è un break (il post non c'è più, niente da pulire).

Rimuovo questo punto.

---

## 8 (corretto). `includes/import.php:1343-1345` — `mee_lang_import_spegni_fonte` viene chiamato a ogni pezzo in cui lo stato diventa `finito`, ma se il lavoro è già finito e viene richiamato, spegne di nuovo

**Cosa si rompe.** Se il browser richiama `mee_lang_import_un_pezzo` su un lavoro già finito, la funzione esce subito (riga 1168: `if ( 'in_corso' !== $lavoro['stato'] ... ) return ...`). Quindi `spegni_fonte` non viene richiamato. OK, non è un break.

Rimuovo questo punto.

---

## 8 (corretto). `includes/lettori-wpml.php:713-744` — `mee_lang_wpml_termine_valido` usa `$wpdb->term_taxonomy` direttamente, ma se il prefisso è diverso da `wp_`, `$wpdb->term_taxonomy` è già corretto

**Cosa si rompe.** `$wpdb->term_taxonomy` è una proprietà di `$wpdb` che contiene il nome completo della tabella (con prefisso). Quindi è corretto. Non è un break.

Rimuovo questo punto.

---

## 8 (corretto). `includes/lettori-qtranslatex.php:92-103` — `mee_lang_qtx_estrai_testo` usa `$lingue` (array di codici qTranslate) per filtrare, ma `mee_lang_qtx_lingue()` restituisce codici qTranslate, non mee-lang

**Cosa si rompe.** Il filtro `in_array( $codice, $lingue, true )` confronta il codice qTranslate della parte con l'elenco delle lingue qTranslate. Corretto. Ma `$base` viene impostato a `$lingue[0]` se vuoto, che è un codice qTranslate. Poi `$parti[ $base ]` cerca la parte nella lingua base. Corretto. Non è un break.

Rimuovo questo punto.

---

## 8 (corretto). `includes/import.php:1574` — `mee_lang_import_copie_da_memoria` usa `array_slice` su `mee_lang_lettori_contenuti_pubblicati()`, ma quella funzione legge dal DB con `ORDER BY ID ASC`

**Cosa si rompe.** Se tra un pezzo e l'altro vengono aggiunti nuovi post (es. l'utente crea una pagina durante l'import), l'offset `copie_da` non corrisponde più e alcuni post vengono saltati o duplicati. Su un sito con 500 pagine e un import che dura minuti, è realistico che l'utente crei una pagina nel frattempo. Risultato: alcune pagine non ricevono la copia tradotta.

**Correzione minima.** Usare un cursore basato su ID invece di offset numerico: passare l'ultimo ID processato e leggere `WHERE ID > $ultimo_id ORDER BY ID ASC LIMIT $quanti`.

---

## DUBBI

- **`includes/import.php:1284`** — `mee_lang_import_un_pezzo_stringhe( $lavoro['id'], 100 )` è hardcoded a 100. Se il hosting ha un timeout molto basso (15s), 100 stringhe potrebbero non bastare. Ma il motore è progettato per 25 gruppi per pezzo, e le stringhe sono più leggere. Non sono sicuro che sia un break.

- **`includes/import.php:1325`** — `mee_lang_import_copie_da_memoria( ..., 10 )` crea 10 copie per pezzo. Ogni copia chiama `mee_lang_coda_traduci_pagina` che potrebbe fare chiamate al fornitore (ma il filtro forza 'manuale'). Se il fornitore è 'manuale', è solo memoria, quindi veloce. Non sono sicuro che 10 sia troppo.

- **`includes/lettori-wpml.php:889`** — la query delle stringhe non usa `prepare` per i nomi delle tabelle (interpolati). I nomi vengono da `$wpdb->prefix` + nome fisso, quindi non c'è injection. Ma il phpcs ignora il warning. Non è un break.

- **`includes/import.php:164-165`** — `mee_lang_import_normalizza` non valida `fase` contro un elenco noto. Se un lavoro vecchio ha `fase = 'foo'`, il motore non lo gestisce e il lavoro resta bloccato. Ma è un caso limite (lavoro scritto da versione vecchia). Non sono sicuro che sia un break reale.

---

## Riepilogo dei difetti confermati (dal più grave)

1. **`lettori-wpml.php:908-956`** — WPML filtra le lingue e mappa i codici nel lettore, causando drift del puntatore e re-processing.
2. **`import.php:1201-1202`** — il puntatore dei gruppi avanza di `$quanti` anche se il lettore restituisce meno gruppi, perdendo gruppi reali.
3. **`import.php:1324-1338`** — la fase copie non verifica il risultato di `wp_update_post`, rischiando di lasciare pubblicate bozze.
4. **`import.php:1826-1839`** — l'annulla riaccende il vecchio plugin in modalità silent, saltando gli hook di attivazione (rewrite rules mancanti → 404).
5. **`import.php:1574`** — la fase copie usa offset numerico su una lista che può cambiare durante l'import, saltando post.
6. **`import.php:1590-1613`** — il filtro `pre_option_mee_lang_fornitore` non viene rimosso se c'è un fatal error.
7. **`import.php:1666-1669`** — `ripulisci_marcatori` non notifica i plugin di cache, quindi le pagine mostrano ancora i marcatori.
8. **`lettori-translatepress.php:121-135`** — `tabella_esiste` usa `strcasecmp`, che su Linux può dare falsi positivi con case diverso.