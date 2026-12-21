import { buildWorkflow } from '../workflow.mjs';
import { chromium } from 'playwright';
import { mkdirSync } from 'node:fs';
import { resolve } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

// Only identifiers appear in the pictures. Desiderio supplies the translated
// headings, explanations, alt text and lightbox in the standard Text & Media block.
const directory = resolve('var/.archify/architecture');
mkdirSync(directory, { recursive: true });
const options = { directory, languages: ['en'] };

function path(nodes) {
  const mainPath = nodes.map(node => node.id);
  const edges = mainPath.slice(1).map((to, i) => ({
    id: `${mainPath[i]}-${to}`, from: mainPath[i], to, variant: 'emphasis',
  }));
  return { nodes, mainPath, edges };
}

buildWorkflow('registry', () => ({
  title: 'shadcn/ui → Fluid',
  lanes: [
    { id: 'source', label: 'shadcn/ui' },
    { id: 'sync', label: 'Desiderio' },
    { id: 'build', label: 'CSS / JS' },
  ],
  ...path([
    { id: 'style', lane: 'sync', col: 0, type: 'frontend', icon: 'person', label: 'shadcn:sync-fluid', sublabel: 'radix-lyra' },
    { id: 'fetch', lane: 'source', col: 0, type: 'cloud', icon: 'cloud', label: 'Registry API', sublabel: 'button.json' },
    { id: 'recipe', lane: 'source', col: 1, type: 'database', icon: 'database', label: 'button.tsx', sublabel: 'buttonVariants' },
    { id: 'extract', lane: 'sync', col: 1, type: 'backend', icon: 'backend', label: 'fetchRecipes()', sublabel: 'base · variant · size' },
    { id: 'tokens', lane: 'sync', col: 2, type: 'backend', icon: 'active', label: 'tokenizeRecipes()', sublabel: '--d-control-h' },
    { id: 'fluid', lane: 'sync', col: 3, type: 'frontend', icon: 'frontend', label: 'Button.fluid.html', sublabel: 'd:atom.button' },
    { id: 'css', lane: 'build', col: 3, type: 'backend', icon: 'backend', label: 'Tailwind CSS', sublabel: 'desiderio.css' },
    { id: 'assets', lane: 'build', col: 4, type: 'database', icon: 'database', label: 'Vite', sublabel: 'manifest.json' },
  ]),
}), options);

buildWorkflow('rendering', () => ({
  title: 'TYPO3 → HTML',
  lanes: [
    { id: 'edit', label: 'CMS' },
    { id: 'server', label: 'TYPO3' },
    { id: 'client', label: 'DOM' },
  ],
  ...path([
    { id: 'input', lane: 'edit', col: 0, type: 'external', icon: 'person', label: 'Visual Editor', sublabel: 'Content Blocks' },
    { id: 'record', lane: 'server', col: 0, type: 'database', icon: 'database', label: 'tt_content', sublabel: 'desiderio_cta' },
    { id: 'template', lane: 'server', col: 1, type: 'backend', icon: 'backend', label: 'frontend.html', sublabel: 'f:render.text' },
    { id: 'component', lane: 'server', col: 2, type: 'backend', icon: 'active', label: 'd:atom.button', sublabel: 'variant + size' },
    { id: 'link', lane: 'server', col: 3, type: 'backend', icon: 'backend', label: 'd:atom.typolink', sublabel: 't3://page' },
    { id: 'html', lane: 'client', col: 3, type: 'frontend', icon: 'frontend', label: 'HTML', sublabel: 'a[href]' },
    { id: 'paint', lane: 'client', col: 4, type: 'frontend', icon: 'active', label: 'data-shadcn-preset', sublabel: '--primary' },
  ]),
}), options);

buildWorkflow('integration', () => ({
  title: 'Extension → Atom',
  lanes: [
    { id: 'plugin', label: 'Powermail' },
    { id: 'design', label: 'Desiderio' },
    { id: 'client', label: 'DOM' },
  ],
  ...path([
    { id: 'model', lane: 'plugin', col: 0, type: 'database', icon: 'database', label: 'Field', sublabel: 'marker · validation' },
    { id: 'partial', lane: 'design', col: 0, type: 'frontend', icon: 'frontend', label: 'Input.html', sublabel: 'd:molecule.field' },
    { id: 'recipe', lane: 'design', col: 1, type: 'backend', icon: 'active', label: 'controlClass', sublabel: 'slot: input' },
    { id: 'binding', lane: 'plugin', col: 2, type: 'backend', icon: 'backend', label: 'f:form.textfield', sublabel: 'property + class' },
    { id: 'input', lane: 'client', col: 2, type: 'frontend', icon: 'frontend', label: 'HTML', sublabel: 'input[data-slot]' },
    { id: 'tokens', lane: 'client', col: 3, type: 'frontend', icon: 'active', label: 'CSS', sublabel: '--input · --ring' },
  ]),
}), options);

const browser = await chromium.launch();
try {
  const page = await browser.newPage({ colorScheme: 'light', reducedMotion: 'reduce', deviceScaleFactor: 2 });
  for (const variant of ['registry', 'rendering', 'integration']) {
    await page.goto(pathToFileURL(resolve(directory, `typo3-${variant}-en.html`)).href);
    const svg = page.locator('svg[data-layout-contract="readable-v2"]');
    const clip = await svg.evaluate(async element => {
      await document.fonts.ready;
      document.documentElement.dataset.theme = 'light';
      document.body.replaceChildren(element);
      const { width, height } = element.viewBox.baseVal;
      element.style.cssText = `width: 960px; height: ${960 * height / width}px; transform: none; background: var(--bg)`;
      // The page carries the heading, so crop the space the viewer keeps for its title.
      const frame = element.getBoundingClientRect();
      const boxes = [...element.querySelectorAll('rect, text, path')]
        .filter(node => !node.closest('defs'))
        .map(node => node.getBoundingClientRect())
        .filter(box => box.width > 0 && box.width < frame.width * 0.97);
      const x = Math.min(...boxes.map(box => box.left)) - 16;
      const y = Math.min(...boxes.map(box => box.top)) - 16;
      return {
        x, y,
        width: Math.max(...boxes.map(box => box.right)) + 16 - x,
        height: Math.max(...boxes.map(box => box.bottom)) + 16 - y,
      };
    });
    for (const mode of ['light', 'dark']) {
      await page.evaluate(theme => { document.documentElement.dataset.theme = theme; }, mode);
      const suffix = mode === 'dark' ? '-dark' : '';
      await page.screenshot({
        animations: 'disabled',
        fullPage: true,
        clip,
        path: fileURLToPath(new URL(`../../../Resources/Public/Images/DeveloperTools/shadcn-${variant}${suffix}.png`, import.meta.url)),
      });
    }
  }
} finally {
  await browser.close();
}
