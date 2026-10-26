# Verdetto di gemini (gemini-3.8-flash)

Ecco l'analisi economica e strategica per **mee-lang**, basata sullo stato del codice, sui vincoli della directory di WordPress.org e sull'assenza di budget pubblicitario.

---

### 1. Confronto Modelli di Business (Primi 12 mesi)

**Scenario di partenza:** Zero budget pubblicitario. L'unico canale di acquisizione organica scalabile è il repository ufficiale di **WordPress.org** (grazie alla versione free).
*Stima di benchmark per un nuovo plugin multilingue ben fatto su WordPress.org nel primo anno: circa 3.000–5.000 installazioni attive a 12 mesi.*

---

#### (a) Abbonamento annuale puro per il componente Pro
*Come funziona:* Add-on Pro venduto su mee-table.com a 50 €/anno. Se non rinnovi, perdi aggiornamenti e supporto.
* Clienti stimati: **120** (tasso di conversione dal free al Pro intorno al 2,5–3% su 4.000 installazioni).
* Incasso Anno 1: **~6.000 €**.
* *Perché:* È il modello standard dei plugin WordPress solidi, ma nei primi 12 mesi soffre di forte resistenza iniziale: l'utente piccolo non vuole un altro canone ricorrente per un plugin sconosciuto senza recensioni storiche.

---

#### (b) Licenza una tantum a vita (LTD - Lifetime Deal)
*Come funziona:* Paghi una volta (es. 79 € o 99 €) e hai aggiornamenti per sempre.
* Clienti stimati: **350** (la FOMO e l'assenza di canone ricorrente aumentano la conversione fino al 7–8%).
* Incasso Anno 1: **~28.000 €** (ipotizzando 79 € medi).
* *Perché:* Fa cassa subito e attira le agenzie. **Il problema:** ti crea un debito tecnico ed economico devastante per gli anni successivi (supporto a vita gratis su clienti che hanno pagato una miseria).

---

#### (c) Una tantum + rinnovi facoltativi per aggiornamenti/assistenza
*Come funziona:* Compri la versione a 59 €. Funziona per sempre. Se dopo 12 mesi vuoi nuovi aggiornamenti e ticket di supporto, rinnovi a prezzo scontato (es. 29 €).
* Clienti stimati: **200**.
* Incasso Anno 1: **~11.800 €**.
* *Perché:* Rimuove l'ansia del "se non pago mi si rompe il sito", ma al rinnovo (Anno 2) converte storicamente meno del 15-20%.

---

#### (d) Servizio SaaS a consumo/crediti (Plugin gratis, traduzioni gestite da server mee-table)
*Come funziona:* Non chiedi API key, gestisci tu le chiamate con markup sul costo token/caratteri.
* Clienti stimati: **500** (barriera d'ingresso bassissima).
* Incasso Anno 1: **~7.500 € lordi** (molto traffico consuma poco; margine eroso dai costi API di OpenAI/DeepL e server).
* *Perché:* Contrasta con l'architettura attuale di mee-lang ("niente passa dai nostri server, la chiave è del cliente"). Richiede gestione fatturazione micropagamenti, compliance GDPR complessa per i testi dei clienti e supporto continuo su fallimenti di rete.

---

#### (e) Il Mix Ottimale: "Lancio Ibrido LTD limitato + Abbonamento Annuale"
*Come funziona:*
1. **Primi 6 mesi (fase trazione):** Licenza Lifetime limitata a 150-200 licenze (es. 89 € singolo sito, 149 € agenzia 5 siti) per fare cassa immediata, ottenere recensioni a 5 stelle su WordPress.org e validare i bug su siti reali.
2. **A regime (dal mese 7 in poi):** Chiusura dei Lifetime Deal e passaggio esclusivo all'abbonamento annuale (50 €/anno singolo sito, 90 €/anno agenzia).
* Clienti stimati Anno 1: **180 LTD + 80 Abbonamenti = 260 clienti paganti**.
* Incasso stimato Anno 1: **~21.000 €**.
* *Perché fa più clienti E più incasso:* Il Lifetime iniziale abbatte la diffidenza verso il plugin nuovo e finanzia i primi sviluppi senza debito infinito (perché è a numero chiuso). L'abbonamento successivo garantisce la rendita ricorrente.

---

### 2. Il rischio "fatte le pagine lo tolgo": quanto è reale e come neutralizzarlo

**Quanto è reale:**
Per mee-lang **non è un rischio reale, è un falso problema di percezione**.
Un sito web non è un PDF statico:
1. **Se togli il plugin, il sito multilingue crolla:** Come verificato nel codice, se disattivi mee-lang gli URL `/en/...` rispondono `404 Not Found`, l'attributo fondamentale SEO `hreflang` sparisce e il carrello/cassa di WooCommerce torna monomenu in italiano.
2. **Dinamismo dei contenuti:** Ristoranti e negozi cambiano prezzi, aggiungono piatti, modificano stock o creano articoli di blog regolarmente. Senza plugin attivo, ogni modifica richiede lavoro manuale doppio.

**Come neutralizzarlo senza sembrare un ricatto:**
La leva etica di mee-lang è: *«I tuoi dati restano nel database WordPress, non ti prendiamo in ostaggio (a differenza di WPML). Ma il plugin è il motore di smistamento del traffico.»*
* **Cosa succede se non rinnovi la licenza Pro:** Il plugin **continua a funzionare** (nessun kill-switch nel codice: le 5 lingue restano attive e funzionanti sul sito).
* **Cosa perdi se non rinnovi:** Perdi gli aggiornamenti di sicurezza, la compatibilità con le future versioni di WordPress/WooCommerce e l'accesso al supporto.
* **Risultato:** L'utente percepisce onestà e rispetto, ma qualsiasi azienda seria rinnova l'abbonamento ogni anno perché un aggiornamento di WooCommerce non testato può mandare in crash un negozio che fattura.

---

### 3. Come NON essere WPML: i tre motivi di odio e la contromisura di mee-lang

| Cosa odiano gli utenti di WPML | Perché lo odiano | Come mee-lang lo evita |
| :--- | :--- | :--- |
| **1. Database devastato e rallentamenti** | WPML crea decine di tabelle proprietarie (`wp_icl_*`), intercetta ogni singola query SQL e appesantisce il caricamento del database all'infinito. | **Nessuna tabella proprietaria per i contenuti.** mee-lang usa solo post standard e meta nativi di WordPress (`mee_lang`, `mee_lang_base`, `mee_lang_gruppo`). L'unica tabella custom è una semplice cache rigenerabile. Se disattivi, il DB resta pulito. |
| **2. Complessità assurda e interfaccia ostile** | Traduttori avanzati, schermate infinite di configurazione stringhe, gestione pacchetti, conflitti continui con page builder (Elementor, Divi). | **Un solo pulsante e un unico pannello.** Tradurre significa cliccare "Crea copia in questa lingua". La pagina si modifica nell'editor nativo di WordPress (Gutenberg/Elementor) che l'utente sa già usare. |
| **3. Vendor Lock-in e costi nascosti per il negozio** | Per avere WooCommerce devi pagare il piano da 99 €/anno. Se disdici o vuoi migrare, esportare i dati è un incubo progettato per farti rimanere incastrato. | **WooCommerce integrato fin dalla versione gratuita a 2 lingue.** mee-lang include l'importatore automatico pulito dai concorrenti e non trattiene i dati: esporti o migri quando vuoi. |

---

### 4. Proposta Prezzi Esatta

Il divario tra 50 € e 60 € per il piano agenzia era troppo ridotto (10 € di differenza per passare da 1 a 3 siti cannibalizza il piano base o svaluta il multi-sito).

* **Piano Free (WordPress.org):**
  * **0 €**
  * *Incluso:* Fino a 2 lingue (sito + 1), WooCommerce completo incluso, motore hreflang, traduzione manuale o con API del cliente.
  * *Obiettivo:* Distribuzione di massa, scalata dell'indice di ricerca su WordPress.org.
* **Piano Singolo Sito (Pro Standard):**
  * **49 € / anno** (oppure promo lancio LTD a 89 € una tantum per i primi 100 acquirenti).
  * *Incluso:* Lingue illimitate su 1 sito, WooCommerce, import da altri plugin, supporto prioritario, aggiornamenti per 1 anno.
  * *Perché 49 €:* Psicologicamente sottomarca la soglia dei 50 €, è esattamente la metà del piano WooCommerce di WPML (99 €) e costa un quarto della combinazione Polylang Pro + WooCommerce (198 €).
* **Piano Agenzia (Pro Multi-sito):**
  * **99 € / anno** (oppure promo lancio LTD a 169 € una tantum per i primi 50 acquirenti).
  * *Incluso:* Tutto il piano Pro utilizzabile su **5 siti** contemporaneamente.
  * *Perché 99 €:* Per un'agenzia o un freelance, gestire 5 negozi a 20 € a sito all'anno è un no-brainer totale, e a te garantisce il doppio del ricavo medio per transazione senza quintuplicare i ticket di supporto.

---

### 5. Verdetto in tre righe

Abbandona l'idea che l'utente tolga il plugin a lavoro finito: senza il codice attivo, gli URL collassano in 404 e il carrello WooCommerce torna monolingua. Usa la versione a 2 lingue gratis su WordPress.org come volano di traffico e lancia un numero limitato di licenze a vita per fare cassa immediata e raccogliere feedback. Chiudi poi le vendite sull'abbonamento annuale ricorrente a 49 € e 99 €, vincendo su WPML grazie alla pulizia del database e a WooCommerce sempre incluso.
