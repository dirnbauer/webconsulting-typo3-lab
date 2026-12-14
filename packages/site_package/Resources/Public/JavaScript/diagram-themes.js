// The original SVG remains the fallback without JavaScript. Only switch
// recognised Lab diagrams, never arbitrary FAL images or responsive photos.
export function syncDiagrams(variants) {
  const root = document.documentElement;
  const diagrams = [];
  for (const img of document.querySelectorAll('main img[src*=".svg"]')) {
    const { origin, pathname } = new URL(img.src);
    if (origin !== location.origin || !Object.hasOwn(variants, pathname) || img.srcset) continue;
    const trigger = img.closest("[data-d-lightbox]");
    const original = img.src;
    const item = { img, trigger, pathname };
    // A cached page may still refer to assets from the previous release.
    img.addEventListener("error", () => {
      if (img.src === original) return;
      diagrams.splice(diagrams.indexOf(item), 1);
      img.src = original;
      if (trigger) trigger.dataset.dLightboxSrc = original;
    }, { once: true });
    diagrams.push(item);
  }
  if (!diagrams.length) return;

  function update() {
    const mode = root.classList.contains("dark") ? "dark" : "light";
    const enlarged = document.querySelector("dialog[open] .d-lightbox-dialog__img");
    for (const { img, trigger, pathname } of diagrams) {
      const src = "/_assets/vite/diagrams/" + variants[pathname] + "/" + mode + pathname;
      if (img.getAttribute("src") === src) continue;
      if (enlarged?.src === img.src) enlarged.src = src;
      img.src = src;
      if (trigger) trigger.dataset.dLightboxSrc = src;
    }
  }
  update();
  new MutationObserver(update).observe(root, { attributes: true, attributeFilter: ["class"] });
}
