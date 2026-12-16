/**
 * Prints the evidence for a pull request as Markdown: the performance table of base and head,
 * with every metric that got worse in bold, and the screenshots of the head.
 *
 * Usage:
 *   node scripts/walkthrough/report.mjs --base=<directory> --head=<directory> [--fps=<file>]
 *     [--publish=<folder> --repository=<owner/name>]
 *
 * Each directory holds perf.json (npm run perf -- --json) and the output of run.mjs. --fps is
 * the output of npm run perf:fps -- --compare=<URL> --json, which measures both builds in turns.
 * With --publish the screenshots of the head go to that folder on the branch pr-evidence and
 * the table links them there. Push the branch afterwards. Without it the table links local files.
 */

import { readFileSync } from "node:fs";
import { join, resolve } from "node:path";
import {
  compareMetrics,
  fpsMetrics,
  lighthouseMetrics,
  performanceTable,
  perfMetrics,
} from "./compare.mjs";
import { publishEvidence, screenshotGallery } from "./evidence.mjs";

const argument = (name) =>
  process.argv.find((value) => value.startsWith(`--${name}=`))?.slice(name.length + 3);
const read = (path) => JSON.parse(readFileSync(path, "utf8"));

const fps = argument("fps") === undefined ? null : read(argument("fps"));

/** Every metric of one build, from its directory. */
function metricsOf(directory) {
  const walkthrough = read(join(directory, "walkthrough.json"));
  const runs = fps?.[walkthrough.baseUrl];
  return {
    walkthrough,
    metrics: [
      ...perfMetrics(read(join(directory, "perf.json"))),
      ...lighthouseMetrics(walkthrough.lighthouseDesktop, "desktop"),
      ...(runs ? fpsMetrics(runs) : []),
    ],
  };
}

const base = metricsOf(argument("base"));
const head = metricsOf(argument("head"));

const files = head.walkthrough.screenshots.map(({ file }) => resolve(argument("head"), file));
const folder = argument("publish");
const urls =
  folder === undefined
    ? Object.fromEntries(files.map((path) => [path.split("/").at(-1), path]))
    : publishEvidence({
        cwd: process.cwd(),
        repository: argument("repository"),
        directory: folder,
        files,
      }).urls;

console.log(`### Performance

Base ${base.walkthrough.baseUrl}, head ${head.walkthrough.baseUrl}. Chrome drew with ${head.walkthrough.renderer}.

${performanceTable(compareMetrics(base.metrics, head.metrics))}

### Screenshots

${screenshotGallery(head.walkthrough.screenshots, urls)}`);
