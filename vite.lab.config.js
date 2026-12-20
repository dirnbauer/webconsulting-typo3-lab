import { readFileSync } from "node:fs";
import base from "./vite.config.js";
import { diagramThemes } from "./Build/Scripts/diagram-themes.mjs";

// Keep the local SDK independent of the older copy in the TYPO3 extension.
// Its versioned URL is configured per site and requested only on form focus.
const labAssets = {
  name: "lab-assets",
  buildStart() {
    this.emitFile({
      type: "asset",
      fileName: "leaflet/LICENSE",
      source: readFileSync("node_modules/leaflet/LICENSE"),
    });
    const dir = "node_modules/@friendlycaptcha/sdk";
    const { version } = JSON.parse(readFileSync(`${dir}/package.json`, "utf8"));
    for (const file of ["site.compat.min.js", "LICENSE"]) {
      this.emitFile({
        type: "asset",
        fileName: `friendlycaptcha/${version}/${file}`,
        source: readFileSync(`${dir}/${file}`),
      });
    }
  },
};

// The public starter ships the shared Vite config without Lab content.
export default { ...base, plugins: [...base.plugins, diagramThemes(), labAssets] };
