// Run on the English /themes/ page in a fresh 1200 × 675 desktop tab.
// The only overlay is a visible pointer for the recording. The editor, navigation
// and saved theme are the site's own controls. Start recording before evaluation.
(() => {
    const find = selector => document.querySelector(selector);
    const toggle = find('[data-d-subnav-toggle][aria-controls="desiderio-subnav-1"]');
    const nav = toggle.closest('li');
    const footer = find('.d-editor-title');
    const panel = find('.d-editor-panel');
    if (!footer || !nav || !find('#desiderio-subnav-1 [aria-current="page"]') ||
        find('.d-editor-grid [name="shadcnPreset"]').value !== 'b0' ||
        find('.d-editor-scroll select').options.length > 1) throw Error('Start with a clean Themes tab.');
    document.documentElement.style.cssText += ';scroll-behavior:auto;overflow-anchor:none';
    if (toggle.getAttribute('aria-expanded') === 'true') toggle.click();
    if (panel.matches(':popover-open')) panel.hidePopover();
    window.scrollTo(0, document.documentElement.scrollHeight);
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
    async function change(ms, field, value, travel = 820) {
        const control = find('.d-editor-grid [name="' + field + '"]');
        await at(ms - 1180);
        mouse('pointerleave');
        await move(ms - 390, control, 0.94, 750);
        click();
        control.focus({ preventScroll: true, focusVisible: true });
        await at(ms);
        control.value = value;
        if (!control.value) throw Error('Missing option ' + value);
        control.dispatchEvent(new Event('change', { bubbles: true }));
        await at(ms + 520);
        control.blur();
        await move(ms + travel + 570, toggle, 0.42, travel);
        mouse('pointerenter');
        await at(ms + travel + 935);
        await move(ms + travel + 1420, find('#desiderio-subnav-1 [aria-current="page"]'), 0.69, 455);
        window.editorTake.changes.push([Date.now() - epoch, value, document.body.dataset.menuColor,
            document.body.dataset.menuAccent, toggle.getAttribute('aria-expanded')]);
    }
    async function play() {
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
        await change(13700, 'menuColor', 'default');
        await change(20500, 'menuAccent', 'subtle');
        await change(27400, 'menuColor', 'inverted-translucent');
        await change(34300, 'menuAccent', 'bold');
        await change(42300, 'shadcnPreset', 'marine');
        await change(47400, 'shadcnPreset', 'bloom');
        await change(53000, 'shadcnPreset', 'midnight');
        await at(57500);
        mouse('pointerleave');
        const name = find('.d-editor-actions input');
        await move(58300, name, 0.36, 780);
        click();
        name.focus({ preventScroll: true });
        for (const [i, letter] of Array.from('Evening').entries()) {
            await at(58500 + i * 145);
            name.value += letter;
            name.dispatchEvent(new Event('input', { bubbles: true }));
        }
        const save = find('.d-editor-save');
        await move(60100, save, 0.76, 550);
        await at(60300);
        click();
        save.click();
        await move(64200, find('.d-editor-download'), 0.86);
        await move(68100, toggle, 0.5, 930);
        mouse('pointerenter');
        await move(69200, find('#desiderio-subnav-1 [aria-current="page"]'), 0.7, 620);
        await at(70200);
        arrow.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 460, fill: 'forwards' });
        await at(73500);
        window.editorTake.finished = true;
    }
    window.editorTake = { epoch, changes: [] };
    play().catch(error => { window.editorTake.error = error.message; });
    return epoch;
})()
