#!/usr/bin/env bash
# tests/prova.sh - un solo comando per tutte le prove di mee-lang.
# 1. Calcola l'impronta dei file che ogni prova guarda (tests/dipendenze.json).
# 2. Se l'impronta e' la stessa di una prova gia' verde, la salta (cache in tests/.cache/).
# 3. Altrimenti rifa solo le prove cambiate: o UN giro completo del robot (se cambia
#    lo stato dopo l'import), o UNA chiamata SOLO=... con i soli contratti da rifare. Mai tutti e due.
# 4. Si lancia UNA volta, a fine lavoro: bash tests/prova.sh
# 5. I modelli che scrivono i test NON devono lanciare il robot: lo lancia Claude.
# 6. --solo-elenco dice cosa rifarebbe (e quale MODO) senza lanciare niente.
# 7. PROVA_IMPRONTE=1 con --solo-elenco stampa le impronte (la usa tests/cache.test.php).
set -u
QUI="$(cd "$(dirname "$0")/.." && pwd)"
MAPPA="${PROVA_MAPPA:-$QUI/tests/dipendenze.json}"
CACHE_DIR="${PROVA_CACHE:-$QUI/tests/.cache}"
ELENCO=0
[ "${1:-}" = "--solo-elenco" ] && ELENCO=1
cd "$QUI" || exit 2
shopt -s nullglob
mkdir -p "$CACHE_DIR" || exit 2
LAVORO="$(mktemp -d)"
trap 'rm -rf "$LAVORO"' EXIT

chiavi_mappa() {
	php -r '
		$m = json_decode((string) file_get_contents($argv[1]), true);
		if (!is_array($m)) { exit(2); }
		foreach ($m as $k => $v) { echo $k, "\n"; }
	' "$MAPPA"
}

ha_chiave() {
	case "$CHIAVI" in
		*" $1 "*) return 0 ;;
		*) return 1 ;;
	esac
}

# Una sola chiamata a PHP per prova: i suoi glob piu' quelli comuni dei robot.
globs_prova() {
	php -r '
		$m = json_decode((string) file_get_contents($argv[1]), true);
		if (!is_array($m)) { exit(2); }
		$chiavi = array($argv[2]);
		if (0 === strpos($argv[2], "robot:")) { $chiavi[] = "_comuni"; }
		foreach ($chiavi as $k) {
			if (isset($m[$k]) && is_array($m[$k])) {
				foreach ($m[$k] as $g) { echo $g, "\n"; }
			}
		}
	' "$MAPPA" "$1"
}

CHIAVI=" $(chiavi_mappa | tr '\n' ' ') "

# Bash 3.2 (quello di macOS) non ha globstar: i glob "cartella/**" si espandono con find.
# Un glob "file#comune" o "file#N" e' una fetta di file: si tiene se il file esiste.
espandi_glob() {
	local g="$1" base f
	case "$g" in
		*'#'*)
			[ -f "${g%%#*}" ] && printf '%s\n' "$g"
			return 0
			;;
		*'**'*)
			base="${g%%\*\**}"
			base="${base%/}"
			[ -d "$base" ] || return 0
			find "$base" -type f 2>/dev/null | LC_ALL=C sort
			;;
		*)
			for f in $g; do
				[ -f "$f" ] && printf '%s\n' "$f"
			done
			;;
	esac
}

files_prova() {
	local g
	while IFS= read -r g; do
		[ -n "$g" ] || continue
		espandi_glob "$g"
	done < <(globs_prova "$1") | LC_ALL=C sort -u
}

# Impronta di una fetta di robot-bottoni.js: "file#comune" o "file#N".
# Il contratto N va dal suo marcatore (/* N. ... oppure // contratto N ...) fino alla riga
# prima del marcatore successivo. Una riga "    }" chiude la fetta: la coda finale del robot
# resta comune (cosi' una modifica alla coda rifa tutti i contratti). Un contratto senza
# marcatore ha come fetta tutto il file (conservativo). Le righe senza fetta sono comuni.
hash_pezzo() {
	local f="${1%%#*}" parte="${1#*#}"
	if [ ! -f "$f" ]; then
		printf 'mancante:%s\n' "$1"
		return 0
	fi
	case "$parte" in
		senza-carica)
			# [20/11/2026] ordine del titolare «proviamo solo quello che cambia»: in mee-lang.php una riga mee_lang_carica() conta
			# attraverso il file che carica (che ha la sua impronta), non come «file comune cambiato» che rifa tutti i contratti.
			# shortcut: togliere il caricamento di un file usato non si vede qui; lo prendono le prove PHP e il Plugin Check.
			grep -v "mee_lang_carica( '" "$f" | git hash-object --stdin
			return 0
			;;
		senza:*|solo:*)
			awk -v modo="${parte%%:*}" -v nomi="${parte#*:}" 'BEGIN { n = split(nomi, a, ","); for (i = 1; i <= n; i++) lista[a[i]] = 1 }
				{ if (!dentro && $0 ~ /^function [A-Za-z0-9_]+\(/) { nome = substr($0, 10); sub(/\(.*/, "", nome); dentro = 1; scelta = (nome in lista) }
				  if (modo == "solo") { if (dentro && scelta) print } else { if (!(dentro && scelta)) print }
				  if (dentro && $0 == "}") dentro = 0 }' "$f" | git hash-object --stdin
			return 0
			;;
	esac
	grep -nE '^[[:space:]]*(/\*[[:space:]]*|//[[:space:]]*contratto[[:space:]]+)[0-9]+[.[:space:]\[]' "$f" \
		| sed -E 's/^([0-9]+):[[:space:]]*(\/\*[[:space:]]*|\/\/[[:space:]]*contratto[[:space:]]+)([0-9]+).*/\1 \3/' \
		> "$LAVORO/marcatori.txt"
	if [ "$parte" != comune ] && ! awk -v n="$parte" '$2 == n { t = 1 } END { exit !t }' "$LAVORO/marcatori.txt"; then
		git hash-object -- "$f"
		return 0
	fi
	awk -v parte="$parte" '
		BEGIN { cur = "comune"; p = 0 }
		NR == FNR { if ($1 != "") { k++; ln[k] = $1 + 0; nn[k] = $2 } next }
		{
			if (p < k && FNR == ln[p + 1]) { p++; cur = nn[p] }
			else if ($0 ~ /^    \}[ \t]*$/) { cur = "comune" }
			if (cur == parte) print
		}
	' "$LAVORO/marcatori.txt" "$f" | git hash-object --stdin
}

impronta_prova() {
	{
		files_prova "$1" | while IFS= read -r g; do
			case "$g" in
				*'#'*) hash_pezzo "$g" ;;
				*) printf '%s\0' "$g" | xargs -0 -r git hash-object -- 2>/dev/null ;;
			esac
		done
		printf '%s\n' "$1"
	} | shasum -a 1 | awk '{print $1}'
}

nome_file() {
	printf '%s' "$1" | tr ':/' '__'
}

file_cache() {
	printf '%s/%s.txt' "$CACHE_DIR" "$(nome_file "$1")"
}

# CONFRONTO-IMPRONTA: tests/cache.test.php mette questo a 0 su una copia temporanea
# e deve vedere la prova sbagliare (PASSATA invece di RIFARE). Se cambia questa riga,
# si aggiorna anche tests/cache.test.php.
CONFRONTA_IMPRONTA=1
cache_ok() {
	if [ "$CONFRONTA_IMPRONTA" = "1" ]; then
		[ "$1" = "$2" ] && [ "$3" = "verde" ]
	else
		[ "$3" = "verde" ]
	fi
}

stato_di() { cat "$LAVORO/s_$(nome_file "$1")" 2>/dev/null || echo RIFARE; }
metti_stato() { printf '%s\n' "$2" > "$LAVORO/s_$(nome_file "$1")"; }
data_di() { cat "$LAVORO/data_$(nome_file "$1")" 2>/dev/null || true; }
impronta_salvata() { cat "$LAVORO/i_$(nome_file "$1")" 2>/dev/null || true; }

scrivi_cache() {
	local p="$1" imp
	imp="$(impronta_salvata "$p")"
	[ -n "$imp" ] || return 1
	printf '%s|verde|%s\n' "$imp" "$(date -Iseconds)" > "$(file_cache "$p")"
}

valuta_prova() {
	local p="$1" imp fc h e d
	imp="$(impronta_prova "$p")"
	printf '%s' "$imp" > "$LAVORO/i_$(nome_file "$p")"
	fc="$(file_cache "$p")"
	if [ -f "$fc" ]; then
		IFS='|' read -r h e d < "$fc" || true
		if cache_ok "$imp" "${h:-}" "${e:-}"; then
			metti_stato "$p" PASSATA
			printf '%s' "${d:-}" > "$LAVORO/data_$(nome_file "$p")"
			return 0
		fi
	fi
	metti_stato "$p" RIFARE
}

# Elenco delle prove (le dipendenze come dump:import non sono prove).
PROVE=()
while IFS= read -r k; do
	case "$k" in
		_comuni|dump:import) continue ;;
	esac
	PROVE+=("$k")
done < <(chiavi_mappa)

for p in "${PROVE[@]}"; do
	valuta_prova "$p"
done
if ha_chiave dump:import; then
	valuta_prova dump:import
fi

# [17/11/2026] --adotta "<chiavi>" "<motivo>": registra come verdi, con le impronte di ADESSO, prove gia' passate su
# questo stesso codice (esito visto, non rifatto). Serve a ricostruire la cache dopo un cambio di mappa senza rifare il giro.
if [ "${1:-}" = "--adotta" ]; then
	motivo="${3:?serve il motivo: quale giro, quale commit}"
	for p in $2; do
		imp="$(impronta_salvata "$p")"
		[ -n "$imp" ] || { echo "ADOTTA: $p non ha impronta (chiave sconosciuta)"; continue; }
		printf '%s|verde|%s (adottato: %s)\n' "$imp" "$(date -Iseconds)" "$motivo" > "$(file_cache "$p")"
		echo "ADOTTATA: $p"
	done
	exit 0
fi

# Robot: il giro completo serve se cambia lo stato dopo l'import (i contratti 1,3,4,5,6
# partono dallo stato PRIMA dell'import, e dump:import lo rigenera). Altrimenti SOLO=<da rifare>.
FULL_ROBOT=0
if ha_chiave dump:import && [ "$(stato_di dump:import)" = RIFARE ]; then
	FULL_ROBOT=1
fi
for n in 1 3 4 5 6; do
	if ha_chiave "robot:$n" && [ "$(stato_di "robot:$n")" = RIFARE ]; then
		FULL_ROBOT=1
	fi
done

ROBOT_RIFARE=()
for n in 1 2 3 4 5 6 7 8 9 10 11 12 13 14 15 16 17 18 19 20; do
	p="robot:$n"
	ha_chiave "$p" || continue
	[ "$(stato_di "$p")" = RIFARE ] && ROBOT_RIFARE+=("$n")
done

if [ "$FULL_ROBOT" = 1 ]; then
	MODO="giro completo"
elif [ "${#ROBOT_RIFARE[@]}" -gt 0 ]; then
	MODO="SOLO=$(IFS=,; printf '%s' "${ROBOT_RIFARE[*]}")"
else
	MODO="niente da rifare"
fi

if [ "$ELENCO" = 1 ]; then
	for p in "${PROVE[@]}"; do
		if [ "$(stato_di "$p")" = PASSATA ]; then
			printf '%s: PASSATA (da cache, %s)\n' "$p" "$(data_di "$p")"
		else
			printf '%s: RIFARE\n' "$p"
		fi
	done
	if [ "${PROVA_IMPRONTE:-}" = 1 ]; then
		for p in "${PROVE[@]}"; do
			printf 'IMPRONTA %s %s\n' "$p" "$(impronta_salvata "$p")"
		done
	fi
	printf 'MODO: %s\n' "$MODO"
	exit 0
fi

contratto_verde() {
	local n="$1" log="$2"
	if [ "$n" = "8" ]; then
		grep -q '^contratto 8:' "$log" && ! grep -q '^ROSSO contratto 8:' "$log"
	else
		grep -q "^VERDE contratto $n:" "$log"
	fi
}

# 1. Giro completo del robot dopo l'import: valuta tutti i contratti dalle sue righe.
if [ "$FULL_ROBOT" = 1 ]; then
	LOG="$LAVORO/robot-completo.log"
	SALVA_DOPO_IMPORT=1 bash tests/robot-bottoni.sh 2>&1 | tee "$LOG"
	for n in 1 2 3 4 5 6 7 8 9 10 11 12 13 14 15 16 17 18 19 20; do
		p="robot:$n"
		ha_chiave "$p" || continue
		if contratto_verde "$n" "$LOG"; then
			metti_stato "$p" RIFATTA
			scrivi_cache "$p"
		else
			metti_stato "$p" ROSSA
		fi
	done
	if grep -q "SNAPSHOT dopo l'import salvato:" "$LOG"; then
		metti_stato dump:import RIFATTA
		scrivi_cache dump:import
	else
		metti_stato dump:import ROSSA
	fi
fi

# 2. Prove PHP (5 secondi: una chiave sola).
if [ "$(stato_di php:tutte)" = RIFARE ]; then
	PHP_ROSSO=0
	for t in tests/*.test.php tests/non-si-torna-indietro.php; do
		if ! php "$t" >/dev/null 2>&1; then
			echo "ROSSO $t"
			PHP_ROSSO=1
		fi
	done
	if [ "$PHP_ROSSO" = 0 ]; then
		metti_stato php:tutte RIFATTA
		scrivi_cache php:tutte
	else
		metti_stato php:tutte ROSSA
	fi
fi

# 3. Robot: una sola chiamata SOLO=<numeri da rifare> (solo se non c'e' il giro completo).
if [ "$FULL_ROBOT" = 0 ] && [ "${#ROBOT_RIFARE[@]}" -gt 0 ]; then
	LISTA="$(IFS=,; printf '%s' "${ROBOT_RIFARE[*]}")"
	LOG="$LAVORO/robot-solo.log"
	SOLO="$LISTA" bash tests/robot-bottoni.sh 2>&1 | tee "$LOG"
	for n in "${ROBOT_RIFARE[@]}"; do
		p="robot:$n"
		if contratto_verde "$n" "$LOG"; then
			metti_stato "$p" RIFATTA
			scrivi_cache "$p"
		else
			metti_stato "$p" ROSSA
		fi
	done
fi

# 4. Plugin Check solo per lo zip da rifare e solo se lo zip esiste.
SCONOSCIUTE=()
ULTIMO_COMMIT="$(git log -1 --format=%ct)"
for p in plugincheck:free plugincheck:pro; do
	ha_chiave "$p" || continue
	[ "$(stato_di "$p")" = RIFARE ] || continue
	case "$p" in
		plugincheck:free) ZIP="$HOME/Sviluppo_Locale/mee-lang.zip" ;;
		plugincheck:pro) ZIP="$HOME/Sviluppo_Locale/mee-lang-pro.zip" ;;
	esac
	if [ ! -f "$ZIP" ]; then
		metti_stato "$p" NONPROVATA
		printf '%s: NON PROVATA (manca %s)\n' "$p" "$ZIP"
		continue
	fi
	ZIP_DATA="$(stat -f %m "$ZIP" 2>/dev/null || stat -c %Y "$ZIP" 2>/dev/null || echo 0)"
	SPORCO_ZIP="$(git status --porcelain 2>/dev/null | grep -vE '\.(aider\.chat\.history\.md|DS_Store)$' || true)"
	if [ -n "$SPORCO_ZIP" ] || [ "$ZIP_DATA" -lt "$ULTIMO_COMMIT" ]; then
		metti_stato "$p" NONPROVATA
		printf '%s: NON PROVATA (zip piu vecchio dell ultimo commit o albero con modifiche: lancia bash fai-gli-zip.sh e poi di nuovo bash tests/prova.sh)\n' "$p"
		continue
	fi
	PLUGIN_LOG="/tmp/meelang-${p/:/-}.log"
	if ( cd "$HOME/Sviluppo_Locale/mee-table-fixed" && bash tests/plugin-check-locale.sh "$ZIP" ) > "$PLUGIN_LOG" 2>&1; then
		if grep -qE "Plugin Check: [1-9][0-9]* errori" "$PLUGIN_LOG"; then
			metti_stato "$p" ROSSA
		else
			metti_stato "$p" RIFATTA
			scrivi_cache "$p"
		fi
	else
		metti_stato "$p" ROSSA
	fi
done

# 5. Riepilogo: una riga per prova.
ROSSA=0
for p in "${PROVE[@]}"; do
	case "$(stato_di "$p")" in
		PASSATA) printf '%s: PASSATA (da cache, %s)\n' "$p" "$(data_di "$p")" ;;
		RIFATTA) printf '%s: RIFATTA\n' "$p" ;;
		ROSSA) printf '%s: ROSSA\n' "$p"; ROSSA=1 ;;
		NONPROVATA) printf '%s: NON PROVATA\n' "$p"; ROSSA=1 ;;
		*) printf '%s: RIFARE\n' "$p"; ROSSA=1 ;;
	esac
done
if ha_chiave dump:import; then
	case "$(stato_di dump:import)" in
		PASSATA) printf 'dump:import: PASSATA (da cache, %s)\n' "$(data_di dump:import)" ;;
		RIFATTA) printf 'dump:import: RIFATTA\n' ;;
		ROSSA) printf 'dump:import: ROSSA\n'; ROSSA=1 ;;
		*) printf 'dump:import: RIFARE\n' ;;
	esac
fi

# 6. Bollino del robot: solo con tutte le prove robot verdi e l'albero pulito.
TUTTI_ROBOT=1
for n in 1 2 3 4 5 6 7 8 9 10 11 12 13 14 15 16 17 18 19 20; do
	p="robot:$n"
	ha_chiave "$p" || continue
	case "$(stato_di "$p")" in
		PASSATA|RIFATTA) ;;
		*) TUTTI_ROBOT=0 ;;
	esac
done
if [ "$TUTTI_ROBOT" = 1 ] && [ -z "$(git status --porcelain 2>/dev/null | grep -v 'aider.chat.history.md')" ]; then
	git rev-parse HEAD > tests/.robot-ok 2>/dev/null || true
fi

exit "$ROSSA"
