# Verdetto di grok (x-ai/grok-4.7)

gettoni in entrata: 18146 | in uscita: 11250 | secondi: 164 | tentativo: 1

---

Nessuna funzione, da sola, fa notizia. Il mercato non cerca «alternativa WPML»: 0 ricerche in Italia (`mee-dub/design/MISURE-UBERSUGGEST.md:12`). Chi è già incazzato può passare solo se l’import non gli distrugge il sito e se il negozio non è un secondo scontrino. Il resto è igiene. Il prezzo chiude, non fa scoprire.

## 1. Funzione per funzione

**Import da 5 plugin — 8/10.** È l’unica leva di passaggio, non di scoperta. Senza import, 30 € non spostano un sito già tradotto: rifare a mano costa più del canone WPML. Il pezzo vero, e l’unico che i file descrivono come diverso, è «si adotta, non si ricrea»: meta sui post esistenti, fonte mai cancellata, prova a vuoto, spegnimento manuale (`mee-lang/PIANO.md:18-23`, `60-67`). L’audit del 23/10 dice che i lettori di 5 fonti sono su e le prove sono verdi (`mee-lang/design/AUDIT-E-PIANO-2026-10-23.md:12`). La vetrina vende «senza ricominciare da zero» (`mee-lang/design/VETRINA-WORDPRESS.md:12`, `27-28`) e tace il buco scritto nel piano: termini e commenti non si importano, si contano e si lasciano (`mee-lang/PIANO.md:46-48`). L’audit non dice che quel buco è chiuso. Non lo so. Concorrenti: la tabella interna dice che WPML non importa (`mee-lang/PIANO.md:150`); non ho verificato wpml.org. Fuori da questi file: Polylang ha da anni un import da WPML. Se lo scrivete come «gli altri non importano», è falso. TranslatePress / Weglot: non lo so dai file.

**WooCommerce in ogni piano — 7/10.** È il coltello sul prezzo, non una funzione nuova. WPML e Polylang lo fanno già, a pagamento a parte: è scritto nel piano, 99 € + webshop, Polylang Pro 99 € + 99 € (`mee-lang/PIANO.md:99-102`, `152`). Weglot «da 204 €» (`mee-lang/PIANO.md:100`): se il negozio è dentro quel piano, non lo so. Il dolore citato nei forum non è «WooCommerce costa a parte»; è crediti e rinnovi (`mee-lang/design/DOLORI-DEGLI-UTENTI.md:25-29`). L’argomento Woo è del titolare, non una citazione utente. E «compreso» non è «completo»: il confronto ammette che su cataloghi grossi, B2B e marketplace l’ecosistema WPML/Polylang ha più strade pronte (`mee-lang/design/CONFRONTO-WPML-POLYLANG.md:27-29`). L’audit copre prodotti, varianti, termini, vetrina (`AUDIT:12`). Il readme promette anche carrello, cassa e account (`mee-lang/readme.txt:23`). Email d’ordine e stati sono ancora nella lista «da tradurre» del piano (`mee-lang/PIANO.md:140-142`). Non lo so se sono fatti.

**Chiave del cliente / qualunque fornitore — 6/10.** Il dolore è reale e citato: pacchetti di parole TranslatePress, limite licenza Google WPML (`DOLORI:26-28`). «Prezzo fisso, niente parole da ricomprare» è l’argomento più facile da spiegare (`DOLORI:29-30`). Non è speciale. Il piano dice che WPML è «a consumo loro» (`mee-lang/PIANO.md:154`). Fuori dai file: non lo so se nel 2026 WPML accetta ancora la chiave del cliente su alcuni piani; non sparate «solo noi». Weglot è cloud (`mee-lang/PIANO.md:51`): BYOK, non lo so, e dal modello proxy è improbabile. Il costo delle parole non sparisce: lo paga il cliente al fornitore (`CONFRONTO:23-24`, `37`). Nasconderlo in vetrina è una fregatura. E per il negoziante che scappa dalle dieci schermate WPML, «scegli Groq o DeepL e incolla la chiave» è più difficile, non più facile. Contraddice l’obiettivo «più facile di WPML» e «pannello in dieci secondi» (`mee-lang/PIANO.md:70-76`, `105-107`).

**Memoria traduzioni + testo a mano intoccabile — 5/10.** Serve a non farsi odiare, non a farsi notare. Il dolore «l’aggiornamento cancella il lavoro» è documentato (`DOLORI:8-16`). La promessa «rifai non tocca il testo a mano» è nel readme (`readme.txt:37-38`). Fuori dai file: WPML ha già una translation memory. Il lucchetto sulla frase a mano, uguale al vostro: non lo so. Nessuno cerca questa funzione. Senza, però, la prima recensione vi ammazza.

**Lingua sospetta — 4/10.** Citata come già esistente (`DOLORI:16-17`, `AUDIT:12`). Non è in vetrina, non è spiegata, non ha una frase. Come leva di lancio vale uno screenshot in seconda schermata («questo blocco è rimasto in italiano»), niente di più. Concorrente con lo stesso nome: non lo so. Fuori dai file: TranslatePress nel editor visuale mostra le stringhe non tradotte; WPML ha lo stato di traduzione. Il rilevatore «sembra ancora la lingua sorgente» può essere un filo più onesto di una percentuale. Non lo so se il vostro fa quello o un flag banale: il codice non è in questi file.

**Contesto visivo — 2/10.** Compare solo nell’elenco dell’audit (`AUDIT:12`). Piano, readme, vetrina, dolori: zero descrizione. Non si vende ciò che non si sa dire in una frase. Se è un editor sulla pagina, TranslatePress è quel prodotto da anni (deduzione mia, non sta nei file). Se è altro, non lo so.

**SEO multilingua — 3/10.** Obbligatoria per non essere ridicoli, inutile come titolo. Hreflang + x-default è fatto e provato in PHP puro (`mee-lang/PIANO.md:111-115`); il piano diceva ancora di agganciarlo a tutte le superfici (`PIANO:117`) — l’audit poi lo dà per funzionante, non so fino a che superficie. URL per lingua e redirect giusti sono un differenziatore di qualità, non di funzione (`DOLORI:32-37`). WPML e Polylang li fanno in modo maturo (`CONFRONTO:19-21`). JSON-LD è in vetrina (`VETRINA:16`) e non nell’elenco cose che funzionano dell’audit. O è copy anticipata, o l’audit è incompleto. Non lo so quale dei due.

**Prezzo 0/30/60 — 7/10 come chiusura, 3/10 come modo per farsi notare.** I numeri sono decisi (`mee-lang/PIANO.md:96-104`) e poi non stanno né nel confronto («questa pagina non dichiara un prezzo», `CONFRONTO:8`) né in vetrina («da definire», `VETRINA:23`). Lo stesso file non sa quanto costa WPML: 69 € (`PIANO:9`, `156`) e 99 € (`PIANO:99`, `104`). «Un quarto del costo» (`PIANO:67-68`) è falso sui numeri scritti accanto: un quarto di 69 è 17, un quarto di 99 è 25, voi siete a 30. Regge solo se sommate WPML + add-on negozio e arrotondate. Il gratis fino a 2 lingue col negozio dentro è l’unica cosa che su wordpress.org può farvi installare contro Polylang gratis. Che Polylang gratis esista ed sia il leader di categoria non sta in questi file: è deduzione mia. «Alternativa wpml» a 0 ricerche (`MISURE:12`) vuol dire che il prezzo non crea domanda.

**Doppiaggio L1 — 2/10 come leva di mee-lang.** Come pagina a sé, il traffico c’è: «video translation» 14.800/mese USA, CPC 4,81 $, difficoltà 47 (`MISURE:29`, `34-36`). `dub.py` esiste, con mp4 di prova (`AUDIT:16`). Non è un plugin. È un servizio a ordine, con operatore, Supabase, Mollie (`mee-dub/design/FLUSSO-ORDINE.md:1-10`). Prezzi «da definire» (`mee-dub/design/PAGINA-VENDITA.md:29`). La pagina italiana dice «voce sincronizzata» (`PAGINA-VENDITA.md:52`); il piano dice che la bocca non è allineata e sui primi piani si nota (`mee-dub/PIANO.md:8-11`). Nei file non c’è un concorrente video. Fuori dai file: il mercato è già pieno (Rask, HeyGen e simili). Non ho i listini qui.

**Lip-sync L2 — 1/10.** Zero codice, cercato e non trovato (`AUDIT:9`). La pagina inglese lo vende già come extra a pagamento (`mee-dub/design/PAGINA-VIDEO-TRANSLATION.md:21`, `33`, `55-57`). Vendere aria al lancio è un modo rapido per bruciare il nome.

## 2. Prima riga della vetrina

Tre cose, in quest’ordine. Il resto sotto la piega.

1. **Import che non cancella.** Frase: «Le pagine WPML restano dove sono. Mee-lang ci scrive i collegamenti e non cancella niente. WPML lo spegni tu, dopo il controllo.» Non usate «un quarto»: i vostri stessi numeri non tornano.
2. **Negozio dentro, anche a 0 €.** Frase: «Due lingue e WooCommerce, gratis. Cinque lingue, 30 € l’anno. Nessun secondo plugin per il negozio.»
3. **Niente pacchetti di parole.** Frase: «30 € fissi. La chiave API è la tua. Una frase corretta a mano non viene più toccata.»

Lingua sospetta: secondo screenshot, non titolo. SEO, contesto visivo, video: non in prima riga.

Togliete dalla vetrina attuale Elementor «supportato» (`VETRINA:31`), JSON-LD (`VETRINA:16`) e «aggiornamenti su wordpress.org» (`VETRINA:47`). L’audit dice: temi veri mai provati, Plugin Check mai lanciato, la pagina prodotto è un 404 (`AUDIT:7-8`).

## 3. Doppiaggio

Servizio a parte. Né scheda dentro mee-lang, né add-on.

mee-lang è «plugin sul sito del cliente, nessun server nostro» (`mee-lang/PIANO.md:79-80`). Il doppiaggio è upload firmato, coda operatori, webhook Mollie, bucket privato (`FLUSSO-ORDINE.md:3-9`, `51-56`). Non è un add-on: è un’altra azienda che usa lo stesso innesto di traduzione (`mee-dub/PIANO.md:21`). Al lancio distrae. Chi cerca «video translation» non installa un plugin WordPress; chi fugge da WPML non vuole un preventivo in 24 ore. La difficoltà SEO 47 è «mesi, non giorni» (`MISURE:34-36`). Prima riga video solo dopo che L1 ha un prezzo, una prova di 30 secondi pubblica, e la pagina smette di dire «sincronizzata» per un prodotto che la bocca non la tocca. L2 non si nomina finché non c’è un mp4 misurato.

## 4. I tre rischi che vi fanno fallire

1. **30 € e il supporto.** Il titolare l’ha già scritto: a 30 € il conto regge solo se nessuno scrive (`mee-lang/PIANO.md:105-107`). I dolori veri del settore sono Elementor, redirect, aggiornamenti che mangiano le traduzioni (`DOLORI:8-23`, `32-35`). Voi non avete provato un tema vero (`AUDIT:7`). Un plugin multilingua economico con WooCommerce è una coda di ticket, non un mercato rubato. Il primo shop Elementor rotto costa più di dieci licenze.

2. **La vetrina mente rispetto al repo.** Readme e vetrina promettono 5 import puliti, negozio intero, Elementor, JSON-LD, zero chiamate in front-end. Il piano dice termini e commenti esclusi (`PIANO:46-48`). L’audit ha 2 prove rosse su 21, un `>>>>>>> REPLACE` in indice, licenza inesistente, pagina 404 (`AUDIT:4-8`). La prima recensione wordpress.org non perdona «ho importato e ho perso le categorie». Il confronto onesto (`CONFRONTO:35-40`) e la vetrina (`VETRINA:10-18`) non descrivono lo stesso prodotto. Si pubblica uno dei due.

3. **Nessuna domanda, e lo slogan è storto.** «Alternativa wpml» = 0 (`MISURE:12`). L’unica domanda misurata con traffico è un altro mestiere (`MISURE:29`). «Un quarto» non torna con 69 né con 99 (`PIANO:9`, `67-68`, `99`, `156`). Su wordpress.org il posto «gratis e semplice» è già di Polylang (deduzione mia, non è nei file). Se l’import è lossy e il gratis non ha il negozio davvero funzionante, non avete né scoperta né passaggio.

## 5. Verdetto

Non c’è una funzione che vi faccia notare in un mercato affollato. C’è un discorso da dire a chi ha già WPML e un negozio: import che non cancella, WooCommerce nel piano da 0 €, 30 € fissi e la chiave resta sua.

Il prezzo non basta e non è nemmeno coerente nei vostri file. Senza quell’import onesto, e senza un pannello che non genera ticket, 30 € compra solo una coda di supporto.

Il video non rende speciale mee-lang. È un secondo prodotto, con più ricerche e zero diritto di stare sulla stessa riga al lancio.