/** All December editorial cuts. Shared by the screening room and the remake renderer. */
import newsletter from './newsletter.mjs';
import editorial from './editorial.mjs';
import walkthroughs from './walkthroughs.mjs';
import tasks from './tasks.mjs';
import agents from './agent-tasks.mjs';

export default { ...editorial, ...walkthroughs, ...tasks, ...agents, ...newsletter };
