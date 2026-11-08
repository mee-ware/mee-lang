# Handleiding voor mee-lang

Voor wie de plugin op zijn WordPress-website installeert. De opties in het paneel staan
tussen aanhalingstekens zoals ze daadwerkelijk in de plugin te zien zijn.

## 1. Wat het doet

mee-lang vertaalt de website in meerdere talen door voor elke pagina een **echte
WordPress-pagina** te maken: dezelfde inhoud, dezelfde editor, afzonderlijke URL's (`/nl/...`).
Het is geen "on-the-fly" vertaler die de tekst verbergt: wat bezoekers zien is een
echt bericht dat door Google wordt geïndexeerd en dat net als elke andere pagina met
de hand kan worden gecorrigeerd.

Drie dingen die anders zijn dan bij andere plugins:

- de WooCommerce-webshop is inbegrepen, zelfs in het gratis abonnement (website + één taal);
- elke taal heeft zijn eigen titel, beschrijving en foto-alt-tekst, met hreflang en
  gestructureerde gegevens voor zoekmachines;
- na een import vanuit een andere plugin **controleert** mee-lang de vertalingen en
  stelt correcties voor (zie punt 6).

## 2. Installatie en eerste talen

1. Plugin > Nieuwe toevoegen > Plugin uploaden, kies de zip, Installeren, Activeren.
2. Het menu **mee-lang** verschijnt. Het eerste tabblad is **Talen**.
3. Kies bij "Taal toevoegen" de taal die naast de sitetaal moet komen en
   klik op "Taal toevoegen".

Het gratis abonnement dekt de sitetaal plus één extra taal. Met het betaalde
abonnement (de mee-lang Pro-component) kun je andere talen toevoegen.

## 3. De zes tabbladen

- **Talen**: welke talen er zijn, welke de sitetaal is, de taalselector
  (waar deze te tonen: menu, onderaan de pagina, vervolgkeuzelijst).
- **Vertaal**: het werk. "Maak kopieën van alles wat ontbreekt" bereidt een
  kladversie voor elke pagina, elk bericht en elk product voor; "Laat de tekst vertalen door de gekozen leverancier in de Instellingen" vertaalt (hiervoor is de API-sleutel van de klant vereist).
- **Webshop**: de keuzes voor WooCommerce (producten, varianten, categorieën, winkelmand,
  afrekenen, bestel-e-mails).
- **SEO**: titel, metabeschrijving en alternatieve tekst van foto's, taal voor
  taal, met tekentellers.
- **Importeer**: wordt eenmalig gebruikt wanneer je komt vanaf WPML, Polylang of een andere
  plugin (punt 7).
- **Instellingen**: vertaalprovider, API-sleutel, woordenlijst, selector.

**Basisregel:** de vertaalde kopie wordt als **klad** aangemaakt. De plugin publiceert
nooit zomaar iets zelf: het wordt pas gepubliceerd nadat je de pagina hebt bekeken.

## 4. Een pagina vertalen

- Vanuit het tabblad **Vertaal** om alles in één keer te doen (het werk gaat in blokken door:
  je kunt de pagina zelfs sluiten, en het gaat verder wanneer je terugkeert).
- Met "Kopie maken" op een enkele pagina, waarna je de vertaling schrijft
  in de normale editor: onder het origineel bevindt zich het venster van de vertaalde taal,
  ernaast, met de foto's op hun plaats.
- Met de hand, zonder API-sleutel: de vertaling wordt in de editor geschreven en kost niets.

## 5. De webshop (WooCommerce)

De vertaalde producten zijn echte producten, gekoppeld aan het origineel:

- **de SKU wordt nooit gekopieerd** (WooCommerce wil dat deze uniek is): deze wordt gelezen
  van het origineel;
- prijzen en beschikbaarheid worden synchroon gehouden; een handmatig geschreven prijs in het
  vertaalde product wordt niet meer gewijzigd;
- de vertaalde varianten zijn kindproducten van het vertaalde product en worden niet gedupliceerd
  door de vertaling opnieuw te doen;
- productcategorieën en -tags worden vertaald als echte termen van dezelfde
  taxonomie.

De interfacelabels ("Add to cart", "Availability") zijn WooCommerce-tekst, geen inhoud:
ze worden vertaald via het Italiaanse taalbestand van WordPress/WooCommerce, niet via mee-lang.

## 6. De controle na de import ("Corrigeer zo" / "Laat zoals het is")

Na een import leest mee-lang de vertaalgroepen opnieuw door en toont wat er niet klopt.
Elk probleem heeft **een zin die uitlegt waarom** en twee keuzes: "Corrigeer zo"
en "Laat zoals het is". Zolang er geen keuze wordt gemaakt, wordt er niets aangeraakt.

De vier gevallen:

1. **Verkeerde groep**: "Er zijn pagina's in de verkeerde groep; het is beter om ze te verplaatsen.
   Wil je dat ik dit corrigeer?" — typisch voor de import, wanneer een pagina "Reservieren" gekoppeld
   raakt aan de Home in plaats van aan "Reserveren".
2. **Ontbrekende taal**: "In de groep van … ontbreken een taal die de andere groepen
   wel hebben. Wil je dat ik dit corrigeer?"
3. **Niet-vertaalde pagina**: "De pagina … lijkt niet vertoond te worden in de vertaling: toont de verkeerde
   taal. Wil je dat ik dit corrigeer?"
4. **Pagina met twee talen**: "De pagina … bevat meerdere talen (…): Google vraagt
   om slechts één taal per pagina. Het is beter om deze te splitsen in een pagina per taal." Hier is de
   knop "Maak een pagina per taal" en de pagina's worden als klad aangemaakt.

"Corrigeer zo" herschrijft de links tussen de pagina's (of maakt de kladversies aan, in het vierde
geval). Het verwijdert het origineel niet en publiceert niets.

## 7. Importeren vanuit WPML, Polylang en anderen

**De eerste stap is altijd Importeer.** Als er nog geen vertalingstaal is, geeft elk tabblad dit bovenaan aan, met de knop die hierheen leidt: eerst importeren, dan vertalen en corrigeren.

**De oude plugin wordt NIET vooraf uitgeschakeld.** WPML (of Polylang...) blijft AAN,
je installeert en activeert mee-lang, drukt op **Importeer** en wacht tot de balk klaar is.
Aan het einde van de import schakelt mee-lang WPML zelf uit en activeert zijn eigen selector. Als WPML
handmatig wordt uitgeschakeld vóór de import, hebben de pagina's nog niet de taal van mee-lang
en toont de website alle talen tegelijk (gebeurd op breedartstudios.net op 5-11-2026).

In het tabblad **Importeer** herkent mee-lang de aanwezige plugins en toont
"Laten we kijken wat er geïmporteerd zou worden": aantal groepen, pagina's, termen en talen, **voordat**
er ook maar iets wordt geschreven.

- Je kunt importeren: WPML, Polylang, TranslatePress, qTranslate-XT, WPGlobus,
  Bogo, Falang, Sublanguage, MultilingualPress en de geëxporteerde bestanden van Weglot
  (CSV/XLIFF).
- mee-lang **adopteert** de reeds vertaalde pagina's, het maakt ze niet opnieuw aan: het schrijft alleen zijn drie
  meta's. De bronnen worden nooit verwijderd.
- Aan het einde van de import **schakelt de oude plugin zichzelf uit** (de-installeert niet).
- Als er iets misgaat, zet **"Import annuleren"** de boel terug zoals het was en
  schakelt de oude plugin weer in.
- "Stop import" onderbreekt het werk halverwege.

## 8. SEO per taal
- Elke taal heeft zijn eigen adres en hreflang-tags, **alleen voor talen die
  echt bestaan** (geen spooktags).
- Het tabblad **SEO** bevat titel, metabeschrijving en alt-teksten van foto's per taal,
  met tekensteller; met een reeds actieve mee-lang SEO-plugin worden de teksten
  doorgegeven, zonder een tweede metabeschrijving op dezelfde pagina te plaatsen.
- Gestructureerde gegevens (JSON-LD) om Google en AI-assistenten te vertellen
  welke pagina de vertaling is van welke.

## 9. Veelgestelde vragen

**Is een abonnement nodig?** Nee voor twee talen. De andere talen vereisen de
mee-lang Pro-component (één site, levenslange licentie). De sleutel van de
vertaalprovider is van de klant of wordt handmatig vertaald.

**Als ik deactiveer, verlies ik dan de vertalingen?** Nee: het zijn normale
WordPress-pagina's. Bij deactivering worden de instellingen en de sleutel
verwijderd; de vertaalgeheugentabel blijft bestaan.

**Publiceert de plugin vanzelf?** Nooit.

**Wat doet het (nog) niet?** Teksten die in thema's en plugins staan (de
"gettext") worden alleen voor WooCommerce gedekt, en sommige zeer specifieke
pagebuilder-inhoud kan handmatige vertaling vereisen. Als een pagina in de
verkeerde taal wordt geopend, meldt punt 6 dit in plaats van het te laten
passeren.