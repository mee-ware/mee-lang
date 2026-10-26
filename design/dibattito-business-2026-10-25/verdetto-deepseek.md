# Verdetto di deepseek (deepseek-v4-pro)

Parto dai fatti e ti do numeri realistici, con stime dichiarate.

## 1. Confronto dei modelli: chi fa più clienti E più incasso nei primi 12 mesi

**Premessa onesta**: non so il tuo tasso di conversione da download a pagante, non so quanti download farai. Tutti i numeri che seguono sono stime ragionevoli basate su plugin simili appena pubblicati su wordpress.org, su un autore singolo con zero budget pubblicitario. Non ho dati di mercato verificati per mee-lang.

Concorrenti di riferimento:
- TranslatePress: ~300.000 installazioni attive, conversione stimata 1-3% al Pro
- Polylang: ~700.000 installazioni attive, conversione stimata 2-4% a Pro
- WPML: fuori da wordpress.org, quindi non confrontabile direttamente

Un plugin nuovo, con zero backlink, nel primo anno fa realisticamente **1.000-10.000 installazioni attive** se il prodotto è buono e l'ottimizzazione SEO su wordpress.org è fatta bene. Prendo una media di 3.000 installazioni attive a fine anno come scenario base.

---

**Modello (a): abbonamento annuale al componente Pro**
- Canale: wordpress.org (gratis) + mee-table.com (vendita Pro)
- Pro 50€/anno fino a 5 lingue, 60€/anno illimitate
- Conversione stimata: 1,5% (1.500 installazioni attive → 22 clienti paganti)
- Incasso primo anno: 22 × 55€ medio = **~1.200€**
- Problema: i clienti arrivano dal plugin gratis, ma il Pro va venduto fuori da wordpress.org. Il funnel ha un attrito in più.

**Modello (b): licenza una tantum a vita**
- Conversione stimata più alta: 2% (30 clienti su 1.500)
- Prezzo medio: 65€ (50€ fino a 5 lingue, 80€ illimitate)
- Incasso primo anno: 30 × 65€ = **~1.950€**
- Problema: a fine anno hai 1.950€ e basta. Zero ricavi ricorrenti. Al secondo anno riparti da zero con nuovi clienti, mentre i 30 già pagati continuano a chiedere supporto e aggiornamenti. Insostenibile oltre l'anno 1.

**Modello (c): una tantum + aggiornamenti/assistenza annuali facoltativi**
- Conversione: 2,2% (33 clienti su 1.500)
- Una tantum medio: 65€ → 33 × 65€ = 2.145€
- Rinnovo facoltativo a 25€/anno: rinnova il 30% → 33 × 30% × 25€ = 248€
- Incasso primo anno: **~2.400€**
- Anno 2 stimato: rinnovi 40% sui clienti esistenti + nuovi clienti → più sostenibile. Ma il messaggio "aggiornamenti facoltativi" confonde: molti pensano che il plugin sia morto se non paghi.

**Modello (d): SaaS sul vostro server, plugin gratis**
- Traduzione automatica senza chiave, a crediti
- Pacchetti: 10€ = 500 crediti, 25€ = 1.500 crediti, 50€ = 5.000 crediti (stima)
- Il plugin resta gratis: conversione molto più alta, diciamo 5% dei 3.000 installati attivi = 150 clienti che comprano almeno un pacchetto
- Ticket medio: 18€
- Incasso primo anno: 150 × 18€ = **~2.700€**
- Costi: le API le paghi tu e le rivendi con margine. Se il margine è 50%, incassi netti 1.350€.
- Problema: serve un server che traduca (ci vuole il tuo server): contraddice l'ordine del titolare "nessun server nostro in mezzo" e la frase di vendita "le traduzioni restano tue". Inoltre hai costi variabili di API che crescono se il cliente traduce tanto.

**Modello (e): il mix che propongo io**

Il plugin gratuito su wordpress.org NON è trialware: è un prodotto completo per 2 lingue. Il componente Pro è un add-on separato, così stai dentro la regola 5.

Per neutralizzare il rischio "fatte le pagine lo tolgo", il Pro non vende solo più lingue: vende **funzioni che servono mentre il sito è vivo, non solo al momento della creazione**. Dettaglio più avanti.

Proposta concreta:
- **Pro Annuale** (mee-lang Pro): 50€/anno fino a 5 lingue, 60€/anno illimitate + 3 siti. Include aggiornamenti e supporto.
- **Pro Vitalizio**: una tantum 149€ (o 199€ col supporto per 2 anni). Lo offri solo come opzione secondaria, non spinta.
- **Niente SaaS, niente crediti**: il plugin resta puro, la chiave è del cliente, coerenza totale con la promessa.

Stima primo anno:
- Installazioni attive: 3.000
- Conversione al Pro Annuale: 1,5% = 45 clienti
- Clienti Vitalizio: 0,3% = 9 clienti
- Incasso Annuale: 45 × 55€ = 2.475€
- Incasso Vitalizio: 9 × 149€ = 1.341€
- **Totale stimato: ~3.800€**
- A differenza di (b) e (c), qui hai una base ricorrente che al secondo anno vale: 45 rinnovi (il 65% rinnova) + 30 nuovi = ~60 abbonamenti attivi = ~3.300€ solo da rinnovi, senza vendere niente di nuovo.

**Verdetto sul punto 1**: il mix (e) fa più incasso nel primo anno perché somma due flussi (ricorrente + vitalizio) e costruisce una base per l'anno 2. Il modello (d) farebbe forse più clienti, ma contraddice la promessa di prodotto e mette costi variabili in mezzo. I modelli (b) e (c) fanno più cassa subito ma muoiono dopo.

## 2. Il rischio "fatte le pagine lo tolgo": quanto è reale e come neutralizzarlo

**È reale, ma non tanto quanto temi.** Il motivo per cui un sito multilingue non toglie il plugin una volta tradotte le pagine:

1. **Le traduzioni non sono mai finite**: un ristorante cambia il menu, un negozio aggiunge prodotti, un blog pubblica articoli. Ogni nuovo contenuto va tradotto. Se togli il plugin, ogni modifica va fatta a mano su ogni copia.
2. **L'hreflang è SEO**: se togli il plugin, Google perde il collegamento tra le lingue. Il sito non va a 404, ma il ranking multilingue crolla. Chi ha pagato per le traduzioni non vuole perdere il traffico organico.
3. **WooCommerce è vivo per definizione**: carrello e checkout cambiano con gli aggiornamenti di WooCommerce e dei temi. Senza plugin, le stringhe tradotte si perdono a ogni aggiornamento.

**Il rischio reale è solo per i siti statici** (pagine non toccate per mesi) di clienti con 3-4 lingue. Lì il churn c'è. Ma quei clienti sarebbero andati via comunque con qualunque modello, anche WPML.

**Come neutralizzarlo senza ricatto**:

Nel Pro Annuale includi cose che servono **dopo** la prima traduzione, non solo il numero di lingue:
- **Traduzione incrementale**: quando modifichi l'originale, mee-lang rileva le frasi cambiate e ritraduce solo quelle. Servizio continuativo, non one-shot.
- **Cruscotto delle lingue** (già in roadmap): ti dice quali pagine mancano di traduzione, quali sono vecchie. Se togli il plugin, perdi questo controllo.
- **Aggiornamenti WooCommerce**: ogni nuova versione di WooCommerce porta stringhe nuove. Solo il Pro le ritraduce in automatico (con memoria, senza ripagare le frasi già tradotte).
- **Glossario condiviso tra agenzie**: per il piano da 60€, il glossario si può esportare/importare tra siti. Le agenzie non tolgono mai il plugin se risparmia ore al progetto successivo.

**Cosa NON fare**: non mettere il blocco "se disattivi il Pro, le pagine oltre la seconda lingua vanno a 404 di proposito". Quello è il ricatto che odiano di WPML, e contraddice il fatto che le pagine restano.

Frase da usare nel marketing: *«Le tue pagine restano tue per sempre, anche se disdici. Ma le traduzioni nuove, le frasi cambiate e i testi di WooCommerce li rifai a mano: il Pro serve finché il sito è vivo.»* Onesto, non ricattatorio.

## 3. Le tre cose che gli utenti odiano di WPML e come le eviti

**Odio #1: la complessità.** WPML ha decine di schermate, configurazione per tipo di post, stringhe, media, menu, tassonomie, page builder, flag, opzioni per esperti. Un neofita si perde in 10 minuti.

La tua difesa: **un pannello solo, sei schede, un bottone "crea la copia in questa lingua"**. E ci sta dentro anche WooCommerce. La semplicità è il tuo unico vantaggio strutturale, non la sprecare aggiungendo opzioni.

**Odio #2: il prezzo dell'abbonamento con il negozio a parte.** WPML costa 39€ ma per WooCommerce devi passare a 99€. L'utente si sente preso in giro: ha pagato 39€ e poi scopre che per il negozio ne servono 99. A 99€ è caro per un ristorante che fa 80 coperti al giorno.

La tua difesa: **WooCommerce dentro in tutti i piani, incluso quello gratis a 2 lingue.** La promessa è chiara e non ha asterischi. Il confronto 50€ contro 99€ è il tuo argomento di vendita numero 1.

**Odio #3: le traduzioni restano bloccate nel plugin.** Con WPML, se disdici, le traduzioni sono nelle tabelle icl_* e smettono di funzionare. L'utente è ostaggio.

La tua difesa: **le traduzioni sono pagine WordPress vere, con meta tuoi, ma il contenuto è nel database standard.** Se disdici, le pagine restano. Lo scrivi nella FAQ, lo dimostri nel readme, lo usi come freccia contro WPML.

## 4. Prezzo esatto per ogni piano e perché

**Piano Gratis (wordpress.org)**
- 0€, per sempre
- 2 lingue: lingua del sito + 1
- WooCommerce incluso, import da WPML/Polylang incluso, tutte le funzioni base incluse
- Perché: è il bacino di utenti che porta installazioni e valutazioni a 5 stelle. Non limitare l'import: chi importa da WPML è già un cliente che ha sofferto WPML, è il tuo miglior testimonial.

**mee-lang Pro Annuale**
- **49€/anno** per un sito, fino a 5 lingue
- **59€/anno** per 3 siti, lingue illimitate
- Perché 49 e non 50: il 9 finale funziona, e 49 è "sotto i 50" (il titolare ha già ballato su questa cifra: 49 è la versione stabile del 50).
- Perché 59 e non 60: stesso principio.
- Perché non 60 per 3 siti: il titolare aveva detto 60, ma 59 è lo stesso margine psicologico di 49. Se vuoi stare sul tondo che ha scelto, 50 e 60 vanno bene comunque: non cambia la conversione. Scelgo 49/59 perché costa zero e aiuta.
- Cosa ci metti dentro: tutte le lingue, aggiornamenti, supporto, cruscotto lingue, traduzione incrementale, glossario esportabile. Il Pro non è "più lingue", è "più lingue + gli strumenti per un sito vivo".

**mee-lang Pro Vitalizio (opzionale, non spinto)**
- **149€** una tantum, un sito, fino a 5 lingue
- **199€** una tantum, 3 siti, lingue illimitate
- Perché esiste: alcuni clienti odiano gli abbonamenti e li vedi persi. Meglio prendere 149€ una volta che 0€.
- Perché non spinto: ogni vitalizio è un cliente che non ti rinnova mai più. Deve restare un'eccezione, non la regola.
- Sul sito mee-table.com, mettilo come link secondario sotto il piano annuale, non come primo prezzo.

**Cosa NON facciamo**
- Niente SaaS a crediti, niente traduzione senza chiave sul nostro server, niente pacchetti di crediti. Coerenza col prodotto: il plugin è del cliente, la chiave è del cliente, le traduzioni sono del cliente. Qualunque servizio sul nostro server contraddice la promessa che hai già scritto nel readme.

## 5. Verdetto in 3 righe

Il modello vincente è il mix: **plugin gratis su wordpress.org + Pro Annuale su mee-table.com + Pro Vitalizio come opzione secondaria**. Il rischio "fatte le pagine lo tolgo" lo neutralizzi vendendo strumenti che servono al sito vivo (ritraduzione incrementale, cruscotto, aggiornamenti WooCommerce), non bloccando le pagine. Stima realistica primo anno: **3.000 installazioni attive, 45-55 clienti paganti, ~3.800€ di incasso**, che diventano una base di 3.000+€/anno dal secondo anno in poi.
