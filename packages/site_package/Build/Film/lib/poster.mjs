import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import { FILM, LAB } from './capture.mjs';
import { extensionCredits, topics } from './poster-topics.mjs';

const backend = join(FILM, '../../Resources/Public/Backend');
const icons = join(LAB, 'vendor/webconsulting/desiderio/Resources/Public/IconFonts/lucide');
const data = (dir, path) => readFileSync(join(dir, path)).toString('base64');
const font = data(backend, 'Fonts/hanken-grotesk-latin.woff2');
const logo = data(backend, 'Images/webconsulting-logo-dark.svg');
const lucide = data(icons, 'lucide.woff2');
const glyphs = new Map(Array.from(readFileSync(join(icons, 'lucide.css'), 'utf8')
    .matchAll(/\.icon-([\w-]+)::before\s*\{\s*content:\s*"\\([a-f0-9]+)"/g), ([, name, hex]) => [name, String.fromCodePoint(parseInt(hex, 16))]));

// The ribbon is vector artwork, drawn at the final poster resolution.
function ribbon() {
    return Array.from({ length: 46 }, (_, i) => {
        const t = i / 45;
        return '<path d="M -80 ' + (840 + 320*t) + ' C 590 ' + (1200 - 480*t) + ', 850 ' + (430 + 700*t) + ', 1250 ' + (590 - 200*t) +
            ' S 1630 ' + (60 + 320*t) + ', 1850 ' + (110 - 350*t) + '"/>';
    }).join('');
}

export async function poster(page, id, header, portrait = false, duration = 0) {
    const [topic, icon, display] = topics[id] ?? [];
    if (!glyphs.has(icon)) throw Error('Missing cover art for ' + id + ' (' + icon + ')');
    const title = display ?? header.replace(/ in \d+ seconds$/, '');
    if (!Number.isFinite(duration) || duration <= 0) throw Error('Missing duration for ' + id);
    const tint = id.startsWith('skills-') ? 14 : id.startsWith('content-types-') ? -11 : id.startsWith('tour-') ? 8 : 0;
    const seconds = Math.round(duration);
    const time = Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
    await page.setContent(`<!doctype html><meta charset="utf-8"><style>
    @font-face{font-family:Hanken;src:url(data:font/woff2;base64,${font});font-weight:100 900}
    @font-face{font-family:Lucide;src:url(data:font/woff2;base64,${lucide})}
    *{box-sizing:border-box}
    body{margin:0;height:100vh;overflow:hidden;color:white;font-family:Hanken,sans-serif;
        background:radial-gradient(ellipse 42% 72% at 82% 28%,#167f91,transparent 90%),
        radial-gradient(ellipse 47% 60% at 66% 94%,#064858,transparent 88%),linear-gradient(120deg,#061721 14%,#092631 58%,#06202b)}
    .ribbon{position:absolute;width:100%;height:100%;inset:0}
    .brand{position:absolute;left:6.25vw;top:10.4vh;width:22vw}
    .copy{position:absolute;top:50%;transform:translateY(-46%);left:6.05vw;width:36vw}
    .topic{font-size:2.05vw;line-height:1.2;font-weight:650;letter-spacing:.085em;text-transform:uppercase;
        color:#86e1e4;padding-left:.2vw;margin-bottom:1.35vw}
    h1{margin:0;font:700 7.6vw/.99 Hanken,sans-serif;letter-spacing:-.048em;text-wrap:balance;white-space:pre-line}
    .credits{margin:1.55vw 0 0 .2vw;font-size:2.38vw;line-height:1.22;font-weight:550;color:#cce9f0;
        white-space:pre-line;text-wrap:balance}
    .credits:empty{display:none}
    @media(orientation:landscape){.credits:has(div + div){font-size:2.1vw;line-height:1.28}}
    .credits div + div{margin-top:.28vw}
    .length{position:absolute;left:6.25vw;bottom:10vh;display:flex;align-items:center;gap:1vw;
        font-size:2.25vw;line-height:1;color:#cce9f0;font-weight:550;font-variant-numeric:tabular-nums}
    /* Walkthroughs expose the browser's native controls even before playback. */
    .native{left:auto;right:6.25vw;top:11vh;bottom:auto}
    .bars{display:flex;align-items:center;gap:.23vw;height:2vw}
    .bars i{width:.23vw;border-radius:1vw;background:#68ced9}
    .art{position:absolute;left:76%;top:47%;width:26vw;height:26vw;transform:translate(-50%,-50%);isolation:isolate;filter:hue-rotate(${tint}deg)}
    .tile{position:absolute;inset:0;border-radius:23%;border:.16vw solid #a6fbff99;
        transform:perspective(68vw) rotateX(17deg) rotateY(-27deg) rotateZ(9deg);
        background:linear-gradient(135deg,#62e5ee66,#09779230 40%,#041f32aa);
        box-shadow:inset 0 .22vw .38vw #e4ffff88,inset 0 0 1.4vw #4cdbf988,0 .6vw 0 -.16vw #064763,0 .68vw 0 -.15vw #64ecfa99,0 1.6vw 3vw #00172366}
    .back{translate:-3.3vw 5vw;opacity:.68}
    .middle{translate:-1.6vw 2.6vw;background:linear-gradient(116deg,#27a3c9,#0d72858c 50%,#07556b)}
    .front{display:grid;place-items:center;
        background:linear-gradient(143deg,#f6ffff99,transparent 26%,#03657d33 68%,#affffc44),
        radial-gradient(ellipse at 86% 16%,#65ebe7,transparent 75%),linear-gradient(135deg,#19a8bf,#06576f 85%);
        box-shadow:inset 0 .16vw .35vw #fff,inset .24vw 0 .22vw #dfffff77,inset 0 0 1.1vw #baffffbb,
        0 .36vw .04vw #128ba1,0 .6vw 0 #054461,0 .71vw 0 #8eebff99,0 1.7vw 2vw #001d3a66}
    .front:before{content:"";position:absolute;inset:0;border-radius:inherit;
        background:linear-gradient(128deg,transparent 16%,#fff2 35%,transparent 55%)}
    .symbol{font:normal 14.5vw/1 Lucide;color:#f5ffff;text-shadow:0 .14vw #a8e8f4,0 .27vw #b5dee5,0 .5vw .5vw #00374866}
    @media(orientation:portrait){
        .brand{width:46vw;left:8vw;top:7vh}
        .copy{width:84vw;top:27%;left:8vw}
        .topic{font-size:4vw;margin-bottom:2vw}
        h1{font-size:11.2vw}
        .credits{font-size:4.7vw;margin-top:3vw}
        .art{left:52%;top:70%;scale:1.72;transform-origin:top left}
        .length{bottom:6vh;left:8vw;font-size:4.7vw;gap:4vw}
        .bars{scale:2;transform-origin:left}
    }
    </style>
    <svg class="ribbon" viewBox="0 0 1600 900" preserveAspectRatio="none">
      <defs><linearGradient id="tide"><stop stop-color="#81eeff" stop-opacity="0"/>
        <stop offset=".44" stop-color="#66d4e4" stop-opacity=".24"/>
        <stop offset="1" stop-color="#87f6ee" stop-opacity=".56"/></linearGradient></defs>
      <g fill="none" stroke="url(#tide)" stroke-width="1.25">${ribbon()}</g>
    </svg>
    <img class="brand" alt="webconsulting" src="data:image/svg+xml;base64,${logo}">
    <div class="copy"><div class="topic"></div><h1></h1><div class="credits"></div></div>
    <div class="length${id.startsWith('tour-') ? ' native' : ''}"><span class="bars">${[32,68,100,49,82,41,20].map(h => '<i style="height:' + h + '%"></i>').join('')}</span>${time}</div>
    <div class="art"><div class="tile back"></div><div class="tile middle"></div>
      <div class="tile front"><span class="symbol">${glyphs.get(icon)}</span></div></div>`);
    await page.evaluate(async ({title, topic, portrait, credits}) => {
        const get = selector => document.querySelector(selector);
        const heading = get('h1');
        heading.textContent = title;
        get('.topic').textContent = topic;
        for (const credit of credits) {
            const line = document.createElement('div');
            line.textContent = credit;
            get('.credits').append(line);
        }
        await Promise.all([...document.images].map(img => img.decode()));
        await document.fonts.ready;
        const copy = get('.copy');
        const max = innerHeight * (portrait ? .28 : .48);
        while (copy.clientHeight > max || heading.scrollWidth > heading.clientWidth) {
            const size = parseFloat(getComputedStyle(heading).fontSize);
            if (size < innerWidth * .033) throw Error(title);
            heading.style.fontSize = size - 1 + 'px';
        }
        // Native controls vary by browser. Keep the centre clear even in small cards.
        const area = selector => get(selector).getBoundingClientRect();
        const text = area('.copy');
        const art = area('.back');
        if (copy.scrollWidth > copy.clientWidth || text.top < area('.brand').bottom ||
            (portrait ? text.bottom > innerHeight * .42 || area('.front').top < innerHeight * .56
                : text.right > innerWidth * .43 || art.left < innerWidth * .57 || (!get('.native') && text.bottom > area('.length').top)) ||
            art.bottom > innerHeight || area('.front').right > innerWidth) {
            throw Error('Unsafe poster layout: ' + title);
        }
    }, {title, topic, portrait, credits: extensionCredits[id] ?? []});
    return page.screenshot({ type: 'png' });
}
