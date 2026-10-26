# Verdetto di mimo (opencode/mimo-v2.6-flash-free)

## Ipotesi (tutte **stime**, non misure)

- Installazioni attive anno 1 su wordpress.org, zero marketing: **300–800** (nicchia multilingua affollata).
- Chi fra questi ha bisogno di pagare (3+ lingue o agenzia): **12–20%**.
- Conversione a pagamento: **10–20%** con annuale; **20–35%** con una tantum (l’impegno annuale spaventa).
- Clienti mee-table attivi come canale di vendita: **non lo so**.
- Utenti WPML attivi: **non lo so** (molti, numero preciso non verificato).
- Rinnovo anno 2 di un plugin una-tantum con opzione supporto: **30–50%** (stima classica freemium).

Centro scala usato sotto: 500 install, 15% bisogno di pagare.

---

## 1. Quale modello fa più clienti E più incasso in 12 mesi

| Modello | Clienti paganti 12m | Incasso 12m | Perché |
|---|---:|---:|---|
| **(a) Abbonamento Pro 50/60 €/anno** | **11–15** | **550–900 €** | Prezzo giusto vs WPML 99 €, ma l’annuale in nicchia converte poco e l’incasso è il più basso del lotto. |
| **(b) Una tantum a vita (≈99 €)** | **20–30** | **2000–3000 €** | Massimo incasso dei 12 mesi: conversione ~2×. Ma mese 13 ricavo zero e costi di compatibilità WP/Woo per sempre. |
| **(c) Una tantum 79 € + rinnovi aggiornamenti 39 € opzionali** | **20–30** | **1600–2600 €** | Come (b) con un filo di ricavo futuro; nel primo anno resta sotto (b). Due prezzi da spiegare. |
| **(d) Solo crediti SaaS, plugin gratis** | **80–200** | **800–2500 € lordo** (netto dopo API/server 40–70%) | **Più clienti paganti**: paga chiunque traduca senza volersi aprire una chiave Groq. ARPU basso, costo API nostro, e va contro la tua regola del 8/10 (chiave del cliente). |
| **(e) Mix** (gratis 2 lingue + Pro annuale 50/60 + crediti opzionali sul server) | **90–140** | **1800–3000 €** | Vedi sotto. |

**Risposta: (e), e non è vicino sui clienti.**

Composizione del mix:
1. **Gratis 2 lingue per sempre** → installazioni da wordpress.org, zero costo.
2. **Pro annuale 50/60 €** → chi ha bisogno di 3–5 lingue o agenzie (come hai già deciso).
3. **Crediti sul nostro server (Mollie + Oracle ci sono già)** → i ristoranti e i non tecnici che non aprono mai una chiave API: pagano 9–49 € a pacchetto, senza abbonamento in più da capire.
4. **Canale a costo zero**: i clienti mee-table già tuoi (numero: **non lo so**, va contato prima di stimare il canale).

Perché il mix batte gli altri singoli sui **due** metrici insieme:
- (b) vince sull’incasso dei 12 mesi **da solo**, ma perde i clienti (25 vs 100+) e muore al mese 13.
- (d) vince sui clienti **da solo**, ma lascia sul tavolo il Pro 50/60 e inverte la tua architettura del 8/10.
- (a) da solo non arriva a 1000 €: con 500 install e conversione annuale realistica fai **~700 €**, e il titolo “tanti clienti in fretta” non si raggiunge.
- (e) nel caso centrale: **~100 clienti paganti, ~2200 €** (Pro ~650 + crediti ~1550). Nel caso ottimistico arriva a ~3000 €, uguale a (b), ma con 4× i clienti e ricavo che continua anche senza rinnovi.

---

## 2. Rischio “fatte le pagine, lo tolgo”

**Reale, ma non per il motivo che temi.**

- **Disinstallazione vera:** rara. Senza mee-lang, `/en/…` fa 404, spariscono hreflang e selettore, il negozio torna a una lingua: chi lo toglie si rompe il traffico. Nei primi 12 mesi lo toglie una minoranza che non capisce o che torna a 1 lingua.
- **Il rischio vero è il non-rinnovo** con il plugin che resta installato. E il milestone “ho finito le pagine” è falso: menù che cambiano, nuovi prodotti, nuove pagine.
- **Modello che lo neutralizza meglio senza ricatto:** annuale (o una-tantum con rinnovi) **con degrada alla grazia**: alla scadenza finiscono aggiornamenti e supporto, **le traduzioni e le lingue continuano a funzionare**. Mai kill-switch, mai spegnere pagine già pagate — quello è il ricatto, ed è esattamente ciò che fanno subire a WPML i suoi utenti.
- Free 2 lingue per sempre + prezzo 50 € (una cena) + servizio che serve anche dopo (menù, prodotti): la rinnovano perché conviene, non per paura.

---

## 3. Come non essere WPML: le 3 lamentele e la nostra risposta

*(Lamentele comunemente riportate dagli utenti; non ho fatto un sondaggio in questa sessione.)*

1. **Prezzo a scaglioni che nasconde le feature base** — negozio solo dal piano 99 €, builder dal 199 € → **WooCommerce dentro tutti i piani, due soli piani, 50/60 €**.
2. **Complessità** — String Translation, decine di schermate, paura di rompere qualcosa → **un bottone “crea la copia”, un pannello solo, in italiano**.
3. **Peso e sensazione di trappola** — tabelle `icl_*` proprietarie, traduzioni che sembrano non tue → **post nativi di WordPress, import per arrivare, export per andare via, le pagine restano anche se togli il plugin**.

---

## 4. Prezzo esatto che propongo

| Piano | Prezzo | Cosa include | Perché |
|---|---|---|---|
| **Gratis** | **0 € per sempre** | 2 lingue (sito + 1), WooCommerce, hreflang, import, selettore, SEO per lingua | L’amo: installazioni, passaparola, e i concorrenti non reggono “2 lingue gratis col negozio”. |
| **Pro 5 lingue** | **50 €/anno**, 1 sito | fino a 5 lingue, Woo, aggiornamenti + supporto | Batte WPML 99 € e Polylang 99+99 sul campo che conta (il negozio). Come hai deciso: non lo tocco. |
| **Pro illimitate** | **60 €/anno**, 3 siti | lingue illimitate | Per agenzie: WPML chiede 199 €. A 60 € l’agenzia prova e porta tre clienti. |
| **Crediti server (opzionale)** | **9 € = 50.000 caratteri · 19 € = 150.000 · 49 € = 500.000** (stima: 1 pagina ≈ 1–2k caratteri) | traduzione “senza chiave”, pacchetto una tantum, Mollie già pronto | È l’unico modo per far pagare ristorante/negozio non tecnico senza chiedergli una chiave Groq. Pagamento una tantum: niente secondo abbonamento da spiegare. |
| **A vita** | **non lo offro** come offerta principale | — | Ti dà il picco del mese 12 e il deserto del mese 13, con costi di compatibilità WP/Woo eterni. Se vuoi un colpo di coda: “prezzo vita 99 €, prime 200 licenze”, poi si chiude. |

Non aggiungo piani. Ogni piano in più è una telefonata in più da un ristoratore di sessant’anni.

---

## 5. Verdetto (3 righe)

**Vendi il Pro a 50/60 € all’anno com’è, e affiancaci i crediti server a pacchetto: è l’unico mix che tiene sia i ~100 clienti paganti sia ~2200 € nel primo anno, senza dipendere dai soli rinnovi.**  
**Il rischio “lo tolgo” si combatte non spegnendo mai niente alla scadenza e facendo in modo che serva anche dopo le pagine (menù, prodotti), non con il ricatto.**  
**La differenza da WPML in una frase: WooCommerce in tutti i piani, un bottone, e le traduzioni restano tue — a 50 € invece di 99.**
