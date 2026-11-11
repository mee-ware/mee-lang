```bash
#!/usr/bin/env bash
# scripts/qa-report.sh
# Genera un report Markdown con i controlli QA del sito WordPress multilingue.

set -u

BASE_URL="${MEE_LANG_BASE_URL:-http://127.0.0.1:9461}"
WP_PATH="${MEE_LANG_WP_PATH:-.}"
REPORT="${MEE_LANG_REPORT:-./qa-report.md}"

TMP_DIR="$(mktemp -d)"
trap 'rm -rf "$TMP_DIR"' EXIT

mee_lang_wp() {
    wp --path="$WP_PATH" "$@" 2>/dev/null
}

mee_lang_conta_tipo() {
    local tipo="$1"
    local conteggio
    conteggio="$(mee_lang_wp post list --post_type="$tipo" --post_status=publish --format=count)"
    echo "${conteggio:-0}"
}

mee_lang_elenco_permalink() {
    local ids id permalink
    ids="$(mee_lang_wp post list --post_type=post,page --post_status=publish --format=ids)"
    for id in $ids; do
        permalink="$(mee_lang_wp eval "echo get_permalink($id);")"
        [ -n "$permalink" ] && echo "$permalink"
    done
}

mee_lang_prefisso_tabelle() {
    local prefisso
    prefisso="$(mee_lang_wp config get table_prefix)"
    echo "${prefisso:-wp_}"
}

mee_lang_controlla_url_rotti() {
    local url codice
    : > "$TMP_DIR/url_rotti.txt"
    while IFS= read -r url; do
        [ -z "$url" ] && continue
        codice="$(curl -s -o /dev/null -L -w '%{http_code}' "$url")"
        if [ "$codice" != "200" ]; then
            echo "$url (HTTP $codice)" >> "$TMP_DIR/url_rotti.txt"
        fi
    done < <(mee_lang_elenco_permalink)
}

mee_lang_controlla_hreflang() {
    local url
    : > "$TMP_DIR/hreflang_mancanti.txt"
    while IFS= read -r url; do
        [ -z "$url" ] && continue
        if ! curl -sL "$url" | grep -qi 'hreflang'; then
            echo "$url" >> "$TMP_DIR/hreflang_mancanti.txt"
        fi
    done < <(mee_lang_elenco_permalink)
}

mee_lang_cerca_shortcode_grezzi() {
    mee_lang_wp db query "SELECT ID, post_title FROM wp_posts WHERE post_status='publish' AND post_type IN ('post','page') AND post_content REGEXP '\\[[a-zA-Z][a-zA-Z0-9_-]*[^]]*\\]'" --skip-column-names > "$TMP_DIR/shortcode_grezzi.txt" 2>/dev/null || true
}

mee_lang_cerca_media_senza_lingua() {
    local prefisso
    prefisso="$(mee_lang_prefisso_tabelle)"
    mee_lang_wp db query "SELECT p.ID, p.post_title FROM ${prefisso}posts p LEFT JOIN ${prefisso}icl_translations t ON t.element_id=p.ID AND t.element_type='post_attachment' WHERE p.post_type='attachment' AND (t.language_code IS NULL OR t.language_code='')" --skip-column-names > "$TMP_DIR/media_senza_lingua.txt" 2>/dev/null || true
}

mee_lang_righe_file() {
    local file="$1"
    if [ -s "$file" ]; then
        sed 's/^/- /' "$file"
    else
        echo "- nessuno"
    fi
}

mee_lang_stato_lista() {
    local file="$1"
    if [ -s "$file" ]; then
        echo "ATTENZIONE"
    else
        echo "OK"
    fi
}

mee_lang_main() {
    local pagine articoli allegati media_mancanti
    pagine="$(mee_lang_conta_tipo page)"
    articoli="$(mee_lang_conta_tipo post)"
    allegati="$(mee_lang_conta_tipo attachment)"

    mee_lang_controlla_url_rotti
    mee_lang_controlla_hreflang
    mee_lang_cerca_shortcode_grezzi
    mee_lang_cerca_media_senza_lingua

    media_mancanti="$(wc -l < "$TMP_DIR/media_senza_lingua.txt" | tr -d ' ')"

    {
        echo "# Report QA"
        echo
        echo "- Sito: $BASE_URL"
        echo "- Data: $(date '+%Y-%m-%d %H:%M:%S')"
        echo
        echo "## Tabella finale"
        echo
        echo "| Controllo | Esito | Dettagli |"
        echo "|---|---|---|"
        echo "| Conteggi | OK | Pagine: $pagine, Articoli: $articoli, Allegati: $allegati |"
        echo "| URL rotti | $(mee_lang_stato_lista "$TMP_DIR/url_rotti.txt") | $(grep -c . "$TMP_DIR/url_rotti.txt" 2>/dev/null || echo 0) trovati |"
        echo "| Hreflang mancanti | $(mee_lang_stato_lista "$TMP_DIR/hreflang_mancanti.txt") | $(grep -c . "$TMP_DIR/hreflang_mancanti.txt" 2>/dev/null || echo 0) trovati |"
        echo "| Shortcode grezzi | $(mee_lang_stato_lista "$TMP_DIR/shortcode_grezzi.txt") | $(grep -c . "$TMP_DIR/shortcode_grezzi.txt" 2>/dev/null || echo 0) trovati |"
        echo "| Media senza lingua | $(mee_lang_stato_lista "$TMP_DIR/media_senza_lingua.txt") | $media_mancanti trovati |"
        echo
        echo "## URL rotti"
        mee_lang_righe_file "$TMP_DIR/url_rotti.txt"
        echo
        echo "## Hreflang mancanti"
        mee_lang_righe_file "$TMP_DIR/hreflang_mancanti.txt"
        echo
        echo "## Shortcode grezzi"
        mee_lang_righe_file "$TMP_DIR/shortcode_grezzi.txt"
        echo
        echo "## Media senza lingua"
        mee_lang_righe_file "$TMP_DIR/media_senza_lingua.txt"
    } > "$REPORT"

    echo "Report scritto in $REPORT"
}

mee_lang_main
```