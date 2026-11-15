<?php
/**
 * Gestione della licenza per il plugin mee-lang.
 * Adattato dal plugin gemello mee-class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Restituisce true se la licenza è attiva.
 * Copiato dal modello: una licenza è spenta solo quando il server ha risposto di no.
 */
function mee_lang_licenza_attiva() {
	if ( get_option( 'mee_lang_license_denied_at' ) ) {
		return false;
	}
	return '' !== (string) get_option( 'mee_lang_licence_key', '' );
}

/**
 * Restituisce il piano della licenza.
 */
function mee_lang_licenza_piano() {
	return (string) get_option( 'mee_lang_license_plan', '' );
}

/**
 * Quante lingue il piano consente.
 */
function mee_lang_licenza_max_lingue() {
	if ( ! mee_lang_licenza_attiva() ) {
		return 1; // [15/11/2026] licenza scaduta o rifiutata: una sola lingua di traduzione, anche se il numero vecchio e' ancora salvato
	}
	$v = get_option( 'mee_lang_license_max_languages', null );
	if ( null !== $v ) {
		return (int) $v;
	}
	return mee_lang_licenza_attiva() ? 20 : 1;
}

/**
 * Salva la risposta ricevuta dal server.
 * 
 * @param array $corpo Il corpo decodificato della risposta di validazione.
 */
function mee_lang_licenza_salva_risposta( $corpo ) {
	$corpo = (array) $corpo;

	update_option( 'mee_lang_license_plan', sanitize_text_field( $corpo['plan'] ?? 'pro' ) );

	$max = ( isset( $corpo['max_languages'] ) && null !== $corpo['max_languages'] )
		? (int) $corpo['max_languages']
		: null;
	if ( null === $max ) {
		delete_option( 'mee_lang_license_max_languages' );
	} else {
		update_option( 'mee_lang_license_max_languages', $max );
	}
}

/**
 * Valida la chiave di licenza contattando il server API.
 * 
 * @param string $chiave La chiave di licenza da validare.
 * @return array Array associativo con 'success' (bool) e 'message' (string).
 */
function mee_lang_licenza_valida_chiave( $chiave ) {
	$chiave = strtoupper( trim( (string) $chiave ) );

	if ( ! preg_match( '/^MELG-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $chiave ) ) {
		return array(
			'success' => false,
			'message' => 'Licence format not valid. Use MELG-XXXX-XXXX-XXXX.',
		);
	}

	$url = add_query_arg(
		array(
			'key'      => $chiave,
			'site_url' => home_url(),
			'product'  => 'mee-lang',
		),
		'https://api.mee-table.com/api/license/validate'
	);

	$risposta = wp_remote_get(
		$url,
		array(
			'timeout'    => 20,
			'sslverify'  => true,
		)
	);

	if ( is_wp_error( $risposta ) ) {
		return array(
			'success' => false,
			'message' => 'Could not connect to the licensing server. Please try again later.',
		);
	}

	$codice = wp_remote_retrieve_response_code( $risposta );
	$corpo  = json_decode( wp_remote_retrieve_body( $risposta ), true );

	if ( 200 === $codice && ! empty( $corpo['valid'] ) ) {
		update_option( 'mee_lang_licence_key', $chiave );
		mee_lang_licenza_salva_risposta( $corpo );
		delete_option( 'mee_lang_license_denied_at' );

		$max_lingue = mee_lang_licenza_max_lingue();
		return array(
			'success' => true,
			'message' => sprintf( 'Licence active: up to %d languages.', $max_lingue ),
		);
	} else {
		update_option( 'mee_lang_license_denied_at', time() );
		$errore_server = ! empty( $corpo['error'] ) ? sanitize_text_field( $corpo['error'] ) : 'Licence not valid.';
		return array(
			'success' => false,
			'message' => $errore_server,
		);
	}
}

/**
 * Controllo giornaliero della licenza.
 */
function mee_lang_licenza_controllo_giornaliero() {
	if ( '' === (string) get_option( 'mee_lang_licence_key', '' ) ) { // [15/11/2026] anche dopo un rifiuto si richiede ogni giorno: chi rinnova torna attivo da solo
		return;
	}

	if ( get_transient( 'mee_lang_licenza_controllo' ) ) {
		return;
	}

	$chiave = get_option( 'mee_lang_licence_key', '' );
	if ( empty( $chiave ) ) {
		return;
	}

	$url = add_query_arg(
		array(
			'key'      => $chiave,
			'site_url' => home_url(),
			'product'  => 'mee-lang',
		),
		'https://api.mee-table.com/api/license/validate'
	);

	$risposta = wp_remote_get(
		$url,
		array(
			'timeout'   => 20,
			'sslverify' => true,
		)
	);

	if ( ! is_wp_error( $risposta ) ) {
		$codice = wp_remote_retrieve_response_code( $risposta );
		$corpo  = json_decode( wp_remote_retrieve_body( $risposta ), true );

		if ( 200 === $codice && ! empty( $corpo['valid'] ) ) {
			mee_lang_licenza_salva_risposta( $corpo );
			delete_option( 'mee_lang_license_denied_at' );
		} else {
			update_option( 'mee_lang_license_denied_at', time() );
		}
	}

	set_transient( 'mee_lang_licenza_controllo', time(), DAY_IN_SECONDS );
}

if ( is_admin() ) {
	add_action( 'admin_init', 'mee_lang_licenza_controllo_giornaliero' );
}

/**
 * Stampa il campo HTML per la gestione della licenza.
 */
function mee_lang_licenza_campo_html() {
	$chiave = get_option( 'mee_lang_licence_key', '' );
	$attiva = mee_lang_licenza_attiva();
	$negata = get_option( 'mee_lang_license_denied_at' );

	/* [10/11/2026] Ordine del titolare: lo stato si deve VEDERE, non leggere:
	   verde quando la licenza e' attiva, rosso quando non vale, grigio quando
	   non c'e'. Come nel pannello di mee-table. */
	if ( $attiva ) {
		$max_lingue = mee_lang_licenza_max_lingue();
		$stato  = sprintf( 'Licence active: up to %d languages.', $max_lingue );
		$classe = 'mee-lang-licenza mee-lang-licenza-ok';
	} elseif ( $negata ) {
		$stato  = 'Licence not valid.';
		$classe = 'mee-lang-licenza mee-lang-licenza-no';
	} else {
		$stato  = 'No licence: one translation language.';
		$classe = 'mee-lang-licenza mee-lang-licenza-vuota';
	}
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'mee_lang_salva_licenza', 'mee_lang_licenza_nonce' ); ?>
		<input type="hidden" name="action" value="mee_lang_salva_licenza">
		<p>
			<label for="mee_lang_licence_key"><strong>Licence Key</strong></label><br>
			<input type="text" id="mee_lang_licence_key" name="mee_lang_licence_key" value="<?php echo esc_attr( $chiave ); ?>" class="regular-text" placeholder="MELG-XXXX-XXXX-XXXX">
			<?php submit_button( 'Save Licence', 'secondary', 'submit', false ); ?>
		</p>
		<p class="<?php echo esc_attr( $classe ); ?>"><?php echo esc_html( $stato ); ?></p>
	</form>
	<?php
}

/**
 * Gestisce l'azione di salvataggio della licenza inviata via POST.
 */
function mee_lang_licenza_salva_azione() {
	check_admin_referer( 'mee_lang_salva_licenza', 'mee_lang_licenza_nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Unauthorized user.' );
	}

	$chiave = isset( $_POST['mee_lang_licence_key'] ) ? sanitize_text_field( wp_unslash( $_POST['mee_lang_licence_key'] ) ) : '';

	if ( '' === $chiave ) {
		delete_option( 'mee_lang_licence_key' );
		delete_option( 'mee_lang_license_denied_at' );
		delete_option( 'mee_lang_license_plan' );
		delete_option( 'mee_lang_license_max_languages' );
	} else {
		mee_lang_licenza_valida_chiave( $chiave );
	}

	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
	exit;
}

add_action( 'admin_post_mee_lang_salva_licenza', 'mee_lang_licenza_salva_azione' );