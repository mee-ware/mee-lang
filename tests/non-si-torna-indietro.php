<?php
/**
 * QUELLO CHE FUNZIONAVA NON SI ROMPE.
 *
 * [22/8/2026] «No regression is possible here unless I tell you to regress
 * expressly.» Il titolare l'ha detto dopo aver ritrovato, dentro il lavoro
 * nuovo, un comportamento che gia' andava bene e che era sparito da solo:
 * nella pagina dei locali le schede restavano aperte tutte insieme, e prima
 * se ne apriva una per volta.
 *
 * Una promessa non basta, perche' a rompere e' sempre una modifica fatta
 * pensando ad altro. Qui dentro c'e' una riga per ogni comportamento che il
 * titolare ha chiesto esplicitamente: se una modifica futura lo porta via,
 * questa prova diventa rossa e dice cosa e quando era stato chiesto.
 *
 * Come si aggiunge una voce: si chiede a se stessi «se domani qualcuno
 * riscrive questo pezzo, il titolare se ne accorgerebbe solo usandolo?». Se
 * la risposta e' si', la riga va qui.
 */

$errori = 0;

function meelang_leggi( $percorso ) {
	$f = dirname( __DIR__ ) . '/' . $percorso;
	return is_readable( $f ) ? (string) file_get_contents( $f ) : '';
}

/**
 * @param bool   $condizione  vero = il comportamento c'e' ancora
 * @param string $cosa        cosa deve continuare a succedere
 * @param string $quando      quando e perche' e' stato chiesto
 */
function meelang_regola( $condizione, $cosa, $quando ) {
	global $errori;
	printf( "  %-4s %s\n", $condizione ? 'ok' : 'NO', $cosa );
	if ( ! $condizione ) {
		printf( "       chiesto %s\n", $quando );
		$errori++;
	}
}

$js  = meelang_leggi( 'assets/js/editor-inline-gutenberg.js' );
$php = meelang_leggi( 'includes/admin-colonne.php' );
if ( '' === $js || '' === $php ) {
	echo "NON PROVATO: mancano i file dell'editor\n";
	exit( 1 );
}

/* [27/10/2026] «Quando io clicco su "Edit page", mi deve far vedere l'editor dentro l'editor
   normale del WordPress ... Deve avere il testo originale più sotto un riquadro con la traduzione». */
meelang_regola( false !== strpos( $js, "addFilter('editor.BlockEdit'" ), 'riquadro di traduzione sotto ogni blocco, nell\'editor normale', 'il 27/10/2026' );
meelang_regola( false !== strpos( $js, 'inFila(b.innerBlocks' ), 'anche i blocchi dentro le colonne hanno il riquadro', 'il 27/10/2026' );
meelang_regola( false !== strpos( $js, 'wp.apiFetch({ path: copie[cod].rotta' ), 'il tasto Salva di WordPress salva anche la traduzione', 'il 27/10/2026' );
meelang_regola( false !== strpos( $php, "'copie'         => \$copie" ), 'il riquadro riceve la pagina tradotta vera', 'il 27/10/2026' );
/* [27/10/2026] «La lingua deve apparire, il selettore anche dentro il backend». */
meelang_regola( false !== strpos( $js, "'mee-lang-pannello-traduzione/mee-lang-traduzione'" ), 'pannello lingua con la tendina aperto da solo', 'il 27/10/2026' );

/* [27/10/2026] «voglio la bandiera anche sopra»: bandierina nella barra nera in alto. */
meelang_regola( false !== strpos( $php, "add_action( 'admin_bar_menu', 'mee_lang_admin_barra_bandiera'" ), 'bandierina e altre lingue nella barra nera in alto', 'il 27/10/2026' );

/* [27/10/2026] «Io ero nel bandierino italiano, quindi lassopra deve andare la bandierina italiana». */
meelang_regola( false !== strpos( $js, "voce.textContent = nomeLingua(stato.bersaglio || corrente.codice)" ), 'sull\'originale la bandiera in alto e\' la lingua dei riquadri', 'il 27/10/2026' );

/* [27/10/2026] «perché è sparito l'inglese»: nel menu in alto ci sono tutte le lingue. */
meelang_regola( false === strpos( $php, "if ( \$id <= 0 || \$id === \$post_id ) {\n\t\t\tcontinue;\n\t\t}\n\t\t\$link = get_edit_post_link( \$id, 'raw' );\n\t\tif ( ! \$link )" ), 'nel menu in alto c\'e\' anche la lingua della pagina aperta', 'il 27/10/2026' );

/* [27/10/2026] «risolvi subito il tuo difetto»: se la copia ha una forma diversa, i riquadri non scalano. */
meelang_regola( false !== strpos( $js, 'var stessaForma' ) && false !== strpos( $js, 't[i - 1][j - 1] + pt[i][j]' ), 'abbinamento per allineamento, non per posizione, quando le pagine hanno forma diversa', 'il 27/10/2026' );

exit( $errori > 0 ? 1 : 0 );
