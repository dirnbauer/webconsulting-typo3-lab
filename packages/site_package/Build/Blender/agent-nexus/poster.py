"""Save one rendered PNG as WebP: blender -b --python poster.py -- in.png out.webp"""
import sys

import bpy

source, target = sys.argv[sys.argv.index("--") + 1:]
scene = bpy.context.scene
# The PNG is already graded: the Standard view passes its colours through.
scene.view_settings.view_transform = "Standard"
scene.view_settings.look = "None"
settings = scene.render.image_settings
settings.file_format = "WEBP"
settings.color_mode = "RGB"
# Image.save() writes lossless WebP whatever its quality argument says.
settings.quality = 84
bpy.data.images.load(source).save_render(target, scene=scene)
