# Verdetto di deepseek (deepseek/deepseek-v4.1-flash)

gettoni in entrata: 9302 | in uscita: 5703 | secondi: 12 | tentativo: 1

---

# Verdetto su mee-lang

## 1. Verdetto secco

**No.** Oggi mee-lang non è innovativo: è WPML a metà prezzo. Il modello (post collegati, hreflang, memoria traduzioni, copie vere) è quello di WPML/Polylang dal 2014, e il prezzo non è innovazione — è una leva che chiunque copia in una settimana. L'unica cosa davvero nuova, l'import che adotta senza cancellare (`PIANO.md:18-23`), è ancora un piano, non codice: nella lista dei lavori è il passo 9 (`PIANO.md:169`). Il "blocco sospetto" (`DOLORI:17`) è un tocco carino ma non sposta un cliente. E mancano le tre cose che fanno scappare il 90% dei clienti: menu, stringhe di tema/plugin, Elementor.

**Nota dura sulla documentazione:** il `readme.txt:33` elenca Groq, OpenRouter, OpenAI, DeepL, Google, Ollama come "Ready providers", ma `PIANO.md:167-168` mette l'innesto fornitori e il motore di traduzione ai passi 7 e 8, cioè da fare. Stessa cosa per WooCommerce: il readme lo dà per fatto, `PIANO.md:170` lo mette al passo 10. Il readme sta vendendo cose che il piano dice non fatte. Va sistemato prima che qualcuno lo legga.

---

## 2. Funzioni minime senza cui nessuno cambia plugin

| Funzione | mee-lang |
|---|---|
| URL per lingua (`/de/pagina`) | **SÌ** |
| hreflang + `x-default` | **SÌ** il motore, **NO** l'aggancio a `wp_head` su tutte le superfici (`PIANO.md:118-119`) |
| Selettore lingue | **SÌ** |
| Copie collegate come post veri | **SÌ** |
| Traduzione automatica con chiave cliente | **SÌ** (dichiarato, ma vedi nota sopra) |
| Memoria traduzioni | **SÌ** |
| Testo a mano mai sovrascritto | **SÌ** |
| SEO per lingua (titolo, description, alt) | **SÌ** |
| WooCommerce prodotti/varianti | **SÌ** (dichiarato) |
| **Traduzione voci di menu** | **NO** |
| **Stringhe di tema e plugin (gettext)** | **NO** (`PIANO.md:48-49`) |
| **Testo dentro Elementor e page builder** | **NO** |
| **Email WooCommerce** | **NO** (pianificato, `PIANO.md:138`) |
| **Termini/categorie importati** | **NO** (`PIANO.md:45-47`) |
| **Licenza e aggiornamenti** | **NO** (`PIANO.md:171`) |
| **Presenza su wordpress.org** | **NO** (`readme.txt:76`) |
| **Import da WPML/Polylang funzionante** | **NO** (pianificato, `PIANO.md:169`) |

Le prime tre righe in grassetto sono bloccanti. Un sito con un menu in italiano su una pagina tedesca è un sito rotto, e il cliente lo vede in dieci secondi. Le altre due (Elementor, gettext) sono il motivo per cui il 40% dei siti non può nemmeno provare mee-lang.

---

## 3. Cinque idee davvero nuove

**1. Import che adotta senza cancellare la fonte** (`PIANO.md:18-23`).
Difficoltà: **20-30 giorni** per farlo bene su WPML e Polylang (schemi diversi, `PIANO.md:25-40`).
Peso: **alto**. È l'unica leva che fa cambiare plugin senza rifare il sito. WPML non importa da Polylang, Polylang non importa da WPML. Se funziona, è il tuo unico argomento vero.

**2. Rilevatore "blocco rimasto in lingua di partenza"** (`DOLORI:17`).
Difficoltà: **3-5 giorni** (il motore c'è già).
Peso: **medio**. Non lo so se qualcuno lo fa. Da solo non fa cambiare plugin, ma è un argomento verificabile in demo.

**3. Ritroduzione del solo delta**: quando il testo sorgente cambia, ritradurre solo la frase cambiata, non tutta la pagina.
Difficoltà: **10-15 giorni**.
Peso: **alto**. Non lo so se WPML/Polylang lo fanno bene. È la cosa che fa risparmiare davvero sulla bolletta API, e risponde al dolore "quanto mi costa" (`DOLORI:25-30`).

**4. Preventivo di costo prima di tradurre**: "questa pagina ti costerà X con il tuo fornitore".
Difficoltà: **3-5 giorni**.
Peso: **medio**. Non lo so se qualcuno lo fa. Trasforma il prezzo fisso in un argomento concreto contro i pacchetti di parole.

**5. Cruscotto salute lingue**: quali pagine mancano, quali hanno blocchi sospetti, quali hanno traduzioni vecchie rispetto all'originale.
Difficoltà: **5-7 giorni**.
Peso: **medio-alto**. Non lo so se qualcuno lo fa in modo semplice. È la schermata che il cliente apre ogni lunedì.

---

## 4. Ordine dei lavori per farsi notare in 60 giorni

**Giorni 1-15 — le tre cose che bloccano l'adozione.**
Agganciare hreflang a `wp_head` su tutte le superfici (`PIANO.md:118-119`), traduzione voci di menu, filtro gettext per stringhe di tema/plugin. Senza queste tre, nessuno prova il plugin su un sito vero.

**Giorni 16-30 — Elementor e page builder.**
È il dolore #2 (`DOLORI:19-23`). Senza, metà dei siti non funziona e la reputazione muore al primo ticket.

**Giorni 31-45 — import WPML/Polylang end-to-end.**
È l'unica cosa nuova che hai. Va provata su un sito vero con WPML attivo, non in laboratorio.

**Giorni 46-60 — licenza, wordpress.org, pagina prezzi.**
Senza licenza non incassi, senza wordpress.org non ti trovano, senza pagina prezzi non ti confrontano.

Tutto il resto (TranslatePress, WPGlobus, qTranslate, `PIANO.md:50-58`) è rumore: si fa dopo, se mai.

---

## 5. Il rischio che ci uccide

**Il supporto.** `PIANO.md:107-109` lo dice chiaro: a 50 €/anno il conto regge solo se nessuno scrive al supporto. Ma le funzioni che mancano — menu, gettext, Elementor — sono esattamente quelle che generano ticket. Se le costruisci, il supporto esplode e 50 €/anno non lo pagano. Se non le costruisci, nessuno adotta. Questo è il nodo, non la concorrenza.

**Il secondo rischio, quasi pari:** un aggiornamento che rompe un sito (`DOLORI:8-14`). WPML e Polylang hanno anni di edge case accumulati; tu no. Un solo aggiornamento che cancella traduzioni e la reputazione è morta prima di iniziare, perché il cliente non perdona più (`DOLORI:14`).

**Il terzo:** nessuna licenza = nessun ricavo = nessuna sostenibilità. `PIANO.md:171` la mette al passo 11, dopo WooCommerce. È troppo tardi: senza licenza non puoi nemmeno misurare chi ti usa.