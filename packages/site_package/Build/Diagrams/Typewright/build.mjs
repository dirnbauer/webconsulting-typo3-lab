import { readFileSync, writeFileSync } from 'node:fs';
import { accessibleDiagram } from '../../../../agent_nexus/Build/render-diagrams.mjs';
import { renderDiagram } from '../workflow.mjs';

// The original English sequence ships as a standalone Archify 3.2 document.
// Keep its participant and message IDs in every translated edition.
const languages = ['de', 'zh', 'hu'];
const selected = process.env.ARCHIFY_LANGUAGE;
if (selected && !languages.includes(selected)) throw new Error(`Unknown Typewright language: ${selected}`);

for (const language of languages) {
  if (selected && language !== selected) continue;
  const { locale, translations } = JSON.parse(readFileSync(new URL(`../Upgrade/${language}.json`, import.meta.url))).meta;
  // The sequence title is already a sentence.
  if (language === 'de') translations['page.title'] = '{title}';
  const copy = JSON.parse(readFileSync(new URL(`./${language}.json`, import.meta.url)));
  const output = `typewright-create-content-${language}.html`;
  const sequence = {
    schema_version: 1,
    diagram_type: 'sequence',
    meta: {
      title: copy.title, output, locale, translations,
      column_fit: 'spread', animation: 'trace', quality_profile: 'showcase', feedback_links: false,
    },
    participants: [
      { id: 'editor', type: 'external', label: copy.editor },
      { id: 'typewright', type: 'frontend', label: 'Typewright' },
      { id: 'connector', type: 'backend', label: 'TYPO3 Connector', sublabel: copy.endpoint },
      { id: 'typo3', type: 'backend', label: 'TYPO3 Core', sublabel: copy.records },
    ],
    segments: [
      { from: 138, to: 294, label: copy.connect },
      { from: 312, to: 430, label: copy.selectElement },
      { from: 448, to: 712, label: copy.createDraft },
    ],
    messages: [
      { id: 'sign-in', from: 'editor', to: 'typewright', y: 166, label: copy.signIn },
      { id: 'login', from: 'typewright', to: 'connector', y: 194, label: 'POST /auth/login', variant: 'security' },
      { id: 'session', from: 'connector', to: 'typewright', y: 222, label: copy.tokens, variant: 'return' },
      { id: 'workspaces', from: 'typewright', to: 'connector', y: 250, label: 'GET /workspaces' },
      { id: 'workspace-selection', from: 'editor', to: 'typewright', y: 278, label: copy.workspace },
      { id: 'add', from: 'editor', to: 'typewright', y: 340, label: copy.insert },
      { id: 'wizard', from: 'typewright', to: 'connector', y: 368, label: 'GET /content/wizard' },
      { id: 'types', from: 'connector', to: 'typewright', y: 396, label: copy.types, variant: 'return' },
      { id: 'choose', from: 'editor', to: 'typewright', y: 476, label: copy.chooseText },
      { id: 'create', from: 'typewright', to: 'connector', y: 506, label: 'POST /content', variant: 'emphasis',
        note: copy.requestNote },
      { id: 'write', from: 'connector', to: 'typo3', y: 579, label: copy.write, variant: 'security',
        note: copy.writeNote },
      { id: 'created-record', from: 'typo3', to: 'connector', y: 638, label: copy.recordId, variant: 'return' },
      { id: 'created', from: 'connector', to: 'typewright', y: 666, label: copy.created, variant: 'return' },
      { id: 'display', from: 'typewright', to: 'editor', y: 694, label: copy.focus, variant: 'return' },
    ],
    cards: [
      { dot: 'rose', title: copy.accessTitle, items: [
        copy.authentication,
        copy.authorization,
      ] },
      { dot: 'emerald', title: copy.storageTitle, items: [
        copy.defaults,
        copy.publication,
      ] },
      { dot: 'orange', title: copy.typewrightTitle, items: [
        copy.preview,
      ] },
    ],
  };
  const html = accessibleDiagram(renderDiagram(sequence, language));
  writeFileSync(new URL('../../../Resources/Public/Diagrams/' + output, import.meta.url), html.replace(/[ \t]+$/gm, ''));
}
