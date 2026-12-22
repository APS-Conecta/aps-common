# Changelog

All notable changes to `APS-Conecta/aps-common` are recorded here.

Format: [Keep a Changelog 1.1.0](https://keepachangelog.com/en/1.1.0/).
Versioning: [Semantic Versioning 2.0.0](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- `src/XlsxReader.php` and `src/XlsxWriter.php` — recursos-humanos's Excel
  reader and writer, trimmed to rows of cells: the first sheet of a
  Workbook read as `Csv::rows` gives rows, and rows written as a Workbook
  with text cells. `InvalidXlsxException`, a `Refusal`, turns away a file
  that is not a Workbook, inflates past 20 MB or passes a million cells.
  The package requires `ext-dom`, `ext-xmlreader` and `ext-zip` (#40).
- `src/RefusesOcs.php` — `RefusesOcs`: `refuse` alone, the 422 with its
  `{message}` body inside the OCS envelope, for an app's OCSController;
  OCP-bound like `Refuses`, so the package's own suite never loads it (#7).
- `js/filters.js` — `compareText`: two texts in the order a Spanish
  reader expects, «Ñuñoa» after «Norte» and "Sector 2" before "Sector
  10"; accents and case tie as `fold` ties them, except that «ñ» stays
  its own letter. One collator built at module load (#3).
- `js/dates.js` — `MONTHS` and `monthName`: a `'YYYY-MM'` month as the
  person reads it, «julio de 2026», Spanish whatever the locale; anything
  that is not a month is `''` (#1).
- `CONTEXT.md` — the vocabulary glossary: the four behavioral surfaces and
  the distribution doctrine's terms.
- `docs/adr/0001-committed-subtree-is-the-distribution.md` — the committed
  subtree, not a packagist publish, is how the package reaches its consumers.

### Changed

- The Makefile's `test` target starts with its `style` target: Nextcloud's
  coding standard through php-cs-fixer, Nextcloud's ESLint config and
  ShellCheck (rule 13 of «Estándares de código»); the code takes their
  format once (#12).
- The README is now in Spanish with the five-section contract (Qué es,
  Documentación, Estado, Inicio rápido de desarrollo, Licencia).
- The README cites ADR-0001 for the committed-subtree rationale instead
  of restating it.
- `AGENTS.md` opens with the org's shared agent rules block, rendered from
  APS-Conecta/.github with `docs/agents/` and the `aps-agent-rules.yml`
  caller of the rules check; its "This repo" section keeps the gate and the
  code style (#22).

### Fixed

- The JS `fold` drops the combining marks (`\p{Mn}`) the PHP `Text::fold` drops, not
  every diacritic (`\p{Diacritic}`): the halves disagreed on spacing marks such as `´`
  and `·`, which only the JS half dropped, and on combining marks that are not
  diacritics such as U+0363, which only the PHP half dropped, so a consumer's
  `?search=` and an app's own search could answer differently for the same word
  (APS-Conecta/farmacia#82). `js/fold-corpus.json` pins one entry of each class, so
  the halves cannot drift apart again unnoticed.
- The README and `CONTEXT.md` name the six apps that copy the package and the
  five whose CI runs `aps-drift` (#11).
- `CONTEXT.md`'s **Committed subtree** entry states its reason without the
  deleted `gestion` repository, and ADR-0001 carries a dated amendment that
  names the suite repository (#19).

### Removed
