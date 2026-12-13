/** Code examples and local ApacheBench results for the Desiderio overview. */
import { join } from 'node:path';
import { chromium, visitor, open, scrollTo, shoot, shotsDir, sleep } from '../_tools/hub-capture.mjs';

const dir = shotsDir('editorial');
const browser = await chromium.launch();
try {
    const context = await visitor(browser, { width: 1120, height: 630, dsf: 2 });
    const home = await context.newPage();
    await open(home, '/', { scroll: false });
    await sleep(1200);
    await shoot(home, join(dir, 'home.png'));
    // Keep the frame still while the actual style guide switches presets and modes.
    const guide = await context.newPage();
    await guide.setViewportSize({ width: 1120, height: 1080 });
    await open(guide, '/resources/desiderio-styleguide/', { scroll: false });
    const picker = guide.locator('.dg-bar select');
    await picker.waitFor();
    await guide.evaluate(() => window.scrollTo({ top: 0, behavior: 'instant' }));
    await sleep(600);
    const y = Math.floor((await picker.boundingBox()).y) - 16;
    for (const [preset, mode] of [['aurora', 'light'], ['ember', 'light'], ['lagoon', 'dark']]) {
        await picker.selectOption(preset);
        await guide.locator(`.dg-switch [data-mode="${mode}"]`).click();
        await guide.mouse.move(0, 0);
        await guide.evaluate(() => document.fonts.ready);
        await sleep(500);
        await shoot(guide, join(dir, 'home-' + preset + '.png'), { x: 0, y, width: 1120, height: 546 });
    }
    await guide.close();
    const skills = await context.newPage();
    await open(skills, '/ai/agentic-skills/find/');
    await scrollTo(skills, 'input[data-skillflow-search-input]', 78);
    await shoot(skills, join(dir, 'home-skills.png'));
    for (const name of ['typo3-accessibility', 'typo3-seo', 'typo3-upgrade-run']) {
        await open(skills, '/ai/agentic-skills/find/?tx_solr%5Bq%5D=' + name, { scroll: false });
        await scrollTo(skills, 'input[data-skillflow-search-input]', 85);
        if (!(await skills.locator('main').innerText()).includes(name + '\n\nby webconsulting')) {
            throw new Error('Unexpected skill results for ' + name);
        }
        await shoot(skills, join(dir, 'home-' + name + '.png'));
    }
    const portal = await context.newPage();
    await portal.goto('https://ui.shadcn.com/blocks', { waitUntil: 'domcontentloaded' });
    await portal.evaluate(() => document.fonts.ready);
    await sleep(1000);
    await portal.evaluate(() => window.scrollTo(0, 365));
    await sleep(1250);
    await shoot(portal, join(dir, 'home-blocks.png'));
    await portal.close();
    const page = await browser.newPage({ viewport: { width: 1728, height: 843 } });
    // Keep the same field, parameter and response throughout the walkthrough.
    const badge = variant => `<span class="${variant}">Summer hours</span>`;
    const component = variant => `&lt;<i>d:atom.badge</i> variant=<b>"${variant}"</b>&gt;
  {data.<em>message</em>}
&lt;/<i>d:atom.badge</i>&gt;`;
    const examples = {
        install: ['Terminal', 'TYPO3 v14', [
            ['<i>$</i> composer require\n  <b>webconsulting/desiderio</b>', 'PHP  +  MySQL'],
            ['<i>✓</i> Desiderio', 'Prebuilt CSS and JavaScript'],
        ]],
        block: ['config.yaml', 'TYPO3  /  Edit note', [
            [`<i>name:</i> lab/note
<i>fields:</i>
  - <i>identifier:</i> <em>message</em>
    <i>type:</i> Text`, '<label>Message</label><div class="field">Summer hours<span class="cursor"></span></div>'],
        ]],
        fluid: ['templates/frontend.html', 'Preview', ['default', 'secondary'].map(variant => [component(variant), badge(variant)])],
        http: ['Network  /  Document', 'Browser', [
            ['<i>GET</i> /visit/ HTTP/1.1', 'Request'],
            ['HTTP/1.1 <i>200 OK</i>\nContent-Type: text/html\n\n&lt;span class=<b>"badge"</b>&gt;Summer hours&lt;/span&gt;', badge('default')],
        ]],
        cache: ['DDEV  ·  10 parallel connections', 'HTML pages per second', [
            ['TYPO3  /  PHP without cache', '65'],
            ['StaticFileCache  /  saved HTML', '<i>12,972</i>  ≈ 200× as many'],
        ]],
    };
    for (const [key, [left, right, rows]] of Object.entries(examples)) {
        await page.setContent(`<!doctype html><style>
            *{box-sizing:border-box}
            body{margin:0;background:#101315;color:#e3e7ec;font:36px/1.5 Menlo,monospace}
            main{display:grid;grid-template-columns:60% 40%;grid-template-rows:108px repeat(${rows.length},1fr);height:843px}
            header,section{display:flex;align-items:center;padding:0 56px;border-bottom:2px solid #293237}
            header{background:#181d20;font-size:32px;color:#b8c5cb}
            header:first-child{box-shadow:inset 0 3px #68c4d5;color:white}
            :is(header,section):nth-child(even){border-left:2px solid #293237}
            pre{font:inherit;margin:0}i,b,em{font-style:normal;font-weight:400}
            i{color:#7ed9e7}b{color:#eac18b}em{color:#c4acef}
            label{display:block;color:#bbc4c9;font:32px Arial;margin-bottom:20px}
            .field{font:42px Arial;border:2px solid #62afc1;padding:22px;border-radius:12px;width:555px}
            .cursor{border-right:2px solid #91dfe4}
            .default,.secondary{padding:14px 30px;border-radius:60px;font:600 38px Arial;background:#93deea;color:#0b2830}
            .secondary{background:#293338;color:#e8eef0}
        </style><main><header>${left}</header><header>${right}</header>
        ${rows.map(([code, result]) => `<section><pre>${code}</pre></section><section><div>${result}</div></section>`).join('')}</main>`);
        if (await page.evaluate(() => [...document.querySelectorAll('header,section')].some(el =>
            el.scrollWidth > el.clientWidth || el.scrollHeight > el.clientHeight || el.getBoundingClientRect().right > 1728))) throw new Error(key);
        await page.screenshot({path:join(dir, 'home-' + key + '.png')});
    }
} finally {
    await browser.close();
}
