# Verdetto di mimo (opencode/mimo-v2.6-flash-free)

Ho cercato: 1 fetch su `wordpress.org/plugins/search/hreflang/` (oggi), 4 ricerche web (benchmark conversione Freemius/ChargePanda/Gatilab, casi reali SEOPress/Spotlight/TranslatePress, analisi joost.blog 2026 sui plugin nuovi). Non ho verificato i prezzi WPML/TranslatePress/Polylang (li do per tuoi, letti ieri) né le installazioni di TranslatePress 400k: non le ho viste. GTranslate 900k e Weglot 50k li ho visti io sulla pagina di ricerca.

---

## 1. Licenze a vita vendute nei primi 12 mesi — STIME

**Installazioni attive a 12 mesi** (layer 1):

| | Installazioni attive | Fonte del numero |
|---|---|---|
| Pessimista | 500 | joost.blog (2026): i plugin nuovi «basically never show up in search results»; solo quelli promossi da plugin/temi grandi crescono. Zero marketing, zero partner |
| Media | 2.000 | nicchia `hreflang` debole + import WPML/Polylang come leva |
| Ottimista | 5.000 | SEOPress: 10.000 in 12 mesi (2017, dev part-time); TranslatePress: 20.000 in 12 mesi (2018). Siamo nel 2026, mercato saturo, partenza più lenta |

**Dato a tuo favore, verificato oggi:** su `hreflang` wordpress.org restituisce 235 plugin, il primo risultato è *Hreflang Manager* con **8.000 installazioni**, il terzo *Hreflang Customizer* con **40**. L'ordine non è per installazioni ma per pertinenza del testo: un plugin nuovo con "hreflang" nel titolo può entrare in prima pagina. Su "multilingual" invece muri da 900k/400k, non li affronti.

**Conversione (layer 2):**

- Benchmark Freemius: **1,51%** free→paid; range sano 1-3%, forte 7%; 2-5% vale per gate che non coprono il caso d'uso principale.
- **Il nostro gate regala il caso più comune**: sito italiano + inglese = 2 lingue = gratis. Quindi il 60-70% degli installi non avrà mai motivo di pagare. Tiro verso il basso: **0,8%**.
- Contropartita che tira su: chi arriva da WPML/Polylang spende già 99-199 € **all'anno** e migra con l'import; i negozi con 3+ lingue pagano. Tiro verso l'alto: **1,8%**.

**Risultato (stime, non misure):**

| | Licenze | Ricavo lordo* |
|---|---|---|
| Pessimista | **4** | ~800 € |
| Media | **22** | ~4.600 € |
| Ottimista | **90** | ~19.000 € |

*Mix 75% Pro / 25% Illimitato, prezzo medio ~210 €.

**La differenza che ti dichiaro per primo:** nel caso pessimistico 4 licenze non pagano neanche un anno di manutenzione (vedi punto 4). Il caso base (22) ci esce appena. I primi 90 giorni danno il numero vero: installazioni + conversione misurate ricalibrano tutto.

---

## 2. Offerta di lancio «prime 500 licenze»

**No a 500.** A 22 licenze l'anno, 500 sono **23 anni**. Nessuno ci crede, e su un plugin con 0 recensioni la scarsità finta si vede da subito (le installazioni e le stelle sono pubbliche su .org).

**Sì a un'offerta di lancio**, perché il suo unico scopo non è vendere molto: è **comprare le prime 20 recensioni**, che è ciò che muove la ricerca su wordpress.org. Con 0 traffico a pagamento, uno sconto converte i primi ~30 visitatori e basta.

- **Durata, non quantità**: 60 giorni dall'approvazione.
- **Se vuoi per forza un numero**: 100, non 500 (raggiungibile in 12-18 mesi, resta onesto).
- **Costo massimo**: 30 licenze × 50 € di sconto = **1.500 €**. È il budget marketing che non hai.

---

## 3. Prezzo finale — numeri esatti

| Voce | Listino | Lancio (60 giorni) |
|---|---|---|
| **Pro** (fino a 5 lingue, 1 sito, a vita) | **199 €** | **149 €** |
| **Pro illimitato** (lingue illimitate, 1 sito, a vita) | **299 €** | **249 €** |
| Rivenditore (max 20%) | 159 € / 239 € | 119 € / 189 € |
| Piano agenzia | **non esiste** (deciso) | — |

Regole: -25% massimo, mai di più; dopo i 60 giorni rientro a 199/299 e **mai più sotto**. Su un prodotto a vita lo sconto è perduto per sempre (niente rinnovi che lo recuperano), quindi è l'unico sconto che concedi tutto l'anno.

Perché 199 regge: Polylang Pro + WooCommerce sono 198 € **all'anno**, WPML 99-199 €/anno. A 199 € una tantum si ripaga in un anno e poi è gratis. Prezzo non è il problema, lo è il volume.

---

## 4. Il rischio «a vita»: come lo copriamo

**Prima il costo fisso, in numeri:**
- Manutenzione (compatibilità WP: 3 major release/anno; WooCommerce: ~6 release/anno): **50-70 h/anno × 60 €/h = 3.000-4.200 €/anno**. È fisso, non scala con i clienti.
- **Soglia: 19-21 licenze vendute all'anno pagano la manutenzione per sempre.** 10 anni = ~36.000 € = **181 licenze cumulative**. Sotto questo numero il modello a vita perde soldi.
- **Assistenza è la bomba a orologeria, non gli aggiornamenti:** il benchmark letto oggi dice 3-7% degli installi al mese apre un ticket. Su 2.000 installazioni gratis = **60-140 richieste al mese**. Non è sostenibile, punto.

**La copertura che non tradisce «compri e resta tuo»** — separa tre cose che sembrano una:

1. **Licenza = a vita, sempre, senza riscatto.** Il plugin continua a funzionare sul tuo sito per sempre, anche se noi spengiamo domani. E dato che il codice è GPL su wordpress.org, «resta tuo» è già vero letteralmente: te lo scarichi oggi.
2. **Aggiornamenti di compatibilità = 3 anni inclusi, poi 29 €/anno facoltativo.** Chi non rinnova resta sulla versione che ha: il sito non si rompe, non scade niente, non gli togliamo nulla. Comunicato **prima** dell'acquisto, non è una truffa, è il modello di ogni plugin a vita sul mercato.
3. **Assistenza = 12 mesi inclusi per i paganti**, poi forum pubblico .org per tutti (come fanno tutti gli altri). Il gratis non ha email, mai.

Se il costo fisso sale, il rinnovo si alza **solo per i nuovi**: chi ha comprato a 199 resta promesso a 29.

---

## 5. Verdetto

1. **Il vincolo non è il prezzo, è il volume: 4 / 22 / 90 licenze in 12 mesi (800 / 4.600 / 19.000 €). 199 € è giusto, una favola contro i 199/anno di WPML — non toccarlo.**
2. **«Prime 500» è finto (23 anni di vendite): fai 60 giorni a 149/249 € e compra recensioni, che è l'unica cosa che ti fa salire nella ricerca di wordpress.org.**
3. **Il rischio a vita si chiude separando licenza (sempre) da aggiornamenti (3 anni + 29 €/anno) e assistenza (12 mesi): 19 vendite l'anno pagano la manutenzione, sotto quel numero stai regalando supporto.**

**Non lo so:** la conversione reale del nostro gate e il ritmo di installazioni dei primi 90 giorni — si misurano il 31/01/2027 e lì la stima diventa un numero.

