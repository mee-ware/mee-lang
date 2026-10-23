# mee-lang + mee-dub: audit e piano di lavoro (23/10/2026)

## Cosa NON e' provato o e' rotto (misurato oggi)
- **2 prove rosse su 21**: `tests/coda.test.php` (il messaggio finale non dice quante pagine sono fallite) e `tests/pannello.test.php` (non dice quante fatte / quante in tutto / in che lingua).
- **Lavoro a meta' non committato**: `includes/coda.php` modificato (34 righe, da Aider) e un file spazzatura chiamato `>>>>>>> REPLACE` aggiunto all'indice. Probabilmente e' la causa delle due prove rosse.
- **2 commit locali non spinti** (`origin/main...HEAD` = `0 2`).
- **Mai provato**: Plugin Check (`pressship verify`), temi veri su Playground, telefono 375 px, licenza/pagamento (non esiste ancora).
- **La pagina https://mee-table.com/mee-lang risponde 404**, ma `public/llms.txt` della piattaforma la cita gia': link morto dato alle IA.
- **Lip-sync (bocca che cambia)**: zero codice in casa (cercato in mee-dub, mee-lang, mee-talk, regole-claude). Esiste solo come "livello 2" nei piani di vendita.

## Cosa c'e' e funziona
- **mee-lang 0.1.0**, 18 commit (dal 9/10 al 22/10), 19 prove verdi su 21: hreflang, copie collegate, coda a blocchi, memoria traduzioni, stanza per tradurre a mano, selettore con bandierine, SEO (titolo/descrizione/alt), WooCommerce (prodotti, varianti, termini, vetrina), import da **5 fonti** (WPML, Polylang, TranslatePress, WPGlobus, qTranslate), lingua sospetta, contesto visivo.
- **Materiale di vendita gia' scritto**: `design/VETRINA-WORDPRESS.md`, `CONFRONTO-WPML-POLYLANG.md`, `DOLORI-DEGLI-UTENTI.md`.
- **Prezzi decisi** (8/10): gratis 2 lingue, 50 EUR/anno 5 lingue (era 30; il 24/10 il titolare ha deciso gratis/50/60), 60 EUR/anno illimitate + 3 siti, WooCommerce in tutti.
- **Logo ufficiale** scelto il 22/10 (scheda blu, mondo al posto della testa): `design/logo/logo-ufficiale.png`, `icon-256x256.png`, `icon-128x128.png` (misure wordpress.org pronte). Nel git non c'e' traccia di chi l'ha disegnato.
- **mee-dub** (doppiaggio, 6 commit): `dub.py` funzionante (Whisper, traduzione, edge-tts per frase, montaggio ai tempi), prove `doppiato_it.mp4`/`doppiato_en.mp4`; piano di vendita, flusso d'ordine, pagina "video translation" (non committata). Ubersuggest: **video translation 14.800/mese USA**, CPC 4,81 $; "alternativa wpml" 0.

## Piano di lavoro

### Fase 0: pulizia (mezz'ora)
1. Sistemare `coda.php` finche' le 21 prove sono verdi, togliere `>>>>>>> REPLACE`, committare e spingere mee-lang e mee-dub (anche `PAGINA-VIDEO-TRANSLATION.md`).
2. Aggiungere `tests/non-si-torna-indietro.php` e un `tests/tutto.sh` che lancia tutte le prove (oggi non c'e' un cancello unico).

### Fase 1: pronto per wordpress.org (1-2 giorni)
3. Plugin Check locale con `mee-table-fixed/tests/plugin-check-locale.sh <zip>`: 0 ERROR.
4. Playground su 3 temi veri + WooCommerce + 375 px (selettore, pannello).
5. Icona e banner nella cartella assets di SVN (`icon-128x128.png`, `icon-256x256.png`, banner 772x250 e 1544x500 da fare dal logo).
6. readme.txt in inglese, partendo dalla vetrina; screenshot.
7. **Decisione tua**: invio a wordpress.org (revisione 1-4 settimane). E' il canale gratuito piu' grosso.

### Fase 2: la licenza (prima di farsi pagare)
8. Riusare il sistema licenze di mee-table (stesso server, stesso pannello: una licenza e basta, regola 23). Il piano gratuito funziona senza licenza.

### Fase 3: promozione in rete
9. Pagina **mee-table.com/mee-lang** (oggi 404): prima Ubersuggest sulle parole vere (non "alternativa wpml", 0 ricerche), poi pagina in inglese prima, JSON-LD SoftwareApplication, voce nel menu Prodotti (`src/lib/prodotti.ts` la prevede gia').
10. Articoli che rispondono ai dolori trovati nei forum (`DOLORI-DEGLI-UTENTI.md`): "WPML too expensive", "WooCommerce multilingual cost", "migrate from WPML/Polylang". Ogni titolo misurato prima.
11. Risposte nei forum di supporto wordpress.org e Reddit (r/Wordpress, r/woocommerce) dove la gente chiede di uscire da WPML: frase di vendita gia' decisa, «Importiamo le tue traduzioni WPML e ti facciamo spendere un quarto».
12. Directory e confronti (AlternativeTo, liste "best WPML alternatives"): elenco con link verificati prima di toccarle.
13. Primi clienti: i siti dei nostri clienti mee-table che hanno gia' WPML/Polylang (Nuti ha WPML) come casi veri, **solo col tuo si' per ciascuno**.

### Fase 4: add-on video (mee-dub)
14. L1 voce sostituita: impacchettare `dub.py` come servizio a ordine (il flusso in `FLUSSO-ORDINE.md`), dentro mee-lang come scheda "Video" o come add-on separato: **decisione tua**.
15. Pagina "video translation" (14.800/mese): e' la parola con piu' traffico di tutto il progetto; pagina in inglese, prima prova gratuita di 30 secondi come esca.
16. L2 bocca allineata: oggi non esiste niente. Strada gratuita e open source: modelli come LatentSync / MuseTalk / Wav2Lip, ma servono scheda video o ore di calcolo sul Mac: prima una prova misurata su 30 secondi (tempo e qualita'), poi il prezzo.
17. Voice clone: extra, dopo.

## Le decisioni che servono a te
- A. Inviare mee-lang a wordpress.org dopo la Fase 1?
- B. Doppiaggio dentro mee-lang o add-on separato?
- C. Prima la Fase 3 (mee-lang) o la pagina video translation (piu' traffico)?
