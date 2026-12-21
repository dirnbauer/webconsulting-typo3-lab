import registry from "../Images/DeveloperTools/shadcn-registry-dark.png";
import rendering from "../Images/DeveloperTools/shadcn-rendering-dark.png";
import integration from "../Images/DeveloperTools/shadcn-integration-dark.png";

const architecture = { registry, rendering, integration };

// Keep TYPO3's responsive images and full-size lightbox URLs as the fallback.
export function syncDiagrams(variants) {
  const root = document.documentElement;
  const diagrams = new Set();
  for (const img of document.querySelectorAll('main img[src*=".svg"], main img[src*="shadcn-"]')) {
    const { origin, pathname } = new URL(img.src);
    if (origin !== location.origin) continue;
    const trigger = img.closest("[data-d-lightbox]");
    const original = { src: img.getAttribute("src"), srcset: img.srcset, full: trigger?.dataset.dLightboxSrc };
    let sources;
    if (Object.hasOwn(variants, pathname) && !img.srcset) {
      const base = "/_assets/vite/diagrams/" + variants[pathname] + "/";
      sources = { light: { src: base + "light" + pathname }, dark: { src: base + "dark" + pathname } };
    } else {
      // FAL turns the three Archify PNGs into csm_<name>_<hash>.webp.
      const match = pathname.match(/^\/fileadmin\/(?:_processed_\/.+\/csm_|user_upload\/developer-tools\/)shadcn-(registry|rendering|integration)(?:_[a-f0-9]+)?\.(?:png|webp|avif)$/);
      if (!match) continue;
      sources = { light: original, dark: { src: architecture[match[1]] } };
    }

    function show({ src, srcset = "", full = src }) {
      if (img.getAttribute("src") === src && img.srcset === srcset) return;
      const enlarged = document.querySelector("dialog[open] .d-lightbox-dialog__img");
      if (trigger && enlarged?.src === new URL(trigger.dataset.dLightboxSrc, location.href).href) {
        enlarged.src = full;
      }
      if (srcset) img.srcset = srcset;
      else img.removeAttribute("srcset");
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
