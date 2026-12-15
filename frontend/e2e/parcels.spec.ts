import { expect, test, type Page } from "@playwright/test";

/** Valdštejnovo náměstí in Jičín, where the fixture has parcels. */
const SQUARE = { longitude: 15.3507, latitude: 50.436 };

/** Moves the mouse from the initial view of the map over the square and zooms there. */
async function zoomToSquare(page: Page): Promise<void> {
  const viewport = page.viewportSize();
  if (viewport === null) throw new Error("The page has no viewport");
  // Offsets in pixels from the initial centre (15.4 E, 50.43 N) at the initial zoom 9.
  const pixelsPerDegree = (512 * 2 ** 9) / 360;
  await page.mouse.move(
    viewport.width / 2 + (SQUARE.longitude - 15.4) * pixelsPerDegree,
    viewport.height / 2 -
      ((SQUARE.latitude - 50.43) * pixelsPerDegree) / Math.cos((SQUARE.latitude * Math.PI) / 180),
  );
  await page.mouse.wheel(0, -400);
}

/** Counts the pixels of the screen that have exactly this colour. */
async function countPixels(page: Page, color: readonly number[]): Promise<number> {
  const screenshot = await page.screenshot();
  return page.evaluate(
    async ([png, wanted]) => {
      const image = await fetch(`data:image/png;base64,${png}`);
      const bitmap = await createImageBitmap(await image.blob());
      const context = new OffscreenCanvas(bitmap.width, bitmap.height).getContext("2d");
      if (context === null) throw new Error("The browser has no 2D canvas");
      context.drawImage(bitmap, 0, 0);
      const { data } = context.getImageData(0, 0, bitmap.width, bitmap.height);
      let count = 0;
      for (let index = 0; index < data.length; index += 4) {
        if (wanted.every((channel, offset) => data[index + offset] === channel)) count++;
      }
      return count;
    },
    [screenshot.toString("base64"), color] as const,
  );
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
