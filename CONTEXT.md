# aps-common context

The vocabulary of the org's shared text rules — the words this package and its
consumers use for the four behavioral surfaces and the distribution doctrine.
It is a glossary only: how an app consumes the package is
[`README.md`](README.md)'s to state, and the distribution decision is
[ADR-0001](docs/adr/0001-committed-subtree-is-the-distribution.md)'s.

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
silent 200, never a 500 the person reading the screen cannot see. Three files
at two testability tiers: `src/Refusal.php`, the marker interface every
Invalid\*Exception implements — bare PHP, so the package's own suite loads it
in milliseconds; and the OCP-bound traits the apps' controllers mix in, never
loaded here — `src/Refuses.php`, and `src/RefusesOcs.php`, its `refuse` alone
inside the OCS envelope — the one documented exception to the no-OCP rule.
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

### Workbooks

**Workbook**:
An Excel file (.xlsx) as the apps exchange it: one sheet of rows of cells,
the shape the CSV dialect reads (`src/XlsxReader.php`, `src/XlsxWriter.php`).
A number is written as a number and a string as text; formulas, styles and
number formats are not read.
_Avoid_: document (here a Workbook holds rows of cells, nothing else)

### Loading

**Startup screen**:
What an app's mount point holds until its JavaScript starts
(`src/StartupScreen.php`): core's spinner centred in the app area, a status
«Cargando…» for screen readers, and the failure line, which names the app and
which CSS alone reveals after 20 s, so it shows when the script is broken. Vue
empties the mount point when the app starts, and no part of it is left.
_Avoid_: splash screen, noscript notice (it covers a script that fails, not
only one that is switched off)

**Spinner**:
The one drawing of a wait inside an app (`js/spinner.js` `Spinner`):
NcLoadingIcon with the startup screen's ring of 32 px and no text on screen,
named «Cargando…» for screen readers unless the caller names the wait, and at
20 px as the icon of a busy button, which is disabled and keeps its plain
label.
_Avoid_: loader, progress (it says that something is under way, never how far)

### Doctrine

**Byte-identical by doctrine**:
What ships here is extracted verbatim from the apps — the same bytes the apps
ran, not a re-inspired rewrite — because the copies it replaces had already
begun to drift. The doctrine binds
extractions; the drift gates hold them. A piece born in aps-common, like the
startup screen and the spinner, is written here once and copied from here.
_Avoid_: shared library, refactor (a library suggests a published dependency;
this is the same code, moved once)

**Committed subtree**:
The distribution is the `vendor/aps/common/src` subtree committed inside each
consuming app — plus `src/aps/` for the JS half — because release tarballs
are `git archive` of the tracked tree, so what ships must be tracked. The
decision and its consequences are ADR-0001's.
_Avoid_: vendored dependency, install ("vendored" means someone else's
tarball; nothing here is installed — it is committed)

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
until each re-syncs and commits. APS-Conecta/.github#117 adds ia, IntraVox
and epidemiologia (both halves) and side_menu (the JS half), each with a
drift gate in CI.
_Avoid_: version pin, breaking-change policy (there is no version and no
semver contract; the fence is the red gate itself)
