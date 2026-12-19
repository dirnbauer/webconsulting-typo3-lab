import { execFileSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, readFileSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { webconsultingTheme } from '../../../agent_nexus/Build/render-diagrams.mjs';

const here = fileURLToPath(new URL('.', import.meta.url));
const output = join(here, '../../Resources/Public/Diagrams');

// Share the pinned CLI and translated viewer controls with the upgrade workflow.
export function buildWorkflow(variant, describe, { directory = output, languages = ['en', 'de', 'zh', 'hu'] } = {}) {
  const cli = execFileSync('python3', ['-B', '-c', 'from build import archify_cli; print(archify_cli())'], {
    cwd: join(here, 'Upgrade'), encoding: 'utf8',
  }).trim();
  const work = process.env.ARCHIFY_WORK ?? 'var/.archify';
  mkdirSync(work, { recursive: true });
  const dir = mkdtempSync(join(work, `workflow-typo3-${variant}-`));
  for (const [index, language] of languages.entries()) {
    const { title, ...workflow } = describe((...values) => values[index]);
    const { locale, translations } = JSON.parse(readFileSync(join(here, 'Upgrade', language + '.json'))).meta;
    const name = `typo3-${variant}-${language}.html`;
    const diagram = {
      schema_version: 2,
      diagram_type: 'workflow',
      meta: {
        title, locale, translations, output: name, feedback_links: false, quality_profile: 'showcase', legend: { mode: 'hidden' },
      },
      ...workflow,
    };
    const candidate = join(dir, language + '.json');
    const rendered = join(dir, name);
    writeFileSync(candidate, JSON.stringify(diagram, null, 2));
    execFileSync('node', [cli, 'finalize', 'workflow', candidate, rendered, '--quality', 'showcase', '--json'], { stdio: 'inherit' });
    const source = readFileSync(rendered, 'utf8');
    if (!source.includes('id="archify-software-notices"')) throw new Error('Missing Archify notices');
    // The workflow canvas contains focusable controls. Expose them as a group.
    const html = webconsultingTheme(source)
      .replace('</head>', `<style>
    /* Webconsulting colours for workflow arrows and labels in the Archify viewer. */
    html[data-theme] {
      --arrow-dashed: var(--arrow); --arrow-security: var(--arrow-emphasis);
      --edge-label: var(--text-muted); --reader-accent: var(--backend-stroke);
    }
  </style></head>`)
      .replace('data-layout-contract="readable-v2" role="img"', 'data-layout-contract="readable-v2" role="group"');
    if (!html.includes('data-layout-contract="readable-v2" role="group"')) throw new Error('Unexpected workflow SVG');
    writeFileSync(join(directory, name), html.replace(/[ \t]+$/gm, ''));
  }
}
