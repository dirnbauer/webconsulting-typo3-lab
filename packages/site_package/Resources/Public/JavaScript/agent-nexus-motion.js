// Agent Nexus loops: play only what is on screen, respect reduced motion, and
// give every loop a pause button. One press stops or starts all of them, and
// the choice lasts for the session.
const stages = [...document.querySelectorAll("[data-nexus-motion]")];
const calm = matchMedia("(prefers-reduced-motion: reduce)");
const KEY = "agent-nexus-motion";
const ICONS = {
    pause: '<path d="M5 3h2v10H5zM9 3h2v10H9z"/>',
    play: '<path d="M5 3l8 5-8 5z"/>',
};
const visible = new Set();
let paused = false;
try { paused = sessionStorage.getItem(KEY) === "paused"; } catch { /* storage is blocked */ }

const sync = () => {
    for (const { video, button } of loops) {
        const run = !paused && !calm.matches && visible.has(video);
        button.hidden = calm.matches;
        button.setAttribute("aria-label", paused ? "Play animations" : "Pause animations");
        button.innerHTML = `<svg viewBox="0 0 16 16" width="16" height="16" fill="currentColor" aria-hidden="true">${paused ? ICONS.play : ICONS.pause}</svg>`;
        if (run) {
            // The browser may refuse to play, for example in low-power mode: the poster stays.
            video.play().catch(() => {});
        } else {
            video.pause();
        }
    }
};

const loops = stages.map((stage) => {
    const video = stage.querySelector("video");
    video.muted = true;
    // From here on the observer decides, not the attribute.
    video.autoplay = false;
    const button = document.createElement("button");
    button.type = "button";
    button.className = "nexus-motion__toggle";
    button.addEventListener("click", () => {
        paused = !paused;
        try { sessionStorage.setItem(KEY, paused ? "paused" : "playing"); } catch { /* storage is blocked */ }
        sync();
    });
    stage.append(button);
    return { video, button };
});

if (loops.length) {
    const observer = new IntersectionObserver((entries) => {
        for (const { target, isIntersecting } of entries) {
            if (isIntersecting) visible.add(target);
            else visible.delete(target);
        }
        sync();
    }, { threshold: 0.25 });
    loops.forEach(({ video }) => observer.observe(video));
    calm.addEventListener("change", () => {
        // The sources carry a media condition: choose again, or return to the poster.
        loops.forEach(({ video }) => video.load());
        sync();
    });
    sync();
}
