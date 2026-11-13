<?php
/* [13/11/2026] Ordine del titolare: la traduzione sta nell'editor NORMALE. Il riquadro non deve avere
   __back_compat_meta_box (nasconde il riquadro nell'editor a blocchi); la lingua mancante non porta
   alla stanza a parte; la funzione morta mee_lang_editor_metabox non c'e' piu'. */
$m = file_get_contents( __DIR__ . '/../includes/editor-metabox.php' );
$c = file_get_contents( __DIR__ . '/../includes/admin-colonne.php' );
$u = file_get_contents( __DIR__ . '/../includes/admin-usabilita.php' );
$ok = true;
foreach ( explode( "\n", $m ) as $r ) { if ( false !== strpos( $r, 'add_meta_box(' ) && false !== strpos( $r, '__back_compat_meta_box' ) ) { $ok = false; echo "ROSSO: riquadro nascosto nell'editor a blocchi\n"; } }
if ( false !== strpos( $c, 'function mee_lang_editor_metabox' ) ) { $ok = false; echo "ROSSO: duplicato morto tornato\n"; }
if ( false !== strpos( $c, 'mee_lang_editor_url( $base_id, $codice' ) || false !== strpos( $u, 'mee_lang_editor_url( $base_id, $codice' ) ) { $ok = false; echo "ROSSO: la lingua mancante apre la stanza a parte\n"; }
if ( false === strpos( $m, "admin_post_mee_lang_crea_e_apri" ) ) { $ok = false; echo "ROSSO: manca la creazione\n"; }
echo $ok ? "TUTTO VERDE: traduzione nell'editor normale\n" : '';
exit( $ok ? 0 : 1 );
