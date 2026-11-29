<?php
/**
 * Arbitro: NESSUN file PHP del plugin scrive caratteri prima di `<?php`.
 *
 * Il 2/11/2026 la copia di prova di Breed stampava «REPLACED» in cima a OGNI
 * pagina: `includes/admin-usabilita.php` era stato salvato con la parola
 * `REPLACED` davanti a `<?php` (fuori dal PHP, quindi output puro) e il commit
 * l'aveva portata dentro. In un sito vero quell'output arriva prima degli
 * header: `headers already sent`, redirect rotti, cookie che non si scrivono,
 * e la pagina sembra "strana" senza un errore che lo dica. In CLI non si vede
 * niente, per questo le altre prove non l'avevano preso.
 *
 * Il rimedio e' un controllo, non la memoria: qui si apre ogni .php del plugin
 * e si pretende che cominci con `<?php`. Anche un BOM UTF-8 e' output (tre
 * byte invisibili che saltano fuori prima del doctype) e vale come errore.
 *
 * Le cartelle di prova (_tmp-*) e .git si saltano: dentro c'e' un WordPress
 * intero, non e' roba del plugin.
 */

$radice  = dirname( __DIR__ );
$ko      = 0;
$contati = 0;

$escludi = array( '_tmp', '.git', 'node_modules', 'vendor' );
$escludi_percorso = array( 'tests/solo-pro' );

$vai = function ( $cartella ) use ( &$vai, &$ko, &$contati, $escludi, $escludi_percorso, $radice ) {
	foreach ( scandir( $cartella ) as $voce ) {
		if ( '.' === $voce || '..' === $voce ) {
			continue;
		}
		$percorso = $cartella . '/' . $voce;

		// Calcola percorso relativo
		$relativo = substr( $percorso, strlen( $radice ) + 1 );

		if ( is_dir( $percorso ) ) {
			// Salta se il nome della cartella inizia con una delle escluse
			$esclusa = false;
			foreach ( $escludi as $fuori ) {
				if ( 0 === strpos( $voce, $fuori ) ) {
					$esclusa = true;
					break;
				}
			}
			// Salta se il percorso relativo contiene una delle cartelle escluse per percorso
			if ( ! $esclusa ) {
				foreach ( $escludi_percorso as $fuori ) {
					if ( false !== strpos( $relativo, $fuori . '/' ) || 0 === strpos( $relativo, $fuori ) ) {
						$esclusa = true;
						break;
					}
				}
			}
			if ( $esclusa ) {
				continue;
			}
			$vai( $percorso );
			continue;
		}

		if ( '.php' !== substr( $voce, -4 ) ) {
			continue;
		}

		$contati++;
		$inizio = (string) file_get_contents( $percorso, false, null, 0, 5 );

		if ( "<?php" !== $inizio ) {
			$primi = (string) file_get_contents( $percorso, false, null, 0, 40 );
			$primi = preg_replace( '/[^\x20-\x7E]/', '?', $primi );
			echo "  NO   " . substr( $percorso, strlen( $radice ) + 1 ) . " non comincia con <?php (comincia con: " . $primi . ")\n";
			$ko++;
		}
	}
};

$vai( $radice );

if ( 0 === $ko ) {
	echo "  ok   nessun file scrive prima di <?php ($contati file controllati)\n";
}

echo 0 === $ko ? "TUTTO VERDE\n" : "$ko prove ROSSE\n";
exit( 0 === $ko ? 0 : 1 );
