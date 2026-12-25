// The native player remains usable without JS, during playback and on load errors.
for (const video of document.querySelectorAll(':is(.feature-video__native, .lab-tour__player > video)[poster]:not([data-d-autoplay])')) {
    if (!video.controls || video.error || !video.paused || video.currentTime) continue;
    const player = video.closest('.feature-video__player, .lab-tour__player');
    const play = document.createElement('button');
    play.type = 'button';
    play.className = 'lab-film-cover';
    const action = { de: 'Video abspielen', hu: 'Videó lejátszása', zh: '播放视频' }[document.documentElement.lang.split('-')[0]] || 'Play video';
    play.setAttribute('aria-label', [action, video.getAttribute('aria-label')].filter(Boolean).join(' · '));
    const picture = new Image();
    picture.alt = '';
    picture.src = video.poster;
    play.append(picture);

    function reveal() {
        video.controls = true;
        if (play === document.activeElement) video.focus({ preventScroll: true });
        play.inert = true;
        play.classList.add('is-playing');
    }
    function cover() {
        if (video.error || document.fullscreenElement === video) return;
        play.inert = false;
        play.classList.remove('is-playing');
        if (video === document.activeElement) play.focus({ preventScroll: true });
        video.controls = false;
    }

    // Wait for a decoded frame before dissolving the cover. Pausing keeps the current frame.
    play.addEventListener('click', () => video.play().catch(reveal));
    video.addEventListener('playing', reveal);
    video.addEventListener('error', reveal);
    video.addEventListener('ended', cover);
    video.addEventListener('fullscreenchange', () => { if (video.ended) cover(); });
    picture.addEventListener('error', reveal);
    player.classList.add('lab-film');
    video.after(play);
    cover();
}

// Fullscreen the player, including the poster, captions and the return button.
// Keep the browser's own controls available even when fullscreen is denied.
{
    const [enter, leave] = {
        de: ['Vollbild', 'Vollbild beenden'],
        hu: ['Teljes képernyő', 'Kilépés a teljes képernyőből'],
        zh: ['全屏', '退出全屏'],
    }[document.documentElement.lang.split('-')[0]] || ['Fullscreen', 'Exit fullscreen'];

    function addFullscreen(media) {
        const player = media.parentElement;
        if (!player || player.classList.contains('lab-film-frame')) return;
        const standard = document.fullscreenEnabled && player.requestFullscreen;
        const safari = document.webkitFullscreenEnabled && player.webkitRequestFullscreen;
        if (!standard && !safari && !media.webkitEnterFullscreen) return;

        const toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'lab-film-fullscreen';
        const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        icon.setAttribute('viewBox', '0 0 24 24');
        icon.setAttribute('aria-hidden', 'true');
        const corners = document.createElementNS(icon.namespaceURI, 'path');
        icon.append(corners);
        const label = document.createElement('span');
        toggle.append(icon, label);
        player.classList.add('lab-film-frame');
        player.append(toggle);

        const active = () => (document.fullscreenElement || document.webkitFullscreenElement) === player;
        function sync() {
            const expanded = active();
            label.textContent = expanded ? leave : enter;
            corners.setAttribute('d', expanded
                ? 'M9 3v6H3m12-6v6h6M9 21v-6H3m12 6v-6h6'
                : 'M3 9V3h6m12 6V3h-6M3 15v6h6m12-6v6h-6');
            player.classList.toggle('lab-film-expanded', expanded);
        }
        player.addEventListener('fullscreenchange', sync);
        player.addEventListener('webkitfullscreenchange', sync);
        toggle.addEventListener('click', async () => {
            try {
                if (active()) {
                    if (document.exitFullscreen) await document.exitFullscreen();
                    else document.webkitExitFullscreen();
                    toggle.focus({ preventScroll: true });
                } else if (standard) {
                    await player.requestFullscreen();
                } else if (safari) {
                    player.webkitRequestFullscreen();
                } else {
                    // Older iPhones only offer the native video player and its Done button.
                    media.webkitEnterFullscreen();
                }
            } catch {
                sync();
                if (!active()) toggle.hidden = true;
            }
        });
        sync();
    }

    for (const media of document.querySelectorAll('video[controls], .lab-film > video, :is(.feature-video__embed, .video-embed__wrapper, .testimonial-video__embed, .hero-video__poster) > iframe')) {
        addFullscreen(media);
    }
    document.addEventListener('lab:video-ready', event => addFullscreen(event.target));
}
