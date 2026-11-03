```javascript
/* assets/js/ascolto-lettore.js */
(function () {
    'use strict';

    let mee_lang_voci = [];
    let mee_lang_voce_corrente = null;
    let mee_lang_frasi = [];
    let mee_lang_indice_corrente = 0;
    let mee_lang_indice_globale = 0;
    let mee_lang_in_lettura = false;
    let mee_lang_in_pausa = false;
    let mee_lang_velocita = 1;
    let mee_lang_annullamento_interno = false;
    let mee_lang_testo_preparato = false;
    let mee_lang_ui = null;

    let mee_lang_btn_avvia = null;
    let mee_lang_btn_pausa = null;
    let mee_lang_btn_riprendi = null;
    let mee_lang_btn_stop = null;

    function mee_lang_normalizza_lingua(valore) {
        if (!valore) {
            return 'it';
        }
        return String(valore).toLowerCase().replace('_', '-').trim();
    }

    function mee_lang_rileva_lingua() {
        const candidati = [];

        if (typeof window.mee_lang_lingua_corrente === 'string') {
            candidati.push(window.mee_lang_lingua_corrente);
        }
        if (typeof window.meeLangLinguaCorrente === 'string') {
            candidati.push(window.meeLangLinguaCorrente);
        }
        if (window.meeLangData && typeof window.meeLangData.lingua === 'string') {
            candidati.push(window.meeLangData.lingua);
        }
        if (window.meeLang && typeof window.meeLang.lingua === 'string') {
            candidati.push(window.meeLang.lingua);
        }
        if (document.documentElement && document.documentElement.lang) {
            candidati.push(document.documentElement.lang);
        }

        const metaLocale = document.querySelector('meta[property="og:locale"]');
        if (metaLocale && metaLocale.content) {
            candidati.push(metaLocale.content);
        }

        const metaLingua = document.querySelector('meta[http-equiv="content-language"]');
        if (metaLingua && metaLingua.content) {
            candidati.push(metaLingua.content);
        }

        for (let i = 0; i < candidati.length; i += 1) {
            if (candidati[i] && String(candidati[i]).trim() !== '') {
                return mee_lang_normalizza_lingua(candidati[i]);
            }
        }

        return 'it';
    }

    function mee_lang_dividi_frasi(testo) {
        const lingua = mee_lang_rileva_lingua();

        if (typeof Intl !== 'undefined' && typeof Intl.Segmenter === 'function') {
            try {
                const segmentatore = new Intl.Segmenter(lingua, { granularity: 'sentence' });
                const risultato = [];

                for (const elemento of segmentatore.segment(testo)) {
                    risultato.push(elemento.segment);
                }

                if (risultato.length > 0) {
                    return risultato;
                }
            } catch (errore) {
                /* Prosegue con il metodo di emergenza. */
            }
        }

        const corrispondenze = String(testo).match(/[^.!?…\n]+[.!?…\n]+|[^.!?…\n]+/g);

        if (corrispondenze && corrispondenze.length > 0) {
            return corrispondenze;
        }

        return [String(testo)];
    }

    function mee_lang_accetta_nodo(nodo) {
        const genitore = nodo.parentNode;

        if (!genitore) {
            return false;
        }

        const nome = (genitore.nodeName || '').toLowerCase();
        if (nome === 'script' || nome === 'style' || nome === 'noscript' || nome === 'iframe' ||
            nome === 'textarea' || nome === 'input' || nome === 'select' || nome === 'button') {
            return false;
        }

        if (typeof genitore.closest === 'function') {
            try {
                if (genitore.closest('.mee-lang-lettore-ui, script, style, noscript, textarea, input, select, button')) {
                    return false;
                }
            } catch (errore) {
                /* Ignora eventuali errori del selettore. */
            }
        }

        if (!nodo.nodeValue || String(nodo.nodeValue).trim() === '') {
            return false;
        }

        try {
            const stile = window.getComputedStyle(genitore);
            if (stile.display === 'none' || stile.visibility === 'hidden') {
                return false;
            }
        } catch (errore) {
            /* Prosegue se il calcolo dello stile non e disponibile. */
        }

        return true;
    }

    function mee_lang_avvolgi_frase(nodo) {
        const parti = mee_lang_dividi_frasi(nodo.nodeValue);
        if (!parti || parti.length === 0) {
            return;
        }

        const frammento = document.createDocumentFragment();
        let spazio_precedente = true;

        parti.forEach(function (parte) {
            if (parte === '') {
                return;
            }

            if (!String(parte).trim()) {
                frammento.appendChild(document.createTextNode(parte));
                spazio_precedente = /\s$/.test(parte);
                return;
            }

            if (!spazio_precedente) {
                frammento.appendChild(document.createTextNode(' '));
            }

            const indice = mee_lang_indice_globale;
            const span = document.createElement('span');
            span.className = 'mee-lang-frase';
            span.setAttribute('data-mee-lang-indice', String(indice));
            span.textContent = parte;

            mee_lang_frasi.push(String(parte).trim());
            mee_lang_indice_globale += 1;

            frammento.appendChild(span);
            spazio_precedente = /\s$/.test(parte);
        });

        if (nodo.parentNode) {
            nodo.parentNode.replaceChild(frammento, nodo);
        }
    }

    function mee_lang_prepara_testo() {
        if (mee_lang_testo_preparato) {
            return;
        }

        mee_lang_testo_preparato = true;

        const radice = document.querySelector('main, article, [role="main"], .entry-content, #content') || document.body;
        const walker = document.createTreeWalker(radice, NodeFilter.SHOW_TEXT, {
            acceptNode: function (nodo) {
                return mee_lang_accetta_nodo(nodo) ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_REJECT;
            }
        });

        const nodi = [];
        while (walker.nextNode()) {
            nodi.push(walker.currentNode);
        }

        nodi.forEach(mee_lang_avvolgi_frase);
    }

    function mee_lang_scegli_voce(lingua) {
        if (!('speechSynthesis' in window)) {
            return null;
        }

        const voci = Array.isArray(mee_lang_voci) ? mee_lang_voci : [];
        const base = String(lingua).toLowerCase().slice(0, 2);
        const piena = String(lingua).toLowerCase();

        const candidati = voci.filter(function (voce) {
            const linguaVoce = String(voce.lang || '').toLowerCase();
            return linguaVoce === piena || linguaVoce.slice(0, 2) === base;
        });

        if (candidati.length === 0) {
            return null;
        }

        candidati.sort(function (a, b) {
            const aPiena = String(a.lang || '').toLowerCase() === piena ? 1 : 0;
            const bPiena = String(b.lang || '').toLowerCase() === piena ? 1 : 0;

            if (aPiena !== bPiena) {
                return bPiena - aPiena;
            }

            const aLocale = a.localService ? 1 : 0;
            const bLocale = b.localService ? 1 : 0;

            if (aLocale !== bLocale) {
                return bLocale - aLocale;
            }

            return 0;
        });

        return candidati[0];
    }

    function mee_lang_carica_voci() {
        if (!('speechSynthesis' in window)) {
            dee_lang_voci = [];
            mee_lang_voce_corrente = null;
            return;
        }

        try {
            mee_lang_voci = speechSynthesis.getVoices() || [];
        } catch (errore) {
            mee_lang_voci = [];
        }

        mee_lang_voce_corrente = mee_lang_scegli_voce(mee_lang_rileva_lingua());
    }

    function mee_lang_evidenzia_frase(indice) {
        const attive = document.querySelectorAll('.mee-lang-frase.mee-lang-frase-attiva');

        attive.forEach(function (elemento) {
            elemento.classList.remove('mee-lang-frase-attiva');
        });

        if (indice < 0 || indice >= mee_lang_frasi.length) {
            return;
        }

        const selettore = '.mee-lang-frase[data-mee-lang-indice="' + String(indice) + '"]';
        const bersaglio = document.querySelector(selettore);

        if (bersaglio) {
            bersaglio.classList.add('mee-lang-frase-attiva');

            try {
                bersaglio.scrollIntoView({ block: 'center', behavior: 'smooth' });
            } catch (errore) {
                try {
                    bersaglio.scrollIntoView();
                } catch (erroreSecondo) {
                    /* Ignora se lo scorrimento non e supportato. */
                }
            }
        }
    }

    function mee_lang_imposta_stato(testo) {
        if (!mee_lang_ui) {
            return;
        }

        const stato = mee_lang_ui.querySelector('.mee-lang-lettore-stato');
        if (stato) {
            stato.textContent = String(testo);
        }
    }

    function mee_lang_aggiorna_interfaccia() {
        if (!mee_lang_ui) {
            return;
        }

        const progresso = mee_lang_ui.querySelector('.mee-lang-lettore-progresso');
        const corrente = mee_lang_ui.querySelector('.mee-lang-lettore-corrente');

        if (mee_lang_frasi.length === 0) {
            if (progresso) {
                progresso.textContent = 'Nessun testo trovato';
            }
            if (corrente) {
                corrente.textContent = '';
            }
        } else {
            const posizione = Math.min(mee_lang_indice_corrente + 1, mee_lang_frasi.length);

            if (progresso) {
                progresso.textContent = 'Frase ' + posizione + ' di ' + mee_lang_frasi.length;
            }
            if (corrente) {
                corrente.textContent = mee_lang_frasi[mee_lang_indice_corrente] || '';
            }
        }

        if (mee_lang_btn_pausa) {
            mee_lang_btn_pausa.disabled = !mee_lang_in_lettura || mee_lang_in_pausa;
        }
        if (mee_lang_btn_riprendi) {
            mee_lang_btn_riprendi.disabled = !mee_lang_in_lettura || !mee_lang_in_pausa;
        }
        if (mee_lang_btn_stop) {
            mee_lang_btn_stop.disabled = !mee_lang_in_lettura && !mee_lang_in_pausa;
        }
    }

    function mee_lang_parla_frase_corrente() {
        if (!mee_lang_in_lettura || mee_lang_in_pausa) {
            return;
        }

        if (mee_lang_indice_corrente >= mee_lang_frasi.length) {
            mee_lang_stop();
            mee_lang_imposta_stato('Lettura completata');
            return;
        }

        const frase = String(mee_lang_frasi[mee_lang_indice_corrente] || '').trim();

        if (!frase) {
            mee_lang_indice_corrente += 1;
            mee_lang_parla_frase_corrente();
            return;
        }

        if (!('speechSynthesis' in window)) {
            mee_lang_imposta_stato('Sintesi vocale non supportata');
            return;
        }

        mee_lang_evidenzia_frase(mee_lang_indice_corrente);
        mee_lang_aggiorna_interfaccia();

        const enunciato = new SpeechSynthesisUtterance(frase);
        const lingua = mee_lang_rileva_lingua();

        enunciato.lang = (mee_lang_voce_corrente && mee_lang_voce_corrente.lang)
            ? mee_lang_voce_corrente.lang
            : lingua;

        if (mee_lang_voce_corrente) {
            enunciato.voice = mee_lang_voce_corrente;
        }

        enunciato.rate = mee_lang_velocita;
        enunciato.pitch = 1;
        enunciato.volume = 1;

        enunciato.onstart = function () {
            mee_lang_evidenzia_frase(mee_lang_indice_corrente);
        };

        enunciato.onend = function () {
            if (mee_lang_annullamento_interno) {
                mee_lang_annullamento_interno = false;
                return;
            }

            if (!mee_lang_in_lettura || mee_lang_in_pausa) {
                return;
            }

            mee_lang_indice_corrente += 1;
            mee_lang_parla_frase_corrente();
        };

        enunciato.onerror = function () {
            if (mee_lang_annullamento_interno) {
                mee_lang_annullamento_interno = false;
                return;
            }

            if (!mee_lang_in_lettura || mee_lang_in_pausa) {
                return;
            }

            mee_lang_indice_corrente += 1;
            window.setTimeout(mee_lang_parla_frase_corrente, 100);
        };

        try {
            speechSynthesis.speak(enunciato);
        } catch (errore) {
            mee_lang_imposta_stato('Errore durante la lettura');
        }
    }

    function mee_lang_avvia_lettura() {
        if (!('speechSynthesis' in window)) {
            mee_lang_imposta_stato('Sintesi vocale non supportata');
            return;
        }

        if (!mee_lang_testo_preparato) {
            mee_lang_prepara_testo();
        }

        if (!mee_lang_frasi || mee_lang_frasi.length === 0) {
            mee_lang_aggiorna_interfaccia();
            mee_lang_imposta_stato('Nessun testo da leggere');
            return;
        }

        if (mee_lang_in_pausa) {
            mee_lang_riprendi();
            return;
        }

        mee_lang_in_lettura = false;
        mee_lang_in_pausa = false;
        mee_lang_indice_corrente = 0;
        mee_lang_annullamento_interno = false;

        try {
            speechSynthesis.cancel();
        } catch (errore) {
            /* Ignora eventuali errori di annullamento. */
        }

        window.setTimeout(function () {
            mee_lang_in_lettura = true;
            mee_lang_aggiorna_interfaccia();
            mee_lang_parla_frase_corrente();
        }, 50);
    }

    function mee_lang_pausa() {
        if (!mee_lang_in_lettura || mee_lang_in_pausa) {
            return;
        }

        mee_lang_in_pausa = true;

        try {
            if (speechSynthesis.speaking) {
                speechSynthesis.pause();
            }
        } catch (errore) {
            /* Ignora eventuali errori di pausa. */
        }

        mee_lang_aggiorna_interfaccia();
    }

    function mee_lang_riprendi() {
        if (!mee_lang_in_lettura || !mee_lang_in_pausa) {
            return;
        }

        mee_lang_in_pausa = false;

        try {
            if (speechSynthesis.paused) {
                speechSynthesis.resume();
            } else {
                mee_lang_parla_frase_corrente();
            }
        } catch (errore) {
            mee_lang_parla_frase_corrente();
        }

        mee_lang_aggiorna_interfaccia();
    }

    function mee_lang_stop() {
        mee_lang_in_lettura = false;
        mee_lang_in_pausa = false;
        mee_lang_annullamento_interno = false;

        try {
            speechSynthesis.cancel();
        } catch (errore) {
            /* Ignora eventuali errori di stop. */
        }

        mee_lang_indice_corrente = 0;
        mee_lang_evidenzia_frase(-1);
        mee_lang_aggiorna_interfaccia();
        mee_lang_imposta_stato('Lettura fermata');
    }

    function mee_lang_imposta_velocita(valore) {
        const numero = parseFloat(valore);

        if (isNaN(numero) || numero < 0.5 || numero > 3) {
            return;
        }

        mee_lang_velocita = numero;

        if (mee_lang_in_lettura && !mee_lang_in_pausa) {
            mee_lang_annullamento_interno = true;

            try {
                speechSynthesis.cancel();
            } catch (errore) {
                /* Ignora eventuali errori di annullamento. */
            }

            window.setTimeout(function () {
                mee_lang_annullamento_interno = false;

                if (mee_lang_in_lettura && !mee_lang_in_pausa) {
                    mee_lang_parla_frase_corrente();
                }
            }, 150);
        }
    }

    function mee_lang_inserisci_stile() {
        if (document.getElementById('mee-lang-lettore-stile')) {
            return;
        }

        const stile = document.createElement('style');
        stile.id = 'mee-lang-lettore-stile';
        stile.textContent = '' +
            '.mee-lang-frase-attiva{background:#ffeb3b;border-radius:4px;padding:0 2px}' +
            '.mee-lang-lettore-ui{position:fixed;right:16px;bottom:16px;z-index:99999;background:#ffffff;border:1px solid #cccccc;border-radius:12px;padding:12px;box-shadow:0 8px 24px rgba(0,0,0,.18);max-width:380px;font-family:Arial,sans-serif;color:#222222}' +
            '.mee-lang-lettore-titolo{font-size:15px;font-weight:700;margin:0 0 8px 0}' +
            '.mee-lang-lettore-stato{font-size:12px;color:#555555;margin:8px 0 0 0;min-height:16px}' +
            '.mee-lang-lettore-progresso{font-size:13px;margin:0 0 6px 0}' +
            '.mee-lang-lettore-corrente{font-size:13px;line-height:1.4;max-height:60px;overflow:auto;border:1px solid #eeeeee;border-radius:8px;padding:8px;margin:0 0 8px 0;background:#f7f7f7}' +
            '.mee-lang-lettore-controlli{display:flex;flex-wrap:wrap;gap:6px;align-items:center}' +
            '.mee-lang-lettore-controlli button{border:1px solid #bbbbbb;background:#f2f2f2;border-radius:8px;padding:6px 10px;cursor:pointer;font-size:13px}' +
            '.mee-lang-lettore-controlli button:disabled{opacity:.45;cursor:not-allowed}' +
            '.mee-lang-lettore-controlli select{border:1px solid #bbbbbb;border-radius:8px;padding:6px 8px;font-size:13px}';

        if (document.head) {
            document.head.appendChild(stile);
        }
    }

    function mee_lang_crea_interfaccia() {
        const contenitore = document.createElement('div');
        contenitore.className = 'mee-lang-lettore-ui';

        const titolo = document.createElement('div');
        titolo.className = 'mee-lang-lettore-titolo';
        titolo.textContent = 'Lettore pagina';
        contenitore.appendChild(titolo);

        const corrente = document.createElement('div');
        corrente.className = 'mee-lang-lettore-corrente';
        corrente.setAttribute('aria-live', 'polite');
        contenitore.appendChild(corrente);

        const progresso = document.createElement('div');
        progresso.className = 'mee-lang-lettore-progresso';
        contenitore.appendChild(progresso);

        const controlli = document.createElement('div');
        controlli.className = 'mee-lang-lettore-controlli';

        mee_lang_btn_avvia = document.createElement('button');
        mee_lang_btn_avvia.type = 'button';
        mee_lang_btn_avvia.textContent = 'Avvia';
        mee_lang_btn_avvia.addEventListener('click', mee_lang_avvia_lettura);
        controlli.appendChild(mee_lang_btn_avvia);

        mee_lang_btn_pausa = document.createElement('button');
        mee_lang_btn_pausa.type = 'button';
        mee_lang_btn_pausa.textContent = 'Pausa';
        mee_lang_btn_pausa.addEventListener('click', mee_lang_pausa);
        controlli.appendChild(mee_lang_btn_pausa);

        mee_lang_btn_riprendi = document.createElement('button');
        mee_lang_btn_riprendi.type = 'button';
        mee_lang_btn_riprendi.textContent = 'Riprendi';
        mee_lang_btn_riprendi.addEventListener('click', mee_lang_riprendi);
        controlli.appendChild(mee_lang_btn_riprendi);

        mee_lang_btn_stop = document.createElement('button');
        mee_lang_btn_stop.type = 'button';
        mee_lang_btn_stop.textContent = 'Stop';
        mee_lang_btn_stop.addEventListener('click', mee_lang_stop);
        controlli.appendChild(mee_lang_btn_stop);

        const velocita = document.createElement('select');
        velocita.setAttribute('aria-label', 'Velocita di lettura');

        [0.75, 1, 1.25, 1.5, 2].forEach(function (valore) {
            const opzione = document.createElement('option');
            opzione.value = String(valore);
            opzione.textContent = String(valore) + 'x';
            if (valore === 1) {
                opzione.selected = true;
            }
            velocita.appendChild(opzione);
        });

        velocita.addEventListener('change', function () {
            mee_lang_imposta_velocita(velocita.value);
        });

        controlli.appendChild(velocita);
        contenitore.appendChild(controlli);

        const stato = document.createElement('div');
        stato.className = 'mee-lang-lettore-stato';
        contenitore.appendChild(stato);

        if (document.body) {
            document.body.appendChild(contenitore);
        }

        mee_lang_ui = contenitore;
        mee_lang_aggiorna_interfaccia();
    }

    function mee_lang_inizializza() {
        mee_lang_carica_voci();

        if ('speechSynthesis' in window) {
            try {
                speechSynthesis.onvoiceschanged = mee_lang_carica_voci;
            } catch (errore) {
                /* Ignora se l'evento non e supportato. */
            }
        }

        mee_lang_prepara_testo();
        mee_lang_inserisci_stile();
        mee_lang_crea_interfaccia();
    }

    window.mee_lang_avvia_lettura = mee_lang_avvia_lettura;
    window.mee_lang_pausa = mee_lang_pausa;
    window.mee_lang_riprendi = mee_lang_riprendi;
    window.mee_lang_stop = mee_lang_stop;
    window.mee_lang_imposta_velocita = mee_lang_imposta_velocita;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mee_lang_inizializza);
    } else {
        mee_lang_inizializza();
    }
})();
```