import { copyFileSync, mkdirSync, readFileSync, writeFileSync } from "node:fs";
import { join } from "node:path";
import { topics } from "../lib/poster-topics.mjs";
import { FILM, LAB } from "../lib/capture.mjs";

const icons = join(
  LAB,
  "vendor/webconsulting/desiderio/Resources/Public/IconFonts/lucide",
);
const backend = join(FILM, "../../Resources/Public/Backend");
const glyphs = new Map(
  Array.from(
    readFileSync(join(icons, "lucide.css"), "utf8").matchAll(
      /\.icon-([\w-]+)::before\s*\{\s*content:\s*"\\([a-f0-9]+)"/g,
    ),
    ([, name, hex]) => [name, String.fromCodePoint(parseInt(hex, 16))],
  ),
);
mkdirSync("public/brand", { recursive: true });
for (const path of [
  "Fonts/hanken-grotesk-latin.woff2",
  "Images/webconsulting-logo-dark.svg",
]) {
  copyFileSync(join(backend, path), "public/brand/" + path.split("/").pop());
}
copyFileSync(join(icons, "lucide.woff2"), "public/brand/lucide.woff2");
const reel = [];
const shots = JSON.parse(readFileSync("edits.json"));
for (const [id, edits] of Object.entries(shots)) {
  const [subject, icon] = topics[id];
  let end = 0;
  for (const [
    from,
    to,
    title,
    detail = "",
    figure = "",
    unit = "",
    kicker = subject,
  ] of edits) {
    if (!glyphs.has(icon) || from < end || to <= from + 1000 || !title)
      throw Error(id + " invalid cue " + from);
    reel.push({
      id,
      from,
      to,
      kicker,
      title,
      detail,
      figure,
      unit,
      glyph: glyphs.get(icon),
      frames: 36,
    });
    end = to;
  }
}
writeFileSync("src/reel.json", JSON.stringify(reel));
console.log(Object.keys(shots).length + " films, " + reel.length + " cues");
