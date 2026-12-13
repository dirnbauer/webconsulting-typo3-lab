/**
 * Short versions of the existing tours. Keep the original media and
 * placement metadata, but put the result in the title and walk through a single job.
 * A shot index counts only the real screenshots, starting at zero.
 */
import { films } from '../index.mjs';
import { HOST, hubFilm } from './design-film.mjs';
import editorial from './editorial.mjs';

const capture = name => 'packages/site_package/Build/Film/footage/editorial/shots/' + name + '.png';
const shots = id => films[id].scenes.filter(scene => scene.type === 'shot');
const detail = (image, x = 0.5, y = 0.5) => ({
    image, evidence: 'visual', focus: x < 0.4 ? 'left' : x > 0.6 ? 'right' : 'top',
    crop: [x - 0.2, y - 0.18, 0.4, 0.36],
});

// The short answer is visible even with sound and captions off. The crop follows
// the control or change in the screenshot rather than shrinking the whole desktop.
export function tour(id, title, audience, promise, first, steps, close) {
    const source = films[id];
    const page = source?.url ?? HOST + '/';
    const name = source?.name ?? 'TYPO3 Lab';
    const picture = key => typeof key === 'number' ? shots(id)[key].image : capture(key);
    return hubFilm({
        id, name, newFilm: !source, page: source ? source.page : 505, slug: source?.slug ?? '/', url: page,
        placements: source?.placements, accent: source?.accent ?? '#66c4e1',
        palette: source?.palette ?? ['#155d73', '#1b7a95', '#0f4555'], music: 'calm',
        ...(id === 'home' ? { maxSeconds: 90 } : {}),
        title, audience, opening: { picture: { image: picture(first), evidence: 'visual', url: page }, say: promise },
        beats: steps.map(([key, ask, head, say, x, y]) => ({
            chapter: head, ask, say, ...(id === 'home' && !Array.isArray(key) ? { voiceAt: 'ask' } : {}),
            answer: Array.isArray(key) ? key : { ...(typeof key === 'object' ? key : detail(picture(key), x, y)), label: { head }, title: head },
        })),
        close: { line: id === 'home' ? 'Thank you, TYPO3 community!' : page, address: id === 'home' ? page : 'webconsulting.at', promptSign: false, say: close },
    });
}
const example = key => ({ image: capture('home-' + key), textPx: 32, focus: 'top', darkExample: true });
const answer = (id, index) => editorial[id].scenes[index].answer;

const screen = (image, head) => ({ image, focus: 'top', evidence: 'visual', ...(head ? { label: { head }, title: head } : {}) });
const backend = (file, head) => screen('vendor/webconsulting/desiderio/Resources/Public/Styleguide/Backend/' + file + '.webp', head);

export default Object.fromEntries([
    tour('home', 'TYPO3 the way we always wanted it - Desiderio', 'For editors and developers.',
        { show: 'Hundreds of pages, multiple sites, many languages? That’s when we choose TYPO3 with Desiderio.', say: 'Hundreds of pages, multiple sites, many languages? That’s when we choose typo three with Deh sideh rio.' }, 'home', [
            [screen(shots('innesto')[0].image), 'Need another content element?', 'Innesto · From component to content', 'Innesto turns a shadcn component into a content element editors can reuse.'],
            [{ image: capture('create'), crop: [0, 0.235, 1, 0.595], focus: 'right', evidence: 'visual' }, 'Where does the design start?', 'One theme for 244 content elements', { show: 'Start in shadcn/ui Create. Style all 244 content elements.', say: 'Start in Shad C N, U I Create. Style all two hundred and forty four content elements.' }],
            [[
                screen('vendor/webconsulting/webcon-templates/Resources/Private/Fixtures/Overview/templates-contact-sheet-b7e184bb.webp', '10 website templates'),
                screen(shots('astryx')[0].image, 'Astryx · Themes by section'),
            ], 'Can a section look different?', 'Templates and Astryx', 'Choose from ten website templates. With Astryx, give one section its own theme.'],
            [backend('feature-visual-editor-element-library-e630cce5'), 'How do I add content?', 'Visual Editor Enhancements · Element Library', 'In the Visual Editor, pick a layout from the Element Library.'],
            [[
                screen(shots('records-list')[3].image, 'Records List Types · Cards'),
                screen(shots('records-list')[1].image, 'Records List Types · Compact'),
                backend('feature-records-list-canvas-60f3efc5', 'Records List Types · Canvas'),
            ], 'How do I browse records?', 'Records List Types', 'Records List Types gives you cards for pictures, a compact list for scanning, and a canvas for connections.'],
            [screen(capture('home-skills')), 'What can my agent help with?', 'Skillflow · Browse TYPO3 skills', 'Browse the skills list to find a task for your agent.'],
            [example('install'), 'Why a PHP CMS?', 'PHP and MySQL · No Node.js build', 'Decades of refinement. Install Desiderio with Composer.'],
            [example('block'), 'Where does the text come from?', 'Content Blocks · config.yaml', { show: 'One YAML file defines the Content Block fields. Thanks, Nikita Hovratov.', say: 'One yamul file defines the Content Block fields. Thanks, Nikita Hovratov.' }],
            [example('fluid'), 'How do I style that text?', 'Fluid · One badge, two variants', 'Pass text and a variant to a Fluid component. No JavaScript required. Thanks, Simon Praetorius.'],
            [example('http'), 'Where does it render?', 'HTTP request → HTML response', 'The browser requests a page. PHP returns finished HTML.'],
            [example('cache'), 'What happens when visitors arrive together?', 'StaticFileCache · More pages per second', { show: 'StaticFileCache serves more pages per second under load. In a separate test, our homepage responded about 300 times faster. Thanks, Tim Lochmüller.', say: 'Static File Cache serves more pages per second under load. In a separate test, our home page responded about three hundred times faster. Thanks, Tim Loch Müller.' }],
        ], 'Thank you to everyone who makes TYPO3 possible.'),
    tour('how-we-earn', 'Free software, paid support', 'For agencies building sites with Desiderio.',
        'You can use Desiderio on client sites for free. Here is what you pay for if you need our help.', 'pricing', [
            ['free', 'What comes with the software?', 'Releases and fixes are free', 'Use every release on as many sites as you like. Bug fixes and security updates are included.', 0.36, 0.46],
            ['client', 'What does Studio add?', 'Answers and maintenance', 'When your first client site goes live, you can choose Studio for answers and a maintenance commitment.', 0.49, 0.24],
            ['care', 'Can you run my site?', 'Care covers day-to-day operations', 'With Care, our team handles hosting, updates, monitoring and backups for the live site.', 0.5, 0.51],
        ], 'Compare the plans in the lab.'),
    tour('typo3-v14-strategy', 'Who approves an AI edit?', 'Our plan for teams running TYPO3 v14.',
        'Your editors decide what goes live. Our plan gives each AI agent a limited role inside TYPO3.', 'strategy', [
            ['permissions', 'How does an agent get in?', 'Each agent has its own permissions', 'Each agent works under its own identity. The tools it can use depend on the permissions you grant.', 0.66, 0.30],
            [detail(shots('mcp-server')[2].image), 'Who can publish?', 'A person reviews the draft', 'Here the assistant proposes a change in a workspace. An editor checks the wording before publication.'],
            ['roadmap', 'What already works?', 'Compare live features with planned work', 'The table separates tools running in the lab today from our next steps. Start with the row for your workflow.', 0.51, 0.60],
        ], 'Read the plan in the lab.'),
    tour('solr', 'Find one article in a crowded site', 'Apache Solr search for TYPO3 visitors.',
        'Visitors can narrow a search to news articles and spot a match before they finish typing.', 1, [
            [0, 'What happens as I type?', 'Suggestions appear below the search box', 'Type the first few letters. Suggestions and matching pages appear under the search box.', 0.54, 0.29],
            [1, 'How do I see only news?', 'Select News to filter the results', 'Choose News. The filter appears above the results. Remove it to see the other pages again.', 0.38, 0.31],
            [2, 'What about dark mode?', 'Search follows the site theme', 'Switch to dark mode. The search box, filters and results follow the rest of the site.', 0.45, 0.36],
        ], 'Try a search in the lab.'),
    tour('image-workbench', 'Edit a photo and keep the original', 'Image Workbench for TYPO3 editors.',
        'Make a new version of a photo in TYPO3 while keeping the original file for other pages.', 0, [
            [0, 'Where do I crop the image?', 'Adjust the photo in the file list', 'Open the image editor and crop the photo. The preview shows the new framing as you work.', 0.44, 0.49],
            [1, 'Can I try a different image?', 'Describe a new picture', 'For a new image, describe what you need in the side panel. The result goes into the same folder.', 0.77, 0.37],
            [2, 'What happens when I save?', 'Save a copy under a new name', 'Choose a name for the copy. Existing pages can keep using the original photo.'],
        ], 'See Image Workbench in the lab.'),
    tour('innesto', 'Turn a component into editable content', 'Innesto for TYPO3 developers and editors.',
        'With Innesto, a developer brings a shadcn component into TYPO3. Editors can then change its content themselves.', 0, [
            [2, 'Where do editors find it?', 'Pick a block in the content wizard', 'Choose a block from the wizard. Each preview shows the layout before you add it to the page.', 0.52, 0.42],
            [0, 'What can I build?', 'A logo strip and live statistics', 'Here the editor supplies the logos and figures. The component takes care of the layout.', 0.5, 0.42],
            [1, 'How can I show a trend?', 'Put a chart beside the number', 'Use a small chart to show how a figure changed, right alongside the current value.', 0.5, 0.71],
            [3, 'Does the block follow my theme?', 'The same figures in dark mode', 'Switch the page to dark mode. The colours change and the figures stay in place.', 0.5, 0.35],
        ], 'Explore the examples in the lab.'),
    tour('jev', 'Send form mail to the right team', 'Jev for teams sharing a TYPO3 contact form.',
        'When a customer describes a problem, Jev can send the message straight to support. The customer need not choose a department.', 2, [
            [0, 'Is there enough to answer?', 'Ask for a useful message', 'An empty message gives the team nothing to work with. The form asks the visitor for more detail.', 0.49, 0.65],
            [2, 'Can I test the routing?', 'Try a sample message first', 'Enter a sample support request in the playground. Check the suggested team and confidence before using the rule.', 0.76, 0.39],
            [3, 'Why did a message go there?', 'Check the decision in the run log', 'Look up the call in the run log. You can check the answer, how long it took and the cost.', 0.50, 0.40],
        ], 'Try the forms in the lab.'),
]);
