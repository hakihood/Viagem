import { expect, test, type Page } from "@playwright/test";

/** st. 11/4 in KÚ Jičín, as in parcelDetail.spec.ts. */
const PARCEL_ID = 1_753_233_604;

test.use({ viewport: { width: 1920, height: 940 } });

/** Zoom and longitude of the centre, as the map writes them into the hash. */
function view(page: Page): { zoom: number; longitude: number } {
  const [zoom = "", , longitude = ""] = new URL(page.url()).hash.slice(1).split("/");
  return { zoom: Number(zoom), longitude: Number(longitude) };
}

async function dragEast(page: Page): Promise<void> {
  await page.mouse.move(1400, 600);
  await page.mouse.down();
  await page.mouse.move(500, 600, { steps: 20 });
  // Held still, so the map does not glide on after the release.
  await page.waitForTimeout(300);
  await page.mouse.up();
}

// The stack needs the parcels first: `npm run e2e:data`.
test("the open right panel lets the map move east by its width and back", async ({ page }) => {
  const errors: string[] = [];
  page.on("pageerror", (error) => errors.push(error.message));
  // The whole okres in view. The map is built on the first input.
  await page.goto(`/mapa?parcela=${PARCEL_ID}#10.2/50.43/15.4`);
  await page.mouse.move(900, 500);
  await expect(page.getByRole("button", { name: "Skrýt pravý panel" })).toBeVisible();
  await expect(page.getByText("Načítám mapu")).toBeHidden({ timeout: 20_000 });

  // The panel closed: the limit the map has always had.
  await page.getByRole("button", { name: "Skrýt pravý panel" }).click();
  await dragEast(page);
  const closed = view(page);

  await page.getByRole("button", { name: "Ukázat pravý panel" }).click();
  await dragEast(page);
  const open = view(page);
  const pixels = ((open.longitude - closed.longitude) / 360) * 512 * 2 ** open.zoom;
  expect(open.zoom).toBe(closed.zoom);
  // The hash rounds the view, by less than 4 pixels here.
  expect(Math.abs(pixels - 384)).toBeLessThan(4);

  await page.getByRole("button", { name: "Skrýt pravý panel" }).click();
  await expect.poll(() => view(page).longitude).toBeCloseTo(closed.longitude, 2);
  expect(view(page).zoom).toBe(closed.zoom);

  // Leaving the map with the panel open ends without an error.
  await page.getByRole("button", { name: "Ukázat pravý panel" }).click();
  await dragEast(page);
  await page.getByRole("link", { name: "← Úvod" }).click();
  await expect(page).toHaveURL("/");
  expect(errors).toEqual([]);
});
