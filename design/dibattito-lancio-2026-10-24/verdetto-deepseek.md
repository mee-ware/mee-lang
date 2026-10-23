# Verdetto di deepseek (deepseek/deepseek-v4.1-flash)

gettoni in entrata: 10798 | in uscita: 7554 | secondi: 19 | tentativo: 1

---

# 1. PREZZO DI LAUNCH

**Risposta: (c) — prezzo di lancio a vita, 29 € per i primi 100 clienti, tenendo il gratis a 2 lingue. Poi si passa a 40/60.**

Perché, in ordine di importanza:

- **(d) tutto gratis i primi mesi: no.** Prende più *utenti*, non più *clienti*. E soprattutto brucia l'unica leva che hai: chi entra gratis non converte dopo, e non ti dà il segnale che ti serve (qualcuno è disposto a pagare?). Il tuo stesso piano dice che a 40 € il conto regge solo se il plugin è così facile che nessuno scrive al supporto (PIANO.md:107-109). Con (d) il supporto lo paghi lo stesso, ma a ricavi zero.
- **(a) 40/60 vs (b) 30/60: rumore.** Nessuno sceglie un plugin multilingua per 10 €/anno di differenza. Il differenziale vero è 40 € contro i 99 € di WPML CMS (PIANO.md:9-10, 99-101). Spostare 40→30 non sposta un cliente.
- **(c) 29 € a vita per i primi 100: sì.** Crea urgenza (scarsità reale: 100 posti), ti dà clienti *paganti* subito (che sono quelli che scrivono, si lamentano e ti fanno scoprire i bug), e 100 × 29 = **2.900 €** coprono i costi di lancio. Il tetto a 100 è quello che salva il conto: oltre, il lifetime deal diventa una zavorra permanente.

**Il numero: 29 €, primi 100 clienti, poi 40/60 annuali.** Il gratis resta a 2 lingue perché è il motore di acquisizione su wordpress.org.

**Una condizione, non un'opzione:** non vendere niente prima che il plugin sia su wordpress.org e che i buchi grossi (menu, Elementor, stringhe di temi/plugin) siano chiusi o dichiarati. Vendere un lifetime su un plugin incompleto è il modo più veloce per riempirti di rimborsi e recensioni a 1 stella.

---

# 2. I PASSI DI LAUNCH

Sono **8**, non 7. Li metto in ordine di resa reale.

| # | Passo | Vale? | Chi | Tempo |
|---|---|---|---|---|
| 1 | **wordpress.org** | **SÌ, primo e non negoziabile** | tu + `pressship verify` (PIANO.md:173) | 1-2 sett. prep + 2-6 sett. review |
| 2 | **Confronti "WPML alternative"** | **SÌ** | tu | 1 giorno/pagina |
| 3 | **Articoli su breedartstudios.net** | **SÌ, ma come supporto** | tu | 1 giorno/articolo |
| 4 | **Forum** | **SÌ, con moderazione** | tu | 30 min/giorno |
| 5 | **Directory** | **Marginale** | tu | 1-2 ore, una volta |
| 6 | **Reddit** | **NO per ora** | — | — |
| 7 | **Product Hunt** | **NO** | — | — |
| 8 | **AppSumo o simili** | **NO** | — | — |

**1. wordpress.org — SÌ.** È l'unico canale che porta download gratuiti e recensioni. Senza, gli altri 7 non esistono. Attenzione: readme.txt:76 dice ancora "non ancora pubblicato su wordpress.org" — va tolto. E il readme promette cose che non ci sono (vedi punto 4).

**2. Confronti "WPML alternative" — SÌ.** È il traffico con l'intenzione più alta: chi cerca "WPML alternative" è già pronto a cambiare (DOLORI-DEGLI-UTENTI.md:44-45, "Open Source replacement for WPML?" con 11 voti). Ma CONFRONTO-WPML-POLYLANG.md:8 dice "questa pagina non dichiara un prezzo" — va sistemato *prima*, altrimenti la pagina non converte.

**3. Articoli su breedartstudios.net — SÌ, ma non è un canale di traffico.** Il sito non ha autorità per "WPML alternative". Servono come *link target* da forum e Reddit, e come contenuto che dimostra competenza. Non aspettarti traffico organico.

**4. Forum — SÌ, con moderazione.** Rispondere a domande vere ("come traduco X", "WPML o Polylang") è legittimo. Spammare link è ban. Volume basso, resa lenta.

**5. Directory — marginale.** Poco traffico, alcune a pagamento. Fallo una volta, non ci tornare.

**6. Reddit — NO per ora.** r/WordPress e r/ProWordPress bannano il self-promotion. Funziona solo dopo mesi di presenza genuina. Non hai quel tempo.

**7. Product Hunt — NO.** Non è il pubblico giusto (consumer/SaaS, non proprietari di siti WordPress) e serve un seguito per gli upvote. Tempo sprecato.

**8. AppSumo — NO.** Prende ~70%, impone un lifetime deal (distrugge il prezzo che hai appena deciso), il pubblico è di cacciatori di offerte, e serve un prodotto finito. Tempo sprecato.

---

# 3. I TRE ARTICOLI

1. **"WPML costa 99 € per il negozio: cosa paghi davvero (e cosa no)"** — a chi: proprietari di negozi WooCommerce con sito multilingue. È il confronto che converte (PIANO.md:99-101).
2. **"Tradurre WooCommerce senza pacchetti di parole: come funziona"** — a chi: chi è stanco dei sistemi a crediti (DOLORI-DEGLI-UTENTI.md:25-30). È il tuo argomento di vendita più semplice.
3. **"Da WPML a mee-lang: ho importato 84 pagine in un pomeriggio"** — a chi: chi è bloccato su WPML e ha paura di migrare. Il numero 84 viene dalla prova a vuoto di PIANO.md:63-64.

**Dove metterli:** il primo e il terzo su **breedartstudios.net** (audience di business owner, e il terzo è un case study che lì ha senso). Il secondo su **mee-table.com** (contenuto più tecnico/di prodotto). Ma la verità: **nessuno dei due siti ha autorità**, quindi il valore è come link target, non come traffico. Non lo so se breedartstudios.net abbia traffico reale — se non ce l'ha, la scelta tra i due siti è irrilevante.

---

# 4. I TRE ERRORI CHE FANNO PERDERE I PRIMI UTENTI

**1. Il readme promette più di quello che c'è.** readme.txt:23 dice "WooCommerce dentro: prodotti, categorie, carrello, cassa e account", readme.txt:26 dice "Importa da WPML e Polylang", readme.txt:33 elenca "Groq, OpenRouter, OpenAI, DeepL, Google Translate, Ollama". Ma i menu, le stringhe di temi/plugin e il testo Elementor non ci sono, e l'import non tocca termini e commenti (PIANO.md:45-49). Chi installa aspettandosi un sostituto di WPML e trova i menu in italiano scrive 1 stella. **Non lo so** se tutti i fornitori di readme.txt:33 siano davvero implementati — se non lo sono, è una bugia nel readme.

**2. "Prezzo da definire" e placeholder.** CONFRONTO-WPML-POLYLANG.md:8 e VETRINA-WORDPRESS.md:23 dicono "prezzo da definire". readme.txt:76 dice "non ancora pubblicato". Chi legge non si fida e non compra. Va tutto sistemato prima del lancio.

**3. Supporto a 40 € senza un piano.** PIANO.md:107-109 lo dice chiaro: il conto regge solo se nessuno scrive al supporto. Ma un plugin multilingua genera ticket (Elementor, redirect, import — DOLORI-DEGLI-UTENTI.md:19-23, 32-37). Senza un piano di supporto, le 1 stelle arrivano per i tempi di risposta, non per i bug.

---

# 5. VERDETTO

Il plugin non è pronto per essere venduto: menu, Elementor e stringhe di temi/plugin mancano, e il readme promette di più. Prima wordpress.org con un readme onesto, poi 29 € a vita per i primi 100, poi 40/60. Gli altri canali (Reddit, Product Hunt, AppSumo) sono una perdita di tempo: l'unico che conta è wordpress.org più le pagine "WPML alternative".