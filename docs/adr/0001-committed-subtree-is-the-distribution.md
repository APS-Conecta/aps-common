# ADR-0001 — The committed subtree is the distribution

- **Status:** accepted (2026-10-04)
- **Affects:** consumer layouts (`vendor/aps/common/src`, `src/aps/`) and the
  org's release posture

## Context

The package is the org's first runtime composer dependency. Four apps consume
it — territorio, farmacia and estadistica on all four surfaces, epidemiologia
on the JS half — and an app installs from a release tarball built by
`git archive` of its tracked tree: anything the tarball must carry has to be
committed in the app's own repository. The ecosystem's default alternative, a
packagist publish, would make every app install depend on a service and a
version resolution the org does not operate. gestion's provisioning pins each
app's copy (see each gestion `provisioning/apps/<app>/VENDOR`).

**Amended 2026-12-08 (#19): the suite repository.** The `APS-Conecta/gestion`
repository is deleted, and with it the `VENDOR` files the sentence above
cites: that sentence is history. The suite repository is
`APS-Conecta/gestion-aio` (APS-Conecta/documentation@f956139
`desarrollo/gestion-aio.md:5`).

## Decision

There is no packagist publish. Each app declares a composer path repository
pointing at the sibling checkout, requires `aps/common`, and commits the
resulting `vendor/aps/common/src` subtree; the JS half rides committed at
`src/aps/`. `vendor/autoload.php` is not committed — each app's
`Application.php` registers a small PSR-4 autoloader for `APS\Common\`
instead. The subtree carries code only: this package's docs (README,
CONTEXT, this ADR) live here, outside the subtree, and are never
copied into the consumers.

A decision that replaces this one links forward from here; the number stays
an address.

## Consequences

- The consumer fence: the package cannot move without every consumer moving
  with it. Each app's `aps-sync` copies the package in and its `aps-drift`
  proves the committed copy equals the package; territorio's, farmacia's and
  estadistica's CI run the drift gate, so a breaking change here leaves their
  gates red until each re-syncs and commits.
- epidemiologia consumes the JS half only and carries no drift gate — the
  fence's one declared gap, known and accepted. **Amended 2026-12-25 (#44):**
  APS-Conecta/.github#117 gives every consumer a drift gate, epidemiologia
  included (CONTEXT.md, «Consumer fence»).
- A copy inside an app can be edited locally in an emergency; the next
  `aps-sync` overwrites it and the drift gate says so. The subtree is a
  projection, not a fork.
- Nothing version-pins the consumers' copies: the fence, not a version
  number, keeps them honest.
