// The direct link remains usable when JavaScript is unavailable. Each
// activation is local to this one embed and never persisted.
for (const panel of document.querySelectorAll('.lab-external-media')) {
    const link = panel.querySelector('a');
    if (!link) continue;
    const button = document.createElement('button');
    button.type = 'button';
    button.className = link.className;
    button.dataset.slot = 'button';
    button.textContent = link.textContent.trim();
    button.addEventListener('click', () => {
        const frame = document.createElement('iframe');
        frame.title = panel.dataset.title;
        frame.referrerPolicy = 'strict-origin-when-cross-origin';
        frame.allowFullscreen = true;
        frame.allow = 'encrypted-media; picture-in-picture';
        frame.src = link.href;
        panel.replaceWith(frame);
        frame.dispatchEvent(new Event('lab:video-ready', { bubbles: true }));
        frame.focus({preventScroll: true});
    }, {once: true});
    link.replaceWith(button);
}
