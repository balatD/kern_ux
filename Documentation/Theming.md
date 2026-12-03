# Theming für Kundenprojekte

Ein Kundenprojekt passt Farben, Schrift und Rundungen über die Site-Settings an, ohne
CSS zu schreiben und ohne die Extension zu forken. Grundlage sind KERNs eigene
Design-Tokens (`--kern-*`).

## Die drei Settings

Im Backend unter *Sites → Settings → Design tokens*, oder in `config/sites/<site>/settings.yaml`:

| Setting | Wirkt auf | Typische Tokens |
|---|---|---|
| `kernUx.tokens.shared` | beide Farbschemata | Schrift, Rundung, Abstände, Palettenfarben |
| `kernUx.tokens.light` | helles Schema | semantische Farben |
| `kernUx.tokens.dark` | dunkles Schema | semantische Farben, heller gewählt |

Jeder Eintrag steht in einer Zeile: `--kern-color-action-default: #005a9c`. Erlaubt sind
`--kern-color-*`, `--kern-typography-*` und `--kern-metric-*`. Alles andere wird
ignoriert und im TYPO3-Log als Warnung vermerkt.

## Beispiel

```yaml
kernUx:
  tokens:
    shared:
      - "--kern-typography-font-family-default: 'Open Sans', sans-serif"
      - "--kern-metric-border-radius-default: 0"
    light:
      - "--kern-color-action-default: #005a9c"
      - "--kern-color-action-on-default: #ffffff"
      - "--kern-color-layout-background-default: #ffffff"
      - "--kern-color-layout-text-default: #1a1a1a"
    dark:
      - "--kern-color-action-default: #8ab4f8"
      - "--kern-color-action-on-default: #0b1a2e"
      - "--kern-color-layout-background-default: #0b1a2e"
      - "--kern-color-layout-text-default: #f2f2f2"
```

Eine Marke, die auf Weiß funktioniert, braucht auf Dunkel fast immer einen helleren Wert.
Ohne Eintrag für `dark` bleibt KERNs eigener Dunkelwert, das Dunkel-Thema wird also nie
von einem Hell-Wert überschrieben.

## Welches Token überschreiben

- **Semantisch** (`--kern-color-action-default`, `-layout-text-default`, `-layout-background-default`,
  `-action-on-default`, `-action-visited`, `-action-focus-default`): ändert genau diese Rolle,
  pro Schema. Die `-contextual`-Varianten, die diese Extension verwendet, folgen automatisch.
- **Palette** (`--kern-color-darkblue-700` und so weiter, in `shared`): färbt alles um, was
  KERN aus dieser Palettenstufe ableitet. Das ist der kürzeste Weg zu einem anderen Blauton,
  verlangt aber, die helle und die dunkle Stufe getrennt zu bedenken.
- **Schrift und Rundung** liegen in `shared`. Eine eigene Schrift muss das Projekt selbst
  laden; die Setting `kernUx.assets.includeFonts` steuert nur Fira Sans.

Die komplette Tokenliste steht in `Resources/Public/Vendor/KernUx/kern.css`.

## Kontrast

Wer die Farben ändert, ändert die Barrierefreiheit. Sind beide Seiten eines Paares als
Hex- oder `rgb()`-Wert gesetzt, prüft die Extension das Verhältnis nach WCAG und schreibt
eine Warnung ins Log, wenn es unter dem Mindestwert liegt:

| Paar | Mindestverhältnis |
|---|---|
| Text auf Hintergrund | 4,5 : 1 |
| Aktionsfarbe auf Hintergrund (Links) | 4,5 : 1 |
| Text auf Aktionsfarbe (Buttons) | 4,5 : 1 |
| Fokusrahmen auf Hintergrund | 3 : 1 |

Die Warnung blockiert nichts: das Stylesheet wird trotzdem ausgeliefert. Werte wie
`var(--…)` oder `oklch()` kann die Prüfung nicht lesen und überspringt sie; dort hilft nur
ein axe-Lauf (siehe [Barrierefreiheit](Accessibility.md)).

## Wie es ausgeliefert wird

Aus den Settings entsteht eine Datei `typo3temp/assets/kern-ux/theme-<hash>.css`, die nach
`kern.css` und `kernt3.css` und vor dem Projekt-Stylesheet (`kernUx.assets.projectCss`)
geladen wird. Eine Datei statt eines `<style>`-Blocks, weil sie unter einer strengen
Content Security Policy ohne Nonce auskommt. Der Hash steckt im Namen: eine geänderte
Setting ist eine neue URL, kein Cache muss geleert werden. Ohne Einträge wird nichts
geschrieben und nichts eingebunden.

Die Selektoren spiegeln KERNs eigene (`:root`, `[data-kern-theme=light|dark]`,
`.kern-light`, `.kern-dark`). Das ist nötig: KERN setzt die Farb-Tokens neu auf `<body>`,
ein Override nur auf `:root` würde dort überdeckt.

## Entscheidungen

Siehe [ADR 0002](Decisions/0002-theming-via-site-settings.md).
