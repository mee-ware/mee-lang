# Verdetto di minimax (minimax/minimax-m3)

gettoni in entrata: 17900 | in uscita: 8820 | secondi: 35 | tentativo: 1

---

# Consulenza dura su mee-lang — risposta

## 1. Valutazione per funzione (leva di lancio)

### a) Import da 5 plugin (WPML, Polylang, TranslatePress, WPGlobus, qTranslate)
**Voto: 9/10**
- **Concorrenti:** WPML non importa da nessuno (è il leader, non ne ha bisogno). Polylang ha un bridge per WPML, ma non per gli altri 4 — non lo so con certezza per TranslatePress/WPGlobus/qTranslate. TranslatePress non importa da altri plugin. Weglot è cloud, niente import.
- **Perché:** è la funzione che ammazza la scusa "rifare tutto a mano". È citata come gancio commerciale in `PIANO.md:14-23` e in `DOLORI-DEGLI-UTENTI.md:57`. Chi ha già un sito multilingue non deve ricominciare: questo è il motivo per cui qualcuno si muove oggi, non domani.

### b) WooCommerce incluso in ogni piano
**Voto: 8/10**
- **Concorrenti:** WPML vende WooCommerce Multilingual & Currency a parte (plugin separato dello stesso team, prezzo a parte rispetto ai 99€ del CMS — `PIANO.md:9-12` lo conferma). Polylang Pro include WooCommerce, ma Pro costa 99€/anno (`PIANO.md:99`). Weglot lo include ma da ~204€/anno (`PIANO.md:100`). TranslatePress lo include dal piano Business in su.
- **Perché:** il TCO a 30€/anno con WooCommerce dentro è imbattibile. È il colpo a WPML dichiarato in `PIANO.md:138-144`. Reale, misurabile, facile da spiegare.

### c) Chiave API del cliente / qualunque fornitore (BYOK provider-agnostic)
**Voto: 8/10**
- **Concorrenti:** WPML usa il suo motore (paghi a parole loro). TranslatePress usa Google/DeepL ma con la chiave loro (tu paghi loro). Weglot è cloud proprietario, niente BYOK. Polylang free non ha traduzione automatica.
- **Perché:** BYOK + provider-agnostic è raro nel mondo WP. Il cliente non è vincolato (`PIANO.md:91-94`). È un argomento di privacy (rilevante in EU) e di lock-in. **Deduzione:** per utenti non tecnici è anche una frizione (devono procurarsi la chiave), ma il posizionamento è chiaro.

### d) Memoria traduzioni + testo a mano intoccabile
**Voto: 6/10**
- **Concorrenti:** WPML ha Translation Memory consolidata. TranslatePress ha memoria. Polylang free non ha TM. La parte "testo a mano intoccabile" è una promessa di prodotto, non una funzione unica — non lo so se qualcuno la garantisce esplicitamente come fa `readme.txt:38-39`.
- **Perché:** la TM è table stakes tra i plugin seri. Il "non si tocca più" è una garanzia importante ma va dimostrata con prove, non con parole. Da sola non differenzia.

### e) Lingua sospetta (rilevatore blocchi rimasti in italiano)
**Voto: 7/10**
- **Concorrenti:** non lo so se qualcuno lo fa esplicitamente. WPML ha indicatori di "translation completeness" ma è una metrica di copertura, non un rilevatore di blocchi rimasti nella lingua originale. Polylang/TranslatePress/Weglot: non lo so.
- **Perché:** risponde al dolore #1 di `DOLORI-DEGLI-UTENTI.md:8-17` ("un aggiornamento rompe le traduzioni"). È una funzione onesta: dice "questo pezzo è rimasto in italiano" invece di mentire. Differenziante, ma tecnicamente non difficile da spiegare in una frase.

### f) Contesto visivo (immagine mandata al traduttore)
**Voto: 4/10**
- **Concorrenti:** non lo so. I plugin WPML/Polylang/TranslatePress/Weglot mandano solo testo. Strumenti LLM esterni lo fanno, ma non come funzione integrata in un plugin WP.
- **Perché:** è innovativo ma poco visibile al cliente nella vetrina. È un "nice to have" tecnico, non un argomento di vendita. Rischia di essere una funzione che il cliente non capisce e non sa chiedere. **Nota:** `AUDIT-E-PIANO-2026-10-23.md:12` lo dichiara funzionante, ma nei documenti non c'è una spiegazione dettagliata di cosa faccia — deduco che mandi l'immagine allegata al blocco all'LLM per contesto.

### g) SEO multilingua (hreflang + JSON-LD)
**Voto: 4/10**
- **Concorrenti:** tutti e 4 i concorrenti fanno hreflang (WPML, Polylang, TranslatePress a pagamento, Weglot). Il JSON-LD è meno comune ma non è un argomento di vendita.
- **Perché:** è table stakes. Farlo bene è obbligatorio, non sufficiente. Non è un differenziatore, è il prezzo di ingresso.

### h) Prezzo 0/30/60
**Voto: 6/10**
- **Concorrenti:** Polylang free esiste (lingue illimitate ma senza WooCommerce e senza traduzione automatica — `PIANO.md:99`). WPML parte da ~39$/anno. Weglot da ~204€/anno. TranslatePress ha free limitato.
- **Perché:** la struttura (gratis/30/60 con WooCommerce sempre incluso) è aggressiva, ma il "gratis fino a 2 lingue" è **meno generoso** di Polylang free per chi ha molte lingue. Il vero vantaggio è il bundle WooCommerce, non il numero. Da solo non basta, ma rinforza tutto il resto. **Deduzione:** il rischio è che Polylang free resti la scelta per chi ha solo contenuti e molte lingue.

### i) Doppiaggio video L1 (voce sostituita)
**Voto: 2/10 come leva di lancio per mee-lang**
- **Concorrenti:** Rask.ai, HeyGen, ElevenLabs, Dubverse, Voiceflow. Non è un plugin WP, è un servizio cloud.
- **Perché:** è un mercato diverso. Il cliente che cerca "multilingua per WordPress" non cerca "doppiaggio video". Il codice esiste (`dub.py` in `mee-dub/PIANO.md:18-27`) ma il flusso commerciale non è pronto (`FLUSSO-ORDINE.md` è solo design, non committato — `AUDIT-E-PIANO-2026-10-23.md:16`).

### j) Lip-sync L2 (bocca allineata)
**Voto: 1/10**
- **Concorrenti:** HeyGen, Synthesia, D-ID, Hedra. Zero codice in casa (`AUDIT-E-PIANO-2026-10-23.md:9`: "zero codice in casa").
- **Perché:** non esiste, è solo un'idea. Prometterlo senza averlo è un rischio reputazionale. Va venduto solo dopo averlo provato su 30 secondi (`AUDIT-E-PIANO-2026-10-23.md:44`).

---

## 2. Le 2-3 funzioni da mettere in prima riga della vetrina

**1) Import da 5 plugin** — frase di vendita:
> «Importiamo le tue traduzioni WPML, Polylang, TranslatePress, WPGlobus e qTranslate. La fonte non si cancella, le pagine restano tue.»

**2) WooCommerce incluso a 30€/anno** — frase di vendita:
> «WPML 99€ + webshop a parte. mee-lang 30€, negozio compreso, traduzioni tue per sempre.»

**3) BYOK provider-agnostic + zero server nostro** — frase di vendita:
> «La chiave è tua, il fornitore lo scegli tu. Groq, OpenRouter, DeepL, Ollama, o solo a mano. Nessun server nostro in mezzo.»

Queste tre coprono i tre dolori reali: costo totale (WPML+WC), lock-in (Weglot/TranslatePress), paura di ricominciare (chi ha già un sito multilingue).

---

## 3. Il doppiaggio video: dove va?

**Servizio a parte (mee-dub), NON dentro mee-lang e NON come add-on.**

Motivi:
- **Mercati diversi:** chi cerca "multilingua WordPress" non cerca "doppiaggio video". L'intenzione d'acquisto è diversa.
- **Pricing diverso:** €/anno per plugin vs €/minuto per video (`PIANO-VENDITA.md:11-15`). Non si possono mischiare.
- **Ciclo di vendita diverso:** self-service plugin vs preventivo 24h (`PAGINA-VIDEO-TRANSLATION.md:27`).
- **Posizionamento:** mischiarli diluisce il messaggio principale di mee-lang. Il cliente WP vuole una cosa sola fatta bene.
- **Aiuta o distrae il lancio?** **Distrae.** Il audit dice che "video translation" ha 14.800 ricerche/mese in USA (`MISURE-UBERSUGGEST.md:29`), ma sono ricerche di un'intenzione d'acquisto diversa. Portare traffico video a mee-lang confonde Google sulla relevance del plugin.
- **Quando lanciare mee-dub?** Dopo che mee-lang è stabile su wordpress.org e ha i primi 100 clienti paganti. Allora ha senso aprire una seconda linea di prodotto.

---

## 4. I 3 rischi più grossi

**1) Qualità del codice al lancio**
- 2 prove rosse su 21, file `>>>>>>> REPLACE` nell'indice, 2 commit locali non spinti (`AUDIT-E-PIANO-2026-10-23.md:4-6`).
- Se si lancia con questi problemi, il primo aggiornamento rompe qualcosa e si prende una valanga di recensioni negative su wordpress.org.
- Il dolore #1 degli utenti è proprio "un aggiornamento rompe le traduzioni" (`DOLORI-DEGLI-UTENTI.md:8-17`). Sarebbe ironico morire per la stessa cosa per cui si critica WPML.

**2) Il prezzo 30€/anno regge solo se il supporto è zero**
- `PIANO.md:105-107` lo dice esplicitamente: "il conto regge solo se il plugin è così facile che nessuno scrive al supporto".
- Se Elementor o WooCommerce danno problemi (e li daranno — `DOLORI-DEGLI-UTENTI.md:19-23` lo conferma), il margine sparisce in 10 ticket.
- Serve un pannello davvero autoesplicativo + documentazione video + FAQ prima del lancio. Non è un nice-to-have, è la sopravvivenza economica.

**3) WordPress.org: revisione 1-4 settimane + zona grigia GPL/commerciale**
- `AUDIT-E-PIANO-2026-10-23.md:29`: la revisione può durare 1-4 settimane e può rifiutare.
- Il plugin è GPL (`readme.txt:8`) ma ha funzioni a pagamento (WooCommerce, import). wordpress.org ospita plugin che richiedono pagamento per funzionare solo se c'è una versione free genuinamente utile. Il piano gratis c'è (`PIANO.md:97`), ma se le funzioni chiave (WooCommerce, import) sono solo a pagamento, è un problema.
- **Deduzione:** il rischio è che wordpress.org rifiuti il plugin o che lo accetti ma con funzioni castrate, costringendo a distribuire il plugin completo solo fuori da wordpress.org (sito proprio, mee-table.com). Questo taglia il canale di acquisizione principale.

---

## 5. Verdetto in 3 righe

mee-lang ha 3 leve di lancio reali (import da 5 plugin, WooCommerce incluso, BYOK provider-agnostic) che nessun concorrente offre insieme — non è il prezzo a fare la differenza, è la combinazione. Il rischio più grosso non è una funzione mancante, è la qualità del codice al lancio + la sostenibilità economica del piano 30€ se il supporto non è zero. Il doppiaggio video va tenuto fuori: è un altro prodotto, un altro mercato, un'altra unità economica — mischiarli oggi uccide entrambi.