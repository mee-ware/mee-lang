#!/usr/bin/env bash
# WordPress VERO con mee-lang dentro, per vederlo e cliccarlo a mano.
#
#   bash tests/playground.sh              porta 9402, apre il browser
#   PORTA=9410 bash tests/playground.sh   un'altra porta
#   LOG=/tmp/mee-lang.log bash tests/playground.sh   per leggere il registro
#
# Perche' esiste: le prove in PHP puro non vedono un tema, un indirizzo vero o
# una pagina che si apre. Qui il WordPress lo avvia @wp-playground/cli (niente
# Docker, niente MySQL, niente WordPress da installare) e dentro ci mette il
# plugin di questa cartella, gia' acceso.
#
# Il sito che si apre e' una dimostrazione pronta: la lingua del sito e'
# l'ITALIANO, con l'inglese e il tedesco come lingue tradotte. Una pagina e un
# articolo tradotti e, se WooCommerce si installa, un prodotto tradotto con una
# frase di WooCommerce messa a mano in memoria. Si vede subito: pagina
# tradotta, hreflang, pannello mee-lang.
set -uo pipefail

QUI="$(cd "$(dirname "$0")" && pwd)"
PLUGIN="$(cd "$QUI/.." && pwd)"
PORTA="${PORTA:-9402}"
CLI="$(ls ~/.npm/_npx/*/node_modules/.bin/wp-playground-cli 2>/dev/null | head -1)"
[ -x "$CLI" ] || { echo "NON PROVATO: manca wp-playground-cli"; exit 2; }

# [8/10/2026] DOVE VIVE IL WORDPRESS. wp-playground-cli mette i file del sito
# in ~/.wordpress-playground/sites/<sha256>, senza opzione per cambiare posto.
# Su questa macchina la sessione di lavoro puo' scrivere SOLO dentro il
# progetto: con HOME di casa il CLI moriva con "EPERM" al primo --reset. Allora
# HOME e TMPDIR si spostano dentro tests/ (cartella _tmp*, gia' in .gitignore):
# stesso WordPress vero, ma in una cartella nostra. Chi ha HOME libera puo'
# scrivere  HOME=/Users/tuo bash tests/playground.sh  per tenere il sito fuori.
export HOME="${HOME_PLAYGROUND:-$QUI/_tmp-playground-home}"
export TMPDIR="${TMPDIR_PLAYGROUND:-$QUI/_tmp-playground-tmp}"
mkdir -p "$HOME" "$TMPDIR"

LAVORO="$(mktemp -d)"; BP="$LAVORO/bp.json"; LOG="${LOG:-$LAVORO/registro}"
PORTA="$PORTA" WOO="${WOO:-1}" python3 - "$BP" <<'PY'
import json, os, sys

porta = os.environ['PORTA']
base  = 'http://127.0.0.1:' + porta

# 1. WooCommerce dal catalogo ufficiale: e' il pezzo che WPML fa pagare a parte.
#    Con WOO=0 si salta (giro piu' veloce, per guardare solo mee-lang).
steps = []
if os.environ.get('WOO', '1') == '1':
    steps.append({"step": "installPlugin",
                  "pluginData": {"resource": "wordpress.org/plugins", "slug": "woocommerce"}})

# 1b. Yoast SEO: serve a vedere og/twitter per lingua (mee-lang/includes/seo.php).
if os.environ.get('YOAST', '1') == '1':
    steps.append({"step": "installPlugin",
                  "pluginData": {"resource": "wordpress.org/plugins", "slug": "wordpress-seo"}})

# 2. Il sito: indirizzi leggibili, nome, porta giusta.
steps.append({"step": "setSiteOptions", "options": {
    "permalink_structure": "/%postname%/",
    "blogname": "mee-lang - dimostrazione",
    "home": base, "siteurl": base}})

# 3. La lingua del SITO: l'ITALIANO. E' l'originale, non una copia: en e de
#    sono le lingue TRADOTTE. update_option('WPLANG') da solo non basta se
#    WordPress ha gia' calcolato il locale in questo giro (get_locale() tiene
#    la risposta in una variabile globale): si butta via quella memoria, si
#    scarica il pacchetto lingua se si riesce, e si controlla con get_locale().
#    La riga "LOCALE it_IT" nel registro e' la prova che ha funzionato.
lingua = """<?php
require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/translation-install.php';

$lingue = wp_get_available_translations();
if ( isset( $lingue['it_IT'] ) ) {
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/misc.php';
    wp_download_language_pack( 'it_IT' );
}
update_option( 'WPLANG', 'it_IT' );

/* La memoria del locale: se resta quella di prima get_locale() continua a
   rispondere en_US anche dopo il cambio di opzione. */
unset( $GLOBALS['locale'] );

$adesso = get_locale();
echo 'LOCALE ' . $adesso . "\\n";
if ( 'it_IT' !== $adesso ) {
    echo 'LOCALE NON CAMBIATO: get_locale() risponde ' . $adesso . "\\n";
}
"""
steps.append({"step": "runPHP", "code": lingua})

# 4. Le lingue tradotte e le pagine. La base e' l'italiano (meta mee_lang =
#    'it'); en e de sono le copie fatte con mee_lang_crea_traduzione().
core = """<?php
require_once '/wordpress/wp-load.php';
if ( ! function_exists( 'mee_lang_crea_traduzione' ) ) {
    require_once '/wordpress/wp-admin/includes/plugin.php';
    activate_plugin( 'mee-lang/mee-lang.php' );
    require_once WP_PLUGIN_DIR . '/mee-lang/mee-lang.php';
}
update_option( 'mee_lang_lingue', array( 'en', 'de' ) );

$chi = wp_insert_post( array(
    'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Chi siamo',
    'post_name' => 'chi-siamo',
    'post_content' => '<p>Siamo una trattoria di prova. Cucina italiana e vini del territorio.</p>' ) );
update_post_meta( $chi, 'mee_lang', 'it' );
$chi_en = mee_lang_crea_traduzione( $chi, 'en' );
$chi_de = mee_lang_crea_traduzione( $chi, 'de' );

/* [9/10/2026] LA HOME E' UNA PAGINA VERA, tradotta come le altre.
   Perche': con la home a elenco del blog (impostazione di serie di
   WordPress) il menu' del sito non aveva NESSUN indirizzo tradotto da
   mostrare e il selettore delle lingue non usciva proprio - ed era la prima
   pagina che il titolare apriva. La home di un sito multilingue e' una
   pagina come le altre: si traduce e si collega. */
$home = wp_insert_post( array(
    'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Benvenuti',
    'post_name' => 'benvenuti',
    'post_content' => '<p>La trattoria di prova: cucina italiana e vini del territorio.</p>' ) );
update_post_meta( $home, 'mee_lang', 'it' );
$home_en = mee_lang_crea_traduzione( $home, 'en' );
$home_de = mee_lang_crea_traduzione( $home, 'de' );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home );

/* La pagina dell'elenco del blog: serve a WordPress per l'archivio degli
   articoli (prima era la home). */
$blog = wp_insert_post( array(
    'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Blog',
    'post_name' => 'blog',
    'post_content' => '' ) );
update_post_meta( $blog, 'mee_lang', 'it' );
$blog_en = mee_lang_crea_traduzione( $blog, 'en' );
update_option( 'page_for_posts', $blog );

/* [9/10/2026] L'INTERRUTTORE DEL SELETTORE ACCESO, scritto qui e non acceso a
   mano nel pannello: la dimostrazione si riavvia da zero (--reset) e ogni
   volta l'opzione tornava spenta, cosi' il selettore non c'era e sembrava
   rotto. Nella dimostrazione deve esserci: e' quello che si va a guardare. */
update_option( 'mee_lang_selettore_nel_menu', 1 );

$art = wp_insert_post( array(
    'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Il nostro orto',
    'post_name' => 'il-nostro-orto',
    'post_content' => '<p>Ogni mattina raccogliamo le verdure dell orto.</p>' ) );
update_post_meta( $art, 'mee_lang', 'it' );
$art_en = mee_lang_crea_traduzione( $art, 'en' );

/* [30/10/2026] Le copie nascono in BOZZA (regola del titolare): la dimostrazione
   le pubblica a mano, come farebbe chi scrive, per poter aprire /de/... da visitatore. */
foreach ( array( $chi_en, $chi_de, $home_en, $home_de, $blog_en, $art_en ) as $copia ) {
    wp_update_post( array( 'ID' => $copia, 'post_status' => 'publish' ) );
}
flush_rewrite_rules( true );
echo 'CORE ' . wp_json_encode( array(
    'pagina' => $chi, 'pagina_en' => $chi_en, 'pagina_de' => $chi_de,
    'articolo' => $art, 'articolo_en' => $art_en,
    'url_en' => get_permalink( $chi_en ),
    'url_de' => get_permalink( $chi_de ),
    'lingua_sito' => mee_lang_lingua_del_sito(),
    'lingue' => mee_lang_lingue_attive(),
    'tabella' => mee_lang_memoria_tabella(),
) ) . "\\n";
"""
steps.append({"step": "runPHP", "code": core})
# 5. Il negozio: prodotto e categoria tradotti, una frase di WooCommerce messa
#    in memoria a mano (la stessa che il filtro gettext deve restituire sulla
#    pagina tedesca). Il prodotto e' in ITALIANO, che ora e' la lingua base del
#    sito; la copia e' quella tedesca. Se WooCommerce non si installa, il resto
#    vive lo stesso.
woo = """<?php
require_once '/wordpress/wp-load.php';
if ( class_exists( 'WooCommerce' ) && function_exists( 'mee_lang_woo_crea_traduzione' ) ) {
    update_option( 'mee_lang_woocommerce', 1 ); /* l'interruttore del negozio, spento di serie */
    $prod = wp_insert_post( array(
        'post_type' => 'product', 'post_status' => 'publish', 'post_title' => 'Barolo Riserva',
        'post_name' => 'barolo-riserva',
        'post_content' => 'Vino rosso delle Langhe, annata di prova.' ) );
    update_post_meta( $prod, 'mee_lang', 'it' );
    update_post_meta( $prod, '_regular_price', '29.90' );
    update_post_meta( $prod, '_price', '29.90' );
    update_post_meta( $prod, '_stock', '12' );
    update_post_meta( $prod, '_stock_status', 'instock' );
    update_post_meta( $prod, '_manage_stock', 'yes' );

    $cat = wp_insert_term( 'Vini rossi', 'product_cat' );
    if ( ! is_wp_error( $cat ) ) {
        wp_set_object_terms( $prod, array( (int) $cat['term_id'] ), 'product_cat' );
    }

    $prod_de = mee_lang_woo_crea_traduzione( $prod, 'de' );

    mee_lang_memoria_salva_a_mano( 'Aggiungi al carrello', 'it', 'de', 'In den Warenkorb' );
    mee_lang_memoria_salva_a_mano( 'Related products', 'en', 'de', 'Aehnliche Produkte' );

    $shop    = (int) get_option( 'woocommerce_shop_page_id' );
    $shop_de = 0;
    if ( $shop > 0 ) {
        update_post_meta( $shop, 'mee_lang', 'it' );
        $shop_de = mee_lang_crea_traduzione( $shop, 'de' );
    }
    foreach ( array( $prod_de, $shop_de ) as $copia ) {
        if ( $copia > 0 ) {
            wp_update_post( array( 'ID' => $copia, 'post_status' => 'publish' ) );
        }
    }
    flush_rewrite_rules( true );
    echo 'WOO ' . wp_json_encode( array(
        'prodotto' => $prod, 'prodotto_de' => $prod_de,
        'shop' => $shop, 'shop_de' => $shop_de,
        'sku_copia' => mee_lang_woo_sku( $prod_de ),
    ) ) . "\\n";
} else {
    echo "WOO assente: WooCommerce non si e' installato\\n";
}
"""
if os.environ.get('WOO', '1') == '1':
    steps.append({"step": "runPHP", "code": woo})

# EXTRA_PHP=/percorso/file.php: un passo in piu' a fine blueprint (per le prove su temi a blocchi, 16/11/2026).
if os.environ.get('EXTRA_PHP'):
    steps.append({"step": "runPHP", "code": open(os.environ['EXTRA_PHP']).read()})

json.dump({"landingPage": "/chi-siamo/", "login": True, "steps": steps}, open(sys.argv[1], 'w'))
PY

echo "Avvio il WordPress vero (porta $PORTA). La prima volta scarica WordPress e WooCommerce: puo' metterci un minuto."
# DEBUG=1: errori PHP scritti in wp-content/debug.log (dentro il sito, che sta
# nel workspace) e stampati nella pagina. Serve quando una pagina esce bianca.
ARGOMENTI=(--path="$PLUGIN" --port="$PORTA" --blueprint "$BP" --reset)
if [ "${DEBUG:-0}" = "1" ]; then
	ARGOMENTI+=(--define-bool WP_DEBUG true --define-bool WP_DEBUG_LOG true --define-bool WP_DEBUG_DISPLAY true)
fi
# [9/10/2026] IL REGISTRO SI AZZERA PRIMA DI PARTIRE. Con un registro vecchio
# la ricerca di "Ready!" trovava la riga della volta prima e lo script diceva
# "PRONTO" mentre il WordPress non era nemmeno partito (successo davvero: un
# verde falso). Vuoto = la riga puo' arrivare solo da QUESTO avvio.
: > "$LOG"
"$CLI" start "${ARGOMENTI[@]}" >"$LOG" 2>&1 &
PID=$!
echo "processo: $PID   registro: $LOG"

pronto=""
for i in $(seq 1 90); do
	if ! kill -0 "$PID" 2>/dev/null; then
		echo "NON PROVATO: il processo di WordPress e' morto"
		tail -20 "$LOG"
		exit 1
	fi
	# Non basta la riga "Ready!" nel registro: si chiede davvero alla porta.
	if grep -q "Ready!" "$LOG" 2>/dev/null && curl -s -o /dev/null --max-time 5 "http://127.0.0.1:$PORTA/"; then
		pronto=1
		break
	fi
	sleep 2
done
if [ -z "$pronto" ]; then
	echo "NON PROVATO: WordPress non e' partito"
	tail -20 "$LOG"
	kill "$PID" 2>/dev/null
	exit 1
fi

echo "PRONTO: http://127.0.0.1:$PORTA/"
grep -E "^LOCALE |^CORE |^WOO " "$LOG" 2>/dev/null | head -4

# Le pagine che contano, per chi vuole aprirle a mano.
cat <<ISTRUZIONI

  Sito              http://127.0.0.1:$PORTA/
  Pagina (base, it) http://127.0.0.1:$PORTA/chi-siamo/
  Pagina inglese    http://127.0.0.1:$PORTA/chi-siamo-en/
  Pagina tedesca    http://127.0.0.1:$PORTA/chi-siamo-de/
  Pannello          http://127.0.0.1:$PORTA/wp-admin/admin.php?page=mee-lang
  Negozio (it)      http://127.0.0.1:$PORTA/shop/
  Negozio tedesco   http://127.0.0.1:$PORTA/shop-de/
  Utente            admin / password

  Il server resta acceso. Per fermarlo: kill $PID
ISTRUZIONI

wait "$PID"
