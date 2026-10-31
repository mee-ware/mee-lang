# Prova Falang - esito

Branch: `lettore-falang`

## Test PHP
`for t in tests/*.test.php tests/non-si-torna-indietro.php; do php $t >/dev/null || echo ROSSO $t; done`
Risultato: nessun `ROSSO` (tutte le prove verdi).
`php -l` su tutti i file modificati: nessun errore di sintassi.

## Playground
Porta 9462, HOME e TMPDIR sotto `tests/_tmp-falang/`, CLI Node 24, blueprint `tests/_tmp-falang/prova-blueprint.json` con `--define WPLANG it_IT`.

### Controlli curl
- `GET /en/benvenuti/` -> HTTP 200, testo tradotto: "Our trial trattoria: Italian food and local wines."
- `GET /en/chi-siamo/` -> HTTP 200, testo tradotto: "We are a trial trattoria."
- `GET /en/bozza/` (anonimo) -> HTTP 302; la copia resta in bozza (non pubblica).

### Stato finale
- Plugin Falang disattivato: `active_plugins` contiene solo `ml-lettore-falang/mee-lang.php`.
- Bozze conservate: `bozza`, `bozza-en`, `bozza-de` risultano tutti `draft`.
- Pagine tradotte pubblicate: `benvenuti-en` (Welcome) e `chi-siamo-en` (About us).
