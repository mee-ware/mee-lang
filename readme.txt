=== mee-lang ===
Contributors: meetable
Tags: multilingual, multilingua, traduzioni, hreflang, woocommerce, wpml
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Traduci il sito in piu' lingue, con hreflang su tutte le pagine e WooCommerce compreso.

== Description ==

mee-lang e' il plugin multilingue che sta sul tuo sito. Nessun server nostro in mezzo: le pagine, le traduzioni e la chiave API restano tue.

Fa una cosa sola e la fa bene: **copia la pagina nella lingua che scegli, la collega all'originale e dice a Google quale pagina e' in quale lingua**.

= Cosa fa =

* **hreflang su tutte le pagine del sito**, con `x-default` sull'originale. Esce solo la lingua tradotta davvero: nessun hreflang fantasma.
* **Copie collegate**: la pagina tradotta e' una pagina vera di WordPress, non un doppione finto. La modifichi con l'editor che usi gia'.
* **WooCommerce dentro**: prodotti, categorie, carrello, cassa e account seguono la lingua della pagina. Il negozio non si compra a parte.
* **Le lingue le decidi tu**: quante ne vuoi, quali vuoi. La lingua del sito e' l'originale e non si tocca.
* **Tre modi di tradurre, che convivono**: a mano dentro il pannello, con un fornitore di traduzione collegato via API, oppure tutte e due (una lingua a mano, una automatica, una frase corretta a mano che nessuno ritocca piu').
* **Importa da WPML e Polylang**: chi ha gia' un sito multilingue non rifa' niente a mano. Le pagine tradotte si adottano dove sono, la fonte non si cancella mai.
* **Testi SEO per lingua**: titolo, descrizione e alt delle immagini, uno per ogni lingua, con i contatori dei caratteri.

= Come traduce =

Il pannello ha un elenco di fornitori e tu scegli il tuo. La chiave API e' tua e resta tua: non passa da nessun server nostro.

Fornitori pronti: Groq, OpenRouter, OpenAI, DeepL, Google Translate, un modello locale con Ollama, oppure "solo a mano". L'elenco e' filtrabile, quindi se domani ne vuoi un altro si aggiunge senza toccare il plugin.

Tre promesse che il plugin mantiene davvero:

1. Una frase gia' tradotta non si paga due volte: prima si guarda in memoria, e se la traduzione c'e' non parte nessuna chiamata di rete.
2. Una traduzione scritta a mano non si tocca mai, nemmeno premendo "rifai".
3. La chiave API non si stampa e non finisce nei log, nemmeno nei messaggi di errore.

= Com'e' fatto dentro (per chi mette le mani nel codice) =

mee-lang usa i post nativi di WordPress e i suoi meta. Nessun dato tuo vive in una tabella nostra.

* Una relazione e' un gruppo di post, tenuto in tre meta: `mee_lang` (la lingua del post), `mee_lang_base` (l'originale del gruppo), `mee_lang_gruppo` (lingua => ID delle copie).
* La memoria delle traduzioni e' una **cache**: una tabella sola, creata con `dbDelta`. Se sparisce non si perde nessuna traduzione, si rifa'.
* Il front-end non aspetta mai una chiamata di rete: le stringhe di WooCommerce si leggono dalla memoria locale.
* Tutte le funzioni hanno il prefisso `mee_lang_`, nessuna classe, nessun `eval`, nessun `curl` scritto a mano (solo `wp_remote_post`).

= Funzioni e filtri principali =

Per chi vuole usare mee-lang dal proprio codice:

* `mee_lang_lingue_attive()` le lingue accese sul sito, in ordine, con la lingua del sito per prima.
* `mee_lang_lingua_corrente()` la lingua della pagina che si sta guardando.
* `mee_lang_url_lingua( $url, $lingua )` l'indirizzo della stessa pagina in un'altra lingua, o stringa vuota se non c'e'.
* `mee_lang_links_traduzioni( $post_id )` tutti gli indirizzi delle traduzioni di un post, lingua per lingua.
* `mee_lang_traduci_testo( $testo, $da, $a )` traduce una frase passando da memoria, glossario e fornitore, in quest'ordine.
* `mee_lang_nome_nativo( $codice )` il nome della lingua nella lingua stessa (Deutsch), da usare davanti al visitatore.
* `mee_lang_nome_tradotto( $codice )` il nome della lingua in italiano (Tedesco), da usare nel pannello di amministrazione.

Filtri: `mee_lang_lingue_attive`, `mee_lang_lingue_disponibili`, `mee_lang_fornitori`, `mee_lang_nomi_tradotti`, `mee_lang_lingue_base`, `mee_lang_locale_varianti`.

= mee-lang e WPML, i numeri veri =

| | mee-lang | WPML |
|---|---|---|
| Prezzo per il webshop | compreso, da 0 EUR | solo dal piano da 99 EUR/anno |
| Tabelle proprie nel database | 1, ed e' una cache | almeno cinque (icl_*) |
| Dove stanno le traduzioni | nei post di WordPress | in tabelle proprie |
| Fornitore di traduzione | lo scegli tu, la chiave e' tua | il suo |
| Import da WPML | si | non serve |
| hreflang | si, con x-default | si |
| Se disinstalli | le pagine tradotte restano | le traduzioni seguono il plugin |

Il plugin non e' ancora pubblicato su wordpress.org: questa e' la scheda con cui si presenta.

== Installation ==

1. Carica la cartella `mee-lang` dentro `wp-content/plugins`.
2. Attiva il plugin dal menu Plugin.
3. Vai su mee-lang, scheda Lingue, e aggiungi le lingue in cui vuoi tradurre.
4. Se vuoi tradurre in automatico, vai su Impostazioni, scegli il fornitore e incolla la tua chiave API. Se preferisci scrivere a mano, lascia "Solo a mano".
5. Vai su Traduci e premi il pulsante: le copie si creano e il lavoro va avanti da solo.

All'attivazione il plugin non crea pagine, non tocca i tuoi contenuti e non chiama nessun server. Scrive due opzioni e prepara la sua tabella di cache.

== Frequently Asked Questions ==

= Serve un abbonamento? =

No. Il plugin sta sul tuo sito e la chiave del fornitore di traduzione e' tua. Se scegli "Solo a mano" non paghi niente a nessuno.

= Le traduzioni restano mie se disinstallo? =

Si. Le pagine tradotte sono pagine vere di WordPress e restano dove sono. Quello che sparisce e' solo la cache del plugin.

= Posso tradurre una frase a mano e lasciare il resto automatico? =

Si, ed e' il modo in cui il plugin e' pensato. Una traduzione scritta a mano non viene mai sovrascritta.

= Il negozio WooCommerce si paga a parte? =

No, il negozio e' dentro.

= Posso importare le traduzioni che ho gia' fatto con WPML o Polylang? =

Si. mee-lang legge i gruppi che esistono gia' e scrive solo i suoi meta. La fonte non si cancella: la spegni tu quando hai controllato che e' tutto a posto.

== Changelog ==

= 0.1.0 =

Prima versione. Motore hreflang, copie collegate, pannello a sei schede (Lingue, Traduci, Negozio, SEO, Importa, Impostazioni), fornitori di traduzione con la chiave del cliente, WooCommerce dentro, import da WPML e Polylang.
