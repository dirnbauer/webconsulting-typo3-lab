import { readFileSync, readdirSync } from "node:fs";
import { buildReaders } from "./archify.mjs";
import { createHash } from "node:crypto";

// Keep TYPO3's original file references. Derive both fixed palettes from the
// shipped SVGs so WebKit need not re-evaluate an embedded media query.
const sources = [
  ["packages/site_package/Resources/Public/Images/DeveloperTools", "user_upload/developer-tools", /\.svg$/],
  ["packages/site_package/Resources/Public/Images/Poppy", "user_upload/poppy", /^poppy-flow-v1\.svg$/],
  ["vendor/webconsulting/desiderio/Resources/Public/Styleguide/Frontend", "desiderio-styleguide",
    /^frontend-(dev-companion-skills|feature-t3ops-illustration-(workspace|release-flow))-[a-f0-9]+\.svg$/],
];

export function diagramThemes() {
  let readers;
  return {
    name: "lab-diagram-themes",
    apply: "build",
    buildStart() { readers = buildReaders(this); },
    transform(code, id) {
      if (!id.endsWith("/desiderio/Resources/Private/Assets/Components.entry.js")) return;
      const variants = {};
      for (const [dir, folder, pattern] of sources) {
        for (const name of readdirSync(dir).filter(file => pattern.test(file)).sort()) {
          const file = dir + "/" + name;
          this.addWatchFile(file);
          const source = readFileSync(file, "utf8");
          const media = /@media\s*\(prefers-color-scheme:\s*dark\)\s*\{\s*(:root\s*\{[^}]+\})\s*\}/;
          if (!media.test(source)) this.error("Missing diagram palette in " + file);
          const hash = createHash("sha256").update(source).digest("hex").slice(0, 12);
          const key = "/fileadmin/" + folder + "/" + name;
          variants[key] = hash;
          for (const mode of ["light", "dark"]) {
            this.emitFile({
              type: "asset",
              fileName: "diagrams/" + hash + "/" + mode + key,
              source: source.replace(media, mode === "dark" ? "$1" : ""),
            });
          }
        }
      }
      return code + '\nimport { syncDiagrams } from "/packages/site_package/Resources/Public/JavaScript/diagram-themes.js";\n'
        + "syncDiagrams(" + JSON.stringify(variants) + ");"
        + '\nimport { syncReaders } from "/packages/site_package/Resources/Public/JavaScript/archify-embeds.js";\n'
        + "syncReaders(" + JSON.stringify(readers) + ");";
    },
  };
}
