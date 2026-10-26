# mee-lang — Ricerca usabilità: come i software mostrano originale e traduzione

Ricerca sul campo (web, ottobre 2026). Fonti numerate in fondo. Scopo: decidere come fare l'editor
affiancato DENTRO WordPress. Completa la specifica tecnica in `EDITOR-AFFIANCATO-NELL-EDITOR.md`.

## A. Tabella: strumento | come mostra originale e traduzione | cosa copiare | cosa non copiare

| Strumento | Come mostra originale e traduzione | Cosa copiare | Cosa NON copiare |
|---|---|---|---|
| WPML (ATE) | Due colonne affiancate, originale a sinistra e traduzione a destra, segmentato per blocchi/campi, con revisione sul front-end [1] | Originale sempre sotto gli occhi; HTML "sicuro" che non si rompe; glossario [2] | L'editor separato fuori da WP: noi lo portiamo dentro l'editor |
| TranslatePress | Editor visuale sul sito: clicchi il testo, popup con originale sopra e traduzione sotto, salvi e vedi subito [4][5] | Tradurre nel contesto reale; popup leggero | Tradurre stringa per stringa su pagine lunghe (ci si perde) |
| Polylang | Niente affiancato: un post per lingua; colonna bandierine nella lista; selettore menu/widget bandiere+nomi [3] | Colonna lingua con bandierina; selettore bandiera+nome | Saltare da un post all'altro senza vista affiancata |
| Weglot | Editor visuale sul sito reale: evidenzia le stringhe, filtri (coppia lingua, auto/manuale/pro), blu=manuale rosso=auto [6] | Filtro per stato/qualità; evidenziare ciò che è già tradotto | La dashboard SaaS fuori da WordPress |
| Lokalise | Tre pannelli: sinistra file+memoria+glossario, centro originale, destra traduzione; stato/approvazione per segmento [7] | Stato per segmento, memoria+glossario a portata, QA, limite caratteri [7] | La complessità da TMS enterprise |
| Crowdin | Due colonne originale/traduzione; memoria con sostituzione automatica; controlli QA [8][9] | Memoria che suggerisce le ripetizioni; QA su tag/spazi | Il flusso a progetti/file per un sito WP |
| Smartling | CAT: segmenti sorgente/bersaglio, memoria, glossario, QA per segmento [11] | Stato per segmento e QA integrato | Ruoli e flussi di approvazione pesanti |
| Phrase | Colonne sorgente/bersaglio, finestra QA, memoria [12] | QA e memoria vicine al segmento | Il progetto TMS multi-utente |
| Trados Studio | Desktop: colonne sorgente a sinistra e bersaglio a destra, concordanza (memoria) [10] | Memoria sempre consultabile mentre scrivi | L'app desktop e i troppi pannelli |
| Google Translate | Due riquadri affiancati, sorgente a sinistra e risultato a destra, frecce per invertire, copia/pronuncia [13] | Immediatezza (traduci mentre digiti) e bottone inverti | Niente salvataggio/stato (non è un CMS) |
| DeepL | Sorgente a sinistra, traduzione a destra, alternative al clic sulla parola, copia [14] | Risultato immediato + alternative al clic | Non salva né collega a una pagina WP |

## B. Le cinque schermate che funzionano meglio (motivo in una riga)

1. **Due colonne affiancate** (WPML ATE, CAT, Google/DeepL): l'originale resta fisso accanto, mai scroll per confrontare [1][7].
2. **Originale sopra + traduzione sotto** (popup TranslatePress, segmento CAT): si adatta a colonne strette e a testi lunghi [4][7].
3. **Editing nel contesto** (TranslatePress, Weglot): traduci esattamente dove apparirà, niente sorprese [4][6].
4. **Stato per segmento/blocco** (Lokalise "approva", CAT): sai sempre cosa manca e cosa è finito [7][11].
5. **Memoria + glossario a portata di mano** (Lokalise Assets, Trados concordanza, Crowdin): riusi e resti coerente [7][9][10].

## C. Proposta per mee-lang (dentro l'editor di WordPress)

Nel metabox sotto l'editor (scelta già presa in `EDITOR-AFFIANCATO-NELL-EDITOR.md`): per ogni blocco
**originale in sola lettura sopra + campo traduzione sotto**, con le foto di fianco spegnibili.
In più, le cose che valgono la pena, in quest'ordine:

1. **PRIMA — affiancato + salvataggio + stato per blocco.** Originale sopra/campo sotto per blocco,
   salvataggio solo sulla copia, e un badge per blocco: vuoto / tradotto / "rimasto nell'originale" [7].
2. **POI — glossario a portata di mano + contatore caratteri.** Pannellino richiudibile accanto al campo
   con i termini del cliente, e il numero di caratteri che cambia mentre digiti [2][7].
3. **DOPO — memoria di traduzione.** Riutilizzare le frasi già tradotte (titoli, bottoni che si ripetono) [9][10].

Niente build JS nel canvas Gutenberg: solo PHP + vanilla JS nel metabox (evita le rotture a ogni update).

## D. Opzioni del selettore lingua (e come le fanno gli altri)

- **Bandierine: sì, ma MAI da sole.** Una bandierina non identifica la lingua (inglese = US o UK?).
  WPML/Polylang/TranslatePress le offrono sempre accanto al nome [3][4].
- **Nomi: sì, sempre accanto alla bandierina** (la bandierina aiuta a riconoscere, il nome disambigua) [3].
- **Tre in fila o menu a tendina:** in fila solo fino a 2-3 lingue; oltre, menu a tendina. Polylang 3.9
  ha aggiunto la personalizzazione del selettore (menu/widget, bandiere SVG) [3].
- **Posizione:** menu principale + footer opzionale. Gli altri: Polylang menu/widget, TranslatePress
  voce di menu o dropdown flottante, Weglot dropdown iniettato automaticamente [3][4][6].
- **Per mee-lang:** bandierina + nome, dropdown nel menu (footer come opzione), mai tre bandierine nude.

## E. Le tre trappole di usabilità più frequenti

1. **Rompere la formattazione traducendo** (link, grassetto, tag): WPML ha costruito l'editing HTML
   "sicuro" proprio per questo [1]. Noi: originale in sola lettura, tag protetti.
2. **Credere di aver finito quando dei blocchi sono ancora nell'originale:** manca lo stato per blocco.
   Lokalise lo risolve con approva/stato per segmento [7]. Noi: badge per blocco (punto C.1).
3. **Il testo tradotto non sta nello spazio** (più lungo dell'originale, e le lingue RTL rovesciano le
   colonne): Google Translate deve invertire LTR/RTL [13], Lokalise segnala il limite caratteri [7].

## Cosa non ho potuto verificare di persona

La procedura guidata esatta di WPML per aggiungere una lingua e il pannello di stato traduzioni di
Polylang Pro stanno dietro login/demo: non li ho visti, li descrivo solo per come li raccontano le
documentazioni pubbliche [1][3]. Non esiste una pagina che spieghi l'editor affiancato di TranslatePress
"originale a sinistra / traduzione a destra" con uno screenshot ufficiale: è documentato come popup nel
contesto [4][5].

## Priorità, in ordine

1. Editor affiancato dentro WP: originale sopra + traduzione sotto per blocco, con salvataggio (il differenziatore).
2. Stato per blocco (vuoto / tradotto / rimasto nell'originale) sempre visibile.
3. Glossario + contatore caratteri a portata di mano accanto al campo.
4. Selettore lingua: bandierina + nome, menu a tendina nel menu (footer opzionale).
5. Memoria di traduzione per riusare le ripetizioni (ultimo passo, quando il resto funziona).

## Fonti

- [1] WPML Advanced Translation Editor — https://wpml.org/documentation/translating-your-contents/advanced-translation-editor/
- [2] WPML Glossario — https://wpml.org/documentation/translating-your-contents/glossary/
- [3] Polylang 3.9, nuovo selettore lingua e bandiere SVG — https://polylang.pro/polylang-3-9-language-switcher-customization/
- [4] TranslatePress (pagina ufficiale) — https://wordpress.org/plugins/translatepress-multilingual/
- [5] Guida TranslatePress in italiano — https://gtechgroup.it/blog/translatepress-editor-visuale-tradurre-sito/
- [6] Weglot, nuovo Visual Editor — https://www.weglot.com/ko/blog/feature-update-new-visual-editor
- [7] Lokalise Vantage Editor — https://docs.lokalise.com/en/articles/14080378-lokalise-vantage-editor
- [8] Crowdin, impostazioni QA — https://support.crowdin.com/enterprise/project-settings/qa-checks/
- [9] Crowdin, sostituzione automatica da memoria — https://support.crowdin.com/zh/tm-auto-substitution/
- [10] Trados Studio, ricerca di concordanza — https://docs.rws.com/en-US/trados-studio-2024-sr1-1187677/performing-a-concordance-search-354706
- [11] Smartling, tutorial editor — https://help.smartling.com/hc/en-us/articles/4405260948251-Video-Tutorial-for-Translators-and-Editors
- [12] Phrase, finestra QA — https://support.phrase.com/hc/ko/articles/5709694857372
- [13] Google Translate, invertire/RTL — https://support.google.com/translate/thread/151526087/how-to-reverse-translation?hl=en ; https://frontendmasters.com/blog/to-flip-or-not-to-flip/
- [14] DeepL Translator — https://www.deepl.com/translator
