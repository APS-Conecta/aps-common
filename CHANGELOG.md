# Changelog

All notable changes to `APS-Conecta/aps-common` are recorded here.

Format: [Keep a Changelog 1.1.0](https://keepachangelog.com/en/1.1.0/).
Versioning: [Semantic Versioning 2.0.0](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- `CONTEXT.md` — the vocabulary glossary: the four behavioral surfaces and
  the distribution doctrine's terms.
- `docs/adr/0001-committed-subtree-is-the-distribution.md` — the committed
  subtree, not a packagist publish, is how the package reaches its consumers.
- The authority table in `docs/index.md` (Document × Mode × Reader ×
  Authority), replacing the single-doc note.

### Changed

- The README is now in Spanish with the five-section contract, and the repo opts into the Spanish-docs regime (`.github/docs-es`, refreshed vendored checker and profiles).
- README §Install cites ADR-0001 for the committed-subtree rationale instead
  of restating it.

### Fixed

### Removed

- `docs/index.md`: the authority table is retired with the manuals (repo-docs ADR 0006); the README's Documentación section now names the documents that travel with the code.
