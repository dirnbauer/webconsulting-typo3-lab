import { expect, test } from "@playwright/test";

const base = "/desiderio/extensions/scorm/";

async function course(page, slug) {
  await page.goto(base + slug + "/");
  const frame = page.locator(".lab-scorm iframe");
  await expect(frame).toHaveCount(1);
  await expect(page.locator(".lab-scorm__bar").first().locator("a")).toHaveAttribute("href", base + "#courses");
  await expect(frame).toHaveAttribute("title", /.+/);
  expect((await frame.boundingBox()).height).toBeGreaterThanOrEqual(320);
  expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
  return frame.contentFrame();
}

test("SCORM 1.2 restores the family quiz and shows the completion link", async ({ page }) => {
  const lesson = await course(page, "family");
  await lesson.locator("#options button").nth(1).click();
  await page.reload();
  await expect(lesson.locator("h1")).toHaveText("Der neue Kontakt");
  for (const index of [0, 2]) {
    await lesson.locator("#options button").nth(index).click();
    await lesson.locator("#next").click();
  }
  await expect(lesson.locator("h1")).toHaveText("3 von 3 richtig");
  await expect(page.locator(".scorm-next-link a")).toHaveAttribute("href", base + "#courses");
  await expect(page.locator(".scorm-next-link")).toBeVisible();
});

test("SCORM 1.2 restores a guest's bookmark and answers after exit", async ({ page }) => {
  const lesson = await course(page, "procrastination");
  for (let i = 0; i < 3; i++) await lesson.locator("#btn-next").click();
  const choice = lesson.getByRole("checkbox").first();
  await choice.check();
  await lesson.locator("#btn-exit").click();
  await page.reload();
  await expect(choice).toBeChecked();
});

function reported(lesson, field) {
  return lesson.locator("#data-rows .drow").filter({ hasText: field }).locator("code");
}

test("SCORM 1.2 keeps completion when reopening the last page", async ({ page }) => {
  const lesson = await course(page, "procrastination");
  const status = reported(lesson, "cmi.core.lesson_status");
  await expect(status).toHaveText("incomplete");
  for (let i = 0; i < 7; i++) await lesson.locator("#btn-next").click();
  await expect(status).toHaveText("completed");
  await page.reload();
  await expect(lesson.locator("#page-title")).toContainText("You Finished");
  await expect(status).toHaveText("completed");
  await expect(page.locator(".scorm-next-link")).toBeVisible();
});

for (const [answers, score, outcome] of [
  [[0, 1, 3, 0], 100, "passed"],
  [[1, 0, 3, 0], 50, "failed"],
]) {
  test(`SCORM 2004 keeps the ${outcome} snack quiz result on reopen`, async ({ page }) => {
    const lesson = await course(page, "snack-safety");
    const next = lesson.locator("#btn-next");
    for (let i = 0; i < 3; i++) await next.click();
    for (const [index, answer] of answers.entries()) {
      await lesson.locator(`#q${index}a${answer}`).check();
      if (index % 2 === 1) await next.click();
    }
    await expect(lesson.locator(".score")).toHaveText(`${score}%`);
    await expect(page.locator(".scorm-next-link")).toBeVisible();
    await page.reload();
    await expect(lesson.locator(".score")).toHaveText(`${score}%`);
    await expect(reported(lesson, "cmi.completion_status")).toHaveText("completed");
    await expect(reported(lesson, "cmi.success_status")).toHaveText(outcome);
    await expect(reported(lesson, "cmi.score.scaled")).toHaveText((score / 100).toFixed(2));
    await expect(page.locator(".scorm-next-link")).toBeVisible();
  });
}

for (const [language, heading] of Object.entries({
  en: "What is SCORM?",
  de: "Was ist SCORM?",
  zh: "什么是 SCORM？",
  hu: "Mi az a SCORM?",
})) {
  test(`SCORM overview explains progress in ${language}`, async ({ page }) => {
    await page.goto((language === "en" ? "" : "/" + language) + base);
    const figure = page.locator("main .typewright-diagram--scorm");
    await expect(figure.getByRole("heading")).toHaveText(heading);
    await expect(figure.locator("figcaption p")).toContainText("Sharable Content Object Reference Model");
    const frame = figure.locator("iframe");
    const path = new RegExp(`typo3-scorm-${language}\\.html`);
    await expect(frame).toHaveAttribute("src", path);
    await expect(figure.locator("[data-anx-diagram-open]")).toHaveAttribute("href", path);
    await frame.scrollIntoViewIfNeeded();
    const diagram = frame.contentFrame().locator("svg[data-layout-contract]");
    await expect(diagram).toHaveAttribute("role", "group");
    await expect(diagram.locator('[data-node-id="zip"]')).toContainText("ZIP");
    await expect(diagram.locator('[data-node-id="resume"]')).toContainText("3");
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
  });
}

test("Styled extensions offers six lessons and a captioned film", async ({ page }) => {
  await page.goto(base);
  for (const slug of ["family", "procrastination", "snack-safety", "klassenchat", "eltern", "unterricht"]) {
    await expect(page.locator(`main a[href="${base}${slug}/"]`).first()).toBeVisible();
  }
  await expect(page.locator('main a[href="/desiderio/extensions/login/form/"]').first()).toBeVisible();
  const video = page.locator("main video");
  await expect(video.locator("track[kind=captions]")).toHaveCount(4);
  await video.evaluate(async element => {
    element.muted = true;
    await element.play();
  });
  await expect.poll(() => video.evaluate(element => element.currentTime)).toBeGreaterThan(0);
});

for (const [slug, choices, handout] of [
  ["klassenchat", [1, 0, 2, 1, 0, 2], "Drei Sätze für den Klassenchat"],
  ["eltern", [2, 0, 1, 0, 2, 1], "Unsere Vereinbarung für die erste Woche"],
  ["unterricht", [0, 2, 1, 0, 2, 1], "Unterrichtsplan für 15 Minuten"],
]) {
  test(`Media course ${slug} restores feedback, grades decisions and offers a handout`, async ({ page }) => {
    const lesson = await course(page, slug);
    await expect(lesson.locator("#sponsor")).toContainText("Beispielsponsor");
    await expect.poll(() => lesson.locator("#sponsor img").evaluate(img => img.naturalWidth)).toBeGreaterThan(0);
    await lesson.locator("#start").click();
    for (const [index, choice] of choices.entries()) {
      await expect(lesson.locator("#counter")).toHaveText(`Situation ${index + 1} von 6`);
      await lesson.locator("#choices button").nth(choice).click();
      if (index === 0) await page.reload();
      await expect(lesson.locator("#feedback strong")).toHaveText("Gute Entscheidung");
      await expect(lesson.locator("#warning")).toBeHidden();
      await lesson.locator("#next").click();
    }
    await expect(page.locator(".scorm-next-link a")).toHaveAttribute("href", base + "#medien");
    await expect(page.locator(".scorm-next-link")).toBeVisible();
    await page.reload();
    await expect(lesson.locator("#result h1")).toHaveText(handout);
    await expect(lesson.locator("#score")).toContainText("6 von 6");
    await expect(lesson.locator("#result li")).toHaveCount(3);
    await expect(lesson.locator("#print")).toBeVisible();
    await lesson.locator("#again").click();
    await lesson.locator("#choices button").nth((choices[0] + 1) % 3).click();
    await expect(lesson.locator("#feedback strong")).toContainText("Besser passt Antwort");
  });
}
