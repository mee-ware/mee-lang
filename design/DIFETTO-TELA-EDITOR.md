# Difetto aperto: con mee-lang attivo la tela dell'editor sparisce (26/10/2026)

## Il sintomo, misurato
- Sito di prova: http://127.0.0.1:9450 (utente breedartstudios).
- Pagina: /wp-admin/post.php?post=17669&action=edit (copia italiana di AUDIO).
- Con mee-lang ATTIVO: `iframe[name="editor-canvas"]` alto **0 pixel**. Nella fotografia si vede
  la testata dell'editor e sotto subito il riquadro «Traduci questa pagina»: la pagina con le sue
  foto non si vede.
- Con mee-lang DISATTIVATO: stesso iframe alto **871 pixel**, con le immagini dentro.

## Cosa NON e' la causa (provato, non ipotizzato)
- Non sono le regole di posizionamento fisse della barra: rimosse, il difetto resta.
- Non e' la barra in cima: disattivata del tutto (`in_admin_header` commentato), il difetto resta.
- Non e' l'apertura automatica del pannello «Meta Boxes»: il codice che la faceva e' gia' stato
  tolto, eppure il pannello risulta aperto.
- Il contenuto c'e': dentro l'iframe si contano 2 immagini. E' l'altezza che va a zero.

## Sospetti rimasti, in ordine
1. `add_meta_box( ..., 'normal', 'high' )` con 21 campi: qualcosa nel calcolo dell'altezza della
   tela dell'editor a blocchi quando c'e' un riquadro molto alto.
2. `assets/js/editor-metabox.js`: il listener che clicca i pulsanti «Meta Boxes» potrebbe scattare
   ancora (eredita da una versione precedente) e aprire il pannello, che spinge la tela a zero.
3. L'accodamento di `assets/css/selettore.css` nel pannello (`admin_enqueue_scripts`): da provare
   a toglierlo e rimisurare.

## Come si verifica in un minuto
```
cd ~/Sviluppo_Locale/mee-table-fixed
NODE_PATH=$PWD/node_modules node /tmp/checkfoto.js     # stampa altezzaTela
```
(lo script accede, apre la pagina e legge l'altezza dell'iframe)

## Cosa NON fare
- Non rimettere `position: fixed` sulla barra: e' gia' stato provato e peggiora.
- Non aprire il pannello «Meta Boxes» da soli all'avvio.
