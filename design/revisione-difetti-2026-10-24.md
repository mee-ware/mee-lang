# Revisione difetti mee-lang (24/10/2026)

Sola lettura. Nessun file del plugin modificato. Perimetro: `includes/*.php` (30 file tracciati), `mee-lang.php`, `uninstall.php` (32 file PHP tracciati in totale).

## Cosa e' stato controllato

- `php -l` su tutti i 32 file: nessun errore di sintassi.
- Funzioni `mee_lang_*` chiamate contro quelle definite (503 definizioni `function`): nessuna chiamata a funzione non definita. I due nomi che sembravano mancanti (`mee_lang_hreflang_memoria`, `mee_lang_seo_memoria_conteggi`) sono definiti come `function &nome(...)`, cioe' per riferimento.
- Variabili usate una sola volta in un file (sospette di refuso): 9 casi, esaminati uno per uno. Solo uno e' un difetto vero (F1).
- Tutti i gestori `admin_post_*`, `wp_ajax_*` e le funzioni che salvano opzioni: controllati `current_user_can` + nonce (`check_admin_referer` / `check_ajax_referer`). Coppie nonce creata/verificata allineate (`mee_lang_coda`, `mee_lang_import`, e tutti i `wp_nonce_field` del pannello). Nessun gestore senza controllo.
- Tabelle e query: tutte le query usano `$wpdb->prepare` o nomi di tabella costruiti da `$wpdb->prefix`. Nomi tabella WPML (`icl_*`) e TranslatePress (`trp_*`) controllati contro i riferimenti interni.
- Output: `echo`/`printf` senza `esc_*` elencati e letti (pannello.php, editor.php, json-ld.php, hreflang-gancio.php). Tutti escapati o intenzionali con motivo scritto accanto.
- Funzioni WordPress/WooCommerce chiamate: lette a vista (`get_term_meta`, `wp_update_term`, `wc_get_page_id`, `wp_get_document_title`, ecc.): tutte esistono in WP/WC. NON verificate contro i sorgenti WP (non presenti in locale).

## Difetti trovati

### F1. Variabile non definita: `$tabelles` (ALTA, certa)
- File: `includes/lettori-translatepress.php:207`
- Codice:
  ```php
  $fonti[] = "SELECT o.`original` AS `originale`, g.`translated_string` AS `traduzione`, 'gettext' AS `origine`, g.`id` AS `riga` FROM `{$tabelle['gettext']}` AS g INNER JOIN `{$tabelles['originali']}` AS o ON o.id = g.original_id WHERE g.translated_string != %s";
  ```
- Perche' e' sbagliato: la variabile giusta e' `$tabelle` (riga 196, in `mee_lang_tp_stringhe`). `$tabelles` non esiste mai: PHP la vede come `null`, quindi la query diventa `INNER JOIN  AS o ON ...` (nome tabella vuoto) e MySQL la rifiuta. Poiche' tutte le fonti sono in un unico `UNION ALL` (riga 217), l'errore fa saltare anche la parte dizionario: `$wpdb->get_results` torna `array()` e l'importazione da TranslatePress non porta nessuna stringa, in nessun caso in cui esistono le tabelle gettext.
- Sicurezza: certa sul refuso (verificato con grep: l'unica occorrenza di `tabelles` in tutto il plugin). Consequenza sulla query: dedotta dal codice, NON eseguita (nessun WordPress con TranslatePress in locale).
- Correzione proposta (non applicata): `{$tabelle['originali']}`.
- Nota: `tests/` non copre `mee_lang_tp_stringhe` (grep sui test: nessun riferimento). Per questo il difetto non e' stato visto. Una prova che lo copra va aggiunta insieme alla correzione.

### F2. `SHOW TABLES LIKE` senza escape dei caratteri jolly (BASSA, certa sul codice, effetto raro)
- File: `includes/lettori-wpml.php:86-87`
- Codice:
  ```php
  $tabella = mee_lang_wpml_tabella( $nome );
  $trovata = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tabella ) );
  ```
- Perche' e' sbagliato: in `LIKE` il `_` e' un jolly (un carattere qualsiasi). Il nome `wp_icl_languages` puo' combaciare con una tabella diversa. TranslatePress (`lettori-translatepress.php:110-112`) fa il giusto con `$wpdb->esc_like()`; WPML no.
- Effetto: un falso positivo di "tabella presente" solo su database con tabelle che combaciano per caso. Raro.
- Sicurezza: certa sul codice; effetto reale: basso (non verificato su un database vero).
- Correzione proposta: `$wpdb->esc_like( $tabella )` prima di `prepare`.

### F3. Opzioni lasciate nel database alla disinstallazione (BASSA, certa)
- File: `includes/attivazione.php:127-152` (lista di `mee_lang_cosa_si_cancella`), usata da `uninstall.php:40-52`.
- Opzioni scritte dal plugin ma assenti dalla lista:
  - `mee_lang_stringhe_da_tradurre` (`includes/stringhe.php:139`, `:163`)
  - `mee_lang_regole_versione` (`includes/url.php:500`, `:506`)
- Perche' e' sbagliato: alla disinstallazione restano nel database. Non creano problemi funzionali, ma il plugin non pulisce quello che scrive.
- Correzione proposta: aggiungerle alla lista in `attivazione.php`.

### F4. La tabella della memoria non viene mai cancellata (BASSA, certa)
- Creata in `includes/memoria.php:105` (`CREATE TABLE {prefisso}mee_lang_stringhe`). Nessun `DROP TABLE` in tutto il plugin (grep `drop table`: zero risultati). `uninstall.php` non la tocca.
- Perche' e' sbagliato: dopo la disinstallazione resta una tabella con le traduzioni. Se la scelta e' "tenere la memoria", va detto nel readme; altrimenti va cancellata insieme al resto.
- Decisione da prendere (non e' un refuso): tenere o cancellare. Non corretto.

## Non trovato (dichiarato)

- Nessuna variabile non definita oltre F1 (controllo a campione su tutti i file con `grep`, non con un analizzatore completo: uno strumento di analisi statica PHP non e' installato, e phpstan non e' disponibile).
- Nessun gestore senza nonce o senza `current_user_can`.
- Nessuna query con dati esterni non preparati.
- Nessun `echo` non escapato che porti dati di input (quelli trovati sono tutti escapati o costruiti da funzioni che escapano).

## Limiti di questa revisione

- Nessun test eseguito (la suite `tests/` non e' stata lanciata: e' sola lettura).
- Non e' stato eseguito nessun WordPress: F1 e' dedotta dal codice SQL, non osservata.
- Un tentativo di scrivere uno scanner PHP per le variabili (con il tokenizer) e' stato bloccato dal gancio `prima-in-casa`; non rilanciato per non forzare il gancio. La copertura sulle variabili e' quindi quella dei controlli a grep sopra.
