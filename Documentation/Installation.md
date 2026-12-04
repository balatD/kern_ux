# Installation

## Paket und Assets

Das Paket liegt auf [Packagist](https://packagist.org/packages/balatd/kern-ux).
Veröffentlicht ist bisher nur eine Vorabversion, deshalb braucht Composer die
Stabilitätsangabe `@beta` — ein Projekt mit dem üblichen `minimum-stability: stable`
findet das Paket sonst nicht:

```bash
composer require balatd/kern-ux:^1.0@beta
vendor/bin/typo3 extension:setup
```

Sobald eine stabile Version getaggt ist, genügt `composer require balatd/kern-ux`.

Danach die KERN-Assets holen:

```bash
vendor/bin/typo3 kern-ux:assets:install
```

**Dieser Schritt ist erforderlich.** Die KERN-Distribution wird bewusst *nicht*
mitgeliefert (siehe [THIRD-PARTY.md](../THIRD-PARTY.md)). Das Kommando lädt eine
festgepinnte, per SHA-512 geprüfte Version von `@kern-ux/native` nach
`Resources/Public/Vendor/KernUx/` — einmalig zur Installationszeit. Zur Laufzeit
werden **keine** Fremd-Requests ausgeführt und kein CDN eingebunden: Behördenseiten
können externe Requests in der Regel nicht abnehmen.

Das Verzeichnis ist nicht eingecheckt, der Schritt gehört also in jedes Deployment.

### Im Deployment

Das Zielverzeichnis liegt im Paket unter `vendor/`. Jedes `composer install` auf frischem
Stand und jedes Update dieses Pakets entpackt es neu, und die KERN-Dateien sind weg. Die
Seite liefert dann weiter `200`, nur ohne `kern.min.css` und Schriften — ungestylt, ohne
Fehler und ohne Logeintrag. Am sichersten hängt der Schritt deshalb an Composer selbst,
in der `composer.json` des Projekts:

```json
"scripts": {
    "post-install-cmd": ["@php vendor/bin/typo3 kern-ux:assets:install"],
    "post-update-cmd": ["@php vendor/bin/typo3 kern-ux:assets:install"]
}
```

Das Kommando braucht weder Datenbank noch `settings.php`, läuft also auch in einem
Build-Schritt ohne laufende Instanz. Es braucht aber Zugriff auf `registry.npmjs.org`.
Ist die gepinnte Version schon da, lädt es nichts erneut.

## Site Set

In der Site das Set **KERN UX-Standard** auswählen. Damit stehen Seiten-Templates,
Backend-Layouts, das RTE-Preset und die `kernUx.*`-Settings bereit; für den
Standardfall ist danach keine Zeile TypoScript nötig. Was sich einstellen lässt, steht
in der [Konfiguration](Configuration.md).

## Demo-Inhalte

Zum Ansehen und Prüfen gibt es einen Seitenbaum auf Kommando:

```bash
vendor/bin/typo3 kern-ux:demo:install --configure-navigation
```

Das legt 94 Seiten und 130 Inhaltselemente an: vier Beispielseiten, wie sie in einer
Verwaltung vorkommen, und **eine Seite je Inhaltstyp**, damit sich jedes Element
einzeln prüfen lässt. Dazu die drei Navigationsbäume für Hilfs-, Fußbereichs- und
Rechtsnavigation — ohne die bleiben diese Menüs abgeschaltet und der Seitenrahmen ist
nie vollständig zu sehen. Deren Wurzelseiten stehen auf „nicht im Menü": eine Seite,
die ein Menü speist, gehört nicht selbst in eines. So sieht der Baum aus in den
[Screenshots](Screenshots.md).

Ist `georgringer/news` installiert, kommt unter „Rathaus und Politik" der Bereich
„Aktuelles" dazu: sieben Meldungen mit Kategorien, Schlagworten, Bildern, Downloads und
Links, eine Listenseite mit Filter, Themen, Schlagworten und Archiv sowie Detail- und
Suchseite. Unter „Beispielseiten" zeigt „Meldungen einbinden" die Plugins mitten in einer
Inhaltsseite. Ist `b13/container` installiert, zeigt „Elemente" → „Spaltenlayouts" alle
fünf Spaltenlayouts. Ohne die beiden Pakete bleibt der Baum, wie er ist.

| Option | Wirkung |
|---|---|
| `--force` | löscht einen früher installierten Demo-Baum vorher, statt einen zweiten daneben zu legen |
| `--configure-navigation` | schreibt die drei Navigations-Seiten in die `settings.yaml` der Site |
| `--site=<id>` | nötig, wenn mehr als eine Site existiert |

Alles liegt unter der Seite „KERN UX Demo" und ist über `--force` jederzeit wieder weg.
Die neun Beispieldateien (Bilder, PDF, Audio, Untertitel) werden erzeugt, nicht
mitgeliefert: so bleibt kein Binärmaterial im Repository, und die Demo nutzt trotzdem
echte FAL-Referenzen mit echter Bildverarbeitung.

Der Inhalt ist deutsch, weil das die Sprache der Verwaltungen ist, für die KERN
gemacht ist — und weil die deutschen Übersetzungen sonst nur von Tests berührt werden.

## Bekannte Falle: die Startseite von `typo3 setup`

`typo3 setup` legt eine Willkommensseite an, deren TypoScript **alles überschreibt,
was ein Site Set liefert** — und zwar in beiden Majors unterschiedlich:

| TYPO3 | Was angelegt wird | Wirkung |
|---|---|---|
| 13.4 | `sys_template`-Datensatz mit `clear = 3` | löscht Konstanten *und* Setup aus allen Site Sets |
| 14.3 | `config/sites/<id>/setup.typoscript` | lädt *nach* den Sets und überschreibt `page.10` |

Solange das steht, rendert die Seite TYPO3s Standardausgabe und nicht dieses
Sitepackage. Vor dem ersten Seitenaufruf entfernen:

```bash
# TYPO3 14
rm -f config/sites/<site>/setup.typoscript
# TYPO3 13: den sys_template-Datensatz auf der Startseite löschen
```

Unter 13 reicht es nicht, nur die Haken bei „Clear" zu entfernen: das Setup des
Datensatzes setzt `page.10` selbst und überschreibt das Set damit weiterhin.

## Optionale Extensions

`typo3/cms-form`, `typo3/cms-felogin` und `georgringer/news` sind optionale
Abhängigkeiten und zugleich optionale Set-Abhängigkeiten: ist eine installiert, bringt
das Set ihre KERN-Templates mit; ist sie es nicht, passiert nichts. Für
`typo3/cms-rte-ckeditor` gilt dasselbe, dort geht es um das RTE-Preset.

> [!NOTE]
> Die Beschriftungen von `felogin` — „Benutzername", „Passwort", „Anmelden" — gehören
> `felogin`, nicht dieser Extension. Der Core liefert nur die englische Quelle mit; die
> deutschen Fassungen kommen vom TYPO3-Übersetzungsserver. Auf einer frischen
> Installation steht das Anmeldeformular deshalb auf Englisch, obwohl die Site deutsch
> ist. Einmal `vendor/bin/typo3 language:update de` behebt das. Damit das Kommando die
> Sprache annimmt, muss sie registriert sein: unter TYPO3 14 in
> `$GLOBALS['TYPO3_CONF_VARS']['LANG']['availableLocales']`, unter 13 in
> `$GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['lang']['availableLanguages']`. Im Backend
> erledigt das „Wartung → Sprachpakete verwalten".

## Mit und ohne `fluid_styled_content`

Diese Extension ersetzt FSC und liefert deshalb `lib.contentElement` selbst mit. Ohne
diese Definition rendert *jedes* Extbase-Plugin — auch das Formular-Plugin — als
leerer String, ohne Fehler.

FSC darf trotzdem installiert bleiben. Die Base-Distribution bringt es mit, und unter
TYPO3 14 trägt `typo3 setup` seine Sets schon in die Site ein. Ist FSC installiert, lädt
das KERN-Set **nach** dessen Set — auch dann, wenn die Site FSC gar nicht ausgewählt
hat. Dann gilt:

- Plugins, `shortcut` und die Menü-Elemente rendert dieses Set, in KERN-Markup.
- Bestehende Datensätze der Core-Typen, die der Assistent ausblendet (`text`,
  `textmedia`, `header` …), rendert weiter FSC. Eine Site, die auf KERN umzieht, bleibt
  so lesbar, bis ihre Inhalte umgestellt sind.

Das Set `typo3/fluid-styled-content-css` bringt nur FSCs eigenes Stylesheet und kann aus
der Site entfernt werden. Wer gar kein FSC-Rendering will, entfernt das Paket
(`composer remove typo3/cms-fluid-styled-content`); ausgeblendete Core-Typen rendern dann
nichts mehr.

Die klassischen Inhaltselemente kommen allerdings nicht aus FSC, sondern aus
`EXT:frontend` selbst — sie stehen also unabhängig davon im Assistenten. Welche das Set
rendert und welche es ausblendet, steht unter
[Content Blocks](ContentBlocks.md#die-core-elemente).
