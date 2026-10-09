/*
 * mee-lang - il bottone per nascondere le foto del contesto.
 *
 * Una cosa sola, fatta bene: al clic su #mee-lang-foto-nascondi si mette o si
 * toglie la classe .mee-lang-foto-nascoste al modulo della stanza
 * (#mee-lang-stanza). Con quella classe il CSS nasconde la colonna del
 * contesto e riporta il corpo a una colonna sola, cosi' chi scrive ha tutta la
 * finestra. La scelta si ricorda in localStorage: chi preferisce la finestra
 * larga non deve rifarlo a ogni pagina.
 *
 * Regole di questo file:
 * - file a se' stante, IIFE, nessuna dipendenza esterna (non si tocca
 *   pannello.js);
 * - tutto dentro try/catch: Safari in incognito blocca localStorage e non deve
 *   uscire un errore in console;
 * - le due etichette del bottone NON si scrivono qui dentro: arrivano da
 *   WordPress con data-etichetta-nascondi / data-etichetta-mostra, cosi'
 *   restano traducibili;
 * - se il bottone o il modulo non ci sono, si esce subito senza fare niente.
 */
( function () {
	'use strict';

	var CHIAVE = 'mee_lang_foto_nascoste';
	var CLASSE = 'mee-lang-foto-nascoste';

	function modulo() {
		return document.getElementById( 'mee-lang-stanza' );
	}

	function bottone() {
		return document.getElementById( 'mee-lang-foto-nascondi' );
	}

	/* La scelta ricordata: true = foto nascoste. */
	function leggi() {
		try {
			return '1' === window.localStorage.getItem( CHIAVE );
		} catch ( e ) {
			return false;
		}
	}

	function scrivi( nascoste ) {
		try {
			if ( nascoste ) {
				window.localStorage.setItem( CHIAVE, '1' );
			} else {
				window.localStorage.removeItem( CHIAVE );
			}
		} catch ( e ) {
			/* Safari in incognito: la scelta non si ricorda, ma il bottone
			   funziona lo stesso. */
		}
	}

	function disegna( mod, bot, nascoste ) {
		if ( nascoste ) {
			mod.classList.add( CLASSE );
		} else {
			mod.classList.remove( CLASSE );
		}

		bot.setAttribute( 'aria-pressed', nascoste ? 'true' : 'false' );

		var etichetta = nascoste
			? bot.getAttribute( 'data-etichetta-mostra' )
			: bot.getAttribute( 'data-etichetta-nascondi' );
		if ( etichetta ) {
			bot.textContent = etichetta;
		}
	}

	function avvia() {
		var mod = modulo();
		var bot = bottone();

		/* Senza modulo o senza bottone non c'e' niente da fare: si esce
		   subito, in silenzio. */
		if ( ! mod || ! bot ) {
			return;
		}

		var nascoste = leggi();
		disegna( mod, bot, nascoste );

		bot.addEventListener( 'click', function () {
			nascoste = ! nascoste;
			disegna( mod, bot, nascoste );
			scrivi( nascoste );
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', avvia );
	} else {
		avvia();
	}
} )();