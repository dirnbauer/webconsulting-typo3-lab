import { expect, test } from "@playwright/test";
import { readFileSync } from "node:fs";

const loader = readFileSync("packages/site_package/Resources/Public/JavaScript/captcha-on-demand.js", "utf8");

for (const action of ["focus", "click", "fill"]) {
  test(`Friendly Captcha waits for protected form use (${action})`, async ({ page }) => {
    let calls = 0;
    await page.route("https://form.invalid/**", async route => {
      switch (new URL(route.request().url()).pathname) {
        case "/loader.js":
          return route.fulfill({ contentType: "text/javascript", body: loader });
        case "/sdk.js":
          calls++;
          return route.fulfill({ contentType: "text/javascript", body: "/* offline test */" });
        default:
          return route.fulfill({ contentType: "text/html", body: `
            <script defer nonce="captcha-test" src="/loader.js" data-sdk="/sdk.js"></script>
            <form><input aria-label="Search"></form>
            <form><input aria-label="Name"><div class="frc-captcha" data-sitekey="example"></div></form>
          ` });
      }
    });
    await page.goto("https://form.invalid/");
    await page.getByLabel("Search").fill("example");
    await expect(page.locator("script[src='/sdk.js']")).toHaveCount(0);
    expect(calls).toBe(0);
    const field = page.getByLabel("Name");
    if (action === "fill") await field.fill("Example");
    else await field[action]();
    await expect.poll(() => calls).toBe(1);
    await field.fill("Second input");
    await expect(page.locator(".frc-captcha")).toHaveAttribute("data-start", "auto");
    const sdk = page.locator("script[src$='/sdk.js']");
    await expect(sdk).toHaveCount(1);
    expect(await sdk.evaluate(el => el.nonce)).toBe("captcha-test");
  });
}
