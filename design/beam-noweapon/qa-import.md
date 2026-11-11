```php
<?php
/**
 * QA import: confronta i gruppi WPML con i gruppi mee-lang.
 */

global $wpdb;

$wpml_table = $wpdb->prefix . 'icl_translations';
$wpml_ids   = $wpdb->get_col(
    "SELECT DISTINCT trid FROM {$wpml_table} WHERE trid IS NOT NULL AND trid > 0"
);
$wpml_ids = array_values(array_unique(array_map('strval', (array) $wpml_ids)));

function mee_lang_normalizza_ids($values) {
    $ids = array();
    foreach ((array) $values as $value) {
        if (is_array($value) || is_object($value)) {
            continue;
        }
        $value = trim((string) $value);
        if ($value !== '') {
            $ids[] = $value;
        }
    }
    return array_values(array_unique($ids));
}

function mee_lang_appiattisci_scalari($value) {
    $out = array();
    if (is_scalar($value)) {
        $out[] = $value;
    } elseif (is_array($value)) {
        foreach ($value as $item) {
            $out = array_merge($out, mee_lang_appiattisci_scalari($item));
        }
    } elseif (is_object($value)) {
        foreach (get_object_vars($value) as $item) {
            $out = array_merge($out, mee_lang_appiattisci_scalari($item));
        }
    }
    return $out;
}

function mee_lang_punteggio_nome($table, $column) {
    $name  = strtolower($table . ' ' . $column);
    $score = 0;
    if (strpos($name, 'trid') !== false) {
        $score += 100;
    }
    if (strpos($name, 'group') !== false) {
        $score += 60;
    }
    if (strpos($name, 'translation') !== false) {
        $score += 20;
    }
    if (strpos($name, 'id') !== false) {
        $score += 5;
    }
    return $score;
}

$wpml_lookup = array_flip($wpml_ids);
$best_table  = null;
$mee_tables  = $wpdb->get_col("SHOW TABLES LIKE '%mee%'");

foreach ((array) $mee_tables as $table) {
    $columns = $wpdb->get_col("SHOW COLUMNS FROM `{$table}`", 0);
    if (!is_array($columns)) {
        continue;
    }
    foreach ($columns as $column) {
        $values = $wpdb->get_col("SELECT DISTINCT `{$column}` FROM `{$table}` LIMIT 5000");
        if (!is_array($values)) {
            continue;
        }
        $ids        = mee_lang_normalizza_ids($values);
        $score      = 0;
        foreach ($ids as $id) {
            if (isset($wpml_lookup[$id])) {
                $score++;
            }
        }
        $name_score = mee_lang_punteggio_nome($table, $column);

        $candidate = array(
            'ids'        => $ids,
            'score'      => $score,
            'name_score' => $name_score,
        );

        if ($best_table === null) {
            $best_table = $candidate;
            continue;
        }
        if ($score > $best_table['score']) {
            $best_table = $candidate;
        } elseif ($score === $best_table['score']) {
            if ($name_score > $best_table['name_score']) {
                $best_table = $candidate;
            } elseif ($name_score === $best_table['name_score'] && count($ids) > count($best_table['ids'])) {
                $best_table = $candidate;
            }
        }
    }
}

$best_option = null;
$option_rows = $wpdb->get_results(
    "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE '%mee%'",
    ARRAY_A
);
foreach ((array) $option_rows as $row) {
    $value = maybe_unserialize($row['option_value']);
    $ids   = mee_lang_normalizza_ids(mee_lang_appiattisci_scalari($value));
    $score = 0;
    foreach ($ids as $id) {
        if (isset($wpml_lookup[$id])) {
            $score++;
        }
    }
    $candidate = array(
        'ids'        => $ids,
        'score'      => $score,
        'name_score' => mee_lang_punteggio_nome($row['option_name'], 'id'),
    );
    if (
        $best_option === null ||
        $score > $best_option['score'] ||
        ($score === $best_option['score'] && $candidate['name_score'] > $best_option['name_score'])
    ) {
        $best_option = $candidate;
    }
}

$mee_ids = array();
if ($best_table !== null && ($best_option === null || $best_table['score'] >= $best_option['score'])) {
    $mee_ids = $best_table['ids'];
} elseif ($best_option !== null) {
    $mee_ids = $best_option['ids'];
}

$mee_lookup = array_flip($mee_ids);
$missing    = array();
foreach ($wpml_ids as $id) {
    if (!isset($mee_lookup[$id])) {
        $missing[] = $id;
    }
}
$adopted_count = count($wpml_ids) - count($missing);

echo "Gruppi adottati: {$adopted_count}\n";
echo "Gruppi mancanti: " . count($missing) . "\n";
echo "ID mancanti: " . implode(', ', $missing) . "\n";
```