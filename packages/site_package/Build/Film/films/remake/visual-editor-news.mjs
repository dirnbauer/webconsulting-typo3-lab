import { HOST, hubFilm } from './design-film.mjs';

const id = 'visual-editor-news';
const slug = '/features/visual-editor';
const url = HOST + slug + '/';
const picture = (name, head) => ({
    clip: id + '-' + name, evidence: 'visual', focus: 'top', lockFrame: true,
    label: { head }, title: head,
});
const beat = (chapter, ask, answer, say) => ({ chapter, ask, answer, say });

export default Object.fromEntries([hubFilm({
    id, newFilm: true, name: 'Edit news in the Visual Editor', audience: 'For TYPO3 editors.',
    page: 2080, slug, url, placements: [{ slug, after: { film: 'visual-editor' } }],
    maxSeconds: 80, music: 'calm',
    description: '<p>Change a headline in the news list, then open the article to edit its teaser and format the body text.</p>',
    opening: {
        picture: picture('initial', 'Visual Editor'),
        say: 'Here’s how to edit a news article in the TYPO3 Visual Editor.',
    },
    beats: [
        beat('Find the page', 'Where do I start?', [picture('tree', 'Content → Edit'), picture('filter', 'Search for News')],
            'Under Content, choose Edit. Search the page tree for News.'),
        beat('News list', null, picture('browse', 'Open the News page'),
            'Select the News page, close the page tree and scroll down to the article cards.'),
        beat('Headline', 'How do I change a headline?', picture('headline', 'Edit the headline on the card'),
            'Click the headline once to edit it. Select the text and type the new title.'),
        beat('Save the title', null, picture('save1', 'Save the headline'),
            'Click Save before you open the full article.'),
        beat('Open the article', 'How do I open the full story?', [picture('open', 'Mac · Command + click'), picture('go', 'Windows · Ctrl + click')],
            'On a Mac, hold Command and click the headline. On Windows, hold Control and click.'),
        beat('Teaser', 'Where do I edit the introduction?', picture('lead', 'Rewrite the teaser'),
            'The full article opens in the editor. Click the teaser under the headline and rewrite it.'),
        beat('Article text', null, picture('write', 'Add the opening time'),
            'Click in the body to add a sentence. Let’s add the opening time.'),
        beat('Bold text', 'How do I format the text?', picture('bold', 'Select the time and click Bold'),
            'Select the opening time. Click Bold in the toolbar, then click outside the text.'),
        beat('Save both changes', null, [picture('save2', 'Save both changes'), picture('confirmed', '2 changes saved')],
            'The Save button shows two changes. Click it, then look for the green confirmation.'),
        beat('Reader view', 'What will readers see?', picture('result', 'The finished article'),
            'Here’s the finished article, with the new headline, shorter teaser and opening time.'),
    ],
    close: { line: url, address: 'webconsulting.at', promptSign: false, say: 'Explore the Visual Editor in the lab.' },
})]);
