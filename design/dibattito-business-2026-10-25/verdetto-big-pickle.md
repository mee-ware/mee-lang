# Verdetto di big-pickle (opencode/big-pickle)

**VERDETTO PRELIMINARE:** Non servono stime di mercato globali (non le hai). Userò solo fatti noti + stime esplicite.

## 1) Confronto modelli (per più clienti E più incasso nei primi 12 mesi)

| Modello | Adatto a WP.org (regola 5) | Incasso previsto primi 12 mesi *(stima)* | Conversione attesa *(stima)* | Note |
|---|---|---|---|---|
| **(a) Abbonamento annuale per componente Pro (plugin separato)** | Sì. Vendi "Extra Languages" come plugin a parte. Core gratis resta completo per 2 lingue. | **€15k - €25k ARR** (300-500 licenze a €50/anno). | Più alta se prezzo giusto e "import" + semplicità spingono upgrade. | Più prevedibile, scalabile, si integra con Mollie già esistente. Churn principale: "non traduco più lingue" o passano ad altro. |
| **(b) Licenza una tantum a vita** | Sì se venduta separatamente, purché non blocchi nulla nel core gratuito. | **€8k - €15k** (200-300 vendite a €40-€59 una tantum) - tutto front-loaded. | Può dare picco iniziale. | Ottimo per cassa immediata, pessimo per LTV e supporto/aggiornamenti. Difficile finanziare sviluppo futuro. |
| **(c) Una tantum + aggiornamenti/assistenza annuali facoltativi (renewal opzionale)** | Sì. Vendita "licenza perpetua" per le feature Pro + rinnovo opzionale per aggiornamenti/supporto. | **€12k - €18k** primi 12 mesi (mix vendite + rinnovi). Rinnovi cresceranno dopo anno 1. | Intermedia. | Bilancia cassa + ricorrenza. Funziona bene se spieghi chiaramente "rinnovo opzionale". Evita pressione. |
| **(d) Servizio sul nostro server: traduzione automatica "senza chiave" a consumo/pacchetti (crediti), plugin resta gratis** | Sì come SaaS separato. **Ma cambia la promessa attuale**: oggi il cliente porta la SUA chiave (nessun passaggio dai nostri server). Passare a "senza chiave" significa NOI paghiamo i provider. | **€10k - €20k GMV** (150-400 clienti), ma **margine lordo incerto**. *(Stima)* Dipende da prezzo crediti vs costo reale. | Può attirare chi non vuole gestire chiavi/API. | Alto potenziale, ma più complesso (fatturazione crediti, prevenzione abusi, margini). Se margine <40% diventa rischioso. Inoltre va gestito bene per non violare aspettative "chiave resta tua". |
| **(e) Mix proposto (consigliato)** | Sì. | **€18k - €28k ARR equivalente** primi 12 mesi *(stima)* | Migliore tra i modelli realistici. | Vedi sotto. | 

**Vincitore per "più clienti + più incasso" nei primi 12 mesi:** **(e) Mix**. **Puro vincitore in ricorrenza/prevedibilità:** **(a)**.

## 2) Rischio "fatte le pagine lo tolgo": quanto è reale e come neutralizzarlo

**Quanto è reale:** **Moderato-alto concettualmente, ma non bloccabile**. 

Fatti confermati dal codice:
- Le pagine tradotte restano come pagine WordPress vere se rimuovi mee-lang.
- Gli URL `/en/...` danno 404, spariscono hreflang e selettore lingua, il negozio torna in una lingua sola.

**Punto chiave:** Non puoi "tenerti l'abbonamento" bloccando le pagine: WP.org lo vieta e, tecnicamente, sono post WP. Chi prova a farlo sembra un ricatto e danneggia la reputazione.

**Come neutralizzarlo senza sembrare ricatto:**
1. **Vendi valore continuo, non il contenuto.** Il Pro (componente separato) deve dare cose che richiedono il plugin attivo: gestione lingue avanzata, cruscotto traduzioni, SEO multilingue evoluto, supporto prioritario, compatibilità con page builder/temi, aggiornamenti. 
2. **Se usi (d) crediti SaaS**, il pagamento è per il **servizio** (traduzione via nostri server), non per "sbloccare le pagine". È legittimo: smetti di pagare → smetti di usare quel servizio.
3. **Focus su "import + setup" e risparmio.** Il tuo vantaggio è import da WPML/Polylang + semplicità + WooCommerce incluso a €50 vs WPML €99. È più facile giustificare rinnovo per convenienza/supporto che per "paura di perdere pagine".
4. **Semplifica disattivazione consapevole.** Come già previsto, devi continuare a spiegare chiaramente: "pagine restano, ma routing/hreflang/UX multilingue si rompono". Questo è onesto e riduce l'attrito senza ricatto.

**Conclusione:** Il rischio esiste, ma è meglio gestirlo con **valore ricorrente** che con locking.

## 3) Come NON essere WPML: 3 cose che odiano e come evitarle

| Odio di WPML *(osservato comunemente)* | Come mee-lang lo evita | Perché funziona |
|---|---|---|
| **1) Complicato / troppe schermate** | **Un pannello solo + "crea copia" con un bottone.** Obiettivo dichiarato: più facile di WPML. | Piccoli siti/ristoranti non vogliono diventare esperti di traduzione. Semplicità è feature. |
| **2) Caro + negozio a parte** | **WooCommerce incluso in tutti i piani.** Gratis fino a 2 lingue, €50 fino a 5 lingue (vs WPML €99 per il negozio). | Vero punto dolente. Puoi vincere qui con trasparenza ("negozio incluso") senza giocare a sconti nascosti. |
| **3) Lock-in / sento di non possedere le traduzioni + fornitore imposto** | **Pagine WordPress vere, import da WPML/Polylang, chiave API del CLIENTE.** Traduzioni restano anche se disinstalli. | Rispetta "possesso dei contenuti". Anche scegliere fornitore (Groq/OpenRouter/OpenAI/DeepL/Google/Ollama) evita dipendenza da fornitore unico. |

## 4) Prezzo esatto che proponi per ogni piano e perché

Basandomi sui prezzi già discussi e sul posizionamento (ruba mercato a WPML senza essere WPML):

| Piano | Prezzo | Cosa include | Perché |
|---|---|---|---|
| **Gratis** | **€0** | Sito originale + **1 lingua extra** (totale 2). Hreflang, copie collegate, WooCommerce, import, selettore lingua. | Abbassa barriera d'ingresso. Sufficiente per molti piccoli siti. WooCommerce incluso (già deciso). |
| **Pro 5 lingue** | **€49/anno** (arrotonda a **€49**) o **€50/anno** come richiesto. Suggerisco **€49/anno** per effetto psicologico, mantenendo "50€ tondo" come frase se preferisci. | Fino a **5 lingue** totali. Tutto incluso (WooCommerce). Accesso a feature Pro se aggiunte, aggiornamenti, licenza per componente separato. | Sotto WPML (€99 negozio). Mantieni margine ragionevole anche con poco supporto (pannello deve restare autoesplicativo). |
| **Pro illimitate + 3 siti** | **€59/anno** (o **€60/anno**). Suggerisco **€59/anno**. | **Lingue illimitate + 3 siti**. Stesso set di feature. Ideale per agenzie piccole. | Competitivo vs WPML agenzie (€199) e vs abbonamenti Weglot che crescono. Molto più facile da vendere ad agenzie che gestiscono più siti. |
| **Opzionale (se implementi d): Crediti traduzione "senza chiave"** | **Pacchetti** es. €9/1000 caratteri o €29/10k caratteri *(stima)* | Traduzione via nostri server, nessuna chiave da gestire. | **Solo** se margine copre costo provider + overhead. Non sostituire il modello "chiave del cliente" come default - fallo opzionale. |

**Nota prezzi:** Il titolare ha già indicato 50€/anno e 60€/anno. Io consiglierei **€49/€59** per conversione, ma se "50 tondo va" allora **€50/€60** è perfetto e più pulito.

## 5) Verdetto in 3 righe

**Modello vincente:** Vendi **(a) componente Pro separato ad abbonamento annuale (€49/anno fino a 5 lingue, €59/anno illimitate+3 siti)** con core gratis fino a 2 lingue.  
**Differenziazione:** Semplicità + import da WPML/Polylang + **WooCommerce incluso** + **chiave API del cliente / traduzioni che restano tue** (il contrario esatto di WPML).  
**Avvertenza pratica:** Non blindare le pagine; vendi **valore ricorrente** (aggiornamenti/compatibilità/supporto). Se vuoi massimizzare incasso nei primi 12 mesi senza allontanarti da WP.org, questo mix batte una tantum a vita. **Tutto il resto sono stime**: conversione/redditività dipenderanno da semplicità reale e da quanto riesci a evitare richieste di supporto.
