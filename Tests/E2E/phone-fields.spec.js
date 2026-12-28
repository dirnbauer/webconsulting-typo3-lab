import { expect, test } from "@playwright/test";

test("Powermail explains invalid phone numbers before submission", async ({ page }) => {
  await page.goto("/extensions/powermail/forms/callback/", { waitUntil: "domcontentloaded" });
  const field = page.locator("#powermail_field_phone");
  const error = page.locator("#powermail_field_error_phone");
  await field.fill("abc");
  await field.blur();
  await expect(error).toContainText("5 to 15 digits");
  await field.fill("+43 (0)1 234-5678");
  await field.blur();
  await expect(error).toBeEmpty();
});

test("Booking and callback forms preserve optional and required telephone fields", async ({ page }) => {
  await page.goto("/desiderio/content-elements/leads-conversion/", { waitUntil: "domcontentloaded" });
  const phones = page.locator('input[type="tel"][name$="[phone]"]');
  await expect(phones).toHaveCount(2);
  for (const phone of await phones.all()) {
    await phone.fill("abc");
    expect(await phone.evaluate(el => el.validity.patternMismatch)).toBe(true);
    await phone.fill("0664 / 123 4567");
    expect(await phone.evaluate(el => el.validity.valid)).toBe(true);
    await phone.fill("");
    expect(await phone.evaluate(el => el.validity.valid)).toBe(!(await phone.evaluate(el => el.required)));
  }
});
