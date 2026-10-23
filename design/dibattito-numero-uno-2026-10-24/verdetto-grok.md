# Verdetto di grok (x-ai/grok-4.7)

gettoni in entrata: 10055 | in uscita: 1819 | secondi: 34 | tentativo: 1

---

**1. Verdetto.** No. Oggi non siete innovativi abbastanza da diventare il numero uno. Avete un prezzo che punge (50 € con Woo dentro, chiave del cliente, memoria, “a mano non si tocca”, sospetto lingua) e un import che adotta senza cancellare: è un buon colpo commerciale, non un prodotto che fa cambiare plugin. Il numero uno si sceglie perché il sito intero parla l’altra lingua. Voi, per ammissione vostra, non traducete menu, stringhe di tema/plugin (solo Woo), né il testo dentro Elementor e gli altri builder. Senza quello, hreflang e copie collegate sono un motore a metà: il visitatore vede header, footer, bottoni e landing in italiano. Il piano stesso dice che l’hreflang non è ancora agganciato a tutte le superfici e che l’ordine di lavoro è ancora scheletro. A 50 € il conto regge solo se nessuno scrive al supporto: con questi buchi scriveranno tutti.

**2. Minimo senza cui nessuno cambia.**

| Funzione | mee-lang |
|---|---|
| URL per lingua stabili, niente loop di redirect | sì (dichiarato; da verificare su cache/CDN) |
| hreflang + x-default solo sulle lingue davvero tradotte, su post, pagine, prodotti, archivi, tassonomie | parziale: motore sì, aggancio a tutte le superfici no (`PIANO.md` 113–119) |
| Copie vere, collegate, editabili nell’editor normale | sì |
| Menu tradotti (voci, posizioni, home per lingua) | **no** |
| Stringhe di tema e plugin (gettext), non solo Woo | **no** |
| Testo dentro Elementor / page builder | **no** |
| Widget, footer, header, shortcode visibili | **no** (il confronto lo ammette: widget e builder da verificare) |
| Woo: prodotto, varianti, termini, pagine negozio | sì (dichiarato) |
| Email WooCommerce (ordine, stati) | **non lo so se c’è**: nel piano è in lista “da tradurre”, nel readme il changelog non le nomina |
| Categorie/tag del blog tradotti e filtrati in front | **no** (import termini esplicitamente fuori) |
| SEO per lingua (title, description, alt) + canonical coerente | sì SEO; canonical “da controllare”, non chiuso |
| Selettore lingue | sì |
| Import da WPML/Polylang senza distruggere | sì (post e stringhe in memoria). Termini no. TranslatePress “priorità bassa / costoso” |
| Traduzione a mano che non viene sovrascritta + memoria | sì |
| Prezzo fisso, niente crediti-parole | sì |
| Licenza che si può comprare e rinnovare | **no** |
| Su wordpress.org, con aggiornamenti e Plugin Check passato | **no** |
| Non rompere media, immagini in evidenza, slug home | non dimostrato |

Senza le quattro righe in grassetto “no” (menu, gettext, builder, termini) un sito reale non è multilingue. Il resto è contorno.

**3. Cinque idee che i grandi, per quanto ne so, non fanno così.** Se non sono sicuro: non lo so.

1. **Blocco “lingua sospetta” in revisione, non in produzione silenziosa.** Il motore c’è. I grandi segnalano stringhe mancanti; un avviso per blocco rimasto nella lingua di partenza, con foto della pagina, non lo so se qualcuno lo fa sul serio. Difficoltà: 8–15 giorni se l’estrazione blocchi esiste già; 40+ se va costruita per Gutenberg. Peso sulla scelta: medio. Utile dopo che il sito è già tradotto, non fa firmare il contratto.
2. **Contesto visivo: traduci guardando le foto della pagina.** Non lo so se TranslatePress (editor visuale) copre già il 70% di questa promessa. Se la vostra è solo “thumbnail accanto alla stringa”, è una feature da demo, non un motivo di switch. 10–20 giorni. Peso: basso-medio.
3. **Import che adotta i post esistenti, idempotente, annullabile, fonte mai cancellata.** WPML/Polylang non importano l’uno dall’altro in questo modo. Questa sì è diversa. Il lettore WPML/Polylang, se il codice regge i tre meta, è quasi fatto; chiuderlo con prova a vuoto e termini è 15–25 giorni. Peso: **alto** per chi paga già 99 €. È l’unica leva di acquisizione che avete.
4. **Chiave del cliente (Groq/OpenRouter/Ollama) + memoria + a mano intoccabile, prezzo fisso.** I grandi vendono i loro crediti. Questa combinazione, così com’è, non la vedo nei listini WPML/Weglot. Il rischio è supporto (“la mia chiave Groq non va”). 0 giorni se è già vero nel codice; 20 giorni per renderlo impossibile da configurare male. Peso: alto sul prezzo, basso se la prima pagina tradotta esce storta.
5. **Prova a vuoto dell’import in italiano chiaro** (“84 gruppi, 173 pagine, 4 lingue, termini non toccati”). Non lo so se qualcuno la fa così secca. 5–8 giorni sopra l’import. Peso: alto in fase di switch, zero per chi parte da zero.

Non contate come “nuovo”: hreflang, copie collegate, selettore, SEO per lingua, Woo base. Li hanno già.

**4. Ordine, 60 giorni, per farsi notare — non per finire il prodotto.**

Settimane 1–2: una landing vera (tema block + un tema Elementor) tradotta per intero in DE, URL `/de/`, menu, footer, un prodotto Woo, email ordine, hreflang verificabile in un clic. Se Elementor non esce tradotto, non pubblicate nulla: è il dolore n. 2 del vostro stesso documento.

Settimane 2–4: menu + gettext di tema/plugin sulle stringhe visibili (non “tutte le stringhe del mondo”). Senza questo la demo mente.

Settimane 3–5: chiudere l’import WPML e Polylang con prova a vuoto, e **dire in faccia** che i termini non entrano finché non entrano. Poi i termini, perché un negozio senza categorie tradotte non si vende.

Settimane 5–7: licenza (2 lingue gratis / 5 / illimitate+3 siti) e una pagina prezzi con la frase già decisa. Senza cassa non esiste un prodotto, esiste un repo.

Settimane 6–8: tre siti importati da WPML (anche finti, con dati veri), video di 90 secondi, niente wordpress.org finché Plugin Check e un aggiornamento che non cancella traduzioni non sono verdi. Pubblicare su .org senza questo vi uccide nelle recensioni, non vi fa notare.

**5. Il rischio che vi uccide.** Non è WPML a 99 €. È un aggiornamento — vostro o di Elementor — che lascia il sito mezzo tradotto, menu nella lingua sbagliata, o redirect a loop, e voi a 50 € senza margine di supporto. Il titolare l’ha già scritto: a quel prezzo il plugin deve capirsi in dieci secondi e non generare ticket. I clienti non perdonano un update che cancella lavoro (`DOLORI` §1). Voi non avete ancora modello termini, non avete builder, non avete licenza, non siete su .org, e il confronto onesto dice già di restare su WPML/Polylang se servono integrazioni mature. Il primo sito agenzia che si rompe in produzione, con la fonte WPML spenta perché “avevamo detto di spegnerla”, chiude il prodotto. La rete di sicurezza (non cancellare la fonte) vale zero se il cliente la spegne il giorno uno perché gliel’avete venduta come switch.