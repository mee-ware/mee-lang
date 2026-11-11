```bash
#!/usr/bin/env bash
# Verifica hreflang (rel=alternate) su ogni URL del sito in prova.
# Segnala e scrive i casi in cui mancano lingue attese.

set -u

MEE_LANG_BASE_URL="${MEE_LANG_BASE_URL:-http://127.0.0.1:9461}"
MEE_LANG_REPORT_FILE="${MEE_LANG_REPORT_FILE:-scripts/qa-hreflang.missing.txt}"
MEE_LANG_EXPECTED_LANGUAGES="${MEE_LANG_EXPECTED_LANGUAGES:-}"

mee_lang_to_absolute_url() {
    local path="$1"
    case "$path" in
        http://*|https://*) printf '%s' "$path" ;;
        /*) printf '%s%s' "${MEE_LANG_BASE_URL%/}" "$path" ;;
        *) printf '%s/%s' "${MEE_LANG_BASE_URL%/}" "$path" ;;
    esac
}

mee_lang_fetch_url() {
    curl -sS -L --max-time 20 "$1" 2>/dev/null
}

mee_lang_hreflang_codes() {
    # Estrae i valori hreflang e li riduce al codice lingua principale.
    printf '%s' "$1" \
        | grep -ioE 'hreflang=["'"'"'][^"'"'"']*["'"'"']' \
        | sed -E 's/.*hreflang=["'"'"']([^"'"'"']*)["'"'"'].*/\1/I' \
        | grep -iv '^x-default$' \
        | tr '[:upper:]' '[:lower:]' \
        | sed -E 's/^([a-z]{2}).*/\1/' \
        | sort -u
}

mee_lang_collect_urls() {
    if [ "$#" -gt 0 ]; then
        printf '%s\n' "$@"
        return 0
    fi

    if [ ! -t 0 ]; then
        cat
        return 0
    fi

    local base="${MEE_LANG_BASE_URL%/}"
    local sitemap=""
    local body=""
    local urls=""

    for sitemap in "$base/sitemap.xml" "$base/wp-sitemap.xml" "$base/sitemap_index.xml"; do
        if body="$(mee_lang_fetch_url "$sitemap")"; then
            urls="$(printf '%s' "$body" | grep -oE '<loc>[^<]+' | sed 's/<loc>//')"
            if [ -n "$urls" ]; then
                printf '%s\n' "$urls"
                return 0
            fi
        fi
    done

    printf '%s\n' "$base/"
}

mee_lang_expected_languages() {
    if [ -n "$MEE_LANG_EXPECTED_LANGUAGES" ]; then
        printf '%s' "$MEE_LANG_EXPECTED_LANGUAGES"
        return 0
    fi

    local body=""
    local codes=""
    local base="${MEE_LANG_BASE_URL%/}"

    if body="$(mee_lang_fetch_url "$base/")"; then
        codes="$(mee_lang_hreflang_codes "$body" | tr '\n' ' ')"
    fi

    if [ -n "${codes// /}" ]; then
        printf '%s' "$codes"
    else
        printf '%s' "en it es"
    fi
}

mee_lang_prepare_report() {
    local report_dir
    report_dir="$(dirname "$MEE_LANG_REPORT_FILE")"
    if [ -n "$report_dir" ] && [ "$report_dir" != "." ]; then
        mkdir -p "$report_dir"
    fi
    : > "$MEE_LANG_REPORT_FILE"
}

mee_lang_missing_languages() {
    local found="$1"
    local expected="$2"
    local missing=""
    local lang=""

    for lang in $expected; do
        if ! printf '%s\n' $found | grep -qx "$lang"; then
            missing="$missing $lang"
        fi
    done

    printf '%s' "${missing# }"
}

mee_lang_count_found() {
    local found="$1"
    if [ -z "${found// /}" ]; then
        printf '0'
    else
        printf '%s\n' $found | wc -l | tr -d ' '
    fi
}

mee_lang_run_check() {
    local expected
    local url=""
    local absolute=""
    local body=""
    local found=""
    local found_count=""
    local missing=""
    local missing_case_count=0

    expected="$(mee_lang_expected_languages)"

    while IFS= read -r url; do
        [ -z "$url" ] && continue
        absolute="$(mee_lang_to_absolute_url "$url")"

        if ! body="$(mee_lang_fetch_url "$absolute")"; then
            printf 'ERRORE: impossibile richiedere %s\n' "$absolute" >&2
            printf 'ERRORE %s\n' "$absolute" >> "$MEE_LANG_REPORT_FILE"
            missing_case_count=$((missing_case_count + 1))
            continue
        fi

        found="$(mee_lang_hreflang_codes "$body" | tr '\n' ' ')"
        found_count="$(mee_lang_count_found "$found")"
        missing="$(mee_lang_missing_languages "$found" "$expected")"

        if [ -n "$missing" ] || [ "$found_count" -lt 3 ]; then
            printf 'MANCANTE: %s (trovati: %s; mancanti: %s)\n' \
                "$absolute" "${found:-nessuno}" "${missing:-nessuno}"
            printf 'MANCANTE %s (trovati: %s; mancanti: %s)\n' \
                "$absolute" "${found:-nessuno}" "${missing:-nessuno}" >> "$MEE_LANG_REPORT_FILE"
            missing_case_count=$((missing_case_count + 1))
        else
            printf 'OK: %s (%s)\n' "$absolute" "$found"
        fi
    done < <(mee_lang_collect_urls "$@")

    printf 'Casi mancanti: %s\n' "$missing_case_count"
    printf 'Report scritto in: %s\n' "$MEE_LANG_REPORT_FILE"
}

mee_lang_prepare_report
mee_lang_run_check "$@"
```