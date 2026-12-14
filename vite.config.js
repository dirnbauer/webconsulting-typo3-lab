import { diagramThemes } from "./Build/Scripts/diagram-themes.mjs";
import { defineConfig } from "vite";
import typo3 from "vite-plugin-typo3";

export default defineConfig({
  plugins: [typo3({ aliases: "EXT" }), diagramThemes()],
  build: {
    // Fonts stay files: an inlined url(data:font/woff2;…) breaks the site's
    // Content Security Policy (font-src without data:), reported on 422 pages
    // of the QA crawl of 2026-12-05. Every other asset keeps Vite's default.
    assetsInlineLimit: (filePath) => (/\.(woff2?|ttf|otf)$/.test(filePath) ? false : undefined),
  },
  resolve: {
    // Manifest keys must be the vendor/ paths TYPO3 knows the extensions by
    // (vendor/webconsulting/<package>/...), whether vendor/ holds a symlink
    // (site_package's path repository, a clone linked by lab-link.sh) or a
    // real copy (the production image). vite-asset-collector 2 no longer falls
    // back to the symlink target, so an entry keyed packages/<clone>/... would
    // throw "Invalid asset file" (1690735353). vite-plugin-typo3 3 sets this
    // default already; it is spelled out so that no plugin change can drop it.
    preserveSymlinks: true,
  },
});
