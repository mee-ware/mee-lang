# Dove sono le cose: leggere prima di rifare un lavoro (25/10/2026)

Scritto dopo che DSH stava rifacendo da zero la prova dell'import WPML che Opus aveva gia' fatto
il 24/10. Ordine del titolare: «vi dovete coordinare tra di voi».

## La prova vera dell'import da WPML (Breed Art Studios) esiste gia'

- Ambiente gia' pronto e funzionante: `tests/_tmp-breed/` (989 MB, non si cancella)
  - `tests/_tmp-breed/wp`  = WordPress vero con il plugin dentro
  - `tests/_tmp-breed/db`  = MariaDB con il DATABASE VERO di Breed (65 lingue nel catalogo,
    3 attive: en, it, nl; 15186 righe in icl_translations; 153 gruppi di pagine/articoli)
  - `tests/_tmp-breed/mdb.sock` = socket di quel MariaDB
- Risultato gia' verificato: commit `4d69a2a` in mee-lang («Import da WPML provato davvero sulla
  copia di Breed»). Corregge `includes/import.php`, `includes/lettori-wpml.php`,
  `includes/lettori.php` e aggiunge la prova in `tests/lettori.test.php`.
- Quindi: l'import da WPML NON e' da provare da zero. Si usa `tests/_tmp-breed`.

## I backup veri stanno in ~/Downloads

- `backup_2026-10-24-0951_Breed_Art_Studios_*-db.gz` (database, 21 MB)
- `backup_2026-10-24-0951_Breed_Art_Studios_*-plugins.zip` (plugin, 100 MB, contiene WPML)

## Le trappole che ho gia' preso io (non ripeterle)

1. **Un WordPress finto non basta.** Provare il lettore WPML con un `$wpdb` fatto a mano da' falsi
   rossi: senza `get_post()` il lettore non importa niente (per scelta), e le funzioni di
   WordPress mancanti fanno sembrare rotto un lettore che va. Si usa il WordPress vero.
2. **`wp_icl_languages` ha TUTTE le lingue che WPML conosce (65), non quelle attive (3).** Il
   filtro giusto e' sul campo `active`, e il codice lo fa gia' (`lettori-wpml.php`, riga ~271).
   Contare le righe grezze fa gridare "65 lingue" a un sito che ne ha tre.
3. **Prima di aprire un ambiente nuovo si guarda `tests/` e `design/`**: se c'e' gia' `_tmp-*`, e'
   li' che si lavora.

## Regola

Prima di iniziare un lavoro: `git log --since` del magazzino e un giro in `design/`. Se una prova
esiste gia', si USA o si estende, non si riscrive.
