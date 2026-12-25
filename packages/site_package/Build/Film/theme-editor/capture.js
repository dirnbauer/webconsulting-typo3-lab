// Record part 1 on /themes/ and parts 2 and 3 on /pricing/ (English, 1360 × 765).
// For each recording prepare the page first, then evaluate this file. See ../README.md.
// The only overlay is a visible pointer for the recording. The editor, navigation
// and saved theme are the site's own controls. Start recording before evaluation.
(() => {
    const part = window.editorChapter || 1;
    const find = selector => document.querySelector(selector);
    const toggle = find('[data-d-subnav-toggle][aria-controls="desiderio-subnav-1"]');
    const nav = toggle.closest('li');
    const footer = find('.d-editor-title');
    const panel = find('.d-editor-panel');
    if (part === 1 && (!footer || !nav || !find('#desiderio-subnav-1 [aria-current="page"]') ||
        find('.d-editor-grid [name="shadcnPreset"]').value !== 'b0' ||
        find('.d-editor-scroll select').options.length > 1)) throw Error('Start with a clean Themes tab.');
    document.documentElement.style.cssText += ';scroll-behavior:auto;overflow-anchor:none';
    if (toggle.getAttribute('aria-expanded') === 'true') toggle.click();
    const scroll = find('.d-editor-scroll');
    const card = find('.pricing-four-tier [data-slot="card"]');
    const button = card?.querySelector('[data-slot="button"]');
    function align(element, y) {
        window.scrollTo(0, element.getBoundingClientRect().top + scrollY - y);
    }
    if (part === 1) {
        if (panel.matches(':popover-open')) panel.hidePopover();
        window.scrollTo(0, document.documentElement.scrollHeight);
    } else {
        if (!card || !panel.matches(':popover-open')) throw Error('Open the editor on Pricing first.');
        if (find('[name="shadcnPreset"]').value !== 'ember') throw Error('Load the saved Ember design.');
        scroll.scrollTop = part === 2 ? 0 : scroll.scrollHeight;
        align(part === 2 ? card : find('.pricing-four-tier'), part === 2 ? 110 : 132);
    }
    const arrow = document.createElement('div');
    arrow.popover = 'manual';
    arrow.style.cssText = 'pointer-events:none;position:fixed;inset:0 auto auto 0;margin:0;background:transparent;padding:0;border:0;overflow:visible;width:0;height:0';
    arrow.innerHTML = `<svg width="29" height="34" viewBox="0 0 29 34" style="position:absolute;left:-3px;top:-3px;max-width:none;filter:drop-shadow(0 1px 2px #0005)">
        <path d="M3 3 L5 26 L11 20 L16 31 L21 28 L16 18 L25 18 Z" stroke="white" fill="#141619" stroke-linejoin="round" stroke-width="2"/></svg>`;
    document.body.append(arrow);
    let x = 440, y = 520;
    function put(a, b) {
        x = a;
        y = b;
        arrow.style.transform = 'translate(' + a + 'px,' + b + 'px)';
    }
    put(x, y);
    arrow.showPopover();
    const epoch = Date.now() + 1200;
    const at = ms => new Promise(resolve => setTimeout(resolve, Math.max(0, epoch + ms - Date.now())));
    async function move(ms, element, fraction = 0.65, duration = 650) {
        await at(ms - duration);
        const box = element.getBoundingClientRect();
        if (!box.width || box.y < 0 || box.y > innerHeight) throw Error('Off screen: ' + element.className);
        const dx = box.x + box.width * fraction - x, dy = box.y + box.height * 0.52 - y;
        const x0 = x, y0 = y;
        await new Promise(resolve => {
            function frame() {
                const f = Math.max(0, Math.min(1, (Date.now() - epoch - ms + duration) / duration));
                const progress = f * f * (3 - 2 * f);
                put(x0 + dx * progress, y0 + dy * progress + Math.sin(f * Math.PI) * Math.min(48, Math.abs(dx) / 10));
                if (f < 1) requestAnimationFrame(frame);
                else resolve();
            }
            frame();
        });
    }
    function click() {
        const pulse = document.createElement('div');
        pulse.style.cssText = 'position:absolute;left:-17px;top:-17px;width:34px;height:34px;border:3px solid #1977f5;box-shadow:0 0 0 2px #fffd;border-radius:100%';
        arrow.prepend(pulse);
        pulse.animate([{ transform: 'scale(0.35)' }, { transform: 'scale(1.35)', opacity: 0 }], 470)
            .finished.then(() => pulse.remove());
    }
    function mouse(event) {
        nav.dispatchEvent(new PointerEvent(event, { pointerType: 'mouse', clientX: x, clientY: y }));
    }
    async function change(ms, field, value, travel = 0) {
        const control = find('.d-editor-grid [name="' + field + '"]');
        await at(ms - 1400);
        if (travel) mouse('pointerleave');
        const rect = control.getBoundingClientRect();
        const frame = scroll.getBoundingClientRect();
        if (rect.top < frame.top + 22 || rect.bottom > frame.bottom - 3) {
            scroll.scrollTop += rect.top - frame.top - 110;
        }
        await move(ms - 390, control, 0.94, 750);
        click();
        control.focus({ preventScroll: true, focusVisible: true });
        await at(ms);
        control.value = value;
        if (!control.value) throw Error('Missing option ' + value);
        control.dispatchEvent(new Event('change', { bubbles: true }));
        await at(ms + 380);
        control.blur();
        if (travel) {
            await move(ms + travel + 570, toggle, 0.42, travel);
            mouse('pointerenter');
            await at(ms + travel + 935);
            await move(ms + travel + 1420, find('#desiderio-subnav-1 [aria-current="page"]'), 0.69, 455);
        }
        window.editorTake.changes.push([Date.now() - epoch, field, value,
            travel ? toggle.getAttribute('aria-expanded') : control.value]);
    }
    async function saveTheme(ms, title) {
        const name = find('.d-editor-actions input');
        await move(ms, name, 0.36, 780);
        click();
        name.focus({ preventScroll: true });
        name.value = '';
        for (const [i, letter] of Array.from(title).entries()) {
            await at(ms + 200 + i * 145);
            name.value += letter;
            name.dispatchEvent(new Event('input', { bubbles: true }));
        }
        const save = find('.d-editor-save');
        await move(ms + 2020, save, 0.76, 550);
        await at(ms + 2240);
        click();
        save.click();
        window.editorTake.saved = panel.querySelector('[role="status"]').textContent;
    }
    async function menus() {
        await move(2450, footer, 0.75, 920);
        await at(2740);
        click();
        footer.click();
        arrow.hidePopover();
        arrow.showPopover();
        document.activeElement.blur();
        await at(4210);
        window.scrollTo(0, 98);
        await change(5600, 'shadcnPreset', 'ember', 1100);
        await change(13700, 'menuColor', 'default', 820);
        await change(20500, 'menuAccent', 'subtle', 820);
        await change(27400, 'menuColor', 'inverted-translucent', 820);
        await change(34300, 'menuAccent', 'bold', 820);
        await at(39800);
        mouse('pointerleave');
        await saveTheme(41400, 'Copper');
    }
    async function cards() {
        await change(4700, 'heading', 'serif');
        await change(9900, 'font', 'mono');
        await change(16400, 'font', 'geist');
        await change(21300, 'iconLibrary', 'lucide');
        await change(26100, 'radius', 'none');
        await change(30300, 'radius', 'full');
        await change(35600, 'elevation', 'none');
        await move(37600, button, 0.84, 1050);
        await change(41500, 'elevation', 'sm');
        await change(43400, 'elevation', 'md');
        await change(46000, 'elevation', 'lg');
        await change(50800, 'elevation', 'none');
        await change(54100, 'elevation', 'lg');
        await change(58100, 'controls', 'compact');
        await change(62000, 'controls', 'large');
        for (const [ms, size] of [[66000, 'thin'], [70800, 'thick']]) {
            await change(ms, 'focusRing', size);
            await move(ms + 1380, button, 0.71, 940);
            button.focus({ preventScroll: true, focusVisible: true });
            window.editorTake.changes.push(['outline', getComputedStyle(button).outlineWidth]);
        }
        await change(76200, 'theme', 'dark');
    }
    async function layout() {
        const plans = find('.pricing-four-tier');
        await change(2100, 'theme', 'light');
        await change(6900, 'sectionSeam', 'dots');
        await change(10500, 'sectionSeam', 'line');
        for (const [ms, value] of [[15000, 'compact'], [19500, 'spacious']]) {
            await change(ms, 'density', value);
            align(plans, 132);
        }
        await change(24400, 'container', 'narrow');
        align(plans, 132);
        await change(29100, 'container', 'wide');
        align(plans, 132);
        await change(33400, 'headerStyle', 'solid');
        await change(38400, 'headerStyle', 'sticky');
        await at(41600);
        window.scrollTo(0, document.documentElement.scrollHeight);
        for (const [ms, value] of [[44300, 'centered'], [48700, 'minimal']]) {
            await change(ms, 'footerStyle', value);
            window.scrollTo(0, document.documentElement.scrollHeight);
        }
        await at(52700);
        align(card, 110);
        for (const [ms, value] of [[55100, 'marine'], [60700, 'bloom'], [66400, 'midnight']]) {
            await change(ms, 'shadcnPreset', value);
            align(card, 110);
        }
        await saveTheme(71100, 'Evening');
        await move(76700, find('.d-editor-download'), 0.9);
    }
    async function play() {
        const duration = [0, 50000, 80000, 82000][part];
        await [null, menus, cards, layout][part]();
        await at(duration - 1900);
        arrow.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 460, fill: 'forwards' });
        await at(duration);
        window.editorTake.finished = true;
    }
    window.editorTake = { epoch, part, changes: [] };
    play().catch(error => { window.editorTake.error = error.message; });
    return epoch;
})()
