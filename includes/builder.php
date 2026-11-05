<?php
/**
 * mee-lang - IL TESTO DENTRO GLI ALTRI PAGE BUILDER.
 *
 * Elementor ha il suo modulo (elementor.php). Gli altri builder salvano il
 * contenuto in modi simili: un post meta con JSON o un array serializzato, con
 * campi di testo riconoscibili. Qui c'e' la parte comune, in una tavola dei
 * builder: chiave del meta, formato, campi di testo.
 *
 * Coperti: BeTheme (Muffin Builder), Bricks, Breakdance, Oxygen, SiteOrigin.
 * Contenuto in shortcode: Divi e WPBakery, che stanno nel contenuto della
 * pagina e si trattano a parte (mee_lang_builder_traduci_shortcode).
 *
 * Regole: si toccano SOLO i campi di testo; JSON e serializzato si leggono e
 * si riscrivono con le funzioni loro; se qualcosa non torna non si scrive.
 * Base: i moduli scritti da Beam in design/beam-builder, ridotti a una tavola
 * perche' il codice duplicato dodici volte non si mantiene.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'MEE_LANG_BUILDER' ) ) {
	define( 'MEE_LANG_BUILDER', true );

	/**
	 * La tavola dei builder: chiave del meta => formato e campi di testo.
	 *
	 * @return array
	 */
	if ( ! function_exists( 'mee_lang_builder_tavola' ) ) {
		function mee_lang_builder_tavola() {
			$campi = array( 'title', 'content', 'text', 'subtitle', 'description', 'caption', 'heading', 'editor' );

			return array(
				'mfn-page-items'    => array( 'formato' => 'serializzato', 'campi' => $campi ),
				'bricks_data'       => array( 'formato' => 'serializzato', 'campi' => $campi ),
				'_breakdance_data'  => array( 'formato' => 'json', 'campi' => $campi ),
				'_oxygen_data'      => array( 'formato' => 'json', 'campi' => $campi ),
				'panels_data'       => array( 'formato' => 'serializzato', 'campi' => $campi ),
			);
		}
	}

	/**
	 * Un valore e' testo da tradurre? Le stesse guardie di Elementor.
	 *
	 * @param string $valore Valore del campo.
	 * @return bool
	 */
	if ( ! function_exists( 'mee_lang_builder_e_testo' ) ) {
		function mee_lang_builder_e_testo( $valore ) {
			if ( function_exists( 'mee_lang_elementor_non_testo' ) ) {
				return ! mee_lang_elementor_non_testo( $valore );
			}
			$valore = trim( (string) $valore );

			return '' !== $valore && false === strpos( $valore, '://' );
		}
	}

	/**
	 * Traduce i campi di testo dentro un albero (array) e torna l'albero.
	 *
	 * @param array  $nodo  Nodo.
	 * @param array  $campi Nomi dei campi di testo.
	 * @param string $da    Lingua di partenza.
	 * @param string $a     Lingua di arrivo.
	 * @param int    $prof  Profondita'.
	 * @return array
	 */
	if ( ! function_exists( 'mee_lang_builder_albero' ) ) {
		function mee_lang_builder_albero( $nodo, $campi, $da, $a, $prof = 0 ) {
			if ( ! is_array( $nodo ) || $prof > 20 || ! function_exists( 'mee_lang_traduci_testo' ) ) {
				return $nodo;
			}
			foreach ( $nodo as $chiave => $valore ) {
				if ( is_array( $valore ) ) {
					$nodo[ $chiave ] = mee_lang_builder_albero( $valore, $campi, $da, $a, $prof + 1 );
					continue;
				}
				if ( ! is_string( $valore ) || ! in_array( (string) $chiave, $campi, true ) || ! mee_lang_builder_e_testo( $valore ) ) {
					continue;
				}
				$tradotto = mee_lang_traduci_testo( $valore, (string) $da, (string) $a );
				if ( is_string( $tradotto ) && '' !== trim( $tradotto ) && $tradotto !== $valore ) {
					$nodo[ $chiave ] = $tradotto;
				}
			}

			return $nodo;
		}
	}

	/**
	 * Traduce i testi degli shortcode di Divi e WPBakery dentro il contenuto.
	 * Si sostituisce solo il testo FRA i tag, mai gli attributi.
	 *
	 * @param string $contenuto Contenuto della copia.
	 * @param string $da        Lingua di partenza.
	 * @param string $a         Lingua di arrivo.
	 * @return string
	 */
	if ( ! function_exists( 'mee_lang_builder_shortcode' ) ) {
		function mee_lang_builder_shortcode( $contenuto, $da, $a ) {
			$contenuto = (string) $contenuto;
			if ( '' === trim( $contenuto ) || ! function_exists( 'mee_lang_traduci_testo' ) ) {
				return $contenuto;
			}
			$tag = array( 'vc_column_text', 'vc_custom_heading', 'et_pb_text', 'et_pb_blurb' );
			foreach ( $tag as $nome ) {
				$schema = '/\[' . preg_quote( $nome, '/' ) . '([^\]]*)\](.*?)\[\/' . preg_quote( $nome, '/' ) . '\]/s';
				$contenuto = preg_replace_callback(
					$schema,
					static function ( $trovato ) use ( $da, $a, $nome ) {
						$interno = (string) $trovato[2];
						if ( '' === trim( $interno ) ) {
							return $trovato[0];
						}
						$tradotto = mee_lang_traduci_testo( $interno, $da, $a );
						if ( ! is_string( $tradotto ) || '' === trim( $tradotto ) ) {
							$tradotto = $interno;
						}

						return '[' . $nome . $trovato[1] . ']' . $tradotto . '[/' . $nome . ']';
					},
					$contenuto
				);
			}

			return (string) $contenuto;
		}
	}

	/**
	 * Traduce i meta dei builder della copia (quelli che ci sono).
	 *
	 * @param int    $post_id ID della copia.
	 * @param string $da      Lingua di partenza.
	 * @param string $a       Lingua di arrivo.
	 * @return int Quanti meta sono stati riscritti.
	 */
	if ( ! function_exists( 'mee_lang_builder_traduci_post' ) ) {
		function mee_lang_builder_traduci_post( $post_id, $da, $a ) {
			$post_id = (int) $post_id;
			$da      = (string) $da;
			$a       = (string) $a;
			if ( $post_id <= 0 || '' === $da || '' === $a || $da === $a ) {
				return 0;
			}
			$fatti = 0;
			foreach ( mee_lang_builder_tavola() as $meta => $dati ) {
				$valore = get_post_meta( $post_id, (string) $meta, true );
				/* [5/11/2026] Bricks e SiteOrigin salvano un array: WordPress lo restituisce gia'
				   spacchettato, e prima si saltava in silenzio (mai tradotto). Si traduce l'array e
				   si riscrive array, WordPress lo impacchetta come prima. */
				if ( is_array( $valore ) && 'json' !== $dati['formato'] ) {
					$tradotto = mee_lang_builder_albero( $valore, (array) $dati['campi'], $da, $a );
					if ( $tradotto !== $valore ) {
						update_post_meta( $post_id, (string) $meta, wp_slash( $tradotto ) );
						$fatti++;
					}
					continue;
				}
				if ( ! is_string( $valore ) || strlen( $valore ) < 20 ) {
					continue;
				}
				$albero = 'json' === $dati['formato'] ? json_decode( $valore, true ) : maybe_unserialize( $valore );
				if ( ! is_array( $albero ) ) {
					continue;
				}
				$tradotto = mee_lang_builder_albero( $albero, (array) $dati['campi'], $da, $a );
				if ( $tradotto === $albero ) {
					continue;
				}
				$nuovo = 'json' === $dati['formato'] ? wp_json_encode( $tradotto ) : serialize( $tradotto ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- si riscrive lo stesso formato del builder
				if ( ! is_string( $nuovo ) || '' === $nuovo || $nuovo === $valore ) {
					continue;
				}
				update_post_meta( $post_id, (string) $meta, wp_slash( $nuovo ) );
				$fatti++;
			}

			return $fatti;
		}
	}

	/**
	 * Quando nasce una copia: meta dei builder e shortcode di Divi/WPBakery.
	 *
	 * @param int    $nuovo_id ID della copia.
	 * @param int    $post_id  ID dell'originale.
	 * @param string $lingua   Lingua di arrivo.
	 * @return void
	 */
	if ( ! function_exists( 'mee_lang_builder_copia_creata' ) ) {
		function mee_lang_builder_copia_creata( $nuovo_id, $post_id, $lingua ) {
			$da = function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( (int) $post_id ) : '';
			if ( '' === $da || '' === (string) $lingua || $da === (string) $lingua ) {
				return;
			}
			mee_lang_builder_traduci_post( (int) $nuovo_id, $da, (string) $lingua );

			if ( function_exists( 'get_post' ) && function_exists( 'wp_update_post' ) ) {
				$copia = get_post( (int) $nuovo_id );
				if ( $copia && isset( $copia->post_content ) && false !== strpos( (string) $copia->post_content, '[' ) ) {
					$nuovo_contenuto = mee_lang_builder_shortcode( (string) $copia->post_content, $da, (string) $lingua );
					if ( $nuovo_contenuto !== (string) $copia->post_content ) {
						wp_update_post(
							array(
								'ID'           => (int) $nuovo_id,
								'post_content' => $nuovo_contenuto,
							)
						);
					}
				}
			}
		}
		add_action( 'mee_lang_traduzione_creata', 'mee_lang_builder_copia_creata', 20, 3 );
	}
}
