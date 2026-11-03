```php
<?php
/**
 * Modulo adapter mee-lang per tema Newspaper (tagdiv) / noweazon.world
 *
 * VERIFICATO (senza sito reale):
 * - Codice PHP valido con hook WordPress standard (get_post_meta, update_post_meta,
 *   get_option, update_option, wp_update_post, get_posts, add_filter).
 * - Parsing di shortcode [td_block_*] con attributi key="value" via regex.
 * - Guardie: URL, colori hex, blocchi CSS, testi vuoti, attributi non in whitelist.
 * - memoria locale statica per evitare traduzioni ripetute nella stessa request.
 *
 * DA PROVARE SU UN SITO VERO:
 * - Nomi esatti delle meta key del TagDiv Composer (es. _tdc_content, tdc_data,
 *   td_composer, _td_composer) e del CPT dei template (es. tdb_templates).
 * - Nomi reali delle chiavi di td_options che contengono testo visibile.
 * - Attributi reali dei blocchi tagdiv che contengono testo (custom_title,
 *   block_title, header_text, ecc.).
 * - Lingua sorgente/destinazione e funzioni mee-lang disponibili (mee_lang_traduci_testo,
 *   eventuale getter della lingua corrente).
 * - Nomi reali dei text domain gettext del tema.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------ */
/* Configurazione                                                      */
/* ------------------------------------------------------------------ */

if ( ! defined( 'MEE_LANG_NP_DEBUG' ) ) {
	define( 'MEE_LANG_NP_DEBUG', false );
}

/**
 * Attributi dei blocchi td_* che possono contenere testo visibile.
 * Tutto cio che non e in questa lista non viene toccato.
 */
function mee_lang_np_attr_testo() {
	return array(
		'custom_title',
		'block_title',
		'header_text',
		'title_text',
		'description',
		'subtitle',
		'label',
		'button_text',
		'cta_text',
		'counter_title',
		'author_name',
		'quote',
		'name',
		'footer_text',
	);
}

/**
 * Chiavi di array/meta/opzioni che ragionevolmente contengono testo visibile.
 */
function mee_lang_np_chiave_testo( $key ) {
	$k = strtolower( (string) $key );
	$needle = array( 'text', 'title', 'label', 'description', 'subtitle', 'quote', 'message', 'copyright', 'caption', 'header' );
	foreach ( $needle as $n ) {
		if ( strpos( $k, $n ) !== false ) {
			// esclude chiavi css/url/colore
			if ( strpos( $k, 'css' ) !== false ) return false;
			if ( strpos( $k, 'url' ) !== false ) return false;
			if ( strpos( $k, 'color' ) !== false ) return false;
			if ( strpos( $k, 'style' ) !== false ) return false;
			return true;
		}
	}
	return false;
}

/* ------------------------------------------------------------------ */
/* Stato corrente (lingua da / a)                                      */
/* ------------------------------------------------------------------ */

global $mee_lang_np_da;
global $mee_lang_np_a;

if ( ! isset( $mee_lang_np_da ) ) {
	$mee_lang_np_da = '';
}
if ( ! isset( $mee_lang_np_a ) ) {
	$mee_lang_np_a = '';
}

function mee_lang_np_set_lingue( $da, $a ) {
	global $mee_lang_np_da, $mee_lang_np_a;
	$mee_lang_np_da = (string) $da;
	$mee_lang_np_a = (string) $a;
}

/* ------------------------------------------------------------------ */
/* Guardie                                                             */
/* ------------------------------------------------------------------ */

function mee_lang_np_e_url( $s ) {
	return (bool) preg_match( '#https?://#i', $s );
}

function mee_lang_np_e_colore( $s ) {
	return (bool) preg_match( '/^#?[0-9a-f]{3,8}$/i', trim( $s ) );
}

function mee_lang_np_e_css( $s ) {
	$s = (string) $s;
	if ( strpos( $s, '{' ) !== false && strpos( $s, '}' ) !== false ) {
		return true;
	}
	if ( preg_match( '/[a-z\-]+\s*:\s*[^;]+;/i', $s ) && strpos( $s, ';' ) !== false ) {
		return true;
	}
	return false;
}

function mee_lang_np_testo_visibile( $s ) {
	if ( ! is_string( $s ) ) {
		return false;
	}
	$s = trim( $s );
	if ( $s === '' ) {
		return false;
	}
	if ( mee_lang_np_e_url( $s ) ) {
		return false;
	}
	if ( mee_lang_np_e_colore( $s ) ) {
		return false;
	}
	if ( mee_lang_np_e_css( $s ) ) {
		return false;
	}
	return true;
}

/* ------------------------------------------------------------------ */
/* Memoria locale + memoria mee-lang                                   */
/* ------------------------------------------------------------------ */

function mee_lang_np_mem_key( $testo, $da, $a ) {
	return 'mee_lang_np_mem_' . md5( $da . '|' . $a . '|' . $testo );
}

function mee_lang_np_memoria_get( $testo, $da, $a ) {
	// 1) cache statica di request
	static $cache = array();
	$k = md5( $da . '|' . $a . '|' . $testo );
	if ( isset( $cache[ $k ] ) ) {
		return $cache[ $k ];
	}

	// 2) funzione di mee-lang se esiste
	if ( function_exists( 'mee_lang_memoria_cerca' ) ) {
		$t = mee_lang_memoria_cerca( $testo, $da, $a );
		if ( is_string( $t ) && $t !== '' ) {
			$cache[ $k ] = $t;
			return $t;
		}
	}

	// 3) fallback opzione
	$opt = get_option( 'mee_lang_np_memoria', array() );
	if ( is_array( $opt ) && isset( $opt[ mee_lang_np_mem_key( $testo, $da, $a ) ] ) ) {
		$t = $opt[ mee_lang_np_mem_key( $testo, $da, $a ) ];
		if ( is_string( $t ) && $t !== '' ) {
			$cache[ $k ] = $t;
			return $t;
		}
	}

	return '';
}

function mee_lang_np_memoria_set( $originale, $tradotto, $da, $a ) {
	static $cache = array();
	$k = md5( $da . '|' . $a . '|' . $originale );
	$cache[ $k ] = $tradotto;

	$opt = get_option( 'mee_lang_np_memoria', array() );
	if ( ! is_array( $opt ) ) {
		$opt = array();
	}
	$opt[ mee_lang_np_mem_key( $originale, $da, $a ) ] = $tradotto;
	update_option( 'mee_lang_np_memoria', $opt );
}

/* ------------------------------------------------------------------ */
/* Wrapper traduzione con guardie                                       */
/* ------------------------------------------------------------------ */

function mee_lang_np_traduci( $testo, $da = '', $a = '' ) {
	global $mee_lang_np_da, $mee_lang_np_a;

	if ( $da === '' ) {
		$da = $mee_lang_np_da;
	}
	if ( $a === '' ) {
		$a = $mee_lang_np_a;
	}
	$da = (string) $da;
	$a  = (string) $a;

	if ( ! is_string( $testo ) ) {
		return $testo;
	}
	$testo = trim( $testo );
	if ( $testo === '' ) {
		return $testo;
	}
	if ( $da === '' || $a === '' || $da === $a ) {
		return $testo;
	}
	if ( ! mee_lang_np_testo_visibile( $testo ) ) {
		return $testo;
	}

	// memoria: evita doppie traduzioni
	$mem = mee_lang_np_memoria_get( $testo, $da, $a );
	if ( is_string( $mem ) && $mem !== '' && $mem !== $testo ) {
		return $mem;
	}

	if ( ! function_exists( 'mee_lang_traduci_testo' ) ) {
		return $testo;
	}

	$trad = mee_lang_traduci_testo( $testo, $da, $a );
	if ( ! is_string( $trad ) || $trad === '' ) {
		$trad = $testo;
	}

	// non salvare se identico all'originale (nessuna traduzione utile)
	if ( $trad !== $testo ) {
		mee_lang_np_memoria_set( $testo, $trad, $da, $a );
	}

	if ( MEE_LANG_NP_DEBUG ) {
		error_log( '[mee-lang-np] ' . wp_json_encode( array( 'da' => $da, 'a' => $a, 'src' => $testo, 'dst' => $trad ) ) );
	}

	return $trad;
}

/* ------------------------------------------------------------------ */
/* Shortcode TagDiv                                                     */
/* ------------------------------------------------------------------ */

function mee_lang_np_cb_attr( $m ) {
	global $mee_lang_np_da, $mee_lang_np_a;

	$key   = (string) $m[1];
	$quote = (string) $m[2];
	$val   = (string) $m[3];

	if ( in_array( $key, mee_lang_np_attr_testo(), true ) ) {
		$val = mee_lang_np_traduci( $val, $mee_lang_np_da, $mee_lang_np_a );
		// escape del valore dentro attributo
		$val = str_replace( $quote, '', $val );
	}

	return $key . '=' . $quote . $val . $quote;
}

function mee_lang_np_processa_shortcode_td( $testo ) {
	if ( ! is_string( $testo ) || $testo === '' ) {
		return $testo;
	}
	if ( strpos( $testo, '[' ) === false ) {
		return $testo;
	}

	// blocchi self-closing [td_block_x attrs]
	$pattern = '/\[(td_block_[a-z0-9_]+|tdc_[a-z0-9_]+)([^\]]*)\]/i';
	$ris = preg_replace_callback( $pattern, 'mee_lang_np_cb_shortcode_tag', $testo );

	return is_string( $ris ) ? $ris : $testo;
}

function mee_lang_np_cb_shortcode_tag( $m ) {
	$tag   = (string) $m[1];
	$attrs = (string) $m[2];

	$attrs_nuovi = preg_replace_callback(
		'/(\w+)=("|\')((?:(?!\2).)*)\2/',
		'mee_lang_np_cb_attr',
		$attrs
	);

	if ( ! is_string( $attrs_nuovi ) ) {
		$attrs_nuovi = $attrs;
	}

	return '[' . $tag . $attrs_nuovi . ']';
}

/* ------------------------------------------------------------------ */
/* Valori ricorsivi (meta / opzioni)                                   */
/* ------------------------------------------------------------------ */

function mee_lang_np_processa_valore( $valore, $da = '', $a = '' ) {
	global $mee_lang_np_da, $mee_lang_np_a;
	if ( $da !== '' ) {
		$mee_lang_np_da = $da;
	}
	if ( $a !== '' ) {
		$mee_lang_np_a = $a;
	}

	if ( is_string( $valore ) ) {
		if ( strpos( $valore, '[' ) !== false && ( strpos( $valore, 'td_block_' ) !== false || strpos( $valore, 'tdc_' ) !== false ) ) {
			return mee_lang_np_processa_shortcode_td( $valore );
		}
		return $valore;
	}

	if ( is_array( $valore ) ) {
		$out = array();
		foreach ( $valore as $k => $v ) {
			if ( is_string( $v ) && mee_lang_np_chiave_testo( $k ) ) {
				// testo visibile in chiave nota: traduci
				if ( strpos( $v, '[' ) !== false && ( strpos( $v, 'td_block_' ) !== false || strpos( $v, 'tdc_' ) !== false ) ) {
					$out[ $k ] = mee_lang_np_processa_shortcode_td( $v );
				} else {
					$out[ $k ] = mee_lang_np_traduci( $v, $mee_lang_np_da, $mee_lang_np_a );
				}
			} else {
				$out[ $k ] = mee_lang_np_processa_valore( $v, $mee_lang_np_da, $mee_lang_np_a );
			}
		}
		return $out;
	}

	return $valore;
}

/* ------------------------------------------------------------------ */
/* Post meta del TagDiv Composer                                        */
/* ------------------------------------------------------------------ */

function mee_lang_np_elenco_meta_candidate() {
	return array(
		'_tdc_content',
		'tdc_content',
		'tdc_data',
		'_tdc_data',
		'td_composer',
		'_td_composer',
		'_tdc_blocks',
		'tdc_blocks',
		'tdb_data',
		'_tdb_data',
		'_td_block_data',
		'td_block_data',
	);
}

function mee_lang_np_meta_e_td( $key ) {
	$k = strtolower( (string) $key );
	if ( strpos( $k, 'tdc' ) !== false ) return true;
	if ( strpos( $k, 'td_composer' ) !== false ) return true;
	if ( strpos( $k, 'tdb' ) !== false ) return true;
	if ( strpos( $k, 'td_block' ) !== false ) return true;
	return false;
}

function mee_lang_np_traduci_post_meta_td( $post_id, $da = '', $a = '' ) {
	global $mee_lang_np_da, $mee_lang_np_a;
	if ( $da !== '' ) $mee_lang_np_da = (string) $da;
	if ( $a !== '' ) $mee_lang_np_a = (string) $a;

	$post_id = (int) $post_id;
	if ( $post_id <= 0 ) {
		return;
	}

	$tutti = get_post_meta( $post_id );
	if ( ! is_array( $tutti ) ) {
		return;
	}

	// chiavi candidate note
	$set = array_unique( array_merge( mee_lang_np_elenco_meta_candidate(), array_keys( $tutti ) ) );
	foreach ( $set as $key ) {
		if ( ! is_string( $key ) ) {
			continue;
		}
		if ( ! isset( $tutti[ $key ] ) && ! in_array( $key, mee_lang_np_elenco_meta_candidate(), true ) ) {
			continue;
		}
		if ( ! mee_lang_np_meta_e_td( $key ) && ! in_array( $key, mee_lang_np_elenco_meta_candidate(), true ) ) {
			continue;
		}

		$val = get_post_meta( $post_id, $key, true );
		if ( is_array( $val ) || is_string( $val ) ) {
			$nuovo = mee_lang_np_processa_valore( $val, $mee_lang_np_da, $mee_lang_np_a );
			if ( $nuovo !== $val ) {
				update_post_meta( $post_id, $key, $nuovo );
				if ( MEE_LANG_NP_DEBUG ) {
					error_log( '[mee-lang-np] meta aggiornato: ' . esc_html( $key ) . ' post ' . $post_id );
				}
			}
		}
	}
}

/* ------------------------------------------------------------------ */
/* Template salvati come post in td_*                                   */
/* ------------------------------------------------------------------ */

function mee_lang_np_traduci_templates_td( $da = '', $a = '' ) {
	global $mee_lang_np_da, $mee_lang_np_a;
	if ( $da !== '' ) $mee_lang_np_da = (string) $da;
	if ( $a !== '' ) $mee_lang_np_a = (string) $a;

	$types = apply_filters(
		'mee_lang_np_template_types',
		array( 'tdb_templates', 'td_template', 'td_block', 'tdc_library', 'tdb_template' )
	);

	$posts = get_posts(
		array(
			'post_type'      => $types,
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'orderby'        => 'ID',
			'order'          => 'ASC',
		)
	);

	if ( ! is_array( $posts ) ) {
		return;
	}

	foreach ( $posts as $p ) {
		if ( ! ( $p instanceof WP_Post ) ) {
			continue;
		}

		$old_title   = (string) $p->post_title;
		$old_content = (string) $p->post_content;
		$old_excerpt = (string) $p->post_excerpt;

		$new_title   = mee_lang_np_traduci( $old_title, $mee_lang_np_da, $mee_lang_np_a );
		$new_content = mee_lang_np_processa_valore( $old_content, $mee_lang_np_da, $mee_lang_np_a );
		$new_excerpt = mee_lang_np_traduci( $old_excerpt, $mee_lang_np_da, $mee_lang_np_a );

		$upd = array( 'ID' => $p->ID );
		$changed = false;
		if ( $new_title !== $old_title ) {
			$upd['post_title'] = $new_title;
			$changed = true;
		}
		if ( $new_content !== $old_content ) {
			$upd['post_content'] = $new_content;
			$changed = true;
		}
		if ( $new_excerpt !== $old_excerpt ) {
			$upd['post_excerpt'] = $new_excerpt;
			$changed = true;
		}

		if ( $changed ) {
			wp_update_post( $upd );
		}
	}
}

/* ------------------------------------------------------------------ */
/* Opzioni del tema (td_options)                                        */
/* ------------------------------------------------------------------ */

function mee_lang_np_processa_opzioni( $val, $da = '', $a = '' ) {
	global $mee_lang_np_da, $mee_lang_np_a;
	if ( $da !== '' ) $mee_lang_np_da = (string) $da;
	if ( $a !== '' ) $mee_lang_np_a = (string) $a;

	if ( is_array( $val ) ) {
		$out = array();
		foreach ( $val as $k => $v ) {
			if ( is_array( $v ) ) {
				$out[ $k ] = mee_lang_np_processa_opzioni( $v, $mee_lang_np_da, $mee_lang_np_a );
			} elseif ( is_string( $v ) ) {
				if ( strpos( $v, '[' ) !== false && ( strpos( $v, 'td_block_' ) !== false || strpos( $v, 'tdc_' ) !== false ) ) {
					$out[ $k ] = mee_lang_np_processa_shortcode_td( $v );
				} elseif ( mee_lang_np_chiave_testo( $k ) && mee_lang_np_testo_visibile( $v ) ) {
					$out[ $k ] = mee_lang_np_traduci( $v, $mee_lang_np_da, $mee_lang_np_a );
				} else {
					$out[ $k ] = $v;
				}
			} else {
				$out[ $k ] = $v;
			}
		}
		return $out;
	}

	if ( is_string( $val ) ) {
		if ( strpos( $val, '[' ) !== false && ( strpos( $val, 'td_block_' ) !== false || strpos( $val, 'tdc_' ) !== false ) ) {
			return mee_lang_np_processa_shortcode_td( $val );
		}
	}
	return $val;
}

function mee_lang_np_traduci_options_td( $da = '', $a = '' ) {
	global $mee_lang_np_da, $mee_lang_np_a;
	if ( $da !== '' ) $mee_lang_np_da = (string) $da;
	if ( $a !== '' ) $mee_lang_np_a = (string) $a;

	$option_names = apply_filters( 'mee_lang_np_td_option_names', array( 'td_options', 'td_011' ) );

	foreach ( $option_names as $opt_name ) {
		$val = get_option( $opt_name );
		if ( ! is_array( $val ) && ! is_string( $val ) ) {
			continue;
		}
		$nuovo = mee_lang_np_processa_opzioni( $val, $mee_lang_np_da, $mee_lang_np_a );
		if ( $nuovo !== $val ) {
			update_option( $opt_name, $nuovo, false );
		}
	}
}

/* ------------------------------------------------------------------ */
/* Funzione bulk: adatta tutto il tema                                 */
/* ------------------------------------------------------------------ */

function mee_lang_np_adatta_tematd( $da, $a ) {
	global $mee_lang_np_da, $mee_lang_np_a;
	mee_lang_np_set_lingue( $da, $a );

	// 1) post e pagine con contenuto TD
	$posts = get_posts(
		array(
			'post_type'      => 'any',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'orderby'        => 'ID',
			'order'          => 'ASC',
		)
	);

	if ( is_array( $posts ) ) {
		foreach ( $posts as $p ) {
			if ( ! ( $p instanceof WP_Post ) ) {
				continue;
			}
			$old = (string) $p->post_content;
			if ( strpos( $old, '[' ) !== false ) {
				$new = mee_lang_np_processa_shortcode_td( $old );
				if ( $new !== $old && $new !== '' ) {
					wp_update_post(
						array(
							'ID'           => $p->ID,
							'post_content' => $new,
						)
					);
				}
			}
			mee_lang_np_traduci_post_meta_td( $p->ID, $da, $a );
		}
	}

	// 2) template td_*
	mee_lang_np_traduci_templates_td( $da, $a );

	// 3) opzioni td_*
	mee_lang_np_traduci_options_td( $da, $a );
}

/* ------------------------------------------------------------------ */
/* Gettext: solo memoria, mai chiamata API a runtime                    */
/* ------------------------------------------------------------------ */

function mee_lang_np_dominio_td( $domain ) {
	$d = strtolower( (string) $domain );
	if ( $d === '' ) {
		return false;
	}
	if ( strpos( $d, 'tagdiv' ) !== false ) return true;
	if ( strpos( $d, 'newspaper' ) !== false ) return true;
	if ( strpos( $d, 'td-composer' ) !== false ) return true;
	if ( strpos( $d, 'td_' ) !== false ) return true;
	if ( $d === 'td' || strpos( $d, 'td' ) === 0 ) return true;
	return false;
}

function mee_lang_np_lingua_corrente() {
	if ( function_exists( 'mee_lang_lingua_corrente' ) ) {
		$v = mee_lang_lingua_corrente();
		if ( is_string( $v ) && $v !== '' ) {
			return $v;
		}
	}
	if ( isset( $GLOBALS['mee_lang_lingua_corrente'] ) && is_string( $GLOBALS['mee_lang_lingua_corrente'] ) ) {
		return $GLOBALS['mee_lang_lingua_corrente'];
	}
	$loc = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
	if ( is_string( $loc ) && $loc !== '' ) {
		return substr( $loc, 0, 2 );
	}
	return '';
}

function mee_lang_np_lingua_sorgente() {
	if ( function_exists( 'mee_lang_lingua_default' ) ) {
		$v = mee_lang_lingua_default();
		if ( is_string( $v ) && $v !== '' ) {
			return $v;
		}
	}
	if ( isset( $GLOBALS['mee_lang_lingua_default'] ) && is_string( $GLOBALS['mee_lang_lingua_default'] ) ) {
		return $GLOBALS['mee_lang_lingua_default'];
	}
	return 'it';
}

function mee_lang_np_gettext( $translated, $text, $domain ) {
	if ( ! mee_lang_np_dominio_td( $domain ) ) {
		return $translated;
	}
	$da = mee_lang_np_lingua_sorgente();
	$a  = mee_lang_np_lingua_corrente();
	if ( $a === '' || $da === $a ) {
		return $translated;
	}
	$mem = mee_lang_np_memoria_get( (string) $text, $da, $a );
	if ( is_string( $mem ) && $mem !== '' ) {
		if ( function_exists( 'esc_html' ) ) {
			// restituisce la stringa della memoria senza ulteriori filtri aggressivi
		}
		return $mem;
	}
	return $translated;
}

function mee_lang_np_gettext_ctx( $translated, $text, $context, $domain ) {
	unset( $context );
	return mee_lang_np_gettext( $translated, $text, $domain );
}

// hook gettext (solo se il tema usa domini gestiti)
add_filter( 'gettext', 'mee_lang_np_gettext', 10, 3 );
add_filter( 'gettext_with_context', 'mee_lang_np_gettext_ctx', 10, 4 );

/* ------------------------------------------------------------------ */
/* Hook opzionali su salvataggio pagina (best-effort)                  */
/* ------------------------------------------------------------------ */

function mee_lang_np_su_salvataggio( $post_id, $post, $update ) {
	unset( $post, $update );
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) ) {
		return;
	}
	$da = mee_lang_np_lingua_sorgente();
	$a  = mee_lang_np_lingua_corrente();
	if ( $a === '' || $da === $a ) {
		return;
	}
	mee_lang_np_traduci_post_meta_td( $post_id, $da, $a );
}
add_action( 'save_post', 'mee_lang_np_su_salvataggio', 20, 3 );
```