# Proposta scheda wordpress.org: mee-lang

Stato: PROPOSTA. readme.txt NON modificato. Da approvare prima di toccarlo.

## 1. Regole (con fonte)

- **Tag: massimo 5.** Fonte: https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/ (Guideline 12: "use of over 5 tags total, blackhat SEO, and keyword stuffing").
- **Tag ripetuti o keyword stuffing vietati.** Stessa fonte, Guideline 12: "Repetitive use of a tag or specific term is considered to be keyword stuffing, and is not permitted."
- **Nome e slug: niente termini di altri prodotti come primo termine.** Fonte: Guideline 17: "The use of trademarks or other projects as the sole or initial term of a plugin slug is prohibited", e "we will not permit a slug to begin with another product's term".
- **Concorrenti non nei tag.** Fonte: Guideline 12: "related products may be used in tags but not competitors". Quindi WPML non puo' stare nei tag, e "wpml alternative" come tag non e' ammesso.
- **Limite della Short Description (150 caratteri).** NON VERIFICATO in questa sessione: la pagina readme della documentazione e' troppo lunga per il recupero e la sezione non e' stata letta. Il limite va controllato sulla pagina prima della pubblicazione.

## 2. Cosa ho verificato nel codice (grep su includes/ e mee-lang.php)

| Affermazione | Prova nel codice |
|---|---|
| hreflang su ogni pagina, x-default sull'originale | includes/hreflang.php:26 (`hreflang="x-default"`) |
| Fornitori di traduzione | includes/traduttore.php:57-100: manuale, groq, openrouter, openai, ollama, deepl, google |
| Import da WPML e Polylang | includes/import.php, includes/lettori-wpml.php, includes/lettori-polylang.php |
| WooCommerce | includes/woocommerce.php, includes/woocommerce-negozio.php |
| SEO per lingua (titolo, descrizione, alt) | includes/seo.php (funzioni `mee_lang_meta_seo`, `mee_lang_meta_alt_immagine`) |
| Tabella cache con dbDelta | includes/memoria.php:23 |
| Solo wp_remote_post, niente eval | includes/traduttore.php:26, 545, 559 |

Non ho verificato l'intero comportamento di ogni voce (solo la presenza del codice). Prima di pubblicare va fatta la prova sul sito.

## 3. Problema attuale

- Tag attuali: `multilingual, translation, hreflang, woocommerce, wpml`. **Viola la regola: "wpml" e' un nome di concorrente nei tag.** Va tolto.
- Frase breve attuale (104 caratteri): "Translate your site into multiple languages, with hreflang on every page and WooCommerce included."

## 4. Proposta: prima e dopo

### Nome del plugin (titolo)

| Attuale | Proposto |
|---|---|
| mee-lang | mee-lang (invariato) |

Motivo: aggiungere "multilingual" o "translation" al titolo sarebbe keyword stuffing e rischia il rifiuto. Il titolo resta il nome del prodotto. Le parole chiave vanno nella Short Description e nei tag. Cambiare il nome e' una decisione del titolare: non la propongo.

### Tag (massimo 5)

| Attuale (5 tag, uno vietato) | Proposto |
|---|---|
| multilingual | multilingual |
| translation | translation |
| hreflang | hreflang |
| woocommerce | woocommerce |
| wpml (VIETATO: concorrente) | seo |

"woocommerce multilingual" non e' un tag: i tag sono parole singole, e "woocommerce" gia' copre la parte WooCommerce. Il termine "wpml alternative" non puo' essere tag. Va nella descrizione lunga (sezione "Description"), senza usare il nome nel titolo o nei tag. Anche li' e' una zona grigia: il consiglio e' di scrivere "alternative to paid multilingual plugins" senza fare il nome del concorrente nelle prime righe.

### Short Description (limite 150 caratteri)

| Attuale (104 caratteri) | Proposto |
|---|---|
| Translate your site into multiple languages, with hreflang on every page and WooCommerce included. | Multilingual translation for WordPress and WooCommerce: hreflang on every page, linked translated copies, your own translation API key. |

Conteggio: la proposta e' di 135 caratteri (contati con python3). Ricontare prima di consegnare.

## 5. Parole chiave: NON MISURATE

Le parole "multilingual", "translation", "woocommerce multilingual", "wpml alternative" NON sono state misurate con Ubersuggest. La regola del progetto dice di misurare prima di scegliere titoli e descrizioni. Da fare prima dell'approvazione (keyword_overview per le quattro frasi, locId 2380 Italia e 2840 USA).

## 6. Da decidere (titolare)

1. Approvi i tag proposti (sostituzione di "wpml" con "seo").
2. Approvi la Short Description proposta, dopo il conteggio dei caratteri.
3. Decida se "wpml alternative" resta nella Description lunga (zona grigia, vedi sopra).
4. Autorizzi la misura Ubersuggest prima di scegliere le parole.

Nessuna modifica a readme.txt e' stata fatta. Nessuna pubblicazione.
