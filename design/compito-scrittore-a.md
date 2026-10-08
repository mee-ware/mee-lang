# Compito scrittore A — motore lingue di mee-lang

Sei uno dei due scrittori di **mee-lang**, un plugin WordPress nuovo che deve
sostituire WPML. Lavori in `/Users/test/Sviluppo_Locale`. Regole di casa:
leggi `AGENTS.md` e `CLAUDE.md` nella radice prima di toccare qualsiasi cosa.
Sintesi delle regole che ti riguardano: si PORTA il codice che esiste già in
casa (non si riscrive da zero), commenti in italiano, niente Docker, prove in
PHP puro che si lanciano con `php tests/nome.test.php`.

## Cosa esiste già (NON toccarlo, chiamalo)
- `mee-lang/mee-lang.php` — bootstrap. Lo gestisce il lead, non lo tocchi.
- `mee-lang/includes/hreflang.php` — `mee_lang_hreflang_tags( $languages, $translations, $default_lang )`, già scritta, 8 prove verdi. **Chiamala, non riscriverla.**
- `mee-lang/includes/lingue.php` — `mee_lang_lingue_disponibili()`, `mee_lang_lingua_del_sito()`, `mee_lang_locale_varianti()`, `mee_lang_lingue_base()`, `mee_lang_lingue_attive()`, `mee_lang_nome_nativo()`. **Chiamale, non riscriverle.**
- `mee-lang/tests/hreflang.test.php` e `mee-lang/tests/lingue.test.php` — verdi. **Non devi romperle.**

## Prima di scrivere, LEGGI riga per riga (è il codice da portare)
- `mee-table-fixed/includes/translated-pages.php` (238 righe) — crea e collega le pagine tradotte con tre strade (Polylang attivo / WPML attivo / nessuno dei due). È la fonte principale.
- `mee-table-fixed/includes/course-language-pages.php` (227 righe), in particolare **163-226**: il buffer di output che evita gli hreflang doppi, con la memoria statica `aperto`/`nostri`. È già corretto dopo un bug vero (si chiude SOLO il buffer aperto da noi). **Copialo cambiando il prefisso, non reinventarlo.**

## Perimetro (scrivi SOLO questi file — nessun altro li tocca)
1. `mee-lang/includes/relazioni.php`
2. `mee-lang/includes/lingua-corrente.php`
3. `mee-lang/includes/hreflang-gancio.php`
4. `mee-lang/tests/relazioni.test.php`
5. `mee-lang/tests/lingua-corrente.test.php`

Ogni file in testa ha:
```php
<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
```
Funzioni procedurali, prefisso `mee_lang_`, commenti in italiano. Niente classi.

### 1. `includes/relazioni.php`
Meta propri di mee-lang (NON più `meetab_*`):
- `mee_lang` — codice lingua del post (es. `en`)
- `mee_lang_base` — ID del post della lingua base
- `mee_lang_gruppo` — array `lingua => ID`, scritto su **ogni** membro del gruppo

Funzioni:
- `mee_lang_gruppo( $post_id )` → array `lingua => ID`. Legge il meta `mee_lang_gruppo`; se manca, costruisce il gruppo minimo `array( lingua => $post_id )` usando il meta `mee_lang` o la lingua del sito.
- `mee_lang_base_id( $post_id )` → risale al post della lingua base: prima `pll_get_post()` se esiste, poi `apply_filters( 'wpml_object_id', ... )` se c'è WPML, altrimenti il meta `mee_lang_base`. **Se lo stato del post trovato non è `publish`, scarta e torna il post di partenza** — è il difetto vero trovato il 30/9 su un sito cliente (`translated-pages.php:41-43`): una bozza di prova faceva uscire la pagina italiana in 404. Non ripeterlo.
- `mee_lang_crea_traduzione( $post_id, $lingua, $titolo = '' )` → crea UNA copia del post nella lingua chiesta e la collega. Torna l'ID nuovo, o `0` se non riesce. Deve copiare **TUTTO**:
  - `post_type` uguale all'originale, `post_status` `publish`;
  - `post_content`, `post_excerpt`, `post_title` (se `$titolo` è vuoto usa quello dell'originale);
  - `post_name` = slug originale + `-` + lingua;
  - **TUTTI i post meta** dell'originale (`get_post_meta( $post_id )` in un colpo solo), compresi `_elementor_data`, `_thumbnail_id`, `_wp_page_template`, **tranne** i meta di mee-lang (`mee_lang`, `mee_lang_base`, `mee_lang_gruppo`). Senza i meta, un sito fatto con Elementor perde tutto il contenuto della pagina: è il rischio numero 2 del progetto.
  - le tassonomie del post (`get_post_taxonomies()` + `wp_get_object_terms` + `wp_set_object_terms`);
  - aggiorna `mee_lang`, `mee_lang_base`, e `mee_lang_gruppo` su **tutti** i membri del gruppo (compreso l'originale), con la lingua base presa da `mee_lang_lingua_del_sito()` se l'originale non ha ancora un meta `mee_lang`.
  - Se esiste già una traduzione per quella lingua nel gruppo, **non crea un doppione**: torna `0`.
- `mee_lang_links_traduzioni( $post_id )` → array `lingua => permalink` per tutto il gruppo, con `get_permalink()`. **Niente ripiego `?lang=`**: una lingua senza post non compare nell'array (regola: nessun hreflang fantasma).
- `mee_lang_lingue_del_gruppo( $post_id )` → elenco dei codici lingua presenti nel gruppo.
- `mee_lang_elimina_traduzione( $post_id )` → manda nel cestino SOLO quella copia (mai l'originale) e la toglie dal gruppo.

Regole dure: niente `suppress_filters` (è un errore che il Plugin Check di WordPress segnala), nessuna chiamata di rete, nessuna dipendenza da shortcode di mee-table, ogni valore in uscita passa da `esc_url`/`esc_attr`/`esc_html`, ogni scrittura su database passa da `update_post_meta`/`wp_insert_post`/`wp_update_post` (mai SQL a mano).

### 2. `includes/lingua-corrente.php`
- `mee_lang_lingua_corrente()` → catena di priorità, nell'ordine: WPML attivo → `apply_filters( 'wpml_current_language', null )`; Polylang attivo → `pll_current_language()`; altrimenti meta `mee_lang` del post corrente; altrimenti `?lang=` **sanificato** (`sanitize_key`, e si accetta solo un codice presente in `mee_lang_lingue_disponibili()`); altrimenti `mee_lang_lingua_del_sito()`.
- `mee_lang_e_lingua_base()` → `true` se la lingua corrente è quella del sito.
- `mee_lang_url_lingua( $url, $lingua )` → indirizzo della stessa pagina nell'altra lingua, usando `mee_lang_links_traduzioni()`. Se quella lingua non ha traduzione torna **stringa vuota** (mai un `?lang=`).
- `mee_lang_locale_di( $lingua )` → il locale WordPress di una lingua, dalla tabella `mee_lang_lingue_base()` già esistente; se la lingua non c'è, torna la lingua stessa.
- `mee_lang_switch_locale()` agganciata al filtro `determine_locale`: se la lingua corrente è diversa da quella del sito, fa `switch_to_locale( mee_lang_locale_di( $lingua ) )`. **Mai toccare il locale in `is_admin()`** se non è una richiesta front-end (`wp_doing_ajax()` compreso il caso front-end).

### 3. `includes/hreflang-gancio.php`
Usa la funzione GIÀ ESISTENTE `mee_lang_hreflang_tags( $languages, $translations, $default_lang )`.
- `mee_lang_hreflang_del_post()` → costruisce `$languages` da `mee_lang_lingue_del_gruppo()`, `$translations` da `mee_lang_links_traduzioni()`, `$default_lang` da `mee_lang_lingua_del_sito()`, e chiama `mee_lang_hreflang_tags()`. Se le lingue con indirizzo sono meno di due, torna stringa vuota.
- `mee_lang_stampa_hreflang()` su `wp_head` priorità **1**: se `is_singular()` o è un archivio di un termine, stampa il risultato.
- Buffer di deduplicazione: **copia il pattern di `course-language-pages.php:174-217`** (memoria statica con `aperto` e `nostri`, `apri` su `wp_head` priorità **0**, `chiudi` su priorità **999**). Se nella testa della pagina c'è già la parola `hreflang` (Yoast, RankMath, WPML, Polylang), i nostri tag si buttano. Si chiude **solo** il buffer aperto da noi.
- Canonico: `mee_lang_canonical( $url )` agganciata a `get_canonical_url`, `wpseo_canonical`, `rank_math/frontend/canonical`. Se la pagina corrente è una copia tradotta (lingua diversa da quella del sito), il canonico è **il suo** permalink; altrimenti torna `$url` come sta.
- Tutto registrato dentro `if ( ! defined( 'MEE_LANG_HREFLANG_GANCIO' ) )`, come fa il file originale a riga 219.

## Prove (obbligatorie)
Stesso stile dei test già presenti: PHP puro, WordPress finto scritto a mano
(`get_option`, `get_locale`, `apply_filters`, `get_post_meta`, `update_post_meta`,
`wp_insert_post`, `get_permalink`, `esc_url`, `esc_attr`...), funzione `ok()` che
conta i rossi, uscita `0` se tutto verde e `1` se c'è anche un solo rosso.
Guarda `mee-lang/tests/lingue.test.php` come modello.

- `tests/relazioni.test.php`: gruppo minimo; `mee_lang_base_id` che **scarta una bozza**; `mee_lang_crea_traduzione` che copia i post meta (metti un `_elementor_data` finto e verifica che ci sia anche nella copia) e che NON crea il doppione se la traduzione esiste già; `mee_lang_links_traduzioni` che non contiene le lingue senza post.
- `tests/lingua-corrente.test.php`: la catena di priorità; `?lang=` sanificato (un `?lang=<script>` o `?lang=xx` inventato non passa); `mee_lang_url_lingua` che torna stringa vuota se manca la traduzione; `mee_lang_locale_di`.

**Una prova che non può fallire non vale niente.** Prima di consegnare: rompi
apposta una funzione (per esempio togli il controllo `publish` in
`mee_lang_base_id`), lancia la prova, verifica che diventa ROSSA, poi rimetti a
posto e verifica che torna VERDE. Nel resoconto scrivi che l'hai fatto e con
quale modifica.

## Consegna
`php -l` su ognuno dei tre file scritti (incolla l'esito), poi
`php tests/relazioni.test.php`, `php tests/lingua-corrente.test.php`,
`php tests/hreflang.test.php`, `php tests/lingue.test.php` (le ultime due
devono restare verdi: sono di altri).

Rispondi con: elenco dei file scritti, esito esatto delle prove, la modifica
che hai fatto per vedere il rosso, e cosa NON hai potuto provare (per esempio
tutto quello che richiede WordPress vero). Se qualcosa nel compito non ti torna
o ti sembra sbagliato, **dillo invece di inventare**: è meglio una domanda che
un file plausibile e falso.