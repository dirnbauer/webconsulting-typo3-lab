/** Agent and integration films for review. Each follows one practical decision. */
import { tour } from './walkthroughs.mjs';

export default Object.fromEntries([
    tour('agentation', 'Show an agent exactly what to fix', 'Agentation for TYPO3 editors and developers.',
        'Mark the problem on the screen where you found it. Your coding agent gets the note and its location together.', 0, [
            [0, 'Where do I leave a note?', 'Select the problem on the page', 'Select the part that needs attention. Here the editor has marked a specific part of the backend.', [0.23, 0.2, 0.77, 0.6]],
            [0, 'What should I write?', 'Describe the change beside the item', 'Write what you expected to see. The marker supplies the location, so you can keep the note short.', [0.23, 0.48, 0.63, 0.32]],
            [1, 'How does the agent get my note?', 'Connect the agent in the module', 'Copy the connection settings into your coding agent. Use the module to check its status and review notes.', [0, 0.24, 0.74, 0.58]],
        ], 'See the setup in the lab.'),
    tour('agent-nexus', 'Six agent protocols on TYPO3', 'Agent Nexus for TYPO3 teams testing agents.',
        'Run six agent protocols on your TYPO3 site. A shopping agent prepares a cart, and a person decides.', { image: 'vendor/webconsulting/desiderio/Resources/Public/Styleguide/Frontend/frontend-feature-agent-nexus-stage-24bfd54e.webp', evidence: 'visual' }, [
            [{ image: 'vendor/webconsulting/desiderio/Resources/Public/Styleguide/Frontend/frontend-feature-agent-nexus-hub-ed95db24.webp', evidence: 'visual', focus: 'top', crop: [0.04, 0.14, 0.92, 0.78] }, 'Which protocols can I try?', 'Six protocols with live demos', 'Open the hub to inspect six agent protocols, each with its endpoints and a working demo.'],
            [2, 'What did the agent choose?', 'Review the cart and prices', 'Check the products, quantities and total. Nothing is ordered while the cart is waiting for approval.', 0.45, 0.54],
            [1, 'Can I stop a proposed action?', 'The run waits for a decision', 'See the steps as they happen. When a step needs approval, a person can accept or decline.', 0.49, 0.65],
            [3, 'How do I check what happened?', 'Trace requests in the traffic log', 'Open the traffic log to follow the requests and events. Personal details are masked in the log.', [0, 0.3, 1, 0.6]],
        ], 'Explore the demos in the lab.'),
    tour('llms-txt', 'Give AI tools a guide to your site', 'llms.txt for multilingual TYPO3 sites.',
        'Turn the titles and descriptions your editors already write into a guide that AI tools can read.', 0, [
            [2, 'Where does the text come from?', 'Reuse the page title and description', 'Editors keep working in page properties. The title names the link and the description explains what readers will find.', [0, 0.24, 0.757, 0.36]],
            [1, 'What about translations?', 'Each language gets its own links', 'Open the translated file. Its titles and addresses point to the matching language version of each page.', 0.35, 0.37],
            [0, 'How do agents find site tools?', 'The companion guide lists interfaces', 'The companion file, agents dot M D, tells an agent which interfaces the site actually provides.', 0.39, 0.34],
        ], 'Inspect the files in the lab.'),
    tour('mcp-server', 'Review an AI edit before it goes live', 'MCP Server for TYPO3 teams.',
        'Give an assistant access to specific TYPO3 tools. Editors can review proposed changes before visitors see them.', 0, [
            [0, 'What can the assistant do?', 'Check which tools can write', 'The catalogue distinguishes tools that read data from tools that change it. Some are reserved for administrators.', [0, 0.33, 1, 0.62]],
            [1, 'Is the connection ready?', 'Run the connection checks', 'Check the endpoint, sign-in and workspaces. When a check fails, the module explains what needs attention.', [0, 0.38, 0.62, 0.5]],
            [2, 'What happens after an edit?', 'Review the change in a workspace', 'The assistant prepares a draft in a workspace. An editor compares the wording and decides what to publish.', 0.5, 0.56],
        ], 'See the workflow in the lab.'),
    tour('nr-llm-manual', 'Change the model behind a task', 'nr-llm for TYPO3 administrators.',
        'Set up an AI task once. Later you can change its model in TYPO3 and test the result before using it.', 2, [
            [0, 'Where does the key go?', 'Connect a provider through the vault', 'The vault stores the key. An administrator can see that the connection is configured without displaying the key.', [0, 0.14, 0.6, 0.32]],
            [1, 'Which model fits the job?', 'Compare the available models', 'Compare what the models can do and how much text they accept. Choose one that fits your task.', [0, 0.35, 0.636, 0.49]],
            [2, 'Where do I change it?', 'Edit the named configuration', 'The feature uses a named configuration. Change the model there to update the tasks that use it.', [0, 0.7, 0.7, 0.3]],
            [3, 'Will it work?', 'Test before assigning the task', 'Run a test and check the response before the configuration handles real requests.', 0.5, 0.51],
        ], 'Follow the guide in the lab.'),
    tour('nr-vault', 'Check who used an API key', 'nr-vault for TYPO3 administrators.',
        'Check who used a key and when, while the key itself stays hidden from the list.', 2, [
            [0, 'Which key am I looking for?', 'Find the owner and read count', 'Find the entry by its name and owner. You can check the read count without displaying the value.', [0, 0.19, 0.73, 0.5]],
            [1, 'Is the vault ready?', 'Review the open checks', 'The readiness screen flags unfinished setup and explains what an administrator needs to do next.', [0, 0.38, 0.62, 0.46]],
            [2, 'Was access allowed?', 'Inspect the audit log', 'Look up the application and time in the audit log. You can see denied attempts alongside successful reads.', [0, 0.22, 0.88, 0.5]],
        ], 'Explore the vault in the lab.'),
    tour('sg-apicore', 'Try an API request in the browser', 'sg_apicore for developers connecting apps to TYPO3.',
        'See the data your app will receive from TYPO3 before you write the integration.', 0, [
            [1, 'Which requests are available?', 'Find the operation in the API docs', 'Open the group for your data. The documentation lists the available operations and their request paths.', 0.38, 0.64],
            [0, 'What comes back?', 'Inspect a real JSON response', 'Run a request in the browser. The response shows the returned fields and how the results are divided into pages.', 0.36, 0.46],
            [2, 'Where do I manage access?', 'Check the endpoint in TYPO3', 'The backend lists each endpoint and its permissions. Check the intended access before connecting a client.', [0, 0.42, 0.89, 0.45]],
        ], 'See the API in the lab.'),
    tour('skillflow', 'Review content as it changes hands', 'Skillflow for TYPO3 editorial teams.',
        'Run the same checks whenever a draft reaches review. The editor gets a report attached to that run.', 1, [
            [2, 'Which check should I use?', 'Read the skill description', 'Browse the active skills. Open a skill to see what it checks before adding it to a workflow.', 0.35, 0.43],
            [0, 'When does the check run?', 'Assign it to a review stage', 'Choose the stage in the workspace. Sending a record to that stage starts the review.', 0.39, 0.39],
            [1, 'Where are the findings?', 'Open the report for that run', 'Check the run status and read the report. The findings tell the editor where to look next.', [0, 0.16, 0.99, 0.7]],
        ], 'See the workflow in the lab.'),
    tour('skillspector', 'See why a skill was flagged', 'Skillspector for TYPO3 administrators.',
        'Review the exact passage that triggered a warning before deciding whether a skill should remain available.', 0, [
            [0, 'Which finding matters first?', 'Start with the severity', 'Open the findings for one skill. Use the severity of each warning to decide where to start.', [0, 0.04, 0.81, 0.5]],
            [0, 'What triggered the warning?', 'Read the matched passage', 'The report points to a line and shows the matching text. Read it in context before making a decision.', 0.43, 0.66],
            [1, 'Who decides what to hide?', 'An administrator confirms the change', 'The check leaves the skill untouched. An administrator decides whether to hide it and confirms the action.', 0.5, 0.5],
        ], 'Inspect an example in the lab.'),
    tour('typo3-abilities', 'Decide what an agent may do', 'Abilities Registry for TYPO3 administrators.',
        'Check which actions are available to an agent, which need a person and what happened on each attempt.', 0, [
            [0, 'What actions are available?', 'Find the action in the catalogue', 'The catalogue lists the actions the site provides and the interfaces that can call each one.', [0, 0.31, 0.6, 0.5]],
            [1, 'Who can approve this action?', 'A person reviews the request', 'For a high-risk action, a person must review the request. The agent cannot approve its own work.', [0, 0.33, 0.5, 0.5]],
            [2, 'Can I check the outcome?', 'Look up the attempt in the log', 'Find the action in the log. It records denied attempts as well as successful calls.', [0, 0.4, 0.6, 0.52]],
        ], 'Browse the examples in the lab.'),
]);
