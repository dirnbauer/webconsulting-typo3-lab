"""AP2: a user mandate ring and an agent key ring turn into line and seal the payment vault."""
import os
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from common import *  # noqa: F403

COLOUR = ACCENTS["ap2"]
AGENT = "#818cf8"


def signature(count, seed):
    """Tick lengths that look like a fingerprint; fixed, so every render matches."""
    return [0.5 + 0.5 * math.sin(seed + i * 2.399) * math.cos(seed * 1.7 + i * 1.13) for i in range(count)]


def key_ring(colour, radius, seed):
    group = empty()
    torus(radius, 0.075, glass(colour, 0.08, 0.35, 1.25), parent=group, facing=True)
    lit = glow(colour, 2.8)
    torus(radius - 0.14, 0.014, lit, parent=group, facing=True)
    torus(radius + 0.14, 0.014, lit, parent=group, facing=True)
    for i, length in enumerate(signature(60, seed)):
        angle = TAU * i / 60
        height = 0.07 + 0.17 * length
        spoke = box((0.028, 0.05, height), lit, parent=group, bevel=0.008)
        spoke.location = ((radius + 0.2 + height / 2) * math.sin(angle), 0, (radius + 0.2 + height / 2) * math.cos(angle))
        spoke.rotation_euler.y = angle
    return group, lit


def build():
    stage(COLOUR, floor=-2.15)
    move = camera((0.9, -10.2, 1.5), (0, 0, -0.02), lens=46)
    rose, indigo, emerald = linear(COLOUR), linear(AGENT), linear(EMERALD)

    vault = empty()
    box((1.16, 1.16, 1.16), glass("#fda4af", 0.05, 0.06, 1.2), parent=vault, bevel=0.14)
    core_glow = glow(COLOUR, 2.6)
    core = box((0.6, 0.6, 0.6), core_glow, parent=vault, bevel=0.09)
    for sx in (-1, 1):
        for sy in (-1, 1):
            for sz in (-1, 1):
                sphere(0.075, satin("#94a3b8", 0.2, 1.0), (sx * 0.56, sy * 0.56, sz * 0.56), vault)
    seal = empty((0, -1.0, 0))
    seal_glow = glow(EMERALD, 3.6)
    torus(0.42, 0.036, seal_glow, parent=seal, facing=True)
    prism(0.4, 0.03, film("#022c22", 0.75, 0.0), (0, 0.03, 0), seal, sides=64, bevel=0.0)
    tick(0.42, 0.055, seal_glow, (0, -0.03, 0), seal)

    user, user_glow = key_ring(COLOUR, 1.42, 1.0)
    agent, agent_glow = key_ring(AGENT, 1.42, 4.0)
    wave_ring_glow = film(EMERALD, 0.5, 2.0)
    wave_ring = torus(1.0, 0.018, wave_ring_glow, facing=True)
    prism(1.0, 0.14, satin(), (0, 0, -2.08), sides=64, upright=True, bevel=0.05)
    base_glow = glow(COLOUR, 2.6)
    torus(1.0, 0.022, base_glow, (0, 0, -2.0))

    def update(t):
        move(t)
        # Apart and tilted, then linked around the vault, then apart again.
        together = window(t, 0.12, 0.46, 0.84, 1.0)
        verified = window(t, 0.47, 0.54, 0.82, 0.94)
        spin = TAU * ease(t, 0.0, 0.5)
        apart = 0.42 + 1.3 * (1 - together)
        for group, side in ((user, -1), (agent, 1)):
            group.location = (side * apart, 0, 0)
            # Linked like a chain: one ring turns aside, the other leans through it.
            facing = Matrix.Rotation(side * (0.5 if side < 0 else 0.5 - 0.2 * together), 3, "Z")
            lean = Matrix.Rotation((0.62 if side > 0 else -0.3) * together, 3, "X")
            roll = Matrix.Rotation(side * spin, 3, "Y")
            group.rotation_euler = (facing @ lean @ roll).to_euler()
        flash = window(t, 0.45, 0.5, 0.51, 0.64)
        set_glow(user_glow, 2.6 + 2.5 * flash, mix(rose, emerald, verified))
        set_glow(agent_glow, 2.6 + 2.5 * flash, mix(indigo, emerald, verified))
        set_glow(core_glow, 1.6 + 0.4 * wave(t, 2) + 2.5 * flash, mix(rose, emerald, verified))
        set_glow(base_glow, 2.6, mix(rose, emerald, verified))
        vault.rotation_euler.z = 0.4 + TAU / 4 * ease(t, 0.0, 1.0)
        core.rotation_euler.z = -TAU / 4 * t
        scale(seal, window(t, 0.48, 0.56, 0.82, 0.91))
        burst = ease(t, 0.47, 0.72)
        scale(wave_ring, 0.0 if t < 0.47 or t > 0.72 else 0.9 + 2.0 * burst)
        set_glow(wave_ring_glow, 2.5 * (1 - burst), alpha=0.6 * (1 - burst))
    return update


main(build, (960, 540), poster=0.68)
