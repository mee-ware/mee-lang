/*
 * mee-lang - le finestre di traduzione DENTRO l'editor, sotto ogni blocco.
 *
 * [27/10/2026] Ordine del titolare: «quando premi Traduci questa pagina mi deve rimanere lo
 * stesso editor con le finestre: dentro l'editor normale deve creare una finestra sotto
 * l'originale con la lingua tradotta. Le foto devono rimanere uguali».
 *
 * Come: si usa il filtro dell'editor a blocchi `editor.BlockEdit`. Per ogni blocco di TESTO
 * (paragrafo, intestazione, lista) si disegna, sotto il blocco originale, un piccolo riquadro
 * con il testo di partenza in sola lettura e il campo della traduzione. I blocchi di immagine
 * e gli altri NON si toccano: restano esattamente come sono.
 *
 * Il testo di partenza arriva da window.meeLangInline (messo dal PHP): una mappa
 * { blocco: { originale: "..." } } con i blocchi della lingua di partenza, in ordine.
 */
(function () {
	'use strict';
	if (!window.wp || !window.wp.hooks || !window.wp.element) { return; }
	var el = window.wp.element.createElement;
	var stato = window.wp.element.useState;

	var BLOCCATI = ['core/paragraph', 'core/heading', 'core/list', 'core/quote'];

	function isTesto(nome) { return BLOCCATI.indexOf(nome) !== -1; }

	/* Piccolo componente: il campo sotto il blocco. */
	function CampoTraduzione(props) {
		var st = stato(props.valore || '');
		var valore = st[0]; var imposta = st[1];
		var originale = props.originale || '';
		return el('div', {
			className: 'mee-lang-inline-editor',
			style: { margin: '6px 0 18px', padding: '10px 12px', background: '#f6f7f8', border: '1px dashed #cbd5e1', borderRadius: '6px' }
		},
			el('div', { style: { fontSize: '11px', color: '#6b7280', marginBottom: '6px', textTransform: 'uppercase', letterSpacing: '.04em' } }, window.meeLangInline && window.meeLangInline.etichetta || 'Traduzione'),
			el('div', { style: { fontSize: '14px', color: '#374151', whiteSpace: 'pre-wrap', marginBottom: '8px' } }, originale),
			el('textarea', {
				value: valore,
				onChange: function (e) { imposta(e.target.value); },
				rows: Math.max(2, Math.min(8, (originale.split('\n').length || 1))),
				placeholder: window.meeLangInline && window.meeLangInline.placeholder || 'Scrivi qui la traduzione',
				style: { width: '100%', fontSize: '14px' }
			})
		);
	}

	/* Il filtro: avvolge l'editor di ogni blocco. */
	function conCampo(BlockEdit) {
		return function (props) {
			var nome = props.name;
			var clientId = props.clientId;
			var res = el(BlockEdit, props);
			if (!isTesto(nome)) { return res; }
			var blocco = (window.meeLangInline && window.meeLangInline.blocchi) || {};
			var chiave = String((window.meeLangInline && window.meeLangInline.ordine) || {})[clientId] !== undefined
				? String(window.meeLangInline.ordine[clientId]) : clientId;
			var dato = blocco[chiave];
			var originale = (dato && dato.originale) || '';
			return el(window.wp.element.Fragment, {},
				res,
				el(CampoTraduzione, { originale: originale, valore: (dato && dato.tradotto) || '' })
			);
		};
	}

	window.wp.hooks.addFilter('editor.BlockEdit', 'mee-lang/inline-editor', conCampo);
}());
