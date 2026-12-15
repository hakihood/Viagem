import { expect, test, type Page } from "@playwright/test";
import { countPixels } from "./pixels";

/** Valdštejnovo náměstí in Jičín, where the fixture has parcels. */
const SQUARE = { longitude: 15.3507, latitude: 50.436 };

/**
 * Where the square is on the screen in the current view of the map. The first view fits the
 * imported territory, so it depends on the data: the map writes it into the hash as
 * zoom/latitude/longitude once it stops moving.
 */
async function squareOnScreen(page: Page): Promise<{ x: number; y: number }> {
  const viewport = page.viewportSize();
  if (viewport === null) throw new Error("The page has no viewport");
  await page.waitForFunction(() => window.location.hash !== "");
  const [zoom = 0, latitude = 0, longitude = 0] = new URL(page.url()).hash
    .slice(1)
    .split("/")
    .map(Number);
  // Web Mercator with tiles of 512 pixels, as MapLibre draws it.
  const world = 512 * 2 ** zoom;
  const x = (degrees: number) => ((degrees + 180) / 360) * world;
  const y = (degrees: number) =>
    ((1 - Math.log(Math.tan(Math.PI / 4 + (degrees * Math.PI) / 360)) / Math.PI) / 2) * world;
  return {
    x: viewport.width / 2 + x(SQUARE.longitude) - x(longitude),
    y: viewport.height / 2 + y(SQUARE.latitude) - y(latitude),
  };
}

/** Moves the mouse over the square and zooms there. */
async function zoomToSquare(page: Page): Promise<void> {
  const { x, y } = await squareOnScreen(page);
  await page.mouse.move(x, y);
  await page.mouse.wheel(0, -400);
}

// The stack needs the fixture parcels first: `npm run e2e:data`.
test("the map shows the parcels of the obec coloured by druh pozemku", async ({ page }) => {
  const errors: string[] = [];
  page.on("console", (message) => {
    if (message.type() === "error") errors.push(message.text());
  });

  await page.goto("/mapa");
  await expect(page.locator(".maplibregl-canvas")).toBeVisible();
  // The licence asks for this credit wherever the data are shown.
  await expect(page.getByText("ČÚZK, 2026")).toBeVisible();

  // Zoom until buildings (13, zastavěná plocha a nádvoří) and other land (14) fill a good part.
  await expect(async () => {
    await zoomToSquare(page);
    await page.waitForTimeout(500);
    expect(await countPixels(page, [0xd9, 0x9a, 0x86])).toBeGreaterThan(5000);
    expect(await countPixels(page, [0xcd, 0xc8, 0xbe])).toBeGreaterThan(5000);
  }).toPass({ timeout: 25_000 });

  expect(errors).toEqual([]);
});

test("tapping an obec in the whole district view zooms to all of it", async ({ page, baseURL }) => {
  // The map, its basemap and its fonts come from our server alone.
  const outside: string[] = [];
  page.on("request", (request) => {
    if (!request.url().startsWith(baseURL ?? "") && !request.url().startsWith("blob:")) {
      outside.push(request.url());
    }
  });
  await page.goto("/mapa");
  await expect(page.locator(".maplibregl-canvas")).toBeVisible();

  // The map writes its view into the hash as zoom/latitude/longitude once it stops moving.
  const view = () => new URL(page.url()).hash.slice(1).split("/").map(Number);
  await page.waitForFunction(() => window.location.hash !== "");
  const initial = await page.evaluate(() => window.location.hash);
  const { x, y } = await squareOnScreen(page);
  // Tap again only when the map did not move, as the boundary tiles may have been late.
  await expect(async () => {
    await page.mouse.click(x, y);
    await page.waitForFunction((before) => window.location.hash !== before, initial, {
      timeout: 4000,
    });
  }).toPass({ timeout: 20_000 });

  await expect(async () => {
    const [zoom, latitude, longitude] = view();
    // The whole obec Jičín, a few kilometres across, fills the screen around its centre.
    expect(zoom).toBeGreaterThan(11);
    expect(zoom).toBeLessThan(14);
    expect(Math.abs((latitude ?? 0) - SQUARE.latitude)).toBeLessThan(0.05);
    expect(Math.abs((longitude ?? 0) - SQUARE.longitude)).toBeLessThan(0.05);
  }).toPass({ timeout: 20_000 });
  expect(outside).toEqual([]);
});

test("the legend names the colour of every druh pozemku", async ({ page }) => {
  await page.goto("/mapa");

  await page.getByRole("button", { name: "Legenda" }).click();

  const legend = page.getByRole("region", { name: "Legenda" });
  await expect(legend.getByRole("listitem")).toHaveCount(10);
  await expect(legend.getByText("zastavěná plocha a nádvoří")).toBeVisible();
});
