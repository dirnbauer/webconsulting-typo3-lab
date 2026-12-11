#!/usr/bin/env python3
"""Draws the two sample pictures for upload tests. Nothing in them is real.

Usage: make-images.py <output folder>
"""
import sys
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont

OUT = Path(sys.argv[1])
FONT = "/System/Library/Fonts/Helvetica.ttc"
INK, MUTED, LINE, PANEL, PAPER, ACCENT = "#1c2430", "#5a6675", "#d5dae1", "#f3f5f8", "#ffffff", "#2f6f9f"


def font(size, bold=False):
    return ImageFont.truetype(FONT, size, index=1 if bold else 0)


def screenshot():
    """A made-up application window: a sidebar, a toolbar and a table of tasks."""
    w, h = 1600, 1000
    im = Image.new("RGB", (w, h), PANEL)
    d = ImageDraw.Draw(im)
    # window frame and title bar
    d.rounded_rectangle((40, 40, w - 40, h - 40), 14, fill=PAPER, outline=LINE, width=2)
    d.rounded_rectangle((40, 40, w - 40, 96), 14, fill=PANEL, outline=LINE, width=2)
    d.rectangle((42, 80, w - 42, 96), fill=PANEL)
    d.line((40, 96, w - 40, 96), fill=LINE, width=2)
    for i, colour in enumerate(("#c9584f", "#d9a441", "#5c9f5a")):
        d.ellipse((66 + i * 28, 60, 82 + i * 28, 76), fill=colour)
    d.text((w // 2, 68), "Example Planner", font=font(22, True), fill=INK, anchor="mm")
    # sidebar
    d.rectangle((42, 98, 320, h - 42), fill=PANEL)
    d.line((320, 98, 320, h - 42), fill=LINE, width=2)
    d.text((72, 134), "PROJECTS", font=font(15, True), fill=MUTED)
    for i, name in enumerate(("Website relaunch", "Newsletter", "Spring campaign", "Style guide", "Archive")):
        y = 176 + i * 52
        if i == 0:
            d.rounded_rectangle((58, y - 8, 304, y + 34), 8, fill=PAPER, outline=LINE)
        d.ellipse((74, y + 5, 88, y + 19), fill=ACCENT if i == 0 else LINE)
        d.text((102, y), name, font=font(20, i == 0), fill=INK if i == 0 else MUTED)
    # heading and toolbar
    d.text((362, 130), "Website relaunch", font=font(34, True), fill=INK)
    d.text((362, 178), "8 tasks · 2 done · sample data", font=font(19), fill=MUTED)
    d.rounded_rectangle((w - 250, 132, w - 72, 180), 8, fill=ACCENT)
    d.text((w - 161, 156), "New task", font=font(20, True), fill=PAPER, anchor="mm")
    # table
    cols = ((362, "TASK"), (900, "OWNER"), (1120, "DUE"), (1310, "STATUS"))
    y = 236
    for x, label in cols:
        d.text((x, y), label, font=font(15, True), fill=MUTED)
    d.line((362, y + 30, w - 72, y + 30), fill=INK, width=2)
    rows = (
        ("Collect the channel rules", "Kim Placeholder", "5 March", "Done"),
        ("Write the page tree", "Sam Sample", "9 March", "Done"),
        ("Draft the start page", "Alex Example", "14 March", "In progress"),
        ("Check the picture formats", "Kim Placeholder", "18 March", "In progress"),
        ("Review with the editors", "Sam Sample", "24 March", "Open"),
        ("Translate the navigation", "Alex Example", "27 March", "Open"),
        ("Test on a phone", "Kim Placeholder", "31 March", "Open"),
        ("Plan the launch day", "Sam Sample", "2 April", "Open"),
    )
    state = {"Done": "#5c9f5a", "In progress": "#d9a441", "Open": LINE}
    for i, (task, owner, due, status) in enumerate(rows):
        ry = y + 54 + i * 74
        d.text((362, ry), task, font=font(21), fill=INK)
        d.text((900, ry), owner, font=font(21), fill=MUTED)
        d.text((1120, ry), due, font=font(21), fill=MUTED)
        d.ellipse((1310, ry + 5, 1326, ry + 21), fill=state[status])
        d.text((1338, ry), status, font=font(21), fill=INK)
        d.line((362, ry + 48, w - 72, ry + 48), fill=LINE, width=1)
    d.text((362, h - 84), "Sample picture with fictional data, made for testing file uploads.", font=font(17), fill=MUTED)
    im.save(OUT / "sample-screenshot.png", optimize=True)


def picture():
    """A plain graphic: a hill line, a sun and a caption."""
    w, h = 1200, 800
    im = Image.new("RGB", (w, h), "#e9eef4")
    d = ImageDraw.Draw(im)
    d.ellipse((820, 120, 1000, 300), fill="#e6b85c")
    d.polygon(((0, 560), (260, 380), (470, 520), (700, 330), (960, 500), (1200, 400), (1200, 800), (0, 800)), fill="#9fb8cc")
    d.polygon(((0, 660), (220, 540), (520, 640), (820, 520), (1200, 640), (1200, 800), (0, 800)), fill="#5f87a6")
    d.rectangle((0, 720, w, h), fill=ACCENT)
    d.text((60, 60), "Sample image", font=font(54, True), fill=INK)
    d.text((62, 132), "Made for testing file uploads", font=font(26), fill=MUTED)
    d.text((60, 748), "1200 × 800 pixels · no real place, no real data", font=font(22), fill=PAPER)
    im.save(OUT / "sample-image.png", optimize=True)


screenshot()
picture()
