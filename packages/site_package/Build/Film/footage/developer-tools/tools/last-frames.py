# The last frame of every picture of a silent cut (before each dissolve), as a contact sheet, to check that no text
# reaches the frame's edge at the end of a push-in.  python3 -I last-frames.py <film-id>
import subprocess, sys, os, glob
from PIL import Image, ImageChops, ImageStat
sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), '../../_tools'))
import internal  # noqa: E402  the silent cuts are in the review notes, outside the public lab (LAB_INTERNAL_DIR)
fid = sys.argv[1]
film = str(internal.internal('film', 'reviews', fid))
mp4 = os.path.join(film, f'{fid}-silent.mp4'); tmp = os.path.join(film, 'lf-tmp'); os.makedirs(tmp, exist_ok=True)
for f in glob.glob(tmp + '/*.png'): os.remove(f)
subprocess.run(['ffmpeg', '-v', 'error', '-i', mp4, '-vf', 'fps=10,scale=480:270', tmp + '/%05d.png'], check=True)
fs = sorted(glob.glob(tmp + '/*.png')); prev = None; diffs = []
for f in fs:
    im = Image.open(f).convert('L')
    diffs.append(0 if prev is None else sum(ImageStat.Stat(ImageChops.difference(im, prev)).mean))
    prev = im
# a picture change: a run of frames whose difference is well above the slow push-in
ends = []; inrun = False
for i, d in enumerate(diffs):
    if d > 2.5 and not inrun: ends.append(max(0, i - 6)); inrun = True
    if d <= 1.0: inrun = False
ends = [e for e in ends if e > 5] + [len(fs) - 4]
out = os.path.join(film, 'last-frames'); os.makedirs(out, exist_ok=True)
for f in glob.glob(out + '/*.png'): os.remove(f)
for n, i in enumerate(ends, 1):
    t = i / 10
    subprocess.run(['ffmpeg', '-v', 'error', '-ss', f'{t:.2f}', '-i', mp4, '-frames:v', '1', f'{out}/{n:02d}-{t:05.1f}s.png'], check=True)
shots = sorted(glob.glob(out + '/*.png')); ims = [Image.open(f).resize((640, 360)) for f in shots]
sheet = Image.new('RGB', (1920, ((len(ims) + 2) // 3) * 360))
for k, im in enumerate(ims): sheet.paste(im, ((k % 3) * 640, (k // 3) * 360))
sheet.save(os.path.join(film, 'last-frames.png'))
for f in glob.glob(tmp + '/*.png'): os.remove(f)
os.rmdir(tmp); print(len(shots), 'last frames:', ', '.join(os.path.basename(s) for s in shots))
