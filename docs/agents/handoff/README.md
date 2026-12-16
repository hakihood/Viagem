# Handoff: architecture work, December 2026

Written on 2026-12-16 for the agent that takes over. The full review with diagrams is in [architecture-review.html](architecture-review.html), seven candidates in all. The user wants candidates 1, 2 and 3 done, in that order.

| Candidate | State |
| --- | --- |
| 1. Publish a parcel change in one place | Done, merged in #17. |
| 2. One module for a list of parcels with prices and totals | Done, merged in this PR. |
| 3. One owner for what a tap on a parcela means | Not designed. Needs decisions from the user first. |
| 4 to 7 | Skipped by the user. |

## What the user asked for

- Few tests: one per acceptance criterion. Otherwise the formatter, linter and static analysis are enough. The existing tests must keep passing.
- When candidate 1 is finished, push the branch and merge it to `main`. This was said about candidate 1 only.
- Run only the tests of the acceptance criteria and of the touched parts. Run the full suite only when the user asks, or when the change touches what most of the app uses, and ask first.
- The project rules in `AGENTS.md` apply, including Czech for ADRs and the README.

## Candidate 1: publish a parcel change in one place

### Why

`ruian:import` and `ruian:sync` each spell out the same order of steps: lock, derived data, tiles, dates. The copies have drifted.

### Agreed design

`ParcelPublishing` in `src/Ruian/`, with two methods:

```php
/** @param Closure(): bool $work  whether any parcel changed */
public function publish(Closure $work, Closure $log): void;

/** Only the lock, for overlays:import. */
public function exclusively(Closure $work): mixed;
```

`publish` does this, in order:

1. Takes the RÚIAN lock, now in `RuianStore::exclusively()`.
2. Remembers whether the tiles are current, which means that the `ruian-tiles` date exists and equals the `ruian` date. Then it removes the `ruian-tiles` date, always before the work starts.
3. Runs `$work`.
4. If nothing changed and the tiles were current, records `ruian-tiles` with the new `ruian` date, says that the tiles stay as they are, and stops. No rebuild and no steps after publishing.
5. Otherwise runs what other modules derive from the parcels, calls `TileStore::rebuild()` once and records `ruian-tiles` with the `ruian` date. A failure here fails the run and leaves the old tiles live.
6. Releases the lock, then runs the steps after publishing (basemap, terrain). It catches the failure of each step, reports which command to run by hand, goes on to the next step, and the run still succeeds.

Other decisions:

- `ruian:import` and `ruian:sync` use `publish` and keep only their options and output. An import always reports a change, `--municipality` imports included.
- `overlays:import` holds the lock for its whole run through `exclusively` and still rebuilds the tiles itself. Without the lock, an overlay import during a first RÚIAN import cuts Q100 and protected areas to the obce imported so far.
- `tiles:rebuild` stays as it is.
- `ParcelListeners` becomes the only registry, with one method for data derived before the tiles and one for steps after publishing. `AfterImport` goes away. The registry stays separate from `ParcelPublishing`, because modules register in `wire()`, where building `ParcelPublishing` would open a database connection.
- Basemap and terrain now follow every publish, a sync included. Both `refresh()` methods download only when the file is missing or the territory changed.
- `Migrator` gets a lock number of its own. It shares 72_616_701 with `RuianStore`, so an app container that restarts during an import waits before it serves the site. 72_616_702 is taken by `TileStore`. Accepted cost: a migration can run in the middle of an import and make it fail, and the next sync then recovers with a full import.
- `ruian-tiles` stays visible in `/api/datasets`. The frontend does not use it.
- No `GLOSSARY.md` entry and no new ADR.

### Acceptance criteria, one new test each

All through the console commands, as `tests/Pest.php` asks.

1. When a change file touches none of our parcels, `ruian:sync` keeps the live tiles.
   - Fails today: `ChangeSync.php:85` moves the `ruian` date, so the comparison in `SyncCommand.php:74` never matches.
   - The fixture of 2026-12-01 appears to touch no parcel of Jičín (572659) or Veliš (573728), so importing only one of them should do. Not confirmed yet.
2. `migrate` finishes while an import holds its lock.
   - `TestDatabase::connect()` gives a second connection that can hold the lock. Set a lock timeout so that the test fails instead of hanging.
3. `ruian:sync` on an empty database also cuts the basemap.
   - Delete `basemap.pmtiles` first, as `BasemapTest.php` does.

No new tests for the `overlays:import` lock, a failed step after publishing, or removing the `ruian-tiles` date early.

### Order of work

1. Stop the unneeded tile rebuild, failing test first.
2. Give migrations their own lock, failing test first.
3. Add `ParcelPublishing` and move the three commands onto it.
4. Update ADR 0008, and the README section that says only an import cuts the basemap and the terrain. Also check the docblocks in `src/Basemap/` that name `ruian:import`.
5. Review the branch, run `composer check` and `composer test`, push and merge to `main`.

### State of the checkout

- The `tools` image lacked PHP extensions, so `composer install` failed. A rebuild (`docker compose build tools`) was stopped partway through the command that also ran `composer install` and the tests. `vendor/` is there now, but the test suite has not been run, so there is no baseline result. Run `docker compose run --rm tools composer test` before the first change.
- The defects were found by reading the code. None has been reproduced yet.

## Candidate 2: a list of parcels with prices and totals

Done. Decisions:

- A parcel the cadastre cancelled counts in no total of a nabídka or a kampaň. It is counted apart as `cancelled`.
- The offer page keeps a cancelled parcel in its list and says how many there are.
- The price rule lives only in `ParcelValuation`: `basePrices()` for many parcels, `find()` for one. The offer, the kampaň and the admin map all use it.
- `ParcelLists` and `ParcelList` in `src/Parcels` give a list of parcels by id, with its totals.
- The `parcelCount` of the offers list is unchanged.

## Candidate 3: what a tap on a parcela means

Read card 3 of the review. Three modes of the map live in three state variables and two refs in `MapPage.tsx`, and only map taps check them.

- Defect to fix with it: a parcela picked in the search during a nabídka opens its detail hidden behind the offer panel.
- The user has to decide what a search does while someone is selecting parcels.

## How to work on 2 and 3

Design each with the user before writing code: the `grilling` skill, questions in rounds, each with a recommended answer. Use a branch of its own for each, after candidate 1 is in `main`, and ask before merging.

Delete this folder when candidate 3 is done.
