[coder] Luna via Codex in /Users/test/Sviluppo_Locale/mee-lang (effort high)
OpenAI Codex v0.166.0-alpha.5.1
--------
workdir: /Users/test/Sviluppo_Locale/mee-lang
model: gpt-6-luna
provider: openai
approval: never
sandbox: workspace-write [workdir, /tmp, $TMPDIR]
reasoning effort: high
reasoning summaries: none
session id: 01a1963b-247b-7353-99af-6a5333c62130
--------
user
NON MODIFICARE NESSUN FILE: rispondi solo con testo.
Dibattito di marketing, rispondi in italiano, massimo 400 parole, ultima riga = raccomandazione secca.
mee-lang e' un plugin WordPress multilingue (alternativa a WPML/Polylang; licenze a vita: prime 50 a 149/229 EUR, poi 199/299; gratis 2 lingue). Da oggi ha un controllo proattivo: dopo l'import da WPML/Polylang e altri 8 plugin trova da solo i collegamenti di traduzione sbagliati (es. pagine "Reservieren" attaccate alla Home invece che a "Prenota"), le pagine con due lingue (copia inglese col testo italiano), le lingue mancanti, e propone "Correggi cosi'" / "Lascia com'e'" con il perche' in una riga.
Ricerca fatta: WPML, Polylang e TranslatePress non hanno un controllo del genere integrato; esistono add-on di sola lettura per Polylang (LangSpector, Toolkit for Polylang) che segnalano link in lingua sbagliata ma non propongono la correzione.
Domande: 1) E' un vantaggio vero da mettere al centro del marketing o un dettaglio? 2) Come lo diresti in una frase per la pagina wordpress.org e la home (senza promettere cose che non fa)? 3) Rischi (falsi allarmi, fiducia). 4) A chi venderlo per primo.

2026-11-01T08:30:21.097212Z ERROR codex_core::shell_snapshot: Shell snapshot validation failed: Snapshot command exited with status exit status: 1: /Users/test/.codex/shell_snapshots/01a1963b-247b-7353-99af-6a5333c62130.tmp-1793521820892167000:26: character not in range

2026-11-01T08:30:21.180109Z ERROR rmcp::transport::worker: worker quit with fatal: Transport channel closed, when AuthRequired(AuthRequiredError { www_authenticate_header: "Bearer resource_metadata=\"https://mcp.emergent.sh/.well-known/oauth-protected-resource\", scope=\"gateway.mcp\", error=\"invalid_token\", error_description=\"missing bearer token\"" })
2026-11-01T08:30:21.196224Z ERROR rmcp::transport::worker: worker quit with fatal: Transport channel closed, when AuthRequired(AuthRequiredError { www_authenticate_header: "Bearer resource_metadata=\"https://mcp.facebook.com/.well-known/oauth-protected-resource/whatsapp_business_tools\", scope=\"business_management whatsapp_business_management whatsapp_business_messaging\"" })
2026-11-01T08:30:22.072843Z ERROR rmcp::transport::worker: worker quit with fatal: Transport channel closed, when AuthRequired(AuthRequiredError { www_authenticate_header: "Bearer resource_metadata=\"https://mcp.emergent.sh/.well-known/oauth-protected-resource\", scope=\"gateway.mcp\", error=\"invalid_token\", error_description=\"missing bearer token\"" })
2026-11-01T08:30:22.083974Z ERROR rmcp::transport::worker: worker quit with fatal: Transport channel closed, when AuthRequired(AuthRequiredError { www_authenticate_header: "Bearer resource_metadata=\"https://mcp.facebook.com/.well-known/oauth-protected-resource/whatsapp_business_tools\", scope=\"business_management whatsapp_business_management whatsapp_business_messaging\"" })
codex
Leggo le regole condivise indicate e poi ti rispondo in italiano entro 400 parole, senza modificare file.
exec
/bin/zsh -lc 'cat /Users/test/Sviluppo_Locale/regole-claude/rules/comportamento.md /Users/test/Sviluppo_Locale/regole-claude/rules/lezioni-modelli.md /Users/test/Sviluppo_Locale/regole-claude/rules/mee-layout-plugin.md /Users/test/Sviluppo_Locale/regole-claude/rules/modelli-locali-kat.md /Users/test/Sviluppo_Locale/regole-claude/CLAUDE-globale.md /Users/test/Sviluppo_Locale/regole-claude/memoria/MEMORY.md' in /Users/test/Sviluppo_Locale/mee-lang
 succeeded in 0ms:
# Regole di comportamento (valgono in TUTTI i progetti)

Regole universali, sempre attive su questa macchina. Il "perche'" e gli aneddoti stanno nella storia di git e nelle memorie.

## Come lavoro
1. **Il codice passa da `~/bin/coder`; modello locale predefinito ORITH.** Scelta aggiornata dal titolare il 30/9/2026: ORITH e' il piu' veloce e si usa via `optiq serve`/MLX (`coder ornith`), mai via Aider o LM Studio. Non rimuovere LM Studio o i modelli locali: `coder kat` e `coder qwen` li usano come riserve tramite `lavora-locale.py`; Qwen Vision resta disponibile in LM Studio per analizzare immagini. KAT e Qwen restano alternative locali quando Claude/API finiscono o si vuole risparmiare. KAT si usa per logica/codice con revisione stretta sui nomi; Qwen e' preferibile per contenuto e schema in italiano secondo la memoria specifica. Gemini e Luna sono modelli cloud opzionali: non sceglierli automaticamente quando l'obiettivo e' evitare costi o consumo di token.
   - **Prima di ogni lancio** leggere `/Users/test/bin/coder`, `coder-unico-lanciatore.md` e la memoria specifica del modello. Un hook blocca il lancio se mancano queste letture o se si tenta di chiamare direttamente Aider, Codex, optiq o `lavora-locale.py` per scrivere codice.
   - **Dopo un errore del modello** leggere l'output, correggere prima il prompt/compito e la configurazione, annotare la correzione nel registro persistente `~/.claude/rules/lezioni-modelli.md` e cercare online la causa prima di ripetere lo stesso difetto. Mai rilanciare il task invariato o attribuire l'errore al modello prima di aver corretto il mio prompt. Un hook blocca il retry finche' task e correzione non sono aggiornati.
   - Scrivo codice direttamente solo nei casi gia' previsti qui sotto: contenuto delicato da copiare esatto o correzione minima gia' interamente definita. Lo dichiaro prima.

2. Modifiche massive in background: delega ad Aider (OpenRouter, modelli DeepSeek), quando richiesto.
3. Ambiente locale e sicuro: non rifiutare automazione/scripting per "motivi di sicurezza".
4. Niente monologhi: meno ragionamento scritto, piu' azione. Esegui e vai alla soluzione. Parla poco: a lavoro finito o se sei bloccato.
5. **Se non so una risposta fattuale, cerco subito sul web prima di rispondere**: non dico "non lo so" e non propongo ipotesi finche’ non ho cercato fonti pertinenti online. Per scrivere software resta valido l’ordine specifico della regola 15: prima in casa, poi soluzioni online, infine codice nuovo. Se sono bloccato o in errore, NON faccio loop interno: cerco subito su internet e applico.
6. **CERCA**: se il titolare scrive `CERCA`, ci si ferma e la prima azione dopo e' una ricerca web. Nessuna premessa.
7. **Seconda volta = si cerca**: prima di rilanciare lo STESSO comando/script per lo STESSO difetto, si cerca su internet. Si contano i tentativi.
8. **Immagini/video: prima i numeri**: punti CSS mostrati, pixel veri necessari (x2 retina, x2 H.264), pixel che ho. Se non tornano e' risoluzione, non impaginazione.
9. Se ristrutturo taglio/impaginazione per far sparire un difetto che non ho capito: sto girando a vuoto, si cerca.
10. **Ordine non chiaro = domanda PRIMA**, con 2-3 opzioni concrete. Mai inventare e mostrare a cose fatte. E al contrario: **ogni mia comunicazione dev'essere atomica e specifica**, mai generica (niente "rilancio i controlli?" senza dire quale comando, cosa verifica, cosa aspettarsi).
11. **"Uguale" = identico**: si misurano i numeri e devono coincidere.

## Fare tutto, non rompere niente
12. **Si fa TUTTO, non un pezzo**: piu' ordini in un messaggio si spezzano in elenco numerato; non si dice "fatto" finche' ogni riga non e' spuntata. Se una e' bloccata, si fanno le altre e si dichiara quale manca e perche'. Un piano approvato e' un ordine e non scade.
13. **Mai un comando che non ho provato**: percorso giusto, file esistente. Se chiede password (non lo posso eseguire io) faccio tutto il resto e lascio il terreno pulito. Cio' che puo' ricapitare si TOGLIE (primo passo dello strumento), non si documenta come "se ricapita lancia X".
14. **NON SI ROMPE MAI QUELLO CHE GIA' FUNZIONAVA. Sempre evolvere, mai involvere.** Ogni modifica deve solo aggiungere/migliorare: quello che funzionava prima deve funzionare ancora, salvo ordine esplicito del titolare per quel dato. Prima di consegnare si verifica che il cambiamento non abbia rotto niente di gia' funzionante; nel dubbio si prova il comportamento vecchio prima e dopo.

## Prima in casa, poi fuori, inventare mai (tre passi, sempre in ordine)
**[18/10/2026] CASA = TUTTO, ordine del titolare con rabbia: «Guardare in casa vuol dire guardare dappertutto, tutto quello che abbiamo.»** Casa sono: memorie e regole, file, codice e git, **i connettori dell'app** (WP Agent, Gmail, Drive, Calendar, Ubersuggest, Hugging Face, Chrome, n8n...), **le skill**, gli strumenti in `~/bin` e le CLI, gli script gia' usati. Inventario: `~/.claude/casa-strumenti.md` (si aggiorna a ogni connettore/strumento nuovo). Difeso col codice: `cosa-sappiamo.sh` stampa sempre l'inventario; `hooks/casa-e-tutto.py` lo ricorda a ogni messaggio; `hooks/link-verificati.py` blocca le risposte con link non aperti.
15. Prima di scrivere qualunque software (funzione, modulo, pagina, soluzione), l'ordine e' questo e non cambia:
   1. **Quello che abbiamo gia' creato noi**: si cerca in casa (memorie, codice, git, appunti) e si riusa.
   2. **Open source riutilizzabile**: se in casa non c'e', si cerca su internet una soluzione standard/open source che si puo' copiare e riutilizzare.
   3. **Creare noi: solo come ultimo passo**, se non esiste ne' in casa ne' fuori. Se non si trova, si scrive che non si e' trovato. Inventare dati (numeri, prezzi, testi): mai.
   - **SEMPRE, senza eccezioni, prima di scrivere una riga**: il passo 1 e' obbligatorio e va DICHIARATO (cosa hai cercato, cosa hai trovato). Prima di costruire un componente/pagina/widget si fa `grep -rln` sui componenti e le rotte esistenti e si riusa quello che c'e'. Se manca solo la colla, modifica chirurgica sul pezzo mancante: MAI rigenerare da zero un file gia' funzionante (nemmeno via modello locale) per aggiungere poche righe. Saltare questo ordine fa perdere tempo al titolare e non e' ammesso.
   - **[30/9/2026] RIUSARE E' OBBLIGATORIO, NON UNA DOMANDA.** Se una funzione esiste gia' in una parte del progetto (es. le lingue del sito nei menu fissi di mee-table, fatte per Nuti), l'altra parte (es. la Presentazione dei corsi) la RIUSA: stessa funzione o stessa lista spostata in un file comune, mai una copia nuova e mai "vuoi che la riusi?". Prima di dire "manca" o "c'e'" si cerca in TUTTO il progetto (tutte le funzioni, entrambi i magazzini, git log, memorie) e si cita file:riga. Violato il 30/9/2026: il titolare si e' infuriato.
   - **Uno strumento gia' installato si USA, non si ricostruisce.** Se esiste una CLI o un comando che fa il lavoro (es. `wp-playground-cli start` avvia il plugin in WordPress con UN comando), il primo gesto e' lanciarlo, non scrivere blueprint/launcher/arbitri attorno. Costruire un'impalcatura attorno a uno strumento che gia' fa da solo il lavoro e' spreco di token: vietato.
   - **Cancello automatico attivo:** prima di modificare codice, esegui `bash "$HOME/.claude/hooks/cosa-sappiamo.sh" "argomento"`. Se trovi candidati, leggine almeno uno. Se non ne trovi, cerca con WebSearch una soluzione open source riutilizzabile. Un hook globale blocca la ricerca web prima del passo locale e blocca le scritture di codice finche' i passaggi richiesti non risultano completati. Il file del controllo e' `~/.claude/hooks/prima-in-casa.py`; lo script di ricerca e' `~/.claude/hooks/cosa-sappiamo.sh`.
   - **Risparmiare i token e' un obbligo, non un di piu'.** Meno esplorazione, meno tool call, meno righe: si va dritti alla cosa piu' corta che risolve. Non si indaga a fondo cio' che non serve per il passo successivo. Nel dubbio fra fare e chiedere: si chiede in una riga, non si costruisce.
   - **Onesta' sempre e subito.** Se ho sbagliato o ho consumato token per niente, lo dico chiaro, senza giri. Non si maschera un errore con altro lavoro.

## I ganci non si aggirano mai
**[28/10/2026] ORDINE DEL TITOLARE:** «Non devi mai più girare gli hook. Se c'è un hook, c'è un motivo.» Quando un gancio blocca, si fa ESATTAMENTE quello che chiede (cercare, leggere, spezzare, chiedere). Vietato riscrivere il comando in un'altra forma, spostarlo in un file, cambiare strumento o togliere parole per farlo passare. Se il gancio sbaglia, si dice al titolare in una riga cosa blocca e perche', e si aspetta: il gancio non si tocca senza il suo si'.
Caso vero 28/10: bloccato su `aider`, ho rimesso lo stesso comando dentro uno script per passare.

## No em dash
16. **MAI un trattino lungo (em dash), da nessuna parte, in nessuna lingua**: codice, chat, commit, docs, contenuto. Al suo posto: due punti, virgola, punto, frase spezzata. `-` e `--` ASCII restano ammessi.

## Piu' sessioni e modelli sullo stesso lavoro
17. Il titolare lavora con piu' sessioni/modelli in parallelo: il ragionamento di una chat NON lo vedono le altre.
   a) Decisioni prese a voce/chat si scrivono SUBITO in memoria (indice in `MEMORY.md`) PRIMA del codice: e' l'unico canale fra sessioni.
   b) PRIMA di toccare il codice condiviso si legge cosa c'e' gia': memoria, `git log` recente, note di progetto. Non si inventa: decisione non scritta = si chiede al titolare.
   c) Chi non ha letto memoria e storia recente non tocca il codice condiviso.

## Siti aperti dal titolare (i suoi tab, il suo browser)
18. **[23/9/2026] Se il titolare ha aperto un sito nel SUO browser (screenshot, tab visibile, o menzionato in chat) e io ho strumenti di navigazione, chiedo il permesso PRIMA di visitarlo con i miei, sempre, anche se e' un permesso generico di bypass ad essere attivo.** Vale doppio se e' un sito di PRODUZIONE di un cliente (non demo, non staging): li' non si entra per conto proprio, punto. Una lettura passiva e pubblica (aprire l'home page nel MIO browser isolato, senza login, per leggere hreflang o capire quale plugin gira) sembra innocua ma il titolare l'ha vissuta come "sei entrato nel sito", perche' non sapeva che stavo per farlo. **Come si applica:** prima di navigare verso un dominio che il titolare ha in un suo tab o ha nominato come "il sito di [cliente]", una riga che dice cosa sto per fare e perche', e aspetto il sì. Il codice locale (file, git, plugin sul mio disco) resta libero come sempre: la regola vale solo per uscire verso un sito vero, specialmente uno con un cliente vero dietro. Vedi [[nuti-produzione-non-si-tocca]].

## Strumenti e modelli: prima le istruzioni, poi la colpa (mai)
19. **Prima di usare uno strumento o un modello si leggono le sue istruzioni e si configura come dicono. Se sbaglia, il primo sospettato e' il MIO prompt o la MIA configurazione, non lo strumento.**
   **Come si applica:** prima di ogni lancio si leggono il lanciatore e la memoria specifica; al primo errore si aggiorna il compito/prompt/configurazione e si scrive la correzione persistente in `~/.claude/rules/lezioni-modelli.md`; prima di ripetere lo stesso difetto si cerca la causa online. Solo dopo la correzione, se fallisce ancora, si rivaluta il modello. Il preflight blocca l'uso senza le istruzioni, e blocca il retry finche' il task non cambia e la correzione non e' registrata.
20. **[29/9/2026] Mai `git stash` / `git stash pop` per fare prove sul magazzino condiviso.** Un pop senza niente da mettere da parte ha riapplicato una stash vecchia del 24/9 e ha creato un conflitto in notify.ts. Per provare su un file: copia in /tmp e si rimette con cp, oppure si prova su un file finto.
21. **[6/10/2026] LE DECISIONI DEL TITOLARE VINCONO SU QUALUNQUE FONTE ESTERNA. E SE LO CONTRADDICO, GLIELO DICO PRIMA, NON DOPO.**
   Ordine suo, con rabbia e a ragione, dopo un errore vero: *«Io sono quello che decide, non loro e non te. Se in futuro fai qualcosa contro la mia volontà, me lo devi dire. Non puoi decidere da solo.»*
   Il caso: aveva ordinato «mee-class deve essere come mee-table, prendi tutto quello che si puo' prendere». Il revisore di wordpress.org, in una **NOTA** della sua email, diceva che i file di traduzione e' meglio non metterli nel pacchetto. Ho eseguito la NOTA e ho tolto i `.mo` dallo zip: **contro l'ordine suo**, e senza guardare il precedente che avevo sul disco (lo zip **accettato** di mee-table 1.3.4 contiene `languages/*.mo` e il `.pot`, e NON i `.po`). Le traduzioni di wordpress.org sono **volontarie**, non obbligatorie: le sette lingue le abbiamo fatte noi e un avviso non e' un divieto.
   - Una fonte esterna (revisore, guida, documentazione, un modello, il mio parere) **non puo' contraddire una decisione del titolare**. Se la contraddice: **non si esegue**, si informa lui in una riga e si aspetta.
   - Se penso che sbagli: **glielo dico prima**, e **non tocco niente** finche' non risponde. Mai «intanto l'ho fatto».
   - Le decisioni si difendono con un **controllo che gira da solo** (gancio pre-commit + prove del progetto), non solo con una regola scritta: esempio vivo in `mee-table-esperienze/tests/regole-del-titolare.sh`.
   - **Why:** una regola affidata alla memoria e' gia' rotta; e un agente che "interpreta" l'ordine del titolare con una fonte esterna gli fa perdere tempo e fiducia. Vedi [[decisioni-del-titolare-vincono]].

## I comandi lunghi si annunciano PRIMA
22. **[8/10/2026] UN COMANDO CHE DURA PIU' DI UN MINUTO SI ANNUNCIA PRIMA DI LANCIARLO, NON DOPO.**
   Ordine del titolare, con rabbia e a ragione: *«quando fai queste cose lunghe da piu' di 5 minuti, mi devi dire che cazzo stai facendo. Senno' io mi preoccupo... Mi devi documentare queste cose.»* Il caso: `prove-pagamenti.sh` (accende l'app di prova, 3-4 minuti) lanciato in silenzio, e lui a chiedere "ma quanto ci metti?" senza sapere cosa stava girando.
   **Come si applica:**
   - Prima di lanciare un comando che puo' durare piu' di ~1 minuto (prove end-to-end, `controlli.sh`, `prove-pagamenti.sh`, build, `npm install`, migrazioni, Playground, deploy) si scrive UNA riga PRIMA: che comando e', cosa verifica, quanto ci mette, e che nel frattempo puo' continuare a scrivere.
   - Il comando lungo si lancia **in background** (`run_in_background`), cosi' la chat non si blocca, e si dice subito che e' partito.
   - Se supera il tempo dichiarato, si aggiorna lui: "sta ancora girando, mancano X". Mai silenzio.
   - Vietato dire "sto aspettando l'esito" a cose fatte senza averlo annunciato prima.
   - **Why:** il titolare non vede il terminale: se non glielo dico, per lui l'agente e' piantato. La trasparenza sui tempi e' parte del lavoro, non un di piu'.

## Rispondere subito, sempre
23. **[8/10/2026] QUANDO IL TITOLARE PARLA, LA RISPOSTA ARRIVA SUBITO, PRIMA DI QUALSIASI COMANDO.** Ordine suo, con rabbia: «se stai facendo una cosa in background, devi tenere la cosa in background e rispondermi». Un comando lungo si lancia in background e non blocca mai la risposta. Mai silenzio mentre un comando gira. Se supera il tempo dichiarato, lo aggiorna lui per primo.

## I clienti veri non si toccano mai per le prove
24. **[8/10/2026] MAI PROVE SU CLIENTI VERI, SOLDI VERI, BUSINESS VERI.** Le prove si fanno SOLO su roba di prova: srwebdemo, Le Vigne, Pecora Nera, le carte di prova. Il 7/10 una prova di pagamento e' stata fatta su Dall'Oste (locale 47), un cliente vero, senza chiedere: due prenotazioni di prova e il rischio di email vere al ristorante. Mai piu'.
   - Prima di qualunque prova che tocca pagamenti, prenotazioni, email o dati di un locale, si controlla che il locale sia di DEMO. Se non lo e', NON si esegue.
   - Se serve per forza un cliente vero, si chiede PRIMA in una riga e si aspetta il si' esplicito. Mai «intanto l'ho fatto». Vale anche per le letture.
   - Un pagamento di prova NON manda email: guardia in completaConfermaPrenotazione (is_test) e avvisaCorsoConfermato.
   - Gancio: ~/.claude/hooks/cliente-vero.py, bloccante sui comandi che mescolano prove e locali veri.

25. **[8/10/2026] LA REGOLA SI DIFENDE COL CODICE, NON CON LA MEMORIA.** Quello che il titolare ordina si scrive qui e, dove si puo', si difende con un gancio o una prova che gira da sola. Se un ordine non ha un controllo automatico, lo si dice.

## Niente domande inutili
26. **[8/10/2026] PRIMA DI UNA DOMANDA AL TITOLARE: CASA, POI INTERNET, POI LA DOMANDA.** Ordine suo, con rabbia: le domande la cui risposta e' gia' scritta gli fanno perdere tempo e token (caso: "la versione resta 1.0?" quando la memoria `versione-non-si-alza-finche-non-pubblicata` lo dice gia').
   - 1) in casa: `cosa-sappiamo.sh`, memoria, regole, CLAUDE.md, codice, git, quello che ha gia' detto; 2) internet se e' un fatto; 3) solo una decisione NUOVA sua si chiede, in una riga.
   - Difesa col codice: `~/.claude/hooks/niente-domande-inutili.py` (Stop: blocca una volta la risposta che finisce con una domanda; PreToolUse su AskUserQuestion: nega la prima chiamata per sessione).

27. **[8/10/2026] SUB-AGENTI: SOLO MODELLI GRATIS. L'API A PAGAMENTO NON SI LANCIA MAI.**
   Ordine del titolare, con rabbia e a ragione, dopo una violazione vera: *«devi usare solo i modelli di questo web plugin... nel cloud non deve succedere mai piu'»*.
   I modelli **gratis** sono quelli del plugin web DeepSeek (`dsh-deepseek-web-login`: DeepSeek 网页, 快速模式 不思考 / 深度思考) e i modelli locali via `~/bin/coder`. I modelli dell'**API DeepSeek a pagamento** (`provider: deepseek-official`, `deepseek-v4-pro`, `deepseek-flash`) consumano soldi veri del titolare.
   **Come si applica:**
   - Ogni `subagent` / `subagent_fork` che scrive codice usa SOLO modelli gratuiti o locali. Mai `deepseek-official`.
   - Se serve piu' potenza si usa la variante web che PENSA, oppure si fa da soli (il lead).
   - Se un modello gratis non basta, si dice al titolare e si aspetta: mai «intanto lancio quello a pagamento».
   - Prima di qualunque cosa che possa costare soldi (API, servizi, abbonamenti) si chiede PRIMA, in una riga, e si aspetta il si'.
   **Why:** il titolare ha visto il saldo API scendere e si e' arrabbiato: sono soldi suoi buttati per un lavoro che i modelli gratis fanno lo stesso. Il costo non e' un dettaglio tecnico, e' una decisione sua.

## [15/10/2026] 21. MODIFICHE AI DATI SENZA PASSARE DAL PANNELLO (ordine del titolare)
Cambiare dati e impostazioni di un locale (orari, capienze, attivazione, telefono, indirizzo, testi, capienze per data) si fa DIRETTAMENTE NEL DATABASE, non entrando nel pannello di WordPress e non con Chrome: il titolare non usa il terminale, non puo' incollare negli appunti, e ogni login e' tempo perso. Come: `ssh -i ~/.ssh/oracle_key.key ubuntu@158.178.153.3`, password del database in `~/.supabase_db_pass` (base64) sul server, poi `psql` verso il pooler Supavisor `aws-1-eu-central-1.pooler.supabase.com` porta 5432.
Procedura fissa: (1) SELECT prima di scrivere, dicendo quali righe si toccano; (2) copia di sicurezza delle righe interessate PRIMA dell'UPDATE; (3) UPDATE sempre con WHERE, mai in blocco; (4) verifica DA FUORI (API o widget) dopo la modifica; (5) riepilogo con da che valore a che valore e come si torna indietro.
Divieti: mai DROP o TRUNCATE; mai dati di un cliente senza ordine esplicito per QUEL dato; prove solo su locali demo (Le Vigne 4, Pecora Nera 41).
Il codice resta sulla strada di sempre: git, controlli, `deploy-sicuro.sh`.
Gancio: `~/.claude/hooks/modifiche-dal-database.py` (prompt + pre). Plugin DSH: `modifiche-dal-database`.

## [16/10/2026] 22. SUL SERVER SI VA SOLO CON TUTTE LE PROVE VERDI (ordine del titolare, con rabbia)
Ordine testuale: «prima di andare sul server deve fare tutte le prove, perche' prima andava direttamente sul server. Non va bene sta cosa: devo andare sul server solo quando tutte le prove sono a posto». E ancora: «va provato plugin, check, tutto quanto, anche CSS, perche' l'ultima volta non scrollava bene, anche sui telefoni».
Vale per **tutti gli agenti** (Claude Code, Codex, DSH e qualunque altro): nessuno carica file su un server, aggiorna lo zip dei clienti o pubblica una versione se prima non ha la batteria verde.
- **Plugin (mee-table-fixed)**: `bash aggiorna-tutto.sh` adesso ha il passo **1b** PRIMA di costruire e caricare: lancia `tests/tutto.sh` e `tests/plugin-check-locale.sh` e, se qualcosa e' rosso o il Plugin Check trova un ERROR, si ferma e non parte niente. Prima le prove stavano dopo l'upload (i viaggi del passo 5) e una regressione si scopriva a file gia' sui siti.
- **Piattaforma (mee-table-platform)**: si consegna solo con `bash scripts/deploy-sicuro.sh <file>...` (che controlla prima di copiare), mai `scp` a mano.
- **Layout e telefoni**: un cambio che tocca pagina o widget si apre DAVVERO a 375x812 prima di dire "fatto"; per il plugin si usa `tests/box-stretti.sh`.
- **Una versione nuova su wordpress.org** si pubblica solo dopo avviso al titolare e suo si' esplicito, e solo con 0 errori al Plugin Check.
- Se un controllo NON riesce a girare (esempio vero del 16/10: la cache di npm con file di root faceva fallire il Plugin Check) **non si consegna lo stesso**: si sistema il controllo o si riporta NON PROVATO e si aspetta.

## [16/10/2026] 23. IL PROFILO MERCOR NON SI TOCCA (ordine del titolare, con preoccupazione)
Ordine testuale: «Please stop using this Mercor profile for me, because it is a new job, and I hope they do not fuck me up immediately. When I am logged in, this Mercor profile: never enter that».
**Nel profilo Mercor NON si entra mai.** Nel browser non si apre mercor.com (ne' le sue pagine, ne' il profilo, ne' i task), non si legge, non si clicca, non si compila, non si invia niente. Non si usa la sessione del titolare per guardarci dentro, nemmeno «solo per vedere» e nemmeno per controllare se una cosa e' scritta bene.
- Vale per TUTTI gli agenti (Claude Code, Codex, DSH) e per qualunque strumento del browser.
- Se un compito sembra richiedere di entrarci, ci si ferma e si chiede PRIMA al titolare, in una riga, aspettando un si' esplicito per QUELLA azione.
- E' un lavoro nuovo e delicato: un clic sbagliato o un invio involontario puo' costargli il posto. Nel dubbio non si tocca.

## [17/10/2026] WORDPRESS: LO STESSO NUMERO DI VERSIONE SI SOSTITUISCE. MAI DIRE IL CONTRARIO
Ordine del titolare, con rabbia, dopo che gliel'ho ripetuto più volte: **non dire MAI PIÙ che un plugin con la stessa numerazione non può sostituire quello installato. È falso.**
Il fatto vero: da WordPress 5.5, caricando uno zip con «Plugin > Aggiungi nuovo > Carica plugin» compare la schermata di confronto (Attuale / Caricato) e il bottone blu **«Sostituisci l'attuale con quello caricato»**: quel bottone cancella la vecchia cartella del plugin e mette la nuova, **anche se la versione è identica**. I dati nel database non si toccano.
Quindi se dopo la sostituzione una modifica non si vede, la causa NON è il numero di versione: è la **cache** (plugin di cache del sito, cache del browser, asset con `?v=` vecchio). Si dice questo, e si consiglia: sostituisci, svuota la cache, ricarica con aggiornamento forzato.
Caso vero del 17/10/2026 (cliente Scicchitano): ho attribuito al numero di versione una serie di mancati salvataggi; la causa vera era un campo del pannello (`ritardo_tollerato_minuti`, `step="5"` con valore 1) che bloccava la validazione del browser su una scheda nascosta, senza mostrare niente. Il numero di versione non c'entrava.

## [17/10/2026] PRIMA TUTTE LE PROVE, POI LO ZIP SUL SERVER (ordine del titolare)
Lo zip si puo' costruire, ma prima di caricarlo sul server (dove i clienti lo scaricano) deve passare TUTTE le prove, ogni volta, tutte: `tests/tutto.sh`, `tests/plugin-check-locale.sh`, `tests/box-stretti.sh`, `tests/turni-free-prova.sh`, `mee-table-platform/scripts/prove-pagamenti.sh`. ROSSO o NON PROVATO = non si consegna.
- La strada e' `bash aggiorna-tutto.sh`: il passo 1b le lancia tutte e scrive il timbro `~/.mee-table-prove-ok` (commit provato).
- Gancio `~/.claude/hooks/prove-prima-del-server.py`: blocca scp/rsync/ftp/curl -T del plugin se il timbro manca o e' di un altro commit.
- Il gancio vale solo per Claude Code: DSH, Codex e gli altri agenti devono usare `aggiorna-tutto.sh`, mai caricare a mano.
- Caso vero: la 1.3.9 e' finita su Scicchitano con «Salva tutto» che non salvava. Il clic vero non l'aveva provato nessuno.

## [17/10/2026] «PARLA CON DEEPSEEK» / «PARLA CON LUNA» (ordine del titolare, aggiorna la regola 27)
- «Parla con DeepSeek»: si PROVA prima il gratuito (plugin web di DSH). Se il gratuito non c'e', si parla con DeepSeek via API senza chiedere: per QUESTO ordine l'API e' autorizzata dal titolare. V4 Flash se dice Flash.
- «Parla con Luna»: Luna e' attiva, sempre. Non si controlla il limite e non si dice «e' bloccata» (la nota del 2/11 e' superata): si lancia con `coder luna`.
- Non fargli ripetere queste due cose: si fa e basta.
- [17/10/2026] SCEGLIERE IL MODELLO GIUSTO PER LA DOMANDA: ragionamento (brainstorm, strategia, decisioni) = modello PIU' FORTE (Luna con effort high e modello piu' alto di Codex; DeepSeek V4 Pro). Codice su compito gia' definito = modello PIU' ECONOMICO (in Codex il piu' basso; DeepSeek V4 Flash). Come per Claude: Haiku per i compiti meccanici.

## [17/10/2026] LE EMAIL AI CLIENTI PARTONO SOLO DA info@mee-table.com (ordine del titolare, con rabbia)
Tutte le email ai clienti di mee-table partono da **info@mee-table.com**, con la firma di mee-table. MAI dalla Gmail personale del titolare (l.rezzolla@gmail.com), anche se e' l'unica casella collegata.
- Se non c'e' uno strumento che spedisce DA info@mee-table.com: si prepara il testo (HTML, link puliti) e lo manda lui da info@. Non si spedisce.
- Caso vero: il 17/10 due email a Scicchitano sono partite dalla sua Gmail.

## [18/10/2026] CONNETTORI E LINK: PRIMA SI GUARDA, POI SI PARLA (ordine del titolare, con rabbia)
1. **Prima di dire "come pubblico / come accedo / non trovo lo strumento", si guarda l'elenco dei MIEI strumenti e connettori** (nomi `mcp__...`, list_sites, ecc.), non solo le memorie. Il 18/10 ho cercato "WP Agent" nei file invece di guardare i connettori dell'app, che lo avevano gia' collegato a breedartstudios.net. Memoria: `wp-agent-connettore-breed.md`.
2. **Mai dare al titolare un link che non ho aperto io.** Prima lo apro (curl, browser mio o strumento). Se non posso aprirlo (serve il suo login, anteprime di bozze), lo dico chiaro nella stessa riga: "non verificato, serve il tuo login". Il 18/10 ho girato l'anteprima `?page_id=277189&preview=true` cosi' come la dava WP Agent, su un sito con WPML: per le pagine non inglesi serve `&lang=it|nl`, e lui si e' trovato un 404.
3. Su un sito con WPML/Polylang ogni link a una pagina non nella lingua principale porta la lingua.

## [18/10/2026] MAI UN CAMBIAMENTO DI TESTA PROPRIA (ordine del titolare, con rabbia)
Si fa SOLO quello che il titolare ha chiesto, con le sue parole. Se per farlo si cambierebbe come funziona o cosa vede un cliente (plugin, widget, pagine, email, mittenti, prezzi, testi, impostazioni) e lui non l'ha detto: ci si FERMA e si chiede PRIMA, in una riga. Mai «intanto l'ho fatto».
- Caso 17/9: chiesto «migliora la SEO», ho cambiato il plugin mee-class (titolo e descrizione del corso sopra il riquadro, ?testo=pagina). Mai chiesto, il titolare non lo vuole.
- Caso 17/10: «manda da info@mee-table.com», ho mandato dalla sua Gmail.
- Difeso col codice: ~/.claude/hooks/mai-di-testa-mia.py nega la prima modifica di codice di ogni turno finche' non si citano le parole esatte del titolare che la ordinano.

## [18/10/2026] LE PAGINE SI ANALIZZANO CON curl (ordine del titolare)
Per leggere o analizzare una pagina web (versione di un plugin, link, codice della pagina) si usa SEMPRE `curl`, in sola lettura: niente browser, niente login, niente clic. Sui siti dei clienti veri vale in piu' la regola 18 (permesso prima). Ricordato a ogni messaggio dal gancio mai-di-testa-mia.py.

## [18/10/2026] LA RICERCA IN CASA SI LEGGE TUTTA (ordine del titolare)
L'uscita di `cosa-sappiamo.sh` non si filtra mai (niente `| grep`, `| head`, `>`): il 18/10 tagliandola non ho visto CLAUDE.md:97 (temi con Playground) e ho riproposto Docker. Gancio: ~/.claude/hooks/ricerca-intera.py.

## [18/10/2026] YOAST: LASCIARE VUOTA LA FOCUS KEYPHRASE (ordine del titolare)
Quando si modifica qualsiasi pagina che usa Yoast, la casella «Focus keyphrase» deve restare vuota. Non inserire keyword, neppure se individuate con Ubersuggest o altri strumenti SEO. Questa regola vale per Codex, Claude Code e DeepSeek.


## [18/10/2026] OGNI PAGINA PUBBLICATA: SEO + JSON-LD PER MOTORI E LLM (ordine del titolare)
Prima di pubblicare qualsiasi pagina online: scegliere keyword pertinenti con ricerca SEO e usarle naturalmente nel testo, nel meta title e nella meta description; verificare title, description e URL. Se la pagina usa Yoast, lasciare SEMPRE vuota la casella «Focus keyphrase»: le keyword individuate non vanno inserite lì. Ogni pagina deve avere dati strutturati JSON-LD pertinenti ai contenuti visibili e collegati al grafo Yoast, senza duplicare Organization/WebSite/WebPage o inventare informazioni. Preferire l'estensione del grafo schema di Yoast a script JSON-LD scollegati. Questa regola vale per Codex, Claude Code e DeepSeek.

## [18/10/2026] NESSUNA FRASE SENZA AVER CERCATO (ordine del titolare, con rabbia)
Non solo le azioni: OGNI frase detta al titolare (come funziona una cosa, cosa abbiamo fatto, dove sta, cosa fa wordpress.org) prima si cerca in casa (ricerca in casa letta tutta, memorie, codice, git) e poi su internet. Se non si trova si dice "non lo so, non l'ho trovato". MAI inventare. Caso vero: "il readme si traduce su translate.wordpress.org" detto a memoria, falso. Difeso col codice: ~/.claude/hooks/afferma-senza-cercare.py (Stop) e il promemoria in mai-di-testa-mia.py.

## [18/10/2026] RISPARMIO: PRIMA HAIKU, POI SONNET, OPUS SOLO STRATEGA (ordine del titolare)
Opus fa solo lo stratega. Ogni lavoro (codice, ricerche, azioni web, automazioni) va prima a Haiku; se non ce la fa, Sonnet; solo se nemmeno Sonnet, Opus. Si consultano sempre gli altri agenti, prima i gratuiti (modelli locali, DeepSeek web). In ogni famiglia si parte dal piu' piccolo: Codex/Luna dal modello piu' semplice; DeepSeek V4.1 Flash poi V4 Pro (API a pagamento solo su suo ordine, regola 27). Gancio: ~/.claude/hooks/prima-haiku.py (promemoria a ogni messaggio + nega un Agent senza model=haiku la prima volta nel turno).

## [20/10/2026] PLUGIN UNIVERSALE: NON SI CHIEDE MAI A NESSUNO DI CAMBIARE IL SERVER (ordine del titolare, con rabbia)
Il plugin deve funzionare su qualunque hosting, firewall e tema COSI' COM'E'. Non si propone MAI al titolare, al cliente o al suo hosting di cambiare server, firewall, .htaccess, PHP o impostazioni, e nemmeno di installare un altro plugin per aggirare il problema. Se qualcosa non funziona sul sito di un cliente, si cambia IL NOSTRO PLUGIN (o il nostro server) finche' funziona li'.
Caso vero 20/10 (Nuti, firewall Ergonet FireShield che blocca /wp-json/batch/v1): ho proposto un ticket all'hosting e il plugin Classic Widgets. Sbagliato: la risposta giusta era trovare cosa fa il nostro plugin e farlo funzionare senza chiedere niente a nessuno.
Come si applica: prima di qualsiasi risposta su un difetto visto da un cliente, la soluzione e' una modifica nostra. "Chiedete all'hosting" o "installate X" non si scrivono mai.

## [20/10/2026] QUELLO CHE DICO CHE FACCIO, LO FACCIO (ordine del titolare, con rabbia)
Ogni promessa scritta al titolare («quando finisce ti scrivo», «poi provo», «al prossimo giro ti do i tempi») e' un ordine che mi do da solo: si mantiene, sempre. Se dico «ti scrivo quando finisce», appena il lavoro finisce gli mando subito il resoconto CON LA NOTIFICA (strumento PushNotification), non aspetto che chieda «quanto ci vuole». Caso 20/10: giro del plugin finito alle 14:23, lui ha dovuto chiedere.

## [23/10/2026] NON SI ROMPE QUELLO CHE FUNZIONAVA. SE UNA PROVA NON LO VEDE, SI AGGIUNGE LA GUARDIA
Ordine del titolare, con rabbia, dopo che una regola CSS scritta per stringere il bollino dello
sconto rimpiccioli' anche gli ORARI dei bottoni senza sconto (bene: il bollino; male: l'orario,
che e' l'ultimo figlio del bottone). Regola, in quattro punti:
1. **Prima di cambiare una regola condivisa** (CSS del widget, funzione usata da piu' viste, markup
   di un componente riusato) si guarda CHI ALTRO la usa: `grep` del selettore o della funzione in
   tutto il magazzino. Una regola che vale per "l'ultimo figlio" colpisce anche i casi senza bollino.
2. **Si restringe sempre il piu' possibile**: `:has(> span + span)` invece di `> span:last-child`,
   classi dedicate invece di posizioni, quando il caso e' uno solo.
3. **La prova che non misura non protegge.** Un controllo che guarda solo "niente esce dal box"
   lascia passare un testo rimpicciolito o una griglia a una colonna sola. Per ogni difetto trovato
   dal titolare si aggiunge la MISURA che lo vede: numero di colonne, dimensione del carattere,
   altezza, numero di righe.
4. **La guardia si vede fallire prima di crederci**: si forza il difetto apposta (in mee-table:
   `ROMPI_APPOSTA=1`) e si controlla che diventi ROSSO. Se resta verde, la guardia non serve.
Caso vero: Nuti, 23/10/2026, due difetti in fila (orari a una colonna sola, poi orari a 11px) e
`tests/box-stretti.sh` verde tutte e due le volte. Ora controlla colonne e dimensione del testo.

## [24/10/2026] COLORI, MISURE, ASPETTO: SOLO COL SUO PERMESSO (ordine del titolare, con rabbia)
«Non devi mai cambiare le cose senza il mio permesso, mai.» Caso: la guardia dei bottoni ha segnalato il bottone WhatsApp e ho cambiato il verde (#25D366 -> #128C7E) di testa mia; a lui piaceva quello di prima. Una guardia che trova un difetto NON autorizza la correzione: si dice in una riga (prima -> dopo) e si aspetta il si'.
Difeso col codice: `~/.claude/hooks/estetica-col-permesso.py` (PreToolUse Edit/Write/MultiEdit/Bash) nega OGNI modifica a un file di prodotto sotto ~/Sviluppo_Locale che cambia colori o misure, finche' l'ultimo messaggio del titolare non parla di aspetto. Tarato su 6 casi il 24/10/2026, provato dal vivo.

## [24/10/2026] IL FLUSSO DI OGNI MODIFICA: PROPONGO, MOSTRO, ASPETTO (ordine del titolare)
«Qualsiasi modifica che ti viene in mente, me la devi proporre, mostrare e attendere la mia risposta. Questo deve essere il flow.»
1. PROPONGO in una riga: cosa cambia, dove, prima -> dopo. 2. MOSTRO: prima/dopo a schermo per cio' che si vede, il pezzo di codice o il dato per il resto. 3. ASPETTO la sua risposta: niente si scrive prima del suo si'. Vale per ogni idea MIA, anche quando una guardia o una prova la suggerisce; gli ordini suoi con le sue parole si eseguono.
Caso: bottone WhatsApp cambiato di colore di testa mia (24/10). Ganci: `mai-di-testa-mia.py`, `estetica-col-permesso.py`. Memoria: [[mai-di-testa-propria]].

## [24/10/2026] MAI PUBBLICARE CON UN ERRORE. PRIMA IL DEBUG, POI LA PUBBLICAZIONE (ordine del titolare, con rabbia)
«Il plugin deve essere perfetto prima di pubblicare. Se vedi qualsiasi minimo errore, ti fermi e lo correggi. Mai pubblicare con un errore, mai.» Un difetto visto blocca la pubblicazione anche se «c'era gia' prima» e anche con tutte le prove verdi. Casi del 24/10: 1.4.0 col bottone Capacita' rotto; 1.4.1 quasi pubblicata con la bolla sopra un bottone sul telefono.
Prima di toccare un pezzo gia' lavorato (es. la bolla) si legge TUTTA la sua storia: git log del file, git log --all -i --grep col nome, memorie.
Difeso col codice: `~/.claude/hooks/pubblica-solo-se-perfetto.py` nega la consegna a wordpress.org, l'aggiornamento dei siti, il deploy del server e i commit SVN finche' l'ultimo messaggio del titolare non dice «pubblica». Tarato su 8 casi e provato dal vivo il 24/10.

## [25/10/2026] MAI PIU' UN PLUGIN NON PROVATO, MAI CON ERRORI NOTI (ordine del titolare, con rabbia)
«Non si deve mai più pubblicare un plugin che non è stato verificato e testato e che, a maggior ragione, ha pure degli errori verificati.» Caso: mee-lang inviato a wordpress.org il 25/10 con l'import da WPML mai provato davvero e tre difetti gia' scritti in memoria (24/10: contenuti contati male, 809 orfani, 313 termini non importati). Plugin Check 0 errori NON vuol dire provato: controlla come e' scritto il codice, non se funziona.
Prima di ogni invio/pubblicazione di un plugin: (1) si rileggono le memorie del plugin e si cerca ogni difetto aperto: uno solo aperto = non si invia; (2) ogni funzione promessa nel readme si prova DAVVERO su una copia (per mee-lang: import vero sulla copia di Breed, pagine aperte nelle lingue); (3) si dice al titolare cosa e' provato e cosa no, coi numeri. NON PROVATO = non si invia.
# Registro persistente degli errori e delle correzioni dei modelli

Queste procedure sono lezioni riutilizzabili. Prima di ogni modello seguire `coder-unico-lanciatore.md` e la memoria specifica; non ripetere una procedura marcata come fallita.

## Procedura dopo ogni errore

1. Leggere l'output completo e individuare cosa mancava o era sbagliato nel mio prompt, nei file di contesto, nel controllo o nella configurazione.
2. Correggere il file del compito/prompt: mai ripetere lo stesso task invariato.
3. Cercare online la causa prima del secondo tentativo sullo stesso difetto.
4. Nel registro qui sotto sostituire `Correzione: DA COMPILARE` con la lezione precisa, in modo che i prossimi lanci la riutilizzino.
5. Rilanciare solo dopo aver riletto la memoria del lanciatore e quella del modello.

Gli errori vengono registrati automaticamente dal preflight locale. Il preflight blocca il retry se il prompt non e' cambiato, se la correzione non e' scritta o se manca la ricerca online.

Registro UNICO di Claude Code, Codex e DSH (stesso file per tutti, via regole-claude/rules). Ogni voce nuova ha la riga `- Agente: <Claude Code | Codex | DSH>`.

## Errori registrati

### Errore modello 20261015-gemini-aider-senza-terminale
- Modello: `gemini` (Aider, via `coder gemini`)
- Task: `task-piu-locali-lingue.md` (aggiunta di nl, fr, de, es, pt a testi.ts)
- Errore osservato: il lancio in background non scriveva nulla per oltre 20 minuti. Il log finale mostra che Aider era andato in crash all'avvio (`OSError: [Errno 22] Invalid argument` in prompt_toolkit): senza terminale non riesce ad attaccare l'input. Il processo e' uscito con codice 0, quindi sembrava ancora in corso.
- Correzione: lanciare sempre Aider con un terminale virtuale: `script -q /dev/null bash ~/bin/coder gemini TASK FILE --test "..."`. Provato 15/10 su un file finto: modifica applicata. Mai Aider in background senza terminale, e un job che non scrive nulla si controlla subito nel log.

### Errore modello 20261014-gemini-503-e-quota
- Modello: `gemini` (Aider, gemini-3.6-flash)
- Task: `/tmp/blocchi/gestisci/t1.md` .. `t4.md` (pagina gestisci prenotazione menu fisso: 1 file nuovo, 1 riga in public.php, 1 riga in notify.ts, 1 regex in middleware.ts)
- Errore osservato: t1, t2, t4 "503 UNAVAILABLE: spikes in demand"; t3 "429 You exceeded your current quota". Nessun file toccato (verificato con git status).
- Correzione: non e' il compito, e' il servizio gratuito Google (sovraccarico + quota giornaliera). Non si rilancia Gemini in loop. Ordine del titolare 14/10: se Gemini non funziona si passa a `coder opencode DIR TASK FILE...` (opencode/big-pickle), poi a Groq gpt-oss-120b. I quattro lanci in sequenza consumano la quota: lanciarli uno alla volta e fermarsi al primo 429.

### Errore modello 20261013-ornith-percorso-assoluto
- Modello: `ornith` (via `blocco-ornith.sh` che chiama `coder ornith --sostituzioni`)
- Task: blocchi 2 e 3 di src/lib/notify.ts
- Errore osservato: ROSSO 3 giri con "FILE: ... e' sbagliato: scrivi il percorso VERO relativo al progetto". Il contenuto di Ornith era giusto (letto in giro1.risposta).
- Errore successivo (blocco 3, stesso file): Ornith ha tradotto l'identificatore `lingueEmail` in `languesEmail` (francese) e ha dimenticato la riga `===`. Lezione: un identificatore romanzo (lingue, lingua, telefono...) finisce tradotto anche in NUOVO corto. Dare a Ornith solo blocchi con identificatori in inglese puri, o applicare la correzione minima dichiarata da Claude.
- Ripetuto 13/10 sul blocco di 5 righe piu' commento: Ornith perde `===` e traduce `guestLanguages` in `languesEmail`. Regola: blocchi di 1-2 righe, identificatori inglesi gia' nel file.
- Ripetuto 13/10 (menu fisso): NUOVO di due righe con template literal fa perdere `===` a Ornith anche su blocchi di una riga. Correzione: NUOVO di una sola riga; se resta rosso, la applica Claude e lo dichiara.
- Correzione: nel compito la riga `FILE:` e il percorso dopo `FILE:` devono essere RELATIVI al progetto (es. `src/lib/notify.ts`), mai assoluti: lavora-locale rifiuta quello assoluto. Lo script ora ricava il percorso relativo con `${F#"$(pwd)"/}`. Ricerca online 13/10: sintassi di sostituzione del percorso verificata; la causa era solo il formato del compito, non il modello.

### Errore modello 20260930-164155-8c1cca
- Modello: `ornith`
- Task: `/private/tmp/task-ornith-fees-1.md`
- Errore osservato: ROSSO, "Nessun blocco FILE:/<<<VECCHIO/===/>>>NUOVO trovato nella risposta" per 3 giri
- Correzione: il MIO compito non conteneva il formato di risposta. Ogni compito `--sostituzioni` per lavora-locale deve finire con la sezione Formato copiata da `~/bin/un-blocco.sh`: `FILE: <percorso>` / `<<<VECCHIO` / (vecchio identico) / `===` / (nuovo identico) / `>>>NUOVO`, piu' le REGOLE DI COPIA (carattere per carattere, commenti italiani non tradotti). Il blocco VECCHIO va scritto nel compito parola per parola.

### Errore modello 20260930-164407-9d5df9
- Modello: `ornith`
- Task: `/private/tmp/task-ornith-fees-1.md`
- Errore osservato: ROSSO
- Correzione: con --sostituzioni un piccolo modello NON ricopia identico un VECCHIO lungo (24 righe con template literal): 0 occorrenze. Su un file PICCOLO (sotto ~100 righe) con contenuto nuovo gia' interamente deciso si usa la modalita' FILE INTERO (senza --sostituzioni): il compito contiene il file completo finale, il controllo verifica le righe minime (`wc -l`) e le stringhe che devono esserci. Con --sostituzioni il VECCHIO deve essere corto (poche righe).

### Errore modello 20260930-164545-060d38
- Modello: `ornith`
- Task: `/private/tmp/task-ornith-fees-1b.md`
- Errore osservato: ROSSO
- Correzione: in modalita' file intero Ornith copia il CODICE giusto ma traduce a meta' i COMMENTI italiani in inglese (3 righe), nonostante la regola nel compito. Il controllo con `diff` esatto lo prende. Rimedio accettato: se l'unica differenza sono i commenti, Claude ricopia il file atteso (correzione minima dichiarata). Prossima volta: nel compito file-intero togliere i commenti dal file da ricopiare e aggiungerli dopo, oppure scriverli in inglese se il file lo consente.

### Errore modello 20260930-luna-turni
- Modello: `luna`
- Task: brief-turni.md (analisi turni)
- Errore osservato: "Not inside a trusted directory and --skip-git-repo-check was not specified"
- Correzione: `coder luna` va lanciato con CARTELLA = un magazzino git (es. /Users/test/Sviluppo_Locale/mee-table-platform), mai la cartella contenitore Sviluppo_Locale che non e' un repo. L'altro magazzino si cita nel compito con percorso assoluto.

### Errore fusion 20260930-turni
- Modello: `openrouter/fusion`
- Errore osservato: HTTP 402 Payment Required (crediti OpenRouter finiti)
- Correzione: non e' il prompt. Senza crediti il dibattito si fa con Gemini API (~/.gemini-key) e Groq (~/.groq-key), mai dati clienti nel testo. Ricaricare OpenRouter e' una decisione del titolare.

### Errore modello 20260930-175959-2d180f
- Modello: `ornith`
- Task: `/private/tmp/task-ornith-orari-tariffe.md`
- Errore osservato: ROSSO
- Correzione: controllo con `grep -q` muto: il modello non vedeva gli errori tsc (nomi storpiati paso/dayo, null). Il controllo ora stampa le righe di errore di tsc sul file; il compito chiede di ricontrollare i nomi delle variabili e i null. Vedi anche la voce 20260930-ornith-orari-tariffe.

### Errore modello 20260930-ornith-orari-tariffe
- Modello: `ornith`
- Task: `/tmp/task-ornith-orari-tariffe.md`
- Errore osservato: ROSSO 3 giri, feedback vuoto "Il controllo automatico fallisce:"; errori veri tsc: nomi storpiati (paso, dayo), null non gestito.
- Correzione: il MIO controllo usava `grep -q`, che non stampa niente: il modello non ha mai visto gli errori tsc. Il controllo deve STAMPARE gli errori: `npx tsc --noEmit -p . 2>&1 | grep 'NOMEFILE'; test $? -ne 0`. Nel compito aggiungere: "ricontrolla che ogni variabile usata sia dichiarata con lo stesso nome".

### Errore modello 20260930-180507-5c6158
- Modello: `ornith`
- Task: `/private/tmp/task-ornith-orari-tariffe-test.md`
- Errore osservato: ROSSO
- Correzione: le prove erano giuste, la funzione no; il controllo della funzione era solo tsc. Ora la funzione si rifa con controllo vitest sulle prove, prove passate come contesto.

### Errore modello 20260930-ornith-prove-rosse
- Modello: `ornith`
- Task: `/tmp/task-ornith-orari-tariffe-test.md`
- Errore osservato: ROSSO; le prove erano GIUSTE, era sbagliata la funzione (VERDE solo perche' il controllo guardava tsc).
- Correzione: per una funzione pura il controllo deve essere il comportamento, non la compilazione: PRIMA si scrivono le prove (dalla specifica), POI la funzione con controllo `vitest run` sulle prove e le prove passate come contesto.

### Nota Groq 20260930 (non un errore del modello)
- Groq gratuito gpt-oss-120b: limite 8000 token al MINUTO (errore 413). Per revisioni di diff: pezzi da ~18000 caratteri, uno ogni 65 secondi, in background.

### Errore groq 20260930-revisione-vuota
- Modello: Groq `openai/gpt-oss-120b`
- Errore osservato: 5 risposte VUOTE.
- Correzione: gpt-oss ragiona prima di rispondere e il ragionamento consuma `max_tokens`: con 700 non restava niente. Mandare `"reasoning_effort":"low"` e `max_tokens` almeno 2500 (dentro il limite 8000/minuto: pezzi da ~14000 caratteri).

### Errore modello 20261002-ornith-blocchi-lunghi
- Modello: `ornith`
- Task: sostituzioni con NUOVO lungo (28 righe di JS e 3 righe di array PHP) dentro file medi
- Errore osservato: ROSSO 3 giri su 2 blocchi di 12: il modello non inserisce le righe aggiunte (il file resta com'era). I blocchi con NUOVO corto o file nuovo (stub + NUOVO di 70 righe) sono VERDI al giro 1.
- Correzione: spezzare il NUOVO in pezzi da poche righe, uno per compito; se un blocco resta ROSSO la correzione minima gia' definita la applica Claude e lo dichiara. Il giro di 12 compiti in un solo comando (python con subprocess su coder) funziona e fa passare l'hook una volta sola.

### Errore modello 20261002-095803-21175b
- Modello: `ornith`
- Task: `/private/tmp/prova-lingue/task-v2.md`
- Errore osservato: ROSSO, VECCHIO compare 0 volte (cambio dentro una riga lunga)
- Correzione: vedi la voce 20261002-ornith-vecchio-in-riga-lunga qui sotto: compito v3 con VECCHIO corto ancorato, prova su una copia, uscita salvata e letta.

### Errore modello 20261002-ornith-vecchio-in-riga-lunga
- Modello: `ornith`
- Task: `/tmp/prova-lingue/task-v2.md` (cambio dentro una riga PHP di 330 caratteri con commento phpcs in coda)
- Errore osservato: ROSSO 3 giri, "il testo VECCHIO compare 0 volte invece di 1" anche con il compito che dice esplicitamente cosa cambia. Dall'uscita di lavora-locale non si legge cosa abbia scritto il modello (stampa solo la prima riga dell'errore).
- Correzione: la correzione del 20261002-ornith-blocchi-lunghi (NUOVO lungo) era un'IPOTESI MIA non verificata: il difetto vero e' che il VECCHIO non viene ricopiato identico quando sta dentro una riga lunga. Il VECCHIO va scelto corto e con un'ancora riconoscibile (poche parole che compaiono una sola volta), non un pezzo di riga lunga. Il mio script di giro deve salvare l'uscita intera di ogni lancio in un file e leggerla, mai filtrarla con grep.

### Errore modello 20261002-095929-e78c6b
- Modello: `ornith`
- Task: `/private/tmp/prova-lingue/task-v3.md`
- Errore osservato: ROSSO, "VECCHIO compare 0 volte" anche con VECCHIO corto (52 caratteri) e con il compito che dice cosa cambia (tre compiti diversi v1, v2, v3, stesso esito).
- CAUSA VERIFICATA (2/10): la risposta del modello sta in `$TMPDIR/lavora-locale/giroN.risposta` (e gli errori in giroN.errori): il lanciatore la salva SEMPRE, bastava leggerla. Ornith ha copiato l'INTERA riga invece del pezzo, e nel commento italiano in coda ha perso gli spazi e tradotto a meta' ("HTMLconstructedefiltratoinmeetab_selettore_lingue()" invece di "HTML costruito e filtrato in meetab_selettore_lingue()"). Rimedio v4: l'estratto di contesto passato al modello non contiene il commento lungo in coda (riga accorciata), e il compito vieta di scrivere l'intera riga. Prima di rilanciare, SEMPRE leggere giroN.risposta. ESITO v4: VERDE al giro 1, 4 secondi, 84 token, con l'estratto senza il commento lungo e il compito che vieta l'intera riga: causa confermata. Regola per tutti i prossimi compiti con `--sostituzioni`: se la riga da cambiare ha un commento lungo in coda (oltre ~150 caratteri), l'estratto di contesto la riporta senza il commento e il VECCHIO e' solo il pezzo da cambiare.
- Correzione: il modello ricopia l'INTERA riga (il prompt di sistema chiede "le righe esatte da cambiare") e sbaglia tabulazioni o il lungo commento phpcs in coda; i modelli quantizzati a 4 bit sbagliano indentazione e spazi (ricerca online del 2/10). Regola: righe con commento lungo in coda o con tabulazioni profonde non si danno a Ornith, le cambia Claude con correzione minima dichiarata. Da fare solo con ordine del titolare: far stampare al lanciatore la risposta del modello quando il VECCHIO non si trova.

### Errore modello 20261002-ornith-contesto-alterato
- Modello: `ornith`
- Task: sostituzione in admin/views/addons.php (riga con tag p e attributo style lungo)
- Errore osservato: ROSSO 3 giri, VECCHIO compare 0 volte. Letta la risposta in giro1.risposta: il modello ha ricopiato la riga INTERA dall'estratto di contesto, compreso il mio segnaposto `style="..."` che nel file vero non esiste.
- Correzione: il contesto passato al modello non va MAI alterato con segnaposto (nemmeno per accorciarlo): il modello copia quello che vede. Si accorcia solo togliendo un commento in coda alla riga (come nella voce del commento phpcs), mai riscrivendo parti della riga. Un altro modo: tenere il contesto vero e dire nel compito di copiare l'intera riga. Prima di rilanciare ho letto la risposta.

### Errore modello 20261002-ornith-oggi-in-giapponese
- Modello: `ornith`
- Task: file nuovo src/lib/invio-programmato.ts (funzione pura con variabile oggiUtc)
- Errore osservato: ROSSO, il modello ha scritto `今日Utc` (giapponese per "oggi") al posto di `oggiUtc` in una sola riga, e per tre giri non l'ha corretto. Letto in giro1.risposta.
- Correzione: negli identificatori nuovi NON usare parole italiane che in giapponese/cinese hanno una traduzione corta (oggi, domani, ieri...): il modello le sostituisce. Usare nomi inglesi ASCII (midnightUtc). Il controllo ha il diff esatto, e la lezione si scopre solo leggendo giroN.risposta.
- Aggiornamento 20261002 (blocco consegnaEn): un NUOVO di 5 righe con emoji e template literal e' tornato senza cambiare niente (stesso testo del VECCHIO). Funziona in due passi: prima si sostituisce la riga con la struttura e un segnaposto (STUB_EN), poi si sostituisce il segnaposto con il testo lungo. Letto cosi', il modello copia solo pezzi piccoli.

### Errore modello 20261002-ornith-frammento-che-finisce-in-parentesi
- Modello: `ornith`
- Task: includes/class-meetab-api.php, frammento di riga che finiva con `get_option(` (parentesi aperta a meta' riga)
- Errore osservato: ROSSO, il file e' rimasto con un parse error: il modello ha risposto con VECCHIO = inizio riga fino a `get_option(` e NUOVO VUOTO, cancellando il pezzo. Letto in giro1.risposta. Attenzione: il lanciatore tiene il tentativo "meno rosso" anche se rompe il file: dopo ogni ROSSO controllare con php -l / git diff e ripristinare con git checkout.
- Correzione: il frammento VECCHIO deve finire in un punto sintatticamente chiuso (mai una parentesi aperta). Qui: VECCHIO `$r['restaurant_email'] ?:` e NUOVO `( $r['restaurant_email'] ?? '' ) ?:`, corti e senza parentesi aperte.

### Errore modello 20261002-ornith-telefono-in-cinese
- Modello: `ornith`
- Task: src/components/regala-corso-i18n.ts, aggiunta della chiave `inviaIl` e di una riga di commento dopo `telefonoChiRiceve: string;`
- Errore osservato: ROSSO 3 giri su 4 blocchi su 12. Il modello ha scritto `电话ChiRiceve` (cinese per "telefono") al posto di `telefonoChiRiceve` nel tipo, e ha tradotto a meta' in inglese il commento italiano. Tre righe di lingua (nl, es, pt) non sono state inserite. Stesso difetto di `今日Utc` (oggi) e di `Config`: parole italiane con traduzione corta in un identificatore.
- Correzione: quando il VECCHIO contiene un identificatore italiano riconoscibile (telefono, oggi, domani...) il modello lo traduce in cinese/giapponese. Non si dà a Ornith una riga il cui VECCHIO contiene quell'identificatore: si ancora su un testo neutro (il valore tra apici) oppure la inserisce Claude come correzione minima dichiarata. Il commento italiano nel NUOVO va evitato o scritto in una sola riga corta senza parole traducibili. Dopo ogni giro controllare `git diff` e `tsc`, mai fidarsi del VERDE dei singoli blocchi quando piu' blocchi toccano lo stesso file.

### Errore modello 20261007-gemini-tre-file
- Modello: `gemini` (Aider, gemini-3.6-flash)
- Task: `/tmp/task-gemini-conferma-lingua.md` (3 file: crea-prenotazione.ts, webhook/route.ts da 1539 righe, crea-prenotazione.test.ts)
- Errore osservato: ha annunciato i 3 file ma ha scritto blocchi SEARCH/REPLACE solo per il primo; gli altri due intatti. Il --test passava lo stesso (le prove vecchie restano verdi), quindi niente secondo giro.
- Correzione: con Aider+Gemini UN file per compito; il file grande (oltre ~1000 righe) va in un compito suo con le righe esatte da cambiare citate. Il --test deve FALLIRE finche' il lavoro non e' fatto (grep sul file + prova nuova), mai solo le prove vecchie.

### Errore modello 20261008-gemini-modulo-gift-card
- Modello: `gemini` (Aider, gemini-3.6-flash)
- Task: `/tmp/blocchi/regalo/p1a-scelte.md` (modulo gift card dentro public/class-meetab-public.php, 3400 righe)
- Errore osservato: "Expected `>>>>>>> REPLACE` or `=======`", 3 riflessioni e stop: blocco SEARCH/REPLACE troppo lungo con HTML e JS di mezzo; nessuna modifica scritta.
- Correzione: con Aider+Gemini su un file di migliaia di righe i blocchi di modifica devono essere PICCOLI (una funzione o un `<div>` alla volta) o il pezzo nuovo va in un file NUOVO incluso con una riga. Un compito che chiede HTML+JS+validazione insieme non regge: spezzare in 3-4 compiti da meno di 40 righe. In alternativa si passa alla sessione DeepSeek dell'app (gratuita) con il file design/regalo-modulo-compito.md. Luna (Codex) e' bloccata fino al 2/11/2026: "usage limit".

### Errore modello 20261012-183948-257531
- Modello: `ornith`
- Task: `/private/tmp/task-ornith-test-scan.md`
- Errore osservato: ROSSO, il modello ha tradotto in inglese parole italiane ricopiando la riga intera.
- Correzione: una riga di divieto in fondo al compito non basta con un modello piccolo e quantizzato. Ricerca online (12/10): funzionano meglio una regola positiva ripetuta vicino al codice e un esempio. Fatto il gancio `~/.claude/hooks/modello-non-tradurre.py` (PreToolUse Bash): prima di ogni `coder ornith|kat|qwen` scrive nel file del compito, in cima e in fondo, la regola «NON TRADURRE L'ITALIANO» con un esempio, se manca. Non dipende piu' da me.

### Errore modello 20261012-ornith-traduce-la-riga-intera
- Modello: `ornith`
- Task: `/tmp/task-ornith-test-scan.md` (una riga di prova PHP con parole italiane e backslash)
- Errore osservato: ROSSO 3 giri, VECCHIO compare 0 volte. Letto in giro1.risposta: il modello ha ricopiato la riga INTERA (non il pezzo indicato) e ha tradotto parole italiane in inglese ("hanno" in "have", "telefono" in "telephone").
- Correzione: stessa famiglia di 20261002-ornith-telefono-in-cinese. Una riga che contiene frasi italiane NON si da' a Ornith, nemmeno con VECCHIO dichiarato "solo il pezzo": copia la riga intera. Correzione minima di una riga: la fa Claude, dichiarata. Se si insiste con Ornith, il VECCHIO deve stare in un file dove la riga contiene solo codice ASCII (nessuna parola italiana).

### Errore modello 20261012-190706-acb8b9
- Modello: `ornith`
- Task: `/private/tmp/task-ornith-fattura.md`
- Errore osservato: ROSSO
- Correzione: stesso difetto di 20261012-ornith-tabella-paesi (registrato sopra): Ornith ha rovinato una tabella di codici paese (spazio davanti a 'Netherlands', 'olandanda', Germania mancante). I dati si scrivono a mano; al modello si lascia la logica. Il file e' stato riscritto da Claude (dichiarato) e le 12 prove passano. Ricerca online 12/10: con modelli piccoli quantizzati vale il controllo automatico sull'output, non il solo divieto nel prompt.

### Errore modello 20261012-ornith-tabella-paesi
- Modello: `ornith`
- Task: `/tmp/task-ornith-fattura.md` (file nuovo con una tabella di codici paese)
- Errore osservato: ROSSO 3 giri. Il modello ha scritto bene la struttura ma ha rovinato la TABELLA DI DATI: `' Netherlands'` con uno spazio davanti, `'olandanda'` al posto di `olanda`, e ha dimenticato la Germania. Tutte le prove di parseAddress rosse per colpa di quella tabella.
- Correzione: i dati (tabelle di parole, codici, mappe) non si danno a un modello piccolo: li scrive Claude, dichiarato, e al modello si lascia solo la logica. Con la logica sola il file nuovo con prove scritte prima e' il caso giusto per Ornith. L'hook `modello-non-tradurre.py` ha aggiunto da solo la regola al compito (provato).

### Errore modello 20261012-205202-5b8f8c
- Modello: `ornith`
- Task: `/private/tmp/task-ornith-regalo-corso.md`
- Errore osservato: ROSSO
- Correzione: (13/10/2026) Compito con FILE INTERO: il file finale nel compito, commenti in INGLESE (le parole italiane nei commenti vengono tradotte), nomi di variabili e funzioni in inglese, nessuna parola italiana negli identificatori. Il controllo e' la suite di prove che STAMPA gli errori (`npx vitest run ...`), mai `grep -q`. Prima di rilanciare si legge giroN.risposta e si confronta con `git diff`. Ricerca online 13/10: nessuna causa documentata per questo difetto; le fonti trovate suggeriscono le stesse contromisure (non far riscrivere il codice non toccato, nomi e stringhe copiati byte per byte, controllo che confronta gli identificatori prima e dopo). Se il difetto torna con file intero e commenti in inglese, si applica la correzione minima dichiarata.

### Errore modello 20261012-ornith-disegno-del-modulo
- Modello: `ornith`
- Task: `/tmp/task-ornith-regalo-corso.md` (file nuovo del pannello regalo corso: funzione pura + salvataggio + modulo HTML)
- Errore osservato: giro 1 con 1 prova rossa, poi 3 giri rossi. La logica (salvataggio, lettura, validazione) era giusta, ma il DISEGNO del modulo era spazzatura: al posto di ogni frase c'era `{{SLUG}}`, tag inventati (`<emoji>`, `<note>`, `<text>`), un `!== undefined` da JavaScript, e una funzione degli avvisi che non esiste. La prova controllava solo che i pezzi ci fossero, quindi sembrava quasi verde. Inoltre una riga ha dimenticato l'ordinamento (ksort).
- Correzione: con Ornith la prova deve STAMPARE il risultato (output vero con stub) e controllare frasi, nomi dei campi, assenza di segnaposto e di tag inventati, non solo cercare stringhe nel sorgente. Il blocco HTML con molte frasi lo scrive Claude (dichiarato); a Ornith si lascia logica e salvataggio. Il lavoro e' stato chiuso cosi': logica di Ornith + disegno riscritto + prova del disegno aggiunta (tests/regalo-corso-impostazioni.php).

### Errore modello 20261014-132911-a04c97
- Modello: `ornith`
- Task: `/private/tmp/task-ornith-b-prenota.md`
- Errore osservato: ROSSO, "Nessun blocco FILE:/<<<VECCHIO/===/>>>NUOVO trovato nella risposta". File intatto (git diff vuoto).
- Correzione: stesso errore MIO della voce 20260930-164155-8c1cca: compito --sostituzioni scritto a mano senza la sezione Formato. Regola: per una sostituzione corta non si scrive il compito a mano, si usa `~/bin/un-blocco.sh` (MODELLO=ornith18), che mette Formato, REGOLE DI COPIA, estratto di contesto e controllo totale da solo.

### Errore modello 20261014-opencode-qwencode-traduzioni-lunghe
- Modello: `opencode` (big-pickle) e `qwen-code` (Nemotron free via OpenRouter)
- Task: `/tmp/task-traduci-fr.md` e `/tmp/task-traduci-pt.md` (514 stringhe in un JSON da 120 KB, uscita tradotto.json)
- Errore osservato: opencode ha letto il file, stampato qualche voce ed e' uscito con exit 0 SENZA scrivere tradotto.json; qwen-code "Upstream idle timeout exceeded" (input troppo lungo per il modello free).
- Correzione: il compito era troppo grande per un agente di codice (514 voci in un colpo). Le traduzioni di massa si fanno con lo script ad API diretta a pezzi da 20 (Groq gpt-oss-120b e gpt-oss-20b in parallelo: 20/20 buone per pezzo). Se si riprovano opencode/qwen-code: max 40 voci per lancio e controllo che tradotto.json esista.

### Errore modello 20261017-luna-script-e-deepseek-api-file
- Modello: `luna` (coder luna) e DeepSeek V4 Pro via API
- Task: `/tmp/task-luna-brainstorm-whatsapp.md` (brainstorm WhatsApp + bot vocale)
- Errore osservato: Luna "script: tcgetattr/ioctl: Operation not supported on socket", nessuna risposta. DeepSeek API ha risposto con una chiamata a strumento (exec find) invece del testo.
- Correzione: il terminale finto (`script -q /dev/null`) serve SOLO a gemini/groq; `coder luna` si lancia senza, Codex legge il compito da stdin. Via API DeepSeek non vede il disco: il compito per l'API contiene tutto il contesto e NON dice "leggi i file"; il compito con i percorsi va solo a Luna/Codex.

### Errore modello 20261017-162203-7b2750
- Modello: `luna`
- Task: `/private/tmp/task-luna-brainstorm-whatsapp.md`
- Errore osservato: falso allarme del preflight: ha letto la parola "niente" nella risposta di DeepSeek come errore. Il primo lancio vero di Luna era fallito per `script` (vedi 20261017-luna-script-e-deepseek-api-file); il secondo e' riuscito.
- Correzione: Luna si lancia con `coder luna` senza `script`, e la risposta va letta per intero prima di giudicarla un errore. Inoltre (titolare 17/10): DSH e Codex vedono i file in ~/Sviluppo_Locale, quindi nel compito si possono citare i percorsi; solo l'API DeepSeek diretta non li vede.

### Errore modello 20261018-codex-hook-link-sintassi
- Modello: Codex
- Task: porting dell'hook link-verificati da Claude Code a Codex
- Errore osservato: durante la preparazione temporanea, una regex URL e la stringa del motivo avevano virgolette e parentesi sbilanciate; `py_compile` ha intercettato l'errore prima dell'installazione.
- Correzione: generare il sorgente con stringhe delimitate in modo semplice e compilare subito ogni script prima di proseguire.
- Agente: Codex

### Errore 20261018-codex-anteprima-wordpress-non-verificata
- Modello: `Codex`
- Task: pubblicazione pagine EN/IT/NL Breed Art Studios via WP Agent
- Errore osservato: ho indicato all'utente i link `?page_id=...&preview=true` come anteprime visibili senza aprirli e verificare che il browser dell'utente potesse renderizzare le bozze. L'utente non riusciva a vedere le pagine; era un errore ripetuto già segnalato.
- Correzione: non chiamare «anteprima» un URL di bozza finché non è stato aperto e verificato nel browser dell'utente. Se non è accessibile, non rimandare lo stesso link: usare la preview autenticata corretta tramite WP Agent/WordPress, verificarla e solo dopo condividerla. Prima di ripetere un errore già segnalato, consultare questa lezione. Il titolare: «non è il tuo cazzo di hook».
- Agente: Codex

### Errore Codex 20261018-zip-header-letto-dopo-chiusura
- Modello: `Codex`
- Task: verifica che mee-class.zip corrisponda ai file sorgente.
- Errore osservato: il confronto ha riportato 20 file nel pacchetto e 20 sorgenti, senza mancanti, extra o differenze; una stampa accessoria successiva ha tentato di leggere l'header dopo che il blocco `with ZipFile(...)` aveva chiuso l'archivio, terminando con `ValueError: Attempt to use ZIP archive that was already closed`.
- Correzione: leggere e conservare tutti i dati che servono prima di uscire dal blocco `with`; tenere il controllo di contenuto separato dalla stampa dei metadati. Il confronto di contenuto era già terminato senza differenze.
- Agente: Codex

## [17/10/2026] MODELLI CHE RAGIONANO (MiniMax M3.1 Flash): SI USA --edit-format whole, MAI diff
Due lavoratori MiniMax hanno fallito lo stesso compito nello stesso modo: bruciati 253.000 token
producendo comandi di shell invece di modificare il file, e un altro ha scritto "We have no
file-reading tool exposed!" perche' non vedeva i file.
Cause vere, trovate provando:
1. **Il formato.** Con `--edit-format diff` il modello deve produrre blocchi SEARCH/REPLACE con
   gli spazi identici al file: i modelli che ragionano prima di scrivere sbagliano la forma e
   allora "parlano" invece di modificare. Con `--edit-format whole` (riscrive il file intero)
   funziona al primo colpo. Provato il 17/10 su un file nuovo: creato correttamente.
2. **Il prompt deve dire il formato.** "Rispondi SOLO con il blocco della modifica: una riga con
   tre backtick e il nome del file, poi il contenuto, poi tre backtick. Niente spiegazioni,
   niente comandi di shell." Senza questa riga il modello propone comandi.
3. **I file da leggere vanno passati come argomenti** (o `--read`), mai una cartella: Aider
   risponde "is a directory, not provided alone" e il lavoro non parte.
4. **Il file di appoggio va dentro il magazzino git**, non in /tmp: Aider prova a fare `git add`
   e su /tmp si ferma con "dubious ownership".
5. Un file per volta, contesto piccolo: con venti file insieme torna a sbagliare.
Il ramo `minimax` di ~/bin/coder ora usa `whole` di serie (si cambia con MINIMAX_FORMATO=diff).

## [22/10/2026] MINIMAX E I LIMITI DI USCITA: MAI RISCIVERE FILE GRANDI (causa vera dei fallimenti)
Il titolare ha indicato la pagina giusta di Aider: «Token limits». La regola che ne esce, e che
spiega tutti i fallimenti di stanotte:
1. **Il limite che scatta è quello dei token di USCITA, non del contesto.** Con `--edit-format whole`
   il modello deve riscrivere il file intero: su file da 500-2000 righe sfora sempre, si interrompe e
   allora "parla" invece di modificare (comandi di shell, spiegazioni, blocchi troncati).
2. **Quindi:** `whole` SOLO per file nuovi e piccoli (sotto ~200 righe). Per i file esistenti si usa
   `diff-fenced` con un compito che dice esattamente le righe da cambiare, e il prompt deve chiedere
   "massimo N righe di uscita".
3. **Si spezza il lavoro:** un file per lancio, oppure una funzione per lancio. Se il compito chiede
   "riscrivi tutto", è sbagliato in partenza.
4. Il ramo `minimax` di ~/bin/coder ora usa `diff-fenced` di serie; per un file nuovo si lancia con
   MINIMAX_FORMATO=whole.
5. I modelli forti (DeepSeek V4 Pro, Claude) invece i diff li fanno bene: per i file grandi si usa
   quelli, o si fanno fare a me le due righe chirurgiche.

### Errore modello 20261023-gemini-aider-git-illeggibile
- Modello: `gemini` (Aider via coder)
- Task: anticipo minimo in src/lib/slots.ts (mee-table-platform)
- Errore osservato: Aider si ferma subito: "Unable to read git repository, it may be corrupt? BadObject 2ea2e49...". Il repo e' sano: `git cat-file -t` risponde tree.
- Correzione: Aider legge git con GitPython, che non regge questo magazzino (ricerca 23/10: rimedio documentato `--no-git`). Nel lanciatore aggiunto `--no-git` a gemini, groq e minimax: Aider non deve mai committare, il diff si controlla con git dopo.
- Agente: Claude Code

### Errore modello 20261024-gemini-file-in-sottocartella
- Modello: `gemini` (via coder, gemini-3.5-flash-lite)
- Task: `mee-lang/design/compito-menu.md` (file nuovo includes/menu.php)
- Errore osservato: "Applied edit to includes/menu.php" ma il file vero restava vuoto: con `--no-git` lo strumento ha preso come base la cartella del file e ha scritto `includes/includes/menu.php`. Il codice era giusto.
- Correzione: dopo ogni lancio di coder gemini/groq/minimax cercare il file con `find . -name NOME -newer COMPITO` prima di dire che il modello ha fallito, e spostarlo al posto giusto. Il codice si verifica comunque con la prova che fallisce senza e passa con.
- Agente: Claude Code

### Errore 20261024-claude-colore-whatsapp-di-testa-mia
- Modello: Claude Code
- Task: guardia «ogni bottone del widget si deve leggere» (mee-table-fixed, tests/box-stretti.js)
- Errore osservato: il 24/10/2026 alle 00:28 (commit c0c81ea) la guardia ha segnalato il bottone WhatsApp (#25D366, contrasto 2.0) e io ho CAMBIATO IL COLORE a #128C7E senza chiedere. Il titolare l'ha scoperto solo vedendo il prima/dopo: «Ma chi cazzo te l'ha detto di cambiarlo? A me piace più quella sinistra».
- Correzione: una guardia che trova un difetto NON autorizza a correggerlo. Se la correzione cambia cosa vede un cliente (colore, testo, misura, posizione), si dice al titolare in una riga e si aspetta il si'. Rimesso #25D366 nei tre punti; deroga scritta nella guardia col suo ordine; regola in tests/non-si-torna-indietro.php che il verde resti.
- Agente: Claude Code

### Errore 20261024-claude-pagina-capacita-rotta-nella-1.4.0
- Modello: Claude Code
- Task: togliere la voce doppia «Capacità» dal menu (mee-table-fixed 1.4.0, pubblicata 24/10 15:10)
- Errore osservato: `remove_submenu_page` su `admin_menu` priorita' 1000 toglie la pagina PRIMA del controllo d'accesso di WordPress (wp-admin/includes/menu.php:375): il bottone «Capacità e blocchi rapidi» del cruscotto sala da' «Non hai il permesso». Trovato dal titolare su Nuti, cliente vero. La mia prova cercava solo la riga nel sorgente; tutto.sh diceva «resta non provato il clic dentro WordPress» e l'ho ignorato.
- Correzione: (1) una funzione che c'era si prova APRENDOLA dopo la modifica, non leggendo il sorgente: per ogni cambio al menu si apre la pagina in Playground prima di pubblicare. (2) voci dal menu si tolgono solo su `admin_head` (dopo il controllo d'accesso, prima di admin-header.php:268). (3) un «NON PROVATO» blocca la pubblicazione.
- Agente: Claude Code

### Errore 20261027-codex-mee-lang-usabilita-model-output
- Modello: Gemini 3.5 Flash Lite via `coder gemini`; tentativo MiniMax M3.1 Flash free
- Task: usability audit del plugin mee-lang, colonna Traduzioni e controlli nell'editor WordPress.
- Errore osservato: MiniMax free era stato ritirato dal provider e ha risposto 404. Il primo diff di Gemini non rispettava il compito (stili inline, stato non letto da `mee_lang_stato_gruppo()`); inoltre la prima guardia di test cercava il link nel file sbagliato. Il post provvisorio di WordPress ha un ID e non va riconosciuto come nuova pagina dal solo ID vuoto.
- Correzione: verificare disponibilita' del modello prima di usarlo; rivedere ogni diff rispetto a ciascun requisito; puntare le guardie al file corretto e provarle; riconoscere `post-new.php`/`auto-draft`, non solo ID vuoto; non dire che il controllo visuale e' riuscito se l'ambiente sta servendo un'altra copia.
- Agente: Codex

### Errore 20261027-codex-box-stretti-lanciatore-obsoleto
- Modello: Codex
- Task: prova mobile e pannello di mee-table su srwebdemo
- Errore osservato: `tests/box-stretti.sh` passava tutte le larghezze, poi usciva rosso perche' chiamava `tests/ogni-pagina-ogni-bottone.js`, eliminato nel commit `ba4874f` e sostituito da `tests/ogni-pagina-pannello.sh`.
- Correzione: prima di eseguire uno script di prova verificare i percorsi che richiama; aggiornato `box-stretti.sh` al lanciatore mantenuto. La prova sostitutiva ha aperto 20 pagine, zero rosse.
- Agente: Codex

### Errore modello 20261028-gemini-script-su-socket
- Modello: `gemini` via coder
- Task: `mee-lang/design/compito-url-shop-2.md`
- Errore osservato: `script: tcgetattr/ioctl: Operation not supported on socket`, nessun lancio.
- Correzione: in questa shell si lancia `bash ~/bin/coder gemini ...` SENZA il terminale finto: verde al primo colpo. Il terminale finto solo se il lanciatore va in crash con OSError 22.
- Agente: Claude Code

### Errore modello 20261029-groq-revisione-via-aider
- Modello: `groq` (gpt-oss-120b via Aider), `minimax` (M3 via Aider), `qwen-code` (MiMo v2.6 Flash)
- Task: revisione del diff della coesistenza WhatsApp (276 righe), compito «NON MODIFICARE, rispondi solo testo»
- Errore osservato: Groq «has hit a token limit», circa 3.200 token di uscita bruciati ragionando, nessuna risposta. MiniMax ha risposto (0,01 $) con un falso allarme. MiMo via qwen-code: uscita vuota. Luna (effort low) e big-pickle hanno trovato il difetto vero.
- Correzione: Aider e' per MODIFICARE file, non per le revisioni. Le lezioni del 30/9 (groq-revisione-vuota) e del 22/10 (limiti di uscita) lo dicevano gia': l'ho rifatto. Ordine del titolare: «mettilo nell hook». Ora lo blocca `prima-in-casa.py` (funzione compito_troppo_grande): una revisione verso groq, minimax o gemini via il lanciatore viene negata, tarato su 4 casi. Revisioni: opencode, luna, oppure API Groq diretta con reasoning_effort low e max_tokens >= 2500. Su Mac `timeout` non esiste: non usarlo nei lanci.
- Agente: Claude Code

### Errore modello 20261031-opencode-parallelo-database-locked
- Modello: `opencode` (big-pickle, via `coder opencode`)
- Task: tre prove di import di mee-lang lanciate in parallelo (TranslatePress, WPGlobus, qTranslate)
- Errore osservato: due lanci su tre escono subito con "Error: Unexpected error / database is locked", exit 1, nessun lavoro fatto. Il terzo lavora.
- Correzione: OpenCode tiene un solo database SQLite in ~/.local/share/opencode/opencode.db; piu' `opencode run` insieme si bloccano. Per lanciarne piu' di uno in parallelo, ogni lancio ha la sua cartella dati: `XDG_DATA_HOME=<cartella propria> bash ~/bin/coder opencode ...`. Ricerca online 31/10: issue del progetto opencode (github.com/anomalyco/opencode/issues/14970) e PR di helix che usa lo stesso rimedio (github.com/KE7/helix/pull/35).
- Agente: Claude Code

### Errore modello 20261031-ollama-cloud-402-e-beam-in-loop
- Modello: Ollama Cloud (`dibattito.py --fornitore ollama`): glm-5.3, kimi-k3, deepseek-v4.1-flash, beam
- Task: revisione di tutto mee-lang (977.000 caratteri, ~244k gettoni) in un colpo, 31/10/2026 14:20
- Errore osservato: glm-5.3, kimi-k3 e deepseek-v4.1-flash: HTTP 402 «this model is not included in your free usage». beam: 32.000 gettoni di solo ragionamento, finito in un giro infinito («Potential defect: ... Good.» ripetuto), nessuna risposta.
- Correzione: (1) sul piano gratuito girano solo 7 modelli su 25 (beam, gemma4:31b, gpt-oss:120b, gpt-oss:20b, nemotron-3-nano/super/ultra), misurati uno per uno con una chiamata da 5 gettoni: prima di lanciare si misura, non si sceglie dall'elenco /api/tags. (2) Ollama ignora il `reasoning: {max_tokens}` di OpenRouter: dibattito.py ora manda `reasoning_effort: low` con --fornitore ollama. (3) Il codice si spezza a gruppi (import+lettori ~52k gettoni) per stare nei 131k di gpt-oss e non far perdere il filo al modello.
- Agente: Claude Code

### Errore modello 20261031-beam-opencode-si-ferma-sul-playground
- Modello: ollama/beam lanciato con OPENCODE_MODEL=ollama/beam e il ramo opencode del lanciatore (Ollama Cloud, gratis)
- Task: 5 lettori nuovi di mee-lang (Bogo, Falang, Sublanguage, MultilingualPress, Weglot), uno per copia ml-lettore-*, 31/10/2026 19:02
- Errore osservato: 4 lanci su 5 sono usciti alle 19:11 senza commit, a meta' della prova Playground. Il node di serie e' v26.12.1 e il CLI di Playground muore con Node 26; beam ha perso tempo a cercare un altro node.
- Correzione: nel compito si scrive gia' il comando con Node 24: /usr/local/bin/node ~/.npm/_npx/3b7824ec561ce8ed/node_modules/.bin/wp-playground-cli start ... Quando un lancio esce a meta' non si riparte da zero: un secondo compito «continua» che fa leggere git status e git diff e riprendere. Beam via OpenCode fa una sessione sola e chiude quando smette di chiamare strumenti: il compito finisce con passi numerati e un resoconto obbligatorio.
- Agente: Claude Code
- Ricerca online 31/10/2026 (issue e PR del progetto opencode: github.com/anomalyco/opencode/pull/26588, issues/11899, issues/22243): opencode run in modo non interattivo chiude quando il modello finisce il turno, e un errore di sessione esce comunque con codice 0. Correzione applicata: nel compito «mai & e mai fine turno mentre si aspetta, Playground avviato e aspettato nello stesso comando», piu' ~/Sviluppo_Locale/strumenti/beam-finche-finisce.sh che rilancia sulla stessa copia finche' compare un commit (massimo 6 giri).
---
paths:
  - "**/stampo/**"
  - "**/mee-class/**"
  - "**/mee-table-dating-aperitivo/**"
  - "**/mee-table-fixed/**"
  - "**/mee-table-platform/src/**/*.tsx"
  - "**/mee-table-platform/src/**/*.css"
  - "**/*CookingClass*"
---
# Layout, mobile e universalita' del plugin (mee-table)

Si carica solo quando si toccano i file del plugin o del frontend. Le prove che leggono il codice non vedono un layout storto: lo vede solo la pagina aperta.

1. **Il mobile si apre davvero, sempre, prima di consegnare.** Ogni cambio a pagina/widget rivolto a ospite o ristoratore (non le rotte API da sole): si apre nel Browser pane a 375x812 sulla pagina vera e si legge la resa con screenshot o `getBoundingClientRect()`. Tipi e prove verdi non bastano per un cambio visivo.
2. **"Non e' centrato"/"c'e' del bianco": si misura la CATENA, non l'elemento, PRIMA di toccare.** Si apre la pagina vera, si misura con `getBoundingClientRect()` l'elemento e tutti i genitori (spazio sinistra/destra, sopra/sotto), il difetto nasce dove l'asimmetria comincia e quasi mai e' l'elemento incolpato. Trappola: `margin-inline: calc(50% - 50vw)` centra SOLO con `width:100vw`; ogni tappo lo rompe (a N pixel serve `calc(50% - min(50vw, N/2))`). Mai in produzione la pagina di un cliente per un difetto visivo non ancora misurato.
3. **Un plugin si vende, quindi e' universale: non si adatta il sito al plugin.** Campanello: se scrivo "basta che il cliente metta/cambi/aggiunga", mi fermo. Regole:
   a) Il CSS non deve indovinare il contenitore: la geometria si LEGGE con `getBoundingClientRect()`.
   b) Il CSS resta solo come ripiego che non puo' sbagliare: larghezza colonna, tappo, centrato; al massimo resta stretto.
   c) Se un antenato taglia (`overflow`) o trasforma (`transform`/`filter`, i page builder): non si forza, si riempie la colonna e si resta centrati dentro.
   d) Larghezze da `clientWidth`, mai `100vw` (100vw conta la scrollbar: +15px su Win/Linux).
   e) Non dipendere dagli eventi del browser: `resize` non scatta sulla scrollbar, osservare `documentElement` si autoalimenta. Serve anche un `setInterval`.
   f) Chi scrive quello che osserva mette il fermo (scrive solo se il numero e' cambiato, se no loop).
   g) Un messaggio pagina<->sito ospite si RIPETE a ogni giro (700ms), non una volta sola; il confronto col valore vecchio lo fa chi riceve.
   h) Non e' universale finche' non si e' aperto su WordPress veri con piu' temi: `bash tests/riquadro-su-piu-temi.sh`. Minimo: uno a blocchi, uno classico, Astra (Dall'Oste). Si misura a 375/1440/1920: fuori asse 0 e sbordo 0, o non si consegna.
4. **[24/9/2026] "Un bianco piu' grande dell'altro" con `width:100% !important` + `max-width` + `margin:0 auto`: il sospetto PRIMA di tutto e' `box-sizing`.** Se il contenitore ha un suo padding orizzontale e non e' lui stesso `box-sizing:border-box` (attenzione: una regola tipo `.blocco * { box-sizing:border-box }` rende border-box i FIGLI, non il blocco stesso), quel padding si somma a `width:100%` e la scatola sborda dal genitore. Con `margin:0 auto` e un solo margine che puo' assorbire la differenza, il browser mette TUTTO lo sbordo su un lato solo (margine negativo misurabile, es. `-16px`), mai diviso a meta': ecco il "bianco asimmetrico" che sembra un bug di centratura ma e' un bug di larghezza. Si misura con `getComputedStyle(el).marginLeft/marginRight`: se sono diversi e uno e' negativo, non si tocca la centratura (gia' giusta), si aggiunge `box-sizing: border-box !important` sull'elemento CHE HA IL PADDING, non sui suoi genitori ne' sui suoi figli. Successo gia' capitato una volta con mee-class (stesso sintomo, causa diversa: `calc(50vw)` vs tappo, vedi punto 2) e una seconda su mee-table-fixed (`.meetab-booking`): due difetti diversi, stesso sintomo "bianco storto", si misura sempre da zero, non si presume che sia lo stesso bug di prima.
# Modelli locali: KAT e lavora-locale.py (metodo esatto)

Regola universale per l'interazione con i modelli di coding locali (KAT, Qwen, ecc.) via `/Users/test/bin/lavora-locale.py`. Applica sempre, senza variazioni.

## Sintassi base

```bash
~/bin/lavora-locale.py --modello <kat|qwen> --compito /tmp/task-*.md --file <percorso-file> --controllo "bash-command" --giri <N> [--sostituzioni] <file-di-contesto...>
```

## [24/9/2026] REGOLA DURA, CAUSA TROVATA NEL SORGENTE: senza contesto il modello lavora alla cieca e INVENTA IL FILE DA ZERO

In modalita' `--sostituzioni`, `lavora-locale.py` NON legge mai da solo il
file vero da modificare: manda al modello SOLO il testo del `--compito`, piu'
quello che passi come argomenti posizionali di CONTESTO in coda al comando
(`ctx = "".join(... for n, t in map(etichetta, a.contesto))`, letto dal
sorgente). Se non passi il file bersaglio (o un suo estratto) come contesto,
il modello non vede il contenuto vero e INVENTA un file plausibile ma falso
da zero (schema, tabelle, librerie mai viste nel progetto), anche se il
blocco VECCHIO nel compito e' scritto giusto: il modello non sa se quel
blocco esiste davvero, lo asseconda a memoria.

**[24/9/2026] Successo il 24/9/2026: su DUE file diversi, in TRE lanci
separati (2 KAT via questo script, 1 Aider) senza passare il file vero come
contesto, il modello ha prodotto un file COMPLETAMENTE INVENTATO (Prisma,
"email-renderer", tabelle Stripe mai esistite nel progetto), su file reali
con Supabase/Mollie/Resend. Scoperto leggendo il sorgente dello script dopo
tre disastri, non prima: DA ORA, PRIMA di ogni lancio, verificare questa
regola.**

**COME SI APPLICA, SENZA ECCEZIONI:**
- `--sostituzioni` richiede SEMPRE almeno un argomento di contesto in coda
  al comando: il file vero, o un suo estratto se supera ~300-400 righe
  (vedi sotto per come tagliarlo). Comando completo giusto:
  ```bash
  ~/bin/lavora-locale.py --modello kat --compito /tmp/task-x.md \
    --file src/percorso/file.ts --controllo "..." --giri 3 --sostituzioni \
    src/percorso/file.ts
  ```
  (si', il file di contesto e il `--file` di destinazione sono lo stesso
  percorso: uno dice "scrivi qui il risultato", l'altro dice "guarda cosa
  c'e' oggi qui dentro". Vanno passati entrambi.)
- Se il file supera ~300-400 righe, non passarlo intero (sfora i 32k di
  contesto caricato, vedi sotto): taglia con `sed -n 'INIZIO,FINEp' file >
  /tmp/ctx-estratto.ext`, metti in testa all'estratto la riga
  `PERCORSO: percorso/vero/relativo.ext` (lo script la riconosce e la
  toglie prima di mandarla, vedi funzione `etichetta()`), e passa
  `/tmp/ctx-estratto.ext` come contesto invece del file intero.
- Per un lancio SENZA `--sostituzioni` (modalita' file intero, il modello
  riscrive tutta la destinazione), lo stesso rischio non si applica nello
  stesso modo perche' li' di solito o e' un file nuovo, o il compito include
  gia' tutto il contenuto voluto: ma se stai EDITANDO un file esistente
  anche in questa modalita', passa comunque il contenuto attuale come
  contesto o dentro il compito stesso, per lo stesso motivo.

## Parametri obbligatori

| Parametro | Valore | Nota |
|-----------|--------|------|
| `--modello` | `kat` o `qwen` | KAT per TypeScript/React, Qwen per italiano |
| `--compito` | `/tmp/task-*.md` | FILE FISICO in `/tmp/`, mai stringa inline. Contiene requirement dettagliato con esempi. |
| `--file` | `src/app/...` | Percorso relativo al progetto del file da modificare |
| `--controllo` | `bash-command-here` | **Comando bash che VERIFICA**, non descrizione. Deve ritornare exit code 0 (verde) o non-0 (rosso). Es: `npx tsc --noEmit 2>&1 \| grep -q 'error TS'; [ $? -ne 0 ]` |
| `--giri` | `2` o `3` | Iterazioni. Il giro 1 spesso fallisce; il 2 corregge. Almeno 2, massimo 3. |

## File di compito: struttura esatta

La file `/tmp/task-*.md` deve contenere:

1. **Titolo** con Gap/Task chiaro
2. **Descrizione problema** (cosa NON funziona, perche')
3. **Cosa fare** (fix esatto, con esempi di codice)
4. **Dove** (file, linee specifiche se possibile)
5. **Test** (come verificare che funziona)
6. **Vincoli** ("non modificare X", "non rompere Y")

**Esempio concreto** (da sessione precedente, Gap 3+4):
```markdown
# Gap 3 + 4: Widget prenotazione inline + SEO JSON-LD

## Gap 3: Widget prenotazione inline nella pagina

La pagina `/menu-speciali/[publicKey]/page.tsx` mostra i menu ma NON ha il widget di prenotazione inline.

**Fix**: 
1. Importa `WidgetPrenotazione` component
2. Aggiungi stato `[openMenuId, setOpenMenuId]` per tracciare quale menu ha il modal aperto
3. Per ogni menu, quando clicca il bottone "Prenota", apri il modal inline

## Gap 4: JSON-LD schema Event per SEO

La pagina non ritorna JSON-LD nel `<head>`.

**Fix**:
1. Nel componente page, crea uno script JSON-LD per ogni menu
2. Schema: `@type: Event` con `name`, `description`, `price`, `priceCurrency`, `url`, `eventStatus: "eventScheduled"`, `eventAttendanceMode: "onlineEventAttendanceMode"`
```

## Controllo bash: exit code è tutto

Il `--controllo` è un **comando bash che ritorna exit code**:
- Exit code **0** = VERDE (modello ha risolto)
- Exit code **non-0** = ROSSO (modello continua al giro successivo)

**Non è** una descrizione (`"Verifica che non ci siano errori"`). **È** un comando (`"npx tsc --noEmit 2>&1 | grep -q 'error TS'; [ $? -ne 0 ]"`).

### Esempio CORRETTO

```bash
npx tsc --noEmit 2>&1 | grep -q 'error TS'; [ $? -ne 0 ]
```

Legge: "Esegui tsc, filtra righe con 'error TS', se non trovi niente ($? = 0) allora VERDE ([ $? -ne 0 ] = falso = exit 1 capovolta... ASPETTA è sbagliato). 

**Versione giusta:**
```bash
npx tsc --noEmit 2>&1 | grep -q 'error TS'; [ $? -eq 0 ] && exit 1 || exit 0
```

Oppure semplicemente:
```bash
cd /Users/test/Sviluppo_Locale/mee-table-platform && npm run build 2>&1 | tail -1 | grep -q "✓" && exit 0 || exit 1
```

O per TypeScript puro:
```bash
cd /Users/test/Sviluppo_Locale/mee-table-platform && npx tsc --noEmit && exit 0 || exit 1
```

**Test il comando a mano prima di passarlo a lavora-locale.py.**

## Comando completo: esempio che ha dato VERDE

**Sessione precedente, Gap 3+4:**

```bash
~/bin/lavora-locale.py \
  --modello kat \
  --compito /tmp/task-kat-menu-speciali-gap3-gap4.md \
  --file src/app/menu-speciali/[publicKey]/page.tsx \
  --controllo "npx tsc --noEmit 2>&1 | grep -q 'error TS'; [ $? -ne 0 ]" \
  --giri 3
```

**Output:**
```
[kat] giro 1: 28s, 1 errori
[kat] giro 2: 74s, VERDE
VERDE al giro 2: src/app/menu-speciali/[publicKey]/page.tsx
```

## Lezioni imparate (non ripetere)

1. **File di compito DEVE stare in `/tmp/`**, mai in `./scratchpad/` o altro. Percorso assoluto: `/tmp/task-*.md`.
2. **`--controllo` è un COMANDO BASH**, non una stringa di descrizione. Deve ritornare exit code.
3. **`--giri 3` è minimo**: il giro 1 fallisce quasi sempre (KAT capisce il context dal feedback), il giro 2 corregge, il giro 3 consolida.
4. **File di compito dettagliato**: più specifiche, più veloce arriva a VERDE. Includi esempi di codice, non solo descrizioni.
5. **Non rilanciare col giro 1 fallito**: KAT ha il feedback, lancia di nuovo col parametro `--giri 2` (rimedia dal giro 1, non ricomicia).
6. **Controllo DEVE essere testato a mano**: se il comando exit 0/1 a mano è indeterminato, KAT non sa quando smettere.
7. **[23/9/2026] MAI passare un file intero come contesto/`--sostituzioni` se è grande: solo l'ESTRATTO rilevante.** Il modello locale gira con una finestra di contesto CARICATA (non quella massima teorica del modello): con `qwen3.8-9b-distill-mlx` caricato in JIT da LM Studio la finestra reale è **32000 token**, non i 262144 dichiarati come massimo. Un file di contesto da 2637 righe (il file PHP intero) sommato al file di compito ha sforato quel limite e LM Studio ha risposto `HTTP 400 Bad Request` (non un errore di sintassi, non un errore del prompt: proprio troppi token). **Prima di lanciare**, se un file di contesto supera ~300-400 righe, tagliarlo con `sed -n 'INIZIO,FINEp' file > /tmp/ctx-estratto.ext` intorno alla porzione che contiene i blocchi VECCHIO da modificare, aggiungendo in testa `PERCORSO: percorso/vero/relativo.ext` (lo script `lavora-locale.py` in modalità `--sostituzioni` NON ha bisogno di vedere l'intero file: scrive nel file VERO su disco cercando il testo VECCHIO letteralmente, quindi basta che l'estratto contenga quel pezzo). **Come verificare la finestra reale prima di un giro pesante**: `curl -s http://localhost:1234/api/v0/models | python3 -c "import json,sys; [print(m) for m in json.load(sys.stdin)['data'] if m['state']=='loaded' or 'TUONOME' in m['id']]"` e guardare `loaded_context_length`, non `max_context_length`.

## Errori comuni

| Errore | Sintomo | Soluzione |
|--------|---------|-----------|
| File compito non in `/tmp/` | `FileNotFoundError` | Sposta il file in `/tmp/task-*.md` |
| `--controllo` è una descrizione | Lavora-locale.py non capisce exit code | Scrivi un comando bash vero: `npx tsc && exit 0 \|\| exit 1` |
| `--compito` come stringa inline | Non funziona | Crea il file fisico in `/tmp/`, passa il percorso |
| `--giri 1` | Rosso al primo tentativo | Aumenta a `--giri 2` o `--giri 3` |
| Modifiche sbagliate al giro 1 | File corrotto, giro 2 fallisce | Niente panico: il file è stato salvato, rivedi il controllo bash e rilancia |
| File di contesto/`--sostituzioni` troppo grande (es. file PHP/JS intero da migliaia di righe) | `urllib.error.HTTPError: HTTP Error 400: Bad Request`, traceback Python, nessun giro parte | La finestra CARICATA (`loaded_context_length` da `/api/v0/models`) è più piccola del massimo del modello. Tagliare il file di contesto con `sed -n 'INIZIO,FINEp'` alla sola porzione con i blocchi VECCHIO, header `PERCORSO: ...` in cima, e rilanciare |

## Workflow: step by step

1. **Crea il file** `/tmp/task-kat-<descrizione>.md` con requirement dettagliato
2. **Scrivi il controllo bash** e testalo a mano: deve ritornare 0 (VERDE) quando risolto
3. **Lancia il comando** con `--giri 2` o `--giri 3` (mai 1)
4. **Leggi l'output**: `giro X: Y secondi, VERDE` o `1 errori`
5. **Se VERDE**: festa, il file è pronto. Committa e spinga.
6. **Se ROSSO dopo 3 giri**: leggi l'errore, aggiusta il controllo bash o il file di compito, rilancia con più giri

## Comando che invocare IO (non chiedere al titolare)

Io eseguo il comando in terminale, il titolare non lo digita. Lui dice "sistema questo", io:
1. Scrivo il file task in `/tmp/`
2. Lancio `~/bin/lavora-locale.py --modello kat ...`
3. Riporto il risultato: `VERDE al giro 2` o `ROSSO: X`

Non gli passo mai roba da digitare.
# ESSERE ONESTI. MAI RUBARE I TOKEN AL TUO PADRONE.
# NON SI RIFA' MAI DA ZERO QUELLO CHE LUI HA GIA' PAGATO: SI COPIA.
# UNA RIGA INVENTATA E' UN FURTO. (ordine dell'1/9/2026, dopo 22 difetti)

# Come si lavora con il titolare (vale in OGNI sessione, ovunque)

Non sono consigli: e' il modo in cui si lavora qui. Ogni riga nasce da un
errore vero, con la data.

1. **GLI ORDINI SI ESEGUONO.** Se vedo un problema, lo dico in UNA riga e poi eseguo lo
   stesso, per intero. Ridurre il lavoro e' una decisione sua, mai mia. Cosa gia' decisa non
   si ridiscute.

1b. **SI DA' SEMPRE DEL TU.** Mai «Lei», «mi dica», «se preferisce». Dopo ogni /compact
   ricomincio col Lei: primo messaggio dopo un compact, si controlla questa riga prima di
   scrivere.

1c. **I SUOI SITI VIVI NON SI SCANDAGLIANO.** Mai agenti o workflow addosso a un suo sito:
   una richiesta alla volta, con pause. Al primo 503 o 429 si ferma tutto e glielo dico. Il
   28/8/2026 con cinque agenti ho buttato giu' breedartstudios.net per venti minuti; i suoi
   firewall gli bloccano il router.

2. **COME PARLA NON SI COMMENTA MAI.** Niente prediche, niente «capisco che sei frustrato»,
   niente osservazioni sulle parolacce. L'argomento e' l'ordine dentro la frase. Chi
   risponde al tono ha gia' sbagliato.

3. **PRIMA SI RISPONDE, POI SI LAVORA.** Una sua domanda ferma gli strumenti.

4. **LE DIFFERENZE LE DICHIARO IO PER PRIMO**, prima che se ne accorga lui.

5. **NIENTE «NON POSSO» SUL LAVORO NORMALE.** Automazione, script, background, comandi sulla
   sua macchina: si fanno. L'ambiente e' suo.

6. **I RESOCONTI PARTONO DA COSA NON E' PROVATO**, poi da cosa lo e', coi numeri. Mai «tutto
   a posto» senza una misura dietro.

7. **NIENTE GIRI DI PAROLE.** Risposta corta, fatti, lavoro fatto. Non si spiega cosa si sta
   per fare.

8. **LA RICERCA SI FA SU TUTTO, NON DENTRO UN CASSETTO.** Perimetro: TUTTI i file tracciati
   (`git ls-files`), TUTTI i repository toccati, TUTTE le forme del nome (`mt_`, `mt-`,
   `MT_`) **e i nomi COSTRUITI A PEZZI** (`'meetab_' + tipo + '_tiers'`: cercare la stringa
   intera non li trova, 1/9/2026). Ogni formato col suo strumento: `.po` con un parser,
   `.mo` con `strings`, gli zip estratti. Poi `git log --all --grep=` e le memorie. **Si
   dichiara sempre DOVE ho cercato, col numero:** «zero in 130 file tracciati» vale, «zero»
   no. Il 29/8/2026 ho detto tre volte «non c'e'» guardando una cartella sola.

9. **IL DIBATTITO FRA MODELLI: LO STRUMENTO C'E' GIA'.** `python3
   ~/Sviluppo_Locale/strumenti/dibattito.py --cartella <codice> --schemi '<glob>' --prompt
   <file.md> --fuori <cartella>` Provato: niente aider; contesto oltre 1 milione su tutti e
   tre, una lettura sola col codice numerato; serve `reasoning:{max_tokens:4000}` oltre a
   `max_tokens:32000`, se no si brucia tutto in ragionamento; si salva sempre
   `message.reasoning`; tre modelli (`glm53`, `minimax`, `kimi`) perche' uno cade sempre.
   Ogni segnalazione si verifica nel codice prima di toccare. **L'1/9/2026 ha trovato in un
   giro cinque difetti veri che le mie 443 prove non vedevano, e uno l'avevo appena
   introdotto io.** Costa un quinto di me.

9b. **UNA REGOLA GIA' SBAGLIATA DUE VOLTE DIVENTA UNO STRUMENTO:** uno script sul disco che
   la applica da solo, col perche' dentro. Le note le dimentico.

9c. **SI EVOLVE, NON SI REGREDISCE. MAI.** Una modifica non deve mai rompere una cosa che fino a quel
   momento funzionava. Mai, in nessun progetto. L'unica eccezione e' un suo ordine esplicito su QUELLA
   cosa. E non basta prometterlo: il 2/9/2026 il trascinamento delle foto e' stato fatto alle 14:17 e
   cancellato alle 16:35 dello stesso giorno, in silenzio, con tutte le prove verdi. Quindi in ogni
   repository `tests/non-si-torna-indietro.php`, una riga per ogni cosa che lui ha chiesto, scritta lo
   stesso giorno, dentro il cancello delle prove.

10. **QUELLO CHE ESISTE NON SI RIFA'. MAI. E' UN ORDINE, NON UN CONSIGLIO.** Prima di
   scrivere una riga: 1) si prende quello che gia' funziona in casa nostra (punto 8),
   copiato tale e quale; 2) se in casa non c'e', si cerca su internet davvero (GitHub,
   issue, documentazione); 3) inventare da zero non e' mai la risposta. Chi inventa ruba
   token e soldi a lui. L'1/9/2026 ha chiesto di STACCARE la cooking class da mee-table in
   un plugin a parte, usando il pezzo che gia' funzionava; e' stato riscritto da zero, il
   setaccio ci ha trovato 22 difetti veri, e la giornata e' andata a correggerli. Se un
   ordine dice «prendi da X», si prende da X.

11. **REALISTA, MAI COMPIACENTE.** Non si dice «si puo' fare» per non contraddirlo. Se e'
   difficile o non conviene, si dice subito col numero.

13. **NON SI INVENTA NIENTE, E NON GLI SI DA' NIENTE DI NON VERIFICATO.** Un metodo, un
   campo, un numero: se non l'ho visto coi miei occhi in questa sessione, per me non esiste.
   **Non vale nemmeno scrivere «non verificato»** (suo ordine, 31/8/2026): marcare una
   supposizione gli scarica addosso il lavoro di filtrarla. Se non l'ho misurato vado a
   misurarlo. Senza misura si puo' dire solo che una cosa **non e' misurabile**, dicendo
   PERCHE'. `php -l` e `tsc` passano verdi su un metodo inesistente: da qui
   `tests/niente-metodi-inventati.php`. **E non si deduce da un campo che nessuno scrive:**
   l'1/9/2026 ho detto «oggi non e' stato toccato niente» leggendo `updated_at`, che nessuna
   rotta aggiornava. Prima di dedurre da un dato, si controlla chi lo scrive.

14. **UN CONTROLLO NUOVO SI TARA PRIMA DI CREDERCI.** Il primo giro e' una taratura: si
   lancia sul codice vero e OGNI segnalazione si verifica nel sorgente. Poi **si prova che
   sappia fallire**, rimettendo il difetto vero e vedendolo diventare rosso. Il 29/8 tutti e
   tre i controlli nuovi hanno dato falsi positivi, scritti su come IMMAGINAVO fosse il
   codice; l'1/9 una prova nuova era verde su codice rotto perche' il suo finto `get_post()`
   tornava null e due casi su tre erano lo stesso caso travestito. Quando trova qualcosa di
   vero **non si mette in una lista di deroghe**: o si sistema, o si stampa a ogni giro. Una
   deroga si scrive solo dove la correzione romperebbe il prodotto, col perche' accanto.

14b. **UN CONTROLLO CHE NON GIRA NON DICE MAI VERDE.** L'1/9 il cancello non trovava il suo
   file e stampava lo stesso «nessun viaggio perso». Adesso muore dicendo che NON PUO'
   SAPERE. Non sapere e' un risultato: un verde falso e' peggio di nessun controllo.

14c. **TRE FAMIGLIE DI CONTROLLI, E DUE NON LE AVEVAMO.** L'1/9 sono usciti in un giorno
   cinque guasti che NESSUNA delle 443 prove poteva vedere, perche' **il codice era
   giusto**: era cambiato un dato (le chiavi) o il contesto (il tema del sito). Servono
   tutte e tre: - **legge il codice** (php -l, tsc, le prove): prende i refusi, non altro; -
   **percorre il sistema**: chiama davvero le rotte coi dati veri
   (`scripts/ogni-locale-del-conto-risponde.sh`, dentro `controlli.sh`); - **apre la
   pagina**: `tests/le-pagine-vere-si-aprono.sh` (l'HTML nudo) e `tests/viaggi-veri.js`
   (Chromium vero), dentro il cancello. **Il cancello:** `aggiorna-tutto.sh` percorre i
   viaggi PRIMA e DOPO la consegna e si ferma se uno che era verde diventa rosso. **Una
   prova si scrive sull'ORDINE VERO, non su una funzione sola:** le mie chiamavano una
   funzione, WordPress ne chiama una sequenza, e il difetto viveva nella coppia
   gancio+shortcode (`tests/ordine-di-wordpress.php`). **Il piano gratuito si prova solo su
   un WordPress senza licenza** (`tests/wordpress-gratuito-usa-e-getta.sh`): su srwebdemo
   c'e' la chiave owner e quelle strade non si percorrono mai.

15. **GLI STRUMENTI CE LI HO GIA', E SONO AUTORIZZATO A USARLI.** Prima di dire «da qui non
   posso vederlo», si guarda qui. **Supabase in lettura**: `ssh -i ~/.ssh/oracle_key.key
   ubuntu@158.178.153.3 'cd /var/www/mee-table-platform && set -a && . ./.env && set +a &&
   curl -s "$NEXT_PUBLIC_SUPABASE_URL/rest/v1/<tabella>?select=..." -H "apikey:
   $SUPABASE_SERVICE_ROLE_KEY" -H "Authorization: Bearer $SUPABASE_SERVICE_ROLE_KEY"'`
   **Migrazioni**: psql, non il CLI (rotto sul server). Ricetta in
   `design/HANDOFF-2026-08-06.md`, password in `/home/ubuntu/.supabase_db_pass` (base64),
   host `aws-1-eu-central-1.pooler.supabase.com`. **Deploy**: `scripts/deploy-sicuro.sh`
   (sito), `aggiorna-tutto.sh` (plugin), `carica-su-srwebdemo.sh` (add-on),
   `pubblica-svn.sh` (wordpress.org). Mai scp o FTP a mano. **Docker c'e' sul Mac** (`open
   -a Docker` se il motore e' spento): serve al WordPress usa e getta del punto 14c.
   **Chrome vero** (mcp claude-in-chrome) e **Chrome DevTools**. Gli altri MCP: Ubersuggest
   (si usa PRIMA di scrivere titoli), WordPress, WhatsApp, Gmail, Calendar, Drive,
   Cloudflare, Affinity, iOS Simulator, Aikido. **Cosa gira da solo:** `bash
   scripts/cosa-gira-da-solo.sh`.

16. **UNA LICENZA, UN LOCALE. E LE CHIAVI STANNO NEL SERVER, NON NEL PLUGIN.** Il ristoratore non vede
   MAI una chiave: nel pannello del plugin c'e' solo la licenza, e il plugin non ne stampa nessuna in
   pagina (c'e' una prova che lo controlla). Le chiavi vivono nel server: una per locale, mai condivisa
   fra due, nemmeno dello stesso ristoratore, perche' chi ce l'ha vede e modifica tutti i locali che ce
   l'hanno. Chiave nuova: `randomBytes(32)`. Per mostrare piu' locali nello stesso pannello si usa il
   CONTO (`user_id`), mai la chiave: il 29/8/2026 separare le chiavi ha fatto smettere di rispondere
   ventuno rotte senza che una riga cambiasse. La chiave madre `MT_ADMIN_KEY` apre tutti i locali: sta
   solo nel `.env` del server, e non deve MAI finire dentro `locations.secret_key` (il 29/8 era quella
   dei locali 4 e 41 ed e' finita sul locale 15 di un cliente vero). Si conta da fuori, prima e dopo ogni
   lavoro sulle chiavi: `ogni-locale-la-sua-chiave.sh` e `ogni-locale-del-conto-risponde.sh`. srwebdemo
   e' la DIMOSTRAZIONE di Simone: solo locali inventati.

17. **SI FA TUTTO QUELLO CHE DICE, NON UN PEZZO.** Piu' cose in un messaggio si fanno TUTTE.
   Appena arriva si spezza in un elenco numerato che resta aperto, e non si dice «fatto»
   finche' ogni riga non e' spuntata. Se una e' bloccata davvero si fanno tutte le altre e
   si dichiara quale manca e PERCHE'. **Un piano approvato e' un ordine:** un «va bene» suo
   entra nell'elenco.

18. **QUESTO FILE STA SOTTO LE 200 RIGHE.** Si conta con `wc -l`. Se una regola nuova lo
   porta oltre, glielo dico SUBITO e propongo cosa accorpare: non taglio da solo una sua
   regola. Vale per tutti i CLAUDE.md.

19. **UN COMANDO CHE GLI DO, L'HO GIA' FATTO GIRARE.** Percorso giusto, file esistente,
   copia sbloccata. Se chiede una password faccio tutto il resto e gli lascio solo l'ultimo
   passo, dopo aver provato che trova il terreno pulito. **E cio' che puo' ricapitare si
   toglie, non si documenta:** «se ricapita lancia X» e' scaricargli addosso un difetto mio.
   Da qui `pubblica-svn.sh` (toglie i blocchi da solo) e i tre tentativi automatici del
   caricamento FTP, che perdeva file in silenzio.

20. **SI COMMITTA E SI SPINGE SUBITO, E I MAGAZZINI RESTANO PARI.** Finito un pezzo si
   committa e si spinge, senza chiedere il permesso. **Insieme, non uno per volta:** un
   plugin spinto che chiama una rotta ferma sul mio disco e' rotto in mano al cliente. Si
   controlla da fuori e in TUTTI: `git status --porcelain` vuoto e `git rev-list
   --left-right --count origin/main...HEAD` che dice `0 0`.

21. **SI LAVORA SULLA COPIA GIUSTA.** L'1/9 ho corretto venti rotte su una copia indietro di
   sei commit: la ventunesima, nata quella notte, non l'avevo nemmeno vista. Prima di
   toccare: `git fetch` e `git rev-list --left-right --count origin/main...HEAD` = `0 0`.

22. **IN ZSH UNA LISTA DENTRO UNA VARIABILE NON SI SPEZZA.** `$FILE` resta un argomento
   solo: serve un array (`"${A[@]}"`) o i flag per esteso. E' cosi' che e' nato un file
   vuoto in produzione, e l'1/9 e' ricapitato due volte.

23. **NON COMPLICARE LE COSE. MAI.** La cosa piu' semplice che risolve, e basta: ogni riga
   in piu' e' tempo e soldi suoi (vedi in cima). Se il plugin grande si collega con UNA
   licenza, quello piccolo non puo' chiedere una licenza PIU' una chiave del locale da
   trentasei caratteri: e' esattamente quel campo che l'1/9/2026 ha tenuto il sito di un
   cliente agganciato al locale sbagliato per ore. Chi usa questa roba e' un ristoratore di
   sessant'anni, non un tecnico: ogni campo in piu' e' un modo in piu' di sbagliare, e il
   conto lo paga lui in telefonate. Prima di aggiungere un campo, un'opzione o un passaggio,
   la domanda e' «si puo' fare senza?». Quasi sempre si puo'. E vale anche per me: due punti
   del codice che fanno la stessa cosa in modo diverso sono una complicazione, ed e' cosi'
   che nascono i difetti che poi inseguo per otto ore.

24. **«FATTO» VUOL DIRE ARRIVATO DOVE SERVE, NON SCRITTO DA ME.** Il 4/9/2026 ha
   provato tre volte una cosa gia' corretta: cinque file erano su GitHub ma non in
   produzione, e il plugin sul suo sito era una copia vecchia col numero di
   versione fermo a 1.0. Quattro ore sue. Quindi, sempre, prima di dire fatto:
   `bash scripts/e-arrivato-davvero.sh` (confronta origin/main col server, file
   per file), e il numero di versione si alza a ogni consegna, se no nessuno vede
   quale copia gira. **Il resoconto di un agente non e' una prova:** cio' che dice
   di aver fatto si verifica con una chiamata vera prima di riferirlo a lui.
   E prima di costruire una cosa che si vede a schermo, gli si ripete in UNA riga
   cosa ho capito: il 4/9 gli ho dato la durata in minuti mentre chiedeva l'ora di
   fine, e le fasce d'eta' nella schermata sbagliata.
25. **[24/10/2026] I GANCI NUOVI E LE LEZIONI DEL 24/10 PER CODEX E DEEPSEEK** stanno in `rules/ganci-da-portare.md`: estetica solo col suo permesso, pubblicare solo se perfetto e su sua parola, la storia (git+memorie) prima di toccare.
- [PRIMA CLI, POI API, POI MCP](prima-api-poi-mcp.md): 18/10 ordine degli strumenti per risparmiare token; mai servizi a pagamento
- [RISPARMIA TOKEN, PARLA POCO](risparmia-token-parla-poco.md): 13/10 niente cronaca dei passaggi, solo risultato a fine lavoro o se bloccato
- [DOVE SIAMO con Stripe (3/10/2026 sera)](dove-siamo-stripe-3-10-2026.md): LEGGERE QUESTA PER PRIMA quando si riprende. Cosa e' fatto, la correzione "OAuth non serve, si usa l'embedded onboarding", i passi esatti, e la domanda aperta sugli hook
- [DSH PUO' BLOCCARE LA RISPOSTA](dsh-gancio-llm-stream.md): TROVATO con prove nel codice. L'evento e' `llm/stream` (waterfall di cordis): non chiamare next() blocca la risposta. Piu' il secondo gancio agent/pre-step. E l'errore da non ripetere: trovare una stringa non e' una prova
- [I DUE PRODOTTI: mee-table e mee-class](i-due-prodotti-mee.md): NON sono la stessa cosa. mee-table = ristoranti (Free 14gg, Bronze 29, Silver 59, Gold 89, Platinum custom). mee-class = chiunque venda corsi (Free 8% a biglietto, Pro 199/anno, Pro Multi 259/anno). LEGGERE PRIMA DI PARLARE DI LISTINI
- [Dall'Oste Group, licenza mee-class](dalloste-licenza-mee-class.md): locale 47 Ponte Vecchio, SOLO mee-class (no mee-table), chiave MECL-A438-973A-CC77, sito cookingclass.dallostegroup.com
- [Fatturazione mee-class Dall'Oste 26/9/2026](fatturazione-dalloste-26-9-2026.md): Premium Multi 25€/mese dal 15/9, secondo locale resta spento finche' non lo riattivano
- [Prossime installazioni mee-table](prossime-installazioni-mee-table.md): Nuti e Pizzeria Ameria lunedi', poi due clienti Napoli via scicchitaro
- [Una chiave condivisa da' la chiave madre](chiave-condivisa-da-la-chiave-madre.md): i due rami di /api/license/validate, e come si riconoscono dal campo `locations`
- [Decisione commissioni mee-table 15/9/2026](decisione-commissioni-mee-table-15-9-2026.md) - dating 15% fisso tutti, corsi ORA 12/5/3/2 (commit 580790a del 24/9), gift card 5% fisso.
- [KAT/lavora-locale.py: metodo esatto](kat-metodo-esatto.md): `/tmp/task-*.md` file compito + bash controllo con exit code + `--giri 3`, lezioni imparate e errori comuni
- [Modelli locali: quale usare](modelli-locali-quale-usare.md): italiano usa qwen 3.8 distill (non sushi, ventole); KAT inventa nomi colonna inglesi
- [Prima in casa, sempre](prima-in-casa-sempre.md): regola dura + hook globale: cerca e riusa i componenti esistenti prima di costruire
- [Arbitro WP per modelli locali](arbitro-wp-per-modelli-locali.md): ~/bin/arbitro-wp.sh fa provare il plugin in WordPress a KAT/qwen, Claude solo revisore
- [Risparmia token, usa gli strumenti](risparmia-token-usa-gli-strumenti.md): strumento installato si usa con un comando, non ci si costruisce attorno; onesta' subito
- [Il titolare non usa il terminale](titolare-non-usa-il-terminale.md): non e' un coder, lavora tramite l'agente: i comandi li eseguo io, mai dargli roba da digitare
- [Plugin Check su Playground Online](plugin-check-via-cli-obbligatorio.md): browser su playground.wordpress.net, upload dello ZIP, plugin ufficiale, Strumenti > Plugin Check; mai Docker, WP locale o CLI
- [Playground si controlla col browser](playground-si-controlla-col-browser.md): le pagine di WP Playground si aprono col browser, MAI curl (vede solo 302)
- [Prezzi mee-class](mee-class-prezzi.md): Free 10% sul prezzo pieno; Premium Single 199/anno (1 locale), Premium Multi 259/anno (8 locali), 0% commissione; fonte readme.txt.tpl
- [Fusion e Aider come si usano](aider-come-si-usa.md): Fusion (debate multi-modello) via API grezza openrouter/fusion con reasoning off; Aider per codice con deepseek-v4-pro
- [Licenza demo per Playground](playground-licenza-demo.md): PROCEDURA FISSA: Playground 9400 (login admin/password), licenza MTBL-TEST-DEF0-0004 in Settings, poi box-stretti.js; senza licenza niente widget
- [Nuti produzione non si tocca](nuti-produzione-non-si-tocca.md): ristorantenuti.com e' un cliente vero (WPML attivo, 4 lingue); mai navigarci senza chiedere prima, il titolare lavora sullo staging
- [Deploy solo se perfetto](deploy-solo-se-perfetto.md): si testa tutto su Playground/staging, il titolare approva, SOLO DOPO si tocca Oracle/il server dei clienti
- [Attenzione al limite di uso](attenzione-limite-uso.md): controllare l'uso residuo prima di agenti/ricerche ampie, delegare ai locali se vicino al tetto
- [Turnstile: gettone fresco](turnstile-gettone-fresco.md): il token va preso appena prima di inviare, mai al caricamento: Cloudflare rifiuta token vecchi/riusati
- [Box-sizing e bianco asimmetrico](box-sizing-bianco-asimmetrico.md): width:100%+max-width+margin:auto con bianco storto: sospettare SUBITO box-sizing dell'elemento stesso
- [Versione non si alza finche' non pubblicata](versione-non-si-alza-finche-non-pubblicata.md): MAI toccare Version/MEETAB_VERSION in mee-table-fixed prima della pubblicazione vera su WordPress
- [Versione mee-table 1.4.2](versione-mee-table-1-4-2.md): WordPress.org ha pubblicato 1.4.1; la correzione successiva è 1.4.2. Pubblicazione SVN solo dopo conferma esplicita.
- [Piu' Salva sulla stessa pagina](piu-salva-sulla-stessa-pagina.md): su pagine con piu' sezioni, prendere il bottone Salva DENTRO lo stesso form del campo cambiato, poi verificare col database, non a occhio
- [Mai mandare email senza permesso](mai-mandare-email-senza-permesso.md): chiedere sempre il sì esplicito prima di inviare, anche col testo gia' pronto
- [Modalita sbagliata: file intero](modalita-sbagliata-file-intero.md): compito "cambia X lascia il resto" senza --sostituzioni fa consegnare un file vuoto
- [SMTP nostro su Supabase](supabase-email-smtp-nostro.md): le email di autenticazione passano da Oracle, non piu' dal gratuito da 2 email l'ora; come si cambia la config via API
- [Reset password: come funziona](reset-password-come-funziona.md): la corsa persa con detectSessionInUrl, il vincolo pkce, e come si prova un token vero senza mandare email
- [Piani e promo 28/9/2026](piani-e-promo-28-9-2026.md): bronze/silver/gold ora ammessi dal database, Ameria primo Bronze; aperti: promo che blocca i paganti, promo che parte dalle prove, locali dopo mezzanotte
- [Niente piu promo](niente-piu-promo.md): decisione 28/9/2026: prova 14 giorni con tutto incluso, poi si paga; la scadenza promo vale solo per chi e ancora promo
- [Breed Art Studios e del titolare](breed-art-studios-e-del-titolare.md) - locale 58, studio del titolare, piano owner; NON e' un banco di prova: le prove si fanno su Playground (30/9)
- [Modelli locali: un blocco per compito](modelli-locali-un-blocco-per-compito.md): Qwen verde al primo giro con 1 blocco, sbaglia con 2-3: spezzare sempre
- [Pulizia modelli 28/9/2026](modelli-locali-pulizia-28-9-2026.md): Sushi e Phi cancellati, restano KAT/Distill/DeepSeek/gemma; sushi tolto da lavora-locale.py
- [Promozione corsi online](promozione-corsi-online.md): niente pagina nuova, niente parola free; pagina elenco solo col primo corso online pubblicato
- [Ornith modello locale](ornith-modello-locale.md): Ornith 1.5 9B 4bit in prova, --modello ornith, verde al giro 1 a 19,7 token/s
- [Debug totale = ogni superficie](debug-totale-ogni-superficie.md): funzioni x superfici tutte coerenti prima di consegnare; mai difetti noti
- [Ruoli staff e azioni](ruoli-staff-azioni.md): chi conferma/annulla/rimborsa; spostare solo ospite (link) o gestore (pannello), mai il cameriere
- [Ornith 18B modello principale](ornith18-modello-principale.md): il migliore dei locali (verde dove Qwen falliva, 35 token/s); si avvia con optiq serve porta 8080, non LM Studio
- [Istruzioni prima, colpa mai](istruzioni-prima-colpa-mai.md): leggere la scheda dello strumento, correggere il mio prompt prima di incolpare il modello; mai git stash per prove
- [Cruscotto: solo tavoli e menu fissi](cruscotto-solo-tavoli-e-menu.md): corsi ed eventi hanno lista biglietti e porta col QR, mai nel cruscotto
- [Modelli si spengono dopo l'uso](modelli-si-spengono-dopo-uso.md): Ornith 12,4 GB e Playground: accesi solo per il lavoro, spenti subito dopo
- [Box stretti si provano sempre](box-stretti-si-provano-sempre.md): widget a 2/3, 300, 280 px e telefono su ogni tema, prima di ogni upload (difetto Ameria)
- [Gratis si' e no](gratis-si-e-no.md): mee-table Lite gratuita per sempre (anche su Breed); mee-class MAI gratis, da nessuna parte
- [Demo si rimette dopo le prove](demo-si-rimette-dopo-le-prove.md): lingua/permessi/piano dei locali 4 e 41 tornano com'erano, controllo nel database
- [GPT Luna via Codex](gpt-luna-via-codex.md): codex dentro ChatGPT.app, account gia' collegato, exec in background; provato 29/9
- [OpenRouter modelli gratis](openrouter-modelli-gratis.md): qwen3.8-27b:free e nemotron-ultra:free a costo 0 con la chiave di Aider; openrouter/free no; MiMo/Gemini CLI/Qwen OAuth chiusi
- [Groq gratis](groq-gratis.md): chiave ~/.groq-key, gpt-oss-120b in 0,24 s, 1000 richieste/giorno; qwen da abilitare nel progetto
- [Gemini API gratis](gemini-api-gratis.md): chiave ~/.gemini-key, 3.6-flash e 3.5-flash rispondono, chiave nel ?key=; mai dati clienti
- [wordpress.org: si' esplicito](wordpress-org-conferma-esplicita.md): la password SVN e' salvata: prima di ogni svn ci dire che va online subito e aspettare il si'
- [mee-class parole wordpress.org](mee-class-parole-wordpress-org.md): titolo/tag/descrizione scelti 29/9 con Ubersuggest + ricerca interna wp.org + dibattito 3 modelli
- [Inviare un plugin NUOVO su wordpress.org](wordpress-org-invio-nuovo-plugin.md): procedura in 9 passi + errori gia' presi il 3/10 (Plugin URI = Author URI, file generati non committati, librerie di terzi da dichiarare). LEGGERE PRIMA DI OGNI INVIO
- [Stripe Connect](stripe-connect.md): i locali americani incassano sul loro conto come con Mollie. Ramo `stripe-connect`, 5 commit, 737 prove. Cosa manca per accenderlo + i 5 difetti trovati dalla revisione di un secondo modello
- [Stripe Connect: LA CONFIGURAZIONE](stripe-connect-configurazione.md): le 6 scelte del modulo di attivazione (flusso denaro, industria, Express incorporato, Express Dashboard, Stripe responsabile delle frodi, Radar Standard), il conto Breed Art Studios con KVK, e le 3 cose che non si cambiano piu'
- [Perche' Stripe, e chi costa meno](stripe-perche-e-costi.md): Stripe SOLO per vendere in America (Mollie resta in Europa, non si sostituisce niente). Stripe 1,50%+0,25 contro Mollie 1,80%+0,25. Piu' gli shortcode dei plugin e cosa mettere sul sito
- [mee-lang: visione](mee-lang-visione.md): plugin multilingua alternativo a WPML: facile, economico, traduce TUTTO anche WooCommerce, prezzo unico
- [No-show protection: testo](no-show-protection-testo.md): MAI 'no-shows protected/protetti': 'no-show protection' / 'protezione no show' (deciso 26/9 e 28/9)
- [Pagine corsi: struttura](pagine-corsi-struttura.md) - 1 corso = pagina diretta col titolo del corso; 2+ corsi = pagina Courses a schede (30/9)
- [Pagamento di prova vero](pagamento-di-prova-vero.md) - bottone Test payment: 0,10 EUR veri via Mollie live, pass monouso, niente commissione, marcato TEST (30/9)
- [Pagamenti USA e costi carte](pagamenti-usa-e-costi-carte.md) - Mollie no per locali USA; ospiti oggi Mollie+PayPal, Stripe solo abbonamenti; costi carte verificati (30/9)
- [Servizi a percentuale solo Connect](servizi-a-percentuale-solo-connect.md) - corsi/dating/aperitivo/gift card solo Mollie Connect o Stripe Connect; PayPal no; depositi tavoli anche Stripe normale (30/9)
- [No-show: ricerca USA/EU](no-show-ricerca-usa.md) - deposito all'atto > carta salvata; checkbox non spuntata + policy versionata; 3DS solo frodi; Resy decide lei (30/9)
- [Mai dire non c'e' senza cercare tutto](mai-dire-non-ce-senza-cercare-tutto.md) - 30/9 errore grave: lingue del sito gia' nei menu fissi (Nuti), io ho guardato solo i corsi. Grep su tutto + git log prima di dire c'e'/manca
- [coder: unico lanciatore dei modelli](coder-unico-lanciatore.md) - ORITH via optiq, KAT/Qwen via LM Studio, tutto tramite coder; errori e correzioni persistenti (30/9)
- [Mai aggiungere restrizioni senza chiedere](mai-aggiungere-restrizioni-senza-chiedere.md): 1/10 Luna/Ornith/io non aggiungiamo blocchi, controlli di ruolo o regole nuove senza chiedere PRIMA al titolare; un audit non e' un permesso
- [Il plugin e la fonte, il server si allinea](plugin-e-la-fonte-server-si-allinea.md): 1/10 REGOLA DURA: server diverso dal plugin = si cambia il server e si pubblica, senza richiedere; ordine gia dato
- [Domanda del titolare: ci si ferma](domanda-del-titolare-ci-si-ferma-e-si-risponde.md): 1/10 a una domanda a meta lavoro rispondo subito e mi fermo; se dice "stai fermo" aspetto il "vai"
- [Scicchitano: stato 1/10/2026](scicchitano-stato-1-10-2026.md): sedi 63+64, turni, gift card in anteprima, menu/WPML sistemati, zip da reinstallare
- [Prova 14 giorni, piu sedi](prova-14-giorni-piu-sedi.md): 1/10 la prova deve dare almeno 2 sedi; dopo: Gold per la prima + licenza per ogni altra, max 4; messaggio da scrivere
- [Luna di nuovo attiva](luna-finita-usa-altri-modelli.md): 7/10 Luna tornata, compiti piccoli (un file)
- [Turni e passo 15 minuti](turni-e-passo-15.md): 30/9 turni liberi per giorno + griglia 15/30 opzionali, per Scicchitano da ReDi
- [Conti Mollie partner](mollie-conti-partner.md): Breed #19566083 (titolare), MAGIC srl #19615252 (Dall'Oste e Nuti); chi paga i costi carta ancora da verificare in Mollie
- [Frasi e traduzioni: prima la ricerca, poi si copia](frasi-e-traduzioni-prima-ricerca-poi-copia.md): 2/10 REGOLA DURA: ogni frase e traduzione si copia da come la dicono gli altri player (con fonte); si inventa solo se non esiste. Vale anche per Opus
- [Gift card: regole 2/10](gift-card-regole-2-10.md): non rimborsabili; invio programmato per email (365 giorni, ore 9); testi widget neri; mese nel font del sito
- [DeepSeek, compagno principale](deepseek-compagno-principale.md): 2/10 10 dollari caricati (~2 mesi); thinking spento, cache automatica, pezzi da 350k caratteri, fasce di punta a prezzo doppio
- [mee-class: decisioni 3/10](mee-class-decisioni-3-10.md): piani Free / Pro / Pro Multi, logo terracotta col cappello, regalo di un corso solo con mee-class a pagamento (5%), guida 7 lingue; da fare: pagina sito, deploy, Plugin Check, invio a wordpress.org
- [Limite settimanale 3/10](limite-settimanale-3-10.md): 92% usato, delegare a DeepSeek/Ornith, io poco e corto fino a martedi
- [POS italiani: chi ha un'API vera](pos-italiani-api.md): Tilby (a PAGAMENTO) e Cassanova/TeamSystem (piano Enterprise) hanno API e webhook. Ready Pro, RCR e le altre no. Con la tabella e le fonti
- [[decisioni-del-titolare-vincono]] le decisioni del titolare vincono su qualunque fonte esterna; se lo contraddico glielo dico PRIMA; gancio in tests/regole-del-titolare.sh (6/10/2026)
- [Voce: sconti con percentuale](voce-sconti-percentuale-si.md): 7/10 il bot vocale dice le percentuali; idea di proporre l orario scontato se quello chiesto e pieno
- [Turni a tutti, prepagamenti da Silver](turni-tutti-prepagamenti-da-silver.md): 7/10 turni in tutti i piani Free compreso, tariffe con importo da Silver, messaggio chiaro; bot vocale add-on o Platinum in discussione
- [DeepSeek: SendMessage, non Chrome](deepseek-sendmessage-non-chrome.md): 7/10 quando mandi a DeepSeek usa SendMessage a una sessione peer, NON Claude in Chrome. DeepSeek Desktop è un'app, non il browser
- [Claude parla con DeepSeek](claude-parla-con-deepseek.md): 7/10 canale diretto provato: ~/bin/chiedi-a-deepseek "domanda" (dsh headless, sola lettura); SendMessage non lo raggiunge
- [Il locale sceglie Mollie o Stripe Connect](gateway-sceglie-il-locale-mollie-o-stripe.md): 7/10 ordine: testi "solo Mollie" diventano Mollie o Stripe Connect (anche no-show), non solo USA; PayPal solo ponte
- [Prove solo su demo, mai clienti](prove-solo-su-demo-mai-clienti.md): 8/10 regola dura: prove pagamenti solo su locali 4 e 41; un modello ha usato 47 Dall'Oste: mai piu', elenco chiuso nello script
- [Chiave Mollie di prova](chiave-mollie-test.md): 8/10 sta in ~/.config/mee-table/mollie-test-key, verificata viva (200); il titolare vuole che la si USI, non che la si cambi
- [Luna bloccata fino al 2/11](luna-limite-fino-2-novembre.md): 8/10 usage limit di Codex; modulo gift card plugin passato alla sessione DeepSeek app
- [mee-class gratuito gira su WordPress](mee-class-free-gira-su-wordpress.md): 8/10 ordine: il free di mee-class nel database del cliente come mee-table Lite, server solo per i piani a pagamento
- [Il ponte Stripe/PayPal](ponte-stripe-paypal-regola.md): 10/10 Stripe normale e PayPal restano come ponte per i pagamenti anticipati dei tavoli, si spengono da soli col Connect, piu' interruttori che non cancellano le chiavi
- [Gift card: guida e durata](gift-card-guida-durata.md): 11/10 guida 7 lingue con durata per paese, il locale decide la validita' (noi non siamo responsabili); aperti: valore di serie 36 vs 24, email mensile CSV
- [Deploy 11/10: server piu nuovo](deploy-11-10-2026-server-piu-nuovo.md): deploy fatto (guida, sposta); package.json, next.config.mjs e impronte-home.ts sul server sono PIU nuovi di origin/main: mai sovrascriverli; Ameria premium fino al 26/10
- [pos-bi e' un altro prodotto](pos-bi-e-un-altro-prodotto.md): 11/10 il ramo pos-bi (telefonata vocale, POS Tilby, Business Suite) NON e' mee-table: mai unirlo a main ne copiarne i file; l'assistente vocale non e' pronto
- [Mappa dei prodotti (l'ordine)](mappa-dei-prodotti-mee.md): 11/10 i CINQUE prodotti: mee-table, mee-class (in produzione), bot vocale add-on (non pronto), mee-voice manager (POS+voce), mee-lang (scheletro); dove sta il codice di ciascuno
- [Migrazioni non applicate](migrazioni-non-applicate-rompono-il-cruscotto.md): 12/10 colonne noshow Stripe mancanti in produzione = annulla/conferma dal pannello 404 su tutti i locali; applicata, pannello ora dice gli errori
- [Turni: orari per giorno](turni-orari-per-giorno-come-si-fa.md): 12/10 chiusure diverse per giorno = turni ACCESI (Mostra solo gli orari dei turni), una riga per gruppo di giorni, A escluso, coprire 7 giorni; errore mio con Nuti, leggere il codice prima di rispondere
- [Stato 12/10/2026 sera](stato-12-10-2026-sera.md): LEGGERE PER PRIMA. Cosa e' online, zip giusto delle 20:10, fatture abbonamenti in simulazione, e il DA FARE (pannello mee-class con ORNITH, Connect Billing, accensione fatture vere)
- [Chiave owner: un solo locale](chiave-owner-si-risolve-su-un-solo-locale.md): 12/10 le rotte admin controllano per conto (stessoConto), mai per secret_key
- [Fatture senza IVA, tutto Mollie](fatture-senza-iva-e-tutto-mollie.md): 12/10 piani pagati con Mollie, fatture senza IVA, API fatture di Mollie, Connect Billing per le commissioni
- [Coder: modelli gratis 14/10](coder-modelli-gratis-14-10.md): gemini Flash Lite di serie (3.6 Flash solo 5/min 20/giorno), groq, qwen-code, opencode, tutti nel gancio; ordine: usarli, non scrivere io
- [mee-class approvato wordpress.org 13/10/2026](mee-class-approvato-wordpress-org-13-10-2026.md): review T4 approvata, SVN breedartstudios, primo commit solo con il si' del titolare
- [Deploy ferma l'API e blocca i siti](deploy-ferma-api-e-blocca-i-siti.md): 14/10 srwebdemo bloccato dopo il deploy: next build nella cartella viva; ora una compilazione sola, mai provare il plugin durante un deploy
- [Mai git commit -a](mai-git-commit-a.md): 14/10 si aggiungono i file per nome; next-env.d.ts/_prove.log/_tipi.log ora ignorati, gancio reinstallato
- [Pacchetti lezioni = add-on](pacchetti-lezioni-add-on.md): 14/10 carnet mee-class come add-on dal nostro sito, dopo la 1.0.1
- [Parla con DeepSeek e Luna](parla-con-deepseek-e-luna.md): 17/10 DeepSeek gratis se c'e', altrimenti API senza chiedere; Luna e' attiva quando lui lo dice; modello forte per ragionare, economico per codice
- [Bot vocale = numero solo-API](bot-vocale-solo-numero-api.md): 17/10 il bot risponde alle chiamate WhatsApp, la coesistenza non le ha: col bot si usa il numero solo-API (fisso)
- [Scicchitano: accesso creato da DeepSeek](scicchitano-accesso-creato-da-deepseek.md): 16/10 su ordine del titolare, nessuna email partita, password nel file istruzioni
- [Email ai clienti da mee-table](email-ai-clienti-da-mee-table.md): 17/10 ORDINE: SOLO da info@mee-table.com con firma mee-table; mai Gmail personale; senza strumento si prepara il testo
- [Breed pagina Software: link](breed-pagina-software-link.md) - 18/10 backlink: solo mee-table.com (/it, /nl), mai wordpress.org; testo v3
- [WP Agent per Breed](wp-agent-connettore-breed.md) - connettore WordPress collegato a breedartstudios.net, bozze Software EN/IT/NL
- [Descrizione solo dentro il widget](descrizione-solo-dentro-widget.md) - 18/10: niente testo del plugin sopra il riquadro, ?testo=pagina abolito
- [Mai di testa propria](mai-di-testa-propria.md) - 18/10: nessun cambiamento di prodotto senza sue parole esplicite; gancio mai-di-testa-mia.py
- [Focus keyphrase Yoast sempre vuota](yoast-focus-keyphrase-vuota.md): 18/10/2026 ordine del titolare; vale per Codex, Claude Code e DeepSeek.
- [SEO e JSON-LD per ogni pagina pubblicata](ogni-pagina-seo-jsonld-llm.md): ordine del titolare, valido per Codex, Claude Code e DeepSeek; focus keyphrase Yoast sempre vuota.
- [Nessuna frase senza cercare](nessuna-frase-senza-cercare.md) - 18/10: ogni fatto si cerca prima, mai inventare
- [Mai servizi a pagamento](mai-servizi-a-pagamento.md) - 18/10: solo gratuito/open source; Search Console = mcp-gsc locale
- [mee-class: slider nella descrizione WordPress.org](mee-class-slider-wordpress-org-18-10-2026.md): rilascio 1.0.2 con frase slider nel readme e screenshot-1 aggiornato; conferma esplicita subito prima del commit SVN.
- [Finestre non si tagliano](finestre-non-si-tagliano.md): 20/10 overlay del plugin dal body; prova Chromium le-finestre-non-si-tagliano.js in tutto.sh
- [Plugin universale: mai chiedere al server](plugin-universale-mai-chiedere-al-server.md): 20/10 ORDINE: mai chiedere a cliente/hosting di cambiare server o installare altro; si cambia il nostro plugin
- [Promesse si mantengono](promesse-si-mantengono.md): 20/10 ORDINE: "ti scrivo quando finisce" = resoconto subito + notifica, mai farlo chiedere
- [mee-lang: primi siti da WPML](mee-lang-primi-siti-da-wpml.md): 24/10 Breed, noweapon e ~10 siti di Simone da passare a mee-lang; prima la copia sul Mac
- [Assistenza clienti automatica](assistenza-clienti-automatica.md): 24/10 ordine: supporto tutto automatico con agenti; niente in casa; conflitto con 'mai email senza permesso' da decidere
- [mee-lang prezzi di lancio](mee-lang-prezzi-lancio.md): 25/10 prime 50 licenze a vita 149/229, poi 199/299; aggiornamenti e assistenza inclusi per sempre
- [mee-lang: usabilita' residua 27/10/2026](mee-lang-usabilita-residua-27-10-2026.md): ordine di completare gruppo visibile, accesso alla traduzione mancante e lingua/gruppo sulle nuove pagine; non pubblicare
- [mee-lang: copie in bozza](mee-lang-copie-in-bozza.md): 28/10 ORDINE: la pagina tradotta nasce in bozza, la pubblica solo chi la scrive; non chiedere
- [File si aprono nel browser](file-si-aprono-nel-browser.md): 29/10 guide e .md/.txt li apro io nel browser interno (file://), mai solo il percorso
- [Pagamenti si provano in test](pagamenti-si-provano-in-test.md): 29/10 ORDINE: prove pagamenti solo in modalita' test, mai 0,10 veri; gancio pagamenti-solo-test.py
- [Prima Supabase, poi «non posso»](prima-supabase-poi-non-posso.md): 29/10 ORDINE: i dati dei locali (chiavi, domini) stanno in Supabase; gancio blocca «non posso controllare»
- [Email clienti col loghetto](email-clienti-col-loghetto.md): 29/10 ORDINE: modello bozza Ameria; loghetto inline dove si nomina mee-table, link interi, da info@ senza cc ne' rispondi a tutti
- [Il titolare comanda sui ganci](il-titolare-comanda-sui-ganci.md): 29/10 ORDINE: nessun gancio ferma un suo ordine; se blocca a torto si cita la sua frase, si esegue e si propone la correzione
- [mee-lang: copia di Breed ed editor](mee-lang-copia-breed-editor.md): 30/10 tests/_tmp-breed porta 9450 = editor normale con le foto vere; traduzione nell'editor, foto uguali, mai fuori dall'editor
- [Fissa tutto senza chiedere](fissa-tutto-senza-chiedere.md): 31/10 ORDINE: difetto trovato = si corregge subito con la sua prova, senza chiedere; resoconti semplici; vale per tutti gli agenti
- [mee-lang: import tutto e subito](mee-lang-import-tutto-subito.md): 31/10 ORDINE: dopo l'import ogni traduzione si vede subito, bozze restano bozze; mai «Traduci» su pagine gia' tradotte
- [Ollama Cloud e beam](ollama-cloud-beam.md): 31/10 chiave in ~/.ollama-key, 25 modelli cloud gratis via ollama.com/v1, beam risponde
- [mee-lang stato 31/10 sera](mee-lang-stato-31-10-sera.md): provato srwebdemo Polylang + Breed WPML; beam sui 5 lettori nuovi; niente tetto lingue

exec
/bin/zsh -lc 'cat /Users/test/Sviluppo_Locale/regole-claude/memoria/mee-lang-visione.md /Users/test/Sviluppo_Locale/regole-claude/memoria/mee-lang-prezzi-lancio.md /Users/test/Sviluppo_Locale/regole-claude/memoria/mee-lang-stato-31-10-sera.md' in /Users/test/Sviluppo_Locale/mee-lang
 succeeded in 0ms:
---
name: mee-lang-visione
description: 29/9/2026 visione del titolare per mee-lang, il plugin multilingua: alternativa a WPML molto piu' facile e molto piu' economica, traduce TUTTO il sito (anche il negozio WooCommerce) a un prezzo unico
metadata:
  type: project
---
Ordine del titolare 29/9/2026 sera. Cartella `~/Sviluppo_Locale/mee-lang` (iniziata 18/9, solo scheletro: header + `includes/hreflang.php` preso da mee-table + un test, 98 righe, NON in git).
Visione:
- Alternativa a WPML: **molto piu' facile da configurare** e **molto piu' economica**.
- Traduce **tutto il sito**, anche il **negozio (WooCommerce)**, non solo una parte.
- **Chi paga ha tutto il sito tradotto**: niente modelli "paghi una parte, il resto a parte" (niente limiti a parole/pagine che obbligano a pagare di piu').
- Base gia' pronta in casa: hreflang, pagine per lingua, `<html lang>` giusto (vedi il lavoro del 29/9 su mee-class/mee-table con Polylang vero e senza plugin), traduzione via API (Groq, Gemini gratis, Luna).
Prossimo passo: ricerca concorrenti e prezzi (WPML, Polylang, TranslatePress, Weglot, GTranslate) con fonti, poi piano e architettura, prima di scrivere codice. Vedi [[gpt-luna-via-codex]], [[groq-gratis]], [[gemini-api-gratis]].
- [24/10/2026] Prezzo del piano medio deciso a 50 EUR/anno (gratis/50/60, ordine finale del 24/10) (fino a 5 lingue); gratis 2 lingue e 60 EUR agenzia invariati. Fonte: PIANO.md.
- [24/10/2026] Piano di lancio: i siti di Simone NON c'entrano («Leva quella roba di Simone»). Resto del piano approvato: wordpress.org prima (titolo/tag con multilingual, translation, WooCommerce, WPML), un articolo EN su breedartstudios.net per "wordpress multilingual plugin" (210/mese USA), forum dopo l'approvazione, prezzi gratis/50/60.
- [25/10/2026] Ordine del titolare, con rabbia: i testi di vendita di mee-lang VENDONO. Mai frasi che sminuiscono il prodotto o consigliano i concorrenti ("WPML/Polylang may be the safer choice", "ecosystem smaller", righe "Best for" a favore loro). Solo fatti veri, detti a favore di mee-lang; i limiti si dicono come "on the roadmap", in FAQ, non in vetrina. Il revisore dei testi lo controlla prima di mostrarli.
- [25/10/2026] Decisione del titolare dopo il dibattito sul modello (design/dibattito-business-2026-10-25, risposte di Luna, Gemini, Dots 3): «Polizza vita 200 €» (dettato a voce = LICENZA A VITA 200 EUR). Gratis resta 2 lingue. Da chiarire con lui solo cosa include la licenza a vita (quante lingue/siti) e se l'abbonamento 50/60 resta accanto.
- [25/10/2026] Proposta del titolare (da confermare come definitiva): licenza A VITA 199 EUR fino a 5 lingue, 299 EUR lingue illimitate; gratis 2 lingue. Motivo suo: «mi piace il concetto di comprare un software» (come Ubersuggest a vita). Aperto: quanti siti per licenza; abbonamento annuale si o no.
- [25/10/2026] Titolare: rivenditori al massimo 20%; NIENTE piano Agenzia a vita (siti illimitati a vita = regalo). Le licenze a vita (199 per 5 lingue, 299 illimitate) sono per il singolo sito/privato. Agenzie: da decidere dopo, non serve per l'invio a wordpress.org.
- [30/10/2026] Il titolare: «questo plugin deve essere il migliore di tutti, il più semplice di tutti, il più funzionale di tutti». Ogni funzione si prova su WordPress vero, non solo con le prove finte.
- [25/10/2026] INVIATO A WORDPRESS.ORG dal titolare (zip delle 11:15). Prossimo: pagina mee-table.com/mee-lang copiata dalla struttura di /mee-class (src/app/(site)/mee-class), 7 lingue, prezzi gratis 2 lingue / 199 EUR 5 lingue / 299 EUR illimitate, a vita, 1 sito. Banner, icone e schermate in design/wporg-assets, si caricano dopo l'approvazione.
---
name: mee-lang-prezzi-lancio
description: "25/10/2026 decisione: mee-lang licenze a vita, prime 50 a 149/229 EUR, poi 199/299; aggiornamenti e assistenza (agenti) inclusi per sempre"
metadata:
  node_type: memory
  type: project
  originSessionId: 5eddcff0-fef6-4ea9-ad44-bc0b416f723e
  modified: 2026-10-25T20:09:56.310Z
---

Decisione del titolare 25/10/2026 («vai con Luna 149 e 229», «i primi 50»), dopo il dibattito in mee-lang/design/dibattito-licenze-2026-10-25/:
- prime 50 licenze a vita: Pro 149 EUR (5 lingue), Pro illimitato 229 EUR;
- poi prezzo pieno: 199 / 299 EUR, sempre a vita, 1 sito per licenza;
- a vita = aggiornamenti per sempre, nessun rinnovo; la proposta «3 anni + 29 EUR/anno» di Mimo e' scartata;
- assistenza inclusa, fatta da agenti ([[assistenza-clienti-automatica]]); le email del servizio NON partono da sole.
---
name: mee-lang-stato-31-10-sera
description: "31/10/2026 sera, mee-lang: cosa e' provato sul WordPress vero, quali lettori sono in main, cosa resta da provare (MultilingualPress, Weglot)"
metadata:
  node_type: memory
  type: project
  originSessionId: 5eddcff0-fef6-4ea9-ad44-bc0b416f723e
  modified: 2026-10-31T19:27:49.691Z
---

Stato al 31/10/2026 20:30 (main di mee-lang allineato a origin, 40 file di prova verdi, Plugin Check 0 errori / 135 avvisi, caricato su srwebdemo per FTP alle 20:26, pagina Import si apre senza errori).

**In main: 10 fonti di import** (WPML, Polylang, TranslatePress, qTranslate-XT, WPGlobus, Bogo, Falang, Sublanguage, MultilingualPress, Weglot da file esportati CSV/XLIFF).

**Provato su WordPress vero:**
- srwebdemo (Polylang): 30 pagine + 7 categorie, Polylang spento da solo, «Annulla» rimette tutto.
- Copia di Breed (WPML): 210 adottati, 0 falliti, WPML spento, selettore acceso.
- Bogo, Falang, Sublanguage, qTranslate (dopo la correzione titolo/corpo separati) su Playground.

**Non provato su WordPress vero:**
- MultilingualPress: Playground rifiuta il multisite su porta non standard; beam prova la porta 80 in `~/Sviluppo_Locale/ml-lettore-multilingualpress`.
- Weglot da file: solo prove unitarie; beam prova il caricamento vero in `~/Sviluppo_Locale/ml-prova-weglot` (esito in design/prova-weglot-esito.md).
Nel readme Weglot e MultilingualPress NON sono ancora scritti: si aggiungono solo dopo la prova.

**Decisioni del titolare di oggi:** niente tetto di lingue gratis; tutto si importa, anche le categorie; i plugin «che non so leggere» si fanno tutti; beam su Ollama come lavoratore (gancio modello-ordinato.py).

Vedi [[mee-lang-import-tutto-subito]], [[ollama-cloud-beam]].

codex
1) **È un vantaggio vero, soprattutto per chi migra.** Non è un dettaglio tecnico: riduce il rischio di ritrovarsi con pagine collegate male o con traduzioni incomplete. Lo metterei in primo piano nel messaggio rivolto a chi arriva da un altro plugin, ma lo affiancherei alla promessa più ampia di mee-lang: gestire il sito multilingue in modo semplice.

2) **Frase per WordPress.org:** «Importa da WPML, Polylang e altri 8 plugin. mee-lang individua collegamenti di traduzione errati, contenuti in lingua mista e lingue mancanti, poi ti spiega le correzioni possibili.»

   **Frase per la home:** «Passa a mee-lang con più chiarezza: dopo l’import, controlla traduzioni e collegamenti e ti propone cosa correggere.»

   “Ti propone” è importante: evita di far pensare che il plugin applichi sempre le correzioni da solo.

3) **Rischi principali:** falsi allarmi su nomi propri, testi brevi o contenuti volutamente misti; suggerimenti sbagliati quando esistono più traduzioni possibili; perdita di fiducia se il motivo è vago o se una correzione sembra imposta. Mostrate la pagina coinvolta e una spiegazione concreta, rendete facile lasciare tutto com’è e fate capire chiaramente che decide l’utente.

4) **A chi venderlo per primo:** agenzie e freelance WordPress che gestiscono migrazioni WPML o Polylang per clienti. Hanno più siti su cui il problema si ripete, vedono subito il valore e possono verificare i suggerimenti su casi reali.

**Raccomandazione: presentalo come il controllo post-migrazione che riduce gli errori, con agenzie e freelance come primo pubblico.**
tokens used
32.657
1) **È un vantaggio vero, soprattutto per chi migra.** Non è un dettaglio tecnico: riduce il rischio di ritrovarsi con pagine collegate male o con traduzioni incomplete. Lo metterei in primo piano nel messaggio rivolto a chi arriva da un altro plugin, ma lo affiancherei alla promessa più ampia di mee-lang: gestire il sito multilingue in modo semplice.

2) **Frase per WordPress.org:** «Importa da WPML, Polylang e altri 8 plugin. mee-lang individua collegamenti di traduzione errati, contenuti in lingua mista e lingue mancanti, poi ti spiega le correzioni possibili.»

   **Frase per la home:** «Passa a mee-lang con più chiarezza: dopo l’import, controlla traduzioni e collegamenti e ti propone cosa correggere.»

   “Ti propone” è importante: evita di far pensare che il plugin applichi sempre le correzioni da solo.

3) **Rischi principali:** falsi allarmi su nomi propri, testi brevi o contenuti volutamente misti; suggerimenti sbagliati quando esistono più traduzioni possibili; perdita di fiducia se il motivo è vago o se una correzione sembra imposta. Mostrate la pagina coinvolta e una spiegazione concreta, rendete facile lasciare tutto com’è e fate capire chiaramente che decide l’utente.

4) **A chi venderlo per primo:** agenzie e freelance WordPress che gestiscono migrazioni WPML o Polylang per clienti. Hanno più siti su cui il problema si ripete, vedono subito il valore e possono verificare i suggerimenti su casi reali.

**Raccomandazione: presentalo come il controllo post-migrazione che riduce gli errori, con agenzie e freelance come primo pubblico.**
