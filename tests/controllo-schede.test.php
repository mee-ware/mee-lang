<?php
define( 'ABSPATH', __DIR__ . '/' );

function __($s, $d = null) { return $s; }
function esc_html__($s, $d = null) { return htmlspecialchars($s); }
function esc_html($s) { return htmlspecialchars((string)$s); }
function esc_attr($s) { return htmlspecialchars((string)$s); }
function esc_url($s) { return htmlspecialchars((string)$s); }
function wp_kses_post($s) { return $s; }

function mee_lang_lingue_disponibili() {
    return array('it'=>'Italian','en'=>'English','nl'=>'Dutch');
}

function mee_lang_gruppo($id) {
    if ($id == 10 || $id == 30) {
        return array('en'=>10,'nl'=>30);
    }
    if ($id == 20) {
        return array('en'=>10,'it'=>20);
    }
    return array();
}

function get_post_meta($id, $k, $s = false) {
    $map = array(10=>'en', 20=>'it', 30=>'nl');
    return $map[$id] ?? '';
}

function get_permalink($id) {
    return "https://example.test/p$id/";
}

function get_edit_post_link($id) {
    return "https://example.test/edit$id";
}

function get_post_status($id) {
    return $GLOBALS['__stato'] ?? 'publish';
}

function wp_nonce_field($a, $n, $r, $e) {
    return '<input type="hidden" name="_wpnonce" value="x" />';
}

function mee_lang_controllo_gruppi_dismissed() {
    return $GLOBALS['__nascosti'] ?? array();
}

require_once __DIR__ . '/../includes/controllo-schede.php';

$failures = 0;
function ok($cond, $desc) {
    global $failures;
    if (!$cond) {
        $failures++;
        echo "FAIL: $desc\n";
    } else {
        echo "PASS: $desc\n";
    }
}

// Check A
$h = mee_lang_scheda_calma( array('tipo'=>'lingua_mancante','chiave'=>'abc','applica'=>array('base'=>10,'lingua'=>'it','titolo'=>'About us')), 'https://example.test/post' );
ok(strpos($h, 'About us') !== false, 'A: contains About us');
ok(strpos($h, 'Italian') !== false, 'A: contains Italian');
ok(strpos($h, 'https://example.test/p10/') !== false, 'A: contains p10');
ok(strpos($h, 'https://example.test/p30/') !== false, 'A: contains p30');
ok(strpos($h, 'https://example.test/edit10') !== false, 'A: contains edit10');
ok(strpos($h, 'Visitors today:') !== false, 'A: contains Visitors today');
ok(strpos($h, 'Create Italian draft') !== false, 'A: contains Create Italian draft');
ok(strpos($h, 'Not needed') !== false, 'A: contains Not needed');
ok(strpos($h, 'Undo') !== false, 'A: contains Undo');
ok(strpos($h, 'mee_lang_controllo_gruppi_correggi') !== false, 'A: contains correggi action');
ok(strpos($h, 'value="abc"') !== false, 'A: contains chiave abc');
ok(strpos($h, 'color:#1d2327') !== false, 'A: contains color style');
ok(strpos($h, 'background:#fff') !== false, 'A: contains background style');
ok(substr_count($h, 'button-primary') === 1, 'A: exactly one button-primary');

// Check B
$h = mee_lang_scheda_calma( array('tipo'=>'lingua-traduzione','chiave'=>'def','id_post'=>20), 'https://example.test/post' );
ok(strpos($h, 'two languages show the same text') !== false, 'B: contains two languages show the same text');
ok(strpos($h, 'https://example.test/edit20') !== false, 'B: contains edit20');
ok(strpos($h, 'https://example.test/p10/') !== false, 'B: contains p10');
ok(strpos($h, 'Edit Italian page') !== false, 'B: contains Edit Italian page');
ok(strpos($h, 'This is intentional') !== false, 'B: contains This is intentional');
ok(strpos($h, 'Italian visitors read the untranslated text') !== false, 'B: contains Italian visitors read the untranslated text');
ok(substr_count($h, 'button-primary') === 1, 'B: exactly one button-primary');

// Check C
$GLOBALS['__stato'] = 'draft';
$h = mee_lang_scheda_calma( array('tipo'=>'lingua-traduzione','chiave'=>'def','id_post'=>20), 'https://example.test/post' );
ok(strpos($h, 'this page is not published yet') !== false, 'C: contains draft status message');
unset($GLOBALS['__stato']);

// Check D
$resD = mee_lang_scheda_calma( array('tipo'=>'nascosta_prima'), 'x' );
ok($resD === '', 'D: returns empty string');

// Check E
ok(mee_lang_scheda_bottone_ripristino('x') === '', 'E: empty when no hidden keys');
$GLOBALS['__nascosti'] = array('abc');
$resE = mee_lang_scheda_bottone_ripristino('x');
ok(strpos($resE, 'Show hidden messages again') !== false, 'E: contains Show hidden messages again when hidden keys exist');
unset($GLOBALS['__nascosti']);

if ($failures === 0) {
    echo "OK all\n";
    exit(0);
} else {
    echo "$failures failed\n";
    exit(1);
}
