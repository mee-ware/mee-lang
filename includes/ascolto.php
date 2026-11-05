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

			$pezzo  = '<div class="mee-lang-ascolto" data-mee-lingua="' . esc_attr( $lingua ) . '">';
			$pezzo .= '<button type="button" class="mee-lang-ascolto-bottone" aria-pressed="false">';
			$pezzo .= esc_html__( 'Ascolta questa pagina', 'mee-lang' ) . '</button>';
			$pezzo .= '<span class="mee-lang-ascolto-stato" aria-live="polite"></span>';
			$pezzo .= '</div>';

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
			if ( ! mee_lang_ascolto_qui() ) {
				return;
			}
			?>
<script>
(function () {
	var contenitori = document.querySelectorAll('.mee-lang-ascolto');
	if (!contenitori.length || !('speechSynthesis' in window)) { return; }
	Array.prototype.forEach.call(contenitori, function (scatola) {
		var bottone = scatola.querySelector('.mee-lang-ascolto-bottone');
		var stato = scatola.querySelector('.mee-lang-ascolto-stato');
		var lingua = scatola.getAttribute('data-mee-lingua') || 'it-IT';
		var parla = false;
		bottone.addEventListener('click', function () {
			if (parla) {
				window.speechSynthesis.cancel();
				parla = false;
				bottone.setAttribute('aria-pressed', 'false');
				stato.textContent = '';
				return;
			}
			var testo = '';
			var contenuto = document.querySelector('.entry-content, .wp-block-post-content, main');
			if (contenuto) { testo = contenuto.innerText || contenuto.textContent || ''; }
			if (!testo.trim()) { stato.textContent = '<?php echo esc_js( __( "Non c'è testo da leggere in questa pagina.", 'mee-lang' ) ); ?>'; return; }
			var voce = new SpeechSynthesisUtterance(testo.replace(/\s+/g, ' ').slice(0, 8000));
			voce.lang = lingua.indexOf('-') > 0 ? lingua : lingua + '-IT';
			voce.rate = 1;
			voce.onend = function () { parla = false; bottone.setAttribute('aria-pressed', 'false'); stato.textContent = ''; };
			window.speechSynthesis.cancel();
			window.speechSynthesis.speak(voce);
			parla = true;
			bottone.setAttribute('aria-pressed', 'true');
			stato.textContent = '<?php echo esc_js( __("Sto leggendo. Premi di nuovo per fermarmi.", 'mee-lang' ) ); ?>';
		});
	});
})();
</script>
			<?php
		}
		add_action( 'wp_footer', 'mee_lang_ascolto_stampa_script', 20 );
	}
}
