# Compito scrittore A, quarto giro — i segmenti e la memoria delle traduzioni

Sei lo **scrittore A** di **mee-lang** (plugin WordPress che sostituisce WPML) in
`/Users/test/Sviluppo_Locale`. Regole di casa in `AGENTS.md` e `CLAUDE.md`.

I primi tre giri sono andati bene: `relazioni.php` (670 righe), `seo.php` (774),
`lingua-corrente.php`, `hreflang-gancio.php`, tutte le prove verdi. Questo giro
costruisce **il pezzo che manda il testo a un traduttore e si ricorda cosa ha
gia' tradotto**: la segmentazione e la memoria. Il fornitore vero (Groq, DeepL,
OpenAI, Ollama) lo scrive lo scrittore B in parallelo: tu prepari la strada.

## Perimetro (scrivi SOLO questi file)
1. `mee-lang/includes/segmenti.php` — **nuovo**
2. `mee-lang/includes/memoria.php` — **nuovo**
3. `mee-lang/tests/segmenti.test.php` — **nuovo**
4. `mee-lang/tests/memoria.test.php` — **nuovo**
5. `mee-lang/includes/relazioni.php` — **modifica chirurgica**, solo il punto 6.

Non toccare: `pannello.php`, CSS, JS (li sta cambiando B), `seo.php`,
`traduttore.php` e `coda.php` (li sta scrivendo B adesso), `lingue.php`,
`hreflang.php`, `lingua-corrente.php`, `hreflang-gancio.php`, `mee-lang.php`,
`uninstall.php`, gli altri test.

## Il modello da capire prima di scrivere (deciso, non si discute)

**La verita' e' il `post_content` della copia tradotta**, non la memoria. La
memoria e' una **cache**: serve a non ripagare due volte la stessa frase e a
ricordare cosa ha corretto l'utente a mano. Se la memoria sparisce, non si
perde nessuna traduzione: si perde solo il risparmio.

Ma la memoria tiene **due cose che il `post_content` non contiene**:
1. **l'ultima traduzione nota della macchina** — serve a capire se l'utente ha
   corretto a mano (se il testo nella copia e' diverso da quello che la macchina
   aveva scritto, allora l'utente l'ha toccato);
2. **il flag `a_mano`** — la promessa che quella frase non verra' mai piu'
   sovrascritta da nessuna API.

Questi due dati si salvano **due volte**: nella tabella **e** come post meta
sulla copia (`mee_lang_bloccate`). Cosi' se il cliente disinstalla e reinstalla,
il blocco non si perde.

## 1. `segmenti.php` — spezzare il testo senza rompere niente

Il problema: dentro `post_content` c'e' **codice** (commenti del block editor,
shortcode, HTML) e **testo**. Al traduttore va solo il testo; il codice deve
tornare **identico** al suo posto.

### Le funzioni (firme FISSE)

- `mee_lang_segmenta( $contenuto )` → `array` di segmenti, ognuno:
  `array( 'tipo' => 'testo'|'codice', 'valore' => string )`.
  L'unione dei `valore` nell'ordine, concatenata, deve dare **esattamente** la
  stringa di partenza. Questa si chiama **round-trip** ed e' la prova n.1: senza
  quella, il plugin distrugge le pagine dei clienti.

- `mee_lang_segmenti_da_tradurre( $contenuto )` → `array` di
  `array( 'indice' => int, 'testo' => string )`: solo i segmenti `testo` che
  vale la pena tradurre. Si **scartano** (e devono essere scartati):
  - i segmenti vuoti o di soli spazi;
  - quelli senza nemmeno una lettera (`123`, `€ 12,50`, `2026-10-08`);
  - quelli **troppo corti e senza lettere accentate ne' spazi**: meno di 2
    caratteri.
  Non si scarta niente altro: un titolo di un carattere e' raro, un paragrafo
  lungo no.

- `mee_lang_rimonta( $contenuto, $traduzioni )` → stringa.
  `$traduzioni` e' `array( indice => nuovo testo )`. Gli indici non presenti
  restano **come l'originale** (mai un buco, mai una stringa vuota al posto di
  un paragrafo). Se un indice non esiste, si ignora senza avvisi.

- `mee_lang_protegge( $testo )` → `array( 'testo' => string, 'posti' => array )`.
  Dentro un segmento di testo possono esserci cose da **non tradurre**: indirizzi
  (`href="..."`, `src="..."`, `srcset`), `id`/`class`/`data-*`, i segnaposto
  degli shortcode interni, e le **entita' HTML** (`&nbsp;`, `&amp;`, `&#8217;`).
  Ognuna viene sostituita con un segnaposto `{{MEE1}}`, `{{MEE2}}`, ... e
  rimessa al suo posto da `mee_lang_ripristina()`.
  **Il traduttore non deve mai vedere un indirizzo**: se lo vede, lo traduce, e
  il link si rompe.

- `mee_lang_ripristina( $testo, $posti )` → stringa. Rimette i valori veri al
  posto dei segnaposto. Se un segnaposto e' **sparito** dalla risposta del
  traduttore (succede: i modelli li mangiano), si **scarta la traduzione di quel
  segmento** e si tiene l'originale: meglio una frase in italiano che un link
  rotto. Questa scelta va scritta nel commento.

- `mee_lang_segnaposto_ok( $testo, $posti )` → `true`/`false`: tutti i
  segnaposto attesi sono presenti **esattamente una volta** ciascuno. Serve al
  punto sopra e a B per decidere se riprovare o arrendersi.

### Cosa proteggere per forza (elenco chiuso)
- commenti del block editor: `<!-- wp:paragraph -->`, `<!-- /wp:paragraph -->`,
  `<!-- wp:image {"id":12} -->`;
- shortcode: `[mee-cooking]`, `[gallery ids="1,2"]`, `[[testo]]`;
- HTML: tutti i tag e **tutti gli attributi**;
- dentro il testo: indirizzi, entita' HTML, `{{...}}` che ci fossero gia';
- numeri con decimali, date `2026-10-08`, prezzi `€ 12,50`, percentuali `15%`.

**NON serve** una libreria HTML esterna: un segmentatore nostro, in PHP puro,
scritto con `preg_split`/`preg_match_all` e **provato**. La libreria
`Masterminds/html5-php` servira' **solo** per Elementor, che e' un caso a parte
e **non e' in questo giro**.

## 2. `memoria.php` — la cache che non ripaga due volte

### La tabella (creata con `dbDelta`, mai SQL a mano nel codice)

Nome: `{$wpdb->prefix}mee_lang_stringhe` (attenzione: `$wpdb->prefix`, non
`wp_` scritto a mano). Colonne:

| colonna | tipo | a cosa serve |
|---|---|---|
| `id` | bigint unsigned auto_increment | chiave |
| `impronta` | char(32) | `md5( originale | da | a )` — **indice unico** |
| `lingua_da` | varchar(12) | codice lingua di partenza |
| `lingua_a` | varchar(12) | codice lingua di arrivo |
| `originale` | longtext | il testo di partenza |
| `tradotto` | longtext | l'ultima traduzione **della macchina** |
| `a_mano` | tinyint(1) | 1 = l'utente l'ha scritto o corretto lui |
| `aggiornata` | datetime | quando |

Indice unico su `impronta`. **Charset e collation si prendono da
`$wpdb->get_charset_collate()`**, mai scritti a mano.

La tabella si crea in `mee_lang_attiva()` — che sta in `attivazione.php`, **non
nel tuo perimetro**: percio' esponi in `memoria.php` una funzione
`mee_lang_memoria_crea_tabella()` e **dillo nel resoconto**: il lead la chiamera'
da `attivazione.php`.

### Le funzioni (firme FISSE)

- `mee_lang_memoria_crea_tabella()` → usa `dbDelta` (si carica con
  `require_once ABSPATH . 'wp-admin/includes/upgrade.php'`). Idempotente: si puo'
  chiamare cento volte.
- `mee_lang_impronta_testo( $originale, $da, $a )` → `md5( $originale . '|' . $da . '|' . $a )`.
  **Attenzione**: prima di calcolarla si normalizzano gli spazi
  (`preg_replace('/\s+/u', ' ', trim($originale))`), cosi' un doppio spazio non
  fa ripagare la frase.
- `mee_lang_memoria_cerca( $originale, $da, $a )` → `array( 'tradotto' => string,
  'a_mano' => bool )` oppure `false` se non c'e'. **Una query sola** (preparata).
- `mee_lang_memoria_salva( $originale, $da, $a, $tradotto, $a_mano = false )` →
  `true`/`false`. Inserisce o aggiorna sulla chiave `impronta`.
  **REGOLA DURA**: se la riga esiste ed e' `a_mano = 1`, **non si sovrascrive
  mai** — torna `false` e non tocca niente. Questa e' la promessa fatta
  all'utente e deve stare nel commento a chiare lettere.
- `mee_lang_memoria_salva_a_mano( $originale, $da, $a, $tradotto )` → come sopra
  ma con `a_mano = 1`. **Forza** il salvataggio anche se c'era gia' un `a_mano`.
- `mee_lang_memoria_dimentica( $originale, $da, $a )` → cancella la riga. Serve
  al pannello per "rifai con la macchina".
- `mee_lang_memoria_quante()` → numero di righe (per il pannello).

### I blocchi (`a_mano`) sulla copia

- `mee_lang_blocchi_leggi( $copia_id )` → `array( impronta => testo_bloccato )`
  dal post meta `mee_lang_bloccate`.
- `mee_lang_blocco_segna( $copia_id, $impronta, $testo )` → aggiunge o
  aggiorna; torna `true`/`false`.
- `mee_lang_blocco_togli( $copia_id, $impronta )` → toglie.
- `mee_lang_blocco_c_e( $copia_id, $impronta )` → `true`/`false`.

### Il riconoscimento delle correzioni a mano

- `mee_lang_segnare_correzioni( $copia_id, $originale, $lingua_da, $lingua_a,
  $tradotto_adesso )` → confronta `$tradotto_adesso` con quello che la memoria
  aveva come **ultima traduzione macchina** per ogni impronta; dove e' diverso,
  l'utente ha corretto: si chiama `mee_lang_memoria_salva_a_mano()` e
  `mee_lang_blocco_segna()`.
  Questa funzione si chiamera' dopo che l'utente ha salvato la copia dal
  pannello. Firme fisse: il pannello la chiamera' cosi'.

## 3. `relazioni.php` — la modifica chirurgica (punto 5)

`mee_lang_rifai_copia()` (riga ~465) oggi **riscrive tutto** titolo e contenuto
dalla base. Va modificata in **un punto solo**: quando riscrive il contenuto,
deve **rispettare i blocchi** — le frasi che hanno `a_mano` non si buttano via,
si rimettono dentro il testo nuovo al posto della frase corrispondente della
base. Se un blocco non trova piu' il suo posto (l'originale e' cambiato troppo),
si **butta solo quel blocco** e si scrive nel commento che e' voluto.
Se questo ti sembra troppo rischioso da fare in una modifica chirurgica, **dillo
nel resoconto e lascia `mee_lang_rifai_copia()` come sta** (con un commento che
avvisa che i blocchi non sono rispettati): meglio dichiararlo che romperla.

## Regole dure
- Funzioni procedurali, prefisso `mee_lang_`, commenti in italiano, niente classi.
- Niente `suppress_filters`, niente chiamate di rete (quelle sono di B), niente
  `eval`.
- Ogni query con `$wpdb->prepare()`. Ogni nome di tabella da `$wpdb->prefix`.
- Ogni valore che finisce in HTML passa da `esc_html`/`esc_attr`/`esc_url`.
- `mb_*` per le stringhe (i clienti hanno l'arabo e il cinese): mai `strlen` su
  testo multibyte.
- **Mai distruggere un dato del cliente**: in caso di dubbio si tiene
  l'originale.

## Prove (`tests/segmenti.test.php`, `tests/memoria.test.php`)

Stesso stile degli altri (`ok( $cond, 'descrizione' )`, contatore, uscita 0/1).
WordPress finto scritto a mano (guarda `tests/lingue.test.php` come modello);
per `memoria.php` serve un finto di `$wpdb` che risponda a `prepare`,
`get_row`, `insert`, `update`, `delete`, `get_var` — **scrivilo tu**, non
caricare WordPress.

### Segmenti (minimo 14 prove)
1. **Round-trip**: su un contenuto vero con block editor, shortcode, HTML,
   link e entita', `mee_lang_rimonta($c, [])` deve dare la stringa identica.
   Provalo su **almeno tre** contenuti diversi (paragrafo semplice, pagina con
   block editor e immagine, pagina con shortcode e link).
2. Un contenuto vuoto non esplode: `segmenta('')` torna array vuoto o un solo
   segmento vuoto, e il round-trip regge.
3. Un contenuto con **solo** codice (`<!-- wp:paragraph -->`) non ha niente da
   tradurre: `segmenti_da_tradurre()` torna array vuoto.
4. Un contenuto di soli numeri e prezzi (`123`, `€ 12,50`, `15%`, `2026-10-08`)
   non ha niente da tradurre.
5. `mee_lang_protegge()` su un testo con `href="https://x.it"` e `&nbsp;`:
   il testo che esce **non contiene** l'indirizzo, e `ripristina()` lo rimette
   identico.
6. Se il traduttore **mangia un segnaposto**, `segnaposto_ok()` e' `false` e
   `mee_lang_ripristina()` (o chi la chiama) lascia l'originale: prova che il
   link non si rompe.
7. Un segnaposto duplicato (`{{MEE1}}` due volte) e' `false`.
8. `mee_lang_rimonta()` con un indice sbagliato non muore e non cambia niente.
9. `mee_lang_rimonta()` con un indice giusto **cambia solo quel segmento**.
10. Round-trip con caratteri multibyte (arabo, cinese, emoji) e con apostrofi
    tipografici `&#8217;`.
11. Un segnaposto `{{MEE1}}` **gia' presente** nel testo dell'utente non viene
    scambiato per un nostro (i numeri nostri partono da un valore che non
    collide: usalo e provalo).
12. Testo con un solo carattere: si scarta.
13. Testo con una lettera sola accentata (`À`): **non** si scarta (e' testo).
14. Round-trip su un contenuto di 50 paragrafi: identico.

### Memoria (minimo 12 prove)
1. `mee_lang_impronta_testo()` e' stabile e cambia se cambia **una** lettera;
   non cambia se cambiano gli spazi in piu'.
2. Salvo e ricerco: torna il tradotto e `a_mano = false`.
3. `mee_lang_memoria_salva()` su una riga `a_mano = 1` **non sovrascrive** e
   torna `false` (la prova piu' importante di tutte).
4. `mee_lang_memoria_salva_a_mano()` invece **si'**, e da quel momento la riga
   e' bloccata.
5. `mee_lang_memoria_cerca()` su qualcosa che non c'e' torna `false` (non
   `null`, non array vuoto).
6. `mee_lang_memoria_dimentica()` cancella: dopo, la ricerca torna `false`.
7. I blocchi: segno, leggo, c'e', tolgo, non c'e' piu'.
8. `mee_lang_segnare_correzioni()` con un testo **diverso** da quello della
   macchina segna il blocco `a_mano`.
9. `mee_lang_segnare_correzioni()` con il testo **identico** a quello della
   macchina **non** segna niente.
10. La chiave `impronta` cambia fra `de` e `fr` per lo stesso testo (non si
    mescolano le lingue).
11. Con `$wpdb` che fallisce (`insert` torna `false`) la funzione torna `false`
    e **non muore**.
12. `mee_lang_memoria_quante()` legge un numero e torna `0` se la query fallisce.

**Una prova che non puo' fallire non vale niente.** Rompi apposta **tre** cose,
una per volta, verifica che la prova diventa ROSSA, rimetti a posto, e scrivi nel
resoconto quale prova e' diventata rossa:
(a) in `mee_lang_rimonta()` ignora l'indice e rimetti sempre l'originale
    (deve diventare rossa la prova 9);
(b) in `mee_lang_memoria_salva()` togli la guardia su `a_mano` (prova 3);
(c) in `mee_lang_protegge()` non proteggere gli indirizzi (prova 5).

## Consegna
`php -l` su tutti i file toccati, poi **tutte** le prove del plugin:
```
php tests/segmenti.test.php
php tests/memoria.test.php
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
tutte le prove; le tre modifiche che hanno fatto vedere il rosso; **cosa serve
che il lead chiami da `attivazione.php`**; e cosa NON hai potuto provare. Se
qualcosa non ti torna, **dillo invece di inventare**.