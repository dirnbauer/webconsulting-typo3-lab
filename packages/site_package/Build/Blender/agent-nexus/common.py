"""Shared stage, materials and render loop for the Agent Nexus loops.

Every scene module builds its objects once and returns `update(t)`, which poses
them for a loop position t in [0, 1). There are no keyframes and no random
state, so a frame depends on t alone: the loop closes and a re-render matches.
"""
import argparse
import math
import os
import sys

import bpy
from mathutils import Matrix, Quaternion, Vector

TAU = math.tau
FPS = 24
GAIN = 0.62  # one dial for every emissive material

# The bright halves of the light-dark() pairs in agent_nexus nexus-tokens.css,
# deepened a little because emission and bloom lighten them again.
ACCENTS = {
    "a2ui": "#a45bfa",
    "agui": "#3b82f6",
    "a2a": "#10b981",
    "ucp": "#fbb024",
    "ap2": "#f43f5e",
    "poppy": "#06b6d4",
}
INDIGO = "#6366f1"
SLATE = "#94a3b8"
EMERALD = "#10b981"
AMBER = "#fbb024"
WHITE = "#e8eeff"


# --- maths ------------------------------------------------------------------

def linear(hex_colour):
    channels = [int(hex_colour[i:i + 2], 16) / 255 for i in (1, 3, 5)]
    return [c / 12.92 if c <= 0.04045 else ((c + 0.055) / 1.055) ** 2.4 for c in channels]


def mix(a, b, f):
    return [x + (y - x) * f for x, y in zip(a, b)]


def ease(t, start, end):
    """0 before start, 1 after end, smootherstep in between."""
    x = min(1.0, max(0.0, (t - start) / (end - start)))
    return x * x * x * (x * (6 * x - 15) + 10)


def window(t, a, b, c, d):
    """Rises over a..b, holds, falls over c..d."""
    return ease(t, a, b) * (1 - ease(t, c, d))


def wave(t, cycles=1, phase=0.0):
    return math.sin(TAU * (cycles * t + phase))


def bezier(points, s):
    a, b, c, d = points
    m = 1 - s
    return a * m ** 3 + b * (3 * m * m * s) + c * (3 * m * s * s) + d * s ** 3


# --- materials --------------------------------------------------------------

def principled(name, **inputs):
    material = bpy.data.materials.new(name)
    if material.node_tree is None:
        material.use_nodes = True
    shader = next(n for n in material.node_tree.nodes if n.type == "BSDF_PRINCIPLED")
    for key, value in inputs.items():
        socket = shader.inputs[key.replace("_", " ")]
        socket.default_value = (*value, 1.0) if isinstance(value, (list, tuple)) else value
    return material


def shader_of(material):
    return next(n for n in material.node_tree.nodes if n.type == "BSDF_PRINCIPLED")


def glass(colour, rough=0.06, glow=0.0, ior=1.3):
    rgb = linear(colour)
    return principled("glass", Base_Color=mix(rgb, [1, 1, 1], 0.45), Roughness=rough, IOR=ior,
                      Transmission_Weight=1.0, Emission_Color=rgb, Emission_Strength=glow)


def film(colour, alpha=0.18, glow=0.25):
    """Thin translucent sheet: rings, panes and beams that must not refract."""
    rgb = linear(colour)
    return principled("film", Base_Color=rgb, Roughness=0.2, Alpha=alpha,
                      Emission_Color=rgb, Emission_Strength=glow)


def vivid(rgb):
    """AgX and bloom pull emission towards white; start from a purer hue."""
    peak = max(rgb)
    return [peak * (c / peak) ** 1.45 for c in rgb]


def glow(colour, strength=3.0):
    rgb = vivid(linear(colour))
    material = principled("glow", Base_Color=mix(rgb, [0, 0, 0], 0.6), Roughness=0.5,
                          Emission_Color=rgb, Emission_Strength=strength * GAIN)
    material["gain"] = GAIN
    return material


def satin(colour="#28324d", rough=0.28, metal=0.75):
    return principled("satin", Base_Color=linear(colour), Metallic=metal, Roughness=rough)


def set_glow(material, strength, colour=None, alpha=None):
    shader = shader_of(material)
    shader.inputs["Emission Strength"].default_value = strength * material.get("gain", 1.0)
    if colour is not None:
        shader.inputs["Emission Color"].default_value = (*vivid(colour), 1.0)
    if alpha is not None:
        shader.inputs["Alpha"].default_value = alpha


# --- geometry ---------------------------------------------------------------

def _finish(name, material, parent, location, smooth=True, bevel=0.0):
    obj = bpy.context.object
    obj.name = name
    obj.location = location
    obj.data.materials.append(material)
    if smooth:
        for polygon in obj.data.polygons:
            polygon.use_smooth = True
    if bevel:
        modifier = obj.modifiers.new("bevel", "BEVEL")
        modifier.width = bevel
        modifier.segments = 5
        modifier.harden_normals = True
    if parent:
        obj.parent = parent
    return obj


def box(size, material, location=(0, 0, 0), parent=None, bevel=0.05, name="box"):
    bpy.ops.mesh.primitive_cube_add(size=1)
    obj = bpy.context.object
    obj.data.transform(Matrix.Diagonal((*size, 1)))
    return _finish(name, material, parent, location, True, min(bevel, min(size) * 0.49))


def sphere(radius, material, location=(0, 0, 0), parent=None):
    bpy.ops.mesh.primitive_uv_sphere_add(radius=radius, segments=40, ring_count=24)
    return _finish("sphere", material, parent, location)


def crystal(radius, material, location=(0, 0, 0), parent=None, detail=1, bevel=0.03):
    bpy.ops.mesh.primitive_ico_sphere_add(radius=radius, subdivisions=detail)
    return _finish("crystal", material, parent, location, False, bevel)


def octahedron(radius, material, location=(0, 0, 0), parent=None, bevel=0.03):
    v = [(1, 0, 0), (-1, 0, 0), (0, 1, 0), (0, -1, 0), (0, 0, 1.25), (0, 0, -1.25)]
    f = [(0, 2, 4), (2, 1, 4), (1, 3, 4), (3, 0, 4), (2, 0, 5), (1, 2, 5), (3, 1, 5), (0, 3, 5)]
    mesh = bpy.data.meshes.new("octahedron")
    mesh.from_pydata([[c * radius for c in p] for p in v], [], f)
    obj = bpy.data.objects.new("octahedron", mesh)
    bpy.context.collection.objects.link(obj)
    bpy.context.view_layer.objects.active = obj
    return _finish("octahedron", material, parent, location, False, bevel)


def prism(radius, depth, material, location=(0, 0, 0), parent=None, sides=3, bevel=0.05, upright=False):
    bpy.ops.mesh.primitive_cylinder_add(radius=radius, depth=depth, vertices=sides)
    obj = bpy.context.object
    if not upright:
        obj.data.transform(Matrix.Rotation(math.pi / 2, 4, "X"))
    return _finish("prism", material, parent, location, sides > 12, bevel)


def torus(major, minor, material, location=(0, 0, 0), parent=None, facing=False):
    bpy.ops.mesh.primitive_torus_add(major_radius=major, minor_radius=minor,
                                     major_segments=128, minor_segments=20)
    if facing:
        bpy.context.object.data.transform(Matrix.Rotation(math.pi / 2, 4, "X"))
    return _finish("torus", material, parent, location)


def empty(location=(0, 0, 0), parent=None):
    obj = bpy.data.objects.new("group", None)
    bpy.context.collection.objects.link(obj)
    obj.location = location
    obj.parent = parent
    return obj


def text(body, size, material, location=(0, 0, 0), parent=None, extrude=0.012, align="CENTER"):
    curve = bpy.data.curves.new("text", "FONT")
    curve.body = body
    curve.size = size
    curve.extrude = extrude
    curve.offset = 0.008 * size
    curve.align_x = align
    curve.align_y = "CENTER"
    curve.materials.append(material)
    obj = bpy.data.objects.new("text", curve)
    bpy.context.collection.objects.link(obj)
    obj.rotation_euler = (math.pi / 2, 0, 0)
    obj.location = location
    obj.parent = parent
    return obj


def tube(points, radius, material, parent=None, smooth=True, cyclic=False):
    """A round tube through points; tube_points() moves it afterwards."""
    curve = bpy.data.curves.new("tube", "CURVE")
    curve.dimensions = "3D"
    curve.bevel_depth = radius
    curve.bevel_resolution = 5
    curve.use_fill_caps = True
    spline = curve.splines.new("POLY")
    spline.points.add(len(points) - 1)
    spline.use_cyclic_u = cyclic
    spline.use_smooth = smooth
    curve.materials.append(material)
    obj = bpy.data.objects.new("tube", curve)
    bpy.context.collection.objects.link(obj)
    obj.parent = parent
    tube_points(obj, points)
    return obj


def tube_points(obj, points):
    for target, point in zip(obj.data.splines[0].points, points):
        target.co = (*point, 1.0)


def rounded_rect(width, height, radius, y=0.0, steps=8):
    points = []
    for cx, cz, start in ((1, 1, 0), (-1, 1, 1), (-1, -1, 2), (1, -1, 3)):
        for i in range(steps + 1):
            angle = (start + i / steps) * math.pi / 2
            points.append(Vector((cx * (width / 2 - radius) + radius * math.cos(angle), y,
                                  cz * (height / 2 - radius) + radius * math.sin(angle))))
    return points


def tick(size, radius, material, location=(0, 0, 0), parent=None):
    obj = tube([Vector((-0.5 * size, 0, 0)), Vector((-0.12 * size, 0, -0.36 * size)),
                Vector((0.55 * size, 0, 0.42 * size))], radius, material, parent, smooth=False)
    obj.location = location
    return obj


def scale(obj, value):
    """Zero-scaled objects break normals; hide them instead."""
    obj.hide_render = value < 0.02
    for child in obj.children_recursive:
        child.hide_render = obj.hide_render
    if not obj.hide_render:
        obj.scale = (value,) * 3


# --- stage ------------------------------------------------------------------

def area(location, target, size, power, colour):
    light = bpy.data.lights.new("area", "AREA")
    light.shape = "DISK"
    light.size = size
    light.energy = power
    light.color = colour
    obj = bpy.data.objects.new("area", light)
    bpy.context.collection.objects.link(obj)
    obj.location = location
    obj.rotation_euler = (Vector(target) - Vector(location)).to_track_quat("-Z", "Y").to_euler()
    return obj


def stage(accent, floor=-1.6, wall=7.0):
    """Dark slate cyclorama: glossy floor, curved into a wall that catches the accent."""
    profile = [(-14.0, floor)]
    radius = 4.0
    for i in range(25):
        angle = i / 24 * math.pi / 2
        profile.append((wall - radius + radius * math.sin(angle), floor + radius - radius * math.cos(angle)))
    profile.append((wall, 16.0))
    vertices, faces = [], []
    for y, z in profile:
        vertices += [(-30, y, z), (30, y, z)]
    for i in range(len(profile) - 1):
        faces.append((2 * i, 2 * i + 1, 2 * i + 3, 2 * i + 2))
    mesh = bpy.data.meshes.new("stage")
    mesh.from_pydata(vertices, [], faces)
    for polygon in mesh.polygons:
        polygon.use_smooth = True
    material = principled("stage", Base_Color=linear("#141b30"), Roughness=0.3, Specular_IOR_Level=0.6)
    # Glossy floor, matt wall: the wall must not mirror the softboxes.
    tree = material.node_tree
    position = tree.nodes.new("ShaderNodeNewGeometry")
    split = tree.nodes.new("ShaderNodeSeparateXYZ")
    tree.links.new(position.outputs["Position"], split.inputs[0])
    for socket, near, far in (("Roughness", 0.3, 0.9), ("Specular IOR Level", 0.6, 0.0)):
        ramp = tree.nodes.new("ShaderNodeMapRange")
        for index, value in enumerate((1.0, wall - radius + 1.0, near, far), 1):
            ramp.inputs[index].default_value = value
        tree.links.new(split.outputs["Y"], ramp.inputs["Value"])
        tree.links.new(ramp.outputs["Result"], shader_of(material).inputs[socket])
    mesh.materials.append(material)
    bpy.context.collection.objects.link(bpy.data.objects.new("stage", mesh))

    rgb = linear(accent)
    cool = linear("#c7d6ff")
    area((-5, -5, 7), (0, 0, 0), 4.5, 620, cool)
    area((6, -3, 4.5), (0, 0, 0), 3.0, 260, mix(rgb, [1, 1, 1], 0.45))
    area((0, 4.5, 6.5), (0, 0, 0), 5.0, 520, mix(rgb, cool, 0.35))
    area((0, 1.0, 1.0), (0, wall, 2.0), 3.5, 1000, mix(rgb, linear(INDIGO), 0.35))


def camera(location, target, lens=50, sway=0.18, aperture=0.0):
    data = bpy.data.cameras.new("camera")
    data.lens = lens
    if aperture:
        data.dof.use_dof = True
        data.dof.aperture_fstop = aperture
        data.dof.focus_distance = (Vector(target) - Vector(location)).length
    obj = bpy.data.objects.new("camera", data)
    bpy.context.collection.objects.link(obj)
    bpy.context.scene.camera = obj

    def move(t):
        obj.location = Vector(location) + Vector((sway * wave(t), 0, sway * 0.35 * wave(t, 1, 0.25)))
        obj.rotation_euler = (Vector(target) - obj.location).to_track_quat("-Z", "Y").to_euler()
    move(0)
    return move


def bloom(scene, strength):
    tree = bpy.data.node_groups.new("bloom", "CompositorNodeTree")
    tree.interface.new_socket("Image", in_out="OUTPUT", socket_type="NodeSocketColor")
    layers = tree.nodes.new("CompositorNodeRLayers")
    glare = tree.nodes.new("CompositorNodeGlare")
    for name, value in (("Type", "Bloom"), ("Quality", "High"), ("Threshold", 0.9),
                        ("Strength", strength), ("Size", 0.55)):
        glare.inputs[name].default_value = value
    output = tree.nodes.new("NodeGroupOutput")
    tree.links.new(layers.outputs["Image"], glare.inputs["Image"])
    tree.links.new(glare.outputs["Image"], output.inputs[0])
    scene.compositing_node_group = tree


# --- render -----------------------------------------------------------------

def main(build, size, seconds=5.0, poster=0.5):
    """blender -b --factory-startup --python scene.py -- --out DIR [--frames 0,40] [--samples N]"""
    argv = sys.argv[sys.argv.index("--") + 1:] if "--" in sys.argv else []
    parser = argparse.ArgumentParser()
    parser.add_argument("--out", required=True)
    parser.add_argument("--frames", help="comma-separated frame numbers instead of the whole loop")
    parser.add_argument("--samples", type=int, default=48)
    args = parser.parse_args(argv)

    bpy.ops.wm.read_factory_settings(use_empty=True)
    bpy.ops.preferences.addon_enable(module="cycles")
    scene = bpy.context.scene
    scene.render.engine = "CYCLES"
    preferences = bpy.context.preferences.addons["cycles"].preferences
    for backend in ("METAL", "OPTIX", "CUDA", "HIP"):
        try:
            preferences.compute_device_type = backend
        except TypeError:
            continue
        preferences.get_devices()
        for device in preferences.devices:
            device.use = device.type != "CPU"
        scene.cycles.device = "GPU"
        break
    scene.cycles.samples = args.samples
    scene.cycles.use_denoising = True
    scene.cycles.denoiser = "OPENIMAGEDENOISE"
    scene.cycles.seed = 7
    scene.cycles.max_bounces = 10
    scene.cycles.transmission_bounces = 8
    scene.cycles.transparent_max_bounces = 16
    scene.cycles.caustics_reflective = False
    scene.cycles.caustics_refractive = False
    scene.cycles.sample_clamp_indirect = 4.0
    scene.render.use_persistent_data = True
    scene.render.resolution_x, scene.render.resolution_y = size
    scene.render.image_settings.file_format = "PNG"
    scene.view_settings.view_transform = "AgX"
    scene.view_settings.look = "AgX - Medium High Contrast"
    scene.view_settings.exposure = 0.7

    world = bpy.data.worlds.new("world")
    scene.world = world
    if world.node_tree is None:
        world.use_nodes = True
    background = next(n for n in world.node_tree.nodes if n.type == "BACKGROUND")
    background.inputs["Color"].default_value = (*linear("#1c2747"), 1.0)
    background.inputs["Strength"].default_value = 0.55
    bloom(scene, 0.55)

    update = build()
    total = round(seconds * FPS)
    frames = [int(f) for f in args.frames.split(",")] if args.frames else range(total)
    os.makedirs(args.out, exist_ok=True)
    with open(os.path.join(args.out, "poster.txt"), "w", encoding="ascii") as handle:
        handle.write(f"{round(poster * total) % total:04d}\n")
    for frame in frames:
        update(frame / total)
        scene.render.filepath = os.path.join(args.out, f"{frame:04d}.png")
        bpy.ops.render.render(write_still=True)
