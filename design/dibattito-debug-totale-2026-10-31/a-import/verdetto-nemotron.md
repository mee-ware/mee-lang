# Verdetto di nemotron (nemotron-3-ultra)

gettoni in entrata: 83298 | in uscita: 7167 | secondi: 233 | tentativo: 1

---

Dopo un'analisi completa del codice, ecco i difetti veri che ho trovato, ordinati per gravità:

---

### 1. `includes/import.php:1340-1345` — **Il vecchio plugin si spegne PRIMA che le traduzioni siano visibili**

```php
if ( 'finito' === $lavoro['stato'] ) {
    mee_lang_import_spegni_fonte( $lavoro['fonte'], $lavoro['id'] );
}
```

**Cosa si rompe**: L'ordine del titolare è «le traduzioni le voglio vedere immediatamente appena ho fatto l'import». Ma `mee_lang_import_spegni_fonte()` viene chiamato **dentro** `mee_lang_import_un_pezzo()`, **prima** che la risposta torni al browser. Se il browser si chiude o la richiesta fallisce dopo lo spegnimento ma prima che l'utente veda la conferma, il vecchio plugin è spento e le traduzioni non sono più raggiungibili (WPML/Polylang gestivano gli URL `/en/`, `/it/`). L'utente vede il sito rotto.

**Esempio concreto**: Sito con WPML, 500 pagine. L'ultimo pezzo finisce, `stato` diventa `finito`, WPML si spegne. La richiesta AJAX torna `200 OK` ma il browser ha già navigato via / l'utente chiude la scheda. Risultato: WPML spento, mee-lang non ha ancora rigenerato i permalink (quello è un passo separato), `/en/` dà 404.

**Correzione minima**: Spostare lo spegnimento **dopo** che il lavoro è segnato `finito` **e** la risposta è stata inviata. In pratica: non spegnere dentro `un_pezzo()`, ma in una chiamata AJAX separata `mee_lang_import_conferma_fine()` che il JavaScript chiama **dopo** aver mostrato "Fatto" all'utente.

---

### 2. `includes/import.php:1617-1618` — **`update_option` con `autoload = false` su option che deve essere autoloaded**

```php
update_option( 'mee_lang_import_lingue_prima', $lingue_prima, false );
update_option( 'mee_lang_import_fonte_spenta', $spenti, false );
```

**Cosa si rompe**: Il terzo parametro `false` forza `autoload = no`. Queste option vengono lette **a ogni richiesta** (in `mee_lang_import_annulla()` e nel pannello). Con `autoload = no` fanno una query extra per richiesta. Su un sito con 500 pagine e import attivo, sono decine di query inutili per caricamento pagina.

**Correzione minima**: Togliere il terzo parametro (default `true`) oppure usare `update_option(..., true)` esplicito.

---

### 3. `includes/import.php:1669` — **`wpdb->update` diretto su `wp_posts` bypassa i filtri e i hook**

```php
$wpdb->update( $wpdb->posts, $dopo, array( 'ID' => (int) $post->ID ) );
```

**Cosa si rompe**: La pulizia dei marcatori (WPGlobus/qTranslate) riscrive `post_title`, `post_content`, `post_excerpt` **senza passare per `wp_update_post`**. Qualsiasi plugin che usa `save_post`, `content_save_pre`, `wp_insert_post_data` non vede la modifica. Cache non invalidata, SEO plugin non aggiornano sitemap, revisioni non create.

**Esempio concreto**: Yoast SEO non ricalcola il punteggio, WP Rocket non invalida la cache, l'utente vede il testo pulito nel database ma la pagina servita è quella vecchia (cache) o lo score SEO è sbagliato.

**Correzione minima**: Usare `wp_update_post( array( 'ID' => $post->ID, 'post_title' => $dopo['post_title'], 'post_content' => $dopo['post_content'], 'post_excerpt' => $dopo['post_excerpt'] ) )` — accetta array e fa la cosa giusta (hook, revisioni, cache).

---

### 4. `includes/import.php:1698` — **Stesso problema nel ripristino (annulla)**

```php
$wpdb->update( $wpdb->posts, $campi, array( 'ID' => $post_id ) );
```

**Cosa si rompe**: L'annulla rimette il testo con i marcatori ma bypassa tutti i hook. Stessi problemi: cache, SEO, revisioni.

**Correzione minima**: `wp_update_post( array_merge( array( 'ID' => $post_id ), $campi ) )`.

---

### 5. `includes/import.php:1581-1582` — **Filtro `pre_option` aggiunto/rimosso dentro un ciclo, ma se muore a metà il filtro resta attivo**

```php
add_filter( 'pre_option_mee_lang_fornitore', $solo_memoria );
// ... ciclo su contenuti ...
remove_filter( 'pre_option_mee_lang_fornitore', $solo_memoria );
```

**Cosa si rompe**: Se `mee_lang_coda_traduci_pagina()` lancia un'eccezione (es. memoria esaurita, errore DB), il `remove_filter` non viene eseguito. Da quel momento **tutte** le traduzioni successive useranno solo la memoria (fornitore 'manuale'), anche quelle che dovrebbero usare DeepL/Google. Il sito smette di tradurre automaticamente senza che nessuno se ne accorga.

**Correzione minima**: Usare `try/finally` (richiede PHP 5.6+, WordPress lo richiede) oppure registrare una `shutdown_function` che rimuove il filtro.

---

### 6. `includes/lettori-wpml.php:369` — **`$wpdb->prepare` con placeholder generati dinamicamente ma array passato come argomenti separati**

```php
$segnaposti = implode( ', ', array_fill( 0, count( $tipi ), '%s' ) );
return $wpdb->prepare( "element_type IN ({$segnaposti})", $tipi );
```

**Cosa si rompe**: `$wpdb->prepare` si aspetta argomenti **separati** (`, $tipi[0], $tipi[1], ...`), non un array. Passa l'array come **singolo** argomento → query rotta, `IN ('Array')` o errore SQL.

**Esempio concreto**: `mee_lang_wpml_tipi_importati()` torna `['post_page', 'post_post', 'post_product']`. La query diventa `element_type IN (%s)` con un solo placeholder ma 3 valori nell'array → MySQL errore o risultati vuoti. L'import WPML porta 0 gruppi.

**Correzione minima**: 
```php
$placeholders = implode( ',', array_fill( 0, count( $tipi ), '%s' ) );
$query = "element_type IN ({$placeholders})";
return $wpdb->prepare( $query, ...$tipi );  // spread operator PHP 5.6+
```
Oppure `call_user_func_array( array( $wpdb, 'prepare' ), array_merge( array( $query ), $tipi ) )` per compatibilità.

---

### 7. `includes/lettori-wpml.php:698-706` — **Stesso bug in `mee_lang_wpml_trids_termini()`**

```php
$segnaposto = implode( ',', array_fill( 0, count( $tipi ), '%s' ) );
$sql = "SELECT trid FROM {$tabella} WHERE element_type IN ({$segnaposto}) GROUP BY trid ORDER BY trid ASC";
$valori = $tipi;
if ( (int) $quanti > 0 ) {
    $sql .= ' LIMIT %d, %d';
    $valori[] = max( 0, (int) $da );
    $valori[] = max( 1, (int) $quanti );
}
$query = $wpdb->prepare( $sql, $valori );  // BUG: array passato come singolo argomento
```

**Cosa si rompe**: Import termini WPML porta 0 risultati. Stesso motivo del #6.

---

### 8. `includes/lettori-translatepress.php:176-181` — **Query SQL con nomi tabella interpolati (non preparati) — rischio SQL injection se `$wpdb->prefix` fosse manipolabile**

```php
$query = $wpdb->prepare(
    "SELECT COUNT(*) FROM `{$tabelle['dizionario']}` WHERE `status` != %d",
    0
);
```

**Cosa si rompe**: I nomi tabella (`$tabelle['dizionario']`, `$tabelle['gettext']`, `$tabelle['originali']`) vengono **interpolati** nella stringa SQL prima del `prepare()`. Anche se derivano da `$wpdb->prefix` (che è interno), la pratica è sbagliata e i tool di analisi statica (PHPStan, Psalm, phpcs) la segnalano come vulnerabilità. Se un filtro modificasse `$wpdb->prefix` (improbabile ma possibile), sarebbe iniettabile.

**Correzione minima**: Usare `$wpdb->prepare` solo per i **valori**, i nomi tabella vanno validati con `esc_sql` o `sanitize_title` prima. Qui: `$tabelle['dizionario'] = esc_sql( $tabelle['dizionario'] )` prima della query. Meglio: usare `$wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status != %d", $tabelle['dizionario'], 0 ) )` — ma `%i` non esiste per nomi tabella. La via WordPress: `$wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}trp_dictionary_... WHERE status != 0" )` con nomi costruiti da costanti, non da input.

---

### 9. `includes/lettori-translatepress.php:273` — **Stesso problema + `...$parametri` con array misti (stringhe e interi)**

```php
$sql = implode( ' UNION ALL ', $fonti ) . ' ORDER BY `origine`, `riga` LIMIT %d OFFSET %d';
$parametri[] = $limite;
$parametri[] = $scarto;
$risultati = $wpdb->get_results( $wpdb->prepare( $sql, ...$parametri ) );
```

**Cosa si rompe**: `$parametri` contiene prima i valori per i placeholder `%d`/`%s` delle singole query (0, ''), poi `$limite`, `$scarto`. Ma `$fonti` ha **due** query ognuna con un placeholder. L'ordine dei placeholder nel SQL finale è: `%d` (dizionario), `%s` (gettext), `%d` (LIMIT), `%d` (OFFSET). `$parametri` = `[0, '', 100, 0]` → corretto **solo se** entrambe le tabelle esistono. Se manca una tabella, `$fonti` ha una sola query → placeholder mismatch → query rotta o risultati sbagliati.

**Correzione minima**: Costruire `$parametri` in parallelo a `$fonti`, non fare `array_merge` dopo.

---

### 10. `includes/import.php:1201-1202` — **Puntatore `$lavoro['da']` avanza di `$quanti` anche se il lettore ha restituito meno gruppi (orfani scartati)**

```php
$letto = mee_lang_lettore_gruppi( $lavoro['fonte'], (int) $lavoro['da'], $quanti );
$lavoro['da'] = (int) $lavoro['da'] + $quanti;
```

**Cosa si rompe**: Il commento alle righe 1186-1200 dice esplicitamente: «il puntatore avanza di esattamente `$quanti`. Cosi' funziona con qualunque lettore: sia che conti le righe della sua tabella (WPML), sia che conti i gruppi.» Ma **Polylang** usa `get_terms( 'post_translations', offset, number )` — l'offset è sulla **tabella dei termini**, non sui gruppi validi. Se nel blocco ci sono 25 termini ma 5 sono orfani (scartati), `mee_lang_pll_gruppi()` ne restituisce 20. Il puntatore avanza di 25 → i 5 orfani **non vengono mai rivisti** (va bene, sono orfani), ma **anche i gruppi validi successivi si spostano**: il prossimo blocco parte da offset 50, ma i gruppi validi erano 20 nel primo blocco + 20 nel secondo = 40, non 50. Si **saltano gruppi validi**.

**Esempio concreto**: Polylang, 100 gruppi totali, 20 orfani sparsi. Blocco da 25. Primo blocco: offset 0, 25 termini → 20 validi + 5 orfani. Puntatore va a 25. Secondo blocco: offset 25, 25 termini → ma i termini 25-49 includono 5 orfani + 20 validi. Puntatore va a 50. Terzo blocco: offset 50... Alla fine `da` = 100, `fatti` = 80 (100 - 20 orfani). Ma `totale` = 100 (da `mee_lang_wpml_quanti_gruppi()` che conta **tutti** i trid/termini). La barra si ferma a 80/100 = 80% e non finisce mai. L'utente vede "Importate 80 pagine su 100" e il lavoro non passa a `finito`.

**Correzione minima**: Il puntatore deve avanzare del **numero di termini/righe letti dalla fonte**, non di `$quanti`. Cambiare `$lavoro['da'] += $quanti` in `$lavoro['da'] += count( $letto_raw )` dove `$letto_raw` è l'array grezzo restituito dalla query della fonte (prima di filtrare orfani). Richiede che i lettori restituiscano anche il conteggio grezzo, o che `mee_lang_lettore_gruppi()` torni un array con `gruppi` e `letti_grezzi`.

---

### 11. `includes/import.php:1227-1229` — **`totale` sovrascritto con `fatti` rompe la barra se ci sono orfani**

```php
if ( (int) $lavoro['fatti'] < (int) $lavoro['totale'] ) {
    $lavoro['totale'] = (int) $lavoro['fatti'];
}
```

**Cosa si rompe**: `totale` viene inizializzato da `mee_lang_import_prova()` come `gruppi` totali (compresi orfani). Alla fine dei gruppi, se `fatti < totale` (perché ci sono orfani), `totale` diventa `fatti`. Ma `fatti` conta **tutti** i gruppi processati (validi + orfani). Se `orfani > 0`, `fatti` = `validi + orfani` = `totale_originale`. La condizione `fatti < totale` è **falsa** (sono uguali), `totale` non cambia. Ma se per qualche motivo `fatti < totale` (es. timeout a metà), `totale` si abbassa e la barra mostra 100% prima del tempo.

**Correzione minima**: Non toccare `totale`. Usare un campo separato `validi` per la barra. O calcolare `percentuale = fatti / totale_originale * 100` nel frontend.

---

### 12. `includes/import.php:1325-1333` — **Fase "copie": `copie_da` avanza di `lette` ma `lette` è il numero di contenuti processati, non di copie create**

```php
$pezzo_copie = mee_lang_import_copie_da_memoria( (int) $lavoro['copie_da'], 10 );
$lavoro['copie_da']    = (int) $lavoro['copie_da'] + (int) $pezzo_copie['lette'];
$lavoro['copie_fatte'] = (int) $lavoro['copie_fatte'] + count( $pezzo_copie['create'] );
if ( 0 === (int) $pezzo_copie['lette'] ) {
    $lavoro['fase']  = 'fine';
    $lavoro['stato'] = 'finito';
}
```

**Cosa si rompe**: `mee_lang_import_copie_da_memoria()` processa `$quanti` contenuti (default 10) e torna `lette` = quanti ne ha guardati. Ma `copie_da` è usato come **offset** per `array_slice( mee_lang_lettori_contenuti_pubblicati(), $da, $quanti )`. Se `lette` < `quanti` (ultimo blocco), `copie_da` avanza correttamente. Ma se **nessuna copia viene creata** in un blocco (es. contenuti già tradotti, o memoria vuota), `lette` = 10, `create` = [], `copie_da` avanza di 10. Va bene. Il problema è la condizione di fine: `if ( 0 === $pezzo_copie['lette'] )` — `lette` è 0 **solo** quando `array_slice` restituisce array vuoto (offset oltre la fine). Ma `mee_lang_lettori_contenuti_pubblicati()` torna **tutti** i contenuti (pubblicati + bozze + ecc. per ordine 31/10). Se ce ne sono 5000, `copie_da` avanza di 10 per volta → 500 chiamate AJAX. Timeout assicurato su hosting da 30s.

**Correzione minima**: Aumentare `$quanti` da 10 a 100 (o parametrizzabile). E aggiungere un limite massimo di pezzi per fase (es. 50 pezzi = 5000 contenuti) oltre cui si ferma e dice "troppi contenuti, usa WP-CLI".

---

### 13. `includes/import.php:1778-1789` — **`delete_post_meta` dentro ciclo su TUTTI i meta nostri, anche se non esistono — query inutili**

```php
foreach ( mee_lang_import_meta_nostri() as $chiave ) {
    $fatto = delete_post_meta( (int) $post_id, (string) $chiave );
    if ( $fatto ) {
        $tolto = true;
    }
}
```

**Cosa si rompe**: `delete_post_meta` fa una query DELETE per meta **anche se non esiste**. Su 500 pagine × 3 meta = 1500 query DELETE inutili (la maggior parte non trova niente). L'annulla diventa lentissimo.

**Correzione minima**: Prima leggere quali meta esistono con `get_post_meta( $post_id )` (una query), poi cancellare solo quelli. O usare `delete_post_meta( $post_id, 'mee_lang' )` ecc. singolarmente — ma `delete_post_meta` senza valore cancella **tutte** le occorrenze di quella chiave (giusto), e fa una query sola per chiave. 3 query per post vs 1500. Cambiare il ciclo in:
```php
foreach ( array( 'mee_lang', 'mee_lang_base', 'mee_lang_gruppo' ) as $chiave ) {
    delete_post_meta( $post_id, $chiave );
}
```
(La funzione `mee_lang_import_meta_nostri()` torna già questo array fisso.)

---

### 14. `includes/lettori.php:590-593` — **`mee_lang_lettori_contenuti_pubblicati()` include bozze/private/future ma il nome e il commento dicono "PUBBLICATI"**

```php
$parametri  = array_merge( array( 'publish', 'draft', 'pending', 'private', 'future' ), $tipi );
$sql        = "SELECT ... WHERE post_status IN (%s, %s, %s, %s, %s) ...";
```

**Cosa si rompe**: I lettori qTranslate/WPGlobus/TranslatePress (che usano questa funzione per leggere stringhe dai contenuti) leggono **anche bozze, private, future**. Le stringhe estratte finiscono nella memoria delle traduzioni. Poi in fase "copie" si creano pagine tradotte **anche per bozze private** (vedi `import.php:1588` — `get_post_status( $post_id )` prende lo stato dell'originale). Risultato: l'import crea pagine tradotte per contenuti che non dovrebbero essere pubblici (bozze interne, pagine future, private). L'utente vede pagine tradotte "fantasma" nel frontend se i permalink le espongono.

**Correzione minima**: Rinominare la funzione in `mee_lang_lettori_contenuti_importabili()` e aggiornare il commento. O separare: una funzione per "contenuti da cui estrarre stringhe" (tutti gli stati tranne trash/auto-draft) e una per "contenuti da cui creare copie" (solo publish, come da ordine 25/10 — ma ordine 31/10 dice "se non pubblicate restano in draft", quindi le copie delle bozze vanno create come bozze. Va bene così, ma il nome è fuorviante).

---

### 15. `includes/import.php:1005-1009` — **`mee_lang_import_lingue_prima` salva lo stato delle lingue PRIMA dell'import, ma `mee_lang_elenco_archiviato()` potrebbe non esistere ancora**

```php
if ( function_exists( 'mee_lang_elenco_archiviato' ) ) {
    $lingue_prima                  = (array) get_option( 'mee_lang_import_lingue_prima', array() );
    $lingue_prima[ $lavoro['id'] ] = mee_lang_elenco_archiviato();
    update_option( 'mee_lang_import_lingue_prima', $lingue_prima, false );
}
```

**Cosa si rompe**: Se `mee_lang_elenco_archiviato()` non esiste (modulo lingue non caricato), l'option non viene salvata. All'annulla (`import.php:1854-1861`), `$lingue_prima[ $id ]` non c'è → le lingue accese dall'import **non vengono spente**. Il sito resta con lingue attive che non dovrebbero esserlo.

**Correzione minima**: Spostare questo blocco **dopo** che il modulo lingue è sicuramente caricato (es. in `mee_lang_import_un_pezzo()` prima della fase gruppi, dove `mee_lang_aggiungi_lingua` viene chiamata). O rendere `mee_lang_elenco_archiviato()` sempre disponibile (caricare il modulo lingue all'init del plugin).

---

---

## DUBBI (non sicuri al 100%, ma sospetti)

### D1. `includes/import.php:788-796` — **`mee_lang_base` scritto solo se vuoto, ma se esiste ed è SBAGLIATO non viene corretto**

```php
if ( $id !== $base_id && '' === (string) $leggi_meta( $id, 'mee_lang_base', true ) ) {
    $aggiorna_meta( $id, 'mee_lang_base', $base_id );
}
```

Se un post ha già `mee_lang_base` puntante a un ID sbagliato (es. import parziale precedente, o dato corrotto), l'import **non lo corregge**. Il gruppo diventa incoerente. `mee_lang_import_gia_fatto()` controlla coerenza (riga 324-329) e direbbe `false` → il gruppo verrebbe riadottato → ma `adotta_gruppo` vede `tutti_nostri = false` (perché `mee_lang_base` sbagliato) e riscrive `mee_lang` e `mee_lang_gruppo` ma **non** `mee_lang_base` (perché non è vuoto). Risultato: gruppo incoerente per sempre.

### D2. `includes/import.php:1308` — **Fase "copie" attivata solo se `stringhe_salvate > 0`, ma TranslatePress/WPGlobus/qTranslate potrebbero avere stringhe salvate = 0 (già in memoria) e comunque pagine da creare**

```php
$lavoro['fase']     = (int) $lavoro['stringhe_salvate'] > 0 ? 'copie' : 'fine';
```

Se l'utente ha già importato le stringhe in un lavoro precedente (memoria popolata), `stringhe_salvate` = 0 (tutto saltato perché già in memoria). Ma le pagine tradotte non esistono ancora in mee-lang. La fase "copie" viene saltata → le traduzioni non diventano pagine visibili.

### D3. `includes/lettori-wpml.php:496` — **`mee_lang_wpml_post_valido()` usa `mee_lang_lettori_post_valido()` che accetta 'draft', 'pending', 'private', 'future' (riga 124 lettori.php). Ma WPML potrebbe avere traduzioni di post nel cestino (`trash`) che restano in `icl_translations`. Il controllo `! mee_lang_wpml_post_valido( $id )` le scarta — corretto. Ma `mee_lang_wpml_quanti_gruppi()` (riga 426-438) conta **tutti** i trid distinti, inclusi quelli che hanno SOLO post nel cestino. Il preventivo dice "100 gruppi", l'import ne adotta 80 (20 orfani = gruppi con post trash). La barra non arriva mai a 100%. Già coperto dal #10/#11.**

### D4. `includes/import.php:1841-1849` — **Annulla manda nel cestino le copie create (`wp_trash_post`), ma se il cestino è disabilitato (`EMPTY_TRASH_DAYS = 0`) vengono eliminate definitivamente. L'utente non può recuperarle.**

### D5. `includes/lettori-translatepress.php:102-119` — **`mee_lang_tp_codice_tabella()` risolve lo slug nel locale, ma se lo slug non corrisponde a nessuna lingua configurata, torna lo slug originale. Poi `mee_lang_tp_sanifica_codice()` lo valida con regex `/^[A-Za-z0-9_-]+$/`. Se lo slug ha caratteri strani (es. `zh-CN` con trattino), passa. Ma i nomi tabella TranslatePress usano `_` non `-` (`wp_trp_dictionary_en_us_zh_cn`). Il codice tabella viene costruito con `strtolower( $base ) . '_' . strtolower( $codice )` — se `$codice` è `zh-CN`, la tabella diventa `..._zh-cn` che **non esiste** (TranslatePress usa `zh_cn`). L'import porta 0 stringhe per quella lingua.**

---

## Riepilogo priorità

| # | File:Riga | Gravità | Tipo |
|---|-----------|---------|------|
| 1 | import.php:1340 | **Critico** | Vecchio plugin spento prima che traduzioni siano visibili |
| 2 | import.php:1669 | **Critico** | `wpdb->update` bypassa hook/cache/SEO |
| 3 | import.php:1698 | **Critico** | Stesso in annulla |
| 4 | lettori-wpml.php:369 | **Critico** | `prepare` con array → query rotta, import WPML = 0 |
| 5 | lettori-wpml.php:706 | **Critico** | Stesso, import termini = 0 |
| 6 | import.php:1581 | **Alto** | Filtro `pre_option` leak su eccezione |
| 7 | import.php:1201 | **Alto** | Puntatore avanza male su Polylang → gruppi saltati / barra non finisce |
| 8 | lettori-translatepress.php:176 | **Medio** | SQL interpolation (rischio teorico) |
| 9 | lettori-translatepress.php:273 | **Medio** | Placeholder mismatch se tabella manca |
| 10 | import.php:1617 | **Medio** | `autoload=false` su option lette sempre |
| 11 | import.php:1778 | **Medio** | Annulla lento (query inutili) |
| 12 | import.php:1325 | **Medio** | Fase copie troppo lenta (10 per pezzo) |
| 13 | import.php:1227 | **Basso** | `totale` sovrascritto male |
| 14 | lettori.php:590 | **Basso** | Nome funzione fuorviante |
| 15 | import.php:1005 | **Basso** | `lingue_prima` non salvata se modulo lingue non caricato |