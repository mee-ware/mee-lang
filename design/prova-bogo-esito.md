# Prova Playground del lettore Bogo

Branch: `lettore-bogo`

## PHP tests
`for t in tests/*.test.php tests/non-si-torna-indietro.php; do php $t; done` -> nessun ROSSO (1 warning preesistente in woocommerce.test.php).

## Playground
Porta 9461, HOME e TMPDIR sotto `tests/_tmp-bogo`.

Import Bogo eseguito da `mee_lang_import_avvia('bogo', 25, array())` a `mee_lang_import_un_pezzo` fino a stato `finito`:
- 2 gruppi, 5 post adottati, 0 falliti;
- lingue accese: it, de;
- Bogo al termine: disattivato (`BOGO ACTIVE? no`).

## Curl (browser autenticato)
- `/it/about-us/` -> HTTP 200, contiene "Pagina italiana tradotta da Bogo".
- `/es/about-us/` -> resta in bozza (post_status `draft`, non pubblico).
- `/de/services-bogo/` -> HTTP 200, pagina tedesca pubblica.

## Non provato
- `mee_lang_import_annulla` non e' stato eseguito in questa sessione.
