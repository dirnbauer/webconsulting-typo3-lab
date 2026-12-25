import { expect, test } from "@playwright/test";

test("the calendar keeps the month in view and lists each conference once", async ({ page }) => {
  await page.goto("/desiderio/extensions/events/calendar/2026/12/");
  const calendar = page.locator("#event-calendar");
  await expect(calendar.getByRole("status")).toContainText("No events this month");
  await expect(calendar.getByRole("link", { name: "Show all events" })).toHaveAttribute("href", "/desiderio/extensions/events/list/");
  const next = calendar.locator('a[rel~="next"]');
  await expect(next).toHaveAccessibleName("January 2027");
  await expect(next).toHaveAttribute("rel", /\bnofollow\b/);
  await next.click();
  await expect(page).toHaveURL(/\/calendar\/2027\/1\/#event-calendar$/);
  await expect(calendar.getByRole("heading", { name: "January 2027" })).toBeInViewport();
  await expect(calendar.locator('[aria-current="true"]')).toHaveText("Jan");
  const dates = calendar.locator("td a");
  const agenda = calendar.locator("#event-calendar-agenda a");
  await expect(dates.first()).toBeVisible();
  await expect(agenda.first()).toBeVisible();
  const links = nodes => nodes.map(node => node.href);
  const eventUrls = await agenda.evaluateAll(links);
  expect(new Set(eventUrls).size).toBe(eventUrls.length);
  expect(new Set(await dates.evaluateAll(links))).toEqual(new Set(eventUrls));
  const previous = calendar.locator('a[rel~="prev"]');
  await expect(previous).toHaveAccessibleName("December 2026");
  await expect(previous).toHaveAttribute("rel", /\bnofollow\b/);
  await previous.click();
  await expect(page).toHaveURL(/\/calendar\/2026\/12\/#event-calendar$/);
  await expect(calendar.locator('[aria-current="true"]')).toHaveText("Dec");
  await calendar.getByRole("link", { name: "Today" }).click();
  await expect(page).toHaveURL(/\/calendar\/#event-calendar$/);
  await expect(calendar.locator('[aria-current="date"]')).toHaveCount(1);
});

for (const [prefix, today] of [["de", "Heute"], ["hu", "Ma"], ["zh", "今天"]]) {
  test(`${prefix} calendar fits on a narrow phone`, async ({ page }) => {
    await page.setViewportSize({ width: 320, height: 800 });
    await page.goto(`/${prefix}/desiderio/extensions/events/calendar/2027/1/`);
    const calendar = page.locator("#event-calendar");
    await expect(calendar.getByRole("link", { name: today, exact: true })).toBeVisible();
    await expect(calendar.getByRole("table")).toBeVisible();
    await expect(calendar.locator("thead th[scope=col]")).toHaveCount(8);
    await expect(calendar.locator("#event-calendar-agenda a").first()).toBeVisible();
    expect(await calendar.evaluate(el => [el, ...el.querySelectorAll("a, th, td, div")].every(node =>
      node.scrollWidth <= node.clientWidth + 1
    ))).toBe(true);
  });
}
