# Proposta: voce mee-lang in src/lib/prodotti.ts (mee-table-platform)

Stato: SOLO PROPOSTA. Nessun file sorgente modificato, nessun deploy, nessun commit.
Data: 24/10/2026.

## 1. Come sono fatte le voci oggi

Fonte: `/Users/test/Sviluppo_Locale/mee-table-platform/src/lib/prodotti.ts`.
Ogni voce ha: `nome`, `percorso` (tipo `LocalePath`), `icona`, `riga` (Record con le 7 lingue
it, en, nl, fr, de, es, pt). `PRODOTTI` viene letto da `src/app/(site)/products/ProdottiView.tsx`,
`src/app/[locale]/products/page.tsx` e `src/components/SiteHeader.tsx` (menu "Prodotti").

Trovato con `grep -rn "mee-class"` su `src/lib/prodotti.ts` e `src/app/(site)/products`:
- `src/lib/prodotti.ts:44` `nome: 'mee-class'`
- `src/lib/prodotti.ts:45` `percorso: '/mee-class'`
- `src/lib/prodotti.ts:46` `icona: '/mee-class-icon.png'`
(le righe 7 e 45 sono commenti e voce; nessun altro riferimento a mee-class in quella cartella.)

## 2. Tre cose che la voce richiede e che oggi non esistono

1. **Percorso.** `LocalePath` (`src/lib/localePaths.ts`, riga 30 in poi) non contiene `/mee-lang`.
   Per usare `percorso: '/mee-lang'` bisogna aggiungerlo al tipo E creare la pagina
   `src/app/[locale]/mee-lang` in sette lingue. Finche' la pagina non c'e', il link darebbe 404.
   Proposta: aggiungere `'/mee-lang'` al tipo e la pagina, oppure, per ora, `percorso: '/products'`.
   **Decisione tua.**
2. **Icona.** Non esiste un file icona per mee-lang. In `/Users/test/Sviluppo_Locale/mee-lang/assets`
   ci sono solo `css` e `js`. Serve un file (es. `/mee-lang-icon.png`) da te o da un'immagine approvata.
   Non la invento.
3. **"Prossimamente su wordpress.org".** Il tipo `Prodotto` non ha un campo di stato.
   Proposta minima: un campo opzionale `prossimamente?: boolean` (una riga nel tipo) e, nella
   scheda, una scritta "Prossimamente su wordpress.org" nella lingua della pagina. Il codice che
   stampa la scheda (`ProdottiView.tsx`) va letto e ritoccato per mostrarla. Le altre voci non
   cambiano (il campo e' opzionale).

## 3. La voce proposta (struttura identica a mee-class)

```ts
  {
    nome: 'mee-lang',
    percorso: '/products',          // vedi punto 2.1: cambiare quando esiste /mee-lang
    icona: '/mee-lang-icon.png',    // vedi punto 2.2: il file non esiste ancora
    prossimamente: true,            // vedi punto 2.3: campo nuovo, opzionale
    riga: {
      it: 'Plugin multilingue per WordPress: hreflang, traduzione e negozio, 50 euro l anno',
      en: 'Multilingual plugin for WordPress: hreflang, translation and shop, 50 EUR a year',
      nl: 'Meertalige plugin voor WordPress: hreflang, vertaling en webshop, 50 EUR per jaar',
      fr: 'Extension multilingue pour WordPress : hreflang, traduction et boutique, 50 EUR par an',
      de: 'Mehrsprachiges Plugin für WordPress: hreflang, Übersetzung und Shop, 50 EUR pro Jahr',
      es: 'Plugin multilingüe para WordPress: hreflang, traducción y tienda, 50 EUR al año',
      pt: 'Plugin multilíngue para WordPress: hreflang, tradução e loja, 50 EUR por ano',
    },
  },
```

Nota sul testo: il prezzo nella riga e' una scelta da confermare. Se non vuoi il prezzo
nella riga, tolgo "50 EUR" da tutte e sette le lingue (ordine del titolare: i prezzi non si
mettono a caso). Le sette frasi sono una prima stesura e NON sono ancora state cercate come
le dicono gli altri (regola del 2/10 e del 18/10: si cerca prima). Vanno verificate prima della
pubblicazione.

Tabella dei prezzi, dal piano: `/Users/test/Sviluppo_Locale/mee-lang/PIANO.md`,
sezione "Prezzo" (24/10/2026):
- Gratis fino a 2 lingue, webshop incluso.
- 50 EUR l'anno fino a 5 lingue, webshop incluso.
- 60 EUR l'anno lingue illimitate + 3 siti.
Quindi il prezzo di partenza nella riga e' 50 EUR (il "gratis" e' il piano Free, non il prezzo).

## 4. Cosa NON e' stato fatto in questa proposta

- Nessun file in `mee-table-platform` e' stato toccato.
- Nessun deploy, nessun commit, nessun push.
- Le sette frasi non sono ancora passate per la ricerca di come le dicono gli altri
  (vedi sopra).
- Il campo `prossimamente` e la pagina `/mee-lang` non esistono ancora.

## 5. Da decidere prima di applicare (in ordine)

1. Percorso: `/products` per ora, oppure creare `/mee-lang` (pagina in sette lingue).
2. File icona di mee-lang: chi lo fornisce.
3. Campo `prossimamente` sì / no.
4. Prezzo nella riga sì / no.
5. Quando applicare: dopo il tuo sì, con prove e `e-arrivato-davvero.sh` come per ogni consegna.
