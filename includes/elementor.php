<?php
/**
 * mee-lang - IL TESTO DENTRO ELEMENTOR.
 *
 * Un sito di dodici anni ha quasi tutto il contenuto dentro Elementor, e quel
 * testo non sta nel contenuto della pagina: sta in un post meta che e' un JSON
 * con elementi annidati (title, editor, text, caption, description). Senza
 * questo modulo la pagina tradotta mostra l'impaginazione di Elementor ma il
 * testo resta nella lingua originale.
 *
 * Regole dure:
 * - si toccano SOLO i campi di testo, mai URL, colori, id, classi o immagini;
 * - il JSON si legge e si riscrive con json_decode/json_encode, mai con
 *   espressioni regolari sul testo intero;
 * - la traduzione passa dal traduttore del plugin (mee_lang_traduci_testo):
 *   memoria, glossario e chiave del cliente restano li' dove sono;
 * - se qualcosa non torna non si scrive niente: meglio un testo non tradotto
 *   che un Elementor rotto.
 *
 * Prima versione basata sul modulo scritto da Beam (design/beam-builder/
 * elementor-base.md), ridotto: via le lingue cablate a mano e via l'euristica
 * "questo e' italiano", che in un plugin multilingue non si puo' permettere.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'MEE_LANG_ELEMENTOR' ) ) {
	define( 'MEE_LANG_ELEMENTOR', true );

	/**
	 * I campi di Elementor che contengono testo visibile.
	 *
	 * @return array
	 */
	if ( ! function_exists( 'mee_lang_elementor_campi_testo' ) ) {
		function mee_lang_elementor_campi_testo() {
			return array( 'title', 'editor', 'text', 'caption', 'description', 'html' );
		}
	}

	/**
	 * Un valore e' un URL o un colore? Allora non e' testo e non si tocca.
	 *
	 * @param string $valore Valore del campo.
	 * @return bool
	 */
	if ( ! function_exists( 'mee_lang_elementor_non_testo' ) ) {
		function mee_lang_elementor_non_testo( $valore ) {
			$valore = trim( (string) $valore );
			if ( '' === $valore ) {
				return true;
			}
			if ( preg_match( '#^(https?:)?//#i', $valore ) || preg_match( '#^/(?!/)#', $valore ) ) {
				return true;
			}
			if ( preg_match( '#^(mailto|tel|data):#i', $valore ) ) {
				return true;
			}
			if ( preg_match( '/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', $valore ) ) {
				return true;
			}
			if ( preg_match( '/^rgba?\(/i', $valore ) ) {
				return true;
			}
			if ( preg_match( '/^[a-z0-9_-]+$/', $valore ) && strlen( $valore ) < 40 ) {
				/* un id, una classe o un nome di effetto: non e' una frase */
				return true;
			}

			return false;
		}
	}

	/**
	 * Traduce un albero di Elementor. Ricorsiva, con limite di profondita'.
	 *
	 * @param array  $nodo     Nodo dell'albero.
	 * @param string $da       Lingua di partenza.
	 * @param string $a        Lingua di arrivo.
	 * @param int    $prof     Profondita' corrente.
	 * @return array
	 */
	if ( ! function_exists( 'mee_lang_elementor_traduci_albero' ) ) {
		function mee_lang_elementor_traduci_albero( $nodo, $da, $a, $prof = 0 ) {
			if ( ! is_array( $nodo ) || $prof > 20 ) {
				return $nodo;
			}
			$campi = mee_lang_elementor_campi_testo();
			foreach ( $nodo as $chiave => $valore ) {
				if ( is_array( $valore ) ) {
					$nodo[ $chiave ] = mee_lang_elementor_traduci_albero( $valore, $da, $a, $prof + 1 );
					continue;
				}
				if ( ! is_string( $valore ) || ! in_array( (string) $chiave, $campi, true ) ) {
					continue;
				}
				if ( mee_lang_elementor_non_testo( $valore ) ) {
					continue;
				}
				if ( ! function_exists( 'mee_lang_traduci_testo' ) ) {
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
	 * Traduce il contenuto Elementor di una copia.
	 *
	 * Torna il numero di campi cambiati (0 se non c'era niente o se qualcosa
	 * non tornava: in quel caso NON si scrive).
	 *
	 * @param int    $post_id ID della copia.
	 * @param string $da      Lingua di partenza.
	 * @param string $a       Lingua di arrivo.
	 * @return int
	 */
	if ( ! function_exists( 'mee_lang_elementor_traduci_post' ) ) {
		function mee_lang_elementor_traduci_post( $post_id, $da, $a ) {
			$post_id = (int) $post_id;
			$da      = (string) $da;
			$a       = (string) $a;
			if ( $post_id <= 0 || '' === $da || '' === $a || $da === $a ) {
				return 0;
			}
			$grezzo = get_post_meta( $post_id, '_elementor_data', true );
			if ( ! is_string( $grezzo ) || strlen( $grezzo ) < 20 ) {
				return 0;
			}
			$albero = json_decode( $grezzo, true );
			if ( ! is_array( $albero ) ) {
				return 0;
			}

			$tradotto = mee_lang_elementor_traduci_albero( $albero, $da, $a );
			if ( $tradotto === $albero ) {
				return 0;
			}
			$nuovo = wp_json_encode( $tradotto );
			if ( ! is_string( $nuovo ) || '' === $nuovo || $nuovo === $grezzo ) {
				return 0;
			}

			update_post_meta( $post_id, '_elementor_data', wp_slash( $nuovo ) );
			/* Elementor tiene il CSS della pagina in un file suo: si dice di
			   rifarlo, altrimenti le modifiche non si vedono. */
			delete_post_meta( $post_id, '_elementor_css' );

			return 1;
		}
	}
}

/**
 * Quando nasce una copia, si traduce anche il testo dentro Elementor.
 *
 * Il gancio e' quello generico di relazioni.php: qui si esce subito se il post
 * non ha dati Elementor, cosi' su un sito senza Elementor non costa niente.
 *
 * @param int    $nuovo_id ID della copia.
 * @param int    $post_id  ID dell'originale.
 * @param string $lingua   Lingua di arrivo.
 * @return void
 */
if ( ! function_exists( 'mee_lang_elementor_copia_creata' ) ) {
	function mee_lang_elementor_copia_creata( $nuovo_id, $post_id, $lingua ) {
		$nuovo_id = (int) $nuovo_id;
		$post_id  = (int) $post_id;
		if ( $nuovo_id <= 0 || $post_id <= 0 ) {
			return;
		}
		$da = function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( $post_id ) : '';
		if ( '' === $da ) {
			return;
		}
		mee_lang_elementor_traduci_post( $nuovo_id, $da, (string) $lingua );
	}
	add_action( 'mee_lang_traduzione_creata', 'mee_lang_elementor_copia_creata', 10, 3 );
}

if ( ! function_exists( 'mee_lang_elementor_ha_dati' ) ) {
	/**
	 * Questo post ha il contenuto dentro Elementor?
	 *
	 * True quando il meta `_elementor_data` contiene un JSON valido con almeno
	 * un elemento. Serve alla metabox (editor-metabox.php) per decidere se
	 * leggere i testi da Elementor invece che dal contenuto del post: senza
	 * questo controllo la metabox legge il post_content, che su una pagina
	 * Elementor e' vuoto.
	 *
	 * @param int $post_id Il post.
	 * @return bool
	 */
	function mee_lang_elementor_ha_dati( $post_id ) {
		$post_id = (int) $post_id;
		if ( $post_id <= 0 || ! function_exists( 'get_post_meta' ) ) {
			return false;
		}
		$grezzo = get_post_meta( $post_id, '_elementor_data', true );
		if ( ! is_string( $grezzo ) || '' === trim( $grezzo ) ) {
			return false;
		}
		$albero = json_decode( $grezzo, true );

		return is_array( $albero ) && array() !== $albero;
	}
}

if ( ! function_exists( 'mee_lang_elementor_testi' ) ) {
	/**
	 * I testi delle pagine Elementor, con il percorso di ognuno.
	 *
	 * [9/11/2026] Ripreso da includes/elementor.php di mee-lang (3/11): si
	 * attraversa il JSON dei widget e si prendono SOLO i campi di testo.
	 *
	 * @param int $post_id Il post.
	 * @return array percorso => testo.
	 */
	function mee_lang_elementor_testi( $post_id ) {
		$post_id = (int) $post_id;
		if ( $post_id <= 0 || ! function_exists( 'get_post_meta' ) ) {
			return array();
		}
		$grezzo = get_post_meta( $post_id, '_elementor_data', true );
		$albero = is_string( $grezzo ) ? json_decode( $grezzo, true ) : $grezzo;
		if ( ! is_array( $albero ) ) {
			return array();
		}
		$fuori = array();
		mee_lang_elementor_raccogli( $albero, '', $fuori );
		return $fuori;
	}
}

if ( ! function_exists( 'mee_lang_elementor_raccogli' ) ) {
	/**
	 * Scorre l'albero di Elementor e raccoglie i testi.
	 *
	 * @param array  $nodi    Nodi.
	 * @param string $percorso Percorso fin qui.
	 * @param array  $fuori   Accumulatore.
	 * @return void
	 */
	function mee_lang_elementor_raccogli( $nodi, $percorso, &$fuori ) {
		if ( ! is_array( $nodi ) ) {
			return;
		}
		$campi = array( 'title', 'text', 'editor', 'description', 'heading', 'caption', 'label' );
		foreach ( $nodi as $indice => $nodo ) {
			if ( ! is_array( $nodo ) ) {
				continue;
			}
			$qui = '' === $percorso ? (string) $indice : $percorso . '/' . $indice;
			if ( isset( $nodo['settings'] ) && is_array( $nodo['settings'] ) ) {
				foreach ( $campi as $campo ) {
					if ( ! isset( $nodo['settings'][ $campo ] ) || ! is_string( $nodo['settings'][ $campo ] ) ) {
						continue;
					}
					$valore = trim( $nodo['settings'][ $campo ] );
					if ( '' === $valore ) {
						continue;
					}
					$fuori[ $qui . '#' . $campo ] = $nodo['settings'][ $campo ];
				}
			}
			if ( isset( $nodo['elements'] ) && is_array( $nodo['elements'] ) ) {
				mee_lang_elementor_raccogli( $nodo['elements'], $qui . '/elements', $fuori );
			}
		}
	}
}

if ( ! function_exists( 'mee_lang_elementor_scrivi_testi' ) ) {
	/**
	 * Riscrive i testi di una pagina Elementor, uno per uno.
	 *
	 * @param int   $post_id Il post.
	 * @param array $mappa   percorso => nuovo testo.
	 * @return int Quanti testi sono cambiati.
	 */
	function mee_lang_elementor_scrivi_testi( $post_id, $mappa ) {
		$post_id = (int) $post_id;
		$mappa   = (array) $mappa;
		if ( $post_id <= 0 || array() === $mappa ) {
			return 0;
		}
		$grezzo = get_post_meta( $post_id, '_elementor_data', true );
		$albero = is_string( $grezzo ) ? json_decode( $grezzo, true ) : $grezzo;
		if ( ! is_array( $albero ) ) {
			return 0;
		}
		$fatti = 0;
		foreach ( $mappa as $percorso => $nuovo ) {
			$nuovo = (string) $nuovo;
			if ( '' === $nuovo ) {
				continue;
			}
			list( $cammino, $campo ) = array_pad( explode( '#', (string) $percorso, 2 ), 2, '' );
			if ( '' === $campo || '' === $cammino ) {
				continue;
			}
			$riferimento = &$albero;
			$ok = true;
			foreach ( explode( '/', $cammino ) as $pezzo ) {
				if ( '' === $pezzo ) {
					continue;
				}
				if ( ! is_array( $riferimento ) || ! array_key_exists( $pezzo, $riferimento ) ) {
					$ok = false;
					break;
				}
				$riferimento = &$riferimento[ $pezzo ];
			}
			if ( $ok && is_array( $riferimento ) && isset( $riferimento['settings'] ) && is_array( $riferimento['settings'] ) && array_key_exists( $campo, $riferimento['settings'] ) ) {
				if ( (string) $riferimento['settings'][ $campo ] !== $nuovo ) {
					$riferimento['settings'][ $campo ] = $nuovo;
					++$fatti;
				}
			}
			unset( $riferimento );
		}
		if ( $fatti > 0 ) {
			update_post_meta( $post_id, '_elementor_data', wp_slash( wp_json_encode( $albero ) ) );
			delete_post_meta( $post_id, '_elementor_css' );
		}
		return $fatti;
	}
}
