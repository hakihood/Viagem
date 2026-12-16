import { expect, test } from "@playwright/test";

test.use({ viewport: { width: 390, height: 844 }, hasTouch: true });

// The stack needs the fixture parcels first: `npm run e2e:data`.
test("a tap on a katastrální území that fills the view opens a parcel", async ({ page }) => {
  // Zoom 13 over Valdštejnovo náměstí, where the fixture has parcels: the whole KÚ Jičín is about
  // the size of a phone's view.
  await page.goto("/mapa#13/50.436/15.3507");
  await page.waitForLoadState("networkidle");

  const { width, height } = page.viewportSize() ?? { width: 0, height: 0 };
  await expect(async () => {
    await page.touchscreen.tap(width / 2, height / 2);
    await expect(page.getByRole("article", { name: "Detail parcely" })).toBeVisible({
      timeout: 2000,
    });
  }).toPass({ timeout: 20_000 });
});
