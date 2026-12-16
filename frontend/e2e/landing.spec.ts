import { expect, test, type Page } from "@playwright/test";
import { contextsOf, recordContexts } from "./contexts";

async function sceneDrawn(page: Page): Promise<void> {
  await expect(page.getByTestId("landing-scene")).toHaveAttribute("data-drawn", "true", {
    timeout: 20_000,
  });
}

/** Waits until the scene stops drawing and returns how many times it drew. */
async function drawsWhenStill(page: Page): Promise<number> {
  let before = -1;
  await expect(async () => {
    const [scene] = await contextsOf(page);
    const draws = scene?.draws ?? 0;
    const still = draws === before;
    before = draws;
    expect(still).toBe(true);
  }).toPass({ intervals: [1000], timeout: 30_000 });
  return before;
}

// The stack needs the fixture parcels first: `npm run e2e:data`.
test("the landing page tells its story over the real terrain and mosaic", async ({
  page,
  baseURL,
}) => {
  const requests: string[] = [];
  page.on("request", (request) => requests.push(request.url()));
  const errors: string[] = [];
  page.on("pageerror", (error) => errors.push(error.message));
  await recordContexts(page);
  // No outside service is reachable, as on a network that only has our server.
  const outside = (url: URL) => !url.href.startsWith(baseURL ?? "");
  await page.route(outside, (route) => route.abort("internetdisconnected"));

  await page.goto("/");
  await expect(page.getByRole("heading", { name: "Mapa parcel okresu Jičín" })).toBeVisible();
  await sceneDrawn(page);

  // The fixture has 289 parcels of one obec.
  await expect(page.getByRole("heading", { name: "289 parcel" })).toBeAttached();
  const paths = requests.map((url) => new URL(url).pathname);
  expect(paths).toContain("/data/terrain.pmtiles");
  expect(paths).toContain("/data/mosaic.png");
  // Nothing is even asked from anywhere else.
  expect(requests.filter((url) => outside(new URL(url)))).toEqual([]);

  // The opening ends, a scroll moves the camera, and then the scene stands still again.
  const opened = await drawsWhenStill(page);
  expect(opened).toBeGreaterThan(1);
  await page.evaluate(() => window.scrollTo(0, window.innerHeight * 2));
  expect(await drawsWhenStill(page)).toBeGreaterThan(opened + 1);

  // The button to the map stays on the screen. Leaving the page frees the WebGL context.
  await page.getByRole("link", { name: "Otevřít mapu" }).click();
  await expect(page).toHaveURL(/\/mapa/);
  await expect.poll(async () => (await contextsOf(page))[0]?.lost).toBe(true);
  expect(errors).toEqual([]);
});

test("a map built ahead works when taken over while it still loads tiles", async ({ page }) => {
  await page.goto("/");
  const link = page.getByRole("link", { name: "Otevřít mapu" });
  // Hovering builds the map out of sight, and its first load finishes before the click.
  await link.hover();
  await page.waitForLoadState("networkidle");

  // Tiles the new view asks for from now on arrive late.
  await page.route(/\/api\/tiles\/|\/data\/basemap/, async (route) => {
    await new Promise((resolve) => setTimeout(resolve, 4000));
    await route.continue().catch(() => {});
  });
  await page.setViewportSize({ width: 1500, height: 1000 });
  await link.click();

  // The zoom button only appears once the map page has the map ready.
  await expect(page.getByRole("button", { name: "Přiblížit" })).toBeVisible({ timeout: 10_000 });
});

test("reduced motion stops the animation of the landing page", async ({ page }) => {
  await page.emulateMedia({ reducedMotion: "reduce" });
  await recordContexts(page);
  await page.goto("/");
  await sceneDrawn(page);
  const drawn = await drawsWhenStill(page);

  await page.evaluate(() => window.scrollTo(0, window.innerHeight * 2));
  await expect(page.getByRole("heading", { name: /^Zemědělská půda/ })).toBeInViewport();

  expect(await drawsWhenStill(page)).toBe(drawn);
  // Only the first view, drawn for its first size and perhaps once more, never an animation.
  expect(drawn).toBeLessThanOrEqual(3);
});
