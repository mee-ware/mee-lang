<?php
/**
 * mee-lang - la segmentazione: spezzare un contenuto in CODICE e TESTO.
 *
 * Il problema che risolve questo file, in una riga: dentro `post_content` di
 * una pagina WordPress c'e' di tutto - commenti del block editor, shortcode,
 * HTML, entita' - e al traduttore si deve mandare SOLO il testo. Il codice deve
 * tornare al suo posto IDENTICO: se si perde un `<!-- wp:paragraph -->` la
 * pagina del cliente si apre come testo piatto, se si perde un `href` il link
 * muore.
 *
 * La regola che comanda su tutte, scritta per esteso perche' e' la ragione per
 * cui questo file esiste: **l'unione dei valori dei segmenti, nell'ordine,
 * deve dare ESATTAMENTE la stringa di partenza**. Si chiama round-trip. Se
 * questa regola si rompe, il plugin distrugge le pagine dei clienti: vale piu'
 * di qualunque traduzione.
 *
 * Percio':
 * - nessuna normalizzazione degli spazi dentro `mee_lang_segmenta()`: quello
 *   che esce e' identico, byte per byte, a quello che entra;
 * - quando c'e' un dubbio si tiene l'ORIGINALE (mai un buco, mai una stringa
 *   vuota al posto di un paragrafo);
 * - se il traduttore mangia un segnaposto si butta la traduzione di quel
 *   segmento, non si rattoppa il link.
 *
 * Scelte di casa (dichiarate, non incidenti):
 * - `{{MEE1}}`, `{{MEE2}}`, ... sono i segnaposto che mettiamo al posto delle
 *   cose da non tradurre dentro un segmento di testo (indirizzi, attributi,
 *   entita' HTML). Il traduttore li vede e li ricopia: sono l'unico modo per
 *   dirgli "questo non si tocca" senza chiamare nessun servizio.
 * - I numeri dei segnaposto NON partono per forza da 1: si parte sopra al piu'
 *   alto `{{MEEn}}` gia' presente nel testo dell'utente, cosi' un testo che
 *   contiene per conto suo la scritta `{{MEE1}}` non viene scambiato per un
 *   nostro segnaposto.
 * - `mee_lang_protegge()` protegge gli attributi SOLO per quello che capita
 *   dentro un segmento di testo (cioe' un attributo scritto senza il suo tag,
 *   cosa che capita con i contenuti incollati a mano). I tag veri con i loro
 *   attributi sono gia' fuori dal testo: li ha gia' presi il segmentatore, e
 *   per questo `mee_lang_segmenta()` e' la PRIMA difesa e `protegge()` la
 *   seconda.
 * - Niente libreria HTML esterna: `preg_split`/`preg_match_all` e tante prove.
 *   `Masterminds/html5-php` servira' solo per Elementor, che e' un caso a
 *   parte e non e' in questo giro.
 *
 * Regole dure rispettate: funzioni procedurali con prefisso `mee_lang_`,
 * commenti in italiano, niente classi, nessuna chiamata di rete, nessun
 * `suppress_filters`, nessun `eval`, `mb_*` su tutto il testo multibyte.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Il testo di un pezzo e' codice invece che testo?
 *
 * Il pezzo arriva da `preg_split`: o e' uno dei separatori (commento, tag,
 * shortcode) o e' il testo in mezzo. Si riconosce dall'inizio, non dalla
 * lunghezza: una scritta corta come `[a]` e' codice lo stesso.
 */
if ( ! function_exists( 'mee_lang_pezzo_e_codice' ) ) {
	function mee_lang_pezzo_e_codice( $pezzo ) {
		return 1 === preg_match( '/\A(?:<!--|<[a-zA-Z\/!?]|\[)/', (string) $pezzo );
	}
}

/**
 * Spezza un contenuto in segmenti: `array( 'tipo' => 'testo'|'codice', 'valore' => string )`.
 *
 * L'unione dei `valore` nell'ordine, concatenata, e' ESATTAMENTE la stringa di
 * partenza (round-trip). Questa e' la promessa che tiene in piedi tutto il
 * resto: senza, il plugin distrugge le pagine dei clienti.
 *
 * Cosa finisce in 'codice' (elenco chiuso):
 * - i commenti del block editor: `<!-- wp:paragraph -->`, `<!-- /wp:paragraph -->`,
 *   `<!-- wp:image {"id":12} -->` (il commento si prende INTERO, parentesi
 *   graffe comprese: se si spezzasse, il block editor non riconoscerebbe piu'
 *   il blocco);
 * - i tag HTML con tutti i loro attributi, compresi i valori con `>` dentro
 *   le virgolette (`<img alt="cane > gatto">`);
 * - gli shortcode `[...]`, compresi `[mee-cooking]`, `[gallery ids="1,2"]` e i
 *   doppi `[[testo]]`.
 *
 * Tutto il resto e' 'testo'. I segmenti di testo adiacenti si FONDONO in uno
 * solo (i due lati di un commento sono un testo solo), ma **un pezzo di soli
 * spazi resta un segmento suo**: non si butta mai, perche' ogni byte del
 * contenuto deve ritrovarsi in un segmento e la concatenazione nell'ordine deve
 * dare la stringa di partenza carattere per carattere. E' la regola che
 * comanda: se questo file perde un byte, perde una pagina di un cliente. Un
 * segmento di soli spazi NON e' "da tradurre" (lo scarta
 * `mee_lang_segmenti_da_tradurre()`), quindi al traduttore non arriva e non
 * cambia mai posto.
 *
 * Un contenuto vuoto torna `array()`: nessun segmento, nessun problema.
 *
 * @param string $contenuto Il post_content (o un titolo, o un riassunto).
 * @return array Elenco di segmenti, in ordine.
 */
if ( ! function_exists( 'mee_lang_segmenta' ) ) {
	function mee_lang_segmenta( $contenuto ) {
		$contenuto = (string) $contenuto;
		if ( '' === $contenuto ) {
			return array();
		}

		/* Un separatore solo per tutte e tre le famiglie di codice, in
		   quest'ordine: prima i commenti (cosi' un commento che contiene un
		   tag non viene spezzato), poi i tag, poi gli shortcode. */
		$espressione = '/('
			. '<!--.*?-->'                                     /* commento del block editor */
			. '|<[a-zA-Z\/!?]'                                 /* tag: nome ... */
			. '(?:"[^"]*"' . '|\'[^\']*\'|[^<>"\'])*'          /* ... attributi, con > e < dentro le virgolette */
			. '\/?>?'                                          /* chiusura, anche di un tag senza > finale */
			. '|\[[^\[\]]*\]'                                  /* shortcode: [mee-cooking], [gallery ids="1,2"] */
			. ')/s';

		$pezzi = preg_split( $espressione, $contenuto, -1, PREG_SPLIT_DELIM_CAPTURE );
		if ( false === $pezzi ) {
			/* Non deve succedere (l'espressione e' valida), ma se succede si
			   tiene tutto come un blocco di testo: il round-trip regge. */
			return array(
				array(
					'tipo'   => 'testo',
					'valore' => $contenuto,
				),
			);
		}

		$segmenti = array();
		$testo    = null; /* il testo che si sta accumulando, in attesa del prossimo pezzo di codice */

		foreach ( $pezzi as $pezzo ) {
			if ( '' === $pezzo ) {
				continue;
			}

			if ( mee_lang_pezzo_e_codice( $pezzo ) ) {
				/* Prima di un pezzo di codice si chiude il testo accumulato.
				   Se e' tutto spazi si chiude LO STESSO come segmento suo: non
				   si butta (il round-trip deve restare esatto) e non si
				   attacca al testo che viene dopo, se no un a capo cambierebbe
				   posto invece di restare dov'e'. Non e' un problema: un
				   segmento di soli spazi NON e' "da tradurre" (lo scarta
				   `mee_lang_segmenti_da_tradurre()`), quindi al traduttore non
				   arriva mai. */
				if ( null !== $testo ) {
					$segmenti[] = array(
						'tipo'   => 'testo',
						'valore' => $testo,
					);
					$testo = null;
				}
				$segmenti[] = array(
					'tipo'   => 'codice',
					'valore' => (string) $pezzo,
				);
				continue;
			}

			/* Testo: si accumula, cosi' i due lati di un commento fanno un
			   segmento solo. */
			$testo = ( null === $testo ) ? (string) $pezzo : $testo . (string) $pezzo;
		}

		if ( null !== $testo ) {
			$segmenti[] = array(
				'tipo'   => 'testo',
				'valore' => $testo,
			);
		}

		return $segmenti;
	}
}

/**
 * I segmenti che vale la pena tradurre: `array( 'indice' => int, 'testo' => string )`.
 *
 * L'indice e' la posizione del segmento dentro `mee_lang_segmenta()`, ed e' la
 * chiave con cui `mee_lang_rimonta()` rimette la traduzione al suo posto.
 *
 * Cosa si scarta e cosa no lo decide `mee_lang_vale_la_pena()`, che sta qui
 * sotto con tutte le regole scritte per esteso: qui si guarda solo il tipo del
 * segmento. I segmenti di 'codice' non si mandano MAI a un traduttore.
 *
 * @param string $contenuto Il contenuto da cui estrarre il testo.
 * @return array Elenco di `array( 'indice' => int, 'testo' => string )`.
 */
if ( ! function_exists( 'mee_lang_segmenti_da_tradurre' ) ) {
	function mee_lang_segmenti_da_tradurre( $contenuto ) {
		$da_tradurre = array();

		foreach ( mee_lang_segmenta( $contenuto ) as $indice => $segmento ) {
			if ( 'testo' !== $segmento['tipo'] ) {
				continue;
			}
			if ( mee_lang_vale_la_pena( (string) $segmento['valore'] ) ) {
				$da_tradurre[] = array(
					'indice' => (int) $indice,
					'testo' => (string) $segmento['valore'],
				);
			}
		}

		return $da_tradurre;
	}
}

/**
 * Gli indirizzi che si possono cambiare per lingua, nell'ordine in cui stanno
 * nel contenuto.
 *
 * Un indirizzo non e' testo: non si traduce e non passa dal traduttore. Pero'
 * un video o un PDF possono avere un indirizzo diverso nella copia, e allora
 * serve sapere DOVE sta ogni indirizzo per rimetterlo al suo posto senza
 * toccare il resto. Si guardano i segmenti di `mee_lang_segmenta()`: nei
 * segmenti di codice (attributi, shortcode, HTML) si prendono tutti gli URL;
 * nei segmenti di testo solo quelli che sono l'intero segmento, perche' un URL
 * dentro una frase e' testo e si traduce come prima.
 *
 * @param string $contenuto Il contenuto da leggere.
 * @return array Elenco di `array( 'url' => string, 'segmento' => int, 'inizio' => int )`.
 *               `inizio` e' la posizione dell'URL nella stringa intera, in byte.
 */
if ( ! function_exists( 'mee_lang_url_nel_contenuto_trova' ) ) {
	function mee_lang_url_nel_contenuto_trova( $contenuto ) {
		$contenuto = (string) $contenuto;
		$trovati   = array();
		$offset    = 0;

		foreach ( mee_lang_segmenta( $contenuto ) as $indice => $segmento ) {
			$valore = (string) $segmento['valore'];

			if ( 'codice' === $segmento['tipo'] ) {
				if ( preg_match_all( '~https?://[^\s"\'<>\]\[]+~i', $valore, $url, PREG_OFFSET_CAPTURE ) ) {
					foreach ( $url[0] as $uno ) {
						$trovati[] = array(
							'url'      => (string) $uno[0],
							'segmento' => (int) $indice,
							'inizio'   => $offset + (int) $uno[1],
						);
					}
				}
			} else {
				$pulito = trim( $valore );
				if ( '' !== $pulito && 1 === preg_match( '~\Ahttps?://\S+\z~i', $pulito ) ) {
					$pos = strpos( $valore, $pulito );
					$trovati[] = array(
						'url'      => $pulito,
						'segmento' => (int) $indice,
						'inizio'   => $offset + ( false === $pos ? 0 : $pos ),
					);
				}
			}

			$offset += strlen( $valore );
		}

		return $trovati;
	}
}

/**
 * Scioglie le entita' HTML di un indirizzo per confrontarlo con quello scritto
 * a mano. `&amp;` e `&` sono lo stesso indirizzo: se l'utente non cambia
 * niente, il salvataggio non deve riscrivere il contenuto.
 *
 * @param string $url L'indirizzo come sta nel contenuto o nel campo.
 * @return string L'indirizzo sciolto.
 */
if ( ! function_exists( 'mee_lang_url_decodifica' ) ) {
	function mee_lang_url_decodifica( $url ) {
		$url     = (string) $url;
		$sciolto = html_entity_decode( $url, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return is_string( $sciolto ) ? $sciolto : $url;
	}
}

/**
 * L'indirizzo della copia e' diverso da quello dell'originale?
 *
 * Il confronto si fa sulle forme sciolte, non sui byte: un `&amp;` scritto
 * dall'editor non e' una traduzione. Due indirizzi vuoti sono uguali.
 *
 * @param string $originale L'indirizzo dell'originale.
 * @param string $copia     L'indirizzo della copia.
 * @return bool
 */
if ( ! function_exists( 'mee_lang_url_cambiato' ) ) {
	function mee_lang_url_cambiato( $originale, $copia ) {
		return trim( mee_lang_url_decodifica( $originale ) ) !== trim( mee_lang_url_decodifica( $copia ) );
	}
}

/**
 * Rimette gli indirizzi nuovi al loro posto, lasciando identico tutto il resto.
 *
 * Le sostituzioni sono indicizzate come `mee_lang_url_nel_contenuto_trova()`: si sostituisce
 * l'URL numero N con il valore N. Un indirizzo vuoto o uguale all'originale
 * non si tocca, cosi' i byte di un URL non modificato restano quelli di prima.
 *
 * @param string $contenuto    Il contenuto da cambiare.
 * @param array  $sostituzioni `array( indice => nuovo_url )`.
 * @return string Il contenuto con gli indirizzi nuovi.
 */
if ( ! function_exists( 'mee_lang_url_rimonta' ) ) {
	function mee_lang_url_rimonta( $contenuto, $sostituzioni ) {
		$contenuto    = (string) $contenuto;
		$sostituzioni = is_array( $sostituzioni ) ? $sostituzioni : array();

		if ( array() === $sostituzioni ) {
			return $contenuto;
		}

		$trovati = mee_lang_url_nel_contenuto_trova( $contenuto );
		$fuori   = '';
		$pos     = 0;

		foreach ( $trovati as $indice => $trovato ) {
			if ( ! array_key_exists( $indice, $sostituzioni ) ) {
				continue;
			}

			$nuovo = $sostituzioni[ $indice ];
			if ( ! is_string( $nuovo ) || '' === trim( $nuovo ) ) {
				continue;
			}

			$inizio = (int) $trovato['inizio'];
			if ( $inizio < $pos ) {
				continue;
			}

			$fuori .= substr( $contenuto, $pos, $inizio - $pos ) . $nuovo;
			$pos    = $inizio + strlen( (string) $trovato['url'] );
		}

		return $fuori . substr( $contenuto, $pos );
	}
}

/**
 * Vale la pena mandare questo testo a un traduttore?
 *
 * Si scarta (elenco chiuso, non si scarta niente altro):
 * - il testo vuoto o di soli spazi;
 * - il testo senza nemmeno una lettera vera (`123`, `€ 12,50`, `2026-10-08`,
 *   `15%`, `——`): numeri e simboli si scrivono uguali in tutte le lingue;
 * - il testo di MENO di 2 caratteri E senza lettere accentate E senza spazi:
 *   un `-`, un `*` o una `c` da soli non valgono una chiamata all'API. Un
 *   titolo di un carattere e' raro; un paragrafo lungo no, e non si scarta mai.
 *
 * Le ENTITA' HTML si guardano per quello che sono, non per come si scrivono:
 * `&nbsp;` e `&amp;` dentro non hanno nessuna parola (sono uno spazio e una
 * `&`), quindi si scartano; `&egrave;` da solo e' una lettera accentata, quindi
 * NON si scarta. Senza questo, `&nbsp;` passerebbe perche' contiene le lettere
 * `n`, `b`, `s`, `p`.
 *
 * "Lettera" vuol dire lettera vera in QUALUNQUE alfabeto (arabo, cinese,
 * greco): si guarda il carattere, non la lunghezza in byte - `à` e' un
 * carattere, non due.
 *
 * Il calcolo dell'ultima regola si fa sul testo ORIGINALE (entita' comprese),
 * non su quello sciolto: `&egrave;` e' lungo 8 caratteri ma dentro c'e' UNA
 * lettera sola, e la regola "meno di 2 caratteri" non e' fatta per buttarlo
 * via. Quello che conta e' se dentro c'e' una lettera accentata.
 */
if ( ! function_exists( 'mee_lang_vale_la_pena' ) ) {
	function mee_lang_vale_la_pena( $testo ) {
		$testo = (string) $testo;
		if ( '' === trim( $testo ) ) {
			return false;
		}

		/* [16/11/2026] UN INDIRIZZO DA SOLO NON SI TRADUCE.
		   Ordine del titolare: "i link che cazzo traduciamo? ... un bug pesante". Un pezzo che,
		   tolti spazi e a capo, e' soltanto un URL `https?://...` non e' testo: resta com'e',
		   non ha finestra, non entra nei conteggi, e dopo il salvataggio e' identico byte per
		   byte (non e' nella lista dei pezzi, quindi `mee_lang_rimonta()` non lo tocca). Vale
		   anche quando nel contenuto l'indirizzo e' scritto con `&amp;` o `&#038;`: dentro non
		   ci sono spazi, quindi la forma dell'indirizzo non cambia il riconoscimento. Invece un
		   URL dentro una frase NON e' "solo un URL" e resta un pezzo da tradurre. */
		if ( 1 === preg_match( '/\Ahttps?:\/\/\S+\z/i', trim( $testo ) ) ) {
			return false;
		}

		/* [26/10/2026] IL RIPIEGO DEI VIDEO NON SI TRADUCE.
		   Ordine del titolare: «qui dentro c'e' scritto "Your browser does not support the video
		   tag": che cazzo devo tradurre?». E' il testo che il browser mostra solo se non sa
		   riprodurre il video: nella pagina non si vede mai, quindi non c'e' niente da tradurre
		   e non deve stare nell'elenco. */
		$ripieghi = array(
			'your browser does not support the video tag.',
			'your browser does not support the audio tag.',
			'il tuo browser non supporta il tag video.',
			'il tuo browser non supporta il tag audio.',
		);
		if ( in_array( strtolower( trim( $testo ) ), $ripieghi, true ) ) {
			return false;
		}

		/* Il testo senza le entita': `&egrave;` diventa `è`, `&nbsp;` diventa
		   uno spazio. Si usa per riconoscere il testo che, sotto le entita',
		   non ha niente dentro. */
		$sciolto = html_entity_decode( $testo, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		if ( null === $sciolto ) {
			$sciolto = $testo;
		}
		if ( '' === trim( $sciolto ) ) {
			return false; /* solo `&nbsp;` e roba cosi' */
		}

		/* Le entita' che restano (quelle che WordPress non conosce) si
		   buttano via, se no `&amp;` conterebbe come la parola "amp": il testo
		   contava come "lettere" solo per colpa della scritta
		   dell'entita'. */
		$lettere = preg_replace( '/[&][a-zA-Z0-9#]{1,32};/u', '', $sciolto );
		if ( null === $lettere ) {
			$lettere = $sciolto;
		}
		if ( '' === trim( $lettere ) || ! mee_lang_ha_lettere( $lettere ) ) {
			return false;
		}

		/* L'ultima regola si misura sul testo con le entita': `&egrave;` e'
		   lungo 8 caratteri ma dentro c'e' UNA lettera accentata, ed e' testo
		   da tradurre. Una lettera SEMPLICE da sola (`a`, `c`) no: si scarta.
		   Percio' non basta "c'e' una lettera": serve una lettera ACCENTATA,
		   cioe' fuori dall'ASCII (o con un segno che si attacca alla
		   lettera). */
		$ha_accentate = 1 === preg_match( '/[^\x00-\x7F]/u', $sciolto )
			&& 1 === preg_match( '/[^\x00-\x7F]/u', $lettere );
		$ha_segni     = 1 === preg_match( '/\p{M}/u', $lettere );
		$ha_spazi     = 1 === preg_match( '/\s/u', $testo );
		if ( mb_strlen( $testo, 'UTF-8' ) < 2 && ! $ha_accentate && ! $ha_segni && ! $ha_spazi ) {
			return false;
		}

		return true;
	}
}

/**
 * Il testo contiene almeno una lettera vera? (in qualunque alfabeto)
 *
 * Si tolgono numeri, punteggiatura, simboli, spazi e segni di controllo: se
 * resta qualcosa, quello e' testo da tradurre. Funziona con l'arabo e con il
 * cinese senza elencare gli alfabeti a mano.
 */
if ( ! function_exists( 'mee_lang_ha_lettere' ) ) {
	function mee_lang_ha_lettere( $testo ) {
		$resto = preg_replace( '/[\p{N}\p{P}\p{S}\p{Z}\p{C}]+/u', '', (string) $testo );
		if ( null === $resto ) {
			/* Testo non valido in UTF-8: non si rischia, si dice di no (il
			   testo non si traduce e resta quello del cliente). */
			return false;
		}
		return '' !== $resto;
	}
}

/**
 * Rimonta il contenuto: rimette le traduzioni al posto dei segmenti di testo.
 *
 * `$traduzioni` e' `array( indice => nuovo testo )`. Le regole:
 * - un indice NON presente resta com'era nell'originale (mai un buco, mai una
 *   stringa vuota al posto di un paragrafo);
 * - un indice che non esiste si ignora in silenzio;
 * - una traduzione vuota o di soli spazi si BUTTA e si tiene l'originale:
 *   meglio una frase in italiano che un paragrafo sparito;
 * - i segmenti di codice non si toccano MAI, nemmeno se qualcuno prova a
 *   passare il loro indice.
 *
 * Con `$traduzioni = array()` questo e' un round-trip: torna esattamente la
 * stringa di partenza.
 *
 * @param string $contenuto  Il contenuto originale.
 * @param array  $traduzioni array( indice => testo tradotto ).
 * @return string Il contenuto rimontato.
 */
if ( ! function_exists( 'mee_lang_rimonta' ) ) {
	function mee_lang_rimonta( $contenuto, $traduzioni ) {
		$traduzioni = is_array( $traduzioni ) ? $traduzioni : array();

		$fuori = '';
		foreach ( mee_lang_segmenta( $contenuto ) as $indice => $segmento ) {
			$pezzo = (string) $segmento['valore'];

			if ( 'testo' === $segmento['tipo'] && array_key_exists( $indice, $traduzioni ) ) {
				$nuovo = $traduzioni[ $indice ];
				/* Solo stringhe: un array o un oggetto qui e' un errore di chi
				   chiama, e non deve finire nel contenuto del cliente. */
				if ( is_string( $nuovo ) && '' !== trim( $nuovo ) ) {
					$pezzo = $nuovo;
				}
			}

			$fuori .= $pezzo;
		}

		return $fuori;
	}
}

/**
 * Il numero di partenza dei NOSTRI segnaposto per questo testo.
 *
 * Parte da 1, ma se nel testo c'e' gia' un `{{MEEn}}` si parte sopra al piu'
 * alto. Cosi' un `{{MEE1}}` scritto per conto suo dal cliente (o da un altro
 * plugin) non collide MAI con un nostro segnaposto: quello dell'utente resta
 * dov'e' e non viene rimappato, e il nostro primo numero e' diverso. La prova
 * 11 di `tests/segmenti.test.php` e' esattamente questo caso.
 *
 * @param string $testo Il testo di UN segmento.
 * @return int Il primo numero libero (1 se non c'e' nessun `{{MEEn}}`).
 */
if ( ! function_exists( 'mee_lang_segnaposto_base' ) ) {
	function mee_lang_segnaposto_base( $testo ) {
		$quanti = preg_match_all( '/\{\{MEE(\d+)\}\}/', (string) $testo, $trovati );
		if ( $quanti > 0 && ! empty( $trovati[1] ) ) {
			return max( array_map( 'intval', $trovati[1] ) ) + 1;
		}
		return 1;
	}
}

/**
 * Protegge quello che il traduttore non deve MAI vedere.
 *
 * Torna `array( 'testo' => string, 'posti' => array( '{{MEE1}}' => valore_vero ) )`.
 *
 * Cosa si protegge dentro un segmento di testo (elenco chiuso):
 * - gli indirizzi: `href="..."`, `src="..."`, `srcset="..."`, `action="..."`,
 *   `poster="..."`, `data-*="..."`. Si protegge l'attributo INTERO (nome e
 *   valore): se restasse `href=` fuori, il traduttore lo tradurrebbe;
 * - gli `id`, le `class` e gli `style`: sono nomi tecnici, non parole;
 * - i `{{...}}` gia' presenti nel testo dell'utente, MA NON i `{{MEEn}}`:
 *   quelli restano dov'erano e non si rimappano (vedi
 *   `mee_lang_segnaposto_base()`);
 * - i segnaposto degli shortcode scritti in mezzo al testo;
 * - le entita' HTML (`&nbsp;`, `&amp;`, `&#8217;`, `&#039;`): se il traduttore
 *   le tocca, l'apostrofo tipografico diventa un carattere strano.
 *
 * Se il traduttore vede un indirizzo, lo traduce, e il link si rompe: e' il
 * motivo per cui questa funzione esiste.
 *
 * @param string $testo Il testo di UN segmento (non tutto il contenuto).
 * @return array array( 'testo' => string, 'posti' => array ).
 */
if ( ! function_exists( 'mee_lang_protegge' ) ) {
	function mee_lang_protegge( $testo ) {
		$testo   = (string) $testo;
		$posti   = array();
		$prossim = mee_lang_segnaposto_base( $testo );

		/* UN PASSAGGIO SOLO, con tutte le famiglie in alternativa. Non si
		   possono fare piu' passaggi in fila: il secondo passaggio
		   ri-mangerebbe i segnaposto scritti dal primo. L'ordine delle
		   alternative conta, perche' il motore prende la prima che combacia:
		   prima le entita' (se no un `&amp;` dentro un attributo si spezza),
		   poi le cose con il loro nome davanti (`href=`, `id=`), poi i
		   `{{...}}` che c'erano gia' MA NON i nostri `{{MEEn}}` (quelli non si
		   toccano nemmeno: li ha gia' contati `mee_lang_segnaposto_base()` e
		   rimapparli sarebbe un giro inutile), infine gli shortcode.
		   Il primo segnaposto che scriviamo e' `{{MEE1}}` a meno che nel
		   testo non ci fosse gia' un `{{MEEn}}`: in quel caso si parte sopra,
		   cosi' non si collide mai. */
		$espressione = '/'
			. '[&][a-zA-Z][a-zA-Z0-9]{1,31};|[&]#[0-9]{1,7};|[&]#[xX][0-9a-fA-F]{1,6};'
			. '|\b(?:href|src|srcset|action|poster|cite|formaction|data-[a-zA-Z0-9_\-]+)\s*=\s*"[^"]*"'
			. '|\b(?:href|src|srcset|action|poster|cite|formaction|data-[a-zA-Z0-9_\-]+)\s*=\s*\'[^\']*\''
			. '|\b(?:href|src|srcset|action|poster|cite|formaction|data-[a-zA-Z0-9_\-]+)\s*=\s*[^\s<>"\']+'
			. '|\b(?:id|class|style)\s*=\s*"[^"]*"'
			. '|\b(?:id|class|style)\s*=\s*\'[^\']*\''
			. '|\{\{(?!MEE\d+\}\})[^{}]*\}\}'
			. '|\[[^\[\]]*\]'
			. '/i';

		$testo = preg_replace_callback(
			$espressione,
			function ( $trovato ) use ( &$posti, &$prossim ) {
				$segnaposto = '{{MEE' . $prossim . '}}';
				$prossim++;
				$posti[ $segnaposto ] = $trovato[0];
				return $segnaposto;
			},
			$testo
		);

		return array(
			'testo' => (string) $testo,
			'posti' => $posti,
		);
	}
}

/**
 * Tutti i segnaposto attesi ci sono, ESATTAMENTE una volta ciascuno?
 *
 * Serve a chi chiama per decidere: se e' `true` si puo' rimettere la
 * traduzione, se e' `false` si tiene l'originale (o si riprova). I modelli i
 * segnaposto li mangiano e li duplicano: e' previsto, non e' un caso raro.
 *
 * @param string $testo Il testo tornato dal traduttore.
 * @param array  $posti I posti come li ha dati `mee_lang_protegge()`.
 * @return bool
 */
if ( ! function_exists( 'mee_lang_segnaposto_ok' ) ) {
	function mee_lang_segnaposto_ok( $testo, $posti ) {
		$testo = (string) $testo;
		foreach ( (array) $posti as $segnaposto => $valore ) {
			$quante = substr_count( $testo, (string) $segnaposto );
			if ( 1 !== $quante ) {
				/* Zero (mangiato) o due o piu' (duplicato): non va bene
				   in nessuno dei due casi. */
				return false;
			}
		}
		return true;
	}
}

/**
 * Rimette i valori veri al posto dei segnaposto.
 *
 * ATTENZIONE, E' LA REGOLA PIU' IMPORTANTE DI QUESTO FILE: questa funzione si
 * chiama SOLO dopo che `mee_lang_segnaposto_ok()` ha detto `true`. Se un
 * segnaposto e' sparito dalla risposta del traduttore, la traduzione di quel
 * segmento si BUTTA e si tiene l'originale: meglio una frase in italiano che un
 * link rotto. Chi chiama lo fa cosi':
 *
 *     $prova = mee_lang_protegge( $testo );
 *     $tradotto = chiama_il_fornitore( $prova['testo'] );
 *     if ( mee_lang_segnaposto_ok( $tradotto, $prova['posti'] ) ) {
 *         $testo_finale = mee_lang_ripristina( $tradotto, $prova['posti'] );
 *     } // altrimenti: si tiene $testo, l'originale
 *
 * Se la guardia e' stata saltata e un segnaposto manca, questa funzione torna
 * l'originale protetto invece di scrivere una frase con un buco dentro: in
 * nessun caso si restituisce un testo mutilato.
 *
 * Si usa `strtr` (un passaggio solo): se il valore protetto contenesse per
 * conto suo la scritta di un segnaposto, non verrebbe riscritto una seconda
 * volta.
 *
 * @param string $testo Il testo tornato dal traduttore.
 * @param array  $posti I posti come li ha dati `mee_lang_protegge()`.
 * @return string Il testo con i valori veri rimessi al loro posto.
 */
if ( ! function_exists( 'mee_lang_ripristina' ) ) {
	function mee_lang_ripristina( $testo, $posti ) {
		$testo = (string) $testo;
		$posti = (array) $posti;
		if ( empty( $posti ) ) {
			return $testo;
		}
		if ( ! mee_lang_segnaposto_ok( $testo, $posti ) ) {
			/* Guardia saltata o segnaposto mangiato: NON si restituisce un
			   testo mutilato, si tiene quello che c'e' (l'originale protetto,
			   senza valori veri). Chi chiama deve aver gia' scartato la
			   traduzione: se non l'ha fatto, qui non si rompe niente. */
			return $testo;
		}
		return strtr( $testo, $posti );
	}
}
