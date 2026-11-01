Modifica SOLO la funzione mee_lang_url_trova in includes/url.php. NON TRADURRE L'ITALIANO: commenti e nomi restano identici.

Difetto: per un prodotto WooCommerce l'indirizzo e' "/it/shop/<slug>/", quindi $percorso arriva come "shop/<slug>". mee_lang_url_cerca cerca lo slug intero e restituisce 0 (404). Con il solo "<slug>" restituisce l'ID giusto.

Correzione: subito dopo il blocco `if ( '' === $percorso ) { return 0; }` aggiungi esattamente:

		/* Prodotti e tipi con prefisso ("shop/slug"): conta l'ultima parte. */
		if ( false !== strpos( $percorso, '/' ) ) {
			$parti    = explode( '/', $percorso );
			$percorso = (string) end( $parti );
		}

Nient'altro. Un solo blocco SEARCH/REPLACE corto.
