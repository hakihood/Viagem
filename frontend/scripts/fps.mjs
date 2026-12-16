/**
 * Measures how fast the map shows and moves the parcels, in the installed Google Chrome with
 * its GPU, and prints it:
 *
 * - the time from navigation until every visible parcel is drawn, with an empty and a warm cache
 * - the blocking of the main thread by then, the part of every long task over 50 ms
 * - the total duration of map worker tasks by then, and per loaded parcel tile
 * - frame times while panning and zooming the whole okres, at zoom 11.5 and at zoom 15
 * - the time one frame takes to draw when the GPU has to finish it, which the 60 Hz of the
 *   screen hides
 *
 * Usage: npm run perf:fps, with the stack running on BASE_URL (http://localhost:8080 by default)
 * and the full okres imported. Options:
 *
 *   --compare=<URL>  measures another build too, taking turns with BASE_URL, so the load of
 *                    the machine hits both alike
 *   --runs=<n>       how often to measure each, 3 by default. The table shows the median run
 *                    and the spread from the best to the worst
 *   --json           prints every run as JSON instead of a table
 *
 * Meant for a machine that does nothing else. Read the spread before trusting a difference.
 */

import { chromium } from "@playwright/test";

const BASE_URL = process.env.BASE_URL ?? "http://localhost:8080";
const argument = (name) =>
  process.argv.find((value) => value.startsWith(`--${name}=`))?.slice(name.length + 3);
const RUNS = Number(argument("runs") ?? 3);
const URLS = [BASE_URL, argument("compare")].filter((url) => url !== undefined);

/** Every view around Jičín is named by its zoom. The whole okres is the map's own first view. */
const VIEWS = [
  { name: "okres", hash: "" },
  { name: "zoom 11.5", hash: "#11.5/50.436/15.3507" },
  { name: "zoom 15", hash: "#15/50.436/15.3507" },
];

/** A laptop screen with the usual two device pixels per CSS pixel. */
const SCREEN = { viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2 };

/** 60 frames per second, the target of the spec (issue #1). */
const FRAME_TARGET_MS = 1000 / 60;

/** @param {number[]} values @param {number} share */
function percentile(values, share) {
  const sorted = values.toSorted((a, b) => a - b);
  return sorted[Math.max(0, Math.ceil(share * sorted.length) - 1)] ?? 0;
}

/**
 * Runs in the page before its own scripts. It finds the map through the React component that
 * holds it, so the app carries no code for the measurement and older builds work too.
 */
function watchMap() {
  // The page gets this function alone, so its helper cannot live outside.
  // oxlint-disable-next-line unicorn/consistent-function-scoping
  const findMap = () => {
    const wrapper = document.querySelector('[data-testid="map"]');
    const key = wrapper && Object.keys(wrapper).find((name) => name.startsWith("__reactFiber$"));
    for (let fiber = key && wrapper[key]; fiber; fiber = fiber.return) {
      for (let hook = fiber.memoizedState; hook?.next !== undefined; hook = hook.next) {
        if (typeof hook?.memoizedState?.redraw === "function") return hook.memoizedState;
      }
    }
    return null;
  };
  const measured = { map: null, parcelsDrawn: null, longTasks: [] };
  window.measured = measured;
  new PerformanceObserver((list) => {
    for (const { startTime, duration } of list.getEntries()) {
      measured.longTasks.push({ startTime, duration });
    }
  }).observe({ type: "longtask", buffered: true });
  const look = () => {
    const map = findMap();
    if (map === null) {
      requestAnimationFrame(look);
      return;
    }
    measured.map = map;
    const check = () => {
      if (map.getSource("parcels") === undefined || !map.isSourceLoaded("parcels")) return;
      map.off("render", check);
      // Reading a pixel waits until the GPU has drawn the frame.
      const gl = map.getCanvas().getContext("webgl2");
      gl.readPixels(0, 0, 1, 1, gl.RGBA, gl.UNSIGNED_BYTE, new Uint8Array(4));
      measured.parcelsDrawn = performance.now();
    };
    map.on("render", check);
  };
  requestAnimationFrame(look);
}

/** Runs in the page: moves the map like a hand would, one input event per frame. */
async function moveMap(kind) {
  const canvas = window.measured.map.getCanvas();
  const { width, height } = canvas.getBoundingClientRect();
  const at = (x, y) => ({
    bubbles: true,
    cancelable: true,
    clientX: width / 2 + x,
    clientY: height / 2 + y,
    button: 0,
    buttons: 1,
  });
  const FRAMES = 240;
  const times = [];
  if (kind === "pan") canvas.dispatchEvent(new MouseEvent("mousedown", at(0, 0)));
  let start = 0;
  await new Promise((resolve) => {
    const frame = (time) => {
      times.push(time);
      start ||= time;
      // The path follows the clock, so a slow build does not get an easier one.
      const progress = (time - start) / 4000;
      if (progress >= 1 || times.length > 4 * FRAMES) {
        resolve();
        return;
      }
      const angle = progress * 4 * Math.PI;
      if (kind === "pan") {
        const move = at(350 * Math.sin(angle), 200 * Math.sin(2 * angle));
        canvas.dispatchEvent(new MouseEvent("mousemove", move));
      } else {
        // In and back out, twice.
        const wheel = { ...at(0, 0), buttons: 0, deltaY: -12 * Math.cos(angle), ctrlKey: true };
        canvas.dispatchEvent(new WheelEvent("wheel", wheel));
      }
      requestAnimationFrame(frame);
    };
    requestAnimationFrame(frame);
  });
  if (kind === "pan") canvas.dispatchEvent(new MouseEvent("mouseup", { ...at(0, 0), buttons: 0 }));
  return times.slice(1).map((time, index) => time - times[index]);
}

/** Runs in the page: the time of one whole frame including the GPU, in ms. */
function drawCost() {
  const { map } = window.measured;
  const gl = map.getCanvas().getContext("webgl2");
  const pixel = new Uint8Array(4);
  const costs = [];
  // The GPU raises its clock only under load, so the first frames would look slower.
  for (let index = 0; index < 120; index++) {
    const start = performance.now();
    map.redraw();
    gl.readPixels(0, 0, 1, 1, gl.RGBA, gl.UNSIGNED_BYTE, pixel);
    if (index >= 60) costs.push(performance.now() - start);
  }
  return costs;
}

/** Runs in the page: the name of the GPU, which tells a software renderer. */
function rendererName() {
  const gl = document.createElement("canvas").getContext("webgl2");
  const info = gl?.getExtension("WEBGL_debug_renderer_info");
  return info ? String(gl.getParameter(info.UNMASKED_RENDERER_WEBGL)) : "none";
}

/** Opens a view and waits for its parcels. */
async function open(page, url) {
  // A new hash alone would not load the page again.
  await page.goto("about:blank");
  await page.goto(url);
  await page.waitForFunction(() => window.measured?.parcelsDrawn, null, { timeout: 120_000 });
  return page.evaluate(() => {
    const { parcelsDrawn, longTasks } = window.measured;
    return {
      parcelsMs: parcelsDrawn,
      blockingMs: longTasks
        .filter(({ startTime }) => startTime < parcelsDrawn)
        .reduce((sum, { duration }) => sum + Math.max(0, duration - 50), 0),
      longestTaskMs: Math.max(0, ...longTasks.map(({ duration }) => duration)),
    };
  });
}

/**
 * Sum the elapsed durations of worker tasks until parcels are drawn. Chrome on Windows
 * omits thread CPU time (tdur), so use the same wall clock (dur) across all machines.
 */
async function workerTime(browser, page, url) {
  let tiles = 0;
  const count = (response) => {
    if (/\/api\/tiles\/[^/]+\/parcels\/\d/.test(response.url()) && response.status() === 200) {
      tiles++;
    }
  };
  page.context().on("response", count);
  await browser.startTracing(page, { categories: ["disabled-by-default-devtools.timeline"] });
  await open(page, url);
  const { traceEvents } = JSON.parse((await browser.stopTracing()).toString());
  const workers = new Set(
    traceEvents
      .filter(({ name, args }) => name === "thread_name" && /DedicatedWorker/.test(args.name))
      .map(({ pid, tid }) => `${pid}/${tid}`),
  );
  const busy = traceEvents
    .filter(
      ({ name, ph, pid, tid }) => ph === "X" && name === "RunTask" && workers.has(`${pid}/${tid}`),
    )
    .reduce((sum, { dur }) => sum + dur / 1000, 0);
  if (!Number.isFinite(busy) || busy <= 0 || tiles === 0) {
    throw new Error(`Incomplete worker trace for ${url}: ${tiles} parcel tiles, ${busy} ms`);
  }
  return { workerMs: busy, tiles };
}

/** Everything once, each part in a fresh context, so each first load has an empty cache. */
async function measure(baseUrl) {
  const browser = await chromium.launch({
    channel: "chrome",
    args: [
      "--enable-gpu",
      "--ignore-gpu-blocklist",
      // Forcing Metal on Windows silently switches Chrome to software rendering.
      ...(process.platform === "darwin" ? ["--use-angle=metal"] : []),
    ],
  });
  try {
    const run = { views: {} };
    for (const { name, hash } of VIEWS) {
      const url = `${baseUrl}/mapa${hash}`;
      // oxlint-disable no-await-in-loop -- measurements must not disturb each other
      const context = await browser.newContext(SCREEN);
      await context.addInitScript(watchMap);
      const page = await context.newPage();
      const cold = await open(page, url);
      const warm = await open(page, url);
      run.renderer = await page.evaluate(rendererName);
      await page.waitForTimeout(1000);
      const draw = await page.evaluate(drawCost);
      const moves = {};
      for (const kind of ["pan", "zoom"]) {
        const frames = await page.evaluate(moveMap, kind);
        moves[kind] = {
          medianMs: percentile(frames, 0.5),
          p95Ms: percentile(frames, 0.95),
          worstMs: Math.max(...frames),
          fps: (1000 * frames.length) / frames.reduce((sum, time) => sum + time, 0),
        };
        await page.waitForTimeout(500);
      }
      await context.close();
      const traced = await browser.newContext(SCREEN);
      await traced.addInitScript(watchMap);
      const worker = await workerTime(browser, await traced.newPage(), url);
      await traced.close();
      // oxlint-enable no-await-in-loop
      run.views[name] = { cold, warm, worker, drawMs: percentile(draw, 0.5), moves };
    }
    if (/swiftshader|llvmpipe|none/i.test(run.renderer)) {
      throw new Error(`Chrome draws without a GPU: ${run.renderer}`);
    }
    return run;
  } finally {
    await browser.close();
  }
}

/** One row of the table. */
const metric = (label, unit, value) => ({ label, unit, value });

const results = new Map(URLS.map((url) => [url, []]));
for (let index = 0; index < RUNS; index++) {
  // Every other round goes the other way round, so neither build always comes first.
  for (const url of index % 2 === 0 ? URLS : URLS.toReversed()) {
    // oxlint-disable-next-line no-await-in-loop
    results.get(url).push(await measure(url));
  }
}

if (process.argv.includes("--json")) {
  console.log(JSON.stringify(Object.fromEntries(results), null, 2));
} else {
  const metrics = [
    metric("Parcels drawn, empty cache", " ms", (view) => view.cold.parcelsMs),
    metric("Parcels drawn, warm cache", " ms", (view) => view.warm.parcelsMs),
    metric("Main thread blocked until then", " ms", (view) => view.cold.blockingMs),
    metric("Longest task", " ms", (view) => view.cold.longestTaskMs),
    metric("Worker tasks, total duration", " ms", (view) => view.worker.workerMs),
    metric("The same per parcel tile", " ms", (view) => view.worker.workerMs / view.worker.tiles),
    metric("One frame with the GPU", " ms", (view) => view.drawMs),
    ...["pan", "zoom"].flatMap((kind) => [
      metric(`${kind} FPS`, "", (view) => view.moves[kind].fps),
      metric(`${kind} frame median`, " ms", (view) => view.moves[kind].medianMs),
      metric(`${kind} frame p95`, " ms", (view) => view.moves[kind].p95Ms),
      metric(`${kind} frame worst`, " ms", (view) => view.moves[kind].worstMs),
    ]),
  ];
  const renderer = results.get(BASE_URL)[0].renderer;
  console.log(
    `${RUNS} runs, median (best to worst run), target ${FRAME_TARGET_MS.toFixed(1)} ms per frame`,
  );
  console.log(`Renderer: ${renderer}\n`);
  console.log(`| View | Metric | ${URLS.join(" | ")} |\n|---|---|${"---|".repeat(URLS.length)}`);
  for (const { name } of VIEWS) {
    for (const { label, unit, value } of metrics) {
      const cells = URLS.map((url) => {
        const values = results.get(url).map((run) => value(run.views[name]));
        const digits = Math.max(...values) < 100 ? 1 : 0;
        const [middle, low, high] = [0.5, 0, 1].map((share) =>
          percentile(values, share).toFixed(digits),
        );
        return `${middle}${unit} (${low} to ${high})`;
      });
      console.log(`| ${name} | ${label} | ${cells.join(" | ")} |`);
    }
  }
}
