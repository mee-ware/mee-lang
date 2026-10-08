# Compito scrittore B, quarto giro — il traduttore (innesti) e la coda

Sei lo **scrittore B** di **mee-lang** in `/Users/test/Sviluppo_Locale`. I primi
tre giri sono andati bene (`pannello.php` 2067 righe, 296 prove verdi, proposta B
e scheda SEO). Questo giro e' **il pezzo grosso**: il motore che manda davvero il
testo a un traduttore.

Il titolare ha detto: *«Vai avanti su quello, spaccamogli il culo»*. Il "quello"
e' questo: il cliente sceglie il fornitore, incolla **la sua** chiave, e il sito
si traduce. Niente server nostro in mezzo, la chiave resta sul sito del cliente,
e **una frase gia' tradotta non si paga mai due volte**.

## Perimetro (scrivi SOLO questi file)
1. `mee-lang/includes/traduttore.php` — **nuovo**: gli innesti verso i fornitori.
2. `mee-lang/includes/coda.php` — **nuovo**: la coda dei lavori.
3. `mee-lang/tests/traduttore.test.php` — **nuovo**.
4. `mee-lang/tests/coda.test.php` — **nuovo**.
5. `mee-lang/includes/pannello.php` — **allargalo**: scheda Impostazioni
   (fornitore, chiave, prova) + scheda Traduci (barra e avvio).
6. `mee-lang/assets/js/pannello.js` — la barra di avanzamento.
7. `mee-lang/assets/css/pannello.css` — solo le regole nuove.
8. `mee-lang/tests/pannello.test.php` — **allargalo**.

**Il lead ha gia' scritto la riga di caricamento in `mee-lang.php`** per
`traduttore.php` e `coda.php`: non toccare `mee-lang.php`.

Non toccare: `segmenti.php`, `memoria.php`, `tests/segmenti.test.php`,
`tests/memoria.test.php`, `relazioni.php` (li sta scrivendo A **adesso**),
`seo.php`, `lingue.php`, `hreflang.php`, `lingua-corrente.php`,
`hreflang-gancio.php`, `uninstall.php`.

## Le funzioni di A (firme FISSE: chiamale cosi')
- `mee_lang_segmenta( $contenuto )` → `array( array( 'tipo' => 'testo'|'codice', 'valore' => string ) )`
- `mee_lang_segmenti_da_tradurre( $contenuto )` → `array( array( 'indice' => int, 'testo' => string ) )`
- `mee_lang_rimonta( $contenuto, $traduzioni )` → stringa
- `mee_lang_protegge( $testo )` → `array( 'testo' => string, 'posti' => array )`
- `mee_lang_ripristina( $testo, $posti )` → stringa
- `mee_lang_segnaposto_ok( $testo, $posti )` → `true`/`false`
- `mee_lang_impronta_testo( $originale, $da, $a )` → md5
- `mee_lang_memoria_cerca( $originale, $da, $a )` → `array( 'tradotto', 'a_mano' )` | `false`
- `mee_lang_memoria_salva( $originale, $da, $a, $tradotto, $a_mano = false )` → `true`/`false`
- `mee_lang_blocchi_leggi( $copia_id )`, `mee_lang_blocco_segna( $copia_id, $impronta, $testo )`,
  `mee_lang_blocco_c_e( $copia_id, $impronta )`, `mee_lang_segnare_correzioni( ... )`

**Proteggi OGNI chiamata con `function_exists()`** e prevedi il ripiego: se
`segmenti.php`/`memoria.php` non ci sono ancora, il traduttore **non parte** e
torna un errore chiaro, non un fatal. **Dillo nel resoconto** se c'erano.

---

## Parte 1 — `traduttore.php`: gli innesti

Il progetto ha **una presa sola** verso l'esterno: se domani cambia il fornitore,
non si riscrive il plugin. Questa e' la decisione del titolare (*«noi costruiamo
la presa, non il fornitore»*).

### Le funzioni (firme FISSE)

- `mee_lang_fornitori()` → array `codice => array( 'nome' => string,
  'chiave' => bool (se vuole una chiave API), 'modello' => bool, 'indirizzo' =>
  string, 'nota' => string )`. Almeno questi:

| codice | nome | chiave | indirizzo |
|---|---|---|---|
| `manuale` | Solo a mano (nessuna traduzione automatica) | no | — |
| `groq` | Groq | si | `https://api.groq.com/openai/v1/chat/completions` |
| `openrouter` | OpenRouter | si | `https://openrouter.ai/api/v1/chat/completions` |
| `openai` | OpenAI | si | `https://api.openai.com/v1/chat/completions` |
| `ollama` | Modello locale (Ollama) | no | `http://127.0.0.1:11434/api/chat` |
| `deepl` | DeepL | si | `https://api-free.deepl.com/v2/translate` |
| `google` | Google Translate | si | `https://translation.googleapis.com/language/translate/v2` |

- `mee_lang_fornitore_scelto()` → il codice salvato in option
  `mee_lang_fornitore`, **validato** contro `mee_lang_fornitori()`: se e' un
  valore inventato torna `manuale`. Mai `null`.
- `mee_lang_modello_scelto()` → il modello salvato in option `mee_lang_modello`
  (stringa, vuota se non c'e').
- `mee_lang_chiave_scelta()` → la chiave salvata in option `mee_lang_chiave_api`.
  **Non si stampa mai in HTML** e **non finisce mai in un messaggio di errore**:
  quando si segnala un problema si dice *«la chiave e' stata rifiutata»*, mai la
  chiave.
- `mee_lang_fornitore_pronto()` → `true`/`false`: c'e' un fornitore scelto che
  non sia `manuale` **e** (se vuole la chiave) la chiave c'e'.
- `mee_lang_traduci_testo( $testo, $da, $a, $contesto = '' )` → stringa tradotta,
  oppure `WP_Error`. E' **la funzione che tutti chiamano**: dentro decide il
  fornitore e instrada.

### Le regole della chiamata (valgono per tutti i fornitori)

1. **Prima la memoria**: se `mee_lang_memoria_cerca()` trova la frase, si torna
   quella e **non si chiama nessuna API**. Questo e' il risparmio: una frase gia'
   tradotta non si paga due volte. Se `a_mano` e' `true`, quella traduzione
   **non si tocca mai**, nemmeno se l'utente preme "rifai".
2. Si chiama con `wp_remote_post()` (mai `curl` a mano), `timeout => 30`,
   `'user-agent' => 'mee-lang/1.0; ' . home_url()`.
   **Groq sta dietro Cloudflare e rifiuta (403) le richieste senza
   user-agent**: e' un difetto vero, gia' pagato in casa (vedi
   `mee-table-platform/src/lib/modelli.ts`). Non toglierlo.
3. **Il prompt sta in una funzione sola**: `mee_lang_prompt( $da, $a, $contesto )`
   → stringa. Deve dire, in inglese (i modelli piccoli lo capiscono meglio):
   - traduci SOLO il testo, non commentare, non spiegare, non aggiungere niente;
   - **non tradurre i segnaposto `{{MEE1}}`, `{{MEE2}}`**: vanno ricopiati
     identici, carattere per carattere;
   - mantieni la punteggiatura e la formattazione;
   - rispondi con la traduzione e basta, senza virgolette e senza prefissi;
   - non tradurre nomi propri, marchi e nomi dei piatti (glossario, vedi sotto).
   Il prompt **non si scrive a mano ogni volta**: sta li' e le prove lo
   controllano.
4. **La risposta si ripulisce** con `mee_lang_pulisci_risposta( $testo )`:
   - via il ragionamento ad alta voce (`<think>...</think>`) — i modelli piccoli
     lo fanno sempre, e' il difetto che ha tenuto muta la chat di casa;
   - via le virgolette che avvolgono tutto;
   - via i prefissi tipo `Traduzione:` / `Translation:`;
   - `trim`.
5. **Se i segnaposto sono spariti** (`mee_lang_segnaposto_ok()` e' `false`):
   **si scarta la risposta** e si riprova **una volta** con lo stesso testo;
   se fallisce anche la seconda, si torna `WP_Error` e chi chiama tiene
   l'originale. Mai un link rotto in pagina.
6. **Il glossario**: option `mee_lang_glossario`, una riga per voce nella forma
   `parola = traduzione` (le righe vuote e quelle che iniziano con `#` si
   ignorano). Le voci si **passano nel prompt** e, se la lingua di arrivo e'
   quella giusta, si applicano **dopo** la traduzione con una sostituzione
   esatta (`mee_lang_applica_glossario( $testo, $a )`). Il glossario vince sulla
   macchina: e' l'utente che ha deciso cosi'.
7. **La chiave non si logga mai.** Nei messaggi di errore si dice *cosa* e'
   andato storto (`chiave rifiutata`, `troppe richieste`, `il fornitore non
   risponde`), mai il valore della chiave.

### Gli innesti, uno per fornitore

Ognuno con la sua funzione, cosi' si prova da solo:

- `mee_lang_traduci_llm( $testo, $da, $a, $contesto )` — per Groq, OpenRouter,
  OpenAI (formato `chat/completions`, `temperature => 0.2`). Il corpo cambia
  **solo** per indirizzo, chiave e nome del modello.
  **OpenRouter vuole `HTTP-Referer` e `X-Title`** (regola loro): mettili.
  Per i modelli che ragionano ad alta voce: `reasoning_effort => 'none'` per
  qwen, `'low'` per gpt-oss, **niente** per gli altri (un campo che il modello
  non conosce fa fallire la chiamata intera).
- `mee_lang_traduci_ollama( $testo, $da, $a, $contesto )` — `api/chat`,
  `stream => false`, nessuna chiave.
- `mee_lang_traduci_deepl( $testo, $da, $a, $contesto )` — DeepL usa **`target_lang`
  maiuscolo** (`DE`, `FR`) e `text` come **array**, e l'endpoint `api-free` per
  le chiavi che finiscono in `:fx`. DeepL **non ha un parametro per i
  segnaposto**: se il testo contiene `{{MEE`, si usa lo stesso ma si controlla
  il ritorno con `segnaposto_ok()` come tutti.
- `mee_lang_traduci_google( $testo, $da, $a, $contesto )` — `q`, `target`,
  `format => 'text'`, chiave come **parametro** `key` (non header).
- `mee_lang_errore_di_rete( $risposta )` → `WP_Error` con un messaggio in
  **italiano semplice**: `401`/`403` → *«La chiave e' stata rifiutata. Controlla
  di averla copiata tutta.»*; `429` → *«Il fornitore sta ricevendo troppe
  richieste. Riprovo fra poco.»*; `5xx` → *«Il fornitore non risponde in questo
  momento.»*; timeout → *«Il fornitore ci ha messo troppo.»*

### La prova di connessione per il pannello

- `mee_lang_prova_fornitore()` → `true`/`WP_Error`: traduce una frase corta
  (`"Ciao, questo e' un test."`) verso una lingua scelta e controlla che torni
  qualcosa di diverso dall'originale e non vuoto. Serve al bottone **"Prova la
  connessione"** in Impostazioni: il cliente deve sapere subito se la chiave
  funziona, **prima** di lanciare 200 pagine.

---

## Parte 2 — `coda.php`: i lavori a blocchi

Perche' non si fa in un colpo solo: un hosting di ristorante ha
`max_execution_time` a 30 secondi; tradurre 200 pagine in una richiesta sola
**va in timeout a meta'**, e il cliente vede un errore senza sapere cosa e'
successo. Quindi si fa **a blocchi**, guidati dal browser (non WP-Cron: su un
hosting condiviso senza traffico non parte mai, e il titolare crede di aver
tradotto e non ha tradotto niente).

### Le funzioni (firme FISSE)

- `mee_lang_coda_crea( $tipo = 'page', $lingua, $numero = 50 )` → `array` del
  lavoro appena creato: `array( 'id' => string, 'tipo' => string, 'lingua' =>
  string, 'totale' => int, 'fatti' => 0, 'stato' => 'in_corso', 'creato' =>
  int )`. I post da tradurre sono quelli pubblicati **senza** una copia in quella
  lingua (usa `mee_lang_stato_gruppo()` di `relazioni.php`, protetto con
  `function_exists`). Se non c'e' niente da fare torna array vuoto.
  Il lavoro si salva in option `mee_lang_coda` come array di lavori (id =
  `uniqid`), **senza** il testo delle pagine dentro.
- `mee_lang_coda_lavoro( $id )` → il lavoro o `false`.
- `mee_lang_coda_elenco()` → tutti i lavori, dal piu' recente.
- `mee_lang_coda_fa_un_pezzo( $id, $quanti = 3 )` → array con
  `array( 'fatti' => int, 'totale' => int, 'stato' => 'in_corso'|'finito'|'errore',
  'messaggio' => string )`. Fa **al massimo `$quanti` pagine** e torna subito:
  e' il browser che richiama, cosi' nessuna richiesta dura troppo.
  Per ogni pagina: crea la copia (`mee_lang_crea_traduzione()`), traduce i
  segmenti (`mee_lang_segmenti_da_tradurre()` → `mee_lang_traduci_testo()` →
  `mee_lang_rimonta()`), salva il `post_content` tradotto, e **aggiorna
  `fatti`**. Se una pagina fallisce, **non si ferma tutto**: si annota l'errore,
  si passa alla prossima, e alla fine il messaggio dice quante sono andate male.
- `mee_lang_coda_ferma( $id )` → mette `stato => 'fermato'`.
- `mee_lang_coda_pulisci()` → toglie i lavori finiti piu' vecchi di un giorno.

### Le due rotte AJAX (per la barra)

- `wp_ajax_mee_lang_coda_pezzo` → chiama `mee_lang_coda_fa_un_pezzo()` e torna
  JSON. Controllo: `check_ajax_referer( 'mee_lang_coda', 'nonce' )` **e**
  `current_user_can( 'manage_options' )`. Senza permesso: `wp_send_json_error`
  con codice 403, **mai** un fatal.
- `wp_ajax_mee_lang_prova_fornitore` → chiama `mee_lang_prova_fornitore()`.

---

## Parte 3 — Il pannello

### Scheda Impostazioni (allargala, non riscriverla)
Oggi ha: servizio, chiave, lingua della chiave, WooCommerce. Aggiungi:
- **l'elenco dei fornitori** da `mee_lang_fornitori()`, un `<select>` (non
  scrivere i nomi a mano: se domani si aggiunge un fornitore, compare da solo);
- **il campo del modello** (compare solo se il fornitore lo vuole), con il
  suggerimento del modello consigliato accanto;
- **il campo della chiave** (`type="password"`, `autocomplete="off"`), che
  **non ristampa mai la chiave salvata** — mostra solo `••••••••` e la data se
  c'e' una chiave salvata, e un bottone "Sostituisci la chiave";
- **il bottone "Prova la connessione"**: chiama la rotta AJAX e mostra l'esito
  in italiano semplice, verde se va, giallo con la spiegazione se no;
- **il glossario**: una `<textarea>` con una voce per riga (`parola = traduzione`),
  con sotto la spiegazione in una riga: *«Una voce per riga. Serve per i nomi dei
  piatti, i marchi e le parole che non vanno tradotte.»*
- La riga di spiegazione sul fornitore **`manuale`**: *«Nessuna traduzione
  automatica: le pagine si creano vuote e le scrivi tu.»* — perche' e' una
  scelta legittima, non un guasto.

### Scheda Traduci (allargala)
- **La barra di avanzamento** (riusa `.mee-lang-barra` che hai gia' fatto per il
  conteggio): quando c'e' un lavoro in corso, dice
  *«Tradotte 12 pagine su 50 in Deutsch»* e si aggiorna **da sola** ogni pochi
  secondi chiamando la rotta AJAX. Quando finisce: *«Fatto: 50 pagine tradotte
  in Deutsch.»* — e se qualcuna e' andata male, *«48 tradotte, 2 non riuscite.»*
  con un link per vedere quali.
- **Il bottone "Traduci ora"** oggi crea solo le copie. Ora, se c'e' un fornitore
  pronto, **avvia il lavoro** (`mee_lang_coda_crea()`) e mostra la barra. Se il
  fornitore e' `manuale` o la chiave manca, **crea solo le copie** e lo dice:
  *«Copie create. La traduzione automatica non e' collegata: le pagine le
  scrivi tu, oppure collega un fornitore in Impostazioni.»*
- **Mai bloccare la pagina**: se il lavoro e' lungo, la persona deve poter
  chiudere il pannello. Il lavoro resta in coda e riprende quando riapre.

### Regole del pannello
- Ogni azione che scrive passa da `admin_post` + `check_admin_referer()` +
  `current_user_can( 'manage_options' )`, come tutte le altre.
- **La chiave non si ristampa mai** nel HTML: se il campo e' vuoto al salvataggio,
  la chiave salvata **resta** (non si cancella per sbaglio).
- Le nuove option da salvare: `mee_lang_modello`, `mee_lang_glossario`.
  **Attenzione**: `mee_lang_modello` e `mee_lang_glossario` vanno aggiunte
  all'elenco `mee_lang_cosa_si_cancella()` in `attivazione.php` — che **non e'
  nel tuo perimetro**: dillo nel resoconto e il lead lo fa. La prova che hai gia'
  ("ogni option scritta dal pannello si cancella alla disinstallazione") deve
  continuare a passare: se diventa rossa, **e' il segnale giusto**, non
  nasconderlo.

---

## Prove

### `tests/traduttore.test.php` (minimo 16)
WordPress finto: `get_option`/`update_option`, `wp_remote_post` **finto** (un
array di risposte preimpostate, con contatore delle chiamate), `is_wp_error`,
`WP_Error`, `home_url`.
1. `mee_lang_fornitori()` contiene almeno i 7 fornitori e ognuno ha nome e indirizzo.
2. `mee_lang_fornitore_scelto()` con un valore inventato (`'pippo'`) torna `manuale`.
3. `mee_lang_fornitore_pronto()`: `manuale` → `false`; `groq` senza chiave → `false`;
   `groq` con chiave → `true`.
4. Con la memoria che ha gia' la frase, **`wp_remote_post` non viene chiamata
   nemmeno una volta** (prova del risparmio: e' la promessa del prodotto).
5. Con `a_mano = true` nella memoria, la traduzione a mano **vince** e non si
   chiama l'API.
6. Una risposta di Groq ben formata viene letta e ripulita (via `<think>`).
7. Il prompt **contiene i segnaposto** da non tradurre e l'istruzione di non
   commentare.
8. `mee_lang_pulisci_risposta()` toglie `<think>`, le virgolette esterne e il
   prefisso `Traduzione:`.
9. Se la risposta **perde un segnaposto**, si riprova **una volta** (il
   contatore delle chiamate dice 2) e se fallisce anche la seconda si torna
   `WP_Error`.
10. `401` → `WP_Error` con "rifiutata"; `429` → "troppe richieste"; `500` →
    "non risponde"; e **in nessuno dei tre messaggi compare la chiave**.
11. DeepL: l'indirizzo contiene `api-free` con la chiave `:fx`, e `target_lang`
    e' **maiuscolo**.
12. Google: la chiave va **nell'URL come parametro**, non nell'header.
13. Ollama: nessun header di autorizzazione.
14. `mee_lang_applica_glossario()` sostituisce la voce del glossario e **non**
    tocca il resto.
15. `mee_lang_prova_fornitore()` con `manuale` → `WP_Error` (non si puo' provare
    un fornitore che non c'e').
16. Con `segmenti.php`/`memoria.php` **assenti** (chiama la funzione prima di
    dichiarare i finti), `mee_lang_traduci_testo()` torna `WP_Error` e **non
    muore** (il ripiego).

### `tests/coda.test.php` (minimo 10)
1. `mee_lang_coda_crea()` con niente da tradurre torna array vuoto.
2. `mee_lang_coda_crea()` con 5 pagine torna `totale = 5`, `fatti = 0`,
   `stato = 'in_corso'`.
3. `mee_lang_coda_fa_un_pezzo()` con `$quanti = 3` fa **3 pagine** e torna
   `fatti = 3` (prova che non fa tutto in un colpo).
4. Un pezzo dopo l'altro, arriva a `stato = 'finito'` con `fatti = totale`.
5. Se una pagina fallisce, **le altre si fanno lo stesso** e il messaggio dice
   quante sono andate male (prova che un errore non ferma tutto).
6. `mee_lang_coda_ferma()` cambia lo stato e il pezzo successivo non fa niente.
7. `mee_lang_coda_pulisci()` toglie i lavori finiti vecchi e **lascia** quelli
   in corso.
8. La rotta AJAX `mee_lang_coda_pezzo` **controlla il nonce** e il permesso.
9. La rotta AJAX `mee_lang_prova_fornitore` **controlla il nonce** e il permesso.
10. Il lavoro salvato in option **non contiene il testo delle pagine** (prova che
    non gonfia il database).

### `tests/pannello.test.php` (allargalo, minimo 8 prove nuove)
1. La scheda Impostazioni elenca i fornitori **da `mee_lang_fornitori()`**: se
   aggiungo un fornitore finto al filtro, compare nel HTML.
2. Il campo della chiave e' `type="password"` e **non contiene** la chiave
   salvata nel valore.
3. Il glossario ha la sua `<textarea>` e la spiegazione.
4. La barra di avanzamento compare quando c'e' un lavoro in corso e **non**
   compare quando non c'e'.
5. Il testo della barra contiene i numeri (fatti/totale) e il nome della lingua.
6. Il modulo della coda porta il nonce e il permesso.
7. "Traduci ora" con fornitore `manuale` **non** avvia nessun lavoro (prova del
   ripiego).
8. Le nuove option del pannello stanno nell'elenco di `mee_lang_cosa_si_cancella()`
   (se no, la prova e' **rossa** e va segnalata, non nascosta).

**Una prova che non puo' fallire non vale niente.** Rompi apposta **tre** cose,
una per volta, e per ognuna verifica che la prova diventa ROSSA, poi rimetti a
posto:
(a) togli il controllo della memoria in `mee_lang_traduci_testo()` (prova 4:
    `wp_remote_post` viene chiamata anche se la frase c'e' gia');
(b) fai fare **tutte** le pagine in un pezzo solo (prova 3 della coda);
(c) ristampa la chiave salvata nel valore del campo (prova 2 del pannello).
Scrivi nel resoconto quale prova e' diventata rossa per ognuna.

## Consegna
`php -l` su tutti i file toccati, poi **tutte** le prove del plugin:
```
php tests/traduttore.test.php
php tests/coda.test.php
php tests/pannello.test.php
php tests/segmenti.test.php
php tests/memoria.test.php
php tests/seo.test.php
php tests/relazioni.test.php
php tests/lingua-corrente.test.php
php tests/lingue.test.php
php tests/hreflang.test.php
```
Se `segmenti.test.php`/`memoria.test.php` non esistono ancora o sono rossi
perche' A sta scrivendo, **dillo e basta**, non toccare i suoi file.

Rispondi con: file scritti e righe; esito esatto di `php -l`; esito esatto di
tutte le prove; le tre modifiche che hanno fatto vedere il rosso; cosa serve che
il lead faccia fuori dal tuo perimetro; e cosa NON hai potuto provare. Se
qualcosa non ti torna, **dillo invece di inventare**.