# mee-lang: progetto operativo di usabilità

## A. I tre problemi residui, per tempo perso

1. **Non si vede il gruppo completo in una riga.** La colonna dice la lingua della singola pagina, ma per tre lingue bisogna confrontare più righe per capire se una traduzione manca o è da aggiornare.
2. **Dalla pagina manca un accesso diretto alla copia assente.** I bottoni tra copie già esistenti aiutano a passare da una lingua all’altra; per crearne una bisogna tornare alla scheda «Traduci» e ritrovare il contenuto.
3. **Una nuova pagina non esplicita la lingua mentre la si crea.** La barra in cima orienta dopo l’apertura, ma serve sapere prima del salvataggio in quale lingua si sta scrivendo e a quale gruppo collegarla.

## B. Soluzioni concrete

1. **«Traduzioni»**, colonna nuova in «Pagine» e «Articoli», accanto a «Lingua»: mostra per ogni riga `IT base · EN aggiornata · NL da tradurre` (o `NL da aggiornare`). Clic su una lingua presente apre quella copia; su «da tradurre» apre «Traduci» con contenuto e destinazione già selezionati. Stato letto dal gruppo mee-lang, senza duplicare pagine o dati.
2. **Meta box «Traduzioni di questa pagina»**, nell’editor WordPress: una riga per ciascuna lingua attiva, con stato e link «Apri» se esiste. Se manca, bottone «Crea copia in Nederlands»; al clic crea la copia collegata e apre l’editor «Scrivi tu» per quella pagina. Non cambia né sovrascrive le altre copie.
3. **Meta box «Lingua e traduzione»**, nella schermata «Aggiungi pagina» / «Aggiungi articolo»: campo «Lingua di questa pagina» con nome esteso; per una lingua diversa da quella del sito, campo «Collega alla pagina originale» con ricerca per titolo. Salvataggio assegna la lingua e collega il gruppo; senza collegamento, avviso «Questa pagina non è collegata a una traduzione» e link per completarlo. Realizzabile con meta box e salvataggio nativi WordPress.

## C. Flusso: «Voglio aggiungere l’olandese»

1. Menu WordPress → **mee-lang**. L’utente vede le schede e la lingua del sito: **Italiano**.
2. Scheda **Lingue** → «Lingua da aggiungere»: seleziona **Nederlands** → **Aggiungi lingua**. Ritorna alla pagina e vede Nederlands nell’elenco delle lingue attive.
3. Scheda **Traduci**. Vede i campi **Da**, **A**, **Cosa**: lascia **Italiano**, seleziona **Nederlands**, sceglie **Pagine**. Per articoli e prodotti ripete il passaggio scegliendo il tipo corrispondente.
4. Lascia selezionata l’opzione di traduzione automatica se vuole usare il fornitore scelto nelle Impostazioni; il testo sotto spiega che senza fornitore le copie si creano vuote e si completano a mano.
5. Clicca **Traduci ora**. La schermata mostra l’avanzamento e gli esiti; nell’elenco «I contenuti» vede ogni titolo con stato e azione disponibile.
6. Per una copia da completare a mano clicca **Scrivi tu**; nell’editor vede «Nederlands», «Copia tradotta» e i campi da compilare, poi **Salva la traduzione**. Nell’elenco «Traduzioni» ora la riga mostra NL come aggiornata.

## D. Tre trappole e contromisure

1. **Mostrare solo la lingua della riga:** l’utente deve ricostruire il gruppo. Affiancare lo stato delle lingue dello stesso gruppo nella colonna «Traduzioni».
2. **Azioni senza destinazione esplicita:** prima del clic mostrare sempre contenuto, lingua di partenza e lingua di arrivo; dopo, dare esito e collegamento alla copia creata.
3. **Confondere lingua del sito, lingua della pagina e lingua di destinazione:** usare queste tre etichette per tre scelte diverse, con nomi estesi (Italiano, Nederlands) e riepilogo prima di creare.

## E. Priorità

1. **Colonna «Traduzioni» per gruppo:** fa trovare subito copie mancanti o da aggiornare in un sito a tre lingue.
2. **Meta box «Traduzioni di questa pagina»:** evita di lasciare l’editor e cercare di nuovo la pagina da tradurre.
3. **Lingua esplicita nella creazione pagina:** previene contenuti nella lingua sbagliata o scollegati.
