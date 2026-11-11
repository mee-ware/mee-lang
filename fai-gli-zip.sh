#!/bin/bash
# Two packages from one source: mee-lang.zip (Free) and mee-lang-pro.zip (Pro).
# The source IS the Pro. The Free loses the Pro-only files and every block
# between the SOLO-PRO and FINE-SOLO-PRO marks, so nothing is left to unlock.
# Copied from mee-table-esperienze/fai-gli-zip.sh: zips in ~/Sviluppo_Locale,
# .mo and .pot inside, .po outside.
set -euo pipefail
QUI="$(cd "$(dirname "$0")" && pwd)"
FUORI="$HOME/Sviluppo_Locale"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
SOLO_PRO=(includes/licenza.php includes/seo.php)

for SLUG in mee-lang mee-lang-pro; do
	mkdir -p "$TMP/$SLUG"
	( cd "$QUI" && cp -R mee-lang.php uninstall.php readme.txt includes assets languages "$TMP/$SLUG/" )
done

# Free: no Pro file, no Pro block.
for F in "${SOLO_PRO[@]}"; do
	rm -f "$TMP/mee-lang/$F"
done
find "$TMP/mee-lang" -name '*.php' -print0 | xargs -0 perl -0pi -e 's{/\* SOLO-PRO \*/.*?/\* FINE-SOLO-PRO \*/}{}gs'
if grep -rnE 'mee_lang_licenza_|licence_key|secondary_languages|SOLO-PRO' --include='*.php' "$TMP/mee-lang"; then
	echo "ERRORE: nel Free e' rimasto un pezzo del Pro (righe qui sopra)"
	exit 1
fi

# Pro: its own folder and its own name, so an update of the Free never overwrites it.
mv "$TMP/mee-lang-pro/mee-lang.php" "$TMP/mee-lang-pro/mee-lang-pro.php"
perl -pi -e 's{^ \* Plugin Name: mee-lang$}{ * Plugin Name: mee-lang Pro}' "$TMP/mee-lang-pro/mee-lang-pro.php"
if ! grep -q '^ \* Plugin Name: mee-lang Pro$' "$TMP/mee-lang-pro/mee-lang-pro.php"; then
	echo "ERRORE: il nome del plugin Pro non e' stato scritto"
	exit 1
fi
if ! grep -rq 'mee_lang_licenza_max_lingue' "$TMP/mee-lang-pro/includes"; then
	echo "ERRORE: nel Pro manca la licenza"
	exit 1
fi

for SLUG in mee-lang mee-lang-pro; do
	find "$TMP/$SLUG" -name '*.php' -print0 | xargs -0 -n1 php -l >/dev/null
	rm -f "$FUORI/$SLUG.zip"
	( cd "$TMP" && zip -qr "$FUORI/$SLUG.zip" "$SLUG" -x '*.DS_Store' '*.po' )
	if unzip -l "$FUORI/$SLUG.zip" | grep -E '[^ ]+\.po([[:space:]]|$)' >/dev/null; then
		echo "ERRORE: un file .po e' finito nello zip"
		exit 1
	fi
	RIGHE=$(unzip -l "$FUORI/$SLUG.zip" | tail -1 | awk '{print $2}')
	printf '  %-18s %s  (%s file)\n' "$SLUG.zip" "$FUORI/$SLUG.zip" "$RIGHE"
done
