# Compito scrittore A, secondo giro — la copia che si accorge di essere vecchia

Sei lo **scrittore A** di **mee-lang** (plugin WordPress che sostituisce WPML),
in `/Users/test/Sviluppo_Locale`. Regole di casa in `AGENTS.md` e `CLAUDE.md`.

Il primo giro l'hai fatto bene: `relazioni.php`, `lingua-corrente.php`,
`hreflang-gancio.php` e le loro prove sono verdi. **Questo giro allarga
`relazioni.php`** con la cosa che il titolare ha chiesto oggi, testuale:

> «Copia tutti i contenuti: se ci sono le foto copia tutto, e poi traduci i
> testi. E se cambi la lingua principale ti deve dire che devi aggiornare anche
> le altre lingue. Ma molto piu' facile da capire di WPML.»

## Perimetro (scrivi SOLO questi due file)
1. `mee-lang/includes/relazioni.php` — **allargalo**, non riscriverlo da zero:
   le funzioni che ci sono gia' e le loro prove devono restare intatte.
2. `mee-lang/tests/relazioni.test.php` — **allargalo** allo stesso modo.

Non toccare nient'altro: `pannello.php` e i CSS li sta cambiando lo scrittore B
in questo momento. `lingue.php`, `hreflang.php`, `lingua-corrente.php`,
`hreflang-gancio.php`, `mee-lang.php`, `uninstall.php` non si toccano.

## Il modello da capire prima di scrivere (e' tutto qui)

La traduzione e' un **post WordPress vero**, copia dell'originale. Quindi non
si aggiorna da sola: se il titolare cambia la pagina italiana, la copia tedesca
resta com'era. Questo e' esattamente il problema di WPML che il titolare non ha
mai capito. La nostra risposta e' **dirlo in faccia, con parole povere**, e
offrire un bottone solo.

Come si fa a saperlo senza appesantire il sito: **non si confronta il
contenuto** (sarebbe una lettura pesante a ogni pagina). Si scrive sulla copia,
al momento della creazione, una **impronta** dell'originale: la sua data di
ultima modifica. Se l'originale e' stato modificato **dopo**, la copia e'
vecchia. Zero query in piu' sul front-end, tutto calcolato solo quando si apre
il pannello.

## Le funzioni da aggiungere

### Impronta e stato
- `mee_lang_impronta( $post_id )` → stringa: la data di ultima modifica del
  post in GMT (`post_modified_gmt`), stringa vuota se il post non c'e'.
  **NON e' un hash del contenuto**: e' la data, e va bene cosi' perche' e'
  quello che WordPress aggiorna da solo a ogni salvataggio.
- `mee_lang_da_aggiornare( $copia_id )` → `true`/`false`.
  Legge il meta `mee_lang_base` (l'ID dell'originale) e il meta
  `mee_lang_impronta` (la data dell'originale **al momento della copia**, scritta
  sulla copia). Se i due non coincidono, la copia e' vecchia.
  Se `mee_lang_base` manca, o l'originale non esiste piu', torna `false`
  (non si segnala un problema che non c'e').
- `mee_lang_segna_aggiornata( $copia_id )` → riscrive `mee_lang_impronta` con
  la data **attuale** dell'originale. Si chiama dopo ogni aggiornamento riuscito.
- `mee_lang_stato_gruppo( $post_id )` → array `lingua => array( 'id' => int,
  'stato' => 'base'|'ok'|'da_aggiornare' )`. E' quello che il pannello legge per
  disegnare le pillole. La lingua base ha sempre `'base'`.

### La copia completa (foto comprese)
`mee_lang_crea_traduzione( $post_id, $lingua, $titolo = '' )` **esiste gia'** e
copia gia' tutti i post meta. Qui va solo **completata**, se manca:
- copia la **foto in evidenza** (`_thumbnail_id`) — di norma arriva gia' col
  giro dei meta, ma verificalo con una prova invece di darlo per scontato;
- copia le **tassonomie** del post (`get_post_taxonomies`, `wp_get_object_terms`,
  `wp_set_object_terms`);
- alla fine scrive sulla copia `mee_lang_impronta` con `mee_lang_impronta( $post_id )`.
Se una di queste tre cose c'e' gia', non riscriverla: aggiungi solo quello che manca.

### L'aggiornamento, in due modi (e la differenza si deve capire dal nome)
- `mee_lang_aggiorna_struttura( $copia_id )` → **il modo sicuro**, quello che il
  pannello chiama "Aggiorna le foto e l'impaginazione". Ricopia dall'originale
  **solo le cose che non sono testo tradotto**:
  - `_thumbnail_id`, `_wp_page_template`;
  - le tassonomie (categorie, tag, e le categorie di prodotto se ci sono);
  - tutti i post meta **TRANNE** una lista nera: `mee_lang`, `mee_lang_base`,
    `mee_lang_gruppo`, `mee_lang_impronta`, `_edit_lock`, `_edit_last`,
    `_elementor_data`, `_elementor_css`.
  **NON tocca** `post_title`, `post_content`, `post_excerpt`: la traduzione
  scritta a mano resta. Alla fine chiama `mee_lang_segna_aggiornata( $copia_id )`
  e torna `true`. Se la copia non esiste o non ha `mee_lang_base`, torna `false`
  e non scrive niente.
- `mee_lang_rifai_copia( $copia_id )` → **il modo che distrugge**, quello che il
  pannello chiama "Rifai da capo". Riscrive `post_title` e `post_content` dalla
  lingua base e poi chiama `mee_lang_aggiorna_struttura()`. Torna `true`/`false`.
  Nel commento scrivi a chiare lettere che questa funzione **butta via la
  traduzione scritta a mano**, e che per questo il pannello deve chiedere
  conferma prima di chiamarla: la funzione non chiede niente da sola, la
  responsabilita' e' di chi la chiama.

Perche' `_elementor_data` sta nella lista nera: dentro c'e' **anche il testo
tradotto**, non solo l'impaginazione, e non si puo' separare senza riscriverlo.
Quindi con Elementor l'aggiornamento sicuro non tocca l'impaginazione: si
aggiornano foto, template e tassonomie, e l'impaginazione si rifa' a mano (o si
usa "Rifai da capo", che chiede conferma). Scrivilo nel commento: e' una
decisione, non una dimenticanza.

### Una funzione per il pannello
- `mee_lang_quante_da_aggiornare()` → array `lingua => numero` di copie vecchie,
  contate su tutte le copie che hanno il meta `mee_lang_base`.
  Il pannello la usa per l'avviso in cima ("Hai 3 pagine da aggiornare in
  Deutsch"). Deve costare **una query**, non una per post: usa
  `get_posts` con `meta_key => 'mee_lang_base'`, `fields => 'ids'`,
  `posts_per_page => -1` e **niente `suppress_filters`** (e' un errore che il
  Plugin Check segnala). Se non c'e' nessuna copia, torna array vuoto.

## Regole dure (valgono come nel primo giro)
- Funzioni procedurali, prefisso `mee_lang_`, commenti in italiano, niente classi.
- Niente `suppress_filters`, niente SQL a mano, niente chiamate di rete.
- Ogni valore in uscita passa da `esc_url`/`esc_attr`/`esc_html` dove e' HTML.
- Le scritture passano da `wp_update_post`/`update_post_meta`/`wp_set_object_terms`.
- **Non toccare i dati di un cliente vero**: qui si scrive codice e si prova in
  PHP puro con un WordPress finto, come hai fatto nel primo giro.

## Prove da aggiungere a `tests/relazioni.test.php`
Stesso stile di prima (`ok( $cond, 'descrizione' )`, contatore dei rossi,
uscita 0 verde / 1 rosso). Il WordPress finto va esteso con quello che serve
(`get_post`, `wp_update_post`, `get_post_taxonomies`, `wp_get_object_terms`,
`wp_set_object_terms`, `get_posts`).

Prove minime:
1. `mee_lang_impronta()` torna la data del post, e stringa vuota se il post non c'e'.
2. Appena creata, una copia **non** e' da aggiornare.
3. Se l'originale viene modificato **dopo** la copia, la copia e' da aggiornare.
4. `mee_lang_aggiorna_struttura()` su una copia vecchia: **cambia** `_thumbnail_id`
   e la tassonomia, **NON cambia** `post_title` ne' `post_content` (la traduzione
   a mano resta), e **non copia** `_elementor_data`.
5. Dopo `mee_lang_aggiorna_struttura()` la copia **non e' piu'** da aggiornare.
6. `mee_lang_rifai_copia()` invece **si'**: riscrive titolo e contenuto dalla base.
7. `mee_lang_stato_gruppo()` segna `'base'` sull'originale, `'ok'` sulla copia
   fresca, `'da_aggiornare'` sulla copia vecchia.
8. `mee_lang_quante_da_aggiornare()` conta giusto con due lingue, una fresca e
   una vecchia, e torna array vuoto quando non c'e' nessuna copia.

**Una prova che non puo' fallire non vale niente.** Prima di consegnare rompi
apposta **tre** cose diverse, una per giro, e per ognuna verifica che la prova
diventa ROSSA, poi rimetti a posto:
(a) in `mee_lang_da_aggiornare()` confronta l'impronta con se stessa invece che
con quella dell'originale;
(b) in `mee_lang_aggiorna_struttura()` togli `_elementor_data` dalla lista nera;
(c) in `mee_lang_quante_da_aggiornare()` conta anche le copie fresche.
Scrivi nel resoconto quale prova e' diventata rossa per ognuna delle tre.

## Consegna
`php -l` sui due file, poi **tutte** le prove del plugin:
```
php tests/relazioni.test.php
php tests/lingua-corrente.test.php
php tests/lingue.test.php
php tests/hreflang.test.php
php tests/pannello.test.php
```
Le altre quattro devono restare VERDI (sono di altri e lo scrittore B sta
lavorando in parallelo: se una prova di `pannello.test.php` e' rossa perche'
B sta scrivendo in questo momento, **dillo e basta**, non toccare il suo file).

Rispondi con: file toccati e righe, esito esatto di `php -l`, esito esatto delle
cinque prove, le tre modifiche che hanno fatto vedere il rosso, e cosa NON hai
potuto provare. Se qualcosa del compito non ti torna, **dillo invece di
inventare**.