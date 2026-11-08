# Leitfaden für mee-lang

Für alle, die das Plugin auf ihrer WordPress-Website installieren. Die Menüpunkte
sind in Anführungszeichen so geschrieben, wie sie tatsächlich im Plugin zu sehen
sind.

## 1. Was es tut

mee-lang übersetzt die Website in mehrere Sprachen, indem für jede Seite eine
**echte WordPress-Seite** erstellt wird: gleiche Inhalte, gleicher Editor,
separate Adressen (`/de/...`). Es ist kein "On-the-fly"-Übersetzer, der den Text
nur versteckt: Was die Besucher sehen, ist ein echter Beitrag, den Google
indexiert und der wie jede andere Seite manuell korrigiert werden kann.

Drei Dinge, die sich im Vergleich zu anderen Plugins unterscheiden:

- Der WooCommerce-Shop ist enthalten, auch im kostenlosen Plan (Website + eine Sprache);
- jede Sprache hat ihre eigenen Titel, Beschreibungen und Alt-Texte für Fotos,
  mit hreflang und strukturierten Daten für die Suche;
- nach einem Import von einem anderen Plugin **überprüft** mee-lang die
  Übersetzungen und schlägt Korrekturen vor (siehe Punkt 6).

## 2. Installation und erste Sprachen

1. Plugin > Installieren > Plugin hochladen, die Zip-Datei auswählen,
   Installieren, Aktivieren.
2. Das Menü **mee-lang** öffnet sich. Der erste Reiter ist **Sprachen**.
3. Unter "Sprache hinzufügen" die Sprache auswählen, die neben der
   Website-Sprache hinzugefügt werden soll, und auf "Sprache hinzufügen" klicken.

Der kostenlose Plan deckt die Website-Sprache plus eine weitere ab. Mit dem
kostenpflichtigen Plan (mee-lang Pro Komponente) können weitere Sprachen
hinzugefügt werden.

## 3. Die sechs Reiter

- **Sprachen**: Welche Sprachen vorhanden sind, welche die Website-Sprache ist,
  der Sprachumschalter (wo er angezeigt werden soll: Menü, Seitenende,
  Dropdown-Menü).
- **Übersetzen**: Die Arbeit. "Kopien von allem erstellen, was fehlt" bereitet
  für jede Seite, jeden Beitrag und jedes Produkt eine Entwurfskopie vor;
  "Text vom in den Einstellungen gewählten Anbieter übersetzen lassen" führt die
  Übersetzung durch (erfordert den API-Schlüssel des Kunden).
- **Shop**: Die Einstellungen für WooCommerce (Produkte, Varianten, Kategorien,
  Warenkorb, Kasse, Bestell-E-Mails).
- **SEO**: Titel, Meta-Beschreibung und Alternativtext der Fotos, sprachspezifisch,
  mit Zeichenzählern.
- **Importieren**: Wird nur einmal verwendet, wenn man von WPML, Polylang oder
  einem anderen Plugin kommt (Punkt 7).
- **Einstellungen**: Übersetzungsanbieter, API-Schlüssel, Glossar, Umschalter.

**Grundregel:** Die übersetzte Kopie wird **als Entwurf** erstellt. Das Plugin
veröffentlicht niemals von selbst etwas: Die Veröffentlichung erfolgt erst,
nachdem die Seite überprüft wurde.

## 4. Eine Seite übersetzen

- Über den Reiter **Übersetzen** für alles auf einmal (die Arbeit erfolgt in
  Blöcken: Sie können die Seite schließen und sie wird fortgesetzt, wenn Sie
  zurückkehren).
- Mit "Kopie erstellen" auf einer einzelnen Seite, danach wird die Übersetzung
  im normalen Editor geschrieben: Unter dem Original befindet sich das Fenster
  für die übersetzte Sprache, nebeneinander, mit den Fotos an ihrem Platz.
- Manuell, ohne API-Schlüssel: Die Übersetzung wird im Editor geschrieben und
  kostet nichts.

## 5. Der Shop (WooCommerce)

Die übersetzten Produkte sind echte Produkte, die mit dem Original verknüpft sind:

- **die SKU wird niemals kopiert** (WooCommerce benötigt sie eindeutig): Sie wird
  vom Original gelesen;
- Preise und Verfügbarkeiten werden synchron gehalten; ein manuell im
  übersetzten Produkt eingetragener Preis wird nicht mehr angetastet;
- übersetzte Varianten sind untergeordnet dem übersetzten Produkt und werden
  nicht durch erneutes Übersetzen dupliziert;
- Produktkategorien und -tags werden als echte Begriffe derselben Taxonomie
  übersetzt.

Die Labels der Benutzeroberfläche ("Add to cart", "Availability") sind
WooCommerce-Texte, nicht Teil des Inhalts: Sie werden über die italienische
Sprachdatei von WordPress/WooCommerce übersetzt, nicht über mee-lang.

## 6. Die Überprüfung nach dem Import ("So korrigieren" / "So lassen")

Nach einem Import liest mee-lang die Übersetzungsgruppen erneut und zeigt an,
was nicht stimmt. Jedes Problem hat **einen Satz, der das Warum erklärt**, und
zwei Optionen: "So korrigieren" und "So lassen". Solange nichts ausgewählt wird,
wird nichts geändert.

Die vier Fälle:

1. **Falsche Gruppe**: "Es gibt Seiten in der falschen Gruppe; es ist ratsam, sie
   zu verschieben. Soll ich korrigieren?" — typisch für den Import, wenn eine
   Seite "Reservieren" an der Startseite hängt statt an "Buchen".
2. **Fehlende Sprache**: "In der Gruppe von … fehlt eine Sprache, die die anderen
   Gruppen haben. Soll ich korrigieren?"
3. **Nicht übersetzte Seite**: "Die Seite … scheint nicht übersetzt zu sein: sie
   zeigt die falsche Sprache. Soll ich korrigieren?"
4. **Seite mit zwei Sprachen**: "Die Seite … enthält mehrere Sprachen (…): Google
   verlangt nur eine Sprache pro Seite. Es ist ratsam, sie in eine Seite pro
   Sprache aufzuteilen." Hier lautet der Button "Eine Seite pro Sprache erstellen"
   und die Seiten werden als Entwurf erstellt.

"So korrigieren" schreibt die Verknüpfungen zwischen den Seiten neu (oder erstellt
im vierten Fall die Entwürfe). Es löscht nicht das Original und veröffentlicht
nichts.

## 7. Importieren von WPML, Polylang und anderen

**Der erste Schritt ist immer Importieren.** Wenn noch keine Übersetzungssprache
vorhanden ist, weist jeder Reiter oben darauf hin, mit einem Button, der hierher
führt: Erst importieren, dann übersetzen und korrigieren.

**Das alte Plugin wird NICHT vorher ausgeschaltet.** WPML (oder Polylang...)
bleibt EINGESCHALTET, mee-lang wird installiert und aktiviert, man drückt auf
**Importieren** und wartet auf den Fortschrittsbalken. Am Ende des Imports
schaltet mee-lang WPML von selbst aus und aktiviert seinen eigenen Umschalter.
Wenn WPML vor dem Import manuell ausgeschaltet wird, haben die Seiten noch nicht
die mee-lang-Sprache und die Website zeigt alle Sprachen zusammen an (passiert
auf breedartstudios.net am 05.11.2026).

Im Reiter **Importieren** erkennt mee-lang die vorhandenen Plugins und zeigt
"Sehen wir uns an, was importiert würde": Anzahl der Gruppen, Seiten, Begriffe
und Sprachen, **bevor** irgendetwas geschrieben wird.

- Es können importiert werden: WPML, Polylang, TranslatePress, qTranslate-XT,
  WPGlobus, Bogo, Falang, Sublanguage, MultilingualPress und die von Weglot
  exportierten Dateien (CSV/XLIFF).
- mee-lang **übernimmt** die bereits übersetzten Seiten, erstellt sie nicht neu:
  Es schreibt nur seine drei Meta-Daten. Die Quellen werden niemals gelöscht.
- Am Ende des Imports **schaltet sich das alte Plugin von selbst aus** (es wird
  nicht deinstalliert).
- Wenn etwas nicht stimmt, setzt **"Import abbrechen"** die Dinge in den
  ursprünglichen Zustand zurück und schaltet das alte Plugin wieder ein.
- "Import stoppen" unterbricht die Arbeit mitten im Prozess.

## 8. SEO nach Sprache
- Jede Sprache hat ihre eigene Adresse und ihre eigenen hreflang-Tags, **nur für Sprachen, die tatsächlich existieren** (keine Geister-Tags).
- Der **SEO**-Reiter enthält Titel, Meta-Beschreibung und Alt-Texte der Bilder pro Sprache, inklusive Zeichenzähler; bei einem bereits aktiven SEO-Plugin übergibt mee-lang diesem seine Texte, ohne eine zweite Meta-Beschreibung auf derselben Seite einzufügen.
- Strukturierte Daten (JSON-LD), um Google und KI-Assistenten mitzuteilen, welche Seite die Übersetzung welcher anderen Seite ist.

## 9. Häufig gestellte Fragen

**Wird ein Abonnement benötigt?** Nein, für zwei Sprachen nicht. Die anderen Sprachen erfordern die Komponente mee-lang Pro (eine Website, lebenslange Lizenz). Der Schlüssel für den Übersetzungsanbieter gehört dem Kunden oder es wird manuell übersetzt.

**Gehen die Übersetzungen bei einer Deinstallation verloren?** Nein: Es handelt sich um normale WordPress-Seiten. Bei der Deinstallation werden die Einstellungen und der Schlüssel gelöscht; die Tabelle des Übersetzungsspeichers bleibt erhalten.

**Veröffentlicht das Plugin automatisch?** Niemals.

**Was macht es (noch) nicht?** Texte, die sich innerhalb von Themes und Plugins befinden (das "gettext"), werden nur für WooCommerce abgedeckt, und einige sehr spezielle Inhalte von Page Buildern müssen möglicherweise manuell übersetzt werden. Wenn sich eine Seite in der falschen Sprache öffnet, meldet Punkt 6 dies, anstatt sie einfach durchzulassen.