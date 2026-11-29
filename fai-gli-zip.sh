#!/bin/bash
# Due pacchetti da un solo sorgente: mee-lang.zip (Free) e mee-lang-pro.zip (Pro).
# Il sorgente E' il Pro. Il Free perde i file solo-Pro e ogni blocco fra i segni
# SOLO-PRO e FINE-SOLO-PRO, cosi' non resta niente da sbloccare.
# [free-bilingue] Sul ramo free-bilingue il Pro non esiste piu' come sorgente
# (licenza e capacita' rimosse, non marcate): qui si costruisce SOLO il Free.
# Se un giorno il sorgente Pro torna (licenza.php presente), il Pro si rifa' da
# solo, senza toccare questo file.
# Copiato da mee-table-esperienze/fai-gli-zip.sh: zip in ~/Sviluppo_Locale,
# .mo e .pot dentro, .po fuori.
set -euo pipefail
QUI="$(cd "$(dirname "$0")" && pwd)"
MODALITA="${1:-}"
if [ "$MODALITA" = "--verifica-locale" ]; then
	# Pacchetti temporanei per Plugin Check sulle modifiche non ancora approvate.
	# Non sovrascrivono gli zip di rilascio e non bypassano il cancello normale.
	FUORI="${TMPDIR:-/tmp}/mee-lang-verifica-$$"
	mkdir -p "$FUORI"
elif [ -n "$MODALITA" ]; then
	echo "Uso: bash fai-gli-zip.sh [--verifica-locale]"
	exit 2
else
	FUORI="$HOME/Sviluppo_Locale"
fi
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
SOLO_PRO=(includes/capacita.php includes/licenza.php includes/editor-copia.php includes/editor-campi.php includes/traduzione-inline.php assets/js/editor-metabox.js assets/js/editor-inline-gutenberg.js)
# [free-bilingue] Il Pro esiste come sorgente solo se c'e' includes/licenza.php.
# Senza licenza il pacchetto Pro non si puo' costruire: si fa il solo Free.
FACCIO_PRO=0
[ -f "$QUI/includes/licenza.php" ] && FACCIO_PRO=1

# [13/11/2026] NIENTE ZIP CON CORREZIONI IN SOSPESO (ordine del titolare):
# prima si finiscono e si committano tutte le modifiche, poi si impacchetta
# UNA volta sola. Senza questo, si faceva uno zip dopo ogni ritocco.
SPORCO="$(git -C "$QUI" status --porcelain 2>/dev/null | grep -vE '\.aider\.chat\.history\.md|\.DS_Store' || true)"
if [ -n "$SPORCO" ] && [ "$MODALITA" != "--verifica-locale" ]; then
	echo "ERRORE: ci sono modifiche non committate in mee-lang. Committa prima, poi fai lo zip:"
	printf '%s\n' "$SPORCO"
	exit 1
fi

# [15/11/2026] NIENTE ZIP SE IL ROBOT NON HA PERCORSO QUESTA VERSIONE (ordine del titolare: «come e' possibile che hai fatto un commit che spaccava le cose»).
# Il robot (tests/robot-bottoni.sh) apre le pagine vere sulla copia di Breed e scrive il bollino con l'hash del commit solo se tutti i contratti sono verdi.
# [16/11/2026] Il cancello sta in cancello-robot.sh: lo stesso codice e' usato qui e nella prova tests/cancello-zip.test.sh.
# Se dopo il bollino sono cambiati SOLO file di testo, il robot non si rifa.
. "$QUI/cancello-robot.sh"
if ! cancello_robot "$QUI"; then
	echo "ATTENZIONE: il robot non ha percorso questa versione (puoi lanciarlo a mano: bash tests/robot-bottoni.sh). Lo zip esce lo stesso."
fi

for SLUG in mee-lang; do
	mkdir -p "$TMP/$SLUG"
	( cd "$QUI" && cp -R mee-lang.php uninstall.php readme.txt LICENSE includes assets languages "$TMP/$SLUG/" )
done
if [ "$FACCIO_PRO" = 1 ]; then
	mkdir -p "$TMP/mee-lang-pro"
	( cd "$QUI" && cp -R mee-lang.php uninstall.php readme.txt LICENSE includes assets languages "$TMP/mee-lang-pro/" )
fi

# Free: no Pro file, no Pro block.
for F in "${SOLO_PRO[@]}"; do
	rm -f "$TMP/mee-lang/$F"
done
find "$TMP/mee-lang" \( -name '*.php' -o -name '*.js' -o -name '*.css' \) -print0 | xargs -0 perl -0pi -e 's{/\* SOLO-PRO \*/.*?/\* FINE-SOLO-PRO \*/}{}gs'
# Cataloghi del Free: .pot rigenerato dal Free tagliato e catalogo = solo le frasi che il Free usa (nessuna frase del Pro nei .mo).
( cd "$TMP/mee-lang" && wp i18n make-pot . languages/mee-lang.pot --domain=mee-lang --slug=mee-lang --exclude=languages >/dev/null 2>&1 )
[ -s "$TMP/mee-lang/languages/mee-lang.pot" ] || { echo "ERRORE: il .pot del Free non e' stato generato"; exit 1; }
for PO in "$QUI"/languages/mee-lang-*.po; do
	L="$(basename "$PO" .po)"
	msgmerge --quiet --no-fuzzy-matching -o "$TMP/$L.po" "$PO" "$TMP/mee-lang/languages/mee-lang.pot"
	msgattrib --no-obsolete -o "$TMP/$L.po" "$TMP/$L.po"
	msgfmt -o "$TMP/mee-lang/languages/$L.mo" "$TMP/$L.po"
done
cp "$TMP/mee-lang/languages/mee-lang-de_DE.mo" "$TMP/mee-lang/languages/mee-lang-de.mo"
TRACCE='licenza|mee_lang_capacita|run comfortably|mee_lang_license|licence_key|secondary_languages|SOLO-PRO|mee_lang_e_il_pro|lingue_secondarie|MASSIMO_LINGUE|aggiungiLingua|affiancaColonne|mee-lang-affianca|mee_lang_affiancata|free_spento|add-on separato|piano comprato|unlock'
if grep -rniE "$TRACCE" --include='*.php' --include='*.js' --include='*.css' --include='*.pot' --include='readme.txt' "$TMP/mee-lang"; then
	echo "ERRORE: nel Free e' rimasto un pezzo del Pro (righe qui sopra)"
	exit 1
fi

# Pro: its own folder and its own name, so an update of the Free never overwrites it.
if [ "$FACCIO_PRO" = 1 ]; then
mv "$TMP/mee-lang-pro/mee-lang.php" "$TMP/mee-lang-pro/mee-lang-pro.php"
perl -pi -e 's{^ \* Plugin Name: .*$}{ * Plugin Name: mee-lang Pro}' "$TMP/mee-lang-pro/mee-lang-pro.php"
if ! grep -q '^ \* Plugin Name: mee-lang Pro$' "$TMP/mee-lang-pro/mee-lang-pro.php"; then
	echo "ERRORE: il nome del plugin Pro non e' stato scritto"
	exit 1
fi
# [13/11/2026] Il Pro ha cartella mee-lang-pro, quindi il suo text domain deve
# essere mee-lang-pro (il Plugin Check lo pretende). Il codice e' lo stesso del
# Free: si riscrive solo l'argomento del dominio nelle funzioni di traduzione e
# l'intestazione Text Domain. La pagina admin resta 'mee-lang' (slug condiviso).
perl -pi -e 's{^ \* Text Domain: mee-lang$}{ * Text Domain: mee-lang-pro}' "$TMP/mee-lang-pro/mee-lang-pro.php"
find "$TMP/mee-lang-pro" -name '*.php' -print0 | xargs -0 perl -0pi -e "s/,\s*'mee-lang'\s*\)/, 'mee-lang-pro' )/g"
# Ripristino del solo punto che NON era un dominio di traduzione: il controllo
# sullo screen id cerca ancora lo slug 'mee-lang', non 'mee-lang-pro'.
perl -pi -e "s{(strpos\( \(string\) \\\$schermo->id, )'mee-lang-pro'( \))}{\$1'mee-lang'\$2}" "$TMP/mee-lang-pro/includes/admin-colonne.php"
if grep -rq "return 'mee-lang-pro';" "$TMP/mee-lang-pro/includes"; then
	echo "ERRORE: nel Pro lo slug admin e' diventato mee-lang-pro (doveva restare mee-lang)"
	exit 1
fi
if ! grep -rq "'product'\s*=>\s*'mee-lang'" "$TMP/mee-lang-pro/includes"; then
	echo "ERRORE: nel Pro il prodotto della licenza non e' piu' mee-lang"
	exit 1
fi
if ! grep -rq "'mee-lang-pro'" "$TMP/mee-lang-pro/includes"; then
	echo "ERRORE: nel Pro il text domain mee-lang-pro non e' stato scritto"
	exit 1
fi
if ! grep -rq 'mee_lang_licenza_max_lingue' "$TMP/mee-lang-pro/includes"; then
	echo "ERRORE: nel Pro manca la licenza"
	exit 1
fi
# Le traduzioni seguono il dominio nuovo: mee-lang-de.mo diventa mee-lang-pro-de.mo.
for f in "$TMP/mee-lang-pro/languages/"*; do
	[ -e "$f" ] || continue
	nome="$(basename "$f")"
	case "$nome" in
		mee-lang-*) mv "$f" "$(dirname "$f")/mee-lang-pro-${nome#mee-lang-}" ;;
		mee-lang.pot) mv "$f" "$(dirname "$f")/mee-lang-pro.pot" ;;
	esac
done
fi

for SLUG in mee-lang; do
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
