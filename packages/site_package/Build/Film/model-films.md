# Local model films

From the project root, run `ddev lab-models` after editing the shared data
or narration. It uses DDEV PHP, renders all films on the Mac, validates the
result, seeds the English guides, imports the five films, translates the
model section and flushes caches. There is no scheduled refresh or deployment.
Run `ddev lab-models --check` to validate the existing files without writing.
The check compares each film’s input hash with the current snapshot and copy.

For a file-only rebuild run
`LAB_MODEL_PHP=ddev python3 packages/site_package/Build/Film/build-model-films.py`.
Omit `LAB_MODEL_PHP=ddev` if the host PHP can load this checkout.
The build uses macOS Arial, Python 3.10+ with Pillow, kokoro-onnx, numpy and
soundfile, PHP matching the Composer checkout with its dependencies installed, and
FFmpeg with FFprobe and libx264 on PATH. Set `KOKORO_MODELS` to the local
Kokoro v1.0 model directory. The films share the homepage voice and the
spoken chart values preserve the date, score and cost in the captions.

Edit `model-film-copy.json` for the overview, local setup and on-screen cards.
Update the common benchmark data in
`Resources/Private/Data/Content/model-benchmarks.yaml` in the site package.
The builder calls the PHP chart code used by the pages, then renders the
ranking and scatter plot in the Artificial Analysis chapter. Missing values
are marked explicitly. The films have English narration, four separate caption
tracks, and matching transcript and player copy in the translation memories.

The file-only command writes the five existing film IDs as seed fixtures and refreshes
the three `model-films.json` translation fragments. It only works on files.
For a deployment, apply the developer-tools page seed, run
`sitepackage:films:seed --film=inkling-small,qwen-4-35b,deepseek-v4-1-flash-1214,mistral-5-flash,mistral-5-nano`,
then translate the five pages.

Run `packages/site_package/Build/Film/check-model-films.py` to check the fixtures,
MP4 chapter and stream metadata, timing, tracks and translation fragments.
