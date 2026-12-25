/**
 * civilization-atlas: film of the page /software/civilization-atlas/ (2026-12-19). What the European
 * Civilization Atlas (Beta) is and what a visitor does with it, shown on the public site.
 *
 * Evidence: the page's own screenshots of atlas.webconsulting.at of 19 December 2026 (Desiderio,
 * Build/Data/feature-screenshots.software-civilization-atlas.json), the start page and the Austrian atlas
 * only: the boundaries of the EU map are licensed for non-commercial use only.
 *   Text heights measured with measure-text.mjs on the line the voice points at:
 *   portal "Austria" 40 px (0.12,0.235,0.08,0.03); lens legend "Unemployment" 45 px (0.80,0.695,0.12,0.03);
 *   city panel "GRAZ" 40 px (0.76,0.075,0.1,0.05); advisors "Economy" 34 px (0.06,0.295,0.1,0.03);
 *   economy row 25 px (0.01,0.565,0.2,0.025); wonders "48" 28 px (0.01,0.255,0.1,0.04);
 *   search result "Hallstatt" 30 px (0.65,0.045,0.12,0.03); dossier title 43 px (0.1,0.04,0.2,0.05).
 */

import { hubFilm, shot } from './design-film.mjs';

const ATLAS = 'atlas.webconsulting.at';
const AT = `${ATLAS}/at/`;
const LAB = 'webconsulting-typo3-lab.ddev.site';
const URL = `${LAB}/software/civilization-atlas/`;
const pic = (name) => shot(`Frontend/frontend-feature-civatlas-${name}.webp`);
const label = (head) => ({ eyebrow: 'Civilization Atlas', head });

export default Object.fromEntries([hubFilm({
    id: 'civilization-atlas',
    name: 'European Civilization Atlas',
    title: 'Europe’s open data as a strategy map',
    audience: 'The European Civilization Atlas (Beta), for anyone curious about Europe’s regions.',
    page: 10898,
    slug: '/software/civilization-atlas',
    url: `https://${URL}`,
    accent: '#e8c170',
    music: 'bright',
    maxSeconds: 75,
    newFilm: true,
    description: '<p>The European Civilization Atlas draws the EU-27, its 27 member states and Switzerland as strategy maps from official open data. The film walks through the portal, a lens, the city view of Graz, the advisors, the wonders, search and the data dossier.</p><p>Screens of atlas.webconsulting.at from 19 December 2026. Data: Statistik Austria and the other sources named on this page. Map artwork and interface: usaciv by Andrej Karpathy, MIT licence.</p>',
    opening: {
        picture: { image: pic('city-view-e836730e'), crop: [0, 0.04, 0.72, 0.92], evidence: 'visual', focus: 'left', url: AT },
        say: 'The European Civilization Atlas draws Europe’s official open data as a strategy map. 29 atlases, in your browser.',
    },
    beats: [
        {
            chapter: 'The portal',
            answer: { image: pic('portal-5ff135e2'), crop: [0.06, 0.12, 0.6, 0.468], textPx: 40, focus: 'top', url: ATLAS, label: label('Compare 28 countries') },
            say: 'Start on the portal. Compare population and GDP for 28 countries, then open one.',
        },
        {
            chapter: 'Lenses',
            answer: [
                { image: pic('lens-f80b0ea4'), crop: [0.02, 0.1, 0.96, 0.8], evidence: 'visual', focus: 'top', url: `${AT}#lens=unemployment`, label: label('One figure per hex') },
                { image: pic('lens-f80b0ea4'), crop: [0.4, 0.5, 0.6, 0.468], textPx: 45, focus: 'right', url: `${AT}#lens=unemployment`, label: label('A histogram legend'), cue: 'histogram' },
            ],
            say: 'A lens colours every hex by one figure: here, unemployment in Austria’s municipalities. Drag across the histogram to keep one range.',
        },
        {
            chapter: 'City view',
            answer: [
                { image: pic('city-view-e836730e'), crop: [0.05, 0.12, 0.6, 0.7], evidence: 'visual', focus: 'left', url: `${AT}#city=60101`, label: label('The city view') },
                { image: pic('city-view-e836730e'), crop: [0.4, 0.03, 0.6, 0.468], textPx: 40, focus: 'right', url: `${AT}#city=60101`, label: label('Graz in figures'), cue: 'Graz' },
            ],
            say: 'Click a city and its hexes light up. Graz shows its residents, its workforce and its region’s GDP.',
        },
        {
            chapter: 'Advisors',
            answer: [
                { image: pic('advisors-46fd6410'), crop: [0, 0.05, 0.6, 0.468], textPx: 34, focus: 'left', url: AT, label: label('Ten advisors') },
                { image: pic('economy-c10144e5'), crop: [0, 0.2, 0.6, 0.468], textPx: 25, focus: 'left', url: `${AT}#advisor=economy`, label: label('GDP by industry'), cue: 'economy' },
            ],
            say: 'Ten advisors sit beside the map. The economy advisor splits GDP into seven industries.',
        },
        {
            chapter: 'Wonders',
            answer: { image: pic('wonders-3e5d5e18'), crop: [0, 0.08, 0.6, 0.468], textPx: 28, focus: 'left', url: `${AT}#advisor=culture`, label: label('48 wonders') },
            say: 'Even the wonders are real: World Heritage sites, national parks and universities, each chosen by a published rule.',
        },
        {
            chapter: 'Search',
            answer: { image: pic('search-f56ceb3d'), crop: [0.4, 0, 0.6, 0.468], textPx: 30, focus: 'right', url: AT, label: label('Find a place') },
            say: { show: 'Press / to find any place, then share the view as a link or a picture.', say: 'Press slash to find any place, then share the view as a link or a picture.' },
        },
        {
            chapter: 'The dossier',
            answer: { image: pic('dossier-26b863c6'), crop: [0.05, 0, 0.6, 0.468], textPx: 43, focus: 'top', url: `${AT}data.html`, label: label('Every figure, sourced') },
            say: 'Every figure names its source and year in the data dossier. The Atlas stays in beta until every check is done.',
        },
    ],
    close: {
        line: ATLAS,
        promptSign: false,
        address: 'typo3-lab.webconsulting.at/software/civilization-atlas/',
        say: 'Open the Atlas and pick a country.',
    },
})]);
