#!/usr/bin/env bash
# Robot dei bottoni di mee-lang su una COPIA locale del sito. Mai sul sito vero.
# Prima copia il database, alla fine lo rimette com'era. Vedi tests/robot-bottoni.js.
# php -S ha 6 processi (PHP_CLI_SERVER_WORKERS): con uno solo WordPress chiama se stesso e si blocca 30 secondi.
T=/Users/test/Sviluppo_Locale/mee-lang/tests/_tmp-breed-woo
WP_DIR=$T/wp
PORTA=9460
INIZIO=$(date +%s)
export PATH="/usr/local/bin:$PATH"
cd "$WP_DIR" || { echo "NON PROVATO: manca $WP_DIR"; exit 2; }
[ "$(wp option get siteurl 2>/dev/null | tail -1)" = "http://127.0.0.1:$PORTA" ] || { echo "NON PROVATO: siteurl non e' la copia locale"; exit 2; }

DB_AVVIATO=0; WEB_AVVIATO=0
if ! nc -z 127.0.0.1 3401 >/dev/null 2>&1; then
  /opt/homebrew/opt/mariadb/bin/mariadbd --no-defaults --datadir=$T/db --port=3401 --bind-address=127.0.0.1 --socket=$T/m.sock --log-error=$T/db.err >/dev/null 2>&1 &
  DB_AVVIATO=1
  for i in $(seq 1 30); do nc -z 127.0.0.1 3401 >/dev/null 2>&1 && break; sleep 1; done
fi
nc -z 127.0.0.1 3401 >/dev/null 2>&1 || { echo "NON PROVATO: database non parte"; exit 2; }
if ! curl -s -o /dev/null --max-time 10 "http://127.0.0.1:$PORTA/wp-login.php"; then
  PHP_CLI_SERVER_WORKERS=6 php -S 127.0.0.1:$PORTA router.php >$T/web$PORTA.log 2>&1 &
  WEB_PID=$!; WEB_AVVIATO=1
  for i in $(seq 1 20); do curl -s -o /dev/null "http://127.0.0.1:$PORTA/wp-login.php" && break; sleep 1; done
fi
curl -s -o /dev/null --max-time 10 "http://127.0.0.1:$PORTA/wp-login.php" || { echo "NON PROVATO: il web non risponde"; exit 2; }

wp db export $T/robot-prima.sql >$T/robot-export.log 2>&1; [ "$(wc -c < $T/robot-prima.sql 2>/dev/null || echo 0)" -gt 1000000 ] || { echo "NON PROVATO: copia del database fallita (vedi $T/robot-export.log)"; tail -3 $T/robot-export.log; exit 2; }
ripristina() {
  wp db import $T/robot-prima.sql >/dev/null 2>&1 && echo "Database rimesso com'era." || echo "ATTENZIONE: ripristino fallito, copia in $T/robot-prima.sql"
  [ "$WEB_AVVIATO" = 1 ] && kill "$WEB_PID" 2>/dev/null
  [ "$DB_AVVIATO" = 1 ] && pkill -f "mariadbd.*--port=3401" 2>/dev/null
}
trap ripristina EXIT

ROBOT_PASS=$(openssl rand -hex 12)
wp user get robot-mee-lang >/dev/null 2>&1 || wp user create robot-mee-lang robot-mee-lang@example.invalid --role=administrator --user_pass="$ROBOT_PASS" >$T/robot-utente.log 2>&1
wp user get robot-mee-lang >/dev/null 2>&1 || { echo "NON PROVATO: utente robot non creato (vedi $T/robot-utente.log)"; tail -3 $T/robot-utente.log; exit 2; }
wp user update robot-mee-lang --user_pass="$ROBOT_PASS" >/dev/null 2>&1

NODE_PATH=/Users/test/Sviluppo_Locale/mee-table-fixed/node_modules WP_DIR="$WP_DIR" ROBOT_PASS="$ROBOT_PASS" node /Users/test/Sviluppo_Locale/mee-lang/tests/robot-bottoni.js
ESITO=$?
echo "Esito $ESITO, durata totale $(( $(date +%s) - INIZIO ))s"
exit $ESITO
