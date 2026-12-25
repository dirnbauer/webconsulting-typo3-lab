for (const tour of document.querySelectorAll('[data-lab-tour]')) {
    const viewer = tour.querySelector('dialog');
    if (!viewer?.showModal) continue;
    const shots = [...tour.querySelectorAll('[data-shot]')];
    const frame = viewer.querySelector('.lab-tour__image');
    const zoom = frame.querySelector('[data-zoom]');
    zoom.addEventListener('click', event => {
        const rect = zoom.getBoundingClientRect();
        const x = event.detail ? (event.clientX - rect.left) / rect.width : .5;
        const y = event.detail ? (event.clientY - rect.top) / rect.height : .5;
        zoom.setAttribute('aria-pressed', String(zoom.getAttribute('aria-pressed') !== 'true'));
        frame.scrollLeft = zoom.offsetWidth * x - frame.clientWidth / 2;
        frame.scrollTop = zoom.offsetHeight * y - frame.clientHeight / 2;
    });
    let active = 0;
    function show(index) {
        active = (index + shots.length) % shots.length;
        const shot = shots[active];
        const image = new Image();
        image.alt = '';
        image.src = shot.href;
        zoom.setAttribute('aria-pressed', 'false');
        zoom.replaceChildren(image);
        frame.scrollTo(0, 0);
        viewer.querySelector('[data-count]').textContent = (active + 1) + ' / ' + shots.length;
        viewer.querySelector('[data-current]').textContent = shot.querySelector('[data-caption]').textContent;
    }
    shots.forEach((shot, index) => {
        shot.setAttribute('aria-haspopup', 'dialog');
        shot.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
            event.preventDefault();
            show(index);
            viewer.showModal();
        });
    });
    viewer.querySelector('[data-close]').addEventListener('click', () => viewer.close());
    viewer.querySelector('[data-prev]').addEventListener('click', () => show(active - 1));
    viewer.querySelector('[data-next]').addEventListener('click', () => show(active + 1));
    viewer.addEventListener('keydown', event => {
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            event.preventDefault();
            show(active + (event.key === 'ArrowLeft' ? -1 : 1));
        }
    });
}
