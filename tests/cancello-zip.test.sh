#!/usr/bin/env bash
# Prova del cancello del bollino del robot (fai-gli-zip.sh -> cancello-robot.sh).
# Ogni caso crea un repository git usa e getta: qui si prova SOLO il cancello.
# CANCELLO_ROBOT permette di puntare a una copia del cancello (per provare che
# la prova fallisca davvero se si toglie il controllo sui file).
set -u
QUI_TEST="$(cd "$(dirname "$0")" && pwd)"
CANCELLO="${CANCELLO_ROBOT:-$QUI_TEST/../cancello-robot.sh}"
SBAGLIATI=0

if [ ! -f "$CANCELLO" ]; then
	echo "NON PROVATO: manca $CANCELLO"
	exit 2
fi

crea_repo() {
	REPO="$(mktemp -d)"
	git init -q "$REPO"
	git -C "$REPO" config user.email prova@example.invalid
	git -C "$REPO" config user.name Prova
	mkdir -p "$REPO/includes" "$REPO/assets" "$REPO/tests"
	cp "$CANCELLO" "$REPO/cancello-robot.sh"
	printf '<?php\n' > "$REPO/includes/x.php"
	printf 'var x = 1;\n' > "$REPO/assets/x.js"
	printf 'Leggimi\n' > "$REPO/readme.txt"
	printf '#!/bin/bash\n' > "$REPO/fai-gli-zip.sh"
	printf '// robot\n' > "$REPO/tests/robot-bottoni.js"
	printf '#!/bin/bash\n' > "$REPO/tests/robot-bottoni.sh"
	git -C "$REPO" add -A
	git -C "$REPO" commit -q -m base
	BASE="$(git -C "$REPO" rev-parse HEAD)"
	PRINCIPALE="$(git -C "$REPO" branch --show-current)"
}

bollino() {
	printf '%s\n' "$1" > "$REPO/tests/.robot-ok"
}

esegui() {
	local nome="$1" atteso="$2" out esito
	out="$( . "$REPO/cancello-robot.sh"; cancello_robot "$REPO" 2>&1 )"
	esito=$?
	if { [ "$atteso" = passa ] && [ "$esito" -eq 0 ]; } || { [ "$atteso" = rifiuta ] && [ "$esito" -ne 0 ]; }; then
		printf 'ok   %s\n' "$nome"
	else
		printf 'SBAGLIATO %s (atteso %s, esito %s)\n' "$nome" "$atteso" "$esito"
		printf '%s\n' "$out" | while IFS= read -r riga; do printf '     %s\n' "$riga"; done
		SBAGLIATI=$((SBAGLIATI + 1))
	fi
	rm -rf "$REPO"
}

# (a) bollino = HEAD: passa.
crea_repo
bollino "$(git -C "$REPO" rev-parse HEAD)"
esegui "bollino = HEAD: passa" passa

# (b) dopo il bollino cambiato solo readme.txt: passa.
crea_repo
bollino "$BASE"
printf 'Leggimi, cambiato\n' > "$REPO/readme.txt"
git -C "$REPO" commit -qam "solo testo"
esegui "dopo il bollino cambia solo readme.txt: passa" passa

# (c) dopo il bollino cambiato includes/x.php: rifiuta.
crea_repo
bollino "$BASE"
printf '<?php // cambiato\n' > "$REPO/includes/x.php"
git -C "$REPO" commit -qam "codice php"
esegui "dopo il bollino cambia includes/x.php: rifiuta" rifiuta

# (d) dopo il bollino cambiato assets/x.js: rifiuta.
crea_repo
bollino "$BASE"
printf 'var x = 2;\n' > "$REPO/assets/x.js"
git -C "$REPO" commit -qam "codice js"
esegui "dopo il bollino cambia assets/x.js: rifiuta" rifiuta

# (e) bollino con hash inesistente: rifiuta.
crea_repo
bollino "deadbeefdeadbeefdeadbeefdeadbeefdeadbeef"
esegui "bollino con hash inesistente: rifiuta" rifiuta

# (f) bollino che non e' antenato (commit su un altro ramo): rifiuta.
crea_repo
git -C "$REPO" checkout -q -b altro
printf 'altro ramo\n' >> "$REPO/readme.txt"
git -C "$REPO" commit -qam "altro ramo"
ALTRO="$(git -C "$REPO" rev-parse HEAD)"
git -C "$REPO" checkout -q "$PRINCIPALE"
bollino "$ALTRO"
esegui "bollino non antenato di HEAD: rifiuta" rifiuta

# (g) cambiato tests/robot-bottoni.js: rifiuta.
crea_repo
bollino "$BASE"
printf '// robot cambiato\n' > "$REPO/tests/robot-bottoni.js"
git -C "$REPO" commit -qam "robot"
esegui "dopo il bollino cambia tests/robot-bottoni.js: rifiuta" rifiuta

# (h) cambiati readme.txt e includes/x.php insieme: rifiuta.
crea_repo
bollino "$BASE"
printf 'Leggimi, cambiato\n' > "$REPO/readme.txt"
printf '<?php // cambiato\n' > "$REPO/includes/x.php"
git -C "$REPO" commit -qam "testo e codice"
esegui "readme.txt e includes/x.php insieme: rifiuta" rifiuta

# (i) dopo il bollino cambiato solo fai-gli-zip.sh: passa.
crea_repo
bollino "$BASE"
printf '#!/bin/bash\n# cambiato\n' > "$REPO/fai-gli-zip.sh"
git -C "$REPO" commit -qam "script di costruzione"
esegui "dopo il bollino cambia solo fai-gli-zip.sh: passa" passa

# (j) dopo il bollino cambiati fai-gli-zip.sh e includes/x.php insieme: rifiuta.
crea_repo
bollino "$BASE"
printf '#!/bin/bash\n# cambiato\n' > "$REPO/fai-gli-zip.sh"
printf '<?php // cambiato\n' > "$REPO/includes/x.php"
git -C "$REPO" commit -qam "script e codice"
esegui "fai-gli-zip.sh e includes/x.php insieme: rifiuta" rifiuta

if [ "$SBAGLIATI" -eq 0 ]; then
	echo "TUTTO VERDE"
	exit 0
fi
printf '%s SBAGLIATI\n' "$SBAGLIATI"
exit 1
