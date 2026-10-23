# Verdetto di glm53 (z-ai/glm-5.3)

gettoni in entrata: 10391 | in uscita: 2837 | secondi: 25 | tentativo: 1

---

# Revisione: piano di lancio mee-lang

Premessa da revisore: i numeri di mercato che seguono sono **stime da esperienza di settore**, non fatti verificabili nei documenti. Dove un dato manca nei sorgenti, lo dico. I fatti veri li cito con file:riga.

---

## 1. PREZZO DI LANCIO

Il conto economico vero: con 60 €/anno e "WooCommerce dentro tutti i piani" (PIANO.md:98-103), ogni cliente pagante che ti scrive al supporto due volte all'anno ti costa già il suo abbonamento — il titolare lo sa e l'ha scritto lui: a 40 € il conto regge solo se nessuno scrive (PIANO.md:107-109).

**Confronto:**

- **(a) gratis/40/60**: solido ma lento. 40 € non è "impulso". Ti fa acquisire chi confronta i listini (il tuo target naturale: chi oggi guarda WPML CMS a 99 €), ma non genera volume veloce.
- **(b) gratis/30/60**: il 30 € è il prezzo dell'impulso, sotto la soglia psicologica del "pensaci". Perdi ~10 €/cliente/anno, ma con zero budget pubblicitario e pochi backlink, la conversione è il tuo unico motore. Stima realistica: passi dal 2-3% al 4-6% di conversione da visita a pagamento su wordpress.org, cioè quasi il doppio dei clienti paganti a parità di traffico.
- **(c) lifetime 29 € per i primi N**: è la trappola classica. Un lifetime a 29 € su un plugin che costa 40 €/anno vale 7+ anni di abbonamento: perdi ~250 € di valore latente per cliente. In più i clienti lifetime sono i più esigenti e i meno fedeli. Solo se usato con N piccolo (50) e scadenza visibile ("offerta lancio, ultimi X posti").
- **(d) tutto gratis mesi**: no. Il piano gratis fino a 2 lingue per sempre (PIANO.md:98) fa già da campione gratuito; raddoppiare il gratis non porta nessuno a pagare dopo.

**Verdetto con un numero: opzione (b) come prezzo di lancio per 90 giorni** — gratis fino a 2 lingue, **30 €/anno fino a 5 lingue**, 60 € illimitate + 3 siti, con scritto ovunque "prezzo di lancio, poi 40". Prevedo che un piano di lancio così porti **150-300 installazioni attive nei primi 3 mesi** contro 60-120 del piano (a), a parità di sforzo promozionale zero. Poi torni a 40 e i clienti lancio restano a 30 ("bloccato per sempre") come ricompensa.

Un'avvertenza dai sorgenti: la versione attuale **non traduce voci di menu né testi di temi/plugin** (fatto dichiarato) — questo limita pesantemente la soddisfazione del cliente WooCommerce reale, e quindi le recensioni a 5 stelle. Vedi punto 4.

---

## 2. I 7 PASSI DI LANCIO, in ordine

| # | Passo | Chi/tempo | Vale? | Perché |
|---|---|---|---|---|
| 1 | **wordpress.org repository** | Tu, 2-4 settimane tra submission e review (lo studio ha già 2 plugin approvati: sai che la coda è imprevedibile) | **SÌ, subito, prima di tutto** | Senza repository niente esiste: niente updates automatici, niente credibilità, niente pagine "alternative" scaricabili. è il fondo del marketing. |
| 2 | **Forum di supporto wordpress.org attivissimi** | Tu, 30 min/giorno per 6 mesi | **SÌ, è il vero canale** | Nel repository, un plugin che risponde alle recensioni in 24h ha 4-5 stelle; uno muto ha 3. Con zero budget è il canale numero uno per la fiducia. |
| 3 | **Confronti "WPML alternative"** (articoli comparativi + tabella prezzi già pronta, PIANO.md:149-158) | Tu, 2 giorni di scrittura | **SÌ, alta priorità** | La domanda esiste già ed è scritta con voti (DOLORI-DEGLI-UTENTI.md:44-45, «Open Source replacement for WPML?», 11 voti). La gente cerca "alternative a WPML" quando è arrabbiata e ha già il portafoglio aperto. |
| 4 | **Articoli su breedartstudios.net** (vedi punto 3) | Tu, 2-3 settimane per 3 articoli | **SÌ, con condizioni** | Dominio del titolare, zero costo, ma presumibilmente poca autorità SEO (non lo so, non è nei documenti): serve a dare dimostrazioni e materiale linkabile, non a posizionarsi subito. |
| 5 | **Reddit (r/Wordpress, r/woocommerce, r/webdev)** | Tu, 1-2 ore/settimana | **SÌ, ma solo in risposta** | Cerca i thread "alternativa WPML" e rispondi onestamente (il documento CONFRONTO-WPML-POLYLANG.md è già scritto nel tono giusto). Post promozionali a freddo = bannati. Reddit odia gli ads, ama chi risponde a una lamentela con una soluzione. |
| 6 | **Directory/roundup blog ("best multilingual plugins 2027")** | Tu, 2 settimane di outreach | **SÌ, secondaria** | Con pochi backlink e zero recensioni è difficile entrare nei roundup. Da fare dopo le prime 100 recensioni 5 stelle sul repository, non prima. |
| 7 | **Product Hunt / AppSumo** | — | **NO, entrambi, per ora** | Product Hunt porta 24 ore di clic non-target (guarda-curiiosi) e il ranking dipende da una community che non hai. AppSumo ti chiede di vendere lifetime a 30-50% di sconto: distrugge il posizionamento 40 €/anno che è l'unica cosa che hai (PIANO.md:99-101). Da rivalutare tra 12 mesi con 1.000+ installazioni attive. |

Ordine esecuzione: **1 → 2 e 3 in parallelo → 4 → 5 → 6 → 7 mai/no.**

Tempo totale per arrivare a "lancio visibile": **6-8 settimane**, con il collo di bottiglia nella review di wordpress.org (non controllabile).

---

## 3. I 3 ARTICOLI SU breedartstudios.net

Ubicazione: **su breedartstudios.net sì, ma con link sempre verso la pagina del plugin su wordpress.org**. mee-table.com è il sito di un altro plugin: mischiarlo con mee-lang confonde la SEO e le due entità. (Se domani esiste mee-lang.com, meglio ancora; oggi non esiste: non lo so dai documenti.)

1. **«Il negozio WooCommerce multilingue con WPML costa 99 € l'anno: come risparmiare il 60%»** — a chi ha un negozio WooCommerce e sta rinnovando WPML. Usa la frase di vendita già approvata dal titolare (PIANO.md:104-105, verificata e corretta).
2. **«Come importare le tue traduzioni da WPML o Polylang senza rifare niente»** — a chi è già multilingue e vuole cambiare. è il tuo unico mozzo non replicabile (PIANO.md:152, tabella "Importa... si / WPML no"). Gli altri possono abbassare il prezzo; l'import con "la fonte non si cancella mai" (PIANO.md:20-23) è la tua fossa difensiva.
3. **«Cosa dicono di davvero le lamentele sui plugin multilingue»** (le 5 promesse dimostrabili di DOLORI-DEGLI-UTENTI.md:51-57 come checklist) — a chi ha paura di cambiare plugin. Questo articolo fa anche da risposta ai thread di Reddit (passo 5).

---

## 4. I 3 ERRORI CHE TI COSTANO LE STELLE SU wordpress.org

1. **Promettere cose non ancora fatte.** VETRINA-WORDPRESS.md:31 dice «le pagine Elementor sono supportate e possono essere tradotte» — ma il fatto dichiarato è che il testo dentro Elementor **non** è ancora tradotto. Questo, pubblicato così, è una recensione a 1 stella garantita ("dice che funziona con Elementor e non traduce niente"). Idem: il readme elenca import "da WPML e Polylang" come pronti (readme.txt:26), il piano dice TranslatePress "si può leggere ma è costoso, priorità bassa" (PIANO.md:50-51) e gli altri plugin "non li so leggere" (PIANO.md:57-58) — la vetrina invece promette l'import da "TranslatePress, WPGlobus e qTranslate" (VETRINA-WORDPRESS.md:12). La vetrina va riscritta prima della pubblicazione.
2. **Mancare menu e testi del tema senza dirlo.** Un cliente installato, aggiunge la terza lingua, paga 30 €, e scopre che il menu resta in italiano (fatto dichiarato: niente voci di menu, niente stringhe tema). Recensione: "pagato e mezzo sito resta in italiano". Soluzione: dirlo in cima alla scheda, con la tabella del confronto (CONFRONTO-WPML-POLYLANG.md:35-38 fa già "cosa NON facciamo"): l'onestà dichiarata non produce 1 stella, la scoperta a posteriori sì.
3. **Lasciare l'import senza una buona prova a vuoto.** L'import è il tuo prodotto venduto al pubblico arrabbiato — ed è il più pericoloso: tocca il database di un negozio attivo. PIANO.md:60-66 prescrive già tutto (fonte attiva, solo meta scritti, prova a vuoto, nessuno spegnimento automatico). Se lanci saltando la prova a vuoto obbligatoria su un WPML vero da 500+ prodotti, una sola segnalazione "mi ha duplicato 400 prodotti" sul forum ti uccide: wordpress.org ha memoria lunghissima. Se invece l'import rompe qualcosa, hai già l'argomento di salvataggio (idempotente e annullabile, PIANO.md:22-23) — ma solo se è vero, non dichiarato.

---

## 5. VERDETTO IN 3 RIGHE

Prezzo di lancio 30/60 per 90 giorni, wordpress.org subito con supporto fanatico, niente AppSumo. L'unica arma vera è l'import + prezzo fisso + WooCommerce incluso: vendi solo quello, e dichiara apertamente cosa non fai. Correggi la vetrina (Elementor, import TranslatePress) **prima** di pubblicare: oggi VETRINA-WORDPRESS.md promette cose che il piano dice non pronte, ed è la ricetta per aprire con 2 stelle.