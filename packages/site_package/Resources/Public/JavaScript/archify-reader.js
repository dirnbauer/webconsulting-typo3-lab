// Only Desiderio option names and IDs cross the document boundary, never CSS.
export const options = ["shadcnPreset", "radius", "elevation", "density", "font", "heading",
  "controls", "focusRing", "menuColor", "menuAccent", "container"];

// Archify sized each node for its original monospace face. Fit only labels
// that exceed the space in the chosen font, without moving any connectors.
async function fitLabels(doc) {
  await doc.fonts.ready;
  for (const label of doc.querySelectorAll(".diagram-container [data-node-id] > text")) {
    const rect = label.parentElement.querySelector("rect:not(.c-mask)");
    if (!rect) continue;
    label.removeAttribute("textLength");
    const width = rect.width.baseVal.value - 8;
    if (width > 0 && label.getComputedTextLength() > width) {
      label.setAttribute("lengthAdjust", "spacingAndGlyphs");
      label.setAttribute("textLength", width);
    }
  }
}

export function applyTheme(doc, values) {
  const { body, documentElement: root } = doc;
  root.classList.toggle("dark", root.dataset.theme === "dark");
  for (const key of options) {
    if (values[key]) body.dataset[key] = values[key];
    else delete body.dataset[key];
  }
  for (const menu of doc.querySelectorAll('.toolbar [role="menu"]')) menu.classList.add("d-menu-surface");

  // SVG filters have no spread parameter. Manual levels have their own
  // shadow recipes, so only infer a level from the tokens for a preset.
  const levels = ["sm", "md", "lg"];
  const elevation = body.dataset.elevation;
  if (!elevation || elevation === "preset") {
    const style = doc.defaultView.getComputedStyle(body);
    const token = name => style.getPropertyValue(name).trim();
    const shadow = token("--d-surface-shadow");
    body.dataset.nodeShadow = levels.find(size => shadow && shadow === token("--shadow-" + size)) || "none";
  } else {
    body.dataset.nodeShadow = levels.includes(elevation) ? elevation : "none";
  }
  fitLabels(doc);
}

if (document.querySelector('meta[name="generator"][content^="archify "]')) {
  const params = new URLSearchParams(location.search);
  const values = Object.fromEntries(options.map(key => [key, params.get(key)]));
  const refresh = () => applyTheme(document, values);
  refresh();
  new MutationObserver(refresh).observe(document.documentElement, { attributes: true, attributeFilter: ["data-theme"] });
}
