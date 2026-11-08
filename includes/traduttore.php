<?php
/**
 * mee-lang - gli innesti verso i fornitori di traduzione.
 *
 * QUESTA E' LA PRESA UNICA verso l'esterno. Il progetto ha una regola sola, e
 * sta scritta per esteso perche' e' la ragione per cui questo file esiste: **noi
 * costruiamo la presa, non il fornitore**. Se domani Groq chiude, se ne apre un
 * altro, se il cliente vuole DeepL invece di OpenAI, si cambia una riga
 * nell'elenco qui sotto e nient'altro nel plugin: nessuna pagina, nessun
 * pulsante, nessun'altra funzione sa chi sta traducendo.
 *
 * Chi chiama non entra mai qui dentro per fornitore: chiama
 * `mee_lang_traduci_testo()` e basta. Dentro decide la memoria, il glossario e
 * il fornitore, in quest'ordine.
 *
 * Le tre promesse fatte al cliente, che si vedono in questo file:
 *  1. **una frase gia' tradotta non si paga mai due volte**: prima la memoria,
 *     e se la frase c'e' non parte nessuna chiamata di rete;
 *  2. **una traduzione scritta a mano non si tocca mai**, nemmeno se si preme
 *     "rifai";
 *  3. **la chiave API non si stampa e non si logga mai**: nei messaggi di errore
 *     si dice cosa e' andato storto, non qual e' la chiave.
 *
 * Regole dure rispettate: funzioni procedurali con prefisso `mee_lang_`,
 * commenti in italiano, niente classi, niente `suppress_filters`, niente `curl`
 * a mano (solo `wp_remote_post`), niente `eval`.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * L'elenco dei fornitori
 * ---------------------------------------------------------------------- */

/**
 * I fornitori che si possono scegliere, in un posto solo.
 *
 * Ogni voce dice: come si chiama (per il menu'), se vuole una chiave API, se
 * vuole un nome di modello, a che indirizzo si chiama e una nota in italiano
 * semplice che il pannello stampa sotto al menu'.
 *
 * `manuale` e' il primo ed e' la scelta di partenza: **nessuna traduzione
 * automatica** e' una scelta legittima, non un guasto. Chi la sceglie crea le
 * pagine vuote e le scrive lui, senza mandare niente fuori dal suo sito.
 *
 * L'elenco passa da un filtro (`mee_lang_fornitori`): se domani un modulo in
 * piu' aggiunge un fornitore, il pannello lo vede da solo, senza toccare una
 * riga di HTML.
 *
 * @return array codice => array( nome, chiave, modello, indirizzo, nota ).
 */
if ( ! function_exists( 'mee_lang_fornitori' ) ) {
	function mee_lang_fornitori() {
		$fornitori = array(
			'manuale'    => array(
				'nome'      => __( 'Solo a mano (nessuna traduzione automatica)', 'mee-lang' ),
				'chiave'    => false,
				'modello'   => false,
				'indirizzo' => '',
				'nota'      => __( 'Nessuna traduzione automatica: le pagine si creano vuote e le scrivi tu.', 'mee-lang' ),
			),
			'groq'       => array(
				'nome'      => 'Groq',
				'chiave'    => true,
				'modello'   => true,
				// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- optional translation provider chosen by the site owner, declared in readme
				'indirizzo' => 'https://api.groq.com/openai/v1/chat/completions',
				'nota'      => __( 'Veloce ed economico. Modello consigliato: openai/gpt-oss-20b.', 'mee-lang' ),
			),
			'openrouter' => array(
				'nome'      => 'OpenRouter',
				'chiave'    => true,
				'modello'   => true,
				// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- optional translation provider chosen by the site owner, declared in readme
				'indirizzo' => 'https://openrouter.ai/api/v1/chat/completions',
				'nota'      => __( 'Una chiave sola per tanti modelli. Modello gratuito consigliato: minimax/minimax-m3.1-flash:free.', 'mee-lang' ),
			),
			'openai'     => array(
				'nome'      => 'OpenAI',
				'chiave'    => true,
				'modello'   => true,
				// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- optional translation provider chosen by the site owner, declared in readme
				'indirizzo' => 'https://api.openai.com/v1/chat/completions',
				'nota'      => __( 'Il piu\' conosciuto. Modello consigliato: gpt-4o-mini.', 'mee-lang' ),
			),
			'ollama'     => array(
				'nome'      => __( 'Modello locale (Ollama)', 'mee-lang' ),
				'chiave'    => false,
				'modello'   => true,
				'indirizzo' => 'http://127.0.0.1:11434/api/chat',
				'nota'      => __( 'Gira sul tuo computer: nessuna chiave, niente esce dal tuo sito. Modello consigliato: llama3.1.', 'mee-lang' ),
			),
			'deepl'      => array(
				'nome'      => 'DeepL',
				'chiave'    => true,
				'modello'   => false,
				'indirizzo' => 'https://api-free.deepl.com/v2/translate',
				'nota'      => __( 'Molto buono sulle lingue europee. Non serve scegliere un modello.', 'mee-lang' ),
			),
			'google'     => array(
				'nome'      => 'Google Translate',
				'chiave'    => true,
				'modello'   => false,
				'indirizzo' => 'https://translation.googleapis.com/language/translate/v2',
				'nota'      => __( 'Copre tantissime lingue. Non serve scegliere un modello.', 'mee-lang' ),
			),
		);

		/**
		 * L'elenco dei fornitori, filtrabile: chi vuole aggiungerne uno lo fa da
		 * un modulo suo, senza toccare questo file.
		 *
		 * @param array $fornitori codice => dati del fornitore.
		 */
		return apply_filters( 'mee_lang_fornitori', $fornitori );
	}
}

/**
 * Il fornitore scelto, VALIDATO contro l'elenco.
 *
 * Un valore inventato nell'option (o scritto da un altro plugin) non deve far
 * esplodere niente: si torna `manuale`, che e' la scelta che non costa niente e
 * non manda niente fuori dal sito. **Mai `null`**: chi chiama deve poter
 * scrivere sempre `if ( 'manuale' === ... )` senza paura.
 */
if ( ! function_exists( 'mee_lang_fornitore_scelto' ) ) {
	function mee_lang_fornitore_scelto() {
		$scelto    = get_option( 'mee_lang_fornitore', 'manuale' );
		$scelto    = strtolower( trim( (string) $scelto ) );
		$fornitori = mee_lang_fornitori();

		return isset( $fornitori[ $scelto ] ) ? $scelto : 'manuale';
	}
}

/**
 * I dati di un fornitore (nome, se vuole la chiave, l'indirizzo...).
 *
 * Torna `array()` per un codice che non esiste: chi chiama guarda `empty()`,
 * non si prende un errore.
 */
if ( ! function_exists( 'mee_lang_fornitore_dati' ) ) {
	function mee_lang_fornitore_dati( $codice ) {
		$fornitori = mee_lang_fornitori();
		$codice    = strtolower( trim( (string) $codice ) );

		return isset( $fornitori[ $codice ] ) ? (array) $fornitori[ $codice ] : array();
	}
}

/**
 * Il modello scelto per il fornitore (option `mee_lang_modello`).
 *
 * Stringa vuota se non c'e': i fornitori che non vogliono un modello (DeepL,
 * Google) non ne hanno bisogno, e chi lo vuole ma non l'ha scelto usa il suo
 * modello predefinito.
 */
if ( ! function_exists( 'mee_lang_modello_scelto' ) ) {
	function mee_lang_modello_scelto() {
		$modello = get_option( 'mee_lang_modello', '' );

		return is_string( $modello ) ? trim( $modello ) : '';
	}
}

/**
 * La chiave API salvata (option `mee_lang_chiave_api`).
 *
 * **Non si stampa mai in HTML e non finisce mai in un messaggio di errore.**
 * Questa funzione esiste per essere chiamata dentro le richieste di rete e basta:
 * chi la chiama e' responsabile di non farla uscire da li'. Quando si segnala un
 * problema si dice *«la chiave e' stata rifiutata»*, mai la chiave.
 */
if ( ! function_exists( 'mee_lang_chiave_scelta' ) ) {
	function mee_lang_chiave_scelta() {
		$chiave = get_option( 'mee_lang_chiave_api', '' );

		return is_string( $chiave ) ? trim( $chiave ) : '';
	}
}

/**
 * C'e' un fornitore pronto a lavorare?
 *
 * Vero quando: il fornitore scelto non e' `manuale` **e**, se quel fornitore
 * vuole una chiave, la chiave c'e'. E' la domanda che decide se il pulsante
 * "Traduci ora" fa partire il lavoro o se crea soltanto le copie.
 */
if ( ! function_exists( 'mee_lang_fornitore_pronto' ) ) {
	function mee_lang_fornitore_pronto() {
		$scelto = mee_lang_fornitore_scelto();
		if ( 'manuale' === $scelto ) {
			return false;
		}

		$dati = mee_lang_fornitore_dati( $scelto );
		if ( empty( $dati['indirizzo'] ) ) {
			return false;
		}
		if ( ! empty( $dati['chiave'] ) && '' === mee_lang_chiave_scelta() ) {
			return false;
		}
		/* Senza il modulo dei segnaposto non si manda NIENTE fuori dal sito:
		   il testo partirebbe con gli indirizzi dentro e tornerebbe tradotto
		   con i link rotti. Meglio non partire. */
		if ( ! function_exists( 'mee_lang_protegge' ) ) {
			return false;
		}

		return true;
	}
}

/* -------------------------------------------------------------------------
 * Il glossario
 * ---------------------------------------------------------------------- */

/**
 * Il glossario: una voce per riga nella forma `parola = traduzione`.
 *
 * Le righe vuote e quelle che cominciano con `#` si ignorano (cosi' si puo'
 * commentare il proprio glossario). Si legge dall'option `mee_lang_glossario`.
 *
 * @return array parola => traduzione, nell'ordine in cui sono scritte.
 */
if ( ! function_exists( 'mee_lang_glossario_voci' ) ) {
	function mee_lang_glossario_voci() {
		$grezzo = get_option( 'mee_lang_glossario', '' );
		if ( ! is_string( $grezzo ) || '' === trim( $grezzo ) ) {
			return array();
		}

		$voci = array();
		foreach ( preg_split( '/\R/u', $grezzo ) as $riga ) {
			$riga = trim( (string) $riga );
			if ( '' === $riga || 0 === strpos( $riga, '#' ) ) {
				continue;
			}
			if ( false === strpos( $riga, '=' ) ) {
				continue;
			}

			$pezzi = explode( '=', $riga, 2 );
			$dalla = trim( (string) $pezzi[0] );
			$alla  = isset( $pezzi[1] ) ? trim( (string) $pezzi[1] ) : '';
			if ( '' === $dalla || '' === $alla ) {
				continue;
			}

			$voci[ $dalla ] = $alla;
		}

		return $voci;
	}
}

/**
 * Il glossario vale per questa lingua di arrivo?
 *
 * Il glossario del sito e' uno solo e vale per le lingue in cui si traduce: qui
 * si guarda una cosa sola, c'e' almeno una voce? Se non c'e', non si applica
 * niente e la traduzione della macchina resta quella che e'.
 *
 * LIMITE DICHIARATO (non e' una svista): l'elenco delle voci non ha una lingua
 * scritta accanto, quindi oggi lo stesso glossario vale per TUTTE le lingue di
 * arrivo. Se un giorno servira' un glossario diverso per lingua, si aggiunge la
 * lingua accanto alla voce e si guarda qui: il resto del file non cambia.
 */
if ( ! function_exists( 'mee_lang_glossario_vale_per' ) ) {
	function mee_lang_glossario_vale_per( $a ) {
		$a = strtolower( trim( (string) $a ) );
		if ( '' === $a ) {
			return false;
		}

		return ! empty( mee_lang_glossario_voci() );
	}
}

/**
 * Il glossario si applica DOPO la traduzione, con una sostituzione esatta.
 *
 * **Il glossario vince sulla macchina**: e' l'utente che ha deciso cosi'. Se ha
 * scritto che "Osteria Le Vigne" non si traduce, nessun modello ha il diritto di
 * ribattezzare il ristorante.
 *
 * Si usa `strtr` con tutte le voci in un passaggio solo: se la traduzione di una
 * voce contenesse per conto suo la parola di un'altra voce, non verrebbe
 * riscritta una seconda volta.
 *
 * @param string $testo Il testo gia' tradotto.
 * @param string $a     La lingua di arrivo.
 * @return string Il testo con le voci del glossario applicate.
 */
if ( ! function_exists( 'mee_lang_applica_glossario' ) ) {
	function mee_lang_applica_glossario( $testo, $a ) {
		$testo = (string) $testo;
		if ( ! mee_lang_glossario_vale_per( $a ) ) {
			return $testo;
		}

		return strtr( $testo, mee_lang_glossario_voci() );
	}
}

/* -------------------------------------------------------------------------
 * Il prompt e la pulizia della risposta
 * ---------------------------------------------------------------------- */

/**
 * Il prompt: sta in UNA funzione sola, e le prove lo controllano.
 *
 * Non si scrive a mano ogni volta che si chiama un fornitore: se un giorno si
 * scopre che i modelli sbagliano una cosa, si corregge qui e vale per tutti. E'
 * in inglese perche' i modelli piccoli lo capiscono meglio, ed e' scritto a
 * righe corte perche' i modelli piccoli perdono le istruzioni lunghe.
 *
 * Le tre regole che non si tolgono mai:
 *  - i segnaposto `{{MEE1}}`, `{{MEE2}}` si ricopiano identici, carattere per
 *    carattere: sono gli indirizzi e le cose tecniche, se spariscono il link
 *    muore;
 *  - solo la traduzione, senza commenti, senza spiegazioni, senza virgolette;
 *  - i nomi propri, i marchi e i nomi dei piatti non si traducono.
 *
 * @param string $da       Codice della lingua di partenza.
 * @param string $a        Codice della lingua di arrivo.
 * @param string $contesto Una riga su dove si trova questo testo (pagina,
 *                         titolo, descrizione): aiuta il modello a scegliere il
 *                         tono. Vuoto quando non c'e'.
 * @return string Il prompt, pronto da mandare.
 */
if ( ! function_exists( 'mee_lang_prompt' ) ) {
	function mee_lang_prompt( $da, $a, $contesto = '' ) {
		$da_nome = mee_lang_nome_lingua_per_prompt( $da );
		$a_nome  = mee_lang_nome_lingua_per_prompt( $a );
		$contesto = trim( (string) $contesto );

		$righe = array(
			'You are a professional website translator.',
			'Translate the text the user sends from ' . $da_nome . ' to ' . $a_nome . '.',
			'',
			'Rules, all of them mandatory:',
			'1. Translate ONLY the text. Do not comment, do not explain, do not add anything of your own.',
			'2. Do not translate the placeholders like {{MEE1}}, {{MEE2}}, {{MEE3}}: copy them back exactly, character for character, in the same position.',
			'3. Keep the punctuation and the formatting exactly as they are.',
			'4. Reply with the translation only: no quotes around it, no prefix like "Translation:", no notes before or after.',
			'5. Do not translate proper names, brand names and dish names: keep them as they are.',
			'6. If a word in the text is already in ' . $a_nome . ', leave it as it is.',
		);

		if ( '' !== $contesto ) {
			$righe[] = '7. This text is a ' . $contesto . ' of a web page: keep the same tone and length.';
		}

		return implode( "\n", $righe );
	}
}

/**
 * Il nome di una lingua da mettere nel prompt.
 *
 * Si usa il nome inglese (quello che i modelli conoscono meglio); se il codice
 * non e' nell'elenco si manda il codice stesso, cosi' il prompt resta scritto e
 * non si perde niente.
 */
if ( ! function_exists( 'mee_lang_nome_lingua_per_prompt' ) ) {
	function mee_lang_nome_lingua_per_prompt( $codice ) {
		$codice = strtolower( trim( (string) $codice ) );
		if ( '' === $codice ) {
			return 'the original language';
		}

		if ( function_exists( 'mee_lang_lingue_disponibili' ) ) {
			$lingue = mee_lang_lingue_disponibili();
			if ( isset( $lingue[ $codice ] ) ) {
				return (string) $lingue[ $codice ];
			}
		}

		return $codice;
	}
}

/**
 * La risposta del fornitore si ripulisce prima di usarla.
 *
 * Tre difetti veri, gia' pagati in casa:
 *  - i modelli piccoli **pensano ad alta voce** e scrivono il ragionamento
 *    dentro `<think>...</think>`: se quel pezzo finisce nella pagina del
 *    cliente, si legge un ragionamento al posto del menu'. E' il difetto che ha
 *    tenuto muta la chat di casa;
 *  - molte risposte arrivano **con le virgolette intorno a tutto**;
 *  - molte arrivano **con un prefisso** tipo `Traduzione:` o `Translation:`.
 *
 * Si toglie tutto questo e si fa `trim`. Il testo VERO non si tocca: dentro il
 * discorso le virgolette restano dove sono (si tolgono solo quelle che avvolgono
 * TUTTA la risposta).
 *
 * @param string $testo La risposta grezza del fornitore.
 * @return string La risposta pulita.
 */
if ( ! function_exists( 'mee_lang_pulisci_risposta' ) ) {
	function mee_lang_pulisci_risposta( $testo ) {
		$testo = (string) $testo;

		/* Il ragionamento ad alta voce: via il blocco intero, comprese le
		   varianti con l'attributo (`<think tempo="3">`). */
		$pulito = preg_replace( '/<think\b[^>]*>.*?<\/think>/is', ' ', $testo );
		if ( null !== $pulito ) {
			$testo = $pulito;
		}
		/* Un `<think>` rimasto aperto (risposta tagliata a meta'): si butta
		   tutto quello che viene dopo, e' ragionamento, non traduzione. */
		$pulito = preg_replace( '/<think\b[^>]*>.*$/is', ' ', $testo );
		if ( null !== $pulito ) {
			$testo = $pulito;
		}

		$testo = trim( $testo );

		/* Il prefisso, con i due punti e con il trattino: `Traduzione:`,
		   `Translation:`, `Traduzione -`. Solo all'inizio. */
		$senza_prefisso = preg_replace(
			'/^\s*(?:traduzione|traduccion|traducci[oó]n|translation|[uü]bersetzung|traduction|vertaling|tradu[cç][aã]o)\s*[:\-–]\s*/iu',
			'',
			$testo
		);
		if ( null !== $senza_prefisso ) {
			$testo = trim( $senza_prefisso );
		}

		/* Le virgolette che avvolgono TUTTA la risposta: dritte, tipografiche,
		   francesi. Si tolgono solo se aprono e chiudono la stringa intera.
		   Le coppie non sono fatte dello stesso carattere: `"` con `"`,
		   `“` con `”`, `«` con `»`. Si toglie la coppia solo quando i due
		   caratteri sono davvero una coppia. */
		$spogliata = preg_replace(
			'/^(?:"(.*)"|\'(.*)\'|\x{201C}(.*)\x{201D}|\x{2018}(.*)\x{2019}|\x{00AB}(.*)\x{00BB})$/us',
			'$1$2$3$4$5',
			$testo
		);
		if ( null !== $spogliata ) {
			$testo = trim( $spogliata );
		}

		return trim( $testo );
	}
}

/* -------------------------------------------------------------------------
 * Gli errori di rete, in italiano semplice
 * ---------------------------------------------------------------------- */

/**
 * Cosa e' andato storto, detto in italiano che si capisce.
 *
 * **La chiave non compare MAI in questi messaggi**: si dice *«la chiave e' stata
 * rifiutata»*, non qual e' la chiave, e nemmeno una sua parte. Un messaggio di
 * errore finisce nei log e nella pagina: la chiave non ci deve finire.
 *
 * @param array|WP_Error $risposta La risposta di wp_remote_post.
 * @return WP_Error
 */
if ( ! function_exists( 'mee_lang_errore_di_rete' ) ) {
	function mee_lang_errore_di_rete( $risposta ) {
		if ( is_wp_error( $risposta ) ) {
			$codice = (string) $risposta->get_error_code();
			if ( 'http_request_failed' === $codice || false !== stripos( $codice, 'timeout' ) ) {
				return new WP_Error(
					'mee_lang_timeout',
					__( 'Il fornitore ci ha messo troppo.', 'mee-lang' )
				);
			}

			return new WP_Error(
				'mee_lang_rete',
				__( 'Il fornitore non risponde in questo momento.', 'mee-lang' )
			);
		}

		$codice = (int) wp_remote_retrieve_response_code( $risposta );

		if ( 401 === $codice || 403 === $codice ) {
			return new WP_Error(
				'mee_lang_chiave',
				__( 'La chiave e\' stata rifiutata. Controlla di averla copiata tutta.', 'mee-lang' )
			);
		}
		if ( 429 === $codice ) {
			return new WP_Error(
				'mee_lang_troppe',
				__( 'Il fornitore sta ricevendo troppe richieste. Riprovo fra poco.', 'mee-lang' )
			);
		}
		if ( '' === (string) $codice ) {
			/* Nessun codice: la richiesta non e' nemmeno partita (indirizzo
			   sbagliato, rete chiusa). */
			return new WP_Error(
				'mee_lang_rete',
				__( 'Il fornitore non risponde in questo momento.', 'mee-lang' )
			);
		}
		if ( $codice >= 500 ) {
			return new WP_Error(
				'mee_lang_fornitore',
				__( 'Il fornitore non risponde in questo momento.', 'mee-lang' )
			);
		}

		/* Tutti gli altri (400, 404, 422...): il fornitore ha detto di no. Si
		   dice cosi', senza inventare una causa che non conosciamo. */
		return new WP_Error(
			'mee_lang_rifiutata',
			__( 'Il fornitore ha rifiutato la richiesta. Controlla il modello scelto e la chiave.', 'mee-lang' )
		);
	}
}

/* -------------------------------------------------------------------------
 * La chiamata di rete
 * ---------------------------------------------------------------------- */

/**
 * L'intestazione che accompagna OGNI richiesta.
 *
 * **Il `user-agent` non si toglie.** Groq sta dietro Cloudflare e risponde 403
 * alle richieste che non lo mandano: e' un difetto vero, gia' pagato in casa
 * (`mee-table-platform/src/lib/modelli.ts`). Ci si mette anche il nome del sito,
 * cosi' un fornitore che guarda i log sa chi sta parlando.
 *
 * @return array
 */
if ( ! function_exists( 'mee_lang_intestazioni' ) ) {
	function mee_lang_intestazioni() {
		return array(
			'user-agent' => 'mee-lang/1.0; ' . home_url(),
		);
	}
}

/**
 * La chiamata di rete vera e propria: `wp_remote_post` e nient'altro.
 *
 * Mai `curl` a mano: dentro WordPress la chiamata di rete passa da
 * `wp_remote_post`, che e' l'unica strada che rispetta i proxy del sito, i
 * filtri di sicurezza e i tempi di attesa del hosting. Il timeout e' 30
 * secondi: tradurre un paragrafo e' veloce, ma un modello locale (Ollama) puo'
 * metterci qualche secondo in piu' e non lo si vuole interrompere a meta'.
 *
 * @param string $indirizzo L'indirizzo del fornitore.
 * @param array  $intestazioni Le intestazioni HTTP.
 * @param array  $corpo       Il corpo della richiesta (verra' codificato JSON).
 * @return array|WP_Error La risposta di WordPress.
 */
if ( ! function_exists( 'mee_lang_chiama' ) ) {
	function mee_lang_chiama( $indirizzo, $intestazioni, $corpo ) {
		$intestazioni = array_merge( mee_lang_intestazioni(), (array) $intestazioni );

		$risposta = wp_remote_post(
			(string) $indirizzo,
			array(
				'timeout'     => 30,
				'headers'     => $intestazioni,
				'body'        => is_string( $corpo ) ? $corpo : wp_json_encode( $corpo ),
				'data_format' => 'body',
			)
		);

		if ( is_wp_error( $risposta ) ) {
			return mee_lang_errore_di_rete( $risposta );
		}

		$codice = (int) wp_remote_retrieve_response_code( $risposta );
		if ( $codice < 200 || $codice >= 300 ) {
			return mee_lang_errore_di_rete( $risposta );
		}

		return $risposta;
	}
}

/**
 * Il corpo di una risposta, gia' decodificato.
 *
 * Torna `array()` se il JSON non si legge: chi chiama guarda `empty()` e dice
 * che la risposta era vuota, invece di morire su un `null`.
 */
if ( ! function_exists( 'mee_lang_corpo_risposta' ) ) {
	function mee_lang_corpo_risposta( $risposta ) {
		$grezzo = wp_remote_retrieve_body( $risposta );
		$dati   = json_decode( (string) $grezzo, true );

		return is_array( $dati ) ? $dati : array();
	}
}

/* -------------------------------------------------------------------------
 * Gli innesti, uno per fornitore
 * ---------------------------------------------------------------------- */

/**
 * I modelli che ragionano ad alta voce e il loro "quanto ragionare".
 *
 * Un campo che il modello non conosce **fa fallire la chiamata intera**: per
 * questo il campo si manda solo ai modelli che lo capiscono, e agli altri no.
 *  - `qwen*`   -> `none` (non deve ragionare per niente: qui si traduce)
 *  - `gpt-oss*` / `*oss-*` -> `low`
 *  - tutti gli altri -> niente campo.
 */
if ( ! function_exists( 'mee_lang_ragionamento_per_modello' ) ) {
	function mee_lang_ragionamento_per_modello( $modello ) {
		$modello = strtolower( trim( (string) $modello ) );
		if ( '' === $modello ) {
			return '';
		}
		if ( false !== strpos( $modello, 'qwen' ) ) {
			return 'none';
		}
		if ( false !== strpos( $modello, 'gpt-oss' ) || false !== strpos( $modello, 'oss-' ) ) {
			return 'low';
		}

		return '';
	}
}

/**
 * L'innesto per i fornitori con il formato `chat/completions`: Groq, OpenRouter
 * e OpenAI.
 *
 * Il corpo cambia **solo** per indirizzo, chiave e nome del modello: e' la
 * stessa chiamata per tutti e tre, ed e' voluto. OpenRouter in piu' vuole
 * `HTTP-Referer` e `X-Title` (e' una loro regola, non una nostra scelta).
 *
 * @param string $testo    Il testo da tradurre.
 * @param string $da       Lingua di partenza.
 * @param string $a        Lingua di arrivo.
 * @param string $contesto Una riga su dove si trova il testo.
 * @param string $codice   Il fornitore ('groq', 'openrouter', 'openai').
 * @return string|WP_Error
 */
if ( ! function_exists( 'mee_lang_traduci_llm' ) ) {
	function mee_lang_traduci_llm( $testo, $da, $a, $contesto, $codice = 'groq' ) {
		$dati = mee_lang_fornitore_dati( $codice );
		if ( empty( $dati['indirizzo'] ) ) {
			return new WP_Error( 'mee_lang_fornitore', __( 'Questo fornitore non e\' disponibile.', 'mee-lang' ) );
		}

		$chiave  = mee_lang_chiave_scelta();
		$modello = mee_lang_modello_scelto();
		if ( '' === $modello ) {
			$modello = mee_lang_modello_consigliato( $codice );
		}

		$intestazioni = array(
			'content-type'  => 'application/json',
			'authorization' => 'Bearer ' . $chiave,
		);

		if ( 'openrouter' === $codice ) {
			$intestazioni['HTTP-Referer'] = home_url();
			$intestazioni['X-Title']      = 'mee-lang';
		}

		$corpo = array(
			'model'       => $modello,
			'temperature' => 0.2,
			'messages'    => array(
				array(
					'role'    => 'system',
					'content' => mee_lang_prompt( $da, $a, $contesto ),
				),
				array(
					'role'    => 'user',
					'content' => (string) $testo,
				),
			),
		);

		$ragionamento = mee_lang_ragionamento_per_modello( $modello );
		if ( '' !== $ragionamento ) {
			$corpo['reasoning_effort'] = $ragionamento;
		}

		$risposta = mee_lang_chiama( $dati['indirizzo'], $intestazioni, $corpo );
		if ( is_wp_error( $risposta ) ) {
			return $risposta;
		}

		$letto = mee_lang_corpo_risposta( $risposta );
		if ( isset( $letto['choices'][0]['message']['content'] ) ) {
			return (string) $letto['choices'][0]['message']['content'];
		}

		return new WP_Error( 'mee_lang_risposta', __( 'Il fornitore ha risposto in un modo che non conosciamo.', 'mee-lang' ) );
	}
}

/**
 * Il modello consigliato per un fornitore, quando l'utente non ne ha scelto uno.
 *
 * Non e' una regola nascosta: la stessa frase sta nella nota del fornitore che
 * il pannello stampa, cosi' il cliente legge il nome prima di vederlo usare.
 */
if ( ! function_exists( 'mee_lang_modello_consigliato' ) ) {
	function mee_lang_modello_consigliato( $codice ) {
		$consigliati = array(
			'groq'       => 'openai/gpt-oss-20b',
			'openrouter' => 'minimax/minimax-m3.1-flash:free',
			'openai'     => 'gpt-4o-mini',
			'ollama'     => 'llama3.1',
		);
		$codice      = strtolower( trim( (string) $codice ) );

		return isset( $consigliati[ $codice ] ) ? $consigliati[ $codice ] : '';
	}
}

/**
 * L'innesto per Ollama: il modello che gira sul computer del cliente.
 *
 * `api/chat` con `stream => false` (se no la risposta arriva a pezzi e non si
 * legge), **nessuna chiave**: il modello e' sul suo computer, non c'e' niente da
 * autenticare.
 *
 * @return string|WP_Error
 */
if ( ! function_exists( 'mee_lang_traduci_ollama' ) ) {
	function mee_lang_traduci_ollama( $testo, $da, $a, $contesto ) {
		$dati = mee_lang_fornitore_dati( 'ollama' );
		if ( empty( $dati['indirizzo'] ) ) {
			return new WP_Error( 'mee_lang_fornitore', __( 'Questo fornitore non e\' disponibile.', 'mee-lang' ) );
		}

		$modello = mee_lang_modello_scelto();
		if ( '' === $modello ) {
			$modello = mee_lang_modello_consigliato( 'ollama' );
		}

		$corpo = array(
			'model'    => $modello,
			'stream'   => false,
			'messages' => array(
				array(
					'role'    => 'system',
					'content' => mee_lang_prompt( $da, $a, $contesto ),
				),
				array(
					'role'    => 'user',
					'content' => (string) $testo,
				),
			),
			'options'  => array( 'temperature' => 0.2 ),
		);

		$risposta = mee_lang_chiama(
			$dati['indirizzo'],
			array( 'content-type' => 'application/json' ),
			$corpo
		);
		if ( is_wp_error( $risposta ) ) {
			return $risposta;
		}

		$letto = mee_lang_corpo_risposta( $risposta );
		if ( isset( $letto['message']['content'] ) ) {
			return (string) $letto['message']['content'];
		}

		return new WP_Error( 'mee_lang_risposta', __( 'Il fornitore ha risposto in un modo che non conosciamo.', 'mee-lang' ) );
	}
}

/**
 * L'innesto per DeepL.
 *
 * Due cose sue, che non si possono sbagliare:
 *  - `target_lang` va **MAIUSCOLO** (`DE`, `FR`): in minuscolo DeepL risponde
 *    con un errore;
 *  - `text` e' un **array**, non una stringa.
 *
 * L'indirizzo cambia con la chiave: le chiavi che finiscono in `:fx` sono del
 * piano gratuito e vivono su `api-free.deepl.com`. DeepL **non ha un parametro
 * per i segnaposto**: si manda il testo cosi' com'e' e si controlla il ritorno
 * con `mee_lang_segnaposto_ok()` come per tutti gli altri.
 *
 * @return string|WP_Error
 */
if ( ! function_exists( 'mee_lang_traduci_deepl' ) ) {
	function mee_lang_traduci_deepl( $testo, $da, $a, $contesto ) {
		unset( $contesto ); /* DeepL non ha un posto dove mettere il contesto. */

		$dati      = mee_lang_fornitore_dati( 'deepl' );
		$chiave    = mee_lang_chiave_scelta();
		$indirizzo = (string) $dati['indirizzo'];

		/* La chiave del piano gratuito finisce in `:fx`: quel piano vive su
		   `api-free`, e le altre chiavi vivono su `api`. DeepL non lo dice
		   nella risposta: lo si capisce dalla chiave. */
		if ( '' !== $chiave && ':fx' === substr( $chiave, -3 ) ) {
			$indirizzo = str_replace( '://api.deepl.com', '://api-free.deepl.com', $indirizzo );
		} else {
			$indirizzo = str_replace( '://api-free.deepl.com', '://api.deepl.com', $indirizzo );
		}

		$corpo = array(
			'text'        => array( (string) $testo ),
			'target_lang' => strtoupper( (string) $a ),
		);
		if ( '' !== trim( (string) $da ) ) {
			$corpo['source_lang'] = strtoupper( (string) $da );
		}

		$risposta = mee_lang_chiama(
			$indirizzo,
			array(
				'content-type'  => 'application/json',
				'authorization' => 'DeepL-Auth-Key ' . $chiave,
			),
			$corpo
		);
		if ( is_wp_error( $risposta ) ) {
			return $risposta;
		}

		$letto = mee_lang_corpo_risposta( $risposta );
		if ( isset( $letto['translations'][0]['text'] ) ) {
			return (string) $letto['translations'][0]['text'];
		}

		return new WP_Error( 'mee_lang_risposta', __( 'Il fornitore ha risposto in un modo che non conosciamo.', 'mee-lang' ) );
	}
}

/**
 * L'innesto per Google Translate.
 *
 * La chiave va **nell'URL come parametro `key`**, non in un'intestazione: e' la
 * loro regola. `q` e' il testo, `target` la lingua di arrivo, `format => 'text'`
 * dice di non tornare l'HTML.
 *
 * @return string|WP_Error
 */
if ( ! function_exists( 'mee_lang_traduci_google' ) ) {
	function mee_lang_traduci_google( $testo, $da, $a, $contesto ) {
		unset( $contesto ); /* Google non ha un posto dove mettere il contesto. */

		$dati   = mee_lang_fornitore_dati( 'google' );
		$chiave = mee_lang_chiave_scelta();

		$indirizzo = add_query_arg( 'key', rawurlencode( $chiave ), (string) $dati['indirizzo'] );

		$corpo = array(
			'q'      => (string) $testo,
			'target' => strtolower( (string) $a ),
			'format' => 'text',
		);
		if ( '' !== trim( (string) $da ) ) {
			$corpo['source'] = strtolower( (string) $da );
		}

		/* La chiave sta nell'indirizzo: l'intestazione di autorizzazione NON
		   ci va, e il corpo resta JSON. */
		$risposta = mee_lang_chiama(
			$indirizzo,
			array( 'content-type' => 'application/json' ),
			$corpo
		);
		if ( is_wp_error( $risposta ) ) {
			return $risposta;
		}

		$letto = mee_lang_corpo_risposta( $risposta );
		if ( isset( $letto['data']['translations'][0]['translatedText'] ) ) {
			return (string) $letto['data']['translations'][0]['translatedText'];
		}

		return new WP_Error( 'mee_lang_risposta', __( 'Il fornitore ha risposto in un modo che non conosciamo.', 'mee-lang' ) );
	}
}

/* -------------------------------------------------------------------------
 * La funzione che tutti chiamano
 * ---------------------------------------------------------------------- */

/**
 * Le funzioni di A che servono per tradurre. Se ne manca anche una sola il
 * traduttore **non parte**: si torna un errore chiaro, non si muore.
 *
 * E' la rete di sicurezza del progetto a piu' mani: i file li scrivono piu'
 * persone in parallelo e un modulo che non e' ancora arrivato non deve far
 * vedere un errore bianco sul sito del cliente.
 *
 * @return array L'elenco delle funzioni che mancano (vuoto = si puo' tradurre).
 */
if ( ! function_exists( 'mee_lang_pezzi_mancanti' ) ) {
	function mee_lang_pezzi_mancanti() {
		$mancanti = array();

		foreach ( array( 'mee_lang_protegge', 'mee_lang_segnaposto_ok', 'mee_lang_ripristina' ) as $funzione ) {
			if ( ! function_exists( $funzione ) ) {
				$mancanti[] = $funzione;
			}
		}
		/* La memoria non e' obbligatoria per tradurre, ma senza di lei si
		   pagherebbe due volte la stessa frase. Il progetto ha promesso il
		   contrario: se non c'e', si dice e non si traduce a vuoto. */
		foreach ( array( 'mee_lang_memoria_cerca', 'mee_lang_memoria_salva' ) as $funzione ) {
			if ( ! function_exists( $funzione ) ) {
				$mancanti[] = $funzione;
			}
		}

		return $mancanti;
	}
}

/**
 * LA FUNZIONE CHE TUTTI CHIAMANO: traduce un testo e torna la traduzione.
 *
 * L'ordine delle cose e' l'ordine delle promesse fatte al cliente:
 *  1. **il glossario**: se la voce non si traduce, la macchina non la vede
 *     nemmeno;
 *  2. **la memoria**: se la frase e' gia' tradotta si torna quella e **non parte
 *     nessuna chiamata di rete**. E' il risparmio: una frase gia' tradotta non
 *     si paga due volte. Se la traduzione era scritta a mano, vince e basta: non
 *     si tocca mai, nemmeno se qualcuno preme "rifai";
 *  3. **il fornitore**: si chiama una volta, si ripulisce la risposta, si
 *     controllano i segnaposto, e se sono spariti si riprova **una volta sola**;
 *  4. **la memoria si aggiorna** con quello che e' appena arrivato, cosi' la
 *     prossima volta non si paga.
 *
 * Se il fornitore e' `manuale` non si chiama nessuno: si torna l'originale. Il
 * chiamante tiene il testo che c'era e la pagina non si rompe.
 *
 * @param string $testo    Il testo da tradurre (un segmento, non una pagina).
 * @param string $da       Codice lingua di partenza.
 * @param string $a        Codice lingua di arrivo.
 * @param string $contesto Una riga su dove si trova il testo (facoltativa).
 * @return string|WP_Error La traduzione, oppure un errore chiaro.
 */
if ( ! function_exists( 'mee_lang_traduci_testo' ) ) {
	function mee_lang_traduci_testo( $testo, $da, $a, $contesto = '' ) {
		$testo = (string) $testo;
		$da    = strtolower( trim( (string) $da ) );
		$a     = strtolower( trim( (string) $a ) );

		/* Niente da tradurre: non e' un errore, e' una risposta. */
		if ( '' === trim( $testo ) || '' === $a ) {
			return $testo;
		}
		/* La lingua con se' stessa non si traduce. */
		if ( $da === $a ) {
			return $testo;
		}

		/* Il ripiego: i moduli di A non ci sono ancora. Si dice QUALE manca,
		   cosi' chi legge il log sa cosa aspettare, e non si muore. */
		$mancanti = mee_lang_pezzi_mancanti();
		if ( ! empty( $mancanti ) ) {
			return new WP_Error(
				'mee_lang_pezzi_mancanti',
				sprintf(
					/* translators: %s: elenco dei moduli che non ci sono ancora. */
					__( 'La traduzione automatica non e\' ancora pronta: manca %s.', 'mee-lang' ),
					implode( ', ', $mancanti )
				)
			);
		}

		/* 1. Il glossario: quello che l'utente ha deciso non si tocca. */
		if ( mee_lang_glossario_vale_per( $a ) ) {
			$tradotto_a_mano = mee_lang_applica_glossario( $testo, $a );
			if ( $tradotto_a_mano !== $testo ) {
				return $tradotto_a_mano;
			}
		}

		/* 2. La memoria. Questa riga e' il risparmio del prodotto: se la
		   traduzione c'e' gia', qui si esce e non si chiama nessuno. */
		$in_memoria = mee_lang_memoria_cerca( $testo, $da, $a );
		if ( is_array( $in_memoria ) && isset( $in_memoria['tradotto'] ) && '' !== (string) $in_memoria['tradotto'] ) {
			return (string) $in_memoria['tradotto'];
		}

		/* 3. Il fornitore. */
		$fornitore = mee_lang_fornitore_scelto();
		if ( 'manuale' === $fornitore ) {
			return $testo;
		}
		if ( ! mee_lang_fornitore_pronto() ) {
			return new WP_Error(
				'mee_lang_senza_chiave',
				__( 'Manca la chiave del fornitore scelto. Incollala in Impostazioni.', 'mee-lang' )
			);
		}

		/* I segnaposto si proteggono PRIMA di mandare il testo: quello che
		   esce da qui e' testo senza indirizzi, senza attributi e senza
		   entita'. Se il traduttore li mangia, il link muore: per questo si
		   controlla il ritorno. */
		$protetto = mee_lang_protegge( $testo );
		$da_mandare = isset( $protetto['testo'] ) ? (string) $protetto['testo'] : $testo;
		$posti      = isset( $protetto['posti'] ) ? (array) $protetto['posti'] : array();

		$tentativi = 0;
		$massimo   = 2; /* la prima chiamata piu' UN solo ritentativo */
		$risposta  = '';
		$errore    = null;

		while ( $tentativi < $massimo ) {
			$tentativi++;

			$grezza = mee_lang_chiama_fornitore( $fornitore, $da_mandare, $da, $a, $contesto, $tentativi );
			if ( is_wp_error( $grezza ) ) {
				$errore = $grezza;
				break;
			}

			$pulita = mee_lang_pulisci_risposta( (string) $grezza );
			if ( '' === $pulita ) {
				$errore = new WP_Error(
					'mee_lang_risposta_vuota',
					__( 'Il fornitore non ha tradotto niente.', 'mee-lang' )
				);
				continue;
			}

			/* I segnaposto ci sono tutti, esattamente una volta ciascuno? Se
			   no si scarta TUTTA la risposta e si riprova: mai un link rotto
			   in pagina. */
			if ( ! mee_lang_segnaposto_ok( $pulita, $posti ) ) {
				$errore = new WP_Error(
					'mee_lang_segnaposto',
					__( 'Nella traduzione si e\' perso un pezzo da non tradurre (un indirizzo o un collegamento).', 'mee-lang' )
				);
				continue;
			}

			$risposta = $pulita;
			$errore   = null;
			break;
		}

		if ( null !== $errore && '' === $risposta ) {
			return $errore;
		}

		/* I valori veri tornano al loro posto, e poi il glossario: le due
		   cose che l'utente ha deciso vincono sulla macchina. */
		$risposta = mee_lang_ripristina( $risposta, $posti );
		$risposta = mee_lang_applica_glossario( $risposta, $a );

		/* 4. La memoria si aggiorna. Se c'e' gia' una traduzione scritta a
		   mano, `mee_lang_memoria_salva()` non la tocca: la promessa e' che
		   la macchina non riscrive mai il lavoro di una persona. */
		mee_lang_memoria_salva( $testo, $da, $a, $risposta );

		return $risposta;
	}
}

/**
 * Instrada la chiamata al fornitore giusto.
 *
 * Una funzione a parte per una ragione pratica: cosi' si puo' provare ogni
 * innesto da solo (serve alla prova n.11 e n.13), e aggiungere un fornitore
 * domani vuol dire aggiungere una riga qui e una nell'elenco.
 *
 * @param string $fornitore Il codice del fornitore.
 * @param string $da_mandare Il testo protetto, pronto da mandare.
 * @param string $da        Lingua di partenza.
 * @param string $a         Lingua di arrivo.
 * @param string $contesto  Una riga su dove si trova il testo.
 * @param int    $tentativo 1 la prima volta, 2 al ritentativo.
 * @return string|WP_Error
 */
if ( ! function_exists( 'mee_lang_chiama_fornitore' ) ) {
	function mee_lang_chiama_fornitore( $fornitore, $da_mandare, $da, $a, $contesto, $tentativo = 1 ) {
		$fornitore = strtolower( trim( (string) $fornitore ) );

		/* Al ritentativo si aggiunge una riga al contesto: non cambia il
		   prompt (che sta in una funzione sola), dice al modello di stare
		   attento ai segnaposto. E' l'unica differenza fra i due tentativi. */
		if ( $tentativo > 1 ) {
			$contesto = trim( (string) $contesto . ' ' . __( '(secondo tentativo: ricopia i segnaposto {{MEE1}}, {{MEE2}} esattamente come sono)', 'mee-lang' ) );
		}

		switch ( $fornitore ) {
			case 'groq':
			case 'openrouter':
			case 'openai':
				return mee_lang_traduci_llm( $da_mandare, $da, $a, $contesto, $fornitore );
			case 'ollama':
				return mee_lang_traduci_ollama( $da_mandare, $da, $a, $contesto );
			case 'deepl':
				return mee_lang_traduci_deepl( $da_mandare, $da, $a, $contesto );
			case 'google':
				return mee_lang_traduci_google( $da_mandare, $da, $a, $contesto );
		}

		return new WP_Error(
			'mee_lang_fornitore_ignoto',
			__( 'Questo fornitore non e\' disponibile.', 'mee-lang' )
		);
	}
}

/* -------------------------------------------------------------------------
 * La prova di connessione (il bottone in Impostazioni)
 * ---------------------------------------------------------------------- */

/**
 * "Prova la connessione": il cliente deve sapere SUBITO se la chiave funziona,
 * **prima** di lanciare 200 pagine.
 *
 * Si traduce una frase corta verso una lingua scelta e si controlla che torni
 * qualcosa: diverso dall'originale e non vuoto. Se torna uguale all'originale
 * vuol dire che il fornitore ha risposto "si'" senza tradurre niente: e' un
 * no, non un si'.
 *
 * @param string $testo  La frase di prova (facoltativa).
 * @param string $a      La lingua di arrivo (facoltativa).
 * @return true|WP_Error
 */
if ( ! function_exists( 'mee_lang_prova_fornitore' ) ) {
	function mee_lang_prova_fornitore( $testo = '', $a = '' ) {
		if ( '' === trim( (string) $testo ) ) {
			/* [8/11/2026] Il testo di prova va nella lingua del pannello, non
			   sempre in italiano: questo plugin e' internazionale. */
			$testo = __( 'Hello, this is a test.', 'mee-lang' );
		}
		if ( '' === trim( (string) $a ) ) {
			$a = mee_lang_lingua_di_prova();
		}

		$fornitore = mee_lang_fornitore_scelto();
		if ( 'manuale' === $fornitore ) {
			return new WP_Error(
				'mee_lang_manuale',
				__( 'Non c\'e\' nessun fornitore da provare: hai scelto di scrivere le traduzioni a mano.', 'mee-lang' )
			);
		}
		if ( ! mee_lang_fornitore_pronto() ) {
			return new WP_Error(
				'mee_lang_senza_chiave',
				__( 'Manca la chiave del fornitore scelto. Incollala e salva, poi riprova.', 'mee-lang' )
			);
		}

		$da = 'it';
		/* La frase di prova e' italiana: se il sito non lo e', si prende la
		   lingua del sito come partenza. */
		if ( function_exists( 'mee_lang_lingua_del_sito' ) ) {
			$sito = (string) mee_lang_lingua_del_sito();
			if ( '' !== $sito ) {
				$da = $sito;
			}
		}
		if ( $da === $a ) {
			$a = ( 'en' === $a ) ? 'it' : 'en';
		}

		/* Si va DRITTI al fornitore: la memoria e il glossario non c'entrano
		   con la prova di una chiave, e una frase gia' in memoria darebbe un
		   "verde" falso con la chiave rotta. */
		$da_mandare = $testo;
		if ( function_exists( 'mee_lang_protegge' ) ) {
			$protetto   = mee_lang_protegge( $testo );
			$da_mandare = isset( $protetto['testo'] ) ? (string) $protetto['testo'] : $testo;
		}

		$uscita = mee_lang_chiama_fornitore( $fornitore, $da_mandare, $da, $a, 'test', 1 );
		if ( is_wp_error( $uscita ) ) {
			return $uscita;
		}

		$tradotto = mee_lang_pulisci_risposta( (string) $uscita );
		if ( '' === trim( $tradotto ) ) {
			return new WP_Error(
				'mee_lang_prova_vuota',
				__( 'Il fornitore ha risposto, ma senza tradurre niente. Controlla il modello scelto.', 'mee-lang' )
			);
		}
		if ( $tradotto === $testo ) {
			return new WP_Error(
				'mee_lang_prova_uguale',
				__( 'Il fornitore ha risposto con la frase di partenza, senza tradurla. Controlla la lingua di arrivo e il modello.', 'mee-lang' )
			);
		}

		return true;
	}
}

/**
 * In che lingua si fa la prova di connessione, quando non e' stata scelta.
 *
 * Si prova verso una lingua DIVERSA da quella del sito: la prima delle lingue
 * attive che non sia la lingua del sito; se non ce n'e' nessuna, inglese (o
 * italiano, se il sito e' gia' in inglese).
 */
if ( ! function_exists( 'mee_lang_lingua_di_prova' ) ) {
	function mee_lang_lingua_di_prova() {
		$sito = function_exists( 'mee_lang_lingua_del_sito' ) ? (string) mee_lang_lingua_del_sito() : '';
		if ( function_exists( 'mee_lang_lingue_attive' ) ) {
			foreach ( (array) mee_lang_lingue_attive() as $codice ) {
				$codice = strtolower( trim( (string) $codice ) );
				if ( '' !== $codice && $codice !== $sito ) {
					return $codice;
				}
			}
		}

		return ( 'en' === $sito ) ? 'it' : 'en';
	}
}
