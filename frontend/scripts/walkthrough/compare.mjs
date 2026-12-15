/**
 * Turns the measurements of two builds into one performance table: every metric of the base
 * and the head, whether the head got worse, and whether it meets the target of the spec.
 *
 * A metric is { name, value, unit, better, target }: unit is "score", "ms", "bytes" or "fps",
 * better is "higher" or "lower", target is { op: ">=" | "<", value } or null.
 */

/** The targets of the spec (issue #1), the same as in scripts/perf.mjs. */
export const TARGETS = {
  lighthouse: { op: ">=", value: 95 },
  lcpMs: { op: "<", value: 1000 },
  tileBytes: { op: "<", value: 200_000 },
  tileP95Ms: { op: "<", value: 5 },
  fps: { op: ">=", value: 60 },
};

const metric = (name, value, unit, better, target = null) => ({
  name,
  value,
  unit,
  better,
  target,
});

/**
 * The Lighthouse runs of one profile, as `npm run perf -- --json` writes them.
 * @param {{ page: string, score: number, lcpMs: number }[]} runs
 * @param {"mobile" | "desktop"} profile
 */
export function lighthouseMetrics(runs, profile) {
  return runs.flatMap(({ page, score, lcpMs }) => [
    metric(`Lighthouse ${profile} ${page}`, score, "score", "higher", TARGETS.lighthouse),
    metric(`LCP ${profile} ${page}`, lcpMs, "ms", "lower", TARGETS.lcpMs),
  ]);
}

/** Everything `npm run perf -- --json` measures. */
export function perfMetrics(perf) {
  return [
    ...lighthouseMetrics(perf.lighthouse, "mobile"),
    metric("JS bundle, brotli", perf.bundle.brotli, "bytes", "lower"),
    ...perf.tiles.layers.map(({ layer, largestBytes }) =>
      metric(`Largest tile ${layer}`, largestBytes, "bytes", "lower", TARGETS.tileBytes),
    ),
    metric("Tile server time p95", perf.tiles.serverMs.p95, "ms", "lower", TARGETS.tileP95Ms),
  ];
}

/** @param {number[]} values */
function median(values) {
  const sorted = values.toSorted((a, b) => a - b);
  const middle = Math.floor(sorted.length / 2);
  return sorted.length % 2 === 1 ? sorted[middle] : (sorted[middle - 1] + sorted[middle]) / 2;
}

/**
 * The median of the runs of `npm run perf:fps -- --json` for one build, per view of the map.
 * @param {{ views: Record<string, any> }[]} runs
 */
export function fpsMetrics(runs) {
  const metrics = [];
  for (const view of Object.keys(runs[0].views)) {
    const of = (read) => median(runs.map((run) => read(run.views[view])));
    metrics.push(
      metric(
        `${view}: parcels drawn, empty cache`,
        of((v) => v.cold.parcelsMs),
        "ms",
        "lower",
      ),
      metric(
        `${view}: parcels drawn, warm cache`,
        of((v) => v.warm.parcelsMs),
        "ms",
        "lower",
      ),
      metric(
        `${view}: main thread blocked`,
        of((v) => v.cold.blockingMs),
        "ms",
        "lower",
      ),
    );
    for (const kind of ["pan", "zoom"]) {
      metrics.push(
        metric(
          `${view}: ${kind} FPS`,
          of((v) => v.moves[kind].fps),
          "fps",
          "higher",
          TARGETS.fps,
        ),
        metric(
          `${view}: ${kind} frame p95`,
          of((v) => v.moves[kind].p95Ms),
          "ms",
          "lower",
        ),
      );
    }
  }
  return metrics;
}

const meets = (value, { op, value: limit }) => (op === ">=" ? value >= limit : value < limit);

/**
 * Pairs the metrics of base and head by name. A metric only one side has keeps null on the
 * other and is never marked worse.
 */
export function compareMetrics(base, head) {
  const names = [...new Set([...base, ...head].map(({ name }) => name))];
  return names.map((name) => {
    const before = base.find((candidate) => candidate.name === name);
    const after = head.find((candidate) => candidate.name === name);
    const { unit, better, target } = after ?? before;
    const worse =
      before !== undefined &&
      after !== undefined &&
      (better === "higher" ? after.value < before.value : after.value > before.value);
    return {
      name,
      unit,
      target,
      base: before?.value ?? null,
      head: after?.value ?? null,
      worse,
      met: target === null || after === undefined ? null : meets(after.value, target),
    };
  });
}

/** @param {number | null} value @param {string} unit */
function formatted(value, unit) {
  if (value === null) return "n/a";
  switch (unit) {
    case "bytes":
      return `${Number((value / 1000).toFixed(1))} kB`;
    case "ms":
      return `${Number(value.toFixed(2))} ms`;
    case "fps":
      return value.toFixed(1);
    default:
      return String(value);
  }
}

/** The rows of compareMetrics as a Markdown table, the worse metrics in bold. */
export function performanceTable(rows) {
  const lines = ["| Metric | Target | Base | Head | |", "|---|---|---|---|---|"];
  for (const { name, unit, target, base, head, worse, met } of rows) {
    const goal =
      target === null ? "" : `${target.op === ">=" ? "≥" : "<"} ${formatted(target.value, unit)}`;
    const notes = [worse ? "worse" : null, met === false ? "target missed" : null].filter(Boolean);
    const cells = [
      worse ? `**${name}**` : name,
      goal,
      formatted(base, unit),
      worse ? `**${formatted(head, unit)}**` : formatted(head, unit),
      notes.join(", "),
    ];
    lines.push(`| ${cells.join(" | ")} |`.replaceAll("|  |", "| |"));
  }
  return lines.join("\n");
}
