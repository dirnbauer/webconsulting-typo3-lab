/** Code examples and local ApacheBench results for the Desiderio overview. */
import { join } from 'node:path';
import { chromium, visitor, open, shoot, shotsDir, sleep } from '../_tools/hub-capture.mjs';

const dir = shotsDir('editorial');
const browser = await chromium.launch();
try {
    const context = await visitor(browser, { width: 1120, height: 630, dsf: 2 });
    const home = await context.newPage();
    await open(home, '/', { scroll: false });
    await sleep(1200);
    await shoot(home, join(dir, 'home.png'));
    const page = await browser.newPage({ viewport: { width: 1728, height: 843 } });
    const examples = {
        install: ['TYPO3 v14', 'Install the packaged theme', `
            <div class="row"><strong>PHP</strong><em>+</em><strong>MySQL</strong><em>+</em><strong>Composer</strong></div>
            <pre>composer require <b>webconsulting/desiderio</b></pre>
            <p>Prebuilt styles and scripts · No local Node.js build</p>`, 'Downloads · typo3-lab.webconsulting.at/downloads/'],
        fluid: ['Fluid · Badge', 'One component, two variants', `
            <div class="row"><pre>&lt;d:atom.badge <b>variant="default"</b>&gt;New&lt;/d:atom.badge&gt;</pre><span>New</span></div>
            <div class="row"><pre>&lt;d:atom.badge <b>variant="secondary"</b>&gt;New&lt;/d:atom.badge&gt;</pre><span class="soft">New</span></div>
            <p>Desiderio · Resources/Private/Components/Atom/Badge</p>`, 'Fluid components · Thank you, Simon Praetorius'],
        block: ['TYPO3 Content Blocks', 'From field to frontend', `
            <div class="row"><div><p>config.yaml</p><pre>name: lab/note
fields:
  - identifier: <b>message</b>
    type: Text</pre></div><em>→</em><div><p>templates/frontend.html</p><pre>&lt;p&gt;{data.<b>message</b>}&lt;/p&gt;</pre></div></div>`, 'Content Blocks · Thank you, Nikita Hovratov and team'],
        cache: ['StaticFileCache', '≈ 300× faster in our local test', `
            <div class="row"><div><p>TYPO3 via PHP</p><strong>100.315 ms</strong></div><em>→</em>
            <div><p>Cached HTML</p><strong>0.341 ms</strong></div></div>
            <p>Homepage · DDEV · 50 requests per path · Mean response time</p>`, 'StaticFileCache · Thank you, Tim Lochmüller and team'],
    };
    for (const [key, [tag, title, body, credit]] of Object.entries(examples)) {
        await page.setContent(`<style>
            *{box-sizing:border-box}body{margin:0;padding:62px 86px;background:#f6faf9;color:#122d31;font:36px Helvetica,Arial}
            header{font-weight:600;color:#07695f;letter-spacing:1px}h1{font-size:72px;margin:22px 0;letter-spacing:-2px}
            main{height:448px;display:flex;flex-direction:column;justify-content:center;gap:26px}
            .row{display:flex;align-items:center;gap:40px}pre{padding:26px 34px;background:#12353b;color:white;border-radius:20px;font:38px/1.36 Menlo,monospace;margin:0}
            b{color:#8ff2d9;font-weight:500}span{font-size:40px;padding:12px 30px;background:#075e56;color:white;border-radius:999px}
            .soft{color:#163338;background:#d9e7e5}p{margin:0 0 14px}strong{font-size:74px;color:#075e56;letter-spacing:-2px}
            em{font-size:60px;font-style:normal;color:#69918a}footer{padding-top:27px;border-top:2px solid #bdd5d1;font-weight:600}
        </style><header>${tag}</header><h1>${title}</h1><main>${body}</main><footer>${credit}</footer>`);
        if (await page.evaluate(() => document.documentElement.scrollWidth > 1728 || document.documentElement.scrollHeight > 843)) throw new Error(key);
        await page.screenshot({path:join(dir, 'home-' + key + '.png')});
    }
} finally {
    await browser.close();
}
