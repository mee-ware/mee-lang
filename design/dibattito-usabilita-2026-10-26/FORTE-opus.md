# Progetto di usabilità - mee-lang (parere Opus)

## A. Tre problemi veri che restano
1. **Un contenuto NUOVO nasce orfano.** Tutto quello che già esiste (colonna Lingua, barra colorata, filtro) parte da contenuti già collegati dal plugin. Ma quando l'utente clicca "Aggiungi nuova" pagina/articolo in WordPress, quel testo non ha nessuna lingua e non è collegato a nessun gruppo: non compare nel filtro, non compare nel pannello "contenuti da tradurre". È il primo punto dove si rompe tutto il resto.
2. **I menu non sanno di che lingua sono.** Aspetto > Menu resta un'unica lista di voci senza alcun riferimento alla lingua: aggiunta una lingua, l'utente non sa se deve farsi un menu a parte o se quello che c'è basta, e il sito sembra tradotto ma la navigazione resta mischiata.
3. **Una traduzione vecchia non si distingue da una aggiornata.** Se l'italiano viene corretto dopo che l'olandese è già stato tradotto, niente lo segnala: si scopre solo aprendo a mano ogni copia e confrontando a occhio.

## B. Soluzioni concrete
1. **Meta box "Lingua di questo contenuto"**, nella colonna laterale di Pagine/Articoli (vicino a "Pubblica"), visibile SOLO su un contenuto nuovo mai salvato. Mostra: tendina preselezionata sulla lingua del sito, testo "Stai scrivendo la versione in Italiano (lingua del sito)". Dopo il primo salvataggio il meta box si trasforma nella barra colorata già esistente (punto 3 del contesto): non è un pannello in più, è il prolungamento di quello che c'è.
2. **Avviso in alto su Aspetto > Menu** quando esiste una lingua senza menu proprio: testo "Manca il menu in Nederlands" con bottone **"Crea il menu in Nederlands copiando l'Italiano"**. Il clic duplica le voci, collega ogni voce alla pagina tradotta se esiste (altrimenti la lascia puntata all'originale) e apre il nuovo menu pronto da correggere a mano.
3. **Badge "Da aggiornare"** nella colonna Lingua dell'elenco Pagine/Articoli (icona arancione accanto al nome lingua), acceso quando la data di modifica dell'originale è più recente della data di modifica della copia. Stesso avviso, in forma di barra gialla, in cima all'editor della copia: "L'originale è stato modificato il [data]. Questa traduzione potrebbe non essere aggiornata." con bottone **"Segna come aggiornata"**.

## C. Flusso completo: "voglio aggiungere l'olandese" (sito solo in italiano)
1. Bacheca > **mee-lang** > sezione "Lingue del sito" > bottone **"Aggiungi lingua"**.
2. Tendina con l'elenco delle lingue, selezione "Nederlands" > bottone **"Aggiungi"**.
3. Il pannello mostra ora "Italiano (lingua del sito)" e "Nederlands - 0 di 12 tradotte" con bottone **"Traduci ora"**.
4. Clic su "Traduci ora": lista delle 12 pagine/articoli con checkbox tutte spuntate, bottone **"Traduci le selezionate"**.
5. Clic: barra di avanzamento ("pagina 3 di 12"), poi messaggio verde "12 pagine tradotte in olandese".
6. In Pagine, la colonna Lingua ora mostra anche la riga NL per ciascuna pagina; la tendina filtro propone "Nederlands".
7. Apre una pagina, clicca il bottone "NL" nella barra colorata, controlla/corregge il testo, "Aggiorna".
8. Su Aspetto > Menu compare l'avviso nuovo (B2): clicca "Crea il menu in Nederlands copiando l'Italiano", controlla le voci, "Salva menu".
9. Apre il sito: bandierina NL nel selettore, /nl/ funziona, menu in olandese.

## D. Tre trappole da evitare
1. **Terminologia tecnica** (slug, id di gruppo, codice ISO nudo senza il nome della lingua): ogni etichetta deve dire il nome della lingua, mai solo il codice.
2. **Azioni distruttive senza avviso dedicato**: "Rifai da capo" che cancella un testo scritto a mano dall'utente deve avere un avviso diverso da quello di una traduzione automatica mai toccata ("hai scritto tu questo testo, verrà perso").
3. **Operazioni silenziose**: tradurre, aggiornare foto, creare un menu sono azioni che richiedono secondi; senza barra di avanzamento e messaggio finale chiaro, l'utente clicca due volte o pensa che non sia successo niente.

## E. Classifica finale (le prime tre modifiche)
1. **Lingua obbligatoria su un contenuto nuovo**: senza, ogni pagina scritta da zero resta fuori da tutto il sistema appena costruito.
2. **Avviso "Traduzione da aggiornare"**: è il controllo manuale che oggi costa più tempo, su ogni pagina, ogni volta che l'originale cambia.
3. **Lingua sui menu**: altrimenti il sito sembra tradotto nelle pagine ma la navigazione resta in una lingua sola, ed è la prima cosa che un visitatore nota.
