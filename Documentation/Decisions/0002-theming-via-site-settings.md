# ADR 0002: Theming über Token-Overrides in den Site-Settings

Status: vorgeschlagen · Kontext: PR „feat(theme): override KERN tokens from site settings“

## Kontext
Kundenprojekte brauchen eigene Farben, Schrift und Rundung. Bisher blieb nur das
Projekt-Stylesheet (`kernUx.assets.projectCss`): es setzt CSS-Kenntnis voraus, jedes
Projekt erfindet die Selektoren neu, und der Kontrast wird nirgends geprüft.

## Entscheidung
1. **Tokens, keine Klassen.** KERN ist über Custom Properties themebar; die Extension
   überschreibt nur `--kern-color-*`, `--kern-typography-*` und `--kern-metric-*`.
2. **Drei `stringlist`-Settings** (`shared`, `light`, `dark`) statt einer Setting je
   Token. Eine feste Liste von Settings wäre eine zweite Tokenliste, die mit KERN
   auseinanderläuft; die Liste kennt dagegen jedes Token, das KERN je einführt.
3. **Selektoren wie KERN.** Medienabfrage und `[data-kern-theme]` getrennt, weil KERN die
   Tokens auf `<body>` neu setzt. Ein Schema ohne Einträge bleibt bei KERNs Wert.
4. **Datei statt Inline-Style.** `f:asset.css` braucht für Inline-CSS unter CSP ein
   Nonce-Argument, das auf TYPO3 13 `useNonce` und ab 14.2 `csp` heißt. Eine Datei mit
   Inhalts-Hash im Namen ist unabhängig davon und mit `style-src-elem 'self'` bereits
   erlaubt. Verworfen: eigene Route per Middleware (zusätzliche Anfrage, mehr Code).
5. **Validierung statt Vertrauen.** Name per Muster, Wert ohne `; { } < > @ url()`.
   Fehler werden geloggt und der Eintrag ausgelassen, nie geworfen.
6. **Kontrastwarnung, kein Veto.** Bekannte Paare werden nach WCAG gerechnet und im Log
   gemeldet. Die Extension darf eine Markenfarbe nicht verbieten.

## Folgen
- `kernUx.tokens.*` gehören zur stabilen Oberfläche (CLAUDE.md, „Breaking changes“).
- Alte Theme-Dateien bleiben in `typo3temp`, bis dessen Wartung sie entfernt: Sites einer
  Installation teilen das Verzeichnis, eine Site darf nicht die Datei einer anderen löschen.
- Die Prüfung sieht nur literale Farben; `var()` und `oklch()` bleiben ungeprüft.
