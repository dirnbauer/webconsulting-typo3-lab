"""A2UI: JSON shards fly into a validation frame and settle as frosted form blocks.

One grey shard is not in the catalogue. The frame turns it away.
"""
import os
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from common import *  # noqa: F403

COLOUR = ACCENTS["a2ui"]
# Form blocks: x, z, width, height, brightness of the settled block.
BLOCKS = [
    (-0.42, 1.12, 1.36, 0.26, 1.9),
    (0.0, 0.62, 2.2, 0.4, 0.35),
    (0.0, 0.1, 2.2, 0.4, 0.35),
    (-0.58, -0.42, 1.04, 0.4, 0.35),
    (0.58, -0.42, 1.04, 0.4, 0.35),
    (0.55, -1.02, 1.1, 0.42, 2.6),
]


def build():
    stage(COLOUR, floor=-1.95)
    move = camera((-1.0, -9.4, 0.9), (-0.42, 0, -0.05), lens=38)
    rgb, emerald = linear(COLOUR), linear(EMERALD)

    panel = empty((1.45, 0, 0))
    panel.rotation_euler.z = -0.2
    box((2.9, 0.14, 3.2), glass("#a78bfa", 0.3, 0.05, 1.15), (0, 0.22, 0.02), panel, 0.07)
    frame = glow(COLOUR, 2.6)
    # Corner brackets: the validation frame.
    for sx in (-1, 1):
        for sz in (-1, 1):
            x, z = sx * 1.78, 0.02 + sz * 1.88
            tube([Vector((x - sx * 0.62, -0.05, z)), Vector((x, -0.05, z)), Vector((x, -0.05, z - sz * 0.62))],
                 0.035, frame, panel, smooth=False)
    scan = box((3.3, 0.03, 0.02), glow("#ddd6fe", 6.0), (0, -0.2, 0), panel, 0.005)
    sheet = box((3.3, 0.01, 0.5), film(COLOUR, 0.16, 0.8), (0, -0.19, 0), panel, 0.004)
    badge = empty((1.14, -0.05, 1.3), panel)
    ring = glow(EMERALD, 3.0)
    torus(0.24, 0.028, ring, parent=badge, facing=True)
    tick(0.24, 0.032, ring, parent=badge)

    # The source: a pair of braces that the shards leave.
    braces = empty((-3.05, 0.2, 0.05))
    brace = glow("#c4b5fd", 2.4)
    text("{", 2.5, brace, (-0.95, 0, 0), braces, 0.04)
    text("}", 2.5, brace, (0.95, 0, 0), braces, 0.04)
    lines = []
    for i, (indent, key_w, value_w) in enumerate(((0, .34, .5), (.14, .28, .62), (.14, .4, .36), (.28, .3, .44), (.14, .46, .28), (0, .3, .4))):
        z = 0.72 - i * 0.29
        key = glow("#a78bfa", 2.2)
        value = glow("#e9d5ff", 1.6)
        lines.append((box((key_w, 0.06, 0.1), key, (-0.62 + indent + key_w / 2, 0, z), braces, 0.03), key,
                      box((value_w, 0.06, 0.1), value, (-0.55 + indent + key_w + value_w / 2, 0, z), braces, 0.03), value))

    blocks = []
    for i, (x, z, w, h, bright) in enumerate(BLOCKS):
        solid = glow(COLOUR, bright) if bright > 1 else glass("#c4b5fd", 0.18, bright, 1.2)
        block = box((w, 0.16, h), solid, parent=panel, bevel=0.06)
        trim = tube(rounded_rect(w, h, 0.09, -0.09), 0.011, glow("#ddd6fe", 2.0), block, cyclic=True)
        if bright < 1:
            box((w * 0.42, 0.02, 0.06), glow("#ede9fe", 1.6), (-w * 0.21, -0.1, 0), block, 0.01)
        blocks.append((block, solid, trim, bright))
    stray_glow = glow(SLATE, 1.4)
    stray = crystal(0.2, stray_glow, detail=1)

    def update(t):
        move(t)
        for i, (block, solid, trim, bright) in enumerate(blocks):
            x, z, w, h, _ = BLOCKS[i]
            begin = 0.03 + i * 0.05
            a = ease(t, begin, begin + 0.2)
            leave = ease(t, 0.84 + i * 0.008, 0.95 + i * 0.008)
            home = Vector((x, -0.05, z))
            source = Vector((-4.45, -0.1, 0.77 - i * 0.29))
            mid = source.lerp(home, 0.5) + Vector((0, -1.5, 0.5 * wave(i / 6)))
            block.location = bezier((source, mid, mid, home), a)
            turn = (1 - a) * math.pi
            block.rotation_euler = (turn, turn * 0.5 * (-1) ** i, 0)
            size = min(1, 6 * a) * (0.34 + 0.66 * a) * (1 - leave)
            scale(block, size)
            set_glow(solid, bright + 1.6 * window(t, begin + 0.13, begin + 0.2, begin + 0.21, begin + 0.33) * (0.5 if bright < 1 else 1))
        for i, (key, key_glow, value, value_glow) in enumerate(lines):
            used = window(t, 0.02 + i * 0.05, 0.08 + i * 0.05, 0.86, 0.97)
            set_glow(key_glow, 2.2 - 1.8 * used)
            set_glow(value_glow, 1.6 - 1.3 * used)
        braces.location.z = 0.05 + 0.05 * wave(t)

        # The scan line reads the panel once it is full, then the frame turns emerald.
        sweep = ease(t, 0.5, 0.68)
        shown = window(t, 0.48, 0.52, 0.66, 0.7)
        scan.location.z = 1.75 - 3.5 * sweep
        sheet.location.z = scan.location.z + 0.26
        scale(scan, shown)
        scale(sheet, shown)
        passed = window(t, 0.66, 0.72, 0.88, 0.97)
        set_glow(frame, 2.4 + 1.2 * passed, mix(rgb, emerald, passed))
        scale(badge, window(t, 0.67, 0.74, 0.87, 0.93))

        # The unknown component bounces off the left edge.
        fly, back = ease(t, 0.3, 0.44), ease(t, 0.44, 0.62)
        stray.location = Vector((-2.5 + 1.95 * fly - 0.8 * back, -0.9, -0.95 - 0.1 * fly - 0.75 * back * back))
        stray.rotation_euler = (TAU * t, TAU * t, 0)
        scale(stray, window(t, 0.28, 0.33, 0.52, 0.62))
        set_glow(stray_glow, 1.4 + 5 * window(t, 0.42, 0.44, 0.45, 0.52), mix(linear(SLATE), linear("#ef4444"), ease(t, 0.42, 0.45)))
    return update


main(build, (960, 540), poster=0.77)
