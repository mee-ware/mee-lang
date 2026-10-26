# Progetto di usabilità per mee‑lang

## 1. I cinque problemi di usabilità più gravi (per perdita di tempo)

1. **Nessuna indicazione visiva della lingua nella barra dell’editor**  
   L’utente apre una pagina e non vede subito se è l’originale o una copia tradotta; deve leggere il contenuto per capire la lingua.

2. **Colonna “Lingua” poco evidente e filtro nascosto**  
   La colonna è stretta, il testo è piccolo e il filtro a tendina è posizionato in fondo; l’utente deve scorrere e aprire il filtro per trovare la lingua desiderata.

3. **URL con prefisso lingua non evidenziato nella UI**  
   Sul front‑end le bandiere sono in fondo al menu; l’utente non capisce subito quale lingua sta visualizzando e non può cambiare rapidamente.

4. **Pulsanti “Traduci ora”, “Aggiorna foto e impaginazione” ecc. non mostrano lo stato**  
   Dopo aver cliccato, non c’è feedback chiaro (es. “Traduzione completata”); l’utente ripete l’azione pensando che non abbia funzionato.

5. **Mancanza di “segnaposto lingua” nella schermata di creazione nuova pagina**  
   Quando si crea una nuova pagina, non è chiaro in quale lingua verrà salvata; l’utente deve controllare manualmente dopo il salvataggio.

## 2. Soluzioni concrete (WordPress)

1. **Aggiungere un badge lingua nella barra dell’editor**  
   - *Schermata*: “Editor pagina” → barra superiore → **[Lingua: Italiano]** (badge colorato).  
   - *Azione*: il badge è un pulsante; cliccando mostra un menu a tendina con le lingue disponibili.

2. **Allargare la colonna “Lingua” e aggiungere icona bandiera**  
   - *Schermata*: “Tutte le pagine” → colonna “Lingua” → ora mostra **🇮🇹 Italiano**, **🇬🇧 English**, **🇳🇱 Nederlands** con testo più grande.  
   - *Filtro*: sopra la tabella, pulsante **Filtra per lingua** con icona bandiera.

3. **Mostrare il prefisso lingua nel selettore front‑end**  
   - *Schermata*: “Aspetto → Menu” → selettore lingua con **[IT] Italiano**, **[NL] Nederlands**, ecc., posizionato in alto a destra del menu.  
   - *Azione*: clic su una bandiera cambia subito la lingua del sito.

4. **Feedback immediato sui pulsanti di traduzione**  
   - *Schermata*: “mee‑lang” → pulsante **Traduci ora** → al click appare toast **“Traduzione completata in 12 s”** con spunta verde.  
   - *Stato*: il pulsante diventa grigio e mostra “Tradotto”.

5. **Inserire un campo “Lingua di destinazione” nella creazione pagina**  
   - *Schermata*: “Aggiungi nuova pagina” → nuovo campo **Lingua** (dropdown con bandiere).  
   - *Azione*: al salvataggio la pagina è già etichettata correttamente; il badge lingua appare subito nell’editor.

## 3. Riconoscere subito lingua in editor

- Nella barra superiore dell’editor appare **[Lingua: 🇮🇹 Italiano]** in rosso se è una copia, verde se è l’originale.  
- Il titolo della pagina è preceduto da **(IT)** o **(NL)** a seconda della lingua.  
- Il meta‑box “Info mee‑lang” mostra **“Gruppo: Sito principale”** o **“Gruppo: Traduzione”**.

## 4. Flusso completo: aggiungere l’olandese a un sito solo italiano

1. **Dashboard → mee‑lang → “Aggiungi lingua”** → seleziona **Nederlands** → **Aggiungi**.  
2. Viene mostrato toast **“Lingua Nederlands aggiunta al sito”**.  
3. **Dashboard → Pagine → “Filtra per lingua” → Italiano** → seleziona la pagina da tradurre.  
4. Clic su **“Traduci ora”** → compare barra di avanzamento → al termine toast **“Traduzione in Nederlands completata”**.  
5. Vai su **Editor della pagina tradotta** → verifica badge **[Lingua: 🇳🇱 Nederlands]**.  
6. Eventuale modifica, poi **“Aggiorna foto e impaginazione”** → toast di conferma.  
7. **Aspetto → Menu** → aggiungi voce **Nederlands** al selettore lingua → salva.  
8. Controlla front‑end: il selettore ora mostra **[NL]** accanto alle altre bandiere.

## 5. Tre cose da NON fare

1. **Nascondere la lingua in un meta‑campo invisibile** – rende impossibile capire a colpo d’occhio la lingua della copia.  
2. **Usare abbreviazioni criptiche (es. “nl‑NL”) senza icona** – confonde gli utenti non tecnici.  
3. **Rimuovere il pulsante di filtro lingua** – obbliga a scorrere l’intera lista per trovare la pagina desiderata.

## 6. Le tre schermate da rifare per prime (ordine)

1. **Editor pagina** – aggiungere badge lingua e meta‑box “Info mee‑lang”.  
2. **Lista pagine (Tutte le pagine)** – colonna Lingua più ampia con bandiere e filtro visibile.  
3. **Pagina “mee‑lang”** – pulsanti con toast di conferma e campo “Lingua di destinazione” nella creazione nuova pagina.  
