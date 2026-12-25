/**
 * Factories for films in the design of 2026-12-05 (`format: 2`; plan docs/plans/2026-12-05-film-remake.md,
 * section 6; Build/Film/README.md explains every field). A worker writes a skill film or a hub film with
 * these and never has to read film.html:
 *
 *   export default Object.fromEntries([skillFilm({ slug, name, audience, opening, beats })]);
 *
 * Remade films live in films/remake/ and are rendered with `render-films.mjs --remake`, so the films that
 * are not remade yet keep their old specification (films/index.mjs) and render exactly as before. When a
 * remake is approved, its id moves from films/index.mjs to the remake registry for good (see the README).
 */

import { HOST, SHOTS } from '../feature-film.mjs';
import { SKILLS_REPO } from '../skill-film.mjs';
import { CLIENTS } from '../../lib/design.mjs';

export { HOST, SHOTS, CLIENTS };
export const SKILLS_CLONE = 'git clone https://github.com/dirnbauer/typo3-skills.git';
const CLOSE_SAY = 'Open source. Clone the skills, and help us improve them.';

/** A Styleguide screenshot by its folder and name: 'Frontend/frontend-feature-…webp'. */
export const shot = (path) => SHOTS + path;

/**
 * A skill film: one job of a skill group, start to finish (R3). Beats are { chapter, ask, answer, say,
 * focus?, highlight?, label?, pending? }; a beat whose answer is still missing keeps `answer: null` and a
 * `pending` note, and the render refuses it (render-films.mjs --skip-unanswered drops it for a silent
 * review cut).
 */
export function skillFilm({ slug, name, title = name, audience, opening, beats, close = {}, maxSeconds = 75, music = 'focus', accent, palette, alt, description }) {
    const id = `skills-${slug}`;
    const path = `/ai/agentic-skills/${slug}`;
    return [id, {
        format: 2,
        kind: 'skill',
        name,
        slug: path,
        title: `${name}: agent skills for TYPO3`,
        url: `${HOST}${path}/`,
        style: 'home',
        accent,
        palette,
        music,
        maxSeconds,
        // Takes and narration.json of the remake: audio/remake/<id>/, so the old film's narration stays.
        audio: `remake/${id}`,
        placements: [{ slug: path }],
        video: { header: name, description: description ?? `<p>${audience} Narrated, with selectable captions.</p>` },
        alt: alt ?? `Film, {duration} seconds: ${name}. ${audience} Each step shows what you ask your coding agent and the real result. `
            + 'Narrated, with selectable captions.',
        scenes: [
            { type: 'opening', title, audience, clients: true, ...opening },
            ...beats.map((beat) => ({ type: 'askAnswer', ...beat })),
            { type: 'close', line: close.line ?? SKILLS_CLONE, address: close.address ?? SKILLS_REPO, say: close.say ?? CLOSE_SAY },
        ],
    }];
}

/**
 * A hub film (lab-overview, ai): pictures and voice, no asks. A beat's answer is a list of pictures, each
 * held at least 1.2 s, each with its own label ({ eyebrow, head }) and the word (`cue`) that brings it up.
 */
export function hubFilm({ id, name, header = name, title = name, audience, page, slug, url, placements, opening, beats, close, maxSeconds = 60, music = 'calm', musicAt = 0, accent, palette, alt, description, newFilm = false }) {
    return [id, {
        format: 2,
        kind: 'hub',
        // A film made in this design from the start (no old film with its id in films/index.mjs to replace).
        ...(newFilm ? { newFilm: true } : {}),
        name,
        page,
        slug,
        title: `${name}: overview film`,
        url,
        accent,
        palette,
        music,
        ...(musicAt ? { musicAt } : {}),
        maxSeconds,
        audio: `remake/${id}`,
        placements: placements ?? [{ slug }],
        video: { header, description: description ?? `<p>${audience} Narrated, with selectable captions.</p>` },
        alt: alt ?? `Overview film, {duration} seconds: ${name}. ${audience} Narrated, with selectable captions.`,
        scenes: [
            { type: 'opening', title, audience, clients: false, ...opening },
            ...beats.map((beat) => ({ type: 'askAnswer', ...beat })),
            { type: 'close', ...close },
        ],
    }];
}
