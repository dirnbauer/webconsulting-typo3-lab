"""Where the films' raw records and review notes are kept: outside the public lab.

The raw output of the runs (footage/<film>/raw/ before) and the review notes (reviews/ before) hold run logs,
local paths and review notes that are not for publication. They live in a private repository beside the lab,
LAB_INTERNAL_DIR (default: the sibling folder ../webconsulting-typo3-lab-internal of the lab root), as
film/footage/<film>/raw/ and film/reviews/<film>/, the same rule as lib/capture.mjs's internal().

    raw("skills-accessibility")       -> <internal>/film/footage/skills-accessibility/raw
    internal("film", "reviews", id)   -> <internal>/film/reviews/<id>

Both stop with one sentence when the private repository is not there.
"""

from __future__ import annotations

import os
import sys
from pathlib import Path

LAB = Path(__file__).resolve().parents[6]
INTERNAL = Path(os.environ.get("LAB_INTERNAL_DIR") or LAB.parent / "webconsulting-typo3-lab-internal").resolve()


def internal(*parts: str) -> Path:
    if not INTERNAL.is_dir():
        sys.exit(f"The film's raw records and review notes are kept outside the public lab; set LAB_INTERNAL_DIR to that folder (looked for {INTERNAL}).")
    return INTERNAL.joinpath(*parts)


def raw(film: str) -> Path:
    return internal("film", "footage", film, "raw")
