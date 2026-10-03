# aps-common

Shared text rules for the APS Conecta own apps, stated once: the CSV dialect
(`Csv`), the fold/slug family (`Text` + the JS half in `js/`), the refusal
posture (`Refusal`/`Refuses`), and the client's one error shape (`js/api.js`).
Everything here is byte-identical-by-doctrine: code two apps would otherwise
copy-adapt until the copies drift (architecture review L0-01..L0-07). This is
a composer library, not an app — no appinfo, no routes, no database; it
depends on no OCP class except the one deliberately-OCP-bound trait, which
the package's own suite never loads.

## Status

Stable and consumed by all four apps (see Consumers). What is here is done
and gated; nothing is speculative. The package is the org's first runtime
composer dependency — the consumption doctrine is the committed-subtree one
recorded below, not a packagist publish.

## Quickstart

1. Clone it as a sibling of the app checkouts — the apps' sync targets
   resolve the package at `../aps-common`.
2. Verify the package's own suite green: its `test` Makefile target (a bare
   PHP container, the apps' shape — no Nextcloud needed).

## Licence

AGPL-3.0-or-later (gestion ADR-0010) — the obligation is inherited from what
the apps link, not chosen here. Third-party notices: this package has no
runtime dependencies beyond PHP ^8.1, so there is nothing to attribute.

## Install

Per app: a composer path repository pointing at the sibling checkout plus a
require of `aps/common`, with the `vendor/aps/common/src` subtree COMMITTED
in each app — release tarballs are `git archive` of the tracked tree, so the
package must ride inside it (see each gestion `provisioning/apps/<app>/VENDOR`).
`vendor/autoload.php` is not committed; each app's `Application.php` registers
a small PSR-4 autoloader for `APS\Common\` instead. PHP `^8.1` is the floor
(territorio pins `config.platform.php 8.1`; a higher floor would make the
package uninstallable there).

## API

The public surface is the source: [`src/`](src/) for the PHP half (`Csv`,
`Text`, `Refusal`, `Refuses`) and [`js/`](js/) for the JS half (`filters.js`,
`api.js` + the fold conformance corpus). Signatures are never restated here —
they would rot.

## What belongs here

A rule two or more apps must agree on *behaviorally*, where divergence
silently breaks lookups or round-trips: the es-CL CSV dialect, accent folding,
slugs, the formula defusing, the error-message shape. App-specific shapes
never move — territorio's lossy export and farmacia's round-trip planilla are
deliberately different.

## How apps consume it

After editing the package, run each app's `aps-sync` Makefile target (copies
`src/` → `vendor/aps/common/src/`, the stub → `tests/stubs/`, and `js/` →
`src/aps/`), then its `aps-drift` target to prove the committed subtree
equals the package. CI runs `aps-drift` beside the js/ rebuild arm — same
doctrine, second artifact.

## Consumers

`territorio`, `farmacia` and `estadistica` consume all four surfaces through
their committed subtrees; `epidemiologia` consumes the JS half only
(`src/aps/`). A breaking change here has exactly that blast radius, and
territorio's, farmacia's and estadistica's CI `aps-drift` gates go red until
they re-sync and commit (epidemiologia's CI has no drift step), which is the
fence: the package cannot move without every consumer moving with it. After a
merge here, the Integrator routine opens one `🔗 Adopt:` PR per app that does
the re-sync.

## Tests

The suite runs in a bare PHP container, the apps' shape — its `test` Makefile
target builds the image and runs phpunit; the JS half's conformance corpus is
shared with the apps' vitest suites, and `node --test js/*.test.js` runs it
here. CI (`.github/workflows/ci.yml`) runs both on every pull request.
