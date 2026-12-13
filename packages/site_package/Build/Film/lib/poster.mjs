import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import { FILM } from './capture.mjs';

const asset = path => readFileSync(join(FILM, '../../Resources/Public/Backend', path)).toString('base64');
const font = asset('Fonts/hanken-grotesk-latin.woff2');
const logo = asset('Images/webconsulting-logo-dark.svg');

// The webconsulting.at OG layout, with extra space below the rule for player controls.
export async function poster(page, id, header, portrait = false) {
    const title = ({
        home: 'TYPO3 the way we always wanted it – Desiderio',
        'usability-slogans': 'Ten usability slogans with Kurt Dirnbauer',
    })[id] ?? header.replace(/ in \d+ seconds$/, '');
    await page.setContent(`<!doctype html><style>
        @font-face{font-family:Hanken;src:url(data:font/woff2;base64,${font});font-weight:100 900}
        *{box-sizing:border-box}
        body{margin:0;height:100vh;background:#0a0a0a;color:white;padding:6.67vw 6.67vw 10vh;
          display:flex;flex-direction:column;align-items:flex-start;justify-content:space-between}
        img{width:${portrait ? 60 : 29.67}vw}
        h1{max-width:100%;margin:0;font:600 ${portrait ? 8 : 4}vw/1.2 Hanken,sans-serif;text-wrap:balance}
        footer{height:${portrait ? 1 : 0.5}vw;width:100%;border-radius:1vw;background:linear-gradient(90deg,#1b7a95,#14616b)}
    </style><img alt="webconsulting" src="data:image/svg+xml;base64,${logo}"><h1></h1><footer></footer>`);
    await page.evaluate(async title => {
        const heading = document.querySelector('h1');
        heading.textContent = title;
        await document.querySelector('img').decode();
        await document.fonts.load('600 64px Hanken');
        if (heading.scrollWidth > heading.clientWidth || heading.clientHeight > innerHeight / 2) throw Error(title);
    }, title);
    return page.screenshot({ type: 'png' });
}
