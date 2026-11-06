Work in this folder only. Touch ONLY these 2 files: includes/redirect.php and tests/redirect.test.php. No new files. Do NOT commit. Do not start any server.

DEFECT. Old imports saved pairs like /it/servizi/ => /services/ in option mee_lang_redirect, listed per import in option mee_lang_redirect_import (array: import id => list of old paths). Today /it/servizi/ is a real live page, but once the old plugin is off, mee_lang_redirect_oggi() sends it to /services/.

RULE. A pair written by an import must never take a live page away. Manual pairs (not listed in mee_lang_redirect_import) keep working exactly as today, and a 404 request keeps being redirected exactly as today.

STEP 1, test first. In tests/redirect.test.php, just before the final echo line, add tests using the existing ok() helper and a fake is_singular() driven by $GLOBALS['__singolare'] (define it near the other fakes at the top of the file, default false):
- imported pair + is_singular true: no redirect;
- same imported pair + is_singular false: redirect still happens;
- manual pair not in the import list + is_singular true: redirect still happens.
Run: php tests/redirect.test.php and confirm the new tests FAIL. Report the output.

STEP 2, fix. Add in includes/redirect.php a small function mee_lang_redirect_da_import( $percorso ) wrapped in function_exists like the others: true if the cleaned path is in any list of mee_lang_redirect_import. In mee_lang_redirect_oggi(), right after the check that $nuovo is empty, add: if function is_singular exists, is_singular() is true and the path comes from an import, return without redirecting. Compare using mee_lang_redirect_pulito( $richiesto ).

STEP 3. Replace lines 8-14 of the header comment, now false, with one short ASCII line saying imported pairs never override a live page. Do not touch anything else.

STEP 4. Run php tests/redirect.test.php and php -l includes/redirect.php. All must be green. Finish with a report: the failing output of step 1, the green output of step 4, and git diff --stat.
