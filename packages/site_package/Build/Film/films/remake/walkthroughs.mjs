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
const detail = (image, x = 0.5, y = 0.5) => {
    const crop = Array.isArray(x) ? x : [x - 0.2, y - 0.18, 0.4, 0.36];
    const centre = crop[0] + crop[2] / 2;
    return { image, evidence: 'visual', focus: centre < 0.4 ? 'left' : centre > 0.6 ? 'right' : 'top', crop };
};

// The short answer is visible even with sound and captions off. The crop follows
// the control or change in the screenshot rather than shrinking the whole desktop.
// A step gives the whole rectangle [x, y, w, h] instead of its centre when the
// labels of a form or the first column of a table sit at the edge of the page.
export function tour(id, title, audience, promise, first, steps, close) {
    const source = films[id];
    const page = source?.url ?? HOST + '/';
    const name = source?.name ?? 'TYPO3 Lab';
    const picture = key => typeof key === 'number' ? shots(id)[key].image : key.image ?? capture(key);
    return hubFilm({
        id, name, newFilm: !source, page: source ? source.page : 505, slug: source?.slug ?? '/', url: page,
        placements: source?.placements, accent: source?.accent ?? '#66c4e1',
        palette: source?.palette ?? ['#155d73', '#1b7a95', '#0f4555'], music: 'calm',
        ...(id === 'home' ? { maxSeconds: 105 } : {}),
        title, audience, opening: { picture: { image: picture(first), evidence: 'visual', url: page }, say: promise },
        beats: steps.map(([key, ask, head, say, x, y]) => ({
            chapter: head, ask, say, ...(id === 'home' && !Array.isArray(key) ? { voiceAt: 'ask' } : {}),
            answer: Array.isArray(key) ? key : { ...(typeof key === 'object' ? key : detail(picture(key), x, y)), label: { head }, title: head },
        })),
        close: {
            line: id === 'home' ? 'Thank you, TYPO3 community!' : page,
            address: id === 'home' ? page : 'webconsulting.at', promptSign: false, say: close,
            ...(id === 'home' ? { mentions: [
                ['News', 'Georg Ringer'],
                ['Lufox AI-Extensions', 'Sebastian Mendel'],
                ['Solr for TYPO3', 'Olivier Dobberkau'],
                ['Visual Editor', 'Matthias “Kanti” Vogel'],
                ['Content Blocks', 'Nikita Hovratov'],
                ['Fluid components', 'Simon Praetorius'],
                ['StaticFileCache', 'Tim Lochmüller'],
            ] } : {}),
        },
    });
}
const answer = (id, index) => editorial[id].scenes[index].answer;

const screen = (image, head) => ({ image, focus: 'top', evidence: 'visual', ...(head ? { label: { head }, title: head } : {}) });
const themePreview = (key, name) => ({ ...screen(capture('home-' + key), 'ui.shadcn.com/create · ' + name), lockFrame: true });
const backend = (file, head) => screen('vendor/webconsulting/desiderio/Resources/Public/Styleguide/Backend/' + file + '.webp', head);

export default Object.fromEntries([
    tour('home', 'Desiderio in 100 seconds', 'For editors and developers.',
        { show: 'Many sites, hundreds of pages, several languages? That’s why we use TYPO3 with Desiderio.', say: 'Many sites, hundreds of pages, several languages? That’s why we use typo three with Desiderio.' }, backend('feature-easy-workspace-languages-23de7971'), [
            [[
                themePreview('aurora', 'Aurora'),
                themePreview('ember', 'Ember'),
                { ...themePreview('lagoon', 'Lagoon (dark)'), dissolve: true },
            ], 'What changes with a theme?', 'ui.shadcn.com/create', { show: 'We built this site with Desiderio content elements. Same charts, three different themes.', say: 'We built this site with Desiderio content elements. Same charts, three different themes.' }],
            [[
                screen(capture('home-innesto-blocks'), 'Blocks.so · Stats with Area Chart'),
                { ...screen(capture('home-innesto-fields'), 'innesto:add blocks/stats-10 --ai'), cue: 'AI' },
                { ...screen(capture('home-innesto-live'), 'typo3-lab.webconsulting.at/innesto-demo/'), cue: 'and', lockFrame: true },
                {
                    clip: 'home-innesto-heading', label: { head: 'Visual Editor · Edit and undo' },
                    focus: 'top', evidence: 'visual', cue: 'content', lockFrame: true,
                },
            ], 'Need a new block?', 'Innesto', {
                show: 'Pick a shadcn/ui chart. With AI, Innesto creates the fields and a styled TYPO3 content element. Change the heading. Undo.',
                say: 'Pick a Shad C N chart. With AI, Innesto creates the fields and a styled typo three content element. Change the heading. Undo.',
            }],
            [backend('feature-visual-editor-element-library-e630cce5'), 'How do I add content?', 'Visual Editor Enhancements · Element Library', {
                show: 'Thanks to Kanti for the Visual Editor. We added the Element Library.',
                say: 'Thanks to Kanti for the Visual Editor. We added the Element Library.',
            }],
            [[
                screen(shots('easy-workspace')[0].image, 'Easy Workspace · Save a draft'),
                { ...screen(shots('easy-workspace')[1].image, 'Choose what to publish'), cue: 'Publish' },
            ], 'Can I edit a live page safely?', 'Easy Workspace', 'Easy Workspace keeps your edits private. Publish just the changes you approve.'],
            [[
                screen(shots('records-list')[3].image, 'Records List Types · Cards'),
                screen(shots('records-list')[1].image, 'Records List Types · Compact'),
                backend('feature-records-list-canvas-60f3efc5', 'Records List Types · Canvas'),
            ], 'How do I browse records?', 'Records List Types', 'Browse records as cards, a compact list or a canvas of connections.'],
            [[
                screen(shots('news')[0].image, 'News · List'),
                screen(shots('news')[1].image, 'News · Article'),
                { ...screen('vendor/webconsulting/desiderio/Resources/Public/Styleguide/Frontend/frontend-feature-blog-list-d69aaec1.webp', 'Blog · List'), cue: 'blog' },
                screen(shots('blog')[2].image, 'Blog · Post'),
            ], 'What do readers see?', 'News and blog', 'Open a news story or blog post straight from its list.'],
            [[
                screen(shots('solr')[0].image, 'Solr · Search suggestions'),
                { ...screen(shots('solr')[1].image, 'Solr · Filter results'), cue: 'filter' },
            ], 'How do I find it?', 'Apache Solr', { show: 'Solr suggests matches as you type. Then filter the results.', say: 'Solar suggests matches as you type. Then filter the results.' }],
            [screen(shots('image-workbench')[0].image), 'Need a different crop?', 'Image Workbench', { show: 'Crop images right inside TYPO3.', say: 'Crop images right inside typo three.' }],
            [[
                screen('vendor/webconsulting/desiderio/Resources/Public/Styleguide/Frontend/frontend-gallery-demo-request-f2614531.png', 'Demo request · Built-in TYPO3 form'),
                { ...screen(shots('powermail')[1].image, 'Powermail · Contact form'), cue: 'Power' },
                { ...screen(shots('jev')[2].image, 'Jev · Test the routing rule'), cue: 'routes' },
            ], 'Do I have to build every form?', 'Forms and routing', {
                show: 'The demo request comes with its own form. For Powermail, Jev routes messages to the right team.',
                say: 'The demo request comes with its own form. For Power mail, Jev routes messages to the right team.',
            }],
            [screen(shots('agentation')[0].image), 'Where should I leave feedback?', 'Agentation · Visual feedback', 'With Agentation, point to the exact spot and leave a note.'],
            [[
                backend('feature-visual-editor-field-chooser-a8716d4f', 'Content Blocks · Fill in the fields'),
                { ...screen(shots('desiderio')[3].image, 'Fluid components · Consistent layouts'), cue: 'Fluid' },
                { ...screen(capture('home'), 'StaticFileCache · Ready for busy days'), cue: 'Static' },
            ], 'What happens when I publish?', 'From editing to the live page', {
                show: 'Content Blocks defines the fields. Fluid handles layouts. StaticFileCache serves more readers at once.',
                say: 'Content Blocks defines the fields. Fluid handles layouts. Static File Cache serves more readers at once.',
            }],
            [[
                screen(capture('home-skills'), 'Skillflow · Find a skill'),
                { ...screen(capture('home-typo3-accessibility'), 'typo3-accessibility · Keyboard navigation'), crop: [0.30, 0.235, 0.69, 0.47], cue: 'keyboard' },
                { ...screen(capture('home-typo3-seo'), 'typo3-seo · Search results'), crop: [0.30, 0.235, 0.69, 0.47], cue: 'search' },
                { ...screen(capture('home-typo3-upgrade-run'), 'typo3-upgrade-run · Plan an upgrade'), crop: [0.30, 0.235, 0.69, 0.47], cue: 'plan' },
            ], 'What can our AI skills do?', 'Skills by webconsulting', {
                show: 'We built skills for TYPO3. Find them in Skillflow to check keyboard navigation, improve search results or plan an upgrade.',
                say: 'We built skills for typo three. Find them in Skill Flow to check keyboard navigation, improve search results or plan an upgrade.',
            }],
            [screen(shots('astryx')[0].image), 'Can a section look different?', 'Astryx · Themes by section', 'Astryx gives each section its own look.'],
            [[
                screen('vendor/webconsulting/webcon-templates/Resources/Private/Fixtures/Overview/templates-contact-sheet-b7e184bb.webp', '10 website templates · 237 demo pages'),
                { ...screen('vendor/webconsulting/webcon-templates/Resources/Private/Fixtures/Overview/templates-home-ocra-a0b84ef6.webp', 'Ocra · A ceramics studio'), cue: 'Together' },
                screen('vendor/webconsulting/webcon-templates/Resources/Private/Fixtures/Overview/templates-inner-ombra-menu-5feee3ba.webp', 'Ombra · A restaurant menu'),
            ], 'How do I import a whole site?', 'Import templates into TYPO3', {
                show: 'See how to import ten templates into TYPO3. Together they include 237 demo pages.',
                say: 'See how to import ten templates into typo three. Together they include two hundred and thirty seven demo pages.',
            }],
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
            [2, 'Can I test the routing?', 'Try a sample message first', 'Enter a sample support request in the playground. Check the suggested team and confidence before using the rule.', [0, 0.105, 1, 0.78]],
            [3, 'Why did a message go there?', 'Check the decision in the run log', 'Look up the call in the run log. You can check the answer, how long it took and the cost.', [0, 0.26, 1, 0.6]],
        ], 'Try the forms in the lab.'),
]);
