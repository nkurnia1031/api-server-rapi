## Agent skills

### Issue tracker

Issues and specs are tracked in GitHub Issues using the `gh` CLI. See `docs/agents/issue-tracker.md`.

### Triage labels

Use `needs-triage`, `needs-info`, `ready-for-agent`, `ready-for-human`, and `wontfix`. See `docs/agents/triage-labels.md`.

### Domain docs

This is a single-context repo. See `docs/agents/domain.md`.

### Issue implementation

Implement all issues directly on `main` in this repository. Do not create per-issue branches.

### Interactive questions

Always ask the user questions (including during `/grill-with-docs`, `/grill-me`, `/grilling`, and design clarifications) using an interactive selectable format (`ask_question` tool with selectable options and the recommended option listed first) instead of plain text questions.

## Browser testing

For browser or UI testing, always use Playwright headlessly. Use the repository's Playwright configuration and helpers when available. Use `agent-browser` for manual testing only when it is truly needed and Playwright cannot answer the question; file a separate GitHub issue describing the purpose and scope before running that manual test. Never commit credentials or browser auth state.
