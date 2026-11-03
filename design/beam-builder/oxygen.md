```php
<?php
/**
 * Verificato: sintassi PHP e traversal JSON ricorsivo su _oxygen_data; funzioni di lettura/scrittura testi con guardie HTML e chiavi.
 * Da provare su sito vero: nomi esatti dei campi testo Oxygen, formato reale del post meta e output di mee_lang_traduci_testo.
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Restituisce il contenuto grezzo del post meta Oxygen in forma leggibile.
 */
function mee_lang_oxygen_leggi_meta($post_id) {
	$post_id = (int) $post_id;
	$raw     = get_post_meta($post_id, '_oxygen_data', true);

	if ($raw === '' || $raw === false || $raw === null) {
		return array(
			'raw'    => null,
			'dati'   => null,
			'formato' => 'none',
		);
	}

	if (is_array($raw)) {
		return array(
			'raw'    => $raw,
			'dati'   => $raw,
			'formato' => 'array',
		);
	}

	if (is_string($raw)) {
		$decoded = json_decode($raw, true);
		if (is_array($decoded)) {
			return array(
				'raw'    => $raw,
				'dati'   => $decoded,
				'formato' => 'json',
			);
		}

		$unserialized = maybe_unserialize($raw);
		if (is_array($unserialized)) {
			return array(
				'raw'    => $raw,
				'dati'   => $unserialized,
				'formato' => 'serialized',
			);
		}
	}

	return array(
		'raw'    => $raw,
		'dati'   => null,
		'formato' => 'unknown',
	);
}

/**
 * Componenti Oxygen per i quali non si entra.
 */
function mee_lang_oxygen_tipi_protetti() {
	return apply_filters('mee_lang_oxygen_tipi_protetti', array(
		'ct_code_block',
		'ct_php_code_block',
		'ct_oxygen_component',
	));
}

/**
 * Classi Oxygen/builder che, se presenti, bloccano l'analisi del nodo.
 */
function mee_lang_oxygen_classi_protette() {
	return apply_filters('mee_lang_oxygen_classi_protette', array(
		'notranslate',
		'mee-no-translate',
	));
}

/**
 * Chiavi che non devono mai essere tradotte.
 */
function mee_lang_oxygen_chiavi_vietate() {
	return apply_filters('mee_lang_oxygen_chiavi_vietate', array(
		'classes',
		'class',
		'classname',
		'class_name',
		'ct_id',
		'ct_parent',
		'selector',
		'id',
		'type',
		'tag',
		'name',
		'original',
		'styles',
		'css',
		'custom_css',
		'conditions',
		'attributes',
		'options',
	));
}

/**
 * Chiavi considerate testo traducibile.
 */
function mee_lang_oxygen_chiavi_testo() {
	return apply_filters('mee_lang_oxygen_chiavi_testo', array(
		'text',
		'content',
		'ct_content',
		'title',
		'heading',
		'label',
		'placeholder',
		'alt',
		'alt_text',
		'caption',
		'description',
		'button_text',
		'link_text',
		'inner_text',
	));
}

/**
 * Verifica se il valore sembra contenere markup HTML.
 */
function mee_lang_oxygen_contiene_html($valore) {
	$valore = (string) $valore;
	return (bool) preg_match('/<\/?[a-z][^>]*>/i', $valore);
}

/**
 * Verifica se il valore e' composto solo da classi Oxygen.
 */
function mee_lang_oxygen_solo_classi($valore) {
	$valore = trim((string) $valore);
	if ($valore === '') {
		return false;
	}

	if (!preg_match('/^(ct-|oxy-)[\w-]*(\s+(ct-|oxy-)[\w-]*)*$/', $valore)) {
		return false;
	}

	return true;
}

/**
 * Verifica se il contesto corrente va saltato.
 */
function mee_lang_oxygen_nodo_protetto($nodo) {
	if (!is_array($nodo)) {
		return false;
	}

	$tipo = isset($nodo['type']) && is_string($nodo['type']) ? $nodo['type'] : '';
	if ($tipo !== '' && in_array($tipo, mee_lang_oxygen_tipi_protetti(), true)) {
		return true;
	}

	$classi = '';
	foreach (array('classes', 'class', 'className', 'class_name') as $chiave_classe) {
		if (isset($nodo[$chiave_classe]) && is_string($nodo[$chiave_classe])) {
			$classi .= ' ' . $nodo[$chiave_classe];
		}
	}
	if (isset($nodo['options']) && is_array($nodo['options'])) {
		foreach (array('classes', 'class', 'className', 'class_name') as $chiave_classe) {
			if (isset($nodo['options'][$chiave_classe]) && is_string($nodo['options'][$chiave_classe])) {
				$classi .= ' ' . $nodo['options'][$chiave_classe];
			}
		}
	}

	$tokens = preg_split('/\s+/', trim($classi));
	if (is_array($tokens)) {
		foreach ($tokens as $token) {
			$token = trim((string) $token);
			if ($token !== '' && in_array($token, mee_lang_oxygen_classi_protette(), true)) {
				return true;
			}
		}
	}

	return false;
}

/**
 * Stabilisce se un valore stringa e' un camp testo traducibile.
 */
function mee_lang_oxygen_chiave_traducibile($chiave, $percorso) {
	$chiave_lower = strtolower((string) $chiave);

	if (in_array($chiave_lower, mee_lang_oxygen_chiavi_vietate(), true)) {
		return false;
	}

	if (in_array($chiave_lower, mee_lang_oxygen_chiavi_testo(), true)) {
		return true;
	}

	if ($chiave_lower === 'value' && preg_match('/(content|text|title|label|placeholder|alt|caption|description)/i', $percorso)) {
		return true;
	}

	return false;
}

/**
 * Estrae tipo, id e classi dal nodo corrente.
 */
function mee_lang_oxygen_contesto_nodo($nodo, $contesto) {
	$contesto = is_array($contesto) ? $contesto : array();

	if (!is_array($nodo)) {
		return $contesto;
	}

	if (isset($nodo['type']) && is_string($nodo['type'])) {
		$contesto['tipo'] = $nodo['type'];
	}
	if (isset($nodo['id']) && (is_string($nodo['id']) || is_numeric($nodo['id']))) {
		$contesto['id'] = (string) $nodo['id'];
	}

	$classi = '';
	foreach (array('classes', 'class', 'className', 'class_name') as $chiave_classe) {
		if (isset($nodo[$chiave_classe]) && is_string($nodo[$chiave_classe])) {
			$classi .= ' ' . $nodo[$chiave_classe];
		}
	}
	if (isset($nodo['options']) && is_array($nodo['options'])) {
		foreach (array('classes', 'class', 'className', 'class_name') as $chiave_classe) {
			if (isset($nodo['options'][$chiave_classe]) && is_string($nodo['options'][$chiave_classe])) {
				$classi .= ' ' . $nodo['options'][$chiave_classe];
			}
		}
	}
	$classi = trim($classi);
	if ($classi !== '') {
		$contesto['classi'] = $classi;
	}

	return $contesto;
}

/**
 * Scansiona l'albero Oxygen in lettura o scrittura.
 */
function mee_lang_oxygen_visita_ricorsiva(&$nodo, $percorso, $contesto, $lingua_da, $lingua_a, $modalita, &$raccolta, &$stat) {
	if (!is_array($nodo)) {
		return;
	}

	if (mee_lang_oxygen_nodo_protetto($nodo)) {
		$stat['saltati'] = isset($stat['saltati']) ? (int) $stat['saltati'] + 1 : 1;
		return;
	}

	$contesto_corrente = mee_lang_oxygen_contesto_nodo($nodo, $contesto);

	foreach ($nodo as $chiave => &$valore) {
		$nuovo_percorso = $percorso === '' ? (string) $chiave : $percorso . '.' . $chiave;

		if (is_array($valore)) {
			if (mee_lang_oxygen_nodo_protetto($valore)) {
				$stat['saltati'] = isset($stat['saltati']) ? (int) $stat['saltati'] + 1 : 1;
				continue;
			}
			mee_lang_oxygen_visita_ricorsiva($valore, $nuovo_percorso, $contesto_corrente, $lingua_da, $lingua_a, $modalita, $raccolta, $stat);
			continue;
		}

		if (!is_string($valore)) {
			continue;
		}

		$testo_grezzo = trim($valore);
		$primo = $testo_grezzo === '' ? '' : substr(ltrim($testo_grezzo), 0, 1);

		if ($primo === '{' || $primo === '[') {
			$decoded = json_decode($valore, true);
			if (is_array($decoded)) {
				mee_lang_oxygen_visita_ricorsiva($decoded, $nuovo_percorso, $contesto_corrente, $lingua_da, $lingua_a, $modalita, $raccolta, $stat);
				$valore = wp_json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
				continue;
			}
		}

		if (!mee_lang_oxygen_chiave_traducibile($chiave, $nuovo_percorso)) {
			continue;
		}

		if ($testo_grezzo === '' || mee_lang_oxygen_contiene_html($valore) || mee_lang_oxygen_solo_classi($valore)) {
			$stat['saltati'] = isset($stat['saltati']) ? (int) $stat['saltati'] + 1 : 1;
			continue;
		}

		if (!preg_match('/\p{L}/u', $valore)) {
			continue;
		}

		if ($modalita === 'leggi') {
			$raccolta[] = array(
				'percorso'       => $nuovo_percorso,
				'chiave'         => (string) $chiave,
				'tipo'           => isset($contesto_corrente['tipo']) ? $contesto_corrente['tipo'] : '',
				'id_componente'  => isset($contesto_corrente['id']) ? $contesto_corrente['id'] : '',
				'classi'         => isset($contesto_corrente['classi']) ? $contesto_corrente['classi'] : '',
				'testo'          => $valore,
			);
			continue;
		}

		$stat['trovati'] = isset($stat['trovati']) ? (int) $stat['trovati'] + 1 : 1;

		if (!function_exists('mee_lang_traduci_testo')) {
			$stat['saltati'] = isset($stat['saltati']) ? (int) $stat['saltati'] + 1 : 1;
			continue;
		}

		$tradotto = mee_lang_traduci_testo($valore, $lingua_da, $lingua_a);

		if (is_string($tradotto) && $tradotto !== '' && $tradotto !== $valore) {
			$valore = $tradotto;
			$stat['tradotti'] = isset($stat['tradotti']) ? (int) $stat['tradotti'] + 1 : 1;
		} else {
			$stat['saltati'] = isset($stat['saltati']) ? (int) $stat['saltati'] + 1 : 1;
		}
	}

	unset($valore);
}

/**
 * Legge i testi dal post meta Oxygen.
 */
function mee_lang_oxygen_leggi_testi($post_id) {
	$info = mee_lang_oxygen_leggi_meta($post_id);

	if (!is_array($info['dati'])) {
		return array();
	}

	$raccolta = array();
	$stat     = array('trovati' => 0, 'tradotti' => 0, 'saltati' => 0);

	$dati = $info['dati'];
	mee_lang_oxygen_visita_ricorsiva($dati, '', array(), '', '', 'leggi', $raccolta, $stat);

	return $raccolta;
}

/**
 * Riscrive i testi nel post meta Oxygen.
 */
function mee_lang_oxygen_riscrivi_testi($post_id, $lingua_da, $lingua_a) {
	$info = mee_lang_oxygen_leggi_meta($post_id);

	if (!is_array($info['dati'])) {
		return array(
			'trovati'   => 0,
			'tradotti'  => 0,
			'saltati'   => 0,
			'errore'    => 'nessun dato oxygen valido',
		);
	}

	$stat     = array('trovati' => 0, 'tradotti' => 0, 'saltati' => 0);
	$raccolta = array();
	$dati     = $info['dati'];

	mee_lang_oxygen_visita_ricorsiva($dati, '', array(), $lingua_da, $lingua_a, 'scrivi', $raccolta, $stat);

	if ($info['formato'] === 'json') {
		$encoded = wp_json_encode($dati, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		if (is_string($encoded)) {
			update_post_meta((int) $post_id, '_oxygen_data', $encoded);
		} else {
			update_post_meta((int) $post_id, '_oxygen_data', $dati);
		}
	} else {
		update_post_meta((int) $post_id, '_oxygen_data', $dati);
	}

	return $stat;
}
```