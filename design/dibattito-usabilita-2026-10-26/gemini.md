# Progetto di Usabilità mee-lang

## 1. I 5 problemi di usabilità più gravi
1. **Anonimato delle copie nell'editor**: aprendo una pagina non si sa se è originale o copia, né quale sia la lingua, costringendo a leggere il testo per capirlo.
2. **Dispersione nella gestione**: per capire quali pagine hanno la traduzione olandese o italiana bisogna saltare tra il pannello mee-lang e la lista pagine, perdendo continuamente il filo.
3. **Mancanza di una vista d'insieme del gruppo**: l'elenco mostra pagine sparse; non c'è una griglia unica che metti fianco a fianco la pagina in italiano, inglese e olandese.
4. **Azioni ambigue nel pannello**: i pulsanti come «Aggiorna foto e impaginazione» o «Rifai da capo» non chiariscono quale copia viene sovrascritta e se si perdono modifiche manuali.
5. **Associazione post-creazione macchinosa**: collegare una pagina esistente come traduzione di un'altra richiede troppi passaggi nei sotto-menu.

## 2. Soluzioni concrete e realizzabili in WordPress
1. **Banner fisso nell'editor**: in alto a destra nell'editor di WordPress inserire un box colorato ben visibile con etichetta fissa (es. *«Lingua: Nederlands — Copia di: Chi Siamo»*).
2. **Tabella di gruppo nella pagina**: nella schermata di modifica della pagina, aggiungere un box «Traduzioni collegate» che mostra bandierina e stato delle altre lingue con un link diretto per modificarle.
3. **Colonna lingua avanzata nella lista**: arricchire la colonna esistente mostrando le icone di tutte le lingue attive per quell'articolo, evidenziando in grigio quelle mancanti.
4. **Modale di conferma esplicita**: per ogni azione distruttiva (es. «Rifai da capo»), aprire un popup che elenca chiaramente: *«Stai per sovrascrivere la versione Nederlands con una nuova copia dall'italiano. Le modifiche attuali andranno perse»*.
5. **Pulsante rapido «Aggiungi lingua»**: accanto al titolo, un bottone esplicito «+ Traduci in [Seleziona lingua]» che crea e apre subito la copia corretta.

## 3. Identificazione immediata nell'editor
Aprendo una pagina, l'utente vede subito in cima all'area di scrittura (sotto la barra superiore di WordPress) un'etichetta evidente con il nome della lingua e lo stato (es. *[Nederlands]*), affiancata dai link alle altre lingue dello stesso gruppo editoriale.

## 4. Flusso completo: aggiungere l'olandese a un sito in italiano
1. Cliccare su **Pannello mee-lang** nel menu laterale di WordPress.
2. Nella sezione «Lingue del sito», cliccare sul bottone **«Aggiungi nuova lingua»**.
3. Selezionare *«Nederlands (Olandese)»* dalla tendina e premere **«Salva lingua»**.
4. Andare in **Pagine > Tutte le pagine** e spuntare la casella in alto per selezionarle tutte.
5. Dal menu a tendina delle Azioni di gruppo, scegliere **«Genera traduzioni in Nederlands»** e cliccare **«Applica»**.

## 5. Le 3 cose che NON vanno fatte
1. **Nascondere le lingue dietro menu a tendina generici**: l'utente deve vedere le bandierine o le sigle a colpo d'occhio, mai dentro sotto-menu nascosti.
2. **Aggiornamenti automatici silenti**: non sovrascrivere mai le traduzioni manuali senza un avviso esplicito e bloccante.
3. **Pannelli di controllo separati dai post**: costringere a uscire dall'editor WordPress per gestire le traduzioni crea solo confusione mentale.

### Le 3 schermate da rifare per prime (in ordine)
1. L'editor di WordPress (aggiungendo il banner fisso di lingua e il box di gruppo).
2. La schermata principale del pannello mee-lang (semplificando i pulsanti di azione).
3. L'elenco delle pagine/articoli (migliorando la colonna Lingua con la panoramica di gruppo).
