<?php
/**
 * Editor di traduzione sul testo della COPIA (14/11/2026).
 * I campi nascono dal testo pubblicato della copia e il salvataggio rimonta sul
 * codice della copia: il sito resta uguale. L'originale e' solo il riferimento.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Le parole che non cambiano da una lingua all'altra: numeri e parole di 3+ lettere. */
if ( ! function_exists( 'mee_lang_copia_impronta' ) ) {
	function mee_lang_copia_impronta( $testo ) {
		$piano = html_entity_decode( (string) $testo, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$piano = trim( (string) preg_replace( '/\s+/u', ' ', mb_strtolower( $piano, 'UTF-8' ) ) );
		preg_match_all( '/\p{N}+|\p{L}{3,}/u', $piano, $m );
		return array( 'piano' => $piano, 'parole' => array_count_values( $m[0] ), 'quante' => count( $m[0] ), 'lungo' => mb_strlen( $piano, 'UTF-8' ) );
	}
}

/* Quanto si somigliano due impronte, da 0 a 1, senza sapere la lingua. */
if ( ! function_exists( 'mee_lang_copia_somiglia' ) ) {
	function mee_lang_copia_somiglia( $o, $c ) {
		if ( $o['piano'] === $c['piano'] ) {
			return 1.0;
		}
		$comuni = 0;
		foreach ( $o['parole'] as $parola => $volte ) {
			if ( isset( $c['parole'][ $parola ] ) ) {
				$comuni += min( $volte, $c['parole'][ $parola ] );
			}
		}
		$somma    = $o['quante'] + $c['quante'];
		$parole   = $somma > 0 ? 2 * $comuni / $somma : 0;
		$piu      = max( $o['lungo'], $c['lungo'] );
		$rapporto = $piu > 0 ? min( $o['lungo'], $c['lungo'] ) / $piu : 0;
		return 0.7 * $parole + 0.3 * $rapporto;
	}
}

/**
 * Accoppia i testi della copia a quelli dell'originale, in ordine, anche se spezzati diversamente.
 *
 * @param array $testi_o Testi da tradurre dell'originale, in ordine.
 * @param array $testi_c Testi da tradurre della copia, in ordine.
 * @return array posizione nella copia => array( 'rif', 'stato' certo|dubbio|manca, 'orig' posizioni dell'originale ).
 */
if ( ! function_exists( 'mee_lang_copia_allinea' ) ) {
	function mee_lang_copia_allinea( $testi_o, $testi_c ) {
		$testi_o = array_values( array_map( 'strval', (array) $testi_o ) );
		$testi_c = array_values( array_map( 'strval', (array) $testi_c ) );
		$n       = count( $testi_o );
		$m       = count( $testi_c );
		$soglia  = 0.2;  /* sotto, meglio nessun compagno che uno sbagliato */
		$forte   = 0.6;  /* sopra, lo dicono le parole stesse */
		$fusione = 0.05; /* quanto costa unire un pezzo in piu' */
		$mosse   = array( array( 1, 1 ), array( 1, 0 ), array( 0, 1 ), array( 2, 1 ), array( 3, 1 ), array( 4, 1 ), array( 1, 2 ), array( 1, 3 ), array( 1, 4 ) );

		$io = array_map( 'mee_lang_copia_impronta', $testi_o );
		$ic = array_map( 'mee_lang_copia_impronta', $testi_c );

		$meglio = array( array( 0.0 ) );
		$strada = array();
		for ( $i = 0; $i <= $n; $i++ ) {
			for ( $j = 0; $j <= $m; $j++ ) {
				if ( 0 === $i && 0 === $j ) {
					continue;
				}
				$top = null;
				foreach ( $mosse as $k => $mossa ) {
					$pi = $i - $mossa[0];
					$pj = $j - $mossa[1];
					if ( $pi < 0 || $pj < 0 ) {
						continue;
					}
					$voto     = 0.0;
					$guadagno = 0.0;
					if ( $mossa[0] > 0 && $mossa[1] > 0 ) {
						$a        = 1 === $mossa[0] ? $io[ $pi ] : mee_lang_copia_impronta( implode( ' ', array_slice( $testi_o, $pi, $mossa[0] ) ) );
						$b        = 1 === $mossa[1] ? $ic[ $pj ] : mee_lang_copia_impronta( implode( ' ', array_slice( $testi_c, $pj, $mossa[1] ) ) );
						$voto     = mee_lang_copia_somiglia( $a, $b );
						$guadagno = $voto - $soglia - $fusione * ( $mossa[0] + $mossa[1] - 2 );
					}
					$tot = $meglio[ $pi ][ $pj ] + $guadagno;
					if ( null === $top || $tot > $top ) {
						$top                = $tot;
						$strada[ $i ][ $j ] = array( $k, $voto );
					}
				}
				$meglio[ $i ][ $j ] = $top;
			}
		}

		/* Si torna indietro: le perle, dalla prima all'ultima. */
		$perle = array();
		$i     = $n;
		$j     = $m;
		while ( $i > 0 || $j > 0 ) {
			list( $k, $voto ) = $strada[ $i ][ $j ];
			$i -= $mosse[ $k ][0];
			$j -= $mosse[ $k ][1];
			array_unshift( $perle, array( 'o' => $i, 'no' => $mosse[ $k ][0], 'c' => $j, 'nc' => $mosse[ $k ][1], 'voto' => $voto ) );
		}

		/* Certo = voto forte. Oppure un tratto di soli 1:1 chiuso fra due perle
		   forti (o i bordi della pagina): stesso numero di pezzi, nessun salto. */
		$quante = count( $perle );
		$inizio = 0;
		for ( $p = 0; $p <= $quante; $p++ ) {
			if ( $p < $quante && $perle[ $p ]['voto'] < $forte ) {
				continue;
			}
			$pulito = true;
			for ( $q = $inizio; $q < $p; $q++ ) {
				if ( 1 !== $perle[ $q ]['no'] || 1 !== $perle[ $q ]['nc'] ) {
					$pulito = false;
				}
			}
			for ( $q = $inizio; $q < $p; $q++ ) {
				$perle[ $q ]['certo'] = $pulito;
			}
			if ( $p < $quante ) {
				$perle[ $p ]['certo'] = true;
			}
			$inizio = $p + 1;
		}

		$fuori = array();
		foreach ( $perle as $perla ) {
			for ( $x = 0; $x < $perla['nc']; $x++ ) {
				$fuori[ $perla['c'] + $x ] = array(
					'rif'   => trim( implode( ' ', array_map( 'trim', array_slice( $testi_o, $perla['o'], $perla['no'] ) ) ) ),
					'stato' => 0 === $perla['no'] ? 'manca' : ( ! empty( $perla['certo'] ) ? 'certo' : 'dubbio' ),
					'orig'  => $perla['no'] > 0 ? range( $perla['o'], $perla['o'] + $perla['no'] - 1 ) : array(),
				);
			}
		}
		return $fuori;
	}
}

/* La stessa pulizia per il testo che arriva dal modulo e per quello che c'e': cosi' "uguale" vuol dire uguale. */
if ( ! function_exists( 'mee_lang_copia_pulisci' ) ) {
	function mee_lang_copia_pulisci( $testo ) {
		return sanitize_textarea_field( str_replace( array( "\r\n", "\r" ), "\n", (string) $testo ) );
	}
}

/**
 * I blocchi dell'editor, nati dalla copia.
 * Ogni blocco: chiave ('titolo', 'estratto', 'copia-<indice>'), tipo, etichetta, sorgente, tradotto, stato.
 */
if ( ! function_exists( 'mee_lang_copia_blocchi' ) ) {
	function mee_lang_copia_blocchi( $copia_id, $base_id ) {
		$copia = get_post( (int) $copia_id );
		$base  = get_post( (int) $base_id );
		if ( ! is_object( $copia ) || ! is_object( $base ) ) {
			return array();
		}
		$blocchi = array(
			array( 'chiave' => 'titolo', 'tipo' => 'titolo', 'etichetta' => __( 'Title', 'mee-lang' ), 'sorgente' => (string) $base->post_title, 'tradotto' => (string) $copia->post_title, 'stato' => 'certo' ),
		);
		if ( '' !== trim( (string) $base->post_excerpt ) || '' !== trim( (string) $copia->post_excerpt ) ) {
			$blocchi[] = array( 'chiave' => 'estratto', 'tipo' => 'estratto', 'etichetta' => __( 'Summary', 'mee-lang' ), 'sorgente' => (string) $base->post_excerpt, 'tradotto' => (string) $copia->post_excerpt, 'stato' => 'certo' );
		}
		$pezzi  = mee_lang_segmenti_da_tradurre( (string) $copia->post_content );
		$coppie = mee_lang_copia_allinea( array_column( mee_lang_segmenti_da_tradurre( (string) $base->post_content ), 'testo' ), array_column( $pezzi, 'testo' ) );
		$gruppo_rif = null;
		$gruppo_testi = array();
		$gruppo_posizioni = array();
		$flush = function () use ( &$blocchi, &$gruppo_rif, &$gruppo_testi, &$gruppo_posizioni, &$pezzi, &$coppie ) {
			if ( null === $gruppo_rif ) {
				return;
			}
			$pos0 = $gruppo_posizioni[0];
			$blocchi[] = array(
				'chiave'    => 'copia-' . (int) $pezzi[ $pos0 ]['indice'],
				'tipo'      => 'contenuto',
				/* translators: %d: numero del paragrafo. */
				'etichetta' => sprintf( __( 'Text %d', 'mee-lang' ), $pos0 + 1 ),
				'sorgente'  => $gruppo_rif,
				'tradotto'  => trim( implode( ' ', $gruppo_testi ) ),
				'stato'     => (string) ( $coppie[ $pos0 ]['stato'] ?? 'manca' ),
				'uno_a_uno' => 1 === count( $coppie[ $pos0 ]['orig'] ?? array() ),
				'indici'    => array_values( $gruppo_posizioni ),
			);
			$gruppo_rif = null;
			$gruppo_testi = array();
			$gruppo_posizioni = array();
		};
		foreach ( $pezzi as $posizione => $pezzo ) {
			$rif = (string) ( $coppie[ $posizione ]['rif'] ?? '' );
			if ( null !== $gruppo_rif && $rif === $gruppo_rif && '' !== $rif ) {
				$gruppo_testi[] = trim( (string) $pezzo['testo'] );
				$gruppo_posizioni[] = $posizione;
				continue;
			}
			$flush();
			$gruppo_rif = $rif;
			$gruppo_testi = array( trim( (string) $pezzo['testo'] ) );
			$gruppo_posizioni = array( $posizione );
		}
		$flush();
		return $blocchi;
	}
}

/**
 * Salva sulla copia SOLO i campi cambiati, rimontati sul codice DELLA COPIA.
 * Campo vuoto o uguale a quello che c'e' = non si tocca niente.
 *
 * @return int Quanti campi sono stati scritti.
 */
if ( ! function_exists( 'mee_lang_copia_salva' ) ) {
	function mee_lang_copia_salva( $copia_id, $base_id, $inseriti, $da, $a ) {
		$copia = get_post( (int) $copia_id );
		if ( ! is_object( $copia ) || ! is_array( $inseriti ) ) {
			return 0;
		}
		$scritti     = 0;
		$da_scrivere = array( 'ID' => (int) $copia_id );
		foreach ( array( 'titolo' => 'post_title', 'estratto' => 'post_excerpt' ) as $chiave => $campo ) {
			$nuovo = isset( $inseriti[ $chiave ] ) ? mee_lang_copia_pulisci( $inseriti[ $chiave ] ) : '';
			if ( '' !== $nuovo && $nuovo !== mee_lang_copia_pulisci( $copia->$campo ) ) {
				$da_scrivere[ $campo ] = $nuovo;
				$scritti++;
			}
		}

		$segmenti   = mee_lang_segmenta( (string) $copia->post_content );
		$traduzioni = array();
		foreach ( $inseriti as $chiave => $valore ) {
			if ( 0 !== strpos( (string) $chiave, 'copia-' ) ) {
				continue;
			}
			$indice = (int) substr( (string) $chiave, 6 );
			$nuovo  = mee_lang_copia_pulisci( $valore );
			if ( '' === $nuovo || ! isset( $segmenti[ $indice ] ) || 'testo' !== $segmenti[ $indice ]['tipo'] ) {
				continue;
			}
			$attuale = (string) $segmenti[ $indice ]['valore'];
			if ( $nuovo === mee_lang_copia_pulisci( $attuale ) ) {
				continue;
			}
			/* Gli spazi ai bordi restano quelli della copia: sono loro che staccano il testo dal tag accanto. */
			preg_match( '/^(\s*).*?(\s*)$/su', $attuale, $bordi );
			$traduzioni[ $indice ] = ( $bordi[1] ?? '' ) . $nuovo . ( $bordi[2] ?? '' );
		}

		$base = get_post( (int) $base_id );
		$pezzi = mee_lang_segmenti_da_tradurre( (string) $copia->post_content );
		/* Indici da svuotare: pezzi non-leader di gruppi uniti. */
		$pezzi_base = mee_lang_segmenti_da_tradurre( is_object( $base ) ? (string) $base->post_content : '' );
		$testi_base = array_column( $pezzi_base, 'testo' );
		$testi_copia = array_column( $pezzi, 'testo' );
		$coppie_salva = mee_lang_copia_allinea( $testi_base, $testi_copia );
		$da_svuotare = array();
		$gruppo = null;
		foreach ( $pezzi as $posizione => $pezzo ) {
			$rif = (string) ( $coppie_salva[ $posizione ]['rif'] ?? '' );
			if ( null !== $gruppo && $rif === $gruppo['rif'] && '' !== $rif ) {
				$da_svuotare[] = (int) $pezzo['indice'];
				continue;
			}
			$gruppo = array( 'rif' => $rif );
		}
		if ( array() !== $traduzioni ) {
			$contenuto_nuovo = mee_lang_rimonta( (string) $copia->post_content, $traduzioni );
			if ( array() !== $da_svuotare ) {
				$fuori = '';
				foreach ( mee_lang_segmenta( $contenuto_nuovo ) as $indice => $segmento ) {
					if ( in_array( $indice, $da_svuotare, true ) && 'testo' === $segmento['tipo'] ) {
						$fuori .= '';
					} else {
						$fuori .= (string) $segmento['valore'];
					}
				}
				$contenuto_nuovo = $fuori;
			}
			$da_scrivere['post_content'] = $contenuto_nuovo;
			$scritti                    += count( $traduzioni );
			/* In memoria a mano solo le coppie certe e 1:1: una coppia dubbia in memoria sporcherebbe le traduzioni future. */
			if ( function_exists( 'mee_lang_memoria_salva_a_mano' ) && '' !== (string) $da && '' !== (string) $a ) {
				foreach ( mee_lang_copia_blocchi( $copia_id, $base_id ) as $blocco ) {
					$indice = (int) substr( (string) $blocco['chiave'], 6 );
					if ( 0 === strpos( (string) $blocco['chiave'], 'copia-' ) && isset( $traduzioni[ $indice ] ) && 'certo' === $blocco['stato'] && ! empty( $blocco['uno_a_uno'] ) ) {
						mee_lang_memoria_salva_a_mano( $blocco['sorgente'], $da, $a, trim( $traduzioni[ $indice ] ) );
					}
				}
			}
		}

		/* [16/11/2026] GLI INDIRIZZI (video, PDF, link) SI CAMBIANO PER LINGUA.
		   Un URL non e' testo e non passa dal traduttore: il campo `url-N` porta
		   l'indirizzo che l'utente ha scritto nella finestra in tela, e qui si
		   sostituisce SOLO il numero N. Se il campo e' vuoto o sciolto e'
		   uguale a quello che c'e' gia', non si tocca: i byte dell'indirizzo
		   non modificato restano quelli di prima. */
		$url_correnti = mee_lang_url_nel_contenuto_trova( (string) $copia->post_content );
		$url_nuove    = array();
		foreach ( $inseriti as $chiave => $valore ) {
			if ( 0 !== strpos( (string) $chiave, 'url-' ) ) {
				continue;
			}
			$indice = (int) substr( (string) $chiave, 4 );
			if ( ! isset( $url_correnti[ $indice ] ) ) {
				continue;
			}
			$nuovo = mee_lang_copia_pulisci( $valore );
			if ( '' === trim( $nuovo ) || false === mee_lang_url_cambiato( (string) $url_correnti[ $indice ]['url'], $nuovo ) ) {
				continue;
			}
			$url_nuove[ $indice ] = $nuovo;
		}
		if ( array() !== $url_nuove ) {
			$base_contenuto              = isset( $da_scrivere['post_content'] ) ? $da_scrivere['post_content'] : (string) $copia->post_content;
			$da_scrivere['post_content'] = mee_lang_url_rimonta( $base_contenuto, $url_nuove );
			$scritti                    += count( $url_nuove );
		}

		if ( count( $da_scrivere ) > 1 ) {
			wp_update_post( wp_slash( $da_scrivere ) );
		}
		return $scritti;
	}
}
