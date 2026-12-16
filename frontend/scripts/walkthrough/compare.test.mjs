import { readFileSync } from "node:fs";
import { expect, test } from "vitest";
import { compareMetrics, fpsMetrics, performanceTable, perfMetrics } from "./compare.mjs";

// Two real runs of `npm run perf -- --json` on the same build with the fixture data, recorded
// on 16. 12. 2026. The machine was busier during the first.
const fixture = (name) =>
  JSON.parse(readFileSync(new URL(`fixtures/${name}`, import.meta.url), "utf8"));
const first = perfMetrics(fixture("perf-base.json"));
const second = perfMetrics(fixture("perf-head.json"));

const row = (rows, name) => rows.find((candidate) => candidate.name === name);

test("marks a metric worse by its own direction: a lower score, a longer time", () => {
  const rows = compareMetrics(second, first);

  expect(row(rows, "Lighthouse mobile /mapa")).toMatchObject({ base: 78, head: 72, worse: true });
  expect(row(rows, "LCP mobile /")).toMatchObject({ base: 795, head: 845, worse: true });
  expect(row(rows, "Tile server time p95")).toMatchObject({ base: 2.96, head: 10.26, worse: true });
});

test("leaves a metric unmarked when it stayed the same or got better", () => {
  const rows = compareMetrics(first, second);

  expect(rows.filter(({ worse }) => worse)).toEqual([]);
  expect(row(rows, "Largest tile parcels")).toMatchObject({ base: 6309, head: 6309, worse: false });
  expect(row(rows, "Lighthouse mobile /")).toMatchObject({ base: 100, head: 100, worse: false });
});

test("tells for every metric whether the head meets the target of the spec", () => {
  const rows = compareMetrics(second, first);

  expect(row(rows, "Lighthouse mobile /")).toMatchObject({ met: true });
  expect(row(rows, "Lighthouse mobile /mapa")).toMatchObject({ met: false });
  expect(row(rows, "LCP mobile /mapa")).toMatchObject({ met: true });
  expect(row(rows, "Tile server time p95")).toMatchObject({ met: false });
  expect(row(rows, "JS bundle, brotli")).toMatchObject({ met: null });
});

// Two real runs of `npm run perf:fps -- --runs=2 --json` (scripts/fps.mjs of the branch
// fix-map-rendering) on the fixture data, recorded on 16. 12. 2026 with Chrome on the GPU.
test("takes the median of the FPS runs for every view", () => {
  const [runs] = Object.values(fixture("fps.json"));
  const metrics = fpsMetrics(runs);

  // okres pan: 53.28 and 59.75 FPS, parcels drawn after 1 543 and 1 594.1 ms
  expect(metrics.find(({ name }) => name === "okres: pan FPS")).toMatchObject({
    unit: "fps",
    better: "higher",
    target: { op: ">=", value: 60 },
  });
  expect(metrics.find(({ name }) => name === "okres: pan FPS").value).toBeCloseTo(56.5, 1);
  expect(
    metrics.find(({ name }) => name === "okres: parcels drawn, empty cache").value,
  ).toBeCloseTo(1568.6, 0);
  expect(metrics.find(({ name }) => name === "zoom 15: zoom FPS").value).toBeCloseTo(59.0, 1);
});

test("writes the comparison as a Markdown table with the worse metrics in bold", () => {
  const table = performanceTable(compareMetrics(second, first)).split("\n");

  expect(table.slice(0, 2)).toEqual([
    "| Metric | Target | Base | Head | |",
    "|---|---|---|---|---|",
  ]);
  expect(table).toContain(
    "| **Lighthouse mobile /mapa** | ≥ 95 | 78 | **72** | worse, target missed |",
  );
  expect(table).toContain("| Largest tile parcels | < 200 kB | 6.3 kB | 6.3 kB | |");
  expect(table).toContain("| JS bundle, brotli | | 465.6 kB | 465.6 kB | |");
});
