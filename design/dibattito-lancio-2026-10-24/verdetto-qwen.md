# Verdetto di qwen (qwen/qwen3.8-max-prime)

gettoni in entrata: 10444 | in uscita: 3946 | secondi: 48 | tentativo: 1

---

# Risposta da revisore senior

---

## 1. PREZZO DI LANCIO

**Risposta: (a) gratis / 40 / 60, senza modifiche. Il numero che conta è un altro.**

Il motivo è aritmetico, non opinione:

- Il piano gratuito (2 lingue, WooCommerce incluso) è il motore di acquisizione. Su wordpress.org, il 90–95% degli installi sarà sul piano free. Il prezzo del piano a pagamento non influenza la velocità di acquisizione utenti: influenza solo il tasso di conversione free→paid, che nei primi 6 mesi sarà comunque tra l'1% e il 3% (dato tipico per plugin freemium nuovi senza brand).
- (b) 30 EUR invece di 40: non cambia il numero di installi. Cambia il ricavo per cliente pagante da 40 a 30, cioè ti toglie il 25% del poco che incassi, senza portare un singolo utente in più.
- (c) Lifetime a 29 EUR per i primi N: crea urgenza ma attira cacciatori di offerte (AppSumo crowd), non utenti WordPress che lasciano recensioni su wordpress.org. Il lifetime a 29 EUR ti blocca il prezzo per sempre su quei clienti, e quando il plugin crescerà avrai un gruppo di utenti che paga meno di un caffè all'anno e pretende supporto. Con N=100, parliamo di 2.900 EUR una tantum contro un potenziale di 4.000 EUR/anno ricorrenti. Non vale la pena.
- (d) Tutto gratis i primi mesi: rimuove l'unico segnale di valore. Chi installa un plugin "gratis per sempre" non lo prende sul serio, non lascia recensioni, non lo consiglia. E quando poi metti il prezzo, perdi il 70% di quelli che non pagheranno mai.

**Il numero vero:** con (a), su un plugin nuovo senza backlink e senza budget, aspettati **80–200 installi nel primo mese** su wordpress.org (dato realistico per plugin nuovi nella categoria multilingual, che è affollata). La crescita dipende dalle recensioni e dalla posizione nei risultati di ricerca interni a wordpress.org, non dal prezzo del piano Pro.

---

## 2. I 7 PASSI DI LANCIO

| # | Passo | Chi | Tempo | Vale la pena? | Perché |
|---|-------|-----|-------|---------------|--------|
| 1 | **Sottomissione su wordpress.org** | Titolare (account già approvato con mee-table e mee-class) | 1 giorno per submit, 1–14 giorni di attesa review | **Sì, è il passo zero.** Senza questo, tutto il resto non esiste. | wordpress.org è il canale di distribuzione. Nessun altro canale porta installi reali per un plugin WordPress. Il fatto che l'account sia già approvato riduce il rischio di rifiuto. |
| 2 | **3 articoli SEO su breedartstudios.net** (vedi punto 3) | Titolare o consulente | 3 giorni di scrittura + pubblicazione | **Sì.** | "WPML alternative", "multilingual WooCommerce cheap" sono keyword con volume basso ma intenzione altissima. Con zero backlink, questi articoli non porteranno traffico organico per 4–6 mesi, ma servono come landing page da linkare nei forum e su Reddit. |
| 3 | **Risposte nei forum di supporto wordpress.org** (tag: multilingual, wpml, polylang) | Titolare | 2–3 ore/settimana, continuativo | **Sì, ma con disciplina.** | Rispondere a domande reali su problemi multilingue, menzionando mee-lang solo quando è pertinente. Costruisce credibilità e porta i primi 10–30 installi "caldi" (utenti che hanno un problema adesso). Non fare spam: una risposta forzata = ban. |
| 4 | **Reddit: r/Wordpress, r/webdev** | Titolare | 1 post di lancio + risposte a thread esistenti, ~2 ore totali | **Sì, una volta.** | Un post onesto tipo "I built a WPML alternative because I was tired of paying 99 EUR for WooCommerce" funziona. Reddit premia l'onestà e punisce il marketing. Aspettati 50–200 upvote se il post è genuino, 20–50 installi. Non ripetere: un solo post, poi solo risposte. |
| 5 | **Confronti "WPML alternative" su directory e blog altrui** | Titolare (outreach manuale) | 5–10 email a settimana, continuativo | **Ni.** | Scrivere a blog che hanno già articoli "best multilingual plugins" chiedendo di essere inclusi. Tasso di risposta: 5–10%. Su 50 email, 3–5 risposte, 1–2 inclusioni. Vale la pena ma è lento. Non è un passo di lancio, è un'attività di fondo. |
| 6 | **Product Hunt** | Titolare | 1 giorno di preparazione + giorno del lancio | **No, non adesso.** | Product Hunt porta traffico una tantum (200–500 visite) ma conversione bassissima per plugin WordPress (la gente su PH non usa WordPress). Meglio rimandare a quando c'è una storia da raccontare (es. "raggiunti 1000 installi"). |
| 7 | **AppSumo o simili (lifetime deal)** | Titolare | 2–4 settimane di negoziazione | **No, non al lancio.** | AppSumo porta volume (500–2000 clienti) ma sono cacciatori di offerte, non utenti WordPress fedeli. Tasso di rimborso alto (20–30%), supporto pesante, e ti blocca il prezzo. Ha senso solo dopo 6–12 mesi, se il plugin è stabile e vuoi un'iniezione di cassa. |

**Ordine reale:** 1 → 2 → 3 → 4 → 5 (in parallelo dal mese 2). I passi 6 e 7 non si fanno al lancio.

---

## 3. I 3 ARTICOLI DA SCRIVERE PER PRIMI

Vanno su **breedartstudios.net**, non su mee-table.com. Motivo: mee-table.com è il sito di un altro prodotto; mescolare i brand confonde Google e l'utente. breedartstudios.net è il sito del titolare e può ospitare contenuti su più prodotti.

| # | Titolo | A chi parla | Keyword target |
|---|--------|-------------|----------------|
| 1 | **"WPML Alternative in 2026: What Actually Works (and What Doesn't)"** | Chi cerca un'alternativa a WPML e ha già letto 3 articoli generici. Vuole un confronto onesto con limiti dichiarati. | "wpml alternative", "wpml alternative free", "wpml alternative woocommerce" |
| 2 | **"How to Migrate from WPML to a Cheaper Plugin Without Losing Your Translations"** | Chi ha già WPML, paga 99 EUR/anno, e vuole uscire ma ha paura di perdere il lavoro fatto. | "migrate from wpml", "switch from wpml", "wpml to polylang migration" |
| 3 | **"Multilingual WooCommerce Without Paying 99 EUR/Year: A Real Comparison"** | Chi ha un negozio WooCommerce e scopre che il piano Blog di WPML non basta. | "woocommerce multilingual plugin", "woocommerce multilingual free", "cheap woocommerce translation" |

**Nota onesta:** con zero backlink, questi articoli non porteranno traffico organico prima di 4–6 mesi. Servono come pagine di destinazione da linkare nelle risposte sui forum e su Reddit. Il traffico iniziale verrà dai canali diretti (forum, Reddit), non da Google.

---

## 4. I 3 ERRORI DI LANCIO CHE CI FANNO PERDERE I PRIMI UTENTI

### Errore 1: Dichiarare supporto Elementor quando non c'è

Nei fatti forniti: "NON ancora: testo dentro Elementor". Nel file `VETRINA-WORDPRESS.md` riga 31–32 si legge: *"Le pagine Elementor sono supportate e possono essere tradotte."* Nel file `CONFRONTO-WPML-POLYLANG.md` riga 16 si ammette: *"widget, campi personalizzati e builder richiedono una verifica specifica."*

Se il readme.txt su wordpress.org dice "funziona con Elementor" e un utente prova a tradurre una pagina Elementor e non funziona, arriva la recensione a 1 stella: *"Doesn't work with Elementor, misleading description."* Una recensione a 1 stella nei primi 30 giorni, quando hai 5 recensioni totali, ti abbassa la media a 3.8 e ti uccide la conversione.

**Correzione:** nel readme.txt, scrivere chiaramente "Elementor: non ancora supportato, in arrivo". La trasparenza genera fiducia; la promessa mancata genera recensioni negative.

### Errore 2: L'import rompe il sito dell'utente

Il file `PIANO.md` righe 60–66 descrive il protocollo di sicurezza per l'import (prova a vuoto, non spegnere l'altro plugin, non cancellare la fonte). Se questo protocollo non è implementato alla lettera nella versione 0.1.0, e un utente fa l'import da WPML e si trova con pagine duplicate o hreflang rotti, la recensione sarà: *"Broke my site. DO NOT INSTALL."*

Questo è il rischio più alto perché l'import è la feature di punta per acquisire utenti WPML esistenti. Se l'import non è blindato, meglio non pubblicizzarlo nella versione 0.1.0 e aggiungerlo nella 0.2.0 dopo averlo testato su 10 siti reali.

### Errore 3: Il readme.txt promette più di quello che il plugin fa

Il readme.txt attuale (riga 114) dice: *"Prima versione. Motore hreflang, copie collegate, pannello a sei schede (Lingue, Traduci, Negozio, SEO, Importa, Impostazioni), fornitori di traduzione con la chiave del cliente, WooCommerce dentro, import da WPML e Polylang."*

Se anche una sola di queste cose non funziona bene al momento della pubblicazione (es. l'import da Polylang ha un bug con le tassonomie, o il pannello Negozio mostra un errore su una configurazione WooCommerce specifica), l'utente si sente ingannato. Il readme.txt deve descrivere **solo quello che è stato testato su almeno 3 siti reali con temi diversi**. Tutto il resto va in "Coming soon" o si toglie.

---

## 5. VERDETTO IN 3 RIGHE

Il piano gratuito a 2 lingue con WooCommerce incluso è l'arma vera: nessun competitor offre questo a zero. Il prezzo 40/60 va tenuto così com'è; cambiarlo non porta un utente in più. Il rischio mortale non è il prezzo, è pubblicare su wordpress.org con promesse che il codice non mantiene ancora (Elementor, import Polylang): una recensione a 1 stella nei primi 30 giorni fa più danno di un anno di marketing fatto bene.