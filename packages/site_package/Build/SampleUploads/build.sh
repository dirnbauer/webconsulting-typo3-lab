#!/usr/bin/env bash
# Builds the sample upload documents: five PDFs from the HTML files in this folder
# and two pictures. Everything in them is fictional. Run on the host:
#
#   packages/site_package/Build/SampleUploads/build.sh
#
# Needs a Chromium (Playwright's headless shell, or CHROMIUM=/path/to/binary),
# Python 3 with Pillow, and exiftool.
set -euo pipefail

here="$(cd "$(dirname "$0")" && pwd)"
out="$here/../../Resources/Private/Fixtures/SampleUploads"
mkdir -p "$out"

chromium="${CHROMIUM:-}"
if [[ -z "$chromium" ]]; then
    chromium="$(ls -d "$HOME"/Library/Caches/ms-playwright/chromium_headless_shell-*/chrome-headless-shell-*/chrome-headless-shell 2>/dev/null | sort | tail -n 1 || true)"
fi
[[ -x "$chromium" ]] || { echo "No Chromium found. Set CHROMIUM=/path/to/binary." >&2; exit 1; }

profile="$(mktemp -d)"
trap 'rm -rf "$profile"' EXIT

for name in sample-order-confirmation sample-utility-bill sample-invoice sample-annual-statement sample-ticket; do
    "$chromium" --headless --disable-gpu --no-pdf-header-footer --user-data-dir="$profile" \
        --print-to-pdf="$out/$name.pdf" "file://$here/$name.html" >/dev/null 2>&1
    # Keep the title; drop the tool names and dates the browser writes.
    exiftool -q -overwrite_original -Creator= -Producer= -CreateDate= -ModifyDate= "$out/$name.pdf"
    echo "$name.pdf"
done

python3 "$here/make-images.py" "$out"
exiftool -q -overwrite_original -all= "$out/sample-screenshot.png" "$out/sample-image.png"
echo "sample-screenshot.png"
echo "sample-image.png"
