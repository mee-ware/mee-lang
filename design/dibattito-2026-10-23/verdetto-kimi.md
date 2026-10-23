# Verdetto di kimi (moonshotai/kimi-k3)

gettoni in entrata: 19128 | in uscita: 2267 | secondi: 18 | tentativo: 1

---

# 1. Voti funzione per funzione

**Import da 5 plugin (WPML, Polylang, TranslatePress, WPGlobus, qTranslate) — 9/10**
Nessun concorrente lo fa: WPML non importa da Polylang, Polylang non importa da WPML. Esistono plugin di migrazione one-shot (es. "Migrate WPML to Polylang"), ma nessun player principale offre import multi-fonte come funzione di prodotto. È la leva più forte perché risponde a una domanda reale e scritta («Open Source replacement for WPML?», 11 voti su Stack Exchange, DOLORI riga 44-45) e abbatte il costo di cambio, che è il vero motivo per cui la gente resta su WPML pur odiandolo. Attenzione: l'import vero oggi copre gruppi e stringhe, **non i termini** (PIANO.md riga 45-49) — la vetrina promette 5 fonti, il piano ne ammette 2 solide. Se prometti 5 e ne consegni 2 bene, le prime recensioni ti ammazzano.

**WooCommerce incluso in ogni piano — 8/10**
Nessuno lo fa: WPML vuole il piano CMS (99 €) + WooCommerce Multilingual, Polylang vuole Pro + add-on WooCommerce (99+99 €, PIANO.md riga 99). È un differenziatore di prezzo-struttura, non di funzione: potente ma copiabile in un giorno da Polylang se si spaventano. Funziona solo in coppia col prezzo.

**Chiave API del cliente / qualunque fornitore — 6/10**
TranslatePress permette di usare la propria chiave Google/DeepL (lo so dalle loro pagine prodotto; sui dettagli attuali non giuro). WPML vende crediti suoi. Il "qualunque API OpenAI-compatibile + Ollama locale" è più aperto di tutti, ma è un argomento da tecnico: il cliente medio non sa cos'è una chiave API e si spaventa. Vero vantaggio collaterale: nessun pacchetto di parole da ricomprare, che è il dolore n.3 (DOLORI riga 25-30). Vendi quello, non l'architettura.

**Memoria traduzioni + testo a mano intoccabile — 7/10**
WPML e TranslatePress hanno translation memory (WPML ce l'ha, lo so; sul "non tocca mai il testo manuale nemmeno con rifai" dei concorrenti: non lo so). Il punto forte non è la memoria, è la promessa "gli aggiornamenti non cancellano il lavoro" — dolore n.1 (DOLORI riga 8-17). È una leva da retention e da recensioni, meno da prima impressione.

**Lingua sospetta ("questo blocco è rimasto in italiano") — 7/10**
Che io sappia nessuno dei quattro grandi lo fa come avviso esplicito; non lo so con certezza. È piccola ma è la risposta esatta al dolore «Some of my German Translation disappeared». Costa poco mostrarla in uno screenshot e fa "plugin onesto".

**Contesto visivo — 5/10**
TranslatePress è nato sulla traduzione visuale front-end: qui non sei speciale, sei al pari al meglio. Non lo metterei in prima riga.

**SEO multilingua (hreflang, URL per lingua, JSON-LD) — 4/10**
Lo fanno tutti e bene (WPML/Polylang maturi, CONFRONTO riga 20). È requisito d'ingresso, non leva. Il JSON-LD in vetrina è fuffa da checklist.

**Prezzo 0/30/60 — 9/10**
È la leva più misurabile: WPML 99 € + webshop, Polylang 99+99, Weglot da 204 € (PIANO.md riga 98-100). Ma il titolare stesso scrive la trappola (riga 105-107): a 30 € regge solo se nessuno scrive al supporto. Il prezzo apre la porta, non tiene il cliente.

**Doppiaggio video L1 — 3/10 come leva per mee-lang**
Non c'entra col plugin: è un servizio con operatore, Mollie, Supabase (FLUSSO-ORDINE). Come funzione di lancio di un plugin WP è rumore. Ha valore SEO suo ("video translation" 14.800/mese, MISURE riga 29) ma su un altro binario.

**Lip-sync L2 — 0/10**
Zero codice (AUDIT riga 9). Vendere in vetrina qualcosa che non esiste è il modo più rapido per bruciare la fiducia. Fuori da tutto finché non c'è una prova misurata su 30 secondi (AUDIT riga 44).

# 2. Prima riga della vetrina

1. **Import da WPML/Polylang + prezzo**: «Importiamo le tue traduzioni WPML e ti facciamo spendere un quarto. Niente da rifare a mano, la fonte non si cancella mai.» (frase già decisa, PIANO.md riga 67 — è quella giusta, tenerla)
2. **WooCommerce compreso**: «WPML 99 € e il negozio lo paghi a parte. mee-lang 30 €, negozio compreso, e le traduzioni restano tue per sempre.» (PIANO.md riga 103)
3. **Nessun pacchetto di parole**: «Prezzo fisso. Nessun credito, nessuna parola da ricomprare, la chiave API è la tua.» — è il dolore n.3 dei forum, nessun concorrente può dirlo con la stessa credibilità.

# 3. Il doppiaggio video

**Servizio a parte, sul dominio mee-table.com, non dentro il plugin.** Dentro mee-lang è una distrazione doppia: appesantisce il plugin (che deve essere "una cosa sola fatta bene", PIANO.md riga 75) e confonde la promessa. Come add-on separato ha senso solo dopo che mee-lang ha clienti. Il suo vero ruolo oggi è SEO: "video translation" 14.800 ricerche/mese con CPC 4,81 $ contro "alternativa wpml" a zero (MISURE riga 12, 29) — una pagina in inglese con prova gratuita di 30 secondi (AUDIT riga 43) può portare traffico e brand a costo quasi zero. Ma è un progetto parallelo, non una leva di lancio del plugin. E L2 non nominarlo finché non esiste.

# 4. I tre rischi più grossi

1. **Il supporto mangia il margine.** A 30 €/anno basta un ticket per cliente per andare in perdita (ammissione del titolare, PIANO.md riga 105-107). E i dolori reali degli utenti sono Elementor, temi veri, redirect rotti (DOLORI riga 19-37) — cioè esattamente i problemi che generano ticket. Il plugin non è mai stato provato su temi veri, Playground, telefono (AUDIT riga 7). Questo è il rischio n.1, non la concorrenza.
2. **Promettere più di quanto consegnato.** La vetrina dice import da 5 fonti; il piano dice che termini e commenti non si importano e che TranslatePress è "costoso, priorità bassa" (PIANO.md riga 45-58). Ci sono già 2 test rossi e lavoro non committato (AUDIT riga 4-5). Le prime 10 recensioni su wordpress.org decidono tutto, e il dolore n.1 degli utenti è "un aggiornamento mi ha cancellato le traduzioni": se succede a te, sei morto e sepolto.
3. **Nessuno ti cerca.** "alternativa wpml" = 0 ricerche (MISURE riga 12). Il canale è wordpress.org + risposte nei forum, e la revisione wordpress.org richiede 1-4 settimane (AUDIT riga 29). Senza Fase 1 e Fase 3 eseguite bene, il prezzo migliore del mondo non lo vede nessuno. Rischio aggravato dal link morto già dato alle IA (AUDIT riga 8).

# 5. Verdetto

Nessuna funzione singola è "speciale": hreflang, SEO, contesto visivo sono commodity. La combinazione **import multi-fonte + WooCommerce incluso + prezzo fisso senza crediti** è speciale perché nessun concorrente può replicarla senza cannibalizzare il proprio listino. Quindi sì: conta soprattutto il prezzo, ma il prezzo funziona solo se l'import toglie la paura di cambiare. Il doppiaggio è un altro business: pagina SEO sì, plugin no.