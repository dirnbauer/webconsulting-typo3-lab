/**
 * technical-features: film of the page /technical-features/ (2026-12-19). How Desiderio is built: one element,
 * desiderio/feature-grid-3, from its Content Blocks schema through its Fluid components to the page.
 *
 * Evidence: footage/technical-features/ (capture.mjs makes the shots). The pictures show the element's own text, component
 *   count included: retake them when that count changes. The narration names no component count.
 *   Terminals print files of packages/desiderio as they are on that day, shortened with "…", never reworded:
 *   ContentBlocks/ContentElements/feature-grid-3/config.yaml and templates/frontend.html,
 *   Resources/Private/Components/Molecule/FeatureItem/FeatureItem.fluid.html.
 *   Text heights measured with measure-text.mjs: hero.png card title 33 px (0.1,0.32,0.22,0.04);
 *   form.png "Heading" label 36 px (0.2,0.53,0.2,0.022).
 */

import { hubFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/technical-features/shots/';
const LAB = 'webconsulting-typo3-lab.ddev.site';
const URL = `${LAB}/technical-features/`;
const ELEMENT = `${LAB}/desiderio/content-elements/features-benefits/`;
const DIR = 'ContentBlocks/ContentElements/feature-grid-3';
const dim = (text) => ['muted', text];
const label = (head) => ({ eyebrow: 'Desiderio', head });

export default Object.fromEntries([hubFilm({
    id: 'technical-features',
    name: 'Technical features',
    title: 'How Desiderio is built',
    audience: 'For TYPO3 developers who want to know what is under the elements.',
    page: 1149,
    slug: '/desiderio/technology',
    url: `https://${URL}`,
    accent: '#9fb4ff',
    music: 'focus',
    maxSeconds: 75,
    newFilm: true,
    description: '<p>Each Desiderio element is a Content Block: one config.yaml for its fields, and a template that combines typed Fluid components.</p><p>All 244 elements share 76 components and one set of design tokens, so one preset or dark mode changes them all.</p>',
    opening: {
        picture: { image: `${FOOT}hero.png`, crop: [0.01, 0.02, 0.98, 0.62], textPx: 33, focus: 'top', url: ELEMENT },
        say: 'Desiderio builds 244 content elements from typed Fluid components. Here is one of them, from its schema to the page.',
    },
    beats: [
        {
            chapter: 'One schema file',
            answer: {
                terminal: {
                    title: 'Terminal · packages/desiderio',
                    prompt: `cat ${DIR}/config.yaml`,
                    lines: [
                        'name: desiderio/feature-grid-3',
                        'typeName: desiderio_featuregrid3',
                        dim('…'),
                        'fields:',
                        '  -',
                        '    identifier: header',
                        '    useExistingField: true',
                        dim('    …'),
                        '  -',
                        '    identifier: subheadline',
                        '    type: Textarea',
                        dim('    …'),
                        '  -',
                        '    identifier: items',
                        '    type: Collection',
                        '    foreign_table: desiderio_icon_card_link',
                        dim('    …'),
                    ],
                },
                highlight: { lines: [3, 15] },
                focus: 'top',
            },
            label: label('A Content Block'),
            say: { show: 'Each element is a Content Block. One config.yaml lists its fields.', say: 'Each element is a Content Block. One config dot yaml lists its fields.' },
        },
        {
            chapter: 'The form',
            answer: { image: `${FOOT}form.png`, crop: [0.2, 0.5, 0.64, 0.44], textPx: 36, focus: 'top', url: `${LAB}/typo3/record/edit`, label: label('Generated from config.yaml') },
            say: 'From that file, TYPO3 creates the database columns and this editing form. Nobody writes TCA or SQL by hand.',
        },
        {
            chapter: 'Components',
            answer: {
                terminal: {
                    title: 'Terminal · packages/desiderio',
                    prompt: `cat ${DIR}/templates/frontend.html`,
                    lines: [
                        dim('…'),
                        '<d:layout.section frame="{data.frame_class}" …>',
                        '    <d:layout.container>',
                        dim('        …'),
                        '            <d:molecule.sectionIntro …>',
                        dim('        …'),
                        '            <f:for each="{data.items}" as="item">',
                        '                <d:molecule.card …>',
                        '                    <d:molecule.featureItem …>',
                    ],
                },
                highlight: { lines: [1, 8] },
                focus: 'top',
            },
            label: label('Fluid components'),
            say: 'The template writes no markup of its own. It combines components: a section, a card, a feature item.',
        },
        {
            chapter: 'Typed arguments',
            answer: {
                terminal: {
                    title: 'Terminal · packages/desiderio',
                    prompt: 'grep f:argument Resources/Private/Components/Molecule/FeatureItem/FeatureItem.fluid.html',
                    lines: [
                        '<f:argument name="icon" type="string" …/>',
                        '<f:argument name="iconSize" type="string" …/>',
                        '<f:argument name="title" type="string" …/>',
                        '<f:argument name="text" type="string" …/>',
                        dim('…'),
                    ],
                },
                focus: 'top',
            },
            label: label('Typed contracts'),
            say: 'Every component declares typed arguments. A wrong type fails when the page renders on your machine, not later in production.',
        },
        {
            chapter: 'One theme',
            answer: [
                { image: `${FOOT}element-light.png`, crop: [0, 0.1, 1, 0.5], evidence: 'visual', focus: 'top', url: ELEMENT, label: label('Light') },
                { image: `${FOOT}element-dark.png`, crop: [0, 0.1, 1, 0.5], evidence: 'visual', focus: 'top', url: ELEMENT, label: label('Dark'), cue: 'dark' },
            ],
            say: 'All 244 elements share these components and their design tokens. Change the preset or switch to dark mode, and every element follows.',
        },
    ],
    close: {
        line: 'composer require webconsulting/desiderio',
        address: URL.replace(LAB, 'typo3-lab.webconsulting.at'),
        say: 'The source is on GitHub.',
    },
})]);
