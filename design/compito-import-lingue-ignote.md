# Addendum — le lingue che non riconosciamo (punto 6 del giro 5)

Il difetto, trovato leggendo il codice vero (non inventato):
- `lettori-wpml.php:428` e `lettori-polylang.php:430` **saltano** i membri la cui
  lingua non e' mappata (`continue`).
- Quindi le lingue "ignote" elencate dal preventivo **non arrivano mai** al
  motore: il `<select>` "scegline una tu" c'e' e funziona, ma confermare quella
  lingua **non recupera** quelle pagine. Il pannello promette una cosa che il
  lettore non mantiene.

Si sistema cosi', senza toccare il resto.

---

## 1. Il contratto nuovo (FISSO, vale per A e per B)

Un gruppo normalizzato puo' avere **una chiave in piu'**, `non_mappati`:

```php
array(
    'fonte'       => 'wpml',
    'tipo'        => 'post',
    'chiave'      => 'wpml:trid:42',
    'base'        => array( 'lingua' => 'it', 'id' => 10 ),
    'membri'      => array( 'it' => array( 'id' => 10 ) ),
    'non_mappati' => array( 'zz' => array( 'id' => 70 ) ),   // <-- NUOVO
)
```

Regole:
1. `non_mappati` contiene i membri il cui **codice della fonte** sta nella mappa
   con **stringa vuota** (cioe' esattamente quelli che finiscono in `ignote`),
   e il cui post **esiste davvero** (stessa validazione di `membri`: non nel
   cestino, non auto-draft). La chiave e' il **codice della fonte** (`zz`), NON
   un codice nostro: e' quello che il modulo del pannello manda
   (`mee_lang_lingua[zz]`) e quello che la mappa confermata usa come chiave.
2. Un codice **assente** dalla mappa (lingua sparita da `icl_languages`)
   **non** entra in `non_mappati`: non si inventa. Si salta come oggi.
3. `non_mappati` vale `array()` quando non ce n'e' nessuno (chiave sempre
   presente, cosi' chi legge non deve indovinare).
4. Un gruppo si restituisce quando
   **`count( membri ) + count( non_mappati ) >= 2`**.
5. **Serve almeno UN membro mappato** perche' il gruppo si restituisca: senza
   nemmeno una lingua nostra non sapremmo quale e' la base. Un gruppo fatto
   **solo** di lingue ignote finisce fra gli **orfani** (e il preventivo lo
   dice: e' la verita', non un guasto).
6. `base` si sceglie **solo fra i membri mappati**, come oggi: la base non
   cambia per colpa delle lingue ignote.

## 2. Il preventivo (dry-run): una voce in piu'

All'array del dry-run si aggiunge **`ignote_post`** (int): quante pagine stanno
**dietro** le lingue ignote, dentro i gruppi validi. Serve al pannello per dire
*«12 pagine sono in lingue che non riconosco»* invece del generico *«2 lingue non
le riconosco»*.

Tutte le altre chiavi restano come sono, **stesso ordine**:
`lingue, base, gruppi, orfani, stringhe, termini, commenti, post, ignote,
ignote_post`.

---

## 3. Compito A (lettori) — `lettori-wpml.php`, `lettori-polylang.php`, test

1. In `mee_lang_wpml_membri()` e nell'equivalente di Polylang: invece di
   `continue` sul codice non mappato, il membro va in un secondo elenco
   (`non_mappati`), **con la stessa validazione del post**.
2. `mee_lang_wpml_gruppo()` / `mee_lang_pll_gruppo()`: la soglia diventa
   `count( membri ) + count( non_mappati ) >= 2`, e il gruppo esce con la
   chiave `non_mappati` sempre presente (`array()` se vuota).
   **Se `membri` e' vuoto si torna `array()`** (regola 5).
3. Le statistiche e gli orfani seguono la stessa soglia, se no il preventivo
   mente.
4. `dry_run()`: aggiungere `ignote_post` **in coda** alle chiavi, e le altre
   restano identiche.
5. **Documentazione da correggere** (segnalata dallo scrittore B, e' un difetto
   vero): in `lettori.php:340` il docblock di `mee_lang_lettore_gruppi()` dice
   *«$da = Quanti gruppi saltare»*, ma il valore viene passato ai lettori come
   **OFFSET nella tabella della fonte** (`LIMIT $da, $quanti`), non come numero
   di gruppi validi gia' fatti. Va scritto chiaro: *«$da = posizione di partenza
   nella fonte (offset), non quanti gruppi validi sono gia' stati fatti»*. La
   stessa precisazione nel docblock di `mee_lang_lettore_stringhe()` se serve.
6. **Prove nuove** in `tests/lettori.test.php` (minimo 6), sul mondo finto che
   c'e' gia' (`mondo_wpml()` ha il trid 46 con `it` + `zz`, e il trid 46 oggi
   NON entra: dopo questa modifica **entra** — aggiornare le prove esistenti che
   contano 2 gruppi e 4 orfani, **dichiarando nel resoconto quali numeri sono
   cambiati e perche'**):
   - il gruppo con `it` + `zz` **si restituisce**, con `membri` = solo `it` e
     `non_mappati` = solo `zz`;
   - `non_mappati` e' **sempre presente** (`array()` quando non ce n'e' bisogno);
   - un gruppo **solo** di lingue ignote **non** si restituisce e finisce negli
     orfani;
   - un codice **assente** dalla mappa **non** entra in `non_mappati`;
   - `ignote_post` conta le pagine dietro le lingue ignote (nel mondo finto: 1);
   - la `base` **non** cambia per colpa delle lingue ignote.
7. Rompere apposta **due** cose e vedere il rosso: (a) togliere la regola 5
   (gruppo tutto ignoto restituito); (b) mettere in `non_mappati` un membro il
   cui post non esiste.

## 4. Compito B (motore e pannello) — `import.php`, `pannello.php`, test

1. `mee_lang_import_membri_validi( $gruppo, $lingue )`: dopo il giro su
   `membri`, fare lo stesso giro su **`non_mappati`**, con la chiave = codice
   della fonte. La mappa confermata comanda come per gli altri: se manda a
   stringa vuota, quel membro **si salta**; se manda a un codice nostro, si
   adotta con quel codice. Il controllo che il post esista resta.
2. `mee_lang_import_prova()`: passare `ignote_post` dal dry-run e aggiungere la
   frase in `mee_lang_import_problemi()`:
   *«%d pagine sono in lingue che non riconosco: dimmi tu che lingua sono,
   oppure quelle pagine non le porto dentro.»* (singolare/plurale con `_n()`).
   La frase va mostrata **solo** quando `ignote_post > 0`.
3. La somma dei membri adottabili deve considerare anche `non_mappati`: se
   dopo la mappa restano **meno di due** membri, il gruppo si salta e si conta
   fra i falliti (come oggi).
4. Pannello, scheda Importa: sotto i `<select>` delle lingue ignote, una riga
   che dice quante pagine restano fuori se non si conferma niente. Riusa
   `ignote_post`; **non** promettere che le pagine arrivino comunque.
5. **Prove nuove** in `tests/import.test.php` (minimo 5):
   - con la mappa confermata `array( 'zz' => 'de' )` il membro `non_mappato`
     **viene adottato** e prende i tre meta;
   - **senza** conferma (mappa dedotta con `zz => ''`) quel membro si salta e
     gli altri si adottano lo stesso;
   - un gruppo con **un solo** membro mappato + uno non mappato + la conferma
     adotta **tutti e due**;
   - senza conferma, lo stesso gruppo resta con un membro solo e **non** si
     adotta;
   - la frase dei problemi compare con `ignote_post > 0` e **non** compare con
     `ignote_post = 0`.
6. Rompere apposta **due** cose: (a) ignorare `non_mappati` nel motore (le
   prove 1 e 3 diventano rosse); (b) far comparire la frase anche con
   `ignote_post = 0` (prova 5 rossa).

## 5. Regole che non cambiano
- I lettori **non scrivono niente**. Il motore scrive **solo** i nostri tre meta.
- La fonte **non si cancella mai**.
- Niente `deactivate_plugins()`, niente `$wpdb` fuori dai lettori.
- `php -l` su tutto e **tutte** le prove del plugin alla fine, in tutti e due i
  giri. Se una prova dell'altro e' rossa perche' sta scrivendo in quel momento,
  **dirlo e basta**, non toccare il file altrui.
