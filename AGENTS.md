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

## Work in progress

Spec #1 is unfinished. Before any work on it, read the "Handoff" comment on #1 (`gh issue view 1 --json comments`) and follow its Next steps.

- `main` and `spec-1-parcel-map` hold the same commits: #2 to #10, two small fixes and the first part of #12.
- `fix-map-rendering` and `ticket-11` are pushed, tested and ready to merge into `spec-1-parcel-map`, but not merged. Continue on them and do not restart the tickets.
- Git hooks run no tests. Run `composer test`, `npm test` and `npm run e2e` by hand before every merge.
- Merge commits skip the pre-commit hook, and a new PHP dependency needs `composer install` in the checkout. Run the checks after every merge.

Remove this section once PR #15 is ready for review.
