# Konfiguration

Alles steht in den Site-Settings unter `kernUx.*` — im Backend unter *Sites → Settings*
oder direkt in `config/sites/<site>/settings.yaml`. Für den Standardfall ist keine
Zeile TypoScript nötig.

## Site

| Setting | Bedeutung | Default |
|---|---|---|
| `kernUx.site.title` | Name der Organisation. Wird im Header gezeigt, wenn kein Logo gesetzt ist, damit der Header nie leer ist | leer |
| `kernUx.site.logo` | `EXT:`- oder absoluter Pfad zum Logo. **Nicht** die Bildwortmarke der Digitalen Dachmarke, außer mit Freigabe | leer |
| `kernUx.site.searchUrl` | Zielseite der Header-Suche. Leer versteckt die Suche samt Mobil-Umschalter | leer |
| `kernUx.site.faviconSvg` | `EXT:`- oder absoluter Pfad. Wo unterstützt die beste Wahl: eine Datei für jede Größe, dazu eine mögliche Dunkel-Variante | leer |
| `kernUx.site.faviconIco` | Trotzdem lohnend: ein Browser, der kein Icon findet, fragt ohnehin `/favicon.ico` an — sonst steht ein 404 pro Seitenaufruf im Log | leer |
| `kernUx.site.appleTouchIcon` | 180×180-PNG für den iOS-Homescreen | leer |
| `kernUx.site.webmanifest` | Pfad zu einer `site.webmanifest`. Nur nötig, wenn die Seite installierbar sein soll | leer |

## Thema

| Setting | Bedeutung | Default |
|---|---|---|
| `kernUx.theme` | `auto`, `light` oder `dark`. `auto` folgt `prefers-color-scheme` | `auto` |

Eigene Farben, Schrift und Rundung stellt man über `kernUx.tokens.*` ein, siehe
[Theming](Theming.md).

Die Farben sind KERNs eigene Tokens, keine zweite Palette. Wie das dunkle Thema
aussieht, zeigen die [Screenshots](Screenshots.md#dunkles-thema).

## Seitenkopf

Das Site-Set setzt `page.meta.viewport` auf `width=device-width, initial-scale=1`.
Erst damit erreicht KERNs 992px-Breakpoint ein Telefon überhaupt: ohne die Zeile
bleibt der Layout-Viewport beim Desktop-Standard von ~980px, die Seite wird nur
verkleinert statt umgebrochen — WCAG 1.4.10 (Reflow) verlangt das Umbrechen.
Wer `page.meta` im eigenen TypoScript überschreibt, muss die Zeile mitnehmen und darf
weder `maximum-scale` noch `user-scalable=no` ergänzen — beides verletzt WCAG 1.4.4.

## Assets

| Setting | Bedeutung | Default |
|---|---|---|
| `kernUx.assets.basePath` | Wohin `kern-ux:assets:install` geschrieben hat. Umbiegen, um die Dateien aus einem projekteigenen Ort zu liefern | `EXT:kern_ux/Resources/Public/Vendor/KernUx/` |
| `kernUx.assets.includeCss` | Nur abschalten, wenn das Projekt `kern.css` in seinen eigenen Build bündelt | `true` |
| `kernUx.assets.includeFonts` | Fira Sans, KERNs Hausschrift. Nur abschalten, wenn das Projekt sie selbst hostet — KERN sieht ohne sie falsch aus | `true` |
| `kernUx.assets.includeNotoSans` | Optionale Zweitschrift, die KERN nur für bestimmte Inhalte braucht | `false` |
| `kernUx.assets.projectCss` | `EXT:`- oder absoluter Pfad zum eigenen Stylesheet des Projekts. Wird nach `kernt3.css` geladen und kann deshalb überschreiben, ohne dass das Set ersetzt werden muss | leer |

## Navigation

Zwei Bänder: Marke und Servicelinks in der ersten Zeile, Hauptnavigation in der zweiten.
Die Servicelinks können ein Symbol tragen — Seitenfeld `tx_kernux_nav_icon`, beschränkt
auf die Icons, die KERN wirklich ausliefert.

| Setting | Bedeutung | Default |
|---|---|---|
| `kernUx.navigation.helpRootPage` | Kinder dieser Seite werden die Hilfsnavigation (Sprachwahl, Leichte Sprache, Gebärdensprache). `0` schaltet sie ab | `0` |
| `kernUx.navigation.footerRootPage` | Jedes Kind wird eine Fußbereichsspalte, dessen Kinder die Links darin. `0` schaltet sie ab | `0` |
| `kernUx.navigation.metaRootPage` | Kinder werden die Rechtszeile: Impressum, Datenschutz, Barrierefreiheitserklärung. `0` schaltet sie ab | `0` |

`kern-ux:demo:install --configure-navigation` schreibt diese drei Werte selbst; siehe
[Installation](Installation.md#demo-inhalte).

### Wie das Flyout aufgeht

Die zweite Menüebene ist ein Panel, das bei **Hover und bei Tastaturfokus** aufgeht,
beides in CSS (`:hover`, `:focus-within`). WCAG 1.4.13 verlangt für Inhalte, die so
erscheinen, zusätzlich *dismissible* — das ist der einzige Grund, aus dem
`navigation.js` hier überhaupt eingreift: Escape schließt das offene Panel, und die
Markierung fällt weg, sobald Zeiger oder Fokus weiterziehen.

Der Menü-Prozessor läuft mit `expandAll = 1`, **jeder** Punkt trägt also seine
Unterpunkte im Markup. Das ist die Voraussetzung dafür, dass sich das Panel überall
öffnet und nicht nur über dem Zweig, in dem der Besucher gerade steht. Der Preis sind
ein paar Kilobyte HTML, die mit der Seite gecacht werden — dafür braucht das Aufklappen
weder JavaScript noch einen Request. Panel und Mobilmenü sind höhenbegrenzt und
scrollen, damit ein Abschnitt mit vielen Seiten nicht unten aus dem Bild läuft.

Die Tiefe ist eine Konfigurationszeile (`levels` am Menü-Prozessor), keine
Template-Grenze — `molecule.navigationList` rendert sich pro Ebene selbst. Der Default
ist 2; drei Ebenen wurden ausprobiert und verworfen, weil ein Abschnitt mit vielen
Seiten den Header unbrauchbar hoch macht.

## Digitale Dachmarke

Die KERN-Kopfzeile („Offizielle Website – Bundesrepublik Deutschland") ist Teil der
Digitalen Dachmarke und **ausschließlich Angeboten von Bund, Ländern und Kommunen
vorbehalten**. Sie ist daher **standardmäßig deaktiviert** und muss bewusst
eingeschaltet werden. Die Bildwortmarke wird nicht mitgeliefert. Freigaben erteilt
`dachmarke@digitalservice.bund.de`.

Dasselbe gilt für die Notizzeile im Fußbereich. Die Struktur ist da — Marke links, Text
daneben, Fördermarke rechts —, aber **weder Bildmarke noch Wortlaut werden
mitgeliefert**: die Marke ist geschützt, der offizielle Text gehört der Dachmarke. Beide
kommen aus Site-Settings, und ohne Text erscheint die Zeile gar nicht:

| Setting | Bedeutung | Default |
|---|---|---|
| `kernUx.dachmarke.kopfzeileEnable` | schaltet die Kopfzeile ein. Nur mit Berechtigung | `false` |
| `kernUx.dachmarke.kopfzeileLabel` | abweichender Wortlaut. Leer heißt: der offizielle | leer |
| `kernUx.dachmarke.noteText` | Wortlaut der Notiz im Fuß. Leer heißt: keine Zeile | leer |
| `kernUx.dachmarke.noteLogo` | Pfad zur Bund/Länder/Kommunen-Marke | leer |
| `kernUx.footer.fundingLogo` | Pfad zu einer Fördermarke, etwa der EU-Flagge | leer |
| `kernUx.footer.fundingLabel` | Alternativtext dazu — benennt das Förderprogramm, nicht das Bild | leer |
| `kernUx.footer.copyright` | Copyright-Zeile als letzte Zeile im Fuß. Leer lässt sie weg | leer |

## Sicherheit

Die Extension bringt eine `Configuration/ContentSecurityPolicies.php` mit, die genau
das erklärt, was ihre eigenen Assets brauchen — und nichts sonst. TYPO3 baut die
Frontend-Policy aus einer leeren auf; ohne diese Datei müsste ein Projekt mit
eingeschaltetem `security.frontend.enforceContentSecurityPolicy` einen blockierten
Request nach dem anderen nachziehen.

Alles darin ist `'self'`, und das ist kein Zufall: die KERN-Distribution wird zur
Installationszeit geholt und von der eigenen Seite ausgeliefert, die Schriften
ebenso, und die beiden Skripte sind Dateien statt Inline-Handler. Es gibt kein CDN und
kein `'unsafe-inline'`, das erklärt werden müsste.

Ausschließlich `Extend`, nie `Reduce`. Eine Distribution darf die Core-Vorgaben
verengen, weil ihr die ganze Seite gehört; eine wiederverwendbare Extension, die
einem Projekt still eine Quelle aus der Policy nimmt, ist ein Fehler — und einer, den
man an der falschen Stelle sucht.

## Rich Text

Das Preset `kern_ux` hat eine schmale Toolbar, weil KERN fast nichts nach Element
gestaltet. Die KERN-Klassen setzt `lib.kernUx.rte` serverseitig — kein Redakteur kann
sie versehentlich entfernen. Ohne `typo3/cms-rte-ckeditor` fallen RTE-Felder auf ein
schlichtes Textarea zurück.

Die Typografie liegt in zwei Dateien mit denselben Regeln: `rte.css` für die
gerenderte Seite, gebunden an den Wrapper `.kernt3-rte`, und `rte-editor.css` für die
Bearbeitungsansicht. Getrennt, weil CKEditor jeder Regel aus `contentsCss` selbst
`#<id> .ck-content` voranstellt — ein Selektor, der `.ck-content` schon nennt, greift
danach nie. Wer die Typografie überschreibt, fasst also beide Dateien an.

Überschriften im Rich Text nutzen KERNs eigene Überschriften-Skala, damit derselbe
Rang zweimal gleich aussieht: `h2` entspricht `large` — der Default des
Überschriften-Elements —, `h3` entspricht `medium`, `h4` entspricht `small`.

`rte-editor.css` setzt bewusst **keine Farben**. kern.css ist im Backend nicht geladen,
jeder KERN-Farbwert fiele dort auf seinen hellen Literalwert zurück — im dunklen
Backend-Schema also dunkle Schrift auf dunklem Grund. Die Farben kommen aus dem
Backend selbst: `contents.css` des Cores setzt sie in TYPO3 14 nach Farbschema und
hält die Fläche in TYPO3 13 hell.

## Component-Galerie

`kernUx.styleguide.enable` und `kernUx.styleguide.path` steuern die Galerie. Weil dort
noch eine Bedingung für den Kontext `Production` hängt, steht das bei den
[Components](Components.md#component-galerie).
