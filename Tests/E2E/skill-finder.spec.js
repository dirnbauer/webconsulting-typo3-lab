import { expect, test } from "@playwright/test";

test("skill finder keeps live search, filters and detail links in the split layout", async ({ page }) => {
  await page.goto("/ai/agentic-skills/find/");
  const finder = page.locator(".lab-finder");
  await expect(finder.locator(".d-solr-result-card")).toHaveCount(12);
  await finder.locator("[data-skillflow-search-input]").fill("security");
  await expect(finder.locator("[data-skillflow-search-status]")).toContainText("security", { timeout: 15000 });
  await finder.locator("#tx-solr-sorting summary").click();
  const panel = await finder.locator("#tx-solr-sorting .d-menu-popover").boundingBox();
  expect(panel.x + panel.width).toBeLessThanOrEqual(page.viewportSize().width);
  await finder.locator("#tx-solr-sorting summary").click();
  const toggle = finder.locator(".lab-finder__toggle");
  if (await toggle.isVisible()) await toggle.click();
  await finder.locator('input[name="facet-tools"][value="Bash"]').check();
  await expect(page).toHaveURL(/tools%3ABash/);
  await expect(finder.locator("#tx-solr-facets-in-use")).toContainText("Bash");
  await expect(finder.locator("[data-skillflow-result-link]").first()).toHaveAttribute("href", /\/find\/skill\//);
});
