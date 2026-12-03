# ADR 0001: Container-Layouts für b13/container

Status: vorgeschlagen · Kontext: PR „feat(container): add KERN container layouts“

## Kontext
Redakteure brauchen Spaltenlayouts innerhalb einer Seitenspalte. `b13/container` ist
dafür der Standard in TYPO3. Die Dataport-Extension liefert Container mit eigenen
Templates je Layout.

## Entscheidung
1. **Optional statt Pflicht.** `b13/container` steht nur in `require-dev`; die
   Registrierung läuft nur, wenn die Klasse existiert. Eine Pflichtabhängigkeit hätte
   jede Installation belastet, die keine Container braucht. Folge: kein Eintrag in
   `suggest`/`suggests`, denn das Testing-Framework verlangt jede in `ext_emconf.php`
   genannte Extension in jedem Functional-Test.
2. **Eine Component, ein Template.** Das Markup liegt in `k:organism.containerGrid`
   (wie bei CardGrid); alle Layouts teilen ein Content-Element-Template. Dataport hat
   ein Template je Layout; das vervielfacht KERN-Markup.
3. **KERN-Raster, keine eigenen Klassen.** `kern-grid` plus `kern-col-N(-md/-lg)`;
   kein neues `kernt3-*`.
4. **colPos 101 bis 104.** Kollisionsfrei zu den festen Seitenspalten 0 bis 3.
5. **Ohne Akkordeon und ohne Einspalter.** Das Akkordeon hat eine eigene Component;
   ein Einspalter ist kein Layout.

## Folgen
- Neue CTypes `kernux_container_*` und `colPos` 101 bis 104 gehören zur stabilen
  Oberfläche (siehe CLAUDE.md, „Breaking changes“).
- Ein weiteres Layout braucht vier Schritte, die `ContainerLayoutsTest` absichert.
