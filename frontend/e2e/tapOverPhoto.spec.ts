import { expect, test } from "@playwright/test";

// The stack needs the fixture parcels first: `npm run e2e:data`.
test("a parcel opens from a tap over the ortofoto, where its area is not drawn", async ({
  page,
}) => {
  // The photo itself is not needed, only that it replaces our basemap and the parcel areas.
  await page.route(/cuzk\.gov\.cz/, (route) => route.abort());
  // Valdštejnovo náměstí, where the fixture has parcels.
  await page.goto("/mapa#17/50.436/15.3507");
  await page.getByRole("button", { name: "Vrstvy" }).click();
  await page.getByRole("radio", { name: "Ortofoto ČÚZK" }).check();
  await page.getByRole("button", { name: "Vrstvy" }).click();
  await page.waitForLoadState("networkidle");

  const { width, height } = page.viewportSize() ?? { width: 0, height: 0 };
  await expect(async () => {
    await page.mouse.click(width / 2, height / 2);
    await expect(page.getByRole("article", { name: "Detail parcely" })).toBeVisible({
      timeout: 2000,
    });
  }).toPass({ timeout: 20_000 });
});
