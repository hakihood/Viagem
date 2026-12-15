import { expect, test, type Locator, type Page } from "@playwright/test";
import { countPixels } from "./pixels";

/** st. 11/4 in KÚ Jičín, a 1 m² building parcel on Valdštejnovo náměstí in the fixture. */
const PARCEL_ID = 1_753_233_604;

/** Colour of zastavěná plocha a nádvoří (13) in map/layers/parcels.ts. */
const BUILDING_COLOUR = [0xd9, 0x9a, 0x86] as const;

/** A phone sized screen: the journey must work one handed. */
test.use({ viewport: { width: 390, height: 844 }, hasTouch: true });

async function expectTouchTarget(target: Locator): Promise<void> {
  const box = await target.boundingBox();
  if (box === null) throw new Error("The touch target is not visible");
  expect(box.height).toBeGreaterThanOrEqual(44);
  expect(box.width).toBeGreaterThanOrEqual(44);
}

async function searchFor(page: Page, query: string): Promise<void> {
  const field = page.getByRole("searchbox", { name: "Hledat parcelu, obec nebo adresu" });
  await field.fill(query);
}

function suggestions(page: Page): Locator {
  return page.getByRole("list", { name: "Návrhy" }).getByRole("button");
}

// The stack needs the fixture parcels first: `npm run e2e:data`.
test("a visitor finds a parcel, reads its detail and shares it", async ({ page }) => {
  const errors: string[] = [];
  page.on("console", (message) => {
    if (message.type() === "error") errors.push(message.text());
  });
  await page.goto("/mapa");

  // Suggestions while typing, for an obec and an address too.
  await searchFor(page, "Jičí");
  await expect(suggestions(page).filter({ hasText: "Obec, obec" })).toHaveText(/Jičín/);
  await searchFor(page, "valdstejnovo namesti 1");
  await expect(suggestions(page).first()).toHaveText("Valdštejnovo náměstí 1Adresa, Jičín");

  await searchFor(page, "Jičín st. 11/4");
  await expect(suggestions(page).first()).toHaveText("st. 11/4Parcela, k. ú. Jičín");
  await expectTouchTarget(suggestions(page).first());
  await suggestions(page).first().click();

  // The three facts first, from the fixture file and the ČÚZK code lists.
  const sheet = page.getByRole("article", { name: "Detail parcely" });
  await expect(sheet.getByRole("heading", { name: "st. 11/4" })).toBeVisible();
  await expect(sheet).toContainText("k. ú. Jičín");
  await expect(sheet).toContainText("1 m²");
  await expect(sheet).toContainText("zastavěná plocha a nádvoří");

  // The rest is folded until asked for.
  const landUse = sheet.getByText("společný dvůr");
  await expect(landUse).toBeHidden();
  await sheet.getByText("Způsob využití").click();
  await expect(landUse).toBeVisible();
  await expectTouchTarget(sheet.getByText("Způsob využití"));

  const cadastre = sheet.getByRole("link", { name: "Otevřít v Nahlížení do katastru" });
  await expect(cadastre).toHaveAttribute(
    "href",
    `https://nahlizenidokn.cuzk.gov.cz/ZobrazObjekt.aspx?typ=parcela&id=${PARCEL_ID}`,
  );
  await expectTouchTarget(cadastre);
  await expectTouchTarget(sheet.getByRole("button", { name: "Zavřít detail" }));

  // The URL holds the parcel and the view, so a reload brings both back.
  await expect(page).toHaveURL(new RegExp(`\\?parcela=${PARCEL_ID}#1[78](\\.\\d+)?/50\\.43`));
  const shared = page.url();
  await page.reload();
  await expect(page).toHaveURL(shared);
  await expect(sheet.getByRole("heading", { name: "st. 11/4" })).toBeVisible();

  // Closing the sheet ends the selection, and tapping the parcel in the middle opens it again.
  await sheet.getByRole("button", { name: "Zavřít detail" }).click();
  await expect(sheet).toBeHidden();
  await expect(page).not.toHaveURL(/parcela=/);
  await page.getByTestId("map").tap({ position: { x: 195, y: 422 } });
  await expect(sheet.getByRole("heading", { name: "st. 11/4" })).toBeVisible();

  expect(errors).toEqual([]);
});

test("a link with only the parcel opens it and zooms the map to it", async ({ page }) => {
  await page.goto(`/mapa?parcela=${PARCEL_ID}`);

  await expect(page.getByRole("heading", { name: "st. 11/4" })).toBeVisible();
  await expect(page).toHaveURL(new RegExp(`\\?parcela=${PARCEL_ID}#18/50\\.436`));
});

test("filter chips highlight matching parcels and dim the rest", async ({ page }) => {
  // Valdštejnovo náměstí, where the fixture has buildings.
  await page.goto("/mapa#17/50.436/15.3507");
  await expect(async () => {
    expect(await countPixels(page, BUILDING_COLOUR)).toBeGreaterThan(5000);
  }).toPass({ timeout: 15_000 });

  const arable = page.getByRole("button", { name: "orná půda" });
  await expectTouchTarget(arable);
  await arable.click();
  await expect(arable).toHaveAttribute("aria-pressed", "true");

  // No building is orná půda, so none keeps its full colour.
  await expect(async () => {
    expect(await countPixels(page, BUILDING_COLOUR)).toBe(0);
  }).toPass({ timeout: 10_000 });

  await page.getByRole("button", { name: "zastavěná plocha a nádvoří" }).click();
  await expect(async () => {
    expect(await countPixels(page, BUILDING_COLOUR)).toBeGreaterThan(5000);
  }).toPass({ timeout: 10_000 });
});
