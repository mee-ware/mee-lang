<?php
/**
 * mee-lang - il selettore di lingua con le bandierine.
 *
 * [9/10/2026] E' il pezzo che il titolare ha chiesto per il menu del sito: una
 * bandierina col nome della lingua, clicchi e si apre LA STESSA pagina in quella
 * lingua. Sul sito con una lingua sola il selettore NON si disegna: un menu'
 * con una voce sola e' rumore, non una scelta.
 *
 * La differenza con WPML, detta in una riga: WPML ti da' una finestra sola e ti
 * fa copiare e incollare fuori; qui ogni voce e' un indirizzo vero, servito dal
 * server, con `hreflang` e `lang` addosso - cosi' Google e i crawler degli LLM
 * lo leggono senza eseguire JavaScript.
 *
 * Le bandierine sono EMOJI, non immagini: zero richieste di rete, zero file da
 * spedire, e la bandiera sbagliata e' peggio di nessuna bandiera (un codice che
 * non conosciamo torna stringa vuota, vedi mee_lang_selettore_bandiera()).
 *
 * Frasi: l'etichetta `aria-label` e' "Scegli la lingua", la formula che usano
 * WPML ("Choose language") e Weglot ("Language switcher") nella loro forma
 * italiana. Non e' inventata.
 *
 * Regole dure: funzioni procedurali con prefisso mee_lang_, commenti in
 * italiano, niente classi, nessuna chiamata di rete, nessuna soppressione dei
 * filtri di WordPress, ogni scrittura gia' sanificata da chi la produce e qui
 * solo escaping.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * La tabella delle bandierine: codice lingua => emoji della bandiera.
 *
 * Ci sono SOLO le lingue che hanno una bandiera vera. Il catalano, il cinese
 * tradizionale, l'estone regionale e simili non ne hanno una propria: meglio
 * niente che la bandiera di un altro paese (una bandiera sbagliata offende, una
 * mancante no).
 *
 * Il filtro `mee_lang_selettore_bandiere` serve a chi vuole cambiare una
 * bandiera senza aspettare una versione nuova del plugin.
 *
 * @return array codice => emoji.
 */
if ( ! function_exists( 'mee_lang_selettore_bandiere' ) ) {
	function mee_lang_selettore_bandiere() {
		$bandiere = array(
			'ar'      => "\xF0\x9F\x87\xB8\xF0\x9F\x87\xA6", // Arabia Saudita
			'bg'      => "\xF0\x9F\x87\xA7\xF0\x9F\x87\xAC", // Bulgaria
			'cs'      => "\xF0\x9F\x87\xA8\xF0\x9F\x87\xBF", // Cechia
			'da'      => "\xF0\x9F\x87\xA9\xF0\x9F\x87\xB0", // Danimarca
			'de'      => "\xF0\x9F\x87\xA9\xF0\x9F\x87\xAA", // Germania
			'el'      => "\xF0\x9F\x87\xAC\xF0\x9F\x87\xB7", // Grecia
			'en'      => "\xF0\x9F\x87\xAC\xF0\x9F\x87\xA7", // Regno Unito
			'es'      => "\xF0\x9F\x87\xAA\xF0\x9F\x87\xB8", // Spagna
			'et'      => "\xF0\x9F\x87\xAA\xF0\x9F\x87\xAA", // Estonia
			'fi'      => "\xF0\x9F\x87\xAB\xF0\x9F\x87\xAE", // Finlandia
			'fr'      => "\xF0\x9F\x87\xAB\xF0\x9F\x87\xB7", // Francia
			'he'      => "\xF0\x9F\x87\xAE\xF0\x9F\x87\xB1", // Israele
			'hr'      => "\xF0\x9F\x87\xAD\xF0\x9F\x87\xB7", // Croazia
			'hu'      => "\xF0\x9F\x87\xAD\xF0\x9F\x87\xBA", // Ungheria
			'id'      => "\xF0\x9F\x87\xAE\xF0\x9F\x87\xA9", // Indonesia
			'it'      => "\xF0\x9F\x87\xAE\xF0\x9F\x87\xB9", // Italia
			'ja'      => "\xF0\x9F\x87\xAF\xF0\x9F\x87\xB5", // Giappone
			'ko'      => "\xF0\x9F\x87\xB0\xF0\x9F\x87\xB7", // Corea del Sud
			'lt'      => "\xF0\x9F\x87\xB1\xF0\x9F\x87\xB9", // Lituania
			'lv'      => "\xF0\x9F\x87\xB1\xF0\x9F\x87\xBB", // Lettonia
			'nl'      => "\xF0\x9F\x87\xB3\xF0\x9F\x87\xB1", // Paesi Bassi
			'no'      => "\xF0\x9F\x87\xB3\xF0\x9F\x87\xB4", // Norvegia
			'pl'      => "\xF0\x9F\x87\xB5\xF0\x9F\x87\xB1", // Polonia
			'pt'      => "\xF0\x9F\x87\xB5\xF0\x9F\x87\xB9", // Portogallo
			'pt-br'   => "\xF0\x9F\x87\xA7\xF0\x9F\x87\xB7", // Brasile
			'ro'      => "\xF0\x9F\x87\xB7\xF0\x9F\x87\xB4", // Romania
			'ru'      => "\xF0\x9F\x87\xB7\xF0\x9F\x87\xBA", // Russia
			'sk'      => "\xF0\x9F\x87\xB8\xF0\x9F\x87\xB0", // Slovacchia
			'sl'      => "\xF0\x9F\x87\xB8\xF0\x9F\x87\xAE", // Slovenia
			'sv'      => "\xF0\x9F\x87\xB8\xF0\x9F\x87\xAA", // Svezia
			'tr'      => "\xF0\x9F\x87\xB9\xF0\x9F\x87\xB7", // Turchia
			'uk'      => "\xF0\x9F\x87\xBA\xF0\x9F\x87\xA6", // Ucraina
			'zh'      => "\xF0\x9F\x87\xA8\xF0\x9F\x87\xB3", // Cina
			'zh-hans' => "\xF0\x9F\x87\xA8\xF0\x9F\x87\xB3", // Cina (semplificato)
		);

		/**
		 * Filtro: l'elenco delle bandierine.
		 *
		 * @param array $bandiere codice lingua => emoji.
		 */
		return (array) apply_filters( 'mee_lang_selettore_bandiere', $bandiere );
	}
}

/**
 * La bandiera di una lingua (stringa vuota se non la conosciamo).
 *
 * Per una variante regionale non in elenco si prova la lingua madre
 * (`pt-pt` -> `pt`), ma SOLO se la variante non ha una sua voce: `pt-br` ha la
 * sua bandiera e non deve diventare il Portogallo.
 *
 * @param string $codice Codice lingua.
 * @return string L'emoji, o stringa vuota.
 */
if ( ! function_exists( 'mee_lang_selettore_bandiera' ) ) {
	function mee_lang_selettore_bandiera( $codice ) {
		$codice = strtolower( trim( (string) $codice ) );
		if ( '' === $codice ) {
			return '';
		}

		$bandiere = mee_lang_selettore_bandiere();
		if ( isset( $bandiere[ $codice ] ) ) {
			return (string) $bandiere[ $codice ];
		}

		$madre = explode( '-', $codice );
		if ( isset( $madre[0], $bandiere[ $madre[0] ] ) ) {
			return (string) $bandiere[ $madre[0] ];
		}

		return '';
	}
}

/**
 * Le voci del selettore per UNA pagina: solo le lingue che hanno davvero un
 * indirizzo.
 *
 * Non si offrono lingue che non hanno la traduzione di QUESTA pagina: sarebbe
 * un link che porta a casa, cioe' la cosa che fa impazzire chi naviga un sito
 * multilingua.
 *
 * Meno di due voci = nessuna scelta da fare = elenco vuoto (chi chiama decide
 * di non disegnare niente).
 *
 * @param int $post_id Il post che si sta guardando (0 = quello corrente).
 * @return array Elenco di voci pronte per il disegno.
 */
if ( ! function_exists( 'mee_lang_selettore_voci' ) ) {
	function mee_lang_selettore_voci( $post_id = 0 ) {
		$post_id = (int) $post_id;
		if ( $post_id <= 0 && function_exists( 'mee_lang_post_corrente_id' ) ) {
			$post_id = (int) mee_lang_post_corrente_id();
		}
		if ( $post_id <= 0 || ! function_exists( 'mee_lang_links_traduzioni' ) ) {
			return array();
		}

		$links = mee_lang_links_traduzioni( $post_id );
		if ( ! is_array( $links ) || count( $links ) < 2 ) {
			return array();
		}

		$attiva = function_exists( 'mee_lang_lingua_corrente' ) ? strtolower( trim( (string) mee_lang_lingua_corrente() ) ) : '';

		$voci = array();
		foreach ( $links as $codice => $url ) {
			$codice = strtolower( trim( (string) $codice ) );
			if ( '' === $codice || ! is_string( $url ) || '' === $url ) {
				continue;
			}

			$nome = function_exists( 'mee_lang_nome_nativo' ) ? (string) mee_lang_nome_nativo( $codice ) : '';
			if ( '' === $nome ) {
				$nome = strtoupper( $codice );
			}

			$voci[] = array(
				'codice'   => $codice,
				'nome'     => $nome,
				'bandiera' => mee_lang_selettore_bandiera( $codice ),
				'url'      => $url,
				'attiva'   => ( $codice === $attiva ),
			);
		}

		return $voci;
	}
}

/**
 * L'HTML del selettore, pronto da stampare.
 *
 * La lingua attiva NON e' un link (non si clicca la pagina in cui si e' gia')
 * e porta `aria-current="true"`: chi usa un lettore di schermo sa dove si
 * trova. Le altre sono link veri, con `hreflang` e `lang` addosso.
 *
 * Con meno di due lingue torna stringa vuota: mai un menu' con una voce sola.
 *
 * @param int $post_id Il post che si sta guardando (0 = quello corrente).
 * @return string L'HTML, o stringa vuota.
 */
if ( ! function_exists( 'mee_lang_selettore' ) ) {
	function mee_lang_selettore( $post_id = 0 ) {
		$voci = mee_lang_selettore_voci( $post_id );
		if ( count( $voci ) < 2 ) {
			return '';
		}

		$html = '<nav class="mee-lang-selettore" aria-label="' . esc_attr__( 'Scegli la lingua', 'mee-lang' ) . '">';
		$html .= '<ul class="mee-lang-selettore-elenco">';

		foreach ( $voci as $voce ) {
			$bandiera = '';
			if ( '' !== (string) $voce['bandiera'] ) {
				/* aria-hidden: la bandiera e' un ornamento, il nome della lingua
				   e' l'informazione. Un lettore di schermo che legge "bandiera
				   dell'Italia" prima di "Italiano" e' rumore. */
				$bandiera = '<span class="mee-lang-bandiera" aria-hidden="true">' . esc_html( (string) $voce['bandiera'] ) . '</span> ';
			}

			if ( ! empty( $voce['attiva'] ) ) {
				$html .= '<li class="mee-lang-voce mee-lang-voce-attiva">' . $bandiera
					. '<span class="mee-lang-nome-lingua" aria-current="true">' . esc_html( (string) $voce['nome'] ) . '</span></li>';
				continue;
			}

			$html .= '<li class="mee-lang-voce">' . $bandiera
				. '<a href="' . esc_url( (string) $voce['url'] ) . '"'
				. ' hreflang="' . esc_attr( (string) $voce['codice'] ) . '"'
				. ' lang="' . esc_attr( (string) $voce['codice'] ) . '">'
				. esc_html( (string) $voce['nome'] ) . '</a></li>';
		}

		$html .= '</ul></nav>';

		return $html;
	}
}

/**
 * Lo shortcode `[mee_lang_lingue]`: il selettore dove lo si vuole mettere.
 *
 * Serve a chi non vuole (o non puo') appenderlo al menu': si mette lo
 * shortcode in un blocco, in un widget o nel piè di pagina, e il selettore
 * compare la'. Con una lingua sola torna stringa vuota, come il resto.
 */
if ( ! function_exists( 'mee_lang_selettore_shortcode' ) ) {
	function mee_lang_selettore_shortcode() {
		return mee_lang_selettore();
	}
}

/**
 * Appende il selettore in fondo al menu' del tema.
 *
 * Gira SOLO se l'interruttore nelle Impostazioni e' acceso: un plugin che si
 * mette nel menu' di un sito senza chiedere e' un plugin che viene disattivato.
 * Nel pannello di WordPress non fa niente (li' i menu' sono un'altra cosa).
 *
 * @param string $items Le voci del menu' gia' pronte.
 * @param mixed  $args  Gli argomenti del menu' (non li usiamo).
 * @return string Le voci, con il selettore in fondo se e' il caso.
 */
if ( ! function_exists( 'mee_lang_selettore_nel_menu' ) ) {
	function mee_lang_selettore_nel_menu( $items, $args = null ) {
		if ( function_exists( 'is_admin' ) && is_admin() ) {
			return $items;
		}
		if ( ! get_option( 'mee_lang_selettore_nel_menu', 0 ) ) {
			return $items;
		}

		$html = mee_lang_selettore();
		if ( '' === $html ) {
			return $items;
		}

		return (string) $items . $html;
	}
}

if ( ! defined( 'MEE_LANG_SELETTORE' ) ) {
	define( 'MEE_LANG_SELETTORE', true );

	add_shortcode( 'mee_lang_lingue', 'mee_lang_selettore_shortcode' );
	add_filter( 'wp_nav_menu_items', 'mee_lang_selettore_nel_menu', 10, 2 );
}
