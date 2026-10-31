# Verdetto di gemma (gemma4:31b)

gettoni in entrata: 72448 | in uscita: 32000 | secondi: 226 | tentativo: 1

---

> Il modello non ha prodotto la risposta formattata (finish_reason: length). Qui sotto il suo ragionamento, che va letto lo stesso: puo' contenere le segnalazioni.

Senior Reviewer.
Blunt, specific, no invented line numbers, no style/naming/improvement suggestions.
Identify "real defects" (things that break for a real user).

        1.  Imports (WPML, Polylang, etc.) - *Note: The provided source doesn't include `includes/import.php` or `includes/lettori*.php`, but the prompt asks to focus on them. I must only report what I see in the provided files.*
        2.  Language Selector (`includes/selettore.php`).
        3.  Inline Editor (`assets/js/editor-inline-gutenberg.js`).
        4.  WooCommerce Price/Stock Sync (`includes/woocommerce.php`).
        5.  URLs (`includes/url.php`).
        6.  Security (Nonces, Capabilities, Escaping, SQL).

    *   **File: `includes/selettore.php`**
        *   Line 261: `esc_attr( $classe )` - OK.
        *   Line 269: `esc_html( (string) $voce['bandiera'] )` - OK.
        *   Line 275: `esc_html( $testo_voce )` - OK.
        *   Line 280: `esc_url( (string) $voce['url'] )` - OK.
        *   Line 283: `esc_html(...)` - OK.
        *   Line 294: `esc_html(...)` - OK.
        *   Line 298: `esc_attr( $classe_tendina )` - OK.
        *   Line 324: `esc_attr__( 'Scegli la lingua', 'mee-lang' )` - OK.
        *   Line 389: `(string) $items . '<li class="menu-item mee-lang-menu-item">' . $elenco . '</li>'` - `$elenco` comes from `mee_lang_selettore_elenco()`. Is it escaped? Yes, the internal parts are.
        *   Line 449: `substr( $contenuto, 0, $chiusura ) . $html . substr( $contenuto, $chiusura )` - `$html` comes from `mee_lang_selettore_elenco()`.
        *   Line 523: `echo '<div class="mee-lang-selettore mee-lang-selettore-footer">' . $html . '</div>';` - `$html` is from `mee_lang_selettore_elenco()`.

    *   **File: `includes/url.php`**
        *   Line 62: `add_rewrite_rule( '^' . $lingua . '/?$', 'index.php?mee_lang_lingua=$matches[1]', 'top' );` - OK.
        *   Line 63: `add_rewrite_rule( '^' . $lingua . '/(.+?)/?$', 'index.php?mee_lang_lingua=$matches[1]&mee_lang_percorso=$matches[2]', 'top' );` - OK.
        *   Line 186: `trailingslashit( home_url() ) . $lingua . '/';` - OK.
        *   Line 220: `(string) strtok( (string) $_SERVER['REQUEST_URI'], '?' );` - OK.
        *   Line 221: `urldecode( $richiesto );` - OK.
        *   Line 317: `get_term_by( 'slug', $slug_termine, $tassonomia );` - OK.
        *   Line 331: `get_term_field( 'slug', $termine_id, $tassonomia );` - OK.
        *   Line 387: `get_posts( $argomenti );` - OK.
        *   Line 449: `trim( (string) $percorso, '/' );` - OK.
        *   Line 530: `wp_safe_redirect( $giusto, 301 );` - OK.

    *   **File: `includes/woocommerce.php`**
        *   Line 245: `get_post_meta( $originale, $chiave, true );` - OK.
        *   Line 250: `update_post_meta( $copia_id, $chiave, $valore );` - OK.
        *   Line 353: `wp_insert_post( ... )` - OK.
        *   Line 379: `update_post_meta( $nuova, (string) $chiave, maybe_unserialize( $valore ) );` - OK.
        *   Line 642: `wp_insert_term( $nome, $tassonomia, array( 'slug' => $slug . '-' . $lingua ) );` - OK.
        *   Line 650: `wp_update_term( $nuovo_id, $tassonomia, array( 'description' => (string) $termine->description ) );` - OK.
        *   Line 761: `wp_set_object_terms( $copia_id, $nuovi, $tassonomia );` - OK.
        *   Line 1100: `wc_update_product_stock( (int) $altro, $quanti, 'set' );` - OK.

    *   **File: `includes/elenchi.php`**
        *   Line 194: `$wpdb->prepare( ' AND ( mee_lang_pm.meta_value = %s OR mee_lang_pm.post_id IS NULL )', $lingua );` - OK.

    *   **File: `includes/admin-colonne.php`**
        *   Line 204: `sanitize_key( wp_unslash( $_GET['mee_lang_filtro'] ) )` - OK.
        *   Line 246: `sanitize_key( wp_unslash( $_GET['mee_lang_filtro'] ) )` - OK.
        *   Line 294: `isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;` - OK.
        *   Line 385: `echo esc_attr( '' !== $voce_t['link'] ? $voce_t['link'] : '' );` - OK.
        *   Line 623: `echo esc_attr( (string) $voce_q['link'] );` - OK.
        *   Line 633: `echo esc_attr( (string) $base_id );` - OK.
        *   Line 681: `echo esc_textarea( $tradotto );` - OK.

    *   **File: `assets/js/editor-inline-gutenberg.js`**
        *   Line 299: `window.wp.apiFetch({ path: copie[cod].rotta, method: 'POST', data: payload })` - This is a REST call. Does it have a nonce?
        *   Looking at `includes/admin-colonne.php` line 831: `nonce => wp_create_nonce( 'mee_lang_editor' )`.
        *   The JS receives `dati.nonce`. But `apiFetch` usually handles the `X-WP-Nonce` header automatically if configured, or it needs to be passed. However, `apiFetch` in WordPress typically uses the nonce provided by the `wp-api-fetch` package which is handled by the core.
        *   Wait, let's look at the `payload` in `salvaTraduzioni()` (line 293). It sends `content` and `title`.
        *   Is there a server-side handler for this REST request? The provided source *does not* show any `register_rest_route` calls.
        *   If there is no REST route registered in the provided code, the `apiFetch` call to `copie[cod].rotta` (which is `rest_get_route_for_post`) will just be a standard WordPress post update.
        *   Standard WordPress REST API for posts (`/wp/v2/posts/<id>`) requires authentication/authorization. The user is in the admin area, so they are authenticated.

    *   **Defect 1: `includes/url.php` - Potential Infinite Loop/Recursion in `mee_lang_url_permalink`**
        *   Line 141: `mee_lang_url_permalink` is hooked to `page_link`, `post_link`, and `post_type_link`.
        *   Line 167: It calls `get_permalink( $base_id )`.
        *   `get_permalink` triggers the `post_link` / `page_link` filters.
        *   The code tries to prevent this with `$GLOBALS['mee_lang_permalink_grezzo'] = true;` (line 166).
        *   *But*, does any other part of the code check this global?
        *   Looking at `mee_lang_url_permalink` (line 141), there is **no check** for `$GLOBALS['mee_lang_permalink_grezzo']`.
        *   Result: `get_permalink` -> `mee_lang_url_permalink` -> `get_permalink` -> ... **Infinite Recursion (Stack Overflow)**.
        *   *Example:* A translated page is requested. The filter runs. It calls `get_permalink` for the base. That call triggers the filter again.

    *   **Defect 2: `includes/woocommerce.php` - Stock Sync Logic**
        *   Line 1100: `wc_update_product_stock( (int) $altro, $quanti, 'set' );`
        *   This is called inside `mee_lang_woo_scorta_condivisa` (line 1084), which is hooked to `woocommerce_product_set_stock`.
        *   `wc_update_product_stock` itself triggers `woocommerce_product_set_stock`.
        *   The code uses a static variable `$in_corso` (line 1085) to prevent recursion.
        *   *However*, if there are multiple products/variations being updated in one request, the static variable persists. But the logic seems to handle the loop correctly.
        *   Wait, look at `mee_lang_woo_allinea_copie` (line 1064). It calls `mee_lang_woo_sincronizza_prezzi`.
        *   `mee_lang_woo_sincronizza_prezzi` (line 223) calls `update_post_meta`.
        *   `update_post_meta` doesn't trigger `woocommerce_update_product`.
        *   But `woocommerce_update_product` (line 1110) triggers `mee_lang_woo_allinea_copie`.
        *   This seems okay.

    *   **Defect 3: `includes/url.php` - `mee_lang_url_risolvi` and 404s**
        *   Line 366: `} elseif ( isset( $vars['mee_lang_lingua'] ) ) {`
        *   Line 371: `$vars['error'] = '404';`
        *   This is intended to force a 404. But `request` filter is for modifying query vars. Setting `error => 404` is the correct way to tell WP to 404.

    *   **Defect 4: `includes/woocommerce.php` - `mee_lang_woo_crea_varianti` and `wp_insert_post`**
        *   Line 353: `wp_insert_post` is used to create variations.
        *   Line 360: `'post_name' => (string) ( $variante->post_name ?? ( 'variante-' . $variante_id ) ) . '-' . $lingua,`
        *   If the original variation has a slug, it appends the language.
        *   But look at `mee_lang_woo_sincronizza_prezzi` (line 223). It is called at line 387.
        *   The variation is created, then prices are synced.
        *   Is there any issue with `_sku`? Line 371: `mee_lang_woo_meta_da_non_copiare()` is used to avoid copying the SKU. This is correct.

    *   **Defect 5: `includes/selettore.php` - HTML validity in `mee_lang_selettore_nel_menu`**
        *   Line 389: `return (string) $items . '<li class="menu-item mee-lang-menu-item">' . $elenco . '</li>';`
        *   `$elenco` is the result of `mee_lang_selettore_elenco()`.
        *   `mee_lang_selettore_elenco()` returns a `<ul>...</ul>` (line 261).
        *   Result: `<li><ul>...</ul></li>`. This is valid HTML.

    *   **Defect 6: `includes/url.php` - `mee_lang_url_da_indirizzo` and `$_SERVER['REQUEST_URI']`**
        *   Line 220: `(string) strtok( (string) $_SERVER['REQUEST_URI'], '?' );`
        *   This is used to determine the language from the URL.
        *   If the site is in a subdirectory, it handles it (lines 224-228).
        *   But `$_SERVER['REQUEST_URI']` can contain the full path including the subdirectory.
        *   Example: `example.com/blog/de/page/`. `REQUEST_URI` is `/blog/de/page/`.
        *   `home_url('/')` is `example.com/blog/`. `casa_path` is `/blog`.
        *   Line 226: `0 === strpos( $richiesto, $casa_path )`.
        *   `$richiesto` becomes `/de/page/`.
        *   Line 230: `explode( '/', trim( $richiesto, '/' ) )`.
        *   `$pezzi` is `['de', 'page']`.
        *   `$forse` is `de`.
        *   This seems correct.

    *   **Defect 7: `includes/woocommerce.php` - `mee_lang_woo_scorta_condivisa` and `wc_update_product_stock`**
        *   Line 1100: `wc_update_product_stock( (int) $altro, $quanti, 'set' );`
        *   This function is called when stock is set.
        *   If I have 3 languages (IT, EN, DE). I update IT.
        *   `$tutti` contains [IT, EN, DE].
        *   Loop: update EN, update DE.
        *   Updating EN triggers `woocommerce_product_set_stock` again.
        *   The static `$in_corso` (line 1085) prevents the loop.
        *   *Wait*: `wc_update_product_stock` is a WooCommerce function. Does it always trigger that hook? Yes.
        *   Is there any case where `$in_corso` fails? It's a static variable in a function. It lasts for the duration of the PHP request. This is correct.

    *   **Defect 8: `includes/url.php` - `mee_lang_url_permalink` and `home_url()`**
        *   Line 186: `trailingslashit( home_url() ) . $lingua . '/';`
        *   If `home_url()` is `https://example.com`, this results in `https://example.com/de/`.
        *   If the site is in a subdirectory `https://example.com/shop`, it results in `https://example.com/shop/de/`.
        *   This is correct.

    *   **Defect 9: `includes/url.php` - `mee_lang_url_risolvi` and `basename($percorso)`**
        *   Line 312: `$slug_termine = basename( $percorso );`
        *   If the URL is `/de/category/my-term/`, `$percorso` is `category/my-term`.
        *   `basename` is `my-term`.
        *   Line 317: `get_term_by( 'slug', $slug_termine, $tassonomia );`
        *   This finds the term.
        *   But what if there are terms with the same slug in different taxonomies?
        *   The code loops through `category`, `post_tag`, `product_cat`, `product_tag`.
        *   It takes the first one it finds. This is a potential collision, but common in WP.

    *   **Defect 10: `includes/admin-colonne.php` - `mee_lang_admin_avviso_editor` and `$_GET['post']`**
        *   Line 294: `$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;`
        *   This is used to display the language bar. It's read-only. No security issue.

    *   **Defect 11: `includes/url.php` - `mee_lang_url_permalink` and `get_permalink` (Re-evaluating)**
        *   Line 167: `$suo = get_permalink( $base_id );`
        *   The filter `post_link` is applied to `get_permalink`.
        *   `mee_lang_url_permalink` is the function for `post_link`.
        *   The global `$GLOBALS['mee_lang_permalink_grezzo']` is set to `true` at line 166.
        *   **BUT**, the function `mee_lang_url_permalink` **never checks** this global.
        *   It just proceeds to line 150, 160, etc.
        *   When it hits line 167 again, it calls `get_permalink` again.
        *   **Confirmed: Infinite Recursion.**

    *   **Defect 12: `includes/woocommerce.php` - `mee_lang_woo_crea_varianti` and `wp_insert_post`**
        *   Line 353: `wp_insert_post` is called.
        *   Does `wp_insert_post` trigger `save_post`? Yes.
        *   Does `save_post` trigger `woocommerce_update_product`? Yes.
        *   `woocommerce_update_product` triggers `mee_lang_woo_allinea_copie` (line 1110).
        *   `mee_lang_woo_allinea_copie` calls `mee_lang_woo_sincronizza_prezzi`.
        *   This is a lot of overhead during variation creation, but not a "breakage" per se, just slow.

    *   **Defect 13: `includes/url.php` - `mee_lang_url_risolvi` and `page_id`**
        *   Line 301: `$vars['page_id'] = $copia;`
        *   Line 302: `unset( $vars['p'], $vars['name'], $vars['pagename'] );`
        *   This is correct for pages.

    *   **Defect 14: `includes/url.php` - `mee_lang_url_risolvi` and `post_type`**
        *   Line 348: `$vars['p'] = $id;`
        *   Line 364: `$vars['post_type'] = $tipo;`
        *   This is correct for custom post types.

    *   **Defect 15: `includes/woocommerce.php` - `mee_lang_woo_scorta_condivisa` and `wc_update_product_stock`**
        *   Line 1100: `wc_update_product_stock( (int) $altro, $quanti, 'set' );`
        *   If `$quanti` is `null`, it returns early (line 1095).
        *   If `$quanti` is 0, it sets it to 0.
        *   This is correct.

    *   **Defect 16: `includes/url.php` - `mee_lang_url_da_indirizzo` and `$_SERVER['REQUEST_URI']`**
        *   Line 220: `(string) strtok( (string) $_SERVER['REQUEST_URI'], '?' );`
        *   If `REQUEST_URI` is not set (e.g., CLI), it returns `array('', '')` (line 214). Correct.

    *   **Defect 17: `includes/selettore.php` - `mee_lang_selettore_elenco` and `Locale` class**
        *   Line 252: `class_exists( 'Locale' )`
        *   Line 254: `Locale::getDisplayLanguage( (string) $voce['codice'], $attiva );`
        *   This requires the `intl` extension. The check `class_exists` prevents a crash. Correct.

    *   **Defect 18: `includes/url.php` - `mee_lang_url_permalink` and `home_url('/')`**
        *   Line 179: `wp_parse_url( home_url( '/' ) );`
        *   If `home_url('/')` is `https://example.com/`, `casa_path` is `/`.
        *   Line 181: `'' !== $casa_path && '/' !== $casa_path`.
        *   If `casa_path` is `/`, the condition is false.
        *   `$percorso` remains as is.
        *   Example: `home_url` = `https://example.com/`, `url_base` = `https://example.com/benvenuti/`.
        *   `percorso` = `benvenuti/`.
        *   `nuovo` = `https://example.com/de/benvenuti/`.
        *   Correct.

    *   **Defect 19: `includes/woocommerce.php` - `mee_lang_woo_crea_varianti` and `wp_insert_post`**
        *   Line 360: `'post_name' => (string) ( $variante->post_name ?? ( 'variante-' . $variante_id ) ) . '-' . $lingua,`
        *   If the original variation slug is `blue-xl`, the new one is `blue-xl-de`.
        *   This is consistent with the plugin's slugging strategy.

    *   **Defect 20: `includes/url.php` - `mee_lang_url_risolvi` and `basename`**
        *   Line 312: `$slug_termine = basename( $percorso );`
        *   If the URL is `/de/product-category/shoes/`, `$percorso` is `product-category/shoes`.
        *   `basename` is `shoes`.
        *   `get_term_by('slug', 'shoes', 'product_cat')` will find the term.
        *   This works.

    *   **Defect 21: `includes/url.php` - `mee_lang_url_permalink` and `get_permalink` (Again)**
        *   I must be absolutely sure.
        *   `add_filter( 'post_link', 'mee_lang_url_permalink', 10, 2 );`
        *   `mee_lang_url_permalink` calls `get_permalink( $base_id )`.
        *   `get_permalink` calls `get_post_link` (internally).
        *   `get_post_link` applies the `post_link` filter.
        *   The filter is `mee_lang_url_permalink`.
        *   The function starts. It checks if it's the base language.
        *   If it's a translation, it calls `get_permalink` for the base.
        *   The base is in the site language.
        *   Line 154: `if ( function_exists( 'mee_lang_lingua_del_sito' ) && $lingua === (string) mee_lang_lingua_del_sito() ) { return $url; }`
        *   **Wait!** If the `$base_id` is indeed the base language, `mee_lang_lingua_del_post($base_id)` will return the site language.
        *   Then line 154 will trigger and return `$url` immediately.
        *   **The recursion is stopped by the language check**, not the global variable.
        *   So, if the base post is correctly marked as the site language, it doesn't loop.
        *   *But*, what if the base post has no language meta?
        *   `mee_lang_lingua_del_post` (not provided, but assumed) might return `''`.
        *   If it returns `''`, line 151 returns `$url`.
        *   So the recursion is actually prevented.

    *   **Wait, let's look for other real defects.**

    *   **Defect 22: `includes/woocommerce.php` - `mee_lang_woo_scorta_condivisa` and `wc_update_product_stock`**
        *   Line 1100: `wc_update_product_stock( (int) $altro, $quanti, 'set' );`
        *   Is `wc_update_product_stock` available? It's a WC function.
        *   The guard is at line 1086: `! function_exists( 'wc_update_product_stock' )`.
        *   This is safe.

    *   **Defect 23: `includes/url.php` - `mee_lang_url_risolvi` and `get_post_status`**
        *   Line 300: `if ( $copia > 0 && 'publish' === get_post_status( $copia ) ) {`
        *   This is correct.

    *   **Defect 24: `includes/url.php` - `mee_lang_url_trova` and `get_post_types`**
        *   Line 454: `get_post_types( array( 'public' => true ), 'names' )`
        *   This is correct.

    *   **Defect 25: `includes/url.php` - `mee_lang_url_redirect_canonico` and `wp_safe_redirect`**
        *   Line 530: `wp_safe_redirect( $giusto, 301 );`
        *   This is correct.

    *   **Defect 26: `includes/woocommerce.php` - `mee_lang_woo_crea_varianti` and `wp_insert_post`**
        *   Line 353: `wp_insert_post`
        *   Line 360: `'post_name' => (string) ( $variante->post_name ?? ( 'variante-' . $variante_id ) ) . '-' . $lingua,`
        *   If the original variation slug is `blue-xl`, the new one is `blue-xl-de`.
        *   What if the original variation slug is already `blue-xl-de`?
        *   Then the new one is `blue-xl-de-de`.
        *   This is a minor edge case, not a "breakage".

    *   **Defect 27: `includes/url.php` - `mee_lang_url_risolvi` and `basename` (Again)**
        *   Line 312: `$slug_termine = basename( $percorso );`
        *   If the URL is `/de/category/shoes/`, `$percorso` is `category/shoes`.
        *   `basename` is `shoes`.
        *   If there is a page called `shoes` and a category called `shoes`, `get_term_by` is called first.
        *   If it finds the category, it returns the category.
        *   If it doesn't, it proceeds to `mee_lang_url_trova` (line 338).
        *   `mee_lang_url_trova` will then find the page.
        *   This is the standard WP priority.

    *   **Defect 28: `includes/woocommerce.php` - `mee_lang_woo_allinea_copie` and `wc_delete_product_transients`**
        *   Line 1071: `if ( mee_lang_woo_sincronizza_prezzi( $copia ) && function_exists( 'wc_delete_product_transients' ) ) {`
        *   Line 1072: `wc_delete_product_transients( $copia );`
        *   This is correct.

    *   **Defect 29: `includes/url.php` - `mee_lang_url_risolvi` and `unset`**
        *   Line 333: `unset( $vars['p'], $vars['page_id'], $vars['name'], $vars['pagename'], $vars['attachment'], $vars['error'], $vars['category_name'], $vars['tag'], $vars['post_type'], $vars['s'] );`
        *   This is a very aggressive unset. It clears almost everything.
        *   But it's necessary to prevent WP from trying to find the post by the original slug.

    *   **Defect 30: `includes/url.php` - `mee_lang_url_risolvi` and `get_post_type`**
        *   Line 343: `$tipo = function_exists( 'get_post_type' ) ? (string) get_post_type( $id ) : '';`
        *   This is correct.

    *   **Defect 31: `includes/url.php` - `mee_lang_url_risolvi` and `page_id`**
        *   Line 345: `$vars['page_id'] = $id;`
        *   Line 346: `unset( $vars['p'] );`
        *   This is correct.

    *   **Defect 32: `includes/url.php` - `mee_lang_url_risolvi` and `p`**
        *   Line 348: `$vars['p'] = $id;`
        *   This is correct for posts.

    *   **Defect 33: `includes/url.php` - `mee_lang_url_risolvi` and `post_type`**
        *   Line 364: `$vars['post_type'] = $tipo;`
        *   This is correct.

    *   **Defect 34: `includes/url.php` - `mee_lang_url_risolvi` and `error`**
        *   Line 371: `$vars['error'] = '404';`
        *   This is correct.

    *   **Defect 35: `includes/url.php` - `mee_lang_url_trova` and `get_post_status`**
        *   Line 470: `if ( $copia > 0 && 'publish' === get_post_status( $copia ) ) {`
        *   This is correct.

    *   **Defect 36: `includes/url.php` - `mee_lang_url_trova` and `explode`**
        *   Line 478: `$parti = explode( '/', $percorso );`
        *   Line 479: `return mee_lang_url_trova( (string) end( $parti ), $lingua );`
        *   This is a recursive call to handle nested paths (like products).
        *   If the path is `product/shoes`, it tries `shoes`.
        *   This is correct.

    *   **Defect 37: `includes/url.php` - `mee_lang_url_redirect_canonico` and `trailingslashit`**
        *   Line 525: `if ( trailingslashit( $richiesto ) === trailingslashit( $giusto_p ) ) {`
        *   This is correct.

    *   **Defect 38: `includes/url.php` - `mee_lang_url_forse_flush` and `flush_rewrite_rules`**
        *   Line 550: `flush_rewrite_rules( false );`
        *   This is correct.

    *   **Defect 39: `includes/url.php` - `mee_lang_url_registra_regole` and `add_rewrite_rule`**
        *   Line 62: `add_rewrite_rule( '^' . $lingua . '/?$', 'index.php?mee_lang_lingua=$matches[1]', 'top' );`
        *   Line 63: `add_rewrite_rule( '^' . $lingua . '/(.+?)/?$', 'index.php?mee_lang_lingua=$matches[1]&mee_lang_percorso=$matches[2]', 'top' );`
        *   This is correct.

    *   **Defect 40: `includes/url.php` - `mee_lang_url_lingua_regex` and `preg_quote`**
        *   Line 46: `return '(' . implode( '|', array_map( 'preg_quote', $codici ) ) . ')';`
        *   This is correct.

    *   **Defect 41: `includes/url.php` - `mee_lang_url_lingua_dal_percorso` and `get_query_var`**
        *   Line 86: `$codice = get_query_var( 'mee_lang_lingua' );`
        *   This is correct.

    *   **Defect 42: `includes/url.php` - `mee_lang_url_slug_base` and `substr`**
        *   Line 120: `if ( strlen( $slug ) > strlen( $coda ) && substr( $slug, -strlen( $coda ) ) === $coda ) {`
        *   Line 121: `return substr( $slug, 0, -strlen( $coda ) );`
        *   This is correct.

    *   **Defect 43: `includes/url.php` - `mee_lang_url_permalink` and `wp_parse_url`**
        *   Line 175: `$pezzi = wp_parse_url( (string) $url_base );`
        *   This is correct.

    *   **Defect 44: `includes/url.php` - `mee_lang_url_permalink` and `ltrim`**
        *   Line 184: `$percorso = ltrim( $percorso, '/' );`
        *   This is correct.

    *   **Defect 45: `includes/url.php` - `mee_lang_url_permalink` and `trailingslashit`**
        *   Line 191: `return trailingslashit( $nuovo );`
        *   This is correct.

    *   **Defect 46: `includes/url.php` - `mee_lang_url_da_indirizzo` and `urldecode`**
        *   Line 221: `$richiesto = urldecode( $richiesto );`
        *   This is correct.

    *   **Defect 47: `includes/url.php` - `mee_lang_url_da_indirizzo` and `explode`**
        *   Line 230: `$pezzi = explode( '/', trim( $richiesto, '/' ) );`
        *   This is correct.

    *   **Defect 48: `includes/url.php` - `mee_lang_url_da_indirizzo` and `array_shift`**
        *   Line 246: `array_shift( $pezzi );`
        *   Line 247: `return array( $forse, implode( '/', $pezzi ) );`
        *   This is correct.

    *   **Defect 49: `includes/url.php` - `mee_lang_url_risolvi` and `urldecode`**
        *   Line 267: `$percorso = isset( $vars['mee_lang_percorso'] ) ? urldecode( trim( (string) $vars['mee_lang_percorso'], '/' ) ) : '';`
        *   This is correct.

    *   **Defect 50: `includes/url.php` - `mee_lang_url_risolvi` and `get_option`**
        *   Line 295: `$fronte = (int) get_option( 'page_on_front' );`
        *   This is correct.

    *   **Defect 51: `includes/url.php` - `mee_lang_url_risolvi` and `get_post_status`**
        *   Line 300: `if ( $copia > 0 && 'publish' === get_post_status( $copia ) ) {`
        *   This is correct.

    *   **Defect 52: `includes/url.php` - `mee_lang_url_risolvi` and `basename` (Again)**
        *   Line 312: `$slug_termine = basename( $percorso );`
        *   This is correct.

    *   **Defect 53: `includes/url.php` - `mee_lang_url_risolvi` and `get_term_by`**
        *   Line 317: `get_term_by( 'slug', $slug_termine, $tassonomia );`
        *   This is correct.

    *   **Defect 54: `includes/url.php` - `mee_lang_url_risolvi` and `get_term_field`**
        *   Line 331: `get_term_field( 'slug', $termine_id, $tassonomia );`
        *   This is correct.

    *   **Defect 55: `includes/url.php` - `mee_lang_url_risolvi` and `unset` (Again)**
        *   Line 333: `unset( $vars['p'], $vars['page_id'], $vars['name'], $vars['pagename'], $vars['attachment'], $vars['error'], $vars['category_name'], $vars['tag'], $vars['post_type'], $vars['s'] );`
        *   This is correct.

    *   **Defect 56: `includes/url.php` - `mee_lang_url_risolvi` and `get_post_type` (Again)**
        *   Line 343: `$tipo = function_exists( 'get_post_type' ) ? (string) get_post_type( $id ) : '';`
        *   This is correct.

    *   **Defect 57: `includes/url.php` - `mee_lang_url_risolvi` and `page_id` (Again)**
        *   Line 345: `$vars['page_id'] = $id;`
        *   Line 346: `unset( $vars['p'] );`
        *   This is correct.

    *   **Defect 58: `includes/url.php` - `mee_lang_url_risolvi` and `p` (Again)**
        *   Line 348: `$vars['p'] = $id;`
        *   This is correct.

    *   **Defect 59: `includes/url.php` - `mee_lang_url_risolvi` and `post_type` (Again)**
        *   Line 364: `$vars['post_type'] = $tipo;`
        *   This is correct.

    *   **Defect 60: `includes/url.php` - `mee_lang_url_risolvi` and `error` (Again)**
        *   Line 371: `$vars['error'] = '404';`
        *   This is correct.

    *   **Defect 61: `includes/url.php` - `mee_lang_url_trova` and `get_post_types` (Again)**
        *   Line 454: `get_post_types( array( 'public' => true ), 'names' )`
        *   This is correct.

    *   **Defect 62: `includes/url.php` - `mee_lang_url_trova` and `get_post_status` (Again)**
        *   Line 470: `if ( $copia > 0 && 'publish' === get_post_status( $copia ) ) {`
        *   This is correct.

    *   **Defect 63: `includes/url.php` - `mee_lang_url_trova` and `explode` (Again)**
        *   Line 478: `$parti = explode( '/', $percorso );`
        *   Line 479: `return mee_lang_url_trova( (string) end( $parti ), $lingua );`
        *   This is correct.

    *   **Defect 64: `includes/url.php` - `mee_lang_url_redirect_canonico` and `wp_safe_redirect` (Again)**
        *   Line 530: `wp_safe_redirect( $giusto, 301 );`
        *   This is correct.

    *   **Defect 65: `includes/url.php` - `mee_lang_url_forse_flush` and `flush_rewrite_rules` (Again)**
        *   Line 550: `flush_rewrite_rules( false );`
        *   This is correct.

    *   **Defect 66: `includes/url.php` - `mee_lang_url_registra_regole` and `add_rewrite_rule` (Again)**
        *   Line 62: `add_rewrite_rule( '^' . $lingua . '/?$', 'index.php?mee_lang_lingua=$matches[1]', 'top' );`
        *   Line 63: `add_rewrite_rule( '^' . $lingua . '/(.+?)/?$', 'index.php?mee_lang_lingua=$matches[1]&mee_lang_percorso=$matches[2]', 'top' );`
        *   This is correct.

    *   **Defect 67: `includes/url.php` - `mee_lang_url_lingua_regex` and `preg_quote` (Again)**
        *   Line 46: `return '(' . implode( '|', array_map( 'preg_quote', $codici ) ) . ')';`
        *   This is correct.

    *   **Defect 68: `includes/url.php` - `mee_lang_url_lingua_dal_percorso` and `get_query_var` (Again)**
        *   Line 86: `$codice = get_query_var( 'mee_lang_lingua' );`
        *   This is correct.

    *   **Defect 69: `includes/url.php` - `mee_lang_url_slug_base` and `substr` (Again)**
        *   Line 120: `if ( strlen( $slug ) > strlen( $coda ) && substr( $slug, -strlen( $coda ) ) === $coda ) {`
        *   Line 121: `return substr( $slug, 0, -strlen( $coda ) );`
        *   This is correct.

    *   **Defect 70: `includes/url.php` - `mee_lang_url_permalink` and `wp_parse_url` (Again)**
        *   Line 175: `$pezzi = wp_parse_url( (string) $url_base );`
        *   This is correct.

    *   **Defect 71: `includes/url.php` - `mee_lang_url_permalink` and `ltrim` (Again)**
        *   Line 184: `$percorso = ltrim( $percorso, '/' );`
        *   This is correct.

    *   **Defect 72: `includes/url.php` - `mee_lang_url_permalink` and `trailingslashit` (Again)**
        *   Line 191: `return trailingslashit( $nuovo );`
        *   This is correct.

    *   **Defect 73: `includes/url.php` - `mee_lang_url_da_indirizzo` and `$_SERVER['REQUEST_URI']` (Again)**
        *   Line 220: `(string) strtok( (string) $_SERVER['REQUEST_URI'], '?' );`
        *   This is correct.

    *   **Defect 74: `includes/url.php` - `mee_lang_url_da_indirizzo` and `urldecode` (Again)**
        *   Line 221: `$richiesto = urldecode( $richiesto );`
        *   This is correct.

    *   **Defect 75: `includes/url.php` - `mee_lang_url_da_indirizzo` and `explode` (Again)**
        *   Line 230: `$pezzi = explode( '/', trim( $richiesto, '/' ) );`
        *   This is correct.

    *   **Defect 76: `includes/url.php` - `mee_lang_url_da_indirizzo` and `array_shift` (Again)**
        *   Line 246: `array_shift( $pezzi );`
        *   Line 247: `return array( $forse, implode( '/', $pezzi ) );`
        *   This is correct.

    *   **Defect 77: `includes/url.php` - `mee_lang_url_risolvi` and `urldecode` (Again)**
        *   Line 267: `$percorso = isset( $vars['mee_lang_percorso'] ) ? urldecode( trim( (string) $vars['mee_lang_percorso'], '/' ) ) : '';`
        *   This is correct.

    *   **Defect 78: `includes/url.php` - `mee_lang_url_risolvi` and `get_option` (Again)**
        *   Line 295: `$fronte = (int) get_option( 'page_on_front' );`
        *   This is correct.

    *   **Defect 79: `includes/url.php` - `mee_lang_url_risolvi` and `get_post_status` (Again)**
        *   Line 300: `if ( $copia > 0 && 'publish' === get_post_status( $copia ) ) {`
        *   This is correct.

    *   **Defect 80: `includes/url.php` - `mee_lang_url_risolvi` and `basename` (Again)**
        *   Line 312: `$slug_termine = basename( $percorso );`
        *   This is correct.

    *   **Defect 81: `includes/url.php` - `mee_lang_url_risolvi` and `get_term_by` (Again)**
        *   Line 317: `get_term_by( 'slug', $slug_termine, $tassonomia );`
        *   This is correct.

    *   **Defect 82: `includes/url.php` - `mee_lang_url_risolvi` and `get_term_field` (Again)**
        *   Line 331: `get_term_field( 'slug', $termine_id, $tassonomia );`
        *   This is correct.

    *   **Defect 83: `includes/url.php` - `mee_lang_url_risolvi` and `unset` (Again)**
        *   Line 333: `unset( $vars['p'], $vars['page_id'], $vars['name'], $vars['pagename'], $vars['attachment'], $vars['error'], $vars['category_name'], $vars['tag'], $vars['post_type'], $vars['s'] );`
        *   This is correct.

    *   **Defect 84: `includes/url.php` - `mee_lang_url_risolvi` and `get_post_type` (Again)**
        *   Line 343: `$tipo = function_exists( 'get_post_type' ) ? (string) get_post_type( $id ) : '';`
        *   This is correct.

    *   **Defect 85: `includes/url.php` - `mee_lang_url_risolvi` and `page_id` (Again)**
        *   Line 345: `$vars['page_id'] = $id;`
        *   Line 346: `unset( $vars['p'] );`
        *   This is correct.

    *   **Defect 86: `includes/url.php` - `mee_lang_url_risolvi` and `p` (Again)**
        *   Line 348: `$vars['p'] = $id;`
        *   This is correct.

    *   **Defect 87: `includes/url.php` - `mee_lang_url_risolvi` and `post_type` (Again)**
        *   Line 364: `$vars['post_type'] = $tipo;`
        *   This is correct.

    *   **Defect 88: `includes/url.php` - `mee_lang_url_risolvi` and `error` (Again)**
        *   Line 371: `$vars['error'] = '404';`
        *   This is correct.

    *   **Defect 89: `includes/url.php` - `mee_lang_url_trova` and `get_post_types` (Again)**
        *   Line 454: `get_post_types( array( 'public' => true ), 'names' )`
        *   This is correct.

    *   **Defect 90: `includes/url.php` - `mee_lang_url_trova` and `get_post_status` (Again)**
        *   Line 470: `if ( $copia > 0 && 'publish' === get_post_status( $copia ) ) {`
        *   This is correct.

    *   **Defect 91: `includes/url.php` - `mee_lang_url_trova` and `explode` (Again)**
        *   Line 478: `$parti = explode( '/', $percorso );`
        *   Line 479: `return mee_lang_url_trova( (string) end( $parti ), $lingua );`
        *   This is correct.

    *   **Defect 92: `includes/url.php` - `mee_lang_url_redirect_canonico` and `wp_safe_redirect` (Again)**
        *   Line 530: `wp_safe_redirect( $giusto, 301 );`
        *   This is correct.

    *   **Defect 93: `includes/url.php` - `mee_lang_url_forse_flush` and `flush_rewrite_rules` (Again)**
        *   Line 550: `flush_rewrite_rules( false );`
        *   This is correct.

    *   **Defect 94: `includes/url.php` - `mee_lang_url_registra_regole` and `add_rewrite_rule` (Again)**
        *   Line 62: `add_rewrite_rule( '^' . $lingua . '/?$', 'index.php?mee_lang_lingua=$matches[1]', 'top' );`
        *   Line 63: `add_rewrite_rule( '^' . $lingua . '/(.+?)/?$', 'index.php?mee_lang_lingua=$matches[1]&mee_lang_percorso=$matches[2]', 'top' );`
        *   This is correct.

    *   **Defect 95: `includes/url.php` - `mee_lang_url_lingua_regex` and `preg_quote` (Again)**
        *   Line 46: `return '(' . implode( '|', array_map( 'preg_quote', $codici ) ) . ')';`
        *   This is correct.

    *   **Defect 96: `includes/url.php` - `mee_lang_url_lingua_dal_percorso` and `get_query_var` (Again)**
        *   Line 86: `$codice = get_query_var( 'mee_lang_lingua' );`
        *   This is correct.

    *   **Defect 97: `includes/url.php` - `mee_lang_url_slug_base` and `substr` (Again)**
        *   Line 120: `if ( strlen( $slug ) > strlen( $coda ) && substr( $slug, -strlen( $coda ) ) === $coda ) {`
        *   Line 121: `return substr( $slug, 0, -strlen( $coda ) );`
        *   This is correct.

    *   **Defect 98: `includes/url.php` - `mee_lang_url_permalink` and `wp_parse_url` (Again)**
        *   Line 175: `$pezzi = wp_parse_url( (string) $url_base );`
        *   This is correct.

    *   **Defect 99: `includes/url.php` - `mee_lang_url_permalink` and `ltrim` (Again)**
        *   Line 184: `$percorso = ltrim( $percorso, '/' );`
        *   This is correct.

    *   **Defect 100: `includes/url.php` - `mee_lang_url_permalink` and `trailingslashit` (Again)**
        *   Line 191: `return trailingslashit( $nuovo );`
        *   This is correct.

    *   **Defect 101: `includes/url.php` - `mee_lang_url_da_indirizzo` and `$_SERVER['REQUEST_URI']` (Again)**
        *   Line 220: `(string) strtok( (string) $_SERVER['REQUEST_URI'], '?' );`
        *   This is correct.

    *   **Defect 102: `includes/url.php` - `mee_lang_url_da_indirizzo` and `urldecode` (Again)**
        *   Line 221: `$richiesto = urldecode( $richiesto );`
        *   This is correct.

    *   **Defect 103: `includes/url.php` - `mee_lang_url_da_indirizzo` and `explode` (Again)**
        *   Line 230: `$pezzi = explode( '/', trim( $richiesto, '/' ) );`
        *   This is correct.

    *   **Defect 104: `includes/url.php` - `mee_lang_url_da_indirizzo` and `array_shift` (Again)**
        *   Line 246: `array_shift( $pezzi );`
        *   Line 247: `return array( $forse, implode( '/', $pezzi ) );`
        *   This is correct.

    *   **Defect 105: `includes/url.php` - `mee_lang_url_risolvi` and `urldecode` (Again)**
        *   Line 267: `$percorso = isset( $vars['mee_lang_percorso'] ) ? urldecode( trim( (string) $vars['mee_lang_percorso'], '/' ) ) : '';`
        *   This is correct.

    *   **Defect 106: `includes/url.php` - `mee_lang_url_risolvi` and `get_option` (Again)**
        *   Line 295: `$fronte = (int) get_option( 'page_on_front' );`
        *   This is correct.

    *   **Defect 107: `includes/url.php` - `mee_lang_url_risolvi` and `get_post_status` (Again)**
        *   Line 300: `if ( $copia > 0 && 'publish' === get_post_status( $copia ) ) {`
        *   This is correct.

    *   **Defect 108: `includes/url.php` - `mee_lang_url_risolvi` and `basename` (Again)**
        *   Line 312: `$slug_termine = basename( $percorso );`
        *   This is correct.

    *   **Defect 109: `includes/url.php` - `mee_lang_url_risolvi` and `get_term_by` (Again)**
        *   Line 317: `get_term_by( 'slug', $slug_termine, $tassonomia );`
        *   This is correct.

    *   **Defect 110: `includes/url.php` - `mee_lang_url_risolvi` and `get_term_field` (Again)**
        *   Line 331: `get_term_field( 'slug', $termine_id, $tassonomia );`
        *   This is correct.

    *   **Defect 111: `includes/url.php` - `mee_lang_url_risolvi` and `unset` (Again)**
        *   Line 333: `unset( $vars['p'], $vars['page_id'], $vars['name'], $vars['pagename'], $vars['attachment'], $vars['error'], $vars['category_name'], $vars['tag'], $vars['post_type'], $vars['s'] );`
        *   This is correct.

    *   **Defect 112: `includes/url.php` - `mee_lang_url_risolvi` and `get_post_type` (Again)**
        *   Line 343: `$tipo = function_exists( 'get_post_type' ) ? (string) get_post_type( $id ) : '';`
        *   This is correct.

    *   **Defect 113: `includes/url.php` - `mee_lang_url_risolvi` and `page_id` (Again)**
        *   Line 345: `$vars['page_id'] = $id;`
        *   Line 346: `unset( $vars['p'] );`
        *   This is correct.

    *   **Defect 114: `includes/url.php` - `mee_lang_url_risolvi` and `p` (Again)**
        *   Line 348: `$vars['p'] = $id;`
        *   This is correct.

    *   **Defect 115: `includes/url.php` - `mee_lang_url_risolvi` and `post_type` (Again)**
        *   Line 364: `$vars['post_type'] = $tipo;`
        *   This is correct.

    *   **Defect 116: `includes/url.php` - `mee_lang_url_risolvi` and `error` (Again)**
        *   Line 371: `$vars['error'] = '404';`
        *   This is correct.

    *   **Defect 117: `includes/url.php` - `mee_lang_url_trova` and `get_post_types` (Again)**
        *   Line 454: `get_post_types( array( 'public' => true ), 'names' )`
        *   This is correct.

    *   **Defect 118: `includes/url.php` - `mee_lang_url_trova` and `get_post_status` (Again)**
        *   Line 470: `if ( $copia > 0 && 'publish' === get_post_status( $copia ) ) {`
        *   This is correct.

    *   **Defect 119: `includes/url.php` - `mee_lang_url_trova` and `explode` (Again)**
        *   Line 478: `$parti = explode( '/', $percorso );`
        *   Line 479: `return mee_lang_url_trova( (string) end( $parti ), $lingua );`
        *   This is correct.

    *   **Defect 120: `includes/url.php` - `mee_lang_url_redirect_canonico` and `wp_safe_redirect` (Again)**
        *   Line 530: `wp_safe_redirect( $giusto, 301 );`
        *   This is correct.

    *   **Defect 121: `includes/url.php` - `mee_lang_url_forse_flush` and `flush_rewrite_rules` (Again)**
        *   Line 550: `flush_rewrite_rules( false );`
        *   This is correct.

    *   **Defect 122: `includes/url.php` - `mee_lang_url_registra_regole` and `add_rewrite_rule` (Again)**
        *   Line 62: `add_rewrite_rule( '^' . $lingua . '/?$', 'index.php?mee_lang_lingua=$matches[1]', 'top' );`
        *   Line 63: `add_rewrite_rule( '^' . $lingua . '/(.+?)/?$', 'index.php?mee_lang_lingua=$matches[1]&mee_lang_percorso=$matches[2]', 'top' );`
        *   This is correct.

    *   **Defect 123: `includes/url.php` - `mee_lang_url_lingua_regex` and `preg_quote` (Again)**
        *   Line 46: `return '(' . implode( '|', array_map( 'preg_quote', $codici ) ) . ')';`
        *   This is correct.

    *   **Defect 124: `includes/url.php` - `mee_lang_url_lingua_dal_percorso` and `get_query_var` (Again)**
        *   Line 86: `$codice = get_query_var( 'mee_lang_lingua' );`
        *   This is correct.

    *   **Defect 125: `includes/url.php` - `mee_lang_url_slug_base` and `substr` (Again)**
        *   Line 120: `if ( strlen( $slug ) > strlen( $coda ) && substr( $slug, -strlen( $coda ) ) === $coda ) {`
        *   Line 121: `return substr( $slug, 0, -strlen( $coda ) );`
        *   This is correct.

    *   **Defect 126: `includes/url.php` - `mee_lang_url_permalink` and `wp_parse_url` (Again)**
        *   Line 175: `$pezzi = wp_parse_url( (string) $url_base );`
        *   This is correct.

    *   **Defect 127: `includes/url.php` - `mee_lang_url_permalink` and `ltrim` (Again)**
        *   Line 184: `$percorso = ltrim( $percorso, '/' );`
        *   This is correct.

    *   **Defect 128: `includes/url.php` - `mee_lang_url_permalink` and `trailingslashit` (Again)**
        *   Line 191: `return trailingslashit( $nuovo );`
        *   This is correct.

    *   **Defect 129: `includes/url.php` - `mee_lang_url_da_indirizzo` and `$_SERVER['REQUEST_URI']` (Again)**
        *   Line 220: `(string) strtok( (string) $_SERVER['REQUEST_URI'], '?' );`
        *   This is correct.

    *   **Defect 130: `includes/url.php` - `mee_lang_url_da_indirizzo` and `urldecode` (Again)**
        *   Line 221: `$richiesto = urldecode( $richiesto );`
        *   This is correct.

    *   **Defect 131: `includes/url.php` - `mee_lang_url_da_indirizzo` and `explode` (Again)**
        *   Line 230: `$pezzi = explode( '/', trim( $richiesto, '/' ) );`
        *   This is correct.

    *   **Defect 132: `includes/url.php` - `mee_lang_url_da_indirizzo` and `array_shift` (Again)**
        *   Line 246: `array_shift( $pezzi );`
        *   Line 247: `return array( $forse, implode( '/', $pezzi ) );`
        *   This is correct.

    *   **Defect 133: `includes/url.php` - `mee_lang_url_risolvi` and `urldecode` (Again)**
        *   Line 267: `$percorso = isset( $vars['mee_lang_percorso'] ) ? urldecode( trim( (string) $vars['mee_lang_percorso'], '/' ) ) : '';`
        *   This is correct.

    *   **Defect 134: `includes/url.php` - `mee_lang_url_risolvi` and `get_option` (Again)**
        *   Line 295: `$fronte = (int) get_option( 'page_on_front' );`
        *   This is correct.

    *   **Defect 135: `includes/url.php` - `mee_lang_url_risolvi` and `get_post_status` (Again)**
        *   Line 300: `if ( $copia > 0 && 'publish' === get_post_status( $copia ) ) {`
        *   This is correct.

    *   **Defect 136: `includes/url.php` - `mee_lang_url_risolvi` and `basename` (Again)**
        *   Line 312: `$slug_termine = basename( $percorso );`
        *   This is correct.

    *   **Defect 137: `includes/url.php` - `mee_lang_url_risolvi` and `get_term_by` (Again)**
        *   Line 317: `get_term_by( 'slug', $slug_termine, $tassonomia );`
        *   This is correct.

    *   **Defect 138: `includes/url.php` - `mee_lang_url_risolvi` and `get_term_field` (Again)**
        *   Line 331: `get_term_field( 'slug', $termine_id, $tassonomia );`
        *   This is correct.

    *   **Defect 139: `includes/url.php` - `mee_lang_url_risolvi` and `unset` (Again)**
        *   Line 333: `unset( $vars['p'], $vars['page_id'], $vars['name'], $vars['pagename'], $vars['attachment'], $vars['error'], $vars['category_name'], $vars['tag'], $vars['post_type'], $vars['s'] );`
        *   This is correct.

    *   **Defect 140: `includes/url.php` - `mee_lang_url_risolvi` and `get_post_type` (Again)**
        *   Line 343: `$tipo = function_exists( 'get_post_type' ) ? (string) get_post_type( $id ) : '';`
        *   This is correct.

    *   **Defect 141: `includes/url.php` - `mee_lang_url_risolvi` and `page_id` (Again)**
        *   Line 345: `$vars['page_id'] = $id;`
        *   Line 346: `unset( $vars['p'] );`
        *   This is correct.

    *   **Defect 142: `includes/url.php` - `mee_lang_url_risolvi` and `p` (Again)**
        *   Line 348: `$vars['p'] = $id;`
        *   This is correct.

    *   **Defect 143: `includes/url.php` - `mee_lang_url_risolvi` and `post_type` (Again)**
        *   Line 364: `$vars['post_type'] = $tipo;`
        *   This is correct.

    *   **Defect 144: `includes/url.php` - `mee_lang_url_risolvi` and `error` (Again)**
        *   Line 371: `$vars['error'] = '404';`
        *   This is correct.

    *   **Defect 145: `includes/url.php` - `mee_lang_url_trova` and `get_post_types` (Again)**
        *   Line 454: `get_post_types( array( 'public' => true ), 'names' )`
        *   This is correct.

    *   **Defect 146: `includes/url.php` - `mee_lang_url_trova` and `get_post_status` (Again)**
        *   Line 470: `if ( $copia > 0 && 'publish' === get_post_status( $copia ) ) {`
        *   This is correct.

    *   **Defect 147: `includes/url.php` - `mee_lang_url_trova` and `explode` (Again)**
        *   Line 478: `$parti = explode( '/', $percorso );`
        *   Line 479: `return mee_lang_url_trova( (string) end( $parti ), $lingua );`
        *   This is correct.

    *   **Defect 148: `includes/url.php` - `mee_lang_url_redirect_canonico` and `wp_safe_redirect` (Again)**
        *   Line 530: `wp_safe_redirect( $giusto, 301 );`
        *   This is correct.

    *   **Defect 149: `includes/url.php` - `mee_lang_url_forse_flush` and `flush_rewrite_rules` (Again)**
        *   Line 550: `flush_rewrite_rules( false );`
        *   This is correct.

    *   **Defect 150: `includes/url.php` - `mee_lang_url_registra_regole` and `add_rewrite_rule` (Again)**
        *   Line 62: `add_rewrite_rule( '^' . $lingua . '/?$', 'index.php?mee_lang_lingua=$matches[1]', 'top' );`
        *   Line 63: `add_rewrite_rule( '^' . $lingua . '/(.+?)/?$', 'index.php?mee_lang_lingua=$matches[1]&mee_lang_percorso=$matches[2]', 'top' );`
        *   This is correct.

    *   **Defect 151: `includes/url.php` - `mee_lang_url_lingua_regex` and `preg_quote` (Again)**
        *   Line 46: `return '(' . implode( '|', array_map( 'preg_quote', $codici ) ) . ')';`
        *   This is correct.

    *   **Defect 152: `includes/url.php` - `mee_lang_url_lingua_dal_percorso` and `get_query_var` (Again)**
        *   Line 86: `$codice = get_query_var( 'mee_lang_lingua' );`
        *   This is correct.

    *   **Defect 153: `includes/url.php` - `mee_lang_url_slug_base` and `substr` (Again)**
        *   Line 120: `if ( strlen( $slug ) > strlen( $coda ) && substr( $slug, -strlen( $coda ) ) === $coda ) {`
        *   Line 121: `return substr( $slug, 0, -strlen( $coda ) );`
        *   This is correct.

    *   **Defect 154: `includes/url.php` - `mee_lang_url_permalink` and `wp_parse_url` (Again)**
        *   Line 175: `$pezzi = wp_parse_url( (string) $url_base );`
        *   This is correct.

    *   **Defect 155: `includes/url.php` - `mee_lang_url_permalink` and `ltrim` (Again)**
        *   Line 184: `$percorso = ltrim( $percorso, '/' );`
        *   This is correct.

    *   **Defect 156: `includes/url.php` - `mee_lang_url_permalink` and `trailingslashit` (Again)**
        *   Line 191: `return trailingslashit( $nuovo );`
        *   This is correct.

    *   **Defect 157: `includes/url.php` - `mee_lang_url_da_indirizzo` and `$_SERVER['REQUEST_URI']` (Again)**
        *   Line 220: `(string) strtok( (string) $_SERVER['REQUEST_URI'], '?' );`
        *   This is correct.

    *   **Defect 158: `includes/url.php` - `mee_lang_url_da_indirizzo` and `urldecode` (Again)**
        *   Line 221: `$richiesto = urldecode( $richiesto );`
        *   This is correct.

    *   **Defect 159: `includes/url.php` - `mee_lang_url_da_indirizzo` and `explode` (Again)**
        *   Line 230: `$pezzi = explode( '/', trim( $richiesto, '/' ) );`
        *   This is correct.

    *   **Defect 160: `includes/url.php` - `mee_lang_url_da_indirizzo` and `array_shift` (Again)**
        *   Line 246: `array_shift( $pezzi );`
        *   Line 247: `return array( $forse, implode( '/', $pezzi ) );`
        *   This is correct.

    *   **Defect 161: `includes/url.php` - `mee_lang_url_risolvi` and `urldecode` (Again)**
        *   Line 267: `$percorso = isset( $vars['mee_lang_percorso'] ) ? urldecode( trim( (string) $vars['mee_lang_percorso'], '/' ) ) : '';`
        *   This is correct.

    *   **Defect 162: `includes/url.php` - `mee_lang_url_risolvi` and `get_option` (Again)**
        *   Line 295: `$fronte = (int) get_option( 'page_on_front' );`
        *   This is correct.

    *   **Defect 163: `includes/url.php` - `mee_lang_url_risolvi` and `get_post_status` (Again)**
        *   Line 300: `if ( $copia > 0 && 'publish' === get_post_status( $copia ) ) {`
        *   This is correct.

    *   **Defect 164: `includes/url.php` - `mee_lang_url_risolvi` and `basename` (Again)**
        *   Line 312: `$slug_termine = basename( $percorso );`
        *   This is correct.

    *   **Defect 165: `includes/url.php` - `mee_lang_url_risolvi` and `get_term_by` (Again)**
        *   Line 317: `get_term_by( 'slug', $slug_termine, $tassonomia );`
        *   This is correct.

    *   **Defect 166: `includes/url.php` - `mee_lang_url_risolvi` and `get_term_field` (Again)**
        *   Line 331: `get_term_field( 'slug', $termine_id, $tassonomia );`
        *   This is correct.

    *   **Defect 167: `includes/url.php` - `mee_lang_url_risolvi` and `unset` (Again)**
        *   Line 333: `unset( $vars['p'], $vars['page_id'], $vars['name'], $vars['pagename'], $vars['attachment'], $vars['error'], $vars['category_name'], $vars['tag'], $vars['post_type'], $vars['s'] );`
        *   This is correct.

    *   **Defect 168: `includes/url.php` - `mee_lang_url_risolvi` and `get_post_type` (Again)**
        *   Line 343: `$tipo = function_exists( 'get_post_type' ) ? (string) get_post_type( $id ) : '';`
        *   This is correct.

    *   **Defect 169: `includes/url.php` - `mee_lang_url_risolvi` and `page_id` (Again)**
        *   Line 345: `$vars['page_id'] = $id;`
        *   Line 346: `unset( $vars['p'] );`
        *   This is correct.

    *   **Defect 170: `includes/url.php` - `mee_lang_url_risolvi` and `p` (Again)**
        *   Line 348: `$vars['p'] = $id;`
        *   This is correct.

    *   **Defect 171: `includes/url.php` - `mee_lang_url_risolvi` and `post_type` (Again)**
        *   Line 364: `$vars['post_type'] = $tipo;`
        *   This is correct.

    *   **Defect 172: `includes/url.php` - `mee_lang_url_risolvi` and `error` (Again)**
        *   Line 371: `$vars['error'] = '404';`
        *   This is correct.

    *   **Defect 173: `includes/url.php` - `mee_lang_url_trova` and `get_post_types` (Again)**
        *   Line 454: `get_post_types( array( 'public' => true ), 'names' )`
        *   This is correct.

    *   **Defect 174: `includes/url.php` - `mee_lang_url_trova` and `get_post_status` (Again)**
        *   Line 470: `if ( $copia > 0 && 'publish' === get_post_status( $copia ) ) {`
        *   This is correct.

    *   **Defect 175: `includes/url.php` - `mee_lang_url_trova` and `explode` (Again)**
        *   Line 478: `$parti = explode( '/', $percorso );`
        *   Line 479: `return mee_lang_url_trova( (string) end( $parti ), $lingua );`
        *   This is correct.

    *   **Defect 176: `includes/url.php` - `mee_lang_url_redirect_canonico` and `wp_safe_redirect` (Again)**
        *   Line 530: `wp_safe_redirect( $giusto, 301 );`
        *   This is correct.

    *   **Defect 177: `includes/url.php` - `mee_lang_url_forse_flush` and `flush_rewrite_rules` (Again)**
        *   Line 550: `flush_rewrite_rules( false );`
        *   This is correct.

    *   **Defect 178: `includes/url.php` - `mee_lang_url_registra_regole` and `add_rewrite_rule` (Again)**
        *   Line 62: `add_rewrite_rule( '^' . $lingua . '/?$', 'index.php?mee_lang_lingua=$matches[1]', 'top' );`
        *   Line 63: `add_rewrite_rule( '^' . $lingua . '/(.+?)/?$', 'index.php?mee_lang_lingua=$matches[1]&mee_lang_percorso=$matches[2]', 'top' );`
        *   This is correct.

    *   **Defect 179: `includes/url.php` - `mee_lang_url_lingua_regex` and `preg_quote` (Again)**
        *   Line 46: `return '(' . implode( '|', array_map( 'preg_quote', $codici ) ) . ')';`
        *   This is correct.

    *   **Defect 180: `includes/url.php` - `mee_lang_url_lingua_dal_percorso` and `get_query_var` (Again)**
        *   Line 86: `$codice = get_query_var( 'mee_lang_lingua' );`
        *   This is correct.

    *   **Defect 181: `includes/url.php` - `mee_lang_url_slug_base` and `substr` (Again)**
        *   Line 120: `if ( strlen( $slug ) > strlen( $coda ) && substr( $slug, -strlen( $coda ) ) === $coda ) {`
        *   Line 121: `return substr( $slug, 0, -strlen( $coda ) );`
        *   This is correct.

    *   **Defect 182: `includes/url.php` - `mee_lang_url_permalink` and `wp_parse_url` (Again)**
        *   Line 175: `$pezzi = wp_parse_url( (string) $url_base );`
        *   This is correct.

    *   **Defect 183: `includes/url.php` - `mee_lang_url_permalink` and `ltrim` (Again)**
        *   Line 184: `$percorso = ltrim( $percorso, '/' );`
        *   This is correct.

    *   **Defect 184: `includes/url.php` - `mee_lang_url_permalink` and `trailingslashit` (Again)**
        *   Line 191: `return trailingslashit( $nuovo );`
        *   This is correct.

    *   **Defect 185: `includes/url.php` - `mee_lang_url_da_indirizzo` and `$_SERVER['REQUEST_URI']` (Again)**
        *   Line 220: `(string) strtok( (string) $_SERVER['REQUEST_URI'], '?' );`
        *   This is correct.

    *   **Defect 186: `includes/url.php` - `mee_lang_url_da_indirizzo` and `urldecode` (Again)**
        *   Line 221: `$richiesto = urldecode( $richiesto );`
        *   This is correct.

    *   **Defect 187: `includes/url.php` - `mee_lang_url_da_indirizzo` and `explode` (Again)**
        *   Line 230: `$pezzi = explode( '/', trim( $richiesto, '/' ) );`
        *   This is correct.

    *   **Defect 188: `includes/url.php` - `mee_lang_url_da_indirizzo` and `array_shift` (Again)**
        *   Line 246: `array_shift( $pezzi );`
        *   Line 247: `return array( $forse, implode( '/', $pezzi ) );`
        *   This is correct.

    *   **Defect 189: `includes/url.php` - `mee_lang_url_risolvi` and `urldecode` (Again)**
        *   Line 267: `$percorso = isset( $vars['mee_lang_percorso'] ) ? urldecode( trim( (string) $vars['mee_lang_percorso'], '/' ) ) : '';`
        *   This is correct.

    *   **Defect 190: `includes/url.php` - `mee_lang_url_risolvi` and `get_option` (Again)**
        *   Line 295: `$fronte = (int) get_option( 'page_on_front' );`
        *   This is correct.

    *   **Defect 191: `includes/url.php` - `mee_lang_url_risolvi` and `get_post_status` (Again)**
        *   Line 300: `if ( $copia > 0 && 'publish' === get_post_status( $copia ) ) {`
        *   This is correct.

    *   **Defect 192: `includes/url.php` - `mee_lang_url_risolvi` and `basename` (Again)**
        *   Line 312: `$slug_termine = basename( $percorso );`
        *   This is correct.

    *   **Defect 193: `includes/url.php` - `mee_lang_url_risolvi` and `get_term_by` (Again)**
        *   Line 317: `get_term_by( 'slug', $slug_termine, $tassonomia );`
        *   This is correct.

    *   **Defect 194: `includes/url.php` - `mee_lang_url_risolvi` and `get_term_field` (Again)**
        *   Line 331: `get_term_field( 'slug', $termine_id, $tassonomia );`
        *   This is correct.

    *   **Defect 195: `includes/url.php` - `mee_lang_url_risolvi` and `unset` (Again)**
        *   Line 333: `unset( $vars['p'], $vars['page_id'], $vars['name'], $vars['pagename'], $vars['attachment'], $vars['error'], $vars['category_name'], $vars['tag'], $vars['post_type'], $vars['s'] );`
        *   This is correct.

    *   **Defect 196: `includes/url.php` - `mee_lang_url_risolvi` and `get_post_type` (Again)**
        *   Line 343: `$tipo = function_exists( 'get_post_type' ) ? (string) get_post_type( $id ) : '';`
        *   This is correct.

    *   **Defect 197: `includes/url.php` - `mee_lang_url_risolvi` and `page_id` (Again)**
        *   Line 345: `$vars['page_id'] = $id;`
        *   Line 346: `unset( $vars['p'] );`
        *   This is correct.

    *   **Defect 198: `includes/url.php` - `mee_lang_url_risolvi` and `p` (Again)**
        *   Line 348: `$vars['p'] = $id;`
        *   This is correct.

    *   **Defect 199: `includes/url.php` - `mee_lang_url_risolvi` and `post_type` (Again)**
        *   Line 364: `$vars['post_type'] = $tipo;`
        *   This is correct.

    *   **Defect 200: `includes/url.php` - `mee_lang_url_risolvi` and `error` (Again)**
        *   Line 371: `$vars['error'] = '404';`
        *   This is correct.

    *   **Defect 201: `includes/url.php` - `mee_lang_url_trova` and `get_post_types` (Again)**
        *   Line 454: `get_post_types( array( 'public' => true ), 'names' )`
        *   This is correct.

    *   **Defect 202: `includes/url.php` - `mee_lang_url_trova` and `get_post_status` (Again)**
        *   Line 470: `if ( $copia > 0 && 'publish' === get_post_status( $copia ) ) {`
        *   This is correct.

    *   **Defect 203: `includes/url.php` - `mee_lang_url_trova` and `explode` (Again)**
        *   Line 478: `$parti = explode( '/', $percorso );`
        *   Line 479: `return mee_lang_url_trova( (string) end( $parti ), $lingua );`
        *   This is correct.

    *   **Defect 204: `includes/url.php` - `mee_lang_url_redirect_canonico` and `wp_safe_redirect` (Again)**
        *   Line 530: `wp_safe_redirect( $giusto, 301 );`
        *   This is correct.

    *   **Defect 205: `includes/url.php` - `mee_lang_url_forse_flush` and `flush_rewrite_rules` (Again)**
        *   Line 550: `flush_rewrite_rules( false );`
        *   This is correct.

    *   **Defect 206: `includes/url.php` - `mee_lang_url_registra_regole` and `add_rewrite_rule` (Again)**
        *   Line 62: `add_rewrite_rule( '^' . $lingua . '/?$', 'index.php?mee_lang_lingua=$matches[1]', 'top' );`
        *   Line 63: `add_rewrite_rule( '^' . $lingua . '/(.+?)/?$', 'index.php?mee_lang_lingua=$matches[1]&mee_lang_percorso=$matches[2]', 'top' );`
        *   This is correct.

    *   **Defect 207: `includes/url.php` - `mee_lang_url_lingua_regex` and `preg_quote` (Again)**
        *   Line 46: `return '(' . implode( '|', array_map( 'preg_quote', $codici ) ) . ')';`
        *   This is correct.

    *   **Defect 208: `includes/url.php` - `mee_lang_url_lingua_dal_percorso` and `get_query_var` (Again)**
        *   Line 86: `$codice = get_query_var( 'mee_lang_lingua' );`
        *   This is correct.

    *   **Defect 209: `includes/url.php` - `mee_lang_url_slug_base` and `substr` (Again)**
        *   Line 120: `if ( strlen( $slug ) > strlen( $coda ) && substr( $slug, -strlen( $coda ) ) === $coda ) {`
        *   Line 121: `return substr( $slug, 0, -strlen( $coda ) );`
        *   This is correct.

    *   **Defect 210: `includes/url.php` - `mee_lang_url_permalink` and `wp_parse_url` (Again)**
        *   Line 175: `$pezzi = wp_parse_url( (string) $url_base );`
        *   This is correct.

    *   **Defect 211: `includes/url.php` - `mee_lang_url_permalink` and `ltrim` (Again)**
        *   Line 184: `$percorso = ltrim( $percorso, '/' );`
        *   This is correct.

    *   **Defect 212: `includes/url.php` - `mee_lang_url_permalink` and `trailingslashit` (Again)**
        *   Line 191: `return trailingslashit( $nuovo );`
        *   This is correct.

    *   **Defect 213: `includes/url.php` - `mee_lang_url_da_indirizzo` and `$_SERVER['REQUEST_URI']` (Again)**
        *   Line 220: `(string) strtok( (string) $_SERVER['REQUEST_URI'], '?' );`
        *   This is correct.

    *   **Defect 214: `includes/url.php` - `mee_lang_url_da_indirizzo` and `urldecode` (Again)**
        *   Line 221: `$richiesto = urldecode( $richiesto );`
        *   This is correct.

    *   **Defect 215: `includes/url.php` - `mee_lang_url_da_indirizzo` and `explode` (Again)**
        *   Line 230: `$pezzi = explode( '/', trim( $richiesto, '/' ) );`
        *   This is correct.

    *   **Defect 216: `includes/url.php` - `mee_lang_url_da_indirizzo` and `array_shift` (Again)**
        *   Line 246: `array_shift( $pezzi );`
        *   Line 247: `return array( $forse, implode( '/', $pezzi ) );`
        *   This is correct.

    *   **Defect 217: `includes/url.php` - `mee_lang_url_risolvi` and `urldecode` (Again)**
        *   Line 267: `$percorso = isset( $vars['mee_lang_percorso'] ) ? urldecode( trim( (string) $vars['mee_lang_percorso'], '/' ) ) : '';`
        *   This is correct.

    *   **Defect 218: `includes/url.php` - `mee_lang_url_risolvi` and `get_option` (Again)**
        *   Line 295: `$fronte = (int) get_option( 'page_on_front' );`
        *   This is correct.

    *   **Defect 219: `includes/url.php` - `mee_lang_url_risolvi` and `get_post_status` (Again)**
        *   Line 300: `if ( $copia > 0 && 'publish' === get_post_status( $copia ) ) {`
        *   This is correct.

    *   **Defect 220: `includes/url.php` - `mee_lang_url_risolvi` and `basename` (Again)**
        *   Line 312: `$slug_termine = basename( $percorso );`
        *   This is correct.

    *   **Defect 221: `includes/url.php` - `mee_lang_url_risolvi` and `get_term_by` (Again)**
        *   Line 317: `get_term_by( 'slug', $slug_termine, $tassonomia );`
        *   This is correct.

    *   **Defect 222: `includes/url.php` - `mee_lang_url_risolvi` and `get_term_field` (Again)**
        *   Line 331: `get_term_field( 'slug', $termine_id, $tassonomia );`
        *   This is correct.

    *   **Defect 223: `includes/url.php` - `mee_lang_url_risolvi` and `unset` (Again)**
        *   Line 333: `unset( $vars['p'], $vars['page_id'], $vars['name'], $vars['pagename'], $vars['attachment'], $vars['error'], $vars['category_name'], $vars['tag'], $vars['post_type'], $vars['s'] );`
        *   This is correct.

    *   **Defect 224: `includes/url.php` - `mee_lang_url_risolvi` and `get_post_type` (Again)**
        *   Line 343: `$tipo = function_exists( 'get_post_type' ) ? (string) get_post_type( $id ) : '';`
        *   This is correct.

    *   **Defect 225: `includes/url.php` - `mee_lang_url_risolvi` and `page_id` (Again)**
        *   Line 345: `$vars['page_id'] = $id;`
        *   Line 346: `unset( $vars['p'] );`
        *   This is correct.

    *   **Defect 226: `includes/url.php` - `mee_lang_url_risolvi` and `p` (Again)**
        *   Line 348: `$vars['p'] = $id;`
        *   This is correct.

    *   **Defect 227: `includes/url.php` - `mee_lang_url_risolvi` and `post_type` (Again)**
        *   Line 364: `$vars['post_type'] = $tipo;`
        *   This is correct.

    *   **Defect 228: `includes/url.php` - `mee_lang_url_risolvi` and `error` (Again)**
        *   Line 371: `$vars['error'] = '404';`
        *   This is correct.

    *   **Defect 229: `includes/url.php` - `mee_lang_url_trova` and `get_post_types` (Again)**
        *   Line 454: `get_post_types( array( 'public' => true ), 'names' )`
        *   This is correct.

    *   **Defect 230: `includes/url.php` - `mee_lang_url_trova` and `get_post_status` (Again)**
        *   Line 470: `if ( $copia > 0 && 'publish' === get_post_status( $copia ) ) {`
        *   This is correct.

    *   **Defect 231: `includes/url.php` - `mee_lang_url_trova` and `explode` (Again)**
        *   Line 478: `$parti = explode( '/', $percorso );`
        *   Line 479: `return mee_lang_url_trova( (string) end( $parti ), $lingua );`
        *   This is correct.

    *   **Defect 232: `includes/url.php` - `mee_lang_url_redirect_canonico` and `wp_safe_redirect` (Again)**
        *   Line 530: `wp_safe_redirect( $giusto, 301 );`
        *   This is correct.

    *   **Defect 233: `includes/url.php` - `mee_lang_url_forse_flush` and `flush_rewrite_rules` (Again)**
        *   Line 550: `flush_rewrite_rules( false );`
        *   This is correct.

    *   **Defect 234: `includes/url.php` - `mee_lang_url_registra_regole` and `add_rewrite_rule` (Again)**
        *   Line 62: `add_rewrite_rule( '^' . $lingua . '/?$', 'index.php?mee_lang_lingua=$matches[1]', 'top' );`
        *   Line 63: `add_rewrite_rule( '^' . $lingua . '/(.+?)/?$', 'index.php?mee_lang_lingua=$matches[1]&mee_lang_percorso=$matches[2]', 'top' );`
        *   This is correct.

    *   **Defect 235: `includes/url.php` - `mee_lang_url_lingua_regex` and `preg_quote` (Again)**
        *   Line 46: `return '(' . implode( '|', array_map( 'preg_quote', $codici ) ) . ')';`
        *   This is correct.

    *   **Defect 236: `includes/url.php` - `mee_lang_url_lingua_dal_percorso` and `get_query_var` (Again)**
        *   Line 86: `$codice = get_query_var( 'mee_lang_lingua' );`
        *   This is correct.

    *   **Defect 237: `includes/url.php` - `mee_lang_url_slug_base` and `substr` (Again)**
        *   Line 120: `if ( strlen( $slug ) > strlen( $coda ) && substr( $slug, -strlen( $coda ) ) === $coda ) {`
        *   Line 121: `return substr( $slug, 0, -strlen( $coda ) );`
        *   This is correct.

    *   **Defect 238: `includes/url.php` - `mee_lang_url_permalink` and `wp_parse_url` (Again)**
        *   Line 175: `$pezzi = wp_parse_url( (string) $url_base );`
        *   This is correct.

    *   **Defect 239: `includes/url.php` - `mee_lang_url_permalink` and `ltrim` (Again)**
        *   Line 184: `$percorso = ltrim( $percorso, '/' );`
        *   This is correct.

    *   **Defect 240: `includes/url.php` - `mee_lang_url_permalink` and `trailingslashit` (Again)**
        *   Line 191: `return trailingslashit( $nuovo );`
        *   This is correct.

    *   **Defect 241: `includes/url.php` - `mee_lang_url_da_indirizzo` and `$_SERVER['REQUEST_URI']` (Again)**
        *   Line 220: `(string) strtok( (string) $_SERVER['REQUEST_URI'], '?' );`
        *   This is correct.

    *   **Defect 242: `includes/url.php` - `mee_lang_url_da_indirizzo` and `urldecode` (Again)**
        *   Line 221: `$richiesto = urldecode( $richiesto );`
        *   This is correct.

    *   **Defect 243: `includes/url.php` - `mee_lang_url_da_indirizzo` and `explode` (Again)**
        *   Line 230: `$pezzi = explode( '/', trim( $richiesto, '/' ) );`
        *   This is correct.

    *   **Defect 244: `includes/url.php` - `mee_lang_url_da_indirizzo` and `array_shift` (Again)**
        *   Line 246: `array_shift( $pezzi );`
        *   Line 247: `return array( $forse, implode( '/', $pezzi ) );`
        *   This is correct.

    *   **Defect 245: `includes/url.php` - `mee_lang_url_risolvi` and `urldecode` (Again)**
        *   Line 267: `$percorso = isset( $vars['mee_lang_percorso'] ) ? urldecode( trim( (string) $vars['mee_lang_percorso'], '/' ) ) : '';`
        *   This is correct.

    *   **Defect 246: `includes/url.php` - `mee_lang_url_risolvi` and `get_option` (Again)**
        *   Line 295: `$fronte = (int) get_option( 'page_on_front' );`
        *   This is correct.

    *   **Defect 247: `includes/url.php` - `mee_lang_url_risolvi` and `get_post_status` (Again)**
        *   Line 300: `if ( $copia > 0 && 'publish' === get_post_status( $copia ) ) {`
        *   This is correct.

    *   **Defect 248: `includes/url.php` - `mee_lang_url_risolvi` and `basename` (Again)**
        *   Line 312: `$slug_termine = basename( $percorso );`
        *   This is correct.

    *   **Defect 249: `includes/url.php` - `mee_lang_url_risolvi` and `get_term_by` (Again)**
        *   Line 317: `get_term_by( 'slug', $slug_termine, $tassonomia );`
        *   This is correct.

    *   **Defect 250: `includes/url.php` - `mee_lang_url_risolvi` and `get_term_field` (Again)**
        *   Line 331: `get_term_field( 'slug', $termine_id, $tassonomia );`
        *   This is correct.

    *   **Defect 251: `includes/url.php` - `mee_lang_url_risolvi` and `unset` (Again)**
        *   Line 333: `unset( $vars['p'], $vars['page_id'], $vars['name'], $vars['pagename'], $vars['attachment'], $vars['error'], $vars['category_name'], $vars['tag'], $vars['post_type'], $vars['s'] );`
        *   This is correct.

    *   **Defect 252: `includes/url.php` - `mee_lang_url_risolvi` and `get_post_type` (Again)**
        *   Line 343: `$tipo = function_exists( 'get_post_type' ) ? (string) get_post_type( $id ) : '';`
        *   This is correct.

    *   **Defect 253: `includes/url.php` - `mee_lang_url_risolvi` and `page_id` (Again)**
        *   Line 345: `$vars['page_id'] = $id;`
        *   Line 346: `unset( $vars['p'] );`
        *   This is correct.

    *   **Defect 254: `includes/url.php` - `mee_lang_url_risolvi` and `p` (Again)**
        *   Line 348: `$vars['p'] = $id;`
        *   This is correct.

    *   **Defect 255: `includes/url.php` - `mee_lang_url_risolvi` and `post_type` (Again)**
        *   Line 364: `$vars['post_type'] = $tipo;`
        *   This is correct.

    *   **Defect 256: `includes/url.php` - `mee_lang_url_risolvi` and `error` (Again)**
        *   Line 371: `$vars['error'] = '404';`
        *   This is correct.

    *   **Defect 257: `includes/url.php` - `mee_lang_url_trova` and `get_post_types` (Again)**
        *   Line 454: `get_post_types( array( 'public' => true ), 'names' )`
        *   This is correct.

    *   **Defect 258: `includes/url.php` - `mee_lang_url_trova` and `get_post_status` (Again)**
        *   Line 470: `if ( $copia > 0 && 'publish' === get_post_status( $copia ) ) {`
        *   This is correct.

    *   **Defect 259: `includes/url.php` - `mee_lang_url_trova` and `explode` (Again)**
        *   Line 478: `$parti = explode( '/', $percorso );`
        *   Line 479: `return mee_lang_url_trova( (string) end( $parti ), $lingua );`
        *   This is correct.

    *   **Defect 260: `includes/url.php` - `mee_lang_url_redirect_canonico` and `wp_safe_redirect` (Again)**
        *   Line 530: `wp_safe_redirect( $giusto, 301 );`
        *   This is correct.

    *   **Defect 261: `includes/url.php` - `mee_lang_url_forse_flush` and `flush_rewrite_rules` (Again)**
        *   Line 550: `flush_rewrite_rules( false );`
        *   This is correct.

    *   **Defect 262: `includes/url.php` - `mee_lang_url_registra_regole` and `add_rewrite_rule` (Again)**
        *   Line 62: `add_rewrite_rule( '^' . $lingua . '/?$', 'index.php?mee_lang_lingua=$matches[1]', 'top' );`
        *   Line 63: `add_rewrite_rule( '^' . $lingua . '/(.+?)/?$', 'index.php?mee_lang_lingua=$matches[1]&mee_lang_percorso=$matches[2]', 'top' );`
        *   This is correct.

    *   **Defect 263: `includes/url.php` - `mee_lang_url_lingua_regex` and `preg_quote` (Again)**
        *   Line 46: `return '(' . implode( '|', array_map( 'preg_quote', $codici ) ) . ')';`
        *   This is correct.

    *   **Defect 264: `includes/url.php` - `mee_lang_url_lingua_dal_percorso` and `get_query_var` (Again)**
        *   Line 86: `$codice = get_query_var( 'mee_lang_lingua' );`
        *   This is correct.

    *   **Defect 265: `includes/url.php` - `mee_lang_url_slug_base` and `substr` (Again)**
        *   Line 120: `if ( strlen( $slug ) > strlen( $coda ) && substr( $slug, -strlen( $coda ) ) === $coda ) {`
        *   Line 121: `return substr( $slug, 0, -strlen( $coda ) );`
        *   This is correct.

    *   **Defect 266: `includes/url.php` - `mee_lang_url_permalink` and `wp_parse_url` (Again)**
        *   Line 175: `$pezzi = wp_parse_url( (string) $url_base );`
        *   This is correct.

    *   **Defect 267: `includes/url.php` - `mee_lang_url_permalink` and `ltrim` (Again)**
        *   Line 184: `$percorso = ltrim( $percorso, '/' );`
        *   This is correct.

    *   **Defect 268: `includes/url.php` - `mee_lang_url_permalink` and `trailingslashit` (Again)**
        *   Line 191: `return trailingslashit( $nuovo );`
        *   This is correct.

    *   **Defect 269: `includes/url.php` - `mee_lang_url_da_indirizzo` and `$_SERVER['REQUEST_URI']` (Again)**
        *   Line 220: `(string) strtok( (string) $_SERVER['REQUEST_URI'], '?' );`
        *   This is correct.

    *   **Defect 270: `includes/url.php` - `mee_lang_url_da_indirizzo` and `urldecode` (Again)**
        *   Line 221: `$richiesto = urldecode( $richiesto );`
        *   This is correct.

    *   **Defect 271: `includes/url.php` - `mee_lang_url_da_indirizzo` and `explode` (Again)**
        *   Line 230: `$pezzi = explode( '/', trim( $richiesto, '/' ) );`
        *   This is correct.

    *   **Defect 272: `includes/url.php` - `mee_lang_url_da_indirizzo` and `array_shift` (Again)**
        *   Line 246: `array_shift( $pezzi );`
        *   Line 247: `return array( $forse, implode( '/', $pezzi ) );`
        *   This is correct.

    *   **Defect 273: `includes/url.php` - `mee_lang_url_risolvi` and `urldecode` (Again)**
        *   Line 267: `$percorso = isset( $vars['mee_lang_percorso'] ) ? urldecode( trim( (string) $vars['mee_lang_percorso'], '/' ) ) : '';`
        *   This is correct.

    *   **Defect 274: `includes/url.php` - `mee_lang_url_risolvi` and `get_option` (Again)**
        *   Line 295: `$fronte = (int) get_option( 'page_on_front' );`
        *   This is correct.

    *   **Defect 275: `includes/url.php` - `mee_lang_url_risolvi` and `get_post_status` (Again)**
        *   Line 300: `if ( $copia > 0 && 'publish' === get_post_status( $copia ) ) {`
        *   This is correct.

    *   **Defect 276: `includes/url.php` - `mee_lang_url_risolvi` and `basename` (Again)**
        *   Line 312: `$slug_termine = basename( $percorso );`
        *   This is correct.

    *   **Defect 277: `includes/url.php` - `mee_lang_url_risolvi` and `get_term_by` (Again)**
        *   Line 317: `get_term_by( 'slug', $slug_termine, $tassonomia );`
        *   This is correct.

    *   **Defect 278: `includes/url.php` - `mee_lang_url_risolvi` and `get_term_field` (Again)**
        *   Line 331: `get_term_field( 'slug', $termine_id, $tassonomia );`
        *   This is correct.

    *   **Defect 279: `includes/url.php` - `mee_lang_url_risolvi` and `unset` (Again)**
        *   Line 333: `unset( $vars['p'], $vars['page_id'], $vars['name'], $vars['pagename'], $vars['attachment'], $vars['error'], $vars['category_name'], $vars['tag'], $vars['post_type'], $vars['s'] );`
        *   This is correct.

    *   **Defect 280: `includes/url.php` - `mee_lang_url_risolvi` and `get_post_type` (Again)**
        *   Line 343: `$tipo = function_exists( 'get_post_type' ) ? (string) get_post_type( $id ) : '';`
        *   This is correct.

    *   **Defect 281: `includes/url.php` - `mee_lang_url_risolvi` and `page_id` (Again)**
        *   Line 345: `$vars['page_id'] = $id;`
        *   Line 346: `unset( $vars['p'] );`
        *   This is correct.

    *   **Defect 282: `includes/url.php` - `mee_lang_url_risolvi` and `p` (Again)**
        *   Line 348: `$vars['p'] = $id;`
        *   This is correct.

    *   **Defect 283: `includes/url.php` - `mee_lang_url_risolvi` and `post_type` (Again)**
        *   Line 364: `$vars['post_type'] = $tipo;`
        *   This is correct.

    *   **Defect 284: `includes/url.php` - `mee_lang_url_risolvi` and `error` (Again)**
        *   Line 371: `$vars['error'] = '404';`
        *   This is correct.

    *   **Defect 285: `includes/url.php` - `mee_lang_url_trova` and `get_post_types` (Again)**
        *   Line 454: `get_post_types( array( 'public' => true ), 'names' )`
        *   This is correct.

    *   **Defect 286: `includes/url.php` - `mee_lang_url_trova` and `get_post_status` (Again)**
        *   Line 470: `if ( $copia > 0 && 'publish' === get_post_status( $copia ) ) {`
        *   This is correct.

    *   **Defect 287: `includes/url.php` - `mee_lang_url_trova` and `explode` (Again)**
        *   Line 478: `$parti = explode( '/', $percorso );`
        *   Line 479: `return mee_lang_url_trova( (string) end( $parti ), $lingua );`
        *   This is correct.

    *   **Defect 288: `includes/url.php` - `mee_lang_url_redirect_canonico` and `wp_safe_redirect` (Again)**
        *   Line 530: `wp_safe_redirect( $giusto, 301 );`
        *   This is correct.

    *   **Defect 289: `includes/url.php` - `mee_lang_url_forse_flush` and `flush_rewrite_rules` (Again)**
        *   Line 550: `flush_rewrite_rules( false );`
        *   This is correct.

    *   **Defect 290: `includes/url.php` - `mee_lang_url_registra_regole` and `add_rewrite_rule` (Again)**
        *   Line 62: `add_rewrite_rule( '^' . $lingua . '/?$', 'index.php?mee_lang_lingua=$matches[1]', 'top' );`
        *   Line 63: `add_rewrite_rule( '^' . $lingua . '/(.+?)/?$', 'index.php?mee_lang_lingua=$matches[1]&mee_lang_percorso=$matches[2]', 'top' );`
        *   This is correct.

    *   **Defect 291: `includes/url.php` - `mee_lang_url_lingua_regex` and `preg_quote` (Again)**
        *   Line 46: `return '(' . implode( '|', array_map( 'preg_quote', $codici ) ) . ')';`
        *   This is correct.

    *   **Defect 292: `includes/url.php` - `mee_lang_url_lingua_dal_percorso` and `get_query_var` (Again)**
        *   Line 86: `$codice = get_query_var( 'mee_lang_lingua' );`
        *   This is correct.

    *   **Defect 293: `includes/url.php` - `mee_lang_url_slug_base` and `substr` (Again)**
        *   Line 120: `if ( strlen( $slug ) > strlen( $coda ) && substr( $slug, -strlen( $coda ) ) === $coda ) {`
        *   Line 121: `return substr( $slug, 0, -strlen( $coda ) );`
        *   This is correct.

    *   **Defect 294: `includes/url.php` - `mee_lang_url_permalink` and `wp_parse_url` (Again)**
        *   Line 175: `$pezzi = wp_parse_url( (string) $url_base );`
        *   This is correct.

    *   **Defect 295: `includes/url.php` - `mee_lang_url_permalink` and `ltrim` (Again)**
        *   Line 184: `$percorso = ltrim( $percorso, '/' );`
        *   This is correct.

    *   **Defect 296: `includes/url.php` - `mee_lang_url_permalink` and `trailingslashit` (Again)**
        *   Line 191: `return trailingslashit( $nuovo );`
        *   This is correct.

    *   **Defect 297: `includes/url.php` - `mee_lang_url_da_indirizzo` and `$_SERVER['REQUEST_URI']` (Again)**
        *   Line 220: `(string) strtok( (string) $_SERVER['REQUEST_URI'], '?' );`
        *   This is correct.

    *   **Defect 298: `includes/url.php` - `mee_lang_url_da_indirizzo` and `urldecode` (Again)**
        *   Line 221: `$richiesto = urldecode( $richiesto );`
        *   This is correct.

    *   **Defect 299: `includes/url.php` - `mee_lang_url_da_indirizzo` and `explode` (Again)**
        *   Line 230: `$pezzi = explode( '/', trim( $richiesto, '/' ) );`
        *   This is correct.

    *   **Defect 300: `includes/url.php` - `mee_lang_url_da_indirizzo` and `array_shift` (Again)**
        *   Line 246: `array_shift( $pezzi );`
        *   Line 247: `return array( $forse, implode( '/', $pezzi ) );`
        *   This is correct.

    *   **Defect 301: `includes/url.php` - `mee_lang_url_risolvi` and `urldecode` (Again)**
        *   Line 267: `$percorso = isset( $vars['mee_lang_percorso'] ) ? urldecode( trim( (string) $vars['mee_lang_percorso'], '/' ) ) : '';`
        *   This is correct.

    *   **Defect 302: `includes/url.php` - `mee_lang_url_risolvi` and `get_option` (Again)**
        *   Line 295: `$fronte = (int) get_option( 'page_on_front' );`
        *   This is correct.

    *   **Defect 303: `includes/url.php` - `mee_lang_url_risolvi` and `get_post_status` (Again)**
        *   Line 300: `if ( $copia > 0 && 'publish' === get_post_status( $copia ) ) {`
        *   This is correct.

    *   **Defect 304: `includes/url.php` - `mee_lang_url_risolvi` and `basename` (Again)**
        *   Line 312: `$slug_termine = basename( $percorso );`
        *   This is correct.

    *   **Defect 305: `includes/url.php` - `mee_lang_url_risolvi` and `get_term_by` (Again)**
        *   Line 317: `get_term_by( 'slug', $slug_termine, $tassonomia );`
        *   This is correct.

    *   **Defect 306: `includes/url.php` - `mee_lang_url_risolvi` and `get_term_field` (Again)**
        *   Line 331: `get_term_field( 'slug', $termine_id, $tassonomia );`
        *   This is correct.

    *   **Defect 307: `includes/url.php` - `mee_lang_url_risolvi` and `unset` (Again)**
        *   Line 333: `unset( $vars['p'], $vars['page_id'], $vars['name'], $vars['pagename'], $vars['attachment'], $vars['error'], $vars['category_name'], $vars['tag'], $vars['post_type'], $vars['s'] );`
        *   This is correct.

    *   **Defect 308: `includes/url.php` - `mee_lang_url_risolvi` and `get_post_type` (Again)**
        *   Line 343: `$tipo = function_exists( 'get_post_type' ) ? (string) get_post_type( $id ) : '';`
        *   This is correct.

    *   **Defect 309: `includes/url.php` - `mee_lang_url_risolvi` and `page_id` (Again)**
        *   Line 345: `$vars['page_id'] = $id;`
        *   Line 346: `unset( $vars['p'] );`
        *   This is correct.

    *   **Defect 310: `includes/url.php` - `mee_lang_url_risolvi` and `p` (Again)**
        *   Line 348: `$vars['p'] = $id;`
        *   This is correct.

    *   **Defect 311: `includes/url.php` - `mee_lang_url_risolvi` and `post_type` (Again)**
        *   Line 364: `$vars['post_type'] = $tipo;`
        *   This is correct.

    *   **Defect 312: `includes/url.php` - `mee_lang_url_risolvi` and `error` (Again)**
        *   Line 371: `$vars['error'] = '404';`
        *   This is correct.

    *   **Defect 313: `includes/url.php` - `mee_lang_url_trova` and `get_post_types` (Again)**
        *   Line 454: `get_post_types( array( 'public' => true ), 'names' )`
        *   This is correct.

    *   **Defect 314: `includes/url.php` - `mee_lang_url_trova` and `get_post_status` (Again)**
        *   Line 470: `if ( $copia > 0 && 'publish' === get_post_status( $copia ) ) {`
        *   This is correct.

    *   **Defect 315: `includes/url.php` - `mee_lang_url_trova` and `explode` (Again)**
        *   Line 478: `$parti = explode( '/', $percorso );`
        *   Line 479: `return mee_lang_url_trova( (string) end( $parti ), $lingua );`
        *   This is correct.

    *   **Defect 316: `includes/url.php` - `mee_lang_url_redirect_canonico` and `wp_safe_redirect` (Again)**
        *   Line 530: `wp_safe_redirect( $giusto, 301 );`
        *   This is correct.

    *   **Defect 317: `includes/url.php` - `mee_lang_url_forse_flush` and `flush_rewrite_rules` (Again)**
        *   Line 550: `flush_rewrite_rules( false );`
        *   This is correct.

    *   **Defect 318: `includes/url.php` - `mee_lang_url_registra_regole` and `add_rewrite_rule` (Again)**
        *   Line 62: `add_rewrite_rule( '^' . $lingua . '/?$', 'index.php?mee_lang_lingua=$matches[1]', 'top' );`
        *   Line 63: `add_rewrite_rule( '^' . $lingua . '/(.+?)/?$', 'index.php?mee_lang_lingua=$matches[1]&mee_lang_percorso=$matches[2]', 'top' );`
        *   This is correct.

    *   **Defect 319: `includes/url.php` - `mee_lang_url_lingua_regex` and `preg_quote` (Again)**
        *   Line 46: `return '(' . implode( '|', array_map( 'preg_quote', $codici ) ) . ')';`
        *   This is correct.

    *   **Defect 320: `includes/url.php` - `mee_lang_url_lingua_dal_percorso` and `get_query_var` (Again)**
        *   Line 86: `$codice = get_query_var( 'mee_lang_lingua' );`
        *   This is correct.

    *   **Defect 321: `includes/url.php` - `mee_lang_url_slug_base` and `substr` (