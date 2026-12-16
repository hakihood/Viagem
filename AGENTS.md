## Agent skills

### Issue tracker

Issues live in GitHub Issues (hakihood/Viagem), via the gh CLI. See `docs/agents/issue-tracker.md`.

### Triage labels

The five default labels (needs-triage, needs-info, ready-for-agent, ready-for-human, wontfix). See `docs/agents/triage-labels.md`.

### Domain docs

Single-context: GLOSSARY.md + docs/adr/ at the repo root. See `docs/agents/domain.md`.

## Language and style

- Czech: user documentation (`README.md`, `docs/`, `GLOSSARY.md`, ADRs) and all UI text.
- English: everything else, including code, comments, commit messages, branch names, issues, specs, tickets and PR bodies.
- Czech documentation is short, plain and human. Do not use dashes as punctuation, exclamation marks or semicolons. Prefer short sections and lists.
- Never write time estimates anywhere.
- Every fact shown in the UI or written in docs must be verified against a primary source, with the source listed in `docs/zdroje-dat.md`. If a value is derived or approximate, say so and state the deviation.
- No invented data, in the app or in tests. Test fixtures are real excerpts downloaded from the source or real recorded API responses.

