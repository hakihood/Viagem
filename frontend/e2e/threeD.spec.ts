import { expect, test, type Page } from "@playwright/test";
import { contextsOf, recordContexts } from "./contexts";

/** 1042/16 in KÚ Jičín, an ovocný sad of 11 417 m² in the fixture. */
const ORCHARD = 1_761_072_604;

/** What the 3D views load and the 2D map must not. */
const THREE_D = /terrain\.pmtiles|\/threeD-|\/terrainGeometry-|\/ParcelPreview-|\/LandingScene-/;

/** The tilt of the map from its URL: zoom/latitude/longitude/bearing/pitch. */
function pitch(page: Page): number {
  return Number(new URL(page.url()).hash.split("/")[4] ?? 0);
}

// The stack needs the fixture parcels first: `npm run e2e:data`.
test("the map turns 3D on with raised parcels and off again", async ({ page }) => {
  const requests: string[] = [];
  page.on("request", (request) => requests.push(request.url()));
  const errors: string[] = [];
  page.on("pageerror", (error) => errors.push(error.message));
  await recordContexts(page);

  // Valdštejnovo náměstí, where the fixture has parcels.
  await page.goto("/mapa#17/50.436/15.3507");
  const button = page.getByRole("button", { name: "3D", exact: true });
  await expect(button).toBeVisible();
  await page.waitForLoadState("networkidle");
  expect(requests.filter((url) => THREE_D.test(url))).toEqual([]);

  await button.click();
  await expect(button).toHaveAttribute("aria-pressed", "true");
  await expect.poll(() => pitch(page)).toBe(60);
  await expect.poll(() => requests.some((url) => url.includes("terrain.pmtiles"))).toBe(true);
  await expect(page.getByText("© Mapterhorn")).toBeAttached();
  const panel = page.getByRole("region", { name: "Pohled 3D" });
  await expect(panel.getByRole("radio", { name: "Podle výměry" })).toBeChecked();
  // The price is for the admin only.
  await expect(panel.getByRole("radio")).toHaveCount(2);

  // A raised parcel still opens its detail.
  const { width, height } = page.viewportSize() ?? { width: 0, height: 0 };
  await expect(async () => {
    await page.mouse.click(width / 2, height / 2);
    await expect(page.getByRole("article", { name: "Detail parcely" })).toBeVisible({
      timeout: 2000,
    });
  }).toPass({ timeout: 20_000 });
  await page.getByRole("button", { name: "Zavřít detail" }).click();

  await button.click();
  await expect(button).toHaveAttribute("aria-pressed", "false");
  await expect.poll(() => pitch(page)).toBe(0);
  await expect(page.getByText("© Mapterhorn")).toHaveCount(0);

  // Leaving the map while it is in 3D frees its context too.
  await button.click();
  await expect.poll(() => pitch(page)).toBe(60);
  await page.evaluate(() => {
    window.history.pushState(null, "", "/zdroje-dat");
    window.dispatchEvent(new PopStateEvent("popstate"));
  });
  await expect(page.getByRole("heading", { name: "Zdroje dat", exact: true })).toBeVisible();
  await expect.poll(async () => (await contextsOf(page)).every(({ lost }) => lost)).toBe(true);
  expect(errors).toEqual([]);
});

test("the detail of a parcel shows it in 3D on the terrain", async ({ page }) => {
  const errors: string[] = [];
  page.on("pageerror", (error) => errors.push(error.message));
  await recordContexts(page);
  await page.goto(`/mapa?parcela=${ORCHARD}`);
  const sheet = page.getByRole("article", { name: "Detail parcely" });
  await expect(sheet.getByRole("heading", { name: "1042/16" })).toBeVisible();
  const before = (await contextsOf(page)).length;

  await sheet.getByText("3D náhled").click();

  await expect(sheet.getByRole("figure", { name: "Parcela na terénu ve 3D" })).toBeVisible();
  // Jičín lies between 270 and 330 m above the sea, see the terrain in docs/zdroje-dat.md.
  await expect(sheet).toContainText(
    /Parcela leží asi (2[7-9]\d|3[0-2]\d)( až (2[7-9]\d|3[0-2]\d))? m n\. m\./,
  );
  await expect.poll(async () => (await contextsOf(page))[before]?.draws ?? 0).toBeGreaterThan(0);

  // Folding it frees its context, the map keeps its own.
  await sheet.getByText("3D náhled").click();
  await expect.poll(async () => (await contextsOf(page))[before]?.lost).toBe(true);
  expect((await contextsOf(page))[0]?.lost).toBe(false);
  expect(errors).toEqual([]);
});
