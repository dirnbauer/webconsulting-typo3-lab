export function syncDiagrams(variants) {
  const root = document.documentElement;
  const diagrams = new Set();
  for (const img of document.querySelectorAll('main img[src*=".svg"]')) {
    const { origin, pathname } = new URL(img.src);
    if (origin !== location.origin || !Object.hasOwn(variants, pathname) || img.srcset) continue;
    const trigger = img.closest("[data-d-lightbox]");
    const original = { src: img.getAttribute("src"), full: trigger?.dataset.dLightboxSrc };
    const base = "/_assets/vite/diagrams/" + variants[pathname] + "/";
    const sources = { light: { src: base + "light" + pathname }, dark: { src: base + "dark" + pathname } };

    function show({ src, full = src }) {
      if (img.getAttribute("src") === src) return;
      const enlarged = document.querySelector("dialog[open] .d-lightbox-dialog__img");
      if (trigger && enlarged?.src === new URL(trigger.dataset.dLightboxSrc, location.href).href) {
        enlarged.src = full;
      }
      img.src = src;
      if (trigger) trigger.dataset.dLightboxSrc = full;
    }

    const update = mode => show(sources[mode]);
    // A cached page may still refer to assets from the previous release.
    img.addEventListener("error", () => {
      diagrams.delete(update);
      show(original);
    }, { once: true });
    diagrams.add(update);
  }
  if (!diagrams.size) return;

  function updateAll() {
    const mode = root.classList.contains("dark") ? "dark" : "light";
    for (const update of diagrams) update(mode);
  }
  updateAll();
  new MutationObserver(updateAll).observe(root, { attributes: true, attributeFilter: ["class"] });
}
