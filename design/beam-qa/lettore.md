```javascript
/* assets/js/ascolto-lettore.js */
/* eslint-disable */
var mee_lang_stato_lettore = {
    inizializzato: false,
    contenuto: null,
    lingua: 'it-IT',
    frasi: [],
    indice: 0,
    in_corso: false,
    in_pausa: false,
    velocita: 1,
    voce: '',
    voci: [],
    token: 0,
    ui: null
};

function mee_lang_escape_html(valore) {
    return String(valore == null ? '' : valore)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function mee_lang_normalizza_testo(testo) {
    return String(testo == null ? '' : testo).replace(/\s+/g, ' ').trim();
}

function mee_lang_rileva_lingua() {
    var lingua = '';
    if (document && document.documentElement) {
        lingua = document.documentElement.getAttribute('lang') || '';
    }
    if (!lingua && window.navigator) {
        lingua = window.navigator.language || '';
    }
    if (!lingua) {
        lingua = 'it-IT';
    }
    return String(lingua).trim();
}

function mee_lang_base_lingua(codice) {
    return String(codice == null ? '' : codice).split('-')[0].toLowerCase();
}

function mee_lang_chiave_voce() {
    return 'mee_lang_voce_' + mee_lang_base_lingua(mee_lang_stato_lettore.lingua);
}

function mee_lang_trova_contenuto() {
    var selettori = ['#content', '#main', '.entry-content', 'article', '.site-content', '.post-content', 'main'];
    var i;
    for (i = 0; i < selettori.length; i++) {
        try {
            var elemento = document.querySelector(selettori[i]);
            if (elemento) {
                return elemento;
            }
        } catch (errore) {}
    }
    return document.body || document.documentElement;
}

function mee_lang_estrattore_testo(elemento) {
    if (!elemento) {
        return '';
    }
    var clone = elemento.cloneNode(true);
    var da_rimuovere = clone.querySelectorAll('script, style, nav, footer, header, aside, noscript, iframe, .mee-lang-lettore');
    var i;
    for (i = 0; i < da_rimuovere.length; i++) {
        if (da_rimuovere[i] && da_rimuovere[i].parentNode) {
            da_rimuovere[i].parentNode.removeChild(da_rimuovere[i]);
        }
    }
    return clone.textContent || '';
}

function mee_lang_dividi_frasi(testo, lingua) {
    var risultato = [];
    var pulito = mee_lang_normalizza_testo(testo);
    if (!pulito) {
        return risultato;
    }

    if (typeof Intl !== 'undefined' && typeof Intl.Segmenter === 'function') {
        try {
            var segmenter = new Intl.Segmenter(lingua, { granularity: 'sentence' });
            var segmenti = Array.from(segmenter.segment(pulito));
            segmenti.forEach(function(segmento) {
                var frase = mee_lang_normalizza_testo(segmento && segmento.segment ? segmento.segment : '');
                if (frase) {
                    risultato.push(frase);
                }
            });
        } catch (errore) {
            risultato = [];
        }
    }

    if (risultato.length === 0) {
        var corrispondenze = pulito.match(/[^.!?…]+[.!?…]+|[^.!?…]+/g);
        if (!corrispondenze) {
            corrispondenze = [pulito];
        }
        corrispondenze.forEach(function(frase) {
            var normalizzata = mee_lang_normalizza_testo(frase);
            if (normalizzata) {
                risultato.push(normalizzata);
            }
        });
    }

    return risultato;
}

function mee_lang_inietta_stile() {
    if (document.getElementById('mee-lang-stile')) {
        return;
    }
    var stile = document.createElement('style');
    stile.id = 'mee-lang-stile';
    stile.textContent =
        '.mee-lang-lettore{position:fixed;left:12px;right:12px;bottom:12px;z-index:99999;background:#ffffff;border:1px solid #c0c0c0;border-radius:10px;box-shadow:0 4px 16px rgba(0,0,0,.15);padding:12px;font-family:inherit;color:#222222;max-height:50vh;overflow:auto}' +
        '.mee-lang-stato{font-weight:bold;margin-bottom:8px}' +
        '.mee-lang-controlli{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:8px}' +
        '.mee-lang-controlli button{padding:6px 10px;cursor:pointer}' +
        '.mee-lang-controlli select{padding:5px 8px}' +
        '.mee-lang-frasi{margin:8px 0 0 18px;padding:0;max-height:200px;overflow:auto}' +
        '.mee-lang-frase{cursor:pointer;padding:2px 4px;border-radius:4px;line-height:1.45}' +
        '.mee-lang-frase-attiva{background:#ffeb3b}' +
        '@media (max-width:600px){.mee-lang-lettore{left:6px;right:6px}}';
    if (document.head) {
        document.head.appendChild(stile);
    } else {
        document.documentElement.appendChild(stile);
    }
}

function mee_lang_aggiorna_stato(messaggio) {
    var ui = mee_lang_stato_lettore.ui;
    if (ui && ui.stato) {
        ui.stato.textContent = messaggio;
    }
}

function mee_lang_evidenzia_frase(indice) {
    var elementi = document.querySelectorAll('.mee-lang-frase');
    var i;
    for (i = 0; i < elementi.length; i++) {
        if (i === indice) {
            elementi[i].classList.add('mee-lang-frase-attiva');
        } else {
            elementi[i].classList.remove('mee-lang-frase-attiva');
        }
    }
    if (indice >= 0 && elementi[indice]) {
        try {
            elementi[indice].scrollIntoView({ block: 'nearest' });
        } catch (errore) {}
    }
}

function mee_lang_trova_voce(nome, lingua) {
    var voci = [];
    try {
        voci = window.speechSynthesis.getVoices() || [];
    } catch (errore) {
        voci = [];
    }
    var codice = String(lingua || '').toLowerCase();
    var base = mee_lang_base_lingua(codice);

    if (nome) {
        var i;
        for (i = 0; i < voci.length; i++) {
            if (voci[i] && voci[i].name === nome) {
                return voci[i];
            }
        }
    }

    for (i = 0; i < voci.length; i++) {
        if (voci[i] && String(voci[i].lang || '').toLowerCase() === codice) {
            return voci[i];
        }
    }
    for (i = 0; i < voci.length; i++) {
        if (voci[i] && mee_lang_base_lingua(voci[i].lang) === base) {
            return voci[i];
        }
    }
    return null;
}

function mee_lang_popola_voci() {
    var ui = mee_lang_stato_lettore.ui;
    if (!ui || !ui.selectVoce) {
        return;
    }
    var select = ui.selectVoce;
    var voci = [];
    try {
        voci = window.speechSynthesis.getVoices() || [];
    } catch (errore) {
        voci = [];
    }
    mee_lang_stato_lettore.voci = voci;

    while (select.firstChild) {
        select.removeChild(select.firstChild);
    }

    var base = mee_lang_base_lingua(mee_lang_stato_lettore.lingua);
    var filtrate = voci.filter(function(voce) {
        return mee_lang_base_lingua(voce && voce.lang) === base;
    });
    if (filtrate.length === 0) {
        filtrate = voci.slice();
    }

    if (filtrate.length === 0) {
        var opzioneVuota = document.createElement('option');
        opzioneVuota.value = '';
        opzioneVuota.textContent = 'Nessuna voce disponibile';
        select.appendChild(opzioneVuota);
        mee_lang_stato_lettore.voce = '';
        return;
    }

    filtrate.forEach(function(voce) {
        var option = document.createElement('option');
        option.value = voce && voce.name ? voce.name : '';
        option.textContent = String((voce && voce.name) ? voce.name : 'Voce') +
            ' (' + String(voce && voce.lang ? voce.lang : '') + ')' +
            (voce && voce.default ? ' - predefinita' : '');
        select.appendChild(option);
    });

    var precedente = '';
    try {
        precedente = localStorage.getItem(mee_lang_chiave_voce()) || '';
    } catch (errore) {
        precedente = '';
    }
    if (!precedente) {
        precedente = mee_lang_stato_lettore.voce || select.value;
    }

    var trovata = false;
    var i;
    for (i = 0; i < select.options.length; i++) {
        if (select.options[i].value === precedente) {
            trovata = true;
            break;
        }
    }
    if (trovata) {
        select.value = precedente;
    } else if (select.options.length > 0) {
        select.value = select.options[0].value;
    }
    mee_lang_stato_lettore.voce = select.value;
}

function mee_lang_popola_frasi() {
    var ui = mee_lang_stato_lettore.ui;
    if (!ui || !ui.lista) {
        return;
    }
    var lista = ui.lista;
    while (lista.firstChild) {
        lista.removeChild(lista.firstChild);
    }
    mee_lang_stato_lettore.frasi.forEach(function(frase, indice) {
        var elemento = document.createElement('li');
        elemento.className = 'mee-lang-frase';
        elemento.dataset.indice = String(indice);
        elemento.textContent = (indice + 1) + '. ' + frase;
        elemento.addEventListener('click', function() {
            mee_lang_vai_a_frase(indice);
        });
        lista.appendChild(elemento);
    });
}

function mee_lang_crea_ui() {
    mee_lang_inietta_stile();

    var contenitore = document.getElementById('mee-lang-lettore');
    if (!contenitore) {
        contenitore = document.createElement('div');
        contenitore.id = 'mee-lang-lettore';
        if (document.body) {
            document.body.appendChild(contenitore);
        } else {
            document.documentElement.appendChild(contenitore);
        }
    }
    contenitore.className = 'mee-lang-lettore';

    while (contenitore.firstChild) {
        contenitore.removeChild(contenitore.firstChild);
    }

    var stato = document.createElement('div');
    stato.id = 'mee-lang-stato';
    stato.className = 'mee-lang-stato';
    stato.setAttribute('role', 'status');
    stato.setAttribute('aria-live', 'polite');
    stato.textContent = 'Pronto';

    var controlli = document.createElement('div');
    controlli.className = 'mee-lang-controlli';

    function crea_pulsante(testo) {
        var pulsante = document.createElement('button');
        pulsante.type = 'button';
        pulsante.textContent = testo;
        return pulsante;
    }

    var btnAvvia = crea_pulsante('Avvia');
    var btnPausa = crea_pulsante('Pausa');
    var btnRiprendi = crea_pulsante('Riprendi');
    var btnFerma = crea_pulsante('Ferma');
    var btnFrasi = crea_pulsante('Frasi');

    var selectVelocita = document.createElement('select');
    selectVelocita.setAttribute('aria-label', 'Velocita');
    [
        { valore: '0.75', testo: '0.75x' },
        { valore: '1', testo: '1x' },
        { valore: '1.25', testo: '1.25x' },
        { valore: '1.5', testo: '1.5x' },
        { valore: '2', testo: '2x' }
    ].forEach(function(item) {
        var option = document.createElement('option');
        option.value = item.valore;
        option.textContent = item.testo;
        if (item.valore === '1') {
            option.selected = true;
        }
        selectVelocita.appendChild(option);
    });

    var selectVoce = document.createElement('select');
    selectVoce.setAttribute('aria-label', 'Voce');

    var dettagli = document.createElement('div');
    dettagli.style.display = 'none';
    var lista = document.createElement('ol');
    lista.id = 'mee-lang-frasi';
    lista.className = 'mee-lang-frasi';
    dettagli.appendChild(lista);

    controlli.appendChild(btnAvvia);
    controlli.appendChild(btnPausa);
    controlli.appendChild(btnRiprendi);
    controlli.appendChild(btnFerma);
    controlli.appendChild(btnFrasi);
    controlli.appendChild(selectVelocita);
    controlli.appendChild(selectVoce);

    contenitore.appendChild(stato);
    contenitore.appendChild(controlli);
    contenitore.appendChild(dettagli);

    mee_lang_stato_lettore.ui = {
        contenitore: contenitore,
        stato: stato,
        btnAvvia: btnAvvia,
        btnPausa: btnPausa,
        btnRiprendi: btnRiprendi,
        btnFerma: btnFerma,
        btnFrasi: btnFrasi,
        selectVelocita: selectVelocita,
        selectVoce: selectVoce,
        dettagli: dettagli,
        lista: lista
    };

    btnAvvia.addEventListener('click', mee_lang_avvia);
    btnPausa.addEventListener('click', mee_lang_pausa);
    btnRiprendi.addEventListener('click', mee_lang_riprendi);
    btnFerma.addEventListener('click', mee_lang_ferma);
    btnFrasi.addEventListener('click', function() {
        if (dettagli.style.display === 'none') {
            dettagli.style.display = 'block';
            btnFrasi.textContent = 'Nascondi frasi';
        } else {
            dettagli.style.display = 'none';
            btnFrasi.textContent = 'Frasi';
        }
    });
    selectVelocita.addEventListener('change', function() {
        mee_lang_cambia_velocita(this.value);
    });
    selectVoce.addEventListener('change', function() {
        mee_lang_cambia_voce(this.value);
    });
}

function mee_lang_imposta_pulsanti() {
    var ui = mee_lang_stato_lettore.ui;
    if (!ui) {
        return;
    }
    var abilitato = mee_lang_stato_lettore.frasi.length > 0;
    ui.btnAvvia.disabled = !abilitato;
    ui.btnPausa.disabled = !abilitato;
    ui.btnRiprendi.disabled = !abilitato;
    ui.btnFerma.disabled = !abilitato;
}

function mee_lang_avvia() {
    if (mee_lang_stato_lettore.frasi.length === 0) {
        mee_lang_aggiorna_stato('Nessuna frase da leggere');
        return;
    }
    if (mee_lang_stato_lettore.in_pausa) {
        mee_lang_riprendi();
        return;
    }
    if (mee_lang_stato_lettore.in_corso) {
        return;
    }

    mee_lang_stato_lettore.in_corso = true;
    mee_lang_stato_lettore.in_pausa = false;
    if (mee_lang_stato_lettore.indice < 0 || mee_lang_stato_lettore.indice >= mee_lang_stato_lettore.frasi.length) {
        mee_lang_stato_lettore.indice = 0;
    }
    mee_lang_aggiorna_stato('Lettura in corso');
    mee_lang_parla_frase(mee_lang_stato_lettore.indice);
}

function mee_lang_pausa() {
    if (!mee_lang_stato_lettore.in_corso || mee_lang_stato_lettore.in_pausa) {
        return;
    }
    mee_lang_stato_lettore.in_pausa = true;
    try {
        window.speechSynthesis.pause();
    } catch (errore) {}
    mee_lang_aggiorna_stato('In pausa');
}

function mee_lang_riprendi() {
    if (!mee_lang_stato_lettore.in_pausa) {
        return;
    }
    mee_lang_stato_lettore.in_pausa = false;
    try {
        window.speechSynthesis.resume();
    } catch (errore) {}
    mee_lang_aggiorna_stato('Lettura in corso');
}

function mee_lang_ferma() {
    mee_lang_stato_lettore.token++;
    mee_lang_stato_lettore.in_corso = false;
    mee_lang_stato_lettore.in_pausa = false;
    mee_lang_stato_lettore.indice = 0;
    try {
        window.speechSynthesis.cancel();
    } catch (errore) {}
    mee_lang_evidenzia_frase(-1);
    mee_lang_aggiorna_stato('Fermato');
}

function mee_lang_parla_frase(indice) {
    if (!mee_lang_stato_lettore.in_corso) {
        return;
    }
    if (indice >= mee_lang_stato_lettore.frasi.length) {
        mee_lang_stato_lettore.in_corso = false;
        mee_lang_stato_lettore.in_pausa = false;
        mee_lang_stato_lettore.indice = 0;
        mee_lang_evidenzia_frase(-1);
        mee_lang_aggiorna_stato('Lettura completata');
        return;
    }

    mee_lang_stato_lettore.indice = indice;
    mee_lang_evidenzia_frase(indice);

    var token = ++mee_lang_stato_lettore.token;
    var frase = mee_lang_stato_lettore.frasi[indice];
    var utterance = new SpeechSynthesisUtterance(frase);
    utterance.lang = mee_lang_stato_lettore.lingua;
    utterance.rate = Number(mee_lang_stato_lettore.velocita) || 1;

    var voce = mee_lang_trova_voce(mee_lang_stato_lettore.voce, mee_lang_stato_lettore.lingua);
    if (voce) {
        utterance.voice = voce;
    }

    utterance.onstart = function() {
        if (token !== mee_lang_stato_lettore.token || !mee_lang_stato_lettore.in_corso || mee_lang_stato_lettore.in_pausa) {
            return;
        }
        mee_lang_aggiorna_stato('Lettura in corso: frase ' + (indice + 1) + ' di ' + mee_lang_stato_lettore.frasi.length);
    };

    utterance.onend = function() {
        if (token !== mee_lang_stato_lettore.token) {
            return;
        }
        if (!mee_lang_stato_lettore.in_corso || mee_lang_stato_lettore.in_pausa) {
            return;
        }
        mee_lang_parla_frase(indice + 1);
    };

    utterance.onerror = function(evento) {
        if (token !== mee_lang_stato_lettore.token) {
            return;
        }
        if (!mee_lang_stato_lettore.in_corso) {
            return;
        }
        var errore = evento && evento.error ? evento.error : '';
        if (errore === 'interrupted' || errore === 'canceled') {
            return;
        }
        mee_lang_stato_lettore.in_corso = false;
        mee_lang_stato_lettore.in_pausa = false;
        mee_lang_aggiorna_stato('Errore nella lettura: ' + mee_lang_escape_html(errore || 'sconosciuto'));
    };

    try {
        mee_lang_stato_lettore.utterance = utterance;
        window.speechSynthesis.speak(utterance);
    } catch (errore) {
        mee_lang_stato_lettore.in_corso = false;
        mee_lang_stato_lettore.in_pausa = false;
        mee_lang_aggiorna_stato('Errore nella lettura: ' + mee_lang_escape_html(errore && errore.message ? errore.message : errore));
    }
}

function mee_lang_cambia_velocita(valore) {
    var nuova = Number(valore);
    if (!isFinite(nuova) || nuova <= 0) {
        nuova = 1;
    }
    mee_lang_stato_lettore.velocita = nuova;
    var ui = mee_lang_stato_lettore.ui;
    if (ui && ui.selectVelocita) {
        ui.selectVelocita.value = String(nuova);
    }

    if (mee_lang_stato_lettore.in_corso && !mee_lang_stato_lettore.in_pausa) {
        mee_lang_stato_lettore.token++;
        try {
            window.speechSynthesis.cancel();
        } catch (errore) {}
        setTimeout(function() {
            if (mee_lang_stato_lettore.in_corso && !mee_lang_stato_lettore.in_pausa) {
                mee_lang_parla_frase(mee_lang_stato_lettore.indice);
            }
        }, 0);
    }
}

function mee_lang_cambia_voce(valore) {
    mee_lang_stato_lettore.voce = valore || '';
    try {
        localStorage.setItem(mee_lang_chiave_voce(), mee_lang_stato_lettore.voce);
    } catch (errore) {}

    if (mee_lang_stato_lettore.in_corso && !mee_lang_stato_lettore.in_pausa) {
        mee_lang_stato_lettore.token++;
        try {
            window.speechSynthesis.cancel();
        } catch (errore) {}
        setTimeout(function() {
            if (mee_lang_stato_lettore.in_corso && !mee_lang_stato_lettore.in_pausa) {
                mee_lang_parla_frase(mee_lang_stato_lettore.indice);
            }
        }, 0);
    }
}

function mee_lang_vai_a_frase(indice) {
    if (indice < 0 || indice >= mee_lang_stato_lettore.frasi.length) {
        return;
    }
    mee_lang_ferma();
    setTimeout(function() {
        mee_lang_stato_lettore.indice = indice;
        mee_lang_stato_lettore.in_corso = false;
        mee_lang_stato_lettore.in_pausa = false;
        mee_lang_avvia();
    }, 60);
}

function mee_lang_init_lettore() {
    if (mee_lang_stato_lettore.inizializzato) {
        return;
    }
    if (!window || !('speechSynthesis' in window) || !('SpeechSynthesisUtterance' in window)) {
        return;
    }

    mee_lang_stato_lettore.inizializzato = true;
    mee_lang_stato_lettore.lingua = mee_lang_rileva_lingua();

    mee_lang_stato_lettore.contenuto = mee_lang_trova_contenuto();
    var testo = mee_lang_estrattore_testo(mee_lang_stato_lettore.contenuto);
    mee_lang_stato_lettore.frasi = mee_lang_dividi_frasi(testo, mee_lang_stato_lettore.lingua);

    mee_lang_crea_ui();
    mee_lang_popola_frasi();
    mee_lang_popola_voci();
    setTimeout(mee_lang_popola_voci, 250);

    try {
        window.speechSynthesis.onvoiceschanged = mee_lang_popola_voci;
    } catch (errore) {}

    mee_lang_imposta_pulsanti();

    if (mee_lang_stato_lettore.frasi.length === 0) {
        mee_lang_aggiorna_stato('Nessuna frase trovata');
    } else {
        mee_lang_aggiorna_stato('Pronto: ' + mee_lang_stato_lettore.frasi.length + ' frasi');
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mee_lang_init_lettore);
} else {
    mee_lang_init_lettore();
}
```