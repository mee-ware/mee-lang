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
 * Le bandiere si mostrano solo per la coppia gestita (lingua del sito +
 * traduzione).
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

		/* Le bandiere si mostrano solo per la coppia gestita (lingua del sito + traduzione). */
		return $bandiere;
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
 * a due lingue.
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

		/* [9/10/2026] SULLA HOME non c'e' un post (l'elenco del blog non e' una
		   pagina singola) e il selettore non si disegnava proprio: nel menu' del
		   sito non c'era, ed era la prima cosa che il titolare cercava. Qui si
		   ripiega sulla pagina che WordPress usa come home - quella statica se
		   c'e', altrimenti la pagina dell'elenco del blog - perche' e' quello
		   che il visitatore sta guardando. Se nessuna delle due e' impostata
		   resta com'e': meglio niente che un link che porta a casa. */
		if ( $post_id <= 0 && function_exists( 'get_option' ) ) {
			$fronte = (int) get_option( 'page_on_front' );
			if ( $fronte <= 0 ) {
				$fronte = (int) get_option( 'page_for_posts' );
			}
			$post_id = $fronte;
		}

		/* [20/11/2026] Sull'archivio di una categoria unica il selettore non
		   dipende dalla home tradotta: le due lingue della coppia ci sono sempre,
		   anche se la categoria non ha copie. */
		$unico = function_exists( 'is_category' ) && ( is_category() || is_tag() || is_tax() ) && function_exists( 'mee_lang_lingua_del_sito' );
		$links = ( $post_id > 0 && function_exists( 'mee_lang_links_traduzioni' ) ) ? mee_lang_links_traduzioni( $post_id ) : array();
		if ( $unico ) {
			/* Le due lingue della coppia, per una per una: l'originale e, se
			   impostata, l'unica traduzione. */
			$sito_archivio = mee_lang_lingua_del_sito();
			$trad_archivio = function_exists( 'mee_lang_lingua_traduzione' ) ? (string) mee_lang_lingua_traduzione() : '';
			$tutte         = array( $sito_archivio );
			if ( '' !== $trad_archivio && $trad_archivio !== $sito_archivio ) {
				$tutte[] = $trad_archivio;
			}
			$links = array_merge( array_fill_keys( $tutte, '' ), is_array( $links ) ? $links : array() );
		}
		if ( ! is_array( $links ) || count( $links ) < 2 ) {
			return array();
		}

		/* [6/11/2026] Su un archivio il selettore portava alla home: su Breed, da /nl/2016/ a /it/
		   invece che a /it/2016/ come faceva WPML. Si usa il termine nell'altra lingua: dal gruppo, o
		   con lo stesso slug se l'import l'ha lasciato fuori. Senza copia resta la home di quella lingua. */
		$archivio = function_exists( 'is_category' ) && ( is_category() || is_tag() || is_tax() ) ? get_queried_object() : null;
		/* [20/11/2026] Breed /nl/2026/: una categoria unica non ha copie per lingua; ogni voce prende lo stesso termine col prefisso della sua lingua. */
		if ( is_object( $archivio ) && isset( $archivio->term_id, $archivio->taxonomy ) && function_exists( 'mee_lang_tassonomia_traducibile' ) && ! mee_lang_tassonomia_traducibile( (string) $archivio->taxonomy ) ) {
			foreach ( array_keys( $links ) as $lingua_link ) {
				$GLOBALS['mee_lang_lingua_link'] = (string) $lingua_link;
				$collegamento = get_term_link( (int) $archivio->term_id, $archivio->taxonomy );
				if ( is_string( $collegamento ) && '' !== $collegamento ) {
					$links[ $lingua_link ] = $collegamento;
				}
			}
			unset( $GLOBALS['mee_lang_lingua_link'] );
			$archivio = null;
		}
		if ( is_object( $archivio ) && isset( $archivio->term_id, $archivio->taxonomy ) && function_exists( 'mee_lang_woo_lingua_del_termine' ) ) {
			$gruppo = function_exists( 'mee_lang_woo_termini_del_gruppo' ) ? (array) mee_lang_woo_termini_del_gruppo( (int) $archivio->term_id ) : array();
			$uguali = get_terms( array( 'taxonomy' => $archivio->taxonomy, 'slug' => $archivio->slug, 'hide_empty' => false ) );
			foreach ( is_array( $uguali ) ? $uguali : array() as $uguale ) {
				$lingua_uguale = (string) mee_lang_woo_lingua_del_termine( (int) $uguale->term_id );
				if ( '' !== $lingua_uguale && ! isset( $gruppo[ $lingua_uguale ] ) ) {
					$gruppo[ $lingua_uguale ] = (int) $uguale->term_id;
				}
			}
			foreach ( $gruppo as $lingua_termine => $id_termine ) {
				$collegamento = get_term_link( (int) $id_termine, $archivio->taxonomy );
				if ( is_string( $collegamento ) && '' !== $collegamento && isset( $links[ $lingua_termine ] ) ) {
					$links[ $lingua_termine ] = $collegamento;
				}
			}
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

		/* [come prima da WPML] Se l'import ha salvato un ordine, lo si rispetta. */
		$come_prima = function_exists( 'get_option' ) ? get_option( 'mee_lang_selettore_come_prima', array() ) : array();
		if ( is_array( $come_prima ) && isset( $come_prima['ordine'] ) && is_array( $come_prima['ordine'] ) && array() !== $come_prima['ordine'] ) {
			$posizioni = array();
			foreach ( array_values( $come_prima['ordine'] ) as $i => $codice_ord ) {
				$posizioni[ strtolower( trim( (string) $codice_ord ) ) ] = (int) $i;
			}
			$ordinati = array();
			$sconosciuti = array();
			foreach ( $voci as $voce ) {
				$c = strtolower( trim( (string) $voce['codice'] ) );
				if ( isset( $posizioni[ $c ] ) ) {
					$ordinati[] = $voce;
				} else {
					$sconosciuti[] = $voce;
				}
			}
			usort( $ordinati, function ( $a, $b ) use ( $posizioni ) {
				$pa = isset( $posizioni[ strtolower( trim( (string) $a['codice'] ) ) ] ) ? $posizioni[ strtolower( trim( (string) $a['codice'] ) ) ] : 0;
				$pb = isset( $posizioni[ strtolower( trim( (string) $b['codice'] ) ) ] ) ? $posizioni[ strtolower( trim( (string) $b['codice'] ) ) ] : 0;
				return $pa - $pb;
			} );
			$voci = array_merge( $ordinati, $sconosciuti );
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
/**
 * L'elenco delle lingue, SENZA il contenitore nav.
 *
 * [9/10/2026] Serve dentro il blocco Navigazione dei temi a blocchi: la' il
 * `nav` c'e' gia' (lo mette il tema) e metterne un altro dentro e' HTML
 * sbagliato - oltre che tre selettori in pagina invece di uno, perche' Twenty
 * Twenty-Five disegna il blocco Navigazione tre volte (testata, piede, menu'
 * del telefono) e il filtro li vedeva tutti e tre.
 *
 * Chi lo usa fuori da un nav (shortcode, widget) lo avvolge con
 * mee_lang_selettore(), che il nav ce lo mette.
 *
 * @param int    $post_id   Il post che si sta guardando (0 = quello corrente).
 * @param string $extra     Attributi gia' escapati da aggiungere al tag ul.
 * @return string L'HTML dell'elenco, o stringa vuota.
 */
if ( ! function_exists( 'mee_lang_selettore_elenco' ) ) {
	function mee_lang_selettore_elenco( $post_id = 0, $extra = '' ) {
		$voci = mee_lang_selettore_voci( $post_id );
		if ( count( $voci ) < 2 ) {
			return '';
		}

		/* [26/10/2026] il selettore deve essere opzionale e personalizzabile.
		   Si sceglie se mostrare le bandierine, se mostrare il nome della lingua, e la grandezza.
		   Se si spengono tutte e due le cose restano i nomi: un selettore vuoto non serve a nessuno. */
		$con_bandiere = (bool) get_option( 'mee_lang_selettore_bandiere', 1 );
		$con_nomi     = (bool) get_option( 'mee_lang_selettore_nomi', 1 );
		if ( ! $con_bandiere && ! $con_nomi ) {
			$con_nomi = true;
		}
		$grandezza = (string) get_option( 'mee_lang_selettore_grandezza', 'normale' );
		/* [31/10/2026] «come quello di WPML: menu a tendina oppure le icone una
		   accanto all'altra», e il nome «nella lingua di quello che la vede». Di serie come prima:
		   affiancate, nome nella sua lingua (Nederlands). Il nome nella lingua del visitatore
		   (olandese, per chi guarda in italiano) viene da PHP intl; senza intl resta quello nativo. */
		$tendina = 'tendina' === (string) get_option( 'mee_lang_selettore_forma', 'affiancate' );
		$attiva  = '';
		foreach ( $voci as $voce ) {
			if ( ! empty( $voce['attiva'] ) ) {
				$attiva = (string) $voce['codice'];
			}
		}
		if ( 'visitatore' === (string) get_option( 'mee_lang_selettore_nome_in', 'sua' ) && '' !== $attiva && class_exists( 'Locale' ) ) {
			foreach ( $voci as $i => $voce ) {
				$tradotto = (string) Locale::getDisplayLanguage( (string) $voce['codice'], $attiva );
				if ( '' !== $tradotto && strtolower( $tradotto ) !== strtolower( (string) $voce['codice'] ) ) {
					$voci[ $i ]['nome'] = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $tradotto, 0, 1 ) ) . mb_substr( $tradotto, 1 ) : ucfirst( $tradotto );
				}
			}
		}
		if ( 'sigla' === (string) get_option( 'mee_lang_selettore_scritta', 'nome' ) ) {
			foreach ( $voci as $i => $voce ) {
				$voci[ $i ]["nome"] = strtolower( (string) $voce["codice"] );
			}
		}
		$mee_lang_evid = (int) get_option( 'mee_lang_selettore_evidenzia', 1 ) === 1 ? ' mee-lang-evidenzia' : '';
		$classe    = 'mee-lang-selettore-elenco' . ( 'grande' === $grandezza ? ' mee-lang-selettore-grande' : '' ) . ( 'sigla' === (string) get_option( 'mee_lang_selettore_scritta', 'nome' ) ? ' mee-lang-sigla' : '' ) . $mee_lang_evid;
		$html = '<ul class="' . esc_attr( $classe ) . '" aria-label="' . esc_attr__( 'Choose language', 'mee-lang' ) . '"' . ( $tendina ? '' : $extra ) . '>';

		foreach ( $voci as $voce ) {
			$bandiera = '';
			if ( $con_bandiere && '' !== (string) $voce['bandiera'] ) {
				/* aria-hidden: la bandiera e' un ornamento, il nome della lingua
				   e' l'informazione. Un lettore di schermo che legge "bandiera
				   dell'Italia" prima di "Italiano" e' rumore. */
				$bandiera = '<span class="mee-lang-bandiera wp-exclude-emoji" aria-hidden="true">' . esc_html( (string) $voce['bandiera'] ) . '</span> ';
			}

			if ( ! empty( $voce['attiva'] ) ) {
				$testo_voce = $con_nomi ? (string) $voce['nome'] : ( $con_bandiere ? '' : strtolower( (string) $voce['codice'] ) );
				$span_testo = '' !== $testo_voce ? '<span class="mee-lang-nome-lingua" aria-current="true">' . esc_html( $testo_voce ) . '</span>' : '<span class="mee-lang-nome-lingua" aria-current="true" style="display:none;">' . esc_html( (string) $voce['nome'] ) . '</span>';
				$html .= '<li class="mee-lang-voce mee-lang-voce-attiva">' . $bandiera . $span_testo . '</li>';
				continue;
			}

			$testo_link = $con_nomi ? (string) $voce['nome'] : ( $con_bandiere ? '' : strtolower( (string) $voce['codice'] ) );
			$attr_title = '' === $testo_link ? ' title="' . esc_attr( (string) $voce['nome'] ) . '"' : '';
			$html .= '<li class="mee-lang-voce">' . $bandiera
				. '<a href="' . esc_url( (string) $voce['url'] ) . '"'
				. ' hreflang="' . esc_attr( (string) $voce['codice'] ) . '"'
				. ' lang="' . esc_attr( (string) $voce['codice'] ) . '"' . $attr_title . '>'
				. esc_html( $testo_link ) . '</a></li>';
		}

		$html .= '</ul>';

		/* La tendina: <details> di HTML, si apre al clic anche senza JavaScript e coi tasti. */
		if ( $tendina ) {
			$in_testa = '';
			foreach ( $voci as $voce ) {
				if ( ! empty( $voce['attiva'] ) ) {
					$testo_tendina = $con_nomi ? (string) $voce['nome'] : ( $con_bandiere ? '' : strtolower( (string) $voce['codice'] ) );
					$span_tendina = '' !== $testo_tendina ? esc_html( $testo_tendina ) : '';
					$in_testa = ( $con_bandiere && '' !== (string) $voce['bandiera'] ? '<span class="mee-lang-bandiera wp-exclude-emoji" aria-hidden="true">' . esc_html( (string) $voce['bandiera'] ) . '</span> ' : '' )
						. $span_tendina;
				}
			}
			$classe_tendina = 'mee-lang-tendina' . ( 'grande' === $grandezza ? ' mee-lang-selettore-grande' : '' );
			$html = '<details class="' . esc_attr( $classe_tendina ) . '"' . $extra . '><summary>' . $in_testa . '</summary>' . $html . '</details>';
		}

		return $html;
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
		if ( function_exists( 'mee_lang_altro_plugin_attivo' ) && mee_lang_altro_plugin_attivo() ) {
			return '';
		}
		$elenco = mee_lang_selettore_elenco( $post_id );
		if ( '' === $elenco ) {
			return '';
		}

		return '<nav class="mee-lang-selettore" aria-label="' . esc_attr__( 'Choose language', 'mee-lang' ) . '">' . $elenco . '</nav>';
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
		if ( function_exists( 'mee_lang_altro_plugin_attivo' ) && mee_lang_altro_plugin_attivo() ) {
			return '';
		}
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
 * @param mixed  $args  Gli argomenti del menu' (posizione e ID identificano l'istanza).
 * @return string Le voci, con il selettore in fondo se e' il caso.
 */
if ( ! function_exists( 'mee_lang_selettore_nel_menu' ) ) {
	function mee_lang_selettore_nel_menu( $items, $args = null ) {
		if ( function_exists( 'mee_lang_altro_plugin_attivo' ) && mee_lang_altro_plugin_attivo() ) {
			return $items;
		}
		if ( function_exists( 'is_admin' ) && is_admin() ) {
			return $items;
		}
		if ( ! get_option( 'mee_lang_selettore_nel_menu', 0 ) ) {
			return $items;
		}

		/* [28/10/2026] Una sola volta per istanza del menu'. La guardia del
		   26/10 era globale e saltava la seconda posizione, spesso quella mobile
		   di Astra. Posizione e ID distinguono desktop e mobile, mentre due
		   chiamate identiche continuano a produrre un solo selettore. */
		static $fatti = array();
		$posizione  = is_object( $args ) && isset( $args->theme_location ) ? (string) $args->theme_location : '';
		$menu_id    = is_object( $args ) && isset( $args->menu_id ) ? (string) $args->menu_id : '';
		$menu_class = is_object( $args ) && isset( $args->menu_class ) ? (string) $args->menu_class : '';
		if ( is_array( $args ) ) {
			$posizione  = isset( $args['theme_location'] ) ? (string) $args['theme_location'] : '';
			$menu_id    = isset( $args['menu_id'] ) ? (string) $args['menu_id'] : '';
			$menu_class = isset( $args['menu_class'] ) ? (string) $args['menu_class'] : '';
		}
		/* [27/11/2026] Newspaper theme: stessa location ma menu_class diversa (mobile vs desktop). */
		$istanza = $posizione . '|' . $menu_id . '|' . $menu_class;
		if ( isset( $fatti[ $istanza ] ) ) {
			return $items;
		}

		$come_prima = function_exists( 'get_option' ) ? get_option( 'mee_lang_selettore_come_prima', array() ) : array();
		$ha_come_prima = is_array( $come_prima ) && ! empty( $come_prima );
		if ( $ha_come_prima ) {
			$voci = mee_lang_selettore_voci();
			if ( array() === $voci ) {
				return $items;
			}
			if ( 'sigla' === (string) get_option( 'mee_lang_selettore_scritta', 'nome' ) ) {
				foreach ( $voci as $i => $voce ) {
					$voci[ $i ]["nome"] = strtolower( (string) $voce["codice"] );
				}
			}
			$bandiere = ! empty( $come_prima['bandiere'] );
			$con_nomi = (bool) get_option( 'mee_lang_selettore_nomi', 1 );
			$extra    = '';
			foreach ( $voci as $voce ) {
				$codice = (string) $voce['codice'];
				$cc     = esc_attr( $codice );
				$url    = esc_url( (string) $voce['url'] );
				$nome   = esc_html( (string) $voce['nome'] );
				$attiva = ! empty( $voce['attiva'] );
				$mee_lang_evid_menu = (int) get_option( 'mee_lang_selettore_evidenzia', 1 ) === 1 ? ' mee-lang-ls-evidenzia' : '';
				$classe = 'menu-item mee-lang-ls-item mee-lang-ls-item-' . $codice . ' mee-lang-ls-menu-item' . $mee_lang_evid_menu;
				if ( 'sigla' === (string) get_option( 'mee_lang_selettore_scritta', 'nome' ) ) {
					$classe .= ' mee-lang-ls-sigla';
				}
				if ( $attiva ) {
					$classe .= ' mee-lang-ls-current-language';
				}
				$flag = '';
				if ( $bandiere && '' !== (string) $voce['bandiera'] ) {
					$flag = '<span class="mee-lang-bandiera wp-exclude-emoji" aria-hidden="true">' . esc_html( (string) $voce['bandiera'] ) . '</span>';
				}
				$aria = $attiva ? ' aria-current="page"' : '';
				$testo = '<span class="mee-lang-ls-native" lang="' . $cc . '">' . $nome . '</span>';
				if ( ! $con_nomi && '' !== $flag ) {
					$testo = '';
					$aria .= ' title="' . esc_attr( (string) $voce['nome'] ) . '" aria-label="' . esc_attr( (string) $voce['nome'] ) . '"';
				}
				$extra .= '<li class="' . esc_attr( $classe ) . '"><a href="' . $url . '" class="menu-link" hreflang="' . $cc . '" lang="' . $cc . '"' . $aria . '>' . $flag . $testo . '</a></li>';
			}

			$fatti[ $istanza ] = true;

			return (string) $items . $extra;
		}

		/* $items sono le voci che il tema mettera' DENTRO un <ul> che ha
		   gia' disegnato lui: un <nav> intero qui sarebbe HTML non valido
		   (un nav non e' una voce di lista) ed e' per questo che il
		   selettore usciva fuori posto. Si avvolge in un <li>, come fosse
		   un'altra voce del menu'. */
		$elenco = mee_lang_selettore_elenco();
		if ( '' === $elenco ) {
			return $items;
		}

		$fatti[ $istanza ] = true;

		return (string) $items . '<li class="menu-item mee-lang-menu-item">' . $elenco . '</li>';
	}
}

/**
 * Appende il selettore dentro il blocco Navigazione (temi a blocchi).
 *
 * [9/10/2026] Trovato sul WordPress vero, ed era un buco grosso: il tema di
 * serie di WordPress oggi e' Twenty Twenty-Five, un TEMA A BLOCCHI. Li' il
 * menu' non passa da `wp_nav_menu_items`: il blocco Navigazione si disegna da
 * solo e il nostro gancio non veniva chiamato MAI. Risultato: selettore assente
 * proprio sul tema piu' usato del mondo, e le prove in PHP puro tutte verdi
 * perche' guardavano il gancio giusto per il tema sbagliato.
 *
 * Qui si entra nel rendering del blocco `core/navigation` e si mette il
 * selettore in fondo, prima della chiusura del nav. Stesse condizioni del
 * gancio classico: solo front-end, solo a interruttore acceso, solo con almeno
 * due lingue. Su un tema classico questo filtro non trova nessun blocco
 * Navigazione e non fa niente: i due ganci non si pestano i piedi.
 *
 * @param string $contenuto L'HTML del blocco.
 * @param array  $blocco    Il blocco (ci serve solo il nome).
 * @return string L'HTML del blocco, col selettore in fondo se e' il caso.
 */
if ( ! function_exists( 'mee_lang_selettore_nel_blocco' ) ) {
	function mee_lang_selettore_nel_blocco( $contenuto, $blocco ) {
		if ( function_exists( 'mee_lang_altro_plugin_attivo' ) && mee_lang_altro_plugin_attivo() ) {
			return $contenuto;
		}
		if ( ! is_array( $blocco ) || 'core/navigation' !== ( $blocco['blockName'] ?? '' ) ) {
			return $contenuto;
		}
		if ( function_exists( 'is_admin' ) && is_admin() ) {
			return $contenuto;
		}
		if ( ! get_option( 'mee_lang_selettore_nel_menu', 0 ) ) {
			return $contenuto;
		}

		/* UNA VOLTA SOLA per pagina. Twenty Twenty-Five disegna il blocco
		   Navigazione TRE volte (testata, piede, menu' del telefono) e senza
		   questa guardia il selettore usciva tre volte. Il primo che passa
		   vince: e' quello della testata, dove serve. */
		static $fatto = false;
		if ( $fatto ) {
			return $contenuto;
		}

		/* L'ELENCO, non il selettore intero: il `nav` qui c'e' gia' (lo mette
		   il tema) e un nav dentro un nav e' HTML sbagliato. */
		$html = mee_lang_selettore_elenco();
		if ( '' === $html ) {
			return $contenuto;
		}

		/* Dentro il nav, non dopo: fuori dal nav il selettore non eredita lo
		   stile del menu' e su alcuni temi finisce in una riga tutta sua. */
		$chiusura = strrpos( (string) $contenuto, '</nav>' );
		if ( false === $chiusura ) {
			return $contenuto;
		}
		$fatto = true;

		return substr( $contenuto, 0, $chiusura ) . $html . substr( $contenuto, $chiusura );
	}
}

/**
 * Il foglio di stile del selettore, sulla parte pubblica.
 *
 * [9/10/2026] Perche' esiste: il selettore veniva disegnato ma senza NESSUN
 * foglio di stile caricato sul front-end (nessuno lo caricava). Usciva come un
 * elenco puntato grigio attaccato al bordo destro del menu': il titolare l'ha
 * guardato e ha detto che non c'era, e aveva ragione a dirlo.
 *
 * Si carica su TUTTE le pagine pubbliche e non solo dove c'e' il selettore:
 * una pagina senza traduzioni non ha il selettore, e chiedere "c'e' il
 * selettore?" prima di caricare il foglio costerebbe una query in piu' per
 * risparmiare un kilobyte. Nel pannello di WordPress non si carica: li' non
 * serve e non vogliamo toccare niente dell'amministrazione.
 */
if ( ! function_exists( 'mee_lang_selettore_asset' ) ) {
	function mee_lang_selettore_asset() {
		if ( function_exists( 'mee_lang_altro_plugin_attivo' ) && mee_lang_altro_plugin_attivo() ) {
			return;
		}
		if ( function_exists( 'is_admin' ) && is_admin() ) {
			return;
		}
		if ( ! function_exists( 'wp_enqueue_style' ) ) {
			return;
		}

		$versione = function_exists( 'mee_lang_versione' ) ? mee_lang_versione() : '1';
		$indirizzo = function_exists( 'mee_lang_url_asset' )
			? mee_lang_url_asset( 'assets/css/selettore.css' )
			: ( function_exists( 'plugins_url' ) ? plugins_url( 'assets/css/selettore.css', dirname( __DIR__ ) . '/mee-lang.php' ) : '' );

		if ( '' === (string) $indirizzo ) {
			return;
		}

		wp_enqueue_style( 'mee-lang-selettore', $indirizzo, array(), $versione );
	}
}

if ( ! defined( 'MEE_LANG_SELETTORE' ) ) {
	define( 'MEE_LANG_SELETTORE', true );

	add_shortcode( 'mee_lang_lingue', 'mee_lang_selettore_shortcode' );
	/* Tema classico o page builder: il menu' vero di WordPress. */
	add_filter( 'wp_nav_menu_items', 'mee_lang_selettore_nel_menu', 10, 2 );
	/* Tema a blocchi (Twenty Twenty-Five, il tema di serie): il blocco
	   Navigazione. Senza questo, sul tema piu' usato il selettore non usciva. */
	add_filter( 'render_block', 'mee_lang_selettore_nel_blocco', 10, 2 );
	/* Il foglio di stile, sulla parte pubblica. */
	add_action( 'wp_enqueue_scripts', 'mee_lang_selettore_asset' );
}

if ( ! function_exists( 'mee_lang_selettore_nel_footer' ) ) {
	/**
	 * [26/10/2026] IL SELETTORE IN FONDO ALLA PAGINA, SOPRA IL FOOTER.
	 *
	 * «ci dev'essere un selettore anche per il footer in fondo: uno sopra
	 * il menu e uno sopra il footer, tutti e due opzionali». Questo e' quello del footer: si
	 * accende dalle impostazioni, e se e' spento non stampa niente.
	 *
	 * @return void
	 */
	function mee_lang_selettore_nel_footer() {
		if ( function_exists( 'mee_lang_altro_plugin_attivo' ) && mee_lang_altro_plugin_attivo() ) {
			return;
		}
		if ( ! get_option( 'mee_lang_selettore_footer', 0 ) ) {
			return;
		}
		if ( function_exists( 'is_admin' ) && is_admin() ) {
			return;
		}
		$html = mee_lang_selettore_elenco();
		if ( '' === $html ) {
			return;
		}
		$permessi = function_exists( 'wp_kses_allowed_html' ) ? wp_kses_allowed_html( 'post' ) : array();
		if ( ! isset( $permessi['a'] ) || ! is_array( $permessi['a'] ) ) {
			$permessi['a'] = array();
		}
		$permessi['a']['hreflang'] = true;
		echo wp_kses( '<div class="mee-lang-selettore mee-lang-selettore-footer">' . $html . '</div>', $permessi );
	}
	add_action( 'wp_footer', 'mee_lang_selettore_nel_footer' );
}


