# Verdetto di gemini (google/gemini-3.8-flash)

gettoni in entrata: 10956 | in uscita: 3959 | secondi: 40 | tentativo: 1

---

### 1. Prezzo di lancio: confronto e scelta

| Opzione | Meccanica | Pro | Contro |
|---|---|---|---|
| **(a) Gratis / 40 / 60** (`PIANO.md:97-102`) | Free (2 lingue), Pro 40 €/anno (5 lingue), Agency 60 €/anno (illimitate/3 siti). | Margine ricorrente protetto fin dal giorno 1. | Nessun incentivo di urgenza per i primi acquirenti sconosciuti. |
| **(b) Gratis / 30 / 60** | Abbassa la Pro a 30 €/anno. | Più economica di WPML Blog (39 €), con WooCommerce dentro (`PIANO.md:100`). | Il differenziale psicologico tra 30 € e 40 € è irrilevante per chi cerca un plugin; dimezza solo la marginalità. |
| **(c) Prezzo lancio a vita primi N clienti (es. 29 € lifetime o bloccato)** | Licenza a vita (LTD) o canone 29 € bloccato per sempre solo per i primi 100 clienti. | **Massima velocità di conversione.** Crea scarsità reale, incentiva early adopter a rischiare su un plugin sconosciuto. Nessun costo server a nostro carico (`PIANO.md:80`: il plugin gira sul server cliente e la chiave API è sua). | Rischio debito di supporto futuro se il plugin ha bug. |
| **(d) Tutto gratis i primi mesi** | Tutte le funzioni sbloccate gratis a tempo. | Abbassa l'attrito a zero. | **Disastroso.** Quando introduci il paywall, gli utenti si sentono traditi, disinstallano e lasciano 1 stella su wordpress.org; attrae utenti che non pagheranno mai. |

* **Scelta vincente:** **Opzione (c)** limitata a **100 licenze a 29 € una tantum** (o 29 €/anno bloccato a vita) per il piano fino a 5 lingue. 
* **Perché non distrugge il conto:** `mee-lang` non ha costi di server intermedi (`readme.txt:15` e `PIANO.md:80`) e le chiamate API le paga il cliente (`PIANO.md:91-92`). Il costo marginale per utente è zero; l'unico vincolo è il supporto (`PIANO.md:107-109`). Cento clienti a 29 € portano 2.900 € immediati, 100 collaudatori su siti reali e le prime recensioni.

---

### 2. I 7 passi di lancio

| Ordine | Canale / Azione | Chi lo fa | Tempo stimato | Vale la pena? | Perché (dati e fatti) |
|---|---|---|---|---|---|
| **1** | **WordPress.org** (SVN, approvazione e scheda) | Sviluppatore | 1-2 giorni per approvazione (avete già mee-table/mee-class) + mezza giornata per commit | **SÌ** | È l'unico canale a costo zero che distribuisce a milioni di siti. Senza la directory ufficiale non si acquisisce credibilità né volumi organici. |
| **2** | **Confronti mirati "WPML Alternative"** (scheda e pagina dedicata) | Copywriter / Titolare | 1 giorno | **SÌ** | Intercetta chi è già furioso per i rinnovi o per i 99 € richiesti da WPML per WooCommerce (`PIANO.md:10-12` e `DOLORI-DEGLI-UTENTI.md:44-45`). È query ad altissimo intento commerciale. |
| **3** | **Reddit** (r/Wordpress, r/woocommerce) | Titolare | 2 ore a settimana (continuativo) | **SÌ** | Ogni settimana qualcuno chiede alternative a WPML/Polylang (`DOLORI-DEGLI-UTENTI.md:44-45`). Rispondere con trasparenza tecnica offrendo le prime licenze porta installazioni immediate e feedback duro. |
| **4** | **Forum ufficiali WordPress** (sezioni supporto/internazionalizzazione) | Supporto / Sviluppatore | 30 min al giorno | **SÌ** | Solo monitorando i problemi altrui (senza spam) per capire dove gli utenti si bloccano (`DOLORI-DEGLI-UTENTI.md:3-5`) e proporre soluzioni nel proprio changelog. |
| **5** | **Articoli su breedartstudios.net** | Copywriter | 2 giorni (per 3 articoli) | **NO (per ora)** | Senza backlink né autorità di dominio, gli articoli non rankeranno su Google per mesi. Scriverli serve solo come documentazione da linkare su Reddit o forum. |
| **6** | **Product Hunt** | Titolare | 1 giorno per preparazione asset | **NO** | Product Hunt è popolato da sviluppatori SaaS e curiosi di AI. I gestori di ecommerce WooCommerce con problemi di traduzione non cercano plugin lì. Spreco di tempo. |
| **7** | **AppSumo o simili** | Titolare / Commerciale | 3-5 giorni per listing e setup | **NO (subito)** | Trattiene tra il 30% e il 70% delle revenue e porta utenti iper-esigenti che intaserebbero il supporto prima ancora che il plugin gestisca menu ed Elementor (`PIANO.md:45-49`). Da valutare solo a maturità raggiunta. |

---

### 3. I primi 3 articoli su breedartstudios.net e dove pubblicarli

1. **Articolo 1:** *«Come passare da WPML a un multilingua leggero senza perdere traduzioni e URL»*
   * *Target:* Freelance e gestori di siti stanchi della complessità di WPML che temono di rompere la SEO durante la migrazione (`PIANO.md:18-23`, `PIANO.md:60-68`).
2. **Articolo 2:** *«WooCommerce multilingue senza spendere 99 €/anno: guida pratica con chiavi API personali»*
   * *Target:* Piccoli e medi store WooCommerce che vogliono vendere in 2-3 mercati senza costi fissi di moduli extra (`PIANO.md:9-12`, `PIANO.md:104-106`).
3. **Articolo 3:** *«Hreflang e x-default su WordPress: come evitare i 4 errori che distruggono il posizionamento all'estero»*
   * *Target:* Sviluppatori e consulenti SEO che cercano conformità tecnica pura (`PIANO.md:81-82`, `readme.txt:21`).

* **Dove pubblicarli:** Vanno pubblicati su **breedartstudios.net** (o direttamente creando una sezione blog/docs su mee-lang appena possibile). **Non pubblicarli assolutamente su mee-table.com**: mee-table tratta prenotazioni per la ristorazione; inquinare l'intento di ricerca e il pubblico di mee-table danneggerebbe entrambi i prodotti senza portare alcun beneficio SEO.

---

### 4. I 3 errori di lancio da 1 stella su WordPress.org

1. **Promettere Elementor e page builder prima che siano supportati:**
   In `VETRINA-WORDPRESS.md:30-33` è scritto: *"Funziona con Elementor? Compatibilità: le pagine Elementor sono supportate..."*. Ma nei fatti verificati il testo dentro Elementor **NON è ancora supportato**. Chi installa mee-lang su un sito Elementor e vede i testi non tradotti o il layout rotto (`DOLORI-DEGLI-UTENTI.md:19-23`) lascerà 1 stella immediata con titolo «Does not work with Elementor».
2. **Mancanza di traduzione dei menu e stringhe del tema:**
   Il plugin oggi non traduce voci di menu né testi di temi/plugin fuori da WooCommerce (`PIANO.md:48-49`). Un utente che attiva una seconda lingua si ritroverà la pagina tradotta ma header, footer e menu nella lingua madre. Se non è dichiarato chiaramente nella scheda, l'utente crederà che il plugin sia difettoso.
3. **Termini e categorie di WooCommerce non importati durante la migrazione:**
   In `PIANO.md:45-49` è specificato che i termini (categorie/tag) non si importano ancora. Se un utente migra da WPML convinto di avere lo shop pronto (`PIANO.md:67-68`, `readme.txt:26`) e scopre che le categorie dei prodotti sono scolllegate o perse nella seconda lingua, chiederà il rimborso o scriverà una recensione distruttiva per rottura del catalogo.

---

### 5. Verdetto in 3 righe

Lanciate subito la versione gratuita fino a 2 lingue su WordPress.org correggendo le false promesse su Elementor e menu, e aprite la vendita Pro a 29 € lifetime bloccata per i primi 100 utenti. Usate Reddit e il supporto forum per intercettare chi fugge dai costi di WPML, evitando per ora blog dispersivi o AppSumo. L'assistenza sui primi 100 negozi veri determinerà se mee-lang scalera' a 40 €/anno o fallirà per recensioni negative.