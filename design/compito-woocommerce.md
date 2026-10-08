# Compito — WooCommerce dentro mee-lang

Il pezzo che WPML fa pagare a parte. Va scritto adesso, con lo stesso metodo degli altri moduli:
**contratto fisso**, poi gli scrittori in parallelo, poi il lead integra e prova.

---

## 0. Il contesto che c'e' gia' (non si reinventa)

- `includes/relazioni.php`
  - `mee_lang_crea_traduzione( $post_id, $lingua, $titolo = '' )` (riga 185): crea la copia di un post,
    copia TUTTI i meta tranne i nostri tre + `_edit_lock`, `_edit_last`, `_elementor_data`,
    `_elementor_css` (`mee_lang_meta_non_copiare()`, riga 300), copia le tassonomie, scrive
    `mee_lang`, `mee_lang_base`, `mee_lang_gruppo`.
  - `mee_lang_gruppo( $post_id )` (95), `mee_lang_lingua_del_post()` (46), `mee_lang_base_id()` (140),
    `mee_lang_links_traduzioni()` (677), `mee_lang_lingue_del_gruppo()` (692), `mee_lang_impronta()` (320).
- `includes/lingue.php`: `mee_lang_lingue_attive()` (181), `mee_lang_lingua_del_sito()` (108),
  `mee_lang_lingue_disponibili()` (27), `mee_lang_nome_nativo()` (215).
- `includes/lingua-corrente.php`: `mee_lang_lingua_corrente()` (36), `mee_lang_url_lingua()` (165),
  `mee_lang_locale_di()` (191), `mee_lang_switch_locale()` (224).
- `includes/memoria.php`: la tabella `{prefix}mee_lang_stringhe` (la cache delle frasi).
- `includes/traduttore.php`: `mee_lang_traduci_testo()`.
- `includes/pannello.php`: schede `lingue, traduci, seo, importa, impostazioni` (riga 298);
  `mee_lang_woocommerce_attivo()` (865) e l'option `mee_lang_woocommerce` (1958, 2752) ESISTONO GIA'.
- `includes/attivazione.php`: `mee_lang_cosa_si_cancella()` (127) elenca gia' `mee_lang_woocommerce`.

---

## 1. Il modello deciso (NON si discute)

1. **Un prodotto tradotto e' un post `product` vero**, collegato col gruppo di mee-lang
   (`mee_lang_gruppo`). Niente tabella nostra per i prodotti.
2. **Prezzo e disponibilita' si sincronizzano** dall'originale alla copia. Se il cliente scrive un
   prezzo diverso per lingua, quello vince: sulla copia si segna il meta
   `_mee_lang_prezzo_a_mano` = 1 e da quel momento la sincronizzazione non lo tocca piu'.
3. **Lo SKU NON si copia** (WooCommerce lo vuole unico su tutto il sito). La copia nasce senza
   `_sku`; `mee_lang_woo_sku( $copia_id )` restituisce quello dell'originale, per chi lo chiede.
4. **Le varianti** sono figlie (`post_parent`) del prodotto. La variante tradotta e' figlia del
   prodotto tradotto, e porta il meta `_mee_lang_variante_di` = ID della variante originale.
   La corrispondenza variante -> variante si tiene in un meta sulla variante tradotta, non in una tabella.
5. **Gli attributi**: se sono tassonomia (`pa_*`) si traducono i termini come le altre tassonomie;
   se sono testo libero (`_product_attributes`) si copiano cosi' come sono.
6. **Categorie e tag di prodotto** (`product_cat`, `product_tag`) si traducono come **termini veri**
   della stessa tassonomia, legati da term meta:
   - `mee_lang_termine` = codice lingua del termine;
   - `mee_lang_termine_base` = ID del termine nella lingua base;
   - `mee_lang_termine_gruppo` = array `lingua => term_id` scritto su OGNI termine del gruppo.
   (I post usano `mee_lang_gruppo`; per i termini servono i tre meta qui sopra, perche' i termini non
   hanno `get_post_meta`.)
7. **Le pagine WooCommerce** (Negozio, Carrello, Cassa, Il mio account, Termini) sono pagine normali:
   si traducono col pulsante normale. In piu', sul sito tradotto, `wc_get_page_id()` deve restituire
   la pagina della lingua corrente.
8. **Le stringhe di WooCommerce** («Aggiungi al carrello», «Totale», «Procedi all'ordine»...) si
   traducono con la memoria di mee-lang, agganciando il filtro `gettext` (e `gettext_with_context`)
   SOLO sul dominio `woocommerce`, e SOLO se esiste una traduzione nostra.
9. **Le email d'ordine** partono nella lingua in cui l'ordine e' stato fatto. Si aggancia il locale
   all'ordine, non si riscrive il testo delle email.
10. **La fonte non si tocca mai**: disattivare mee-lang non deve rompere il negozio. Se un prodotto
    tradotto resta orfano (l'originale e' stato cancellato) il negozio deve continuare a funzionare.

---

## 2. Compito A — `includes/woocommerce.php` (prodotti, varianti, termini)

Funzioni da scrivere (tutte con prefisso `mee_lang_woo_`, commenti in italiano, niente classi):

- `mee_lang_woo_attivo()`: WooCommerce c'e' E l'option `mee_lang_woocommerce` e' accesa.
  Passa da un filtro `mee_lang_woo_attivo`.
- `mee_lang_woo_tipi()`: i post type che si traducono (`product`). Filtrabile.
- `mee_lang_woo_tassonomie()`: `product_cat`, `product_tag`. Filtrabile.
- `mee_lang_woo_meta_da_non_copiare()`: i meta che la copia NON eredita: `_sku`, `_price`,
  `_regular_price`, `_sale_price`, `_stock`, `_stock_status`, `_downloadable_files`, i nostri
  `_mee_lang_*`. (I prezzi si copiano DOPO, con la sincronizzazione, non col giro generico.)
- `mee_lang_woo_crea_traduzione( $prodotto_id, $lingua )`: crea il prodotto tradotto (usando
  `mee_lang_crea_traduzione()` se c'e', altrimenti la sua logica), poi:
  1. toglie `_sku` dalla copia;
  2. copia i prezzi con `mee_lang_woo_sincronizza_prezzi()`;
  3. crea le varianti tradotte (`mee_lang_woo_crea_varianti()`);
  4. traduce i termini delle tassonomie del prodotto (`product_cat`, `product_tag`, `pa_*`)
     con `mee_lang_woo_termini_del_prodotto()`;
  5. restituisce l'ID della copia (0 se non si e' potuto).
- `mee_lang_woo_crea_varianti( $prodotto_id, $copia_id, $lingua )`: per ogni figlio
  `product_variation` dell'originale crea la variante tradotta (figlia di `$copia_id`),
  copia i suoi meta tranne `_sku` e i prezzi (che sincronizza), scrive `_mee_lang_variante_di`.
  Idempotente: se la variante tradotta c'e' gia' (per `_mee_lang_variante_di`) non la ricrea.
- `mee_lang_woo_sincronizza_prezzi( $copia_id )`: copia `_regular_price`, `_sale_price`, `_price`,
  `_price` della variante, `_stock`, `_stock_status`, `_manage_stock` dall'originale alla copia.
  **Non tocca** la copia se `_mee_lang_prezzo_a_mano` = 1.
- `mee_lang_woo_sku( $copia_id )`: lo SKU dell'originale (vuoto se non c'e').
- `mee_lang_woo_termini_del_prodotto( $prodotto_id, $copia_id, $lingua )`: per ogni tassonomia di
  `mee_lang_woo_tassonomie()` + le `pa_*` del prodotto, prende i termini dell'originale, trova o crea
  il termine tradotto, e lo assegna alla copia.
- `mee_lang_woo_traduci_termine( $term_id, $tassonomia, $lingua )`: crea o trova il termine tradotto
  (nome tradotto con `mee_lang_traduci_testo()` se c'e', altrimenti copiato), scrive i tre term meta.
- `mee_lang_woo_termine_in_lingua( $term_id, $lingua )`: il termine del gruppo in quella lingua (0 se no).
- `mee_lang_woo_termini_del_gruppo( $term_id )`: l'array `lingua => term_id`.

Ganci: nessuno che scriva da solo. La traduzione del prodotto la fa il pannello (compito B) o
`mee_lang_woo_crea_traduzione()` chiamata a mano. NON agganciare `save_post_product` a una
creazione automatica: un salvataggio non deve creare copie a sorpresa.

---

## 3. Compito B — `includes/woocommerce-negozio.php` (vetrina, stringhe, email, pannello)

- `mee_lang_woo_pagina_in_lingua( $page_id )`: la pagina WooCommerce della lingua corrente
  (0 se non c'e' traduzione: in quel caso si lascia l'originale, MAI una pagina bianca).
- Filtri sulle option: `option_woocommerce_shop_page_id`, `option_woocommerce_cart_page_id`,
  `option_woocommerce_checkout_page_id`, `option_woocommerce_myaccount_page_id`,
  `option_woocommerce_terms_page_id` -> passano da `mee_lang_woo_pagina_in_lingua()`.
  **Solo sul front-end** (`! is_admin()`), mai nel pannello di WordPress.
- `mee_lang_woo_stringhe_da_tradurre()`: le frasi di WooCommerce che vogliamo tradurre (elenco
  filtrabile, con le piu' comuni: Aggiungi al carrello, Carrello, Cassa, Totale, Subtotale,
  Procedi all'ordine, Il mio account, Negozio, Prodotto, Quantita', Esaurito, Disponibile...).
- `mee_lang_woo_traduci_stringa( $tradotto, $originale, $dominio )`: filtro `gettext`;
  - solo dominio `woocommerce`;
  - solo se la lingua corrente NON e' quella base;
  - prima la memoria (`mee_lang_memoria_...`), poi niente (si restituisce l'originale);
  - **mai** una chiamata di rete dentro il filtro (il front-end non deve aspettare una API).
- `mee_lang_woo_locale_ordine( $locale, $oggetto )`: l'email dell'ordine parte nella lingua
  dell'ordine. Si legge la lingua del prodotto/ordine; se non si sa, si lascia il locale com'e'.
- `mee_lang_woo_vista_negozio()`: la vista del pannello (scheda «Negozio»): interruttore
  WooCommerce (riusa l'option `mee_lang_woocommerce`), elenco dei prodotti con la lingua e lo stato
  della traduzione, pulsante «Traduci il negozio» che accoda il lavoro con la coda esistente
  (`mee_lang_coda_*`), e la riga che dice quante stringhe mancano.

Ganci da registrare in fondo al file (dentro `if ( ! defined( 'MEE_LANG_WOO_NEGOZIO' ) )`):
- `add_filter( 'gettext', 'mee_lang_woo_traduci_stringa', 10, 3 )`
- `add_filter( 'gettext_with_context', ... )`
- i cinque `option_woocommerce_*_page_id`
- `add_filter( 'determine_locale', 'mee_lang_woo_locale_ordine', 10, 1 )` (versione minima: se
  c'e' un ordine in lavorazione con una lingua, si usa quella).

**NON toccare `includes/pannello.php`**: la scheda «Negozio» la registra il lead (due righe).
Tu scrivi solo `mee_lang_woo_vista_negozio()` e le sue funzioni.

---

## 4. File e proprieta' (per non pestarsi)

| Chi | File |
|---|---|
| Scrittore A | `includes/woocommerce.php`, `tests/woocommerce.test.php` |
| Scrittore B | `includes/woocommerce-negozio.php`, `tests/woocommerce-negozio.test.php` |
| Lead (io) | `mee-lang.php` (caricamento), `includes/pannello.php` (2 righe: scheda + case), integrazione, prove finali, commit |
| Consulente (reasoner) | nessun file: risponde alle domande difficili e verifica il modello |

Se ti serve una funzione dell'altro, **non la scrivere**: metti una guardia `function_exists()` e
segnalalo nel resoconto. Il lead la collega.

---

## 5. Regole dure (valgono per tutti)

- Funzioni procedurali, prefisso `mee_lang_`, commenti in italiano, **niente classi**.
- Ogni query con `$wpdb->prepare()`; mai scrivere `wp_` a mano (`$wpdb->prefix` o `$wpdb->termmeta`).
- Niente `suppress_filters`, niente `eval`, niente `curl` a mano.
- Mai un errore fatale se WooCommerce non c'e': ogni funzione ha la sua guardia.
- Mai distruggere un dato: disattivare mee-lang non deve rompere il negozio.
- Ogni azione che scrive passa da `admin_post`/`wp_ajax` + nonce + `current_user_can( 'manage_options' )`.
- Escaping con `esc_html`/`esc_attr`/`esc_url`; stringhe utente con `__( ..., 'mee-lang' )`.
- Prove: PHP puro col WordPress finto (come `tests/relazioni.test.php`), ognuna che si vede FALLIRE
  prima di crederci. Minimo 20 asserzioni per scrittore.
- Alla fine: `php -l` su tutto + TUTTE le prove del plugin (`for t in tests/*.test.php; do php $t; done`).
  Se una prova dell'altro e' rossa perche' sta scrivendo in quel momento, dirlo e basta.
- Nel resoconto: file e righe, esito `php -l`, esito di tutte le prove, le rotture apposta che hanno
  fatto rosso, cosa non hai potuto provare, cosa serve al lead.
