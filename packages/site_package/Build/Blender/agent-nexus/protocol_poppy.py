"""Poppy: a personal-agent prism passes the handshake ring and lights published knowledge plates."""
import os
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from common import *  # noqa: F403

COLOUR = ACCENTS["poppy"]
PLATES = [(2.0, 1.12, 0.25), (3.35, 0.42, -0.1), (2.0, -0.32, -0.45), (3.35, -1.02, -0.6)]


def build():
    stage(COLOUR, floor=-1.95)
    move = camera((-0.7, -9.6, 1.5), (0.1, 0, -0.1), lens=41)
    cyan, emerald, slate = linear(COLOUR), linear(EMERALD), linear("#64748b")

    agent = empty()
    prism(0.62, 0.62, glass("#67e8f9", 0.03, 0.12, 1.3), parent=agent, bevel=0.05)
    heart = glow(COLOUR, 4.0)
    sphere(0.17, heart, (0, 0, -0.04), agent)

    # Handshake ring: two half arcs that close when the identity is verified.
    ring = empty((-0.75, 0, 0))
    ring.rotation_euler.z = 0.62
    arc_glow = glow(COLOUR, 3.0)
    halves = []
    for side in (-1, 1):
        half = empty(parent=ring)
        path = [Vector((side * 1.22 * math.sin(math.pi * (0.03 + 0.94 * i / 40)), 0, 1.22 * math.cos(math.pi * (0.03 + 0.94 * i / 40))))
                for i in range(41)]
        tube(path, 0.09, glass("#a5f3fc", 0.08, 0.25, 1.2), half)
        tube([p * 0.87 for p in path], 0.022, arc_glow, half)
        for end in (path[0], path[-1]):
            sphere(0.13, arc_glow, end, half)
        halves.append((half, side))
    gate_film = film(COLOUR, 0.12, 0.5)
    prism(1.05, 0.015, gate_film, parent=ring, sides=64, bevel=0.0)
    prism(0.9, 0.14, satin(), (-0.75, 0, -1.88), sides=64, upright=True, bevel=0.05)
    torus(0.9, 0.02, arc_glow, (-0.75, 0, -1.8))

    plates = []
    for i, (x, z, y) in enumerate(PLATES):
        group = empty((x, y + 0.5, z))
        group.rotation_euler.z = -0.32
        slab = glass("#a5f3fc", 0.16, 0.05, 1.2)
        box((1.16, 0.09, 0.62), slab, parent=group, bevel=0.04)
        trim = glow(COLOUR, 0.6)
        tube(rounded_rect(1.18, 0.64, 0.08, -0.05), 0.013, trim, group, cyclic=True)
        ink = glow("#cffafe", 0.5)
        for zz, w in ((0.15, 0.62), (0.02, 0.86), (-0.11, 0.7)):
            box((w, 0.03, 0.05), ink, (-0.46 + w / 2, -0.07, zz), group, 0.01)
        source = glow(AMBER, 0.0)
        dot = sphere(0.065, source, (0.46, -0.1, 0.17), group)
        beam_material = film(COLOUR, 0.0, 3.0)
        beam = tube([Vector(), Vector((1, 0, 0))], 0.022, beam_material, smooth=False)
        bead = sphere(0.06, glow(AMBER, 6.0))
        plates.append((group, slab, trim, ink, source, dot, beam, beam_material, bead))

    def update(t):
        move(t)
        # In from the left, through the ring, home to its stop; then it leaves to the front.
        approach = ease(t, 0.0, 0.2)
        through = ease(t, 0.3, 0.46)
        agent.location = Vector((-3.75 + 1.45 * approach + 2.55 * through, -0.35 * math.sin(math.pi * through) * 0.4,
                                 0.06 * wave(t, 2)))
        agent.rotation_euler = (0, 0.12 * wave(t, 1), -0.45 + 0.5 * through)
        scale(agent, window(t, 0.0, 0.1, 0.9, 0.99))
        set_glow(heart, 3.0 + 2.0 * window(t, 0.2, 0.28, 0.4, 0.5))

        closed = window(t, 0.12, 0.28, 0.9, 1.0)
        verified = window(t, 0.26, 0.32, 0.88, 0.98)
        for half, side in halves:
            half.location.x = side * 0.3 * (1 - closed)
            half.rotation_euler.y = side * 0.35 * (1 - closed)
        set_glow(arc_glow, 2.4 + 3.0 * window(t, 0.26, 0.3, 0.32, 0.44), mix(cyan, emerald, verified))
        set_glow(gate_film, 0.5 + 1.2 * window(t, 0.24, 0.3, 0.32, 0.44), mix(cyan, emerald, verified), 0.05 + 0.12 * closed)

        origin = Vector((0.42, 0, 0.06 * wave(t, 2)))
        for i, (group, slab, trim, ink, source, dot, beam, beam_material, bead) in enumerate(plates):
            begin = 0.46 + i * 0.07
            lit = window(t, begin + 0.05, begin + 0.12, 0.88, 0.97)
            reach = ease(t, begin, begin + 0.08)
            group.location.z = PLATES[i][1] + 0.04 * wave(t, 1, i * 0.23)
            target = group.location + Vector((-0.56, -0.05, 0))
            tube_points(beam, [origin, origin.lerp(target, max(reach, 0.001))])
            shown = window(t, begin, begin + 0.03, 0.86, 0.93)
            beam.hide_render = shown < 0.01
            set_glow(beam_material, 3.0, alpha=0.6 * shown)
            set_glow(slab, 0.05 + 0.4 * lit)
            set_glow(trim, 0.6 + 2.6 * lit)
            set_glow(ink, 0.4 + 2.2 * lit)
            set_glow(source, 5.0 * lit)
            scale(dot, 0.4 + 0.6 * lit)
            # The citation: a bead that carries the source back to the agent.
            back = ease(t, begin + 0.13, begin + 0.27)
            bead.location = target.lerp(origin, back)
            scale(bead, window(t, begin + 0.12, begin + 0.15, begin + 0.24, begin + 0.27))
    return update


main(build, (960, 540), poster=0.74)
