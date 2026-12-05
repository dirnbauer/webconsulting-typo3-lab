import { defineConfig } from "vite";
import typo3 from "vite-plugin-typo3";

// typo3-vite: project mode at the Composer root. vite-plugin-typo3 collects every installed
// extension's Configuration/ViteEntrypoints.json and writes public/_assets/vite/ with
// .vite/manifest.json, the vite-asset-collector default.
export default defineConfig({
  plugins: [typo3({ aliases: "EXT" })],
  resolve: { preserveSymlinks: true },
});
