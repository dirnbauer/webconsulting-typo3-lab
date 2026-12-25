import { expect, test } from "@playwright/test";

test("Skillflow keeps its filters beside the list or behind the mobile toggle", async ({ page }) => {
  await page.goto("/ai/agentic-skills/find/");
  const finder = page.locator(".sf-search--site");
  const aside = finder.locator(".sf-search__aside");
  const toggle = finder.locator(".sf-finder-toggle");
  const mobile = page.viewportSize().width < 960;
  if (mobile) {
    await expect(aside).toBeHidden();
    await toggle.click();
  } else {
    await expect(toggle).toBeHidden();
    const sidebar = await aside.boundingBox();
    const list = await finder.locator(".sf-list").boundingBox();
    expect(sidebar.x + sidebar.width).toBeLessThan(list.x);
  }
  await expect(aside.locator(".sf-topics")).toBeVisible();
  await expect(aside.locator(".sf-filter")).toHaveCount(5);
  await finder.locator("[data-skillflow-search-input]").fill("security");
  await expect(finder.locator("[data-skillflow-search-status]")).toContainText("security", { timeout: 15000 });
  await expect(aside).toBeVisible();
  await aside.locator('[data-skillflow-filter="audience"] summary').click();
  await aside.locator('[data-skillflow-filter="audience"] .sf-option').first().click();
  await expect(finder.locator(".sf-active__chip").first()).toBeVisible();
  if (mobile) await toggle.click();
  await finder.locator(".sf-sort summary").click();
  const panel = await finder.locator(".sf-sort .sf-filter__panel").boundingBox();
  expect(panel.x).toBeGreaterThanOrEqual(0);
  expect(panel.x + panel.width).toBeLessThanOrEqual(page.viewportSize().width);
  await expect(finder.locator(".sf-row__link").first()).toHaveAttribute("href", /\/find\/skill\//);
});

test("keyboard users can reveal and scroll wide tables in a skill", async ({ page }) => {
  await page.setViewportSize({ width: 320, height: 900 });
  await page.goto("/ai/agentic-skills/find/skill/typo3-upgrade-run/");
  const doc = page.locator("[data-skillflow-collapsible]");
  await expect(doc).toHaveClass(/sf-doc--collapsed/);
  const table = doc.locator('table[tabindex="0"]').first();
  await expect(table).toBeAttached();
  await table.focus();
  await expect(doc).not.toHaveClass(/sf-doc--collapsed/);
  await expect(table).toBeInViewport();
  await expect(page.locator(".sf-doc__toggle")).toHaveAttribute("aria-expanded", "true");
  await page.keyboard.press("ArrowRight");
  await expect.poll(() => table.evaluate((el) => el.scrollLeft)).toBeGreaterThan(0);
  await page.setViewportSize({ width: 1440, height: 900 });
  await expect.poll(() => doc.locator("pre, table").evaluateAll((frames) =>
    frames.every((el) => (el.tabIndex === 0) === (el.scrollWidth > el.clientWidth + 1)),
  )).toBe(true);
});

test("Markdown checklists have names as well as a checked state", async ({ page }) => {
  await page.goto("/ai/agentic-skills/find/skill/typo3-batch/");
  const tasks = page.locator(".sf-doc").getByRole("checkbox");
  await expect(tasks.first()).toBeAttached();
  for (const task of await tasks.all()) {
    await expect(task).toBeDisabled();
    await expect(task).toHaveAccessibleName(/\S/);
  }
});

test("Markdown checkboxes replace bullets and align with the first line", async ({ page }) => {
  await page.goto("/ai/agentic-skills/find/skill/typo3-simplify/");
  await page.locator(".sf-doc__toggle").click();
  const doc = page.locator(".sf-doc");
  await expect(doc.getByRole("checkbox", { name: /One class per file/ })).toBeVisible();
  await expect(doc.locator("ul > li:not(:has(input))").first()).toHaveCSS("list-style-type", "disc");

  const misplaced = await doc.getByRole("checkbox").evaluateAll((tasks) => tasks.filter((task) => {
    const item = task.closest("li");
    const style = getComputedStyle(item);
    const row = item.getBoundingClientRect();
    const box = task.getBoundingClientRect();
    const firstLineCenter = row.top + parseFloat(style.lineHeight) / 2;
    return style.listStyleType !== "none" || box.right >= row.left
      || Math.abs(box.top + box.height / 2 - firstLineCenter) > 1;
  }).map((task) => task.ariaLabel));
  expect(misplaced).toEqual([]);
});

test("links to Markdown headings reveal the target below the sticky header", async ({ page }) => {
  const section = "sf-section-backend-fields";
  await page.goto(`/ai/agentic-skills/find/skill/typo3-visual-editor/#${section}`);
  const doc = page.locator("[data-skillflow-collapsible]");
  await expect(doc.locator(`a[href="#${section}"]`).first()).toBeAttached();
  await expect(doc).not.toHaveClass(/sf-doc--collapsed/);
  const target = doc.locator(`#${section}`);
  await expect(target).toBeInViewport({ ratio: 1 });
  await expect.poll(() => target.evaluate((el) => {
    const { left, top, height } = el.getBoundingClientRect();
    return el.contains(document.elementFromPoint(left + 5, top + height / 2));
  })).toBe(true);
});
