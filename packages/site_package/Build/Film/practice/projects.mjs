// The films share the homepage renderer, audio mix and measured English takes.
import { hubFilm } from '../films/remake/design-film.mjs';
import saferinternet from '../audio/remake/saferinternet/narration.json' with { type: 'json' };
import combsol from '../audio/remake/combsol/narration.json' with { type: 'json' };
import updates from '../audio/remake/updates/narration.json' with { type: 'json' };

const practice = '/resources/typo3-14-in-practice';
const teaching = 'www.saferinternet.at/zielgruppen/schulen/unterrichtsbeispiele';
const company = 'www.comb-sol.com/en/';
const fees = 'www.guetezeichen.at/registrieren/';

// Evidence rectangles use fractions of the uncropped capture. Ink heights come from measure-text.mjs.
function still(folder, file, url, crop, textPx, highlight) {
    return {
        image: 'packages/site_package/Build/Film/practice/' + folder + '/' + file + '.webp',
        url, crop, highlight, focus: highlight ?? crop,
        ...(textPx ? { textPx } : { evidence: 'visual' }),
    };
}
const model = from => ({
    clip: 'combsol-burner', from, evidence: 'visual', focus: [.08, .16, .84, .68],
    url: 'Combustion Solutions · 3D burner animation',
});
const quote = file => still('guetezeichen', file, fees, [.103, .213, .575, .418], 29, [.107, .308, .526, .193]);
const map = file => still('combsol', file, company + 'company', [.0, .12, 1, .79], 85);
const pictures = {
    booklet: still('saferinternet', 'booklet', teaching, [.208, .26, .584, .68], 49),
    schools: still('saferinternet', 'schools', 'www.saferinternet.at', [.137, .01, .545, .66], 37, [.3, .388, .244, .065]),
    password: still('saferinternet', 'password', teaching, [.267, .14, .689, .61], 30, [.282, .184, .155, .084]),
    kindergarten: still('saferinternet', 'kindergarten', teaching, [.041, .174, .674, .581], 37, [.052, .451, .205, .077]),
    game: still('saferinternet', 'game', teaching, [.177, .145, .646, .61], 51, [.23, .485, .54, .183]),
    'game-plan': still('saferinternet', 'game-plan', teaching, [.191, .22, .618, .514], 37, [.21, .365, .58, .205]),
    download: still('saferinternet', 'booklet', teaching, [.206, .54, .586, .418], 31, [.448, .844, .095, .063]),
    turn: model(0),
    apart: model(5300),
    burners: still('combsol', 'burners', company + 'solutions/burners', [.018, .205, .964, .65]),
    swb: still('combsol', 'swb', company + 'solutions/burners', [.0, .22, 1, .77], 65),
    industries: still('combsol', 'industries', company + 'industries', [.006, .145, .988, .839]),
    world: map('world'),
    locations: map('locations'),
    small: quote('preis-klein'),
    large: quote('preis-gross'),
};

function report(id, take, name, audience, destination, address, accent) {
    const [opening, ...beats] = take.lines;
    const outro = beats.pop();
    const shot = line => {
        if (!pictures[line.shot]) throw new Error(id + ': missing shot ' + line.shot);
        return pictures[line.shot];
    };
    return hubFilm({
        id, name, audience, accent, newFilm: true, url: 'https://' + destination,
        slug: id === 'updates' ? practice : practice + '/' + id,
        opening: { picture: shot(opening), say: opening },
        beats: beats.map(line => ({ chapter: line.chapter, answer: shot(line), say: line })),
        close: { promptSign: false, line: destination, address, say: outro },
    });
}

export default Object.fromEntries([
    report('saferinternet', saferinternet, 'Saferinternet.at', 'Finding a classroom activity after the TYPO3 14 upgrade',
        'www.saferinternet.at', 'Teaching materials', '#ffbc57'),
    report('combsol', combsol, 'Combustion Solutions', 'From the 3D model to the product page in TYPO3 14',
        'www.comb-sol.com', 'Combustion Solutions', '#ffb541'),
    report('updates', updates, 'TYPO3 14 in practice', 'Three projects and the tasks we tested',
        'typo3-lab.webconsulting.at' + practice + '/', 'Three project reports', '#63e5d7'),
]);
