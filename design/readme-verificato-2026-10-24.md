# Verifica di readme.txt contro il codice (24/10/2026)

Scopo: ogni frase di `readme.txt` che afferma una funzione e' stata cercata nel codice.
`readme.txt` non e' stato modificato.

## Dove ho cercato

- File: tutti i file PHP tracciati in `includes/` (30 file), `mee-lang.php`, `uninstall.php`.
- Ricerche con grep su: `add_filter`, `add_action`, `apply_filters`, `wp_remote_post`,
  `curl_`, `eval(`, `class`, `error_log`, `var_dump`, `print_r`, `DROP TABLE`,
  `wp_delete_post`, `wp_trash_post`, `dbDelta`, `CREATE TABLE`, `mee_lang_fornitore`,
  `mee_lang_segnare_correzioni`, `mee_lang_blocco_segna`, `elementor`, `variation`.
- Non ho eseguito il plugin ne' i test. Lo stato "VERIFICATO" vuol dire: la funzione esiste
  e fa quello che dice la frase, letta nel sorgente. Non vuol dire "provato in WordPress".
- I riferimenti sono `file:riga` del sorgente attuale.

## Esito per frase

Legenda: OK = vero nel codice. PARZIALE = vero in parte, la frase dice di piu'.
FALSO = il codice dice il contrario. NON TROVATO = nel codice non c'e'.
NON CODICE = affermazione commerciale o di mercato, non verificabile dal sorgente.

| Riga | Frase del readme | Esito | Prova nel codice |
|---|---|---|---|
| 5 | Tested up to 7.1 | NON CODICE | Nessuna prova eseguita. |
| 7 | Stable tag 0.1.0 | OK | `mee-lang.php:5` (Version 0.1.0). |
| 15 | No third-party server in the middle | OK | Le chiamate partono dal sito verso il fornitore: `traduttore.php:559` (`wp_remote_post`). Nessun host `mee-table.com` nel codice (0 occorrenze). |
| 17 | copia la pagina, la collega all'originale, dice a Google la lingua | OK | `relazioni.php` (gruppi e copie), `hreflang.php:6-27`, `hreflang-gancio.php:31-51`. |
| 21 | hreflang su OGNI pagina, x-default sull'originale, solo lingue tradotte | PARZIALE | x-default: `hreflang.php:26`. Solo lingue con indirizzo: `hreflang.php:10-21`. MA solo su pagine singole: `lingua-corrente.php:127` (`is_singular()`, altrimenti 0). Serve almeno 2 lingue con indirizzo: `hreflang-gancio.php:47`. Archivi, blog e home senza pagina statica non ricevono hreflang. |
| 22 | Copie collegate: pagine WordPress vere | OK | Meta su post: `import.php:740,747,760`, `coda.php:312`. |
| 23 | WooCommerce: prodotti, categorie, carrello, cassa, account seguono la lingua | PARZIALE | Prodotti: `woocommerce.php:70`. Categorie `product_cat`: `woocommerce.php:81`. Carrello, cassa, account: `woocommerce-negozio.php:1106-1108` (filtro sull'ID pagina). Varianti (`product_variation`): `woocommerce.php:274`. Non provato in un negozio reale. |
| 24 | Lingue quante ne vuoi | FALSO | Tetto di 10 lingue di default: `pannello.php:170-171`, controllo a `pannello.php:196`. Il filtro `mee_lang_max_lingue` lo cambia, ma il readme non lo dice. |
| 25 | Tre metodi che convivono: a mano, provider, misto (una lingua a mano, un'altra automatica) | PARZIALE | A mano: `editor.php:316-345`. Provider: UNO solo per tutto il sito, opzione `mee_lang_fornitore` (`pannello.php:2798`, `traduttore.php:128`). Una lingua a mano e un'altra automatica NON e' possibile: il fornitore non e' per lingua. |
| 26 | Import da WPML e Polylang: le pagine tradotte si adottano, la sorgente non si cancella | OK | `import.php:740-760` scrive solo meta mee-lang. Nessun `wp_delete_post` / `wp_trash_post` in `import.php` ne' in `lettori-wpml.php`. Il readme sottovende: ci sono anche i lettori di TranslatePress, qTranslate-X e WPGlobus (`lettori-translatepress.php`, `lettori-qtranslatex.php`, `lettori-wpglobus.php`). |
| 27 | SEO per lingua: titolo, descrizione, alt dell'immagine, contatori | OK (parziale sul contatore) | Titolo e descrizione: `seo.php:773-782`. Alt immagine: `seo.php:784`, funzione a `seo.php:570`. Contatori (testi JS): `pannello.php:477-482`. |
| 31 | La chiave resta tua, non passa dai nostri server | OK | Nessuna chiamata a host nostri (vedi riga 15). |
| 33 | Provider pronti: Groq, OpenRouter, OpenAI, DeepL, Google, Ollama, "manual only" | OK (etichetta diversa) | Elenco: `traduttore.php:57-103`. Google: `traduci_google` a `traduttore.php:848`. Ollama: `traduttore.php:730`. Etichetta mostrata: "Solo a mano (nessuna traduzione automatica)" (`traduttore.php:58`), non "Manual only". |
| 33 | L'elenco e' filtrabile | OK | `traduttore.php:114` (`apply_filters( 'mee_lang_fornitori' )`). |
| 37 | Promessa 1: la cache si controlla per prima, nessuna richiesta di rete se c'e' | PARZIALE | La memoria c'e' prima del fornitore: `traduttore.php:979-984`. Ma il glossario gira per primo: `traduttore.php:971`. Nessuna richiesta di rete se la frase e' in memoria: OK. |
| 38 | Promessa 2: una traduzione scritta a mano non viene mai toccata, nemmeno con "rifai" | FALSO | "Rifai" riscrive titolo, testo ed estratto dalla base: `relazioni.php:582-586` (`mee_lang_rifai_copia`, bottone a `pannello.php:3004-3017`). L'unica eccezione sono le frasi "bloccate" (`relazioni.php:545-547`). Ma nessun codice di produzione le blocca: `mee_lang_segnare_correzioni` (`memoria.php:571`) e `mee_lang_blocco_segna` (`memoria.php:472`) non hanno chiamanti fuori dai test (`tests/memoria.test.php`, `tests/relazioni.test.php`). Quindi una traduzione a mano viene buttata via. Il docblock di `relazioni.php:538-540` lo dice gia'. |
| 39 | La chiave non si logga e non si stampa, nemmeno negli errori | PARZIALE | Nessun `error_log`, `var_dump`, `print_r` in `includes/`. Regola scritta in `traduttore.php:21` e `traduttore.php:459`. Non ho provato gli errori reali dei fornitori. |
| 45 | Gruppo: meta `mee_lang`, `mee_lang_base`, `mee_lang_gruppo` | OK | `import.php:740,747,760`, `coda.php:312`. |
| 46 | Memoria = una tabella cache, creata con dbDelta; se sparisce non si perde niente | OK (la seconda parte e' una deduzione) | Una sola `CREATE TABLE` in `memoria.php:105`, `dbDelta` a `memoria.php:119`. Il testo a mano sta nei post, quindi non dipende dalla cache. |
| 47 | Il front-end non aspetta rete: stringhe WooCommerce dalla memoria locale | PARZIALE | Dizionario fisso di stringhe WooCommerce: `woocommerce-negozio.php:200-230`. Chiamate a `mee_lang_traduci_testo` solo da `coda.php:657` e `woocommerce.php:514`. Non ho tracciato se `woocommerce.php:514` puo' girare sul front-end. |
| 48 | Funzioni con prefisso `mee_lang_`, niente classi, niente eval, niente curl a mano, solo `wp_remote_post` | OK | Nessuna `class` dichiarata, nessun `eval(`, nessun `curl_`. Unica chiamata HTTP: `traduttore.php:559`. |
| 54-60 | Funzioni pubbliche: `mee_lang_lingue_attive`, `_lingua_corrente`, `_url_lingua`, `_links_traduzioni`, `_traduci_testo`, `_nome_nativo`, `_nome_tradotto` | OK | `lingue.php:181`, `lingua-corrente.php:36`, `lingua-corrente.php:182`, `relazioni.php:694`, `traduttore.php:943` (dentro `function_exists`), `lingue.php:215`, `lingue.php:276`. |
| 58 | `mee_lang_traduci_testo` usa "cache, glossario e fornitore, in quest'ordine" | FALSO (ordine) | L'ordine nel codice e': glossario (`traduttore.php:971`), memoria (`:979`), fornitore (`:986`). Il docblock di `traduttore.php` dice la stessa cosa. |
| 62 | Filtri: `mee_lang_lingue_attive`, `_lingue_disponibili`, `_fornitori`, `_nomi_tradotti`, `_lingue_base`, `_locale_varianti` | OK | `lingue.php:205`, `lingue.php:78`, `traduttore.php:114`, `lingue.php:323`, `lingue.php:169`, `lingue.php:100`. |
| 66-74 | Tabella con WPML: "1 tabella, cache" | OK per mee-lang; WPML NON CODICE | Una tabella: `memoria.php:105`. I numeri di WPML (`icl_*`, prezzi) non sono nel nostro codice. |
| 76 | Non ancora su wordpress.org | NON CODICE | Stato di pubblicazione. |
| 82 | Pannello, scheda Lingue | OK | `pannello.php:300`. |
| 83 | Impostazioni: scegli il fornitore, incolla la chiave; "Manual only" | PARZIALE | Il fornitore: `pannello.php:2784-2798`. L'etichetta "Manual only" non esiste nell'interfaccia (vedi riga 33). |
| 84 | Pannello Traduci: il bottone crea le copie e prosegue da solo | PARZIALE | Coda: `coda.php` (scheda `pannello.php:301`). Non ho verificato il testo del bottone. |
| 86 | All'attivazione: nessuna pagina, nessun contenuto toccato, nessun server esterno, "due opzioni" e la tabella cache | PARZIALE | Nessuna pagina: `attivazione.php:53-59`. Scrive TRE opzioni, non due: `mee_lang_version` (`attivazione.php:54`), `mee_lang_lingue` (`:57`), `mee_lang_db_version` (`:94`). Tabella cache: `:91`. |
| 92 | Abbonamento: gratis fino a 2 lingue; 5 lingue 50 EUR; lingue illimitate 60 EUR | FALSO nel codice, NON CODICE per il prezzo | Nessun controllo di licenza, piano o abbonamento nel codice. Tetto unico di 10 lingue (`pannello.php:170-196`). Il limite di 2 lingue gratis non esiste. |
| 96 | Disinstallando restano le traduzioni | OK | `uninstall.php:9-18`: i post e i meta restano. Il cestino parte solo con `MEE_LANG_RIMUOVI_TUTTO` (`uninstall.php:87-90`). |
| 96 | "Viene rimossa solo la cache del plugin" | FALSO | `uninstall.php:36-43` cancella le opzioni (lingue, fornitore, CHIAVE API, glossario, ecc.; elenco completo in `attivazione.php:127-146`). `uninstall.php:67-78` cancella i transient. La tabella della cache NON viene eliminata: nel codice non c'e' nessun `DROP TABLE`. |
| 100 | Una traduzione scritta a mano non viene mai sovrascritta | FALSO | Stesso motivo della riga 38: `relazioni.php:582-586`. |
| 104 | WooCommerce non si paga a parte | NON CODICE | Il codice rileva WooCommerce (`pannello.php:903`), non lo vende. |
| 108 | Import: legge i gruppi esistenti, scrive solo i propri meta, la sorgente non si cancella | OK | `import.php:740-760`; nessuna cancellazione (vedi riga 26). |
| 112-114 | Changelog 0.1.0: motore hreflang, copie, pannello a sei schede, provider con chiave del cliente, WooCommerce, import WPML e Polylang | OK | Sei schede: `pannello.php:300-305`. Il resto: vedi righe sopra. |

## Errori da correggere nel readme (riassunto)

1. Riga 21 e 11: "hreflang su ogni pagina" e' falso. Solo pagine singole, `lingua-corrente.php:127`.
2. Riga 24 e 92: il limite di lingue e i prezzi per lingue non sono nel codice. Il tetto e' 10.
3. Riga 25: "una lingua a mano, un'altra automatica" non esiste. Il fornitore e' uno solo per sito.
4. Righe 38 e 100 (e promessa 2): "la traduzione a mano non si tocca mai" e' falso. "Rifai" la riscrive. Va corretto o va scritto il blocco delle frasi, che oggi nessuno chiama.
5. Riga 58: l'ordine e' glossario, memoria, fornitore.
6. Riga 86: sono tre opzioni, non due.
7. Riga 96: non si rimuove "solo la cache". Si rimuovono opzioni e chiave API, la tabella cache resta.
8. Riga 83: l'etichetta "Manual only" non esiste nell'interfaccia.
9. Riga 26: l'import legge anche TranslatePress, qTranslate-X e WPGlobus.

## Domande che mancano nelle FAQ

Presi da `design/DOLORI-DEGLI-UTENTI.md` (le lamentele reali di WordPress.org, Stack Exchange, Hacker News):

1. **Un aggiornamento di WordPress, del tema o del plugin cancella le mie traduzioni?**
   (Dolore 1, il piu' ripetuto.) Risposta utile: le copie sono pagine WordPress normali
   (`relazioni.php`, `uninstall.php:9-18`). Da provare prima di scriverla: un aggiornamento vero.
2. **Funziona con Elementor e con i page builder?** (Dolore 2.) Il codice copia il meta
   `_elementor_data` (`relazioni.php:180`). Non provato: va provato su un tema vero prima di scriverlo.
3. **Devo comprare crediti o parole per la traduzione automatica?** (Dolore 3.) Risposta
   dal codice: mee-lang non vende crediti. Il costo e' del fornitore scelto (`traduttore.php:114`).
   Questa e' la risposta che il readme deve dare chiaramente.
4. **Come sono fatti gli indirizzi delle lingue, e puo' nascere un ciclo di redirect?**
   (Dolore 4.) Le regole sono in `url.php:513-524`. Da provare su un sito reale.
5. **Vengono duplicati gli hreflang di Yoast o RankMath?** Il codice li riconosce e
   non stampa i suoi se ci sono gia' (`hreflang-gancio.php:106-133`).
6. **Posso importare da TranslatePress, qTranslate-X o WPGlobus?** Il codice ha i lettori
   (`lettori-translatepress.php`, `lettori-qtranslatex.php`, `lettori-wpglobus.php`).
7. **Quante lingue posso avere?** Oggi la risposta corretta e' "fino a 10" (`pannello.php:170`).
8. **Il mio contenuto o i dati dei clienti passano dai vostri server?** Risposta dal codice:
   no, le chiamate vanno dal sito al fornitore (`traduttore.php:559`). Va scritta esplicitamente
   (Dolore "Sicurezza": WPML ha avuto una RCE).
9. **Rallenta il sito dei visitatori?** Il front-end non chiama la rete per le stringhe
   WooCommerce (`woocommerce-negozio.php:200-230`). Da misurare prima di dirlo.

## Limiti di questa verifica

- Nessun test eseguito, nessun WordPress avviato, nessun fornitore chiamato.
- Le frasi marcate PARZIALE hanno una parte non provata: lo dice la colonna "Prova".
- Non ho letto in dettaglio `import.php` e `lettori-*.php` oltre i punti citati.
