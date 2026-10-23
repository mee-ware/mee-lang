# Verdetto di glm53 (z-ai/glm-5.3)

gettoni in entrata: 17535 | in uscita: 2139 | secondi: 12 | tentativo: 1

---

# Verdetto da consulente: cosa rende mee-lang notevole al lancio

## 1. Voto funzione per funzione

| Funzione | Voto | Chi lo fa già | Perché |
|---|---|---|---|
| **Import da 5 plugin** (WPML, Polylang, TranslatePress, WPGlobus, qTranslate) | **9** | Non lo so per certo. So che esistono migratori sparsi (Polylang ha un import da WPML/CMS), ma un import a 5 fonti in un solo plugin nuovo non è standard. Se non lo sai, dillo: non ho fonte che lo faccia nessuno. | È l'unica funzione che attacca direttamente la base installata dei concorrenti. Chi ha WPML ha già pagato e ha già le traduzioni: l'import a prova di bomba (idempotente, annullabile, fonte mai cancellata, PIANO.md:22-23) è la leva che fa cambiare plugin senza paura. È anche la frase di vendita già decisa dal titolare (PIANO.md:67-68). |
| **WooCommerce in ogni piano** | **8** | Sì: WPML (multilingual WooCommerce a parte, PIANO.md:9-10) e Polylang Pro + modulo WooCommerce a 99 € (PIANO.md:99). Quindi non è una novità assoluta, è un **colpo di prezzo**, non di funzione. | Da sola non fa notare nessuno. Ma è l'argomento che chiude la vendita al webmaster di un negozio: "il negozio non si compra a parte" (readme.txt:23, 102-104). Va in vetrina come prezzo, non come feature. |
| **Chiave API del cliente / qualunque fornitore** | **7** | Sì, in parte: TranslatePress e Weglot vendono traduzione a consumo loro (DOLORI:25-28), ma plugin come Autonomi o Loco Translate permettono fornitori esterni. Non lo so con certezza per WPML. | "Nessuna chiave nostra, nessun pacchetto di parole, prezzo fisso" colpisce il dolore n. 3 dei forum (DOLORI:25-30). È differenziante verso TranslatePress/Weglot, non verso WPML. |
| **Memoria traduzioni + testo a mano intoccabile** | **7** | Non lo so. La memoria di traduzione esiste nei servizi professionali (Crowdin, Lokalise), nei plugin WP non è comune. | Il "a_mano = 1 non si ritocca mai" (PIANO.md:44, readme.txt:38, 100) risponde al dolore n. 1 (aggiornamenti che cancellano il lavoro, DOLORI:8-17). Ma è un argomento da seconda riga: lo capisce chi è già stato bruciato, non chi sceglie al primo sguardo. |
| **Lingua sospetta** ("questo blocco è rimasto in italiano") | **6** | Non lo so di nessun concorrente. | Onesto e utile, ma è un dettaglio di qualità, non una leva di lancio. Nessuno cambia plugin per questo. |
| **Contesto visivo** | **5** | Non lo so. | Da fonte non deduco cosa sia esattamente (AUDIT:12 lo cita senza dettagli). Se è "vedi la traduzione dentro la pagina", è UX, non selling point da prima riga. |
| **SEO multilingua (hreflang + x-default, nessun hreflang fantasma)** | **6** | Sì: WPML e Polylang lo fanno entrambi, e bene (CONFRONTO:20). | Non è differenziante come funzione. Lo è come **verificabilità**: "hreflang giusti verificabili in un clic" (DOLORI:56) è un modo di dirlo, ma il tag in sé ce l'hanno tutti. |
| **Prezzo 0 / 30 / 60 €** | **9** | Sì, Polylang ha un gratis vero; ma nessuno ha "WooCommerce dentro in ogni piano a 30 €". | Il prezzo È la strategia: il titolare stesso dice che a 30 € regge solo se nessuno scrive al supporto (PIANO.md:105-107). Attenzione: il gratis fino a 2 lingue con WooCommerce rischia di cannibalizzare il piano da 30. |
| **Doppiaggio video L1** | **4 dentro mee-lang** | Sì, come servizio: HeyGen, Rask, ElevenLabs dubbing. Non lo so come plugin WordPress. | Non c'entra niente con il posizionamento "plugin multilingue essenziale" (PIANO.md:75-76). Mischiarlo nel lancio confonde la vetrina. |
| **Lip-sync L2** | **1** | Zero codice (AUDIT:9), zero prezzo, zero prove. Vendere aria. | Non esiste. Non se ne parla al lancio, punto. |

## 2. Le 3 funzioni in prima riga della vetrina

1. **Import da WPML/Polylang senza rifare niente**: «Hai già WPML o Polylang? Importiamo tutte le tue traduzioni così come stanno, la fonte non si tocca finché non sei tu a spegnerla.»
2. **Prezzo fisso, negozio dentro**: «WPML 99 € e il negozio lo paghi a parte. mee-lang 30 €, WooCommerce compreso, nessun pacchetto di parole da ricomprare, le traduzioni restano tue anche se disinstalli.»
3. **La chiave è tua**: «Traduci con l'API che vuoi (Groq, DeepL, OpenAI, Ollama locale) o a mano: la chiave è tua, non passa da nessun server nostro, il front-end non fa mai una chiamata di rete.»

## 3. Il doppiaggio video: dentro, add-on o a parte?

**Servizio a parte, su dominio/pagina sua.** Motivi:
- mee-lang è "plugin puro, nessun server nostro in mezzo" (PIANO.md:79-80, readme.txt:15). mee-dub invece è un servizio con operatori, coda, pagamenti Mollie, storage (FLUSSO-ORDINE:33-49): è un'azienda diversa con costi diversi. Metterlo come scheda dentro mee-lang contraddice la promessa "nessun server nostro".
- Il pubblico è diverso: e-commerce e YouTuber (PIANO-VENDITA:5-7) vs webmaster WordPress.
- La parola con più traffico di tutto il progetto è "video translation" (14.800/mese, AUDIT:16, MISURE:29): merita una pagina sua, non un angolino del plugin.
- **Aiuta o distrae?** Distrae il lancio di mee-lang se fatto insieme. Ma il traffico è 100 volte quello di "alternativa wpml" (che è 0, MISURE:12): se devi scegliere dove mettere l'energia SEO, la pagina video translation vince. Sono due lanci in serie, non in parallelo.

## 4. I 3 rischi più grossi

1. **Il piano da 30 € non regge se il supporto esiste.** Lo dice il titolare stesso (PIANO.md:105-107). Un plugin multilingue con WooCommerce, Elementor e 5 importatori genera ticket per definizione. Un solo cliente con un negozio rotto in un forum pubblico ammazza la reputazione al lancio.
2. **Compatibilità Elementor/page builder non provata.** Il dolore n. 2 dei forum è proprio quello (DOLORI:19-23), l'audit dice "mai provato su temi veri" (AUDIT:7), e il confronto ammette che builder e campi ACF richiedono verifica specifica (CONFRONTO:16-17). Se al lancio esce "Elementor crash while using mee-lang", sei morto.
3. **Vendere cose che non esistono.** Lip-sync è aria (AUDIT:9), la pagina mee-table.com/mee-lang è un 404 già linkata alle IA (AUDIT:8), i prezzi di mee-dub sono tutti "da definire" (PAGINA-VENDITA:29-43), 2 prove su 21 sono rosse con un file spazzatura nell'indice (AUDIT:4-5). Il mercato WP è pieno di plugin che promettono e non consegnano: sei uno di quelli finché non pulisci.

## 5. Verdetto in 3 righe

Sì, c'è qualcosa di speciale: **l'import a 5 fonti + prezzo fisso con WooCommerce dentro** è una combinazione che nessuno dei documenti dimostra già offerta da un concorrente, e attacca la base installata dove fa male. Ma il resto (hreflang, SEO, memoria) è parità con WPML/Polylang: da solo non fa notare nessuno. Prima di qualsiasi lancio: prove verdi, Plugin Check, temi veri con Elementor e la pagina che oggi è un 404 — altrimenti il prezzo basso serve solo a farti arrivare prima i clienti arrabbiati.