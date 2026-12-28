# Agent Nexus loops

Seven seamless loops for the Agent Nexus pages: the hub at 1280×720 and one
loop per protocol at 960×540. Each runs 5 seconds at 24 frames per second.

```bash
./render.sh                 # all seven
./render.sh a2ui hub        # only these
ENCODE_ONLY=1 ./render.sh   # encode the last frames again
```

You need Blender 5.3 and `ffmpeg` with libx264 and libvpx-vp9. Blender renders
with Cycles on the GPU. `SAMPLES`, `FRAMES` and `BLENDER` override the defaults.

| File | Purpose |
| --- | --- |
| `common.py` | Stage, lights, materials, shapes and the render loop |
| `hub_orbit.py`, `protocol_*.py` | One scene each: `build()` returns `update(t)` |
| `poster.py` | Saves the poster frame as WebP |
| `render.sh` | Renders, encodes MP4 and WebM, writes the poster |

A frame depends only on its position `t` in the loop. There are no keyframes
and no random values. The result goes to
`Resources/Public/Media/AgentNexus/`. The accent colours follow
`nexus-tokens.css` of the `agent_nexus` extension; Poppy has none there and
uses cyan.

Check a few frames before a full render:

```bash
blender -b --factory-startup --python protocol_a2ui.py -- --out /tmp/a2ui --frames 0,60,92 --samples 20
```
