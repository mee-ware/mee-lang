<?php
/**
 * mee-lang - elenco delle lingue e lingue del sito.
 *
 * Portato da mee-table-fixed/includes/lingue-disponibili.php e
 * lingue-base.php (censimento dell'8/10/2026, elenco A): la logica era gia'
 * generica, qui cambia solo il prefisso (mee_lang_) e sparisce ogni
 * assunzione sui locali e sugli shortcode di mee-table.
 *
 * Regola: mee-lang NON decide le lingue al posto del cliente. Questo file
 * dice soltanto QUALI lingue esistono al mondo e QUALI sono attive sul sito.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Le lingue che mee-lang sa scrivere (codice ISO 639-1 => nome inglese).
 * Copiata da mee-table-fixed/includes/lingue-disponibili.php:5, che a sua
 * volta serviva i titoli dei corsi in 9 lingue.
 *
 * Il codice e' quello che finisce nell'hreflang e nell'indirizzo: minuscolo,
 * due lettere, come vuole Google. Le varianti regionali (pt-br, zh-hans) si
 * aggiungono qui quando servono, con lo stesso formato "xx-yy".
 */
function mee_lang_lingue_disponibili() {
	$lingue = array(
		'ar' => 'Arabic',
		'bg' => 'Bulgarian',
		'ca' => 'Catalan',
		'cs' => 'Czech',
		'da' => 'Danish',
		'de' => 'German',
		'el' => 'Greek',
		'en' => 'English',
		'es' => 'Spanish',
		'et' => 'Estonian',
		'fi' => 'Finnish',
		'fr' => 'French',
		'he' => 'Hebrew',
		'hr' => 'Croatian',
		'hu' => 'Hungarian',
		'id' => 'Indonesian',
		'it' => 'Italian',
		'ja' => 'Japanese',
		'ko' => 'Korean',
		'lt' => 'Lithuanian',
		'lv' => 'Latvian',
		'nl' => 'Dutch',
		'no' => 'Norwegian',
		'pl' => 'Polish',
		'pt' => 'Portuguese',
		/* [8/10/2026] Le varianti regionali che contano davvero, aggiunte per
		   l'import: WPML e Polylang tengono il locale INTERO (pt_BR, zh_Hant) e
		   senza queste voci l'import di un sito brasiliano o cinese
		   funzionerebbe a meta' (il portoghese del Brasile diventerebbe
		   "pt", cioe' un'altra lingua). Le stesse chiavi stanno in
		   mee_lang_locale_varianti() qui sotto. */
		'pt-br' => 'Portuguese (Brazil)',
		'pt-pt' => 'Portuguese (Portugal)',
		'zh-hans' => 'Chinese (Simplified)',
		'zh-hant' => 'Chinese (Traditional)',
		'ro' => 'Romanian',
		'ru' => 'Russian',
		'sk' => 'Slovak',
		'sl' => 'Slovenian',
		'sv' => 'Swedish',
		'tr' => 'Turkish',
		'uk' => 'Ukrainian',
		'zh' => 'Chinese',
	);

	/**
	 * Filtro: un'agenzia o un cliente puo' aggiungere una lingua che non
	 * abbiamo previsto senza aspettare una nuova versione del plugin.
	 */
	return apply_filters( 'mee_lang_lingue_disponibili', $lingue );
}

/**
 * I locale in cui la REGIONE conta davvero per Google.
 *
 * it_IT e it_CH sono la stessa lingua italiana: l'hreflang giusto e' "it",
 * non "it-it" (che Google tratta come una lingua inventata). La regione si
 * tiene solo dove il contenuto cambia davvero: il portoghese del Brasile e
 * quello del Portogallo, il cinese semplificato e quello tradizionale.
 *
 * La chiave e' il locale WordPress ESATTO, il valore l'hreflang.
 */
function mee_lang_locale_varianti() {
	$varianti = array(
		'pt_BR' => 'pt-br',
		'pt_PT' => 'pt-pt',
		'zh_CN' => 'zh-hans',
		'zh_SG' => 'zh-hans',
		'zh_TW' => 'zh-hant',
		'zh_HK' => 'zh-hant',
	);
	return apply_filters( 'mee_lang_locale_varianti', $varianti );
}

/**
 * Da un locale WordPress al codice mee-lang: it_IT => it, pt_BR => pt-br.
 *
 * [16/11/2026] La conversione sta in un posto solo: la usano la lingua del
 * sito e l'import quando deve confrontare la lingua del vecchio plugin con
 * l'impostazione di WordPress.
 *
 * @param string $locale Locale WordPress (per esempio it_IT).
 * @return string Codice mee-lang (per esempio it).
 */
function mee_lang_lingua_da_locale( $locale ) {
	$locale = str_replace( '-', '_', (string) $locale );
	$varianti = mee_lang_locale_varianti();
	if ( isset( $varianti[ $locale ] ) ) {
		return (string) $varianti[ $locale ];
	}
	$pezzi = explode( '_', $locale );
	return strtolower( (string) $pezzi[0] );
}

function mee_lang_wplang_impostato() {
	/* Come get_locale() di WordPress: l'OPZIONE (anche vuota = inglese) vince sulla costante. */
	$opzione = get_option( 'WPLANG' );
	if ( false !== $opzione ) {
		return (string) $opzione;
	}
	return defined( 'WPLANG' ) ? (string) WPLANG : '';
}

/**
 * La lingua del sito: il codice hreflang che WordPress ha davvero.
 *
 * it_IT => it, de_DE => de, pt_BR => pt-br (vedi mee_lang_locale_varianti).
 */
function mee_lang_lingua_del_sito() {
	$locale = (string) get_locale();
	/* [30/10/2026] Il locale cambia per la pagina (switch_to_locale, solo se il pacchetto
	   lingua e' installato): la lingua del SITO e' quella delle Impostazioni, non quella di
	   chi guarda. Come WordPress: costante WPLANG, poi opzione, poi inglese. */
	if ( function_exists( 'is_locale_switched' ) && ( isset( $GLOBALS['wp_locale_switcher'] ) || ! class_exists( 'WP_Locale_Switcher' ) ) && is_locale_switched() ) {
		$locale = mee_lang_wplang_impostato();
		if ( '' === $locale ) {
			$locale = 'en_US';
		}
	}
	return mee_lang_lingua_da_locale( $locale );
}

/**
 * Il locale WordPress di una lingua mee-lang ("de" => "de_DE").
 *
 * Portato da mee-table-fixed/includes/lingue-base.php:34 (censimento,
 * elenco A). Serve a caricare i file .po/.mo giusti quando mee-lang traduce
 * l'interfaccia di WordPress.
 */
function mee_lang_lingue_base() {
	$base = array(
		'ar' => 'ar',
		'bg' => 'bg_BG',
		'ca' => 'ca',
		'cs' => 'cs_CZ',
		'da' => 'da_DK',
		'de' => 'de_DE',
		'el' => 'el',
		'en' => 'en_GB',
		'es' => 'es_ES',
		'et' => 'et',
		'fi' => 'fi',
		'fr' => 'fr_FR',
		'he' => 'he_IL',
		'hr' => 'hr',
		'hu' => 'hu_HU',
		'id' => 'id_ID',
		'it' => 'it_IT',
		'ja' => 'ja',
		'ko' => 'ko_KR',
		'lt' => 'lt_LT',
		'lv' => 'lv',
		'nl' => 'nl_NL',
		'no' => 'nb_NO',
		'pl' => 'pl_PL',
		'pt' => 'pt_PT',
		/* I locale delle varianti regionali: devono combaciare con
		   mee_lang_locale_varianti(), se no l'import di un sito brasiliano
		   porta dentro "pt-br" e poi nessun .po lo sa caricare. */
		'pt-br' => 'pt_BR',
		'pt-pt' => 'pt_PT',
		'zh-hans' => 'zh_CN',
		'zh-hant' => 'zh_TW',
		'ro' => 'ro_RO',
		'ru' => 'ru_RU',
		'sk' => 'sk_SK',
		'sl' => 'sl_SI',
		'sv' => 'sv_SE',
		'tr' => 'tr_TR',
		'uk' => 'uk',
		'zh' => 'zh_CN',
	);

	return apply_filters( 'mee_lang_lingue_base', $base );
}

/**
 * Le lingue che il cliente ha ATTIVATO in mee-lang.
 *
 * Oggi sono un'opzione semplice: un elenco di codici. La lingua del sito e'
 * sempre la prima e non si puo' togliere (e' l'originale).
 *
 * Questa funzione e' la sola fonte di verita' sulle lingue: chiunque altro
 * nel plugin la chiama invece di leggere l'opzione a mano.
 */
function mee_lang_lingue_attive() {
	$sito   = mee_lang_lingua_del_sito();
	$scelte = get_option( 'mee_lang_lingue', array() );
	if ( ! is_array( $scelte ) ) {
		$scelte = array();
	}
	$scelte = array_slice( $scelte, 0, 1 );
	/* SOLO-PRO */
	$scelte = (array) get_option( 'mee_lang_lingue', array() );
	/* FINE-SOLO-PRO */

	$disponibili = mee_lang_lingue_disponibili();
	$attive      = array( $sito );
	foreach ( $scelte as $codice ) {
		$codice = strtolower( (string) $codice );
		if ( '' === $codice || $codice === $sito ) {
			continue;
		}
		if ( ! isset( $disponibili[ $codice ] ) ) {
			continue;
		}
		$attive[] = $codice;
	}

	/* SOLO-PRO */
	/**
	 * Filtro: chi vuole puo' aggiungere o togliere lingue a runtime (per
	 * esempio un sito che le tiene in una tassonomia propria).
	 */
	$attive = array_values( array_unique( apply_filters( 'mee_lang_lingue_attive', $attive ) ) );
	/* FINE-SOLO-PRO */
	$attive = array_values( array_unique( $attive ) );

	/* SOLO-PRO */
	/* [10/11/2026] Ordine del titolare: senza licenza il sito torna a DUE lingue,
	   non solo non se ne aggiungono altre. Se la licenza scade, il selettore,
	   gli hreflang e la sitemap mostrano solo la lingua del sito e una: e' lo
	   stesso schema di mee-class con i locali, e la pagina tradotta resta al suo
	   indirizzo ma non viene piu' annunciata a Google. */
	if ( function_exists( 'mee_lang_licenza_max_lingue' ) ) {
		/* Il numero del listino e' il TOTALE di lingue (2 gratis, 5 e 20 a
		   pagamento), e la lingua del sito e' la prima: si taglia a quello. */
		$tetto = max( 2, (int) mee_lang_licenza_max_lingue() );
		if ( count( $attive ) > $tetto ) {
			$attive = array_slice( $attive, 0, $tetto );
		}
	}
	/* FINE-SOLO-PRO */

	return $attive;
}

/**
 * Nome della lingua nella lingua stessa ("Deutsch", non "German").
 *
 * E' quello che il cliente deve leggere nel selettore: un tedesco cerca
 * "Deutsch", non "German". Elenco scritto a mano perche' non vogliamo
 * dipendere dal locale del server.
 */
function mee_lang_nome_nativo( $codice ) {
	$nomi = array(
		'ar' => 'العربية',
		'bg' => 'Български',
		'ca' => 'Català',
		'cs' => 'Čeština',
		'da' => 'Dansk',
		'de' => 'Deutsch',
		'el' => 'Ελληνικά',
		'en' => 'English',
		'es' => 'Español',
		'et' => 'Eesti',
		'fi' => 'Suomi',
		'fr' => 'Français',
		'he' => 'עברית',
		'hr' => 'Hrvatski',
		'hu' => 'Magyar',
		'id' => 'Bahasa Indonesia',
		'it' => 'Italiano',
		'ja' => '日本語',
		'ko' => '한국어',
		'lt' => 'Lietuvių',
		'lv' => 'Latviešu',
		'nl' => 'Nederlands',
		'no' => 'Norsk',
		'pl' => 'Polski',
		'pt' => 'Português',
		'ro' => 'Română',
		'ru' => 'Русский',
		'sk' => 'Slovenčina',
		'sl' => 'Slovenščina',
		'sv' => 'Svenska',
		'tr' => 'Türkçe',
		'uk' => 'Українська',
		'zh' => '中文',
	);
	$codice = strtolower( (string) $codice );
	if ( isset( $nomi[ $codice ] ) ) {
		return $nomi[ $codice ];
	}
	/* Variante regionale non in elenco (pt-br): si mostra la lingua madre. */
	$madre = explode( '-', $codice );
	if ( isset( $madre[0], $nomi[ $madre[0] ] ) ) {
		return $nomi[ $madre[0] ];
	}
	return $codice;
}

/**
 * Nome della lingua nella lingua del PANNELLO ("Inglese", non "English").
 *
 * Due nomi, due posti, e non si scambiano:
 * - `mee_lang_nome_nativo()` sta davanti al VISITATORE (selettore del sito):
 *   un tedesco cerca "Deutsch", non "German";
 * - questa sta davanti al TITOLARE, che legge il pannello in italiano: li'
 *   "English" e' un errore, si scrive "Inglese".
 *
 * Elenco scritto a mano perche' il plugin non ha (ancora) un file di
 * traduzioni: cosi' funziona subito, senza caricare nessun .po. Chi vuole
 * cambiare un nome passa dal filtro `mee_lang_nomi_tradotti`.
 */
function mee_lang_nome_tradotto( $codice ) {
	/* [8/11/2026] Il nome esce nella lingua dell'interfaccia, non sempre in
	   italiano: su un pannello in inglese "Inglese" e' un difetto (visto sul
	   sito del titolare). Prima si prova la lingua dell'utente vera; l'elenco
	   scritto a mano qui sotto resta come ripiego, per quando intl non c'e'. */
	$codice = strtolower( trim( (string) $codice ) );
	if ( '' !== $codice && class_exists( 'Locale' ) && function_exists( 'get_user_locale' ) ) {
		$locale = (string) get_user_locale();
		if ( '' !== $locale ) {
			try {
				$nome = (string) \Locale::getDisplayLanguage( $codice, $locale );
				if ( '' !== $nome && strtolower( $nome ) !== $codice ) {
					return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $nome, 0, 1 ) ) . mb_substr( $nome, 1 ) : ucfirst( $nome );
				}
			} catch ( \Exception $e ) {
				/* si passa all'elenco scritto a mano */
			}
		}
	}

	$nomi = array(
		'ar'      => 'Arabo',
		'bg'      => 'Bulgaro',
		'ca'      => 'Catalano',
		'cs'      => 'Ceco',
		'da'      => 'Danese',
		'de'      => 'Tedesco',
		'el'      => 'Greco',
		'en'      => 'Inglese',
		'es'      => 'Spagnolo',
		'et'      => 'Estone',
		'fi'      => 'Finlandese',
		'fr'      => 'Francese',
		'he'      => 'Ebraico',
		'hr'      => 'Croato',
		'hu'      => 'Ungherese',
		'id'      => 'Indonesiano',
		'it'      => 'Italiano',
		'ja'      => 'Giapponese',
		'ko'      => 'Coreano',
		'lt'      => 'Lituano',
		'lv'      => 'Lettone',
		'nl'      => 'Olandese',
		'no'      => 'Norvegese',
		'pl'      => 'Polacco',
		'pt'      => 'Portoghese',
		'pt-br'   => 'Portoghese (Brasile)',
		'pt-pt'   => 'Portoghese (Portogallo)',
		'ro'      => 'Rumeno',
		'ru'      => 'Russo',
		'sk'      => 'Slovacco',
		'sl'      => 'Sloveno',
		'sv'      => 'Svedese',
		'tr'      => 'Turco',
		'uk'      => 'Ucraino',
		'zh'      => 'Cinese',
		'zh-hans' => 'Cinese (semplificato)',
		'zh-hant' => 'Cinese (tradizionale)',
	);

	/**
	 * Filtro: un'agenzia puo' cambiare un nome senza aspettare una versione
	 * nuova del plugin (per esempio "Fiammingo" al posto di "Olandese").
	 *
	 * @param array $nomi codice => nome in italiano.
	 */
	$nomi = apply_filters( 'mee_lang_nomi_tradotti', $nomi );

	$codice = strtolower( (string) $codice );
	if ( isset( $nomi[ $codice ] ) ) {
		return $nomi[ $codice ];
	}
	/* Variante regionale non in elenco: si mostra la lingua madre. */
	$madre = explode( '-', $codice );
	if ( isset( $madre[0], $nomi[ $madre[0] ] ) ) {
		return $nomi[ $madre[0] ];
	}
	/* Ultimo ripiego: il codice, meglio di una riga vuota. */
	return $codice;
}
