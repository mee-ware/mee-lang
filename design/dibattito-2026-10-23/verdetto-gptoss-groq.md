# Verdetto di gptoss-groq (openai/gpt-oss-120b)

gettoni in entrata: 17186 | in uscita: 1650 | secondi: 46 | tentativo: 1

---

**1. Valutazione delle funzioni (voto 1‑10, concorrenza nota, motivazione)**  

| Funzione (come indicata) | Voto | Concorrente che la offre (se sì) | Perché è una leva / perché non lo è |
|---------------------------|------|----------------------------------|------------------------------------|
| **Import da 5 plugin (WPML, Polylang, TranslatePress, WPGlobus, qTranslate)** | **9** | WPML **non** importa (vedi PIANO.md riga 15‑16) – Polylang **non** importa (riga 45‑48) – TranslatePress **solo export** (riga 50‑52) – altri “non lo so” (riga 55‑58). | Nessun concorrente offre importazione completa; è il punto di rottura per chi vuole migrare senza rifare a mano. |
| **WooCommerce incluso in ogni piano** | **8** | WPML richiede acquisto separato (PIANO.md riga 10‑12, 99‑100). Polylang Pro richiede extra (riga 99‑100). | Il valore è alto perché il multilingua + shop è il “pain point” (DOLORI‑DEGLI‑UTENTI.md riga 25‑30). |
| **Chiave API del cliente / qualunque fornitore** | **7** | WPML usa chiave propria (riga 71‑72 del README). Polylang non ha API integrata. | Flessibilità totale, evita lock‑in. |
| **Memoria traduzioni + testo a mano intoccabile** | **8** | WPML memorizza traduzioni ma le riscrive se si ritraduce (non garantito). Polylang non ha memoria a blocchi. | Riduce costi API e garantisce che le correzioni manuali non vengano sovrascritte (README riga 37‑39). |
| **Lingua sospetta (motore “sospetto”)** | **6** | Non presente in WPML/Polylang (non menzionato). | Aiuta a evitare falsi “tradotti” – risponde al dolore “aggiornamenti cancellano traduzioni” (DOLORI‑DEGLI‑UTENTI.md riga 8‑14). |
| **Contesto visivo (supporto a Elementor, builder)** | **7** | Elementor è noto per rompere Polylang (DOLORI‑DEGLI‑UTENTI.md riga 19‑23). WPML ha integrazioni ma non garantite. | Compatibilità dimostrata è un forte differenziatore. |
| **SEO multilingua (hreflang, x‑default, JSON‑LD, meta per lingua)** | **9** | WPML e Polylang hanno hreflang (PIANO.md riga 149‑150, 152‑153) ma non JSON‑LD. | Hreflang è già pronto (PIANO.md riga 6‑7, 111‑118) e JSON‑LD è unico (VETRINA‑WORDPRESS.md riga 16‑17). |
| **Prezzo 0/30/60 (gratis 2 lingue, 30 €/anno ≤5, 60 €/anno illimitate)** | **10** | WPML 69 €/anno + extra shop (PIANO.md riga 9‑12, 99‑100). Polylang Pro 99 €/anno + 99 €/anno shop (PIANO.md riga 99‑100). | Il prezzo è il più basso del mercato e risponde al dolore “sistemi a crediti e rinnovi” (DOLORI‑DEGLI‑UTENTI.md riga 25‑30). |
| **Doppiaggio video L1 (voce sostituita)** | **5** | Nessun concorrente multilingua WP offre doppiaggio integrato. | È un servizio aggiuntivo, ma non core del plugin; può attrarre un segmento di mercato (Ubersuggest.md riga 30‑31). |
| **Lip‑sync L2 (bocca allineata)** | **3** | Non implementato né in mee‑lang né in concorrenti (AUDIT‑E‑PIANO.md riga 9‑10). | Richiede hardware/servizi costosi, non pronto per il lancio. |

**2. Le 2‑3 funzioni da mettere in prima riga della vetrina (frase di vendita)**  

1. **“Importa le tue traduzioni WPML/Polylang in un click e paga un quarto del costo”** – la frase è già decisa dal titolare (PIANO.md riga 67‑68).  
2. **“WooCommerce multilingua incluso, senza costi aggiuntivi”** – evidenzia il vantaggio economico (PIANO.md riga 98‑103, 149‑153).  
3. **“Hreflang perfetto + JSON‑LD per SEO multilingua, senza ghost‑links”** – unico rispetto a WPML/Polylang (PIANO.md riga 149‑152, VETRINA‑WORDPRESS.md riga 16‑17).  

**3. Dove collocare il doppiaggio video?**  

- **Add‑on separato**. L’audit (AUDIT‑E‑PIANO.md riga 41‑44) indica che il lip‑sync è “livello 2” ancora senza codice. Mee‑lang è già complesso; aggiungere L1 ora rischia di diluire il messaggio “plugin multilingua”. Un add‑on permette di lanciare mee‑lang subito (focus su traduzione testuale) e, una volta stabilito, vendere mee‑dub come servizio premium (vedi PIANO‑VENDITA.md riga 41‑44).  

**4. I 3 rischi più grossi**  

1. **Instabilità del core** – 2 test rossi su 21 (AUDIT‑E‑PIANO.md riga 3‑5) e file “>>>>>>> REPLACE” contaminano il repository; se il plugin arriva su WordPress.org con bug, la reputazione cade subito.  
2. **Mancata compatibilità con page‑builder** – Elementor è citato come “dolore più grande” (DOLORI‑DEGLI‑UTENTI.md riga 19‑23). Se le pagine non si traducono o si rompono, gli utenti abbandoneranno.  
3. **Perdita di traduzioni in aggiornamenti** – il timore più forte (DOLORI‑DEGLI‑UTENTI.md riga 8‑14). Anche se il motore “sospetto” è presente (PIANO.md riga 16‑18), deve essere testato a fondo su aggiornamenti WordPress/WooCommerce.  

**5. Verdetto (3 righe)**  

Mee‑lang ha tre veri “killer features” – importazione senza sforzo, WooCommerce incluso e SEO impeccabile – che lo rendono subito distinguibile in un mercato saturo. Il prezzo ultra‑competitivo è il vero acceleratore di adozione; il rischio principale è la stabilità del codice e la compatibilità con i builder più usati. Lancia subito il core, tieni il doppiaggio come add‑on premium e concentrati su test, documentazione e supporto ultra‑snello.