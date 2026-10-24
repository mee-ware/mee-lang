# Revisione di sicurezza: mee-lang (24/10/2026)

Tipo: sola lettura, con lo sguardo di un revisore di wordpress.org. Nessun file del progetto e' stato modificato: questo file e' il solo scritto.

## Perimetro

- 161 file tracciati (`git ls-files`). Cercati tutti per chiavi, segreti e pattern pericolosi.
- Letti per il codice: `mee-lang.php`, `uninstall.php`, 29 file in `includes/`, `assets/js/pannello.js`, `assets/js/contesto.js`, `readme.txt`.
- `tests/`: usato solo per capire quali `$_POST` simulano le prove. Non fa parte del plugin che gira sul sito.
- Working tree: sporco solo su `.aider.chat.history.md` e `.aider.tags.cache.v4/` (file di sviluppo, vedi 4.2).

## Esito in breve

- **Nessuna falla che faccia scrivere o leggere dati a chi non ha il permesso.** Tutti i 16 gestori di scrittura controllano prima il permesso, poi il nonce, poi leggono `$_POST`.
- **Nessuna chiamata remota non voluta.** Le chiamate verso l'esterno partono solo da azioni dell'amministratore e solo verso il fornitore che ha scelto (sezione 3).
- **Da sistemare prima dell'invio a wordpress.org:**
  1. readme senza sezione "External services" (4.1, medio);
  2. file di sviluppo tracciati che lo zip rischia di portare dentro (4.2, medio);
  3. chiave Google nell'URL (4.3, basso);
  4. chiave API in opzione con autoload (4.4, basso).

## 1. Input: `$_POST`, `$_GET`, `$_REQUEST`

Ogni scrittura passa da sanificazione. Esempi letti nel sorgente:

- `includes/pannello.php:2642-2652` (import, conferma lingue): chiave con `sanitize_key( $codice_fonte )`, valore con `mee_lang_normalizza_codice()` che e' `sanitize_key( (string) $codice )` (`pannello.php:139-141`).
- `includes/editor.php:316-326` (blocchi della stanza): chiave con `sanitize_key`, valore con `wp_kses_post( (string) $valore )`.
- `includes/pannello.php:3092-3106` (testi alternativi delle foto): `attachment_id` con `(int)`, lingua con `mee_lang_lingua_valida`, testo con `sanitize_text_field( (string) $testo )`.
- `includes/pannello.php:2789-2791` (impostazioni): `sanitize_text_field` per la chiave e il modello, `sanitize_textarea_field` per il glossario.

Letture senza nonce, tutte sola lettura:

- `includes/lingua-corrente.php:82-99`: `$_GET['lang']` poi `$_REQUEST['lang']`, `sanitize_key`, e solo se il codice e' nella lista `mee_lang_lingue_disponibili()`.
- `includes/woocommerce-negozio.php:652-660`: `order_id` e `order-received` letti da `$_GET` e `$_REQUEST`, convertiti con `(int)`, nessuna scrittura.
- `includes/url.php:208-215` e `467`: `$_SERVER['REQUEST_URI']` usato solo per confronto e `strtok`.

Output: `includes/hreflang.php:21` e `26` usano `esc_attr( $lang )` e `esc_url( ... )`. Le due `echo` senza escape in `includes/hreflang-gancio.php:68` e `136` stampano `$nostri`, che viene solo da `mee_lang_hreflang_tags()` (`hreflang.php:21`, `26`). `$testa` (righe 120 e 136) e' l'output che altri plugin hanno gia' messo in `wp_head`.

## 2. Nonce e permessi: i gestori

Verificato con un controllo che delimita ogni corpo di funzione con le graffe (non con una finestra di caratteri). In tutti e 16 i casi: `current_user_can` viene prima di `check_admin_referer` o `check_ajax_referer`, che viene prima di qualunque lettura di `$_POST`.

| File:riga | Hook | Funzione | Permesso | Nonce |
|---|---|---|---|---|
| coda.php:39 | wp_ajax | mee_lang_coda_pezzo_ajax | manage_options | check_ajax_referer 'mee_lang_coda' |
| coda.php:40 | wp_ajax | mee_lang_prova_fornitore_ajax | manage_options | check_ajax_referer 'mee_lang_coda' |
| editor.php:591 | admin_post | mee_lang_editor_azione | manage_options | check_admin_referer 'mee_lang_editor' |
| pannello.php:49 | admin_post | mee_lang_salva_lingue | manage_options | check_admin_referer 'mee_lang_salva_lingue' |
| pannello.php:50 | admin_post | mee_lang_salva_impostazioni | manage_options | check_admin_referer 'mee_lang_salva_impostazioni' |
| pannello.php:51 | admin_post | mee_lang_traduci_azione | manage_options | check_admin_referer 'mee_lang_traduci' |
| pannello.php:56 | admin_post | mee_lang_traduci_copia_azione | manage_options | check_admin_referer 'mee_lang_traduci_copia' |
| pannello.php:57 | admin_post | mee_lang_aggiorna_azione | manage_options | check_admin_referer 'mee_lang_aggiorna' |
| pannello.php:58 | admin_post | mee_lang_rifai_azione | manage_options | check_admin_referer 'mee_lang_rifai' |
| pannello.php:63 | admin_post | mee_lang_salva_seo_azione | manage_options | check_admin_referer 'mee_lang_salva_seo' |
| pannello.php:64 | admin_post | mee_lang_salva_alt_azione | manage_options | check_admin_referer 'mee_lang_salva_alt' |
| pannello.php:70 | admin_post | mee_lang_import_avvia_azione | manage_options | check_admin_referer 'mee_lang_import_avvia' |
| pannello.php:71 | admin_post | mee_lang_import_ferma_azione | manage_options | check_admin_referer 'mee_lang_import_ferma' |
| pannello.php:72 | admin_post | mee_lang_import_annulla_azione | manage_options | check_admin_referer 'mee_lang_import_annulla' |
| pannello.php:73 | wp_ajax | mee_lang_import_pezzo_ajax | manage_options | check_ajax_referer 'mee_lang_import' |
| pannello.php:74 | wp_ajax | mee_lang_import_prova_ajax | manage_options | check_ajax_referer 'mee_lang_import' |
| woocommerce-negozio.php:1115 | admin_post | mee_lang_woo_salva_negozio | manage_options | check_admin_referer 'mee_lang_woo_negozio' |

Esempio, `includes/editor.php:305-309`:

```php
function mee_lang_editor_azione() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Non hai i permessi per fare questa modifica.', 'mee-lang' ), 403 );
	}
	check_admin_referer( 'mee_lang_editor' );
```

Nessun gestore e' registrato con `wp_ajax_nopriv_`: grep, 0 occorrenze. Quindi nessun visitatore anonimo puo' raggiungerli.

REST: `register_rest_route` non compare nel codice (0 occorrenze). `permission_callback` quindi non serve.

## 3. Chiamate verso l'esterno (lista completa)

Tutte passano da `mee_lang_chiama()` (`includes/traduttore.php:556-575`), che usa solo `wp_remote_post` con timeout 30 secondi. Nessun `wp_remote_get`, nessun `curl`, nessun `file_get_contents`, nessun `fsockopen` nel codice. Ogni richiesta porta lo user-agent `mee-lang/1.0; <home_url>` (`traduttore.php:536`).

| Fornitore | Indirizzo (riga) | Chiave dove sta | Cosa invia |
|---|---|---|---|
| Groq, OpenRouter, OpenAI | `traduttore.php:68`, `75`, `82` | intestazione `authorization: Bearer` (riga 657) | prompt di sistema (lingue, glossario, contesto) e il testo da tradurre (righe 668-683). OpenRouter riceve anche `HTTP-Referer` = home del sito e `X-Title` (righe 661-662) |
| Ollama (locale) | `traduttore.php:89` = `127.0.0.1:11434` | nessuna | testo da tradurre; resta sulla macchina |
| DeepL | `traduttore.php:96` | intestazione `authorization: DeepL-Auth-Key` (riga 818) | testo, lingua di arrivo e di partenza (righe 807-810) |
| Google Translate | `traduttore.php:103` | **nell'URL**, parametro `key` (riga 851) | testo, lingua (righe 854-858) |
| Prova della chiave | `traduttore.php:1127` (`mee_lang_prova_fornitore`), chiamata da `coda.php:100` | come sopra | una frase di prova |

Quando parte una richiesta (solo da azioni dell'amministratore):

- pulsante "Traduci" e "Traduci ora": `pannello.php:2835` e seguenti;
- la coda: `coda.php:70` (`mee_lang_coda_fa_un_pezzo`), avviata dalla scheda con `assets/js/pannello.js:182-260`. Vedi 4.6;
- prova della chiave: `coda.php:100`, su clic;
- termini di WooCommerce: `woocommerce.php:514`, dentro `mee_lang_crea_traduzione`, quindi sempre su un'azione dell'amministratore.

Verificato con grep che non ci sono agganci automatici a `save_post`, `publish_post`, `transition_post_status`, `wp_insert_post` (solo in `relazioni.php` e `woocommerce.php`, dentro le azioni sopra), `wp_schedule_event`, `wp_cron`, `init`, `template_redirect` o `wp_footer` che chiamino un fornitore. Il frontend non chiama nessun servizio esterno.

Script e stili: nessun asset remoto. `wp_enqueue_style` e `wp_enqueue_script` puntano solo a file locali tramite `mee_lang_url_asset()` (`includes/pannello.php:439-452`, `includes/selettore.php:419`). Gli `https://` nel codice sono solo i sei indirizzi sopra e `https://schema.org` in `includes/json-ld.php:155`, che e' un dato del JSON-LD e non una richiesta.

La chiave non esce mai dal server verso il browser: `pannello.php:1959`, `1964` stampano il campo password con `value=""`. Gli errori (`mee_lang_errore_di_rete`, `traduttore.php:465-520`) dicono "la chiave e' stata rifiutata" senza riportare la chiave. Nessun `error_log` o `echo` della chiave: grep, 0 occorrenze fuori dalle funzioni citate.

## 4. Problemi trovati

### 4.1 Medio: readme senza sezione "External services"

Intestazioni di `readme.txt`: righe 13, 19, 29, 41, 50, 64, 78, 88, 110. Non c'e' nessuna sezione `== External services ==`.

Il testo alle righe 15 e 31 dice:

> No third-party server in the middle: the pages, the translations and the API key stay with you.
> The API key is yours and stays yours: it never passes through our servers.

E' vero per i server di mee-lang, che non esistono come intermediari. Ma il plugin invia testo del sito a Groq, OpenRouter, OpenAI, DeepL o Google quando l'amministratore li sceglie. wordpress.org chiede di elencare ogni servizio esterno con cosa viene inviato e i link a termini e privacy del fornitore.

Correzione: aggiungere la sezione `== External services ==` con i cinque fornitori, il dato inviato per ciascuno e i link ai loro termini e alla privacy.

### 4.2 Medio: file di sviluppo tracciati nel repository

Tracciati da git:

- `.aider.chat.history.md`: 14.977 righe di storia di chat;
- `.aider.tags.cache.v4/cache.db` e tre file `.val`.

Nessun `.distignore` e nessuno script di build tracciato. Se lo zip per wordpress.org viene fatto dal repository, questi file e la cartella `tests/` (26 file) finiscono dentro il pacchetto.

Controllo chiavi nella storia di chat e in tutti i 161 file tracciati: nessun pattern di chiave (`AIza`, `gsk_`, `sk-or-`, `sk-` di 30+ caratteri, `sk_live_`, `sk_test_`, chiavi private PEM, `MECL-`, `MTBL-`). Il risultato e' pulito: 0 match.

Correzione: `git rm --cached` su `.aider*` e aggiungere `.distignore` con `tests/`, `.aider*`, `design/`.

### 4.3 Basso: chiave Google nell'URL

`includes/traduttore.php:851`:

```php
$indirizzo = add_query_arg( 'key', rawurlencode( $chiave ), (string) $dati['indirizzo'] );
```

La chiave finisce nell'indirizzo della richiesta. Oggi non compare nei messaggi d'errore, perche' `mee_lang_errore_di_rete` non riporta l'URL. Ma un URL con la chiave finisce nei log di un proxy o di un debugger HTTP del sito.

In piu', `rawurlencode` seguito da `add_query_arg` codifica due volte. Con le chiavi attuali (alfanumeriche) non cambia nulla.

Correzione proposta: mandare la chiave nell'intestazione `X-Goog-Api-Key` e togliere `rawurlencode`. Prima di cambiare, verificare sulla documentazione Google che l'intestazione sia accettata per questa API. Non l'ho verificato in questo giro.

### 4.4 Basso: chiave API in opzione con autoload

`includes/pannello.php:2808`:

```php
update_option( 'mee_lang_chiave_api', $chiave );
```

Senza il terzo argomento, una nuova opzione va con autoload `yes`: la chiave viene caricata a ogni pagina del sito, anche nel frontend, dove non serve. Non e' una falla di esposizione (le opzioni non si stampano), ma e' un costo e una superficie in piu'.

Correzione: creare l'opzione con `add_option( 'mee_lang_chiave_api', $chiave, '', 'no' )`. Attenzione: `update_option` non cambia l'autoload di un'opzione che esiste gia', quindi per le installazioni attuali serve una migrazione (cancellare e ricreare l'opzione con autoload `no`). Da provare prima in una copia.

### 4.5 Informativa: wp_remote_post e non wp_safe_remote_post

`includes/traduttore.php:559` usa `wp_remote_post`. La revisione di mee-table del 27/8/2026 (`RIASSUNTO-28-08-2026.md`, riga 19) ha ricevuto il rilievo "metodo HTTP arbitrario" e la risposta e' stata `wp_safe_remote_request`. Per mee-lang il rischio e' minore: l'indirizzo non viene dall'utente ma da una lista fissa (`traduttore.php:68-103`), quindi non c'e' SSRF. Attenzione pero': `wp_safe_remote_post` blocca gli indirizzi locali, e Ollama usa `127.0.0.1:11434` (`traduttore.php:89`). Passare a `wp_safe_remote_post` romperebbe il fornitore locale, quindi va deciso e provato su una copia prima.

### 4.6 Informativa: coda automatica durante la scheda aperta

`assets/js/pannello.js:182` (`preparaCoda`), chiamata da `prepara()` (riga 406). Quando la scheda e' aperta, il JavaScript chiama `mee_lang_coda_pezzo` ogni due secondi (righe 233, 247, 259). Il lavoro resta nell'opzione `mee_lang_coda` e riprende al ritorno sulla pagina.

Il consenso c'e': serve un clic su "Traduci ora" e un fornitore scelto. Senza fornitore non parte niente (`mee_lang_fornitore_pronto`, `traduttore.php:190`). Non e' un difetto, ma va detto nel readme (vedi 4.1). Il limite per pezzo e' 20 frasi (`coda.php:66-69`).

### 4.7 Informativa: `maybe_unserialize` su dati del database

`includes/lettori-polylang.php:196`, `includes/relazioni.php:254`, `includes/woocommerce.php:377`. Non c'e' nessun `unserialize()` diretto. Il rischio di object injection esiste solo se un attaccante scrive nel database, cioe' fuori dal perimetro del plugin. Lo segnalo al reviewer per trasparenza.

## 5. Controlli passati senza problemi

- **SQL.** Tutte le query con `$wpdb` usano `prepare()` o un nome di tabella che viene da `$wpdb->prefix`. Le interpolazioni riguardano solo nomi di tabella fissi: `includes/lettori-wpml.php:154`, `180`, `366`, `392`, `435`, `695`, `740`, `773`; `includes/lettori-translatepress.php:152`, `160`, `217`; `includes/memoria.php:409`. La condizione WHERE in `lettori-wpml.php:720-722` e' una stringa costante. `uninstall.php:69-72` e `97-100` usano `prepare()` e `esc_like()`.
- **Codice dinamico.** `eval`, `assert`, `create_function`, `preg_replace` con `/e`, `include` con variabile: 0 occorrenze. `require_once` con percorso in variabile: 3 occorrenze, tutte con percorso costruito da costanti (`includes/memoria.php:87-93` con `ABSPATH`; `mee-lang.php:28-38` con `MEE_LANG_PLUGIN_DIR` e nome file scritto a mano; `uninstall.php:44-47` con `__DIR__`). La funzione `mee_lang_carica()` viene chiamata solo con nomi di file letterali (30 chiamate in `mee-lang.php`).
- **Prefissi.** Tutte le funzioni PHP hanno il prefisso `mee_lang_`. Opzioni, hook, handle (`mee-lang-*`), oggetto JS (`meeLangPannello`), costanti (`MEE_LANG_*`), classi CSS (`mee-lang-*`) hanno il prefisso. Nessuna funzione o classe globale senza prefisso. Il JavaScript e' dentro una funzione immediata con `'use strict'` (`assets/js/pannello.js:23`, `assets/js/contesto.js:22`). Le uniche variabili globali lette sono di altri plugin (`$q_config`, `$wpdb`), solo in lettura.
- **Reindirizzamenti.** `includes/pannello.php:2719-2720` costruisce l'indirizzo con `admin_url()` e `add_query_arg`, poi `wp_safe_redirect`. `includes/editor.php:341-345` e `woocommerce-negozio.php:895-902` fanno lo stesso. Nessun reindirizzamento a un indirizzo ricevuto dall'utente.
- **Upload e file.** Nessun gestore di upload nel codice.

## 6. Cosa non e' stato verificato

- Il comportamento dei fornitori esterni (per esempio se Google accetta l'intestazione `X-Goog-Api-Key`): non l'ho provato, va letto nella loro documentazione.
- La resa in browser e il comportamento con un utente non amministratore: solo lettura del sorgente, non prove dal vivo.
- L'esito dei controlli automatici del progetto (`tests/`, Plugin Check): non eseguiti, perche' questa revisione e' di sola lettura.
