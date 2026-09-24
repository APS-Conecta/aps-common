# aps-common

Shared text rules for the APS Conecta own apps — the CSV dialect (`Csv`) and,
from the vocabulary phase, the fold/slug family (`Text` + the JS half).
Everything here is byte-identical-by-doctrine: code two apps would otherwise
copy-adapt until the copies drift (architecture review L0-01..L0-07).

## What belongs here

A rule two or more apps must agree on *behaviorally*, where divergence
silently breaks lookups or round-trips: the es-CL CSV dialect, accent folding,
slugs, the formula defusing. App-specific shapes never move — territorio's
lossy export and farmacia's round-trip planilla are deliberately different.

## How apps consume it

Composer path repository + require, with the `vendor/aps/common/src/`
subtree COMMITTED in each app (release tarballs are `git archive` of the
tracked tree — see each gestion `provisioning/apps/<app>/VENDOR`). Per app:

    make aps-sync   # copy src/ → vendor/aps/common/src/ and the stub → tests/stubs/
    make aps-drift  # re-sync and require git reports no change

CI runs `aps-drift` beside the js/ rebuild arm — same doctrine, second
artifact.

## Tests

    make test   # bare PHP container, the apps' shape
