"""A2A: an Agent Card crosses first, then a task, then a verified artifact comes back."""
import os
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from common import *  # noqa: F403

COLOUR = ACCENTS["a2a"]
CLIENT = "#38bdf8"


def arch(s, height=1.0, depth=0.0):
    return Vector((-2.45 + 4.9 * s, depth, -0.55 + height * math.sin(math.pi * s)))


def build():
    stage(COLOUR, floor=-1.75)
    move = camera((0.7, -9.6, 1.9), (0, 0, -0.1), lens=40)

    nodes = []
    for x, colour in ((-3.05, CLIENT), (3.05, COLOUR)):
        shell = crystal(0.98, glass(colour, 0.04, 0.06, 1.3), (x, 0, 0.1), detail=1, bevel=0.025)
        heart_glow = glow(colour, 3.0)
        heart = octahedron(0.36, heart_glow, (x, 0, 0.1))
        prism(0.8, 0.16, satin(), (x, 0, -1.67), sides=64, upright=True, bevel=0.05)
        torus(0.8, 0.022, glow(colour, 3.0), (x, 0, -1.58))
        orbit = torus(1.25, 0.013, glow(colour, 1.8), (x, 0, 0.1))
        nodes.append((shell, heart, heart_glow, orbit, colour))

    # The bridge: a glass deck between two lit rails, with planks.
    for side in (-0.36, 0.36):
        tube([arch(i / 48, 0.62, side) + Vector((0, 0, -0.42)) for i in range(49)], 0.03, glow(COLOUR, 1.7))
    planks = []
    for i in range(1, 24):
        s = i / 24
        material = glass("#a7f3d0", 0.15, 0.1, 1.2)
        plank = box((0.15, 0.66, 0.05), material, arch(s, 0.62) + Vector((0, 0, -0.42)), bevel=0.02)
        plank.rotation_euler.y = -math.atan(0.62 * math.pi * math.cos(math.pi * s) / 4.9)
        planks.append((s, material))

    card = empty()
    box((0.98, 0.09, 0.62), glass("#6ee7b7", 0.12, 0.25, 1.2), parent=card, bevel=0.04)
    tube(rounded_rect(1.0, 0.64, 0.08, -0.05), 0.013, glow("#6ee7b7", 3.0), card, cyclic=True)
    lit = glow("#d1fae5", 2.6)
    octahedron(0.12, lit, (-0.28, -0.08, 0.02), card, 0.01)
    for z, w in ((0.13, 0.42), (0.0, 0.34), (-0.13, 0.24)):
        box((w, 0.03, 0.055), lit, (-0.04 + w / 2, -0.07, z), card, 0.01)

    task = empty()
    task_glow = glow(CLIENT, 3.2)
    box((0.34, 0.34, 0.34), task_glow, parent=task, bevel=0.05)
    box((0.56, 0.56, 0.56), glass("#bae6fd", 0.05, 0.05, 1.12), parent=task, bevel=0.06)

    artifact = empty()
    box((0.7, 0.1, 0.84), glass("#a7f3d0", 0.1, 0.3, 1.2), parent=artifact, bevel=0.05)
    tube(rounded_rect(0.72, 0.86, 0.09, -0.06), 0.014, glow(EMERALD, 3.4), artifact, cyclic=True)
    tick(0.42, 0.045, glow("#d1fae5", 4.0), (0, -0.1, 0.0), artifact)

    def update(t):
        move(t)
        read = window(t, 0.24, 0.3, 0.32, 0.42)
        work = window(t, 0.56, 0.62, 0.66, 0.74)
        done = window(t, 0.9, 0.95, 0.96, 1.0)
        for (shell, heart, heart_glow, orbit, colour), activity, direction in zip(nodes, (max(read, done), work), (1, -1)):
            shell.rotation_euler.z = direction * TAU * t / 5
            heart.rotation_euler.z = -direction * TAU * t / 4
            scale(heart, 1 + 0.35 * activity + 0.05 * wave(t, 2))
            set_glow(heart_glow, 2.6 + 4.0 * activity)
            orbit.rotation_euler = (0.35 + 0.2 * wave(t), 0.3 * wave(t, 1, 0.25), 0)

        # 1. The Agent Card travels from the site agent to the calling agent.
        a = ease(t, 0.03, 0.28)
        card.location = arch(1 - a, 1.35)
        card.rotation_euler = (0, 0, 0.35 * math.sin(math.pi * a) - 0.1)
        scale(card, window(t, 0.0, 0.07, 0.24, 0.31))
        # 2. The task crosses the bridge.
        b = ease(t, 0.34, 0.6)
        task.location = arch(b, 0.62)
        task.rotation_euler = (0, TAU / 4 * b, TAU / 4 * b)
        scale(task, window(t, 0.32, 0.38, 0.56, 0.62))
        # 3. The artifact comes back with a tick.
        c = ease(t, 0.68, 0.95)
        artifact.location = arch(1 - c, 1.3)
        artifact.rotation_euler = (0, 0, 0.3 - 0.45 * c)
        scale(artifact, window(t, 0.67, 0.74, 0.9, 0.97))
        for s, material in planks:
            near = math.exp(-((s - b) / 0.07) ** 2) * window(t, 0.33, 0.38, 0.56, 0.62)
            set_glow(material, 0.1 + 2.2 * near)
    return update


main(build, (960, 540), poster=0.81)
