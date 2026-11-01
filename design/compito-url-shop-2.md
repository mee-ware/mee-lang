Modifica SOLO includes/url.php, funzione mee_lang_url_trova. NON TRADURRE L'ITALIANO.

Il blocco che taglia $percorso all'ultima parte va usato solo come RIPIEGO: prima si cerca il percorso intero, se dà 0 si riprova con l'ultima parte. Altrimenti una pagina figlia "chi-siamo/team" potrebbe aprire un'altra pagina "team".

Sostituisci questo blocco:

		/* Prodotti e tipi con prefisso ("shop/slug"): conta l'ultima parte. */
		if ( false !== strpos( $percorso, '/' ) ) {
			$parti    = explode( '/', $percorso );
			$percorso = (string) end( $parti );
		}

con niente (cancellalo). Poi, subito prima della riga finale `return 0;` della funzione (l'ultima, dopo il blocco "3: la pagina nella lingua di partenza"), aggiungi:

		/* Ripiego per prodotti e tipi con prefisso ("shop/slug"): l'ultima parte. */
		if ( false !== strpos( $percorso, '/' ) ) {
			$parti = explode( '/', $percorso );
			return mee_lang_url_trova( (string) end( $parti ), $lingua );
		}

Due blocchi SEARCH/REPLACE corti, nient'altro.
