import { createRequire } from 'node:module';
import { writeFileSync } from 'node:fs';
const { chromium } = createRequire(process.env.PLAYWRIGHT_FROM ?? import.meta.url)('playwright');
const URL = 'https://<scratch>/contact';
const log = [];
const browser = await chromium.launch({ channel: 'chrome', args: ['--enable-features=WebMCPTesting', '--enable-experimental-web-platform-features'] });
log.push('browser: ' + browser.version());
const ctx = await browser.newContext({ ignoreHTTPSErrors: true, viewport: { width: 1536, height: 864 }, deviceScaleFactor: 1.25, colorScheme: 'light', locale: 'en-GB' });
await ctx.route('**/*', (route) => (route.request().method() === 'POST' ? (log.push('BLOCKED POST ' + route.request().url().split('?')[0]), route.abort()) : route.continue()));
const page = await ctx.newPage();
await page.goto(URL, { waitUntil: 'networkidle' });
const probe = await page.evaluate(() => ({ documentModelContext: typeof document.modelContext, registerTool: typeof document.modelContext?.registerTool, getTools: typeof document.modelContext?.getTools, executeTool: typeof document.modelContext?.executeTool, navigatorModelContext: typeof navigator.modelContext, navigatorModelContextTesting: typeof navigator.modelContextTesting, secure: window.isSecureContext }));
log.push('probe: ' + JSON.stringify(probe));
let tools = null, result = null;
try { tools = await page.evaluate(async () => { const t = await document.modelContext.getTools(); return t.map((x) => { const o = {}; for (const k in x) { const v = x[k]; if (typeof v !== 'function') o[k] = v; } return o; }); }); log.push('getTools(): ' + JSON.stringify(tools, null, 1)); } catch (e) { log.push('getTools failed: ' + e.message); }
try { result = await page.evaluate(async () => { const args = { name: 'Alex Example', email: 'alex@example.org', message: 'Please send me the price list for Desiderio support.' };
  const [tool] = (await document.modelContext.getTools()).filter((t) => t.name === 'prepare_contact_message');
  let r; try { r = await document.modelContext.executeTool(tool, args); } catch (e) { r = await document.modelContext.executeTool(tool, JSON.stringify(args)); }
  return JSON.parse(JSON.stringify(r ?? null)); }); log.push('executeTool: ' + JSON.stringify(result)); } catch (e) { log.push('executeTool failed: ' + e.message); }
const state = await page.evaluate(() => { const f = document.querySelector('form[id^="contact-"]'); const v = (id) => f.querySelector(`[name$="[${id}]"]:not([type=hidden])`); return { name: v('name').value, email: v('email').value, message: v('message').value, consentChecked: v('consent').checked }; });
log.push('form state: ' + JSON.stringify(state));
await page.locator('form[id^="contact-"]').scrollIntoViewIfNeeded();
await page.screenshot({ path: 'shots/webmcp-filled.png' });
writeFileSync('webmcp-chrome.log', log.join('\n') + '\n');
console.log(log.join('\n'));
await browser.close();
