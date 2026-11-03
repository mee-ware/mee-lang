(function () {
    'use strict';

    var mee_lang_inizializzato = false;
    var mee_lang_stato = 'fermo'; // fermo, in_lettura, in_pausa
    var mee_lang_frasi = [];
    var mee_lang_indice = 0;
    var mee_lang_velocita = 1;
    var mee_lang_lingua = 'it';
    var mee_lang_voce = null;
    var mee_lang_enunciato = null;
    var mee_lang_audio = null;
    var mee_lang_abort = null;
    var mee_lang_radice = null;
    var mee_lang_modalita = 'browser';
    var mee_lang_chiave_groq = '';

    function mee_lang_leggi_chiave() {
        if (window.mee_lang_groq_key) return String(window.mee_lang_groq_key).trim();
        var meta = document.querySelector('meta[name="mee-lang-groq-key"]');
        if (meta && meta.content) return String(meta.content).trim();
        var el = document.querySelector('[data-mee-lang-groq-key]');
        if (el && el.dataset.meeLangGroqKey) return String(el.dataset.meeLangGroqKey).trim();
        if (document.documentElement.dataset.meeLangGroqKey) return String(document.documentElement.dataset.meeLangGroqKey).trim();
        return '';
    }

    function mee_lang_normalizza_lingua(val) {
        if (!val) return mee_lang_lingua || 'it';
        return String(val).trim().replace('_', '-');
    }

    function mee_lang_trova_voce(lingua) {
        if (!window.speechSynthesis) return null;
        var voci = window.speechSynthesis.getVoices() || [];
        var cercata = String(lingua || '').toLowerCase();
        var pref = cercata.slice(0, 2);
        var esatte = voci.filter(function (v) { return String(v.lang || '').toLowerCase() === cercata; });
        if (esatte.length) return esatte[0];
        var vicine = voci.filter(function (v) { return String(v.lang || '').toLowerCase().indexOf(pref) === 0; });
        if (vicine.length) return vicine[0];
        return voci.length ? voci[0] : null;
    }

    function mee_lang_raccogli_testi(radice) {
        var nodi = [];
        if (!radice) return nodi;
        var tw = document.createTreeWalker(radice, NodeFilter.SHOW_TEXT, {
            acceptNode: function (n) {
                if (!n || !n.nodeValue || !n.nodeValue.trim()) return NodeFilter.FILTER_REJECT;
                var p = n.parentElement;
                if (!p || !p.tagName) return NodeFilter.FILTER_REJECT;
                var tag = p.tagName.toUpperCase();
                if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'NOSCRIPT') return NodeFilter.FILTER_REJECT;
                if (p.closest && p.closest('.mee-lang-reader')) return NodeFilter.FILTER_REJECT;
                return NodeFilter.FILTER_ACCEPT;
            }
        });
        while (tw.nextNode()) nodi.push(tw.currentNode);
        return nodi;
    }

    function mee_lang_avvolgi_nodo(nodo) {
        if (!nodo || !nodo.parentNode) return;
        var testo = nodo.nodeValue || '';
        if (!testo.trim()) return;
        var parti = testo.match(/[^.!?…]+[.!?…]*/g);
        if (!parti || !parti.length) parti = [testo.trim()];
        var frag = document.createDocumentFragment();
        parti.forEach(function (frase, i) {
            if (i > 0) frag.appendChild(document.createTextNode(' '));
            var span = document.createElement('span');
            span.className = 'mee-lang-frase';
            span.textContent = frase.trim();
            frag.appendChild(span);
        });
        nodo.parentNode.replaceChild(frag, nodo);
    }

    function mee_lang_avvolgi_frasi(radice) {
        if (!radice) return;
        if (radice.querySelector && radice.querySelector('.mee-lang-frase')) return;
        mee_lang_raccogli_testi(radice).forEach(mee_lang_avvolgi_nodo);
    }

    function mee_lang_crea_pulsante(container, classe, testo) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = classe;
        btn.textContent = testo;
        container.appendChild(btn);
        return btn;
    }

    function mee_lang_crea_interfaccia() {
        var container = document.querySelector('[data-mee-lang-reader]') || document.querySelector('.mee-lang-reader');
        if (!container) {
            container = document.createElement('div');
            container.className = 'mee-lang-reader';
            container.setAttribute('data-mee-lang-reader', '');
            document.body.appendChild(container);
        }
        if (!container.querySelector('.mee-lang-ascolta')) mee_lang_crea_pulsante(container, 'mee-lang-ascolta', 'Ascolta');
        if (!container.querySelector('.mee-lang-pausa')) mee_lang_crea_pulsante(container, 'mee-lang-pausa', 'Pausa');
        if (!container.querySelector('.mee-lang-riprendi')) mee_lang_crea_pulsante(container, 'mee-lang-riprendi', 'Riprendi');
        if (!container.querySelector('.mee-lang-ferma')) mee_lang_crea_pulsante(container, 'mee-lang-ferma', 'Ferma');
        if (!container.querySelector('.mee-lang-velocita')) {
            var input = document.createElement('input');
            input.type = 'range';
            input.className = 'mee-lang-velocita';
            input.min = '0.7';
            input.max = '1.5';
            input.step = '0.1';
            input.value = '1';
            container.appendChild(input);
        }

        var btnAscolta = container.querySelector('.mee-lang-ascolta');
        var btnPausa = container.querySelector('.mee-lang-pausa');
        var btnRiprendi = container.querySelector('.mee-lang-riprendi');
        var btnFerma = container.querySelector('.mee-lang-ferma');
        var slider = container.querySelector('.mee-lang-velocita');

        if (btnAscolta) btnAscolta.addEventListener('click', mee_lang_avvia);
        if (btnPausa) btnPausa.addEventListener('click', mee_lang_pausa);
        if (btnRiprendi) btnRiprendi.addEventListener('click', mee_lang_riprendi);
        if (btnFerma) btnFerma.addEventListener('click', mee_lang_ferma);
        if (slider) slider.addEventListener('input', function (e) {
            mee_lang_velocita = parseFloat(e.target.value) || 1;
            if (mee_lang_audio) mee_lang_audio.playbackRate = mee_lang_velocita;
        });
    }

    function mee_lang_rimuovi_evidenza() {
        (mee_lang_frasi || []).forEach(function (el) {
            if (el && el.classList) el.classList.remove('mee-lang-in-lettura');
        });
    }

    function mee_lang_evidenzia(indice) {
        mee_lang_rimuovi_evidenza();
        if (mee_lang_frasi[indice] && mee_lang_frasi[indice].classList) {
            mee_lang_frasi[indice].classList.add('mee-lang-in-lettura');
            try { mee_lang_frasi[indice].scrollIntoView({ block: 'nearest', behavior: 'smooth' }); } catch (e) {}
        }
    }

    function mee_lang_aggiorna_pulsanti() {
        var ascolta = document.querySelector('.mee-lang-ascolta');
        var pausa = document.querySelector('.mee-lang-pausa');
        var riprendi = document.querySelector('.mee-lang-riprendi');
        var ferma = document.querySelector('.mee-lang-ferma');
        var attivo = mee_lang_stato === 'in_lettura';
        var inPausa = mee_lang_stato === 'in_pausa';
        if (ascolta) ascolta.disabled = attivo || inPausa || mee_lang_frasi.length === 0;
        if (pausa) pausa.disabled = !attivo;
        if (riprendi) riprendi.disabled = !inPausa;
        if (ferma) ferma.disabled = mee_lang_stato === 'fermo';
    }

    function mee_lang_ferma() {
        mee_lang_stato = 'fermo';
        mee_lang_indice = 0;
        if (window.speechSynthesis) {
            try { window.speechSynthesis.cancel(); } catch (e) {}
        }
        if (mee_lang_enunciato) mee_lang_enunciato = null;
        if (mee_lang_audio) {
            try { mee_lang_audio.pause(); } catch (e) {}
            try { if (mee_lang_audio.src) URL.revokeObjectURL(mee_lang_audio.src); } catch (e) {}
            mee_lang_audio = null;
        }
        if (mee_lang_abort) {
            try { mee_lang_abort.abort(); } catch (e) {}
            mee_lang_abort = null;
        }
        mee_lang_rimuovi_evidenza();
        mee_lang_aggiorna_pulsanti();
    }

    function mee_lang_parla_browser(indice) {
        if (mee_lang_stato !== 'in_lettura') return;
        if (indice >= mee_lang_frasi.length) {
            mee_lang_ferma();
            return;
        }
        mee_lang_indice = indice;
        mee_lang_evidenzia(indice);
        if (!window.speechSynthesis) {
            mee_lang_ferma();
            return;
        }
        var u = new SpeechSynthesisUtterance(mee_lang_frasi[indice].textContent || '');
        u.lang = mee_lang_lingua;
        if (mee_lang_voce) u.voice = mee_lang_voce;
        u.rate = mee_lang_velocita;
        u.onend = function () {
            if (mee_lang_stato === 'in_lettura') mee_lang_parla_browser(indice + 1);
        };
        u.onerror = function () {
            if (mee_lang_stato === 'in_lettura') mee_lang_parla_browser(indice + 1);
        };
        mee_lang_enunciato = u;
        try { window.speechSynthesis.speak(u); } catch (e) { mee_lang_ferma(); }
    }

    async function mee_lang_parla_groq(indice) {
        if (mee_lang_stato !== 'in_lettura') return;
        if (indice >= mee_lang_frasi.length) {
            mee_lang_ferma();
            return;
        }
        mee_lang_indice = indice;
        mee_lang_evidenzia(indice);
        if (mee_lang_abort) {
            try { mee_lang_abort.abort(); } catch (e) {}
        }
        mee_lang_abort = new AbortController();
        try {
            var risposta = await fetch('https://api.groq.com/openai/v1/audio/speech', {
                method: 'POST',
                headers: {
                    'Authorization': 'Bearer ' + mee_lang_chiave_groq,
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    model: 'playai-tts',
                    input: mee_lang_frasi[indice].textContent || '',
                    voice: 'Aaliyah-PlayAI',
                    response_format: 'mp3'
                }),
                signal: mee_lang_abort.signal
            });
            if (!risposta.ok) throw new Error('groq');
            var blob = await risposta.blob();
            if (mee_lang_stato !== 'in_lettura') return;
            var url = URL.createObjectURL(blob);
            var audio = new Audio(url);
            mee_lang_audio = audio;
            audio.playbackRate = mee_lang_velocita;
            audio.onended = function () {
                try { URL.revokeObjectURL(url); } catch (e) {}
                if (mee_lang_stato === 'in_lettura') mee_lang_parla_groq(indice + 1);
            };
            audio.onerror = function () {
                try { URL.revokeObjectURL(url); } catch (e) {}
                mee_lang_modalita = 'browser';
                mee_lang_voce = mee_lang_trova_voce(mee_lang_lingua);
                mee_lang_parla_browser(indice);
            };
            await audio.play();
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            mee_lang_modalita = 'browser';
            mee_lang_voce = mee_lang_trova_voce(mee_lang_lingua);
            mee_lang_parla_browser(indice);
        }
    }

    function mee_lang_avvia() {
        if (!mee_lang_frasi || !mee_lang_frasi.length) return;
        mee_lang_ferma();
        mee_lang_stato = 'in_lettura';
        mee_lang_indice = 0;
        mee_lang_aggiorna_pulsanti();
        if (mee_lang_modalita === 'groq' && mee_lang_chiave_groq) {
            mee_lang_parla_groq(0);
        } else {
            mee_lang_parla_browser(0);
        }
    }

    function mee_lang_pausa() {
        if (mee_lang_stato !== 'in_lettura') return;
        mee_lang_stato = 'in_pausa';
        if (mee_lang_modalita === 'browser') {
            if (window.speechSynthesis) {
                try { window.speechSynthesis.pause(); } catch (e) {}
            }
        } else if (mee_lang_audio) {
            try { mee_lang_audio.pause(); } catch (e) {}
        }
        mee_lang_aggiorna_pulsanti();
    }

    function mee_lang_riprendi() {
        if (mee_lang_stato !== 'in_pausa') return;
        mee_lang_stato = 'in_lettura';
        if (mee_lang_modalita === 'browser') {
            if (window.speechSynthesis) {
                try { window.speechSynthesis.resume(); } catch (e) {}
            }
        } else if (mee_lang_audio) {
            try {
                mee_lang_audio.playbackRate = mee_lang_velocita;
                mee_lang_audio.play();
            } catch (e) {}
        }
        mee_lang_aggiorna_pulsanti();
    }

    function mee_lang_cambia_lingua(lingua) {
        mee_lang_ferma();
        mee_lang_lingua = mee_lang_normalizza_lingua(lingua);
        mee_lang_voce = mee_lang_trova_voce(mee_lang_lingua);
    }

    function mee_lang_gestisci_visibilita() {
        if (document.hidden) mee_lang_ferma();
    }

    function mee_lang_gestisci_navigazione() {
        mee_lang_ferma();
    }

    function mee_lang_init() {
        if (mee_lang_inizializzato) return;
        mee_lang_inizializzato = true;
        mee_lang_chiave_groq = mee_lang_leggi_chiave();
        mee_lang_modalita = mee_lang_chiave_groq ? 'groq' : 'browser';
        mee_lang_lingua = mee_lang_normalizza_lingua(document.documentElement.lang || navigator.language || 'it');

        mee_lang_radice = document.querySelector('[data-mee-lang-content]') ||
            document.querySelector('main') ||
            document.querySelector('article') ||
            document.querySelector('.entry-content') ||
            document.querySelector('#content') ||
            document.body;

        mee_lang_avvolgi_frasi(mee_lang_radice);
        mee_lang_frasi = Array.prototype.slice.call(document.querySelectorAll('.mee-lang-frase'));

        mee_lang_voce = mee_lang_trova_voce(mee_lang_lingua);
        if (window.speechSynthesis) {
            window.speechSynthesis.onvoiceschanged = function () {
                mee_lang_voce = mee_lang_trova_voce(mee_lang_lingua);
            };
        }

        mee_lang_crea_interfaccia();
        mee_lang_aggiorna_pulsanti();

        document.addEventListener('visibilitychange', mee_lang_gestisci_visibilita);
        window.addEventListener('pagehide', mee_lang_gestisci_navigazione);
        window.addEventListener('beforeunload', mee_lang_gestisci_navigazione);
        window.addEventListener('popstate', mee_lang_gestisci_navigazione);
        window.addEventListener('hashchange', mee_lang_gestisci_navigazione);

        document.addEventListener('click', function (e) {
            var el = e.target && e.target.closest ? e.target.closest('[data-mee-lang-set-lang]') : null;
            if (!el) return;
            var nuova = el.getAttribute('data-mee-lang-set-lang');
            if (nuova && nuova !== mee_lang_lingua) mee_lang_cambia_lingua(nuova);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mee_lang_init);
    } else {
        mee_lang_init();
    }
})();
