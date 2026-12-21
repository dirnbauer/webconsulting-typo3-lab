"""Rebuild the four interactive upgrade workflows with Archify's native quality gates."""
from pathlib import Path
import os
import subprocess
import tempfile

HERE = Path(__file__).resolve().parent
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


if __name__ == '__main__':
    # Keep the documented command, with the same renderer as the other workflows.
    subprocess.run(["node", str(HERE.parent / "workflow.mjs")], check=True)
