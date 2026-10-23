# Verdetto di deepseek (deepseek/deepseek-v4.1-flash)

gettoni in entrata: 18122 | in uscita: 5179 | secondi: 43 | tentativo: 1

---

# Risposta

## 1. Voto per funzione

**Import da 5 plugin (WPML, Polylang, TranslatePress, WPGlobus, qTranslate) — voto 9**
È l'unica cosa che nessuno dei grandi fa, ed è l'unica che risponde a una domanda scritta («Open Source replacement for WPML?», DOLORI:44). WPML non importa da Polylang, Polylang non importa da WPML: **non lo so** se qualcuno dei due abbia un importatore nascosto, ma non è nella loro proposta. Attenzione però: la vetrina (VETRINA:12) promette 5 fonti, il piano (PIANO:50-58) dice che TranslatePress è «priorità bassa», WPGlobus/qTranslate sono split da fare, e per Bogo/Falang/Sublanguage «non lo so leggere». E PIANO:45-49 ammette che **termini e commenti non si importano** e il filtro gettext front-end non c'è. Quindi l'import è vero a metà: se lo metti in prima riga devi dire *cosa* importi, non «importiamo da 5 plugin».

**WooCommerce incluso in ogni piano — voto 7**
Leva di prezzo, non di prodotto. WPML lo fa pagare a parte (PIANO:10, PIANO:152), Polylang Pro + WooCommerce è un pacchetto a parte (PIANO:99). Ma «incluso» non è «funzionante»: AUDIT:12 dice «WooCommerce (prodotti, varianti, termini, vetrina)» fatto, PIANO:139-144 elenca carrello, checkout, email, stati ordine come *da tradurre*. Non c'è una riga che dica che carrello e email sono provati. **Non lo so** se Polylang Pro copra le email d'ordine senza add-on: non lo dichiaro.

**Chiave API del cliente / qualunque fornitore — voto 6**
Differenziatore reale (nessun concorrente principale ti fa portare la tua chiave OpenAI/DeepL), ma è anche il tuo problema numero uno. PIANO:105-107 lo dice chiaramente: a 30 €/anno il conto regge solo se nessuno scrive al supporto. La chiave API è esattamente la cosa che fa scrivere al supporto. Il cliente medio non sa cosa sia una chiave API, non sa dove prenderla, non sa perché Groq è gratis e OpenAI no. TranslatePress ha il suo sistema a crediti (DOLORI:26-28), Weglot è cloud: **non lo so** se qualcuno dei due accetti la chiave del cliente, ma il modello di business di entrambi è il contrario.

**Memoria traduzioni + testo a mano intoccabile — voto 4**
Feature tecnica che il cliente non vede e non compra. WPML ha memoria di traduzione, TranslatePress ha memoria: **non lo so** se la memoria di WPML è inclusa o a consumo, ma il concetto non è nuovo. Il «testo a mano intoccabile» è carino, ma è una promessa di non-fare, non un motivo per pagare. Serve per non perdere clienti, non per prenderli.

**Lingua sospetta — voto 7**
Qui c'è qualcosa. Nessun concorrente dice «questo blocco è rimasto in italiano» (DOLORI:14-17). È una feature di fiducia, e la fiducia è il problema numero uno del mercato (DOLORI:8-17). Ma è difficile da fare bene: come distingui un blocco rimasto in italiano da un nome proprio, da un marchio, da una citazione? Falsi positivi = supporto = margine zero. **Non lo so** se qualcuno la fa: probabilmente no, ma non ne sono certo.

**Contesto visivo — voto 3**
AUDIT:12 lo elenca tra le cose fatte, ma nessun documento spiega cosa sia. Se è «vedi la pagina mentre traduci» è un nice-to-have, non un motivo di acquisto. Se è «traduci il blocco vedendo dove sta nella pagina» è la stessa cosa che fanno già WPML e Polylang con l'editor. **Non lo so** cosa sia esattamente: questa è una deduzione dal fatto che non è mai descritto.

**SEO multilingua (hreflang + URL + JSON-LD) — voto 5**
hreflang e URL per lingua sono la base, non un differenziatore: WPML e Polylang li fanno da anni (CONFRONTO:20). Il JSON-LD per «motori di risposta» (VETRINA:16) è un angolo interessante ma non so se funziona davvero: **non lo so** se qualcuno lo fa e se porta traffico. Il vero problema è che DOLORI:32-37 dice che gli URL sbagliati sono un dolore reale — quindi farlo bene è un requisito, non una leva.

**Prezzo 0/30/60 — voto 8**
È il differenziatore più chiaro e più facile da comunicare. WPML 99 € + WooCommerce a parte, Polylang Pro 99 € + 99 € WooCommerce, Weglot da 204 €/anno (PIANO:99-100). mee-lang 30 € tutto incluso. Ma il prezzo basso è anche il rischio: attira i clienti peggiori (quelli che scrivono di più) e a 30 €/anno con supporto incluso il margine è zero al secondo ticket. PIANO:105-107 lo ammette.

**Doppiaggio video L1 — voto 3 dentro mee-lang, 6 come add-on, 7 come servizio a parte**
È un prodotto diverso per un cliente diverso. Chi compra mee-lang vuole tradurre il sito, non i video. Metterlo dentro confonde la vetrina e allunga il supporto. Come add-on separato ha senso come upsell. Come servizio a parte è quello che è già: mee-dub è un servizio, non un plugin (mee-dub/PIANO.md:1-14).

**Lip-sync L2 — voto 1**
Zero codice (AUDIT:9). Esiste solo come «livello 2» nei piani di vendita (mee-dub/PIANO.md:13-14). Prometterlo in vetrina è pericoloso: se un cliente lo compra e non arriva, hai un rimborso e una recensione a una stella. Va tenuto fuori dalla vetrina finché non c'è una prova misurata su 30 secondi (AUDIT:44).

---

## 2. Le 2-3 funzioni in prima riga della vetrina

**1. Import da WPML e Polylang (con onestà sui limiti)**
Frase: *«Hai già WPML o Polylang? mee-lang adotta le tue pagine tradotte dove sono, non ti fa rifare niente. La fonte non si cancella: la spegni tu quando hai controllato.»*
Perché: è l'unica cosa che nessuno dei grandi fa, e risponde a una domanda scritta (DOLORI:44). Ma devi dire cosa importi (pagine, stringhe) e cosa no (termini, commenti) — altrimenti il cliente si incazza al primo controllo.

**2. Prezzo fisso, WooCommerce dentro, nessun pacchetto di parole**
Frase: *«WPML 99 € e il negozio lo paghi a parte. mee-lang 30 €, negozio compreso, e le traduzioni restano tue per sempre.»*
Perché: è il dolore numero 3 (DOLORI:25-30) ed è l'argomento più semplice da spiegare. Ma va detto che il costo delle API resta a carico del cliente (CONFRONTO:24): se lo nascondi, il cliente si sente tradito.

**3. Lingua sospetta**
Frase: *«Se un blocco è rimasto in italiano, mee-lang te lo dice. Non ti fa credere che sia tradotto.»*
Perché: è l'unica feature di fiducia in un mercato dove la fiducia è il problema (DOLORI:8-17). Ma va provata su casi reali prima di metterla in vetrina: un falso positivo in vetrina è peggio di non averla.

---

## 3. Il doppiaggio video: dentro, add-on o servizio?

**Servizio a parte.** Non dentro mee-lang, non add-on nella stessa vetrina.

Perché:
- È un prodotto diverso per un cliente diverso (mee-dub/PIANO-VENDITA.md:5-7: e-commerce, YouTuber, studi di doppiaggio — non chi vuole tradurre il sito).
- Il flusso d'ordine è già un servizio con pagamento, coda, operatori, storage (mee-dub/FLUSSO-ORDINE.md:1-76): non è un plugin, è una piattaforma.
- Metterlo dentro mee-lang distrae dal lancio del plugin e allunga la vetrina con una cosa che non è pronta (L2 zero codice, AUDIT:9).
- La parola «video translation» ha 14.800 ricerche/mese USA (MISURE:29): è la parola con più traffico di tutto il progetto. Ma è un altro mercato, con altri concorrenti, e va aggredita con una pagina sua (PAGINA-VIDEO-TRANSLATION.md), non con un plugin WordPress.

**Aiuta o distrae?** Distrae il lancio di mee-lang. Aiuta solo se lo tieni separato e lo lanci dopo, come servizio con la sua pagina e il suo prezzo. La decisione B in AUDIT:49 è la domanda giusta: la risposta è «add-on separato o servizio a parte», non «dentro mee-lang».

---

## 4. I 3 rischi più grossi

**1. Promettere più di quello che c'è.**
La vetrina (VETRINA:12) dice «importa da WPML, Polylang, TranslatePress, WPGlobus e qTranslate». Il piano (PIANO:50-58) dice che TranslatePress è «priorità bassa», WPGlobus/qTranslate sono split da fare, e per Bogo/Falang/Sublanguage «non lo so leggere». PIANO:45-49 ammette che termini e commenti non si importano e il filtro gettext front-end non c'è. Se il cliente importa da WPML e scopre che le categorie tradotte non sono arrivate, hai perso il cliente e la recensione. Questo è il rischio numero uno.

**2. Supporto a 30 €/anno con chiave API del cliente.**
PIANO:105-107 lo dice: il conto regge solo se nessuno scrive al supporto. Ma la chiave API è esattamente la cosa che fa scrivere al supporto: il cliente non sa cosa sia, non sa dove prenderla, non sa perché Groq è gratis e OpenAI no, non sa perché la traduzione è lenta, non sa perché ha finito i crediti. A 30 €/anno, due ticket e sei in perdita. E il cliente attirato dal prezzo basso è quello che scrive di più.

**3. Nessuno ti trova.**
«alternativa wpml» ha 0 ricerche in Italia (MISURE:12). «multilingual translation» 140/mese USA, «video localization» 110/mese USA (MISURE:8-9). Il volume è piccolo in assoluto. La pagina mee-table.com/mee-lang risponde 404 (AUDIT:8) ma è già citata in public/llms.txt: link morto dato alle IA. Senza wordpress.org (revisione 1-4 settimane, AUDIT:29) e senza contenuti che intercettano le domande lunghe, il plugin non lo trova nessuno. Il prezzo basso non serve a niente se non ti conosce nessuno.

---

## 5. Verdetto

mee-lang ha **una** leva di lancio vera — l'import da WPML/Polylang — e **una** leva di prezzo chiara — 30 € con WooCommerce dentro. Tutto il resto (memoria, contesto visivo, SEO, lingua sospetta) è contorno che serve a non perdere clienti, non a prenderli. Il rischio non è il prezzo: è che la vetrina promette 5 fonti di import e il piano ne sa leggere 2, e che a 30 €/anno con chiave API del cliente il supporto ti mangia il margine al secondo ticket. Il doppiaggio video va tenuto fuori: è un altro prodotto, un altro mercato, e L2 non esiste.