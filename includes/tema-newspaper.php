<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Il tema Newspaper (tagDiv) e' quello attivo?
 *
 * Il tema definisce TD_THEME_NAME ("Newspaper") quando si carica; senza il
 * tema la costante non c'e' e si guarda il tema attivo (template o nome, cosi'
 * un child theme di Newspaper conta). Senza Newspaper torna false e nessuna
 * logica del tema gira: niente traduzioni di opzioni, niente collegamento
 * delle pagine phone.
 *
 * @return bool
 */
if ( ! function_exists( 'mee_lang_newspaper_attivo' ) ) {
	function mee_lang_newspaper_attivo() {
		if ( defined( 'TD_THEME_NAME' ) && 'newspaper' === strtolower( (string) TD_THEME_NAME ) ) {
			return true;
		}
		if ( ! function_exists( 'wp_get_theme' ) ) {
			return false;
		}
		$tema = wp_get_theme();
		if ( ! is_object( $tema ) || ! method_exists( $tema, 'get_template' ) ) {
			return false;
		}
		$modello = strtolower( (string) $tema->get_template() );
		$nome    = method_exists( $tema, 'get' ) ? strtolower( (string) $tema->get( 'Name' ) ) : '';
		return 'newspaper' === $modello || 'newspaper' === $nome;
	}
}

/**
 * Traduce i post meta del tema con chiave che inizia per td_.
 */
function mee_lang_newspaper_traduci_meta_post( $post_origine_id, $post_traduzione_id, $da, $a ) {
    $post_origine_id    = (int) $post_origine_id;
    $post_traduzione_id = (int) $post_traduzione_id;

    if ( $post_origine_id <= 0 || $post_traduzione_id <= 0 || $da === $a ) {
        return;
    }

    $tutte_meta = get_post_meta( $post_origine_id );

    if ( ! is_array( $tutte_meta ) || empty( $tutte_meta ) ) {
        return;
    }

    foreach ( $tutte_meta as $chiave => $valori ) {
        if ( strpos( $chiave, 'td_' ) !== 0 ) {
            continue;
        }

        if ( ! is_array( $valori ) ) {
            $valori = array( $valori );
        }

        if ( empty( $valori ) ) {
            continue;
        }

        $nuovi_valori = array();

        foreach ( $valori as $valore ) {
            $valore_unser = maybe_unserialize( $valore );
            if ( is_string( $valore_unser ) && trim( $valore_unser ) !== '' ) {
                $tradotto = mee_lang_traduci_testo( $valore_unser, $da, $a );
                if ( is_string( $tradotto ) && trim( $tradotto ) !== '' ) {
                    $nuovi_valori[] = $tradotto;
                    continue;
                }
            }
            $nuovi_valori[] = $valore_unser;
        }

        delete_post_meta( $post_traduzione_id, $chiave );

        foreach ( $nuovi_valori as $nuovo_valore ) {
            add_post_meta( $post_traduzione_id, $chiave, $nuovo_valore );
        }
    }
}

/**
 * Restituisce la lista consentita (allowlist) delle chiavi di opzione traducibili per il tema Newspaper.
 */
function mee_lang_newspaper_chiavi_traducibili() {
    $chiavi = array(
        'footer_text',
        'footer_email',
        'top_bar_text',
    );

    return apply_filters( 'mee_lang_newspaper_chiavi_traducibili', $chiavi );
}

/**
 * Traduce le opzioni globali del tema td_options usando un allowlist.
 * Salva le traduzioni esclusivamente in una opzione dedicata del plugin (mee_lang_newspaper_{lang}).
 */
function mee_lang_newspaper_traduci_opzioni_globali( $da, $a ) {
    if ( $da === $a ) {
        return;
    }

    $opzioni = get_option( 'td_options' );

    if ( ! is_array( $opzioni ) || empty( $opzioni ) ) {
        return;
    }

    $chiavi_consentite = mee_lang_newspaper_chiavi_traducibili();

    if ( ! is_array( $chiavi_consentite ) || empty( $chiavi_consentite ) ) {
        return;
    }

    $tradotte = array();

    foreach ( $chiavi_consentite as $chiave ) {
        if ( isset( $opzioni[ $chiave ] ) && is_string( $opzioni[ $chiave ] ) ) {
            $testo = trim( $opzioni[ $chiave ] );
            if ( $testo !== '' ) {
                $tradotto = mee_lang_traduci_testo( $testo, $da, $a );
                if ( is_string( $tradotto ) && trim( $tradotto ) !== '' ) {
                    $tradotte[ $chiave ] = trim( $tradotto );
                }
            }
        }
    }

    if ( empty( $tradotte ) ) {
        return;
    }

    $chiave_opzione = 'mee_lang_newspaper_' . sanitize_key( $a );

    update_option( $chiave_opzione, $tradotte, false );
}

/**
 * Filtra le opzioni td_options sovrapponendo le traduzioni salvate dal plugin per la lingua corrente.
 */
function mee_lang_newspaper_opzioni_per_lingua( $valore ) {
    if ( ! mee_lang_newspaper_attivo() ) {
        return $valore;
    }
    /* Solo front-end: in admin, AJAX e REST il pannello del tema legge e salva
       td_options, e non deve vedere i valori tradotti. */
    if ( function_exists( 'is_admin' ) && is_admin() ) {
        return $valore;
    }
    if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
        return $valore;
    }
    if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
        return $valore;
    }
    if ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) {
        return $valore;
    }
    if ( function_exists( 'is_customize_preview' ) && is_customize_preview() ) {
        return $valore;
    }
    if ( defined( 'WP_CLI' ) && WP_CLI ) {
        return $valore;
    }
    if ( ! function_exists( 'mee_lang_lingua_corrente' ) ) {
        return $valore;
    }

    $lingua = mee_lang_lingua_corrente();

    if ( ! is_string( $lingua ) || $lingua === '' ) {
        return $valore;
    }
    if ( function_exists( 'mee_lang_lingua_del_sito' ) && $lingua === mee_lang_lingua_del_sito() ) {
        return $valore;
    }

    $tradotte = get_option( 'mee_lang_newspaper_' . sanitize_key( $lingua ) );

    if ( ! is_array( $tradotte ) || empty( $tradotte ) ) {
        return $valore;
    }

    if ( ! is_array( $valore ) ) {
        $valore = array();
    }

    foreach ( $tradotte as $chiave => $testo_tradotto ) {
        if ( is_string( $testo_tradotto ) && trim( $testo_tradotto ) !== '' ) {
            $valore[ $chiave ] = $testo_tradotto;
        }
    }

    return $valore;
}

add_filter( 'option_td_options', 'mee_lang_newspaper_opzioni_per_lingua' );

/**
 * Callback agganciata alla creazione di una traduzione.
 */
function mee_lang_newspaper_su_traduzione_creata() {
    if ( ! mee_lang_newspaper_attivo() ) {
        return;
    }
    $argomenti = func_get_args();

    $id_post = array();
    $lingue  = array();

    foreach ( $argomenti as $argomento ) {
        if ( is_numeric( $argomento ) ) {
            $id = (int) $argomento;

            if ( $id > 0 ) {
                $id_post[] = $id;
            }
        } elseif ( is_string( $argomento ) && preg_match( '/^[a-zA-Z]{2,}(?:[-_][a-zA-Z]{2,})?$/', $argomento ) ) {
            $lingue[] = $argomento;
        }
    }

    /* L'azione mee_lang_traduzione_creata arriva come
       (id_copia, id_originale, lingua_arrivo): il primo id e' la copia
       appena creata, il secondo l'originale. */
    $traduzione_id = isset( $id_post[0] ) ? (int) $id_post[0] : 0;
    $origine_id    = isset( $id_post[1] ) ? (int) $id_post[1] : 0;

    $a  = isset( $lingue[0] ) ? $lingue[0] : '';
    $da = '';

    if ( $da === '' && $origine_id > 0 && function_exists( 'mee_lang_lingua_del_post' ) ) {
        $da = mee_lang_lingua_del_post( $origine_id );
    }

    if ( $a === '' && $traduzione_id > 0 && function_exists( 'mee_lang_lingua_del_post' ) ) {
        $a = mee_lang_lingua_del_post( $traduzione_id );
    }

    if ( $origine_id <= 0 || $traduzione_id <= 0 || ! is_string( $da ) || $da === '' || ! is_string( $a ) || $a === '' || $da === $a ) {
        return;
    }

    if ( ! function_exists( 'mee_lang_traduci_testo' ) ) {
        return;
    }

    mee_lang_newspaper_traduci_meta_post( $origine_id, $traduzione_id, $da, $a );
    mee_lang_newspaper_traduci_opzioni_globali( $da, $a );
}

add_action( 'mee_lang_traduzione_creata', 'mee_lang_newspaper_su_traduzione_creata', 10, 4 );
/**
 * [26/11/2026] Le pagine mobile del tema Newspaper non devono essere indicizzate
 * né comparire nella mappa del sito: hanno un indirizzo diretto proprio, ma il
 * traffico va alla pagina desktop corrispondente.
 */
function mee_lang_newspaper_e_pagina_mobile( $post_id ) {
	$post_id = (int) $post_id;
	if ( $post_id <= 0 || ! function_exists( 'get_post_meta' ) ) {
		return false;
	}
	$valore = get_post_meta( $post_id, 'tdc_is_mobile_template', true );
	return '1' === (string) $valore;
}

/**
 * Esclude le pagine mobile dalla sitemap di mee-lang.
 */
function mee_lang_newspaper_mobile_da_sitemap( $ids ) {
	if ( ! is_array( $ids ) ) {
		$ids = array();
	}
	$filtrati = array();
	foreach ( $ids as $id ) {
		$id = (int) $id;
		if ( $id > 0 && mee_lang_newspaper_e_pagina_mobile( $id ) ) {
			continue;
		}
		$filtrati[] = $id;
	}
	return $filtrati;
}
add_filter( 'mee_lang_sitemap_post_ids', 'mee_lang_newspaper_mobile_da_sitemap' );

/**
 * Esclude le pagine mobile dalla sitemap di Yoast.
 */
function mee_lang_newspaper_mobile_yoast_sitemap( $ids ) {
	if ( ! is_array( $ids ) ) {
		$ids = array();
	}
	$esclusi = $ids;
	// aggiunge tutte le pagine mobile, conservando quelle già presenti
	if ( function_exists( 'get_posts' ) ) {
		$mobile = get_posts( array( 'post_type' => 'any', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => 'tdc_is_mobile_template', 'meta_value' => '1', 'no_found_rows' => true, 'mee_lang_senza_filtro' => true ) );
		foreach ( (array) $mobile as $mid ) {
			$mid = (int) $mid;
			if ( $mid > 0 && ! in_array( $mid, $esclusi, true ) ) {
				$esclusi[] = $mid;
			}
		}
	}
	return array_values( array_unique( $esclusi ) );
}
add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', 'mee_lang_newspaper_mobile_yoast_sitemap' );

/**
 * [26/11/2026] Collega le pagine mobile Newspaper come traduzioni, derivate dal
 * gruppo desktop: per ogni desktop del gruppo segue tdc_mobile_template_id e
 * scrive il gruppo mobile con le stesse lingue. I gruppi desktop restano invariati.
 */
function mee_lang_newspaper_sincronizza_mobile( $post_id ) {
	$post_id = (int) $post_id;
	if ( $post_id <= 0 || ! function_exists( 'mee_lang_gruppo' ) ) {
		return;
	}
	if ( function_exists( 'mee_lang_mobile_spento' ) && mee_lang_mobile_spento() ) {
		return;
	}
	$gruppo_desktop = mee_lang_gruppo( $post_id );
	if ( ! is_array( $gruppo_desktop ) || empty( $gruppo_desktop ) ) {
		return;
	}

	$gruppo_mobile = array();
	foreach ( $gruppo_desktop as $lingua => $id_desktop ) {
		$id_desktop = (int) $id_desktop;
		if ( $id_desktop <= 0 ) {
			continue;
		}
		$mobile_id = 0;
		if ( function_exists( 'get_post_meta' ) ) {
			$mobile_id = (int) get_post_meta( $id_desktop, 'tdc_mobile_template_id', true );
		}
		if ( $mobile_id <= 0 ) {
			continue;
		}
		if ( ! function_exists( 'mee_lang_newspaper_e_pagina_mobile' ) || ! mee_lang_newspaper_e_pagina_mobile( $mobile_id ) ) {
			continue;
		}
		if ( function_exists( 'mee_lang_lingua_del_post' ) ) {
			$lingua_post = mee_lang_lingua_del_post( $mobile_id );
			if ( is_string( $lingua_post ) && $lingua_post !== '' && strtolower( $lingua_post ) !== strtolower( (string) $lingua ) ) {
				continue;
			}
		}
		$gruppo_mobile[ (string) $lingua ] = $mobile_id;
	}

	// Servono almeno due pagine mobile diverse, una per lingua.
	if ( count( $gruppo_mobile ) < 2 || count( array_unique( $gruppo_mobile ) ) !== count( $gruppo_mobile ) ) {
		return;
	}

	if ( function_exists( 'mee_lang_mobile_ricorda' ) ) {
		$da_cambiare = array();
		foreach ( $gruppo_mobile as $mid ) {
			$mid = (int) $mid;
			if ( $mid > 0 && get_post_meta( $mid, 'mee_lang_gruppo', true ) != $gruppo_mobile ) {
				$da_cambiare[] = $mid;
			}
		}
		if ( ! empty( $da_cambiare ) ) {
			mee_lang_mobile_ricorda( $da_cambiare );
		}
	}

	if ( function_exists( 'mee_lang_scrivi_gruppo' ) ) {
		mee_lang_scrivi_gruppo( $gruppo_mobile );
	}
	// lingua su mobile se mancante
	foreach ( $gruppo_mobile as $lingua => $id_mobile ) {
		if ( function_exists( 'mee_lang_assicura_lingua_base' ) ) {
			mee_lang_assicura_lingua_base( (int) $id_mobile, (string) $lingua );
		}
	}
}
add_action( 'mee_lang_traduzione_creata', 'mee_lang_newspaper_sincronizza_mobile', 20, 3 );
// Le traduzioni gia' esistenti si collegano quando si salva la pagina desktop.
add_action( 'save_post_page', 'mee_lang_newspaper_sincronizza_mobile', 20, 1 );

/**
 * Restituisce l'ID della pagina desktop associata alla pagina mobile, oppure 0.
 */
function mee_lang_newspaper_destinazione_mobile( $mobile_id ) {
	$mobile_id = (int) $mobile_id;
	if ( $mobile_id <= 0 || ! function_exists( 'mee_lang_newspaper_e_pagina_mobile' ) || ! mee_lang_newspaper_e_pagina_mobile( $mobile_id ) ) {
		return 0;
	}

	if ( ! function_exists( 'get_posts' ) ) {
		return 0;
	}

	$ids = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => 'tdc_mobile_template_id', 'meta_value' => (string) $mobile_id, 'no_found_rows' => true, 'mee_lang_senza_filtro' => true ) );

	if ( ! is_array( $ids ) || empty( $ids ) ) {
		return 0;
	}

	$lingua_mobile = '';
	if ( function_exists( 'mee_lang_lingua_del_post' ) ) {
		$lingua_mobile = (string) mee_lang_lingua_del_post( $mobile_id );
	}

	$filtrati = array();
	foreach ( $ids as $id ) {
		$id = (int) $id;
		if ( $id <= 0 || $id === $mobile_id ) {
			continue;
		}
		if ( mee_lang_newspaper_e_pagina_mobile( $id ) ) {
			continue;
		}
		if ( $lingua_mobile !== '' && function_exists( 'mee_lang_lingua_del_post' ) ) {
			$lingua_id = (string) mee_lang_lingua_del_post( $id );
			if ( $lingua_id !== '' && $lingua_id !== $lingua_mobile ) {
				continue;
			}
		}
		$filtrati[] = $id;
	}

	$filtrati = array_values( array_unique( $filtrati ) );

	if ( empty( $filtrati ) ) {
		return 0;
	}

	if ( count( $filtrati ) === 1 ) {
		return (int) $filtrati[0];
	}

	$fronte = (int) get_option( 'page_on_front' );
	$candidati_front = array();
	if ( $fronte > 0 ) {
		$candidati_front[] = $fronte;
		if ( function_exists( 'mee_lang_gruppo' ) ) {
			$gruppo_fronte = mee_lang_gruppo( $fronte );
			if ( is_array( $gruppo_fronte ) && ! empty( $gruppo_fronte ) ) {
				foreach ( $gruppo_fronte as $gid ) {
					$gid = (int) $gid;
					if ( $gid > 0 ) {
						$candidati_front[] = $gid;
					}
				}
			}
		}
	}

	foreach ( $filtrati as $fid ) {
		if ( in_array( $fid, $candidati_front, true ) ) {
			return (int) $fid;
		}
	}

	return 0;
}

/**
 * Verifica se la visita alla pagina mobile deve essere lasciata libera.
 */
function mee_lang_newspaper_visita_libera( $mobile_id ) {
	$mobile_id = (int) $mobile_id;

	if ( function_exists( 'mee_lang_mobile_spento' ) && mee_lang_mobile_spento() ) {
		return true;
	}

	if ( function_exists( 'is_admin' ) && is_admin() ) {
		return true;
	}
	if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
		return true;
	}
	if ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) {
		return true;
	}
	if ( function_exists( 'is_preview' ) && is_preview() ) {
		return true;
	}
	if ( function_exists( 'is_customize_preview' ) && is_customize_preview() ) {
		return true;
	}
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return true;
	}
	if ( $mobile_id > 0 && function_exists( 'current_user_can' ) && current_user_can( 'edit_post', $mobile_id ) ) {
		return true;
	}
	if ( isset( $_GET['td_action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return true;
	}

	return false;
}

/**
 * Reindirizza gli utenti che visitano direttamente una pagina mobile verso la desktop corrispondente.
 */
function mee_lang_newspaper_rimanda_mobile() {
	if ( ! function_exists( 'is_singular' ) || ! is_singular() ) {
		return;
	}

	$id = (int) get_queried_object_id();
	if ( $id <= 0 || ! function_exists( 'mee_lang_newspaper_e_pagina_mobile' ) || ! mee_lang_newspaper_e_pagina_mobile( $id ) ) {
		return;
	}

	if ( mee_lang_newspaper_visita_libera( $id ) ) {
		return;
	}

	$desktop = mee_lang_newspaper_destinazione_mobile( $id );
	if ( $desktop <= 0 ) {
		return;
	}

	$url = get_permalink( $desktop );
	if ( ! is_string( $url ) || trim( $url ) === '' ) {
		return;
	}

	wp_safe_redirect( $url, 301 );
	exit;
}
add_action( 'template_redirect', 'mee_lang_newspaper_rimanda_mobile', 0 );

/**
 * Imposta i meta robots noindex, follow per le pagine mobile se visitate direttamente.
 */
function mee_lang_newspaper_mobile_robots( $robots ) {
	if ( function_exists( 'is_singular' ) && is_singular() ) {
		$id = (int) get_queried_object_id();
		if ( $id > 0 && function_exists( 'mee_lang_newspaper_e_pagina_mobile' ) && mee_lang_newspaper_e_pagina_mobile( $id ) ) {
			if ( is_array( $robots ) ) {
				$robots['noindex'] = true;
				$robots['follow'] = true;
				unset( $robots['index'], $robots['nofollow'] );
			}
		}
	}
	return $robots;
}
add_filter( 'wp_robots', 'mee_lang_newspaper_mobile_robots' );
