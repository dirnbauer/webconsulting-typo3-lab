/** Film the two dashboard elements with the style guide's own preset tokens. */
import assert from 'node:assert/strict';
import { join } from 'node:path';
import { open, shoot, shotsDir } from '../_tools/hub-capture.mjs';

export async function captureHomeCharts(context) {
    const page = await context.newPage();
    try {
        await page.setViewportSize({ width: 1240, height: 605 });
        await page.emulateMedia({ reducedMotion: 'reduce' });
        await open(page, '/content-types/data-dashboards/', { scroll: false });
        const area = page.locator('figure.chart-area').filter({ hasText: '244 elements across ten groups' });
        const heatmap = page.locator('figure.chart-heatmap').filter({ hasText: 'One component library behind every group' });
        await area.locator('polyline').waitFor({ state: 'attached' });
        await heatmap.locator('.chart-heatmap__grid').waitFor({ state: 'attached' });
        const charts = await Promise.all([area, heatmap].map(chart => chart.evaluate(el => el.outerHTML)));
        const styles = await page.locator('link[href*="/chart-area/"],link[href*="/chart-heatmap/"]').evaluateAll(links => links.map(l => l.href));
        assert.equal(styles.length, 2);
        await open(page, '/desiderio/styleguide/', { scroll: false });
        for (const url of styles) await page.addStyleTag({ url });
        // Compose a film frame outside the lab article's fixed petrol palette.
        // The guide updates the preview variables on every change of preset or mode.
        await page.evaluate(markup => {
            const guide = document.querySelector('.dg');
            const preview = guide.querySelector('.dg-preview');
            const bar = guide.querySelector('.dg-bar');
            bar.append(guide.querySelector('.dg-type'), guide.querySelector('.dg-demo'));
            preview.prepend(bar);
            preview.insertAdjacentHTML('beforeend', markup.join(''));
            document.body.replaceChildren(guide);
        }, charts);
        await page.addStyleTag({ content: `
            .dg { margin:0; max-width:none; padding:0 }
            .dg-preview { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:22px;
                grid-template-rows:66px 1fr; margin:0; border:none; border-radius:0; height:605px; padding:24px 28px 30px }
            .dg > h2, .dg-preview > :is(.dg-grid,h3,.dg-colours), .dg-files, .dg-docs, .dg pre { display:none }
            .dg-bar { grid-column:1/-1; gap:20px; font-size:17px }
            .dg-bar .dg-type { font-size:36px; min-height:0; margin-inline:auto }
            .dg-bar .dg-demo span, .dg-bar select, .dg-bar .dg-switch button { font-size:17px }
            .dg-bar .dg-demo span { min-height:44px; padding-inline:20px }
            .chart-area__card, .chart-heatmap__card { height:100% }
            .chart-area__header, .chart-heatmap__header { padding:22px 22px 0; min-height:122px }
            .chart-area__title, .chart-heatmap__title { font-size:22px !important; line-height:1.3 !important; margin:0 }
            .chart-area__description, .chart-heatmap__description { font-size:16px }
            .chart-area__content { padding:0 20px }
            .chart-area__canvas { width:100% }
            .chart-area .chart__axis-label, .chart-area .chart__tick-label { font-size:15px }
            /* Ten group names do not fit side by side at this size. Every second one names the axis. */
            .chart-area .chart__tick-label:nth-child(odd of .chart__tick-label) { visibility:hidden }
            /* Peak and latest coincide for this series. Keep the three distinct figures. */
            .chart-area__stat:nth-child(3) { display:none }
            .chart-area__stats { grid-template-columns:1fr 1fr 1.2fr }
            .chart-heatmap__grid { font-size:15px; gap:6px }
            .chart-heatmap__cell { min-height:44px }
            .chart-heatmap__plot { padding:12px 20px }
        ` });
        const fills = new Set();
        let geometry;
        for (const [preset, mode] of [['aurora', 'light'], ['ember', 'light'], ['lagoon', 'dark']]) {
            await page.locator('.dg-bar select').selectOption(preset);
            await page.locator(`.dg-switch [data-mode="${mode}"]`).click();
            await page.mouse.move(0, 0);
            const state = await page.evaluate(async () => {
                await document.fonts.ready;
                const line = document.querySelector('.chart-area polyline');
                const cells = document.querySelectorAll('.chart-heatmap__cell');
                const boxes = document.querySelectorAll('.dg-bar, .chart-area__card, .chart-area__figure, .chart-heatmap__card, .chart-heatmap__plot');
                return {
                    colour: getComputedStyle(line).stroke, cells: cells.length,
                    points: line.getAttribute('points'),
                    values: [...cells].map(cell => cell.textContent),
                    left: document.querySelector('.chart__axis-label').getBoundingClientRect().left
                        - document.querySelector('.chart-area__figure').getBoundingClientRect().left,
                    clipped: [...boxes].filter(e => e.scrollHeight > e.clientHeight + 1 || e.scrollWidth > e.clientWidth + 1).map(e => e.className),
                };
            });
            assert.equal(state.cells, 15);
            assert.deepEqual(state.clipped, [], preset + ': ' + state.clipped);
            assert.ok(state.left >= 0, 'Clipped y-axis for ' + preset);
            geometry ??= { points: state.points, values: state.values };
            assert.deepEqual({ points: state.points, values: state.values }, geometry);
            fills.add(state.colour);
            await shoot(page, join(shotsDir('editorial'), 'home-' + preset + '.png'));
        }
        assert.equal(fills.size, 3, 'Expected three distinct chart colours');
    } finally {
        await page.close();
    }
}
