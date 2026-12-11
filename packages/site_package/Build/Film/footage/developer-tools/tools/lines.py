# Text lines in a rectangle of a picture (fractions x,y,w,h): prints each line's top (fraction of the picture)
# and its ink height in px, so measure-text.mjs can be given a rectangle around exactly one line.
#   python3 -I lines.py <png> x,y,w,h [threshold]
import sys
from PIL import Image
Image.MAX_IMAGE_PIXELS = None
path, rect = sys.argv[1], [float(v) for v in sys.argv[2].split(',')]
th = int(sys.argv[3]) if len(sys.argv) > 3 else 60
im = Image.open(path).convert('L'); W, H = im.size
x0, y0 = int(rect[0] * W), int(rect[1] * H); x1, y1 = int((rect[0] + rect[2]) * W), int((rect[1] + rect[3]) * H)
crop = im.crop((x0, y0, x1, y1)); w, h = crop.size; px = crop.load()
bg = sorted(crop.getdata())[len(crop.getdata()) // 2]
rows = [any(abs(px[x, y] - bg) > th for x in range(0, w, 2)) for y in range(h)]
y = 0
while y < h:
    if rows[y]:
        s = y
        while y < h and rows[y]: y += 1
        if y - s > 4: print(f'top {(y0 + s) / H:.5f} height {(y - s) / H:.5f}  ink {y - s}px')
    y += 1
