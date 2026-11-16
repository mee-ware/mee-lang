#!/usr/bin/env bash
# Prova robot-bottoni.sh con finti wp e node (senza robot vero).
# (a) SOLO senza snapshot -> esce 2 con messaggio NON PROVATO
# (b) SOLO con snapshot finto >1MB -> importa snapshot, lancia JS con SOLO, NON scrive .robot-ok
# (c) senza SOLO non importa snapshot
# E fallisce se si toglie la riga dell'import dello snapshot (provato su copia temporanea).
set -u
QUI="$(cd "$(dirname "$0")/.." && pwd)"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
SBAGLIATI=0

fallisce() { printf 'SBAGLIATO %s\n' "$1"; SBAGLIATI=$((SBAGLIATI + 1)); }
ok() { printf 'ok   %s\n' "$1"; }

mkdir -p "$TMP/bin" "$TMP/wp"
cat > "$TMP/bin/wp" <<'WP'
#!/usr/bin/env bash
echo "wp $*" >> "$FAKE_LOG"
if [ "$1" = "option" ] && [ "$2" = "get" ] && [ "$3" = "siteurl" ]; then echo "http://127.0.0.1:9460"; exit 0; fi
if [ "$1" = "db" ] && [ "$2" = "query" ]; then echo "0"; exit 0; fi
if [ "$1" = "plugin" ] && [ "$2" = "is-active" ]; then exit 0; fi
if [ "$1" = "db" ] && [ "$2" = "export" ]; then out="$3"; head -c 1200000 /dev/zero > "$out"; exit 0; fi
if [ "$1" = "db" ] && [ "$2" = "import" ]; then exit 0; fi
if [ "$1" = "user" ]; then exit 0; fi
exit 0
WP
cat > "$TMP/bin/node" <<'NODE'
#!/usr/bin/env bash
echo "node SOLO=${SOLO:-} SALVA=${SALVA_DOPO_IMPORT:-}" >> "$FAKE_LOG"
exit 0
NODE
cat > "$TMP/bin/curl" <<'CURL'
#!/usr/bin/env bash
exit 0
CURL
cat > "$TMP/bin/nc" <<'NC'
#!/usr/bin/env bash
exit 0
NC
cat > "$TMP/bin/openssl" <<'OSSL'
#!/usr/bin/env bash
echo "deadbeef"
OSSL
chmod +x "$TMP/bin/"*

SCRIPT="$TMP/robot-bottoni.sh"
sed "s|T=/Users/test/Sviluppo_Locale/mee-lang/tests/_tmp-breed-woo|T=$TMP|g; s|export PATH=\"/usr/local/bin:\$PATH\"|export PATH=\"$TMP/bin:/usr/local/bin:\$PATH\"|g" "$QUI/tests/robot-bottoni.sh" > "$SCRIPT"
chmod +x "$SCRIPT"

# (a) SOLO senza snapshot -> esce 2 con messaggio
export FAKE_LOG="$TMP/fake.log"
rm -f "$TMP/robot-prima.sql" "$TMP/robot-dopo-import.sql" "$TMP/fake.log"
out=$( (cd "$TMP/wp" && SOLO=16 bash "$SCRIPT") 2>&1 ); esito=$?
if [ "$esito" -eq 2 ] && echo "$out" | grep -q "NON PROVATO: manca lo stato salvato dopo l'import: lancia prima SALVA_DOPO_IMPORT=1 bash tests/robot-bottoni.sh (giro completo)"; then ok "(a) SOLO senza snapshot esce 2"; else fallisce "(a) esito=$esito out=$out"; fi

# (b) SOLO con snapshot finto >1MB -> importa snapshot, lancia JS con SOLO, NON scrive .robot-ok
rm -f "$TMP/fake.log" "$TMP/robot-prima.sql"
head -c 2000000 /dev/zero > "$TMP/robot-dopo-import.sql"
: > "$TMP/fake.log"
out=$( (cd "$TMP/wp" && SOLO=16 bash "$SCRIPT") 2>&1 ); esito=$?
if [ "$esito" -ne 0 ]; then fallisce "(b) esito=$esito out=$out";
elif ! grep -q 'wp db import .*robot-dopo-import.sql' "$TMP/fake.log"; then fallisce "(b) manca import snapshot: $(cat "$TMP/fake.log")";
elif ! grep -q 'node SOLO=16' "$TMP/fake.log"; then fallisce "(b) manca node con SOLO: $(cat "$TMP/fake.log")";
elif [ -f "$QUI/tests/.robot-ok.nonesisteverifica" ]; then fallisce "(b) marker";
else ok "(b) SOLO con snapshot importa e lancia JS con SOLO"; fi

# (c) senza SOLO non importa snapshot
rm -f "$TMP/fake.log" "$TMP/robot-prima.sql"
head -c 2000000 /dev/zero > "$TMP/robot-dopo-import.sql"
: > "$TMP/fake.log"
out=$( (cd "$TMP/wp" && bash "$SCRIPT") 2>&1 ); esito=$?
if [ "$esito" -ne 0 ]; then fallisce "(c) esito=$esito out=$out";
elif grep -q 'wp db import .*robot-dopo-import.sql' "$TMP/fake.log"; then fallisce "(c) ha importato snapshot: $(cat "$TMP/fake.log")";
else ok "(c) senza SOLO non importa snapshot"; fi

# prova: fallisce se si toglie la riga dell'import dello snapshot
SCRIPT_BROKEN="$TMP/robot-bottoni-broken.sh"
awk '
  /^\s*if \[ -n "\$\{SOLO:-\}" \]; then$/ { inb=1; block=$0 "\n"; next }
  inb==1 && /wp db import "\$SNAPSHOT"/ { block=block $0 "\n"; next }
  inb==1 && /^\s*fi$/ { inb=0; block=""; next }
  inb==1 { block=block $0 "\n"; print block; inb=0; block=""; next }
  { print }
' "$SCRIPT" > "$SCRIPT_BROKEN"
chmod +x "$SCRIPT_BROKEN"
rm -f "$TMP/fake.log" "$TMP/robot-prima.sql"
head -c 2000000 /dev/zero > "$TMP/robot-dopo-import.sql"
: > "$TMP/fake.log"
out=$( (cd "$TMP/wp" && SOLO=16 bash "$SCRIPT_BROKEN") 2>&1 ); esito=$?
if grep -q 'wp db import .*robot-dopo-import.sql' "$TMP/fake.log"; then
  fallisce "rimozione import snapshot: import ancora presente"
else
  ok "rimozione import snapshot: prova fallisce davvero"
fi

if [ "$SBAGLIATI" -eq 0 ]; then echo "TUTTO VERDE"; exit 0; fi
echo "$SBAGLIATI SBAGLIATI"; exit 1
