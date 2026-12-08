# AGENTS.md — aps-common

## Agent skills

### Issue tracker

GitHub Issues on `APS-Conecta/aps-common`, via the `gh` CLI. See `docs/agents/issue-tracker.md`.

### Triage labels

Canonical vocabulary, unmodified: `needs-triage`, `needs-info`, `ready-for-agent`, `ready-for-human`,
`wontfix`. All five exist on the repo. See `docs/agents/triage-labels.md`.

### Domain docs

Single-context: [`CONTEXT.md`](CONTEXT.md) for the vocabulary, [`docs/adr/`](docs/adr/) for the
decisions. See `docs/agents/domain.md`.

## Code style

One per language, each language's standard tool as shipped (rule 13 of
[«Estándares de código»](https://aps-conecta.github.io/documentation/desarrollo/estandares-de-codigo.html)): the
Makefile's `style` target, the first step of its `test` target, checks it, and its `format` target writes what the
tools fix.
