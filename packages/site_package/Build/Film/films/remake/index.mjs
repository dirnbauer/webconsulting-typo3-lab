/**
 * Films remade in the design of 2026-12-05 (`format: 2`), rendered with `render-films.mjs --remake`.
 * Same ids as the old films in films/index.mjs, which keep rendering as before until a remake replaces them.
 */
import visualEditorNews from './visual-editor-news.mjs';
import approved from './review.mjs';
import accessibility from './skills-accessibility.mjs';
import contentModelling from './skills-content-modelling.mjs';
import designSystem from './skills-design-system.mjs';
import editorExperience from './skills-editor-experience.mjs';
import labOverview from './lab-overview.mjs';
import ai from './ai.mjs';
import agenticSkills from './agentic-skills.mjs';
import redaktion from './redaktion.mjs';
import searchSeoAgents from './skills-search-seo-agents.mjs';
import securityOperations from './skills-security-operations.mjs';
import codeMigration from './skills-code-migration.mjs';
import v14Development from './skills-v14-development.mjs';
import testingQuality from './skills-testing-quality.mjs';
import releaseOpenSource from './skills-release-open-source.mjs';
import upgradePlanning from './skills-upgrade-planning.mjs';
import provenSiteUpgrade from './skills-proven-site-upgrade.mjs';
// Developer tools section (film worker F7)
import developerTools from './developer-tools.mjs';
import localModels from './local-models.mjs';
import hardware from './hardware.mjs';
import inklingSmall from './inkling-small.mjs';
import openideaT3Idea from './openidea-t3-idea.mjs';
import t3Code from './t3-code.mjs';
import qwen4 from './qwen-4-35b.mjs';
// The two pages of 2026-12-19 (docs/plans/2026-12-19-innesto-demo-and-technical-features.md)
import innestoDemo from './innesto-demo.mjs';
import technicalFeatures from './technical-features.mjs';
// The European Civilization Atlas on /software/civilization-atlas (2026-12-19)
import civilizationAtlas from './civilization-atlas.mjs';
// The extension topics below /features (2026-12-20)
import events from './events.mjs';
import glossary from './glossary.mjs';
import addresses from './addresses.mjs';
import jobs from './jobs.mjs';
import downloads from './downloads.mjs';
import scorm from './scorm.mjs';
import members from './members.mjs';
// The Powermail Studio page (2026-12-23)
import powermailStudio from './powermail-studio.mjs';

export const remakes = { ...visualEditorNews, ...labOverview, ...ai, ...agenticSkills, ...redaktion, ...accessibility, ...contentModelling, ...designSystem, ...editorExperience, ...searchSeoAgents, ...securityOperations, ...codeMigration, ...v14Development, ...testingQuality, ...releaseOpenSource, ...upgradePlanning, ...provenSiteUpgrade, ...developerTools, ...localModels, ...hardware, ...inklingSmall, ...openideaT3Idea, ...t3Code, ...qwen4, ...innestoDemo, ...technicalFeatures, ...civilizationAtlas, ...events, ...glossary, ...addresses, ...jobs, ...downloads, ...scorm, ...members, ...powermailStudio, ...approved };
