# Verdetto di luna (codex default)

## Ipotesi per confrontare i modelli

Non esistono qui dati storici di vendite o visite da cui ricavare una previsione affidabile. Quindi i numeri sotto sono **stime**, non dati di mercato: uso uno scenario comune di **500 installazioni gratuite qualificate nel primo anno**, provenienti da WordPress.org, passaparola, agenzie e import da altri plugin. Per ogni modello conto chi paga e l’incasso lordo del primo anno; escludo IVA, commissioni, rimborsi e costi di supporto.

| Modello | Clienti paganti stimati | Incasso lordo stimato in 12 mesi | Ipotesi principale |
|---|---:|---:|---|
| **(a) Pro annuale** | 40 | **2.080 €** | 8% compra; ricavo medio 52 € |
| **(b) Licenza a vita** | 75 | **7.425 €** | 15% compra a 99 € |
| **(c) Una tantum + rinnovo facoltativo** | 50 | **circa 4.900 €** | 10% compra a 89 €; una parte paga anche 39 € per aggiornamenti |
| **(d) Traduzione sul nostro server a crediti** | 100 | **2.500 €** | 20% compra un pacchetto medio da 25 € |
| **(e) Mix consigliato** | circa 90 acquirenti, di cui 40 Pro e 50 crediti | **circa 3.200 €** | 8% compra Pro a 50 €; 10% compra crediti per una media di 24 € |

Queste ipotesi danno alla licenza a vita il maggior incasso del primo anno, ma non il modello che sceglierei: vende oggi anche gli aggiornamenti e l’assistenza di domani, senza finanziare il lavoro continuo. Il mix potrebbe raggiungere più clienti paganti complessivi, ma **non è quello che massimizza l’incasso** in questo scenario. L’incasso del mix cresce se una quota significativa di utenti usa davvero le traduzioni a consumo; non ho dati per stimare quella quota con precisione.

**Il mio consiglio è il modello (e), con il Pro annuale come ricavo ricorrente principale e i crediti come servizio facoltativo.** È più coerente con i costi ricorrenti del servizio e non costringe chi traduce a mano o usa la propria chiave API a pagare per le traduzioni.

## 1. Confronto e scelta

- **(a) Abbonamento annuale:** semplice da capire e finanzia manutenzione, compatibilità e supporto. Con 50 €/anno il ricavo per cliente è basso: 100 clienti Pro valgono 5.000 € lordi annui. Per arrivare a tanti clienti rapidamente, la versione gratuita deve essere utile davvero e l’import deve funzionare bene.
- **(b) Licenza a vita:** può convertire più facilmente e incassare di più nel primo anno, ma ogni cliente continua a usare un prodotto che dovrete mantenere senza ulteriori ricavi. A 99 €, bastano due anni di rinnovo da 50 € per superarla come ricavo per cliente, se il cliente resta.
- **(c) Una tantum più rinnovo facoltativo:** riduce la barriera d’acquisto, ma il rinnovo facoltativo tende a essere difficile da vendere se il prodotto continua a funzionare. Va chiarito che la licenza acquistata resta valida e che il rinnovo paga aggiornamenti e assistenza, non riattiva le traduzioni.
- **(d) Crediti sul vostro server:** mantiene gratuito il plugin, ma trasforma mee-lang in un servizio con costi, gestione dei dati e bisogno di monitorare l’uso. Può monetizzare anche chi ha solo due lingue, ma non lo userei come unica fonte di ricavi. I costi per traduzione dipendono dal fornitore e dal volume: senza tariffari e consumi reali, **non lo so**.
- **(e) Mix:** plugin gratuito per due lingue; add-on separato Pro per le lingue aggiuntive; crediti facoltativi per chi vuole tradurre senza configurare una chiave propria. Mantiene una via gratuita e una via a pagamento senza imporre il servizio cloud.

La stima di 90 acquirenti per il mix conta le persone che comprano almeno una cosa, non gli ordini. Chi compra sia Pro sia crediti può spendere più della media ipotizzata. I numeri cambiano molto al variare di installazioni, conversioni e prezzo dei crediti.

## 2. «Fatte le pagine, tolgo il plugin»

Il rischio è **reale ma non uguale per tutti**. Le pagine tradotte rimangono, quindi un cliente con un sito statico può pensare di aver finito. Però, secondo il comportamento descritto, rimuovere mee-lang fa perdere gli URL `/en/...`, hreflang, selettore e negozio multilingue: il cliente non sta solo disattivando il traduttore, sta rinunciando a parti visibili del sito.

La soluzione meno simile a un ricatto è rendere chiaro **prima dell’acquisto** cosa resta e cosa dipende dal plugin, e mantenere il contenuto in WordPress. Per ridurre il danno alla disattivazione, valuterei di lasciare funzionanti le pagine tradotte come normali pagine e di prevedere una migrazione o esportazione ordinata degli URL. Questo richiede una scelta tecnica e non risulta già garantito dal comportamento descritto.

L’abbonamento si giustifica meglio con valore che continua: compatibilità con WordPress e WooCommerce, aggiornamenti, sicurezza e nuove funzioni. **Non** con la minaccia di far sparire contenuti già pagati. Una tantum non neutralizza l’abbandono: gli dà solo un motivo in più per non rinnovare, perché non c’è rinnovo.

## 3. Come differenziarsi da WPML

Non posso verificare dai fatti forniti quali siano le *tre* cose più odiate dagli utenti in generale. Le tre criticità concrete che emergono dal confronto e dalla descrizione del prodotto sono:

1. **Prezzo che sale per avere il negozio.** WPML CMS costa 99 €/anno secondo i dati forniti; mee-lang include WooCommerce anche nel piano gratuito. Il vantaggio resta comprensibile senza gonfiare il prezzo con add-on obbligatori.
2. **Configurazione percepita come complicata.** La promessa deve essere verificabile: un comando per creare la copia tradotta e un solo pannello per lingue, fornitore e testi.
3. **Dipendenza dal fornitore e dalla memoria delle traduzioni.** mee-lang può lasciare le traduzioni nel sito e far scegliere al cliente fornitore e chiave. L’utente deve poter controllare costi e trattamento dei testi; i crediti cloud vanno presentati come opzione, non come requisito.

Non presenterei come fatto che “gli utenti odiano” queste tre cose: sono differenze di prodotto plausibili, non una classifica di lamentele verificata.

## 4. Prezzi che proporrei

Partirei dai prezzi già discussi, senza aggiungere un lifetime:

- **Free: 0 €/anno**, due lingue totali, WooCommerce incluso, uso manuale o chiave API propria.
- **Pro: 50 €/anno per un sito**, fino a cinque lingue totali, WooCommerce incluso.
- **Pro Agency: 60 €/anno per tre siti**, lingue illimitate, WooCommerce incluso. È un prezzo molto vicino al Pro singolo: lo tratterei come prezzo di lancio da rivedere dopo aver misurato supporto e costi, perché può cannibalizzare il piano da 50 €.
- **Crediti per traduzione senza chiave: pacchetti da 10 €, 25 € e 50 €**, senza scadenza. Prima di fissare il prezzo per parola o per token, misurerei il costo reale dei fornitori, l’uso medio e il costo dei pagamenti. Il prezzo è una proposta commerciale; la marginalità **non la so** senza quei dati.

Eviterei una licenza a vita nei primi 12 mesi. Si può valutare in seguito solo come offerta limitata, con ambito di aggiornamenti e supporto scritto con precisione; altrimenti è facile incassare una volta e assumersi un impegno pluriennale non finanziato.

## Verdetto in 3 righe

**Modello:** plugin gratuito per due lingue, Pro annuale separato per le lingue aggiuntive, crediti cloud facoltativi.  
**Prezzi:** 0 €, 50 €/anno per un sito fino a cinque lingue, 60 €/anno per tre siti con lingue illimitate; crediti da 10 €.  
**Stima centrale:** circa 90 acquirenti e 3.200 € lordi nel primo anno su 500 installazioni qualificate; è una stima di scenario, non una previsione di mercato.
