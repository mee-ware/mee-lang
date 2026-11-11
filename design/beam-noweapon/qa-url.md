```bash
#!/usr/bin/env bash
set -u

# Configurazione (sovrascrivibile con variabili d'ambiente)
mee_lang_site_url="${MEE_LANG_SITE_URL:-http://127.0.0.1:9461}"
mee_lang_wp_path="${MEE_LANG_WP_PATH:-.}"
mee_lang_table_prefix="${MEE_LANG_TABLE_PREFIX:-wp_}"
mee_lang_csv="${MEE_LANG_CSV:-scripts/qa-url-results.csv}"
mee_lang_summary="${MEE_LANG_SUMMARY:-scripts/qa-url-summary.txt}"
mee_lang_timeout="${MEE_LANG_TIMEOUT:-20}"

mee_lang_tmp_urls="$(mktemp)"
trap 'rm -f "$mee_lang_tmp_urls"' EXIT

mee_lang_die() {
    echo "Errore: $*" >&2
    exit 1
}

mee_lang_wp() {
    wp --path="$mee_lang_wp_path" "$@"
}

mee_lang_query() {
    mee_lang_wp db query "$1" --skip-column-names 2>/dev/null
}

mee_lang_abs_url() {
    local url="$1"
    case "$url" in
        http://*|https://*) printf '%s\n' "$url" ;;
        /*) printf '%s%s\n' "$mee_lang_site_url" "$url" ;;
        *) printf '%s/%s\n' "$mee_lang_site_url" "$url" ;;
    esac
}

mee_lang_csv_field() {
    local value="$1"
    value="${value//\"/\"\"}"
    printf '"%s"' "$value"
}

command -v wp >/dev/null 2>&1 || mee_lang_die "WP-CLI non trovato nel PATH"
command -v curl >/dev/null 2>&1 || mee_lang_die "curl non trovato nel PATH"

# Vecchi URL dal plugin Redirection
mee_lang_old_sql="SELECT url FROM ${mee_lang_table_prefix}redirection_items WHERE status='enabled' ORDER BY id;"
while IFS= read -r mee_lang_line; do
    [ -z "$mee_lang_line" ] && continue
    mee_lang_abs_url "$mee_lang_line" >> "$mee_lang_tmp_urls"
done < <(mee_lang_query "$mee_lang_old_sql" || true)

# Nuovi permalink dei post gestiti da mee_lang
mee_lang_new_sql="${MEE_LANG_NEW_SQL:-SELECT ID FROM ${mee_lang_table_prefix}posts WHERE post_status='publish' AND post_type='post' ORDER BY ID;}"
while IFS= read -r mee_lang_id; do
    [ -z "$mee_lang_id" ] && continue
    mee_lang_permalink="$(mee_lang_wp post get "$mee_lang_id" --field=url 2>/dev/null || true)"
    [ -n "$mee_lang_permalink" ] && printf '%s\n' "$mee_lang_permalink" >> "$mee_lang_tmp_urls"
done < <(mee_lang_query "$mee_lang_new_sql" || true)

# Rimozione duplicati
sort -u "$mee_lang_tmp_urls" -o "$mee_lang_tmp_urls"

# Preparazione CSV
printf 'url,esito,location\n' > "$mee_lang_csv"

mee_lang_total=0
mee_lang_ok=0
mee_lang_redirect=0
mee_lang_client=0
mee_lang_server=0
mee_lang_fail=0

while IFS= read -r mee_lang_url; do
    [ -z "$mee_lang_url" ] && continue
    mee_lang_total=$((mee_lang_total + 1))
    mee_lang_raw="$(curl -sS -o /dev/null -w '%{http_code}|%{redirect_url}' --max-time "$mee_lang_timeout" "$mee_lang_url" 2>/dev/null || printf '000|')"
    mee_lang_code="${mee_lang_raw%%|*}"
    mee_lang_location="${mee_lang_raw#*|}"

    printf '%s,%s,%s\n' \
        "$(mee_lang_csv_field "$mee_lang_url")" \
        "$(mee_lang_csv_field "$mee_lang_code")" \
        "$(mee_lang_csv_field "$mee_lang_location")" >> "$mee_lang_csv"

    case "$mee_lang_code" in
        2*) mee_lang_ok=$((mee_lang_ok + 1)) ;;
        3*) mee_lang_redirect=$((mee_lang_redirect + 1)) ;;
        4*) mee_lang_client=$((mee_lang_client + 1)) ;;
        5*) mee_lang_server=$((mee_lang_server + 1)) ;;
        *) mee_lang_fail=$((mee_lang_fail + 1)) ;;
    esac
done < "$mee_lang_tmp_urls"

{
    echo "Riassunto QA URL"
    echo "Sito: $mee_lang_site_url"
    echo "Totale URL testati: $mee_lang_total"
    echo "2xx OK: $mee_lang_ok"
    echo "3xx redirect: $mee_lang_redirect"
    echo "4xx errore client: $mee_lang_client"
    echo "5xx errore server: $mee_lang_server"
    echo "Altri errori o timeout: $mee_lang_fail"
    echo "CSV: $mee_lang_csv"
} > "$mee_lang_summary"

cat "$mee_lang_summary"
```