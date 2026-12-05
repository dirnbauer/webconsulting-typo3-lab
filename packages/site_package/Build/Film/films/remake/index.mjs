/**
 * Films remade in the design of 2026-12-05 (`format: 2`), rendered with `render-films.mjs --remake`.
 * Same ids as the old films in films/index.mjs, which keep rendering as before until a remake replaces them.
 */
import designSystem from './skills-design-system.mjs';
import labOverview from './lab-overview.mjs';

export const remakes = { ...labOverview, ...designSystem };
