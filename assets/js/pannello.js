/*
 * mee-lang - il JavaScript del pannello.
 *
 * Sei cose soltanto, come chiede il progetto:
 *  1. chiedere conferma prima di togliere una lingua;
 *  2. chiedere conferma prima di "Rifai da capo" (butta via la traduzione
 *     scritta a mano: e' il bottone piu' pericoloso del pannello);
 *  3. filtrare l'elenco dei contenuti nella scheda "Traduci" e in quella SEO;
 *  4. il contatore dei caratteri dei campi SEO (titolo, descrizione, alt);
 *  5. la BARRA DI AVANZAMENTO della coda: chiede un pezzo di lavoro alla rotta
 *     AJAX, aggiorna i numeri e richiama finche' il lavoro non e' finito. Se la
 *     persona chiude la pagina, il lavoro resta in coda e riprende dopo: qui non
 *     si blocca niente;
 *  6. le due cose della scheda Impostazioni: "Sostituisci la chiave" (che apre
 *     il campo solo quando serve, perche' la chiave non si ristampa mai) e
 *     "Prova la connessione".
 *
 * Niente dipendenze, niente compilazione, niente jQuery. I messaggi e gli
 * indirizzi arrivano da wp_localize_script (window.meeLangPannello), cosi'
 * restano traducibili e non si scrivono frasi in italiano dentro il JavaScript.
 */
( function () {
	'use strict';

	var messaggi = window.meeLangPannello || {};

	/* --- 1 e 2. Conferma prima di un'azione che non si puo' disfare ------- */

	document.addEventListener( 'click', function ( evento ) {
		var elemento = evento.target;
		if ( ! elemento || 'function' !== typeof elemento.closest ) {
			return;
		}

		var bottone = elemento.closest( '[data-mee-lang-conferma]' );
		if ( ! bottone ) {
			return;
		}

		/* Il messaggio giusto lo porta il bottone stesso ("Togli" o "Rifai da
		   capo"); se manca si ripiega su quello della lingua. */
		var testo = bottone.getAttribute( 'data-mee-lang-conferma' ) || messaggi.confermaTogli || '';
		if ( testo && ! window.confirm( testo ) ) {
			evento.preventDefault();
			evento.stopPropagation();
		}
	} );

	/* Seleziona tutte le bozze dell'elenco, come nella tabella degli articoli di WordPress. */
	document.addEventListener( 'change', function ( evento ) {
		var comando = evento.target;
		if ( ! comando || 'function' !== typeof comando.hasAttribute || ! comando.hasAttribute( 'data-mee-lang-seleziona-tutte' ) ) {
			return;
		}
		var tabella = comando.closest( 'table' );
		if ( ! tabella ) {
			return;
		}
		var scelte = tabella.querySelectorAll( 'input[name=\"mee_lang_ids[]\"]' );
		for ( var i = 0; i < scelte.length; i++ ) {
			scelte[ i ].checked = comando.checked;
		}
	} );

	/* --- 3. Filtro di ricerca sugli elenchi di contenuti ----------------- */

	function collegaFiltro( cerca, elenco, vuoto ) {
		if ( ! cerca || ! elenco ) {
			return;
		}

		var righe = elenco.querySelectorAll( '.mee-lang-riga' );

		if ( vuoto && messaggi.nessunRisultato ) {
			vuoto.textContent = messaggi.nessunRisultato;
		}

		function filtra() {
			var cerca_cosa = ( cerca.value || '' ).toLowerCase().replace( /^\s+|\s+$/g, '' );
			var visibili = 0;

			Array.prototype.forEach.call( righe, function ( riga ) {
				var titolo = riga.getAttribute( 'data-mee-lang-titolo' );
				if ( ! titolo ) {
					titolo = riga.textContent || '';
				}
				var dentro = cerca_cosa === '' || titolo.toLowerCase().indexOf( cerca_cosa ) !== -1;
				riga.style.display = dentro ? '' : 'none';
				if ( dentro ) {
					visibili++;
				}
			} );

			if ( vuoto ) {
				vuoto.style.display = visibili === 0 ? '' : 'none';
			}
		}

		cerca.addEventListener( 'input', filtra );
		cerca.addEventListener( 'keyup', filtra );
	}

	function preparaFiltri() {
		collegaFiltro(
			document.getElementById( 'mee-lang-cerca' ),
			document.getElementById( 'mee-lang-contenuti' ),
			document.getElementById( 'mee-lang-nessuno' )
		);

		/* Gli altri elenchi (scheda SEO) dicono da soli quale lista filtrare e
		   quale riga mostrare quando non c'e' nessun risultato. */
		Array.prototype.forEach.call( document.querySelectorAll( '[data-mee-lang-filtro]' ), function ( campo ) {
			collegaFiltro(
				campo,
				document.getElementById( campo.getAttribute( 'data-mee-lang-filtro' ) ),
				document.getElementById( campo.getAttribute( 'data-mee-lang-vuoto' ) || '' )
			);
		} );
	}

	/* --- 4. Il contatore dei caratteri dei campi SEO --------------------- */

	/* La stessa regola che sta in PHP (mee_lang_seo_classe_contatore): verde
	   fino al consiglio, giallo quando si passa, rosso oltre una volta e mezza
	   il consiglio. Se cambia li' cambia qui. */
	function classeContatore( lunghezza, limite ) {
		if ( ! limite || lunghezza <= limite ) {
			return 'mee-lang-contatore-ok';
		}
		if ( lunghezza > Math.floor( limite * 1.5 ) ) {
			return 'mee-lang-contatore-troppo';
		}
		return 'mee-lang-contatore-lungo';
	}

	function preparaContatori() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-mee-lang-contatore]' ), function ( campo ) {
			var nome   = campo.getAttribute( 'data-mee-lang-contatore' );
			var limite = parseInt( campo.getAttribute( 'data-mee-lang-limite' ) || '0', 10 );

			if ( ! nome || ! limite ) {
				return;
			}

			var contenitore = campo.parentNode || document;
			var numerino    = contenitore.querySelector( '[data-mee-lang-contatore-numero="' + nome + '"]' );

			function aggiorna() {
				var lunghezza = ( campo.value || '' ).length;
				var classe    = classeContatore( lunghezza, limite );

				if ( numerino ) {
					numerino.textContent = lunghezza + '/' + limite;
					numerino.className   = 'mee-lang-contatore ' + classe;
					numerino.title       = ( 'mee-lang-contatore-ok' === classe )
						? ( messaggi.contatoreOk || '' )
						: ( 'mee-lang-contatore-troppo' === classe
							? ( messaggi.contatoreTroppo || '' )
							: ( messaggi.contatoreLungo || '' ) );
				}
			}

			campo.addEventListener( 'input', aggiorna );
			campo.addEventListener( 'keyup', aggiorna );
			aggiorna();
		} );
	}

	/* --- 5. La barra di avanzamento della coda --------------------------- */

	/* Una funzione che mette un numero dentro una frase: le frasi arrivano da
	   wp_localize_script con %1$d, %2$d, %3$s, e qui si sostituiscono. Cosi'
	   nel .js non c'e' nessuna frase in italiano scritta a mano. */
	function frase( modello, valori ) {
		return String( modello || '' ).replace( /%(\d+)\$[ds]/g, function ( tutto, numero ) {
			var indice = parseInt( numero, 10 ) - 1;
			return ( valori[ indice ] === undefined ) ? tutto : valori[ indice ];
		} );
	}

	function chiama( azione, dati ) {
		var corpo = new window.FormData();
		corpo.append( 'action', azione );
		corpo.append( 'nonce', messaggi.nonce || '' );
		Object.keys( dati || {} ).forEach( function ( chiave ) {
			corpo.append( chiave, dati[ chiave ] );
		} );

		return window.fetch( messaggi.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: corpo
		} ).then( function ( risposta ) {
			return risposta.json();
		} );
	}

	function preparaCoda() {
		var coda = document.getElementById( 'mee-lang-coda' );
		if ( ! coda || ! messaggi.ajaxUrl ) {
			return;
		}

		var stato   = document.getElementById( 'mee-lang-coda-stato' );
		var pieno   = document.getElementById( 'mee-lang-coda-pieno' );
		var male    = document.getElementById( 'mee-lang-coda-male' );
		var lingua  = coda.getAttribute( 'data-mee-lang-lingua' ) || '';
		var lavoro  = coda.getAttribute( 'data-mee-lang-lavoro' ) || '';
		var quanti  = parseInt( messaggi.quantiPerVolta || '3', 10 );
		var ogni    = parseInt( messaggi.ogniQuanto || '2000', 10 );

		/* Chi chiude la pagina non deve vederla pesante: il lavoro resta in coda
		   e riprende quando torna. */
		var fermato = false;
		window.addEventListener( 'beforeunload', function () {
			fermato = true;
		} );

		function disegna( dati ) {
			var fatti  = parseInt( dati.fatti || 0, 10 );
			var totale = parseInt( dati.totale || 0, 10 );
			var perc   = totale > 0 ? Math.round( fatti * 100 / totale ) : 0;
			var guasti = parseInt( dati.fallite || 0, 10 );

			if ( pieno ) {
				pieno.style.width = perc + '%';
			}
			if ( stato ) {
				if ( 'finito' === dati.stato ) {
					stato.textContent = guasti > 0
						? frase( messaggi.fattoMale, [ fatti, lingua, guasti ] )
						: frase( messaggi.fatto, [ fatti, lingua ] );
				} else if ( 'fermato' === dati.stato ) {
					stato.textContent = messaggi.fermato || '';
				} else {
					stato.textContent = frase( messaggi.avanzamento, [ fatti, totale, lingua ] );
				}
			}
			if ( male && guasti > 0 ) {
				male.style.display = '';
			}
		}

		function unPezzo() {
			if ( fermato ) {
				return;
			}

			chiama( 'mee_lang_coda_pezzo', { lavoro: lavoro, quanti: quanti } )
				.then( function ( risposta ) {
					if ( ! risposta || ! risposta.success ) {
						if ( stato ) {
							stato.textContent = ( risposta && risposta.data && risposta.data.messaggio )
								? risposta.data.messaggio
								: ( messaggi.erroreCoda || '' );
						}
						return;
					}

					disegna( risposta.data || {} );

					if ( 'in_corso' === ( risposta.data || {} ).stato ) {
						window.setTimeout( unPezzo, ogni );
					}
				} )
				.catch( function () {
					if ( stato ) {
						stato.textContent = messaggi.erroreCoda || '';
					}
				} );
		}

		/* Un pezzo subito, poi ogni pochi secondi: la pagina non si blocca mai
		   perche' ogni richiesta fa al massimo `quanti` pagine. */
		window.setTimeout( unPezzo, ogni );
	}

	/* --- 6. La scheda Impostazioni --------------------------------------- */

	function preparaImpostazioni() {
		/* Il campo della chiave si apre solo quando si preme "Sostituisci la
		   chiave": la chiave salvata non si ristampa mai, quindi il campo
		   nasce vuoto e chiuso. */
		var sostituisci = document.getElementById( 'mee-lang-sostituisci-chiave' );
		var campo       = document.getElementById( 'mee-lang-campo-chiave' );
		var puntini     = document.getElementById( 'mee-lang-chiave-puntini' );
		var rigaSost    = document.getElementById( 'mee-lang-riga-sostituisci' );

		if ( sostituisci && campo ) {
			sostituisci.addEventListener( 'click', function () {
				campo.style.display = '';
				if ( puntini ) {
					puntini.style.display = 'none';
				}
				if ( rigaSost ) {
					rigaSost.style.display = 'none';
				}
				var dentro = campo.querySelector( 'input' );
				if ( dentro ) {
					dentro.focus();
				}
			} );
		}

		/* La riga del modello si vede solo se il fornitore lo vuole; se no si
		   nasconde (DeepL e Google non hanno un modello). */
		var menu = document.getElementById( 'mee-lang-servizio' );
		var rigaModello = document.getElementById( 'mee-lang-riga-modello' );
		if ( menu && rigaModello ) {
			function aggiornaModello() {
				var scelta = menu.options[ menu.selectedIndex ];
				var vuole  = scelta && '1' === scelta.getAttribute( 'data-mee-lang-modello' );
				rigaModello.style.display = vuole ? '' : 'none';
			}
			menu.addEventListener( 'change', aggiornaModello );
			aggiornaModello();
		}

		/* "Prova la connessione": chiama la rotta AJAX e mostra l'esito in
		   italiano semplice, verde se va, giallo con la spiegazione se no. */
		var prova = document.getElementById( 'mee-lang-prova-connessione' );
		var esito = document.getElementById( 'mee-lang-prova-esito' );


		/* [11/11/2026] «Carica i modelli dal fornitore»: le API normali hanno
		   l'endpoint che elenca i modelli; il pannello lo chiede e riempie la lista. */
		var caricaModelli = document.getElementById( 'mee-lang-carica-modelli' );
		var elenco = document.getElementById( 'mee-lang-modello' );
		var esitoModelli = document.getElementById( 'mee-lang-modelli-esito' );
		if ( caricaModelli && elenco && esitoModelli ) {
			caricaModelli.addEventListener( 'click', function () {
				esitoModelli.textContent = messaggi.provaInCorso || '';
				caricaModelli.disabled = true;
				chiama( 'mee_lang_elenco_modelli', {} )
					.then( function ( risposta ) {
						var dati = risposta && risposta.data ? risposta.data : risposta;
						if ( dati && dati.modelli && dati.modelli.length ) {
							dati.modelli.forEach( function ( nome ) {
								var opzione = document.createElement( 'option' );
								opzione.value = nome;
								opzione.textContent = nome;
								elenco.appendChild( opzione );
							} );
							esitoModelli.className = 'mee-lang-nota';
							esitoModelli.textContent = ( messaggi.modelliCaricati || 'Models loaded:' ) + ' ' + dati.modelli.length;
						} else {
							esitoModelli.textContent = ( risposta && ( risposta.messaggio || risposta.data && risposta.data.messaggio ) ) || ( messaggi.modelliNo || 'The provider did not send the list.' );
						}
						caricaModelli.disabled = false;
					} )
					.catch( function () {
						esitoModelli.textContent = messaggi.modelliNo || 'The provider did not send the list.';
						caricaModelli.disabled = false;
					} );
			} );
		}

		if ( prova && esito ) {
			prova.addEventListener( 'click', function () {
				/* [11/11/2026] La prova usa la chiave SALVATA, non quella appena
				   incollata: se il campo e' pieno e non e' stato salvato, si dice
				   di salvare prima. Il titolare ci ha sbattuto la testa. */
				var campoChiave = document.getElementById( 'mee-lang-chiave' );
				if ( campoChiave && '' !== campoChiave.value.trim() ) {
					esito.className = 'mee-lang-nota';
					esito.textContent = messaggi.provaPrimaSalva || 'Salva la chiave, poi prova la connessione.';
					return;
				}
				esito.className = 'mee-lang-nota';
				esito.textContent = messaggi.provaInCorso || '';
				prova.disabled = true;

				chiama( 'mee_lang_prova_fornitore', {} )
					.then( function ( risposta ) {
						prova.disabled = false;
						var ok = risposta && risposta.success;
						esito.className = 'mee-lang-nota ' + ( ok ? 'mee-lang-esito-ok' : 'mee-lang-esito-no' );
						esito.textContent = ( risposta && risposta.data && risposta.data.messaggio )
							? risposta.data.messaggio
							: ( ok ? ( messaggi.provaOk || '' ) : ( messaggi.provaNo || '' ) );
					} )
					.catch( function () {
						prova.disabled = false;
						esito.className = 'mee-lang-nota mee-lang-esito-no';
						esito.textContent = messaggi.provaNo || '';
					} );
			} );
		}
	}

	/* SOLO-PRO */
	/* 7. La STANZA di traduzione a mano: il bottone "Affianca / Impila".
	   La scelta e' di chi traduce (lo studio dice che l'impilato si segue
	   meglio, ma con i blocchi lunghi l'affiancato fa vedere tutto insieme),
	   quindi si ricorda: chi torna domani la ritrova come l'ha lasciata.
	   Se localStorage non c'è (Safari in incognito, cookie bloccati) il
	   bottone funziona lo stesso per quella pagina: nessun errore in console.
	   Il testo dei due stati arriva da wp_localize_script, come tutte le
	   altre frasi: qui dentro non c'e' italiano scritto a mano. */
	function preparaStanza() {
		var CHIAVE = 'mee_lang_affiancata';

		var bottone = document.getElementById( 'mee-lang-affianca' );
		var modulo  = document.getElementById( 'mee-lang-stanza' );
		if ( ! bottone || ! modulo ) {
			return;
		}

		/* Le due etichette. Il PHP scrive quella dello stato impilato
		   ("Affianca le colonne"); l'altra la porta la localizzazione, e se
		   non c'e' si usa la frase gemella. Il bottone non resta mai vuoto
		   e non cambia testo da solo. */
		var testoImpilato = ( bottone.textContent || '' ).replace( /^\s+|\s+$/g, '' );
		var etichettaAffianca = messaggi.affiancaColonne || testoImpilato;
		var etichettaImpila   = messaggi.impilaColonne || 'Impila le colonne';

		/* null = non c'e' nessuna scelta salvata (prima visita) o la memoria
		   non e' disponibile: in tutti e due i casi non si tocca niente. */
		function leggi() {
			try {
				var valore = window.localStorage.getItem( CHIAVE );
				if ( null === valore ) {
					return null;
				}
				return '1' === valore;
			} catch ( e ) {
				return null; /* niente memoria: si va avanti lo stesso */
			}
		}

		function scrivi( acceso ) {
			try {
				window.localStorage.setItem( CHIAVE, acceso ? '1' : '0' );
			} catch ( e ) {
				/* Nessuna memoria disponibile: la scelta vale per questa
				   pagina. Non si avvisa e non si rompe niente. */
			}
		}

		function vesti( acceso ) {
			if ( acceso ) {
				modulo.className = modulo.className.replace( /\s*mee-lang-affiancata/, '' ) + ' mee-lang-affiancata';
			} else {
				modulo.className = modulo.className.replace( /\s*mee-lang-affiancata/, '' );
			}
			bottone.setAttribute( 'aria-pressed', acceso ? 'true' : 'false' );
			bottone.textContent = acceso ? etichettaImpila : etichettaAffianca;
		}

		/* Al caricamento: si riapplica da sola la scelta di ieri. */
		var salvata = leggi();
		if ( null !== salvata ) {
			vesti( salvata );
		}

		bottone.addEventListener( 'click', function () {
			var acceso = 'true' !== bottone.getAttribute( 'aria-pressed' );
			vesti( acceso );
			scrivi( acceso );
		} );
	}
	/* FINE-SOLO-PRO */

	function prepara() {
		preparaFiltri();
		preparaContatori();
		preparaCoda();
		preparaImpostazioni();
		/* SOLO-PRO */ preparaStanza(); /* FINE-SOLO-PRO */
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', prepara );
	} else {
		prepara();
	}
} )();
