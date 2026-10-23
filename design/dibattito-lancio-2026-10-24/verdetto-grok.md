# Verdetto di grok (x-ai/grok-4.7)

gettoni in entrata: 11319 | in uscita: 12711 | secondi: 186 | tentativo: 1

---

I documenti non sono d’accordo tra loro. Il codice non è in questi file: non lo so quale dei due stati sia vero. Finché non coincide, un lancio pubblico è il modo più rapido per bruciare i primi utenti.

Conflitti visti nel sorgente:
- `PIANO.md:6` e `PIANO.md:160-170`: fatto solo nome + motore hreflang; hreflang non è ancora su tutte le superfici (`PIANO.md:118-119`); WooCommerce è «da tradurre» (`PIANO.md:140-146`); l’import termini non c’è (`PIANO.md:46-49`); TranslatePress / WPGlobus / qTranslate oggi non si leggono (`PIANO.md:50-58`).
- `readme.txt:23-26` e `readme.txt:114` raccontano copie, WooCommerce (carrello, cassa, account), import e pannello come già fatti.
- `design/VETRINA-WORDPRESS.md:12` promette import da TranslatePress, WPGlobus e qTranslate; `:16` promette JSON-LD (non c’è nel piano); `:31` dice che Elementor è supportato; `:47` dice che gli aggiornamenti sono su wordpress.org. `readme.txt:76` dice il contrario: non è pubblicato. `design/CONFRONTO-WPML-POLYLANG.md:16` dice che i builder vanno verificati. `design/DOLORI-DEGLI-UTENTI.md:55` dice di non scrivere «dovrebbe funzionare».
- Prezzo: deciso in `PIANO.md:97-102` (0 / 40 / 60). `PIANO.md:171` parla ancora di «una lingua gratis, fisso per lingua in più». `design/VETRINA-WORDPRESS.md:23` dice «da definire». `design/CONFRONTO-WPML-POLYLANG.md:8` non dichiara un prezzo.
- La frase «un quarto del costo» (`PIANO.md:68`) è falsa sul listino dello stesso file: 40/99 non è un quarto. Quella vera è `PIANO.md:104-105`.

Listino WPML 39/99/199: sta in `PIANO.md:9-10` e `:158`, datato 24/10/2026. Non l’ho ricontrollato io su wpml.org. Polylang 99+99 e Weglot 204 stanno solo in `PIANO.md:100-101`: non lo so se sono ancora veri.

### 1. Prezzo di lancio

Tieni **(a): 0 / 40 / 60**. Non (b), non (c), non (d).

Il numero è **40**. Il conto regge solo se il supporto è quasi zero (`PIANO.md:107-109`). A 40 €, **un’ora di supporto all’anno per cliente si mangia l’intero incasso** se il tuo tempo vale 40 €/h. Sotto, i numeri:

- **(b) 30 €:** −25% a cliente. Chi confronta non confronta 30 con 40, confronta con i 99 € di WPML CMS. Non lo so l’elasticità esatta; in questa fascia non ti raddoppia i clienti. Prima del listing il delta è **0**.
- **(c) 29 € a vita:** budget supporto **29 € totali**, cioè circa **40 minuti una volta**. Il secondo ticket è perdita, e non c’è rinnovo. Non lo so la quota AppSumo al 24/10/2026; se è la maggioranza del prezzo, il netto non copre nemmeno quei 40 minuti.
- **(d) tutto gratis per mesi:** più install, zero incasso, ticket certi sui buchi (menu, stringhe di tema/plugin, testo Elementor). Poi il paywall arriva e le recensioni a una stella restano sul listing. Quello è il canale. Lo distruggi.

Il tetto gratis a 2 lingue non batte Polylang gratis sulle install. Il cuneo è il negozio dentro a 40 contro WPML a 99 (`PIANO.md:99-105`). Abbassare il prezzo non compra clienti. Li compra solo wordpress.org.

### 2. I 7 passi, in ordine

Chi: il titolare. Non c’è un altro. Tempi = ore di lavoro, non risultati. Senza listing il risultato di tutti gli altri è circa 0. Traffico di breedartstudios.net e mee-table.com: non lo so, non è nel sorgente.

1. **Allineare scheda e codice prima di qualunque URL pubblico.** Sì. 1 giorno. Togliere da vetrina e readme Elementor, JSON-LD, import che `PIANO.md:50-58` non sa leggere, e «siamo su wordpress.org» (`VETRINA-WORDPRESS.md:47`). Se lanci la vetrina com’è, i primi utenti arrivano già arrabbiati.
2. **wordpress.org.** Sì. Unico passo che scala. 2 giorni per la scheda in inglese (la readme attuale è italiana: `readme.txt` per intero) più la coda di review. Non lo so quanti giorni sia la coda al 24/10/2026. Avere già mee-table e mee-class approvati aiuta l’account, non salta la review del plugin nuovo. `PIANO.md:183`: non pubblicare senza il sì del titolare. `readme.txt:5` è «Tested up to: 6.7»; non lo so se al 24/10/2026 è ancora la stable.
3. **Forum (wordpress.org e thread già aperti tipo «alternativa a WPML», non thread tuoi).** Sì, solo dopo il listing. 20 minuti al giorno. Prime risposte utili in 2–4 settimane, decine di persone, non centinaia. Il thread citato in `DOLORI-DEGLI-UTENTI.md:44` è il tipo giusto: rispondere al dolore, non incollare il link.
4. **Una pagina «WPML alternative» sul sito che controllerai tu.** Sì come pagina di vendita, no come traffico a 60 giorni. 6 ore. Con pochissimi backlink non ranki quella query. Serve a chi arriva dal listing, non a portartelo.
5. **Articoli su breedartstudios.net.** No come canale di acquisizione. 0 clienti nei primi 90 giorni. Il sito non ha backlink: Google non ti manda gente. Farli solo dopo i passi 1–3, e solo se sono onesti (punto 3).
6. **Reddit, directory, Product Hunt.** No. Reddit: 1 ora, ban o ~30 visite, quasi nessun install. Directory: o copiano .org o sono morte. Product Hunt: pubblico sbagliato per un plugin WordPress; un giorno perso, install reali vicini a zero.
7. **AppSumo o simili.** No. Lifetime + cacciatori di deal + ticket. È l’opposto di `PIANO.md:107-109`. Distrugge il conto e ti lascia recensioni di gente che non è il cliente del negozio a 40 €.

### 3. Tre articoli, e dove

Non su mee-table.com. Quello è un altro prodotto: ci metti intent sbagliato e non aiuti né mee-table né mee-lang. Un link in fondo, se proprio, verso chi già usa i corsi. La casa è breedartstudios.net finché non esiste un dominio mee-lang. Non lo so se quel dominio c’è: nel sorgente non c’è.

Non porteranno i primi 100 utenti. Servono a non far scrivere una stella a chi arriva da .org.

1. **«WPML a 99 € l’anno per il negozio, mee-lang a 40: cosa è dentro e cosa no»** — a chi sta per rinnovare WPML CMS e ha WooCommerce. Numeri di `PIANO.md:104-105`. Elenco esplicito dei buchi: menu, stringhe di tema/plugin, testo dentro Elementor.
2. **«Import da WPML: cosa si adotta e cosa resta fuori»** — a chi ha già le traduzioni e ha paura di rifare il sito. Deve dire quello che dice `PIANO.md:42-49` e `:60-66`: si adottano i post, la fonte non si cancella, termini e commenti non entrano, nessuno spegne WPML al posto tuo. Se ometti i termini, è una pagina che fabbrica una stella.
3. **«Traduzione automatica senza pacchetti di parole: la chiave API è tua»** — a chi è fermo sui crediti TranslatePress/WPML (`DOLORI-DEGLI-UTENTI.md:25-30`). Niente articolo Elementor finché il testo dentro Elementor non è provato su un tema vero (`DOLORI-DEGLI-UTENTI.md:21-23` e `:55`).

### 4. Tre errori che bruciano i primi utenti

1. **Scheda falsa.** `VETRINA-WORDPRESS.md:31` dice Elementor supportato. Tu dici che il testo dentro Elementor non c’è. `VETRINA-WORDPRESS.md:12` promette import che `PIANO.md:50-58` non sa fare. `readme.txt:23` promette carrello, cassa e account. La prima recensione a una stella su .org non si cancella con un articolo.
2. **Far spegnere WPML/Polylang troppo presto.** Menu, termini e stringhe di tema non ci sono (`PIANO.md:46-49` più i tuoi fatti). Il cliente spegne l’altro plugin, vede metà sito nella lingua sbagliata, e scrive che «l’import ha rotto il sito». È il dolore n. 1 e n. 4 di `DOLORI-DEGLI-UTENTI.md:8-16` e `:32-37`.
3. **Pannello che non si capisce in dieci secondi, in italiano, senza risposta.** È il vincolo che ti sei dato (`PIANO.md:72-73` e `:107-109`). Su .org il pubblico è inglese. Readme solo italiana + tetto a 2 lingue poco visibile + ticket senza risposta = una stella «no support», e a 40 € non hai margine per un supporto vero.

### 5. Verdetto

Non pubblicare finché readme, vetrina e codice dicono le stesse cose: oggi non le dicono. Prezzo **40**, non 30, non 29 a vita, non gratis per mesi. L’unico passo che porta clienti è wordpress.org; il resto, con zero backlink e zero budget, non sposta il numero.