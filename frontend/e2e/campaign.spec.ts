import { readFile } from "node:fs/promises";
import { expect, test } from "@playwright/test";

/**
 * Seven fields north of Jičín, whose definition points lie in the lasso below. The fixture has
 * no other parcel there. Their výměra is 56 423 m² in RÚIAN.
 */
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

const VIEWPORT = { width: 1280, height: 1000 };
test.use({ viewport: VIEWPORT });

function mercator(latitude: number): number {
  return Math.log(Math.tan(Math.PI / 4 + (latitude * Math.PI) / 360)) / (2 * Math.PI);
}

/** Where a place is on the screen, in web mercator with tiles of 512 px as MapLibre has it. */
function onScreen([longitude, latitude]: readonly [number, number]): {
  x: number;
  y: number;
} {
  const world = 512 * 2 ** ZOOM;
  return {
    x: VIEWPORT.width / 2 + ((longitude - CENTRE[0]) / 360) * world,
    y: VIEWPORT.height / 2 - (mercator(latitude) - mercator(CENTRE[1])) * world,
  };
}

// The stack needs the fixture parcels first: `npm run e2e:data`.
test("the admin makes a kampaň with a lasso and deletes it", async ({ page }) => {
  await page.goto("/admin");
  await page.getByRole("textbox", { name: "Jméno" }).fill("admin");
  await page.getByLabel("Heslo").fill("admin");
  await page.getByRole("button", { name: "Přihlásit" }).click();
  await expect(page.getByRole("heading", { name: "Nabídky k prodeji" })).toBeVisible();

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
    await expect(panel.getByRole("heading")).toHaveText("Vybráno 6 parcel", {
      timeout: 1000,
    });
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

  const pdf = page.waitForEvent("download");
  await page.getByRole("button", { name: "Stáhnout PDF" }).click();
  const pdfFile = await pdf;
  expect(pdfFile.suggestedFilename()).toMatch(/^kampan-\d+\.pdf$/);
  expect((await readFile(await pdfFile.path())).subarray(0, 5).toString()).toBe("%PDF-");

  // The kampaň is on the dashboard, where the admin can delete it.
  await page.goto("/admin");
  const campaigns = page.getByRole("list", { name: "Kampaně" });
  await expect(campaigns.getByRole("link").first()).toContainText("7 parcel");
  const before = await campaigns.getByRole("link").count();
  page.once("dialog", (dialog) => void dialog.accept());
  await campaigns
    .getByRole("button", { name: /^Smazat kampaň/ })
    .first()
    .click();
  await expect(async () => {
    expect(await page.getByRole("link", { name: /7 parcel/ }).count()).toBeLessThan(before);
  }).toPass();
});
