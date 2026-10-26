/*
 * mee-lang - traduzione dentro l'editor, sotto ogni blocco di testo.
 * [27/10/2026] Deve essere INNOCUO: se qualcosa non c'e', non si tocca l'editor.
 */
(function () {
	'use strict';
	/* Non rompere mai l'editor: se manca anche un solo pezzo di WordPress, si esce senza fare nulla. */
	try {
		if (!window.wp || !window.wp.hooks || !window.wp.element) { return; }
		if (!window.wp.hooks.addFilter) { return; }
		var el = window.wp.element.createElement;
		var Fragment = window.wp.element.Fragment;
		var useState = window.wp.element.useState;

		var TIPI_TESTO = ['core/paragraph', 'core/heading', 'core/list', 'core/quote'];
		var dati = window.meeLangInline || {};
		var chiavi = dati.chiavi || [];
		var valori = {};

		function chiavePer(clientId) {
			try {
				if (!window.wp.data || !window.wp.data.select) { return ''; }
				var seleziona = window.wp.data.select('core/block-editor');
				var blocchi = seleziona && seleziona.getBlocks ? seleziona.getBlocks() : [];
				var posizione = 0;
				for (var i = 0; i < blocchi.length; i++) {
					if (blocchi[i].clientId === clientId) { return posizione < chiavi.length ? chiavi[posizione] : ''; }
					if (TIPI_TESTO.indexOf(blocchi[i].name) !== -1) { posizione++; }
				}
			} catch (e) { return ''; }
			return '';
		}

		function CampoTraduzione(props) {
			var coppia = useState(props.valore || '');
			return el('div', { className: 'mee-lang-inline-editor', style: { margin: '6px 0 16px', padding: '10px 12px', background: '#f6f7f8', border: '1px dashed #cbd5e1', borderRadius: '6px' } },
				el('div', { style: { fontSize: '11px', color: '#6b7280', marginBottom: '6px', textTransform: 'uppercase', letterSpacing: '.04em' } }, dati.etichetta || 'Traduzione'),
				el('div', { style: { fontSize: '14px', color: '#374151', whiteSpace: 'pre-wrap', marginBottom: '8px' } }, props.originale),
				el('textarea', {
					value: coppia[0],
					onChange: function (e) { coppia[1](e.target.value); if (props.chiave) { valori[props.chiave] = e.target.value; } },
					rows: Math.max(2, Math.min(8, (props.originale.split('\n').length || 1))),
					placeholder: dati.placeholder || 'Scrivi qui la traduzione',
					style: { width: '100%', fontSize: '14px' }
				})
			);
		}

		function conCampo(BlockEdit) {
			return function (props) {
				var res = el(BlockEdit, props);
				if (TIPI_TESTO.indexOf(props.name) === -1) { return res; }
				var chiave = chiavePer(props.clientId);
				var originale = (chiave && dati.originali && dati.originali[chiave]) || '';
				return el(Fragment, {}, res, el(CampoTraduzione, { chiave: chiave, originale: originale, valore: '' }));
			};
		}
		window.wp.hooks.addFilter('editor.BlockEdit', 'mee-lang/inline-editor', conCampo);

		/* Il salvataggio: un pulsante nella barra laterale, solo se la sidebar esiste. */
		if (window.wp.plugins && window.wp.editPost && window.wp.plugins.registerPlugin) {
			window.wp.plugins.registerPlugin('mee-lang-pannello-traduzione', {
				render: function () {
					var st = useState('');
					function salva() {
						if (!dati.urlSalvataggio) { return; }
						var form = document.createElement('form');
						form.method = 'post'; form.action = dati.urlSalvataggio; form.style.display = 'none';
						function c(n, v) { var i = document.createElement('input'); i.type = 'hidden'; i.name = n; i.value = v; form.appendChild(i); }
						c('action', 'mee_lang_editor_salva');
						c('_wpnonce', dati.nonce || '');
						c('mee_lang_base', dati.base || '');
						c('mee_lang_da', dati.da || '');
						c('mee_lang_a', dati.a || '');
						c('mee_lang_ritorno', 'editor');
						Object.keys(valori).forEach(function (k) { c('mee_lang_blocco[' + k + ']', valori[k] || ''); });
						document.body.appendChild(form);
						form.submit();
					}
					/* La lingua corrente e la tendina per cambiarla: dentro il pannello, sempre visibili. */
					var lingue = dati.lingue || [];
					var corrente = lingue.filter(function (l) { return l.attiva; })[0];
					function cambia(e) {
						var link = e.target.value;
						if (link) { window.location.href = link; }
					}
					return el(window.wp.editPost.PluginDocumentSettingPanel, { name: 'mee-lang-traduzione', title: dati.etichetta || 'Traduzione' },
						el('div', { style: { marginBottom: '12px' } },
							el('p', { style: { margin: '0 0 6px', fontSize: '12px', color: '#6b7280' } }, (corrente ? corrente.bandiera + ' ' : '') + (corrente ? corrente.nome : '')),
							lingue.length > 1 ? el('select', { onChange: cambia, defaultValue: '', style: { width: '100%' } },
								el('option', { value: '' }, corrente ? corrente.bandiera + ' ' + corrente.nome : ''),
								lingue.filter(function (l) { return !l.attiva && l.link; }).map(function (l) {
									return el('option', { value: l.link, key: l.codice }, l.bandiera + ' ' + l.nome);
								})
							) : null
						),
						el('button', { type: 'button', className: 'components-button is-primary', onClick: salva, style: { width: '100%', justifyContent: 'center' } }, dati.bottone || 'Salva la traduzione')
					);
				}
			});
		}
	} catch (e) {
		/* Se il nostro codice fallisce, l'editor deve continuare a funzionare. */
	}
}());
