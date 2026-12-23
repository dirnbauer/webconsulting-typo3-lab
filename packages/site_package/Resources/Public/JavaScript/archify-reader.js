// Only Desiderio option names and IDs cross the document boundary, never CSS.
export const options = ["shadcnPreset", "radius", "elevation", "density", "font", "heading",
  "controls", "focusRing", "menuColor", "menuAccent", "container"];

export function applyTheme(doc, values) {
  const { body, documentElement: root } = doc;
  root.classList.toggle("dark", root.dataset.theme === "dark");
  for (const key of options) {
    if (values[key]) body.dataset[key] = values[key];
    else delete body.dataset[key];
  }
  for (const menu of doc.querySelectorAll('.toolbar [role="menu"]')) menu.classList.add("d-menu-surface");

  // SVG filters have no spread parameter. Match the resolved surface level,
  // including each preset's default, with a corresponding drop shadow.
  const style = doc.defaultView.getComputedStyle(body);
  const token = name => style.getPropertyValue(name).trim();
  const shadow = token("--d-surface-shadow");
  body.dataset.nodeShadow = ["sm", "md", "lg"].find(size => shadow && shadow === token("--shadow-" + size)) || "none";
}

if (document.querySelector('meta[name="generator"][content^="archify "]')) {
  const params = new URLSearchParams(location.search);
  const values = Object.fromEntries(options.map(key => [key, params.get(key)]));
  const refresh = () => applyTheme(document, values);
  refresh();
  new MutationObserver(refresh).observe(document.documentElement, { attributes: true, attributeFilter: ["data-theme"] });
}
