```javascript
// Verificato: sintassi JavaScript, funzioni procedurali prefixed mee_lang_, estrazione testo e gestione sintesi vocale.
// Da provare: voci disponibili per lingua sul tema reale, navigazione senza ricarica e tempi di lettura su pagine lunghe.

'use strict';

var mee_lang_state = {
    initialized: false,
    supported: false,
    lang: 'it-IT',
    rate: 1,
    voiceName: '',
    speaking: false,
    paused: false,
    stopped: false,
    index: 0,
    sentences: [],
    sentenceCount: 0,
    prepared: false,
    utterance: null
};

function mee_lang_escape_html(value) {
    return String(value == null ? '' : value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function mee_lang_detect_language() {
    var language = 'it-IT';
    if (window.meeLang && typeof window.meeLang.lang === 'string' && window.meeLang.lang.trim() !== '') {
        language = window.meeLang.lang.trim();
    } else if (document.documentElement && document.documentElement.lang) {
        language = document.documentElement.lang.trim();
    }
    return language;
}

function mee_lang_storage_available() {
    try {
        var testKey = 'mee_lang_storage_test';
        window.localStorage.setItem(testKey, '1');
        window.localStorage.removeItem(testKey);
        return true;
    } catch (error) {
        return false;
    }
}

function mee_lang_load_state() {
    if (!mee_lang_storage_available()) return;
    try {
        var raw = window.localStorage.getItem('mee_lang_reader_state');
        if (!raw) return;
        var parsed = JSON.parse(raw);
        if (typeof parsed.rate === 'number' && parsed.rate >= 0.7 && parsed.rate <= 1.5) {
            mee_lang_state.rate = parsed.rate;
        }
        if (typeof parsed.voiceName === 'string') {
            mee_lang_state.voiceName = parsed.voiceName;
        }
    } catch (error) {
        mee_lang_state.rate = 1;
        mee_lang_state.voiceName = '';
    }
}

function mee_lang_save_state() {
    if (!mee_lang_storage_available()) return;
    try {
        window.localStorage.setItem('mee_lang_reader_state', JSON.stringify({
            rate: mee_lang_state.rate,
            voiceName: mee_lang_state.voiceName,
            lang: mee_lang_state.lang
        }));
    } catch (error) {
        // Non blocca la lettura se lo storage non e disponibile.
    }
}

function mee_lang_inject_style() {
    if (document.getElementById('mee-lang-reader-style')) return;
    var style = document.createElement('style');
    style.id = 'mee-lang-reader-style';
    style.textContent =
        '.mee-lang-reader-panel{position:fixed;right:16px;bottom:16px;z-index:2147483647;max-width:340px;background:#ffffff;border:1px solid #d6d6d6;border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,.18);padding:12px;font-family:inherit}' +
        '.mee-lang-reader-panel h2{font-size:1rem;margin:0 0 8px 0}' +
        '.mee-lang-reader-panel button,.mee-lang-reader-panel select{margin:4px 4px 4px 0;padding:6px 10px}' +
        '.mee-lang-reader-status{display:block;min-height:1.3em;font-size:.92rem;line-height:1.3;margin-top:6px}' +
        '.mee-lang-sentence{border-radius:2px;padding:0 1px}' +
        '.mee-lang-is-reading{background:#fff3cd;outline:2px solid #ffca28}' +
        '.mee-lang-reader-fallback{position:fixed;inset:0;z-index:2147483647;background:rgba(0,0,0,.62);display:flex;align-items:center;justify-content:center;padding:20px}' +
        '.mee-lang-reader-fallback-box{background:#ffffff;max-width:760px;max-height:80vh;overflow:auto;padding:20px;border-radius:8px}' +
        '.mee-lang-reader-fallback-box textarea{width:100%;min-height:240px;margin-top:12px}';
    document.head.appendChild(style);
}

function mee_lang_is_hidden(element) {
    if (!element) return true;
    if (element.hasAttribute('hidden')) return true;
    if (element.getAttribute('aria-hidden') === 'true') return true;
    try {
        var style = window.getComputedStyle(element);
        if (style.display === 'none' || style.visibility === 'hidden' || style.opacity === '0') return true;
    } catch (error) {
        // Ignora errori del browser e prova comunque a leggere.
    }
    return false;
}

function mee_lang_candidate_roots() {
    var selectors = ['main', 'article', '[role="main"]', '.entry-content', '.post-content', '.page-content', '#content', '#main', '#primary'];
    var found = [];
    selectors.forEach(function (selector) {
        try {
            document.querySelectorAll(selector).forEach(function (element) {
                if (found.indexOf(element) === -1) found.push(element);
            });
        } catch (error) {
            // Selettore non supportato: lo salta.
        }
    });
    if (found.length === 0) found = [document.body];
    return found.filter(function (element, index) {
        return !found.some(function (other, otherIndex) {
            return otherIndex !== index && other !== element && other.contains(element);
        });
    });
}

function mee_lang_split_sentences(text) {
    var value = String(text == null ? '' : text);
    var pieces = [];
    if (window.Intl && typeof Intl.Segmenter === 'function') {
        try {
            var segmenter = new Intl.Segmenter(mee_lang_state.lang, { granularity: 'sentence' });
            var segments = segmenter.segment(value);
            for (var part of segments) {
                pieces.push(part.segment);
            }
        } catch (error) {
            pieces = [];
        }
    }
    if (pieces.length === 0) {
        var matches = value.match(/[^.!?…]+[.!?…]?/g);
        pieces = matches && matches.length > 0 ? matches : [value];
    }
    return pieces;
}

function mee_lang_wrap_text_node(textNode, registerSentence) {
    var parent = textNode.parentNode;
    if (!parent) return;
    var tagName = String(parent.nodeName || '').toLowerCase();
    var excluded = ['script', 'style', 'noscript', 'template', 'textarea', 'input', 'select', 'button', 'option', 'svg', 'canvas'];
    if (excluded.indexOf(tagName) !== -1) return;
    if (mee_lang_is_hidden(parent)) return;
    if (parent.closest && parent.closest('nav,header,footer,aside,[aria-hidden="true"]')) return;

    var value = textNode.nodeValue;
    if (!value || value.trim() === '') return;

    var segments = mee_lang_split_sentences(value);
    if (!segments || segments.length === 0) segments = [value];

    var fragment = document.createDocumentFragment();
    segments.forEach(function (segment) {
        var spoken = String(segment).trim();
        if (spoken === '') {
            fragment.appendChild(document.createTextNode(segment));
            return;
        }
        var sentence = {
            index: mee_lang_state.sentenceCount,
            text: spoken,
            node: null
        };
        mee_lang_state.sentenceCount += 1;

        var span = document.createElement('span');
        span.className = 'mee-lang-sentence';
        span.setAttribute('data-mee-lang-index', String(sentence.index));
        span.textContent = segment;
        sentence.node = span;
        fragment.appendChild(span);
        registerSentence(sentence);
    });

    parent.replaceChild(fragment, textNode);
}

function mee_lang_prepare_document() {
    if (mee_lang_state.prepared) return;
    mee_lang_state.prepared = true;
    mee_lang_state.sentences = [];
    mee_lang_state.sentenceCount = 0;

    var roots = mee_lang_candidate_roots();
    roots.forEach(function (root) {
        if (!root || mee_lang_is_hidden(root) || root.getAttribute('data-mee-lang-prepared') === 'true') return;
        root.setAttribute('data-mee-lang-prepared', 'true');

        var textNodes = [];
        var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
            acceptNode: function (node) {
                var parentElement = node.parentNode;
                if (!parentElement) return NodeFilter.FILTER_REJECT;
                var currentTag = String(parentElement.nodeName || '').toLowerCase();
                if (['script', 'style', 'noscript', 'textarea', 'input', 'select', 'button', 'option'].indexOf(currentTag) !== -1) {
                    return NodeFilter.FILTER_REJECT;
                }
                if (mee_lang_is_hidden(parentElement)) return NodeFilter.FILTER_REJECT;
                if (!node.nodeValue || node.nodeValue.trim() === '') return NodeFilter.FILTER_SKIP;
                if (parentElement.closest && parentElement.closest('nav,header,footer,aside,[aria-hidden="true"]')) {
                    return NodeFilter.FILTER_REJECT;
                }
                return NodeFilter.FILTER_ACCEPT;
            }
        }, false);

        while (walker.nextNode()) {
            textNodes.push(walker.currentNode);
        }
        textNodes.forEach(function (node) {
            mee_lang_wrap_text_node(node, function (sentence) {
                mee_lang_state.sentences.push(sentence);
            });
        });
    });
}

function mee_lang_all_voices() {
    if (!mee_lang_state.supported) return [];
    try {
        return window.speechSynthesis.getVoices() || [];
    } catch (error) {
        return [];
    }
}

function mee_lang_voices_for_language(language) {
    var base = String(language || '').toLowerCase().replace(/_/g, '-').split('-')[0];
    return mee_lang_all_voices().filter(function (voice) {
        return String(voice.lang || '').toLowerCase().replace(/_/g, '-').split('-')[0] === base;
    });
}

function mee_lang_find_selected_voice() {
    var target = String(mee_lang_state.voiceName || '');
    var voices = mee_lang_all_voices();
    if (target.indexOf('\u0001') !== -1) {
        var parts = target.split('\u0001');
        var exactMatch = voices.filter(function (voice) {
            return voice.name === parts[0] && voice.lang === parts[1];
        })[0];
        if (exactMatch) return exactMatch;
    }

    if (target !== '') {
        var byName = voices.filter(function (voice) {
            return voice.name === target;
        })[0];
        if (byName) {
            mee_lang_state.voiceName = byName.name + '\u0001' + byName.lang;
            mee_lang_save_state();
            return byName;
        }
    }

    var matching = mee_lang_voices_for_language(mee_lang_state.lang);
    if (matching.length > 0) {
        mee_lang_state.voiceName = matching[0].name + '\u0001' + matching[0].lang;
        mee_lang_save_state();
        return matching[0];
    }
    if (voices.length > 0) {
        mee_lang_state.voiceName = voices[0].name + '\u0001' + voices[0].lang;
        mee_lang_save_state();
        return voices[0];
    }
    return null;
}

function mee_lang_highlight_sentence(node) {
    mee_lang_clear_highlight();
    if (!node || !node.classList) return;
    node.classList.add('mee-lang-is-reading');
    try {
        node.scrollIntoView({ block: 'center', behavior: 'smooth' });
    } catch (error) {
        try {
            node.scrollIntoView(true);
        } catch (scrollError) {
            // Alcuni browser non supportano opzioni avanzate.
        }
    }
}

function mee_lang_clear_highlight() {
    try {
        document.querySelectorAll('.mee-lang-is-reading').forEach(function (element) {
            element.classList.remove('mee-lang-is-reading');
        });
    } catch (error) {
        // Non blocca la lettura.
    }
}

function mee_lang_announce(message) {
    var status = document.getElementById('mee-lang-reader-status');
    if (status) status.textContent = String(message == null ? '' : message);
}

function mee_lang_plain_page_text() {
    var roots = mee_lang_candidate_roots();
    return roots.map(function (root) {
        return root && root.textContent ? root.textContent : '';
    }).join('\n').replace(/\s+/g, ' ').trim();
}

function mee_lang_create_fallback_panel() {
    mee_lang_inject_style();
    if (document.getElementById('mee-lang-reader-fallback')) return;

    var overlay = document.createElement('div');
    overlay.id = 'mee-lang-reader-fallback';
    overlay.className = 'mee-lang-reader-fallback';

    var box = document.createElement('div');
    box.className = 'mee-lang-reader-fallback-box';

    var heading = document.createElement('h2');
    heading.textContent = 'Lettura non disponibile';
    box.appendChild(heading);

    var paragraph = document.createElement('p');
    paragraph.textContent = 'Questo browser non supporta la sintesi vocale. Qui sotto trovi il testo della pagina da copiare o leggere.';
    box.appendChild(paragraph);

    var textarea = document.createElement('textarea');
    textarea.readOnly = true;
    textarea.value = mee_lang_plain_page_text();
    box.appendChild(textarea);

    var actions = document.createElement('div');
    var copyButton = document.createElement('button');
    copyButton.type = 'button';
    copyButton.textContent = 'Copia testo';
    copyButton.addEventListener('click', function () {
        try {
            textarea.select();
            document.execCommand('copy');
            mee_lang_announce('Testo copiato.');
        } catch (error) {
            mee_lang_announce('Copia non riuscita.');
        }
    });
    actions.appendChild(copyButton);

    var closeButton = document.createElement('button');
    closeButton.type = 'button';
    closeButton.textContent = 'Chiudi';
    closeButton.addEventListener('click', function () {
        overlay.style.display = 'none';
    });
    actions.appendChild(closeButton);
    box.appendChild(actions);
    overlay.appendChild(box);
    document.body.appendChild(overlay);
}

function mee_lang_show_fallback() {
    mee_lang_create_fallback_panel();
    var overlay = document.getElementById('mee-lang-reader-fallback');
    if (overlay) overlay.style.display = 'flex';
    mee_lang_announce('Sintesi vocale non disponibile in questo browser.');
}

function mee_lang_create_panel() {
    if (document.getElementById('mee-lang-reader-panel')) return;
    mee_lang_inject_style();

    var panel = document.createElement('div');
    panel.id = 'mee-lang-reader-panel';
    panel.className = 'mee-lang-reader-panel';
    panel.setAttribute('role', 'region');
    panel.setAttribute('aria-label', 'Lettore della pagina');

    var heading = document.createElement('h2');
    heading.textContent = 'Ascolta la pagina';
    panel.appendChild(heading);

    var playButton = document.createElement('button');
    playButton.id = 'mee-lang-reader-play';
    playButton.type = 'button';
    playButton.textContent = 'Ascolta';
    panel.appendChild(playButton);

    var pauseButton = document.createElement('button');
    pauseButton.id = 'mee-lang-reader-pause';
    pauseButton.type = 'button';
    pauseButton.textContent = 'Pausa';
    panel.appendChild(pauseButton);

    var stopButton = document.createElement('button');
    stopButton.id = 'mee-lang-reader-stop';
    stopButton.type = 'button';
    stopButton.textContent = 'Stop';
    panel.appendChild(stopButton);

    var rateLabel = document.createElement('label');
    rateLabel.textContent = 'Velocita: ';
    var rateSelect = document.createElement('select');
    rateSelect.id = 'mee-lang-reader-rate';
    for (var step = 7; step <= 15; step += 1) {
        var rateValue = (step / 10).toFixed(1);
        var rateOption = document.createElement('option');
        rateOption.value = rateValue;
        rateOption.textContent = rateValue + 'x';
        if (parseFloat(rateValue) === mee_lang_state.rate) rateOption.selected = true;
        rateSelect.appendChild(rateOption);
    }
    rateLabel.appendChild(rateSelect);
    panel.appendChild(rateLabel);

    var voiceLabel = document.createElement('label');
    voiceLabel.textContent = 'Voce: ';
    var voiceSelect = document.createElement('select');
    voiceSelect.id = 'mee-lang-reader-voice';
    voiceLabel.appendChild(voiceSelect);
    panel.appendChild(voiceLabel);

    var status = document.createElement('span');
    status.id = 'mee-lang-reader-status';
    status.className = 'mee-lang-reader-status';
    status.textContent = mee_lang_state.supported ? 'Pronto.' : 'Sintesi non disponibile.';
    panel.appendChild(status);

    document.body.appendChild(panel);

    playButton.addEventListener('click', function () {
        if (mee_lang_state.paused) {
            mee_lang_resume_reader();
        } else {
            mee_lang_start_reader();
        }
    });
    pauseButton.addEventListener('click', mee_lang_pause_reader);
    stopButton.addEventListener('click', function () {
        mee_lang_stop_reader(false);
    });
    rateSelect.addEventListener('change', function () {
        var parsedRate = parseFloat(rateSelect.value);
        if (!isNaN(parsedRate)) {
            mee_lang_state.rate = Math.min(1.5, Math.max(0.7, parsedRate));
            mee_lang_save_state();
            mee_lang_restart_current_sentence();
        }
    });
    voiceSelect.addEventListener('change', function () {
        mee_lang_state.voiceName = voiceSelect.value;
        mee_lang_save_state();
        mee_lang_restart_current_sentence();
    });
}

function mee_lang_bind_existing_controls() {
    var bindings = [
        { id: 'mee-lang-reader-play', handler: mee_lang_start_reader },
        { id: 'mee-lang-reader-pause', handler: mee_lang_pause_reader },
        { id: 'mee-lang-reader-stop', handler: function () { mee_lang_stop_reader(false); } }
    ];
    bindings.forEach(function (binding) {
        var element = document.getElementById(binding.id);
        if (element && !element.getAttribute('data-mee-lang-bound')) {
            element.addEventListener('click', binding.handler);
            element.setAttribute('data-mee-lang-bound', 'true');
        }
    });

    var existingRate = document.getElementById('mee-lang-reader-rate');
    if (existingRate && !existingRate.getAttribute('data-mee-lang-bound')) {
        existingRate.value = mee_lang_state.rate.toFixed(1);
        existingRate.addEventListener('change', function () {
            var parsedRate = parseFloat(existingRate.value);
            if (!isNaN(parsedRate)) {
                mee_lang_state.rate = Math.min(1.5, Math.max(0.7, parsedRate));
                mee_lang_save_state();
                mee_lang_restart_current_sentence();
            }
        });
        existingRate.setAttribute('data-mee-lang-bound', 'true');
    }

    var existingVoice = document.getElementById('mee-lang-reader-voice');
    if (existingVoice && !existingVoice.getAttribute('data-mee-lang-bound')) {
        existingVoice.addEventListener('change', function () {
            mee_lang_state.voiceName = existingVoice.value;
            mee_lang_save_state();
            mee_lang_restart_current_sentence();
        });
        existingVoice.setAttribute('data-mee-lang-bound', 'true');
    }
}

function mee_lang_populate_voices() {
    var select = document.getElementById('mee-lang-reader-voice');
    if (!select) return;

    var matching = mee_lang_voices_for_language(mee_lang_state.lang);
    var voices = matching.length > 0 ? matching : mee_lang_all_voices();
    var selectedKey = mee_lang_find_selected_voice();
    var selectedValue = selectedKey ? (selectedKey.name + '\u0001' + selectedKey.lang) : (voices.length > 0 ? (voices[0].name + '\u0001' + voices[0].lang) : '');

    while (select.firstChild) select.removeChild(select.firstChild);

    voices.forEach(function (voice) {
        var option = document.createElement('option');
        var value = voice.name + '\u0001' + voice.lang;
        option.value = value;
        option.textContent = voice.name + ' (' + voice.lang + ')';
        if (value === selectedValue || value === mee_lang_state.voiceName) option.selected = true;
        select.appendChild(option);
    });

    if (select.value) mee_lang_state.voiceName = select.value;
    mee_lang_save_state();
}

function mee_lang_restart_current_sentence() {
    if (!mee_lang_state.speaking || mee_lang_state.paused) return;
    var currentIndex = mee_lang_state.index < 0 ? 0 : mee_lang_state.index;
    mee_lang_state.stopped = true;
    try {
        window.speechSynthesis.cancel();
    } catch (error) {
        // Ignora errori di annullamento.
    }
    mee_lang_state.stopped = false;
    mee_lang_state.speaking = true;
    window.setTimeout(function () {
        if (mee_lang_state.speaking && !mee_lang_state.paused && !mee_lang_state.stopped) {
            mee_lang_speak_sentence(currentIndex);
        }
    }, 50);
}

function mee_lang_finish_reader() {
    mee_lang_state.speaking = false;
    mee_lang_state.paused = false;
    mee_lang_state.stopped = false;
    mee_lang_state.index = 0;
    mee_lang_clear_highlight();
    mee_lang_announce('Lettura completata.');
    mee_lang_update_controls();
}

function mee_lang_speak_sentence(index) {
    if (!mee_lang_state.speaking || mee_lang_state.paused || mee_lang_state.stopped) return;
    if (index < 0 || index >= mee_lang_state.sentences.length) {
        mee_lang_finish_reader();
        return;
    }

    mee_lang_state.index = index;
    var item = mee_lang_state.sentences[index];
    mee_lang_highlight_sentence(item.node);

    var utterance = new SpeechSynthesisUtterance(item.text);
    utterance.lang = mee_lang_state.lang;
    utterance.rate = mee_lang_state.rate;
    utterance.pitch = 1;

    var voice = mee_lang_find_selected_voice();
    if (voice) utterance.voice = voice;

    utterance.onend = function () {
        if (mee_lang_state.stopped || mee_lang_state.paused) return;
        mee_lang_speak_sentence(index + 1);
    };
    utterance.onerror = function (event) {
        if (mee_lang_state.stopped || mee_lang_state.paused) return;
        var errorType = event && event.error ? event.error : 'unknown';
        if (errorType !== 'interrupted' && errorType !== 'canceled') {
            mee_lang_speak_sentence(index + 1);
        }
    };

    mee_lang_state.utterance = utterance;
    try {
        window.speechSynthesis.resume();
        window.speechSynthesis.speak(utterance);
    } catch (error) {
        mee_lang_state.speaking = false;
        mee_lang_show_fallback();
    }
    mee_lang_update_controls();
}

function mee_lang_start_reader() {
    if (!mee_lang_state.supported) {
        mee_lang_show_fallback();
        return;
    }
    if (mee_lang_state.speaking && !mee_lang_state.paused) return;
    if (mee_lang_state.paused) {
        mee_lang_resume_reader();
        return;
    }

    mee_lang_state.stopped = false;
    mee_lang_state.paused = false;
    mee_lang_state.speaking = true;
    mee_lang_state.index = 0;

    mee_lang_prepare_document();
    if (mee_lang_state.sentences.length === 0) {
        mee_lang_state.speaking = false;
        mee_lang_announce('Nessun testo leggibile trovato.');
        mee_lang_update_controls();
        return;
    }

    mee_lang_populate_voices();
    mee_lang_create_panel();
    mee_lang_bind_existing_controls();
    mee_lang_clear_highlight();
    try {
        window.speechSynthesis.cancel();
    } catch (error) {
        // Ignora errori di annullamento.
    }
    mee_lang_update_controls();
    mee_lang_announce('Lettura in corso.');
    window.setTimeout(function () {
        if (mee_lang_state.speaking && !mee_lang_state.paused && !mee_lang_state.stopped) {
            mee_lang_speak_sentence(0);
        }
    }, 50);
}

function mee_lang_pause_reader() {
    if (!mee_lang_state.supported || !mee_lang_state.speaking || mee_lang_state.paused) return;
    mee_lang_state.paused = true;
    try {
        window.speechSynthesis.pause();
    } catch (error) {
        // Alcuni browser non supportano la pausa.
    }
    mee_lang_announce('Lettura in pausa.');
    mee_lang_update_controls();
}

function mee_lang_resume_reader() {
    if (!mee_lang_state.supported || !mee_lang_state.speaking || !mee_lang_state.paused) return;
    mee_lang_state.paused = false;
    mee_lang_state.stopped = false;
    try {
        window.speechSynthesis.resume();
    } catch (error) {
        // Ignora errori di ripresa.
    }
    window.setTimeout(function () {
        if (mee_lang_state.speaking && !mee_lang_state.paused && !mee_lang_state.stopped && !window.speechSynthesis.speaking) {
            mee_lang_speak_sentence(mee_lang_state.index);
        }
    }, 150);
    mee_lang_announce('Lettura in corso.');
    mee_lang_update_controls();
}

function mee_lang_stop_reader(silent) {
    var wasActive = mee_lang_state.speaking || mee_lang_state.paused;
    mee_lang_state.stopped = true;
    mee_lang_state.speaking = false;
    mee_lang_state.paused = false;
    mee_lang_state.index = 0;
    try {
        window.speechSynthesis.cancel();
    } catch (error) {
        // Ignora errori di annullamento.
    }
    mee_lang_clear_highlight();
    if (!silent && wasActive) mee_lang_announce('Lettura fermata.');
    mee_lang_update_controls();
}

function mee_lang_update_controls() {
    var play = document.getElementById('mee-lang-reader-play');
    var pause = document.getElementById('mee-lang-reader-pause');
    var stop = document.getElementById('mee-lang-reader-stop');
    var rateSelect = document.getElementById('mee-lang-reader-rate');
    var voiceSelect = document.getElementById('mee-lang-reader-voice');

    if (play) play.disabled = !mee_lang_state.supported || (mee_lang_state.speaking && !mee_lang_state.paused);
    if (pause) pause.disabled = !mee_lang_state.speaking || mee_lang_state.paused;
    if (stop) stop.disabled = !mee_lang_state.speaking && !mee_lang_state.paused;
    if (rateSelect) rateSelect.value = Number(mee_lang_state.rate).toFixed(1);
    if (voiceSelect && mee_lang_state.voiceName && voiceSelect.value !== mee_lang_state.voiceName) {
        var matchingOption = Array.prototype.filter.call(voiceSelect.options, function (option) {
            return option.value === mee_lang_state.voiceName;
        })[0];
        if (matchingOption) voiceSelect.value = mee_lang_state.voiceName;
    }
}

function mee_lang_register_page_events() {
    var stopReading = function () {
        if (mee_lang_state.speaking) mee_lang_stop_reader(true);
    };
    window.addEventListener('pagehide', stopReading);
    window.addEventListener('beforeunload', stopReading);
    window.addEventListener('popstate', stopReading);
    window.addEventListener('hashchange', stopReading);
    document.addEventListener('visibilitychange', function () {
        if (document.hidden && mee_lang_state.speaking) mee_lang_stop_reader(true);
    });
    document.addEventListener('submit', stopReading, true);
    document.addEventListener('click', function (event) {
        var target = event.target && typeof event.target.closest === 'function' ? event.target.closest('a[href]') : null;
        if (target) stopReading();
    }, true);
}

function mee_lang_init_reader() {
    if (mee_lang_state.initialized) return;
    mee_lang_state.initialized = true;
    mee_lang_state.supported = !!(window.speechSynthesis && window.SpeechSynthesisUtterance);
    mee_lang_state.lang = mee_lang_detect_language();
    mee_lang_load_state();
    mee_lang_inject_style();

    if (!mee_lang_state.supported) {
        mee_lang_create_panel();
        mee_lang_show_fallback();
        return;
    }

    mee_lang_create_panel();
    mee_lang_bind_existing_controls();
    mee_lang_populate_voices();
    mee_lang_update_controls();
    mee_lang_register_page_events();

    if (window.speechSynthesis && typeof window.speechSynthesis.onvoiceschanged !== 'undefined') {
        var previousHandler = window.speechSynthesis.onvoiceschanged;
        window.speechSynthesis.onvoiceschanged = function (event) {
            if (typeof previousHandler === 'function') previousHandler.call(window.speechSynthesis, event);
            mee_lang_populate_voices();
        };
    }
    window.setTimeout(mee_lang_populate_voices, 250);
}

window.mee_lang_start_reader = mee_lang_start_reader;
window.mee_lang_pause_reader = mee_lang_pause_reader;
window.mee_lang_resume_reader = mee_lang_resume_reader;
window.mee_lang_stop_reader = mee_lang_stop_reader;
window.mee_lang_init_reader = mee_lang_init_reader;

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mee_lang_init_reader, { once: true });
} else {
    mee_lang_init_reader();
}
```