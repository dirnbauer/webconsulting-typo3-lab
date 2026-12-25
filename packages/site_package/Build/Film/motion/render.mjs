import { bundle } from "@remotion/bundler";
import {
  renderMedia,
  renderStill,
  selectComposition,
} from "@remotion/renderer";
import { mkdirSync, readFileSync } from "node:fs";
import { resolve } from "node:path";

mkdirSync("out", { recursive: true });
const reel = JSON.parse(readFileSync("src/reel.json"));
const serveUrl = await bundle({ entryPoint: resolve("src/index.ts") });
const composition = await selectComposition({ serveUrl, id: "Webconsulting" });
const common = { serveUrl, composition };
if (process.argv.includes("--proof")) {
  for (const [i, c] of reel.entries()) {
    if (
      ![
        "how-we-earn",
        "home",
        "skills-release-open-source",
        "capex-one",
        "content-types-navigation-wayfinding",
      ].includes(c.id)
    )
      continue;
    await renderStill({
      ...common,
      frame: (i + 1) * c.frames - 1,
      output: "out/" + c.id + "-" + c.from + ".jpg",
      imageFormat: "jpeg",
    });
  }
} else {
  let next = 0;
  await renderMedia({
    ...common,
    outputLocation: "out/reel.mp4",
    codec: "h264",
    crf: 11,
    x264Preset: "ultrafast",
    imageFormat: "jpeg",
    jpegQuality: 98,
    concurrency: 6,
    onProgress: ({ progress }) => {
      if (progress >= next) {
        console.log(Math.round(progress * 100) + "%");
        next += 0.05;
      }
    },
  });
}
