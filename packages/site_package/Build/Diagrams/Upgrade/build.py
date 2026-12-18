"""Rebuild the four interactive upgrade workflows with Archify's native quality gates."""
from pathlib import Path
import os
import subprocess
import tempfile

HERE = Path(__file__).resolve().parent
LAB = HERE.parents[4]
OUTPUT = HERE.parents[2] / "Resources/Public/Diagrams"
ARCHIFY = Path(os.environ.get("ARCHIFY_CLI", LAB / "packages/agent_nexus/Build/.archify/archify/bin/archify.mjs"))


def publish(rendered, target):
    # Archify 3.2 uses a static image role on an SVG with focusable buttons.
    # An accessible group preserves both the canvas label and individual controls.
    source = rendered.read_text()
    marker = 'data-layout-contract="readable-v2" role='
    source = source.replace(marker + '"img"', marker + '"group"', 1)
    if marker + '"group"' not in source:
        raise ValueError(f"Check interactive canvas semantics for {rendered.name}")
    target.write_text("\n".join(line.rstrip() for line in source.splitlines()) + "\n")


if __name__ == '__main__':
    with tempfile.TemporaryDirectory() as work:
        for locale in ("en", "de", "zh", "hu"):
            rendered = Path(work) / f"typo3-upgrade-{locale}.html"
            subprocess.run(["node", str(ARCHIFY), "finalize", "workflow", str(HERE / f"{locale}.json"),
                            str(rendered), "--quality", "showcase", "--json"], check=True)
            publish(rendered, OUTPUT / rendered.name)
