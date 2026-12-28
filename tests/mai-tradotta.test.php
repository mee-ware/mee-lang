<?php
if ( ! function_exists( 'wp_strip_all_tags' ) ) { function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); } }
/* [13/11/2026] "To translate" vs "Up to date": una virgola cambiata non e' una traduzione, e una copia
   appena creata dal trattino rosso (clone dell'originale) non e' mai "Up to date". Le funzioni si
   estraggono dal file vero (WordPress non si carica). */
define( 'ABSPATH', __DIR__ . '/' );
$sorgente = file_get_contents( __DIR__ . '/../includes/admin-colonne.php' );
$a = strpos( $sorgente, "if ( ! function_exists( 'mee_lang_admin_testo_normalizzato' ) )" );
$b = strpos( $sorgente, "\n}\n", strpos( $sorgente, "\$cache[ \$copia_id . '-' . \$base_id ] = \$r;" ) );
$b += 3;
eval( substr( $sorgente, $a, $b - $a ) );
$GLOBALS['p'] = array();
function get_post( $id ) { return $GLOBALS['p'][ $id ] ?? null; }
function P( $id, $t, $c ) { $GLOBALS['p'][ $id ] = (object) array( 'ID' => $id, 'post_title' => $t, 'post_content' => $c ); }
$ko = 0;
function chk( $nome, $atteso, $reale ) { global $ko; if ( $atteso !== $reale ) { $ko++; echo "ROSSO: $nome\n"; } }
$en = 'Welcome to our restaurant. We serve fresh pasta, local wine and desserts every day of the week, with a view on the sea.';
P( 1, 'Home', "<p>$en</p>" );
P( 2, 'Home', "<p>$en</p>" );                       /* clone appena creato dal trattino rosso */
P( 3, 'Home', '<p>' . str_replace( 'restaurant.', 'restaurant,', $en ) . '</p>' ); /* una virgola */
P( 4, 'Casa', '<p>Benvenuti nel nostro ristorante. Serviamo pasta fresca, vino locale e dolci ogni giorno della settimana, con vista sul mare.</p>' );
chk( 'clone = da tradurre', true, mee_lang_admin_mai_tradotta( 2, 1 ) );
chk( 'una virgola = da tradurre', true, mee_lang_admin_mai_tradotta( 3, 1 ) );
chk( 'traduzione vera = aggiornata', false, mee_lang_admin_mai_tradotta( 4, 1 ) );
echo $ko ? "ROSSO\n" : "TUTTO VERDE: mai_tradotta (clone, virgola, traduzione vera)\n";
exit( $ko ? 1 : 0 );
