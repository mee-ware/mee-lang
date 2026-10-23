# Verdetto di kimi (moonshotai/kimi-k3)

gettoni in entrata: 9697 | in uscita: 1841 | secondi: 37 | tentativo: 1

---

# 1. Verdetto secco

**No, oggi non siete innovativi abbastanza.** Quello che avete è un buon plugin, non un plugin nuovo: hreflang, copie collegate, URL per lingua, memoria traduzioni, chiave del cliente — sono cose che WPML, Polylang e TranslatePress fanno già, alcune meglio. Le uniche cose davvero distintive sono il prezzo WooCommerce (50€ vs 99€) e l'import "adotta senza cancellare". Sono argomenti di vendita, non innovazione. E mancano i pezzi che fanno decidere il cambio: menu, stringhe di temi/plugin, page builder. Oggi chi passa a mee-lang ci perde funzioni, non ne guadagna.

# 2. Le funzioni minime del numero uno

| Funzione | mee-lang |
|---|---|
| hreflang + x-default corretti su tutte le superfici (post, tassonomie, archivi) | ✅ parziale (tassonomie da verificare) |
| URL per lingua (/de/pagina) | ✅ |
| Copie come post veri, editabili | ✅ |
| **Traduzione voci di menu** | ❌ — senza questo nessun sito reale cambia |
| **Stringhe di temi e plugin (gettext)** | ❌ — solo Woo; il sito resta mezzo tradotto |
| **Page builder (Elementor, Gutenberg completo, Divi, ACF)** | ❌ — è il dolore n.2 rilevato da voi stessi (DOLORI riga 19-23) |
| WooCommerce completo (prodotti, varianti, checkout) | ✅ quasi — **email d'ordine non confermate**, e nel PIANO riga 144 le email sono elencate ma nei FATTI c'è il "?" |
| Termini/categorie tradotti con URL propri | ❌ — import li conta e basta (PIANO riga 45-47) |
| SEO per lingua (title, meta, alt, sitemap per lingua) | ✅ parziale — sitemap non dichiarata |
| Import dai concorrenti senza perdere niente | ✅ post e stringhe, ❌ termini |
| Media per lingua (immagine in evidenza diversa per lingua) | ❌ non dichiarato |
| Licenza, aggiornamenti automatici, presenza su wordpress.org | ❌ — senza questo non esistete sul mercato |

**Verdetto della tabella: 5 ❌ bloccanti su 12.** Nessuno migra perdendo menu, stringhe e page builder.

# 3. Le 5 idee veramente nuove

1. **"Lingua sospetta" come cruscotto pubblico di qualità** — una pagina admin che mostra per ogni lingua la % di blocchi rimasti nella lingua di partenza, con un clic per correggerli. Nessuno dei grandi la espone così (WPML nasconde i problemi, non li mostra). *Difficoltà: 3-5 giorni (il motore c'è già, serve la UI). Peso: alto — è dimostrabile in uno screenshot, è marketing gratis.*

2. **Contesto visivo con screenshot della pagina mentre si traduce** — il traduttore vede dove finisce la frase. TranslatePress ha l'editor visuale front-end, ma la traduzione assistita da screenshot inviati al LLM (il modello vede la pagina e traduce con contesto di layout) **non lo so** se qualcuno la fa. *Difficoltà: 8-12 giorni. Peso: alto, è la demo che si vende da sola.*

3. **Costo preventivato prima di tradurre** — "tradurre tutto il sito in tedesco ti costerà ~1,40€ con Groq, ~3,10€ con DeepL: scegli". Nessuno dei grandi mostra il prezzo prima (WPML ti scala i crediti dopo). *Difficoltà: 3-4 giorni (conta parole + tariffario per provider). Peso: medio-alto, uccide il dolore n.3 dei crediti.*

4. **Rollback per traduzione** — ogni blocco tiene le ultime N versioni; un aggiornamento che rompe si annulla con un clic. Risponde al dolore n.1 (aggiornamenti che cancellano traduzioni). **Non lo so** se TranslatePress lo espone come rollback; WPML no. *Difficoltà: 5-8 giorni. Peso: alto come argomento, medio come uso reale.*

5. **Import con prova a vuoto + report "cosa perdi se resti"** — la dry-run c'è già nel PIANO (riga 63); la parte nuova è il confronto post-import: "WPML ti traduceva anche 312 stringhe del tema, io no ancora — ecco la lista". Onestà come feature. Nessuno la fa. *Difficoltà: 4-6 giorni. Peso: medio — riduce i rimborsi e le recensioni a 1 stella, che è ciò che uccide i plugin nuovi.*

# 4. Ordine dei lavori per farsi notare in 60 giorni

1. **Giorni 1-15: i bloccanti del cambio.** Menu tradotti + gettext di temi/plugin + termini/categorie. Senza questi tre, ogni migrazione da WPML fallisce la prova del nove e genera recensioni negative.
2. **Giorni 16-25: Elementor/Gutenberg reale.** Un solo builder fatto bene (Elementor, è il dolore n.2), provato su 3 temi veri, con video.
3. **Giorni 26-35: le due demo-weapon.** Cruscotto "lingua sospetta" (idea 1) + preventivo di costo (idea 3). Sono gli screenshot per Product Hunt, gruppi FB, Reddit.
4. **Giorni 36-50: licenza, aggiornamenti, wordpress.org.** La versione gratis a 2 lingue deve stare sulla directory: è l'unico canale di acquisizione che non pagate.
5. **Giorni 51-60: import WPML completo (termini inclusi) + pagina di confronto.** La frase di vendita "importiamo le tue traduzioni e spendi un quarto" funziona solo se l'import non perde pezzi.

Email WooCommerce: verificare subito se ci sono o no — il "?" nei FATTI su un checkout è inaccettabile in vendita.

# 5. Il rischio che vi uccide

**Il supporto, non la tecnologia.** Il titolare l'ha scritto lui stesso (PIANO riga 107-109): a 50€ il conto regge solo se nessuno scrive al supporto. Ma state entrando nel mercato con il peggior profilo possibile: clienti che migrano da WPML (aspettative alte, siti complessi, Elementor, ACF, temi a caso) su un plugin che oggi non copre menu, stringhe e builder. Ogni migrazione fallita = un ticket + una recensione a 1 stella + un rimborso. Dieci recensioni negative su wordpress.org nei primi tre mesi e siete morti, a qualunque prezzo. Il rischio tecnico si risolve scrivendo codice; il rischio reputazione no. Per questo l'ordine al punto 4 mette i bloccanti prima delle idee nuove: le idee vi fanno notare, i bloccanti mancanti vi fanno seppellire.