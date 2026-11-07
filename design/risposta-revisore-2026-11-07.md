<!-- BOZZA INTERNA, NON INVIARE. Si spedisce solo con la parola del titolare («pubblica»). Verificato il 7/11/2026 sul commit di main, zip /Users/test/Sviluppo_Locale/mee-lang-1.0.0-2026-11-07.zip, Plugin Check locale: 0 errori, 0 avvisi. -->

Subject: Re: [WordPress Plugin Directory] Review in Progress: mee-lang

Hello,

thank you for the review of mee-lang 1.0.0 (email of 6 November 2026). Here is what the updated code does for each point.

Fixed:

- Locked features: there is no licence check, no trial, no quota and no time limit anywhere in the package. The plugin is complete as uploaded: it handles the site language and one translation language, all of it inside this plugin, without an account or a key. Anyone who needs more languages installs a separate add-on plugin, hosted outside WordPress.org; nothing in this package is disabled or waits for a purchase.
- Enqueue: inline CSS and JavaScript go through wp_add_inline_style() and wp_add_inline_script() after wp_enqueue_style()/wp_enqueue_script() (includes/ascolto.php:107-113). The admin bar stylesheet is enqueued (includes/admin-colonne.php). No style or script tag is printed by hand anymore.
- Sanitization: REQUEST_URI is read with wp_unslash() and esc_url_raw() (includes/redirect.php:349, includes/url.php:246 and :649).
- Nonces and permissions: where the language of a "link this page" request is read, the nonce and the edit_post capability are checked at that point (includes/relazioni.php).
- Escaping: the JSON-LD output uses wp_json_encode() only (includes/json-ld.php).
- Activation: the database version is stored only when the cache table was actually created, and the DATETIME column no longer uses a zero default date (includes/attivazione.php, includes/memoria.php).
- Textdomain: load_plugin_textdomain() is gone.
- Translations in the package: no .po and no .pot files are included.
- Comparisons with other plugins: removed from readme.txt, together with the comparison table. What remains is what the plugin does, including the import from other multilingual plugins, which is a feature.

The updated zip was uploaded from the "Add your plugin" page with the account breedartstudios.

Thank you,
mee-table / Breed Art Studios

---

## Verificato (per il titolare, non per l'email)

- Attivazione su WordPress vero (Playground, WP_DEBUG e WP_DEBUG_LOG accesi): plugin attivo, `mee_lang_db_version` scritto, tabella `wp_mee_lang_stringhe` creata, `debug.log` senza nessuna riga di mee-lang.
- Prove: 56 file, tutti verdi. `tests/non-si-torna-indietro.php` verde.
- Plugin Check sullo zip finale: 0 errori, 0 avvisi, readme nessun problema.
- Zip: niente .po, .pot, tests, design, upload-wordpress-org.
- Parole a rischio nel codice: restano solo "polylang-pro" (nome della cartella del plugin di import), "Premium" (le voci del browser per la lettura), `$upgrade` (include di WordPress), "License: GPLv2" e la pagina Terms di DeepL.

## Ancora aperto

- Le chiamate dirette ai fornitori di traduzione (Groq, OpenRouter, OpenAI, DeepL, Google) restano: il revisore suggerisce il client AI di WordPress 7, ma il readme documenta fornitori, termini e privacy come chiede la linea guida 6, e i fornitori sono una scelta dell'amministratore. Se il revisore insiste, si valuta allora.
