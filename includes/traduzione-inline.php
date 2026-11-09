<?php
/**
 * mee-lang - tradurre la pagina sulla pagina, sotto ogni paragrafo.
 *
 * [26/10/2026] Ordine del titolare, parole sue: «voglio tradurre la pagina impaginata cosi': non
 * devi cambiare l'impaginazione, devi solo mettermi sotto ogni paragrafo una parte in cui si
 * traduce la parte, e deve essere formattata uguale a come e'. Sotto l'H1 ci metti un box con
 * l'H1 in italiano, sotto il paragrafo un box col paragrafo in italiano...»
 *
 * Come funziona: quando un amministratore guarda una COPIA tradotta sul sito, dopo ogni titolo e
 * ogni paragrafo compare un riquadro con lo stesso testo formattato allo stesso modo e, sotto, il
 * campo dove scrivere la traduzione. Il salvataggio usa lo stesso meccanismo gia' esistente
 * (admin-post.php, azione mee_lang_editor_salva), quindi non si duplica niente.
 *
 * Chi non e' amministratore non vede nulla: la pagina resta identica a prima.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'mee_lang_inline_attivo' ) ) {
	/**
	 * Si disegna solo dove serve: pagina singola, amministratore, copia tradotta.
	 *
	 * @return bool
	 */
	function mee_lang_inline_attivo() {
		if ( function_exists( 'is_admin' ) && is_admin() ) {
			return false;
		}
		if ( ! function_exists( 'is_singular' ) || ! is_singular() ) {
			return false;
		}
		if ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'edit_posts' ) ) {
			return false;
		}
		/* [9/11/2026] Ordine del titolare: MAI due lingue nella pagina pubblicata,
		   si' nell'editor. Quindi le finestre si vedono solo in anteprima o
		   quando si chiede esplicitamente la traduzione con ?mee_lang=1: chi
		   arriva dal sito pubblico (anche da loggato) non vede niente. */
		$in_anteprima = function_exists( 'is_preview' ) && is_preview();
		$chiesta = isset( $_GET['mee_lang'] ) && '1' === (string) $_GET['mee_lang']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- sola lettura, mostra o non mostra
		if ( ! $in_anteprima && ! $chiesta ) {
			return false;
		}
		$post_id = function_exists( 'get_the_ID' ) ? (int) get_the_ID() : 0;
		if ( $post_id <= 0 ) {
			return false;
		}
		$sito = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
		$sua  = function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( $post_id ) : '';
		return ( '' !== $sua && '' !== $sito && $sua !== $sito );
	}
}

if ( ! function_exists( 'mee_lang_inline_riquadro' ) ) {
	/**
	 * Un riquadro da mettere sotto un pezzo della pagina.
	 *
	 * @param string $chiave   La chiave del blocco (per il salvataggio).
	 * @param string $originale Il testo nella lingua di partenza.
	 * @return string HTML del riquadro.
	 */
	function mee_lang_inline_riquadro( $chiave, $originale ) {
		$post_id = (int) get_the_ID();
		$tradotto = function_exists( 'mee_lang_editor_tradotto' )
			? (string) mee_lang_editor_tradotto( $post_id, array( 'chiave' => $chiave, 'tipo' => 'contenuto' ) )
			: '';
		$nonce = wp_create_nonce( 'mee_lang_editor' );
		$base  = function_exists( 'mee_lang_base_id' ) ? (int) mee_lang_base_id( $post_id ) : $post_id;
		$da    = function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( $base ) : '';
		$a     = function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( $post_id ) : '';

		$html  = '<div class="mee-lang-inline" data-mee-lang-metabox data-base="' . esc_attr( (string) $base ) . '"';
		$html .= ' data-da="' . esc_attr( $da ) . '" data-a="' . esc_attr( $a ) . '" data-nonce="' . esc_attr( $nonce ) . '">';
		$html .= '<div class="mee-lang-inline-originale">' . wp_kses_post( $originale ) . '</div>';
		$html .= '<textarea data-mee-lang-blocco="' . esc_attr( $chiave ) . '" rows="3" placeholder="'
			. esc_attr__( 'Scrivi qui la traduzione', 'mee-lang' ) . '">' . esc_textarea( $tradotto ) . '</textarea>';
		$html .= '</div>';
		return $html;
	}
}

if ( ! function_exists( 'mee_lang_inline_contenuto' ) ) {
	/**
	 * Inserisce un riquadro dopo ogni titolo e ogni paragrafo del contenuto.
	 *
	 * @param string $contenuto Il contenuto della pagina.
	 * @return string Lo stesso contenuto, con i riquadri in mezzo.
	 */
	function mee_lang_inline_contenuto( $contenuto ) {
		if ( ! mee_lang_inline_attivo() ) {
			return $contenuto;
		}
		/* I blocchi si leggono dall'ORIGINALE, non dalla copia che si sta guardando: se no sotto
		   ogni paragrafo si vedrebbe la lingua sbagliata (verificato: l'italiano mostrava italiano). */
		$base_id = function_exists( 'mee_lang_base_id' ) ? (int) mee_lang_base_id( (int) get_the_ID() ) : (int) get_the_ID();
		$blocchi = function_exists( 'mee_lang_editor_blocchi' ) ? mee_lang_editor_blocchi( $base_id ) : array();
		if ( empty( $blocchi ) ) {
			return $contenuto;
		}
		/* Si consumano i blocchi di contenuto in ordine: il primo pezzo dopo il titolo e' il
		   primo paragrafo, e cosi' via. I blocchi che non sono 'contenuto' (titolo, riassunto)
		   si mettono in cima. */
		$da_usare = array();
		$cima     = '';
		foreach ( $blocchi as $blocco ) {
			if ( 'contenuto' === ( $blocco['tipo'] ?? '' ) ) {
				$da_usare[] = $blocco;
			} elseif ( 'titolo' !== ( $blocco['tipo'] ?? '' ) ) {
				$cima .= mee_lang_inline_riquadro( (string) ( $blocco['chiave'] ?? '' ), (string) ( $blocco['sorgente'] ?? '' ) );
			}
		}
		if ( empty( $da_usare ) ) {
			return $contenuto . $cima;
		}

		$indice = 0;
		$fuori  = preg_replace_callback(
			'#(<(p|h1|h2|h3|h4|h5|h6)\b[^>]*>.*?</\2>)#is',
			function ( $trovato ) use ( &$indice, $da_usare ) {
				$pezzo = $trovato[1];
				if ( ! isset( $da_usare[ $indice ] ) ) {
					return $pezzo;
				}
				$blocco = $da_usare[ $indice ];
				$indice++;
				return $pezzo . mee_lang_inline_riquadro( (string) ( $blocco['chiave'] ?? '' ), (string) ( $blocco['sorgente'] ?? '' ) );
			},
			$contenuto
		);
		if ( null === $fuori ) {
			return $contenuto;
		}
		return $cima . $fuori;
	}
}

if ( ! defined( 'MEE_LANG_INLINE' ) ) {
	define( 'MEE_LANG_INLINE', true );
	add_filter( 'the_content', 'mee_lang_inline_contenuto', 20 );
	add_action( 'wp_enqueue_scripts', function () {
		if ( ! mee_lang_inline_attivo() ) {
			return;
		}
		wp_enqueue_script( 'mee-lang-editor-metabox', mee_lang_url_asset( 'assets/js/editor-metabox.js' ), array(), mee_lang_versione(), true );
		wp_enqueue_style( 'mee-lang-selettore', mee_lang_url_asset( 'assets/css/selettore.css' ), array(), mee_lang_versione() );
	} );
}
