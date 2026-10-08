# Compito scrittore A, quinto giro — i lettori: WPML e Polylang

Sei lo **scrittore A** di **mee-lang** in `/Users/test/Sviluppo_Locale`. Quattro
giri andati bene (segmenti, memoria, seo, relazioni: 985 prove verdi). Questo giro
apre la strada all'**import**: chi ha gia' un sito multilingue non deve rifare
niente a mano.

Il titolare ha detto: *«Fai l'import da tutti gli altri software che esistono:
WPML e' il primo, poi anche Polylang e tutti gli altri. Gli dobbiamo portare
tutti da noi.»*

**Tu scrivi SOLO i lettori** (chi legge i dati dell'altro plugin). Il **motore**
che adotta i post e il pannello li scrive lo scrittore B **adesso**, chiamando le
funzioni con le firme scritte qui sotto: **non cambiarle**.

## Perimetro (scrivi SOLO questi file)
1. `mee-lang/includes/lettori-wpml.php` — **nuovo**
2. `mee-lang/includes/lettori-polylang.php` — **nuovo**
3. `mee-lang/includes/lettori.php` — **nuovo** (lo smistatore)
4. `mee-lang/tests/lettori.test.php` — **nuovo**

Non toccare: `import.php` (lo scrive B), `pannello.php`, CSS, JS,
`segmenti.php`, `memoria.php`, `seo.php`, `relazioni.php`, `traduttore.php`,
`coda.php`, `lingue.php`, `hreflang*`, `lingua-corrente.php`, `mee-lang.php`,
`uninstall.php`, gli altri test.

## REGOLA D'ORO: si legge, non si scrive
Questi tre file **non scrivono niente, mai**: nessun `update_post_meta`, nessun
`update_option`, nessun `wp_insert_post`, nessun `delete`. Solo letture. Se ti
viene voglia di "sistemare" un dato dell'altro plugin: **non si fa**, la fonte
non si tocca (e' la rete di sicurezza del cliente).

E una regola di prudenza: **una colonna sbagliata e' il difetto peggiore
possibile** (l'import sembra funzionare e non importa niente). Quindi:
- si legge **solo** dalle colonne scritte in questo compito;
- se una tabella o una colonna non c'e' (plugin vecchio, tabella cancellata), la
  funzione torna **array vuoto** e `dry_run` lo dice: **mai** un fatal, mai una
  query che esplode;
- i nomi delle tabelle si compongono con `$wpdb->prefix` (**mai** `wp_` scritto a
  mano: su multisite il prefisso cambia).

---

## Il formato normalizzato (FISSO: e' il contratto con B)

### Una lingua
```php
array( 'it' => array( 'locale' => 'it_IT', 'nome' => 'Italiano' ), ... )
```
La chiave e' il **codice di mee-lang** (quello di `mee_lang_lingue_disponibili()`),
non il codice dell'altro plugin. La mappatura la fa `mee_lang_import_mappa_lingue()`.

### Un gruppo di traduzioni
```php
array(
    'fonte'  => 'wpml',                  // 'wpml' | 'polylang'
    'tipo'   => 'post',                  // per ora solo 'post'
    'chiave' => 'wpml:trid:42',          // identificatore del gruppo NELLA FONTE, unico
    'base'   => array( 'lingua' => 'it', 'id' => 10 ),
    'membri' => array(
        'it' => array( 'id' => 10 ),
        'de' => array( 'id' => 12 ),
    ),
)
```
Regole:
- `membri` contiene **solo** le lingue riconosciute e i post che **esistono davvero**
  (controllati su `wp_posts`);
- se dopo il controllo restano **meno di due** membri, il gruppo **non si
  restituisce** (si conta fra gli orfani);
- `base` e' il membro della lingua di default della fonte; se la lingua di default
  non e' nel gruppo, si prende il membro con l'ID piu' basso **e si scrive nel
  commento che e' un ripiego**;
- l'ordine di `membri` e' quello delle lingue di `mee_lang_lingue_disponibili()`.

### Una stringa tradotta
```php
array( 'originale' => 'Aggiungi al carrello', 'tradotto' => 'In den Warenkorb',
       'lingua_da' => 'it', 'lingua_a' => 'de' )
```

---

## 1. `lettori-wpml.php`

Tabelle (nomi **ufficiali**, verificati sulla documentazione WPML):
`{prefix}icl_translations`, `{prefix}icl_languages`, `{prefix}icl_locale_map`,
`{prefix}icl_strings`, `{prefix}icl_string_translations`.
L'option `icl_sitepress_settings` (sta in `wp_options`) ha la chiave
`default_language`.

Colonne:
- `icl_translations`: `translation_id`, `element_type`, `element_id`, `trid`,
  `language_code`, `source_language_code`.
- `icl_languages`: `id`, `code`, `english_name`, `active`, `default_locale`.
- `icl_locale_map`: `code`, `locale`.
- `icl_strings`: `id`, `language`, `context`, `name`, `value`, `gettext_context`.
- `icl_string_translations`: `id`, `string_id`, `language`, `status`, `value`.

**`element_type`**: per i post e' `post_` + post type (`post_page`, `post_post`,
`post_product`, `post_product_variation`, `post_attachment`). `element_id` e' il
**post ID**. Per i termini sarebbe `tax_...` con `element_id` = `term_taxonomy_id`:
**i termini NON sono in questo giro** (mee-lang non ha ancora un modello per le
traduzioni dei termini) — vanno **contati** e detti nel dry-run, non importati.
**`comment` idem: si conta e basta.**

### Le funzioni (firme FISSE)
- `mee_lang_wpml_presente()` → `true`/`false`: esistono le tabelle
  `icl_translations` **e** `icl_languages`? Si controlla con una query su
  `SHOW TABLES LIKE` **via `$wpdb->prepare`** o con
  `$wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tabella ) )`.
- `mee_lang_wpml_lingue()` → array normalizzato delle lingue **attive**
  (`icl_languages.active = 1` **e** non presenti in `hidden_languages` di
  `icl_sitepress_settings`). Codice di mee-lang ricavato dal **locale**
  (`default_locale`), non dal codice a due lettere: e' li' che vivono `pt-br` e
  `zh-hant`.
- `mee_lang_wpml_lingua_base()` → il codice mee-lang della lingua di default
  (`icl_sitepress_settings['default_language']`), o stringa vuota.
- `mee_lang_wpml_quanti_gruppi()` → numero di `trid` distinti con
  `element_type LIKE 'post\_%'`.
- `mee_lang_wpml_gruppi( $da = 0, $quanti = 50 )` → array di gruppi normalizzati,
  ordinati per `trid`, saltando i primi `$da`. **Un gruppo per volta**: si
  leggono le righe del `trid`, si controllano i post su `wp_posts` (esistono? non
  sono `auto-draft`? non sono nel cestino?), si scartano quelli che non ci sono.
- `mee_lang_wpml_quanti_orfani()` → gruppi scartati (meno di due membri validi).
- `mee_lang_wpml_quante_stringhe()` → righe di `icl_string_translations` con
  `status` diverso da `0` (0 = non tradotta in WPML) e `value` non vuoto.
- `mee_lang_wpml_stringhe( $da = 0, $quanti = 100 )` → array di stringhe
  normalizzate: `icl_strings.value` (originale) + `icl_string_translations.value`
  (tradotto), lingua di partenza = `icl_strings.language`, lingua di arrivo =
  `icl_string_translations.language`, **entrambe mappate** sui nostri codici.
  Si saltano le righe con originale o tradotto vuoti, e quelle con lingua non
  riconosciuta.
- `mee_lang_wpml_dry_run()` → array:
  `array( 'lingue' => array(...), 'base' => 'it', 'gruppi' => int,
  'orfani' => int, 'stringhe' => int, 'termini' => int, 'commenti' => int,
  'post' => int, 'ignote' => array( codici non riconosciuti ) )`.
  E' quello che il pannello mostra **prima** di scrivere qualsiasi cosa.

---

## 2. `lettori-polylang.php`

Polylang **non ha tabelle proprie**: usa tassonomie e option. Questi sono i nomi
veri (dal sorgente Polylang e dalla sua documentazione):
- **lingua di un post**: termine della tassonomia **`language`** (slug = codice),
  collegato col normale `wp_term_relationships` (`object_id` = post ID);
- **lingua di un termine**: tassonomia **`term_language`** (object_id =
  `term_taxonomy_id`);
- **collegamento fra traduzioni di post**: tassonomia **`post_translations`**,
  il gruppo e' un termine di quella tassonomia e la **`description`** di
  `wp_term_taxonomy` contiene un array **serializzato** `codice => post_id`;
- **collegamento fra termini**: tassonomia **`term_translations`** (stessa forma,
  con `term_taxonomy_id`);
- **lingue e default**: l'option **`polylang`** (array serializzato), chiave
  **`default_lang`**; i term meta `_locale` (es. `en_US`) stanno sul termine
  della tassonomia `language`.

### Le funzioni (firme FISSE)
- `mee_lang_pll_presente()` → `true`/`false`: esiste l'option `polylang` **e** la
  tassonomia `language`?
- `mee_lang_pll_lingue()` → array normalizzato (codice mee-lang => locale + nome),
  leggendo i termini della tassonomia `language` col loro `_locale`.
- `mee_lang_pll_lingua_base()` → `default_lang` mappato, o stringa vuota.
- `mee_lang_pll_quanti_gruppi()` → quanti termini ha la tassonomia
  `post_translations`.
- `mee_lang_pll_gruppi( $da = 0, $quanti = 50 )` → gruppi normalizzati. **Si
  legge la `description` del termine e la si `unserialize()`** (con
  `maybe_unserialize`): se non e' un array, il gruppo si scarta e si conta fra
  gli orfani. **Attenzione**: la description contiene `codice => id`, e i post si
  controllano come per WPML.
- `mee_lang_pll_quanti_orfani()` → gruppi scartati.
- `mee_lang_pll_dry_run()` → come WPML ma **senza** `stringhe` (Polylang usa i
  file `.po`, non una tabella: le stringhe si traducono con il normale gettext di
  WordPress e non c'e' niente da importare). `termini` e `commenti` si contano e
  basta.

---

## 3. `lettori.php` — lo smistatore

E' l'unico file che B chiama davvero: cosi' il motore non sa niente di WPML ne'
di Polylang, e se domani si aggiunge TranslatePress si scrive un lettore e si
aggiunge una riga qui.

- `mee_lang_lettori()` → array:
  ```php
  array(
    'wpml'     => array( 'nome' => 'WPML',     'presente' => bool, 'stringhe' => bool, 'nota' => '' ),
    'polylang' => array( 'nome' => 'Polylang', 'presente' => bool, 'stringhe' => false, 'nota' => '' ),
  )
  ```
  `presente` chiama la funzione del lettore **dentro `function_exists()`**: se il
  file non c'e' (o il plugin non c'e'), e' `false` senza fatal.
- `mee_lang_lettore_lingue( $fonte )` → lingue normalizzate, `array()` se la
  fonte non c'e'.
- `mee_lang_lettore_lingua_base( $fonte )` → stringa vuota se non c'e'.
- `mee_lang_lettore_gruppi( $fonte, $da = 0, $quanti = 50 )` → gruppi.
- `mee_lang_lettore_quanti_gruppi( $fonte )` → int (0 se non c'e').
- `mee_lang_lettore_orfani( $fonte )` → int.
- `mee_lang_lettore_stringhe( $fonte, $da = 0, $quanti = 100 )` → stringhe
  (`array()` se la fonte non ha stringhe).
- `mee_lang_lettore_quante_stringhe( $fonte )` → int.
- `mee_lang_lettore_dry_run( $fonte )` → il dry-run, `array()` se non c'e'.
- `mee_lang_lettori_presenti()` → array dei codici delle fonti presenti (per il
  pannello: "Ho trovato WPML su questo sito").
- `mee_lang_import_mappa_lingue( $fonte )` → `array( codice_fonte => codice_mee_lang )`,
  con **stringa vuota** per le lingue che non riconosciamo (il pannello le fara'
  scegliere all'utente). La mappatura passa dal **locale**, non dal codice a due
  lettere: `pt_BR` → `pt-br`, `zh_Hant` → `zh-hant`.

---

## Prove (`tests/lettori.test.php`, minimo 18)

PHP puro, WordPress finto scritto a mano (guarda `tests/lingue.test.php` e
`tests/memoria.test.php` come modello). Serve un `$wpdb` finto che risponda a
`prepare`, `get_var`, `get_results`, `get_col`, `prefix` — e che sia
**programmabile**: gli si dice "per questa query rispondi cosi'", cosi' si
possono simulare anche i casi storti. E serve un finto di `get_option`,
`get_post`, `get_term_by`, `get_terms`, `maybe_unserialize`, `term_exists`.

**Attenzione al modo giusto**: le prove devono far vedere che una colonna sbagliata
**non** passa. Quindi si controlla anche il **testo della query** che arriva al
`$wpdb` finto (per esempio: contiene `icl_translations`? contiene
`{prefix}`?), non solo il risultato.

1. `mee_lang_wpml_presente()` e' `false` se la tabella non c'e' (query che torna
   `null`) e `true` se c'e'.
2. `mee_lang_wpml_lingue()` mappa `pt_BR` → `pt-br` e `zh_Hant` → `zh-hant`
   (**non** `pt` e **non** `zh`): e' la prova che si passa dal locale.
3. Le lingue nascoste (`hidden_languages`) **non** entrano nell'elenco.
4. `mee_lang_wpml_gruppi()` con un `trid` di due membri validi torna **un**
   gruppo con `base` sulla lingua di default e `membri` con tutte e due.
5. Un gruppo con un solo post esistente (l'altro cancellato) **non** si
   restituisce e finisce negli orfani.
6. Un gruppo con un post nel cestino (`post_status = 'trash'`) si scarta come
   sopra.
7. `chiave` e' unica e contiene il `trid` (prova che due gruppi diversi non si
   confondono).
8. `mee_lang_wpml_gruppi()` **salta** i primi `$da`: chiedendo `$da = 1` il primo
   gruppo non c'e' piu' (prova della ripresa a meta' import).
9. `$quanti` rispettato: con `$quanti = 2` tornano al massimo due gruppi.
10. Un gruppo **senza** la lingua di default prende come base il membro con l'ID
    piu' basso (ripiego dichiarato), e il gruppo **non** si butta.
11. `mee_lang_wpml_stringhe()` legge originale e tradotto e mappa le due lingue;
    una stringa con `value` vuoto **non** entra.
12. Una stringa con `status = 0` (non tradotta) **non** entra.
13. `mee_lang_wpml_quanti_orfani()` conta i gruppi scartati (prova che il dry-run
    non mente).
14. `mee_lang_pll_presente()`: `false` senza l'option `polylang`, `true` con.
15. `mee_lang_pll_gruppi()` legge la `description` **serializzata** e ne ricava
    `codice => id`; una description che **non** e' un array serializzato si scarta
    (non muore).
16. `mee_lang_pll_lingue()` legge il `_locale` del termine e mappa anche qui
    `pt_BR` → `pt-br`.
17. Lo smistatore: `mee_lang_lettori()` con **nessun** lettore caricato (chiamalo
    prima di dichiarare i finti) torna due fonti con `presente => false` e
    **non muore** (prova del ripiego).
18. `mee_lang_import_mappa_lingue( 'wpml' )` con una lingua che non conosciamo
    torna **stringa vuota** per quella (il pannello la fara' scegliere), e le
    altre mappate giuste.

**Una prova che non puo' fallire non vale niente.** Rompi apposta **tre** cose,
una per volta, verifica che la prova diventa ROSSA, rimetti a posto, e scrivi nel
resoconto quale prova e' diventata rossa:
(a) in `mee_lang_wpml_lingue()` mappa sul **codice a due lettere** invece che sul
    locale (prova 2);
(b) in `mee_lang_wpml_gruppi()` **non** controllare che il post esista (prova 5);
(c) in `mee_lang_lettori()` chiama la funzione del lettore **senza**
    `function_exists()` (prova 17: deve morire o diventare rossa).

## Regole dure
- Funzioni procedurali, prefisso `mee_lang_`, commenti in italiano, niente classi.
- **Nessuna scrittura**: niente `update_*`, `insert`, `delete`, `wp_insert_post`.
- Ogni query con `$wpdb->prepare()` e con `$wpdb->prefix`; niente
  `suppress_filters`.
- `mb_*` per le stringhe; `maybe_unserialize` per la description di Polylang.
- Ogni valore che esce verso l'HTML passa da `esc_html`/`esc_attr` (ma qui
  difficilmente serve: sono lettori).
- Se una fonte non c'e', **array vuoto** e mai un fatal.

## Consegna
`php -l` sui quattro file, poi **tutte** le prove del plugin:
```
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
Se `pannello.test.php` e' rossa perche' B sta scrivendo in questo momento,
**dillo e basta**, non toccare il suo file.

Rispondi con: file scritti e righe; esito esatto di `php -l`; esito esatto di
tutte le prove; le tre modifiche che hanno fatto vedere il rosso; cosa NON hai
potuto provare. Se una colonna non ti torna, **dillo invece di inventarla**. Se
qualcosa non ti torna, **dillo invece di inventare**.