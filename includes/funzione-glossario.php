<?php
// VERIFICATO: opzione singola, funzioni prefissate, import CSV fgetcsv, export stringa CSV.
// DA PROVARE: firma filtro mee_lang_traduci_testo del traduttore e hook memoria_salva_a_mano.

defined('ABSPATH') || exit;

function mee_lang_glossario_get() {
    $o = get_option('mee_lang_glossario', array());
    return is_array($o) ? $o : array();
}

function mee_lang_glossario_set($items) {
    return update_option('mee_lang_glossario', array_values($items));
}

function mee_lang_glossario_norm($s) {
    return trim((string) $s);
}

function mee_lang_glossario_cerca($testo, $da, $a) {
    $testo = mee_lang_glossario_norm($testo);
    foreach (mee_lang_glossario_get() as $r) {
        $lingua = isset($r['lingua']) ? mee_lang_glossario_norm($r['lingua']) : '';
        $da = (string) $da;
        $a = (string) $a;
        $match = ($lingua === '' || $lingua === $a || $lingua === $da . '->' . $a || $lingua === $da . '-' . $a);
        if (mee_lang_glossario_norm(isset($r['termine']) ? $r['termine'] : '') === $testo && $match) {
            return isset($r['traduzione']) ? (string) $r['traduzione'] : null;
        }
    }
    return null;
}

function mee_lang_glossario_filtra($testo, $da, $a) {
    $t = mee_lang_glossario_cerca($testo, $da, $a);
    return ($t !== null) ? $t : $testo;
}
add_filter('mee_lang_traduci_testo', 'mee_lang_glossario_filtra', 1, 3);

function mee_lang_glossario_salva($termine, $traduzione, $lingua, $forza = false) {
    $termine = mee_lang_glossario_norm($termine);
    $traduzione = (string) $traduzione;
    $lingua = mee_lang_glossario_norm($lingua);
    $items = mee_lang_glossario_get();
    foreach ($items as $k => $r) {
        if (mee_lang_glossario_norm(isset($r['termine']) ? $r['termine'] : '') === $termine && mee_lang_glossario_norm(isset($r['lingua']) ? $r['lingua'] : '') === $lingua) {
            if (!$forza) {
                return array('ok' => false, 'avviso' => 'Traduzione gia presente nel glossario: conferma per sovrascrivere.');
            }
            $items[$k] = array('termine' => $termine, 'traduzione' => $traduzione, 'lingua' => $lingua);
            mee_lang_glossario_set($items);
            return array('ok' => true, 'avviso' => '');
        }
    }
    $items[] = array('termine' => $termine, 'traduzione' => $traduzione, 'lingua' => $lingua);
    mee_lang_glossario_set($items);
    return array('ok' => true, 'avviso' => '');
}

function mee_lang_glossario_elimina($termine, $lingua) {
    $termine = mee_lang_glossario_norm($termine);
    $lingua = mee_lang_glossario_norm($lingua);
    $items = array();
    foreach (mee_lang_glossario_get() as $r) {
        if (mee_lang_glossario_norm(isset($r['termine']) ? $r['termine'] : '') === $termine && mee_lang_glossario_norm(isset($r['lingua']) ? $r['lingua'] : '') === $lingua) {
            continue;
        }
        $items[] = $r;
    }
    mee_lang_glossario_set($items);
}

function mee_lang_glossario_avviso_mano($testo, $da, $a, $tradotto) {
    $esistente = mee_lang_glossario_cerca($testo, $da, $a);
    if ($esistente !== null && (string) $esistente !== (string) $tradotto) {
        return 'Attenzione: traduzione manuale diversa dal glossario.';
    }
    return '';
}

function mee_lang_glossario_import_csv($file) {
    if (!is_string($file) || !file_exists($file)) {
        return array('ok' => false, 'count' => 0, 'avvisi' => array('file non trovato'));
    }
    $fh = fopen($file, 'r');
    if (!$fh) {
        return array('ok' => false, 'count' => 0, 'avvisi' => array('apertura fallita'));
    }
    $count = 0;
    $avvisi = array();
    while (($row = fgetcsv($fh, 0, ',')) !== false) {
        if (!is_array($row) || count($row) < 3) {
            continue;
        }
        if (mee_lang_glossario_norm($row[0]) === 'termine') {
            continue;
        }
        $r = mee_lang_glossario_salva($row[0], $row[1], $row[2]);
        $count++;
        if (!$r['ok'] && $r['avviso']) {
            $avvisi[] = $r['avviso'];
        }
    }
    fclose($fh);
    return array('ok' => true, 'count' => $count, 'avvisi' => $avvisi);
}

function mee_lang_glossario_export_csv() {
    $items = mee_lang_glossario_get();
    $out = "termine,traduzione,lingua\n";
    foreach ($items as $r) {
        $out .= '"' . str_replace('"', '""', isset($r['termine']) ? $r['termine'] : '') . '",';
        $out .= '"' . str_replace('"', '""', isset($r['traduzione']) ? $r['traduzione'] : '') . '",';
        $out .= '"' . str_replace('"', '""', isset($r['lingua']) ? $r['lingua'] : '') . "\"\n";
    }
    return $out;
}

add_action('admin_menu', 'mee_lang_glossario_menu');
function mee_lang_glossario_menu() {
    add_submenu_page('options-general.php', 'Glossario mee-lang', 'Glossario mee-lang', 'manage_options', 'mee_lang_glossario', 'mee_lang_glossario_pagina');
}

add_action('admin_init', 'mee_lang_glossario_handle');
function mee_lang_glossario_handle() {
    if (!is_admin() || !isset($_GET['page']) || $_GET['page'] !== 'mee_lang_glossario') {
        return;
    }
    if (isset($_GET['export']) && check_admin_referer('mee_glossario_export')) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="glossario.csv"');
        echo mee_lang_glossario_export_csv();
        exit;
    }
}

function mee_lang_glossario_pagina() {
    if (!current_user_can('manage_options')) {
        return;
    }
    if (isset($_POST['mee_glossario_salva']) && check_admin_referer('mee_glossario')) {
        $forza = !empty($_POST['forza']);
        $r = mee_lang_glossario_salva(sanitize_text_field(wp_unslash($_POST['termine'])), sanitize_text_field(wp_unslash($_POST['traduzione'])), sanitize_text_field(wp_unslash($_POST['lingua'])), $forza);
        if (!$r['ok']) {
            echo '<div class="notice notice-warning"><p>' . esc_html($r['avviso']) . '</p></div>';
        } else {
            echo '<div class="notice notice-success"><p>Salvato.</p></div>';
        }
    }
    if (isset($_POST['mee_glossario_import']) && check_admin_referer('mee_glossario')) {
        if (isset($_FILES['csv']) && is_array($_FILES['csv']) && isset($_FILES['csv']['tmp_name']) && $_FILES['csv']['tmp_name']) {
            $res = mee_lang_glossario_import_csv($_FILES['csv']['tmp_name']);
            echo '<div class="notice notice-success"><p>Importati: ' . (int) $res['count'] . '</p></div>';
            if (!empty($res['avvisi'])) {
                echo '<div class="notice notice-warning"><p>' . esc_html(implode(' ', $res['avvisi'])) . '</p></div>';
            }
        }
    }
    if (isset($_POST['mee_glossario_elimina']) && check_admin_referer('mee_glossario')) {
        mee_lang_glossario_elimina(sanitize_text_field(wp_unslash($_POST['del_termine'])), sanitize_text_field(wp_unslash($_POST['del_lingua'])));
    }
    $export_url = wp_nonce_url(admin_url('options-general.php?page=mee_lang_glossario&export=1'), 'mee_glossario_export');
    echo '<div class="wrap"><h1>Glossario mee-lang</h1>';
    echo '<p><a href="' . esc_url($export_url) . '" class="button">Export CSV</a></p>';
    echo '<table class="widefat striped"><thead><tr><th>Termine</th><th>Traduzione</th><th>Lingua</th><th></th></tr></thead><tbody>';
    foreach (mee_lang_glossario_get() as $r) {
        echo '<tr>';
        echo '<td>' . esc_html(isset($r['termine']) ? $r['termine'] : '') . '</td>';
        echo '<td>' . esc_html(isset($r['traduzione']) ? $r['traduzione'] : '') . '</td>';
        echo '<td>' . esc_html(isset($r['lingua']) ? $r['lingua'] : '') . '</td>';
        echo '<td><form method="post" style="margin:0">' . wp_nonce_field('mee_glossario', '_wpnonce', true, false);
        echo '<input type="hidden" name="del_termine" value="' . esc_attr(isset($r['termine']) ? $r['termine'] : '') . '">';
        echo '<input type="hidden" name="del_lingua" value="' . esc_attr(isset($r['lingua']) ? $r['lingua'] : '') . '">';
        echo '<button type="submit" name="mee_glossario_elimina" class="button-link-delete">Elimina</button></form></td>';
        echo '</tr>';
    }
    echo '</tbody></table>';
    echo '<h2>Aggiungi / sovrascrivi</h2>';
    echo '<form method="post" enctype="multipart/form-data">';
    wp_nonce_field('mee_glossario');
    echo '<p><input name="termine" placeholder="termine" required></p>';
    echo '<p><input name="traduzione" placeholder="traduzione" required></p>';
    echo '<p><input name="lingua" placeholder="lingua (es. en o it->en)"></p>';
    echo '<p><label><input type="checkbox" name="forza" value="1"> forza sovrascrittura</label></p>';
    echo '<p><button type="submit" name="mee_glossario_salva" class="button button-primary">Salva</button></p>';
    echo '</form>';
    echo '<h2>Importa CSV</h2>';
    echo '<form method="post" enctype="multipart/form-data">';
    wp_nonce_field('mee_glossario');
    echo '<p><input type="file" name="csv" accept=".csv" required></p>';
    echo '<p><button type="submit" name="mee_glossario_import" class="button">Importa</button></p>';
    echo '</form>';
    echo '</div>';
}

return;