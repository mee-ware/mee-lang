<?php
/**
 * mee-lang - "ASCOLTA QUESTA PAGINA".
 *
 * Prima versione: la voce del browser (Web Speech API), che non costa niente e
 * non manda il testo a nessun servizio. Il pulsante compare sopra il contenuto
 * delle pagine singole, non nei feed e non nel pannello.
 *
 * [3/11/2026] I cinque pezzi completi (lettore, client Groq, pannello, prova
 * di accessibilita') stanno in design/beam-ascolto, scritti da Beam: qui c'e'
 * il minimo che funziona subito, che poi viene sostituito da quelli.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'MEE_LANG_ASCOLTO' ) ) {
	define( 'MEE_LANG_ASCOLTO', true );

	/**
	 * Il pulsante deve comparire qui?
	 *
	 * @return bool
	 */
	if ( ! function_exists( 'mee_lang_ascolto_qui' ) ) {
		function mee_lang_ascolto_qui() {
			if ( function_exists( 'is_admin' ) && is_admin() ) {
				return false;
			}
			/* [5/11/2026] Interruttore in Impostazioni: acceso di serie, come prima. */
			if ( function_exists( 'get_option' ) && ! get_option( 'mee_lang_ascolto_attivo', 1 ) ) {
				return false;
			}
			if ( function_exists( 'is_feed' ) && is_feed() ) {
				return false;
			}
			return function_exists( 'is_singular' ) && is_singular();
		}
	}

	/**
	 * Aggiunge il pulsante e il piccolo lettore al contenuto.
	 *
	 * @param string $contenuto Il contenuto della pagina.
	 * @return string
	 */
	if ( ! function_exists( 'mee_lang_ascolto_nel_contenuto' ) ) {
		function mee_lang_ascolto_nel_contenuto( $contenuto ) {
			if ( ! mee_lang_ascolto_qui() || function_exists( 'is_amp_endpoint' ) ) {
				return $contenuto;
			}
			$lingua = function_exists( 'mee_lang_lingua_corrente' ) ? (string) mee_lang_lingua_corrente() : '';
			if ( '' === $lingua && function_exists( 'mee_lang_lingua_del_sito' ) ) {
				$lingua = (string) mee_lang_lingua_del_sito();
			}

			/* [5/11/2026] Ordine del titolare: un bottoncino piccolo a pillola, come «Luister» della NRC,
			   accanto al titolo della pagina (in home accanto al nome del sito). Qui nasce nascosto: lo
			   script lo sposta accanto al titolo; se un titolo non c'e', resta nascosto (mai dietro un video). */
			$icona  = '<svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 5 6 9H2v6h4l5 4V5z"/><path d="M15.5 8.5a5 5 0 0 1 0 7"/></svg>';
			$pezzo  = '<span class="mee-lang-ascolto" data-mee-lingua="' . esc_attr( $lingua ) . '" hidden>';
			$pezzo .= '<button type="button" class="mee-lang-ascolto-bottone" aria-pressed="false" aria-label="' . esc_attr__( 'Ascolta questa pagina', 'mee-lang' ) . '">';
			$pezzo .= $icona . '<span class="mee-lang-ascolto-testo">' . esc_html__( 'Ascolta', 'mee-lang' ) . '</span></button>';
			$pezzo .= '<span class="mee-lang-ascolto-stato" aria-live="polite"></span>';
			$pezzo .= '</span>';

			return $pezzo . $contenuto;
		}
		add_filter( 'the_content', 'mee_lang_ascolto_nel_contenuto', 20 );
	}

	/**
	 * Il lettore, poche righe: legge il testo del contenuto con la voce del
	 * browser. Senza JavaScript la pagina resta com'era (il bottone non fa
	 * niente e non rompe niente).
	 *
	 * @return void
	 */
	if ( ! function_exists( 'mee_lang_ascolto_stampa_script' ) ) {
		function mee_lang_ascolto_stampa_script() {
			/* [7/11/2026] Il revisore di wordpress.org: stili e script si caricano
			   con le funzioni di WordPress, non con <style> e <script> stampati a mano
			   (wp_register_style/script + wp_add_inline_style/script). Il codice e'
			   lo stesso: cambia solo il modo in cui arriva alla pagina. */
			mee_lang_ascolto_carica();
		}
		add_action( 'wp_footer', 'mee_lang_ascolto_stampa_script', 20 );
	}
}

/**
 * Registra e accoda lo stile e il lettore di «Ascolta questa pagina».
 *
 * [7/11/2026] wp_add_inline_style/wp_add_inline_script stampano il contenuto
 * nel punto giusto della pagina; le maniglie hanno indirizzo vuoto, quindi
 * WordPress non emette nessun <link> ne' <script src> in piu'.
 *
 * @return void
 */
if ( ! function_exists( 'mee_lang_ascolto_carica' ) ) {
	function mee_lang_ascolto_carica() {
		if ( ! mee_lang_ascolto_qui() ) {
			return;
		}
		if ( function_exists( 'wp_register_style' ) ) {
			wp_register_style( 'mee-lang-ascolto', false, array(), MEE_LANG_VERSION );
			wp_enqueue_style( 'mee-lang-ascolto' );
			wp_add_inline_style( 'mee-lang-ascolto', mee_lang_ascolto_css() );
		}
		if ( function_exists( 'wp_register_script' ) ) {
			wp_register_script( 'mee-lang-ascolto', false, array(), MEE_LANG_VERSION, true );
			wp_enqueue_script( 'mee-lang-ascolto' );
			wp_add_inline_script( 'mee-lang-ascolto', mee_lang_ascolto_js() );
		}
	}
}

/**
 * Il foglio di stile della pillola.
 *
 * @return string
 */
if ( ! function_exists( 'mee_lang_ascolto_css' ) ) {
	function mee_lang_ascolto_css() {
		return <<<'CSS'
.mee-lang-ascolto{display:inline-flex;vertical-align:middle;margin-left:.6em}
.mee-lang-ascolto-bottone{display:inline-flex;align-items:center;gap:6px;min-height:32px;padding:4px 12px;border:1px solid var(--mee-lang-accento,currentColor);border-radius:999px;background:transparent;color:inherit;font:inherit;font-size:14px;font-weight:400;line-height:1;letter-spacing:normal;text-transform:none;cursor:pointer;box-shadow:none;transition:background .25s cubic-bezier(.4,0,.2,1),box-shadow .25s cubic-bezier(.4,0,.2,1),transform .2s ease}
.mee-lang-ascolto-bottone:hover{background:color-mix(in srgb,currentColor 10%,transparent);box-shadow:0 4px 12px rgba(0,0,0,.08)}
.mee-lang-ascolto-bottone:focus-visible{background:color-mix(in srgb,currentColor 10%,transparent);outline:2px solid currentColor;outline-offset:2px}
.mee-lang-ascolto-bottone[aria-pressed="true"]{background:color-mix(in srgb,currentColor 12%,transparent)}
.mee-lang-ascolto-bottone[aria-pressed="true"] svg path:last-child{animation:mee-lang-wave 1.2s ease-in-out infinite;transform-origin:15.5px 11px}
@keyframes mee-lang-wave{0%,100%{opacity:.3;transform:scale(.95)}50%{opacity:1;transform:scale(1.1)}}
@media (prefers-reduced-motion:reduce){.mee-lang-ascolto-bottone[aria-pressed="true"] svg path:last-child{animation:none}}
.mee-lang-ascolto-stato{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
CSS;
	}
}

/**
 * Il lettore: legge il testo della pagina con la voce del browser.
 *
 * @return string
 */
if ( ! function_exists( 'mee_lang_ascolto_js' ) ) {
	function mee_lang_ascolto_js() {
		$js = <<<'JS'
(function () {
	var contenitori = document.querySelectorAll('.mee-lang-ascolto');
	if (!contenitori.length || !('speechSynthesis' in window)) { return; }
	/* Chrome da' l'elenco delle voci solo dopo la prima richiesta: si chiede subito, cosi' al clic c'e'. */
	window.speechSynthesis.getVoices();
	/* Accanto al titolo della pagina; in home, senza titolo, accanto al nome del sito. */
	var titolo = document.querySelector('main h1, article h1, .entry-title, .page-title') || document.querySelector('.site-title');
	Array.prototype.forEach.call(contenitori, function (scatola, i) {
		if (!titolo || i > 0) { return; }
		titolo.appendChild(scatola);
		scatola.hidden = false;
		var bottone = scatola.querySelector('.mee-lang-ascolto-bottone');
		var scritta = scatola.querySelector('.mee-lang-ascolto-testo');
		var stato = scatola.querySelector('.mee-lang-ascolto-stato');
		var ascolta = '__ASCOLTA__';
		var ferma = '__FERMA__';
		var lingua = scatola.getAttribute('data-mee-lingua') || 'it-IT';
		var parla = false;
		bottone.addEventListener('click', function () {
			if (parla) {
				window.speechSynthesis.cancel();
				parla = false;
				bottone.setAttribute('aria-pressed', 'false');
				scritta.textContent = ascolta;
				stato.textContent = '';
				return;
			}
			var testo = '';
			var contenuto = document.querySelector('.entry-content, .wp-block-post-content, main');
			if (contenuto) { testo = contenuto.innerText || contenuto.textContent || ''; }
			if (!testo.trim()) { stato.textContent = '__NESSUNO__'; return; }
			var voce = new SpeechSynthesisUtterance(testo.replace(/\s+/g, ' ').slice(0, 8000));
			/* Il codice della lingua da solo (en, nl) va bene al browser: prima diventava en-IT, nl-IT. */
			voce.lang = lingua;
			/* [5/11/2026] Ordine del titolare: la voce migliore che il browser ha per la lingua.
			   Prima le «Natural» di Edge (250+ voci in rete), poi le Google di Chrome, poi le Premium
			   ed Enhanced scaricate sul Mac; solo alla fine quella di serie, la piu' robotica. */
			var tutte = window.speechSynthesis.getVoices() || [];
			var base = String(lingua).toLowerCase().split('-')[0];
			var adatte = tutte.filter(function (v) { return String(v.lang || '').toLowerCase().split(/[-_]/)[0] === base; });
			var migliore = null;
			['natural', 'google', 'premium', 'enhanced'].some(function (parola) {
				migliore = adatte.filter(function (v) { return String(v.name || '').toLowerCase().indexOf(parola) !== -1; })[0] || null;
				return !!migliore;
			});
			if (migliore) { voce.voice = migliore; voce.lang = migliore.lang; }
			voce.rate = 1;
			voce.onend = function () { parla = false; bottone.setAttribute('aria-pressed', 'false'); scritta.textContent = ascolta; stato.textContent = ''; };
			window.speechSynthesis.cancel();
			window.speechSynthesis.speak(voce);
			parla = true;
			bottone.setAttribute('aria-pressed', 'true');
			scritta.textContent = ferma;
			stato.textContent = '__STO__';
		});
	});
})();
JS;

		return strtr(
			$js,
			array(
				'__ASCOLTA__'  => esc_js( __( 'Ascolta', 'mee-lang' ) ),
				'__FERMA__'    => esc_js( __( 'Ferma', 'mee-lang' ) ),
				'__NESSUNO__'  => esc_js( __( "Non c'e' testo da leggere in questa pagina.", 'mee-lang' ) ),
				'__STO__'      => esc_js( __( 'Sto leggendo. Premi di nuovo per fermarmi.', 'mee-lang' ) ),
			)
		);
	}
}
