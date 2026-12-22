import { chromium, open, region, shotsDir, visitor } from '../_tools/hub-capture.mjs';
import { join } from 'node:path';

const dir = shotsDir('scorm');
const browser = await chromium.launch();
try {
    const page = await (await visitor(browser, { width: 900, height: 980, dsf: 3 })).newPage();
    const frame = page.frameLocator('.scorm-player-frame');
    const capture = async (name, ratio, offset = 0) => {
        await region(page, join(dir, name + '.png'), {
            at: '.scorm-player-frame', left: 0, top: offset, width: 900, ratio,
        });
    };
    await open(page, '/desiderio/extensions/scorm/family/');
    const answers = frame.locator('#options button');
    await answers.first().waitFor();
    await capture('opening', 16 / 9, 60);
    await answers.nth(1).click();
    await capture('feedback', undefined, -68);

    await open(page, '/desiderio/extensions/scorm/procrastination/');
    for (let i = 0; i < 3; i++) await frame.locator('#btn-next').click();
    const check = frame.getByRole('checkbox').first();
    await check.check();
    await capture('bookmark', undefined, -100);
    await frame.locator('#btn-exit').click();
    await open(page, '/desiderio/extensions/scorm/procrastination/');
    await check.waitFor();
    if (!await check.isChecked()) throw new Error('The saved choice did not come back.');
    await capture('resume');

    await open(page, '/desiderio/extensions/scorm/snack-safety/');
    await frame.getByText('Welcome to Snack Safety').first().waitFor();
    await capture('snack');
} finally {
    await browser.close();
}
