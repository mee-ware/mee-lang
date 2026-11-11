# Guida a mee-lang

Per chi installa il plugin sul proprio sito WordPress. Le voci del pannello sono
scritte fra virgolette come si vedono davvero nel plugin.

## 1. Cosa fa

mee-lang traduce il sito in più lingue creando, per ogni pagina, una **pagina
WordPress vera**: stessi contenuti, stesso editor, indirizzi separati (`/it/...`).
Non è un traduttore "al volo" che nasconde il testo: quello che vedono i visitatori
è un post vero, che Google indicizza e che si può correggere a mano come qualunque
altra pagina.

Tre cose che cambiano rispetto agli altri plugin:

- il negozio WooCommerce è compreso, anche nel piano gratuito (sito + una lingua);
- ogni lingua ha titolo, descrizione e alt delle foto suoi, con hreflang e
  structured data per la ricerca;
- dopo un import da un altro plugin, mee-lang **controlla** le traduzioni e
  propone le correzioni (vedi il punto 6).

## 2. Installazione e prime lingue

1. Plugin > Aggiungi nuovo > Carica plugin, scegliere lo zip, Installa, Attiva.
2. Si apre il menu **mee-lang**. La prima scheda è **Lingue**.
3. In "Aggiungi lingua" scegliere la lingua da affiancare a quella del sito e
   premere "Aggiungi lingua".

Il piano gratuito copre la lingua del sito più una. Con il piano a pagamento
(componente mee-lang Pro) si aggiungono le altre lingue.

## 3. Le sei schede

- **Lingue**: quali lingue ci sono, quale è quella del sito, il selettore delle
  lingue (dove mostrarlo: menu, in fondo alla pagina, a tendina).
- **Traduci**: il lavoro. "Crea le copie di tutto quello che non c'è" prepara una
  copia in bozza per ogni pagina, articolo e prodotto; "Fai tradurre il testo dal
  fornitore scelto nelle Impostazioni" traduce (serve la chiave API del cliente).
- **Negozio**: le scelte per WooCommerce (prodotti, varianti, categorie, carrello,
  cassa, email d'ordine).
- **SEO**: titolo, meta descrizione e testo alternativo delle foto, lingua per
  lingua, con i contatori di caratteri.
- **Importa**: si usa una volta sola, quando si arriva da WPML, Polylang o un altro
  plugin (punto 7).
- **Impostazioni**: fornitore di traduzione, chiave API, glossario, selettore.

**Regola di base:** la copia tradotta nasce **in bozza**. Il plugin non pubblica
mai niente da solo: si pubblica quando si è guardata la pagina.

## 4. Tradurre una pagina

- Dalla scheda **Traduci** per tutto in una volta (il lavoro va avanti a blocchi:
  puoi anche chiudere la pagina, e riprende quando torni).
- Con "Crea la copia" su una singola pagina, poi si scrive la traduzione
  nell'editor normale: sotto l'originale c'è la finestra della lingua tradotta,
  affiancata, con le foto al loro posto.
- A mano, senza chiave API: la traduzione si scrive nell'editor e non costa niente.

## 5. Il negozio (WooCommerce)

I prodotti tradotti sono prodotti veri, collegati all'originale:

- **lo SKU non si copia mai** (WooCommerce lo vuole unico): si legge
  dall'originale;
- prezzi e disponibilità si tengono allineati; un prezzo scritto a mano nel
  prodotto tradotto non viene più toccato;
- le varianti tradotte sono figlie del prodotto tradotto e non si duplicano
  rifacendo la traduzione;
- categorie e tag di prodotto si traducono come termini veri della stessa
  tassonomia.

Le etichette dell'interfaccia ("Add to cart", "Availability") sono testo di
WooCommerce, non del contenuto: si traducono con il file di lingua italiano di
WordPress/WooCommerce, non con mee-lang.

## 6. Il controllo dopo l'import ("Correggi così" / "Lascia com'è")

Dopo un import, mee-lang rilegge i gruppi di traduzione e mostra cosa non va.
Ogni problema ha **una frase che spiega il perché** e due scelte: "Correggi così"
e "Lascia com'è". Finché non si sceglie, non si tocca niente.

I quattro casi:

1. **Gruppo sbagliato**: "Ci sono pagine nel gruppo sbagliato; conviene spostarle.
   Vuoi che corregga?" — tipico dell'import, quando una pagina "Reservieren" finisce
   attaccata alla Home invece che a "Prenota".
2. **Lingua mancante**: "Nel gruppo di … manca una lingua che gli altri gruppi
   hanno. Vuoi che corregga?"
3. **Pagina non tradotta**: "La pagina … sembra non tradotta: mostra la lingua
   sbagliata. Vuoi che corregga?"
4. **Pagina con due lingue**: "La pagina … contiene più lingue (…): Google chiede
   una sola lingua per pagina. Conviene separarla in una pagina per lingua." Qui il
   bottone è "Crea una pagina per lingua" e le pagine nascono in bozza.

"Correggi così" riscrive i collegamenti fra le pagine (o crea le bozze, nel quarto
caso). Non cancella l'originale e non pubblica niente.

## 7. Importare da WPML, Polylang e gli altri

**Prima dell'import il pannello e' vuoto, ed e' giusto cosi'.** Le liste (contenuti, SEO) restano vuote finche' non c'e' una lingua di traduzione, con una riga sola che dice qual e' il primo passo. Non si mostrano pagine che poi non si possono usare: solo confusione.

**Il primo passo e' sempre Importa.** Se non c'e' ancora nessuna lingua di traduzione, ogni scheda lo dice in cima, col bottone che porta qui: prima si importa, poi si traduce e si corregge.

**Il vecchio plugin NON si spegne prima.** WPML (o Polylang...) resta ACCESO,
si installa e si attiva mee-lang, si preme **Importa** e si aspetta la barra.
A fine import mee-lang spegne WPML da solo e accende il suo selettore. Se WPML si
spegne a mano prima dell'import, le pagine non hanno ancora la lingua di mee-lang
e il sito mostra tutte le lingue insieme (successo su breedartstudios.net il 5/11/2026).

Nella scheda **Importa**, mee-lang riconosce i plugin presenti e mostra
"Vediamo cosa importerebbe": numero di gruppi, pagine, termini e lingue, **prima**
di scrivere qualsiasi cosa.

- Si possono importare: WPML, Polylang, TranslatePress, qTranslate-XT, WPGlobus,
  Bogo, Falang, Sublanguage, MultilingualPress e i file esportati da Weglot
  (CSV/XLIFF).
- mee-lang **adotta** le pagine già tradotte, non le ricrea: scrive solo i suoi tre
  meta. Le fonti non si cancellano mai.
- Alla fine dell'import il vecchio plugin **si spegne da solo** (non si disinstalla).
- Se qualcosa non va, **"Annulla l'import"** rimette le cose come stavano e
  riaccende il vecchio plugin.
- "Ferma l'import" interrompe il lavoro a metà.

## 8. SEO per lingua

- Ogni lingua ha il suo indirizzo e i suoi tag hreflang, **solo per le lingue che
  esistono davvero** (niente tag fantasma).
- La scheda **SEO** tiene titolo, meta descrizione e alt delle foto per lingua, con
  il contatore di caratteri; con un plugin SEO già attivo mee-lang gli passa i suoi
  testi, senza mettere una seconda meta description nella stessa pagina.
- Structured data (JSON-LD) per dire a Google e agli assistenti AI quale pagina è
  la traduzione di quale.

## 9. Domande frequenti

**Serve un abbonamento?** No per due lingue. Le altre lingue richiedono il
componente mee-lang Pro (un sito, licenza a vita). La chiave del fornitore di
traduzione è del cliente o si traduce a mano.

**Se disinstallo perdo le traduzioni?** No: sono pagine WordPress normali.
Disinstallando si cancellano le impostazioni e la chiave; la tabella della memoria
di traduzione resta.

**Il plugin pubblica da solo?** Mai.

**Cosa non fa (ancora)?** I testi che stanno dentro temi e plugin (il "gettext")
sono coperti solo per WooCommerce, e alcuni contenuti di page builder molto
particolari possono richiedere di essere tradotti a mano. Se una pagina si apre
nella lingua sbagliata, il punto 6 la segnala invece di lasciarla passare.



## Le foto

Le foto sono una copia sola per tutte le lingue: la libreria media e' una, e ogni lingua punta alla stessa immagine.

Se una foto contiene del testo, per esempio una locandina o un volantino, carica la versione nella lingua giusta dentro la pagina di quella lingua: Google legge il testo dentro le immagini e chi legge lo vede. Se la foto non ha testo, la stessa va bene per tutte le lingue.

## Revisione: cosa vuoi rivedere, lingua per lingua <a id="revisione"></a>

Nella scheda Translate, sotto la traduzione automatica, ogni lingua ha tre
scelte.

* **Niente**: il testo tradotto va online appena e' pronto.
* **Solo la traduzione automatica**: va in bozza il testo che scrive il modello.
  Le pagine che scrivi tu non vengono toccate.
* **Tutto quello che e' scritto in quella lingua**: anche quello che hai scritto
  a mano anni fa torna in bozza.

Serve a questo: le lingue che sai leggere le rivedi, quelle che non sai leggere
vanno avanti da sole.

## Controlla le pagine, una per una <a id="pagine"></a>

Il pulsante "Check pages, one by one" apre l'elenco delle pagine di una lingua,
con la casella accanto a ognuna.

Spunti quelle che vuoi rileggere, premi il pulsante, e tornano in bozza finche'
non le pubblichi. Serve per le pagine tradotte tanto tempo fa, quando non c'era
nessuna revisione.

## Chi traduce e chi rivede: due modelli diversi

La traduzione automatica si fa in due tempi, con due modelli diversi. Costa
meno ed e' piu' sicura di un modello solo che fa tutto.

**1. La bozza la fa il modello economico.** Un modello piccolo traduce bene la
maggior parte dei testi, e costa una frazione. Va bene per la prima stesura di
tutte le pagine.

**2. La revisione la fa un modello migliore, o uno di un'altra famiglia.** Il
revisore non riscrive tutto: corregge solo dove serve. Se riscrive tutta la
frase, costa quanto tradurre e il risparmio sparisce.

**Perche' di un'altra famiglia.** Due modelli dello stesso produttore hanno
imparato dagli stessi testi, quindi sbagliano le stesse cose: sul nome di un
piatto o su un falso amico, la revisione conferma l'errore invece di
correggerlo. Un revisore di un'altra famiglia, o un modello locale (che non
costa niente), vede l'errore con occhi diversi.

**Il glossario e' la parte che rende tutto questo utile.** Nomi dei piatti,
marchi, parole che non vanno tradotte: se sono nel glossario, nessuno dei due
modelli li tocca.

**Quello che il modello non puo' garantire.** I numeri, i prezzi, gli orari, i
link e i nomi delle persone si controllano a parte, con un confronto
automatico tra originale e traduzione. Quello e' l'unico controllo oggettivo, e
vale anche per le lingue che il titolare non conosce.

**Le lingue che conosci le rivedi tu.** Nella scheda Languages, ogni lingua ha
la casella "rivedi prima di pubblicare": spuntala per le lingue che sai
leggere (l'italiano, l'olandese) e lasciala vuota per quelle che non sai (il
tedesco). Le prime restano in bozza finche' non le approvi, le altre vanno
online appena tradotte e revisionate.

> **Nota.** Si consiglia di far rivedere il testo da un modello di famiglia
> diversa da quella che ha fatto la traduzione, e di chiedergli di scrivere
> SOLO le correzioni: cosi' vede gli errori con occhi diversi e non riscrive
> quello che andava gia' bene.

## Impostazioni: traduttore, chiave, modello, glossario <a id="impostazioni-traduttore"></a>

**How to translate: chi traduce.** E' il "cervello" che scrive le traduzioni.
Groq e OpenRouter sono i piu' economici; DeepL e Google Translate sono servizi
classici; Ollama e' un modello che gira sul tuo computer, gratis. "By hand"
vuol dire che traduci tu e il plugin non manda niente a nessuno.

## La chiave API <a id="impostazioni-chiave"></a>

E' la password che ti da' il servizio scelto, e serve a farlo funzionare e a
mandargli il conto. Resta nel tuo sito, non passa da noi. Se la cambi, la
vecchia smette di funzionare: incolli la nuova e premi Salva.

## Il modello <a id="impostazioni-modello"></a>

Ogni servizio ha piu' modelli: quello piccolo costa poco ed e' veloce, quello
grande costa di piu' e scrive meglio. Il campo dice quale usare. Se lo lasci
vuoto, il plugin usa quello consigliato, che leggi sotto al campo.

## Il glossario <a id="impostazioni-glossario"></a>

E' la lista delle parole che NON vanno tradotte, una per riga.

Esempio: nel tuo menu hai "Tagliatelle al ragù". In tedesco il modello potrebbe
scrivere "Nudeln mit Fleischsauce", che non e' il tuo piatto. Se scrivi
"Tagliatelle al ragù" nel glossario, quella parola resta identica in tutte le
lingue. Vale anche per il nome del ristorante, i marchi e i nomi delle persone.

Se il glossario e' vuoto non succede niente di male: il modello traduce tutto
come meglio crede. Serve solo per le parole che vuoi tenere identiche.

## Le tre regole di questo plugin

1. **Semplice.** Una cosa alla volta, con il nome che dice cosa fa. Niente
   opzioni che servono solo a chi ha scritto il codice.
2. **Stabile.** Il plugin non tocca mai quello che hai scritto tu. Se una
   funzione automatica puo' sovrascrivere il lavoro di una persona, quella
   funzione non si pubblica.
3. **Non crea problemi, li risolve.** Prima di ogni modifica si guarda cosa
   c'era prima e si verifica che funzioni ancora. Se qualcosa si rompe, si
   aggiusta la causa, non si aggiunge un altro passaggio.

E in ogni punto dove l'AI puo' cambiare un testo: **il blocco** sui testi
scritti a mano, e **l'annulla** sempre disponibile.
