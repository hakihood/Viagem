import { expect, test } from "@playwright/test";
import { resetOfferLimit } from "./offerLimit";
import { countPixels } from "./pixels";

/** st. 11/4 in KÚ Jičín, a 1 m² building parcel on Valdštejnovo náměstí in the fixture. */
const PARCEL_ID = 1_753_233_604;

/** Colour of zastavěná plocha a nádvoří (13) in map/layers/parcels.ts. */
const BUILDING_COLOUR = [0xd9, 0x9a, 0x86] as const;

/*
 * The contact uses reserved values that belong to no one, the example.com domain
 * (RFC 2606). A run stores one offer and deletes it again.
 */
const NAME = "Majitel z testu";

/** A phone sized screen: the journey must work one handed. */
test.use({ viewport: { width: 390, height: 844 }, hasTouch: true });

// The app allows 5 offers per IP address and hour, reruns would get a 429.
test.beforeEach(() => {
  resetOfferLimit();
});

// The stack needs the fixture parcels first: `npm run e2e:data`.
test("a majitel offers a parcel, the admin sees it and the majitel deletes it", async ({
  page,
  context,
}) => {
  // Centre the map on st. 11/4 close enough for a finger to hit its 1 m².
  const parcel = await page.request.get(`/api/parcels/${PARCEL_ID}`);
  const body: unknown = await parcel.json();
  const bounds: unknown =
    typeof body === "object" && body !== null && "bounds" in body ? body.bounds : null;
  if (!Array.isArray(bounds) || !bounds.every((value) => typeof value === "number")) {
    throw new Error("The parcel detail has no bounds");
  }
  const [west = 0, south = 0, east = 0, north = 0] = bounds;
  await page.goto(`/mapa#21/${(south + north) / 2}/${(west + east) / 2}`);
  const detail = page.getByRole("article", { name: "Detail parcely" });

  // Selection mode: a tap selects the parcel instead of opening its detail.
  await page.getByRole("button", { name: "Nabídnout k prodeji" }).click();
  const offer = page.getByRole("article", { name: "Nabídka k prodeji" });
  await expect(offer).toContainText("Zatím nemáte vybranou žádnou parcelu.");
  // Tap only once the parcels are drawn, the first tiles take a moment in Firefox.
  await expect(async () => {
    expect(await countPixels(page, BUILDING_COLOUR)).toBeGreaterThan(1000);
  }).toPass({ timeout: 15_000 });
  await page.getByTestId("map").tap({ position: { x: 195, y: 422 } });
  const selected = offer.getByRole("list", { name: "Vybrané parcely" });
  await expect(selected.getByRole("listitem")).toHaveCount(1);
  await expect(selected).toContainText("st. 11/4");
  await expect(selected).toContainText("1 m²");
  await expect(detail).toBeHidden();

  // The podíl is optional and must be a fraction.
  const share = offer.getByLabel("Podíl st. 11/4");
  await share.fill("3/2");
  await expect(offer.getByRole("button", { name: "Pokračovat" })).toBeDisabled();
  await share.fill("1/2");
  await offer.getByRole("button", { name: "Pokračovat" }).click();

  await offer.getByRole("textbox", { name: "Jméno" }).fill(NAME);
  await offer.getByRole("textbox", { name: "E-mail" }).fill("majitel@example.com");
  await expect(offer.getByRole("link", { name: "Jak s údaji zacházíme" })).toHaveAttribute(
    "href",
    "/ochrana-osobnich-udaju",
  );
  await offer.getByRole("checkbox").check();
  await offer.getByRole("button", { name: "Odeslat nabídku" }).click();

  const confirmation = page.getByRole("article", { name: "Nabídka odeslána" });
  await expect(confirmation).toContainText("ozve se vám s konkrétní nabídkou");
  const deletionLink = await confirmation
    .getByRole("link", { name: /\/nabidka\/smazani#[0-9a-f]{64}$/ })
    .getAttribute("href");
  if (deletionLink === null) throw new Error("The confirmation shows no deletion link");

  // The public part sets no cookie at all, so it needs no cookie banner.
  expect(await context.cookies()).toEqual([]);
  await page.goto("/ochrana-osobnich-udaju");
  await expect(page.getByRole("heading", { name: "Ochrana osobních údajů" })).toBeVisible();
  expect(await context.cookies()).toEqual([]);

  // The admin logs in with the demo credentials shown on the form.
  await page.goto("/admin");
  await expect(page.getByText("Ukázkový režim")).toContainText("admin");
  await page.getByRole("textbox", { name: "Jméno" }).fill("admin");
  await page.getByLabel("Heslo").fill("admin");
  await page.getByRole("button", { name: "Přihlásit" }).click();
  const offers = page.getByRole("list", { name: "Nabídky" });
  await expect(offers.getByRole("link").first()).toContainText(NAME);
  await offers.getByRole("link").first().click();

  const adminOffer = page.getByRole("article", { name: "Nabídka k prodeji" });
  const parcels = adminOffer.getByRole("list", { name: "Nabízené parcely" });
  await expect(parcels).toContainText("st. 11/4");
  await expect(parcels).toContainText("k. ú. Jičín");
  await expect(parcels).toContainText("podíl 1/2");
  await expect(page.getByTestId("map")).toBeVisible();

  // The admin's session cookie stays on our API and out of reach of scripts.
  const [session] = await context.cookies();
  expect(session).toMatchObject({
    name: "viagem_admin",
    path: "/api",
    httpOnly: true,
    sameSite: "Strict",
  });

  // The private link deletes the offer, a wrong token deletes nothing.
  await page.goto(`/nabidka/smazani#${"0".repeat(64)}`);
  await page.getByRole("button", { name: "Smazat nabídku" }).click();
  await expect(page.getByRole("status")).toContainText("nepatří k žádné nabídce");

  await page.goto(deletionLink);
  await page.reload();
  await page.getByRole("button", { name: "Smazat nabídku" }).click();
  await expect(page.getByRole("status")).toContainText("Nabídka je smazaná.");

  await page.goto("/admin");
  await expect(page.getByRole("heading", { name: "Nabídky k prodeji" })).toBeVisible();
  await expect(page.getByText(NAME)).toHaveCount(0);
});
