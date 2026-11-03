```bash
#!/usr/bin/env bash

# Parametri: base del sito e file di uscita CSV.
BASE="${1:-http://127.0.0.1:9460}"
OUT="${2:-prova-indirizzi.csv}"

# Normalizza la base rimuovendo lo slash finale.
BASE="${BASE%/}"

# Configurazione database: usa variabili d'ambiente oppure wp-config.php.
: "${DB_HOST:=localhost}"
: "${DB_PORT:=3306}"
: "${DB_NAME:=}"
: "${DB_USER:=}"
: "${DB_PASS:=}"
: "${TABLE_PREFIX:=}"

CONFIG="${WP_CONFIG:-}"
if [ -z "$CONFIG" ]; then
  for candidato in "./wp-config.php" "../wp-config.php" "../../wp-config.php" "/var/www/html/wp-config.php" "/var/www/wordpress/wp-config.php"; do
    if [ -f "$candidato" ]; then
      CONFIG="$candidato"
      break
    fi
  done
fi

if [ -n "$CONFIG" ] && [ -f "$CONFIG" ]; then
  leggi_define() {
    sed -n "s/.*define[[:space:]]*([[:space:]]*'$1'[[:space:]]*,[[:space:]]*'\([^']*\)'.*/\1/p" "$CONFIG" | head -1
  }
  [ -z "$DB_NAME" ] && DB_NAME="$(leggi_define DB_NAME)"
  [ -z "$DB_USER" ] && DB_USER="$(leggi_define DB_USER)"
  [ -z "$DB_PASS" ] && DB_PASS="$(leggi_define DB_PASSWORD)"
  [ "$DB_HOST" = "localhost" ] && {
    host_tmp="$(leggi_define DB_HOST)"
    [ -n "$host_tmp" ] && DB_HOST="$host_tmp"
  }
  if [ -z "$TABLE_PREFIX" ]; then
    TABLE_PREFIX="$(grep -o "table_prefix[[:space:]]*=[[:space:]]*'[A-Za-z0-9_]*'" "$CONFIG" | head -1 | sed -n "s/.*'\([^']*\)'.*/\1/p")"
  fi
fi

: "${DB_NAME:=wordpress}"
: "${DB_USER:=root}"
: "${TABLE_PREFIX:=wp_}"

if command -v mysql >/dev/null 2>&1; then
  CLIENTE_MYSQL="mysql"
elif command -v mariadb >/dev/null 2>&1; then
  CLIENTE_MYSQL="mariadb"
else
  echo "Client MySQL non trovato." >&2
  exit 1
fi

esegui_query() {
  MYSQL_PWD="$DB_PASS" "$CLIENTE_MYSQL" \
    --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USER" \
    --database="$DB_NAME" --batch --raw --skip-column-names \
    -e "$1" 2>/dev/null
}

ottieni_percorso() {
  local valore="${1:-}"
  valore="${valore//$'\r'/}"
  valore="${valore#"${valore%%[![:space:]]*}"}"
  valore="${valore%"${valore##*[![:space:]]}"}"
  [ -z "$valore" ] && {
    printf '/'
    return
  }
  case "$valore" in
    http://*|https://*)
      local resto="${valore#http://}"
      resto="${resto#https://}"
      local percorso="${resto#*/}"
      if [ "$percorso" = "$resto" ]; then
        printf '/'
      else
        printf '/%s' "$percorso"
      fi
      ;;
    /*) printf '%s' "$valore" ;;
    *) printf '/%s' "$valore" ;;
  esac
}

normalizza_url_test() {
  local percorso
  percorso="$(ottieni_percorso "${1:-}")"
  printf '%s%s' "${BASE%/}" "$percorso"
}

LISTA_TEMP="$(mktemp)"
trap 'rm -f "$LISTA_TEMP" "$LISTA_TEMP".*' EXIT

# Vecchi URL da wp_redirection_items, con destinazione attesa.
while IFS=$'\t' read -r sorgente codice destinazione; do
  [ -z "$sorgente" ] && continue
  url_test="$(normalizza_url_test "$sorgente")"
  percorso_atteso="$(ottieni_percorso "$destinazione")"
  printf '%s\t%s\n' "$url_test" "$percorso_atteso" >> "$LISTA_TEMP"
done < <(esegui_query "SELECT url, action_code, action_data FROM ${TABLE_PREFIX}redirection_items;")

# URL pubblicati delle traduzioni da wp_icl_translations.
while IFS=$'\t' read -r guid; do
  [ -z "$guid" ] && continue
  url_test="$(normalizza_url_test "$guid")"
  printf '%s\t%s\n' "$url_test" "" >> "$LISTA_TEMP"
done < <(esegui_query "SELECT p.guid FROM ${TABLE_PREFIX}posts p JOIN ${TABLE_PREFIX}icl_translations t ON t.element_id = p.ID AND t.element_type LIKE 'post_%' WHERE p.post_status = 'publish';")

# Rimuove duplicati.
sort -u "$LISTA_TEMP" -o "$LISTA_TEMP"

# Scrive l'intestazione CSV.
printf 'url,esito,location\n' > "$OUT"

CONTA_200=0
CONTA_301=0
CONTA_301_OK=0
CONTA_404=0
CONTA_500=0
CONTA_ALTRO=0

while IFS=$'\t' read -r url atteso; do
  [ -z "$url" ] && continue

  INTESTAZIONI="$(mktemp)"
  http_code="$(curl -s -o /dev/null -w '%{http_code}' -D "$INTESTAZIONI" --max-time 15 "$url" 2>/dev/null)"
  [ -z "$http_code" ] && http_code="000"

  location="$(awk '{ k = tolower($1) } k == "location:" { $1 = ""; sub(/^[ \t]+/, ""); print; exit }' "$INTESTAZIONI" | tr -d '\r')"
  rm -f "$INTESTAZIONI"

  url_csv="${url//\"/\"\"}"
  location_csv="${location//\"/\"\"}"
  printf '"%s","%s","%s"\n' "$url_csv" "$http_code" "$location_csv" >> "$OUT"

  case "$http_code" in
    200) CONTA_200=$((CONTA_200 + 1)) ;;
    404) CONTA_404=$((CONTA_404 + 1)) ;;
    500) CONTA_500=$((CONTA_500 + 1)) ;;
    301)
      CONTA_301=$((CONTA_301 + 1))
      if [ -n "$atteso" ] && [ "$atteso" != "/" ]; then
        percorso_location="$(ottieni_percorso "$location")"
        if [ "$percorso_location" = "$atteso" ]; then
          CONTA_301_OK=$((CONTA_301_OK + 1))
        fi
      fi
      ;;
    *) CONTA_ALTRO=$((CONTA_ALTRO + 1)) ;;
  esac
done < "$LISTA_TEMP"

echo "Riassunto: 200=$CONTA_200 301_corretti=$CONTA_301_OK 404=$CONTA_404 500=$CONTA_500 301_totali=$CONTA_301 altri=$CONTA_ALTRO"
```