/**
 * skills-search-seo-agents in the design of 2026-12-05: the final lines of the runs of 2026-12-05
 * (docs/reports/2026-12-overhaul/films-f1-skill-runs.md, round 2, "Final lines per film").
 *
 * Evidence: footage/skills-search-seo-agents/
 *   raw/seo.transcript.txt            the lab, read-only (GET and SQL), 2026-12-05 14:44–14:45; its curl lines were
 *                                     rewritten by a sed in the run itself ("<lab>"): not shown, run again after the reseed
 *   raw/scheduler-jq.transcript.txt   jq over the stored Scheduler audit of the lab (13:53), by the assembly worker
 *   raw/structured-data/*             scratch site film-skills-search-seo-agents (TYPO3 14.3.12, news 14.1.3,
 *                                     brotkrueml/schema 4.5.0), the offline schema.org check (release 30.1)
 *   raw/webmcp/chrome158-f3.log       Chrome 158 with WebMCP testing, the tool called from a test script (F3 rebuild)
 *   png/f3-*.png                      the rebuilt scratch site at 2 device px (capture/scratch-f3.mjs)
 * Terminal lines are verbatim (`source`); a gap is a whole-line "…" (footage/_tools/verify-film-lines.mjs).
 * News texts: the TYPO3 Core changelog, © TYPO3 contributors, GPL-2.0-or-later (attribution in the description).
 */

import { skillFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/skills-search-seo-agents/';
const ok = (text) => ['success', text];
const err = (text) => ['error', text];
const dim = (text) => ['muted', text];
const GAP = dim('…');
const LAB = 'Claude Code · the lab, read-only · 2026-12-05 14:44';
const SCRATCH = 'scratch TYPO3 14.3.12 · news · brotkrueml/schema';

export default Object.fromEntries([skillFilm({
    slug: 'search-seo-agents',
    name: 'Search, SEO and agents',
    audience: 'For developers who make TYPO3 v14 sites findable.',
    music: 'focus',
    description: '<p>For developers who make TYPO3 v14 sites findable. Narrated, with selectable captions.</p>'
        + '<p>News texts: the TYPO3 Core changelog 12.0–14.3, © TYPO3 contributors, GPL-2.0-or-later (github.com/TYPO3/typo3); '
        + 'shortened and imported as news for this film.</p>',
    opening: {
        // A blog article of the lab (after the reseed, 3 device px, English UI): the page a search engine and an
        // agent read. textPx: the headline, lines.py png/lab-article.png → 129 (× 0.5 in the full frame).
        picture: { image: `${FOOT}png/lab-article.png`, crop: [0, 0, 1, 1], textPx: 129, title: 'webconsulting-typo3-lab.ddev.site/blog/en/a-spring-picnic-a-packing-list' },
        say: 'A site has to be found three ways now: by search engines, by its own search and by AI agents. Four skills cover all three.',
    },
    beats: [
        {
            chapter: 'Language versions',
            ask: 'Check our language versions for Google.',
            label: { eyebrow: 'typo3-seo', head: 'Language versions' },
            answer: [
                {
                    // The lab's blog in English, then in German, through its language switch (after the reseed,
                    // 3 device px). textPx: the intro line, lines.py png/lab-blog-en.png → 58.
                    image: `${FOOT}png/lab-blog-en.png`,
                    crop: [0.02, 0, 0.96, 0.6],
                    textPx: 58,
                    highlight: [0.93, 0.02, 0.05, 0.04],
                    title: 'webconsulting-typo3-lab.ddev.site/blog/en/',
                },
                { image: `${FOOT}png/lab-blog-de.png`, crop: [0.02, 0, 0.96, 0.6], textPx: 58, title: 'webconsulting-typo3-lab.ddev.site/blog/', cue: 'canonical' },
                {
                    // The skill's check run again against the lab with its real address (raw/seo-f3.transcript.txt).
                    terminal: {
                        title: 'Claude Code · webconsulting-typo3-lab, read-only · 2026-12-05 18:08',
                        source: `${FOOT}raw/seo-f3.transcript.txt`,
                        prompt: "curl -sk https://webconsulting-typo3-lab.ddev.site/blog/en/ | grep -o -E '<link rel=\"(canonical|alternate)\"[^>]*>'",
                        lines: [
                            '<link rel="canonical" href="https://webconsulting-typo3-lab.ddev.site/blog/en/">',
                            '<link rel="alternate" hreflang="de-DE" href="https://webconsulting-typo3-lab.ddev.site/blog/">',
                            '<link rel="alternate" hreflang="en-US" href="https://webconsulting-typo3-lab.ddev.site/blog/en/">',
                            '<link rel="alternate" hreflang="zh-CN" href="https://webconsulting-typo3-lab.ddev.site/blog/zh/">',
                            '<link rel="alternate" hreflang="x-default" href="https://webconsulting-typo3-lab.ddev.site/blog/">',
                            GAP,
                            dim("$ curl -sk -o /dev/null -w '%{http_code} %{content_type}\\n' https://webconsulting-typo3-lab.ddev.site/blog/sitemap.xml"),
                            ok('200 application/xml;charset=utf-8'),
                        ],
                    },
                    cue: 'hreflang',
                },
            ],
            focus: 'top',
            say: 'For search engines: sitemaps, canonical URLs, hreflang and meta tags, starting where the symptom shows.',
        },
        {
            chapter: 'Structured data',
            ask: 'Add structured data to the news pages.',
            label: { eyebrow: 'typo3-structured-data', head: 'Structured data' },
            answer: [
                {
                    // The article in the browser: headline, date, author, teaser, the record the JSON-LD is built from.
                    // textPx: the teaser line, lines.py png/f3-article.png → 29.
                    image: `${FOOT}png/f3-article.png`,
                    crop: [0.18, 0.17, 0.66, 0.33],
                    textPx: 29,
                    title: 'film-skills-search-seo-agents.ddev.site/news/article',
                },
                {
                    // The offline schema.org check of the run of 15:10–15:12 (raw/structured-data.transcript.txt, the
                    // run's raw capture).
                    terminal: {
                        title: 'Claude Code · film-skills-search-seo-agents · schema.org 30.1',
                        source: `${FOOT}raw/structured-data.transcript.txt`,
                        prompt: 'python3 -I tools/check_jsonld.py input-schemaorg/data/releases/30.1/schemaorg-current-https.jsonld /tmp/f1-art.html',
                        lines: [
                            "1 JSON-LD block(s); vocabulary: 1016 types, 1694 properties",
                            err("ERROR   block0[0]:WebPage.mainEntity.dateModified 2026-12-05T15:10:51+01:00 is before datePublished 2026-12-05T15:10:52+01:00"),
                            "NOTE    block0[0]:WebPage.mainEntity: no image (recommended by Google for articles)",
                            "1 error(s), 1 note(s)",
                            GAP,
                            dim("$ python3 -I tools/check_jsonld.py input-schemaorg/data/releases/30.1/schemaorg-current-https.jsonld article-after.html"),
                            "1 JSON-LD block(s); vocabulary: 1016 types, 1694 properties",
                            "NOTE    block0[0]:WebPage.mainEntity: no image (recommended by Google for articles)",
                            ok("0 error(s), 1 note(s)"),
                        ],
                    },
                    highlight: { lines: [8, 8] },
                    cue: 'schema',
                },
            ],
            focus: 'top',
            say: 'Structured data is built from the records that render the page. The schema check found one error; now none.',
        },
        {
            chapter: 'Site search',
            ask: 'Why is our search queue not empty?',
            label: { eyebrow: 'typo3-solr', head: 'Site search' },
            answer: [
                {
                    // The lab's Solr queue after the reseed (read-only SQL, raw/seo-f3.transcript.txt): 13 pages never
                    // indexed, one with an error; then where they are, and the index workers' last runs.
                    terminal: {
                        title: 'Claude Code · webconsulting-typo3-lab, read-only · 2026-12-05 18:10',
                        source: `${FOOT}raw/seo-f3.transcript.txt`,
                        prompt: "ddev mysql -e \"SELECT item_type, COUNT(*) AS items, SUM(indexed=0) AS never_indexed, SUM(errors<>'') AS with_errors FROM tx_solr_indexqueue_item GROUP BY item_type\"",
                        lines: [
                            'item_type\titems\tnever_indexed\twith_errors',
                            'pages\t294\t13\t1',
                            'tx_news_domain_model_news\t43\t0\t0',
                            'tx_nrllm_skill\t122\t0\t0',
                            dim("$ ddev mysql -e \"SELECT q.root, COUNT(*) AS never_indexed, SUM(q.errors<>'') AS with_errors FROM tx_solr_indexqueue_item q WHERE q.item_type='pages' AND q.indexed=0 GROUP BY q.root\""),
                            'root\tnever_indexed\twith_errors',
                            '15\t1\t1',
                            '1400\t12\t0',
                            dim("$ grep -n 'solr_enabled_read' config/sites/agent-nexus/config.yaml"),
                            '30:solr_enabled_read: false',
                        ],
                    },
                    highlight: { lines: [1, 1] },
                },
                {
                    terminal: {
                        title: 'Claude Code · webconsulting-typo3-lab, read-only · 2026-12-05 18:10',
                        source: `${FOOT}raw/seo-f3.transcript.txt`,
                        prompt: "ddev mysql -e \"SELECT uid, FROM_UNIXTIME(lastexecution_time) AS last_run FROM tx_scheduler_task WHERE serialized_task_object LIKE '%IndexQueueWorker%' OR tasktype LIKE '%IndexQueueWorker%'\"",
                        lines: [
                            'uid\tlast_run',
                            '2\t2026-09-13 02:29:53',
                            '3\t2026-09-13 02:30:14',
                            '4\t2026-09-13 02:30:40',
                            '7\t2026-09-20 21:29:45',
                            '8\t2026-09-13 02:31:26',
                            '10\t2026-09-13 02:32:56',
                        ],
                    },
                    cue: 'stuck',
                },
            ],
            focus: 'top',
            say: 'For your own search: Apache Solr, from indexing and facets to finding why a queue is stuck.',
        },
        {
            chapter: 'Forms for agents',
            ask: 'Let agents use our contact form.',
            label: { eyebrow: 'typo3-webmcp', head: 'Forms for agents' },
            answer: [
                {
                    // Chrome 158 with WebMCP testing, after the page's tool ran: name, email and message filled, the
                    // consent box empty, nothing sent (rebuilt scratch site, 4 device px on a 960 px wide window).
                    // textPx: the consent line, measure-text.mjs png/f3-webmcp-filled.png 0.105,0.585,0.37,0.04 → 58.
                    image: `${FOOT}png/f3-webmcp-filled.png`,
                    crop: [0.08, 0.25, 0.4, 0.43],
                    textPx: 58,
                    highlight: [0.083, 0.585, 0.4, 0.045],
                    title: 'Chrome 158 · WebMCP testing · film-skills-search-seo-agents.ddev.site/contact',
                },
                {
                    // What Chrome returned to the test script (not an AI model): the tool and the form state.
                    terminal: {
                        title: 'Chrome 158 · WebMCP testing',
                        source: `${FOOT}raw/webmcp/chrome158-f3.log`,
                        lines: [
                            "browser: 158.0.8127.108",
                            "getTools(): [",
                            " {",
                            "  \"name\": \"prepare_contact_message\",",
                            "  \"description\": \"Fill the contact form on this page with a name, an email address and a message. Does not tick the consent box and does not send: the visitor reviews and sends.\",",
                            GAP,
                            "]",
                            GAP,
                            "form state: {\"name\":\"Alex Example\",\"email\":\"alex@example.org\",\"message\":\"Please send me the price list for Desiderio support.\",\"consentChecked\":false}",
                        ],
                    },
                    cue: 'tools',
                },
            ],
            focus: 'top',
            say: 'For agents: forms become typed WebMCP tools. Chrome runs the tool and fills the form; a person sends it.',
        },
    ],
})]);
