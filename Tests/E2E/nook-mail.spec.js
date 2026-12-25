import {expect, test} from "@playwright/test";
import {randomUUID} from "node:crypto";

// Sending mail is deliberately limited to a DDEV project with its own local Mailpit.
const local = "https://webconsulting-typo3-lab.ddev.site";
const pit = local + ":8026/api/v1";
const shop = "/de/extensions/shop/";
test.beforeEach(({baseURL}) => {
  test.skip(baseURL !== local, "Mailpit only");
});

async function inbox(request, email, count) {
  const url = pit + "/search?query=" + encodeURIComponent("to:" + email);
  let rows;
  await expect.poll(async () => {
    rows = (await (await request.get(url)).json()).messages;
    return rows.length;
  }, {timeout: 95000}).toBe(count);
  return (await request.get(pit + "/message/" + rows[0].ID)).json();
}

test("a private personalized invoice goes only to the verified address", async ({page, request}, testInfo) => {
  const email = "demo-" + randomUUID().slice(0, 8) + "@example.invalid";
  const values = {name:"Lena Müller", street:"Musterstraße 7", zip:"1020", city:"Wien", email};
  const loaded = page.waitForResponse(response => response.url().includes("/_commerce/cart/summary"), {timeout: 95000});
  await page.goto(shop + "product/cove-reading-chair/");
  await loaded;
  await page.locator(".nook-detail [data-buy] [type=submit]").click();
  await expect(page.locator("[data-count]")).toHaveText("1", {timeout: 95000});
  await page.goto(shop + "checkout/");
  await page.check('[name=personal]');
  for (const [field, value] of Object.entries(values)) await page.fill('[name="billing[' + field + ']"]', value);
  await page.check('[name=emailInvoice]');
  const form = page.locator("[data-finish]");
  const data = await form.evaluate(el => Object.fromEntries(new FormData(el)));
  const invalid = await page.request.post(shop + "cart/", {form: {...data, "billing[email]": "bad\r\nBcc: other@example.invalid"}, maxRedirects: 0});
  expect(invalid.headers().location).toContain("#billing-invalid");
  expect(await form.evaluate(el => [...el.querySelectorAll(":invalid")].map(f => f.name))).toEqual([]);
  await form.locator("button").click();
  const delivery = page.locator(".nook-delivery");
  await expect(delivery).toContainText(values.name, {timeout: 95000});
  await expect(delivery.locator("[data-delivery=code]")).toBeVisible({timeout: 95000});
  const first = await inbox(request,email,1);
  expect(first.Text).not.toContain(values.name);
  expect(first.Attachments).toHaveLength(0);
  const code = first.Text.match(/\b\d{6}\b/)[0];
  const submit = page.locator("[data-verify]");
  const payload = await submit.evaluate(el => Object.fromEntries(new FormData(el.form)));
  expect((await request.post(shop + "cart/", {form: {...payload,code}})).status()).toBe(403);
  await page.fill("[name=code]", "000000");
  await submit.click();
  await expect(delivery.locator("[data-delivery=wrong]")).toBeVisible({timeout: 95000});
  await page.fill("[name=code]", code);
  await submit.click();
  await expect(delivery.locator("[data-delivery=sent]")).toBeVisible({timeout: 95000});
  await page.request.post(shop + "cart/", {form: {...payload,code}});
  const message = await inbox(request,email,2);
  expect(message.Text).toContain(values.name);
  expect(message.Subject).toContain("[DEMO]");
  expect(message.To.map(to => to.Address)).toEqual([email]);
  const files = message.Attachments.filter(file => file.ContentType === "application/pdf");
  expect(files).toHaveLength(2);
  const invoice = files.find(file => file.FileName.endsWith("-invoice.pdf"));
  const bytes = await (await request.get(pit + "/message/" + message.ID + "/part/" + invoice.PartID)).body();
  expect(bytes.subarray(0,5).toString()).toBe("%PDF-");
  await testInfo.attach("demo-invoice.pdf", {body:bytes, contentType:"application/pdf"});
  const [download] = await Promise.all([page.waitForEvent("download"),page.locator("[data-service=invoice]").click()]);
  await download.saveAs(testInfo.outputPath("downloaded.pdf"));
  await page.reload();
  await expect(page.locator("[data-verify]")).toHaveCount(0);
  await expect(delivery).toContainText(email);
  await page.locator(".nook-withdraw summary").click();
  const ack = page.locator("[name=emailAck]");
  await expect(ack).not.toBeChecked();
  await ack.check();
  const withdraw = page.locator("[data-service=withdraw]");
  const withdrawal = await withdraw.evaluate(button => Object.fromEntries(new FormData(button.form)));
  await withdraw.click();
  await expect(page.locator("[data-service=ack]")).toBeVisible();
  const confirmation = await inbox(request,email,3);
  expect(confirmation.Subject).toContain("Widerruf");
  expect(confirmation.Attachments.some(file => file.FileName.endsWith("-ack.pdf"))).toBe(true);
  await page.request.post(shop + "cart/", {form:withdrawal});
  expect((await (await request.get(pit + "/search?query=" + encodeURIComponent("to:" + email))).json()).messages).toHaveLength(3);
  expect(await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)).toBeLessThanOrEqual(1);
});

test("the approved UCP sandbox receipt emails a verified demo PDF outside the agent", async ({page,request},testInfo) => {
  test.skip(process.env.AGENT_NEXUS_LIVE !== "1", "Requires the UCP sandbox and a model call");
  const email = "demo-" + randomUUID().slice(0, 8) + "@example.invalid";
  await page.goto("/agent-nexus/ucp/");
  const widget = page.locator("[data-ucp-checkout]");
  await widget.locator("[data-ucp-run]").click();
  await expect(widget.locator("[data-ucp-auth]")).toBeVisible({timeout: 95000});
  await widget.locator("[data-ucp-auth-form] button[type=submit]").click();
  const billing = widget.locator("[data-invoice-billing]");
  await billing.locator("summary").click({timeout: 95000});
  for (const [field, value] of Object.entries({name:"Lena Müller", street:"Musterstraße 7", zip:"1020", city:"Wien", email})) {
    await billing.locator('[name="' + field + '"]').fill(value);
  }
  const submit = billing.locator("button[type=submit]");
  await submit.click();
  await expect(billing.getByRole("status")).toContainText("Check your inbox", {timeout: 95000});
  const first = await inbox(request,email,1);
  await billing.locator("[name=code]").fill(first.Text.match(/\b\d{6}\b/)[0]);
  await submit.click();
  await expect(billing.getByRole("status")).toContainText("Demo invoice sent", {timeout: 95000});
  const message = await inbox(request,email,2);
  expect(message.To.map(to => to.Address)).toEqual([email]);
  expect(message.Subject).toContain("[DEMO]");
  const [invoice] = message.Attachments;
  expect(invoice.FileName).toMatch(/^DEMO-UCP-.*\.pdf$/);
  const bytes = await (await request.get(pit + "/message/" + message.ID + "/part/" + invoice.PartID)).body();
  expect(bytes.subarray(0,5).toString()).toBe("%PDF-");
  await testInfo.attach("ucp-invoice.pdf", {body:bytes, contentType:"application/pdf"});
});
