# Task: a new mee-lang importer (reader) for {PLUGIN}

The repository is mee-lang (`~/Sviluppo_Locale/mee-lang`): a WordPress multilingual plugin that replaces WPML.
It already imports from WPML, Polylang, TranslatePress, WPGlobus and qTranslate.
The owner's order (31/10/2026): «We have to import everything. If the means to import them don't exist, we create them now.»
So mee-lang must also import from **{PLUGIN}**.

## Copy what exists, do not invent
1. Read `includes/lettori.php`. It is the registry of readers (`mee_lang_lettori_funzioni()`) and holds the contract every reader follows.
2. Read the existing reader closest to {PLUGIN}:
   - `includes/lettori-polylang.php` when translations are separate posts linked together;
   - `includes/lettori-wpglobus.php` or `includes/lettori-translatepress.php` when translations live inside the content or in a table.
3. Copy its structure.
4. Look up {PLUGIN}'s real storage in its source code. Download the plugin zip from wordpress.org (or the vendor's documentation/API) and read the code. Never guess table or meta names.

## What to write
1. `includes/lettori-{SLUG}.php` with the same functions as the closest reader, prefix `mee_lang_{PREFIX}_`. Its job: detect the plugin; list its languages; return groups of posts and/or translated strings in the normalized shape.
2. Register it in `includes/lettori.php` (an entry like the others) and `require` it where the other readers are required. Grep for `lettori-wpglobus.php` to find the place.
3. In `includes/pannello.php`, function `mee_lang_import_cosa_non_importo()`: remove '{NAME_IN_LIST}' from the `$altri` array, since we now read it.
4. A PHP test `tests/lettori-{SLUG}.test.php` in the style of `tests/fonti-stringhe.test.php`: fake data in, normalized data out.
   - It must FAIL when the reader is missing or wrong: prove this once by breaking it on purpose.
5. Run every test, `for t in tests/*.test.php tests/non-si-torna-indietro.php; do php $t >/dev/null || echo ROSSO $t; done`, and `php -l` on every changed file.

## Prove it on a real WordPress (mandatory)
1. Start WordPress Playground with the CLI at `~/.npm/_npx/*/node_modules/.bin/wp-playground-cli`, the way `tests/playground.sh` does. Use your own port (9460 + a number) and your own `HOME`/`TMPDIR` under `tests/_tmp-{SLUG}`.
2. Install {PLUGIN} from wordpress.org (or its GitHub zip if it is no longer there) together with mee-lang.
3. Create 2 or 3 pages translated into 2 languages with {PLUGIN}'s own functions or data.
4. Run the mee-lang import:
   - call the PHP functions in `includes/import.php` (`mee_lang_import_avvia`, then `mee_lang_import_un_pezzo` until finished), or click through the admin panel.
5. Verify by opening the pages with curl:
   - every translated page answers 200 at `/<lang>/...` and shows the translated text;
   - a draft stays a draft;
   - the source plugin ends up deactivated;
   - `mee_lang_import_annulla` reactivates it and removes mee-lang's data.
6. Stop Playground when done.

## Rules
- Weglot only: translations live on Weglot's servers. The reader needs the customer's Weglot API key, typed in the import screen. Use Weglot's documented public API, and cite the URL of the docs page you used.
  - If there is no API to export translations, say so plainly with the source, and implement whatever IS possible (for example, reading Weglot's local cache if it exists).
- MultilingualPress only: it is a multisite plugin, and each language is a separate site in the network.
  - Read its relationship tables from its source.
  - Import into the main site; the copies become translated posts linked with `mee_lang_gruppo`.
- Never publish anything:
  - the import keeps each post's original status;
  - no svn, no deploy, no FTP.
- No em dash anywhere. Comments in Italian, like the rest of the code.
- Commit on your own branch with a clear message. Do not push to main.

## Report back (short)
- The branch name.
- Changed files.
- Test results (numbers).
- What you proved on Playground, with the curl outputs (status codes and page titles).
- Anything you could NOT do, and why.
