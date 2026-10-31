#!/bin/bash
# Beam a pezzi piccoli (consiglio DeepSeek 31/10): un file per chiamata, uscita 5000, una chiamata alla volta.
cd ~/Sviluppo_Locale/mee-lang || exit 1
D=design/dibattito-debug-totale-2026-10-31/beam-a-pezzi
for f in includes/import.php includes/lettori.php includes/lettori-wpml.php includes/lettori-polylang.php includes/lettori-translatepress.php includes/lettori-wpglobus.php includes/lettori-qtranslatex.php includes/selettore.php includes/url.php includes/woocommerce.php includes/elenchi.php includes/admin-colonne.php assets/js/editor-inline-gutenberg.js; do
  n=$(basename "$f" | sed 's/\.[a-z]*$//')
  mkdir -p "$D/$n"
  echo "== $(date '+%H:%M:%S') $f"
  python3 -u ~/Sviluppo_Locale/strumenti/dibattito.py --fornitore ollama --cartella . --schemi "$f" \
    --prompt "$D/utente.md" --sistema "$D/sistema.md" --max-uscita 5000 --fuori "$D/$n" --modelli 'beam=beam' 2>&1 | grep -v '^Adesso'
done
echo "== $(date '+%H:%M:%S') FINITO"
