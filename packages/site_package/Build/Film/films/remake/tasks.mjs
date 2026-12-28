/** A short task per film. Shot numbers follow the existing tour of the same name. */
import { tour } from './walkthroughs.mjs';

export default Object.fromEntries([
    tour('context-edit-records', 'Edit a record without losing your place', 'Context Edit Records for TYPO3 editors.',
        'Open a record beside its list. When you finish editing, the neighbouring records are still in view.', 0, [
            [0, 'Where does the editor open?', 'The form slides in beside the list', 'Click the pencil beside a news item. Its form opens on the right, with the original list still on the left.', 0.67, 0.32],
            [1, 'Can I change a page too?', 'Page properties open in the same panel', 'Open a page instead. The panel now shows the tabs you know from page properties.', 0.72, 0.32],
            [2, 'What about other records?', 'Edit an address in place', 'This time the record is an address. Change its details, close the panel and continue down the list.', 0.69, 0.48],
        ], 'Try the side panel in the lab.'),
    tour('blog', 'Publish a post like a TYPO3 page', 'TYPO3 Blog for editorial teams.',
        'Build a blog post from the same content elements you use on the rest of your TYPO3 site.', 2, [
            [0, 'Where do I write?', 'Build the post in the Page module', 'Write the introduction, add a picture and arrange the remaining content as you would on any page.', [0, 0.24, 0.74, 0.56]],
            [1, 'How do I find an older post?', 'Browse posts by author and date', 'The Posts module lists each article alongside its author, publication date, categories and tags.', [0, 0.4, 1, 0.5]],
            [2, 'What do readers see?', 'A headline, teaser and reading time', 'Readers can see the subject and the reading time before they start the article.', 0.38, 0.32],
            [3, 'Who controls comments?', 'Review comments before publication', 'Readers can reply below the article. Your team can check each comment before it appears.', 0.41, 0.41],
        ], 'See the blog in the lab.'),
    tour('news', 'Publish news in your own design', 'Desiderio templates for TYPO3 news editors.',
        'Write a story in the familiar news form. The list and the article already match your site.', 0, [
            [2, 'Where do I write the story?', 'Use the news record you know', 'Add a title, teaser and text. The other tabs hold media, categories and related stories.', [0, 0.22, 0.62, 0.68]],
            [0, 'How do readers find it?', 'Each story gets a dated card', 'The list shows a date and a short introduction on each card. Readers choose the story they want.', 0.34, 0.32],
            [1, 'What opens after a click?', 'The full story, starting with the teaser', 'The article opens with the headline and teaser. The content elements follow underneath.', 0.43, 0.40],
            [3, 'Does dark mode work too?', 'The same news in dark mode', 'Change the colour scheme. The cards and badges follow the rest of your site.', 0.34, 0.32],
        ], 'See the news examples in the lab.'),
    tour('visual-editor', 'Edit an accordion on the page', 'Visual Editor Enhancements for TYPO3 editors.',
        'Change a question while looking at the page your visitors see. The accordion stays in view.', 0, [
            [0, 'Where are the questions?', 'Open Entries beside the accordion', 'The Entries panel lists the questions in page order. Pick the one you want to change.', 0.72, 0.31],
            [1, 'How do I change the wording?', 'Rename the entry in the list', 'Edit the title in the list. For longer text or media, open the full form from the same entry.', 0.71, 0.45],
            [2, 'How do I add a question?', 'Add an entry below the list', 'Choose Add entry under the existing questions. The panel stays open while you work.', 0.62, 0.67],
            [3, 'Where do I change the layout?', 'Adjust the whole accordion', 'Open the settings beside the element to change the layout for all its questions together.', 0.31, 0.44],
            [{ image: 'vendor/webconsulting/desiderio/Resources/Public/Styleguide/Backend/feature-visual-editor-drop-zones-0f90dd60.webp', evidence: 'visual', focus: 'top', crop: [0.02, 0.22, 0.96, 0.62] }, 'Where does a new block land?', 'Drop straight onto a labelled line', 'Drag a preview from the library. A highlighted line marks the exact slot before you release.'],
        ], 'Explore on-page editing in the lab.'),
    tour('astryx', 'Give one section its own look', 'Astryx themes for TYPO3 site builders.',
        'Give a section of your site a different theme without rebuilding its pages. Here is how the pricing section changes.', 2, [
            [0, 'What can I change?', 'Compare fonts, colours and corners', 'Look at the same sample in several themes. Each changes the typography, colours and shape of the controls.', 0.4, 0.3],
            [1, 'Which pages use my choice?', 'Choose a theme in page properties', 'Choose a theme for the first page in the section. The pages below it inherit the same choice.', 0.66, 0.45],
            [2, 'What does Matcha look like?', 'A handwritten headline for pricing', 'Here is the pricing section in Matcha. Notice the lettering and the green buttons.', 0.31, 0.34],
            [3, 'Can I keep dark mode?', 'Choose the colour scheme separately', 'Switch to dark mode and the theme keeps its own fonts and shapes.', 0.4, 0.3],
        ], 'Compare the themes in the lab.'),
    tour('workos', 'One identity for both logins', 'WorkOS Auth for TYPO3 site administrators.',
        'Use the same identity on your website and in the TYPO3 backend. Editors can keep their existing sign-in method.', 1, [
            [0, 'How do visitors join?', 'Create an account on the website', 'Visitors can register by email or use an account with a provider such as Google or Microsoft.', 0.5, 0.4],
            [1, 'Where do editors sign in?', 'Use the same account in TYPO3', 'The backend offers the same sign-in options. Editors can still switch to the classic login form.', 0.5, 0.48],
            [2, 'How do I connect the two?', 'Copy the addresses from setup', 'The setup assistant lists the addresses the sign-in service needs to send people back to your site.', [0, 0.22, 0.72, 0.5]],
        ], 'Open the setup guide in the lab.'),
    tour('t3-ops', 'Test an update before it goes live', 'T3 Ops for teams managing TYPO3 sites.',
        'Run the update on a staging copy first. Your team can see which pages changed before deciding to release it.', 1, [
            [0, 'Which sites need attention?', 'Check core and extension updates', 'Start with the security overview. It brings core versions, extension updates and advisories together.', [0.16, 0.1, 0.82, 0.62]],
            [1, 'Where does the update run?', 'Rehearse the update on staging', 'The update assistant walks through the backup, installation and deployment on a staging copy.', 0.38, 0.48],
            [2, 'How do I spot a layout change?', 'Compare pages before and after', 'Open the run and inspect the page comparisons. A person decides whether the changes are ready for release.', 0.42, 0.51],
        ], 'Follow an update in the lab.'),
    tour('x402', 'Test a paid page before launch', 'x402 Paywall for TYPO3 site owners.',
        'Set a price on one TYPO3 page and check what a client receives before any money changes hands.', 1, [
            [0, 'Where do I set the price?', 'Enable payment in page properties', 'Open the page properties, switch on the paywall and enter the price for this page.', 0.39, 0.58],
            [1, 'Can I test it for free?', 'Inspect the payment request', 'The simulator requests the page and explains the payment details in the response. The test spends nothing.', [0, 0.22, 0.62, 0.48]],
            [2, 'What happens after launch?', 'Review settled payments', 'Open the dashboard to check the site configuration and review revenue from settled payments.', [0, 0.25, 0.99, 0.4]],
        ], 'Explore the simulator in the lab.'),
]);
