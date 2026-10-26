# mee-lang — Progetto di usabilità operativo (FORTE)

## A. I tre problemi che restano (per tempo perso su un sito a 3 lingue)
1. **Non si apre l'editor di una copia da dove la vedi.** Nel pannello «Contenuti da tradurre» e nell'elenco Pagine vedi la lingua, ma per editare quella copia devi cercarla a mano e cliccare il titolo: non c'è un «Modifica» che apra direttamente l'editor giusto. È il tempo che si perde a ogni ritocco.
2. **Una pagina nuova nasce senza lingua.** Quando crei una pagina da zero nessun campo ti chiede in che lingua è: la lingua la scopri solo dopo, e se è sbagliata rifai tutto. Su 3 lingue ogni nuova pagina è un'indovinello.
3. **Nella lista non si vede cosa manca.** La colonna «Lingua» dice la lingua di quella riga, ma non quali lingue del gruppo non hanno ancora la copia: per scoprire che manca l'olandese devi entrare pagina per pagina.

## B. Le soluzioni (solo WordPress nativo: meta box, colonne, link, avvisi)
1. **Bottone «Modifica» nel pannello e nell'elenco.**
   - Dove: riga di «Contenuti da tradurre» nel pannello mee-lang, e azione rapida «Modifica» sotto il titolo nell'elenco Pagine/Articoli.
   - Cosa dice: «Modifica».
   - Cosa fa: apre l'editor di QUEL post nella lingua giusta, con la barra colorata già in testa. Niente più ricerca.
2. **Meta box «Lingua della pagina» alla creazione.**
   - Dove: editor di Pagina/Articolo, colonna laterale (meta box).
   - Cosa dice: «Lingua» con tendina (Italiano, English, Nederlands) più «Gruppo» (a quale pagina si collega).
   - Cosa fa: scegli la lingua, salvi, e la pagina nasce già etichettata e collegata al gruppo; la barra colorata e la colonna Lingua si riempiono da sole.
3. **Colonna «Lingua» che mostra i buchi.**
   - Dove: elenco Pagine/Articoli, colonna «Lingua».
   - Cosa dice: le lingue presenti in verde (es. «IT ✓ EN ✓») e quelle mancanti in grigio con «+ NL».
   - Cosa fa: clic su «+ NL» crea la copia mancante e apre l'editor; niente più cacce al tesoro.

## C. Flusso: «voglio aggiungere l'olandese» (sito solo italiano)
1. **Pannello mee-lang → «Lingue del sito» → «Aggiungi lingua»** → tendina «Nederlands» → «Salva». Vedi «Nederlands» nella lista delle lingue.
2. **Pannello mee-lang → «Contenuti da tradurre»**: ora per ogni pagina compare la colonna «Nederlands» con «+ Traduci». Scegli una pagina.
3. **Clic «Traduci ora»**: vedi «Traduzione in corso…», poi «Nederlands ✓». La copia è nata.
4. **Clic «Modifica»** sulla riga olandese: si apre l'editor con la barra colorata «NL · Nederlands · Copia tradotta» in testa. Controlli il testo, correggi, salvi.
5. **Elenco Pagine**: la colonna «Lingua» ora mostra «IT ✓ NL ✓» per quel gruppo. Ripeti dal punto 2 per le altre pagine.
6. **Sul sito**: il menu mostra la bandierina olandese; clicchi e arrivi su /nl/ e vedi la versione olandese, senza doppioni.

## D. Le tre trappole (e come evitarle)
1. **La lingua è un'etichetta, non un posto dove agisci.** Se per cambiare o editare devi passare da un'altra schermata, l'utente si perde. Evitala: ogni riga e ogni copia hanno SEMPRE accanto il bottone «Modifica» e la tendina della lingua.
2. **Le azioni sovrascrivono senza dire cosa si perde.** «Rifai da capo» e «Aggiorna foto e impaginazione» senza conferma cancellano le correzioni manuali. Evitala: avviso bloccante «Sovrascriverai la copia Nederlands con l'italiano; le tue modifiche andranno perse» con «Annulla».
3. **Si mostra la lingua ma non lo stato del gruppo.** Vedere solo «English» su una riga non dice se manca l'olandese. Evitala: mostra sempre il gruppo intero (presenti + mancanti), così l'utente vede subito cosa resta da fare.

## E. Le tre modifiche da fare per prime
1. **Bottone «Modifica» nel pannello e nell'elenco** — toglie il tempo perso a cercare l'editor, il dolore più forte del titolare.
2. **Meta box «Lingua» alla creazione** — nessuna pagina nasce più senza lingua, il difetto che scatena tutto il caos.
3. **Colonna «Lingua» con i buchi in grigio** — mostra a colpo d'occhio cosa manca in olandese, senza entrare pagina per pagina.
