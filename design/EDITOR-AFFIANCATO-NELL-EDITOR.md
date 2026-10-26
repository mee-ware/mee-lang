# mee-lang — l'editor affiancato DENTRO l'editor (specifica tecnica)

Scopo: portare la stanza di traduzione (oggi in una schermata separata `admin.php?page=mee-lang&scheda=traduci`)
dentro l'editor Gutenberg, senza uscirne: sopra il testo originale in sola lettura, sotto il campo della
traduzione, con le foto accanto e un bottone che le nasconde/rimette (la scelta si ricorda).

## A. Le due strade in Gutenberg

**Strada 1 — Metabox classico sotto l'editor (`add_meta_box`).**
- API: `add_meta_box()`, `admin_post_{azione}`, `wp_nonce_field`/`check_admin_referer`, `update_user_meta`.
- Puo': HTML PHP libero = riusa gia' `mee_lang_editor_blocchi()` + `mee_lang_editor_tradotto()` + `mee_lang_contesto_html()`;
  sorgente sopra + campo sotto per ogni blocco; foto col bottone; salvataggio via `mee_lang_editor_salva()`.
- Non puo': stare INLINE nel canvas accanto a ogni blocco (sta sotto l'editor, e la pagina "diventa piu' lunga").
- Codice: poco, quasi tutto gia' scritto (editor.php + contesto.php).
- Rischio aggiornamenti: basso — l'API metabox e' stabile da anni.

**Strada 2 — Pannello laterale Gutenberg via slotFill.**
- API: `registerPlugin` (`@wordpress/plugins`), `PluginSidebar`/`PluginDocumentSettingPanel` (`@wordpress/edit-post`/`editor`),
  `PluginSidebarMoreMenuItem`, `register_post_meta`+`show_in_rest` (REST), `wp.hooks.addFilter`/`SlotFill`.
- Puo': pannello nativo nella colonna destra, pieghevole, che ricorda aperto/chiuso; foto con toggle.
- Non puo': sorgente+sotto-campo PER OGNI blocco (e' una colonna fissa, non inline); riusare la stanza PHP richiede JS/REST.
- Codice: molto — JS/JSX + build (`@wordpress/scripts`), che oggi il plugin non ha.
- Rischio aggiornamenti: alto — gli slot e i pacchetti interni cambiano quasi a ogni release di Gutenberg.
  (Variante peggiore: i block editor filters `BlockEdit`/`BlockListBlock` per pannelli inline = massima fragilita', da scartare.)

## B. La strada scelta

La **Strada 1 (metabox `add_meta_box`)**. Riutilizza la stanza gia' funzionante senza build JS,
non si rompe a ogni aggiornamento di WordPress, e rende la pagina "piu' lunga" esattamente come chiesto.

## C. File da creare o modificare

- `includes/editor.php` (modifica): aggiunge `mee_lang_editor_metabox()` (il box dentro post.php) e riusa blocchi/tradotto/salva gia' esistenti.
- `includes/admin-colonne.php` (modifica): il link "traduci affiancato" della barra alta salta al metabox invece di aprire un'altra schermata.
- `includes/contesto.php` (riuso, nessuna modifica): `mee_lang_contesto_html()` da' foto + bottone nascondi/mostra.
- `includes/selettore.php` (riuso): `mee_lang_selettore_bandiera()` per la bandierina singola.
- `assets/js/mee-lang-editor.js` (nuovo): toggle foto + chiamata AJAX per ricordare la scelta; tendina della bandierina.
- `assets/css/mee-lang-editor.css` (nuovo o riuso di selettore.css): le due finestre affiancate e responsive.

## D. Il salvataggio (senza toccare l'originale)

- Hook: `admin_post_mee_lang_editor_salva` (gia' agganciato in editor.php) — il form del metabox punta a `admin-post.php`.
- Nonce: `wp_nonce_field('mee_lang_editor')` nel form + `check_admin_referer('mee_lang_editor')` nell'azione.
- Permesso: `current_user_can('edit_post', $copia_id)` (oggi il codice usa `manage_options`; per il metabox va `edit_post`).
- Scrive SOLO su `$copia_id` con `mee_lang_editor_salva()`: rimonta il contenuto da `$sorgente_id`, i campi dell'originale
  sono in sola lettura e SENZA `name`, quindi non viaggiano mai nel form. L'originale non viene toccato.

## E. Come si ricorda se le foto sono accese o spente

- Per UTENTE, non per sito: `update_user_meta( get_current_user_id(), 'mee_lang_foto_nascoste', '1' )`.
- Scritto da una piccola azione `wp_ajax_mee_lang_foto` (stesso nonce) su `admin-ajax.php`; al caricamento del metabox
  si legge `get_user_meta(...)` e si stampa il box gia' nascosto o visibile. (Fallback senza server: `localStorage`.)

## F. I tre modi in cui puo' rompere l'editor, e come evitarli

1. **Form annidato**: un `<form>` del metabox dentro il form del post rompe/duplica il salvataggio.
   Evitarlo: form separato verso `admin-post.php` con bottone "Salva la traduzione" tutto suo, mai dentro il form di WP.
2. **JS che entra nel canvas React**: toccare `BlockEdit`/DOM dei blocchi si rompe a ogni release.
   Evitarlo: solo PHP + vanilla JS nel metabox, nessun filtro sui blocchi.
3. **Scrivere sul post sbagliato** (l'originale o la copia sbagliata): evitarlo con `$copia_id` calcolato da `mee_lang_gruppo()`,
   originali in sola lettura senza `name`, e `check_admin_referer` + `current_user_can` prima di ogni scrittura;
   mostrare il box solo sui tipi di `mee_lang_admin_tipi_colonna()` e con almeno due lingue nel gruppo.

## G. Ordine di lavoro in cinque passi verificabili

1. Metabox vuoto dentro post.php (`add_meta_box`) con la bandierina — verifica: apri una pagina, il box c'e' sotto l'editor.
2. Dentro il box, la stanza: sorgente sopra in sola lettura + textarea sotto, per ogni blocco — verifica: vedi i blocchi coi campi.
3. Salvataggio verso la copia giusta (`admin_post` + `mee_lang_editor_salva`) — verifica: salva e controlla che la copia cambi e l'originale no.
4. Foto accanto con bottone nascondi/rimetti e memoria per utente (`wp_ajax` + `update_user_meta`) — verifica: nascondi, ricarica, resta nascosto.
5. Bandierina sola (niente tre lingue scritte in grande) e zero gergo a schermo — verifica: una bandierina, niente "slug/id/gruppo".

## In cinque righe (B + G)

B: si sceglie il metabox `add_meta_box` sotto l'editor: riusa la stanza gia' fatta, niente build JS, non si rompe a ogni update.
G: (1) metabox vuoto con bandierina, (2) sorgente sopra + campo sotto per blocco, (3) salvataggio solo sulla copia,
(4) foto con nascondi che si ricorda per utente, (5) bandierina singola e niente gergo.
