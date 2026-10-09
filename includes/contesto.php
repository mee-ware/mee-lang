<?php
/**
 * mee-lang - il CONTESTO VISIVO della stanza per tradurre a mano.
 *
 * [9/10/2026] Il difetto: nella stanza per tradurre c'era il testo e basta.
 * Chi traduce davvero lo ha detto chiaro - "the ideal thing would be to have a
 * visual context for the text" (studio controllato Lilt + Universita' di
 * Zurigo/Edimburgo, arXiv 2011.05978): senza vedere la pagina, la frase
 * "Prenota il tuo tavolo" si traduce allo stesso modo in un pulsante, in un
 * titolo e in una nota in fondo. Con la foto accanto, no. Il titolare l'ha
 * visto subito: "non vedo la parte dove c'e' la foto che si puo' mettere e
 * togliere".
 *
 * Questo file fa due cose sole:
 *  1. mee_lang_contesto_foto(): l'elenco delle foto della pagina (immagine in
 *     evidenza + immagini dentro il contenuto, senza doppioni);
 *  2. mee_lang_contesto_html(): l'aside pronto da stampare, con le miniature,
 *     il link "Apri la pagina" e il bottone per nascondere le foto e allargare
 *     la finestra di scrittura.
 *
 * Regole dure di questo file:
 * - niente classi, solo funzioni con il prefisso mee_lang_, ognuna dentro la
 *   sua guardia function_exists (si carica anche con mezzo plugin);
 * - niente parser DOM per leggere le immagini del contenuto: su alcuni hosting
 *   la classe di PHP non c'e' e la stanza morirebbe in silenzio. Si usa una
 *   espressione regolare, che c'e' sempre;
 * - meglio NIENTE che una colonna vuota: se non c'e' nessuna foto E non c'e'
 *   nemmeno un indirizzo, l'HTML e' stringa vuota.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'mee_lang_contesto_quante' ) ) {
	/**
	 * Quante foto mostrare al massimo nella colonna del contesto.
	 *
	 * Dodici: sono un contesto, non una galleria. Chi ne vuole un altro numero
	 * lo dice dal filtro, senza aspettare una versione nuova del plugin.
	 *
	 * @return int Numero di foto (fra 0 e 50).
	 */
	function mee_lang_contesto_quante() {
		$quante = 12;
		if ( function_exists( 'apply_filters' ) ) {
			$quante = (int) apply_filters( 'mee_lang_contesto_quante', $quante );
		}
		if ( $quante < 0 ) {
			$quante = 0;
		}
		if ( $quante > 50 ) {
			$quante = 50;
		}
		return $quante;
	}
}

if ( ! function_exists( 'mee_lang_contesto_voce_da_id' ) ) {
	/**
	 * Una voce dell'elenco a partire dall'ID di un allegato.
	 *
	 * 'anteprima' e' la miniatura 'medium' se WordPress sa darla, altrimenti la
	 * foto stessa: meglio una foto pesante che un riquadro vuoto.
	 *
	 * @param int    $id          ID dell'allegato.
	 * @param string $alt_ripiego Alt da usare se l'allegato non ne ha uno.
	 * @return array Voce array( 'id', 'url', 'anteprima', 'alt' ).
	 */
	function mee_lang_contesto_voce_da_id( $id, $alt_ripiego = '' ) {
		$id = (int) $id;
		if ( $id <= 0 ) {
			return array(
				'id'       => 0,
				'url'      => '',
				'anteprima' => '',
				'alt'      => (string) $alt_ripiego,
			);
		}

		$url = function_exists( 'wp_get_attachment_url' ) ? (string) wp_get_attachment_url( $id ) : '';

		$anteprima = $url;
		if ( function_exists( 'wp_get_attachment_image_url' ) ) {
			$media = (string) wp_get_attachment_image_url( $id, 'medium' );
			if ( '' !== $media ) {
				$anteprima = $media;
			}
		}

		$alt = '';
		if ( function_exists( 'get_post_meta' ) ) {
			$alt = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
		}
		if ( '' === trim( $alt ) ) {
			$alt = (string) $alt_ripiego;
		}

		return array(
			'id'       => $id,
			'url'      => $url,
			'anteprima' => $anteprima,
			'alt'      => $alt,
		);
	}
}

if ( ! function_exists( 'mee_lang_contesto_foto' ) ) {
	/**
	 * Le foto della pagina, nell'ordine in cui si vedono.
	 *
	 * Prima l'immagine in evidenza, poi le immagini dentro il contenuto. Lo
	 * stesso indirizzo due volte e' una foto sola: nella colonna del contesto
	 * un doppione e' solo rumore.
	 *
	 * @param int $post_id Il post della lingua di partenza.
	 * @return array Elenco di voci array( 'id', 'url', 'anteprima', 'alt' ).
	 */
	function mee_lang_contesto_foto( $post_id ) {
		$post_id = (int) $post_id;
		if ( $post_id <= 0 || ! function_exists( 'get_post' ) ) {
			return array();
		}

		$post = get_post( $post_id );
		if ( ! is_object( $post ) ) {
			return array();
		}

		$quante = mee_lang_contesto_quante();
		if ( $quante < 1 ) {
			return array();
		}

		$foto  = array();
		$visti = array();

		/* 1. L'immagine in evidenza: get_post_thumbnail_id se c'e', altrimenti
		      il campo '_thumbnail_id' letto a mano. */
		$evidenza = 0;
		if ( function_exists( 'get_post_thumbnail_id' ) ) {
			$evidenza = (int) get_post_thumbnail_id( $post_id );
		}
		if ( $evidenza <= 0 && function_exists( 'get_post_meta' ) ) {
			$evidenza = (int) get_post_meta( $post_id, '_thumbnail_id', true );
		}
		if ( $evidenza > 0 ) {
			$voce = mee_lang_contesto_voce_da_id( $evidenza, '' );
			if ( '' !== $voce['url'] && ! isset( $visti[ $voce['url'] ] ) ) {
				$visti[ $voce['url'] ] = true;
				$foto[]                = $voce;
			}
		}

		/* 2. Le immagini dentro il contenuto. Espressione regolare, NON
		      DOMDocument: su alcuni hosting la classe non c'e'. */
		$contenuto = isset( $post->post_content ) ? (string) $post->post_content : '';
		if ( '' !== $contenuto && false !== stripos( $contenuto, '<img' ) ) {
			$tag = array();
			if ( preg_match_all( '/<img\b[^>]*>/i', $contenuto, $tag ) ) {
				foreach ( $tag[0] as $pezzo ) {
					$url = '';
					$alt = '';
					$m   = array();
					if ( preg_match( '/\bsrc\s*=\s*["\']([^"\']+)["\']/i', $pezzo, $m ) ) {
						$url = trim( (string) $m[1] );
					}
					if ( '' === $url || isset( $visti[ $url ] ) ) {
						continue;
					}
					$visti[ $url ] = true;

					$m2 = array();
					if ( preg_match( '/\balt\s*=\s*["\']([^"\']*)["\']/i', $pezzo, $m2 ) ) {
						$alt = (string) $m2[1];
					}

					$id = 0;
					if ( function_exists( 'attachment_url_to_postid' ) ) {
						$id = (int) attachment_url_to_postid( $url );
					}

					if ( $id > 0 ) {
						$voce = mee_lang_contesto_voce_da_id( $id, $alt );
						if ( '' === $voce['url'] ) {
							$voce['url']       = $url;
							$voce['anteprima'] = $url;
						}
					} else {
						$voce = array(
							'id'       => 0,
							'url'      => $url,
							'anteprima' => $url,
							'alt'      => $alt,
						);
					}
					$foto[] = $voce;
				}
			}
		}

		if ( count( $foto ) > $quante ) {
			$foto = array_slice( $foto, 0, $quante );
		}

		return $foto;
	}
}

if ( ! function_exists( 'mee_lang_contesto_html' ) ) {
	/**
	 * L'HTML della colonna del contesto, pronto da stampare.
	 *
	 * Se non c'e' nessuna foto E non c'e' nemmeno un indirizzo si torna stringa
	 * VUOTA: meglio niente che una colonna vuota accanto al testo. Se invece la
	 * pagina esiste, l'aside si disegna lo stesso col solo link - onesto: il
	 * contesto, quando non ci sono foto, e' la pagina.
	 *
	 * @param int $post_id Il post della lingua di partenza.
	 * @return string HTML, o stringa vuota.
	 */
	function mee_lang_contesto_html( $post_id ) {
		$post_id = (int) $post_id;
		$foto    = mee_lang_contesto_foto( $post_id );

		$link = '';
		if ( $post_id > 0 && function_exists( 'get_permalink' ) ) {
			$link = (string) get_permalink( $post_id );
		}

		if ( empty( $foto ) && '' === $link ) {
			return '';
		}

		$titolo   = __( 'Contesto visivo', 'mee-lang' );
		$apri     = __( 'Apri la pagina', 'mee-lang' );
		$nascondi = __( 'Nascondi le foto', 'mee-lang' );
		$mostra   = __( 'Mostra le foto', 'mee-lang' );

		$html  = '<aside class="mee-lang-contesto" id="mee-lang-contesto" aria-label="' . esc_attr( $titolo ) . '">';
		$html .= '<p class="mee-lang-contesto-titolo">' . esc_html( $titolo ) . '</p>';

		if ( ! empty( $foto ) ) {
			$html .= '<ul class="mee-lang-contesto-foto">';
			foreach ( $foto as $una ) {
				if ( ! is_array( $una ) ) {
					continue;
				}
				$url = isset( $una['anteprima'] ) ? (string) $una['anteprima'] : '';
				if ( '' === $url && isset( $una['url'] ) ) {
					$url = (string) $una['url'];
				}
				if ( '' === $url ) {
					continue;
				}
				$alt   = isset( $una['alt'] ) ? (string) $una['alt'] : '';
				$html .= '<li class="mee-lang-contesto-foto-una">';
				$html .= '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" decoding="async" />';
				$html .= '</li>';
			}
			$html .= '</ul>';
		}

		if ( '' !== $link ) {
			$html .= '<p class="mee-lang-contesto-apri">';
			$html .= '<a href="' . esc_url( $link ) . '" target="_blank" rel="noopener">' . esc_html( $apri ) . '</a>';
			$html .= '</p>';
		}

		/* Il bottone NON e' di tipo submit: sta dentro il modulo della stanza e
		   non deve far partire il salvataggio quando lo si clicca. */
		$html .= '<p class="mee-lang-contesto-nascondi">';
		$html .= '<button type="button" id="mee-lang-foto-nascondi" class="button mee-lang-bottone"';
		$html .= ' aria-pressed="false" aria-controls="mee-lang-contesto"';
		$html .= ' data-etichetta-nascondi="' . esc_attr( $nascondi ) . '"';
		$html .= ' data-etichetta-mostra="' . esc_attr( $mostra ) . '">';
		$html .= esc_html( $nascondi );
		$html .= '</button>';
		$html .= '</p>';

		$html .= '</aside>';

		return $html;
	}
}
