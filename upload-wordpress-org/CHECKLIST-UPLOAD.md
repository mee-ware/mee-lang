# Upload mee-lang su wordpress.org, 3 novembre 2026

## Cosa c'e' in questa cartella
- `readme.txt`: il readme per wordpress.org, aggiornato (problemi, differenze, FAQ, controllo dopo l'import, redirect 301, changelog).
- `guida-mee-lang.md`: la guida per chi installa il plugin (sei schede, negozio, controllo dopo l'import, import, SEO, cosa non fa).
- `descrizione-breve.txt`: la descrizione breve del plugin (una riga).
- `informazioni-per-i-revisori.txt`: il testo da incollare nel campo "Additional Information" della pagina di invio.
- `verdetto-v4pro.md`: la revisione finale fatta da DeepSeek V4 Pro su readme, guida e descrizione.

## Stato dei controlli (misurato il 29 novembre 2026)
- Prove del plugin: tutte verdi (94 file php + i 20 contratti del robot, 0 rossi).
- Plugin Check ufficiale (pressship, locale): Free 0 errori / 38 avvisi, Pro 0 errori / 39 avvisi; readme senza problemi.
- Zip pronti: `/Users/test/Sviluppo_Locale/mee-lang.zip` (free) e `mee-lang-pro.zip`, fatti il 29/11/2026 dalle fonti committate.
- Repo mee-lang: commit locali, 18 commit non ancora pushati su origin.

## Passi dell'invio (pagina wordpress.org/plugins/developers/add/)
1. Spuntare le due caselle di consenso.
2. Caricare `mee-lang.zip` da `/Users/test/Sviluppo_Locale/`.
3. Incollare `informazioni-per-i-revisori.txt` nel campo Additional Information.
4. Premere Upload (serve il si' esplicito del titolare: l'invio e' pubblico e non si ritocca).
5. Dopo l'invio: mettere plugins@wordpress.org in rubrica e nella lista consentiti.

## Da decidere col titolare
- Numero di versione: adesso e' 1.0.0 (Stable tag 1.0.0), lo conferma lui.
- Deploy del sito mee-table.com (pagina /mee-lang in 7 lingue gia' aggiornata nel codice, commit 75821b4): va online solo con il suo si'.
- Pagina plugin di Breed Art Studios: bozza pronta in `breed-pagina-plugin.md`.
