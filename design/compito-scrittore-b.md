# Compito scrittore B — pannello e vita del plugin mee-lang

Sei uno dei due scrittori di **mee-lang**, un plugin WordPress nuovo che deve
sostituire WPML. Lavori in `/Users/test/Sviluppo_Locale`. Regole di casa: leggi
`AGENTS.md` e `CLAUDE.md` nella radice prima di toccare qualsiasi cosa.

## L'utente che hai davanti (questo decide il design)
Il cliente tipo è un ristoratore o una PMI italiana. Spesso non è giovane, non
sa cosa sia un "hreflang" e non deve mai vedere una schermata di configurazione
con venti caselle. **La regola dell'interfaccia è: si capisce in dieci secondi
senza leggere niente.** Un pannello solo, tre schede, bottoni grandi, testo in
italiano semplice, niente gergo tecnico ("lingua", non "locale"; "traduci",
non "sincronizza il segmento").

## Cosa esiste già (NON toccarlo, chiamalo)
- `mee-lang/mee-lang.php` — bootstrap. **Lo gestisce il lead, non lo tocchi.**
- `mee-lang/includes/hreflang.php` — `mee_lang_hreflang_tags( $languages, $translations, $default_lang )`.
- `mee-lang/includes/lingue.php` — funzioni già scritte e con prove verdi:
  - `mee_lang_lingue_disponibili()` → array `codice => nome inglese` (33 lingue)
  - `mee_lang_lingua_del_sito()` → codice hreflang della lingua di WordPress
  - `mee_lang_locale_varianti()`, `mee_lang_lingue_base()` → codice => locale WP (`de` => `de_DE`)
  - `mee_lang_lingue_attive()` → array di codici, la lingua del sito **sempre prima**
  - `mee_lang_nome_nativo( $codice )` → `de` => `Deutsch`
  **Chiamale, non riscriverle e non duplicarne la logica.**
- `mee-lang/includes/relazioni.php`, `lingua-corrente.php`, `hreflang-gancio.php` — li sta scrivendo lo scrittore A **in questo momento**. Non li toccare. Quando ti servono, chiama `mee_lang_lingue_attive()`, `mee_lang_nome_nativo()`, `mee_lang_lingua_del_sito()` (queste sono già certe) e, se ti serve, `mee_lang_crea_traduzione( $post_id, $lingua )` e `mee_lang_gruppo( $post_id )` come le descrive il compito A. Se non esistono ancora, **non fermarti**: scrivi il tuo file assumendo quella firma, e dillo nel resoconto.
- `mee-lang/tests/hreflang.test.php`, `tests/lingue.test.php` — verdi, non romperle.

## Il pannello da guardare come modello (leggi, non copiare a mano)
`mee-table-fixed/admin/class-meetab-admin.php` (cerca i metodi `render_*` e le
`add_menu_page`) e `mee-table-fixed/admin/views/` — le sue pagine di
impostazioni sono il modello di stile: si usa l'aspetto nativo di WordPress
(`wrap`, `nav-tab-wrapper`, `form-table`, `button button-primary`), niente
librerie CSS esterne, niente build. Leggile per capire il tono, poi scrivi
mee-lang da zero con le classi native di WP.

## Perimetro (scrivi SOLO questi file — nessun altro li tocca)
1. `mee-lang/includes/pannello.php` — il pannello di amministrazione
2. `mee-lang/includes/attivazione.php` — attivazione, disattivazione, disinstallazione
3. `mee-lang/assets/css/pannello.css` — il foglio di stile del pannello
4. `mee-lang/assets/js/pannello.js` — il JavaScript del pannello
5. `mee-lang/tests/pannello.test.php` — prova della logica del pannello

Ogni file PHP in testa ha:
```php
<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
```
Funzioni procedurali, prefisso `mee_lang_`, commenti in italiano. Niente classi.

### 1. `includes/pannello.php` — tre schede, nient'altro
Voce di menu principale **"mee-lang"**, icona `dashicons-translation`, sotto
"Impostazioni". Una schermata con `nav-tab-wrapper` e tre schede:

**Scheda "Lingue"** (è la prima che si apre)
- In cima una riga spiegata semplice: *"La lingua del sito è Italiano. Aggiungi
  qui le lingue in cui vuoi tradurre il sito."*
- L'elenco delle lingue attive, ognuna con il suo nome nativo (`Deutsch`, non
  `German`), un'etichetta grigia "lingua del sito" sulla prima e il pulsante
  "Togli" sulle altre (la lingua del sito non si toglie).
- Sotto, un `<select>` con le lingue disponibili + un pulsante grande
  "Aggiungi lingua". Il select mostra solo le lingue non ancora attive.
- Il salvataggio passa da `admin_post` + `check_admin_referer()` + `current_user_can( 'manage_options' )`, e i dati si scrivono nell'option `mee_lang_lingue` (array di codici) **sanificati con `sanitize_key` e filtrati contro `mee_lang_lingue_disponibili()`** — una lingua inventata non entra mai.

**Scheda "Traduci"**
- Un `<select>` "Da che lingua" (default: la lingua del sito) e uno "A che lingua"
  (le lingue attive tranne la prima), un `<select>` "Cosa" (Pagine / Articoli /
  Prodotti se WooCommerce è attivo), e un pulsante grande **"Traduci ora"**.
- Sotto, l'elenco dei contenuti trovati con accanto, per ognuno, una spunta
  verde "già tradotto" o un pulsante "Traduci". Il pulsante per il momento
  **non chiama nessuna API**: esegue `mee_lang_crea_traduzione()` (crea la copia
  della pagina nella lingua scelta) e lo dice chiaramente:
  *"Copia creata. Ora puoi scrivere la traduzione a mano, oppure collegare un
  servizio di traduzione automatica."* La traduzione automatica arriverà dopo.
- Il conteggio in alto: *"3 pagine su 12 tradotte in Tedesco"*, con una barra.

**Scheda "Impostazioni"**
- Selettore del servizio di traduzione: "A mano (gratis, decidi tu)" / "Groq" /
  "OpenRouter" / "OpenAI" / "DeepL" — e un campo "La tua chiave API" con sotto
  scritto in piccolo: *"La chiave è tua e resta sul tuo sito. Non la vediamo e
  non la usiamo noi."*
- Casella "Lingua di questa chiave" e pulsante "Prova la chiave" (per ora
  risponde solo "Non ancora collegato", senza fare chiamate di rete).
- Un interruttore "Traduci anche il negozio WooCommerce" (visibile solo se
  WooCommerce è attivo).
- In fondo, in piccolo: versione del plugin e numero di lingue attive.

Regole dure del pannello:
- **Nessuna chiamata di rete** in questa fase.
- Ogni valore stampato passa da `esc_html`/`esc_attr`/`esc_url`.
- Ogni azione che scrive: nonce + `current_user_can( 'manage_options' )`.
- Nessun `suppress_filters` (errore del Plugin Check).
- Le stringhe visibili all'utente passano da `__( ..., 'mee-lang' )` con text
  domain `mee-lang`, **in italiano semplice**.
- Il pannello non deve fare query pesanti a ogni caricamento: l'elenco dei
  contenuti si legge solo quando serve (dentro il ramo della scheda "Traduci"),
  non a ogni apertura della pagina.

Funzioni da esporre:
- `mee_lang_menu()` — `add_options_page` (o `add_menu_page`) agganciata a `admin_menu`
- `mee_lang_pagina_pannello()` — smista sulla scheda e include le viste
- `mee_lang_salva_lingue()` — su `admin_post_mee_lang_salva_lingue`
- `mee_lang_aggiungi_lingua()` / `mee_lang_togli_lingua( $codice )` — logica pura, testabile senza WordPress
- `mee_lang_lingue_per_il_pannello()` — array di `array( 'codice', 'nome', 'e_base' )` pronto per il template

### 2. `includes/attivazione.php`
- `register_activation_hook` → scrive l'option `mee_lang_version` e, se
  `mee_lang_lingue` non esiste, la crea vuota. **Non** crea pagine, non chiama
  niente all'esterno.
- `register_deactivation_hook` → non cancella niente (lo dice la regola: un
  plugin disattivato non deve distruggere il sito).
- `uninstall.php` **non è nel tuo perimetro**, ma dentro `attivazione.php`
  esponi `mee_lang_cosa_si_cancella()` che torna l'elenco delle sole cose di
  mee-lang (option `mee_lang_lingue`, `mee_lang_version`, i transient
  `mee_lang_*`) e **dichiara in un commento** che i post tradotti e i loro meta
  NON si cancellano, perché sono contenuto del cliente.
- `mee_lang_versione_installata()` / `mee_lang_aggiorna_se_serve()` — se la
  versione salvata è diversa da `MEE_LANG_VERSION` (definita in `mee-lang.php`),
  aggiorna l'option. Nessuna migrazione distruttiva.

### 3. `assets/css/pannello.css`
Solo regole per mee-lang, prefisso `.mee-lang-`. Bottoni grandi (minimo 40px di
altezza), testo leggibile (minimo 15px), le etichette di stato come pillole
(`.mee-lang-pill-ok` verde, `.mee-lang-pill-manca` grigio). Nessun `!important`,
nessuna regola su classi di WordPress. Niente framework.

### 4. `assets/js/pannello.js`
Vanilla JS, nessuna dipendenza, nessuna build. Solo: conferma prima di togliere
una lingua, e il filtro di ricerca sull'elenco contenuti della scheda "Traduci".
Si aggancia con `wp_enqueue_script` dentro il ramo del pannello (mai su tutte le
pagine di amministrazione) e usa `wp_localize_script` per i messaggi da mostrare,
così restano traducibili.

### 5. `tests/pannello.test.php`
PHP puro con WordPress finto scritto a mano (guarda `tests/lingue.test.php` come
modello). Prova **solo la logica pura**, non l'HTML:
- `mee_lang_aggiungi_lingua()`: aggiunge; non aggiunge un doppione; non aggiunge
  la lingua del sito; **non aggiunge una lingua inventata (`xx`)**; non aggiunge
  una stringa sporca (`<script>`, `'en '` con spazi, `'EN'` maiuscolo → deve
  funzionare come `en`); non aggiunge una lingua quando l'elenco è già pieno.
- `mee_lang_togli_lingua()`: toglie una lingua presente; **non toglie mai la
  lingua del sito**; togliere una lingua che non c'è non cambia niente.
- `mee_lang_lingue_per_il_pannello()`: la prima riga è la lingua del sito con
  `e_base` a `true`; i nomi sono quelli nativi (`Deutsch`, non `German`).
- `mee_lang_cosa_si_cancella()`: contiene le option di mee-lang e **non contiene**
  nessuna chiave che riguardi i post o i loro meta.
Usa `ok( $cond, 'descrizione' )`, conta i rossi, esci `0` se verde e `1` se
c'è anche un solo rosso.

**Una prova che non può fallire non vale niente.** Prima di consegnare: rompi
apposta una funzione (per esempio togli il filtro contro `mee_lang_lingue_disponibili()`
in `mee_lang_aggiungi_lingua`), lancia la prova, verifica che diventa ROSSA, poi
rimetti a posto e verifica che torna VERDE. Nel resoconto scrivi che l'hai fatto
e con quale modifica.

## Consegna
`php -l` su ognuno dei file PHP scritti (incolla l'esito), poi
`php tests/pannello.test.php`, `php tests/lingue.test.php`,
`php tests/hreflang.test.php` (le ultime due devono restare VERDI).

Rispondi con: elenco dei file scritti, esito esatto delle prove, la modifica che
hai fatto per vedere il rosso, e cosa NON hai potuto provare (per esempio tutto
quello che richiede WordPress vero: menu, nonce, schermata). Se qualcosa nel
compito non ti torna o ti sembra sbagliato, **dillo invece di inventare**.