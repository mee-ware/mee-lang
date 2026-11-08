# Guide to mee-lang

For those installing the plugin on their WordPress site. Panel entries are
quoted as they appear in the plugin.

## 1. What it does

mee-lang translates the site into multiple languages by creating, for each page, a **real WordPress page**: same content, same editor, separate addresses (`/en/...`).
It's not a "real-time" translator that hides text: what visitors see is a real post, which Google indexes and can be manually corrected like any other page.

Three things that change compared to other plugins:

- The WooCommerce store is included, even in the free plan (site + one language);
- Each language has its own title, description, and photo alt text, with hreflang and
  structured data for search;
- After an import from another plugin, mee-lang **checks** translations and
  proposes corrections (see point 6).

## 2. Installation and first languages

1. Plugins > Add New > Upload Plugin, choose the zip, Install, Activate.
2. The **mee-lang** menu opens. The first tab is **Languages**.
3. In "Add language" choose the language to be added alongside the site's language and
   press "Add language".

The free plan covers the site's language plus one. With the paid plan
(mee-lang Pro component) you can add other languages.

## 3. The six tabs

- **Languages**: which languages are present, which is the site's language, the
  language switcher (where to display it: menu, at the bottom of the page, dropdown).
- **Translate**: the work. "Create copies of everything that's missing" prepares a
  draft copy for each page, post, and product; "Have the text translated by the
  provider chosen in Settings" translates (requires the client's API key).
- **Shop**: settings for WooCommerce (products, variations, categories, cart,
  checkout, order emails).
- **SEO**: title, meta description, and photo alt text, language by language, with
  character counters.
- **Import**: used only once, when migrating from WPML, Polylang, or another
  plugin (point 7).
- **Settings**: translation provider, API key, glossary, switcher.

**Basic rule:** the translated copy is created as a **draft**. The plugin never publishes anything on its own: it's published when you've reviewed the page.

## 4. Translating a page

- From the **Translate** tab for everything at once (work progresses in blocks:
  you can close the page, and it resumes when you return).
- With "Create copy" on a single page, then write the translation
  in the normal editor: below the original is the translated language window,
  side-by-side, with photos in place.
- Manually, without an API key: the translation is written in the editor and costs nothing.

## 5. The Shop (WooCommerce)

Translated products are real products, linked to the original:

- **the SKU is never copied** (WooCommerce requires it to be unique): it's read
  from the original;
- prices and availability are kept aligned; a price manually entered in the translated product will no longer be affected;
- translated variations are children of the translated product and are not duplicated by re-translating;
- product categories and tags are translated as real terms of the same taxonomy.

Interface labels ("Add to cart", "Availability") are WooCommerce text, not content: they are translated with the WordPress/WooCommerce Italian language file, not with mee-lang.

## 6. Post-import check ("Correct this" / "Leave as is")

After an import, mee-lang re-reads translation groups and shows what's wrong.
Each issue has **a sentence explaining why** and two options: "Correct this"
and "Leave as is". Nothing is changed until you make a choice.

The four cases:

1. **Wrong group**: "There are pages in the wrong group; it's advisable to move them.
   Do you want me to correct it?" — typical of imports, when a "Reservieren" page
   ends up attached to the Home instead of "Prenota".
2. **Missing language**: "In the group for … a language is missing that other groups
   have. Do you want me to correct it?"
3. **Untranslated page**: "The page … appears untranslated: it shows the wrong language.
   Do you want me to correct it?"
4. **Page with two languages**: "The page … contains multiple languages (…): Google requires
   only one language per page. It's advisable to separate it into one page per language." Here the
   button is "Create a page per language" and the pages are created as drafts.

"Correct this" rewrites the links between pages (or creates drafts, in the fourth case). It does not delete the original and does not publish anything.

## 7. Importing from WPML, Polylang, and others

**The first step is always Import.** If there are no translation languages yet, each tab will state this at the top, with a button leading here: first import, then translate and correct.

**The old plugin is NOT deactivated first.** WPML (or Polylang...) remains **ACTIVE**,
install and activate mee-lang, press **Import** and wait for the progress bar.
At the end of the import, mee-lang deactivates WPML automatically and activates its switcher. If WPML is manually deactivated before the import, the pages will not yet have the mee-lang language and the site will show all languages together (happened on breedartstudios.net on 5/11/2026).

In the **Import** tab, mee-lang recognizes the present plugins and shows "Let's see what would be imported": number of groups, pages, terms, and languages, **before** writing anything.

- You can import: WPML, Polylang, TranslatePress, qTranslate-XT, WPGlobus,
  Bogo, Falang, Sublanguage, MultilingualPress, and files exported from Weglot
  (CSV/XLIFF).
- mee-lang **adopts** already translated pages, it doesn't recreate them: it only writes its three
  meta fields. Sources are never deleted.
- At the end of the import, the old plugin **is deactivated automatically** (not uninstalled).
- If something goes wrong, **"Undo import"** restores things to how they were and
  reactivates the old plugin.
- "Stop import" interrupts the work midway.

## 8. SEO per language
- Each language has its own URL and hreflang tags, **only for languages that
  actually exist** (no ghost tags).
- The **SEO** tab manages title, meta description, and image alt text per language, with
  a character counter; if an SEO plugin is already active, mee-lang passes its
  texts to it, without placing a second meta description on the same page.
- Structured data (JSON-LD) to tell Google and AI assistants which page is
  the translation of which.

## 9. Frequently Asked Questions

**Is a subscription required?** No for two languages. Other languages require the
mee-lang Pro add-on (one site, lifetime license). The translation provider key
belongs to the client, or translations can be done manually.

**If I