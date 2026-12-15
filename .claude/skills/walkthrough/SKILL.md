---
name: walkthrough
description: Walk through the app in a browser, measure it against the target branch and write the PR body with screenshots and a performance table. Use when a pull request needs its body or its evidence, or when asked for a walkthrough of the app.
---

Builds the head and the base of a pull request side by side with full okres Jičín, drives both like a visitor and like the admin, and turns the result into the PR body. The scripts live in `frontend/scripts/walkthrough/`, their headers say what each writes.

Two rules hold the whole way through:

- **No cadastre data.** Both stacks run with an empty `CADASTRE_API_KEY`. `run.mjs` stops before a cadastre answer reaches the page if a stack has a key.
- **Images only on `pr-evidence`.** Screenshots stay in the scratchpad until `report.mjs --publish` commits them to that branch. The working branch never gets an image.

## 1. Two stacks

- **head**: the branch of the pull request, in its own worktree.
- **base**: the target branch (`gh pr view <n> --json baseRefName`), checked out with `git worktree add <scratchpad>/base <base>`.

Give each its own `COMPOSE_PROJECT_NAME` and `HTTP_PORT`, free ones according to `docker compose ls`, and export them with `CADASTRE_API_KEY=` before every docker command. Start each with `docker compose up -d --build`, then check `curl -s localhost:<port>/api/health`.

Done when both answer healthy and `docker compose config | head -1` named the right project each time.

## 2. Full okres data

Import okres Jičín and its overlays into each stack with the commands in the README section "Spuštění", one stack after the other. They download hundreds of MB and keep the database busy.

Done when the map of each stack shows parcels across the whole okres, not just Jičín.

For a quick check of the skill itself, `npm run e2e:data` loads the fixture instead. The performance targets of the spec only mean something with the full okres.

## 3. Measure

The machine does nothing else meanwhile: no other stack imports, no test suite runs. In `frontend/` of the head worktree, for each build in turn with `BASE_URL` on its stack and `<dir>` a folder per build in the scratchpad:

```sh
npm run perf -- --json > <dir>/perf.json
node scripts/walkthrough/run.mjs --out=<dir>
```

Then once, for both builds in alternation:

```sh
BASE_URL=<head url> npm run perf:fps -- --compare=<base url> --json > <scratchpad>/fps.json
```

Done when both folders hold `perf.json`, `walkthrough.json` and the screenshots, and `fps.json` has both URLs.

## 4. Look

Open the screenshots of the head. A blank map, a missing panel or an error is a finding for the PR, not something to retake until it goes away. Add a step to `run.mjs` for every screen the pull request adds, and rerun it.

Done when every screenshot shows what its caption says.

## 5. Report

```sh
node scripts/walkthrough/report.mjs --base=<base dir> --head=<head dir> --fps=<scratchpad>/fps.json \
  --publish=pr-<n>/<short head sha> --repository=hakihood/Viagem > <scratchpad>/evidence.md
git push origin pr-evidence
```

Every **worse** row is either noise or a regression. Measure that build again: a row that is worse twice is a regression, and the PR body says why it is worth it or the PR fixes it first.

Done when every worse row is explained.

## 6. PR body

Write the body with the `pr` skill. Its Evidence section is `evidence.md`: the performance table and the screenshots. Save it with `gh pr edit <n> --body-file <file>`.

## 7. Clean up

`docker compose down -v` for both projects and `git worktree remove` for the base. Leave `pr-evidence` as it is: the PR links its commits.
