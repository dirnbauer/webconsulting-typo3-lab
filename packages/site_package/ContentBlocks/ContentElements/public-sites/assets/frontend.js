for (const directory of document.querySelectorAll('[data-public-sites]')) {
    const form = directory.querySelector('form');
    const filters = ['q', 'region', 'category'];
    const status = directory.querySelector('[data-status]');
    const results = directory.querySelector('[data-results]');
    const pagination = directory.querySelector('[data-pagination]');
    const pageLabel = directory.querySelector('[data-page]');
    const previous = directory.querySelector('[data-previous]');
    const next = directory.querySelector('[data-next]');
    const initialResults = [...results.children];
    const initialStatus = status.textContent;
    const number = new Intl.NumberFormat(directory.dataset.language);
    const fragmentPrefix = '#public-sites?';
    let page = 1;
    let timer;
    let request;

    function resultCard(item) {
        const card = document.createElement('li');
        card.className = 'd-solr-result-card';
        card.dataset.slot = 'card';
        const heading = document.createElement('h3');
        heading.className = 'd-solr-result-card__title';
        const target = new URL(item.detailUrl, location.href);
        if (target.origin === location.origin && ['http:', 'https:'].includes(target.protocol)) {
            const link = document.createElement('a');
            link.href = target.href;
            link.textContent = item.title;
            heading.append(link);
        } else {
            heading.textContent = item.title;
        }
        const metadata = document.createElement('p');
        metadata.className = 'public-sites__meta';
        metadata.textContent = [item.domain, item.region, item.category].filter(Boolean).join(' · ');
        card.append(heading, metadata);
        if (item.summary) {
            const summary = document.createElement('p');
            summary.textContent = item.summary;
            card.append(summary);
        }
        return card;
    }

    function showPagination(current, total) {
        page = current;
        pageLabel.textContent = directory.dataset.pageLabel
            .replace('{page}', number.format(current))
            .replace('{pages}', number.format(total));
        pagination.hidden = total < 2;
        previous.disabled = current <= 1;
        next.disabled = current >= total;
    }

    async function load(pageChanged = false) {
        clearTimeout(timer);
        request?.abort();
        const hasState = location.hash.startsWith(fragmentPrefix);
        const fragment = new URLSearchParams(hasState ? location.hash.slice(fragmentPrefix.length) : '');
        for (const name of filters) {
            const field = form.elements.namedItem(name);
            field.value = fragment.get(name) ?? '';
            if (field.value === '') fragment.delete(name);
        }
        if (!hasState) {
            results.replaceChildren(...initialResults);
            status.textContent = initialStatus;
            results.removeAttribute('aria-busy');
            showPagination(Number(directory.dataset.initialPage), Number(directory.dataset.initialPages));
            return;
        }

        const controller = new AbortController();
        request = controller;
        const params = new URLSearchParams({ publicSites: '1', lang: directory.dataset.language });
        for (const name of filters) params.set(name, fragment.get(name) ?? '');
        const requestedPage = Number(fragment.get('page'));
        params.set('page', Number.isSafeInteger(requestedPage) && requestedPage > 0 ? requestedPage : 1);
        results.setAttribute('aria-busy', 'true');
        status.textContent = directory.dataset.loading;
        previous.disabled = true;
        next.disabled = true;
        try {
            const response = await fetch('/?' + params, { signal: controller.signal });
            if (!response.ok) throw new Error('Public sites request failed');
            const data = await response.json();
            if (controller.signal.aborted) return;
            results.replaceChildren(...data.items.map(resultCard));
            status.textContent = directory.dataset.count.replace('{total}', number.format(data.total));
            showPagination(data.page, data.pages);
            if (pageChanged) {
                status.focus({ preventScroll: true });
                status.scrollIntoView({ block: 'start' });
            }
        } catch {
            if (controller.signal.aborted) return;
            results.replaceChildren();
            pagination.hidden = true;
            status.textContent = directory.dataset.error;
        } finally {
            if (!controller.signal.aborted) results.removeAttribute('aria-busy');
        }
    }

    function search(targetPage = 1) {
        clearTimeout(timer);
        const params = new URLSearchParams();
        for (const name of filters) {
            const value = form.elements.namedItem(name).value.trim();
            if (value) params.set(name, value);
        }
        params.set('page', targetPage);
        const hash = fragmentPrefix + params;
        if (location.hash !== hash) history.pushState(null, '', hash);
        void load(page !== targetPage && (document.activeElement === previous || document.activeElement === next));
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        search();
    });
    form.addEventListener('reset', event => {
        event.preventDefault();
        for (const name of filters) form.elements.namedItem(name).value = '';
        search();
    });
    form.elements.namedItem('q').addEventListener('input', () => {
        request?.abort();
        clearTimeout(timer);
        previous.disabled = true;
        next.disabled = true;
        timer = setTimeout(search, 300);
    });
    for (const name of ['region', 'category']) {
        form.elements.namedItem(name).addEventListener('change', () => search());
    }
    previous.addEventListener('click', () => search(page - 1));
    next.addEventListener('click', () => search(page + 1));
    window.addEventListener('hashchange', () => void load());
    form.hidden = false;
    void load();
}
