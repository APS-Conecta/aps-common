# Index

One page per audience, one authority per fact. A small package needs a small
map — this table is all of it.

| Document | Mode | Reader | It is the authority for |
| --- | --- | --- | --- |
| [`README.md`](../README.md) | Reference | Anyone touching the package | what the package is, the section contract, how an app consumes it |
| [`CONTEXT.md`](../CONTEXT.md) | Reference | Contributors | the vocabulary — the four behavioral surfaces and the doctrine's terms |
| [`docs/adr/0001-committed-subtree-is-the-distribution.md`](adr/0001-committed-subtree-is-the-distribution.md) | Explanation | Contributors | why the committed subtree, not a publish, is the distribution |
| [`src/`](../src/) and [`js/`](../js/) | Reference | Consumers' developers | the public API — the source is the API; signatures are never restated |
| [`CHANGELOG.md`](../CHANGELOG.md) | Reference | Anyone touching the package | what changed, and when |

ADR numbers are addresses: a decision is never deleted, and the one that
replaces it links forward.
