# Domain Docs

How the engineering skills should consume this repo's domain documentation when exploring the codebase.

## Before exploring, read these

- `GLOSSARY.md` at the repo root.
- `docs/adr/` for decisions that touch the area you're about to work in.

If these files don't exist, proceed silently. Don't flag their absence or suggest creating them upfront; create them lazily when terms or decisions are resolved.

## File structure

This is a single-context repo:

/
├── GLOSSARY.md
├── docs/
│   └── adr/
└── src/

## Use the glossary's vocabulary

When an output names a domain concept (in an issue title, refactor proposal, hypothesis, or test name), use the term as defined in `GLOSSARY.md`. If the needed concept isn't in the glossary, reconsider the terminology or note the gap for `/domain-modeling`.

## Flag ADR conflicts

If an output contradicts an existing ADR, surface the conflict explicitly rather than silently overriding it.
