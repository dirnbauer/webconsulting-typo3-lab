import { execFileSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, readFileSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { webconsultingTheme } from '../../../agent_nexus/Build/render-diagrams.mjs';

const here = fileURLToPath(new URL('.', import.meta.url));
const output = join(here, '../../Resources/Public/Diagrams');

// Embedded workflows have their title outside the frame and no legend.
// Include return paths below the lanes when trimming the reserved space.
function fitEmbeddedWorkflow() {
  const svg = document.querySelector('html[data-embed="true"] svg[data-layout-contract]');
  if (!svg) return;
  const boxes = Array.from(svg.querySelectorAll('.c-lane, [data-node-id], [data-edge-from]'), el => el.getBBox());
  if (!boxes.length) return;
  const top = Math.min(...boxes.map(box => box.y));
  const bottom = Math.max(...boxes.map(box => box.y + box.height));
  const padding = 16;
  svg.viewBox.baseVal.y = top - padding;
  svg.viewBox.baseVal.height = bottom - top + 2 * padding;
}

// Share the pinned CLI and translated viewer controls with the upgrade workflow.
export function buildWorkflow(variant, describe, { directory = output, languages = ['en', 'de', 'zh', 'hu'] } = {}) {
  const [version, cli] = execFileSync('python3', [
    '-B', '-c', 'from build import VERSION, archify_cli; print(VERSION); print(archify_cli())',
  ], {
    cwd: join(here, 'Upgrade'), encoding: 'utf8',
  }).trim().split(/\r?\n/);
  const work = process.env.ARCHIFY_WORK ?? 'var/.archify';
  mkdirSync(work, { recursive: true });
  const dir = mkdtempSync(join(work, `workflow-typo3-${variant}-`));
  for (const [index, language] of languages.entries()) {
    const name = `typo3-${variant}-${language}.html`;
    const upgrade = JSON.parse(readFileSync(join(here, 'Upgrade', language + '.json')));
    let diagram = upgrade;
    if (variant !== 'upgrade') {
      const { locale, translations } = upgrade.meta;
      const { title, ...workflow } = describe((...values) => values[index]);
      diagram = { schema_version: 2, diagram_type: 'workflow', meta: { title, locale, translations }, ...workflow };
    }
    Object.assign(diagram.meta, {
      output: name, feedback_links: false, quality_profile: 'showcase', legend: { mode: 'hidden' },
    });
    const candidate = join(dir, language + '.json');
    const rendered = join(dir, name);
    writeFileSync(candidate, JSON.stringify(diagram, null, 2));
    execFileSync('node', [cli, 'finalize', 'workflow', candidate, rendered, '--quality', 'showcase', '--no-update-notice', '--json'], { stdio: 'inherit' });
    const source = readFileSync(rendered, 'utf8');
    if (!source.includes(`<meta name="generator" content="archify ${version}">`)) throw new Error(`Expected Archify ${version}`);
    if (!source.includes('id="archify-software-notices"')) throw new Error('Missing Archify notices');
    // The workflow canvas contains focusable controls. Expose them as a group.
    const html = webconsultingTheme(source)
      .replace('</head>', `<style>
    /* Webconsulting colours for workflow arrows and labels in the Archify viewer. */
    html[data-preset="classic"][data-theme] {
      color-scheme: light;
      --arrow-dashed: var(--arrow); --arrow-security: var(--arrow-emphasis);
      --edge-label: var(--text-muted); --reader-accent: var(--backend-stroke);
    }
    html[data-preset="classic"][data-theme="dark"] { color-scheme: dark; }
  </style></head>`)
      .replace('</body>', `<script>(${fitEmbeddedWorkflow})();</script>\n</body>`)
      .replace('data-layout-contract="readable-v2" role="img"', 'data-layout-contract="readable-v2" role="group"');
    if (!html.includes('data-layout-contract="readable-v2" role="group"')) throw new Error('Unexpected workflow SVG');
    writeFileSync(join(directory, name), html.replace(/[ \t]+$/gm, ''));
  }
}

if (process.argv[1] === fileURLToPath(import.meta.url)) buildWorkflow('upgrade');
