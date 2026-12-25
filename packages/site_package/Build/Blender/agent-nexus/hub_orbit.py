"""Hub: a glass Nexus core with six protocol satellites, orbital rings and data arcs."""
import os
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from common import *  # noqa: F403

# Three satellites either side of the core, so none hides behind it: degrees on the orbit.
LABELS = [("a2ui", "A2UI", 142), ("agui", "AG-UI", 184), ("a2a", "A2A", 228),
          ("ucp", "UCP", 38), ("ap2", "AP2", -4), ("poppy", "Poppy", -48)]


def icon(key, colour, parent):
    """A small emblem per protocol, the same motif as its own loop."""
    lit = glow(colour, 3.2)
    if key == "a2ui":
        for z, w in ((0.17, 0.42), (0.0, 0.42), (-0.17, 0.24)):
            box((w, 0.05, 0.1), lit, ((w - 0.42) / 2, 0, z), parent, 0.02)
    elif key == "agui":
        path = [Vector((x / 12 * 0.27, 0, 0.13 * math.sin(x / 12 * math.pi))) for x in range(-12, 13)]
        tube(path, 0.025, lit, parent)
        for i in (0, 12, 24):
            sphere(0.065, lit, path[i], parent)
    elif key == "a2a":
        for x in (-0.18, 0.18):
            octahedron(0.13, lit, (x, 0, -0.04), parent, 0.01)
        tube([Vector((0.18 * math.cos(a / 12 * math.pi), 0, 0.09 + 0.13 * math.sin(a / 12 * math.pi)))
              for a in range(13)], 0.02, lit, parent)
    elif key == "ucp":
        tube([Vector(p) for p in ((-0.24, 0, 0.08), (-0.17, 0, -0.17), (0.17, 0, -0.17), (0.24, 0, 0.08))],
             0.028, lit, parent, smooth=False)
        for x, z in ((-0.09, -0.03), (0.09, -0.03), (0.0, 0.16)):
            box((0.13, 0.08, 0.13), lit, (x, 0, z), parent, 0.02)
    elif key == "ap2":
        for x in (-0.09, 0.09):
            torus(0.15, 0.026, lit, (x, 0, 0), parent, facing=True)
    else:
        torus(0.22, 0.024, lit, (0, 0, 0), parent, facing=True)
        prism(0.12, 0.08, lit, (0, 0, -0.02), parent, bevel=0.01)


def build():
    stage(INDIGO, floor=-1.75)
    move = camera((0, -10.6, 3.5), (0, 0, -0.05), lens=41, sway=0.3)

    core = crystal(0.98, glass("#8f97ff", 0.03, 0.05, 1.32), detail=2, bevel=0.012)
    heart = crystal(0.42, glow(INDIGO, 5.0), detail=1, bevel=0.02)
    halo = torus(1.28, 0.016, glow("#a5b4fc", 2.4))
    prism(0.85, 0.12, satin(), (0, 0, -1.67), sides=64, upright=True, bevel=0.04)
    torus(0.85, 0.018, glow(INDIGO, 3.0), (0, 0, -1.6))

    rings = []
    for radius, tilt, roll, beads in ((2.05, 0.42, 0.25, 6), (2.65, -0.3, -0.2, 8), (3.1, 0.12, 0.0, 12)):
        group = empty()
        group.rotation_euler = (tilt, roll, 0)
        torus(radius, 0.012, glow("#818cf8", 0.9), parent=group)
        band = torus(radius, 0.09, film("#818cf8", 0.10, 0.15), parent=group)
        band.scale.z = 0.12
        spin = empty(parent=group)
        for i in range(beads):
            angle = TAU * i / beads
            sphere(0.035, glow("#c7d2fe", 4.0), (radius * math.cos(angle), radius * math.sin(angle), 0), spin)
        rings.append((spin, TAU / beads))

    satellites = []
    for index, (key, label, degrees) in enumerate(LABELS):
        colour = ACCENTS[key]
        group = empty()
        box((0.86, 0.2, 0.86), glass(colour, 0.14, 0.10, 1.2), (0, 0.06, 0), group, 0.09)
        tube(rounded_rect(0.88, 0.88, 0.14), 0.014, glow(colour, 2.6), group, cyclic=True)
        emblem = empty((0, -0.12, 0), group)
        icon(key, colour, emblem)
        text(label, 0.27, glow(WHITE, 1.5), (0, -0.05, -0.64), group)
        arc = tube([Vector()] * 33, 0.013, glow(colour, 1.6))
        pulses = [sphere(0.05, glow(colour, 7.0)) for _ in range(3)]
        satellites.append((group, arc, pulses, math.radians(degrees)))

    def update(t):
        move(t)
        core.rotation_euler.z = TAU * t / 5  # a fifth of a turn: an icosphere repeats every 72 degrees
        pulse = 0.5 + 0.5 * wave(t, 2)
        scale(heart, 0.92 + 0.12 * pulse)
        heart.rotation_euler.z = -TAU * t / 5
        set_glow(heart.data.materials[0], 1.8 + 1.4 * pulse)
        halo.rotation_euler = (0.25 * wave(t), 0.25 * wave(t, 1, 0.25), 0)
        for number, (spin, step) in enumerate(rings):
            spin.rotation_euler.z = step * t * (1 if number % 2 else -1)
        for index, (group, arc, pulses, angle) in enumerate(satellites):
            a = angle + 0.09 * wave(t, 1, index / 6)
            position = Vector((4.0 * math.cos(a), 1.9 * math.sin(a),
                               0.2 + 1.5 * math.sin(a) + 0.08 * wave(t, 1, index * 0.31)))
            group.location = position
            group.rotation_euler = (-0.18, 0, 0.16 * wave(t, 1, index / 6) - position.x * 0.05)
            start = position.normalized() * 0.95
            end = position - (position - start).normalized() * 0.5
            lift = Vector((0, 0, 0.75))
            points = (start, start.lerp(end, 0.3) + lift, start.lerp(end, 0.7) + lift, end)
            tube_points(arc, [bezier(points, i / 32) for i in range(33)])
            for number, bead in enumerate(pulses):
                s = (number / 3 + t * 2 / 3 + index * 0.11) % 1.0
                if index % 2:
                    s = 1 - s
                bead.location = bezier(points, s)
                scale(bead, min(1.0, 6 * min(s, 1 - s)))
    return update


main(build, (1280, 720), poster=0.5)
