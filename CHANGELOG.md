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
- `eslint/theme.mjs` — the theme rule, `aps-common/theme-only`, extracted
  from Estadística's lint, which an app's `eslint.config.mjs` imports from the
  aps-common clone beside it; it passes a `var()` fallback and a colour kept
  as data in a script, which Estadística's copy flags. Its self-tests run in CI's
  JS tests job (#11). **Breaking:** any change to this rule is breaking, because
  it reaches every app that reads it with no sync and can fail every one's lint.
- `docs/adr/0002-dev-tooling-is-read-from-the-clone.md` — dev-only tooling is
  read from the clone, never synced; runtime code stays the committed subtree
  (#11).
- `package.json` and `package-lock.json` — ESLint and vue-eslint-parser as
  devDependencies, for the theme rule's self-tests only (#11).

### Changed

- The README is now in Spanish with the five-section contract (Qué es,
  Documentación, Estado, Inicio rápido de desarrollo, Licencia).
- The README cites ADR-0001 for the committed-subtree rationale instead
  of restating it.

### Fixed

- The README and `CONTEXT.md` name the six apps that copy the package and the
  five whose CI runs `aps-drift` (#11).

### Removed
