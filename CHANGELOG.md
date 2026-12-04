# Changelog

Notable changes per release, newest first. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

Releases are tagged `1.0.0-<stability>.<n>` while the extension metadata stays at `1.0.0`
in both `composer.json` and `ext_emconf.php`: the TER version field has no pre-release
syntax, so `state` in `ext_emconf.php` carries it instead.

## [Unreleased]

Upgrade to KERN 2.9.0.

### Added
- **Theming from the site settings.** `kernUx.tokens.shared`, `.light` and `.dark` take
  `--kern-color-*`, `--kern-typography-*` and `--kern-metric-*` overrides, one per line.
  They become one stylesheet, written to `typo3temp/assets/kern-ux/` under a name that
  carries a content hash, loaded after `kernt3.css` and before the project stylesheet. A
  file rather than inline CSS, so it needs no CSP nonce on either TYPO3 major. Nothing is
  written or linked while the settings are empty. Entries that could break the stylesheet
  are ignored and logged, and a text, link or button colour pair below WCAG contrast is
  logged as a warning. New ViewHelper `kux:themeStylesheet`.
- **Container layouts for `b13/container`.** Five CTypes in the "KERN" wizard group:
  two columns (1:1, 2:1, 1:2), three and four columns. They render on KERN's own
  12-column grid through the new `k:organism.containerGrid` component; below the `lg`
  breakpoint the columns stack. `b13/container` stays optional: without it nothing is
  registered and nothing changes. The container columns use `colPos` 101 to 104, clear of
  the four page columns.
- **`molecule.details` and `organism.detailsGroup` components** for KERN 2.9.0
  disclosures.
- **KERN templates for `georgringer/news`.** List, detail and category views with
  German DD.MM.YYYY dates, an accessible pagination rendered as a KERN navigation
  list, and a filter bar for categories and year/month. Two `kux:` ViewHelpers fetch
  the category tree and distinct years from news's own repositories. The tag list, the
  date menu, the search form and the search result have KERN templates too, and search
  results page without losing the query. The article shows every detail image, the
  related files as a KERN download list, the related links, and news's description and
  Open Graph tags. `georgringer/news` is an optional dependency; without it nothing
  changes.
- **News in the demo.** With `georgringer/news` installed, `kern-ux:demo:install` adds
  an "Aktuelles" area under "Rathaus und Politik": seven articles with categories, tags,
  images, attachments and links, a list page with filter, category list, tag list and
  date menu, and a detail and a search page. "Meldungen einbinden" under "Beispielseiten"
  shows the plugins inside an ordinary content page. Entries marked
  `requires: <extension>` in the demo fixture are skipped when that extension is not
  loaded.
- **Column layouts, a table and a bodiless alert in the demo.** With `b13/container`
  installed, "Elemente" gains a "Spaltenlayouts" page with all five layouts and their
  child elements. "Tabelle" shows the table block, and "Hinweis" an alert without body,
  whose title renders as a paragraph. The component gallery shows the button sizes
  `small`, `large` and `x-large` and the bodiless alert as well.
- **`KernTokenContractTest`.** Fails when a `--kern-*` custom property that this extension
  reads is not declared by the fetched KERN stylesheet. KERN renames tokens between
  minors, and a missing token does not error: the declaration is dropped, or its literal
  fallback silently wins. Runs in the `coverage` CI job, the only one with the
  distribution; skipped elsewhere.
- **Button sizes `small`, `large` and `x-large`** are documented on `k:atom.button` and
  pinned by a test. The `size` argument already passed any value through.

### Changed
- **`kernt3.css` and `rte.css` no longer give KERN tokens a fallback value.** 152
  `var(--kern-*, <literal>)` pairs became plain `var(--kern-*)`. The literals were a
  second copy of each token's value and had drifted (the default text colour carried two
  different hex values), and they would have hidden a project's token override. kern.css
  is loaded first on every page, so nothing changes visually unless a token was missing.
  `rte-editor.css` keeps its fallbacks: kern.css is not loaded into the CKEditor editing
  view.
- **Focus outline width and the navigation flyout shadow use tokens.** The 4px outline is
  `--kern-metric-border-width-bold`; the flyout's hand-written shadow is
  `--kern-shadow-elevation-low`, which is slightly softer. Check the flyout visually.
- **KERN 2.9.0 instead of 2.7.2.** `kern-ux:assets:install` now fetches 2.9.0. Nothing
  was removed between the two: every `--kern-*` token and `.kern-*` class of 2.7.2 is
  still defined, and the file layout the installer copies from is unchanged. 2.9.0 adds
  the `kern-details` component and `kern-details-group`, the `kern-btn--small|large|x-large`
  sizes, input width modifiers `--width-5|10|20|30`, `kern-label--subtle`, the
  `kern-reading-width` utilities, and fixes for forced-colors mode.
- **An alert without a body renders its title as a paragraph, never as a heading.**
  KERN 2.9.0 reserves the heading for a title that introduces following content
  (criterion 9.1.3.1a); a heading over nothing put an empty section into the outline.
  `k:molecule.alert` and the alert content block now ignore `titleAsHeading="{true}"`
  and `level` in that case. The look is unchanged because `kern-title` carries it. An
  alert with a body is unaffected. A project that overrides `Alert.html` should apply the
  same rule.

### Fixed
- **A news record in "Insert records" renders again.** news registers its record
  rendering on `tt_content.shortcut.20`, and the set's own definition of that object
  replaced it whenever news's set loaded first. The set now keeps what an earlier set
  registered there.

## [1.0.0-beta.4] - 2026-11-12

The same code as 1.0.0-beta.3. The repository history was rewritten to correct its author
metadata, which gave every commit and tag a new hash. Packagist keeps 1.0.0-alpha through
1.0.0-beta.3 at their original commits and marks them "retag blocked", so this release
is the first one whose Packagist reference matches the tag in git.

## [1.0.0-beta.3] - 2026-11-06

One fix for sites that keep `fluid_styled_content` installed, which includes every site
`typo3 setup` creates on TYPO3 14. The installation guide now also shows how to keep the
KERN assets through a deploy.

### Fixed
- **Core menus and `shortcut` failed next to `fluid_styled_content`.** On TYPO3 14,
  `typo3 setup` puts FSC's sets into the site, and this set loaded before them. FSC's
  `=<` references then kept the objects this set had defined and looked for FSC's
  template names in this extension's folder, so `menu_pages`, `menu_subpages`,
  `menu_sitemap*` and `shortcut` rendered "Oops, an error occurred!", while plugins got
  FSC's frame instead of the KERN shell. The set now declares FSC as an optional
  dependency so it always loads after it, which also means FSC's TypoScript is active
  whenever FSC is installed. `lib.contentElement` adds its template path at index 1 rather
  than replacing FSC's index 0, so core records FSC still renders keep working. A project
  that overrode `Generic.html` by replacing `templateRootPaths.0` needs an index above 1.

## [1.0.0-beta.2] - 2026-11-06

Hotfix for one defect in the media block.

### Fixed
- **The audio player rendered with no height.** `.kernt3-media__player` set
  `height: auto` on every player, and Chromium sizes `<audio controls>` through its own
  stylesheet rather than an intrinsic height, so the rule collapsed it to 0 px. The audio
  variant of the media block has been invisible since the first alpha, while its file
  loaded and axe passed the page. Video was not affected. The accessibility run now fails
  on any visible player without height, because axe does not measure layout.

## [1.0.0-beta.1] - 2026-11-05

First beta. The public surface listed under *Breaking changes* in `CLAUDE.md` is now
expected to hold, and it is defended by tests rather than by intent. Two KERN gaps
closed, three accessibility defects fixed, and the package finally packaged. It also
stops the wizard from offering core content elements that render nothing, ships KERN
templates for `felogin`, and gives editors fields for the accessibility facts axe cannot
see.

### Added
- **Rendering for the core content elements this extension keeps.** `shortcut` and the
  `menu_*` family are registered by `EXT:frontend` itself, not by `fluid_styled_content`,
  so they sat in the wizard on every KERN site while nothing rendered them: an editor
  placed one, saved, and the page region was empty - no exception, no log entry. Four menu
  variants and `shortcut` now render, through `lib.kernUx.menu` and the shared
  `lib.kernUx.menuLevels`. `CoreContentTypeRenderingTest` derives the question from TCA, so
  the next element core adds cannot re-open it quietly.
- **KERN templates for `felogin`.** Login, logout, overview and both password-recovery
  views, built from the same atoms as the rest, with each field's hint and error wired to
  its control through `aria-describedby`. `typo3/cms-felogin` is an optional dependency
  and a set dependency; without it nothing changes.
- **An accessibility flag on documents.** `sys_file_metadata.tx_kernux_is_accessible`,
  next to the alternative text. A download link whose file is not flagged says so in its
  link text, beside format and size - BITV 2.0 covers published documents, and somebody
  who needs an accessible one has to know before they open it.
- **A long description for complex images.** `sys_file_reference.tx_kernux_longdesc`,
  rendered by `molecule.figure` as visible text inside the `figcaption` and associated
  through `aria-describedby`. Deliberately not the `longdesc` attribute the field is named
  after: that was removed from HTML5 and reaches nobody.
- **Audio description on `molecule.mediaPlayer`** - a `descriptions` track plus a link to
  an audio-described cut of the same recording, with fields for both on the media block.
  The track is what a player would read; the second file is what satisfies WCAG 1.2.3 and
  1.2.5 today.
- **Two form templates**, `BarriereMelden` and `Kontakt`. The barrier report is the
  feedback mechanism the EU Web Accessibility Directive and BITV 2.0 require every public
  body to offer. Both are read-only starting points an integrator duplicates, and neither
  ships an email finisher: the recipient is the one thing this extension cannot know, and
  a finisher pointing at a placeholder fails silently at the worst moment.
- **Favicon, project stylesheet and copyright settings** - `kernUx.site.faviconIco`,
  `faviconSvg`, `appleTouchIcon`, `webmanifest`, `kernUx.assets.projectCss` and
  `kernUx.footer.copyright`. There was no way to set a favicon at all, and no documented
  place for a project's own stylesheet.
- **`Configuration/ContentSecurityPolicies.php`**, declaring what this extension's own
  assets need and nothing more. TYPO3 builds the frontend policy from an empty one, so a
  site enabling the CSP feature toggle previously had to rediscover each blocked request
  by hand. Extend-only: an extension that narrowed an integrator's policy would be a bug.
- **REUSE compliance** via `REUSE.toml` and `LICENSES/`, checked by `reuse lint` in CI.
  One declaration rather than a header per file - a licence comment at the top of a Fluid
  component would be a root-level text node and would land in the rendered output.
- **`publiccode.yml`** and **`SECURITY.md`**.
- A **table** content block and `molecule.table`. KERN's `kern-table` was reachable only
  through the rich-text editor, which can set a class on the table element and nothing
  else — CKEditor writes no `scope` and no cell classes, so an RTE table was visually
  approximated rather than KERN conformant. The block uses the core table wizard, so an
  editor gets a real grid instead of a two-level collection.
- A **unit on a form field**, via the `kernUxPrefix` and `kernUxSuffix` form-element
  properties. `kern-input-group-text` had no way in before, so a value given in euros or
  kilometres had to say so in its label. The unit is always announced, in front of hint
  and error, because it qualifies the value rather than advising about it.
- The styleguide **reports which KERN component families nothing here implements**, and
  CI fails when that list changes unexpectedly. Answering that question used to mean
  reading 12,921 lines of `kern.css` by hand.
- `ExtensionManifestTest` derives the `ext_emconf.php` constraints from `composer.json`
  and fails when the two hand-synced manifests disagree.
- CI validates `composer.json`, and runs axe against **whole demo pages** — one per page
  template, three viewport and theme passes each — on every push to `main`. That mode had
  been a manual step, and it is the one that finds defects living *between* components.

### Fixed
- **`bullets`, `table` and `uploads` were never actually hidden.** They sit in the `lists`
  wizard group and were listed under `default`, and `removeItems` only reaches the group
  the item is in - so all three stayed on offer while nothing rendered them. Found by the
  new coverage test, which reads each item's group from TCA rather than assuming one.
- **Menus did not invalidate the pages that show them.** The site set builds five menus per
  page, three of them pointing outside the rendered page's rootline, and neither
  `MenuProcessor` nor `AbstractMenuContentObject` registers a cache tag (checked against
  13.4.35). Renaming a footer page changed nothing anywhere until each page happened to be
  flushed for some other reason. `CacheTaggedMenuProcessor` now tags every page a menu
  read.
- A **numbered list rendered as an unordered one**. The block chose its tag with an
  inline `f:if` whose condition is a comparison, which Fluid does not parse as a
  ViewHelper at all: it emitted the expression as literal text, so `atom.list` fell back
  to `<ul>` while still carrying `kern-list--number`. The result looked numbered and was
  announced as unordered.
- The **header announced the organisation twice**. The brand link carries its own
  `aria-label`, so the logo's `alt` contributed to no accessible name — it was simply
  read as content beside a visible title saying the same words. The logo is now
  decorative whenever the title is there.
- The **hero block emitted a stray newline** into the page, the only one of 24 to do so.
- `ext_emconf.php` no longer refuses `content_blocks` 2.5 and up, which `composer.json`
  has always allowed; a TER dash range cannot express the `^1.6 || ^2.4` disjunction, so
  it now spans the outer hull.
- `rte_ckeditor` is suggested in `ext_emconf.php` too. A non-Composer install was never
  told that the RTE preset needs it.
- The TYPO3 floor in `ext_emconf.php` was `13.4.19` while Composer and the
  `--prefer-lowest` CI leg both accept `13.4.0`.
- PHPStan was failing under TYPO3 13 and nobody saw it: CI's static job resolves highest,
  so it only ever analysed against Fluid 5.

### Changed
- `menu_section` and `menu_section_pages` are hidden from the wizard along with the four
  variants that need abstracts or `sys_category`. Core's section index links to `#c<uid>`
  while every KERN block emits `id="kern-content-<uid>"`, so those links would have
  resolved to nothing. The `kern-ux/toc` block is the KERN-native equivalent and its anchor
  contract is pinned by `TocBlockTest`.
- `lib.kernUx.sitemap` now takes its list rendering from the shared `lib.kernUx.menuLevels`.
  The output is unchanged; the markup simply exists once instead of per menu.
- The Composer dist tarball dropped from 2.46 MB to 1.08 MB. `.gitattributes` marks the
  development apparatus `export-ignore`; the documentation screenshots went with it, so
  their image references resolve on GitHub but not inside an installed copy.
- Test coverage roughly doubled: every content block is rendered rather than only parsed,
  the thirteen components that had no markup contract now have one, and the four
  commands, the demo installer and the table-of-contents query are covered for the first
  time.
- `ext-gd` is suggested, naming `kern-ux:demo:install` as what needs it.

### Known gaps
- `kern-dropdown` is not implemented. KERN's own stylesheet marks the region as still in
  development and not part of the framework, so freezing a tag name and its arguments
  against it would be promising something upstream has not. The coverage check reports it
  on every CI run.
- `kern-sr-only-mobile` is unimplemented; it belongs as an argument on `atom.button`.
- Rich-text, link and image fields cannot be exercised by the block tests, because all
  three need a frontend request. They are covered by static analysis of the templates and
  by the whole-page axe run.

## [1.0.0-alpha.2] - 2026-09-23

### Added
- The `openingHours` molecule; an `icon` argument plus `subline` and `date` on `card`;
  the location, quicklinks and service content blocks; a Landing page template with its
  backend layout.

### Fixed
- Accessibility hardening across the `ext:form` theme: error-summary links point at
  focusable controls, a required group is marked required on the fieldset, both honeypot
  shapes core defines render, the summary page lists every submitted value, and
  RTE-edited labels run through core's sanitize chain.
- The Kopfzeile moved inside the `banner` landmark, and every page declares a viewport
  meta tag.
- The RTE gained a body-scoped stylesheet for its editing view, because CKEditor's
  `contentsCss` prefixer left every `.ck-content` rule unmatched. Rich-text headings now
  sit on KERN's heading scale, so the dropdown is a semantic choice rather than a visual
  one.

## [1.0.0-alpha] - 2026-08-28

First public pre-release: the component layer, the content blocks, the `ext:form` theme
and the page templates, built against KERN UX 2.7.2.

[Unreleased]: https://github.com/balatD/kern_ux/compare/1.0.0-beta.4...HEAD
[1.0.0-beta.4]: https://github.com/balatD/kern_ux/compare/1.0.0-beta.3...1.0.0-beta.4
[1.0.0-beta.3]: https://github.com/balatD/kern_ux/compare/1.0.0-beta.2...1.0.0-beta.3
[1.0.0-beta.2]: https://github.com/balatD/kern_ux/compare/1.0.0-beta.1...1.0.0-beta.2
[1.0.0-beta.1]: https://github.com/balatD/kern_ux/compare/1.0.0-alpha.2...1.0.0-beta.1
[1.0.0-alpha.2]: https://github.com/balatD/kern_ux/compare/1.0.0-alpha...1.0.0-alpha.2
[1.0.0-alpha]: https://github.com/balatD/kern_ux/releases/tag/1.0.0-alpha
