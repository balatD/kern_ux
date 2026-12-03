# Container-Layouts

Fünf Spaltenlayouts für [`b13/container`](https://github.com/b13/container). Sie stehen
im Wizard unter der Gruppe „KERN“ und rendern auf KERNs 12-Spalten-Raster
(`kern-grid`, `kern-col-N-lg`).

| Layout | CType | Aufteilung ab `lg` |
|---|---|---|
| Zwei Spalten (1:1) | `kernux_container_2col_50_50` | 6 / 6 |
| Zwei Spalten (2:1) | `kernux_container_2col_66_33` | 8 / 4 |
| Zwei Spalten (1:2) | `kernux_container_2col_33_66` | 4 / 8 |
| Drei Spalten | `kernux_container_3col` | 4 / 4 / 4 |
| Vier Spalten | `kernux_container_4col` | 3 / 3 / 3 / 3 (auf `md` zwei mal zwei) |

Unterhalb von `lg` stehen die Spalten untereinander.

## Installation

`b13/container` ist **optional**. Ohne das Paket registriert die Extension keine
Container-CTypes und verhält sich wie bisher.

```bash
composer require b13/container
```

Die Extension erkennt das Paket selbst (`Configuration/TCA/Overrides/tt_content_container.php`
prüft, ob `B13\Container\Tca\Registry` existiert). Danach Cache leeren.

## Aufbau

- **Registry:** `Configuration/Container/Layouts.php` ist die einzige Liste der Layouts.
  Registrierung und Tests lesen sie.
- **Component:** `k:organism.containerGrid` ist die einzige Quelle des Markups. Das
  Layout kommt als Argument, jede Spalte als benanntes Fragment `col1` bis `col4`.
- **Rendering:** `Configuration/TypoScript/Container.typoscript` (vom Site Set
  importiert) setzt `ContainerProcessor` ein, das Template
  `Templates/ContentElements/Container.html` füllt die Spalten aus `children_101` bis
  `children_104`.
- **colPos:** 101 bis 104. Die vier Seitenspalten (0 bis 3) bleiben unberührt.

## Eigenes Layout hinzufügen

1. Eintrag in `Configuration/Container/Layouts.php`.
2. Spannweiten als `f:case` in `ContainerGrid.html`.
3. TypoScript-Objekt in `Container.typoscript`.
4. Labels `container.<layout>.title` und `.description` (en und de).

`ContainerLayoutsTest` schlägt fehl, solange einer der Schritte fehlt.

## Entscheidungen

Siehe [ADR 0001](Decisions/0001-container-layouts.md).
