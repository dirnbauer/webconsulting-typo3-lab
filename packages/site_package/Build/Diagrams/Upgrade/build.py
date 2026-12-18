"""Rebuild the four interactive upgrade workflows with Archify's native quality gates."""
from pathlib import Path
import os
import subprocess
import tempfile

HERE = Path(__file__).resolve().parent
OUTPUT = HERE.parents[2] / "Resources/Public/Diagrams"
VERSION = "3.3.5"
REVISION = "9045d28304f325409b5170198633bb653fc203b9"


def archify_cli():
    if "ARCHIFY_CLI" in os.environ:
        return Path(os.environ["ARCHIFY_CLI"]).expanduser().resolve(strict=True)

    # Keep this build independent of the version used by Agent Nexus.
    cache = Path(os.getenv("XDG_CACHE_HOME", Path.home() / ".cache")) / "typo3-lab/archify"
    checkout = cache / REVISION
    if not checkout.exists():
        cache.mkdir(parents=True, exist_ok=True)
        with tempfile.TemporaryDirectory(dir=cache) as staging:
            subprocess.run(["git", "clone", "--depth=1", "--branch", f"v{VERSION}",
                            "https://github.com/tt-a1i/archify.git", staging], check=True)
            Path(staging).rename(checkout)
    if subprocess.check_output(["git", "-C", checkout, "rev-parse", "HEAD"], text=True).strip() != REVISION:
        raise ValueError(f"Unexpected Archify revision in {checkout}")
    return checkout / "archify/bin/archify.mjs"


def publish(rendered, target):
    # Archify uses a static image role on an SVG with focusable buttons.
    # An accessible group preserves both the canvas label and individual controls.
    source = rendered.read_text()
    if f'<meta name="generator" content="archify {VERSION}">' not in source:
        raise ValueError(f"Expected Archify {VERSION} for {rendered.name}")
    if 'id="archify-software-notices"' not in source:
        raise ValueError(f"Missing Archify notices in {rendered.name}")
    marker = 'data-layout-contract="readable-v2" role='
    source = source.replace(marker + '"img"', marker + '"group"', 1)
    if marker + '"group"' not in source:
        raise ValueError(f"Check interactive canvas semantics for {rendered.name}")
    target.write_text("\n".join(line.rstrip() for line in source.splitlines()) + "\n")


if __name__ == '__main__':
    archify = archify_cli()
    with tempfile.TemporaryDirectory() as work:
        for locale in ("en", "de", "zh", "hu"):
            rendered = Path(work) / f"typo3-upgrade-{locale}.html"
            subprocess.run(["node", str(archify), "finalize", "workflow", str(HERE / f"{locale}.json"),
                            str(rendered), "--quality", "showcase", "--json"], check=True)
            publish(rendered, OUTPUT / rendered.name)
