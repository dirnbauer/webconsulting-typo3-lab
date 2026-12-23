import { buildWorkflow } from '../workflow.mjs';

function path(nodes) {
  const mainPath = nodes.map(node => node.id);
  const edges = mainPath.slice(1).map((to, i) => ({
    id: `${mainPath[i]}-${to}`, from: mainPath[i], to, variant: 'emphasis',
  }));
  return { nodes, mainPath, edges };
}

buildWorkflow('registry', local => ({
  title: local('How a button becomes a Fluid template', 'So wird aus einem Button ein Fluid-Template', '从按钮到 Fluid 模板', 'Így lesz egy gombból Fluid-sablon'),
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
}));

buildWorkflow('rendering', local => ({
  title: local('How TYPO3 renders a link', 'So rendert TYPO3 einen Link', 'TYPO3 如何渲染链接', 'Így jelenít meg a TYPO3 egy hivatkozást'),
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
}));

buildWorkflow('integration', local => ({
  title: local('How Powermail fields get their style', 'So erhält ein Powermail-Feld sein Design', 'Powermail 字段的样式从何而来', 'Így kap stílust egy Powermail-mező'),
  lanes: [
    { id: 'plugin', label: 'Powermail' },
    { id: 'design', label: 'Desiderio' },
    { id: 'client', label: 'DOM' },
  ],
  ...path([
    { id: 'model', lane: 'plugin', col: 0, type: 'database', icon: 'database', label: 'Field', sublabel: local('marker · validation', 'Marker · Prüfung', '标识符 · 验证', 'jelölő · ellenőrzés') },
    { id: 'partial', lane: 'design', col: 0, type: 'frontend', icon: 'frontend', label: 'Input.html', sublabel: 'd:molecule.field' },
    { id: 'recipe', lane: 'design', col: 1, type: 'backend', icon: 'active', label: 'controlClass', sublabel: 'slot: input' },
    { id: 'binding', lane: 'plugin', col: 2, type: 'backend', icon: 'backend', label: 'f:form.textfield', sublabel: 'property + class' },
    { id: 'input', lane: 'client', col: 2, type: 'frontend', icon: 'frontend', label: 'HTML', sublabel: 'input[data-slot]' },
    { id: 'tokens', lane: 'client', col: 3, type: 'frontend', icon: 'active', label: 'CSS', sublabel: '--input · --ring' },
  ]),
}));
