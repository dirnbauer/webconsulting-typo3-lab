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
