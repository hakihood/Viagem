import { readFile } from "node:fs/promises";
import { expect, type Page, test } from "@playwright/test";
import { countPixels } from "./pixels";

/**
 * Seven fields north of Jičín, whose definition points lie in the lasso below. The fixture has
 * no other parcel there. Their výměra is 56 423 m² in RÚIAN.
 */
const FIELDS = [
  1_762_023_604, 1_762_045_604, 2_526_534_604, 2_526_536_604, 2_526_537_604, 2_526_538_604,
  2_526_556_604,
];
/** 1726/1 of them, orná půda. */
const FIELD = 1_762_045_604;
/** 1722/17 of them, 6 890 m², and its definition point. */
const CLICKED_POINT = [15.38888, 50.446815] as const;

const CENTRE = [15.389, 50.44565] as const;
const ZOOM = 16;
const LASSO = [
  [15.3885, 50.444],
  [15.3895, 50.444],
  [15.3895, 50.4473],
  [15.3885, 50.4473],
] as const;

/** Colours of osloveno and jedná se in admin/acquisition.ts. */
const CONTACTED_COLOUR = [0x56, 0xb4, 0xe9] as const;
const NEGOTIATING_COLOUR = [0xcc, 0x79, 0xa7] as const;

const VIEWPORT = { width: 1280, height: 1000 };
test.use({ viewport: VIEWPORT });

function mercator(latitude: number): number {
  return Math.log(Math.tan(Math.PI / 4 + (latitude * Math.PI) / 360)) / (2 * Math.PI);
}

/** Where a place is on the screen, in web mercator with tiles of 512 px as MapLibre has it. */
function onScreen([longitude, latitude]: readonly [number, number]): { x: number; y: number } {
  const world = 512 * 2 ** ZOOM;
  return {
    x: VIEWPORT.width / 2 + ((longitude - CENTRE[0]) / 360) * world,
    y: VIEWPORT.height / 2 - (mercator(latitude) - mercator(CENTRE[1])) * world,
  };
}

/** Removes the stav výkupu of the fields, so the journey always starts the same. */
async function clearAcquisition(page: Page): Promise<void> {
  await page.evaluate(async (ids) => {
    const session: unknown = await (await fetch("/api/admin/session")).json();
    const token =
      typeof session === "object" && session !== null && "csrfToken" in session
        ? String(session.csrfToken)
        : "";
    for (const id of ids) {
      // oxlint-disable-next-line no-await-in-loop
      await fetch(`/api/admin/parcels/${id}/acquisition`, {
        method: "PUT",
        headers: { "Content-Type": "application/json", "X-CSRF-Token": token },
        body: JSON.stringify({ status: null }),
      });
    }
  }, FIELDS);
}

// The stack needs the fixture parcels first: `npm run e2e:data`. A run leaves one kampaň behind.
test("the admin makes a kampaň with a lasso and follows the stav výkupu", async ({ page }) => {
  await page.goto("/admin");
  await page.getByRole("textbox", { name: "Jméno" }).fill("admin");
  await page.getByLabel("Heslo").fill("admin");
  await page.getByRole("button", { name: "Přihlásit" }).click();
  await expect(page.getByRole("heading", { name: "Nabídky k prodeji" })).toBeVisible();
  await clearAcquisition(page);

  await page.goto(`/mapa#${ZOOM}/${CENTRE[1]}/${CENTRE[0]}`);
  await page.getByRole("button", { name: "Vybrat parcely" }).click();
  const panel = page.getByRole("article", { name: "Výběr parcel" });

  // The lasso asks the server, so it does not need the tiles to be drawn.
  await panel.getByRole("button", { name: "Laso" }).click();
  await expect(page.getByTestId("lasso")).toBeVisible();
  const [start, ...rest] = LASSO.map(onScreen);
  if (start === undefined) throw new Error("The lasso has no points");
  await page.mouse.move(start.x, start.y);
  await page.mouse.down();
  for (const { x, y } of rest) {
    // oxlint-disable-next-line no-await-in-loop
    await page.mouse.move(x, y, { steps: 10 });
  }
  await page.mouse.up();
  await expect(panel.getByRole("heading")).toHaveText("Vybráno 7 parcel");
  await expect(panel).toContainText(/56\s423 m²/);
  await expect(page.getByTestId("lasso")).toHaveCount(0);

  // A click removes a parcel and another one adds it again.
  const field = onScreen(CLICKED_POINT);
  await expect(async () => {
    await page.mouse.click(field.x, field.y);
    await expect(panel.getByRole("heading")).toHaveText("Vybráno 6 parcel", { timeout: 1000 });
  }).toPass();
  await expect(panel).toContainText(/49\s533 m²/);
  // Two quick clicks are a double click, which zooms the map.
  await page.waitForTimeout(600);
  await page.mouse.click(field.x, field.y);
  await expect(panel.getByRole("heading")).toHaveText("Vybráno 7 parcel");

  const csv = page.waitForEvent("download");
  await panel.getByRole("button", { name: "CSV" }).click();
  const csvFile = await csv;
  expect(csvFile.suggestedFilename()).toBe("parcely.csv");
  expect((await readFile(await csvFile.path(), "utf8")).trim().split("\r\n")).toHaveLength(8);
  const geoJson = page.waitForEvent("download");
  await panel.getByRole("button", { name: "GeoJSON" }).click();
  const geoJsonFile = await geoJson;
  expect(geoJsonFile.suggestedFilename()).toBe("parcely.geojson");
  expect(JSON.parse(await readFile(await geoJsonFile.path(), "utf8"))).toMatchObject({
    type: "FeatureCollection",
  });

  await panel.getByRole("button", { name: "Vytvořit kampaň" }).click();
  await expect(page).toHaveURL(/\/admin\/kampane\/\d+$/);
  await expect(page.getByRole("main")).toContainText(/56\s423 m²/);
  const message = page.getByTestId("message");
  await expect(message).toContainText("Katastrální území Jičín");
  await expect(message).toContainText(/1726\/1, výměra 36\s467\sm²/);

  await page.getByRole("button", { name: "Zkopírovat zprávu" }).click();
  await expect(page.getByRole("status")).toContainText("Zpráva je zkopírovaná.");
  await expect(page.getByRole("status")).toContainText("stav osloveno");

  const pdf = page.waitForEvent("download");
  await page.getByRole("button", { name: "Stáhnout PDF" }).click();
  const pdfFile = await pdf;
  expect(pdfFile.suggestedFilename()).toMatch(/^kampan-\d+\.pdf$/);
  expect((await readFile(await pdfFile.path())).subarray(0, 5).toString()).toBe("%PDF-");

  // The kampaň is on the dashboard, and its parcels are osloveno on the map and in the detail.
  await page.goto("/admin");
  await expect(page.getByRole("list", { name: "Kampaně" }).getByRole("link").first()).toContainText(
    "7 parcel",
  );
  await page.goto(`/mapa?parcela=${FIELD}#${ZOOM}/${CENTRE[1]}/${CENTRE[0]}`);
  const status = page.getByRole("combobox", { name: "Stav výkupu" });
  await expect(status).toHaveValue("contacted");
  expect(await countPixels(page, CONTACTED_COLOUR)).toBe(0);
  await page.getByRole("button", { name: "Admin", exact: true }).click();
  await page.getByRole("checkbox", { name: "Barvit podle stavu výkupu" }).check();
  // The legend alone has far fewer pixels of the colour than the fields.
  await expect(async () => {
    expect(await countPixels(page, CONTACTED_COLOUR)).toBeGreaterThan(2000);
  }).toPass({ timeout: 15_000 });

  // Closing the tools should leave the map available for work in the chosen colours.
  await page.getByRole("button", { name: "Admin", exact: true }).click();
  await status.selectOption("jedná se");
  await page.getByText("Historie stavu").click();
  await expect(
    page.getByRole("list", { name: "Historie stavu výkupu" }).getByRole("listitem").first(),
  ).toContainText("jedná se");
  // The field is in the lower half of the map, behind the parcel detail.
  await page.getByRole("button", { name: "Zavřít detail" }).click();
  await expect(async () => {
    expect(await countPixels(page, NEGOTIATING_COLOUR)).toBeGreaterThan(2000);
  }).toPass({ timeout: 15_000 });

  await page.getByRole("button", { name: "Admin", exact: true }).click();
  await page.getByRole("checkbox", { name: "Barvit podle stavu výkupu" }).uncheck();
  await expect(async () => {
    expect(await countPixels(page, CONTACTED_COLOUR)).toBe(0);
  }).toPass({ timeout: 15_000 });

  await clearAcquisition(page);
});
