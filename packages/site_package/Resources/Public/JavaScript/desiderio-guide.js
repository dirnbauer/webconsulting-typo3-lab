// Read the same generated stylesheet as Desiderio's own preset gallery.
// No theme is applied to the page itself and neither download needs a server.
(() => {
    const main = document.querySelector('main');
    if (!main || main.querySelector('.dg')) return;
    const language = document.documentElement.lang.split('-')[0];
    const labels = {
        en: ['Theme', 'Light', 'Dark', 'Download', 'Typography', 'Components', 'Save changes', 'Cancel', 'Colours', 'Copy', 'Copied', 'Select text', 'Theme data unavailable.', 'Preview', 'Both modes included'],
        de: ['Theme', 'Hell', 'Dunkel', 'Download', 'Typografie', 'Komponenten', 'Speichern', 'Abbrechen', 'Farben', 'Kopieren', 'Kopiert', 'Text auswählen', 'Theme-Daten nicht verfügbar.', 'Vorschau', 'Enthält beide Modi'],
        hu: ['Téma', 'Világos', 'Sötét', 'Letöltés', 'Tipográfia', 'Komponensek', 'Mentés', 'Mégse', 'Színek', 'Másolás', 'Másolva', 'Szöveg kijelölése', 'A téma nem érhető el.', 'Előnézet', 'Mindkét módot tartalmazza'],
        zh: ['主题', '浅色', '深色', '下载', '字体', '组件', '保存更改', '取消', '配色', '复制', '已复制', '选择文本', '无法加载主题。', '预览', '含浅色和深色模式'],
    };
    const [theme, light, dark, download, type, components, save, cancel, colours, copy, copied, select, error, preview, both] = labels[language] || labels.en;
    const names = {b0: 'Default neutral', b27GcrRo: 'Rhea modern neutral', b6G5977cw: 'Lyra mono olive', b4hb38Fyj: 'Olive product system', b3IWPgRwnI: 'Mist dashboard'};
    const presets = new Map();
    for (const sheet of document.styleSheets) {
        if (!sheet.href || new URL(sheet.href).origin !== location.origin) continue;
        for (const rule of sheet.cssRules || []) {
            const match = rule.selectorText?.match(/^(\.dark )?\[data-shadcn-preset-sample="([\w-]+)"\]$/);
            if (!match) continue;
            const key = match[2];
            if (!presets.has(key)) presets.set(key, {name: names[key] || key[0].toUpperCase() + key.slice(1)});
            const values = Array.from(rule.style, prop => [prop, rule.style.getPropertyValue(prop).trim()]);
            presets.get(key)[match[1] ? 'dark' : 'light'] = Object.fromEntries(values);
        }
    }
    const root = document.createElement('section');
    root.className = 'dg desiderio-container mx-auto w-full px-4 sm:px-6 lg:px-8 max-w-7xl';
    root.setAttribute('aria-label', preview);
    const hero = main.querySelector('.hero, .header-page__inner');
    if (hero) hero.after(root);
    else main.prepend(root);
    if (!presets.size) {
        root.textContent = error;
        return;
    }
    root.innerHTML = `
        <h2>${preview}</h2>
        <div class="dg-bar">
            <label>${theme}<select></select></label>
            <div class="dg-switch" role="group" aria-label="${preview}">
                <button data-mode="light">☼ &nbsp;${light}</button><button data-mode="dark">☾ &nbsp;${dark}</button>
            </div>
            <div class="dg-files">
                <a download="design.md">↓ design.md</a><a download="tokens.md">↓ tokens.md</a>
            </div>
        </div>
        <div class="dg-preview">
            <div class="dg-grid">
                <div><h3>${type}</h3><div class="dg-type">Aa Bb 123</div><code class="dg-font"></code></div>
                <div><h3>${components}</h3><div class="dg-demo"><span>${save}</span><span>${cancel}</span></div><code class="dg-radius"></code></div>
            </div>
            <h3>${colours}</h3><div class="dg-colours"></div>
        </div>
        <div class="dg-docs">
            <div class="dg-switch" role="group" aria-label="Markdown">
                <button data-file="design">design.md</button><button data-file="tokens">tokens.md</button>
            </div>
            <small>${both}</small><button class="dg-copy">${copy}</button>
        </div>
        <pre tabindex="0"><code></code></pre>`;
    const get = selector => root.querySelector(selector);
    const menu = get('select');
    for (const [key, preset] of presets) menu.add(new Option(preset.name, key));
    menu.value = [document.body.dataset.shadcnPreset, 'lagoon', menu.value].find(k => presets.has(k));
    let mode = document.documentElement.classList.contains('dark') ? 'dark' : 'light';
    let file = 'design';
    const palette = ['background','foreground','primary','secondary','muted','accent','destructive','border','ring','chart-1','chart-2','chart-3','chart-4','chart-5'];
    const css = values => Object.entries(values).map(([name,value]) => '  ' + name + ': ' + value + ';').join('\n');
    const font = value => value.split(',')[0].replaceAll('"','');
    function documents({name, light: base, dark: overrides}) {
        const heading = '# TYPO3 Desiderio · ' + name + '\n\nPreset: `' + menu.value + '`\n\n';
        const table = palette.map(key => '| `--' + key + '` | `' + base['--'+key] + '` | `' + (overrides['--'+key] || base['--'+key]) + '` |').join('\n');
        return {
            design: heading + [
                '## Typography', '',
                '- Body: `' + base['--d-font-sans'] + '`',
                '- Headings: `' + base['--d-font-heading'] + '`',
                '- Code: `' + base['--d-font-mono'] + '`', '',
                '## Components', '',
                '- Pair `--background` with `--foreground`. Use `--card` and `--card-foreground` for raised panels.',
                '- Use `--primary` with `--primary-foreground` for the main action. Reserve `--destructive` for destructive actions.',
                '- Controls: height `'+base['--d-control-h']+'`, horizontal padding `'+base['--d-control-px']+'`, text `'+base['--d-control-text']+'`.',
                '- Base corner radius: `'+base['--radius']+'`. Use `--d-radius-sm` through `--d-radius-xl` for scaled corners.',
                '- Keep a visible keyboard focus ring using `--ring` and `--d-ring-width`.', '',
                '## Colour roles', '', '| Token | Light | Dark |', '| --- | --- | --- |', table, '',
                'See tokens.md for all CSS custom properties, including shadows, status colours and sidebar tokens.', '',
            ].join('\n'),
            tokens: heading + 'Light defaults and dark overrides from Desiderio preset-samples.css. Dark mode inherits unchanged values.\n\n```css\n:root {\n'+css(base)+'\n}\n\n.dark {\n'+css(overrides)+'\n}\n```\n',
        };
    }
    function render() {
        const preset = presets.get(menu.value);
        const box = get('.dg-preview');
        box.removeAttribute('style');
        const values = {...preset.light, ...(mode === 'dark' ? preset.dark : {})};
        for (const [key, value] of Object.entries(values)) box.style.setProperty(key, value);
        get('.dg-font').textContent = font(values['--d-font-sans']);
        get('.dg-radius').textContent = '--radius: ' + values['--radius'];
        get('.dg-colours').replaceChildren(...palette.map(key => {
            const item = document.createElement('div');
            const swatch = document.createElement('div');
            swatch.style.background = 'var(--'+key+')';
            const token = document.createElement('code');
            token.textContent = key;
            item.append(swatch, token);
            item.title = values['--'+key];
            return item;
        }));
        const docs = documents(preset);
        for (const link of root.querySelectorAll('a[download]')) {
            if (link.href) URL.revokeObjectURL(link.href);
            link.href = URL.createObjectURL(new Blob([docs[link.download.split('.')[0]]], {type:'text/markdown;charset=utf-8'}));
            link.setAttribute('aria-label', download + ' ' + preset.name + ' ' + link.download);
        }
        for (const button of root.querySelectorAll('[data-mode],[data-file]')) {
            button.setAttribute('aria-pressed', String(button.dataset.mode === mode || button.dataset.file === file));
        }
        get('pre code').textContent = docs[file];
        get('pre').scrollTop = 0;
        get('.dg-copy').textContent = copy;
    }
    menu.addEventListener('change', render);
    root.addEventListener('click', async event => {
        const button = event.target.closest('button');
        if (!button) return;
        if (button.matches('.dg-copy')) {
            try {
                await navigator.clipboard.writeText(get('pre code').textContent);
                button.textContent = copied;
            } catch {
                window.getSelection().selectAllChildren(get('pre code'));
                button.textContent = select;
            }
            return;
        }
        mode = button.dataset.mode || mode;
        file = button.dataset.file || file;
        render();
    });
    render();
})();
