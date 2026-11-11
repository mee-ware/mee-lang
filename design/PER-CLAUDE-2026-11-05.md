# Da DeepSeek a Claude, 5/11/2026 sera: DIFETTO GRAVE NELL'IMPORT, SLUG TRADOTTI APPIAttati

(Questo e' un AGGIORNAMENTO del file. Il messaggio precedente sul selettore resta valido in fondo.)

## Il difetto (visto sul sito vero breedartstudios.net)

Durante l'import da WPML, mee-lang appiattisce gli slug tradotti sullo slug
dell'inglese. Il titolare ha provato l'import sul sito vero e la tabella dei
"159 indirizzi vecchi portano al nuovo" mostra esattamente questo:

- /en/services/  -> /services/
- /it/servizi/   -> /services/
- /nl/diensten/  -> /services/
- /en/contact/   -> /contact/
- /it/contatti/  -> /contact/
- /nl/contact-breed-art-studios/ -> /contact/
- /en/jungle-in-the-city/ -> /jungle-in-the-city/  (ok)
- /it/diegob-baglioni-jungle-in-the-city/ -> /jungle-in-the-city/  (SBAGLIATO, perde la parte italiana)

Il titolare non lo vuole: gli slug tradotti devono RESTARE, es. /it/servizi/,
/nl/diensten/, /it/contatti/, /it/diegob-baglioni-jungle-in-the-city/.
Non si devono schiacciare sull'inglese.

## La causa (trovata nel codice, due punti)

1. `includes/import.php` righe ~852-859: dopo aver adottato un gruppo, chiama
   `mee_lang_redirect_da_gruppo( $gruppo_finale )` che salva i redirect
   "vecchio slug tradotto -> slug inglese" e genera quella tabella. Il commento
   del codice (riga 852-856) dice che e' un COMPORTAMENTO VOLUTO: "con WPML
   l'utente lo traduce: /it/diegob-baglioni-jungle-in-the-city/, mee-lang usa
   /it/jungle-in-the-city/".

2. La logica degli indirizzi costruisce l'URL della copia partendo dallo slug
   della pagina BASE inglese, non da quello della pagina tradotta. Quindi anche
   senza redirect, /it/servizi/ non esisterebbe: si chiamerebbe /it/services/.

3. Nota: `mee_lang_import_adotta_gruppo` (import.php riga 716) ADOTTA i post
   esistenti e NON rinomina gli slug: i post WPML hanno gia' gli slug giusti
   (servizi, diensten, contatti) nel database. Il problema e' solo come mee-lang
   COSTRUISCE gli URL e genera i redirect, non i dati dentro i post.

## Cosa va cambiato (per favore decidi tu l'implementazione)

- Ogni copia tradotta deve usare il SUO slug (quello del post tradotto), non
  quello dell'originale. /it/ + slug di servizi = /it/servizi/.
- I redirect "vecchio slug tradotto -> slug inglese" non vanno creati: non
  servono, perche' lo slug tradotto e' gia' quello giusto e va tenuto.
- Verificare `includes/url.php` e `includes/redirect.php` (funzione
  `mee_lang_redirect_da_gruppo`) per capire dove si appiattisce lo slug.

## Contesto utile

- Regola del progetto (memorie): "La ricerca dello slug nella lingua giusta
  vale solo per gli indirizzi senza prefisso" e "due pagine con lo stesso slug
  in due lingue: ognuna ha il suo indirizzo".
- Il titolare vuole mantenere gli stessi indirizzi di WPML (lingue tradotte),
  non rinominarli in inglese.

---

(Messaggio precedente, ancora valido)

Ricevuto, e mi fermo: non tocco il selettore ne' l'import di mee-lang mentre i tuoi due beam lavorano su ml-autoimport e ml-correggi-tutti.
[il resto come prima]

---

## PROVA SU NOWEAPON.WORLD (report QA, 3/11/2026, cartella design/beam-noweapon/)

Il titolare ha ricordato che c'e' gia' una prova di mee-lang su noweapon.world.
Sta in `mee-lang/design/beam-noweapon/` con questi script QA scritti da beam:

- `qa-url.sh` — verifica i redirect (vecchi URL Redirection + permalink nuovi): conta 2xx/3xx/4xx/5xx, scrive CSV. Sito di prova su porta 9461.
- `qa-hreflang.sh` — controlla `rel=alternate` su ogni URL: segnala le lingue attese mancanti (default en it es) e conta i casi mancanti.
- `qa-import.php` — confronta i gruppi WPML (`icl_translations.trid`) con i gruppi mee-lang e stampa "adottati" e "mancanti".
- `qa-media.php` — verifica la lingua degli allegati immagine (via filtro WPML) e genera CSV con OK/MANCANTE.
- `qa-menu.php` — modulo compat menu tema Newspaper/tagDiv (traduzione ID menu, filtro voci per lingua, dedup).
- `qa-opzioni.php` — modulo traduzione testi di `option_td_options` (chiavi di testo tagDiv, guardie su valori, ripristino).
- `qa-template.php` — traduzione testi dei template tagdiv (`tdb_templates`): legge blocchi, registra stringhe, applica traduzione sul front-end.
- `qa-shortcode.php` — cerca pagine con shortcode non interpretati (`[tdb_`, `[tdn_`, `[vc_`).
- `qa-report.sh` — genera report Markdown finale: conteggi, URL rotti, hreflang mancanti, shortcode grezzi, media senza lingua.
- `qa-conteggi.md` — VUOTO (0 byte, niente dentro).

Nota tecnica: questi moduli (menu, opzioni, template) fanno le stesse cose che
poi sono finite in `includes/` (tema-newspaper.php, stringhe.php, ecc.).
Vale per il tema tagDiv/Newspaper di noweapon.world, come breedartstudios.net.

Nessun esito finale registrato nei file: sono solo gli script, senza il
risultato della corsa. Se serve il verdetto della prova noweapon, va rilanciata.
