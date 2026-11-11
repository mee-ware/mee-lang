```php
<?php
/**
 * Script QA: cerca pagine con shortcode non interpretati.
 * Cerca testo letterale che inizia con [tdb_ , [tdn_ oppure [vc_ .
 */

function mee_lang_trova_wp_load(): string
{
    $candidati = array(dirname(__DIR__));
    $corrente = __DIR__;

    for ($i = 0; $i < 8; $i++) {
        $candidati[] = $corrente;
        $corrente = dirname($corrente);
    }

    foreach ($candidati as $radice) {
        if (is_file($radice . '/wp-load.php')) {
            return $radice . '/wp-load.php';
        }
    }

    fwrite(STDERR, 'wp-load.php non trovato.' . PHP_EOL);
    exit(1);
}

function mee_lang_carica_wordpress(): void
{
    static $caricato = false;

    if ($caricato) {
        return;
    }

    require_once mee_lang_trova_wp_load();
    $caricato = true;
}

function mee_lang_recupera_id_pagine(): array
{
    mee_lang_carica_wordpress();

    $query = new WP_Query(array(
        'post_type'      => 'page',
        'post_status'    => 'any',
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'lang'           => 'all',
        'suppress_filters' => false,
    ));

    $ids = array();

    if (!empty($query->posts) && is_array($query->posts)) {
        foreach ($query->posts as $id) {
            $ids[] = (int) $id;
        }
    }

    wp_reset_postdata();

    return array_values(array_unique($ids));
}

function mee_lang_url_pagina(int $id): string
{
    mee_lang_carica_wordpress();

    $url = get_permalink($id);

    return is_string($url) ? $url : '';
}

function mee_lang_recupera_corpo(string $url): string
{
    mee_lang_carica_wordpress();

    if ($url === '') {
        return '';
    }

    $risposta = wp_remote_get($url, array(
        'timeout'     => 20,
        'redirection' => 5,
        'headers'     => array('Cache-Control' => 'no-cache'),
    ));

    if (is_wp_error($risposta)) {
        return '';
    }

    $codice = (int) wp_remote_retrieve_response_code($risposta);

    if ($codice < 200 || $codice >= 300) {
        return '';
    }

    return (string) wp_remote_retrieve_body($risposta);
}

function mee_lang_corpo_ha_shortcode_raw(string $corpo): bool
{
    return preg_match('/\[(tdb_|tdn_|vc_)/i', $corpo) === 1;
}

function mee_lang_scrivi_risultato(array $ids): void
{
    $file = __DIR__ . '/qa-shortcode-ids.txt';
    $contenuto = '';

    if (!empty($ids)) {
        $contenuto = implode("\n", $ids) . "\n";
    }

    file_put_contents($file, $contenuto);
}

function mee_lang_esegui(): void
{
    mee_lang_carica_wordpress();

    $trovati = array();

    foreach (mee_lang_recupera_id_pagine() as $id) {
        $url = mee_lang_url_pagina($id);
        $corpo = mee_lang_recupera_corpo($url);

        if ($corpo !== '' && mee_lang_corpo_ha_shortcode_raw($corpo)) {
            $trovati[] = $id;
        }
    }

    sort($trovati, SORT_NUMERIC);
    mee_lang_scrivi_risultato($trovati);

    foreach ($trovati as $id) {
        echo $id . PHP_EOL;
    }
}

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    mee_lang_esegui();
}
```