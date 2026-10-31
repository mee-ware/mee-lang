# Prova import Weglot su WordPress (Playground)

- Repo: ml-prova-weglot
- Data: 31/10/2026
- Porta: 9472
- Node: v24.13.0 (`/usr/local/bin/node`)
- WordPress Playground, `--reset`, `--no-auto-mount`, `--define WPLANG it_IT`
- Plugin mee-lang montato in `/wordpress/wp-content/plugins/mee-lang`
- Weglot installato da wordpress.org (slug `weglot`), versione 6.4.3. Nessuna API key: impostata a mano l'option `weglot-translate` con lingua originale `it` e destinazione `en` secondo il formato v2 di Weglot (`original_language`, `language_from`, `languages`/`destination_language` con `language_to`).
- mee-lang attivo, lingue archiviate `['en']` (base `it`).
- Pagine create: ID 4 `uno` (publish, "Ciao Uno"/"Corpo uno"), ID 5 `due` (publish), ID 6 `tre` (draft).
- Nessun file in `includes/` o `assets/` modificato.

## Formato del CSV caricato

`tests/_tmp-weglot/it_en.csv` (delimitatore `;`, intestazione `word_from;word_to;quality;type;url`), formato letto da `mee_lang_wg2_parse_csv` (`includes/lettori-weglot.php`):
```
word_from;word_to;quality;type;url
Ciao Uno;Hello One;100;text;/uno/
Corpo uno;Body one;100;text;/uno/
Ciao Due;Hello Two;100;text;/due/
Corpo due;Body two;100;text;/due/
Ciao Tre;Hello Three;100;text;/tre/
Corpo tre;Body three;100;text;/tre/
```

## Caricamento reale tramite il form

- Login `admin`/`password` su `/wp-login.php` con cookie jar: HTTP 302.
- Apertura `/wp-admin/admin.php?page=mee-lang&scheda=importa`: form con action `mee_lang_weglot_carica`, `_wpnonce` estratto (`0720de154d`).
- POST multipart a `/wp-admin/admin-post.php` (`action`, `_wpnonce`, `mee_lang_weglot_file[]=@it_en.csv`): HTTP 302 (redirect al pannello).
- Stato dopo caricamento: il magazzino contiene 6 righe (verificato via `mee_lang_wg2_leggi_righe`). La pagina di importo riporta le righe caricate.

## Import eseguito

- `mee_lang_import_avvia('weglot', 25)` -> lavoro `imp_6ae64402478882.30246150`, fase `stringhe`, 6 stringhe.
- `mee_lang_import_un_pezzo($id, 25)` ripetuto fino a stato != `in_corso`.

Risultato finale del lavoro:
- `stato`: `finito`
- `fase`: `fine`
- `stringhe`: 6
- `stringhe_da`: 6
- `stringhe_salvate`: 6
- `stringhe_saltate`: 0
- `copie_fatte`: 3
- `copie_da`: 9
- `adottati`: 0
- `falliti`: 0
- copie create: ID 7 `uno-en` (publish, titolo "Hello One"), ID 9 `due-en` (publish, "Hello Two"), ID 11 `tre-en` (draft, "Hello Three").

Magazzino traduzioni: 6 righe, coppie `Ciao Uno/Hello One`, `Corpo uno/Body one`, `Ciao Due/Hello Two`, `Corpo due/Body two`, `Ciao Tre/Hello Three`, `Corpo tre/Body three`.

## Check richiesti

1. Caricamento form e conteggio righe: OK. POST risponde HTTP 302 e il magazzino conta 6 righe dopo il caricamento (`mee_lang_wg2_leggi_righe()`).
2. `/en/uno/` -> HTTP 200, titolo "Hello One – Prova Weglot", testo "Hello One" presente. `/en/due/` -> HTTP 200, "Hello Two" presente. (curl con cookie jar admin, titoli verificati.)
3. Copia della bozza `tre`: ID 11 `tre-en`, `post_status` = `draft`, titolo "Hello Three". OK.
4. Weglot disattivato dopo l'import: OK. `is_plugin_active('weglot/weglot.php')` = false.
5. `mee_lang_import_annulla($id)`: `toccati=6`, `puliti=6`; Weglot riattivato (`is_plugin_active` = true); le copie inglesi ID 7, 9, 11 non sono piu' raggiungibili (HTTP 404, trashed).

## Note

- Un primo lavoro `imp_6ae64401c19a83.03970303` e' stato avviato dal runner per errore e non portato a termine; non ha creato copie ne' modificato dati. Il lavoro effettivamente eseguito e annullato e' `imp_6ae64402478882.30246150`.
- Nessun difetto rilevato nel flusso Weglot: import e annulla funzionano; le copie nascono con lo stato dell'originale (bozza resta bozza).