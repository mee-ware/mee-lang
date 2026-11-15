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
		/* Il pulsante non ha una classe fidata: cambia a ogni versione di WordPress.
		   Verificato sul vero editor: e' un <button> con scritto «Meta Boxes» e aria-expanded=false,
		   senza classi. Quindi lo si trova dal testo. */
		var pulsanti = document.querySelectorAll('.edit-post-meta-boxes-area__toggle, .components-panel__body-toggle, button');
		pulsanti.forEach(function (pulsante) {
			var testo = (pulsante.textContent || '').trim();
			var nostro = /meta box/i.test(testo);
			if (!nostro) { return; }
			if (pulsante.getAttribute('aria-expanded') === 'false') {
				pulsante.click();
			}
		});
	}

	/* --- 3b. il bottone «Traduci questa pagina» porta al riquadro, senza uscire dall'editor --- */
	document.addEventListener('click', function (evento) {
		var bottone = evento.target.closest('[data-mee-lang-vai-al-riquadro]');
		if (!bottone) { return; }
		evento.preventDefault();
		apriRiquadri();
		/* L'apertura dei riquadri e' un cambio di stato di React: lo scorrimento va fatto
		   DOPO che il contenuto e' stato ridisegnato, se no si scorre verso un riquadro ancora
		   nascosto (verificato: il riquadro esisteva ma non era in schermo). */
		var tentativi = 0;
		function vai() {
			tentativi += 1;
			apriRiquadri();
			var riquadro = document.querySelector('#mee-lang-traduzione');
			if (!riquadro) {
				if (tentativi < 10) { window.setTimeout(vai, 400); }
				return;
			}
			var dove = riquadro.getBoundingClientRect();
			if (dove.width === 0 && tentativi < 10) { window.setTimeout(vai, 400); return; }
			riquadro.scrollIntoView({ behavior: 'smooth', block: 'start' });
			var primo = riquadro.querySelector('textarea[data-mee-lang-blocco]');
			if (primo) { window.setTimeout(function () { primo.focus(); }, 600); }
		}
		vai();
	});

	/* --- 3c. la tendina delle lingue: si sceglie e si va su quella copia --- */
	document.addEventListener('change', function (evento) {
		var tendina = evento.target.closest('[data-mee-lang-cambia-lingua]');
		if (!tendina) { return; }
		var dove = tendina.value;
		if (dove) { window.location.href = dove; }
	});

	/* --- 4. all'accensione: rimetto SOLO la scelta delle foto ---
	   [26/10/2026] QUI NON SI APRE PIU' IL RIQUADRO DA SOLO.
	   Causa trovata con Playwright: questo giro clicca da solo il pulsante "Meta Boxes" a ogni
	   apertura di una pagina, anche senza che il titolare clicchi "Traduci questa pagina". Il
	   riquadro di traduzione con i blocchi della pagina di Breed e' molto lungo e, dentro il
	   contenitore con disposizione in colonna dell'editor, lascia alla tela un'altezza quasi
	   nulla: le foto della pagina sparivano dalla vista. L'apertura del riquadro resta SOLO
	   sul clic del bottone (punto 3b), che ha gia' il suo riprova in vai(). */
	document.addEventListener('DOMContentLoaded', function () {
		var scelta = '0';
		try { scelta = window.localStorage.getItem(CHIAVE_FOTO) || '0'; } catch (e) {}
		document.querySelectorAll('[data-mee-lang-metabox]').forEach(function (riquadro) {
			aggiornaFoto(riquadro, scelta === '1');
		});
	});

	/* [9/11/2026] Ordine del titolare: la traduzione si deve vedere aperta, non
	   dietro la linguetta «Meta Boxes». Se l'area dei riquadri e' chiusa, si apre. */
	function apriRiquadri() {
		var area = document.querySelector('.edit-post-layout__metaboxes');
		if (!area || getComputedStyle(area).display !== 'none') { return; }
		var bottone = document.querySelector('.edit-post-meta-boxes-area__toggle, button[aria-label*="Meta Box"], button[aria-label*="Meta box"]');
		if (bottone) { bottone.click(); return; }
		var liner = document.querySelector('.edit-post-meta-boxes-main__liner');
		if (liner) { liner.style.display = 'block'; }
	}
	[300, 1200, 2500, 5000].forEach(function (ms) { setTimeout(apriRiquadri, ms); });

	/* [14/11/2026] WordPress 7.1: l'area sopra non esiste piu', il pannello e' un bottone «Meta Boxes» chiuso.
	   Su Breed le pagine senza blocchi di testo non hanno riquadri nella tela: le finestre erano introvabili.
	   Si apre da solo SOLO se nella tela non ci sono i riquadri (decisione 26/10) e ci sono campi da tradurre. */
	[1500, 3000, 5000, 8000, 12000].forEach(function (ms) { setTimeout(function () {
		var tela = document.querySelector('iframe[name="editor-canvas"]');
		var doc = (tela && tela.contentDocument) || document;
		if (!document.querySelector('#mee-lang-traduzione textarea')) { return; }
		var pannello = function (aperto) { return Array.prototype.find.call(document.querySelectorAll('button[aria-expanded="' + aperto + '"]'), function (b) { return /meta box/i.test(b.textContent || ''); }); };
		if (doc.querySelector('.mee-lang-inline-editor')) {
			/* [15/11/2026] «Le finestre non stanno nell'editor, e' tutto nel meta box»: se le finestre sono nella tela il pannello in fondo le ripete e le copre (WordPress lo ricorda aperto). Si chiude una volta; i campi restano nella pagina e le finestre li specchiano. */
			if (!window.meeLangPannelloChiuso && pannello('true')) { window.meeLangPannelloChiuso = true; pannello('true').click(); }
			return;
		}
		/* Senza finestre nella tela (dopo 8 secondi) il pannello si apre: e' l'unico posto dei campi. */
		if (ms >= 8000 && pannello('false')) { pannello('false').click(); }
	}, ms); });

}());
