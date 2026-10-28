<?php
/**
 * mee-lang non pubblica mai niente da solo.
 *
 * [28/10/2026] Ordine del titolare: «mai pubblicare niente senza che sia verificata o da me o,
 * nel caso di mee-lang, da chi scrive la pagina. mee-lang non deve pubblicare mai niente da solo.»
 * La prova legge ogni file PHP del plugin: se una chiamata che crea o aggiorna un contenuto
 * (wp_insert_post, wp_update_post) chiede lo stato «publish», o se compare wp_publish_post,
 * e' ROSSA. Le letture di pagine pubblicate (get_posts) restano libere.
 *
 * [28/10/2026] ECCEZIONE UNICA, approvata dal titolare: includes/bozze.php (pubblicare in
 * blocco le bozze tradotte, dopo una traduzione di massa). Li' dentro UNA sola funzione
 * (mee_lang_bozze_pubblica) puo' chiedere «publish», e solo per un gesto esplicito
 * dell'utente: la prova controlla che quella funzione verifichi il permesso sul post, che chi
 * la chiama passi dal gettone (check_admin_referer) o dalla scelta salvata nelle Impostazioni
 * («Pubblicala subito», di serie spenta), e che nessun altro file la chiami.
 */
$radice = dirname( __DIR__ );
$file   = array_merge( glob( $radice . '/includes/*.php' ), array( $radice . '/mee-lang.php' ) );
$rossi  = array();
foreach ( $file as $f ) {
	$testo = (string) file_get_contents( $f );
	if ( 'bozze.php' === basename( $f ) ) {
		continue; /* controllato a parte, qui sotto */
	}
	if ( preg_match_all( '/wp_(insert|update)_post\s*\((.{0,800}?)\)\s*;/s', $testo, $trovati ) ) {
		foreach ( $trovati[2] as $pezzo ) {
			/* Eccezione unica: le varianti di WooCommerce (product_variation). Per loro
			   «publish» vuol dire solo «variante attiva»; online si vedono soltanto se e'
			   pubblicato il prodotto, che nasce in bozza. In bozza resterebbero spente. */
			if ( false !== strpos( $pezzo, 'product_variation' ) ) {
				continue;
			}
			if ( preg_match( "/[\'\"]post_status[\'\"]\s*=>\s*[\'\"]publish[\'\"]/", $pezzo ) ) {
				$rossi[] = basename( $f ) . ': crea o aggiorna un contenuto con post_status publish';
			}
		}
	}
	if ( preg_match( '/wp_publish_post\s*\(/', $testo ) ) {
		$rossi[] = basename( $f ) . ': chiama wp_publish_post';
	}
}
/* --- bozze.php: l'unico file che puo' pubblicare, alle sue condizioni --- */
$bozze = (string) @file_get_contents( $radice . '/includes/bozze.php' );
if ( '' === $bozze ) {
	$rossi[] = 'bozze.php non si legge: non posso sapere se pubblica da solo';
} else {
	if ( 1 !== preg_match_all( "/[\'\"]post_status[\'\"]\s*=>\s*[\'\"]publish[\'\"]/", $bozze ) ) {
		$rossi[] = 'bozze.php: deve esserci UNA sola richiesta di post_status publish';
	}
	if ( ! preg_match( '/function mee_lang_bozze_pubblica\(.*?current_user_can\(\s*[\'\"]publish_post[\'\"].*?wp_update_post\(/s', $bozze ) ) {
		$rossi[] = 'bozze.php: mee_lang_bozze_pubblica deve controllare current_user_can(publish_post) prima di pubblicare';
	}
	foreach ( array( 'mee_lang_bozze_pubblica_azione', 'mee_lang_bozze_avanti_azione' ) as $azione ) {
		if ( ! preg_match( '/function ' . $azione . '\(.*?check_admin_referer\(.*?mee_lang_bozze_pubblica\(/s', $bozze ) ) {
			$rossi[] = "bozze.php: {$azione} deve controllare il gettone (check_admin_referer) prima di pubblicare";
		}
	}
	if ( ! preg_match( "/function mee_lang_quando_pronta\(.*?'subito' === get_option\(\s*'mee_lang_quando_pronta',\s*'bozza'/s", $bozze ) ) {
		$rossi[] = 'bozze.php: «subito» deve valere solo se l\'utente l\'ha scelto (di serie «bozza»)';
	}
	if ( ! preg_match( '/function mee_lang_bozze_dopo_traduzione\(.*?mee_lang_quando_pronta\(\).*?mee_lang_bozze_pubblica\(/s', $bozze ) ) {
		$rossi[] = 'bozze.php: la pubblicazione dopo la traduzione deve passare dalla scelta dell\'utente';
	}
}
/* Fuori da bozze.php nessuno chiama la funzione che pubblica, tranne la coda tramite la scelta. */
foreach ( $file as $f ) {
	if ( 'bozze.php' === basename( $f ) ) {
		continue;
	}
	if ( preg_match( '/\bmee_lang_bozze_pubblica\s*\(/', (string) file_get_contents( $f ) ) ) {
		$rossi[] = basename( $f ) . ': chiama mee_lang_bozze_pubblica() direttamente (deve passare da bozze.php)';
	}
}
foreach ( $rossi as $r ) {
	echo "  NO   {$r}\n";
}
echo $rossi ? count( $rossi ) . " prove ROSSE: mee-lang pubblica da solo\n" : "TUTTO VERDE: mee-lang non pubblica niente da solo\n";
exit( $rossi ? 1 : 0 );
