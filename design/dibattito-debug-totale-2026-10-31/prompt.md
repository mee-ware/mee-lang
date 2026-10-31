# Revisione di mee-lang (plugin WordPress multilingua), 31/10/2026

Sei un revisore senior di plugin WordPress. Qui sotto c'e' TUTTO il codice PHP e JS di mee-lang, con i numeri di riga.

Cerca solo DIFETTI VERI, cioe' cose che si rompono per un utente reale. Concentrati su:
1. **Import da WPML, Polylang, TranslatePress, WPGlobus e qTranslate** (`includes/import.php`, `includes/lettori*.php`).
   - Ogni traduzione deve essere visibile subito dopo l'import.
   - Una bozza resta bozza.
   - Il vecchio plugin si spegne alla fine.
   - «Annulla» rimette tutto com'era.
   - Per un sito con 500 pagine cerca: perdita di dati, doppioni, timeout, cicli infiniti, pagine pubblicate per sbaglio.
2. **Il selettore delle lingue** (`includes/selettore.php`).
3. **L'editor con i riquadri di traduzione** (`assets/js/editor-inline-gutenberg.js`).
4. **La sincronia di prezzo e scorte WooCommerce** (`includes/woocommerce.php`).
5. **Gli indirizzi (URL)** delle lingue (`includes/url.php`).
6. **Sicurezza**: nonce, capability, escaping, SQL senza prepare.

Per ogni difetto scrivi, in italiano:
- `file:riga`;
- cosa si rompe, con un esempio concreto (dati di partenza, risultato sbagliato);
- la correzione minima, poche righe.

NON segnalare:
- stile, nomi, commenti;
- «si potrebbe migliorare»;
- cose che non hai visto nel codice.

Se una cosa ti sembra un difetto ma non ne sei sicuro, scrivilo in una sezione separata «DUBBI». Massimo 15 difetti, dal piu' grave.
