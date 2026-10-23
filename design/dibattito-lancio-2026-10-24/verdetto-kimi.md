# Verdetto di kimi (moonshotai/kimi-k3)

gettoni in entrata: 11426 | in uscita: 2507 | secondi: 45 | tentativo: 1

---

# 1. PREZZO DI LANCIO

Confronto secco:

- **(a) gratis/40/60**: è il prezzo giusto *a regime*, non il prezzo di lancio. A 40 € sei già sotto WPML CMS (99 €) del 60%, ma non hai recensioni né reputazione: il prezzo basso da solo non converte chi non ti conosce.
- **(b) gratis/30/60**: inutile. Chi non compra a 40 € non compra a 30 €: il problema è la fiducia, non i 10 €. E ti tagli il margine per sempre (PIANO.md:107-109: a 40 € il conto regge solo se nessuno scrive al supporto — a 30 € regge ancora meno).
- **(c) lifetime 29 € per i primi N**: è quella che fa più clienti più in fretta. "Prezzo bloccato per sempre, solo per i primi 100" crea urgenza vera e ti compra le prime recensioni, che sono l'unica cosa che ti manca.
- **(d) tutto gratis i primi mesi**: no. Attira i curiosi che non pagheranno mai, ti riempie il supporto (che è il tuo costo vero) e quando alzi il prezzo spariscono. Il piano gratis fino a 2 lingue esiste già ed è per sempre: è lui il tuo "gratis".

**Verdetto con un numero: (c). 29 €/anno bloccato a vita per i primi 100 clienti paganti, poi si torna a 40/60.** Il piano gratis resta identico. 100 × 29 € = 2.900 €: non è un guadagno, è il prezzo di 100 recensioni e 100 casi reali su cui testare l'import da WPML. Attenzione però: "bloccato a vita" vuol dire che quei 100 rinnovano a 29 € per sempre — se questo ti spaventa, fallo "29 € il primo anno, poi 40 €". Il lifetime converte di più ma ti costa di più nel tempo; con l'obiettivo "clienti, non guadagno" il lifetime vince.

# 2. I 7 PASSI DI LANCIO, IN ORDINE

**1. wordpress.org — SÌ, è il passo zero. Chi: lo sviluppatore. Tempo: 1-2 settimane di attesa revisione + 2-3 giorni di preparazione.**
È l'unico canale che ti dà installazioni senza backlink: la gente cerca "multilingual" dentro la bacheca plugin di WordPress. Avete già 2 plugin approvati (mee-table, mee-class), quindi la revisione sarà più veloce. Prima però: Plugin Check in locale (PIANO.md:181) e readme.txt pulito. Attenzione: readme.txt:76 dice "non ancora pubblicato" — va tolto prima dell'invio.

**2. Articoli su breedartstudios.net — SÌ, subito dopo l'approvazione. Chi: il titolare. Tempo: 1 articolo a settimana, 3 settimane.**
È l'unico sito vostro con un minimo di storia. Gli articoli puntano alla pagina wordpress.org del plugin (è lì che servono i link, non al sito vostro).

**3. Confronti "WPML alternative" — SÌ, è il contenuto che paga di più. Chi: il titolare. Tempo: 2 giorni a pezzo.**
La domanda esiste ed è scritta: su Stack Exchange "Open Source replacement for WPML?" ha 11 voti (DOLORI-DEGLI-UTENTI.md:44-45). Chi cerca "WPML alternative" ha già il portafoglio in mano. Ma attenzione: il confronto deve essere onesto come CONFRONTO-WPML-POLYLANG.md, non un volantino — altrimenti non ranka e non converte.

**4. Forum wordpress.org (degli altri plugin) — SÌ, ma con il freno. Chi: il titolare, personalmente. Tempo: 30 minuti al giorno, fisso.**
Rispondere nei forum di supporto di WPML/Polylang/Polylang-WooCommerce a chi si lamenta (i dolori sono elencati in DOLORI-DEGLI-UTENTI.md:8-37) è il canale più mirato che esiste. Regola: rispondi al problema prima, cita mee-lang solo se è davvero la soluzione, dichiara che sei l'autore. Spam = ban.

**5. Reddit — SÌ, una volta, fatto bene. Chi: il titolare. Tempo: 1 giorno.**
Un post solo su r/Wordpress e r/woocommerce: "Ho costruito un'alternativa a WPML, WooCommerce incluso nel piano gratis, importo da WPML, chiedo feedback". Con l'offerta lifetime 29 € nel post. Reddit punisce il marketing travestito e premia la trasparenza: dì chi sei, mostra i numeri, accetta le critiche. Non è un canale continuativo.

**6. Directory (AlternativeTo, Slant, SaaSHub, ecc.) — SÌ, ma vale poco. Chi: chiunque. Tempo: mezza giornata per tutte.**
AlternativeTo come "alternativa a WPML" è l'unica che conta davvero. Le altre portano quasi zero traffico ma costano quasi zero: falle una volta e dimenticale.

**7. Product Hunt / AppSumo — NO per Product Hunt, NO per AppSumo.**
Product Hunt: il pubblico è SaaS/startup, non utenti WordPress; un plugin WP freemium lì fa 50 upvote e zero installazioni. AppSumo: ti riempie di clienti lifetime a sconto brutale con aspettative da supporto infinito — esattamente il disastro che PIANO.md:107-109 dice di non poterti permettere. AppSumo si fa quando il supporto è a regime, non al lancio.

# 3. I 3 ARTICOLI PER PRIMI

Dove: **breedartstudios.net, non mee-table.com**. mee-table.com parla a chi cerca tabelle: pubblicarci articoli sul multilingua confonde il posizionamento di entrambi. breedartstudios.net è il sito dello studio, può parlare di tutto quello che lo studio fa.

1. **"WPML costa 99 €/anno per il negozio: come avere WooCommerce multilingue a 40 € (o gratis)"** — parla a chi ha un WooCommerce e paga (o sta per pagare) WPML CMS. È la frase di vendita già decisa (PIANO.md:104-105). Numeri veri, tabella, niente fuffa.
2. **"Migrare da WPML senza rifare niente a mano: cosa si importa e cosa no"** — parla a chi vorrebbe lasciare WPML ma ha paura di perdere il lavoro fatto. Qui l'onestà di PIANO.md:42-58 (cosa NON si importa: termini, commenti) è un argomento di vendita, non una debolezza: è l'unico che la dice.
3. **"Perché i plugin di traduzione si rompono a ogni aggiornamento (e come abbiamo costruito mee-lang per non farlo)"** — parla a chi è stato scottato (DOLORI-DEGLI-UTENTI.md:8-17). Posiziona il plugin sul dolore n.1 reale, non su una funzione.

Tutti e tre in italiano E in inglese (il mercato pagante è anglofono; solo italiano = ti tagli fuori da solo).

# 4. I 3 ERRORI CHE COSTANO LE RECENSIONI A UNA STELLA

1. **Promettere nella scheda wordpress.org quello che il plugin non fa ancora.** VETRINA-WORDPRESS.md:31 dice "le pagine Elementor sono supportate e possono essere tradotte" — ma i fatti dicono che il testo dentro Elementor NON è ancora tradotto. VETRINA-WORDPRESS.md:16 promette JSON-LD che non compare da nessuna parte nei fatti. La prima recensione a una stella sarà "dice che funziona con Elementor e non è vero". Prima di pubblicare: o si implementa, o si toglie dalla scheda. Questo è l'errore più grave e va corretto prima dell'invio a wordpress.org.
2. **Un import da WPML che tocca o cancella qualcosa.** Chi importa ha un sito in produzione: se gli rompi le traduzioni esistenti non ti dà una stella, ti dà una stella e un post su Reddit. La regola "si adotta, non si ricrea" e la prova a vuoto (PIANO.md:60-66) devono essere inattaccabili e testate su siti veri prima del lancio, non dopo.
3. **Supporto lento o assente nei primi 30 giorni.** A 40 € il modello regge solo se il pannello si capisce da solo (PIANO.md:107-109). Ma nei primi 30 giorni le domande arriveranno comunque, e le recensioni si scrivono lì: chi apre un thread sul forum di supporto di wordpress.org e non riceve risposta in 24 ore lascia la stella. Il titolare deve presidiare il forum di supporto ogni giorno, all'inizio — è il lavoro di lancio vero, più degli articoli.

# 5. VERDETTO IN 3 RIGHE

Lancia su wordpress.org con gratis/40/60 più 29 € lifetime per i primi 100: è l'unica leva che compra recensioni senza budget. Prima di tutto sistema la scheda: Elementor e JSON-LD promessi e non fatti sono una recensione a una stella garantita. Il canale che paga è "WPML alternative" (articoli + forum degli altri plugin), non Product Hunt né AppSumo.