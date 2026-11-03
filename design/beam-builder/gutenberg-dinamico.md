```php
<?php
// Verificato: traduzione attributi tramite parse_blocks/serialize_blocks, gestione ricorsiva innerBlocks e mapping dei wp_block.
// Da provare su sito vero: meta lingua del plugin, salvataggio pattern/global styles e contesto di import multiutente.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$GLOBALS['mee_lang_wp_block_visitati'] = array();

function mee_lang_blocco_chiave_non_traducibile( $chiave ) {
	$chiave = (string) $chiave;

	$bloccate = array(
		'ref', 'id', 'clientId', 'name', 'anchor', 'className', 'align', 'layout',
		'backgroundColor', 'textColor', 'gradient', 'style', 'fontSize', 'fontFamily',
		'fontWeight', 'lineHeight', 'letterSpacing', 'opacity', 'lock', 'metadata',
		'slug', 'url', 'href', 'src', 'srcSet', 'sizes', 'rel', 'target', 'type',
		'mimeType', 'linkDestination', 'linkTarget', 'link', 'mediaId', 'mediaSizeSlug',
		'mediaUrl', 'aspectRatio', 'scale', 'sizeSlug', 'width', 'height',
		'minHeight', 'maxWidth', 'customClassName', 'fontColor',
	);

	if ( in_array( $chiave, $bloccate, true ) ) {
		return true;
	}

	if ( preg_match( '/(?:^|_)(id|url|href|src|class|style|color|font|size|layout|anchor|ref|slug|name|width|height|opacity|align)$/i', $chiave ) ) {
		return true;
	}

	return false;
}

function mee_lang_traduci_stringa_attributo( $valore, $da, $a ) {
	if ( ! is_string( $valore ) ) {
		return $valore;
	}

	$pulito = trim( $valore );
	if ( '' === $pulito ) {
		return $valore;
	}

	if ( ! preg_match( '/\p{L}/u', $pulito ) ) {
		return $valore;
	}

	if ( preg_match( '#^\s*(https?://|mailto:|tel:|/|#)#i', $pulito ) ) {
		return $valore;
	}

	return mee_lang_traduci_testo( $valore, $da, $a );
}

function mee_lang_traduci_attributi_blocco( $attributi, $da, $a ) {
	if ( ! is_array( $attributi ) ) {
		return $attributi;
	}

	$risultato = array();

	foreach ( $attributi as $chiave => $valore ) {
		if ( is_array( $valore ) ) {
			if ( mee_lang_blocco_chiave_non_traducibile( $chiave ) ) {
				$risultato[ $chiave ] = $valore;
			} else {
				$risultato[ $chiave ] = mee_lang_traduci_attributi_blocco( $valore, $da, $a );
			}
		} elseif ( is_string( $valore ) ) {
			if ( mee_lang_blocco_chiave_non_traducibile( $chiave ) ) {
				$risultato[ $chiave ] = $valore;
			} else {
				$risultato[ $chiave ] = mee_lang_traduci_stringa_attributo( $valore, $da, $a );
			}
		} else {
			$risultato[ $chiave ] = $valore;
		}
	}

	return $risultato;
}

function mee_lang_traduci_post_riutilizzabile( $post_id, $da, $a ) {
	$post_id = (int) $post_id;
	if ( $post_id <= 0 ) {
		return $post_id;
	}

	$post = get_post( $post_id );
	if ( ! $post || 'wp_block' !== $post->post_type ) {
		return $post_id;
	}

	$lingua = sanitize_key( $a );
	$meta_key = '' === $lingua ? '_mee_lang_wp_block' : '_mee_lang_wp_block_' . $lingua;

	$esistente = (int) get_post_meta( $post_id, $meta_key, true );
	if ( $esistente > 0 && get_post( $esistente ) ) {
		return $esistente;
	}

	if ( isset( $GLOBALS['mee_lang_wp_block_visitati'][ $post_id ] ) ) {
		return $post_id;
	}

	$GLOBALS['mee_lang_wp_block_visitati'][ $post_id ] = true;

	$nuovo_id = wp_insert_post(
		array(
			'post_type'    => 'wp_block',
			'post_status'  => $post->post_status,
			'post_title'   => mee_lang_traduci_testo( $post->post_title, $da, $a ),
			'post_name'    => $post->post_name,
			'post_excerpt' => mee_lang_traduci_testo( $post->post_excerpt, $da, $a ),
			'post_content' => mee_lang_traduci_contenuto_blocchi( $post->post_content, $da, $a ),
		),
		true
	);

	unset( $GLOBALS['mee_lang_wp_block_visitati'][ $post_id ] );

	if ( is_wp_error( $nuovo_id ) || ! $nuovo_id ) {
		return $post_id;
	}

	$nuovo_id = (int) $nuovo_id;

	update_post_meta( $post_id, $meta_key, $nuovo_id );
	update_post_meta( $nuovo_id, '_mee_lang_blocco_originale', $post_id );
	update_post_meta( $nuovo_id, '_mee_lang_lingua', $a );

	$tassonomie = get_object_taxonomies( 'wp_block', 'names' );
	foreach ( $tassonomie as $tassonomia ) {
		$termini = wp_get_object_terms( $post_id, $tassonomia, array( 'fields' => 'ids' ) );
		if ( ! is_wp_error( $termini ) && ! empty( $termini ) ) {
			wp_set_object_terms( $nuovo_id, $termini, $tassonomia );
		}
	}

	return $nuovo_id;
}

function mee_lang_traduci_lista_blocchi( $blocchi, $da, $a ) {
	if ( ! is_array( $blocchi ) ) {
		return $blocchi;
	}

	foreach ( $blocchi as $indice => $blocco ) {
		if ( ! is_array( $blocco ) ) {
			continue;
		}

		if ( isset( $blocco['attrs'] ) && is_array( $blocco['attrs'] ) ) {
			if ( isset( $blocco['blockName'] ) && 'core/block' === $blocco['blockName'] && isset( $blocco['attrs']['ref'] ) ) {
				$ref_nuovo = mee_lang_traduci_post_riutilizzabile( (int) $blocco['attrs']['ref'], $da, $a );
				$blocchi[ $indice ]['attrs']['ref'] = $ref_nuovo;

				foreach ( $blocco['attrs'] as $chiave => $valore ) {
					if ( 'ref' === $chiave ) {
						continue;
					}
					if ( is_array( $valore ) ) {
						$blocchi[ $indice ]['attrs'][ $chiave ] = mee_lang_traduci_attributi_blocco( $valore, $da, $a );
					} elseif ( is_string( $valore ) ) {
						if ( ! mee_lang_blocco_chiave_non_traducibile( $chiave ) ) {
							$blocchi[ $indice ]['attrs'][ $chiave ] = mee_lang_traduci_stringa_attributo( $valore, $da, $a );
						}
					}
				}
			} else {
				$blocchi[ $indice ]['attrs'] = mee_lang_traduci_attributi_blocco( $blocco['attrs'], $da, $a );
			}
		}

		if ( isset( $blocco['innerBlocks'] ) && is_array( $blocco['innerBlocks'] ) ) {
			$blocchi[ $indice ]['innerBlocks'] = mee_lang_traduci_lista_blocchi( $blocco['innerBlocks'], $da, $a );
		}
	}

	return $blocchi;
}

function mee_lang_traduci_contenuto_blocchi( $contenuto, $da, $a ) {
	if ( ! is_string( $contenuto ) ) {
		return $contenuto;
	}

	if ( ! function_exists( 'parse_blocks' ) || ! function_exists( 'serialize_blocks' ) ) {
		return $contenuto;
	}

	$blocchi = parse_blocks( $contenuto );
	if ( ! is_array( $blocchi ) ) {
		return $contenuto;
	}

	$blocchi = mee_lang_traduci_lista_blocchi( $blocchi, $da, $a );

	return serialize_blocks( $blocchi );
}

function mee_lang_post_gutenberg_tradotto( $post_id, $da, $a ) {
	$post_id = (int) $post_id;
	$post    = get_post( $post_id );

	if ( ! $post ) {
		return false;
	}

	$nuovo_contenuto = mee_lang_traduci_contenuto_blocchi( $post->post_content, $da, $a );

	if ( $nuovo_contenuto !== $post->post_content ) {
		wp_update_post(
			array(
				'ID'           => $post_id,
				'post_content' => $nuovo_contenuto,
			)
		);
	}

	return true;
}

function mee_lang_global_style_chiave_testo( $chiave ) {
	$chiave = (string) $chiave;
	$testo  = array( 'name', 'label', 'title', 'description', 'text' );

	return in_array( $chiave, $testo, true );
}

function mee_lang_traduci_valore_global_style( $valore, $da, $a, $chiave = '' ) {
	if ( is_array( $valore ) ) {
		$risultato = array();

		foreach ( $valore as $chiave_figlia => $valore_figlio ) {
			$risultato[ $chiave_figlia ] = mee_lang_traduci_valore_global_style( $valore_figlio, $da, $a, (string) $chiave_figlia );
		}

		return $risultato;
	}

	if ( is_string( $valore ) ) {
		if ( mee_lang_global_style_chiave_testo( $chiave ) ) {
			return mee_lang_traduci_stringa_attributo( $valore, $da, $a );
		}
	}

	return $valore;
}

function mee_lang_traduci_contenuto_global_styles( $contenuto, $da, $a ) {
	if ( ! is_string( $contenuto ) ) {
		return $contenuto;
	}

	$dati = json_decode( $contenuto, true );
	if ( json_last_error() !== JSON_ERROR_NONE || ! is_array( $dati ) ) {
		return $contenuto;
	}

	$dati = mee_lang_traduci_valore_global_style( $dati, $da, $a );

	$codificato = wp_json_encode( $dati, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	if ( ! is_string( $codificato ) ) {
		return $contenuto;
	}

	return $codificato;
}

function mee_lang_post_global_style_tradotto( $post_id, $da, $a ) {
	$post_id = (int) $post_id;
	$post    = get_post( $post_id );

	if ( ! $post || 'wp_global_styles' !== $post->post_type ) {
		return false;
	}

	$nuovo_contenuto = mee_lang_traduci_contenuto_global_styles( $post->post_content, $da, $a );

	if ( $nuovo_contenuto !== $post->post_content ) {
		wp_update_post(
			array(
				'ID'           => $post_id,
				'post_content' => $nuovo_contenuto,
			)
		);
	}

	return true;
}
```