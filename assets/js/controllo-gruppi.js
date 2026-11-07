/*
 * mee-lang - il bottone "Correggi tutti" del controllo gruppi.
 *
 * Stesso comportamento della versione con <script> stampato in pagina: raccoglie le
 * chiavi dei problemi ancora visibili (esclusi "piu' lingue" e "nascosta prima"),
 * le manda a pezzi di 50 alla rotta AJAX e ricarica la pagina alla fine.
 * Nonce e indirizzo arrivano da wp_localize_script (window.meeLangControlloGruppi).
 */
function mee_lang_correggi_tutti() {
	var dati = window.meeLangControlloGruppi || {};
	var chiavi = [];

	document.querySelectorAll( '.mee-lang-controllo-gruppo' ).forEach( function ( blocco ) {
		var tipo = blocco.getAttribute( 'data-mee-lang-tipo' ) || '';
		if ( 'piu_lingue_pagina' === tipo || 'nascosta_prima' === tipo ) {
			return;
		}
		var campo = blocco.querySelector( 'input[name="mee_lang_controllo_gruppi_chiave"]' );
		if ( campo && campo.value ) {
			chiavi.push( campo.value );
		}
	} );

	var invia = function ( lista ) {
		if ( ! lista.length ) {
			window.location.reload();
			return;
		}
		var pezzo = lista.slice( 0, 50 );
		var rimasti = lista.slice( 50 );
		var modulo = new FormData();
		modulo.append( 'action', 'mee_lang_controllo_gruppi_correggi_tutti' );
		modulo.append( 'nonce', dati.nonce );
		pezzo.forEach( function ( chiave ) {
			modulo.append( 'chiavi[]', chiave );
		} );
		fetch( dati.ajaxurl, { method: 'POST', credentials: 'same-origin', body: modulo } )
			.then( function () {
				if ( rimasti.length ) {
					invia( rimasti );
				} else {
					window.location.reload();
				}
			} )
			.catch( function () {
				window.location.reload();
			} );
	};

	invia( chiavi );
}
