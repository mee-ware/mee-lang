# Compito scrittore B, quinto giro — il motore d'import e il pannello

Sei lo **scrittore B** di **mee-lang** in `/Users/test/Sviluppo_Locale`. Quattro
giri andati bene (`traduttore.php`, `coda.php`, il pannello a 2343 righe: 985
prove verdi). Questo giro e' **l'import**: portare dentro mee-lang chi ha gia'
un sito multilingue, senza fargli rifare niente a mano.

Ordine del titolare: *«Fai l'import da tutti gli altri software che esistono:
WPML e' il primo, poi anche Polylang e tutti gli altri. Gli dobbiamo portare
tutti da noi.»*

**I lettori** (chi legge i dati di WPML e Polylang) li sta scrivendo lo scrittore
A **adesso**, con firme FISSE scritte qui sotto: **chiamale cosi', non
cambiarle**. Tu scrivi **il motore che adotta** e **il pannello**.

## Perimetro (scrivi SOLO questi file)
1. `mee-lang/includes/import.php` — **nuovo**: il motore (adotta, dry-run, annulla).
2. `mee-lang/tests/import.test.php` — **nuovo**.
3. `mee-lang/includes/pannello.php` — **allargalo**: la scheda **Importa**.
4. `mee-lang/assets/css/pannello.css` — solo le regole nuove.
5. `mee-lang/tests/pannello.test.php` — **allargalo**.

Non toccare: `lettori.php`, `lettori-wpml.php`, `lettori-polylang.php`,
`tests/lettori.test.php` (li sta scrivendo A), `segmenti.php`, `memoria.php`,
`relazioni.php`, `seo.php`, `traduttore.php`, `coda.php`, `lingue.php`,
`hreflang*`, `lingua-corrente.php`, `mee-lang.php`, `attivazione.php`,
`uninstall.php`, gli altri test.

Il lead ha gia' messo in `mee-lang.php` le righe che caricano i lettori e
`import.php`: **non toccare `mee-lang.php`**.

---

## Le funzioni di A (FIRME FISSE: chiamale cosi')

```
mee_lang_lettori()                      -> array( 'wpml' => array('nome','presente','stringhe','nota'), 'polylang' => ... )
mee_lang_lettori_presenti()             -> array( 'wpml', 'polylang' )   // solo quelli presenti
mee_lang_lettore_lingue( $fonte )       -> array( 'it' => array('locale'=>'it_IT','nome'=>'Italiano') )
mee_lang_lettore_lingua_base( $fonte )  -> 'it' | ''
mee_lang_lettore_gruppi( $fonte, $da = 0, $quanti = 50 )
                                        -> array( array( 'fonte','tipo','chiave','base'=>array('lingua','id'),
                                                         'membri' => array( 'it'=>array('id'=>10), 'de'=>array('id'=>12) ) ) )
mee_lang_lettore_quanti_gruppi( $fonte )-> int
mee_lang_lettore_orfani( $fonte )       -> int
mee_lang_lettore_stringhe( $fonte, $da = 0, $quanti = 100 )
                                        -> array( array( 'originale','tradotto','lingua_da','lingua_a' ) )
mee_lang_lettore_quante_stringhe( $fonte ) -> int
mee_lang_lettore_dry_run( $fonte )      -> array( 'lingue','base','gruppi','orfani','stringhe','termini','commenti','post','ignote' )
mee_lang_import_mappa_lingue( $fonte )  -> array( codice_fonte => codice_mee_lang )  // '' se non riconosciuta
```

**Proteggi OGNI chiamata con `function_exists()`** e prevedi il ripiego: se i
lettori non ci sono ancora, il pannello **non muore** e dice *«I lettori non
sono ancora installati.»* **Dillo nel resoconto** se c'erano.

---

## 1. `import.php` — il motore

### La regola che comanda tutto: **SI ADOTTA, NON SI RICREA**
Chi ha gia' le pagine tradotte **le tiene dove sono**. Il motore **non crea
copie nuove**: scrive i **nostri** meta sui post che esistono gia'.
Quindi:
- si scrive `mee_lang` (codice lingua) su **ogni** membro del gruppo;
- si scrive `mee_lang_base` = ID del membro della lingua base **solo sulle
  copie** (l'originale non ha quel meta, come in `mee_lang_crea_traduzione()`);
- si scrive `mee_lang_gruppo` = `array( lingua => ID )` su **ogni** membro, con
  la funzione che c'e' gia' (`mee_lang_scrivi_gruppo()`, protetta con
  `function_exists`);
- **la fonte non si cancella MAI**: niente `delete_post_meta` dei loro meta,
  niente `icl_*`, niente `pll_*`. La pulizia e' un passo separato, esplicito, e
  **non e' in questo giro**.

### Le funzioni (firme FISSE)

- `mee_lang_import_fonti()` → array `codice => array( 'nome' => 'WPML',
  'presente' => bool, 'gruppi' => int, 'stringhe' => int, 'lingue' => int )`.
  E' il riassunto per il pannello: *«Ho trovato WPML: 84 gruppi, 4 lingue, 312
  stringhe.»* Se i lettori non ci sono torna `array()`.

- `mee_lang_import_prova( $fonte )` → **il dry-run**, che **non scrive niente**:
  ```php
  array(
      'fonte'      => 'wpml',
      'lingue'     => array( 'it' => array( 'locale' => 'it_IT', 'nome' => 'Italiano' ), ... ),
      'base'       => 'it',
      'gruppi'     => 84,
      'post'       => 173,      // quanti post verrebbero adottati
      'orfani'     => 6,
      'stringhe'   => 312,
      'termini'    => 41,       // contati e NON importati: si dice
      'commenti'   => 3,
      'ignote'     => array( 'xx' ),   // lingue che non riconosciamo
      'gia_fatti'  => 12,       // gruppi gia' importati (idempotenza)
      'da_fare'    => 72,       // gruppi - gia_fatti
      'problemi'   => array( '6 gruppi hanno una sola pagina valida' ),  // frasi in italiano
  )
  ```
  **Deve essere provato che non scrive**: la prova conta le chiamate di scrittura
  sul finto e pretende **zero**.

- `mee_lang_import_adotta_gruppo( $gruppo, $lingue )` → `true`/`false`.
  Adotta **un** gruppo: controlla che i membri esistano ancora e che non siano
  gia' nostri (`mee_lang_lingua_del_post()` non vuoto **e** `mee_lang_gruppo`
  coerente → non si tocca niente, torna `true` e conta come "gia' fatto"),
  scrive i meta su tutti, e **registra gli ID toccati** per l'annulla.
  `$lingue` e' la mappa `array( codice_fonte => codice_mee_lang )`: se un membro
  ha una lingua non mappata (`''`), **quel membro si salta** e gli altri si
  adottano lo stesso; se restano meno di due membri, il gruppo si salta e si
  conta fra i falliti.

- `mee_lang_import_avvia( $fonte, $quanti = 25, $opzioni = array() )` →
  ```php
  array( 'id' => 'imp_...', 'fonte' => 'wpml', 'totale' => 84, 'fatti' => 0,
         'stato' => 'in_corso', 'adottati' => 0, 'falliti' => 0, 'creato' => int )
  ```
  Crea il lavoro e lo salva in option `mee_lang_import` (array di lavori, id =
  `uniqid`), **senza i dati dentro** (solo conteggi e puntatore). Se non c'e'
  niente da fare torna `array()`.
  `$opzioni` puo' contenere `'lingue' => array( codice_fonte => codice_mee_lang )`
  (la mappa confermata dall'utente, che vince su quella dedotta).

- `mee_lang_import_un_pezzo( $id, $quanti = 25 )` → come `mee_lang_coda_fa_un_pezzo()`:
  ```php
  array( 'fatti' => int, 'totale' => int, 'stato' => 'in_corso'|'finito'|'errore',
         'adottati' => int, 'falliti' => int, 'messaggio' => string )
  ```
  Fa **al massimo `$quanti` gruppi** e torna subito: e' il browser che richiama.
  Un gruppo che fallisce **non ferma tutto**: si annota e si passa al prossimo.
  Alla fine, se ci sono stringhe, le importa **a blocchi** con
  `mee_lang_import_un_pezzo_stringhe()`.

- `mee_lang_import_stringhe( $fonte, $da, $quanti, $mappa )` → array con
  `'lette'`, `'salvate'`, `'saltate'`. Ogni stringa si salva con
  **`mee_lang_memoria_salva_a_mano()`** (protetta con `function_exists`): una
  traduzione che c'era gia' **non si ritraduce mai**. Se `memoria.php` non c'e',
  si salta tutto e lo si dice (non si inventa una tabella).

- `mee_lang_import_ferma( $id )` → stato `'fermato'`.
- `mee_lang_import_elenco()` → i lavori, dal piu' recente.
- `mee_lang_import_lavoro( $id )` → il lavoro o `false`.
- `mee_lang_import_pulisci()` → toglie i lavori finiti piu' vecchi di un giorno
  **e** la registrazione degli ID dell'annulla vecchia di un giorno.

### L'annulla (obbligatorio: su un sito vero non si fanno esperimenti)

- `mee_lang_import_annulla( $id )` → array `( 'toccati' => int, 'puliti' => int )`.
  Toglie **solo i nostri tre meta** (`mee_lang`, `mee_lang_base`,
  `mee_lang_gruppo`) dai post registrati in quel lavoro. **Non tocca niente
  altro**: ne' i post, ne' i loro contenuti, ne' i meta dell'altro plugin.
  E' sicuro proprio perche' la fonte non e' mai stata cancellata.

### La ripresa a meta' (idempotenza)
- `mee_lang_import_gia_fatto( $post_id )` → `true` se quel post ha gia' i nostri
  meta **coerenti** (`mee_lang` non vuoto e `mee_lang_gruppo` che lo contiene).
  Il motore salta i gruppi gia' fatti: **import due volte non duplica niente**,
  ed e' una prova.
- L'avanzamento sta nell'option `mee_lang_import`: se il browser si chiude, il
  lavoro riprende da `$da` senza rifare i primi gruppi.

---

## 2. Il pannello — la scheda **Importa**

Aggiungi la **quinta scheda**: `Lingue / Traduci / SEO / Importa / Impostazioni`
(attenzione all'ordine: B ha messo SEO terza, Importa quarta, Impostazioni
ultima). Aggiorna la prova che conta le schede.

Contenuto, in quest'ordine (deve capirsi in dieci secondi, anche da un anziano):

1. **Cosa ho trovato** — una riga per ogni fonte presente:
   *«Ho trovato WPML su questo sito: 4 lingue, 84 gruppi di pagine, 312
   stringhe tradotte.»* Se non c'e' niente: *«Non ho trovato nessun altro
   plugin multilingue su questo sito. Non c'e' niente da importare: le lingue
   le scegli tu in "Lingue".»*
2. **Il bottone "Vediamo cosa importerebbe"** (prova a vuoto) — mostra il
   riassunto del dry-run **e la lista dei problemi in italiano semplice**:
   *«6 gruppi hanno una sola pagina valida e verranno saltati»*, *«2 lingue non
   le riconosco: sceglile tu»*.
3. **Le lingue da confermare** — se `ignote` non e' vuoto, per ognuna un
   `<select>` con le lingue di `mee_lang_lingue_disponibili()` e l'opzione
   *«Non importare questa lingua»*. Non si parte finche' non sono confermate.
4. **Il bottone "Importa adesso"** e **la barra di avanzamento** (riusa
   `.mee-lang-barra`): *«Importate 25 pagine su 84»* → *«Fatto: 84 gruppi
   importati, 312 stringhe. Le tue traduzioni sono di mee-lang.»* Se qualcuna
   e' andata male: *«80 importati, 4 saltati.»* con il perche'.
5. **Il riquadro "Cosa NON importo"**, onesto e chiaro:
   - *«Le categorie e i tag tradotti (41): mee-lang non ha ancora le traduzioni
     dei termini. Le conto e te lo dico, non le tocco.»*
   - *«I commenti tradotti (3): restano dove sono.»*
   - Per **TranslatePress, Weglot, qTranslate, Bogo, WPGlobus, MultilingualPress,
     Falange, Sublanguage**: *«Questo plugin non lo so leggere: le traduzioni
     restano sue. Se vuoi passare a mee-lang, esporta i testi e li rimettiamo
     dentro a mano.»* — **niente promesse false**.
6. **Il bottone "Annulla l'import"** con la conferma in chiaro: *«Toglie solo i
   dati di mee-lang. Le pagine e le traduzioni dell'altro plugin restano dove
   sono.»*
7. **La riga del dopo**: *«Quando hai controllato che le pagine sono a posto,
   puoi spegnere l'altro plugin: le traduzioni sono di mee-lang.»* **Non
   spegnere niente da soli** — mai `deactivate_plugins()`.

### Le due rotte AJAX
- `wp_ajax_mee_lang_import_pezzo` → `mee_lang_import_un_pezzo()` + JSON.
- `wp_ajax_mee_lang_import_prova` → `mee_lang_import_prova()` + JSON.
Entrambe con `check_ajax_referer( 'mee_lang_import', 'nonce' )` **e**
`current_user_can( 'manage_options' )`. Senza permesso: `wp_send_json_error`
con codice 403, **mai un fatal**.

### Le azioni admin_post
- `mee_lang_import_avvia_azione`, `mee_lang_import_ferma_azione`,
  `mee_lang_import_annulla_azione`: ognuna con `check_admin_referer()` e
  `current_user_can( 'manage_options' )`, come tutte le altre.
- Messaggi di esito nuovi: `import_avviato`, `import_fermato`, `import_annullato`,
  `import_niente`.

### Le nuove option
`mee_lang_import`, `mee_lang_import_toccati`, `mee_lang_import_lingue`.
**Vanno aggiunte a `mee_lang_cosa_si_cancella()` in `attivazione.php`**, che
**non e' nel tuo perimetro**: dillo nel resoconto e le aggiunge il lead. La
prova *«ogni option scritta dal pannello si cancella alla disinstallazione»*
deve continuare a passare: **se diventa rossa e' il segnale giusto**, non
nasconderlo.

---

## Prove

### `tests/import.test.php` (minimo 16)
WordPress finto scritto a mano, con contatori di scrittura (`update_post_meta`
conta le chiamate), i lettori **finti** (dichiarati nel test) e le funzioni di
`relazioni.php`/`memoria.php` finte.

1. `mee_lang_import_prova()` **non scrive niente**: zero `update_post_meta`,
   zero `update_option`, zero `wp_insert_post`.
2. `mee_lang_import_prova()` conta i post: 3 gruppi da 2 membri → `post = 6`.
3. `mee_lang_import_prova()` conta gli orfani dal lettore.
4. `mee_lang_import_prova()` dice `gia_fatti` e `da_fare` (idempotenza).
5. `mee_lang_import_adotta_gruppo()` scrive i tre meta su **tutti** i membri.
6. Sul membro della lingua base **non** scrive `mee_lang_base`; sulle copie
   **si'**, e vale l'ID del membro base.
7. Adottare **due volte** lo stesso gruppo non cambia niente e non duplica:
   la seconda volta non scrive (prova dell'idempotenza).
8. Un membro con lingua non mappata (`''`) si salta e gli altri si adottano.
9. Un gruppo che resta con **meno di due** membri validi si salta e si conta
   fra i falliti.
10. `mee_lang_import_avvia()` crea il lavoro con `totale` giusto e `fatti = 0`,
    e **non mette i dati dei post dentro l'option** (la prova guarda la option).
11. `mee_lang_import_un_pezzo( $id, 2 )` fa **2 gruppi**, non tutti.
12. Pezzo dopo pezzo arriva a `stato = 'finito'` con `fatti = totale`.
13. Un gruppo che fallisce **non ferma** gli altri, e `falliti` lo dice.
14. `mee_lang_import_annulla()` toglie **solo** i tre meta nostri e **non**
    tocca gli altri meta (la prova mette un meta finto `icl_translations` e
    pretende che ci sia ancora).
15. `mee_lang_import_ferma()` cambia lo stato e il pezzo dopo non fa niente.
16. `mee_lang_import_stringhe()` salva con `salva_a_mano` (**non** con
    `salva`), e una stringa con tradotto vuoto si salta.
17. Con i **lettori assenti** (chiama la funzione prima di dichiarare i finti)
    `mee_lang_import_prova()` torna un array vuoto o con `problemi`, e **non
    muore** (prova del ripiego).
18. `mee_lang_import_pulisci()` toglie i lavori finiti vecchi e **lascia**
    quelli in corso.

### `tests/pannello.test.php` (allargalo, minimo 8 prove nuove)
1. La scheda **Importa** c'e' ed e' **quarta** nell'ordine giusto.
2. Senza fonti presenti il pannello dice *«Non ho trovato nessun altro plugin
   multilingue»* e **non** mostra il bottone di import.
3. Con WPML presente mostra i numeri della fonte (lingue, gruppi, stringhe).
4. Il riquadro *«Cosa NON importo»* cita i termini e i commenti.
5. Le lingue non riconosciute hanno il loro `<select>`.
6. La barra di avanzamento compare quando c'e' un lavoro in corso e **non**
   quando non c'e'.
7. Il modulo dell'import porta il nonce e il permesso.
8. `mee_lang_import` e `mee_lang_import_toccati` stanno in
   `mee_lang_cosa_si_cancella()` (se no la prova e' **rossa** e va segnalata).

**Una prova che non puo' fallire non vale niente.** Rompi apposta **tre** cose,
una per volta, verifica che la prova diventa ROSSA, poi rimetti a posto:
(a) in `mee_lang_import_adotta_gruppo()` scrivi `mee_lang_base` **anche** sul
    membro base (prova 6);
(b) in `mee_lang_import_un_pezzo()` fai **tutti** i gruppi in un colpo (prova 11);
(c) in `mee_lang_import_annulla()` cancella **tutti** i meta del post invece dei
    nostri tre (prova 14).

## Regole dure
- Funzioni procedurali, prefisso `mee_lang_`, commenti in italiano, niente classi.
- Niente `suppress_filters`, niente chiamate di rete, niente `eval`.
- Ogni query con `$wpdb->prepare()`; i nomi di tabella da `$wpdb->prefix`.
- **Niente `deactivate_plugins()`, niente cancellazione dei dati dell'altro
  plugin, mai.** La fonte e' la rete di sicurezza del cliente.
- Ogni azione che scrive passa da `admin_post`/`wp_ajax` + nonce + permesso.
- Escaping con `esc_html`/`esc_attr`/`esc_url`; stringhe utente con
  `__( ..., 'mee-lang' )`.
- **Mai distruggere un dato del cliente**: in caso di dubbio non si scrive.

## Consegna
`php -l` su tutti i file toccati, poi **tutte** le prove del plugin:
```
php tests/import.test.php
php tests/lettori.test.php
php tests/traduttore.test.php
php tests/coda.test.php
php tests/memoria.test.php
php tests/segmenti.test.php
php tests/seo.test.php
php tests/relazioni.test.php
php tests/lingua-corrente.test.php
php tests/lingue.test.php
php tests/hreflang.test.php
php tests/pannello.test.php
```
Se `lettori.test.php` non esiste ancora o e' rossa perche' A sta scrivendo,
**dillo e basta**, non toccare il suo file.

Rispondi con: file scritti e righe; esito esatto di `php -l`; esito esatto di
tutte le prove; le tre modifiche che hanno fatto vedere il rosso; **cosa serve
che il lead faccia** fuori dal tuo perimetro; e cosa NON hai potuto provare. Se
qualcosa non ti torna, **dillo invece di inventare**.