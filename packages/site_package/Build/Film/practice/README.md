# Practice and developer tools films

From the TYPO3 Lab checkout, with Python 3, Pillow, PyYAML, ffmpeg and ffprobe
installed, run:

```sh
python3 packages/site_package/Build/Film/practice/build.py --heroes-only
python3 packages/site_package/Build/Film/practice/build.py
```

The [project report films](PROJECTS.md) for Saferinternet.at, Gütezeichen,
Combustion Solutions and the overview use Kokoro and the homepage renderer.
The remaining slide films use macOS Arial and Samantha. The full build also
runs the shared poster renderer using Node, Playwright Chromium, Composer
fonts and cwebp. To refresh only the covers, run
`node packages/site_package/Build/Film/posters.mjs --film=saferinternet,combsol,torlander,publicsites,factories,devin,updates`.

Keep the `torland` and `combsol` checkouts alongside the Lab checkout.
The TORLANDER portrait film uses the complete Bocki clip, retains its
original audio stream and copies its original German VTT. The translated cue
timing comes from that same VTT.

The two PNG files are captures of the public
[Saferinternet.at homepage](https://www.saferinternet.at/) and
[Gütezeichen Österreich homepage](https://www.guetezeichen.at/). They are kept as
inputs so rebuilds use the same views even as the websites change. The Austria
outline comes from [world.geo.json](https://github.com/johan/world.geo.json/blob/master/countries/AUT.geo.json).

The build reads the page slugs and localized copy from the content YAMLs and
writes WebP heroes, content-hashed film assets, manifests and translation
fragments. Each project keeps its own scene labels and captions in `<id>/scenes.txt`.
The other films use the shared `scenes.txt`.
