<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'mee_lang_stringa_parole' ) ) {
	/**
	 * Parole comuni per lingua (senza accenti, minuscole): servono solo a scegliere fra le lingue attive.
	 *
	 * @return array codice => parole separate da spazio.
	 */
	function mee_lang_stringa_parole() {
		return array(
			'it' => 'il lo la le gli un uno una di del della dei delle da in con su per tra fra e ed o '
				. 'ma non che chi come dove quando perche si no grazie ciao prego scegli seleziona salva '
				. 'annulla cerca aggiungi modifica elimina chiudi apri tutto tutti nessuno domenica lunedi '
				. 'martedi mercoledi giovedi venerdi sabato gennaio febbraio marzo aprile maggio giugno '
				. 'luglio agosto settembre ottobre novembre dicembre oggi ieri domani ora data nome prezzo '
				. 'carrello pagamento ordine nuovo nuova nuovi nuove articolo articoli pagina pagine dom lun mar mer gio ven sab gen feb apr mag giu lug ago set ott nov dic nessuna categoria categories',
			'en' => 'the a an of to in on at for with and or but not that this these those is are be was '
				. 'were your you my our from by as it its add edit delete save cancel search close open all '
				. 'none select choose read more next previous back home page post posts comment comments '
				. 'login logout sunday monday tuesday wednesday thursday friday saturday january february '
				. 'march april may june july august september october november december today yesterday '
				. 'tomorrow price cart checkout order name date no category categories',
			'de' => 'der die das den dem des ein eine einen und oder aber nicht mit von zu im am auf fur '
				. 'ist sind sie ihr ihre mein unser danke hallo bitte speichern abbrechen suchen '
				. 'hinzufugen bearbeiten loschen schliessen offnen alle keine auswahlen weiter zuruck '
				. 'startseite seite beitrag kommentar anmelden abmelden sonntag montag dienstag mittwoch '
				. 'donnerstag freitag samstag januar februar marz april mai juni juli august september '
				. 'oktober november dezember heute gestern morgen preis warenkorb kasse bestellung name datum',
			'fr' => 'le la les un une des du de et ou mais pas que qui avec sur pour dans par est sont vous '
				. 'votre mon notre merci bonjour enregistrer annuler rechercher ajouter modifier supprimer '
				. 'fermer ouvrir tout tous aucun choisir suivant precedent retour accueil page article '
				. 'commentaire connexion deconnexion dimanche lundi mardi mercredi jeudi vendredi samedi '
				. 'janvier fevrier mars avril mai juin juillet aout septembre octobre novembre decembre '
				. 'aujourd hui hier demain prix panier commande nom date',
			'es' => 'el la los las un una unos unas de del y o pero no que con por para en es son su sus mi '
				. 'nuestro gracias hola guardar cancelar buscar agregar anadir editar eliminar cerrar '
				. 'abrir todo todos ninguno elegir seleccionar siguiente anterior volver inicio pagina '
				. 'entrada comentario acceder salir domingo lunes martes miercoles jueves viernes sabado '
				. 'enero febrero marzo abril mayo junio julio agosto septiembre octubre noviembre '
				. 'diciembre hoy ayer manana precio carrito pedido nombre fecha',
			'nl' => 'de het een en of maar niet dat die dit deze met van voor op in is zijn uw mijn ons '
				. 'bedankt hallo opslaan annuleren zoeken toevoegen bewerken verwijderen sluiten openen '
				. 'alle geen kiezen volgende vorige terug home pagina bericht reactie inloggen uitloggen '
				. 'zondag maandag dinsdag woensdag donderdag vrijdag zaterdag januari februari maart april '
				. 'mei juni juli augustus september oktober november december vandaag gisteren morgen prijs '
				. 'winkelwagen bestelling naam datum',
			'pt' => 'o a os as um uma uns umas de do da dos das e ou mas nao que com por para em e sao seu '
				. 'sua meu nosso obrigado ola salvar cancelar pesquisar adicionar editar excluir fechar '
				. 'abrir tudo todos nenhum escolher selecionar proximo anterior voltar inicio pagina '
				. 'publicacao comentario entrar sair domingo segunda terca quarta quinta sexta sabado '
				. 'janeiro fevereiro marco abril maio junho julho agosto setembro outubro novembro dezembro '
				. 'hoje ontem amanha preco carrinho pedido nome data',
		);
	}
}
