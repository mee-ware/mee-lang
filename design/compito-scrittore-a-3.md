# Compito scrittore A, terzo giro — il motore SEO (titolo, descrizione, alt delle foto)

Sei lo **scrittore A** di **mee-lang** (plugin WordPress che sostituisce WPML), in
`/Users/test/Sviluppo_Locale`. Regole di casa in `AGENTS.md` e `CLAUDE.md`.

I primi due giri sono andati bene: `relazioni.php` (670 righe, 112 prove verdi),
`lingua-corrente.php`, `hreflang-gancio.php`. Questo giro aggiunge il pezzo che il
titolare ha chiesto oggi, testuale:

> «Ci vorrei mettere anche meta title, meta description e alt text delle foto in
> piu' lingue, tutto quello che serve per un sito che deve essere SEO-friendly.
> Dentro il plugin nostro, non dentro Yoast. Si fa o a mano o con le API di un
> LLM. E deve essere facile da controllare: anche l'anziano lo deve poter
> leggere, e se vuole lo migliora in modo semplice.»

## Perimetro (scrivi SOLO questi due file)
1. `mee-lang/includes/seo.php` — **nuovo**
2. `mee-lang/tests/seo.test.php` — **nuovo**

Non toccare nient'altro. `pannello.php`, i CSS e il JS li sta cambiando lo
scrittore B **adesso**: lui chiamera' le tue funzioni assumendo le firme scritte
qui sotto, quindi **non cambiarle**. `relazioni.php`, `lingue.php`,
`lingua-corrente.php`, `hreflang-gancio.php`, `mee-lang.php`, `uninstall.php`
non si toccano. `mee-lang.php` (del lead) carica gia' `seo.php`.

## Come si conservano i dati (deciso, non si discute)
- **Titolo e descrizione SEO di una pagina**: post meta `mee_lang_seo`, un array
  `lingua => array( 'titolo' => '...', 'descrizione' => '...' )`. Sta sul post
  della lingua a cui appartiene il testo (la copia tradotta ha il suo, l'originale
  ha il suo).
- **Alt text di una foto**: post meta `mee_lang_alt` **sull'allegato** (l'immagine),
  array `lingua => testo`. La stessa foto compare in dieci pagine: l'alt si scrive
  una volta sola, sulla foto. In piu' la lingua base ripiega su
  `_wp_attachment_image_alt` (il campo nativo di WordPress), cosi' chi ha gia'
  scritto gli alt in italiano non li riscrive.
- Niente tabelle nuove, niente testi serializzati in un unico blob, niente
  chiamate di rete. Tutto con `get_post_meta`/`update_post_meta`.

## Le funzioni da scrivere (firme FISSE: il pannello le chiama cosi')

### Campi e lettura
- `mee_lang_seo_lingue_del_post( $post_id )` → array di codici lingua per cui si
  puo' scrivere il SEO di quel post: le lingue del gruppo
  (`mee_lang_lingue_del_gruppo()` di `relazioni.php` se esiste, altrimenti
  `array( mee_lang_lingua_del_sito() )`). Proteggi la chiamata con
  `function_exists()`.
- `mee_lang_seo_leggi( $post_id, $lingua )` → `array( 'titolo' => string,
  'descrizione' => string )`. Se non c'e' niente salvato torna due stringhe vuote
  (mai `null`).
- `mee_lang_seo_titolo( $post_id, $lingua = '' )` → il titolo SEO, o **stringa
  vuota** se non c'e'. Se `$lingua` e' vuota usa `mee_lang_lingua_corrente()` (di
  `lingua-corrente.php`, protetta con `function_exists`). **Nessun ripiego
  inventato**: se la lingua non ha titolo, torna vuoto e decide chi chiama.
- `mee_lang_seo_descrizione( $post_id, $lingua = '' )` → come sopra.

### Scrittura
- `mee_lang_seo_salva( $post_id, $lingua, $titolo, $descrizione )` → `true`/`false`.
  Sanifica (`sanitize_text_field` per il titolo, `sanitize_textarea_field` per la
  descrizione), **toglie gli a capo** dalla descrizione, accetta solo una lingua
  presente in `mee_lang_lingue_disponibili()` (di `lingue.php`), e **non cancella
  le altre lingue** gia' salvate: riscrive solo la sua chiave dentro l'array.
- `mee_lang_alt_immagine( $attachment_id, $lingua = '' )` → l'alt text per quella
  lingua; se manca, ripiega su `_wp_attachment_image_alt` quando la lingua e'
  quella del sito, altrimenti torna stringa vuota.
- `mee_lang_alt_salva( $attachment_id, $lingua, $testo )` → `true`/`false`.
  `sanitize_text_field`, niente a capo, e **non tocca le altre lingue**.

### Quello che esce nella pagina (il motore vero)
- `mee_lang_seo_titolo_documento( $titolo )` → agganciata a
  `pre_get_document_title` e `wp_title`. Se `is_singular()` e il post corrente ha
  un titolo SEO per la lingua corrente, torna quello; altrimenti torna `$titolo`
  come sta. **In amministrazione non si tocca niente.**
- `mee_lang_seo_meta_description()` su `wp_head` priorita' **1**: se
  `is_singular()` e c'e' una descrizione per la lingua corrente, stampa
  `<meta name="description" content="...">` con `esc_attr`.
  **MAI due description nella stessa pagina**: se Yoast (`defined('WPSEO_VERSION')`)
  o RankMath (`class_exists('RankMath')`) sono attivi, **non stampare niente** e
  lascia che sia il loro filtro a usare il nostro testo (vedi sotto).
- Con Yoast attivo: filtri `wpseo_title` e `wpseo_metadesc`. Con RankMath:
  `rank_math/frontend/title` e `rank_math/frontend/description`. In ognuno, se
  c'e' il nostro testo per la lingua corrente, vince il nostro; se no, si lascia
  il loro. Stessa logica del canonico che hai gia' scritto in
  `hreflang-gancio.php`: **il nostro c'e' solo se serve, mai un doppione.**
- `mee_lang_seo_alt_attributi( $attr, $attachment, $size )` agganciata a
  `wp_get_attachment_image_attributes`: sostituisce `alt` con
  `mee_lang_alt_immagine()` per la lingua corrente, **solo se** il nostro alt non
  e' vuoto (se e' vuoto si lascia quello di WordPress, non si cancella mai un alt
  esistente).
- Tutto registrato dentro `if ( ! defined( 'MEE_LANG_SEO' ) )`, come fa
  `hreflang-gancio.php`.

### Una funzione per il pannello
- `mee_lang_seo_righe( $tipo = 'page', $numero = 50 )` → array di righe per la
  scheda SEO del pannello: `array( 'id' => int, 'titolo' => string,
  'lingue' => array( lingua => array( 'titolo' => string, 'descrizione' => string,
  'completo' => bool ) ) )`. Usa `get_posts` (`post_type => $tipo`,
  `post_status => 'publish'`, `posts_per_page => $numero`, `fields` normali) e
  **niente `suppress_filters`** (e' un errore che il Plugin Check segnala).
  `'completo'` e' `true` quando titolo **e** descrizione sono tutti e due scritti.
- `mee_lang_seo_quante_mancano( $tipo = 'page' )` → `array( lingua => numero )`
  delle pagine pubblicate a cui **manca** titolo o descrizione in quella lingua.
  Serve alla fascia in alto del pannello ("Mancano i testi SEO in Deutsch per 4
  pagine"). Deve costare poche query, non una per pagina.
- `mee_lang_seo_consigli()` → array con i limiti consigliati, cosi' il pannello
  non li scrive a mano: `array( 'titolo' => 60, 'descrizione' => 160, 'alt' => 125 )`.
  Sono **consigli**, non regole: si salva anche un testo piu' lungo, il pannello
  avvisa e basta.

## Regole dure
- Funzioni procedurali, prefisso `mee_lang_`, commenti in italiano, niente classi.
- Niente `suppress_filters`, niente SQL a mano, niente chiamate di rete, niente
  `the_content`.
- Ogni valore in uscita passa da `esc_attr`/`esc_html`/`esc_url`.
- **Non si cancella mai un dato che c'era**: se il nostro alt e' vuoto, l'alt di
  WordPress resta; se la nostra description e' vuota, quella di Yoast resta.
- Le scritture passano da `update_post_meta`. Nessuna scrittura su un cliente
  vero: si prova in PHP puro con un WordPress finto.

## Prove (`tests/seo.test.php`)
Stesso stile degli altri (`ok( $cond, 'descrizione' )`, contatore, uscita 0/1),
WordPress finto scritto a mano. Prove minime:
1. `mee_lang_seo_leggi()` su un post senza niente → due stringhe vuote, mai `null`.
2. Salvo titolo e descrizione in `de` e li rileggo; poi salvo in `fr` e **il
   `de` c'e' ancora** (la prova che non si cancellano le altre lingue).
3. Una descrizione con un a capo dentro viene salvata **su una riga sola**.
4. Una lingua inventata (`xx`) non si salva: `mee_lang_seo_salva()` torna `false`
   e non scrive niente.
5. `mee_lang_seo_titolo()` con una lingua senza testo torna stringa vuota (non il
   titolo del post, non `null`).
6. `mee_lang_alt_immagine()`: alt nostro per `de`; per la lingua del sito ripiega
   su `_wp_attachment_image_alt`; per una lingua senza alt torna vuoto.
7. `mee_lang_alt_salva()` non cancella l'alt delle altre lingue.
8. `mee_lang_seo_titolo_documento()` cambia il titolo quando c'e' il nostro, e lo
   lascia **identico** quando non c'e'.
9. `mee_lang_seo_alt_attributi()`: con alt nostro lo sostituisce; con alt nostro
   **vuoto** lascia quello di WordPress (prova che non si cancella niente).
10. `mee_lang_seo_quante_mancano()` conta giusto: una pagina con titolo e
    descrizione non si conta, una a cui manca la descrizione si conta.
11. Con Yoast "attivo" (definisci `WPSEO_VERSION` nel finto) la funzione
    `mee_lang_seo_meta_description()` **non stampa niente** (nessun doppione).
12. `mee_lang_seo_consigli()` torna 60/160/125.

**Una prova che non puo' fallire non vale niente.** Rompi apposta **tre** cose,
una per volta, e per ognuna verifica che la prova diventa ROSSA, poi rimetti a
posto:
(a) in `mee_lang_seo_salva()` riscrivi tutto l'array invece di una sola chiave
    (deve diventare rossa la prova 2, "il de c'e' ancora");
(b) in `mee_lang_seo_alt_attributi()` sostituisci sempre, anche con alt vuoto
    (prova 9);
(c) togli la guardia su Yoast in `mee_lang_seo_meta_description()` (prova 11).
Scrivi nel resoconto quale prova e' diventata rossa per ognuna delle tre.

## Consegna
`php -l` sui due file, poi **tutte** le prove del plugin:
```
php tests/seo.test.php
php tests/relazioni.test.php
php tests/lingua-corrente.test.php
php tests/lingue.test.php
php tests/hreflang.test.php
php tests/pannello.test.php
```
Le altre devono restare VERDI. Se `pannello.test.php` e' rossa perche' B sta
scrivendo in questo momento, **dillo e basta**, non toccare il suo file.

Rispondi con: file scritti e righe; esito esatto di `php -l`; esito esatto di
tutte le prove; le tre modifiche che hanno fatto vedere il rosso; cosa NON hai
potuto provare. Se qualcosa non ti torna, **dillo invece di inventare**.