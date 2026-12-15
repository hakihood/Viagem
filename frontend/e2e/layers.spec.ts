import { expect, test } from "@playwright/test";

/** 1726/2 in KÚ Jičín, in the obora Libosad, a přírodní památka and an EVL in the fixture. */
const PARCEL_ID = 1_762_046_604;

test.use({ viewport: { width: 390, height: 844 }, hasTouch: true });

// The stack needs the fixture parcels and overlays first: `npm run e2e:data`.
test("a visitor sees the overlays of a parcel and where every layer comes from", async ({
  page,
}) => {
  // ČÚZK is down: its tiles never load. The map must keep working.
  await page.route(/cuzk\.gov\.cz/, (route) => route.abort());
  await page.goto(`/mapa?parcela=${PARCEL_ID}`);

  const sheet = page.getByRole("article", { name: "Detail parcely" });
  await expect(sheet.getByRole("heading", { name: "1726/2" })).toBeVisible();
  await sheet.getByText("Chráněné území", { exact: true }).click();
  await expect(sheet).toContainText("PP Libosad - obora");
  await expect(sheet).toContainText("EVL Libosad - obora");

  const layersButton = page.getByRole("button", { name: "Vrstvy" });
  await layersButton.click();
  await page.getByRole("checkbox", { name: "LPIS" }).check();
  await page.getByRole("button", { name: "O vrstvě LPIS" }).click();
  await expect(page.locator("#layers-panel")).toContainText("Ministerstvo zemědělství ČR");
  await expect(page.locator("#layers-panel")).toContainText("k 12. 12. 2026");
  // Our own map is made of the parcels and the Protomaps basemap, its ⓘ names both.
  await page.getByRole("button", { name: "O vrstvě Naše mapa" }).click();
  await expect(page.locator("#layers-panel")).toContainText("Protomaps z dat OpenStreetMap");
  await expect(page.locator("#layers-panel")).toContainText("k 14. 12. 2026");

  await page.getByRole("radio", { name: "Ortofoto ČÚZK" }).check();
  await expect(page.getByRole("status")).toHaveText(/Vrstva Ortofoto ČÚZK se teď nenačetla/);
  // The detail and the controls still answer.
  await expect(sheet.getByRole("heading", { name: "1726/2" })).toBeVisible();

  // The map credits link to the page, and so does the layers panel.
  await expect(
    page.locator(".maplibregl-ctrl-attrib").getByRole("link", { name: "Zdroje dat" }),
  ).toHaveAttribute("href", "/zdroje-dat");
  await page.locator("#layers-panel").getByRole("link", { name: "Zdroje dat" }).click();
  await expect(page.getByRole("heading", { name: "Zdroje dat", level: 1 })).toBeVisible();
  const titles = [
    "Díly půdních bloků z LPIS",
    "Záplavová území Q100",
    "Chráněná území",
    "Ortofoto ČÚZK",
    "Podkladová mapa Protomaps",
  ];
  await Promise.all(
    titles.map(async (title) =>
      expect(page.getByRole("heading", { name: title, level: 2 })).toBeVisible(),
    ),
  );
  await expect(page.getByText("k 30. 11. 2026")).toBeVisible();
});
