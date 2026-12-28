"""UCP: priced catalogue prisms slot into a glass cart, then the approval halo locks it."""
import os
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from common import *  # noqa: F403

COLOUR = ACCENTS["ucp"]
ITEMS = [("49", "#fbbf24", 6), ("120", "#fb923c", 4), ("18", "#fde047", 3)]


def build():
    stage(COLOUR, floor=-1.7)
    move = camera((0.5, -9.3, 2.7), (0.1, 0, 0.1), lens=39)
    amber, emerald = linear(COLOUR), linear(EMERALD)

    # Catalogue shelf on the left, cart on the right.
    shelf = empty((-2.65, 0.3, 0))
    box((2.7, 0.9, 0.09), glass("#fcd34d", 0.12, 0.08, 1.2), (0, 0, -0.62), shelf, 0.04)
    tube(rounded_rect(2.7, 0.09, 0.04, -0.46), 0.014, glow(COLOUR, 2.0), shelf, cyclic=True).location.z = -0.62
    for x in (-1.1, 1.1):
        prism(0.045, 1.0, satin(), (x, 0, -1.17), shelf, sides=24, upright=True, bevel=0.01)

    cart = empty((2.15, 0, -0.62))
    clear = glass("#fde68a", 0.05, 0.06, 1.18)
    box((3.1, 1.5, 0.1), clear, (0, 0, -0.42), cart, 0.04)
    for y in (-0.75, 0.75):
        box((3.1, 0.06, 0.62), clear, (0, y, -0.1), cart, 0.025)
    for x in (-1.55, 1.55):
        box((0.06, 1.5, 0.62), clear, (x, 0, -0.1), cart, 0.025)
    edge = glow(COLOUR, 2.4)
    rim = [Vector((p.x, p.z, 0.22)) for p in rounded_rect(3.14, 1.56, 0.1)]
    tube(rim, 0.026, edge, cart, cyclic=True)
    for x in (-0.95, 0.0, 0.95):
        slot = torus(0.38, 0.016, glow(COLOUR, 1.4), (x, 0, -0.35), cart)
        slot.scale.z = 0.5
    for x in (-1.1, 1.1):
        for y in (-0.55, 0.55):
            sphere(0.1, satin(), (x, y, -0.58), cart)

    halo = empty()
    halo_glow = glow(AMBER, 3.2)
    ring = torus(1.35, 0.045, halo_glow, parent=halo)
    ring.scale = (1.28, 0.75, 1)
    lock = empty((0, -0.1, 0.62), halo)
    box((0.5, 0.18, 0.4), halo_glow, (0, 0, 0), lock, 0.06)
    shackle = tube([Vector((-0.15, 0, 0.0))] + [Vector((0.15 * math.cos(math.pi - i / 16 * math.pi), 0, 0.2 + 0.17 * math.sin(i / 16 * math.pi)))
                    for i in range(17)] + [Vector((0.15, 0, 0.0))], 0.04, halo_glow, lock)
    mark = tick(0.22, 0.026, glow("#052e1c", 0.0), (0, -0.11, 0), lock)

    products, ghosts = [], []
    for i, (price, colour, sides) in enumerate(ITEMS):
        x = -3.5 + i * 0.86
        for group in (empty(), empty()):
            body = glow(colour, 0.9)
            shader = shader_of(body)
            shader.inputs["Base Color"].default_value = (*linear(colour), 1)
            shader.inputs["Roughness"].default_value = 0.15
            shader.inputs["Coat Weight"].default_value = 0.8
            solid = prism(0.33, 0.62, body, parent=group, sides=sides, upright=True, bevel=0.05)
            solid.rotation_euler.z = math.pi / 4 if sides == 4 else (math.pi / 6 if sides == 6 else 0)
            tag = empty((0, -0.42, 0.66), group)
            box((0.62, 0.05, 0.3), satin("#1f2937", 0.3, 0.2), parent=tag, bevel=0.06)
            tube(rounded_rect(0.62, 0.3, 0.07, -0.03), 0.01, glow(colour, 2.4), tag, cyclic=True)
            text(price, 0.23, glow("#fef3c7", 2.2), (0, -0.04, 0), tag)
            if group is not None and len(products) == i:
                products.append((group, solid, Vector((x, 0.3, -0.24))))
            else:
                ghosts.append((group, solid, Vector((x, 0.3, -0.24))))

    def update(t):
        move(t)
        for i, (group, solid, home) in enumerate(products):
            begin = 0.05 + i * 0.12
            a = ease(t, begin, begin + 0.24)
            target = Vector((2.15 + (i - 1) * 0.95, 0, -0.66))
            middle = home.lerp(target, 0.5) + Vector((0, -0.5, 2.7))
            group.location = bezier((home, middle, middle, target), a)
            group.rotation_euler.z = 0.0
            solid.rotation_euler.z = (math.pi / 4 if ITEMS[i][2] == 4 else (math.pi / 6 if ITEMS[i][2] == 6 else 0)) + TAU * a
            scale(group, 1 - ease(t, 0.86, 0.94))
        # The shelf refills from the catalogue while the cart empties.
        for i, (group, solid, home) in enumerate(ghosts):
            group.location = home
            scale(group, ease(t, 0.86 + i * 0.03, 0.94 + i * 0.03))

        down = window(t, 0.44, 0.58, 0.84, 0.96)
        passed = window(t, 0.6, 0.66, 0.84, 0.92)
        halo.location = Vector((2.15, 0, 1.75 - 1.28 * down))
        scale(halo, window(t, 0.38, 0.47, 0.86, 0.96))
        shackle.location.z = 0.14 * (1 - ease(t, 0.58, 0.63))
        colour = mix(amber, emerald, passed)
        set_glow(halo_glow, 3.0 + 2.0 * window(t, 0.6, 0.64, 0.65, 0.74), colour)
        set_glow(edge, 2.4 + 1.0 * passed, colour)
        scale(mark, passed)
    return update


main(build, (960, 540), poster=0.74)
