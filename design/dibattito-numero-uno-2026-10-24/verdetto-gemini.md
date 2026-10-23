# Verdetto di gemini (google/gemini-3.8-flash)

gettoni in entrata: 9576 | in uscita: 4259 | secondi: 42 | tentativo: 1

---

Ecco l'analisi senza filtri.

### 1. Verdetto secco: oggi siete innovativi abbastanza?
**NO.**
Avere hreflang funzionante e le chiavi API personali (BYOK) è un ottimo argomento commerciale, ma un plugin che non traduce i menu, ignora Elementor e non ha un filtro `gettext` per i testi del tema renderizza siti zoppi. Oggi mee-lang è uno script evoluto di copia-post con AI, non un'infrastruttura multilingue completa. Se un cliente installa il plugin e vede la navbar ancora in italiano, lo disinstalla dopo quattro minuti netti.

---

### 2. Le funzioni MINIME per diventare il numero uno (Baseline di mercato)

Senza queste funzioni nessuno sviluppatore o agenzia abbandona WPML o Polylang per passare a mee-lang:

| Funzione vitale | Stato mee-lang | Note tecniche |
| :--- | :---: | :--- |
| **Pagine, Articoli e CPT nativi** | **C'È** | Gestito tramite copie collegate e meta (`PIANO.md:19-20`). |
| **Hreflang + x-default coerenti** | **C'È** | Implementato e testato (`PIANO.md:113-116`). |
| **URL per lingua (/de/) e permalink** | **C'È** | Struttura URL nativa (`PIANO.md:126`). |
| **Traduzione Menu di navigazione** | **MANCA** | Bloccante. Nessun sito va in produzione con il menu non tradotto. |
| **Compatibilità Page Builder (Elementor)** | **MANCA** | Bloccante (`DOLORI-DEGLI-UTENTI.md:19-23`). Senza parser del JSON di Elementor, mee-lang è tagliato fuori dal 60% dei siti WP. |
| **Tassonomie (Categorie, Tag, Termini)** | **MANCA** | Ammesso in `PIANO.md:45-47`: non esiste ancora un modello per collegare i termini. |
| **Traduzione stringhe Tema/Plugin (`gettext`)** | **MANCA** | Ammesso in `PIANO.md:48-49`: manca il filtro `gettext` frontend. I testi dei bottoni del tema restano in lingua base. |
| **WooCommerce: Checkout ed Email transazionali**| **PARZIALE** | Prodotti e varianti sì; email e stati d'ordine sono ancora tra i "da fare" (`PIANO.md:144`). |
| **Import affidabile da WPML e Polylang** | **C'È (in logica)** | L'approccio "adotta senza cancellare" (`PIANO.md:18-23`) è corretto. |
| **Sistema di aggiornamento/Licenza** | **MANCA** | Senza server licenze o release su WordPress.org (`PIANO.md:171`), non esiste modello di distribuzione. |

---

### 3. Le 5 idee VERAMENTE nuove che i concorrenti non fanno

1. **Modello BYOK (Bring Your Own Key) senza cresta sui token**
   * *Cosa fanno gli altri:* WPML, TranslatePress e Weglot vendono pacchetti di crediti proprietari con ricarichi enormi (`DOLORI-DEGLI-UTENTI.md:25-30`).
   * *Difficoltà:* **2-3 giorni** (la base è già impostata in `PIANO.md:91-94`).
   * *Peso di scelta:* **9/10**. È la leva economica più potente contro WPML e Weglot per agenzie con alti volumi.

2. **Linter visivo di "Lingua sospetta" (Untranslated Block Detector)**
   * *Cosa fanno gli altri:* Nessuno segnala in modo predittivo se una porzione di testo è rimasta nella lingua sorgente all'interno del frontend.
   * *Difficoltà:* **4-5 giorni** (rilevamento tramite euristiche n-gram/libreria locale leggera sul salvataggio del blocco).
   * *Peso di scelta:* **7/10**. Salva le agenzie da figuracce con i clienti finali.

3. **Migrazione reversibile a impatto zero ("Adotta e Disattiva")**
   * *Cosa fanno gli altri:* Passare da WPML a Polylang richiede script complessi e spesso rompe il database (`PIANO.md:33-37`).
   * *Difficoltà:* **10-12 giorni** (mappare con precisione chirurgica le tabelle `icl_*` e le tassonomie serializzate di Polylang).
   * *Peso di scelta:* **9/10**. Rimuove l'attrito principale che trattiene gli utenti su WPML: la paura di distruggere il sito.

4. **Traduzione multimodale con screenshot del blocco (Visual Context via LLM)**
   * *Cosa fanno gli altri:* I concorrenti traducono stringhe isolate o HTML grezzo, generando errori contestuali grossolani (es. "Book" tradotto come "Libro" invece di "Prenota"). *Non so se Weglot o DeepL abbiano internamente test visuali, ma nessun plugin WP inietta screenshot del viewport nel prompt di traduzione.*
   * *Difficoltà:* **15 giorni** (necessita di generazione screenshot DOM client-side tramite canvas e invio a modelli multimodali come GPT-4o / Gemini Flash).
   * *Peso di scelta:* **8/10**. Differenziatore qualitativo enorme per chi traduce layout complessi.

5. **Traduzione incrementale AST a livello di blocchi Gutenberg (Delta Cache)**
   * *Cosa fanno gli altri:* Se modifichi una riga in una pagina di 2000 parole, la maggior parte dei plugin ritraduce l'intero blocco o richiede la riapertura dell'editor di traduzione.
   * *Difficoltà:* **8 giorni** (hashing dei singoli blocchi `<!-- wp:paragraph -->` per mandare all'API solo il delta modificato).
   * *Peso di scelta:* **8/10**. Abbassa a zero i costi di manutenzione dei contenuti modificati di frequente.

---

### 4. Ordine dei lavori: cosa costruire per farsi notare in 60 giorni

L'obiettivo dei 60 giorni non è fare tutto, ma completare l'indispensabile per non fallire sul primo tema standard installato:

* **Giorni 1–15: Parser Elementor e blocchi Gutenberg.**
  Senza parsing dei dati meta di Elementor (`_elementor_data`), il plugin è invisibile a oltre metà del mercato potenziale.
* **Giorni 16–25: Voci di menu e tassonomie native.**
  Implementare la mappatura delle tassonomie (categorie/tag) e l'assegnazione dei menu per lingua. Senza questo, il frontend non regge.
* **Giorni 26–35: Intercettore `gettext` frontend.**
  Filtrare le stringhe base di tema e plugin per le chiamate standard di WordPress (`__()`, `_e()`), pescando dalla tabella di cache locale creata con `dbDelta` (`readme.txt:46`).
* **Giorni 36–45: Blindatura motore di Import WPML.**
  Rifinire la funzione di importazione a secco con report trasparente (`PIANO.md:63-64`). È il vostro cavallo di Troia per acquisire utenti scontenti.
* **Giorni 46–60: Versione Free su WordPress.org + Updater per la versione a 50 €.**
  Preparare il pacchetto rispettando i requisiti di directory di WP.org (readme standard, nessun errore con `pressship verify`, `PIANO.md:173`). WP.org è l'unico canale a costo zero per ottenere installazioni reali.

---

### 5. Il rischio che vi uccide

**Il debito da supporto tecnico causato dall'infinita frammentazione dell'ecosistema WordPress.**

A **50 €/anno** (`PIANO.md:97-109`), il modello economico implode se un utente apre anche solo **due ticket di assistenza all'anno**. 
L'avvertenza del titolare in `PIANO.md:107-109` (*«a 50 € il conto regge solo se il plugin e' cosi' facile che nessuno scrive al supporto»*) è corretta a livello teorico, ma ignora la realtà di WordPress: gli utenti non scriveranno perché non capiscono l'interfaccia, scriveranno perché un plugin di cache (WP Rocket), un tema mal scritto di ThemeForest, o un add-on di WooCommerce avrà fatto sparire una stringa o creato un loop di redirect (`DOLORI-DEGLI-UTENTI.md:33-36`). 

WPML e Polylang mantengono prezzi alti proprio per pagare team di supporto che gestiscono quotidianamente i conflitti tra plugin di terze parti. Se mee-lang non isola in modo rigido le sue manipolazioni del core (niente query complesse a runtime, niente hack invasivi sui permalink) e non limita strettamente il perimetro di compatibilità dichiarato, il supporto saturerà il 100% del vostro tempo, azzerando i profitti prima di raggiungere la sostenibilità.