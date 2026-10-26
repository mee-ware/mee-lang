/*
 * mee-lang - i bottoni del riquadro di traduzione dentro l'editor.
 *
 * [26/10/2026] Ordine del titolare: «voglio editare la pagina direttamente nell'editor, con le
 * finestre affiancate dentro l'editor, e poter disabilitare le foto se danno fastidio».
 *
 * Questo file fa due cose sole:
 *   1. il bottone che nasconde e rimette le foto, ricordandosi la scelta (localStorage + utente);
 *   2. il bottone che manda la traduzione al salvataggio, senza form annidati (che romperebbero
 *      l'editor): si costruisce un form al volo e lo si invia a admin-post.php.
 */
(function () {
	'use strict';

	var CHIAVE_FOTO = 'meeLangFotoNascoste';

	/* --- 1. le foto si nascondono e si rimettono --- */
	function aggiornaFoto(riquadro, nascoste) {
		var colonna = riquadro.querySelector('[data-mee-lang-foto]');
		var bottone = riquadro.querySelector('[data-mee-lang-foto-bottone]');
		if (colonna) { colonna.style.display = nascoste ? 'none' : ''; }
		if (bottone) {
			bottone.textContent = nascoste ? bottone.getAttribute('data-mostra') : bottone.getAttribute('data-nascondi');
		}
	}

	document.addEventListener('click', function (evento) {
		var bottone = evento.target.closest('[data-mee-lang-foto-bottone]');
		if (!bottone) { return; }
		var riquadro = bottone.closest('[data-mee-lang-metabox]');
		if (!riquadro) { return; }
		var nascoste = !riquadro.querySelector('[data-mee-lang-foto]') ||
			riquadro.querySelector('[data-mee-lang-foto]').style.display === 'none';
		aggiornaFoto(riquadro, !nascoste);
		try { window.localStorage.setItem(CHIAVE_FOTO, nascoste ? '0' : '1'); } catch (e) {}
	});

	/* --- 2. salvataggio senza form annidati --- */
	document.addEventListener('click', function (evento) {
		var bottone = evento.target.closest('[data-mee-lang-salva]');
		if (!bottone) { return; }
		var riquadro = bottone.closest('[data-mee-lang-metabox]');
		if (!riquadro) { return; }
		evento.preventDefault();

		var form = document.createElement('form');
		form.method = 'post';
		form.action = bottone.getAttribute('data-azione');
		form.style.display = 'none';

		function campo(nome, valore) {
			var input = document.createElement('input');
			input.type = 'hidden';
			input.name = nome;
			input.value = valore;
			form.appendChild(input);
		}

		campo('action', 'mee_lang_editor_salva');
		campo('_wpnonce', riquadro.getAttribute('data-nonce'));
		campo('mee_lang_base', riquadro.getAttribute('data-base'));
		campo('mee_lang_da', riquadro.getAttribute('data-da'));
		campo('mee_lang_a', riquadro.getAttribute('data-a'));
		campo('mee_lang_ritorno', 'editor'); /* si resta nell'editor, non si torna alla stanza */

		riquadro.querySelectorAll('textarea[data-mee-lang-blocco]').forEach(function (area) {
			campo('mee_lang_blocco[' + area.getAttribute('data-mee-lang-blocco') + ']', area.value);
		});

		bottone.disabled = true;
		bottone.textContent = bottone.getAttribute('data-in-corso') || bottone.textContent;
		document.body.appendChild(form);
		form.submit();
	});

	/* --- 3. il riquadro si apre da solo ---
	   Nell'editor a blocchi i riquadri sotto il contenuto stanno chiusi in fondo, sotto la voce
	   «Meta Boxes»: chi non sa che c'e' non li trova mai. Qui si apre quella voce da sola. */
	function apriRiquadri() {
		var pulsanti = document.querySelectorAll('.edit-post-meta-boxes-area__toggle, .edit-post-meta-boxes-area .components-panel__body-toggle');
		pulsanti.forEach(function (pulsante) {
			var espanso = pulsante.getAttribute('aria-expanded');
			if (espanso === 'false') {
				pulsante.click();
			}
		});
	}

	/* --- 4. all'accensione: rimetto la scelta delle foto --- */
	document.addEventListener('DOMContentLoaded', function () {
		var scelta = '0';
		try { scelta = window.localStorage.getItem(CHIAVE_FOTO) || '0'; } catch (e) {}
		document.querySelectorAll('[data-mee-lang-metabox]').forEach(function (riquadro) {
			aggiornaFoto(riquadro, scelta === '1');
		});
		/* l'editor a blocchi costruisce i riquadri dopo: si riprova per un po'. */
		var giri = 0;
		var attesa = window.setInterval(function () {
			giri += 1;
			apriRiquadri();
			if (giri > 12 || document.querySelector('#mee-lang-traduzione')) { window.clearInterval(attesa); }
		}, 700);
	});
}());
