/** All December editorial cuts. Use --spec with --remake and --silent, never the live registry. */
import editorial from './editorial.mjs';
import walkthroughs from './walkthroughs.mjs';
import tasks from './tasks.mjs';
import agents from './agent-tasks.mjs';

export default { ...editorial, ...walkthroughs, ...tasks, ...agents };
