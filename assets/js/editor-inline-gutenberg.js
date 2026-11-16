/*
 * mee-lang - traduzione dentro l'editor normale di WordPress.
 * [26/10/2026] Ordine del titolare: «mi deve far vedere l'editor dentro l'editor normale del
 * WordPress, nel post normale. Deve avere il testo originale più sotto un riquadro con la
 * traduzione». Quindi:
 * - sull'ORIGINALE: sotto ogni blocco di testo un riquadro con lo STESSO blocco della pagina
 *   tradotta (grassetti e link compresi), modificabile. Il tasto Salva di WordPress salva anche
 *   le traduzioni toccate, con la REST di WordPress, senza uscire dall'editor.
 * - sulla COPIA: il blocco e' gia' la traduzione; sotto, il riquadro mostra l'originale.
 * L'abbinamento e' BLOCCO a BLOCCO: stesso posto nell'albero dei blocchi, oppure, se l'albero
 * della copia e' diverso, l'ennesimo blocco dello stesso tipo. A pezzi di frase (come prima)
 * le copie fatte con WPML uscivano a frammenti: misurato su Breed, pagina 5621.
 * Deve essere INNOCUO: se qualcosa non c'e', non si tocca l'editor.
 */
(function () {
	'use strict';
	try {
		if (!window.wp || !window.wp.hooks || !window.wp.element || !window.wp.data || !window.wp.blocks) { return; }
		var el = window.wp.element.createElement;
		var Fragment = window.wp.element.Fragment;
		var useState = window.wp.element.useState;
		var useEffect = window.wp.element.useEffect;
		var RichText = window.wp.blockEditor && window.wp.blockEditor.RichText;

		/* Il blocco di testo e il nome del suo attributo con il testo. */
		var ATTRIBUTO = {
			'core/paragraph': 'content', 'core/heading': 'content', 'core/list-item': 'content',
			'core/verse': 'content', 'core/preformatted': 'content', 'core/button': 'text',
			/* [30/10/2026] La didascalia della foto («Control room 8 m2» su Breed): la foto non si tocca. */
			'core/image': 'caption'
		};
		/* Una foto senza didascalia non ha niente da tradurre: niente riquadro vuoto sotto. */
		function daTradurre(nome, attributi) {
			return !!ATTRIBUTO[nome] && (nome !== 'core/image' || html(attributi && attributi.caption) !== '');
		}
		var dati = window.meeLangInline || {};
		var copie = dati.copie || {};
		var lingue = dati.lingue || [];
		var corrente = lingue.filter(function (l) { return l.attiva; })[0] || null;
		var altre = lingue.filter(function (l) { return !l.attiva && copie[l.codice]; });

		var stato = { bersaglio: altre.length ? altre[0].codice : '', extra: [], modifiche: {}, titoli: {} };
		/* [31/10/2026] Ordine del titolare: «ne mette due o tre, una finestra sotto l'altra,
		   possibilmente da scegliere». Con «+ Aggiungi lingua» si aggiungono fino a 3 lingue
		   sotto ogni blocco (il dibattito di tre modelli: oltre 3 la pagina diventa troppo lunga).
		   Di serie una sola, come prima; la scelta resta ricordata in questo browser. */
		var MASSIMO_LINGUE = 3;
		try { stato.extra = JSON.parse(window.localStorage.getItem('meeLangExtra') || '[]') || []; } catch (e) { stato.extra = []; }
		function codiciVisibili() {
			if (!stato.bersaglio) { return []; } // bandiera dell'originale scelta: niente riquadri, come prima
			var visti = {};
			return [stato.bersaglio].concat(stato.extra).filter(function (c) {
				var ok = c && !visti[c] && altre.some(function (l) { return l.codice === c; });
				visti[c] = true;
				return ok;
			}).slice(0, MASSIMO_LINGUE);
		}
		function ricordaExtra() {
			try { window.localStorage.setItem('meeLangExtra', JSON.stringify(stato.extra)); } catch (e) {}
		}
		var ascoltatori = [];
		function avvisa() { ascoltatori.forEach(function (f) { try { f(); } catch (e) {} }); aggiornaBarra(); }

		/* [27/10/2026] Ordine del titolare: «Io ero nel bandierino italiano, quindi lassopra deve
		   andare la bandierina italiana». Sull'originale la bandiera nella barra nera in alto e' la
		   lingua dei riquadri; scegliere un'altra lingua dal suo menu cambia i riquadri, non apre
		   un'altra pagina. Sulla copia resta la lingua della copia (la mette gia' il PHP). */
		function aggiornaBarra() {
			if (dati.ecopia || !corrente) { return; }
			var voce = document.querySelector('#wp-admin-bar-mee-lang-bandiera > .ab-item');
			if (voce) { voce.textContent = nomeLingua(stato.bersaglio || corrente.codice); }
		}
		function agganciaBarra() {
			if (dati.ecopia || !corrente) { return; }
			/* La lingua dell'originale (es. English): niente riquadri, solo la pagina com'e'. */
			var mia = document.querySelector('#wp-admin-bar-mee-lang-bandiera-' + corrente.codice + ' > a');
			if (mia && !mia.getAttribute('data-mee-lang')) {
				mia.setAttribute('data-mee-lang', '1');
				mia.addEventListener('click', function (e) {
					e.preventDefault();
					stato.bersaglio = '';
					avvisa();
				});
			}
			altre.forEach(function (l) {
				var a = document.querySelector('#wp-admin-bar-mee-lang-bandiera-' + l.codice + ' > a');
				if (!a || a.getAttribute('data-mee-lang')) { return; }
				a.setAttribute('data-mee-lang', '1');
				a.addEventListener('click', function (e) {
					e.preventDefault();
					stato.bersaglio = l.codice;
					avvisa();
				});
			});
			aggiornaBarra();
		}

		function nomeLingua(cod) {
			var l = lingue.filter(function (x) { return x.codice === cod; })[0];
			return l ? (l.bandiera + ' ' + l.nome) : String(cod).toUpperCase();
		}
		function html(v) { return v === undefined || v === null ? '' : (v.toString ? v.toString() : String(v)); }
		/* [9/11/2026] Ordine del titolare: il traduttore scrive SOLO il testo, i tag
		   HTML non si devono vedere mai. La formattazione (grassetto, titolo, ecc.)
		   la rimette il plugin prendendola dal blocco sopra. */
		function senzaTag(htmlTesto) {
			var d = document.createElement('div');
			d.innerHTML = htmlTesto || '';
			return d.textContent || '';
		}
		function conFormato(originale, soloTesto) {
			var m = String(originale || '').match(/^(\s*<[^>]+>)([\s\S]*)(<\/[^>]+>\s*)$/);
			return m ? m[1] + soloTesto + m[3] : soloTesto;
		}


		/* L'albero dei blocchi in fila: [{percorso:'0.1.2', blocco}], solo i blocchi di testo. */
		function inFila(blocchi, prefisso, fuori) {
			(blocchi || []).forEach(function (b, i) {
				var p = prefisso === '' ? String(i) : prefisso + '.' + i;
				if (daTradurre(b.name, b.attributes)) { fuori.push({ percorso: p, blocco: b }); }
				inFila(b.innerBlocks, p, fuori);
			});
			return fuori;
		}

		/* Le copie lette una volta sola. */
		var lette = {};
		function copia(cod) {
			if (!lette[cod] && copie[cod]) {
				var albero = window.wp.blocks.parse(copie[cod].contenuto || '');
				lette[cod] = { albero: albero, fila: inFila(albero, '', []) };
			}
			return lette[cod];
		}

		/* clientId del blocco nell'editor -> percorso del blocco abbinato nella copia. */
		var cache = {};
		function abbinamenti(cod) {
			var sel = window.wp.data.select('core/block-editor');
			var c = copia(cod);
			if (!sel || !c) { return {}; }
			var miei = inFila(sel.getBlocks(), '', []);
			var firma = miei.map(function (x) { return x.blocco.clientId; }).join(',');
			if (cache[cod] && cache[cod].firma === firma) { return cache[cod].mappa; }
			/* [27/10/2026] Ordine del titolare: «risolvi subito il tuo difetto». Per posizione, se la
			   copia ha un blocco in meno (Breed: l'olandese non ha «About Breed Art Studios» e ha due
			   paragrafi uniti) tutti i riquadri dopo scalavano e mostravano il testo sbagliato.
			   Ora si allineano le due file come fanno hunalign e Bleualign: programmazione dinamica
			   su un punteggio fatto di quello che non si traduce (nomi propri, numeri, link). Un
			   blocco senza un compagno sicuro resta SENZA riquadro pieno: meglio «non c'e'» che
			   un testo sbagliato. Se le due file hanno la stessa forma si resta per posizione. */
			var mappa = {};
			var stessaForma = miei.length === c.fila.length && miei.every(function (x, i) { return x.blocco.name === c.fila[i].blocco.name; });
			if (stessaForma) {
				miei.forEach(function (x, i) { mappa[x.blocco.clientId] = c.fila[i].percorso; });
			} else {
				var segni = function (b) {
					var h = html(b.attributes[ATTRIBUTO[b.name]]);
					var s = {};
					(h.match(/href="[^"]+"/g) || []).forEach(function (t) { s[t] = 1; });
					var d = document.createElement('div');
					d.innerHTML = h;
					((d.textContent || '').match(/\d+|[A-ZÀ-Þ][\wÀ-ſ]{2,}/g) || []).forEach(function (t) { s[t] = 1; });
					return s;
				};
				var punteggio = function (a, b) {
					var sa = segni(a.blocco), sb = segni(b.blocco);
					/* [27/10/2026] Titolo e paragrafo si abbinano solo con almeno 2 segni sicuri in
					   comune: in italiano «Si tratta di un ampio white cube... 7x8x6 m» e' un titolo,
					   in inglese un paragrafo, e finiva sotto «About Breed Art Studios». */
					/* [31/10/2026] Una didascalia si abbina solo a una foto: con la foto della copia senza
					   didascalia finiva sul titolo «Recording room 15 m2» e lo sovrascriveva. */
					if ((a.blocco.name === 'core/image') !== (b.blocco.name === 'core/image')) { return 0; }
					if (a.blocco.name !== b.blocco.name) {
						var kx = Object.keys(sa), ky = Object.keys(sb);
						var cx = kx.filter(function (k) { return sb[k]; }).length;
						return (cx >= 2 && cx / Math.max(1, Math.min(kx.length, ky.length)) >= 0.34) ? 1 + cx / Math.min(kx.length, ky.length) : 0;
					}
					var ka = Object.keys(sa), kb = Object.keys(sb);
					/* Stesso tipo senza segni in comune vale poco (0.1): si abbina solo nei buchi fra
					   due coppie sicure, mai al posto di una coppia sicura. */
					if (!ka.length || !kb.length) { return 0.1; }
					var comuni = ka.filter(function (k) { return sb[k]; }).length;
					var p = comuni / Math.min(ka.length, kb.length);
					return p >= 0.34 ? 1 + p : (comuni ? 0.1 : 0.05);
				};
				var n = miei.length, m = c.fila.length, i, j;
				var t = [];
				for (i = 0; i <= n; i++) { t.push([]); for (j = 0; j <= m; j++) { t[i].push(0); } }
				var pt = [];
				for (i = 1; i <= n; i++) {
					pt[i] = [];
					for (j = 1; j <= m; j++) {
						pt[i][j] = punteggio(miei[i - 1], c.fila[j - 1]);
						t[i][j] = Math.max(t[i - 1][j], t[i][j - 1], pt[i][j] ? t[i - 1][j - 1] + pt[i][j] : 0);
					}
				}
				i = n; j = m;
				while (i > 0 && j > 0) {
					if (pt[i][j] && t[i][j] === t[i - 1][j - 1] + pt[i][j]) {
						mappa[miei[i - 1].blocco.clientId] = c.fila[j - 1].percorso;
						i--; j--;
					} else if (t[i - 1][j] >= t[i][j - 1]) {
						i--;
					} else {
						j--;
					}
				}
			}
			cache[cod] = { firma: firma, mappa: mappa };
			return mappa;
		}
		function bloccoCopia(cod, percorso) {
			var c = copia(cod);
			var trovato = null;
			(c ? c.fila : []).forEach(function (x) { if (x.percorso === percorso) { trovato = x.blocco; } });
			return trovato;
		}

		/* Stesse misure del riquadro di prima: l'aspetto non cambia. */
		/* flexBasis 100%: sotto un bottone (i bottoni stanno in una riga flessibile) i riquadri
		   andavano di fianco. Ordine del titolare 31/10: «una sotto l'altra non affiancate». */
		var stileRiquadro = { margin: '6px 0 16px', padding: '10px 12px', background: '#f6f7f8', border: '1px dashed #cbd5e1', borderRadius: '6px', flexBasis: '100%', boxSizing: 'border-box' };
		var stileEtichetta = { fontSize: '11px', color: '#6b7280', marginBottom: '6px', textTransform: 'uppercase', letterSpacing: '.04em' };
		var stileTesto = { fontSize: '14px', color: '#374151', border: '1px solid #cbd5e1', borderRadius: '6px', padding: '10px 12px' };

		function Riquadro(props) {
			var forza = useState(0);
			useEffect(function () {
				var f = function () { forza[1](function (n) { return n + 1; }); };
				ascoltatori.push(f);
				return function () { ascoltatori = ascoltatori.filter(function (x) { return x !== f; }); };
			}, []);
			if (dati.ecopia) { return unaLingua(dati.da, props.clientId, forza); }
			var codici = codiciVisibili();
			if (!codici.length) { return null; }
			return el(Fragment, {}, codici.map(function (cod) {
				return el(Fragment, { key: cod }, unaLingua(cod, props.clientId, forza));
			}));
		}

		/* Il riquadro di UNA lingua sotto un blocco (sull'originale ce ne possono essere fino a 3). */
		function unaLingua(cod, clientId, forza) {
			if (!cod) { return null; }
			var percorso = abbinamenti(cod)[clientId];
			var suo = percorso ? bloccoCopia(cod, percorso) : null;
			var valore = '';
			if (stato.modifiche[cod] && stato.modifiche[cod][percorso] !== undefined) {
				valore = stato.modifiche[cod][percorso];
			} else if (suo) {
				valore = html(suo.attributes[ATTRIBUTO[suo.name]]);
			}

			var propsClientId = clientId;
			function nomeBlocco() {
				try {
					var b = window.wp.data.select('core/block-editor').getBlock(clientId);
					return b ? b.name : '';
				} catch (e) { return ''; }
			}
			function testoCorrente() {
				try {
					var b = window.wp.data.select('core/block-editor').getBlock(clientId);
					var a = ATTRIBUTO[b.name];
					return a ? html(b.attributes[a]) : '';
				} catch (e) { return ''; }
			}
			if (dati.ecopia) {
				/* [9/11/2026] Ordine del titolare: dentro la tela, sotto la foto,
				   prima l'inglese e sotto l'italiano da scrivere. Prima qui c'era
				   SOLO l'inglese in sola lettura: mancava il campo. */
				var attr = ATTRIBUTO[nomeBlocco()];
				function scriviCopia(nuovoTesto) {
					if (!attr) { return; }
					try {
						window.wp.data.dispatch('core/block-editor').updateBlockAttributes(propsClientId, { [attr]: nuovoTesto });
					} catch (e) {}
				}
				return el('div', { className: 'mee-lang-inline-editor', style: stileRiquadro },
					el('div', { style: stileEtichetta }, nomeLingua(cod)),
					el('div', { style: { fontSize: '14px', color: '#374151', marginBottom: '8px' }, dangerouslySetInnerHTML: { __html: valore } }),
					el('div', { style: stileEtichetta }, nomeLingua(dati.a || 'it')),
					el('textarea', {
						value: senzaTag(testoCorrente()),
						onChange: function (e) { scriviCopia(conFormato(valore, e.target.value)); forza[1](function (n) { return n + 1; }); },
						rows: 3,
						style: { width: '100%', fontSize: '14px' }
					})
				);
			}
			function cambia(nuovo) {
				if (!percorso) { return; }
				stato.modifiche[cod] = stato.modifiche[cod] || {};
				stato.modifiche[cod][percorso] = html(nuovo);
				forza[1](function (n) { return n + 1; });
				/* Accende il tasto Salva di WordPress: senza, la pagina non risulta modificata e
				   Salva non parte (provato: la traduzione non arrivava alla copia). */
				try { window.wp.data.dispatch('core/editor').editPost({ meeLangTocco: Date.now() }); } catch (e) {}
			}
			var campo = !percorso
				? el('div', { style: { fontSize: '14px', color: '#6b7280' } }, dati.manca || 'This part is missing in the translated page')
				: (RichText
					? el(RichText, { tagName: 'div', value: valore, onChange: cambia, placeholder: dati.placeholder || 'Write the translation here', style: stileTesto, identifier: 'mee-lang-traduzione-' + cod })
					: el('textarea', { value: valore, onChange: function (e) { cambia(e.target.value); }, rows: 3, style: { width: '100%', fontSize: '14px' } }));
			return el('div', { className: 'mee-lang-inline-editor', style: stileRiquadro },
				el('div', { style: stileEtichetta }, nomeLingua(cod)),
				campo
			);
		}

		/* [15/11/2026] Ordine del titolare: «Mostrare finestre con qualsiasi editore». Il blocco Classic
		   (core/freeform: 23 copie su 42 sulla copia di Breed) non aveva finestre nella tela. Sotto il
		   blocco si disegnano gli STESSI campi del riquadro «Translate this page» (uno per pezzo di testo
		   di mee_lang_copia_blocchi): ogni finestra e' lo specchio della sua textarea, quindi salva il
		   tasto Salva di WordPress con mee_lang_copia_salva, senza un secondo salvataggio. Solo sulla copia. */
		function piano(h) { return senzaTag(h).replace(/\s+/g, ' ').trim(); }
		/* [15/11/2026] Ordine del titolare: «almeno i testi: le finestre sopra il video, come nell'editor».
		   Le finestre stavano TUTTE in fondo, dopo il blocco Classic (23 in fila su Breed 278684). Ora al
		   posto della tela del Classic c'e' una vista di sola lettura del testo della copia
		   (#mee-lang-vista-classic, la stampa editor-metabox.php con un segno dopo ogni pezzo) e ogni
		   finestra sta dentro il suo segno: sotto il suo testo, sopra quello che viene dopo. Il contenuto
		   salvato non cambia: il blocco resta nell'editor com'e', solo non si disegna. [16/11/2026] Il
		   tasto Preview/Edit non c'e' piu': la vista resta sempre e segue quello che si scrive.
		   Senza vista o senza segno la finestra resta in fondo come prima. */
		function RiquadriClassic(props) {
			var forza = useState(0);
			var cornice = window.wp.element.useRef(null);
			/* Il riquadro puo' arrivare dopo la tela: si rilegge una volta. La vista si monta al primo giro: si rilegge subito. */
			useEffect(function () {
				forza[1](function (n) { return n + 1; });
				var t = setTimeout(function () { forza[1](function (n) { return n + 1; }); }, 1500);
				return function () { clearTimeout(t); };
			}, []);
			var sel = window.wp.data.select('core/block-editor');
			var blocco = sel.getBlock(props.clientId);
			var tela = piano(html(blocco && blocco.attributes.content));
			/* Un blocco solo nella pagina: i campi sono tutti suoi. Se no, solo quelli il cui testo sta in questo blocco. */
			var solo = sel.getBlocks().length === 1;
			var aree = Array.prototype.filter.call(document.querySelectorAll('#mee-lang-traduzione textarea[name^="mee_lang_trad[copia-"]'), function (a) {
				var suo = piano(a.defaultValue);
				return solo || (suo !== '' && tela.indexOf(suo) >= 0);
			});
			if (!aree.length) { return props.classic; }
			var vista = document.getElementById('mee-lang-vista-classic');
			function numeroPezzo(a) { return (a.name.match(/copia-(\d+)/) || [])[1]; }
			function finestra(a) {
				var nota = a.getAttribute('data-mee-lang-nota') || '';
				var n = numeroPezzo(a);
				return el('div', { key: a.name, className: 'mee-lang-inline-editor mee-lang-inline-classic', style: stileRiquadro },
					el('div', { style: stileEtichetta }, nomeLingua(dati.da)),
					el('div', { style: { fontSize: '14px', color: '#374151', marginBottom: '8px' } }, a.getAttribute('data-mee-lang-originale') || ''),
					nota ? el('div', { style: { fontSize: '12px', color: '#6b7280', marginBottom: '8px' } }, nota) : null,
					el('div', { style: stileEtichetta }, nomeLingua(dati.a || 'it')),
					el('textarea', { value: a.value, rows: 3, style: { width: '100%', fontSize: '14px' }, onChange: function (e) {
						a.value = e.target.value;
						/* [16/11/2026] Ordine del titolare: "quando io cambio l'italiano la scritta sopra si deve cambiare".
						   Il testo del pezzo nella vista e' dentro uno span [data-mee-lang-testo="N"]: si aggiorna subito. */
						var segno = n && cornice.current && cornice.current.querySelector('[data-mee-lang-testo="' + n + '"]');
						if (segno) { segno.innerHTML = e.target.value; }
						forza[1](function (k) { return k + 1; });
						try { window.wp.data.dispatch('core/editor').editPost({ meeLangTocco: Date.now() }); } catch (e2) {}
					} })
				);
			}
			if (!vista || !solo || !window.wp.element.createPortal) { return el(Fragment, {}, props.classic, aree.map(finestra)); }
			/* [16/11/2026] Ordine del titolare: "non capisco cosa vuol dire questo preview edit... non serve a niente,
			   confonde". Il tasto Preview/Edit non c'e' piu': la vista di sola lettura resta sempre. */
			return el(Fragment, {},
				/* I link della vista non devono portare fuori dall'editor. */
				el('div', { ref: cornice, className: 'mee-lang-vista-classic', onClick: function (e) { if (e.target.closest && e.target.closest('a')) { e.preventDefault(); } },
					dangerouslySetInnerHTML: { __html: vista.value } }),
				aree.map(function (a) {
					var posto = cornice.current && cornice.current.querySelector('[data-mee-lang-pezzo="' + numeroPezzo(a) + '"]');
					return posto ? window.wp.element.createPortal(finestra(a), posto, a.name) : finestra(a);
				}));
		}
		function conCampo(BlockEdit) {
			return function (props) {
				var res = el(BlockEdit, props);
				if (dati.ecopia && props.name === 'core/freeform') { return el(RiquadriClassic, { clientId: props.clientId, classic: res }); }
				if (!daTradurre(props.name, props.attributes)) { return res; }
				return el(Fragment, {}, res, el(Riquadro, { clientId: props.clientId, name: props.name }));
			};
		}
		if (corrente && altre.length) {
			window.wp.hooks.addFilter('editor.BlockEdit', 'mee-lang/inline-editor', conCampo);
		}

		/* Il salvataggio: quando WordPress ha salvato la pagina, si salvano anche le copie toccate. */
		function rimetti(blocchi, prefisso, cambi) {
			return (blocchi || []).map(function (b, i) {
				var p = prefisso === '' ? String(i) : prefisso + '.' + i;
				var interni = rimetti(b.innerBlocks, p, cambi);
				var attr = {};
				if (cambi[p] !== undefined && ATTRIBUTO[b.name]) { attr[ATTRIBUTO[b.name]] = cambi[p]; }
				return window.wp.blocks.cloneBlock(b, attr, interni);
			});
		}
		function salvaTraduzioni() {
			var codici = Array.from(new Set(Object.keys(stato.modifiche).concat(Object.keys(stato.titoli))));
			if (dati.ecopia || !codici.length || !window.wp.apiFetch) { return; }
			Promise.all(codici.map(function (cod) {
				var payload = {};
				if (stato.modifiche[cod]) {
					var c = copia(cod);
					payload.content = window.wp.blocks.serialize(rimetti(c.albero, '', stato.modifiche[cod]));
				}
				if (stato.titoli[cod] !== undefined) { payload.title = stato.titoli[cod]; }
				return window.wp.apiFetch({ path: copie[cod].rotta, method: 'POST', data: payload }).then(function () {
					if (payload.content !== undefined) {
						copie[cod].contenuto = payload.content;
						delete lette[cod];
						delete cache[cod];
					}
					if (payload.title !== undefined) { copie[cod].titolo = payload.title; }
					delete stato.modifiche[cod];
					delete stato.titoli[cod];
					return cod;
				});
			})).then(function (fatte) {
				var n = window.wp.data.dispatch('core/notices');
				if (n) { n.createSuccessNotice((dati.salvato || 'Translation saved') + ': ' + fatte.map(nomeLingua).join(', '), { type: 'snackbar' }); }
				avvisa();
			}).catch(function () {
				var n = window.wp.data.dispatch('core/notices');
				if (n) { n.createErrorNotice(dati.errore || 'Translation NOT saved', { type: 'snackbar' }); }
			});
		}
		var stavaSalvando = false;
		window.wp.data.subscribe(function () {
			var ed = window.wp.data.select('core/editor');
			if (!ed || !ed.isSavingPost) { return; }
			var ora = ed.isSavingPost() && !(ed.isAutosavingPost && ed.isAutosavingPost());
			if (stavaSalvando && !ora) { salvaTraduzioni(); }
			stavaSalvando = ora;
		});

		/* La lingua e la tendina, nel pannello laterale (si vede anche a tutto schermo).
		   initialOpen: true, verificato nel changelog di Gutenberg (PR #18985). */
		var Pannello = (window.wp.editor && window.wp.editor.PluginDocumentSettingPanel) || (window.wp.editPost && window.wp.editPost.PluginDocumentSettingPanel);
		if (window.wp.plugins && window.wp.plugins.registerPlugin && Pannello && corrente) {
			window.wp.plugins.registerPlugin('mee-lang-pannello-traduzione', {
				render: function () {
					var forza = useState(0);
					/* La tendina del pannello segue anche la scelta fatta dalla barra in alto. */
					useEffect(function () {
						var f = function () { forza[1](function (n) { return n + 1; }); };
						ascoltatori.push(f);
						return function () { ascoltatori = ascoltatori.filter(function (x) { return x !== f; }); };
					}, []);
					function vaiA(e) { if (e.target.value) { window.location.href = e.target.value; } }
					function bersaglio(e) { stato.bersaglio = e.target.value; forza[1](forza[0] + 1); avvisa(); }
					function cambiaTitolo(e) {
						var cod = stato.bersaglio;
						if (!cod) { return; }
						stato.titoli[cod] = e.target.value;
						forza[1](forza[0] + 1);
						try { window.wp.data.dispatch('core/editor').editPost({ meeLangToccoTitolo: Date.now() }); } catch (err) {}
					}
					var codTitolo = !dati.ecopia ? stato.bersaglio : '';
					var valoreTitolo = codTitolo ? (stato.titoli[codTitolo] !== undefined ? stato.titoli[codTitolo] : (copie[codTitolo].titolo || '')) : '';
					return el(Pannello, { name: 'mee-lang-traduzione', title: (corrente.bandiera + ' ' + corrente.nome), initialOpen: true },
						el('select', { onChange: vaiA, value: '', style: { width: '100%' } },
							el('option', { value: '' }, corrente.bandiera + ' ' + corrente.nome),
							lingue.filter(function (l) { return !l.attiva && l.link; }).map(function (l) {
								return el('option', { value: l.link, key: l.codice }, l.bandiera + ' ' + l.nome);
							})
						),
						(!dati.ecopia && altre.length) ? el('select', { onChange: bersaglio, value: stato.bersaglio, style: { width: '100%' } },
							altre.map(function (l) { return el('option', { value: l.codice, key: l.codice }, (dati.traduciIn || 'Translation') + ': ' + l.bandiera + ' ' + l.nome); })
						) : null,
						/* Le lingue in piu', una sotto l'altra: ognuna si toglie col suo bottone. */
						!dati.ecopia ? codiciVisibili().slice(1).map(function (c) {
							return el('div', { key: c, style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginTop: '8px' } },
								el('span', {}, nomeLingua(c)),
								el('button', { type: 'button', className: 'button button-small', onClick: function () {
									stato.extra = stato.extra.filter(function (x) { return x !== c; });
									ricordaExtra(); avvisa();
								} }, dati.togliLingua || 'Remove')
							);
						}) : null,
						(!dati.ecopia && codiciVisibili().length < Math.min(MASSIMO_LINGUE, altre.length)) ? el('button', { type: 'button', className: 'button', style: { marginTop: '8px' }, onClick: function () {
							var visibili = codiciVisibili();
							var prossima = altre.filter(function (l) { return visibili.indexOf(l.codice) < 0; })[0];
							if (prossima) { stato.extra = stato.extra.concat([prossima.codice]); ricordaExtra(); avvisa(); }
						} }, dati.aggiungiLingua || '+ Add language') : null,
						(!dati.ecopia && codTitolo) ? el('div', { style: { marginTop: '12px' } },
							el('label', { htmlFor: 'mee-lang-titolo-tradotto', style: { display: 'block', marginBottom: '4px' } }, dati.etichettaTitolo || 'Title'),
							el('textarea', { id: 'mee-lang-titolo-tradotto', value: valoreTitolo, onChange: cambiaTitolo, rows: 2, style: { width: '100%' }, placeholder: dati.placeholderTitolo || '' })
						) : null
					);
				}
			});
		}

		/* Il pannello parte aperto anche se l'utente l'aveva chiuso in passato. */
		var ID_PANNELLO = 'plugin-document-setting-panel-mee-lang-pannello-traduzione/mee-lang-traduzione';
		function apriPannelloLingua() {
			try {
				var leggi = window.wp.data.select('core/editor');
				var scrivi = window.wp.data.dispatch('core/editor');
				/* Dalla 6.6 il nome vero e' senza il prefisso "plugin-document-setting-panel-"
				   (misurato nelle preferenze dopo un clic a mano): si aprono tutti e due. */
				[ID_PANNELLO, 'mee-lang-pannello-traduzione/mee-lang-traduzione'].forEach(function (id) {
					if (leggi && scrivi && leggi.isEditorPanelOpened && scrivi.toggleEditorPanelOpened && !leggi.isEditorPanelOpened(id)) {
						scrivi.toggleEditorPanelOpened(id);
					}
				});
			} catch (e) { /* mai rompere l'editor per questo */ }
		}
		/* Si riprova per qualche secondo: al domReady le preferenze dell'utente non sono ancora
		   caricate e il pannello tornava chiuso (misurato su Breed, pagina 7596). */
		[300, 1500, 3000, 6000].forEach(function (ms) { setTimeout(apriPannelloLingua, ms); setTimeout(agganciaBarra, ms); });
		/* [16/11/2026] «Le finestre in un posto solo»: il riquadro «Translate this page» si nasconde quando le finestre sono nella tela, quindi il titolo si traduce nel titolo della tela e l'originale si mostra sotto. */
		function titoloNelRiquadro() { return document.querySelector('#mee-lang-traduzione input[name="mee_lang_trad[titolo]"]'); }
		function sincronizzaTitolo() {
			try {
				var campo = titoloNelRiquadro();
				if (!campo) { return; }
				var t = window.wp.data.select('core/editor').getEditedPostAttribute('title');
				if (typeof t === 'string' && campo.value !== t) { campo.value = t; }
			} catch (e) { /* mai rompere l'editor */ }
		}
		function mostraTitoloOriginale() {
			try {
				var campo = titoloNelRiquadro();
				var tela = document.querySelector('iframe[name="editor-canvas"]');
				var doc = (tela && tela.contentDocument) || document;
				var titolo = doc.querySelector('.editor-post-title, .wp-block-post-title');
				if (!campo || !titolo || doc.querySelector('.mee-lang-titolo-originale')) { return; }
				var riga = doc.createElement('div');
				riga.className = 'mee-lang-titolo-originale';
				riga.style.cssText = 'margin:4px 0 14px;';
				var etichetta = doc.createElement('div');
				etichetta.style.cssText = 'font-size:11px;color:#6b7280;margin-bottom:6px;text-transform:uppercase;letter-spacing:.04em;';
				etichetta.textContent = nomeLingua(dati.da);
				var testoOriginale = doc.createElement('div');
				testoOriginale.style.cssText = 'font-size:14px;color:#374151;';
				testoOriginale.textContent = campo.getAttribute('data-mee-lang-originale') || '';
				riga.appendChild(etichetta);
				riga.appendChild(testoOriginale);
				(titolo.closest('.edit-post-visual-editor__post-title-wrapper') || titolo.parentNode).appendChild(riga);
			} catch (e) { /* mai rompere l'editor */ }
		}
		if (dati.ecopia) {
			try { window.wp.data.subscribe(sincronizzaTitolo); } catch (e) { /* niente */ }
			setInterval(mostraTitoloOriginale, 1500);
		}
	} catch (e) {
		/* Se il nostro codice fallisce, l'editor deve continuare a funzionare. */
	}
}());
