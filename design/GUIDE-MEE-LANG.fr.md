# Guide de mee-lang

Pour ceux qui installent le plugin sur leur propre site WordPress. Les éléments du tableau de bord sont écrits entre guillemets tels qu'ils apparaissent réellement dans le plugin.

## 1. Ce qu'il fait

mee-lang traduit le site en plusieurs langues en créant, pour chaque page, une **vraie page WordPress** : même contenu, même éditeur, adresses séparées (`/fr/...`). Ce n'est pas un traducteur "à la volée" qui masque le texte : ce que voient les visiteurs est un vrai article, indexé par Google et modifiable à la main comme n'importe quelle autre page.

Trois éléments qui changent par rapport aux autres plugins :

- la boutique WooCommerce est incluse, même dans la version gratuite (site + une langue) ;
- chaque langue possède son propre titre, description et texte alternatif (alt) pour les photos, avec des balises hreflang et des données structurées pour la recherche ;
- après une importation depuis un autre plugin, mee-lang **vérifie** les traductions et propose des corrections (voir le point 6).

## 2. Installation et premières langues

1. Extensions > Ajouter > Téléverser une extension, choisir le fichier zip, Installer, Activer.
2. Le menu **mee-lang** apparaît. Le premier onglet est **Langues**.
3. Dans "Ajouter une langue", choisissez la langue à ajouter à celle du site et cliquez sur "Ajouter une langue".

La version gratuite couvre la langue du site plus une. Avec la version payante (composant mee-lang Pro), vous pouvez ajouter d'autres langues.

## 3. Les six onglets

- **Langues**: quelles langues sont présentes, laquelle est celle du site, le sélecteur de langues (où l'afficher : menu, bas de page, menu déroulant).
- **Traduire**: le travail. "Créer les copies de tout ce qui manque" prépare une copie brouillon pour chaque page, article et produit ; "Faire traduire le texte par le fournisseur choisi dans les Réglages" traduit (nécessite la clé API du client).
- **Boutique**: les options pour WooCommerce (produits, variantes, catégories, panier, commande, e-mails de commande).
- **SEO**: titre, méta-description et texte alternatif des photos, langue par langue, avec compteurs de caractères.
- **Importer**: à utiliser une seule fois, lors de la transition depuis WPML, Polylang ou un autre plugin (point 7).
- **Réglages**: fournisseur de traduction, clé API, glossaire, sélecteur.

**Règle de base :** la copie traduite est créée **en brouillon**. Le plugin ne publie jamais rien tout seul : la publication intervient après vérification de la page.

## 4. Traduire une page

- Depuis l'onglet **Traduire** pour tout traduire d'un coup (le travail progresse par blocs : vous pouvez même fermer la page, et il reprendra à votre retour).
- Avec "Créer la copie" sur une page unique, puis écrivez la traduction dans l'éditeur normal : sous l'original se trouve la fenêtre de la langue traduite, côte à côte, avec les photos à leur place.
- À la main, sans clé API : la traduction s'écrit dans l'éditeur et ne coûte rien.

## 5. La boutique (WooCommerce)

Les produits traduits sont de vrais produits, liés à l'original :

- **le SKU n'est jamais copié** (WooCommerce exige qu'il soit unique) : il est lu depuis l'original ;
- les prix et la disponibilité sont maintenus synchronisés ; un prix saisi manuellement dans le produit traduit n'est plus modifié ;
- les variantes traduites sont des enfants du produit traduit et ne sont pas dupliquées en refaisant la traduction ;
- les catégories et étiquettes de produits sont traduites en tant que véritables termes de la même taxonomie.

Les libellés de l'interface ("Add to cart", "Availability") sont du texte WooCommerce, pas du contenu : ils se traduisent via le fichier de langue italien de WordPress/WooCommerce, et non avec mee-lang.

## 6. La vérification après l'import ("Corriger ainsi" / "Laisser tel quel")

Après une importation, mee-lang relit les groupes de traduction et signale les anomalies. Chaque problème dispose **d'une phrase explicative** et de deux choix : "Corriger ainsi" et "Laisser tel quel". Tant qu'aucun choix n'est fait, rien n'est modifié.

Les quatre cas :

1. **Mauvais groupe** : "Il y a des pages dans le mauvais groupe ; il est préférable de les déplacer. Voulez-vous que je corrige ?" — typique d'une importation, lorsqu'une page "Reservieren" se retrouve rattachée à l'accueil au lieu de "Réserver".
2. **Langue manquante** : "Il manque une langue dans le groupe de … que les autres groupes possèdent. Voulez-vous que je corrige ?"
3. **Page non traduite** : "La page … semble non traduite : elle affiche la mauvaise langue. Voulez-vous que je corrige ?"
4. **Page avec deux langues** : "La page … contient plusieurs langues (…) : Google exige une seule langue par page. Il est préférable de la séparer en une page par langue." Ici, le bouton est "Créer une page par langue" et les pages sont créées en tant que brouillons.

"Corriger ainsi" réécrit les liens entre les pages (ou crée les brouillons, dans le quatrième cas). Il ne supprime pas l'original et ne publie rien.

## 7. Importer depuis WPML, Polylang et autres

**La première étape est toujours Importer.** S'il n'y a pas encore de langue de traduction, chaque onglet l'indique en haut avec un bouton menant ici : on importe d'abord, puis on traduit et on corrige.

**L'ancien plugin NE s'éteint PAS à l'avance.** WPML (ou Polylang...) reste ALLUMÉ, on installe et active mee-lang, on clique sur **Importer** et on patiente pendant que la barre progresse. À la fin de l'importation, mee-lang désactive WPML de lui-même et active son propre sélecteur. Si WPML est désactivé manuellement avant l'importation, les pages n'ont pas encore la langue de mee-lang et le site affiche toutes les langues ensemble (ce qui s'est produit sur breedartstudios.net le 05/11/2026).

Dans l'onglet **Importer**, mee-lang détecte les plugins présents et affiche "Voyons ce qui serait importé" : nombre de groupes, pages, termes et langues, **avant** d'écrire quoi que ce soit.

- On peut importer depuis : WPML, Polylang, TranslatePress, qTranslate-XT, WPGlobus, Bogo, Falang, Sublanguage, MultilingualPress et les fichiers exportés de Weglot (CSV/XLIFF).
- mee-lang **adopte** les pages déjà traduites au lieu de les recréer : il écrit uniquement ses trois métadonnées. Les sources ne sont jamais supprimées.
- À la fin de l'importation, l'ancien plugin **s'éteint tout seul** (il n'est pas désinstallé).
- En cas de problème, **"Annuler l'importation"** rétablit la situation initiale et réactive l'ancien plugin.
- "Arrêter l'importation" interrompt le travail en cours de route.

## 8. SEO par langue

- Chaque langue possède son adresse et ses balises hreflang, **uniquement pour les langues qui existent réellement** (pas de balises fantômes).
- L'onglet **SEO** gère le titre, la méta-description et l'attribut alt des photos par langue, avec un compteur de caractères ; avec un plugin SEO déjà actif, mee-lang lui transmet ses textes, sans ajouter une seconde méta-description sur la même page.
- Données structurées (JSON-LD) pour indiquer à Google et aux assistants IA quelle page est la traduction de quelle autre.

## 9. Questions fréquentes

**Un abonnement est-il nécessaire ?** Non pour deux langues. Les autres langues nécessitent le composant mee-lang Pro (un site, licence à vie). La clé du fournisseur de traduction appartient au client ou la traduction se fait manuellement.

**Si je désinstalle, est-ce que je perds les traductions ?** Non : ce sont des pages WordPress normales. La désinstallation supprime les paramètres et la clé ; la table de la mémoire de traduction est conservée.

**Le plugin publie-t-il tout seul ?** Jamais.

**Que ne fait-il pas (encore) ?** Les textes contenus dans les thèmes et les plugins (le "gettext") ne sont couverts que pour WooCommerce, et certains contenus de page builders très particuliers peuvent nécessiter une traduction manuelle. Si une page s'ouvre dans la mauvaise langue, le point 6 la signale au lieu de la laisser passer.