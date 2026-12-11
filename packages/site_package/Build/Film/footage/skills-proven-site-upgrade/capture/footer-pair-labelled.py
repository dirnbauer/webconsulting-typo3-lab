# F5, 2026-12-05: shots/footer-before-after.png (capture/footer-pair.sh, the harness's pixels unchanged) with a band
# above each half that names it, so the pair reads as before and after without the voice (a pictures-only tester
# could not tell which side was which). Only the band is drawn; the captures are pasted 1:1 below it.
#   python3 -I capture/footer-pair-labelled.py   (from footage/skills-proven-site-upgrade)
from PIL import Image, ImageDraw, ImageFont
src = Image.open('shots/footer-before-after.png').convert('RGB')
W, H = src.size
half = (W - 16) // 2
band = 76
out = Image.new('RGB', (W, H + band), (11, 11, 12))
out.paste(src, (0, band))
draw = ImageDraw.Draw(out)
bold = ImageFont.truetype('/System/Library/Fonts/HelveticaNeue.ttc', 40, index=1)
for x, text in ((0, 'Before · TYPO3 13.4.40 (Baseline A)'), (half + 16, 'After · TYPO3 14.3.12')):
    draw.text((x + 24, band // 2), text, font=bold, fill=(236, 236, 240), anchor='lm')
out.save('shots/footer-before-after-labelled.png')
print(out.size)
