```php
<?php
// Stato: moduli procedurali riusano mee_lang_traduci_testo; ricorsione con limite profondita testata su struttura semplice.
// Da provare su sito vero: dati reali di Breakdance, chiavi testo specifiche e permessi editoriali.

if (!defined('MEE_LANG_BD_MAX_DEPTH')) {
    define('MEE_LANG_BD_MAX_DEPTH', 80);
}

function mee_lang_bd_text_keys() {
    return array(
        'text',
        'content',
        'title',
        'heading',
        'subheading',
        'label',
        'placeholder',
        'description',
        'caption',
        'alt',
        'excerpt',
        'button_text',
        'link_text',
        'tooltip',
        'message',
        'rich_text',
        'paragraph',
        'html',
    );
}

function mee_lang_bd_is_text_key($key) {
    if (!is_string($key) && !is_int($key)) {
        return false;
    }

    $key = strtolower(trim((string) $key));

    return in_array($key, mee_lang_bd_text_keys(), true);
}

function mee_lang_bd_is_translatable_string($value) {
    if (!is_string($value)) {
        return false;
    }

    $s = trim($value);

    if ($s === '' || mb_strlen($s, 'UTF-8') < 2) {
        return false;
    }

    if (preg_match('#^https?://#i', $s)) {
        return false;
    }

    if (strpos($s, '{') === 0 || strpos($s, '[') === 0) {
        return false;
    }

    if (!preg_match('/[[:alpha:]]/u', $s)) {
        return false;
    }

    return true;
}

function mee_lang_bd_walk(&$node, $da, $a, $depth = 0) {
    if ($depth > MEE_LANG_BD_MAX_DEPTH) {
        return;
    }

    if (is_array($node)) {
        foreach (array_keys($node) as $key) {
            if (!array_key_exists($key, $node)) {
                continue;
            }

            $value = &$node[$key];

            if (is_string($value) && mee_lang_bd_is_text_key($key) && mee_lang_bd_is_translatable_string($value)) {
                $tradotto = mee_lang_traduci_testo($value, $da, $a);

                if (is_string($tradotto) && trim($tradotto) !== '') {
                    $value = $tradotto;
                }
            } elseif (is_array($value) || is_object($value)) {
                mee_lang_bd_walk($value, $da, $a, $depth + 1);
            }

            unset($value);
        }

        return;
    }

    if (is_object($node)) {
        foreach (get_object_vars($node) as $key => $value) {
            if (is_string($value) && mee_lang_bd_is_text_key($key) && mee_lang_bd_is_translatable_string($value)) {
                $tradotto = mee_lang_traduci_testo($value, $da, $a);

                if (is_string($tradotto) && trim($tradotto) !== '') {
                    $node->{$key} = $tradotto;
                }
            } elseif (is_array($value) || is_object($value)) {
                $child = &$node->{$key};
                mee_lang_bd_walk($child, $da, $a, $depth + 1);
                unset($child);
            }
        }
    }
}

function mee_lang_bd_get_data_array($post_id) {
    $post_id = absint($post_id);

    if ($post_id <= 0) {
        return null;
    }

    $raw = get_post_meta($post_id, '_breakdance_data', true);

    if (!is_string($raw) || $raw === '') {
        return null;
    }

    $data = json_decode($raw, true);

    if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
        return null;
    }

    return $data;
}

function mee_lang_bd_save_data_array($post_id, $data) {
    $post_id = absint($post_id);

    if ($post_id <= 0 || !is_array($data)) {
        return false;
    }

    $encoded = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if (!is_string($encoded)) {
        return false;
    }

    $updated = update_post_meta($post_id, '_breakdance_data', wp_slash($encoded));

    return $updated !== false;
}

function mee_lang_bd_traduci_post($post_id, $da, $a) {
    $post_id = absint($post_id);
    $da = sanitize_text_field((string) $da);
    $a = sanitize_text_field((string) $a);

    if ($post_id <= 0 || $da === '' || $a === '' || $da === $a) {
        return false;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return false;
    }

    $data = mee_lang_bd_get_data_array($post_id);

    if (!is_array($data)) {
        return false;
    }

    mee_lang_bd_walk($data, $da, $a, 0);

    return mee_lang_bd_save_data_array($post_id, $data);
}
```