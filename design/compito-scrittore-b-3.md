# Compito scrittore B, terzo giro — la scheda SEO nel pannello

Sei lo **scrittore B** di **mee-lang** in `/Users/test/Sviluppo_Locale`. I primi
due giri sono andati bene (`pannello.php` 1477 righe, 201 prove verdi, proposta B
applicata). Questo giro aggiunge la cosa che il titolare ha chiesto oggi:

> «Ci vorrei mettere anche meta title, meta description e alt text delle foto in
> piu' lingue, tutto quello che serve per un sito SEO-friendly. Dentro il plugin
> nostro, non dentro Yoast. Si fa a mano o con le API di un LLM. E deve essere
> **facile da controllare**: anche l'anziano lo deve poter leggere, e se vuole lo
> migliora in modo semplice.»

Il motore (`seo.php`) lo sta scrivendo lo scrittore A **adesso**. Tu scrivi la
**faccia**: la quarta scheda del pannello e i due punti dove si controlla.

## Perimetro (scrivi SOLO questi file)
1. `mee-lang/includes/pannello.php` — **allargalo** (scheda SEO + fascia avvisi).
2. `mee-lang/assets/css/pannello.css` — aggiungi solo le regole nuove.
3. `mee-lang/assets/js/pannello.js` — aggiungi solo quello che serve.
4. `mee-lang/tests/pannello.test.php` — **allargalo**.

Non toccare `seo.php` ne' `tests/seo.test.php` (li sta scrivendo A adesso),
`relazioni.php`, `tests/relazioni.test.php`, `lingue.php`, `hreflang.php`,
`lingua-corrente.php`, `hreflang-gancio.php`, `mee-lang.php`, `uninstall.php`.

## Le funzioni di A (firme FISSE: chiamale cosi', non inventarne altre)
- `mee_lang_seo_righe( $tipo = 'page', $numero = 50 )` → array di
  `array( 'id' => int, 'titolo' => string, 'lingue' => array( lingua => array( 'titolo', 'descrizione', 'completo' ) ) )`
- `mee_lang_seo_quante_mancano( $tipo = 'page' )` → `array( lingua => numero )`
- `mee_lang_seo_consigli()` → `array( 'titolo' => 60, 'descrizione' => 160, 'alt' => 125 )`
- `mee_lang_seo_leggi( $post_id, $lingua )` → `array( 'titolo', 'descrizione' )`
- `mee_lang_seo_salva( $post_id, $lingua, $titolo, $descrizione )` → `true`/`false`
- `mee_lang_alt_immagine( $attachment_id, $lingua = '' )` → stringa
- `mee_lang_alt_salva( $attachment_id, $lingua, $testo )` → `true`/`false`

**Proteggi OGNI chiamata con `function_exists()`** e prevedi il ripiego (se
`seo.php` non c'e' ancora: la scheda si vede, i campi sono vuoti, non si muore).
**Dillo nel resoconto** se le funzioni c'erano o no quando hai scritto.

## Parte 1 — La quarta scheda: "SEO"

Oggi le schede sono tre (Lingue / Traduci / Impostazioni). Diventano **quattro**,
con SEO subito dopo Traduci: `Lingue · Traduci · SEO · Impostazioni`.

Dentro la scheda SEO:

**a) In cima, un `<select>` "Cosa"**: Pagine / Articoli / Prodotti (se WooCommerce
e' attivo) — **e un secondo `<select>` "Lingua"** con le lingue attive. Sotto, un
filtro di ricerca testuale.

**b) L'elenco delle pagine, una riga per pagina**, nel linguaggio della proposta
B (schede, non tabella fitta). Per ogni pagina:
- a sinistra il titolo della pagina (quello vero, non il SEO);
- a destra una **pastiglia di stato per ogni lingua attiva**: verde
  "fatto" quando `completo` e' `true`, giallo "da fare" quando manca qualcosa.
  Piccola, con la sigla della lingua (`IT`, `DE`).

**c) Cliccando sulla riga (o su un bottone "Apri"), si apre un pannello sotto la
riga** con i campi da riempire:
- **Titolo SEO** — `<input type="text">`, largo, con sotto il **contatore dei
  caratteri** (`42/60`) che diventa giallo quando si passa il consiglio, rosso
  quando si passa di molto (oltre 1,5 volte). Il limite arriva da
  `mee_lang_seo_consigli()`, **non scritto a mano**.
- **Descrizione** — `<textarea>` di 3-4 righe, stesso contatore (`120/160`).
- Un bottone **"Salva i testi"** (grande, `#0f766e`, altezza 52px) e, accanto, in
  grigio piccolo, la data dell'ultimo salvataggio se c'e'.
- Se `seo.php` non c'e' ancora: i campi si mostrano **vuoti e disabilitati**, con
  una riga in grigio "Il motore SEO non e' ancora installato".

**d) L'elenco delle immagini con l'alt text** (secondo blocco, sotto): le immagini
della pagina aperta, ognuna con la sua anteprima piccola (`wp_get_attachment_image`,
64px) e i campi **alt per ogni lingua attiva** — una `<textarea>` di una riga per
lingua, col nome della lingua accanto (`Deutsch`, nome nativo). Stesso contatore.
Bottone **"Salva gli alt"**.

**e) Il salvataggio** passa da `admin_post` + `check_admin_referer()` +
`current_user_can( 'manage_options' )`, come tutto il resto del pannello. Aggiungi
`admin_post_mee_lang_salva_seo` e `admin_post_mee_lang_salva_alt`.
Dopo il salvataggio si torna alla scheda SEO con `mee_lang_esito=seo_salvato`
(singolare) e `mee_lang_esito=alt_salvato`.

**f) I messaggi di esito nuovi**, in italiano semplice:
- `seo_salvato` → *"Testi SEO salvati."*
- `alt_salvato` → *"Descrizioni delle foto salvate."*
- niente da salvare → *"Non c'era niente da salvare."*

## Parte 2 — La fascia in alto

La fascia gialla che hai gia' fatto in cima (`mee_lang_avviso_da_aggiornare`) ora
dice **due cose**, se ci sono tutte e due, su due righe:
1. *"Hai 3 pagine da aggiornare in Deutsch."* (c'e' gia')
2. **Nuova**: *"Mancano i testi SEO in Deutsch per 4 pagine."* con accanto un
   bottone **"Vedi quali"** che porta alla scheda SEO.

Se non manca niente, la riga non si vede. Mai due fasce separate: una fascia sola,
due righe.

## Parte 3 — Il contatore dei caratteri (JavaScript)

In `assets/js/pannello.js` aggiungi **solo** il contatore: per ogni campo con
`data-mee-lang-contatore` legge `data-mee-lang-limite` e aggiorna il numerino
accanto a ogni battuta. Le classi di avviso le mette lui (`mee-lang-contatore-ok`,
`mee-lang-contatore-lungo`, `mee-lang-contatore-troppo`), il CSS le colora.
I messaggi passano da `wp_localize_script` (niente testo inglese fisso nel JS).

Aggiungi anche la conferma prima di **"Rifai da capo"** — ce l'hai gia': verifica
che valga ancora per i bottoni nuovi (usa `data-mee-lang-conferma`).

## CSS

Aggiungi solo le regole nuove, prefisso `.mee-lang-`: i due contatori (verde/giallo/
rosso), il pannello che si apre sotto la riga, l'anteprima dell'immagine a 64px, e
sul telefono (sotto 782px) i campi a tutta larghezza e i contatori sotto il campo.
Niente `!important`, niente librerie, niente regole su classi di WordPress.

## Prove da aggiungere a `tests/pannello.test.php`

Estendi il doppio (`tests/pannello-relazioni-doppio.php`) **solo se serve**: le
funzioni SEO puoi fingirle dentro `pannello.test.php` con `function_exists` — ma
allora la prova del ripiego va fatta **prima** di dichiararle. Prove minime:

1. La scheda **SEO** esiste ed e' la terza linguetta (ordine: Lingue, Traduci,
   SEO, Impostazioni).
2. Le quattro schede si disegnano senza morire quando le funzioni SEO **non**
   esistono (prova di fumo: nessun fatal).
3. Con le funzioni SEO finte, l'elenco mostra la pastiglia verde quando `completo`
   e' `true` e quella gialla quando e' `false`.
4. Il contatore dei caratteri ha `data-mee-lang-contatore` e
   `data-mee-lang-limite` che arriva da `mee_lang_seo_consigli()` (60/160), **non
   scritto a mano**: se cambio il valore del consiglio, cambia il limite nel HTML.
5. La fascia in alto mostra la riga SEO quando `mee_lang_seo_quante_mancano()`
   torna un array non vuoto, e **non** la mostra quando torna vuoto.
6. Le due azioni nuove (`admin_post_mee_lang_salva_seo`,
   `admin_post_mee_lang_salva_alt`) sono agganciate e ognuna ha il suo gettone e il
   suo controllo di permesso.
7. Il messaggio `seo_salvato` e `alt_salvato` si vedono; un valore inventato non
   stampa niente di strano (escaping).

**Una prova che non puo' fallire non vale niente.** Rompi apposta **due** cose, una
per volta, e verifica che la prova diventa ROSSA, poi rimetti a posto:
(a) scrivi il limite 60 **a mano** nel HTML invece di leggerlo da
    `mee_lang_seo_consigli()` (prova 4);
(b) togli il controllo del gettone da `mee_lang_salva_seo_azione` (prova 6).
Scrivi nel resoconto quale prova e' diventata rossa per ognuna.

## Consegna
`php -l` sui file PHP, poi **tutte** le prove del plugin:
```
php tests/pannello.test.php
php tests/seo.test.php
php tests/relazioni.test.php
php tests/lingua-corrente.test.php
php tests/lingue.test.php
php tests/hreflang.test.php
```
Se `seo.test.php` non esiste ancora o e' rossa perche' A sta scrivendo, **dillo e
basta**, non toccare il suo file.

Rispondi con: file toccati e righe; esito esatto di `php -l`; esito esatto delle
prove; le due modifiche che hanno fatto vedere il rosso; cosa NON hai potuto
provare; se le funzioni di A c'erano o no. Se qualcosa non ti torna, **dillo
invece di inventare**.