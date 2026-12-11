#!/bin/bash
# The home page's footer before (Baseline A, 13.4.40) and after (14.3.12), side by side at 1:1, bottom-aligned
# (both captures end at the page's bottom), so the 40 px taller band and the reversed social icons show at a
# glance. Pixels are the harness's captures, cropped and placed next to each other with a 16 px gap; nothing is
# scaled or drawn. F4, 2026-12-05.   bash capture/footer-pair.sh   (from footage/skills-proven-site-upgrade)
set -euo pipefail
B=shots/home-desktop-13.4.40.png; A=shots/home-desktop-14.3.12.png
W=880; H=860; X=520
ffmpeg -v error -y -i "$B" -i "$A" -filter_complex \
  "[0:v]crop=$W:$H:$X:ih-$H[b];[1:v]crop=$W:$H:$X:ih-$H[a];[b]pad=$((W+16)):$H:0:0:color=0x0b0b0c[bp];[bp][a]hstack" \
  shots/footer-before-after.png
