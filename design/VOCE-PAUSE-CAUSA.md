# Causa delle pause innaturali nella sintesi vocale (voice-mode)

## Causa (provata)
Il testo in streaming viene spezzato in pezzi troppo corti. Il segmentatore
`SentenceSegmenter` ha un limite `maxSentenceChars` che tra la 0.1.5 e la 0.1.7
(la 0.1.6 non è mai stata pubblicata) è passato da **200 a 30** caratteri, e la
logica di taglio è cambiata da "taglio singolo alla prima virgola/spazio" a
"loop che taglia ogni ~30 caratteri".

File `lib/index.js` (installato, v0.1.8):
- riga 1397: `this.maxChars = options.maxSentenceChars ?? 30;`
- righe 1411-1416: `while (this.buffer.length > this.maxChars) { safeCutIndex(...) }`
- riga 3768: `const segmenter = new SentenceSegmenter();` → nessuna opzione, usa il default 30.
In 0.1.3/0.1.4/0.1.5 la stessa riga era `?? 200;` (0.1.3 riga 1029, 0.1.5 riga 1042)
con taglio singolo `if (this.buffer.length > this.maxChars) { search(/[，,、\s]/) }`.

## Perché fa pause innaturali
Con edge-tts ogni pezzo del segmentatore diventa una **richiesta di sintesi
separata** (un MP3 a sé): `tapActiveStream` riga 3788 → `queue.enqueue` riga 3793
→ `engine.synthesize(item.text)` riga 1565. Ogni MP3 finisce con la prosodia di
"fine frase" di Edge e c'è un salto tra un MP3 e l'altro. Con il limite a 30 una
frase lunga (>30 caratteri, senza ancora il punto) viene tagliata a metà frase →
pause in punti che non c'entrano niente.

## Perché `pauseScale` e `voice` non cambiano il ritmo
- `pauseScale` agisce SOLO sui motori locali (vits/kokoro/piper), NON su edge:
  riga 2473 lo dichiara ("本地引擎用" = solo motore locale). `pauseScale: 0.6`
  era un no-op con edge.
- La voce cambia l'accento ma non il ritmo: il ritmo ora è deciso dal taglio a 30
  caratteri (indipendente dalla voce), non dalla prosodia Edge.
- `rate` agisce solo come `<prosody rate>` nell'SSML (edge-tts.js riga 126) e
  quella funzione è identica tra 0.1.3 e 0.1.8 → non è la causa.

## Correzione minima
**Nessun valore in cordis.patch.yml risolve il problema**: `maxSentenceChars` non
è esposto nello schema `Config`. Serve una modifica di codice in `lib/index.js`
riga 1397: `?? 30;` → `?? 200;`. In cordis.patch.yml: togliere `pauseScale`
(inutile con edge), tenere `rate: 1.1` e `voice: en-US-EmmaMultilingualNeural`.

## Quale versione aveva il comportamento di prima
0.1.3/0.1.4/0.1.5 hanno il taglio naturale (maxChars=200) ma il ticket GEC **v1**
(`1-143.0.3650.96`, edge-tts.js riga 18 in 0.1.3) che Microsoft rifiuta dal
14/10/2026 → per questo la 0.1.3 "non emetteva audio". La 0.1.7/0.1.8 hanno il
ticket GEC **v2** (audio ok, riga 22) ma il taglio a 30. **Non esiste una versione
pubblicata con audio funzionante E pause naturali insieme** → la via è il fix di
una riga su 0.1.8.

## Come verificare
1. `grep -n "maxSentenceChars ??" lib/index.js` → deve tornare 200, non 30.
2. Leggere una frase lunga con virgole ma senza punto: pause solo su punto/virgola.
