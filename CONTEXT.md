# aps-common context

The vocabulary of the org's shared text rules — the words this package and its
consumers use for the four behavioral surfaces, the theme rule and the
distribution doctrine. It is a glossary only: how an app consumes the package
is [`README.md`](README.md)'s to state, and the distribution decisions are
[ADR-0001](docs/adr/0001-committed-subtree-is-the-distribution.md)'s and
[ADR-0002](docs/adr/0002-dev-tooling-is-read-from-the-clone.md)'s.

## Language

### The four surfaces

**CSV dialect**:
The es-CL spreadsheet reality every app reads and writes by, stated once in
`src/Csv.php`: a byte-order mark on exports so Excel guesses UTF-8 instead of
Latin-1; encoding decided, not guessed (bytes that are not valid UTF-8 are
Windows-1252, which is what Excel writes when nobody asked); `;` as the
separator, because the comma is already the es-CL decimal separator; and the
formula defusing that keeps a cell somebody typed from running as a formula
on the machine of whoever opens the export. App-specific shapes stay in each
app — territorio's lossy export, farmacia's round-trip planilla.
_Avoid_: CSV format, Excel compatibility (nothing here follows a standard's
rules, and the dialect is a decision about text, not a promise about Excel)

**Fold**:
Text as it is compared: accents off by decomposing and dropping the combining
marks — never a mapped list of seven Spanish letters, because a list of seven
is a list that is missing one — then case down. The PHP half
(`src/Text.php` `fold()`) also collapses runs of whitespace to one space; the
JS half (`js/filters.js` `fold`) does not, so a search needle keeps its
internal spacing. `js/fold-corpus.json` pins both halves to the same answers.
_Avoid_: normalize, sanitize (fold is for comparison, not storage, and no
library call is involved)

**Slug**:
The identifier a label makes (`src/Text.php` `slugFor()`): the fold's
alphabet only, every other character a `_`, capped at 64 — the consumers'
VARCHAR(64) columns, `Text::SLUG_LENGTH` — and trimmed after the cut, so a
name cut mid-separator does not make a slug the same label would not make
twice.
_Avoid_: key, identifier (a slug is derived from a label, never assigned, and
uniqueness is the consumer's constraint, not the slug's)

**Refusal**:
The org's one refusal posture: a submission understood and refused is a 422
whose message names what to fix, and a record nobody has is a 404 — never a
silent 200, never a 500 the person reading the screen cannot see. Two files
at two testability tiers: `src/Refusal.php`, the marker interface every
Invalid\*Exception implements — bare PHP, so the package's own suite loads it
in milliseconds; and `src/Refuses.php`, the OCP-bound trait the apps'
controllers mix in, never loaded here — the one documented exception to the
no-OCP rule.
_Avoid_: validation error (validation happens before; a refusal is the
understood-and-rejected answer, and the word names a posture, not a class)

**Error shape**:
The client's one error shape, `js/api.js`: `messageFrom` — the server's
sentence when there is one, an honest fallback that does not pretend
otherwise when there is not, awaitable on every path including the Blob one;
and `loggers` — a stable label, the exception's message and the HTTP status,
never the object, because an AxiosError serialises the request body and a
failed save must not put clinical data into devtools.
_Avoid_: error handling, toast (the shape is what every catch reads, not a
display policy)

### Dev-only tooling

**Theme rule**:
The ESLint rule `aps-common/theme-only` in `eslint/theme.mjs`, extracted from
Estadística's lint: the theme is the only source of colour and font, so an
app's sources under `src/` write no hex colour or `rgb()` or `hsl()` call in
a `.vue` file's template or style blocks, no CSS colour name where CSS or SVG
paint is written, and no font family anywhere. A comment, a `var()` fallback
and a colour kept as data in a script are not read. Its self-tests,
`eslint/theme.test.mjs`, list what it flags and what it passes. An app reads
it from the clone.
_Avoid_: theme lint rules (it is one rule), style check (the org's shared
style-check workflow is another check)

### Doctrine

**Byte-identical by doctrine**:
What ships here is extracted verbatim from the apps — the same bytes the apps
ran, not a re-inspired rewrite — because the copies it replaces had already
begun to drift. The doctrine binds the
extraction; the drift gates hold it.
_Avoid_: shared library, refactor (a library suggests a published dependency;
this is the same code, moved once)

**Committed subtree**:
The distribution is the `vendor/aps/common/src` subtree committed inside each
consuming app — plus `src/aps/` for the JS half — because release tarballs
are `git archive` of the tracked tree, so what ships must be tracked. The
decision and its consequences are ADR-0001's.
_Avoid_: vendored dependency, install (the gestion vocabulary reserves
"vendored" for someone else's tarball; nothing here is installed — it is
committed)

**Read from the clone**:
Dev-only tooling an app imports from the aps-common clone beside it
(`../aps-common/`), never synced: ADR-0002's exception to the committed
subtree. It sits in its own top-level folder, outside the paths `aps-sync`
copies, and imports nothing from npm, because the clone has no
`node_modules`. The consumer fence does not hold it: a change reaches every
app's next lint run with no sync, so the CHANGELOG marks it breaking.
_Avoid_: dev dependency (nothing lands in the app's `package.json` or tree:
the app's import points into the clone)

**`aps-sync` / `aps-drift`**:
Each consuming app's Makefile pair. `aps-sync` copies the package in (`src/`
→ `vendor/aps/common/src/`, the stub → `tests/stubs/`, `js/` → `src/aps/`);
`aps-drift` proves the committed copy equals the package. They are the
consumers' targets — this package has neither.
_Avoid_: publish, install (nothing is published, and the pair runs from the
app, never from here)

**Consumer fence**:
The consequence of the committed subtree: the package cannot move without
every consumer moving with it. A breaking change leaves recursos-humanos's,
estadistica's, totem's, territorio's and farmacia's `aps-drift` CI gates red
until each re-syncs and commits. epidemiologia consumes the JS half only and carries no drift gate —
the fence's one declared gap.
_Avoid_: version pin, breaking-change policy (there is no version and no
semver contract; the fence is the red gate itself)
