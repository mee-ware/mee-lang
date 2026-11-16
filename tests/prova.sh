#!/usr/bin/env bash
# tests/prova.sh - un solo comando per tutte le prove di mee-lang.
# 1. Calcola l'impronta dei file che ogni prova guarda (tests/dipendenze.json).
# 2. Se l'impronta e' la stessa di una prova gia' verde, la salta (cache in tests/.cache/).
# 3. Altrimenti rifa solo le prove cambiate; i robot in UNA chiamata SOLO=...
# 4. Si lancia UNA volta, a fine lavoro: bash tests/prova.sh
# 5. I modelli che scrivono i test NON devono lanciare il robot: lo lancia Claude.
# 6. --solo-elenco dice cosa rifarebbe senza lanciare niente.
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
espandi_glob() {
	local g="$1" base f
	case "$g" in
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

impronta_prova() {
	{
		files_prova "$1" | tr '\n' '\0' | xargs -0 -r git hash-object -- 2>/dev/null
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

if [ "$ELENCO" = 1 ]; then
	for p in "${PROVE[@]}"; do
		if [ "$(stato_di "$p")" = PASSATA ]; then
			printf '%s: PASSATA (da cache, %s)\n' "$p" "$(data_di "$p")"
		else
			printf '%s: RIFARE\n' "$p"
		fi
	done
	exit 0
fi

# Giro completo del robot: serve quando lo stato dopo l'import e' da rifare.
FULL_ROBOT=0
if ha_chiave dump:import && [ "$(stato_di dump:import)" = RIFARE ]; then
	FULL_ROBOT=1
fi

ROBOT_RIFARE=()
for n in 1 2 3 4 5 6 7 8 9 10 11 12 13 14 15 16 17; do
	p="robot:$n"
	ha_chiave "$p" || continue
	[ "$(stato_di "$p")" = RIFARE ] && ROBOT_RIFARE+=("$n")
done

contratto_verde() {
	local n="$1" log="$2"
	if [ "$n" = "8" ]; then
		grep -q '^contratto 8:' "$log" && ! grep -q '^ROSSO contratto 8:' "$log"
	else
		grep -q "^VERDE contratto $n:" "$log"
	fi
}

# 1. Dump dopo l'import: giro completo, che rimette anche il bollino dei robot.
if [ "$FULL_ROBOT" = 1 ]; then
	LOG="$LAVORO/robot-completo.log"
	SALVA_DOPO_IMPORT=1 bash tests/robot-bottoni.sh 2>&1 | tee "$LOG"
	for n in 1 2 3 4 5 6 7 8 9 10 11 12 13 14 15 16 17; do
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
	for t in tests/*.test.php; do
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

# 3. Robot: una sola chiamata SOLO=<numeri da rifare>.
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
	PLUGIN_LOG="$LAVORO/plugin-$p.log"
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
for n in 1 2 3 4 5 6 7 8 9 10 11 12 13 14 15 16 17; do
	p="robot:$n"
	ha_chiave "$p" || continue
	case "$(stato_di "$p")" in
		PASSATA|RIFATTA) ;;
		*) TUTTI_ROBOT=0 ;;
	esac
done
if [ "$TUTTI_ROBOT" = 1 ] && [ -z "$(git status --porcelain 2>/dev/null)" ]; then
	git rev-parse HEAD > tests/.robot-ok 2>/dev/null || true
fi

exit "$ROSSA"
