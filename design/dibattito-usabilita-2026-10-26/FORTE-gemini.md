# Progetto di Usabilità - mee-lang

## A. Tre problemi residui
1. **Mancanza di una vista d'insieme dei gruppi di traduzione nell'elenco pagine**: impossibile capire a colpo d'occhio quali pagine hanno tutte le lingue attive e quali mancano.
2. **Confusione nell'accesso diretto all'editor della lingua giusta**: bisogna passare prima dall'elenco generale o rischiare di editare la copia sbagliata.
3. **Stato di sincronizzazione poco visibile**: non si capisce subito se una traduzione è obsoleta rispetto all'originale prima di aprire la pagina.

## B. Soluzioni concrete
1. **Vista matriciale/colonne gruppo**: Nell'elenco pagine (Schermata *Pagine*), aggiungere colonne per ogni lingua attiva con icone di stato (verde = presente, rosso = mancante). Cliccando sull'icona rossa si apre direttamente l'editor di creazione per quella lingua.
2. **Meta box collegamenti rapidi**: Nell'editor pagina, aggiungere un meta box laterale fisso «Traduzioni collegate» che elenca le lingue con link diretti e stato, evitando di dover cercare nella barra superiore.
3. **Badge di allineamento**: Nell'elenco pagine, accanto alla colonna Lingua, mostrare un badge «Aggiornato» o «Da aggiornare» basato sulla data di modifica dell'originale.

## C. Flusso completo: «Voglio aggiungere l'olandese»
1. L'utente va su *mee-lang* nel menu di amministrazione.
2. Nella sezione «Lingue del sito», clicca sul bottone «Aggiungi lingua».
3. Seleziona «Nederlands (nl)» dalla tendina e clicca «Salva lingua».
4. Il plugin crea automaticamente le copie in olandese per tutti i contenuti esistenti o reindirizza alla schermata di generazione massiva con il bottone «Traduci ora» per le nuove pagine.

## D. Tre trappole da evitare
1. **Nascondere lo stato delle traduzioni**: costringere l'utente ad aprire ogni singola pagina per scoprire se è tradotta.
2. **Frammentare i flussi di creazione**: obbligare a passare attraverso pannelli separati scollegati dall'elenco nativo di WordPress.
3. **Uso di terminologia tecnica oscura**: termini come "slug di localizzazione" o "id gruppo traduzione" invece di indicare chiaramente la lingua e il collegamento.

## E. Classifica finale (le prime 3 modifiche)
1. **Colonne per lingua nell'elenco pagine**: per dare subito la visione d'insieme dei contenuti mancanti.
2. **Badge di stato sincronizzazione**: per capire immediatamente quali pagine richiedono attenzione.
3. **Meta box laterale nell'editor**: per saltare rapidamente tra le traduzioni senza errori.
