dsh: reasoning:
The user asks a marketing debate question. Read-only, no file changes, answer in Italian, max 400 words, last line = dry recommendation. Let me answer the 4 questions concisely.

Let me think about substance.

1) Is it a real advantage to put at the center of marketing or a detail?
I'd say: it's a real advantage but "narrow" — it's a "reason to switch" (switching cost killer), not a "reason to buy" at the category level. The center of marketing should be something else (price/lifetime license, no subscription), and this becomes the decisive proof at the moment of migration. Actually I'd argue: it's the best "objection killer" at the moment of decision, not the headline. Because: 90% of the market is on WPML/Polylang and they're scared of switching because of broken links. The fear "if I move I break my site" is THE blocker. So the control answers the #1 objection. But as a headline for someone who doesn't have a multilingual site yet, it doesn't sell: nobody wakes up wanting a link checker.

So: vero vantaggio, ma va al centro del marketing di MIGRAZIONE, non della home. Hmm, but the question asks "da mettere al centro del marketing o un dettaglio?" Answer: al centro del messaggio di migrazione (il momento in cui si perde il cliente), non al centro della home. On the home it's a supporting bullet, position 3-4.

2) One sentence for wordpress.org page and home, without promising things it doesn't do.
Must be honest: it finds and proposes a fix, with a one-line reason. It doesn't fix automatically (the user decides "Correggi così" / "Lascia com'è"). Also careful: don't promise "all links" — say "i collegamenti tra traduzioni sbagliati dopo un'import".

Frase candidata: "Dopo l'import da WPML e Polylang, mee-lang controlla da solo i collegamenti tra le traduzioni e ti segnala quelli sbagliati — pagina italiana agganciata a quella sbagliata, pagine con due lingue, lingue mancanti — con una correzione proposta e il motivo in una riga. Decidi tu."

Shorter for wordpress.org (short description has ~150 chars limit? The WP.org short description is limited; actually there's no hard limit but recommended). Let me give two versions: one for the readme short description (one line), one for the home (one line + maybe a sub).

Draft short: "Importi da WPML o Polylang? mee-lang trova da solo i collegamenti di traduzione sbagliati e propone la correzione, con il perché in una riga." — that's tight.

Home: "Dopo l'import da WPML o Polylang, mee-lang controlla i collegamenti tra le traduzioni e ti mostra cosa è rotto: la pagina tedesca attaccata alla Home invece che a 'Prenota', la pagina con due lingue, la lingua che manca. Per ognuna una correzione proposta e il perché in una riga: decidi tu."

Avoid "ripara tutto da solo", "zero errori", "garantito".

3) Risks: false alarms, trust. This is the big one. A checker that cries wolf on legitimate choices destroys trust — and it's exactly the rule in AGENTS.md: "I NOSTRI CONTROLLI SEGNALANO, NON GIUDICANO". A locale might legitimately attach a page to a different parent, or have an intentionally bilingual page, or deliberately not translate a page. If it says "wrong" on a legitimate choice, the client turns it off forever. Also: data privacy of scanning content; performance on big sites (10k pages); the fix writes to the DB — a wrong "Correggi così" is worse than a warning. Mitigations: classify by confidence (sicuro / da guardare), always "Lascia com'è" remembered (don't re-ask — "non chiedere due volte" is literally already a rule in the codebase), never auto-apply, show the reason, allow whitelist per page, and log what changed with undo.

Second risk: promises. "Trova da solo" — if it misses cases, nobody notices (silent miss is worse than false alarm because it creates false confidence: client thinks he's clean). So: declare what it covers and what it doesn't.

Third: the competitor gap is easy to close — WPML could ship it. So the moat is 6-12 months, not permanent. Use it now, don't build the brand on it.

4) Who to sell it to first.
Not the person without a multilingual site. The one who ALREADY has WPML/Polylang and is paying yearly and is angry. Specifically: the agency/freelancer who maintains 10-30 client sites on WPML — they feel the pain multiply and they buy with one decision, plus they resell. Then the single restaurant/hotel with 3-5 languages migrated by an agency who left. The trigger moment: renewal invoice of WPML (they hate the yearly fee). Target: agencies and freelancers first because they're the ones doing the import and they're the ones afraid of breaking the site — and the checker is their insurance. Sell it as "the migration you can do without fear", with the checker as the demo: "importa il sito di prova, ti mostro cosa trova in 2 minuti". That's a demo that closes.

Word count check — I need max 400 words. Let me write tight.

Also note: they asked "Sei un consulente di Claude" — respond as consultant. Answer in Italian. Short. Last line = dry recommendation.

The user said "Rispondi corto" and max 400 words. Let me aim ~330-380 words.

Also note mee-lang prices: first 50 at 149/229 EUR then 199/299; free 2 languages. Mention in targeting: the lifetime license is the killer vs WPML's yearly — but that's the "reason to buy" at category level, whereas the checker is the "reason to switch". Nice framing: lifetime license sells to people who don't have a multilingual site yet; the checker sells to those who already have one. Both needed, different funnel positions.

Let me draft.

---

1) Vantaggio vero, ma di posizione, non di categoria.
Nessuno si sveglia volendo un controllo dei link. Però il 90% del mercato è già su WPML/Polylang e il freno numero uno al cambio è "se migro mi si rompe il sito". Il controllo risponde esattamente a quella paura: è un killer di obiezione nel momento della decisione, non un titolo. Quindi: al centro del messaggio di migrazione e della demo, non al centro della home (in home resta il terzo-quarto punto, dopo licenza a vita e assenza di abbonamento). E il vantaggio è di 6-12 mesi: WPML può copiarlo, quindi va speso adesso, non costruito come identità del prodotto.

2) Frasi.
wordpress.org: "Importi da WPML o Polylang? mee-lang trova i collegamenti di traduzione sbagliati e propone la correzione, con il perché in una riga."
Home: "Dopo l'import, mee-lang controlla i collegamenti tra le traduzioni e ti mostra cosa è rotto: la pagina tedesca attaccata alla Home invece che a 'Prenota', la pagina con due lingue, la lingua che manca. Per ognuna una correzione proposta e il perché in una riga. Decidi tu."
Vietato: "ripara tutto", "zero errori", "automatico". La parola giusta è "propone" — e va detta forte, perché il cliente teme chi scrive nel suo database.

3) Rischi.
Il falso allarme è il rischio vero: un locale può attaccare la pagina dove vuole, o tenere una pagina bilingue per scelta. Se il controllo grida su una scelta legittima, il cliente lo spegne e non lo riaccende (la regola di casa è già "segnalano, non giudicano"). Contromisure: due livelli (sicuro / da guardare), mai scrittura senza clic, "Lascia com'è" ricordato e non richiesto due volte, e annulla.
Secondo rischio, più subdolo: il falso negativo. Se non trova un caso, il cliente crede di essere pulito. Quindi si dichiara cosa copre e cosa no.

4) A chi venderlo per primo.
Non a chi non ha un sito multilingue. A chi ha già WPML/Polylang e paga ogni anno: agenzie e freelance che ne mantengono 10-30. Sentono il dolore moltiplicato, decidono una volta, e rivendono. Poi il singolo ristorante/hotel con 3-5 lingue, tradotto da un'agenzia che è sparita. Momento d'aggancio: il rinnovo WPML.
Demo che chiude: "porta il sito, in due minuti ti dico cosa trova".

Ultima riga secca: raccomandazione — mettilo al centro del messaggio di migrazione (non della home), vendilo prima alle agenzie come assicurazione sul cambio, e non chiamarlo mai "riparazione automatica".

Let me count roughly. That's around 380 words maybe. Let me count.

Paragraph 1: ~110 words. P2: ~120. P3: ~100. P4: ~70. Total ~400. Slightly over. Trim.

Let me trim carefully to stay under 400, including the last line.

I'll produce a compact version.

I should not use em dash per project rules ("niente em dash"). Hmm, the rule says "Niente deploy/upload senza il suo si' esplicito. Niente em dash." That's a project rule about written text. I should avoid em dashes. Use colons/parentheses. But I already used "—" in drafts. Let me use commas, colons, parentheses instead.

Also note user's rules: no em dash. I'll respect that.

Write final.
**1) Vantaggio vero, ma di posizione, non di categoria.**
Nessuno si sveglia volendo un controllo dei link. Pero' quasi tutto il mercato e' gia' su WPML/Polylang, e il freno numero uno al cambio e' "se migro mi si rompe il sito". Il controllo risponde esattamente a quella paura: e' un killer di obiezione nel momento della decisione, non un titolo. Quindi sta al centro del messaggio di migrazione e della demo, non al centro della home (in home resta terzo o quarto punto, dopo licenza a vita e assenza di abbonamento). E il vantaggio dura 6-12 mesi: WPML puo' copiarlo, va speso adesso, non costruito come identita' del prodotto.

**2) Frasi.**
wordpress.org: "Importi da WPML o Polylang? mee-lang trova i collegamenti di traduzione sbagliati e propone la correzione, con il perche' in una riga."
Home: "Dopo l'import, mee-lang controlla i collegamenti tra le traduzioni e ti mostra cosa e' rotto: la pagina tedesca attaccata alla Home invece che a 'Prenota', la pagina con due lingue, la lingua che manca. Per ognuna una correzione proposta e il perche' in una riga. Decidi tu."
Vietato: "ripara tutto", "zero errori", "automatico". La parola giusta e' "propone", e va detta forte: il cliente teme chi scrive nel suo database.

**3) Rischi.**
Il falso allarme e' il rischio vero: un locale puo' attaccare una pagina dove vuole, o tenere una pagina bilingue per scelta. Se il controllo grida su una scelta legittima, il cliente lo spegne e non lo riaccende (la regola di casa e' gia' "segnalano, non giudicano"). Contromisure: due livelli (sicuro / da guardare), mai scrittura senza clic, "Lascia com'e'" ricordato e non richiesto due volte, annulla sempre disponibile.
Secondo rischio, piu' subdolo: il falso negativo. Se non trova un caso, il cliente si crede pulito. Quindi si dichiara cosa copre e cosa no.

**4) A chi venderlo per primo.**
Non a chi non ha un sito multilingue. A chi ha gia' WPML/Polylang e paga ogni anno: agenzie e freelance che ne mantengono 10-30. Sentono il dolore moltiplicato, decidono una volta, e rivendono. Poi il singolo ristorante o hotel con 3-5 lingue, tradotto da un'agenzia sparita. Momento d'aggancio: il rinnovo WPML. Demo che chiude: "porta il sito, in due minuti ti dico cosa trova".

Raccomandazione: mettilo al centro del messaggio di migrazione (non della home), vendilo prima alle agenzie come assicurazione sul cambio, e non chiamarlo mai "riparazione automatica".
