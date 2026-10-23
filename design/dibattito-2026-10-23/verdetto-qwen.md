# Verdetto di qwen (qwen/qwen3.8-max-prime)

gettoni in entrata: 17715 | in uscita: 3563 | secondi: 39 | tentativo: 1

---

# Valutazione funzioni mee-lang come leva di lancio

## 1. Voto per funzione

| Funzione | Voto | Concorrente che lo fa già | Perché |
|---|---|---|---|
| **Import da 5 plugin** | **8/10** | Non conosco nessun plugin multilingue che importi da 5 concorrenti diversi in modo idempotente e annullabile. WPML ha strumenti di migrazione interni, non da competitor. Polylang ha un import base da WPML ma limitato. | È l'unica funzione che risponde a una domanda esplicita del mercato ("Open Source replacement for WPML?" — Stack Exchange, 11 voti, citato in DOLORI-DEGLI-UTENTI.md:44). Chi vuole uscire da WPML il problema numero uno è "non voglio rifare tutto". L'approccio "adotta, non ricrea" (PIANO.md:18-23) è una promessa concreta e verificabile. **Limite**: oggi non importa termini né commenti (PIANO.md:45-48), e TranslatePress è "costoso, priorità bassa" (PIANO.md:51). Se il cliente ha TranslatePress con 500 pagine, il messaggio "esporta a mano" è debole. |
| **WooCommerce incluso in ogni piano** | **7/10** | WPML lo vende a parte (piano CMS $69 non lo include; serve il piano $99+). Polylang richiede "Polylang for WooCommerce" come add-on separato. TranslatePress ha WooCommerce come add-on a pagamento. | È un argomento di prezzo chiaro e immediato. Non è una funzione tecnica nuova — è una decisione commerciale. Funziona come leva perché il dolore è documentato (PIANO.md:9-12, DOLORI:26-29). **Limite**: "incluso" non basta se l'implementazione è immatura. Il documento dice "le prove si fanno su un WooCommerce vero dentro WordPress Playground" (PIANO.md:144) — quindi non sono ancora state fatte. |
| **Chiave API del cliente / qualunque fornitore** | **6/10** | TranslatePress permette di collegare la propria chiave DeepL/Google. WPML usa il suo sistema di crediti ma permette anche chiavi esterne in alcune configurazioni. Weglot no (è cloud chiuso). | È un differenziatore reale contro Weglot e il modello a crediti di WPML, ma TranslatePress lo fa già. Il vantaggio vero è "nessun server nostro in mezzo" (readme.txt:15), che è una posizione di privacy/controllo. Non è una funzione che fa dire "wow", è una rassicurazione. |
| **Memoria traduzioni + testo a mano intoccabile** | **5/10** | WPML ha Translation Memory. Polylang Pro ha string translation con memoria. TranslatePress ha memoria. | Tutti i concorrenti seri hanno una forma di memoria. Il fatto che il testo a mano sia "intoccabile" (readme.txt:38) è un dettaglio di implementazione corretto, ma non è un argomento di vendita differenziante. È il minimo sindacale. |
| **Lingua sospetta** | **7/10** | Non conosco un concorrente che segnali attivamente "questo blocco è rimasto nella lingua originale". WPML ha indicatori di completezza traduzione, ma non è la stessa cosa. TranslatePress mostra visivamente cosa non è tradotto, ma non "avvisa". | Risponde direttamente al dolore n.1 (DOLORI:8-17): "un aggiornamento rompe le traduzioni". Se il plugin dice "questo blocco è ancora in italiano" invece di mostrare italiano al visitatore tedesco, è un argomento concreto. **Limite**: non so quanto sia raffinato oggi. L'audit (AUDIT:12) lo lista come presente, ma non ho visto il codice né i test specifici. |
| **Contesto visivo** | **3/10** | TranslatePress è *nato* come editor visivo (traduci guardando la pagina). Weglot ha un editor visivo integrato. | Se "contesto visivo" significa "vedi la pagina mentre traduci", TranslatePress lo fa meglio da anni. Se significa qualcos'altro, il documento non lo spiega abbastanza. Come argomento di lancio contro TranslatePress è perdente. |
| **SEO multilingua** | **4/10** | WPML genera hreflang. Polylang genera hreflang. Yoast SEO ha integrazione multilingue. Rank Math idem. | Hreflang corretto è il minimo per esistere in questa categoria. Non è un differenziatore, è un requisito. Il JSON-LD per lingua (VETRINA:16) è un dettaglio in più, ma non muove la decisione d'acquisto. |
| **Prezzo 0/30/60** | **9/10** | WPML: $69-$199/anno, WooCommerce a parte. Polylang Pro: $99/anno + WooCommerce add-on. TranslatePress: da €79/anno, WooCommerce add-on. Weglot: da €204/anno. | È la leva più forte in assoluto. "Gratis fino a 2 lingue con WooCommerce" non lo fa nessuno. "30€ con WooCommerce incluso" è un terzo di WPML. Il documento lo dice chiaramente (PIANO.md:103-104). **Limite**: il prezzo basso senza reputazione non basta. La gente non compra un plugin a 30€ da uno sconosciuto se ha paura che rompa il sito. Il prezzo apre la porta, la fiducia la chiude. |
| **Doppiaggio video L1** | **4/10** (come leva per mee-lang) | HeyGen, Synthesia, ElevenLabs, Rask.ai fanno video translation/dubbing. Sono servizi dedicati con UI propria. | Come funzione di un plugin WordPress multilingue non c'entra niente. Il cliente che cerca "plugin multilingue WordPress" non sta cercando doppiaggio video. Il cliente che cerca "video translation" (14.800/mese, MISURE-UBERSUGGEST:29) non sta cercando un plugin WordPress. Sono due mercati diversi. |
| **Lip-sync L2** | **1/10** | Zero codice (AUDIT:9). HeyGen e Synthesia lo fanno già in produzione. | Non esiste. È un'idea scritta in un piano. Non si può usare come argomento di lancio qualcosa che non c'è. Punto. |

---

## 2. Le 2-3 funzioni da mettere in prima riga della vetrina

**Prima riga:**
> **"Importiamo le tue traduzioni da WPML, Polylang, TranslatePress, WPGlobus e qTranslate. Non ricominci da zero."**

Frase di vendita: *«Il tuo sito è già multilingue? mee-lang adotta le traduzioni che hai già, senza toccare l'originale. Spegni il vecchio plugin quando vuoi tu.»*

**Seconda riga:**
> **"WooCommerce multilingue incluso. Gratis fino a 2 lingue, 30€/anno fino a 5."**

Frase di vendita: *«WPML ti chiede 99€ e il negozio lo paghi a parte. mee-lang 30€, negozio compreso, e le traduzioni restano tue per sempre.»*

**Terza riga:**
> **"Se un blocco resta nella lingua sbagliata, te lo diciamo noi."**

Frase di vendita: *«Nessun visitatore tedesco vede testo in italiano per sbaglio. Il motore "lingua sospetta" controlla ogni pagina e ti avvisa.»*

---

## 3. Il doppiaggio video: dentro, add-on, o separato?

**Servizio a parte. Subito.**

Motivi:

1. **Il compratore è diverso.** Chi cerca un plugin multilingue WordPress è un webmaster/agenzia che gestisce un sito. Chi cerca "video translation" è un content creator, un e-commerce manager, un'agenzia video. Non sono la stessa persona nello stesso momento.

2. **Il modello di business è diverso.** mee-lang è un plugin self-hosted con licenza annuale. mee-dub è un servizio a consumo (minuti × lingue). Mescolarli confonde il pricing e le aspettative.

3. **Distrarre il lancio è il rischio concreto.** mee-lang ha 2 test rossi, non ha passato Plugin Check, non è mai stato provato su temi veri (AUDIT:7). Aggiungere il doppiaggio alla comunicazione di lancio significa dire al mercato "facciamo due cose a metà" invece di "facciamo una cosa bene".

4. **Il traffico SEO è separato.** "Video translation" (14.800/mese) e "multilingual WordPress plugin" sono query diverse, intenti diversi, SERP diverse. La pagina video translation va sul sito mee-table.com come servizio, non dentro la scheda del plugin.

**L'unica connessione sensibile**: nella pagina di mee-lang, in fondo, un link "Hai anche video da tradurre? Guarda il nostro servizio di doppiaggio." Ma non nella vetrina, non nel readme, non nel nome.

---

## 4. I 3 rischi più grossi

### Rischio 1: Il plugin non è pronto e il lancio lo espone
AUDIT:4-8 dice chiaramente: 2 test rossi, lavoro a metà non committato, Plugin Check mai fatto, mai provato su temi veri, mai provato su telefono. Se mandi questo su wordpress.org e un utente ha un problema con Elementor + WooCommerce + un tema a caso, la prima recensione a 1 stella ti seppellisce. Nel mercato dei plugin WordPress, 3 recensioni negative nei primi 30 giorni = morte.

### Rischio 2: Il prezzo basso senza reputazione non converte
PIANO.md:105-107 lo dice il titolare stesso: "a 30€ il conto regge solo se nessuno scrive al supporto". Ma un plugin nuovo, sconosciuto, che costa poco, genera *più* sfiducia, non meno. La gente pensa "se costa così poco, qualcosa non va". Senza recensioni, senza casi studio, senza "used by X sites", il prezzo basso è un segnale negativo, non positivo.

### Rischio 3: L'import promette più di quello che mantiene
La frase di vendita è "importiamo da 5 plugin". Ma PIANO.md:45-48 dice: termini e commenti non si importano. PIANO.md:51 dice: TranslatePress è "costoso, priorità bassa". PIANO.md:56-58 dice: per Bogo, Falang, Sublanguage "si dice onestamente che non lo so leggere". Se il cliente arriva con TranslatePress e 200 pagine, e gli dici "esporta a mano", la promessa è tradita. Una promessa tradita al lancio = recensione a 1 stella = morte (vedi rischio 1).

---

## 5. Verdetto in 3 righe

**Il prezzo e l'import sono le uniche due leve vere.** Il prezzo apre la porta, l'import dà un motivo concreto per switching. Tutto il resto (memoria, SEO, contesto visivo, chiave API) è parità con i concorrenti o inferiore.

**Ma il plugin non è pronto per il lancio.** Due test rossi, zero prove su temi veri, zero Plugin Check. Lanciare adesso significa bruciare la prima impressione, che nel mercato WordPress è tutto.

**Il doppiaggio video è un'opportunità separata con traffico proprio (14.800/mese), ma messo dentro mee-lang al lancio è solo rumore.** Prima si lancia mee-lang pulito e focalizzato, poi si apre il canale video come servizio distinto.