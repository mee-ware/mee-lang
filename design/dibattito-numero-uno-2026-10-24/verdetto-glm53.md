# Verdetto di glm53 (z-ai/glm-5.3)

gettoni in entrata: 8966 | in uscita: 1452 | secondi: 15 | tentativo: 1

---

## 1. Verdetto secco

**No, oggi non bastano.** Il vostro elenco è un buon WPML-lite a metà prezzo, non un numero uno. Manca esattamente ciò per cui la gente paga WPML: menu, stringhe tema/plugin, Elementor, termini importati (lo ammettete voi stessi in PIANO.md righe 45-49). L'import "si adotta, non si ricrea" è l'unica vera arma competitiva, ma senza termini e menu l'import è incompleto: chi migra da WPML si ritrova categorie in italiano e menu monolingua, cioè un sito rotto. Il prezzo da 50 € è sostenibile solo se il plugin è completo, altrimenti il risparmio lo pagate in supporto — lo avete scritto voi a riga 107-109.

## 2. Funzioni MINIME del numero uno

| Funzione | mee-lang |
|---|---|
| Copie collegate + hreflang + x-default | ✅ |
| URL per lingua (/de/pagina) | ✅ |
| Traduzione automatica + a mano + memoria | ✅ |
| Testo a mano mai sovrascritto | ✅ |
| WooCommerce (prodotti, varianti, termini, pagine) | ✅ |
| **Voci di menu** | ❌ |
| **Stringhe tema e plugin (filtro gettext front-end)** | ❌ — PIANO.md:48 lo dice |
| **Elementor / page builder** | ❌ — e DOLORI-DEGLI-UTENTI.md:22 dice che "vale più di dieci funzioni nuove" |
| **Termini/categorie importati** | ❌ — PIANO.md:45-47 |
| **Email WooCommerce** | ❌ (dubbio, non lo so) |
| **Licenza + distribuzione (wordpress.org o store proprio)** | ❌ — non siete nemmeno sul mercato |
| Selettore lingue | ✅ |
| Import WPML/Polylang | ✅ (ma parziale: niente termini) |

Nessuno cambia plugin se il menu resta in una lingua sola. È il primo test che fa chi valuta.

## 3. Cinque idee veramente nuove

1. **Motore "lingua sospetta"** (blocco rimasto nella lingua di partenza, avviso esplicito). Non lo so se qualcuno lo fa. Già costruito. Difficoltà: 0 giorni. Peso: alto — è l'unico plugin che ammette cosa NON è tradotto, e i vostri stessi documenti (DOLORI, punto 2) dicono che gli aggiornamenti che cancellano traduzioni sono il dolore n. 1.
2. **Contesto visivo con le foto della pagina durante la traduzione.** Non lo so se TranslatePress lo fa in questo modo (TranslatePress ha editing front-end, quindi il rischio di non essere primi è reale). Difficoltà: 10-15 giorni. Peso: medio-alto, è il demo che si mostra in 30 secondi.
3. **Import che adotta senza cancellare, idempotente e annullabile, con prova a vuoto** ("ti importerei 84 gruppi..."). WPML non importa da nessuno. Difficoltà: già fatto per post/stringhe; 5-10 giorni per aggiungere i termini. Peso: altissimo — è la frase di vendita "importiamo e ti facciamo spendere un quarto".
4. **Chiave API del cliente, nessun server nostro, nessun credito.** Weglot/TranslatePress vendono parole a pacchetto; voi prezzo fisso e chiave del cliente. Non è nuovo tecnicamente ma come posizionamento commerciale sì. Difficoltà: 0. Peso: alto per chi è stato scottato dai crediti.
5. **Memoria traduzioni portabile e ricostruibile** (cache dbDelta, se sparisce si ricostruisce, disinstalli e le pagine restano). Non lo so se altri lo garantiscono così esplicitamente. Difficoltà: 0. Peso: medio, ma è la risposta alla paura n. 1 degli utenti.

Onestamente: le idee 4 e 5 sono già fatte. L'innovazione vera è 1 e 3. Il resto è parità di features.

## 4. Ordine dei lavori (60 giorni)

1. **Settimana 1-2: termini/categorie nell'import + traduzione menu.** Senza questi l'import è una mezza promessa e il sito migrato è visibilmente rotto.
2. **Settimana 2-4: Elementor.** Il vostro stesso documento dei dolori lo mette sopra ogni altra cosa. Un solo builder, fatto bene, con video prova su tema vero.
3. **Settimana 4-6: licenza + pubblicazione.** Oggi non esistete: niente wordpress.org, niente store, niente pagina prezzi. Un plugin non distribuito non compete con nessuno.
4. **Settimana 6-8: gettext front-end per stringhe tema/plugin** (almeno le 200 stringhe più comuni) + email WooCommerce.
5. In parallelo: il demo video di 60 secondi — import da WPML, bottone, pagina tedesca, hreflang verificati. È quello che vi fa notare, non la tabella comparativa.

## 5. Il rischio che ci uccide

**Il supporto a 50 €/anno.** WPML a 99 € ha margini per reggere un supporto pesante; voi no, e lo avete scritto voi (PIANO.md:107-109). Ma un plugin multilingue genera supporto per definizione: temi, builder, cache, CDN, permalink. Se mee-lang non è quasi perfetto su Elementor e WooCommerce dal primo giorno, il piano da 50 € diventa una perdita per cliente, e la reputazione su wordpress.org (dove le recensioni a 1 stella per "mi ha rotto il sito" sono permanenti) vi seppellisce prima del secondo anno. Il secondo rischio, collegato: la licenza non esiste ancora — siete un prodotto senza canale di vendita, e ogni settimana di ritardo è mercato che WPML e Polylang continuano a chiudersi alle spalle.