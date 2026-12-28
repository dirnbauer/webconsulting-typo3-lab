(() => {
    'use strict';

    function enhanceQuantity(stepper) {
        const input = stepper.querySelector('input');
        const buttons = stepper.querySelectorAll('[data-step]');
        function reflect() {
            for (const button of buttons) {
                button.disabled = Number(button.dataset.step) < 0
                    ? input.valueAsNumber <= Number(input.min)
                    : input.max !== '' && input.valueAsNumber >= Number(input.max);
            }
            stepper.closest('.nook-edit-qty')?.toggleAttribute('data-changed', input.value !== input.defaultValue);
        }
        for (const button of buttons) {
            button.hidden = false;
            button.addEventListener('click', () => {
                if (Number(button.dataset.step) < 0) input.stepDown();
                else input.stepUp();
                input.dispatchEvent(new Event('input', { bubbles: true }));
            });
        }
        input.addEventListener('input', reflect);
        reflect();
    }

    function enhanceFinder(finder) {
        const dialog = finder.querySelector('dialog');
        if (!dialog.showModal) return;
        const input = finder.querySelector('input[type="search"]');
        const maxWidth = finder.querySelector('[data-max-width]');
        const maxPrice = finder.querySelector('[data-max-price]');
        const widthNote = finder.querySelector('#nook-width-note');
        const clear = finder.querySelector('[data-clear-search]');
        const count = finder.querySelector('[data-result-count]');
        const empty = finder.querySelector('[data-no-results]');
        const results = finder.querySelector('.nook-results');
        const order = finder.querySelector('select');
        const normalise = text => text.normalize('NFKD').replace(/\p{M}/gu, '').toLowerCase();
        const index = [];
        // Keep the 200 search rows out of the live document until the first search.
        function prepare() {
            const template = finder.querySelector('[data-matches]');
            results.append(template.content);
            template.remove();
            for (const element of results.children) {
                const name = element.querySelector('.nook-match strong').textContent;
                const problem = element.querySelector('.nook-match span').textContent;
                index.push({
                    element,
                    position: index.length,
                    price: parseFloat(element.dataset.price),
                    width: parseFloat(element.dataset.width),
                    score: Number(element.dataset.score),
                    text: normalise([element.dataset.terms, name, problem].join(' ')),
                });
            }
        }
        function sort() {
            index.sort((a, b) => {
                if (order.value === 'rating') return b.score - a.score || a.position - b.position;
                if (order.value === 'title') return a.position - b.position;
                const missing = Number.isNaN(a.price) - Number.isNaN(b.price);
                return missing || (order.value === 'low' ? a.price - b.price : b.price - a.price) || a.position - b.position;
            });
            results.replaceChildren(...index.map(item => item.element));
            results.scrollTop = 0;
        }
        function filter() {
            const words = normalise(input.value.trim()).split(/\s+/);
            const priceLimit = maxPrice.valueAsNumber;
            const widthLimit = maxWidth.valueAsNumber;
            const valid = maxWidth.validity.valid && maxPrice.validity.valid;
            widthNote.hidden = Number.isNaN(widthLimit);
            clear.hidden = valid && !input.value && !maxWidth.value && !maxPrice.value;
            let visible = 0;
            for (const {element, text, price, width} of index) {
                const fits = (Number.isNaN(priceLimit) || price <= priceLimit)
                    && (Number.isNaN(widthLimit) || width <= widthLimit);
                element.hidden = !valid || !fits || !words.every(word => text.includes(word));
                if (!element.hidden) visible++;
            }
            empty.hidden = visible > 0;
            count.textContent = visible + ' ' + (visible === 1 ? count.dataset.singular : count.dataset.suffix);
            results.scrollTop = 0;
        }
        for (const field of [input, maxWidth, maxPrice]) field.addEventListener('input', filter);
        clear.addEventListener('click', () => {
            input.value = maxWidth.value = maxPrice.value = '';
            filter();
            input.focus();
        });
        order.addEventListener('change', sort);
        input.addEventListener('keydown', event => {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                results.querySelector('li:not([hidden]) a')?.focus();
            }
        });
        results.addEventListener('keydown', event => {
            if (event.key !== 'ArrowUp' && event.key !== 'ArrowDown') return;
            event.preventDefault();
            const matches = Array.from(results.querySelectorAll('li:not([hidden]) a'));
            const position = matches.indexOf(event.target);
            if (event.key === 'ArrowUp' && position === 0) input.focus();
            else matches[position + (event.key === 'ArrowDown' ? 1 : -1)]?.focus();
        });
        const open = finder.querySelector('[data-open-finder]');
        open.addEventListener('click', prepare, {once: true});
        open.addEventListener('click', () => {
            filter();
            dialog.showModal();
            input.select();
        });
        finder.hidden = false;
    }

    function enhanceRoomView(shop) {
        const control = shop.querySelector('[data-rooms]');
        const images = shop.querySelectorAll('.nook-grid .nook-alt');
        if (!control || !images.length) return;
        const button = control.querySelector('button');
        const key = 'nook.showRooms';
        function showRooms(on) {
            button.setAttribute('aria-pressed', String(on));
            shop.classList.toggle('nook-in-rooms', on);
            for (const image of images) {
                image.setAttribute('aria-hidden', String(!on));
                image.previousElementSibling.setAttribute('aria-hidden', String(on));
            }
        }
        control.hidden = false;
        button.addEventListener('click', () => {
            const on = button.getAttribute('aria-pressed') !== 'true';
            showRooms(on);
            try { sessionStorage.setItem(key, String(on)); } catch { /* Optional display preference. */ }
        });
        window.addEventListener('pageshow', () => {
            try { showRooms(sessionStorage.getItem(key) === 'true'); } catch { /* Storage is disabled. */ }
        });
    }

    function enhanceCategories(nav) {
        const categories = nav.querySelector('.nook-categories');
        const active = categories.querySelector('[aria-current="page"]');
        const previous = nav.querySelector('[data-direction="-1"]');
        const next = nav.querySelector('[data-direction="1"]');
        function reflect() {
            previous.hidden = categories.scrollLeft < 1;
            next.hidden = categories.scrollWidth <= categories.clientWidth + categories.scrollLeft + 1;
        }
        function align() {
            if (active && categories.scrollWidth > categories.clientWidth) {
                categories.scrollLeft = active.offsetLeft - (categories.clientWidth - active.clientWidth) / 2;
            }
            reflect();
        }
        for (const button of [previous, next]) {
            button.addEventListener('click', () => {
                const distance = Math.max(100, categories.clientWidth - 125);
                const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                categories.scrollBy({left: distance * Number(button.dataset.direction), behavior: reduced ? 'instant' : 'smooth'});
            });
        }
        categories.addEventListener('scroll', reflect, {passive: true});
        if ('ResizeObserver' in window) new ResizeObserver(align).observe(categories);
        document.fonts.ready.then(align);
    }

    function enhanceGallery(gallery) {
        const track = gallery.querySelector('[data-track]');
        if (!track) return;
        const images = Array.from(track.querySelectorAll('[data-zoom]'));
        const thumbs = gallery.querySelectorAll('[data-index]');
        const dialog = gallery.querySelector('dialog');
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
        const current = () => Math.min(images.length - 1, Math.max(0, Math.round(track.scrollLeft / track.clientWidth)));
        function select(index) {
            track.scrollTo({ left: index * track.clientWidth, behavior: reduced.matches ? 'instant' : 'smooth' });
        }
        let enlarged = 0;
        function showPhoto(index) {
            enlarged = (index + images.length) % images.length;
            const link = images[enlarged];
            const photo = new Image();
            photo.alt = link.querySelector('img').alt;
            photo.src = link.href;
            dialog.querySelector('[data-full-photo]').replaceChildren(photo);
            if (images.length > 1) {
                dialog.querySelector('[data-photo-position]').textContent = String(enlarged + 1);
                dialog.querySelector('[data-photo-description]').textContent = photo.alt;
            }
        }
        function zoom(index) {
            showPhoto(index);
            dialog.showModal();
        }
        thumbs.forEach((thumb, index) => thumb.addEventListener('click', () => select(index)));
        track.addEventListener('scroll', () => {
            const selected = current();
            thumbs.forEach((thumb, index) => thumb.setAttribute('aria-pressed', String(index === selected)));
        }, {passive: true});
        track.addEventListener('keydown', event => {
            if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
            event.preventDefault();
            const next = current() + (event.key === 'ArrowLeft' ? -1 : 1);
            if (images[next] && event.target !== track) images[next].focus({preventScroll: true});
            select(next);
        });
        if (dialog.showModal) {
            images.forEach((link, index) => link.addEventListener('click', event => {
                if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                zoom(index);
            }));
            gallery.querySelector('[data-enlarge]').addEventListener('click', () => zoom(current()));
            dialog.querySelectorAll('[data-photo-step]').forEach(button => {
                button.addEventListener('click', () => showPhoto(enlarged + Number(button.dataset.photoStep)));
            });
            dialog.addEventListener('keydown', event => {
                if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
                event.preventDefault();
                showPhoto(enlarged + (event.key === 'ArrowLeft' ? -1 : 1));
            });
            dialog.addEventListener('close', () => {
                if (current() !== enlarged) select(enlarged);
            });
            let start;
            const preview = dialog.querySelector('[data-full-photo]');
            preview.addEventListener('touchstart', event => {
                start = event.touches.length === 1 ? event.touches[0] : null;
            }, {passive: true});
            preview.addEventListener('touchend', event => {
                if (!start || event.touches.length > 0) return;
                const dx = event.changedTouches[0].clientX - start.clientX;
                const dy = event.changedTouches[0].clientY - start.clientY;
                start = null;
                if (Math.abs(dx) > Math.max(50, Math.abs(dy) * 1.5)) showPhoto(enlarged + (dx > 0 ? -1 : 1));
            }, {passive: true});
        } else {
            gallery.querySelector('[data-enlarge]').hidden = true;
        }
        gallery.querySelector('[data-thumbs]').hidden = false;
    }

    function enhanceBag(shop) {
        const badge = shop.querySelector('[data-count]');
        const toast = shop.querySelector('.nook-toast');
        const endpoint = new URL(shop.dataset.summary, location.href);
        if (!shop.dataset.summary || endpoint.origin !== location.origin) return;
        let timer;
        let revision = 0;
        let busy = false;
        function dismiss() {
            clearTimeout(timer);
            toast.hidden = true;
        }
        function scheduleDismiss() {
            clearTimeout(timer);
            timer = setTimeout(() => {
                if (!toast.matches(':hover, :focus-within')) dismiss();
            }, 6500);
        }
        toast.querySelector('[data-dismiss]').addEventListener('click', dismiss);
        toast.addEventListener('pointerleave', scheduleDismiss);
        toast.addEventListener('focusout', scheduleDismiss);

        // Only a successful add consumes the commerce notices. Page loads refresh the count alone.
        async function refresh(withNotices = false) {
            const url = new URL(endpoint);
            const version = ++revision;
            if (withNotices) {
                url.searchParams.set('lines', '1');
                url.searchParams.set('notices', '1');
            }
            const result = await fetch(url, {cache: 'no-store', mode: 'same-origin'});
            if (!result.ok) throw new Error('Cart summary unavailable');
            const {count, notices} = await result.json();
            if (version !== revision) return;
            badge.textContent = String(count);
            badge.hidden = !count;
            if (!withNotices) return;
            const message = notices?.map(notice => notice.text).join(' ');
            if (!message) throw new Error('Check cart');
            toast.hidden = false;
            toast.querySelector('[data-message]').textContent = message;
            scheduleDismiss();
        }
        const updateBadge = () => {
            if (!busy && !document.hidden) refresh().catch(() => { badge.hidden = true; });
        };
        window.addEventListener('pageshow', updateBadge);
        document.addEventListener('visibilitychange', updateBadge);

        const forms = shop.querySelectorAll('[data-buy]');
        forms.forEach(form => form.addEventListener('submit', async event => {
            event.preventDefault();
            if (busy) return;
            busy = true;
            form.setAttribute('aria-busy', 'true');
            forms.forEach(item => { item.querySelector('[type=submit]').disabled = true; });
            try {
                const response = await fetch(form.action, {
                    method: 'POST', body: new FormData(form), redirect: 'manual', mode: 'same-origin',
                });
                if (response.type !== 'opaqueredirect' && !response.ok) throw new Error('Check cart');
                await refresh(true);
            } catch {
                // A failed response can follow a successful write. Never replay the POST.
                location.assign(form.action);
            } finally {
                form.removeAttribute('aria-busy');
                forms.forEach(item => { item.querySelector('[type=submit]').disabled = false; });
                busy = false;
            }
        }));

        shop.querySelector('.nook-totals a')?.addEventListener('click', event => {
            const pending = shop.querySelector('.nook-edit-qty[data-changed]');
            if (!pending) return;
            event.preventDefault();
            pending.querySelector('[type=submit]').focus();
        });
    }

    // The small floor plan uses a counted GET. Save that response once and
    // reflect its consumption without leaving the guest's order history.
    function enhanceDownload(file) {
        const link = file.querySelector('a[download]');
        if (!link || link.origin !== location.origin || !('download' in link)) return;
        link.addEventListener('click', async event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            if (file.hasAttribute('aria-busy')) return;
            file.setAttribute('aria-busy', 'true');
            try {
                const result = await fetch(link.href, {
                    cache: 'no-store', mode: 'same-origin', redirect: 'error', referrerPolicy: 'no-referrer',
                });
                if (!result.ok) throw new Error('Download unavailable');
                const pdf = await result.blob();
                // A failed PHP response can carry an HTML error with status 200.
                if (await pdf.slice(0, 5).text() !== '%PDF-') throw new Error('Invalid floor plan');
                const save = document.createElement('a');
                save.download = link.download;
                save.href = URL.createObjectURL(pdf);
                save.click();
                setTimeout(() => URL.revokeObjectURL(save.href), 60000);
                const remaining = file.querySelector('[data-remaining]');
                const left = Number(remaining.textContent) - 1;
                if (left > 0) {
                    remaining.textContent = String(left);
                } else {
                    file.dataset.downloadState = 'exhausted';
                    file.replaceChildren(file.querySelector('template').content);
                }
            } catch {
                // A failed transfer might already have consumed one download.
                // Ask for a fresh count without retrying the file automatically.
                file.replaceChildren(file.querySelector('[data-transfer-error]').content);
                file.querySelector('.nook-refresh').addEventListener('click', () => location.reload());
            } finally {
                file.removeAttribute('aria-busy');
            }
        });
    }

    for (const shop of document.querySelectorAll('[data-nook]')) {
        shop.querySelectorAll('[data-download-state="active"]').forEach(enhanceDownload);
        shop.querySelectorAll('[data-stepper]').forEach(enhanceQuantity);
        shop.querySelectorAll('[data-gallery]').forEach(enhanceGallery);
        shop.querySelectorAll('[data-finder]').forEach(enhanceFinder);
        shop.querySelectorAll('dialog').forEach(dialog => {
            dialog.addEventListener('click', event => {
                const bounds = dialog.getBoundingClientRect();
                if (event.target === dialog && (event.clientX < bounds.left || event.clientX > bounds.right
                    || event.clientY < bounds.top || event.clientY > bounds.bottom)) dialog.close();
            });
        });
        shop.querySelectorAll('.nook-strip').forEach(enhanceCategories);
        // File responses and previews leave the current page open. Reset Desiderio's
        // POST guard after serialization only for these repeatable, read-only forms.
        shop.querySelectorAll('[data-order-mail], .nook-documents form:has(.nook-download)').forEach(form => {
            form.addEventListener('formdata', ({formData}) => {
                if (form.hasAttribute('data-order-mail')) {
                    const {shadcnPreset, themeCurrent} = document.body.dataset;
                    if (shadcnPreset) formData.set('preset', shadcnPreset);
                    if (themeCurrent) formData.set('scheme', themeCurrent);
                }
                if (form.dataset.dSubmitting !== 'true') return;
                setTimeout(() => {
                    delete form.dataset.dSubmitting;
                    form.querySelectorAll('button[type="submit"][aria-disabled="true"]').forEach(button => {
                        button.disabled = false;
                        button.removeAttribute('aria-disabled');
                    });
                }, 0);
            });
        });
        enhanceRoomView(shop);
        enhanceBag(shop);
    }
})();

// Print a standalone copy without basket contents, billing details or promotions.
const printTerms = document.querySelector("[data-print-terms]");
if (printTerms) {
    printTerms.hidden = false;
    printTerms.addEventListener("click", () => {
        const copy = document.getElementById("nook-terms").cloneNode(true);
        copy.querySelectorAll("button, [id]").forEach(node => {
            if (node.matches("button")) node.remove();
            else node.removeAttribute("id");
        });
        copy.removeAttribute("id");
        copy.removeAttribute("aria-labelledby");
        copy.classList.add("nook-print-copy");
        copy.querySelectorAll("details").forEach(details => details.open = true);
        document.body.append(copy);
        window.addEventListener("afterprint", () => copy.remove(), {once: true});
        window.print();
    });
}
