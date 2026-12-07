# ADR-0002 — Dev-only tooling is read from the clone

- **Status:** accepted (2026-12-07)
- **Affects:** the apps' `eslint.config.mjs` and their lint jobs; an exception to
  [ADR-0001](0001-committed-subtree-is-the-distribution.md)'s committed subtree

## Context

Estadística's lint carries a rule that keeps the theme the only source of
colour and font (estadistica #83, #92): an app's sources write no literal
colour, CSS colour name or font family. recursos-humanos and ia copied it
into their own `eslint.config.mjs`, each under its own name; totem,
territorio and farmacia lint without it, and epidemiologia has no ESLint
config. A fix to one copy reaches no other.

Moved under the paths `aps-sync` copies (`src/`, `js/`, `stub/`), the rule
would leave every consumer's `aps-drift` gate red until each re-syncs, and
each app would commit a lint rule that nothing it ships runs. The rule is
dev-only: ESLint runs it in the app's lint step and no shipped code imports
it. The apps with a drift gate already clone aps-common beside their own
checkout, at `../aps-common`. The owner chose, in spec
[APS-Conecta/ia#110](https://github.com/APS-Conecta/ia/issues/110), "the
theme rules read from the aps-common clone".

## Decision

Dev-only tooling lives in its own top-level folder, outside `src/`, `js/` and
`stub/`, and an app reads it from the aps-common clone beside it through a
relative import; it is never synced. The first is `eslint/theme.mjs`, whose
default export is the flat-config object that turns `aps-common/theme-only`
on for `src/**/*.{js,vue}`. The clone has no `node_modules`, so a dev-only
module imports nothing from npm: its rules are plain ESLint rule objects, and
ESLint and the Vue parser are the app's own. Its self-tests run here, on the
devDependencies `package-lock.json` pins.

Runtime code stays the committed subtree of ADR-0001.

## Consequences

- No path `aps-sync` copies changes when a dev-only module does, so no
  consumer's `aps-drift` gate moves.
- The consumer fence does not hold it: an app's lint reads whatever the
  clone holds when it runs (a CI job clones `main`), so a change to the
  theme rule reaches every app that reads it at once, and can turn every
  one's lint red. The CHANGELOG marks such a change as breaking.
- An app's lint job must clone aps-common at `../aps-common` before ESLint
  runs.
- Each app adopts the module in its own style pull request (spec ia#110);
  until then, its own copy of the rule, if it has one, stays in force.
