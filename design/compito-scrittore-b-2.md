# Compito scrittore B, secondo giro — la proposta B e l'avviso "da aggiornare"

Sei lo **scrittore B** di **mee-lang** in `/Users/test/Sviluppo_Locale`. Il tuo
primo giro e' andato bene: `pannello.php`, `attivazione.php`, CSS, JS e le loro
prove sono verdi (119 ok). Questo giro fa **due cose**, decise dal titolare
guardando i mockup:

> «Mi piace di piu' la proposta B. E ci deve essere la possibilita' di copiare i
> contenuti: la lingua base italiana copia tutti i contenuti, se ci sono le foto
> copia tutto, e poi traduci i testi. E se cambi la lingua principale ti deve
> dire che devi aggiornare anche le altre lingue. Ma molto piu' facile di WPML.»

Il mockup approvato e' qui, **aprirlo e guardarlo prima di scrivere**:
`mee-lang/design/mockup-pannello.html` (la sezione "Proposta B" e quella
"Come si vede sul telefono").

## Perimetro (scrivi SOLO questi file)
1. `mee-lang/includes/pannello.php` — **allargalo**, non riscriverlo da zero.
2. `mee-lang/assets/css/pannello.css` — **rifallo** sulle regole della proposta B.
3. `mee-lang/assets/js/pannello.js` — aggiungi solo quello che serve (vedi sotto).
4. `mee-lang/tests/pannello.test.php` — **allargalo**.

Non toccare: `relazioni.php` e `tests/relazioni.test.php` (li sta allargando lo
scrittore A **adesso**: le funzioni nuove le trovi elencate sotto, chiamale
assumendo quelle firme), `lingue.php`, `hreflang.php`, `lingua-corrente.php`,
`hreflang-gancio.php`, `mee-lang.php`, `uninstall.php`.

## Parte 1 — il vestito: proposta B
Porta il pannello all'aspetto della proposta B, **dentro WordPress** (non e' una
pagina a se': sta in wp-admin e deve convivere col resto).

Cosa cambia rispetto a oggi:
- **Intestazione con il nome e le lingue attive**: una fascia in alto con
  `mee-lang` e una pastiglia per ogni lingua attiva (`IT`, `DE`, `FR`...), la
  prima marcata come lingua del sito. Serve a capire in un secondo in quante
  lingue si sta lavorando.
- **Schede grandi** (Lingue / Traduci / Impostazioni): testo piu' grande, quella
  attiva sottolineata in verde acqua (`#0f766e`, il colore del mockup). Restano
  le `nav-tab-wrapper` di WordPress se possibile; se non basta, si fa una barra
  nostra ma **con le classi `mee-lang-`** e senza toccare il resto di wp-admin.
- **Numeri e bottoni grandi**: i bottoni principali (`Traduci ora`, `Aggiungi
  lingua`) alti almeno **52px**, testo 16-17px, angoli arrotondati, colore
  `#0f766e`. Un anziano deve centrarli al primo colpo.
- **Barra di avanzamento** nella scheda Traduci: "3 pagine su 12 tradotte in
  Deutsch", con la barra verde acqua. I numeri si vedono prima delle tabelle.
- **Elenco contenuti come schede**, non come tabella fitta: una riga per
  contenuto, nome a sinistra, a destra una pastiglia verde "gia' tradotta"
  oppure il bottone "Traduci".
- **Sul telefono** (sotto i 782px): le righe diventano schede impilate, i
  bottoni restano larghi quanto lo schermo. Il ristoratore lo usa in cucina.

Regole del vestito: niente librerie CSS esterne, niente build, niente
`!important`, nessuna regola su classi di WordPress, tutto con prefisso
`.mee-lang-`. I colori: `#0f766e` (principale), `#14b8a6` (barra), `#ecfdf3` +
`#027a48` (pastiglia "ok"), `#f2f4f7` (sfondo righe).

## Parte 2 — la copia completa e l'avviso "da aggiornare"

Lo scrittore A sta aggiungendo a `relazioni.php` queste funzioni (firme fissate:
chiamale cosi', non inventarne altre):

- `mee_lang_stato_gruppo( $post_id )` → `array( lingua => array( 'id' => int, 'stato' => 'base'|'ok'|'da_aggiornare' ) )`
- `mee_lang_da_aggiornare( $copia_id )` → `true`/`false`
- `mee_lang_aggiorna_struttura( $copia_id )` → aggiornamento **sicuro**: copia
  foto, template e tassonomie; **non tocca** la traduzione scritta a mano.
- `mee_lang_rifai_copia( $copia_id )` → **distrugge** la traduzione a mano e
  riscrive titolo e contenuto dalla lingua base.
- `mee_lang_quante_da_aggiornare()` → `array( lingua => numero )`

Nel pannello:

**a) L'avviso in cima, su tutte le schede.** Se `mee_lang_quante_da_aggiornare()`
non e' vuoto, una fascia gialla in alto (non un errore rosso: e' un promemoria)
con il testo in italiano semplice:
> *"Hai 3 pagine da aggiornare in Deutsch, 1 in Francais."* — e accanto un
> bottone "Vedi quali" che porta alla scheda Traduci.
Se non c'e' niente da aggiornare, la fascia non si vede (niente spam).

**b) Nella scheda Traduci, accanto a ogni contenuto gia' tradotto**, la
pastiglia dice lo stato vero:
- `ok` → pastiglia verde **"aggiornata"**;
- `da_aggiornare` → pastiglia gialla **"da aggiornare"** e **due bottoni**:
  - **"Aggiorna foto e impaginazione"** (chiama `mee_lang_aggiorna_struttura`,
    il modo sicuro: la traduzione a mano resta);
  - **"Rifai da capo"** (chiama `mee_lang_rifai_copia`, che **cancella la
    traduzione scritta a mano**) — questo bottone **chiede conferma** prima di
    partire, e la conferma la fa il JavaScript gia' caricato, con un messaggio
    che dice chiaramente che la traduzione scritta a mano va persa.

**c) Il bottone "Traduci" di una riga** crea la copia completa (foto e
impaginazione comprese) chiamando `mee_lang_crea_traduzione()`, come fa gia'
oggigiorno. Dopo averla creata, **ricarica la scheda** (redirect) cosi' la
persona vede subito la pastiglia nuova, senza ricaricare a mano.

**d) Tutte le scritture** (traduci, aggiorna, rifai) passano da `admin_post` +
`check_admin_referer()` + `current_user_can( 'manage_options' )`, come gia' fai.
Aggiungi le tre azioni nuove in fondo all'elenco degli `add_action`.

**e) I messaggi di esito**, in italiano semplice, dopo un redirect
(`add_query_arg` su `mee_lang_esito`):
- copia creata → *"Copia creata. Ora puoi scrivere la traduzione a mano, oppure
  collegare un servizio di traduzione automatica."*
- struttura aggiornata → *"Foto e impaginazione aggiornate. La traduzione che
  avevi scritto non e' stata toccata."*
- copia rifatta → *"Pagina rifatta da capo dalla lingua base."*
- niente da fare → *"Non c'era niente da aggiornare."*

Se `relazioni.php` non ha ancora quelle funzioni quando lavori (A sta scrivendo
adesso), **chiamale lo stesso** e proteggi la chiamata con
`function_exists( 'mee_lang_stato_gruppo' )`: se manca, la riga mostra la
pastiglia "gia' tradotta" come oggi. **Dillo nel resoconto**, non fingere che
esistano.

## JavaScript (`assets/js/pannello.js`)
Aggiungi solo: la conferma prima di "Rifai da capo" (testo chiaro sulla perdita
della traduzione), la conferma prima di togliere una lingua (c'e' gia'), e il
filtro di ricerca sull'elenco contenuti (c'e' gia'). I messaggi passano da
`wp_localize_script`, non scritti dentro il JS, cosi' restano traducibili.

## Prove da aggiungere a `tests/pannello.test.php`
Stesso stile di prima. Prove nuove minime:
1. Il pannello chiama `mee_lang_stato_gruppo()` per decidere la pastiglia, e se
   la funzione manca **non muore** (percorso di ripiego).
2. La pastiglia gialla "da aggiornare" compare quando lo stato e' `da_aggiornare`
   e **non** compare quando e' `ok`.
3. La fascia gialla in cima compare solo se `mee_lang_quante_da_aggiornare()`
   torna un array non vuoto, e il testo contiene il numero e il nome della lingua.
4. Le tre azioni nuove (`admin_post_mee_lang_aggiorna`, `_rifai`, `_traduci`)
   sono agganciate e ognuna ha il suo nonce e il suo controllo di permesso.
5. Il messaggio di esito cambia con `mee_lang_esito` e un valore inventato non
   stampa niente di strano (escaping).

**Una prova che non puo' fallire non vale niente.** Rompi apposta **due** cose,
una per volta, e verifica che la prova diventa ROSSA, poi rimetti a posto:
(a) fai comparire la pastiglia verde anche quando lo stato e' `da_aggiornare`;
(b) togli il controllo del nonce da una delle tre azioni nuove.
Scrivi nel resoconto quale prova e' diventata rossa per ognuna.

## Consegna
`php -l` sui file PHP, poi **tutte** le prove del plugin:
```
php tests/pannello.test.php
php tests/relazioni.test.php
php tests/lingua-corrente.test.php
php tests/lingue.test.php
php tests/hreflang.test.php
```
Se `relazioni.test.php` e' rossa perche' A sta scrivendo in questo momento,
**dillo e basta**, non toccare il suo file.

Rispondi con: file toccati e righe; esito esatto di `php -l`; esito esatto delle
cinque prove; le due modifiche che hanno fatto vedere il rosso; cosa NON hai
potuto provare; e se le funzioni di A c'erano o no quando hai scritto. Se
qualcosa del compito non ti torna, **dillo invece di inventare**.
