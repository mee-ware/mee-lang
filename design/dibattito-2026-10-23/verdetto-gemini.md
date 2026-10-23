# Verdetto di gemini (google/gemini-3.8-flash)

gettoni in entrata: 18648 | in uscita: 4179 | secondi: 34 | tentativo: 1

---

Ecco l'analisi di prodotto su **mee-lang** e **mee-dub**.

---

### 1. Voto e analisi per OGNI funzione

* **Import da 5 plugin (WPML, Polylang, TranslatePress, WPGlobus, qTranslate)**
  * **Voto: 8/10**
  * **Chi lo fa:** Polylang offre un plugin separato per importare da WPML (*WPML to Polylang*); TranslatePress ha un tool di migrazione per WPML. Da 5 fonti diverse insieme non lo fa nessuno in modo nativo.
  * **Perché:** È la leva perfetta per il "vampirismo di mercato": abbassa a zero l'attrito di cambio per chi è stufo di WPML. Ma attenzione: in `PIANO.md:45-49` ammettete che non importate né termini (categorie/tag) né commenti, e non avete il filtro gettext. Se l'import tronca le categorie di un e-commerce, il cliente vi abbandona dopo 5 minuti.

* **WooCommerce incluso in ogni piano (anche gratis)**
  * **Voto: 9/10**
  * **Chi lo fa:** TranslatePress permette di tradurre WooCommerce nella versione base; WPML lo fa pagare caro (richiede il piano superiore o componenti add-on, `PIANO.md:9-10`); Polylang vende l'add-on *Polylang for WooCommerce* a 99 € a parte (`PIANO.md:99`).
  * **Perché:** È il tasto più doloroso per gli utenti WordPress. Far pagare il webshop a parte è percepito come una tassa odiosa. Dare WooCommerce gratis a 2 lingue e a 30 € fino a 5 lingue (`PIANO.md:97-98`) demolisce l'argomento di vendita principale di Polylang Pro e WPML.

* **Chiave API del cliente / qualunque fornitore (BYOK: Groq, OpenAI, Ollama, DeepL)**
  * **Voto: 8.5/10**
  * **Chi lo fa:** TranslatePress consente di inserire la propria chiave Google Translate o DeepL. Nessun concorrente mainstream supporta però LLM generici via API aperta (Groq, OpenRouter, modelli locali Ollama come in `readme.txt:33`). WPML e Weglot forzano i loro crediti o abbonamenti a consumo (`DOLORI-DEGLI-UTENTI.md:25-29`).
  * **Perché:** Distrugge l'ansia da "bolletta che sale da sola" e svincola mee-lang dal rischio finanziario di anticipare o rivendere token AI.

* **Memoria traduzioni + testo a mano intoccabile**
  * **Voto: 6/10**
  * **Chi lo fa:** Tutti (WPML, Polylang, TranslatePress, Weglot).
  * **Perché:** È requisito minimo vitale (table stakes). Se un aggiornamento o una traduzione automatica sovrascrivesse le modifiche manuali, il plugin verrebbe disinstallato con recensione a 1 stella (`DOLORI-DEGLI-UTENTI.md:8-15`). Non è un fattore differenziante, è solo decenza architetturale.

* **Lingua sospetta (segnalazione blocchi rimasti in lingua originale)**
  * **Voto: 7.5/10**
  * **Chi lo fa:** Weglot e WPML mostrano percentuali di completamento, ma un vero rilevatore euristico che dice *"questo blocco è rimasto in italiano"* (`DOLORI-DEGLI-UTENTI.md:16-17`) dentro la dashboard non lo pubblicizza nessuno in questi termini pratici.
  * **Perché:** Risolve il terrore numero 1 di chi pubblica: mandare online pagine ibride mezze tradotte e mezze no. Dà valore immediato alla qualità percepita senza costi computazionali gravi.

* **Contesto visivo**
  * **Voto: 4/10**
  * **Chi lo fa:** TranslatePress ne ha fatto la sua intera identità ("translate directly from the front-end"). Anche Weglot ha l'in-context visual editor.
  * **Perché:** Se provate a venderlo come novità, TranslatePress vi asfalta: il loro editor visivo front-end esiste da anni ed è maturo. In `AUDIT-E-PIANO-2026-10-23.md:12` viene citato come presente, ma su Gutenberg/Elementor farlo bene senza rompere script è un incubo tecnico.

* **SEO multilingua (hreflang, x-default, JSON-LD, URL separati)**
  * **Voto: 5/10**
  * **Chi lo fa:** Tutti i plugin a pagamento (WPML, Polylang Pro, TranslatePress con SEO Pack, Weglot).
  * **Perché:** Se non fai hreflang e URL dedicati, non sei un plugin multilingue professionale. Il JSON-LD citato in `VETRINA-WORDPRESS.md:16-17` è utile, ma non è una ragione d'acquisto per cui un cliente cambia fornitore.

* **Prezzo 0 / 30 / 60 € all'anno**
  * **Voto: 9.5/10**
  * **Chi lo fa:** Nessuno con queste caratteristiche. Polylang Pro + WooCommerce = circa 198 €/anno; WPML = da 99 €/anno (`PIANO.md:98-100`); Weglot parte da oltre 200 €/anno.
  * **Perché:** In un mercato saturo dove il prodotto medio è percepito come "troppo caro, complicato e instabile", il prezzo stracciato a parità di funzioni WooCommerce è l'unica vera ariete di sfondamento al giorno zero.

* **Doppiaggio video L1 (voce sostituita via TTS/ffmpeg)**
  * **Voto: 2/10 (come leva di lancio di mee-lang)**
  * **Chi lo fa:** Nessun plugin multilingue per WordPress. Servizi esterni AI come HeyGen, ElevenLabs, Rask.ai.
  * **Perché:** Chi cerca un plugin per tradurre pagine, menu e prodotti WooCommerce su WordPress non sta cercando un generatore video via CLI/Python. È un disallineamento totale di target d'acquisto (Buyer Persona).

* **Lip-sync L2 (bocca allineata)**
  * **Voto: 1/10**
  * **Chi lo fa:** HeyGen, SyncLabs, Runway.
  * **Perché:** In casa avete **zero codice** (`AUDIT-E-PIANO-2026-10-23.md:9`). Promettere o sbandierare al lancio qualcosa che richiede farm di GPU esterne quando non c'è nemmeno una riga di codice significa perdere credibilità all'istante.

---

### 2. Le 2-3 funzioni in prima riga della vetrina e frase di vendita

Le tre funzioni reali che fanno leva sui dolori certificati (`DOLORI-DEGLI-UTENTI.md:8-38`):
1. **WooCommerce multilingue nativo e senza costi extra.**
2. **Import diretto da WPML/Polylang senza perdere una riga di testo.**
3. **Usa la tua chiave API (OpenAI/Groq/DeepL): nessun pacchetto parole da ricomprare.**

* **Frase di vendita:**
> **«Traduci tutto il tuo sito WordPress e WooCommerce a 30 € all'anno. Importa il lavoro già fatto su WPML in un clic, senza pacchetti parole e senza pagare il negozio a parte.»**

---

### 3. Il doppiaggio video: collocazione e impatto

* **Collocazione obbligatoria:** **Servizio SaaS/on-demand a parte** su piattaforma web dedicata (es. su `mee-table.com`), totalmente slegato dal repository del plugin WordPress.
* **Aiuta o distrae?** **Distrae e danneggia il lancio se inserito in mee-lang.** 
  * Un plugin multilingua WordPress deve passare la revisione di WordPress.org (`AUDIT-E-PIANO-2026-10-23.md:25-29`), essere leggero e non fare chiamate esterne pesanti (`VETRINA-WORDPRESS.md:18-19`).
  * Il backend di doppiaggio usa Python, ffmpeg, Faster-Whisper ed edge-tts (`mee-dub/PIANO.md:10-25`), roba che non gira sugli hosting condivisi dei clienti WordPress (SiteGround, Aruba, Bluehost). 
  * Il volume di ricerca Ubersuggest di "video translation" (14.800/mese USA, `MISURE-UBERSUGGEST.md:29`) indica un mercato transazionale SaaS per video editor e agenzie, non per webmaster che cercano di configurare l'hreflang. Metterlo dentro mee-lang genererebbe solo confusione e ticket di supporto ingestibili.

---

### 4. I 3 rischi più grossi (cosa ci fa fallire)

1. **Il supporto clienti uccide la marginalità a 30 €/anno (`PIANO.md:105-107`).**
   A 30 € all'anno, un singolo ticket di un cliente a cui Elementor o un tema custom va in conflitto con i permalink `/de/` mangia il margine di due anni di licenza. Senza compatibilità blindata e testata sul campo con i page builder, il supporto vi affoga.
2. **Import incompleto che distrugge cataloghi complessi.**
   Come ammesso in `PIANO.md:45-48`, mee-lang **non importa termini (categorie e tag) né commenti**. Se un e-commerce migra da WPML e si ritrova con 500 prodotti orfani di tassonomia nella lingua tradotta, chiederà il rimborso immediato e vi recensirà male nei forum.
3. **Mancanza di compatibilità certificata con Elementor/Gutenberg (`DOLORI-DEGLI-UTENTI.md:19-24`).**
   In `AUDIT-E-PIANO-2026-10-23.md:7` è scritto chiaramente: *"Mai provato: Plugin Check, temi veri su Playground, telefono 375 px"*. Se il motore di sostituzione stringhe spacca i layout json di Elementor al primo salvataggio, gli utenti torneranno di corsa a Polylang.

---

### 5. Verdetto in 3 righe

Nessuna funzione tecnica isolata è un miracolo mai visto: mee-lang è speciale **esclusivamente per la combinazione tra prezzo aggressivo, WooCommerce sbloccato di serie e migrazione indolore da WPML**. 
Dimenticate il doppiaggio video, che è un altro business e vi farebbe solo disperdere energie. 
Chiudete i test di compatibilità con Elementor e i temi reali, altrimenti a 30 euro all'anno fallirete sepolti dai ticket di assistenza.