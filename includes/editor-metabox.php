<?php
/* SOLO-PRO */
/**
 * La traduzione DENTRO l'editor di WordPress, non in una pagina a parte.
 *
 * [9/11/2026] Ordine del titolare, ripetuto: «voglio vedere nella pagina
 * Elementor #8 il testo inglese e sotto, nella stessa schermata, la finestra
 * con l'italiano da tradurre». Quindi: un riquadro nell'editor normale, con
 * l'originale in sola lettura e sotto il campo dove scrivere la traduzione.
 *
 * Non reinventa niente: legge i blocchi con mee_lang_editor_blocchi() e salva
 * con mee_lang_editor_salva(), le stesse funzioni della stanza.
 */
/* FINE-SOLO-PRO */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* SOLO-PRO */
if ( ! function_exists( 'mee_lang_metabox_originale' ) ) {
	/**
	 * La copia in cui sto lavorando ha un originale da mostrare sopra?
	 *
	 * @param int $post_id Il post aperto nell'editor.
	 * @return int 0 se questo post e' l'originale.
	 */
	function mee_lang_metabox_originale( $post_id ) {
		$post_id = (int) $post_id;
		if ( $post_id <= 0 ) {
			return 0;
		}
		$base = function_exists( 'get_post_meta' ) ? (int) get_post_meta( $post_id, 'mee_lang_base', true ) : 0;
		if ( $base > 0 && $base !== $post_id ) {
			return $base;
		}
		/* Ripiego: la lingua del sito nel gruppo, se il meta base non c'e'. */
		if ( ! function_exists( 'mee_lang_gruppo' ) || ! function_exists( 'mee_lang_lingua_del_sito' ) ) {
			return 0;
		}
		$sito = (string) mee_lang_lingua_del_sito();
		$g    = (array) mee_lang_gruppo( $post_id );
		if ( '' !== $sito && isset( $g[ $sito ] ) && (int) $g[ $sito ] !== $post_id ) {
			return (int) $g[ $sito ];
		}
		return 0;
	}
}



if ( ! function_exists( 'mee_lang_metabox_html' ) ) {
	function mee_lang_metabox_html( $post ) {
		$post_id = is_object( $post ) && isset( $post->ID ) ? (int) $post->ID : 0;
		$base_id = mee_lang_metabox_originale( $post_id );
		if ( $base_id <= 0 ) {
			echo '<p>' . esc_html__( 'This page is the original: there is nothing to translate here.', 'mee-lang' ) . '</p>';
			$righe = '';
			if ( function_exists( 'mee_lang_copia_blocchi' ) && function_exists( 'mee_lang_gruppo' ) && ! has_blocks( (string) $post->post_content ) ) {
				foreach ( (array) mee_lang_gruppo( $post_id ) as $cod => $copia_id ) {
					$copia_id = (int) $copia_id;
					$cod      = sanitize_key( (string) $cod );
					if ( $copia_id <= 0 || $copia_id === $post_id || '' === $cod ) {
						continue;
					}
					foreach ( mee_lang_copia_blocchi( $copia_id, $post_id ) as $b ) {
						if ( 'contenuto' !== $b['tipo'] ) {
							continue;
						}
						$righe .= '<textarea data-name="mee_lang_trad_copie[' . esc_attr( $cod ) . '][' . esc_attr( $b['chiave'] ) . ']" data-mee-lang-codice="' . esc_attr( $cod ) . '" data-mee-lang-originale="' . esc_attr( $b['sorgente'] ) . '">' . esc_textarea( $b['tradotto'] ) . '</textarea>';
					}
				}
			}
			if ( '' !== $righe ) {
				wp_nonce_field( 'mee_lang_metabox_salva', 'mee_lang_metabox_nonce' );
				echo '<div hidden>' . $righe . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia' esc_attr ed esc_textarea
			}
			return;
		}
		if ( ! function_exists( 'mee_lang_editor_blocchi' ) ) {
			return;
		}
		/* [9/11/2026] Pagine Elementor: il testo sta dentro _elementor_data, non
		   nel contenuto del post. Si legge da li', con il percorso di ogni campo. */
		$blocchi = array();
		/* La copia appena creata e' identica all'originale: se i testi Elementor
		   non si trovano sulla base, si leggono dalla copia stessa. */
		$fonte_el = 0;
		/* [15/11/2026] Misurato su Breed (24886): _elementor_data rimasto da un Elementor che non c'e' piu' dava 1 campo che scrive dove nessuno legge, al posto dei 14 del testo. Senza Elementor acceso si traduce il testo della pagina. */
		$c_e_elementor = defined( 'ELEMENTOR_VERSION' ) && function_exists( 'mee_lang_elementor_ha_dati' ) && function_exists( 'mee_lang_elementor_testi' );
		if ( $c_e_elementor && mee_lang_elementor_ha_dati( $base_id ) ) {
			$fonte_el = $base_id;
		} elseif ( $c_e_elementor && mee_lang_elementor_ha_dati( $post_id ) ) {
			$fonte_el = $post_id;
		}
		if ( $fonte_el > 0 ) {
			$testi_el = (array) mee_lang_elementor_testi( $fonte_el );
			$n_el     = 0;
			foreach ( $testi_el as $percorso_el => $testo_el ) {
				$n_el++;
				$blocchi[] = array(
					'chiave'    => 'el:' . $percorso_el,
					'tipo'      => 'contenuto',
					'etichetta' => sprintf( /* translators: %d: numero del testo. */ __( 'Text %d', 'mee-lang' ), $n_el ),
					'sorgente'  => (string) $testo_el,
				);
			}
		}
		if ( array() === $blocchi ) {
			$blocchi = function_exists( 'mee_lang_copia_blocchi' ) ? mee_lang_copia_blocchi( $post_id, $base_id ) : mee_lang_editor_blocchi( $base_id );
		}

		/* [16/11/2026] GLI INDIRIZZI DELLA COPIA.
		   Un video, un PDF o un link possono avere un indirizzo diverso nella
		   copia. Il campo vive qui nascosto e la finestra in tela lo mostra
		   chiuso, con il tasto Translate. Nel riquadro non si vede nessun
		   campo URL: c'e' un posto solo, la finestra dentro la tela. */
		$classica  = ( 0 === $fonte_el && function_exists( 'mee_lang_copia_blocchi' ) && ! has_blocks( (string) $post->post_content ) );
		$url_campi = '';
		if ( $classica && function_exists( 'mee_lang_url_nel_contenuto_trova' ) ) {
			$base_post = get_post( $base_id );
			$url_base  = is_object( $base_post ) ? mee_lang_url_nel_contenuto_trova( (string) $base_post->post_content ) : array();
			$url_copia = mee_lang_url_nel_contenuto_trova( (string) $post->post_content );
			foreach ( $url_copia as $indice_url => $url_uno ) {
				$originale_url = isset( $url_base[ $indice_url ] ) ? (string) $url_base[ $indice_url ]['url'] : '';
				$corrente_url  = (string) $url_uno['url'];
				$url_campi    .= '<input type="hidden" name="mee_lang_trad[url-' . (int) $indice_url . ']"'
					. ' value="' . esc_attr( mee_lang_url_decodifica( $corrente_url ) ) . '"'
					. ' data-mee-lang-url="' . (int) $indice_url . '"'
					. ' data-mee-lang-originale="' . esc_attr( mee_lang_url_decodifica( $originale_url ) ) . '"'
					. ' data-mee-lang-originale-raw="' . esc_attr( rawurlencode( $originale_url ) ) . '"'
					. ' data-mee-lang-corrente-raw="' . esc_attr( rawurlencode( $corrente_url ) ) . '" />';
			}
		}

		if ( array() === $blocchi && '' === $url_campi ) {
			echo '<p>' . esc_html__( 'Nothing to translate on this page.', 'mee-lang' ) . '</p>';
			return;
		}

		wp_nonce_field( 'mee_lang_metabox_salva', 'mee_lang_metabox_nonce' );
		echo '<p class="description">' . esc_html__( 'The original is on top of each block. Write the translation underneath.', 'mee-lang' ) . '</p>';
		if ( '' !== $url_campi ) {
			echo $url_campi; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ogni campo e' gia' passato da esc_attr()
		}

		/* [9/11/2026] Ordine del titolare: «voglio tradurre davanti alla foto, col
		   testo sopra, il testo sotto da tradurre». Due colonne: a sinistra
		   originale e campo, a destra le foto della pagina. */
		$contesto_html = function_exists( 'mee_lang_contesto_html' ) ? mee_lang_contesto_html( $base_id ) : '';
		echo '<div class="mee-lang-metabox-griglia">';
		echo '<div class="mee-lang-metabox-sinistra">';

		/* I due nomi di lingua, una volta sola. */
		$lingua_da = function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( $base_id ) : '';
		$lingua_a  = function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( $post_id ) : '';
		$nome_da   = '' !== $lingua_da && function_exists( 'mee_lang_nome_nativo' ) ? (string) mee_lang_nome_nativo( $lingua_da ) : strtoupper( $lingua_da );
		$nome_a    = '' !== $lingua_a && function_exists( 'mee_lang_nome_nativo' ) ? (string) mee_lang_nome_nativo( $lingua_a ) : strtoupper( $lingua_a );

		foreach ( $blocchi as $blocco ) {
			$chiave  = isset( $blocco['chiave'] ) ? (string) $blocco['chiave'] : '';
			$etichet  = isset( $blocco['etichetta'] ) ? (string) $blocco['etichetta'] : '';
			$sorgente = isset( $blocco['sorgente'] ) ? (string) $blocco['sorgente'] : '';
			if ( '' === $chiave ) {
				continue;
			}
			$tradotto = array_key_exists( 'tradotto', $blocco ) ? (string) $blocco['tradotto'] : ( function_exists( 'mee_lang_editor_tradotto' ) ? (string) mee_lang_editor_tradotto( $post_id, $blocco ) : '' );
			$stato    = isset( $blocco['stato'] ) ? (string) $blocco['stato'] : 'certo';
			echo '<div style="margin:0 0 18px;">';
			echo '<p style="margin:0 0 4px;"><strong>' . esc_html( $etichet ) . '</strong></p>';
			/* [9/11/2026] Ordine del titolare: sopra la lingua dell'originale, sotto
			   la lingua in cui si traduce. Senza i due nomi non si capisce quale
			   casella e' cosa. */
			echo '<p style="margin:0 0 2px;font-size:11px;font-weight:600;text-transform:uppercase;color:#6b7280;">' . esc_html( $nome_da ) . '</p>';
			echo '<div style="background:#f6f7f7;border:1px solid #dcdcde;padding:8px;margin:0 0 6px;">' . esc_html( $sorgente ) . '</div>';
			/* [15/11/2026] «Mostrare finestre con qualsiasi editore»: originale e avviso viaggiano anche sulla textarea, cosi' la tela (blocco Classic) mostra gli STESSI campi senza un secondo giro di dati. */
			$nota = 'dubbio' === $stato ? __( 'The original shown here may not be the exact match for this text.', 'mee-lang' ) : ( 'manca' === $stato ? __( 'No matching text found in the original page.', 'mee-lang' ) : '' );
			if ( '' !== $nota ) {
				echo '<p class="description">' . esc_html( $nota ) . '</p>';
			}
			echo '<p style="margin:0 0 2px;font-size:11px;font-weight:600;text-transform:uppercase;color:#6b7280;">' . esc_html( $nome_a ) . '</p>';
			if ( 'titolo' === (string) $blocco['tipo'] ) {
				echo '<input type="text" class="widefat" name="mee_lang_trad[' . esc_attr( $chiave ) . ']" value="' . esc_attr( $tradotto ) . '" data-mee-lang-originale="' . esc_attr( $sorgente ) . '" data-mee-lang-nome-da="' . esc_attr( $nome_da ) . '" placeholder="' . esc_attr__( 'Translation', 'mee-lang' ) . '" />';
			} else {
				echo '<textarea class="widefat" rows="4" name="mee_lang_trad[' . esc_attr( $chiave ) . ']" data-mee-lang-originale="' . esc_attr( $sorgente ) . '" data-mee-lang-nota="' . esc_attr( $nota ) . '" placeholder="' . esc_attr__( 'Translation', 'mee-lang' ) . '">' . esc_textarea( $tradotto ) . '</textarea>';
			}
			echo '</div>';
		}

		echo '</div>'; /* sinistra */
		if ( '' !== $contesto_html ) {
			echo '<div class="mee-lang-metabox-destra">';
			echo $contesto_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- l'escaping lo fa contesto.php, campo per campo
			echo '</div>';
		}
		echo '</div>'; /* griglia */

		/* [15/11/2026] Ordine del titolare: «almeno i testi: le finestre sopra il video, come nell'editor».
		   La vista del testo della copia per la tela del blocco Classic, con un segno dopo ogni pezzo:
		   editor-inline-gutenberg.js mette ogni finestra dentro il suo segno. Il segno vive solo qui:
		   mee_lang_rimonta lavora in memoria, nel contenuto salvato non entra. Senza name: non parte col modulo. */
		if ( $classica ) {
			$segni = array();
			foreach ( mee_lang_segmenti_da_tradurre( (string) $post->post_content ) as $pezzo ) {
				/* [16/11/2026] Ordine del titolare: "quando io cambio l'italiano la scritta sopra si deve cambiare".
				   Il testo di ogni pezzo sta in uno span con il suo numero: editor-inline-gutenberg.js lo aggiorna
				   mentre si scrive. Il segno del pezzo resta dopo, per mettere li' la finestra. */
				$segni[ (int) $pezzo['indice'] ] = '<span data-mee-lang-testo="' . (int) $pezzo['indice'] . '">' . $pezzo['testo'] . '</span><span data-mee-lang-pezzo="' . (int) $pezzo['indice'] . '"></span>';
			}
			echo '<textarea id="mee-lang-vista-classic" hidden readonly>' . esc_textarea( wpautop( mee_lang_rimonta( (string) $post->post_content, $segni ) ) ) . '</textarea>';
		}
	}
}

if ( ! function_exists( 'mee_lang_metabox_salva' ) ) {
	function mee_lang_metabox_salva( $post_id, $post ) {
		$post_id = (int) $post_id;
		if ( $post_id <= 0 || ! is_object( $post ) ) {
			return;
		}
		if ( function_exists( 'wp_is_post_revision' ) && wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST['mee_lang_metabox_nonce'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['mee_lang_metabox_nonce'] ) );
		if ( ! function_exists( 'wp_verify_nonce' ) || ! wp_verify_nonce( $nonce, 'mee_lang_metabox_salva' ) ) {
			return;
		}
		if ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( isset( $_POST['mee_lang_trad_copie'] ) && is_array( $_POST['mee_lang_trad_copie'] ) && mee_lang_metabox_originale( $post_id ) <= 0 && function_exists( 'mee_lang_copia_salva' ) && function_exists( 'mee_lang_gruppo' ) ) {
			$gruppo = array_change_key_case( (array) mee_lang_gruppo( $post_id ) );
			$da     = (string) mee_lang_lingua_del_post( $post_id );
			remove_action( 'save_post', 'mee_lang_metabox_salva', 10 );
			foreach ( (array) wp_unslash( $_POST['mee_lang_trad_copie'] ) as $cod => $campi ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanificato qui sotto
				$cod      = sanitize_key( (string) $cod );
				$copia_id = isset( $gruppo[ $cod ] ) ? (int) $gruppo[ $cod ] : 0;
				if ( $copia_id <= 0 || $copia_id === $post_id || ! is_array( $campi ) || ! current_user_can( 'edit_post', $copia_id ) ) {
					continue;
				}
				$inseriti = array();
				foreach ( $campi as $k => $v ) {
					$k = sanitize_key( (string) $k );
					if ( 0 === strpos( $k, 'copia-' ) ) {
						$inseriti[ $k ] = sanitize_textarea_field( (string) $v );
					}
				}
				mee_lang_copia_salva( $copia_id, $post_id, $inseriti, $da, $cod );
			}
			add_action( 'save_post', 'mee_lang_metabox_salva', 10, 2 );
			return;
		}
		if ( ! isset( $_POST['mee_lang_trad'] ) || ! is_array( $_POST['mee_lang_trad'] ) ) {
			return;
		}
		if ( ! function_exists( 'mee_lang_editor_salva' ) || ! function_exists( 'mee_lang_editor_blocchi' ) ) {
			return;
		}

		$base_id = mee_lang_metabox_originale( $post_id );
		if ( $base_id <= 0 ) {
			return;
		}

		/* Le chiavi `el:percorso` (i testi dentro _elementor_data) non passano
		   da sanitize_key, che toglierebbe i due punti, gli slash e il cancelletto:
		   si tengono a parte e si scrivono con mee_lang_elementor_scrivi_testi. */
		$inseriti  = array();
		$elementor = array();
		/* phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- il testo si sanifica sotto, campo per campo (sanitize_textarea_field), perche' le chiavi el: e i blocchi vogliono cure diverse */
		$trad_inviate = (array) wp_unslash( $_POST['mee_lang_trad'] );
		foreach ( $trad_inviate as $chiave => $valore ) {
			$chiave = (string) $chiave;
			if ( 0 === strpos( $chiave, 'el:' ) ) {
				$percorso = preg_replace( '/[^0-9a-z\/#]/i', '', substr( $chiave, 3 ) );
				if ( '' !== $percorso ) {
					$elementor[ $percorso ] = sanitize_textarea_field( (string) $valore );
				}
				continue;
			}
			$chiave_pulita = sanitize_key( $chiave );
			if ( '' !== $chiave_pulita ) {
				$inseriti[ $chiave_pulita ] = sanitize_textarea_field( (string) $valore );
			}
		}

		$da = function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( $base_id ) : '';
		$a  = function_exists( 'mee_lang_lingua_del_post' ) ? (string) mee_lang_lingua_del_post( $post_id ) : '';
		if ( '' === $a ) {
			return;
		}
		/* wp_update_post qui dentro richiama save_post: senza togliere il gancio gira all'infinito. */
		remove_action( 'save_post', 'mee_lang_metabox_salva', 10 );
		mee_lang_copia_salva( $post_id, $base_id, $inseriti, $da, $a );
		add_action( 'save_post', 'mee_lang_metabox_salva', 10, 2 );

		/* I testi Elementor finiscono dentro _elementor_data della copia, non
		   nel contenuto del post. */
		if ( array() !== $elementor && function_exists( 'mee_lang_elementor_scrivi_testi' ) ) {
			mee_lang_elementor_scrivi_testi( $post_id, $elementor );
		}
	}
}
add_action( 'save_post', 'mee_lang_metabox_salva', 10, 2 );

/* [13/11/2026] Senza '__back_compat_meta_box': quel flag nasconde il riquadro nell'editor a
   blocchi (usato su Breed). Deciso il 9/11 in 7fd08da («e' quella che il titolare vuole
   vedere nell'editor») e rimesso per errore in 4d5bacd. */
/* [13/11/2026] Il riquadro di traduzione DEVE comparire DENTRO l'editor di
   WordPress, sotto il testo normale. Era scritto ma non era mai registrato con
   add_meta_box: per questo l'editor apriva senza la finestra di traduzione. */
if ( ! function_exists( 'mee_lang_metabox_registra' ) ) {
	function mee_lang_metabox_registra() {
		$tipi = array( 'page', 'post' );
		if ( function_exists( 'get_post_types' ) ) {
			foreach ( (array) get_post_types( array( 'public' => true ), 'names' ) as $pt ) {
				$pt = sanitize_key( (string) $pt );
				if ( '' === $pt || 'attachment' === $pt ) {
					continue;
				}
				$tipi[] = $pt;
			}
		}
		foreach ( array_unique( $tipi ) as $tipo ) {
			add_meta_box( 'mee-lang-traduzione', __( 'Translate this page', 'mee-lang' ), 'mee_lang_metabox_html', $tipo, 'normal', 'high' ); // [14/11/2026] subito sotto il testo, non sotto Yoast (erano 2.400 px di scorrimento)
		}
	}
}
add_action( 'add_meta_boxes', 'mee_lang_metabox_registra' );
/* FINE-SOLO-PRO */

/* [13/11/2026] Lingua mancante (trattino rosso, "To translate" senza copia): si crea la copia e si
   finisce nell'EDITOR NORMALE della copia, mai in una pagina a parte. Stessa funzione di creazione
   del pannello (mee_lang_crea_traduzione). */
if ( ! function_exists( 'mee_lang_crea_e_apri_url' ) ) {
	function mee_lang_crea_e_apri_url( $base_id, $lingua ) {
		return wp_nonce_url( add_query_arg( array( 'action' => 'mee_lang_crea_e_apri', 'base' => (int) $base_id, 'lingua' => sanitize_key( (string) $lingua ) ), admin_url( 'admin-post.php' ) ), 'mee_lang_crea_e_apri' );
	}
}
if ( ! function_exists( 'mee_lang_crea_e_apri' ) ) {
	function mee_lang_crea_e_apri() {
		check_admin_referer( 'mee_lang_crea_e_apri' );
		$base   = isset( $_GET['base'] ) ? absint( $_GET['base'] ) : 0;
		$lingua = isset( $_GET['lingua'] ) ? sanitize_key( wp_unslash( $_GET['lingua'] ) ) : '';
		if ( $base <= 0 || '' === $lingua || ! current_user_can( 'edit_post', $base ) ) {
			wp_die( esc_html__( 'You do not have permission to make this change.', 'mee-lang' ), 403 );
		}
		$copia = (int) mee_lang_id_copia( $base, $lingua );
		if ( $copia <= 0 ) {
			$copia = (int) mee_lang_crea_traduzione( $base, $lingua );
		}
		$url = $copia > 0 ? get_edit_post_link( $copia, 'raw' ) : get_edit_post_link( $base, 'raw' );
		wp_safe_redirect( (string) $url );
		exit;
	}
}
add_action( 'admin_post_mee_lang_crea_e_apri', 'mee_lang_crea_e_apri' );
