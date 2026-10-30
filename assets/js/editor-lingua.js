/* Lingua e collegamento sempre visibili nel pannello Impostazioni dell'editor. */
(function (wp) {
	'use strict';
	if (!wp || !wp.plugins || !wp.editPost || !wp.element || !wp.components || !wp.data) { return; }
	var el = wp.element.createElement;
	var useSelect = wp.data.useSelect;
	var useEffect = wp.element.useEffect;
	var Panel = wp.editPost.PluginDocumentSettingPanel;
	var SelectControl = wp.components.SelectControl;
	var Notice = wp.components.Notice;
	var dati = window.meeLangUsabilita || {};
	var T = dati.testi || {};

	function LinguaPanel() {
		var meta = useSelect(function (select) { return select('core/editor').getEditedPostAttribute('meta') || {}; }, []);
		useEffect(function () {
			if (!dati.mostra) { return; }
			var attesa = window.setTimeout(function () {
				var pannello = document.querySelector('.mee-lang-editor-lingua');
				var toggle = pannello && pannello.querySelector('.components-panel__body-toggle');
				if (toggle && toggle.getAttribute('aria-expanded') === 'false') { toggle.click(); }
				if (pannello) { pannello.scrollIntoView({ block: 'center' }); }
			}, 200);
			return function () { window.clearTimeout(attesa); };
		}, []);
		var linguaCorrente = meta.mee_lang_editor_lingua || dati.linguaCorrente || dati.linguaSito || '';
		var baseCorrente = String(meta.mee_lang_editor_base || '0');
		var scelteLingua = (dati.lingue || []).map(function (lingua) { return { label: lingua.label, value: lingua.value }; });
		var scelteBase = [{ label: T.nessuno || 'Nessun collegamento', value: '0' }].concat((dati.fonti || []).map(function (fonte) { return { label: fonte.label, value: String(fonte.value) }; }));
		var aggiorna = function (chiave, valore) {
			wp.data.dispatch('core/editor').editPost({ meta: Object.assign({}, meta, { [chiave]: valore }) });
		};
		return el(Panel, { name: 'mee-lang-lingua', title: T.pannello || 'Lingua e traduzioni', className: 'mee-lang-editor-lingua' },
			dati.modificabile ? el(SelectControl, { label: T.lingua || 'Lingua di questa pagina', value: linguaCorrente, options: scelteLingua, onChange: function (valore) { aggiorna('mee_lang_editor_lingua', valore); } }) : el('p', null, (T.lingua || 'Lingua di questa pagina') + ': ' + linguaCorrente.toUpperCase()),
			dati.modificabile ? el(SelectControl, { label: T.collega || 'Collega alla pagina originale', value: baseCorrente, options: scelteBase, onChange: function (valore) { aggiorna('mee_lang_editor_base', parseInt(valore, 10) || 0); } }) : null,
			dati.modificabile ? el('p', null, T.spiega || 'La lingua scelta si salva insieme alla pagina. Se la colleghi a un originale, mee-lang aggiorna il gruppo delle traduzioni.') : null
		);
	}

	wp.plugins.registerPlugin('mee-lang-editor-lingua', { render: LinguaPanel });
	// L'editor a blocchi copre la barra della lingua: il tasto «pubblica e passa alla prossima» sta anche nel menu Opzioni.
	var Voce = (wp.editor && wp.editor.PluginMoreMenuItem) || wp.editPost.PluginMoreMenuItem;
	if (dati.avanti && dati.avanti.url && Voce) {
		wp.plugins.registerPlugin('mee-lang-bozze-avanti', { render: function () {
			return el(Voce, { onClick: function () { window.location.href = dati.avanti.url; } }, dati.avanti.testo);
		} });
	}
	if (dati.nuovo && wp.domReady && wp.data.dispatch('core/edit-post').openGeneralSidebar) {
		wp.domReady(function () { wp.data.dispatch('core/edit-post').openGeneralSidebar('edit-post/document'); });
	}
}(window.wp));
