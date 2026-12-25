import { readFileSync, readdirSync } from "node:fs";
import { createHash } from "node:crypto";

// Keep the extensions' portable Archify files intact. Publish the full-page
// readers with the same stylesheet the lab attaches to the embedded originals.
export function buildReaders(plugin) {
  function read(path) {
    plugin.addWatchFile(path);
    return readFileSync(path, "utf8");
  }
  const lab = "packages/site_package/Resources/Public";
  const theme = "vendor/webconsulting/desiderio/Resources";
  const fonts = read(theme + "/Public/Css/desiderio-tailwind.css")
    .match(/@font-face\{[^}]*\}/g).join("\n")
    .replace(/url\(\.\/files\/([\w.-]+\.woff2)\)/g, (_, name) => {
      const file = theme + "/Public/Css/files/" + name;
      plugin.addWatchFile(file);
      const ref = plugin.emitFile({ type: "asset", name, source: readFileSync(file) });
      return "url(/_assets/vite/" + plugin.getFileName(ref) + ")";
    });
  const css = [
    fonts, read(theme + "/Public/Css/shadcn-theme.css"),
    ...["01-menu-surface", "26-menu-surface-tokens", "30-theme-options"].map(name =>
      read(theme + "/Private/Css/desiderio/" + name + ".css")),
    read(lab + "/Css/archify.css"),
  ].join("\n");
  const script = read(lab + "/JavaScript/archify-reader.js");
  const hash = createHash("sha256").update(css).update(script);
  const pages = {};
  for (const dir of [lab, "vendor/webconsulting/agent-nexus/Resources/Public"]) {
    const folder = dir + "/Diagrams/";
    for (const name of readdirSync(folder).filter(name => name.endsWith(".html")).sort()) {
      const html = read(folder + name);
      if (!html.includes('name="generator" content="archify ')) continue;
      pages[name] = html;
      hash.update(html);
    }
  }
  const version = hash.digest("hex").slice(0, 12);
  function emit(name, source) {
    plugin.emitFile({ type: "asset", fileName: "archify/" + name, source });
  }
  emit("viewer.css", css);
  emit("reader.js", script);
  for (const [name, html] of Object.entries(pages)) {
    emit(name, html.replace("</head>", `<link rel="stylesheet" href="viewer.css?v=${version}"><script type="module" src="reader.js?v=${version}"></script></head>`));
  }
  return { base: "/_assets/vite/archify/", version, files: Object.keys(pages) };
}
