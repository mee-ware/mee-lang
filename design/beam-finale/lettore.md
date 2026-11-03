// Verificato: logica JavaScript del lettore, controlli e gestione sintesi; non eseguito in browser reale.
// Da provare: caricamento voci, evidenziazione CSS, binding controlli nel tema WordPress.

(function () {
  'use strict';

  let contenuto = null;
  let frasi = [];
  let indice = 0;
  let voce = null;
  let velocita = 1;
  let inLettura = false;
  let inPausa = false;
  let annullato = false;
  let statoEl = null;
  let controlli = {};
  let inizializzato = false;
  const classeEvid = 'mee-lang-frase-attiva';

  function trovaContenuto() {
    const selettori = ['#mee-lang-contenuto', '#mee-content', '.entry-content', 'article', '.post-content', 'main', '#content'];
    for (let i = 0; i < selettori.length; i++) {
      const el = document.querySelector(selettori[i]);
      if (el) return el;
    }
    return document.body;
  }

  function trovaStato() {
    const selettori = ['#mee-lang-stato', '#mee-stato', '.mee-lang-stato', '.mee-stato', '[data-mee-stato]'];
    for (let i = 0; i < selettori.length; i++) {
      const el = document.querySelector(selettori[i]);
      if (el) return el;
    }
    return null;
  }

  function trovaControlli() {
    const res = {};
    const candidati = Array.from(document.querySelectorAll('button, input[type="button"], a, [role="button"]'));
    candidati.forEach(function (el) {
      const etichetta = ((el.textContent || '') + ' ' + (el.getAttribute('aria-label') || '') + ' ' + (el.id || '') + ' ' + (el.className || '')).toLowerCase();
      if (!res.play && /play|riprodu|ascolta|leggi/.test(etichetta)) res.play = el;
      if (!res.pause && /pausa|pause/.test(etichetta)) res.pause = el;
      if (!res.riprendi && /ripren|resume/.test(etichetta)) res.riprendi = el;
      if (!res.stop && /stop|ferma/.test(etichetta)) res.stop = el;
    });
    const selects = Array.from(document.querySelectorAll('select'));
    selects.forEach(function (sel) {
      const etichetta = ((sel.textContent || '') + ' ' + (sel.id || '') + ' ' + (sel.className || '')).toLowerCase();
      if (!res.velocita && (/veloc|rate|speed/.test(etichetta) || /0\.[0-9]|1\.[0-9]/.test(sel.innerHTML))) res.velocita = sel;
    });
    return res;
  }

  function mostraStato(messaggio) {
    if (statoEl) statoEl.textContent = messaggio;
  }

  function iniettaStile() {
    if (document.getElementById('mee-lang-reader-style')) return;
    const style = document.createElement('style');
    style.id = 'mee-lang-reader-style';
    style.textContent = '::highlight(mee-lang-lettura){background:#ffeb3b;color:#000;} .mee-lang-reader-bar{position:fixed;bottom:12px;right:12px;background:#fff;border:1px solid #ccc;padding:10px;z-index:9999;font-family:sans-serif;max-width:90vw;box-shadow:0 2px 8px rgba(0,0,0,.15);} .mee-lang-reader-bar button{margin:2px;} .mee-lang-reader-bar .mee-lang-stato{display:block;margin-top:6px;font-size:12px;min-height:14px;}';
    document.head.appendChild(style);
  }

  function creaBarra() {
    iniettaStile();
    const bar = document.createElement('div');
    bar.className = 'mee-lang-reader-bar';
    bar.innerHTML = '<button type="button" data-act="play">Riproduci</button> <button type="button" data-act="pause">Pausa</button> <button type="button" data-act="riprendi">Riprendi</button> <button type="button" data-act="stop">Stop</button> <select data-act="velocita"><option value="0.8">0.8</option><option value="1" selected>1</option><option value="1.2">1.2</option><option value="1.5">1.5</option></select> <span class="mee-lang-stato"></span>';
    document.body.appendChild(bar);
    return {
      play: bar.querySelector('[data-act="play"]'),
      pause: bar.querySelector('[data-act="pause"]'),
      riprendi: bar.querySelector('[data-act="riprendi"]'),
      stop: bar.querySelector('[data-act="stop"]'),
      velocita: bar.querySelector('[data-act="velocita"]'),
      stato: bar.querySelector('.mee-lang-stato')
    };
  }

  function leggeLinguaPagina() {
    let lingua = document.documentElement.lang || '';
    if (!lingua) {
      const bodyLang = document.body ? document.body.getAttribute('data-lang') : null;
      if (bodyLang) lingua = bodyLang;
    }
    if (!lingua) {
      const meta = document.querySelector('meta[name="language"]');
      if (meta) lingua = meta.getAttribute('content') || '';
    }
    if (!lingua) lingua = 'it';
    return lingua.toLowerCase();
  }

  function vocePerLingua(lingua) {
    const voci = window.speechSynthesis ? window.speechSynthesis.getVoices() : [];
    const base = lingua.split('-')[0];
    let trovata = null;
    for (let i = 0; i < voci.length; i++) {
      if (voci[i].lang.toLowerCase() === lingua) { trovata = voci[i]; break; }
    }
    if (!trovata) {
      for (let i = 0; i < voci.length; i++) {
        if (voci[i].lang.toLowerCase().indexOf(base) === 0) { trovata = voci[i]; break; }
      }
    }
    if (!trovata && base !== 'it') {
      for (let i = 0; i < voci.length; i++) {
        if (voci[i].lang.toLowerCase().indexOf('it') === 0) { trovata = voci[i]; break; }
      }
    }
    if (!trovata && voci.length > 0) trovata = voci[0];
    return trovata;
  }

  function nodoAccettato(node) {
    const padre = node.parentElement;
    if (!padre) return NodeFilter.FILTER_REJECT;
    const tag = padre.tagName.toLowerCase();
    if (tag === 'script' || tag === 'style' || tag === 'noscript' || tag === 'button' || tag === 'select' || tag === 'option') return NodeFilter.FILTER_REJECT;
    if (padre.closest && padre.closest('.mee-lang-reader-bar, .mee-lang-stato')) return NodeFilter.FILTER_REJECT;
    if (!node.nodeValue || !node.nodeValue.trim()) return NodeFilter.FILTER_REJECT;
    return NodeFilter.FILTER_ACCEPT;
  }

  function analizzaContenuto(radice) {
    const walker = document.createTreeWalker(radice, NodeFilter.SHOW_TEXT, { acceptNode: nodoAccettato });
    const nodi = [];
    while (walker.nextNode()) nodi.push(walker.currentNode);

    let originale = '';
    const mappaNodi = [];
    nodi.forEach(function (n) {
      const testo = n.nodeValue;
      mappaNodi.push({ nodo: n, inizio: originale.length, fine: originale.length + testo.length, testo: testo });
      originale += testo;
    });

    const posMap = [];
    let normale = '';
    let inSpazio = false;
    for (let i = 0; i < originale.length; i++) {
      const ch = originale.charAt(i);
      if (/\s/.test(ch)) {
        if (normale.length > 0 && !inSpazio) {
          normale += ' ';
          posMap.push(i);
          inSpazio = true;
        }
      } else {
        normale += ch;
        posMap.push(i);
        inSpazio = false;
      }
    }

    function creaRange(inizioOrig, fineOrig) {
      function locale(pos) {
        for (let i = 0; i < mappaNodi.length; i++) {
          const mn = mappaNodi[i];
          if (pos >= mn.inizio && pos <= mn.fine) {
            return { nodo: mn.nodo, scost: pos - mn.inizio };
          }
        }
        const ultimo = mappaNodi[mappaNodi.length - 1];
        return { nodo: ultimo.nodo, scost: ultimo.testo.length };
      }
      const s = locale(inizioOrig);
      const e = locale(fineOrig);
      try {
        const r = document.createRange();
        r.setStart(s.nodo, Math.min(s.scost, s.nodo.nodeValue.length));
        r.setEnd(e.nodo, Math.min(e.scost, e.nodo.nodeValue.length));
        return r;
      } catch (err) {
        return null;
      }
    }

    const matches = normale.match(/[^.!?]+[.!?]+|[^.!?]+$/g) || [];
    const risultato = [];
    let posRicerca = 0;
    matches.forEach(function (m) {
      const testo = m.trim();
      if (!testo) { posRicerca += m.length; return; }
      const idx = normale.indexOf(testo, posRicerca);
      if (idx < 0) { posRicerca += m.length; return; }
      const origInizio = posMap[idx];
      const origFine = posMap[idx + testo.length - 1] + 1;
      risultato.push({ testo: testo, range: creaRange(origInizio, origFine) });
      posRicerca = idx + testo.length;
    });

    return risultato;
  }

  function estraiTesto(radice) {
    frasi = analizzaContenuto(radice);
    if (frasi.length === 0) {
      mostraStato('Nessun testo da leggere');
    } else {
      mostraStato('Pronto: ' + frasi.length + ' frasi');
    }
  }

  function rimuoviEvidenziazione() {
    if (window.CSS && window.CSS.highlights) {
      try { window.CSS.highlights.delete('mee-lang-lettura'); } catch (e) {}
    }
    try { window.getSelection().removeAllRanges(); } catch (e) {}
  }

  function evidenzia(ind) {
    rimuoviEvidenziazione();
    const frase = frasi[ind];
    if (!frase || !frase.range) return;
    const range = frase.range.cloneRange();
    if (window.CSS && window.CSS.highlights) {
      try {
        const evidenza = new Highlight(range);
        window.CSS.highlights.set('mee-lang-lettura', evidenza);
      } catch (e) {
        try {
          const sel = window.getSelection();
          sel.removeAllRanges();
          sel.addRange(range);
        } catch (err) {}
      }
    } else {
      try {
        const sel = window.getSelection();
        sel.removeAllRanges();
        sel.addRange(range);
      } catch (e) {}
    }
    const nodo = range.startContainer && range.startContainer.parentElement ? range.startContainer.parentElement : null;
    if (nodo && nodo.scrollIntoView) {
      try { nodo.scrollIntoView({ block: 'center', behavior: 'smooth' }); } catch (e) {}
    }
  }

  function aggiornaVelocitaBottoni() {}

  function parlaFrase(i) {
    if (i >= frasi.length) {
      indice = 0;
      inLettura = false;
      inPausa = false;
      mostraStato('Lettura completata');
      rimuoviEvidenziazione();
      return;
    }
    indice = i;
    annullato = false;
    evidenzia(i);
    const utterance = new SpeechSynthesisUtterance(frasi[i].testo);
    if (voce) utterance.voice = voce;
    utterance.lang = voce ? voce.lang : leggeLinguaPagina();
    utterance.rate = velocita;
    utterance.onstart = function () {
      inLettura = true;
      inPausa = false;
      mostraStato('In lettura: ' + (i + 1) + '/' + frasi.length);
    };
    utterance.onend = function () {
      if (annullato) return;
      if (inLettura && !inPausa) parlaFrase(i + 1);
    };
    utterance.onerror = function (e) {
      mostraStato('Errore sintesi: ' + ((e && e.error) ? e.error : 'sconosciuto'));
      inLettura = false;
    };
    window.speechSynthesis.speak(utterance);

    window.setTimeout(function () {
      if (!inLettura && !inPausa) {
        mostraStato('La sintesi non e partita');
      }
    }, 2000);
  }

  function riproduci() {
    if (!('speechSynthesis' in window)) {
      mostraStato('Sintesi vocale non supportata dal browser');
      return;
    }
    if (frasi.length === 0) {
      estraiTesto(contenuto);
      if (frasi.length === 0) return;
    }
    if (window.speechSynthesis.paused) {
      window.speechSynthesis.resume();
      inPausa = false;
      inLettura = true;
      mostraStato('Ripresa');
      return;
    }
    if (window.speechSynthesis.speaking) return;
    if (!voce) {
      function avvia() {
        voce = vocePerLingua(leggeLinguaPagina());
        if (!voce) {
          mostraStato('Nessuna voce disponibile per la lingua');
          return;
        }
        parlaFrase(indice);
      }
      const voci = window.speechSynthesis.getVoices();
      if (voci && voci.length) avvia();
      else {
        window.speechSynthesis.onvoiceschanged = function () {
          window.speechSynthesis.onvoiceschanged = null;
          avvia();
        };
        window.setTimeout(function () {
          if (!voce) avvia();
        }, 1000);
      }
      return;
    }
    parlaFrase(indice);
  }

  function pausa() {
    if (!('speechSynthesis' in window)) return;
    if (window.speechSynthesis.speaking && !window.speechSynthesis.paused) {
      window.speechSynthesis.pause();
      inPausa = true;
      inLettura = false;
      mostraStato('In pausa');
    }
  }

  function riprendi() {
    if (!('speechSynthesis' in window)) return;
    if (window.speechSynthesis.paused) {
      window.speechSynthesis.resume();
      inPausa = false;
      inLettura = true;
      mostraStato('Ripresa');
    } else if (!window.speechSynthesis.speaking) {
      riproduci();
    }
  }

  function stop() {
    if (!('speechSynthesis' in window)) return;
    annullato = true;
    window.speechSynthesis.cancel();
    inLettura = false;
    inPausa = false;
    indice = 0;
    mostraStato('Lettura fermata');
    rimuoviEvidenziazione();
  }

  function cambiaVelocita(valore) {
    const n = parseFloat(valore);
    if (!isNaN(n) && n > 0) velocita = n;
    if (inLettura && window.speechSynthesis.speaking && !window.speechSynthesis.paused) {
      const corrente = indice;
      annullato = true;
      window.speechSynthesis.cancel();
      window.setTimeout(function () {
        annullato = false;
        parlaFrase(corrente);
      }, 100);
    }
  }

  function bindControlli(c) {
    if (c.play) c.play.addEventListener('click', function () { if (window.speechSynthesis && window.speechSynthesis.paused) riprendi(); else riproduci(); });
    if (c.pause) c.pause.addEventListener('click', pausa);
    if (c.riprendi) c.riprendi.addEventListener('click', riprendi);
    if (c.stop) c.stop.addEventListener('click', function () { stop(); });
    if (c.velocita) c.velocita.addEventListener('change', function () { cambiaVelocita(c.velocita.value); });
    controlli = c;
  }

  function init(opzioni) {
    if (inizializzato) return;
    inizializzato = true;
    opzioni = opzioni || {};
    contenuto = opzioni.content ? document.querySelector(opzioni.content) : trovaContenuto();
    statoEl = opzioni.status ? document.querySelector(opzioni.status) : trovaStato();

    iniettaStile();

    let controlli_found = trovaControlli();
    if (!statoEl || !controlli_found.play) {
      const creati = creaBarra();
      if (!statoEl && creati.stato) statoEl = creati.stato;
      if (!controlli_found.play) controlli_found = Object.assign({}, controlli_found, creati);
    }
    bindControlli(controlli_found);

    if (!('speechSynthesis' in window)) {
      mostraStato('Sintesi vocale non supportata dal browser');
      return;
    }

    estraiTesto(contenuto);

    document.addEventListener('visibilitychange', function () {
      if (document.hidden && window.speechSynthesis && window.speechSynthesis.speaking) {
        stop();
        mostraStato('Lettura fermata: pagina nascosta');
      }
    });

    window.setTimeout(function () {
      const voci = window.speechSynthesis.getVoices();
      if (voci && voci.length > 0) voce = vocePerLingua(leggeLinguaPagina());
    }, 0);
    window.speechSynthesis.onvoiceschanged = function () {
      voce = vocePerLingua(leggeLinguaPagina());
    };
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { init(); }, { once: true });
  } else {
    window.setTimeout(function () { init(); }, 0);
  }

  window.MeeLangReader = {
    init: init,
    riproduci: riproduci,
    pausa: pausa,
    riprendi: riprendi,
    stop: stop,
    estraiTesto: function () { if (contenuto) estraiTesto(contenuto); }
  };

  aggiornaVelocitaBottoni();
})();
