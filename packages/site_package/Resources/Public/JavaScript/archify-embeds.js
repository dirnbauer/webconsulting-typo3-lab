import { applyTheme, options } from "./archify-reader.js";

export function syncReaders({ base, version, files }) {
  for (const figure of document.querySelectorAll("[data-anx-diagram]")) {
    const frame = figure.querySelector("[data-anx-diagram-frame]");
    const link = figure.querySelector("[data-anx-diagram-open]");
    if (!frame?.dataset.anxDiagramSrc) continue;
    const source = new URL(frame.dataset.anxDiagramSrc, location.href);
    const name = source.pathname.split("/").pop();
    if (source.origin !== location.origin || !files.includes(name)) continue;

    // Agent Nexus owns lazy loading, iframe sizing and colour-scheme navigation.
    // Preview the remaining options in place so the current selection survives.
    function update() {
      const values = document.body.dataset;
      const doc = frame.contentDocument;
      if (doc?.body && doc.URL !== "about:blank") {
        if (!doc.querySelector("link[data-lab-reader]")) {
          const css = doc.createElement("link");
          css.rel = "stylesheet";
          css.href = base + "viewer.css?v=" + version;
          css.dataset.labReader = "";
          css.onload = () => { if (frame.contentDocument === doc) applyTheme(doc, values); };
          doc.head.append(css);
        }
        applyTheme(doc, values);
      }
      if (!link) return;
      const url = new URL(base + name, location.href);
      url.searchParams.set("v", version);
      url.searchParams.set("theme", document.documentElement.classList.contains("dark") ? "dark" : "light");
      for (const key of options) if (values[key]) url.searchParams.set(key, values[key]);
      if (link.href !== url.href) link.href = url.href;
    }

    frame.addEventListener("load", update);
    const observer = new MutationObserver(update);
    observer.observe(document.body, { attributes: true,
      attributeFilter: options.map(key => "data-" + key.replace(/[A-Z]/g, c => "-" + c.toLowerCase())) });
    // The embed module also refreshes this link when switching schemes.
    if (link) observer.observe(link, { attributes: true, attributeFilter: ["href"] });
    update();
  }
}
