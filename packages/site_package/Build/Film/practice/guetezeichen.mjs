// Public pages at 2880 × 1820 and 2200 × 992. Both fee views have the same crop and scroll position.
import { hubFilm } from '../films/remake/design-film.mjs';
import narration from '../audio/remake/guetezeichen/narration.json' with { type: 'json' };

const fees = ['registrieren/', [.103, .213, .575, .418], 29, [.107, .308, .526, .193]];
// URL, evidence rectangle, ink height measured with measure-text.mjs, optional highlight.
const shots = {
    kosten: ['unternehmen/kosten/', [.04, .01, .91, .682], 95],
    'kriterien-detail': ['unternehmen/kriterien-1/', [.065, 0, .618, .426], 28, [.086, .008, .574, .141]],
    'preis-klein': fees,
    'preis-gross': fees,
    'zertifikate-detail': ['zertifizierte-websites/guetezeichen/', [.058, .012, .875, .948], 29, [.652, .024, .26, .942]],
    'zertifikat-detail': ['zertifikate/shopzertifikat/wwwbrillenladende/', [.09, .125, .812, .873], 25, [.105, .814, .775, .18]],
    blog: ['blog/', [.064, .018, .87, .945], 40],
    weg: ['unternehmen/kosten/', [.06, .016, .625, .715], 47],
};

function picture(shot) {
    const [path, crop, textPx, highlight] = shots[shot];
    return { image: 'packages/site_package/Build/Film/practice/guetezeichen/' + shot + '.webp',
        url: 'www.guetezeichen.at/' + path, crop, textPx, highlight, focus: highlight ?? crop };
}

const [intro, ...scenes] = narration.lines;
const outro = scenes.pop();
export default Object.fromEntries([hubFilm({
    id: 'guetezeichen',
    name: 'Gütezeichen Österreich',
    title: 'Gütezeichen Österreich',
    header: 'A website relaunch in TYPO3 14',
    audience: 'A TYPO3 14 relaunch for shop owners, customers and editors.',
    slug: '/resources/typo3-14-in-practice/guetezeichen',
    url: 'https://www.guetezeichen.at/',
    accent: '#63e5d7',
    newFilm: true,
    opening: { picture: picture(intro.shot), say: intro },
    beats: scenes.map(line => ({
        chapter: line.chapter, answer: picture(line.shot), say: line,
    })),
    close: { promptSign: false, line: 'www.guetezeichen.at', address: 'Gütezeichen Österreich', say: outro },
})]);
