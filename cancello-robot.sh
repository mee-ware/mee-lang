#!/bin/bash
# Cancello del bollino del robot, condiviso fra fai-gli-zip.sh e la sua prova.
# Ordine del titolare (16/11/2026): se dopo il bollino sono cambiati SOLO file
# di testo, il robot non serve rifarlo. Un solo file di codice fa rifiutare lo zip.
# Uso: cancello_robot "$QUI" -> stampa il messaggio e ritorna 0 (passa) o 1 (rifiuta).

# Un file e' di testo se il suo cambiamento non puo' rompere i bottoni:
# readme, documenti, cataloghi di traduzione e tutto tests/ tranne il robot.
file_di_testo() {
	local f="$1"
	case "$f" in
		tests/robot-bottoni.js|tests/robot-bottoni.sh) return 1 ;;
		tests/*) return 0 ;;
	esac
	case "$f" in
		readme.txt|.gitignore|PIANO.md|*.md|*.txt|*.pot|*.po|fai-gli-zip.sh|cancello-robot.sh) return 0 ;;
	esac
	return 1
}

cancello_robot() {
	local qui="$1"
	local b head
	b="$(cat "$qui/tests/.robot-ok" 2>/dev/null || true)"
	head="$(git -C "$qui" rev-parse HEAD 2>/dev/null || true)"

	if [ "$b" = "$head" ]; then
		return 0
	fi

	# Bollino assente o hash che non esiste: non c'e' niente da confrontare.
	if [ -z "$b" ] || ! git -C "$qui" cat-file -e "$b^{commit}" 2>/dev/null; then
		echo "ERRORE: il robot non ha percorso questa versione con tutti i contratti verdi. Lancia: bash tests/prova.sh (rifa solo i contratti toccati, mai il giro intero), poi rifai lo zip."
		return 1
	fi

	# Bollino su un altro ramo: quella versione non e' questa.
	if ! git -C "$qui" merge-base --is-ancestor "$b" "$head" 2>/dev/null; then
		echo "ERRORE: il bollino del robot ($(git -C "$qui" rev-parse --short "$b" 2>/dev/null)) non e' un antenato di HEAD: non ha percorso questa versione. Lancia: bash tests/prova.sh (rifa solo i contratti toccati, mai il giro intero), poi rifai lo zip."
		return 1
	fi

	local cambiati n f primo_codice
	cambiati="$(git -C "$qui" diff --name-only "$b" "$head")"
	n="$(printf '%s\n' "$cambiati" | grep -c . || true)"
	primo_codice=""
	while IFS= read -r f; do
		[ -n "$f" ] || continue
		if ! file_di_testo "$f"; then
			primo_codice="$f"
			break
		fi
	done <<< "$cambiati"

	if [ -n "$primo_codice" ]; then
		echo "ERRORE: dopo il bollino del robot ($(git -C "$qui" rev-parse --short "$b" 2>/dev/null)) e' cambiato un file di codice: $primo_codice. Lancia: bash tests/prova.sh (rifa solo i contratti toccati, mai il giro intero), poi rifai lo zip."
		return 1
	fi

	echo "Bollino del robot su $(git -C "$qui" rev-parse --short "$b" 2>/dev/null); da allora sono cambiati solo file di testo ($n): il robot non si rifa."
	return 0
}
