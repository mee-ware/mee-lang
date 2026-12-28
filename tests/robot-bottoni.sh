#!/usr/bin/env bash
# Robot dei bottoni di mee-lang su una COPIA locale del sito. Mai sul sito vero.
# Prima copia il database, alla fine lo rimette com'era. Vedi tests/robot-bottoni.js.
# php -S ha 6 processi (PHP_CLI_SERVER_WORKERS): con uno solo WordPress chiama se stesso e si blocca 30 secondi.
# Percorsi relativi alla radice del repository; sovrascrivibili con MEE_REPO, MEE_ROBOT_DIR, MEE_NODE_PATH.
REPO="${MEE_REPO:-$(cd "$(dirname "$0")/.." && pwd)}"
T="${MEE_ROBOT_DIR:-$REPO/tests/_tmp-breed-woo}"
WP_DIR=$T/wp
PORTA=9460
INIZIO=$(date +%s)
# [25/11/2026] wp sta in ~/bin: senza, sotto launchd il robot si fermava su «siteurl».
export PATH="$HOME/bin:/opt/homebrew/bin:/usr/local/bin:$PATH"
cd "$WP_DIR" || { echo "NON PROVATO: manca $WP_DIR"; exit 2; }

# Lucchetto: se resta dopo un robot interrotto, il prossimo giro ripristina da solo.
LUCCHETTO="$T/.in-corso"
SPORCO_INTERROTTO=0
[ -f "$LUCCHETTO" ] && SPORCO_INTERROTTO=1
mkdir -p "$T"
: > "$LUCCHETTO"
# Un'uscita prima del ripristino non cancella il segno di una copia rimasta sporca.
trap '[ "$SPORCO_INTERROTTO" = 1 ] || rm -f "$LUCCHETTO"' EXIT INT TERM

DB_AVVIATO=0; WEB_AVVIATO=0
if ! nc -z 127.0.0.1 3401 >/dev/null 2>&1; then
  /opt/homebrew/opt/mariadb/bin/mariadbd --no-defaults --datadir=$T/db --port=3401 --bind-address=127.0.0.1 --socket=$T/m.sock --log-error=$T/db.err >/dev/null 2>&1 &
  DB_AVVIATO=1
  for i in $(seq 1 30); do nc -z 127.0.0.1 3401 >/dev/null 2>&1 && break; sleep 1; done
fi
nc -z 127.0.0.1 3401 >/dev/null 2>&1 || { echo "NON PROVATO: database non parte"; exit 2; }
# [19/11/2026] Il controllo del siteurl sta DOPO l'avvio del database: prima di allora wp non risponde e il robot non partiva mai da solo.
[ "$(wp option get siteurl 2>/dev/null | tail -1)" = "http://127.0.0.1:$PORTA" ] || { echo "NON PROVATO: siteurl non e' la copia locale"; exit 2; }
if ! curl -s -o /dev/null --max-time 10 "http://127.0.0.1:$PORTA/wp-login.php"; then
  PHP_CLI_SERVER_WORKERS=6 php -S 127.0.0.1:$PORTA router.php >$T/web$PORTA.log 2>&1 &
  WEB_PID=$!; WEB_AVVIATO=1
  for i in $(seq 1 20); do curl -s -o /dev/null "http://127.0.0.1:$PORTA/wp-login.php" && break; sleep 1; done
fi
curl -s -o /dev/null --max-time 10 "http://127.0.0.1:$PORTA/wp-login.php" || { echo "NON PROVATO: il web non risponde"; exit 2; }

# Controllo stato di partenza (punto 4): se il lucchetto c'e', la copia era
# rimasta sporca dopo un robot interrotto e si ripristina da sola; se il
# lucchetto NON c'e' e WPML non e' attivo (e non e' un SOLO), si rifiuta come prima.
RIPRISTINA_DB=1
ripristina() {
  if [ "$RIPRISTINA_DB" = 1 ]; then
    wp db import $T/robot-prima.sql >/dev/null 2>&1 && echo "Database rimesso com'era." || echo "ATTENZIONE: ripristino fallito, copia in $T/robot-prima.sql"
  fi
  rm -f "$LUCCHETTO"
  [ "$WEB_AVVIATO" = 1 ] && kill "$WEB_PID" 2>/dev/null
  [ "$DB_AVVIATO" = 1 ] && pkill -f "mariadbd.*--port=3401" 2>/dev/null
}
trap ripristina EXIT INT TERM

if [ "$SPORCO_INTERROTTO" = 1 ]; then
  RIPRISTINATO=0
  if [ -f "$T/robot-prima.sql" ] && [ "$(wc -c < "$T/robot-prima.sql" 2>/dev/null || echo 0)" -gt 1000000 ]; then
    wp db import "$T/robot-prima.sql" >/dev/null 2>&1 && RIPRISTINATO=1
  elif [ -f "$T/robot-dopo-import.sql" ] && [ "$(wc -c < "$T/robot-dopo-import.sql" 2>/dev/null || echo 0)" -gt 1000000 ]; then
    wp db import "$T/robot-dopo-import.sql" >/dev/null 2>&1 && RIPRISTINATO=1
  fi
  [ "$RIPRISTINATO" = 1 ] || { echo "NON PROVATO: la copia era sporca e non c'e' un dump da cui ripristinare"; exit 2; }
  echo "RIPRISTINO: la copia era rimasta sporca dopo un robot interrotto"
elif [ -f "$T/robot-prima.sql" ]; then
  WPML_ATTIVO=$(wp plugin is-active sitepress-multilingual-cms >/dev/null 2>&1 && echo si || echo no)
  if [ -z "${SOLO:-}" ] && [ "$WPML_ATTIVO" != "si" ]; then
    if [ "${RIPARTI_COMUNQUE:-}" != "1" ]; then
      echo "ATTENZIONE: la copia non e' nello stato di partenza"
      RIPRISTINA_DB=0
      exit 2
    fi
  fi
fi
SNAPSHOT="$T/robot-dopo-import.sql"
if [ -n "${SOLO:-}" ] && { [ ! -f "$SNAPSHOT" ] || [ "$(wc -c < "$SNAPSHOT" 2>/dev/null || echo 0)" -le 1000000 ]; }; then
  echo "NON PROVATO: manca lo stato salvato dopo l'import: lancia prima SALVA_DOPO_IMPORT=1 bash tests/robot-bottoni.sh (giro completo)"
  exit 2
fi
wp db export $T/robot-prima.sql >$T/robot-export.log 2>&1; [ "$(wc -c < $T/robot-prima.sql 2>/dev/null || echo 0)" -gt 1000000 ] || { echo "NON PROVATO: copia del database fallita (vedi $T/robot-export.log)"; tail -3 $T/robot-export.log; exit 2; }
if [ -n "${SOLO:-}" ]; then
  wp db import "$SNAPSHOT" >$T/robot-import-snapshot.log 2>&1 || { echo "NON PROVATO: import dello snapshot fallito (vedi $T/robot-import-snapshot.log)"; tail -3 $T/robot-import-snapshot.log; exit 2; }
fi

ROBOT_PASS=$(openssl rand -hex 12)
wp user get robot-mee-lang >/dev/null 2>&1 || wp user create robot-mee-lang robot-mee-lang@example.invalid --role=administrator --user_pass="$ROBOT_PASS" >$T/robot-utente.log 2>&1
wp user get robot-mee-lang >/dev/null 2>&1 || { echo "NON PROVATO: utente robot non creato (vedi $T/robot-utente.log)"; tail -3 $T/robot-utente.log; exit 2; }
wp user update robot-mee-lang --user_pass="$ROBOT_PASS" >/dev/null 2>&1

NODE_PATH="${MEE_NODE_PATH:-$HOME/Sviluppo_Locale/mee-table-fixed/node_modules}" WP_DIR="$WP_DIR" ROBOT_PASS="$ROBOT_PASS" SOLO="${SOLO:-}" SALVA_DOPO_IMPORT="${SALVA_DOPO_IMPORT:-}" SNAPSHOT_PATH="$T/robot-dopo-import.sql" node "$REPO/tests/robot-bottoni.js"
ESITO=$?
echo "Esito $ESITO, durata totale $(( $(date +%s) - INIZIO ))s"
exit $ESITO
