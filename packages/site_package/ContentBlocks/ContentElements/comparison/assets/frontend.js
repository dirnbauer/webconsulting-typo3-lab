// Without JavaScript each link opens the original screenshot.
function openComparison(pair, selected) {
    const links = [...pair.querySelectorAll('.lab-comparison__view')];
    const dialog = document.createElement('dialog');
    dialog.className = 'lab-comparison__dialog';
    dialog.setAttribute('aria-label', pair.previousElementSibling.textContent.trim());
    const bar = document.createElement('div');
    bar.className = 'lab-comparison__bar';
    dialog.append(bar);

    const views = links.map(link => {
        const image = new Image();
        image.src = link.href;
        image.alt = link.querySelector('img').alt;
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = link.closest('figure').querySelector('strong').textContent.trim();
        button.addEventListener('click', () => select(link));
        bar.append(button);
        dialog.append(image);
        return { link, button, image };
    });

    function select(link) {
        for (const view of views) {
            view.image.hidden = view.link !== link;
            view.button.setAttribute('aria-pressed', String(view.link === link));
        }
        dialog.scrollTo(0, 0);
    }

    const size = document.createElement('button');
    size.type = 'button';
    size.setAttribute('aria-label', pair.dataset.size);
    size.setAttribute('aria-pressed', 'false');
    size.title = pair.dataset.size;
    size.textContent = '1:1';
    size.addEventListener('click', () => {
        const original = dialog.classList.toggle('lab-comparison__dialog--original');
        size.setAttribute('aria-pressed', String(original));
        dialog.scrollTo(0, 0);
    });
    bar.append(size);

    const close = document.createElement('button');
    close.type = 'button';
    close.setAttribute('aria-label', pair.dataset.close);
    close.textContent = '×';
    close.addEventListener('click', () => dialog.close());
    bar.append(close);
    dialog.addEventListener('close', () => {
        dialog.remove();
        selected.focus({ preventScroll: true });
    }, { once: true });
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) {
            dialog.close();
        }
    });
    select(selected);
    document.body.append(dialog);
    dialog.showModal();
    views.find(view => view.link === selected).button.focus();
}

if (typeof HTMLDialogElement !== 'undefined') {
    for (const pair of document.querySelectorAll('.lab-comparison__pair')) {
        for (const link of pair.querySelectorAll('.lab-comparison__view')) {
            link.setAttribute('aria-haspopup', 'dialog');
            link.addEventListener('click', event => {
                if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
                event.preventDefault();
                openComparison(pair, link);
            });
        }
    }
}
