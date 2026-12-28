#!/usr/bin/env bash
# Renders the Agent Nexus loops with Blender 5.3 and encodes them for the site.
#
#   ./render.sh                 all seven loops
#   ./render.sh a2ui hub        only these
#   ENCODE_ONLY=1 ./render.sh   encode the frames of the last render again
#
# Frames go to $FRAMES (default: a folder below $TMPDIR), never into the repository.
set -euo pipefail

here="$(cd "$(dirname "$0")" && pwd)"
out="$(cd "${here}/../../.." && pwd)/Resources/Public/Media/AgentNexus"
frames="${FRAMES:-${TMPDIR:-/tmp}/agent-nexus-frames}"
blender="${BLENDER:-$(command -v blender || echo /Applications/Blender.app/Contents/MacOS/Blender)}"
samples="${SAMPLES:-48}"
fps=24

[ "$#" -gt 0 ] || set -- hub a2ui agui a2a ucp ap2 poppy
mkdir -p "${out}"

for name in "$@"; do
    case "${name}" in
        hub) scene=hub_orbit target=agent-nexus-hub ;;
        a2ui|agui|a2a|ucp|ap2|poppy) scene="protocol_${name}" target="protocol-${name}" ;;
        *) echo "Unknown loop: ${name}" >&2; exit 2 ;;
    esac
    dir="${frames}/${name}"

    if [ -z "${ENCODE_ONLY:-}" ]; then
        mkdir -p "${dir}"
        rm -f "${dir}"/*.png
        "${blender}" -b --factory-startup --python-exit-code 1 --python "${here}/${scene}.py" \
            -- --out "${dir}" --samples "${samples}" >"${dir}/render.log" 2>&1 \
            || { tail -30 "${dir}/render.log" >&2; exit 1; }
    fi

    input=(-hide_banner -loglevel error -y -framerate "${fps}" -i "${dir}/%04d.png")
    colour=(-vf "scale=out_color_matrix=bt709:out_range=tv,format=yuv420p" -colorspace bt709 -color_primaries bt709 -color_trc bt709)
    ffmpeg "${input[@]}" "${colour[@]}" -c:v libx264 -preset veryslow -crf 22 -movflags +faststart -an "${out}/${target}.mp4"
    ffmpeg "${input[@]}" "${colour[@]}" -c:v libvpx-vp9 -crf 32 -b:v 0 -row-mt 1 -deadline good -cpu-used 1 -an "${out}/${target}.webm"
    "${blender}" -b --factory-startup --python-exit-code 1 --python "${here}/poster.py" \
        -- "${dir}/$(cat "${dir}/poster.txt").png" "${out}/${target}.webp" >/dev/null
    ls -l "${out}/${target}".*
done
