<?php
if (!defined('ABSPATH')) {
    exit;
}

// Rif: funzioni esistenti mee_lang_* usate senza riscrittura
// Cache remota minima per non martellare il server durante il QA

function mee_lang_qa_has_elementor($id) {
    $data = get_post_meta($id, '_elementor_data', true);
    if (!is_string($data) || trim($data) === '') {
        return false;
    }
    return true;
}

function mee_lang_qa_fetch_hreflang($url) {
    if (!is_string($url) || trim($url) === '') {
        return false;
    }
    $resp = wp_remote_get($url, array(
        'timeout'   => 8,
        'sslverify' => false,
    ));
    if (is_wp_error($resp)) {
        return false;
    }
    $code = (int) wp_remote_retrieve_response_code($resp);
    if ($code < 200 || $code >= 400) {
        return false;
    }
    $body = (string) wp_remote_retrieve_body($resp);
    return (strpos($body, 'hreflang') !== false);
}

// Raccolta di tutte le pagine pubblicate costruite con Elementor
$args_pagine = array(
    'post_type'      => 'page',
    'post_status'    => 'publish',
    'posts_per_page' => -1,
    'no_found_rows'  => true,
    'meta_query'     => array(
        array(
            'key'     => '_elementor_edit_mode',
            'value'   => 'builder',
            'compare' => '=',
        ),
    ),
);
$pagine_elementor = get_posts($args_pagine);

// Raggruppa per gruppo di traduzione (funzione esistente)
$gruppi = array();
foreach ($pagine_elementor as $p) {
    $gid = mee_lang_gruppo($p->ID);
    if (empty($gid)) {
        $gid = 'gruppo_' . (int) $p->ID;
    }
    $gid = (string) $gid;
    if (!isset($gruppi[$gid])) {
        $gruppi[$gid] = array();
    }
    $gruppi[$gid][] = (int) $p->ID;
}

$lingue = array('en', 'it', 'nl');

?>
<!DOCTYPE html>
<html lang="it">
<head>
<meta charset="utf-8">
<title>QA tre lingue - mee-lang</title>
<style>
body { font-family: Arial, sans-serif; margin: 20px; }
table { border-collapse: collapse; width: 100%; }
th, td { border: 1px solid #ccc; padding: 8px; vertical-align: top; }
th { background: #eee; }
.ok { color: #1a7f1a; }
.ko { color: #c00; }
</style>
</head>
<body>
<h1>Lista di controllo QA - tre lingue (en, it, nl)</h1>
<table>
<thead>
<tr>
<th>Gruppo</th>
<th>URL en</th>
<th>URL it</th>
<th>URL nl</th>
<th>Stato atteso</th>
<th>hreflang</th>
<th>Elementor en</th>
<th>Elementor it</th>
<th>Elementor nl</th>
</tr>
</thead>
<tbody>
<?php foreach ($gruppi as $gid => $ids) : ?>
<?php
    $per_lingua = array('en' => 0, 'it' => 0, 'nl' => 0);
    foreach ($ids as $id) {
        $lg = mee_lang_lingua_del_post($id);
        if (isset($per_lingua[$lg]) && $per_lingua[$lg] === 0) {
            $per_lingua[$lg] = $id;
        }
    }

    $urls = array();
    $elem = array();
    $conteggio = 0;
    foreach ($lingue as $lg) {
        $id = $per_lingua[$lg];
        if ($id > 0) {
            $urls[$lg] = get_permalink($id);
            $elem[$lg] = mee_lang_qa_has_elementor($id) ? 'Si' : 'No';
            $conteggio++;
        } else {
            $urls[$lg] = '';
            $elem[$lg] = '-';
        }
    }

    if ($conteggio === 3) {
        $stato_atteso = 'Pubblicato (3/3)';
    } elseif ($conteggio === 0) {
        $stato_atteso = 'Mancante (0/3)';
    } else {
        $stato_atteso = 'Parziale (' . (int) $conteggio . '/3)';
    }

    // Controllo hreflang sulla prima URL disponibile del gruppo
    $url_test = '';
    foreach ($lingue as $lg) {
        if (!empty($urls[$lg])) {
            $url_test = $urls[$lg];
            break;
        }
    }
    $hreflang = mee_lang_qa_fetch_hreflang($url_test) ? 'Si' : 'No';

    // Eventuale traduzione testuale dello stato tramite funzione esistente
    $stato_stampato = mee_lang_traduci_testo($stato_atteso, 'it', mee_lang_lingua_corrente());
?>
<tr>
<td><?php echo esc_html($gid); ?></td>
<td><?php echo $urls['en'] !== '' ? esc_url($urls['en']) : esc_html('-'); ?></td>
<td><?php echo $urls['it'] !== '' ? esc_url($urls['it']) : esc_html('-'); ?></td>
<td><?php echo $urls['nl'] !== '' ? esc_url($urls['nl']) : esc_html('-'); ?></td>
<td><?php echo esc_html($stato_stampato); ?></td>
<td class="<?php echo $hreflang === 'Si' ? 'ok' : 'ko'; ?>"><?php echo esc_html($hreflang); ?></td>
<td class="<?php echo $elem['en'] === 'Si' ? 'ok' : 'ko'; ?>"><?php echo esc_html($elem['en']); ?></td>
<td class="<?php echo $elem['it'] === 'Si' ? 'ok' : 'ko'; ?>"><?php echo esc_html($elem['it']); ?></td>
<td class="<?php echo $elem['nl'] === 'Si' ? 'ok' : 'ko'; ?>"><?php echo esc_html($elem['nl']); ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</body>
</html>
<?php
// Nota: mee_lang_redirect_prefissi e mee_lang_redirect_aggiungi restano disponibili
// per eventuali verifiche manuali dei prefissi lingua, senza riscriverle.
?>