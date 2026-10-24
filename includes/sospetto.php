<?php
/**
 * mee-lang - il sospetto: questo blocco e' ANCORA nella lingua di partenza?
 *
 * [9/10/2026] Il problema vero, detto dal titolare guardando la stanza:
 * la copia tradotta nasce con dentro il testo della lingua di partenza (e'
 * cosi' che funziona la copia), e la stanza mostra quel testo nel campo della
 * lingua di arrivo. Chi traduce non si accorge che quel blocco e' ancora in
 * italiano.
 *
 * Questo motore lo dice, blocco per blocco: "guarda, qui c'e' ancora
 * l'originale" oppure "questo sembra ancora in italiano".
 *
 * E' un AVVISO, MAI UN BLOCCO. Il traduttore puo' avere ragione lui: il motore
 * non decide niente, non tocca niente, non salva niente. Dice soltanto quello
 * che vede, e quando non e' sicuro sta zitto.
 *
 * Regole dure rispettate: funzioni procedurali con prefisso mee_lang_,
 * commenti in italiano, niente classi, niente eval, nessuna soppressione dei
 * filtri, nessuna chiamata di rete, nessun parser HTML del DOM, nessuna
 * libreria esterna, nessuna opzione letta e nessun dato scritto.
 * E' puro calcolo su stringhe.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Le parole comunissime di ogni lingua, scritte a mano.
 *
 * Sono parole CORTE e FREQUENTI, in minuscolo e SENZA ACCENTI (l'accento lo
 * toglie mee_lang_sospetto_pulisci prima di contare). Non e' un vocabolario:
 * e' un elenco di indizi. Bastano poche parole per riconoscere una lingua,
 * e con l'elenco corto il motore sbaglia di meno.
 *
 * Le sovrapposizioni fra lingue (la parola "de" e' francese e olandese, "e"
 * e' italiana e portoghese) NON sono un difetto: sono il motivo per cui il
 * verdetto chiede almeno 6 parole contate e il doppio di distacco.
 *
 * Filtrabile con `mee_lang_sospetto_parole_filtro`: chi vuole aggiungere
 * parole (un dialetto, un gergo, una lingua nostra) non aspetta una versione
 * nuova del plugin.
 *
 * @return array codice lingua => elenco di parole.
 */
if ( ! function_exists( 'mee_lang_sospetto_parole' ) ) {
	function mee_lang_sospetto_parole() {
		$parole = array(
			'it' => array(
				'il', 'lo', 'la', 'i', 'gli', 'le', 'un', 'una', 'di', 'del', 'della', 'dei', 'delle',
				'che', 'e', 'ed', 'per', 'con', 'non', 'sono', 'in', 'nel', 'nella', 'al', 'alla',
				'si', 'ma', 'come', 'piu', 'perche', 'anche', 'questo', 'questa', 'da', 'su', 'se',
				'ci', 'ho', 'hai', 'ha', 'essere', 'stato', 'quando', 'dove', 'cosa', 'tutto', 'tutti',
				'molto', 'bene', 'solo', 'senza', 'tra', 'fra', 'ancora', 'dopo', 'prima', 'due', 'tre',
				'cosi', 'mio', 'mia', 'suo', 'sua', 'noi', 'voi', 'loro',
			),
			'en' => array(
				'the', 'and', 'of', 'to', 'in', 'is', 'a', 'that', 'for', 'with', 'you', 'it', 'on',
				'are', 'as', 'be', 'this', 'have', 'from', 'not', 'but', 'they', 'we', 'at', 'was',
				'will', 'can', 'if', 'or', 'an', 'my', 'your', 'all', 'so', 'do', 'has', 'had',
				'there', 'their', 'what', 'when', 'who', 'how', 'more', 'no', 'one', 'two', 'three',
				'very', 'just', 'about', 'into',
			),
			'de' => array(
				'der', 'die', 'das', 'und', 'ist', 'nicht', 'ein', 'eine', 'einen', 'einem', 'eines',
				'mit', 'von', 'auf', 'zu', 'zum', 'zur', 'den', 'dem', 'des', 'sich', 'auch', 'es',
				'im', 'am', 'werden', 'wird', 'oder', 'aber', 'als', 'bei', 'aus', 'nach', 'wie',
				'wir', 'sie', 'er', 'ihr', 'ich', 'du', 'man', 'noch', 'nur', 'sehr', 'kann', 'muss',
				'sind', 'war', 'haben', 'hat', 'diese', 'dieser', 'dieses', 'fuer', 'in',
			),
			'nl' => array(
				'de', 'het', 'een', 'en', 'van', 'is', 'dat', 'niet', 'met', 'voor', 'op', 'je', 'ik',
				'te', 'zijn', 'er', 'als', 'ook', 'aan', 'die', 'in', 'bij', 'om', 'naar', 'dan',
				'maar', 'wij', 'ze', 'dit', 'deze', 'heeft', 'wordt', 'kan', 'nog', 'wel', 'geen',
				'heel', 'twee', 'drie',
			),
			'fr' => array(
				'le', 'la', 'les', 'de', 'et', 'un', 'une', 'est', 'que', 'pour', 'dans', 'pas',
				'vous', 'des', 'du', 'en', 'il', 'elle', 'qui', 'ne', 'sur', 'au', 'aux', 'ce', 'se',
				'sont', 'avec', 'plus', 'nous', 'je', 'ou', 'mais', 'comme', 'tout', 'faire', 'dit',
				'ont', 'etre', 'cette', 'ces', 'mon', 'ton', 'son', 'tres', 'bien', 'deux', 'trois',
			),
			'es' => array(
				'el', 'la', 'los', 'las', 'de', 'y', 'un', 'una', 'es', 'que', 'para', 'con', 'no',
				'del', 'se', 'en', 'por', 'como', 'mas', 'pero', 'sus', 'le', 'ha', 'o', 'este', 'esta',
				'son', 'al', 'lo', 'muy', 'sin', 'sobre', 'entre', 'cuando', 'donde', 'todo', 'todos',
				'dos', 'tres', 'mi', 'tu', 'su', 'hay',
			),
			'pt' => array(
				'o', 'a', 'os', 'as', 'de', 'e', 'um', 'uma', 'que', 'para', 'com', 'nao', 'do', 'da',
				'em', 'no', 'na', 'se', 'por', 'como', 'mais', 'mas', 'ao', 'dos', 'das', 'seu', 'sua',
				'esta', 'este', 'sao', 'foi', 'ser', 'tem', 'muito', 'sem', 'sobre', 'entre', 'quando',
				'onde', 'todo', 'todos', 'dois', 'tres', 'meu',
			),
		);

		return apply_filters( 'mee_lang_sospetto_parole_filtro', $parole );
	}
}

/**
 * Toglie gli accenti e abbassa le maiuscole, senza mbstring obbligatorio.
 *
 * La tabella e' scritta a mano di proposito: niente intl, niente librerie.
 * Copre le vocali accentate vere delle sette lingue piu' le forme senza
 * accento che la gente scrive davvero (perche, piu, cosi).
 *
 * @param string $testo Testo di partenza.
 * @return string Testo minuscolo e senza accenti.
 */
if ( ! function_exists( 'mee_lang_sospetto_pulisci' ) ) {
	function mee_lang_sospetto_pulisci( $testo ) {
		$testo = (string) $testo;
		$testo = function_exists( 'mb_strtolower' ) ? mb_strtolower( $testo, 'UTF-8' ) : strtolower( $testo );

		/* a' e' la forma senza accento che si scrive in fretta; le lettere
		   accentate vere stanno qui sotto, in minuscolo. */
		$accenti = array(
			'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a', 'ã' => 'a', 'å' => 'a',
			'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
			'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
			'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'õ' => 'o',
			'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
			'ç' => 'c', 'ñ' => 'n', 'ý' => 'y', 'ÿ' => 'y',
			'æ' => 'ae', 'œ' => 'oe', 'ß' => 'ss',
		);

		return strtr( $testo, $accenti );
	}
}

/**
 * La lingua piu' probabile di un testo, col punteggio e col grado di fiducia.
 *
 * Come si conta, e perche' cosi': si spezza il testo in parole (tutto cio' che
 * non e' lettera separa), si abbassano le maiuscole, si tolgono gli accenti, e
 * si conta quante parole cadono nell'elenco di ogni lingua.
 *
 * `sicura` e' true SOLO se:
 *  - almeno 6 parole sono state contate in tutto (sotto quella soglia un testo
 *    e' troppo corto per dire qualunque cosa);
 *  - la prima lingua stacca la seconda di almeno il doppio (oppure la seconda
 *    ha zero).
 * Testo corto o pareggio = `sicura` false e `lingua` vuota: il motore tace
 * invece di sparare.
 *
 * @param string $testo Testo da guardare.
 * @return array array( 'lingua' => codice o '', 'punti' => array, 'sicura' => bool ).
 */
if ( ! function_exists( 'mee_lang_sospetto_lingua_probabile' ) ) {
	function mee_lang_sospetto_lingua_probabile( $testo ) {
		$parole = mee_lang_sospetto_parole();
		if ( ! is_array( $parole ) ) {
			$parole = array();
		}

		/* Gli elenchi si girano in mappe: cercare una parola diventa
		   isset(), cioe' velocissimo anche su un testo lungo. */
		$mappe = array();
		$punti = array();
		foreach ( $parole as $codice => $elenco ) {
			$mappe[ $codice ] = array();
			$punti[ $codice ] = 0;
			if ( is_array( $elenco ) ) {
				foreach ( $elenco as $parola ) {
					$mappe[ $codice ][ (string) $parola ] = true;
				}
			}
		}

		$pulito = mee_lang_sospetto_pulisci( $testo );
		$pezzi  = array();
		if ( '' !== trim( $pulito ) ) {
			$pezzi = preg_split( '/[^\p{L}]+/u', $pulito, -1, PREG_SPLIT_NO_EMPTY );
			if ( ! is_array( $pezzi ) ) {
				$pezzi = array();
			}
		}

		$contate = 0;
		foreach ( $pezzi as $pezzo ) {
			$trovata = false;
			foreach ( $mappe as $codice => $mappa ) {
				if ( isset( $mappa[ $pezzo ] ) ) {
					$punti[ $codice ]++;
					$trovata = true;
				}
			}
			if ( $trovata ) {
				$contate++;
			}
		}

		/* La prima e la seconda lingua. In caso di pareggio vince la prima
		   incontrata nell'elenco, ma il pareggio porta `sicura` a false. */
		$prima      = '';
		$primo      = 0;
		$secondo    = 0;
		foreach ( $punti as $codice => $valore ) {
			if ( $valore > $primo ) {
				$secondo = $primo;
				$primo   = $valore;
				$prima   = (string) $codice;
			} elseif ( $valore > $secondo ) {
				$secondo = $valore;
			}
		}

		$sicura = ( $contate >= 6 && $primo > 0 && $primo >= ( 2 * $secondo ) );

		return array(
			'lingua' => $sicura ? $prima : '',
			'punti'  => $punti,
			'sicura' => $sicura,
		);
	}
}

/**
 * Il testo tradotto e' ANCORA quello di partenza?
 *
 * Si confrontano le due stringhe dopo aver tolto tag HTML, spazi doppi e a
 * capo, e dopo aver abbassato le maiuscole. Un campo vuoto NON e' "ancora in
 * italiano": e' vuoto, e lo dice mee_lang_sospetto_esito con lo stato
 * 'vuoto'. Per questo qui il tradotto vuoto vale false.
 *
 * @param string $tradotto Il testo nel campo della lingua di arrivo.
 * @param string $sorgente Il testo nella lingua di partenza.
 * @return bool true se sono lo stesso testo.
 */
if ( ! function_exists( 'mee_lang_sospetto_uguale' ) ) {
	function mee_lang_sospetto_uguale( $tradotto, $sorgente ) {
		$tradotto = mee_lang_sospetto_normale( $tradotto );
		$sorgente = mee_lang_sospetto_normale( $sorgente );

		if ( '' === $tradotto ) {
			return false;
		}

		return $tradotto === $sorgente;
	}
}

/**
 * La forma normalizzata di un testo per il confronto: senza tag HTML, senza
 * spazi doppi, senza a capo, in minuscolo.
 *
 * @param string $testo Testo da normalizzare.
 * @return string Testo normalizzato.
 */
if ( ! function_exists( 'mee_lang_sospetto_normale' ) ) {
	function mee_lang_sospetto_normale( $testo ) {
		$testo = wp_strip_all_tags( (string) $testo );
		$testo = function_exists( 'mb_strtolower' ) ? mb_strtolower( $testo, 'UTF-8' ) : strtolower( $testo );
		$testo = preg_replace( '/\s+/u', ' ', $testo );
		if ( ! is_string( $testo ) ) {
			$testo = '';
		}

		return trim( $testo );
	}
}

/**
 * Il codice lingua ridotto alla lingua madre, per confrontarlo con la tabella.
 *
 * "pt-br" e "pt_BR" valgono "pt": le nostre sette lingue sono quelle, e una
 * variante regionale non deve far mancare un avviso.
 *
 * @param string $codice Codice lingua.
 * @return string Codice base, o stringa vuota.
 */
if ( ! function_exists( 'mee_lang_sospetto_codice' ) ) {
	function mee_lang_sospetto_codice( $codice ) {
		$codice = strtolower( trim( (string) $codice ) );
		if ( '' === $codice ) {
			return '';
		}

		$parole = mee_lang_sospetto_parole();
		if ( isset( $parole[ $codice ] ) ) {
			return $codice;
		}

		$pezzi = explode( '-', $codice );
		if ( isset( $pezzi[0] ) && '' !== $pezzi[0] ) {
			return $pezzi[0];
		}

		return '';
	}
}

/**
 * Il verdetto per UN blocco della stanza.
 *
 * L'ordine delle regole non si cambia:
 *  1. campo vuoto            -> 'vuoto' (non e' un difetto: e' da riempire);
 *  2. testo identico         -> 'uguale' (il caso piu' frequente e il piu' utile);
 *  3. lingua probabile DIVERSA dalla lingua di arrivo e UGUALE a quella di
 *     partenza -> 'altra_lingua';
 *  4. tutto il resto         -> 'ok'.
 *
 * Se la lingua probabile non e' sicura NON si accusa nessuno: 'ok'. Il motore
 * e' un avviso, mai un blocco.
 *
 * @param string $tradotto Testo nel campo della lingua di arrivo.
 * @param string $sorgente Testo nella lingua di partenza.
 * @param string $da       Codice della lingua di partenza.
 * @param string $a        Codice della lingua di arrivo.
 * @return array array( 'stato' => ..., 'lingua' => ..., 'messaggio' => ... ).
 */
if ( ! function_exists( 'mee_lang_sospetto_esito' ) ) {
	function mee_lang_sospetto_esito( $tradotto, $sorgente, $da, $a ) {
		$vuoto = array( 'stato' => 'vuoto', 'lingua' => '', 'messaggio' => '' );
		if ( '' === mee_lang_sospetto_normale( $tradotto ) ) {
			return $vuoto;
		}

		if ( mee_lang_sospetto_uguale( $tradotto, $sorgente ) ) {
			return array(
				'stato'     => 'uguale',
				'lingua'    => '',
				'messaggio' => __( 'Questo blocco e\' ancora uguale all\'originale.', 'mee-lang' ),
			);
		}

		$da = mee_lang_sospetto_codice( $da );
		$a  = mee_lang_sospetto_codice( $a );

		$probabile = mee_lang_sospetto_lingua_probabile( $tradotto );
		$lingua    = ( ! empty( $probabile['sicura'] ) ) ? (string) $probabile['lingua'] : '';

		if ( '' !== $lingua && $lingua !== $a && $lingua === $da ) {
			return array(
				'stato'     => 'altra_lingua',
				'lingua'    => $lingua,
				'messaggio' => mee_lang_sospetto_frase_lingua( $lingua ),
			);
		}

		return array( 'stato' => 'ok', 'lingua' => '', 'messaggio' => '' );
	}
}

/**
 * La frase pronta per l'utente quando il blocco sembra ancora nella lingua di
 * partenza. I nomi sono in italiano, perche' la stanza parla italiano.
 *
 * @param string $codice Codice lingua.
 * @return string Frase tradotta.
 */
if ( ! function_exists( 'mee_lang_sospetto_frase_lingua' ) ) {
	function mee_lang_sospetto_frase_lingua( $codice ) {
		$nomi = array(
			'it' => 'italiano',
			'en' => 'inglese',
			'de' => 'tedesco',
			'nl' => 'olandese',
			'fr' => 'francese',
			'es' => 'spagnolo',
			'pt' => 'portoghese',
		);

		if ( isset( $nomi[ $codice ] ) ) {
			/* translators: %s: nome della lingua (italiano, inglese...). */
			return sprintf( __( 'Sembra ancora in %s.', 'mee-lang' ), $nomi[ $codice ] );
		}

		return __( 'Sembra scritto in un\'altra lingua.', 'mee-lang' );
	}
}
