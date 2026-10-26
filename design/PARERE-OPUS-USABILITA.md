# Parere di usabilità su mee-lang (letto il codice vero, 26/10/2026)

## 1. Tre cose che oggi rendono mee-lang più difficile di WPML

**a) Chi salva la traduzione nell'editor viene SBATTUTO FUORI dall'editor.**
Il metabox dentro `post.php` (`admin-colonne.php:366-467`, nato apposta perché il titolare
ha detto «non voglio andare in un'altra pagina») manda il form a `admin_post_mee_lang_editor_salva`.
Quella azione (`editor.php:339-346`) chiama sempre `mee_lang_editor_url()`, che punta alla vecchia
schermata a pagina intera `admin.php?page=mee-lang&scheda=traduci&modifica=...`. Risultato: si clicca
"Salva la traduzione" dentro Gutenberg e si finisce catapultati nella stanza separata che si voleva
eliminare. Il bug nega esattamente l'ordine che l'ha fatto nascere.

**b) Il selettore non ha la modalità "tendina" chiesta esplicitamente.**
`selettore.php:225-271` (`mee_lang_selettore_elenco`) produce sempre e solo una `<ul>` orizzontale.
La scheda Impostazioni (`pannello.php:2008-2042`) offre bandiere sì/no, nomi sì/no, grandezza, menu/footer:
manca proprio l'opzione "tre lingue in fila OPPURE menu a tendina" che il titolare ha citato come
standard WPML da copiare uguale.

**c) Due stanze diverse per la stessa identica azione.**
`mee_lang_vista_editor()` (`editor.php:366-566`, pagina intera) e `mee_lang_editor_metabox()`
(`admin-colonne.php:366-467`, dentro l'editor) duplicano blocchi, foto e salvataggio con due
markup e due JS diversi (`pannello.js` via form classico vs `editor-metabox.js` via form generato
al volo). Stesso lavoro, due codici da mantenere: esattamente la complicazione che la regola 23
vieta, e la causa diretta del difetto (a).

## 2. Il riquadro affiancato nell'editor: raccomandazione tecnica

La scelta già fatta in `EDITOR-AFFIANCATO-NELL-EDITOR.md` (metabox classico `add_meta_box`, non
pannello laterale Gutenberg) è quella giusta, e l'ho verificata contro il codice: riusa
`mee_lang_editor_blocchi()`/`mee_lang_editor_tradotto()`/`mee_lang_contesto_html()` senza build JS,
rischio di rottura basso (API metabox stabile da anni). Il pannello laterale SlotFill sarebbe
stato il rischio alto segnalato nel documento (JS/REST da scrivere e da mantenere a ogni release
di Gutenberg). **Non cambierei la strada**: completerei quella scelta togliendo la stanza a pagina
intera come superficie di lavoro quotidiana (resta solo come fallback per chi non apre l'editor
a blocchi) e correggendo il redirect del punto 1a perché torni a `post.php`, non ad `admin.php`.

## 3. Da copiare / da non copiare di WPML

**Copiare:** colonna "Lingua" nell'elenco contenuti + filtro (fatto, `admin-colonne.php`); barra
della lingua fissa in alto nell'editor (fatto); opzioni granulari del selettore (fatte, mancano solo
tendina e anteprima); import da altri plugin senza perdita (in corso, `import.php`).
**Non copiare:** due interfacce diverse per tradurre (è il difetto 1c, non va replicato); il motore
a crediti/parole da ricomprare (già evitato, `DOLORI-DEGLI-UTENTI.md` punto 3); le impostazioni
sparse su troppi sotto-menu: mee-lang deve restare nelle 5-6 schede che ha.

## 4. Ordine di lavoro per le prossime cinque modifiche

1. **Correggere il redirect di `mee_lang_editor_azione()`** verso `post.php` quando si arriva dal
   metabox: oggi rompe l'unica cosa per cui il metabox è nato.
2. **Eliminare la doppia stanza**, lasciando solo il metabox come via quotidiana: un difetto corretto
   in due posti diversi torna, se i due posti restano vivi.
3. **Aggiungere la modalità tendina al selettore**: è una richiesta letterale e non ancora fatta.
4. **Anteprima live delle opzioni del selettore** nella scheda Impostazioni: oggi si salva alla cieca
   e si va a controllare sul sito vero, un passo in più che WPML in parte risparmia.
5. **Permettere "Da" diverso dalla lingua del sito dentro il metabox** quando ci sono 3+ lingue (oggi
   è fissa sull'originale, `admin-colonne.php:397-407`): con più lingue capita di voler tradurre da
   una traduzione già fatta, non sempre dalla base.

## 5. Un difetto che nessuno ha ancora notato

La preferenza "nascondi le foto" nel metabox vive solo in `localStorage` (`editor-metabox.js`,
chiave `meeLangFotoNascoste`), non per utente WordPress. Chi traduce da due macchine (ufficio e
casa, frequente per chi gestisce più locali) deve rinascondere le foto ogni volta: piccolo, ma è
esattamente il tipo di piccola frizione che fa dire «questo plugin è meno comodo di prima» senza che
nessuno sappia dire perché.

## Riassunto del punto 4
1. Il redirect del salvataggio nel metabox riporta alla stanza vecchia: si corregge subito, è una regressione.
2. Si tiene solo il metabox come stanza di traduzione quotidiana, si ritira la pagina intera.
3. Si aggiunge la tendina al selettore: è nelle parole esatte del titolare e manca.
4. Si mette un'anteprima live delle opzioni del selettore in Impostazioni.
5. Si sblocca la scelta libera di "Da" nel metabox quando ci sono tre o più lingue.
