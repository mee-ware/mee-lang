# Verdetto di qwen (qwen/qwen3.8-max-prime)

gettoni in entrata: 9183 | in uscita: 2934 | secondi: 34 | tentativo: 1

---

# Verdetto su mee-lang

## 1. Verdetto secco

**No, oggi non siete innovativi abbastanza per essere il numero uno.** Siete innovativi *abbastanza per essere interessanti*, che è diverso. Il motore hreflang funziona (PIANO.md riga 6: "scheletro + motore hreflang funzionante"), l'approccio "adotta, non ricrea" è intelligente, la memoria traduzioni con protezione del testo a mano è una scelta giusta. Ma siete uno scheletro con un buon cervello e senza muscoli. Il numero uno deve funzionare su un sito vero con Elementor, ACF, un tema commerciale e 200 prodotti WooCommerce dal giorno uno. Voi oggi non ci siete. L'innovazione c'è, la copertura no.

---

## 2. Funzioni MINIME del numero uno (senza cui nessuno cambia)

| Funzione | mee-lang ce l'ha? | Note |
|---|---|---|
| hreflang + x-default su tutte le superfici | ✅ Sì | PIANO.md riga 113-119, da allargare a tassonomie |
| Copie collegate come post veri | ✅ Sì | |
| URL per lingua (/de/pagina) | ✅ Sì | |
| Traduzione automatica con chiave del cliente | ✅ Sì | |
| Memoria traduzioni (no doppio pagamento) | ✅ Sì | readme.txt riga 37 |
| Testo a mano mai sovrascritto | ✅ Sì | readme.txt riga 38 |
| Avviso "lingua sospetta" | ✅ Sì | DOLORI riga 17 |
| Import da WPML/Polylang senza cancellare | ✅ Sì | PIANO.md riga 18-23 |
| SEO per lingua (title, desc, alt) | ✅ Sì | |
| WooCommerce base (prodotti, varianti) | ✅ Sì | |
| Selettore lingue (widget/shortcode) | ✅ Sì | |
| **Traduzione voci di menu** | ❌ No | PIANO.md "MANCA" |
| **Traduzione stringhe di temi e plugin (gettext)** | ❌ No | Solo WooCommerce, non il resto |
| **Compatibilità Elementor** | ❌ No | DOLORI riga 19-23 dice che è la lamentela #1 |
| **Compatibilità altri page builder (Divi, Bricks, Breakdance)** | ❌ No | |
| **Traduzione termini/categorie/tag** | ❌ No | PIANO.md riga 45-46: "NON si importa in questo giro" |
| **Compatibilità ACF / campi personalizzati** | ❌ No | DOLORI riga 48 lo cita come punto dove la gente si arena |
| **Compatibilità Yoast/RankMath per sitemap multilingua** | ❌ Non menzionato | |
| **Email WooCommerce tradotte** | ❌ Incerto | PIANO.md lo mette con il punto interrogativo |
| **Slug tradotti (URL della pagina tradotta diverso dall'originale)** | ❌ Non menzionato | WPML lo fa, è atteso |
| **Redirect automatici (browser language detection)** | ❌ Non menzionato | |
| **Compatibilità con cache (WP Rocket, W3TC, LiteSpeed)** | ❌ Non menzionato | |
| **Licenza e attivazione** | ❌ No | PIANO.md riga 171: "da fare" |
| **Pubblicazione su wordpress.org** | ❌ No | readme.txt riga 76: "not yet published" |

**Conteggio: 11 sì, 13 no/incerto.** Siete sotto il 50% delle funzioni minime.

---

## 3. Le 5 idee VERAMENTE nuove

| # | Idea | Chi la fa già? | Difficoltà (giorni) | Peso nella scelta |
|---|---|---|---|---|
| 1 | **Motore "lingua sospetta"**: blocco che avvisa "questo pezzo è rimasto in italiano" prima di pubblicare. Non è un controllo ortografico, è un controllo di *coerenza linguistica* per blocco. | Non lo so con certezza. TranslatePress ha un indicatore visivo ma non un blocco attivo. WPML no. | 5-8 giorni (il motore c'è già, va reso visibile nell'editor con un pannello chiaro) | **Alto.** Risolve il dolore #1 documentato in DOLORI riga 8-17. La gente perde traduzioni e non se ne accorge. |
| 2 | **Contesto visivo con foto della pagina mentre si traduce**: il traduttore vede lo screenshot/anteprima della pagina accanto al testo da tradurre. | TranslatePress ha un editor visuale inline, ma non mostra un'anteprima contestuale *mentre* si traduce nel pannello. Weglot lo fa nel suo editor cloud. Non lo so per certo se qualcuno lo fa *dentro* WordPress con questa modalità. | 15-25 giorni (serve un sistema di screenshot o rendering della pagina, associazione blocco→posizione visiva) | **Medio-alto.** Differenzia l'esperienza, ma non è un motivo di switching da solo. |
| 3 | **Import distruttivo-zero con rollback**: importi da WPML, verifichi, e se qualcosa non va torni indietro con un clic. L'altro plugin resta attivo finché non confermi. | Non lo so. WPML non ha un "undo import" da un altro plugin. Polylang nemmeno. | 10-15 giorni (l'approccio è già progettato in PIANO.md riga 60-66, manca il rollback esplicito) | **Alto.** Elimina la paura #1 di chi vuole cambiare: "e se mi rompe il sito?" |
| 4 | **Prezzo fisso senza crediti, con il fornitore che sceglie il cliente**: nessun pacchetto parole, nessun markup sul costo API. Il cliente paga solo il plugin + la sua API. | TranslatePress vende pacchetti parole (DOLORI riga 26-27). WPML usa crediti interni. Weglot ha piani a parole. **Nessuno dei grandi dice "porta la tua chiave e basta".** | 0 giorni (è già fatto, è il modello di business) | **Alto.** È l'argomento di vendita più semplice. DOLORI riga 29: "prezzo fisso e basta". |
| 5 | **Traduzione incrementale con diff**: quando modifichi una frase nell'originale, il plugin ti mostra *solo* le frasi cambiate nelle traduzioni, non ti fa ritradurre tutta la pagina. | Non lo so. WPML ha un "translation status" ma non un diff granulare per frase. TranslatePress no. | 20-30 giorni (serve un sistema di hash per blocco/frase, confronto con la versione precedente, notifica selettiva) | **Medio.** Utile per siti grandi, meno per chi ha 10 pagine. |

---

## 4. Ordine dei lavori per farsi notare in 60 giorni

**Giorno 1-15: le fondamenta che mancano e bloccano tutto**
1. Traduzione voci di menu (senza questo, il sito è rotto per l'utente finale).
2. Traduzione termini/categorie/tag (senza questo, WooCommerce è a metà).
3. Slug tradotti (l'URL /de/nome-prodotto-tedesco, non /de/product-123).

**Giorno 16-30: la compatibilità che la gente verifica per prima**
4. Compatibilità Elementor base: aprire una pagina Elementor tradotta, salvarla, non perdere i dati. Non serve tradurre i widget, serve *non rompere*.
5. Compatibilità con un plugin di cache a scelta (WP Rocket è il più diffuso).
6. Redirect browser language + selettore lingue funzionante nel frontend.

**Giorno 31-45: il differenziatore che si racconta**
7. Il motore "lingua sospetta" reso visibile nell'editor Gutenberg (un box laterale che dice: "3 blocchi su 12 sono ancora in italiano").
8. Import da WPML con la prova a vuoto e il rollback (PIANO.md riga 60-66, già progettato, va costruito).

**Giorno 46-60: la distribuzione**
9. Licenza e attivazione (senza questo non vendete).
10. Pubblicazione su wordpress.org con il piano gratuito a 2 lingue.
11. Una pagina di confronto onesta (avete già CONFRONTO-WPML-POLYLANG.md, va resa pubblica).

**Cosa NON fare in questi 60 giorni:** non inseguite ACF, non inseguite Divi, non inseguite le email WooCommerce. Sono importanti ma non sono il collo di bottiglia per i primi 100 utenti.

---

## 5. Il rischio che vi uccide

**La compatibilità con Elementor e i page builder.**

Non il prezzo, non WPML, non la mancanza di funzioni. La compatibilità.

Motivo: DOLORI-DEGLI-UTENTI.md riga 19-23 lo dice chiaramente: "Elementor crash while using Polylang", "Elementor save error" con WPML. La gente *già soffre* con i plugin esistenti su Elementor. Se mee-lang arriva e *anche lui* rompe Elementor, il passaparola sarà: "un altro plugin che non funziona con il mio builder". E il builder è il motivo per cui la gente usa WordPress invece di un CMS headless.

Il rischio specifico: voi salvate le traduzioni come post veri (PIANO.md riga 121-128). Elementor salva i suoi dati in un meta field (`_elementor_data`) che è un JSON serializzato. Se la vostra copia tradotta non gestisce quel meta field correttamente — se lo duplica senza tradurlo, se lo perde, se lo corrompe — il sito del cliente mostra una pagina bianca o un layout rotto. Questo succede al primo aggiornamento, e il cliente non torna.

**Mitigazione:** prima di pubblicare, testate su 5 temi Elementor popolari (Hello, Astra, GeneratePress, OceanWP, Kadence) con pagine reali. Non "dovrebbe funzionare". Provato. DOLORI riga 55 lo dice: "provati, non 'dovrebbe funzionare'".

Il secondo rischio, minore ma reale: **siete in uno**. PIANO.md riga 184-189 mostra un flusso di lavoro con strumenti personali (`~/bin/coder`), un solo sviluppatore, nessun team. Se il plugin cresce e arrivano 500 utenti con ticket di supporto, il collo di bottiglia umano vi schiaccia prima di quello tecnico. Il titolare lo sa (PIANO.md riga 107-109: "a 50 € il conto regge solo se il plugin è così facile che nessuno scrive al supporto"). Ma "nessuno scrive al supporto" è un'ipotesi, non un piano.