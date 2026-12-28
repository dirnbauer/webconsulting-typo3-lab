"""AG-UI: typed events run along a curved rail; the tool call waits at the approval gate."""
import os
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from common import *  # noqa: F403

COLOUR = ACCENTS["agui"]
SLOTS = 12          # events on the rail
GATE = 0.56         # gate position along the rail
STOP = 0.515        # where the tool call waits


def rail(s):
    x = -6.2 + 12.4 * s
    return Vector((x, -0.9 * math.sin(x * 0.62) + 0.3, 0.55 * math.sin(x * 0.42 + 0.4) - 0.35))


def build():
    stage(COLOUR, floor=-1.85)
    move = camera((-0.9, -9.6, 2.5), (0.05, 0, 0.12), lens=42)
    blue, emerald, amber = linear(COLOUR), linear(EMERALD), linear(AMBER)

    points = [rail(i / 90) for i in range(91)]
    tube(points, 0.17, glass("#93c5fd", 0.05, 0.04, 1.15))
    for side in (-0.27, 0.27):
        tube([p + Vector((0, side, -0.2)) for p in points], 0.022, glow(COLOUR, 1.7))
    for i in range(3, 88, 6):
        box((0.05, 0.62, 0.05), satin(), points[i] + Vector((0, 0, -0.22)), bevel=0.015)

    # Gate: a glass ring around the rail with a translucent pane and a person above it.
    gate = empty(rail(GATE))
    gate.rotation_euler.z = 0.42
    body = glass("#bfdbfe", 0.12, 0.1, 1.25)
    ring = torus(1.02, 0.1, body, parent=gate)
    ring.rotation_euler = (0, math.pi / 2, 0)
    light = glow(AMBER, 3.0)
    inner = torus(0.86, 0.03, light, parent=gate)
    inner.rotation_euler = (0, math.pi / 2, 0)
    pane_material = film(AMBER, 0.2, 0.5)
    pane = prism(0.84, 0.02, pane_material, parent=gate, sides=64, upright=True, bevel=0.0)
    pane.rotation_euler = (0, math.pi / 2, 0)
    person = empty((0, 0, 1.62), gate)
    person.rotation_euler.z = -0.42
    sphere(0.17, light, (0, 0, 0.23), person)
    shoulders = sphere(0.3, light, (0, 0, -0.16), person)
    shoulders.scale = (1, 0.6, 0.62)
    approved = glow(EMERALD, 4.0)
    mark = tick(0.42, 0.045, approved, (0.68, -0.05, 0.08), person)

    # Three event types repeat along the rail: text, reasoning, tool call.
    events = []
    for i in range(SLOTS):
        kind = i % 3
        if kind == 0:
            material = glow("#60a5fa", 3.4)
            event = sphere(0.2, material)
        elif kind == 1:
            material = glow("#a5b4fc", 3.0)
            event = octahedron(0.23, material)
        else:
            material = glow(AMBER, 3.4)
            event = box((0.36, 0.36, 0.36), material, bevel=0.06)
        events.append((event, kind, material))

    def update(t):
        move(t)
        # One loop moves every event three slots on. The tool call stops at the
        # gate, and everything behind it waits, as the run does.
        travel = 3 * (0.5 * ease(t, 0.0, 0.34) + 0.5 * ease(t, 0.62, 1.0))
        clear = window(t, 0.5, 0.58, 0.84, 0.97)
        first = STOP - 1.5 / SLOTS
        for i, (event, kind, material) in enumerate(events):
            offset = ((i - 2 + travel) / SLOTS + first) % 1.0
            event.location = rail(offset)
            event.rotation_euler = (0, 0, TAU * t if kind == 1 else 0.3)
            scale(event, min(1.0, 10 * min(offset, 1 - offset)))
            if kind == 2:
                done = ease(offset, GATE, GATE + 0.05)
                here = clear if abs(offset - STOP) < 0.03 else 0
                set_glow(material, 3.4 + 0.8 * wave(t, 4) * (1 - done) * (1 - here), mix(amber, emerald, max(done, here)))
        colour = mix(amber, emerald, clear)
        set_glow(light, 3.0 + 1.0 * wave(t, 4) * (1 - clear) + 1.5 * clear, colour)
        set_glow(pane_material, 0.5 + 0.3 * clear, colour, 0.22 - 0.14 * clear)
        set_glow(body, 0.1 + 0.25 * clear, mix(blue, emerald, clear))
        scale(mark, window(t, 0.5, 0.57, 0.84, 0.95))
    return update


main(build, (960, 540), poster=0.6)
