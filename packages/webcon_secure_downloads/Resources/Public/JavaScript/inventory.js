const panel = document.querySelector('[data-inventory]');
const form = panel?.querySelector('form');
if (form) {
    const body = panel.querySelector('tbody');
    const rows = [...body.rows];
    const pageSize = 25;
    const count = panel.querySelector('[data-count]');
    const collator = new Intl.Collator(document.documentElement.lang || undefined, { numeric: true, sensitivity: 'base' });
    const back = panel.querySelector('[data-back]');
    const next = panel.querySelector('[data-next]');
    let page = 1;

    function update() {
        const { search, folder, type } = form.elements;
        const term = search.value.trim().toLowerCase();
        const matches = rows.filter(({ dataset: file }) =>
            (!folder.value || folder.value === file.folder)
            && (!type.value || type.value === file.type)
            && (file.name.toLowerCase().includes(term) || file.folder.toLowerCase().includes(term))
        );
        const pages = Math.ceil(matches.length / pageSize);
        body.replaceChildren(...matches.slice((page - 1) * pageSize, page * pageSize));
        panel.querySelector('[data-empty]').hidden = matches.length > 0;
        count.textContent = count.dataset.count.replace('__shown__', String(matches.length));
        panel.querySelector('[data-pager]').hidden = pages <= 1;
        panel.querySelector('[data-page]').textContent = page + ' / ' + pages;
        form.querySelector('[type=reset]').disabled = !search.value && !folder.value && !type.value;
        back.closest('li').classList.toggle('disabled', page === 1);
        next.closest('li').classList.toggle('disabled', page >= pages);
        back.disabled = page === 1;
        next.disabled = page >= pages;
    }

    function firstPage() {
        page = 1;
        update();
    }

    form.addEventListener('submit', event => event.preventDefault());
    form.addEventListener('input', firstPage);
    form.addEventListener('reset', () => requestAnimationFrame(firstPage));
    back.addEventListener('click', () => { page--; update(); });
    next.addEventListener('click', () => { page++; update(); });
    for (const button of panel.querySelectorAll('[data-sort]')) {
        button.addEventListener('click', () => {
            const key = button.dataset.sort;
            const header = button.closest('th');
            const desc = header.ariaSort === 'ascending';
            panel.querySelectorAll('th[aria-sort]').forEach(th => {
                const active = th === header;
                th.ariaSort = active ? (desc ? 'descending' : 'ascending') : 'none';
                th.querySelector('[data-ascending]').hidden = !active || desc;
                th.querySelector('[data-descending]').hidden = !active || !desc;
            });
            rows.sort((a, b) => {
                const order = ['size', 'modified', 'downloads'].includes(key)
                    ? Number(a.dataset[key]) - Number(b.dataset[key])
                    : collator.compare(a.dataset[key], b.dataset[key]);
                return desc ? -order : order;
            });
            firstPage();
        });
    }
    update();
}
