import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import { FILM } from './capture.mjs';

const asset = path => readFileSync(join(FILM, '../../Resources/Public/Backend', path)).toString('base64');
const font = asset('Fonts/hanken-grotesk-latin.woff2');
const logo = asset('Images/webconsulting-logo-dark.svg');
const fixture = path => 'data:image/webp;base64,' + readFileSync(join(FILM, '../../../../vendor/webconsulting', path)).toString('base64');

// Leave a clear band below the wordmark and title for the native transport controls.
export async function poster(page, id, header, portrait = false, frame = '') {
    const title = ({
        home: 'Desiderio in 100 seconds',
        'usability-slogans': 'Ten usability slogans with Kurt Dirnbauer',
    })[id] ?? header.replace(/ in \d+ seconds$/, '');
    // Use the current diagrams, even when the recorded film still contains an older palette.
    const diagram = { 'developer-tools': 'openidea-t3-idea', hardware: 'hardware-four-machines' }[id];
    if (diagram) {
        frame = 'data:image/svg+xml;base64,' + readFileSync(join(FILM, '../../Resources/Public/Images/DeveloperTools', diagram + '.svg')).toString('base64');
    }
    if (id === 'home') frame = fixture('desiderio/Resources/Public/Styleguide/Backend/feature-records-list-catalog-9c116153.webp');
    if (id === 'templates') frame = fixture('webcon-templates/Resources/Private/Fixtures/Overview/templates-contact-sheet-b7e184bb.webp');
    await page.setContent(`<!doctype html><style>
        @font-face{font-family:Hanken;src:url(data:font/woff2;base64,${font});font-weight:100 900}
        *{box-sizing:border-box}
        body{margin:0;height:100vh;overflow:hidden;color:white;font-family:Hanken,sans-serif;
            background:radial-gradient(ellipse at 87% 35%,#185961,transparent 65%),#080f12}
        .brand{position:absolute;left:6vw;top:11vh;width:24vw}
        h1{position:absolute;top:43%;transform:translateY(-50%);left:6vw;width:${frame ? 36 : 82}vw;
            margin:0;font:650 4.65vw/1.05 Hanken,sans-serif;letter-spacing:-.036em;text-wrap:balance;overflow-wrap:anywhere}
        .rail{position:absolute;left:6vw;bottom:15%;height:.38vw;width:33vw;background:#226674;border-radius:1vw}
        .rail:before{content:"";display:block;width:24%;height:100%;background:#79d3d5;border-radius:inherit}
        .shot{position:absolute;left:46vw;top:14vh;height:72vh;width:72vw;object-fit:cover;object-position:left center;
            border-radius:1.5vw;box-shadow:0 2vw 5vw #0007,0 0 0 .4vw #ffffff2e}
        .shot[src^="data:image/svg+xml"]{color-scheme:dark;background:#111618}
        @media(orientation:portrait){
            .brand{width:53vw;top:8vh}h1{font-size:7.8vw;top:26%;width:86vw}
            .shot{height:44vh;width:88vw;left:6vw;top:40vh;object-position:center}
            .rail{width:88vw;bottom:10%}
        }
    </style><img class="brand" alt="webconsulting" src="data:image/svg+xml;base64,${logo}"><h1></h1>
    ${frame ? '<img class="shot" alt="" src="' + frame + '">' : ''}<div class="rail"></div>`);
    await page.evaluate(async ({title, portrait}) => {
        const heading = document.querySelector('h1');
        heading.textContent = title;
        await Promise.all([...document.images].map(img => img.decode()));
        await document.fonts.load('650 64px Hanken');
        const max = innerHeight * (portrait ? .22 : .39);
        while (heading.clientHeight > max || heading.scrollWidth > heading.clientWidth || heading.innerText.split(/\s/).some(word => {
            const ctx = document.createElement('canvas').getContext('2d');
            ctx.font = '650 ' + getComputedStyle(heading).fontSize + ' Hanken';
            return ctx.measureText(word).width > heading.clientWidth;
        })) {
            const size = parseFloat(getComputedStyle(heading).fontSize);
            if (size < innerWidth * .024) throw Error(title);
            heading.style.fontSize = size - 1 + 'px';
        }
    }, {title, portrait});
    return page.screenshot({ type: 'png' });
}
