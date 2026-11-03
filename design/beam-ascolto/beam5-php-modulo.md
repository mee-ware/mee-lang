```php
<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('mee_lang_ascolto_sanitize_lingua')) {
    function mee_lang_ascolto_sanitize_lingua($lingua)
    {
        $lingua = is_string($lingua) ? trim($lingua) : '';
        return $lingua !== '' ? sanitize_text_field($lingua) : 'it-IT';
    }
}

if (!function_exists('mee_lang_ascolto_lingua_corrente')) {
    function mee_lang_ascolto_lingua_corrente()
    {
        if (function_exists('mee_lang_get_current_language')) {
            return mee_lang_ascolto_sanitize_lingua(mee_lang_get_current_language());
        }
        if (isset($_GET['lang'])) {
            return mee_lang_ascolto_sanitize_lingua(wp_unslash($_GET['lang']));
        }
        $locale = get_locale();
        if (!is_string($locale) || $locale === '') {
            $locale = 'it_IT';
        }
        return mee_lang_ascolto_sanitize_lingua(str_replace('_', '-', $locale));
    }
}

if (!function_exists('mee_lang_ascolto_get_groq_key')) {
    function mee_lang_ascolto_get_groq_key()
    {
        $key = apply_filters('mee_lang_ascolto_groq_key', '');
        if (is_string($key) && trim($key) !== '') {
            return trim($key);
        }

        $direct_options = array(
            'mee_lang_groq_api_key',
            'mee_lang_ascolto_groq_api_key',
            'mee_lang_groq_key',
        );
        foreach ($direct_options as $option_name) {
            $value = get_option($option_name);
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        $nested_options = array('mee_lang', 'mee_lang_options', 'mee_lang_settings', 'mee-language');
        $nested_keys = array('groq_api_key', 'groq_key', 'api_key_groq', 'ascolto_groq_api_key');
        foreach ($nested_options as $option_name) {
            $value = get_option($option_name);
            if (is_array($value)) {
                foreach ($nested_keys as $nested_key) {
                    if (isset($value[$nested_key]) && is_string($value[$nested_key]) && trim($value[$nested_key]) !== '') {
                        return trim($value[$nested_key]);
                    }
                }
            }
        }

        return '';
    }
}

if (!function_exists('mee_lang_ascolto_groq_attivo')) {
    function mee_lang_ascolto_groq_attivo()
    {
        $attivo = apply_filters('mee_lang_ascolto_groq_attivo', null);
        if ($attivo !== null) {
            return (bool) $attivo;
        }
        return mee_lang_ascolto_get_groq_key() !== '';
    }
}

if (!function_exists('mee_lang_ascolto_aggiungi_pulsante')) {
    function mee_lang_ascolto_aggiungi_pulsante($content)
    {
        if (is_admin() || is_feed() || !is_string($content) || trim($content) === '') {
            return $content;
        }

        $lingua = esc_attr(mee_lang_ascolto_lingua_corrente());
        $groq = mee_lang_ascolto_groq_attivo() ? '1' : '0';
        $ajax_url = esc_url(admin_url('admin-ajax.php'));
        $nonce = esc_attr(wp_create_nonce('mee_lang_ascolto_tts'));

        $pulsante = ''
            . '<div class="mee-lang-ascolto" data-mee-lang-ascolto="1" data-lingua="' . $lingua . '" data-groq="' . $groq . '" data-ajax-url="' . $ajax_url . '" data-nonce="' . $nonce . '">'
            . '<button type="button" class="mee-lang-ascolto__pulsante" aria-label="Ascolta questa pagina" aria-pressed="false">Ascolta questa pagina</button>'
            . '<div class="mee-lang-ascolto__stato" role="status" aria-live="polite"></div>'
            . '</div>';

        return '<div class="mee-lang-ascolto__contenuto" data-mee-lang-ascolto-contenuto="1">' . $content . '</div>' . $pulsante;
    }
}

if (!function_exists('mee_lang_ascolto_enqueue')) {
    function mee_lang_ascolto_enqueue()
    {
        if (is_admin()) {
            return;
        }

        $handle = 'mee-lang-ascolto';

        wp_register_script($handle, false, array(), '1.0.0', true);
        wp_enqueue_script($handle);

        $dati = array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('mee_lang_ascolto_tts'),
            'lingua'  => mee_lang_ascolto_lingua_corrente(),
            'groq'    => mee_lang_ascolto_groq_attivo() ? 1 : 0,
        );
        wp_localize_script($handle, 'meeLangAscoltoDati', $dati);

        $css = <<<'CSS'
.mee-lang-ascolto{margin:1rem 0;padding:.85rem;border:1px solid #d9d9d9;border-radius:.5rem;background:#fafafa}
.mee-lang-ascolto__pulsante{display:inline-flex;align-items:center;gap:.4rem;padding:.5rem .85rem;border:1px solid #2271b1;border-radius:.35rem;background:#2271b1;color:#fff;font:inherit;cursor:pointer}
.mee-lang-ascolto__pulsante:hover{background:#135e96}
.mee-lang-ascolto__stato{margin-top:.55rem;min-height:1.2em;font-size:.92rem;color:#333}
.mee-lang-ascolto__controlli{margin-top:.55rem;display:flex;gap:.5rem;flex-wrap:wrap;align-items:center}
.mee-lang-ascolto__controlli button,.mee-lang-ascolto__controlli select{padding:.35rem .55rem;border:1px solid #c3c4c7;border-radius:.3rem;background:#fff;font:inherit;cursor:pointer}
.mee-lang-ascolto__frase--attiva{background:#fff3a0;border-radius:.2rem;box-shadow:0 0 0 .15rem #fff3a0}
CSS;
        wp_register_style($handle, false, array(), '1.0.0');
        wp_enqueue_style($handle);
        wp_add_inline_style($handle, $css);

        $js = <<<'JS'
(function () {
    'use strict';

    var DATI = (typeof window.meeLangAscoltoDati !== 'undefined' && window.meeLangAscoltoDati) ? window.meeLangAscoltoDati : {};
    var VOICES_READY = false;

    function pronto(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
        } else {
            fn();
        }
    }

    function trovaContenuto(box) {
        var contenuto = box.previousElementSibling;
        if (contenuto && contenuto.getAttribute('data-mee-lang-ascolto-contenuto') === '1') {
            return contenuto;
        }
        return document.querySelector('[data-mee-lang-ascolto-contenuto="1"]');
    }

    function elaboraFrasi(radice) {
        if (!radice || radice.getAttribute('data-mee-lang-elaborato') === '1') {
            var esistenti = radice.querySelectorAll('.mee-lang-ascolto__frase');
            var frasi = [];
            var visti = {};
            esistenti.forEach(function (nodo) {
                var idx = nodo.getAttribute('data-idx');
                if (idx === null || visti[idx]) {
                    return;
                }
                visti[idx] = true;
                frasi.push({ idx: parseInt(idx, 10), testo: nodo.textContent.trim() });
            });
            return frasi;
        }

        radice.setAttribute('data-mee-lang-elaborato', '1');

        var walker = document.createTreeWalker(radice, NodeFilter.SHOW_TEXT, function (nodo) {
            if (!nodo || !nodo.nodeValue || nodo.nodeValue.trim() === '') {
                return NodeFilter.FILTER_REJECT;
            }
            var genitore = nodo.parentNode;
            if (!genitore) {
                return NodeFilter.FILTER_REJECT;
            }
            var tag = (genitore.nodeName || '').toLowerCase();
            if (tag === 'script' || tag === 'style' || tag === 'noscript' || tag === 'textarea') {
                return NodeFilter.FILTER_REJECT;
            }
            if (genitore.closest && genitore.closest('.mee-lang-ascolto')) {
                return NodeFilter.FILTER_REJECT;
            }
            return NodeFilter.FILTER_ACCEPT;
        });

        var nodi = [];
        while (walker.nextNode()) {
            nodi.push(walker.currentNode);
        }

        var frasi = [];
        var idx = 0;

        nodi.forEach(function (nodo) {
            var testo = nodo.nodeValue;
            var parti = testo.match(/[^.!?…]+[.!?…]+|[^.!?…]+/g);

            if (!parti || parti.length <= 1) {
                var span = document.createElement('span');
                span.className = 'mee-lang-ascolto__frase';
                span.setAttribute('data-idx', String(idx));
                span.textContent = testo;
                nodo.parentNode.replaceChild(span, nodo);
                frasi.push({ idx: idx, testo: testo.trim() });
                idx = idx + 1;
                return;
            }

            var frammento = document.createDocumentFragment();
            parti.forEach(function (parte) {
                var span = document.createElement('span');
                span.className = 'mee-lang-ascolto__frase';
                span.setAttribute('data-idx', String(idx));
                span.textContent = parte;
                frammento.appendChild(span);
                frasi.push({ idx: idx, testo: parte.trim() });
                idx = idx + 1;
            });
            nodo.parentNode.replaceChild(frammento, nodo);
        });

        return frasi;
    }

    function initLetture() {
        var contenitori = document.querySelectorAll('.mee-lang-ascolto[data-mee-lang-ascolto="1"]');
        contenitori.forEach(function (box) {
            if (box.getAttribute('data-mee-lang-pronto') === '1') {
                return;
            }
            box.setAttribute('data-mee-lang-pronto', '1');

            var pulsante = box.querySelector('button');
            var stato = box.querySelector('.mee-lang-ascolto__stato');
            var contenuto = trovaContenuto(box);
            var lingua = box.getAttribute('data-lingua') || (DATI.lingua || 'it-IT');
            var groq = box.getAttribute('data-groq') === '1' && DATI.groq === 1;
            var frasi = elaboraFrasi(contenuto);

            if (!frasi || frasi.length === 0 || !pulsante || !stato || !contenuto) {
                if (pulsante) {
                    pulsante.disabled = true;
                    pulsante.setAttribute('aria-disabled', 'true');
                }
                if (stato) {
                    stato.textContent = 'Nessun testo da leggere.';
                }
                return;
            }

            var controlli = document.createElement('div');
            controlli.className = 'mee-lang-ascolto__controlli';
            controlli.hidden = true;

            var btnPausa = document.createElement('button');
            btnPausa.type = 'button';
            btnPausa.textContent = 'Pausa';
            btnPausa.setAttribute('aria-label', 'Metti in pausa la lettura');

            var btnRiprendi = document.createElement('button');
            btnRiprendi.type = 'button';
            btnRiprendi.textContent = 'Riprendi';
            btnRiprendi.setAttribute('aria-label', 'Riprendi la lettura');

            var btnFerma = document.createElement('button');
            btnFerma.type = 'button';
            btnFerma.textContent = 'Ferma';
            btnFerma.setAttribute('aria-label', 'Ferma la lettura');

            var labelVelocita = document.createElement('label');
            labelVelocita.textContent = 'Velocita ';

            var selectVelocita = document.createElement('select');
            selectVelocita.setAttribute('aria-label', 'Velocita di lettura');
            [0.75, 1, 1.25, 1.5].forEach(function (valore) {
                var opzione = document.createElement('option');
                opzione.value = String(valore);
                opzione.textContent = valore + 'x';
                selectVelocita.appendChild(opzione);
            });
            selectVelocita.value = '1';
            labelVelocita.appendChild(selectVelocita);

            controlli.appendChild(btnPausa);
            controlli.appendChild(btnRiprendi);
            controlli.appendChild(btnFerma);
            controlli.appendChild(labelVelocita);
            box.appendChild(controlli);

            var indice = 0;
            var inEsecuzione = false;
            var inPausa = false;
            var velocita = 1;
            var utteranceCorrente = null;
            var audioCorrente = null;

            function sintesiDisponibile() {
                return typeof window.speechSynthesis !== 'undefined' && window.speechSynthesis !== null;
            }

            function vocePerLingua() {
                if (!sintesiDisponibile()) {
                    return null;
                }
                var voci = window.speechSynthesis.getVoices();
                var prefisso = String(lingua).toLowerCase().split('-')[0];
                for (var i = 0; i < voci.length; i = i + 1) {
                    var lang = (voci[i].lang || '').toLowerCase();
                    if (lang.indexOf(prefisso) === 0) {
                        return voci[i];
                    }
                }
                return voci.length ? voci[0] : null;
            }

            function evidenzia(i) {
                var spans = contenuto.querySelectorAll('.mee-lang-ascolto__frase');
                spans.forEach(function (nodo) {
                    nodo.classList.remove('mee-lang-ascolto__frase--attiva');
                });
                contenuto.querySelectorAll('.mee-lang-ascolto__frase[data-idx="' + i + '"]').forEach(function (nodo) {
                    nodo.classList.add('mee-lang-ascolto__frase--attiva');
                    try {
                        nodo.scrollIntoView({ block: 'nearest', inline: 'nearest' });
                    } catch (errore) {
                        // Ignora gli errori di scroll su browser datati.
                    }
                });
            }

            function rimuoviEvidenza() {
                contenuto.querySelectorAll('.mee-lang-ascolto__frase').forEach(function (nodo) {
                    nodo.classList.remove('mee-lang-ascolto__frase--attiva');
                });
            }

            function aggiornaPulsantePrincipale() {
                if (inEsecuzione) {
                    pulsante.textContent = 'Ferma';
                    pulsante.setAttribute('aria-label', 'Ferma la lettura di questa pagina');
                    pulsante.setAttribute('aria-pressed', 'true');
                } else {
                    pulsante.textContent = 'Ascolta questa pagina';
                    pulsante.setAttribute('aria-label', 'Ascolta questa pagina');
                    pulsante.setAttribute('aria-pressed', 'false');
                }
            }

            function ferma() {
                inEsecuzione = false;
                inPausa = false;
                if (sintesiDisponibile()) {
                    window.speechSynthesis.cancel();
                }
                if (audioCorrente) {
                    audioCorrente.pause();
                    audioCorrente.src = '';
                    audioCorrente = null;
                }
                utteranceCorrente = null;
                stato.textContent = '';
                controlli.hidden = true;
                rimuoviEvidenza();
                indice = 0;
                aggiornaPulsantePrincipale();
            }

            function leggiFraseWebSpeech(i) {
                if (!inEsecuzione || inPausa) {
                    return;
                }
                if (i >= frasi.length) {
                    stato.textContent = 'Lettura completata.';
                    ferma();
                    return;
                }
                indice = i;
                evidenzia(i);
                stato.textContent = 'Lettura in corso: frase ' + (i + 1) + ' di ' + frasi.length + '.';

                var utterance = new SpeechSynthesisUtterance(frasi[i].testo);
                utterance.lang = lingua;
                utterance.rate = velocita;
                var voce = vocePerLingua();
                if (voce) {
                    utterance.voice = voce;
                }
                utterance.onend = function () {
                    if (inEsecuzione && !inPausa) {
                        leggiFraseWebSpeech(i + 1);
                    }
                };
                utterance.onerror = function () {
                    if (inEsecuzione && !inPausa) {
                        leggiFraseWebSpeech(i + 1);
                    }
                };
                utteranceCorrente = utterance;
                window.speechSynthesis.speak(utterance);
            }

            function leggiFraseGroq(i) {
                if (!inEsecuzione || inPausa) {
                    return;
                }
                if (i >= frasi.length) {
                    stato.textContent = 'Lettura completata.';
                    ferma();
                    return;
                }
                indice = i;
                evidenzia(i);
                stato.textContent = 'Caricamento voce: frase ' + (i + 1) + ' di ' + frasi.length + '.';

                var formData = new FormData();
                formData.append('action', 'mee_lang_ascolto_tts');
                formData.append('nonce', DATI.nonce || box.getAttribute('data-nonce') || '');
                formData.append('text', frasi[i].testo);
                formData.append('lang', lingua);

                var ajaxUrl = DATI.ajaxUrl || box.getAttribute('data-ajax-url') || '';

                fetch(ajaxUrl, {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                }).then(function (risposta) {
                    if (!risposta.ok) {
                        throw new Error('Risposta non valida');
                    }
                    return risposta.blob();
                }).then(function (blob) {
                    if (!inEsecuzione || inPausa) {
                        return;
                    }
                    var url = URL.createObjectURL(blob);
                    var audio = new Audio(url);
                    audio.playbackRate = velocita;
                    audio.onended = function () {
                        URL.revokeObjectURL(url);
                        audioCorrente = null;
                        if (inEsecuzione && !inPausa) {
                            leggiFraseGroq(i + 1);
                        }
                    };
                    audio.onerror = function () {
                        URL.revokeObjectURL(url);
                        audioCorrente = null;
                        if (inEsecuzione && !inPausa) {
                            leggiFraseGroq(i + 1);
                        }
                    };
                    audioCorrente = audio;
                    stato.textContent = 'Lettura in corso: frase ' + (i + 1) + ' di ' + frasi.length + '.';
                    audio.play().catch(function () {
                        URL.revokeObjectURL(url);
                        audioCorrente = null;
                        if (inEsecuzione && !inPausa) {
                            leggiFraseGroq(i + 1);
                        }
                    });
                }).catch(function () {
                    stato.textContent = 'Voce Groq non disponibile, uso la voce del browser.';
                    leggiFraseWebSpeech(i);
                });
            }

            function avvia() {
                if (inEsecuzione) {
                    ferma();
                    return;
                }
                if (!frasi || frasi.length === 0) {
                    stato.textContent = 'Nessun testo da leggere.';
                    return;
                }
                inEsecuzione = true;
                inPausa = false;
                indice = 0;
                controlli.hidden = false;
                aggiornaPulsantePrincipale();
                if (groq) {
                    leggiFraseGroq(0);
                } else {
                    leggiFraseWebSpeech(0);
                }
            }

            function pausa() {
                if (!inEsecuzione || inPausa) {
                    return;
                }
                inPausa = true;
                if (groq && audioCorrente) {
                    audioCorrente.pause();
                } else if (sintesiDisponibile()) {
                    window.speechSynthesis.pause();
                }
                stato.textContent = 'In pausa.';
            }

            function riprendi() {
                if (!inEsecuzione || !inPausa) {
                    return;
                }
                inPausa = false;
                if (groq && audioCorrente) {
                    audioCorrente.play().catch(function () {
                        // Ignora gli errori di riproduzione.
                    });
                } else if (sintesiDisponibile()) {
                    window.speechSynthesis.resume();
                }
                stato.textContent = 'Lettura in corso.';
            }

            function setVelocita(valore) {
                velocita = isNaN(valore) ? 1 : valore;
                if (groq && audioCorrente) {
                    audioCorrente.playbackRate = velocita;
                }
            }

            pulsante.addEventListener('click', avvia);
            btnPausa.addEventListener('click', pausa);
            btnRiprendi.addEventListener('click', riprendi);
            btnFerma.addEventListener('click', ferma);
            selectVelocita.addEventListener('change', function () {
                setVelocita(parseFloat(selectVelocita.value));
            });

            box._meeAscolto = {
                avvia: avvia,
                pausa: pausa,
                riprendi: riprendi,
                ferma: ferma,
                setVelocita: setVelocita
            };

            if (sintesiDisponibile() && !VOICES_READY) {
                VOICES_READY = true;
                window.speechSynthesis.onvoiceschanged = function () {
                    // Forza il ricaricamento delle voci disponibili.
                };
            }
        });
    }

    pronto(function () {
        initLetture();

        window.addEventListener('beforeunload', function () {
            document.querySelectorAll('.mee-lang-ascolto[data-mee-lang-pronto="1"]').forEach(function (box) {
                if (box._meeAscolto) {
                    box._meeAscolto.ferma();
                }
            });
        });

        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                document.querySelectorAll('.mee-lang-ascolto[data-mee-lang-pronto="1"]').forEach(function (box) {
                    if (box._meeAscolto) {
                        box._meeAscolto.pausa();
                    }
                });
            }
        });

        document.addEventListener('click', function (evento) {
            var link = evento.target && evento.target.closest ? evento.target.closest('a') : null;
            if (link && /[?&]lang=/.test(link.href || '')) {
                document.querySelectorAll('.mee-lang-ascolto[data-mee-lang-pronto="1"]').forEach(function (box) {
                    if (box._meeAscolto) {
                        box._meeAscolto.ferma();
                    }
                });
            }
        });
    });
})();
JS;

        wp_add_inline_script($handle, $js, 'after');
    }
}

if (!function_exists('mee_lang_ascolto_ajax_tts')) {
    function mee_lang_ascolto_ajax_tts()
    {
        check_ajax_referer('mee_lang_ascolto_tts', 'nonce');

        $testo = isset($_POST['text']) ? sanitize_textarea_field(wp_unslash($_POST['text'])) : '';
        $lingua = isset($_POST['lang']) ? sanitize_text_field(wp_unslash($_POST['lang'])) : mee_lang_ascolto_lingua_corrente();

        if ($testo === '') {
            wp_send_json_error(array('message' => 'Testo mancante.'), 400);
        }

        if (!mee_lang_ascolto_groq_attivo()) {
            wp_send_json_error(array('message' => 'Voce Groq non attiva.'), 403);
        }

        $key = mee_lang_ascolto_get_groq_key();
        if ($key === '') {
            wp_send_json_error(array('message' => 'Chiave Groq mancante.'), 403);
        }

        if (function_exists('mb_substr') && function_exists('mb_strlen')) {
            if (mb_strlen($testo) > 900) {
                $testo = mb_substr($testo, 0, 900);
            }
        } elseif (strlen($testo) > 900) {
            $testo = substr($testo, 0, 900);
        }

        $voice = 'Ava-PlayAI';
        $body = array(
            'model'            => 'playai-tts',
            'input'            => $testo,
            'voice'            => $voice,
            'response_format'  => 'mp3',
        );

        $response = wp_remote_post('https://api.groq.com/openai/v1/audio/speech', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $key,
                'Content-Type'  => 'application/json',
            ),
            'body'    => wp_json_encode($body),
            'timeout' => 30,
        ));

        if (is_wp_error($response)) {
            wp_send_json_error(array('message' => $response->get_error_message()), 502);
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        if ($code < 200 || $code >= 300 || $response_body === '') {
            $errore = json_decode($response_body, true);
            $message = 'Errore durante la sintesi vocale.';
            if (is_array($errore) && isset($errore['error']['message']) && is_string($errore['error']['message'])) {
                $message = $errore['error']['message'];
            }
            wp_send_json_error(array('message' => $message), $code > 0 ? $code : 502);
        }

        nocache_headers();
        header('Content-Type: audio/mpeg');
        header('Content-Length: ' . strlen($response_body));
        echo $response_body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        wp_die();
    }
}

add_action('wp_enqueue_scripts', 'mee_lang_ascolto_enqueue', 20);
add_filter('the_content', 'mee_lang_ascolto_aggiungi_pulsante', 20);
add_action('wp_ajax_mee_lang_ascolto_tts', 'mee_lang_ascolto_ajax_tts');
add_action('wp_ajax_nopriv_mee_lang_ascolto_tts', 'mee_lang_ascolto_ajax_tts');
```